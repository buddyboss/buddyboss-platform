<?php
/**
 * Tests for bb_notification_read_for_moderated_members().
 *
 * @package BuddyBoss\Tests
 */

/**
 * The per-member migration that marks connection notifications from moderated members as read.
 *
 * @group notifications
 * @group moderation
 */
class BB_Tests_Notifications_Read_For_Moderated_Members extends BP_UnitTestCase {

	/**
	 * Skip when the moderation component is off: the migration returns early then.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		// Member blocking must be on for bp_moderation_add() to block a member.
		update_option( 'bpm_blocking_member_blocking', 1 );
	}

	/**
	 * Add one notification for a member.
	 *
	 * @param int    $user_id   Recipient.
	 * @param int    $item_id   Item ID (the other member for connection notifications).
	 * @param string $component Component name.
	 * @param string $action    Component action.
	 *
	 * @return int Notification ID.
	 */
	protected function add_notification( $user_id, $item_id, $component, $action ) {
		return (int) bp_notifications_add_notification(
			array(
				'user_id'           => $user_id,
				'item_id'           => $item_id,
				'secondary_item_id' => $item_id,
				'component_name'    => $component,
				'component_action'  => $action,
				'date_notified'     => bp_core_current_time(),
				'is_new'            => 1,
				'allow_duplicate'   => true,
			)
		);
	}

	/**
	 * Read the is_new column of a notification from the database.
	 *
	 * @param int $notification_id Notification ID.
	 *
	 * @return int
	 */
	protected function is_new_in_db( $notification_id ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT is_new FROM {$table} WHERE id = %d", $notification_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Run the migration for a member who has not run it yet.
	 *
	 * @param int $user_id Member ID.
	 */
	protected function run_migration_for( $user_id ) {
		self::set_current_user( $user_id );
		delete_user_meta( $user_id, 'bb_read_notification_migration' );

		bb_notification_read_for_moderated_members();
	}

	/**
	 * A member with nothing to migrate gets the meta and no cache work at all.
	 */
	public function test_member_with_nothing_to_migrate_leaves_every_cache_in_place() {
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();

		// Keys in the group the old code flushed, in the member's own notification group, and another member's.
		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $member, 'kept', 'bp_notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );

		$this->run_migration_for( $member );

		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bp-notifications' ), 'No cache group may be flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $member, 'bp_notifications' ), 'Nothing changed, so the member cache stays.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ) );
		$this->assertTrue( (bool) get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * When rows are marked read, the member's unread count is correct on the next read and
	 * nothing outside that member's caches is cleared.
	 */
	public function test_marked_read_rows_refresh_the_member_count_only() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();
		$other   = self::factory()->user->create();

		self::set_current_user( $member );
		bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'PROD-11158',
			)
		);
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked ) );

		$from_blocked = $this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );
		$from_friend  = $this->add_notification( $member, $friend, 'friends', 'bb_connections_new_request' );

		// Cache the unread count, the way a page load with the notification bell does.
		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ) );

		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $from_blocked ), 'The notification from the blocked member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'Other notifications stay unread.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ), 'The cached count follows the update.' );
		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bp-notifications' ), 'No cache group may be flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ), 'Other members keep their cache.' );
	}

	/**
	 * A member who already ran the migration is skipped entirely.
	 */
	public function test_member_who_already_migrated_is_skipped() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		self::set_current_user( $member );
		bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'PROD-11158',
			)
		);

		$notification = $this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );
		update_user_meta( $member, 'bb_read_notification_migration', true );

		bb_notification_read_for_moderated_members();

		$this->assertSame( 1, $this->is_new_in_db( $notification ) );
	}
}
