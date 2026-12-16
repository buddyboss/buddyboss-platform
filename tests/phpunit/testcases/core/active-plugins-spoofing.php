<?php
/**
 * BuddyPress and bbPress spoofing on reads of the active plugins.
 *
 * Covers PROD-10838: bp_core_set_bbpress_buddypress_active() filters every read of
 * the active_plugins option. On every read it rebuilt the admin paths and sent a
 * class_exists( 'HideMyWP' ) lookup through every registered autoloader, although
 * that check only matters on the plugins screen and on admin-ajax.php requests.
 *
 * Reads must keep reporting BuddyPress and bbPress as active. The check is skipped outside
 * the admin, looks for Hide My WP without the autoloaders, and stops repeating once it has
 * settled for the request: on a match, or without a match once WordPress has loaded.
 *
 * Hide My WP is not loaded in this suite. The test that needs it runs in a separate process
 * and declares a stand-in there, so the class does not exist in the other tests.
 *
 * @group core
 * @group active-plugins
 */
class BB_Tests_Core_Active_Plugins_Spoofing extends BP_UnitTestCase {

	/**
	 * Class names that reached the autoloaders during the test.
	 *
	 * @var array
	 */
	protected $autoload_requests = array();

	/**
	 * How many times the admin URL was built during the test. The check builds it once
	 * each time it runs.
	 *
	 * @var int
	 */
	protected $admin_path_builds = 0;

	/**
	 * Server values replaced by a test.
	 *
	 * @var array
	 */
	protected $old_server = array();

	/**
	 * $_GET before the test.
	 *
	 * @var array
	 */
	protected $old_get = array();

	/**
	 * Active components before the test.
	 *
	 * @var array
	 */
	protected $old_active_components = array();

	/**
	 * How many times wp_loaded had fired before the test.
	 *
	 * @var int|null
	 */
	protected $old_wp_loaded;

	/**
	 * Hooks the check registers on the plugins screen and on admin-ajax.php requests, as
	 * hook, callback and priority. The first four remove the spoofing, the last two add it
	 * again.
	 *
	 * @var array
	 */
	protected $spoofing_hooks = array(
		array( 'pre_current_active_plugins', 'bp_core_unset_bbpress_buddypress_active', 10000 ),
		array( 'all_admin_notices', 'bp_core_unset_bbpress_buddypress_active', 100000 ),
		array( 'admin_init', 'bp_core_unset_bbpress_buddypress_active', 100000 ),
		array( 'all_plugins', 'bp_core_unset_bbpress_buddypress_active_all_plugins', -1 ),
		array( 'plugin_loaded', 'bp_core_set_bbpress_buddypress_on_admin_notices', -1 ),
		array( 'admin_notices', 'bp_core_set_bbpress_buddypress_on_admin_notices', -1 ),
	);

	/**
	 * Save the state a test changes, start from a check that has not settled and record
	 * every class lookup that reaches the autoloaders.
	 */
	public function set_up() {
		global $wp_actions;

		parent::set_up();

		$this->autoload_requests     = array();
		$this->admin_path_builds     = 0;
		$this->old_server            = $_SERVER;
		$this->old_get               = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Restored as is in tear_down().
		$this->old_active_components = buddypress()->active_components;
		$this->old_wp_loaded         = isset( $wp_actions['wp_loaded'] ) ? $wp_actions['wp_loaded'] : null;

		$this->reset_spoofing_check();

		spl_autoload_register( array( $this, 'record_autoload_request' ), true, true );
		add_filter( 'admin_url', array( $this, 'count_admin_path_build' ) );
	}

	/**
	 * Restore the saved state and leave a check that has not settled. The parent resets
	 * the current screen.
	 */
	public function tear_down() {
		remove_filter( 'admin_url', array( $this, 'count_admin_path_build' ) );
		spl_autoload_unregister( array( $this, 'record_autoload_request' ) );

		$this->reset_spoofing_check();
		$this->set_wp_loaded( $this->old_wp_loaded );

		buddypress()->active_components = $this->old_active_components;
		$_GET                           = $this->old_get;
		$_SERVER                        = $this->old_server;

		parent::tear_down();
	}

	/**
	 * Records a class lookup that reached the autoloaders.
	 *
	 * @param string $class_name Class name.
	 */
	public function record_autoload_request( $class_name ) {
		$this->autoload_requests[] = $class_name;
	}

	/**
	 * Counts a build of the admin URL.
	 *
	 * @param string $url Admin URL.
	 *
	 * @return string
	 */
	public function count_admin_path_build( $url ) {
		++$this->admin_path_builds;

		return $url;
	}

