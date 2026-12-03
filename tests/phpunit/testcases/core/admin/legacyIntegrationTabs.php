<?php
/**
 * Tests for third-party BP_Admin_Integration_tab screens (PROD-10900).
 *
 * Third-party plugins (e.g. Amelia) register BP_Admin_Integration_tab
 * subclasses that rendered on `admin.php?page=bp-integrations&tab={tab}`
 * before 3.0.0. These tests cover the admin request chain for that URL:
 * the admin_menu redirect, the bp_admin_init save and the admin_init route.
 *
 * @package BuddyBoss\Tests
 */

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound -- Test helpers live next to the test class.

/**
 * Exception used to stop a redirect inside a test (wp_safe_redirect() is followed by exit).
 */
class BB_Tests_Legacy_Integration_Tabs_Redirect extends Exception {

	/**
	 * Redirect location.
	 *
	 * @var string
	 */
	public $location = '';

	/**
	 * Constructor.
	 *
	 * @param string $location Redirect location.
	 */
	public function __construct( $location ) {
		parent::__construct( 'redirect' );
		$this->location = $location;
	}
}

/**
 * @group core
 * @group admin
 * @group integrations
 */
class BB_Tests_Admin_Legacy_Integration_Tabs extends BP_UnitTestCase {

	/**
	 * Fixture tab slug.
	 *
	 * @var string
	 */
	const TAB = 'prod10900-third-party';

	/**
	 * Fixture plugin basename used as the tab's required plugin.
	 *
	 * @var string
	 */
	const PLUGIN = 'prod10900-third-party/prod10900-third-party.php';

	/**
	 * Admin globals saved before each test.
	 *
	 * @var array
	 */
	protected $saved_globals = array();

	/**
	 * Previous current user ID.
	 *
	 * @var int
	 */
	protected $old_user_id = 0;

	/**
	 * Number of times bp_integrations_{tab}_setting_saved fired.
	 *
	 * @var int
	 */
	protected $saved_hook_count = 0;

	/**
	 * Load the BuddyBoss admin before the first test saves the hook snapshot,
	 * so the admin hooks survive the per-test hook restore.
	 */
	public static function wpSetUpBeforeClass() {
		if ( empty( buddypress()->admin ) ) {
			set_current_screen( 'dashboard' );
			if ( ! function_exists( 'bp_admin' ) ) {
				require_once BP_PLUGIN_DIR . 'bp-core/bp-core-admin.php';
			}
			bp_admin();
			set_current_screen( 'front' );
		}
	}

