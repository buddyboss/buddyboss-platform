<?php
/**
 * ReadyLaunch file preview request tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * ReadyLaunch keeps the file preview template (PROD-10917).
 *
 * Media, video, document and feature image preview URLs only set custom query vars, so
 * WordPress treats them as the blog home. With the ReadyLaunch Blog page on, ReadyLaunch
 * must still return the template the preview handler picked instead of its layout.
 *
 * @group core
 * @group readylaunch
 * @group bb_rl_file_preview
 */
class BB_Tests_Readylaunch_File_Preview_Request extends BP_UnitTestCase {

	/**
	 * ReadyLaunch instance.
	 *
	 * @var BBoss_Readylaunch
	 */
	protected $rl;

	/**
	 * Load ReadyLaunch and start from the blog home.
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! function_exists( 'bboss_load_readylaunch' ) || ! bboss_load_readylaunch() ) {
			$this->markTestSkipped( 'ReadyLaunch class is not loaded.' );
		}

		$this->rl = bboss_load_readylaunch();

		$this->reset_main_query();
	}

	/**
	 * Start from the blog home: the main query a preview URL produces before its vars are set.
	 */
	protected function reset_main_query() {
		$GLOBALS['wp_the_query'] = new WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_query']->parse_query( array() );
	}

	/**
	 * Set query vars on the main query.
	 *
	 * @param array $vars Query vars.
	 */
	protected function set_vars( $vars ) {
		foreach ( $vars as $key => $value ) {
			set_query_var( $key, $value );
		}
	}

	/**
	 * Query vars set by each preview rewrite rule in Platform, Add-ons and Pro.
	 *
	 * @return array
	 */
	public function data_preview_requests() {
		return array(
			'media preview'                => array(
				array(
					'bb-media-preview' => 'Zm9yYmlkZGVuXzE=',
					'id1'              => 'Zm9yYmlkZGVuXzE=',
				),
			),
			'media attachment preview'     => array(
				array(
					'media-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'size'                => 'thumbnail',
				),
			),
			'media message attachment'     => array(
				array(
					'media-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'size'                => 'thumbnail',
					'media-thread-id'     => 'dGhyZWFkXzE=',
				),
			),
			'video preview'                => array(
				array(
					'bb-video-preview' => 'Zm9yYmlkZGVuXzE=',
					'id1'              => 'Zm9yYmlkZGVuXzE=',
				),
			),
			'video thumb preview'          => array(
				array(
					'bb-video-thumb-preview' => 'Zm9yYmlkZGVuXzE=',
					'id1'                    => 'Zm9yYmlkZGVuXzE=',
				),
			),
			'video attachment preview'     => array( array( 'video-attachment-id' => 'Zm9yYmlkZGVuXzE=' ) ),
			'document preview'             => array(
				array(
					'bb-document-preview' => 'Zm9yYmlkZGVuXzE=',
					'id1'                 => 'Zm9yYmlkZGVuXzE=',
				),
			),
			'document player'              => array(
				array(
					'bb-document-player' => 'Zm9yYmlkZGVuXzE=',
					'id1'                => 'Zm9yYmlkZGVuXzE=',
				),
			),
			'document attachment preview'  => array( array( 'document-attachment-id' => 'Zm9yYmlkZGVuXzE=' ) ),
			'pro attachment feature image' => array(
				array(
					'activity-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'attachment_hash'                      => 'abc',
				),
			),
			'pro activity feature image'   => array(
				array(
					'bb-activity-id' => 'Zm9yYmlkZGVuXzE=',
					'bb-activity-post-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'activity_hash'  => 'abc',
				),
			),
		);
	}

