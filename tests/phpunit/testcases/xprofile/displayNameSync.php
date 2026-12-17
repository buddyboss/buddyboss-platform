<?php

/**
 * A member who renames themself must stop matching their old name, on every path and format.
 *
 * Every request resolves the logged-in member's name at `bp_setup_globals`
 * (bboss_xprofile_override_user_fullnames()) before the profile form is processed, and the two name
 * resolvers keep that answer in per-request static caches. The save's display_name sync used to
 * read those caches and write the PREVIOUS name back, so @mention search - which matches
 * `wp_users.display_name` - kept suggesting the member for the name they had given up.
 *
 * @group xprofile
 * @group bb_xprofile_member_display_name_cache
 * @ticket PROD-10542
 */
class BP_Tests_XProfile_DisplayNameSync extends BP_UnitTestCase {

	/**
	 * Display Name Format in effect before the test.
	 *
	 * @var string
	 */
	private $format_backup;

	public function setUp(): void {
		parent::setUp();

		$this->format_backup = bboss_get_option( 'bp-display-name-format' );
		bboss_update_option( 'bp-display-name-format', 'first_last_name' );
		$GLOBALS['bboss_bb_default_display_avatar'] = false;
	}

	public function tearDown(): void {
		bboss_update_option( 'bp-display-name-format', $this->format_backup );
		$GLOBALS['bboss_bb_default_display_avatar'] = false;

		parent::tearDown();
	}

