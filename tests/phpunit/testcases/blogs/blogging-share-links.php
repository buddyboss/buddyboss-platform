<?php
/**
 * Blog share link tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Blog (Member Blogging) share links: markup and Settings 2.0 defaults.
 *
 * @group blogs
 * @group blogging
 */
class BB_Tests_Blogging_Share_Links extends WP_Ajax_UnitTestCase {

	/**
	 * Share platforms and the options the tests write.
	 *
	 * @var string[]
	 */
	protected $platforms = array( 'facebook', 'linkedin', 'x', 'whatsapp', 'email', 'copy' );

	/**
	 * Load the blogging feature and start every test with no stored share options.
	 */
	public function set_up() {
		parent::set_up();

		$blogging_dir = buddypress()->plugin_dir . 'bb-features/community/blogging/';
		require_once $blogging_dir . 'loader.php';
		require_once $blogging_dir . 'admin/callbacks.php';

		// ReadyLaunch renders the blog footer without the BuddyBoss Theme.
		bp_update_option( 'bb_rl_enabled', 1 );

		foreach ( $this->platforms as $platform ) {
			bp_delete_option( 'bb_blog_social_link_' . $platform );
		}
	}

	/**
	 * Remove the options and script the tests created.
	 */
	public function tear_down() {
		foreach ( $this->platforms as $platform ) {
			bp_delete_option( 'bb_blog_social_link_' . $platform );
		}
		bp_delete_option( 'bb_rl_enabled' );
		wp_dequeue_script( 'bb-blog-copy-link' );
		wp_deregister_script( 'bb-blog-copy-link' );

		parent::tear_down();
	}

	/**
	 * Render the footer share row for a new post and return its anchors keyed by platform.
	 *
	 * @return string[]
	 */
	protected function render_share_anchors() {
		$post_id = self::factory()->post->create( array( 'post_title' => 'Share me' ) );
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		$html = bb_blog_render_post_footer_sections();
		wp_reset_postdata();

		preg_match_all( '/<a class="bb-blog-share__link bb-blog-share__link--([a-z]+)"[^>]*>/', $html, $matches );

		return array_combine( $matches[1], $matches[0] );
	}

	/**
	 * The mailto link has no target, every network link opens in a new tab.
	 */
	public function test_email_link_opens_in_same_tab_and_networks_in_new_tab() {
		foreach ( array( 'facebook', 'linkedin', 'x', 'whatsapp', 'email' ) as $platform ) {
			bp_update_option( 'bb_blog_social_link_' . $platform, 1 );
		}

		$anchors = $this->render_share_anchors();

		$this->assertArrayHasKey( 'email', $anchors );
		$this->assertStringContainsString( 'href="mailto:', $anchors['email'] );
		$this->assertStringNotContainsString( 'target=', $anchors['email'] );

		foreach ( array( 'facebook', 'linkedin', 'x', 'whatsapp' ) as $platform ) {
			$this->assertArrayHasKey( $platform, $anchors );
			$this->assertStringContainsString( 'target="_blank" rel="noopener nofollow"', $anchors[ $platform ] );
		}
	}

	/**
	 * Copy Link is not rendered (and its script not loaded) until enabled.
	 */
	public function test_copy_link_is_off_by_default() {
		$this->assertNotContains( 'copy', bb_blog_get_enabled_social_links() );

		$anchors = $this->render_share_anchors();

		$this->assertArrayNotHasKey( 'copy', $anchors );
		$this->assertFalse( wp_script_is( 'bb-blog-copy-link', 'enqueued' ) );
	}

	/**
	 * An enabled Copy Link renders as a button that copies the permalink.
	 */
	public function test_copy_link_renders_as_button_when_enabled() {
		bp_update_option( 'bb_blog_social_link_copy', 1 );

		$anchors = $this->render_share_anchors();

		$this->assertArrayHasKey( 'copy', $anchors );
		$this->assertStringContainsString( 'role="button"', $anchors['copy'] );
		$this->assertStringContainsString( 'data-copy-url="' . esc_url( get_permalink() ), $anchors['copy'] );
		$this->assertStringNotContainsString( 'target=', $anchors['copy'] );
		$this->assertTrue( wp_script_is( 'bb-blog-copy-link', 'enqueued' ) );
		$this->assertContains( 'wp-a11y', wp_scripts()->registered['bb-blog-copy-link']->deps );
	}

