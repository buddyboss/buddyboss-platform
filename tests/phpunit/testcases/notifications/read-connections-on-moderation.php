<?php
/**
 * Tests for marking connection notifications read when a member is blocked or suspended.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Connection notifications from a blocked, blocking or suspended member are marked read when the block or the
 * suspension happens.
 *
 * @group notifications
 * @group moderation
 */
class BB_Tests_Notifications_Read_Connections_On_Moderation extends BP_UnitTestCase {

	/**
	 * Skip when the moderation component is off: blocks and suspensions do not exist then.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		// Member blocking and member reporting must be on for bp_moderation_add() to block or report a member.
		update_option( 'bpm_blocking_member_blocking', 1 );
		update_option( 'bb_blocking_member_reporting', 1 );

		// Connection notifications use the bb_connections_* actions.
		add_filter( 'bb_enable_legacy_notification_preference', '__return_false' );

		// The background updater posts a loopback request; answer it locally.
		add_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );
	}

	/**
	 * Remove the filters added in setUp().
	 */
	public function tearDown(): void {
		remove_filter( 'bb_enable_legacy_notification_preference', '__return_false' );
		remove_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );

		parent::tearDown();
	}

	/**
	 * Answer every HTTP request without leaving the test.
	 *
	 * @return array
	 */
	public function short_circuit_http() {
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
		);
	}

	/**
	 * Add an unread notification in the shape the friends component stores: the other member in item_id and the
	 * friendship ID in secondary_item_id.
	 *
	 * @param int    $user_id Recipient.
	 * @param int    $item_id The other member.
	 * @param string $action  Component action.
	 * @param int    $is_new  1 for unread, 0 for read.
	 *
	 * @return int Notification ID.
	 */
	protected function add_notification( $user_id, $item_id, $action = 'bb_connections_new_request', $is_new = 1 ) {
		global $wpdb;

		$table = buddypress()->notifications->table_name;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$table,
			array(
				'user_id'           => $user_id,
				'item_id'           => $item_id,
				'secondary_item_id' => 99999,
				'component_name'    => 'friends',
				'component_action'  => $action,
				'date_notified'     => bp_core_current_time(),
				'is_new'            => $is_new,
			)
		);

		return (int) $wpdb->insert_id;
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
	 * Make one member block another, the way the web block form and the REST endpoint do.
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
				'note'         => 'Member block',
			)
		);
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked ) );
	}

	/**
	 * Queued background jobs that mark a suspended member's notifications read.
	 *
	 * @param int $user_id Suspended member.
	 *
	 * @return int
	 */
	protected function queued_jobs_for( $user_id ) {
		global $bb_background_updater;

		return (int) $bb_background_updater->get_job_count_by_type_group( 'notification', 'bb_read_connections_suspended_' . $user_id );
	}

	/**
	 * Arguments of the queued background jobs that mark a suspended member's notifications read, oldest first.
	 *
	 * @param int $user_id Suspended member.
	 *
	 * @return array[]
	 */
	protected function queued_job_args_for( $user_id ) {
		global $wpdb;

		$table = BB_Background_Process::$table_name;
		$data  = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s ORDER BY id ASC", 'bb_read_connections_suspended_' . $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$args = array();
		foreach ( $data as $job ) {
			$job    = maybe_unserialize( $job );
			$args[] = isset( $job['args'] ) ? $job['args'] : array();
		}

		return $args;
	}

	/**
	 * Run a queued job the way the background updater runs it: the stored callback with the stored arguments.
	 *
	 * @param array $args Job arguments.
	 */
	protected function run_queued_job( $args ) {
		global $bb_background_updater;

		$task = new ReflectionMethod( $bb_background_updater, 'task' );
		$task->setAccessible( true );

		$this->assertFalse(
			$task->invoke(
				$bb_background_updater,
				array(
					'callback' => 'bb_notifications_read_connections_on_member_suspend',
					'args'     => $args,
				)
			),
			'The job reports itself as finished, so the updater does not run it again without its arguments.'
		);
	}

	/**
	 * Make every UPDATE that marks notifications read fail, and count the attempts.
	 *
	 * @param int $attempts Number of UPDATE attempts, by reference.
	 *
	 * @return callable The query filter, to remove afterwards.
	 */
	protected function break_mark_read_updates( &$attempts ) {
		$table = buddypress()->notifications->table_name;

		$break_update = function ( $query ) use ( &$attempts, $table ) {
			if ( 0 === strpos( ltrim( $query ), "UPDATE {$table} SET is_new = 0" ) ) {
				++$attempts;

				return 'SELECT * FROM prod_11181_missing_table';
			}

			return $query;
		};
		add_filter( 'query', $break_update );

		return $break_update;
	}

	/**
	 * Blocking a member marks the connection notifications between the two members read, in both directions,
	 * and refreshes both members' caches. Other members, other types and the members' other rows are untouched.
	 */
	public function test_block_marks_connection_notifications_read_in_both_directions() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();
		$other   = self::factory()->user->create();

		$to_member      = $this->add_notification( $member, $blocked );
		$accepted       = $this->add_notification( $member, $blocked, 'bb_connections_request_accepted' );
		$to_blocked     = $this->add_notification( $blocked, $member );
		$from_friend    = $this->add_notification( $member, $friend );
		$other_from     = $this->add_notification( $other, $blocked );
		$other_type     = (int) bp_notifications_add_notification(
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
		$legacy_request = $this->add_notification( $member, $blocked, 'friendship_request' );

		$this->assertSame( 5, (int) bp_notifications_get_unread_notification_count( $member ) );

		// Saving a block also flushes the whole object cache (bb_moderation_clear_delete_cache()), so the
		// per-recipient cache handling is covered by test_helper_clears_only_the_recipients_caches().

		$fired = array();
		$watch = function ( $ids, $user_ids ) use ( &$fired ) {
			$fired[] = array( $ids, $user_ids );
		};
		add_action( 'bb_notifications_moderated_connections_marked_read', $watch, 10, 2 );

		$this->block_member( $member, $blocked );

		remove_action( 'bb_notifications_moderated_connections_marked_read', $watch, 10 );

		$this->assertSame( 0, $this->is_new_in_db( $to_member ), 'The request from the blocked member is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $accepted ), 'The accepted notification from the blocked member is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $to_blocked ), 'The blocked member\'s notification from the blocker is read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A request from another member stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $other_from ), 'Another member\'s request from the blocked member stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $other_type ), 'Other notification types stay unread.' );
		$this->assertSame( 0, $this->is_new_in_db( $legacy_request ), 'The legacy request from the blocked member is read.' );

		$this->assertSame( 2, (int) bp_notifications_get_unread_notification_count( $member ), 'The member\'s cached count follows the update.' );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $blocked ), 'The blocked member\'s cached count follows the update.' );
		$this->assertSame( 0, (int) bp_notifications_get_notification( $to_member )->is_new, 'The cached object follows the update.' );

		$this->assertCount( 1, $fired, 'The action fires once.' );
		$ids = $fired[0][0];
		sort( $ids );
		$this->assertSame( array( $to_member, $accepted, $to_blocked, $legacy_request ), $ids );
		$user_ids = $fired[0][1];
		sort( $user_ids );
		$this->assertSame( array( $member, $blocked ), $user_ids );
	}

	/**
	 * The helper clears the caches of the recipients whose rows changed and leaves every other member's caches
	 * in place; rows that were already read change nothing.
	 */
	public function test_helper_clears_only_the_recipients_caches() {
		$sender = self::factory()->user->create();
		$first  = self::factory()->user->create();
		$second = self::factory()->user->create();
		$other  = self::factory()->user->create();

		$to_first  = $this->add_notification( $first, $sender );
		$to_second = $this->add_notification( $second, $sender );
		$read      = $this->add_notification( $other, $sender, 'bb_connections_new_request', 0 );
		$for_other = $this->add_notification( $other, self::factory()->user->create() );

		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $first ) );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $other ) );
		bp_notifications_get_notification( $to_first );
		bp_notifications_get_notification( $for_other );
		wp_cache_set( $first, 1, 'bbapp_notifications_unread_count' );
		wp_cache_set( $second, 1, 'bbapp_notifications_unread_count' );
		wp_cache_set( $other, 1, 'bbapp_notifications_unread_count' );
		wp_cache_set( 'all_for_user_' . $other, 'kept', 'bp_notifications' );
		wp_cache_set( $other, 'kept', 'bp_notifications_grouped_notifications' );

		// Prime the recipient's notification list and grouped list caches.
		bp_notifications_get_all_notifications_for_user( $first );
		bp_notifications_get_grouped_notifications_for_user( $first );
		$this->assertNotFalse( wp_cache_get( 'all_for_user_' . $first, 'bp_notifications' ), 'The list cache is primed.' );
		$this->assertNotFalse( wp_cache_get( $first, 'bp_notifications_grouped_notifications' ), 'The grouped list cache is primed.' );

		$marked = bb_notifications_mark_moderated_connections_read(
			array(
				array(
					'id'      => $to_first,
					'user_id' => $first,
				),
				(object) array(
					'id'      => $to_second,
					'user_id' => $second,
				),
			)
		);

		$this->assertSame( 2, $marked );
		$this->assertSame( 0, $this->is_new_in_db( $to_first ) );
		$this->assertSame( 0, $this->is_new_in_db( $to_second ) );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $first ), 'The recipient\'s cached count follows the update.' );
		$this->assertSame( 0, (int) bp_notifications_get_notification( $to_first )->is_new, 'The cached object follows the update.' );
		$this->assertFalse( wp_cache_get( $first, 'bbapp_notifications_unread_count' ) );
		$this->assertFalse( wp_cache_get( $second, 'bbapp_notifications_unread_count' ) );
		$this->assertSame( 1, wp_cache_get( $other, 'bbapp_notifications_unread_count' ), 'Other members keep their App count.' );
		$this->assertFalse( wp_cache_get( 'all_for_user_' . $first, 'bp_notifications' ), 'The recipient\'s notification list cache is cleared.' );
		$this->assertFalse( wp_cache_get( $first, 'bp_notifications_grouped_notifications' ), 'The recipient\'s grouped list cache is cleared.' );
		$this->assertSame( 'kept', wp_cache_get( 'all_for_user_' . $other, 'bp_notifications' ), 'Other members keep their cache.' );
		$this->assertSame( 'kept', wp_cache_get( $other, 'bp_notifications_grouped_notifications' ), 'Other members keep their grouped list cache.' );
		$this->assertNotFalse( wp_cache_get( $for_other, 'bp_notifications' ), 'Other notification objects stay cached.' );

		// Rows already read: nothing changes, no cache work, no action.
		$fired = 0;
		$watch = function () use ( &$fired ) {
			++$fired;
		};
		add_action( 'bb_notifications_moderated_connections_marked_read', $watch );
		wp_cache_set( $other, 1, 'bbapp_notifications_unread_count' );

		$this->assertSame(
			0,
			bb_notifications_mark_moderated_connections_read(
				array(
					array(
						'id'      => $read,
						'user_id' => $other,
					),
				)
			)
		);

		remove_action( 'bb_notifications_moderated_connections_marked_read', $watch );

		$this->assertSame( 0, $fired );
		$this->assertSame( 1, wp_cache_get( $other, 'bbapp_notifications_unread_count' ) );
		$this->assertSame( 0, bb_notifications_mark_moderated_connections_read( array() ) );
	}

	/**
	 * Reporting a member is not a block: nothing is marked read.
	 */
	public function test_report_does_not_mark_anything_read() {
		$member   = self::factory()->user->create();
		$reported = self::factory()->user->create();

		$to_member   = $this->add_notification( $member, $reported );
		$to_reported = $this->add_notification( $reported, $member );

		self::set_current_user( $member );
		$report = bp_moderation_add(
			array(
				'content_id'   => $reported,
				'content_type' => BP_Moderation_Members::$moderation_type_report,
				'note'         => 'Member report',
				'user_report'  => 1,
			)
		);
		$this->assertNotEmpty( $report->report_id, 'The report is saved.' );
		$this->assertFalse( bp_moderation_is_user_blocked( $reported ), 'A report is not a block.' );

		$this->assertSame( 1, $this->is_new_in_db( $to_member ) );
		$this->assertSame( 1, $this->is_new_in_db( $to_reported ) );
	}

	/**
	 * Unblocking leaves the rows read.
	 */
	public function test_unblock_leaves_rows_read() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$to_member = $this->add_notification( $member, $blocked );
		$this->block_member( $member, $blocked );
		$this->assertSame( 0, $this->is_new_in_db( $to_member ) );

		self::set_current_user( $member );
		bp_moderation_delete(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->assertFalse( bp_moderation_is_user_blocked( $blocked ) );

		$this->assertSame( 0, $this->is_new_in_db( $to_member ), 'Unblocking does not mark the row unread.' );
	}

	/**
	 * Suspending a member marks every member's unread connection notifications from that member read and
	 * refreshes each recipient's caches. Read rows, other types and rows from other members are untouched.
	 */
	public function test_suspend_marks_every_recipients_connection_notifications_read() {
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

		$suspended = self::factory()->user->create();
		$first     = self::factory()->user->create();
		$second    = self::factory()->user->create();
		$unrelated = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		$to_first      = $this->add_notification( $first, $suspended );
		$to_second     = $this->add_notification( $second, $suspended, 'bb_connections_request_accepted' );
		$already_read  = $this->add_notification( $unrelated, $suspended, 'bb_connections_new_request', 0 );
		$from_friend   = $this->add_notification( $first, $friend );
		$by_suspended  = $this->add_notification( $suspended, $first );
		$legacy_accept = $this->add_notification( $second, $suspended, 'friendship_accepted' );

		foreach ( array( $first, $second, $unrelated ) as $user_id ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$table,
				array(
					'user_id'      => $user_id,
					'cache_name'   => 'prod_11181_' . $user_id,
					'cache_group'  => 'bp-notifications',
					'cache_value'  => 'x',
					'cache_expire' => gmdate( 'Y-m-d H:i:s', time() + HOUR_IN_SECONDS ),
				)
			);
		}

		BP_Suspend_Member::suspend_user( $suspended );
		$this->assertTrue( bp_moderation_is_user_suspended( $suspended ) );

		$this->assertSame( 0, $this->is_new_in_db( $to_first ), 'The first recipient\'s request is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $to_second ), 'The second recipient\'s accepted notification is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $already_read ) );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A request from another member stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $by_suspended ), 'The suspended member\'s own notifications stay unread.' );
		$this->assertSame( 0, $this->is_new_in_db( $legacy_accept ), 'The second recipient\'s legacy accepted notification is read.' );

		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $first ) );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $second ) );

		$api_rows = $wpdb->get_col( "SELECT user_id FROM {$table} WHERE cache_name LIKE 'prod_11181_%' ORDER BY user_id" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$this->assertSame( array( (string) $unrelated ), $api_rows, 'Only the API notification cache of recipients whose rows changed is purged.' );
	}

	/**
	 * The App count of each recipient is cleared when a suspension marks rows read. Suspension flushes the object
	 * cache before this runs, so the keys are set again from a callback that runs after the flush.
	 */
	public function test_suspend_clears_the_app_count_of_each_recipient() {
		$suspended = self::factory()->user->create();
		$first     = self::factory()->user->create();
		$other     = self::factory()->user->create();

		$this->add_notification( $first, $suspended );

		$set_keys = function () use ( $first, $other ) {
			wp_cache_set( $first, 1, 'bbapp_notifications_unread_count' );
			wp_cache_set( $other, 3, 'bbapp_notifications_unread_count' );
		};
		add_action( 'bp_suspend_hide_user', $set_keys, 50 );

		BP_Suspend_Member::suspend_user( $suspended );

		remove_action( 'bp_suspend_hide_user', $set_keys, 50 );

		$this->assertFalse( wp_cache_get( $first, 'bbapp_notifications_unread_count' ), 'The recipient\'s App count is cleared.' );
		$this->assertSame( 3, wp_cache_get( $other, 'bbapp_notifications_unread_count' ), 'Other members keep their App count.' );
	}

	/**
	 * More recipients than one batch: the first batch is marked read in the request and the rest is queued. Each
	 * job marks one batch read and queues the next while rows remain.
	 */
	public function test_suspend_with_more_rows_than_one_batch_queues_the_rest() {
		global $bb_background_updater;

		if ( ! is_object( $bb_background_updater ) || ! bb_notifications_background_enabled() ) {
			$this->markTestSkipped( 'The background updater is not available.' );
		}

		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 5 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		BP_Suspend_Member::suspend_user( $suspended );

		$this->assertSame( array( 0, 0, 1, 1, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The first batch is read in the request.' );
		$this->assertSame( 1, $this->queued_jobs_for( $suspended ), 'The rest is queued.' );

		// A job marks the next batch read and queues the last one.
		bb_notifications_read_connections_on_member_suspend( $suspended );
		$this->assertSame( array( 0, 0, 0, 0, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );
		$this->assertSame( 2, $this->queued_jobs_for( $suspended ) );

		// The last job finishes and queues nothing.
		bb_notifications_read_connections_on_member_suspend( $suspended );
		$this->assertSame( array( 0, 0, 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );
		$this->assertSame( 2, $this->queued_jobs_for( $suspended ), 'Nothing is left, so nothing more is queued.' );

		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
	}

	/**
	 * A queued job does nothing when the member was unsuspended before it ran, and unsuspending leaves rows read.
	 */
	public function test_queued_job_stops_when_the_member_was_unsuspended() {
		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 3 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		// Queue instead of finishing synchronously, whatever the background updater setting.
		add_filter( 'bb_notifications_background_enabled', '__return_true' );
		BP_Suspend_Member::suspend_user( $suspended );
		remove_filter( 'bb_notifications_background_enabled', '__return_true' );

		$this->assertSame( array( 0, 0, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );

		BP_Suspend_Member::unsuspend_user( $suspended );
		$this->assertFalse( bp_moderation_is_user_suspended( $suspended ) );

		bb_notifications_read_connections_on_member_suspend( $suspended );

		$this->assertSame( array( 0, 0, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'Unsuspended: the job stops and earlier rows stay read.' );

		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
	}

	/**
	 * Without the background updater every batch runs in the request.
	 */
	public function test_suspend_without_background_processing_marks_every_batch_read() {
		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 5 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
		add_filter( 'bb_notifications_background_enabled', '__return_false' );

		BP_Suspend_Member::suspend_user( $suspended );

		remove_filter( 'bb_notifications_background_enabled', '__return_false' );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		$this->assertSame( array( 0, 0, 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );
	}

	/**
	 * Each queued job carries the last notification ID its batch read and starts after it: rows before the cursor
	 * are not read again, and a batch whose rows were read meanwhile does not stop the chain.
	 */
	public function test_queued_jobs_continue_after_the_last_id_of_the_previous_batch() {
		global $bb_background_updater, $wpdb;

		if ( ! is_object( $bb_background_updater ) ) {
			$this->markTestSkipped( 'The background updater is not available.' );
		}

		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 7 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
		add_filter( 'bb_notifications_background_enabled', '__return_true' );

		BP_Suspend_Member::suspend_user( $suspended );

		$this->assertSame( array( 0, 0, 1, 1, 1, 1, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The first batch is read in the request.' );
		$this->assertSame( array( array( $suspended, $rows[1] ) ), $this->queued_job_args_for( $suspended ), 'The job carries the member and the last ID of the first batch.' );

		// A row before the cursor is unread again: the next job does not read it a second time.
		$table = buddypress()->notifications->table_name;
		$wpdb->update( $table, array( 'is_new' => 1 ), array( 'id' => $rows[0] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// The rows of the second batch were read meanwhile (another request): that batch changes nothing.
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET is_new = 0 WHERE id IN ( %d, %d )", $rows[2], $rows[3] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->run_queued_job( array( $suspended, $rows[1] ) );

		$this->assertSame( array( 1, 0, 0, 0, 0, 0, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The job reads the rows after the cursor only.' );
		$jobs = $this->queued_job_args_for( $suspended );
		$this->assertSame( array( $suspended, $rows[5] ), end( $jobs ), 'The next job starts after the last ID of this batch.' );

		$this->run_queued_job( array( $suspended, $rows[5] ) );

		$this->assertSame( array( 1, 0, 0, 0, 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The last job reads the last row.' );
		$this->assertCount( 2, $this->queued_job_args_for( $suspended ), 'Nothing is left, so nothing more is queued.' );

		remove_filter( 'bb_notifications_background_enabled', '__return_true' );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
	}

	/**
	 * Without the background updater, a batch whose rows were read meanwhile does not stop the loop in the request.
	 */
	public function test_batch_that_changes_nothing_does_not_stop_the_loop_in_the_request() {
		global $wpdb;

		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 5 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
		add_filter( 'bb_notifications_background_enabled', '__return_false' );

		// The first batch's rows are read by another request between that batch's SELECT and its UPDATE.
		$table      = buddypress()->notifications->table_name;
		$first_pair = array( $rows[0], $rows[1] );
		$raced      = false;
		$race       = function ( $query ) use ( $wpdb, $table, $first_pair, &$raced ) {
			if ( ! $raced && 0 === strpos( ltrim( $query ), "UPDATE {$table} SET is_new = 0 WHERE id IN (" . implode( ',', $first_pair ) . ')' ) ) {
				$raced = true;
				$wpdb->query( "UPDATE {$table} SET is_new = 0 WHERE id IN (" . implode( ',', $first_pair ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			}

			return $query;
		};
		add_filter( 'query', $race );

		BP_Suspend_Member::suspend_user( $suspended );

		remove_filter( 'query', $race );
		remove_filter( 'bb_notifications_background_enabled', '__return_false' );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		$this->assertTrue( $raced, 'The first batch changed nothing.' );
		$this->assertSame( array( 0, 0, 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The later batches still run.' );
	}

	/**
	 * A queued job in the earlier format, with only the member in its arguments, starts from the first row.
	 */
	public function test_queued_job_without_a_cursor_starts_from_the_first_row() {
		global $bb_background_updater;

		if ( ! is_object( $bb_background_updater ) ) {
			$this->markTestSkipped( 'The background updater is not available.' );
		}

		$suspended  = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 3 );
		$rows       = array();
		foreach ( $recipients as $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended );
		}

		// Suspended before the callback was hooked: nothing was marked read yet.
		remove_action( 'bp_suspend_hide_user', 'bb_notifications_read_connections_on_member_suspend', 99 );
		BP_Suspend_Member::suspend_user( $suspended );
		add_action( 'bp_suspend_hide_user', 'bb_notifications_read_connections_on_member_suspend', 99, 1 );
		$this->assertSame( array( 1, 1, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );

		$this->run_queued_job( array( $suspended ) );

		$this->assertSame( array( 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ) );
	}

	/**
	 * A failed UPDATE stops the sweep: no job is queued and, without the background updater, the request does not
	 * try the next batches. The rows stay unread.
	 */
	public function test_failed_update_stops_the_suspend_sweep() {
		global $bb_background_updater, $wpdb;

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		foreach ( array( '__return_true', '__return_false' ) as $background ) {
			if ( '__return_true' === $background && ! is_object( $bb_background_updater ) ) {
				continue;
			}

			$suspended  = self::factory()->user->create();
			$recipients = self::factory()->user->create_many( 5 );
			$rows       = array();
			foreach ( $recipients as $recipient ) {
				$rows[] = $this->add_notification( $recipient, $suspended );
			}

			$attempts = 0;
			add_filter( 'bb_notifications_background_enabled', $background );
			$break_update = $this->break_mark_read_updates( $attempts );
			$suppress     = $wpdb->suppress_errors( true );

			BP_Suspend_Member::suspend_user( $suspended );

			$wpdb->suppress_errors( $suppress );
			remove_filter( 'query', $break_update );
			remove_filter( 'bb_notifications_background_enabled', $background );

			$this->assertTrue( bp_moderation_is_user_suspended( $suspended ) );
			$this->assertSame( 1, $attempts, "Background {$background}: only the first batch is tried." );
			$this->assertSame( array( 1, 1, 1, 1, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), "Background {$background}: the rows stay unread." );
			if ( is_object( $bb_background_updater ) ) {
				$this->assertSame( 0, $this->queued_jobs_for( $suspended ), "Background {$background}: nothing is queued." );
			}
		}

		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
	}

	/**
	 * Auto-suspension at the block threshold suspends through BP_Moderation::hide(), which fires the suspend hook
	 * before the suspension is stored by the priority 10 callback. A third member's request from that member is
	 * marked read.
	 */
	public function test_auto_suspend_at_the_block_threshold_marks_requests_read() {
		update_option( 'bpm_blocking_auto_suspend', 1 );
		update_option( 'bpm_blocking_auto_suspend_threshold', 2 );

		$target  = self::factory()->user->create();
		$first   = self::factory()->user->create();
		$second  = self::factory()->user->create();
		$third   = self::factory()->user->create();
		$request = $this->add_notification( $third, $target );

		$this->block_member( $first, $target );
		$this->assertFalse( bp_moderation_is_user_suspended( $target ), 'One block is below the threshold.' );
		$this->assertSame( 1, $this->is_new_in_db( $request ) );

		// The second block reaches the threshold. block_member() is not used: it checks the block afterwards, and a
		// suspended member no longer reads as blocked.
		self::set_current_user( $second );
		$block = bp_moderation_add(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'Member block',
			)
		);
		$this->assertNotEmpty( $block->report_id, 'The second block is saved.' );
		$this->assertTrue( bp_moderation_is_user_suspended( $target ), 'The second block suspends the member.' );
		$this->assertSame( 0, $this->is_new_in_db( $request ), 'A third member\'s request from the suspended member is read.' );

		delete_option( 'bpm_blocking_auto_suspend' );
		delete_option( 'bpm_blocking_auto_suspend_threshold' );
	}

	/**
	 * Add a notification with the legacy settings on, through the friends API: a request (friendship_request) or,
	 * when $accept is true, the initiator's accepted notification (friendship_accepted).
	 *
	 * @param int  $initiator The member who sends the request.
	 * @param int  $friend    The member who receives it.
	 * @param bool $accept    Whether the friend accepts the request.
	 *
	 * @return int Notification ID: the friend's request, or the initiator's accepted notification.
	 */
	protected function add_legacy_notification( $initiator, $friend, $accept = false ) {
		global $wpdb;

		remove_filter( 'bb_enable_legacy_notification_preference', '__return_false' );
		add_filter( 'bb_enable_legacy_notification_preference', '__return_true' );

		$this->assertTrue( friends_add_friend( $initiator, $friend ) );

		if ( $accept ) {
			self::set_current_user( $friend );
			$this->assertTrue( friends_accept_friendship( (int) BP_Friends_Friendship::get_friendship_id( $initiator, $friend ) ) );
		}

		remove_filter( 'bb_enable_legacy_notification_preference', '__return_true' );
		add_filter( 'bb_enable_legacy_notification_preference', '__return_false' );

		$table   = buddypress()->notifications->table_name;
		$user_id = $accept ? $initiator : $friend;
		$item_id = $accept ? $friend : $initiator;
		$action  = $accept ? 'friendship_accepted' : 'friendship_request';
		$row     = $wpdb->get_row( $wpdb->prepare( "SELECT id, is_new FROM {$table} WHERE user_id = %d AND item_id = %d AND component_action = %s", $user_id, $item_id, $action ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->assertNotEmpty( $row, 'The legacy settings write the ' . $action . ' action.' );
		$this->assertSame( 1, (int) $row->is_new );

		return (int) $row->id;
	}

	/**
	 * With the legacy settings, blocking a member marks the legacy request and accepted notifications between the
	 * two members read, in both directions. Legacy rows from a member who is not blocked stay unread.
	 */
	public function test_block_marks_legacy_connection_notifications_read_in_both_directions() {
		$member    = self::factory()->user->create();
		$blocked   = self::factory()->user->create();
		$initiator = self::factory()->user->create();
		$accepter  = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		// The member's friendship_request from the blocked member, and the reverse row for the blocked member.
		$request     = $this->add_legacy_notification( $blocked, $member );
		$to_blocked  = $this->add_notification( $blocked, $member, 'friendship_accepted' );
		$from_friend = $this->add_legacy_notification( $friend, $member );

		// The initiator's friendship_accepted from the accepter, who the initiator then blocks.
		$accepted       = $this->add_legacy_notification( $initiator, $accepter, true );
		$friend_request = $this->add_legacy_notification( $friend, $initiator );

		$this->block_member( $member, $blocked );
		$this->block_member( $initiator, $accepter );

		$this->assertSame( 0, $this->is_new_in_db( $request ), 'The legacy request from the blocked member is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $to_blocked ), 'The blocked member\'s legacy notification from the blocker is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $accepted ), 'The legacy accepted notification from the blocked member is read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A legacy request from a member who is not blocked stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $friend_request ), 'A legacy request from a member who is not blocked stays unread.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $member ) );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $initiator ) );
	}

	/**
	 * With the legacy settings, suspending a member marks every recipient's legacy request and accepted
	 * notifications from that member read. Legacy rows from other members stay unread.
	 */
	public function test_suspend_marks_legacy_connection_notifications_read() {
		$suspended = self::factory()->user->create();
		$first     = self::factory()->user->create();
		$second    = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		$request     = $this->add_legacy_notification( $suspended, $first );
		$accepted    = $this->add_legacy_notification( $second, $suspended, true );
		$from_friend = $this->add_legacy_notification( $friend, $first );
		$own         = $this->add_legacy_notification( $friend, $suspended );

		BP_Suspend_Member::suspend_user( $suspended );
		$this->assertTrue( bp_moderation_is_user_suspended( $suspended ) );

		$this->assertSame( 0, $this->is_new_in_db( $request ), 'The first recipient\'s legacy request is read.' );
		$this->assertSame( 0, $this->is_new_in_db( $accepted ), 'The second recipient\'s legacy accepted notification is read.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A legacy request from another member stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $own ), 'The suspended member\'s own notifications stay unread.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $first ) );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $second ) );
	}

	/**
	 * Legacy request and accepted notifications past the first batch are marked read by the queued jobs, batch by
	 * batch after the cursor, together with the modern rows. Legacy rows from another member and the suspended
	 * member's own rows stay unread.
	 */
	public function test_queued_suspend_jobs_mark_legacy_rows_after_the_first_batch_read() {
		global $bb_background_updater;

		if ( ! is_object( $bb_background_updater ) ) {
			$this->markTestSkipped( 'The background updater is not available.' );
		}

		$suspended  = self::factory()->user->create();
		$friend     = self::factory()->user->create();
		$recipients = self::factory()->user->create_many( 5 );
		$actions    = array( 'friendship_request', 'friendship_accepted', 'friendship_request', 'bb_connections_new_request', 'friendship_accepted' );
		$rows       = array();
		foreach ( $recipients as $index => $recipient ) {
			$rows[] = $this->add_notification( $recipient, $suspended, $actions[ $index ] );
		}
		$from_friend = $this->add_notification( $recipients[0], $friend, 'friendship_request' );
		$own         = $this->add_notification( $suspended, $friend, 'friendship_request' );

		$batch = function () {
			return 2;
		};
		add_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );
		add_filter( 'bb_notifications_background_enabled', '__return_true' );

		BP_Suspend_Member::suspend_user( $suspended );

		$this->assertSame( array( 0, 0, 1, 1, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The first batch is read in the request.' );
		$this->assertSame( array( array( $suspended, $rows[1] ) ), $this->queued_job_args_for( $suspended ), 'The rest is queued after the last ID of the first batch.' );

		$this->run_queued_job( array( $suspended, $rows[1] ) );

		$this->assertSame( array( 0, 0, 0, 0, 1 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The second batch, a legacy and a modern row, is read by the first job.' );
		$jobs = $this->queued_job_args_for( $suspended );
		$this->assertSame( array( $suspended, $rows[3] ), end( $jobs ), 'The next job starts after the last ID of the second batch.' );

		$this->run_queued_job( array( $suspended, $rows[3] ) );

		remove_filter( 'bb_notifications_background_enabled', '__return_true' );
		remove_filter( 'bb_notification_read_for_moderated_members_batch_size', $batch );

		$this->assertSame( array( 0, 0, 0, 0, 0 ), array_map( array( $this, 'is_new_in_db' ), $rows ), 'The last legacy row is read by the last job.' );
		$this->assertCount( 2, $this->queued_job_args_for( $suspended ), 'Nothing is left, so nothing more is queued.' );
		$this->assertSame( 1, $this->is_new_in_db( $from_friend ), 'A legacy request from another member stays unread.' );
		$this->assertSame( 1, $this->is_new_in_db( $own ), 'The suspended member\'s own notifications stay unread.' );
		$this->assertSame( 0, (int) bp_notifications_get_unread_notification_count( $recipients[4] ), 'The last recipient\'s count drops.' );
		$this->assertSame( 1, (int) bp_notifications_get_unread_notification_count( $recipients[0] ) );
	}

	/**
	 * The default action list is the shared list of connection actions that store the sender in item_id.
	 */
	public function test_default_action_list_is_the_connection_sender_actions() {
		$expected = array(
			'bb_connections_request_accepted',
			'bb_connections_new_request',
			'friendship_accepted',
			'friendship_request',
		);

		$this->assertSame( $expected, bb_notifications_get_connection_sender_actions() );
		$this->assertSame( $expected, bb_notifications_moderated_connection_actions() );
	}

	/**
	 * The filter can still take actions out of the list (here the legacy ones) and add others.
	 */
	public function test_action_list_filter_removes_and_adds_actions() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();

		$legacy  = $this->add_notification( $member, $blocked, 'friendship_request' );
		$modern  = $this->add_notification( $member, $blocked );
		$custom  = $this->add_notification( $member, $blocked, 'prod_11182_custom_connection' );
		$another = $this->add_notification( $member, $blocked, 'prod_11182_other_action' );

		$change_list = function ( $actions ) {
			$actions   = array_diff( $actions, array( 'friendship_request', 'friendship_accepted' ) );
			$actions[] = 'prod_11182_custom_connection';
			return $actions;
		};
		add_filter( 'bb_notifications_moderated_connection_actions', $change_list );

		$this->assertSame( array( 'bb_connections_request_accepted', 'bb_connections_new_request', 'prod_11182_custom_connection' ), bb_notifications_moderated_connection_actions() );

		$this->block_member( $member, $blocked );

		remove_filter( 'bb_notifications_moderated_connection_actions', $change_list );

		$this->assertSame( 1, $this->is_new_in_db( $legacy ), 'An action the filter removed stays unread.' );
		$this->assertSame( 0, $this->is_new_in_db( $modern ) );
		$this->assertSame( 0, $this->is_new_in_db( $custom ), 'An action the filter added is marked read.' );
		$this->assertSame( 1, $this->is_new_in_db( $another ), 'An action outside the list stays unread.' );
	}

	/**
	 * The read-only check bb_notification_is_read_only() gives the same result as before for the four connection
	 * actions (sender from item_id) and for another type (sender from secondary_item_id). The action list it uses
	 * has no filter.
	 */
	public function test_read_only_check_is_unchanged() {
		$member  = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$friend  = self::factory()->user->create();

		$this->block_member( $member, $blocked );

		$change_list = function () {
			return array();
		};
		add_filter( 'bb_notifications_moderated_connection_actions', $change_list );

		$row = function ( $action, $item_id, $secondary_item_id ) use ( $member ) {
			$notification = (object) array(
				'user_id'           => $member,
				'item_id'           => $item_id,
				'secondary_item_id' => $secondary_item_id,
				'component_name'    => 0 === strpos( $action, 'bb_activity' ) ? 'activity' : 'friends',
				'component_action'  => $action,
			);

			$notification->id = $this->add_notification( $member, $item_id, $action );

			return $notification;
		};

		$actions = array( 'bb_connections_request_accepted', 'bb_connections_new_request', 'friendship_accepted', 'friendship_request' );
		foreach ( $actions as $action ) {
			// The sender is item_id; secondary_item_id (a friendship ID there) is ignored.
			$this->assertTrue( bb_notification_is_read_only( $row( $action, $blocked, $friend ) ), $action . ' from the blocked member is read-only.' );
			$this->assertFalse( bb_notification_is_read_only( $row( $action, $friend, $blocked ) ), $action . ' from another member is not read-only.' );
		}

		// Other types take the sender from secondary_item_id.
		$this->assertTrue( bb_notification_is_read_only( $row( 'bb_activity_following_post', $friend, $blocked ) ) );
		$this->assertFalse( bb_notification_is_read_only( $row( 'bb_activity_following_post', $blocked, $friend ) ) );

		remove_filter( 'bb_notifications_moderated_connection_actions', $change_list );
	}
}