	/**
	 * Create a member named Harry Lime (nickname harrylime) whose WordPress and xprofile names agree.
	 *
	 * @return int User ID.
	 */
	private function create_harry() {
		$u = self::factory()->user->create();

		// `profile_update` copies the WordPress names into the xprofile name fields.
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Harry',
				'last_name'    => 'Lime',
				'nickname'     => 'harrylime',
				'display_name' => 'Harry Lime',
			)
		);

		return $u;
	}

	/**
	 * Resolve the member's name the way the start of every request does (bp_setup_globals).
	 *
	 * @param int $user_id Member logged in for this request.
	 *
	 * @return string The resolved name.
	 */
	private function start_request_as( $user_id ) {
		$this->set_current_user( $user_id );
		$GLOBALS['bboss_bb_default_display_avatar'] = false;

		return bboss_core_get_user_displayname( $user_id );
	}

	/**
	 * Save name fields as the profile form does: every field is written, then
	 * `xprofile_updated_profile` runs the WordPress sync.
	 *
	 * @param int   $user_id Member.
	 * @param array $values  Field ID => value.
	 */
	private function save_profile_form( $user_id, $values ) {
		$new_values = array();

		foreach ( $values as $field_id => $value ) {
			bboss_xprofile_set_field_data( $field_id, $user_id, $value );
			$new_values[ $field_id ] = array( 'value' => $value );
		}

		// An unchanged name field saved last leaves the default-avatar flag - an incidental cache
		// bypass - off, exactly as the real form does; assert it so the test cannot pass by accident.
		$this->assertFalse( $GLOBALS['bboss_bb_default_display_avatar'], 'Fixture must not bypass the name cache through the avatar flag.' );

		do_action( 'xprofile_updated_profile', $user_id, array_keys( $values ), false, array(), $new_values );
		clean_user_cache( $user_id );
	}

	/**
	 * User IDs suggested for an @mention term, as seen by the given member.
	 *
	 * @param string $term      Text typed after "@".
	 * @param int    $viewer_id Member who is typing.
	 *
	 * @return int[]
	 */
	private function mention_suggestion_ids( $term, $viewer_id ) {
		$this->set_current_user( $viewer_id );

		$results = bboss_core_get_suggestions(
			array(
				'term' => $term,
				'type' => 'members',
			)
		);

		$this->assertIsArray( $results, 'bp_core_get_suggestions() returned an error.' );

		return array_map( 'intval', wp_list_pluck( $results, 'user_id' ) );
	}

	/**
	 * The ticket's steps: First Name Harry -> Donald and Nickname harrylime -> donaldlime.
	 */
	public function test_rename_from_ticket_writes_new_display_name_and_old_name_stops_matching() {
		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();

		$this->assertContains( $u, $this->mention_suggestion_ids( 'Harry', $viewer ), 'Baseline: the old name matches before the rename.' );

		$this->assertSame( 'Harry Lime', $this->start_request_as( $u ) );
		$this->save_profile_form(
			$u,
			array(
				bboss_xprofile_firstname_field_id() => 'Donald',
				bboss_xprofile_lastname_field_id()  => 'Lime',
				bboss_xprofile_nickname_field_id()  => 'donaldlime',
			)
		);

		$this->assertSame( 'Donald Lime', get_userdata( $u )->display_name );
		$this->assertSame( 'Donald', get_user_meta( $u, 'first_name', true ) );
		$this->assertSame( 'donaldlime', get_user_meta( $u, 'nickname', true ) );

		// Expected behaviour 1: "@Harry" no longer suggests the member.
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'Harry', $viewer ) );

		// Expected behaviour 2: the current name parts still match.
		$this->assertContains( $u, $this->mention_suggestion_ids( 'Donald', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'Lime', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'donaldlime', $viewer ) );
	}

	/**
	 * Changing only the last name, keeping its first letter, never touched the avatar-flag bypass.
	 */
	public function test_last_name_only_change_with_same_initial_is_written() {
		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();

		$this->start_request_as( $u );
		$this->save_profile_form(
			$u,
			array(
				bboss_xprofile_firstname_field_id() => 'Harry',
				bboss_xprofile_lastname_field_id()  => 'Lyme',
			)
		);

		$this->assertSame( 'Harry Lyme', get_userdata( $u )->display_name );
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'Lime', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'Lyme', $viewer ) );
	}

	/**
	 * Release wrote the previous name, so the stored name was always one save behind.
	 */
	public function test_consecutive_renames_in_one_request_store_the_current_name() {
		$u = $this->create_harry();

		$this->start_request_as( $u );
		$this->save_profile_form( $u, array( bboss_xprofile_firstname_field_id() => 'Donald', bboss_xprofile_lastname_field_id() => 'Lime' ) );
		$this->assertSame( 'Donald Lime', get_userdata( $u )->display_name );

		$this->save_profile_form( $u, array( bboss_xprofile_firstname_field_id() => 'Daniel', bboss_xprofile_lastname_field_id() => 'Lime' ) );
		$this->assertSame( 'Daniel Lime', get_userdata( $u )->display_name );
	}

	/**
	 * Display Name Format "First Name".
	 *
	 * The new name keeps the old initial: under this format the default-avatar flag watches only the
	 * First Name, so a new initial would switch the incidental cache bypass on and hide the bug.
	 */
	public function test_first_name_format_writes_new_first_name() {
		bboss_update_option( 'bp-display-name-format', 'first_name' );
		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();

		$this->assertSame( 'Harry', $this->start_request_as( $u ) );
		// The nickname changes too, as in the ticket: a nickname still starting with "harry" would
		// legitimately keep matching "@Harry" because it is part of the member's current name.
		$this->save_profile_form(
			$u,
			array(
				bboss_xprofile_firstname_field_id() => 'Henry',
				bboss_xprofile_nickname_field_id()  => 'henrylime',
			)
		);

		$this->assertSame( 'Henry', get_userdata( $u )->display_name );
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'Harry', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'Henry', $viewer ) );
	}

	/**
	 * Display Name Format "Nickname" (same initial for the same reason as the First Name format).
	 */
	public function test_nickname_format_writes_new_nickname() {
		bboss_update_option( 'bp-display-name-format', 'nickname' );
		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();

		$this->assertSame( 'harrylime', $this->start_request_as( $u ) );
		$this->save_profile_form( $u, array( bboss_xprofile_nickname_field_id() => 'hlime' ) );

		$this->assertSame( 'hlime', get_userdata( $u )->display_name );
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'harrylime', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'hlime', $viewer ) );
	}

	/**
	 * A last name hidden from logged-out visitors stays hidden after a rename in the same request
	 * (PROD-9896 behaviour), while the member's own view and the stored name are the full new name.
	 */
	public function test_hidden_last_name_stays_hidden_for_guests_after_rename() {
		$u = $this->create_harry();
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		$this->start_request_as( $u );
		$this->assertSame( 'Harry', bboss_core_get_user_displayname( $u, bboss_core_guest_viewer_id() ), 'Baseline: guests do not see the last name.' );

		$this->save_profile_form( $u, array( bboss_xprofile_firstname_field_id() => 'Donald', bboss_xprofile_lastname_field_id() => 'Lime' ) );

		$this->assertSame( 'Donald Lime', get_userdata( $u )->display_name );
		$this->assertSame( 'Donald Lime', bboss_core_get_user_displayname( $u, $u ) );
		$this->assertSame( 'Donald', bboss_core_get_user_displayname( $u, bboss_core_guest_viewer_id() ) );
	}

	/**
	 * Saving one member's profile must not disturb another member's cached name.
	 */
	public function test_version_advances_only_for_the_member_whose_data_changed() {
		$u     = $this->create_harry();
		$other = self::factory()->user->create();

		$u_before     = bboss_xprofile_member_display_name_cache_version( $u );
		$other_before = bboss_xprofile_member_display_name_cache_version( $other );

		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Donald' );

		$this->assertGreaterThan( $u_before, bboss_xprofile_member_display_name_cache_version( $u ) );
		$this->assertSame( $other_before, bboss_xprofile_member_display_name_cache_version( $other ) );
	}

	/**
	 * A self-heal that cannot stick must not repeat on every lookup.
	 *
	 * The resolver copies an empty xprofile name part from the WordPress copy. When that copy
	 * sanitizes to empty (markup or whitespace written straight to usermeta by an importer or SSO
	 * plugin) the copy saves or deletes an empty row, which advances the member's cache version. The
	 * resolved name must still be cached under the current version, so the heal runs once and later
	 * lookups are served from the cache.
	 */
	public function test_self_heal_that_cannot_stick_writes_once_not_on_every_lookup() {
		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();

		bboss_xprofile_delete_field_data( bboss_xprofile_lastname_field_id(), $u );
		update_user_meta( $u, 'last_name', '<div></div>' );

		$writes  = 0;
		$counter = function ( $data_obj ) use ( $u, &$writes ) {
			if ( (int) $data_obj->user_id === $u ) {
				++$writes;
			}
		};
		add_action( 'xprofile_data_after_save', $counter );
		add_action( 'xprofile_data_after_delete', $counter );

		$this->set_current_user( $viewer );
		$names = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$names[] = bboss_core_get_user_displayname( $u );
		}

		remove_action( 'xprofile_data_after_save', $counter );
		remove_action( 'xprofile_data_after_delete', $counter );

		$this->assertLessThanOrEqual( 1, $writes, 'The self-heal must not write on every name lookup.' );
		$this->assertCount( 1, array_unique( $names ), 'Every lookup resolves the same name.' );
	}

	/**
	 * A save in which another field fails still writes the renamed member's WordPress names.
	 *
	 * The multi-field REST endpoint (the App) and the profile forms fire `xprofile_updated_profile`
	 * with `$errors` set when any posted field is refused, after the valid fields were already
	 * saved. Skipping the sync then left `last_name` meta and `display_name` on the old name.
	 */
	public function test_save_with_a_failed_field_still_writes_the_saved_name() {
		// Profile completion raises an unrelated wp_list_pluck() notice in the test install.
		remove_action( 'xprofile_updated_profile', 'bboss_core_xprofile_update_profile_completion_user_progress', 20 );

		$u      = $this->create_harry();
		$viewer = self::factory()->user->create();
		$other  = self::factory()->xprofile_field->create(
			array(
				'field_group_id' => self::factory()->xprofile_group->create(),
				'type'           => 'textbox',
			)
		);

		$this->start_request_as( $u );
		$old_values = array(
			bboss_xprofile_lastname_field_id() => array( 'value' => 'Lime' ),
			$other                          => array( 'value' => '' ),
		);

		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Lyme' );

		// The other field was refused, so its posted value never reached the database.
		$new_values = array(
			bboss_xprofile_lastname_field_id() => array( 'value' => 'Lyme' ),
			$other                          => array( 'value' => 'refused' ),
		);

		do_action( 'xprofile_updated_profile', $u, array_keys( $new_values ), true, $old_values, $new_values );
		clean_user_cache( $u );

		$this->assertSame( 'Lyme', get_user_meta( $u, 'last_name', true ) );
		$this->assertSame( 'Harry Lyme', get_userdata( $u )->display_name );
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'Lime', $viewer ) );
		$this->assertContains( $u, $this->mention_suggestion_ids( 'Lyme', $viewer ) );
	}

	/**
	 * With errors, only stored values are synced: a posted name the save refused is never copied
	 * into the WordPress names, and an unchanged save does not rewrite the display name.
	 */
	public function test_save_with_errors_does_not_copy_a_refused_name() {
		// Profile completion raises an unrelated wp_list_pluck() notice in the test install.
		remove_action( 'xprofile_updated_profile', 'bboss_core_xprofile_update_profile_completion_user_progress', 20 );

		$u = $this->create_harry();

		global $wpdb;
		$wpdb->update( $wpdb->users, array( 'display_name' => 'Custom Name' ), array( 'ID' => $u ) );
		clean_user_cache( $u );

		$this->start_request_as( $u );

		// The posted First Name was refused: the database still holds "Harry".
		do_action(
			'xprofile_updated_profile',
			$u,
			array( bboss_xprofile_firstname_field_id() ),
			true,
			array( bboss_xprofile_firstname_field_id() => array( 'value' => 'Harry' ) ),
			array( bboss_xprofile_firstname_field_id() => array( 'value' => 'Refused' ) )
		);
		clean_user_cache( $u );

		$this->assertSame( 'Harry', get_user_meta( $u, 'first_name', true ) );
		$this->assertSame( 'Harry', bboss_xprofile_get_field_data( bboss_xprofile_firstname_field_id(), $u ) );
		$this->assertSame( 'Custom Name', get_userdata( $u )->display_name );
	}

	/**
	 * With errors, renaming one name field keeps the other name fields when their WordPress copy
	 * has drifted (here an empty `first_name` meta).
	 *
	 * Refreshing `display_name` runs wp_update_user(), whose `profile_update` hook copies the
	 * WordPress names back into the profile; an empty `first_name` meta would delete First Name.
	 */
	public function test_save_with_errors_keeps_a_name_whose_wp_copy_drifted() {
		// Profile completion raises an unrelated wp_list_pluck() notice in the test install.
		remove_action( 'xprofile_updated_profile', 'bboss_core_xprofile_update_profile_completion_user_progress', 20 );

		$u = $this->create_harry();
		update_user_meta( $u, 'first_name', '' );

		$this->start_request_as( $u );

		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Lyme' );

		do_action(
			'xprofile_updated_profile',
			$u,
			array( bboss_xprofile_lastname_field_id() ),
			true,
			array( bboss_xprofile_lastname_field_id() => array( 'value' => 'Lime' ) ),
			array( bboss_xprofile_lastname_field_id() => array( 'value' => 'Lyme' ) )
		);
		clean_user_cache( $u );

		$this->assertSame( 'Harry', bboss_xprofile_get_field_data( bboss_xprofile_firstname_field_id(), $u ) );
		$this->assertSame( 'Harry', get_user_meta( $u, 'first_name', true ) );
		$this->assertSame( 'Lyme', get_user_meta( $u, 'last_name', true ) );
		$this->assertSame( 'Harry Lyme', get_userdata( $u )->display_name );
	}

	/**
	 * With errors, a name field that was posted empty stays empty even when its WordPress copy
	 * still holds an old value, the same as the save without errors.
	 */
	public function test_save_with_errors_keeps_a_posted_empty_name_empty() {
		// Profile completion raises an unrelated wp_list_pluck() notice in the test install.
		remove_action( 'xprofile_updated_profile', 'bboss_core_xprofile_update_profile_completion_user_progress', 20 );

		$u = $this->create_harry();

		$this->start_request_as( $u );

		// Drift set up after the name was resolved: resolving it self-heals an empty Last Name.
		bboss_xprofile_delete_field_data( bboss_xprofile_lastname_field_id(), $u );
		update_user_meta( $u, 'last_name', 'Lime' );

		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Donald' );

		do_action(
			'xprofile_updated_profile',
			$u,
			array( bboss_xprofile_firstname_field_id(), bboss_xprofile_lastname_field_id() ),
			true,
			array(
				bboss_xprofile_firstname_field_id() => array( 'value' => 'Harry' ),
				bboss_xprofile_lastname_field_id()  => array( 'value' => '' ),
			),
			array(
				bboss_xprofile_firstname_field_id() => array( 'value' => 'Donald' ),
				bboss_xprofile_lastname_field_id()  => array( 'value' => '' ),
			)
		);
		clean_user_cache( $u );

		$this->assertSame( '', bboss_xprofile_get_field_data( bboss_xprofile_lastname_field_id(), $u ) );
		$this->assertSame( '', get_user_meta( $u, 'last_name', true ) );
		$this->assertSame( 'Donald', get_user_meta( $u, 'first_name', true ) );
	}

	/**
	 * Clearing Last Name in a save without errors drops it from display_name, so the old surname
	 * stops matching.
	 *
	 * The profile-update activity listener (priority 10) resolves the member's name before the
	 * WordPress sync (priority 999). Resolving it must not back-fill the cleared Last Name from the
	 * still-old `last_name` meta, or display_name is built from the old surname.
	 */
	public function test_clearing_last_name_in_a_save_without_errors_drops_it_from_display_name() {
		// Profile completion raises an unrelated wp_list_pluck() notice in the test install.
		remove_action( 'xprofile_updated_profile', 'bboss_core_xprofile_update_profile_completion_user_progress', 20 );

		$this->assertTrue( bboss_is_active( 'activity' ), 'The activity listener must run for this test.' );
		$this->assertNotFalse( has_action( 'xprofile_updated_profile', 'bboss_xprofile_updated_profile_activity' ) );

		$u        = $this->create_harry();
		$viewer   = self::factory()->user->create();
		$last_id  = bboss_xprofile_lastname_field_id();
		$first_id = bboss_xprofile_firstname_field_id();

		$this->start_request_as( $u );

		bboss_xprofile_set_field_data( $last_id, $u, '' );

		do_action(
			'xprofile_updated_profile',
			$u,
			array( $first_id, $last_id ),
			false,
			array(
				$first_id => array( 'value' => 'Harry', 'visibility' => 'public' ),
				$last_id  => array( 'value' => 'Lime', 'visibility' => 'public' ),
			),
			array(
				$first_id => array( 'value' => 'Harry', 'visibility' => 'public' ),
				$last_id  => array( 'value' => '', 'visibility' => 'public' ),
			)
		);
		clean_user_cache( $u );

		$this->assertSame( '', bboss_xprofile_get_field_data( $last_id, $u ) );
		$this->assertSame( '', get_user_meta( $u, 'last_name', true ) );
		$this->assertSame( 'Harry', trim( get_userdata( $u )->display_name ) );
		$this->assertNotContains( $u, $this->mention_suggestion_ids( 'Lime', $viewer ) );
	}
}
