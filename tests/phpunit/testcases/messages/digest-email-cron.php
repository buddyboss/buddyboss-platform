<?php
/**
 * Tests for the delayed-notification digest cron scheduling and the digest producer (PROD-10519).
 *
 * @package BuddyBoss\Messages
 */

/**
 * Saving the Messages panel in Settings 2.0 must leave the digest cron scheduled, and the digest
 * producer must type each recipient's email by that recipient's own unread count.
 *
 * @group messages
 * @group bb_digest
 */
class BB_Tests_Messages_Digest_Email_Cron extends BP_UnitTestCase_Emails {

	/**
	 * Load the Settings 2.0 messages callbacks (only loaded for admin/AJAX requests at boot).
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! function_exists( 'bboss_messages_reschedule_cron_after_save' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/settings/messages/callbacks.php';
		}

		$timestamp = wp_next_scheduled( 'bb_digest_email_notifications_hook' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'bb_digest_email_notifications_hook' );
		}

		$this->declared_crons = bboss_core_cron()->crons;
		bboss_core_cron()->crons = array();
	}

	/**
	 * Crons declared to BBoss_Core_Cron before the test.
	 *
	 * @var array
	 */
	protected $declared_crons = array();

	/**
	 * Leave no digest event behind.
	 */
	public function tearDown(): void {
		wp_clear_scheduled_hook( 'bb_digest_email_notifications_hook' );
		bboss_core_cron()->crons = $this->declared_crons;
		unset( $_POST['time_delay_email_notification'], $_POST['delay_email_notification'], $_POST['_wpnonce'] );
		remove_filter( 'bb_enable_legacy_notification_preference', '__return_true' );
		remove_filter( 'bp_get_root_blog_id', array( $this, 'other_root_blog_id' ) );
		remove_filter( 'bp_core_cron_schedule_bb_digest_email_notifications_hook', array( $this, 'veto_digest_event' ) );
		remove_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		remove_action( 'bp_send_email', array( $this, 'capture_email' ), 10 );
		parent::tearDown();
	}

	/**
	 * Run the load-time repair the way a request does (`bp_init` priority 11).
	 */
	protected function run_load_time_schedule() {
		bboss_messages_maybe_schedule_digest_email_notifications();
	}

	/**
	 * Veto the digest event through the BBoss_Core_Cron per-hook filter.
	 *
	 * @return bool
	 */
	public function veto_digest_event() {
		return false;
	}

	/**
	 * Count scheduled digest events.
	 *
	 * @return int
	 */
	protected function count_digest_events() {
		$count = 0;
		foreach ( (array) _get_cron_array() as $hooks ) {
			if ( isset( $hooks['bb_digest_email_notifications_hook'] ) ) {
				$count += count( $hooks['bb_digest_email_notifications_hook'] );
			}
		}

		return $count;
	}

	/**
	 * Repair — runs on every load, after `bp_init` priority 10 where the BuddyBoss cron intervals
	 * (bb_schedule_15min, …) are registered; earlier, wp_schedule_event() rejects the recurrence
	 * and the repair would silently do nothing on a real site (the test process has the
	 * intervals registered already, so only the priority can be pinned here).
	 */
	public function test_digest_repair_runs_after_the_cron_intervals_are_registered() {
		$priority = has_action( 'bp_init', 'bboss_messages_maybe_schedule_digest_email_notifications' );
		$this->assertIsInt( $priority );
		$this->assertGreaterThan( 10, $priority );
	}