	public function set_up() {
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		set_current_screen( 'dashboard' );

		if ( empty( buddypress()->admin ) ) {
			if ( ! function_exists( 'bp_admin' ) ) {
				require_once BP_PLUGIN_DIR . 'bp-core/bp-core-admin.php';
			}
			bp_admin();
		}

		require_once BP_PLUGIN_DIR . 'bp-core/classes/class-bp-admin-tab.php';
		require_once BP_PLUGIN_DIR . 'bp-core/classes/class-bp-admin-integration-tab.php';
		require_once BP_TESTS_DIR . 'assets/legacy-integration-tab.php';

		foreach ( array( 'menu', 'submenu', '_registered_pages', 'admin_page_hooks', '_wp_submenu_nopriv', '_wp_menu_nopriv', '_parent_pages', 'bp_admin_integration_tabs', 'wp_settings_fields', 'wp_settings_sections' ) as $global ) {
			$this->saved_globals[ $global ] = isset( $GLOBALS[ $global ] ) ? $GLOBALS[ $global ] : null;
		}

		$GLOBALS['menu']                      = array();
		$GLOBALS['submenu']                   = array();
		$GLOBALS['_registered_pages']         = array();
		$GLOBALS['admin_page_hooks']          = array();
		$GLOBALS['_wp_submenu_nopriv']        = array();
		$GLOBALS['_wp_menu_nopriv']           = array();
		$GLOBALS['_parent_pages']             = array();
		$GLOBALS['bp_admin_integration_tabs'] = array();

		$this->old_user_id = get_current_user_id();
		$admin_id          = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		wp_set_current_user( $admin_id );

		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();

		$this->saved_hook_count = 0;

		add_filter( 'option_active_plugins', array( $this, 'filter_active_plugins' ) );
		add_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );
		add_action( 'bp_integrations_' . self::TAB . '_setting_saved', array( $this, 'count_saved_hook' ) );
	}

	public function tear_down() {
		remove_filter( 'option_active_plugins', array( $this, 'filter_active_plugins' ) );
		remove_filter( 'wp_redirect', array( $this, 'throw_on_redirect' ), 1 );
		remove_action( 'bp_integrations_' . self::TAB . '_setting_saved', array( $this, 'count_saved_hook' ) );
		remove_all_filters( 'bb_legacy_integration_tabs_mapping', 1000 );

		foreach ( $this->saved_globals as $global => $value ) {
			$GLOBALS[ $global ] = $value;
		}

		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();

		wp_set_current_user( $this->old_user_id );
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * Mark the fixture plugin as active.
	 *
	 * @param array $plugins Active plugins.
	 * @return array
	 */
	public function filter_active_plugins( $plugins ) {
		$plugins   = (array) $plugins;
		$plugins[] = self::PLUGIN;
		return $plugins;
	}

	/**
	 * Stop the request at a redirect.
	 *
	 * @param string $location Redirect location.
	 * @throws BB_Tests_Legacy_Integration_Tabs_Redirect Always.
	 */
	public function throw_on_redirect( $location ) {
		throw new BB_Tests_Legacy_Integration_Tabs_Redirect( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test-only exception, never output.
	}

	/**
	 * Count bp_integrations_{tab}_setting_saved calls.
	 */
	public function count_saved_hook() {
		++$this->saved_hook_count;
	}

	/**
	 * Map the fixture tab to a Settings 2.0 route, like Pro does for Zoom.
	 *
	 * @param array $tabs Mapping.
	 * @return array
	 */
	public function map_fixture_tab( $tabs ) {
		$tabs[ self::TAB ] = 'zoom';
		return $tabs;
	}

	/**
	 * Register the third-party fixture tab the pre-3.0 way.
	 *
	 * @param string $tab_name Tab slug.
	 * @return BP_Admin_Integration_tab
	 */
	protected function register_tab( $tab_name = self::TAB ) {
		return new BB_Tests_Legacy_Integration_Fixture_Tab(
			$tab_name,
			'Fixture Booking',
			array( 'required_plugin' => self::PLUGIN )
		);
	}

	/**
	 * Run the admin request chain for a URL and return the redirect location, if any.
	 *
	 * Order matches wp-admin/admin.php: admin_menu (menus, then the PHP_INT_MAX
	 * redirect), then admin_init (tabs register on bp_admin_init, save at
	 * bp_admin_init:100, route at admin_init:999).
	 *
	 * @param array    $get       Query args.
	 * @param callable $on_init   Called where bp_admin_init registers tabs.
	 * @return string Redirect location, or '' when the request renders.
	 */
	protected function run_request( $get, $on_init = null ) {
		$_GET     = $get;
		$_REQUEST = array_merge( $get, $_POST );

		try {
			buddypress()->admin->admin_menus();
			bb_redirect_bp_settings_before_permission_check();

			$tab = null;
			if ( $on_init ) {
				$tab = call_user_func( $on_init );
			}
			if ( $tab instanceof BP_Admin_Tab ) {
				$tab->maybe_save_admin_settings();
			}

			bb_admin_legacy_integrations_route();
		} catch ( BB_Tests_Legacy_Integration_Tabs_Redirect $redirect ) {
			return $redirect->location;
		}

		return '';
	}

	/**
	 * Whether the Plugin Integrations row is in the BuddyBoss submenu.
	 *
	 * @return bool
	 */
	protected function has_menu_row() {
		$parent = buddypress()->admin->settings_page;
		if ( empty( $GLOBALS['submenu'][ $parent ] ) ) {
			return false;
		}
		foreach ( $GLOBALS['submenu'][ $parent ] as $row ) {
			if ( isset( $row[2] ) && 'bp-integrations' === $row[2] ) {
				return true;
			}
		}
		return false;
	}

	public function test_unmapped_third_party_tab_renders_and_page_is_registered() {
		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => self::TAB,
			),
			array( $this, 'register_tab' )
		);

		$this->assertSame( '', $location, 'A registered third-party tab must not be redirected.' );
		$this->assertTrue( bb_is_legacy_integrations_page_registered() );
		$this->assertTrue( $this->has_menu_row(), 'The Plugin Integrations menu item stays when a third-party tab exists.' );
		$this->assertSame( array( self::TAB ), array_keys( bb_get_legacy_integration_screen_tabs() ) );

		ob_start();
		bb_admin_legacy_integrations_screen();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'name="prod10900_fixture_enabled"', $html );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
		$this->assertStringContainsString( "name='option_page' value='" . self::TAB . "'", $html, 'settings_fields() outputs option_page for the tab.' );
		$this->assertStringContainsString( 'tab=' . self::TAB, $html );
	}

	public function test_bare_page_opens_first_third_party_tab() {
		$location = $this->run_request(
			array( 'page' => 'bp-integrations' ),
			array( $this, 'register_tab' )
		);

		$this->assertStringContainsString( 'page=bp-integrations', $location );
		$this->assertStringContainsString( 'tab=' . self::TAB, $location );
	}

	public function test_mapped_tab_still_redirects_to_settings_route() {
		add_filter( 'bb_legacy_integration_tabs_mapping', array( $this, 'map_fixture_tab' ), 1000 );

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => self::TAB,
			),
			array( $this, 'register_tab' )
		);

		$this->assertStringContainsString( 'page=bb-settings', $location );
		$this->assertStringContainsString( 'tab=zoom', $location );
	}

	public function test_mapped_tab_is_left_out_of_screen_tabs_and_default_tab() {
		$mapped_tab = 'prod10900-mapped';

		add_filter(
			'bb_legacy_integration_tabs_mapping',
			function ( $tabs ) use ( $mapped_tab ) {
				$tabs[ $mapped_tab ] = 'zoom';
				return $tabs;
			},
			1000
		);

		// Registered first with the same order, so it would be the default tab if it were not excluded.
		$register = function () use ( $mapped_tab ) {
			$this->register_tab( $mapped_tab );
			return $this->register_tab();
		};

		$location = $this->run_request( array( 'page' => 'bp-integrations' ), $register );

		$this->assertStringContainsString( 'tab=' . self::TAB, $location, 'The bare page opens the unmapped tab, not the mapped one.' );
		$this->assertSame( array( self::TAB ), array_keys( bb_get_legacy_integration_screen_tabs() ) );
		$this->assertSame( array( self::TAB ), array_keys( bb_get_legacy_integration_screen_tabs( false ) ) );
	}

	public function test_unregistered_tab_still_redirects_to_settings_and_keeps_extra_args() {
		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'not-a-registered-tab',
				'foo'  => 'bar',
			),
			array( $this, 'register_tab' )
		);

		$this->assertStringContainsString( 'page=bb-settings', $location );
		$this->assertStringNotContainsString( 'not-a-registered-tab', $location );
		$this->assertStringContainsString( 'foo=bar', $location );
	}

	public function test_without_third_party_tabs_menu_item_is_removed_and_page_redirects() {
		$location = $this->run_request( array( 'page' => 'bp-integrations' ) );

		$this->assertStringContainsString( 'page=bb-settings', $location );
		$this->assertStringNotContainsString( 'page=bp-integrations', $location );
		$this->assertFalse( $this->has_menu_row(), 'No third-party tab: no Plugin Integrations menu item.' );
	}

	public function test_first_party_tab_slug_is_not_rendered() {
		$register_first_party = function () {
			return $this->register_tab( 'bp-compatibility' );
		};

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'bp-compatibility',
			),
			$register_first_party
		);

		$this->assertStringContainsString( 'page=bb-settings', $location );
		$this->assertSame( array(), bb_get_legacy_integration_screen_tabs() );
	}

	public function test_user_without_capability_keeps_old_redirect() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => self::TAB,
			),
			array( $this, 'register_tab' )
		);

		$this->assertFalse( bb_is_legacy_integrations_page_registered() );
		$this->assertStringContainsString( 'page=bb-settings', $location );
	}

	public function test_save_persists_option_and_fires_saved_hook() {
		$_POST = array(
			'option_page'               => self::TAB,
			'action'                    => 'update',
			'_wpnonce'                  => wp_create_nonce( self::TAB . '-options' ),
			'prod10900_fixture_enabled' => '1',
			'prod10900_fixture_label'   => 'Bookings <b>tab</b>',
			'submit'                    => 'Save Settings',
		);

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => self::TAB,
			),
			array( $this, 'register_tab' )
		);

		$this->assertStringContainsString( 'page=bp-integrations', $location, 'Save redirects back to the same tab.' );
		$this->assertStringContainsString( 'tab=' . self::TAB, $location );
		$this->assertStringContainsString( 'updated=true', $location );
		$this->assertSame( '1', (string) bp_get_option( 'prod10900_fixture_enabled' ) );
		$this->assertSame( 'Bookings tab', bp_get_option( 'prod10900_fixture_label' ) );
		$this->assertSame( 1, $this->saved_hook_count, 'bp_integrations_{tab}_setting_saved fires once.' );
	}

	/**
	 * Register the hidden third-party fixture tab.
	 *
	 * @param string $tab_name Tab slug.
	 * @return BP_Admin_Integration_tab
	 */
	protected function register_hidden_tab( $tab_name = 'prod10900-third-party-hidden' ) {
		return new BB_Tests_Legacy_Integration_Hidden_Fixture_Tab(
			$tab_name,
			'Fixture Hidden',
			array( 'required_plugin' => self::PLUGIN )
		);
	}

	/**
	 * Render the Plugin Integrations screen.
	 *
	 * @return string
	 */
	protected function render_screen() {
		ob_start();
		bb_admin_legacy_integrations_screen();
		return ob_get_clean();
	}

	public function test_route_runs_on_admin_init_after_tab_save() {
		if ( false === has_action( 'admin_menu', 'bb_redirect_bp_settings_before_permission_check' ) ) {
			$this->markTestSkipped( 'The admin hooks were added after an earlier test class saved the hook snapshot.' );
		}

		$this->assertSame( 999, has_action( 'admin_init', 'bb_admin_legacy_integrations_route' ), 'The route must run after bp_admin_init registers and saves the tabs.' );
		$this->assertSame( PHP_INT_MAX, has_action( 'admin_menu', 'bb_redirect_bp_settings_before_permission_check' ) );
	}

	public function test_first_party_tab_is_left_out_of_screen_tabs_and_nav() {
		$register = function () {
			$this->register_tab( 'bp-compatibility' );
			return $this->register_tab();
		};

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => self::TAB,
			),
			$register
		);

		$this->assertSame( '', $location );
		$this->assertSame( array( self::TAB ), array_keys( bb_get_legacy_integration_screen_tabs( false ) ) );

		$html = $this->render_screen();

		$this->assertStringContainsString( 'tab=' . self::TAB, $html, 'The third-party tab is linked from the nav.' );
		$this->assertStringNotContainsString( 'tab=bp-compatibility', $html, 'A BuddyBoss-owned tab is not linked from the Plugin Integrations nav.' );
	}

	public function test_hidden_tab_opens_from_its_url_but_is_not_in_nav() {
		$register = function () {
			$this->register_tab();
			return $this->register_hidden_tab();
		};

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'prod10900-third-party-hidden',
			),
			$register
		);

		$this->assertSame( '', $location, 'A registered hidden tab opens from its own URL, as before 3.0.0.' );
		$this->assertSame( array( self::TAB ), array_keys( bb_get_legacy_integration_screen_tabs() ), 'Visible tabs only by default.' );

		$html = $this->render_screen();

		$this->assertStringContainsString( "name='option_page' value='prod10900-third-party-hidden'", $html, 'The hidden tab form renders.' );
		$this->assertStringContainsString( 'tab=' . self::TAB, $html );
		$this->assertStringNotContainsString( 'href="' . esc_url( bp_core_admin_integrations_url( 'prod10900-third-party-hidden' ) ) . '"', $html, 'The hidden tab is not linked from the nav.' );
	}

	public function test_bare_page_skips_hidden_tab_with_lower_order() {
		$register = function () {
			$this->register_hidden_tab( 'aaa-hidden' )->tab_order = 1;
			return $this->register_tab();
		};

		$location = $this->run_request( array( 'page' => 'bp-integrations' ), $register );

		$this->assertStringContainsString( 'tab=' . self::TAB, $location );
		$this->assertStringNotContainsString( 'aaa-hidden', $location );
	}

	public function test_only_hidden_tab_removes_menu_item_but_url_still_opens() {
		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'prod10900-third-party-hidden',
			),
			array( $this, 'register_hidden_tab' )
		);

		$this->assertSame( '', $location );
		$this->assertFalse( $this->has_menu_row(), 'No visible third-party tab: no menu item.' );
		$this->assertTrue( bb_is_legacy_integrations_page_registered(), 'The page stays registered so the URL still opens.' );
	}

	public function test_hidden_tab_save_returns_to_the_same_tab() {
		$_POST = array(
			'option_page'               => 'prod10900-third-party-hidden',
			'action'                    => 'update',
			'_wpnonce'                  => wp_create_nonce( 'prod10900-third-party-hidden-options' ),
			'prod10900_fixture_enabled' => '1',
			'prod10900_fixture_label'   => 'Hidden label',
			'submit'                    => 'Save Settings',
		);

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'prod10900-third-party-hidden',
			),
			array( $this, 'register_hidden_tab' )
		);

		$this->assertStringContainsString( 'tab=prod10900-third-party-hidden', $location );
		$this->assertStringContainsString( 'updated=true', $location );
		$this->assertSame( 'Hidden label', bp_get_option( 'prod10900_fixture_label' ) );
	}

	public function test_padded_tab_redirects_to_canonical_url() {
		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => ' ' . self::TAB,
			),
			array( $this, 'register_tab' )
		);

		$this->assertStringContainsString( 'page=bp-integrations', $location );
		$this->assertStringContainsString( 'tab=' . self::TAB, $location );
		$this->assertStringNotContainsString( 'tab=+', $location );
		$this->assertStringNotContainsString( 'tab=%20', $location );
	}

	public function test_screen_does_not_print_its_own_saved_notice() {
		$this->run_request(
			array(
				'page'    => 'bp-integrations',
				'tab'     => self::TAB,
				'updated' => 'true',
			),
			array( $this, 'register_tab' )
		);

		$html = $this->render_screen();

		$this->assertStringContainsString( 'name="prod10900_fixture_enabled"', $html );
		$this->assertStringNotContainsString( 'notice-success', $html, 'bb_core_settings_saved_notice() prints the saved notice; the screen must not add a second one.' );
	}

	public function test_inactive_required_plugin_renders_intro_template() {
		$intro = tempnam( sys_get_temp_dir(), 'bbintro' );
		file_put_contents( $intro, '<p class="prod10900-intro">Install the plugin</p>' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.

		$register = function () use ( $intro ) {
			return new BB_Tests_Legacy_Integration_Fixture_Tab(
				'prod10900-inactive',
				'Fixture Inactive',
				array(
					'required_plugin' => 'not-active/not-active.php',
					'intro_template'  => $intro,
				)
			);
		};

		$location = $this->run_request(
			array(
				'page' => 'bp-integrations',
				'tab'  => 'prod10900-inactive',
			),
			$register
		);
		$html     = $this->render_screen();
		unlink( $intro ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Test fixture.

		$this->assertSame( '', $location );
		$this->assertStringContainsString( 'prod10900-intro', $html );
		$this->assertStringNotContainsString( 'name="prod10900_fixture_enabled"', $html );
	}
}
