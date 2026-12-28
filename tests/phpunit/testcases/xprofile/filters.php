<?php

/**
 * @group xprofile
 */
class BP_Tests_XProfile_Filters extends BP_UnitTestCase {
	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_filter_meta_query
	 */
	public function test_bp_xprofile_filter_meta_query_select() {
		global $wpdb;

		// update_meta_cache
		$q = "SELECT xprofile_group_id, meta_key, meta_value FROM {$wpdb->xprofile_groupmeta} WHERE xprofile_group_id IN (1,2,3) ORDER BY xprofile_group_id ASC";
		$this->assertSame( "SELECT object_id AS xprofile_group_id, meta_key, meta_value FROM {$wpdb->xprofile_groupmeta} WHERE object_type = 'group' AND object_id IN (1,2,3) ORDER BY object_id ASC", bp_xprofile_filter_meta_query( $q ) );

		// add_metadata
		$q = "SELECT COUNT(*) FROM {$wpdb->xprofile_groupmeta} WHERE meta_key = 'foo' AND xprofile_group_id = 5";
		$this->assertSame( "SELECT COUNT(*) FROM {$wpdb->xprofile_groupmeta} WHERE object_type = 'group' AND meta_key = 'foo' AND object_id = 5", bp_xprofile_filter_meta_query( $q ) );

		// delete_metadata
		$q = "SELECT meta_id FROM {$wpdb->xprofile_groupmeta} WHERE meta_key = 'foo' AND xprofile_group_id = 5 AND meta_value = 'bar'";
		$this->assertSame( "SELECT meta_id FROM {$wpdb->xprofile_groupmeta} WHERE object_type = 'group' AND meta_key = 'foo' AND object_id = 5 AND meta_value = 'bar'", bp_xprofile_filter_meta_query( $q ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_filter_meta_query
	 */
	public function test_bp_xprofile_filter_meta_query_insert() {
		global $wpdb;
		$q = "INSERT INTO `{$wpdb->xprofile_groupmeta}` (`xprofile_group_id`,`meta_key`,`meta_value`) VALUES (3,'foo','bar')";
		$this->assertSame( "INSERT INTO `{$wpdb->xprofile_groupmeta}` (`object_type`,`object_id`,`meta_key`,`meta_value`) VALUES ('group',3,'foo','bar')", bp_xprofile_filter_meta_query( $q ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_filter_meta_query
	 */
	public function test_bp_xprofile_filter_meta_query_update() {
		global $wpdb;

		$q = "UPDATE `{$wpdb->xprofile_groupmeta}` SET meta_value = 'bar' WHERE xprofile_group_id = 3 AND meta_key = 'foo'";
		$this->assertSame( "UPDATE `{$wpdb->xprofile_groupmeta}` SET meta_value = 'bar' WHERE object_type = 'group' AND object_id = 3 AND meta_key = 'foo'", bp_xprofile_filter_meta_query( $q ) );
	}

	/**
	 * @group xprofilemeta
	 * @group bp_xprofile_filter_meta_query
	 */
	public function test_bp_xprofile_filter_meta_query_delete() {
		global $wpdb;
		$q = "DELETE FROM {$wpdb->xprofile_groupmeta} WHERE xprofile_group_id IN(1,2,3)";
		$this->assertSame( "DELETE FROM {$wpdb->xprofile_groupmeta} WHERE object_type = 'group' AND object_id IN(1,2,3)", bp_xprofile_filter_meta_query( $q ) );
	}

	/**
	 * A link in a rich text field must stay the same however often the profile is saved,
	 * with the legacy wp_kses() parser and with the HTML API parser (WordPress 7.2+).
	 * With the HTML API parser the stored value must also equal the one the legacy parser stores.
	 *
	 * @group bb_kses_unslash_tag_quotes
	 * @group xprofile_filter_kses
	 *
	 * @dataProvider data_field_sets
	 */
	public function test_richtext_link_survives_repeated_slashed_saves( $repeater, $legacy ) {
		if ( ! $legacy && version_compare( get_bloginfo( 'version' ), '7.2-alpha', '<' ) ) {
			$this->markTestSkipped( 'The HTML API parser needs WordPress 7.2.' );
		}

		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create();
		$f = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $g,
				'type'           => 'textarea',
			)
		);

		if ( $repeater ) {
			bp_xprofile_update_meta( $g, 'group', 'is_repeater_enabled', 'on' );
			wp_cache_delete( 'all', 'bp_xprofile_groups' );
			wp_cache_delete( $g, 'bp_xprofile_groups' );

			// Members fill in a clone of the field, made when an admin saves the field set.
			self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
			$f = (int) current( bp_get_repeater_clone_field_ids_subset( $g, 1 ) );
			$this->assertNotEmpty( $f );
			self::set_current_user( $u );
		}

		$this->assertTrue( bp_xprofile_is_richtext_enabled_for_field( $f ) );

		$typed  = '<p>It\'s <a href="https://www.example.nl/a?b=1&amp;c=2" target="_blank">my "site"</a> C:\\dir</p>';
		$stored = array();

		// The legacy round always runs, so the HTML API round has a stored value to compare with.
		$parsers = $legacy ? array( '__return_true' ) : array( '__return_true', '__return_false' );

		foreach ( $parsers as $force_legacy_parser ) {
			add_filter( 'wp_kses_force_legacy_parser', $force_legacy_parser, 999 );

			$editor = $typed;
			for ( $save = 1; $save <= 3; $save++ ) {
				// The value arrives slashed, as it does in $_POST.
				$this->assertTrue( xprofile_set_field_data( $f, $u, wp_slash( $editor ) ) );

				// What the edit form hands back to the editor for the next save.
				$editor = apply_filters( 'bp_get_the_profile_field_edit_value', BP_XProfile_ProfileData::get_value_byid( $f, $u ), 'textarea', $f );
			}

			$raw   = BP_XProfile_ProfileData::get_value_byid( $f, $u );
			$shown = xprofile_get_field_data( $f, $u );

			remove_filter( 'wp_kses_force_legacy_parser', $force_legacy_parser, 999 );

			foreach ( array( $editor, stripslashes( $raw ), $shown ) as $value ) {
				$this->assertStringContainsString( 'href="https://www.example.nl/a?b=1&amp;c=2"', $value );
				$this->assertStringContainsString( 'target="_blank"', $value );
				$this->assertStringContainsString( 'It\'s', $value );
				$this->assertStringContainsString( 'my "site"', $value );
				$this->assertStringContainsString( 'C:\\dir', $value );
				$this->assertStringNotContainsString( '&quot;', $value );
			}

			$stored[] = $raw;
		}

		if ( ! $legacy ) {
			// The stored value does not depend on the parser.
			$this->assertSame( $stored[0], $stored[1] );
		}
	}

	/**
	 * A plain field set, and one that repeats its fields, with each wp_kses() parser.
	 */
	public function data_field_sets() {
		return array(
			'plain field set, legacy parser'       => array( false, true ),
			'plain field set, HTML API parser'     => array( false, false ),
			'repeating field set, legacy parser'   => array( true, true ),
			'repeating field set, HTML API parser' => array( true, false ),
		);
	}
}
