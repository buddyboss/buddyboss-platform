<?php
/**
 * Member switching ("View As") session handling (PROD-11016).
 *
 * The original user's session token must not be stored in plain form in the switched-to
 * member's session data, switching back must match the stored hash, and the sessions left
 * behind by switching must be ended.
 *
 * @group members
 * @group member_switching
 */
class BB_Tests_Members_Switching_Session extends BP_UnitTestCase {

	/**
	 * Values captured from the last `set_logged_in_cookie` action.
	 *
	 * @var array
	 */
	protected $last_login = array();

	/**
	 * Cookie names to remove in tear_down().
	 *
	 * @var string[]
	 */
	protected $cookie_names = array();

	/**
	 * REQUEST_METHOD before the test, restored in tear_down().
	 *
	 * @var string|null
	 */
	protected $request_method = null;

	/**
	 * User IDs and schemes of the auth cookies generated during the test.
	 *
	 * @var array[]
	 */
	protected $generated_cookies = array();

	/**
	 * Row changed by change_row_once() on the first `salt` call, as array( user_id, new_sessions ).
	 *
	 * @var array|null
	 */
	protected $change_row = null;

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'BP_Core_Members_Switching' ) || ! defined( 'BP_MEMBER_SWITCHING_OLDUSER_COOKIE' ) ) {
			$this->markTestSkipped( 'Members switching is not loaded.' );
		}

		$this->cookie_names = array(
			LOGGED_IN_COOKIE,
			BP_MEMBER_SWITCHING_COOKIE,
			BP_MEMBER_SWITCHING_SECURE_COOKIE,
			BP_MEMBER_SWITCHING_OLDUSER_COOKIE,
		);

		// wp_validate_auth_cookie() reads it; some earlier test cases unset it.
		$this->request_method      = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
		$_SERVER['REQUEST_METHOD'] = 'GET';

		add_filter( 'send_auth_cookies', '__return_false' );
		add_action( 'set_logged_in_cookie', array( $this, 'capture_logged_in_cookie' ), 10, 6 );
	}

	public function tear_down() {
		foreach ( $this->cookie_names as $name ) {
			unset( $_COOKIE[ $name ] );
		}

		if ( null === $this->request_method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->request_method;
		}

		unset( $_REQUEST['action'], $_REQUEST['_wpnonce'], $_REQUEST['redirect_to'], $_GET['bb_switch_ended'] );

		remove_filter( 'send_auth_cookies', '__return_false' );
		remove_action( 'set_logged_in_cookie', array( $this, 'capture_logged_in_cookie' ), 10 );
		remove_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );
		remove_filter( 'salt', array( $this, 'change_row_once' ), 10 );
		remove_filter( 'query', array( $this, 'fail_session_hash_writes' ), 10 );
		remove_filter( 'session_token_manager', array( $this, 'session_manager_without_extra_data' ) );

		parent::tear_down();
	}

	/**
	 * Store the logged_in cookie and token WordPress just created.
	 */
	public function capture_logged_in_cookie( $cookie, $expire, $expiration, $user_id, $scheme, $token ) {
		$this->last_login = array(
			'cookie'     => $cookie,
			'expiration' => $expiration,
			'user_id'    => $user_id,
			'token'      => $token,
		);
	}

	/**
	 * Record every auth cookie generated, including the switching cookies, which are never sent
	 * in tests (`send_auth_cookies` is false).
	 */
	public function capture_generated_cookie( $cookie, $user_id, $expiration, $scheme, $token ) {
		$this->generated_cookies[] = array(
			'user_id' => (int) $user_id,
			'scheme'  => $scheme,
			'token'   => $token,
		);

		return $cookie;
	}

	/**
	 * Simulate another request writing the user's sessions between the batch's read and write.
	 *
	 * Hooked to `salt`, which the batch reaches through bb_member_switching_hash_token() after it
	 * has read the row and before it writes it back.
	 */
	public function change_row_once( $salt ) {
		global $wpdb;

		if ( $this->change_row ) {
			list( $user_id, $sessions ) = $this->change_row;
			$this->change_row           = null;

			// Like a concurrent request: the database row and the shared cache change together.
			$wpdb->update( $wpdb->usermeta, array( 'meta_value' => maybe_serialize( $sessions ) ), array( 'user_id' => $user_id, 'meta_key' => 'session_tokens' ) ); // phpcs:ignore
			wp_cache_delete( $user_id, 'user_meta' );
		}

		return $salt;
	}

	/**
	 * Make every compare-and-swap write of the upgrade batch match no row.
	 */
	public function fail_session_hash_writes( $query ) {
		if ( 0 === strpos( $query, 'UPDATE ' ) && false !== strpos( $query, 'meta_value = CAST(' ) ) {
			$query .= ' AND 1 = 0';
		}

		return $query;
	}

	/**
	 * Use a session manager that stores no extra session data.
	 */
	public function session_manager_without_extra_data() {
		return 'BB_Tests_Session_Tokens_Without_Extra_Data';
	}

	/**
	 * Turn a redirect into an exception so exit is never reached.
	 *
	 * @param string $location Redirect URL.
	 *
	 * @throws Exception Always.
	 */
	public function throw_on_redirect( $location ) {
		throw new Exception( 'redirect:' . $location );
	}

	/**
	 * Log a user in with a real session and logged_in cookie.
	 *
	 * @param int  $user_id  User ID.
	 * @param bool $remember Whether the session is remembered.
	 *
	 * @return string Session token.
	 */
	protected function login( $user_id, $remember = false ) {
		$expiration = time() + ( $remember ? 14 * DAY_IN_SECONDS : 2 * DAY_IN_SECONDS );
		$token      = WP_Session_Tokens::get_instance( $user_id )->create( $expiration );

		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user_id, $expiration, 'logged_in', $token );
		wp_set_current_user( $user_id );

		return $token;
	}

	/**
	 * Put the switching cookies that point at `$user_id` / `$token` into the request.
	 */
	protected function set_switching_cookies( $user_id, $token ) {
		$expiration = time() + 2 * DAY_IN_SECONDS;
		$secure     = BP_Core_Members_Switching::secure_auth_cookie();
		$name       = $secure ? BP_MEMBER_SWITCHING_SECURE_COOKIE : BP_MEMBER_SWITCHING_COOKIE;
		$scheme     = $secure ? 'secure_auth' : 'auth';

		$_COOKIE[ BP_MEMBER_SWITCHING_OLDUSER_COOKIE ] = wp_generate_auth_cookie( $user_id, $expiration, 'logged_in', $token );
		$_COOKIE[ $name ]                              = wp_json_encode( array( wp_generate_auth_cookie( $user_id, $expiration, $scheme, $token ) ) );
	}

	/**
	 * Switch the current user to `$member_id` and update the request cookies like a browser would.
	 *
	 * @return string The switched session token.
	 */
	protected function switch_to( $member_id, $original_id, $original_token, $remember = false ) {
		$this->last_login = array();
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $member_id, $remember ) );
		$this->assertSame( $member_id, (int) $this->last_login['user_id'] );

		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];
		$this->set_switching_cookies( $original_id, $original_token );

		return $this->last_login['token'];
	}

	/**
	 * Run the switch-back request handler.
	 *
	 * @return string The redirect URL.
	 */
	protected function run_switch_back( $original_id ) {
		$_REQUEST['action']   = 'switch_to_olduser';
		$_REQUEST['_wpnonce'] = wp_create_nonce( "switch_to_olduser_{$original_id}" );

		add_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );

		$switching = BP_Core_Members_Switching::get_instance();
		try {
			$switching->action_init();
		} catch ( WPDieException $e ) {
			return 'die:' . $e->getMessage();
		} catch ( Exception $e ) {
			return $e->getMessage();
		}

		return '';
	}

	protected function session( $user_id, $token ) {
		return WP_Session_Tokens::get_instance( $user_id )->get( $token );
	}

	protected function session_exists( $user_id, $token ) {
		return WP_Session_Tokens::get_instance( $user_id )->verify( $token );
	}

	/**
	 * C-1: the plain token is not stored; a keyed hash and the original user ID are.
	 */
	public function test_switch_to_stores_keyed_hash_not_plain_token() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$raw = serialize( get_user_meta( $member, 'session_tokens', true ) );
		$this->assertStringNotContainsString( $admin_token, $raw );

		$session = $this->session( $member, $member_token );
		$this->assertArrayNotHasKey( 'switched_from_session', $session );
		$this->assertSame( $admin, $session['switched_from_id'] );
		$this->assertSame( hash_hmac( 'sha256', $admin_token, wp_salt( 'auth' ) ), $session['switched_from_session_hash'] );
		$this->assertNotSame( hash( 'sha256', $admin_token ), $session['switched_from_session_hash'] );
	}

	/**
	 * C-5: the session filter is removed once the switched session exists.
	 */
	public function test_session_filter_is_removed_after_switch() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$this->switch_to( $member, $admin, $admin_token );

		$token   = WP_Session_Tokens::get_instance( $other )->create( time() + HOUR_IN_SECONDS );
		$session = $this->session( $other, $token );

		$this->assertArrayNotHasKey( 'switched_from_id', $session );
		$this->assertArrayNotHasKey( 'switched_from_session_hash', $session );
	}

	/**
	 * Switching to a member and back works with and without remember me; the switched session ends.
	 */
	public function test_switch_back_restores_original_user_and_ends_switched_session() {
		foreach ( array( false, true ) as $remember ) {
			// A browser drops the switching cookies on switch back.
			foreach ( $this->cookie_names as $name ) {
				unset( $_COOKIE[ $name ] );
			}

			$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
			$member = self::factory()->user->create();

			$admin_token  = $this->login( $admin, $remember );
			$member_token = $this->switch_to( $member, $admin, $admin_token, $remember );

			$session = $this->session( $member, $member_token );
			if ( $remember ) {
				$this->assertGreaterThan( time() + 3 * DAY_IN_SECONDS, $session['expiration'] );
			} else {
				$this->assertLessThanOrEqual( time() + 2 * DAY_IN_SECONDS, $session['expiration'] );
			}

			$result = $this->run_switch_back( $admin );

			$this->assertStringContainsString( 'switched_back=true', $result );
			$this->assertSame( $admin, get_current_user_id() );
			$this->assertTrue( $this->session_exists( $admin, $admin_token ) );
			$this->assertFalse( $this->session_exists( $member, $member_token ) );
			$this->assertSame( $admin_token, $this->last_login['token'], 'Switch back reuses the original session.' );
		}
	}

	/**
	 * C-4: a stored hash that does not match the original session is refused and the switch ends.
	 */
	public function test_switch_back_refused_when_hash_does_not_match() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$session = $this->session( $member, $member_token );
		$session['switched_from_session_hash'] = bb_member_switching_hash_token( 'another-token' );
		$sessions = get_user_meta( $member, 'session_tokens', true );
		$sessions[ hash( 'sha256', $member_token ) ] = $session;
		update_user_meta( $member, 'session_tokens', $sessions );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * C-4: a session written by the previous code (plain value) switches back once.
	 */
	public function test_legacy_plain_value_switches_back_once() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$session = $this->session( $member, $member_token );
		unset( $session['switched_from_session_hash'] );
		$session['switched_from_session'] = $admin_token;
		$sessions = get_user_meta( $member, 'session_tokens', true );
		$sessions[ hash( 'sha256', $member_token ) ] = $session;
		update_user_meta( $member, 'session_tokens', $sessions );

		$this->assertTrue( bb_member_switching_verify_switched_session( $admin, $admin_token ) );
		$this->assertFalse( bb_member_switching_verify_switched_session( $admin, 'wrong-token' ) );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ), 'The legacy session is gone after one switch back.' );
	}

	/**
	 * C-4: a session record without either key (custom session manager) does not block switch back.
	 */
	public function test_session_without_switch_keys_does_not_block_switch_back() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->login( $member );
		$this->set_switching_cookies( $admin, $admin_token );

		$this->assertTrue( bb_member_switching_verify_switched_session( $admin, $admin_token ) );

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		unset( $member_token );
	}

	/**
	 * C-2: a chained switch keeps pointing at the original user and ends the intermediate session.
	 */
	public function test_chained_switch_points_at_original_user_and_ends_intermediate_session() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$token1      = $this->switch_to( $member1, $admin, $admin_token );

		// Second switch without the helper, so the switching cookies the code leaves are checked.
		$switching_cookies = array();
		foreach ( array( BP_MEMBER_SWITCHING_COOKIE, BP_MEMBER_SWITCHING_SECURE_COOKIE, BP_MEMBER_SWITCHING_OLDUSER_COOKIE ) as $name ) {
			$switching_cookies[ $name ] = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
		}

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $member2 ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		foreach ( $switching_cookies as $name => $value ) {
			$this->assertSame( $value, isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null, "{$name} still points at the original user." );
		}
		foreach ( $this->generated_cookies as $generated ) {
			$this->assertSame( $member2, $generated['user_id'], 'No switching cookie is generated for the intermediate or original user.' );
		}
		$this->assertNotEmpty( $this->generated_cookies );

		$token2                      = $this->last_login['token'];
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];

		$this->assertFalse( $this->session_exists( $member1, $token1 ), 'The intermediate switched session is ended.' );

		$session = $this->session( $member2, $token2 );
		$this->assertSame( $admin, $session['switched_from_id'] );
		$this->assertSame( bb_member_switching_hash_token( $admin_token ), $session['switched_from_session_hash'] );

		foreach ( array( $member1, $member2 ) as $user_id ) {
			$raw = serialize( get_user_meta( $user_id, 'session_tokens', true ) );
			$this->assertStringNotContainsString( $admin_token, $raw );
			$this->assertStringNotContainsString( $token1, $raw );
		}

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member2, $token2 ) );
	}

	/**
	 * Switching cookies left over from an ended switch: a new list starts from the current user.
	 */
	public function test_switch_with_stale_switching_cookies_starts_new_list() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$gone   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$gone_token = WP_Session_Tokens::get_instance( $gone )->create( time() + DAY_IN_SECONDS );
		$this->set_switching_cookies( $gone, $gone_token );
		WP_Session_Tokens::get_instance( $gone )->destroy( $gone_token );

		$admin_token = $this->login( $admin );

		$this->generated_cookies = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $member ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		// The stale list is dropped from the request, so the new one starts with the current user.
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );

		$original = wp_list_filter( $this->generated_cookies, array( 'user_id' => $admin ) );
		$this->assertNotEmpty( $original, 'Switching cookies are generated for the current user.' );
		foreach ( $original as $generated ) {
			$this->assertSame( $admin_token, $generated['token'] );
		}
		$this->assertEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $gone ) ) );

		$this->assertTrue( $this->session_exists( $admin, $admin_token ), 'The current user\'s session is kept.' );

		$session = $this->session( $member, $this->last_login['token'] );
		$this->assertSame( $admin, $session['switched_from_id'] );
		$this->assertSame( bb_member_switching_hash_token( $admin_token ), $session['switched_from_session_hash'] );

		// Like a browser: the new switching cookies point at the current user, who switches back.
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];
		$this->set_switching_cookies( $admin, $admin_token );

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
	}

	/**
	 * A normal session in a browser that still holds another admin's valid switching cookies is not
	 * treated as an intermediate switched session.
	 */
	public function test_switch_from_normal_session_with_foreign_switching_cookies_keeps_it() {
		$admin1 = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin2 = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin1_token = WP_Session_Tokens::get_instance( $admin1 )->create( time() + DAY_IN_SECONDS );
		$this->set_switching_cookies( $admin1, $admin1_token );

		$admin2_token = $this->login( $admin2 );
		$this->assertSame( $admin1, BP_Core_Members_Switching::get_old_user()->ID, 'The foreign switching cookies are valid.' );

		$this->last_login = array();
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $member ) );

		$this->assertTrue( $this->session_exists( $admin2, $admin2_token ), 'The normal session is not ended.' );
		$this->assertTrue( $this->session_exists( $admin1, $admin1_token ) );

		$session = $this->session( $member, $this->last_login['token'] );
		$this->assertSame( $admin2, $session['switched_from_id'] );
		$this->assertSame( bb_member_switching_hash_token( $admin2_token ), $session['switched_from_session_hash'] );
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );
	}

	/**
	 * A custom session manager that stores no switch data: a chained switch keeps the switching
	 * cookies on the original user and does not end the intermediate session, which can't be
	 * shown to be a switched session.
	 */
	public function test_chained_switch_with_manager_without_extra_data_keeps_original_user() {
		add_filter( 'session_token_manager', array( $this, 'session_manager_without_extra_data' ) );

		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$token1      = $this->switch_to( $member1, $admin, $admin_token );

		$session1 = $this->session( $member1, $token1 );
		$this->assertIsArray( $session1 );
		$this->assertArrayNotHasKey( 'switched_from_id', $session1, 'The manager drops the switch data.' );

		$switching_cookies = array();
		foreach ( array( BP_MEMBER_SWITCHING_COOKIE, BP_MEMBER_SWITCHING_SECURE_COOKIE, BP_MEMBER_SWITCHING_OLDUSER_COOKIE ) as $name ) {
			$switching_cookies[ $name ] = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
		}

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $member2 ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		foreach ( $switching_cookies as $name => $value ) {
			$this->assertSame( $value, isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null, "{$name} still points at the original user." );
		}
		$this->assertNotEmpty( $this->generated_cookies );
		foreach ( $this->generated_cookies as $generated ) {
			$this->assertSame( $member2, $generated['user_id'], 'No switching cookie is generated for the intermediate user.' );
		}

		$this->assertTrue( $this->session_exists( $member1, $token1 ), 'A session that can\'t be checked is not ended.' );
		$this->assertTrue( $this->session_exists( $admin, $admin_token ) );

		$token2                      = $this->last_login['token'];
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member2, $token2 ) );
	}

	/**
	 * Valid switching cookies for one admin, and a current session switched from a different
	 * user: the session is kept and a new list starts from the current user.
	 */
	public function test_switch_from_session_switched_from_other_user_starts_new_list() {
		$admin1 = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin2 = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();

		$admin1_token = WP_Session_Tokens::get_instance( $admin1 )->create( time() + DAY_IN_SECONDS );
		$this->set_switching_cookies( $admin1, $admin1_token );

		$admin2_token = $this->login( $admin2 );
		$admin2_token = $this->switch_to( $member, $admin2, $admin2_token );

		// The browser now holds admin1's switching cookies with member's session switched from admin2.
		$this->set_switching_cookies( $admin1, $admin1_token );
		$this->assertSame( $admin2, $this->session( $member, $admin2_token )['switched_from_id'] );

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bp_member_switch_to( $other ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		$this->assertTrue( $this->session_exists( $member, $admin2_token ), 'The session is not ended.' );
		$this->assertEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $admin1 ) ) );
		$this->assertNotEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $member ) ), 'A new list starts from the current user.' );

		$session = $this->session( $other, $this->last_login['token'] );
		$this->assertSame( $member, $session['switched_from_id'] );
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BP_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );
	}

	/**
	 * C-3: original sessions destroyed -> the switched session is logged out with a login prompt.
	 */
	public function test_orphaned_switch_is_logged_out_with_login_prompt() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		WP_Session_Tokens::get_instance( $admin )->destroy_all();

		$this->assertFalse( BP_Core_Members_Switching::get_old_user() );
		$this->assertTrue( bb_member_switching_is_orphaned_switch() );

		add_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );

		// Not on AJAX requests.
		add_filter( 'wp_doing_ajax', '__return_true' );
		$result = '';
		try {
			bb_member_switching_maybe_end_orphaned_switch();
		} catch ( Exception $e ) {
			$result = $e->getMessage();
		}
		$this->assertSame( '', $result );
		$this->assertSame( $member, get_current_user_id() );
		$this->assertTrue( $this->session_exists( $member, $member_token ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$result = '';
		try {
			bb_member_switching_maybe_end_orphaned_switch();
		} catch ( Exception $e ) {
			$result = $e->getMessage();
		}

		$this->assertStringContainsString( 'wp-login.php', $result );
		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );

		$this->assertTrue( has_action( 'template_redirect', 'bb_member_switching_maybe_end_orphaned_switch' ) > 0 );
		$this->assertTrue( has_action( 'login_init', 'bb_member_switching_maybe_end_orphaned_switch' ) > 0 );
	}

	/**
	 * C-3: the switch-back URL itself asks to log in instead of "Could not switch users."
	 */
	public function test_switch_back_url_after_original_session_ended_asks_to_log_in() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		WP_Session_Tokens::get_instance( $admin )->destroy( $admin_token );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * C-3 guard: a session that was not created by switching is never logged out.
	 */
	public function test_not_orphaned_without_switched_session() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$this->login( $member );
		$this->set_switching_cookies( $admin, $admin_token );
		WP_Session_Tokens::get_instance( $admin )->destroy_all();

		$this->assertFalse( bb_member_switching_is_orphaned_switch() );

		// Cookie naming the current user.
		$member_token = $this->login( $member );
		$this->set_switching_cookies( $member, 'gone' );
		$this->assertFalse( bb_member_switching_is_orphaned_switch() );
		unset( $member_token );
	}

	/**
	 * C-3: the login screen asks to log in again.
	 */
	public function test_login_message_after_switch_ended() {
		wp_set_current_user( 0 );
		$_GET['bb_switch_ended'] = '1';

		$switching = BP_Core_Members_Switching::get_instance();
		$message   = $switching->filter_login_message( '' );

		$this->assertStringContainsString( 'bp_member_switching_session_ended', $message );
		$this->assertStringContainsString( 'Please log in again.', $message );
	}

	/**
	 * C-6: logging in while switched ends the switched session and the original session.
	 */
	public function test_login_while_switched_ends_switched_and_original_sessions() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		do_action( 'wp_login', get_userdata( $member )->user_login, get_userdata( $member ) );

		$this->assertFalse( $this->session_exists( $member, $member_token ) );
		$this->assertFalse( $this->session_exists( $admin, $admin_token ) );
	}

	/**
	 * C-6: logging out while switched ends the original session too.
	 */
	public function test_logout_while_switched_ends_original_session() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		wp_logout();

		$this->assertFalse( $this->session_exists( $member, $member_token ) );
		$this->assertFalse( $this->session_exists( $admin, $admin_token ) );
		$this->assertSame( 10, has_action( 'wp_logout', 'bp_member_switching_clear_olduser_cookie' ) );
	}

	/**
	 * C-6 guard: on login, only a switched session of the previous logged-in cookie is ended.
	 */
	public function test_login_keeps_previous_session_that_was_not_switched() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->login( $member );
		$this->set_switching_cookies( $admin, $admin_token );

		do_action( 'wp_login', get_userdata( $member )->user_login, get_userdata( $member ) );

		$this->assertTrue( $this->session_exists( $member, $member_token ) );
		$this->assertFalse( $this->session_exists( $admin, $admin_token ) );
	}

	/**
	 * C-6 guard: logging in without switching cookies leaves other sessions alone.
	 */
	public function test_login_without_switching_cookies_keeps_sessions() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin_token = $this->login( $admin );

		do_action( 'wp_login', get_userdata( $admin )->user_login, get_userdata( $admin ) );

		$this->assertTrue( $this->session_exists( $admin, $admin_token ) );
	}

	/**
	 * D-1: the upgrade batch replaces stored plain values with the keyed hash.
	 */
	public function test_upgrade_batch_replaces_plain_tokens_with_hash() {
		$legacy = self::factory()->user->create();
		$plain  = self::factory()->user->create();

		$legacy_sessions = array(
			hash( 'sha256', 'member-token' ) => array(
				'expiration'            => time() + DAY_IN_SECONDS,
				'switched_from_id'      => 1,
				'switched_from_session' => 'admin-plain-token',
			),
			hash( 'sha256', 'own-token' )    => array(
				'expiration' => time() + DAY_IN_SECONDS,
				'login'      => time(),
			),
		);
		update_user_meta( $legacy, 'session_tokens', $legacy_sessions );

		$plain_sessions = array(
			hash( 'sha256', 'x' ) => array(
				'expiration' => time() + DAY_IN_SECONDS,
				'login'      => time(),
			),
		);
		update_user_meta( $plain, 'session_tokens', $plain_sessions );

		// Prime the user meta cache, so a read after the batch is served from it unless the batch clears it.
		$this->assertSame( $legacy_sessions, get_user_meta( $legacy, 'session_tokens', true ) );
		$this->assertNotFalse( wp_cache_get( $legacy, 'user_meta' ) );

		bb_member_switching_session_hash_batch( 0, 100 );

		$sessions = get_user_meta( $legacy, 'session_tokens', true );
		$session  = $sessions[ hash( 'sha256', 'member-token' ) ];

		$this->assertArrayNotHasKey( 'switched_from_session', $session );
		$this->assertSame( bb_member_switching_hash_token( 'admin-plain-token' ), $session['switched_from_session_hash'] );
		$this->assertSame( 1, $session['switched_from_id'] );
		$this->assertSame( $legacy_sessions[ hash( 'sha256', 'own-token' ) ], $sessions[ hash( 'sha256', 'own-token' ) ] );
		$this->assertStringNotContainsString( 'admin-plain-token', serialize( $sessions ) );

		$this->assertSame( $plain_sessions, get_user_meta( $plain, 'session_tokens', true ) );

		// Idempotent.
		bb_member_switching_session_hash_batch( 0, 100 );
		$this->assertSame( $sessions, get_user_meta( $legacy, 'session_tokens', true ) );
	}

	/**
	 * D-1: a full batch queues the next batch after the last handled row.
	 */
	public function test_upgrade_batch_queues_next_batch() {
		global $wpdb, $bb_background_updater;

		if ( empty( $bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		$table = $bb_background_updater::$table_name;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore

		$users = self::factory()->user->create_many( 2 );
		foreach ( $users as $user_id ) {
			update_user_meta(
				$user_id,
				'session_tokens',
				array(
					hash( 'sha256', 't' . $user_id ) => array(
						'expiration'            => time() + DAY_IN_SECONDS,
						'switched_from_id'      => 1,
						'switched_from_session' => 'plain-' . $user_id,
					),
				)
			);
		}

		bb_member_switching_session_hash_batch( 0, 1 );

		$data = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		$this->assertCount( 1, $data );

		$job = maybe_unserialize( $data[0] );
		$this->assertSame( 'bb_member_switching_session_hash_batch', $job['callback'] );
		$this->assertGreaterThan( 0, $job['args'][0] );

		// Run the queued batch: the second user is handled, nothing more is queued.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		bb_member_switching_session_hash_batch( $job['args'][0], 1 );

		foreach ( $users as $user_id ) {
			$this->assertStringNotContainsString( 'plain-' . $user_id, serialize( get_user_meta( $user_id, 'session_tokens', true ) ) );
		}

		// Nothing left to do: no further batch is queued.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		bb_member_switching_session_hash_batch( 0, 1 );
		$this->assertSame( '0', (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ) ); // phpcs:ignore
	}

	/**
	 * D-1: a row another request changes between the batch's read and write is not overwritten.
	 */
	public function test_upgrade_batch_does_not_overwrite_row_changed_in_between() {
		$user_id = self::factory()->user->create();

		$legacy  = hash( 'sha256', 'member-token' );
		$other   = hash( 'sha256', 'other-token' );
		$added   = hash( 'sha256', 'added-token' );
		$initial = array(
			$legacy => array(
				'expiration'            => time() + DAY_IN_SECONDS,
				'switched_from_id'      => 1,
				'switched_from_session' => 'admin-plain-token',
			),
			$other  => array(
				'expiration' => time() + DAY_IN_SECONDS,
				'login'      => time(),
			),
		);
		update_user_meta( $user_id, 'session_tokens', $initial );

		// In between: the other session logs out and a new session logs in.
		$changed = $initial;
		unset( $changed[ $other ] );
		$changed[ $added ] = array(
			'expiration' => time() + DAY_IN_SECONDS,
			'login'      => time(),
		);
		$this->change_row = array( $user_id, $changed );
		add_filter( 'salt', array( $this, 'change_row_once' ), 10 );

		bb_member_switching_session_hash_batch( 0, 100 );

		remove_filter( 'salt', array( $this, 'change_row_once' ), 10 );
		$this->assertNull( $this->change_row, 'The row was changed between read and write.' );

		$sessions = get_user_meta( $user_id, 'session_tokens', true );

		$this->assertArrayNotHasKey( $other, $sessions, 'The destroyed session stays destroyed.' );
		$this->assertArrayHasKey( $added, $sessions, 'The new session is kept.' );
		$this->assertArrayNotHasKey( 'switched_from_session', $sessions[ $legacy ] );
		$this->assertSame( bb_member_switching_hash_token( 'admin-plain-token' ), $sessions[ $legacy ]['switched_from_session_hash'] );
		$this->assertStringNotContainsString( 'admin-plain-token', serialize( $sessions ) );
	}

	/**
	 * The compare-and-swap matches the exact bytes that were read: a row that changed only in
	 * letter case in between is read again, not overwritten.
	 */
	public function test_upgrade_batch_compares_row_byte_for_byte() {
		$user_id = self::factory()->user->create();

		$legacy  = hash( 'sha256', 'member-token' );
		$initial = array(
			$legacy => array(
				'expiration'            => time() + DAY_IN_SECONDS,
				'switched_from_id'      => 1,
				'switched_from_session' => 'admin-plain-token',
			),
		);
		update_user_meta( $user_id, 'session_tokens', $initial );

		// In between: the stored value changes only in letter case.
		$changed = $initial;
		$changed[ $legacy ]['switched_from_session'] = 'ADMIN-PLAIN-TOKEN';
		$this->change_row = array( $user_id, $changed );
		add_filter( 'salt', array( $this, 'change_row_once' ), 10 );

		bb_member_switching_session_hash_batch( 0, 100 );

		remove_filter( 'salt', array( $this, 'change_row_once' ), 10 );
		$this->assertNull( $this->change_row, 'The row was changed between read and write.' );

		$sessions = get_user_meta( $user_id, 'session_tokens', true );

		$this->assertArrayNotHasKey( 'switched_from_session', $sessions[ $legacy ] );
		$this->assertSame( bb_member_switching_hash_token( 'ADMIN-PLAIN-TOKEN' ), $sessions[ $legacy ]['switched_from_session_hash'], 'The value written is built from the changed row.' );
	}

	/**
	 * D-1: a row that could not be written is tried again once by the next batch, then skipped.
	 */
	public function test_upgrade_batch_retries_unwritten_row_once() {
		global $wpdb, $bb_background_updater;

		if ( empty( $bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		$table = $bb_background_updater::$table_name;
		$jobs  = function () use ( $wpdb, $table ) {
			$data = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore

			return array_map( 'maybe_unserialize', $data );
		};
		$jobs();

		$user_id = self::factory()->user->create();
		update_user_meta(
			$user_id,
			'session_tokens',
			array(
				hash( 'sha256', 't' ) => array(
					'expiration'            => time() + DAY_IN_SECONDS,
					'switched_from_id'      => 1,
					'switched_from_session' => 'plain-token',
				),
			)
		);
		$meta_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'session_tokens'", $user_id ) ); // phpcs:ignore

		add_filter( 'query', array( $this, 'fail_session_hash_writes' ), 10 );

		// A batch that is not full would normally queue nothing; the unwritten row is queued again.
		bb_member_switching_session_hash_batch( $meta_id - 2, 100 );
		$queued = $jobs();
		$this->assertCount( 1, $queued );
		$this->assertSame( $meta_id - 1, $queued[0]['args'][0] );

		// The retry fails too: the batch moves on and queues nothing more.
		bb_member_switching_session_hash_batch( $queued[0]['args'][0], 100 );
		$this->assertCount( 0, $jobs() );

		remove_filter( 'query', array( $this, 'fail_session_hash_writes' ), 10 );

		bb_member_switching_session_hash_batch( $meta_id - 1, 100 );
		$this->assertStringNotContainsString( 'plain-token', serialize( get_user_meta( $user_id, 'session_tokens', true ) ) );
	}
}

/**
 * Session manager that keeps only the core session fields, like a custom
 * `session_token_manager` that does not store extra session data.
 */
class BB_Tests_Session_Tokens_Without_Extra_Data extends WP_User_Meta_Session_Tokens {

	protected function update_session( $verifier, $session = null ) {
		if ( is_array( $session ) ) {
			$session = array_intersect_key( $session, array_flip( array( 'expiration', 'ip', 'ua', 'login' ) ) );
		}

		parent::update_session( $verifier, $session );
	}
}
