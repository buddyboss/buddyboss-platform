<?php
/**
 * Tests for screens that mark the viewer's notifications read once the page is shown.
 *
 * @package BuddyBoss\Notifications
 */

/**
 * Group invites, group membership requests, mentions, a single activity and the connections
 * screen used to mark notifications read while the page was built, so loading the URL from
 * another site (image, frame, form) changed them. They now queue a "view mark" and the page
 * sends it with a nonce once it is shown.
 *
 * @group notifications
 * @group bb_notification_view_marks
 */
class BB_Tests_Notifications_View_Marks extends BP_UnitTestCase {

	/**
	 * Viewer.
	 *
	 * @var int
	 */
	protected $u1;

	/**
	 * Another member.
	 *
	 * @var int
	 */
	protected $u2;

	public function setUp(): void {
		parent::setUp();

		$this->u1 = self::factory()->user->create();
		$this->u2 = self::factory()->user->create();
		$this->set_current_user( $this->u1 );
		bboss_notification_view_mark_queue( null, true );
	}

	public function tearDown(): void {
		$_POST    = array();
		$_REQUEST = array();
		bboss_notification_view_mark_queue( null, true );
		remove_action( 'wp_footer', 'bboss_notification_print_view_mark_script', 100 );
		bboss()->displayed_user->id = 0;
		parent::tearDown();
	}

	/**
	 * Create an unread notification.
	 *
	 * @param int    $user_id   Recipient.
	 * @param string $component Component name.
	 * @param string $action    Component action.
	 * @param int    $item_id   Item ID.
	 *
	 * @return int
	 */
	protected function notification( $user_id, $component, $action, $item_id = 1 ) {
		return (int) self::factory()->notification->create(
			array(
				'user_id'          => $user_id,
				'item_id'          => $item_id,
				'component_name'   => $component,
				'component_action' => $action,
				'is_new'           => 1,
			)
		);
	}

	/**
	 * Stored is_new flag, bypassing the object cache.
	 *
	 * @param int $id Notification ID.
	 *
	 * @return int
	 */
	protected function is_new( $id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT is_new FROM ' . bboss()->notifications->table_name . ' WHERE id = %d', $id ) );
	}

	/**
	 * Run the AJAX handler and return its decoded JSON reply.
	 *
	 * @param array       $marks Marks to post.
	 * @param string|null $nonce Nonce to send; null for a valid one, '' for none.
	 *
	 * @return array
	 */
	protected function ajax( $marks, $nonce = null ) {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST                     = array(
			'action' => 'bb_mark_viewed_notifications',
			'marks'  => $marks,
		);

		if ( null === $nonce ) {
			$nonce = wp_create_nonce( 'bb_mark_viewed_notifications' );
		}

		if ( '' !== $nonce ) {
			$_POST['nonce'] = $nonce;
		}

		$_REQUEST = $_POST;

		$die = static function () {
			return static function () {
				throw new WPDieException( 'ajax' );
			};
		};

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die );

		ob_start();
		try {
			bboss_notification_ajax_mark_viewed();
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		$output = ob_get_clean();

		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', $die );
		$_SERVER['REQUEST_METHOD'] = 'GET';

		return (array) json_decode( $output, true );
	}

	public function test_invites_screen_writes_nothing_and_queues_a_mark() {
		$n = $this->notification( $this->u1, 'groups', 'bb_groups_new_invite', 3 );

		bboss_groups_screen_invites_mark_notifications();

		$this->assertSame( 1, $this->is_new( $n ), 'Building the page writes nothing.' );
		$this->assertSame(
			array(
				array(
					'context' => 'groups_invites',
					'item_id' => 0,
				),
			),
			bboss_notification_view_mark_queue()
		);
		$this->assertSame( 100, has_action( 'wp_footer', 'bboss_notification_print_view_mark_script' ) );
	}

	public function test_nothing_is_queued_when_nothing_is_unread() {
		$this->notification( $this->u2, 'groups', 'bb_groups_new_invite', 3 );

		bboss_groups_screen_invites_mark_notifications();

		$this->assertSame( array(), bboss_notification_view_mark_queue(), "Another member's invite does not count." );
		$this->assertFalse( has_action( 'wp_footer', 'bboss_notification_print_view_mark_script' ) );
	}

