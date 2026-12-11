<?php
/**
 * Popup script load order tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Load order of bboss-popup.js and the scripts that bind popups when they load.
 *
 * The Nouveau script buddypress-nouveau.js (and its ReadyLaunch copy, same "bp-nouveau" handle) calls $.fn.bbPopup from
 * bp.Nouveau.start() as soon as it runs. Both load in the footer, where WordPress prints the queue in
 * order, so a script enqueued before bp-nouveau that depends on it must not pull bp-nouveau in ahead
 * of bboss-popup.js.
 *
 * @group core
 * @group popup
 */
class BB_Tests_Core_Popup_Scripts extends BP_UnitTestCase {

	/**
	 * Handles that BBoss_Nouveau::register_scripts() registers once per screen.
	 *
	 * @var string[]
	 */
	protected $nouveau_handles = array(
		'bp-nouveau',
		'guillotine-js',
		'bp-nouveau-password-verify',
		'bb-a11y-dialog',
		'bb-popup',
		'bp-nouveau-magnific-popup',
	);

	/**
	 * Saved $pagenow.
	 *
	 * @var string|null
	 */
	protected $old_pagenow;

	/**
	 * Saved active components.
	 *
	 * @var array
	 */
	protected $old_active_components;

	/**
	 * Save globals and start from an empty script queue.
	 */
	public function set_up() {
		parent::set_up();

		$this->old_pagenow           = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : null;
		$this->old_active_components = bboss()->active_components;

		// The wordpress-develop checkout used by the suite may not have the built script packages.
		foreach ( array( 'wp-i18n', 'wp-hooks', 'wp-a11y', 'wp-dom-ready' ) as $handle ) {
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script( $handle, false, array(), '1', false );
			}
		}

		// Reads wp-emoji-loader.js from the WordPress build, which the suite may not have.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'login_head', 'print_emoji_detection_script', 7 );

		// ReadyLaunch registers its blocks again on each simulated front-end request.
		$this->setExpectedIncorrectUsage( 'WP_Block_Type_Registry::register' );

