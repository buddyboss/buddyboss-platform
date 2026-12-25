<?php

/**
 * Profile Completion widget labels.
 *
 * The progress array is cached per user (bp_profile_completion_widgets) without a language,
 * so labels must be translated when the widget data is formatted, not when progress is built.
 *
 * @group xprofile
 * @group profile-completion
 */
class BP_Tests_XProfile_Profile_Completion extends BP_UnitTestCase {

	/**
	 * Label prefix applied by the fake translation filters.
	 *
	 * @var string
	 */
	protected $prefix = '';

	public function tearDown(): void {
		remove_filter( 'bp_get_the_profile_group_name', array( $this, 'translate_group_name' ) );
		remove_filter( 'gettext', array( $this, 'translate_text' ), 10 );
		parent::tearDown();
	}

	public function translate_group_name( $name ) {
		return $this->prefix . $name;
	}

	public function translate_text( $translation, $text, $domain ) {
		if ( 'buddyboss' === $domain && in_array( $text, array( 'Profile Photo', 'Cover Photo' ), true ) ) {
			return $this->prefix . $text;
		}

		return $translation;
	}

	/**
	 * The progress array (what gets cached) keeps the raw group name.
	 */
	public function test_user_progress_keeps_raw_group_name() {
		$u = self::factory()->user->create();
		$g = self::factory()->xprofile_group->create( array( 'name' => 'Details' ) );
		self::factory()->xprofile_field->create(
			array(
				'field_group_id' => $g,
				'type'           => 'textbox',
			)
		);
		self::set_current_user( $u );

		$this->prefix = 'FR ';
		add_filter( 'bp_get_the_profile_group_name', array( $this, 'translate_group_name' ) );

		$progress = bp_xprofile_get_user_progress( array( $g ), array() );

		$this->assertSame( 'Details', $progress['groups'][ $g ]['group_name'] );
	}

	/**
	 * Group labels are filtered at format time, in the language of the current request.
	 */
	public function test_formatted_group_label_follows_current_filter() {
		$progress = array(
			'groups'           => array(
				7 => array(
					'group_name'             => 'Details',
					'group_total_fields'     => 2,
					'group_completed_fields' => 1,
				),
			),
			'total_fields'     => 2,
			'completed_fields' => 1,
		);

		add_filter( 'bp_get_the_profile_group_name', array( $this, 'translate_group_name' ) );

		$this->prefix = 'FR ';
		$formatted    = bp_xprofile_get_user_progress_formatted( $progress );
		$this->assertSame( 'FR Details', $formatted['groups'][0]['label'] );

		// Same cached array, different request language.
		$this->prefix = 'IT ';
		$formatted    = bp_xprofile_get_user_progress_formatted( $progress );
		$this->assertSame( 'IT Details', $formatted['groups'][0]['label'] );
	}

	/**
	 * Photo labels ignore the name stored in the cache and use the current translation.
	 */
	public function test_formatted_photo_labels_ignore_cached_name() {
		$progress = array(
			'photo_type'       => array(
				'profile_photo' => array(
					'is_uploaded' => 0,
					'name'        => 'Photo de profil',
				),
				'cover_photo'   => array(
					'is_uploaded' => 1,
					'name'        => 'Photo de couverture',
				),
			),
			'total_fields'     => 2,
			'completed_fields' => 1,
		);

		$this->prefix = 'IT ';
		add_filter( 'gettext', array( $this, 'translate_text' ), 10, 3 );

		$formatted = bp_xprofile_get_user_progress_formatted( $progress );

		$this->assertSame( 'IT Profile Photo', $formatted['groups'][0]['label'] );
		$this->assertSame( 'IT Cover Photo', $formatted['groups'][1]['label'] );
	}

	/**
	 * Save marked profile completion data for a member, so a test can tell if it was kept.
	 *
	 * @param int $user_id Member ID.
	 *
	 * @return array Saved data.
	 */
	protected function save_marked_progress( $user_id ) {
		$data = array(
			'total_fields'     => 9,
			'completed_fields' => 4,
			'marker'           => 'member-' . $user_id,
		);
		bp_update_user_meta( $user_id, 'bp_profile_completion_widgets', $data );

		return $data;
	}

