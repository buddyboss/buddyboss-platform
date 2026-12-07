<?php
/**
 * Tests for the notification read token on mark-read links.
 *
 * @package BuddyBoss\Notifications
 */

/**
 * Notification links that mark a notification read (`?cid=`, `?rid=`, `?crid=`, `?nid=`,
 * `?n=`, `?new`) do so only when they carry the recipient's read token. Without it the page
 * still loads and only the write is skipped.
 *
 * @group notifications
 * @group bb_notification_read_token
 */
class BB_Tests_Notifications_Read_Token extends BP_UnitTestCase {

	/**
	 * Recipient.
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
	}

	public function tearDown(): void {
		$_GET = array();
		parent::tearDown();
	}

	/**
	 * Create an unread notification for a user.
	 *
	 * @param int    $user_id   Recipient.
	 * @param string $component Component name.
	 * @param string $action    Component action.
	 * @param int    $item_id   Item ID.
	 *
	 * @return int Notification ID.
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
	 * Read the stored is_new flag, bypassing the object cache.
	 *
	 * @param int $id Notification ID.
	 *
	 * @return int
	 */
	protected function is_new( $id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT is_new FROM ' . buddypress()->notifications->table_name . ' WHERE id = %d', $id ) );
	}

	/**
	 * Put a read token in the request.
	 *
	 * @param int|string $scope   Scope.
	 * @param int        $user_id User the token is made for.
	 */
	protected function send_token( $scope, $user_id = 0 ) {
		$_GET[ bb_notification_read_token_key() ] = bb_notification_read_token( $scope, $user_id ? $user_id : $this->u1 );
	}

	public function test_token_is_stable_and_bound_to_scope_and_user() {
		$token = bb_notification_read_token( 15, $this->u1 );

		$this->assertNotEmpty( $token );
		$this->assertSame( $token, bb_notification_read_token( 15, $this->u1 ) );
		$this->assertSame( $token, bb_notification_read_token( 15 ), 'Defaults to the logged-in user.' );
		$this->assertNotSame( $token, bb_notification_read_token( 15, $this->u2 ) );
		$this->assertNotSame( $token, bb_notification_read_token( 16, $this->u1 ) );
		$this->assertNotSame( bb_notification_read_token( 'groups_n', $this->u1 ), bb_notification_read_token( 'friends_new', $this->u1 ) );
	}

	public function test_no_token_without_a_user() {
		$this->set_current_user( 0 );

		$this->assertSame( '', bb_notification_read_token( 15 ) );
		$this->assertSame( 'https://example.org/?rid=15', bb_notification_add_read_token( 'https://example.org/?rid=15', 15 ) );
	}

	public function test_add_read_token_keeps_the_existing_arguments() {
		$url = bb_notification_add_read_token( 'https://example.org/activity/p/5/?rid=15', 15, $this->u1 );

		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
		$this->assertSame( '15', $args['rid'] );
		$this->assertSame( bb_notification_read_token( 15, $this->u1 ), $args[ bb_notification_read_token_key() ] );
	}

	public function test_creating_a_token_runs_no_query() {
		global $wpdb;

		bb_notification_read_token( 1, $this->u1 );
		$before = $wpdb->num_queries;
		for ( $i = 1; $i <= 50; $i++ ) {
			bb_notification_add_read_token( 'https://example.org/?rid=' . $i, $i, $this->u1 );
		}

		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_verify_read_token() {
		$this->assertFalse( bb_notification_verify_read_token( 15 ), 'Missing token.' );

		$_GET[ bb_notification_read_token_key() ] = 'not-the-token';
		$this->assertFalse( bb_notification_verify_read_token( 15 ), 'Wrong token.' );

		$_GET[ bb_notification_read_token_key() ] = array( 'x' );
		$this->assertFalse( bb_notification_verify_read_token( 15 ), 'Array token.' );

		$this->send_token( 15, $this->u2 );
		$this->assertFalse( bb_notification_verify_read_token( 15 ), "Another member's token." );

		$this->send_token( 16 );
		$this->assertFalse( bb_notification_verify_read_token( 15 ), 'Token for another notification.' );

		$this->send_token( 15 );
		$this->assertTrue( bb_notification_verify_read_token( 15 ) );

		$this->set_current_user( 0 );
		$this->assertFalse( bb_notification_verify_read_token( 15 ), 'Logged out.' );
	}

	public function test_cid_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, 'core', 'bb_new_mention', 99 );

