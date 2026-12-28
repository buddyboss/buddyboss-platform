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
	 * Add many unread connection-request notifications for a member in one insert.
	 *
	 * @param int $user_id Recipient.
	 * @param int $item_id The other member.
	 * @param int $count   How many rows to add.
	 *
	 * @return int[] Notification IDs, ascending.
	 */
	protected function add_notifications_in_bulk( $user_id, $item_id, $count ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;
		$row   = $wpdb->prepare( '( %d, %d, %d, %s, %s, %s, 1 )', $user_id, $item_id, $item_id, 'friends', 'bb_connections_new_request', bp_core_current_time() );

		$wpdb->query( "INSERT INTO {$table} ( user_id, item_id, secondary_item_id, component_name, component_action, date_notified, is_new ) VALUES " . implode( ',', array_fill( 0, $count, $row ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d AND item_id = %d ORDER BY id ASC", $user_id, $item_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array_map( 'intval', $ids );
	}

	/**
	 * Number of a member's unread notifications in the database.
	 *
	 * @param int $user_id Member ID.
	 *
	 * @return int
	 */
	protected function unread_in_db( $user_id ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND is_new = 1", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Collect the notification IDs of each UPDATE the migration runs, optionally failing one of them.
	 *
	 * @param array    $updates Filled with one list of notification IDs per UPDATE statement, in order.
	 * @param int|null $fail_at Zero-based position of the UPDATE to break, or null to break none.
	 *
	 * @return callable The callback added to the 'query' filter, for remove_filter().
	 */
	protected function watch_migration_updates( &$updates, $fail_at = null ) {
		$table = buddypress()->notifications->table_name;
		$watch = function ( $query ) use ( &$updates, $fail_at, $table ) {
			if ( 0 !== strpos( ltrim( $query ), 'UPDATE ' . $table ) || ! preg_match( '/id IN \(([0-9,]+)\)/', $query, $matches ) ) {
				return $query;
			}

			$updates[] = array_map( 'intval', explode( ',', $matches[1] ) );

			if ( null !== $fail_at && count( $updates ) - 1 === $fail_at ) {
				return 'SELECT * FROM prod_11158_missing_table';
			}

			return $query;
		};

		add_filter( 'query', $watch );

		return $watch;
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

	/**
	 * More matching notifications than one batch holds are all marked read, in batches, and the
	 * cached objects of every batch follow the update.
	 */
	public function test_more_notifications_than_one_batch_are_all_marked_read() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();
		$other   = self::factory()->user->create();

		$this->block_member( $member, $blocked );

		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, 501 );
		$from_friend  = $this->add_notification( $member, $friend, 'friends', 'bb_connections_new_request' );

		$this->assertCount( 501, $from_blocked );

		// Cache the unread count and every notification object.
		$this->assertSame( 502, (int) bp_notifications_get_unread_notification_count( $member ) );
		foreach ( $from_blocked as $notification_id ) {
			wp_cache_set( $notification_id, 'cached before the migration', 'bp_notifications' );
		}
		bp_notifications_get_notification( $from_friend );

		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );

		$updates = array();
		$watch   = $this->watch_migration_updates( $updates );
		$this->run_migration_for( $member );
		remove_filter( 'query', $watch );

		$this->assertSame( array( 500, 1 ), array_map( 'count', $updates ), 'The rows are updated in batches of 500.' );

		$updated = array_merge( ...$updates );
		sort( $updated );
		$this->assertSame( $from_blocked, $updated, 'Every matching row is in exactly one batch.' );

		$this->assertSame( 1, $this->unread_in_db( $member ), 'Only the notification from the friend stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ) );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ), 'The cached count follows the update.' );

		foreach ( $from_blocked as $notification_id ) {
			$this->assertFalse( wp_cache_get( $notification_id, 'bp_notifications' ), 'The cached object of every marked row is cleared, in every batch.' );
		}

		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ), 'The untouched notification object stays cached.' );
		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bp-notifications' ), 'No cache group may be flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ), 'Other members keep their cache.' );
		$this->assertTrue( (bool) get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * When a later batch fails after an earlier one succeeded, the caches follow the rows that did
	 * change, the migration stays open, and the next request marks the rest read.
	 */
	public function test_failed_later_batch_keeps_the_migration_open_and_clears_the_changed_rows() {
		global $wpdb;

		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$this->block_member( $member, $blocked );

		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, 501 );

		// Cache the unread count and every notification object.
		$this->assertSame( 501, (int) bp_notifications_get_unread_notification_count( $member ) );
		foreach ( $from_blocked as $notification_id ) {
			wp_cache_set( $notification_id, 'cached before the migration', 'bp_notifications' );
		}

		// Break the second UPDATE only.
		$updates  = array();
		$watch    = $this->watch_migration_updates( $updates, 1 );
		$suppress = $wpdb->suppress_errors( true );
		$this->run_migration_for( $member );
		$wpdb->suppress_errors( $suppress );
		remove_filter( 'query', $watch );

		$this->assertSame( array( 500, 1 ), array_map( 'count', $updates ) );

		list( $marked_read, $still_unread ) = $updates;

		$this->assertSame( '', get_user_meta( $member, 'bb_read_notification_migration', true ), 'A failed batch leaves the migration open.' );
		$this->assertSame( 1, $this->unread_in_db( $member ), 'The rows of the batch that succeeded are read, the failed batch is not.' );
		$this->assertSame( 1, $this->is_new_in_db( $still_unread[0] ) );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ), 'The cached count follows the rows that changed.' );

		foreach ( $marked_read as $notification_id ) {
			$this->assertFalse( wp_cache_get( $notification_id, 'bp_notifications' ), 'The cached objects of the batch that succeeded are cleared.' );
		}

		$this->assertNotFalse( wp_cache_get( $still_unread[0], 'bp_notifications' ), 'The cached object of a row that did not change stays.' );

		// The next request finishes the migration.
		$updates = array();
		$watch   = $this->watch_migration_updates( $updates );
		self::set_current_user( $member );
		bb_notification_read_for_moderated_members();
		remove_filter( 'query', $watch );

		$this->assertSame( array( $still_unread ), $updates, 'Only the rows that are still unread are updated on the retry.' );
		$this->assertTrue( (bool) get_user_meta( $member, 'bb_read_notification_migration', true ) );
		$this->assertSame( 0, $this->unread_in_db( $member ) );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $member ) );
		$this->assertFalse( wp_cache_get( $still_unread[0], 'bp_notifications' ) );
	}
}
