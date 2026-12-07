<?php
/**
 * LearnDash & bbPress Integration compatibility tests.
 *
 * Covers PROD-11018: BuddyBoss Platform leaves the integration plugin active when the
 * Forum Discussions component or LearnDash LMS is missing, keeps its callbacks from
 * running in that state and shows a dismissible admin notice instead.
 *
 * LearnDash LMS is not loaded in this suite, so "LearnDash is missing" holds in every test.
 *
 * @group core
 * @group compatibility
 */

class BB_Tests_Core_Learndash_BBPress_Compatibility extends BP_UnitTestCase {

	const PLUGIN_FILE = 'learndash-bbpress/learndash-bbpress.php';

	/**
	 * Active plugins before the test.
	 *
	 * @var array
	 */
	protected $old_active_plugins;

	/**
	 * Active components before the test.
	 *
	 * @var array
	 */
	protected $old_active_components;

	/**
	 * $_POST before the test.
	 *
	 * @var array
	 */
	protected $old_post;

	/**
	 * Users made super admin during the test.
	 *
	 * @var int[]
	 */
	protected $super_admins = array();

	/**
	 * Callbacks the integration plugin registers from includes/functions.php.
	 *
	 * @var array
	 */
	protected $integration_hooks = array(
		array( 'bbp_current_user_can_publish_topics', 'ld_restrict_forum_participation', 10 ),
		array( 'bbp_current_user_can_publish_replies', 'ld_restrict_forum_participation', 10 ),
		array( 'bbp_get_user_subscribe_link', 'ld_disable_topic_subscription', 10 ),
		array( 'bbp_get_user_favorites_link', 'ld_disable_topic_subscription', 10 ),
		array( 'bbp_user_can_view_forum', 'ld_restrict_forum_access', 15 ),
		array( 'bbp_theme_after_forum_description', 'ld_associated_course_link', 10 ),
		array( 'bbp_get_forum_title', 'ld_bbp_forum_title', 10 ),
		array( 'learndash_update_course_access', 'ld_bbp_assign_role', 10 ),
	);

	public function set_up() {
		parent::set_up();

		// Stand-in for the integration plugin's main class.
		if ( ! class_exists( 'Learndash_BBPress' ) ) {
			eval( 'class Learndash_BBPress {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
		}

		// Stand-in for the integration plugin's dependency check (singleton with its own notice).
		if ( ! class_exists( 'Learndash_Dependency_Check_LD_Bbpress' ) ) {
			eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
				'final class Learndash_Dependency_Check_LD_Bbpress {
					private static $instance;
					public static function get_instance() {
						if ( null === self::$instance ) {
							self::$instance = new self();
						}
						return self::$instance;
					}
					public function notify_required() {}
				}'
			);
		}

		$this->old_active_plugins    = get_option( 'active_plugins', array() );
		$this->old_active_components = buddypress()->active_components;
		$this->old_post              = $_POST;

		update_option( 'active_plugins', array_merge( (array) $this->old_active_plugins, array( self::PLUGIN_FILE ) ) );

