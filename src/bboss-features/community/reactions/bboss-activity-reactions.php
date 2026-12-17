<?php
/**
 * BuddyBoss Reaction Functions.
 *
 * Functions for the Reaction functionality.
 *
 * @package BuddyBoss\Activity
 * @since BuddyBoss 2.5.20
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action( bboss_ajax_action_hook( 'bb_get_reactions' ), 'bb_get_activity_reaction_ajax_callback' );
add_action( bboss_ajax_action_hook( 'bb_get_reactions', true ), 'bb_get_activity_reaction_ajax_callback' );

add_action( 'bp_activity_after_delete', 'bb_activity_remove_activity_post_reactions', 10, 1 );

/**
 * Get user reacted activity ids.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param integer $user_id       User Id.
 * @param string  $activity_type Activity type.
 *
 * @return array
 */
function bboss_activity_get_user_reacted_item_ids( $user_id = 0, $activity_type = 'activity' ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id() ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	}

	$reaction_data = bboss_load_reaction()->bb_get_user_reactions(
		array(
			'user_id'   => $user_id,
			'item_type' => $activity_type,
			'fields'    => 'item_id',
		)
	);

	$item_ids = array();
	if ( ! empty( $reaction_data['reactions'] ) ) {
		$item_ids = $reaction_data['reactions'];
	}

	return apply_filters( 'bb_activity_get_user_reacted_item_ids', $item_ids, $user_id, $activity_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_user_reacted_item_ids' ) && ! function_exists( 'bb_activity_get_user_reacted_item_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_user_reacted_item_ids()}.
	 *
	 * @deprecated Use bboss_activity_get_user_reacted_item_ids() instead.
	 */
	function bb_activity_get_user_reacted_item_ids( $user_id = 0, $activity_type = 'activity' ) {
		return bboss_activity_get_user_reacted_item_ids( $user_id, $activity_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete all reactions for an activity.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param array|int $activities Array of the activity.
 *
 * @return void
 */
function bboss_activity_remove_activity_post_reactions( $activities ) {

	if ( empty( $activities ) ) {
		return;
	}

	$activity_ids = array_column( $activities, 'id' );
	if ( empty( $activity_ids ) ) {
		return;
	}

	foreach ( $activity_ids as $activity_id ) {
		bboss_load_reaction()->bb_remove_user_item_reactions(
			array(
				'item_id' => $activity_id,
				'user_id' => 0,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_remove_activity_post_reactions' ) && ! function_exists( 'bb_activity_remove_activity_post_reactions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_remove_activity_post_reactions()}.
	 *
	 * @deprecated Use bboss_activity_remove_activity_post_reactions() instead.
	 */
	function bb_activity_remove_activity_post_reactions( $activities ) {
		return bboss_activity_remove_activity_post_reactions( $activities );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start emotions
/**
 * Get reaction emoticons for activity post.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return string
 */
function bboss_get_activity_post_emotions_popup() {
	$output = '';

	if (
		bboss_is_reaction_emotions_enabled() &&
		bboss_is_reaction_activity_posts_enabled()
	) {
		$output = bboss_activity_prepare_web_emotions();
	}

	return apply_filters( 'bb_get_activity_post_emotions_popup', $output );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_post_emotions_popup' ) && ! function_exists( 'bb_get_activity_post_emotions_popup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_post_emotions_popup()}.
	 *
	 * @deprecated Use bboss_get_activity_post_emotions_popup() instead.
	 */
	function bb_get_activity_post_emotions_popup() {
		return bboss_get_activity_post_emotions_popup();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get reaction emoticons for activity post comment.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return string
 */
function bboss_get_activity_post_comment_emotions_popup() {
	$output = '';

	if (
		bboss_is_reaction_emotions_enabled() &&
		bboss_is_reaction_activity_comments_enabled()
	) {
		$output = bboss_activity_prepare_web_emotions();
	}

	return apply_filters( 'bb_get_activity_post_comment_emotions_popup', $output );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_post_comment_emotions_popup' ) && ! function_exists( 'bb_get_activity_post_comment_emotions_popup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_post_comment_emotions_popup()}.
	 *
	 * @deprecated Use bboss_get_activity_post_comment_emotions_popup() instead.
	 */
	function bb_get_activity_post_comment_emotions_popup() {
		return bboss_get_activity_post_comment_emotions_popup();
	}
}
// @bbwt-com-end compat-layer


/**
 * Prepare a reaction emoticons list for web to show on hover.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return string
 */
function bboss_activity_prepare_web_emotions() {

	$output       = '<div class="ac-emotions_list">';
	$all_emotions = bboss_load_reaction()->bb_get_reactions( 'emotions' );

	foreach ( $all_emotions as $emotion ) {

		if ( 'bb-icons' === $emotion['type'] ) {
			$icon = sprintf(
				'<i class="bb-icon-%s" style="font-weight:200;color:%s;"></i>',
				esc_attr( $emotion['icon'] ),
				esc_attr( $emotion['icon_color'] )
			);
		} else {
			$icon = sprintf(
				'<img src="%s" class="%s" alt="%s" />',
				esc_url( $emotion['icon_path'] ),
				esc_attr( $emotion['type'] ),
				esc_attr( $emotion['icon_text'] )
			);
		}

		$output .= sprintf(
			'<div class="ac-emotion_item" data-reaction-id="%s">
				<a href="#" class="ac-emotion_btn" data-bp-tooltip-pos="up" data-bp-tooltip="%s">
				%s
				</a>
			</div>',
			esc_attr( $emotion['id'] ),
			esc_attr( $emotion['icon_text'] ),
			$icon,
		);
	}

	$output .= '</div>';

	return apply_filters( 'bb_activity_prepare_web_emotions', $output );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_prepare_web_emotions' ) && ! function_exists( 'bb_activity_prepare_web_emotions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_prepare_web_emotions()}.
	 *
	 * @deprecated Use bboss_activity_prepare_web_emotions() instead.
	 */
	function bb_activity_prepare_web_emotions() {
		return bboss_activity_prepare_web_emotions();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end emotions

/**
 * Get most reactions for activity.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param integer $item_id         ID of the item.
 * @param string  $item_type       Type of the item.
 * @param integer $no_of_reactions Number of reactions to display.
 *
 * @return array
 */
function bboss_get_activity_most_reactions( $item_id = 0, $item_type = 'activity', $no_of_reactions = 0 ) {

	if ( empty( $item_id ) ) {
		return array();
	}

	$reaction_data = null;

	// Activity comments: read with the other comments loaded in this request.
	if ( 'activity_comment' === $item_type && is_numeric( $item_id ) ) {
		$summary = bboss_load_reaction()->bb_get_activity_comment_summary( $item_id );
		if ( null !== $summary ) {
			$reaction_data = array(
				'reaction_data' => false === $summary ? array() : array( $summary ),
			);
		}
	}

	if ( null === $reaction_data ) {
		$reaction_data = bboss_load_reaction()->bb_get_reactions_data(
			array(
				'name'     => 'item_summary',
				'rel1'     => $item_type,
				'rel2'     => $item_id,
				'per_page' => 1,
			)
		);
	}

	if ( empty( $reaction_data['reaction_data'] ) ) {
		return array();
	}

	$reaction_data = current( $reaction_data['reaction_data'] );
	$reaction_data = maybe_unserialize( $reaction_data->value );
	$all_reactions = ! empty( $reaction_data['reactions_count'] ) ? $reaction_data['reactions_count'] : array();

	if ( isset( $all_reactions['total'] ) ) {
		unset( $all_reactions['total'] );
	}

	if ( empty( $all_reactions ) ) {
		return array();
	}

	$active_reactions = bboss_active_reactions();
	$active_reactions = ( ! empty( $active_reactions ) ? array_flip( array_column( $active_reactions, 'id' ) ) : array() );

	$all_reactions = array_intersect_key( $all_reactions, $active_reactions );
	arsort( $all_reactions );

	if ( empty( $no_of_reactions ) ) {
		$no_of_reactions = 3;
		if ( 'activity_comment' === $item_type ) {
			$no_of_reactions = 2;
		}
	}

	$reactions = array();
	foreach ( $all_reactions as $reaction_id => $reaction_count ) {

		if ( 0 === $no_of_reactions ) {
			break;
		}

		$reactions[] = array(
			'id'    => $reaction_id,
			'count' => $reaction_count,
		);

		--$no_of_reactions;
	}

	return apply_filters( 'bb_get_activity_most_reactions', $reactions );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_most_reactions' ) && ! function_exists( 'bb_get_activity_most_reactions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_most_reactions()}.
	 *
	 * @deprecated Use bboss_get_activity_most_reactions() instead.
	 */
	function bb_get_activity_most_reactions( $item_id = 0, $item_type = 'activity', $no_of_reactions = 0 ) {
		return bboss_get_activity_most_reactions( $item_id, $item_type, $no_of_reactions );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get activity post reaction button html.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int     $item_id     ID of the Activity/Comment.
 * @param string  $item_type   Type of Activity.
 * @param int     $reaction_id ID of the reaction.
 * @param boolean $has_reacted User has reaction or not.
 *
 * @return string
 */
function bboss_get_activity_post_reaction_button_html( $item_id, $item_type = 'activity', $reaction_id = 0, $has_reacted = false ) {

	$reaction_button_class = 'fav reaction';
	if ( bboss_activity_is_item_favorite( $item_id, $item_type ) ) {
		$reaction_button_class = 'unfav reaction has-reaction';
		$has_reacted           = true;
	}

	$reaction_data = array();

	if ( ! empty( $reaction_id ) ) {
		$reaction      = get_post_field( 'post_content', (int) $reaction_id );
		$reaction_data = ! empty( $reaction ) ? maybe_unserialize( $reaction ) : array();
	}

	$prepared_icon = bboss_activity_get_reaction_button( $reaction_id, $has_reacted );

	if ( $has_reacted ) {
		$reaction_link = ( 'activity' === $item_type ) ? bboss_get_activity_unfavorite_link( $item_id ) : bboss_get_activity_comment_unfavorite_link( $item_id );
	} else {
		$reaction_link = ( 'activity' === $item_type ) ? bboss_get_activity_favorite_link( $item_id ) : bboss_get_activity_comment_favorite_link( $item_id );
	}

	$button_args = array(
		'reaction_link'         => $reaction_link,
		'icon_text'             => ! empty( $prepared_icon['icon_text'] ) ? $prepared_icon['icon_text'] : esc_html__( 'Like', 'buddyboss' ),
		'icon_html'             => 'activity' === $item_type ? $prepared_icon['icon_html'] : '',
		'text_color'            => ! empty( $reaction_data['text_color'] ) ? esc_attr( 'color:' . $reaction_data['text_color'] ) : '',
		'reaction_button_class' => $reaction_button_class,
		'reaction_id'           => $reaction_id,
		'item_id'               => $item_id,
		'item_type'             => $item_type,
		'has_reacted'           => $has_reacted,
	);

	return apply_filters(
		'bb_get_activity_reaction_button_html',
		sprintf(
			'<a href="%1$s" class="button bp-like-button bp-secondary-action %5$s" data-pressed="false" data-reacted-id="%6$s">
			<span class="bp-screen-reader-text">%2$s</span>
			%3$s
			<span class="like-count reactions_item" style="%4$s">%2$s</span>
		</a>',
			esc_url( $button_args['reaction_link'] ),
			esc_html( $button_args['icon_text'] ),
			$button_args['icon_html'],
			esc_attr( $button_args['text_color'] ),
			esc_attr( $button_args['reaction_button_class'] ),
			esc_attr( $button_args['reaction_id'] )
		),
		$button_args
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_post_reaction_button_html' ) && ! function_exists( 'bb_get_activity_post_reaction_button_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_post_reaction_button_html()}.
	 *
	 * @deprecated Use bboss_get_activity_post_reaction_button_html() instead.
	 */
	function bb_get_activity_post_reaction_button_html( $item_id, $item_type = 'activity', $reaction_id = 0, $has_reacted = false ) {
		return bboss_get_activity_post_reaction_button_html( $item_id, $item_type, $reaction_id, $has_reacted );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get user reactions list for activity post.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int    $activity_id Activity/Comment ID.
 * @param string $item_type   Type of Activity.
 * @param bool   $is_popup    Add pop-up when it's true otherwise not add.
 *
 * @return string HTML markup
 */
function bboss_get_activity_post_user_reactions_html( $activity_id, $item_type = 'activity', $is_popup = true ) {
	$output = '';

	if ( empty( $activity_id ) ) {
		return $output;
	}

	$reaction_count_class = 'activity-reactions_count';
	if ( 'activity_comment' === $item_type ) {
		$reaction_count_class = 'comment-reactions_count';
	}

	$most_reactions = bboss_get_activity_most_reactions( $activity_id, $item_type );
	if ( ! empty( $most_reactions ) ) {
		$output .= '<div class="activity-state-reactions">';

		foreach ( $most_reactions as $reaction ) {
			$icon    = bboss_activity_prepare_reaction_icon( $reaction['id'] );
			$output .= sprintf(
				'<div class="reactions_item">
				%s
				</div>',
				$icon
			);
		}

		$name_and_count = bboss_activity_reaction_names_and_count( $activity_id, $item_type );
		if ( ! empty( $name_and_count ) ) {
			$output .= sprintf(
				'<div class="%1$s">%2$s</div>',
				$reaction_count_class,
				$name_and_count
			);
		}

		$output .= '</div>';
	}

	// Build popup to show reacted items.
	if ( $is_popup ) {
		$output .= '<div class="activity-state-popup">
				<div class="activity-state-popup_overlay"></div>
				<div class="activity-state-popup_inner" id="reaction-content-' . esc_attr( $activity_id ) . '">
				</div>
			</div>';
	}

	/**
	 * Filters the user reactions list for activity post.
	 *
	 * @since BuddyBoss 2.5.20
	 * @since BuddyBoss 2.9.00
	 * Added new params as $activity_id, $item_type, $is_popup.
	 *
	 * @param string $output      The user reactions list for activity post.
	 * @param int    $activity_id The ID of the activity.
	 * @param string $item_type   The type of the item.
	 * @param bool   $is_popup    Whether the popup is enabled.
	 */
	return apply_filters( 'bb_get_activity_post_user_reactions_html', $output, $activity_id, $item_type, $is_popup );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_post_user_reactions_html' ) && ! function_exists( 'bb_get_activity_post_user_reactions_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_post_user_reactions_html()}.
	 *
	 * @deprecated Use bboss_get_activity_post_user_reactions_html() instead.
	 */
	function bb_get_activity_post_user_reactions_html( $activity_id, $item_type = 'activity', $is_popup = true ) {
		return bboss_get_activity_post_user_reactions_html( $activity_id, $item_type, $is_popup );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieves the user reactions for a specific activity.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param array $args The arguments for retrieving the user reactions.
 *                    - reaction_id (int) The ID of the reaction (default: 0).
 *                    - item_id (int) The ID of the item (default: 0).
 *                    - user_id (int) The ID of the user (default: 0).
 *                    - paged (int) The page number (default: 1).
 *
 * @return array The user reactions.
 */
function bboss_activity_get_reacted_users_data( $args ) {

	$args = bboss_parse_args(
		$args,
		array(
			'reaction_id' => 0,
			'item_id'     => 0,
			'user_id'     => 0,
			'paged'       => 1,
			'count_total' => true,
		),
		'bb_activity_get_reacted_users_data_args'
	);

	$reaction_data  = bboss_load_reaction()->bb_get_user_reactions( $args );
	$user_reactions = array();

	// Fetch all active reactions.
	$all_reactions = bboss_active_reactions();

	if ( ! empty( $reaction_data['reactions'] ) ) {
		foreach ( $reaction_data['reactions'] as $reaction ) {

			$reaction_meta = ! empty( $all_reactions[ $reaction->reaction_id ] ) ? $all_reactions[ $reaction->reaction_id ] : array();
			$type          = function_exists( 'bboss_get_member_type_object' ) ? bboss_get_member_type( $reaction->user_id ) : '';
			$type_obj      = function_exists( 'bboss_get_member_type_object' ) && ! empty( $type ) ? bboss_get_member_type_object( $type ) : '';
			$color_data    = function_exists( 'bboss_get_member_type_label_colors' ) && ! empty( $type ) ? bboss_get_member_type_label_colors( $type ) : '';
			$member_type   = '';

			// Check if the user has a member type and profile type is not hidden.
			if (
				! empty( $type_obj ) &&
				function_exists( 'bboss_get_xprofile_member_type_field_id' ) &&
				function_exists( 'bboss_xprofile_get_hidden_fields_for_user' ) &&
				! in_array( bboss_get_xprofile_member_type_field_id(), bboss_xprofile_get_hidden_fields_for_user( $reaction->user_id ), true )
			) {
				$member_type = $type_obj->labels['singular_name'];
			}

			$user_reactions[] = array(
				'id'          => $reaction->id,
				'user_id'     => $reaction->user_id,
				'name'        => bboss_core_get_user_displayname( $reaction->user_id ),
				'member_type' => array(
					'label' => $member_type ?? $type,
					'color' => array(
						'background' => ! empty( $color_data['background-color'] ) ? $color_data['background-color'] : '',
						'text'       => ! empty( $color_data['color'] ) ? $color_data['color'] : '',
					),
				),
				'avatar'      => bboss_core_fetch_avatar(
					array(
						'item_id' => $reaction->user_id,
						'html'    => false,
					)
				),
				'profile_url' => bboss_core_get_user_domain( $reaction->user_id ),
				'reaction'    => $reaction_meta,
			);
		}

		$reaction_data['reactions'] = $user_reactions;
	}

	return apply_filters( 'bb_activity_get_reacted_users_data', $reaction_data, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_reacted_users_data' ) && ! function_exists( 'bb_activity_get_reacted_users_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_reacted_users_data()}.
	 *
	 * @deprecated Use bboss_activity_get_reacted_users_data() instead.
	 */
	function bb_activity_get_reacted_users_data( $args ) {
		return bboss_activity_get_reacted_users_data( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get reactions data for an activity.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return void
 */
function bboss_get_activity_reaction_ajax_callback() {

	if ( ! bboss_is_post_request() ) {
		wp_send_json_error();
	}

	// Nonce check!
	if ( empty( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'bp_nouveau_activity' ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Nonce verification failed.', 'buddyboss' ),
				'type'    => 'error',
			)
		);
	}

	$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
	if ( empty( $item_id ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Item ID is required.', 'buddyboss' ),
				'type'    => 'error',
			)
		);
	}

	$item_type   = isset( $_POST['item_type'] ) ? sanitize_text_field( wp_unslash( $_POST['item_type'] ) ) : '';
	$paged       = ! empty( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 1;
	$reaction_id = ! empty( $_POST['reaction_id'] ) ? absint( wp_unslash( $_POST['reaction_id'] ) ) : 0;
	$before      = ! empty( $_POST['before'] ) ? absint( wp_unslash( $_POST['before'] ) ) : 0;

	// Verify the activity (or activity comment) exists and is published, non-spam.
	// A single primary-key lookup is used instead of bp_activity_get_specific(): the
	// latter excludes 'activity_comment' rows unless display_comments is set, and
	// enabling it would trigger an unnecessary comment-tree fetch just to confirm a
	// single row exists. BP_Activity_Activity::populate() is cache-first and type
	// agnostic, so it scales for items with many comments and reactions alike.
	$activity = new BBoss_Activity_Activity( $item_id );
	if (
		empty( $activity->id ) ||
		! empty( $activity->is_spam ) ||
		bboss_get_activity_published_status() !== $activity->status
	) {
		wp_send_json_error(
			array(
				'message' => __( 'Activity not found.', 'buddyboss' ),
				'type'    => 'error',
			)
		);
	}

	// Enforce per-user visibility so reactor data is not exposed for items the
	// current user cannot see. This walks a comment to its root post and a photo,
	// video or document to the post it belongs to, and checks group and privacy rules.
	if ( ! bboss_activity_user_can_view( $activity ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Activity not found.', 'buddyboss' ),
				'type'    => 'error',
			)
		);
	}
	$per_page    = 20; // Fixed per page.

	if ( 1 === $paged && empty( $reaction_id ) ) {
		$most_reacted = bboss_get_activity_most_reactions( $item_id, $item_type, 7 );
		if ( empty( $most_reacted ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'No reactions found!', 'buddyboss' ),
					'type'    => 'info',
				)
			);
		}

		$tabs = array();

		$popup_heading = __( 'Likes', 'buddyboss' );
		// @bbwt-com-start emotions
		if ( bboss_is_reaction_emotions_enabled() ) {
			$popup_heading = __( 'Reactions', 'buddyboss' );
		}
		// @bbwt-com-end emotions

		$active_reactions = bboss_active_reactions();

		foreach ( $most_reacted as $reaction ) {
			$tab                     = ! empty( $active_reactions[ $reaction['id'] ] ) ? $active_reactions[ $reaction['id'] ] : array();
			$tab['paged']            = 1;
			$tab['total_pages']      = ceil( $reaction['count'] / $per_page );
			$tab['total_count']      = bboss_format_reaction_count( $reaction['count'] );
			$tabs[ $reaction['id'] ] = $tab;
		}

		$popup_heading_count = 0;
		$total_pages         = 0;
		$tab_content         = array();
		$single_tab          = ( 1 === count( $tabs ) );
		if ( $single_tab ) {
			$current_tabs = current( $tabs );

			if ( 0 === $reaction_id ) {
				$reaction_id = $current_tabs['id'];
			}

			$current_reacted = bboss_activity_get_reacted_users_data(
				array(
					'reaction_id' => $current_tabs['id'],
					'item_id'     => $item_id,
					'item_type'   => $item_type,
					'paged'       => $paged,
					'per_page'    => $per_page,
					'before'      => $before,
				)
			);

			$tab_content = $current_reacted['reactions'];
			$is_like_tab = 'likes' === strtolower( $current_tabs['name'] );
			// @bbwt-com-start emotions
			$is_like_tab = $is_like_tab && ! bboss_is_reaction_emotions_enabled();
			// @bbwt-com-end emotions

			$popup_heading       = $is_like_tab ? $popup_heading : esc_html( $current_tabs['icon_text'] );
			$popup_heading_count = $current_tabs['total_count'];
			$total_pages         = $current_tabs['total_pages'];

			// No required tab when only 1 tab available.
			$tabs = array();
		}

		// @bbwt-com-start emotions
		if ( ! $single_tab ) {
			$all_reacted = bboss_activity_get_reacted_users_data(
				array(
					'item_id'   => $item_id,
					'item_type' => $item_type,
					'paged'     => $paged,
					'per_page'  => $per_page,
					'before'    => $before,
				)
			);
			$tab_content = $all_reacted['reactions'];

			array_unshift(
				$tabs,
				array(
					'name'        => 'All',
					'type'        => 'all',
					'icon'        => '',
					'icon_text'   => esc_html__( 'All', 'buddyboss' ),
					'paged'       => 1,
					'total_pages' => ceil( $all_reacted['total'] / $per_page ),
					'total_count' => $all_reacted['total'],
				)
			);
		}
		// @bbwt-com-end emotions

		wp_send_json_success(
			array(
				'item_id'             => $item_id,
				'page'                => 1,
				'reaction_mode'       => bboss_get_reaction_mode(),
				'popup_heading'       => $popup_heading,
				'total_pages'         => $total_pages,
				'popup_heading_count' => $popup_heading_count,
				'reacted_users'       => $tab_content,
				'reacted_tabs'        => $tabs,
				'reaction_id'         => $reaction_id,
			)
		);
	} else {

		$users_data = bboss_activity_get_reacted_users_data(
			array(
				'item_id'     => $item_id,
				'item_type'   => $item_type,
				'reaction_id' => $reaction_id,
				'paged'       => $paged,
				'per_page'    => $per_page,
				'before'      => $before,
			)
		);

		wp_send_json_success(
			array(
				'item_id'       => $item_id,
				'page'          => $paged,
				'reaction_mode' => bboss_get_reaction_mode(),
				'reaction_id'   => $reaction_id,
				'reacted_users' => ! empty( $users_data['reactions'] ) ? $users_data['reactions'] : array(),
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_reaction_ajax_callback' ) && ! function_exists( 'bb_get_activity_reaction_ajax_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_reaction_ajax_callback()}.
	 *
	 * @deprecated Use bboss_get_activity_reaction_ajax_callback() instead.
	 */
	function bb_get_activity_reaction_ajax_callback() {
		return bboss_get_activity_reaction_ajax_callback();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get reaction count for activity.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int    $activity_id   Post Id.
 * @param string $activity_type Activity type.
 * @param int    $name_count    Name count to display.
 *
 * @return string
 */
function bboss_activity_reaction_names_and_count( $activity_id, $activity_type = 'activity', $name_count = 2 ) {

	if (
		( 'activity' === $activity_type && ! bboss_is_reaction_activity_posts_enabled() ) ||
		( 'activity_comment' === $activity_type && ! bboss_is_reaction_activity_comments_enabled() )
	) {
		return '';
	}

	// Activity comments only show the count: read it with the other comments loaded in this request.
	if ( 'activity_comment' === $activity_type && is_numeric( $activity_id ) ) {
		$comment_reactions = bboss_load_reaction()->bb_get_activity_comment_user_reaction( $activity_id, 0 );
		if ( null !== $comment_reactions ) {
			return bboss_format_reaction_count( $comment_reactions['count'] );
		}
	}

	$reaction_data = bboss_load_reaction()->bb_get_user_reactions(
		array(
			'item_id'     => $activity_id,
			'item_type'   => $activity_type,
			'fields'      => 'user_id',
			'per_page'    => 99,
			'count_total' => true,
		)
	);

	$reacted_users  = ! empty( $reaction_data['reactions'] ) ? $reaction_data['reactions'] : array();
	$reaction_count = ! empty( $reaction_data['total'] ) ? absint( $reaction_data['total'] ) : 0;

	if (
		empty( $reaction_count ) ||
		100 <= $reaction_count ||
		'activity_comment' === $activity_type
	) {
		return bboss_format_reaction_count( $reaction_count );
	}

	$is_current_user_reacted = false;
	$current_logged_user_id  = get_current_user_id();
	$current_key             = array_search( $current_logged_user_id, $reacted_users, true );

	if ( ! empty( $current_logged_user_id ) && false !== $current_key ) {
		$is_current_user_reacted = true;
		if ( ! empty( $reacted_users ) ) {
			unset( $reacted_users[ $current_key ] );
		}
	}

	$friend_users = array();

	// Get friends and followers.
	if (
		bboss_is_active( 'friends' ) &&
		! empty( $current_logged_user_id ) &&
		! empty( $reacted_users ) &&
		count( $reacted_users ) > 1
	) {

		$friend_users = bboss_friends_get_friend_user_ids( $current_logged_user_id );
		if ( ! empty( $friend_users ) ) {
			$index_map = array_flip( $friend_users );
			usort(
				$reacted_users,
				function ( $a, $b ) use ( $index_map ) {
					$index_a = $index_map[ $a ] ?? PHP_INT_MAX;
					$index_b = $index_map[ $b ] ?? PHP_INT_MAX;

					// Compare the positions.
					return $index_a - $index_b;
				}
			);
		}
	}

	if (
		empty( $friend_users ) &&
		bboss_is_activity_follow_active() &&
		function_exists( 'bboss_get_followers' ) &&
		! empty( $current_logged_user_id ) &&
		! empty( $reacted_users ) &&
		count( $reacted_users ) > 1
	) {
		$followers = bboss_get_followers(
			array(
				'user_id'  => $current_logged_user_id,
				'per_page' => - 1,
			)
		);

		if ( ! empty( $followers ) ) {
			$index_map = array_flip( $followers );
			usort(
				$reacted_users,
				function ( $a, $b ) use ( $index_map ) {
					$index_a = $index_map[ $a ] ?? PHP_INT_MAX;
					$index_b = $index_map[ $b ] ?? PHP_INT_MAX;

					// Compare the positions.
					return $index_a - $index_b;
				}
			);
		}
	}

	// Pre-warm user cache to avoid N+1 queries when fetching display names below.
	$all_user_ids = array_values( $reacted_users );
	if ( ! empty( $all_user_ids ) ) {
		cache_users( $all_user_ids );
	}

	$display_names = array();
	if ( true === $is_current_user_reacted ) {
		$display_names[] = esc_html__( 'You', 'buddyboss' );
		--$name_count;
	}

	if ( ! empty( $reacted_users ) ) {
		$user_keys = array();
		foreach ( $reacted_users as $k => $user_id ) {
			if ( 0 === $name_count ) {
				break;
			}

			$user_keys[]     = $k;
			$display_names[] = esc_html( bboss_core_get_user_displayname( $user_id ) );
			--$name_count;
		}

		$reacted_users = array_diff_key( $reacted_users, array_flip( $user_keys ) );
	}

	if ( ! empty( $reacted_users ) && count( $reacted_users ) > 0 ) {
		if ( 1 === count( $reacted_users ) ) {
			$display_names[] = esc_html( bboss_core_get_user_displayname( current( $reacted_users ) ) );
		} else {
			$display_names[] = sprintf(
				/* translators: %s: Number of other users who reacted. */
				__( '%s others', 'buddyboss' ),
				bboss_format_reaction_count( count( $reacted_users ) )
			);
		}
	}

	// Get all names except the last one.
	$names_except_last = array_slice( $display_names, 0, - 1 );

	// Concatenate names with commas.
	$return_str = implode( ', ', $names_except_last );

	// Add the last name with "and".
	if ( $return_str ) {
		$return_str .= __( ' and ', 'buddyboss' ) . end( $display_names );
	} else {
		$return_str = end( $display_names );
	}

	return $return_str;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_reaction_names_and_count' ) && ! function_exists( 'bb_activity_reaction_names_and_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_reaction_names_and_count()}.
	 *
	 * @deprecated Use bboss_activity_reaction_names_and_count() instead.
	 */
	function bb_activity_reaction_names_and_count( $activity_id, $activity_type = 'activity', $name_count = 2 ) {
		return bboss_activity_reaction_names_and_count( $activity_id, $activity_type, $name_count );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the formatted reaction count.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int $count The reaction count.
 *
 * @return int|string The reaction count
 */
function bboss_format_reaction_count( $count ) {
	if ( $count >= 1000000 ) {
		return round( $count / 1000000, 1 ) . 'M';
	} elseif ( $count >= 1000 ) {
		return round( $count / 1000, 1 ) . 'K';
	} else {
		return $count;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_format_reaction_count' ) && ! function_exists( 'bb_format_reaction_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_format_reaction_count()}.
	 *
	 * @deprecated Use bboss_format_reaction_count() instead.
	 */
	function bb_format_reaction_count( $count ) {
		return bboss_format_reaction_count( $count );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current item is in the user's favorites.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int    $item_id   The ID of activity/activity comment.
 * @param string $item_type The item type.
 * @param int    $user_id   The user ID.
 *
 * @return bool
 */
function bboss_activity_is_item_favorite( $item_id, $item_type = 'activity', $user_id = 0 ) {

	if ( empty( $item_id ) ) {
		return false;
	}

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	$args = array(
		'item_type' => $item_type,
		'item_id'   => $item_id,
		'user_id'   => $user_id,
	);

	return (bool) bboss_load_reaction()->bb_get_user_reactions_count( $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_is_item_favorite' ) && ! function_exists( 'bb_activity_is_item_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_is_item_favorite()}.
	 *
	 * @deprecated Use bboss_activity_is_item_favorite() instead.
	 */
	function bb_activity_is_item_favorite( $item_id, $item_type = 'activity', $user_id = 0 ) {
		return bboss_activity_is_item_favorite( $item_id, $item_type, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get user reaction by item.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int    $item_id   The ID of activity/activity comment.
 * @param string $item_type The item type.
 * @param int    $user_id   The user ID.
 *
 * @return mixed
 */
function bboss_activity_get_user_reaction_by_item( $item_id, $item_type = 'activity', $user_id = 0 ) {

	if ( empty( $item_id ) ) {
		return false;
	}

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	$reaction_id = null;

	// Activity comments: read with the other comments loaded in this request.
	if ( 'activity_comment' === $item_type && is_numeric( $item_id ) ) {
		$comment_reaction = bboss_load_reaction()->bb_get_activity_comment_user_reaction( $item_id, $user_id );
		if ( null !== $comment_reaction ) {
			if ( empty( $comment_reaction['count'] ) ) {
				return false;
			}

			$reaction_id = (string) $comment_reaction['reaction_id'];
		}
	}

	if ( null === $reaction_id ) {
		$query_reaction_id = bboss_load_reaction()->bb_reactions_get_like_reaction_id();
		// @bbwt-com-start emotions
		if ( bboss_is_reaction_emotions_enabled() ) {
			$query_reaction_id = 0;
		}
		// @bbwt-com-end emotions

		$user_reaction = bboss_load_reaction()->bb_get_user_reactions(
			array(
				'item_type'   => $item_type,
				'item_id'     => $item_id,
				'user_id'     => $user_id,
				'fields'      => 'reaction_id',
				'reaction_id' => $query_reaction_id,
			)
		);

		if ( empty( $user_reaction['reactions'] ) ) {
			return false;
		}

		$reaction_id = current( $user_reaction['reactions'] );
	}

	$active_reactions = bboss_active_reactions();

	if ( ! empty( $active_reactions ) && isset( $active_reactions[ $reaction_id ] ) ) {
		return $active_reactions[ $reaction_id ];
	}

	return array();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_user_reaction_by_item' ) && ! function_exists( 'bb_activity_get_user_reaction_by_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_user_reaction_by_item()}.
	 *
	 * @deprecated Use bboss_activity_get_user_reaction_by_item() instead.
	 */
	function bb_activity_get_user_reaction_by_item( $item_id, $item_type = 'activity', $user_id = 0 ) {
		return bboss_activity_get_user_reaction_by_item( $item_id, $item_type, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prepare the reaction button icon with text.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int  $reaction_id Reaction ID.
 * @param bool $has_reacted Whether reacted or not.
 *
 * @return array
 */
function bboss_activity_get_reaction_button( $reaction_id, $has_reacted = false ) {

	$settings  = bboss_get_reaction_button_settings();
	$icon_text = ! empty( $settings['text'] ) && ! $has_reacted ? $settings['text'] : esc_html__( 'Like', 'buddyboss' );
	$icon      = ! empty( $settings['icon'] ) && ! $has_reacted ? $settings['icon'] : 'thumbs-up bb-icon-f';
	$icon_html = '<i class="bb-icon-' . $icon . ' "></i>';

	$retval = array(
		'icon_text' => $icon_text,
		'icon_html' => $icon_html,
	);

	$active_reactions = bboss_active_reactions();

	if (
		empty( $active_reactions ) ||
		empty( $reaction_id ) ||
		! isset( $active_reactions[ $reaction_id ] )
	) {
		return $retval;
	}

	$reaction  = $active_reactions[ $reaction_id ];
	$icon_html = bboss_activity_prepare_reaction_icon( $reaction_id );

	// @bbwt-com-start emotions
	if (
		! empty( $reaction['type'] ) ||
		! empty( $reaction['icon_path'] )
	) {
		$icon_text = sanitize_text_field( $reaction['icon_text'] );
	}
	// @bbwt-com-end emotions

	$retval['icon_text'] = $icon_text;
	$retval['icon_html'] = $icon_html;

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_reaction_button' ) && ! function_exists( 'bb_activity_get_reaction_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_reaction_button()}.
	 *
	 * @deprecated Use bboss_activity_get_reaction_button() instead.
	 */
	function bb_activity_get_reaction_button( $reaction_id, $has_reacted = false ) {
		return bboss_activity_get_reaction_button( $reaction_id, $has_reacted );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prepare the reaction icon.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int|array|WP_Post $reaction_id Accepts a post ID, reaction array, WP_Post object.
 *
 * @return string
 */
function bboss_activity_prepare_reaction_icon( $reaction_id ) {
	$icon_html = '';

	$active_reactions = bboss_active_reactions();

	if (
		empty( $active_reactions ) ||
		empty( $reaction_id ) ||
		! isset( $active_reactions[ $reaction_id ] )
	) {
		return $icon_html;
	}

	$reaction = $active_reactions[ $reaction_id ];

	// @bbwt-com-start emotions
	if ( ! empty( $reaction['type'] ) && 'bb-icons' === $reaction['type'] ) {
		return sprintf(
			'<i class="bb-icon-%s" style="color:%s;"></i>',
			esc_attr( $reaction['icon'] ),
			esc_attr( $reaction['icon_color'] ),
		);
	}

	if ( ! empty( $reaction['icon_path'] ) ) {
		return sprintf(
			'<img src="%s" class="%s" alt="%s"/>',
			esc_url( $reaction['icon_path'] ),
			esc_attr( $reaction['type'] ),
			esc_attr( $reaction['icon_text'] )
		);
	}
	// @bbwt-com-end emotions

	if ( empty( $reaction['type'] ) && ! empty( $reaction['name'] ) ) {
		$icon_html = '<i class="bb-icon-thumbs-up bb-icon-rf default-like"></i>';
	} else {
		$settings  = bboss_get_reaction_button_settings();
		$icon_html = ! empty( $settings['icon'] ) ?
			sprintf(
				'<i class="bb-icon-%s"></i>',
				esc_attr( $settings['icon'] )
			) :
			'<i class="bb-icon-thumbs-up"></i>';
	}

	return $icon_html;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_prepare_reaction_icon' ) && ! function_exists( 'bb_activity_prepare_reaction_icon' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_prepare_reaction_icon()}.
	 *
	 * @deprecated Use bboss_activity_prepare_reaction_icon() instead.
	 */
	function bb_activity_prepare_reaction_icon( $reaction_id ) {
		return bboss_activity_prepare_reaction_icon( $reaction_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start emotions
/**
 * Prepare the reaction icon (old name).
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int|array|WP_Post $reaction_id Accepts a post ID, reaction array, WP_Post object.
 *
 * @return string
 */
function bboss_activity_prepare_emotion_icon( $reaction_id ) {
	return bboss_activity_prepare_reaction_icon( $reaction_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_prepare_emotion_icon' ) && ! function_exists( 'bb_activity_prepare_emotion_icon' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_prepare_emotion_icon()}.
	 *
	 * @deprecated Use bboss_activity_prepare_emotion_icon() instead.
	 */
	function bb_activity_prepare_emotion_icon( $reaction_id ) {
		return bboss_activity_prepare_emotion_icon( $reaction_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end emotions

/**
 * Get reaction button settings.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return array
 */
function bboss_get_reaction_button_settings() {

	$args = array(
		'icon' => 'thumbs-up',
		'text' => esc_html__( 'Like', 'buddyboss' ),
	);

	// @bbwt-com-start emotions
	if (
		! class_exists( 'BB_Reactions' ) ||
		! bboss_is_reaction_emotions_enabled()
	) {
		return $args;
	}

	$settings = bboss_reaction_button_options();
	if ( ! empty( $settings['icon'] ) ) {
		$args['icon'] = $settings['icon'];
	}

	if ( ! empty( $settings['text'] ) ) {
		$args['text'] = $settings['text'];
	}
	// @bbwt-com-end emotions

	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_reaction_button_settings' ) && ! function_exists( 'bb_get_reaction_button_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_reaction_button_settings()}.
	 *
	 * @deprecated Use bboss_get_reaction_button_settings() instead.
	 */
	function bb_get_reaction_button_settings() {
		return bboss_get_reaction_button_settings();
	}
}
// @bbwt-com-end compat-layer

