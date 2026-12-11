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
	 * Callback run inside each rebuild, to stand for another process writing meanwhile.
	 *
	 * @var callable|null
	 */
	protected $on_flush = null;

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
		remove_all_filters( 'pre_update_option_bb_rewrite_rules_version' );
		$this->on_flush = null;
		delete_option( 'bb_rewrite_rules_version' );
		$this->set_permalink_structure( $this->old_permalink_structure );

		parent::tear_down();
	}

	/**
	 * Count a rebuild of the rewrite rules.
	 */
	public function count_flush() {
		$this->flushes++;

		if ( $this->on_flush ) {
			call_user_func( $this->on_flush );
		}
	}

	/**
	 * Read the marker row from the database, past every cache.
	 *
	 * @return string|null
	 */
	protected function db_marker() {
		global $wpdb;

		// get_var() returns null for an empty value, so read the row to tell '' from a missing row.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'bb_rewrite_rules_version' ), ARRAY_A );

		return $row ? $row['option_value'] : null;
	}

	/**
	 * Write the marker row directly, as another process would.
	 *
	 * @param string $value Value to store.
	 */
	protected function write_marker_row( $value ) {
		global $wpdb;

		$wpdb->update(
			$wpdb->options,
			array( 'option_value' => $value ),
			array( 'option_name' => 'bb_rewrite_rules_version' )
		);
	}

	/**
	 * Count the queries a rewrite check sends.
	 *
	 * @return int
	 */
	protected function count_check_queries() {
		global $wpdb;

		$before = $wpdb->num_queries;
		bboss_maybe_flush_rewrite_rules();

		return $wpdb->num_queries - $before;
	}

	/**
	 * Store the current marker, as after a completed rebuild.
	 */
	protected function store_current_marker() {
		update_option( 'bb_rewrite_rules_version', bboss_get_rewrite_rules_version(), true );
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

		bboss_plugin_upgrade_function_callback( null, $options );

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

		bboss_plugin_upgrade_function_callback( null, $options );

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * The rules are rebuilt once in a web request when the marker is out of date.
	 */
	public function test_web_request_rebuilds_once_when_marker_is_out_of_date() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );

		bboss_maybe_flush_rewrite_rules();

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

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( BBOSS_PLATFORM_VERSION . '-next', get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * A site without a stored marker (fresh install or first load of this version) rebuilds once.
	 */
	public function test_missing_marker_rebuilds_once() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		delete_option( 'bb_rewrite_rules_version' );

		bboss_maybe_flush_rewrite_rules();
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * A command-line process never rebuilds, whether or not WP_CLI is defined.
	 */
	public function test_command_line_process_does_not_rebuild() {
		$this->assertSame( 'cli', PHP_SAPI );
		$this->assertFalse( bboss_can_flush_rewrite_rules_now() );

		bboss_defer_rewrite_rules_flush();
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ), 'The rebuild is left for a web request.' );
	}

	/**
	 * No rebuild while WordPress is installing, even in a web request.
	 */
	public function test_installing_does_not_rebuild() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();

		wp_installing( true );
		bboss_maybe_flush_rewrite_rules();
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
		bboss_defer_rewrite_rules_flush();

		// This request has '' in its options cache. Another request stores the marker in the database.
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
		$wpdb->update(
			$wpdb->options,
			array( 'option_value' => bboss_get_rewrite_rules_version() ),
			array( 'option_name' => 'bb_rewrite_rules_version' )
		);

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
	}

	/**
	 * The marker row is kept and autoloaded, so checking it on every request costs no query.
	 */
	public function test_marker_is_kept_and_autoloaded() {
		global $wpdb;

		bboss_defer_rewrite_rules_flush();

		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", 'bb_rewrite_rules_version' ) );

		$this->assertContains( $autoload, array( 'yes', 'on' ) );
	}

	/**
	 * The CLI-safe flush defers from the command line.
	 */
	public function test_flush_or_defer_defers_from_command_line() {
		$this->store_current_marker();

		bboss_flush_rewrite_rules_or_defer();

		$this->assertSame( 0, $this->flushes );
		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * The CLI-safe flush flushes immediately in a web request and leaves the marker alone.
	 */
	public function test_flush_or_defer_flushes_in_web_request() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();

		bboss_flush_rewrite_rules_or_defer();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );
	}

	/**
	 * A claim started less than a minute ago is skipped; an older claim (the request died) is rebuilt.
	 */
	public function test_fresh_claim_skips_and_stale_claim_rebuilds() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$version = bboss_get_rewrite_rules_version();

		update_option( 'bb_rewrite_rules_version', $version . '|rebuilding:' . ( time() - 30 ), true );
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes, 'A claim from 30 seconds ago is still running.' );

		update_option( 'bb_rewrite_rules_version', $version . '|rebuilding:' . ( time() - 61 ), true );
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes, 'A claim older than a minute is rebuilt.' );
		$this->assertSame( $version, $this->db_marker() );
	}

	/**
	 * A running claim for an older marker does not block the rebuild for the current one.
	 */
	public function test_claim_for_old_marker_does_not_block() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		update_option( 'bb_rewrite_rules_version', 'old-version|rebuilding:' . time(), true );

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), $this->db_marker() );
	}

	/**
	 * When another request stores the same claim in the same second, this request does not rebuild and drops its cache.
	 */
	public function test_same_second_claim_loses_and_drops_cache() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();

		// Another request stores the identical claim between this request's row read and its claim.
		add_filter(
			'pre_update_option_bb_rewrite_rules_version',
			function ( $value ) {
				if ( false !== strpos( (string) $value, '|rebuilding:' ) ) {
					$this->write_marker_row( $value );
				}

				return $value;
			}
		);

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
		$this->assertFalse( wp_cache_get( 'alloptions', 'options' ), 'The cached options are dropped after losing the claim.' );
	}

	/**
	 * A cached marker older than the row (persistent cache after a database import) is repaired without a rebuild.
	 */
	public function test_stale_cached_marker_is_repaired_without_rebuild() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();

		$alloptions                             = wp_load_alloptions();
		$alloptions['bb_rewrite_rules_version'] = 'stale-old';
		wp_cache_set( 'alloptions', $alloptions, 'options' );

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
		$this->assertFalse( wp_cache_get( 'alloptions', 'options' ), 'The stale cached options are dropped.' );

		// The next request reloads the options once, then the check costs no query.
		wp_load_alloptions();
		$this->assertSame( 0, $this->count_check_queries() );
	}

	/**
	 * A cached "option does not exist" entry older than the row is repaired without a rebuild.
	 */
	public function test_stale_notoptions_is_repaired_without_rebuild() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();

		$alloptions = wp_load_alloptions();
		unset( $alloptions['bb_rewrite_rules_version'] );
		wp_cache_set( 'alloptions', $alloptions, 'options' );
		wp_cache_set( 'notoptions', array( 'bb_rewrite_rules_version' => true ), 'options' );

		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 0, $this->flushes );
		$this->assertFalse( wp_cache_get( 'notoptions', 'options' ) );
	}

	/**
	 * The check costs no query when the marker matches or another request's claim is running.
	 */
	public function test_steady_state_and_running_claim_cost_no_query() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		$this->store_current_marker();
		wp_load_alloptions();

		$this->assertSame( 0, $this->count_check_queries(), 'Matching marker.' );

		update_option( 'bb_rewrite_rules_version', bboss_get_rewrite_rules_version() . '|rebuilding:' . time(), true );

		$this->assertSame( 0, $this->count_check_queries(), 'Running claim.' );
		$this->assertSame( 0, $this->flushes );
	}

	/**
	 * After a rebuild the cached marker matches the row, so the next check costs no query.
	 */
	public function test_rebuild_updates_cached_marker() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();
		wp_load_alloptions();

		bboss_maybe_flush_rewrite_rules();

		$alloptions = wp_cache_get( 'alloptions', 'options' );

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( bboss_get_rewrite_rules_version(), $this->db_marker() );
		$this->assertSame( bboss_get_rewrite_rules_version(), $alloptions['bb_rewrite_rules_version'] );
		$this->assertSame( 0, $this->count_check_queries() );
	}

	/**
	 * A defer stored after a rebuild finished is picked up by the next request.
	 */
	public function test_defer_after_rebuild_rebuilds_again() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();

		bboss_maybe_flush_rewrite_rules();
		bboss_defer_rewrite_rules_flush();
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 2, $this->flushes );
	}

	/**
	 * A defer stored by another process while this request rebuilds is kept, and the next request rebuilds.
	 */
	public function test_defer_during_rebuild_is_kept_and_next_request_rebuilds() {
		add_filter( 'bb_can_flush_rewrite_rules_now', '__return_true' );
		bboss_defer_rewrite_rules_flush();

		// A WP-CLI process (bb_defer_rewrite_rules_flush()) stores '' while this request is rebuilding.
		$this->on_flush = function () {
			$this->write_marker_row( '' );
		};

		bboss_maybe_flush_rewrite_rules();
		$this->on_flush = null;

		$this->assertSame( 1, $this->flushes );
		$this->assertSame( '', $this->db_marker(), 'The defer written during the rebuild must survive.' );
		$this->assertFalse( wp_cache_get( 'alloptions', 'options' ), 'The cached options are dropped, so the next request reads the defer.' );

		// The next request.
		bboss_maybe_flush_rewrite_rules();

		$this->assertSame( 2, $this->flushes, 'The next request rebuilds for the defer.' );
		$this->assertSame( bboss_get_rewrite_rules_version(), $this->db_marker() );
	}

	/**
	 * Upgrader shapes that are not a Platform update leave the marker alone; a string `plugins` still counts.
	 */
	public function test_upgrader_edge_shapes() {
		$this->store_current_marker();

		$shapes = array(
			array( 'type' => 'plugin' ),
			array(
				'action'  => 'update',
				'type'    => 'plugin',
				'plugins' => array( 'buddyboss-platform-pro/buddyboss-platform-pro.php' ),
			),
		);

		foreach ( $shapes as $options ) {
			bboss_plugin_upgrade_function_callback( null, $options );
		}

		$this->assertSame( bboss_get_rewrite_rules_version(), get_option( 'bb_rewrite_rules_version' ) );

		bboss_plugin_upgrade_function_callback(
			null,
			array(
				'action'  => 'update',
				'type'    => 'plugin',
				'plugins' => 'buddyboss-platform/bp-loader.php',
			)
		);

		$this->assertSame( '', get_option( 'bb_rewrite_rules_version' ) );
		$this->assertSame( 0, $this->flushes );
	}

	/**
	 * The rewrite rule check runs on wp_loaded, after every plugin registered its rules on init.
	 */
	public function test_check_is_hooked_on_wp_loaded() {
		$this->assertSame( 10, has_action( 'wp_loaded', 'bboss_maybe_flush_rewrite_rules' ) );
	}
}