		$this->reset_scripts();
	}

	/**
	 * Restore globals and the script queue.
	 */
	public function tear_down() {
		$GLOBALS['pagenow']             = $this->old_pagenow; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		bboss()->active_components = $this->old_active_components;
		$this->reset_scripts();

		parent::tear_down();
	}

	/**
	 * Empty the queue and drop the Nouveau handles, so each screen registers them again with its own dependencies.
	 */
	protected function reset_scripts() {
		$scripts            = wp_scripts();
		$scripts->queue     = array();
		$scripts->done      = array();
		$scripts->to_do     = array();
		$scripts->in_footer = array();

		foreach ( $this->nouveau_handles as $handle ) {
			wp_deregister_script( $handle );
		}
	}

	/**
	 * Script handles in the order a page prints them, from HTML.
	 *
	 * @param string $html Page or script output.
	 *
	 * @return string[]
	 */
	protected function handles_in( $html ) {
		// WordPress prints the id first on themes with HTML5 script support, and after type="…" on others.
		preg_match_all( '/<script\b[^>]*\sid=["\']([^"\']+)-js["\']/', $html, $matches );

		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Print the head and footer scripts the way a page does.
	 *
	 * @return string[]
	 */
	protected function print_scripts() {
		ob_start();
		wp_print_head_scripts();
		wp_print_footer_scripts();

		return $this->handles_in( ob_get_clean() );
	}

	/**
	 * Run the front-end enqueue and print the scripts.
	 *
	 * @return string[]
	 */
	protected function front_end_scripts() {
		// Some enqueue callbacks print templates; only the scripts matter here.
		ob_start();
		do_action( 'wp_enqueue_scripts' );
		ob_end_clean();

		return $this->print_scripts();
	}

	/**
	 * Render the current screen's template, which is how ReadyLaunch adds its own scripts.
	 *
	 * @return string[]
	 */
	protected function rendered_scripts() {
		$template = apply_filters( 'template_include', get_index_template() );

		ob_start();
		include $template;

		return $this->handles_in( ob_get_clean() );
	}

	/**
	 * Stand in for an add-on script that depends on bp-nouveau and is enqueued before it, as
	 * BuddyBoss Platform Pro's scheduled posts script is.
	 *
	 * @param string $hook Enqueue hook.
	 */
	protected function enqueue_early_nouveau_dependent( $hook ) {
		add_action(
			$hook,
			function () {
				wp_enqueue_script( 'bb-test-needs-nouveau', 'http://example.org/needs-nouveau.js', array( 'bp-nouveau' ), '1', true );
			},
			1
		);
	}

	/**
	 * Set up the register page and go to it as a visitor.
	 */
	protected function go_to_register_page() {
		update_option( 'users_can_register', 1 );
		if ( is_multisite() ) {
			update_site_option( 'registration', 'user' );
		}

		$page_id           = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'post_title' => 'Register',
				'post_name'  => 'register',
			)
		);
		$pages             = bboss_get_option( 'bp-pages', array() );
		$pages['register'] = $page_id;
		bboss_update_option( 'bp-pages', $pages );
		wp_cache_flush_group( 'bp_pages' );
		bboss()->pages = bboss_core_get_directory_pages();

		$this->set_permalink_structure( '/%postname%/' );
		self::set_current_user( 0 );
		$this->go_to( get_permalink( $page_id ) );

		$this->assertTrue( bboss_is_register_page(), 'The test did not reach the register page.' );
	}

	/**
	 * Go to another member's profile as a logged-in member.
	 */
	protected function go_to_member_profile() {
		$this->assertTrue( bboss_is_active( 'moderation' ), 'Moderation must be active for the profile report and block buttons.' );

		$displayed = self::factory()->user->create();
		$viewer    = self::factory()->user->create();

		self::set_current_user( $viewer );
		$this->go_to( bboss_core_get_user_domain( $displayed ) );

		$this->assertTrue( bboss_is_user(), 'The test did not reach a member profile.' );
	}

	/**
	 * Assert that the popup scripts print, in order, before the given handles.
	 *
	 * @param string[] $printed Printed handles.
	 * @param string[] $after   Handles that must come after bb-popup.
	 */
	protected function assertPopupPrintsBefore( $printed, $after ) {
		$list = implode( ',', $printed );

		$this->assertContains( 'bb-a11y-dialog', $printed, "bb-a11y-dialog was not printed: $list" );
		$this->assertContains( 'bb-popup', $printed, "bb-popup was not printed: $list" );
		$this->assertLessThan( array_search( 'bb-popup', $printed, true ), array_search( 'bb-a11y-dialog', $printed, true ), "bb-a11y-dialog prints after bb-popup: $list" );

		foreach ( $after as $handle ) {
			$this->assertContains( $handle, $printed, "$handle was not printed: $list" );
			$this->assertLessThan( array_search( $handle, $printed, true ), array_search( 'bb-popup', $printed, true ), "$handle prints before bb-popup: $list" );
		}
	}

	/**
	 * Nouveau register page: an earlier script that needs bp-nouveau must not print it before bb-popup.
	 */
	public function test_register_page_prints_popup_before_nouveau() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_false' );
		$this->enqueue_early_nouveau_dependent( 'bp_enqueue_scripts' );
		$this->go_to_register_page();

		$this->assertPopupPrintsBefore( $this->front_end_scripts(), array( 'bp-nouveau', 'bb-test-needs-nouveau' ) );
	}

	/**
	 * Nouveau member profile with Moderation on: the report and block popups bind at load.
	 */
	public function test_member_profile_prints_popup_before_nouveau() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_false' );
		$this->enqueue_early_nouveau_dependent( 'bp_enqueue_scripts' );
		$this->go_to_member_profile();

		$this->assertPopupPrintsBefore( $this->front_end_scripts(), array( 'bp-nouveau', 'bb-test-needs-nouveau' ) );
	}

	/**
	 * ReadyLaunch register page: its front script depends on bp-nouveau and is enqueued first.
	 */
	public function test_readylaunch_register_page_prints_popup_before_nouveau() {
		$this->go_to_register_page();

		$this->assertPopupPrintsBefore( $this->rendered_scripts(), array( 'bp-nouveau' ) );
	}

	/**
	 * ReadyLaunch member profile with Moderation on.
	 */
	public function test_readylaunch_member_profile_prints_popup_before_nouveau() {
		$this->go_to_member_profile();

		$this->assertPopupPrintsBefore( $this->rendered_scripts(), array( 'bp-nouveau', 'bb-readylaunch-front' ) );
	}

	/**
	 * The login screen (wp-login.php): the register, terms and privacy popups.
	 */
	public function test_login_screen_prints_popup_before_nouveau() {
		// No front-end request here, so ReadyLaunch does not register its blocks again.
		$this->expected_doing_it_wrong = array_diff( $this->expected_doing_it_wrong, array( 'WP_Block_Type_Registry::register' ) );

		$GLOBALS['pagenow'] = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->enqueue_early_nouveau_dependent( 'login_enqueue_scripts' );

		ob_start();
		do_action( 'login_enqueue_scripts' );
		ob_end_clean();

		$this->assertPopupPrintsBefore( $this->print_scripts(), array( 'bp-nouveau', 'bb-test-needs-nouveau' ) );
	}

	/**
	 * A screen that opens no popup loads neither bb-popup nor a dependency on it.
	 */
	public function test_screen_without_popups_does_not_load_popup() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_false' );
		unset( bboss()->active_components['moderation'] );
		$this->assertFalse( bboss_is_active( 'moderation' ) );

		$this->go_to( get_permalink( self::factory()->post->create() ) );
		$this->assertFalse( bboss_core_is_popup_required() );

		$printed = $this->front_end_scripts();
		$list    = implode( ',', $printed );

		$this->assertContains( 'bp-nouveau', $printed, $list );
		$this->assertNotContains( 'bb-popup', $printed, $list );
		$this->assertNotContains( 'bb-a11y-dialog', $printed, $list );
		$this->assertNotContains( 'bb-popup', wp_scripts()->query( 'bp-nouveau' )->deps );
	}

	/**
	 * The bb_core_is_popup_required filter also drops the dependency.
	 */
	public function test_filtered_off_popup_drops_the_dependency() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_false' );
		add_filter( 'bb_core_is_popup_required', '__return_false' );
		$this->go_to_member_profile();

		$printed = $this->front_end_scripts();

		$this->assertContains( 'bp-nouveau', $printed );
		$this->assertNotContains( 'bb-popup', $printed );
	}

	/**
	 * Go to a plain post with Moderation off and ReadyLaunch off, where nothing in Platform loads bb-popup.
	 */
	protected function go_to_plain_post() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_false' );
		unset( bboss()->active_components['moderation'] );

		$this->go_to( get_permalink( self::factory()->post->create() ) );
		$this->assertFalse( bboss_core_is_popup_required() );
	}

	/**
	 * Stand in for the OneSignal script of BuddyBoss Platform Pro releases before bboss-popup.js: it calls
	 * $.fn.magnificPopup on a click and depends on no popup handle.
	 */
	protected function enqueue_old_pro_onesignal() {
		add_action(
			'wp_enqueue_scripts',
			function () {
				wp_enqueue_script( 'bb-pro-onesignal-js', 'http://example.org/bb-onesignal.js', array( 'jquery' ), '1', true );
			},
			99
		);
	}

	/**
	 * Run the front-end enqueue, then print the head and the footer through wp_footer, so the
	 * footer callbacks that enqueue late run too.
	 *
	 * @return string[]
	 */
	protected function front_end_page_scripts() {
		ob_start();
		do_action( 'wp_enqueue_scripts' );
		ob_end_clean();

		ob_start();
		wp_print_head_scripts();
		do_action( 'wp_footer' );

		return $this->handles_in( ob_get_clean() );
	}

	/**
	 * Older Pro OneSignal script queued, no bb-popup: the compatibility script and bb-popup load in the footer.
	 */
	public function test_legacy_popup_caller_loads_compatibility_script() {
		add_filter( 'bb_core_is_legacy_popup_required', '__return_true' );
		$this->enqueue_old_pro_onesignal();
		$this->go_to_plain_post();

		$printed = $this->front_end_page_scripts();
		$list    = implode( ',', $printed );

		$this->assertContains( 'bb-pro-onesignal-js', $printed, $list );
		$this->assertPopupPrintsBefore( $printed, array( 'bp-nouveau-magnific-popup' ) );
	}

	/**
	 * Pro from the bboss-popup.js release turns legacy support off: nothing extra loads.
	 */
	public function test_legacy_popup_caller_without_legacy_support_loads_nothing() {
		add_filter( 'bb_core_is_legacy_popup_required', '__return_false' );
		$this->enqueue_old_pro_onesignal();
		$this->go_to_plain_post();

		$printed = $this->front_end_page_scripts();
		$list    = implode( ',', $printed );

		$this->assertContains( 'bb-pro-onesignal-js', $printed, $list );
		$this->assertNotContains( 'bp-nouveau-magnific-popup', $printed, $list );
		$this->assertNotContains( 'bb-popup', $printed, $list );
		$this->assertNotContains( 'bb-a11y-dialog', $printed, $list );
	}

	/**
	 * Legacy support on but no older popup caller queued: nothing extra loads.
	 */
	public function test_no_legacy_popup_caller_loads_nothing() {
		add_filter( 'bb_core_is_legacy_popup_required', '__return_true' );
		$this->go_to_plain_post();

		$printed = $this->front_end_page_scripts();
		$list    = implode( ',', $printed );

		$this->assertContains( 'bp-nouveau', $printed, $list );
		$this->assertNotContains( 'bp-nouveau-magnific-popup', $printed, $list );
		$this->assertNotContains( 'bb-popup', $printed, $list );
		$this->assertNotContains( 'bb-a11y-dialog', $printed, $list );
	}
}
