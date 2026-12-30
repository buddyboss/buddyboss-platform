<?php
/**
 * Parents above an activity, and the caches that are cleared through them (PROD-11121).
 *
 * @package BuddyBoss\Tests\Activity
 */

/**
 * Activity hierarchy.
 *
 * @group activity
 * @group cache
 * @group activity_hierarchy
 */
class BP_Tests_Activity_Hierarchy extends BP_UnitTestCase {

	/**
	 * Activity author.
	 *
	 * @var int
	 */
	protected $user_id;

	/**
	 * Create the author.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create();
	}

	/**
	 * Add an activity.
	 *
	 * @param array $args Activity arguments.
	 * @return int Activity ID.
	 */
	protected function activity( $args = array() ) {
		return (int) bp_activity_add(
			array_merge(
				array(
					'user_id'   => $this->user_id,
					'component' => 'activity',
					'type'      => 'activity_update',
					'content'   => 'post',
				),
				$args
			)
		);
	}

	/**
	 * Add a comment.
	 *
	 * @param int $root_id   Top-level activity ID.
	 * @param int $parent_id Parent activity ID.
	 * @param int $user_id   Comment author; defaults to the activity author.
	 * @return int Comment ID.
	 */
	protected function comment( $root_id, $parent_id, $user_id = 0 ) {
		return (int) bp_activity_new_comment(
			array(
				'activity_id' => $root_id,
				'parent_id'   => $parent_id,
				'content'     => 'comment',
				'user_id'     => $user_id ? $user_id : $this->user_id,
			)
		);
	}

	/**
	 * Add the activity of a blog post.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return int Activity ID.
	 */
	protected function blog_activity( $post_id ) {
		global $wpdb;

		$activity_id = $this->activity();

		// The blog post type is not registered as an activity type here, so store it directly.
		$wpdb->update(
			buddypress()->activity->table_name,
			array(
				'component'         => 'blogs',
				'type'              => 'new_blog_post',
				'item_id'           => 1,
				'secondary_item_id' => $post_id,
			),
			array( 'id' => $activity_id )
		);
		wp_cache_flush();

		return $activity_id;
	}

	/**
	 * Point an activity at another parent without the checks of the API.
	 *
	 * @param int $activity_id Activity ID.
	 * @param int $parent_id   New parent ID.
	 */
	protected function set_parent( $activity_id, $parent_id ) {
		global $wpdb;

		$wpdb->update( buddypress()->activity->table_name, array( 'secondary_item_id' => $parent_id ), array( 'id' => $activity_id ) );
		wp_cache_flush();
	}

	/**
	 * IDs of an uncached hierarchy lookup.
	 *
	 * @param int $activity_id Activity ID.
	 * @return array
	 */
	protected function chain( $activity_id ) {
		wp_cache_delete( 'bb_activity_hierarchy_' . $activity_id, 'bp_activity' );

		return wp_list_pluck( bb_get_activity_hierarchy( $activity_id ), 'id' );
	}

	/**
	 * Rows this connection has read so far.
	 *
	 * @return int
	 */
	protected function read_counter() {
		global $wpdb;

		return (int) array_sum( wp_list_pluck( $wpdb->get_results( "SHOW SESSION STATUS LIKE 'Handler_read%'" ), 'Value' ) );
	}

	/**
	 * Rows the database reads for an uncached hierarchy lookup.
	 *
	 * @param int $activity_id Activity ID.
	 * @return int
	 */
	protected function rows_read( $activity_id ) {
		wp_cache_delete( 'bb_activity_hierarchy_' . $activity_id, 'bp_activity' );

		// Reading the counter adds to it as well; measure that first and leave it out.
		$first  = $this->read_counter();
		$before = $this->read_counter();
		bb_get_activity_hierarchy( $activity_id );

		return $this->read_counter() - $before - ( $before - $first );
	}

	/**
	 * Store a comment count so a test can see whether it gets cleared.
	 *
	 * @param int[] $activity_ids Activity IDs.
	 */
	protected function seed_counts( $activity_ids ) {
		foreach ( $activity_ids as $activity_id ) {
			wp_cache_set( 'bp_activity_comment_count_' . $activity_id, 'seeded', 'bp_activity_comments' );
		}
	}

	/**
	 * Whether the seeded comment count is still stored.
	 *
	 * @param int $activity_id Activity ID.
	 * @return bool
	 */
	protected function count_is_stale( $activity_id ) {
		return 'seeded' === wp_cache_get( 'bp_activity_comment_count_' . $activity_id, 'bp_activity_comments' );
	}

