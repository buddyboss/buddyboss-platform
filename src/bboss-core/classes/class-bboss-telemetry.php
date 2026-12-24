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
			 * A callback can always switch telemetry off. Whether it can switch
			 * it on or up is decided below.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param string $mode Telemetry mode: 'complete', 'anonymous', or 'disable'.
			 */
			self::$bb_telemetry_option = apply_filters( 'bb_advanced_telemetry_reporting_value', bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' ) );

			/*
			 * Opt-in only mode keeps
			 * telemetry strictly opt-in: it runs only when an administrator saved
			 * "Anonymous reporting". The filter above may still switch it off, but
			 * never on or up, and a stored "complete" value is read as "disable".
			 */
			$bb_telemetry_opt_in_only = true;
			// @bbwt-com-start telemetry-complete
			$bb_telemetry_opt_in_only = false;
			// @bbwt-com-end telemetry-complete

			if ( $bb_telemetry_opt_in_only ) {
				add_filter( 'option_bb_advanced_telemetry_reporting', array( __CLASS__, 'bb_telemetry_opt_in_mode' ) );

				$bb_telemetry_saved_mode   = bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' );
				self::$bb_telemetry_option = ( 'anonymous' === $bb_telemetry_saved_mode && 'disable' !== self::$bb_telemetry_option ) ? 'anonymous' : 'disable';
			}

			if ( 'disable' === self::$bb_telemetry_option ) {
				// Telemetry is off: nothing is scheduled, and an event scheduled earlier is removed.
				if ( wp_next_scheduled( 'bb_telemetry_report_cron_event' ) ) {
					wp_clear_scheduled_hook( 'bb_telemetry_report_cron_event' );
				}
			} else {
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
			// @bbwt-com-start telemetry-notice
			add_action( 'admin_notices', array( $this, 'bb_telemetry_admin_notice' ) );
			add_action( 'wp_ajax_dismiss_bb_telemetry_notice', array( $this, 'bb_telemetry_notice_dismissed' ) );
			// @bbwt-com-end telemetry-notice
		}

		/**
		 * Read a stored telemetry mode without "complete" reporting.
		 *
		 * Used in opt-in only mode, so a "complete" value saved by an earlier
		 * install is shown and treated as "disable" rather than as consent.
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
				'webserver'     => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
				'plugins'       => $this->bb_get_plugins_data(),
				'themes'        => $this->bb_get_themes_data(),
				'is_multisite'  => is_multisite(),
			);

			// @bbwt-com-start paid-extras
			// Date this site switched from the WordPress.org edition. Sent on every report, empty when it never ran that edition.
			$bb_telemetry_data['bb_wporg_origin'] = (string) get_site_option( 'bb_wporg_origin', '' );
			// @bbwt-com-end paid-extras

			// @bbwt-com-start telemetry-complete
			if ( 'complete' === self::$bb_telemetry_option ) {
				$bb_telemetry_data['admin_email'] = get_option( 'admin_email' );
			}

			// @bbwt-com-end telemetry-complete
			$bb_telemetry_data = $this->bb_telemetry_platform_data( $bb_telemetry_data );

			// @bbwt-com-start paid-extras
			if ( function_exists( 'bb_telemetry_platform_pro_data' ) ) {
				$bb_telemetry_data = bb_telemetry_platform_pro_data( $bb_telemetry_data );
			}
			// @bbwt-com-end paid-extras

			if ( function_exists( 'bb_telemetry_theme_data' ) ) {
				$bb_telemetry_data = bb_telemetry_theme_data( $bb_telemetry_data );
			}

			if ( function_exists( 'bbapp_telemetry_data' ) ) {
				$bb_telemetry_data = bbapp_telemetry_data( $bb_telemetry_data );
			}

			/*
			 * With private-data scrubbing on, the report carries no personal data
			 * or credentials, whatever a contributor above added: the admin email,
			 * stored product keys, connection tokens, account ids and app ids. The database host name goes too: on
			 * managed hosting it can name the server or the customer account, which
			 * "anonymous" does not promise. This runs after every contributor and
			 * filter that can touch the payload.
			 */
			$bb_telemetry_scrub_private = true;
			// @bbwt-com-start telemetry-complete
			$bb_telemetry_scrub_private = false;
			// @bbwt-com-end telemetry-complete

			if ( $bb_telemetry_scrub_private ) {
				foreach ( array( 'admin_email', 'bboss_updater_saved_licenses', 'app_key', 'vendor_id', 'app_id', 'db_provider' ) as $bb_telemetry_private_key ) {
					unset( $bb_telemetry_data[ $bb_telemetry_private_key ] );
				}

				// @bbwt-com-start mothership-hub
				if ( isset( $bb_telemetry_data['bb_license'] ) && is_array( $bb_telemetry_data['bb_license'] ) ) {
					foreach ( $bb_telemetry_data['bb_license'] as $bb_telemetry_product => $bb_telemetry_licence ) {
						if ( is_array( $bb_telemetry_licence ) ) {
							unset( $bb_telemetry_data['bb_license'][ $bb_telemetry_product ]['license_key'] );
						}
					}
				}
				// @bbwt-com-end mothership-hub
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

			// @bbwt-com-start drm
			// DRM's detector is the single definition of "not a real site":
			// environment type, reserved TLDs, staging keywords as whole labels,
			// host/staging provider domains, local IPs and non-standard ports.
			if ( class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Helper' ) ) {
				return ! \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::is_dev_environment();
			}
			// @bbwt-com-end drm

			// Fallback: the one legacy rule the list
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

			// Filterable list of BuddyBoss Platform options to fetch from the database.
			$bb_platform_db_options = apply_filters(
				'bb_telemetry_platform_options',
				array(
					'bb-active-features',
					'bb_presence_interval_mu',
					'bb_presence_time_span_mu',
					'bb_profile_slug_format',
					// @bbwt-com-start emotions
					'bb_reaction_mode',
					// @bbwt-com-end emotions
					// @bbwt-com-start paid-activity-features
					'_bb_enable_activity_schedule_posts',
					// @bbwt-com-end paid-activity-features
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
					// @bbwt-com-start addons-media
					'bp_media_profiles_gif_support',
					'bp_media_groups_gif_support',
					'bp_media_messages_gif_support',
					'bp_media_forums_gif_support',
					// @bbwt-com-end addons-media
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
					// @bbwt-com-start addons-media
					'bp_document_allowed_per_batch',
					'bp_video_profile_video_support',
					'bp_video_group_video_support',
					'bp_video_messages_video_support',
					'bp_video_forums_video_support',
					'bp_video_allowed_size',
					'bp_video_allowed_per_batch',
					// @bbwt-com-end addons-media
					'bp_media_symlink_direct_access',
					// @bbwt-com-start addons-media
					'bp_video_extensions_support',
					// @bbwt-com-end addons-media
					'_bp_on_screen_notifications_enable',
					'_bp_on_screen_notifications_position',
					'_bp_on_screen_notifications_mobile_support',
					'_bp_on_screen_notifications_visibility',
					'_bp_on_screen_notifications_browser_tab',
					'_bp_db_version',
					'bb_pinned_post',
					// @bbwt-com-start addons-media
					'bp_document_extensions_support',
					'bp_media_profile_document_support',
					'bp_media_group_document_support',
					'bp_media_messages_document_support',
					'bp_media_forums_document_support',
					'bp_document_allowed_size',
					// @bbwt-com-end addons-media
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
			// @bbwt-com-start mothership-hub
			$bb_telemetry_data['bb_license'] = $this->bb_get_license_data();
			// @bbwt-com-end mothership-hub
			// @bbwt-com-start drm
			$bb_telemetry_data['bb_drm'] = $this->bb_get_drm_data();
			// @bbwt-com-end drm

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
			 * This method runs first and starts the list; other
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

		// @bbwt-com-start mothership-hub
		/**
		 * Default values of the reported Platform options, used when an option was never saved.
		 *
		 * Registered defaults come first: bboss_get_default_options() and, with Forums active,
		 * bboss_bbp_get_default_options(). The other options only have a default in the function
		 * that reads them, so those are listed here. Settings 2.0 field defaults cannot be
		 * used, because fields are registered in admin and AJAX requests only and the report
		 * is built in cron.
		 *
		 * @since BuddyBoss 3.8.2
		 *
		 * @return array Option name => default value.
		 */
		protected function bb_get_platform_option_defaults() {
			// The upload size limits default to the server's limit, in MB.
			$max_upload_size = function_exists( 'bboss_media_format_size_units' ) ? bboss_media_format_size_units( bboss_core_upload_max_size(), false, 'MB' ) : '';

			$defaults = array(
				'bb_presence_interval_mu'                 => 60,
				'bb_presence_time_span_mu'                => 20,
				// @bbwt-com-start paid-activity-features
				'_bb_enable_activity_schedule_posts'      => false,
				// @bbwt-com-end paid-activity-features
				'_bb_enable_activity_comment_threading'   => true,
				'_bb_activity_comment_threading_depth'    => 3,
				'_bb_enable_activity_comments'            => true,
				'_bb_activity_comment_visibility'         => 2,
				'_bb_activity_comment_loading'            => 10,
				'_bp_enable_activity_like'                => true,
				'bp_activity_favorites'                   => false,
				'bp-enable-site-registration'             => false,
				'allow-custom-registration'               => false,
				'_bp_enable_activity_autoload'            => true,
				'_bp_enable_activity_follow'              => false,
				'_bp_enable_activity_link_preview'        => false,
				'bp_media_profiles_emoji_support'         => 0,
				'bp_media_groups_emoji_support'           => 0,
				'bp_media_messages_emoji_support'         => 0,
				'bp_media_forums_emoji_support'           => 0,
				'bp_media_profiles_gif_support'           => 0,
				'bp_media_groups_gif_support'             => 0,
				'bp_media_messages_gif_support'           => 0,
				'bp_media_forums_gif_support'             => 0,
				'bp_search_members'                       => 1,
				'bp_search_number_of_results'             => 5,
				'bp_media_profile_media_support'          => 1,
				'bp_media_profile_albums_support'         => 1,
				'bp_media_group_media_support'            => 1,
				'bp_media_group_albums_support'           => 1,
				'bp_media_forums_media_support'           => 0,
				'bp_media_messages_media_support'         => 0,
				'bp-disable-group-messages'               => false,
				'bp_media_symlink_support'                => false,
				'_bp_enable_activity_edit'                => false,
				'bp_media_allowed_per_batch'              => 10,
				'bp_media_allowed_size'                   => $max_upload_size,
				'bp_document_allowed_per_batch'           => 10,
				'bp_document_allowed_size'                => $max_upload_size,
				'bp_document_extensions_support'          => function_exists( 'bp_media_allowed_document_type' ) ? bp_media_allowed_document_type() : array(),
				'bp_media_profile_document_support'       => 0,
				'bp_media_group_document_support'         => 0,
				'bp_media_messages_document_support'      => 0,
				'bp_media_forums_document_support'        => 0,
				'bp_video_profile_video_support'          => 0,
				'bp_video_group_video_support'            => 0,
				'bp_video_messages_video_support'         => 0,
				'bp_video_forums_video_support'           => 0,
				'bp_video_allowed_per_batch'              => 10,
				'bp_video_allowed_size'                   => $max_upload_size,
				'bp_video_extensions_support'             => function_exists( 'bp_video_allowed_video_type' ) ? bp_video_allowed_video_type() : array(),
				'_bp_on_screen_notifications_enable'      => 0,
				'_bp_on_screen_notifications_position'    => 'right',
				'_bp_on_screen_notifications_mobile_support' => 0,
				'_bp_on_screen_notifications_visibility'  => 'never',
				'_bp_on_screen_notifications_browser_tab' => 0,
				'bb_pinned_post'                          => 0,
				'_bb_enable_activity_post_polls'          => false,
				'bb_activity_filter_options'              => array(
					'all'        => 1,
					'just-me'    => 1,
					'favorites'  => 1,
					'groups'     => 1,
					'friends'    => 1,
					'mentions'   => 1,
					'following'  => 1,
					'unanswered' => 1,
				),
				'bb_activity_timeline_filter_options'     => array(
					'just-me'   => 1,
					'favorites' => 1,
					'groups'    => 1,
					'friends'   => 1,
					'mentions'  => 1,
					'following' => 1,
				),
				'bb_activity_sorting_options'             => array(
					'date_recorded' => 1,
					'date_updated'  => 1,
				),
				'bb_enable_activity_search'               => true,
				'bb_enable_activity_topics'               => false,
				'bb_activity_topic_required'              => false,
				'bb_media_photos_support'                 => 1,
				'bb_media_emoji_support'                  => 1,
				'bpm_blocking_member_blocking'            => false,
				'bb_blocking_member_reporting'            => false,
				'bp_restrict_group_creation'              => false,
				'bp-enable-group-hierarchies'             => false,
				'bb-enable-private-rest-apis'             => false,
				'_bp_enable_relevant_feed'                => false,
				'bb_activity_post_title_enabled'          => false,
				'_bp_enable_heartbeat_refresh'            => true,
				'bp-enable-profile-search'                => false,
				'bb_rl_enabled'                           => false,
				'bb_rl_onboarding_completed'              => false,
				// Forums defaults, for sites where Forums is off and bbp_get_default_options() is not loaded.
				'_bbp_enable_favorites'                   => 1,
				'_bbp_enable_subscriptions'               => 1,
				'_bbp_allow_topic_tags'                   => 1,
				'_bbp_allow_threaded_replies'             => 1,
				'_bbp_thread_replies_depth'               => 6,
				'_bbp_allow_anonymous'                    => 0,
				'_bbp_forums_per_page'                    => 15,
				'_bbp_topics_per_page'                    => 15,
				'_bbp_replies_per_page'                   => 15,
				'_bbp_enable_group_forums'                => 1,
			);

			// Registered defaults win over the list above.
			if ( function_exists( 'bboss_bbp_get_default_options' ) ) {
				$defaults = array_merge( $defaults, bboss_bbp_get_default_options() );
			}

			$defaults = array_merge( $defaults, bboss_get_default_options() );

			// Pinned Posts is registered as on, but the feature itself reads an unsaved switch as off.
			$defaults['_bb_enable_activity_pinned_posts'] = false;

			return $defaults;
		}

		/**
		 * Read a Platform license option from the scope the licence is stored in.
		 *
		 * Network-wide when Platform is network-activated, per site otherwise.
		 *
		 * @since BuddyBoss 3.5.1
		 *
		 * @param string $name          Option name.
		 * @param mixed  $default_value Default value.
		 *
		 * @return mixed
		 */
		protected static function bb_get_license_option( $name, $default_value = false ) {
			if ( class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector' ) ) {
				return \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector::get_license_option( $name, $default_value );
			}

			return get_option( $name, $default_value );
		}

		/**
		 * Collect licence and plan data for the Platform and Theme.
		 *
		 * The Mothership plugin id doubles as the plan identifier — values like
		 * `bb-platform-pro-5-sites` or `bb-web-plus` encode both product and seat
		 * count — and it is a plain option, so it is always available without a
		 * network call. Richer plan detail (product name, activation counts) comes
		 * from the locally cached licence-details transient. When that cache is empty
		 * on an activated site it is refreshed here during the scheduled (cron)
		 * report, with the call the licence screen makes. When the detail is still
		 * not available it is reported as empty strings.
		 *
		 * The raw licence key is only included in `complete` mode. In `anonymous`
		 * mode the plan and status are still reported, but nothing that ties the
		 * payload back to a customer record — which is what that mode promises.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @return array Licence data for the Platform and, when present, the Theme.
		 */
		public function bb_get_license_data() {
			$include_key = false;
			// @bbwt-com-start telemetry-complete
			$include_key = ( 'complete' === self::$bb_telemetry_option );
			// @bbwt-com-end telemetry-complete

			$platform_id = self::bb_get_license_option( 'buddyboss_dynamic_plugin_id', defined( 'BBOSS_PLATFORM_EDITION' ) ? BBOSS_PLATFORM_EDITION : '' );
			$theme_id    = get_option( 'buddyboss_theme_dynamic_id', defined( 'THEME_EDITION' ) ? THEME_EDITION : '' );

			/*
			 * Read the key the same way the licence screen does. Credentials also
			 * honours the BUDDYBOSS_LICENSE_KEY constant and environment variable,
			 * which a plain option read would miss, so a site configured that way
			 * would otherwise report as unlicensed.
			 */
			$platform_key = '';
			if ( class_exists( '\BuddyBossPlatform\GroundLevel\Mothership\Credentials' ) ) {
				try {
					/*
					 * getLicenseKey() was static in GroundLevel 2.2.1 but is an instance
					 * method as of 9.1.2, so it has to be resolved from the container.
					 * Calling it statically throws an Error that the catch below swallows,
					 * which silently defeats the constant/environment lookup this block
					 * exists for.
					 */
					$platform_key = (string) \BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader::instance()
						->get_container()
						->get( \BuddyBossPlatform\GroundLevel\Mothership\Credentials::class )
						->getLicenseKey();
				} catch ( \Throwable $e ) {
					$platform_key = '';
				}
			}

			if ( '' === $platform_key && ! empty( $platform_id ) ) {
				$platform_key = (string) get_option( $platform_id . '_license_key', '' );
			}

			/*
			 * The plan detail cache is only filled when an admin opens the licence
			 * screen, and it lasts 12 hours. Fill it here when it is empty, so the
			 * weekly report still carries the product, status and activation counts.
			 * Only in the scheduled (cron) report: the sends made during an admin
			 * request (opt-in save, setup wizard, onboarding) use the cache as it is,
			 * so a slow licence server never holds up an admin page.
			 * A lookup that failed is not tried again for 12 hours, so an unreachable
			 * licence server cannot slow down every send.
			 */
			if (
				wp_doing_cron() &&
				'' !== $platform_key &&
				! empty( $platform_id ) &&
				! get_site_transient( 'bb_telemetry_license_refresh_failed' ) &&
				self::bb_get_license_option( $platform_id . '_license_activation_status', false ) &&
				class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_License_Manager' ) &&
				! is_array( \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector::get_license_transient( $platform_id . '_license_details' ) )
			) {
				try {
					$bb_license_details = \BuddyBoss\Core\Admin\Mothership\BB_License_Manager::bb_refresh_license_details();
				} catch ( \Throwable $e ) {
					$bb_license_details = false; // The detail is reported empty below.
				}

				if ( ! is_array( $bb_license_details ) ) {
					set_site_transient( 'bb_telemetry_license_refresh_failed', 1, 12 * HOUR_IN_SECONDS );
				}
				unset( $bb_license_details );
			}

			$data = array(
				'platform' => $this->bb_get_product_license_data( $platform_id, $platform_key, $include_key ),
			);

			if ( $this->bb_theme_uses_platform_license( $platform_id, $platform_key ) ) {
				/*
				 * The plan already includes the theme, so there is no separate
				 * theme licence to report — the platform one covers it. Reported
				 * without repeating the key, which is already sent above.
				 */
				$data['theme']           = $this->bb_get_product_license_data( $platform_id, $platform_key, false );
				$data['theme']['source'] = 'platform';
			} elseif ( ! empty( $theme_id ) ) {
				$theme_key               = (string) get_option( $theme_id . '_license_key', '' );
				$data['theme']           = $this->bb_get_product_license_data( $theme_id, $theme_key, $include_key );
				$data['theme']['source'] = 'theme';
			}

			/**
			 * Filters the licence data reported by telemetry.
			 *
			 * @since BuddyBoss 3.4.3
			 *
			 * @param array $data        Licence data.
			 * @param bool  $include_key Whether the raw licence key is included.
			 */
			return apply_filters( 'bb_telemetry_license_data', $data, $include_key );
		}

		/**
		 * Whether the theme is covered by the platform licence.
		 *
		 * True when the platform licence is present and activated, the BuddyBoss
		 * Theme is the one in use, and the plan's add-ons list includes the theme
		 * product. In that case the theme has no licence of its own to report and
		 * the platform entitlement is what applies.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param string $plugin_id    Platform plan identifier.
		 * @param string $license_key  Platform licence key.
		 *
		 * @return bool
		 */
		protected function bb_theme_uses_platform_license( $plugin_id, $license_key ) {
			// The platform licence has to exist and be activated.
			if ( empty( $plugin_id ) || '' === (string) $license_key || empty( self::bb_get_license_option( $plugin_id . '_license_activation_status', false ) ) ) {
				return false;
			}

			// get_template() returns the parent, so child themes count too.
			if ( 'buddyboss-theme' !== get_template() ) {
				return false;
			}

			// The vendor Response class must be loadable before unserializing the
			// cached API response below.
			if ( ! class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager' ) ) {
				return false;
			}

			/*
			 * Cache-only, deliberately. BB_Addons_Manager::checkProductBySlug()
			 * fetches from the Mothership API on a cold cache, and this runs on
			 * the telemetry send path — cron and the synchronous wizard sends —
			 * where this add-ons lookup is not worth a network call. A cold or errored cache reports
			 * the theme's own licence state instead, which self-corrects on the
			 * next send after an admin visit warms the add-ons cache.
			 */
			try {
				/*
				 * GroundLevel 9.1.2 caches the add-ons under `{pluginId}-mosh-addons` as a
				 * plain ARRAY of product objects. The `{pluginId}_add_ons` key read here
				 * previously, and the `->products` shape it carried, both belong to 2.2.1:
				 * the writer was removed with the API migration, so this lookup had no
				 * writer left and could only return false once the stale row expired —
				 * silently reporting the theme as not covered by the Platform licence.
				 */
				$cached = get_transient( $plugin_id . '-mosh-addons' );

				if ( empty( $cached ) || ! is_iterable( $cached ) ) {
					return false;
				}

				foreach ( $cached as $product ) {
					// `upgrade-addon` entries are upsell placeholders, not entitlements.
					if ( ! is_object( $product ) || 'upgrade-addon' === ( $product->type ?? '' ) ) {
						continue;
					}

					if (
						! empty( $product->slug ) &&
						false !== strpos( $product->slug, 'buddyboss-theme' ) &&
						! empty( $product->status ) &&
						'enabled' === $product->status
					) {
						return true;
					}
				}
			} catch ( \Throwable $e ) {
				return false;
			}

			return false;
		}

		/**
		 * Build the licence payload for a single Mothership product id.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param string $plugin_id   Mothership plugin id, which is also the plan.
		 * @param string $license_key Licence key already resolved for this plan.
		 * @param bool   $include_key Whether to include the raw licence key.
		 *
		 * @return array Licence data, or an empty array when there is no plan id.
		 */
		protected function bb_get_product_license_data( $plugin_id, $license_key, $include_key ) {
			if ( empty( $plugin_id ) ) {
				return array();
			}

			$license_key = (string) $license_key;

			$data = array(
				'plan'      => $plugin_id,
				'has_key'   => ( '' !== $license_key ),
				'is_active' => (bool) self::bb_get_license_option( $plugin_id . '_license_activation_status', false ),
			);

			if ( $include_key && '' !== $license_key ) {
				$data['license_key'] = $license_key;
			}

			// Cached plan detail, filled by the licence screen or by bb_get_license_data().
			$details = class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector' ) ? \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector::get_license_transient( $plugin_id . '_license_details' ) : get_transient( $plugin_id . '_license_details' );
			$details = is_array( $details ) ? $details : array();

			// Sent on every report, as empty strings when the detail is not available.
			$data['product']             = isset( $details['product'] ) ? $details['product'] : '';
			$data['status']              = isset( $details['status'] ) ? $details['status'] : '';
			$data['activations_allowed'] = isset( $details['total_prod_allowed'] ) ? (int) $details['total_prod_allowed'] : '';
			$data['activations_used']    = isset( $details['total_prod_used'] ) ? (int) $details['total_prod_used'] : '';

			return $data;
		}
		// @bbwt-com-end mothership-hub

		// @bbwt-com-start drm
		/**
		 * Collect the DRM escalation stage for telemetry.
		 *
		 * A site without a valid licence moves through a fixed ladder, counted from
		 * the DRM event's creation date. Both the no-key and invalid-key scenarios
		 * use the same boundaries:
		 *
		 *   0-6 days   grace   — nothing shown
		 *   7-13 days  low     — in-plugin notification
		 *   14-21 days medium  — notification + admin notice + Site Health
		 *   22-30 days high    — the above + admin email
		 *   31+ days   locked  — features disabled
		 *
		 * Reporting the stage is what makes the ladder measurable: how many sites
		 * sit at each rung, and how many reach lockout rather than licensing.
		 *
		 * Derived from local state only — two indexed lookups on the DRM event
		 * table plus two option reads. Deliberately avoids
		 * `BB_DRM_Registry::get_addons_by_drm_status()`, which calls
		 * `is_addon_licensed()` and can reach the Mothership API.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @return array DRM scenario, stage and elapsed days.
		 */
		public function bb_get_drm_data() {
			$data = array(
				'scenario' => 'none',
				'stage'    => '',
				'days'     => 0,
				'addons'   => array(),
			);

			if (
				! class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Event' ) ||
				! class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Helper' )
			) {
				return $data;
			}

			// Per-plugin DRM state for every paid add-on registered on this site.
			$data['addons'] = $this->bb_get_drm_addons_data();

			// Platform's own scenario, if any.
			if ( get_option( 'bb_drm_no_license', false ) ) {
				$data['scenario'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::NO_LICENSE_EVENT;
			} elseif ( get_option( 'bb_drm_invalid_license', false ) ) {
				$data['scenario'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::INVALID_LICENSE_EVENT;
			} else {
				return $data;
			}

			$data = array_merge( $data, $this->bb_get_drm_stage( $data['scenario'] ) );

			/**
			 * Filters the DRM data reported by telemetry.
			 *
			 * @since BuddyBoss 3.4.3
			 *
			 * @param array $data DRM scenario, stage and elapsed days.
			 */
			return apply_filters( 'bb_telemetry_drm_data', $data );
		}
		// @bbwt-com-end drm

		// @bbwt-com-start drm
		/**
		 * Resolve the DRM escalation stage for a single DRM event.
		 *
		 * Mirrors the boundaries in `BB_DRM_NoKey::run()`, `BB_DRM_Invalid::run()`
		 * and `BB_DRM_Addon::run()`, which are identical.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param string $event_name DRM event name, e.g. `no-license` or `addon-{slug}`.
		 *
		 * @return array Stage, elapsed days and the event start date.
		 */
		protected function bb_get_drm_stage( $event_name ) {
			try {
				$event = \BuddyBoss\Core\Admin\DRM\BB_DRM_Event::latest( $event_name );
			} catch ( \Throwable $e ) {
				$event = null;
			}

			return $this->bb_get_drm_stage_from_event( $event );
		}

		/**
		 * Resolve the DRM escalation stage from an already-fetched DRM event.
		 *
		 * Split from bb_get_drm_stage() so the add-on collector can resolve many
		 * stages from one batched query instead of one query per add-on.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param object|null $event Latest DRM event, or null when there is none.
		 *
		 * @return array Stage, elapsed days and the event start date.
		 */
		protected function bb_get_drm_stage_from_event( $event ) {
			$stage = array(
				'stage' => '',
				'days'  => 0,
			);

			if ( ! $event || empty( $event->created_at ) ) {
				return $stage;
			}

			$days             = (int) \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::days_elapsed( $event->created_at );
			$stage['days']    = $days;
			$stage['started'] = $event->created_at;

			if ( $days >= 31 ) {
				$stage['stage'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::DRM_LOCKED;
			} elseif ( $days >= 22 ) {
				$stage['stage'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::DRM_HIGH;
			} elseif ( $days >= 14 ) {
				$stage['stage'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::DRM_MEDIUM;
			} elseif ( $days >= 7 ) {
				$stage['stage'] = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::DRM_LOW;
			} else {
				$stage['stage'] = 'grace';
			}

			return $stage;
		}

		/**
		 * Collect per-plugin DRM state for every registered paid add-on.
		 *
		 * Add-ons register with the DRM registry from their own bootstrap, so the
		 * registry is effectively the list of paid BuddyBoss plugins active on this
		 * site. Every one is reported, including add-ons with no DRM event — a
		 * healthy add-on reports an empty stage, which is what makes "how many
		 * sites run this add-on licensed vs lapsed" answerable.
		 *
		 * Add-on DRM events are named `addon-{sanitized product slug}` and use the
		 * same escalation ladder as the Platform.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @return array Map of product slug => name, version, stage, days, started.
		 */
		protected function bb_get_drm_addons_data() {
			if ( ! class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Registry' ) ) {
				return array();
			}

			$registered = \BuddyBoss\Core\Admin\DRM\BB_DRM_Registry::get_registered_addons();

			if ( empty( $registered ) || ! is_array( $registered ) ) {
				return array();
			}

			$event_names = array();
			foreach ( $registered as $product_slug => $addon ) {
				$event_names[ $product_slug ] = 'addon-' . sanitize_key( $product_slug );
			}

			// One grouped query for every add-on's latest event, not one each.
			$latest_events = $this->bb_get_latest_drm_events( array_values( $event_names ) );

			$addons = array();
			foreach ( $registered as $product_slug => $addon ) {
				$entry = array(
					'name'    => isset( $addon['plugin_name'] ) ? $addon['plugin_name'] : $product_slug,
					'version' => isset( $addon['args']['version'] ) ? $addon['args']['version'] : '',
				);

				$event_name = $event_names[ $product_slug ];

				$addons[ $product_slug ] = array_merge(
					$entry,
					$this->bb_get_drm_stage_from_event( isset( $latest_events[ $event_name ] ) ? $latest_events[ $event_name ] : null )
				);
			}

			return $addons;
		}

		/**
		 * Fetch the latest DRM event for each given event name in one query.
		 *
		 * Replaces one BB_DRM_Event::latest() round trip per registered add-on
		 * with a single grouped lookup.
		 *
		 * @since BuddyBoss 3.4.3
		 *
		 * @param array $event_names DRM event names.
		 *
		 * @return array Map of event name => latest event row.
		 */
		protected function bb_get_latest_drm_events( $event_names ) {
			if ( empty( $event_names ) ) {
				return array();
			}

			try {
				$table        = \BuddyBoss\Core\Admin\DRM\BB_DRM_Event::get_table_name();
				$placeholders = implode( ', ', array_fill( 0, count( $event_names ), '%s' ) );

				$events_sql = "SELECT t.* FROM {$table} t
					INNER JOIN (
						SELECT event, MAX( id ) AS id
						FROM {$table}
						WHERE event IN ( {$placeholders} )
						GROUP BY event
					) latest ON latest.id = t.id";

				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name from the DRM class; values parameterized.
				$rows = self::$wpdb->get_results( self::$wpdb->prepare( $events_sql, $event_names ) );
			} catch ( \Throwable $e ) {
				return array();
			}

			$events = array();
			foreach ( (array) $rows as $row ) {
				if ( isset( $row->event ) ) {
					$events[ $row->event ] = $row;
				}
			}

			return $events;
		}
		// @bbwt-com-end drm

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

			// @bbwt-com-start paid-extras
			// Legacy Pro integration function — runs before the filter for
			// backwards compat with existing Pro versions. Pro can migrate
			// to the filter at its own pace.
			if ( function_exists( 'bb_pro_active_integrations' ) ) {
				$active_integrations = bb_pro_active_integrations( $active_integrations );
			}
			// @bbwt-com-end paid-extras

			/**
			 * Filter the telemetry active-integrations map. Integrations set
			 * their own status here instead of this plugin knowing how to
			 * detect them.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param array $active_integrations Map of integration_id => bool.
			 */
			$active_integrations = apply_filters( 'bb_telemetry_active_integrations', $active_integrations );

			return $active_integrations;
		}

		// @bbwt-com-start telemetry-notice
		/**
		 * Telemetry notice.
		 *
		 * @since BuddyBoss 2.7.40
		 */
		public function bb_telemetry_admin_notice() {

			// Its styles and its dismiss handler load on the plugin's own screens.
			if ( function_exists( 'bboss_admin_limit_assets' ) && bboss_admin_limit_assets() && ! bboss_admin_is_plugin_screen() ) {
				return;
			}

			// Check if the notice has already been dismissed.
			if ( bboss_get_option( 'bb_telemetry_notice_dismissed', 0 ) ) {
				return; // Do not display the notice if it's been dismissed.
			}

			// Paid sites always report, so there is no choice to offer them.
			if ( function_exists( 'bboss_has_paid_product' ) && bboss_has_paid_product() ) {
				return;
			}
			// URL for the telemetry settings page.
			$settings_url  = admin_url( 'admin.php?page=bb-settings&tab=advanced&panel=telemetry' );
			$telemetry_url = 'https://www.buddyboss.com/usage-tracking/?utm_source=product&utm_medium=platform&utm_campaign=telemetry';
			?>
			<div class="notice notice-info is-dismissible bb-telemetry-notice" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bb-telemetry-notice-nonce' ) ); ?>">
				<div class="bb-telemetry-notice_logo"><i class="bb-icon-brand-buddyboss bb-icon-rf"></i></div>
				<div class="bb-telemetry-notice_content">
					<p class="bb-telemetry-notice_heading">
						<strong><?php esc_html_e( 'Help us improve BuddyBoss', 'buddyboss' ); ?></strong>
					</p>
					<p>
						<?php
						/*
						 * Builds where telemetry is off until an administrator opts in (the
						 * WordPress.org edition) must not word this notice as opt-out.
						 */
						/* translators: %1$s: telemetry settings URL. */
						$bb_telemetry_notice_text = __( 'You can help us improve the product by sharing anonymous usage statistics. Nothing is sent unless an administrator turns this on in your <a href="%1$s">telemetry settings</a>. To read more about what statistics we collect and why, click below.', 'buddyboss' );
						// @bbwt-com-start telemetry-complete
						/* translators: %1$s: telemetry settings URL. */
						$bb_telemetry_notice_text = __( 'We gather statistics about how our users use the product. We aggregate this information to help us improve the product and provide you with a better service. If you\'re happy with that you can dismiss this message, otherwise you can <a href="%1$s">adjust your telemetry settings</a>. To read more about what statistics we collect and why, click below.', 'buddyboss' );
						// @bbwt-com-end telemetry-complete

						// Message with link to telemetry settings.
						printf(
							wp_kses(
								$bb_telemetry_notice_text,
								array(
									'a' => array(
										'href' => array(),
									),
								)
							),
							esc_url( $settings_url )
						);
						?>
					</p>
					<p>
						<a href="<?php echo esc_url( $telemetry_url ); ?>" class="button button-primary" target="_blank" >
							<?php esc_html_e( 'About Telemetry', 'buddyboss' ); ?>
						</a>
					</p>
				</div>
			</div>
			<?php
		}

		/**
		 * Store the dismissal of the notice.
		 *
		 * @since BuddyBoss 2.7.40
		 */
		public function bb_telemetry_notice_dismissed() {

			// Capability check before nonce — cheaper, avoids consuming nonce for unauthorized users.
			// Use manage_options to match the audience that sees the admin notice
			// (admin_notices fires for any admin viewer; manage_options matches
			// the network-admin-friendly subset that can dismiss it).
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'error' => __( 'You do not have permission to perform this action.', 'buddyboss' ) ) );
			}

			$bb_telemetry_nonce = bboss_filter_input_string( INPUT_POST, 'nonce' );

			// Nonce check.
			if ( empty( $bb_telemetry_nonce ) || ! wp_verify_nonce( $bb_telemetry_nonce, 'bb-telemetry-notice-nonce' ) ) {
				wp_send_json_error( array( 'error' => __( 'Sorry, something goes wrong please try again.', 'buddyboss' ) ) );
			}

			bboss_update_option( 'bb_telemetry_notice_dismissed', 1 );
			wp_send_json_success();
		}
		// @bbwt-com-end telemetry-notice
	}
}
