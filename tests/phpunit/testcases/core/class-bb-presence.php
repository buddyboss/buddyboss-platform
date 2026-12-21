<?php
/**
 * Presence and last-activity tests for View As (PROD-10627).
 *
 * Covers:
 * - the bb_pre_update_user_last_activity filter in bp_update_user_last_activity();
 * - the presence endpoints' user lookup, which used to trust the username in an
 *   unsigned auth cookie and an unsigned app JWT;
 * - the app (JWT) and web (old user cookie) View As detection that stops the
 *   presence endpoints from recording activity for the viewed-as member.
 *
 * PROD-10923 adds:
 * - no last activity for missing, spam or deleted accounts, and no app refresh token as a login;
 * - the exact POST route match and the REST nonce rule of the early presence endpoints;
 * - the member ID limit, batched last activity read and offline status for hidden members;
 * - no presence answer for a spam or suspended member, the app token issuer and time checks,
 *   and a presence URL without a language directory.
 *
 * @group core
 * @group presence
 */
class BB_Tests_Core_Presence extends BP_UnitTestCase {

	/**
	 * Cookies replaced by a test.
	 *
	 * @var array
	 */
	protected $old_cookie = array();

	/**
	 * Server values replaced by a test.
	 *
	 * @var array
	 */
	protected $old_server = array();

