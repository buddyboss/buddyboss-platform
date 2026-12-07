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

		if ( ! class_exists( 'BBP_Admin' ) ) {
			require_once bbpress()->includes_dir . 'admin/admin.php';
		}
		if ( ! function_exists( 'bbp_admin_repair_forum_visibility' ) ) {
			require_once bbpress()->includes_dir . 'admin/tools.php';
		}
		if ( ! function_exists( 'bb_admin_icons' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-functions.php';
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
			bp_media_import_status_request();
		} catch ( WPDieException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
		$output = ob_get_clean();

		return (array) json_decode( $output, true );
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
		bbp_set_user_role( $this->member, bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bbp_get_moderator_role() );
		bbp_profile_update_role( $this->member );
		$this->assertSame( bbp_get_participant_role(), bbp_get_user_role( $this->member ), 'No nonce.' );

		$this->post_forum_role( $this->member, bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->admin ) );
		bbp_profile_update_role( $this->member );
		$this->assertSame( bbp_get_participant_role(), bbp_get_user_role( $this->member ), "Nonce for another user's form." );
	}

	public function test_forum_role_changes_with_the_profile_nonce() {
		$this->set_current_user( $this->admin );
		bbp_set_user_role( $this->member, bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bbp_profile_update_role( $this->member );

		$this->assertSame( bbp_get_moderator_role(), bbp_get_user_role( $this->member ) );
	}

	public function test_forum_role_needs_promote_user() {
		$other = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->set_current_user( $other );
		bbp_set_user_role( $this->member, bbp_get_participant_role() );

		$this->post_forum_role( $this->member, bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bbp_profile_update_role( $this->member );

		$this->assertSame( bbp_get_participant_role(), bbp_get_user_role( $this->member ) );
	}

	public function test_only_a_keymaster_can_grant_keymaster() {
		// A user who may promote users but is only a forum moderator.
		$promoter = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		get_userdata( $promoter )->add_cap( 'promote_users' );
		bbp_set_user_role( $promoter, bbp_get_moderator_role() );
		bbp_set_user_role( $this->member, bbp_get_participant_role() );
		$this->set_current_user( $promoter );
		$this->assertFalse( bbp_is_user_keymaster( $promoter ) );

		$this->post_forum_role( $this->member, bbp_get_keymaster_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bbp_profile_update_role( $this->member );
		$this->assertSame( bbp_get_participant_role(), bbp_get_user_role( $this->member ), 'Non-keymaster cannot grant keymaster.' );

		// The same user can still grant a lower role.
		$this->post_forum_role( $this->member, bbp_get_moderator_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bbp_profile_update_role( $this->member );
		$this->assertSame( bbp_get_moderator_role(), bbp_get_user_role( $this->member ), 'Non-keymaster can grant moderator.' );

		bbp_set_user_role( $promoter, bbp_get_keymaster_role() );
		$this->set_current_user( $promoter );
		$this->post_forum_role( $this->member, bbp_get_keymaster_role(), wp_create_nonce( 'update-user_' . $this->member ) );
		bbp_profile_update_role( $this->member );
		$this->assertSame( bbp_get_keymaster_role(), bbp_get_user_role( $this->member ), 'Keymaster can grant keymaster.' );
	}

	public function test_lost_password_flow_does_not_change_forum_role() {
		$this->set_current_user( $this->admin );
		bbp_set_user_role( $this->member, bbp_get_participant_role() );

		// Core's lost-password flow calls wp_update_user(), which fires profile_update.
		$this->post_forum_role( $this->member, bbp_get_keymaster_role() );
		get_password_reset_key( get_userdata( $this->member ) );

		$this->assertSame( bbp_get_participant_role(), bbp_get_user_role( $this->member ) );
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
		bp_media_import_submenu_page();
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
			bp_media_import_submenu_page();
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
		bp_media_import_submenu_page();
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
			BBP_Admin::update_screen();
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
			BBP_Admin::update_screen();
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
		BBP_Admin::update_screen();
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/page=bbp-update&(amp;|#038;)action=bbp-update&(amp;|#038;)_wpnonce=[a-f0-9]+/', $html );

		$_GET['action']       = 'bbp-update';
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bbp-update' );
		ob_start();
		BBP_Admin::update_screen();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'All done!', $html );
	}

	public function test_network_forum_update_screen_needs_nonce_and_its_button_carries_it() {
		get_userdata( $this->admin )->add_cap( 'manage_network' );
		$this->set_current_user( $this->admin );

		ob_start();
		BBP_Admin::network_update_screen();
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/page=bbpress-update&(amp;|#038;)action=bbpress-update&(amp;|#038;)_wpnonce=[a-f0-9]+/', $html );

		$_GET['action'] = 'bbpress-update';
		ob_start();
		try {
			BBP_Admin::network_update_screen();
			$this->fail( 'Expected the nonce check to stop the request.' );
		} catch ( WPDieException $e ) {
			$this->assertStringContainsString( 'link you followed has expired', $e->getMessage() );
		} finally {
			ob_end_clean();
		}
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
		bp_xprofile_create_field_type( 'gender' )->admin_new_field_html( xprofile_get_field( $field_id ) );
		ob_end_clean();

		$this->assertEmpty( bp_xprofile_get_meta( $field_id, 'field', 'gender-option-order' ) );
	}
}
