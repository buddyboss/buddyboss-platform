<?php

/**
 * Forums Actions
 *
 * @package BuddyBoss\Core
 */

/**
 * This file contains the actions that are used through-out Forums. They are
 * consolidated here to make searching for them easier, and to help developers
 * understand at a glance the order in which things occur.
 *
 * There are a few common places that additional actions can currently be found
 *
 *  - Forums: In {@link bbPress::setup_actions()} in bbpress.php
 *  - Admin: More in {@link BBoss_BBP_Admin::setup_actions()} in admin.php
 *
 * @see /core/filters.php
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Attach Forums to WordPress
 *
 * Forums uses its own internal actions to help aid in third-party plugin
 * development, and to limit the amount of potential future code changes when
 * updates to WordPress core occur.
 *
 * These actions exist to create the concept of 'plugin dependencies'. They
 * provide a safe way for plugins to execute code *only* when Forums is
 * installed and activated, without needing to do complicated guesswork.
 *
 * For more information on how this works, see the 'Plugin Dependency' section
 * near the bottom of this file.
 *
 *           v--WordPress Actions        v--Forums Sub-actions
 */
add_action( 'plugins_loaded', 'bbp_loaded', 10 );
add_action( 'init', 'bbp_init', 0 ); // Early for bbp_register.
add_action( 'parse_query', 'bbp_parse_query', 2 ); // Early for overrides.
add_action( 'widgets_init', 'bbp_widgets_init', 10 );
add_action( 'generate_rewrite_rules', 'bbp_generate_rewrite_rules', 10 );
add_action( 'wp_enqueue_scripts', 'bbp_enqueue_scripts', 10 );
add_action( 'wp_head', 'bbp_head', 10 );
add_action( 'wp_footer', 'bbp_footer', 10 );
add_action( 'wp_roles_init', 'bbp_roles_init', 10 );
add_action( 'set_current_user', 'bbp_setup_current_user', 10 );
add_action( 'setup_theme', 'bbp_setup_theme', 10 );
add_action( 'after_setup_theme', 'bbp_after_setup_theme', 10 );
add_action( 'template_redirect', 'bbp_template_redirect', 8 ); // Before BuddyPress's 10 [BB2225].
add_action( 'login_form_login', 'bbp_login_form_login', 10 );
add_action( 'profile_update', 'bbp_profile_update', 10, 2 ); // user_id and old_user_data.
add_action( 'user_register', 'bbp_user_register', 10 );

/**
 * bbp_loaded - Attached to 'plugins_loaded' above.
 *
 * Attach various loader actions to the bbp_loaded action.
 * The load order helps to execute code at the correct time.
 *                                                         v---Load order
 */
add_action( 'bbp_loaded', 'bbp_constants', 2 );
add_action( 'bbp_loaded', 'bbp_boot_strap_globals', 4 );
add_action( 'bbp_loaded', 'bbp_includes', 6 );
add_action( 'bbp_loaded', 'bbp_setup_globals', 8 );
add_action( 'bbp_loaded', 'bbp_setup_option_filters', 10 );
add_action( 'bbp_loaded', 'bbp_setup_user_option_filters', 12 );
add_action( 'bbp_loaded', 'bbp_register_theme_packages', 14 );
add_action( 'bbp_loaded', 'bbp_filter_user_roles_option', 16 );

/**
 * bbp_init - Attached to 'init' above.
 *
 * Attach various initialization actions to the init action.
 * The load order helps to execute code at the correct time.
 *                                               v---Load order
 */
add_action( 'bbp_init', 'bbp_register', 0 );
add_action( 'bbp_init', 'bbp_add_rewrite_tags', 20 );
add_action( 'bbp_init', 'bbp_add_rewrite_rules', 30 );
add_action( 'bbp_init', 'bbp_add_permastructs', 40 );
add_action( 'bbp_init', 'bbp_setup_engagements', 50  );
add_action( 'bbp_init', 'bbp_ready', 999 );

/**
 * bbp_roles_init - Attached to 'wp_roles_init' above.
 */
add_action( 'bbp_roles_init', 'bbp_add_forums_roles', 1 );

/**
 * When setting up the current user, make sure they have a role for the forums.
 *
 * This is multisite aware, thanks to bboss_bbp_filter_user_roles_option(), hooked to
 * the 'bbp_loaded' action above.
 */
add_action( 'bbp_setup_current_user', 'bbp_set_current_user_default_role' );

/**
 * bbp_register - Attached to 'init' above on 0 priority.
 *
 * Attach various initialization actions early to the init action.
 * The load order helps to execute code at the correct time.
 *                                                         v---Load order
 */
add_action( 'bbp_register', 'bbp_register_post_types', 2 );
add_action( 'bbp_register', 'bbp_register_post_statuses', 4 );
add_action( 'bbp_register', 'bbp_register_taxonomies', 6 );
add_action( 'bbp_register', 'bbp_register_views', 8 );
add_action( 'bbp_register', 'bbp_register_shortcodes', 10 );

// Autoembeds.
add_action( 'bbp_init', 'bbp_reply_content_autoembed', 8 );
add_action( 'bbp_init', 'bbp_topic_content_autoembed', 8 );

/**
 * bbp_ready - attached to end 'bbp_init' above.
 *
 * Attach actions to the ready action after Forums has fully initialized.
 * The load order helps to execute code at the correct time.
 *                                                v---Load order
 */
add_action( 'bbp_ready', 'bbp_setup_akismet', 2 ); // Spam prevention for topics and replies.

// Try to load the bbpress-functions.php file from the active themes.
add_action( 'bbp_after_setup_theme', 'bbp_load_theme_functions', 10 );

// Widgets.
add_action( 'bbp_widgets_init', array( 'BBP_Login_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Views_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Search_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Forums_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Topics_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Replies_Widget', 'register_widget' ), 10 );
add_action( 'bbp_widgets_init', array( 'BBP_Stats_Widget', 'register_widget' ), 10 );

// Notices (loaded after bbp_init for translations).
add_action( 'bbp_head', 'bbp_login_notices' );
add_action( 'bbp_head', 'bbp_topic_notices' );
add_action( 'bbp_template_notices', 'bbp_template_notices' );

// Always exclude private/hidden forums if needed.
add_action( 'pre_get_posts', 'bbp_pre_get_posts_normalize_forum_visibility', 4 );

// Profile Page Messages.
add_action( 'bbp_template_notices', 'bbp_notice_edit_user_success' );
add_action( 'bbp_template_notices', 'bbp_notice_edit_user_is_super_admin', 2 );

// Before Delete/Trash/Untrash Topic.
add_action( 'wp_trash_post', 'bbp_trash_forum' );
add_action( 'trash_post', 'bbp_trash_forum' );
add_action( 'untrash_post', 'bbp_untrash_forum' );
add_action( 'delete_post', 'bbp_delete_forum' );

// After Deleted/Trashed/Untrashed Topic.
add_action( 'trashed_post', 'bbp_trashed_forum' );
add_action( 'untrashed_post', 'bbp_untrashed_forum' );
add_action( 'deleted_post', 'bbp_deleted_forum' );

// Auto trash/untrash/delete a forums topics.
add_action( 'bbp_delete_forum', 'bbp_delete_forum_topics', 10 );
add_action( 'bbp_trash_forum', 'bbp_trash_forum_topics', 10 );
add_action( 'bbp_untrash_forum', 'bbp_untrash_forum_topics', 10 );

// New/Edit Forum.
add_action( 'bbp_new_forum', 'bbp_update_forum', 10 );
add_action( 'bbp_edit_forum', 'bbp_update_forum', 10 );

// Save forum extra metadata.
add_action( 'bbp_new_forum_post_extras', 'bbp_save_forum_extras', 2 );
add_action( 'bbp_edit_forum_post_extras', 'bbp_save_forum_extras', 2 );
add_action( 'bbp_forum_attributes_metabox_save', 'bbp_save_forum_extras', 2 );

// New/Edit Reply.
add_action( 'bbp_new_reply', 'bbp_update_reply', 10, 7 );
add_action( 'bbp_edit_reply', 'bbp_update_reply', 10, 7 );

// Before Delete/Trash/Untrash Reply.
add_action( 'wp_trash_post', 'bbp_trash_reply' );
add_action( 'trash_post', 'bbp_trash_reply' );
add_action( 'untrash_post', 'bbp_untrash_reply' );
add_action( 'delete_post', 'bbp_delete_reply' );

// After Deleted/Trashed/Untrashed Reply.
add_action( 'trashed_post', 'bbp_trashed_reply' );
add_action( 'untrashed_post', 'bbp_untrashed_reply', 10, 2 );
add_action( 'deleted_post', 'bbp_deleted_reply' );

// New/Edit Topic.
add_action( 'bbp_new_topic', 'bbp_update_topic', 10, 5 );
add_action( 'bbp_edit_topic', 'bbp_update_topic', 10, 5 );

// Split/Merge Topic.
add_action( 'bbp_merged_topic', 'bbp_merge_topic_count', 1, 3 );
add_action( 'bbp_post_split_topic', 'bbp_split_topic_count', 1, 3 );

// Move Reply.
add_action( 'bbp_post_move_reply', 'bbp_move_reply_count', 1, 3 );

// Before Delete/Trash/Untrash Topic.
add_action( 'wp_trash_post', 'bbp_trash_topic' );
add_action( 'trash_post', 'bbp_trash_topic' );
add_action( 'untrash_post', 'bbp_untrash_topic' );
add_action( 'delete_post', 'bbp_delete_topic' );

// After Deleted/Trashed/Untrashed Topic.
add_action( 'trashed_post', 'bbp_trashed_topic' );
add_action( 'untrashed_post', 'bbp_untrashed_topic' );
add_action( 'deleted_post', 'bbp_deleted_topic' );

// Favorites.
add_action( 'bbp_trash_topic', 'bbp_remove_topic_from_all_favorites' );
add_action( 'bbp_delete_topic', 'bbp_remove_topic_from_all_favorites' );

// Subscriptions.
add_action( 'bbp_delete_topic', 'bbp_remove_topic_from_all_subscriptions' );
add_action( 'bbp_delete_forum', 'bbp_remove_forum_from_all_subscriptions' );
add_action( 'bbp_new_reply', 'bbp_notify_topic_subscribers', 9999, 5 );
add_action( 'bbp_new_topic', 'bbp_notify_forum_subscribers', 9999, 4 );

// Sticky.
add_action( 'bbp_trash_topic', 'bbp_unstick_topic' );
add_action( 'bbp_delete_topic', 'bbp_unstick_topic' );

// Update topic branch.
add_action( 'bbp_trashed_topic', 'bbp_update_topic_walker' );
add_action( 'bbp_untrashed_topic', 'bbp_update_topic_walker' );
add_action( 'bbp_deleted_topic', 'bbp_update_topic_walker' );
add_action( 'bbp_spammed_topic', 'bbp_update_topic_walker' );
add_action( 'bbp_unspammed_topic', 'bbp_update_topic_walker' );

// Update reply branch.
add_action( 'bbp_trashed_reply', 'bbp_update_reply_walker' );
add_action( 'bbp_untrashed_reply', 'bbp_update_reply_walker' );
add_action( 'bbp_deleted_reply', 'bbp_update_reply_walker' );
add_action( 'bbp_spammed_reply', 'bbp_update_reply_walker' );
add_action( 'bbp_unspammed_reply', 'bbp_update_reply_walker' );

// User status.
// @todo make these sub-actions.
add_action( 'make_ham_user', 'bbp_make_ham_user' );
add_action( 'make_spam_user', 'bbp_make_spam_user' );

// User role.
add_action( 'bbp_profile_update', 'bbp_profile_update_role' );

// Hook WordPress admin actions to Forums profiles on save.
add_action( 'bbp_user_edit_after', 'bbp_user_edit_after' );