	/**
	 * A WPML language switch keeps the saved data of every member.
	 */
	public function test_wpml_language_switch_keeps_saved_progress_of_all_members() {
		// Only loaded by the plugin when WPML is active.
		require_once buddypress()->compatibility_dir . '/class-bb-wpml-helpers.php';
		BB_WPML_Helpers::instance()->compatibility_init();

		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$d1 = $this->save_marked_progress( $u1 );
		$d2 = $this->save_marked_progress( $u2 );

		do_action( 'wpml_language_has_switched', 'fr', 'en' );

		$this->assertSame( $d1, bp_get_user_meta( $u1, 'bp_profile_completion_widgets', true ) );
		$this->assertSame( $d2, bp_get_user_meta( $u2, 'bp_profile_completion_widgets', true ) );
	}

	/**
	 * Viewing the widget in another language serves the saved data without rebuilding it.
	 */
	public function test_view_in_another_language_does_not_rebuild_progress() {
		$u = self::factory()->user->create();
		self::set_current_user( $u );
		bp_core_xprofile_update_profile_completion_user_progress();

		$builds = 0;
		add_filter(
			'xprofile_pc_user_progress',
			function ( $progress ) use ( &$builds ) {
				$builds++;
				return $progress;
			}
		);
		add_filter(
			'determine_locale',
			function () {
				return 'fr_FR';
			}
		);

		bp_xprofile_get_selected_options_user_progress(
			array(
				'profile_groups'     => array(),
				'profile_photo_type' => array( 'profile_photo', 'cover_photo' ),
			)
		);

		$this->assertSame( 0, $builds );
	}

	/**
	 * Saving another member's profile must not store the editor's progress for that member.
	 */
	public function test_saving_another_member_clears_their_progress_only() {
		$editor = self::factory()->user->create();
		$member = self::factory()->user->create();
		$other  = self::factory()->user->create();
		$this->save_marked_progress( $member );
		$kept = $this->save_marked_progress( $other );

		self::set_current_user( $editor );
		bp_core_xprofile_update_profile_completion_user_progress( $member );

		$this->assertSame( '', bp_get_user_meta( $member, 'bp_profile_completion_widgets', true ) );
		$this->assertSame( $kept, bp_get_user_meta( $other, 'bp_profile_completion_widgets', true ) );
	}

	/**
	 * Saving your own profile refreshes your data at once, for an integer or a string ID.
	 */
	public function test_saving_own_profile_refreshes_progress() {
		$u = self::factory()->user->create();
		self::set_current_user( $u );

		foreach ( array( $u, (string) $u ) as $user_id ) {
			$this->save_marked_progress( $u );
			bp_core_xprofile_update_profile_completion_user_progress( $user_id );

			$saved = bp_get_user_meta( $u, 'bp_profile_completion_widgets', true );
			$this->assertIsArray( $saved );
			$this->assertArrayNotHasKey( 'marker', $saved );
			$this->assertArrayHasKey( 'total_fields', $saved );

			// The saved data keeps its shape: no language or other extra key that would make reads rebuild it.
			$this->assertArrayNotHasKey( 'locale', $saved );
			$this->assertSame( array(), array_diff( array_keys( $saved ), array( 'photo_type', 'groups', 'total_fields', 'completed_fields' ) ) );
		}
	}

	/**
	 * Display name options decide which name fields count, so saving them clears the data.
	 *
	 * @dataProvider data_display_name_options
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Value before the change.
	 * @param mixed  $new_value Value after the change.
	 */
	public function test_display_name_option_change_clears_progress( $option, $old_value, $new_value ) {
		$u = self::factory()->user->create();

		// The first save of an option adds it.
		delete_option( $option );
		$this->save_marked_progress( $u );
		update_option( $option, $old_value );
		$this->assertSame( '', bp_get_user_meta( $u, 'bp_profile_completion_widgets', true ), 'First save did not clear the data.' );

		$this->save_marked_progress( $u );
		update_option( $option, $new_value );
		$this->assertSame( '', bp_get_user_meta( $u, 'bp_profile_completion_widgets', true ), 'Change did not clear the data.' );
	}