	/**
	 * Front-end request URIs, with and without an admin path in them.
	 *
	 * @return array
	 */
	public function data_front_end_request_uris() {
		return array(
			'a front-end page'                   => array( '/members/' ),
			'the plugins screen path in the URI' => array( '/wp-login.php?redirect_to=/wp-admin/plugins.php' ),
			'the admin-ajax.php path in the URI' => array( '/?next=/wp-admin/admin-ajax.php' ),
		);
	}

	/**
	 * Admin request URIs the check has to match.
	 *
	 * @return array
	 */
	public function data_matching_admin_request_uris() {
		return array(
			'the plugins screen'           => array( '/wp-admin/plugins.php' ),
			'the plugins screen, filtered' => array( '/wp-admin/plugins.php?plugin_status=active' ),
			'an admin-ajax.php request'    => array( '/wp-admin/admin-ajax.php' ),
		);
	}

	/**
	 * Start from a check that has not settled and has registered none of its hooks.
	 */
	protected function reset_spoofing_check() {
		$GLOBALS['bb_active_plugins_spoofing_checked'] = false;

		foreach ( $this->spoofing_hooks as $hook ) {
			remove_filter( $hook[0], $hook[1], $hook[2] );
		}

		remove_action( 'muplugins_loaded', 'bp_core_unset_bbpress_buddypress_active', 10000 );
		remove_action( 'load-plugins.php', 'bp_core_set_bbpress_buddypress_on_admin_notices', -1 );
	}

	/**
	 * Make the current request an admin request for the given URI.
	 *
	 * @param string $request_uri Request URI.
	 * @param string $screen_id   Optional. Admin screen ID. Default 'dashboard'.
	 */
	protected function set_admin_request( $request_uri, $screen_id = 'dashboard' ) {
		set_current_screen( $screen_id );

		$_SERVER['REQUEST_URI'] = $request_uri;
	}

	/**
	 * Set whether WordPress has finished loading, as did_action( 'wp_loaded' ) reports it.
	 *
	 * @param int|null $times How many times wp_loaded has fired. Null or 0 for not yet.
	 */
	protected function set_wp_loaded( $times ) {
		global $wp_actions;

		if ( empty( $times ) ) {
			unset( $wp_actions['wp_loaded'] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored in tear_down().
		} else {
			$wp_actions['wp_loaded'] = (int) $times; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored in tear_down().
		}
	}

	/**
	 * Read the active plugins once.
	 *
	 * @return int How many times the read ran the check, counted by the admin URLs it built.
	 */
	protected function read_active_plugins() {
		$builds = $this->admin_path_builds;

		get_option( 'active_plugins' );

		return $this->admin_path_builds - $builds;
	}

	/**
	 * Hooks of the check that are registered with their callback and priority.
	 *
	 * @return array Hook names.
	 */
	protected function get_registered_spoofing_hooks() {
		$registered = array();

		foreach ( $this->spoofing_hooks as $hook ) {
			if ( has_filter( $hook[0], $hook[1] ) === $hook[2] ) {
				$registered[] = $hook[0];
			}
		}

		return $registered;
	}

	/**
	 * Names of all hooks the check registers.
	 *
	 * @return array Hook names.
	 */
	protected function get_all_spoofing_hooks() {
		return wp_list_pluck( $this->spoofing_hooks, 0 );
	}

	/**
	 * Whether BuddyPress is reported as active, checked the way other plugins check it.
	 *
	 * On multisite the spoofing adds BuddyPress to the active plugins as an array key, not a
	 * value, so look it up with is_plugin_active(), which also checks the network-active plugins.
	 *
	 * @return bool
	 */
	protected function is_buddypress_reported_active() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		return is_plugin_active( 'buddypress/bp-loader.php' );
	}