		foreach ( $this->integration_hooks as $hook ) {
			add_filter( $hook[0], $hook[1], $hook[2], 4 );
		}

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
	}

	public function tear_down() {
		$_POST                           = $this->old_post;
		buddypress()->active_components = $this->old_active_components;
		update_option( 'active_plugins', $this->old_active_plugins );

		foreach ( $this->integration_hooks as $hook ) {
			remove_filter( $hook[0], $hook[1], $hook[2] );
		}

		remove_action( 'admin_notices', 'bp_core_learndash_bbpress_notices' );
		remove_action( 'network_admin_notices', 'bp_core_learndash_bbpress_notices' );
		remove_action( 'admin_notices', array( Learndash_Dependency_Check_LD_Bbpress::get_instance(), 'notify_required' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );

		foreach ( $this->super_admins as $user_id ) {
			revoke_super_admin( $user_id );
		}
		$this->super_admins = array();

		parent::tear_down();
	}

	/**
	 * Throw instead of exiting, so a wp_send_json_*() call can be asserted.
	 *
	 * @return callable
	 */
	public function die_handler() {
		return array( $this, 'throw_die' );
	}

	/**
	 * @throws WPDieException Always.
	 */
	public function throw_die() {
		throw new WPDieException( 'die' );
	}

	/**
	 * Turn the Forum Discussions component on or off for the current request.
	 *
	 * @param bool $active Whether the component is active.
	 */
	protected function set_forums_active( $active ) {
		if ( $active ) {
			buddypress()->active_components['forums'] = 1;
		} else {
			unset( buddypress()->active_components['forums'] );
		}
	}

	/**
	 * Log in a user with the given role.
	 *
	 * On multisite an administrator is made a super admin, so it can manage plugins as on a
	 * single site, unless $super_admin is false.
	 *
	 * @param string $role        Role.
	 * @param bool   $super_admin Whether a multisite administrator becomes a super admin.
	 *
	 * @return int User ID.
	 */
	protected function login_as( $role, $super_admin = true ) {
		$user_id = self::factory()->user->create( array( 'role' => $role ) );

		if ( $super_admin && 'administrator' === $role && is_multisite() ) {
			grant_super_admin( $user_id );
			$this->super_admins[] = $user_id;
		}

		$this->set_current_user( $user_id );

		return $user_id;
	}

	/**
	 * Render the notice.
	 *
	 * @return string
	 */
	protected function render_notice() {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		ob_start();
		bp_core_learndash_bbpress_notices();

		return ob_get_clean();
	}

	/**
	 * Run the dismiss handler.
	 *
	 * @param array $post POST values.
	 *
	 * @return array Decoded JSON response.
	 */
	protected function dismiss( $post ) {
		$_POST    = $post;
		$_REQUEST = $post;

		ob_start();
		try {
			bb_core_learndash_bbpress_dismiss_notice();
		} catch ( WPDieException $e ) {
			unset( $e );
		}

		return (array) json_decode( ob_get_clean(), true );
	}

	public function test_missing_requirements_lists_what_is_missing() {
		$this->set_forums_active( true );
		$this->assertSame( array( 'learndash' ), bb_core_learndash_bbpress_missing_requirements() );

		$this->set_forums_active( false );
		$this->assertSame( array( 'forums', 'learndash' ), bb_core_learndash_bbpress_missing_requirements() );
	}

	public function test_integration_plugin_stays_active_when_a_requirement_is_missing() {
		$this->set_forums_active( false );

		bp_helper_plugins_loaded_callback();

		$this->assertContains( self::PLUGIN_FILE, get_option( 'active_plugins' ) );
		$this->assertNotFalse( has_action( 'admin_notices', 'bp_core_learndash_bbpress_notices' ) );
		$this->assertNotFalse( has_action( 'network_admin_notices', 'bp_core_learndash_bbpress_notices' ) );
	}

	public function test_integration_callbacks_are_unhooked_when_a_requirement_is_missing() {
		$this->set_forums_active( false );

		foreach ( $this->integration_hooks as $hook ) {
			$this->assertSame( $hook[2], has_filter( $hook[0], $hook[1] ), $hook[0] . ' fixture' );
		}

		bp_helper_plugins_loaded_callback();

		foreach ( $this->integration_hooks as $hook ) {
			$this->assertFalse( has_filter( $hook[0], $hook[1] ), $hook[0] );
		}
	}

	/**
	 * The integration's own "requires bbPress" notice is removed while a requirement is missing.
	 */
	public function test_integration_own_requirement_notice_is_removed_when_a_requirement_is_missing() {
		$this->set_forums_active( false );

		$callback = array( Learndash_Dependency_Check_LD_Bbpress::get_instance(), 'notify_required' );
		add_action( 'admin_notices', $callback );
		$this->assertSame( 10, has_action( 'admin_notices', $callback ), 'fixture' );

		bp_helper_plugins_loaded_callback();

		$this->assertFalse( has_action( 'admin_notices', $callback ) );
		$this->assertNotFalse( has_action( 'admin_notices', 'bp_core_learndash_bbpress_notices' ) );
	}

	/**
	 * A network-activated integration's notice needs manage_network_plugins and links to the network Plugins screen.
	 *
	 * @group ms-required
	 */
	public function test_network_activated_integration_notice_uses_network_capability_and_url() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$old_sitewide   = get_site_option( 'active_sitewide_plugins', array() );
		$old_menu_items = get_site_option( 'menu_items', array() );

		// Site admins may manage plugins, so only the capability decides who sees the notice.
		update_site_option( 'menu_items', array( 'plugins' => 1 ) );
		$this->set_forums_active( false );

		// Not network-activated: the site admin sees it, with the site Plugins screen.
		$site_admin_id = $this->login_as( 'administrator', false );
		$this->assertTrue( current_user_can( 'activate_plugins' ), 'fixture' );
		$this->assertFalse( current_user_can( 'manage_network_plugins' ), 'fixture' );
		$site_notice = $this->render_notice();
		$this->assertStringContainsString( 'href="' . esc_url( admin_url( 'plugins.php' ) ) . '"', $site_notice );

		// Network-activated: hidden from the site admin, shown to a super admin with the network Plugins screen.
		update_site_option( 'active_sitewide_plugins', array_merge( (array) $old_sitewide, array( self::PLUGIN_FILE => time() ) ) );

		$this->set_current_user( $site_admin_id );
		$hidden = $this->render_notice();

		$this->login_as( 'administrator' );
		$network_notice = $this->render_notice();

		update_site_option( 'active_sitewide_plugins', $old_sitewide );
		update_site_option( 'menu_items', $old_menu_items );

		$this->assertSame( '', $hidden );
		$this->assertStringContainsString( 'href="' . esc_url( network_admin_url( 'plugins.php' ) ) . '"', $network_notice );
		$this->assertStringNotContainsString( 'href="' . esc_url( admin_url( 'plugins.php' ) ) . '"', $network_notice );
	}

	public function test_notice_names_the_missing_requirement_and_links_to_plugins_screen() {
		$this->login_as( 'administrator' );

		$this->set_forums_active( true );
		$learndash_only = $this->render_notice();

		$this->assertStringContainsString( 'is-dismissible', $learndash_only );
		$this->assertStringContainsString( 'data-state="learndash"', $learndash_only );
		$this->assertStringContainsString( 'It needs the LearnDash LMS plugin, which is not active.', $learndash_only );
		$this->assertStringContainsString( esc_url( admin_url( 'plugins.php' ) ), $learndash_only );
		$this->assertStringNotContainsString( 'is deactivated', $learndash_only );

		$this->set_forums_active( false );
		$both = $this->render_notice();

		$this->assertStringContainsString( 'data-state="forums,learndash"', $both );
		$this->assertStringContainsString( 'and neither is active', $both );
		$this->assertStringContainsString( esc_url( bb_get_settings_url() ), $both );
	}

	public function test_notice_is_hidden_from_users_who_cannot_manage_plugins() {
		$this->set_forums_active( false );

		$this->login_as( 'editor' );
		$this->assertSame( '', $this->render_notice() );

		$this->set_current_user( 0 );
		$this->assertSame( '', $this->render_notice() );
	}

	public function test_dismissed_notice_stays_hidden_until_a_different_requirement_is_missing() {
		$user_id = $this->login_as( 'administrator' );
		$this->set_forums_active( true );

		$response = $this->dismiss(
			array(
				'nonce' => wp_create_nonce( 'bb_dismiss_learndash_bbpress_notice' ),
				'state' => 'learndash',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'learndash', get_user_meta( $user_id, 'bb_learndash_bbpress_notice_dismissed', true ) );
		$this->assertSame( '', $this->render_notice() );

		// Forums goes off as well: a different state, so the notice returns.
		$this->set_forums_active( false );
		$this->assertStringContainsString( 'data-state="forums,learndash"', $this->render_notice() );

		// Another admin never dismissed it.
		$this->set_forums_active( true );
		$this->login_as( 'administrator' );
		$this->assertStringContainsString( 'data-state="learndash"', $this->render_notice() );
	}

	public function test_dismiss_is_refused_without_capability_nonce_or_known_state() {
		$nonce_action = 'bb_dismiss_learndash_bbpress_notice';

		$editor_id = $this->login_as( 'editor' );
		$response  = $this->dismiss(
			array(
				'nonce' => wp_create_nonce( $nonce_action ),
				'state' => 'learndash',
			)
		);
		$this->assertFalse( $response['success'] );
		$this->assertSame( '', get_user_meta( $editor_id, 'bb_learndash_bbpress_notice_dismissed', true ) );

		$admin_id = $this->login_as( 'administrator' );

		$this->dismiss(
			array(
				'nonce' => 'not-a-nonce',
				'state' => 'learndash',
			)
		);
		$this->assertSame( '', get_user_meta( $admin_id, 'bb_learndash_bbpress_notice_dismissed', true ) );

		$response = $this->dismiss(
			array(
				'nonce' => wp_create_nonce( $nonce_action ),
				'state' => 'anything-else',
			)
		);
		$this->assertFalse( $response['success'] );
		$this->assertSame( '', get_user_meta( $admin_id, 'bb_learndash_bbpress_notice_dismissed', true ) );
	}
}
