<?php
/**
 * Tests for the customised flag on default reporting categories.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Customised flag on default reporting categories (PROD-10947).
 *
 * Default categories are translated on render unless an admin customised
 * their text. The flag must be set only on a real edit, cleared when the
 * default text is restored, and backfilled only for categories whose stored
 * text matches no known default text in any language.
 *
 * Uses real .mo catalogs and real switch_to_locale(), with the core test
 * language packs (de_DE, es_ES) as the installed languages.
 *
 * @group moderation
 * @group moderation-report-categories
 */
class BB_Tests_Moderation_Reporting_Category_Customized extends BP_UnitTestCase {

	/**
	 * Flag meta key.
	 *
	 * @var string
	 */
	const FLAG = '_bp_moderation_category_customized';

	/**
	 * Translations written to the fixture catalogs.
	 *
	 * @var array
	 */
	protected $catalogs = array(
		'de_DE' => array(
			'Offensive'                              => 'Beleidigend',
			'Contains abusive or derogatory content' => 'Enthält beleidigende & abwertende Inhalte',
		),
		'es_ES' => array(
			'Offensive'                              => 'Ofensivo',
			'Contains abusive or derogatory content' => 'Contiene contenido abusivo',
		),
	);

	/**
	 * Fixture directory holding the catalogs.
	 *
	 * @var string
	 */
	protected $fixture_dir = '';

	/**
	 * Request locale returned by the determine_locale filter.
	 *
	 * @var string
	 */
	protected $request_locale = '';

	/**
	 * JSON echoed by the AJAX handler before it died.
	 *
	 * @var string|null
	 */
	protected $ajax_output = '';

