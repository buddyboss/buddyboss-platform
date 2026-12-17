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
	 * Expiration of the last switching auth cookie generated during the test.
	 *
	 * @var int
	 */
	protected $switching_cookie_expiration = 0;

	/**
	 * Row changed by change_row_once() on the first `salt` call, as array( user_id, new_sessions ).
	 *
	 * @var array|null
	 */
	protected $change_row = null;

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'BBoss_Core_Members_Switching' ) || ! defined( 'BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE' ) ) {
			$this->markTestSkipped( 'Members switching is not loaded.' );
		}

		$this->cookie_names = array(
			LOGGED_IN_COOKIE,
			BBOSS_MEMBER_SWITCHING_COOKIE,
			BBOSS_MEMBER_SWITCHING_SECURE_COOKIE,
			BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE,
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
		remove_filter( 'bb_member_switching_user_switching_plugin_active', '__return_true' );
		remove_filter( 'auth_cookie', array( $this, 'capture_switching_cookie_expiration' ), 10 );
		$this->switching_cookie_expiration = 0;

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
	 * Record the expiration of the switching auth cookie (scheme `auth` or `secure_auth`).
	 */
	public function capture_switching_cookie_expiration( $cookie, $user_id, $expiration, $scheme, $token ) {
		if ( in_array( $scheme, array( 'auth', 'secure_auth' ), true ) ) {
			$this->switching_cookie_expiration = (int) $expiration;
		}

		return $cookie;
	}

	/**
	 * Simulate another request writing the user's sessions between the batch's read and write.
	 *
	 * Hooked to `salt`, which the batch reaches through bboss_member_switching_hash_token() after it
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
		$secure     = BBoss_Core_Members_Switching::secure_auth_cookie();
		$name       = $secure ? BBOSS_MEMBER_SWITCHING_SECURE_COOKIE : BBOSS_MEMBER_SWITCHING_COOKIE;
		$scheme     = $secure ? 'secure_auth' : 'auth';

		$_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] = wp_generate_auth_cookie( $user_id, $expiration, 'logged_in', $token );
		$_COOKIE[ $name ]                              = wp_json_encode( array( wp_generate_auth_cookie( $user_id, $expiration, $scheme, $token ) ) );
	}

	/**
	 * Switch the current user to `$member_id` and update the request cookies like a browser would.
	 *
	 * @return string The switched session token.
	 */
	protected function switch_to( $member_id, $original_id, $original_token, $remember = false ) {
		$this->last_login = array();
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member_id, $remember ) );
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

		$switching = BBoss_Core_Members_Switching::get_instance();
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
	 * Write a user's sessions straight to the database, like code from before the update did,
	 * without the filters that run on `session_tokens` writes.
	 *
	 * @param int   $user_id  User ID.
	 * @param array $sessions Sessions to store.
	 */
	protected function store_legacy_sessions( $user_id, $sessions ) {
		global $wpdb;

		$value   = maybe_serialize( $sessions );
		$meta_id = $wpdb->get_var( $wpdb->prepare( "SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'session_tokens'", $user_id ) ); // phpcs:ignore

		if ( $meta_id ) {
			$wpdb->update( $wpdb->usermeta, array( 'meta_value' => $value ), array( 'umeta_id' => $meta_id ) ); // phpcs:ignore
		} else {
			$wpdb->insert( $wpdb->usermeta, array( 'user_id' => $user_id, 'meta_key' => 'session_tokens', 'meta_value' => $value ) ); // phpcs:ignore
		}

		wp_cache_delete( $user_id, 'user_meta' );
	}

	/**
	 * Read a user's `session_tokens` row straight from the database.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return string|null
	 */
	protected function raw_sessions( $user_id ) {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'session_tokens'", $user_id ) ); // phpcs:ignore
	}

	/**
	 * Switching stores the original user ID and a keyed hash of their session token, never the plain token.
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
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertSame( hash_hmac( 'sha256', $admin_token, wp_salt( 'auth' ) ), $session['bb_switched_from_session_hash'] );
		$this->assertNotSame( hash( 'sha256', $admin_token ), $session['bb_switched_from_session_hash'] );
	}

	/**
	 * The session filter is removed once the switched session exists, so later sessions carry no switch data.
	 */
	public function test_session_filter_is_removed_after_switch() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$this->switch_to( $member, $admin, $admin_token );

		$token   = WP_Session_Tokens::get_instance( $other )->create( time() + HOUR_IN_SECONDS );
		$session = $this->session( $other, $token );

		$this->assertArrayNotHasKey( 'bb_switched_from_id', $session );
		$this->assertArrayNotHasKey( 'bb_switched_from_session_hash', $session );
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

			// The switched session never outlives the 48-hour switching cookies, with or without remember me.
			$session = $this->session( $member, $member_token );
			$this->assertLessThanOrEqual( time() + 2 * DAY_IN_SECONDS, $session['expiration'] );

			$result = $this->run_switch_back( $admin );

			$this->assertStringContainsString( 'switched_back=true', $result );
			$this->assertSame( $admin, get_current_user_id() );
			$this->assertTrue( $this->session_exists( $admin, $admin_token ) );
			$this->assertFalse( $this->session_exists( $member, $member_token ) );
			$this->assertSame( $admin_token, $this->last_login['token'], 'Switch back reuses the original session.' );

			// Remember me on switch back follows the original session, not the shorter switched one.
			if ( $remember ) {
				$this->assertGreaterThan( time() + 3 * DAY_IN_SECONDS, $this->last_login['expiration'] );
			} else {
				$this->assertLessThanOrEqual( time() + 2 * DAY_IN_SECONDS, $this->last_login['expiration'] );
			}
		}
	}

	/**
	 * A stored hash that does not match the original session is refused and the switch ends.
	 */
	public function test_switch_back_refused_when_hash_does_not_match() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$session = $this->session( $member, $member_token );
		$session['bb_switched_from_session_hash'] = bboss_member_switching_hash_token( 'another-token' );
		$sessions = get_user_meta( $member, 'session_tokens', true );
		$sessions[ hash( 'sha256', $member_token ) ] = $session;
		update_user_meta( $member, 'session_tokens', $sessions );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * A session written before the update (plain value) switches back once.
	 */
	public function test_legacy_plain_value_switches_back_once() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		// Stored the way the code before the update did.
		$session = $this->session( $member, $member_token );
		unset( $session['bb_switched_from_id'], $session['bb_switched_from_session_hash'] );
		$session['switched_from_id']      = $admin;
		$session['switched_from_session'] = $admin_token;
		$sessions = get_user_meta( $member, 'session_tokens', true );
		$sessions[ hash( 'sha256', $member_token ) ] = $session;
		$this->store_legacy_sessions( $member, $sessions );

		$this->assertTrue( bboss_member_switching_verify_switched_session( $admin, $admin_token ) );
		$this->assertFalse( bboss_member_switching_verify_switched_session( $admin, 'wrong-token' ) );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ), 'The legacy session is gone after one switch back.' );
	}

	/**
	 * A custom session manager that stores no switch data does not block switch back.
	 */
	public function test_session_without_switch_keys_does_not_block_switch_back() {
		add_filter( 'session_token_manager', array( $this, 'session_manager_without_extra_data' ) );

		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$this->assertArrayNotHasKey( 'bb_switched_from_id', $this->session( $member, $member_token ), 'The manager drops the switch data.' );
		$this->assertTrue( bboss_member_switching_verify_switched_session( $admin, $admin_token ) );

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
	}

	/**
	 * With the default session manager, which always stores the switch data, a logged-in session
	 * without that data is refused at switch back and the switch ends with a login prompt. A
	 * logged-in user with no session token has no session to leave, so the cookies decide.
	 */
	public function test_switch_back_refused_for_session_without_switch_data_with_default_manager() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->login( $member );
		$this->set_switching_cookies( $admin, $admin_token );

		$this->assertFalse( bboss_member_switching_verify_switched_session( $admin, $admin_token ) );

		// No session token for the current user at all.
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		$this->assertSame( '', wp_get_session_token() );
		$this->assertTrue( bboss_member_switching_verify_switched_session( $admin, $admin_token ) );

		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $member, time() + DAY_IN_SECONDS, 'logged_in', $member_token );

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * The switched session is destroyed elsewhere while switched (the member logs out everywhere,
	 * changes the password, or the session expires): the browser is logged out but still holds
	 * the switching cookies. The login screen offers switch back, and it returns the original
	 * user with their original session, as nobody's session is being left.
	 */
	public function test_logged_out_switch_back_with_valid_switching_cookies_returns_original_user() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		WP_Session_Tokens::get_instance( $member )->destroy_all();

		// The next request: the stale logged_in cookie no longer validates.
		wp_set_current_user( 0 );
		$this->assertFalse( is_user_logged_in() );

		$this->assertFalse( bboss_member_switching_is_orphaned_switch(), 'Nobody is logged in, so nothing is ended.' );
		$message = BBoss_Core_Members_Switching::get_instance()->filter_login_message( '' );
		$this->assertStringContainsString( 'bp_member_switching_switch_on', $message );

		$result = $this->run_switch_back( $admin );

		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertTrue( $this->session_exists( $admin, $admin_token ), 'The original session survives.' );
		$this->assertSame( $admin_token, $this->last_login['token'], 'Switch back reuses the original session.' );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * A logged-out visitor without switching cookies, or with forged ones, can't switch back.
	 */
	public function test_logged_out_switch_back_without_valid_switching_cookies_is_refused() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );

		wp_set_current_user( 0 );

		$result = $this->run_switch_back( $admin );
		$this->assertStringStartsWith( 'die:', $result );
		$this->assertSame( 0, get_current_user_id() );

		// Forged: a token that is no session of the admin.
		$this->set_switching_cookies( $admin, 'forged-token' );
		$result = $this->run_switch_back( $admin );
		$this->assertStringStartsWith( 'die:', $result );
		$this->assertSame( 0, get_current_user_id() );

		// Forged: a cookie with a broken signature for a real session.
		$admin_token = WP_Session_Tokens::get_instance( $admin )->create( time() + DAY_IN_SECONDS );
		$this->set_switching_cookies( $admin, $admin_token );
		$_COOKIE[ BBOSS_MEMBER_SWITCHING_COOKIE ]         = str_replace( '|', '|x', $_COOKIE[ BBOSS_MEMBER_SWITCHING_COOKIE ] );
		$_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] = $_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] . 'x';
		$result = $this->run_switch_back( $admin );
		$this->assertStringStartsWith( 'die:', $result );
		$this->assertSame( 0, get_current_user_id() );
	}

	/**
	 * An original user who had no session token on the switch request (for example signed in by
	 * a custom authentication method) can switch back: no hash of an empty token is stored, and
	 * the switched session is accepted because the original session can't be checked.
	 */
	public function test_switch_back_works_when_original_user_had_no_session_token() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		wp_set_current_user( $admin );
		$this->assertSame( '', wp_get_session_token() );

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		$scheme   = BBoss_Core_Members_Switching::secure_auth_cookie() ? 'secure_auth' : 'auth';
		$original = array_values( wp_list_filter( $this->generated_cookies, array( 'user_id' => $admin, 'scheme' => $scheme ) ) );
		$this->assertCount( 1, $original, 'A switching auth cookie is generated for the original user.' );
		$this->assertNotEmpty( $original[0]['token'] );

		$member_token = $this->last_login['token'];
		$session      = $this->session( $member, $member_token );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertArrayNotHasKey( 'bb_switched_from_session_hash', $session, 'No hash of an empty token is stored.' );

		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];
		$this->set_switching_cookies( $admin, $original[0]['token'] );

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );
	}

	/**
	 * A stored hash that is empty can't be checked, the same as a missing one.
	 */
	public function test_empty_stored_hash_is_treated_as_unchecked() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$sessions = get_user_meta( $member, 'session_tokens', true );
		$sessions[ hash( 'sha256', $member_token ) ]['bb_switched_from_session_hash'] = '';
		update_user_meta( $member, 'session_tokens', $sessions );

		$this->assertTrue( bboss_member_switching_verify_switched_session( $admin, $admin_token ) );
		$this->assertFalse( bboss_member_switching_verify_switched_session( $admin + 1000, $admin_token ), 'The original user ID is still checked.' );
	}

	/**
	 * A chained switch keeps pointing at the original user and ends the intermediate session.
	 */
	public function test_chained_switch_points_at_original_user_and_ends_intermediate_session() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$token1      = $this->switch_to( $member1, $admin, $admin_token );

		// Second switch without the helper, so the switching cookies the code leaves are checked.
		$switching_cookies = array();
		foreach ( array( BBOSS_MEMBER_SWITCHING_COOKIE, BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ) as $name ) {
			$switching_cookies[ $name ] = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
		}

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member2 ) );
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
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertSame( bboss_member_switching_hash_token( $admin_token ), $session['bb_switched_from_session_hash'] );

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
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		// The stale list is dropped from the request, so the new one starts with the current user.
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );

		$original = wp_list_filter( $this->generated_cookies, array( 'user_id' => $admin ) );
		$this->assertNotEmpty( $original, 'Switching cookies are generated for the current user.' );
		foreach ( $original as $generated ) {
			$this->assertSame( $admin_token, $generated['token'] );
		}
		$this->assertEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $gone ) ) );

		$this->assertTrue( $this->session_exists( $admin, $admin_token ), 'The current user\'s session is kept.' );

		$session = $this->session( $member, $this->last_login['token'] );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertSame( bboss_member_switching_hash_token( $admin_token ), $session['bb_switched_from_session_hash'] );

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
		$this->assertSame( $admin1, BBoss_Core_Members_Switching::get_old_user()->ID, 'The foreign switching cookies are valid.' );

		$this->last_login = array();
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member ) );

		$this->assertTrue( $this->session_exists( $admin2, $admin2_token ), 'The normal session is not ended.' );
		$this->assertTrue( $this->session_exists( $admin1, $admin1_token ) );

		$session = $this->session( $member, $this->last_login['token'] );
		$this->assertSame( $admin2, $session['bb_switched_from_id'] );
		$this->assertSame( bboss_member_switching_hash_token( $admin2_token ), $session['bb_switched_from_session_hash'] );
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );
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
		$this->assertArrayNotHasKey( 'bb_switched_from_id', $session1, 'The manager drops the switch data.' );

		$switching_cookies = array();
		foreach ( array( BBOSS_MEMBER_SWITCHING_COOKIE, BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ) as $name ) {
			$switching_cookies[ $name ] = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
		}

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member2 ) );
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
		$this->assertSame( $admin2, $this->session( $member, $admin2_token )['bb_switched_from_id'] );

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $other ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		$this->assertTrue( $this->session_exists( $member, $admin2_token ), 'The session is not ended.' );
		$this->assertEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $admin1 ) ) );
		$this->assertNotEmpty( wp_list_filter( $this->generated_cookies, array( 'user_id' => $member ) ), 'A new list starts from the current user.' );

		$session = $this->session( $other, $this->last_login['token'] );
		$this->assertSame( $member, $session['bb_switched_from_id'] );
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_COOKIE, $_COOKIE );
		$this->assertArrayNotHasKey( BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, $_COOKIE );
	}

	/**
	 * Ways a session switched by the code before the update can be stored.
	 *
	 * @return array[]
	 */
	public function data_legacy_session_storage() {
		return array(
			'plain token, never rewritten' => array( true ),
			'rewritten on a later write'   => array( false ),
		);
	}

	/**
	 * A chained switch from a session created before the update (admin -> A -> B, where B's
	 * session names A as the original user) can't be checked: the switching cookies keep
	 * pointing at the admin, B's session is kept, and switching back returns to the admin.
	 *
	 * @dataProvider data_legacy_session_storage
	 *
	 * @param bool $plain Whether the legacy session still holds the plain token.
	 */
	public function test_chained_switch_from_legacy_session_keeps_original_user( $plain ) {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();
		$member3 = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$token1      = $this->switch_to( $member1, $admin, $admin_token );

		// The code before the update chained member1 -> member2 like this.
		$token2   = $this->login( $member2 );
		$sessions = get_user_meta( $member2, 'session_tokens', true );

		$sessions[ hash( 'sha256', $token2 ) ]['switched_from_id']      = $member1;
		$sessions[ hash( 'sha256', $token2 ) ]['switched_from_session'] = $token1;

		if ( $plain ) {
			$this->store_legacy_sessions( $member2, $sessions );
		} else {
			update_user_meta( $member2, 'session_tokens', $sessions );
		}
		$this->set_switching_cookies( $admin, $admin_token );

		$switching_cookies = array();
		foreach ( array( BBOSS_MEMBER_SWITCHING_COOKIE, BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ) as $name ) {
			$switching_cookies[ $name ] = isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null;
		}

		$this->generated_cookies = array();
		$this->last_login        = array();
		add_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10, 5 );
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member3 ) );
		remove_filter( 'auth_cookie', array( $this, 'capture_generated_cookie' ), 10 );

		foreach ( $switching_cookies as $name => $value ) {
			$this->assertSame( $value, isset( $_COOKIE[ $name ] ) ? $_COOKIE[ $name ] : null, "{$name} still points at the original user." );
		}
		$this->assertNotEmpty( $this->generated_cookies );
		foreach ( $this->generated_cookies as $generated ) {
			$this->assertSame( $member3, $generated['user_id'], 'No switching cookie is generated for the intermediate user.' );
		}

		$this->assertTrue( $this->session_exists( $member2, $token2 ), 'A session that can\'t be checked is not ended.' );

		$token3  = $this->last_login['token'];
		$session = $this->session( $member3, $token3 );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertSame( bboss_member_switching_hash_token( $admin_token ), $session['bb_switched_from_session_hash'] );

		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->last_login['cookie'];

		$result = $this->run_switch_back( $admin );
		$this->assertStringContainsString( 'switched_back=true', $result );
		$this->assertSame( $admin, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member3, $token3 ) );
	}

	/**
	 * Every write of a user's sessions replaces a plain token left by the code before the update
	 * with the keyed hash, so values written after the upgrade batch passed are cleaned up too.
	 * Sessions without that key are written unchanged.
	 */
	public function test_session_tokens_write_replaces_legacy_plain_token() {
		$user_id = self::factory()->user->create();
		$legacy  = hash( 'sha256', 'member-token' );
		$own     = hash( 'sha256', 'own-token' );
		$normal  = array(
			'expiration' => time() + DAY_IN_SECONDS,
			'login'      => time(),
		);

		update_user_meta(
			$user_id,
			'session_tokens',
			array(
				$legacy => array(
					'expiration'            => time() + DAY_IN_SECONDS,
					'switched_from_id'      => 1,
					'switched_from_session' => 'admin-plain-token',
				),
				$own    => $normal,
			)
		);

		$this->assertStringNotContainsString( 'admin-plain-token', $this->raw_sessions( $user_id ) );

		$sessions = get_user_meta( $user_id, 'session_tokens', true );
		$this->assertArrayNotHasKey( 'switched_from_session', $sessions[ $legacy ] );
		$this->assertSame( bboss_member_switching_hash_token( 'admin-plain-token' ), $sessions[ $legacy ]['bb_switched_from_session_hash'] );
		$this->assertSame( 1, $sessions[ $legacy ]['bb_switched_from_id'] );
		$this->assertTrue( $sessions[ $legacy ]['bb_switched_from_legacy'] );
		$this->assertSame( $normal, $sessions[ $own ] );
	}

	/**
	 * A login (a new session for the user) after the upgrade batch has passed, or after a server
	 * still on the old code wrote a plain token, removes the plain token from the stored row.
	 */
	public function test_new_session_replaces_legacy_plain_token_written_later() {
		$user_id = self::factory()->user->create();

		$this->store_legacy_sessions(
			$user_id,
			array(
				hash( 'sha256', 'member-token' ) => array(
					'expiration'            => time() + DAY_IN_SECONDS,
					'switched_from_id'      => 1,
					'switched_from_session' => 'admin-plain-token',
				),
			)
		);
		$this->assertStringContainsString( 'admin-plain-token', $this->raw_sessions( $user_id ) );

		$token = WP_Session_Tokens::get_instance( $user_id )->create( time() + DAY_IN_SECONDS );

		$this->assertStringNotContainsString( 'admin-plain-token', $this->raw_sessions( $user_id ) );
		$this->assertTrue( $this->session_exists( $user_id, $token ) );
		$this->assertSame( bboss_member_switching_hash_token( 'admin-plain-token' ), $this->session( $user_id, 'member-token' )['bb_switched_from_session_hash'] );
	}

	/**
	 * When the original sessions are destroyed, the switched session is logged out with a login prompt.
	 */
	public function test_orphaned_switch_is_logged_out_with_login_prompt() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		WP_Session_Tokens::get_instance( $admin )->destroy_all();

		$this->assertFalse( BBoss_Core_Members_Switching::get_old_user() );
		$this->assertTrue( bboss_member_switching_is_orphaned_switch() );

		add_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );

		// Not on AJAX requests.
		add_filter( 'wp_doing_ajax', '__return_true' );
		$result = '';
		try {
			bboss_member_switching_maybe_end_orphaned_switch();
		} catch ( Exception $e ) {
			$result = $e->getMessage();
		}
		$this->assertSame( '', $result );
		$this->assertSame( $member, get_current_user_id() );
		$this->assertTrue( $this->session_exists( $member, $member_token ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$result = '';
		try {
			bboss_member_switching_maybe_end_orphaned_switch();
		} catch ( Exception $e ) {
			$result = $e->getMessage();
		}

		$this->assertStringContainsString( 'wp-login.php', $result );
		$this->assertStringContainsString( 'bb_switch_ended=1', $result );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertFalse( $this->session_exists( $member, $member_token ) );

		$this->assertTrue( has_action( 'template_redirect', 'bboss_member_switching_maybe_end_orphaned_switch' ) > 0 );
		$this->assertTrue( has_action( 'login_init', 'bboss_member_switching_maybe_end_orphaned_switch' ) > 0 );
	}

	/**
	 * After the original session has ended, the switch-back URL asks to log in instead of "Could not switch users."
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
	 * A session that was not created by switching is never logged out as an orphaned switch.
	 */
	public function test_not_orphaned_without_switched_session() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token = $this->login( $admin );
		$this->login( $member );
		$this->set_switching_cookies( $admin, $admin_token );
		WP_Session_Tokens::get_instance( $admin )->destroy_all();

		$this->assertFalse( bboss_member_switching_is_orphaned_switch() );

		// Cookie naming the current user.
		$member_token = $this->login( $member );
		$this->set_switching_cookies( $member, 'gone' );
		$this->assertFalse( bboss_member_switching_is_orphaned_switch() );
		unset( $member_token );
	}

	/**
	 * The login screen asks to log in again after a switched session was ended.
	 */
	public function test_login_message_after_switch_ended() {
		wp_set_current_user( 0 );
		$_GET['bb_switch_ended'] = '1';

		$switching = BBoss_Core_Members_Switching::get_instance();
		$message   = $switching->filter_login_message( '' );

		$this->assertStringContainsString( 'bp_member_switching_session_ended', $message );
		$this->assertStringContainsString( 'Please log in again.', $message );
	}

	/**
	 * Logging in while switched ends the switched session and the original session.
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
	 * Logging out while switched ends the original session too.
	 */
	public function test_logout_while_switched_ends_original_session() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		wp_logout();

		$this->assertFalse( $this->session_exists( $member, $member_token ) );
		$this->assertFalse( $this->session_exists( $admin, $admin_token ) );
		$this->assertSame( 10, has_action( 'wp_logout', 'bboss_member_switching_clear_olduser_cookie' ) );
	}

	/**
	 * On login, only a switched session of the previous logged-in cookie is ended.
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
	 * Logging in without switching cookies leaves other sessions alone.
	 */
	public function test_login_without_switching_cookies_keeps_sessions() {
		$admin       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$admin_token = $this->login( $admin );

		do_action( 'wp_login', get_userdata( $admin )->user_login, get_userdata( $admin ) );

		$this->assertTrue( $this->session_exists( $admin, $admin_token ) );
	}

	/**
	 * The upgrade batch replaces stored plain values with the keyed hash.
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
		$this->store_legacy_sessions( $legacy, $legacy_sessions );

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

		bboss_member_switching_session_hash_batch( 0, 100 );

		$sessions = get_user_meta( $legacy, 'session_tokens', true );
		$session  = $sessions[ hash( 'sha256', 'member-token' ) ];

		$this->assertArrayNotHasKey( 'switched_from_session', $session );
		$this->assertSame( bboss_member_switching_hash_token( 'admin-plain-token' ), $session['bb_switched_from_session_hash'] );
		$this->assertSame( 1, $session['bb_switched_from_id'] );
		$this->assertTrue( $session['bb_switched_from_legacy'], 'The session stays marked as created before the update.' );
		$this->assertSame( $legacy_sessions[ hash( 'sha256', 'own-token' ) ], $sessions[ hash( 'sha256', 'own-token' ) ] );
		$this->assertStringNotContainsString( 'admin-plain-token', serialize( $sessions ) );

		$this->assertSame( $plain_sessions, get_user_meta( $plain, 'session_tokens', true ) );

		// Idempotent.
		bboss_member_switching_session_hash_batch( 0, 100 );
		$this->assertSame( $sessions, get_user_meta( $legacy, 'session_tokens', true ) );
	}

	/**
	 * A full batch queues the next batch after the last handled row.
	 */
	public function test_upgrade_batch_queues_next_batch() {
		global $wpdb, $bboss_bb_background_updater;

		if ( empty( $bboss_bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		$table = $bboss_bb_background_updater::$table_name;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore

		$users = self::factory()->user->create_many( 2 );
		foreach ( $users as $user_id ) {
			$this->store_legacy_sessions(
				$user_id,
				array(
					hash( 'sha256', 't' . $user_id ) => array(
						'expiration'            => time() + DAY_IN_SECONDS,
						'switched_from_id'      => 1,
						'switched_from_session' => 'plain-' . $user_id,
					),
				)
			);
		}

		bboss_member_switching_session_hash_batch( 0, 1 );

		$data = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		$this->assertCount( 1, $data );

		$job = maybe_unserialize( $data[0] );
		$this->assertSame( 'bb_member_switching_session_hash_batch', $job['callback'] );
		$this->assertGreaterThan( 0, $job['args'][0] );

		// Run the queued batch: the second user is handled, nothing more is queued.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		bboss_member_switching_session_hash_batch( $job['args'][0], 1 );

		foreach ( $users as $user_id ) {
			$this->assertStringNotContainsString( 'plain-' . $user_id, serialize( get_user_meta( $user_id, 'session_tokens', true ) ) );
		}

		// Nothing left to do: no further batch is queued.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
		bboss_member_switching_session_hash_batch( 0, 1 );
		$this->assertSame( '0', (string) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ) ); // phpcs:ignore
	}

	/**
	 * A row another request changes between the batch's read and write is not overwritten.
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
		$this->store_legacy_sessions( $user_id, $initial );

		// In between: the other session logs out and a new session logs in.
		$changed = $initial;
		unset( $changed[ $other ] );
		$changed[ $added ] = array(
			'expiration' => time() + DAY_IN_SECONDS,
			'login'      => time(),
		);
		$this->change_row = array( $user_id, $changed );
		add_filter( 'salt', array( $this, 'change_row_once' ), 10 );

		bboss_member_switching_session_hash_batch( 0, 100 );

		remove_filter( 'salt', array( $this, 'change_row_once' ), 10 );
		$this->assertNull( $this->change_row, 'The row was changed between read and write.' );

		$sessions = get_user_meta( $user_id, 'session_tokens', true );

		$this->assertArrayNotHasKey( $other, $sessions, 'The destroyed session stays destroyed.' );
		$this->assertArrayHasKey( $added, $sessions, 'The new session is kept.' );
		$this->assertArrayNotHasKey( 'switched_from_session', $sessions[ $legacy ] );
		$this->assertSame( bboss_member_switching_hash_token( 'admin-plain-token' ), $sessions[ $legacy ]['bb_switched_from_session_hash'] );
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
		$this->store_legacy_sessions( $user_id, $initial );

		// In between: the stored value changes only in letter case.
		$changed = $initial;
		$changed[ $legacy ]['switched_from_session'] = 'ADMIN-PLAIN-TOKEN';
		$this->change_row = array( $user_id, $changed );
		add_filter( 'salt', array( $this, 'change_row_once' ), 10 );

		bboss_member_switching_session_hash_batch( 0, 100 );

		remove_filter( 'salt', array( $this, 'change_row_once' ), 10 );
		$this->assertNull( $this->change_row, 'The row was changed between read and write.' );

		$sessions = get_user_meta( $user_id, 'session_tokens', true );

		$this->assertArrayNotHasKey( 'switched_from_session', $sessions[ $legacy ] );
		$this->assertSame( bboss_member_switching_hash_token( 'ADMIN-PLAIN-TOKEN' ), $sessions[ $legacy ]['bb_switched_from_session_hash'], 'The value written is built from the changed row.' );
	}

	/**
	 * A row that could not be written is tried again once by the next batch, then skipped.
	 */
	public function test_upgrade_batch_retries_unwritten_row_once() {
		global $wpdb, $bboss_bb_background_updater;

		if ( empty( $bboss_bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		$table = $bboss_bb_background_updater::$table_name;
		$jobs  = function () use ( $wpdb, $table ) {
			$data = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_member_switching_session_hash' ) ); // phpcs:ignore

			return array_map( 'maybe_unserialize', $data );
		};
		$jobs();

		$user_id = self::factory()->user->create();
		$this->store_legacy_sessions(
			$user_id,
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
		bboss_member_switching_session_hash_batch( $meta_id - 2, 100 );
		$queued = $jobs();
		$this->assertCount( 1, $queued );
		$this->assertSame( $meta_id - 1, $queued[0]['args'][0] );

		// The retry fails too: the batch moves on and queues nothing more.
		bboss_member_switching_session_hash_batch( $queued[0]['args'][0], 100 );
		$this->assertCount( 0, $jobs() );

		remove_filter( 'query', array( $this, 'fail_session_hash_writes' ), 10 );

		bboss_member_switching_session_hash_batch( $meta_id - 1, 100 );
		$this->assertStringNotContainsString( 'plain-token', serialize( get_user_meta( $user_id, 'session_tokens', true ) ) );
	}

	/**
	 * Run the switch-to request handler as the current user.
	 *
	 * @return string The redirect URL.
	 */
	protected function run_switch_to( $member_id ) {
		$_REQUEST['action']   = 'switch_to_user';
		$_REQUEST['user_id']  = $member_id;
		$_REQUEST['_wpnonce'] = wp_create_nonce( "switch_to_user_{$member_id}" );

		add_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );

		try {
			BBoss_Core_Members_Switching::get_instance()->action_init();
		} catch ( WPDieException $e ) {
			return 'die:' . $e->getMessage();
		} catch ( Exception $e ) {
			return $e->getMessage();
		} finally {
			unset( $_REQUEST['user_id'] );
		}

		return '';
	}

	/**
	 * The switched session and its cookie expire with the switching cookies, with and without remember me,
	 * so the browser is never left logged in as the member without a way to switch back.
	 */
	public function test_switched_session_expires_with_switching_cookies() {
		foreach ( array( false, true ) as $remember ) {
			foreach ( $this->cookie_names as $name ) {
				unset( $_COOKIE[ $name ] );
			}

			$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
			$member = self::factory()->user->create();

			if ( is_multisite() ) {
				// Editing another user, which switching needs, is for super admins on multisite.
				grant_super_admin( $admin );
			}

			$this->login( $admin, $remember );

			add_filter( 'auth_cookie', array( $this, 'capture_switching_cookie_expiration' ), 10, 5 );
			$this->last_login = array();
			$result           = $this->run_switch_to( $member );

			$this->assertStringContainsString( 'user_switched=true', $result );
			$this->assertSame( $member, (int) $this->last_login['user_id'] );
			$this->assertGreaterThan( time(), $this->switching_cookie_expiration );
			$this->assertLessThanOrEqual( time() + 2 * DAY_IN_SECONDS, $this->switching_cookie_expiration );

			$session = $this->session( $member, $this->last_login['token'] );
			$this->assertLessThanOrEqual( $this->switching_cookie_expiration, $session['expiration'], 'The switched session ends with the switching cookies.' );
			$this->assertLessThanOrEqual( $this->switching_cookie_expiration, $this->last_login['expiration'], 'The switched cookie ends with the switching cookies.' );
			$this->assertGreaterThanOrEqual( $this->switching_cookie_expiration - 5, $session['expiration'] );

			if ( is_multisite() ) {
				revoke_super_admin( $admin );
			}
		}
	}

	/**
	 * A shorter session length set by the site is kept; the switching cookies only cap it.
	 */
	public function test_switched_session_keeps_shorter_site_session_length() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token = $this->login( $admin, true );

		$short = static function () {
			return HOUR_IN_SECONDS;
		};
		add_filter( 'auth_cookie_expiration', $short );
		$member_token = $this->switch_to( $member, $admin, $admin_token, true );
		remove_filter( 'auth_cookie_expiration', $short );

		$this->assertLessThanOrEqual( time() + HOUR_IN_SECONDS, $this->session( $member, $member_token )['expiration'] );
	}

	/**
	 * A chained switch keeps the switching cookies of the first switch, so the new switched session
	 * expires with those cookies, not 48 hours or 14 days from now.
	 */
	public function test_chained_switch_session_expires_with_existing_switching_cookies() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();

		$admin_token = $this->login( $admin, true );
		$this->switch_to( $member1, $admin, $admin_token, true );

		// The switching cookies of the first switch expire in 12 hours.
		$expiration = time() + 12 * HOUR_IN_SECONDS;
		$secure     = BBoss_Core_Members_Switching::secure_auth_cookie();
		$_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] = wp_generate_auth_cookie( $admin, $expiration, 'logged_in', $admin_token );
		$_COOKIE[ $secure ? BBOSS_MEMBER_SWITCHING_SECURE_COOKIE : BBOSS_MEMBER_SWITCHING_COOKIE ] = wp_json_encode( array( wp_generate_auth_cookie( $admin, $expiration, $secure ? 'secure_auth' : 'auth', $admin_token ) ) );

		$this->last_login = array();
		$this->assertInstanceOf( 'WP_User', bboss_member_switch_to( $member2, true ) );

		$session = $this->session( $member2, $this->last_login['token'] );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertLessThanOrEqual( $expiration, $session['expiration'] );
		$this->assertLessThanOrEqual( $expiration, $this->last_login['expiration'] );
	}

	/**
	 * Switching to another member keeps remember me from the original user's session.
	 */
	public function test_chained_switch_keeps_remember_me_of_original_session() {
		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member1 = self::factory()->user->create();
		$member2 = self::factory()->user->create();

		$admin_token = $this->login( $admin, true );
		$this->switch_to( $member1, $admin, $admin_token, true );

		$this->assertFalse( BBoss_Core_Members_Switching::remember(), 'The capped switched cookie does not look remembered.' );
		$this->assertTrue( BBoss_Core_Members_Switching::remember_original() );
	}

	/**
	 * Switching stores only its own keys, never the keys the User Switching plugin uses.
	 */
	public function test_switch_stores_only_namespaced_keys() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$session = $this->session( $member, $member_token );
		$this->assertArrayNotHasKey( 'switched_from_id', $session );
		$this->assertArrayNotHasKey( 'switched_from_session', $session );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
	}

	/**
	 * Without the User Switching plugin, it is reported as inactive.
	 */
	public function test_user_switching_plugin_detection() {
		$this->assertSame( class_exists( 'user_switching' ), bboss_member_switching_user_switching_plugin_active() );

		add_filter( 'bb_member_switching_user_switching_plugin_active', '__return_true' );
		$this->assertTrue( bboss_member_switching_user_switching_plugin_active() );
	}

	/**
	 * While the User Switching plugin is active, sessions holding its keys are written unchanged.
	 */
	public function test_session_write_leaves_user_switching_plugin_sessions_alone() {
		add_filter( 'bb_member_switching_user_switching_plugin_active', '__return_true' );

		$user_id  = self::factory()->user->create();
		$verifier = hash( 'sha256', 'member-token' );
		$sessions = array(
			$verifier => array(
				'expiration'            => time() + DAY_IN_SECONDS,
				'switched_from_id'      => 1,
				'switched_from_session' => 'plugin-plain-token',
			),
		);

		update_user_meta( $user_id, 'session_tokens', $sessions );

		$this->assertSame( $sessions, get_user_meta( $user_id, 'session_tokens', true ) );
		$this->assertStringContainsString( 'plugin-plain-token', $this->raw_sessions( $user_id ) );
	}

	/**
	 * While the User Switching plugin is active, the upgrade batch scans and changes nothing.
	 */
	public function test_upgrade_batch_leaves_user_switching_plugin_sessions_alone() {
		global $bboss_bb_background_updater;

		$user_id = self::factory()->user->create();
		$this->store_legacy_sessions(
			$user_id,
			array(
				hash( 'sha256', 'member-token' ) => array(
					'expiration'            => time() + DAY_IN_SECONDS,
					'switched_from_id'      => 1,
					'switched_from_session' => 'plugin-plain-token',
				),
			)
		);
		$before = $this->raw_sessions( $user_id );

		add_filter( 'bb_member_switching_user_switching_plugin_active', '__return_true' );
		bboss_member_switching_session_hash_batch( 0, 100 );

		$this->assertSame( $before, $this->raw_sessions( $user_id ) );
	}

	/**
	 * A legacy session rewritten on write moves to the namespaced keys and keeps switching back once.
	 */
	public function test_rewritten_legacy_session_switches_back_once() {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();

		$admin_token  = $this->login( $admin );
		$member_token = $this->switch_to( $member, $admin, $admin_token );

		$sessions = get_user_meta( $member, 'session_tokens', true );
		$verifier = hash( 'sha256', $member_token );
		unset( $sessions[ $verifier ]['bb_switched_from_id'], $sessions[ $verifier ]['bb_switched_from_session_hash'] );
		$sessions[ $verifier ]['switched_from_id']      = $admin;
		$sessions[ $verifier ]['switched_from_session'] = $admin_token;
		update_user_meta( $member, 'session_tokens', $sessions );

		$session = $this->session( $member, $member_token );
		$this->assertArrayNotHasKey( 'switched_from_id', $session );
		$this->assertArrayNotHasKey( 'switched_from_session', $session );
		$this->assertSame( $admin, $session['bb_switched_from_id'] );
		$this->assertTrue( $session['bb_switched_from_legacy'] );

		$this->assertStringContainsString( 'switched_back=true', $this->run_switch_back( $admin ) );
		$this->assertSame( $admin, get_current_user_id() );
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