// Caches.
add_action( 'bbp_new_forum_pre_extras', 'bbp_clean_post_cache' );
add_action( 'bbp_new_forum_post_extras', 'bbp_clean_post_cache' );
add_action( 'bbp_new_topic_pre_extras', 'bbp_clean_post_cache' );
add_action( 'bbp_new_topic_post_extras', 'bbp_clean_post_cache' );
add_action( 'bbp_new_reply_pre_extras', 'bbp_clean_post_cache' );
add_action( 'bbp_new_reply_post_extras', 'bbp_clean_post_cache' );
/**
 * Forums needs to redirect the user around in a few different circumstances:
 *
 * 1. POST and GET requests
 * 2. Accessing private or hidden content (forums/topics/replies)
 * 3. Editing forums, topics, replies, users, and tags
 * 4. Forums specific AJAX requests
 */
add_action( 'bbp_template_redirect', 'bbp_forum_enforce_blocked', 1 );
add_action( 'bbp_template_redirect', 'bbp_forum_enforce_hidden', 1 );
add_action( 'bbp_template_redirect', 'bbp_forum_enforce_private', 1 );
add_action( 'bbp_template_redirect', 'bbp_post_request', 10 );
add_action( 'bbp_template_redirect', 'bbp_get_request', 10 );
add_action( 'bbp_template_redirect', 'bbp_check_forum_edit', 10 );
add_action( 'bbp_template_redirect', 'bbp_check_topic_edit', 10 );
add_action( 'bbp_template_redirect', 'bbp_check_reply_edit', 10 );
add_action( 'bbp_template_redirect', 'bbp_check_topic_tag_edit', 10 );

// Must be after bbp_template_include_theme_compat.
add_action( 'bbp_template_redirect', 'bbp_remove_adjacent_posts', 10 );

// Theme-side POST requests.
add_action( 'bbp_post_request', 'bbp_do_ajax', 1 );
add_action( 'bbp_post_request', 'bbp_edit_topic_tag_handler', 1 );
add_action( 'bbp_post_request', 'bbp_edit_forum_handler', 1 );
add_action( 'bbp_post_request', 'bbp_edit_reply_handler', 1 );
add_action( 'bbp_post_request', 'bbp_edit_topic_handler', 1 );
add_action( 'bbp_post_request', 'bbp_merge_topic_handler', 1 );
add_action( 'bbp_post_request', 'bbp_split_topic_handler', 1 );
add_action( 'bbp_post_request', 'bbp_move_reply_handler', 1 );
add_action( 'bbp_post_request', 'bbp_new_forum_handler', 10 );
add_action( 'bbp_post_request', 'bbp_new_reply_handler', 10 );
add_action( 'bbp_post_request', 'bbp_new_topic_handler', 10 );

// Theme-side GET requests.
add_action( 'bbp_get_request', 'bbp_toggle_topic_handler', 1 );
add_action( 'bbp_get_request', 'bbp_toggle_reply_handler', 1 );
add_action( 'bbp_get_request', 'bbp_favorites_handler', 1 );
add_action( 'bbp_get_request', 'bbp_subscriptions_handler', 1 );
add_action( 'bbp_get_request', 'bbp_forum_subscriptions_handler', 1 );
add_action( 'bbp_get_request', 'bbp_search_results_redirect', 10 );

// Maybe convert the users password.
add_action( 'bbp_login_form_login', 'bbp_user_maybe_convert_pass' );

add_action( 'wp_ajax_bboss_post_topic_reply_draft', 'bb_post_topic_reply_draft' );
// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_post_topic_reply_draft', 'bb_post_topic_reply_draft' );
// @bbwt-com-end legacy-ajax-actions
add_action( bboss_ajax_action_hook( 'bb_get_topic_reply_drafts' ), 'bb_get_topic_reply_drafts' );

add_action( 'wp_footer', 'bb_forum_add_content_popup' );

add_action( 'bbp_new_topic', 'bb_forums_save_link_preview_data' );
add_action( 'bbp_new_reply', 'bb_forums_save_link_preview_data' );
add_action( 'bbp_edit_topic', 'bb_forums_save_link_preview_data' );
add_action( 'bbp_edit_reply', 'bb_forums_save_link_preview_data' );

// When deleting reply and topic, delete the media attachments.
add_action( 'before_delete_post', 'bb_forums_delete_topic_reply_media_attachments', 10, 2 );

/**
 * Register the forum notifications.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_load_forums_notifications() {
	if ( class_exists( 'BBoss_Forums_Notification' ) ) {
		BBoss_Forums_Notification::instance();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_forums_notifications' ) && ! function_exists( 'bb_load_forums_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_forums_notifications()}.
	 *
	 * @deprecated Use bboss_load_forums_notifications() instead.
	 */
	function bb_load_forums_notifications() {
		return bboss_load_forums_notifications();
	}
}
// @bbwt-com-end compat-layer

// Load Forums Notifications.
add_action( 'bp_forums_includes', 'bb_load_forums_notifications' );

/**
 * Add Forum/Topic Subscribe email settings to the Settings > Notifications page.
 *
 * @since BuddyBoss 1.5.9
 */
