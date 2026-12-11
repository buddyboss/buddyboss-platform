<?php
/**
 * Tests for the Media > Videos FFmpeg status check with an Add-ons build that
 * does not bundle the FFmpeg library (PROD-11021).
 *
 * The old-build case defines BB_ADDONS_PLUGIN_VERSION, so it runs last and the
 * file is meant to run as its own suite.
 *
 * @group core
 * @group bb_addons_update_target
 * @group ajax
 */
class BB_Media_FFmpeg_Status_Old_Addons_Test extends WP_Ajax_UnitTestCase {

	/**
	 * Without Add-ons the library-missing message is unchanged.
	 */
	public function test_without_addons_message_is_unchanged() {
		if ( defined( 'BB_ADDONS_PLUGIN_VERSION' ) ) {
			$this->markTestSkipped( 'BuddyBoss Add-ons is loaded.' );
		}

		$response = $this->check_status();

		$this->assertTrue( $response['success'] );
		$this->assertStringContainsString( 'Ask your web host', $response['data']['message'] );
	}

	/**
	 * Add-ons 1.3.6 is active (no bb_addons_library_class()): the status asks for
	 * an Add-ons update instead of sending the admin to the web host.
	 */
	public function test_old_addons_build_asks_for_addons_update() {
		if ( ! defined( 'BB_ADDONS_PLUGIN_VERSION' ) ) {
			define( 'BB_ADDONS_PLUGIN_VERSION', '1.3.6' );
		}

		if ( function_exists( 'bb_addons_library_class' ) ) {
			$this->markTestSkipped( 'BuddyBoss Add-ons with the bundled libraries is loaded.' );
		}

		$response = $this->check_status();

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'info', $response['data']['status'] );
		$this->assertStringContainsString( 'Update BuddyBoss Add-ons to version 1.3.7', $response['data']['message'] );
		$this->assertStringNotContainsString( 'Ask your web host', $response['data']['message'] );
	}

	/**
	 * Call the FFmpeg status AJAX action as an administrator.
	 *
	 * @return array Decoded JSON response.
	 */
	protected function check_status() {
		require_once bboss()->plugin_dir . 'bboss-core/admin/settings/media/callbacks.php';

		// Hooks added while an earlier test ran are reset between tests.
		if ( ! has_action( 'wp_ajax_bb_media_check_ffmpeg_status', 'bboss_media_ajax_check_ffmpeg_status' ) ) {
			add_action( 'wp_ajax_bb_media_check_ffmpeg_status', 'bboss_media_ajax_check_ffmpeg_status' );
		}

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		wp_set_current_user( $admin );

		$_POST['nonce'] = wp_create_nonce( 'bb_admin_settings' );

		try {
			$this->_handleAjax( 'bb_media_check_ffmpeg_status' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		return json_decode( $this->_last_response, true );
	}
}
