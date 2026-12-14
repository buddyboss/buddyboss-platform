<?php
/**
 * Tests for the admin React apps' script translations
 * (src/bboss-core/admin/bboss-admin-script-translations.php).
 *
 * Each test forces its own locale: the fallback memoises per handle + locale,
 * and a shared locale would let one test's result answer the next.
 *
 * @group core
 * @group textdomain
 */
class BP_Tests_Core_AdminScriptTranslations extends BP_UnitTestCase {

	/**
	 * Base directory for the .mo fixtures of one test.
	 *
	 * @var string
	 */
	protected $fixture_base = '';

	/**
	 * JSON fixtures a test wrote (bundled languages/ dir or WP_LANG_DIR),
	 * removed on tear down.
	 *
	 * @var array
	 */
	protected $bundled_files = array();

	/**
	 * Locale forced for the current test.
	 *
	 * @var string
	 */
	protected $locale = '';

	public function set_up() {
		parent::set_up();

		require_once ABSPATH . WPINC . '/pomo/mo.php';

		if ( 'test_loading_the_file_registers_the_fallback' !== $this->getName( false ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-script-translations.php';

			// The file registers its hooks when it is first included; the test case
			// restores $wp_filter after every test, so run the same registration.
			bboss_admin_script_translations_register_hooks();
		}

		$this->fixture_base = trailingslashit( get_temp_dir() ) . 'bb-script-i18n-' . uniqid( '', true );
		wp_mkdir_p( $this->fixture_base );

		// A unique, valid-looking locale per test.
		$this->locale = 'de_DE' . wp_rand( 1000, 9999 ) . substr( md5( uniqid( '', true ) ), 0, 4 );
		$locale       = $this->locale;
		add_filter(
			'locale',
			function () use ( $locale ) {
				return $locale;
			},
			99
		);

		unload_textdomain( 'buddyboss-community-social-network-groups-forums', true );
	}

	public function tear_down() {
		remove_all_filters( 'locale' );
		remove_all_filters( 'gettext' );
		set_current_screen( 'front' );

		unload_textdomain( 'buddyboss-community-social-network-groups-forums', true );
		foreach ( array( 'bb-admin-settings', 'bb-admin-integrations', 'bb-admin-common', 'bb-rl-onboarding-script', 'bb-kb-standalone' ) as $handle ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
		wp_dequeue_style( 'bb-kb-standalone' );
		wp_deregister_style( 'bb-kb-standalone' );

		foreach ( $this->bundled_files as $file ) {
			if ( file_exists( $file ) ) {
				unlink( $file );
			}
		}
		$this->bundled_files = array();

		foreach ( (array) glob( trailingslashit( $this->fixture_base ) . '*' ) as $file ) {
			@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Best-effort fixture cleanup.
		}
		@rmdir( $this->fixture_base ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Best-effort fixture cleanup.

		parent::tear_down();
	}

	/* Helpers ************************************************************/

	/**
	 * Write a buddyboss .mo fixture and load it into the `buddyboss` domain.
	 *
	 * Successive calls in one test layer catalogs like the Platform loader does
	 * (the first one loaded wins on WP 6.5+).
	 *
	 * @param string $name         Fixture file name (without extension).
	 * @param array  $entries      Translation_Entry args.
	 * @param string $plural_forms Plural-Forms header.
	 * @return string Path to the .mo file.
	 */
	protected function load_catalog( $name, array $entries, $plural_forms = 'nplurals=2; plural=n != 1;' ) {
		$mo = new MO();
		$mo->set_header( 'Project-Id-Version', 'buddyboss-tests' );
		$mo->set_header( 'Plural-Forms', $plural_forms );

		foreach ( $entries as $args ) {
			$mo->add_entry( new Translation_Entry( $args ) );
		}

		$path = trailingslashit( $this->fixture_base ) . $name . '-' . $this->locale . '.mo';
		$this->assertTrue( $mo->export_to_file( $path ), 'Failed to write the .mo fixture.' );
		$this->assertTrue( load_textdomain( 'buddyboss-community-social-network-groups-forums', $path, $this->locale ), 'Failed to load the .mo fixture.' );

		return $path;
	}

	/**
	 * Write a JSON file in the bundled languages/ dir.
	 *
	 * @param string $name   File name.
	 * @param string $member Translation for "Member".
	 */
	protected function bundled_json( $name, $member ) {
		$file                  = bboss()->plugin_dir . 'languages/' . $name;
		$this->bundled_files[] = $file;
		file_put_contents( $file, wp_json_encode( array( 'locale_data' => array( 'messages' => array( '' => array(), 'Member' => array( $member ) ) ) ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Decode the locale data of a make-json style payload.
	 *
	 * @param string $json JSON.
	 * @return array msgid => translations.
	 */
	protected function locale_data( $json ) {
		$this->assertIsString( $json );
		$decoded = json_decode( $json, true );
		$this->assertIsArray( $decoded );

		return $decoded['locale_data']['messages'];
	}

	/**
	 * Register the Settings handle the way bboss-admin-settings-page.php does.
	 */
	protected function register_settings_handle() {
		wp_register_script( 'bb-admin-settings', bboss()->plugin_url . 'bboss-core/admin/bboss-settings/settings/build/index.js', array(), '1', true );
		bboss_admin_set_script_translations( 'bb-admin-settings' );
	}

	/**
	 * Use a site locale other than the forced test locale.
	 *
	 * @param string $locale Site locale.
	 */
	protected function set_site_locale( $locale ) {
		remove_all_filters( 'locale' );
		add_filter(
			'locale',
			function () use ( $locale ) {
				return $locale;
			},
			99
		);
	}

	/**
	 * Log in an administrator with his own profile language on a wp-admin screen,
	 * where determine_locale() follows the user locale.
	 *
	 * @param string $locale User locale ('' = the site language).
	 */
	protected function admin_with_user_locale( $locale ) {
		$user_id = self::factory()->user->create(
			array(
				'role'   => 'administrator',
				'locale' => $locale,
			)
		);
		self::set_current_user( $user_id );
		set_current_screen( 'dashboard' );
	}

	/* Tests **************************************************************/

	/**
	 * The manifest the fallback depends on ships and lists the Settings
	 * strings from the issue (rendered only by React).
	 */
	public function test_manifest_lists_react_only_strings() {
		$strings = bboss_admin_get_script_translation_strings();

		$this->assertArrayHasKey( 'bb-admin-settings', $strings );
		$this->assertArrayHasKey( 'bb-admin-integrations', $strings );
		$this->assertArrayHasKey( 'bb-admin-common', $strings );
		$this->assertArrayHasKey( 'bb-rl-onboarding-script', $strings );

		$singulars = wp_list_pluck( $strings['bb-admin-settings'], 0 );
		$this->assertContains( 'Back to Settings', $singulars );
		$this->assertContains( 'Member', $singulars );
	}

	/**
	 * Loading the file registers the fallback by itself. Runs in its own process
	 * because the file is included only once per process (set_up() of the other
	 * tests calls the registration function directly).
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_loading_the_file_registers_the_fallback() {
		$this->assertFalse( function_exists( 'bboss_admin_script_translations_register_hooks' ), 'The file must not be loaded before this test.' );
		remove_all_filters( 'pre_load_script_translations' );

		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-script-translations.php';

		$this->assertSame( 10, has_filter( 'pre_load_script_translations', 'bboss_admin_script_translations_fallback' ) );
	}

	/**
	 * The fallback is registered on core's pre_load_script_translations filter
	 * with the priority and arguments it needs.
	 */
	public function test_fallback_is_registered() {
		remove_all_filters( 'pre_load_script_translations' );

		bboss_admin_script_translations_register_hooks();

		$this->assertSame( 10, has_filter( 'pre_load_script_translations', 'bboss_admin_script_translations_fallback' ) );
		$this->assertSame( 4, $GLOBALS['wp_filter']['pre_load_script_translations']->callbacks[10]['bb_admin_script_translations_fallback']['accepted_args'] );
	}

	/**
	 * The real Settings and Integrations enqueues attach the `buddyboss`
	 * translations.
	 */
	public function test_settings_and_integrations_enqueues_attach_translations() {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-page.php';
		require_once bboss()->plugin_dir . 'bboss-core/admin/bb-admin-integrations-page.php';

		bboss_admin_settings_enqueue_app_script(
			bboss()->plugin_url . 'bboss-core/admin/bboss-settings/settings/build',
			array(
				'dependencies' => array(),
				'version'      => '1',
			)
		);
		bboss_admin_integrations_enqueue_app_script( bboss()->plugin_url . 'bboss-core/admin/bboss-settings/integrations/build', array(), '1' );

		foreach ( array( 'bb-admin-settings', 'bb-admin-integrations' ) as $handle ) {
			$this->assertTrue( wp_script_is( $handle, 'enqueued' ), $handle );
			$this->assertSame( 'buddyboss', wp_scripts()->registered[ $handle ]->textdomain, $handle );
			$this->assertSame( bboss()->plugin_dir . 'languages', wp_scripts()->registered[ $handle ]->translations_path, $handle );
		}
	}

	/**
	 * The real registration of the shared admin-common handle attaches the
	 * `buddyboss` translations.
	 */
	public function test_admin_common_registration_attaches_translations() {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-common-assets.php';
		wp_deregister_script( 'bb-admin-common' );

		bboss_register_admin_common_assets();

		$script = wp_scripts()->registered['bb-admin-common'];
		$this->assertSame( 'buddyboss', $script->textdomain );
		$this->assertSame( bboss()->plugin_dir . 'languages', $script->translations_path );
	}

	/**
	 * The real ReadyLaunch onboarding enqueue attaches the `buddyboss` translations.
	 */
	public function test_rl_onboarding_enqueue_attaches_translations() {
		if ( ! class_exists( 'BBoss_Setup_Wizard_Manager' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-setup-wizard-manager.php';
		}
		if ( ! class_exists( 'BBoss_ReadyLaunch_Onboarding' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/rl-onboarding/index.php';
		}

		$onboarding = BBoss_ReadyLaunch_Onboarding::instance();
		$onboarding->build_config(); // Production builds it on bp_init.
		$enqueue    = new ReflectionMethod( $onboarding, 'enqueue_wizard_assets' );
		$enqueue->setAccessible( true );
		$enqueue->invoke( $onboarding );

		$get_config = new ReflectionMethod( $onboarding, 'get_config' );
		$get_config->setAccessible( true );
		$handle = $get_config->invoke( $onboarding, 'react_script_handle' );

		$this->assertArrayHasKey( $handle, wp_scripts()->registered );
		$this->assertSame( 'buddyboss', wp_scripts()->registered[ $handle ]->textdomain );
		$this->assertArrayHasKey( $handle, bboss_admin_get_script_translation_strings(), 'The manifest must list the handle the wizard really enqueues.' );
	}

	/**
	 * End to end through core: a registered admin handle gets the strings of
	 * the loaded .mo (no site JSON exists).
	 */
	public function test_handle_gets_translations_from_the_loaded_catalog() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied' ),
				),
			)
		);
		$this->register_settings_handle();

		$data = $this->locale_data( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );

		$this->assertSame( array( 'Mitglied' ), $data['Member'] );
		$this->assertSame( $this->locale, $data['']['lang'] );
	}

	/**
	 * The bundled JSON can not know which catalog PHP loaded (Loco, WPML,
	 * plugin_locale), so it never overrides the loaded translations.
	 */
	public function test_bundled_json_does_not_override_the_loaded_catalog() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied (loaded)' ),
				),
			)
		);
		$this->bundled_json( 'buddyboss-' . $this->locale . '-bb-admin-settings.json', 'FROM-BUNDLED-JSON' );
		$this->register_settings_handle();

		$data = $this->locale_data( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );

		$this->assertSame( array( 'Mitglied (loaded)' ), $data['Member'] );
	}

	/**
	 * Layered catalogs (a Loco Translate override loaded before the base
	 * catalog) resolve first-match, like PHP — singulars and plurals alike.
	 */
	public function test_layered_catalogs_resolve_like_php() {
		$this->load_catalog(
			'override',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied (Loco)' ),
				),
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'Thema (Loco)', 'Themen (Loco)' ),
				),
			)
		);
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied' ),
				),
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'Diskussion', 'Diskussionen' ),
				),
			)
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertSame( array( __( 'Member', 'buddyboss-community-social-network-groups-forums' ) ), $data['Member'] );
		$this->assertSame( array( 'Mitglied (Loco)' ), $data['Member'] );
		$this->assertSame( array( 'Thema (Loco)', 'Themen (Loco)' ), $data['Discussion'] );
	}

	/**
	 * Runtime translators (WPML String Translation) work through the gettext
	 * filters with no .mo at all.
	 */
	public function test_gettext_filters_apply_without_a_loaded_mo() {
		add_filter(
			'gettext',
			function ( $translation, $text, $domain ) {
				return ( 'buddyboss-community-social-network-groups-forums' === $domain && 'Member' === $text ) ? 'Mitglied (WPML)' : $translation;
			},
			10,
			3
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertSame( array( 'Mitglied (WPML)' ), $data['Member'] );
	}

	/**
	 * Plural entries carry every form, keyed by the singular (Jed format), and
	 * strings the app does not render are left out.
	 */
	public function test_plural_forms_and_manifest_scoping() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'Diskussion', 'Diskussionen' ),
				),
				array(
					'singular'     => 'A PHP-only string the React app never renders',
					'translations' => array( 'Nur PHP' ),
				),
			)
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertSame( array( 'Diskussion', 'Diskussionen' ), $data['Discussion'] );
		$this->assertArrayNotHasKey( 'A PHP-only string the React app never renders', $data );
		$this->assertSame( 'nplurals=2; plural=n != 1;', $data['']['plural-forms'] );
	}

	/**
	 * Locales with a single plural form (ja, zh, ko, th, vi, id) keep their
	 * plural strings.
	 */
	public function test_single_plural_form_locales_keep_plural_strings() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( '議論' ),
				),
			),
			'nplurals=1; plural=0;'
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertSame( array( '議論' ), $data['Discussion'] );
	}

	/**
	 * Plural slots follow the form index, also when a form no integer count
	 * selects sits in the middle (Crowdin's cs rule: form 2 is fractions only).
	 */
	public function test_plural_slots_follow_the_form_index() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'diskuse', 'diskuse (2-4)', 'diskuse (fraction)', 'diskusí' ),
				),
			),
			'nplurals=4; plural=(n == 1) ? 0 : ((n >= 2 && n <= 4) ? 1 : 3);'
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertCount( 4, $data['Discussion'] );
		$this->assertSame( 'diskuse', $data['Discussion'][0] );
		$this->assertSame( 'diskuse (2-4)', $data['Discussion'][1] );
		$this->assertSame( _n( 'Discussion', 'Discussions', 10, 'buddyboss-community-social-network-groups-forums' ), $data['Discussion'][3] );
		$this->assertSame( 'diskusí', $data['Discussion'][3] );
	}

	/**
	 * A Plural-Forms header core can not parse (no space after ';') falls back
	 * to core's default rule, so React picks the same form as PHP _n().
	 */
	public function test_unparsable_plural_forms_header_follows_core() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'Diskussion', 'Diskussionen' ),
				),
			),
			'nplurals=2;plural=(n > 1);'
		);

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );

		$this->assertSame( 'nplurals=2; plural=n != 1;', $data['']['plural-forms'] );
		$this->assertSame( _n( 'Discussion', 'Discussions', 1, 'buddyboss-community-social-network-groups-forums' ), $data['Discussion'][0] );
		$this->assertSame( _n( 'Discussion', 'Discussions', 0, 'buddyboss-community-social-network-groups-forums' ), $data['Discussion'][1] );
	}

	/**
	 * A Plural-Forms rule that parses but never selects an in-range form falls
	 * back to the default rule instead of failing.
	 */
	public function test_plural_rule_without_an_in_range_form_falls_back() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Discussion',
					'plural'       => 'Discussions',
					'is_plural'    => true,
					'translations' => array( 'Diskussion' ),
				),
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied' ),
				),
			),
			'nplurals=1; plural=1;'
		);

		$rule = bboss_admin_get_script_translation_plural_rule();
		$this->assertSame( 'nplurals=2; plural=n != 1;', $rule['header'] );
		$this->assertSame( array( 1, 0 ), $rule['samples'] );

		$data = $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );
		$this->assertSame( 'nplurals=2; plural=n != 1;', $data['']['plural-forms'] );
		$this->assertSame( array( 'Mitglied' ), $data['Member'] );
	}

	/**
	 * Nothing translated (an English site) means no locale data is printed.
	 */
	public function test_returns_false_when_nothing_is_translated() {
		$this->assertFalse( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) );
	}

	/**
	 * Other domains and handles are left to core; bundled JSON candidates are
	 * skipped; a JSON file the site placed outside the plugin is left to core.
	 */
	public function test_candidate_handling() {
		$bundled = bboss()->plugin_dir . 'languages/buddyboss-' . $this->locale . '-bb-admin-settings.json';
		$site    = WP_LANG_DIR . '/plugins/buddyboss-' . $this->locale . '-' . md5( 'bboss-core/admin/bboss-settings/settings/build/index.js' ) . '.json';

		$this->assertNull( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'default' ) );
		$this->assertNull( bboss_admin_script_translations_fallback( null, false, 'some-other-handle', 'buddyboss' ) );
		$this->assertNull( bboss_admin_script_translations_fallback( null, $bundled, 'some-other-handle', 'buddyboss' ) );
		$this->assertFalse( bboss_admin_script_translations_fallback( null, $bundled, 'bb-admin-settings', 'buddyboss' ) );
		$this->assertNull( bboss_admin_script_translations_fallback( null, $site, 'bb-admin-settings', 'buddyboss' ) );
		$this->assertSame( 'kept', bboss_admin_script_translations_fallback( 'kept', false, 'bb-admin-settings', 'buddyboss' ) );
	}

	/**
	 * A translation holding "<!--<script>" or "</script>" is printed with `<`,
	 * `>` and `&` escaped, so it can not change how the browser parses the
	 * inline translations <script>, and still decodes to the same string.
	 */
	public function test_markup_in_translations_is_escaped_for_the_inline_script() {
		$translation = 'Mitglied <!--<script> & </script> "x"';
		add_filter(
			'gettext',
			function ( $translated, $text, $domain ) use ( $translation ) {
				return ( 'buddyboss-community-social-network-groups-forums' === $domain && 'Member' === $text ) ? $translation : $translated;
			},
			10,
			3
		);
		$this->register_settings_handle();

		$json = bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' );

		$this->assertIsString( $json );
		$this->assertStringNotContainsString( '<', $json );
		$this->assertStringNotContainsString( '>', $json );
		$this->assertStringNotContainsString( '&', $json );
		$this->assertStringContainsString( '\u003C!--\u003Cscript\u003E \u0026 \u003C\/script\u003E', $json );
		$this->assertSame( array( $translation ), $this->locale_data( $json )['Member'] );

		// What core prints inside the inline <script> for the handle.
		$inline = wp_scripts()->print_translations( 'bb-admin-settings', false );
		$this->assertIsString( $inline );
		$this->assertStringNotContainsString( '<!--', $inline );
		$this->assertStringNotContainsString( '<script', $inline );
		$this->assertStringNotContainsString( '</script', $inline );
	}

	/**
	 * When the shared admin-common handle is not registered yet (a Membership or
	 * Courses screen), the standalone KB modal registers it itself and attaches
	 * the same `buddyboss` translations; a second call changes nothing.
	 */
	public function test_kb_standalone_fallback_registration_attaches_translations() {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-kb-standalone.php';

		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Retry',
					'translations' => array( 'Erneut versuchen' ),
				),
			)
		);
		wp_deregister_script( 'bb-admin-common' );
		set_current_screen( 'dashboard' );

		bboss_kb_enqueue_standalone();

		$this->assertTrue( wp_script_is( 'bb-kb-standalone', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'bb-admin-common', 'registered' ) );
		$common = wp_scripts()->registered['bb-admin-common'];
		$this->assertSame( 'buddyboss', $common->textdomain );
		$this->assertSame( bboss()->plugin_dir . 'languages', $common->translations_path );

		$data = $this->locale_data( load_script_textdomain( 'bb-admin-common', 'buddyboss', bboss()->plugin_dir . 'languages' ) );
		$this->assertSame( array( 'Erneut versuchen' ), $data['Retry'] );

		// Idempotent: a second consumer on the same screen does not register again.
		bboss_kb_enqueue_standalone();

		$this->assertSame( $common, wp_scripts()->registered['bb-admin-common'] );
		$this->assertSame( 1, substr_count( (string) wp_scripts()->print_translations( 'bb-admin-common', false ), 'setLocaleData' ) );
	}

	/**
	 * A JSON file the site placed in wp-content/languages/plugins/ for the
	 * Settings bundle is served by core instead of the loaded catalog.
	 */
	public function test_site_json_in_wp_lang_dir_overrides_the_loaded_catalog() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied (loaded)' ),
				),
			)
		);

		// The URL the plugin has on a real site: wp-content/plugins/buddyboss-platform/.
		wp_register_script( 'bb-admin-settings', plugins_url( 'buddyboss-platform/bboss-core/admin/bboss-settings/settings/build/index.js' ), array(), '1', true );
		bboss_admin_set_script_translations( 'bb-admin-settings' );

		wp_mkdir_p( WP_LANG_DIR . '/plugins' );
		$site                  = WP_LANG_DIR . '/plugins/buddyboss-' . $this->locale . '-' . md5( 'bboss-core/admin/bboss-settings/settings/build/index.js' ) . '.json';
		$this->bundled_files[] = $site;
		$messages              = array(
			''       => array(),
			'Member' => array( 'FROM-SITE-JSON' ),
		);
		file_put_contents( $site, wp_json_encode( array( 'locale_data' => array( 'messages' => $messages ) ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

		$data = $this->locale_data( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );

		$this->assertSame( array( 'FROM-SITE-JSON' ), $data['Member'] );
	}

	/**
	 * In wp-admin the admin's own profile language wins over the site language:
	 * the React admin gets the user locale's strings, tagged with that locale.
	 */
	public function test_user_locale_wins_over_the_site_locale() {
		$user_locale = $this->locale;
		$this->set_site_locale( 'en_US' );
		$this->admin_with_user_locale( $user_locale );
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied' ),
				),
			)
		);
		$this->register_settings_handle();

		$this->assertSame( 'en_US', get_locale() );
		$this->assertSame( $user_locale, determine_locale() );

		$data = $this->locale_data( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );

		$this->assertSame( array( 'Mitglied' ), $data['Member'] );
		$this->assertSame( $user_locale, $data['']['lang'] );
	}

	/**
	 * An English admin on a translated site gets no translations: what was
	 * built for the site locale earlier in the process is not reused for him.
	 */
	public function test_english_user_on_a_translated_site_gets_no_translations() {
		$this->load_catalog(
			'base',
			array(
				array(
					'singular'     => 'Member',
					'translations' => array( 'Mitglied' ),
				),
			)
		);
		$this->register_settings_handle();

		// Front end: the site locale.
		$this->assertSame( array( 'Mitglied' ), $this->locale_data( bboss_admin_script_translations_fallback( null, false, 'bb-admin-settings', 'buddyboss' ) )['Member'] );

		// wp-admin, English profile language: core loads no `buddyboss` catalog.
		unload_textdomain( 'buddyboss-community-social-network-groups-forums', true );
		$this->admin_with_user_locale( 'en_US' );

		$this->assertSame( 'en_US', determine_locale() );
		$this->assertFalse( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );
		$this->assertFalse( wp_scripts()->print_translations( 'bb-admin-settings', false ) );
	}

	/**
	 * English (en_US): nothing is printed for the admin React handles, also
	 * when a gettext filter is registered but leaves the strings unchanged.
	 */
	public function test_english_prints_no_translations() {
		$this->set_site_locale( 'en_US' );
		add_filter(
			'gettext',
			function ( $translation ) {
				return $translation;
			}
		);
		$this->register_settings_handle();

		$this->assertSame( 'en_US', determine_locale() );
		$this->assertFalse( load_script_textdomain( 'bb-admin-settings', 'buddyboss', bboss()->plugin_dir . 'languages' ) );
		$this->assertFalse( wp_scripts()->print_translations( 'bb-admin-settings', false ) );
	}
}
