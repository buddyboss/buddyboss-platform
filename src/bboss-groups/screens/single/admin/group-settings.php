<?php
/**
 * Groups: Single group "Manage > Settings" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the display of a group's admin/group-settings page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_groups_screen_group_admin_settings() {

	if ( 'group-settings' != bboss_get_group_current_admin_tab() ) {
		return false;
	}

	if ( ! bboss_is_item_admin() ) {
		return false;
	}

	$bp = bboss();

	// If the edit form has been submitted, save the edited details.
	if ( isset( $_POST['save'] ) ) {
		$enable_forum = ( isset( $_POST['group-show-forum'] ) ) ? 1 : 0;
		$parent_id    = ( isset( $_POST['bp-groups-parent'] ) ) ? sanitize_text_field( wp_unslash( $_POST['bp-groups-parent'] ) ) : 0;

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_status = apply_filters( 'groups_allowed_status', array( 'public', 'private', 'hidden' ) );
		$status         = ( isset( $_POST['group-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-status'] ) ),(array) $allowed_status ) ) ? sanitize_text_field( wp_unslash( $_POST['group-status'] ) ) : 'public';

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_invite_status = bboss_groups_get_settings_status( 'invite' );
		$invite_status         = isset( $_POST['group-invite-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-invite-status'] ) ),(array) $allowed_invite_status ) ? sanitize_text_field( wp_unslash( $_POST['group-invite-status'] ) ) : bboss_groups_settings_default_fallback( 'invite', current( $allowed_invite_status ) );

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_activity_feed_status = bboss_groups_get_settings_status( 'activity_feed' );
		$activity_feed_status         = isset( $_POST['group-activity-feed-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-activity-feed-status'] ) ),(array) $allowed_activity_feed_status ) ? sanitize_text_field( wp_unslash( $_POST['group-activity-feed-status'] ) ) : bboss_groups_settings_default_fallback( 'activity_feed', current( $allowed_activity_feed_status ) );

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_media_status = bboss_groups_get_settings_status( 'media' );
		$media_status         = isset( $_POST['group-media-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-media-status'] ) ),(array) $allowed_media_status ) ? sanitize_text_field( wp_unslash( $_POST['group-media-status'] ) ) : bboss_groups_settings_default_fallback( 'media', current( $allowed_media_status ) );

		$document_status = false;
		$video_status     = false;
		// @bbwt-com-start addons-media
		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_document_status = bboss_groups_get_settings_status( 'document' );
		$document_status         = isset( $_POST['group-document-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-document-status'] ) ),(array) $allowed_document_status ) ? sanitize_text_field( wp_unslash( $_POST['group-document-status'] ) ) : bboss_groups_settings_default_fallback( 'document', current( $allowed_document_status ) );

		// The Documents and Videos fields are not shown while the component is unavailable
		// (e.g. BuddyBoss Add-ons is inactive). Keep the stored value instead of resetting it.
		if ( ! isset( $_POST['group-document-status'] ) ) {
			$document_status = false;
		}

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_video_status    = bboss_groups_get_settings_status( 'video' );
		$post_group_video_status = bboss_filter_input_string( INPUT_POST, 'group-video-status' );
		$video_status            = ! empty( $post_group_video_status ) && in_array( $post_group_video_status, (array) $allowed_video_status, true ) ? $post_group_video_status : bboss_groups_settings_default_fallback( 'video', current( $allowed_video_status ) );
		if ( empty( $post_group_video_status ) ) {
			$video_status = false;
		}
		// @bbwt-com-end addons-media

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_album_status = bboss_groups_get_settings_status( 'album' );
		$album_status         = isset( $_POST['group-album-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-album-status'] ) ),(array) $allowed_album_status ) ? sanitize_text_field( wp_unslash( $_POST['group-album-status'] ) ) : bboss_groups_settings_default_fallback( 'album', current( $allowed_album_status ) );

		// Checked against a whitelist for security.
		/** This filter is documented in bboss-groups/bboss-groups-admin.php */
		$allowed_message_status = bboss_groups_get_settings_status( 'message' );
		$message_status         = isset( $_POST['group-message-status'] ) && in_array( sanitize_text_field( wp_unslash( $_POST['group-message-status'] ) ),(array) $allowed_message_status ) ? sanitize_text_field( wp_unslash( $_POST['group-message-status'] ) ) : bboss_groups_settings_default_fallback( 'message', current( $allowed_message_status ) );


		// Check the nonce.
		if ( ! check_admin_referer( 'groups_edit_group_settings' ) ) {
			return false;
		}

		/*
		 * Save group types.
		 *
		 * Ensure we keep types that have 'show_in_create_screen' set to false.
		 */
		$current_types = bboss_groups_get_group_type( bboss_get_current_group_id(), false );
		$current_types = array_intersect( bboss_groups_get_group_types( array( 'show_in_create_screen' => false ) ), (array) $current_types );
		if ( isset( $_POST['group-types'] ) ) {
			$current_types = array_merge( $current_types, map_deep( wp_unslash( $_POST['group-types'] ), 'sanitize_text_field' ) );

			// Set group types.
			bboss_groups_set_group_type( bboss_get_current_group_id(), $current_types );

			// Group types disabled, so this means we want to wipe out all group types.
		} elseif ( false === bboss_disable_group_type_creation() ) {
			/*
			 * Passing a blank string will wipe out all types for the group.
			 *
			 * Ensure we keep types that have 'show_in_create_screen' set to false.
			 */
			$current_types = empty( $current_types ) ? '' : $current_types;

			// Set group types.
			bboss_groups_set_group_type( bboss_get_current_group_id(), $current_types );
		}

		if ( ! bboss_groups_edit_group_settings( isset( $_POST['group-id'] ) ? (int) $_POST['group-id'] : 0, $enable_forum, $status, $invite_status, $activity_feed_status, $parent_id, $media_status, $document_status, $video_status, $album_status, $message_status ) ) {
			bboss_core_add_message( __( 'There was an error updating group settings. Please try again.', 'buddyboss' ), 'error' );
		} else {
			bboss_core_add_message( __( 'Group settings were successfully updated.', 'buddyboss' ) );
		}

		/**
		 * Fires before the redirect if a group settings has been edited and saved.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param int $id ID of the group that was edited.
		 */
		do_action( 'groups_group_settings_edited', $bp->groups->current_group->id );

		bboss_core_redirect( bboss_get_group_permalink( bboss_groups_get_current_group() ) . 'admin/group-settings/' );
	}

	/**
	 * Fires before the loading of the group admin/group-settings page template.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $id ID of the group that is being displayed.
	 */
	do_action( 'groups_screen_group_admin_settings', $bp->groups->current_group->id );

	/**
	 * Filters the template to load for a group's admin/group-settings page.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Path to a group's admin/group-settings template.
	 */
	bboss_core_load_template( apply_filters( 'groups_template_group_admin_settings', 'groups/single/home' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_screen_group_admin_settings' ) && ! function_exists( 'groups_screen_group_admin_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_screen_group_admin_settings()}.
	 *
	 * @deprecated Use bboss_groups_screen_group_admin_settings() instead.
	 */
	function groups_screen_group_admin_settings() {
		return bboss_groups_screen_group_admin_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_screens', 'groups_screen_group_admin_settings' );
