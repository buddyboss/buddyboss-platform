<?php
/**
 * Tests for the forum subscription cleanup when a forum is attached to a group.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Attaching a forum to a group removes that forum's subscriptions, on the first attach as well as on a change.
 *
 * @group core
 * @group subscriptions
 * @group forums
 */
class BB_Tests_Subscriptions_Group_Forum_First_Attach extends BP_UnitTestCase {

	/**
	 * Skip when Forums or Groups is off: the cleanup does nothing then.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'forums' ) || ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Forums and Groups components must be active.' );
		}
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
	 * User IDs subscribed to a forum, read from the subscriptions table.
	 *
	 * @param int $forum_id Forum ID.
	 *
	 * @return int[]
	 */
	protected function subscriber_ids( $forum_id ) {
		global $wpdb;

		$table = BB_Subscriptions::get_subscription_tbl();

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$table} WHERE item_id = %d AND type = 'forum' ORDER BY user_id ASC", $forum_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Number of forum_id meta rows a group has.
	 *
	 * @param int $group_id Group ID.
	 *
	 * @return int
	 */
	protected function forum_meta_rows( $group_id ) {
		global $wpdb;

		$table = buddypress()->groups->table_name_groupmeta;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE group_id = %d AND meta_key = 'forum_id'", $group_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * A group that never had a forum: attaching one removes the subscriptions of the forum and its sub-forum.
	 */
	public function test_first_attach_removes_forum_and_sub_forum_subscriptions() {
		$member_1 = self::factory()->user->create();
		$member_2 = self::factory()->user->create();
		$forum    = $this->create_forum();
		$child    = $this->create_forum( $forum );

		bbp_add_user_forum_subscription( $member_1, $forum );
		bbp_add_user_forum_subscription( $member_2, $forum );
		bbp_add_user_forum_subscription( $member_1, $child );

		$this->assertSame( array( $member_1, $member_2 ), $this->subscriber_ids( $forum ) );
		$this->assertSame( array( $member_1 ), $this->subscriber_ids( $child ) );

		$group = (int) self::factory()->group->create();
		$this->assertSame( 0, $this->forum_meta_rows( $group ), 'The group has no forum_id meta before the attach.' );

		bbp_update_group_forum_ids( $group, array( $forum ) );

		$this->assertSame( 1, $this->forum_meta_rows( $group ) );
		$this->assertSame( array( $forum ), array_map( 'intval', bbp_get_group_forum_ids( $group ) ) );
		$this->assertSame( array(), $this->subscriber_ids( $forum ), 'The attached forum keeps no subscription.' );
		$this->assertSame( array(), $this->subscriber_ids( $child ), 'Its sub-forum keeps no subscription.' );
		$this->assertSame( array(), bbp_get_forum_subscribers( $forum ), 'The attached forum has no subscribers on the next read.' );
	}

	/**
	 * The first attach leaves the subscriptions of forums that are not attached alone.
	 */
	public function test_first_attach_keeps_other_forum_subscriptions() {
		$member = self::factory()->user->create();
		$forum  = $this->create_forum();
		$other  = $this->create_forum();

		bbp_add_user_forum_subscription( $member, $forum );
		bbp_add_user_forum_subscription( $member, $other );

		$group = (int) self::factory()->group->create();
		bbp_update_group_forum_ids( $group, array( $forum ) );

		$this->assertSame( array(), $this->subscriber_ids( $forum ) );
		$this->assertSame( array( $member ), $this->subscriber_ids( $other ), 'A forum that is not attached keeps its subscription.' );
	}

	/**
	 * A group that already has a forum: changing it removes the new forum's subscriptions and keeps the old forum's.
	 */
	public function test_change_of_forum_removes_new_forum_subscriptions() {
		$member    = self::factory()->user->create();
		$old_forum = $this->create_forum();
		$new_forum = $this->create_forum();

		$group = (int) self::factory()->group->create();
		bbp_update_group_forum_ids( $group, array( $old_forum ) );

		bbp_add_user_forum_subscription( $member, $old_forum );
		bbp_add_user_forum_subscription( $member, $new_forum );

		bbp_update_group_forum_ids( $group, array( $new_forum ) );

		$this->assertSame( 1, $this->forum_meta_rows( $group ), 'The change updates the existing row.' );
		$this->assertSame( array(), $this->subscriber_ids( $new_forum ) );
		$this->assertSame( array( $member ), $this->subscriber_ids( $old_forum ), 'The forum that was detached keeps its subscription.' );
	}

	/**
	 * Saving an empty forum list on a group that never had a forum removes nothing.
	 */
	public function test_empty_first_write_removes_nothing() {
		$member = self::factory()->user->create();
		$forum  = $this->create_forum();

		bbp_add_user_forum_subscription( $member, $forum );

		$group = (int) self::factory()->group->create();
		bbp_update_group_forum_ids( $group, array() );

		$this->assertSame( array(), bbp_get_group_forum_ids( $group ) );
		$this->assertSame( array( $member ), $this->subscriber_ids( $forum ) );
	}

	/**
	 * The cleanup sits on added_group_meta, and the old callback is no longer hooked anywhere.
	 */
	public function test_cleanup_is_hooked_after_the_group_meta_is_saved() {
		$this->assertSame( 10, has_action( 'added_group_meta', 'bb_remove_group_forum_subscriptions_added_group_meta' ) );
		$this->assertSame( 10, has_action( 'updated_group_meta', 'bb_remove_group_forum_topic_subscriptions_update_group_meta' ) );
		$this->assertFalse( has_action( 'add_group_meta', 'bb_remove_group_forum_topic_subscriptions_add_group_meta' ) );
		$this->assertFalse( has_action( 'added_group_meta', 'bb_remove_group_forum_topic_subscriptions_add_group_meta' ) );
	}

	/**
	 * The old callback still takes its three arguments, is marked deprecated, and still removes the
	 * subscriptions of a group whose forum is already saved.
	 *
	 * @expectedDeprecated bb_remove_group_forum_topic_subscriptions_add_group_meta
	 */
	public function test_deprecated_callback_keeps_its_three_arguments() {
		$member = self::factory()->user->create();
		$forum  = $this->create_forum();

		$group = (int) self::factory()->group->create();
		bbp_update_group_forum_ids( $group, array( $forum ) );

		// Subscribe after the attach, so only the direct call below can remove it.
		bbp_add_user_forum_subscription( $member, $forum );
		$this->assertSame( array( $member ), $this->subscriber_ids( $forum ) );

		bb_remove_group_forum_topic_subscriptions_add_group_meta( $group, 'forum_id', array( $forum ) );

		$this->assertSame( array(), $this->subscriber_ids( $forum ) );
	}
}
