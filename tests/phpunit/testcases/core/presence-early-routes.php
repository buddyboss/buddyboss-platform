<?php
/**
 * The early presence endpoints end to end (PROD-10923): the presence API mu-plugin route and the
 * native presence file.
 *
 * Both answer and end the request themselves. The tests drive the same entry points
 * (bb_prepare_presence_mu() and bb_native_presence_render(), which the native file calls) through
 * a subclass whose bb_send_presence_response() hands the answer back instead of exiting.
 *
 * @group core
 * @group presence
 */

if ( ! class_exists( 'BB_Tests_Presence_Answer' ) ) {
	/**
	 * Answer that an early presence endpoint sent.
	 */
	class BB_Tests_Presence_Answer extends Exception {

		/**
		 * HTTP status.
		 *
		 * @var int
		 */
		public $status;

		/**
		 * Headers by name.
		 *
		 * @var array
		 */
		public $headers;

		/**
		 * Body data.
		 *
		 * @var mixed
		 */
		public $body;

		/**
		 * Constructor.
		 *
		 * @param int   $status  HTTP status.
		 * @param array $headers Headers by name.
		 * @param mixed $body    Body data.
		 */
		public function __construct( $status, $headers, $body ) {
			parent::__construct( 'Presence answer ' . $status );
			$this->status  = (int) $status;
			$this->headers = (array) $headers;
			$this->body    = $body;
		}
	}
}

if ( ! class_exists( 'BB_Tests_Presence_Endpoint' ) && class_exists( 'BB_Presence' ) ) {
	/**
	 * BB_Presence that returns its answer instead of sending it and exiting.
	 */
	class BB_Tests_Presence_Endpoint extends BB_Presence {

		/**
		 * Hand the answer back to the test.
		 *
		 * @param int   $status  HTTP status.
		 * @param array $headers Headers by name.
		 * @param mixed $body    Body data.
		 *
		 * @throws BB_Tests_Presence_Answer Always.
		 */
		protected function bb_send_presence_response( $status, $headers, $body ) {
			throw new BB_Tests_Presence_Answer( $status, $headers, $body );
		}
	}
}

class BB_Tests_Core_Presence_Early_Routes extends BP_UnitTestCase {

	/**
	 * App JWT secret used by the tests.
	 *
	 * @var string
	 */
	protected $secret = 'bb-presence-early-secret';

	/**
	 * Saved superglobals.
	 *
	 * @var array
	 */
	protected $saved = array();

	public function set_up() {
		parent::set_up();

		$this->saved = array( $_COOKIE, $_SERVER, $_POST, $_GET );

		BB_Presence::$is_switched_user = false;
		update_option( 'bbapp_jwt_secret', $this->secret );
		add_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );

