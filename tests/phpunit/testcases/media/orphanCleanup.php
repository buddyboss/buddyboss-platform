<?php
/**
 * Batched orphan upload cleanup tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Tests for bb_delete_orphaned_uploads() through bp_media_delete_orphaned_attachments().
 *
 * The orphan cron used to delete every abandoned upload in one unbounded
 * request, which ran past the time limits on a large backlog. It now deletes
 * in batches and carries on in a follow-up event.
 *
 * @group media
 * @group bb_drafts
 * @group PROD-11010
 */
class BB_Tests_Media_Orphan_Cleanup extends BP_UnitTestCase {

	/**
	 * Uploading member.
	 *
	 * @var int
	 */
	protected $user_id;

	/**
	 * Filters added by a test, removed in tearDown().
	 *
	 * @var array
	 */
	protected $filters = array();

	/**
	 * Set up.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create();
		wp_clear_scheduled_hook( 'bb_media_delete_orphaned_attachments_continue' );
	}

	/**
	 * Tear down.
	 */
	public function tearDown(): void {
		foreach ( $this->filters as $filter ) {
			remove_filter( $filter[0], $filter[1], 10 );
		}
		wp_clear_scheduled_hook( 'bb_media_delete_orphaned_attachments_continue' );
		delete_option( 'bb_media_orphan_cleanup_cursor' );
		$this->free_foreign_lock();

		parent::tearDown();
	}

	/**
	 * Add a filter that tearDown() removes.
	 *
	 * @param string   $hook     Hook.
	 * @param callable $callback Callback.
	 * @param int      $args     Accepted args.
	 */
	protected function filter( $hook, $callback, $args = 1 ) {
		add_filter( $hook, $callback, 10, $args );
		$this->filters[] = array( $hook, $callback );
	}

	/**
	 * Set the batch size and time budget.
	 *
	 * @param int $batch  Batch size.
	 * @param int $budget Time budget in seconds.
	 */
	protected function limits( $batch, $budget ) {
		$this->filter(
			'bb_orphaned_attachments_batch_size',
			function () use ( $batch ) {
				return $batch;
			}
		);
		$this->filter(
			'bb_orphaned_attachments_time_budget',
			function () use ( $budget ) {
				return $budget;
			}
		);
	}

	/**
	 * Create an unsaved photo upload.
	 *
	 * @param int   $hours_old Age in hours.
	 * @param array $meta      Extra post meta.
	 *
	 * @return int Attachment ID.
	 */
	protected function make_upload( $hours_old = 7, $meta = array() ) {
		$date          = gmdate( 'Y-m-d H:i:s', time() - $hours_old * HOUR_IN_SECONDS );
		$attachment_id = self::factory()->post->create(
			array(
				'post_type'     => 'attachment',
				'post_author'   => $this->user_id,
				'post_status'   => 'inherit',
				'post_date'     => $date,
				'post_date_gmt' => $date,
			)
		);

		update_post_meta( $attachment_id, 'bp_media_upload', 1 );
		update_post_meta( $attachment_id, 'bp_media_saved', '0' );

		foreach ( $meta as $key => $value ) {
			update_post_meta( $attachment_id, $key, $value );
		}

		return $attachment_id;
	}

