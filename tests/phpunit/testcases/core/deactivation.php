<?php
/**
 * BuddyBoss core deactivation tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Tests for bboss_deactivation().
 *
 * Deactivating the plugin must never change the active theme. The theme is
 * faked through the raw `template` / `stylesheet` options, not through the
 * `template` / `stylesheet` filters: the test environment's WP_DEFAULT_THEME
 * is also the installed theme, so a filter-only fixture would leave the raw
 * options equal to what switch_theme() writes and could never fail.
 *
 * @group core
 * @group deactivation
 */
class BP_Tests_Core_Deactivation extends BP_UnitTestCase {

	/**
	 * Sentinel value seeded into the theme root options.
	 *
	 * @var string
	 */
	const ROOT_SENTINEL = '/bb-tests-sentinel-theme-root';

	/**
	 * Seed the raw theme options and return a snapshot of them.
	 *
	 * @param string $template   Parent theme slug.
	 * @param string $stylesheet Active (child) theme slug.
	 *
	 * @return array
	 */
	protected function seed_theme( $template, $stylesheet ) {
		update_option( 'template', $template );
		update_option( 'stylesheet', $stylesheet );
		update_option( 'template_root', self::ROOT_SENTINEL );
		update_option( 'stylesheet_root', self::ROOT_SENTINEL );

		return $this->theme_options();
	}

	/**
	 * Read the theme options that a theme switch writes.
	 *
	 * @return array
	 */
	protected function theme_options() {
		return array(
			'template'        => get_option( 'template' ),
			'stylesheet'      => get_option( 'stylesheet' ),
			'template_root'   => get_option( 'template_root' ),
			'stylesheet_root' => get_option( 'stylesheet_root' ),
			'theme_switched'  => get_option( 'theme_switched' ),
		);
	}

	/**
	 * Run bboss_deactivation() and assert the theme is untouched and both public hooks fire once.
	 *
	 * @param array $before Theme options captured before the call.
	 */
	protected function assert_deactivation_keeps_theme( $before ) {
		$switched = did_action( 'switch_theme' );
		$deact    = did_action( 'bp_deactivation' );
		$legacy   = did_action( 'bp_loader_deactivate' );

		bboss_deactivation();

		$this->assertSame( $before, $this->theme_options(), 'Deactivation changed the theme options.' );
		$this->assertSame( $switched, did_action( 'switch_theme' ), 'Deactivation switched the theme.' );
		$this->assertSame( $deact + 1, did_action( 'bp_deactivation' ) );
		$this->assertSame( $legacy + 1, did_action( 'bp_loader_deactivate' ) );
	}

	/**
	 * Deactivating with bp-default active keeps bp-default and does not fire switch_theme.
	 */
	public function test_bp_deactivation_does_not_switch_bp_default_theme() {
		$before = $this->seed_theme( 'bp-default', 'bp-default' );

		// Positive control: the fixture really makes bp-default the active theme.
		$this->assertSame( 'bp-default', get_template() );
		$this->assertSame( 'bp-default', get_stylesheet() );

		$this->assert_deactivation_keeps_theme( $before );
	}

	/**
	 * Deactivating with a bp-default child theme active keeps the child theme.
	 */
	public function test_bp_deactivation_does_not_switch_bp_default_child_theme() {
		$before = $this->seed_theme( 'bp-default', 'bp-default-child' );

		$this->assertSame( 'bp-default', get_template() );
		$this->assertSame( 'bp-default-child', get_stylesheet() );

		$this->assert_deactivation_keeps_theme( $before );
	}

	/**
	 * Control: an unrelated theme is kept and both public hooks still fire.
	 */
	public function test_bp_deactivation_keeps_unrelated_theme() {
		$before = $this->seed_theme( 'buddyboss-theme', 'buddyboss-theme-child' );

		$this->assertSame( 'buddyboss-theme-child', get_stylesheet() );

		$this->assert_deactivation_keeps_theme( $before );
	}

	/**
	 * The plugin's real deactivate hook runs bboss_deactivation().
	 *
	 * The tests above call bboss_deactivation() directly; this ties them to what
	 * WordPress runs when the plugin is deactivated.
	 */
	public function test_bp_deactivation_is_hooked_to_plugin_deactivation() {
		$this->assertSame( 10, has_action( 'deactivate_' . bboss()->basename, 'bboss_deactivation' ) );
	}