		$_GET['cid'] = $n;
		bb_core_read_blog_comment_notification();
		$this->assertSame( 1, $this->is_new( $n ), 'No token: unchanged.' );

		$this->send_token( $n, $this->u2 );
		bb_core_read_blog_comment_notification();
		$this->assertSame( 1, $this->is_new( $n ), "Another member's token: unchanged." );

		$this->send_token( $n );
		bb_core_read_blog_comment_notification();
		$this->assertSame( 0, $this->is_new( $n ), 'Valid token: marked read.' );
	}

	public function test_members_rid_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, 'activity', 'bb_following_new', $this->u2 );

		$_GET['rid'] = $n;
		bb_members_notifications_mark_read();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( $n );
		bb_members_notifications_mark_read();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_activity_permalink_rid_needs_token_but_viewing_still_marks_mentions_read() {
		$a        = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$activity = new BP_Activity_Activity( $a );
		$reply    = $this->notification( $this->u1, 'activity', 'update_reply', $a );
		$mention  = $this->notification( $this->u1, 'activity', 'bb_new_mention', $a );

		$_GET['rid'] = $reply;
		bp_activity_remove_screen_notifications_single_activity_permalink( $activity );

		$this->assertSame( 1, $this->is_new( $reply ), 'No token: the ?rid notification stays unread.' );
		$this->assertSame( 0, $this->is_new( $mention ), 'Viewing the activity still marks its mention read.' );

		$this->send_token( $reply );
		bp_activity_remove_screen_notifications_single_activity_permalink( $activity );
		$this->assertSame( 0, $this->is_new( $reply ) );
	}

	public function test_activity_permalink_crid_needs_token() {
		$a        = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$activity = new BP_Activity_Activity( $a );
		$reply    = $this->notification( $this->u1, 'activity', 'comment_reply', $a );

		$_GET['crid'] = $reply;
		bp_activity_remove_screen_notifications_single_activity_permalink( $activity );
		$this->assertSame( 1, $this->is_new( $reply ) );

		$this->send_token( $reply );
		bp_activity_remove_screen_notifications_single_activity_permalink( $activity );
		$this->assertSame( 0, $this->is_new( $reply ) );
	}

	public function test_nid_link_marks_read_only_with_token() {
		$post_id = self::factory()->post->create();
		$n       = $this->notification( $this->u1, 'activity', 'update_reply', 5 );

		// go_to() re-runs init, which registers the ReadyLaunch header block a second time in the test process.
		$this->setExpectedIncorrectUsage( 'WP_Block_Type_Registry::register' );
		$this->go_to( get_permalink( $post_id ) );
		$this->set_current_user( $this->u1 );

		$_GET['nid'] = $n;
		bp_activity_remove_screen_notifications_for_non_mentions();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( $n );
		bp_activity_remove_screen_notifications_for_non_mentions();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_groups_n_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, buddypress()->groups->id, 'membership_request_accepted', 7 );

		$_GET['n'] = '1';
		bp_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( 'friends_new' );
		bp_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'Token of another link type: unchanged.' );

		$this->send_token( 'groups_n' );
		bp_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_friends_new_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, buddypress()->friends->id, 'friendship_request', $this->u2 );

		$_GET['new'] = '';
		bp_friends_mark_friendship_request_notifications_by_type();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( 'friends_new' );
		bp_friends_mark_friendship_request_notifications_by_type();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_activity_reply_link_carries_a_token_that_verifies() {
		$a = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, 'activity', 'update_reply', $a );

		$link = bp_activity_format_notifications( 'update_reply', $a, $this->u2, 1, 'array', $n );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertSame( (string) $n, $_GET['rid'] );
		$this->assertTrue( bb_notification_verify_read_token( $n ) );
	}

	public function test_groups_n_link_carries_a_token_that_verifies() {
		$g = self::factory()->group->create();

		$link = groups_format_notifications( 'membership_request_accepted', $g, 0, 2, 'array' );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertArrayHasKey( 'n', $_GET );
		$this->assertTrue( bb_notification_verify_read_token( 'groups_n' ) );
	}

	public function test_friends_request_link_carries_a_token_that_verifies() {
		$link = friends_format_notifications( 'friendship_request', $this->u2, 0, 1, 'array' );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertArrayHasKey( 'new', $_GET );
		$this->assertTrue( bb_notification_verify_read_token( 'friends_new' ) );
	}
}