	/**
	 * Create the fixture catalogs and start from an empty category taxonomy.
	 */
	public function set_up() {
		parent::set_up();

		require_once ABSPATH . WPINC . '/pomo/mo.php';

		$this->fixture_dir = trailingslashit( get_temp_dir() ) . 'bb-report-categories-' . uniqid( '', true ) . '/';
		wp_mkdir_p( $this->fixture_dir );

		foreach ( $this->catalogs as $locale => $pairs ) {
			$this->make_catalog( $locale, $pairs );
		}

		add_filter( 'buddyboss_locale_locations', array( $this, 'filter_locations' ), 99 );

		// Start from an empty taxonomy so the test terms are the only ones.
		$existing = get_terms(
			array(
				'taxonomy'   => 'bpm_category',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( ! is_wp_error( $existing ) ) {
			foreach ( $existing as $term_id ) {
				wp_delete_term( $term_id, 'bpm_category' );
			}
		}
	}

	/**
	 * Restore locale, translations, request data and filters.
	 */
	public function tear_down() {
		while ( is_locale_switched() ) {
			restore_previous_locale();
		}

		remove_filter( 'buddyboss_locale_locations', array( $this, 'filter_locations' ), 99 );
		remove_filter( 'determine_locale', array( $this, 'filter_request_locale' ), 99 );
		remove_filter( 'locale', array( $this, 'force_uninstalled_locale' ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );

		$_POST    = array();
		$_REQUEST = array();

		delete_option( 'WPLANG' );
		unset( $GLOBALS['locale'] );
		unload_textdomain( 'buddyboss', true );
		unset( $GLOBALS['l10n_unloaded']['buddyboss'] );
		bp_core_load_buddypress_textdomain();

		foreach ( (array) glob( $this->fixture_dir . '*' ) as $file ) {
			wp_delete_file( $file );
		}
		rmdir( $this->fixture_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Test fixture cleanup.

		parent::tear_down();
	}

	// Helpers.

	/**
	 * Point the buddyboss textdomain loader at the fixture catalogs.
	 *
	 * @return array
	 */
	public function filter_locations() {
		return array( $this->fixture_dir );
	}

	/**
	 * Language of the current request, e.g. the admin's profile language.
	 *
	 * @param string $locale Locale determined by core.
	 *
	 * @return string
	 */
	public function filter_request_locale( $locale ) {
		// Leave core's switched locale alone, like a real profile language does.
		return is_locale_switched() ? $locale : $this->request_locale;
	}

	/**
	 * Force the site language to a locale that is not installed.
	 *
	 * @return string
	 */
	public function force_uninstalled_locale() {
		return 'it_IT';
	}

	/**
	 * AJAX die handler callback.
	 *
	 * @return callable
	 */
	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	/**
	 * Capture the JSON the handler echoed and stop the request.
	 *
	 * @throws WPDieException Always.
	 */
	public function die_handler() {
		$this->ajax_output = ob_get_clean();
		throw new WPDieException();
	}

	/**
	 * Write a buddyboss-{locale}.mo catalog into the fixture directory.
	 *
	 * @param string $locale Locale.
	 * @param array  $pairs  msgid => msgstr map.
	 */
	protected function make_catalog( $locale, array $pairs ) {
		$mo = new MO();
		$mo->set_header( 'Project-Id-Version', 'buddyboss-tests' );

		foreach ( $pairs as $singular => $translation ) {
			$mo->add_entry(
				new Translation_Entry(
					array(
						'singular'     => $singular,
						'translations' => array( $translation ),
					)
				)
			);
		}

		$this->assertTrue( $mo->export_to_file( $this->fixture_dir . 'buddyboss-' . $locale . '.mo' ) );
	}

	/**
	 * Set the site language and the language of the current request.
	 *
	 * @param string $site_locale    Site language ('' for English).
	 * @param string $request_locale Request language, e.g. the admin's profile language.
	 */
	protected function set_languages( $site_locale, $request_locale ) {
		update_option( 'WPLANG', $site_locale );
		unset( $GLOBALS['locale'] );

		$this->request_locale = $request_locale;
		add_filter( 'determine_locale', array( $this, 'filter_request_locale' ), 99 );

		unload_textdomain( 'buddyboss', true );
		unset( $GLOBALS['l10n_unloaded']['buddyboss'] );
		bp_core_load_buddypress_textdomain();
	}

	/**
	 * Create a default "offensive" category term.
	 *
	 * @param string $name        Stored name.
	 * @param string $description Stored description.
	 * @param string $slug        Term slug.
	 *
	 * @return int Term ID.
	 */
	protected function create_default_term( $name, $description, $slug = 'offensive' ) {
		$term = wp_insert_term(
			$name,
			'bpm_category',
			array(
				'slug'        => $slug,
				'description' => $description,
			)
		);
		$this->assertNotWPError( $term );

		update_term_meta( $term['term_id'], '_bp_moderation_default_key', 'offensive' );

		return (int) $term['term_id'];
	}

	/**
	 * Run the update-category AJAX handler as an admin.
	 *
	 * @param int    $term_id     Term ID.
	 * @param string $name        Submitted name.
	 * @param string $description Submitted description.
	 * @param string $show_when   Submitted "Show When Reporting" value.
	 */
	protected function update_category( $term_id, $name, $description, $show_when = 'content' ) {
		if ( ! has_action( 'wp_ajax_bb_admin_update_reporting_category' ) ) {
			if ( class_exists( 'BB_Admin_Moderation_Ajax' ) ) {
				new BB_Admin_Moderation_Ajax();
			} else {
				require_once buddypress()->plugin_dir . 'bp-core/admin/classes/class-bb-admin-moderation-ajax.php';
			}
		}

		self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );

		$_POST = array(
			'term_id'             => $term_id,
			'name'                => $name,
			'description'         => $description,
			'show_when_reporting' => $show_when,
			'nonce'               => wp_create_nonce( 'bb_admin_settings' ),
		);

		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Test fixture; the handler verifies the nonce.

		$this->ajax_output = null;
		ob_start();
		try {
			do_action( 'wp_ajax_bb_admin_update_reporting_category' );
		} catch ( WPDieException $e ) {
			unset( $e );
		}
		if ( null === $this->ajax_output ) {
			// The handler returned without dying.
			$this->ajax_output = ob_get_clean();
		}

		$response = json_decode( $this->ajax_output, true );
		$this->assertTrue( ! empty( $response['success'] ), 'The update handler failed: ' . $this->ajax_output );
	}

	// Default text matching.

	/**
	 * English source text matches default.
	 */
	public function test_english_source_text_matches_default() {
		$this->set_languages( 'de_DE', 'es_ES' );

		$this->assertTrue( bb_moderation_report_category_matches_default( 'offensive', 'Offensive', 'Contains abusive or derogatory content' ) );
	}

	/**
	 * Current request translation matches default.
	 */
	public function test_current_request_translation_matches_default() {
		$this->set_languages( '', 'es_ES' );

		$this->assertTrue( bb_moderation_report_category_matches_default( 'offensive', 'Ofensivo', 'Contiene contenido abusivo' ) );
	}

	/**
	 * Site language translation matches default.
	 */
	public function test_site_language_translation_matches_default() {
		$this->set_languages( 'de_DE', 'en_US' );

		$this->assertTrue( bb_moderation_report_category_matches_default( 'offensive', 'Beleidigend', 'Enthält beleidigende & abwertende Inhalte' ) );
	}

	/**
	 * Other installed language matches default.
	 */
	public function test_other_installed_language_matches_default() {
		// Installed in Spanish, site now English, request English.
		$this->set_languages( '', 'en_US' );

		$this->assertTrue( bb_moderation_report_category_matches_default( 'offensive', 'Ofensivo', 'Contiene contenido abusivo' ) );
	}

	/**
	 * Entity encoded text is decoded before comparing.
	 */
	public function test_entity_encoded_text_is_decoded_before_comparing() {
		$this->set_languages( 'de_DE', 'en_US' );

		$this->assertTrue( bb_moderation_report_category_matches_default( 'offensive', 'Beleidigend', 'Enthält beleidigende &amp; abwertende Inhalte' ) );
	}

	/**
	 * Custom name does not match default.
	 */
	public function test_custom_name_does_not_match_default() {
		$this->set_languages( 'de_DE', 'en_US' );

		$this->assertFalse( bb_moderation_report_category_matches_default( 'offensive', 'Rude', 'Contains abusive or derogatory content' ) );
	}

	/**
	 * Custom description does not match default.
	 */
	public function test_custom_description_does_not_match_default() {
		$this->set_languages( 'de_DE', 'en_US' );

		$this->assertFalse( bb_moderation_report_category_matches_default( 'offensive', 'Offensive', 'Our own wording' ) );
	}

	/**
	 * Unknown default key returns null.
	 */
	public function test_unknown_default_key_returns_null() {
		$this->assertNull( bb_moderation_report_category_matches_default( 'not-a-default', 'Offensive', '' ) );
	}

	/**
	 * Returns null when site language cannot be loaded.
	 */
	public function test_returns_null_when_site_language_cannot_be_loaded() {
		$this->set_languages( '', 'en_US' );

		// Site language forced to a locale that is not installed.
		add_filter( 'locale', array( $this, 'force_uninstalled_locale' ) );

		$this->assertNull( bb_moderation_report_category_matches_default( 'offensive', 'Rude', 'Our own wording' ) );
	}

	/**
	 * Matching leaves the locale restored.
	 */
	public function test_matching_leaves_the_locale_restored() {
		$this->set_languages( 'de_DE', 'en_US' );

		bb_moderation_report_category_matches_default( 'offensive', 'Offensive', 'Contains abusive or derogatory content' );

		$this->assertFalse( is_locale_switched() );
		$this->assertSame( 'Offensive', __( 'Offensive', 'buddyboss' ) );
	}

	// Backfill.

	/**
	 * Backfill does not flag english terms after site switches language.
	 */
	public function test_backfill_does_not_flag_english_terms_after_site_switches_language() {
		$term_id = $this->create_default_term( 'Offensive', 'Contains abusive or derogatory content' );

		$this->set_languages( 'de_DE', 'de_DE' );
		bb_moderation_backfill_category_customized_flag();

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Backfill does not flag site language terms for english admin.
	 */
	public function test_backfill_does_not_flag_site_language_terms_for_english_admin() {
		$term_id = $this->create_default_term( 'Beleidigend', 'Enthält beleidigende & abwertende Inhalte' );

		$this->set_languages( 'de_DE', 'en_US' );
		bb_moderation_backfill_category_customized_flag();

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Backfill does not flag terms in another installed language.
	 */
	public function test_backfill_does_not_flag_terms_in_another_installed_language() {
		$term_id = $this->create_default_term( 'Ofensivo', 'Contiene contenido abusivo' );

		$this->set_languages( 'de_DE', 'en_US' );
		bb_moderation_backfill_category_customized_flag();

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Backfill flags renamed term.
	 */
	public function test_backfill_flags_renamed_term() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Contains abusive or derogatory content' );

		$this->set_languages( 'de_DE', 'en_US' );
		bb_moderation_backfill_category_customized_flag();

		$this->assertSame( '1', get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Backfill resolves default key from slug.
	 */
	public function test_backfill_resolves_default_key_from_slug() {
		$term = wp_insert_term( 'Rude stuff', 'bpm_category', array( 'slug' => 'offensive' ) );
		$this->assertNotWPError( $term );

		$this->set_languages( '', 'en_US' );
		bb_moderation_backfill_category_customized_flag();

		$this->assertSame( '1', get_term_meta( $term['term_id'], self::FLAG, true ) );
	}

	/**
	 * Backfill ignores site created terms.
	 */
	public function test_backfill_ignores_site_created_terms() {
		$term = wp_insert_term( 'Scam', 'bpm_category', array( 'slug' => 'scam' ) );
		$this->assertNotWPError( $term );

		bb_moderation_backfill_category_customized_flag();

		$this->assertEmpty( get_term_meta( $term['term_id'], self::FLAG, true ) );
	}

	/**
	 * Backfill does not flag when site language cannot be loaded.
	 */
	public function test_backfill_does_not_flag_when_site_language_cannot_be_loaded() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Contains abusive or derogatory content' );

		$this->set_languages( '', 'en_US' );
		add_filter( 'locale', array( $this, 'force_uninstalled_locale' ) );
		bb_moderation_backfill_category_customized_flag();

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Migration runs backfill only once.
	 */
	public function test_migration_runs_backfill_only_once() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Contains abusive or derogatory content' );
		bp_delete_option( 'bb_moderation_category_customized_backfill_run' );

		bb_moderation_migration_on_update();
		$this->assertSame( '1', get_term_meta( $term_id, self::FLAG, true ) );
		$this->assertTrue( bp_get_option( 'bb_moderation_category_customized_backfill_run' ) );

		// Read the option back from the database, as a later request would.
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'bb_moderation_category_customized_backfill_run', 'options' );

		// A category renamed after the backfill ran is not touched by a later update.
		delete_term_meta( $term_id, self::FLAG );
		bb_moderation_migration_on_update();
		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * The run-once option stored as the string '1' (as read from the database) skips the backfill.
	 */
	public function test_migration_skips_backfill_when_option_is_stored_as_string() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Contains abusive or derogatory content' );
		bp_update_option( 'bb_moderation_category_customized_backfill_run', '1' );

		bb_moderation_migration_on_update();

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * A backfill that bailed out is not marked done, and completes on a later update.
	 */
	public function test_migration_retries_backfill_after_bail_out() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Contains abusive or derogatory content' );
		bp_delete_option( 'bb_moderation_category_customized_backfill_run' );

		$this->set_languages( '', 'en_US' );
		add_filter( 'locale', array( $this, 'force_uninstalled_locale' ) );

		$this->assertFalse( bb_moderation_backfill_category_customized_flag() );
		bb_moderation_migration_on_update();
		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
		$this->assertEmpty( bp_get_option( 'bb_moderation_category_customized_backfill_run' ) );

		// Site language loadable again: the next update completes the backfill.
		remove_filter( 'locale', array( $this, 'force_uninstalled_locale' ) );
		unset( $GLOBALS['locale'] );
		bb_moderation_migration_on_update();

		$this->assertSame( '1', get_term_meta( $term_id, self::FLAG, true ) );
		$this->assertNotEmpty( bp_get_option( 'bb_moderation_category_customized_backfill_run' ) );
	}

	/**
	 * The backfill reports completion when there are no categories at all.
	 */
	public function test_backfill_completes_with_no_categories() {
		$this->assertTrue( bb_moderation_backfill_category_customized_flag() );
	}

	// Rendering.

	/**
	 * Unflagged default term is translated on render.
	 */
	public function test_unflagged_default_term_is_translated_on_render() {
		$term_id = $this->create_default_term( 'Offensive', 'Contains abusive or derogatory content' );
		$this->set_languages( 'de_DE', 'de_DE' );

		$term = bp_moderation_maybe_translate_report_term( get_term( $term_id, 'bpm_category' ) );

		$this->assertSame( 'Beleidigend', $term->name );
	}

	/**
	 * Flagged term keeps custom text on render.
	 */
	public function test_flagged_term_keeps_custom_text_on_render() {
		$term_id = $this->create_default_term( 'Rude stuff', 'Our own wording' );
		update_term_meta( $term_id, self::FLAG, 1 );
		$this->set_languages( 'de_DE', 'de_DE' );

		$term = bp_moderation_maybe_translate_report_term( get_term( $term_id, 'bpm_category' ) );

		$this->assertSame( 'Rude stuff', $term->name );
		$this->assertSame( 'Our own wording', $term->description );
	}

	// Admin update handler.

	/**
	 * Changing only show when does not flag.
	 */
	public function test_changing_only_show_when_does_not_flag() {
		$term_id = $this->create_default_term( 'Offensive', 'Contains abusive or derogatory content' );

		$this->update_category( $term_id, 'Offensive', 'Contains abusive or derogatory content', 'members' );

		$this->assertSame( 'members', get_term_meta( $term_id, 'bb_category_show_when_reporting', true ) );
		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Saving unchanged text with ampersand does not flag.
	 */
	public function test_saving_unchanged_text_with_ampersand_does_not_flag() {
		$term_id = $this->create_default_term( 'Offensive', 'Spam & scams' );

		$this->update_category( $term_id, 'Offensive', 'Spam & scams' );

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Editing name flags term.
	 */
	public function test_editing_name_flags_term() {
		$term_id = $this->create_default_term( 'Offensive', 'Contains abusive or derogatory content' );

		$this->update_category( $term_id, 'Rude', 'Contains abusive or derogatory content' );

		$this->assertSame( '1', get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Restoring default text clears flag.
	 */
	public function test_restoring_default_text_clears_flag() {
		$term_id = $this->create_default_term( 'Rude', 'Contains abusive or derogatory content' );
		update_term_meta( $term_id, self::FLAG, 1 );

		$this->update_category( $term_id, 'Offensive', 'Contains abusive or derogatory content' );

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Restoring translated default text clears flag.
	 */
	public function test_restoring_translated_default_text_clears_flag() {
		$term_id = $this->create_default_term( 'Rude', 'Contains abusive or derogatory content' );
		update_term_meta( $term_id, self::FLAG, 1 );
		$this->set_languages( 'de_DE', 'en_US' );

		$this->update_category( $term_id, 'Beleidigend', 'Enthält beleidigende & abwertende Inhalte' );

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Saving flagged term with default text clears flag.
	 */
	public function test_saving_flagged_term_with_default_text_clears_flag() {
		$term_id = $this->create_default_term( 'Offensive', 'Contains abusive or derogatory content' );
		update_term_meta( $term_id, self::FLAG, 1 );

		$this->update_category( $term_id, 'Offensive', 'Contains abusive or derogatory content' );

		$this->assertEmpty( get_term_meta( $term_id, self::FLAG, true ) );
	}

	/**
	 * Editing a site-created category does not write the flag.
	 */
	public function test_editing_site_created_term_does_not_flag() {
		$term = wp_insert_term( 'Scam', 'bpm_category', array( 'slug' => 'scam' ) );
		$this->assertNotWPError( $term );

		$this->update_category( $term['term_id'], 'Scam and fraud', '' );

		$this->assertEmpty( get_term_meta( $term['term_id'], self::FLAG, true ) );
	}

	/**
	 * Saving flagged custom term keeps flag.
	 */
	public function test_saving_flagged_custom_term_keeps_flag() {
		$term_id = $this->create_default_term( 'Rude', 'Our own wording' );
		update_term_meta( $term_id, self::FLAG, 1 );

		$this->update_category( $term_id, 'Rude', 'Our own wording', 'members' );

		$this->assertSame( '1', get_term_meta( $term_id, self::FLAG, true ) );
	}
}