	/**
	 * Settings 2.0 must show a missing share option with the field's own default,
	 * the same value the front end uses, and must not write it on read.
	 */
	public function test_settings_screen_shows_field_default_for_missing_option() {
		require_once buddypress()->plugin_dir . 'bb-features/community/blogging/admin/settings.php';
		if ( ! function_exists( 'bb_admin_verify_ajax_request' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-functions.php';
		}
		if ( ! class_exists( 'BB_Admin_Settings_Ajax' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/classes/class-bb-admin-settings-ajax.php';
		}
		bb_blogging_register_admin_settings();

		$this->_setRole( 'administrator' );
		$_POST['nonce']      = wp_create_nonce( BB_Admin_Settings_Ajax::NONCE_ACTION );
		$_POST['feature_id'] = 'blogging';

		try {
			$this->_handleAjax( 'bb_admin_get_feature_settings' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );

		$value = $this->find_field_value( $response['data'], 'bb_blog_social_links' );
		$this->assertSame(
			array(
				'facebook' => 1,
				'linkedin' => 1,
				'x'        => 0,
				'whatsapp' => 0,
				'email'    => 0,
				'copy'     => 0,
			),
			$value
		);

		// Reading the settings never stores the defaults.
		foreach ( $this->platforms as $platform ) {
			$this->assertSame( '__missing__', bp_get_option( 'bb_blog_social_link_' . $platform, '__missing__' ) );
		}
	}

	/**
	 * The activity feed platform toggle list keeps reading a missing key as on
	 * and a stored key as stored through the same Settings 2.0 getter.
	 */
	public function test_settings_screen_activity_platform_types_keep_missing_key_on() {
		if ( ! bp_is_active( 'activity' ) || ! function_exists( 'bp_platform_default_activity_types' ) ) {
			$this->markTestSkipped( 'The activity component is not active.' );
		}

		$this->load_settings_ajax();
		if ( ! function_exists( 'bb_admin_settings_register_activity_feature' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bb-admin-settings-activity.php';
		}
		$fields = bb_feature_registry()->bb_get_all_fields( 'activity' );
		if ( ! isset( $fields['bp_platform_activity_types'] ) ) {
			bb_admin_settings_register_activity_feature();
		}

		$types = wp_list_pluck( bp_platform_default_activity_types(), 'activity_name' );
		$this->assertGreaterThanOrEqual( 3, count( $types ) );
		list( $missing, $stored_off, $stored_on ) = array_slice( array_values( $types ), 0, 3 );

		bp_delete_option( 'bp-feed-platform-' . $missing );
		bp_update_option( 'bp-feed-platform-' . $stored_off, 0 );
		bp_update_option( 'bp-feed-platform-' . $stored_on, 1 );

		$value = $this->find_field_value( $this->get_feature_settings( 'activity' ), 'bp_platform_activity_types' );

		bp_delete_option( 'bp-feed-platform-' . $stored_off );
		bp_delete_option( 'bp-feed-platform-' . $stored_on );

		$this->assertIsArray( $value );
		$this->assertSame( 1, $value[ $missing ] );
		$this->assertSame( 0, $value[ $stored_off ] );
		$this->assertSame( 1, $value[ $stored_on ] );
		$this->assertSame( '__missing__', bp_get_option( 'bp-feed-platform-' . $missing, '__missing__' ) );
	}

	/**
	 * On an upgrade, a site with Blogs active stores only its missing Social Link
	 * options, with their defaults, and keeps the stored ones.
	 */
	public function test_upgrade_stores_missing_social_link_defaults_once() {
		$active_features = bp_get_option( 'bb-active-features', array() );
		bp_update_option( 'bb-active-features', array_merge( (array) $active_features, array( 'blogging' => 1 ) ) );

		// Stored before the upgrade: an admin choice that differs from the default.
		bp_update_option( 'bb_blog_social_link_facebook', 0 );
		bp_update_option( 'bb_blog_social_link_x', 1 );

		$writes = array();
		$count  = function ( $option ) use ( &$writes ) {
			if ( 0 === strpos( $option, 'bb_blog_social_link_' ) ) {
				$writes[] = $option;
			}
		};
		add_action( 'added_option', $count );
		add_action( 'updated_option', $count );

		bb_blog_migration();
		$first_run = $writes;
		$writes    = array();
		bb_blog_migration();

		remove_action( 'added_option', $count );
		remove_action( 'updated_option', $count );
		bp_update_option( 'bb-active-features', $active_features );

		$this->assertEqualsCanonicalizing(
			array( 'bb_blog_social_link_linkedin', 'bb_blog_social_link_whatsapp', 'bb_blog_social_link_email', 'bb_blog_social_link_copy' ),
			$first_run
		);
		$this->assertSame( array(), $writes, 'A second run must not write.' );

		$expected = array(
			'facebook' => 0,
			'linkedin' => 1,
			'x'        => 1,
			'whatsapp' => 0,
			'email'    => 0,
			'copy'     => 0,
		);
		foreach ( $expected as $platform => $value ) {
			$this->assertSame( $value, (int) bp_get_option( 'bb_blog_social_link_' . $platform, '__missing__' ), $platform );
		}
	}

	/**
	 * With Blogs inactive the upgrade stores nothing; activation seeds later.
	 */
	public function test_upgrade_stores_nothing_when_blogs_inactive() {
		$active_features = bp_get_option( 'bb-active-features', array() );
		bp_update_option( 'bb-active-features', array_merge( (array) $active_features, array( 'blogging' => 0 ) ) );

		bb_blog_migration();

		bp_update_option( 'bb-active-features', $active_features );

		foreach ( $this->platforms as $platform ) {
			$this->assertSame( '__missing__', bp_get_option( 'bb_blog_social_link_' . $platform, '__missing__' ) );
		}
	}

	/**
	 * X, WhatsApp and Email carry the title as plain text, not HTML entities.
	 */
	public function test_share_text_uses_decoded_title() {
		foreach ( array( 'x', 'whatsapp', 'email' ) as $platform ) {
			bp_update_option( 'bb_blog_social_link_' . $platform, 1 );
		}

		// Stored as a non-admin's title is stored (kses encodes < and >).
		$post_id = self::factory()->post->create( array( 'post_title' => 'Dall\'Antica "Live" & 1 &lt; 2 &gt; 0' ) );
		$visible = 'Dall’Antica “Live” & 1 < 2 > 0';
		$encoded = rawurlencode( $visible );

		$links = bb_blog_get_share_links( $post_id );

		$this->assertStringContainsString( 'text=' . $encoded, $links['x']['url'] );
		$this->assertStringContainsString( 'text=' . $encoded . '%20', $links['whatsapp']['url'] );
		$this->assertStringContainsString( 'subject=' . $encoded, $links['email']['url'] );

		foreach ( array( 'x', 'whatsapp', 'email' ) as $platform ) {
			$this->assertStringNotContainsString( '%26%23', $links[ $platform ]['url'], $platform );
			$this->assertStringNotContainsString( '%26amp%3B', $links[ $platform ]['url'], $platform );
			$this->assertStringNotContainsString( '%26lt%3B', $links[ $platform ]['url'], $platform );
		}

		// The links are still escaped for output.
		$this->assertStringNotContainsString( '<', $links['email']['url'] );
		$this->assertStringNotContainsString( '"', $links['email']['url'] );
	}

	/**
	 * Load the Settings 2.0 AJAX class and its helpers.
	 */
	protected function load_settings_ajax() {
		if ( ! function_exists( 'bb_admin_verify_ajax_request' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-functions.php';
		}
		if ( ! class_exists( 'BB_Admin_Settings_Ajax' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/classes/class-bb-admin-settings-ajax.php';
		}
		// Hooks added by an earlier test are reset between tests.
		if ( ! has_action( 'wp_ajax_bb_admin_get_feature_settings' ) ) {
			new BB_Admin_Settings_Ajax();
		}
	}

	/**
	 * Run the get-feature-settings AJAX action as an administrator.
	 *
	 * @param string $feature_id Feature ID.
	 *
	 * @return mixed Response data.
	 */
	protected function get_feature_settings( $feature_id ) {
		$this->_setRole( 'administrator' );
		$_POST['nonce']      = wp_create_nonce( BB_Admin_Settings_Ajax::NONCE_ACTION );
		$_POST['feature_id'] = $feature_id;

		try {
			$this->_handleAjax( 'bb_admin_get_feature_settings' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );

		return $response['data'];
	}

	/**
	 * Find a field's value in the get-feature-settings response.
	 *
	 * @param mixed  $data Response data.
	 * @param string $name Field name.
	 *
	 * @return mixed|null
	 */
	protected function find_field_value( $data, $name ) {
		if ( ! is_array( $data ) ) {
			return null;
		}
		if ( isset( $data['name'] ) && $name === $data['name'] && array_key_exists( 'value', $data ) ) {
			return $data['value'];
		}
		foreach ( $data as $child ) {
			$found = $this->find_field_value( $child, $name );
			if ( null !== $found ) {
				return $found;
			}
		}

		return null;
	}
}
