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
		BB_Presence::bb_reset_hidden_member_types();
		update_option( 'bbapp_jwt_secret', $this->secret );
		add_filter( 'option_active_plugins', array( $this, 'with_app_active' ) );

		unset( $_SERVER['HTTP_ACCESSTOKEN'], $_SERVER['HTTP_X_WP_NONCE'], $_GET['bypass'] );
		$_COOKIE = array();
		$_POST   = array();
	}

	/**
	 * Users made super admin by a test, revoked in tear_down().
	 *
	 * @var int[]
	 */
	private $super_admins = array();

	/**
	 * On multisite, only a super admin may switch users in the app (as SwitchUser::user_can_do_switch()).
	 *
	 * @param int $user_id User ID.
	 */
	private function grant_switch_permission_on_network( $user_id ) {
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
			$this->super_admins[] = $user_id;
		}
	}

	public function tear_down() {
		foreach ( $this->super_admins as $user_id ) {
			revoke_super_admin( $user_id );
		}
		$this->super_admins = array();

		list( $_COOKIE, $_SERVER, $_POST, $_GET ) = $this->saved;
		BB_Presence::$is_switched_user           = false;
		BB_Presence::bb_reset_hidden_member_types();
		bp_delete_option( 'bb_presence_hidden_member_types_mu' );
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
	 * App View As is followed only while the token owner may still switch users, as the app's
	 * SwitchUser::user_can_do_switch() checks: an admin demoted after an unfinished View As is
	 * answered as themselves. A spam owner gets the shared 401 even under a switch.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_app_view_as_needs_the_owner_switch_permission( $entry ) {
		global $wpdb;

		$owner  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$member = self::factory()->user->create();
		$before = '2020-01-01 00:00:00';
		bp_update_user_last_activity( $owner, $before );
		bp_update_user_last_activity( $member, $before );

		$jti                         = 'jti-demoted-' . $entry;
		$_SERVER['HTTP_ACCESSTOKEN'] = $this->make_jwt( $owner, $jti );
		update_user_meta( $owner, '_bbapp_jwt_switch_user', array( $jti => $member ) );

		// A subscriber with a switch left in the map: answered as themselves.
		$answer = $this->request( $entry, array( $member ) );
		$this->assertSame( 200, $answer->status );
		$this->assertFalse( BB_Presence::$is_switched_user, 'The switch is not followed.' );
		$this->assertNotSame( $before, $this->last_activity_row( $owner ), 'The owner\'s own request writes the owner\'s last activity.' );
		$this->assertSame( $before, $this->last_activity_row( $member ), 'Nothing written for the member.' );

		// An admin may switch: answered as the member, nothing written.
		( new WP_User( $owner ) )->set_role( 'administrator' );
		$this->grant_switch_permission_on_network( $owner );
		bp_update_user_last_activity( $owner, $before );
		$answer = $this->request( $entry, array( $member ) );
		$this->assertSame( 200, $answer->status );
		$this->assertTrue( BB_Presence::$is_switched_user, 'An admin\'s switch is followed.' );
		$this->assertSame( $before, $this->last_activity_row( $member ) );
		BB_Presence::$is_switched_user = false;

		// A spam owner is refused even though the switched member is not.
		$wpdb->update( $wpdb->users, array( 'user_status' => 1 ), array( 'ID' => $owner ) );
		clean_user_cache( $owner );
		$answer = $this->request( $entry, array( $member ) );
		$this->assertSame( 401, $answer->status );
		$this->assertSame( $before, $this->last_activity_row( $member ) );
		BB_Presence::$is_switched_user = false;
	}

	/**
	 * Create a profile type with "Hide from Members Directory" on.
	 *
	 * @param string $key Profile type key.
	 *
	 * @return int Profile type post ID.
	 */
	protected function make_hidden_member_type( $key ) {
		bp_register_member_type( $key, array( 'labels' => array( 'name' => $key ) ) );

		$post_id = self::factory()->post->create(
			array(
				'post_type'   => bp_get_member_type_post_type(),
				'post_status' => 'publish',
				'post_title'  => $key,
			)
		);
		update_post_meta( $post_id, '_bp_member_type_key', $key );
		update_post_meta( $post_id, '_bp_member_type_enable_remove', 1 );

		return $post_id;
	}

	/**
	 * Members of a profile type hidden from the members directory are offline on the early
	 * endpoints, with the list WP-Cron kept and, until one is kept, with the saved profile types.
	 * The member asking always sees their own status.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_hidden_member_type_is_offline_on_early_routes( $entry ) {
		$viewer  = self::factory()->user->create();
		$hidden  = self::factory()->user->create();
		$visible = self::factory()->user->create();
		$this->make_hidden_member_type( 'presencehidden' );
		bp_set_member_type( $hidden, 'presencehidden' );
		bp_set_member_type( $viewer, 'presencehidden' );
		bp_update_user_last_activity( $hidden, gmdate( 'Y-m-d H:i:s' ) );
		bp_update_user_last_activity( $visible, gmdate( 'Y-m-d H:i:s' ) );

		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( array( (int) bp_member_type_term_taxonomy_id( 'presencehidden' ) ), bp_get_option( 'bb_presence_hidden_member_types_mu' ), 'WP-Cron keeps the hidden profile types.' );

		$cases = array(
			'kept list'           => null,
			'saved profile types' => false,
		);
		foreach ( $cases as $label => $kept ) {
			if ( false === $kept ) {
				bp_delete_option( 'bb_presence_hidden_member_types_mu' );
			}
			BB_Presence::bb_reset_hidden_member_types();

			$this->send_cookie( $viewer );
			$answer   = $this->request( $entry, array( $hidden, $visible, $viewer ) );
			$statuses = wp_list_pluck( $answer->body, 'status', 'id' );

			$this->assertSame( 200, $answer->status, $label );
			$this->assertSame( 'offline', $statuses[ $hidden ], $label . ': a hidden profile type is offline.' );
			$this->assertSame( 'online', $statuses[ $visible ], $label );
			$this->assertSame( 'online', $statuses[ $viewer ], $label . ': the member asking sees their own status.' );
		}

		// The kept list is what the early endpoints follow.
		bp_update_option( 'bb_presence_hidden_member_types_mu', array() );
		BB_Presence::bb_reset_hidden_member_types();
		$this->send_cookie( $viewer );
		$statuses = wp_list_pluck( $this->request( $entry, array( $hidden ) )->body, 'status', 'id' );
		$this->assertSame( 'online', $statuses[ $hidden ], 'An empty kept list hides nobody.' );
	}

	/**
	 * A profile type hidden before it had any member has no term yet, so WP-Cron keeps no ID for
	 * it. When the first member gets the type, its term is created and the kept list is read
	 * again: the early endpoints answer that member offline at once, not after the daily refresh.
	 *
	 * @dataProvider entry_points
	 *
	 * @param string $entry Entry point.
	 */
	public function test_hidden_member_type_given_after_the_list_was_kept_is_offline_on_early_routes( $entry ) {
		$viewer = self::factory()->user->create();
		$hidden = self::factory()->user->create();
		bp_update_user_last_activity( $hidden, gmdate( 'Y-m-d H:i:s' ) );

		$this->make_hidden_member_type( 'presencehiddenlater' );
		$this->assertSame( 0, (int) bp_member_type_term_taxonomy_id( 'presencehiddenlater' ), 'No member has the type yet, so it has no term.' );

		BB_Presence::bb_reset_hidden_member_types();
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( array(), bp_get_option( 'bb_presence_hidden_member_types_mu' ), 'WP-Cron keeps no ID for a type without a term.' );

		// The first member gets the type: its term is created.
		bp_set_member_type( $hidden, 'presencehiddenlater' );
		$this->assertNotSame( 0, (int) bp_member_type_term_taxonomy_id( 'presencehiddenlater' ) );

		BB_Presence::bb_reset_hidden_member_types();
		$this->send_cookie( $viewer );
		$answer   = $this->request( $entry, array( $hidden, $viewer ) );
		$statuses = wp_list_pluck( $answer->body, 'status', 'id' );

		$this->assertSame( 200, $answer->status );
		$this->assertSame( 'offline', $statuses[ $hidden ], 'The member of the newly used hidden type is offline.' );
		$this->assertSame( 'online', $statuses[ $viewer ] );
		$this->assertFalse( bp_get_option( 'bb_presence_hidden_member_types_mu', false ), 'Creating the term removed the kept list.' );

		// WP-Cron then keeps the new term, and the early endpoints still answer offline.
		BB_Presence::bb_reset_hidden_member_types();
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( array( (int) bp_member_type_term_taxonomy_id( 'presencehiddenlater' ) ), bp_get_option( 'bb_presence_hidden_member_types_mu' ) );
		BB_Presence::bb_reset_hidden_member_types();
		$this->send_cookie( $viewer );
		$statuses = wp_list_pluck( $this->request( $entry, array( $hidden ) )->body, 'status', 'id' );
		$this->assertSame( 'offline', $statuses[ $hidden ], 'Kept list with the new term.' );
	}

	/**
	 * Full requests follow the members directory's own list: the REST route and Heartbeat
	 * (bb_get_users_presence()), the dots rendered on the page (bb_get_user_presence()) and
	 * `is_online` in REST member data. Changing the profile type takes effect at once and removes
	 * the list kept for the early endpoints.
	 */
	public function test_hidden_member_type_is_offline_on_full_requests() {
		$viewer = self::factory()->user->create();
		$hidden = self::factory()->user->create();
		$type   = $this->make_hidden_member_type( 'presencehiddenfull' );
		bp_set_member_type( $hidden, 'presencehiddenfull' );
		bp_update_user_last_activity( $hidden, gmdate( 'Y-m-d H:i:s' ) );
		BB_Presence::bb_reset_hidden_member_types();
		wp_cache_delete( 'bp_get_removed_member_types', 'bp_member_member_type' );

		// A dot rendered inside a post loop must leave the loop's post alone.
		$loop_post       = self::factory()->post->create();
		$GLOBALS['post'] = get_post( $loop_post ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->set_current_user( $viewer );
		$this->assertSame( 'offline', bb_get_user_presence( $hidden ) );
		$this->assertSame( $loop_post, $GLOBALS['post']->ID, 'The global post is not reset.' );
		$statuses = wp_list_pluck( bb_get_users_presence( array( $hidden ) ), 'status', 'id' );
		$this->assertSame( 'offline', $statuses[ $hidden ] );

		$response = bb_rest_members_hide_online_status(
			new WP_REST_Response(
				array(
					'id'        => $hidden,
					'is_online' => true,
				)
			)
		);
		$this->assertFalse( $response->get_data()['is_online'] );

		$this->set_current_user( $hidden );
		$this->assertSame( 'online', bb_get_user_presence( $hidden ), 'A member sees their own status.' );

		// Showing the type in the directory again shows its members online again.
		bp_update_option( 'bb_presence_hidden_member_types_mu', array( 1 ) );
		update_post_meta( $type, '_bp_member_type_enable_remove', 0 );
		$this->assertFalse( bp_get_option( 'bb_presence_hidden_member_types_mu', false ), 'The kept list is removed.' );

		$this->set_current_user( $viewer );
		$this->assertSame( 'online', bb_get_user_presence( $hidden ) );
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
