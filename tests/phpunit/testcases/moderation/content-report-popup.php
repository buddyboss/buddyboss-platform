<?php
/**
 * Moderation footer popups — bboss_moderation_content_report_popup().
 *
 * @group moderation
 * @group moderation_popup
 */
class BB_Tests_Moderation_Content_Report_Popup extends BP_UnitTestCase {

	/**
	 * Render the footer popups for the current user.
	 *
	 * @return string
	 */
	protected function render_popups() {
		ob_start();
		bboss_moderation_content_report_popup();
		return ob_get_clean();
	}

	/**
	 * The popups stay hooked to wp_footer (core customizer removes them by name).
	 */
	public function test_footer_popup_is_hooked_to_wp_footer() {
		$this->assertSame( 10, has_action( 'wp_footer', 'bboss_moderation_content_report_popup' ) );
	}

	/**
	 * Logged-out visitors get no moderation popup markup.
	 */
	public function test_guest_gets_no_moderation_popups() {
		self::set_current_user( 0 );

		$output = $this->render_popups();

		$this->assertSame( '', $output );
	}

	/**
	 * Logged-in members still get all three popups.
	 */
	public function test_member_gets_report_block_and_reported_popups() {
		$user_id = self::factory()->user->create();
		self::set_current_user( $user_id );

		$output = $this->render_popups();

		$this->assertStringContainsString( 'id="content-report"', $output );
		$this->assertStringContainsString( 'id="block-member"', $output );
		$this->assertStringContainsString( 'id="reported-content"', $output );
	}
}