	/**
	 * Deactivate the plugin through deactivate_plugins() and assert the theme is untouched.
	 *
	 * @param bool $network_wide Whether to deactivate network-wide.
	 */
	protected function assert_deactivate_plugins_keeps_theme( $network_wide ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$basename = bboss()->basename;

		if ( $network_wide ) {
			update_site_option( 'active_sitewide_plugins', array( $basename => time() ) );
		} else {
			update_option( 'active_plugins', array( $basename ) );
		}

		$before   = $this->seed_theme( 'bp-default', 'bp-default-child' );
		$switched = did_action( 'switch_theme' );
		$deact    = did_action( 'bp_deactivation' );

		deactivate_plugins( $basename, false, $network_wide );

		// Positive control: the plugin really was deactivated through the WordPress path.
		if ( $network_wide ) {
			$this->assertArrayNotHasKey( $basename, (array) get_site_option( 'active_sitewide_plugins', array() ) );
		} else {
			$this->assertNotContains( $basename, (array) get_option( 'active_plugins', array() ) );
		}
		$this->assertSame( $deact + 1, did_action( 'bp_deactivation' ), 'deactivate_plugins() did not run bp_deactivation().' );

		$this->assertSame( $before, $this->theme_options(), 'Deactivation changed the theme options.' );
		$this->assertSame( $switched, did_action( 'switch_theme' ), 'Deactivation switched the theme.' );
	}

	/**
	 * Deactivating through deactivate_plugins() keeps a bp-default child theme active.
	 */
	public function test_deactivate_plugins_keeps_bp_default_child_theme() {
		$this->assert_deactivate_plugins_keeps_theme( false );
	}

	/**
	 * Network-wide deactivation through deactivate_plugins() keeps a bp-default child theme active.
	 *
	 * @group multisite
	 */
	public function test_network_deactivate_plugins_keeps_bp_default_child_theme() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Network-wide deactivation needs multisite.' );
		}

		$this->assert_deactivate_plugins_keeps_theme( true );
	}

	/**
	 * The 1.9.2 upgrade no longer stores the legacy bp-default flag, even with bp-default active.
	 */
	public function test_bp_update_to_1_9_2_does_not_store_retain_bp_default() {
		delete_site_option( '_bp_retain_bp_default' );
		$this->seed_theme( 'bp-default', 'bp-default' );

		// Positive control: the old routine's condition is met.
		$this->assertSame( 'bp-default', get_stylesheet() );

		bboss_update_to_1_9_2();

		$this->assertFalse( get_site_option( '_bp_retain_bp_default' ) );
	}

	/**
	 * The legacy bp-default flag is not a default option, so activation does not add it.
	 */
	public function test_default_options_do_not_include_retain_bp_default() {
		$this->assertArrayNotHasKey( '_bp_retain_bp_default', bboss_get_default_options() );
	}

	/**
	 * Activation deletes a stored legacy bp-default flag from the network and the root blog.
	 */
	public function test_bp_activation_deletes_retain_bp_default() {
		update_site_option( '_bp_retain_bp_default', 1 );
		bboss_update_option( '_bp_retain_bp_default', 1 );

		// Positive control: the flag is stored before activation.
		$this->assertEquals( 1, get_site_option( '_bp_retain_bp_default' ) );
		$this->assertEquals( 1, bboss_get_option( '_bp_retain_bp_default' ) );

		bboss_activation();

		$this->assertFalse( get_site_option( '_bp_retain_bp_default' ) );
		$this->assertFalse( get_blog_option( bboss_get_root_blog_id(), '_bp_retain_bp_default' ) );
	}

	/**
	 * Activation and deactivation leave the theme_roots transient to WordPress.
	 */
	public function test_activation_and_deactivation_keep_theme_roots_transient() {
		$roots = array( 'bb-tests-sentinel-theme' => '/themes' );
		set_site_transient( 'theme_roots', $roots );

		bboss_activation();
		$this->assertSame( $roots, get_site_transient( 'theme_roots' ), 'Activation cleared theme_roots.' );

		bboss_deactivation();
		$this->assertSame( $roots, get_site_transient( 'theme_roots' ), 'Deactivation cleared theme_roots.' );
	}
}