	/**
	 * Query vars that must not mark the request as a preview.
	 *
	 * @return array
	 */
	public function data_not_preview_requests() {
		return array(
			'no vars'                                 => array( array() ),
			'media preview zero'                      => array( array( 'bb-media-preview' => '0' ) ),
			'media attachment empty'                  => array( array( 'media-attachment-id' => '' ) ),
			'shared size var only'                    => array( array( 'size' => 'thumbnail' ) ),
			'pro attachment id without hash'          => array( array( 'activity-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=' ) ),
			'pro attachment hash without id'          => array( array( 'attachment_hash' => 'abc' ) ),
			'pro activity attachment id without hash' => array( array( 'bb-activity-post-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=' ) ),
			'pro activity without activity id'        => array(
				array(
					'bb-activity-post-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'activity_hash' => 'abc',
				),
			),
			'pro activity hash zero'                  => array(
				array(
					'bb-activity-id' => 'Zm9yYmlkZGVuXzE=',
					'bb-activity-post-feature-image-attachment-id' => 'Zm9yYmlkZGVuXzE=',
					'activity_hash'  => '0',
				),
			),
		);
	}

	/**
	 * Each preview rewrite is detected.
	 *
	 * @dataProvider data_preview_requests
	 *
	 * @param array $vars Query vars.
	 */
	public function test_preview_request_is_detected( $vars ) {
		$this->set_vars( $vars );

		$this->assertTrue( $this->rl->bb_rl_is_file_preview_request() );
	}

	/**
	 * Empty, zero and incomplete Pro vars are not a preview.
	 *
	 * @dataProvider data_not_preview_requests
	 *
	 * @param array $vars Query vars.
	 */
	public function test_non_preview_request_is_not_detected( $vars ) {
		$this->set_vars( $vars );

		$this->assertFalse( $this->rl->bb_rl_is_file_preview_request() );
	}

	/**
	 * The preview handler's template is kept when ReadyLaunch claims the page.
	 *
	 * @dataProvider data_preview_requests
	 *
	 * @param array $vars Query vars.
	 */
	public function test_preview_template_is_kept_when_readylaunch_claims_the_page( $vars ) {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_true' );
		$this->set_vars( $vars );

		$this->assertSame( '/preview-handler/template.php', $this->rl->override_page_templates( '/preview-handler/template.php' ) );
	}

	/**
	 * A normal blog home is still served by the ReadyLaunch layout.
	 */
	public function test_blog_home_still_uses_readylaunch_layout() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_true' );
		add_filter( 'bp_get_template_stack', array( $this->rl, 'add_template_stack' ), PHP_INT_MAX );

		$this->assertTrue( is_home() );

		$template = $this->rl->override_page_templates( '/theme/index.php' );

		$this->assertNotSame( '/theme/index.php', $template );
		$this->assertSame( 'layout.php', basename( (string) $template ) );
	}

	/**
	 * A Pro feature image id without its hash does not drop the ReadyLaunch layout.
	 */
	public function test_pro_id_without_hash_keeps_readylaunch_layout() {
		add_filter( 'bb_is_readylaunch_enabled_for_page', '__return_true' );
		add_filter( 'bp_get_template_stack', array( $this->rl, 'add_template_stack' ), PHP_INT_MAX );
		$this->set_vars( array( 'activity-feature-image-attachment-id' => '1' ) );

		$this->assertSame( 'layout.php', basename( (string) $this->rl->override_page_templates( '/theme/index.php' ) ) );
	}

	/**
	 * The filter accepts plain var names and groups of vars that must all be set.
	 */
	public function test_filter_accepts_plain_and_grouped_vars() {
		$callback = function ( $vars ) {
			$vars[] = 'my-file-preview';
			$vars[] = array( 'my-grouped-preview', 'my-grouped-hash' );
			$vars[] = array();

			return $vars;
		};
		add_filter( 'bb_rl_file_preview_query_vars', $callback );

		$this->set_vars( array( 'my-grouped-preview' => '1' ) );
		$this->assertFalse( $this->rl->bb_rl_is_file_preview_request() );

		$this->set_vars( array( 'my-grouped-hash' => 'abc' ) );
		$this->assertTrue( $this->rl->bb_rl_is_file_preview_request() );

		$this->reset_main_query();
		$this->set_vars( array( 'my-file-preview' => '1' ) );
		$this->assertTrue( $this->rl->bb_rl_is_file_preview_request() );
	}
}