	/**
	 * On a large site an option change clears one batch at once and leaves the rest to the background queue.
	 */
	public function test_display_name_option_change_queues_the_rest_on_a_large_site() {
		global $wpdb;

		update_option( 'bp-hide-last-name', 1 );
		bp_core_xprofile_clear_all_user_progress_cache();
		$this->get_clear_jobs( true );

		$rows = array();
		for ( $i = 1; $i <= 1001; $i++ ) {
			$rows[] = '(' . ( 900000 + $i ) . ", 'bp_profile_completion_widgets', 'x')";
		}
		$wpdb->query( "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) VALUES " . implode( ',', $rows ) ); // phpcs:ignore
		$count = "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'bp_profile_completion_widgets'";

		update_option( 'bp-hide-last-name', 0 );
		$this->assertSame( 1, (int) $wpdb->get_var( $count ) ); // phpcs:ignore

		$jobs = $this->get_clear_jobs( true );
		$this->assertCount( 1, $jobs );
		call_user_func_array( $jobs[0]['callback'], $jobs[0]['args'] );
		$this->assertSame( 0, (int) $wpdb->get_var( $count ) ); // phpcs:ignore
		$this->assertCount( 0, $this->get_clear_jobs() );
	}

	/**
	 * Changing several display name options in one request clears the rows once and queues one chain.
	 * A row saved between two changes is still cleared by the later change.
	 */
	public function test_several_display_name_option_changes_queue_one_chain() {
		global $wpdb;

		update_option( 'bp-hide-last-name', 1 );
		update_option( 'bp-hide-nickname-first-name', 1 );
		update_option( 'bp-hide-nickname-last-name', 1 );
		bp_core_xprofile_clear_all_user_progress_cache();
		$this->get_clear_jobs( true );

		// More than two batches, so a second walk from the start would clear a batch and queue its own chain.
		$rows = array();
		for ( $i = 1; $i <= 2500; $i++ ) {
			$rows[] = '(' . ( 910000 + $i ) . ", 'bp_profile_completion_widgets', 'x')";
		}
		$wpdb->query( "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) VALUES " . implode( ',', $rows ) ); // phpcs:ignore
		$count = "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'bp_profile_completion_widgets'";

		update_option( 'bp-hide-last-name', 0 );
		$this->assertSame( 1500, (int) $wpdb->get_var( $count ) ); // phpcs:ignore

		// Saved after the first change, so the next change must clear it.
		$u = self::factory()->user->create();
		$this->save_marked_progress( $u );

		update_option( 'bp-hide-nickname-first-name', 0 );
		update_option( 'bp-hide-nickname-last-name', 0 );
		$this->assertSame( '', bp_get_user_meta( $u, 'bp_profile_completion_widgets', true ) );
		$this->assertSame( 1500, (int) $wpdb->get_var( $count ) ); // phpcs:ignore

		$jobs = $this->get_clear_jobs( true );
		$this->assertCount( 1, $jobs );

		// The one chain clears the rest and ends.
		for ( $run = 0; $jobs && $run < 5; $run++ ) {
			call_user_func_array( $jobs[0]['callback'], $jobs[0]['args'] );
			$jobs = $this->get_clear_jobs( true );
		}
		$this->assertSame( 0, (int) $wpdb->get_var( $count ) ); // phpcs:ignore
		$this->assertCount( 0, $jobs );
	}

	/**
	 * Get the queued jobs that clear profile completion data.
	 *
	 * @param bool $remove Whether to remove them from the queue.
	 *
	 * @return array Jobs with `callback` and `args`.
	 */
	protected function get_clear_jobs( $remove = false ) {
		global $wpdb, $bb_background_updater;

		$table = $bb_background_updater::$table_name;
		$jobs  = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s ORDER BY id", 'bb_clear_profile_completion_data' ) ); // phpcs:ignore
		if ( $remove ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE `group` = %s", 'bb_clear_profile_completion_data' ) ); // phpcs:ignore
		}

		return array_map( 'maybe_unserialize', $jobs );
	}

