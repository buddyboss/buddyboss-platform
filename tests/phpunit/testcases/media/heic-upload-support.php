<?php
/**
 * Raw HEIC/HEIF media uploads are accepted only when the server can convert them (PROD-1877).
 *
 * @group media
 * @group media_heic
 */
class BP_Tests_Media_Heic_Upload_Support extends BP_UnitTestCase {

	public function setUp(): void {
		parent::setUp();

		if ( ! function_exists( 'bboss_media_is_heic_upload_supported' ) || ! function_exists( 'bboss_media_allowed_mimes' ) ) {
			$this->markTestSkipped( 'The media component is not loaded.' );
		}
	}

	public function tearDown(): void {
		remove_filter( 'bb_media_is_heic_upload_supported', '__return_true' );
		remove_filter( 'bb_media_is_heic_upload_supported', '__return_false' );
		remove_filter( 'wp_image_editors', array( $this, 'heic_image_editor' ) );

		parent::tearDown();
	}

	/**
	 * Image editor list with a stub editor that supports HEIC.
	 */
	public function heic_image_editor() {
		return array( 'BP_Tests_Media_Heic_Image_Editor_Stub' );
	}

	public function test_returns_a_boolean() {
		$this->assertIsBool( bboss_media_is_heic_upload_supported() );
	}

	public function test_filter_turns_support_on() {
		add_filter( 'bb_media_is_heic_upload_supported', '__return_true' );

		$this->assertTrue( bboss_media_is_heic_upload_supported() );
	}

	public function test_filter_turns_support_off() {
		add_filter( 'bb_media_is_heic_upload_supported', '__return_false' );

		$this->assertFalse( bboss_media_is_heic_upload_supported() );
	}

	public function test_server_probe_is_cached_for_the_request() {
		$first = bboss_media_is_heic_upload_supported();

		// An editor that supports HEIC appears after the first call: the cached probe is kept.
		add_filter( 'wp_image_editors', array( $this, 'heic_image_editor' ) );
		$this->assertTrue( wp_image_editor_supports( array( 'mime_type' => 'image/heic' ) ), 'The stub editor must report HEIC support.' );

		$this->assertSame( $first, bboss_media_is_heic_upload_supported() );
	}

	public function test_filter_still_applies_after_the_probe_is_cached() {
		bboss_media_is_heic_upload_supported();

		add_filter( 'bb_media_is_heic_upload_supported', '__return_true' );
		$this->assertTrue( bboss_media_is_heic_upload_supported() );

		remove_filter( 'bb_media_is_heic_upload_supported', '__return_true' );
		add_filter( 'bb_media_is_heic_upload_supported', '__return_false' );
		$this->assertFalse( bboss_media_is_heic_upload_supported() );
	}

	public function test_allowed_mimes_include_heic_when_supported() {
		add_filter( 'bb_media_is_heic_upload_supported', '__return_true' );

		$mimes = bboss_media_allowed_mimes( array() );

		$this->assertSame( 'image/heic', $mimes['heic'] );
		$this->assertSame( 'image/heif', $mimes['heif'] );
	}

	public function test_allowed_mimes_exclude_heic_when_not_supported() {
		add_filter( 'bb_media_is_heic_upload_supported', '__return_false' );

		$mimes = bboss_media_allowed_mimes( array() );

		$this->assertArrayNotHasKey( 'heic', $mimes );
		$this->assertArrayNotHasKey( 'heif', $mimes );
		$this->assertNotContains( 'image/heic', $mimes );
		$this->assertNotContains( 'image/heif', $mimes );
	}

	public function test_allowed_mimes_keep_the_existing_image_types() {
		$expected = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'gif'          => 'image/gif',
			'png'          => 'image/png',
			'bmp'          => 'image/bmp',
		);

		foreach ( array( '__return_true', '__return_false' ) as $callback ) {
			add_filter( 'bb_media_is_heic_upload_supported', $callback );

			$mimes = bboss_media_allowed_mimes( array( 'pdf' => 'application/pdf' ) );

			remove_filter( 'bb_media_is_heic_upload_supported', $callback );

			// The incoming list is replaced, never merged.
			$this->assertArrayNotHasKey( 'pdf', $mimes, $callback );
			$this->assertSame( $expected, array_intersect_key( $mimes, $expected ), $callback );
			$this->assertSame( '__return_true' === $callback ? 6 : 4, count( $mimes ), $callback );
		}
	}
}

/**
 * Minimal image editor that claims HEIC support, for wp_image_editor_supports().
 */
class BP_Tests_Media_Heic_Image_Editor_Stub {

	public static function test( $args = array() ) {
		return true;
	}

	public static function supports_mime_type( $mime_type ) {
		return 'image/heic' === $mime_type;
	}
}