function bboss_forums_notification_settings() {
	if ( bboss_action_variables() ) {
		bboss_do_404();

		return;
	}

	// Bail out if legacy method not enabled.
	if ( false === bboss_enabled_legacy_email_preference() || ! bboss_bbp_is_subscriptions_active() ) {
		return;
	}

	$notification_forums_following_reply = bboss_get_user_meta( bboss_displayed_user_id(), 'notification_forums_following_reply', true );
	$notification_forums_following_topic = bboss_get_user_meta( bboss_displayed_user_id(), 'notification_forums_following_topic', true );
	if ( ! $notification_forums_following_reply ) {
		$notification_forums_following_reply = 'yes';
	}

	if ( ! $notification_forums_following_topic ) {
		$notification_forums_following_topic = 'yes';
	}
	?>

	<table class="notification-settings" id="forums-notification-settings">
		<thead>
		<tr>
			<th class="icon"></th>
			<th class="title"><?php esc_html_e( 'Forums', 'buddyboss' ); ?></th>
			<th class="yes"><?php esc_html_e( 'Yes', 'buddyboss' ); ?></th>
			<th class="no"><?php esc_html_e( 'No', 'buddyboss' ); ?></th>
		</tr>
		</thead>
		<tbody>
		<tr id="forums-notification-settings-new-message">
			<td></td>
			<td><?php esc_html_e( 'A member replies to a discussion you are subscribed to', 'buddyboss' ); ?></td>
			<td class="yes">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_forums_following_reply]" id="notification-forums-reply-new-messages-yes" class="bs-styled-radio" value="yes" <?php checked( $notification_forums_following_reply, 'yes', true ); ?> />
					<label for="notification-forums-reply-new-messages-yes"><span class="bp-screen-reader-text"><?php esc_html_e( 'Yes, send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
			<td class="no">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_forums_following_reply]" id="notification-forums-reply-new-messages-no" class="bs-styled-radio" value="no" <?php checked( $notification_forums_following_reply, 'no', true ); ?> />
					<label for="notification-forums-reply-new-messages-no"><span class="bp-screen-reader-text"><?php esc_html_e( 'No, do not send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
		</tr>
		<tr id="forums-notification-settings-new-message">
			<td></td>
			<td><?php esc_html_e( 'A member creates a discussion in a forum you are subscribed to', 'buddyboss' ); ?></td>
			<td class="yes">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_forums_following_topic]" id="notification-forums-topic-new-messages-yes" class="bs-styled-radio" value="yes" <?php checked( $notification_forums_following_topic, 'yes', true ); ?> />
					<label for="notification-forums-topic-new-messages-yes"><span class="bp-screen-reader-text"><?php esc_html_e( 'Yes, send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
			<td class="no">
				<div class="bp-radio-wrap">
					<input type="radio" name="notifications[notification_forums_following_topic]" id="notification-forums-topic-new-messages-no" class="bs-styled-radio" value="no" <?php checked( $notification_forums_following_topic, 'no', true ); ?> />
					<label for="notification-forums-topic-new-messages-no"><span class="bp-screen-reader-text"><?php esc_html_e( 'No, do not send email', 'buddyboss' ); ?></span></label>
				</div>
			</td>
		</tr>
		<?php

		/**
		 * Fires inside the closing </tbody> tag for forums screen notification settings.
		 *
		 * @since BuddyBoss 1.5.9
		 */
		do_action( 'bboss_forums_screen_notification_settings' );
		// @bbwt-com-start legacy-hook-names
		do_action( 'forums_screen_notification_settings' );
		// @bbwt-com-end legacy-hook-names
		?>
		</tbody>
	</table>

	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_notification_settings' ) && ! function_exists( 'forums_notification_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_notification_settings()}.
	 *
	 * @deprecated Use bboss_forums_notification_settings() instead.
	 */
	function forums_notification_settings() {
		return bboss_forums_notification_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_notification_settings', 'forums_notification_settings', 11 );

/**
 * Save topic/reply draft data.
 *
 * Responds with `draft_activity` (the accepted entry) plus
 * `evicted_draft_keys` — the inner draft keys the row trim or the per-user
 * budget removed to make room — and `evicted_drafts`, those entries keyed the
 * same way, which the client keeps in localStorage so an eviction never
 * loses a draft. A page-unload (beacon) save never evicts; it is refused.
 *
 * Refuses with a `message` when the entry exceeds the per-draft cap or when
 * the member's total user meta would pass the platform budget, and with an
 * empty error when the nonce fails, the draft key does not resolve, the
 * member cannot view the forum it names, or they may not publish that object
 * type.
 *
 * Concurrency: the aggregate row is shared by every forum draft the member
 * holds, so this handler writes back only the inner keys the request itself
 * decided about and takes the rest from a fresh read. Two requests editing
 * the SAME inner key are still last-writer-wins, which is the intended
 * semantic; requests editing DIFFERENT keys no longer overwrite each other.
 *
 * @since BuddyBoss 2.0.4
 * @since BuddyBoss 3.6.1 Only flags or deletes the user's own unsaved draft attachments.
 * @since BuddyBoss 3.7.1 Added the size caps, the key validation and
 *                              the `evicted_draft_keys` response field.
 * @since BuddyBoss 3.7.1 Writes merge onto a fresh read of the row
 *                              instead of writing the whole row back.
 */
function bboss_post_topic_reply_draft() {
	if ( ! is_user_logged_in() || empty( $_POST['_wpnonce_post_topic_reply_draft'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce_post_topic_reply_draft'] ) ), 'post_topic_reply_draft_data' ) ) {
		wp_send_json_error();
	}

	$draft_topic_reply = map_deep( $_REQUEST['draft_topic_reply'] ?? '', 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- string or nested array; unslashed just below per transport and sanitised by bb_forums_sanitize_draft_entry().
	$usermeta_key      = 'bb_user_topic_reply_draft';
	$user_id           = bboss_loggedin_user_id();
	$all_data          = array();

	// ONE slash state from here on: UNSLASHED. The two shipped clients post
	// different shapes and used to arrive in different slash states - the
	// in-page XHR posts an object, which jQuery serializes to
	// draft_topic_reply[data][...] and PHP rebuilds as a nested array whose
	// leaves WordPress has already slashed; the unload beacon posts one
	// JSON.stringify() string, and json_decode( stripslashes() ) yields it
	// unslashed. Every consumer below then had to guess which state it was
	// reading, and the guesses could not all be right at once: the row write
	// mixed unslashed storage-read siblings with slashed request values, so
	// update_metadata()'s single wp_unslash() stripped a backslash layer from
	// every sibling on every autosave (S5), and kses saw different input per
	// transport (R3).
	//
	// Normalising at this boundary is the whole fix: everything in memory is
	// real bytes, every json_decode() sees parseable JSON, the size caps
	// measure true widths, and the ONE row write below re-slashes the lot so
	// update_metadata() hands storage exactly what is in memory.
	if ( ! empty( $_REQUEST['draft_topic_reply'] ) && ! is_array( $_REQUEST['draft_topic_reply'] ) ) {
		// Beacon transport: stripslashes() removes the WP slashes from the JSON
		// string and the decode produces unslashed values.
		$draft_topic_reply = bboss_sanitize_json_input( wp_unslash( $draft_topic_reply ), 'bboss_sanitize_posted_content' );
	} elseif ( is_array( $draft_topic_reply ) ) {
		// XHR transport: nested array with WP-slashed leaves.
		$draft_topic_reply = wp_unslash( $draft_topic_reply );
	}

	if ( ! empty( $_REQUEST['all_data'] ) && ! is_array( $_REQUEST['all_data'] ) ) {
		$decoded_all_data = bboss_sanitize_json_input( wp_unslash( $_REQUEST['all_data'] ), 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON string, unslashed with wp_unslash() and decoded by bb_sanitize_json_input(), which removes control characters from every value (bb_sanitize_posted_content()); the decoded entries are re-authorised and sanitised by bb_forums_sanitize_draft_entry() in the sibling merge below.

		// Narrowed at the boundary, where the rest of this handler's slash and
		// shape normalisation already happens. json_decode() returns a SCALAR
		// for a scalar document - `all_data=5`, `true`, `"x"` are all valid
		// JSON - while every consumer below assumes an array. Un-narrowed, that
		// scalar reached array_intersect_key() and raised a TypeError on PHP 8:
		// a fatal on an ordinary authenticated request, landing AFTER the
		// attachment stamping and BEFORE the row write, so the member lost the
		// draft and the stamps were left orphaned (H-5).
		$all_data = is_array( $decoded_all_data ) ? $decoded_all_data : array();
	}

	// Per-sibling conflict bases and new revision ids for the `all_data`
	// replay (see bb_draft_base_matches()). A sibling with no base is merged
	// as before, so an older client keeps working.
	$all_base = array();
	$all_rev  = array();
	foreach ( array( 'all_base' => &$all_base, 'all_rev' => &$all_rev ) as $all_field => &$all_target ) {
		if ( ! empty( $_REQUEST[ $all_field ] ) && is_string( $_REQUEST[ $all_field ] ) ) {
			$decoded_all_field = bboss_sanitize_json_input( wp_unslash( $_REQUEST[ $all_field ] ), 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON string, unslashed with wp_unslash() and decoded by bb_sanitize_json_input(), which removes control characters from every value (bb_sanitize_posted_content()); the decoded values are validated by bb_draft_parse_base() / bb_draft_sanitize_rev().
			$all_target        = is_array( $decoded_all_field ) ? $decoded_all_field : array();
		}
	}
	unset( $all_target );

	if ( is_array( $draft_topic_reply ) && isset( $draft_topic_reply['data_key'], $draft_topic_reply['object'] ) ) {

		// Coerce only scalars, and do it before anything reads the key. A
		// crafted request can submit data_key as an array, and this handler
		// uses it as an ARRAY KEY on the member's stored row (the isset, unset
		// and assignment below) - an illegal offset type, which is a fatal
		// TypeError on PHP 8 rather than the notice the (string) cast alone
		// would raise. The authorization gate cannot stop it either: a primary
		// rejection is deliberately recorded and not thrown, so the request
		// carries the bad key past the gate and into those writes.
		//
		// Normalising once here keeps every downstream use safe. A non-scalar
		// becomes '' and fails bb_draft_topic_reply_key_context() cleanly,
		// taking the same indistinguishable rejection path as any other
		// unusable key. Mirrors the activity handler, which already coerces
		// this way (bboss-templates/bboss-nouveau/includes/activity/ajax.php).
		$draft_topic_reply['data_key'] = is_scalar( $draft_topic_reply['data_key'] ) ? (string) $draft_topic_reply['data_key'] : '';

		// Accept only the draft key shapes the forum composer actually builds,
		// resolved against real forum/topic/reply IDs (hardening).
		$draft_key_context = bboss_draft_topic_reply_key_context( $draft_topic_reply['data_key'] );

		$is_draft_update = ( isset( $draft_topic_reply['post_action'] ) && 'update' === $draft_topic_reply['post_action'] );

		// The member's OWN stored row, read once here and reused by the merge
		// below (this replaces a second read of the same request-stable meta).
		// It establishes ownership of the incoming key: a draft can only have
		// been stored through this handler's save path, which already enforced
		// view + publish, so a key present in this row was authorized when it
		// was written.
		$existing_draft = bboss_get_user_meta( $user_id, $usermeta_key, true );

		// A DISCARD of a key the member already holds is theirs to remove even
		// after they lose access to the forum it targets - removed from a
		// private group, forum turned private. Tying discard authorization to
		// CURRENT view access stranded such drafts (and their stamped
		// attachments) in usermeta until the retention cron, contradicting the
		// "Discarding one's own stored draft never [needs the extra right]"
		// intent stated at the save gate below (L3).
		$discarding_own_draft = (
			! $is_draft_update &&
			is_array( $existing_draft ) &&
			isset( $existing_draft[ (string) $draft_topic_reply['data_key'] ] )
		);

		// A discard only removes the version the composer showed: one that never
		// loaded the stored draft (a failed fetch, a stale tab) must not delete
		// it or its attachments.
		$discard_conflict = (
			$discarding_own_draft &&
			! bboss_draft_base_matches( $existing_draft[ (string) $draft_topic_reply['data_key'] ], bboss_draft_request_base() )
		);

		// The shape check above resolves client-supplied post IDs, so on its own
		// it answers "does this ID exist, and is it a forum/topic/reply?" for
		// ANY id - an existence and post-type oracle over hidden and private
		// forums, available to any logged-in member. Gate it behind the same
		// view check the save path uses, and return one indistinguishable error
		// for "no such shape", "cannot see it" and "may not post here" (L1).
		//
		// A member discarding a key they already hold is exempt from the view
		// gate ONLY: the entry stays behind the SHAPE check, so a crafted key
		// the member does NOT hold still falls through to the same view check
		// and the same indistinguishable rejection - the oracle stays closed,
		// while the member's own orphaned draft becomes removable again (L3).
		//
		// The member's own discard also skips the shape check's status rule: a
		// draft for a topic since trashed, spammed or deleted would otherwise be
		// stuck counting against their draft budget until it expires. The key
		// is one the member already holds, so this reveals nothing.
		$draft_key_allowed = ( false !== $draft_key_context ) || $discarding_own_draft;

		if ( $draft_key_allowed && ! empty( $draft_key_context['forum_id'] ) && ! $discarding_own_draft ) {
			$draft_key_allowed = bboss_bbp_user_can_view_forum(
				array(
					'user_id'  => $user_id,
					'forum_id' => (int) $draft_key_context['forum_id'],
				)
			);
		}

		// SAVING additionally requires the publish right for the OBJECT the key
		// addresses - matching what the publish path enforces, and what the
		// activity composer already does per group. Discarding one's own stored
		// draft never does.
		if ( $draft_key_allowed && $is_draft_update ) {
			$draft_key_allowed = bboss_draft_user_can_save_topic_reply_draft( $draft_key_context, $user_id );
		}

		// A primary rejection is recorded, not thrown. The unload beacon carries
		// sibling drafts in `all_data`, and calling wp_send_json_error() here -
		// whether for a failed authorization gate (a forum the member has just
		// lost access to, a topic gone private, a deleted reply) or for a cap
		// below - killed the whole request before that sibling merge ran,
		// silently discarding a sibling's genuine, independently-authorized
		// update, the exact GH1 failure mode reached via the auth path instead of
		// the cap path. The flag skips only the primary's own processing and
		// write; the request still falls through to the sibling merge and then
		// answers with the primary's rejection. An empty rejection keeps the
		// authorization error indistinguishable across "no such shape", "cannot
		// see it" and "may not post here" (L1).
		$primary_rejected  = ! $draft_key_allowed;
		$primary_rejection = array();

		if ( ! $primary_rejected && $discard_conflict ) {
			/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
			do_action( 'bb_draft_conflict_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'] );

			$primary_rejected  = true;
			$primary_rejection = array(
				'message'        => bboss_draft_conflict_message(),
				'conflict'       => true,
				'draft_activity' => $existing_draft[ (string) $draft_topic_reply['data_key'] ],
			);
		}

		// Sanitize and cap the incoming entry BEFORE any side effect (attachment
		// deletion or stamping) so a rejected request leaves storage untouched.
		// This is the cheap bound that keeps a huge payload away from the
		// per-attachment lookups below; the authoritative cap runs on the
		// normalised entry just before it is stored. Skipped entirely when the
		// primary is already rejected by the authorization gate above - its
		// uploads must not be stamped and its size message must not overwrite the
		// indistinguishable auth error - while the sibling merge still runs.
		if ( $is_draft_update && ! $primary_rejected ) {
			// Protecting the member's uploads is the one side effect that must
			// happen FIRST. The caps below judge the draft's text, and two of
			// them reject before the attachment loops further down ever run - so
			// a draft refused for size left every file the member had just
			// uploaded unstamped, and bp_media_delete_orphaned_attachments()
			// hard-deleted them six hours later (BLOCKER-1).
			$protect_lists = array();
			foreach ( array(
				'media'    => 'bbp_media',
				// @bbwt-com-start addons-media
				'document' => 'bbp_document',
				'video'    => 'bbp_video',
				// @bbwt-com-end addons-media
			) as $protect_type => $list_key ) {
				if ( empty( $draft_topic_reply['data'][ $list_key ] ) ) {
					$protect_lists[ $protect_type ] = array();
					continue;
				}

				$list = $draft_topic_reply['data'][ $list_key ];

				// The boundary above normalised the entry to unslashed, so this
				// JSON carries its real escapes - a stripslashes() here would
				// destroy them (S5).
				$protect_lists[ $protect_type ] = is_array( $list ) ? $list : (array) json_decode( $list, true );
			}

			// Keyed by type so the per-type cap inside matches what each cap below
			// enforces (H4 per-type parity).
			bboss_draft_protect_payload_attachments( $protect_lists, $user_id );

			// Never replace a stored version this composer did not show (see the
			// activity handler). Recorded, not thrown, so the sibling merge still
			// runs, like every other primary rejection here (GH1).
			if ( ! bboss_draft_base_matches( $existing_draft[ $draft_topic_reply['data_key'] ] ?? array(), bboss_draft_request_base() ) ) {
				/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
				do_action( 'bb_draft_conflict_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'] );

				$primary_rejected  = true;
				$primary_rejection = array(
					'message'        => bboss_draft_conflict_message(),
					'conflict'       => true,
					'draft_activity' => $existing_draft[ $draft_topic_reply['data_key'] ],
				);
			} elseif ( bboss_draft_save_waits_for_handback( $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'] ) ) {
				// A held draft of this key that this browser has not received yet
				// would be dropped unseen by this save (see the activity handler).
				// Moved into the hold first, so the hand-back below includes it.
				$held_key = $usermeta_key . ':' . $draft_topic_reply['data_key'];

				bboss_draft_promote_evicted(
					$user_id,
					function ( $key ) use ( $held_key ) {
						return $key === $held_key;
					}
				);

				/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
				do_action( 'bb_draft_conflict_rejected', $user_id, $held_key );

				$primary_rejected  = true;
				$primary_rejection = array(
					'message'  => bboss_draft_conflict_message(),
					'conflict' => true,
					'held'     => true,
				);
			}
		}

		if ( $is_draft_update && ! $primary_rejected ) {

			// Strip data URLs, then judge the RAW width before kses runs inside
			// bb_forums_sanitize_draft_entry(). bbp_kses_data() on a multi-MB
			// payload is the expensive step, and it used to run before any cap
			// could refuse the request (M4).
			$draft_topic_reply = bboss_forums_strip_draft_data_urls( $draft_topic_reply );
			// @bbwt-com-start addons-media
			$draft_topic_reply = bboss_draft_strip_document_render_fields( $draft_topic_reply );
			// @bbwt-com-end addons-media
			$raw_entry_size    = strlen( maybe_serialize( $draft_topic_reply ) );

			if ( $raw_entry_size > bboss_draft_max_size() ) {
				/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
				do_action( 'bb_draft_cap_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'], $raw_entry_size, 'per_draft' );

				$primary_rejected  = true;
				$primary_rejection = array(
					'message' => __( 'Your draft is too large to save. Please remove some content and try again.', 'buddyboss' ),
				);
			}

			// kses is the expensive step and it is skipped once the raw width
			// already failed - the primary is not going to be stored either way.
			if ( ! $primary_rejected ) {
				$draft_topic_reply    = bboss_forums_sanitize_draft_entry( $draft_topic_reply );

				$draft_topic_reply['_draft_rev'] = bboss_draft_sanitize_rev( $draft_topic_reply['_draft_rev'] ?? '' );

				// Browser-side bookkeeping is never stored with the draft.
				unset( $draft_topic_reply['bb_draft_pending_sync'], $draft_topic_reply['_draft_base'], $draft_topic_reply['bb_draft_owner'] );
				$sanitized_entry_size = strlen( maybe_serialize( $draft_topic_reply ) );

				if ( $sanitized_entry_size > bboss_draft_max_size() ) {
					/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
					do_action( 'bb_draft_cap_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'], $sanitized_entry_size, 'per_draft' );

					$primary_rejected  = true;
					$primary_rejection = array(
						'message' => __( 'Your draft is too large to save. Please remove some content and try again.', 'buddyboss' ),
					);
				}
			}
		}

		// A save carrying NOTHING must never replace a stored draft that
		// carries something.
		//
		// The composer used to serialize an emptied form and write it straight
		// over the member's saved text: the "still available in older draft"
		// checks forced its validity flag true on the strength of the copy
		// already stored, and the write then used the empty payload anyway
		// (Q12). That is fixed in both packs - but the empty copy it
		// has ALREADY left in members' localStorage on live installs is
		// replayed by the unload sync, arriving here both as the primary entry
		// and inside `all_data`. The client cannot be relied on to withdraw
		// data it already holds, so this is the boundary that has to refuse it.
		//
		// Answered as success on purpose: nothing has gone wrong from the
		// member's point of view, and the draft they still have stored is
		// exactly the one they should keep. Returning the stored entry rather
		// than the empty payload also stops the response re-seeding the empty
		// copy the request came from.
		// A FLAG, not an early exit. Ending the request here looked right -
		// nothing has gone wrong from the member's point of view - but
		// wp_send_json_success() dies, and the sibling merge over `all_data`
		// runs later in this function. The unload beacon replays every key the
		// tab holds, so a request whose PRIMARY entry happens to be empty (a
		// reply box just cleared) can still carry a sibling with genuine new
		// content; exiting early silently discarded that sibling's last-ever
		// save (GH1). Skip only the primary entry's own write and let the rest
		// of the request proceed.
		$keep_stored_primary = (
			$is_draft_update &&
			is_array( $existing_draft ) &&
			isset( $existing_draft[ $draft_topic_reply['data_key'] ] ) &&
			! bboss_draft_topic_reply_entry_has_payload( $draft_topic_reply ) &&
			bboss_draft_topic_reply_entry_has_payload( $existing_draft[ $draft_topic_reply['data_key'] ] )
		);

		// Captured for the response: the member keeps their stored draft, and
		// answering with it (never the empty payload) stops the response
		// re-seeding the empty copy the request came from (Q12).
		$kept_primary_key   = (string) $draft_topic_reply['data_key'];
		$kept_primary_entry = $keep_stored_primary ? $existing_draft[ $kept_primary_key ] : array();

		// Starts empty: the primary key is DECIDED only when this request
		// determines its final state - written by an accepted update (see the
		// assignment at the end of the primary block) or removed by a discard
		// (see the removal block below). A kept or rejected primary decides
		// nothing, so the merge takes that key from the fresh storage read and
		// never overwrites the stored draft with an empty or over-cap payload
		// (GH1, Q12).
		$decided_draft_keys = array();

		// Draft-protection stamps are collected during validation but written
		// only after every size cap has accepted the save - a rejected save
		// must not leave orphan-protected attachments behind that no stored
		// draft references.
		$stamp_attachment_ids = array();

		// A discarded entry's attachment stamps are released only after the
		// row is written - a rejected request leaves the stored draft, so
		// unstamping here would expose the attachments of a draft that still
		// exists to the orphan crons. A replaced entry keeps its stamps.
		$unstamp_draft_entry = array();

		// Nothing is replaced when the stored primary is kept or rejected, so
		// nothing may be unstamped for it either (GH1).
		if ( ! $keep_stored_primary && ! $primary_rejected && isset( $existing_draft[ $draft_topic_reply['data_key'] ] ) ) {
			$unstamp_draft_entry = $existing_draft[ $draft_topic_reply['data_key'] ];

			unset( $existing_draft[ $draft_topic_reply['data_key'] ] );

			// A discard (post_action 'delete', so NOT an update) removes the key
			// for good, and must DECIDE it here so the fresh-read merge below
			// omits it. An update leaves the decision to the primary-write block,
			// which correctly withholds it on a late-cap rejection - so this is
			// gated on ! $is_draft_update, never applied to an update. Without it
			// a discard's key is never decided, the merge copies it straight back
			// from storage, and the discard silently does nothing while the
			// response reports success - the "deleted" draft resurfaces on the
			// next lazy fetch (GH1 regression, was unconditionally seeded before
			// the refactor).
			if ( ! $is_draft_update ) {
				$decided_draft_keys[ (string) $draft_topic_reply['data_key'] ] = true;
			}
		}

		if ( empty( $existing_draft ) || is_string( $existing_draft ) ) {
			$existing_draft = array();
		}

		if ( $is_draft_update && ! $keep_stored_primary && ! $primary_rejected ) {

			// Set media draft meta key to avoid delete from cron job 'bp_media_delete_orphaned_attachments'.
			if ( isset( $draft_topic_reply['data']['bbp_media'] ) && ! empty( $draft_topic_reply['data']['bbp_media'] ) ) {
				// The list is client JSON; an array here (a crafted request) would
				// fatal json_decode() on PHP 8 (V25).
				$new_media_data = is_string( $draft_topic_reply['data']['bbp_media'] ) ? bboss_sanitize_json_input( $draft_topic_reply['data']['bbp_media'], 'bboss_sanitize_posted_content' ) : ( is_array( $draft_topic_reply['data']['bbp_media'] ) ? $draft_topic_reply['data']['bbp_media'] : array() );

				// REFUSED rather than truncated. The slice this replaces mutated
				// the array that is re-encoded and STORED just below, so entries
				// past the bound were dropped from the draft the member would
				// restore AND left unstamped - which is exactly what
				// bp_media_delete_orphaned_attachments() hard-deletes. The bound
				// was a hard 50 while the media Upload Limit accepts up to 100,
				// so this was reachable from an ordinary admin setting
				// (H4). The refusal is safe here because
				// bb_draft_protect_payload_attachments() has already stamped the
				// member's uploads (BLOCKER-1).
				if ( is_array( $new_media_data ) && bboss_draft_max_attachments_per_type( 'media' ) < count( $new_media_data ) ) {
					// Recorded, not thrown: falling through preserves any sibling
					// update the same beacon carried (GH1). The member's uploads
					// were already protected above (BLOCKER-1), so refusing the
					// primary write here is safe.
					$primary_rejected  = true;
					$primary_rejection = array(
						'message' => __( 'Your draft has too many attachments to save. Please remove some and try again.', 'buddyboss' ),
					);
				}

				if ( ! empty( $new_media_data ) ) {
					foreach ( $new_media_data as $media_key => $new_media_attachment ) {
						// Attachment IDs arrive as client JSON - only the owner may stamp them.
						if ( empty( $new_media_attachment['id'] ) || ! bboss_user_can_manage_draft_attachment( $new_media_attachment['id'], false, $user_id ) ) {
							unset( $new_media_data[ $media_key ] );
							continue;
						}
						// Stamp EVERY owned attachment the entry keeps, not only the
						// ones whose payload lacks the flag. A restored draft sends
						// the stored JSON back with `bb_media_draft` already set, so
						// a flag-gated stamp queues nothing while the replaced-entry
						// unstamp below still fires - the attachment then loses its
						// protection for good and the orphan cron reaps a file the
						// draft still references.
						if ( ! isset( $new_media_attachment['bb_media_draft'] ) ) {
							$new_media_data[ $media_key ]['bb_media_draft'] = 1;
						}

						$stamp_attachment_ids[] = (int) $new_media_attachment['id'];
					}
					$new_media_data = array_values( $new_media_data );
				}

				// Stored raw: the whole handler is unslashed in memory now, and
				// the single row write below applies the one wp_slash() that
				// update_metadata() undoes - so these escapes reach storage
				// verbatim (R2, S5).
				$draft_topic_reply['data']['bbp_media'] = wp_json_encode( $new_media_data );
			}

			// @bbwt-com-start addons-media
			// Set document draft meta key to avoid delete from cron job 'bp_media_delete_orphaned_attachments'.
			if ( isset( $draft_topic_reply['data']['bbp_document'] ) && ! empty( $draft_topic_reply['data']['bbp_document'] ) ) {
				// The list is client JSON; an array here (a crafted request) would
				// fatal json_decode() on PHP 8 (V25).
				$new_document_data = is_string( $draft_topic_reply['data']['bbp_document'] ) ? bboss_sanitize_json_input( $draft_topic_reply['data']['bbp_document'], 'bboss_sanitize_posted_content' ) : ( is_array( $draft_topic_reply['data']['bbp_document'] ) ? $draft_topic_reply['data']['bbp_document'] : array() );

				// REFUSED rather than truncated. The slice this replaces mutated
				// the array that is re-encoded and STORED just below, so entries
				// past the bound were dropped from the draft the member would
				// restore AND left unstamped - which is exactly what
				// bp_media_delete_orphaned_attachments() hard-deletes. The bound
				// was a hard 50 while the media Upload Limit accepts up to 100,
				// so this was reachable from an ordinary admin setting
				// (H4). The refusal is safe here because
				// bb_draft_protect_payload_attachments() has already stamped the
				// member's uploads (BLOCKER-1).
				if ( is_array( $new_document_data ) && bboss_draft_max_attachments_per_type( 'document' ) < count( $new_document_data ) ) {
					// Recorded, not thrown: falling through preserves any sibling
					// update the same beacon carried (GH1). The member's uploads
					// were already protected above (BLOCKER-1), so refusing the
					// primary write here is safe.
					$primary_rejected  = true;
					$primary_rejection = array(
						'message' => __( 'Your draft has too many attachments to save. Please remove some and try again.', 'buddyboss' ),
					);
				}

				if ( ! empty( $new_document_data ) ) {
					foreach ( $new_document_data as $document_key => $new_document_attachment ) {
						// Attachment IDs arrive as client JSON - only the owner may stamp them.
						if ( empty( $new_document_attachment['id'] ) || ! bboss_user_can_manage_draft_attachment( $new_document_attachment['id'], false, $user_id ) ) {
							unset( $new_document_data[ $document_key ] );
							continue;
						}
						// Stamp EVERY owned attachment the entry keeps, not only the
						// ones whose payload lacks the flag. A restored draft sends
						// the stored JSON back with `bb_media_draft` already set, so
						// a flag-gated stamp queues nothing while the replaced-entry
						// unstamp below still fires - the attachment then loses its
						// protection for good and the orphan cron reaps a file the
						// draft still references.
						if ( ! isset( $new_document_attachment['bb_media_draft'] ) ) {
							$new_document_data[ $document_key ]['bb_media_draft'] = 1;
						}

						$stamp_attachment_ids[] = (int) $new_document_attachment['id'];
					}
					$new_document_data = array_values( $new_document_data );
				}

				// Stored raw: the whole handler is unslashed in memory now, and
				// the single row write below applies the one wp_slash() that
				// update_metadata() undoes - so these escapes reach storage
				// verbatim (R2, S5).
				$draft_topic_reply['data']['bbp_document'] = wp_json_encode( $new_document_data );
			}

			// Set video draft meta key to avoid delete from cron job 'bp_media_delete_orphaned_attachments'.
			if ( isset( $draft_topic_reply['data']['bbp_video'] ) && ! empty( $draft_topic_reply['data']['bbp_video'] ) ) {
				// The list is client JSON; an array here (a crafted request) would
				// fatal json_decode() on PHP 8 (V25).
				$new_video_data = is_string( $draft_topic_reply['data']['bbp_video'] ) ? bboss_sanitize_json_input( $draft_topic_reply['data']['bbp_video'], 'bboss_sanitize_posted_content' ) : ( is_array( $draft_topic_reply['data']['bbp_video'] ) ? $draft_topic_reply['data']['bbp_video'] : array() );

				// REFUSED rather than truncated. The slice this replaces mutated
				// the array that is re-encoded and STORED just below, so entries
				// past the bound were dropped from the draft the member would
				// restore AND left unstamped - which is exactly what
				// bp_media_delete_orphaned_attachments() hard-deletes. The bound
				// was a hard 50 while the media Upload Limit accepts up to 100,
				// so this was reachable from an ordinary admin setting
				// (H4). The refusal is safe here because
				// bb_draft_protect_payload_attachments() has already stamped the
				// member's uploads (BLOCKER-1).
				if ( is_array( $new_video_data ) && bboss_draft_max_attachments_per_type( 'video' ) < count( $new_video_data ) ) {
					// Recorded, not thrown: falling through preserves any sibling
					// update the same beacon carried (GH1). The member's uploads
					// were already protected above (BLOCKER-1), so refusing the
					// primary write here is safe.
					$primary_rejected  = true;
					$primary_rejection = array(
						'message' => __( 'Your draft has too many attachments to save. Please remove some and try again.', 'buddyboss' ),
					);
				}

				if ( ! empty( $new_video_data ) ) {
					foreach ( $new_video_data as $video_key => $new_video_attachment ) {
						// Attachment IDs arrive as client JSON - only the owner may stamp them.
						if ( empty( $new_video_attachment['id'] ) || ! bboss_user_can_manage_draft_attachment( $new_video_attachment['id'], false, $user_id ) ) {
							unset( $new_video_data[ $video_key ] );
							continue;
						}
						// Stamp EVERY owned attachment the entry keeps, not only the
						// ones whose payload lacks the flag. A restored draft sends
						// the stored JSON back with `bb_media_draft` already set, so
						// a flag-gated stamp queues nothing while the replaced-entry
						// unstamp below still fires - the attachment then loses its
						// protection for good and the orphan cron reaps a file the
						// draft still references.
						if ( ! isset( $new_video_attachment['bb_media_draft'] ) ) {
							$new_video_data[ $video_key ]['bb_media_draft'] = 1;
						}

						$stamp_attachment_ids[] = (int) $new_video_attachment['id'];
					}
					$new_video_data = array_values( $new_video_data );
				}

				// Stored raw: the whole handler is unslashed in memory now, and
				// the single row write below applies the one wp_slash() that
				// update_metadata() undoes - so these escapes reach storage
				// verbatim (R2, S5).
				$draft_topic_reply['data']['bbp_video'] = wp_json_encode( $new_video_data );
			}
			// @bbwt-com-end addons-media

			// Re-check the cap on the FINAL entry. The check above bounds the
			// work before any per-ID attachment lookup runs, but normalisation
			// after it re-encodes the attachment JSON and adds a bb_media_draft
			// flag per attachment, so the entry about to be stored is wider than
			// the one that was measured. Nothing has been written yet - the
			// stamps are deferred - so rejecting here still leaves storage
			// untouched.
			$draft_entry_size = strlen( maybe_serialize( $draft_topic_reply ) );

			if ( $draft_entry_size > bboss_draft_max_size() ) {
				/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
				do_action( 'bb_draft_cap_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'], $draft_entry_size, 'per_draft' );

				$primary_rejected  = true;
				$primary_rejection = array(
					'message' => __( 'Your draft is too large to save. Please remove some content and try again.', 'buddyboss' ),
				);
			}

			// The primary is written - and therefore DECIDED - only when every
			// cap accepted it. A rejected primary leaves the key undecided, so
			// the merge keeps the stored copy while the sibling merge below still
			// runs (GH1).
			if ( ! $primary_rejected ) {
				$existing_draft[ $draft_topic_reply['data_key'] ]              = $draft_topic_reply;
				$decided_draft_keys[ (string) $draft_topic_reply['data_key'] ] = true;
			}
		}

		// The sibling merge runs whether or not the primary entry was written:
		// the unload beacon carries every key the tab holds, and a kept-stored
		// or over-cap primary must not cost a sibling its last-ever save (GH1).
		if ( $is_draft_update && ! empty( $all_data ) ) {

			// Iterate the member's OWN stored keys, not the raw request. Every
			// branch in this loop is gated on isset( $existing_draft[ $data_key ] )
			// anyway, so intersecting first is behaviour-identical - but it stops
			// an arbitrarily large `all_data` payload from being walked entry by
			// entry, and bounds the work below to the row this member actually
			// holds (H-5).
			$mergeable_data = array_intersect_key( $all_data, $existing_draft );

			// One batched read for every post those keys name, so the per-sibling
			// bb_draft_topic_reply_key_context() calls below resolve from cache
			// instead of issuing a query each. The row is capped by BYTES, not by
			// entry count, so a member holding many small drafts otherwise turned
			// a single autosave into one uncached get_post() per draft (H-5).
			bboss_draft_prime_topic_reply_key_posts( array_keys( $mergeable_data ) );

			foreach ( $mergeable_data as $data_key => $d_data ) {

				// Avoid conflict with current data.
				if ( $draft_topic_reply['data_key'] === $data_key ) {
					continue;
				}

				// Update the all data. The same guardrails apply to this write
				// path as to the primary draft - it may not smuggle content the
				// primary path would strip, cap, or reject.
				if ( isset( $existing_draft[ $data_key ] ) && is_array( $d_data ) ) {

					// Shed document preview text first, as the primary entry
					// does, so neither the size caps below nor the unchanged-entry
					// check compare it - the stored copy never carries it.
					// @bbwt-com-start addons-media
					$d_data = bboss_draft_strip_document_render_fields( array( 'data' => $d_data ) );
					// @bbwt-com-end addons-media
					$d_data = $d_data['data'];

					// Re-authorize per sibling key. The unload beacon replays
					// whatever the tab still holds, so an entry stored while the
					// member could still see its forum may arrive long after that
					// access was revoked (removed from the group, forum made
					// private). Without this the primary path's view/publish gate
					// would apply only to the key being edited, and a sibling
					// draft in a now-unreadable forum would keep taking writes.
					$sibling_context = bboss_draft_topic_reply_key_context( (string) $data_key );

					if ( false === $sibling_context ) {
						continue;
					}

					if (
						! empty( $sibling_context['forum_id'] ) &&
						! bboss_bbp_user_can_view_forum(
							array(
								'user_id'  => $user_id,
								'forum_id' => (int) $sibling_context['forum_id'],
							)
						)
					) {
						continue;
					}

					if ( ! bboss_draft_user_can_save_topic_reply_draft( $sibling_context, $user_id ) ) {
						continue;
					}

					// Same rule as the primary entry above: a sibling that
					// carries nothing must not replace a stored one that
					// carries something. This is the path a pre-existing
					// empty localStorage copy actually arrives on - the
					// unload sync replays every key the tab holds, not just
					// the one being edited (Q12).
					if (
						! bboss_draft_topic_reply_entry_has_payload( array( 'data' => $d_data ) ) &&
						bboss_draft_topic_reply_entry_has_payload( $existing_draft[ $data_key ] )
					) {
						continue;
					}

					// An unchanged entry keeps its stored save timestamp - the
					// unload sync fires on every forum page exit, and restamping
					// would keep every draft eternally "fresh" for expiry.
					if ( isset( $existing_draft[ $data_key ]['data'] ) && maybe_serialize( $existing_draft[ $data_key ]['data'] ) === maybe_serialize( $d_data ) ) {
						continue;
					}

					// A replayed sibling may only replace the version this tab
					// held. Another tab or device may have saved it since.
					if ( isset( $all_base[ $data_key ] ) && ! bboss_draft_base_matches( $existing_draft[ $data_key ], bboss_draft_parse_base( $all_base[ $data_key ] ) ) ) {
						continue;
					}

					$merged_entry         = $existing_draft[ $data_key ];
					$merged_entry['data'] = $d_data;

					// Protect this sibling's uploads BEFORE any cap below can
					// reject it, exactly as the primary entry is at :594. Each cap
					// here `continue`s past the stamping loop further down, so a file
					// referenced ONLY by a freshly-uploaded, over-cap sibling reached
					// no storage AND was never stamped - and
					// bp_media_delete_orphaned_attachments() hard-deleted it while the
					// member was still drafting with it, the exact BLOCKER-1 loss the
					// primary path already guards. Keyed by type so the per-type cap
					// inside matches the checks below (L11).
					$sibling_protect_lists = array();
					foreach ( array(
						'media'    => 'bbp_media',
						// @bbwt-com-start addons-media
						'document' => 'bbp_document',
						'video'    => 'bbp_video',
						// @bbwt-com-end addons-media
					) as $sibling_protect_type => $sibling_list_key ) {
						if ( empty( $merged_entry['data'][ $sibling_list_key ] ) ) {
							$sibling_protect_lists[ $sibling_protect_type ] = array();
							continue;
						}

						$sibling_protect_list = $merged_entry['data'][ $sibling_list_key ];

						$sibling_protect_lists[ $sibling_protect_type ] = is_array( $sibling_protect_list )
							? $sibling_protect_list
							: (array) json_decode( $sibling_protect_list, true );
					}

					bboss_draft_protect_payload_attachments( $sibling_protect_lists, $user_id );

					// Strip data URLs, then judge the RAW width BEFORE the
					// expensive kses pass, mirroring the primary entry's M4
					// ordering (:567-570). bbp_kses_data() on a multi-MB payload
					// is the costly step, and one unload beacon can carry many
					// siblings, so running kses on every sibling before any size
					// check reintroduced the M4 CPU amplification - just scaled by
					// sibling count instead of capped at one entry.
					$merged_entry = bboss_forums_strip_draft_data_urls( $merged_entry );

					if ( strlen( maybe_serialize( $merged_entry ) ) > bboss_draft_max_size() ) {
						// Keep the previously stored entry rather than failing the
						// whole request - the unload sync carries sibling drafts too.
						continue;
					}

					$merged_entry = bboss_forums_sanitize_draft_entry( $merged_entry );

					$merged_entry['_draft_rev'] = bboss_draft_sanitize_rev( $all_rev[ $data_key ] ?? '' );

					if ( strlen( maybe_serialize( $merged_entry ) ) > bboss_draft_max_size() ) {
						// Keep the previously stored entry rather than failing the
						// whole request - the unload sync carries sibling drafts too.
						continue;
					}

					// Bound each attachment type to the same per-type cap the
					// primary entry enforces above (bbp_media/document/video at
					// :704/:759/:814). The byte cap alone does not: a minimal
					// {"id":N} reference is ~15-20 bytes, so a single sibling can
					// carry thousands of IDs and still land under bb_draft_max_size(),
					// then force one uncached get_post() per ID in the ownership
					// loop below. Skip the sibling (keep the stored copy) rather
					// than fail the whole unload-sync request, matching the byte-cap
					// branch just above.
					$sibling_over_cap = false;

					foreach ( array(
						array( 'media', 'bbp_media' ),
						array( 'document', 'bbp_document' ),
						array( 'video', 'bbp_video' ),
					) as $sibling_type_keys ) {
						// Per-type cap, matching the primary entry's type-specific
						// caps above (bbp_media/document/video each read their own
						// upload limit).
						$sibling_type_cap   = bboss_draft_max_attachments_per_type( $sibling_type_keys[0] );
						$sibling_type_count = 0;

						foreach ( $sibling_type_keys as $sibling_type_key ) {
							if ( empty( $merged_entry['data'][ $sibling_type_key ] ) ) {
								continue;
							}

							$sibling_list = $merged_entry['data'][ $sibling_type_key ];

							// Forum drafts carry each list as a JSON string
							// (bbp_*); the activity shape carries a decoded array.
							if ( is_string( $sibling_list ) ) {
								$sibling_list = json_decode( $sibling_list, true );
							}

							if ( is_array( $sibling_list ) ) {
								$sibling_type_count += count( $sibling_list );
							}
						}

						if ( $sibling_type_cap < $sibling_type_count ) {
							$sibling_over_cap = true;
							break;
						}
					}

					if ( $sibling_over_cap ) {
						continue;
					}

					// Drop every attachment reference the member does not own BEFORE
					// the entry is stored - the same per-type ownership filter the
					// primary entry runs (bbp_media/document/video above). Ownership
					// was only consulted here to decide what to STAMP, so a crafted
					// all_data payload stored another member's attachment id (or a
					// fabricated one) verbatim in this member's row. The stored row
					// is what the global reference scan reads, and
					// bb_draft_collect_attachment_ids() applies no ownership filter,
					// so the foreign id pinned that member's stamp against the
					// orphan-stamp sweep for as long as the poisoned draft lived -
					// the L6 pin closed for the activity-shape keys below, reopened
					// through this shape's own sibling write path - and the ids fed
					// the pending-reference ledger, whose overflow makes the sweep
					// abstain network-wide. Runs after the per-type count cap, so a
					// crafted list cannot force unbounded get_post() lookups here.
					foreach ( array(
						'bbp_media',
						// @bbwt-com-start addons-media
						'bbp_document',
						'bbp_video',
						// @bbwt-com-end addons-media
					) as $sibling_owned_key ) {
						if ( empty( $merged_entry['data'][ $sibling_owned_key ] ) ) {
							continue;
						}

						$sibling_owned_list = $merged_entry['data'][ $sibling_owned_key ];
						$sibling_list_json  = is_string( $sibling_owned_list );

						if ( $sibling_list_json ) {
							$sibling_owned_list = json_decode( $sibling_owned_list, true );
						}

						if ( ! is_array( $sibling_owned_list ) ) {
							continue;
						}

						foreach ( $sibling_owned_list as $sibling_owned_index => $sibling_owned_attachment ) {
							if ( empty( $sibling_owned_attachment['id'] ) || ! bboss_user_can_manage_draft_attachment( $sibling_owned_attachment['id'], false, $user_id ) ) {
								unset( $sibling_owned_list[ $sibling_owned_index ] );
							}
						}

						$sibling_owned_list = array_values( $sibling_owned_list );

						// Keep the transport shape the entry arrived in: forum drafts
						// carry each list as a JSON string, and the consumers below and
						// on restore parse it as one.
						$merged_entry['data'][ $sibling_owned_key ] = $sibling_list_json ? wp_json_encode( $sibling_owned_list ) : $sibling_owned_list;
					}

					// This sibling is now part of the row this request writes,
					// so its attachments need the same orphan protection the
					// primary entry gets. The three per-type normalisation
					// loops above only ever see the primary draft, so a file
					// referenced solely by a sibling reached storage unstamped
					// and bp_media_delete_orphaned_attachments() hard-deleted
					// it while the member was still drafting with it. Ownership
					// is re-checked per ID: this list is client JSON, and the
					// stamping loop below writes without further checks
					//.
					foreach ( bboss_draft_collect_attachment_ids( $merged_entry ) as $sibling_attachment_id ) {
						if ( bboss_user_can_manage_draft_attachment( $sibling_attachment_id, false, $user_id ) ) {
							$stamp_attachment_ids[] = (int) $sibling_attachment_id;
						}
					}

					$existing_draft[ $data_key ]     = $merged_entry;
					$decided_draft_keys[ $data_key ] = true;
				}
			}
		}

		// Merge onto a FRESH read of the row instead of writing back the copy
		// taken at the top of this request. Between those two points the handler
		// runs kses over the payload, up to 150 attachment ownership lookups and
		// the trim/budget pass, and a second tab autosaving or discarding a
		// DIFFERENT inner draft commits inside that window. Writing the whole
		// stale array back resurrected drafts the member had just discarded -
		// with their attachment stamps already released, so the orphan cron then
		// reaped the media the restored draft still referenced - and silently
		// reverted the other tab's autosave. Only the keys this request actually
		// decided about are ours to write; every other key belongs to whoever
		// wrote it last (M2).
		$fresh_draft_row = bboss_draft_fresh_value( $user_id, $usermeta_key, true ) ?? '';
		$stored_row_size = strlen( maybe_serialize( $fresh_draft_row ) );

		if ( ! is_array( $fresh_draft_row ) ) {
			$fresh_draft_row = array();
		}

		$merged_draft_row = array();

		// Keys this request never touched come from storage, so a sibling another
		// tab discarded stays discarded and one it updated keeps that update.
		//
		// Every entry in this merged row is UNSLASHED - the storage reads
		// always were, and the boundary normalisation at the top of this
		// handler now unslashes the request entry too - so the whole row is in
		// ONE state and the single wp_slash() at the write below is exactly
		// what update_metadata()'s wp_unslash() undoes. Mixing states here is
		// what stripped a backslash layer from every sibling on every autosave
		// (S5).
		foreach ( $fresh_draft_row as $fresh_key => $fresh_entry ) {
			if ( ! isset( $decided_draft_keys[ $fresh_key ] ) ) {
				$merged_draft_row[ $fresh_key ] = $fresh_entry;
			}
		}

		// Keys this request decided about come from this request - including the
		// primary key's deletion, which is expressed by its absence here.
		foreach ( array_keys( $decided_draft_keys ) as $decided_key ) {
			if ( isset( $existing_draft[ $decided_key ] ) ) {
				$merged_draft_row[ $decided_key ] = $existing_draft[ $decided_key ];
			}
		}

		$existing_draft = $merged_draft_row;

		// Pairs with the cache drop above rather than fixing a known stale read:
		// no caller primes the size memo before this point today, but the trim
		// and the budget below are the first things to consume it, and they must
		// measure the row this request is actually about to write.
		bboss_draft_flush_user_meta_sizes( $user_id );

		// Attachments the user's OTHER draft rows still reference, so a release
		// below does not strip the stamp of a file a live activity/group draft
		// still holds (L7 fan-out). Computed LAZILY - only a release that actually
		// touches attachments needs it, so a text-only autosave (the common case)
		// pays nothing (M2 perf). The other rows are untouched by this handler and
		// the forum row is excluded, so one computation is reused across the sites.
		$cross_row_retained_ids = null;

		if ( empty( $existing_draft ) ) {
			bboss_delete_user_meta( $user_id, $usermeta_key );
			bboss_draft_flush_user_meta_sizes( $user_id );
		} else {
			// The aggregated row itself must respect the per-user draft budget -
			// trim oldest inner drafts first, protecting the one just saved.
			// The ceiling is the budget MINUS the member's other draft rows:
			// letting the forum row fill the whole budget on its own would make
			// every activity draft an eviction candidate on the next save. A
			// single per-draft cap is kept as the floor so a member carrying
			// heavy activity drafts can still save a forum draft at all.
			$draft_sizes       = bboss_draft_get_user_meta_sizes( $user_id );
			$forum_row_bytes   = isset( $draft_sizes['drafts'][ $usermeta_key ] ) ? (int) $draft_sizes['drafts'][ $usermeta_key ] : 0;
			$other_draft_bytes = array_sum( $draft_sizes['drafts'] ) - $forum_row_bytes;
			$forum_row_cap     = max( bboss_draft_max_size(), bboss_draft_user_total_max_size() - $other_draft_bytes );

			// Evict first, refuse only when even that cannot fit: when the
			// member's NON-draft meta leaves less room than the draft cap, trim
			// the row down to that room too, instead of letting the budget
			// below refuse a row that trimming would have made fit (V13).
			$draft_headroom = bboss_draft_user_meta_budget() - max( 0, (int) $draft_sizes['total'] - array_sum( $draft_sizes['drafts'] ) );
			$forum_row_cap  = max( bboss_draft_max_size(), min( $forum_row_cap, $draft_headroom ) );

			$trimmed_row = bboss_forums_trim_draft_row( $existing_draft, $draft_topic_reply['data_key'], $user_id, $forum_row_cap );

			// A page-unload save cannot read its response, so it must not trim
			// other drafts out of the row - they could not be handed back. Refuse
			// instead; the browser keeps every one of these drafts locally and
			// saves them on the next visit (see bb_draft_enforce_user_budget()).
			if ( ! empty( $trimmed_row['evicted'] ) && bboss_draft_is_beacon_request() ) {
				/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
				do_action( 'bb_draft_cap_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'], strlen( maybe_serialize( $existing_draft ) ), 'drafts_over_cap' );

				wp_send_json_error(
					array(
						'message' => __( 'Your draft could not be saved because you have too many saved drafts. Please discard some drafts and try again.', 'buddyboss' ),
					)
				);
			}

			$existing_draft     = $trimmed_row['row'];
			$evicted_draft_keys = $trimmed_row['evicted'];
			// Held back until the row is written - the budget check below can
			// still refuse and abandon it (H4).
			$trimmed_entries = $trimmed_row['entries'];

			// The entries every eviction removed, keyed like
			// $evicted_draft_keys, so the client can keep them in localStorage
			// and an eviction never loses a draft.
			$evicted_drafts = array();
			foreach ( $trimmed_entries as $trimmed_inner_key => $trimmed_entry ) {
				$evicted_drafts[ $usermeta_key . ':' . $trimmed_inner_key ] = $trimmed_entry;
			}

			$forum_row_size = strlen( maybe_serialize( $existing_draft ) );

			// A write that does not grow the row is always allowed: refusing a
			// discard because the USER is over budget would deadlock the very
			// remedy the budget error tells them to perform.
			if ( $forum_row_size > $stored_row_size ) {
				$draft_budget = bboss_draft_enforce_user_budget( $user_id, $usermeta_key, $forum_row_size, bboss_draft_is_beacon_request() ? 'beacon' : 'save' );

				if ( empty( $draft_budget['allowed'] ) ) {
					$budget_reason = ! empty( $draft_budget['reason'] ) ? $draft_budget['reason'] : 'drafts_over_cap';

					/** This action is documented in bboss-templates/bboss-nouveau/includes/activity/ajax.php */
					do_action( 'bb_draft_cap_rejected', $user_id, $usermeta_key . ':' . $draft_topic_reply['data_key'], $forum_row_size, $budget_reason );

					// See the activity handler: when the member's NON-draft stored
					// data is what leaves no room, discarding drafts cannot help,
					// because the eviction loop only ever deletes drafts.
					$budget_message = 'meta_budget' === $budget_reason
						? __( 'Your draft could not be saved. Please copy your text before leaving this page.', 'buddyboss' )
						: __( 'Your draft could not be saved because you have too many saved drafts. Please discard some drafts and try again.', 'buddyboss' );

					wp_send_json_error(
						array(
							'message' => $budget_message,
							// Report ONLY the budget evictions here (F2): those were
							// disposed to storage by bb_draft_enforce_user_budget().
							// The row-trim keys in $evicted_draft_keys were held back
							// and are abandoned on this refusal (the write below never
							// runs), so announcing them would tell the member drafts
							// were removed that are still on the server (H4).
							'evicted_draft_keys' => $draft_budget['evicted'],
							'evicted_drafts'     => bboss_draft_handback( $user_id, $draft_budget['entries'] ),
						)
					);
				}

				$evicted_draft_keys = array_merge( $evicted_draft_keys, $draft_budget['evicted'] );
				$evicted_drafts     = array_merge( $evicted_drafts, $draft_budget['entries'] );
			}

			// Strip the OTHER shape's attachment keys from every entry before
			// storing. This handler validates, caps and ownership-checks only its
			// own bbp_* shape, so foreign media/document/video/feature-image keys
			// would be stored uninspected - and the global reference scan
			// (bb_draft_collect_attachment_ids()) reads BOTH shapes, so a member
			// could pin another member's stamped attachment against cleanup forever
			// by referencing its id from an activity-shape key in a forum draft
			// (L6). The shapes are mutually exclusive, so this only ever drops
			// injected keys; applied to every entry so a sibling write or a
			// pre-existing poisoned row is cleaned in the same pass.
			foreach ( $existing_draft as $entry_key => $entry ) {
				if ( isset( $entry['data'] ) && is_array( $entry['data'] ) ) {
					unset(
						$existing_draft[ $entry_key ]['data']['media'],
						$existing_draft[ $entry_key ]['data']['document'],
						$existing_draft[ $entry_key ]['data']['video'],
						$existing_draft[ $entry_key ]['data']['bb_activity_post_feature_image']
					);
				}
			}

			// Hold the drafts the row trim removed BEFORE the row is written
			// without them, so a fatal or a killed worker between the two
			// steps cannot lose them. A row left unwritten still holds them,
			// which settles their hold ({@see bb_draft_drop_settled_evicted()});
			// the hand-back below holds them again, which only refreshes it.
			if ( ! empty( $trimmed_entries ) ) {
				$trimmed_held = array();

				foreach ( $trimmed_entries as $trimmed_inner_key => $trimmed_entry ) {
					$trimmed_held[ $usermeta_key . ':' . $trimmed_inner_key ] = $trimmed_entry;
				}

				bboss_draft_hold_evicted( $user_id, $trimmed_held );
			}

			// wp_slash(): the row is uniformly unslashed in memory (see the
			// merge above), and update_metadata() unslashes once before
			// storing - this is the single slash that cancels it, so storage
			// receives the row byte-for-byte (S5). The in-memory $existing_draft
			// stays unslashed for the consumers below, which parse its
			// attachment JSON.
			bboss_update_user_meta( $user_id, $usermeta_key, wp_slash( $existing_draft ) );
			bboss_draft_flush_user_meta_sizes( $user_id );

			// The trimmed row is now stored, so the evictions really happened:
			// announce them. Their attachment stamps are deliberately KEPT - the
			// entries are handed back to the browser and still reference those
			// files, and the orphan-stamp sweep releases a stamp only once nothing
			// stored references it and it is past retention.
			bboss_draft_mark_evicted_attachments( $trimmed_entries, $user_id );

			foreach ( array_keys( $trimmed_entries ) as $trimmed_inner_key ) {
				/** This action is documented in bboss-core/bboss-core-drafts.php */
				do_action( 'bb_draft_evicted', (int) $user_id, 'bb_user_topic_reply_draft:' . $trimmed_inner_key, 'aggregate_cap' );
			}
		}

		// The replaced entries' attachment stamps are deliberately NOT released,
		// for the primary or any sibling. A replace is not proof the file is
		// unused: a second tab or device still drafting with it saves a list
		// without it, and releasing the stamp let the orphan cron delete a photo
		// that tab still showed. Stamps no draft references are released by the
		// orphan-stamp sweep after retention, as in 3.6.1.
		//
		// A DISCARD is different: the member removed the draft on purpose, so
		// its attachments are released for the orphan cron, minus anything the
		// written row or another draft row still references.
		if ( ! $is_draft_update && ! $primary_rejected && ! empty( $unstamp_draft_entry ) ) {
			if ( null === $cross_row_retained_ids && bboss_draft_collect_attachment_ids( $unstamp_draft_entry ) ) {
				$cross_row_retained_ids = bboss_draft_collect_other_row_referenced_ids( $user_id, $usermeta_key );
			}
			bboss_draft_release_replaced_attachments( $unstamp_draft_entry, array(), $user_id, $existing_draft, (array) $cross_row_retained_ids );
		}

		// Re-stamp only attachments a SURVIVING entry of the written row still
		// references. update_post_meta() is idempotent, so this keeps a kept
		// attachment protected across every autosave - but $stamp_attachment_ids
		// also holds the attachments of freshly-merged SIBLINGS, and the budget
		// trim above can evict a sibling (its _draft_saved_at is the old stored
		// value, so it sorts "oldest" even while being edited, and only the
		// primary key is protected from eviction). The eviction-release loop
		// correctly dropped that evicted sibling's stamp; without this filter the
		// re-stamp would re-apply it, permanently protecting an attachment nothing
		// stored references so bp_media_delete_orphaned_attachments() could never
		// reclaim it. Reachable by ordinary heavy forum users hitting their draft
		// budget, not a crafted payload.
		$surviving_stamp_ids = array();
		foreach ( $existing_draft as $surviving_entry ) {
			foreach ( bboss_draft_collect_attachment_ids( $surviving_entry ) as $surviving_id ) {
				$surviving_stamp_ids[ (int) $surviving_id ] = true;
			}
		}

		// Re-stamp EVERYTHING the stored row references, not only what THIS
		// request's payload happened to carry.
		//
		// The merged row above keeps entries for keys this request never decided
		// about, copied from the fresh read. Their attachments are referenced by a
		// live stored draft, but they are absent from $stamp_attachment_ids - so
		// filtering by that list left them unstamped whenever anything had
		// released their stamp meanwhile (a concurrent discard of the same key
		// that this merge then resurrected). The row then referenced a file with
		// no bb_media_draft, and bp_media_delete_orphaned_attachments() deleted
		// it within 6h from a draft the member never discarded.
		//
		// Iterating the surviving set makes "everything the stored row references
		// is stamped" an invariant of every write. Evicted entries were unset from
		// $existing_draft before the set was built, so they are correctly absent
		// and stay unstamped.
		$restamp_attachment_ids = array_keys( $surviving_stamp_ids );

		if ( ! empty( $restamp_attachment_ids ) && function_exists( '_prime_post_caches' ) ) {
			// One batched read: the ownership check below calls get_post() per id
			// and update_post_meta() reads the existing value, so without this the
			// loop is a query per referenced attachment on every autosave.
			_prime_post_caches( $restamp_attachment_ids, false, true );
		}

		foreach ( $restamp_attachment_ids as $restamp_attachment_id ) {
			// Kept deliberately: the merged row is reachable from client JSON, so
			// a crafted sibling entry could name another member's attachment. The
			// stamp must never be applied on that basis.
			if ( bboss_user_can_manage_draft_attachment( $restamp_attachment_id, false, $user_id ) ) {
				update_post_meta( $restamp_attachment_id, 'bb_media_draft', '1' );
			}
		}

		// Keyed on what the row KEEPS, never on whether a stamp transitioned -
		// a restored draft echoes bb_media_draft back already set, so a
		// transition-gated invalidation leaves the cache stale (F7).
		$reference_added = ! empty( $restamp_attachment_ids );

		// A re-stamped sibling is a reference the orphan-stamp sweep's cached
		// referenced-set must not miss (H3) - see the matching drop in
		// activity/ajax.php. Drop the cache AND bump the token so a sweep whose
		// in-flight scan already passed this draft cannot commit a set missing
		// this reference (L4 TOCTOU).
		// $surviving_stamp_ids is built above from the row this request just
		// wrote, so it IS every attachment the stored draft keeps - the key the
		// invalidation must use (F7). Handing it over lets the helper skip the
		// token bump when the cached set already covers all of them, so an
		// ordinary autosave of an unchanged attachment list no longer aborts a
		// running sweep (H-4).
		if ( $reference_added ) {
			bboss_draft_invalidate_referenced_cache( array_keys( $surviving_stamp_ids ) );
		}

		// A kept stored primary answers with the STORED entry, never the empty
		// payload - so the response cannot re-seed the empty copy the request
		// came from (Q12). Preferring the just-written row lets a newer copy
		// another tab saved meanwhile win; the guard-time capture is the
		// fallback for a row a concurrent discard emptied.
		if ( $keep_stored_primary ) {
			$draft_topic_reply = isset( $existing_draft[ $kept_primary_key ] ) ? $existing_draft[ $kept_primary_key ] : $kept_primary_entry;
		}

		// Emitted only AFTER the sibling merge and the row write, so a rejected
		// primary reports its cap error while every sibling the same beacon
		// carried has already been saved (GH1). By this point the row IS written,
		// so any row-trim / budget evictions accumulated in $evicted_draft_keys
		// are real and must ride along - otherwise the member is told the save
		// failed but never learns their oldest drafts were removed (F2).
		if ( $primary_rejected ) {
			if ( ! empty( $evicted_draft_keys ) ) {
				$primary_rejection['evicted_draft_keys'] = $evicted_draft_keys;
			}
			$primary_rejection['evicted_drafts'] = bboss_draft_handback( $user_id, isset( $evicted_drafts ) ? $evicted_drafts : array() );
			wp_send_json_error( $primary_rejection );
		}
	}

	wp_send_json_success(
		array(
			'draft_activity'     => $draft_topic_reply,
			'evicted_draft_keys' => isset( $evicted_draft_keys ) ? $evicted_draft_keys : array(),
			'evicted_drafts'     => bboss_draft_handback( $user_id, isset( $evicted_drafts ) ? $evicted_drafts : array() ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_post_topic_reply_draft' ) && ! function_exists( 'bb_post_topic_reply_draft' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_post_topic_reply_draft()}.
	 *
	 * @deprecated Use bboss_post_topic_reply_draft() instead.
	 */
	function bb_post_topic_reply_draft() {
		return bboss_post_topic_reply_draft();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch the logged-in member's stored topic/reply drafts.
 *
 * Used by the forum composer's lazy restore: the aggregated draft row is no
 * longer echoed into forum page HTML, so the JS requests it once through
 * this endpoint before initializing the topic/reply forms.
 *
 * @since BuddyBoss 3.7.1
 */
function bboss_get_topic_reply_drafts() {
	if ( ! is_user_logged_in() || empty( $_POST['_wpnonce_post_topic_reply_draft'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce_post_topic_reply_draft'] ) ), 'post_topic_reply_draft_data' ) ) {
		wp_send_json_error();
	}

	$draft_data = bboss_get_user_meta( bboss_loggedin_user_id(), 'bb_user_topic_reply_draft', true );
	$drafts     = array();

	// The page sends the key prefixes its forms can use (draft_discussion_{forum},
	// draft_reply_{topic}). Only those drafts are returned, not the member's
	// whole forum draft row on every forum page (V14). Without prefixes - an
	// older page - every draft is returned as before.
	$prefixes = array();
	if ( ! empty( $_POST['prefixes'] ) ) {
		foreach ( array_slice( explode( ',', sanitize_text_field( wp_unslash( $_POST['prefixes'] ) ) ), 0, 20 ) as $prefix ) {
			$prefix = trim( $prefix );
			if ( preg_match( '/^draft_(discussion|reply|topic)(_\d+)?$/', $prefix ) ) {
				$prefixes[] = $prefix;
			}
		}
	}

	if ( ! empty( $draft_data ) && is_array( $draft_data ) ) {
		foreach ( $draft_data as $data ) {
			if ( ! isset( $data['data_key'] ) ) {
				continue;
			}

			if ( ! empty( $prefixes ) ) {
				$wanted = false;
				foreach ( $prefixes as $prefix ) {
					if ( $prefix === (string) $data['data_key'] || 0 === strpos( (string) $data['data_key'], $prefix . '_' ) ) {
						$wanted = true;
						break;
					}
				}
				if ( ! $wanted ) {
					continue;
				}
			}

			// An entry with no text and no attachment has nothing to restore.
			// Handing it back applies the "Draft" indicator over an empty
			// composer, which is what members reported (Q12).
			if ( ! bboss_draft_topic_reply_entry_has_payload( $data ) ) {
				continue;
			}

			$drafts[ $data['data_key'] ] = $data;
		}
	}

	$owed = bboss_draft_handback( bboss_loggedin_user_id() );

	// Held forum drafts of this page's forms that still wait in the overflow
	// are handed back with the rest, so a form here never saves over one
	// (F-03). Only those: all of them at once is the size the hold's cap
	// keeps out of a response.
	if ( ! empty( $prefixes ) ) {
		$owed = array_merge(
			$owed,
			bboss_draft_promote_evicted(
				bboss_loggedin_user_id(),
				function ( $key ) use ( $prefixes ) {
					if ( 0 !== strpos( $key, 'bb_user_topic_reply_draft:' ) ) {
						return false;
					}

					$inner_key = substr( $key, strlen( 'bb_user_topic_reply_draft:' ) );

					foreach ( $prefixes as $prefix ) {
						if ( $prefix === $inner_key || 0 === strpos( $inner_key, $prefix . '_' ) ) {
							return true;
						}
					}

					return false;
				}
			)
		);
	}

	// Evicted forum drafts whose hand-back never reached the browser are
	// restored like stored ones, within the same prefixes (V06).
	foreach ( $owed as $owed_key => $owed_entry ) {
		$owed_parts = explode( ':', (string) $owed_key, 2 );

		if ( 2 !== count( $owed_parts ) || 'bb_user_topic_reply_draft' !== $owed_parts[0] || isset( $drafts[ $owed_parts[1] ] ) || ! is_array( $owed_entry ) || ! bboss_draft_topic_reply_entry_has_payload( $owed_entry ) ) {
			continue;
		}

		$owed_wanted = empty( $prefixes );
		foreach ( $prefixes as $prefix ) {
			if ( $prefix === $owed_parts[1] || 0 === strpos( $owed_parts[1], $prefix . '_' ) ) {
				$owed_wanted = true;
				break;
			}
		}

		if ( $owed_wanted ) {
			$drafts[ $owed_parts[1] ] = $owed_entry;
		}
	}

	wp_send_json_success(
		array(
			'drafts'         => $drafts,
			// Evictions whose hand-back never reached this browser.
			'evicted_drafts' => $owed,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_topic_reply_drafts' ) && ! function_exists( 'bb_get_topic_reply_drafts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_topic_reply_drafts()}.
	 *
	 * @deprecated Use bboss_get_topic_reply_drafts() instead.
	 */
	function bb_get_topic_reply_drafts() {
		return bboss_get_topic_reply_drafts();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function add pop up for single page forum content.
 *
 * @since BuddyBoss 2.2.1
 */
function bboss_forum_add_content_popup() {
	global $template_forum_ids;

	if ( empty( $template_forum_ids ) ) {
		return;
	}

	$template_forum_ids = array_unique( $template_forum_ids );

	// Output the extracted IDs.
	foreach ( $template_forum_ids as $forum_id ) {
	?>
		<!-- Forum description popup -->
		<div class="bb-action-popup" id="single-forum-description-popup-<?php echo esc_attr( $forum_id ); ?>" style="display: none">
			<transition name="modal">
				<div class="modal-mask bb-white bbm-model-wrap">
					<div class="modal-wrapper">
						<div class="modal-container">
							<header class="bb-model-header">
								<h4><span class="target_name"><?php echo esc_html__( 'Forum Description', 'buddyboss' ); ?></span></h4>
								<a class="bb-close-action-popup bb-model-close-button" href="#" aria-label="<?php esc_attr_e( 'Close', 'buddyboss' ); ?>">
									<span class="bb-icon-l bb-icon-times"></span>
								</a>
							</header>
							<div class="bb-action-popup-content">
								<?php echo wp_kses_post( bboss_bbp_get_forum_content( $forum_id ) ) ; ?>
							</div>
						</div>
					</div>
				</div>
			</transition>
		</div> <!-- .bb-action-popup -->
	<?php
	}

	unset( $template_forum_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forum_add_content_popup' ) && ! function_exists( 'bb_forum_add_content_popup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forum_add_content_popup()}.
	 *
	 * @deprecated Use bboss_forum_add_content_popup() instead.
	 */
	function bb_forum_add_content_popup() {
		return bboss_forum_add_content_popup();
	}
}
// @bbwt-com-end compat-layer


/**
 * Save link preview data into topic/reply meta key "_link_preview_data"
 *
 * @since BuddyBoss 2.3.60
 *
 * @param int $post_id Discussion/Reply id.
 */
function bboss_forums_save_link_preview_data( $post_id ) {

	$link_preview_data = array();

	if (
		empty( $_POST['action'] ) || //phpcs:ignore WordPress.Security.NonceVerification.Missing
		! in_array(
			sanitize_text_field( wp_unslash( $_POST['action'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			array(
				'bbp-new-topic',
				'bbp-new-reply',
				'reply',
				'bbp-edit-topic',
				'bbp-edit-reply',
			),
			true
		)
	) {
		return false;
	}

	if ( ! empty( $_POST['link_preview_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bbp_new_topic / bbp_new_reply / bbp_edit_topic / bbp_edit_reply; the topic and reply handlers verify the nonce before firing them.
		$link_preview_data = (array) bboss_sanitize_json_input( wp_unslash( $_POST['link_preview_data'] ), 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- JSON string, unslashed with wp_unslash() and decoded by bb_sanitize_json_input(), which removes control characters from every value (bb_sanitize_posted_content()); every key read below is validated individually (filter_var() URL/boolean, sanitize_text_field()). Runs on bbp_new_topic / bbp_new_reply / bbp_edit_topic / bbp_edit_reply; the topic and reply handlers verify the nonce before firing them.
	} else {

		// Allow Link preview related keys.
		$allowed_keys = array(
			'link_url',
			'link_embed',
			'link_title',
			'link_description',
			'link_image',
			'link_image_index_save'
		);

		// Filter the $_POST array to only include allowed keys.
		$link_preview_data = array_filter( map_deep( $_POST, 'bboss_sanitize_posted_content' ), function( $key ) use ( $allowed_keys ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- runs on bbp_new_topic / bbp_new_reply / bbp_edit_topic / bbp_edit_reply; the topic and reply handlers verify the nonce before firing them.
			return in_array( $key, $allowed_keys );
		}, ARRAY_FILTER_USE_KEY );
	}

	$link_url = '';
	if ( ! empty( $link_preview_data['link_url'] ) ) {
		$parsed_url = wp_parse_url( $link_preview_data['link_url'] );
		if ( ! $parsed_url || empty( $parsed_url['host'] ) ) {
			$link_url = 'http://' . $link_preview_data['link_url'];
		} else {
			$link_url = $link_preview_data['link_url'];
		}
	}

	$link_url   = ! empty( $link_url ) ? filter_var( $link_url, FILTER_VALIDATE_URL ) : '';
	$link_embed = isset( $link_preview_data['link_embed'] ) ? filter_var( $link_preview_data['link_embed'], FILTER_VALIDATE_BOOLEAN ) : false;

	// Check if link url is set or not.
	if ( empty( $link_url ) ) {
		if ( false === $link_embed ) {
			update_post_meta( $post_id, '_link_embed', '0' );

			// This will remove the preview data if the activity don't have anymore link in content.
			update_post_meta( $post_id, '_link_preview_data', '' );
		}

		return;
	}

	$link_title       = ! empty( $link_preview_data['link_title'] ) ? sanitize_text_field( wp_unslash( $link_preview_data['link_title'] ) ) : '';
	$link_description = ! empty( $link_preview_data['link_description'] ) ? sanitize_text_field( wp_unslash( $link_preview_data['link_description'] ) ) : '';
	$link_image       = ! empty( $link_preview_data['link_image'] ) ? filter_var( $link_preview_data['link_image'], FILTER_VALIDATE_URL ) : '';

	// Check if link embed was used.
	if ( true === $link_embed && ! empty( $link_url ) ) {
		update_post_meta( $post_id, '_link_embed', $link_url );
		update_post_meta( $post_id, '_link_preview_data', '' );

		return;
	} else {
		update_post_meta( $post_id, '_link_embed', '0' );
	}

	$preview_data['url'] = $link_url;

	if ( ! empty( $link_image ) ) {
		$attachment_id = bboss_bb_media_sideload_attachment( $link_image );
		if ( $attachment_id ) {
			$preview_data['attachment_id'] = $attachment_id;
		} else {
			// store non downloadable urls as it is in preview data.
			$preview_data['image_url'] = $link_image;
		}
	}

	$preview_data['link_image_index_save'] = isset( $link_preview_data['link_image_index_save'] ) ? sanitize_text_field( $link_preview_data['link_image_index_save'] ) : '';

	if ( ! empty( $link_title ) ) {
		$link_title            = wp_kses_post( $link_title );
		$preview_data['title'] = $link_title;
	}

	if ( ! empty( $link_description ) ) {
		$link_description            = wp_kses_post( $link_description );
		$preview_data['description'] = $link_description;
	}

	update_post_meta( $post_id, '_link_preview_data', $preview_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_save_link_preview_data' ) && ! function_exists( 'bb_forums_save_link_preview_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_save_link_preview_data()}.
	 *
	 * @deprecated Use bboss_forums_save_link_preview_data() instead.
	 */
	function bb_forums_save_link_preview_data( $post_id ) {
		return bboss_forums_save_link_preview_data( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Send forum subscription notifications when scheduled topics are published.
 *
 * This function hooks into WordPress's transition_post_status to detect when
 * a scheduled discussion (topic) transitions from 'future' to 'publish' status,
 * and sends notifications to subscribed forum users.
 *
 * @since BuddyBoss 2.16.0
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Old post status.
 * @param WP_Post $post       Post object.
 *
 * @return void
 */
function bboss_forums_notify_on_scheduled_topic_publish( $new_status, $old_status, $post ) {
	// Only process topics transitioning from 'future' to 'publish'.
	if ( 'publish' !== $new_status || 'future' !== $old_status ) {
		return;
	}

	// Only process topic post type.
	if ( ! function_exists( 'bboss_bbp_get_topic_post_type' ) || bboss_bbp_get_topic_post_type() !== $post->post_type ) {
		return;
	}

	// Get forum ID.
	$topic_id = $post->ID;
	$forum_id = bboss_bbp_get_topic_forum_id( $topic_id );

	if ( empty( $forum_id ) ) {
		return;
	}

	// Check if notification was already sent (prevent duplicates).
	$notification_sent = get_post_meta( $topic_id, '_bbp_scheduled_notification_sent', true );
	if ( ! empty( $notification_sent ) ) {
		return;
	}

	// Get topic author data.
	$author_id      = bboss_bbp_get_topic_author_id( $topic_id );
	$anonymous_data = false;

	// Send notification to forum subscribers.
	if ( function_exists( 'bboss_bbp_notify_forum_subscribers' ) ) {
		bboss_bbp_notify_forum_subscribers( $topic_id, $forum_id, $anonymous_data, $author_id );
		// Mark as sent to prevent duplicates.
		update_post_meta( $topic_id, '_bbp_scheduled_notification_sent', true );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_notify_on_scheduled_topic_publish' ) && ! function_exists( 'bb_forums_notify_on_scheduled_topic_publish' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_notify_on_scheduled_topic_publish()}.
	 *
	 * @deprecated Use bboss_forums_notify_on_scheduled_topic_publish() instead.
	 */
	function bb_forums_notify_on_scheduled_topic_publish( $new_status, $old_status, $post ) {
		return bboss_forums_notify_on_scheduled_topic_publish( $new_status, $old_status, $post );
	}
}
// @bbwt-com-end compat-layer

add_action( 'transition_post_status', 'bb_forums_notify_on_scheduled_topic_publish', 10, 3 );

/**
 * Send topic subscription notifications when scheduled replies are published.
 *
 * This function hooks into WordPress's transition_post_status to detect when
 * a scheduled reply transitions from 'future' to 'publish' status,
 * and sends notifications to subscribed topic users.
 *
 * @since BuddyBoss 2.16.0
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Old post status.
 * @param WP_Post $post       Post object.
 *
 * @return void
 */
function bboss_forums_notify_on_scheduled_reply_publish( $new_status, $old_status, $post ) {
	// Only process replies transitioning from 'future' to 'publish'.
	if ( 'publish' !== $new_status || 'future' !== $old_status ) {
		return;
	}

	// Only process reply post type.
	if ( ! function_exists( 'bboss_bbp_get_reply_post_type' ) || bboss_bbp_get_reply_post_type() !== $post->post_type ) {
		return;
	}

	// Get topic ID.
	$reply_id = $post->ID;
	$topic_id = bboss_bbp_get_reply_topic_id( $reply_id );

	if ( empty( $topic_id ) ) {
		return;
	}

	// Get forum ID.
	$forum_id = bboss_bbp_get_topic_forum_id( $topic_id );

	// Check if notification was already sent (prevent duplicates).
	$notification_sent = get_post_meta( $reply_id, '_bbp_scheduled_notification_sent', true );
	if ( ! empty( $notification_sent ) ) {
		return;
	}

	// Get reply author data.
	$author_id      = bboss_bbp_get_reply_author_id( $reply_id );
	$anonymous_data = false;

	// Send notification to topic subscribers.
	if ( function_exists( 'bboss_bbp_notify_topic_subscribers' ) ) {
		bboss_bbp_notify_topic_subscribers( $reply_id, $topic_id, $forum_id, $anonymous_data, $author_id );
		// Mark as sent to prevent duplicates.
		update_post_meta( $reply_id, '_bbp_scheduled_notification_sent', true );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_notify_on_scheduled_reply_publish' ) && ! function_exists( 'bb_forums_notify_on_scheduled_reply_publish' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_notify_on_scheduled_reply_publish()}.
	 *
	 * @deprecated Use bboss_forums_notify_on_scheduled_reply_publish() instead.
	 */
	function bb_forums_notify_on_scheduled_reply_publish( $new_status, $old_status, $post ) {
		return bboss_forums_notify_on_scheduled_reply_publish( $new_status, $old_status, $post );
	}
}
// @bbwt-com-end compat-layer

add_action( 'transition_post_status', 'bb_forums_notify_on_scheduled_reply_publish', 10, 3 );
