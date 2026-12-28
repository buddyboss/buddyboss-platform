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
	 * Make one member block another.
	 *
	 * @param int $member  The member who blocks.
	 * @param int $blocked The member who is blocked.
	 */
	protected function block_member( $member, $blocked ) {
		self::set_current_user( $member );
		bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'PROD-11158',
			)
		);
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked ) );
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
		$friend = self::factory()->user->create();

		// An unread notification the migration does not touch, with its object cached.
		$from_friend = $this->add_notification( $member, $friend, 'friends', 'bb_connections_new_request' );
		bp_notifications_get_notification( $from_friend );
		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ) );

		// Keys in the group the old code flushed, in the member's own notification group, and another member's.
		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $member, 'kept', 'bp_notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );

		$this->run_migration_for( $member );

		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ), 'An untouched notification object stays cached.' );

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

		$this->block_member( $member, $blocked );

		$from_blocked = $this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );
		$from_friend  = $this->add_notification( $member, $friend, 'friends', 'bb_connections_new_request' );

		// Cache the unread count, the way a page load with the notification bell does.
		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ) );

		// Cache both notification objects, the way a single notification read does.
		$this->assertSame( 1, (int) bp_notifications_get_notification( $from_blocked )->is_new );
		$this->assertSame( 1, (int) bp_notifications_get_notification( $from_friend )->is_new );

		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $from_blocked ), 'The notification from the blocked member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'Other notifications stay unread.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ), 'The cached count follows the update.' );
		$this->assertSame( 0, (int) bp_notifications_get_notification( $from_blocked )->is_new, 'The cached object of the marked row follows the update.' );
		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ), 'The untouched notification object stays cached.' );
		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bp-notifications' ), 'No cache group may be flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ), 'Other members keep their cache.' );
	}

	/**
	 * A member who already ran the migration is skipped entirely.
	 */
	public function test_member_who_already_migrated_is_skipped() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$this->block_member( $member, $blocked );

		$notification = $this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );
		update_user_meta( $member, 'bb_read_notification_migration', true );

		bb_notification_read_for_moderated_members();

		$this->assertSame( 1, $this->is_new_in_db( $notification ) );
	}

	/**
	 * When rows are marked read, the member's API notification cache is purged, and nothing else in the API
	 * cache; a member with nothing to migrate leaves the API cache alone.
	 */
	public function test_marked_read_rows_purge_the_member_api_notification_cache_only() {
		global $wpdb;

		if ( ! class_exists( 'BuddyBoss\Performance\Cache' ) ) {
			$cache_file = buddypress()->plugin_dir . 'bp-performance/classes/class-cache.php';
			if ( ! file_exists( $cache_file ) ) {
				$this->markTestSkipped( 'The API cache class is not available.' );
			}
			require_once $cache_file;
		}

		// The test suite does not install the API cache table; the test case turns this into a temporary table.
		$table = $wpdb->prefix . 'bb_performance_cache';
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$table} ( id bigint(20) NOT NULL AUTO_INCREMENT, user_id bigint(20) NOT NULL DEFAULT 0, blog_id bigint(20) NOT NULL DEFAULT 0, cache_name varchar(1000) NOT NULL, cache_group varchar(200) NOT NULL, cache_value mediumtext DEFAULT NULL, cache_expire datetime DEFAULT '0000-00-00 00:00:00' NOT NULL, PRIMARY KEY (id) )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

		$member   = self::factory()->user->create();
		$blocked  = self::factory()->user->create();
		$unmoved  = self::factory()->user->create();
		$add_row  = function ( $user_id, $group ) use ( $wpdb, $table ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$table,
				array(
					'user_id'      => $user_id,
					'cache_name'   => 'prod_11158_' . $user_id . '_' . $group,
					'cache_group'  => $group,
					'cache_value'  => 'x',
					'cache_expire' => gmdate( 'Y-m-d H:i:s', time() + HOUR_IN_SECONDS ),
				)
			);
		};
		$rows_for = function ( $user_id ) use ( $wpdb, $table ) {
			return $wpdb->get_col( $wpdb->prepare( "SELECT cache_group FROM {$table} WHERE user_id = %d ORDER BY cache_group", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		};

		$add_row( $member, 'bp-notifications' );
		$add_row( $member, 'bp-activity' );
		$add_row( $unmoved, 'bp-notifications' );

		$this->block_member( $member, $blocked );
		$this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );

		// A member with nothing to migrate leaves the API cache alone.
		$this->run_migration_for( $unmoved );
		$this->assertSame( array( 'bp-notifications' ), $rows_for( $unmoved ) );

		$this->run_migration_for( $member );
		$this->assertSame( array( 'bp-activity' ), $rows_for( $member ), 'Only the member\'s API notification cache is purged.' );
		$this->assertSame( array( 'bp-notifications' ), $rows_for( $unmoved ), 'Other members keep their API cache.' );
	}

	/**
	 * When the migration's queries fail, the migration stays open and runs again on the next request.
	 */
	public function test_failed_query_leaves_the_migration_open() {
		global $wpdb;

		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$this->block_member( $member, $blocked );
		$notification = $this->add_notification( $member, $blocked, 'friends', 'bb_connections_new_request' );
		bp_notifications_get_notification( $notification );

		$table = buddypress()->notifications->table_name;

		foreach ( array( 'SELECT', 'UPDATE' ) as $statement ) {
			$break_query = function ( $query ) use ( $statement, $table ) {
				if ( 0 === strpos( ltrim( $query ), $statement ) && false !== strpos( $query, $table ) && false !== strpos( $query, 'is_new = 1' ) ) {
					return 'SELECT * FROM prod_11158_missing_table';
				}

				return $query;
			};

			add_filter( 'query', $break_query );
			$suppress = $wpdb->suppress_errors( true );
			$this->run_migration_for( $member );
			$wpdb->suppress_errors( $suppress );
			remove_filter( 'query', $break_query );

			$this->assertSame( '', get_user_meta( $member, 'bb_read_notification_migration', true ), "A failed {$statement} leaves the migration open." );
			$this->assertSame( 1, $this->is_new_in_db( $notification ) );
			$this->assertNotFalse( wp_cache_get( $notification, 'bp_notifications' ), "A failed {$statement} does no cache work." );
		}

		// The next request completes it.
		self::set_current_user( $member );
		bb_notification_read_for_moderated_members();

		$this->assertTrue( (bool) get_user_meta( $member, 'bb_read_notification_migration', true ) );
		$this->assertSame( 0, $this->is_new_in_db( $notification ) );
	}
}
