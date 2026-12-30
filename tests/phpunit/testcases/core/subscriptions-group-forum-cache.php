<?php
/**
 * Tests for bb_delete_group_forum_topic_subscriptions() cache clearing.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Attaching a forum to a group removes that forum's subscriptions and clears only their cache keys.
 *
 * @group core
 * @group subscriptions
 * @group forums
 */
class BB_Tests_Subscriptions_Group_Forum_Cache extends BP_UnitTestCase {

	/**
	 * Skip when Forums or Groups is off: the function does nothing then.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'forums' ) || ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Forums and Groups components must be active.' );
		}

		// Attaching a forum to a group also updates the moderation suspend rows, whose callbacks clear the
		// whole object cache. Unhook them so these tests see only what the subscription cleanup clears.
		remove_action( 'bb_suspend_before_add_suspend', 'bb_moderation_clear_suspend_cache' );
		remove_action( 'bb_suspend_before_remove_suspend', 'bb_moderation_clear_suspend_cache' );
		remove_action( 'bb_suspend_hide_before', 'bb_moderation_clear_status_change_cache', 10 );
		remove_action( 'bb_suspend_unhide_before', 'bb_moderation_clear_status_change_cache', 10 );
	}

	/**
	 * Create a forum.
	 *
	 * @param int $parent_id Parent forum ID.
	 *
	 * @return int
	 */
	protected function create_forum( $parent_id = 0 ) {
		return (int) self::factory()->post->create(
			array(
				'post_type'   => bbp_get_forum_post_type(),
				'post_parent' => $parent_id,
				'post_status' => bbp_get_public_status_id(),
			)
		);
	}

