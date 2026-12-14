<?php
/**
 * Presence when the admin turns the online status off in BuddyBoss Platform Pro (PROD-10923).
 *
 * The online status dot is an element of the Pro member directory (`bb-pro-member-directory-elements`)
 * and profile header (`bb-pro-profile-headers-layout-elements`) settings. When Pro is active and the
 * dot is off in both, every presence answer and every server-rendered dot is `offline`.
 * The early presence endpoints, which run before Pro, use the answer kept by the last full request.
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
		remove_all_filters( 'bb_pro_member_directory_element_online-status_enable' );
		remove_all_filters( 'bb_pro_profile_headers_element_online-status_enable' );
		remove_filter( 'bp_enable_private_network', '__return_true' );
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
	 * @param bool   $directory Online status on in the member directory.
	 * @param bool   $header    Online status on in the profile header.
	 * @param string $basename  Pro plugin basename to mark active.
	 */
	protected function set_pro_elements( $directory, $header, $basename = self::PRO ) {
		update_option( 'active_plugins', array_merge( (array) get_option( 'active_plugins', array() ), array( $basename ) ) );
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
	/**
	 * Define Pro's two element helpers, as Pro does, for the tests that need Pro loaded.
	 *
	 * Pro is not loaded in this suite. The copies read the same options and apply the same
	 * filters as Pro's `includes/platform-settings/profiles/bb-pro-profiles-functions.php`.
	 */
	protected function load_pro_element_helpers() {
		if ( ! function_exists( 'bb_platform_pro_enable_member_directory_element' ) ) {
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test-only copy of a Pro function.
			eval( 'function bb_platform_pro_enable_member_directory_element( $element, $default = array( "online-status", "profile-type", "followers", "last-active", "joined-date" ) ) { $elements = bp_get_option( "bb-pro-member-directory-elements", $default ); return (bool) apply_filters( "bb_pro_member_directory_element_" . $element . "_enable", ! empty( $elements ) && in_array( $element, $elements, true ) ); }' );
		}
		if ( ! function_exists( 'bb_platform_pro_profile_header_element_enable' ) ) {
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test-only copy of a Pro function.
			eval( 'function bb_platform_pro_profile_header_element_enable( $element, $default = array( "online-status", "profile-type", "member-handle", "joined-date", "last-active", "followers", "following", "social-networks" ) ) { $elements = bp_get_option( "bb-pro-profile-headers-layout-elements", $default ); return (bool) apply_filters( "bb_pro_profile_headers_element_" . $element . "_enable", ! empty( $elements ) && in_array( $element, $elements, true ) ); }' );
		}
	}

	/**
	 * Pro installed in a renamed folder still counts as Pro.
	 */
	public function test_pro_in_a_renamed_folder_is_detected() {
		$this->set_pro_elements( false, false, 'buddyboss-platform-pro-main/buddyboss-platform-pro.php' );

		$this->assertTrue( BB_Presence::bb_is_online_status_hidden() );
		$this->assertSame( array_fill_keys( self::$members, 'offline' ), $this->statuses( self::$members[0] ) );
	}

	/**
	 * Only a file named exactly buddyboss-platform-pro.php inside a folder counts as Pro.
	 */
	public function test_a_plugin_with_a_similar_file_name_is_not_pro() {
		$this->set_pro_elements( false, false, 'my-buddyboss-platform-pro.php' );
		update_option( 'active_plugins', array_diff( (array) get_option( 'active_plugins' ), array( self::PRO ) ) );
		$this->reset();

		$this->assertFalse( BB_Presence::bb_is_online_status_hidden() );
	}

	/**
	 * With Pro loaded, Pro's element filter forcing the status on wins over the saved options.
	 */
	public function test_pro_element_filter_forcing_the_status_on_keeps_presence() {
		$this->load_pro_element_helpers();
		$this->set_pro_elements( false, false );

		add_filter( 'bb_pro_member_directory_element_online-status_enable', '__return_true' );
		$this->reset();

		$this->assertFalse( BB_Presence::bb_is_online_status_hidden() );
	}

	/**
	 * With Pro loaded, Pro's element filters forcing the status off hide presence.
	 */
	public function test_pro_element_filters_forcing_the_status_off_hide_presence() {
		$this->load_pro_element_helpers();
		$this->set_pro_elements( true, true );
		$this->assertFalse( BB_Presence::bb_is_online_status_hidden() );

		add_filter( 'bb_pro_member_directory_element_online-status_enable', '__return_false' );
		add_filter( 'bb_pro_profile_headers_element_online-status_enable', '__return_false' );
		$this->reset();

		$this->assertTrue( BB_Presence::bb_is_online_status_hidden() );
	}

	/**
	 * Who's Online widget output for the current member.
	 *
	 * @return array First render HTML, Heartbeat online list and Heartbeat total.
	 */
	protected function whos_online() {
		ob_start();
		the_widget( 'BP_Core_Whos_Online_Widget', array( 'max_members' => 5 ) );
		$render = ob_get_clean();

		$response = buddyboss_theme_whos_online_widget_heartbeat( array(), array( 'boss_whos_online_widget' => 5 ) );

		return array( $render, $response['boss_whos_online_widget'], $response['boss_whos_online_widget_total'] );
	}

	/**
	 * Who's Online shows its empty state and a count of 0 while the status is hidden.
	 */
	public function test_whos_online_widget_is_empty_while_the_online_status_is_hidden() {
		add_filter( 'bp_enable_private_network', '__return_true' );
		$this->set_current_user( self::$members[0] );

		// Status shown: the other members are listed.
		$this->set_pro_elements( true, false );
		list( $render, $heartbeat, $total ) = $this->whos_online();
		$this->assertGreaterThan( 0, preg_match_all( '/class="item-avatar item-avatar-/', $render ), 'First render, status shown.' );
		$this->assertGreaterThan( 0, preg_match_all( '/class="item-avatar item-avatar-/', $heartbeat ), 'Heartbeat, status shown.' );
		$this->assertGreaterThan( 0, $total );

		// Status hidden: the empty state everywhere, count 0.
		$this->set_pro_elements( false, false );
		list( $render, $heartbeat, $total ) = $this->whos_online();
		$this->assertSame( 0, preg_match_all( '/class="item-avatar item-avatar-/', $render ), 'First render, status hidden.' );
		$this->assertStringContainsString( 'widget-error-users', $render );
		$this->assertMatchesRegularExpression( '/id="online-members"[^>]*>\s*Online\s*<span class="widget-num-count">0<\/span>/', $render );
		$this->assertSame( 0, preg_match_all( '/class="item-avatar item-avatar-/', $heartbeat ), 'Heartbeat, status hidden.' );
		$this->assertStringContainsString( 'widget-error-users', $heartbeat );
		$this->assertSame( 0, $total );
	}

	/**
	 * Recently Active still lists members while the status is hidden.
	 */
	public function test_recently_active_widget_is_unchanged_while_the_online_status_is_hidden() {
		add_filter( 'bp_enable_private_network', '__return_true' );
		$this->set_current_user( self::$members[0] );
		$this->set_pro_elements( false, false );

		$response = buddyboss_theme_recently_active_widget_heartbeat( array(), array( 'boss_recently_active_widget' => 50 ) );

		foreach ( self::$members as $member ) {
			$this->assertStringContainsString( 'user-' . $member . '-avatar', $response['boss_recently_active_widget'] );
		}
	}

	/**
	 * The answer the early endpoints use, worked out as they do it.
	 *
	 * @return bool
	 */
	protected function early_answer() {
		$this->reset();
		BB_Presence::bb_load_early_online_status_hidden();
		$hidden = BB_Presence::bb_is_online_status_hidden();
		$this->reset();

		return $hidden;
	}

	/**
	 * Pro's element filter forcing the status on reaches the early endpoints through the kept answer.
	 */
	public function test_early_endpoints_follow_pro_filters_through_the_kept_answer() {
		$this->load_pro_element_helpers();
		$this->set_pro_elements( false, false );
		delete_option( 'bb_presence_online_status_hidden_mu' );

		// Before any full request the early endpoints can only read the saved lists.
		$this->assertTrue( $this->early_answer(), 'No kept answer: saved lists, status off.' );

		add_filter( 'bb_pro_member_directory_element_online-status_enable', '__return_true' );
		$this->reset();

		// A full request with Pro and its filters loaded follows the filter, but keeps nothing.
		$this->assertFalse( BB_Presence::bb_is_online_status_hidden() );
		$this->assertFalse( get_option( 'bb_presence_online_status_hidden_mu' ), 'A page load keeps nothing.' );

		// WP-Cron keeps the answer, with Pro's filters, for the early endpoints.
		$this->set_current_user( 0 );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertSame( '0', (string) get_option( 'bb_presence_online_status_hidden_mu' ) );

		$this->assertFalse( $this->early_answer(), 'The early endpoints follow Pro\'s filter.' );
		$this->assertSame( 'online', wp_list_pluck( BB_Presence::bb_get_presence_for_viewer( self::$members, self::$members[0] ), 'status', 'id' )[ self::$members[1] ] );

		// Pro's filter forcing the status off is followed too.
		remove_all_filters( 'bb_pro_member_directory_element_online-status_enable' );
		$this->set_pro_elements( true, true );
		add_filter( 'bb_pro_member_directory_element_online-status_enable', '__return_false' );
		add_filter( 'bb_pro_profile_headers_element_online-status_enable', '__return_false' );
		$this->reset();

		$this->assertTrue( BB_Presence::bb_is_online_status_hidden() );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertTrue( $this->early_answer() );
	}

	/**
	 * The kept answer does not apply once Pro is turned off, and the final filter still applies on top of it.
	 */
	public function test_kept_answer_is_ignored_without_pro_and_still_filtered() {
		$this->set_pro_elements( true, true );
		update_option( 'bb_presence_online_status_hidden_mu', '1' );
		$this->assertTrue( $this->early_answer() );

		add_filter( 'bb_presence_online_status_hidden', '__return_false' );
		$this->assertFalse( $this->early_answer(), 'bb_presence_online_status_hidden still has the last word.' );
		remove_filter( 'bb_presence_online_status_hidden', '__return_false' );

		update_option( 'active_plugins', array_diff( (array) get_option( 'active_plugins' ), array( self::PRO ) ) );
		update_option( 'bb_presence_online_status_hidden_mu', '1' );
		$this->assertFalse( $this->early_answer(), 'Pro is not active.' );
	}

	/**
	 * Saving a Pro setting or changing the active plugins drops the kept answer.
	 */
	public function test_changing_the_settings_drops_the_kept_answer() {
		update_option( 'bb_presence_online_status_hidden_mu', '0' );
		bp_update_option( 'bb-pro-member-directory-elements', array( 'profile-type' ) );
		$this->assertFalse( get_option( 'bb_presence_online_status_hidden_mu' ) );

		update_option( 'bb_presence_online_status_hidden_mu', '0' );
		update_option( 'active_plugins', array_merge( (array) get_option( 'active_plugins', array() ), array( 'some-plugin/some-plugin.php' ) ) );
		$this->assertFalse( get_option( 'bb_presence_online_status_hidden_mu' ) );
	}

	/**
	 * Count the writes to the kept answer while a callback runs.
	 *
	 * @param callable $callback Code to run.
	 *
	 * @return int Number of INSERT or UPDATE queries on the kept option.
	 */
	protected function count_kept_answer_writes( $callback ) {
		$writes = 0;
		$count  = function ( $query ) use ( &$writes ) {
			if ( false !== strpos( $query, 'bb_presence_online_status_hidden_mu' ) && preg_match( '/^\s*(INSERT|UPDATE)/i', $query ) ) {
				++$writes;
			}

			return $query;
		};
		add_filter( 'query', $count );
		call_user_func( $callback );
		remove_filter( 'query', $count );

		return $writes;
	}

	/**
	 * Page loads never write the kept answer, even when a Pro filter answers differently per viewer
	 * and guests and members take turns.
	 */
	public function test_page_loads_never_write_the_kept_answer() {
		$this->load_pro_element_helpers();
		$this->set_pro_elements( true, false );
		delete_option( 'bb_presence_online_status_hidden_mu' );

		// Online status shown to members only.
		add_filter(
			'bb_pro_member_directory_element_online-status_enable',
			function ( $enabled ) {
				return $enabled && is_user_logged_in();
			}
		);

		$answers = array();
		$writes  = $this->count_kept_answer_writes(
			function () use ( &$answers ) {
				for ( $i = 0; $i < 10; $i++ ) {
					$this->set_current_user( 0 === $i % 2 ? 0 : self::$members[0] );
					$this->reset();
					$answers[] = BB_Presence::bb_is_online_status_hidden();
				}
			}
		);

		$this->assertSame( 0, $writes, 'Alternating viewers write nothing.' );
		$this->assertSame( array( true, false ), array_values( array_unique( $answers ) ), 'Full requests still follow the filter per viewer.' );
		$this->assertFalse( get_option( 'bb_presence_online_status_hidden_mu' ) );
	}

	/**
	 * WP-Cron keeps the answer as a guest sees it, writes it only when it changes, and also keeps it
	 * when it runs inside a signed-in request (ALTERNATE_WP_CRON, `wp cron event run --user=`).
	 */
	public function test_kept_answer_is_written_by_cron_only_when_it_changes() {
		$this->load_pro_element_helpers();
		$this->set_pro_elements( true, true );
		delete_option( 'bb_presence_online_status_hidden_mu' );

		// A Pro filter that hides the dot from guests only: the kept answer is the guest's.
		$guests_only = function ( $enabled ) {
			return get_current_user_id() ? $enabled : false;
		};
		add_filter( 'bb_pro_member_directory_element_online-status_enable', $guests_only );
		add_filter( 'bb_pro_profile_headers_element_online-status_enable', $guests_only );

		$this->set_current_user( self::$members[0] );
		$this->assertSame(
			1,
			$this->count_kept_answer_writes( array( 'BB_Presence', 'bb_refresh_early_presence_settings' ) ),
			'Kept when WP-Cron runs inside a signed-in request.'
		);
		$this->assertSame( '1', get_option( 'bb_presence_online_status_hidden_mu' ), 'Worked out as a guest.' );
		$this->assertSame( self::$members[0], get_current_user_id(), 'The signed-in member is given back.' );

		remove_filter( 'bb_pro_member_directory_element_online-status_enable', $guests_only );
		remove_filter( 'bb_pro_profile_headers_element_online-status_enable', $guests_only );

		$this->set_current_user( 0 );
		$this->assertSame( 1, $this->count_kept_answer_writes( array( 'BB_Presence', 'bb_refresh_early_presence_settings' ) ) );
		$this->assertSame( '0', get_option( 'bb_presence_online_status_hidden_mu' ) );

		$this->assertSame( 0, $this->count_kept_answer_writes( array( 'BB_Presence', 'bb_refresh_early_presence_settings' ) ), 'Unchanged: no write.' );

		update_option( 'bb_presence_online_status_hidden_mu', '1' );
		$this->assertSame( 1, $this->count_kept_answer_writes( array( 'BB_Presence', 'bb_refresh_early_presence_settings' ) ), 'Changed: written.' );
		$this->assertSame( '0', get_option( 'bb_presence_online_status_hidden_mu' ) );
	}

	/**
	 * A settings or plugin change asks WP-Cron to work the kept values out again.
	 */
	public function test_changing_the_settings_queues_the_cron_refresh() {
		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );

		bp_update_option( 'bb-pro-member-directory-elements', array( 'profile-type', 'followers' ) );

		$this->assertNotFalse( wp_next_scheduled( 'bb_presence_refresh_early_settings_once' ) );
		$this->assertSame( 10, has_action( 'bb_presence_refresh_early_settings_once', 'bb_refresh_presence_early_settings' ) );
		$this->assertSame( 10, has_action( 'bb_presence_refresh_early_settings', 'bb_refresh_presence_early_settings' ) );

		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );
	}

	/**
	 * On a network the kept answer lives on the blog that holds the BuddyBoss settings, so a
	 * subsite's early endpoints agree with its full requests as soon as the settings change.
	 */
	public function test_subsite_early_answer_follows_a_settings_change_at_once() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		// Creating a site in the test install fires the deprecated wpmu_new_blog hook.
		$this->setExpectedDeprecated( 'wpmu_new_blog' );

		$root_blog_id = bp_get_root_blog_id();
		$subsite_id   = self::factory()->blog->create();
		$this->assertNotSame( $root_blog_id, $subsite_id );

		$this->load_pro_element_helpers();
		switch_to_blog( $subsite_id );

		// Pro active on both sites with the online status on.
		$this->set_pro_elements( true, true );
		update_blog_option( $root_blog_id, 'active_plugins', array_merge( (array) get_blog_option( $root_blog_id, 'active_plugins', array() ), array( self::PRO ) ) );
		$this->set_current_user( 0 );

		// A subsite's cron run leaves the one kept answer to the root blog, whose own run keeps it.
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertFalse( get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ), 'A subsite never writes the root copy.' );
		$this->refresh_on_blog( $root_blog_id );
		$this->assertSame( '0', get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ), 'Kept on the root blog.' );
		$this->assertFalse( get_option( 'bb_presence_online_status_hidden_mu' ), 'Nothing kept on the subsite.' );
		$this->assertFalse( $this->early_answer() );

		// The admin turns the online status off in both Pro settings (stored on the root blog).
		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );
		bp_update_option( 'bb-pro-member-directory-elements', array( 'profile-type' ) );
		bp_update_option( 'bb-pro-profile-headers-layout-elements', array( 'member-handle' ) );
		$this->reset();

		$full  = BB_Presence::bb_is_online_status_hidden();
		$early = $this->early_answer();
		$this->assertTrue( $full );
		$this->assertSame( $full, $early, 'Full and early answers agree on the subsite right after the change.' );
		$this->assertFalse( get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ), 'The reset removed the one kept copy.' );

		// The refresh queued on the root blog keeps the new answer there; a subsite run changes nothing.
		$this->assertNotFalse( $this->next_refresh_on_blog( $root_blog_id ), 'Queued on the root blog.' );
		BB_Presence::bb_refresh_early_presence_settings();
		$this->assertFalse( get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ) );
		$this->refresh_on_blog( $root_blog_id );
		$this->assertSame( '1', get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ) );
		$this->assertTrue( $this->early_answer() );

		// A plugin activated on the subsite also removes the one kept copy, and queues the root blog's refresh.
		switch_to_blog( $root_blog_id );
		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );
		restore_current_blog();
		update_option( 'active_plugins', array_merge( (array) get_option( 'active_plugins', array() ), array( 'some-plugin/some-plugin.php' ) ) );
		$this->assertFalse( get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ), 'A subsite plugin change removes the root copy.' );
		$this->assertNotFalse( $this->next_refresh_on_blog( $root_blog_id ), 'A subsite plugin change queues the root blog refresh.' );

		// The subsite's early endpoints follow Pro's filters through the kept answer, not the raw lists.
		add_filter( 'bb_pro_member_directory_element_online-status_enable', '__return_true' );
		$this->reset();
		$this->refresh_on_blog( $root_blog_id );
		remove_all_filters( 'bb_pro_member_directory_element_online-status_enable' );
		$this->assertSame( '0', get_blog_option( $root_blog_id, 'bb_presence_online_status_hidden_mu' ) );
		$this->assertFalse( $this->early_answer(), 'The subsite reads the kept answer from the root blog.' );

		restore_current_blog();
		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );
		switch_to_blog( $root_blog_id );
		wp_clear_scheduled_hook( 'bb_presence_refresh_early_settings_once' );
		restore_current_blog();
		bp_delete_option( 'bb_presence_online_status_hidden_mu' );
	}

	/**
	 * Run the WP-Cron refresh as a blog's own WP-Cron runs it.
	 *
	 * @param int $blog_id Blog ID.
	 */
	protected function refresh_on_blog( $blog_id ) {
		switch_to_blog( $blog_id );
		$this->reset();
		BB_Presence::bb_refresh_early_presence_settings();
		restore_current_blog();
		$this->reset();
	}

	/**
	 * When the one-off refresh is queued on a blog.
	 *
	 * @param int $blog_id Blog ID.
	 *
	 * @return int|false
	 */
	protected function next_refresh_on_blog( $blog_id ) {
		switch_to_blog( $blog_id );
		$next = wp_next_scheduled( 'bb_presence_refresh_early_settings_once' );
		restore_current_blog();

		return $next;
	}
}
