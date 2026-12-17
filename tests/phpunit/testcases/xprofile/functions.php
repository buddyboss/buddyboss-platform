<?php

/**
 * @group xprofile
 * @group functions
 */
class BP_Tests_XProfile_Functions extends BP_UnitTestCase {
	public function test_get_hidden_field_types_for_user_loggedout() {
		$duser = self::factory()->user->create();

		$old_current_user = bboss_loggedin_user_id();
		$this->set_current_user( 0 );

		$this->assertEquals( array( 'friends', 'loggedin', 'adminsonly' ), bboss_xprofile_get_hidden_field_types_for_user( $duser, bboss_loggedin_user_id() ) );

		$this->set_current_user( $old_current_user );
	}

	public function test_get_hidden_field_types_for_user_loggedin() {
		$duser = self::factory()->user->create();
		$cuser = self::factory()->user->create();

		$old_current_user = bboss_loggedin_user_id();
		$this->set_current_user( $cuser );

		$this->assertEquals( array( 'friends', 'adminsonly' ), bboss_xprofile_get_hidden_field_types_for_user( $duser, bboss_loggedin_user_id() ) );

		$this->set_current_user( $old_current_user );
	}

	public function test_get_hidden_field_types_for_user_friends() {
		$duser = self::factory()->user->create();
		$cuser = self::factory()->user->create();
		bboss_friends_add_friend( $duser, $cuser, true );

		$old_current_user = bboss_loggedin_user_id();
		$this->set_current_user( $cuser );

		$this->assertEquals( array( 'adminsonly' ), bboss_xprofile_get_hidden_field_types_for_user( $duser, bboss_loggedin_user_id() ) );

		$this->set_current_user( $old_current_user );
	}

	public function test_get_hidden_field_types_for_user_admin() {
		$duser = self::factory()->user->create();
		$cuser = self::factory()->user->create();
		$this->grant_bp_moderate( $cuser );

		$old_current_user = bboss_loggedin_user_id();
		$this->set_current_user( $cuser );

		$this->assertEquals( array(), bboss_xprofile_get_hidden_field_types_for_user( $duser, bboss_loggedin_user_id() ) );

		$this->revoke_bp_moderate( $cuser );
		$this->set_current_user( $old_current_user );
	}

	/**
	 * @group bp_xprofile_update_meta
	 * @ticket BP5180
	 */
	public function test_bp_xprofile_update_meta_with_line_breaks() {
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
		) );

		$meta_value = 'Foo!

