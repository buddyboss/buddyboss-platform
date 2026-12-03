<?php
/**
 * Rewrite rules are only rebuilt and stored in a web request.
 *
 * Covers PROD-10702: a flush stores the rewrite table built in the current
 * process. Under WP-CLI some plugins may not have registered their post types
 * or rules, so a flush there stored an incomplete table and those URLs returned
 * 404. Platform and Pro updates, `wp bp component activate` and the other
 * CLI-reachable flushes now leave the rebuild to the next web request, which
 * also rebuilds once whenever the Platform (or Pro) version changes.
 *
 * PHPUnit runs from the command line, so every test that expects a flush turns
 * the `bb_can_flush_rewrite_rules_now` filter on to stand for a web request.
 *
 * @group core
 * @group rewrite
 */
class BB_Tests_Core_Rewrite_Deferred_Flush extends BP_UnitTestCase {

	/**
	 * Number of times the rewrite rules were rebuilt.
	 *
	 * @var int
	 */
	protected $flushes = 0;

	/**
	 * Permalink structure before the test.
	 *
	 * @var string
	 */
	protected $old_permalink_structure = '';

	/**
	 * Set a permalink structure (rules are only generated with one) and count rebuilds.
	 */
	public function set_up() {
		parent::set_up();

		$this->old_permalink_structure = (string) get_option( 'permalink_structure' );
		$this->set_permalink_structure( '/%postname%/' );

		$this->flushes = 0;
		add_action( 'generate_rewrite_rules', array( $this, 'count_flush' ) );
	}

	/**
	 * Restore the permalink structure and remove the test hooks.
	 */
	public function tear_down() {
		remove_action( 'generate_rewrite_rules', array( $this, 'count_flush' ) );
		remove_all_filters( 'bb_can_flush_rewrite_rules_now' );
		remove_all_filters( 'bb_get_rewrite_rules_version' );
		delete_option( 'bb_rewrite_rules_version' );
		$this->set_permalink_structure( $this->old_permalink_structure );

		parent::tear_down();
	}

	/**
	 * Count a rebuild of the rewrite rules.
	 */
	public function count_flush() {
		$this->flushes++;
	}

	/**
	 * Store the current marker, as after a completed rebuild.
	 */
	protected function store_current_marker() {
		update_option( 'bb_rewrite_rules_version', bb_get_rewrite_rules_version(), true );
		$this->flushes = 0;
	}

	/**
	 * Upgrader `hook_extra` shapes that are a Platform update.
	 *
	 * @return array
	 */
	public function data_platform_update_shapes() {
		return array(
			'bulk'   => array(
				array(
					'action'  => 'update',
					'type'    => 'plugin',
					'bulk'    => true,
					'plugins' => array( 'akismet/akismet.php', 'buddyboss-platform/bp-loader.php' ),
				),
			),
			'single' => array(
				array(
					'action' => 'update',
					'type'   => 'plugin',
					'plugin' => 'buddyboss-platform/bp-loader.php',
				),
			),
		);
	}

