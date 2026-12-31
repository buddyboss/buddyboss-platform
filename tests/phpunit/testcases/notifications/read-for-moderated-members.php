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

		// Connection notifications use the bb_connections_* actions, which the migration matches.
		add_filter( 'bb_enable_legacy_notification_preference', '__return_false' );

		// These tests cover rows left unread by blocks and suspensions from before a block or suspension marked
		// them read, so the fixtures block and suspend without those callbacks.
		remove_action( 'bp_moderation_after_save', 'bb_notifications_read_connections_on_member_block' );
		remove_action( 'bp_suspend_hide_user', 'bb_notifications_read_connections_on_member_suspend', 99 );
	}

	/**
	 * Remove the filter added in setUp().
	 */
	public function tearDown(): void {
		remove_filter( 'bb_enable_legacy_notification_preference', '__return_false' );

		parent::tearDown();
	}

	/**
	 * Find a member's connection notification from another member.
	 *
	 * @param int    $user_id Recipient.
	 * @param int    $item_id The other member.
	 * @param string $action  Component action.
	 *
	 * @return object Notification row.
	 */
	protected function get_connection_notification( $user_id, $item_id, $action ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND item_id = %d AND component_name = 'friends' AND component_action = %s ORDER BY id DESC LIMIT 1", $user_id, $item_id, $action ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Send a connection request through the friends API, which adds the recipient's notification.
	 *
	 * @param int $recipient The member who receives the request.
	 * @param int $sender    The member who sends it.
	 *
	 * @return array {
	 *     @type int $notification_id The recipient's bb_connections_new_request notification.
	 *     @type int $friendship_id   The friendship the request created.
	 * }
	 */
	protected function add_connection_request( $recipient, $sender ) {
		$this->assertTrue( friends_add_friend( $sender, $recipient ) );

		$friendship_id = (int) BP_Friends_Friendship::get_friendship_id( $sender, $recipient );
		$notification  = $this->get_connection_notification( $recipient, $sender, 'bb_connections_new_request' );

		// The shape the friends component stores: the other member in item_id, the friendship in secondary_item_id.
		$this->assertNotEmpty( $notification );
		$this->assertSame( $sender, (int) $notification->item_id );
		$this->assertSame( $friendship_id, (int) $notification->secondary_item_id );
		$this->assertSame( 1, (int) $notification->is_new );

		return array(
			'notification_id' => (int) $notification->id,
			'friendship_id'   => $friendship_id,
		);
	}

	/**
	 * Fail when a friendship ID happens to equal the ID of a member moderated for this member, so that a
	 * notification can only match the migration through its sender.
	 *
	 * @param int $member        The member who runs the migration.
	 * @param int $friendship_id Friendship ID stored in secondary_item_id.
	 */
	protected function assert_friendship_id_is_not_a_moderated_user_id( $member, $friendship_id ) {
		global $wpdb;

		$moderated = array_map( 'intval', $wpdb->get_col( bb_moderation_moderated_user_ids_sql( $member ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->assertNotEmpty( $moderated );
		$this->assertNotContains( $friendship_id, $moderated, 'The fixture must not depend on a friendship ID that equals a moderated user ID.' );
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
	 * Add many unread connection-request notifications for a member in one insert, in the shape the friends
	 * component stores: the other member in item_id and the friendship ID in secondary_item_id.
	 *
	 * @param int $user_id       Recipient.
	 * @param int $item_id       The other member.
	 * @param int $friendship_id The friendship between the two members.
	 * @param int $count         How many rows to add.
	 *
	 * @return int[] Notification IDs, ascending.
	 */
	protected function add_notifications_in_bulk( $user_id, $item_id, $friendship_id, $count ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;
		$row   = $wpdb->prepare( '( %d, %d, %d, %s, %s, %s, 1 )', $user_id, $item_id, $friendship_id, 'friends', 'bb_connections_new_request', bp_core_current_time() );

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
		$from_friend = $this->add_connection_request( $member, $friend )['notification_id'];
		bp_notifications_get_notification( $from_friend );
		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ) );

		// Keys in the group the old code flushed, in the member's own notification group, and another member's.
		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $member, 'kept', 'bp_notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );
		wp_cache_set( $member, 7, 'bbapp_notifications_unread_count' );

		$this->run_migration_for( $member );

		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ), 'An untouched notification object stays cached.' );
		$this->assertSame( 7, wp_cache_get( $member, 'bbapp_notifications_unread_count' ), 'Nothing changed, so the App count stays.' );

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

		// The requests come first: once a member is blocked, their requests no longer notify.
		$request      = $this->add_connection_request( $member, $blocked );
		$from_blocked = $request['notification_id'];
		$from_friend  = $this->add_connection_request( $member, $friend )['notification_id'];

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		// Cache the unread count, the way a page load with the notification bell does.
		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ) );

		// Cache both notification objects, the way a single notification read does.
		$this->assertSame( 1, (int) bp_notifications_get_notification( $from_blocked )->is_new );
		$this->assertSame( 1, (int) bp_notifications_get_notification( $from_friend )->is_new );

		wp_cache_set( 'bb_sentinel', 'kept', 'bp-notifications' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );
		wp_cache_set( $member, 2, 'bbapp_notifications_unread_count' );
		wp_cache_set( $other, 5, 'bbapp_notifications_unread_count' );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $from_blocked ), 'The notification from the blocked member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'Other notifications stay unread.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ), 'The cached count follows the update.' );
		$this->assertSame( 0, (int) bp_notifications_get_notification( $from_blocked )->is_new, 'The cached object of the marked row follows the update.' );
		$this->assertNotFalse( wp_cache_get( $from_friend, 'bp_notifications' ), 'The untouched notification object stays cached.' );
		$this->assertSame( 'kept', wp_cache_get( 'bb_sentinel', 'bp-notifications' ), 'No cache group may be flushed.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ), 'Other members keep their cache.' );
		$this->assertFalse( wp_cache_get( $member, 'bbapp_notifications_unread_count' ), 'The App count of the member is cleared.' );
		$this->assertSame( 5, wp_cache_get( $other, 'bbapp_notifications_unread_count' ), 'Other members keep their App count.' );
	}

	/**
	 * A member who already ran the current version of the migration is skipped entirely.
	 */
	public function test_member_on_the_current_version_is_skipped() {
		global $wpdb;

		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$request      = $this->add_connection_request( $member, $blocked );
		$notification = $request['notification_id'];

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		update_user_meta( $member, 'bb_read_notification_migration', 3 );
		get_user_meta( $member, 'bb_read_notification_migration', true );

		$queries = $wpdb->num_queries;
		bb_notification_read_for_moderated_members();

		$this->assertSame( $queries, $wpdb->num_queries, 'A member on the current version runs no query.' );
		$this->assertSame( 1, $this->is_new_in_db( $notification ), 'A member on the current version is skipped.' );

		// The same notification is one the migration marks read when it does run.
		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $notification ) );
	}

	/**
	 * A member who ran an earlier version of the migration (stored as true, which reads back as "1") runs it once
	 * more, stores the current version and is skipped after that.
	 */
	public function test_member_who_ran_an_earlier_version_runs_it_once_more() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$request      = $this->add_connection_request( $member, $blocked );
		$notification = $request['notification_id'];

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		self::set_current_user( $member );
		update_user_meta( $member, 'bb_read_notification_migration', true );
		$this->assertSame( '1', get_user_meta( $member, 'bb_read_notification_migration', true ) );

		bb_notification_read_for_moderated_members();

		$this->assertSame( 0, $this->is_new_in_db( $notification ), 'The stale row of a member who ran an earlier version is marked read.' );
		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ), 'The current version is stored.' );

		// A row added after this run is not picked up again: the member already ran this version.
		$later = $this->add_notifications_in_bulk( $member, $blocked, $request['friendship_id'], 1 );
		bb_notification_read_for_moderated_members();
		$this->assertSame( 1, $this->is_new_in_db( end( $later ) ), 'The migration runs once per version.' );
	}

	/**
	 * A member without the meta runs the migration and stores the current version.
	 */
	public function test_member_without_the_meta_stores_the_current_version() {
		$member = self::factory()->user->create();

		$this->run_migration_for( $member );

		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * With no action to match, the migration marks nothing read and stays open.
	 */
	public function test_empty_action_list_marks_nothing_read() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();

		$request     = $this->add_connection_request( $member, $blocked );
		$from_friend = $this->add_connection_request( $member, $friend )['notification_id'];
		$this->block_member( $member, $blocked );

		add_filter( 'bb_notifications_moderated_connection_actions', '__return_empty_array' );
		$this->run_migration_for( $member );
		remove_filter( 'bb_notifications_moderated_connection_actions', '__return_empty_array' );

		$this->assertSame( 1, $this->is_new_in_db( $request['notification_id'] ) );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ) );
		$this->assertSame( '', get_user_meta( $member, 'bb_read_notification_migration', true ) );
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

		$request = $this->add_connection_request( $member, $blocked );
		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		// A member with nothing to migrate leaves the API cache alone.
		$this->run_migration_for( $unmoved );
		$this->assertSame( array( 'bp-notifications' ), $rows_for( $unmoved ) );

		$this->run_migration_for( $member );
		$this->assertSame( 0, $this->is_new_in_db( $request['notification_id'] ) );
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

		$request      = $this->add_connection_request( $member, $blocked );
		$notification = $request['notification_id'];
		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );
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

		// One real request gives the friendship ID; 500 more rows of the same shape are added in bulk.
		$request     = $this->add_connection_request( $member, $blocked );
		$from_friend = $this->add_connection_request( $member, $friend )['notification_id'];

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, $request['friendship_id'], 500 );

		$this->assertCount( 501, $from_blocked );
		$this->assertSame( $request['notification_id'], $from_blocked[0] );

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

		$request = $this->add_connection_request( $member, $blocked );

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, $request['friendship_id'], 500 );

		$this->assertCount( 501, $from_blocked );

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

	/**
	 * A member blocks another member who had sent them a connection request: the request notification is
	 * marked read, matched on the sender alone. A request from a member who is not blocked and a notification
	 * of another type from the blocked member stay unread.
	 */
	public function test_request_from_a_member_the_recipient_blocked_is_marked_read() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();

		$request     = $this->add_connection_request( $member, $blocked );
		$from_friend = $this->add_connection_request( $member, $friend )['notification_id'];

		// A notification of another type whose item_id (an activity ID there) equals the blocked member's user ID,
		// so only the component_action filter keeps it out of the migration.
		$mention = (int) bp_notifications_add_notification(
			array(
				'user_id'           => $member,
				'item_id'           => $blocked,
				'secondary_item_id' => $blocked,
				'component_name'    => 'activity',
				'component_action'  => 'bb_activity_following_post',
				'date_notified'     => bp_core_current_time(),
				'is_new'            => 1,
			)
		);
		$this->assertGreaterThan( 0, $mention );

		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		wp_cache_set( $member, 3, 'bbapp_notifications_unread_count' );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $request['notification_id'] ), 'The request from the blocked member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A request from a member who is not blocked stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $mention ), 'Other notification types are not part of the migration.' );
		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ) );
		$this->assertFalse( wp_cache_get( $member, 'bbapp_notifications_unread_count' ), 'The App count is cleared after rows were marked read.' );
		$this->assertTrue( (bool) get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * A member's "request accepted" notification from a member who later blocked them is marked read.
	 */
	public function test_accepted_notification_from_a_member_who_blocked_the_recipient_is_marked_read() {
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();

		// The member asks, the other member accepts: the member gets a bb_connections_request_accepted notification.
		$this->assertTrue( friends_add_friend( $member, $other ) );
		$friendship_id = (int) BP_Friends_Friendship::get_friendship_id( $member, $other );
		self::set_current_user( $other );
		$this->assertTrue( friends_accept_friendship( $friendship_id ) );

		$accepted = $this->get_connection_notification( $member, $other, 'bb_connections_request_accepted' );
		$this->assertNotEmpty( $accepted );
		$this->assertSame( $friendship_id, (int) $accepted->secondary_item_id );
		$this->assertSame( 1, (int) $accepted->is_new );

		// The other member then blocks the member.
		$this->block_member( $other, $member );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $friendship_id );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $accepted->id ), 'A notification from a member who blocked the recipient is marked read.' );
	}

	/**
	 * A connection request from a member who was suspended later is marked read.
	 */
	public function test_request_from_a_suspended_member_is_marked_read() {
		$member    = self::factory()->user->create();
		$suspended = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		$request     = $this->add_connection_request( $member, $suspended );
		$from_friend = $this->add_connection_request( $member, $friend )['notification_id'];

		BP_Suspend_Member::suspend_user( $suspended );
		$this->assertTrue( bp_moderation_is_user_suspended( $suspended ) );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $request['notification_id'] ), 'The request from the suspended member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ) );
	}

	/**
	 * A request from a member the recipient only reported (not blocked) is not part of the migration.
	 */
	public function test_request_from_a_member_the_recipient_only_reported_stays_unread() {
		update_option( 'bb_blocking_member_reporting', 1 );

		$member   = self::factory()->user->create();
		$reported = self::factory()->user->create();

		$request = $this->add_connection_request( $member, $reported );

		self::set_current_user( $member );
		$report = bp_moderation_add(
			array(
				'content_id'   => $reported,
				'content_type' => BP_Moderation_Members::$moderation_type_report,
				'note'         => 'PROD-11181',
				'user_report'  => 1,
			)
		);
		$this->assertNotEmpty( $report->report_id );
		$this->assertFalse( bp_moderation_is_user_blocked( $reported ) );

		$this->run_migration_for( $member );

		$this->assertSame( 1, $this->is_new_in_db( $request['notification_id'] ), 'A report is not a block.' );
		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * Report a member (a report, not a block).
	 *
	 * @param int $member   The member who reports.
	 * @param int $reported The member who is reported.
	 */
	protected function report_member( $member, $reported ) {
		update_option( 'bb_blocking_member_reporting', 1 );

		self::set_current_user( $member );
		$report = bp_moderation_add(
			array(
				'content_id'   => $reported,
				'content_type' => BP_Moderation_Members::$moderation_type_report,
				'note'         => 'PROD-11181',
				'user_report'  => 1,
			)
		);
		$this->assertNotEmpty( $report->report_id, 'The report is saved.' );
	}

	/**
	 * The member reported the sender, and a third member blocked the sender: the sender's moderation row is
	 * marked reported, but this member's own report row is a report, not a block. The request stays unread.
	 */
	public function test_request_from_a_member_the_recipient_reported_and_someone_else_blocked_stays_unread() {
		$member   = self::factory()->user->create();
		$reported = self::factory()->user->create();
		$third    = self::factory()->user->create();

		$request = $this->add_connection_request( $member, $reported );

		$this->report_member( $member, $reported );
		$this->block_member( $third, $reported );

		self::set_current_user( $member );
		$this->assertFalse( bp_moderation_is_user_blocked( $reported ), 'The member only reported the sender.' );

		$this->run_migration_for( $member );

		$this->assertSame( 1, $this->is_new_in_db( $request['notification_id'] ), 'A report is not a block, whoever else blocked the sender.' );
		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * The sender reported the member, and a third member blocked the member: the member's moderation row is marked
	 * reported, but the sender's row is a report, not a block. The sender's request stays unread.
	 */
	public function test_request_from_a_member_who_only_reported_the_recipient_stays_unread() {
		$member = self::factory()->user->create();
		$sender = self::factory()->user->create();
		$third  = self::factory()->user->create();

		$request = $this->add_connection_request( $member, $sender );

		$this->report_member( $sender, $member );
		$this->block_member( $third, $member );

		$this->run_migration_for( $member );

		$this->assertSame( 1, $this->is_new_in_db( $request['notification_id'] ), 'A report of the recipient is not a block.' );
		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * The migration only marks the current member's own notifications read. Another member's request from the
	 * same sender stays unread, and that member's cached unread count is not touched.
	 */
	public function test_other_members_notifications_are_not_marked_read() {
		$member  = self::factory()->user->create();
		$other   = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$request   = $this->add_connection_request( $member, $blocked );
		$for_other = $this->add_connection_request( $other, $blocked )['notification_id'];

		// Only the member blocks the sender; the other member has not blocked anyone.
		$this->block_member( $member, $blocked );
		$this->assert_friendship_id_is_not_a_moderated_user_id( $member, $request['friendship_id'] );

		// Cache the other member's unread count and notification object.
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $other ) );
		$this->assertSame( 1, (int) bp_notifications_get_notification( $for_other )->is_new );
		wp_cache_set( $other, 1, 'bbapp_notifications_unread_count' );

		$this->run_migration_for( $member );

		$this->assertSame( 0, $this->is_new_in_db( $request['notification_id'] ), 'The member\'s own request from the blocked sender is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $for_other ), 'Another member\'s request from the same sender stays unread.' );
		$this->assertSame( 1, $this->unread_in_db( $other ) );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $other ), 'The other member\'s count is unchanged.' );
		$this->assertSame( 1, wp_cache_get( $other, 'bbapp_notifications_unread_count' ), 'The other member\'s App count stays.' );
	}

	/**
	 * The number of notifications marked read per UPDATE can be changed with the
	 * bb_notification_read_for_moderated_members_batch_size filter.
	 */
	public function test_batch_size_filter_sets_rows_per_update() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$request = $this->add_connection_request( $member, $blocked );
		$this->block_member( $member, $blocked );
		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, $request['friendship_id'], 4 );
		$this->assertCount( 5, $from_blocked );

		$filter = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $filter );

		$updates = array();
		$watch   = $this->watch_migration_updates( $updates );
		$this->run_migration_for( $member );
		remove_filter( 'query', $watch );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $filter );

		$this->assertSame( array( 2, 2, 1 ), array_map( 'count', $updates ), 'Five rows with a batch size of 2 take three UPDATEs.' );
		$this->assertSame( 0, $this->unread_in_db( $member ), 'Every matching row is marked read.' );
	}

	/**
	 * Write connection notifications with the legacy actions (friendship_request, friendship_accepted), as a site
	 * on the legacy notification settings does, until disable_legacy_notifications() is called.
	 */
	protected function enable_legacy_notifications() {
		remove_filter( 'bb_enable_legacy_notification_preference', '__return_false' );
		add_filter( 'bb_enable_legacy_notification_preference', '__return_true' );
	}

	/**
	 * Go back to the current notification actions, as setUp() set them.
	 */
	protected function disable_legacy_notifications() {
		remove_filter( 'bb_enable_legacy_notification_preference', '__return_true' );
		add_filter( 'bb_enable_legacy_notification_preference', '__return_false' );
	}

	/**
	 * Build the legacy fixture through the friends API with legacy notifications on: a request from a member the
	 * recipient then blocks, an accepted notification from a member who then blocks the recipient, a request from a
	 * member who is then suspended, a request from a member who is not moderated, and a notification of another
	 * type from the blocked member.
	 *
	 * @param int $member The recipient.
	 *
	 * @return int[] Notification IDs keyed by 'blocked', 'blocking', 'suspended', 'friend' and 'other_type'.
	 */
	protected function add_legacy_fixture( $member ) {
		$blocked   = self::factory()->user->create();
		$blocking  = self::factory()->user->create();
		$suspended = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		$this->enable_legacy_notifications();

		$this->assertTrue( friends_add_friend( $blocked, $member ) );
		$this->assertTrue( friends_add_friend( $suspended, $member ) );
		$this->assertTrue( friends_add_friend( $friend, $member ) );

		// The member asks, the blocking member accepts: the member gets a friendship_accepted notification.
		$this->assertTrue( friends_add_friend( $member, $blocking ) );
		self::set_current_user( $blocking );
		$this->assertTrue( friends_accept_friendship( (int) BP_Friends_Friendship::get_friendship_id( $member, $blocking ) ) );

		$this->disable_legacy_notifications();

		$rows = array(
			'blocked'   => $this->get_connection_notification( $member, $blocked, 'friendship_request' ),
			'blocking'  => $this->get_connection_notification( $member, $blocking, 'friendship_accepted' ),
			'suspended' => $this->get_connection_notification( $member, $suspended, 'friendship_request' ),
			'friend'    => $this->get_connection_notification( $member, $friend, 'friendship_request' ),
		);

		foreach ( $rows as $row ) {
			// The legacy rows have the same shape as the current ones: the sender in item_id.
			$this->assertNotEmpty( $row );
			$this->assertSame( 1, (int) $row->is_new );
		}

		$this->assertEmpty( $this->get_connection_notification( $member, $blocked, 'bb_connections_new_request' ) );

		$ids               = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
		$ids['other_type'] = (int) bp_notifications_add_notification(
			array(
				'user_id'           => $member,
				'item_id'           => $blocked,
				'secondary_item_id' => $blocked,
				'component_name'    => 'activity',
				'component_action'  => 'bb_activity_following_post',
				'date_notified'     => bp_core_current_time(),
				'is_new'            => 1,
			)
		);
		$this->assertGreaterThan( 0, $ids['other_type'] );

		$this->block_member( $member, $blocked );
		$this->block_member( $blocking, $member );
		BP_Suspend_Member::suspend_user( $suspended );
		$this->assertTrue( bp_moderation_is_user_suspended( $suspended ) );

		return $ids;
	}

	/**
	 * Assert the result of the migration on the legacy fixture.
	 *
	 * @param int   $member The recipient.
	 * @param int[] $ids    Notification IDs from add_legacy_fixture().
	 */
	protected function assert_legacy_fixture_migrated( $member, $ids ) {
		$this->assertSame( 0, $this->is_new_in_db( $ids['blocked'] ), 'The legacy request from a member the recipient blocked is marked read.' );
		$this->assertSame( 0, $this->is_new_in_db( $ids['blocking'] ), 'The legacy accepted notification from a member who blocked the recipient is marked read.' );
		$this->assertSame( 0, $this->is_new_in_db( $ids['suspended'] ), 'The legacy request from a suspended member is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $ids['friend'] ), 'A legacy request from a member who is not moderated stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $ids['other_type'] ), 'Other notification types stay unread.' );
		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ) );
		$this->assertSame( '3', get_user_meta( $member, 'bb_read_notification_migration', true ) );
	}

	/**
	 * A member who never ran the migration gets their legacy connection notifications from moderated members
	 * marked read.
	 */
	public function test_legacy_notifications_of_a_member_without_the_meta_are_marked_read() {
		$member = self::factory()->user->create();
		$ids    = $this->add_legacy_fixture( $member );

		$this->run_migration_for( $member );

		$this->assert_legacy_fixture_migrated( $member, $ids );
	}

	/**
	 * A member who ran the 2.2.7 migration (stored as true, "1") gets their legacy rows marked read.
	 */
	public function test_legacy_notifications_of_a_member_on_the_first_version_are_marked_read() {
		$member = self::factory()->user->create();
		$ids    = $this->add_legacy_fixture( $member );

		self::set_current_user( $member );
		update_user_meta( $member, 'bb_read_notification_migration', true );
		bb_notification_read_for_moderated_members();

		$this->assert_legacy_fixture_migrated( $member, $ids );
	}

	/**
	 * A member who already stored version 2, which matched only the current connection actions, runs the
	 * migration once more: the legacy rows are marked read and version 3 is stored. It does not run again.
	 */
	public function test_member_on_version_2_runs_it_once_more_for_legacy_notifications() {
		$member = self::factory()->user->create();
		$ids    = $this->add_legacy_fixture( $member );

		self::set_current_user( $member );
		update_user_meta( $member, 'bb_read_notification_migration', 2 );
		bb_notification_read_for_moderated_members();

		$this->assert_legacy_fixture_migrated( $member, $ids );

		// A legacy row added after this run is not picked up again: the member already ran this version.
		$this->add_notification_row( $member, $ids, 'friendship_request', $later );
		bb_notification_read_for_moderated_members();
		$this->assertSame( 1, $this->is_new_in_db( $later ), 'The migration runs once per version.' );
	}

	/**
	 * Add an unread notification from the member who blocked the recipient in the fixture.
	 *
	 * @param int    $member Recipient.
	 * @param int[]  $ids    Notification IDs from add_legacy_fixture().
	 * @param string $action Component action.
	 * @param int    $id     Set to the new notification ID.
	 */
	protected function add_notification_row( $member, $ids, $action, &$id ) {
		global $wpdb;

		$table  = buddypress()->notifications->table_name;
		$sender = (int) $wpdb->get_var( $wpdb->prepare( "SELECT item_id FROM {$table} WHERE id = %d", $ids['blocking'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$table,
			array(
				'user_id'           => $member,
				'item_id'           => $sender,
				'secondary_item_id' => 99999,
				'component_name'    => 'friends',
				'component_action'  => $action,
				'date_notified'     => bp_core_current_time(),
				'is_new'            => 1,
			)
		);

		$id = (int) $wpdb->insert_id;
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
	 * A batch size filter that returns less than 1 is floored at 1: the migration raises no error, marks
	 * every matching row read one row per UPDATE, and completes.
	 *
	 * @dataProvider data_unusable_batch_sizes
	 *
	 * @param mixed $batch_size The value the filter callback returns.
	 */
	public function test_batch_size_filter_below_one_marks_one_row_per_update( $batch_size ) {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$request = $this->add_connection_request( $member, $blocked );
		$this->block_member( $member, $blocked );
		$from_blocked = $this->add_notifications_in_bulk( $member, $blocked, $request['friendship_id'], 2 );
		$this->assertCount( 3, $from_blocked );

		$filter = function () use ( $batch_size ) {
			return $batch_size;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $filter );

		$updates = array();
		$watch   = $this->watch_migration_updates( $updates );
		$this->run_migration_for( $member );
		remove_filter( 'query', $watch );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $filter );

		$this->assertSame( array( 1, 1, 1 ), array_map( 'count', $updates ), 'Three rows with a batch size floored at 1 take three UPDATEs.' );
		$this->assertSame( 0, $this->unread_in_db( $member ), 'Every matching row is marked read.' );
		$this->assertNotEmpty( get_user_meta( $member, 'bb_read_notification_migration', true ), 'The migration is completed for the member.' );
	}
}
