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
}
