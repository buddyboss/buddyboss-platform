<?php
/**
 * @group core
 * @group avatars
 */
class BP_Tests_Avatars extends BP_UnitTestCase {
	private $params = array();

	private function clean_existing_avatars( $type = 'user' ) {
		if ( 'user' === $type ) {
			$avatar_dir = 'avatars';
		} elseif ( 'group' === $object ) {
			$avatar_dir = 'group-avatars';
		}

		if ( is_dir( bboss_core_avatar_upload_path() . '/' . $avatar_dir ) ) {
			rename( bboss_core_avatar_upload_path() . '/' . $avatar_dir, bboss_core_avatar_upload_path() . '/' . $avatar_dir . '-bak' );
		}

		$this->rrmdir( bboss_core_avatar_upload_path() . '/' . $avatar_dir );
	}

	private function restore_existing_avatars( $type = 'user' ) {
		if ( 'user' === $type ) {
			$avatar_dir = 'avatars';
		} elseif ( 'group' === $object ) {
			$avatar_dir = 'group-avatars';
		}

		$this->rrmdir( bboss_core_avatar_upload_path() . '/' . $avatar_dir );

		if ( is_dir( bboss_core_avatar_upload_path() . '/' . $avatar_dir . '-bak' ) ) {
			rename( bboss_core_avatar_upload_path() . '/' . $avatar_dir . '-bak', bboss_core_avatar_upload_path() . '/' . $avatar_dir );
		}
	}

	/**
	 * @ticket BP4948
	 */
	function test_avatars_on_non_root_blog() {
		// Do not pass 'Go', do not collect $200
		if ( ! is_multisite() ) {
			return;
		}

		$u = self::factory()->user->create();

		// get BP root blog's upload directory data
		$upload_dir = wp_upload_dir();

		// create new subsite
		$blog_id = self::factory()->blog->create( array(
			'user_id' => $u,
			'title'   => 'Test Title',
			'path'    => '/path' . rand() . time() . '/',
		) );

		// emulate a page load on the new sub-site
		$this->go_to( get_blog_option( $blog_id, 'siteurl' ) );

		// test to see if the upload dir is correct
		$this->assertEquals( $upload_dir['baseurl'], bboss_core_avatar_url() );

		// reset globals
		$this->go_to( '/' );
	}

	/**
	 * @group bp_get_user_has_avatar
	 */
	public function test_bp_get_user_has_avatar_no_avatar_uploaded() {
		$this->clean_existing_avatars();

		$u = self::factory()->user->create();
		$this->assertFalse( bboss_get_user_has_avatar( $u ) );
		$this->restore_existing_avatars();
	}

	/**
	 * @group bp_get_user_has_avatar
	 */
	public function test_bp_get_user_has_avatar_has_avatar_uploaded() {
		$u = self::factory()->user->create();

		// Fake it
		add_filter( 'bp_core_fetch_avatar_url', array( $this, 'avatar_cb' ) );

		$this->assertTrue( bboss_get_user_has_avatar( $u ) );

		remove_filter( 'bp_core_fetch_avatar_url', array( $this, 'avatar_cb' ) );
	}

	public function avatar_cb() {
		return 'foo';
	}

	/**
	 * @group bp_core_fetch_avatar
	 */
	public function test_bp_core_fetch_avatar_parameter_conservation() {
		// First, run the check with custom parameters, specifying no gravatar.
		$this->params = array(
			'item_id'       => 1406,
			'object'        => 'custom_object',
			'type'          => 'full',
			'avatar_dir'    => 'custom-dir',
			'width'         => 48,
			'height'        => 54,
			'class'         => 'custom-class',
			'css_id'        => 'custom-css-id',
			'alt'           => 'custom alt',
			'email'         => 'avatar@avatar.org',
			'no_grav'       => true,
			'html'          => true,
			'title'         => 'custom-title',
			'extra_attr'    => 'data-testing="buddypress"',
			'scheme'        => 'http',
			'rating'        => get_option( 'avatar_rating' ),
			'force_default' => false,
		);

		// Check to make sure the custom parameters survived the function all the way up to output
		add_filter( 'bp_core_fetch_avatar', array( $this, 'bp_core_fetch_avatar_filter_check' ), 12, 2 );
		$avatar = bboss_core_fetch_avatar( $this->params );

		// Re-run check, allowing gravatars.
		$this->params['no_grav'] = false;
		$avatar = bboss_core_fetch_avatar( $this->params );

		remove_filter( 'bp_core_fetch_avatar', array( $this, 'bp_core_fetch_avatar_filter_check' ), 12 );

		unset( $this->params );
	}

