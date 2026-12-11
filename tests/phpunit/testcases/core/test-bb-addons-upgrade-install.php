<?php
/**
 * Tests for the BuddyBoss Add-ons upgrade steps (bboss-core-update.php) and the
 * install / update notice they raise (bboss-core/admin/bboss-admin-addons-bundle-notice.php).
 *
 * Platform must never install, update or activate Add-ons by itself: the upgrade
 * steps only raise a flag, and the notice offers a button to users who can act.
 *
 * @group core
 * @group bb_addons_upgrade_install
 */
class BB_Addons_Upgrade_Install_Test extends BP_UnitTestCase {

	/**
	 * The seven feature-settings option keys the migration must never write.
	 *
	 * @var string[]
	 */
	protected $guarded_keys = array(
		'bb_reaction_mode',
		'bb-enable-sso',
		'bb-additional-sso-name',
		'bb-additional-sso-profile-picture',
		'bb-sso-reg-options',
		'boss_custom_login',
		'_bb_enable_activity_post_polls',
	);

	/**
	 * Fake Add-ons plugin directory created by a test, removed in tear_down().
	 *
	 * @var string
	 */
	protected $fake_addons_dir = '';

	/**
	 * Upgrader downloads attempted during a test.
	 *
	 * @var string[]
	 */
	protected $downloads = array();

	public function set_up() {
		parent::set_up();

		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-addons-bundle-notice.php';
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-page.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		bboss_delete_option( 'bb_addons_bundle_install_notice' );
		bboss_delete_option( 'bb_addons_bundle_update_queued' );

		$this->downloads = array();
		add_filter( 'upgrader_pre_download', array( $this, 'record_download' ), 1, 2 );
	}

	public function tear_down() {
		remove_filter( 'upgrader_pre_download', array( $this, 'record_download' ), 1 );
		remove_all_filters( 'bb_pre_is_entitled_to_addons' );

		update_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			update_site_option( 'active_sitewide_plugins', array() );
		}

		if ( $this->fake_addons_dir && is_dir( $this->fake_addons_dir ) ) {
			@unlink( $this->fake_addons_dir . '/buddyboss-addons.php' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			@rmdir( $this->fake_addons_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		wp_clean_plugins_cache( false );

		bboss_delete_option( 'bb_addons_bundle_install_notice' );
		bboss_delete_option( 'bb_addons_bundle_update_queued' );

		parent::tear_down();
	}

	/**
	 * Record and refuse any package download.
	 *
	 * @param bool|WP_Error $reply   Short-circuit reply.
	 * @param string        $package Package URL.
	 *
	 * @return WP_Error
	 */
	public function record_download( $reply, $package ) {
		$this->downloads[] = $package;

		return new WP_Error( 'test_no_download', 'Downloads are not allowed in tests.' );
	}

	/**
	 * Put a harmless buddyboss-addons/buddyboss-addons.php on disk.
	 *
	 * @param string $version Plugin header version.
	 */
	protected function install_fake_addons( $version ) {
		$dir = trailingslashit( WP_PLUGIN_DIR ) . 'buddyboss-addons';

		if ( is_dir( $dir ) ) {
			$this->markTestSkipped( 'A buddyboss-addons directory already exists in the test plugins folder.' );
		}

		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/buddyboss-addons.php', "<?php\n/**\n * Plugin Name: BuddyBoss Add-ons\n * Version: {$version}\n */\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->fake_addons_dir = $dir;
		wp_clean_plugins_cache( false );
	}

	/**
	 * Mark Add-ons active without running its code.
	 */
	protected function mark_addons_active() {
		update_option( 'active_plugins', array( BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ) );
	}

	/**
	 * Render the notice for the current screen and return its HTML.
	 *
	 * @param string $hook Notice hook to fire.
	 *
	 * @return string
	 */
	protected function render_notice( $hook = 'admin_notices' ) {
		set_current_screen( 'network_admin_notices' === $hook ? 'dashboard-network' : 'dashboard' );
		ob_start();
		bboss_addons_bundle_render_notice();
		$html = ob_get_clean();
		set_current_screen( 'front' );

		return $html;
	}

	/**
	 * The short-circuit seam overrides the entitlement decision before any
	 * Mothership call, in both directions.
	 */
	public function test_entitlement_pre_filter_override() {
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );
		$this->assertTrue( bboss_is_entitled_to_addons(), 'pre-filter true must force entitled' );
		remove_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );

		add_filter( 'bb_pre_is_entitled_to_addons', '__return_false' );
		$this->assertFalse( bboss_is_entitled_to_addons(), 'pre-filter false must force not-entitled' );
		remove_filter( 'bb_pre_is_entitled_to_addons', '__return_false' );
	}

