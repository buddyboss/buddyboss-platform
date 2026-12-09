<?php
/**
 * Presence when the admin turns the online status off in BuddyBoss Platform Pro (PROD-10923).
 *
 * The online status dot is an element of the Pro member directory (`bb-pro-member-directory-elements`)
 * and profile header (`bb-pro-profile-headers-layout-elements`) settings. When Pro is active and the
 * dot is off in both, every presence answer and every server-rendered dot is `offline`.
 *
 * @group core
 * @group presence
 */
class BB_Tests_Core_Presence_Online_Status_Setting extends BP_UnitTestCase {

	const PRO = 'buddyboss-platform-pro/buddyboss-platform-pro.php';

	/**
	 * Members active a moment ago.
	 *
	 * @var int[]
	 */
	protected static $members = array();

	public static function wpSetUpBeforeClass( $factory ) {
		for ( $i = 0; $i < 3; $i++ ) {
			$u = $factory->user->create();
			bp_update_user_last_activity( $u, gmdate( 'Y-m-d H:i:s', time() - $i ) );
			self::$members[] = $u;
		}
	}

	public function set_up() {
		parent::set_up();
		$this->reset();
	}

	public function tear_down() {
		remove_all_filters( 'bb_presence_online_status_hidden' );
		$this->reset();

		parent::tear_down();
	}

	/**
	 * Forget the cached decision, when the code under test has one.
	 */
	protected function reset() {
		if ( method_exists( 'BB_Presence', 'bb_reset_online_status_hidden' ) ) {
			BB_Presence::bb_reset_online_status_hidden();
		}
	}

	/**
	 * Mark Pro active and save the two element lists.
	 *
	 * @param bool $directory Online status on in the member directory.
	 * @param bool $header    Online status on in the profile header.
	 */
	protected function set_pro_elements( $directory, $header ) {
		update_option( 'active_plugins', array_merge( (array) get_option( 'active_plugins', array() ), array( self::PRO ) ) );
		bp_update_option( 'bb-pro-member-directory-elements', $directory ? array( 'online-status', 'profile-type' ) : array( 'profile-type' ) );
		bp_update_option( 'bb-pro-profile-headers-layout-elements', $header ? array( 'online-status', 'member-handle' ) : array( 'member-handle' ) );
		$this->reset();
	}

	/**
	 * Statuses from the shared presence answer used by REST and Heartbeat.
	 *
	 * @param int $viewer Viewer ID.
	 *
	 * @return array
	 */
	protected function statuses( $viewer ) {
		$this->set_current_user( $viewer );

		return wp_list_pluck( bb_get_users_presence( self::$members ), 'status', 'id' );
	}

	public function test_everyone_is_offline_when_the_online_status_is_off_in_both() {
		$this->set_pro_elements( false, false );

		$viewer = self::$members[0];
		$this->assertSame( array_fill_keys( self::$members, 'offline' ), $this->statuses( $viewer ), 'REST presence answer.' );

		// Heartbeat.
		$response = bb_heartbeat_member_presence_info( array(), array( 'presence_users' => implode( ',', self::$members ) ) );
		$this->assertSame( array( 'offline' ), array_values( array_unique( wp_list_pluck( $response['users_presence'], 'status' ) ) ), 'Heartbeat presence.' );

		// Early path and native file share this helper, with the default callback.
		$early = BB_Presence::bb_get_presence_for_viewer( self::$members, $viewer );
		$this->assertSame( array( 'offline' ), array_values( array_unique( wp_list_pluck( $early, 'status' ) ) ), 'Early presence endpoints.' );

		// First HTML: the dot of the viewer and of another member.
		$this->assertStringContainsString( 'data-bb-user-presence="offline"', bb_get_user_presence_html( $viewer ) );
		$this->assertStringContainsString( 'data-bb-user-presence="offline"', bb_get_user_presence_html( self::$members[1] ) );
		$this->assertSame( 'offline', bb_get_user_presence( self::$members[1] ) );
	}

	public function test_rest_member_data_reports_offline_when_the_online_status_is_off() {
		$response = new WP_REST_Response( array( 'id' => self::$members[1], 'is_online' => true ) );

		$this->set_pro_elements( true, false );
		$this->assertTrue( apply_filters( 'bp_rest_members_prepare_value', clone $response, new WP_REST_Request(), get_userdata( self::$members[1] ) )->get_data()['is_online'] );

		$this->set_pro_elements( false, false );
		$this->assertFalse( apply_filters( 'bp_rest_members_prepare_value', clone $response, new WP_REST_Request(), get_userdata( self::$members[1] ) )->get_data()['is_online'] );
		$this->assertFalse( apply_filters( 'bp_rest_group_members_prepare_value', clone $response, new WP_REST_Request(), null )->get_data()['is_online'] );
	}

	public function test_presence_is_unchanged_when_the_online_status_is_on_in_either_place() {
		$this->set_pro_elements( true, false );
		$this->assertSame( 'online', $this->statuses( self::$members[0] )[ self::$members[1] ] );
		$this->assertStringContainsString( 'data-bb-user-presence="online"', bb_get_user_presence_html( self::$members[1] ) );

		$this->set_pro_elements( false, true );
		$this->assertSame( 'online', $this->statuses( self::$members[0] )[ self::$members[1] ] );
		$this->assertStringContainsString( 'data-bb-user-presence="online"', bb_get_user_presence_html( self::$members[1] ) );
	}

	public function test_presence_is_unchanged_without_pro() {
		$this->set_pro_elements( false, false );
		update_option( 'active_plugins', array_values( array_diff( (array) get_option( 'active_plugins', array() ), array( self::PRO ) ) ) );

		$this->assertSame( 'online', $this->statuses( self::$members[0] )[ self::$members[1] ] );
		$this->assertStringContainsString( 'data-bb-user-presence="online"', bb_get_user_presence_html( self::$members[1] ) );
	}

	public function test_presence_is_unchanged_when_the_settings_were_never_saved() {
		$this->set_pro_elements( false, false );
		bp_delete_option( 'bb-pro-member-directory-elements' );
		bp_delete_option( 'bb-pro-profile-headers-layout-elements' );

		$this->assertSame( 'online', $this->statuses( self::$members[0] )[ self::$members[1] ] );
	}

	public function test_saving_the_setting_takes_effect_in_the_same_request() {
		$this->set_pro_elements( false, false );
		$this->assertSame( 'offline', bb_get_user_presence( self::$members[1] ) );

		// No manual reset: saving the option clears the cached decision.
		bp_update_option( 'bb-pro-member-directory-elements', array( 'online-status' ) );
		$this->assertSame( 'online', bb_get_user_presence( self::$members[1] ) );
	}

	public function test_filter_overrides_the_setting() {
		$this->set_pro_elements( true, true );
		add_filter( 'bb_presence_online_status_hidden', '__return_true' );
		$this->reset();

		$this->assertSame( 'offline', bb_get_user_presence( self::$members[1] ) );
	}

	public function test_hidden_presence_reads_no_activity() {
		global $wpdb;

		$this->set_pro_elements( false, false );
		bb_get_user_presence( self::$members[0] ); // Work out the setting first.

		$before = $wpdb->num_queries;
		$result = BB_Presence::bb_get_presence_for_viewer( range( 1, 100 ), self::$members[0] );

		$this->assertCount( 100, $result );
		$this->assertSame( 0, $wpdb->num_queries - $before );
	}
}