	/**
	 * Repair — it schedules the event itself and declares nothing to BBoss_Core_Cron, so the cron
	 * singleton is not built earlier than on release (that would start scheduling unrelated
	 * declared crons, e.g. the media/document/video symlink deleters).
	 */
	public function test_digest_repair_does_not_declare_crons_to_bp_core_cron() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );

		$this->run_load_time_schedule();

		$this->assertNotFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ), 'precondition: the repair ran' );
		$this->assertSame( array(), bboss_core_cron()->crons, 'nothing declared to BP_Core_Cron' );
	}

	/**
	 * Repair — honours the same per-hook veto BBoss_Core_Cron::schedule() applies.
	 */
	public function test_no_digest_event_on_load_when_the_cron_filter_vetoes_it() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		add_filter( 'bp_core_cron_schedule_bb_digest_email_notifications_hook', array( $this, 'veto_digest_event' ) );

		$this->run_load_time_schedule();

		remove_filter( 'bp_core_cron_schedule_bb_digest_email_notifications_hook', array( $this, 'veto_digest_event' ) );
		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Repair — a site that lost the event (e.g. a Settings 2.0 save from 3.0.0 until 3.6.2) gets it back
	 * on the next load, with the saved interval.
	 */
	public function test_missing_digest_event_is_recreated_on_load() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 30 );
		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ), 'precondition: event missing' );

		$this->run_load_time_schedule();

		$this->assertNotFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 'bb_schedule_30min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 1, $this->count_digest_events() );
	}

	/**
	 * Repair — an existing event is left exactly as it is (no second event, no new time).
	 */
	public function test_existing_digest_event_is_not_changed_on_load() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 30 );
		$when = time() + 600;
		wp_schedule_event( $when, 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );

		$this->run_load_time_schedule();
		$this->run_load_time_schedule();

		$this->assertSame( $when, wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 1, $this->count_digest_events() );
	}

	/**
	 * Repair — no event when delayed emails are off: the immediate emails are sent then, so a
	 * digest event has nothing to deliver.
	 */
	public function test_no_digest_event_on_load_when_delay_is_disabled() {
		bboss_update_option( 'delay_email_notification', 0 );
		bboss_update_option( 'time_delay_email_notification', 15 );

		$this->run_load_time_schedule();

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Repair — no event with the legacy notification preferences (delayed emails do not apply).
	 */
	public function test_no_digest_event_on_load_with_legacy_notification_preferences() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		add_filter( 'bb_enable_legacy_notification_preference', '__return_true' );

		$this->run_load_time_schedule();

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Repair — during a legacy settings save the stored option is stale (the save runs later),
	 * so the declaration must leave that request to bboss_schedule_event_on_update_notification_settings().
	 * Without this, turning the delay off through the legacy form would re-create the event.
	 */
	public function test_no_digest_event_on_load_during_a_legacy_settings_save() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		$_POST['time_delay_email_notification'] = '15';
		$_POST['_wpnonce']                      = wp_create_nonce( 'bp-notifications-options' );

		$this->run_load_time_schedule();

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Repair — a POST that carries the delay field without the settings nonce is not a settings
	 * save, so it must not stop the repair from re-creating a missing event.
	 */
	public function test_digest_event_is_recreated_on_load_when_the_delay_post_has_no_nonce() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		$_POST['time_delay_email_notification'] = '15';

		$this->run_load_time_schedule();

		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Legacy save handler — a POST without the `bp-notifications-options` nonce, sent from a
	 * moderator's session, must not change the digest schedule.
	 */
	public function test_delay_post_without_nonce_does_not_change_the_digest_schedule() {
		$this->set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		wp_schedule_event( time(), 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );

		$_POST['delay_email_notification']      = '1';
		$_POST['time_delay_email_notification'] = '720';

		bboss_schedule_event_on_update_notification_settings();
		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );

		// A wrong nonce is treated the same way.
		$_POST['_wpnonce'] = wp_create_nonce( 'some-other-action' );
		bboss_schedule_event_on_update_notification_settings();
		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 1, $this->count_digest_events() );
	}

	/**
	 * Legacy save handler — the same POST with the settings nonce still re-schedules the event.
	 */
	public function test_delay_post_with_nonce_changes_the_digest_schedule() {
		$this->set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		wp_schedule_event( time(), 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );

		$_POST['delay_email_notification']      = '1';
		$_POST['time_delay_email_notification'] = '720';
		$_POST['_wpnonce']                      = wp_create_nonce( 'bp-notifications-options' );

		bboss_schedule_event_on_update_notification_settings();

		$this->assertSame( 'bb_schedule_12hours', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Legacy save handler — a member without the moderate capability cannot change the digest
	 * schedule, even with a valid settings nonce in the request.
	 */
	public function test_delay_post_from_a_member_does_not_change_the_digest_schedule() {
		$this->set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		wp_schedule_event( time(), 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );

		$_POST['delay_email_notification']      = '1';
		$_POST['time_delay_email_notification'] = '720';
		$_POST['_wpnonce']                      = wp_create_nonce( 'bp-notifications-options' );

		bboss_schedule_event_on_update_notification_settings();

		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 1, $this->count_digest_events() );
		$this->assertSame( '15', (string) bboss_get_option( 'time_delay_email_notification' ), 'The stored delay is untouched.' );
	}

	/**
	 * S2 — after the Settings 2.0 save callback runs with the delay enabled, the digest event
	 * must be scheduled in the same request (release: unscheduled, never rescheduled).
	 */
	public function test_settings_2_0_save_schedules_the_digest_event() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 30 );

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ), 'precondition: not scheduled' );

		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'time_delay_email_notification' => 30 ) );

		$next = wp_next_scheduled( 'bb_digest_email_notifications_hook' );
		$this->assertNotFalse( $next, 'digest event must be scheduled by the save callback itself' );
		$this->assertLessThanOrEqual( time() + 5, $next, 'first run is now, so wp-cron picks it up on the next request' );
		$this->assertSame( 'bb_schedule_30min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * S2 — a second save with a new interval replaces the schedule instead of stacking events.
	 */
	public function test_settings_2_0_save_replaces_the_digest_schedule() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'time_delay_email_notification' => 15 ) );
		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );

		bboss_update_option( 'time_delay_email_notification', 60 );
		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'time_delay_email_notification' => 60 ) );
		$this->assertSame( 'bb_schedule_1hour', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );

		$events = _get_cron_array();
		$count  = 0;
		foreach ( $events as $hooks ) {
			if ( isset( $hooks['bb_digest_email_notifications_hook'] ) ) {
				$count += count( $hooks['bb_digest_email_notifications_hook'] );
			}
		}
		$this->assertSame( 1, $count, 'exactly one digest event' );
	}

	/**
	 * S2 — disabling the delay unschedules the event (negative case).
	 */
	public function test_settings_2_0_save_with_delay_disabled_unschedules_the_digest_event() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'time_delay_email_notification' => 15 ) );
		$this->assertNotFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );

		bboss_update_option( 'delay_email_notification', 0 );
		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'delay_email_notification' => 0 ) );
		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * A root blog ID that is not the current blog (a subsite request on a network-activated
	 * multisite, where BP reads its settings from the main site).
	 *
	 * @return int
	 */
	public function other_root_blog_id() {
		return get_current_blog_id() + 1;
	}

	/**
	 * Repair — only the root blog gets the event. The save paths and the component toggle only
	 * remove it there, so a subsite event would keep sending digests after the delay is turned
	 * off, on top of the immediate emails.
	 */
	public function test_no_digest_event_on_load_outside_the_root_blog() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		add_filter( 'bp_get_root_blog_id', array( $this, 'other_root_blog_id' ) );
		$this->assertFalse( bboss_is_root_blog(), 'precondition: this request is not on the root blog' );

		$this->run_load_time_schedule();

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Settings 2.0 save — no event while delayed emails are not in effect, even though the
	 * stored option is on. The immediate message emails stand down only when
	 * bboss_check_delay_email_notification() is true (it is false, or undefined, with the
	 * Notifications component off), so an event here would email every message twice.
	 */
	public function test_settings_2_0_save_does_not_schedule_when_delay_is_not_in_effect() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );

		// Positive control: the same save schedules while delay is in effect.
		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'delay_email_notification' => 1 ) );
		$this->assertNotFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ), 'precondition: the save schedules while delay is in effect' );

		add_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		$this->assertFalse( bboss_check_delay_email_notification(), 'precondition: delay is not in effect' );

		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'delay_email_notification' => 1 ) );

		$this->assertFalse( wp_next_scheduled( 'bb_digest_email_notifications_hook' ) );
	}

	/**
	 * Emails captured on the `bp_send_email` action.
	 *
	 * @var array
	 */
	protected $sent = array();

	/**
	 * Capture an email handed to `bp_send_email`.
	 *
	 * @param BBoss_Email $email      Email object.
	 * @param string   $email_type Email type.
	 * @param mixed    $to         Recipient.
	 */
	public function capture_email( $email, $email_type, $to ) {
		$this->sent[] = array( $email_type, $to instanceof WP_User ? (int) $to->ID : (int) $to );
	}

	/**
	 * Digest producer — an event left scheduled from any source (a component toggle, a 2.x
	 * install, a third-party scheduler) must not email messages whose immediate email already
	 * went out because delayed emails are not in effect.
	 */
	public function test_digest_sends_nothing_when_delay_is_not_in_effect() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );

		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		$this->sent = array();
		add_action( 'bp_send_email', array( $this, 'capture_email' ), 10, 3 );

		// While the delay is in effect the send is suppressed and the message waits for the digest.
		bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'S',
				'content'    => 'one',
			)
		);
		$this->assertSame( array(), $this->sent, 'precondition: no immediate email while delay is in effect' );

		// Positive control: the digest delivers it.
		bboss_digest_message_email_notifications();
		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'precondition: the digest emails the waiting message' );

		// Delay is no longer in effect, so the next message is emailed at once.
		add_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		$this->sent = array();
		$thread_id  = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'S',
				'content'    => 'two',
			)
		);
		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'precondition: the immediate email went out' );
		$message_id = (int) BBoss_Messages_Thread::get_last_message( (int) $thread_id )->id;

		$this->sent = array();
		bboss_digest_message_email_notifications();

		$this->assertSame( array(), $this->sent, 'the digest must not email it a second time' );
		$this->assertEmpty( bboss_messages_get_meta( $message_id, 'bb_sent_digest_email' ), 'the message is left untouched' );
	}

	/**
	 * Turning the delay off and back on records each edge; other changes leave the markers alone.
	 */
	public function test_turning_the_delay_off_and_on_records_each_edge() {
		$datetime = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';

		bboss_update_option( 'delay_email_notification', 1 );
		bboss_delete_option( 'bb_delay_email_notification_enabled_at' );
		bboss_delete_option( 'bb_delay_email_notification_disabled_at' );

		bboss_update_option( 'delay_email_notification', 0 );
		$this->assertSame( 1, preg_match( $datetime, (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' ) ), 'turning the delay off records a UTC datetime' );
		$this->assertSame( '', (string) bboss_get_option( 'bb_delay_email_notification_enabled_at', '' ), 'turning the delay off does not record an on edge' );

		bboss_update_option( 'delay_email_notification', 1 );
		$this->assertSame( 1, preg_match( $datetime, (string) bboss_get_option( 'bb_delay_email_notification_enabled_at', '' ) ), 'turning the delay back on records a UTC datetime' );

		bboss_update_option( 'bb_delay_email_notification_enabled_at', '2000-01-01 00:00:00' );
		bboss_update_option( 'time_delay_email_notification', 30 );
		$this->assertSame( '2000-01-01 00:00:00', bboss_get_option( 'bb_delay_email_notification_enabled_at' ), 'other delay changes leave the markers alone' );
	}

	/**
	 * Nothing is recorded when a site forces the delay on with the filter, because the
	 * effective setting never changed and no message was emailed at once.
	 */
	public function test_no_marker_when_the_filter_forces_the_delay_on() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_delete_option( 'bb_delay_email_notification_enabled_at' );
		bboss_delete_option( 'bb_delay_email_notification_disabled_at' );
		add_filter( 'bb_delay_email_notifications_enabled', '__return_true' );

		bboss_update_option( 'delay_email_notification', 0 );
		bboss_update_option( 'delay_email_notification', 1 );

		remove_filter( 'bb_delay_email_notifications_enabled', '__return_true' );
		$this->assertSame( '', (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' ) );
		$this->assertSame( '', (string) bboss_get_option( 'bb_delay_email_notification_enabled_at', '' ) );
	}

	/**
	 * A message still waiting for the digest when the delay is turned off and back on was never
	 * emailed, so the digest must still send it.
	 */
	public function test_digest_still_sends_a_message_that_was_waiting_when_the_delay_was_toggled() {
		global $wpdb;

		bboss_update_option( 'time_delay_email_notification', 15 );
		bboss_update_option( 'delay_email_notification', 1 );

		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		$this->sent = array();
		add_action( 'bp_send_email', array( $this, 'capture_email' ), 10, 3 );

		// Delay on: the message waits for the digest.
		$thread_id = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'S',
				'content'    => 'waiting for the digest',
			)
		);
		$this->assertSame( array(), $this->sent, 'precondition: no immediate email while delay is in effect' );

		// Sent two minutes ago, before the delay is turned off and on again.
		$message_id = (int) BBoss_Messages_Thread::get_last_message( (int) $thread_id )->id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			bboss()->messages->table_name_messages,
			array( 'date_sent' => gmdate( 'Y-m-d H:i:s', time() - 2 * MINUTE_IN_SECONDS ) ),
			array( 'id' => $message_id )
		);
		bboss_update_option( 'bb_delay_email_notification_disabled_at', gmdate( 'Y-m-d H:i:s', time() - MINUTE_IN_SECONDS ) );
		bboss_update_option( 'bb_delay_email_notification_enabled_at', bboss_core_current_time() );

		bboss_digest_message_email_notifications();

		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'the waiting message is still emailed' );
		$this->assertSame( 'yes', bboss_messages_get_meta( $message_id, 'bb_sent_digest_email' ) );
	}

	/**
	 * M-1 — after the delay is turned back on, the digest must not email messages that were
	 * already emailed at once while it was off, even though they are inside the delay window.
	 */
	public function test_digest_skips_messages_emailed_while_the_delay_was_off() {
		global $wpdb;

		bboss_update_option( 'time_delay_email_notification', 15 );
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'delay_email_notification', 0 );
		$this->assertNotSame( '', (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' ), 'precondition: the off edge is recorded' );

		// Turned off two minutes ago, so the message below falls inside the off period.
		bboss_update_option( 'bb_delay_email_notification_disabled_at', gmdate( 'Y-m-d H:i:s', time() - 2 * MINUTE_IN_SECONDS ) );

		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		$this->sent = array();
		add_action( 'bp_send_email', array( $this, 'capture_email' ), 10, 3 );

		// Delay off: the message is emailed at once.
		$thread_id = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'S',
				'content'    => 'sent while the delay was off',
			)
		);
		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'precondition: the immediate email went out' );

		// Sent a minute ago, so it is inside the 15 minute window but before the delay comes back.
		$old_message_id = (int) BBoss_Messages_Thread::get_last_message( (int) $thread_id )->id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			bboss()->messages->table_name_messages,
			array( 'date_sent' => gmdate( 'Y-m-d H:i:s', time() - MINUTE_IN_SECONDS ) ),
			array( 'id' => $old_message_id )
		);

		bboss_update_option( 'delay_email_notification', 1 );

		// Positive control: a message sent after the delay is back waits for the digest.
		$this->sent = array();
		bboss_messages_new_message(
			array(
				'sender_id' => $sender,
				'thread_id' => $thread_id,
				'content'   => 'sent after the delay came back',
			)
		);
		$this->assertSame( array(), $this->sent, 'precondition: no immediate email while delay is in effect' );

		bboss_digest_message_email_notifications();

		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'exactly one email: the new message' );
		$this->assertEmpty( bboss_messages_get_meta( $old_message_id, 'bb_sent_digest_email' ), 'the already-emailed message is not picked up' );
	}

	/**
	 * L-1 — the Settings 2.0 save clears every scheduled occurrence, so a duplicate event (two
	 * concurrent repairs, a third-party scheduler) cannot survive it.
	 */
	public function test_settings_2_0_save_clears_duplicate_digest_events() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );

		// Two stale events on an old interval.
		wp_schedule_event( time(), 'bb_schedule_1hour', 'bb_digest_email_notifications_hook' );
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'bb_schedule_1hour', 'bb_digest_email_notifications_hook' );
		$this->assertSame( 2, $this->count_digest_events(), 'precondition: two digest events' );

		bboss_messages_reschedule_cron_after_save( 'messages', array(), array( 'time_delay_email_notification' => 15 ) );

		$this->assertSame( 1, $this->count_digest_events() );
		$this->assertSame( 'bb_schedule_15min', wp_get_schedule( 'bb_digest_email_notifications_hook' ), 'the remaining event is the fresh one on the saved interval, not a stale leftover' );
	}

	/**
	 * N1 — on a site that never stored the delay option (it defaults to on), the first save
	 * that turns the delay off adds the option instead of updating it. That must still record
	 * the off edge, or a message that was waiting for the digest is skipped when the delay is
	 * turned back on.
	 */
	public function test_turning_off_a_never_stored_delay_records_the_off_edge() {
		global $wpdb;

		bboss_update_option( 'time_delay_email_notification', 15 );
		bboss_delete_option( 'delay_email_notification' );
		bboss_delete_option( 'bb_delay_email_notification_enabled_at' );
		bboss_delete_option( 'bb_delay_email_notification_disabled_at' );
		$this->assertTrue( bboss_check_delay_email_notification(), 'precondition: the missing option defaults to delay on' );

		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		$this->sent = array();
		add_action( 'bp_send_email', array( $this, 'capture_email' ), 10, 3 );

		// Delay on by default: the message waits for the digest.
		$thread_id = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'S',
				'content'    => 'waiting for the digest',
			)
		);
		$this->assertSame( array(), $this->sent, 'precondition: no immediate email while delay is in effect' );

		// Sent five minutes ago, before the delay is turned off.
		$message_id = (int) BBoss_Messages_Thread::get_last_message( (int) $thread_id )->id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			bboss()->messages->table_name_messages,
			array( 'date_sent' => gmdate( 'Y-m-d H:i:s', time() - 5 * MINUTE_IN_SECONDS ) ),
			array( 'id' => $message_id )
		);

		// First ever save of the option: added, not updated.
		bboss_update_option( 'delay_email_notification', 0 );
		$this->assertNotSame( '', (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' ), 'adding the option as off records the off edge' );

		bboss_update_option( 'delay_email_notification', 1 );
		bboss_digest_message_email_notifications();

		$this->assertSame( array( array( 'messages-unread', $recipient ) ), $this->sent, 'the waiting message is still emailed' );
		$this->assertSame( 'yes', bboss_messages_get_meta( $message_id, 'bb_sent_digest_email' ) );
	}

	/**
	 * Adding the delay option as on (its default) is not a change, so nothing is recorded.
	 */
	public function test_adding_the_delay_option_as_on_records_nothing() {
		bboss_delete_option( 'delay_email_notification' );
		bboss_delete_option( 'bb_delay_email_notification_enabled_at' );
		bboss_delete_option( 'bb_delay_email_notification_disabled_at' );

		bboss_update_option( 'delay_email_notification', 1 );

		$this->assertSame( '', (string) bboss_get_option( 'bb_delay_email_notification_disabled_at', '' ) );
		$this->assertSame( '', (string) bboss_get_option( 'bb_delay_email_notification_enabled_at', '' ) );
	}

	/**
	 * Replay BBoss_Feature_Registry::bb_activate_feature( 'messages' ) as far as the digest event
	 * is concerned: the component list is saved first, then `bp_core_install` and
	 * `bb_feature_activated` fire. (Settings 2.0 features are not registered in the test
	 * bootstrap, so the registry method itself cannot be called here.)
	 */
	protected function activate_messages_like_settings_2_0() {
		$active_components             = bboss_get_option( 'bp-active-components', array() );
		$active_components['messages'] = 1;

		bboss_update_option( 'bp-active-components', $active_components );
		do_action( 'bp_core_install', $active_components );
		do_action( 'bb_feature_activated', 'messages' );
	}

	/**
	 * PROD-10189 — turning "Private Messaging" on from its Settings 2.0 card saves the component
	 * list before `bp_core_install` fires, so the component-diff scheduler never sees the change
	 * and the activation request itself creates no event. The first request after activation
	 * must create it on the saved interval.
	 */
	public function test_activating_messages_from_settings_2_0_schedules_the_digest_event_on_the_next_load() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 60 );

		$this->activate_messages_like_settings_2_0();
		$this->assertSame( 0, $this->count_digest_events(), 'precondition: the activation request schedules nothing (PROD-10189 root cause)' );

		$this->run_load_time_schedule();

		$this->assertSame( 'bb_schedule_1hour', wp_get_schedule( 'bb_digest_email_notifications_hook' ) );
		$this->assertSame( 1, $this->count_digest_events() );
	}

	/**
	 * PROD-10189 — activation creates no event while delayed emails are not in effect
	 * (e.g. the Notifications component is off), even though the stored option is on.
	 */
	public function test_activating_messages_does_not_schedule_when_delay_is_not_in_effect() {
		bboss_update_option( 'delay_email_notification', 1 );
		bboss_update_option( 'time_delay_email_notification', 15 );
		add_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		$this->assertFalse( bboss_check_delay_email_notification(), 'precondition: delay is not in effect' );

		$this->activate_messages_like_settings_2_0();
		$this->run_load_time_schedule();

		$this->assertSame( 0, $this->count_digest_events() );
	}

	/**
	 * PROD-10189 — turning "Private Messaging" off from its Settings 2.0 card removes every
	 * digest event, duplicates included.
	 */
	public function test_deactivating_messages_clears_every_digest_event() {
		$this->assertSame( 10, has_action( 'bb_feature_deactivated', 'bboss_messages_unschedule_digest_cron_on_feature_deactivate' ) );

		wp_schedule_event( time(), 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );
		$this->assertSame( 2, $this->count_digest_events(), 'precondition: two digest events' );

		do_action( 'bb_feature_deactivated', 'messages' );

		$this->assertSame( 0, $this->count_digest_events() );
	}

	/**
	 * PROD-10189 — turning off any other feature leaves the digest event alone.
	 */
	public function test_deactivating_another_feature_keeps_the_digest_event() {
		wp_schedule_event( time(), 'bb_schedule_15min', 'bb_digest_email_notifications_hook' );

		do_action( 'bb_feature_deactivated', 'activity' );

		$this->assertSame( 1, $this->count_digest_events() );
	}

	/**
	 * PROD-10189 — activation adds no scheduler of its own (the load-time repair owns it), so
	 * no event is created during the activation request with the checks it applies skipped.
	 */
	public function test_activation_adds_no_digest_scheduler_of_its_own() {
		$this->assertFalse( has_action( 'bb_feature_activated', 'bb_messages_schedule_digest_cron_on_feature_activate' ) );
	}
}