	/**
	 * Already-active add-on: the migration short-circuits and writes none of the
	 * seven feature-settings keys, and raises no notice.
	 */
	public function test_migration_no_op_when_already_active_writes_no_settings() {
		$this->mark_addons_active();

		$written   = array();
		$callbacks = array();
		foreach ( $this->guarded_keys as $key ) {
			$cb = function ( $value ) use ( &$written, $key ) {
				$written[] = $key;
				return $value;
			};
			$callbacks[ $key ] = $cb;
			add_filter( "pre_update_option_{$key}", $cb );
			add_filter( "pre_add_option_{$key}", $cb );
		}

		bboss_install_addons_bundle_on_upgrade();

		foreach ( $this->guarded_keys as $key ) {
			remove_filter( "pre_update_option_{$key}", $callbacks[ $key ] );
			remove_filter( "pre_add_option_{$key}", $callbacks[ $key ] );
		}

		$this->assertSame( array(), $written, 'migration must not write any feature-settings option' );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_install_notice', false ), 'no notice for an active Add-ons' );
	}

	/**
	 * Not entitled: the migration returns without installing, activating or raising a notice.
	 */
	public function test_migration_skips_when_not_entitled() {
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_false' );

		bboss_install_addons_bundle_on_upgrade();

		$this->assertFalse( is_plugin_active( BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ), 'non-entitled site must not activate the add-on' );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_install_notice', false ), 'no notice without a licence that includes Add-ons' );
	}

	/**
	 * Entitled, Add-ons installed but inactive: the upgrade leaves it inactive and only
	 * raises the notice. Before, it called activate_plugin() on the upgrade request.
	 */
	public function test_migration_does_not_activate_installed_addons() {
		$this->install_fake_addons( '1.3.0' );
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );

		bboss_install_addons_bundle_on_upgrade();