Bar!';
		bboss_xprofile_update_meta( $f, 'field', 'linebreak_field', $meta_value );
		$this->assertEquals( $meta_value, bboss_xprofile_get_meta( $f, 'field', 'linebreak_field' ) );
	}

	/**
	 * @group bp_xprofile_fullname_field_id
	 * @group cache
	 */
	public function test_bp_xprofile_fullname_field_id_invalidation() {
		// Prime the cache
		$id = bboss_xprofile_fullname_field_id();

		bboss_update_option( 'bp-xprofile-fullname-field-name', 'foo' );

		$this->assertFalse( wp_cache_get( 'fullname_field_id', 'bp_xprofile' ) );
	}

	/**
	 * @group xprofile_get_field_visibility_level
	 */
	public function test_bp_xprofile_get_field_visibility_level_missing_params() {
		$this->assertSame( '', bboss_xprofile_get_field_visibility_level( 0, 1 ) );
		$this->assertSame( '', bboss_xprofile_get_field_visibility_level( 1, 0 ) );
	}

	/**
	 * @group xprofile_get_field_visibility_level
	 */
	public function test_bp_xprofile_get_field_visibility_level_user_set() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
		) );

		bboss_xprofile_update_meta( $f, 'field', 'default_visibility', 'adminsonly' );
		bboss_xprofile_update_meta( $f, 'field', 'allow_custom_visibility', 'allowed' );

		bboss_xprofile_set_field_visibility_level( $f, $u, 'loggedin' );

		$this->assertSame( 'loggedin', bboss_xprofile_get_field_visibility_level( $f, $u ) );
	}

	/**
	 * @group xprofile_get_field_visibility_level
	 */
	public function test_bp_xprofile_get_field_visibility_level_user_unset() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
		) );

		bboss_xprofile_update_meta( $f, 'field', 'default_visibility', 'adminsonly' );
		bboss_xprofile_update_meta( $f, 'field', 'allow_custom_visibility', 'allowed' );

		$this->assertSame( 'adminsonly', bboss_xprofile_get_field_visibility_level( $f, $u ) );

	}

	/**
	 * @group xprofile_get_field_visibility_level
	 */
	public function test_bp_xprofile_get_field_visibility_level_admin_override() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
		) );

		bboss_xprofile_update_meta( $f, 'field', 'default_visibility', 'adminsonly' );
		bboss_xprofile_update_meta( $f, 'field', 'allow_custom_visibility', 'disabled' );

		bboss_xprofile_set_field_visibility_level( $f, $u, 'loggedin' );

		$this->assertSame( 'adminsonly', bboss_xprofile_get_field_visibility_level( $f, $u ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_empty_object_id() {
		$this->assertFalse( bboss_xprofile_delete_meta( '', 'group' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_empty_object_type() {
		$this->assertFalse( bboss_xprofile_delete_meta( 1, '' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_illegal_object_type() {
		$this->assertFalse( bboss_xprofile_delete_meta( 1, 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 * @ticket BP5399
	 */
	public function test_bp_xprofile_delete_meta_illegal_characters() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );

		$krazy_key = ' f!@#$%^o *(){}o?+';
		bboss_xprofile_delete_meta( $g, 'group', $krazy_key );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 * @ticket BP5399
	 */
	public function test_bp_xprofile_delete_meta_trim_meta_value() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );

		bboss_xprofile_delete_meta( $g, 'group', 'foo', ' bar  ' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_meta_value_match() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertTrue( bboss_xprofile_delete_meta( $g, 'group', 'foo', 'bar' ) );
		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_delete_all() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_update_meta( $g, 'group', 'foo2', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo2' ) );

		$this->assertTrue( bboss_xprofile_delete_meta( $g, 'group' ) );

		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo2' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_with_delete_all_but_no_meta_key() {
		// With no meta key, don't delete for all items - just delete
		// all for a single item
		$g1 = self::factory()->xprofile_group->create();
		$g2 = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g1, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g1, 'group', 'foo1', 'bar1' );
		bboss_xprofile_add_meta( $g2, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g2, 'group', 'foo1', 'bar1' );

		$this->assertTrue( bboss_xprofile_delete_meta( $g1, 'group', '', '', true ) );
		$this->assertEmpty( bboss_xprofile_get_meta( $g1, 'group' ) );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g2, 'group', 'foo' ) );
		$this->assertSame( 'bar1', bboss_xprofile_get_meta( $g2, 'group', 'foo1' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_delete_meta
	 */
	public function test_bp_xprofile_delete_meta_with_delete_all() {
		// With no meta key, don't delete for all items - just delete
		// all for a single item
		$g1 = self::factory()->xprofile_group->create();
		$g2 = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g1, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g1, 'group', 'foo1', 'bar1' );
		bboss_xprofile_add_meta( $g2, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g2, 'group', 'foo1', 'bar1' );

		$this->assertTrue( bboss_xprofile_delete_meta( $g1, 'group', 'foo', '', true ) );
		$this->assertSame( '', bboss_xprofile_get_meta( $g1, 'group', 'foo' ) );
		$this->assertSame( '', bboss_xprofile_get_meta( $g2, 'group', 'foo' ) );
		$this->assertSame( 'bar1', bboss_xprofile_get_meta( $g1, 'group', 'foo1' ) );
		$this->assertSame( 'bar1', bboss_xprofile_get_meta( $g2, 'group', 'foo1' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_empty_object_id() {
		$this->assertFalse( bboss_xprofile_get_meta( 0, 'group' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_empty_object_type() {
		$this->assertFalse( bboss_xprofile_get_meta( 1, '' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_illegal_object_type() {
		$this->assertFalse( bboss_xprofile_get_meta( 1, 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_no_meta_key() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_update_meta( $g, 'group', 'foo2', 'bar' );

		$meta = bboss_xprofile_get_meta( $g, 'group' );

		// Group creation stores its own meta (is_repeater_enabled), so assert on the keys
		// this test sets rather than on the whole meta bag.
		$this->assertSame( array( 'bar' ), $meta['foo'] );
		$this->assertSame( array( 'bar' ), $meta['foo2'] );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_single_true() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'baz' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) ); // default is true
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo', true ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_single_false() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'baz' );
		$this->assertSame( array( 'bar', 'baz' ), bboss_xprofile_get_meta( $g, 'group', 'foo', false ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_get_meta
	 */
	public function test_bp_xprofile_get_meta_no_meta_key_no_results() {
		$g = self::factory()->xprofile_group->create();

		// A freshly created group is not meta-free (group creation stores
		// is_repeater_enabled), so assert that no user meta key was invented for it.
		$meta = bboss_xprofile_get_meta( $g, 'group' );
		$this->assertArrayNotHasKey( 'foo', $meta );
		$this->assertArrayNotHasKey( 'foo2', $meta );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_no_object_id() {
		$this->assertFalse( bboss_xprofile_update_meta( 0, 'group', 'foo', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_no_object_type() {
		$this->assertFalse( bboss_xprofile_update_meta( 1, '', 'foo', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_illegal_object_type() {
		$this->assertFalse( bboss_xprofile_update_meta( 1, 'foo', 'foo', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 * @ticket BP5399
	 */
	public function test_bp_xprofile_update_meta_illegal_characters() {
		$g = self::factory()->xprofile_group->create();
		$krazy_key = ' f!@#$%^o *(){}o?+';
		bboss_xprofile_update_meta( $g, 'group', $krazy_key, 'bar' );
		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_stripslashes() {
		$g = self::factory()->xprofile_group->create();
		$v = "Totally \'tubular\'";
		bboss_xprofile_update_meta( $g, 'group', 'foo', $v );
		$this->assertSame( stripslashes( $v ), bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_empty_value_delete() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_update_meta( $g, 'group', 'foo', '' );
		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_new() {
		$g = self::factory()->xprofile_group->create();
		$this->assertSame( '', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertNotEmpty( bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' ) );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_existing() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertTrue( bboss_xprofile_update_meta( $g, 'group', 'foo', 'baz' ) );
		$this->assertSame( 'baz', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_same_value() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' );
		$this->assertSame( 'bar', bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
		$this->assertFalse( bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 */
	public function test_bp_xprofile_update_meta_prev_value() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );

		// In earlier versions of WordPress, bp_activity_update_meta()
		// returns true even on failure. However, we know that in these
		// cases the update is failing as expected, so we skip this
		// assertion just to keep our tests passing
		// See https://core.trac.wordpress.org/ticket/24933
		if ( version_compare( $GLOBALS['wp_version'], '3.7', '>=' ) ) {
			$this->assertFalse( bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar2', 'baz' ) );
		}

		$this->assertTrue( bboss_xprofile_update_meta( $g, 'group', 'foo', 'bar2', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 * @ticket BP5919
	 */
	public function test_bp_xprofile_update_meta_where_sql_filter_keywords_are_in_quoted_value() {
		$g = self::factory()->xprofile_group->create();
		$value = "SELECT object_id FROM wp_bp_xprofile_groups WHERE \"foo\" VALUES (foo = 'bar'";
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_update_meta( $g, 'group', 'foo', $value );
		$this->assertSame( $value, bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_update_meta
	 * @ticket BP5919
	 */
	public function test_bp_xprofile_update_meta_where_meta_id_is_in_quoted_value() {
		$g = self::factory()->xprofile_group->create();
		$value = "foo meta_id bar";
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		bboss_xprofile_update_meta( $g, 'group', 'foo', $value );
		$this->assertSame( $value, bboss_xprofile_get_meta( $g, 'group', 'foo' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_add_meta
	 */
	public function test_bp_xprofile_add_meta_no_meta_key() {
		$this->assertFalse( bboss_xprofile_add_meta( 1, 'group', '', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_add_meta
	 */
	public function test_bp_xprofile_add_meta_empty_object_id() {
		$this->assertFalse( bboss_xprofile_add_meta( 0, 'group', 'foo', 'bar' ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_add_meta
	 */
	public function test_bp_xprofile_add_meta_existing_unique() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		$this->assertFalse( bboss_xprofile_add_meta( $g, 'group', 'foo', 'baz', true ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_add_meta
	 */
	public function test_bp_xprofile_add_meta_existing_not_unique() {
		$g = self::factory()->xprofile_group->create();
		bboss_xprofile_add_meta( $g, 'group', 'foo', 'bar' );
		$this->assertNotEmpty( bboss_xprofile_add_meta( $g, 'group', 'foo', 'baz' ) );
	}

	/**
	 * @group bp_get_member_profile_data
	 */
	public function test_bp_get_member_profile_data_inside_loop() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'name' => 'Neato',
		) );
		bboss_xprofile_set_field_data( $f, $u, 'foo' );

		if ( bboss_has_members() ) : while ( bboss_members() ) : bboss_the_member();
		$found = bboss_get_member_profile_data( array(
			'user_id' => $u,
			'field' => 'Neato',
		) );
		endwhile; endif;

		// Cleanup
		unset( $GLOBALS['bboss_members_template'] );

		$this->assertSame( 'foo', $found );
	}
	/**
	 * @group bp_get_member_profile_data
	 */
	public function test_bp_get_member_profile_data_outside_of_loop() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'name' => 'Kewl',
		) );
		bboss_xprofile_set_field_data( $f, $u, 'foo' );

		$found = bboss_get_member_profile_data( array(
			'user_id' => $u,
			'field' => 'Kewl',
		) );

		$this->assertSame( 'foo', $found );
	}

	/**
	 * @group xprofile_set_field_data
	 */
	public function test_get_field_data_integer_zero() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'number',
			'name' => 'Pens',
		) );
		bboss_xprofile_set_field_data( $f, $u, 0 );

		$this->assertEquals( 0, bboss_xprofile_get_field_data( 'Pens', $u ) );
	}

	/**
	 * @group xprofile_set_field_data
	 * @ticket BP5836
	 */
	public function test_xprofile_sync_bp_profile_new_user() {
		$post_vars = $_POST;

		// add_user()/edit_user() are wp-admin operations performed by a logged-in
		// administrator. Without a current user, bp_xprofile_validate_nickname_value()
		// takes its registration-page branch (! is_user_logged_in()), which has no notion
		// of "the user being edited" and rejects the member's own unchanged nickname.
		$old_user = get_current_user_id();
		$this->set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$_POST = array(
			'user_login' => 'foobar',
			'pass1'      => 'password',
			'pass2'      => 'password',
			'role'       => 'subscriber',
			'email'      => 'foo@bar.com',
			'first_name' => 'Foo',
			'last_name'  => 'Bar',
		);

		$id = add_user();
		$this->assertNotWPError( $id, 'The fixture user could not be created.' );

		$_POST = array(
			'display_name' => 'Bar Foo',
			'email' => 'foo@bar.com',
			'nickname' => 'foobar',
		);

		$id = edit_user( $id );
		$this->assertNotWPError( $id, 'Re-saving a user with an unchanged nickname must not be rejected.' );

		// clean up post vars
		$_POST = $post_vars;
		$this->set_current_user( $old_user );

		$this->assertEquals( 'foobar', bboss_xprofile_get_field_data( bboss_xprofile_nickname_field_id(), $id ) );
	}

	/**
	 * @group xprofile_insert_field
	 */
	public function test_xprofile_insert_field_type_option() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'field_order' => 5,
		) );

		$this->assertNotEmpty( $f );
	}

	/**
	 * @group xprofile_insert_field
	 * @ticket BP6354
	 */
	public function test_xprofile_insert_field_should_process_falsey_values_for_boolean_params_on_existing_fields() {
		$g = self::factory()->xprofile_group->create();
		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'type' => 'textbox',
			'name' => 'Foo',
			'is_required' => true,
			'can_delete' => true,
			'is_default_option' => true,
			'parent_id' => 13,
			'field_order' => 5,
			'option_order' => 8,
			'description' => 'foo',
			'order_by' => 'custom',
		) );

		$this->assertNotEmpty( $f );

		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 1, $field->is_required );
		$this->assertEquals( 1, $field->can_delete );
		$this->assertEquals( 1, $field->is_default_option );
		$this->assertEquals( 13, $field->parent_id );
		$this->assertEquals( 5, $field->field_order );
		$this->assertEquals( 8, $field->option_order );
		$this->assertEquals( 'foo', $field->description );
		$this->assertEquals( 'custom', $field->order_by );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'type' => 'textbox',
			'name' => 'Foo',
			'is_required' => false,
			'can_delete' => false,
			'is_default_option' => false,
			'parent_id' => 0,
			'field_order' => 0,
			'option_order' => 0,
			'description' => '',
			'order_by' => '',
		) );

		$this->assertNotEmpty( $f );

		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 0, $field->is_required );
		$this->assertEquals( 0, $field->can_delete );
		$this->assertEquals( 0, $field->is_default_option );
		$this->assertEquals( 0, $field->parent_id );
		$this->assertEquals( 0, $field->field_order );
		$this->assertEquals( 0, $field->option_order );
		$this->assertEquals( '', $field->description );
		$this->assertEquals( '', $field->order_by );
	}

	/**
	 * @group xprofile_insert_field
	 */
	public function test_xprofile_insert_field_type_option_option_order() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'option_order' => 5,
		) );

		$field = new BBoss_XProfile_Field( $f );

		$this->assertEquals( 5, $field->option_order );
	}

	/**
	 * @group xprofile_insert_field
	 * @ticket BP6137
	 */
	public function test_xprofile_insert_field_should_set_is_default_option_to_false_for_new_option() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'field_order' => 5,
			'is_default_option' => false,
		) );

		$this->assertNotEmpty( $f );
		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 0, $field->is_default_option );
	}

	/**
	 * @group xprofile_insert_field
	 * @ticket BP6137
	 */
	public function test_xprofile_insert_field_should_set_is_default_option_to_true_for_new_option() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'field_order' => 5,
			'is_default_option' => true,
		) );

		$this->assertNotEmpty( $f );
		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 1, $field->is_default_option );
	}

	/**
	 * @group xprofile_insert_field
	 * @ticket BP6137
	 */
	public function test_xprofile_insert_field_should_set_is_default_option_to_false_for_existing_option() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'field_order' => 5,
			'is_default_option' => true,
		) );

		$this->assertNotEmpty( $f );
		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 1, $field->is_default_option );

		$f = bboss_xprofile_insert_field( array(
			'field_id' => $f,
			'field_group_id' => $g,
			'type' => 'textbox',
			'is_default_option' => false,
		) );

		$field2 = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 0, $field2->is_default_option );
	}

	/**
	 * @group xprofile_insert_field
	 * @ticket BP6137
	 */
	public function test_xprofile_insert_field_should_set_is_default_option_to_true_for_existing_option() {
		$g = self::factory()->xprofile_group->create();
		$parent = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Parent',
		) );

		$f = bboss_xprofile_insert_field( array(
			'field_group_id' => $g,
			'parent_id' => $parent,
			'type' => 'option',
			'name' => 'Option 1',
			'field_order' => 5,
			'is_default_option' => false,
		) );

		$this->assertNotEmpty( $f );
		$field = new BBoss_XProfile_Field( $f );
		$this->assertEquals( 0, $field->is_default_option );

		$f = bboss_xprofile_insert_field( array(
			'field_id' => $f,
			'field_group_id' => $g,
			'type' => 'textbox',
			'is_default_option' => true,
		) );

		$field2 = new BBoss_XProfile_Field( $f );

		$this->assertEquals( 1, $field2->is_default_option );
	}

	/**
	 * @group xprofile_update_field_group_position
	 * @group bp_profile_get_field_groups
	 */
	public function test_bp_profile_get_field_groups_update_position() {
		$g1 = self::factory()->xprofile_group->create();
		$g2 = self::factory()->xprofile_group->create();
		$g3 = self::factory()->xprofile_group->create();

		// prime the cache
		bboss_profile_get_field_groups();

		// switch the field group positions for the last two groups
		bboss_xprofile_update_field_group_position( $g2, 3 );
		bboss_xprofile_update_field_group_position( $g3, 2 );

		// now refetch field groups
		$field_groups = bboss_profile_get_field_groups();

		// assert!
		$this->assertEquals( array( 1, $g1, $g3, $g2 ), wp_list_pluck( $field_groups, 'id' ) );
	}

	/**
	 * @ticket BP6638
	 */
	public function test_xprofile_get_field_should_return_bp_xprofile_field_object() {
		global $wpdb;

		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Foo',
		) );

		$field = bboss_xprofile_get_field( $f );

		$this->assertTrue( $field instanceof BBoss_XProfile_Field );
	}

	/**
	 * @ticket BP6638
	 * @group cache
	 */
	public function test_xprofile_get_field_should_prime_field_cache() {
		global $wpdb;

		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'selectbox',
			'name' => 'Foo',
		) );

		$num_queries = $wpdb->num_queries;

		// Prime the cache.
		$field_1 = bboss_xprofile_get_field( $f );
		$num_queries++;
		$this->assertSame( $num_queries, $wpdb->num_queries );

		// No more queries.
		$field_2 = bboss_xprofile_get_field( $f );
		$this->assertEquals( $field_1, $field_2 );
		$this->assertSame( $num_queries, $wpdb->num_queries );
	}

	/**
	 * @ticket BP5625
	 */
	public function test_bp_xprofie_is_richtext_enabled_for_field_should_default_to_true_for_textareas() {
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'textarea',
		) );

		$this->assertTrue( bboss_xprofile_is_richtext_enabled_for_field( $f ) );
	}

	/**
	 * @ticket BP5625
	 */
	public function test_bp_xprofie_is_richtext_enabled_for_field_should_default_to_false_for_non_textareas() {
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array(
			'field_group_id' => $g,
			'type' => 'radio',
		) );

		$this->assertFalse( bboss_xprofile_is_richtext_enabled_for_field( $f ) );
	}

	/**
	 * @group bp_get_field_css_class
	 */
	public function test_bp_get_field_css_class_empty_param() {
		// Fake the global
		global $bboss_profile_template;
		$reset_profile_template = $bboss_profile_template;

		$bboss_profile_template = new stdClass;
		// Avoid the 'alt' class being added
		$bboss_profile_template->current_field = 2;
		// bp_get_field_css_class() reads field_order off the looped field, so the stub must
		// carry it as a real BP_XProfile_Field would; without it the tag emits an undefined
		// property notice and the expected class list is incomplete.
		$bboss_profile_template->field = new stdClass;
		$bboss_profile_template->field->id = 145;
		$bboss_profile_template->field->name = 'Pie';
		$bboss_profile_template->field->type = 'textbox';
		$bboss_profile_template->field->field_order = 3;

		$expected_classes = array(
			'optional-field',
			'field_' . $bboss_profile_template->field->id,
			'field_' . sanitize_title( $bboss_profile_template->field->name ),
			'field_type_' . sanitize_title( $bboss_profile_template->field->type ),
			'field_order_' . $bboss_profile_template->field->field_order,
			'visibility-public'
			);

		$classes = bboss_get_field_css_class();
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $classes, $matches );
		$ret_classes = explode( ' ', $matches[1] );
		$this->assertEqualSets( $expected_classes, $ret_classes );

		// Clean up!
		$bboss_profile_template = $reset_profile_template;
	}

	/**
	 * @group bp_get_field_css_class
	 */
	public function test_bp_get_field_css_class_space_delimited_string() {
		// Fake the global
		global $bboss_profile_template;
		$reset_profile_template = $bboss_profile_template;

		$bboss_profile_template = new stdClass;
		// Avoid the 'alt' class being added
		$bboss_profile_template->current_field = 2;
		$bboss_profile_template->field = new stdClass;
		$bboss_profile_template->field->id = 145;
		$bboss_profile_template->field->name = 'Pie';
		$bboss_profile_template->field->type = 'textbox';
		$bboss_profile_template->field->field_order = 3;

		$expected_classes = array(
			'optional-field',
			'field_' . $bboss_profile_template->field->id,
			'field_' . sanitize_title( $bboss_profile_template->field->name ),
			'field_type_' . sanitize_title( $bboss_profile_template->field->type ),
			'field_order_' . $bboss_profile_template->field->field_order,
			'visibility-public',
			'rhubarb',
			'apple'
			);

		$classes = bboss_get_field_css_class( 'rhubarb apple' );
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $classes, $matches );
		$ret_classes = explode( ' ', $matches[1] );
		$this->assertEqualSets( $expected_classes, $ret_classes );

		// Clean up!
		$bboss_profile_template = $reset_profile_template;
	}

	/**
	 * @group bp_get_field_css_class
	 */
	public function test_bp_get_field_css_class_array() {
		// Fake the global
		global $bboss_profile_template;
		$reset_profile_template = $bboss_profile_template;

		$bboss_profile_template = new stdClass;
		// Avoid the 'alt' class being added
		$bboss_profile_template->current_field = 2;
		$bboss_profile_template->field = new stdClass;
		$bboss_profile_template->field->id = 145;
		$bboss_profile_template->field->name = 'Pie';
		$bboss_profile_template->field->type = 'textbox';
		$bboss_profile_template->field->field_order = 3;

		$expected_classes = array(
			'optional-field',
			'field_' . $bboss_profile_template->field->id,
			'field_' . sanitize_title( $bboss_profile_template->field->name ),
			'field_type_' . sanitize_title( $bboss_profile_template->field->type ),
			'field_order_' . $bboss_profile_template->field->field_order,
			'visibility-public',
			'blueberry',
			'gooseberry'
			);

		$classes = bboss_get_field_css_class( array( 'blueberry', 'gooseberry' ) );
		preg_match( '/class=["\']?([^"\']*)["\' ]/is', $classes, $matches );
		$ret_classes = explode( ' ', $matches[1] );
		$this->assertEqualSets( $expected_classes, $ret_classes );

		// Clean up!
		$bboss_profile_template = $reset_profile_template;
	}

	/**
	 * @group xprofile_filter_link_profile_data
	 * @version BuddyBoss 3.1.1 Autolink features is removed
	 */
	// public function test_field_comma_seperated_values_are_autolinked() {
	// 	$field_group_id = self::factory()->xprofile_group->create();
	// 	$field_id = self::factory()->xprofile_field->create( array( 'field_group_id' => $field_group_id ) );
	// 	$GLOBALS['field'] = new BP_XProfile_Field( $field_id );
	// 	$GLOBALS['field']->do_autolink = true;

	// 	$output = xprofile_filter_link_profile_data( 'Hello world this is a test; with, some, words', 'textbox' );
	// 	$regex = '#^Hello world this is a test; with, <a href="([^"]+)" rel="nofollow">some</a>, <a href="([^"]+)" rel="nofollow">words</a>$#i';

	// 	$this->assertRegExp( $regex, $output );
	// 	unset( $GLOBALS['field'] );
	// }

	/**
	 * @group xprofile_filter_link_profile_data
	 * @version BuddyBoss 3.1.1 Autolink features is removed
	 */
	// public function test_field_semicolon_seperated_values_are_autolinked() {
	// 	$field_group_id = self::factory()->xprofile_group->create();
	// 	$field_id = self::factory()->xprofile_field->create( array( 'field_group_id' => $field_group_id ) );
	// 	$GLOBALS['field'] = new BP_XProfile_Field( $field_id );
	// 	$GLOBALS['field']->do_autolink = true;

	// 	$output = xprofile_filter_link_profile_data( 'Hello world this is a test with; some; words', 'textbox' );
	// 	$regex = '#^Hello world this is a test with; <a href="([^"]+)" rel="nofollow">some</a>; <a href="([^"]+)" rel="nofollow">words</a>$#i';

	// 	$this->assertRegExp( $regex, $output );
	// 	unset( $GLOBALS['field'] );
	// }
	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_bb_xprofile_can_change_field_visibility_enforced_field() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'disabled', 'public' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$this->assertFalse( bboss_xprofile_can_change_field_visibility( $f ) );
	}

	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_bb_xprofile_can_change_field_visibility_allowed_field() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'allowed', 'public' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$this->assertTrue( bboss_xprofile_can_change_field_visibility( $f ) );
	}

	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_bb_xprofile_can_change_field_visibility_nickname_locked_by_display_name_format() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'allowed', 'public' );
		bboss_update_option( 'bp-xprofile-nickname-field-id', $f );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$this->assertFalse( bboss_xprofile_can_change_field_visibility( $f ) );

		bboss_delete_option( 'bp-xprofile-nickname-field-id' );
	}

	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_bb_xprofile_can_change_field_visibility_does_not_leak_globals() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'allowed', 'public' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;
		unset( $GLOBALS['bboss_profile_template'], $GLOBALS['bboss_field'] );

		bboss_xprofile_can_change_field_visibility( $f );

		$this->assertFalse( isset( $GLOBALS['bboss_profile_template'] ) );
		$this->assertFalse( isset( $GLOBALS['bboss_field'] ) );
	}

	/**
	 * The restore path must hand the caller back the exact globals it had, including a
	 * NULL-valued $GLOBALS['field'] — which is why the helper uses array_key_exists()
	 * rather than isset(). The sibling test covers the "globals were absent" branch.
	 *
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_bb_xprofile_can_change_field_visibility_restores_pre_existing_globals() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'allowed', 'public' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$template          = new stdClass();
		$template->sentinel = 'caller';
		$field             = new stdClass();
		$field->sentinel   = 'caller';

		$GLOBALS['bboss_profile_template'] = $template;
		$GLOBALS['bboss_field']            = $field;

		bboss_xprofile_can_change_field_visibility( $f );

		// Same object handles, not merely equal copies.
		$this->assertSame( $template, $GLOBALS['bboss_profile_template'] );
		$this->assertSame( $field, $GLOBALS['bboss_field'] );

		// A NULL-valued global is a set global, so it must come back as NULL rather than
		// being unset — the array_key_exists()/isset() distinction the helper relies on.
		$GLOBALS['bboss_field'] = null;

		bboss_xprofile_can_change_field_visibility( $f );

		$this->assertTrue( array_key_exists( 'bboss_field', $GLOBALS ) );
		$this->assertNull( $GLOBALS['bboss_field'] );

		unset( $GLOBALS['bboss_profile_template'], $GLOBALS['bboss_field'] );
	}

	/**
	 * bboss_xprofile_action_settings() skips locked fields entirely. Before the gate every
	 * posted field id fell through to the 'public' fallback, so a locked field's stored
	 * level was silently overwritten on any Profile Visibility save.
	 *
	 * @group bp_xprofile_action_settings
	 */
	public function test_bp_xprofile_action_settings_skips_locked_field_and_saves_the_rest() {
		$u      = self::factory()->user->create();
		$locked = $this->create_visibility_field( 'disabled', 'adminsonly' );
		$open   = $this->create_visibility_field( 'allowed', 'public' );

		$this->set_current_user( $u );

		$bp                     = bboss();
		$displayed_user_backup  = isset( $bp->displayed_user->id ) ? $bp->displayed_user->id : 0;
		$component_backup       = $bp->current_component;
		$action_backup          = $bp->current_action;
		$action_vars_backup     = $bp->action_variables;
		$request_method_backup  = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;

		$bp->displayed_user->id = $u;
		$bp->current_component  = 'settings';
		$bp->current_action     = 'profile';
		$bp->action_variables   = array();

		try {
			$_SERVER['REQUEST_METHOD']         = 'POST';
			$_POST['xprofile-settings-submit'] = '1';
			$_REQUEST['_wpnonce']              = wp_create_nonce( 'bp_xprofile_settings' );
			$_POST['field_ids']                = $locked . ',' . $open;
			// The locked field renders no control, so the browser posts no value for it -
			// exactly the case that used to fall through to the 'public' default.
			$_POST[ 'field_' . $open . '_visibility' ] = 'adminsonly';

			bboss_xprofile_action_settings();
		} finally {
			// Restore in a finally block: a failed nonce check raises WPDieException in the
			// test suite, and leaking $_SERVER/$_POST or the BP globals would corrupt every
			// test that runs after this one.
			unset(
				$_POST['xprofile-settings-submit'],
				$_POST['field_ids'],
				$_POST[ 'field_' . $open . '_visibility' ],
				$_REQUEST['_wpnonce']
			);
			if ( null === $request_method_backup ) {
				unset( $_SERVER['REQUEST_METHOD'] );
			} else {
				$_SERVER['REQUEST_METHOD'] = $request_method_backup;
			}
			$bp->displayed_user->id = $displayed_user_backup;
			$bp->current_component  = $component_backup;
			$bp->current_action     = $action_backup;
			$bp->action_variables   = $action_vars_backup;
		}

		// The locked field was skipped: nothing member-chosen reached storage.
		$levels = bboss_get_user_meta( $u, 'bp_xprofile_visibility_levels', true );
		$this->assertTrue( empty( $levels[ $locked ] ), 'A locked field must not be written by the settings screen.' );

		// Positive control: the unlocked field in the same POST still saved, proving the
		// `continue` skips only the locked field rather than aborting the loop.
		$this->assertSame( 'adminsonly', bboss_xprofile_get_field_visibility_level( $open, $u ) );
	}

	/**
	 * @group bb_xprofile_save_fields
	 */
	public function test_bb_xprofile_save_fields_skips_visibility_write_for_enforced_field() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'disabled', 'loggedin' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$_POST[ 'field_' . $f ]                 = 'hello';
		$_POST[ 'field_' . $f . '_visibility' ] = 'friends';
		bboss_xprofile_save_fields( array( $f ), array( $f => false ) );
		unset( $_POST[ 'field_' . $f ], $_POST[ 'field_' . $f . '_visibility' ] );

		$this->assertSame( 'hello', bboss_xprofile_get_field_data( $f, $u ) );
		$levels = bboss_get_user_meta( $u, 'bp_xprofile_visibility_levels', true );
		$this->assertTrue( empty( $levels[ $f ] ) );
	}

	/**
	 * @group bb_xprofile_save_fields
	 */
	public function test_bb_xprofile_save_fields_writes_visibility_for_allowed_field() {
		$u = self::factory()->user->create();
		$f = $this->create_visibility_field( 'allowed', 'public' );
		$this->set_current_user( $u );
		bboss()->displayed_user->id = $u;

		$_POST[ 'field_' . $f ]                 = 'hello';
		$_POST[ 'field_' . $f . '_visibility' ] = 'friends';
		bboss_xprofile_save_fields( array( $f ), array( $f => false ) );
		unset( $_POST[ 'field_' . $f ], $_POST[ 'field_' . $f . '_visibility' ] );

		$this->assertSame( 'friends', bboss_xprofile_get_field_visibility_level( $f, $u ) );
	}

	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_signup_activation_ignores_submitted_visibility_for_enforced_field() {
		$f = $this->create_visibility_field( 'disabled', 'adminsonly' );

		$signup_id = BBoss_Signup::add(
			array(
				'user_login'     => 'lockedsignupuser',
				'user_email'     => 'lockedsignup@example.test',
				'activation_key' => 'lockedsignupkey',
				'meta'           => array(
					'password'              => 'password',
					'profile_field_ids'     => (string) $f,
					"field_{$f}"            => 'Locked value',
					"field_{$f}_visibility" => 'public',
				),
			)
		);
		$this->assertNotEmpty( $signup_id );

		$user_id = bboss_core_activate_signup( 'lockedsignupkey' );
		$this->assertNotWPError( $user_id );

		// Assert the RAW stored meta, not the accessor: for enforced fields the
		// accessor always returns the admin default regardless of storage, so it
		// cannot distinguish a blocked write from a stored crafted level. The
		// guard stores the default, so the crafted 'public' must not be present.
		$levels = bboss_get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );
		$this->assertIsArray( $levels, 'Activation must store the visibility levels it resolved.' );
		$this->assertArrayHasKey( $f, $levels, 'Activation writes the resolved level for every field; a missing key would hide a skipped write.' );
		$this->assertSame( 'adminsonly', $levels[ $f ], 'Stored level must be the admin default, never the crafted value.' );
	}

	/**
	 * @group bb_xprofile_can_change_field_visibility
	 */
	public function test_signup_activation_honors_submitted_visibility_for_allowed_field() {
		$f = $this->create_visibility_field( 'allowed', 'adminsonly' );

		$signup_id = BBoss_Signup::add(
			array(
				'user_login'     => 'allowedsignupuser',
				'user_email'     => 'allowedsignup@example.test',
				'activation_key' => 'allowedsignupkey',
				'meta'           => array(
					'password'              => 'password',
					'profile_field_ids'     => (string) $f,
					"field_{$f}"            => 'Allowed value',
					"field_{$f}_visibility" => 'loggedin',
				),
			)
		);
		$this->assertNotEmpty( $signup_id );

		$user_id = bboss_core_activate_signup( 'allowedsignupkey' );
		$this->assertNotWPError( $user_id );

		// Control: activation still honors the submitted level for fields the
		// member may change — proves the path processes the signup meta at all.
		$this->assertSame( 'loggedin', bboss_xprofile_get_field_visibility_level( $f, $user_id ) );
	}

	/**
	 * Create an xprofile field with the given visibility settings.
	 *
	 * @param string $allow_custom_visibility 'allowed' or 'disabled'.
	 * @param string $default_visibility      Admin-set default visibility level.
	 *
	 * @return int Field ID.
	 */
	protected function create_visibility_field( $allow_custom_visibility, $default_visibility ) {
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create( array( 'field_group_id' => $g ) );

		bboss_xprofile_update_field_meta( $f, 'default_visibility', $default_visibility );
		bboss_xprofile_update_field_meta( $f, 'allow_custom_visibility', $allow_custom_visibility );

		return $f;
	}

	/**
	 * bboss()->displayed_user->fullname is seeded from the raw WP display_name; the
	 * xprofile override must always re-resolve it for the current viewer (not only when
	 * profile sync is disabled), otherwise a hidden last name leaks through every
	 * bboss_get_displayed_user_fullname() consumer — e.g. the member RSS <link> title.
	 *
	 * @group xprofile_override_user_fullnames
	 * @group bp_get_displayed_user_fullname
	 */
	public function test_xprofile_override_user_fullnames_respects_viewer_visibility_with_sync_enabled() {
		$bp                 = bboss();
		$displayed_backup   = $bp->displayed_user;
		$loggedin_backup    = $bp->loggedin_user;
		$format_backup      = bboss_get_option( 'bp-display-name-format' );
		$sync_backup        = bboss_get_option( 'bp-disable-profile-sync' );
		$xprofile_is_active = bboss_is_active( 'xprofile' );

		bboss()->active_components['xprofile'] = '1';
		bboss_update_option( 'bp-display-name-format', 'first_last_name' );

		// Profile sync on. Note this option is what an admin sets, but bp_disable_profile_sync()
		// does not read it (it only runs its filter), so asserting on that function here would
		// be a tautology - the point of this test is that the override no longer depends on it.
		bboss_update_option( 'bp-disable-profile-sync', 0 );

		$u      = self::factory()->user->create();
		$member = self::factory()->user->create();

		// `profile_update` syncs first/last name into the xprofile fields.
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		// Refresh the per-request name memo primed during user creation.
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		bboss_core_get_user_displayname( $u, $u );

		// Seed the globals exactly as BP_Members_Component::setup_globals() does (raw column).
		$bp->displayed_user           = new stdClass();
		$bp->displayed_user->id       = $u;
		$bp->displayed_user->userdata = bboss_core_get_core_userdata( $u );
		$bp->displayed_user->fullname = $bp->displayed_user->userdata->display_name;
		$bp->displayed_user->domain   = bboss_core_get_user_domain( $u );
		$this->assertSame( 'Alex Quillfeather', $bp->displayed_user->fullname );

		// try/finally so a failing assertion cannot leave the BP globals, the display-name
		// format or the xprofile activation flag mutated for every later test in this process.
		try {
			// Guest viewer.
			$this->set_current_user( 0 );
			bboss_xprofile_override_user_fullnames();
			$this->assertSame( 'Alex', bboss_get_displayed_user_fullname() );

			if ( bboss_is_active( 'activity' ) ) {
				ob_start();
				bboss_members_activity_feed();
				$rss_link = ob_get_clean();
				$this->assertStringContainsString( 'rel="alternate"', $rss_link );
				$this->assertStringNotContainsString( 'Quillfeather', $rss_link );
				$this->assertStringContainsString( '| Alex |', $rss_link );
			}

			// Logged-in member viewer gets the full name.
			$bp->displayed_user->fullname = $bp->displayed_user->userdata->display_name;
			$this->set_current_user( $member );
			bboss_xprofile_override_user_fullnames();
			$this->assertSame( 'Alex Quillfeather', bboss_get_displayed_user_fullname() );
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			$bp->displayed_user = $displayed_backup;
			$bp->loggedin_user  = $loggedin_backup;
			bboss_update_option( 'bp-display-name-format', $format_backup );
			bboss_update_option( 'bp-disable-profile-sync', $sync_backup );
			if ( ! $xprofile_is_active ) {
				unset( bboss()->active_components['xprofile'] );
			}
		}
	}

	/**
	 * The same redaction must hold with profile sync DISABLED.
	 *
	 * bboss_xprofile_override_user_fullnames() used to begin with
	 * `if ( ! bboss_disable_profile_sync() ) { return; }`, so with sync off it never ran and
	 * $bp->displayed_user->fullname kept the raw wp_users.display_name - which is where the
	 * drifted full name lives. The RSS <link rel="alternate"> title on a member page is built
	 * from that global, which is how the surname reached page source. The early
	 * return is gone, so the option must now make no difference at all; the sibling test above
	 * pins the sync-enabled half.
	 *
	 * @group bb_name_privacy
	 */
	public function test_xprofile_override_user_fullnames_respects_viewer_visibility_with_sync_disabled() {
		$bp                 = bboss();
		$displayed_backup   = $bp->displayed_user;
		$loggedin_backup    = $bp->loggedin_user;
		$format_backup      = bboss_get_option( 'bp-display-name-format' );
		$sync_backup        = bboss_get_option( 'bp-disable-profile-sync' );
		$xprofile_is_active = bboss_is_active( 'xprofile' );

		bboss()->active_components['xprofile'] = '1';
		bboss_update_option( 'bp-display-name-format', 'first_last_name' );

		// The only difference from the sibling test: profile sync is off.
		bboss_update_option( 'bp-disable-profile-sync', 1 );

		$u      = self::factory()->user->create();
		$member = self::factory()->user->create();

		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);
		// With sync off, `profile_update` may not populate the xprofile fields - write them
		// directly so the redaction has the field values it reads, which is exactly the state a
		// sync-disabled site is in once a member has filled in their profile.
		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Alex' );
		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Quillfeather' );
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		bboss_core_get_user_displayname( $u, $u );

		$bp->displayed_user           = new stdClass();
		$bp->displayed_user->id       = $u;
		$bp->displayed_user->userdata = bboss_core_get_core_userdata( $u );
		$bp->displayed_user->fullname = $bp->displayed_user->userdata->display_name;
		$bp->displayed_user->domain   = bboss_core_get_user_domain( $u );
		$this->assertSame( 'Alex Quillfeather', $bp->displayed_user->fullname );

		try {
			// Guest viewer - the surname must not survive, sync off or not.
			$this->set_current_user( 0 );
			bboss_xprofile_override_user_fullnames();
			$this->assertSame( 'Alex', bboss_get_displayed_user_fullname() );

			if ( bboss_is_active( 'activity' ) ) {
				ob_start();
				bboss_members_activity_feed();
				$rss_link = ob_get_clean();
				$this->assertStringContainsString( 'rel="alternate"', $rss_link );
				$this->assertStringNotContainsString( 'Quillfeather', $rss_link );
				$this->assertStringContainsString( '| Alex |', $rss_link );
			}

			// A logged-in member is still allowed the full name.
			$bp->displayed_user->fullname = $bp->displayed_user->userdata->display_name;
			$this->set_current_user( $member );
			bboss_xprofile_override_user_fullnames();
			$this->assertSame( 'Alex Quillfeather', bboss_get_displayed_user_fullname() );
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			$bp->displayed_user = $displayed_backup;
			$bp->loggedin_user  = $loggedin_backup;
			bboss_update_option( 'bp-display-name-format', $format_backup );
			bboss_update_option( 'bp-disable-profile-sync', $sync_backup );
			if ( ! $xprofile_is_active ) {
				unset( bboss()->active_components['xprofile'] );
			}
		}
	}

	/**
	 * A failed visibility query must report "could not resolve", never "nobody restricted anything".
	 *
	 * bboss_xprofile_filter_possible_hidden_users() narrows the set of members whose search match has
	 * to be re-tested against their viewer-visible name. Its callers treat an array as an
	 * authoritative narrowing - bboss_xprofile_filter_field_search_matches() returns the whole matched
	 * set unfiltered when that narrowing comes back empty - so a query error resolving to array()
	 * publishes exactly the names the filter exists to withhold.
	 *
	 * It cannot be detected from the return value of the query: wpdb::get_col() initialises its
	 * return to array() and never hands back null, so an error and an empty result set are the same
	 * value. This pins the $wpdb->last_error check that replaced that dead comparison.
	 *
	 * The sentinel is three-valued and the two non-array answers mean opposite things, so they are
	 * pinned separately: `false` here, "the narrowing could not be RESOLVED", on which the callers
	 * withhold their leg; `null` in the companion below, "the narrowing does not APPLY", on which
	 * the callers keep their whole set. Collapsing the two is what turned one transient read
	 * failure into a 90% result cull.
	 *
	 * @group xprofile
	 * @group bb_xprofile_filter_possible_hidden_users
	 */
	public function test_filter_possible_hidden_users_fails_closed_on_query_error() {
		global $wpdb;

		$user_ids = array( $this->factory->user->create(), $this->factory->user->create() );
		$levels   = array( 'friends', 'loggedin', 'adminsonly' );

		// Healthy control: the narrowing applies and returns an array.
		$this->assertIsArray(
			bboss_xprofile_filter_possible_hidden_users( $user_ids, $levels ),
			'A healthy query should return the narrowed candidate array.'
		);

		// Matched on the table being READ, not on a particular SELECT list. Keyed to the SQL text
		// ('DISTINCT user_id') this silently stopped breaking any read whose SELECT list was
		// reworded - the query still read the same table, the fixture just no longer recognised it,
		// and the test went green against a leg that was never broken. `FROM` keeps
		// BB_XProfile_Visibility::visibility_table_exists() out of scope: it probes with
		// `SHOW TABLES LIKE`, and breaking that is the missing-table path, not the failed-read path.
		$visibility_table = BBoss_XProfile_Visibility::get_visibility_table_name();

		$break_query = function ( $query ) use ( $visibility_table ) {
			if ( false !== strpos( $query, 'FROM ' . $visibility_table ) ) {
				return 'SELECT user_id FROM __bb_no_such_table__ WHERE 1=1';
			}

			return $query;
		};

		$suppress = $wpdb->suppress_errors( true );
		add_filter( 'query', $break_query );

		try {
			$result = bboss_xprofile_filter_possible_hidden_users( $user_ids, $levels );
		} finally {
			remove_filter( 'query', $break_query );
			$wpdb->suppress_errors( $suppress );
		}

		$this->assertFalse(
			$result,
			'A failed visibility query must return false so the caller withholds its leg, rather than an empty array it would treat as an authoritative narrowing.'
		);
	}

	/**
	 * A community-wide forced default means the narrowing does not APPLY, which is not a failure.
	 *
	 * `allow_custom_visibility = 'disabled'` makes the admin default replace every member's own
	 * setting on both branches of bboss_xprofile_get_fields_by_visibility_levels(), so the field is
	 * restricted for the whole community and no candidate set is smaller than the set handed in.
	 * The answer is null, and the callers keep everything they were given and let their own budget
	 * decide - reading it as `false` would withhold the leg on an ordinary configuration, and
	 * reading it as an empty array would publish the names.
	 *
	 * The companion to the query-error test above: the two answers are one character apart in the
	 * callers and mean opposite things, so both directions are pinned.
	 *
	 * @group xprofile
	 * @group bb_xprofile_filter_possible_hidden_users
	 */
	public function test_filter_possible_hidden_users_returns_null_when_a_forced_default_disables_narrowing() {
		$field_id = bboss_xprofile_lastname_field_id();
		$user_ids = array( $this->factory->user->create(), $this->factory->user->create() );

		$default_backup = bboss_xprofile_get_meta( $field_id, 'field', 'default_visibility' );
		$allow_backup   = bboss_xprofile_get_meta( $field_id, 'field', 'allow_custom_visibility' );

		// Both members hold their own, entirely public, row - so the only thing that can make them
		// candidates is the forced default.
		foreach ( $user_ids as $user_id ) {
			bboss_xprofile_set_field_visibility_level( $field_id, $user_id, 'public' );
		}

		bboss_xprofile_update_meta( $field_id, 'field', 'default_visibility', 'loggedin' );
		bboss_xprofile_update_meta( $field_id, 'field', 'allow_custom_visibility', 'allowed' );
		wp_cache_delete( 'default_visibility_levels', 'bp_xprofile' );

		try {
			// Control: with custom visibility allowed the default does not reach a member who has
			// their own row, so the narrowing still applies and returns an array.
			$this->assertIsArray(
				bboss_xprofile_filter_possible_hidden_users( $user_ids, array( 'friends', 'loggedin', 'adminsonly' ) ),
				'With custom visibility allowed the narrowing must still apply.'
			);

			bboss_xprofile_update_meta( $field_id, 'field', 'allow_custom_visibility', 'disabled' );
			wp_cache_delete( 'default_visibility_levels', 'bp_xprofile' );

			$this->assertNull(
				bboss_xprofile_filter_possible_hidden_users( $user_ids, array( 'friends', 'loggedin', 'adminsonly' ) ),
				'A forced community-wide default must stand the narrowing down with null, not report a read failure or an authoritative empty set.'
			);
		} finally {
			bboss_xprofile_update_meta( $field_id, 'field', 'default_visibility', $default_backup );
			bboss_xprofile_update_meta( $field_id, 'field', 'allow_custom_visibility', $allow_backup );
			wp_cache_delete( 'default_visibility_levels', 'bp_xprofile' );
		}
	}

	/**
	 * The user_data_exists() memo must not be filled from a read that failed.
	 *
	 * BBoss_XProfile_Visibility::prime_user_data_exists_cache() fills, for a whole batch, the probe
	 * that decides which branch bboss_xprofile_get_fields_by_visibility_levels() takes per member. A
	 * failed query returns the same empty result as "nobody has a row" - wpdb::get_col() never
	 * hands back null - so memoising it would tell every later caller in the request that a member
	 * resolves from user meta when they may in fact hold a restricting row, and a member whose name
	 * field is hidden would be judged on meta they never wrote and served.
	 *
	 * Leaving the memo unfilled costs an uncached read per member and is the fail-closed direction.
	 *
	 * @group xprofile
	 * @group bb_xprofile_filter_possible_hidden_users
	 */
	public function test_prime_user_data_exists_cache_does_not_memoise_a_failed_read() {
		global $wpdb;

		if ( ! class_exists( 'BBoss_XProfile_Visibility' ) ) {
			$this->markTestSkipped( 'The visibility class is not available in this configuration.' );
		}

		$user_ids = array( $this->factory->user->create(), $this->factory->user->create() );

		$memo = new ReflectionProperty( 'BBoss_XProfile_Visibility', 'user_data_exists_cache' );
		$memo->setAccessible( true );

		// Matched on the table being READ, not on a particular SELECT list. Keyed to the SQL text
		// ('DISTINCT user_id') this silently stopped breaking any read whose SELECT list was
		// reworded - the query still read the same table, the fixture just no longer recognised it,
		// and the test went green against a leg that was never broken. `FROM` keeps
		// BB_XProfile_Visibility::visibility_table_exists() out of scope: it probes with
		// `SHOW TABLES LIKE`, and breaking that is the missing-table path, not the failed-read path.
		$visibility_table = BBoss_XProfile_Visibility::get_visibility_table_name();

		$break_query = function ( $query ) use ( $visibility_table ) {
			if ( false !== strpos( $query, 'FROM ' . $visibility_table ) ) {
				return 'SELECT user_id FROM __bb_no_such_table__ WHERE 1=1';
			}

			return $query;
		};

		BBoss_XProfile_Visibility::flush_field_ids_cache();

		$suppress = $wpdb->suppress_errors( true );
		add_filter( 'query', $break_query );

		try {
			BBoss_XProfile_Visibility::prime_user_data_exists_cache( $user_ids );
		} finally {
			remove_filter( 'query', $break_query );
			$wpdb->suppress_errors( $suppress );
		}

		$after_failure = $memo->getValue();

		foreach ( $user_ids as $user_id ) {
			$this->assertArrayNotHasKey(
				$user_id,
				$after_failure,
				'A failed batch read was memoised, so every later caller in this request reads "no visibility row" for a member who may hold one.'
			);
		}

		// Control: the healthy read does fill the memo, so the assertion above is about the error
		// handling rather than about the priming never working.
		BBoss_XProfile_Visibility::flush_field_ids_cache();
		BBoss_XProfile_Visibility::prime_user_data_exists_cache( $user_ids );

		$after_success = $memo->getValue();

		foreach ( $user_ids as $user_id ) {
			$this->assertArrayHasKey(
				$user_id,
				$after_success,
				'A healthy batch read did not fill the memo it exists to fill.'
			);
		}

		BBoss_XProfile_Visibility::flush_field_ids_cache();
	}

}
