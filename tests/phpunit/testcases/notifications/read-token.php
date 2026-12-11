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
		bboss()->groups->current_group = null;
		bboss()->is_single_item        = false;
		bboss()->current_component     = '';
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

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT is_new FROM ' . bboss()->notifications->table_name . ' WHERE id = %d', $id ) );
	}

	/**
	 * Put a read token in the request.
	 *
	 * @param int|string $scope   Scope.
	 * @param int        $user_id User the token is made for.
	 */
	protected function send_token( $scope, $user_id = 0 ) {
		$_GET[ bboss_notification_read_token_key() ] = bboss_notification_read_token( $scope, $user_id ? $user_id : $this->u1 );
	}

	public function test_token_is_stable_and_bound_to_scope_and_user() {
		$token = bboss_notification_read_token( 15, $this->u1 );

		$this->assertNotEmpty( $token );
		$this->assertSame( $token, bboss_notification_read_token( 15, $this->u1 ) );
		$this->assertSame( $token, bboss_notification_read_token( 15 ), 'Defaults to the logged-in user.' );
		$this->assertNotSame( $token, bboss_notification_read_token( 15, $this->u2 ) );
		$this->assertNotSame( $token, bboss_notification_read_token( 16, $this->u1 ) );
		$this->assertNotSame( bboss_notification_read_token( 'groups_n', $this->u1 ), bboss_notification_read_token( 'friends_new', $this->u1 ) );
	}

	public function test_no_token_without_a_user() {
		$this->set_current_user( 0 );

		$this->assertSame( '', bboss_notification_read_token( 15 ) );
		$this->assertSame( 'https://example.org/?rid=15', bboss_notification_add_read_token( 'https://example.org/?rid=15', 15 ) );
	}

	public function test_add_read_token_keeps_the_existing_arguments() {
		$url = bboss_notification_add_read_token( 'https://example.org/activity/p/5/?rid=15', 15, $this->u1 );

		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
		$this->assertSame( '15', $args['rid'] );
		$this->assertSame( bboss_notification_read_token( 15, $this->u1 ), $args[ bboss_notification_read_token_key() ] );
	}

	public function test_creating_a_token_runs_no_query() {
		global $wpdb;

		bboss_notification_read_token( 1, $this->u1 );
		$before = $wpdb->num_queries;
		for ( $i = 1; $i <= 50; $i++ ) {
			bboss_notification_add_read_token( 'https://example.org/?rid=' . $i, $i, $this->u1 );
		}

		$this->assertSame( $before, $wpdb->num_queries );
	}

	public function test_verify_read_token() {
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), 'Missing token.' );

		$_GET[ bboss_notification_read_token_key() ] = 'not-the-token';
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), 'Wrong token.' );

		$_GET[ bboss_notification_read_token_key() ] = array( 'x' );
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), 'Array token.' );

		$this->send_token( 15, $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), "Another member's token." );

		$this->send_token( 16 );
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), 'Token for another notification.' );

		$this->send_token( 15 );
		$this->assertTrue( bboss_notification_verify_read_token( 15 ) );

		$this->set_current_user( 0 );
		$this->assertFalse( bboss_notification_verify_read_token( 15 ), 'Logged out.' );
	}

	/**
	 * The recipient recorded while a notification is rendered is for signing links only;
	 * a request is always checked for the logged-in member.
	 */
	public function test_verify_read_token_ignores_the_recipient_being_rendered() {
		bboss_notification_render_user_id( $this->u2 );

		try {
			$this->send_token( 15, $this->u2 );
			$this->assertFalse( bboss_notification_verify_read_token( 15 ), "Another member's token while their notification is rendered." );

			$this->send_token( 15, $this->u1 );
			$this->assertTrue( bboss_notification_verify_read_token( 15 ), 'The logged-in member is still checked for themselves.' );
		} finally {
			bboss_notification_render_user_id( 0 );
		}
	}

	public function test_cid_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, 'core', 'bb_new_mention', 99 );

		$_GET['cid'] = $n;
		bboss_core_read_blog_comment_notification();
		$this->assertSame( 1, $this->is_new( $n ), 'No token: unchanged.' );

		$this->send_token( $n, $this->u2 );
		bboss_core_read_blog_comment_notification();
		$this->assertSame( 1, $this->is_new( $n ), "Another member's token: unchanged." );

		$this->send_token( $n );
		bboss_core_read_blog_comment_notification();
		$this->assertSame( 0, $this->is_new( $n ), 'Valid token: marked read.' );
	}

	public function test_members_rid_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, 'activity', 'bb_following_new', $this->u2 );

		$_GET['rid'] = $n;
		bboss_members_notifications_mark_read();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( $n );
		bboss_members_notifications_mark_read();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_activity_permalink_rid_needs_token_and_viewing_queues_the_mention_mark() {
		$a        = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$activity = new BBoss_Activity_Activity( $a );
		$reply    = $this->notification( $this->u1, 'activity', 'update_reply', $a );
		$mention  = $this->notification( $this->u1, 'activity', 'bb_new_mention', $a );

		bboss_notification_view_mark_queue( null, true );
		$_GET['rid'] = $reply;
		bboss_activity_remove_screen_notifications_single_activity_permalink( $activity );

		$this->assertSame( 1, $this->is_new( $reply ), 'No token: the ?rid notification stays unread.' );
		$this->assertSame( 1, $this->is_new( $mention ), 'Building the page writes nothing.' );
		$this->assertSame(
			array(
				array(
					'context' => 'activity_single',
					'item_id' => $a,
				),
			),
			bboss_notification_view_mark_queue(),
			'The page marks the mention read once it is shown.'
		);
		bboss_notification_view_mark_queue( null, true );

		$this->send_token( $reply );
		bboss_activity_remove_screen_notifications_single_activity_permalink( $activity );
		$this->assertSame( 0, $this->is_new( $reply ) );
	}

	public function test_activity_permalink_crid_needs_token() {
		$a        = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$activity = new BBoss_Activity_Activity( $a );
		$reply    = $this->notification( $this->u1, 'activity', 'comment_reply', $a );

		$_GET['crid'] = $reply;
		bboss_activity_remove_screen_notifications_single_activity_permalink( $activity );
		$this->assertSame( 1, $this->is_new( $reply ) );

		$this->send_token( $reply );
		bboss_activity_remove_screen_notifications_single_activity_permalink( $activity );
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
		bboss_activity_remove_screen_notifications_for_non_mentions();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( $n );
		bboss_activity_remove_screen_notifications_for_non_mentions();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_groups_n_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, bboss()->groups->id, 'membership_request_accepted', 7 );

		$_GET['n'] = '1';
		bboss_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( 'friends_new' );
		bboss_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'Token of another link type: unchanged.' );

		$this->send_token( 'groups_n' );
		bboss_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_friends_new_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, bboss()->friends->id, 'friendship_request', $this->u2 );

		$_GET['new'] = '';
		bboss_friends_mark_friendship_request_notifications_by_type();
		$this->assertSame( 1, $this->is_new( $n ) );

		$this->send_token( 'friends_new' );
		bboss_friends_mark_friendship_request_notifications_by_type();
		$this->assertSame( 0, $this->is_new( $n ) );
	}

	public function test_activity_reply_link_carries_a_token_that_verifies() {
		$a = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, 'activity', 'update_reply', $a );

		$link = bboss_activity_format_notifications( 'update_reply', $a, $this->u2, 1, 'array', $n );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertSame( (string) $n, $_GET['rid'] );
		$this->assertTrue( bboss_notification_verify_read_token( $n ) );
	}

	public function test_groups_n_link_carries_a_token_that_verifies() {
		$g = self::factory()->group->create();

		$link = bboss_groups_format_notifications( 'membership_request_accepted', $g, 0, 2, 'array' );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertArrayHasKey( 'n', $_GET );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ) );
	}

	public function test_friends_request_link_carries_a_token_that_verifies() {
		$link = bboss_friends_format_notifications( 'friendship_request', $this->u2, 0, 1, 'array' );

		wp_parse_str( (string) wp_parse_url( $link['link'], PHP_URL_QUERY ), $_GET );
		$this->assertArrayHasKey( 'new', $_GET );
		$this->assertTrue( bboss_notification_verify_read_token( 'friends_new' ) );
	}

	/**
	 * Render a notification the way the notification list does, in another member's request,
	 * and return the link it printed.
	 *
	 * @param int $notification_id Notification ID.
	 * @param int $viewer_id       Member whose request renders the link.
	 *
	 * @return string
	 */
	protected function render_link_in_request_of( $notification_id, $viewer_id ) {
		$item = bboss_notifications_get_notification( $notification_id );
		$this->set_current_user( $viewer_id );

		$rendered = bboss_notification_get_renderable_notifications( $item, 'object' );
		$this->set_current_user( $this->u1 );

		return is_object( $rendered ) ? (string) $rendered->href : '';
	}

	/**
	 * Load the query arguments of a link into the request, as opening it does.
	 *
	 * @param string $link Link.
	 */
	protected function open_link( $link ) {
		$_GET = array();
		wp_parse_str( (string) wp_parse_url( html_entity_decode( $link ), PHP_URL_QUERY ), $_GET );
	}

	/*
	 * Handlers that mark notifications read from a link.
	 */

	public function test_single_post_rid_and_crid_links_mark_read_only_with_token() {
		$post_id = self::factory()->post->create();
		$a       = self::factory()->activity->create( array( 'user_id' => $this->u2 ) );
		$reply   = $this->notification( $this->u1, 'activity', 'update_reply', $a );
		$comment = $this->notification( $this->u1, 'activity', 'comment_reply', $a );

		$this->setExpectedIncorrectUsage( 'WP_Block_Type_Registry::register' );
		$this->go_to( get_permalink( $post_id ) );
		$this->set_current_user( $this->u1 );

		$_GET['rid'] = $reply;
		bboss_activity_remove_screen_notifications_single_post();
		$this->assertSame( 1, $this->is_new( $reply ), 'rid without token: unchanged.' );

		$_GET = array( 'crid' => $comment );
		bboss_activity_remove_screen_notifications_single_post();
		$this->assertSame( 1, $this->is_new( $comment ), 'crid without token: unchanged.' );

		$_GET = array( 'rid' => $reply );
		$this->send_token( $reply, $this->u2 );
		bboss_activity_remove_screen_notifications_single_post();
		$this->assertSame( 1, $this->is_new( $reply ), "Another member's token: unchanged." );

		$_GET = array( 'rid' => $reply );
		$this->send_token( $reply );
		bboss_activity_remove_screen_notifications_single_post();
		$this->assertSame( 0, $this->is_new( $reply ), 'rid with token: read.' );

		$_GET = array( 'crid' => $comment );
		$this->send_token( $comment );
		bboss_activity_remove_screen_notifications_single_post();
		$this->assertSame( 0, $this->is_new( $comment ), 'crid with token: read.' );
	}

	public function test_forums_rid_link_marks_read_only_with_token() {
		$n = $this->notification( $this->u1, 'forums', 'bb_new_mention', 31 );

		$_GET['rid'] = $n;
		bboss_forums_remove_screen_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'No token: unchanged.' );

		$this->send_token( $n, $this->u2 );
		bboss_forums_remove_screen_notifications();
		$this->assertSame( 1, $this->is_new( $n ), "Another member's token: unchanged." );

		$this->send_token( $n );
		bboss_forums_remove_screen_notifications();
		$this->assertSame( 0, $this->is_new( $n ), 'Valid token: read.' );
	}

	public function test_friends_clear_friend_notifications_needs_token() {
		$n = $this->notification( $this->u1, bboss()->friends->id, 'friendship_accepted', $this->u2 );

		$_GET['new'] = '';
		bboss_friends_clear_friend_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'No token: unchanged.' );

		$this->send_token( 'groups_n' );
		bboss_friends_clear_friend_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'Token of another link type: unchanged.' );

		$this->send_token( 'friends_new' );
		bboss_friends_clear_friend_notifications();
		$this->assertSame( 0, $this->is_new( $n ), 'Valid token: read.' );
	}

	public function test_group_details_n_link_marks_read_only_with_token() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, bboss()->groups->id, 'bb_groups_details_updated', $g );

		// Put the request on the single group screen without routing, which is not needed for the handler.
		$bp                        = bboss();
		$bp->current_component     = $bp->groups->slug;
		$bp->groups->current_group = bboss_groups_get_group( $g );
		$bp->is_single_item        = true;
		$this->assertTrue( bboss_is_group_single() );

		$_GET['n'] = '1';
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'No token: unchanged.' );

		$this->send_token( 'groups_n', $this->u2 );
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ), "Another member's token: unchanged." );

		$this->send_token( 'groups_n' );
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( 0, $this->is_new( $n ), 'Valid token: read.' );
	}

	/*
	 * Link builders: the token is for the member the notification belongs to, also when the
	 * link is rendered during another member's request (web push, cron, a cached page).
	 */

	public function test_post_comment_link_token_is_for_the_recipient_when_built_in_the_senders_request() {
		$post_id = self::factory()->post->create( array( 'post_author' => $this->u1 ) );
		$c       = self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		$n       = $this->notification( $this->u1, 'core', 'bb_posts_new_comment_reply', $c );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->assertStringContainsString( 'cid=' . $n, $link );
		$this->open_link( $link );
		$this->assertTrue( bboss_notification_verify_read_token( $n ), 'The recipient can use the link.' );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( $n ), 'The sender cannot.' );
	}

	public function test_mention_link_token_is_for_the_recipient_when_built_in_the_senders_request() {
		$post_id = self::factory()->post->create();
		$c       = self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		$n       = $this->notification( $this->u1, 'core', 'bb_new_mention', $c );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->assertStringContainsString( 'cid=' . $n, $link );
		$this->open_link( $link );
		$this->assertTrue( bboss_notification_verify_read_token( $n ) );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( $n ) );
	}

	public function test_activity_class_link_token_is_for_the_recipient_when_built_in_the_senders_request() {
		$a = self::factory()->activity->create( array( 'user_id' => $this->u1 ) );
		$n = $this->notification( $this->u1, 'activity', 'bb_activity_comment', $a );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->assertStringContainsString( 'rid=' . $n, $link );
		$this->open_link( $link );
		$this->assertTrue( bboss_notification_verify_read_token( $n ) );
	}

	public function test_friends_class_link_token_is_for_the_recipient_when_built_in_the_senders_request() {
		$n = $this->notification( $this->u1, 'friends', 'bb_connections_new_request', $this->u2 );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->assertStringContainsString( 'new', (string) wp_parse_url( $link, PHP_URL_QUERY ) );
		$this->open_link( $link );
		$this->assertTrue( bboss_notification_verify_read_token( 'friends_new' ) );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( 'friends_new' ) );
	}

	public function test_groups_class_link_token_is_for_the_recipient_when_built_in_the_senders_request() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, 'groups', 'bb_groups_new_invite', $g );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->open_link( $link );
		$this->assertArrayHasKey( 'n', $_GET );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ) );
	}

	public function test_legacy_friends_link_token_is_for_the_recipient_when_built_in_another_members_request() {
		$n = $this->notification( $this->u1, 'friends', 'friendship_request', $this->u2 );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->open_link( $link );
		$this->assertArrayHasKey( 'new', $_GET );
		$this->assertTrue( bboss_notification_verify_read_token( 'friends_new' ), 'The recipient can use the link.' );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( 'friends_new' ), 'The viewer who rendered it cannot.' );
	}

	public function test_legacy_groups_link_token_is_for_the_recipient_when_built_in_another_members_request() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, 'groups', 'membership_request_accepted', $g );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->open_link( $link );
		$this->assertArrayHasKey( 'n', $_GET );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ) );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ) );
	}

	public function test_legacy_activity_reply_link_token_is_for_the_recipient_when_built_in_another_members_request() {
		$a = self::factory()->activity->create( array( 'user_id' => $this->u1 ) );
		$n = $this->notification( $this->u1, 'activity', 'update_reply', $a );

		$link = $this->render_link_in_request_of( $n, $this->u2 );

		$this->assertStringContainsString( 'rid=' . $n, $link );
		$this->open_link( $link );
		$this->assertTrue( bboss_notification_verify_read_token( $n ) );

		$this->set_current_user( $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( $n ) );
	}

	public function test_rendering_does_not_leak_the_recipient_into_later_tokens() {
		$n = $this->notification( $this->u1, 'friends', 'friendship_request', $this->u2 );

		$this->render_link_in_request_of( $n, $this->u2 );

		$this->assertSame( 0, bboss_notification_render_user_id(), 'The recipient is cleared after rendering.' );
		$this->set_current_user( $this->u2 );
		$this->assertSame( bboss_notification_read_token( 'groups_n', $this->u2 ), bboss_notification_read_token( 'groups_n' ), 'Without a recipient the logged-in member is used.' );
	}

	public function test_a_throwing_callback_does_not_leave_its_recipient_behind() {
		$bp                                    = bboss();
		$bp->bb_read_token_throw               = new stdClass();
		$bp->bb_read_token_throw->notification_callback = static function () {
			throw new RuntimeException( 'callback failed' );
		};

		$notification = (object) array(
			'id'                => 1,
			'user_id'           => $this->u1,
			'item_id'           => 1,
			'secondary_item_id' => 0,
			'total_count'       => 1,
			'component_name'    => 'bb_read_token_throw',
			'component_action'  => 'throws',
		);

		bboss_notification_render_user_id( $this->u2 );

		$renders = array(
			'template'   => static function () use ( $notification ) {
				return bboss_get_the_notification_description( clone $notification );
			},
			'renderable' => static function () use ( $notification ) {
				return bboss_notification_get_renderable_notifications( clone $notification, 'string', 'web' );
			},
		);

		try {
			foreach ( $renders as $label => $render ) {
				$thrown = false;
				try {
					$render();
				} catch ( RuntimeException $e ) {
					$thrown = true;
				}

				$this->assertTrue( $thrown, $label . ': the callback exception reaches the caller.' );
				$this->assertSame( $this->u2, bboss_notification_render_user_id(), $label . ': the previous recipient is back after the exception.' );
			}
		} finally {
			bboss_notification_render_user_id( 0 );
			unset( $bp->bb_read_token_throw );
		}
	}

	/*
	 * Fixed-name tokens (`?n=`, `?new`) carry their issue day and stop verifying after the lifetime.
	 */

	/**
	 * Build a fixed-name token issued a number of days ago.
	 *
	 * @param string $scope    Fixed name.
	 * @param int    $days_ago Days before today.
	 * @param int    $user_id  Recipient.
	 *
	 * @return string
	 */
	protected function fixed_token_issued( $scope, $days_ago, $user_id ) {
		$day = (int) floor( time() / DAY_IN_SECONDS ) - $days_ago;

		return $day . '-' . bboss_notification_read_token_hash( $scope, $user_id, $day );
	}

	public function test_fixed_name_token_carries_the_issue_day_and_item_token_does_not() {
		$today = (int) floor( time() / DAY_IN_SECONDS );

		$this->assertSame( $today . '-' . bboss_notification_read_token_hash( 'groups_n', $this->u1, $today ), bboss_notification_read_token( 'groups_n', $this->u1 ) );
		$this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', bboss_notification_read_token( 15, $this->u1 ), 'A notification ID token has no day.' );
		$this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', bboss_notification_read_token( '15', $this->u1 ), 'A numeric string is a notification ID.' );
	}

	public function test_fixed_name_token_expires_after_the_lifetime() {
		$key = bboss_notification_read_token_key();

		$_GET[ $key ] = $this->fixed_token_issued( 'groups_n', 29, $this->u1 );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ), '29 days old: still works.' );

		$_GET[ $key ] = $this->fixed_token_issued( 'groups_n', 30, $this->u1 );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ), '30 days old: still works.' );

		$_GET[ $key ] = $this->fixed_token_issued( 'groups_n', 31, $this->u1 );
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ), '31 days old: expired.' );

		$_GET[ $key ] = $this->fixed_token_issued( 'friends_new', 400, $this->u1 );
		$this->assertFalse( bboss_notification_verify_read_token( 'friends_new' ), 'Old connection link: expired.' );

		$_GET[ $key ] = $this->fixed_token_issued( 'groups_n', -2, $this->u1 );
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ), 'Issued in the future: refused.' );

		$_GET[ $key ] = $this->fixed_token_issued( 'groups_n', -1, $this->u1 );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ), 'One day of clock skew is allowed.' );
	}

	public function test_fixed_name_token_day_cannot_be_changed() {
		$token = $this->fixed_token_issued( 'groups_n', 40, $this->u1 );
		$hash  = substr( $token, strpos( $token, '-' ) + 1 );

		$_GET[ bboss_notification_read_token_key() ] = (int) floor( time() / DAY_IN_SECONDS ) . '-' . $hash;
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ), 'An expired hash with a new day does not verify.' );

		$_GET[ bboss_notification_read_token_key() ] = $hash;
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ), 'A fixed-name token without its day does not verify.' );

		$_GET[ bboss_notification_read_token_key() ] = $this->fixed_token_issued( 'groups_n', 1, $this->u2 );
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ), "Another member's token." );
	}

	public function test_fixed_name_token_lifetime_is_filterable() {
		$filter = static function () {
			return 2 * DAY_IN_SECONDS;
		};
		add_filter( 'bb_notification_read_token_lifetime', $filter );

		$_GET[ bboss_notification_read_token_key() ] = $this->fixed_token_issued( 'groups_n', 2, $this->u1 );
		$this->assertTrue( bboss_notification_verify_read_token( 'groups_n' ) );

		$_GET[ bboss_notification_read_token_key() ] = $this->fixed_token_issued( 'groups_n', 3, $this->u1 );
		$this->assertFalse( bboss_notification_verify_read_token( 'groups_n' ) );

		remove_filter( 'bb_notification_read_token_lifetime', $filter );
	}

	public function test_expired_groups_n_link_opens_but_marks_nothing() {
		$n = $this->notification( $this->u1, bboss()->groups->id, 'membership_request_accepted', 7 );

		$_GET['n']                                = '1';
		$_GET[ bboss_notification_read_token_key() ] = $this->fixed_token_issued( 'groups_n', 45, $this->u1 );
		bboss_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 1, $this->is_new( $n ), 'Expired token: unchanged.' );

		$_GET[ bboss_notification_read_token_key() ] = $this->fixed_token_issued( 'groups_n', 3, $this->u1 );
		bboss_groups_screen_my_groups_mark_notifications();
		$this->assertSame( 0, $this->is_new( $n ), 'Token in its lifetime: read.' );
	}

	/*
	 * Group request accepted / rejected / promoted links open the group itself (`<group>/?n=1`).
	 */

	/**
	 * Put the request on a single group screen without routing.
	 *
	 * @param int $group_id Group ID.
	 */
	protected function on_single_group( $group_id ) {
		$bp                        = bboss();
		$bp->current_component     = $bp->groups->slug;
		$bp->groups->current_group = bboss_groups_get_group( $group_id );
		$bp->is_single_item        = true;
	}

	public function test_group_n_link_marks_the_request_and_promotion_notifications_for_that_group() {
		$g     = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$other = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );

		$accepted        = $this->notification( $this->u1, 'groups', 'bb_groups_request_accepted', $g );
		$rejected        = $this->notification( $this->u1, 'groups', 'bb_groups_request_rejected', $g );
		$legacy_accepted = $this->notification( $this->u1, 'groups', 'membership_request_accepted', $g );
		$legacy_promoted = $this->notification( $this->u1, 'groups', 'member_promoted_to_mod', $g );
		$other_accepted  = $this->notification( $this->u1, 'groups', 'bb_groups_request_accepted', $other );
		$u2_accepted     = $this->notification( $this->u2, 'groups', 'bb_groups_request_accepted', $g );

		$this->on_single_group( $g );

		$_GET['n'] = '1';
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( 1, $this->is_new( $accepted ), 'No token: unchanged.' );

		$this->send_token( 'groups_n' );
		bboss_groups_group_details_update_mark_notifications();

		$this->assertSame( 0, $this->is_new( $accepted ) );
		$this->assertSame( 0, $this->is_new( $rejected ) );
		$this->assertSame( 0, $this->is_new( $legacy_accepted ) );
		$this->assertSame( 0, $this->is_new( $legacy_promoted ) );
		$this->assertSame( 1, $this->is_new( $other_accepted ), 'Another group: unchanged.' );
		$this->assertSame( 1, $this->is_new( $u2_accepted ), "Another member's notification: unchanged." );
	}

	public function test_group_request_accepted_link_opens_the_group_with_its_token() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$n = $this->notification( $this->u1, 'groups', 'bb_groups_request_accepted', $g );

		$link = bboss_notification_get_renderable_notifications( bboss_notifications_get_notification( $n ), 'object' );

		$this->assertStringStartsWith( bboss_get_group_permalink( bboss_groups_get_group( $g ) ), $link->href );
		wp_parse_str( (string) wp_parse_url( $link->href, PHP_URL_QUERY ), $_GET );
		$this->assertArrayHasKey( 'n', $_GET );

		$this->on_single_group( $g );
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( 0, $this->is_new( $n ), 'Opening the link marks it read.' );
	}

	/*
	 * The same links opened through the real request: routing, `bp_template_redirect` and
	 * `bp_screens`. A screen redirect ends the request, as `bp_core_redirect()` does outside
	 * the test suite.
	 */

	/**
	 * Open a URL through the full request and stop at the first redirect, like a real request.
	 *
	 * @param string $url URL to open.
	 *
	 * @return string The redirect location, or an empty string when the page did not redirect.
	 */
	protected function open_until_redirect( $url ) {
		$stop = function ( $location ) {
			throw new RuntimeException( (string) $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test-only exception, never output.
		};

		// Priority 1: before the test bootstrap's wp_redirect => __return_false.
		add_filter( 'wp_redirect', $stop, 1 );

		// go_to() re-runs bp_init. In the test process that would add the moderation SQL filters a
		// second time (a duplicate table alias in the group query), so keep the ones already loaded.
		$moderation = has_action( 'bp_init', 'bboss_moderation_load' );
		if ( false !== $moderation ) {
			remove_action( 'bp_init', 'bboss_moderation_load', $moderation );
		}

		$location = '';
		try {
			$this->go_to( $url );
		} catch ( RuntimeException $e ) {
			$location = $e->getMessage();
		}

		if ( false !== $moderation ) {
			add_action( 'bp_init', 'bboss_moderation_load', $moderation );
		}
		remove_filter( 'wp_redirect', $stop, 1 );

		return $location;
	}

	/**
	 * Group tabs used as the group's default tab.
	 *
	 * @return array
	 */
	public function data_group_default_tabs() {
		return array(
			'members tab (redirects to all-members)' => array( 'members', true ),
			'activity tab'                           => array( 'activity', false ),
		);
	}

	/**
	 * The request accepted link marks read on the group root, whatever the group's default tab.
	 *
	 * @dataProvider data_group_default_tabs
	 *
	 * @param string $default_tab   Group default tab.
	 * @param bool   $tab_redirects Whether the tab's screen redirects.
	 */
	public function test_group_request_accepted_link_marks_read_through_the_request_for_every_default_tab( $default_tab, $tab_redirects ) {
		// go_to() re-runs init, which registers the ReadyLaunch header block a second time in the test process.
		$this->setExpectedIncorrectUsage( 'WP_Block_Type_Registry::register' );

		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$this->add_user_to_group( $this->u1, $g );

		$accepted    = $this->notification( $this->u1, 'groups', 'bb_groups_request_accepted', $g );
		$promoted    = $this->notification( $this->u1, 'groups', 'member_promoted_to_mod', $g );
		$u2_accepted = $this->notification( $this->u2, 'groups', 'bb_groups_request_accepted', $g );

		// The test suite skips the groups component's late includes, so load the tab's screen as a real request does.
		require_once bboss()->groups->path . 'bboss-groups/screens/single/' . $default_tab . '.php';

		$default = function () use ( $default_tab ) {
			return $default_tab;
		};
		add_filter( 'bp_groups_default_extension', $default );

		$link = bboss_notification_get_renderable_notifications( bboss_notifications_get_notification( $accepted ), 'object' );
		$this->assertStringStartsWith( bboss_get_group_permalink( bboss_groups_get_group( $g ) ) . '?', $link->href, 'The link opens the group root.' );

		$group_link = bboss_get_group_permalink( bboss_groups_get_group( $g ) );

		// Without the token the group opens and nothing is written.
		$this->open_until_redirect( $group_link . '?n=1' );
		$this->assertSame( 1, $this->is_new( $accepted ), 'No token: unchanged.' );

		// Another member's token: nothing is written.
		$this->open_until_redirect( add_query_arg( bboss_notification_read_token_key(), bboss_notification_read_token( 'groups_n', $this->u2 ), $group_link . '?n=1' ) );
		$this->assertSame( 1, $this->is_new( $accepted ), "Another member's token: unchanged." );

		// The real link.
		$location = $this->open_until_redirect( $link->href );

		remove_filter( 'bp_groups_default_extension', $default );

		if ( $tab_redirects ) {
			$this->assertStringContainsString( 'members/all-members', $location, 'The default tab redirected, as on a real site.' );
			$this->assertStringNotContainsString( bboss_notification_read_token_key(), $location, 'The tab redirect drops the query string.' );
		} else {
			$this->assertSame( '', $location, 'The default tab did not redirect.' );
		}

		$this->assertSame( 0, $this->is_new( $accepted ), 'Opening the link marks it read before any tab redirect.' );
		$this->assertSame( 0, $this->is_new( $promoted ), 'Other request and promotion notifications for the group are read too.' );
		$this->assertSame( 1, $this->is_new( $u2_accepted ), "Another member's notification: unchanged." );
	}

	public function test_group_n_link_mark_runs_before_the_group_screens() {
		$priority = has_action( 'bp_template_redirect', 'bboss_groups_group_details_update_mark_notifications' );

		$this->assertNotFalse( $priority );
		$this->assertLessThan( has_action( 'bp_template_redirect', 'bboss_screens' ), $priority );
		$this->assertGreaterThan( has_action( 'bp_template_redirect', 'bboss_actions' ), $priority, 'Group access checks run first.' );
	}

	public function test_group_page_without_n_runs_no_notification_query() {
		$g = self::factory()->group->create( array( 'creator_id' => $this->u2 ) );
		$this->add_user_to_group( $this->u1, $g );
		$this->notification( $this->u1, 'groups', 'bb_groups_request_accepted', $g );

		$this->setExpectedIncorrectUsage( 'WP_Block_Type_Registry::register' );
		$this->assertSame( '', $this->open_until_redirect( bboss_get_group_permalink( bboss_groups_get_group( $g ) ) . 'activity/' ) );
		$this->assertTrue( bboss_is_group_single(), 'The request reached the single group.' );

		global $wpdb;
		$before = $wpdb->num_queries;
		bboss_groups_group_details_update_mark_notifications();
		$this->assertSame( $before, $wpdb->num_queries, 'A normal group page load runs no query in the handler.' );
	}
}