	/**
	 * App JWT secret used by the tests.
	 *
	 * @var string
	 */
	protected $secret = 'bb-presence-test-secret';

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'BB_Presence' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/classes/class-bb-presence.php';
		}

		$this->old_cookie = $_COOKIE;
		$this->old_server = $_SERVER;

		BB_Presence::$is_switched_user = false;
		update_option( 'bbapp_jwt_secret', $this->secret );

		// App tokens are only trusted while BuddyBoss App is active.
		add_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );

		// Each test is a new presence request: nothing has loaded pluggable.php for a cookie check yet.
		if ( property_exists( 'BB_Presence', 'auth_dependencies_loaded' ) ) {
			$loaded = new ReflectionProperty( 'BB_Presence', 'auth_dependencies_loaded' );
			$loaded->setAccessible( true );
			$loaded->setValue( BB_Presence::instance(), false );
		}
	}

	/**
	 * Users made super admin by a test, revoked in tear_down().
	 *
	 * @var int[]
	 */
	private $super_admins = array();

	public function tear_down() {
		foreach ( $this->super_admins as $user_id ) {
			revoke_super_admin( $user_id );
		}
		$this->super_admins = array();

		$_COOKIE = $this->old_cookie;
		$_SERVER = $this->old_server;
		unset( $_REQUEST['_wpnonce'] );
		remove_all_filters( 'bb_presence_max_user_ids' );
		if ( method_exists( 'BB_Presence', 'bb_end_presence_lookup' ) ) {
			BB_Presence::bb_end_presence_lookup();
		}

		BB_Presence::$is_switched_user = false;
		delete_option( 'bbapp_jwt_secret' );
		delete_option( 'bb_presence_max_user_ids_mu' );
		delete_option( 'bb_presence_app_token_issuers_mu' );

		parent::tear_down();
	}

	/**
	 * Add BuddyBoss App to the active plugins.
	 *
	 * @param array $plugins Active plugins.
	 *
	 * @return array
	 */
	public function with_app_active( $plugins ) {
		$plugins   = (array) $plugins;
		$plugins[] = 'buddyboss-app/buddyboss-app.php';

		return $plugins;
	}

	/**
	 * Run a callback as if normal plugins had not loaded yet, as on the early presence endpoints.
	 *
	 * @param callable $callback Code to run.
	 *
	 * @return mixed What the callback returns.
	 */
	protected function before_plugins_loaded( $callback ) {
		global $wp_actions;

		$fired = isset( $wp_actions['plugins_loaded'] ) ? $wp_actions['plugins_loaded'] : null;
		unset( $wp_actions['plugins_loaded'] );

		try {
			return call_user_func( $callback );
		} finally {
			if ( null !== $fired ) {
				$wp_actions['plugins_loaded'] = $fired;
			}
		}
	}

	/**
	 * Base64url encode, as JWT does.
	 *
	 * @param string $data Raw data.
	 *
	 * @return string
	 */
	protected function b64url( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Build an app access token the way the app's Firebase JWT encoder does.
	 *
	 * @param int    $user_id Token user.
	 * @param string $jti     Token ID.
	 * @param string $secret  Signing secret.
	 * @param array  $claims  Claims to add or replace.
	 *
	 * @return string
	 */
	protected function make_jwt( $user_id, $jti, $secret, $claims = array() ) {
		$header  = $this->b64url( wp_json_encode( array( 'typ' => 'JWT', 'alg' => 'HS256' ) ) );
		$payload = $this->b64url(
			wp_json_encode(
				array_merge(
					array(
						'iss'  => home_url() . ':rest-api',
						'iat'  => time(),
						'nbf'  => time(),
						'exp'  => time() + HOUR_IN_SECONDS,
						'jti'  => $jti,
						'data' => array( 'user' => array( 'id' => $user_id ) ),
					),
					$claims
				)
			)
		);

		return $header . '.' . $payload . '.' . $this->b64url( hash_hmac( 'sha256', $header . '.' . $payload, $secret, true ) );
	}

	/**
	 * Mint a real logged_in cookie value backed by a session token.
	 *
	 * @param int $user_id User.
	 *
	 * @return string
	 */
	protected function make_logged_in_cookie( $user_id ) {
		$expiration = time() + HOUR_IN_SECONDS;
		$token      = WP_Session_Tokens::get_instance( $user_id )->create( $expiration );

		return wp_generate_auth_cookie( $user_id, $expiration, 'logged_in', $token );
	}

	public function test_pre_update_filter_skips_last_activity() {
		$u = self::factory()->user->create();
		bp_update_user_last_activity( $u, '2020-01-01 00:00:00' );

		add_filter( 'bb_pre_update_user_last_activity', '__return_true' );
		$result = bp_update_user_last_activity( $u, '2026-01-01 00:00:00' );
		remove_filter( 'bb_pre_update_user_last_activity', '__return_true' );

		$this->assertFalse( $result );
		$this->assertSame( '2020-01-01 00:00:00', bp_get_user_last_activity( $u ) );
	}

	public function test_pre_update_filter_default_records_last_activity() {
		$u = self::factory()->user->create();
		bp_update_user_last_activity( $u, '2020-01-01 00:00:00' );
		bp_update_user_last_activity( $u, '2026-01-01 00:00:00' );

		$this->assertSame( '2026-01-01 00:00:00', bp_get_user_last_activity( $u ) );
	}

	public function test_cookie_support_rejects_forged_cookie() {
		$u = self::factory()->user->create( array( 'user_login' => 'presence_forged' ) );

		$_COOKIE[ LOGGED_IN_COOKIE ] = 'presence_forged|9999999999|x|x';

		$this->assertSame( 0, BB_Presence::instance()->bb_cookie_support( 0 ) );
		$this->assertNotSame( $u, BB_Presence::instance()->bb_cookie_support( 0 ) );
	}

	public function test_cookie_support_accepts_valid_cookie() {
		$u = self::factory()->user->create();

		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->make_logged_in_cookie( $u );

		$this->assertSame( $u, BB_Presence::instance()->bb_cookie_support( 0 ) );
	}

	public function test_jwt_support_rejects_forged_signature() {
		$u   = self::factory()->user->create();
		$jti = 'jti-forged';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, 'not-the-secret' );

		$this->assertSame( 0, BB_Presence::instance()->bb_jwt_auth_support( 0 ) );
	}

	public function test_jwt_support_rejects_revoked_token() {
		$u = self::factory()->user->create();
		update_user_meta( $u, '_bbapp_jwt_jti', array( 'other-jti' => array() ) );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, 'revoked-jti', $this->secret );

		$this->assertSame( 0, BB_Presence::instance()->bb_jwt_auth_support( 0 ) );
	}

	public function test_jwt_support_accepts_valid_token_without_switch() {
		$u   = self::factory()->user->create();
		$jti = 'jti-valid';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );

		$this->assertSame( $u, (int) BB_Presence::instance()->bb_jwt_auth_support( 0 ) );
		$this->assertFalse( BB_Presence::$is_switched_user );
	}

	public function test_jwt_support_flags_app_view_as() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			// On a network only a super admin may switch users in the app (SwitchUser::user_can_do_switch()).
			grant_super_admin( $admin );
			$this->super_admins[] = $admin;
		}
		$member = self::factory()->user->create();
		$jti    = 'jti-switched';
		update_user_meta( $admin, '_bbapp_jwt_jti', array( $jti => array() ) );
		update_user_meta( $admin, '_bbapp_jwt_switch_user', array( $jti => $member ) );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $admin, $jti, $this->secret );

		$this->assertSame( $member, BB_Presence::instance()->bb_jwt_auth_support( 0 ) );
		$this->assertTrue( BB_Presence::$is_switched_user );
	}

	public function test_web_member_switched_detection() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$name  = defined( 'BP_MEMBER_SWITCHING_OLDUSER_COOKIE' ) ? BP_MEMBER_SWITCHING_OLDUSER_COOKIE : 'buddyboss_user_sw_olduser_' . COOKIEHASH;

		$member = self::factory()->user->create();

		unset( $_COOKIE[ $name ] );
		$this->assertFalse( BB_Presence::instance()->bb_is_web_member_switched( $member ) );

		$_COOKIE[ $name ] = 'admin|9999999999|x|x';
		$this->assertFalse( BB_Presence::instance()->bb_is_web_member_switched( $member ) );

		$_COOKIE[ $name ] = $this->make_logged_in_cookie( $admin );
		$this->assertTrue( BB_Presence::instance()->bb_is_web_member_switched( $member ) );

		// A leftover old user cookie for the admin's own account is not a switch.
		$this->assertFalse( BB_Presence::instance()->bb_is_web_member_switched( $admin ) );
	}
	/**
	 * Mark a user as online now.
	 *
	 * @param int $user_id User.
	 */
	protected function set_online( $user_id ) {
		bp_update_user_last_activity( $user_id, gmdate( 'Y-m-d H:i:s' ) );
	}

	/**
	 * Read the last activity row straight from the table.
	 *
	 * @param int $user_id User.
	 *
	 * @return string|null
	 */
	protected function last_activity_row( $user_id ) {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT date_recorded FROM {$wpdb->base_prefix}bp_activity WHERE component = 'members' AND type = 'last_activity' AND user_id = %d", $user_id ) );
	}

	/**
	 * Presence status by member ID.
	 *
	 * @param array $presence Presence list.
	 *
	 * @return array
	 */
	protected function statuses( $presence ) {
		return wp_list_pluck( $presence, 'status', 'id' );
	}

	public function test_update_last_activity_skips_spam_and_deleted_users() {
		global $wpdb;

		$spam    = self::factory()->user->create();
		$deleted = self::factory()->user->create();
		$active  = self::factory()->user->create();

		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $spam ) );
		$wpdb->update( $wpdb->users, array( 'user_status' => 2 ), array( 'ID' => $deleted ) );
		clean_user_cache( $spam );
		clean_user_cache( $deleted );

		$spam_before    = $this->last_activity_row( $spam );
		$deleted_before = $this->last_activity_row( $deleted );

		BB_Presence::bb_update_last_activity( $spam, '2030-01-01 00:00:00' );
		BB_Presence::bb_update_last_activity( $deleted, '2030-01-01 00:00:00' );
		BB_Presence::bb_update_last_activity( $active, '2030-01-01 00:00:00' );

		$this->assertSame( $spam_before, $this->last_activity_row( $spam ) );
		$this->assertSame( $deleted_before, $this->last_activity_row( $deleted ) );
		$this->assertSame( '2030-01-01 00:00:00', $this->last_activity_row( $active ) );
	}

	public function test_update_last_activity_skips_missing_user() {
		global $wpdb;

		$missing = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->users}" ) + 1000;

		BB_Presence::bb_update_last_activity( $missing, '2026-01-01 00:00:00' );

		$this->assertNull( $this->last_activity_row( $missing ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( "SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id = %d", $missing ) ) );
	}

	public function test_jwt_support_rejects_refresh_token() {
		$u   = self::factory()->user->create();
		$jti = 'jti-refresh';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );

		$header  = $this->b64url( wp_json_encode( array( 'typ' => 'JWT', 'alg' => 'HS256' ) ) );
		$payload = $this->b64url(
			wp_json_encode(
				array(
					'iss'  => home_url() . ':rest-api',
					'exp'  => time() + HOUR_IN_SECONDS,
					'jti'  => $jti,
					'data' => array(
						'user'         => array( 'id' => $u ),
						'refreshtoken' => true,
					),
				)
			)
		);

		$_SERVER['HTTP_ACCESSTOKEN'] = $header . '.' . $payload . '.' . $this->b64url( hash_hmac( 'sha256', $header . '.' . $payload, $this->secret, true ) );

		$this->assertSame( 0, BB_Presence::instance()->bb_jwt_auth_support( 0 ) );
	}

	public function test_presence_route_match_is_exact_and_post_only() {
		$presence = BB_Presence::instance();
		$route    = wp_parse_url( home_url( '/' ), PHP_URL_PATH ) . 'wp-json/buddyboss/v1/members/presence';

		$_SERVER['REQUEST_METHOD'] = 'POST';

		$_SERVER['REQUEST_URI'] = $route;
		$this->assertTrue( $presence->bb_is_presence_route_request() );

		$_SERVER['REQUEST_URI'] = $route . '/?foo=1';
		$this->assertTrue( $presence->bb_is_presence_route_request() );

		$_SERVER['REQUEST_URI'] = '/?x=wp-json/buddyboss/v1/members/presence';
		$this->assertFalse( $presence->bb_is_presence_route_request() );

		$_SERVER['REQUEST_URI'] = '/members/wp-json/buddyboss/v1/members/presence';
		$this->assertFalse( $presence->bb_is_presence_route_request() );

		$_SERVER['REQUEST_URI'] = $route . '-foo';
		$this->assertFalse( $presence->bb_is_presence_route_request() );

		$_SERVER['REQUEST_URI']    = $route;
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->assertFalse( $presence->bb_is_presence_route_request() );
	}

	public function test_presence_user_id_requires_rest_nonce_for_cookie() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		$cookie   = $this->make_logged_in_cookie( $u );
		unset( $_SERVER['HTTP_ACCESSTOKEN'], $_SERVER['HTTP_X_WP_NONCE'] );

		$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;

		// No nonce: signed out, as on the REST API.
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );

		// Wrong nonce.
		$_SERVER['HTTP_X_WP_NONCE'] = 'not-a-nonce';
		$error                      = $presence->bb_get_presence_user_id();
		$this->assertWPError( $error );
		$this->assertSame( 'rest_cookie_invalid_nonce', $error->get_error_code() );

		// Valid nonce for that session.
		wp_set_current_user( $u );
		$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		wp_set_current_user( 0 );
		$this->assertSame( $u, $presence->bb_get_presence_user_id() );
	}

	public function test_presence_user_id_with_invalid_cookie() {
		$presence = BB_Presence::instance();
		unset( $_SERVER['HTTP_ACCESSTOKEN'], $_SERVER['HTTP_X_WP_NONCE'] );

		// No credentials at all: answered as signed out.
		$_COOKIE = array();
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );

		// A forged or stale cookie is answered as signed out too, so the early path returns 401 at once.
		$_COOKIE[ LOGGED_IN_COOKIE ] = 'admin|9999999999|x|x';
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
	}

	public function test_presence_user_id_uses_valid_app_token_without_nonce() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		$jti      = 'jti-presence';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( $u, $presence->bb_get_presence_user_id() );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, 'not-the-secret' );
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
	}

	public function test_presence_ids_are_parsed_and_limited() {
		$this->assertSame( array( 3, 7 ), BB_Presence::bb_prepare_presence_user_ids( '3,7,3,0' ) );
		$this->assertCount( 100, BB_Presence::bb_prepare_presence_user_ids( range( 1, 250 ) ) );
		$this->assertSame( range( 1, 100 ), BB_Presence::bb_prepare_presence_user_ids( range( 1, 250 ) ) );

		add_filter(
			'bb_presence_max_user_ids',
			function () {
				return 5;
			}
		);
		$this->assertSame( range( 1, 5 ), BB_Presence::bb_prepare_presence_user_ids( range( 1, 250 ) ) );
	}

	public function test_users_presence_returns_at_most_the_limit() {
		$users = self::factory()->user->create_many( 3 );

		add_filter(
			'bb_presence_max_user_ids',
			function () {
				return 2;
			}
		);

		$presence = bb_get_users_presence( $users );

		$this->assertSame( array_slice( $users, 0, 2 ), wp_list_pluck( $presence, 'id' ) );
	}

	public function test_users_presence_accepts_a_comma_separated_list() {
		$u = self::factory()->user->create();
		$this->set_online( $u );

		$this->assertSame( array( $u => 'online' ), $this->statuses( bb_get_users_presence( (string) $u ) ) );
	}

	public function test_users_presence_shows_inactive_accounts_offline() {
		global $wpdb;

		$viewer = self::factory()->user->create();
		$spam   = self::factory()->user->create();
		$active = self::factory()->user->create();
		$this->set_online( $spam );
		$this->set_online( $active );

		// Marked spam after the last activity was recorded.
		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $spam ) );
		clean_user_cache( $spam );

		$this->set_current_user( $viewer );
		$statuses = $this->statuses( bb_get_users_presence( array( $spam, $active ) ) );

		$this->assertSame( 'offline', $statuses[ $spam ] );
		$this->assertSame( 'online', $statuses[ $active ] );
	}

	public function test_users_presence_hides_blocked_and_suspended_members() {
		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation is not active.' );
		}

		$viewer     = self::factory()->user->create();
		$blocked    = self::factory()->user->create();
		$blocker    = self::factory()->user->create();
		$suspended  = self::factory()->user->create();
		$unrelated  = self::factory()->user->create();
		$all        = array( $blocked, $blocker, $suspended, $unrelated );

		foreach ( $all as $u ) {
			$this->set_online( $u );
		}

		add_filter( 'bp_is_moderation_member_blocking_enable', '__return_true' );

		// The viewer blocks one member; another member blocks the viewer.
		$this->set_current_user( $viewer );
		bp_moderation_add( array( 'content_id' => $blocked, 'content_type' => BP_Moderation_Members::$moderation_type ) );
		$this->set_current_user( $blocker );
		bp_moderation_add( array( 'content_id' => $viewer, 'content_type' => BP_Moderation_Members::$moderation_type ) );

		BP_Suspend_Member::suspend_user( $suspended );

		$this->set_current_user( $viewer );
		$statuses = $this->statuses( bb_get_users_presence( $all ) );

		remove_filter( 'bp_is_moderation_member_blocking_enable', '__return_true' );

		$this->assertSame( 'offline', $statuses[ $blocked ] );
		$this->assertSame( 'offline', $statuses[ $blocker ] );
		$this->assertSame( 'offline', $statuses[ $suspended ] );
		$this->assertSame( 'online', $statuses[ $unrelated ] );

		// The member the viewer blocked still sees nothing changed for unrelated members.
		$this->set_current_user( $unrelated );
		$statuses = $this->statuses( bb_get_users_presence( array( $blocked, $blocker ) ) );
		$this->assertSame( 'online', $statuses[ $blocked ] );
		$this->assertSame( 'online', $statuses[ $blocker ] );
	}

	public function test_users_presence_reads_members_without_activity_once() {
		global $wpdb;

		$users = self::factory()->user->create_many( 20 );
		foreach ( $users as $u ) {
			BP_Core_User::delete_last_activity( $u );
			wp_cache_delete( $u, 'bp_last_activity' );
		}

		$before   = $wpdb->num_queries;
		$presence = bb_get_users_presence( $users );
		$queries  = $wpdb->num_queries - $before;

		$this->assertCount( 20, $presence );
		$this->assertSame( array( 'offline' ), array_values( array_unique( wp_list_pluck( $presence, 'status' ) ) ) );
		$this->assertLessThan( 10, $queries, 'Each member without a last activity row was queried on its own.' );
	}

	/**
	 * Send a valid login cookie and REST nonce for a member.
	 *
	 * @param int $user_id Member.
	 */
	protected function send_cookie_and_nonce( $user_id ) {
		unset( $_SERVER['HTTP_ACCESSTOKEN'] );
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->make_logged_in_cookie( $user_id );

		wp_set_current_user( $user_id );
		$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		wp_set_current_user( 0 );
	}

	/**
	 * A spam or suspended member with a valid session or app token gets no presence answer.
	 */
	public function test_presence_user_id_refuses_spam_and_suspended_members() {
		global $wpdb;

		$presence = BB_Presence::instance();
		$member   = self::factory()->user->create();
		$spam     = self::factory()->user->create();

		$this->send_cookie_and_nonce( $member );
		$this->assertSame( $member, $presence->bb_get_presence_user_id(), 'A member with a valid session is answered.' );

		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $spam ) );
		clean_user_cache( $spam );
		$this->send_cookie_and_nonce( $spam );
		$this->assertSame( 0, $presence->bb_get_presence_user_id(), 'A spam member is answered as signed out.' );

		if ( bp_is_active( 'moderation' ) ) {
			BP_Suspend_Member::suspend_user( $member );

			$this->send_cookie_and_nonce( $member );
			$this->assertSame( 0, $presence->bb_get_presence_user_id(), 'A suspended member with a valid session is answered as signed out.' );

			$jti = 'jti-suspended';
			update_user_meta( $member, '_bbapp_jwt_jti', array( $jti => array() ) );
			$_COOKIE                     = array();
			$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $member, $jti, $this->secret );
			$this->assertSame( 0, $presence->bb_get_presence_user_id(), 'A suspended member with a valid app token is answered as signed out.' );

			BP_Suspend_Member::unsuspend_user( $member );
			$this->assertSame( $member, $presence->bb_get_presence_user_id(), 'The member is answered again once unsuspended.' );
		}
	}

	/**
	 * An app token must come from this site and be valid now, as the app checks it.
	 */
	public function test_jwt_support_checks_the_issuer_and_the_token_times() {
		$u   = self::factory()->user->create();
		$jti = 'jti-claims';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		$presence = BB_Presence::instance();

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( $u, $presence->bb_jwt_auth_support( 0 ), 'A token issued by this site is accepted.' );

		$rejected = array(
			'issued by another site'          => array( 'iss' => 'https://another-site.test:rest-api' ),
			'home URL without the app suffix' => array( 'iss' => home_url() ),
			'no issuer'                       => array( 'iss' => null ),
			'not valid yet'                   => array( 'nbf' => time() + HOUR_IN_SECONDS ),
			'issued in the future'            => array( 'iat' => time() + HOUR_IN_SECONDS ),
			'expired'                         => array( 'exp' => time() - 1 ),
		);

		foreach ( $rejected as $label => $claims ) {
			$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, $claims );
			$this->assertSame( 0, $presence->bb_jwt_auth_support( 0 ), 'Rejected: ' . $label );
		}

		// The app's issuer filter, which a must-use plugin can add, applies here too.
		$issuer = function () {
			return 'custom-issuer:rest-api';
		};
		add_filter( 'bbapp_jwt_rest_issuer', $issuer );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( 0, $presence->bb_jwt_auth_support( 0 ), 'The default issuer no longer matches the filtered one.' );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => 'custom-issuer:rest-api' ) );
		$this->assertSame( $u, $presence->bb_jwt_auth_support( 0 ), 'The filtered issuer is accepted.' );

		remove_filter( 'bbapp_jwt_rest_issuer', $issuer );
	}

	/**
	 * With WPML putting the default language in a directory, the app issuer carries it.
	 */
	public function test_jwt_support_accepts_the_wpml_default_language_issuer() {
		$u   = self::factory()->user->create();
		$jti = 'jti-wpml';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		$presence = BB_Presence::instance();
		$iss      = trailingslashit( home_url() ) . 'en:rest-api';

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => $iss ) );
		$this->assertSame( 0, $presence->bb_jwt_auth_support( 0 ), 'Without WPML a language directory is not this site.' );

		$plugins = get_option( 'active_plugins', array() );
		update_option( 'active_plugins', array_merge( (array) $plugins, array( 'sitepress-multilingual-cms/sitepress.php' ) ) );
		update_option(
			'icl_sitepress_settings',
			array(
				'default_language'          => 'en',
				'language_negotiation_type' => 1,
				'urls'                      => array( 'directory_for_default_language' => 1 ),
			)
		);

		$this->assertSame( $u, $presence->bb_jwt_auth_support( 0 ), 'WPML with the default language in a directory.' );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( $u, $presence->bb_jwt_auth_support( 0 ), 'The home URL issuer is still accepted.' );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => trailingslashit( home_url() ) . 'fr:rest-api' ) );
		$this->assertSame( 0, $presence->bb_jwt_auth_support( 0 ), 'Another language directory is not the default one.' );

		update_option( 'active_plugins', $plugins );
		delete_option( 'icl_sitepress_settings' );
	}

	/**
	 * The presence URL keeps the early route when a language plugin adds a directory to home_url().
	 */
	public function test_presence_rest_url_has_no_language_directory() {
		$presence = BB_Presence::instance();
		$language = function ( $url ) {
			return preg_replace( '#^(https?://[^/]+)(/|$)#', '$1/de/', $url, 1 );
		};

		add_filter( 'home_url', $language );
		$url = BB_Presence::bb_get_presence_rest_url();
		remove_filter( 'home_url', $language );

		$this->assertSame( home_url( 'wp-json/buddyboss/v1/members/presence' ), $url );

		// The early route, which runs before any language plugin, answers that path.
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['REQUEST_URI']    = wp_parse_url( $url, PHP_URL_PATH );
		$this->assertTrue( $presence->bb_is_presence_route_request() );

		// A language on its own domain keeps that domain, so the login cookie is sent.
		$domain = function ( $url ) {
			return str_replace( '://' . wp_parse_url( $url, PHP_URL_HOST ), '://de.example.test', $url );
		};
		add_filter( 'home_url', $domain );
		$url = BB_Presence::bb_get_presence_rest_url();
		remove_filter( 'home_url', $domain );

		$this->assertSame( 'de.example.test', wp_parse_url( $url, PHP_URL_HOST ) );
		$this->assertSame( wp_parse_url( home_url( 'wp-json/buddyboss/v1/members/presence' ), PHP_URL_PATH ), wp_parse_url( $url, PHP_URL_PATH ) );
	}

	/**
	 * The presence script gets the batch size, the nonce renewal URL and the presence URL.
	 */
	public function test_presence_script_settings_include_the_batch_size_and_nonce_url() {
		if ( ! function_exists( 'bp_nouveau' ) || ! bp_nouveau() ) {
			$this->markTestSkipped( 'The Nouveau template pack is not loaded.' );
		}

		$params  = array();
		$capture = function ( $value ) use ( &$params ) {
			$params = $value;

			return $value;
		};
		add_filter( 'presence_localize_scripts', $capture );
		bp_nouveau()->presence_localize_scripts();
		remove_filter( 'presence_localize_scripts', $capture );

		$this->assertSame( BB_Presence::bb_get_presence_max_user_ids(), $params['presence_max_ids'] );
		$this->assertSame( admin_url( 'admin-ajax.php?action=rest-nonce' ), $params['rest_nonce_url'] );
		$this->assertSame( BB_Presence::bb_get_presence_rest_url(), $params['presence_rest_url'] );
		$this->assertArrayHasKey( 'online_status_hidden', $params );
		$this->assertFalse( $params['logged_in'], 'A guest page.' );

		// A limit raised by the theme is sent to the browser only up to what the early endpoints answer.
		$raise = function () {
			return 150;
		};
		add_filter( 'bb_presence_max_user_ids', $raise );
		add_filter( 'presence_localize_scripts', $capture );
		wp_set_current_user( self::factory()->user->create() );
		bp_nouveau()->presence_localize_scripts();
		remove_filter( 'presence_localize_scripts', $capture );
		remove_filter( 'bb_presence_max_user_ids', $raise );

		$this->assertSame( 100, $params['presence_max_ids'] );
		$this->assertTrue( $params['logged_in'], 'A member page.' );
	}

	/**
	 * A genuine login cookie whose nonce fails on the early route, as on a site where a normal plugin
	 * changes `nonce_life`, gets 403 at once with the `bb_presence_full_route` marker, so the browser
	 * can ask the full REST API with `?bypass=1`. The request is never continued after the cookie check
	 * loaded pluggable.php, the current user is reset and no last activity is written.
	 */
	public function test_presence_mu_route_answers_a_failing_nonce_with_403_and_the_full_route_marker() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		unset( $_SERVER['HTTP_ACCESSTOKEN'] );
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->make_logged_in_cookie( $u );

		// The page was rendered with a normal plugin's nonce life, which is not loaded on the early route.
		$nonce_life = function () {
			return 3 * DAY_IN_SECONDS;
		};
		wp_set_current_user( $u );
		add_filter( 'nonce_life', $nonce_life );
		$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		$this->assertNotFalse( wp_verify_nonce( $_SERVER['HTTP_X_WP_NONCE'], 'wp_rest' ), 'The full site accepts the nonce.' );
		remove_filter( 'nonce_life', $nonce_life );
		wp_set_current_user( 0 );
		bp_update_user_last_activity( $u, '2020-01-01 00:00:00' );

		// Early mu route: 403 with the marker; never continued, user reset to 0.
		$result = $presence->bb_get_presence_user_id( true );
		$this->assertWPError( $result );
		$this->assertSame( 'rest_cookie_invalid_nonce', $result->get_error_code() );
		$data = $result->get_error_data();
		$this->assertSame( 403, $data['status'] );
		$this->assertTrue( $data['bb_presence_full_route'] );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api(), 'A cookie request is never continued after pluggable.php is loaded.' );
		$this->assertSame( 0, get_current_user_id(), 'The cookie user is not left as the current user.' );

		$response = rest_convert_error_to_response( $result );
		$this->assertSame( 403, $response->get_status() );
		$body = $response->get_data();
		$this->assertTrue( $body['data']['bb_presence_full_route'], 'The browser sees the marker.' );
		$this->assertSame( '2020-01-01 00:00:00', $this->last_activity_row( $u ) );

		// The native presence file has no full route behind it: 403 without the marker.
		$result = $presence->bb_get_presence_user_id();
		$this->assertWPError( $result );
		$this->assertArrayNotHasKey( 'bb_presence_full_route', $result->get_error_data() );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// The nonce of the current settings is answered early, as before.
		$this->send_cookie_and_nonce( $u );
		$this->assertSame( $u, $presence->bb_get_presence_user_id( true ) );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// A forged cookie gets 401 at once, without the marker.
		$_COOKIE[ LOGGED_IN_COOKIE ] = 'admin|9999999999|x|x';
		$_SERVER['HTTP_X_WP_NONCE']  = 'not-a-nonce';
		$this->assertSame( 0, $presence->bb_get_presence_user_id( true ) );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );
	}

	/**
	 * Only a request that never loaded pluggable.php or the cookie constants may continue to the full
	 * REST API: once the cookie check has loaded them, a normal plugin that defines a pluggable function
	 * without a function_exists() guard would fatal, and a guarded override would be skipped.
	 */
	public function test_presence_mu_route_never_continues_after_loading_pluggable() {
		$presence = BB_Presence::instance();
		$loaded   = new ReflectionProperty( 'BB_Presence', 'auth_dependencies_loaded' );
		$loaded->setAccessible( true );
		$previous = $loaded->getValue( $presence );

		$u   = self::factory()->user->create();
		$jti = 'jti-issuer-guard';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => 'https://other-domain.test:rest-api' ) );

		// The app token path loads neither pluggable.php nor the cookie constants: it may continue.
		$loaded->setValue( $presence, false );
		$this->assertSame( 0, $presence->bb_get_presence_user_id( true ) );
		$this->assertFalse( $loaded->getValue( $presence ), 'The app token path does not load the auth dependencies.' );
		$this->assertTrue( $presence->bb_should_defer_to_rest_api() );

		// Once they were loaded in this request, the same token is answered 401 early instead.
		$loaded->setValue( $presence, true );
		$this->assertSame( 0, $presence->bb_get_presence_user_id( true ) );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// The cookie check marks them as loaded.
		$loaded->setValue( $presence, false );
		unset( $_SERVER['HTTP_ACCESSTOKEN'] );
		$this->send_cookie_and_nonce( $u );
		$this->assertSame( $u, $presence->bb_get_presence_user_id( true ) );
		$this->assertTrue( $loaded->getValue( $presence ) );

		$loaded->setValue( $presence, $previous );
	}

	/**
	 * An app token that is valid except for its issuer is left to the app on the full REST API,
	 * because a normal plugin may change home_url(). Any other bad token still gets 401 early.
	 */
	public function test_presence_user_id_leaves_an_issuer_only_mismatch_to_the_rest_api() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		$jti      = 'jti-issuer';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$other = array( 'iss' => 'https://other-domain.test:rest-api' );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, $other );
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
		$this->assertTrue( $presence->bb_should_defer_to_rest_api(), 'Issuer only: left to the app.' );

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( $u, $presence->bb_get_presence_user_id() );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api(), 'Matching issuer: answered early.' );

		$refresh = array_merge( $other, array( 'data' => array( 'user' => array( 'id' => $u ), 'refreshtoken' => true ) ) );
		$refused = array(
			'bad signature' => $this->make_jwt( $u, $jti, 'not-the-secret', $other ),
			'revoked jti'   => $this->make_jwt( $u, 'jti-revoked', $this->secret, $other ),
			'expired'       => $this->make_jwt( $u, $jti, $this->secret, array_merge( $other, array( 'exp' => time() - 1 ) ) ),
			'not valid yet' => $this->make_jwt( $u, $jti, $this->secret, array_merge( $other, array( 'nbf' => time() + HOUR_IN_SECONDS ) ) ),
			'no issuer'     => $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => null ) ),
			'refresh token' => $this->make_jwt( $u, $jti, $this->secret, $refresh ),
			'unsigned'      => $this->b64url( wp_json_encode( array( 'typ' => 'JWT', 'alg' => 'none' ) ) ) . '.' . $this->b64url( wp_json_encode( array_merge( $other, array( 'exp' => time() + 60, 'jti' => $jti, 'data' => array( 'user' => array( 'id' => $u ) ) ) ) ) ) . '.',
		);

		foreach ( $refused as $label => $token ) {
			$_SERVER['HTTP_ACCESSTOKEN'] = $token;
			$this->assertSame( 0, $presence->bb_get_presence_user_id(), 'Refused: ' . $label );
			$this->assertFalse( $presence->bb_should_defer_to_rest_api(), 'Answered 401 early: ' . $label );
		}
	}
	/**
	 * The early loader runs on every request of the site. It must not load the `buddyboss` translations
	 * there: they are only needed when a presence request is answered with an error message.
	 */
	public function test_presence_mu_loader_loads_translations_only_for_an_error() {
		$presence = BB_Presence::instance();
		$loads    = array();
		$record   = function ( $domain ) use ( &$loads ) {
			if ( 'buddyboss' === $domain ) {
				$loads[] = $domain;
			}
		};
		add_action( 'load_textdomain', $record );
		unload_textdomain( 'buddyboss' );

		// A normal page request.
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['REQUEST_URI']    = '/';
		$presence->bb_presence_mu_loader();
		remove_filter( 'bb_rest_cache_pre_current_user_id', array( $presence, 'bb_cookie_support' ), 1 );
		remove_filter( 'bb_rest_cache_pre_current_user_id', array( $presence, 'bb_jwt_auth_support' ), 2 );
		remove_action( 'set_current_user', array( $presence, 'bb_is_set_current_user' ), 1 );
		$this->assertSame( array(), $loads, 'No translation is loaded on a request that is not answered early.' );

		// A presence request with a failing nonce builds an error message, so the translations are loaded.
		$u = self::factory()->user->create();
		unset( $_SERVER['HTTP_ACCESSTOKEN'] );
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->make_logged_in_cookie( $u );
		$_SERVER['HTTP_X_WP_NONCE']  = 'not-a-nonce';
		$result                      = $presence->bb_get_presence_user_id( true );
		remove_action( 'load_textdomain', $record );

		$this->assertWPError( $result );
		$this->assertNotEmpty( $loads, 'The error message is built with the translations loaded.' );
	}

	/**
	 * A valid app token is not trusted on the early endpoints once BuddyBoss App is deactivated,
	 * as the full REST API refuses it then too. It gets the shared 401, not the full route.
	 */
	public function test_app_token_is_refused_while_the_app_is_inactive() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		$jti      = 'jti-app-inactive';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$_COOKIE = array();

		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret );
		$this->assertSame( $u, $presence->bb_get_presence_user_id( true ), 'App active: answered.' );

		remove_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );
		$this->assertSame( 0, (int) $presence->bb_jwt_auth_support( 0 ), 'App inactive: not trusted.' );
		$this->assertSame( 0, $presence->bb_get_presence_user_id( true ), 'App inactive: 401.' );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api(), 'App inactive: not left to the REST API.' );

		// An issuer-only mismatch is not left to the REST API either while the app is off.
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => 'https://other-domain.test:rest-api' ) );
		$this->assertSame( 0, $presence->bb_get_presence_user_id( true ) );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// Network activation counts on a multisite network.
		if ( is_multisite() ) {
			$network = function ( $plugins ) {
				$plugins['buddyboss-app/buddyboss-app.php'] = time();

				return $plugins;
			};
			add_filter( 'site_option_active_sitewide_plugins', $network );
			$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => network_home_url() . ':rest-api' ) );
			update_network_option( 1, 'bbapp_jwt_secret', $this->secret );
			$this->assertSame( $u, $presence->bb_get_presence_user_id( true ), 'Network active: answered.' );
			remove_filter( 'site_option_active_sitewide_plugins', $network );
		}
	}

	/**
	 * A token whose issuer comes from a filter that the early endpoints do not load (the app's
	 * mu-plugin `bbapp_jwt_rest_issuer` filter on the native file, or a normal plugin that changes
	 * the home URL) is accepted once WP-Cron kept the issuer list from a full request.
	 */
	public function test_kept_issuers_let_the_early_endpoints_accept_a_filtered_issuer() {
		$presence = BB_Presence::instance();
		$u        = self::factory()->user->create();
		$jti      = 'jti-kept-issuer';
		update_user_meta( $u, '_bbapp_jwt_jti', array( $jti => array() ) );
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$_COOKIE = array();

		$issuer = function () {
			return 'https://community.example.test:rest-api';
		};
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => 'https://community.example.test:rest-api' ) );

		// The native file: the filter is not loaded and nothing was kept yet.
		delete_option( 'bb_presence_app_token_issuers_mu' );
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
		$this->assertTrue( $presence->bb_should_defer_to_rest_api() );

		// WP-Cron runs with every plugin loaded, the filter included.
		add_filter( 'bbapp_jwt_rest_issuer', $issuer );
		wp_set_current_user( 0 );
		BB_Presence::bb_refresh_early_presence_settings();
		remove_filter( 'bbapp_jwt_rest_issuer', $issuer );
		$this->assertContains( 'https://community.example.test:rest-api', get_option( 'bb_presence_app_token_issuers_mu' ) );

		// The native file, still without the filter, now accepts the genuine token.
		$this->assertSame( $u, $presence->bb_get_presence_user_id() );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// A token from another site is still refused, and only the issuer is relaxed: the signature is not.
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, $this->secret, array( 'iss' => 'https://staging.example.test:rest-api' ) );
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $u, $jti, 'another-secret', array( 'iss' => 'https://community.example.test:rest-api' ) );
		$this->assertSame( 0, $presence->bb_get_presence_user_id() );
		$this->assertFalse( $presence->bb_should_defer_to_rest_api() );

		// When the filter changes, the next cron run replaces the kept list.
		$changed = function () {
			return 'https://new.example.test:rest-api';
		};
		add_filter( 'bbapp_jwt_rest_issuer', $changed );
		BB_Presence::bb_refresh_early_presence_settings();
		remove_filter( 'bbapp_jwt_rest_issuer', $changed );
		$kept = get_option( 'bb_presence_app_token_issuers_mu' );
		$this->assertContains( 'https://new.example.test:rest-api', $kept );
		$this->assertNotContains( 'https://community.example.test:rest-api', $kept );
	}

	/**
	 * The issuer list is written only when it changes, also when WP-Cron runs inside a signed-in
	 * request, and not while the app is inactive.
	 */
	public function test_kept_issuers_are_written_only_when_they_change() {
		global $wpdb;

		delete_option( 'bb_presence_app_token_issuers_mu' );
		$writes = 0;
		$count  = function ( $query ) use ( &$writes ) {
			if ( false !== strpos( $query, 'bb_presence_app_token_issuers_mu' ) && preg_match( '/^\s*(INSERT|UPDATE)/i', $query ) ) {
				++$writes;
			}

			return $query;
		};
		add_filter( 'query', $count );

		$member = self::factory()->user->create();
		wp_set_current_user( $member );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( 1, $writes, 'Kept when WP-Cron runs inside a signed-in request.' );
		$this->assertSame( $member, get_current_user_id(), 'The signed-in member is given back.' );

		wp_set_current_user( 0 );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( 1, $writes, 'Unchanged: no write.' );

		remove_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );
		delete_option( 'bb_presence_app_token_issuers_mu' );
		$writes = 0;
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( 0, $writes, 'App inactive: nothing kept.' );

		remove_filter( 'query', $count );
	}

	/**
	 * Values that a plugin works out per viewer are kept as a guest sees them, whoever's request
	 * runs WP-Cron.
	 */
	public function test_cron_run_in_a_signed_in_request_keeps_the_guest_values() {
		$member = self::factory()->user->create();
		$limit  = function () {
			return get_current_user_id() ? 500 : 40;
		};
		add_filter( 'bb_presence_max_user_ids', $limit );
		delete_option( 'bb_presence_max_user_ids_mu' );

		wp_set_current_user( $member );
		BB_Presence::bb_refresh_early_presence_settings();
		remove_filter( 'bb_presence_max_user_ids', $limit );

		$this->assertSame( '40', get_option( 'bb_presence_max_user_ids_mu' ) );
		$this->assertSame( $member, get_current_user_id() );
	}

	/**
	 * Lists cut short before they are read keep the same answer as the whole list: the first
	 * different member IDs up to the limit, in order, with zeros, repeats, other separators and
	 * items that are not scalars skipped the way wp_parse_id_list() skips them.
	 */
	public function test_cut_short_lists_keep_the_same_answer() {
		$reference = function ( $ids, $max ) {
			return array_slice( array_values( array_filter( wp_parse_id_list( $ids ) ) ), 0, $max );
		};
		$limit     = function () {
			return 3;
		};
		add_filter( 'bb_presence_max_user_ids', $limit );

		$lists = array(
			'5,5,0,7,,8 9',
			" 5 ,\t5,\n0,  7\r\n8,9,10",
			'0,0,0,4',
			'abc,4,4,5,-6,7',
			'',
			'12',
			array( 5, '5', 0, '7', array( 1 ), null, 8, 9 ),
			array( 'a' => 3, 'b' => 3, 'c' => '4', 'd' => 5, 'e' => 6 ),
			range( 1, 10 ),
			array( 1, 2 ),
		);
		foreach ( $lists as $i => $ids ) {
			$this->assertSame( $reference( $ids, 3 ), BB_Presence::bb_prepare_presence_user_ids( $ids ), 'List ' . $i );
		}

		$this->assertSame( array( '5', '5', '0', '7', '8' ), BB_Presence::bb_cap_presence_user_ids( '5,5,0,7,8,9,10', 3 ), 'A string is read only up to the third member.' );
		$this->assertSame( array( 1, 2, 3 ), BB_Presence::bb_cap_presence_user_ids( range( 1, 1000000 ), 3 ) );

		remove_filter( 'bb_presence_max_user_ids', $limit );
	}

	/**
	 * Deactivating Platform removes its WP-Cron events and the values kept for the early
	 * presence endpoints, and the plugin list change of that request queues nothing again.
	 */
	public function test_deactivation_removes_the_events_and_kept_values() {
		global $wp_actions;

		$this->assertSame( 10, has_action( 'bp_deactivation', 'bb_presence_remove_early_settings' ) );

		bb_schedule_presence_early_settings_refresh();
		bb_queue_presence_early_settings_refresh();
		update_option( 'bb_presence_max_user_ids_mu', '100' );
		update_option( 'bb_presence_app_token_issuers_mu', array( 'https://example.org:rest-api' ) );
		bp_update_option( 'bb_presence_online_status_hidden_mu', '1' );
		$this->assertNotFalse( wp_next_scheduled( 'bb_presence_refresh_early_settings' ) );

		$saved = isset( $wp_actions['bp_deactivation'] ) ? $wp_actions['bp_deactivation'] : null;
		$wp_actions['bp_deactivation'] = 1; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		bb_presence_remove_early_settings();

		// WordPress saves the shorter plugin list after the deactivation hook.
		update_option( 'active_plugins', (array) get_option( 'active_plugins', array() ) + array( 'x' => 'some-plugin/some-plugin.php' ) );

		if ( null === $saved ) {
			unset( $wp_actions['bp_deactivation'] );
		} else {
			$wp_actions['bp_deactivation'] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		$this->assertFalse( wp_next_scheduled( 'bb_presence_refresh_early_settings' ) );
		$this->assertFalse( wp_next_scheduled( 'bb_presence_refresh_early_settings_once' ), 'Not queued again by the plugin list change.' );
		$this->assertFalse( get_option( 'bb_presence_max_user_ids_mu' ) );
		$this->assertFalse( get_option( 'bb_presence_app_token_issuers_mu' ) );
		$this->assertFalse( bp_get_option( 'bb_presence_online_status_hidden_mu', false ) );

		// Without kept values the early endpoints use their fallbacks.
		$this->assertSame( 100, BB_Presence::bb_get_presence_batch_size() );
	}

	/**
	 * A limit raised by a normal plugin or the theme reaches the early endpoints through the value
	 * WP-Cron kept, and the browser never sends more members than the early endpoints answer.
	 */
	public function test_early_endpoints_use_the_kept_member_limit() {
		$raise = function () {
			return 150;
		};
		$ids   = range( 1, 200 );
		delete_option( 'bb_presence_max_user_ids_mu' );

		// A theme raises the limit. Full requests see it; the early endpoints do not load it.
		add_filter( 'bb_presence_max_user_ids', $raise );
		$this->assertSame( 150, BB_Presence::bb_get_presence_max_user_ids() );
		$this->assertSame( 100, BB_Presence::bb_get_presence_batch_size(), 'Nothing kept: the browser sends what the early endpoints answer.' );
		remove_filter( 'bb_presence_max_user_ids', $raise );
		$this->assertCount(
			100,
			$this->before_plugins_loaded(
				function () use ( $ids ) {
					return BB_Presence::bb_prepare_presence_user_ids( $ids );
				}
			),
			'Nothing kept: the early endpoints answer the default.'
		);

		// WP-Cron keeps the filtered value.
		add_filter( 'bb_presence_max_user_ids', $raise );
		wp_set_current_user( 0 );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( '150', get_option( 'bb_presence_max_user_ids_mu' ) );
		$this->assertSame( 150, BB_Presence::bb_get_presence_batch_size() );
		remove_filter( 'bb_presence_max_user_ids', $raise );

		// The early endpoints, still without the filter, answer 150.
		$this->assertCount(
			150,
			$this->before_plugins_loaded(
				function () use ( $ids ) {
					return BB_Presence::bb_prepare_presence_user_ids( $ids );
				}
			)
		);

		// Full requests keep applying the filter as before.
		$this->assertSame( 100, BB_Presence::bb_get_presence_max_user_ids() );
		$this->assertSame( 100, BB_Presence::bb_get_presence_batch_size(), 'The browser never sends more than the full site answers either.' );
	}
}
