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
		delete_transient( 'bb_media_orphan_cleanup_lock' );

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
		set_transient( 'bb_media_orphan_cleanup_lock', 1, MINUTE_IN_SECONDS );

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
}
