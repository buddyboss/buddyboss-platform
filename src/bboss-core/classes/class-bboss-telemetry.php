<?php
/**
 * Telemetry class.
 *
 * @since   BuddyBoss 2.7.40
 * @package BuddyBoss\Core
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BBoss_Telemetry' ) ) {

	/**
	 * BuddyBoss Telemetry object.
	 *
	 * @since BuddyBoss 2.7.40
	 */
	class BBoss_Telemetry {

		/**
		 * The single instance of the class.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @var self
		 */
		private static $instance = null;

		/**
		 * Global $wpdb object.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @var wpdb
		 */
		public static $wpdb;

		/**
		 * Telemetry Option.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @var bb_telemetry_option
		 */
		public static $bb_telemetry_option;

		/**
		 * Get the instance of this class.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return BBoss_Telemetry|null
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Constructor method.
		 *
		 * @since BuddyBoss 2.7.40
		 */
		public function __construct() {
			global $wpdb;
			self::$wpdb = $wpdb;

			/**
			 * Filters the telemetry reporting mode.
			 *
			 * Pro uses this to force 'complete' mode for paid users. Builds without
			 * "complete" reporting (the WordPress.org edition) let it switch
			 * telemetry off, never on or up (see below).
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param string $mode Telemetry mode: 'complete', 'anonymous', or 'disable'.
			 */
			self::$bb_telemetry_option = apply_filters( 'bb_advanced_telemetry_reporting_value', bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' ) );

			/*
			 * Builds without "complete" reporting (the WordPress.org edition) keep
			 * telemetry strictly opt-in: it runs only when an administrator saved
			 * "Share usage data". The filter above may still switch it off, but
			 * never on or up, and a stored "complete" value is read as "disable".
			 */
			$bb_telemetry_opt_in_only = true;

			if ( $bb_telemetry_opt_in_only ) {
				add_filter( 'option_bb_advanced_telemetry_reporting', array( __CLASS__, 'bb_telemetry_opt_in_mode' ) );

				$bb_telemetry_saved_mode   = bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' );
				self::$bb_telemetry_option = ( 'anonymous' === $bb_telemetry_saved_mode && 'disable' !== self::$bb_telemetry_option ) ? 'anonymous' : 'disable';
			}

			// Schedule the CRON event only if it's not already scheduled.
			if ( ! wp_next_scheduled( 'bb_telemetry_report_cron_event' ) ) {
				wp_schedule_event(
					strtotime( 'next Sunday midnight' ),
					'weekly',
					'bb_telemetry_report_cron_event'
				);
			}

			// Schedule the single event in next 10 minute.
			if ( ! bboss_get_option( 'bb_telemetry_report_single_cron_event_scheduled', 0 ) && ! wp_next_scheduled( 'bb_telemetry_report_single_cron_event' ) ) {
				wp_schedule_single_event( time() + ( 10 * MINUTE_IN_SECONDS ), 'bb_telemetry_report_single_cron_event' );
				bboss_update_option( 'bb_telemetry_report_single_cron_event_scheduled', 1 );
			}

			$this->setup_actions();
		}

		/**
		 * Setup actions for telemetry reporting.
		 *
		 * @since BuddyBoss 2.7.40
		 */
		public function setup_actions() {
			add_action( 'bb_telemetry_report_cron_event', array( $this, 'bb_send_telemetry_report_to_analytics' ) );
			add_action( 'bb_telemetry_report_single_cron_event', array( $this, 'bb_send_telemetry_report_to_analytics' ) );
			add_action( 'bb_telemetry_report_retry_event', array( $this, 'bb_send_telemetry_report_to_analytics' ) );
			// The "Help us improve BuddyBoss" admin notice: not shown by the WordPress.org edition, where telemetry
			// stays off until an administrator turns it on in the settings.
		}

		/**
		 * Read a stored telemetry mode without "complete" reporting.
		 *
		 * Used only by builds without "complete" reporting (the WordPress.org
		 * edition), so a "complete" value saved by an earlier install is shown
		 * and treated as "disable" rather than as consent.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param mixed $mode Stored telemetry mode.
		 *
		 * @return mixed Stored mode, or 'disable' instead of 'complete'.
		 */
		public static function bb_telemetry_opt_in_mode( $mode ) {
			return ( 'complete' === $mode ) ? 'disable' : $mode;
		}

		/**
		 * Send telemetry data to the analytics site when the CRON job is triggered.
		 *
		 * @since BuddyBoss 2.7.40
		 */
		public function bb_send_telemetry_report_to_analytics() {
			if (
				'disable' === self::$bb_telemetry_option ||
				! $this->bb_whitelist_domain_for_telemetry()
			) {
				return;
			}

			$data    = $this->bb_collect_site_data();
			// Plain URL (disclosed under "External services" in readme.txt); TLS is verified
			// (WordPress default) because this is a remote server, not a loopback request.
			$api_url = 'https://analytics.buddyboss.com/wp-json/wp/v1/bb-telemetry';
			$args    = array(
				'headers'  => array(
					'Accept'       => 'application/json;ver=1.0',
					'Content-Type' => 'application/json; charset=UTF-8',
					'Site-URL'     => get_site_url(),
				),
				'timeout'  => 10,
				'blocking' => true,
				'body'     => wp_json_encode( $data ),
			);

			$raw_response = wp_safe_remote_post( $api_url, $args );
			if ( is_wp_error( $raw_response ) ) {
				$this->bb_record_delivery_failure( $raw_response->get_error_message() );
				unset( $data, $api_url, $args );

				return $raw_response;
			}

			$response_code = wp_remote_retrieve_response_code( $raw_response );
			if ( 200 !== $response_code ) {
				$this->bb_record_delivery_failure( 'HTTP ' . $response_code . ' ' . wp_remote_retrieve_response_message( $raw_response ) );
				unset( $data, $api_url, $args );

				return new WP_Error( 'server_error', wp_remote_retrieve_response_message( $raw_response ) );
			}

			$this->bb_record_delivery_success();
			unset( $data, $api_url, $args, $raw_response );

			return true;
		}

		/**
		 * Generate or retrieve a unique UUID.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return string The unique UUID.
		 */
		public function bb_uuid() {
			$uuid_key = 'bb-telemetry-uuid';
			$uuid     = bboss_get_option( $uuid_key );

			if ( empty( $uuid ) ) {
				$uuid = md5( uniqid() . site_url() );
				bboss_update_option( $uuid_key, $uuid );
			}

			unset( $uuid_key );

			return $uuid;
		}

		/**
		 * Collect site data for telemetry reporting.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return array An array of collected site data.
		 */
		public function bb_collect_site_data() {
			$bb_telemetry_data = array(
				'site_url'      => site_url(),
				'admin_url'     => admin_url(),
				'wp_version'    => get_bloginfo( 'version' ),
				'php_version'   => phpversion(),
				'mysql_version' => self::$wpdb->db_version(),
				'db_provider'   => self::$wpdb->dbhost,
				'os'            => php_uname( 's' ),
				'webserver'     => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
				'plugins'       => $this->bb_get_plugins_data(),
				'themes'        => $this->bb_get_themes_data(),
				'is_multisite'  => is_multisite(),
			);

			// Date this site switched from the WordPress.org edition. Sent on every report, empty when it never ran that edition.
			$bb_telemetry_data['bb_wporg_origin'] = (string) get_site_option( 'bb_wporg_origin', '' );

			$bb_telemetry_data = $this->bb_telemetry_platform_data( $bb_telemetry_data );

			if ( function_exists( 'bb_telemetry_platform_pro_data' ) ) {
				$bb_telemetry_data = bb_telemetry_platform_pro_data( $bb_telemetry_data );
			}

			if ( function_exists( 'bb_telemetry_theme_data' ) ) {
				$bb_telemetry_data = bb_telemetry_theme_data( $bb_telemetry_data );
			}

			if ( function_exists( 'bbapp_telemetry_data' ) ) {
				$bb_telemetry_data = bbapp_telemetry_data( $bb_telemetry_data );
			}

			/*
			 * Builds without "complete" reporting (the WordPress.org edition) send no
			 * personal data or credentials, whatever a contributor above added: the
			 * admin email (BuddyBoss App adds it unconditionally), the legacy licence
			 * option with its keys (Platform Pro and the Theme), a licence key added
			 * through `bb_telemetry_license_data`, and the App's connection token,
			 * AppCenter account id and app id. The database host name goes too: on
			 * managed hosting it can name the server or the customer account, which
			 * "anonymous" does not promise. This runs after every contributor and
			 * filter that can touch the payload.
			 */
			$bb_telemetry_scrub_private = true;

			if ( $bb_telemetry_scrub_private ) {
				foreach ( array( 'admin_email', 'bboss_updater_saved_licenses', 'app_key', 'vendor_id', 'app_id', 'db_provider' ) as $bb_telemetry_private_key ) {
					unset( $bb_telemetry_data[ $bb_telemetry_private_key ] );
				}

			}

			/*
			 * Delivery health, recorded by the send path. Built before this send
			 * runs, so `last_success` is the PREVIOUS successful delivery — on
			 * arrival it tells the receiver exactly how long the site was dark,
			 * which is what separates "cron or egress was broken" from "opted
			 * out" for any site that eventually reports again.
			 */
			$bb_telemetry_data['bb_telemetry_delivery'] = $this->bb_get_delivery_status();

			$result = array(
				'uuid' => $this->bb_uuid(),
				'data' => $bb_telemetry_data,
			);

			unset( $bb_telemetry_data );

			return $result;
		}

		/**
		 * Retrieves the list of installed plugins along with their name, slug, version, and activation status.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return array List of plugins with 'name', 'slug', 'version', and 'active' keys.
		 */
		public function bb_get_plugins_data() {
			// WP-Cron loads no admin includes, so without this the weekly send
			// reported an empty plugin list with every `active` flag false on
			// sites where nothing else happened to have loaded plugin.php.
			if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$plugin_list = function_exists( 'get_plugins' ) ? get_plugins() : array();
			wp_cache_delete( 'plugins', 'plugins' );

			$plugins = array();
			if ( ! empty( $plugin_list ) ) {
				foreach ( $plugin_list as $slug => $info ) {
					$plugins[] = array(
						'name'    => $info['Name'],
						'slug'    => $slug,
						'version' => $info['Version'],
						'active'  => function_exists( 'is_plugin_active' ) && is_plugin_active( $slug ),
					);
				}
			}

			unset( $plugin_list );

			return $plugins;
		}

		/**
		 * Retrieves data for the active theme, including the parent theme if a child theme is active.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return array List of themes with 'name', 'stylesheet', 'version', and 'template' keys.
		 */
		public function bb_get_themes_data() {
			$theme  = function_exists( 'wp_get_theme' ) ? wp_get_theme() : null;
			$themes = $theme ? $this->get_theme_data( $theme ) : array();

			// Check if the active theme is a child theme and retrieve the parent theme data.
			if ( function_exists( 'is_child_theme' ) && is_child_theme() && $theme ) {
				$themes[] = $this->get_theme_data( wp_get_theme( $theme->get( 'Template' ) ) );
			}

			unset( $theme );

			return $themes;
		}

		/**
		 * Retrieves specific data from the provided theme object.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @param WP_Theme $theme Theme object.
		 *
		 * @return array Array containing the 'name', 'stylesheet', 'version', and 'template' of the theme.
		 */
		public function get_theme_data( $theme ) {
			if ( ! $theme ) {
				return array();
			}

			return array(
				'name'       => $theme->get( 'Name' ),
				'stylesheet' => $theme->get_stylesheet(),
				'version'    => $theme->get( 'Version' ),
				'template'   => $theme->get( 'Template' ),
			);
		}

		/**
		 * Check if the domain is allowlisted for telemetry data.
		 *
		 * @since BuddyBoss 2.7.40
		 * @since BuddyBoss 3.4.3 Reads the host from `site_url()` instead of
		 *              `$_SERVER['SERVER_NAME']` (which is empty under WP-Cron, where
		 *              telemetry actually sends from), checks a filterable domain
		 *              allowlist (`bb_telemetry_whitelist_domains`) anchored to
		 *              hostname boundaries, and delegates dev/staging detection to
		 *              `BB_DRM_Helper::is_dev_environment()`, whose matching is
		 *              anchored to whole hostname labels — a naive substring check
		 *              excluded real sites such as `nhs.devon.gov.uk` (matched `.dev`).
		 *
		 * @return bool True if the domain is not allowlisted, false otherwise.
		 */
		public function bb_whitelist_domain_for_telemetry() {
			$host = wp_parse_url( site_url(), PHP_URL_HOST );
			$host = is_string( $host ) ? strtolower( $host ) : '';

			// No host identity at all — do not report rather than fail open.
			if ( '' === $host ) {
				return false;
			}

			// Check for the test domain.
			if ( defined( 'WP_TESTS_DOMAIN' ) && WP_TESTS_DOMAIN === $host ) {
				return false;
			}

			/**
			 * Filters the domains excluded from telemetry reporting.
			 *
			 * Each entry is matched against the site host as an exact hostname
			 * or as a suffix on a label boundary — `ddev.site` also excludes
			 * `platform.ddev.site`, but never `notddev.site`. A leading dot is
			 * optional; bare TLD entries such as `test` exclude that TLD.
			 *
			 * @since BuddyBoss 3.4.3
			 *
			 * @param array $whitelist_domain Hostnames or domain suffixes to exclude.
			 */
			$whitelist_domain = apply_filters(
				'bb_telemetry_whitelist_domains',
				array(
					'localhost',
					'test',
					'dev',
					'local',
					'ddev.site',
					'rapydapps.cloud',
				)
			);

			foreach ( $whitelist_domain as $domain ) {
				$domain = strtolower( ltrim( trim( (string) $domain ), '.' ) );
				if ( '' === $domain ) {
					continue;
				}

				if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
					return false; // Exclude allowlisted domains.
				}
			}


			// Fallback when DRM is unavailable: the one legacy rule the list
			// above does not express — a `staging.` host prefix.
			if ( 0 === strpos( $host, 'staging.' ) ) {
				return false;
			}

			return true; // Allow telemetry data to be sent for non-allowlisted domains.
		}

		/**
		 * Get the delivery-health record for telemetry sends.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @return array {
		 *     @type string $last_attempt         GMT datetime of the last send attempt, empty if never.
		 *     @type string $last_success         GMT datetime of the last successful delivery, empty if never.
		 *     @type int    $consecutive_failures Failed attempts since the last success.
		 *     @type string $last_error           Truncated message from the most recent failure.
		 * }
		 */
		public function bb_get_delivery_status() {
			$status = bboss_get_option( 'bb_telemetry_delivery', array() );

			return wp_parse_args(
				is_array( $status ) ? $status : array(),
				array(
					'last_attempt'         => '',
					'last_success'         => '',
					'consecutive_failures' => 0,
					'last_error'           => '',
				)
			);
		}

		/**
		 * Record a successful telemetry delivery.
		 *
		 * Clears the failure streak and any pending retry so a stale retry
		 * cannot fire after recovery.
		 *
		 * @since BuddyBoss 3.4.3
		 */
		protected function bb_record_delivery_success() {
			$retry_timestamp = wp_next_scheduled( 'bb_telemetry_report_retry_event' );
			if ( $retry_timestamp ) {
				wp_unschedule_event( $retry_timestamp, 'bb_telemetry_report_retry_event' );
			}

			$now = gmdate( 'Y-m-d H:i:s' );
			bboss_update_option(
				'bb_telemetry_delivery',
				array(
					'last_attempt'         => $now,
					'last_success'         => $now,
					'consecutive_failures' => 0,
					'last_error'           => '',
				)
			);
		}

		/**
		 * Record a failed telemetry delivery and schedule a bounded retry.
		 *
		 * The first three consecutive failures schedule a retry 1, 4 and 12
		 * hours out. Beyond that no intra-cycle retries are scheduled — a site
		 * whose egress is permanently blocked just keeps its weekly attempt —
		 * and any recovery resets the ladder.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param string $error_message Why the delivery failed.
		 */
		protected function bb_record_delivery_failure( $error_message ) {
			$status                         = $this->bb_get_delivery_status();
			$status['last_attempt']         = gmdate( 'Y-m-d H:i:s' );
			$status['consecutive_failures'] = (int) $status['consecutive_failures'] + 1;
			$status['last_error']           = substr( (string) $error_message, 0, 200 );

			bboss_update_option( 'bb_telemetry_delivery', $status );

			$retry_delays = array(
				1 => HOUR_IN_SECONDS,
				2 => 4 * HOUR_IN_SECONDS,
				3 => 12 * HOUR_IN_SECONDS,
			);

			if (
				isset( $retry_delays[ $status['consecutive_failures'] ] ) &&
				! wp_next_scheduled( 'bb_telemetry_report_retry_event' )
			) {
				wp_schedule_single_event( time() + $retry_delays[ $status['consecutive_failures'] ], 'bb_telemetry_report_retry_event' );
			}
		}

		/**
		 * Get the telemetry platform options.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @param array $bb_telemetry_data Telemetry options.
		 *
		 * @return array Telemetry options.
		 */
		public function bb_telemetry_platform_data( $bb_telemetry_data ) {
			global $wpdb;
			$bb_telemetry_data = ! empty( $bb_telemetry_data ) ? $bb_telemetry_data : array();

			// Include and collect report metrics.
			$report_metrics_file = __DIR__ . '/class-bboss-report-metrics.php';
			if ( file_exists( $report_metrics_file ) ) {
				require_once $report_metrics_file;
				if ( class_exists( 'BBoss_Report_Metrics' ) ) {
					$bb_telemetry_data['bb_report_metrics'] = BBoss_Report_Metrics::collect();
				}
			}

			// Filterable list of BuddyBoss Community options to fetch from the database.
			$bb_platform_db_options = apply_filters(
				'bb_telemetry_platform_options',
				array(
					'bb-active-features',
					'bb_presence_interval_mu',
					'bb_presence_time_span_mu',
					'bb_profile_slug_format',
					'bb_reaction_mode',
					'_bb_enable_activity_schedule_posts',
					'_bb_enable_activity_comment_threading',
					'_bb_activity_comment_threading_depth',
					'_bb_enable_activity_comments',
					'_bb_activity_comment_visibility',
					'_bb_activity_comment_loading',
					'bb_activity_load_type',
					'bb_directory_load_type',
					'bb_ajax_request_page_load',
					'bb_load_activity_per_request',
					'_bp_enable_activity_like',
					'_bb_enable_activity_pinned_posts',
					'_bbp_db_version',
					'bp-display-name-format',
					'bp-member-type-enable-disable',
					'bp-member-type-display-on-profile',
					'bp-disable-avatar-uploads',
					'bp-disable-group-type-creation',
					'bp-disable-account-deletion',
					'bp-enable-private-network',
					'bp_activity_favorites',
					'bp-enable-site-registration',
					'allow-custom-registration',
					'register-page-url',
					'_bp_enable_activity_autoload',
					'_bp_enable_activity_follow',
					'_bp_enable_activity_link_preview',
					'bp_media_profiles_emoji_support',
					'bp_media_groups_emoji_support',
					'bp_media_messages_emoji_support',
					'bp_media_forums_emoji_support',
					'bp_media_profiles_gif_support',
					'bp_media_groups_gif_support',
					'bp_media_messages_gif_support',
					'bp_media_forums_gif_support',
					'bp_search_members',
					'bp_search_number_of_results',
					'bp_media_profile_media_support',
					'bp_media_profile_albums_support',
					'bp_media_group_media_support',
					'bp_media_group_albums_support',
					'bp_media_forums_media_support',
					'bp_media_messages_media_support',
					'_bbp_enable_favorites',
					'_bbp_enable_subscriptions',
					'_bbp_allow_topic_tags',
					'_bbp_thread_replies_depth',
					'_bbp_forums_per_page',
					'_bbp_topics_per_page',
					'_bbp_replies_per_page',
					'_bbp_enable_group_forums',
					'bp-disable-group-messages',
					'bp_media_symlink_support',
					'_bbp_pro_db_version',
					'_bp_enable_activity_edit',
					'bp_media_allowed_per_batch',
					'bp_document_allowed_per_batch',
					'bp_video_profile_video_support',
					'bp_video_group_video_support',
					'bp_video_messages_video_support',
					'bp_video_forums_video_support',
					'bp_video_allowed_size',
					'bp_video_allowed_per_batch',
					'bp_media_symlink_direct_access',
					'bp_video_extensions_support',
					'_bp_on_screen_notifications_enable',
					'_bp_on_screen_notifications_position',
					'_bp_on_screen_notifications_mobile_support',
					'_bp_on_screen_notifications_visibility',
					'_bp_on_screen_notifications_browser_tab',
					'_bp_db_version',
					'bb_pinned_post',
					'bp_document_extensions_support',
					'bp_media_profile_document_support',
					'bp_media_group_document_support',
					'bp_media_messages_document_support',
					'bp_media_forums_document_support',
					'bp_document_allowed_size',
					'bp_media_allowed_size',
					'_bb_enable_activity_post_polls',
					'bb-enable-content-counts',
					'bp-profile-avatar-type',
					'bp-default-profile-avatar-type',
					'bp-enable-profile-gravatar',
					'bp-disable-cover-image-uploads',
					'bp-default-profile-cover-type',
					'bp-disable-group-avatar-uploads',
					'bp-default-group-avatar-type',
					'bp-disable-group-cover-image-uploads',
					'bp-default-group-cover-type',
					'bb_activity_filter_options',
					'bb_activity_timeline_filter_options',
					'bb_activity_sorting_options',
					'bb_enable_activity_search',
					'bb_enable_activity_topics',
					'bb_activity_topic_required',
					'bb_media_photos_support',
					'bb_media_emoji_support',
					'bpm_blocking_member_blocking',
					'bb_blocking_member_reporting',
					'bp_restrict_group_creation',
					'bp-enable-group-hierarchies',
					'bb-enable-private-rest-apis',
					'_bp_enable_relevant_feed',
					'bb_activity_post_title_enabled',
					'_bp_enable_heartbeat_refresh',
					'_bbp_allow_threaded_replies',
					'_bbp_allow_anonymous',
					'bp-enable-profile-search',
				)
			);

			// Added those options that are not available in the option table.
			$bb_telemetry_data['bb_platform_version'] = BBOSS_PLATFORM_VERSION;
			$bb_telemetry_data['active_integrations'] = $this->bb_active_integrations();

			// The reporting mode this report was built under, after the `bb_advanced_telemetry_reporting_value` filter.
			$bb_telemetry_data['bb_telemetry_mode'] = (string) self::$bb_telemetry_option;

			// Where reactions are switched on, as a plain comma-separated list (for example "activity,activity_comment"). Empty when off everywhere.
			$bb_telemetry_data['bb_all_reactions'] = implode( ',', array_keys( array_filter( (array) bboss_get_option( 'bb_all_reactions', array() ) ) ) );

			// Whether these are set up, as '1' or '0' only. The saved domains, email addresses, page and URL are never sent.
			$bb_telemetry_data['bb_domain_restrictions_enabled'] = ! empty( bboss_get_option( 'bb-domain-restrictions', array() ) ) ? '1' : '0';
			$bb_telemetry_data['bb_email_restrictions_enabled']  = ! empty( bboss_get_option( 'bb-email-restrictions', array() ) ) ? '1' : '0';

			// Login redirection counts as set for a chosen page, or for the custom URL choice ('0') once a URL is entered.
			$bb_login_redirection = bboss_get_option( 'bb-login-redirection', '' );
			$bb_login_redirection = is_scalar( $bb_login_redirection ) ? (string) $bb_login_redirection : '';
			if ( '0' === $bb_login_redirection ) {
				$bb_login_redirection = trim( (string) bboss_get_option( 'bb-custom-login-redirection', '' ) );
			}
			$bb_telemetry_data['bb_login_redirection_enabled'] = '' !== $bb_login_redirection ? '1' : '0';
			unset( $bb_login_redirection );

			/*
			 * Whether API caching is on for at least one component, as '1' or '0'.
			 * '0' when the cache is not running on this site at all: it only starts when
			 * the API caching must-use plugin loads it (`rest_cache_loaded`). Otherwise the
			 * settings are read the way the cache reads them, from the BuddyBoss root site:
			 * the BuddyBoss App group, else the default group, and a switch nobody saved
			 * counts as on.
			 */
			$bb_api_cache_running  = (bool) did_action( 'rest_cache_loaded' );
			$bb_api_cache_settings = $bb_api_cache_running ? bboss_get_option( '_bb_performance_settings', array() ) : array();
			$bb_api_cache_settings = is_array( $bb_api_cache_settings ) ? $bb_api_cache_settings : array();
			$bb_api_cache_group    = array();
			if ( ! empty( $bb_api_cache_settings['buddyboss-app'] ) && is_array( $bb_api_cache_settings['buddyboss-app'] ) ) {
				$bb_api_cache_group = $bb_api_cache_settings['buddyboss-app'];
			} elseif ( ! empty( $bb_api_cache_settings['default'] ) && is_array( $bb_api_cache_settings['default'] ) ) {
				$bb_api_cache_group = $bb_api_cache_settings['default'];
			}

			$bb_api_cache_enabled = '0';
			if ( $bb_api_cache_running && ( ! isset( $bb_api_cache_group['cache_component'] ) || ! empty( $bb_api_cache_group['cache_component'] ) ) ) {
				$bb_api_cache_switches = array(
					'cache_bb_activity_feeds',
					'cache_bb_members',
					'cache_bb_member_connections',
					'cache_bb_social_groups',
					'cache_bb_private_messaging',
					'cache_bb_forum_discussions',
					'cache_bb_notifications',
					'cache_bb_media',
					'cache_bb_subscription',
				);
				foreach ( $bb_api_cache_switches as $bb_api_cache_switch ) {
					if ( ! isset( $bb_api_cache_group[ $bb_api_cache_switch ] ) || ! empty( $bb_api_cache_group[ $bb_api_cache_switch ] ) ) {
						$bb_api_cache_enabled = '1';
						break;
					}
				}
			}
			$bb_telemetry_data['bb_api_cache_enabled'] = $bb_api_cache_enabled;
			unset( $bb_api_cache_running, $bb_api_cache_settings, $bb_api_cache_group, $bb_api_cache_enabled, $bb_api_cache_switches, $bb_api_cache_switch );

			if (
				function_exists( 'bboss_topics_manager_instance' ) &&
				function_exists( 'bboss_is_enabled_activity_topics' ) &&
				bboss_is_enabled_activity_topics()
			) {
				$global_activity_topics_count = bboss_topics_manager_instance()->bb_get_topics(
					array(
						'item_type'   => 'activity',
						'item_id'     => 0,
						'count_total' => true,
						'per_page'    => 1,
					)
				);
				if ( isset( $global_activity_topics_count['total'] ) ) {
					$bb_telemetry_data['bb_topic_count'] = $global_activity_topics_count['total'];
				}
			}

			// Pass active or inactive components.
			$components          = bboss_core_get_components();
			$active_components   = bboss_get_option( 'bp-active-components' );
			$inactive_components = array_diff( array_keys( $components ), array_keys( $active_components ) );
			if ( ! empty( $inactive_components ) ) {
				foreach ( $inactive_components as $component ) {
					$active_components[ $component ] = 0;
				}
			}
			$bb_telemetry_data['bp-active-components'] = $active_components;

			/*
			 * Fetch options from the database using parameterized query, from the
			 * options table of the site BuddyBoss stores its settings on (the one
			 * bp_get_option() reads). bp_core_get_table_prefix() is `base_prefix`,
			 * which on a network where BuddyBoss runs on a site other than the
			 * main one is the main site's table instead.
			 */
			$bp_prefix    = $wpdb->get_blog_prefix( bboss_get_root_blog_id() );
			$sanitized    = array_map( 'sanitize_key', $bb_platform_db_options );
			$placeholders = implode( ', ', array_fill( 0, count( $sanitized ), '%s' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table prefix is safe; placeholders are parameterized.
			$results = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$bp_prefix}options WHERE option_name IN ({$placeholders})", $sanitized ), ARRAY_A );

			if ( ! empty( $results ) ) {
				foreach ( $results as $result ) {
					$bb_telemetry_data[ $result['option_name'] ] = $result['option_value'];
				}
			}

			// A setting nobody saved has no row. Send the default the site runs on instead, or '' when it has none.
			$bb_option_defaults = $this->bb_get_platform_option_defaults();
			foreach ( $sanitized as $bb_option_name ) {
				if ( array_key_exists( $bb_option_name, $bb_telemetry_data ) ) {
					continue;
				}

				$bb_option_default = isset( $bb_option_defaults[ $bb_option_name ] ) ? $bb_option_defaults[ $bb_option_name ] : '';
				if ( is_bool( $bb_option_default ) ) {
					$bb_option_default = $bb_option_default ? '1' : '0';
				}

				// Same shape as a saved row: a string, serialized when the default is an array.
				$bb_telemetry_data[ $bb_option_name ] = (string) maybe_serialize( $bb_option_default );
			}
			unset( $bb_option_defaults, $bb_option_name, $bb_option_default );

			/*
			 * Declare which option names were actually queried.
			 *
			 * The receiver only ever wrote keys present in a payload, so a value
			 * that disappeared from wp_options stayed on the record forever —
			 * every stored boolean was really "last known", not "current". It
			 * cannot simply delete anything missing, because a site on an older
			 * build never sends the newer keys and would have them wiped.
			 *
			 * This list resolves that: a name in it that is absent from the
			 * payload was looked for and genuinely not found, so the receiver may
			 * clear it. Anything not declared is left untouched.
			 *
			 * This method runs first and starts the list; the Pro, Theme and App
			 * collectors run after it in bb_collect_site_data() and append their
			 * own names to the same key.
			 */
			$bb_telemetry_data['bb_reported_option_keys'] = array_values( array_unique( $sanitized ) );

			unset( $bp_prefix, $query, $results, $bb_platform_db_options );

			// Tools usage → cumulative per-action counts for Repair / Sample Data / Migration.
			$bb_telemetry_data['tools_usage'] = bboss_get_tool_usage();

			/**
			 * Filters the telemetry platform data.
			 *
			 * @since BuddyBoss 2.15.2
			 *
			 * @param array $bb_telemetry_data Telemetry platform data.
			 *
			 * @return array Telemetry platform data.
			 */
			return apply_filters( 'bb_telemetry_platform_data', $bb_telemetry_data );
		}




		/**
		 * Get the status of integrations.
		 *
		 * @since BuddyBoss 2.7.40
		 *
		 * @return array list of integrations status.
		 */
		public function bb_active_integrations() {

			$active_integrations = array(
				'bp-learndash' => false,
				'bb-recaptcha' => false,
			);

			if ( function_exists( 'bboss_recaptcha_site_key' ) && ! empty( bboss_recaptcha_site_key() ) ) {
				$active_integrations['bb-recaptcha'] = true;
			}

			// Legacy Pro integration function — runs before the filter for
			// backwards compat with existing Pro versions. Pro can migrate
			// to the filter at its own pace.
			if ( function_exists( 'bb_pro_active_integrations' ) ) {
				$active_integrations = bb_pro_active_integrations( $active_integrations );
			}

			/**
			 * Filter the telemetry active-integrations map. Addons set their
			 * own status here instead of Platform knowing how to detect them.
			 *
			 * The pre-3.0.0 inline LearnDash detection
			 * (sfwd-lms + bp_ld_sync_settings) moved to buddyboss-learndash
			 * as a subscriber to this filter.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param array $active_integrations Map of integration_id => bool.
			 */
			$active_integrations = apply_filters( 'bb_telemetry_active_integrations', $active_integrations );

			return $active_integrations;
		}

	}
}
