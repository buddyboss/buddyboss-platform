<?php
/**
 * Groups: Single group "Manage > Details" screen handler
 *
 * @package BuddyBoss\Groups\Screens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the display of a group's admin/edit-details page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_groups_screen_group_admin_edit_details() {

	if ( 'edit-details' != bboss_get_group_current_admin_tab() ) {
		return false;
	}

	if ( bboss_is_item_admin() ) {

		$bp = bboss();

		// If the edit form has been submitted, save the edited details.
		if ( isset( $_POST['save'] ) ) {
			// Check the nonce.
			if ( ! check_admin_referer( 'groups_edit_group_details' ) ) {
				return false;
			}

			$group_notify_members = isset( $_POST['group-notify-members'] ) ? (int) $_POST['group-notify-members'] : 0;

			// Name and description are required and may not be empty.
			if ( empty( $_POST['group-name'] ) ) {
				bboss_core_add_message( __( 'Groups must have a name and a description. Please try again.', 'buddyboss' ), 'error' );
			} elseif ( ! bboss_groups_edit_base_group_details(
				array(
					'group_id'       => isset( $_POST['group-id'] ) ? (int) $_POST['group-id'] : 0,
					'name'           => bboss_sanitize_posted_content( $_POST['group-name'] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- group name, filtered by wp_filter_kses() on groups_group_name_before_save, which expects slashed data.
					'slug'           => null, // @TODO: Add to settings pane? If yes, editable by site admin only, or allow group admins to do this?
					'description'    => isset( $_POST['group-desc'] ) ? bboss_sanitize_posted_content( $_POST['group-desc'] ) : null, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- group description, filtered by bp_groups_filter_kses() on groups_group_description_before_save.
					'notify_members' => $group_notify_members,
					'parent_id'      => isset( $_POST['parent-id'] ) ? (int) $_POST['parent-id'] : 0
				)
			) ) {
				bboss_core_add_message( __( 'There was an error updating group details. Please try again.', 'buddyboss' ), 'error' );
			} else {
				bboss_core_add_message( __( 'Group details were successfully updated.', 'buddyboss' ) );
			}

			/**
			 * Fires before the redirect if a group details has been edited and saved.
			 *
			 * @since BuddyPress 1.0.0
			 *
			 * @param int $id ID of the group that was edited.
			 */
			do_action( 'groups_group_details_edited', $bp->groups->current_group->id );

			bboss_core_redirect( bboss_get_group_permalink( bboss_groups_get_current_group() ) . 'admin/edit-details/' );
		}

		/**
		 * Fires before the loading of the group admin/edit-details page template.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param int $id ID of the group that is being displayed.
		 */
		do_action( 'groups_screen_group_admin_edit_details', $bp->groups->current_group->id );

		/**
		 * Filters the template to load for a group's admin/edit-details page.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param string $value Path to a group's admin/edit-details template.
		 */
		bboss_core_load_template( apply_filters( 'groups_template_group_admin', 'groups/single/home' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_screen_group_admin_edit_details' ) && ! function_exists( 'groups_screen_group_admin_edit_details' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_screen_group_admin_edit_details()}.
	 *
	 * @deprecated Use bboss_groups_screen_group_admin_edit_details() instead.
	 */
	function groups_screen_group_admin_edit_details() {
		return bboss_groups_screen_group_admin_edit_details();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_screens', 'groups_screen_group_admin_edit_details' );
