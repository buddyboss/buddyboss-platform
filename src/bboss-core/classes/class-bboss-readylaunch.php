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
			if ( $admin_enabled ) {
				add_filter( 'bb_document_icon_class', array( $this, 'bb_readylaunch_document_icon_class' ) );
			}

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

			if ( bboss_is_messages_component() ) {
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

			add_action( 'wp_ajax_bb_fetch_header_messages', array( $this, 'bb_fetch_header_messages' ) );
			add_action( 'wp_ajax_bb_fetch_header_notifications', array( $this, 'bb_fetch_header_notifications' ) );
			add_action( 'wp_ajax_bb_mark_notification_read', array( $this, 'bb_mark_notification_read' ) );

			add_filter( 'bp_core_avatar_full_width', array( $this, 'bb_rl_avatar_full_width' ) );
			add_filter( 'bp_core_avatar_full_height', array( $this, 'bb_rl_avatar_full_height' ) );
			add_filter( 'bp_core_avatar_thumb_width', array( $this, 'bb_rl_avatar_thumb_width' ) );
			add_filter( 'bp_core_avatar_thumb_height', array( $this, 'bb_rl_avatar_thumb_height' ) );

			add_filter( 'bp_document_svg_icon', array( $this, 'bb_rl_document_svg_icon' ), 10, 2 );
			add_filter( 'heartbeat_received', array( $this, 'bb_heartbeat_unread_notifications' ), 12, 2 );
			add_filter( 'heartbeat_nopriv_received', array( $this, 'bb_heartbeat_unread_notifications' ), 12, 2 );

			// Directory filters.
			add_filter( 'bp_nouveau_get_filter_label', array( $this, 'bb_nouveau_get_filter_label_hook' ), 10, 2 );
			add_filter( 'bp_nouveau_get_filter_id', array( $this, 'bb_rl_prefix_key' ) );
			add_filter( 'bp_nouveau_get_nav_id', array( $this, 'bb_rl_prefix_key' ) );

			add_filter( 'bp_nouveau_register_scripts', array( $this, 'bb_rl_nouveau_register_scripts' ), 99, 1 );

			add_filter( 'wp_ajax_bb_rl_invite_form', array( $this, 'bb_rl_invite_form_callback' ) );

			if ( bboss_is_active( 'messages' ) ) {
				add_filter( 'bp_get_send_message_button_args', array( $this, 'bb_rl_override_send_message_button_text' ) );
			}

			add_filter( 'bb_member_directories_get_profile_actions', array( $this, 'bb_rl_member_directories_get_profile_actions' ), 10, 3 );

			// override default images for the avatar image.
			add_filter( 'bb_attachments_get_default_profile_group_avatar_image', array( $this, 'bb_rl_group_default_group_avatar_image' ), 999, 2 );

			add_filter( 'bp_core_register_common_scripts', array( $this, 'bb_rl_register_common_scripts' ), 999, 1 );
			add_filter( 'bp_core_register_common_styles', array( $this, 'bb_rl_register_common_styles' ), 999, 1 );

			add_filter( 'bp_nouveau_get_document_description_html', array( $this, 'bb_rl_modify_document_description_html' ), 10 );
			add_filter( 'bp_nouveau_get_media_description_html', array( $this, 'bb_rl_modify_document_description_html' ), 10 );
			add_filter( 'bp_nouveau_get_video_description_html', array( $this, 'bb_rl_modify_document_description_html' ), 10 );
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
			add_filter( 'bp_document_get_visibility_levels', array( $this, 'bb_rl_modify_visibility_levels' ), 10 );
			add_filter( 'bp_media_get_visibility_levels', array( $this, 'bb_rl_modify_visibility_levels' ), 10 );
			add_filter( 'bp_video_get_visibility_levels', array( $this, 'bb_rl_modify_visibility_levels' ), 10 );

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

			add_action( 'wp_ajax_bb_rl_document_rename_and_privacy_update', array( $this, 'bb_rl_document_rename_and_privacy_update' ) );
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
			remove_action( 'bp_before_directory_document', 'bb_document_directory_page_content' );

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
				add_action( 'wp_ajax_quick_reply_ajax', array( $this, 'bb_rl_activity_quick_reply' ) );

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
				__( 'Mark as unread', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'bb-icons-rl-eye-slash',
				__( 'Mark as unread', 'buddyboss-community-social-network-groups-forums-messaging' )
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
				__( 'Mark as read', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'bb-icons-rl-check',
				__( 'Mark as read', 'buddyboss-community-social-network-groups-forums-messaging' )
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
				__( 'Delete notification', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'bb-icons-rl-trash',
				__( 'Delete notification', 'buddyboss-community-social-network-groups-forums-messaging' )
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
						$item['label'] = __( 'News Feed', 'buddyboss-community-social-network-groups-forums-messaging' );
					} elseif ( 'members' === $key ) {
						$is_active     = true;
						$item['url']   = bboss_get_members_directory_permalink();
						$item['label'] = __( 'Members', 'buddyboss-community-social-network-groups-forums-messaging' );
					} elseif ( 'groups' === $key && bboss_is_active( 'groups' ) ) {
						$is_active     = true;
						$item['url']   = bboss_get_groups_directory_permalink();
						$item['label'] = __( 'Groups', 'buddyboss-community-social-network-groups-forums-messaging' );
					} elseif ( 'forums' === $key && bboss_is_active( 'forums' ) ) {
						$is_active     = true;
						$item['url']   = bboss_bbp_get_forums_url();
						$item['label'] = __( 'Forums', 'buddyboss-community-social-network-groups-forums-messaging' );
					} elseif ( 'courses' === $key ) {
						$item['label'] = __( 'Courses', 'buddyboss-community-social-network-groups-forums-messaging' );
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
							function_exists( 'tutor_utils' ) &&
							function_exists( 'bb_tutorlms_enable' ) &&
							bb_tutorlms_enable()
						) {
							$is_active   = true;
							$item['url'] = get_post_type_archive_link( tutor()->course_post_type );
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
						$item['label'] = __( 'Messages', 'buddyboss-community-social-network-groups-forums-messaging' );
					} elseif ( 'notifications' === $key && bboss_is_active( 'notifications' ) && is_user_logged_in() ) {
						$is_active     = true;
						$item['url']   = bboss_get_notifications_permalink();
						$item['label'] = __( 'Notifications', 'buddyboss-community-social-network-groups-forums-messaging' );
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
				bboss_is_video_directory() ||
				bboss_is_media_directory() ||
				bboss_is_document_directory() ||
				bboss_is_activity_directory() ||
				bboss_is_groups_directory() ||
				bboss_is_group_single() ||
				bboss_is_group_activity() ||
				bboss_is_group_create() ||
				bboss_is_user() ||
				bboss_is_single_activity() ||
				bboss_is_user_activity() ||
				bboss_is_messages_component() ||
				bboss_is_current_component( 'video' ) ||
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
					array( 'bb-readylaunch' => __( 'ReadyLaunch', 'buddyboss-community-social-network-groups-forums-messaging' ) )
				);
			}

			// Define the menus to create.
			$menus = array(
				'readylaunch' => __( 'ReadyLaunch', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
				'bb-video-preview',
				'bb-video-thumb-preview',
				'video-attachment-id',
				'bb-document-preview',
				'bb-document-player',
				'document-attachment-id',
				// Pro feature image previews are only served when the hash vars are present too.
				array( 'activity-feature-image-attachment-id', 'attachment_hash' ),
				array( 'bb-activity-id', 'bb-activity-post-feature-image-attachment-id', 'activity_hash' ),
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
						'invite_invalid_name_message' => esc_html__( 'Name is required.', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'invite_valid_email'          => esc_html__( 'Please enter a valid email address.', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'invite_sending_invite'       => esc_html__( 'Sending invitation', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'invite_error_notice'         => esc_html__( 'There was an error submitting the form. Please try again.', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
					'more_nav'           => esc_html__( 'More', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'filter_all'         => esc_html__( 'All', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'notification_error' => esc_html__( 'Failed to load data. Please try again.', 'buddyboss-community-social-network-groups-forums-messaging' ),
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

			// Dequeue and deregister scripts.
			foreach ( $wp_scripts->queue as $handle ) {
				$src = $wp_scripts->registered[ $handle ]->src ?? '';

				if (
					false === strpos( $src, '/wp-includes/' ) &&
					false === strpos( $src, '/buddyboss-platform/' ) &&
					false === strpos( $src, '/buddyboss-platform-pro/' ) &&
					false === strpos( $src, '/buddyboss-addons/' ) &&
					false === strpos( $src, '/sfwd-lms/' ) &&
					false === strpos( $src, '/learndash-course-reviews/' ) &&
					false === strpos( $src, '/instructor-role/' ) &&
					false === strpos( $src, 'wp-content/plugins/' ) &&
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
						false === strpos( $src, '/buddyboss-platform/' ) &&
						false === strpos( $src, '/buddyboss-platform-pro/' ) &&
						false === strpos( $src, '/buddyboss-addons/' ) &&
						false === strpos( $src, '/sfwd-lms/' ) &&
						false === strpos( $src, '/instructor-role/' ) &&
						false === strpos( $src, 'wp-content/plugins/' ) &&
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
			 * LearnDash (buddyboss-learndash) subscribes in BBLDVERSION.
			 * Tutor LMS and MemberPress Courses continue to be resolved
			 * inline below until their own addon extractions land.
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
				if (
					function_exists( 'tutor_utils' ) &&
					function_exists( 'bb_tutorlms_enable' ) &&
					bb_tutorlms_enable()
				) {
					$is_active = true;
				} elseif ( class_exists( 'memberpress\courses\helpers\Courses' ) ) {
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

			$title          = ! empty( $args['heading'] ) ? $args['heading'] : __( 'Courses', 'buddyboss-community-social-network-groups-forums-messaging' );
			$items          = ! empty( $args['items'] ) ? $args['items'] : array();
			$error_text     = ! empty( $args['error_text'] ) ? $args['error_text'] : __( 'There are no courses to display.', 'buddyboss-community-social-network-groups-forums-messaging' );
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
								<?php echo esc_html__( 'Show More', 'buddyboss-community-social-network-groups-forums-messaging' ); ?>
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
		 * Get the SVG icon for the document.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $icons     The icons.
		 * @param string $extension The extension.
		 *
		 * @return string The SVG icon.
		 */
		public function bb_rl_document_svg_icon( $icons, $extension ) {
			$svg = array(
				'font' => '',
				'svg'  => '',
			);

			switch ( $extension ) {
				case '7z':
				case 'ace':
				case 'tar':
				case 'rar':
					$svg = array(
						'font' => 'bb-icons-rl-file-archive',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM200,216H112V200h8a8,8,0,0,0,0-16h-8V168h8a8,8,0,0,0,0-16h-8V136h8a8,8,0,0,0,0-16h-8v-8a8,8,0,0,0-16,0v8H88a8,8,0,0,0,0,16h8v16H88a8,8,0,0,0,0,16h8v16H88a8,8,0,0,0,0,16h8v16H56V40h88V88a8,8,0,0,0,8,8h48V216Z"></path></svg>',
					);
					break;
				case 'abw':
				case 'rtf':
				case 'txt':
					$svg = array(
						'font' => 'bb-icons-rl-file-text',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM200,216H56V40h88V88a8,8,0,0,0,8,8h48V216Zm-32-80a8,8,0,0,1-8,8H96a8,8,0,0,1,0-16h64A8,8,0,0,1,168,136Zm0,32a8,8,0,0,1-8,8H96a8,8,0,0,1,0-16h64A8,8,0,0,1,168,168Z"></path></svg>',
					);
					break;
				case 'css':
					$svg = array(
						'font' => 'bb-icons-rl-file-css',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M48,180c0,11,7.18,20,16,20a14.24,14.24,0,0,0,10.22-4.66A8,8,0,1,1,85.77,206.4,30,30,0,0,1,64,216c-17.65,0-32-16.15-32-36s14.35-36,32-36a30,30,0,0,1,21.77,9.6,8,8,0,1,1-11.55,11.06A14.24,14.24,0,0,0,64,160C55.18,160,48,169,48,180Zm79.6-8.69c-4-1.16-8.14-2.35-10.45-3.84-1.26-.81-1.23-1-1.12-1.9a4.54,4.54,0,0,1,2-3.67c4.6-3.12,15.34-1.73,19.83-.56a8,8,0,0,0,4.07-15.48c-2.12-.55-21-5.22-32.83,2.76a20.55,20.55,0,0,0-9,14.95c-2,15.88,13.64,20.41,23,23.11,12.07,3.49,13.13,4.92,12.78,7.59-.31,2.41-1.26,3.34-2.14,3.93-4.6,3.06-15.17,1.56-19.55.36a8,8,0,0,0-4.3,15.41,61.23,61.23,0,0,0,15.18,2c5.83,0,12.3-1,17.49-4.46a20.82,20.82,0,0,0,9.19-15.23C154,179,137.48,174.17,127.6,171.31Zm64,0c-4-1.16-8.14-2.35-10.45-3.84-1.25-.81-1.23-1-1.12-1.9a4.54,4.54,0,0,1,2-3.67c4.6-3.12,15.34-1.73,19.82-.56a8,8,0,0,0,4.07-15.48c-2.11-.55-21-5.22-32.83,2.76a20.58,20.58,0,0,0-8.95,14.95c-2,15.88,13.65,20.41,23,23.11,12.06,3.49,13.12,4.92,12.78,7.59-.31,2.41-1.26,3.34-2.15,3.93-4.6,3.06-15.16,1.56-19.54.36A8,8,0,0,0,173.93,214a61.34,61.34,0,0,0,15.19,2c5.82,0,12.3-1,17.49-4.46a20.81,20.81,0,0,0,9.18-15.23C218,179,201.48,174.17,191.59,171.31ZM40,112V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.66,2.34l56,56A8,8,0,0,1,216,88v24a8,8,0,1,1-16,0V96H152a8,8,0,0,1-8-8V40H56v72a8,8,0,0,1-16,0ZM160,80h28.69L160,51.31Z"></path></svg>',
					);
					break;
				case 'csv':
					$svg = array(
						'font' => 'bb-icons-rl-file-csv',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M87.82,196.31a20.82,20.82,0,0,1-9.19,15.23C73.44,215,67,216,61.14,216A61.23,61.23,0,0,1,46,214a8,8,0,0,1,4.3-15.41c4.38,1.2,14.95,2.7,19.55-.36.88-.59,1.83-1.52,2.14-3.93.35-2.67-.71-4.1-12.78-7.59-9.35-2.7-25-7.23-23-23.11a20.55,20.55,0,0,1,9-14.95c11.84-8,30.72-3.31,32.83-2.76a8,8,0,0,1-4.07,15.48c-4.48-1.17-15.23-2.56-19.83.56a4.54,4.54,0,0,0-2,3.67c-.11.9-.14,1.09,1.12,1.9,2.31,1.49,6.44,2.68,10.45,3.84C73.5,174.17,90.06,179,87.82,196.31ZM216,88v24a8,8,0,0,1-16,0V96H152a8,8,0,0,1-8-8V40H56v72a8,8,0,1,1-16,0V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.65,2.34l56,56A8,8,0,0,1,216,88Zm-56-8h28.69L160,51.31Zm-13.3,64.47a8,8,0,0,0-10.23,4.84L124,184.21l-12.47-34.9a8,8,0,1,0-15.06,5.38l20,56a8,8,0,0,0,15.07,0l20-56A8,8,0,0,0,146.7,144.47ZM208,176h-8a8,8,0,0,0,0,16v5.29a13.38,13.38,0,0,1-8,2.71c-8.82,0-16-9-16-20s7.18-20,16-20a13.27,13.27,0,0,1,7.53,2.38,8,8,0,0,0,8.95-13.26A29.38,29.38,0,0,0,192,144c-17.64,0-32,16.15-32,36s14.36,36,32,36a30.06,30.06,0,0,0,21.78-9.6,8,8,0,0,0,2.22-5.53V184A8,8,0,0,0,208,176Z"></path></svg>',
					);
					break;
				case 'doc':
				case 'docm':
				case 'docx':
				case 'dotm':
				case 'dotx':
					$svg = array(
						'font' => 'bb-icons-rl-file-doc',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M52,144H36a8,8,0,0,0-8,8v56a8,8,0,0,0,8,8H52a36,36,0,0,0,0-72Zm0,56H44V160h8a20,20,0,0,1,0,40Zm169.53-4.91a8,8,0,0,1,.25,11.31A30.06,30.06,0,0,1,200,216c-17.65,0-32-16.15-32-36s14.35-36,32-36a30.06,30.06,0,0,1,21.78,9.6,8,8,0,0,1-11.56,11.06A14.24,14.24,0,0,0,200,160c-8.82,0-16,9-16,20s7.18,20,16,20a14.24,14.24,0,0,0,10.22-4.66A8,8,0,0,1,221.53,195.09ZM128,144c-17.65,0-32,16.15-32,36s14.35,36,32,36,32-16.15,32-36S145.65,144,128,144Zm0,56c-8.82,0-16-9-16-20s7.18-20,16-20,16,9,16,20S136.82,200,128,200ZM48,120a8,8,0,0,0,8-8V40h88V88a8,8,0,0,0,8,8h48v16a8,8,0,0,0,16,0V88a8,8,0,0,0-2.34-5.66l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v72A8,8,0,0,0,48,120ZM160,51.31,188.69,80H160Z"></path></svg>',
					);
					break;
				case 'svg':
					$svg = array(
						'font' => 'bb-icons-rl-file-svg',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM200,216H56V40h88V88a8,8,0,0,0,8,8h48V216Z"></path></svg>',
					);
					break;
				case 'gif':
				case 'ico':
				case 'png':
				case 'tif':
				case 'tiff':
				case 'jpg':
				case 'jpeg':
					$svg = array(
						'font' => 'bb-icons-rl-file-image',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M110.66,147.56a8,8,0,0,0-13.32,0L76.49,178.85l-9.76-15.18a8,8,0,0,0-13.46,0l-36,56A8,8,0,0,0,24,232H152a8,8,0,0,0,6.66-12.44ZM38.65,216,60,182.79l9.63,15a8,8,0,0,0,13.39.11l21-31.47L137.05,216Zm175-133.66-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v88a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48V216h-8a8,8,0,0,0,0,16h8a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160Z"></path></svg>',
					);
					break;
				case 'gz':
				case 'gzip':
				case 'zip':
					$svg = array(
						'font' => 'bb-icons-rl-file-zip',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M184,144H168a8,8,0,0,0-8,8v56a8,8,0,0,0,16,0v-8h8a28,28,0,0,0,0-56Zm0,40h-8V160h8a12,12,0,0,1,0,24Zm-48-32v56a8,8,0,0,1-16,0V152a8,8,0,0,1,16,0ZM96,208a8,8,0,0,1-8,8H56a8,8,0,0,1-7-12l25.16-44H56a8,8,0,0,1,0-16H88a8,8,0,0,1,7,12L69.79,200H88A8,8,0,0,1,96,208ZM213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v72a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48v16a8,8,0,0,0,16,0V88A8,8,0,0,0,213.66,82.34ZM160,80V51.31L188.69,80Z"></path></svg>',
					);
					break;
				case 'htm':
				case 'html':
					$svg = array(
						'font' => 'bb-icons-rl-file-html',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M216,120V88a8,8,0,0,0-2.34-5.66l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v80a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48v24a8,8,0,0,0,16,0ZM160,51.31,188.69,80H160ZM68,160v48a8,8,0,0,1-16,0V192H32v16a8,8,0,0,1-16,0V160a8,8,0,0,1,16,0v16H52V160a8,8,0,0,1,16,0Zm56,0a8,8,0,0,1-8,8h-8v40a8,8,0,0,1-16,0V168H84a8,8,0,0,1,0-16h32A8,8,0,0,1,124,160Zm72,0v48a8,8,0,0,1-16,0V184l-9.6,12.8a8,8,0,0,1-12.8,0L148,184v24a8,8,0,0,1-16,0V160a8,8,0,0,1,14.4-4.8L164,178.67l17.6-23.47A8,8,0,0,1,196,160Zm56,48a8,8,0,0,1-8,8H216a8,8,0,0,1-8-8V160a8,8,0,0,1,16,0v40h20A8,8,0,0,1,252,208Z"></path></svg>',
					);
					break;
				case 'ics':
				case 'jar':
				case 'yaml':
					$svg = array(
						'font' => 'bb-icons-rl-file-code',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M181.66,146.34a8,8,0,0,1,0,11.32l-24,24a8,8,0,0,1-11.32-11.32L164.69,152l-18.35-18.34a8,8,0,0,1,11.32-11.32Zm-72-24a8,8,0,0,0-11.32,0l-24,24a8,8,0,0,0,0,11.32l24,24a8,8,0,0,0,11.32-11.32L91.31,152l18.35-18.34A8,8,0,0,0,109.66,122.34ZM216,88V216a16,16,0,0,1-16,16H56a16,16,0,0,1-16-16V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.66,2.34l56,56A8,8,0,0,1,216,88Zm-56-8h28.69L160,51.31Zm40,136V96H152a8,8,0,0,1-8-8V40H56V216H200Z"></path></svg>',
					);
					break;
				case 'js':
					$svg = array(
						'font' => 'bb-icons-rl-file-js',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v72a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48V216H176a8,8,0,0,0,0,16h24a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160Zm-12.19,145a20.82,20.82,0,0,1-9.19,15.23C133.43,215,127,216,121.13,216a61.34,61.34,0,0,1-15.19-2,8,8,0,0,1,4.31-15.41c4.38,1.2,15,2.7,19.55-.36.88-.59,1.83-1.52,2.14-3.93.34-2.67-.71-4.1-12.78-7.59-9.35-2.7-25-7.23-23-23.11a20.56,20.56,0,0,1,9-14.95c11.84-8,30.71-3.31,32.83-2.76a8,8,0,0,1-4.07,15.48c-4.49-1.17-15.23-2.56-19.83.56a4.54,4.54,0,0,0-2,3.67c-.12.9-.14,1.09,1.11,1.9,2.31,1.49,6.45,2.68,10.45,3.84C133.49,174.17,150.05,179,147.81,196.31ZM80,152v38a26,26,0,0,1-52,0,8,8,0,0,1,16,0,10,10,0,0,0,20,0V152a8,8,0,0,1,16,0Z"></path></svg>',
					);
					break;
				case 'mp3':
				case 'wav':
					$svg = array(
						'font' => 'bb-icons-rl-file-audio',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M99.06,128.61a8,8,0,0,0-8.72,1.73L68.69,152H48a8,8,0,0,0-8,8v40a8,8,0,0,0,8,8H68.69l21.65,21.66A8,8,0,0,0,104,224V136A8,8,0,0,0,99.06,128.61ZM88,204.69,77.66,194.34A8,8,0,0,0,72,192H56V168H72a8,8,0,0,0,5.66-2.34L88,155.31ZM152,180a40.55,40.55,0,0,1-20,34.91A8,8,0,0,1,124,201.09a24.49,24.49,0,0,0,0-42.18A8,8,0,0,1,132,145.09,40.55,40.55,0,0,1,152,180Zm61.66-97.66-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v80a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48V216H168a8,8,0,0,0,0,16h32a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160Z"></path></svg>',
					);
					break;
				case 'pdf':
					$svg = array(
						'font' => 'bb-icons-rl-file-pdf',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M224,152a8,8,0,0,1-8,8H192v16h16a8,8,0,0,1,0,16H192v16a8,8,0,0,1-16,0V152a8,8,0,0,1,8-8h32A8,8,0,0,1,224,152ZM92,172a28,28,0,0,1-28,28H56v8a8,8,0,0,1-16,0V152a8,8,0,0,1,8-8H64A28,28,0,0,1,92,172Zm-16,0a12,12,0,0,0-12-12H56v24h8A12,12,0,0,0,76,172Zm88,8a36,36,0,0,1-36,36H112a8,8,0,0,1-8-8V152a8,8,0,0,1,8-8h16A36,36,0,0,1,164,180Zm-16,0a20,20,0,0,0-20-20h-8v40h8A20,20,0,0,0,148,180ZM40,112V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.66,2.34l56,56A8,8,0,0,1,216,88v24a8,8,0,0,1-16,0V96H152a8,8,0,0,1-8-8V40H56v72a8,8,0,0,1-16,0ZM160,80h28.69L160,51.31Z"></path></svg>',
					);
					break;
				case 'potm':
				case 'pptm':
				case 'potx':
				case 'pptx':
				case 'pps':
				case 'ppsx':
				case 'ppt':
					$svg = array(
						'font' => 'bb-icons-rl-file-ppt',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M224,152a8,8,0,0,1-8,8H204v48a8,8,0,0,1-16,0V160H176a8,8,0,0,1,0-16h40A8,8,0,0,1,224,152ZM92,172a28,28,0,0,1-28,28H56v8a8,8,0,0,1-16,0V152a8,8,0,0,1,8-8H64A28,28,0,0,1,92,172Zm-16,0a12,12,0,0,0-12-12H56v24h8A12,12,0,0,0,76,172Zm84,0a28,28,0,0,1-28,28h-8v8a8,8,0,0,1-16,0V152a8,8,0,0,1,8-8h16A28,28,0,0,1,160,172Zm-16,0a12,12,0,0,0-12-12h-8v24h8A12,12,0,0,0,144,172ZM40,112V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.66,2.34l56,56A8,8,0,0,1,216,88v24a8,8,0,0,1-16,0V96H152a8,8,0,0,1-8-8V40H56v72a8,8,0,0,1-16,0ZM160,80h28.69L160,51.31Z"></path></svg>',
					);
					break;
				case 'xlam':
				case 'xls':
				case 'xlsb':
				case 'xlsm':
				case 'xlsx':
					$svg = array(
						'font' => 'bb-icons-rl-file-xls',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M156,208a8,8,0,0,1-8,8H120a8,8,0,0,1-8-8V152a8,8,0,0,1,16,0v48h20A8,8,0,0,1,156,208ZM92.65,145.49a8,8,0,0,0-11.16,1.86L68,166.24,54.51,147.35a8,8,0,1,0-13,9.3L58.17,180,41.49,203.35a8,8,0,0,0,13,9.3L68,193.76l13.49,18.89a8,8,0,0,0,13-9.3L77.83,180l16.68-23.35A8,8,0,0,0,92.65,145.49Zm98.94,25.82c-4-1.16-8.14-2.35-10.45-3.84-1.25-.82-1.23-1-1.12-1.9a4.54,4.54,0,0,1,2-3.67c4.6-3.12,15.34-1.72,19.82-.56a8,8,0,0,0,4.07-15.48c-2.11-.55-21-5.22-32.83,2.76a20.58,20.58,0,0,0-8.95,14.95c-2,15.88,13.65,20.41,23,23.11,12.06,3.49,13.12,4.92,12.78,7.59-.31,2.41-1.26,3.33-2.15,3.93-4.6,3.06-15.16,1.55-19.54.35A8,8,0,0,0,173.93,214a60.63,60.63,0,0,0,15.19,2c5.82,0,12.3-1,17.49-4.46a20.81,20.81,0,0,0,9.18-15.23C218,179,201.48,174.17,191.59,171.31ZM40,112V40A16,16,0,0,1,56,24h96a8,8,0,0,1,5.66,2.34l56,56A8,8,0,0,1,216,88v24a8,8,0,1,1-16,0V96H152a8,8,0,0,1-8-8V40H56v72a8,8,0,0,1-16,0ZM160,80h28.68L160,51.31Z"></path></svg>',
					);
					break;
				case 'xltm':
				case 'xltx':
				case 'xml':
					$svg = array(
						'font' => 'bb-icons-rl-file-x',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM200,216H56V40h88V88a8,8,0,0,0,8,8h48V216Zm-42.34-82.34L139.31,152l18.35,18.34a8,8,0,0,1-11.32,11.32L128,163.31l-18.34,18.35a8,8,0,0,1-11.32-11.32L116.69,152,98.34,133.66a8,8,0,0,1,11.32-11.32L128,140.69l18.34-18.35a8,8,0,0,1,11.32,11.32Z"></path></svg>',
					);
					break;
				case 'mp4':
				case 'webm':
				case 'ogg':
				case 'mov':
					$svg = array(
						'font' => 'bb-icons-rl-file-video',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40v72a8,8,0,0,0,16,0V40h88V88a8,8,0,0,0,8,8h48V216h-8a8,8,0,0,0,0,16h8a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM155.88,145a8,8,0,0,0-8.12.22l-19.95,12.46A16,16,0,0,0,112,144H48a16,16,0,0,0-16,16v48a16,16,0,0,0,16,16h64a16,16,0,0,0,15.81-13.68l19.95,12.46A8,8,0,0,0,160,216V152A8,8,0,0,0,155.88,145ZM112,208H48V160h64v48Zm32-6.43-16-10V176.43l16-10Z"></path></svg>',
					);
					break;
				case 'folder':
					$svg = array(
						'font' => 'bb-icons-rl-folders',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M224,64H154.67L126.93,43.2a16.12,16.12,0,0,0-9.6-3.2H72A16,16,0,0,0,56,56V72H40A16,16,0,0,0,24,88V200a16,16,0,0,0,16,16H192.89A15.13,15.13,0,0,0,208,200.89V184h16.89A15.13,15.13,0,0,0,240,168.89V80A16,16,0,0,0,224,64ZM192,200H40V88H85.33l29.87,22.4A8,8,0,0,0,120,112h72Zm32-32H208V112a16,16,0,0,0-16-16H122.67L94.93,75.2a16.12,16.12,0,0,0-9.6-3.2H72V56h45.33L147.2,78.4A8,8,0,0,0,152,80h72Z"></path></svg>',
					);
					break;
				case 'download':
					$svg = array(
						'font' => 'bb-icons-rl-download-simple',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M224,144v64a8,8,0,0,1-8,8H40a8,8,0,0,1-8-8V144a8,8,0,0,1,16,0v56H208V144a8,8,0,0,1,16,0Zm-101.66,5.66a8,8,0,0,0,11.32,0l40-40a8,8,0,0,0-11.32-11.32L136,124.69V32a8,8,0,0,0-16,0v92.69L93.66,98.34a8,8,0,0,0-11.32,11.32Z"></path></svg>',
					);
					break;
				default:
					$svg = array(
						'font' => 'bb-icons-rl-file',
						'svg'  => '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 256 256"><path d="M213.66,82.34l-56-56A8,8,0,0,0,152,24H56A16,16,0,0,0,40,40V216a16,16,0,0,0,16,16H200a16,16,0,0,0,16-16V88A8,8,0,0,0,213.66,82.34ZM160,51.31,188.69,80H160ZM200,216H56V40h88V88a8,8,0,0,0,8,8h48V216Z"></path></svg>',
					);
			}

			return $svg['font'];
		}

		/**
		 * Get the icon class for the document.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $icon_class The icon class.
		 *
		 * @return string The icon class.
		 */
		public function bb_readylaunch_document_icon_class( $icon_class ) {
			$mapped_icon = array(
				'bb-icon-file'             => 'bb-icons-rl-file',
				'bb-icon-file-zip'         => 'bb-icons-rl-file-archive',
				'bb-icon-file-mp3'         => 'bb-icons-rl-file-audio',
				'bb-icon-file-html'        => 'bb-icons-rl-file-html',
				'bb-icon-file-psd'         => 'bb-icons-rl-file-dashed',
				'bb-icon-file-png'         => 'bb-icons-rl-file-image',
				'bb-icon-file-pptx'        => 'bb-icons-rl-file-ppt',
				'bb-icon-file-xlsx'        => 'bb-icons-rl-file-xls',
				'bb-icon-file-txt'         => 'bb-icons-rl-file-text',
				'bb-icon-file-video'       => 'bb-icons-rl-file-video',
				'bb-icon-file-abw'         => 'bb-icons-rl-file-text',
				'bb-icon-file-ace'         => 'bb-icons-rl-file-archive',
				'bb-icon-file-archive'     => 'bb-icons-rl-file-archive',
				'bb-icon-file-ai'          => '', // ai.
				'bb-icon-file-apk'         => '', // apk.
				'bb-icon-file-css'         => 'bb-icons-rl-file-css',
				'bb-icon-file-csv'         => 'bb-icons-rl-file-csv',
				'bb-icon-file-doc'         => 'bb-icons-rl-file-doc',
				'bb-icon-file-docm'        => 'bb-icons-rl-file-doc',
				'bb-icon-file-docx'        => 'bb-icons-rl-file-doc',
				'bb-icon-file-dotm'        => 'bb-icons-rl-file-doc',
				'bb-icon-file-dotx'        => 'bb-icons-rl-file-doc',
				'bb-icon-file-svg'         => 'bb-icons-rl-file-svg',
				'bb-icon-file-gif'         => 'bb-icons-rl-file-image',
				'bb-icon-file-excel'       => '', // hlam, hlsb, hlsm.
				'bb-icon-file-code'        => 'bb-icons-rl-file-html',
				'bb-icon-file-image'       => 'bb-icons-rl-file-image',
				'bb-icon-file-mobile'      => '', // ipa.
				'bb-icon-file-audio'       => 'bb-icons-rl-file-audio',
				'bb-icon-file-spreadsheet' => '', // ods, odt.
				'bb-icon-file-pdf'         => 'bb-icons-rl-file-pdf',
				'bb-icon-file-vector'      => '', // psd.
				'bb-icon-file-pptm'        => 'bb-icons-rl-file-ppt',
				'bb-icon-file-pps'         => 'bb-icons-rl-file-ppt',
				'bb-icon-file-ppsx'        => 'bb-icons-rl-file-ppt',
				'bb-icon-file-ppt'         => 'bb-icons-rl-file-ppt',
				'bb-icon-file-rar'         => 'bb-icons-rl-file-archive',
				'bb-icon-file-rtf'         => 'bb-icons-rl-file-text',
				'bb-icon-file-rss'         => '', // rss.
				'bb-icon-file-sketch'      => '', // sketch.
				'bb-icon-file-tar'         => 'bb-icons-rl-file-archive',
				'bb-icon-file-vcf'         => '', // vcf.
				'bb-icon-file-wav'         => 'bb-icons-rl-file-audio',
				'bb-icon-file-xltm'        => 'bb-icons-rl-file-x',
				'bb-icon-file-xltx'        => 'bb-icons-rl-file-x',
				'bb-icon-file-xml'         => 'bb-icons-rl-file-x',
				'bb-icon-file-yaml'        => 'bb-icons-rl-file-code',
				'bb-icon-folder-stacked'   => 'bb-icons-rl-folders',
				'bb-icon-download'         => 'bb-icons-rl-download-simple',
			);

			return ! empty( $mapped_icon[ $icon_class ] ) ? $mapped_icon[ $icon_class ] : $icon_class;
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
				$label = __( 'Sort by', 'buddyboss-community-social-network-groups-forums-messaging' );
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
					'bp-nouveau-magnific-popup' => array(
						'file'         => bboss()->plugin_url . 'bboss-core/js/vendor/magnific-popup.js',
						'dependencies' => array( 'jquery' ),
						'footer'       => false,
					),
					'guillotine-js'             => array(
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

			$prev_label = esc_html__( 'Prev', 'buddyboss-community-social-network-groups-forums-messaging' );
			$next_label = esc_html__( 'Next', 'buddyboss-community-social-network-groups-forums-messaging' );

			// Use prev_text and next_text passed in the paginate_links arguments.
			$prev_text = $args['prev_text'] ?? __( '&larr; Prev', 'buddyboss-community-social-network-groups-forums-messaging' );
			$next_text = $args['next_text'] ?? __( 'Next &rarr;', 'buddyboss-community-social-network-groups-forums-messaging' );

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
				'message' => esc_html__( 'Unable to send invite.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'type'    => 'error',
			);

			$nonce = isset( $_POST['bb_rl_invite_form_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bb_rl_invite_form_nonce'] ) ) : '';

			// Verify nonce.
			if (
				empty( $nonce ) ||
				! wp_verify_nonce( $nonce, 'bb_rl_invite_form_action' )
			) {
				$response['message'] = esc_html__( 'Nonce verification failed.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			}

			$loggedin_user_id = bboss_loggedin_user_id();

			// Check if the user is logged in.
			if ( ! $loggedin_user_id ) {
				$response['message'] = esc_html__( 'You should be logged in to send an invite.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			}

			if ( ! bboss_is_active( 'invites' ) || ! bboss_is_post_request() || empty( $_POST['bb-rl-invite-email'] ) ) {
				wp_send_json_error( $response );
			}

			$email = strtolower( sanitize_email( wp_unslash( $_POST['bb-rl-invite-email'] ) ) );
			if ( email_exists( $email ) ) {
				$response['message'] = esc_html__( 'Email address already exists.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			} elseif ( bboss_is_email_address_already_invited( $email, $loggedin_user_id ) ) {
				$response['message'] = esc_html__( 'The email has already been invited', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			} elseif ( ! bboss_is_allowed_register_email_address( $email ) ) {
				$response['message'] = esc_html__( 'Email address restricted.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			} elseif ( ! bboss_allow_user_to_send_invites() ) {
				$response['message'] = esc_html__( 'Sorry, you don\'t have permission to view invites profile type.', 'buddyboss-community-social-network-groups-forums-messaging' );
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
					'message' => esc_html__( 'Invitation sent successfully', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			$args['data-balloon'] = esc_html__( 'Message', 'buddyboss-community-social-network-groups-forums-messaging' );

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
		 * Modify document description HTML for ReadyLaunch.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @param string $html The original HTML content.
		 */
		public function bb_rl_modify_document_description_html( $html ) {
			// Add ReadyLaunch specific classes to existing HTML structure.
			$html = str_replace(
				array(
					'class="bp-activity-head"',
					'class="activity-avatar item-avatar"',
					'class="activity-header"',
				),
				array(
					'class="bb-rl-activity-head"',
					'class="bb-rl-activity-avatar bb-rl-item-avatar"',
					'class="bb-rl-activity-header"',
				),
				$html
			);

			return $html;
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
					'link_text'         => esc_html__( 'Edit Profile', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
				$buttons['reject_friendship']['link_text']        = esc_html__( 'Reject', 'buddyboss-community-social-network-groups-forums-messaging' );
				$buttons['reject_friendship']['prefix_link_text'] = '<i class="bb-icons-rl-x"></i>';
			}

			if ( ! empty( $buttons['accept_friendship'] ) && bboss_is_current_action( 'requests' ) ) {
				$buttons['accept_friendship']['link_text']        = esc_html__( 'Accept', 'buddyboss-community-social-network-groups-forums-messaging' );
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
			$translated_string = __( '\'s post', 'buddyboss-community-social-network-groups-forums-messaging' );

			if ( bboss_is_active( 'media' ) || bboss_is_active( 'video' ) || bboss_is_active( 'document' ) ) {
				$strings['media']['i18n_strings']['theater_title'] = $translated_string;
				$strings['media']['create_album_title']            = esc_html__( 'Create new album', 'buddyboss-community-social-network-groups-forums-messaging' );
				$strings['media']['create_folder']                 = esc_html__( 'Create new folder', 'buddyboss-community-social-network-groups-forums-messaging' );
				$strings['media']['bb_rl_invalid_media_type']      = __( 'Different types of media cannot be uploaded to a post', 'buddyboss-community-social-network-groups-forums-messaging' );
			}

			if ( bboss_is_active( 'messages' ) ) {
				$strings['messages']['i18n']['to_placeholder'] = __( 'Start typing a name', 'buddyboss-community-social-network-groups-forums-messaging' );
			}

			if ( bboss_is_active( 'moderation' ) ) {
				$strings['moderation']['block_member'] = __( 'Block member', 'buddyboss-community-social-network-groups-forums-messaging' );
			}

			if ( bboss_is_active( 'groups' ) ) {
				$strings['groups']['i18n']['sending_request']      = esc_html__( 'Sending request', 'buddyboss-community-social-network-groups-forums-messaging' );
				$strings['groups']['i18n']['cancel_request_group'] = esc_html__( 'Canceling request', 'buddyboss-community-social-network-groups-forums-messaging' );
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
						__( 'Sign in to your account', 'buddyboss-community-social-network-groups-forums-messaging' )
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
			<p class="lostmenot"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot Password?', 'buddyboss-community-social-network-groups-forums-messaging' ); ?></a></p>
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

			wp_set_script_translations( 'buddyboss-readylaunch-header-editor-script', 'buddyboss-community-social-network-groups-forums-messaging', bboss()->plugin_dir . 'languages/' );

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
					'more_nav'           => esc_html__( 'More', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'filter_all'         => esc_html__( 'All', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'notification_error' => esc_html__( 'Failed to load data. Please try again.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				)
			);

			wp_set_script_translations( 'bb-readylaunch-header-view', 'buddyboss-community-social-network-groups-forums-messaging', bboss()->plugin_dir . 'languages/' );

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
			 * Integration addons subscribe here with their own post-type / URL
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

			wp_enqueue_script( 'giphy' );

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
					'description' => __( 'Write a description', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'type_reply'  => __( 'Type your reply here', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'type_topic'  => __( 'Type your discussion content here', 'buddyboss-community-social-network-groups-forums-messaging' ),
				)
			);

			$no_load_topic = true;
			if ( bboss_bbp_allow_topic_tags() && current_user_can( 'assign_topic_tags' ) ) {
				$no_load_topic = false;
			}

			$common_array = array(
				'loading_text' => __( 'Loading', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'ajax_url'     => bboss_core_ajax_url(),
				'nonce'        => wp_create_nonce( 'search_tag' ),
				'load'         => $no_load_topic,
				'tag_text'     => __( 'Add Tags:', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
						'generic_ajax_error'   => esc_html__( 'Something went wrong. Refresh your browser and try again.', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'is_user_logged_in'    => is_user_logged_in(),
						'reply_nonce'          => wp_create_nonce( 'reply-ajax_' . get_the_ID() ),
						'topic_id'             => bboss_bbp_get_topic_id(),
						'reply_form_html'      => $reply_form_html,
						'threaded_reply'       => bboss_bbp_allow_threaded_replies(),
						'threaded_reply_depth' => bboss_bbp_thread_replies_depth(),
						'reply_to_text'        => esc_html__( 'Reply to', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'type_reply_here_text' => esc_html__( 'Type your reply here', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
						esc_html__( 'Quick Reply', 'buddyboss-community-social-network-groups-forums-messaging' ),
						esc_html__( 'Quick Reply', 'buddyboss-community-social-network-groups-forums-messaging' )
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
			$action = $_POST['bbp_reply_form_action'];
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
				if ( isset( $_POST['action'] ) && 'quick_reply_ajax' === $_POST['action'] ) {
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
			$topic_id   = (int) ( isset( $_REQUEST['bbp_topic_id'] ) ? $_REQUEST['bbp_topic_id'] : 0 ); // phpcs:ignore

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
				$topic_reply_text = 1 !== $topic_reply_count ? esc_html__( 'Replies', 'buddyboss-community-social-network-groups-forums-messaging' ) : esc_html__( 'Reply', 'buddyboss-community-social-network-groups-forums-messaging' );
			} else {
				$topic_post_count = (int) bboss_bbp_get_topic_post_count( $topic_id );
				echo esc_html( $topic_post_count );
				$topic_reply_text = 1 !== $topic_post_count ? esc_html__( 'Posts', 'buddyboss-community-social-network-groups-forums-messaging' ) : esc_html__( 'Post', 'buddyboss-community-social-network-groups-forums-messaging' );
			}
			echo ' ' . wp_kses_post( $topic_reply_text );
			$topic_total_reply_count_html = ob_get_clean();

			/**
			 * Ended code for redirection to the last page.
			 */
			$extra_info = array(
				'reply_id'          => $reply_id,
				'reply_type'        => $type,
				'reply_parent'      => (int) $_REQUEST['bbp_reply_to'], // phpcs:ignore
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
			if ( function_exists( 'bp_video_forums_embed_attachments' ) && ! has_filter( 'bbp_get_reply_content', 'bp_video_forums_embed_attachments' ) ) {
				add_filter( 'bbp_get_reply_content', 'bp_video_forums_embed_attachments', 999, 2 );
			}
			if ( function_exists( 'bp_document_forums_embed_attachments' ) && ! has_filter( 'bbp_get_reply_content', 'bp_document_forums_embed_attachments' ) ) {
				add_filter( 'bbp_get_reply_content', 'bp_document_forums_embed_attachments', 999, 2 );
			}

			if ( function_exists( 'bp_media_forums_embed_gif' ) && ! has_filter( 'bbp_get_reply_content', 'bp_media_forums_embed_gif' ) ) {
				add_filter( 'bbp_get_reply_content', 'bp_media_forums_embed_gif', 999, 2 );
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

			if ( function_exists( 'bp_document_forums_embed_attachments' ) ) {
				remove_filter( 'bbp_get_reply_content', 'bp_document_forums_embed_attachments', 999, 2 );
			}
			if ( function_exists( 'bp_media_forums_embed_gif' ) ) {
				remove_filter( 'bbp_get_reply_content', 'bp_media_forums_embed_gif', 999, 2 );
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
				isset( $_POST['group_id'] ) && // phpcs:ignore
				! empty( $_POST['group_id'] ) // phpcs:ignore
			) {
				$group_id = $_POST['group_id']; // phpcs:ignore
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
				isset( $_POST['topic_id'] ) && // phpcs:ignore
				! empty( $_POST['topic_id'] ) // phpcs:ignore
			) {
				$topic_id = $_POST['topic_id']; // phpcs:ignore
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
					$html_li .= '<li><a href="' . bboss_bbp_get_topic_tag_link( $tag ) . '">' . $tag . '</a></li>';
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
					apply_filters( 'bbp_core_time_since_ago_text', __( '%s ago', 'buddyboss-community-social-network-groups-forums-messaging' ) ),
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
					__( '<span>Active</span> %s', 'buddyboss-community-social-network-groups-forums-messaging' ),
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

			$r['super_text'] = __( 'Super Sticky', 'buddyboss-community-social-network-groups-forums-messaging' );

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
				$link_text = esc_html__( 'Group Subscriptions', 'buddyboss-community-social-network-groups-forums-messaging' );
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
				$default_text = __( 'Search member', 'buddyboss-community-social-network-groups-forums-messaging' );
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
				return __( 'Email', 'buddyboss-community-social-network-groups-forums-messaging' );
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
			if ( isset( $_GET['loggedout'] ) && $_GET['loggedout'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the flag is only tested for truthiness.
				$errors->remove( 'loggedout' );
				$notice  = esc_html__( 'You are logged out', 'buddyboss-community-social-network-groups-forums-messaging' );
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
			$visibility_levels['loggedin'] = __( 'All members', 'buddyboss-community-social-network-groups-forums-messaging' );
			if ( bboss_is_active( 'friends' ) ) {
				$visibility_levels['friends'] = __( 'My connections', 'buddyboss-community-social-network-groups-forums-messaging' );
			}
			$visibility_levels['onlyme'] = __( 'Only me', 'buddyboss-community-social-network-groups-forums-messaging' );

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
				$remove_connection_text = __( 'Remove connection', 'buddyboss-community-social-network-groups-forums-messaging' );
				$button['data-balloon'] = $remove_connection_text;
				if ( empty( $button['is_tooltips'] ) ) {
					$button['link_class']               .= ' bb-rl-primary-hover-action';
					$button['button_attr']['data-hover'] = $remove_connection_text;
				}
			} elseif ( false !== strpos( $button['link_href'], '/requests/cancel' ) ) {
				$cancel_request_text    = __( 'Cancel request', 'buddyboss-community-social-network-groups-forums-messaging' );
				$button['data-balloon'] = $cancel_request_text;
				if ( empty( $button['is_tooltips'] ) ) {
					$button['link_class']               .= ' bb-rl-primary-hover-action';
					$button['button_attr']['data-hover'] = $cancel_request_text;
				}
			} elseif ( false !== strpos( $button['link_href'], '/requests/' ) ) {
				$accept_request_text    = __( 'Review request', 'buddyboss-community-social-network-groups-forums-messaging' );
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
				esc_html__( '- View All -', 'buddyboss-community-social-network-groups-forums-messaging' ),
				esc_html__( 'View All', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
				esc_html__( 'Joined %s', 'buddyboss-community-social-network-groups-forums-messaging' ),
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

			$button['link_text'] = str_replace( __( 'Report Member', 'buddyboss-community-social-network-groups-forums-messaging' ), __( 'Report', 'buddyboss-community-social-network-groups-forums-messaging' ), $button['link_text'] );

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
				$actions['member-group-invites']['attributes']['value'] = esc_html__( 'Save Changes', 'buddyboss-community-social-network-groups-forums-messaging' );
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
			$visibility_levels['loggedin']['label'] = __( 'All members', 'buddyboss-community-social-network-groups-forums-messaging' );
			if ( bboss_is_active( 'friends' ) ) {
				$visibility_levels['friends']['label'] = __( 'My connections', 'buddyboss-community-social-network-groups-forums-messaging' );
			}
			$visibility_levels['adminsonly']['label'] = __( 'Only me', 'buddyboss-community-social-network-groups-forums-messaging' );

			return $visibility_levels;
		}

		/**
		 * Handle document/folder rename and privacy update in a single AJAX request.
		 *
		 * @since BuddyBoss 2.21.0
		 */
		public function bb_rl_document_rename_and_privacy_update() {
			$response = array(
				'feedback' => esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			);

			// Bail if not a POST action.
			if ( ! bboss_is_post_request() ) {
				wp_send_json_error( $response );
			}

			// Check if document component is active.
			if ( ! bboss_is_active( 'document' ) ) {
				wp_send_json_error( $response );
			}

			if ( ! is_user_logged_in() ) {
				$response['feedback'] = esc_html__( 'Please login to perform this action.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			}

			// Nonce check.
			$nonce = bboss_filter_input_string( INPUT_POST, '_wpnonce' );
			if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'bp_nouveau_media' ) ) {
				wp_send_json_error( $response );
			}

			$document_id            = filter_input( INPUT_POST, 'document_id', FILTER_VALIDATE_INT );
			$attachment_document_id = filter_input( INPUT_POST, 'attachment_document_id', FILTER_VALIDATE_INT );
			$type                   = bboss_filter_input_string( INPUT_POST, 'document_type' );
			$name                   = bboss_filter_input_string( INPUT_POST, 'name' );
			$privacy                = bboss_filter_input_string( INPUT_POST, 'privacy' );
			$update_name            = filter_input( INPUT_POST, 'update_name', FILTER_VALIDATE_BOOLEAN );
			$update_privacy         = filter_input( INPUT_POST, 'update_privacy', FILTER_VALIDATE_BOOLEAN );

			if ( empty( $document_id ) || empty( $type ) ) {
				wp_send_json_error( $response );
			}

			// A rename needs a title; don't report success when nothing is renamed.
			if ( $update_name && '' === trim( (string) $name ) ) {
				$response['feedback'] = esc_html__( 'Please enter a title.', 'buddyboss-community-social-network-groups-forums-messaging' );
				wp_send_json_error( $response );
			}

			$result = array(
				'document_id' => $document_id,
				'type'        => $type,
			);

			// Handle document type.
			if ( 'document' === $type ) {
				// Check permission.
				if ( ! bp_document_user_can_edit( $document_id ) ) {
					$response['feedback'] = esc_html__( 'You don\'t have permission to edit this document.', 'buddyboss-community-social-network-groups-forums-messaging' );
					wp_send_json_error( $response );
				}

				// Update name if requested.
				if ( $update_name ) {
					$renamed = bp_document_rename_file( $document_id, $attachment_document_id, $name );
					if ( isset( $renamed['document_id'] ) && $renamed['document_id'] > 0 ) {
						$result['name']    = $name;
						$result['renamed'] = true;
					} else {
						$response['feedback'] = is_string( $renamed ) && '' !== $renamed ? $renamed : esc_html__( 'Failed to rename document.', 'buddyboss-community-social-network-groups-forums-messaging' );
						wp_send_json_error( $response );
					}
				}

				// Update privacy if requested.
				if ( $update_privacy && ! empty( $privacy ) ) {
					$document_visibilities = bp_document_get_visibility_levels();
					if ( ! array_key_exists( $privacy, $document_visibilities ) ) {
						$response['feedback'] = esc_html__( 'Invalid privacy status.', 'buddyboss-community-social-network-groups-forums-messaging' );
						wp_send_json_error( $response );
					}

					$document_object = new BP_Document( $document_id );
					if (
						'grouponly' !== $privacy &&
						! empty( $document_object->id ) &&
						0 === (int) $document_object->group_id &&
						0 === (int) $document_object->folder_id &&
						// Message, forum and comment items keep the privacy of where they were shared.
						array_key_exists( $document_object->privacy, $document_visibilities ) &&
						'grouponly' !== $document_object->privacy
					) {
						bp_document_update_privacy( $document_id, $privacy, 'document' );
						$result['privacy']         = $privacy;
						$result['privacy_label']   = isset( $document_visibilities[ $privacy ] ) ? $document_visibilities[ $privacy ] : '';
						$result['privacy_updated'] = true;
					}
				}

				// Only generate document HTML if name was updated (needed for updated file links).
				// When only privacy changes, skip HTML generation for better performance and return URL same as core ajax method.
				if ( $update_name ) {
					ob_start();
					if (
						bp_has_document(
							array(
								'include'  => $document_id,
								'per_page' => 0,
							)
						)
					) {
						while ( bp_document() ) {
							bp_the_document();
							bboss_get_template_part( 'document/document-entry' );
						}
					}
					$result['document'] = ob_get_clean();
				} else {
					// For privacy only updates, return URL same as core ajax method.
					$document_data = new BP_Document( $document_id );
					if ( ! empty( $document_data->attachment_id ) ) {
						$result['url'] = bp_document_download_link( $document_data->attachment_id, $document_id );
					}
				}
			} else {
				// Handle folder type.
				// Check permission.
				if ( ! bp_folder_user_can_edit( $document_id ) ) {
					$response['feedback'] = esc_html__( 'You don\'t have permission to edit this folder.', 'buddyboss-community-social-network-groups-forums-messaging' );
					wp_send_json_error( $response );
				}

				// Update name if requested.
				if ( $update_name ) {
					$renamed = bp_document_rename_folder( $document_id, $name );
					if ( $renamed > 0 ) {
						$result['name']    = $name;
						$result['renamed'] = true;
					} else {
						$response['feedback'] = esc_html__( 'Failed to rename folder.', 'buddyboss-community-social-network-groups-forums-messaging' );
						wp_send_json_error( $response );
					}
				}

				// Update privacy if requested.
				if ( $update_privacy && ! empty( $privacy ) ) {
					$document_visibilities = bp_document_get_visibility_levels();
					if ( ! array_key_exists( $privacy, $document_visibilities ) ) {
						$response['feedback'] = esc_html__( 'Invalid privacy status.', 'buddyboss-community-social-network-groups-forums-messaging' );
						wp_send_json_error( $response );
					}

					$folder_object = new BP_Document_Folder( $document_id );
					if (
						'grouponly' !== $privacy &&
						! empty( $folder_object->id ) &&
						0 === (int) $folder_object->group_id &&
						0 === (int) $folder_object->parent
					) {
						bp_document_update_privacy( $document_id, $privacy, 'folder' );
						$result['privacy']         = $privacy;
						$result['privacy_label']   = isset( $document_visibilities[ $privacy ] ) ? $document_visibilities[ $privacy ] : '';
						$result['privacy_updated'] = true;
					}
				}
			}

			wp_send_json_success(
				array(
					'message'  => 'success',
					'response' => $result,
				)
			);
		}
	}
}