	/**
	 * App cache groups that are purged while a callback runs.
	 *
	 * @param callable $callback Callback.
	 * @return string[]
	 */
	protected function purged_groups( $callback ) {
		require_once BP_TESTS_DIR . '/assets/bb-performance-cache-double.php';

		if ( ! property_exists( 'BuddyBoss\\Performance\\Cache', 'purged' ) ) {
			$this->markTestSkipped( 'The real App cache is loaded.' );
		}

		BuddyBoss\Performance\Cache::$purged = array();
		$callback();

		return BuddyBoss\Performance\Cache::$purged;
	}

	/**
	 * App cache groups of an activity.
	 *
	 * @param int    $activity_id Activity ID.
	 * @param string $permalink   Permalink of the activity.
	 * @return string[]
	 */
	protected function app_groups( $activity_id, $permalink ) {
		return array( 'bp-activity_' . $activity_id, 'bbapp-deeplinking_' . untrailingslashit( $permalink ) );
	}

	/**
	 * Nearest first, starting activity included, IDs as the database returns them.
	 */
	public function test_chain_goes_from_the_comment_up_to_the_post() {
		$post_id = $this->activity();
		$chain   = array( (string) $post_id );
		$parent  = $post_id;

		for ( $level = 0; $level < 6; $level++ ) {
			// Posting a comment limits the depth, older threads can be deeper.
			$parent = $this->activity(
				array(
					'type'              => 'activity_comment',
					'item_id'           => $post_id,
					'secondary_item_id' => $parent,
				)
			);
			array_unshift( $chain, (string) $parent );
		}

		$this->assertSame( $chain, $this->chain( $parent ) );
		$this->assertSame( array( array( 'id' => (string) $post_id ) ), bb_get_activity_hierarchy( $post_id ) );
		$this->assertSame( $chain, wp_list_pluck( wp_cache_get( 'bb_activity_hierarchy_' . $parent, 'bp_activity' ), 'id' ) );
	}

	/**
	 * Posts have no parent, so the lookup for ID 0 needs no query.
	 */
	public function test_no_parent_needs_no_query() {
		global $wpdb;

		$queries = $wpdb->num_queries;

		$this->assertSame( array(), bb_get_activity_hierarchy( 0 ) );
		$this->assertSame( array(), bb_get_activity_hierarchy( '' ) );
		$this->assertSame( array(), bb_get_activity_hierarchy( null ) );
		$this->assertSame( $queries, $wpdb->num_queries );
	}

	/**
	 * The size of the activity table must not matter, also when an activity is gone.
	 */
	public function test_lookup_reads_only_the_rows_of_the_chain() {
		self::factory()->activity->create_many( 60 );

		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id );
		$reply_id   = $this->comment( $post_id, $comment_id );

