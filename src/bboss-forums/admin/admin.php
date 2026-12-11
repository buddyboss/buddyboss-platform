<?php

/**
 * Main Forums Admin Class
 *
 * @package BuddyBoss\Administration
 * @since bbPress (r2464)
 *
 * // @todo: Remove after 3 release. Legacy admin replaced by Settings 2.0 React UI.
 * // @see src/bboss-core/admin/bboss-admin-settings-forums.php
 * // @see src/bboss-core/admin/classes/class-bboss-admin-forums-ajax.php
 * // @see src/bboss-core/admin/classes/class-bboss-admin-topics-ajax.php
 * // @see src/bboss-core/admin/classes/class-bboss-admin-replies-ajax.php
 * // @see src/bboss-core/admin/classes/class-bboss-admin-topic-tags-ajax.php
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BBoss_BBP_Admin' ) ) :
	/**
	 * Loads Forums plugin admin area
	 *
	 * @since bbPress (r2464)
	 */
	#[\AllowDynamicProperties]
	class BBoss_BBP_Admin {

		/** Directory *************************************************************/

		/**
		 * @var string Path to the Forums admin directory
		 */
		public $admin_dir = '';

		/** URLs ******************************************************************/

		/**
		 * @var string URL to the Forums admin directory
		 */
		public $admin_url = '';

		/**
		 * @var string URL to the Forums images directory
		 */
		public $images_url = '';

		/**
		 * @var string URL to the Forums admin styles directory
		 */
		public $styles_url = '';

		/**
		 * @var string URL to the Forums admin js directory
		 */
		public $js_url = '';

		/** Capability ************************************************************/

		/**
		 * @var bool Minimum capability to access Tools and Settings
		 */
		public $minimum_capability = 'keep_gate';

		/** Separator *************************************************************/

		/**
		 * @var bool Whether or not to add an extra top level menu separator
		 */
		public $show_separator = false;

		/** Functions *************************************************************/

		/**
		 * The main Forums admin loader
		 *
		 * @since bbPress (r2515)
		 *
		 * @uses BBoss_BBP_Admin::setup_globals() Setup the globals needed
		 * @uses BBoss_BBP_Admin::includes() Include the required files
		 * @uses BBoss_BBP_Admin::setup_actions() Setup the hooks and actions
		 */
		public function __construct() {
			$this->setup_globals();
			$this->includes();
			$this->setup_actions();
		}

		/**
		 * Admin globals
		 *
		 * @since bbPress (r2646)
		 * @access private
		 */
		private function setup_globals() {
			$bbp              = bboss_forums();
			$this->admin_dir  = trailingslashit( $bbp->includes_dir . 'admin' ); // Admin path
			$this->admin_url  = trailingslashit( $bbp->includes_url . 'admin' ); // Admin url
			$this->images_url = trailingslashit( $this->admin_url . 'images' ); // Admin images URL
			$this->styles_url = trailingslashit( $this->admin_url . 'styles' ); // Admin styles URL
			$this->js_url     = trailingslashit( $this->admin_url . 'js' ); // Admin js URL
		}

		/**
		 * Include required files
		 *
		 * @since bbPress (r2646)
		 * @access private
		 */
		private function includes() {
			require $this->admin_dir . 'tools.php';
			// converter.php retired in BuddyBoss 3.1.0 — Forum Import
			// machinery moved to the buddyboss-tools plugin; legacy class names
			// resolve via the class_alias autoloader in
			// src/bboss-core/deprecated/buddyboss/3.0.0.php when Tools is active.
			require $this->admin_dir . 'functions.php';
			require $this->admin_dir . 'metaboxes.php';
			require $this->admin_dir . 'users.php';
		}

		/**
		 * Setup the admin hooks, actions and filters
		 *
		 * @since bbPress (r2646)
		 * @access private
		 *
		 * @uses add_action() To add various actions
		 * @uses add_filter() To add various filters
		 */
		private function setup_actions() {

			// Bail to prevent interfering with the deactivation process
			if ( bboss_bbp_is_deactivation() ) {
				return;
			}

			/** General Actions */

			add_action( 'bbp_admin_menu', array( $this, 'admin_menus' ) ); // Add menu item to settings menu
			add_action( 'bbp_admin_head', array( $this, 'admin_head' ) ); // Add some general styling to the admin area
			add_action( 'bbp_admin_notices', array( $this, 'activation_notice' ) ); // Add notice if not using a Forums theme
			add_action( 'bbp_register_admin_style', array( $this, 'register_admin_style' ) ); // Add green admin style
			add_action( 'bbp_register_admin_scripts', array( $this, 'register_admin_scripts' ) ); // Add admin scripts
			add_action( 'bbp_activation', array( $this, 'new_install' ) ); // Add menu item to settings menu
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) ); // Add enqueued CSS
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) ); // Add enqueued JS
			add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget_right_now' ) ); // Forums 'Right now' Dashboard widget
			add_action( 'admin_bar_menu', array( $this, 'admin_bar_about_link' ), 15 ); // Add a link to Forums about page to the admin bar

			/** Filters */

			// Modify Forums' admin links
			add_filter( 'plugin_action_links', array( $this, 'modify_plugin_action_links' ), 10, 2 );

			// Map settings capabilities
			add_filter( 'bbp_map_meta_caps', array( $this, 'map_settings_meta_caps' ), 10, 4 );

			// Remove Comments/Discussion metaboxes from reply post type.
			// The WP post editor is still accessible via direct URL even though
			// Settings 2.0 replaces the admin UI with React modals.
			add_action( 'admin_init', array( $this, 'bbp_remove_comments_discussion_meta_boxes' ), 9999 );

			/** Network Admin */

			// Add menu item to settings menu
			add_action( 'network_admin_menu', array( $this, 'network_admin_menus' ) );

			/** Dependencies */

			// Allow plugins to modify these actions
			do_action_ref_array( 'bbp_admin_loaded', array( &$this ) );
		}

		/**
		 * Remove Comments and Discussion metaboxes from the reply post type.
		 *
		 * Even though Settings 2.0 replaces the admin UI, the WP post editor
		 * is still accessible via direct URL. This prevents the Comments
		 * metabox from showing on reply edit screens.
		 *
		 * @since BuddyBoss 1.0.0
		 */
		public function bbp_remove_comments_discussion_meta_boxes() {
			remove_meta_box( 'commentstatusdiv', bboss_bbp_get_reply_post_type(), 'normal' );
			remove_meta_box( 'commentsdiv', bboss_bbp_get_reply_post_type(), 'normal' );
		}

		/**
		 * Add the admin menus
		 *
		 * @since bbPress (r2646)
		 * @since BuddyBoss 3.8.3 Checks the update request on the page's load action, before any output.
		 *
		 * @uses add_management_page() To add the Recount page in Tools section
		 * @uses add_options_page() To add the Forums settings page in Settings
		 *                           section
		 */
		public function admin_menus() {

			$hooks = array();

			// Forum Repair + Forum Import submenus retired in BuddyBoss 3.1.0 —
			// ?page=bbp-repair and ?page=bbp-converter both redirect to the
			// Settings 2.0 Tools tab via bb_redirect_bp_settings_before_permission_check().
			// Bail if plugin is not network activated
			if ( ! is_plugin_active_for_network( bboss_forums()->basename ) ) {
				return;
			}

			$hook = add_submenu_page(
				'index.php',
				__( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ),
				__( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ),
				'manage_network',
				'bbp-update',
				array( $this, 'update_screen' )
			);

			if ( $hook ) {
				add_action( 'load-' . $hook, array( $this, 'verify_update_request' ) );
			}
		}

		/**
		 * Add the network admin menus
		 *
		 * @since bbPress (r3689)
		 * @uses add_submenu_page() To add the Update Forums page in Updates
		 * @since BuddyBoss 3.8.3 Checks the update request on the page's load action, before any output.
		 */
		public function network_admin_menus() {

			// Bail if plugin is not network activated
			if ( ! is_plugin_active_for_network( bboss_forums()->basename ) ) {
				return;
			}

			$hook = add_submenu_page(
				'upgrade.php',
				__( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ),
				__( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ),
				'manage_network',
				'bbpress-update',
				array( $this, 'network_update_screen' )
			);

			if ( $hook ) {
				add_action( 'load-' . $hook, array( $this, 'verify_network_update_request' ) );
			}
		}

		/**
		 * Refuse a forged forum update request before the admin page prints anything.
		 *
		 * Runs on the page's `load-{hook}` action, so a missing or invalid nonce ends with the
		 * standard 403 response instead of an error printed inside the admin page.
		 *
		 * @since BuddyBoss 3.8.3
		 */
		public function verify_update_request() {
			self::verify_update_action( 'bbp-update' );
		}

		/**
		 * Refuse a forged network forum update request before the admin page prints anything.
		 *
		 * @since BuddyBoss 3.8.3
		 */
		public function verify_network_update_request() {
			self::verify_update_action( 'bbpress-update' );
		}

		/**
		 * Check the capability and nonce when the request asks to run an update.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string $action Update action name, also the nonce action.
		 */
		private static function verify_update_action( $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is checked below.
			$requested = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

			if ( $action !== $requested ) {
				return;
			}

			if ( ! current_user_can( 'manage_network' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'buddyboss-community-social-network-groups-forums' ), 403 );
			}

			check_admin_referer( $action );
		}

		/**
		 * If this is a new installation, create some initial forum content.
		 *
		 * @since bbPress (r3767)
		 * @return type
		 */
		public static function new_install() {
			if ( ! bboss_bbp_is_install() ) {
				return;
			}

			bboss_bbp_create_initial_content();
		}

		/**
		 * Maps settings capabilities
		 *
		 * @since bbPress (r4242)
		 *
		 * @param array  $caps Capabilities for meta capability
		 * @param string $cap Capability name
		 * @param int    $user_id User id
		 * @param mixed  $args Arguments
		 * @uses get_post() To get the post
		 * @uses apply_filters() Calls 'bbp_map_meta_caps' with caps, cap, user id and
		 *                        args
		 * @return array Actual capabilities for meta capability
		 */
		public static function map_settings_meta_caps( $caps = array(), $cap = '', $user_id = 0, $args = array() ) {

			// What capability is being checked?
			switch ( $cap ) {

				// BuddyBoss
				case 'bbp_settings_buddypress':
					if ( ( is_plugin_active( 'buddyboss-community-social-network-groups-forums/bp-loader.php' ) && defined( 'BBOSS_PLATFORM_VERSION' ) && bboss_is_root_blog() ) && is_super_admin() ) {
						$caps = array( bboss_forums()->admin->minimum_capability );
					} else {
						$caps = array( 'do_not_allow' );
					}

					break;

				// Akismet
				case 'bbp_settings_akismet':
					if ( ( is_plugin_active( 'akismet/akismet.php' ) && defined( 'AKISMET_VERSION' ) ) && is_super_admin() ) {
						$caps = array( bboss_forums()->admin->minimum_capability );
					} else {
						$caps = array( 'do_not_allow' );
					}

					break;

				// Forums
				case 'bbp_about_page': // About and Credits
				case 'bbp_tools_page': // Tools Page
				case 'bbp_tools_repair_page': // Tools - Repair Page
				case 'bbp_tools_import_page': // Tools - Import Page
				case 'bbp_tools_reset_page': // Tools - Reset Page
				case 'bbp_settings_page': // Settings Page
				case 'bbp_settings_users': // Settings - Users
				case 'bbp_settings_features': // Settings - Features
				case 'bbp_settings_theme_compat': // Settings - Theme compat
				case 'bbp_settings_root_slugs': // Settings - Root slugs
				case 'bbp_settings_single_slugs': // Settings - Single slugs
				case 'bbp_settings_user_slugs': // Settings - User slugs
				case 'bbp_settings_per_page': // Settings - Per page
				case 'bbp_settings_per_rss_page': // Settings - Per RSS page
					$caps = array( bboss_forums()->admin->minimum_capability );
					break;
			}

			return apply_filters( 'bbp_map_settings_meta_caps', $caps, $cap, $user_id, $args );
		}

		/**
		 * Register the importers
		 *
		 * @since bbPress (r2737)
		 *
		 * @uses apply_filters() Calls 'bbp_importer_path' filter to allow plugins
		 *                        to customize the importer script locations.
		 */
		public function register_importers() {

			// Leave if we're not in the import section
			if ( ! defined( 'WP_LOAD_IMPORTERS' ) ) {
				return;
			}

			// Load Importer API
			require_once ABSPATH . 'wp-admin/includes/import.php';

			// Load our importers
			$importers = apply_filters( 'bbp_importers', array( 'bbpress' ) );

			// Loop through included importers
			foreach ( $importers as $importer ) {

				// Allow custom importer directory
				$import_dir = apply_filters( 'bbp_importer_path', $this->admin_dir . 'importers', $importer );

				// Compile the importer path
				$import_file = trailingslashit( $import_dir ) . $importer . '.php';

				// If the file exists, include it
				if ( file_exists( $import_file ) ) {
					require $import_file;
				}
			}
		}

		/**
		 * Admin area activation notice
		 *
		 * Shows a nag message in admin area about the theme not supporting Forums
		 *
		 * @since bbPress (r2743)
		 *
		 * @uses current_user_can() To check notice should be displayed.
		 */
		public function activation_notice() {
			// @todo - something fun
		}

		/**
		 * Add Settings link to plugins area
		 *
		 * @since bbPress (r2737)
		 *
		 * @param array  $links Links array in which we would prepend our link
		 * @param string $file Current plugin basename
		 * @return array Processed links
		 */
		public static function modify_plugin_action_links( $links, $file ) {

			// Return normal links if not Forums
			if ( plugin_basename( bboss_forums()->file ) !== $file ) {
				return $links;
			}

			// New links to merge into existing links
			$new_links = array();

			// Settings page link
			if ( current_user_can( 'bbp_settings_page' ) ) {
				$new_links['settings'] = '<a href="' . esc_url( add_query_arg( array( 'page' => 'bbpress' ), admin_url( 'options-general.php' ) ) ) . '">' . esc_html__( 'Settings', 'buddyboss-community-social-network-groups-forums' ) . '</a>';
			}

			// About page link
			if ( current_user_can( 'bbp_about_page' ) ) {
				$new_links['about'] = '<a href="' . esc_url( add_query_arg( array( 'page' => 'bbp-about' ), admin_url( 'index.php' ) ) ) . '">' . esc_html__( 'About', 'buddyboss-community-social-network-groups-forums' ) . '</a>';
			}

			// Add a few links to the existing links array
			return array_merge( $links, $new_links );
		}

		/**
		 * Add the 'Right now in Forums' dashboard widget
		 *
		 * @since bbPress (r2770)
		 *
		 * @uses wp_add_dashboard_widget() To add the dashboard widget
		 */
		public static function dashboard_widget_right_now() {
			wp_add_dashboard_widget( 'bbp-dashboard-right-now', __( 'Right Now in Forums', 'buddyboss-community-social-network-groups-forums' ), 'bboss_bbp_dashboard_widget_right_now' );
		}

		/**
		 * Add a link to about popup for BuddyBoss in the admin bar.
		 *
		 * @since bbPress (r5136)
		 *
		 * @param WP_Admin_Bar $wp_admin_bar
		 */
		public function admin_bar_about_link( $wp_admin_bar ) {
			if ( is_user_logged_in() ) {
				$wp_admin_bar->add_menu(
					array(
						'parent' => 'wp-logo',
						'id'     => 'bbp-about',
						'title'  => esc_html__( 'About BuddyBoss', 'buddyboss-community-social-network-groups-forums' ),
						'href'   => esc_url( bboss_get_admin_url( '?hello=buddyboss' ) ),
					)
				);
			}
		}

		/**
		 * Enqueue any admin scripts we might need
		 *
		 * @since bbPress (r5224)
		 */
		public function enqueue_styles() {
			// Skip legacy bbPress admin CSS on Settings 2.0 page — React UI has its own styles.
			if ( function_exists( 'bboss_register_feature' ) ) {
				$screen = get_current_screen();
				if ( ! empty( $screen->id ) && false !== strpos( $screen->id, 'bb-settings' ) ) {
					return;
				}
			}

			wp_enqueue_style( 'bbp-admin-css' );
		}

		/**
		 * Enqueue any admin scripts we might need
		 *
		 * @since bbPress (r4260)
		 */
		public function enqueue_scripts() {
			// Scripts are registered in register_admin_scripts() and
			// enqueued on the specific admin pages that need them.
		}

		/**
		 * Remove the individual recount and converter menus.
		 * They are grouped together by h2 tabs
		 *
		 * @since bbPress (r2464)
		 *
		 * @uses remove_submenu_page() To remove menu items with alternat navigation
		 */
		public function admin_head() {
			remove_submenu_page( 'admin.php', 'bbp-reset' );
			remove_submenu_page( 'index.php', 'bbp-about' );
			remove_submenu_page( 'index.php', 'bbp-credits' );
		}

		/**
		 * Registers the Forums admin color scheme
		 *
		 * Because wp-content can exist outside of the WordPress root there is no
		 * way to be certain what the relative path of the admin images is.
		 * We are including the two most common configurations here, just in case.
		 *
		 * @since bbPress (r2521)
		 *
		 * @uses wp_admin_css_color() To register the color scheme
		 */
		public function register_admin_style() {

			// RTL and/or minified
			$suffix = is_rtl() ? '-rtl' : '';
			// $suffix .= defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

			wp_register_style(
				'bbp-admin-css',
				$this->styles_url . 'admin.min.css',
				array( 'dashicons' ),
				bboss_get_version()
			);

			// Mint
			wp_admin_css_color(
				'bbp-mint',
				esc_html__( 'Mint', 'buddyboss-community-social-network-groups-forums' ),
				$this->styles_url . 'mint' . $suffix . '.css',
				array( '#4f6d59', '#33834e', '#5FB37C', '#81c498' ),
				array(
					'base'    => '#f1f3f2',
					'focus'   => '#fff',
					'current' => '#fff',
				)
			);

			// Evergreen
			wp_admin_css_color(
				'bbp-evergreen',
				esc_html__( 'Evergreen', 'buddyboss-community-social-network-groups-forums' ),
				$this->styles_url . 'evergreen' . $suffix . '.css',
				array( '#324d3a', '#446950', '#56b274', '#324d3a' ),
				array(
					'base'    => '#f1f3f2',
					'focus'   => '#fff',
					'current' => '#fff',
				)
			);

			// Bail if already using the fresh color scheme
			if ( 'fresh' === get_user_option( 'admin_color' ) ) {
				return;
			}

			// Force 'colors-fresh' dependency
			global $wp_styles;
			$wp_styles->registered['colors']->deps[] = 'colors-fresh';
		}

		/**
		 * Registers the bbPress admin color schemes
		 *
		 * Because wp-content can exist outside of the WordPress root there is no
		 * way to be certain what the relative path of the admin images is.
		 * We are including the two most common configurations here, just in case.
		 *
		 * @since 2.6.0 bbPress (r2521)
		 */
		public function register_admin_scripts() {
			// Forum Import script (`bbp-converter`) retired in BuddyBoss 3.1.0 —
			// admin/js/converter.js was deleted alongside the legacy admin page.
		}


		/** Updaters **************************************************************/

		/**
		 * Update all forums across all sites
		 *
		 * @since bbPress (r3689)
		 * @since BuddyBoss 3.8.3 Runs the updater only with the `manage_network` capability and a valid nonce.
		 *
		 * @uses get_blog_option()
		 * @uses wp_remote_get()
		 */
		public static function update_screen() {

			// Get action
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

			// Running the updater needs the menu's capability and the nonce from the Update button.
			if ( 'bbp-update' === $action ) {
				if ( ! current_user_can( 'manage_network' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'buddyboss-community-social-network-groups-forums' ), 403 );
				}

				check_admin_referer( 'bbp-update' );
			}
			?>

			<div class="wrap">
				<div id="icon-edit" class="icon32 icon32-posts-topic"><br /></div>
				<h2><?php esc_html_e( 'Update Forum', 'buddyboss-community-social-network-groups-forums' ); ?></h2>

				<?php

				// Taking action
				switch ( $action ) {
					case 'bbp-update':
						// Run the full updater
						bboss_bbp_version_updater();
						?>

						<p><?php esc_html_e( 'All done!', 'buddyboss-community-social-network-groups-forums' ); ?></p>
						<a class="button" href="index.php?page=bbp-update"><?php esc_html_e( 'Go Back', 'buddyboss-community-social-network-groups-forums' ); ?></a>

						<?php

						break;

					case 'show':
					default:
						?>

						<p><?php esc_html_e( 'You can update your forum through this page. Hit the link below to update.', 'buddyboss-community-social-network-groups-forums' ); ?></p>
						<p><a class="button" href="<?php echo esc_url( wp_nonce_url( 'index.php?page=bbp-update&action=bbp-update', 'bbp-update' ) ); ?>"><?php esc_html_e( 'Update Forum', 'buddyboss-community-social-network-groups-forums' ); ?></a></p>

						<?php
						break;

				}
				?>

			</div>
			<?php
		}

		/**
		 * Update all forums across all sites
		 *
		 * @since bbPress (r3689)
		 * @since BuddyBoss 3.8.3 Runs the updater only with the `manage_network` capability and a valid nonce.
		 * @since BuddyBoss [BBVERSION] Its links open the screen at network/admin.php?page=bbpress-update, where it is served,
		 *                              instead of update-core.php, which answers 404 for it.
		 *
		 * @uses get_blog_option()
		 * @uses wp_remote_get()
		 */
		public static function network_update_screen() {
			$bbp_db = bboss_bbp_db();

			// Get action
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

			// Running the updater needs the menu's capability and the nonce carried by the
			// Update button, the Next link and the automatic redirect to the next batch.
			if ( 'bbpress-update' === $action ) {
				if ( ! current_user_can( 'manage_network' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'buddyboss-community-social-network-groups-forums' ), 403 );
				}

				check_admin_referer( 'bbpress-update' );
			}
			?>

			<div class="wrap">
				<div id="icon-edit" class="icon32 icon32-posts-topic"><br /></div>
				<h2><?php esc_html_e( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ); ?></h2>

				<?php

				// Taking action
				switch ( $action ) {
					case 'bbpress-update':
						// Site counter
						$n = isset( $_GET['n'] ) ? intval( $_GET['n'] ) : 0;

						// Get blogs 5 at a time
						$blogs = $bbp_db->get_results( "SELECT * FROM {$bbp_db->blogs} WHERE site_id = '{$bbp_db->siteid}' AND spam = '0' AND deleted = '0' AND archived = '0' ORDER BY registered DESC LIMIT {$n}, 5", ARRAY_A );

						// No blogs so all done!
						if ( empty( $blogs ) ) :
							?>

					<p><?php esc_html_e( 'All done!', 'buddyboss-community-social-network-groups-forums' ); ?></p>
					<a class="button" href="<?php echo esc_url( network_admin_url( 'admin.php?page=bbpress-update' ) ); ?>"><?php esc_html_e( 'Go Back', 'buddyboss-community-social-network-groups-forums' ); ?></a>

							<?php

							// Still have sites to loop through
					else :
						?>

					<ul>

						<?php
						foreach ( (array) $blogs as $details ) :

							$siteurl = get_blog_option( $details['blog_id'], 'siteurl' );
							?>

							<li><?php echo esc_url( $siteurl ); ?></li>

							<?php

							// Get the response of the Forums update on this site
							$response = wp_remote_get(
								trailingslashit( $siteurl ) . 'wp-admin/index.php?page=bbp-update&action=bbp-update',
								array(
									'timeout'     => 30,
									'httpversion' => '1.1',
								)
							);

							// Site errored out, no response?
							if ( is_wp_error( $response ) ) {
								/* translators: 1: site URL, 2: error message. */
								wp_die( wp_kses_post( sprintf( __( 'Warning! Problem updating %1$s. Your server may not be able to connect to sites running on it. Error message: <em>%2$s</em>', 'buddyboss-community-social-network-groups-forums' ), esc_url( $siteurl ), esc_html( $response->get_error_message() ) ) ) );
							}

							// Switch to the new blog
							switch_to_blog( $details['blog_id'] );

							$basename = bboss_forums()->basename;

							// Run the updater on this site
							if ( is_plugin_active_for_network( $basename ) || is_plugin_active( $basename ) ) {
								bboss_bbp_version_updater();
							}

							// restore original blog
							restore_current_blog();

							// Do some actions to allow plugins to do things too
							do_action( 'after_bbpress_upgrade', $response );
							do_action( 'bbp_upgrade_site', $details['blog_id'] );

							endforeach;
						?>

					</ul>

						<?php
						$next_url = wp_nonce_url( network_admin_url( 'admin.php?page=bbpress-update&action=bbpress-update&n=' . ( $n + 5 ) ), 'bbpress-update' );
						?>
					<p>
						<?php esc_html_e( 'If your browser doesn\'t start loading the next page automatically, click this link:', 'buddyboss-community-social-network-groups-forums' ); ?>
						<a class="button" href="<?php echo esc_url( $next_url ); ?>"><?php esc_html_e( 'Next Forums', 'buddyboss-community-social-network-groups-forums' ); ?></a>
					</p>
						<?php
						/*
						 * Load the next batch of five sites automatically. The address carries the
						 * nonce the updater checks; it is JSON-encoded into the script.
						 */
						$bbp_next_batch_js = sprintf(
							'function nextpage() { location.href = %s; } setTimeout( nextpage, 250 );',
							wp_json_encode( esc_url_raw( html_entity_decode( $next_url ) ) )
						);
						wp_print_inline_script_tag( $bbp_next_batch_js );

					endif;

						break;

					case 'show':
					default:
						?>

					<p><?php esc_html_e( 'You can update all the forums on your network through this page. It works by calling the update script of each site automatically. Hit the link below to update.', 'buddyboss-community-social-network-groups-forums' ); ?></p>
					<p><a class="button" href="<?php echo esc_url( wp_nonce_url( network_admin_url( 'admin.php?page=bbpress-update&action=bbpress-update' ), 'bbpress-update' ) ); ?>"><?php esc_html_e( 'Update Forums', 'buddyboss-community-social-network-groups-forums' ); ?></a></p>

						<?php
						break;

				}
				?>

			</div>
			<?php
		}
	}
endif; // class_exists check

/**
 * Setup Forums Admin
 *
 * @since bbPress (r2596)
 *
 * @uses BBoss_BBP_Admin
 */
function bboss_bbp_admin() {
	bboss_forums()->admin = new BBoss_BBP_Admin();
	// BBP_Converter retired from Platform in BuddyBoss 3.1.0; the moved
	// orchestrator lives in buddyboss-tools. Any code still referencing
	// bbpress()->admin->converter will see null — third-party callers should
	// migrate to BB_Tools_BBP_Converter or rely on the legacy class_alias in
	// bboss-core/deprecated/buddyboss/3.0.0.php.
}