	/**
	 * A Platform update asks the next web request to rebuild the rules and does not flush in the upgrader process.
	 *
	 * @dataProvider data_platform_update_shapes
	 *
	 * @param array $options Upgrader `hook_extra`.
	 */
	public function test_platform_update_defers_flush( $options ) {
		$this->store_current_marker();
		update_option( '_bb_is_update', 1 );

		bb_plugin_upgrade_function_callback( null, $options );

		$this->assertSame( 0, $this->flushes, 'The upgrader process must not rebuild the rewrite rules.' );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ), 'The next web request must find the marker out of date.' );
		$this->assertFalse( (bool) get_option( '_bb_is_update' ), 'The update popup flag is still reset.' );
	}

	/**
	 * Upgrader `hook_extra` shapes that are not a Platform update.
	 *
	 * @return array
	 */
	public function data_other_upgrader_shapes() {
		return array(
			'other plugin bulk'   => array(
				array(
					'action'  => 'update',
					'type'    => 'plugin',
					'plugins' => array( 'akismet/akismet.php' ),
				),
			),
			'other plugin single' => array(
				array(
					'action' => 'update',
					'type'   => 'plugin',
					'plugin' => 'akismet/akismet.php',
				),
			),
			'zip install'         => array(
				array(
					'action' => 'install',
					'type'   => 'plugin',
				),
			),
			'theme update'        => array(
				array(
					'action' => 'update',
					'type'   => 'theme',
					'themes' => array( 'buddyboss-theme' ),
				),
			),
			'empty'               => array( array() ),
		);
	}

	/**
	 * Other upgrades leave the marker alone.
	 *
	 * @dataProvider data_other_upgrader_shapes
	 *
	 * @param array $options Upgrader `hook_extra`.
	 */
	public function test_other_upgrades_do_not_touch_the_marker( $options ) {
		$this->store_current_marker();

		bb_plugin_upgrade_function_callback( null, $options );

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( bb_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * The rules are rebuilt once in a web request when the marker is out of date.
	 */
	public function test_web_request_rebuilds_once_when_marker_is_out_of_date() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bb_defer_rewrite_rules_flush();

		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bb_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );

		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes, 'A matching marker must not rebuild again.' );
	}

	/**
	 * A version change (any update path, including file deploys) is enough to rebuild.
	 */
	public function test_version_change_rebuilds_without_upgrader() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();

		add_filter(
			'bb_get_rewrite_rules_version',
			function ( $version ) {
				return $version . '-next';
			}
		);

		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( BP_PLATFORM_VERSION . '-next', get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * A site without a stored marker (fresh install or first load of this version) rebuilds once.
	 */
	public function test_missing_marker_rebuilds_once() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		delete_option( 'bb_rewrite_rules_version' );

		bb_maybe_flush_rewrite_rules();
		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bb_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * A command-line process never rebuilds, whether or not WP_CLI is defined.
	 */
	public function test_command_line_process_does_not_rebuild() {
		$this->assertSame( 'cli', PHP_SAPI );
		$this->assertFalse( bb_can_flush_rewrite_rules_now() );

		bb_defer_rewrite_rules_flush();
		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ), 'The rebuild is left for a web request.' );
	}

	/**
	 * No rebuild while WordPress is installing, even in a web request.
	 */
	public function test_installing_does_not_rebuild() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bb_defer_rewrite_rules_flush();

		wp_installing( true );
		bb_maybe_flush_rewrite_rules();
		wp_installing( false );

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * When another request stored the marker first, this request does not rebuild again.
	 */
	public function test_request_that_loses_the_claim_does_not_rebuild() {
		global $wpdb;

		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bb_defer_rewrite_rules_flush();

		// This request has '' in its options cache. Another request stores the marker in the database.
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
		$wpdb->update(
			$wpdb->options,
			array( 'option_value' => bb_get_rewrite_rules_version() ),
			array( 'option_name' => 'bb_rewrite_rules_version' )
		);

		bb_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
	}

	/**
	 * The marker row is kept and autoloaded, so checking it on every request costs no query.
	 */
	public function test_marker_is_kept_and_autoloaded() {
		global $wpdb;

		bb_defer_rewrite_rules_flush();

		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", 'bb_rewrite_rules_version' ) );

		$this->assertContains( $autoload, array( 'yes', 'on' ) );
	}

	/**
	 * The CLI-safe flush defers from the command line.
	 */
	public function test_flush_or_defer_defers_from_command_line() {
		$this->store_current_marker();

		bb_flush_rewrite_rules_or_defer();

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * The CLI-safe flush flushes immediately in a web request and leaves the marker alone.
	 */
	public function test_flush_or_defer_flushes_in_web_request() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();

		bb_flush_rewrite_rules_or_defer();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bb_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * The rewrite rule check runs on wp_loaded, after every plugin registered its rules on init.
	 */
	public function test_check_is_hooked_on_wp_loaded() {
		$this->assertSame( 10, has_action( 'wp_loaded', 'bb_maybe_flush_rewrite_rules' ) );
	}
}