		unset( $_SERVER['HTTP_ACCESSTOKEN'], $_SERVER['HTTP_X_WP_NONCE'], $_GET['bypass'] );
		$_COOKIE = array();
		$_POST   = array();
	}

	public function tear_down() {
		list( $_COOKIE, $_SERVER, $_POST, $_GET ) = $this->saved;
		BB_Presence::$is_switched_user           = false;
		delete_option( 'bbapp_jwt_secret' );
		wp_set_current_user( 0 );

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
	 * A fresh endpoint, as each presence request is a new PHP process.
	 *
	 * @return BB_Tests_Presence_Endpoint
	 */
	protected function endpoint() {
		return new BB_Tests_Presence_Endpoint();
	}

	/**
	 * Run an entry point and return the answer it sent, or null when it sent none.
	 *
	 * @param callable $callback Entry point.
	 *
	 * @return BB_Tests_Presence_Answer|null
	 */
	protected function answer( $callback ) {
		try {
			call_user_func( $callback );
		} catch ( BB_Tests_Presence_Answer $answer ) {
			return $answer;
		}

		return null;
	}

	/**
	 * A POST to the presence REST route, as the browser polls it in REST mode.
	 *
	 * @param array $ids Member IDs.
	 */
	protected function post_to_route( $ids ) {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['REQUEST_URI']    = wp_parse_url( home_url( '/' ), PHP_URL_PATH ) . 'wp-json/buddyboss/v1/members/presence';
		$_POST['ids']              = $ids;
	}

	/**
	 * A POST to the native presence file.
	 *
	 * @param array $ids Member IDs.
	 */
	protected function post_to_native_file( $ids ) {
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_SERVER['REQUEST_URI']    = '/wp-content/plugins/buddyboss-platform/bp-core/bb-core-native-presence.php';
		$_POST['ids']              = $ids;
	}

	/**
	 * A real logged_in cookie value backed by a session token.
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

	/**
	 * Send a valid login cookie, and the member's REST nonce unless told not to.
	 *
	 * @param int  $user_id    Member.
	 * @param bool $with_nonce Whether to send the nonce.
	 */
	protected function send_cookie( $user_id, $with_nonce = true ) {
		$_COOKIE[ LOGGED_IN_COOKIE ] = $this->make_logged_in_cookie( $user_id );

		if ( $with_nonce ) {
			wp_set_current_user( $user_id );
			$_SERVER['HTTP_X_WP_NONCE'] = wp_create_nonce( 'wp_rest' );
		}
		wp_set_current_user( 0 );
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
	 * An app access token signed like the app signs it.
	 *
	 * @param int    $user_id Token user.
	 * @param string $jti     Token ID.
	 * @param array  $claims  Claims to add or replace.
	 *
	 * @return string
	 */
	protected function make_jwt( $user_id, $jti, $claims = array() ) {
		update_user_meta( $user_id, '_bbapp_jwt_jti', array( $jti => array() ) );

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

		return $header . '.' . $payload . '.' . $this->b64url( hash_hmac( 'sha256', $header . '.' . $payload, $this->secret, true ) );
	}

	/**
	 * Last activity row of a member.
	 *
	 * @param int $user_id Member.
	 *
	 * @return string|null
	 */
	protected function last_activity_row( $user_id ) {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT date_recorded FROM {$wpdb->base_prefix}bp_activity WHERE component = 'members' AND type = 'last_activity' AND user_id = %d", $user_id ) );
	}

	/**
	 * Both early entry points, for the cases where they answer the same.
	 *
	 * @return array
	 */
	public function entry_points() {
		return array(
			'mu-plugin route' => array( 'mu' ),
			'native file'     => array( 'native' ),
		);
	}

	/**
	 * Send a request to one entry point and return its answer.
	 *
	 * @param string $entry 'mu' or 'native'.
	 * @param array  $ids   Member IDs.
	 *
	 * @return BB_Tests_Presence_Answer|null
	 */
	protected function request( $entry, $ids ) {
		$endpoint = $this->endpoint();

		if ( 'mu' === $entry ) {
			global $wp_filter;

			// The route turns the theme and every plugin off for the rest of its request. Each request
			// is a new PHP process on a site, so put those hooks back for the next request of the test.
			$names = array( 'wp_using_themes', 'option_stylesheet', 'option_template', 'option_active_plugins', 'option_active_sitewide_plugins', 'site_option_active_sitewide_plugins' );
			$saved = array();
			foreach ( $names as $name ) {
				$saved[ $name ] = isset( $wp_filter[ $name ] ) ? clone $wp_filter[ $name ] : null;
			}

			$this->post_to_route( $ids );
			$answer = $this->answer( array( $endpoint, 'bb_prepare_presence_mu' ) );

			foreach ( $saved as $name => $hook ) {
				if ( null === $hook ) {
					unset( $wp_filter[ $name ] );
				} else {
					$wp_filter[ $name ] = $hook; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				}
			}

			return $answer;
		}

		$this->post_to_native_file( $ids );

		return $this->answer( array( $endpoint, 'bb_native_presence_render' ) );
	}

	/**
	 * No cookie, a forged cookie and a genuine cookie without a nonce all get the same 401, and
	 * nothing is written.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_unverified_requests_get_the_same_401( $entry ) {
		$member = self::factory()->user->create();
		bp_update_user_last_activity( $member, '2020-01-01 00:00:00' );

		$answers = array();

		$answers['no cookie'] = $this->request( $entry, array( $member ) );

		$_COOKIE[ LOGGED_IN_COOKIE ] = get_userdata( $member )->user_login . '|9999999999|forged|forged';
		$_SERVER['HTTP_X_WP_NONCE']  = 'forged';
		$answers['forged cookie']    = $this->request( $entry, array( $member ) );

		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$this->send_cookie( $member, false );
		$answers['genuine cookie, no nonce'] = $this->request( $entry, array( $member ) );

		foreach ( $answers as $label => $answer ) {
			$this->assertInstanceOf( 'BB_Tests_Presence_Answer', $answer, $label );
			$this->assertSame( 401, $answer->status, $label );
			$this->assertSame( 'bp_rest_authorization_required', $answer->body['code'], $label );
			$this->assertSame( $answers['no cookie']->body, $answer->body, 'Same body: ' . $label );
		}

		$this->assertSame( '2020-01-01 00:00:00', $this->last_activity_row( $member ), 'Nothing written.' );
	}

	/**
	 * A genuine cookie with its nonce is answered at once: capped, hidden members offline, and
	 * the member's last activity is written.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_verified_member_is_answered_with_the_cap_and_visibility_rules( $entry ) {
		global $wpdb;

		$member = self::factory()->user->create();
		$online = self::factory()->user->create();
		$spam   = self::factory()->user->create();
		bp_update_user_last_activity( $online, gmdate( 'Y-m-d H:i:s' ) );
		bp_update_user_last_activity( $spam, gmdate( 'Y-m-d H:i:s' ) );
		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $spam ) );
		clean_user_cache( $spam );

		bp_update_user_last_activity( $member, '2020-01-01 00:00:00' );
		$this->send_cookie( $member );
		$answer = $this->request( $entry, array_merge( array( $online, $spam ), range( 900000, 900200 ) ) );

		$this->assertSame( 200, $answer->status );
		$this->assertSame( 'hit', $answer->headers['bb-presence-mu-api'] );
		$this->assertCount( 100, $answer->body, 'At most 100 members are answered.' );

		$statuses = wp_list_pluck( $answer->body, 'status', 'id' );
		$this->assertSame( 'online', $statuses[ $online ] );
		$this->assertSame( 'offline', $statuses[ $spam ], 'A spam member is shown offline.' );
		$this->assertNotSame( '2020-01-01 00:00:00', $this->last_activity_row( $member ), 'The member\'s own last activity is written.' );
	}

	/**
	 * Only the IDs that are answered are validated, so a long list costs no more than 100 IDs: an
	 * invalid item after them no longer turns the answer into an error, and one among them still
	 * does. The native file also reads a comma separated list the same way; the mu-plugin route
	 * reads `ids` as an array only.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_only_the_answered_ids_are_validated( $entry ) {
		$member = self::factory()->user->create();
		$ids    = range( 900000, 900199 );
		$this->send_cookie( $member );

		$lists = array( 'array' => array_merge( $ids, array( 'not-an-id' ) ) );
		if ( 'native' === $entry ) {
			$lists['string'] = implode( ',', $ids ) . ',not-an-id';
		}

		foreach ( $lists as $label => $list ) {
			$answer = $this->request( $entry, $list );
			$this->assertSame( 200, $answer->status, $label );
			$this->assertCount( 100, $answer->body, $label );
			$this->assertSame( range( 900000, 900099 ), array_map( 'intval', wp_list_pluck( $answer->body, 'id' ) ), $label );
		}

		$answer = $this->request( $entry, array_merge( array( 900000, 'not-an-id' ), $ids ) );
		$this->assertSame( 400, $answer->status, 'An invalid ID among the answered ones is still refused.' );
		$this->assertSame( 'rest_invalid_param', $answer->body['code'] );
	}

	/**
	 * A genuine cookie with a failing nonce gets 403. Only the mu-plugin route marks it for the full
	 * REST API, which it has behind it.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_failing_nonce_gets_403( $entry ) {
		$member = self::factory()->user->create();
		$this->send_cookie( $member, false );
		$_SERVER['HTTP_X_WP_NONCE'] = 'stale-nonce';

		$answer = $this->request( $entry, array( $member ) );

		$this->assertSame( 403, $answer->status );
		$this->assertSame( 'rest_cookie_invalid_nonce', $answer->body['code'] );
		if ( 'mu' === $entry ) {
			$this->assertTrue( $answer->body['data']['bb_presence_full_route'] );
		} else {
			$this->assertArrayNotHasKey( 'bb_presence_full_route', $answer->body['data'] );
		}
		$this->assertSame( 0, get_current_user_id() );
	}

	/**
	 * A suspended or spam member's own valid session gets the shared 401 before the nonce is read.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_spam_viewer_gets_401( $entry ) {
		global $wpdb;

		$member = self::factory()->user->create();
		bp_update_user_last_activity( $member, '2020-01-01 00:00:00' );
		$this->send_cookie( $member );
		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $member ) );
		clean_user_cache( $member );

		$answer = $this->request( $entry, array( $member ) );

		$this->assertSame( 401, $answer->status );
		$this->assertSame( '2020-01-01 00:00:00', $this->last_activity_row( $member ) );
	}

	/**
	 * A valid app token is answered on both entry points while the app is active, and gets the
	 * shared 401 once it is not.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_app_token_follows_the_app_activation( $entry ) {
		$member                      = self::factory()->user->create();
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $member, 'jti-early-' . $entry );

		$this->assertSame( 200, $this->request( $entry, array( $member ) )->status );

		remove_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );
		$answer = $this->request( $entry, array( $member ) );
		$this->assertSame( 401, $answer->status );
		$this->assertArrayNotHasKey( 'bb_presence_full_route', $answer->body['data'] );
	}

	/**
	 * An app token that is valid except for its issuer: the mu-plugin route leaves it to the full
	 * REST API without answering, and the native file, which has no full route, answers 401 with
	 * the `bb_presence_full_route` marker.
	 */
	public function test_issuer_only_mismatch_is_marked_for_the_full_route() {
		$member = self::factory()->user->create();
		bp_update_user_last_activity( $member, '2020-01-01 00:00:00' );
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $member, 'jti-issuer-route', array( 'iss' => 'https://mapped.example.test:rest-api' ) );

		$this->assertNull( $this->request( 'mu', array( $member ) ), 'The mu-plugin route lets the full REST API answer.' );

		$answer = $this->request( 'native', array( $member ) );
		$this->assertSame( 401, $answer->status );
		$this->assertSame( 'bp_rest_authorization_required', $answer->body['code'] );
		$this->assertTrue( $answer->body['data']['bb_presence_full_route'] );
		$this->assertSame( '2020-01-01 00:00:00', $this->last_activity_row( $member ), 'Nothing written.' );

		// A forged token never gets the marker.
		$_SERVER['HTTP_ACCESSTOKEN'] = substr( $_SERVER['HTTP_ACCESSTOKEN'], 0, -4 ) . 'abcd';
		$answer                      = $this->request( 'native', array( $member ) );
		$this->assertSame( 401, $answer->status );
		$this->assertArrayNotHasKey( 'bb_presence_full_route', $answer->body['data'] );
	}

	/**
	 * The mu-plugin route only answers a POST to the exact route; anything else is left alone.
	 */
	public function test_mu_route_leaves_other_requests_alone() {
		$this->post_to_route( array( 1 ) );
		$_SERVER['REQUEST_METHOD'] = 'GET';

		$this->assertNull( $this->answer( array( $this->endpoint(), 'bb_prepare_presence_mu' ) ) );
	}

	/**
	 * Under web View As (member switching) or app View As, the switched member is answered but no
	 * last activity is written for them. Without a switch, it is.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_view_as_writes_no_last_activity( $entry ) {
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$member = self::factory()->user->create();
		$cookie = defined( 'BP_MEMBER_SWITCHING_OLDUSER_COOKIE' ) ? BP_MEMBER_SWITCHING_OLDUSER_COOKIE : 'buddyboss_user_sw_olduser_' . COOKIEHASH;
		$before = '2020-01-01 00:00:00';
		bp_update_user_last_activity( $member, $before );

		// Web View As: the browser is signed in as the member, the admin is in the old user cookie.
		$this->send_cookie( $member );
		$_COOKIE[ $cookie ] = $this->make_logged_in_cookie( $admin );
		$answer             = $this->request( $entry, array( $member ) );
		$this->assertSame( 200, $answer->status );
		$this->assertSame( $before, $this->last_activity_row( $member ), 'Web View As: nothing written.' );

		// App View As.
		$_COOKIE = array();
		unset( $_SERVER['HTTP_X_WP_NONCE'] );
		$jti                         = 'jti-view-as-' . $entry;
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $admin, $jti );
		update_user_meta( $admin, '_bbapp_jwt_switch_user', array( $jti => $member ) );
		$answer = $this->request( $entry, array( $member ) );
		$this->assertSame( 200, $answer->status );
		$this->assertSame( $before, $this->last_activity_row( $member ), 'App View As: nothing written.' );
		BB_Presence::$is_switched_user = false;

		// The member's own session writes it.
		unset( $_SERVER['HTTP_ACCESSTOKEN'] );
		$this->send_cookie( $member );
		$this->assertSame( 200, $this->request( $entry, array( $member ) )->status );
		$this->assertNotSame( $before, $this->last_activity_row( $member ), 'Own session: written.' );
	}

	/**
	 * A successful answer builds no `buddyboss` translation, so WordPress never loads the domain
	 * just in time on the early endpoints (which fatals under SHORTINIT with WP_DEBUG on).
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_successful_answer_translates_nothing( $entry ) {
		$member  = self::factory()->user->create();
		$strings = array();
		$record  = function ( $translation, $text ) use ( &$strings ) {
			$strings[] = $text;

			return $translation;
		};

		$this->send_cookie( $member );
		add_filter( 'gettext_buddyboss', $record, 10, 2 );
		$answer = $this->request( $entry, array( $member ) );
		remove_filter( 'gettext_buddyboss', $record, 10 );

		$this->assertSame( 200, $answer->status );
		$this->assertSame( array(), $strings );
	}

	/**
	 * The native presence file takes its identity only from bb_native_presence_render(), so it
	 * cannot drift back to an unverified user lookup.
	 */
	public function test_native_file_uses_the_verified_entry_point() {
		$source = file_get_contents( buddypress()->plugin_dir . 'bp-core/bb-core-native-presence.php' );

		$this->assertStringContainsString( 'BB_Presence::instance()->bb_native_presence_render();', $source );
		$this->assertStringNotContainsString( 'get_current_user_id', $source );
		$this->assertStringNotContainsString( 'bb_get_loggedin_user_id', $source );
		$this->assertStringNotContainsString( 'bb_endpoint_render', $source );
	}
}