		$this->assertFalse( is_plugin_active( BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ), 'the upgrade must not activate Add-ons' );
		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_install_notice', false ), 'the upgrade must raise the notice' );
		$this->assertSame( 'activate', bboss_addons_bundle_notice_get_state() );
	}

	/**
	 * Entitled, Add-ons not installed: no download is attempted; the notice offers install.
	 */
	public function test_migration_does_not_download_addons() {
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );

		bboss_install_addons_bundle_on_upgrade();

		$this->assertSame( array(), $this->downloads, 'the upgrade must not download Add-ons' );
		$this->assertSame( 'install', bboss_addons_bundle_notice_get_state() );
	}

	/**
	 * Nothing on admin_init updates Add-ons once an update was asked for.
	 */
	public function test_queued_update_does_not_run_on_admin_page_load() {
		$this->install_fake_addons( '1.2.0' );
		$this->mark_addons_active();
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );
		$package = function () {
			return array(
				'url'     => 'https://example.org/buddyboss-addons.zip',
				'version' => '9.9.9',
			);
		};
		add_filter( 'bb_addons_bundle_update_package', $package );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		self::set_current_user( $admin );
		$_SERVER['REQUEST_METHOD'] = 'GET';

		bboss_queue_addons_bundle_update();

		$this->assertFalse( has_action( 'admin_init', 'bb_maybe_run_queued_addons_bundle_update' ), 'no queued updater may be hooked on admin_init' );

		// Run every admin_init callback Platform hooks at the runner's old priority.
		global $wp_filter;
		if ( isset( $wp_filter['admin_init']->callbacks[100] ) ) {
			foreach ( $wp_filter['admin_init']->callbacks[100] as $callback ) {
				call_user_func( $callback['function'] );
			}
		}

		remove_filter( 'bb_addons_bundle_update_package', $package );

		$this->assertSame( array(), $this->downloads, 'an admin page load must not download Add-ons' );
		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_update_queued', false ), 'the update stays offered until the admin clicks' );
		$this->assertSame( 'update', bboss_addons_bundle_notice_get_state() );
	}

	/**
	 * The notice renders the install button for an admin, with the Mothership install
	 * action and the mosh_addons nonce, and nothing for an editor.
	 */
	public function test_install_notice_for_admin_not_editor() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'Single-site notice placement.' );
		}

		bboss_update_option( 'bb_addons_bundle_install_notice', 1 );

		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		self::set_current_user( $editor );
		$this->assertSame( '', $this->render_notice(), 'an editor must not see the notice' );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		self::set_current_user( $admin );
		$html = $this->render_notice();

		$this->assertStringContainsString( 'bb-addons-bundle-notice', $html );
		$this->assertStringContainsString( 'Install &amp; activate BuddyBoss Add-ons', $html );
		$actions = bboss_admin_settings_get_addon_ajax_actions();
		$this->assertStringContainsString( 'data-action="' . $actions['install'] . '"', $html );
		$this->assertStringContainsString( 'data-nonce="' . wp_create_nonce( 'mosh_addons' ) . '"', $html );
	}

	/**
	 * The update notice names the version this Platform asks for and posts to the
	 * Media "Update Plugin" handler with its nonce.
	 */
	public function test_update_notice_asks_for_required_version() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'Single-site notice placement.' );
		}

		$this->install_fake_addons( '1.2.0' );
		$this->mark_addons_active();
		bboss_update_option( 'bb_addons_bundle_update_queued', 1 );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		self::set_current_user( $admin );
		$html = $this->render_notice();

		$this->assertStringContainsString( 'Update BuddyBoss Add-ons', $html );
		$this->assertStringContainsString( esc_html( bboss_addons_bundle_notice_target_version() ), $html );
		$this->assertStringContainsString( 'data-action="bb_media_update_addons"', $html );
		$this->assertStringContainsString( 'data-nonce="' . wp_create_nonce( 'bb_admin_settings' ) . '"', $html );
	}

	/**
	 * The update flag clears once Add-ons reaches the version asked for, and the install
	 * flag once Add-ons is active.
	 */
	public function test_flags_clear_once_resolved() {
		$this->install_fake_addons( '99.0.0' );
		$this->mark_addons_active();
		bboss_update_option( 'bb_addons_bundle_install_notice', 1 );
		bboss_update_option( 'bb_addons_bundle_update_queued', 1 );

		$this->assertSame( '', bboss_addons_bundle_notice_get_state() );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_install_notice', false ) );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_update_queued', false ) );
	}

	/**
	 * With no flag set (a normal site) the notice check runs no database query; a flag
	 * set by the upgrade step is still found from the autoloaded options.
	 */
	public function test_state_check_without_flags_runs_no_query() {
		global $wpdb;

		$this->install_fake_addons( '1.0.0' );
		wp_load_alloptions();
		// No "not set" answer kept from an earlier read, as on a new request without a persistent object cache.
		wp_cache_delete( 'notoptions', 'options' );

		$queries = $wpdb->num_queries;
		$this->assertSame( '', bboss_addons_bundle_notice_get_state() );
		$this->assertSame( $queries, $wpdb->num_queries, 'no query when neither flag is set' );

		bboss_update_option( 'bb_addons_bundle_install_notice', 1 );
		$this->assertArrayHasKey( 'bb_addons_bundle_install_notice', wp_load_alloptions(), 'the flag is autoloaded' );

		$queries = $wpdb->num_queries;
		$this->assertSame( 'activate', bboss_addons_bundle_notice_get_state() );
		$this->assertSame( $queries, $wpdb->num_queries, 'a set flag is read from the autoloaded options' );
	}

	/**
	 * A flag row stored with autoload off (a database optimiser, manual tuning) is
	 * stored autoloaded again when the upgrade step raises it, so the notice sees it.
	 */
	public function test_upgrade_steps_autoload_an_existing_non_autoloaded_flag() {
		$this->install_fake_addons( '1.2.0' );
		$this->mark_addons_active();

		// Same value, autoload off: update_option() alone would leave the row as it is.
		add_option( 'bb_addons_bundle_update_queued', 1, '', false );
		$this->assertArrayNotHasKey( 'bb_addons_bundle_update_queued', wp_load_alloptions() );

		bboss_queue_addons_bundle_update();

		$this->assertArrayHasKey( 'bb_addons_bundle_update_queued', wp_load_alloptions(), 'the update flag is autoloaded again' );
		$this->assertNotEmpty( bboss_addons_bundle_notice_get_flag( 'bb_addons_bundle_update_queued' ) );
		$this->assertSame( 'update', bboss_addons_bundle_notice_get_state() );

		update_option( 'active_plugins', array() );
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_true' );
		add_option( 'bb_addons_bundle_install_notice', 1, '', false );
		$this->assertArrayNotHasKey( 'bb_addons_bundle_install_notice', wp_load_alloptions() );

		bboss_install_addons_bundle_on_upgrade();

		$this->assertArrayHasKey( 'bb_addons_bundle_install_notice', wp_load_alloptions(), 'the install flag is autoloaded again' );
		$this->assertSame( 'activate', bboss_addons_bundle_notice_get_state() );
	}

	/**
	 * Users who cannot run any offered action pay nothing for the notice (no plugin
	 * header scan, no plugin-state read) while the update flag is set, and a user who
	 * can activate but not update plugins gets no plugin header scan.
	 */
	public function test_notice_skips_state_work_for_users_who_cannot_act() {
		$this->install_fake_addons( '1.2.0' );
		$this->mark_addons_active();
		bboss_update_option( 'bb_addons_bundle_update_queued', 1 );

		$reads   = 0;
		$counter = function ( $value ) use ( &$reads ) {
			++$reads;
			return $value;
		};
		add_filter( 'option_active_plugins', $counter );

		$deny_update = function ( $caps, $cap ) {
			return 'update_plugins' === $cap ? array( 'do_not_allow' ) : $caps;
		};

		foreach ( array( 'subscriber', 'editor', 'administrator' ) as $role ) {
			$user = self::factory()->user->create( array( 'role' => $role ) );
			if ( 'administrator' === $role ) {
				if ( is_multisite() ) {
					grant_super_admin( $user );
				}
				// Can activate plugins but not update them, e.g. with DISALLOW_FILE_MODS.
				add_filter( 'map_meta_cap', $deny_update, 10, 2 );
			}
			self::set_current_user( $user );

			wp_clean_plugins_cache( false );
			$reads = 0;

			$this->assertSame( '', $this->render_notice(), "no notice for {$role}" );
			$this->assertFalse( (bool) wp_cache_get( 'plugins', 'plugins' ), "no plugin header scan for {$role}" );
			if ( 'administrator' !== $role ) {
				$this->assertSame( 0, $reads, "no plugin-state read for {$role}" );
			}
		}

		remove_filter( 'map_meta_cap', $deny_update, 10 );
		remove_filter( 'option_active_plugins', $counter );

		// The same administrator with update_plugins still gets the button.
		$this->assertStringContainsString( 'Update BuddyBoss Add-ons', $this->render_notice() );
		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_update_queued', false ), 'the flag stays for a user who can act' );
	}

	/**
	 * Network-activated Platform: the notice shows in Network Admin only, to a super admin.
	 */
	public function test_network_notice_placement() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$network_filter = function ( $value ) {
			$value[ bboss()->basename ] = time();
			return $value;
		};
		add_filter( 'pre_site_option_active_sitewide_plugins', function () use ( $network_filter ) {
			return $network_filter( array() );
		} );

		bboss_update_option( 'bb_addons_bundle_install_notice', 1 );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		self::set_current_user( $admin );
		$this->assertTrue( bboss_addons_bundle_notice_is_network() );
		$this->assertSame( '', $this->render_notice( 'network_admin_notices' ), 'a site admin who is not a super admin must not see it' );

		grant_super_admin( $admin );
		self::set_current_user( $admin );
		$this->assertSame( '', $this->render_notice( 'admin_notices' ), 'not on a site dashboard when Platform is network-activated' );
		$this->assertStringContainsString( 'Install &amp; activate BuddyBoss Add-ons', $this->render_notice( 'network_admin_notices' ) );

		remove_all_filters( 'pre_site_option_active_sitewide_plugins' );
	}

	/**
	 * Dismissing needs the nonce and the capability, and clears both flags.
	 */
	public function test_dismiss_requires_nonce_and_capability() {
		bboss_update_option( 'bb_addons_bundle_install_notice', 1 );
		bboss_update_option( 'bb_addons_bundle_update_queued', 1 );

		add_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
		add_filter( 'wp_doing_ajax', '__return_true' );

		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		self::set_current_user( $editor );
		$_REQUEST['nonce'] = wp_create_nonce( 'bb_dismiss_addons_bundle_notice' );
		$this->run_ajax( 'bb_addons_bundle_dismiss_notice' );
		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_install_notice', false ), 'an editor cannot dismiss it' );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		self::set_current_user( $admin );
		$_REQUEST['nonce'] = 'bad';
		$this->run_ajax( 'bb_addons_bundle_dismiss_notice' );
		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_install_notice', false ), 'a bad nonce cannot dismiss it' );

		$_REQUEST['nonce'] = wp_create_nonce( 'bb_dismiss_addons_bundle_notice' );
		$this->run_ajax( 'bb_addons_bundle_dismiss_notice' );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_install_notice', false ) );
		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_update_queued', false ) );

		unset( $_REQUEST['nonce'] );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'die_handler' ) );
	}

	/**
	 * Run an AJAX callback, swallowing its wp_die().
	 *
	 * @param callable $callback Callback.
	 */
	protected function run_ajax( $callback ) {
		ob_start();
		try {
			call_user_func( $callback );
		} catch ( WPDieException $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
		ob_end_clean();
	}

	/**
	 * Return a wp_die handler that throws.
	 *
	 * @return callable
	 */
	public function die_handler() {
		return array( $this, 'throw_die' );
	}

	/**
	 * Throw on wp_die().
	 *
	 * @param string $message Message.
	 *
	 * @throws WPDieException Always.
	 */
	public function throw_die( $message ) {
		throw new WPDieException( is_scalar( $message ) ? (string) $message : '' );
	}
}
