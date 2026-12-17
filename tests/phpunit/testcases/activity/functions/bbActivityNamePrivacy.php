<?php

/**
 * Last-name visibility must hold on every activity output path, including the
 * per-activity comment tree cache that is shared across viewers.
 *
 * @group activity
 * @group bb_activity_get_item_user_displayname
 * @group bp_activity_comments_cache
 */
class BP_Tests_Activity_Functions_BbActivityNamePrivacy extends BP_UnitTestCase {

	protected $xprofile_was_active;
	protected $format_backup;

	public function set_up() {
		parent::set_up();

		$this->xprofile_was_active = bboss_is_active( 'xprofile' );
		bboss()->active_components['xprofile'] = '1';

		$this->format_backup = bboss_get_option( 'bp-display-name-format' );
		bboss_update_option( 'bp-display-name-format', 'first_last_name' );
	}

	public function tear_down() {
		$GLOBALS['bboss_bb_default_display_avatar'] = false;
		bboss_update_option( 'bp-display-name-format', $this->format_backup );

		if ( ! $this->xprofile_was_active ) {
			unset( bboss()->active_components['xprofile'] );
		}

		parent::tear_down();
	}

	/**
	 * Create a member whose Last Name is visible to logged-in members only.
	 *
	 * The stored WP display_name legitimately holds the full name (the sync writes it with
	 * viewer = self); only the read side is viewer-dependent.
	 *
	 * @return int User ID.
	 */
	protected function create_member_with_hidden_last_name() {
		$u = self::factory()->user->create();

		// `profile_update` syncs first/last name into the xprofile fields.
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);

		// Set the visibility last: the sync above re-saves the default levels.
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		// The format layer memoises the member's name per request; the first resolution
		// happened during user creation, before the names existed. Refresh it once.
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		bboss_core_get_user_displayname( $u, $u );