		$this->assertLessThan( 20, $this->rows_read( $reply_id ), 'reply' );
		$this->assertLessThan( 20, $this->rows_read( $reply_id + 1000 ), 'deleted activity' );
	}

	/**
	 * The chain ends at a parent that no longer exists.
	 */
	public function test_deleted_parent_ends_the_chain() {
		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id );

		$this->set_parent( $comment_id, $comment_id + 1000 );

		$this->assertSame( array( (string) $comment_id ), $this->chain( $comment_id ) );
		$this->assertSame( array(), $this->chain( $comment_id + 1000 ) );
	}

	/**
	 * Every photo, video and document of a post with several files has its own activity below the post.
	 *
	 * @dataProvider data_attachment_privacy
	 *
	 * @param string $privacy Privacy of the attachment activity.
	 */
	public function test_chain_continues_above_an_attachment_activity( $privacy ) {
		$post_id       = $this->activity();
		$attachment_id = $this->activity(
			array(
				'privacy'           => $privacy,
				'secondary_item_id' => $post_id,
			)
		);
		$comment_id    = $this->comment( $attachment_id, $attachment_id );

		$this->assertSame( array( (string) $attachment_id, (string) $post_id ), $this->chain( $attachment_id ) );
		$this->assertSame( array( (string) $comment_id, (string) $attachment_id, (string) $post_id ), $this->chain( $comment_id ) );
	}

	/**
	 * Attachment activity privacy values.
	 *
	 * @return array
	 */
	public function data_attachment_privacy() {
		return array(
			array( 'media' ),
			array( 'video' ),
			array( 'document' ),
		);
	}

	/**
	 * The secondary item of a blog activity is a WordPress post ID, which can equal an activity ID.
	 */
	public function test_chain_ends_at_a_blog_activity() {
		$unrelated_id = $this->activity();
		$blog_id      = $this->blog_activity( $unrelated_id );
		$comment_id   = $this->activity(
			array(
				'type'              => 'activity_comment',
				'item_id'           => $blog_id,
				'secondary_item_id' => $blog_id,
			)
		);

		$this->assertSame( array( (string) $comment_id, (string) $blog_id ), $this->chain( $comment_id ) );
	}

	/**
	 * Comments that are their own ancestor are returned once.
	 */
	public function test_circular_parents_end_the_chain() {
		$post_id = $this->activity();
		$first   = $this->comment( $post_id, $post_id );
		$second  = $this->comment( $post_id, $first );

		$this->set_parent( $first, $first );
		$this->assertSame( array( (string) $second, (string) $first ), $this->chain( $second ) );

		$this->set_parent( $first, $second );
		$this->assertSame( array( (string) $second, (string) $first ), $this->chain( $second ) );
	}

	/**
	 * A failed read must not be remembered as "no parents".
	 */
	public function test_failed_read_is_not_cached() {
		global $wpdb;

		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id );
		$table      = buddypress()->activity->table_name;
		$suppress   = $wpdb->suppress_errors( true );

		// Fail on the second level, after the comment itself was read.
		$break = function ( $query ) use ( $post_id, $table ) {
			return preg_match( "/WHERE id = {$post_id}\b/", $query ) ? str_replace( $table, $table . '_missing', $query ) : $query;
		};
		add_filter( 'query', $break );
		$failed = $this->chain( $comment_id );
		remove_filter( 'query', $break );
		$wpdb->suppress_errors( $suppress );

		$this->assertSame( array(), $failed );
		$this->assertSame( array( (string) $comment_id, (string) $post_id ), wp_list_pluck( bb_get_activity_hierarchy( $comment_id ), 'id' ) );
	}

	/**
	 * Deleting, spamming and unspamming a post still clears the post's own count.
	 */
	public function test_post_count_is_cleared_on_delete_spam_and_ham() {
		foreach ( array( 'bp_activity_mark_as_spam', 'bp_activity_mark_as_ham' ) as $callback ) {
			$activity = new BP_Activity_Activity( $this->activity() );
			$this->seed_counts( array( $activity->id ) );
			$callback( $activity );
			$this->assertFalse( $this->count_is_stale( $activity->id ), $callback );
		}

		$post_id = $this->activity();
		$this->seed_counts( array( $post_id ) );
		bp_activity_delete( array( 'id' => $post_id ) );
		$this->assertFalse( $this->count_is_stale( $post_id ), 'delete' );
	}

	/**
	 * Spamming a reply clears the count of every parent, and so does removing an attachment activity.
	 */
	public function test_parent_counts_are_cleared() {
		$post_id       = $this->activity();
		$attachment_id = $this->activity(
			array(
				'privacy'           => 'media',
				'secondary_item_id' => $post_id,
			)
		);
		$comment_id    = $this->comment( $attachment_id, $attachment_id );
		$reply_id      = $this->comment( $attachment_id, $comment_id );
		$chain         = array( $reply_id, $comment_id, $attachment_id, $post_id );

		$this->seed_counts( $chain );
		bb_activity_comment_reset_count( new BP_Activity_Activity( $reply_id ) );
		foreach ( $chain as $activity_id ) {
			$this->assertFalse( $this->count_is_stale( $activity_id ) );
		}

		$this->seed_counts( array( $post_id ) );
		bb_activity_comment_reset_count( new BP_Activity_Activity( $attachment_id ) );
		$this->assertFalse( $this->count_is_stale( $post_id ) );
	}

	/**
	 * A member's posts and comments are deleted in one batch: a post must not end the batch.
	 */
	public function test_bulk_delete_handles_every_activity() {
		$member_id  = self::factory()->user->create();
		$other_post = $this->activity();
		$own_post   = $this->activity( array( 'user_id' => $member_id ) );
		$comment_id = $this->comment( $other_post, $other_post, $member_id );

		$this->seed_counts( array( $own_post, $other_post, $comment_id ) );
		bp_activity_delete( array( 'user_id' => $member_id ) );

		$this->assertFalse( $this->count_is_stale( $own_post ) );
		$this->assertFalse( $this->count_is_stale( $comment_id ) );
		$this->assertFalse( $this->count_is_stale( $other_post ) );
	}

	/**
	 * The secondary item of a blog activity is not a parent, so no other activity is cleared.
	 */
	public function test_blog_activity_does_not_clear_an_unrelated_activity() {
		$unrelated_id = $this->activity();
		$blog_id      = $this->blog_activity( $unrelated_id );

		$this->seed_counts( array( $unrelated_id, $blog_id ) );
		bb_activity_comment_reset_count( new BP_Activity_Activity( $blog_id ) );

		$this->assertFalse( $this->count_is_stale( $blog_id ) );
		$this->assertTrue( $this->count_is_stale( $unrelated_id ) );
	}

	/**
	 * A reply can outlive its parent comment; deleting it still changes the count of the post.
	 */
	public function test_deleting_an_orphaned_reply_clears_the_post_count() {
		$member_id  = self::factory()->user->create();
		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id, $member_id );
		$reply_id   = $this->comment( $post_id, $comment_id );

		bp_activity_delete( array( 'user_id' => $member_id ) );
		$this->seed_counts( array( $post_id ) );
		bp_activity_delete(
			array(
				'id'   => $reply_id,
				'type' => 'activity_comment',
			)
		);

		$this->assertFalse( $this->count_is_stale( $post_id ) );
	}

	/**
	 * The permalink of a deleted activity can no longer be looked up, its App cache still has to go.
	 */
	public function test_app_cache_of_deleted_activities_is_purged() {
		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id );
		$expected   = array_merge(
			$this->app_groups( $post_id, bp_activity_get_permalink( $post_id ) ),
			$this->app_groups( $comment_id, bp_activity_get_permalink( $comment_id ) )
		);

		$purged = $this->purged_groups(
			function () use ( $post_id ) {
				bp_activity_delete( array( 'id' => $post_id ) );
			}
		);

		$this->assertSame( array(), array_diff( $expected, $purged ) );
	}

	/**
	 * Deleting a reply whose parent comment is gone also purges the App cache of the post.
	 */
	public function test_deleting_an_orphaned_reply_purges_the_app_cache_of_the_post() {
		$member_id  = self::factory()->user->create();
		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id, $member_id );
		$reply_id   = $this->comment( $post_id, $comment_id );
		$expected   = $this->app_groups( $post_id, bp_activity_get_permalink( $post_id ) );

		bp_activity_delete( array( 'user_id' => $member_id ) );
		$purged = $this->purged_groups(
			function () use ( $reply_id ) {
				bp_activity_delete(
					array(
						'id'   => $reply_id,
						'type' => 'activity_comment',
					)
				);
			}
		);

		$this->assertSame( array(), array_diff( $expected, $purged ) );
	}

	/**
	 * Comments of one post share their parents, which need to be cleared only once.
	 */
	public function test_shared_parents_are_purged_once() {
		$post_id    = $this->activity();
		$activities = array();

		for ( $i = 0; $i < 3; $i++ ) {
			$activities[] = new BP_Activity_Activity( $this->comment( $post_id, $post_id ) );
		}

		$purged = $this->purged_groups(
			function () use ( $activities ) {
				bb_activity_comment_reset_count( $activities );
			}
		);

		$this->assertCount( 1, array_keys( $purged, 'bp-activity_' . $post_id, true ) );
	}

	/**
	 * Parent lookups run while a callback runs.
	 *
	 * @param callable $callback Callback.
	 * @return int
	 */
	protected function parent_lookups( $callback ) {
		$lookups = 0;
		$counter = static function ( $query ) use ( &$lookups ) {
			// The current lookup, and the walk of earlier versions.
			if ( false !== strpos( $query, 'SELECT id, type, privacy, secondary_item_id FROM' ) || false !== strpos( $query, '@r := secondary_item_id' ) ) {
				++$lookups;
			}

			return $query;
		};

		add_filter( 'query', $counter );
		$callback();
		remove_filter( 'query', $counter );

		return $lookups;
	}

	/**
	 * A post or a blog activity has no parent, so clearing its counts reads no parent.
	 */
	public function test_activity_without_parent_needs_no_parent_lookup() {
		foreach ( array( 'bp_activity_mark_as_spam', 'bp_activity_mark_as_ham' ) as $callback ) {
			$activity = new BP_Activity_Activity( $this->activity() );
			$this->assertSame(
				0,
				$this->parent_lookups(
					static function () use ( $callback, $activity ) {
						$callback( $activity );
					}
				),
				$callback
			);
		}

		$post_id = $this->activity();
		$this->assertSame(
			0,
			$this->parent_lookups(
				static function () use ( $post_id ) {
					bp_activity_delete( array( 'id' => $post_id ) );
				}
			),
			'delete'
		);

		$blog_activity = new BP_Activity_Activity( $this->blog_activity( $this->activity() ) );
		$this->assertSame(
			0,
			$this->parent_lookups(
				static function () use ( $blog_activity ) {
					bb_activity_comment_reset_count( $blog_activity );
				}
			),
			'blog activity'
		);
	}

	/**
	 * A chain cached by an earlier version is gone after the update step, and the lookup builds the right one.
	 */
	public function test_update_step_clears_chains_cached_before_the_update() {
		$post_id    = $this->activity();
		$comment_id = $this->comment( $post_id, $post_id );

		// What an earlier version could have cached: the comment, then a WordPress post ID.
		wp_cache_set( 'bb_activity_hierarchy_' . $comment_id, array( array( 'id' => (string) $comment_id ), array( 'id' => '999999' ) ), 'bp_activity' );
		wp_cache_set( 'kept', 'yes', 'bp_activity_comments' );

		bb_update_to_activity_hierarchy_cache_reset();

		$this->assertFalse( wp_cache_get( 'bb_activity_hierarchy_' . $comment_id, 'bp_activity' ) );
		$this->assertSame( array( (string) $comment_id, (string) $post_id ), wp_list_pluck( bb_get_activity_hierarchy( $comment_id ), 'id' ) );

		// With group flush support only the bp_activity group is cleared.
		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			$this->assertSame( 'yes', wp_cache_get( 'kept', 'bp_activity_comments' ) );
		}
	}

	/**
	 * The update step purges the App API caches that hold access results built from the chain.
	 */
	public function test_update_step_purges_the_app_cache_of_activities_and_media() {
		require_once BP_TESTS_DIR . '/assets/bb-performance-cache-double.php';

		if ( ! property_exists( 'BuddyBoss\\Performance\\Cache', 'purged_components' ) ) {
			$this->markTestSkipped( 'The real App cache is loaded.' );
		}

		BuddyBoss\Performance\Cache::$purged_components = array();
		bb_update_to_activity_hierarchy_cache_reset();

		$this->assertSame( array( 'bp-activity', 'bp-media-photos', 'bp-document', 'bp-video' ), BuddyBoss\Performance\Cache::$purged_components );
	}

	/**
	 * Run the updater as a site that stores the given DB version, and return the App API cache
	 * components the cache reset purges, in the order they were purged.
	 *
	 * @param int $db_version Stored DB version.
	 * @return string[]
	 */
	protected function components_purged_by_the_updater( $db_version ) {
		require_once BP_TESTS_DIR . '/assets/bb-performance-cache-double.php';

		if ( ! property_exists( 'BuddyBoss\\Performance\\Cache', 'purged_components' ) ) {
			$this->markTestSkipped( 'The real App cache is loaded.' );
		}

		$bp     = buddypress();
		$raw    = $bp->db_version_raw;
		$stored = bp_get_option( '_bp_db_version' );

		// The stored and the raw version are equal, so only the version gates decide what runs.
		$bp->db_version_raw = $db_version;
		bp_update_option( '_bp_db_version', $db_version );

		BuddyBoss\Performance\Cache::$purged_components = array();
		bp_version_updater();
		$purged = BuddyBoss\Performance\Cache::$purged_components;

		$bp->db_version_raw = $raw;
		bp_update_option( '_bp_db_version', $stored );

		return array_values( array_intersect( $purged, array( 'bp-activity', 'bp-media-photos', 'bp-document', 'bp-video' ) ) );
	}

	/**
	 * The updater runs the cache reset for a site below the DB version of the step, and not again for a site on it.
	 *
	 * One version below is the case that matters: such a site has run every earlier step, so only
	 * the gate of this step can call the reset.
	 */
	public function test_updater_runs_the_cache_reset_once_below_its_db_version() {
		// The DB version of the step in bp_version_updater(). Change it here when the step is renumbered.
		$step_db_version = 23741;

		$this->assertSame(
			array( 'bp-activity', 'bp-media-photos', 'bp-document', 'bp-video' ),
			$this->components_purged_by_the_updater( $step_db_version - 1 )
		);

		$this->assertSame( array(), $this->components_purged_by_the_updater( $step_db_version ) );
	}
}