	public function bp_core_fetch_avatar_filter_check( $html, $params ) {
		// Check that the passed parameters match the original custom parameters.
		$this->assertEmpty( array_merge( array_diff( $params, $this->params ), array_diff( $this->params, $params ) ) );

		// Check the returned html to see that it matches an expected value.
		// Get the correct default avatar, based on whether gravatars are allowed.
		if ( $params['no_grav'] ) {
			$avatar_url = bboss_core_avatar_default( 'local', $params );
		} else {
			// This test has the slight odor of hokum since it recreates so much code that could be changed at any time.
			$bp = bboss();
			$host = '//www.gravatar.com/avatar/';

			// Set expected gravatar type
			if ( empty( $bp->grav_default->{$this->params['object']} ) ) {
				$default_grav = 'wavatar';
			} elseif ( 'mystery' == $bp->grav_default->{$this->params['object']} ) {
				$default_grav = apply_filters( 'bp_core_mysteryman_src', 'mm', $this->params['width'] );
			} else {
				$default_grav = $bp->grav_default->{$this->params['object']};
			}

			$avatar_url = $host . md5( strtolower( $this->params['email'] ) );

			// Main Gravatar URL args.
			$url_args = array(
				's' => $this->params['width']
			);

			// Force default.
			if ( ! empty( $this->params['force_default'] ) ) {
				$url_args['f'] = 'y';
			}

			// Gravatar rating; http://bit.ly/89QxZA
			$rating = strtolower( get_option( 'avatar_rating' ) );
			if ( ! empty( $rating ) ) {
				$url_args['r'] = $rating;
			}

			// Default avatar.
			if ( 'gravatar_default' !== $default_grav ) {
				$url_args['d'] = $default_grav;
			}

			// Set up the Gravatar URL.
			$avatar_url = esc_url( add_query_arg(
				rawurlencode_deep( array_filter( $url_args ) ),
				$avatar_url
			) );

		}

		$expected_html = '<img src="' . $avatar_url . '" id="' . $this->params['css_id'] . '" class="' . $this->params['class'] . ' ' . $this->params['object'] . '-' . $this->params['item_id'] . '-avatar avatar-' . $this->params['width'] . ' photo" width="' . $this->params['width'] . '" height="' . $this->params['height'] . '" alt="' . $this->params['alt'] . '" title="' . $this->params['title'] . '" ' . $this->params['extra_attr'] . ' />';

		$this->assertEquals( $html, $expected_html );
	}

	/**
	 * @group bp_core_fetch_avatar
	 */
	public function test_bp_core_fetch_avatar_class_attribute() {
		$u = self::factory()->user->create();

		$hw = 100;
		$args = array(
			'item_id'    => $u,
			'object'     => 'user',
			'type'       => 'full',
			'width'      => $hw,
			'height'     => $hw,
			'class'      => '',
			'no_grav'    => true,
			'html'       => true,
		);

		// Class attribute is empty
		$avatar = bboss_core_fetch_avatar( $args );
		$expected = array( 'avatar', 'user-' . $u . '-avatar', 'avatar-' . $hw );
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $avatar, $matches );
		$classes = explode( ' ', $matches[1] );
		$this->assertSame( $expected, array_intersect_key( $expected, $classes ) );

