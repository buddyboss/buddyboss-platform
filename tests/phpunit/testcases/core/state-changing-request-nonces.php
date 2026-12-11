<?php
/**
 * Tests for the nonce and capability checks on admin state-changing requests.
 *
 * @package BuddyBoss\Core
 */

/**
 * Forum role change on profile update, media import reset and status worker, forum update
 * screens and the deprecated gender field render method: a request without the right nonce
 * (or capability) writes nothing, and the normal request still works.
 *
 * @group core
 * @group bb_state_changing_nonces
 */
class BB_Tests_Core_State_Changing_Request_Nonces extends BP_UnitTestCase {

	/**
	 * Administrator.
	 *
	 * @var int
	 */
	protected $admin;

	/**
	 * Subscriber.
	 *
	 * @var int
	 */
	protected $member;

	public function setUp(): void {
		parent::setUp();

		$this->admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->member = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		if ( ! class_exists( 'BBoss_BBP_Admin' ) ) {
			require_once bboss_forums()->includes_dir . 'admin/admin.php';
		}
		if ( ! function_exists( 'bboss_bbp_admin_repair_forum_visibility' ) ) {
			require_once bboss_forums()->includes_dir . 'admin/tools.php';
		}
		if ( ! function_exists( 'bboss_admin_icons' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-core-admin-functions.php';
		}
	}

	public function tearDown(): void {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		delete_option( 'bp_media_import_status' );
		remove_filter( 'query', array( $this, 'fake_legacy_media_tables' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'ajax_die_handler' ) );
		remove_filter( 'wp_die_handler', array( $this, 'status_die_handler' ), 99 );
		remove_filter( 'pre_http_request', array( $this, 'fake_http_response' ) );
		$this->die_status = null;
		parent::tearDown();
	}

	/**
	 * Make the "legacy BuddyBoss Media tables exist" check pass without creating tables.
	 *
	 * @param string $query SQL.
	 *
	 * @return string
	 */
	public function fake_legacy_media_tables( $query ) {
		if ( 0 === strpos( $query, 'SHOW TABLES LIKE' ) && false !== strpos( $query, 'buddyboss_media' ) ) {
			return 'SELECT 1';
		}

		return $query;
	}

	/**
	 * Throw instead of exiting from wp_send_json() during AJAX.
	 *
	 * @return callable
	 */
	public function ajax_die_handler() {
		return array( $this, 'throw_ajax_die' );
	}

	/**
	 * AJAX die handler.
	 *
	 * @param string $message Message.
	 *
	 * @throws WPDieException Always.
	 */
	public function throw_ajax_die( $message ) {
		throw new WPDieException( (string) $message );
	}

	/**
	 * Run the media import status worker and return its JSON response.
	 *
	 * @return array
	 */
	protected function run_media_import_status_request() {
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'ajax_die_handler' ) );

		ob_start();
		try {
			bboss_media_import_status_request();
		} catch ( WPDieException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
		$output = ob_get_clean();

		return (array) json_decode( $output, true );
	}

	/**
	 * HTTP status passed to wp_die(), or null when it was not called.
	 *
	 * @var int|null
	 */
	protected $die_status = null;

	/**
	 * Remote requests made while a test ran.
	 *
	 * @var int
	 */
	protected $http_requests = 0;

	/**
	 * Record the HTTP status wp_die() was called with, then throw like the test handler does.
	 *
	 * @return callable
	 */
	public function status_die_handler() {
		return array( $this, 'throw_with_status' );
	}

	/**
	 * Die handler that keeps the response status.
	 *
	 * @param string       $message Message.
	 * @param string       $title   Title.
	 * @param array|string $args    Arguments.
	 *
	 * @throws WPDieException Always.
	 */
	public function throw_with_status( $message, $title = '', $args = array() ) {
		$args             = wp_parse_args( $args, array( 'response' => 0 ) );
		$this->die_status = (int) $args['response'];

		throw new WPDieException( (string) $message );
	}

