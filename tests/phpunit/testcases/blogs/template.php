<?php

/**
 * @group blogs
 */
class BP_Tests_Blogs_Template extends BP_UnitTestCase {
	/**
	 * @group bp_get_blog_last_active
	 */
	public function test_bp_get_blog_last_active_default_params() {
		// Fake the global
		global $bboss_blogs_template;

		$time = date( 'Y-m-d h:i:s', time() - 24 * 60 * 60 );
		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->last_activity = $time;

		$this->assertEquals( bboss_core_get_last_activity( $time, __( 'active %s', 'buddyboss-community-social-network-groups-forums' ) ), bboss_get_blog_last_active() );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_get_blog_last_active
	 */
	public function test_bp_get_blog_last_active_active_format_true() {
		// Fake the global
		global $bboss_blogs_template;

		$time = date( 'Y-m-d h:i:s', time() - 24 * 60 * 60 );
		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->last_activity = $time;

		$this->assertEquals( bboss_core_get_last_activity( $time, __( 'active %s', 'buddyboss-community-social-network-groups-forums' ) ), bboss_get_blog_last_active( array( 'active_format' => true, ) ) );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_get_blog_last_active
	 */
	public function test_bp_get_blog_last_active_active_format_false() {
		// Fake the global
		global $bboss_blogs_template;

		$time = date( 'Y-m-d h:i:s', time() - 24 * 60 * 60 );
		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->last_activity = $time;

		$this->assertEquals( bboss_core_time_since( $time ), bboss_get_blog_last_active( array( 'active_format' => false, ) ) );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_get_blog_last_active
	 */
	public function test_bp_get_blog_last_active_active_no_last_activity() {
		$this->assertEquals( __( 'Never active', 'buddyboss-community-social-network-groups-forums' ), bboss_get_blog_last_active() );
	}

	/**
	 * @group bp_get_blog_latest_post
	 */
	public function test_bp_get_blog_latest_post_default_params() {
		// Fake the global
		global $bboss_blogs_template;

		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->latest_post = new stdClass;
		$bboss_blogs_template->blog->latest_post->guid = 'foo';
		$bboss_blogs_template->blog->latest_post->post_title = 'bar';

		$this->assertSame( sprintf( __( 'Latest Post: %s', 'buddyboss-community-social-network-groups-forums' ), '<a href="foo">bar</a>' ), bboss_get_blog_latest_post() );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_get_blog_latest_post
	 */
	public function test_bp_get_blog_latest_post_latest_format_true() {
		// Fake the global
		global $bboss_blogs_template;

		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->latest_post = new stdClass;
		$bboss_blogs_template->blog->latest_post->guid = 'foo';
		$bboss_blogs_template->blog->latest_post->post_title = 'bar';

		$this->assertSame( sprintf( __( 'Latest Post: %s', 'buddyboss-community-social-network-groups-forums' ), '<a href="foo">bar</a>' ), bboss_get_blog_latest_post( array( 'latest_format' => true, ) ) );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_get_blog_latest_post
	 */
	public function test_bp_get_blog_latest_post_latest_format_false() {
		// Fake the global
		global $bboss_blogs_template;

		$bboss_blogs_template = new stdClass;
		$bboss_blogs_template->blog = new stdClass;
		$bboss_blogs_template->blog->latest_post = new stdClass;
		$bboss_blogs_template->blog->latest_post->guid = 'foo';
		$bboss_blogs_template->blog->latest_post->post_title = 'bar';

		$this->assertSame( '<a href="foo">bar</a>', bboss_get_blog_latest_post( array( 'latest_format' => false, ) ) );

		$bboss_blogs_template->blog = null;
	}

	/**
	 * @group bp_blog_signup_enabled
	 */
	public function test_bp_signup_enabled_when_registration_setting_does_not_exist_should_default_to_true() {
		$old_settings = $settings = bboss()->site_options;
		if ( is_array( $settings ) && isset( $settings['registration'] ) ) {
			unset( $settings['registration'] );
		}
		bboss()->site_options = $settings;

		$this->assertTrue( bboss_blog_signup_enabled() );

		bboss()->site_options = $old_settings;
	}

	/**
	 * @group bp_blog_signup_enabled
	 */
	public function test_bp_signup_enabled_when_registration_setting_is_all_should_return_true() {
		$old_settings = $settings = bboss()->site_options;

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings['registration'] = 'all';
		bboss()->site_options = $settings;

		$this->assertTrue( bboss_blog_signup_enabled() );

		bboss()->site_options = $old_settings;
	}

	/**
	 * @group bp_blog_signup_enabled
	 */
	public function test_bp_signup_enabled_when_registration_setting_is_blog_should_return_true() {
		$old_settings = $settings = bboss()->site_options;

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings['registration'] = 'blog';
		bboss()->site_options = $settings;

		$this->assertTrue( bboss_blog_signup_enabled() );

		bboss()->site_options = $old_settings;
	}

	/**
	 * @group bp_blog_signup_enabled
	 */
	public function test_bp_signup_enabled_when_registration_setting_is_user_should_return_false() {
		$old_settings = $settings = bboss()->site_options;

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings['registration'] = 'user';
		bboss()->site_options = $settings;

		$this->assertFalse( bboss_blog_signup_enabled() );

		bboss()->site_options = $old_settings;
	}

	/**
	 * @group bp_blog_signup_enabled
	 */
	public function test_bp_signup_enabled_when_registration_setting_is_none_should_return_false() {
		$old_settings = $settings = bboss()->site_options;

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$settings['registration'] = 'none';
		bboss()->site_options = $settings;

		$this->assertFalse( bboss_blog_signup_enabled() );

		bboss()->site_options = $old_settings;
	}

	/**
	 * @group pagination
	 * @group BBoss_Blogs_Template
	 */
	public function test_bp_blogs_template_should_give_precedence_to_bpage_URL_param() {
		if ( ! is_multisite() ) {
			return;
		}

		$request = $_REQUEST;
		$_REQUEST['bpage'] = '5';

		$r = array(
			'type'              => 'active',
			'page_arg'          => 'bpage',
			'page'              => 8,
			'per_page'          => 20,
			'max'               => false,
			'user_id'           => 0,
			'include_blog_ids'  => false,
			'search_terms'      => '',
			'update_meta_cache' => true
		);

		$at = new BBoss_Blogs_Template( $r );

		$this->assertEquals( 5, $at->pag_page );

		$_REQUEST = $request;
	}

	/**
	 * @group pagination
	 * @group BBoss_Blogs_Template
	 */
	public function test_bp_blogs_template_should_reset_0_pag_page_URL_param_to_default_pag_page_value() {
		if ( ! is_multisite() ) {
			return;
		}

		$request = $_REQUEST;
		$_REQUEST['bpage'] = '0';

		$r = array(
			'type'              => 'active',
			'page_arg'          => 'bpage',
			'page'              => 8,
			'per_page'          => 20,
			'max'               => false,
			'user_id'           => 0,
			'include_blog_ids'  => false,
			'search_terms'      => '',
			'update_meta_cache' => true
		);

		$at = new BBoss_Blogs_Template( $r );

		$this->assertEquals( 8, $at->pag_page );

		$_REQUEST = $request;
	}

	/**
	 * @group pagination
	 * @group BBoss_Blogs_Template
	 */
	public function test_bp_blogs_template_should_give_precedence_to_num_URL_param() {
		if ( ! is_multisite() ) {
			return;
		}

		$request = $_REQUEST;
		$_REQUEST['num'] = '14';

		$r = array(
			'type'              => 'active',
			'page_arg'          => 'bpage',
			'page'              => 1,
			'per_page'          => 13,
			'max'               => false,
			'user_id'           => 0,
			'include_blog_ids'  => false,
			'search_terms'      => '',
			'update_meta_cache' => true
		);

		$at = new BBoss_Blogs_Template( $r );

		$this->assertEquals( 14, $at->pag_num );

		$_REQUEST = $request;
	}

	/**
	 * @group pagination
	 * @group BBoss_Blogs_Template
	 */
	public function test_bp_blogs_template_should_reset_0_pag_num_URL_param_to_default_pag_num_value() {
		if ( ! is_multisite() ) {
			return;
		}

		$request = $_REQUEST;
		$_REQUEST['num'] = '0';

		$r = array(
			'type'              => 'active',
			'page_arg'          => 'bpage',
			'page'              => 1,
			'per_page'          => 13,
			'max'               => false,
			'user_id'           => 0,
			'include_blog_ids'  => false,
			'search_terms'      => '',
			'update_meta_cache' => true
		);

		$at = new BBoss_Blogs_Template( $r );

		$this->assertEquals( 13, $at->pag_num );

		$_REQUEST = $request;
	}

}