	/**
	 * Whether bbPress is reported as active, checked the way other plugins check it.
	 *
	 * @return bool
	 */
	protected function is_bbpress_reported_active() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		return is_plugin_active( 'bbpress/bbpress.php' );
	}

	/**
	 * Declare a stand-in for the Hide My WP main class. Only for tests in a separate process.
	 */
	protected function declare_hide_my_wp() {
		if ( ! class_exists( 'HideMyWP', false ) ) {
			eval( 'class HideMyWP {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
		}
	}

	/**
	 * Plugins that check whether BuddyPress is active keep finding it.
	 */
	public function test_reading_the_active_plugins_still_reports_buddypress_as_active() {
		$this->assertNotFalse( has_filter( 'option_active_plugins', 'bp_core_set_bbpress_buddypress_active' ), 'The spoofing filter should be registered.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should be reported as active.' );
	}

	/**
	 * A front-end read does not send a HideMyWP lookup through the autoloaders.
	 */
	public function test_reading_the_active_plugins_on_the_front_end_does_not_autoload_hide_my_wp() {
		get_option( 'active_plugins' );
		get_option( 'active_plugins' );

		$this->assertFalse( class_exists( 'HideMyWP', false ), 'Fixture: Hide My WP should not be loaded, or its class is never looked up.' );
		$this->assertFalse( is_admin(), 'The test should run as a front-end request.' );
		$this->assertNotContains( 'HideMyWP', $this->autoload_requests, 'A read of the active plugins should not autoload HideMyWP.' );
	}

	/**
	 * An admin read checks for Hide My WP without the autoloaders and still
	 * reports BuddyPress as active.
	 */
	public function test_reading_the_active_plugins_in_the_admin_does_not_autoload_hide_my_wp() {
		$this->set_admin_request( '/wp-admin/index.php' );

		get_option( 'active_plugins' );
		get_option( 'active_plugins' );

		$this->assertFalse( class_exists( 'HideMyWP', false ), 'Fixture: Hide My WP should not be loaded, or its class is never looked up.' );
		$this->assertTrue( is_admin(), 'The test should run as an admin request.' );
		$this->assertNotContains( 'HideMyWP', $this->autoload_requests, 'A read of the active plugins should not autoload HideMyWP.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should be reported as active in the admin.' );
	}

	/**
	 * Outside the admin the check is skipped, whatever the request URI holds: BuddyPress and
	 * bbPress stay reported as active and nothing is registered to remove them.
	 *
	 * @dataProvider data_front_end_request_uris
	 *
	 * @param string $request_uri Request URI.
	 */
	public function test_a_front_end_read_keeps_the_spoofed_entries_and_registers_no_hooks( $request_uri ) {
		$_SERVER['REQUEST_URI'] = $request_uri;

		buddypress()->active_components['forums'] = 1;

		$this->assertFalse( is_admin(), 'The test should run as a front-end request.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should be reported as active on the front end.' );
		$this->assertTrue( $this->is_bbpress_reported_active(), 'bbPress should be reported as active on the front end while Forum Discussions is on.' );
		$this->assertSame( 0, $this->read_active_plugins(), 'A front-end read should not run the check.' );
		$this->assertSame( 0, $this->admin_path_builds, 'No front-end read should build the admin paths.' );
		$this->assertSame( array(), $this->get_registered_spoofing_hooks(), 'A front-end read should not register the hooks that remove the spoofing.' );
	}

	/**
	 * While Forum Discussions is off, bbPress is not reported as active.
	 */
	public function test_a_front_end_read_does_not_report_bbpress_while_forum_discussions_is_off() {
		$_SERVER['REQUEST_URI'] = '/members/';

		unset( buddypress()->active_components['forums'] );

		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should be reported as active on the front end.' );
		$this->assertFalse( $this->is_bbpress_reported_active(), 'bbPress should not be reported as active while Forum Discussions is off.' );
	}

	/**
	 * On the plugins screen and on admin-ajax.php requests the check registers the hooks that
	 * remove the spoofing and add it again, as before.
	 *
	 * @dataProvider data_matching_admin_request_uris
	 *
	 * @param string $request_uri Request URI.
	 */
	public function test_a_plugins_screen_or_admin_ajax_read_registers_the_hooks( $request_uri ) {
		$this->set_admin_request( $request_uri );

		$this->assertSame( array(), $this->get_registered_spoofing_hooks(), 'Fixture: no hook should be registered before the read.' );

		$this->read_active_plugins();

		$this->assertSame( $this->get_all_spoofing_hooks(), $this->get_registered_spoofing_hooks(), 'The read should register every hook that removes the spoofing or adds it again.' );
	}

	/**
	 * In the network admin the check matches on any screen, as before.
	 */
	public function test_a_network_admin_read_registers_the_hooks() {
		$this->set_admin_request( '/wp-admin/network/index.php', 'dashboard-network' );

		$this->assertTrue( is_network_admin(), 'The test should run as a network admin request.' );

		$this->read_active_plugins();

		$this->assertSame( $this->get_all_spoofing_hooks(), $this->get_registered_spoofing_hooks(), 'A network admin read should register every hook.' );
	}

	/**
	 * While a plugin is being activated, the spoofing is not removed on admin_init or when
	 * the plugins are listed, as before.
	 */
	public function test_a_plugin_activation_read_does_not_remove_the_spoofing_on_admin_init() {
		$this->set_admin_request( '/wp-admin/plugins.php?action=activate&plugin=hello.php' );

		$_GET['action'] = 'activate';

		$this->read_active_plugins();

		$this->assertSame(
			array( 'pre_current_active_plugins', 'all_admin_notices', 'plugin_loaded', 'admin_notices' ),
			$this->get_registered_spoofing_hooks(),
			'An activation request should not register the admin_init and all_plugins hooks.'
		);
	}

	/**
	 * Once the request has matched and the hooks are registered, later reads do not run
	 * the check again, even before WordPress has loaded.
	 */
	public function test_a_match_settles_the_check_for_the_rest_of_the_request() {
		$this->set_admin_request( '/wp-admin/plugins.php' );
		$this->set_wp_loaded( 0 );

		$this->assertSame( 1, $this->read_active_plugins(), 'The first read should run the check.' );
		$this->assertSame( $this->get_all_spoofing_hooks(), $this->get_registered_spoofing_hooks(), 'The first read should register the hooks.' );
		$this->assertSame( 0, $this->read_active_plugins(), 'A read after a match should not run the check again.' );
		$this->assertSame( 0, $this->read_active_plugins(), 'No later read should run the check again.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should stay reported as active while the spoofing filter is in place.' );
	}

	/**
	 * Before WordPress has loaded, a read that does not match settles nothing: a plugin that
	 * loads later can still change the request URI or the admin paths, so a later read in the
	 * same request still finds the plugins screen.
	 */
	public function test_a_no_match_before_wp_loaded_is_not_kept() {
		$this->set_admin_request( '/wp-admin/index.php' );
		$this->set_wp_loaded( 0 );

		$this->assertSame( 1, $this->read_active_plugins(), 'The first read should run the check.' );
		$this->assertSame( 1, $this->read_active_plugins(), 'Without a match before wp_loaded, the next read should run the check again.' );
		$this->assertSame( array(), $this->get_registered_spoofing_hooks(), 'Reads that do not match should not register the hooks.' );

		$_SERVER['REQUEST_URI'] = '/wp-admin/plugins.php';

		$this->assertSame( 1, $this->read_active_plugins(), 'A later read in the same request should still run the check.' );
		$this->assertSame( $this->get_all_spoofing_hooks(), $this->get_registered_spoofing_hooks(), 'A later plugins screen read in the same request should still register the hooks.' );
	}

	/**
	 * Once WordPress has loaded, a read that does not match settles the check for the rest
	 * of the request.
	 */
	public function test_a_no_match_after_wp_loaded_is_kept() {
		$this->set_admin_request( '/wp-admin/index.php' );
		$this->set_wp_loaded( 1 );

		$this->assertSame( 1, $this->read_active_plugins(), 'The first read should run the check.' );
		$this->assertSame( 0, $this->read_active_plugins(), 'Without a match after wp_loaded, the next read should not run the check again.' );

		$_SERVER['REQUEST_URI'] = '/wp-admin/plugins.php';

		$this->assertSame( 0, $this->read_active_plugins(), 'The answer kept for the request should not be worked out again.' );
		$this->assertSame( array(), $this->get_registered_spoofing_hooks(), 'A settled request should not register the hooks.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should stay reported as active.' );
	}

	/**
	 * Hide My WP loads after this plugin and moves the admin to a custom path. A read made
	 * before it is declared must not settle the check, so the plugins screen under the custom
	 * path is still found.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_hide_my_wp_declared_after_the_first_read_with_a_custom_admin_path_is_honoured() {
		$this->set_admin_request( '/panel/plugins.php' );
		$this->set_wp_loaded( 0 );

		update_option( 'hide_my_wp', array( 'new_admin_path' => 'panel' ) );

		$this->assertSame( 1, $this->read_active_plugins(), 'The read before Hide My WP is declared should run the check.' );
		$this->assertSame( array(), $this->get_registered_spoofing_hooks(), 'Without Hide My WP the custom admin path should not match.' );

		$this->declare_hide_my_wp();

		$this->assertSame( 1, $this->read_active_plugins(), 'The read after Hide My WP is declared should run the check again.' );
		$this->assertSame( $this->get_all_spoofing_hooks(), $this->get_registered_spoofing_hooks(), 'The plugins screen under the custom admin path should register the hooks.' );
		$this->assertNotContains( 'HideMyWP', $this->autoload_requests, 'Hide My WP should be looked up without the autoloaders.' );
	}
}