	/**
	 * Updating from an earlier version queues one job, and the job clears the saved data of all members.
	 *
	 * @dataProvider data_db_versions
	 *
	 * @param int  $from   Stored db version before the update.
	 * @param bool $queued Whether the update queues the job.
	 */
	public function test_update_queues_clearing_of_saved_progress( $from, $queued ) {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$d1 = $this->save_marked_progress( $u1 );
		$this->save_marked_progress( $u2 );
		$this->get_clear_jobs( true );

		$bp  = buddypress();
		$raw = $bp->db_version_raw;
		bp_update_option( '_bp_db_version', $from );
		$bp->db_version_raw = $from;

		bp_version_updater();

		$bp->db_version_raw = $raw;

		// The update request itself deletes nothing.
		$this->assertSame( $d1, bp_get_user_meta( $u1, 'bp_profile_completion_widgets', true ) );

		$jobs = $this->get_clear_jobs( true );
		$this->assertCount( $queued ? 1 : 0, $jobs );

		if ( $queued ) {
			call_user_func_array( $jobs[0]['callback'], $jobs[0]['args'] );
			$this->assertSame( '', bp_get_user_meta( $u1, 'bp_profile_completion_widgets', true ) );
			$this->assertSame( '', bp_get_user_meta( $u2, 'bp_profile_completion_widgets', true ) );
		}

		$this->assertGreaterThanOrEqual( 23731, bp_get_db_version() );
	}

	/**
	 * A site without saved data queues nothing.
	 */
	public function test_update_without_saved_progress_queues_nothing() {
		bp_core_xprofile_clear_all_user_progress_cache();
		$this->get_clear_jobs( true );

		bb_update_to_clear_profile_completion_data();

		$this->assertCount( 0, $this->get_clear_jobs() );
	}

	/**
	 * Each batch clears its rows and queues the next one, and data saved later is kept.
	 */
	public function test_clear_batches_continue_and_keep_data_saved_later() {
		bp_core_xprofile_clear_all_user_progress_cache();
		$this->get_clear_jobs( true );

		$users = self::factory()->user->create_many( 3 );
		foreach ( $users as $user_id ) {
			bp_delete_user_meta( $user_id, 'bp_profile_completion_widgets' );
			$this->save_marked_progress( $user_id );
			bp_update_user_meta( $user_id, 'bb_test_other_meta', 'keep' );
			// Fill the user meta cache.
			$this->assertIsArray( bp_get_user_meta( $user_id, 'bp_profile_completion_widgets', true ) );
		}

		bb_update_to_clear_profile_completion_data();
		$jobs = $this->get_clear_jobs( true );
		$this->assertCount( 1, $jobs );

		// Saved after the update, before the job runs.
		$later = self::factory()->user->create();
		bp_delete_user_meta( $later, 'bp_profile_completion_widgets' );
		$kept = $this->save_marked_progress( $later );

		$cleared = array();
		$runs    = 0;
		while ( $jobs && $runs < 10 ) {
			++$runs;
			call_user_func( $jobs[0]['callback'], $jobs[0]['args'][0], $jobs[0]['args'][1], $jobs[0]['args'][2], 1 );
			$jobs      = $this->get_clear_jobs( true );
			$cleared[] = count(
				array_filter(
					$users,
					function ( $user_id ) {
						return '' === bp_get_user_meta( $user_id, 'bp_profile_completion_widgets', true );
					}
				)
			);
			$this->assertLessThanOrEqual( 1, count( $jobs ) );
		}

		// Three batches of one row, then a last one that finds nothing and queues nothing.
		$this->assertSame( array( 1, 2, 3, 3 ), $cleared );
		$this->assertSame( $kept, bp_get_user_meta( $later, 'bp_profile_completion_widgets', true ) );
		foreach ( $users as $user_id ) {
			$this->assertSame( 'keep', bp_get_user_meta( $user_id, 'bb_test_other_meta', true ) );
		}
	}

