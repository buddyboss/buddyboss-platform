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