		// Class attribute is a String
		$args['class'] = 'custom-class class-custom';
		$avatar = bboss_core_fetch_avatar( $args );
		$expected = array_merge( explode( ' ', $args['class'] ), array( 'user-' . $u . '-avatar', 'avatar-' . $hw ) );
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $avatar, $matches );
		$classes = explode( ' ', $matches[1] );
		$this->assertSame( $expected, array_intersect_key( $expected, $classes ) );

		// Class attribute is an Array
		$args['class'] = array( 'custom-class', 'class-custom' );
		$avatar = bboss_core_fetch_avatar( $args );
		$expected = array_merge( $args['class'], array( 'user-' . $u . '-avatar', 'avatar-' . $hw ) );
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $avatar, $matches );
		$classes = explode( ' ', $matches[1] );
		$this->assertSame( $expected, array_intersect_key( $expected, $classes ) );
	}

	/**
	 * @group bp_core_check_avatar_type
	 */
	public function test_bp_core_check_avatar_type() {
		$plugin_dir = trailingslashit( bboss()->plugin_dir );

		$file = array(
			'file' => array(
				'name' => 'humans.txt',
				'type' => 'text/plain',
				'tmp_name' => $plugin_dir . 'humans.txt',
			)
		);

		$this->assertFalse( bboss_core_check_avatar_type( $file ) );

		$file = array(
			'file' => array(
				'name' => 'profile-avatar-buddyboss.png',
				'type' => 'image/png',
				'tmp_name' => $plugin_dir . 'bboss-core/images/profile-avatar-buddyboss.png',
			)
		);

		$this->assertTrue( bboss_core_check_avatar_type( $file ) );

		$file = array(
			'file' => array(
				'name' => 'profile-avatar-buddyboss.png',
				'type' => 'application/octet-stream',
				'tmp_name' => $plugin_dir . 'bboss-core/images/profile-avatar-buddyboss.png',
			)
		);

		$this->assertTrue( bboss_core_check_avatar_type( $file ), 'flash is using application/octet-stream for image uploads' );
	}

	/**
	 * @group bp_core_check_avatar_type
	 * @group bp_core_get_allowed_avatar_types
	 */
	public function test_bp_core_get_allowed_avatar_types_filter() {
		add_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_add_type' ) );

		$this->assertEquals( array( 'jpeg', 'gif', 'png' ), bboss_core_get_allowed_avatar_types() );

		remove_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_add_type' ) );

		add_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_remove_type' ) );

		$this->assertEquals( array( 'gif', 'png' ), bboss_core_get_allowed_avatar_types() );

		remove_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_remove_type' ) );

		add_filter( 'bp_core_get_allowed_avatar_types', '__return_empty_array' );

		$this->assertEquals( array( 'jpeg', 'gif', 'png' ), bboss_core_get_allowed_avatar_types() );

		remove_filter( 'bp_core_get_allowed_avatar_types', '__return_empty_array' );
	}

	/**
	 * @group bp_core_check_avatar_type
	 * @group bp_core_get_allowed_avatar_mimes
	 */
	public function test_bp_core_get_allowed_avatar_mimes() {
		$mimes = bboss_core_get_allowed_avatar_mimes();

		$this->assertEqualSets( array( 'jpeg', 'gif', 'png', 'jpg' ), array_keys( $mimes ) );
		$this->assertEqualSets( array( 'image/jpeg', 'image/gif', 'image/png', 'image/jpeg' ), array_values( $mimes ) );

		add_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_add_type' ) );

		$this->assertEqualSets( array( 'image/jpeg', 'image/gif', 'image/png', 'image/jpeg' ), array_values( bboss_core_get_allowed_avatar_mimes() ) );

		remove_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_add_type' ) );

		add_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_remove_type' ) );

		$this->assertEqualSets( array( 'image/gif', 'image/png' ), array_values( bboss_core_get_allowed_avatar_mimes() ) );

		remove_filter( 'bp_core_get_allowed_avatar_types', array( $this, 'avatar_types_filter_remove_type' ) );

		add_filter( 'bp_core_get_allowed_avatar_types', '__return_empty_array' );

		$this->assertEqualSets( array( 'image/jpeg', 'image/gif', 'image/png', 'image/jpeg' ), array_values( bboss_core_get_allowed_avatar_mimes() ) );

		remove_filter( 'bp_core_get_allowed_avatar_types', '__return_empty_array' );
	}

	public function avatar_types_filter_add_type( $types ) {
		$types[] = 'bmp';

		return $types;
	}

	public function avatar_types_filter_remove_type( $types ) {
		$jpeg = array_shift( $types );

		return $types;
	}

	/**
	 * @group BP7056
	 */
	public function test_no_grav_default_should_respect_thumb_type() {
		$found = bboss_core_fetch_avatar( array(
			'item_id' => 12345,
			'object' => 'user',
			'type' => 'thumb',
			'no_grav' => true,
			'html' => false,
		) );

		$this->assertContains( 'profile-avatar-buddyboss-50.png', $found );
	}

	/**
	 * @group BP7056
	 */
	public function test_no_grav_default_should_return_thumb_avatar_for_small_enough_width() {
		$found = bboss_core_fetch_avatar( array(
			'item_id' => 12345,
			'object' => 'user',
			'type' => 'full',
			'width' => '50',
			'no_grav' => true,
			'html' => false,
		) );

		$this->assertContains( 'profile-avatar-buddyboss-50.png', $found );
	}

	/**
	 * @group BP7056
	 */
	public function test_no_grav_default_should_return_full_avatar_for_thumb_when_thumb_width_is_too_wide() {
		add_filter( 'bp_core_avatar_thumb_width', array( $this, 'filter_thumb_width' ) );
		$found = bboss_core_fetch_avatar( array(
			'item_id' => 12345,
			'object' => 'user',
			'type' => 'thumb',
			'no_grav' => true,
			'html' => false,
		) );
		remove_filter( 'bp_core_avatar_thumb_width', array( $this, 'filter_thumb_width' ) );

		$this->assertContains( 'profile-avatar-buddyboss.png', $found );
	}

	public function filter_thumb_width() {
		return 51;
	}

	/**
	 * Keep webcam capture tests away from the real avatars folder.
	 */
	public function filter_capture_upload_path() {
		return get_temp_dir() . 'bb-tests-webcam-capture';
	}

	public function filter_capture_max_filesize() {
		return 100;
	}

	/**
	 * A 1x1 PNG image.
	 */
	private function get_capture_png() {
		return base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_reject_data_that_is_not_a_png_or_jpeg() {
		add_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
		$_POST['item_type'] = null;

		$item_dir = bboss_core_avatar_upload_path() . '/avatars/12345';
		$payloads = array(
			'text'      => 'not an image',
			'html'      => '<html><script>alert(1)</script></html>',
			'php'       => '<?php phpinfo(); ?>',
			'gif'       => base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ),
			'not bytes' => false,
		);

		foreach ( $payloads as $name => $payload ) {
			$this->assertFalse( bboss_avatar_handle_capture( $payload, 12345 ), $name );
			$this->assertFalse( is_dir( $item_dir ), $name );
		}

		unset( $_POST['item_type'] );
		remove_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_reject_capture_over_the_avatar_size_limit() {
		add_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
		add_filter( 'bp_core_avatar_original_max_filesize', array( $this, 'filter_capture_max_filesize' ) );
		$_POST['item_type'] = null;

		// Bigger than the 100 bytes limit, the appended bytes keep it a readable PNG.
		$found = bboss_avatar_handle_capture( $this->get_capture_png() . str_repeat( 'a', 200 ), 12345 );

		unset( $_POST['item_type'] );
		remove_filter( 'bp_core_avatar_original_max_filesize', array( $this, 'filter_capture_max_filesize' ) );
		$is_dir = is_dir( bboss_core_avatar_upload_path() . '/avatars/12345' );
		remove_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );

		$this->assertFalse( $found );
		$this->assertFalse( $is_dir );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_store_a_reencoded_image() {
		if ( is_wp_error( wp_get_image_editor( DIR_TESTDATA . '/images/test-image.png' ) ) ) {
			$this->markTestSkipped( 'This test requires an image editor.' );
		}

		add_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
		// Stop before the crop, to look at the stored capture.
		add_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$_POST['item_type'] = null;

		$posted = $this->get_capture_png() . '<?php echo "not image data"; ?>';
		$found  = bboss_avatar_handle_capture( $posted, 12345 );

		$file     = bboss_core_avatar_upload_path() . '/avatars/12345/webcam-capture-12345.png';
		$exists   = file_exists( $file );
		$contents = $exists ? file_get_contents( $file ) : '';
		$size     = $exists ? getimagesize( $file ) : array( 'mime' => '' );
		$leftover = glob( get_temp_dir() . 'webcam-capture*' );

		unset( $_POST['item_type'] );
		remove_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$this->rrmdir( bboss_core_avatar_upload_path() );
		remove_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );

		$this->assertTrue( $found );
		$this->assertTrue( $exists );
		$this->assertSame( 'image/png', $size['mime'] );
		$this->assertNotSame( $posted, $contents );
		$this->assertFalse( strpos( $contents, '<?php' ) );
		$this->assertEmpty( $leftover );
	}

	/**
	 * Temp files the webcam capture made during a test.
	 *
	 * @var string[]
	 */
	private $capture_temp_files = array();

	/**
	 * Records the temp files made for a webcam capture.
	 *
	 * @param string $filename Unique file name.
	 * @param string $ext      File extension.
	 * @param string $dir      Folder of the file.
	 * @return string
	 */
	public function record_capture_temp_file( $filename, $ext, $dir ) {
		if ( 0 === strpos( $filename, 'webcam-capture' ) ) {
			$this->capture_temp_files[] = trailingslashit( $dir ) . $filename;
		}

		return $filename;
	}

	/**
	 * Keeps the capture in a test folder and records its temp files.
	 */
	private function start_capture_test() {
		add_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
		add_filter( 'wp_unique_filename', array( $this, 'record_capture_temp_file' ), 10, 3 );
		$_POST['item_type']       = null;
		$this->capture_temp_files = array();
	}

	/**
	 * Removes the test folder and the filters of start_capture_test().
	 */
	private function end_capture_test() {
		unset( $_POST['item_type'] );
		remove_filter( 'wp_unique_filename', array( $this, 'record_capture_temp_file' ), 10 );
		$this->rrmdir( bboss_core_avatar_upload_path() );
		remove_filter( 'bp_core_avatar_upload_path', array( $this, 'filter_capture_upload_path' ) );
	}

	/**
	 * A PNG or JPEG image made with GD.
	 *
	 * @param string $type   'png' or 'jpeg'.
	 * @param int    $width  Width in pixels.
	 * @param int    $height Height in pixels.
	 * @return string
	 */
	private function make_capture_image( $type = 'png', $width = 20, $height = 20 ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			$this->markTestSkipped( 'This test requires GD to build its images.' );
		}

		$image = imagecreatetruecolor( $width, $height );
		imagefill( $image, 0, 0, imagecolorallocate( $image, 200, 100, 50 ) );

		ob_start();
		if ( 'png' === $type ) {
			imagepng( $image );
		} else {
			imagejpeg( $image );
		}

		return ob_get_clean();
	}

	/**
	 * A PNG chunk.
	 *
	 * @param string $type Chunk type.
	 * @param string $data Chunk data.
	 * @return string
	 */
	private function make_png_chunk( $type, $data ) {
		return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
	}

	/**
	 * A black grayscale PNG of the given dimensions, small whatever its dimensions.
	 *
	 * @param int $width  Width in pixels.
	 * @param int $height Height in pixels.
	 * @return string
	 */
	private function make_png_of_dimensions( $width, $height ) {
		$rows = str_repeat( "\0" . str_repeat( "\0", $width ), $height );

		return "\x89PNG\r\n\x1a\n"
			. $this->make_png_chunk( 'IHDR', pack( 'NNCCCCC', $width, $height, 8, 0, 0, 0, 0 ) )
			. $this->make_png_chunk( 'IDAT', gzcompress( $rows, 9 ) )
			. $this->make_png_chunk( 'IEND', '' );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_reject_an_item_id_that_is_not_a_whole_number() {
		$png = $this->make_capture_image();
		$this->start_capture_test();
		// Stop before the crop, to look at the stored capture.
		add_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );

		$results = array();
		foreach ( array( '12345.php', '12345/../1', '1e3', ' 12345', '12345 ', '-12345', 1.5, array( 12345 ) ) as $item_id ) {
			$results[ wp_json_encode( $item_id ) ] = bboss_avatar_handle_capture( $png, $item_id );
		}

		$stored_for_bad_ids = glob( bboss_core_avatar_upload_path() . '/avatars/*' );
		$found              = bboss_avatar_handle_capture( $png, '12345' );
		$stored             = file_exists( bboss_core_avatar_upload_path() . '/avatars/12345/webcam-capture-12345.png' );

		remove_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$this->end_capture_test();

		foreach ( $results as $item_id => $result ) {
			$this->assertFalse( $result, $item_id );
		}

		$this->assertEmpty( $stored_for_bad_ids );
		$this->assertTrue( $found );
		$this->assertTrue( $stored );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_remove_its_temp_file() {
		$payloads = array(
			'text'           => 'not an image',
			'gif'            => base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ),
			'too wide'       => $this->make_png_of_dimensions( 4097, 1 ),
			'stored capture' => $this->make_capture_image(),
		);

		$this->start_capture_test();
		add_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );

		$temp_files = array();
		foreach ( $payloads as $name => $payload ) {
			$this->capture_temp_files = array();
			bboss_avatar_handle_capture( $payload, 12345 );
			$temp_files[ $name ] = $this->capture_temp_files;
		}

		remove_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$this->end_capture_test();

		foreach ( $temp_files as $name => $files ) {
			$this->assertCount( 1, $files, $name );
			$this->assertFileDoesNotExist( $files[0], $name );
		}
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_reject_a_capture_over_the_dimension_limit() {
		$this->start_capture_test();
		add_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );

		$too_wide = bboss_avatar_handle_capture( $this->make_png_of_dimensions( 4097, 1 ), 12345 );
		$too_tall = bboss_avatar_handle_capture( $this->make_png_of_dimensions( 1, 4097 ), 12345 );
		$stored   = glob( bboss_core_avatar_upload_path() . '/avatars/12345/*' );
		$at_limit = bboss_avatar_handle_capture( $this->make_png_of_dimensions( 4096, 1 ), 12345 );

		add_filter( 'bb_avatar_capture_max_dimension', array( $this, 'filter_capture_max_dimension' ) );
		$over_filtered_limit = bboss_avatar_handle_capture( $this->make_capture_image( 'png', 20, 20 ), 23456 );
		$stored_filtered     = glob( bboss_core_avatar_upload_path() . '/avatars/23456/*' );
		remove_filter( 'bb_avatar_capture_max_dimension', array( $this, 'filter_capture_max_dimension' ) );

		remove_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$this->end_capture_test();

		$this->assertFalse( $too_wide );
		$this->assertFalse( $too_tall );
		$this->assertEmpty( $stored );
		$this->assertTrue( $at_limit );
		$this->assertFalse( $over_filtered_limit );
		$this->assertEmpty( $stored_filtered );
	}

	/**
	 * A 10 pixels capture dimension limit.
	 */
	public function filter_capture_max_dimension() {
		return 10;
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_not_store_the_metadata_of_the_posted_image() {
		$png  = $this->make_capture_image( 'png' );
		$jpeg = $this->make_capture_image( 'jpeg' );
		$php  = '<?php echo "metadata"; ?>';

		$payloads = array(
			'png text chunks' => substr( $png, 0, 33 )
				. $this->make_png_chunk( 'tEXt', "Comment\0" . $php )
				. $this->make_png_chunk( 'iTXt', "Description\0\0\0\0\0" . $php )
				. substr( $png, 33 ),
			'jpeg comment'    => substr( $jpeg, 0, 2 ) . "\xFF\xFE" . pack( 'n', strlen( $php ) + 2 ) . $php . substr( $jpeg, 2 ),
		);

		$this->start_capture_test();
		add_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );

		$stored = array();
		foreach ( $payloads as $name => $payload ) {
			$found           = bboss_avatar_handle_capture( $payload, 12345 );
			$file            = bboss_core_avatar_upload_path() . '/avatars/12345/webcam-capture-12345.png';
			$stored[ $name ] = array( $found, file_exists( $file ) ? file_get_contents( $file ) : '' );
		}

		remove_filter( 'bp_core_pre_avatar_handle_crop', '__return_false' );
		$this->end_capture_test();

		foreach ( $stored as $name => $result ) {
			$this->assertTrue( $result[0], $name );
			$this->assertNotEmpty( $result[1], $name );
			$this->assertFalse( strpos( $result[1], 'metadata' ), $name );
			$this->assertFalse( strpos( $result[1], '<?php' ), $name );

			foreach ( array( 'tEXt', 'zTXt', 'iTXt' ) as $chunk ) {
				$this->assertFalse( strpos( $result[1], $chunk ), $name . ' ' . $chunk );
			}
		}
	}

	/**
	 * Maps PNG and JPEG images to WebP.
	 *
	 * @param array $output_format Output format mapping.
	 * @return array
	 */
	public function filter_capture_output_format( $output_format ) {
		$output_format['image/png']  = 'image/webp';
		$output_format['image/jpeg'] = 'image/webp';

		return $output_format;
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_store_a_png_when_the_site_maps_png_to_webp() {
		if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$this->markTestSkipped( 'This test requires an image editor supporting WebP.' );
		}

		$user_id = self::factory()->user->create();
		$old     = get_current_user_id();
		self::set_current_user( $user_id );

		$png = $this->make_capture_image();
		$this->start_capture_test();
		add_filter( 'image_editor_output_format', array( $this, 'filter_capture_output_format' ) );

		$callbacks_before = $this->count_output_format_callbacks();
		$found            = bboss_avatar_handle_capture( $png, $user_id );
		$callbacks_after  = $this->count_output_format_callbacks();
		$files            = glob( bboss_core_avatar_upload_path() . '/avatars/' . $user_id . '/*' );
		$mapping_kept     = apply_filters( 'image_editor_output_format', array(), '', 'image/png' );

		remove_filter( 'image_editor_output_format', array( $this, 'filter_capture_output_format' ) );
		$this->end_capture_test();
		self::set_current_user( $old );

		$this->assertTrue( $found );
		$this->assertCount( 2, $files );
		$this->assertSame( array(), preg_grep( '/^webcam-capture/', array_map( 'basename', $files ) ) );
		$this->assertSame( 'image/webp', $mapping_kept['image/png'] );
		// The callback added for the capture is removed once it is stored.
		$this->assertSame( $callbacks_before, $callbacks_after );
	}

	/**
	 * Number of callbacks hooked to image_editor_output_format.
	 */
	private function count_output_format_callbacks() {
		global $wp_filter;

		if ( empty( $wp_filter['image_editor_output_format'] ) ) {
			return 0;
		}

		return array_sum( array_map( 'count', $wp_filter['image_editor_output_format']->callbacks ) );
	}

	/**
	 * @group bp_avatar_handle_capture
	 * @ticket PROD-11017
	 */
	public function test_bp_avatar_handle_capture_should_delete_the_capture_when_the_crop_fails() {
		$png = $this->make_capture_image();
		$old = get_current_user_id();
		// Nobody is logged in: the crop is refused.
		self::set_current_user( 0 );
		$this->start_capture_test();

		$found  = bboss_avatar_handle_capture( $png, 12345 );
		$stored = file_exists( bboss_core_avatar_upload_path() . '/avatars/12345/webcam-capture-12345.png' );

		$this->end_capture_test();
		self::set_current_user( $old );

		$this->assertFalse( $found );
		$this->assertFalse( $stored );
	}

	/**
	 * Uploads folder of the cover migration test.
	 *
	 * @param array $uploads Uploads folder data.
	 * @return array
	 */
	public function filter_cover_upload_dir( $uploads ) {
		$uploads['basedir'] = bboss_core_avatar_upload_path() . '/bb-tests-cover-uploads';

		return $uploads;
	}

	/**
	 * Runs in its own process, as it declares a function of the BuddyBoss theme.
	 *
	 * @group bb_to_1_8_6_upload_temp_cover_file
	 * @ticket PROD-11017
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_bb_to_1_8_6_upload_temp_cover_file_should_not_create_a_world_writable_folder() {
		if ( ! function_exists( 'buddyboss_theme_get_option' ) ) {
			/**
			 * The theme has no cover set: the migration reads the cover option instead.
			 */
			function buddyboss_theme_get_option() {
				return '';
			}
		}

		// Inside the avatars uploads folder, so that rrmdir() can remove it.
		$base = bboss_core_avatar_upload_path() . '/bb-tests-cover-uploads';
		$this->rrmdir( $base );
		mkdir( $base );
		chmod( $base, 0777 );

		bboss_update_option( 'buddyboss_profile_cover_default_migration', array( 'url' => site_url( 'wp-includes/images/w-logo-blue.png' ) ) );
		add_filter( 'upload_dir', array( $this, 'filter_cover_upload_dir' ) );

		$cover = bboss_to_1_8_6_upload_temp_cover_file( 'buddyboss_profile_cover_default' );

		remove_filter( 'upload_dir', array( $this, 'filter_cover_upload_dir' ) );
		clearstatcache();
		$parent_mode = fileperms( $base ) & 0777;
		$mode        = is_dir( $base . '/bb-cover' ) ? fileperms( $base . '/bb-cover' ) & 0777 : false;
		$this->rrmdir( $base );

		$this->assertSame( 0777, $parent_mode );
		$this->assertNotEmpty( $cover['path'] );
		$this->assertNotFalse( $mode );
		$this->assertSame( 0, $mode & 0022, sprintf( 'bb-cover mode is %o', $mode ) );
	}
}
