<?php
/**
 * Activity: Post action
 *
 * @package BuddyBoss\Activity\Actions
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Post user/group activity update.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool False on failure.
 */
function bboss_activity_action_post_update() {
	// Do not proceed if user is not logged in, not viewing activity, or not posting.
	if ( ! is_user_logged_in() || ! bboss_is_activity_component() || ! bboss_is_current_action( 'post' ) ) {
		return false;
	}

	// Check the nonce.
	check_admin_referer( 'post_update', '_wpnonce_post_update' );

	/**
	 * Filters the content provided in the activity input field.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Activity message being posted.
	 */
	$content = apply_filters( 'bp_activity_post_update_content', bboss_sanitize_posted_content( $_POST['whats-new'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- activity content: an empty value is rejected below and it is kses-filtered on save by bp_activity_filter_kses() (bp_activity_content_before_save).

	if ( ! empty( $_POST['whats-new-post-object'] ) ) {

		/**
		 * Filters the item type that the activity update should be associated with.
		 *
		 * @since BuddyPress 1.2.0
		 *
		 * @param string $value Item type to associate with.
		 */
		$object = apply_filters( 'bp_activity_post_update_object', sanitize_text_field( wp_unslash( $_POST['whats-new-post-object'] ) ) );
	}

	if ( ! empty( $_POST['whats-new-post-in'] ) ) {

		/**
		 * Filters what component the activity is being to.
		 *
		 * @since BuddyPress 1.2.0
		 *
		 * @param string $value Chosen component to post activity to.
		 */
		$item_id = apply_filters( 'bp_activity_post_update_item_id', sanitize_text_field( wp_unslash( $_POST['whats-new-post-in'] ) ) );
	}

	// No activity content so provide feedback and redirect.
	if ( empty( $content ) ) {
		bboss_core_add_message( __( 'Please enter some content to post.', 'buddyboss' ), 'error' );
		bboss_core_redirect( wp_get_referer() );
	}

	// No existing item_id.
	if ( empty( $item_id ) ) {
		$activity_id = bboss_activity_post_update( array( 'content' => $content ) );

		// Post to groups object.
	} elseif ( 'groups' == $object && bboss_is_active( 'groups' ) ) {
		if ( (int) $item_id ) {
			$activity_id = bboss_groups_post_update(
				array(
					'content'  => $content,
					'group_id' => $item_id,
				)
			);
		}
	} else {

		/**
		 * Filters activity object for BuddyPress core and plugin authors before posting activity update.
		 *
		 * @since BuddyPress 1.2.0
		 *
		 * @param string $object  Activity item being associated to.
		 * @param string $item_id Component ID being posted to.
		 * @param string $content Activity content being posted.
		 */
		$activity_id = apply_filters( 'bp_activity_custom_update', $object, $item_id, $content );
	}

	// Provide user feedback.
	if ( ! empty( $activity_id ) ) {
		bboss_core_add_message( __( 'Update Posted!', 'buddyboss' ) );
	} else {
		bboss_core_add_message( __( 'There was an error when posting your update. Please try again.', 'buddyboss' ), 'error' );
	}

	// Redirect.
	bboss_core_redirect( wp_get_referer() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_action_post_update' ) && ! function_exists( 'bp_activity_action_post_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_action_post_update()}.
	 *
	 * @deprecated Use bboss_activity_action_post_update() instead.
	 */
	function bp_activity_action_post_update() {
		return bboss_activity_action_post_update();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_activity_action_post_update' );