	/**
	 * Store the media sweep lock the way another running sweep would.
	 *
	 * @param int $ttl Seconds until it expires; negative for an expired lock.
	 */
	protected function hold_foreign_lock( $ttl ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->base_prefix}options ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' ) ON DUPLICATE KEY UPDATE option_value = VALUES( option_value )", '_bb_lock_bb_media_orphan_cleanup_lock_' . get_current_blog_id(), ( time() + $ttl ) . '|foreign' ) );
	}

	/**
	 * Delete the media sweep lock row.
	 */
	protected function free_foreign_lock() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_bb_media_orphan_cleanup_lock_' . get_current_blog_id() ) );
	}

	/**
	 * Run the sweep as its follow-up event does.
	 *
	 * @return array Result of bb_delete_orphaned_uploads().
	 */
	protected function run_as_follow_up() {
		$result = null;
		$run    = function () use ( &$result ) {
			$result = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );
		};

		remove_action( 'bb_media_delete_orphaned_attachments_continue', 'bp_media_delete_orphaned_attachments' );
		add_action( 'bb_media_delete_orphaned_attachments_continue', $run );
		do_action( 'bb_media_delete_orphaned_attachments_continue' );
		remove_action( 'bb_media_delete_orphaned_attachments_continue', $run );
		add_action( 'bb_media_delete_orphaned_attachments_continue', 'bp_media_delete_orphaned_attachments' );

		return $result;
	}

	/**
	 * Count which of the given attachments still exist.
	 *
	 * @param int[] $ids Attachment IDs.
	 *
	 * @return int
	 */
	protected function remaining( $ids ) {
		return count( array_filter( array_map( 'get_post', $ids ) ) );
	}

	/**
	 * Small batches still drain the whole backlog in one run when time allows.
	 */
	public function test_batches_drain_the_whole_backlog() {
		$ids = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$ids[] = $this->make_upload();
		}
		$this->limits( 2, 0 );

		$result = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );

		$this->assertSame( 0, $this->remaining( $ids ) );
		$this->assertSame( 5, $result['deleted'] );
		$this->assertTrue( $result['complete'] );
		$this->assertFalse( wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' ) );
	}

	/**
	 * When the time budget runs out the run stops after the current batch and
	 * a follow-up event finishes the rest.
	 */
	public function test_budget_stops_the_run_and_schedules_a_follow_up() {
		$ids = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$ids[] = $this->make_upload();
		}
		$this->limits( 2, 1 );
		$slow = function () {
			usleep( 600000 );
		};
		add_action( 'delete_attachment', $slow );

		bp_media_delete_orphaned_attachments();

		remove_action( 'delete_attachment', $slow );

		$this->assertSame( 3, $this->remaining( $ids ), 'one batch of two deleted' );
		$this->assertNotFalse( wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' ), 'follow-up scheduled' );
		$this->assertNotFalse( has_action( 'bb_media_delete_orphaned_attachments_continue', 'bp_media_delete_orphaned_attachments' ), 'follow-up runs the cleanup' );

		do_action( 'bb_media_delete_orphaned_attachments_continue' );

		$this->assertSame( 0, $this->remaining( $ids ), 'follow-up deletes the rest' );
	}

	/**
	 * A vetoed delete is passed over, not selected again forever, and the
	 * files after it are still deleted.
	 */
	public function test_vetoed_delete_does_not_block_the_rest() {
		$vetoed = $this->make_upload();
		$others = array( $this->make_upload(), $this->make_upload(), $this->make_upload() );
		$this->limits( 1, 0 );
		$this->filter(
			'pre_delete_attachment',
			function ( $delete, $post ) use ( $vetoed ) {
				return (int) $post->ID === $vetoed ? false : $delete;
			},
			2
		);
		$selects = 0;
		$this->filter(
			'query',
			function ( $sql ) use ( &$selects ) {
				if ( false !== strpos( $sql, 'mark.post_id IS NULL' ) ) {
					++$selects;
				}
				return $sql;
			}
		);

		$result = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );

		$this->assertNotNull( get_post( $vetoed ) );
		$this->assertSame( 0, $this->remaining( $others ) );
		$this->assertTrue( $result['complete'] );
		$this->assertSame( 5, $selects, 'four one-row batches and the empty one' );
	}

	/**
	 * A draft save in another request that marks a file while the batch is
	 * being deleted keeps that file.
	 */
	public function test_file_marked_during_the_batch_is_kept() {
		$first = $this->make_upload();
		$late  = $this->make_upload();
		$this->limits( 10, 0 );

		// The file's meta is already cached, as it is with a persistent
		// object cache after any earlier read.
		get_post_meta( $late, 'bp_media_saved', true );

		// Another request writes the mark straight to the database while
		// this run deletes the first file of the same batch.
		$mark = function ( $post_id ) use ( $first, $late ) {
			global $wpdb;
			if ( (int) $post_id === $first ) {
				$wpdb->insert(
					$wpdb->postmeta,
					array(
						'post_id'    => $late,
						'meta_key'   => 'bb_media_draft',
						'meta_value' => '1',
					)
				);
			}
		};
		add_action( 'delete_attachment', $mark );

		bp_media_delete_orphaned_attachments();

		remove_action( 'delete_attachment', $mark );

		$this->assertNull( get_post( $first ) );
		$this->assertNotNull( get_post( $late ), 'marked during the batch' );
	}

	/**
	 * A second run while one holds the lock does nothing.
	 */
	public function test_locked_run_does_nothing() {
		$id = $this->make_upload();
		$this->hold_foreign_lock( MINUTE_IN_SECONDS );

		$result = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );

		$this->assertTrue( $result['locked'] );
		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * The lock is released at the end of a run, so the next one can work.
	 */
	public function test_lock_is_released_after_a_run() {
		bp_media_delete_orphaned_attachments();
		$id = $this->make_upload();

		bp_media_delete_orphaned_attachments();

		$this->assertNull( get_post( $id ) );
	}

	/**
	 * Only abandoned uploads are deleted: saved, draft-marked and recent
	 * uploads are kept, and other saved keys are not touched.
	 */
	public function test_only_abandoned_uploads_are_deleted() {
		$abandoned = $this->make_upload();
		$saved     = $this->make_upload( 7, array( 'bp_media_saved' => '1' ) );
		$marked    = $this->make_upload( 7, array( 'bb_media_draft' => '1' ) );
		$recent    = $this->make_upload( 5 );
		$document  = self::factory()->post->create(
			array(
				'post_type'     => 'attachment',
				'post_status'   => 'inherit',
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 7 * HOUR_IN_SECONDS ),
			)
		);
		update_post_meta( $document, 'bp_document_saved', '0' );

		bp_media_delete_orphaned_attachments();

		$this->assertNull( get_post( $abandoned ), 'abandoned' );
		$this->assertNotNull( get_post( $saved ), 'saved' );
		$this->assertNotNull( get_post( $marked ), 'draft-marked' );
		$this->assertNotNull( get_post( $recent ), 'under six hours old' );
		$this->assertNotNull( get_post( $document ), 'document is not a media orphan' );
	}
	/**
	 * The time budget is checked before every delete, not only between
	 * batches: a slow remote delete cannot hold one run past its budget by a
	 * whole batch.
	 */
	public function test_budget_is_checked_before_each_delete() {
		$ids = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$ids[] = $this->make_upload();
		}
		$this->limits( 10, 1 );
		$slow = function () {
			usleep( 400000 );
		};
		add_action( 'delete_attachment', $slow );

		$started = microtime( true );
		$result  = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );
		$elapsed = microtime( true ) - $started;

		remove_action( 'delete_attachment', $slow );

		$this->assertSame( 3, $result['deleted'], 'Three 0.4 s deletes fit a 1 s budget; the fourth is not started.' );
		$this->assertFalse( $result['complete'] );
		$this->assertLessThan( 1.6, $elapsed, 'The run ends within one delete of its budget.' );
		$this->assertSame( 7, $this->remaining( $ids ) );
	}

	/**
	 * The follow-up is scheduled before the first delete, so a run that dies
	 * part-way still has one; a run that finishes removes it again.
	 */
	public function test_follow_up_is_scheduled_before_deleting_and_removed_when_done() {
		$ids = array( $this->make_upload(), $this->make_upload() );
		$this->limits( 10, 20 );
		$seen = array();
		$spy  = function () use ( &$seen ) {
			$seen[] = wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' );
		};
		add_action( 'delete_attachment', $spy );

		$result = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );

		remove_action( 'delete_attachment', $spy );

		$this->assertTrue( $result['complete'] );
		$this->assertCount( 2, $seen );
		$this->assertNotFalse( $seen[0], 'The follow-up exists while the first file is deleted.' );
		$this->assertFalse( wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' ), 'A finished run removes its follow-up.' );
		$this->assertSame( 0, $this->remaining( $ids ) );
	}

	/**
	 * A run that dies part-way through a batch leaves a follow-up and a cursor
	 * past that batch; the follow-up carries on after it instead of starting
	 * from the first ID and hitting the same file again.
	 */
	public function test_follow_up_resumes_after_a_run_that_died() {
		$poison = $this->make_upload();
		$second = $this->make_upload();
		$rest   = array( $this->make_upload(), $this->make_upload() );
		$this->limits( 2, 20 );
		$die = function ( $post_id ) use ( $poison ) {
			if ( (int) $post_id === $poison ) {
				throw new RuntimeException( 'simulated fatal' );
			}
		};
		add_action( 'delete_attachment', $die );

		try {
			bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );
			$this->fail( 'Premise: the run dies.' );
		} catch ( RuntimeException $e ) {
			unset( $e );
		}

		$this->assertNotFalse( wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' ), 'The follow-up survives the dead run.' );
		$this->assertSame( $second, (int) get_option( 'bb_media_orphan_cleanup_cursor' ), 'The cursor is past the batch that was being deleted.' );

		$result = $this->run_as_follow_up();

		remove_action( 'delete_attachment', $die );

		$this->assertTrue( $result['complete'] );
		$this->assertSame( 0, $this->remaining( $rest ), 'The follow-up deletes the files after the batch.' );
		$this->assertNotNull( get_post( $poison ), 'The file that killed the run is left for the next daily run.' );
		$this->assertFalse( get_option( 'bb_media_orphan_cleanup_cursor' ), 'A finished chain clears its cursor.' );
	}

	/**
	 * A follow-up resumes from the cursor and does not retry a file whose
	 * delete was vetoed earlier in the chain; the daily run starts again from
	 * the first ID and retries it.
	 */
	public function test_follow_up_skips_files_that_failed_earlier_in_the_chain() {
		$vetoed = $this->make_upload();
		$later  = $this->make_upload();
		$this->limits( 1, 20 );
		$this->filter(
			'pre_delete_attachment',
			function ( $delete, $post ) use ( $vetoed ) {
				return (int) $post->ID === $vetoed ? false : $delete;
			},
			2
		);

		update_option( 'bb_media_orphan_cleanup_cursor', $vetoed, false );
		$tried = array();
		$this->filter(
			'pre_delete_attachment',
			function ( $delete, $post ) use ( &$tried ) {
				$tried[] = (int) $post->ID;
				return $delete;
			},
			2
		);

		$this->run_as_follow_up();

		$this->assertNotContains( $vetoed, $tried, 'The follow-up starts after the cursor.' );
		$this->assertNull( get_post( $later ) );

		$tried = array();
		bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );

		$this->assertContains( $vetoed, $tried, 'The daily run starts from the first ID again.' );
	}

	/**
	 * A lock left by a run that died expires shortly after the budget, so the
	 * follow-up can take it.
	 */
	public function test_expired_lock_of_a_dead_run_does_not_block_the_follow_up() {
		$id = $this->make_upload();
		$this->hold_foreign_lock( -1 );

		$result = $this->run_as_follow_up();

		$this->assertFalse( $result['locked'] );
		$this->assertNull( get_post( $id ) );
	}

	/**
	 * A file another request publishes while the batch is being deleted is
	 * kept.
	 */
	public function test_file_published_during_the_batch_is_kept() {
		$first = $this->make_upload();
		$late  = $this->make_upload();
		$this->limits( 10, 0 );
		get_post_meta( $late, 'bp_media_saved', true );

		$publish = function ( $post_id ) use ( $first, $late ) {
			global $wpdb;
			if ( (int) $post_id === $first ) {
				$wpdb->update( $wpdb->postmeta, array( 'meta_value' => '1' ), array( 'post_id' => $late, 'meta_key' => 'bp_media_saved' ) );
			}
		};
		add_action( 'delete_attachment', $publish );

		bp_media_delete_orphaned_attachments();

		remove_action( 'delete_attachment', $publish );

		$this->assertNull( get_post( $first ) );
		$this->assertNotNull( get_post( $late ) );
	}

	/**
	 * The daily run starts from the first file, whatever cursor an earlier
	 * chain left behind.
	 */
	public function test_daily_run_ignores_a_leftover_cursor() {
		$id = $this->make_upload();
		update_option( 'bb_media_orphan_cleanup_cursor', $id + 5, false );

		bp_media_delete_orphaned_attachments();

		$this->assertNull( get_post( $id ) );
	}

	/**
	 * The lock outlives the time budget, and the follow-up runs only after a
	 * lock left by a dead run has expired.
	 */
	public function test_follow_up_is_scheduled_after_the_lock_expires() {
		$this->make_upload();
		$this->limits( 10, 20 );
		$expires   = 0;
		$scheduled = 0;
		$spy       = function () use ( &$expires, &$scheduled ) {
			global $wpdb;
			$expires   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_bb_media_orphan_cleanup_lock_' . get_current_blog_id() ) );
			$scheduled = (int) wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' );
		};
		add_action( 'delete_attachment', $spy );

		bp_media_delete_orphaned_attachments();

		remove_action( 'delete_attachment', $spy );

		$this->assertGreaterThan( time() + 20, $expires );
		$this->assertGreaterThan( $expires, $scheduled );
	}

	/**
	 * On a large site the first query alone can take longer than the budget.
	 * The run still deletes, instead of stopping before the first file every
	 * day.
	 */
	public function test_slow_query_does_not_use_up_the_budget() {
		$ids = array( $this->make_upload(), $this->make_upload() );
		$this->limits( 2, 1 );
		$this->filter(
			'query',
			function ( $sql ) {
				if ( false !== strpos( $sql, 'mark.post_id IS NULL' ) ) {
					usleep( 1100000 );
				}
				return $sql;
			}
		);

		bp_media_delete_orphaned_attachments();

		$this->assertSame( 0, $this->remaining( $ids ) );
	}

	/**
	 * A failed query is not taken for "nothing left": the daily run keeps its
	 * follow-up. A follow-up that fails too ends the chain, so a lasting
	 * database problem does not queue an event every minute.
	 */
	public function test_failed_query_keeps_one_follow_up() {
		global $wpdb;

		$id = $this->make_upload();
		$this->limits( 2, 20 );
		$this->filter(
			'query',
			function ( $sql ) {
				return false !== strpos( $sql, 'mark.post_id IS NULL' ) ? 'SELECT * FROM bb_draft_no_such_table' : $sql;
			}
		);
		$suppress = $wpdb->suppress_errors( true );

		$daily       = bb_delete_orphaned_uploads( 'bp_media_saved', 'media', 'bb_media_delete_orphaned_attachments_continue' );
		$after_daily = wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' );
		wp_clear_scheduled_hook( 'bb_media_delete_orphaned_attachments_continue' );

		$follow_up       = $this->run_as_follow_up();
		$after_follow_up = wp_next_scheduled( 'bb_media_delete_orphaned_attachments_continue' );

		$wpdb->suppress_errors( $suppress );

		$this->assertFalse( $daily['complete'] );
		$this->assertNotFalse( $after_daily );
		$this->assertFalse( $follow_up['complete'] );
		$this->assertFalse( $after_follow_up );
		$this->assertNotNull( get_post( $id ) );
	}
}
