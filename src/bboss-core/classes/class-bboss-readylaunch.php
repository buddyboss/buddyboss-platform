<?php
/**
 * Readylaunch class.
 *
 * @since   BuddyBoss 2.9.00
 * @package BuddyBoss\Core
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BBoss_Readylaunch' ) ) {
	/**
	 * BuddyBoss Readylaunch object.
	 *
	 * @since BuddyBoss 2.9.00
	 */
	#[\AllowDynamicProperties]
	class BBoss_Readylaunch {

		/**
		 * The single instance of the class.
		 *
		 * @since  BuddyBoss 2.9.00
		 *
		 * @access private
		 * @var self
		 */
		private static $instance = null;

		/**
		 * ReadyLaunch Settings.
		 *
		 * @since BuddyBoss 2.9.00
		 * @var array
		 */
		public $settings = array();

		/**
		 * Whether ReadyLaunch owns the forum page of this request.
		 *
		 * Taken from the main query before bbPress renders anything, so a forum
		 * shortcode on an ordinary page cannot change it. Null until then.
		 *
		 * @since BuddyBoss 3.7.1
		 * @var bool|null
		 */
		private $bb_rl_owns_forum_page = null;

		/**
		 * Get the instance of this class.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return BBoss_Readylaunch|null
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				$class_name     = __CLASS__;
				self::$instance = new $class_name();
			}

			return self::$instance;
		}

		/**
		 * Constructor method.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function __construct() {
			$enabled = bboss_is_readylaunch_enabled();

			add_filter( 'bb_telemetry_platform_options', array( $this, 'bb_rl_telemetry_platform_options' ), 10, 1 );

			//Localise the script for admin.
			add_filter( 'bb_admin_localize_script', array( $this, 'bb_rl_admin_localize_script' ), 10, 2 );

			if ( ! $enabled ) {
				return;
			}

			// Register the ReadyLaunch menu.
			$this->bb_register_readylaunch_menus();

			add_action( 'bb_blocks_init', array( $this, 'bb_rl_register_blocks' ), 20 );
			add_filter( 'bp_search_js_settings', array( $this, 'bb_rl_filter_search_js_settings' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'bb_admin_enqueue_scripts' ), 1 );

			$admin_enabled = $this->bb_is_readylaunch_admin_enabled();

			$this->load_template_stack();

			// AJAX from legacy-template UIs on non-RL pages (e.g. theme Elementor activity widget)
			// must get legacy markup back, not RL templates.
			if ( self::bb_rl_is_legacy_template_ajax() ) {
				$this->bb_rl_restore_default_template_stack();
			}

			/*
			 * Only load ReadyLaunch login/registration integration when enabled in settings.
			 * When disabled, the theme's default login/register styling and templates are used.
			 *
			 * @since BuddyBoss 2.21.0
			 */
			if ( $this->bb_rl_is_page_enabled_for_integration( 'registration' ) ) {
				$this->load_login_registration_integration();
			} elseif (
				isset( $_SERVER['SCRIPT_NAME'] ) &&
				false !== stripos( wp_login_url(), sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) &&
				! $this->bb_rl_is_page_enabled_for_integration( 'registration' )
			) {
				// On wp-login.php with registration disabled, restore the default
				// template stack so bp_locate_template_asset() finds Platform CSS
				// (buddypress.css, bboss-icons.css) in the standard template directory.
				$this->bb_rl_restore_default_template_stack();
			}

			$this->load_hooks();

			// Added support for Forums integration.
			if ( bboss_is_active( 'forums' ) ) {
				add_filter( 'bbp_use_template_canvas', '__return_false' );
				add_filter( 'bbp_get_page_by_path', array( $this, 'bb_rl_forums_get_page_by_path' ), 99, 1 );

				// Registered here, from the constructor, and NOT from
				// bb_rl_required_load(): bbPress enqueues its forum scripts during
				// `template_include` (bbp_template_include_theme_compat ->
				// display_topic() -> BBP_Shortcodes::start() -> bbp_enqueue_scripts),
				// and bb_rl_required_load() is itself called from a later
				// `template_include` callback. A filter added there is registered
				// too late to see the only pass that matters.
				add_filter( 'bbp_default_scripts', array( $this, 'bb_rl_remove_default_topic_reply_draft_script' ) );

				// Before bbPress (priority 10) so the decision reads the main
				// query, not a forum shortcode rendered inside a theme page.
				add_filter( 'template_include', array( $this, 'bb_rl_capture_forum_page_ownership' ), 1 );
			}

			$enabled_for_page = $this->bb_is_readylaunch_enabled_for_page();
			if ( $enabled_for_page ) {
				// Specific to the ReadyLaunch pages.
			}

			add_action( 'bp_admin_enqueue_scripts', array( $this, 'bb_rl_admin_enqueue_scripts' ), 1 );

			// LearnDash integration.
			add_filter( 'bp_is_sidebar_enabled_for_courses', array( $this, 'bb_is_sidebar_enabled_for_courses' ) );

			// Common LMS stylesheets.
			add_action( 'wp_enqueue_scripts', array( $this, 'bb_readylaunch_lms_enqueue_styles' ), 10 );

			if ( $enabled_for_page && class_exists( 'memberpress\courses\helpers\Courses' ) ) {
				// MemberPress Courses integration.
				add_action( 'wp_enqueue_scripts', array( $this, 'bb_readylaunch_meprlms_enqueue_styles' ), 10 );

				require_once bboss()->compatibility_dir . '/class-bboss-readylaunch-memberpress-courses-helper.php';
				BBoss_Readylaunch_Memberpress_Courses_Helper::instance();
			}

			if ( $enabled_for_page && class_exists( 'WC4BP_Manager' ) ) {
				// WC4BP (WooCommerce BuddyPress Integration) integration.
				require_once bboss()->compatibility_dir . '/class-bboss-readylaunch-wc4bp-helper.php';
				BBoss_Readylaunch_WC4BP_Helper::instance();
			}
		}

		/**
		 * Register the ReadyLaunch telemetry data.
		 *
		 * @since BuddyBoss 2.9.00
		 * @since BuddyBoss 3.4.3 Added the onboarding wizard's completion flag
		 *              and progress option. These previously reached telemetry only
		 *              through transient filters registered mid-AJAX by the wizard
		 *              itself, so the weekly cron send never carried them and the
		 *              signal was lost on any site where that one immediate send
		 *              failed or telemetry was disabled at the time. They are added
		 *              unconditionally: an abandoned wizard on a site that never
		 *              enabled ReadyLaunch is the funnel signal, so they must not
		 *              sit behind the enabled check.
		 *
		 * @param array $option_array The array of telemetry options.
		 *
		 * @return array The modified array of telemetry options.
		 */
		public function bb_rl_telemetry_platform_options( $option_array ) {
			$op_options = array(
				'bb_rl_enabled',
				'bb_rl_onboarding_completed',
				'bb_rl_progress_rl_onboarding',
			);
			if ( bboss_is_readylaunch_enabled() ) {
				$op_options[] = 'bb_rl_theme_mode';
				$op_options[] = 'bb_rl_enabled_pages';
				$op_options[] = 'bb_rl_activity_sidebars';
				$op_options[] = 'bb_rl_member_profile_sidebars';
				$op_options[] = 'bb_rl_groups_sidebars';
				$op_options[] = 'bb_rl_side_menu';
				$op_options[] = 'bb_rl_custom_links';
			}

			$option_array = array_merge( $option_array, $op_options );

			return $option_array;
		}

		/**
		 * Load template stack for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		protected function load_template_stack() {
			add_filter(
				'template_include',
				array(
					$this,
					'override_page_templates',
				),
				PHP_INT_MAX,
				1
			); // High priority, so we have the last say here.

			// Remove BuddyPress template locations.
			remove_filter( 'bp_get_template_stack', 'bboss_add_template_stack_locations' );
			remove_filter( 'bbp_get_template_stack', 'bboss_bbp_add_template_stack_locations' );

			// Add Readylaunch template locations.
			add_filter( 'bp_get_template_stack', array( $this, 'add_template_stack' ), PHP_INT_MAX );
			add_filter( 'bbp_get_template_stack', array( $this, 'add_forum_template_stack' ), PHP_INT_MAX );

			// Before any script or style is located in the stack.
			add_action( 'wp_enqueue_scripts', array( $this, 'bb_rl_maybe_restore_default_template_stack' ), 0 );
		}

		/**
		 * Hand the template stack back to the default template pack on a page ReadyLaunch does not render.
		 *
		 * The ReadyLaunch stack is in place from the start and override_page_templates() swaps it back
		 * at the very end of `template_include`. A request that never gets there kept the ReadyLaunch
		 * stack while the theme rendered the page: a 404, or a plugin that includes its own template
		 * and exits from an earlier `template_include` callback. Such a page then loaded the ReadyLaunch
		 * scripts without the ReadyLaunch front script they depend on. Block themes and pages with the
		 * ReadyLaunch header block keep the ReadyLaunch stack, as before.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return void
		 */
		public function bb_rl_maybe_restore_default_template_stack() {
			if (
				! is_404() &&
				(
					$this->bb_is_readylaunch_enabled_for_page() ||
					$this->bb_is_readylaunch_forums()
				)
			) {
				return;
			}

			if (
				(
					function_exists( 'wp_is_block_theme' ) &&
					wp_is_block_theme()
				) ||
				has_block( 'buddyboss/readylaunch-header', get_post( get_the_ID() ) )
			) {
				return;
			}

			add_filter( 'bp_get_template_stack', 'bboss_add_template_stack_locations' );
			add_filter( 'bbp_get_template_stack', 'bboss_bbp_add_template_stack_locations' );

			remove_filter( 'bp_get_template_stack', array( $this, 'add_template_stack' ), PHP_INT_MAX );
			remove_filter( 'bbp_get_template_stack', array( $this, 'add_forum_template_stack' ), PHP_INT_MAX );
		}

		/**
		 * Load component integration for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		protected function load_component_integration() {
			if ( bboss_is_active( 'activity' ) ) {
				BBoss_Activity_Readylaunch::instance();
			}

			if (
				bboss_is_active( 'groups' ) &&
				(
					bboss_is_groups_directory() ||
					bboss_is_group_single() ||
					bboss_is_group_create()
				)
			) {
				BBoss_Group_Readylaunch::instance();
			}

			// The URL can name the messages component while it is switched off: its classes are not loaded then.
			if ( bboss_is_active( 'messages' ) && bboss_is_messages_component() ) {
				BBoss_Messages_Readylaunch::instance();
			}
		}

		/**
		 * Load login registration integration for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		protected function load_login_registration_integration() {
			// Remove BuddyBoss Theme login hooks.
			add_action(
				'login_init',
				function () {
					remove_action( 'login_message', 'change_register_message' );
					remove_action( 'login_message', 'signin_login_message' );
					remove_action( 'login_head', 'buddyboss_login_scripts', 150 );
					remove_action( 'login_head', 'login_custom_head', 150 );
					remove_action( 'login_form', 'login_custom_form' );
					remove_action( 'init', 'buddyboss_theme_login_load' );
					remove_action( 'login_enqueue_scripts', 'login_enqueue_scripts' );
					remove_action( 'login_message', 'login_message' );
					remove_filter( 'login_headertext', 'login_headertext' );
					remove_filter( 'login_headerurl', 'login_headerurl' );
				},
				20
			);

			// Dequeue BuddyBoss Theme login styles.
			add_action(
				'login_enqueue_scripts',
				function () {
					wp_dequeue_style( 'buddyboss-theme-login' );
					wp_deregister_style( 'buddyboss-theme-login' );
				},
				20
			);

			// Login page.
			add_action( 'login_enqueue_scripts', array( $this, 'bb_rl_login_enqueue_scripts' ), 999 );
			add_action( 'login_head', array( $this, 'bb_rl_login_header' ), 999 );
			add_filter( 'login_headerurl', array( $this, 'bb_rl_login_header_url' ) );
			add_action( 'login_footer', array( $this, 'bb_rl_login_footer' ), 999 );
			add_filter( 'login_message', array( $this, 'bb_rl_signin_login_message' ) );
			add_action( 'login_form', array( $this, 'bb_rl_login_custom_form' ) );

			add_action( 'login_form_retrievepassword', array( $this, 'bb_rl_overwrite_login_email_field_label_hook' ) );
			add_action( 'login_form_lostpassword', array( $this, 'bb_rl_overwrite_login_email_field_label_hook' ) );
			add_action( 'login_form_login', array( $this, 'bb_rl_overwrite_login_email_field_label_hook' ) );

			add_action( 'wp_login_errors', array( $this, 'bb_rl_wp_login_errors' ) );
		}

		/**
		 * Whether the current AJAX request comes from a legacy (non-ReadyLaunch) template UI.
		 *
		 * Legacy JS sends `bb_legacy_template` so the response is rendered with the
		 * default template stack, e.g. from the theme's Elementor activity widget.
		 *
		 * @since BuddyBoss 3.7.1
		 *
		 * @return bool True when the request asks for legacy template markup.
		 */
		public static function bb_rl_is_legacy_template_ajax() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			return wp_doing_ajax() && ! empty( $_POST['bb_legacy_template'] );
		}

		/**
		 * Restore the default BuddyBoss/BuddyPress template stack.
		 *
		 * Removes ReadyLaunch template locations and re-adds the standard ones so that
		 * bboss_locate_template() and bboss_locate_template_asset() resolve files from the
		 * default template directories instead of ReadyLaunch.
		 *
		 * @since BuddyBoss 2.21.0
		 */
		protected function bb_rl_restore_default_template_stack() {
			remove_filter( 'bp_get_template_stack', array( $this, 'add_template_stack' ), PHP_INT_MAX );
			add_filter( 'bp_get_template_stack', 'bboss_add_template_stack_locations' );
		}

		/**
		 * Load hooks for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		protected function load_hooks() {

			add_action( 'bp_init', array( $this, 'bb_rl_init' ), 9 );

			// Add Dynamic colours.
			add_action( 'wp_head', array( $this, 'bb_rl_dynamic_colors' ) );

			add_action( bboss_ajax_action_hook( 'bb_fetch_header_messages' ), array( $this, 'bb_fetch_header_messages' ) );
			add_action( bboss_ajax_action_hook( 'bb_fetch_header_notifications' ), array( $this, 'bb_fetch_header_notifications' ) );
			add_action( bboss_ajax_action_hook( 'bb_mark_notification_read' ), array( $this, 'bb_mark_notification_read' ) );

			add_filter( 'bp_core_avatar_full_width', array( $this, 'bb_rl_avatar_full_width' ) );
			add_filter( 'bp_core_avatar_full_height', array( $this, 'bb_rl_avatar_full_height' ) );
			add_filter( 'bp_core_avatar_thumb_width', array( $this, 'bb_rl_avatar_thumb_width' ) );
			add_filter( 'bp_core_avatar_thumb_height', array( $this, 'bb_rl_avatar_thumb_height' ) );

			add_filter( 'heartbeat_received', array( $this, 'bb_heartbeat_unread_notifications' ), 12, 2 );
			add_filter( 'heartbeat_nopriv_received', array( $this, 'bb_heartbeat_unread_notifications' ), 12, 2 );

			// Directory filters.
			add_filter( 'bp_nouveau_get_filter_label', array( $this, 'bb_nouveau_get_filter_label_hook' ), 10, 2 );
			add_filter( 'bp_nouveau_get_filter_id', array( $this, 'bb_rl_prefix_key' ) );
			add_filter( 'bp_nouveau_get_nav_id', array( $this, 'bb_rl_prefix_key' ) );

			add_filter( 'bp_nouveau_register_scripts', array( $this, 'bb_rl_nouveau_register_scripts' ), 99, 1 );

			add_filter( bboss_ajax_action_hook( 'bb_rl_invite_form' ), array( $this, 'bb_rl_invite_form_callback' ) );

			if ( bboss_is_active( 'messages' ) ) {
				add_filter( 'bp_get_send_message_button_args', array( $this, 'bb_rl_override_send_message_button_text' ) );
			}

			add_filter( 'bb_member_directories_get_profile_actions', array( $this, 'bb_rl_member_directories_get_profile_actions' ), 10, 3 );

			// override default images for the avatar image.
			add_filter( 'bb_attachments_get_default_profile_group_avatar_image', array( $this, 'bb_rl_group_default_group_avatar_image' ), 999, 2 );

			add_filter( 'bp_core_register_common_scripts', array( $this, 'bb_rl_register_common_scripts' ), 999, 1 );
			add_filter( 'bp_core_register_common_styles', array( $this, 'bb_rl_register_common_styles' ), 999, 1 );

			add_filter( 'bp_core_get_js_strings', array( $this, 'bb_rl_modify_js_strings' ), 20, 1 );

			// Update notification item action links.
			add_filter( 'bp_get_the_notification_mark_unread_link', array( $this, 'bb_rl_notifications_mark_unread_link' ), 1, 1 );
			add_filter( 'bp_get_the_notification_mark_read_link', array( $this, 'bb_rl_notifications_mark_read_link' ), 1, 1 );
			add_filter( 'bp_get_the_notification_delete_link', array( $this, 'bb_rl_notifications_delete_link' ), 1, 1 );

			add_filter( 'bp_nouveau_get_nav_link_text', array( $this, 'bb_rl_get_nav_link_text' ), 10, 3 );

			if ( bboss_is_active( 'search' ) ) {
				add_filter( 'bp_search_results_group_start_html', array( $this, 'bb_rl_modify_search_results_group_start_html' ), 11 );
				add_filter( 'bp_search_results_group_end_html', array( $this, 'bb_rl_modify_search_results_group_start_html' ), 11 );
			}

			add_filter( 'bp_activity_get_visibility_levels', array( $this, 'bb_rl_modify_visibility_levels' ), 10 );
			add_filter( 'bp_media_get_visibility_levels', array( $this, 'bb_rl_modify_visibility_levels' ), 10 );

			if ( bboss_is_active( 'xprofile' ) ) {
				add_filter( 'bp_xprofile_get_visibility_levels', array( $this, 'bb_rl_modify_xprofile_visibility_levels' ) );
			}

			if ( bboss_is_active( 'friends' ) ) {
				add_filter( 'bp_get_add_friend_button', array( $this, 'bb_rl_modify_add_friend_button' ) );
			}

			add_action( 'bp_template_title', array( $this, 'bb_rl_remove_sso_template_title' ), 0 );

			add_filter( 'bp_nouveau_get_notifications_filters', array( $this, 'bb_rl_modify_notifications_filters' ) );

			add_filter( 'bp_moderation_user_report_button', array( $this, 'bb_rl_modify_member_report_button' ), 10 );

			if ( bboss_enable_content_counts() ) {
				add_filter( 'bp_nouveau_nav_has_count', array( $this, 'bb_rl_modify_nav_get_count' ), 10, 2 );
				add_filter( 'bp_nouveau_get_nav_count', array( $this, 'bb_rl_modify_nav_get_count' ), 10, 2 );
			}

			add_filter( 'bp_nouveau_get_submit_button', array( $this, 'bb_rl_modify_bp_nouveau_get_submit_button' ) );

		}

		/**
		 * Required load for BuddyBoss ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return void
		 */
		protected function bb_rl_required_load() {
			// Dequeue theme/plugins styles.
			add_action( 'wp_enqueue_scripts', array( $this, 'bb_dequeue_styles' ), PHP_INT_MAX );
			add_action( 'wp_enqueue_scripts', array( $this, 'bb_enqueue_scripts' ), 1 );
			add_action( 'wp_head', array( $this, 'bb_rl_start_buffering' ), 0 );
			add_action( 'wp_footer', array( $this, 'bb_rl_end_buffering' ), 999 );
			add_filter( 'body_class', array( $this, 'bb_rl_theme_body_classes' ) );
			add_filter( 'script_loader_src', array( $this, 'bb_rl_script_loader_src' ), PHP_INT_MAX, 2 );
			add_action( 'bb_rl_get_template_part_content', array( $this, 'bb_rl_get_template_part_content' ), 10, 1 );
		}

		/**
		 * Initialise the hooks on BuddyBoss init.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_init() {

			$this->load_component_integration();

			// Remove page content actions.
			remove_action( 'bp_before_directory_members_page', 'bboss_members_directory_page_content' );
			remove_action( 'bp_before_directory_media', 'bboss_media_directory_page_content' );

			// Remove profile search form on members directory.
			remove_action( 'bp_before_directory_members', 'bboss_profile_search_show_form' );

			// Removed for update notification item action links.
			remove_filter( 'bp_get_the_notification_mark_unread_link', 'bboss_nouveau_notifications_mark_unread_link', 10, 1 );
			remove_filter( 'bp_get_the_notification_mark_read_link', 'bboss_nouveau_notifications_mark_read_link', 10, 1 );
			remove_filter( 'bp_get_the_notification_delete_link', 'bboss_nouveau_notifications_delete_link', 10, 1 );

			// Remove BuddyPressHelper search filter at a later priority to ensure it's already added.
			if ( bboss_is_active( 'search' ) ) {
				add_action( 'bp_init', array( $this, 'bb_rl_remove_buddypress_helper_search_filter' ), 20 );
			}

			if ( bboss_is_active( 'forums' ) ) {
				add_filter( 'bb_nouveau_get_activity_inner_buttons', array( $this, 'bb_rl_activity_inner_buttons' ), 20, 2 );
				add_filter( 'bbp_ajax_reply', array( $this, 'bb_rl_ajax_reply' ) );
				add_action( 'bbp_new_reply_pre_extras', array( $this, 'bb_rl_new_reply_pre_extras' ), 99 );
				add_action( 'bbp_new_reply_post_extras', array( $this, 'bb_rl_new_reply_post_extras' ), 99 );
				add_action( 'wp_ajax_bboss_quick_reply_ajax', array( $this, 'bb_rl_activity_quick_reply' ) );

				if ( class_exists( 'BBPressHelper' ) ) {
					remove_filter( 'bb_nouveau_get_activity_inner_buttons', array( 'BBPressHelper', 'theme_activity_entry_buttons' ), 20, 2 );
					remove_filter( 'bbp_ajax_reply', array( 'BBPressHelper', 'ajax_reply' ) );
					remove_action( 'bbp_new_reply_pre_extras', array( 'BBPressHelper', 'new_reply_pre_extras' ), 99 );
					remove_action( 'bbp_new_reply_post_extras', array( 'BBPressHelper', 'new_reply_post_extras' ), 99 );
					remove_action( 'wp_ajax_quick_reply_ajax', array( 'BBPressHelper', 'activity_quick_reply_ajax_cb' ) );
				}

				add_filter( 'bbp_after_get_topic_stick_link_parse_args', array( $this, 'bb_rl_modify_get_topic_stick_link_parse_args' ), 10 );
			}

			add_filter( 'paginate_links_output', array( $this, 'bb_rl_filter_paginate_links_output' ), 10, 2 );

			/**
			 * Fires after ReadyLaunch has finished its own init work, so
			 * integrations can attach their ReadyLaunch-specific overrides
			 * (template filters, enqueues, meta-boxes, etc.) at the right
			 * moment — i.e. AFTER bb_rl_load() but before LearnDash/theme
			 * templates render.
			 *
			 * The LearnDash integration (buddyboss-learndash) used to live
			 * at bboss()->compatibility_dir . '/class-bb-readylaunch-learndash-helper.php'
			 * inside Platform. It now hooks this action from inside the
			 * addon instead.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param BBoss_Readylaunch $readylaunch The current ReadyLaunch instance.
			 */
			do_action( 'bb_integration_readylaunch_loaded', $this );
		}

		/**
		 * Remove BuddyPressHelper search filter at a later priority.
		 *
		 * @since BuddyBoss 2.9.30
		 */
		public function bb_rl_remove_buddypress_helper_search_filter() {
			if ( function_exists( 'buddyboss_theme' ) && buddyboss_theme()->buddypress_helper() ) {
				$buddypress_helper = buddyboss_theme()->buddypress_helper();
				if ( $buddypress_helper && is_object( $buddypress_helper ) ) {
					remove_filter( 'bp_search_results_group_start_html', array( $buddypress_helper, 'filter_bp_search_results_group_start_html' ), 10, 2 );
				}
			}
		}

		/**
		 * Mark notification as unread link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $link The link.
		 *
		 * @return string
		 */
		public function bb_rl_notifications_mark_unread_link( $link = '' ) {
			return $this->bb_rl_notifications_link(
				$link,
				__( 'Mark as unread', 'buddyboss-community-social-network-groups-forums' ),
				'bb-icons-rl-eye-slash',
				__( 'Mark as unread', 'buddyboss-community-social-network-groups-forums' )
			);
		}

		/**
		 * Mark the notification as read link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $link The link.
		 *
		 * @return string
		 */
		public function bb_rl_notifications_mark_read_link( $link = '' ) {
			return $this->bb_rl_notifications_link(
				$link,
				__( 'Mark as read', 'buddyboss-community-social-network-groups-forums' ),
				'bb-icons-rl-check',
				__( 'Mark as read', 'buddyboss-community-social-network-groups-forums' )
			);
		}

		/**
		 * Delete notification link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $link The link.
		 *
		 * @return string
		 */
		public function bb_rl_notifications_delete_link( $link = '' ) {
			return $this->bb_rl_notifications_link(
				$link,
				__( 'Delete notification', 'buddyboss-community-social-network-groups-forums' ),
				'bb-icons-rl-trash',
				__( 'Delete notification', 'buddyboss-community-social-network-groups-forums' )
			);
		}

		/**
		 * Generate notification link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $link       The link.
		 * @param string $bp_tooltip The tooltip.
		 * @param string $icon       The icon.
		 * @param string $label      The label.
		 *
		 * @return string
		 */
		private function bb_rl_notifications_link( $link = '', $bp_tooltip = '', $icon = '', $label = '' ) {
			$link = str_replace( 'class="', 'class="bp-tooltip ', $link );
			preg_match( '/<a\s[^>]*>(.*)<\/a>/siU', $link, $match );

			if ( ! empty( $match[0] ) && ! empty( $match[1] ) && ! empty( $icon ) && ! empty( $bp_tooltip ) ) {
				$link = str_replace(
					'>' . $match[1] . '<',
					sprintf(
						' data-bp-tooltip-pos="up" data-bp-tooltip="%1$s"><span class="%2$s" aria-hidden="true"></span><span class="bb_rl_label">%3$s</span><',
						esc_attr( $bp_tooltip ),
						sanitize_html_class( $icon ),
						( ! empty( $label ) ? $label : $match[1] )
					),
					$match[0]
				);
			}

			return $link;
		}

		/**
		 * The side menu items and their state when nothing has been saved for them.
		 *
		 * One list for the sidebar and for the settings screen, so the screen shows what the
		 * sidebar prints. Messages and notifications are off: the header already has them.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return array Item id => { enabled, order, icon }.
		 */
		public static function bb_rl_get_sidebar_defaults() {
			return array(
				'activity_feed' => array(
					'enabled' => true,
					'order'   => 0,
					'icon'    => 'pulse',
				),
				'members'       => array(
					'enabled' => true,
					'order'   => 1,
					'icon'    => 'users',
				),
				'groups'        => array(
					'enabled' => true,
					'order'   => 2,
					'icon'    => 'users-three',
				),
				'courses'       => array(
					'enabled' => true,
					'order'   => 3,
					'icon'    => 'graduation-cap',
				),
				'forums'        => array(
					'enabled' => true,
					'order'   => 4,
					'icon'    => 'chat-text',
				),
				'messages'      => array(
					'enabled' => false,
					'order'   => 5,
					'icon'    => 'chat-teardrop-text',
				),
				'notifications' => array(
					'enabled' => false,
					'order'   => 6,
					'icon'    => 'bell',
				),
			);
		}

		/**
		 * Get the order of sidebar items.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return array The ordered array of sidebar items.
		 */
		public function bb_rl_get_sidebar_order() {

			$defaults = self::bb_rl_get_sidebar_defaults();

			if ( ! bboss_is_active( 'activity' ) ) {
				unset( $defaults['activity_feed'] );
			}
			if ( ! bboss_is_active( 'groups' ) ) {
				unset( $defaults['groups'] );
			}
			if ( ! bboss_is_active( 'forums' ) ) {
				unset( $defaults['forums'] );
			}
			if ( ! bboss_is_active( 'messages' ) ) {
				unset( $defaults['messages'] );
			}
			if ( ! bboss_is_active( 'notifications' ) ) {
				unset( $defaults['notifications'] );
			}
			if ( ! $this->bb_is_sidebar_enabled_for_courses() ) {
				unset( $defaults['courses'] );
			}

			$raw_settings = wp_parse_args(
				bboss_get_option( 'bb_rl_side_menu', array() ),
				$defaults
			);

			$settings = array_map(
				function ( $item ) {
					return array(
						'enabled' => ! empty( $item['enabled'] ),
						'order'   => isset( $item['order'] ) ? (int) $item['order'] : 0,
						'icon'    => isset( $item['icon'] ) ? $item['icon'] : '',
					);
				},
				$raw_settings
			);

			if ( empty( $settings ) ) {
				return array();
			}

			// Sort items by order.
			uasort(
				$settings,
				function ( $a, $b ) {
					return ( $a['order'] ?? 0 ) - ( $b['order'] ?? 0 );
				}
			);

			// Filter out disabled items.
			$ordered_items = array();
			foreach ( $settings as $key => $item ) {
				if ( ! empty( $item['enabled'] ) ) {
					$is_active = false;
					if ( 'activity_feed' === $key && bboss_is_active( 'activity' ) ) {
						$is_active     = true;
						$item['url']   = bboss_get_activity_directory_permalink();
						$item['label'] = __( 'News Feed', 'buddyboss-community-social-network-groups-forums' );
					} elseif ( 'members' === $key ) {
						$is_active     = true;
						$item['url']   = bboss_get_members_directory_permalink();
						$item['label'] = __( 'Members', 'buddyboss-community-social-network-groups-forums' );
					} elseif ( 'groups' === $key && bboss_is_active( 'groups' ) ) {
						$is_active     = true;
						$item['url']   = bboss_get_groups_directory_permalink();
						$item['label'] = __( 'Groups', 'buddyboss-community-social-network-groups-forums' );
					} elseif ( 'forums' === $key && bboss_is_active( 'forums' ) ) {
						$is_active     = true;
						$item['url']   = bboss_bbp_get_forums_url();
						$item['label'] = __( 'Forums', 'buddyboss-community-social-network-groups-forums' );
					} elseif ( 'courses' === $key ) {
						$item['label'] = __( 'Courses', 'buddyboss-community-social-network-groups-forums' );
						$item['url']   = '';

						/**
						 * Filter the courses nav resolution in ReadyLaunch's
						 * primary nav. Integrations return a modified array
						 * with 'is_active' => true and 'url' => <archive URL>
						 * to claim ownership of the courses nav item.
						 *
						 * First subscriber whose return sets is_active=true
						 * wins, by natural filter ordering. Subscribers that
						 * don't apply should return $info unchanged.
						 *
						 * LearnDash (buddyboss-learndash) subscribes to this
						 * filter in BBLDVERSION. Tutor LMS and MemberPress
						 * Courses are still resolved inline below until
						 * their own addon extractions land.
						 *
						 * @since BuddyBoss 3.0.0
						 *
						 * @param array $info { is_active: bool, url: string }.
						 */
						$info = apply_filters(
							'bb_readylaunch_primary_nav_courses_info',
							array(
								'is_active' => false,
								'url'       => '',
							)
						);

						if ( ! empty( $info['is_active'] ) ) {
							$is_active   = true;
							$item['url'] = ! empty( $info['url'] ) ? $info['url'] : '';
						} elseif (
							class_exists( 'memberpress\courses\helpers\Courses' ) &&
							class_exists( 'memberpress\courses\models\Course' )
						) {
							$is_active   = true;
							$item['url'] = get_post_type_archive_link( memberpress\courses\models\Course::$cpt );
						}
					} elseif ( 'messages' === $key && bboss_is_active( 'messages' ) && is_user_logged_in() ) {
						$is_active     = true;
						$item['url']   = trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() );
						$item['label'] = __( 'Messages', 'buddyboss-community-social-network-groups-forums' );
					} elseif ( 'notifications' === $key && bboss_is_active( 'notifications' ) && is_user_logged_in() ) {
						$is_active     = true;
						$item['url']   = bboss_get_notifications_permalink();
						$item['label'] = __( 'Notifications', 'buddyboss-community-social-network-groups-forums' );
					}
					if ( $is_active ) {
						if ( ! empty( $item['icon'] ) ) {
							$item['icon'] = 'bb-icons-rl-' . $item['icon'];
						} else {
							$item['icon'] = '';
						}

						$ordered_items[ $key ] = $item;
					}
				}
			}

			return $ordered_items;
		}

		/**
		 * Get the template part content for readylaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_get_template_part_content() {
			// Initialize LearnDash variables.
			$is_ld_course_archive = false;
			$is_ld_lesson_archive = false;
			$is_ld_topic_archive  = false;
			$is_ld_quiz_archive   = false;
			$is_ld_assignment     = false;
			$is_ld_exam           = false;
			$is_ld_group_archive  = false;
			$is_ld_group_single   = false;

			// Initialize MemberPress variables.
			$is_mp_course_archive    = false;
			$is_mp_course_single     = false;
			$is_mp_lesson_single     = false;
			$is_mp_assignment_single = false;
			$is_mp_quiz_single       = false;

			// Check LearnDash post types.
			if ( function_exists( 'learndash_get_post_type_slug' ) ) {
				$is_ld_course_archive = is_post_type_archive( learndash_get_post_type_slug( 'course' ) );
				$is_ld_topic_archive  = is_post_type_archive( learndash_get_post_type_slug( 'topic' ) );
				$is_ld_lesson_archive = is_post_type_archive( learndash_get_post_type_slug( 'lesson' ) );
				$is_ld_quiz_archive   = is_post_type_archive( learndash_get_post_type_slug( 'quiz' ) );
				$is_ld_assignment     = is_singular( learndash_get_post_type_slug( 'assignment' ) );
				$is_ld_exam           = is_singular( learndash_get_post_type_slug( 'exam' ) );
				$is_ld_group_archive  = is_post_type_archive( learndash_get_post_type_slug( 'group' ) );
				$is_ld_group_single   = is_singular( learndash_get_post_type_slug( 'group' ) );
			}

			// Check for MemberPress courses archive.
			if ( class_exists( 'memberpress\courses\helpers\Courses' ) && memberpress\courses\helpers\Courses::is_course_archive() ) {
				$is_mp_course_archive = true;
			}

			// Check for MemberPress single pages.
			global $post;
			if ( is_single() && ! empty( $post ) && is_a( $post, 'WP_Post' ) ) {
				$post_type = $post->post_type;

				if ( class_exists( 'memberpress\courses\models\Course' ) && memberpress\courses\models\Course::$cpt === $post_type ) {
					$is_mp_course_single = true;
				} elseif ( class_exists( 'memberpress\courses\models\Lesson' ) && memberpress\courses\models\Lesson::$cpt === $post_type ) {
					$is_mp_lesson_single = true;
				} elseif ( class_exists( 'memberpress\assignments\models\Assignment' ) && memberpress\assignments\models\Assignment::$cpt === $post_type ) {
					$is_mp_assignment_single = true;
				} elseif ( class_exists( 'memberpress\quizzes\models\Quiz' ) && memberpress\quizzes\models\Quiz::$cpt === $post_type ) {
					$is_mp_quiz_single = true;
				}
			}

			// Load appropriate template based on page type.
			if ( $is_ld_course_archive ) {
				bboss_get_template_part( 'learndash/ld30/course-loop' );
			} elseif ( $is_mp_course_archive ) {
				bboss_get_template_part( 'memberpress/courses/archive-mpcs-courses' );
			} elseif ( $is_mp_course_single ) {
				bboss_get_template_part( 'memberpress/courses/single-mpcs-course' );
			} elseif ( $is_mp_lesson_single ) {
				bboss_get_template_part( 'memberpress/courses/single-mpcs-lesson' );
			} elseif ( $is_mp_assignment_single ) {
				bboss_get_template_part( 'memberpress/assignments/single-mpcs-assignment' );
			} elseif ( $is_mp_quiz_single ) {
				bboss_get_template_part( 'memberpress/quizzes/single-mpcs-quiz' );
			} elseif (
				$is_ld_topic_archive ||
				$is_ld_lesson_archive ||
				$is_ld_quiz_archive ||
				$is_ld_group_archive ||
				$is_ld_group_single ||
				$this->bb_rl_is_learndash_registration_page() ||
				$this->bb_rl_is_learndash_reset_password_page()
			) {
				$page_class = 'archive';
				if ( $is_ld_group_single ) {
					$page_class = 'single';
				} elseif ( $this->bb_rl_is_learndash_registration_page() ) {
					$page_class = 'learndash-registration';
				} elseif ( $this->bb_rl_is_learndash_reset_password_page() ) {
					$page_class = 'learndash-reset-password';
				}
				bboss_get_template_part(
					'learndash/ld30/default',
					null,
					array(
						'page_class' => $page_class,
						'post_type'  => get_post_type(),
					)
				);
			} elseif ( $is_ld_assignment ) {
				bboss_get_template_part( 'learndash/ld30/assignment' );
			} elseif ( $is_ld_exam ) {
				bboss_get_template_part( 'learndash/ld30/challenge-exam' );
			} elseif ( is_singular( 'post' ) && $this->bb_rl_is_page_enabled_for_integration( 'blog' ) ) {
				bboss_get_template_part( 'blog/single-post' );
			} elseif ( ( is_home() || is_author() || is_category() || is_tag() || is_date() ) && $this->bb_rl_is_page_enabled_for_integration( 'blog' ) ) {
				bboss_get_template_part( 'blog/loop-post' );
			} else {
				the_content();
			}
		}

		/**
		 * Override full width for avatar in ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return int
		 */
		public function bb_rl_avatar_full_width() {
			return 384;
		}

		/**
		 * Override full height for avatar in ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return int
		 */
		public function bb_rl_avatar_full_height() {
			return 384;
		}

		/**
		 * Override thumb width for avatar in ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return int
		 */
		public function bb_rl_avatar_thumb_width() {
			return 200;
		}

		/**
		 * Override thumb height for avatar in ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return int
		 */
		public function bb_rl_avatar_thumb_height() {
			return 200;
		}

		/**
		 * Check if ReadyLaunch is enabled for the current directory.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if ReadyLaunch is enabled, false otherwise.
		 */
		public function bb_is_readylaunch_enabled_for_page() {

			$retval = (
				bboss_is_members_directory() ||
				bboss_is_media_directory() ||
				bboss_is_activity_directory() ||
				bboss_is_groups_directory() ||
				bboss_is_group_single() ||
				bboss_is_group_activity() ||
				bboss_is_group_create() ||
				bboss_is_user() ||
				bboss_is_single_activity() ||
				bboss_is_user_activity() ||
				bboss_is_messages_component() ||
				bboss_is_current_component( 'media' ) ||
				is_admin() ||
				wp_doing_ajax() ||
				self::bb_is_network_search() ||
				(
					(
						is_login() ||
						bboss_is_register_page()
					) &&
					$this->bb_rl_is_page_enabled_for_integration( 'registration' )
				) ||
				bboss_is_activation_page() ||
				$this->bb_rl_is_learndash_page() || // Add check for LearnDash pages.
				$this->bb_rl_is_memberpress_courses_page() // Add check for MemberPress Courses pages.
			);

			/**
			 * Filter to check if ReadyLaunch is enabled for the current page.
			 */
			return apply_filters( 'bb_is_readylaunch_enabled_for_page', $retval );
		}

		/**
		 * Check if the network search is enabled.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the network search is enabled, false otherwise.
		 */
		public static function bb_is_network_search() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$bp_search = isset( $_REQUEST['bp_search'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['bp_search'] ) ) : '';
			if (
				bboss_is_active( 'search' ) &&
				! empty( $bp_search )
			) {
				return true;
			}

			return false;
		}

		/**
		 * Check if the admin is enabled.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the admin is enabled, false otherwise.
		 */
		private function bb_is_readylaunch_admin_enabled() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

			if (
				(
					is_admin() &&
					! wp_doing_ajax() &&
					! empty( $page ) &&
					'bp-settings' === $page &&
					! empty( $tab ) &&
					'bp-document' === $tab
				)
			) {
				return true;
			}

			return false;
		}

		/**
		 * Register the ReadyLaunch menus.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_register_readylaunch_menus() {

			// Register the ReadyLaunch menu locations for the block theme. Keep it once a menu has
			// been assigned to it: on a block theme it is the only location, and dropping it made
			// Appearance > Menus fail with "does not support navigation menus".
			$nav_menu_locations = get_theme_mod( 'nav_menu_locations', array() );
			if ( empty( $nav_menu_locations ) || isset( $nav_menu_locations['bb-readylaunch'] ) ) {
				register_nav_menus(
					array( 'bb-readylaunch' => __( 'ReadyLaunch', 'buddyboss-community-social-network-groups-forums' ) )
				);
			}

			// Define the menus to create.
			$menus = array(
				'readylaunch' => __( 'ReadyLaunch', 'buddyboss-community-social-network-groups-forums' ),
			);

			foreach ( $menus as $menu_slug => $menu_name ) {
				$check_menu = wp_get_nav_menu_object( $menu_slug );
				if ( ! $check_menu ) {
					wp_create_nav_menu( $menu_name );
				}
			}
		}

		/**
		 * Check if the request is for a media, video, document or feature image preview file.
		 *
		 * @since BuddyBoss 3.8.2
		 *
		 * @return bool True if the request is served by a file preview template.
		 */
		public function bb_rl_is_file_preview_request() {
			$query_vars = array(
				'bb-media-preview',
				'media-attachment-id',
			);

			/**
			 * Filters the query vars that mark a request as a file preview.
			 *
			 * Each entry is a query var name, or an array of query var names that must all be set.
			 *
			 * @since BuddyBoss 3.8.2
			 *
			 * @param array $query_vars Query var names, or arrays of query var names.
			 */
			$query_vars = (array) apply_filters( 'bb_rl_file_preview_query_vars', $query_vars );

			foreach ( $query_vars as $query_var ) {
				$required_vars = (array) $query_var;
				if ( empty( $required_vars ) ) {
					continue;
				}

				foreach ( $required_vars as $required_var ) {
					if ( ! is_string( $required_var ) || empty( get_query_var( $required_var ) ) ) {
						continue 2;
					}
				}

				return true;
			}

			return false;
		}

		/**
		 * Override the page templates.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $template Template to override.
		 *
		 * @return string ReadyLaunch layout template.
		 */
		public function override_page_templates( $template ) {
			// Check if this is a 404 page.
			global $wp_query;
			if ( $wp_query->is_404() ) {
				// For 404 pages, don't use ReadyLaunch layout.
				// Let WordPress handle the 404 template naturally.
				$this->bb_rl_maybe_restore_default_template_stack();

				return $template;
			}

			// File preview URLs only set custom query vars, so they count as the blog home.
			// Keep the template their own handler picked (PROD-10917).
			if ( $this->bb_rl_is_file_preview_request() ) {
				return $template;
			}

			// @since BuddyBoss 2.21.0 Only use ReadyLaunch register template when setting is enabled.
			if ( bboss_is_register_page() ) {
				if ( $this->bb_rl_is_page_enabled_for_integration( 'registration' ) ) {
					$this->bb_rl_required_load();
					return bboss_locate_template( 'register.php' );
				}

				// Login & Registration is disabled — restore default template stack
				// so BuddyPress templates are used instead of ReadyLaunch.
				$this->bb_rl_restore_default_template_stack();

				// Use the theme's wrapper template (buddyboss-platform.php, or buddypress.php where that
				// name is accepted) which provides the full page wrapper (header, logo, footer) for the
				// register form.
				$theme_bp_template = locate_template( bboss_get_theme_wrapper_templates() );
				if ( $theme_bp_template ) {
					return $theme_bp_template;
				}

				/*
				 * Theme compatibility ran while the ReadyLaunch stack was still active, so $template can
				 * be ReadyLaunch's inner `buddypress.php` (the form without header, styles or footer).
				 * Without a theme `buddypress.php` (block themes have none) use the theme's page template,
				 * which renders the register form through the page content.
				 */
				if ( false !== strpos( wp_normalize_path( $template ), '/readylaunch/' ) ) {
					$page_template = get_page_template();
					if ( $page_template ) {
						return $page_template;
					}
				}

				// Fallback: let WordPress handle it normally.
				return $template;
			}

			if ( bboss_is_activation_page() ) {
				return bboss_locate_template( 'activate.php' );
			}

			if (
				$this->bb_is_readylaunch_forums() ||
				$this->bb_is_readylaunch_enabled_for_page()
			) {
				$this->bb_rl_required_load();
				return bboss_locate_template( 'layout.php' );
			}

			$this->bb_rl_maybe_restore_default_template_stack();

			return $template;
		}

		/**
		 * Remove the page content for ReadyLaunch forums and the discussion page.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param object $retval The page object.
		 *
		 * @return bool True if it's a ReadyLaunch forums page, false otherwise.
		 */
		public function bb_rl_forums_get_page_by_path( $retval ) {
			if (
				(
					bboss_bbp_is_topic_archive() ||
					bboss_bbp_is_forum_archive()
				) &&
				is_object( $retval ) &&
				! empty( $retval->post_content )
			) {
				$retval->post_content = '';
			}

			return $retval;
		}

		/**
		 * Add custom template stack for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $stack The current template stack.
		 *
		 * @return array The modified template stack with ReadyLaunch custom location.
		 */
		public function add_template_stack( $stack ) {
			$stylesheet_dir = get_stylesheet_directory();
			$template_dir   = get_template_directory();

			$stack = array_flip( $stack );

			unset( $stack[ $stylesheet_dir ], $stack[ $template_dir ] );

			$stack = array_flip( $stack );

			$custom_location = 'readylaunch';

			foreach ( $stack as $key => $value ) {

				// Check if the path already ends with readylaunch to prevent recursive appending.
				$normalized_path = untrailingslashit( $value );
				if ( 0 === substr_compare( $normalized_path, $custom_location, -strlen( $custom_location ) ) ) {
					continue;
				}

				$stack[ $key ] = untrailingslashit( trailingslashit( $value ) . $custom_location );
			}

			return $stack;
		}

		/**
		 * Add forum template stack for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $stack The template stack.
		 *
		 * @return array
		 */
		public function add_forum_template_stack( $stack ) {
			$stylesheet_dir = get_stylesheet_directory();
			$template_dir   = get_template_directory();

			$stack = array_flip( $stack );

			unset( $stack[ $stylesheet_dir ], $stack[ $template_dir ] );

			$stack = array_flip( $stack );

			// Add ReadyLaunch forum template directory at the first index (highest priority).
			$readylaunch_forum_dir = bboss()->plugin_dir . 'bboss-templates/bboss-nouveau/readylaunch/forums/';
			array_unshift( $stack, $readylaunch_forum_dir );

			return $stack;
		}

		/**
		 * Enqueue ReadyLaunch scripts.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_enqueue_scripts() {
			$min = bboss_core_get_minified_asset_suffix();

			wp_enqueue_script( 'bb-readylaunch-front', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-front{$min}.js", array( 'jquery', 'bp-select2', 'bp-nouveau' ), bboss_get_version(), true );

			// Enqueue select2 CSS to ensure it's available for ReadyLaunch.
			wp_enqueue_style( 'bp-select2' );

			// Enqueue Cropper.js.
			wp_enqueue_script( 'bb-cropper-js' );
			wp_enqueue_style( 'bb-cropper-css' );

			wp_enqueue_style( 'bb-readylaunch-font', bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/assets/fonts/fonts.css', array(), bboss_get_version() );
			wp_enqueue_style( 'bb-readylaunch-style-main', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/main{$min}.css", array(), bboss_get_version() );
			wp_style_add_data( 'bb-readylaunch-style-main', 'rtl', 'replace' );
			if ( $min ) {
				wp_style_add_data( 'bb-readylaunch-style-main', 'suffix', $min );
			}

			// Register only if it's an Activity component.
			if ( bboss_is_active( 'activity' ) && bboss_is_activity_component() ) {
				wp_enqueue_style( 'bb-readylaunch-activity', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/activity{$min}.css", array(), bboss_get_version() );
				wp_style_add_data( 'bb-readylaunch-activity', 'rtl', 'replace' );
				if ( $min ) {
					wp_style_add_data( 'bb-readylaunch-activity', 'suffix', $min );
				}
			}

			// ReadyLaunch templates use the BB icon font well beyond the activity pages: the
			// Like button on a group feed, the check mark in a member header, the thread
			// menu in Messages, the close button of the group modals. So the font loads on
			// every ReadyLaunch page; it used to load on the activity pages only, which left
			// those icons blank elsewhere.
			$bb_icon_version = function_exists( 'bboss_icon_font_map_data' ) ? bboss_icon_font_map_data( 'version' ) : '';
			$bb_icon_version = ! empty( $bb_icon_version ) ? $bb_icon_version : bboss_get_version();
			wp_enqueue_style( 'bb-readylaunch-bb-icons', bboss()->plugin_url . "bboss-templates/bboss-nouveau/icons/css/bboss-icons{$min}.css", array(), $bb_icon_version );
			wp_enqueue_style( 'bb-readylaunch-bb-icons-map', bboss()->plugin_url . "bboss-templates/bboss-nouveau/icons/css/icons-map{$min}.css", array(), $bb_icon_version );

			// Register only if it's Message component.
			if ( bboss_is_active( 'messages' ) && bboss_is_messages_component() ) {
				wp_enqueue_style( 'bb-readylaunch-message', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/message{$min}.css", array(), bboss_get_version() );
				wp_style_add_data( 'bb-readylaunch-message', 'rtl', 'replace' );
				if ( $min ) {
					wp_style_add_data( 'bb-readylaunch-message', 'suffix', $min );
				}
			}

			// Register only if it's Groups component.
			if ( bboss_is_active( 'groups' ) ) {
				if (
					bboss_is_group_single() ||
					bboss_is_group_create() ||
					bboss_is_user_groups()
				) {
					wp_enqueue_style( 'bb-readylaunch-group-single', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/groups-single{$min}.css", array(), bboss_get_version() );
					wp_style_add_data( 'bb-readylaunch-group-single', 'rtl', 'replace' );
					if ( $min ) {
						wp_style_add_data( 'bb-readylaunch-group-single', 'suffix', $min );
					}
					wp_enqueue_script( 'bb-rl-groups' );
					wp_localize_script(
						'bb-rl-groups',
						'bbReadyLaunchGroupsVars',
						array(
							'group_id' => bboss_get_current_group_id(),
						)
					);

					if ( bboss_is_group_invites() || bboss_is_group_creation_step( 'group-invites' ) ) {
						wp_enqueue_script( 'bb-rl-group-invites' );
					}
				}
			}

			wp_enqueue_style( 'bb-icons-rl-css', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/icons/css/bboss-icons-rl{$min}.css", array(), bboss_get_version() );
			wp_style_add_data( 'bb-icons-rl-css', 'rtl', 'replace' );
			if ( $min ) {
				wp_style_add_data( 'bb-icons-rl-css', 'suffix', $min );
			}

			// Register only if it's a Blog page, or the member profile Blogs tab.
			if ( ( $this->bb_rl_is_page_enabled_for_integration( 'blog' ) && ( is_home() || is_singular( 'post' ) || is_author() || is_category() || is_tag() || is_date() ) ) || ( function_exists( 'bboss_is_current_component' ) && bboss_is_current_component( 'blog' ) ) ) {
				wp_enqueue_style( 'bb-readylaunch-blog', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/blog{$min}.css", array(), bboss_get_version() );
				wp_style_add_data( 'bb-readylaunch-blog', 'rtl', 'replace' );
				if ( $min ) {
					wp_style_add_data( 'bb-readylaunch-blog', 'suffix', $min );
				}

				wp_enqueue_script( 'bb-readylaunch-blog', bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-blog.js', array( 'jquery' ), bboss_get_version(), true );
			}

			if ( bboss_is_members_directory() ) {
				wp_register_script(
					'bb-rl-members',
					bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-members{$min}.js",
					array( 'bp-nouveau' ),
					bboss_get_version(),
					true
				);
				wp_enqueue_script( 'bb-rl-members' );

				wp_localize_script(
					'bb-rl-members',
					'bbReadyLaunchMembersVars',
					array(
						'invite_invalid_name_message' => esc_html__( 'Name is required.', 'buddyboss-community-social-network-groups-forums' ),
						'invite_valid_email'          => esc_html__( 'Please enter a valid email address.', 'buddyboss-community-social-network-groups-forums' ),
						'invite_sending_invite'       => esc_html__( 'Sending invitation', 'buddyboss-community-social-network-groups-forums' ),
						'invite_error_notice'         => esc_html__( 'There was an error submitting the form. Please try again.', 'buddyboss-community-social-network-groups-forums' ),
					)
				);
			}

			if ( bboss_is_user_profile_edit() || bboss_is_user_profile() ) {
				wp_enqueue_script( 'bb-rl-xprofile' );
			}

			// Enqueue the Forums styles for ReadyLaunch.
			$this->bb_readylaunch_forums_enqueue_styles();

			wp_localize_script(
				'bb-readylaunch-front',
				'bbReadyLaunchFront',
				array(
					'ajax_url'           => admin_url( 'admin-ajax.php' ),
					'nonce'              => wp_create_nonce( 'bb-readylaunch' ),
					'more_nav'           => esc_html__( 'More', 'buddyboss-community-social-network-groups-forums' ),
					'filter_all'         => esc_html__( 'All', 'buddyboss-community-social-network-groups-forums' ),
					'notification_error' => esc_html__( 'Failed to load data. Please try again.', 'buddyboss-community-social-network-groups-forums' ),
				)
			);

			wp_enqueue_script( 'bp-select2' );
			wp_enqueue_style( 'bp-select2' );
		}

		/**
		 * Enqueue admin styles for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_admin_enqueue_scripts() {
			$min = bboss_core_get_minified_asset_suffix();
			wp_enqueue_style( 'bb-icons-rl-css', bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/icons/css/bboss-icons-rl{$min}.css", array(), bboss_get_version() );
			wp_style_add_data( 'bb-icons-rl-css', 'rtl', 'replace' );
			if ( $min ) {
				wp_style_add_data( 'bb-icons-rl-css', 'suffix', $min );
			}
		}

		/**
		 * Enqueue admin styles for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_admin_enqueue_scripts() {
			$min = bboss_core_get_minified_asset_suffix();

			// BB icon version.
			$bb_icon_version = function_exists( 'bboss_icon_font_map_data' ) ? bboss_icon_font_map_data( 'version' ) : '';
			$bb_icon_version = ! empty( $bb_icon_version ) ? $bb_icon_version : bboss_get_version();

			// Enqueue BB icons for admin pages.
			wp_enqueue_style( 'bb-readylaunch-bb-icons', bboss()->plugin_url . "bboss-templates/bboss-nouveau/icons/css/bboss-icons{$min}.css", array(), $bb_icon_version );
			wp_enqueue_style( 'bb-readylaunch-bb-icons-map', bboss()->plugin_url . "bboss-templates/bboss-nouveau/icons/css/icons-map{$min}.css", array(), $bb_icon_version );
		}

		/**
		 * Dequeue all styles and scripts except the ones with the allowed suffix.
		 *
		 * @since BuddyBoss 2.9.00
		 * @since BuddyBoss [BBVERSION] Platform's own assets are recognised by the plugin URL, not only by the
		 *                              `buddyboss-platform` folder name.
		 */
		public function bb_dequeue_styles() {
			global $wp_styles, $wp_scripts;

			if (
				! $this->bb_is_readylaunch_enabled_for_page() &&
				! $this->bb_is_readylaunch_forums()
			) {
				return;
			}

			$allow_suffix = array(
				'bb-readylaunch',
				'query-monitor',
			);

			// Platform's own URL, whatever its folder is called or wherever the plugins directory lives.
			$own_url = defined( 'BBOSS_PLUGIN_URL' ) ? (string) constant( 'BBOSS_PLUGIN_URL' ) : '';

			// The URL path of the plugins directory: 'wp-content/plugins/' unless the site moved it.
			$plugins_path = ltrim( (string) wp_parse_url( plugins_url( '/' ), PHP_URL_PATH ), '/' );

			// Dequeue and deregister scripts.
			foreach ( $wp_scripts->queue as $handle ) {
				$src = $wp_scripts->registered[ $handle ]->src ?? '';

				if (
					false === strpos( $src, '/wp-includes/' ) &&
					( '' === $own_url || false === strpos( $src, $own_url ) ) &&
					false === strpos( $src, '/buddyboss-platform-pro/' ) &&
					false === strpos( $src, '/buddyboss-addons/' ) &&
					false === strpos( $src, '/sfwd-lms/' ) &&
					false === strpos( $src, '/learndash-course-reviews/' ) &&
					false === strpos( $src, '/instructor-role/' ) &&
					( '' === $plugins_path || false === strpos( $src, $plugins_path ) ) &&
					! $this->bb_has_allowed_suffix( $handle, $allow_suffix )
				) {
					wp_dequeue_script( $handle );
				}
			}

			// Dequeue and deregister styles.
			foreach ( $wp_styles->queue as $handle ) {
				$src = $wp_styles->registered[ $handle ]->src ?? '';

				if (
					(
						false === strpos( $src, '/wp-includes/' ) &&
						( '' === $own_url || false === strpos( $src, $own_url ) ) &&
						false === strpos( $src, '/buddyboss-platform-pro/' ) &&
						false === strpos( $src, '/buddyboss-addons/' ) &&
						false === strpos( $src, '/sfwd-lms/' ) &&
						false === strpos( $src, '/instructor-role/' ) &&
						( '' === $plugins_path || false === strpos( $src, $plugins_path ) ) &&
						! $this->bb_has_allowed_suffix( $handle, $allow_suffix )
					) ||
					'bp-nouveau-bb-icons' === $handle
				) {
					wp_dequeue_style( $handle );
				}
			}
		}

		/**
		 * Function to check if the handle has an allowed suffix.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $handle       The script handle.
		 * @param array  $allow_suffix The allowed suffix.
		 *
		 * @return bool True if the handle has an allowed suffix, false otherwise.
		 */
		private function bb_has_allowed_suffix( $handle, $allow_suffix ) {
			foreach ( $allow_suffix as $suffix ) {
				if ( false !== strpos( $handle, $suffix ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Remove specific inline styles.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $buffer The buffer content.
		 *
		 * @return string The buffer content with specific inline styles removed.
		 */
		public function bb_rl_remove_specific_inline_styles( $buffer ) {
			$remove_styles = array(
				'buddyboss_theme-style',
				'buddyboss_theme-bp-style',
				'buddyboss_theme-forums-style',
				'buddyboss_theme-learndash-style',
				'buddyboss_theme_options-dynamic-css',
				'buddyboss_theme-custom-style',
				'bb_learndash_30_custom_colors',
			);
			foreach ( $remove_styles as $style ) {
				$buffer = preg_replace( '/<style[^>]*id="' . preg_quote( $style, '/' ) . '"[^>]*>.*?<\/style>/s', '', $buffer );
			}

			return $buffer;
		}

		/**
		 * Start buffering.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_start_buffering() {
			ob_start( array( $this, 'bb_rl_remove_specific_inline_styles' ) );
		}

		/**
		 * End buffering.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_end_buffering() {
			ob_end_flush();
		}

		/**
		 * Fetch header messages.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_fetch_header_messages() {
			check_ajax_referer( 'bb-readylaunch', 'nonce' );

			$type = ! empty( $_POST['tab'] ) ? sanitize_text_field( wp_unslash( $_POST['tab'] ) ) : 'all';

			ob_start();
			bboss_get_template_part( 'header/unread-messages', null, array( 'type' => $type ) );
			$messages = ob_get_clean();
			wp_send_json_success( $messages );
		}

		/**
		 * Fetch header notifications.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_fetch_header_notifications() {
			check_ajax_referer( 'bb-readylaunch', 'nonce' );

			// The `header/unread-notifications` template calls
			// `bp_notifications_get_unread_notification_count()` (and other
			// notifications helpers) which are loaded by the notifications
			// component. Mirrors the gating used by sibling handlers like
			// `bb_mark_notification_read()` and `bb_heartbeat_unread_notifications()`.
			if ( ! bboss_is_active( 'notifications' ) ) {
				wp_send_json_error();
			}

			$page = ! empty( $_POST['page'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['page'] ) ) ) : 1;

			ob_start();
			bboss_get_template_part( 'header/unread-notifications', null, array( 'page' => $page ) );
			$notifications = ob_get_clean();
			wp_send_json_success( $notifications );
		}

		/**
		 * Check if the sidebar is enabled for courses.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the sidebar is enabled for courses, false otherwise.
		 */
		public function bb_is_sidebar_enabled_for_courses() {
			/**
			 * Allow integrations to claim courses-sidebar activation.
			 *
			 * Course plugins that do not subscribe are resolved inline
			 * below.
			 *
			 * Subscribers return true to claim is_active; false/null to
			 * defer. First truthy wins by filter priority order.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param bool $is_active Current active state (default false).
			 */
			$is_active = (bool) apply_filters( 'bb_readylaunch_courses_sidebar_is_active', false );

			if ( ! $is_active ) {
				if ( ! $is_active && class_exists( 'memberpress\courses\helpers\Courses' ) ) {
					$is_active = true;
				}
			}

			// Get sidebar setting.
			return apply_filters( 'bb_readylaunch_lms_sidebar_enabled', $is_active );
		}

		/**
		 * Check if any left sidebar section (groups or courses) is active.
		 *
		 * This function checks if the groups or courses sections are active in the left sidebar.
		 * It applies the 'bb_readylaunch_left_sidebar_courses' filter to get the arguments and
		 * Parses them to ensure they have the required structure.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param bool $data if true, then check for return data, otherwise it will check plugin is active or not.
		 *
		 * @return array|bool The active courses array if any section is active, false otherwise.
		 */
		public function bb_is_active_any_left_sidebar_section( $data ) {
			$data = (bool) $data;
			$args = apply_filters(
				'bb_readylaunch_left_sidebar_middle_content',
				array(
					'has_sidebar_data'               => $data,
					'is_sidebar_enabled_for_groups'  => true,
					'is_sidebar_enabled_for_courses' => $this->bb_is_sidebar_enabled_for_courses(),
				)
			);

			bboss_parse_args(
				$args,
				array(
					'integration' => '',
				)
			);

			if (
				! $data &&
				(
					empty( $args['groups']['integration'] ) &&
					(
						empty( $args['courses']['integration'] ) ||
						! in_array(
							$args['courses']['integration'],
							array(
								'sfwd-courses',
								'tutorlms',
								'lifterlms',
								'meprlms',
							),
							true
						)
					)
				)
			) {
				return false;
			}

			return $args;
		}

		/**
		 * Render the middle content for the left sidebar HTML.
		 *
		 * This function generates the HTML for the middle section of the left sidebar,
		 * Displaying a list of items or an error message if no items are available.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $args Array of arguments for the left sidebar middle content.
		 */
		public function bb_render_left_sidebar_middle_html( $args = array() ) {
			bboss_parse_args(
				$args,
				array(
					'heading'    => '',
					'items'      => array(),
					'error_text' => '',
				)
			);

			$title          = ! empty( $args['heading'] ) ? $args['heading'] : __( 'Courses', 'buddyboss-community-social-network-groups-forums' );
			$items          = ! empty( $args['items'] ) ? $args['items'] : array();
			$error_text     = ! empty( $args['error_text'] ) ? $args['error_text'] : __( 'There are no courses to display.', 'buddyboss-community-social-network-groups-forums' );
			$has_more_items = ! empty( $args['has_more_items'] ) ? $args['has_more_items'] : false;
			?>
			<div class="bb-rl-list">
				<h2>
					<?php
						echo esc_html( $title );
					?>
				</h2>
				<?php
				if ( ! empty( $items ) ) {
					?>
						<ul class="bb-rl-item-list" aria-live="polite" aria-relevant="all" aria-atomic="true">
						<?php
						foreach ( $items as $item ) {
							?>
									<li>
								<?php
								if ( ! empty( $item['thumbnail'] ) ) {
									?>
												<div class="item-avatar">
													<a href="<?php echo esc_url( $item['permalink'] ); ?>" aria-label="<?php echo esc_attr( $item['title'] ); ?>">
											<?php
												echo wp_kses(
													$item['thumbnail'],
													array(
														'img' => array(
															'src'    => true,
															'class'  => true,
															'id'     => true,
															'width'  => true,
															'height' => true,
															'alt'    => true,
														),
													)
												);
											?>
													</a>
												</div>
											<?php
								} else {
									?>
												<div class="item-avatar">
													<a href="<?php echo esc_url( $item['permalink'] ); ?>" title="<?php echo esc_attr( $item['title'] ); ?>" class="bb-rl-placeholder-avatar">
														<span class="bb-rl-placeholder-avatar-image"></span>
													</a>
												</div>
										<?php
								}
								?>
										<div class="item-title">
											<a href="<?php echo esc_url( $item['permalink'] ); ?>">
										<?php echo esc_html( $item['title'] ); ?>
											</a>
										</div>
									</li>
									<?php
						}
						if ( ! empty( $has_more_items ) ) {
							?>
									<a href="<?php echo ! empty( $args['show_more_link'] ) ? esc_url( $args['show_more_link'] ) : ''; ?>" class="bb-rl-show-more">
										<i class="bb-icons-rl-caret-down"></i>
								<?php echo esc_html__( 'Show More', 'buddyboss-community-social-network-groups-forums' ); ?>
									</a>
								<?php
						}
						?>
						</ul>
						<?php
				} else {
					?>
						<div class="widget-error">
						<?php
							echo esc_html( $error_text );
						?>
						</div>
						<?php
				}
				?>
			</div>
			<?php
		}

		/**
		 * Adds unread notifications to the heartbeat response.
		 *
		 * This function checks if the user is logged in and if the notification component is active.
		 * If both conditions are met, it retrieves the unread notifications template part and the total
		 * Count of unread notifications, then adds them to the response array.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $response The existing heartbeat response array.
		 * @param array $data     The data passed to the heartbeat request.
		 *
		 * @return array The modified heartbeat response array with unread notifications' data.
		 */
		public function bb_heartbeat_unread_notifications( $response = array(), $data = array() ) {
			if (
				bboss_loggedin_user_id() &&
				bboss_is_active( 'notifications' ) &&
				! empty( $data['bb_fetch_header_notifications'] )
			) {
				// Handle the mark_as_read_notifications.
				if ( ! empty( $data['mark_as_read_notifications'] ) ) {
					$ids = array_map( 'intval', explode( ',', $data['mark_as_read_notifications'] ) );
					foreach ( $ids as $id ) {
						BBoss_Notifications_Notification::update(
							array( 'is_new' => 0 ),
							array(
								'id'      => $id,
								'user_id' => bboss_loggedin_user_id(),
							)
						);
					}

					// Indicate that the notifications were processed.
					$response['mark_as_read_processed'] = true;
				}

				// Handle the delete_notifications.
				if ( ! empty( $data['mark_as_delete_notifications'] ) ) {
					$ids = array_map( 'intval', explode( ',', $data['mark_as_delete_notifications'] ) );
					foreach ( $ids as $id ) {
						BBoss_Notifications_Notification::delete(
							array(
								'id'      => $id,
								'user_id' => bboss_loggedin_user_id(),
							)
						);
					}

					// Indicate that the notifications were processed.
					$response['mark_as_delete_processed'] = true;
				}
				ob_start();
				bboss_get_template_part( 'header/unread-notifications' );
				$response['unread_notifications'] = ob_get_clean();
				$response['total_notifications']  = bboss_notifications_get_unread_notification_count( bboss_loggedin_user_id() );
			}

			return $response;
		}

		/**
		 * Marks BuddyBoss notifications as read.
		 *
		 * This function handles AJAX requests to mark notifications as read for the logged-in user.
		 * It checks if the notification component is active and verifies the AJAX nonce.
		 *
		 * Depending on the provided notification ID, it either marks a specific notification or all notifications as read.
		 * Finally, it returns the updated unread notifications count and content via a JSON response.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return void
		 */
		public function bb_mark_notification_read() {
			if ( ! bboss_is_active( 'notifications' ) ) {
				return;
			}

			check_ajax_referer( 'bb-readylaunch', 'nonce' );

			$user_id = bboss_loggedin_user_id();

			$id = ! empty( $_POST['read_notification_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['read_notification_ids'] ) ) : '';
			if ( 'all' !== $id ) {
				if ( false !== strpos( $id, ',' ) ) {
					$id = array_map( 'intval', explode( ',', $id ) );
				} else {
					$id = array( intval( $id ) );
				}
			}

			$deleted_notification_ids = ! empty( $_POST['deleted_notification_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['deleted_notification_ids'] ) ) : '';
			$deleted_notification_ids = ! empty( $deleted_notification_ids ) ? array_map( 'intval', explode( ',', $deleted_notification_ids ) ) : array();
			if ( ! empty( $deleted_notification_ids ) ) {
				foreach ( $deleted_notification_ids as $deleted_notification_id ) {
					BBoss_Notifications_Notification::delete(
						array(
							'id'      => $deleted_notification_id,
							'user_id' => $user_id,
						)
					);
				}
			}

			if ( ! empty( $id ) && 'all' !== $id ) {
				foreach ( $id as $notification_id ) {
					BBoss_Notifications_Notification::update(
						array( 'is_new' => 0 ),
						array(
							'id'      => $notification_id,
							'user_id' => $user_id,
						)
					);
				}
			} elseif ( 'all' === $id ) {
				$notification_ids = BBoss_Notifications_Notification::get(
					array(
						'user_id'           => $user_id,
						'order_by'          => 'date_notified',
						'sort_order'        => 'DESC',
						'page'              => 1,
						'per_page'          => 25,
						'update_meta_cache' => false,
					)
				);
				if ( $notification_ids ) {
					foreach ( $notification_ids as $notification_id ) {
						BBoss_Notifications_Notification::update(
							array( 'is_new' => 0 ),
							array(
								'id'      => $notification_id->id,
								'user_id' => $user_id,
							)
						);
					}
				}
			}
			$response = array();
			ob_start();
			bboss_get_template_part( 'header/unread-notifications' );
			$response['contents']            = ob_get_clean();
			$response['total_notifications'] = bboss_notifications_get_unread_notification_count( $user_id );
			wp_send_json_success( $response );
		}


		/**
		 * Filters the label for BuddyPress Nouveau filters.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $label     Label for BuddyPress Nouveau filter.
		 * @param array  $component The data filter's data-bp-filter attribute value.
		 */
		public function bb_nouveau_get_filter_label_hook( $label, $component ) {
			if ( 'members' === $component['object'] || 'groups' === $component['object'] ) {
				$label = __( 'Sort by', 'buddyboss-community-social-network-groups-forums' );
			}

			return $label;
		}

		/**
		 * Filters to add the ReadyLaunch prefix.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $key Key to readylaunch prefix.
		 */
		public function bb_rl_prefix_key( $key ) {
			return 'bb-rl-' . $key;
		}

		/**
		 * Register Scripts for the Member component
		 *
		 * @since BuddyBoss 2.9.00
		 * @since BuddyBoss 3.8.3 No longer registers the old popup library. The popup scripts come from BBoss_Nouveau::register_scripts().
		 *
		 * @param array $scripts The array of scripts to register.
		 *
		 * @return array The same array with the specific messages scripts.
		 */
		public function bb_rl_nouveau_register_scripts( $scripts = array() ) {
			if ( ! isset( $scripts['bp-nouveau'] ) ) {
				return $scripts;
			}

			return array_merge(
				$scripts,
				array(
					'bb-rl-groups'              => array(
						'file'         => bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-groups%s.js',
						'dependencies' => array( 'bp-nouveau' ),
						'footer'       => true,
					),
					'bb-rl-group-invites'       => array(
						'file'         => bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-group-invites%s.js',
						'dependencies' => array( 'bp-nouveau', 'json2', 'wp-backbone' ),
						'footer'       => true,
					),
					'bboss-guillotine-js'             => array(
						'file'         => bboss()->plugin_url . 'bboss-templates/bboss-nouveau/js/jquery.guillotine.min.js',
						'dependencies' => array( 'jquery' ),
						'version'      => bboss_get_version(),
						'footer'       => true,
					),
					'bb-rl-xprofile'            => array(
						'file'         => bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-xprofile%s.js',
						'dependencies' => array( 'bp-nouveau', 'jquery-ui-sortable' ),
						'footer'       => true,
					),
				)
			);
		}

		/**
		 * Filters the output of pagination links to add custom classes and ensure "Previous" and "Next" links are always visible.
		 *
		 * This function modifies the HTML output generated by paginate_links() by:
		 * - Adding custom classes to all pagination links.
		 * - Ensuring "Previous" and "Next" links are always visible, even if first or last page.
		 * - Add previous and next data labels.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $output The HTML output of the pagination links.
		 * @param array  $args   The arguments passed to paginate_links().
		 *
		 * @return string Modified pagination links output.
		 */
		public function bb_rl_filter_paginate_links_output( $output, $args ) {
			// Add custom class to span tags (disabled or active links).
			$output = str_replace( 'page-numbers', 'bb-rl-page-numbers', $output );

			$prev_label = esc_html__( 'Prev', 'buddyboss-community-social-network-groups-forums' );
			$next_label = esc_html__( 'Next', 'buddyboss-community-social-network-groups-forums' );

			// Use prev_text and next_text passed in the paginate_links arguments.
			$prev_text = $args['prev_text'] ?? __( '&larr; Prev', 'buddyboss-community-social-network-groups-forums' );
			$next_text = $args['next_text'] ?? __( 'Next &rarr;', 'buddyboss-community-social-network-groups-forums' );

			// Ensure Previous and Next links are always visible (even if disabled).
			if ( strpos( $output, 'prev bb-rl-page-numbers' ) === false ) {
				$prev_disabled = sprintf(
					'<span data-bb-rl-label="%s" class="prev bb-rl-page-numbers disabled">%s</span>',
					$prev_label,
					$prev_text
				);
				$output        = $prev_disabled . $output;
			} else {
				// Replace "Previous" link text with custom text and add data-bb-rl-label attribute.
				$output = preg_replace(
					'/<a(.*?)class="prev bb-rl-page-numbers(.*?)"(.*?)>(.*?)<\/a>/i',
					'<a$1class="prev bb-rl-page-numbers$2"$3 data-bb-rl-label="' . $prev_label . '">' . $prev_text . '</a>',
					$output
				);
			}

			if ( strpos( $output, 'next bb-rl-page-numbers' ) === false ) {
				$next_disabled = sprintf(
					'<span data-bb-rl-label="%s" class="next bb-rl-page-numbers disabled">%s</span>',
					$next_label,
					$next_text
				);
				$output       .= $next_disabled;
			} else {
				// Replace "Next" link text with custom text and add data-bb-rl-label attribute.
				$output = preg_replace(
					'/<a(.*?)class="next bb-rl-page-numbers(.*?)"(.*?)>(.*?)<\/a>/i',
					'<a$1class="next bb-rl-page-numbers$2"$3 data-bb-rl-label="' . $next_label . '">' . $next_text . '</a>',
					$output
				);
			}

			return $output;
		}

		/**
		 * Callback function for the invite form.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return void|false
		 */
		public function bb_rl_invite_form_callback() {
			$response = array(
				'message' => esc_html__( 'Unable to send invite.', 'buddyboss-community-social-network-groups-forums' ),
				'type'    => 'error',
			);

			$nonce = isset( $_POST['bb_rl_invite_form_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bb_rl_invite_form_nonce'] ) ) : '';

			// Verify nonce.
			if (
				empty( $nonce ) ||
				! wp_verify_nonce( $nonce, 'bb_rl_invite_form_action' )
			) {
				$response['message'] = esc_html__( 'Nonce verification failed.', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			}

			$loggedin_user_id = bboss_loggedin_user_id();

			// Check if the user is logged in.
			if ( ! $loggedin_user_id ) {
				$response['message'] = esc_html__( 'You should be logged in to send an invite.', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			}

			if ( ! bboss_is_active( 'invites' ) || ! bboss_is_post_request() || empty( $_POST['bb-rl-invite-email'] ) ) {
				wp_send_json_error( $response );
			}

			$email = strtolower( sanitize_email( wp_unslash( $_POST['bb-rl-invite-email'] ) ) );
			if ( email_exists( $email ) ) {
				$response['message'] = esc_html__( 'Email address already exists.', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			} elseif ( bboss_is_email_address_already_invited( $email, $loggedin_user_id ) ) {
				$response['message'] = esc_html__( 'The email has already been invited', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			} elseif ( ! bboss_is_allowed_register_email_address( $email ) ) {
				$response['message'] = esc_html__( 'Email address restricted.', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			} elseif ( ! bboss_allow_user_to_send_invites() ) {
				$response['message'] = esc_html__( 'Sorry, you don\'t have permission to view invites profile type.', 'buddyboss-community-social-network-groups-forums' );
				wp_send_json_error( $response );
			}

			$name        = isset( $_POST['bb-rl-invite-name'] ) ? sanitize_text_field( wp_unslash( $_POST['bb-rl-invite-name'] ) ) : '';
			$member_type = isset( $_POST['bb-rl-invite-type'] ) ? sanitize_text_field( wp_unslash( $_POST['bb-rl-invite-type'] ) ) : '';

			// The invitee's profile type maps to WP roles at activation, so only a type the
			// form offers this inviter may be stored. Matches bboss-invites/actions/invites.php.
			if ( '' !== $member_type && ! bboss_is_member_type_allowed_on_invite( $member_type ) ) {
				$member_type = '';
			}

			// A name is plain text; a serialized PHP value stored as invite meta can be turned into an object by code
			// that unserializes meta. Check what update_post_meta() will store, after its own wp_unslash().
			if ( is_serialized( wp_unslash( $name ) ) ) {
				wp_send_json_error( $response );
			}

			$subject = bboss_disable_invite_member_email_subject() && ! empty( sanitize_text_field( wp_unslash( $_POST['bp_member_invites_custom_subject'] ) ) )
				? stripslashes( wp_strip_all_tags( sanitize_text_field( wp_unslash( $_POST['bp_member_invites_custom_subject'] ) ) ) )
				: stripslashes( wp_strip_all_tags( bboss_get_member_invitation_subject() ) );

			$message = bboss_disable_invite_member_email_content() && ! empty( sanitize_text_field( wp_unslash( $_POST['bp_member_invites_custom_content'] ) ) )
				? stripslashes( wp_strip_all_tags( sanitize_textarea_field( wp_unslash( $_POST['bp_member_invites_custom_content'] ) ) ) )
				: stripslashes( wp_strip_all_tags( bboss_get_member_invitation_message() ) );

			$message .= ' ' . bboss_get_member_invites_wildcard_replace(
				stripslashes( wp_strip_all_tags( bboss_get_invites_member_invite_url() ) ),
				$email
			);

			// Composed in the inviter's own session but delivered to a plain email address with no
			// member behind it, so the request viewer is the wrong audience - it is the inviter, who
			// is never denied their own name. Pin it to the public, logged-out view. Matches the
			// non-ReadyLaunch handler in bboss-invites/actions/invites.php.
			$inviter_name = bboss_core_get_user_displayname( $loggedin_user_id, bboss_core_guest_viewer_id() );
			$email_encode = rawurlencode( $email );
			$inviter_url  = bboss_loggedin_user_domain();

			$_POST['custom_user_email']  = $email;
			$_POST['custom_user_name']   = $name;
			$_POST['custom_user_avatar'] = apply_filters(
				'bp_sent_invite_email_avatar',
				bboss_attachments_get_default_profile_group_avatar_image( array( 'object' => 'user' ) )
			);

			$accept_link = add_query_arg(
				array(
					'bp-invites' => 'accept-member-invitation',
					'email'      => $email_encode,
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Used for legitimate encoding of user ID in invite URL
					'inviter'    => base64_encode( (string) $loggedin_user_id ),
				),
				trailingslashit( bboss_get_root_domain() ) . bboss_get_signup_slug() . '/'
			);
			$accept_link = apply_filters( 'bp_member_invitation_accept_url', $accept_link );

			$args = array(
				'tokens' => array(
					'inviter.name' => $inviter_name,
					'inviter.url'  => $inviter_url,
					'invitee.url'  => $accept_link,
				),
			);

			add_filter( 'bp_email_get_salutation', '__return_false' );
			if ( ! function_exists( 'bboss_invites_kses_allowed_tags' ) ) {
				require trailingslashit( bboss()->plugin_dir . 'bboss-invites/actions' ) . '/invites.php';
			}

			bboss_send_email( 'invites-member-invite', $email, $args );

			$post_id = wp_insert_post(
				array(
					'post_author'  => $loggedin_user_id,
					'post_content' => $message,
					'post_title'   => $subject,
					'post_status'  => 'publish',
					'post_type'    => bboss_get_invite_post_type(),
				)
			);

			if ( ! $post_id ) {
				return false;
			}

			update_post_meta( $post_id, 'bp_member_invites_accepted', '' );
			update_post_meta( $post_id, '_bp_invitee_email', $email );
			update_post_meta( $post_id, '_bp_invitee_name', $name );
			update_post_meta( $post_id, '_bp_inviter_name', $inviter_name );
			update_post_meta( $post_id, '_bp_invitee_status', 0 );
			update_post_meta( $post_id, '_bp_invitee_member_type', $member_type );

			/**
			 * Fires after a member invitation is sent.
			 *
			 * @since BuddyBoss 2.9.00
			 *
			 * @param int $post_id Invitation post ID.
			 *
			 * @param int $user_id Inviter user ID.
			 */
			do_action( 'bp_member_invite_submit', $loggedin_user_id, $post_id );

			wp_send_json_success(
				array(
					'message' => esc_html__( 'Invitation sent successfully', 'buddyboss-community-social-network-groups-forums' ),
					'type'    => 'success',
				)
			);
		}

		/**
		 * Adds custom classes to the array of body classes.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $classes Classes for the body element.
		 *
		 * @return array
		 */
		public function bb_rl_theme_body_classes( $classes ) {
			if ( is_active_sidebar( 'bb-readylaunch-members-sidebar' ) ) {
				$classes[] = 'bb-rl-has-sidebar';
			}

			return $classes;
		}

		/**
		 * Filters the script loader source for the ReadyLaunch script.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $src    The source URL of the script.
		 * @param string $handle The handle of the script.
		 *
		 * @return string Filtered source URL.
		 */
		public function bb_rl_script_loader_src( $src, $handle ) {
			global $bp;
			$min = bboss_core_get_minified_asset_suffix();
			if ( ! empty( $src ) && 'bb-topics-manager' === $handle ) {
				$src = trailingslashit( $bp->plugin_url ) . "bboss-templates/bboss-nouveau/readylaunch/js/bboss-topics-manager{$min}.js";
			}

			return $src;
		}


		/**
		 * Override the Send Message button text.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $args Button arguments.
		 *
		 * @return array $args Filtered arguments.
		 */
		public function bb_rl_override_send_message_button_text( $args ) {
			$args['data-balloon'] = esc_html__( 'Message', 'buddyboss-community-social-network-groups-forums' );

			return $args;
		}

		/**
		 * Filters the member actions for member directories.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array  $buttons     Member profile actions.
		 * @param int    $user_id     Member ID.
		 * @param string $button_type Which type of buttons need "primary", "secondary" or "both".
		 *
		 * @return array $buttons Filtered buttons.
		 */
		public function bb_rl_member_directories_get_profile_actions( $buttons, $user_id, $button_type ) {
			$enabled_message_action = ! function_exists( 'bboss_enabled_member_directory_profile_action' ) || bboss_enabled_member_directory_profile_action( 'message' );

			// Member directories' primary actions.
			$primary_action_btn = function_exists( 'bboss_get_member_directory_primary_action' )
				? bboss_get_member_directory_primary_action()
				: '';

			if ( $enabled_message_action ) {
				// Skip if "send-private-message" action already exists.
				if (
					( isset( $buttons['primary'] ) && strpos( $buttons['primary'], 'send-private-message' ) !== false ) ||
					( isset( $buttons['secondary'] ) && strpos( $buttons['secondary'], 'send-private-message' ) !== false )
				) {
					return $buttons;
				}

				// Show "Message" button or not?
				add_filter( 'bp_force_friendship_to_message', '__return_false' );
				$is_message_active = apply_filters(
					'bb_member_loop_show_message_button',
					bboss_is_active( 'messages' ),
					$user_id,
					bboss_loggedin_user_id()
				);
				remove_filter( 'bp_force_friendship_to_message', '__return_false' );

				if ( $is_message_active ) {
					add_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
					add_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );

					if ( 'message' === $primary_action_btn ) {
						$primary_button_args               = function_exists( 'bboss_member_get_profile_action_arguments' )
							? bboss_member_get_profile_action_arguments()
							: array();
						$primary_button_args['link_class'] = 'bb-rl-send-message-disabled';
						$buttons['primary']                = bboss_get_send_message_button( $primary_button_args );
					} else {
						$secondary_button_args               = function_exists( 'bboss_member_get_profile_action_arguments' )
							? bboss_member_get_profile_action_arguments( 'directory', 'secondary' )
							: array();
						$secondary_button_args['link_class'] = 'bb-rl-send-message-disabled';
						$buttons['secondary']               .= bboss_get_send_message_button( $secondary_button_args );
					}

					remove_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
					remove_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
				}
			}

			return $buttons;
		}

		/**
		 * Filters default group avatar image URL.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string|bool $avatar_image_url Default avatar URL, false otherwise.
		 * @param array       $params           Parameters for the avatar image.
		 *
		 * @return string|bool $avatar_image_url Default avatar URL, false otherwise.
		 */
		public function bb_rl_group_default_group_avatar_image( $avatar_image_url, $params ) {
			if ( isset( $params['object'] ) && 'group' === $params['object'] ) {
				$avatar_image_url = esc_url( bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/images/group_avatar_image.jpeg' );
			}

			return $avatar_image_url;
		}

		/**
		 * Check if the current user is a group admin.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the user is a group admin, false otherwise.
		 */
		public static function bb_is_group_admin() {
			return bboss_is_active( 'groups' ) &&
					bboss_is_group_single() &&
					bboss_get_group_current_admin_tab();
		}

		/**
		 * Register common scripts for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $scripts Array of registered scripts.
		 *
		 * @return array $scripts Array of registered scripts.
		 */
		public function bb_rl_register_common_scripts( $scripts ) {
			$min = bboss_core_get_minified_asset_suffix();
			$url = bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/';



			if ( isset( $scripts['bp-avatar'] ) ) {
				$scripts['bp-avatar']['file'] = "{$url}bboss-readylaunch-avatar{$min}.js";
			}

			if ( isset( $scripts['bp-plupload'] ) ) {
				$scripts['bp-plupload']['file'] = "{$url}bboss-readylaunch-plupload{$min}.js";
			}

			if ( isset( $scripts['bp-cover-image'] ) ) {
				$scripts['bp-cover-image']['file'] = "{$url}bboss-readylaunch-cover-image{$min}.js";
			}

			return $scripts;
		}

		/**
		 * Register common styles for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $styles Array of registered styles.
		 *
		 * @return array $styles Array of registered styles.
		 */
		public function bb_rl_register_common_styles( $styles ) {
			$min = bboss_core_get_minified_asset_suffix();
			$url = bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/css/';



			return $styles;
		}


		/**
		 * Filters the member profile buttons.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array  $buttons The member profile buttons.
		 * @param int    $user_id The user ID.
		 * @param string $type    The type of buttons (primary, secondary, etc.).
		 */
		public static function bb_rl_member_profile_buttons( $buttons, $user_id, $type ) {
			if (
				bboss_loggedin_user_id() &&
				bboss_displayed_user_id() === bboss_loggedin_user_id() &&
				bboss_loggedin_user_id() === $user_id
			) {
				$buttons['edit_profile'] = array(
					'id'                => 'edit_profile',
					'position'          => 5,
					'component'         => 'xprofile',
					'must_be_logged_in' => true,
					'button_element'    => 'a',
					'button_attr'       => array(
						'class' => 'button edit-profile',
						'href'  => bboss_loggedin_user_domain() . 'profile/edit/',
					),
					'link_text'         => esc_html__( 'Edit Profile', 'buddyboss-community-social-network-groups-forums' ),
					'link_url'          => bboss_loggedin_user_domain() . 'profile/edit/',
					'link_class'        => 'bb-rl-edit-profile',
					'prefix_link_text'  => '<i class="bb-icons-rl-pencil-simple-line"></i>',
				);
			}

			foreach ( $buttons as $key => $button ) {
				if ( ! empty( $button['button_attr'] ) ) {
					if ( ! empty( $buttons[ $key ]['button_attr']['data-title'] ) ) {
						$buttons[ $key ]['button_attr']['data-balloon-pos'] = 'up';
						$buttons[ $key ]['button_attr']['data-balloon']     = $buttons[ $key ]['button_attr']['data-title'];
					}
				}
			}

			if ( ! empty( $buttons['reject_friendship'] ) && bboss_is_current_action( 'requests' ) ) {
				$buttons['reject_friendship']['link_text']        = esc_html__( 'Reject', 'buddyboss-community-social-network-groups-forums' );
				$buttons['reject_friendship']['prefix_link_text'] = '<i class="bb-icons-rl-x"></i>';
			}

			if ( ! empty( $buttons['accept_friendship'] ) && bboss_is_current_action( 'requests' ) ) {
				$buttons['accept_friendship']['link_text']        = esc_html__( 'Accept', 'buddyboss-community-social-network-groups-forums' );
				$buttons['accept_friendship']['prefix_link_text'] = '<i class="bb-icons-rl-check"></i>';
			}

			return $buttons;
		}

		/**
		 * Modify the JS strings.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $strings The JS strings.
		 *
		 * @return array $strings The modified JS strings.
		 */
		public function bb_rl_modify_js_strings( $strings ) {
			$translated_string = __( '\'s post', 'buddyboss-community-social-network-groups-forums' );

			if (
				bboss_is_active( 'media' )
			) {
				$strings['media']['i18n_strings']['theater_title'] = $translated_string;
				$strings['media']['create_album_title']            = esc_html__( 'Create new album', 'buddyboss-community-social-network-groups-forums' );
				$strings['media']['bb_rl_invalid_media_type']      = __( 'Different types of media cannot be uploaded to a post', 'buddyboss-community-social-network-groups-forums' );
			}

			if ( bboss_is_active( 'messages' ) ) {
				$strings['messages']['i18n']['to_placeholder'] = __( 'Start typing a name', 'buddyboss-community-social-network-groups-forums' );
			}

			if ( bboss_is_active( 'moderation' ) ) {
				$strings['moderation']['block_member'] = __( 'Block member', 'buddyboss-community-social-network-groups-forums' );
			}

			if ( bboss_is_active( 'groups' ) ) {
				$strings['groups']['i18n']['sending_request']      = esc_html__( 'Sending request', 'buddyboss-community-social-network-groups-forums' );
				$strings['groups']['i18n']['cancel_request_group'] = esc_html__( 'Canceling request', 'buddyboss-community-social-network-groups-forums' );
				$strings['groups']['member_invites_none']          = bboss_nouveau_get_user_feedback( 'member-invites-none' );
			}

			if ( bboss_is_active( 'friends' ) ) {
				$strings['friends']['member_requests_none'] = bboss_nouveau_get_user_feedback( 'member-requests-none' );
				$strings['friends']['members_loop_none']    = bboss_nouveau_get_user_feedback( 'members-loop-none' );
			}

			return $strings;
		}

		/**
		 * Enqueue the login scripts.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_login_enqueue_scripts() {
			wp_enqueue_style( 'bb-rl-login-fonts', bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/assets/fonts/fonts.css', array(), bboss_get_version() );
			wp_enqueue_style( 'bb-rl-login-style', bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/css/login.css', array(), bboss_get_version() );
			wp_style_add_data( 'bb-rl-login-style', 'rtl', 'replace' );
			wp_enqueue_style( 'bb-rl-login-style-icons', bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/icons/css/bboss-icons-rl.min.css', array(), bboss_get_version() );
			wp_style_add_data( 'bb-rl-login-style-icons', 'rtl', 'replace' );
		}

		/**
		 * Modify the login header.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_login_header() {
			bboss_get_template_part( 'common/header-register' );
		}


		/**
		 * Custom Login Link
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_login_header_url() {
			if ( function_exists( 'bboss' ) && isset( bboss()->buddyboss ) ) {
				$enable_private_network = bboss_get_option( 'bp-enable-private-network' );

				if ( '0' === $enable_private_network ) {
					return '#';
				}
			}

			return home_url();
		}

		/**
		 * Modify the login footer.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_login_footer() {
			$inline_js = <<<'JS'
			jQuery( document ).ready( function ( $ ) {
				var $forgetMeNot = $( '.login p.forgetmenot' );
				var $lostMeNot = $( '.login p.lostmenot' );
				$( $lostMeNot ).before( $forgetMeNot );

				var $updatedClose = $( '.bb-rl-updated-close' );
				if ( $updatedClose.length > 0 ) {
					$updatedClose.on( 'click', function() {
						$( this ).closest( '.message' ).hide();
					} );
				}
			} );
JS;

			wp_print_inline_script_tag( $inline_js );
		}

		/**
		 * Modify the login message.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $message The login message.
		 *
		 * @return string $message The modified login message.
		 */
		public function bb_rl_signin_login_message( $message ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action                   = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
			$confirm_admin_email_page = false;
			if ( 'wp-login.php' === $GLOBALS['pagenow'] && ! empty( $action ) && 'confirm_admin_email' === $action ) {
				$confirm_admin_email_page = true;
			}

			if ( false === $confirm_admin_email_page ) {
				if ( empty( $message ) ) {
					return sprintf(
						'<div class="login-heading"><h2>%s</h2></div>',
						__( 'Sign in to your account', 'buddyboss-community-social-network-groups-forums' )
					);
				} else {
					return $message;
				}
			} else {
				return $message;
			}
		}

		/**
		 * Modify the login form to add a forgot password link.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_login_custom_form() {
			?>
			<p class="lostmenot"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot Password?', 'buddyboss-community-social-network-groups-forums' ); ?></a></p>
			<?php
		}

		/**
		 * Generate color shades from base color (500 level).
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param string $base_color Hex color code (will be used as level 500).
		 *
		 * @return array Array of color shades from 100 to 900.
		 */
		private function bb_rl_generate_color_shades( $base_color ) {
			// Normalize base color.
			$base_color = strtoupper( ltrim( $base_color, '#' ) );

			// If the base color is the default #4946FE, return the exact palette.
			if ( '4946FE' === $base_color ) {
				return array(
					100 => '#DDE4FF',
					200 => '#C2CDFF',
					300 => '#9DABFF',
					400 => '#767EFF',
					500 => '#4946FE',
					600 => '#4937F4',
					700 => '#3E2BD7',
					800 => '#3325AE',
					900 => '#2E2689',
				);
			}

			// For other colors, use HSL-based generation.
			$hsl    = $this->bb_rl_hex_to_hsl( $base_color );
			$shades = array();

			$adjustments = array(
				100 => array( 'h' => 4, 's' => - 0.35, 'l' => 0.42 ),
				200 => array( 'h' => 2, 's' => - 0.20, 'l' => 0.32 ),
				300 => array( 'h' => 1, 's' => - 0.10, 'l' => 0.22 ),
				400 => array( 'h' => 0, 's' => - 0.02, 'l' => 0.12 ),
				500 => array( 'h' => 0, 's' => 0, 'l' => 0 ),
				600 => array( 'h' => - 1, 's' => 0.03, 'l' => - 0.08 ),
				700 => array( 'h' => - 3, 's' => 0.08, 'l' => - 0.18 ),
				800 => array( 'h' => - 6, 's' => 0.12, 'l' => - 0.32 ),
				900 => array( 'h' => - 8, 's' => 0.18, 'l' => - 0.45 ),
			);

			foreach ( $adjustments as $level => $adj ) {
				if ( $level == 500 ) {
					$shades[ $level ] = '#' . $base_color;
				} else {
					// Apply HSL adjustments
					$new_h = $hsl['h'] + $adj['h'];
					$new_s = max( 0, min( 1, $hsl['s'] + $adj['s'] ) );
					$new_l = max( 0, min( 1, $hsl['l'] + $adj['l'] ) );

					// Convert back to hex
					$shades[ $level ] = $this->bb_rl_hsl_to_hex( $new_h, $new_s, $new_l );
				}
			}

			return $shades;
		}

		/**
		 * Convert hex color to HSL.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param string $hex Hex color without #.
		 *
		 * @return array HSL values.
		 */
		private function bb_rl_hex_to_hsl( $hex ) {
			$r = hexdec( substr( $hex, 0, 2 ) ) / 255;
			$g = hexdec( substr( $hex, 2, 2 ) ) / 255;
			$b = hexdec( substr( $hex, 4, 2 ) ) / 255;

			$max  = max( $r, $g, $b );
			$min  = min( $r, $g, $b );
			$diff = $max - $min;

			// Lightness
			$l = ( $max + $min ) / 2;

			if ( $diff == 0 ) {
				$h = $s = 0; // achromatic
			} else {
				// Saturation
				$s = $l > 0.5 ? $diff / ( 2 - $max - $min ) : $diff / ( $max + $min );

				// Hue
				switch ( $max ) {
					case $r:
						$h = ( $g - $b ) / $diff + ( $g < $b ? 6 : 0 );
						break;
					case $g:
						$h = ( $b - $r ) / $diff + 2;
						break;
					case $b:
						$h = ( $r - $g ) / $diff + 4;
						break;
				}
				$h /= 6;
			}

			return array( 'h' => $h * 360, 's' => $s, 'l' => $l );
		}

		/**
		 * Convert HSL to hex color.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param float $h Hue (0-360).
		 * @param float $s Saturation (0-1).
		 * @param float $l Lightness (0-1).
		 *
		 * @return string Hex color with #.
		 */
		private function bb_rl_hsl_to_hex( $h, $s, $l ) {
			$h = fmod( $h, 360 );
			if ( $h < 0 ) {
				$h += 360;
			}
			$h /= 360;

			if ( $s == 0 ) {
				$r = $g = $b = $l; // achromatic
			} else {
				$hue2rgb = function ( $p, $q, $t ) {
					if ( $t < 0 ) {
						$t += 1;
					}
					if ( $t > 1 ) {
						$t -= 1;
					}
					if ( $t < 1 / 6 ) {
						return $p + ( $q - $p ) * 6 * $t;
					}
					if ( $t < 1 / 2 ) {
						return $q;
					}
					if ( $t < 2 / 3 ) {
						return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
					}

					return $p;
				};

				$q = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
				$p = 2 * $l - $q;

				$r = $hue2rgb( $p, $q, $h + 1 / 3 );
				$g = $hue2rgb( $p, $q, $h );
				$b = $hue2rgb( $p, $q, $h - 1 / 3 );
			}

			return sprintf( '#%02x%02x%02x',
				round( $r * 255 ),
				round( $g * 255 ),
				round( $b * 255 )
			);
		}

		/**
		 * Add dynamic colours to the frontend.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_dynamic_colors() {
			$color_light = bboss_get_option( 'bb_rl_color_light', '#4946fe' );
			$color_dark  = bboss_get_option( 'bb_rl_color_dark', '#9747FF' );

			// Generate color shades for light mode (500 is base).
			$light_shades = $this->bb_rl_generate_color_shades( $color_light );

			// Generate color shades for dark mode (500 is base).
			$dark_shades = $this->bb_rl_generate_color_shades( $color_dark );

			// The rules are buffered and printed in place on wp_head through the style API (was a raw style tag).
			ob_start();
			?>
				:root {
					/* Light mode color shades. */
					--bb-rl-background-brand-secondary-color: <?php echo esc_attr( $light_shades[100] ); ?>;
					--bb-rl-background-brand-secondary-hover-color: <?php echo esc_attr( $light_shades[200] ); ?>;
					--bb-rl-background-brand-disabled-color: <?php echo esc_attr( $light_shades[400] ); ?>;
					--bb-rl-icon-brand-disabled-color: <?php echo esc_attr( $light_shades[400] ); ?>;
					--bb-rl-background-brand-primary-hover-color: <?php echo esc_attr( $light_shades[600] ); ?>;
					--bb-rl-text-brand-secondary-color: <?php echo esc_attr( $light_shades[800] ); ?>;
					--bb-rl-icon-brand-primary-color: <?php echo esc_attr( $light_shades[800] ); ?>;
					--bb-rl-border-brand-primary-color: <?php echo esc_attr( $light_shades[800] ); ?>;

					/* Keep backward compatibility. */
					--bb-rl-primary-color: <?php echo esc_attr( $color_light ); ?>;
				}

				.bb-rl-dark-mode {
					/* Dark mode color shades. */
					--bb-rl-background-brand-secondary-color: <?php echo esc_attr( $dark_shades[100] ); ?>;
					--bb-rl-text-brand-secondary-color: <?php echo esc_attr( $dark_shades[200] ); ?>;
					--bb-rl-border-brand-primary-color: <?php echo esc_attr( $dark_shades[200] ); ?>;
					--bb-rl-icon-brand-primary-color: <?php echo esc_attr( $dark_shades[200] ); ?>;
					--bb-rl-primary-300: <?php echo esc_attr( $dark_shades[300] ); ?>;
					--bb-rl-background-brand-disabled-color: <?php echo esc_attr( $dark_shades[400] ); ?>;
					--bb-rl-icon-brand-disabled-color: <?php echo esc_attr( $dark_shades[400] ); ?>;
					--bb-rl-background-brand-primary-hover-color: <?php echo esc_attr( $dark_shades[600] ); ?>;
					--bb-rl-primary-700: <?php echo esc_attr( $dark_shades[700] ); ?>;
					--bb-rl-background-brand-secondary-color: <?php echo esc_attr( $dark_shades[800] ); ?>;
					--bb-rl-background-brand-secondary-hover-color: <?php echo esc_attr( $dark_shades[900] ); ?>;

					/* Keep backward compatibility. */
					--bb-rl-primary-color: <?php echo esc_attr( $color_dark ); ?>;
				}
			<?php
			wp_register_style( 'bb-rl-dynamic-colors', false, array(), bboss_get_version() );
			wp_add_inline_style( 'bb-rl-dynamic-colors', trim( ob_get_clean() ) );
			wp_print_styles( array( 'bb-rl-dynamic-colors' ) );
		}

		/**
		 * Filter the search JS settings for ReadyLaunch
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $settings Search settings array.
		 *
		 * @return array Modified settings.
		 */
		public function bb_rl_filter_search_js_settings( $settings ) {
			// Set the autocomplete selector for ReadyLaunch search form.
			$settings['rl_autocomplete_selector'] = '.bb-rl-network-search-modal .search-form';

			return $settings;
		}

		/**
		 * Register the ReadyLaunch Header block.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_register_blocks() {
			// Register block assets.
			$this->register_readylaunch_header_assets();

			bboss_register_block(
				array(
					'metadata'        => trailingslashit( bboss()->plugin_dir ) . 'bboss-core/blocks/readylaunch-header',
					'render_callback' => 'bboss_block_render_readylaunch_header_block',
				)
			);
		}

		/**
		 * Register assets for the ReadyLaunch Header block.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		private function register_readylaunch_header_assets() {
			$plugin_url = trailingslashit( bboss()->plugin_url );
			$plugin_dir = trailingslashit( bboss()->plugin_dir );
			$min        = bboss_core_get_minified_asset_suffix();

			// Register the editor script.
			$asset_file = $plugin_dir . 'bboss-core/blocks/readylaunch-header/index.asset.php';

			if ( ! file_exists( $asset_file ) ) {
				return;
			}

			$asset = include $asset_file;

			// Register the admin script.
			wp_register_script(
				'buddyboss-readylaunch-header-editor-script',
				$plugin_url . 'bboss-core/blocks/readylaunch-header/index.js',
				$asset['dependencies'],
				$asset['version'],
				true
			);

			wp_set_script_translations( 'buddyboss-readylaunch-header-editor-script', 'buddyboss-community-social-network-groups-forums', bboss()->plugin_dir . 'languages/' );

			// Register the view script.
			wp_register_script(
				'bb-readylaunch-header-view',
				$plugin_url . 'bboss-core/blocks/readylaunch-header/view.js',
				array( 'jquery', 'bp-nouveau', 'bp-select2', 'wp-i18n' ),
				bboss_get_version(),
				true
			);

			wp_localize_script(
				'bb-readylaunch-header-view',
				'bbReadyLaunchFront',
				array(
					'ajax_url'           => admin_url( 'admin-ajax.php' ),
					'nonce'              => wp_create_nonce( 'bb-readylaunch' ),
					'more_nav'           => esc_html__( 'More', 'buddyboss-community-social-network-groups-forums' ),
					'filter_all'         => esc_html__( 'All', 'buddyboss-community-social-network-groups-forums' ),
					'notification_error' => esc_html__( 'Failed to load data. Please try again.', 'buddyboss-community-social-network-groups-forums' ),
				)
			);

			wp_set_script_translations( 'bb-readylaunch-header-view', 'buddyboss-community-social-network-groups-forums', bboss()->plugin_dir . 'languages/' );

			wp_register_style(
				'bb-icons-rl-css',
				$plugin_url . "bboss-templates/bboss-nouveau/readylaunch/icons/css/bboss-icons-rl{$min}.css",
				array(),
				bboss_get_version()
			);
		}

		/**
		 * Enqueue LMS styles for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_readylaunch_lms_enqueue_styles() {
			if ( ! bboss_is_readylaunch_enabled() || ( ! class_exists( 'SFWD_LMS' ) && ! class_exists( 'memberpress\courses\helpers\Courses' ) ) ) {
				return;
			}

			// Enqueue LearnDash ReadyLaunch styles.
			wp_enqueue_style(
				'bb-readylaunch-lms',
				bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/css/lms.css',
				array(),
				bboss_get_version()
			);
			wp_style_add_data( 'bb-readylaunch-lms', 'rtl', 'replace' );
		}

		/**
		 * Enqueue MemberPress Courses styles for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_readylaunch_meprlms_enqueue_styles() {
			if ( ! bboss_is_readylaunch_enabled() || ! class_exists( 'memberpress\courses\helpers\Courses' ) ) {
				return;
			}

			// Enqueue MemberPress Courses ReadyLaunch styles.
			wp_enqueue_style(
				'bb-readylaunch-meprlms',
				bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/css/meprlms.css',
				array(),
				bboss_get_version()
			);
			wp_style_add_data( 'bb-readylaunch-meprlms', 'rtl', 'replace' );

			// Enqueue our MemberPress Courses helper JavaScript.
			wp_enqueue_script(
				'bb-readylaunch-meprlms-js',
				bboss()->plugin_url . 'bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-meprlms.js',
				array( 'jquery' ),
				bboss_get_version(),
				true
			);

			wp_localize_script(
				'bb-readylaunch-meprlms-js',
				'bbReadylaunchMeprlms',
				array(
					'courses_url' => home_url( '/courses/' ),
				)
			);
		}

		/**
		 * Check whether the current request is a page owned by an integration.
		 *
		 * Integrations (LearnDash, etc.) subscribe to the
		 * `bb_rl_is_integration_page` filter to claim pages by key. Platform
		 * holds no integration-specific detection — all post-type, URL,
		 * taxonomy, and shortcode knowledge lives in the integration addon.
		 *
		 * @since BuddyBoss 3.0.0
		 *
		 * @param string $key Detection key, e.g. 'learndash',
		 *                    'learndash_registration', 'learndash_reset_password'.
		 * @return bool True when a subscriber claims the current page for $key.
		 */
		public function bb_rl_is_integration_page( $key ) {
			/**
			 * Filters whether the current request is an integration-owned page.
			 *
			 * Integrations subscribe here with their own post-type / URL
			 * / shortcode detection. Return true to claim the page; return
			 * $is_page (the incoming value) to stay neutral.
			 *
			 * @since BuddyBoss 3.0.0
			 *
			 * @param bool   $is_page Whether the current page is integration-owned.
			 * @param string $key     Detection key.
			 */
			return (bool) apply_filters( 'bb_rl_is_integration_page', false, $key );
		}

		/**
		 * Check if the current page is a LearnDash page.
		 *
		 * Thin wrapper over the generic `bb_rl_is_integration_page` filter.
		 * Kept public so themes and third-party plugins can keep calling it.
		 * Detection logic lives in the `buddyboss-learndash` addon.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the current page is a LearnDash page, false otherwise.
		 */
		public function bb_rl_is_learndash_page() {
			return $this->bb_rl_is_integration_page( 'learndash' );
		}

		/**
		 * Return the theme mode option.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_get_theme_mode() {
			$bb_rl_theme_mode = bboss_get_option( 'bb_rl_theme_mode', 'light' );

			return $bb_rl_theme_mode;
		}

		/**
		 * Return the theme logo option.
		 *
		 * When the stored logo carries an attachment ID, the URL is resolved from the
		 * attachment so it follows the current upload/offload location. If the
		 * attachment no longer exists, an empty array is returned so templates fall
		 * back to the site title instead of rendering a broken image. The stored
		 * option is not modified.
		 *
		 * @since BuddyBoss 2.9.00
		 * @since BuddyBoss 3.7.0 Resolves the URL from the attachment ID and drops deleted attachments.
		 *
		 * @param string $key The key of the logo (`light` or `dark`).
		 *
		 * @return array Empty array, or array with `id`, `url`, `alt` and `title` keys.
		 */
		public function bb_rl_get_theme_logo( $key ) {
			$raw  = bboss_get_option( 'bb_rl_' . sanitize_key( $key ) . '_logo', array() );
			$logo = array();

			if ( is_numeric( $raw ) ) {
				// Legacy shape: a bare attachment ID.
				$raw = array( 'id' => (int) $raw );
			}

			if ( is_array( $raw ) && ! empty( $raw ) ) {
				$logo = wp_parse_args(
					$raw,
					array(
						'id'    => 0,
						'url'   => '',
						'alt'   => '',
						'title' => '',
					)
				);

				$attachment_id = absint( $logo['id'] );
				if ( $attachment_id > 0 ) {
					$url         = wp_get_attachment_url( $attachment_id );
					$logo['url'] = $url ? $url : '';
				}

				if ( empty( $logo['url'] ) ) {
					$logo = array();
				}
			}

			return $logo;
		}

		/**
		 * Function to check pages is enabled for integration.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $page The page to check.
		 *
		 * @return bool True if the page is enabled for integration, false otherwise.
		 */
		public function bb_rl_is_page_enabled_for_integration( $page ) {
			if ( 'registration' === $page && ( ! bboss_enable_site_registration() || bboss_allow_custom_registration() ) ) {
				return false;
			}

			$enabled_pages = bboss_get_option( 'bb_rl_enabled_pages' );

			return ! empty( $enabled_pages[ $page ] );
		}

		/**
		 * Check if current page is a LearnDash registration page.
		 *
		 * Thin wrapper over the generic `bb_rl_is_integration_page` filter.
		 * Kept public for theme / third-party callers. Detection logic lives
		 * in the `buddyboss-learndash` addon.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @return bool True if current page is a LearnDash registration page.
		 */
		public function bb_rl_is_learndash_registration_page() {
			return $this->bb_rl_is_integration_page( 'learndash_registration' );
		}

		/**
		 * Check if the current page is a LearnDash reset password page.
		 *
		 * Thin wrapper over the generic `bb_rl_is_integration_page` filter.
		 * Kept public for theme / third-party callers. Detection logic lives
		 * in the `buddyboss-learndash` addon.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @return bool True if the current page is a LearnDash reset password page, false otherwise.
		 */
		public function bb_rl_is_learndash_reset_password_page() {
			return $this->bb_rl_is_integration_page( 'learndash_reset_password' );
		}

		/**
		 * Check if the current page is a MemberPress courses page.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the current page is a MemberPress courses page, false otherwise.
		 */
		public function bb_rl_is_memberpress_courses_page() {
			if ( ! class_exists( 'memberpress\courses\helpers\Courses' ) || ! $this->bb_rl_is_page_enabled_for_integration( 'courses' ) ) {
				return false;
			}

			global $post, $wp_query;

			// Method 1: Use MemberPress's own detection methods (most reliable).
			if ( isset( $post ) && is_a( $post, 'WP_Post' ) ) {
				// Check if this is a course page using MemberPress helper.
				if (
					class_exists( 'memberpress\courses\helpers\Courses' ) &&
					method_exists( 'memberpress\courses\helpers\Courses', 'is_a_course' ) &&
					memberpress\courses\helpers\Courses::is_a_course( $post )
				) {
					return true;
				}

				// Check if this is a lesson page using MemberPress helper.
				if (
					class_exists( 'memberpress\courses\helpers\Lessons' ) &&
					method_exists( 'memberpress\courses\helpers\Lessons', 'is_a_lesson' ) &&
					memberpress\courses\helpers\Lessons::is_a_lesson( $post )
				) {
					return true;
				}
			}

			// Method 2: Check for course archive using URL patterns.
			if (
				class_exists( 'memberpress\courses\helpers\Courses' ) &&

				method_exists( 'memberpress\courses\helpers\Courses', 'get_permalink_base' )
			) {
				$courses_base = memberpress\courses\helpers\Courses::get_permalink_base();
				if ( ! empty( $courses_base ) && isset( $_SERVER['REQUEST_URI'] ) ) {
					$request_uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
					// Check if this is the courses archive page.
					if ( strpos( $request_uri, '/' . $courses_base ) !== false ) {
						return true;
					}
				}
			}

			// Method 3: Fallback to post type detection.
			$post_type = '';

			// Check global $post first.
			if ( isset( $post ) && is_a( $post, 'WP_Post' ) && ! empty( $post->post_type ) ) {
				$post_type = $post->post_type;
			}

			// Get post type using WordPress function.
			if ( empty( $post_type ) && function_exists( 'get_post_type' ) ) {
				$current_post_type = get_post_type();
				if ( ! empty( $current_post_type ) ) {
					$post_type = $current_post_type;
				}
			}

			// Check queried object.
			if ( empty( $post_type ) && is_object( $wp_query ) ) {
				$queried_object = get_queried_object();
				if ( $queried_object && isset( $queried_object->post_type ) && ! empty( $queried_object->post_type ) ) {
					$post_type = $queried_object->post_type;
				}
			}

			// Check query vars.
			if ( empty( $post_type ) && is_object( $wp_query ) && isset( $wp_query->query_vars['post_type'] ) && ! empty( $wp_query->query_vars['post_type'] ) ) {
				$post_type = $wp_query->query_vars['post_type'];
			}

			// Method 4: Check against known MemberPress post types.
			if ( ! empty( $post_type ) && is_single() ) {

				// Check if this is a course post type.
				if ( class_exists( 'memberpress\courses\models\Course' ) && memberpress\courses\models\Course::$cpt === $post_type ) {
					return true;
				}

				// Check if this is a lesson post type.
				if ( class_exists( 'memberpress\courses\models\Lesson' ) && memberpress\courses\models\Lesson::$cpt === $post_type ) {
					return true;
				}

				// Check if this is an assignment post type.
				if ( class_exists( 'memberpress\assignments\models\Assignment' ) && memberpress\assignments\models\Assignment::$cpt === $post_type ) {
					return true;
				}

				// Check if this is a quiz post type.
				if ( class_exists( 'memberpress\quizzes\models\Quiz' ) && memberpress\quizzes\models\Quiz::$cpt === $post_type ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Get the header menu option.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_get_header_menu_location() {
			$header_menu_slug = bboss_get_option( 'bb_rl_header_menu', 'readylaunch' );

			if ( empty( $header_menu_slug ) ) {
				return '';
			}

			$header_menu_id = '';
			$menus          = wp_get_nav_menu_object( $header_menu_slug );
			if ( ! empty( $menus ) ) {
				$header_menu_id = $menus->term_id;
			}

			return $header_menu_id;
		}

		/**
		 * Check if the current page is a BuddyBoss ReadyLaunch Forums page.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @return bool True if the current page is a ReadyLaunch Forums page, false otherwise.
		 */
		public function bb_is_readylaunch_forums() {
			return bboss_is_active( 'forums' )
					&& (
						bboss_bbp_is_forum_archive() ||
						bboss_bbp_is_topic_archive() ||
						bboss_bbp_is_single_forum() ||
						bboss_bbp_is_forum_edit() ||
						( bboss_bbp_is_single_topic() && ! bboss_is_activity_component() ) ||
						bboss_bbp_is_topic_edit() ||
						bboss_bbp_is_topic_split() ||
						bboss_bbp_is_topic_merge() ||
						bboss_bbp_is_single_reply() ||
						bboss_bbp_is_reply_edit() ||
						bboss_bbp_is_reply_move() ||
						bboss_bbp_is_single_view() ||
						bboss_bbp_is_search() ||
						bboss_bbp_is_topic_tag_edit() ||
						bboss_bbp_is_topic_tag() ||
						is_singular( bboss_bbp_get_topic_post_type() ) ||
						is_singular( bboss_bbp_get_forum_post_type() ) ||
						is_singular( bboss_bbp_get_reply_post_type() ) ||
						is_post_type_archive( bboss_bbp_get_topic_post_type() ) ||
						is_post_type_archive( bboss_bbp_get_forum_post_type() ) ||
						is_post_type_archive( bboss_bbp_get_reply_post_type() ) ||
						(
							bboss_bbp_is_group_forums_active() &&
							(
								bboss_is_group_single() ||
								bboss_is_group_forum_topic() ||
								bboss_is_group_forum_topic_edit()
							)
						)
					);
		}

		/**
		 * Drop the default forum draft pack when ReadyLaunch supplies its own.
		 *
		 * Both packs construct their own instance against the same forms and
		 * each fires its own lazy draft fetch, so the page ran two of
		 * everything. This was previously attempted with
		 * `wp_deregister_script()` / `wp_dequeue_script()`, which cannot work
		 * from anywhere in the enqueue phase, for two independent reasons:
		 *
		 *  - The ReadyLaunch enqueue runs on `wp_enqueue_scripts` at priority
		 *    1, while bbPress enqueues from `bbp_enqueue_scripts` at priority
		 *    10 — so a dequeue there ran before the handle existed and was a
		 *    guaranteed no-op.
		 *  - Raising the priority does not help either. The bbPress theme
		 *    compat class hooks its `enqueue_scripts()` to **both**
		 *    `bbp_enqueue_scripts` AND `wp_footer`, and the enqueue goes
		 *    through `bboss_bbp_enqueue_script()`, which calls `wp_register_script()`
		 *    and `wp_enqueue_script()`. The footer pass therefore re-registers
		 *    and re-enqueues the handle, undoing any dequeue that ran earlier
		 *    in the request — including one at `PHP_INT_MAX`.
		 *
		 * So the handle is removed before it is ever enqueued instead.
		 * `bbp_default_scripts` is applied inside `enqueue_scripts()`
		 * immediately before the enqueue loop, which means it applies on both
		 * of those invocation paths and the result cannot be undone later.
		 *
		 * Gated on the page context and NOT on whether the ReadyLaunch handle
		 * is already enqueued, which was the first thing tried here and is
		 * wrong: the decisive pass is the `template_include` one above, and
		 * ReadyLaunch does not enqueue its own pack until `wp_enqueue_scripts`
		 * priority 1, which is later. Measured on that pass — the replacement
		 * reads as not enqueued while the page is unambiguously a ReadyLaunch
		 * forum, so a `wp_script_is()` gate skips the one call that matters
		 * and the default pack ships anyway.
		 *
		 * `bb_is_readylaunch_forums()` is the same predicate that decides
		 * whether ReadyLaunch takes the page over at all, so the two decisions
		 * cannot drift apart. It is read from the main query, captured by
		 * {@see bb_rl_capture_forum_page_ownership()} before bbPress renders:
		 * a topic or forum shortcode on an ordinary page also makes bbPress add
		 * this handle, but that page stays on the theme template and must keep
		 * the default pack.
		 *
		 * @since BuddyBoss 3.7.1
		 *
		 * @param array $scripts Handle => attributes map bbPress is about to enqueue.
		 * @return array
		 */
		public function bb_rl_remove_default_topic_reply_draft_script( $scripts ) {
			if ( ! is_array( $scripts ) || ! isset( $scripts['bb-topic-reply-draft'] ) ) {
				return $scripts;
			}

			// A `[bbp-single-topic]` or `[bbp-single-forum]` shortcode on an
			// ordinary page makes bb_is_readylaunch_forums() true while it renders,
			// but that page keeps the theme template and never loads the
			// ReadyLaunch pack. Decide from the main query instead, so such a page
			// keeps the default pack and its drafts.
			$readylaunch_owns_page = null === $this->bb_rl_owns_forum_page ? $this->bb_is_readylaunch_forums() : $this->bb_rl_owns_forum_page;

			if ( $readylaunch_owns_page ) {
				unset( $scripts['bb-topic-reply-draft'] );
			}

			return $scripts;
		}

		/**
		 * Record whether ReadyLaunch owns this request's forum page.
		 *
		 * Runs on `template_include` before bbPress renders the page, so the
		 * check reads the main query. {@see bb_rl_remove_default_topic_reply_draft_script()}
		 * uses it to keep the default forum draft pack on an ordinary page that
		 * embeds a topic or forum by shortcode.
		 *
		 * @since BuddyBoss 3.7.1
		 *
		 * @param string $template Template path.
		 * @return string Unchanged template path.
		 */
		public function bb_rl_capture_forum_page_ownership( $template ) {
			$this->bb_rl_owns_forum_page = (bool) $this->bb_is_readylaunch_forums();

			return $template;
		}

		/**
		 * Enqueue styles and scripts for ReadyLaunch Forums.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_readylaunch_forums_enqueue_styles() {
			if (
				! $this->bb_is_readylaunch_forums() &&
				! (
					bboss_is_active( 'forums' ) &&
					bboss_bbp_is_single_user()
				) &&
				! (
					bboss_is_active( 'forums' ) &&
					bboss_is_active( 'activity' ) &&
					bboss_is_activity_component()
				)
			) {
				return;
			}

			$min = bboss_core_get_minified_asset_suffix();

			// enqueue select2, emojionearea, medium editor.
			wp_enqueue_script( 'bp-select2' );
			wp_enqueue_style( 'bp-select2' );

			wp_enqueue_style( 'emojionearea' );
			wp_enqueue_script( 'emojionearea' );

			wp_enqueue_script( 'bp-medium-editor' );
			wp_enqueue_style( 'bp-medium-editor' );
			wp_enqueue_style( 'bp-medium-editor-beagle' );


			// Enqueue Forum ReadyLaunch styles.
			wp_enqueue_style(
				'bb-readylaunch-forums',
				bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/css/forums{$min}.css",
				array(),
				bboss_get_version()
			);
			wp_style_add_data( 'bb-readylaunch-forums', 'rtl', 'replace' );
			if ( $min ) {
				wp_style_add_data( 'bb-readylaunch-forums', 'suffix', $min );
			}

			// Enqueue Topic Reply Draft JavaScript.
			wp_enqueue_script(
				'bb-readylaunch-topic-reply-draft',
				bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-topic-reply-draft{$min}.js",
				array( 'jquery' ),
				bboss_get_version(),
				true
			);

			// Enqueue our Forum helper JavaScript.
			wp_enqueue_script(
				'bb-readylaunch-forums-js',
				bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/js/bboss-readylaunch-forums{$min}.js",
				array( 'jquery', 'bp-nouveau' ),
				bboss_get_version(),
				true
			);

			// Localize data to the forums script.
			wp_localize_script(
				'bb-readylaunch-forums-js',
				'bbrlForumsEditorJsStrs',
				array(
					'description' => __( 'Write a description', 'buddyboss-community-social-network-groups-forums' ),
					'type_reply'  => __( 'Type your reply here', 'buddyboss-community-social-network-groups-forums' ),
					'type_topic'  => __( 'Type your discussion content here', 'buddyboss-community-social-network-groups-forums' ),
				)
			);

			$no_load_topic = true;
			if ( bboss_bbp_allow_topic_tags() && current_user_can( 'assign_topic_tags' ) ) {
				$no_load_topic = false;
			}

			$common_array = array(
				'loading_text' => __( 'Loading', 'buddyboss-community-social-network-groups-forums' ),
				'ajax_url'     => bboss_core_ajax_url(),
				'nonce'        => wp_create_nonce( 'search_tag' ),
				'load'         => $no_load_topic,
				'tag_text'     => __( 'Add Tags:', 'buddyboss-community-social-network-groups-forums' ),
			);

			wp_localize_script( 'bb-readylaunch-forums-js', 'bbrlForumsCommonJsData', $common_array );
			if ( bboss_bbp_is_single_topic() || ( function_exists( 'bboss_is_group' ) && bboss_is_group() ) ) {
				ob_start();
				bboss_bbp_get_template_part( 'form', 'reply' );
				$reply_form_html = ob_get_clean();
				wp_localize_script(
					'bb-readylaunch-forums-js',
					'bbpReplyAjaxJS',
					array(
						'bbp_ajaxurl'          => bboss_bbp_get_ajax_url(),
						'generic_ajax_error'   => esc_html__( 'Something went wrong. Refresh your browser and try again.', 'buddyboss-community-social-network-groups-forums' ),
						'is_user_logged_in'    => is_user_logged_in(),
						'reply_nonce'          => wp_create_nonce( 'reply-ajax_' . get_the_ID() ),
						'topic_id'             => bboss_bbp_get_topic_id(),
						'reply_form_html'      => $reply_form_html,
						'threaded_reply'       => bboss_bbp_allow_threaded_replies(),
						'threaded_reply_depth' => bboss_bbp_thread_replies_depth(),
						'reply_to_text'        => esc_html__( 'Reply to', 'buddyboss-community-social-network-groups-forums' ),
						'type_reply_here_text' => esc_html__( 'Type your reply here', 'buddyboss-community-social-network-groups-forums' ),
					)
				);
			}
		}

		/**
		 * Add the 'Quick Reply' button to the activity stream.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $buttons Array of buttons.
		 * @param int   $activity_id Activity ID.
		 *
		 * @return array Modified array of buttons.
		 */
		public function bb_rl_activity_inner_buttons( $buttons, $activity_id ) {
			// Get activity post data.
			$activities = bboss_activity_get_specific( array( 'activity_ids' => $activity_id ) );

			if ( empty( $activities['activities'] ) ) {
				return $buttons;
			}

			$activity = array_shift( $activities['activities'] );

			if ( 'bbp_topic_create' === $activity->type ) {
				// Set topic id when the activity component is not groups.
				if ( 'bbpress' === $activity->component ) {
					$topic_id = $activity->item_id;
				}

				// Set topic id when the activity component is groups.
				if ( 'groups' === $activity->component ) {
					$topic_id = $activity->secondary_item_id;
				}

				// bbp_get_topic_author_id.
				$topic_title = get_post_field( 'post_title', $topic_id, 'raw' );
				$user_id     = bboss_bbp_get_topic_author_id( $topic_id );
				$author      = bboss_core_get_user_displayname( $user_id );

				// New meta button as 'Quick Reply'.
				$buttons['quick_reply'] = array(
					'id'                => 'quick_reply',
					'position'          => 5,
					'component'         => 'activity',
					'must_be_logged_in' => true,
					'button_element'    => 'a',
					'link_text'         => sprintf(
						'<span class="bp-screen-reader-text">%1$s</span> <span class="comment-count">%2$s</span>',
						esc_html__( 'Quick Reply', 'buddyboss-community-social-network-groups-forums' ),
						esc_html__( 'Quick Reply', 'buddyboss-community-social-network-groups-forums' )
					),
					'button_attr'       => array(
						'class'            => 'bb-icon-l button bb-icon-comment bp-secondary-action',
						'data-btn-id'      => 'bbp-reply-form',
						'data-topic-title' => esc_attr( $topic_title ),
						'data-topic-id'    => $topic_id,
						'aria-expanded'    => 'false',
						'href'             => '#new-post',
						'data-author-name' => $author,
					),
				);
			}

			return $buttons;
		}

		/**
		 * Handle AJAX reply submission.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_ajax_reply() {
			// phpcs:ignore
			$action = sanitize_text_field( wp_unslash( $_POST['bbp_reply_form_action'] ) );
			if ( 'bbp-new-reply' === $action ) {
				bboss_bbp_new_reply_handler( $action );
			} elseif ( 'bbp-edit-reply' === $action ) {
				bboss_bbp_edit_reply_handler( $action );
			}
		}

		/**
		 * New pre-replies.
		 *
		 * @since BuddyBoss 2.9.00
		 */
		public function bb_rl_new_reply_pre_extras() {
			if ( ! bboss_bbp_is_ajax() ) {
				return;
			}

			// if reply posting has errors then show them in form.
			if ( bboss_bbp_has_errors() ) {
				ob_start();
				bboss_bbp_template_notices();
				$reply_error_html = ob_get_clean();
				$extra_info       = array(
					'error' => '1',
				);
				bboss_bbp_ajax_response( false, $reply_error_html, 200, $extra_info );
			}
		}

		/**
		 * New replies.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param int $reply_id Reply ID.
		 *
		 * @uses bb_rl_reply_ajax_response() Generate an Ajax response.
		 */
		public function bb_rl_new_reply_post_extras( $reply_id ) {
			if ( ! bboss_bbp_is_ajax() ) {
				return;
			}
			$this->bb_rl_reply_ajax_response( $reply_id, 'new' );
		}

		/**
		 * Ajax callback for Quick Reply.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @uses  bboss_bbp_get_template_part() Load required template.
		 *
		 * @return void
		 */
		public function bb_rl_activity_quick_reply() {
			?>
			<div id="bbpress-forums" class="bbpress-forums-activity bb-quick-reply-form-wrap" data-component="activity" style="display: none;">
				<?php
				// phpcs:ignore
				if ( isset( $_POST['action'] ) && 'bboss_quick_reply_ajax' === $_POST['action'] ) {
					$_POST['action'] = 'reply';
				}

				add_filter( 'bb_forum_attachment_group_id', array( $this, 'bb_rl_forum_attachment_group_id' ) );
				add_filter( 'bb_forum_attachment_forum_id', array( $this, 'bb_rl_forum_attachment_forum_id' ) );

				// Timeline quick reply form template.
				bboss_bbp_get_template_part( 'form', 'reply-activity' );

				// Success message template.
				bboss_bbp_get_template_part( 'form-reply', 'success' );
				?>
			</div>
			<?php
			die();
		}

		/**
		 * Generate an Ajax response.
		 * Sends the HTML for the reply along with some extra information.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param integer $reply_id Reply ID.
		 * @param string  $type     Type of reply ('new' or 'edit').
		 */
		private function bb_rl_reply_ajax_response( $reply_id, $type ) {
			$reply_html = $this->bb_rl_get_reply_html( $reply_id );
			$topic_id   = isset( $_REQUEST['bbp_topic_id'] ) ? intval( wp_unslash( $_REQUEST['bbp_topic_id'] ) ) : 0; // phpcs:ignore -- Unslashed and cast with intval().

			/**
			 * Redirect to last page when anyone reply from begging of the page.
			 */
			$redirect_to = bboss_bbp_get_redirect_to();
			$reply_url   = bboss_bbp_get_reply_url( $reply_id, $redirect_to );
			$total_pages = '';
			if ( bboss_bbp_thread_replies() ) {
				if ( function_exists( 'bboss_bbp_get_total_parent_reply' ) ) {
					$parent_reply = (int) bboss_bbp_get_total_parent_reply( $topic_id );
					$parent_reply = ( bboss_bbp_show_lead_topic() ? $parent_reply - 1 : $parent_reply );
					$total_pages  = ceil( (int) $parent_reply / (int) bboss_bbp_get_replies_per_page() ); // 1;
				}
			} else {
				$total_pages = ceil( (int) bboss_bbp_get_reply_position( $reply_id, $topic_id ) / (int) bboss_bbp_get_replies_per_page() );
			}
			$current_page = get_query_var( 'paged', $reply_url );
			if ( 0 === (int) $current_page ) {
				$current_page = 1;
			}

			ob_start();
			if ( bboss_bbp_show_lead_topic() ) {
				$topic_reply_count = (int) bboss_bbp_get_topic_reply_count( $topic_id );
				echo esc_html( $topic_reply_count );
				$topic_reply_text = 1 !== $topic_reply_count ? esc_html__( 'Replies', 'buddyboss-community-social-network-groups-forums' ) : esc_html__( 'Reply', 'buddyboss-community-social-network-groups-forums' );
			} else {
				$topic_post_count = (int) bboss_bbp_get_topic_post_count( $topic_id );
				echo esc_html( $topic_post_count );
				$topic_reply_text = 1 !== $topic_post_count ? esc_html__( 'Posts', 'buddyboss-community-social-network-groups-forums' ) : esc_html__( 'Post', 'buddyboss-community-social-network-groups-forums' );
			}
			echo ' ' . wp_kses_post( $topic_reply_text );
			$topic_total_reply_count_html = ob_get_clean();

			/**
			 * Ended code for redirection to the last page.
			 */
			$extra_info = array(
				'reply_id'          => $reply_id,
				'reply_type'        => $type,
				'reply_parent'      => (int) $_REQUEST['bbp_reply_to'], // phpcs:ignore -- Cast to an integer.
				'tags'              => $this->bb_rl_get_topic_tags( $topic_id ),
				'redirect_url'      => $reply_url, // Get last page URl - Redirect to last page when anyone reply from begging of the page.
				'current_page'      => $current_page, // Get current page - Redirect to last page when anyone reply from begging of the page.
				'total_pages'       => $total_pages, // Get total pages - Redirect to last page when anyone reply from begging of the page.
				'total_reply_count' => $topic_total_reply_count_html, // Get total pages - Redirect to last page when anyone reply from begging of the page.
			);
			bboss_bbp_ajax_response( true, $reply_html, 200, $extra_info );
		}

		/**
		 * Uses a bbPress template file to generate reply HTML.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param int $reply_id Reply ID.
		 *
		 * @return string
		 */
		private function bb_rl_get_reply_html( $reply_id ) {
			ob_start();
			$reply_query      = new \WP_Query(
				array(
					'p'         => (int) $reply_id,
					'post_type' => bboss_bbp_get_reply_post_type(),
				)
			);
			$bbp              = bboss_forums();
			$bbp->reply_query = $reply_query;

			if ( function_exists( 'bboss_bbp_make_clickable' ) ) {
				// Convert plaintext URI to HTML links.
				add_filter( 'bbp_get_reply_content', 'bboss_bbp_make_clickable', 4 );
			}

			if ( ! has_filter( 'bbp_get_reply_content', 'convert_smilies' ) ) {
				add_filter( 'bbp_get_reply_content', 'convert_smilies', 20 );
			}

			if ( function_exists( 'bboss_media_forums_embed_attachments' ) && ! has_filter( 'bbp_get_reply_content', 'bboss_media_forums_embed_attachments' ) ) {
				add_filter( 'bbp_get_reply_content', 'bboss_media_forums_embed_attachments', 999, 2 );
			}

			bboss_bbp_reply_content_autoembed();

			// Add mentioned to be clickable.
			add_filter( 'bbp_get_reply_content', 'bboss_bbp_make_mentions_clickable' );

			// Link Preview.
			if ( function_exists( 'bboss_forums_link_preview' ) && ! has_filter( 'bbp_get_reply_content', 'bboss_forums_link_preview' ) ) {
				add_filter( 'bbp_get_reply_content', 'bboss_forums_link_preview', 999, 2 );
			}

			// Render the reply in single-topic context so capability checks resolve the
			// topic the same way the topic page does (group-forum requests carry no singular
			// topic, which otherwise leaves a guest's new reply without its Reply link until
			// the page is reloaded). Mirrors BBP_Forums_Group_Extension::display_topics().
			$topic_id              = bboss_bbp_get_reply_topic_id( $reply_id );
			$previous_topic_id     = ! empty( $bbp->current_topic_id ) ? (int) $bbp->current_topic_id : 0;
			$bbp->current_topic_id = $topic_id;
			bboss_bbp_set_query_name( 'bbp_single_topic' );

			while ( bboss_bbp_replies() ) :
				bboss_bbp_the_reply();
				bboss_bbp_get_template_part( 'loop', 'single-reply' );
			endwhile;
			$reply_html = ob_get_clean();

			$bbp->current_topic_id = $previous_topic_id;
			bboss_bbp_reset_query_name();

			if ( function_exists( 'bboss_bbp_make_clickable' ) ) {
				remove_filter( 'bbp_get_reply_content', 'bboss_bbp_make_clickable', 4 );
			}

			if ( function_exists( 'bboss_media_forums_embed_attachments' ) ) {
				remove_filter( 'bbp_get_reply_content', 'bboss_media_forums_embed_attachments', 999, 2 );
			}

			return $reply_html;
		}

		/**
		 * Get group ID for forum attachments.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param int $group_id Group ID.
		 *
		 * @return mixed
		 */
		public function bb_rl_forum_attachment_group_id( $group_id ) {
			if (
				function_exists( 'bboss_is_active' ) &&
				bboss_is_active( 'groups' ) &&
				isset( $_POST['group_id'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
				! empty( $_POST['group_id'] ) // phpcs:ignore -- Only checked for presence; no value is used.
			) {
				$group_id = sanitize_text_field( wp_unslash( $_POST['group_id'] ) ); // phpcs:ignore -- Unslashed and sanitized with sanitize_text_field().
			}

			return $group_id;
		}

		/**
		 * Get forum ID for forum attachments.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param int $forum_id Forum ID.
		 *
		 * @return int|mixed
		 */
		public function bb_rl_forum_attachment_forum_id( $forum_id ) {
			if (
				function_exists( 'bboss_is_active' ) &&
				bboss_is_active( 'forums' ) &&
				isset( $_POST['topic_id'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
				! empty( $_POST['topic_id'] ) // phpcs:ignore -- Only checked for presence; no value is used.
			) {
				$topic_id = sanitize_text_field( wp_unslash( $_POST['topic_id'] ) ); // phpcs:ignore -- Unslashed and sanitized with sanitize_text_field().
				$forum_id = bboss_bbp_get_topic_forum_id( $topic_id );
			}

			return $forum_id;
		}

		/**
		 * Get topic tags.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param int $topic_id Topic ID.
		 *
		 * @return string HTML list of topic tags.
		 */
		public function bb_rl_get_topic_tags( $topic_id ) {

			$new_terms = array();

			// Topic exists.
			if ( ! empty( $topic_id ) ) {

				// Topic is spammed so display pre-spam terms.
				if ( bboss_bbp_is_topic_spam( $topic_id ) ) {
					$new_terms = get_post_meta( $topic_id, '_bbp_spam_topic_tags', true );

					// Topic is not spam so get real terms.
				} else {
					$terms     = array_filter( (array) get_the_terms( $topic_id, bboss_bbp_get_topic_tag_tax_id() ) );
					$new_terms = wp_list_pluck( $terms, 'name' );
				}
			}

			$html_li = '';
			$html    = '';
			if ( $new_terms ) {
				foreach ( $new_terms as $tag ) {
					$html_li .= '<li><a href="' . esc_url( bboss_bbp_get_topic_tag_link( $tag ) ) . '">' . esc_html( $tag ) . '</a></li>';
				}

				$html = '<ul> ' . rtrim( $html_li, ',' ) . '</ul>';
			}
			return $html;
		}

		/**
		 * Localize script for ReadyLaunch admin.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array  $localize_arg Localized arguments.
		 * @param string $screen_id Screen ID.
		 *
		 * @return array
		 */
		public function bb_rl_admin_localize_script( $localize_arg, $screen_id ) {
			if ( strpos( $screen_id, 'bb-readylaunch' ) === false ) {
				return $localize_arg;
			}

			wp_dequeue_script( 'bp-fitvids-js' );

			$component_pages = array();
			if ( bboss_is_active( 'activity' ) ) {
				$component_pages['activity'] = bboss_get_activity_directory_permalink();
			}

			$component_pages['xprofile'] = esc_url( bboss_core_get_user_domain( bboss_loggedin_user_id() ) );

			if ( bboss_is_active( 'groups' ) ) {
				$groups = bboss_groups_get_groups(
					array(
						'user_id'  => bboss_loggedin_user_id(),
						'type'     => 'active',
						'per_page' => 1,
					)
				);

				if ( ! empty( $groups ) && ! empty( $groups['groups'] ) ) {
					$component_pages['single_group'] = bboss_get_group_permalink( $groups['groups'][0] );
				}
			}

			$localize_arg['component_pages'] = $component_pages;

			// Check if ReadyLaunch onboarding is completed.
			$localize_arg['rl_onboarding_completed'] = bboss_get_option( 'bb_rl_onboarding_completed', false );

			return $localize_arg;
		}

		/**
		 * Get forum freshness link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $active_time Active time.
		 *
		 * @return string
		 */
		public function bb_rl_get_forum_last_active( $active_time ) {
			if ( empty( $active_time ) ) {
				return $active_time;
			}

			// Check if the time contains a comma (indicating multiple time periods).
			if ( false !== strpos( $active_time, ',' ) ) {
				// Extract only the first part before the comma.
				$parts      = explode( ',', $active_time );
				$first_part = trim( $parts[0] );

				// Add "ago" if it's not already there.
				$active_time = sprintf(
					/* translators: %s: forum freshness link */
					apply_filters( 'bbp_core_time_since_ago_text', __( '%s ago', 'buddyboss-community-social-network-groups-forums' ) ),
					$first_part
				);
			}

			return $active_time;
		}

		/**
		 * Get forum freshness link.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $anchor Anchor.
		 * @param int    $forum_id Forum ID.
		 * @param string $time_since Time since.
		 * @param string $link_url Link URL.
		 * @param string $title Title.
		 * @param int    $active_id Active ID.
		 *
		 * @return string
		 */
		public function bb_rl_get_forum_freshness_link( $anchor, $forum_id, $time_since, $link_url, $title, $active_id ) {
			if ( empty( $anchor ) || empty( $link_url ) ) {
				return $anchor;
			}

			if ( $time_since ) {
				return sprintf(
					/* translators: %s: forum freshness link */
					__( '<span>Active</span> %s', 'buddyboss-community-social-network-groups-forums' ),
					$anchor
				);
			}

			return $anchor;
		}

		/**
		 * Modify super sticky text for readylaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param array $r Arguments.
		 *
		 * @return array $r Arguments.
		 */
		public function bb_rl_modify_get_topic_stick_link_parse_args( $r ) {
			if ( empty( $r['stick_text'] ) ) {
				return $r;
			}

			$r['super_text'] = __( 'Super Sticky', 'buddyboss-community-social-network-groups-forums' );

			return $r;
		}

		/**
		 * Modify nav link text for readylaunch.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param string $link_text  Link text.
		 * @param object $nav_item   Nav item.
		 * @param object $bp_nouveau BP Nouveau.
		 *
		 * @return string
		 */
		public function bb_rl_get_nav_link_text( $link_text, $nav_item, $bp_nouveau ) {
			if ( 'subscriptions' === $nav_item->slug ) {
				$link_text = esc_html__( 'Group Subscriptions', 'buddyboss-community-social-network-groups-forums' );
			}

			return $link_text;
		}

		/**
		 * Modify search default text for group members.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param string $default_text Default text.
		 *
		 * @return string
		 */
		public function bb_rl_modify_group_members_search_placeholder( $default_text ) {
			if ( ! bboss_is_active( 'groups' ) ) {
				return $default_text;
			}

			$current_component        = function_exists( 'bboss_current_component' ) ? bboss_current_component() : '';
			$current_action_variables = function_exists( 'bboss_action_variables' ) ? bboss_action_variables() : array();
			$current_action_variables = ! empty( $current_action_variables ) ? $current_action_variables[0] : '';
			if ( 'groups' === $current_component && 'members' === $current_action_variables ) {
				$default_text = __( 'Search member', 'buddyboss-community-social-network-groups-forums' );
			}

			return $default_text;
		}

		/**
		 * Overwrite login email field label.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @return void
		 */
		public function bb_rl_overwrite_login_email_field_label_hook() {
			add_filter( 'gettext', array( $this, 'bb_rl_overwrite_login_email_field_label' ), 10, 3 );
		}

		/**
		 * Overwrite login email field label.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param string $translated_text Translated text.
		 * @param string $text Text.
		 * @param string $domain Domain.
		 *
		 * @return string
		 */
		public function bb_rl_overwrite_login_email_field_label( $translated_text, $text, $domain ) {
			if ( 'Username or Email Address' === $text && 'default' === $domain ) {
				remove_filter( 'gettext', array( $this, 'bb_rl_overwrite_login_email_field_label' ) );
				return __( 'Email', 'buddyboss-community-social-network-groups-forums' );
			}

			return $translated_text;
		}

		/**
		 * Modify logout message.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param object $errors Errors.
		 *
		 * @return object
		 */
		public function bb_rl_wp_login_errors( $errors ) {
			if ( isset( $_GET['loggedout'] ) && sanitize_text_field( wp_unslash( $_GET['loggedout'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; the flag is only tested for truthiness.
				$errors->remove( 'loggedout' );
				$notice  = esc_html__( 'You are logged out', 'buddyboss-community-social-network-groups-forums' );
				$notice .= ' <span class="bb-rl-updated-close"><i class="bb-icons-rl-x"></i></span>';
				$errors->add( 'loggedout', $notice, 'message' );
			}

			return $errors;
		}

		/**
		 * Modify search results start HTML.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param string $html HTML.
		 *
		 * @return string
		 */
		public function bb_rl_modify_search_results_group_start_html( $html ) {
			$bp_search = isset( $_REQUEST['bp_search'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['bp_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
			$view      = isset( $_REQUEST['view'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
			if ( $bp_search || $view ) {
				return $html;
			}

			return '';
		}

		/**
		 * Modify visibility levels for readylaunch.
		 *
		 * @since BuddyBoss 2.9.10
		 *
		 * @param array $visibility_levels The visibility levels.
		 *
		 * @return array Modified visibility levels.
		 */
		public function bb_rl_modify_visibility_levels( $visibility_levels ) {
			$visibility_levels['loggedin'] = __( 'All members', 'buddyboss-community-social-network-groups-forums' );
			if ( bboss_is_active( 'friends' ) ) {
				$visibility_levels['friends'] = __( 'My connections', 'buddyboss-community-social-network-groups-forums' );
			}
			$visibility_levels['onlyme'] = __( 'Only me', 'buddyboss-community-social-network-groups-forums' );

			return $visibility_levels;
		}

		/**
		 * Modify the data-balloon attribute for the add friend button.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param array|string $button The button array or HTML string.
		 *
		 * @return array|string The modified button array or HTML string.
		 */
		public function bb_rl_modify_add_friend_button( $button ) {
			// Check if $button is an array and has the required keys.
			if ( ! is_array( $button ) || empty( $button['link_href'] ) ) {
				return $button;
			}

			if ( false !== strpos( $button['link_href'], '/remove-friend/' ) ) {
				$remove_connection_text = __( 'Remove connection', 'buddyboss-community-social-network-groups-forums' );
				$button['data-balloon'] = $remove_connection_text;
				if ( empty( $button['is_tooltips'] ) ) {
					$button['link_class']               .= ' bb-rl-primary-hover-action';
					$button['button_attr']['data-hover'] = $remove_connection_text;
				}
			} elseif ( false !== strpos( $button['link_href'], '/requests/cancel' ) ) {
				$cancel_request_text    = __( 'Cancel request', 'buddyboss-community-social-network-groups-forums' );
				$button['data-balloon'] = $cancel_request_text;
				if ( empty( $button['is_tooltips'] ) ) {
					$button['link_class']               .= ' bb-rl-primary-hover-action';
					$button['button_attr']['data-hover'] = $cancel_request_text;
				}
			} elseif ( false !== strpos( $button['link_href'], '/requests/' ) ) {
				$accept_request_text    = __( 'Review request', 'buddyboss-community-social-network-groups-forums' );
				$button['data-balloon'] = $accept_request_text;
				if ( empty( $button['is_tooltips'] ) ) {
					$button['link_class']               .= ' bb-rl-primary-hover-action';
					$button['button_attr']['data-hover'] = $accept_request_text;
				}
			}
			return $button;
		}

		/**
		 * Remove SSO template title.
		 *
		 * @since BuddyBoss 2.9.30
		 */
		public function bb_rl_remove_sso_template_title() {
			remove_action( 'bp_template_title', 'BB_SSO::bp_template_title' );
		}

		/**
		 * Modify view all option for notifications filter.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param string $output The output.
		 *
		 * @return string The modified output.
		 */
		public function bb_rl_modify_notifications_filters( $output ) {
			$output = str_replace(
				esc_html__( '- View All -', 'buddyboss-community-social-network-groups-forums' ),
				esc_html__( 'View All', 'buddyboss-community-social-network-groups-forums' ),
				$output
			);

			return $output;
		}

		/**
		 * Modify member's joined date.
		 *
		 * @since BuddyBoss 2.9.30
		 * @since BuddyBoss 3.8.0 Added the `$user_id` parameter.
		 *
		 * @param string $user_registered_date The user registered date.
		 * @param string $register_date        The register date.
		 * @param int    $user_id              The user ID.
		 *
		 * @return string The modified user registered date.
		 */
		public static function bb_rl_modify_member_joined_date( $user_registered_date, $register_date, $user_id = 0 ) {

			$user = ! empty( $user_id ) ? get_userdata( $user_id ) : false;

			if ( ! empty( $user ) ) {
				// Format from the stored date; `$register_date` is localized and cannot be re-parsed.
				$register_date = date_i18n( 'd M Y', strtotime( $user->user_registered ) );
			} else {
				$register_date = date_i18n( 'd M Y', strtotime( $register_date ) );
			}

			$user_registered_date = sprintf(
				/* translators: 1: User joined date. */
				esc_html__( 'Joined %s', 'buddyboss-community-social-network-groups-forums' ),
				esc_html( $register_date )
			);

			return $user_registered_date;
		}

		/**
		 * Modify the member report button.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param array $button The button.
		 *
		 * @return array The modified button.
		 */
		public function bb_rl_modify_member_report_button( $button ) {
			if ( empty( $button['link_text'] ) ) {
				return $button;
			}

			$button['link_text'] = str_replace( __( 'Report Member', 'buddyboss-community-social-network-groups-forums' ), __( 'Report', 'buddyboss-community-social-network-groups-forums' ), $button['link_text'] );

			return $button;
		}

		/**
		 * Modify the nav get count.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param int    $count    The count.
		 * @param object $nav_item The nav item.
		 *
		 * @return int The modified count.
		 */
		public function bb_rl_modify_nav_get_count( $count, $nav_item ) {
			if ( empty( $nav_item ) ) {
				return $count;
			}

			if ( bboss_is_active( 'friends' ) ) {
				if ( 'my-friends' === $nav_item->slug ) {
					$count = bboss_friends_get_total_friend_count();
				} elseif ( 'requests' === $nav_item->slug ) {
					$count = bboss_friend_get_total_requests_count();
				} elseif ( 'mutual' === $nav_item->slug ) {
					$mutual_friendships_ids      = bboss_get_mutual_friendships();
					$mutual_friendships_exploded = ! empty( $mutual_friendships_ids ) ? explode( ',', $mutual_friendships_ids ) : array();
					$count                       = ! empty( $mutual_friendships_exploded ) ? count( $mutual_friendships_exploded ) : 0;
				}
			}
			if ( bboss_is_active( 'groups' ) ) {
				if ( 'my-groups' === $nav_item->slug ) {
					$count = bboss_get_total_group_count_for_user( bboss_loggedin_user_id() );
				} elseif ( 'invites' === $nav_item->slug ) {
					$count = bboss_groups_get_invite_count_for_user();
				}
			}

			return $count;
		}

		/**
		 * Modify the save changes button for group invites for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param array $actions The list of submit buttons.
		 *
		 * @return array Modified actions array.
		 */
		public function bb_rl_modify_bp_nouveau_get_submit_button( $actions ) {
			if ( isset( $actions['member-group-invites']['attributes']['value'] ) ) {
				$actions['member-group-invites']['attributes']['value'] = esc_html__( 'Save Changes', 'buddyboss-community-social-network-groups-forums' );
			}

			return $actions;
		}

		/**
		 * Modify visibility levels for xprofile.
		 *
		 * @since BuddyBoss 2.9.30
		 *
		 * @param array $visibility_levels The visibility levels.
		 *
		 * @return array Modified visibility levels.
		 */
		public function bb_rl_modify_xprofile_visibility_levels( $visibility_levels ) {
			$visibility_levels['loggedin']['label'] = __( 'All members', 'buddyboss-community-social-network-groups-forums' );
			if ( bboss_is_active( 'friends' ) ) {
				$visibility_levels['friends']['label'] = __( 'My connections', 'buddyboss-community-social-network-groups-forums' );
			}
			$visibility_levels['adminsonly']['label'] = __( 'Only me', 'buddyboss-community-social-network-groups-forums' );

			return $visibility_levels;
		}

	}
}
