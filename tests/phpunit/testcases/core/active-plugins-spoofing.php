<?php
/**
 * BuddyPress and bbPress spoofing on reads of the active plugins.
 *
 * Covers PROD-10838: bp_core_set_bbpress_buddypress_active() filters every read of
 * the active_plugins option. On every read it rebuilt the admin paths and sent a
 * class_exists( 'HideMyWP' ) lookup through every registered autoloader, although
 * that check only matters on the plugins screen and on admin-ajax.php requests.
 * Reads must keep reporting BuddyPress as active without that lookup.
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
	 * Server values replaced by a test.
	 *
	 * @var array
	 */
	protected $old_server = array();

	/**
	 * Save the state a test changes and record every class lookup that reaches the autoloaders.
	 */
	public function set_up() {
		parent::set_up();

		$this->autoload_requests = array();
		$this->old_server        = $_SERVER;

		spl_autoload_register( array( $this, 'record_autoload_request' ), true, true );
	}

	/**
	 * Restore the server values and remove the recording autoloader. The parent
	 * resets the current screen.
	 */
	public function tear_down() {
		spl_autoload_unregister( array( $this, 'record_autoload_request' ) );
		$_SERVER = $this->old_server;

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

		$this->assertFalse( is_admin(), 'The test should run as a front-end request.' );
		$this->assertNotContains( 'HideMyWP', $this->autoload_requests, 'A read of the active plugins should not autoload HideMyWP.' );
	}

	/**
	 * An admin read checks for Hide My WP without the autoloaders and still
	 * reports BuddyPress as active.
	 */
	public function test_reading_the_active_plugins_in_the_admin_does_not_autoload_hide_my_wp() {
		set_current_screen( 'dashboard' );
		$_SERVER['REQUEST_URI'] = '/wp-admin/index.php';

		get_option( 'active_plugins' );
		get_option( 'active_plugins' );

		$this->assertTrue( is_admin(), 'The test should run as an admin request.' );
		$this->assertNotContains( 'HideMyWP', $this->autoload_requests, 'A read of the active plugins should not autoload HideMyWP.' );
		$this->assertTrue( $this->is_buddypress_reported_active(), 'BuddyPress should be reported as active in the admin.' );
	}
}