	/**
	 * A batch whose read or delete fails is queued again, up to three tries.
	 *
	 * @dataProvider data_failed_queries
	 *
	 * @param string $start    Start of the query that fails.
	 * @param int    $failures Number of times it fails.
	 * @param int    $runs     Expected number of jobs.
	 * @param int    $left     Expected number of members who keep their saved data.
	 */
	public function test_failed_clear_batch_is_tried_again( $start, $failures, $runs, $left ) {
		global $wpdb;

		bp_core_xprofile_clear_all_user_progress_cache();
		$this->get_clear_jobs( true );
		foreach ( self::factory()->user->create_many( 4 ) as $user_id ) {
			bp_delete_user_meta( $user_id, 'bp_profile_completion_widgets' );
			$this->save_marked_progress( $user_id );
		}

		bb_update_to_clear_profile_completion_data();
		$jobs = $this->get_clear_jobs( true );

		add_filter(
			'query',
			function ( $query ) use ( &$failures, $start, $wpdb ) {
				if ( $failures && 0 === strpos( $query, "{$start} FROM {$wpdb->usermeta}" ) ) {
					--$failures;
					return 'DELETE FROM bb_test_missing_table';
				}
				return $query;
			}
		);
		$suppress = $wpdb->suppress_errors( true );

		$count = 0;
		while ( $jobs && $count < 20 ) {
			++$count;
			call_user_func( $jobs[0]['callback'], $jobs[0]['args'][0], $jobs[0]['args'][1], $jobs[0]['args'][2], 2 );
			$jobs = $this->get_clear_jobs( true );
		}
		$wpdb->suppress_errors( $suppress );

		$this->assertSame( $runs, $count );
		$this->assertSame(
			$left,
			(int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = %s", 'bp_profile_completion_widgets' ) ) // phpcs:ignore
		);
	}

	/**
	 * Data provider: failed queries, for four members in batches of two.
	 *
	 * @return array
	 */
	public function data_failed_queries() {
		return array(
			'no failure'                      => array( 'DELETE', 0, 3, 0 ),
			'delete fails once'               => array( 'DELETE', 1, 4, 0 ),
			'delete fails twice'              => array( 'DELETE', 2, 5, 0 ),
			'delete fails on all three tries' => array( 'DELETE', 3, 5, 2 ),
			'read fails once'                 => array( 'SELECT umeta_id, user_id', 1, 4, 0 ),
			'read fails twice'                => array( 'SELECT umeta_id, user_id', 2, 5, 0 ),
			'read fails on all three tries'   => array( 'SELECT umeta_id, user_id', 3, 3, 4 ),
		);
	}

	/**
	 * The cached copy is gone before the rows are deleted, so a job stopped right after the delete leaves no old total.
	 */
	public function test_clear_batch_drops_the_cached_copy_before_the_delete() {
		global $wpdb;

		$user_id = self::factory()->user->create();
		$this->save_marked_progress( $user_id );
		bp_get_user_meta( $user_id, 'bp_profile_completion_widgets', true );
		$this->assertNotFalse( wp_cache_get( $user_id, 'user_meta' ) );

		$cached = null;
		add_filter(
			'query',
			function ( $query ) use ( &$cached, $user_id, $wpdb ) {
				if ( 0 === strpos( $query, "DELETE FROM {$wpdb->usermeta}" ) ) {
					$cached = wp_cache_get( $user_id, 'user_meta' );
				}
				return $query;
			}
		);
		bb_clear_profile_completion_data_batch( 0, PHP_INT_MAX );

		$this->assertFalse( $cached );
		$this->assertSame( '', bp_get_user_meta( $user_id, 'bp_profile_completion_widgets', true ) );
	}

	/**
	 * Data provider: stored db versions before the update.
	 *
	 * @return array
	 */
	public function data_db_versions() {
		return array(
			'from the release before'      => array( 23671, true ),
			'from a later unreleased step' => array( 23721, true ),
			'already on this version'      => array( 23731, false ),
		);
	}

	/**
	 * Data provider: options read by bp_core_hide_display_name_field().
	 *
	 * @return array
	 */
	public function data_display_name_options() {
		return array(
			array( 'bp-display-name-format', 'first_name', 'nickname' ),
			array( 'bp-hide-last-name', 1, 0 ),
			array( 'bp-hide-nickname-first-name', 1, 0 ),
			array( 'bp-hide-nickname-last-name', 1, 0 ),
		);
	}
}