	public function test_nothing_is_queued_for_a_logged_out_visitor() {
		$this->notification( $this->u1, 'groups', 'bb_groups_new_invite', 3 );
		$this->set_current_user( 0 );

		$this->assertFalse( bboss_notification_defer_view_mark( 'groups_invites' ) );
		$this->assertSame( array(), bboss_notification_view_mark_queue() );
	}

	public function test_unknown_context_is_not_queued() {
		$this->assertFalse( bboss_notification_defer_view_mark( 'not_registered' ) );
		$this->assertSame( array(), bboss_notification_view_mark_queue() );
	}

	public function test_footer_script_carries_the_nonce_and_runs_only_in_the_top_window() {
		$this->notification( $this->u1, 'groups', 'group_invite', 3 );
		bboss_groups_screen_invites_mark_notifications();

		ob_start();
		bboss_notification_print_view_mark_script();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'bb_mark_viewed_notifications', $html );
		$this->assertStringContainsString( wp_create_nonce( 'bb_mark_viewed_notifications' ), $html );
		$this->assertStringContainsString( '"context":"groups_invites"', $html );
		$this->assertStringContainsString( 'window.self!==window.top', $html, 'A framed page sends nothing.' );
		$this->assertStringContainsString( 'credentials:"same-origin"', $html );
	}

	public function test_footer_script_is_empty_without_marks() {
		ob_start();
		bboss_notification_print_view_mark_script();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_ajax_needs_the_nonce() {
		$n = $this->notification( $this->u1, 'groups', 'bb_groups_new_invite', 3 );

		$reply = $this->ajax( array( array( 'context' => 'groups_invites' ) ), '' );
		$this->assertFalse( $reply['success'] );
		$this->assertSame( 1, $this->is_new( $n ), 'No nonce: unchanged.' );

		$this->set_current_user( $this->u2 );
		$u2_nonce = wp_create_nonce( 'bb_mark_viewed_notifications' );
		$this->set_current_user( $this->u1 );

		$reply = $this->ajax( array( array( 'context' => 'groups_invites' ) ), $u2_nonce );
		$this->assertFalse( $reply['success'] );
		$this->assertSame( 1, $this->is_new( $n ), "Another member's nonce: unchanged." );

		$reply = $this->ajax( array( array( 'context' => 'groups_invites' ) ) );
		$this->assertTrue( $reply['success'] );
		$this->assertSame( 0, $this->is_new( $n ), 'Valid nonce: read.' );
	}

	public function test_ajax_marks_only_the_viewers_own_notifications() {
		$mine   = $this->notification( $this->u1, 'groups', 'group_invite', 3 );
		$theirs = $this->notification( $this->u2, 'groups', 'group_invite', 3 );

		$this->ajax( array( array( 'context' => 'groups_invites' ) ) );

		$this->assertSame( 0, $this->is_new( $mine ) );
		$this->assertSame( 1, $this->is_new( $theirs ) );
	}

	public function test_ajax_ignores_unknown_contexts_and_bad_input() {
		$n = $this->notification( $this->u1, 'groups', 'group_invite', 3 );

		$reply = $this->ajax( array( array( 'context' => 'nope' ), 'x', array( 'context' => array( 'groups_invites' ) ) ) );

		$this->assertTrue( $reply['success'] );
		$this->assertSame( 0, $reply['data']['marked'] );
		$this->assertSame( 1, $this->is_new( $n ) );
	}

	public function test_membership_requests_screen_marks_only_for_a_group_organizer_or_moderator() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u1 ) );
		$h = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );

		$request       = $this->notification( $this->u1, 'groups', 'bb_groups_new_request', $g );
		$other_request = $this->notification( $this->u1, 'groups', 'bb_groups_new_request', $h );

		bboss_groups_screen_group_admin_requests_mark_notifications( $g );
		$this->assertSame( 1, $this->is_new( $request ), 'Building the page writes nothing.' );
		$this->assertSame(
			array(
				array(
					'context' => 'groups_requests',
					'item_id' => $g,
				),
			),
			bboss_notification_view_mark_queue()
		);

		$this->ajax( array( array( 'context' => 'groups_requests', 'item_id' => $h ) ) );
		$this->assertSame( 1, $this->is_new( $other_request ), 'Not an organizer of that group: unchanged.' );

		$this->ajax( array( array( 'context' => 'groups_requests', 'item_id' => $g ) ) );
		$this->assertSame( 0, $this->is_new( $request ), 'Organizer: read.' );
		$this->assertSame( 1, $this->is_new( $other_request ), 'Only the group that was shown.' );
	}

	public function test_single_activity_marks_its_mentions_only_when_the_viewer_can_read_it() {
		$a       = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$mention = $this->notification( $this->u1, 'activity', 'bb_new_mention', $a );
		$follow  = $this->notification( $this->u1, 'activity', 'bb_activity_following_post', $a );
		$other   = $this->notification( $this->u1, 'activity', 'bb_new_mention', $a + 100 );

		bboss_activity_remove_screen_notifications_single_activity_permalink( new BBoss_Activity_Activity( $a ) );
		$this->assertSame( 1, $this->is_new( $mention ), 'Building the page writes nothing.' );

		$deny = static function () {
			return false;
		};
		add_filter( 'bp_activity_user_can_read', $deny );
		$this->ajax( array( array( 'context' => 'activity_single', 'item_id' => $a ) ) );
		remove_filter( 'bp_activity_user_can_read', $deny );
		$this->assertSame( 1, $this->is_new( $mention ), 'Activity the viewer cannot read: unchanged.' );

		$this->ajax( array( array( 'context' => 'activity_single', 'item_id' => $a ) ) );
		$this->assertSame( 0, $this->is_new( $mention ) );
		$this->assertSame( 0, $this->is_new( $follow ) );
		$this->assertSame( 1, $this->is_new( $other ), 'Another activity: unchanged.' );
	}

	public function test_mentions_screen_resets_new_mentions_only_from_the_page() {
		$n = $this->notification( $this->u1, 'activity', 'new_at_mention', 9 );
		bboss_update_user_meta( $this->u1, 'bp_new_mention_count', 1 );
		bboss_update_user_meta( $this->u1, 'bp_new_mentions', array( 9 ) );

		bboss()->displayed_user->id = $this->u1;
		$this->assertTrue( bboss_is_my_profile() );

		bboss_activity_reset_my_new_mentions();
		$this->assertSame( 1, $this->is_new( $n ), 'Building the page writes nothing.' );
		$this->assertSame( '1', (string) bboss_get_user_meta( $this->u1, 'bp_new_mention_count', true ), 'New mentions are kept until the page is shown.' );
		$this->assertSame( 'activity_mentions', bboss_notification_view_mark_queue()[0]['context'] );

		$this->ajax( array( array( 'context' => 'activity_mentions' ) ) );
		$this->assertSame( 0, $this->is_new( $n ) );
		$this->assertEmpty( bboss_get_user_meta( $this->u1, 'bp_new_mention_count', true ) );
		$this->assertEmpty( bboss_get_user_meta( $this->u1, 'bp_new_mentions', true ) );
	}

	public function test_mentions_screen_of_another_member_queues_nothing() {
		$this->notification( $this->u1, 'activity', 'new_at_mention', 9 );
		bboss()->displayed_user->id = $this->u2;

		bboss_activity_reset_my_new_mentions();
		$this->assertSame( array(), bboss_notification_view_mark_queue() );
	}

	public function test_connections_screen_marks_accepted_connections_from_the_page() {
		$n = $this->notification( $this->u1, 'friends', 'bb_connections_request_accepted', $this->u2 );

		bboss_friends_mark_friendship_accepted_notifications_by_type();
		$this->assertSame( 1, $this->is_new( $n ), 'Building the page writes nothing.' );
		$this->assertSame( 'friends_accepted', bboss_notification_view_mark_queue()[0]['context'] );

		$this->ajax( array( array( 'context' => 'friends_accepted' ) ) );
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_in_an_ajax_request_the_mark_runs_at_once() {
		$n = $this->notification( $this->u1, 'groups', 'group_invite', 3 );

		add_filter( 'wp_doing_ajax', '__return_true' );
		$this->assertTrue( bboss_notification_defer_view_mark( 'groups_invites' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$this->assertSame( 0, $this->is_new( $n ) );
		$this->assertSame( array(), bboss_notification_view_mark_queue() );
	}

	public function test_check_reuses_the_cached_count() {
		global $wpdb;

		$this->notification( $this->u1, 'groups', 'group_invite', 3 );

		bboss_groups_screen_invites_mark_notifications();
		$before = $wpdb->num_queries;
		bboss_groups_screen_invites_mark_notifications();

		$this->assertSame( $before, $wpdb->num_queries, 'The second check is served from the cache.' );
	}
}