		return $u;
	}

	/**
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_item_displayname_hides_last_name_from_guest_and_shows_it_to_members() {
		$u      = $this->create_member_with_hidden_last_name();
		$member = self::factory()->user->create();

		$item               = new stdClass();
		$item->user_id      = $u;
		$item->display_name = 'Alex Quillfeather'; // Raw WP column, as joined by the activity query.

		$this->set_current_user( 0 );
		$this->assertSame( 'Alex', bboss_activity_get_item_user_displayname( $item ) );

		$this->set_current_user( $member );
		$this->assertSame( 'Alex Quillfeather', bboss_activity_get_item_user_displayname( $item ) );
	}

	/**
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_item_displayname_prefers_resolved_user_fullname() {
		$item                = new stdClass();
		$item->user_id       = 0;
		$item->display_name  = 'Raw Column';
		$item->user_fullname = 'Already Resolved';

		$this->assertSame( 'Already Resolved', bboss_activity_get_item_user_displayname( $item ) );
		$this->assertSame( '', bboss_activity_get_item_user_displayname( null ) );
	}

	/**
	 * bboss_core_get_user_displayname() must strip a hidden last name wherever it sits in the
	 * stored display_name - a bare "Last", a "Last First" order, or any value not written by
	 * BuddyBoss's "First Last" sync (the wp-admin "Display name publicly as" dropdown,
	 * importers, other plugins). A plain str_replace of ' ' . $last_name only matched a
	 * space-prefixed trailing token and leaked the name for every other shape.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_strips_hidden_last_name_in_any_order() {
		$member = self::factory()->user->create();

		// Bare last name (display_name is only the hidden last name): a guest must not see it;
		// it falls back to the public first name.
		$u1 = $this->create_member_with_hidden_last_name();
		wp_update_user( array( 'ID' => $u1, 'display_name' => 'Quillfeather' ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertStringNotContainsString( 'Quillfeather', bboss_core_get_user_displayname( $u1, 0 ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->assertSame( 'Alex', bboss_core_get_user_displayname( $u1, 0 ) );

		// Last-first order.
		$u2 = $this->create_member_with_hidden_last_name();
		wp_update_user( array( 'ID' => $u2, 'display_name' => 'Quillfeather Alex' ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Alex', bboss_core_get_user_displayname( $u2, 0 ) );

		// Control: normal "First Last" still redacts to the first name for a guest and stays
		// full for a logged-in member.
		$u3 = $this->create_member_with_hidden_last_name();
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Alex', bboss_core_get_user_displayname( $u3, 0 ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $member );
		$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $u3, $member ) );
	}

	/**
	 * The stored display_name casing can drift from the profile field value - imports, the
	 * wp-admin "Display name publicly as" dropdown and third-party writes are not bound to the
	 * field's casing. The strip matches case-insensitively so a differently-cased last name is
	 * still redacted, while a display_name whose casing already agrees behaves exactly as before
	 * (the token-bounded match cannot truncate a longer word).
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_strips_hidden_last_name_case_insensitively() {
		// Casing drift: field is "Quillfeather", stored display_name upper-cased.
		$u1 = $this->create_member_with_hidden_last_name();
		wp_update_user( array( 'ID' => $u1, 'display_name' => 'ALEX QUILLFEATHER' ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', bboss_core_get_user_displayname( $u1, 0 ) );

		// Control: casing already agrees - unchanged behaviour (guest first-name-only, member full).
		$member = self::factory()->user->create();
		$u2     = $this->create_member_with_hidden_last_name();
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Alex', bboss_core_get_user_displayname( $u2, 0 ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $member );
		$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $u2, $member ) );
	}

	/**
	 * A longer word that merely BEGINS with the hidden last name is never truncated, or leaked.
	 *
	 * Removing "Smith" from a stored "SMITHERS SMITH" is the shape no string rule got right: the
	 * whole-token pass leaves "SMITHERS" (carrying the surname's letters), and a substring pass
	 * destroys it. The visible name is assembled from the First Name field instead, so neither
	 * failure is reachable - and the casing shown is the member's own field casing, not whatever
	 * the derived column happens to hold.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_is_the_field_not_a_truncated_column() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Smithers',
				'last_name'    => 'Smith',
				'display_name' => 'Smithers Smith',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		bboss_core_get_user_displayname( $u, $u );

		wp_update_user( array( 'ID' => $u, 'display_name' => 'SMITHERS SMITH' ) );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_core_get_user_displayname( $u, 0 );

		$this->assertSame( 'Smithers', $guest );
		$this->assertStringStartsWith( 'Smithers', $guest );
	}

	/**
	 * The hidden last name must not leak when the stored display_name has drifted so the surname
	 * sits against punctuation ("Anna Smith-Jones", "O.Smith") or is glued directly to the first
	 * name with no separator ("AnnaSmith", "SmithAnna") - the bypasses the whitespace-token strip
	 * cannot catch. The word-boundary fail-safe handles punctuation and the exact first+last
	 * concatenation check handles the glued case; both fall back to the visible first name.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_no_leak_when_last_name_adjacent_to_punctuation() {
		$formats = array( 'first_last_name', 'first_name' );
		// Punctuation-adjacent (caught by the word-boundary fail-safe) plus separator-less glue
		// (caught by the exact first+last concatenation check).
		$drifted = array( 'Anna Smith-Jones', 'Anna Smith, PhD', 'Anna (Smith)', 'O.Smith', 'AnnaSmith', 'SmithAnna' );

		foreach ( $formats as $format ) {
			bboss_update_option( 'bp-display-name-format', $format );
			foreach ( $drifted as $display ) {
				$u = self::factory()->user->create();
				wp_update_user(
					array(
						'ID'           => $u,
						'first_name'   => 'Anna',
						'last_name'    => 'Smith',
						'display_name' => $display,
					)
				);
				bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( 0 );
				$guest = bboss_core_get_user_displayname( $u, 0 );
				// The essential privacy property: the hidden surname never surfaces. The visible
				// name always starts with the first name; adjacent non-surname tokens (a suffix
				// like "PhD") may legitimately remain.
				$this->assertStringNotContainsStringIgnoringCase( 'smith', $guest, "leak under {$format} for '{$display}'" );
				$this->assertStringStartsWith( 'Anna', $guest, "first name under {$format} for '{$display}'" );
			}
		}
	}

	/**
	 * Neither direction of the old string rules is reachable: the answer is always the shown field.
	 *
	 * Each row was a separate bug. A bare substring test over-redacted, dropping name parts the
	 * viewer is entitled to ("Lin" inside "Linda", "Ng" at the end of "Armstrong"); a whole-token
	 * test under-redacted, leaving the surname glued to another token ("AlexQuillfeather",
	 * "JamesSmith", "AnnaVanDerBerg"). No single rule satisfies both columns of this table.
	 *
	 * Assembling the name from the fields answers every row the same way, which is why the
	 * expectation is uniform: the First Name field, with nothing subtracted and nothing echoed
	 * from the stored column. A middle name that exists ONLY in that column ("Linda Marie Lin")
	 * goes with it - it is not a field the member has, and it is not what their own profile shows.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_is_the_shown_field_whatever_the_column_holds() {
		$cases = array(
			// first, last (hidden), display_name.
			array( 'Linda', 'Lin', 'Linda Marie Lin' ),
			array( 'Louis', 'Ng', 'Louis Armstrong Ng' ),
			array( 'Wendy', 'Wu', 'Wendy Wu' ),
			array( 'Alex', 'Quillfeather', 'AlexQuillfeather Jr' ),
			array( 'James', 'Smith', 'JamesSmith' ),
			array( 'Anna', 'Van Der Berg', 'AnnaVanDerBerg' ),
			array( 'Anna', 'Smith', 'Anna Marie Smith' ),
		);

		foreach ( $cases as $case ) {
			list( $first, $last, $display ) = $case;
			$u = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $u,
					'first_name'   => $first,
					'last_name'    => $last,
					'display_name' => $display,
				)
			);
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$this->assertSame( $first, bboss_core_get_user_displayname( $u, 0 ), "wrong name for '{$display}'" );
		}
	}

	/**
	 * A custom display_name survives while nothing is hidden, and gives way once something is.
	 *
	 * The stored column is returned untouched for a viewer who may see every name part, so a
	 * deliberately customised name ("The Boss") is preserved for them. Once a name part has to be
	 * withheld the name is assembled from the fields instead, and the custom string goes with it.
	 *
	 * That is the deliberate trade of rebuilding rather than subtracting, and it costs less than it
	 * looks: BuddyBoss already ignores this column for EVERY logged-in viewer
	 * (bboss_xprofile_filter_get_user_display_name() replaces it with the field-built name), so the only
	 * behaviour that changes is a guest's, and only for a member with something hidden. Keeping the
	 * custom string would mean proving the hidden part is absent from it, which is the undecidable
	 * subtraction this fix exists to remove - and it fails open on an orphaned surname the member
	 * no longer stores.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_custom_name_survives_until_something_is_hidden() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Anna',
				'last_name'    => 'Smith',
				'display_name' => 'The Boss',
			)
		);

		// Nothing hidden from a guest yet: the custom column is the public name and is kept.
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'The Boss', bboss_core_get_user_displayname( $u, 0 ) );

		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Anna', bboss_core_get_user_displayname( $u, 0 ) );
	}

	/**
	 * Fail-closed on malformed UTF-8: legacy/imported rows can carry invalid byte sequences that
	 * make the `/u` strip return null. The resolver must treat that as "nothing left" and fall
	 * back to the first name, never return the raw column that still holds the hidden surname.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_fails_closed_on_malformed_utf8() {
		global $wpdb;

		$u = $this->create_member_with_hidden_last_name();

		// Write an invalid UTF-8 byte sequence directly (wp_update_user would sanitise it), with
		// the surname present so a fail-open would leak it.
		$wpdb->update( $wpdb->users, array( 'display_name' => "Alex Quillfeather \xFF\xFE" ), array( 'ID' => $u ) );
		clean_user_cache( $u );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_core_get_user_displayname( $u, 0 );
		$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', $guest );
		$this->assertSame( 'Alex', $guest );
	}

	/**
	 * Under the Nickname display format the visible name is the nickname (its own visibility
	 * governs it), so the Last Name field's visibility must neither leak a drifted full-name
	 * display_name nor strip a nickname word that coincides with the surname.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_nickname_format_uses_nickname_not_stripped_column() {
		bboss_update_option( 'bp-display-name-format', 'nickname' );

		// Drift: the stored column holds the full name, but the visible value is the nickname.
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Peter',
				'last_name'    => 'Zebrastripe',
				'nickname'     => 'peternick',
				'display_name' => 'Peter Zebrastripe',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_core_get_user_displayname( $u, 0 );
		$this->assertSame( 'peternick', $guest );
		$this->assertStringNotContainsStringIgnoringCase( 'zebrastripe', $guest );
	}

	/**
	 * Existing customers who do NOT hide their last name are wholly unaffected by the strip
	 * (case-insensitive or not): a public last name never enters the strip branch, so the full
	 * name shows to everyone including guests.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_public_last_name_unaffected_for_guest() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Arianna',
				'last_name'    => 'Julie',
				'display_name' => 'Arianna Julie',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'public' );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Arianna Julie', bboss_core_get_user_displayname( $u, 0 ) );
	}

	/**
	 * The redaction must hold under EVERY restrictive visibility level a member can pick for their
	 * Last Name, not just "All Members" - a guest must see only the first name for loggedin / friends
	 * / adminsonly (BuddyBoss's registered restrictive levels), and the full name only for public.
	 * Guards the class of "some visibility level was not redacted" for the guest (viewer 0), who is
	 * denied by every non-public level.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_hides_last_name_across_all_visibility_levels() {
		foreach ( array( 'loggedin', 'friends', 'adminsonly' ) as $level ) {
			$u = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $u,
					'first_name'   => 'Alex',
					'last_name'    => 'Quillfeather',
					'display_name' => 'Alex Quillfeather',
				)
			);
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, $level );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$guest = bboss_core_get_user_displayname( $u, 0 );
			$this->assertSame( 'Alex', $guest, "guest leak under visibility level '{$level}'" );
			$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', $guest, "surname leaked under '{$level}'" );
		}

		// Public: the full name shows to the guest (negative control).
		$pub = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $pub,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $pub, 'public' );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $pub, 0 ), 'public last name should show to guest' );
	}

	/**
	 * A LOGGED-IN, non-privileged viewer (not a guest, not a friend, not an admin) who is denied both
	 * name fields must still get the nickname - not the first name. This exercises the priority-15
	 * bboss_xprofile_filter_get_user_display_name() filter, which for authenticated viewers overwrites the
	 * function body's redacted result with a field-data rebuild and strips only the last name; prior
	 * rounds only tested guests (viewer 0) and so never reached this path.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_logged_in_stranger_both_hidden_falls_to_nickname() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
				'nickname'     => 'quillnick',
			)
		);
		// adminsonly => hidden from a logged-in, non-admin, non-self viewer.
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'adminsonly' );

		$stranger = self::factory()->user->create(); // logged-in, non-friend, non-admin.
		$fn_id    = (int) bboss_xprofile_firstname_field_id();
		$hide_first = static function ( $hidden, $displayed_user_id, $viewer_id ) use ( $u, $stranger, $fn_id ) {
			if ( (int) $displayed_user_id === (int) $u && (int) $viewer_id === (int) $stranger ) {
				$hidden[] = $fn_id;
			}
			return $hidden;
		};
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10, 3 );

		try {
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $stranger );
			$resolved = bboss_core_get_user_displayname( $u, $stranger );
			$this->assertStringNotContainsString( 'Quillfeather', $resolved, 'last name leaked to logged-in stranger' );
			$this->assertStringNotContainsString( 'Alex', $resolved, 'first name leaked to logged-in stranger' );
			$this->assertSame( 'quillnick', $resolved );
		} finally {
			remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10 );
		}
	}

	/**
	 * The "First Name" and "Nickname" display formats exclude the last name for EVERYONE, regardless
	 * of per-field visibility AND regardless of whether the Last Name field is enabled (the default).
	 * A guest whose stored display_name has drifted to the full name (the format->display_name resync
	 * is a manual repair) must not be shown the last name. The Last Name field is left ENABLED here -
	 * the configuration that actually regressed - and its per-field visibility left PUBLIC, so only
	 * the site format hides it. Also asserts the guest result matches a logged-in member (no inverted
	 * gradient).
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_hides_last_name_under_first_name_and_nickname_formats() {
		$format_backup = bboss_get_option( 'bp-display-name-format' );
		$member        = self::factory()->user->create();

		try {
			// format => expected visible label (first_name => "Alex", nickname => the nickname).
			$cases = array(
				'first_name' => 'Alex',
				'nickname'   => 'quillnick',
			);

			foreach ( $cases as $format => $expected ) {
				bboss_update_option( 'bp-display-name-format', $format );
				// Last Name field ENABLED (default) - do NOT disable it; that is the config that leaked.

				$u = self::factory()->user->create();
				wp_update_user(
					array(
						'ID'         => $u,
						'first_name' => 'Alex',
						'last_name'  => 'Quillfeather',
						'nickname'   => 'quillnick',
					)
				);
				bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Quillfeather' );
				bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Alex' );
				// Per-field visibility PUBLIC - only the site format hides the last name.
				bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'public' );
				// Drift the stored column to the full name, as a pre-repair / imported site would have.
				global $wpdb;
				$wpdb->update( $wpdb->users, array( 'display_name' => 'Alex Quillfeather' ), array( 'ID' => $u ) );
				clean_user_cache( $u );

				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( 0 );
				$guest = bboss_core_get_user_displayname( $u, 0 );
				$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', $guest, "{$format} format leaked the last name to a guest" );
				$this->assertSame( $expected, $guest, "{$format} guest label" );

				// No inverted gradient: a logged-in member sees the same (format-appropriate) value.
				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( $member );
				$this->assertSame( $expected, bboss_core_get_user_displayname( $u, $member ), "{$format} member label matches guest" );
			}
		} finally {
			bboss_update_option( 'bp-display-name-format', $format_backup );
		}
	}

	/**
	 * A WP personal-data export runs as an administrator but must reflect the DATA SUBJECT's view:
	 * a connection who hid their last name from the data subject must not have it exported. Because
	 * bboss_xprofile_get_hidden_field_types_for_user() evaluated the moderator override against the
	 * global actor (the admin), the redaction was a no-op; the moderator check must use the viewer.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_redacts_for_data_subject_when_admin_is_actor() {
		$subject = self::factory()->user->create(); // the data subject (a regular member, not admin).
		$other   = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $other,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);
		// $other hides the last name from non-friends (the data subject is not a friend).
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $other, 'friends' );

		// The export tool runs as an administrator (maps to bp_moderate).
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $admin );
		// Resolve as the export does: displayed = $other, viewer = the data subject.
		$exported = bboss_core_get_user_displayname( $other, $subject );
		$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', $exported, 'export leaked a connection last name hidden from the data subject' );
		$this->assertSame( 'Alex', $exported );
	}

	/**
	 * Edge: first and last name are the same word in a different case. Hiding the last name still
	 * yields the (visible) first name - never an empty label and never a leak of the raw column.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_case_insensitive_first_equals_last() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Peter',
				'last_name'    => 'Peter',
				'display_name' => 'Peter PETER',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );
		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'Peter', bboss_core_get_user_displayname( $u, 0 ) );
	}

	/**
	 * The hidden last name must not leak under any of the three Display Name Format options, with
	 * the stored display_name matching what profile sync writes for that format. A guest never
	 * sees the last name; a permitted (logged-in) viewer still gets the format-appropriate name.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_hides_last_name_across_all_display_name_formats() {
		$member = self::factory()->user->create();

		// format => [ stored display_name sync would write, expected guest label ].
		$cases = array(
			'first_last_name' => array( 'Peter Zebrastripe', 'Peter' ),
			'first_name'      => array( 'Peter', 'Peter' ),
			'nickname'        => array( 'peternick', 'peternick' ),
		);

		foreach ( $cases as $format => $case ) {
			list( $display, $expected_guest ) = $case;
			bboss_update_option( 'bp-display-name-format', $format );

			$u = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $u,
					'first_name'   => 'Peter',
					'last_name'    => 'Zebrastripe',
					'nickname'     => 'peternick',
					'display_name' => $display,
				)
			);
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$guest = bboss_core_get_user_displayname( $u, 0 );
			$this->assertStringNotContainsStringIgnoringCase( 'Zebrastripe', $guest, "guest leak under format {$format}" );
			$this->assertSame( $expected_guest, $guest, "guest label under format {$format}" );

			// A permitted viewer sees the format-appropriate full value (unchanged behaviour).
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $member );
			$this->assertSame( $display, bboss_core_get_user_displayname( $u, $member ), "member label under format {$format}" );
		}
	}

	/**
	 * Drift case flagged in the root doc (C1): the format is first-name-only or nickname, but the
	 * stored display_name column still holds the full "First Last" (profile sync disabled, an
	 * importer, or a pre-Repair state). The strip must still keep the hidden last name from a
	 * guest - the fix does not rely on the column already matching the format.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_no_last_name_leak_when_display_name_drifts_from_format() {
		foreach ( array( 'first_name', 'nickname' ) as $format ) {
			bboss_update_option( 'bp-display-name-format', $format );

			$u = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $u,
					'first_name'   => 'Peter',
					'last_name'    => 'Zebrastripe',
					'nickname'     => 'peternick',
					'display_name' => 'Peter Zebrastripe', // Stale full name, drifted from the format.
				)
			);
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$this->assertStringNotContainsStringIgnoringCase(
				'Zebrastripe',
				bboss_core_get_user_displayname( $u, 0 ),
				"drift leak under format {$format}"
			);
		}
	}

	/**
	 * When stripping the hidden last name leaves nothing (a bare "Last" display name), the
	 * first-name fallback must itself honour visibility: if the First Name field is also
	 * hidden from the viewer (e.g. via the bp_xprofile_get_hidden_fields_for_user filter),
	 * fall through to the nickname rather than leaking the raw first name.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_first_name_fallback_honours_first_name_visibility() {
		$u = $this->create_member_with_hidden_last_name();
		wp_update_user( array( 'ID' => $u, 'display_name' => 'Quillfeather', 'nickname' => 'quillnick' ) );

		$first_name_field_id = (int) bboss_xprofile_firstname_field_id();
		$hide_first = static function ( $hidden, $displayed_user_id, $viewer_id ) use ( $u, $first_name_field_id ) {
			if ( (int) $displayed_user_id === (int) $u && 0 === (int) $viewer_id ) {
				$hidden[] = $first_name_field_id;
			}
			return $hidden;
		};
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10, 3 );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$resolved = bboss_core_get_user_displayname( $u, 0 );

		$this->assertStringNotContainsString( 'Quillfeather', $resolved );
		$this->assertStringNotContainsString( 'Alex', $resolved );
		$this->assertSame( 'quillnick', $resolved );

		remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10 );
	}

	/**
	 * When BOTH the first and last name are hidden from the viewer and the stored display_name is a
	 * separator-less glue ("AlexQuillfeather"), the glue-substitution must not leak the hidden first
	 * name - the token is dropped and the resolution falls through to the nickname.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_glue_does_not_leak_hidden_first_name() {
		$u = $this->create_member_with_hidden_last_name();
		wp_update_user( array( 'ID' => $u, 'display_name' => 'AlexQuillfeather', 'nickname' => 'quillnick' ) );

		$first_name_field_id = (int) bboss_xprofile_firstname_field_id();
		$hide_first = static function ( $hidden, $displayed_user_id, $viewer_id ) use ( $u, $first_name_field_id ) {
			if ( (int) $displayed_user_id === (int) $u && 0 === (int) $viewer_id ) {
				$hidden[] = $first_name_field_id;
			}
			return $hidden;
		};
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10, 3 );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$resolved = bboss_core_get_user_displayname( $u, 0 );

		$this->assertStringNotContainsString( 'Quillfeather', $resolved );
		$this->assertStringNotContainsString( 'Alex', $resolved );
		$this->assertSame( 'quillnick', $resolved );

		remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10 );
	}

	/**
	 * When BOTH the first and last name are hidden from the viewer and the stored display_name is a
	 * PLAIN space-separated "First Last" (the default, non-drifted shape - no glue, no punctuation),
	 * stripping the surname leaves the first-name token standing. It must NOT be returned: the hidden
	 * first name is dropped like the surname and the resolution falls through to the nickname. Covers
	 * a single-token first name and a multi-word first name (both tokens must go).
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_plain_first_last_does_not_leak_when_both_hidden() {
		$first_name_field_id = (int) bboss_xprofile_firstname_field_id();
		$hide_first          = static function ( $hidden, $displayed_user_id, $viewer_id ) use ( &$target, $first_name_field_id ) {
			if ( ! empty( $target ) && (int) $displayed_user_id === (int) $target && 0 === (int) $viewer_id ) {
				$hidden[] = $first_name_field_id;
			}
			return $hidden;
		};
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10, 3 );

		try {
			// case => [ first name, display_name, tokens that must be absent ].
			$cases = array(
				'single-token first name' => array( 'Alex', 'Alex Quillfeather', array( 'Alex', 'Quillfeather' ) ),
				'multi-word first name'   => array( 'Mary Jane', 'Mary Jane Quillfeather', array( 'Mary', 'Jane', 'Quillfeather' ) ),
			);

			foreach ( $cases as $label => $case ) {
				list( $first, $display, $absent ) = $case;

				$target = $this->create_member_with_hidden_last_name();
				wp_update_user(
					array(
						'ID'           => $target,
						'first_name'   => $first,
						'display_name' => $display,
						'nickname'     => 'quillnick',
					)
				);

				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( 0 );
				$resolved = bboss_core_get_user_displayname( $target, 0 );

				foreach ( $absent as $needle ) {
					$this->assertStringNotContainsString( $needle, $resolved, "{$label}: '{$needle}' leaked" );
				}
				$this->assertSame( 'quillnick', $resolved, "{$label}: expected nickname fallback" );
			}
		} finally {
			remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_first, 10 );
		}
	}

	/**
	 * A multi-word surname glued with no internal spaces but kept apart from the first name
	 * ("Alex VanDerBerg" for last name "Van Der Berg") must still redact - the whitespace-stripped
	 * comparison catches it as a whole token.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_redacts_multiword_surname_glued_without_spaces() {
		$u = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Van Der Berg',
				'display_name' => 'Alex VanDerBerg',
			)
		);
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_core_get_user_displayname( $u, 0 );
		$this->assertStringNotContainsStringIgnoringCase( 'vanderberg', preg_replace( '/\s+/', '', $guest ) );
		$this->assertSame( 'Alex', $guest );
	}

	/**
	 * A multi-word surname whose FIELD VALUE uses a non-breaking space (U+00A0) as its internal word
	 * separator ("Van\u{00A0}Der\u{00A0}Berg", the "pasted from a word processor" shape) glued into the
	 * display_name with no separator ("AnnaVanDerBerg") must still redact - the whitespace-strip that
	 * builds the match must remove Unicode spaces (\p{Zs}), not just ASCII \s, or the surname survives.
	 * Field value is written directly (wp_update_user would sanitise the NBSP away).
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_redacts_surname_with_nbsp_separator() {
		$nbsp = "\xc2\xa0"; // U+00A0.
		$u    = self::factory()->user->create();
		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Anna' );
		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Van' . $nbsp . 'Der' . $nbsp . 'Berg' );
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'loggedin' );
		// Drift the column to the glued form directly, bypassing the format sync.
		global $wpdb;
		$wpdb->update( $wpdb->users, array( 'display_name' => 'AnnaVanDerBerg' ), array( 'ID' => $u ) );
		clean_user_cache( $u );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_core_get_user_displayname( $u, 0 );
		$this->assertStringNotContainsStringIgnoringCase( 'vanderberg', preg_replace( '/[\s\p{Zs}]+/u', '', $guest ), 'NBSP-separated surname leaked' );
		$this->assertSame( 'Anna', $guest );
	}

	/**
	 * When the First Name field is genuinely EMPTY (unset on the site, or left blank by the member,
	 * or its data row missing - not merely hidden), the exact first+last glue pattern cannot be
	 * built, so a separator-less glued display_name ("AnnaSmith") that drifted from the fields
	 * (import, the wp-admin "Display name publicly as" dropdown, a third-party write) must still
	 * redact the hidden surname. The whole glued token is dropped - the first-name portion cannot be
	 * recovered or checked against a visibility rule - and resolution falls through to the nickname,
	 * exactly as the punctuation-bounded "Anna-Smith" shape already did. Covers both the "first
	 * last" (surname suffix) and "last first" (surname prefix) glue orders.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_redacts_glued_surname_when_first_name_blank() {
		global $wpdb;

		// Reproduce the real production drift: a bulk DB import writes the display_name column
		// directly (bypassing the profile_update sync that would otherwise self-heal an empty first
		// name to the nickname and recompute the column), leaving a glued "AnnaSmith" while the
		// first-name xprofile field is genuinely empty. This site literally carries ~70k such
		// forum-imported users. The no-leak guarantee must hold under EVERY Display Name Format
		// option and both glue orders, so changing bp-display-name-format (or which fields are the
		// first/last name) can never reopen the leak. 'annanick' is the safe fallback across the
		// board: under the two name formats the dropped glue leaves an empty first-name field, which
		// falls through to the `nickname` user META ('annanick'); under the Nickname format the
		// visible name is the xprofile Nickname FIELD ('annafield'), which is what the canonical
		// resolver bp_xprofile_get_member_display_name() reads for that format. The two sources are
		// given deliberately different values so this leg cannot pass by reading the wrong one - they
		// drift apart on any site running with profile syncing off, and the product ships a repair
		// tool for exactly that drift.
		$fn_id   = bboss_xprofile_firstname_field_id();
		$ln_id   = bboss_xprofile_lastname_field_id();
		$nick_id = bboss_xprofile_nickname_field_id();
		$labels  = array(
			'first_name'      => 'annanick',
			'first_last_name' => 'annanick',
			'nickname'        => 'annafield',
		);
		$glues   = array(
			'AnnaSmith', // surname suffix (first_last order).
			'SmithAnna', // surname prefix (last_first order).
		);

		foreach ( $labels as $format => $expected ) {
			bboss_update_option( 'bp-display-name-format', $format );

			foreach ( $glues as $display ) {
				$u = self::factory()->user->create();
				update_user_meta( $u, 'nickname', 'annanick' );

				// Set the profile fields directly (no profile_update sync): last name present + hidden,
				// first name genuinely empty.
				bboss_xprofile_set_field_data( $ln_id, $u, 'Smith' );
				bboss_xprofile_set_field_data( $fn_id, $u, '' );
				bboss_xprofile_set_field_data( $nick_id, $u, 'annafield' );
				bboss_xprofile_set_field_visibility_level( $ln_id, $u, 'loggedin' );

				// Fixture: the field and the meta really do hold different values, so the Nickname
				// leg below is answered by one source and not the other.
				$this->assertSame( 'annafield', bboss_xprofile_get_field_data( $nick_id, $u ), 'Fixture: the Nickname field was not stored.' );
				$this->assertSame( 'annanick', get_user_meta( $u, 'nickname', true ), 'Fixture: the nickname meta was not stored.' );

				// Drift the stored column exactly as a direct SQL import would, bypassing every sync.
				$wpdb->update( $wpdb->users, array( 'display_name' => $display ), array( 'ID' => $u ) );
				clean_user_cache( $u );

				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( 0 );
				$guest = bboss_core_get_user_displayname( $u, 0 );

				$this->assertStringNotContainsStringIgnoringCase( 'smith', $guest, "leak for '{$display}' under format '{$format}'" );
				$this->assertSame( $expected, $guest, "fallback for '{$display}' under format '{$format}'" );

				// Under the Nickname format nothing about the name is viewer-dependent - the surname
				// is not part of anybody's visible name - so the guest label has to be the same
				// string a logged-in member is shown. A guest-only source for this branch is a label
				// that drifts between the two audiences, which is the defect this leg pins.
				if ( 'nickname' === $format ) {
					$member                               = self::factory()->user->create();
					$GLOBALS['bboss_bb_default_display_avatar'] = true;
					$this->assertSame(
						bboss_core_get_user_displayname( $u, $member ),
						$guest,
						"the guest and member labels disagree under format '{$format}'"
					);
				}
			}
		}
	}

	/**
	 * When the Last Name FIELD is empty (unset on the site, blank, or its data row missing) but
	 * the stored display_name has drifted to a full name (raw DB import - the ~70k forum-imported
	 * users here - the wp-admin "Display name publicly as" dropdown, or a third-party write), a
	 * guest from whom the last name is hidden must not receive the drifted surname. There is no
	 * stored surname string to strip, so the visible name is resolved from the format's own fields
	 * - matching what a logged-in viewer already sees (proven by
	 * bboss_xprofile_filter_get_user_display_name() rebuilding from bboss_xprofile_get_member_display_name())
	 * - rather than falling through to the raw column. Covers all three Display Name Format options.
	 *
	 * Regression: the round-15/16 "empty last-name field" case, previously deferred as
	 * an accepted limitation on the belief that resolving from fields would over-redact a legitimate
	 * first-name-only member. It does not: the logged-in path already never shows the drifted column
	 * in this state, and the negative control below proves a VISIBLE empty-last-name member is
	 * untouched.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_empty_last_name_field_does_not_leak_drifted_surname() {
		global $wpdb;

		$fn_id   = bboss_xprofile_firstname_field_id();
		$ln_id   = bboss_xprofile_lastname_field_id();
		$nick_id = bboss_xprofile_nickname_field_id();

		// format => expected guest label for a hidden, EMPTY last name with a drifted column. The
		// xprofile Nickname FIELD and the `nickname` user META are given different values on
		// purpose: under the Nickname format the visible name is the field, which is what the
		// canonical resolver bp_xprofile_get_member_display_name() reads, so a leg answered from the
		// meta instead would show this member one name to a guest and another to a member.
		$cases = array(
			'first_name'      => 'Peter',     // first-name field (visible), never the drifted column.
			'first_last_name' => 'Peter',     // last name empty + hidden -> first name only.
			'nickname'        => 'petefield', // Nickname FIELD, drift irrelevant.
		);

		foreach ( $cases as $format => $expected ) {
			bboss_update_option( 'bp-display-name-format', $format );

			$u = self::factory()->user->create();
			update_user_meta( $u, 'nickname', 'petenick' );

			// First name present + visible; last name field genuinely EMPTY; last name hidden from
			// guests (redundant under first_name/nickname, which hide it by format, but required for
			// the first_last_name case). Set directly, no profile_update sync.
			bboss_xprofile_set_field_data( $fn_id, $u, 'Peter' );
			bboss_xprofile_set_field_data( $ln_id, $u, '' );
			bboss_xprofile_set_field_data( $nick_id, $u, 'petefield' );
			bboss_xprofile_set_field_visibility_level( $ln_id, $u, 'loggedin' );

			// Fixture: the two nickname sources really do differ, so the Nickname leg is answered by
			// one of them and not the other.
			$this->assertSame( 'petefield', bboss_xprofile_get_field_data( $nick_id, $u ), 'Fixture: the Nickname field was not stored.' );
			$this->assertSame( 'petenick', get_user_meta( $u, 'nickname', true ), 'Fixture: the nickname meta was not stored.' );

			// Drift the stored column exactly as a direct SQL import would, bypassing every sync.
			$wpdb->update( $wpdb->users, array( 'display_name' => 'Peter Zebrastripe' ), array( 'ID' => $u ) );
			clean_user_cache( $u );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$guest = bboss_core_get_user_displayname( $u, 0 );

			$this->assertStringNotContainsStringIgnoringCase( 'zebrastripe', $guest, "empty-last-name leak under format '{$format}'" );
			$this->assertSame( $expected, $guest, "empty-last-name resolution under format '{$format}'" );

			// Under the Nickname format the label is not viewer-dependent, so the guest has to be
			// shown the same string a logged-in member is.
			if ( 'nickname' === $format ) {
				$member                               = self::factory()->user->create();
				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->assertSame(
					bboss_core_get_user_displayname( $u, $member ),
					$guest,
					"the guest and member labels disagree under format '{$format}'"
				);
			}
		}
	}

	/**
	 * Negative control for the empty-last-name fix (bb-dev SS29.1): a member who legitimately has
	 * only a first name (Last Name field empty) with the last name VISIBLE (public) must keep their
	 * custom display_name. The fix must redact ONLY when the last name is actually hidden, never
	 * over-correct a name that is on show - this is the concern that deferred the fix in round 15/16.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_visible_empty_last_name_preserves_custom_display_name() {
		global $wpdb;

		bboss_update_option( 'bp-display-name-format', 'first_last_name' );

		$fn_id = bboss_xprofile_firstname_field_id();
		$ln_id = bboss_xprofile_lastname_field_id();

		$u = self::factory()->user->create();
		bboss_xprofile_set_field_data( $fn_id, $u, 'Peter' );
		bboss_xprofile_set_field_data( $ln_id, $u, '' );
		bboss_xprofile_set_field_visibility_level( $ln_id, $u, 'public' );

		$wpdb->update( $wpdb->users, array( 'display_name' => 'The Legend' ), array( 'ID' => $u ) );
		clean_user_cache( $u );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$this->assertSame( 'The Legend', bboss_core_get_user_displayname( $u, 0 ) );
	}

	/**
	 * The comment tree is cached per activity with no viewer in the key. Every name-bearing value
	 * on a cached node has to be re-resolved for whoever is reading it - `user_fullname`, and the
	 * rendered `action` sentence the REST endpoint returns as `title`, which embeds the name via
	 * bboss_activity_generate_action_string() -> bboss_core_get_userlink().
	 *
	 * @group bp_activity_comments_cache
	 */
	public function test_cached_comment_tree_reresolves_names_for_current_viewer() {
		global $wpdb;

		$bp                = bboss();
		$reset_component   = $bp->current_component;
		$reset_action      = $bp->current_action;

		$author = $this->create_member_with_hidden_last_name();
		$other  = self::factory()->user->create();
		$viewer = self::factory()->user->create();

		$activity_id = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $other,
			)
		);

		$comment_id = bboss_activity_new_comment(
			array(
				'user_id'     => $author,
				'activity_id' => $activity_id,
				'content'     => 'comment by the member with a hidden last name',
			)
		);

		$reply_id = bboss_activity_new_comment(
			array(
				'user_id'     => $author,
				'activity_id' => $activity_id,
				'parent_id'   => $comment_id,
				'content'     => 'nested reply by the same member',
			)
		);

		// Single-activity context: this is the only front-end path that caches the tree.
		// try/finally so a failing assertion cannot leave the BP globals pointing at this
		// activity for every later test in the same process.
		try {
			$bp->current_component = 'activity';
			$bp->current_action    = (string) $activity_id;
			$this->assertTrue( bboss_is_single_activity() );

			// 1) A logged-in member views the permalink first and primes the cache with the full name.
			$this->set_current_user( $viewer );
			wp_cache_delete( $activity_id, 'bp_activity_comments' );
			$as_member = $this->get_comment_tree( $activity_id );
			$this->assertSame( 'Alex Quillfeather', $as_member[ $comment_id ]->user_fullname );
			$this->assertSame( 'Alex Quillfeather', $as_member[ $comment_id ]->children[ $reply_id ]->user_fullname );
			$this->assertStringContainsString( '>Alex Quillfeather</a>', $as_member[ $comment_id ]->action );
			$this->assertStringContainsString( '>Alex Quillfeather</a>', $as_member[ $comment_id ]->children[ $reply_id ]->action );
			$this->assertSame( 'Alex Quillfeather', $as_member[ $comment_id ]->display_name, 'Fixture: the node carries the raw wp_users column.' );

			$cached = wp_cache_get( $activity_id, 'bp_activity_comments' );
			$this->assertIsArray( $cached, 'The tree must be cached for the single-activity request.' );
			$this->assertIsArray( $cached['trees'], 'The cache entry wraps the trees with their builder version.' );
			$cached_tree = reset( $cached['trees'] );
			$cached_tree = $cached_tree['tree'];
			$this->assertStringContainsString(
				'Quillfeather',
				$cached_tree[ $comment_id ]->action,
				'Fixture: the cached node really does carry the priming viewer\'s name in its action string.'
			);

			// 2) A guest reads the same activity from the warm cache.
			$this->set_current_user( 0 );
			$as_guest = $this->get_comment_tree( $activity_id );
			$this->assertSame( 'Alex', $as_guest[ $comment_id ]->user_fullname );
			$this->assertSame( 'Alex', $as_guest[ $comment_id ]->children[ $reply_id ]->user_fullname );

			// The action string is served as `title` by the activity REST endpoint, so the hidden
			// last name must be gone from it as well as from user_fullname.
			$this->assertStringContainsString( '>Alex</a>', $as_guest[ $comment_id ]->action );
			$this->assertStringNotContainsString( 'Quillfeather', $as_guest[ $comment_id ]->action );
			$this->assertStringContainsString( '>Alex</a>', $as_guest[ $comment_id ]->children[ $reply_id ]->action );
			$this->assertStringNotContainsString( 'Quillfeather', $as_guest[ $comment_id ]->children[ $reply_id ]->action );

			// 3) The reverse direction: a member must still get the name they are entitled to.
			$this->set_current_user( $other );
			$as_other = $this->get_comment_tree( $activity_id );
			$this->assertSame( 'Alex Quillfeather', $as_other[ $comment_id ]->user_fullname );
			$this->assertStringContainsString( '>Alex Quillfeather</a>', $as_other[ $comment_id ]->action );
			$this->assertStringContainsString( '>Alex Quillfeather</a>', $as_other[ $comment_id ]->children[ $reply_id ]->action );

			// 4) `display_name` on a node is the raw wp_users column and is the same for every
			// viewer, so the invariant it has to satisfy is freshness rather than visibility: the
			// tree is invalidated only when a comment is added, edited or deleted - never when a
			// member is renamed - so a cached node must not go on serving the name the member had
			// when the tree was built.
			$wpdb->update( $wpdb->users, array( 'display_name' => 'Alexander Quillfeather' ), array( 'ID' => $author ) );
			clean_user_cache( $author );

			$this->assertIsArray(
				wp_cache_get( $activity_id, 'bp_activity_comments' ),
				'Renaming a member must not invalidate the comment tree cache - that is what makes this leg meaningful.'
			);

			$this->set_current_user( $other );
			$as_renamed = $this->get_comment_tree( $activity_id );
			$this->assertSame( 'Alexander Quillfeather', $as_renamed[ $comment_id ]->display_name );
			$this->assertSame( 'Alexander Quillfeather', $as_renamed[ $comment_id ]->children[ $reply_id ]->display_name );
		} finally {
			$bp->current_component = $reset_component;
			$bp->current_action    = $reset_action;
		}
	}

	/**
	 * The activity loop template tags must output the viewer's name, never the raw
	 * `display_name` joined by the activity query.
	 *
	 * @group bp_get_activity_avatar
	 * @group bp_get_activity_comment_name
	 */
	public function test_activity_loop_template_tags_hide_last_name_from_guest() {
		global $bboss_activities_template;

		$template_backup = $bboss_activities_template;
		$author          = $this->create_member_with_hidden_last_name();

		$activity_id = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $author,
			)
		);
		$comment_id  = bboss_activity_new_comment(
			array(
				'user_id'     => $author,
				'activity_id' => $activity_id,
				'content'     => 'comment',
			)
		);

		$this->set_current_user( 0 );

		// try/finally so a failing assertion cannot leave $activities_template pointing at the
		// fixture for every later test in this process.
		try {
			$this->assertTrue( bboss_has_activities( array( 'include' => $activity_id, 'display_comments' => 'threaded', 'show_hidden' => true ) ) );
			bboss_the_activity();

			$this->assertSame( 'Alex Quillfeather', $bboss_activities_template->activity->display_name, 'Fixture: the raw joined column holds the full name.' );
			$this->assertSame( 'Alex', bboss_get_activity_member_display_name() );
			$this->assertStringContainsString( 'alt="Profile photo of Alex"', bboss_get_activity_avatar() );
			$this->assertStringNotContainsString( 'Quillfeather', bboss_get_activity_avatar() );
			$this->assertStringNotContainsString( 'Quillfeather', bboss_get_activity_secondary_avatar() );

			// Inside the comment loop the tags read from `current_comment`.
			$this->assertArrayHasKey( $comment_id, $bboss_activities_template->activity->children );
			$bboss_activities_template->activity->current_comment = $bboss_activities_template->activity->children[ $comment_id ];
			$this->assertSame( 'Alex', bboss_get_activity_comment_name() );
			$this->assertStringContainsString( 'alt="Profile photo of Alex"', bboss_get_activity_avatar() );
			unset( $bboss_activities_template->activity->current_comment );
		} finally {
			$bboss_activities_template = $template_backup;
		}
	}

	/**
	 * Group members loop tags must not expose a hidden last name to guests.
	 *
	 * @group bp_get_group_member_name
	 */
	public function test_group_members_loop_hides_last_name_from_guest() {
		global $bboss_members_template;

		if ( ! bboss_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$template_backup = $bboss_members_template;
		$author          = $this->create_member_with_hidden_last_name();
		$creator         = self::factory()->user->create();
		$group           = self::factory()->group->create( array( 'creator_id' => $creator ) );
		bboss_groups_join_group( $group, $author );

		$this->set_current_user( 0 );

		// try/finally so a failing assertion cannot leave $members_template set for later tests.
		try {
			$this->assertTrue( bboss_group_has_members( array( 'group_id' => $group, 'exclude_admins_mods' => false ) ) );

			$found = false;
			while ( bboss_group_members() ) {
				bboss_group_the_member();
				if ( (int) bboss_get_group_member_id() !== $author ) {
					continue;
				}
				$found = true;
				$this->assertSame( 'Alex', bboss_get_group_member_name() );
				$this->assertStringContainsString( 'alt="Profile photo of Alex"', bboss_get_group_member_avatar() );
				$this->assertStringNotContainsString( 'Quillfeather', bboss_get_group_member_avatar_thumb() );
				$this->assertStringNotContainsString( 'Quillfeather', bboss_get_group_member_avatar_mini() );
			}
			$this->assertTrue( $found, 'The member with the hidden last name must be in the loop.' );
		} finally {
			$bboss_members_template = $template_backup;
		}
	}

	/**
	 * Fetch the nested comment tree for an activity through the public API.
	 *
	 * @param int $activity_id Activity ID.
	 * @return array Comment tree keyed by comment ID.
	 */
	protected function get_comment_tree( $activity_id ) {
		$activity = new BBoss_Activity_Activity( $activity_id );

		return BBoss_Activity_Activity::get_activity_comments( $activity_id, $activity->mptt_left, $activity->mptt_right );
	}
	/**
	 * The bbPress profile screens (`/forums/user/{slug}/`) read the displayed user's name via
	 * bbp_get_displayed_user_field( 'display_name' ) - the raw WP column, which always holds the
	 * full name. That value reaches the page title, the theme-compat `post_title` (rendered into
	 * the page heading and the BuddyBoss App `#bbapp-title` span) and every sub-nav link title in
	 * the theme's `bbpress/user-details.php`, so a guest could read a hidden last name there even
	 * though the BuddyBoss member profile at /members/{slug}/ redacted it.
	 *
	 * @group bb_activity_get_item_user_displayname
	 * @group bbp_get_displayed_user_field
	 */
	public function test_bbp_displayed_user_field_hides_last_name_from_guest() {
		$author = $this->create_member_with_hidden_last_name();
		$viewer = self::factory()->user->create();

		$bbp            = bboss_forums();
		$displayed_back = isset( $bbp->displayed_user ) ? $bbp->displayed_user : null;

		try {
			$bbp->displayed_user = get_userdata( $author );
			$this->assertSame( 'Alex Quillfeather', $bbp->displayed_user->display_name, 'The stored column must keep the full name.' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;

			// Guest: the hidden last name must not be returned.
			$this->set_current_user( 0 );
			$this->assertSame( 'Alex', bboss_bbp_get_displayed_user_field( 'display_name' ) );

			// A logged-in member is entitled to the full name.
			$this->set_current_user( $viewer );
			$this->assertSame( 'Alex Quillfeather', bboss_bbp_get_displayed_user_field( 'display_name' ) );

			// The member themself always sees their own full name.
			$this->set_current_user( $author );
			$this->assertSame( 'Alex Quillfeather', bboss_bbp_get_displayed_user_field( 'display_name' ) );

			// Unrelated fields are untouched by the redaction.
			$this->set_current_user( 0 );
			$this->assertSame( get_userdata( $author )->user_nicename, bboss_bbp_get_displayed_user_field( 'user_nicename' ) );

			// The documented "raw" filter still returns the stored column.
			$this->assertSame( 'Alex Quillfeather', bboss_bbp_get_displayed_user_field( 'display_name', 'raw' ) );
		} finally {
			$bbp->displayed_user = $displayed_back;
		}
	}

	/**
	 * bboss_bbp_get_reply_author() printed the raw WP display_name for a reply's author, leaking a last
	 * name hidden by profile-field visibility on every reply in a topic. It now resolves the name
	 * for the current viewer.
	 *
	 * @group bb_activity_get_item_user_displayname
	 * @group bbp_get_reply_author
	 */
	public function test_bbp_reply_author_hides_last_name_from_guest() {
		if ( ! function_exists( 'bboss_bbp_get_reply_author' ) ) {
			$this->markTestSkipped( 'Forums component not loaded.' );
		}

		$author = $this->create_member_with_hidden_last_name();
		$member = self::factory()->user->create();
		$reply  = self::factory()->post->create( array( 'post_author' => $author ) );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_bbp_get_reply_author( $reply );
		$this->assertStringContainsString( 'Alex', $guest );
		$this->assertStringNotContainsString( 'Quillfeather', $guest );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $member );
		$this->assertStringContainsString( 'Alex Quillfeather', bboss_bbp_get_reply_author( $reply ) );
	}

	/**
	 * bboss_bbp_get_topic_author() had the same raw-display_name leak for a topic's author.
	 *
	 * @group bb_activity_get_item_user_displayname
	 * @group bbp_get_topic_author
	 */
	public function test_bbp_topic_author_hides_last_name_from_guest() {
		if ( ! function_exists( 'bboss_bbp_get_topic_author' ) ) {
			$this->markTestSkipped( 'Forums component not loaded.' );
		}

		$author = $this->create_member_with_hidden_last_name();
		$member = self::factory()->user->create();
		$topic  = self::factory()->post->create( array( 'post_author' => $author ) );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest = bboss_bbp_get_topic_author( $topic );
		$this->assertStringContainsString( 'Alex', $guest );
		$this->assertStringNotContainsString( 'Quillfeather', $guest );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $member );
		$this->assertStringContainsString( 'Alex Quillfeather', bboss_bbp_get_topic_author( $topic ) );
	}

	/**
	 * bboss_bbp_get_user_profile_edit_link() built its anchor text from the raw display_name; the linked
	 * name now honours the viewer's visibility of the last name.
	 *
	 * @group bb_activity_get_item_user_displayname
	 * @group bbp_get_user_profile_edit_link
	 */
	public function test_bbp_user_profile_edit_link_hides_last_name_from_guest() {
		if ( ! function_exists( 'bboss_bbp_get_user_profile_edit_link' ) ) {
			$this->markTestSkipped( 'Forums component not loaded.' );
		}

		$author = $this->create_member_with_hidden_last_name();
		$member = self::factory()->user->create();

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( 0 );
		$guest_link = bboss_bbp_get_user_profile_edit_link( $author );
		$this->assertStringContainsString( 'Alex', $guest_link );
		$this->assertStringNotContainsString( 'Quillfeather', $guest_link );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;
		$this->set_current_user( $member );
		$this->assertStringContainsString( 'Alex Quillfeather', bboss_bbp_get_user_profile_edit_link( $author ) );
	}

	/**
	 * Regression for the round-19 review Finding #2: the LOGGED-IN redaction filter
	 * (xprofile_filter_get_user_display_name, priority 15) rebuilds the name from
	 * bboss_xprofile_get_member_display_name() and strips the hidden last name. When the first name is
	 * empty in every source the rebuild consults (xprofile field, first_name usermeta, nickname
	 * usermeta - the direct-import case), that rebuild is the BARE surname with no leading space, so
	 * the old str_replace( ' ' . $last_name, ... ) matched nothing and returned the hidden surname
	 * verbatim to a logged-in stranger. The fix anchors the strip at the start of the string too and
	 * falls back to the nickname. This path is only reachable for a logged-in viewer (the guest path
	 * uses the anchored function body, already covered), so it needs its own test.
	 *
	 * The rebuilt "bare surname" state is forced via the bp_xprofile_get_member_display_name filter
	 * so the assertion is deterministic and does not depend on the profile-sync self-heal; the strip
	 * logic under test is downstream of that value.
	 *
	 * @group bb_activity_get_item_user_displayname
	 */
	public function test_get_user_displayname_logged_in_stranger_bare_surname_does_not_leak() {
		$author = self::factory()->user->create(); // fresh - no name resolved/cached yet
		$viewer = self::factory()->user->create(); // a logged-in non-friend, non-admin stranger
		update_user_meta( $author, 'nickname', 'quillnick' );

		$ln = (int) bboss_xprofile_lastname_field_id();

		// Force the exact reachable state (bb_default_display_avatar bypasses both name caches, so
		// these apply on the call under test): the logged-in filter's rebuild is the BARE surname
		// (first name empty in every source), the last name field holds 'Quillfeather', and it is
		// hidden from this viewer.
		$force_bare = function () {
			return 'Quillfeather';
		};
		$hide_ln = function ( $fields, $user_id, $viewer_id ) use ( $ln, $author ) {
			if ( (int) $user_id === (int) $author ) {
				$fields   = (array) $fields;
				$fields[] = $ln;
				return array_unique( $fields );
			}
			return $fields;
		};
		$ln_data = function ( $value, $field_id, $user_id ) use ( $ln, $author ) {
			return ( (int) $field_id === $ln && (int) $user_id === (int) $author ) ? 'Quillfeather' : $value;
		};
		add_filter( 'bp_xprofile_get_member_display_name', $force_bare, 20 );
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_ln, 20, 3 );
		add_filter( 'xprofile_get_field_data', $ln_data, 20, 3 );

		try {
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $viewer );
			$seen = bboss_core_get_user_displayname( $author, $viewer );

			$this->assertStringNotContainsStringIgnoringCase( 'quillfeather', (string) $seen, 'logged-in stranger got the bare hidden surname' );
			$this->assertSame( 'quillnick', $seen, 'should fall back to the nickname, not a blank or the surname' );
		} finally {
			remove_filter( 'bp_xprofile_get_member_display_name', $force_bare, 20 );
			remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_ln, 20 );
			remove_filter( 'xprofile_get_field_data', $ln_data, 20 );
		}
	}

	/**
	 * A stored last name padded with whitespace must still be stripped for a LOGGED-IN viewer.
	 *
	 * bboss_xprofile_filter_get_user_display_name() overwrites the resolved name for every authenticated
	 * viewer, so it is a second, independent implementation of the redaction. It used to build its
	 * replacement straight from the raw field value: a value padded by an import or a paste from a
	 * word processor ("Zebrastripe ", or a U+00A0 that PHP's trim() leaves alone) produced a pattern
	 * that could not match the rebuilt name, and the surname was served to a viewer denied it while
	 * the guest path - which trims - redacted correctly. Both paths now assemble the name through
	 * bboss_core_build_visible_display_name(), which never reads the hidden field at all - so the
	 * padding cannot reach the answer by any route.
	 *
	 * @group bb_name_privacy
	 */
	public function test_get_user_displayname_padded_last_name_is_stripped_for_logged_in_viewer() {
		$ln = (int) bboss_xprofile_lastname_field_id();

		foreach ( array( 'ascii' => "Zebrastripe \t ", 'nbsp' => "\xC2\xA0Zebrastripe\xC2\xA0" ) as $label => $padded ) {
			$author = self::factory()->user->create();
			$viewer = self::factory()->user->create(); // logged-in, non-friend, non-admin.
			wp_update_user(
				array(
					'ID'           => $author,
					'first_name'   => 'Peter',
					'last_name'    => 'Zebrastripe',
					'display_name' => 'Peter Zebrastripe',
				)
			);
			update_user_meta( $author, 'nickname', 'peternick' );
			bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $author, 'Peter' );
			bboss_xprofile_set_field_data( $ln, $author, 'Zebrastripe' );
			bboss_xprofile_set_field_visibility_level( $ln, $author, 'adminsonly' );

			// xprofile_set_field_data() sanitises the padding away on save, so the padded value can
			// only be reached by feeding it in at read time - which is exactly the shape an import
			// or a direct DB write leaves behind.
			$pad = function ( $value, $field_id, $user_id ) use ( $ln, $author, $padded ) {
				return ( (int) $field_id === $ln && (int) $user_id === (int) $author ) ? $padded : $value;
			};
			add_filter( 'xprofile_get_field_data', $pad, 20, 3 );

			try {
				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( $viewer );
				$seen = bboss_core_get_user_displayname( $author, $viewer );

				$this->assertStringNotContainsStringIgnoringCase(
					'zebrastripe',
					(string) $seen,
					"padded last name ({$label}) leaked to a logged-in viewer"
				);
				$this->assertSame( 'Peter', (string) $seen, "unexpected visible name for padding case {$label}" );
			} finally {
				remove_filter( 'xprofile_get_field_data', $pad, 20 );
				$GLOBALS['bboss_bb_default_display_avatar'] = false;
			}
		}
	}

	/**
	 * A hidden surname that is a prefix or suffix of the VISIBLE first name must not take the first
	 * name with it.
	 *
	 * Subtracting the surname out of the stored name dropped any token that merely began or ended
	 * with it, so "Lisa Li" with the surname "Li" hidden lost "Lisa" too and fell through to the
	 * nickname - a logged-in member shown LESS than a guest. Nothing is subtracted now: the first
	 * name is read from its own field, so a surname that is a fragment of it cannot reach it. This
	 * asserts the logged-in filter path and the guest path give the same answer for the shapes
	 * where the old rules differed.
	 *
	 * @group bb_name_privacy
	 */
	public function test_hidden_surname_glued_to_visible_first_name_keeps_the_first_name() {
		$ln_id = (int) bboss_xprofile_lastname_field_id();
		$fn_id = (int) bboss_xprofile_firstname_field_id();

		$pairs = array(
			array( 'Lisa', 'Li' ),         // surname is a prefix of the first name.
			array( 'Benson', 'Ben' ),      // ditto, longer.
			array( 'Anna', 'Ann' ),        // ditto, one character apart.
			array( 'Robinson', 'Rob' ),    // ditto.
			array( 'Jack', 'Jackson' ),    // first name is a prefix of the surname.
			array( 'Peter', 'Zebrastripe' ), // no overlap - the control.
		);

		foreach ( $pairs as $pair ) {
			list( $first, $last ) = $pair;

			// Fresh author per pair - see the sentinel test for why the per-request memo makes
			// reuse assert the first pair's answer for all of them.
			$author = self::factory()->user->create();
			$viewer = self::factory()->user->create(); // logged-in, non-friend, non-admin.
			wp_update_user(
				array(
					'ID'           => $author,
					'first_name'   => $first,
					'last_name'    => $last,
					'display_name' => $first . ' ' . $last,
				)
			);
			$nickname = 'nick' . $author;
			update_user_meta( $author, 'nickname', $nickname );
			bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $author, $nickname );
			bboss_xprofile_set_field_data( $fn_id, $author, $first );
			bboss_xprofile_set_field_data( $ln_id, $author, $last );
			bboss_xprofile_set_field_visibility_level( $fn_id, $author, 'public' );
			bboss_xprofile_set_field_visibility_level( $ln_id, $author, 'adminsonly' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$guest = bboss_core_get_user_displayname( $author );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $viewer );
			$logged_in = bboss_core_get_user_displayname( $author, $viewer );

			$this->assertSame(
				$first,
				(string) $guest,
				"guest lost the visible first name for {$first}/{$last}"
			);
			$this->assertSame(
				(string) $guest,
				(string) $logged_in,
				"logged-in viewer disagreed with the guest for {$first}/{$last}"
			);
			// Only meaningful where the surname is not itself a substring of the visible first
			// name; for "Lisa"/"Li" the two assertions above already pin the result to exactly the
			// first name, which is the strongest statement available.
			if ( false === stripos( $first, $last ) ) {
				$this->assertStringNotContainsStringIgnoringCase(
					$last,
					(string) $logged_in,
					"hidden surname leaked to a logged-in viewer for {$first}/{$last}"
				);
			}
		}

		$GLOBALS['bboss_bb_default_display_avatar'] = false;
	}

	/**
	 * Losing the Last Name field id must not lose the site-wide format hide.
	 *
	 * bboss_xprofile_lastname_field_id() returns 0 when its option was never written - the getter
	 * defaults to 0 - or when a third-party filter says so, and it is filterable. The
	 * format-level hide was appended to the hidden-field list only when that id was truthy, so
	 * with the id missing the resolver fell through to the stored display_name: under a "First
	 * Name" site format a guest was served the drifted full name, which is the exact scenario
	 * this is about. The surname is not part of the "First Name" or "Nickname" formats at
	 * all, so neither format needs the field id to resolve a name.
	 *
	 * @group bb_name_privacy
	 */
	public function test_missing_last_name_field_id_still_honours_the_format_hide() {
		$format_backup = bboss_get_option( 'bp-display-name-format' );
		$zero          = function () {
			return 0;
		};

		try {
			foreach ( array( 'first_name', 'nickname' ) as $display_format ) {
				bboss_update_option( 'bp-display-name-format', $display_format );

				$author = self::factory()->user->create();
				wp_update_user(
					array(
						'ID'           => $author,
						'first_name'   => 'Peter',
						'last_name'    => 'Zebrastripe',
						// Drifted: the column holds the full name the format is meant to suppress.
						'display_name' => 'Peter Zebrastripe',
					)
				);
				$nickname = 'peternick' . $author;
				update_user_meta( $author, 'nickname', $nickname );
				bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $author, $nickname );
				bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $author, 'Peter' );
				bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $author, 'Zebrastripe' );

				// Now take the field id away, as a site with the option unset would have it.
				add_filter( 'bp_xprofile_lastname_field_id', $zero, 99 );

				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( 0 );
				$guest = bboss_core_get_user_displayname( $author );

				remove_filter( 'bp_xprofile_lastname_field_id', $zero, 99 );

				$this->assertStringNotContainsStringIgnoringCase(
					'zebrastripe',
					(string) $guest,
					"format {$display_format} leaked the surname when the last-name field id was missing"
				);
				$this->assertSame(
					( 'nickname' === $display_format ) ? $nickname : 'Peter',
					(string) $guest,
					"unexpected visible name under format {$display_format}"
				);
			}
		} finally {
			remove_filter( 'bp_xprofile_lastname_field_id', $zero, 99 );
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			bboss_update_option( 'bp-display-name-format', $format_backup );
		}
	}

	/**
	 * Non-Latin scripts resolve the same way Latin ones do.
	 *
	 * Every fixture in this file was Latin, so nothing proved the name assembly was script-agnostic.
	 * A community platform is exactly where CJK, Cyrillic and accented Latin names show up, and the
	 * glued column is the normal case there rather than drift: a CJK display name carries no space
	 * between the family and given name at all, so the old subtraction had to reach inside a single
	 * token to work. Assembling the name from the fields never needs to.
	 *
	 * The trim applied to each field value is Unicode-aware, so the padded row below - a U+00A0 that
	 * PHP's trim() leaves in place - must not reach the assembled name either.
	 *
	 * @group bb_name_privacy
	 */
	public function test_get_user_displayname_handles_non_latin_scripts() {
		$cases = array(
			// First name, hidden last name, stored display_name.
			array( "\xE5\xA4\xAA\xE9\x83\x8E", "\xE7\x94\xB0\xE4\xB8\xAD", "\xE5\xA4\xAA\xE9\x83\x8E \xE7\x94\xB0\xE4\xB8\xAD" ), // Japanese, spaced.
			array( "\xE5\xA4\xAA\xE9\x83\x8E", "\xE7\x94\xB0\xE4\xB8\xAD", "\xE5\xA4\xAA\xE9\x83\x8E\xE7\x94\xB0\xE4\xB8\xAD" ),  // Japanese, glued.
			array( "\xD0\x98\xD0\xB2\xD0\xB0\xD0\xBD", "\xD0\x9F\xD0\xB5\xD1\x82\xD1\x80\xD0\xBE\xD0\xB2", "\xD0\x98\xD0\xB2\xD0\xB0\xD0\xBD \xD0\x9F\xD0\xB5\xD1\x82\xD1\x80\xD0\xBE\xD0\xB2" ), // Cyrillic.
			array( "\xD0\x98\xD0\xB2\xD0\xB0\xD0\xBD", "\xD0\x9F\xD0\xB5\xD1\x82\xD1\x80\xD0\xBE\xD0\xB2", "\xD0\x98\xD0\xB2\xD0\xB0\xD0\xBD\xD0\x9F\xD0\xB5\xD1\x82\xD1\x80\xD0\xBE\xD0\xB2" ),  // Cyrillic, glued.
			array( "Jos\xC3\xA9", "\xC3\x81lvarez", "Jos\xC3\xA9\xC3\x81lvarez" ),                                                // Accented, glued.
			array( "Zo\xC3\xAB", "M\xC3\xBCller", "Zo\xC3\xAB M\xC3\xBCller" ),
			// Padded with U+00A0, which PHP's trim() does not remove.
			array( "\xC2\xA0Zo\xC3\xAB\xC2\xA0", "M\xC3\xBCller", "Zo\xC3\xAB M\xC3\xBCller" ),
		);

		foreach ( $cases as $case ) {
			list( $first, $last, $display ) = $case;
			$expected = preg_replace( '/^[\s\p{Zs}]+|[\s\p{Zs}]+$/u', '', $first );

			$u = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $u,
					'first_name'   => $first,
					'last_name'    => $last,
					'display_name' => $display,
				)
			);
			bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, $first );
			bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, $last );
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'adminsonly' );

			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$actual = (string) bboss_core_get_user_displayname( $u, 0 );

			$this->assertSame( $expected, $actual, "unexpected result for '{$display}'" );
			$this->assertFalse(
				mb_stripos( $actual, $last, 0, 'UTF-8' ),
				"hidden part survived in '{$display}'"
			);
		}
	}


	/**
	 * With every name source blank, the label falls to user_nicename - never to a blank.
	 *
	 * Each strip can consume the whole name, and the nickname can be empty too. The last resort is
	 * user_nicename, which WordPress guarantees for a real user and which cannot carry a hidden
	 * name part. This is also the reason the raw-display_name fallbacks further down the bbPress
	 * author helpers are unreachable: this function never returns an empty string for a valid user.
	 *
	 * @group bb_name_privacy
	 */
	public function test_get_user_displayname_falls_back_to_user_nicename_when_all_else_is_blank() {
		$author = self::factory()->user->create(
			array(
				'user_login'    => 'lastresort',
				'user_nicename' => 'lastresort',
			)
		);

		// The rebuilt name IS the hidden surname and there is no nickname to fall back to.
		update_user_meta( $author, 'nickname', '' );
		bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $author, '' );

		$ln        = (int) bboss_xprofile_lastname_field_id();
		$force     = function () {
			return 'Zebrastripe';
		};
		$hide_ln   = function ( $fields, $user_id, $viewer_id ) use ( $ln, $author ) {
			if ( (int) $user_id === (int) $author ) {
				$fields   = (array) $fields;
				$fields[] = $ln;
				return array_unique( $fields );
			}
			return $fields;
		};
		$ln_data   = function ( $value, $field_id, $user_id ) use ( $ln, $author ) {
			return ( (int) $field_id === $ln && (int) $user_id === (int) $author ) ? 'Zebrastripe' : $value;
		};
		add_filter( 'bp_xprofile_get_member_display_name', $force, 20 );
		add_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_ln, 20, 3 );
		add_filter( 'xprofile_get_field_data', $ln_data, 20, 3 );

		try {
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( 0 );
			$seen = bboss_core_get_user_displayname( $author );

			$this->assertStringNotContainsStringIgnoringCase( 'zebrastripe', (string) $seen );
			$this->assertNotSame( '', trim( (string) $seen ), 'must never resolve to a blank label' );
			$this->assertSame( 'lastresort', (string) $seen );
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			remove_filter( 'bp_xprofile_get_member_display_name', $force, 20 );
			remove_filter( 'bp_xprofile_get_hidden_fields_for_user', $hide_ln, 20 );
			remove_filter( 'xprofile_get_field_data', $ln_data, 20 );
		}
	}

	/**
	 * A moderator passed as the EXPLICIT viewer is still allowed the hidden name.
	 *
	 * The sibling test above pins the opposite direction - an administrator running a personal-data
	 * export must get the DATA SUBJECT's view, not their own. Both matter, and only one was
	 * asserted: with just the negative test, an implementation that stripped the surname
	 * unconditionally would stay green while silently taking capability out of the picture. This
	 * locks the bp_user_can( $viewer_id, 'bp_moderate' ) branch of
	 * bboss_xprofile_get_hidden_field_types_for_user(), which is evaluated against the viewer that was
	 * passed in rather than the acting session - so it must hold whoever is logged in.
	 *
	 * @group bb_name_privacy
	 */
	public function test_moderator_as_explicit_viewer_still_receives_the_full_name() {
		$format_backup = bboss_get_option( 'bp-display-name-format' );

		try {
			bboss_update_option( 'bp-display-name-format', 'first_last_name' );

			$subject = self::factory()->user->create();
			wp_update_user(
				array(
					'ID'           => $subject,
					'first_name'   => 'Alex',
					'last_name'    => 'Quillfeather',
					'display_name' => 'Alex Quillfeather',
				)
			);
			bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $subject, 'Alex' );
			bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $subject, 'Quillfeather' );
			// Hidden from everyone who is not self or a moderator.
			bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $subject, 'adminsonly' );

			$moderator = self::factory()->user->create( array( 'role' => 'administrator' ) );
			$stranger  = self::factory()->user->create();

			// Control: a plain member really is denied it, so the assertions below cannot pass
			// simply because nothing is hidden.
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $stranger );
			$this->assertSame(
				'Alex',
				(string) bboss_core_get_user_displayname( $subject, $stranger ),
				'fixture: a plain member must be denied the surname'
			);

			// The moderator as the explicit viewer - while a plain member is the acting session, so
			// this proves the capability is read off the VIEWER argument, not the current user.
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $stranger );
			$this->assertSame(
				'Alex Quillfeather',
				(string) bboss_core_get_user_displayname( $subject, $moderator ),
				'a moderator passed as the explicit viewer must still receive the full name'
			);

			// And in the ordinary case, where the moderator is also the one logged in.
			$GLOBALS['bboss_bb_default_display_avatar'] = true;
			$this->set_current_user( $moderator );
			$this->assertSame(
				'Alex Quillfeather',
				(string) bboss_core_get_user_displayname( $subject ),
				'a logged-in moderator must still receive the full name'
			);
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			bboss_update_option( 'bp-display-name-format', $format_backup );
		}
	}

	/**
	 * The Display Name Format gate subsumes the "Display Name Fields" Last Name toggle.
	 *
	 * bboss_core_hide_display_name_field() reports only that the Last Name FIELD is switched off
	 * (bp-hide-last-name), and an earlier revision gated the redaction on it - which missed the
	 * far more common case of the field being enabled while the format still excludes the surname.
	 * The resolver now gates on bboss_core_display_name_format() alone. This asserts the two settings
	 * cannot disagree: under "First Name" or "Nickname" the surname is absent whichever way the
	 * toggle is set, and under "First Name & Last Name" a public surname is still shown - so the
	 * broader gate did not become a blanket strip.
	 *
	 * @group bb_name_privacy
	 */
	public function test_display_name_format_gate_subsumes_the_last_name_field_toggle() {
		$format_backup = bboss_get_option( 'bp-display-name-format' );
		$hide_backup   = bboss_get_option( 'bp-hide-last-name' );

		try {
			foreach ( array( 'first_last_name', 'first_name', 'nickname' ) as $display_format ) {
				foreach ( array( 0, 1 ) as $hide_last_name ) {
					bboss_update_option( 'bp-display-name-format', $display_format );
					bboss_update_option( 'bp-hide-last-name', $hide_last_name );

					$u = self::factory()->user->create();
					wp_update_user(
						array(
							'ID'           => $u,
							'first_name'   => 'Peter',
							'last_name'    => 'Zebrastripe',
							'display_name' => 'Peter Zebrastripe',
						)
					);
					$nickname = 'peternick' . $u;
					update_user_meta( $u, 'nickname', $nickname );
					bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $u, $nickname );
					bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $u, 'Peter' );
					bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $u, 'Zebrastripe' );
					// Visibility deliberately PUBLIC: the only thing under test here is the format.
					bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'public' );

					$GLOBALS['bboss_bb_default_display_avatar'] = true;
					$this->set_current_user( 0 );
					$guest = (string) bboss_core_get_user_displayname( $u );

					$expected = 'first_last_name' === $display_format
						? 'Peter Zebrastripe'
						: ( 'nickname' === $display_format ? $nickname : 'Peter' );

					$this->assertSame(
						$expected,
						$guest,
						"format {$display_format} with bp-hide-last-name={$hide_last_name}"
					);
				}
			}
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			bboss_update_option( 'bp-display-name-format', $format_backup );
			bboss_update_option( 'bp-hide-last-name', $hide_backup );
		}
	}

	/**
	 * bboss_core_guest_viewer_id() must resolve a name exactly as a real logged-out request does.
	 *
	 * Emails addressed to a plain email address (member invitations) are composed inside the
	 * inviter's own session, where the request viewer is the inviter and every visibility check
	 * passes. A viewer id of 0 cannot express "no member is watching" - every layer replaces it with
	 * the request's viewer - so the sentinel is the only way to pin the resolution to the public
	 * view. Asserted against the real logged-out result for every display format so the two cannot
	 * drift apart.
	 *
	 * @group bb_name_privacy
	 */
	public function test_guest_viewer_sentinel_matches_a_real_logged_out_request() {
		$ln     = (int) bboss_xprofile_lastname_field_id();
		$format = bboss_get_option( 'bp-display-name-format' );

		try {
			foreach ( array( 'first_last_name', 'first_name', 'nickname' ) as $display_format ) {
				bboss_update_option( 'bp-display-name-format', $display_format );

				foreach ( array( 'public', 'loggedin', 'friends', 'adminsonly' ) as $level ) {
					// A fresh author per combination. xprofile_filter_get_user_display_name() memoizes
					// per (user, viewer) for the request and is not invalidated by a visibility write,
					// so reusing one user here would assert against the first combination's answer for
					// all twelve. A real request never re-points a member's visibility mid-flight.
					$author = self::factory()->user->create();
					wp_update_user(
						array(
							'ID'           => $author,
							'first_name'   => 'Peter',
							'last_name'    => 'Zebrastripe',
							'display_name' => 'Peter Zebrastripe',
						)
					);
					// Keep the two nickname sources in step. The guest path reads the `nickname`
					// usermeta while the logged-in path reads the Nickname xprofile field; the site
					// keeps them synced, and setting only one would make this assert a fixture skew
					// rather than the sentinel's behaviour.
					$nickname = 'peternick' . $author;
					update_user_meta( $author, 'nickname', $nickname );
					bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $author, $nickname );
					bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $author, 'Peter' );
					bboss_xprofile_set_field_data( $ln, $author, 'Zebrastripe' );
					bboss_xprofile_set_field_visibility_level( $ln, $author, $level );

					// The reference: what an anonymous visitor actually gets.
					$GLOBALS['bboss_bb_default_display_avatar'] = true;
					$this->set_current_user( 0 );
					$anonymous = bboss_core_get_user_displayname( $author );

					// The same question asked while the profile owner is the one logged in - the
					// invitation case. Without the sentinel this returns the self view, in full.
					$GLOBALS['bboss_bb_default_display_avatar'] = true;
					$this->set_current_user( $author );
					$self = bboss_core_get_user_displayname( $author );

					$GLOBALS['bboss_bb_default_display_avatar'] = true;
					$sentinel = bboss_core_get_user_displayname( $author, bboss_core_guest_viewer_id() );

					$this->assertSame(
						(string) $anonymous,
						(string) $sentinel,
						"sentinel diverged from a real logged-out request ({$display_format}/{$level})"
					);

					if ( 'first_last_name' === $display_format && 'public' !== $level ) {
						// The case that makes the sentinel necessary: the owner sees the surname,
						// an outsider must not.
						$this->assertStringContainsStringIgnoringCase( 'zebrastripe', (string) $self );
						$this->assertStringNotContainsStringIgnoringCase(
							'zebrastripe',
							(string) $sentinel,
							"sentinel leaked the hidden surname ({$display_format}/{$level})"
						);
					}
				}
			}
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			bboss_update_option( 'bp-display-name-format', $format );
		}
	}

	/**
	 * WordPress core publishes a member's name on surfaces BuddyBoss never renders: the author
	 * archive title and its feed (wp_get_document_title() reads get_queried_object()->display_name
	 * with no filter of its own), the feed autodiscovery link and `the_author()` (which read the
	 * raw column through get_the_author_meta()/$authordata), and the `wp/v2/users` route. All of
	 * them must show the same name the community does - and must leave it alone when nothing is
	 * hidden, so a site that redacts nothing keeps core's own output byte for byte.
	 *
	 * @group bb_name_privacy
	 * @group bb_core_author_surfaces
	 */
	public function test_wordpress_core_author_surfaces_honour_name_visibility() {
		$author = $this->create_member_with_hidden_last_name();
		$viewer = self::factory()->user->create();

		$authordata_backup = isset( $GLOBALS['authordata'] ) ? $GLOBALS['authordata'] : null;

		// Stand the main query up as an author archive rather than routing a request through
		// go_to(): re-running `init` in this process re-registers the Platform blocks and the
		// harness reports that as incorrect usage, which would make this test fail for a reason
		// that has nothing to do with names.
		$query_backup                       = $GLOBALS['wp_query'];
		$GLOBALS['wp_query']                = new WP_Query();
		$GLOBALS['wp_query']->is_author     = true;
		$GLOBALS['wp_query']->is_archive    = true;
		$GLOBALS['wp_query']->queried_object    = get_userdata( $author );
		$GLOBALS['wp_query']->queried_object_id = $author;

		try {
			// --- A guest: every surface shows the redacted name. ---
			$this->set_current_user( 0 );

			$this->assertSame( 'Alex', bboss_core_get_redacted_core_author_name( $author ) );
			$this->assertSame( 'Alex', get_the_author_meta( 'display_name', $author ) );

			$GLOBALS['authordata'] = get_userdata( $author );
			$this->assertSame( 'Alex', get_the_author() );

			$this->assertTrue( is_author(), 'Fixture: the author archive must actually be the queried object.' );
			$this->assertStringNotContainsString( 'Quillfeather', wp_get_document_title() );
			$this->assertStringContainsString( 'Alex', wp_get_document_title() );

			$response = new WP_REST_Response( array( 'id' => $author, 'name' => 'Alex Quillfeather' ) );
			$response = bboss_core_filter_rest_prepare_user( $response, get_userdata( $author ) );
			$this->assertSame( 'Alex', $response->get_data()['name'] );

			// --- The opt-out filter hands the surfaces back to WordPress unchanged. ---
			add_filter( 'bb_core_redact_core_author_name', '__return_false' );
			$this->assertSame( 'Alex Quillfeather', get_the_author_meta( 'display_name', $author ) );
			remove_filter( 'bb_core_redact_core_author_name', '__return_false' );

			// --- A member who may see the surname: core output is left exactly as it was. ---
			$this->set_current_user( $viewer );
			$this->assertNull(
				bboss_core_get_redacted_core_author_name( $author ),
				'Nothing is hidden from this viewer, so core output must not be touched at all.'
			);
			$this->assertSame( 'Alex Quillfeather', get_the_author_meta( 'display_name', $author ) );

			$GLOBALS['authordata'] = get_userdata( $author );
			$this->assertSame( 'Alex Quillfeather', get_the_author() );

			// --- And the resolution itself still reads the STORED column, not its own output. ---
			// Without the re-entrancy marker bp_core_get_user_displayname() would be handed the
			// name redacted for the CURRENT request's viewer instead of the column, and would
			// answer for the wrong viewer whenever one is passed explicitly.
			$this->set_current_user( 0 );
			$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $author, $viewer ) );
			$this->assertFalse( bboss_core_is_resolving_user_displayname(), 'The marker must not stay raised.' );
		} finally {
			if ( null === $authordata_backup ) {
				unset( $GLOBALS['authordata'] );
			} else {
				$GLOBALS['authordata'] = $authordata_backup;
			}
			$GLOBALS['wp_query'] = $query_backup;
		}
	}

	/**
	 * Create a member whose Last Name is withheld from every viewer except a moderator.
	 *
	 * The 'loggedin' fixture the rest of this class uses cannot exercise the wp-admin exemption:
	 * the only viewer who can reach an admin screen is logged in, and nothing is hidden from them
	 * at that level, so the function returns null whatever the exemption decides.
	 *
	 * @return int User ID.
	 */
	protected function create_member_with_adminsonly_last_name() {
		$u = self::factory()->user->create();

		wp_update_user(
			array(
				'ID'           => $u,
				'first_name'   => 'Alex',
				'last_name'    => 'Quillfeather',
				'display_name' => 'Alex Quillfeather',
			)
		);

		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $u, 'adminsonly' );

		$GLOBALS['bboss_bb_default_display_avatar'] = true;

		return $u;
	}

	/**
	 * The wp-admin exemption from the core-author redaction needs BOTH of its conditions.
	 *
	 * wp-admin is left alone on purpose - it renders names core's own way and user management needs
	 * the canonical column - but admin-ajax.php serves the front end as well and is_admin() reports
	 * true on it. Following is_admin() alone therefore hands the raw column to every front-end AJAX
	 * response, and this community renders most of its front end through admin-ajax.php. Following
	 * the capability alone is the same defect moved: a member holding `list_users` would read one
	 * name on a page and another in the AJAX call that page fires.
	 *
	 * The fixture is a SUBSCRIBER granted `list_users`, because an administrator is invariant here -
	 * bboss_bypass_name_privacy_for_admin() exempts them from name privacy before this decision is
	 * reached, so every row would read null and prove nothing.
	 *
	 * Each row uses its own author: the answer is memoised per member, viewer and format, so reusing
	 * one member would serve later rows from the first row's memo.
	 *
	 * @group bb_name_privacy
	 * @group bb_core_author_surfaces
	 */
	public function test_admin_exemption_requires_both_a_wp_admin_request_and_the_capability() {
		$viewer = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$plain  = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$privileged = new WP_User( $viewer );
		$privileged->add_cap( 'list_users' );

		$screen_backup      = isset( $GLOBALS['current_screen'] ) ? $GLOBALS['current_screen'] : null;
		$referer_backup     = isset( $_REQUEST['_wp_http_referer'] ) ? $_REQUEST['_wp_http_referer'] : null;
		$request_uri_backup = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : null;

		$_SERVER['REQUEST_URI'] = '/wp-admin/admin-ajax.php';

		// screen, AJAX, referer, viewer, expected answer.
		$rows = array(
			'front-end page load'                 => array( 'front', false, null, $viewer, 'Alex' ),
			'wp-admin page load'                  => array( 'dashboard', false, null, $viewer, null ),
			'admin-ajax fired from wp-admin'      => array( 'dashboard', true, admin_url( 'users.php' ), $viewer, null ),
			'admin-ajax fired from the front end' => array( 'dashboard', true, home_url( '/members/alex/' ), $viewer, 'Alex' ),
			'admin-ajax with no referer'          => array( 'dashboard', true, null, $viewer, 'Alex' ),
			'admin-ajax with a foreign referer'   => array( 'dashboard', true, 'https://not-this-site.example.net/wp-admin/users.php', $viewer, 'Alex' ),
			'admin-ajax without list_users'       => array( 'dashboard', true, admin_url( 'users.php' ), $plain, 'Alex' ),
		);

		try {
			foreach ( $rows as $label => $row ) {
				list( $screen, $doing_ajax, $referer, $row_viewer, $expected ) = $row;

				$author = $this->create_member_with_adminsonly_last_name();

				$this->set_current_user( $row_viewer );
				set_current_screen( $screen );

				if ( null === $referer ) {
					unset( $_REQUEST['_wp_http_referer'] );
				} else {
					$_REQUEST['_wp_http_referer'] = $referer;
				}

				if ( $doing_ajax ) {
					add_filter( 'wp_doing_ajax', '__return_true' );
				}

				// Fixture: the row really is in the admin/AJAX state it is named for, so a row that
				// passes cannot be passing because the staging did not take.
				$this->assertSame( 'front' !== $screen, is_admin(), "Fixture: is_admin() is wrong for '{$label}'." );
				$this->assertSame( $doing_ajax, wp_doing_ajax(), "Fixture: wp_doing_ajax() is wrong for '{$label}'." );

				$answer = bboss_core_get_redacted_core_author_name( $author );

				if ( $doing_ajax ) {
					remove_filter( 'wp_doing_ajax', '__return_true' );
				}

				$this->assertSame( $expected, $answer, "The wp-admin exemption decided '{$label}' wrongly." );

				if ( null !== $expected ) {
					$this->assertStringNotContainsStringIgnoringCase(
						'Quillfeather',
						(string) $answer,
						"The withheld surname was served on '{$label}'."
					);
				}
			}
		} finally {
			remove_filter( 'wp_doing_ajax', '__return_true' );

			if ( null === $referer_backup ) {
				unset( $_REQUEST['_wp_http_referer'] );
			} else {
				$_REQUEST['_wp_http_referer'] = $referer_backup;
			}

			if ( null === $request_uri_backup ) {
				unset( $_SERVER['REQUEST_URI'] );
			} else {
				$_SERVER['REQUEST_URI'] = $request_uri_backup;
			}

			if ( null === $screen_backup ) {
				unset( $GLOBALS['current_screen'] );
			} else {
				$GLOBALS['current_screen'] = $screen_backup;
			}
		}
	}

	/**
	 * The guest sentinel is a non-existent user ID, so every listener on the hidden-level filters
	 * has to survive it. Platform's own listener did not: get_userdata( -1 ) is false, reading
	 * ->roles off it is null, and in_array( 'administrator', null, true ) is a PHP 8 TypeError.
	 *
	 * The empty-viewer branch is asserted in the same place because it used to return array() - no
	 * hidden levels at all - which is the wrong direction for a privacy filter: "we could not
	 * establish who is looking" has to mean hide, not show everything.
	 *
	 * @group bb_name_privacy
	 */
	public function test_admin_name_privacy_bypass_survives_a_non_member_viewer() {
		if ( ! function_exists( 'bboss_bypass_name_privacy_for_admin' ) ) {
			$this->markTestSkipped( 'The Messages component is not loaded in this configuration.' );
		}

		$levels = array( 'friends', 'loggedin', 'adminsonly' );
		$member = self::factory()->user->create();
		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );

		// A deleted or never-existing account, and the explicit guest sentinel.
		$ghost = self::factory()->user->create();
		wp_delete_user( $ghost );

		foreach ( array( bboss_core_guest_viewer_id(), 0, $ghost ) as $viewer ) {
			$this->assertSame(
				$levels,
				bboss_bypass_name_privacy_for_admin( $levels, $member, $viewer ),
				"viewer {$viewer} cleared the hidden levels without being an administrator"
			);
		}

		// A real member is not an administrator either.
		$this->assertSame( $levels, bboss_bypass_name_privacy_for_admin( $levels, $member, $member ) );

		// ... and the bypass still does what it exists for.
		$this->assertSame( array(), bboss_bypass_name_privacy_for_admin( $levels, $member, $admin ) );
	}

	/**
	 * The invitation message on the PUBLIC registration page must name the inviter as a stranger
	 * sees them.
	 *
	 * bboss_invites_member_invite_register_screen_message() runs on bp_before_register_page and
	 * prints "You've been invited to join the site by: X" to whoever opens the invitation link.
	 * The audience is by definition not a member yet, but the name was resolved with the default
	 * viewer - the current request - so an admin previewing the page, or the inviter opening their
	 * own link, put name parts the site hides from everyone else into a page served to a stranger.
	 *
	 * bboss_get_member_invites_wildcard_replace() in the same file already pins the invitation EMAIL
	 * to bboss_core_guest_viewer_id() for exactly this reason; this asserts the register screen gives
	 * the same answer. The positive assertion is the point of the test as much as the negative one:
	 * without it the test would pass just as well if the message never rendered at all.
	 *
	 * @group bb_name_privacy
	 */
	public function test_register_screen_invite_message_names_the_inviter_as_a_guest_sees_them() {
		$invites_was_active = bboss_is_active( 'invites' );
		bboss()->active_components['invites'] = '1';

		if ( ! post_type_exists( bboss_get_invite_post_type() ) ) {
			register_post_type( bboss_get_invite_post_type(), array( 'public' => false ) );
		}

		$inviter = self::factory()->user->create();
		wp_update_user(
			array(
				'ID'           => $inviter,
				'first_name'   => 'Peter',
				'last_name'    => 'Zebrastripe',
				'display_name' => 'Peter Zebrastripe',
			)
		);
		$nickname = 'peternick' . $inviter;
		update_user_meta( $inviter, 'nickname', $nickname );
		bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $inviter, $nickname );
		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $inviter, 'Peter' );
		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $inviter, 'Zebrastripe' );
		bboss_xprofile_set_field_visibility_level( bboss_xprofile_lastname_field_id(), $inviter, 'adminsonly' );

		$invitee_email = 'invitee' . $inviter . '@example.com';
		$invite_id     = self::factory()->post->create(
			array(
				'post_type'   => bboss_get_invite_post_type(),
				'post_status' => 'publish',
				'post_author' => $inviter,
				'post_title'  => 'Invite',
			)
		);
		update_post_meta( $invite_id, '_bp_invitee_email', $invitee_email );

		// The viewer who can see the most: an administrator, which is who previews a registration
		// page. The inviter's own session is the other half of the same problem. Created before the
		// request globals below are faked so nothing in user creation runs against them.
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );

		// bp_invites_member_invite_invitation_page() is the screen's own gate and is filterable, so
		// the test does not have to fake a register-page request to reach the message.
		$on_invite_page = '__return_true';
		add_filter( 'invite_anyone_is_accept_invitation_page', $on_invite_page );

		$get_backup          = $_GET;
		$_GET['bp-invites']  = 'accept-member-invitation';
		$_GET['email']       = $invitee_email;
		$signup_backup       = isset( bboss()->signup ) ? bboss()->signup : null;
		bboss()->signup = new stdClass();
		bboss()->signup->step = 'request-details';

		try {
			foreach ( array( 'admin' => $admin, 'inviter' => $inviter ) as $label => $viewer ) {
				$GLOBALS['bboss_bb_default_display_avatar'] = true;
				$this->set_current_user( $viewer );

				ob_start();
				bboss_invites_member_invite_register_screen_message();
				$output = ob_get_clean();
				wp_reset_postdata();

				$this->assertStringContainsString(
					'Peter',
					$output,
					"the invitation message did not render for the {$label} viewer"
				);
				$this->assertStringNotContainsStringIgnoringCase(
					'zebrastripe',
					$output,
					"the inviter's hidden surname was printed on the public register page for the {$label} viewer"
				);
			}
		} finally {
			$GLOBALS['bboss_bb_default_display_avatar'] = false;
			remove_filter( 'invite_anyone_is_accept_invitation_page', $on_invite_page );
			$_GET = $get_backup;

			if ( null === $signup_backup ) {
				unset( bboss()->signup );
			} else {
				bboss()->signup = $signup_backup;
			}

			if ( ! $invites_was_active ) {
				unset( bboss()->active_components['invites'] );
			}
		}
	}

	/**
	 * An email body rendered without a usable `receiver-user.id` token must resolve member names
	 * for the PUBLIC viewer, never for whoever's request is sending the mail.
	 *
	 * Every token callback in BBoss_Email_Tokens runs once per recipient, but inside the request of
	 * whoever triggered the send - usually the author, who is never denied any part of their own
	 * name. Passing 0 as the viewer means "resolve the viewer from the current request", which is
	 * that sender's session, so a token set carrying no recipient would render the SENDER'S view of
	 * a name into a stranger's inbox. bb_get_receiver_user_id() answers bboss_core_guest_viewer_id()
	 * instead, and a recipient token that is present but empty is the same absence.
	 *
	 * No bundled fan-out omits the token today - each one sets it from a recipient row - so the
	 * token sets here are constructed, as a caller composing an email of its own produces them.
	 *
	 * @group bb_name_privacy
	 */
	public function test_email_receiver_viewer_falls_back_to_the_guest_viewer() {
		$author = $this->create_member_with_hidden_last_name();
		$sender = self::factory()->user->create();

		// The request belongs to the sender: a logged-in member, who may see the hidden surname.
		$this->set_current_user( $sender );
		$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $author, 0 ) );

		$method = new ReflectionMethod( 'BBoss_Email_Tokens', 'bb_get_receiver_user_id' );
		$method->setAccessible( true );

		// Built without the constructor: it registers the live email filters, which this has no use
		// for and must not leave behind.
		$reflection   = new ReflectionClass( 'BBoss_Email_Tokens' );
		$email_tokens = $reflection->newInstanceWithoutConstructor();

		$no_recipient = array(
			'absent' => array(),
			'zero'   => array( 'receiver-user.id' => 0 ),
			'empty'  => array( 'receiver-user.id' => '' ),
		);

		foreach ( $no_recipient as $label => $token_set ) {
			$viewer = (int) $method->invoke( $email_tokens, $token_set );

			$this->assertSame(
				bboss_core_guest_viewer_id(),
				$viewer,
				"a {$label} recipient token resolved a viewer other than the guest"
			);
			$this->assertSame(
				'Alex',
				bboss_core_get_user_displayname( $author, $viewer ),
				"a {$label} recipient token rendered the sender's view of the name"
			);
		}

		// A real recipient is still resolved as themselves, and still sees what a member may see.
		$this->assertSame( $sender, (int) $method->invoke( $email_tokens, array( 'receiver-user.id' => $sender ) ) );
		$this->assertSame( 'Alex Quillfeather', bboss_core_get_user_displayname( $author, $sender ) );
	}
	/**
	 * The SAME email block, rendered for two recipients, must carry a different name in each.
	 *
	 * This is the fan-out itself - TC-138 and TC-139 - and it was the ticket's largest untested
	 * area: the existing coverage proves bb_get_receiver_user_id() RESOLVES a recipient, not that
	 * the rendered body actually differs per recipient. Those are different claims, and only the
	 * second one is the feature.
	 *
	 * BBoss_Email_Tokens::token__group_card() is the surface with the sharpest edge: it writes the
	 * member name into an `<img alt="">`, which renders invisibly and so survives every visual
	 * check, while still being readable by a mail client and by anyone the mail is forwarded to.
	 *
	 * Asserted in both directions on purpose. A redactor that blanked every name would satisfy the
	 * denied recipient and fail the community: the entitled recipient must still receive the
	 * surname they are allowed to see.
	 *
	 * @group bb_activity_name_privacy
	 */
	public function test_email_group_card_resolves_the_member_name_per_recipient() {
		if ( ! class_exists( 'BBoss_Email_Tokens' ) || ! bboss_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'BP_Email_Tokens or the groups component is unavailable.' );
		}

		// adminsonly, not loggedin: a plain logged-in member is a PERMITTED viewer of a
		// `loggedin`-hidden field, so with that helper the "denied" recipient would not be denied
		// anything and the test could not fail.
		$member    = $this->create_member_with_adminsonly_last_name();
		$denied    = self::factory()->user->create();
		$entitled  = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $member,
				'status'     => 'public',
			)
		);
		bboss_groups_join_group( $group_id, $member );

		// The avatar strip in token__group_card() is built from the GROUP ACTIVITY table, not the
		// member list, so a group with members but no activity renders an empty strip and the alt
		// assertions below would prove nothing.
		if ( bboss_is_active( 'activity' ) && function_exists( 'bboss_groups_post_update' ) ) {
			bboss_groups_post_update(
				array(
					'user_id'  => $member,
					'group_id' => $group_id,
					'content'  => 'PROD-9896 fan-out fixture',
				)
			);
		}

		$tokens_class = new BBoss_Email_Tokens();
		$email        = new BBoss_Email( 'groups-invitation' );

		$render = function ( $receiver_id ) use ( $tokens_class, $email, $group_id ) {
			// Only `group.id` - the shape the bundled fan-outs pass. Supplying the `group` object
			// instead leaves $group_id undefined inside token__group_card()'s cover-image branch;
			// that is pre-existing (identical on `release`) and belongs to its own ticket, not here.
			$tokens = array(
				'group.id'         => $group_id,
				'receiver-user.id' => $receiver_id,
			);

			ob_start();
			$returned = $tokens_class->token__group_card( $email, array(), $tokens );
			$buffered = ob_get_clean();

			return is_string( $returned ) && '' !== $returned ? $returned : $buffered;
		};

		$for_denied   = $render( $denied );
		$for_entitled = $render( $entitled );

		$this->assertNotEmpty( $for_denied, 'Fixture: the group card rendered nothing, so nothing below is meaningful.' );

		$this->assertStringNotContainsString(
			'Quillfeather',
			$for_denied,
			'The email body carried a surname the recipient is not allowed to see.'
		);
		$this->assertStringContainsString(
			'Alex',
			$for_denied,
			'The denied recipient should still get the visible part of the name, not a blank.'
		);

		// The over-redaction guard: without this, blanking every name would pass the assertion above.
		$this->assertStringContainsString(
			'Quillfeather',
			$for_entitled,
			'An administrator is entitled to the surname and was short-changed.'
		);

		// And specifically in the alt attribute, which is where the name is invisible to a reviewer.
		preg_match_all( '/alt=["\']([^"\']+)["\']/', $for_denied, $denied_alts );
		preg_match_all( '/alt=["\']([^"\']+)["\']/', $for_entitled, $entitled_alts );

		$this->assertNotEmpty( $denied_alts[1], 'Fixture: no alt attribute was rendered, so the alt assertions prove nothing.' );
		$this->assertNotContains( 'Alex Quillfeather', $denied_alts[1], 'The avatar alt text leaked the withheld surname.' );
		$this->assertContains( 'Alex Quillfeather', $entitled_alts[1], 'The entitled recipient lost the surname in the avatar alt text.' );
	}

}