	/**
	 * Answer remote requests without leaving the process and count them.
	 *
	 * @return array
	 */
	public function fake_http_response() {
		++$this->http_requests;

		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Run a page-load check and report whether it ended the request with a 403 and printed nothing.
	 *
	 * @param callable $callback Check to run.
	 *
	 * @return bool True when the request was refused with 403 before any output.
	 */
	protected function is_refused_with_403_before_output( $callback ) {
		add_filter( 'wp_die_handler', array( $this, 'status_die_handler' ), 99 );
		$this->die_status = null;

		ob_start();
		try {
			call_user_func( $callback );
			$refused = false;
		} catch ( WPDieException $e ) {
			$refused = true;
		}
		$output = ob_get_clean();

		remove_filter( 'wp_die_handler', array( $this, 'status_die_handler' ), 99 );

		return $refused && 403 === $this->die_status && '' === $output;
	}

	/**
	 * Forum admin object.
	 *
	 * @return BBoss_BBP_Admin
	 */
	protected function forum_admin() {
		if ( isset( bboss_forums()->admin ) && is_object( bboss_forums()->admin ) ) {
			return bboss_forums()->admin;
		}

		// The constructor loads the admin includes a second time and hooks the whole admin.
		return ( new ReflectionClass( 'BBoss_BBP_Admin' ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Register the forum update pages the way a network-activated install does.
	 */
	protected function register_forum_update_pages() {
		update_site_option( 'active_sitewide_plugins', array( bboss_forums()->basename => time() ) );
		$super = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $super );
		$this->set_current_user( $super );

		$admin = $this->forum_admin();
		$admin->admin_menus();
		$admin->network_admin_menus();
	}

	/**
	 * Post a forum role change for a user.
	 *
	 * @param int    $user_id User being edited.
	 * @param string $role    Forum role.
	 * @param string $nonce   Nonce value, or null for none.
	 */
	protected function post_forum_role( $user_id, $role, $nonce = null ) {
		$_POST = array( 'bbp-forums-role' => $role );
		if ( null !== $nonce ) {
			$_POST['_wpnonce'] = $nonce;
		}
	}

	/*
	 * Forum role on profile update.
	 */

	public function test_forum_role_is_not_changed_without_the_profile_nonce() {
		$this->set_current_user( $this->admin );
		bboss_bbp_set_user_role( $this->member, bboss_bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bboss_bbp_get_moderator_role() );
		bboss_bbp_profile_update_role( $this->member );
		$this->assertSame( bboss_bbp_get_participant_role(), bboss_bbp_get_user_role( $this->member ), 'No nonce.' );

		$this->post_forum_role( $this->member, bboss_bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->admin ) );
		bboss_bbp_profile_update_role( $this->member );
		$this->assertSame( bboss_bbp_get_participant_role(), bboss_bbp_get_user_role( $this->member ), "Nonce for another user's form." );
	}

	public function test_forum_role_changes_with_the_profile_nonce() {
		$this->set_current_user( $this->admin );
		bboss_bbp_set_user_role( $this->member, bboss_bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bboss_bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bboss_bbp_profile_update_role( $this->member );

		$this->assertSame( bboss_bbp_get_moderator_role(), bboss_bbp_get_user_role( $this->member ) );
	}

	public function test_forum_role_needs_promote_user() {
		$other = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->set_current_user( $other );
		bboss_bbp_set_user_role( $this->member, bboss_bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bboss_bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bboss_bbp_profile_update_role( $this->member );

		$this->assertSame( bboss_bbp_get_participant_role(), bboss_bbp_get_user_role( $this->member ) );
	}

	public function test_only_a_keymaster_can_grant_keymaster() {
		// A user who may promote users but is only a forum moderator.
		$promoter = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		get_userdata( $promoter )->add_cap( 'promote_users' );
		bboss_bbp_set_user_role( $promoter, bboss_bbp_get_moderator_role() );
		bboss_bbp_set_user_role( $this->member, bboss_bbp_get_participant_role() );
		$this->set_current_user( $promoter );
		$this->assertFalse( bboss_bbp_is_user_keymaster( $promoter ) );

		$this->post_forum_role( $this->member, bboss_bbp_get_keymaster_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bboss_bbp_profile_update_role( $this->member );
		$this->assertSame( bboss_bbp_get_participant_role(), bboss_bbp_get_user_role( $this->member ), 'Non-keymaster cannot grant keymaster.' );

		// The same user can still grant a lower role.
		$this->post_forum_role( $this->member, bboss_bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bboss_bbp_profile_update_role( $this->member );
		$this->assertSame( bboss_bbp_get_moderator_role(), bboss_bbp_get_user_role( $this->member ), 'Non-keymaster can grant moderator.' );

		bboss_bbp_set_user_role( $promoter, bboss_bbp_get_keymaster_role() );
		$this->set_current_user( $promoter );
		$this->post_forum_role( $this->member, bboss_bbp_get_keymaster_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bboss_bbp_profile_update_role( $this->member );
		$this->assertSame( bboss_bbp_get_keymaster_role(), bboss_bbp_get_user_role( $this->member ), 'Keymaster can grant keymaster.' );
	}

	public function test_lost_password_flow_does_not_change_forum_role() {
		$this->set_current_user( $this->admin );
		bboss_bbp_set_user_role( $this->member, bboss_bbp_get_participant_role() );

		// Core's lost-password flow calls wp_update_user(), which fires profile_update.
		$this->post_forum_role( $this->member, bboss_bbp_get_keymaster_role() );
		get_password_reset_key( get_userdata( $this->member ) );

		$this->assertSame( bboss_bbp_get_participant_role(), bboss_bbp_get_user_role( $this->member ) );
	}

	/*
	 * Media import status worker.
	 */

	public function test_media_import_status_request_refuses_a_member() {
		$this->set_current_user( $this->member );
		$_POST['_wpnonce']    = wp_create_nonce( 'bp_media_import_status_request' );
		$_REQUEST['_wpnonce'] = $_POST['_wpnonce'];

		$response = $this->run_media_import_status_request();

		$this->assertFalse( $response['success'] );
		$this->assertFalse( get_option( 'bp_media_import_status' ), 'The worker wrote nothing.' );
	}

	public function test_media_import_status_request_refuses_a_missing_or_wrong_nonce() {
		$this->set_current_user( $this->admin );

		$response = $this->run_media_import_status_request();
		$this->assertFalse( $response['success'] );
		$this->assertFalse( get_option( 'bp_media_import_status' ) );

		$_POST['_wpnonce']    = wp_create_nonce( 'some-other-action' );
		$_REQUEST['_wpnonce'] = $_POST['_wpnonce'];
		$response             = $this->run_media_import_status_request();
		$this->assertFalse( $response['success'] );
		$this->assertFalse( get_option( 'bp_media_import_status' ) );
	}

	public function test_media_import_status_request_runs_for_an_admin_with_nonce() {
		$this->set_current_user( $this->admin );
		$_POST['_wpnonce']    = wp_create_nonce( 'bp_media_import_status_request' );
		$_REQUEST['_wpnonce'] = $_POST['_wpnonce'];

		$response = $this->run_media_import_status_request();

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'done', $response['data']['import_status'] );
		$this->assertSame( 'done', get_option( 'bp_media_import_status' ) );
	}

	/*
	 * Media import Run / Re-Run Migration form.
	 */

	public function test_media_import_form_prints_a_nonce() {
		$this->set_current_user( $this->admin );
		add_filter( 'query', array( $this, 'fake_legacy_media_tables' ) );

		ob_start();
		bboss_media_import_submenu_page();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertStringContainsString( 'id="bp-media-import-submit"', $html );
	}

	public function test_media_import_reset_is_refused_without_nonce() {
		$this->set_current_user( $this->admin );
		add_filter( 'query', array( $this, 'fake_legacy_media_tables' ) );
		$_POST['bp-media-import-submit'] = 'Run Migration';

		ob_start();
		try {
			bboss_media_import_submenu_page();
			$this->fail( 'Expected the nonce check to stop the request.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'link you followed has expired', $e->getMessage() );
		} finally {
			ob_end_clean();
		}

		$this->assertFalse( get_option( 'bp_media_import_status' ) );
	}

	public function test_media_import_reset_runs_with_nonce() {
		$this->set_current_user( $this->admin );
		add_filter( 'query', array( $this, 'fake_legacy_media_tables' ) );
		$_POST['bp-media-import-submit'] = 'Run Migration';
		$_POST['_wpnonce']               = wp_create_nonce( 'bp-media-import' );
		$_REQUEST['_wpnonce']            = $_POST['_wpnonce'];

		ob_start();
		bboss_media_import_submenu_page();
		ob_end_clean();

		$this->assertSame( 'reset_albums', get_option( 'bp_media_import_status' ) );
	}

	/*
	 * Forum update screens.
	 */

	public function test_forum_update_screen_needs_nonce() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );
		$_GET['action'] = 'bbp-update';

		ob_start();
		try {
			BBoss_BBP_Admin::update_screen();
			$this->fail( 'Expected the nonce check to stop the request.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'link you followed has expired', $e->getMessage() );
		} finally {
			$html = ob_get_clean();
		}

		$this->assertStringNotContainsString( 'All done!', $html );
	}

	public function test_forum_update_screen_needs_manage_network() {
		$this->set_current_user( $this->member );
		$_GET['action']       = 'bbp-update';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbp-update' );

		ob_start();
		try {
			BBoss_BBP_Admin::update_screen();
			$this->fail( 'Expected the capability check to stop the request.' );
		} catch ( WPDieException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		} finally {
			$html = ob_get_clean();
		}

		$this->assertStringNotContainsString( 'All done!', $html );
	}

	public function test_forum_update_screen_runs_with_nonce_and_its_button_carries_it() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );

		ob_start();
		BBoss_BBP_Admin::update_screen();
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/page=bbp-update&(amp;|#038;)action=bbp-update&(amp;|#038;)_wpnonce=[a-f0-9]+/', $html );

		$_GET['action']       = 'bbp-update';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbp-update' );
		ob_start();
		BBoss_BBP_Admin::update_screen();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'All done!', $html );
	}

	public function test_network_forum_update_screen_needs_nonce_and_its_button_carries_it() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );

		ob_start();
		BBoss_BBP_Admin::network_update_screen();
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/page=bbpress-update&(amp;|#038;)action=bbpress-update&(amp;|#038;)_wpnonce=[a-f0-9]+/', $html );

		$_GET['action'] = 'bbpress-update';
		ob_start();
		try {
			BBoss_BBP_Admin::network_update_screen();
			$this->fail( 'Expected the nonce check to stop the request.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'link you followed has expired', $e->getMessage() );
		} finally {
			ob_end_clean();
		}
	}

	/*
	 * Refusals happen on the page's load action: standard 403, nothing printed, nothing written.
	 */

	public function test_media_import_page_checks_the_form_on_its_load_action() {
		$this->set_current_user( $this->admin );
		bboss_media_import_admin_menu();

		$hook = 'load-' . get_plugin_page_hookname( 'bp-media-import', 'buddyboss-platform' );
		$this->assertNotFalse( has_action( $hook, 'bboss_media_import_verify_request' ), 'The import page checks its form before output.' );
	}

	public function test_media_import_form_without_nonce_ends_with_403_before_output() {
		$this->set_current_user( $this->admin );
		$_POST['bp-media-import-submit'] = 'Run Migration';

		$this->assertTrue( $this->is_refused_with_403_before_output( 'bb_media_import_verify_request' ) );
		$this->assertFalse( get_option( 'bp_media_import_status' ), 'Nothing was written.' );
	}

	public function test_media_import_form_with_nonce_passes_the_load_check() {
		$this->set_current_user( $this->admin );
		$_POST['bp-media-import-submit'] = 'Run Migration';
		$_POST['_wpnonce']               = wp_create_nonce( 'bp-media-import' );
		$_REQUEST['_wpnonce']            = $_POST['_wpnonce'];

		$this->assertFalse( $this->is_refused_with_403_before_output( 'bb_media_import_verify_request' ) );
	}

	public function test_media_import_page_view_passes_the_load_check() {
		$this->set_current_user( $this->admin );

		$this->assertFalse( $this->is_refused_with_403_before_output( 'bb_media_import_verify_request' ), 'A plain view has no form post.' );
	}

	public function test_media_import_form_from_a_member_is_refused_and_writes_nothing() {
		$this->set_current_user( $this->member );
		add_filter( 'query', array( $this, 'fake_legacy_media_tables' ) );
		$_POST['bp-media-import-submit'] = 'Run Migration';
		$_POST['_wpnonce']               = wp_create_nonce( 'bp-media-import' );
		$_REQUEST['_wpnonce']            = $_POST['_wpnonce'];

		$this->assertTrue( $this->is_refused_with_403_before_output( 'bb_media_import_verify_request' ), 'A valid nonce does not replace the capability.' );

		ob_start();
		bboss_media_import_submenu_page();
		ob_end_clean();
		$this->assertFalse( get_option( 'bp_media_import_status' ), 'The page callback wrote nothing either.' );
	}

	public function test_forum_update_request_without_nonce_ends_with_403_before_output() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );
		$_GET['action'] = 'bbp-update';

		$this->assertTrue( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_update_request' ) ) );
	}

	public function test_forum_update_request_with_nonce_or_plain_view_passes_the_load_check() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );

		$this->assertFalse( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_update_request' ) ), 'Plain view.' );

		$_GET['action']       = 'bbp-update';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbp-update' );
		$this->assertFalse( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_update_request' ) ), 'Valid nonce.' );
	}

	public function test_forum_update_request_from_a_member_ends_with_403_before_output() {
		$this->set_current_user( $this->member );
		$_GET['action']       = 'bbp-update';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbp-update' );

		$this->assertTrue( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_update_request' ) ) );
	}

	public function test_forum_update_pages_check_the_request_on_their_load_action() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The Update Forums pages are registered on network-activated installs only.' );
		}

		$this->register_forum_update_pages();

		$this->assertNotFalse( has_action( 'load-' . get_plugin_page_hookname( 'bbp-update', 'index.php' ) ) );
		$this->assertNotFalse( has_action( 'load-' . get_plugin_page_hookname( 'bbpress-update', 'upgrade.php' ) ) );
	}

	public function test_network_forum_update_without_nonce_ends_with_403_and_updates_nothing() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The network update screen needs a network.' );
		}

		$sites = 0;
		add_action(
			'bbp_upgrade_site',
			function () use ( &$sites ) {
				++$sites;
			}
		);
		add_filter( 'pre_http_request', array( $this, 'fake_http_response' ) );
		$this->http_requests = 0;

		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );
		$_GET['action'] = 'bbpress-update';