	/**
	 * IDs of a forum's subscription rows.
	 *
	 * @param int $forum_id Forum ID.
	 *
	 * @return int[]
	 */
	protected function subscription_ids( $forum_id ) {
		global $wpdb;

		$table = BB_Subscriptions::get_subscription_tbl();

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE item_id = %d AND type = 'forum'", $forum_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Create a group that already has an (empty) forum_id meta, so attaching a forum runs the
	 * updated_group_meta path, as when a group's forum is changed in Manage > Forum.
	 *
	 * @return int
	 */
	protected function create_group_with_forum_meta() {
		$group = (int) self::factory()->group->create();
		groups_update_groupmeta( $group, 'forum_id', array() );

		return $group;
	}

	/**
	 * Attaching a forum (with a sub-forum) to a group deletes their subscriptions, clears those cache keys,
	 * and leaves every other cache entry in the same groups alone.
	 */
	public function test_attaching_forum_clears_only_its_subscription_keys() {
		$member = self::factory()->user->create();
		$forum  = $this->create_forum();
		$child  = $this->create_forum( $forum );
		$other  = $this->create_forum();

		bbp_add_user_forum_subscription( $member, $forum );
		bbp_add_user_forum_subscription( $member, $child );
		bbp_add_user_forum_subscription( $member, $other );

		// Prime the subscriber lists and the subscription objects.
		$this->assertSame( array( $member ), bbp_get_forum_subscribers( $forum ) );
		$this->assertSame( array( $member ), bbp_get_forum_subscribers( $child ) );
		$this->assertSame( array( $member ), bbp_get_forum_subscribers( $other ) );

		$deleted_ids = array_merge( $this->subscription_ids( $forum ), $this->subscription_ids( $child ) );
		$kept_ids    = $this->subscription_ids( $other );
		$this->assertCount( 2, $deleted_ids );
		$this->assertCount( 1, $kept_ids );

		foreach ( array_merge( $deleted_ids, $kept_ids ) as $id ) {
			new BB_Subscriptions( $id );
			$this->assertNotFalse( wp_cache_get( $id, 'bb_subscriptions' ) );
		}

		// Unrelated keys in the two groups the old code flushed.
		wp_cache_set( 'bb_sentinel', 'kept', 'bbpress_users' );
		wp_cache_set( 'bb_sentinel', 'kept', 'bb_subscriptions' );

		$group = $this->create_group_with_forum_meta();
		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertSame( array(), $this->subscription_ids( $forum ) );
		$this->assertSame( array(), $this->subscription_ids( $child ) );
		$this->assertSame( $kept_ids, $this->subscription_ids( $other ) );

		$this->assertSame( array(), bbp_get_forum_subscribers( $forum ), 'The attached forum has no subscribers on the next read.' );
		$this->assertSame( array(), bbp_get_forum_subscribers( $child ), 'Its sub-forum has no subscribers on the next read.' );
		$this->assertSame( array( $member ), bbp_get_forum_subscribers( $other ) );

		foreach ( $deleted_ids as $id ) {
			$this->assertFalse( wp_cache_get( $id, 'bb_subscriptions' ), 'Deleted subscription objects are not served from cache.' );
		}
		foreach ( $kept_ids as $id ) {
			$this->assertNotFalse( wp_cache_get( $id, 'bb_subscriptions' ), 'Other subscription objects stay cached.' );
		}

		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bbpress_users' ), 'The bbpress_users group is not flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bb_subscriptions' ), 'The bb_subscriptions group is not flushed.' );
	}

	/**
	 * The subscription list query cache is invalidated, so a list read before the change is not served after it.
	 */
	public function test_attaching_forum_invalidates_subscription_list_queries() {
		$member = self::factory()->user->create();
		$forum  = $this->create_forum();

		bbp_add_user_forum_subscription( $member, $forum );

		$args   = array(
			'type'    => 'forum',
			'item_id' => $forum,
			'user_id' => false,
			'fields'  => 'id',
		);
		$before = bb_get_subscriptions( $args, true );
		$this->assertCount( 1, $before['subscriptions'] );

		$group = $this->create_group_with_forum_meta();
		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$after = bb_get_subscriptions( $args, true );
		$this->assertSame( array(), $after['subscriptions'] );
	}

	/**
	 * Count the single cache deletes made while attaching a forum with the given number of subscribers.
	 * Deletes made inside one batched wp_cache_delete_multiple() call are not counted.
	 *
	 * @param int $subscribers Number of members subscribed to the forum.
	 *
	 * @return int
	 */
	protected function single_cache_deletes_for_attach( $subscribers ) {
		global $wp_object_cache;

		$forum = $this->create_forum();
		foreach ( self::factory()->user->create_many( $subscribers ) as $member ) {
			bbp_add_user_forum_subscription( $member, $forum );
		}
		$group = $this->create_group_with_forum_meta();

		$counting = new class() extends WP_Object_Cache {
			/**
			 * Single deletes made outside a batched delete.
			 *
			 * @var int
			 */
			public $single_deletes = 0;

			/**
			 * Whether a batched delete is running.
			 *
			 * @var bool
			 */
			private $in_batch = false;

			/**
			 * Count a single delete.
			 *
			 * @param int|string $key        Cache key.
			 * @param string     $group      Cache group.
			 * @param bool       $deprecated Unused.
			 *
			 * @return bool
			 */
			public function delete( $key, $group = 'default', $deprecated = false ) {
				if ( ! $this->in_batch ) {
					++$this->single_deletes;
				}

				return parent::delete( $key, $group, $deprecated );
			}

			/**
			 * Run a batched delete without counting its keys.
			 *
			 * @param array  $keys  Cache keys.
			 * @param string $group Cache group.
			 *
			 * @return bool[]
			 */
			public function delete_multiple( array $keys, $group = '' ) {
				$this->in_batch = true;
				$result         = parent::delete_multiple( $keys, $group );
				$this->in_batch = false;

				return $result;
			}
		};

		$original        = $wp_object_cache;
		$wp_object_cache = $counting; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$wp_object_cache = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertSame( array(), $this->subscription_ids( $forum ) );

		return $counting->single_deletes;
	}

	/**
	 * The cache keys of the deleted subscriptions are cleared in batches, so the number of cache round trips
	 * does not grow with the number of subscribers.
	 */
	public function test_attaching_forum_clears_subscription_keys_in_batches() {
		$this->assertSame(
			$this->single_cache_deletes_for_attach( 2 ),
			$this->single_cache_deletes_for_attach( 20 ),
			'Single cache deletes do not grow with the number of subscriptions.'
		);
	}

	/**
	 * Insert forum subscription rows directly, as many as a busy forum has, and cache an object for each.
	 *
	 * @param int $forum_id Forum ID.
	 * @param int $count    Number of rows.
	 *
	 * @return int[] The new row IDs, ascending.
	 */
	protected function seed_subscriptions( $forum_id, $count ) {
		global $wpdb;

		$table   = BB_Subscriptions::get_subscription_tbl();
		$blog_id = get_current_blog_id();
		$member  = self::factory()->user->create();

		for ( $i = 0; $i < $count; $i += 500 ) {
			$values = array();
			$end    = min( $count, $i + 500 );
			for ( $j = $i; $j < $end; $j++ ) {
				$values[] = $wpdb->prepare( "(%d, %d, 'forum', %d, 0, 1, %s)", $blog_id, $member, $forum_id, current_time( 'mysql', true ) );
			}
			$wpdb->query( "INSERT INTO {$table} (blog_id, user_id, type, item_id, secondary_item_id, status, date_recorded) VALUES " . implode( ',', $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		$ids = $this->subscription_ids( $forum_id );
		sort( $ids );

		foreach ( $ids as $id ) {
			wp_cache_set( $id, (object) array( 'id' => $id ), 'bb_subscriptions' );
		}
		wp_cache_set( 'bbp_get_forum_subscribers_' . $forum_id, array( $member ), 'bbpress_users' );

		return $ids;
	}

	/**
	 * Record the DELETE statements run on the subscriptions table, optionally rewriting them.
	 *
	 * @param callable|null $rewrite Receives ( $query, $delete_number ) and returns the query to run.
	 *
	 * @return ArrayObject The DELETE statements as they arrived, filled while the filter is hooked.
	 */
	protected function watch_subscription_deletes( $rewrite = null ) {
		$table   = BB_Subscriptions::get_subscription_tbl();
		$deletes = new ArrayObject();
		$selects = 0;

		add_filter(
			'query',
			function ( $query ) use ( $table, $deletes, &$selects, $rewrite ) {
				if ( 0 === strpos( $query, "SELECT id FROM {$table} WHERE item_id IN" ) ) {
					++$selects;
					if ( $selects > 50 ) {
						throw new RuntimeException( 'The subscription cleanup does not stop selecting batches.' );
					}
				}

				if ( 0 === strpos( $query, "DELETE FROM {$table}" ) ) {
					$deletes->append( $query );
					if ( $rewrite ) {
						$query = call_user_func( $rewrite, $query, count( $deletes ) );
					}
				}

				return $query;
			}
		);

		return $deletes;
	}

	/**
	 * More rows than one batch are all deleted, in DELETE statements of at most 500 IDs each, with every
	 * deleted row's cached object cleared and another forum's rows and keys left alone.
	 */
	public function test_attaching_forum_deletes_more_than_one_batch() {
		$forum = $this->create_forum();
		$other = $this->create_forum();

		$deleted_ids = $this->seed_subscriptions( $forum, 1201 );
		$kept_ids    = $this->seed_subscriptions( $other, 3 );
		$this->assertCount( 1201, $deleted_ids );

		$group   = $this->create_group_with_forum_meta();
		$deletes = $this->watch_subscription_deletes();

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertSame( array(), $this->subscription_ids( $forum ), 'Every row of the attached forum is deleted.' );
		$this->assertEqualSets( $kept_ids, $this->subscription_ids( $other ), 'Another forum keeps its rows.' );

		$this->assertCount( 3, $deletes, '1,201 rows are deleted in three batches.' );
		foreach ( $deletes as $delete ) {
			$this->assertMatchesRegularExpression( '/WHERE id IN \(([0-9]+,){0,499}[0-9]+\) AND item_id IN \(/', $delete, 'Each DELETE names at most 500 row IDs, limited to the attached forums.' );
		}

		foreach ( $deleted_ids as $id ) {
			$this->assertFalse( wp_cache_get( $id, 'bb_subscriptions' ), "Deleted subscription {$id} is not served from cache." );
		}
		foreach ( $kept_ids as $id ) {
			$this->assertNotFalse( wp_cache_get( $id, 'bb_subscriptions' ), 'Another forum\'s subscription objects stay cached.' );
		}

		$this->assertFalse( wp_cache_get( 'bbp_get_forum_subscribers_' . $forum, 'bbpress_users' ) );
		$this->assertNotFalse( wp_cache_get( 'bbp_get_forum_subscribers_' . $other, 'bbpress_users' ), 'Another forum keeps its subscriber list.' );
	}

	/**
	 * When a batch DELETE fails, the cleanup stops: later batches are not deleted, the failed batch keeps its
	 * cached objects, and the call returns.
	 */
	public function test_failed_batch_delete_stops_the_cleanup() {
		global $wpdb;

		$forum = $this->create_forum();
		$ids   = $this->seed_subscriptions( $forum, 1201 );
		$group = $this->create_group_with_forum_meta();
		$table = BB_Subscriptions::get_subscription_tbl();

		$deletes = $this->watch_subscription_deletes(
			function ( $query, $number ) use ( $table ) {
				return 2 === $number ? "DELETE FROM {$table} WHERE no_such_column = 1" : $query;
			}
		);

		$suppress = $wpdb->suppress_errors( true );
		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );
		$wpdb->suppress_errors( $suppress );

		$this->assertCount( 2, $deletes, 'No DELETE runs after the failed one.' );

		$left = $this->subscription_ids( $forum );
		sort( $left );
		$this->assertSame( array_slice( $ids, 500 ), $left, 'Only the first batch is deleted.' );

		foreach ( array_slice( $ids, 0, 500 ) as $id ) {
			$this->assertFalse( wp_cache_get( $id, 'bb_subscriptions' ), 'The deleted batch is cleared from cache.' );
		}
		foreach ( $left as $id ) {
			$this->assertNotFalse( wp_cache_get( $id, 'bb_subscriptions' ), 'Rows that were not deleted keep their cached objects.' );
		}

		$this->assertFalse( wp_cache_get( 'bbp_get_forum_subscribers_' . $forum, 'bbpress_users' ), 'The subscriber list is still cleared.' );
	}

	/**
	 * A row added to the attached forum while the batches run is picked up by a later batch.
	 */
	public function test_row_added_during_cleanup_is_deleted() {
		global $wpdb;

		$forum  = $this->create_forum();
		$other  = $this->create_forum();
		$member = self::factory()->user->create();
		$this->seed_subscriptions( $forum, 501 );
		$group = $this->create_group_with_forum_meta();
		$table = BB_Subscriptions::get_subscription_tbl();

		$inserted = false;
		$deletes  = $this->watch_subscription_deletes();
		add_filter(
			'query',
			function ( $query ) use ( $wpdb, $table, $forum, $other, $member, $deletes, &$inserted ) {
				// After the first batch, before the next SELECT, a member subscribes to both forums.
				if ( ! $inserted && 1 === count( $deletes ) && 0 === strpos( $query, "SELECT id FROM {$table} WHERE item_id IN" ) ) {
					$inserted = true;
					bbp_add_user_forum_subscription( $member, $forum );
					bbp_add_user_forum_subscription( $member, $other );
				}

				return $query;
			}
		);

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertTrue( $inserted );
		$this->assertSame( array(), $this->subscription_ids( $forum ), 'The row added mid-cleanup is deleted too.' );
		$this->assertCount( 1, $this->subscription_ids( $other ), 'Another forum keeps the row added mid-cleanup.' );
	}

	/**
	 * A row of the batch that is moved to another forum between the batch SELECT and its DELETE is kept,
	 * because the DELETE still requires the attached forums.
	 */
	public function test_row_moved_to_another_forum_before_its_delete_is_kept() {
		global $wpdb;

		$forum = $this->create_forum();
		$other = $this->create_forum();
		$ids   = $this->seed_subscriptions( $forum, 3 );
		$group = $this->create_group_with_forum_meta();
		$table = BB_Subscriptions::get_subscription_tbl();
		$moved = (int) $ids[1];

		$this->watch_subscription_deletes(
			function ( $query, $number ) use ( $wpdb, $table, $other, $moved ) {
				// The batch was already selected; move one of its rows to another forum before the DELETE runs.
				if ( 1 === $number ) {
					$wpdb->update( $table, array( 'item_id' => $other ), array( 'id' => $moved ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Test fixture: change the row behind the cleanup's back.
				}

				return $query;
			}
		);

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertSame( array(), $this->subscription_ids( $forum ), 'The attached forum has no rows left.' );
		$this->assertSame( array( $moved ), array_map( 'intval', $this->subscription_ids( $other ) ), 'The row moved to another forum is kept.' );
	}

	/**
	 * A batch DELETE that succeeds but removes no row does not make the cleanup select the same batch again:
	 * the ID cursor moves on and the loop ends after the last short batch.
	 */
	public function test_batch_delete_removing_no_rows_does_not_repeat_the_batch() {
		$forum = $this->create_forum();
		$ids   = $this->seed_subscriptions( $forum, 1201 );
		$group = $this->create_group_with_forum_meta();

		// Every DELETE succeeds but matches nothing.
		$deletes = $this->watch_subscription_deletes(
			function ( $query ) {
				return $query . ' AND 1 = 0';
			}
		);

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertCount( 3, $deletes, 'Each of the three batches is tried once.' );

		$left = $this->subscription_ids( $forum );
		sort( $left );
		$this->assertSame( $ids, $left, 'No row was removed.' );
	}

	/**
	 * With a forum and a sub-forum whose subscription IDs interleave across more than one batch, every row
	 * of both is deleted. Whether a server would return such rows out of ID order without the ORDER BY depends
	 * on its query plan (MySQL 5.7 here returns them in ID order either way), so this guards the result.
	 */
	public function test_interleaved_forum_and_subforum_rows_are_all_deleted() {
		global $wpdb;

		$forum   = $this->create_forum();
		$child   = $this->create_forum( $forum );
		$other   = $this->create_forum();
		$member  = self::factory()->user->create();
		$table   = BB_Subscriptions::get_subscription_tbl();
		$blog_id = get_current_blog_id();

		// 602 rows alternating between the forum and its sub-forum, plus one row on another forum.
		$values = array();
		for ( $i = 0; $i < 602; $i++ ) {
			$values[] = $wpdb->prepare( "(%d, %d, 'forum', %d, 0, 1, %s)", $blog_id, $member, ( 0 === $i % 2 ) ? $child : $forum, current_time( 'mysql', true ) );
		}
		$values[] = $wpdb->prepare( "(%d, %d, 'forum', %d, 0, 1, %s)", $blog_id, $member, $other, current_time( 'mysql', true ) );
		$wpdb->query( "INSERT INTO {$table} (blog_id, user_id, type, item_id, secondary_item_id, status, date_recorded) VALUES " . implode( ',', $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->assertCount( 301, $this->subscription_ids( $forum ) );
		$this->assertCount( 301, $this->subscription_ids( $child ) );

		$group = $this->create_group_with_forum_meta();
		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		$this->assertSame( array(), $this->subscription_ids( $forum ), 'Every row of the forum is deleted.' );
		$this->assertSame( array(), $this->subscription_ids( $child ), 'Every row of the sub-forum is deleted.' );
		$this->assertCount( 1, $this->subscription_ids( $other ), 'Another forum keeps its row.' );
	}

	/**
	 * The batch size can be changed with the bb_delete_group_forum_subscriptions_batch_size filter.
	 */
	public function test_batch_size_filter_sets_rows_per_delete() {
		$forum = $this->create_forum();
		$this->seed_subscriptions( $forum, 5 );
		$group = $this->create_group_with_forum_meta();

		$filter = function () {
			return 2;
		};
		add_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );
		$deletes = $this->watch_subscription_deletes();

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		remove_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );

		$this->assertCount( 3, $deletes, 'Five rows with a batch size of 2 take three DELETEs.' );
		$this->assertSame( array(), $this->subscription_ids( $forum ), 'Every row is deleted.' );
	}

	/**
	 * Values a batch size filter callback can return that are not a usable batch size.
	 *
	 * @return array[]
	 */
	public function data_unusable_batch_sizes() {
		return array(
			'zero'               => array( 0 ),
			'negative'           => array( -3 ),
			'non-numeric string' => array( 'abc' ),
		);
	}

	/**
	 * A batch size filter that returns less than 1 is floored at 1: the cleanup raises no error and deletes
	 * every row, one row per DELETE.
	 *
	 * @dataProvider data_unusable_batch_sizes
	 *
	 * @param mixed $batch_size The value the filter callback returns.
	 */
	public function test_batch_size_filter_below_one_deletes_one_row_per_delete( $batch_size ) {
		$forum = $this->create_forum();
		$this->seed_subscriptions( $forum, 3 );
		$group = $this->create_group_with_forum_meta();

		$filter = function () use ( $batch_size ) {
			return $batch_size;
		};
		add_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );
		$deletes = $this->watch_subscription_deletes();

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		remove_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );

		$this->assertCount( 3, $deletes, 'Three rows with a batch size floored at 1 take three DELETEs.' );
		foreach ( $deletes as $delete ) {
			$this->assertMatchesRegularExpression( '/WHERE id IN \([0-9]+\) AND item_id IN \(/', $delete, 'Each DELETE names one row ID.' );
		}
		$this->assertSame( array(), $this->subscription_ids( $forum ), 'Every row is deleted.' );
		$this->assertFalse( wp_cache_get( 'bbp_get_forum_subscribers_' . $forum, 'bbpress_users' ), 'The subscriber list is cleared.' );
	}

	/**
	 * Each batch is the lowest remaining IDs even when the server reads the rows through the item_id index,
	 * which returns them forum by forum instead of in ID order.
	 *
	 * The sub-forum's rows are inserted before the forum's, so they have the lower IDs, while the forum has the
	 * lower item_id. Which index a server picks for the batch SELECT depends on its statistics, so the test adds
	 * an index hint to that SELECT to pin the item_id index. A batch taken in that index's order would be the
	 * forum's rows; the cursor would then move past the sub-forum's lower IDs and leave those rows behind.
	 */
	public function test_batches_follow_id_order_when_rows_are_read_through_the_forum_index() {
		$forum = $this->create_forum();
		$child = $this->create_forum( $forum );
		$other = $this->create_forum();
		$table = BB_Subscriptions::get_subscription_tbl();
		$this->assertLessThan( $child, $forum, 'The forum sorts before its sub-forum in the item_id index.' );

		$child_ids = $this->seed_subscriptions( $child, 2 );
		$forum_ids = $this->seed_subscriptions( $forum, 2 );
		$kept_ids  = $this->seed_subscriptions( $other, 3 );
		$this->assertLessThan( min( $forum_ids ), max( $child_ids ), 'The sub-forum rows have the lower IDs.' );

		$group   = $this->create_group_with_forum_meta();
		$selects = array();
		$hint    = function ( $query ) use ( $table, &$selects ) {
			if ( 0 === strpos( $query, "SELECT id FROM {$table} WHERE item_id IN" ) ) {
				$selects[] = $query;
				$query     = str_replace( "FROM {$table} WHERE", "FROM {$table} FORCE INDEX (item_id) WHERE", $query );
			}

			return $query;
		};
		$filter  = function () {
			return 2;
		};
		$deletes = $this->watch_subscription_deletes();
		add_filter( 'query', $hint );
		add_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );

		groups_update_groupmeta( $group, 'forum_id', array( $forum ) );

		remove_filter( 'bb_delete_group_forum_subscriptions_batch_size', $filter );
		remove_filter( 'query', $hint );

		$this->assertSame( array(), $this->subscription_ids( $child ), 'Every row of the sub-forum is deleted.' );
		$this->assertSame( array(), $this->subscription_ids( $forum ), 'Every row of the forum is deleted.' );
		$this->assertEqualSets( $kept_ids, $this->subscription_ids( $other ), 'Another forum keeps its rows.' );

		$this->assertCount( 2, $deletes, 'Four rows with a batch size of 2 take two DELETEs.' );
		$this->assertStringContainsString( 'WHERE id IN (' . implode( ',', $child_ids ) . ') AND', $deletes[0], 'The first batch is the lowest IDs, the sub-forum rows.' );
		$this->assertStringContainsString( 'WHERE id IN (' . implode( ',', $forum_ids ) . ') AND', $deletes[1], 'The second batch is the forum rows.' );

		// The order is asked for in the query itself, not left to the index the server happens to use.
		$this->assertCount( 3, $selects, 'Two full batches and one empty read.' );
		foreach ( $selects as $select ) {
			$this->assertStringContainsString( ' ORDER BY id ASC LIMIT 2', $select, 'Each batch is read in ID order.' );
		}
	}
}