		$this->assertTrue( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_network_update_request' ) ) );

		ob_start();
		try {
			BBoss_BBP_Admin::network_update_screen();
		} catch ( WPDieException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
		ob_end_clean();

		$this->assertSame( 0, $sites, 'No site was updated.' );
		$this->assertSame( 0, $this->http_requests, 'No request was sent to any site.' );
	}

	public function test_network_forum_update_runs_with_a_valid_nonce_and_keeps_it_on_the_next_link() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The network update screen needs a network.' );
		}

		$sites = 0;
		add_action(
			'bbp_upgrade_site',
			function () use ( &$sites ) {
				++$sites;
			}
		);
		add_filter( 'pre_http_request', array( $this, 'fake_http_response' ) );

		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );
		$_GET['action']       = 'bbpress-update';
		$_GET['n']            = '0';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbpress-update' );

		$this->assertFalse( $this->is_refused_with_403_before_output( array( $this->forum_admin(), 'verify_network_update_request' ) ) );

		ob_start();
		BBoss_BBP_Admin::network_update_screen();
		$html = ob_get_clean();

		$this->assertGreaterThan( 0, $sites, 'The sites were updated.' );

		// The Next link and the automatic redirect carry a nonce for the next batch.
		$this->assertMatchesRegularExpression( '/href="[^"]*page=bbpress-update[^"]*n=5[^"]*_wpnonce=[a-f0-9]+"/', $html );
		$this->assertSame( 1, preg_match( '/location\.href = ("[^"]+");/', $html, $match ) );
		$redirect = json_decode( $match[1] );
		$this->assertStringContainsString( 'action=bbpress-update', $redirect );
		$this->assertStringContainsString( 'n=5', $redirect );
		$this->assertMatchesRegularExpression( '/[?&]_wpnonce=[a-f0-9]+/', $redirect );
		$this->assertStringNotContainsString( '#038;', $redirect, 'The redirect holds plain ampersands.' );
	}

	/*
	 * Deprecated gender field render method.
	 */

	public function test_gender_admin_render_does_not_save_posted_option_order() {
		$this->set_current_user( $this->admin );
		$group    = self::factory()->xprofile_group->create();
		$field_id = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $group,
				'type'           => 'gender',
			)
		);

		$_POST['gender-option-order'] = array( 'injected' );

		ob_start();
		bboss_xprofile_create_field_type( 'gender' )->admin_new_field_html( bboss_xprofile_get_field( $field_id ) );
		ob_end_clean();

		$this->assertEmpty( bboss_xprofile_get_meta( $field_id, 'field', 'gender-option-order' ) );
	}
}
