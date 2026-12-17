<?php
/**
 * Activity Template tags
 *
 * @since   BuddyPress 3.0.0
 * @version 3.1.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Before Activity's directory content legacy do_action hooks wrapper
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_before_activity_directory_content() {
	/**
	 * Fires at the begining of the templates BP injected content.
	 *
	 * @since BuddyPress 2.3.0
	 */
	do_action( 'bp_before_directory_activity' );

	/**
	 * Fires before the activity directory display content.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_directory_activity_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_before_activity_directory_content' ) && ! function_exists( 'bp_nouveau_before_activity_directory_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_before_activity_directory_content()}.
	 *
	 * @deprecated Use bboss_nouveau_before_activity_directory_content() instead.
	 */
	function bp_nouveau_before_activity_directory_content() {
		return bboss_nouveau_before_activity_directory_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * After Activity's directory content legacy do_action hooks wrapper
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_after_activity_directory_content() {
	/**
	 * Fires after the display of the activity list.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_after_directory_activity_list' );

	/**
	 * Fires inside and displays the activity directory display content.
	 */
	do_action( 'bp_directory_activity_content' );

	/**
	 * Fires after the activity directory display content.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_directory_activity_content' );

	/**
	 * Fires after the activity directory listing.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_after_directory_activity' );

	bboss_get_template_part( 'common/js-templates/activity/comments' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_after_activity_directory_content' ) && ! function_exists( 'bp_nouveau_after_activity_directory_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_after_activity_directory_content()}.
	 *
	 * @deprecated Use bboss_nouveau_after_activity_directory_content() instead.
	 */
	function bp_nouveau_after_activity_directory_content() {
		return bboss_nouveau_after_activity_directory_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Before Single Activity content legacy do_action hooks wrapper
 *
 * @since BuddyBoss 1.2.2
 */
function bboss_nouveau_before_single_activity_content() {
	/**
	 * Fires at the begining of the templates BP injected content.
	 *
	 * @since BuddyBoss 1.2.2
	 */
	do_action( 'bp_before_single_activity' );

	/**
	 * Fires before the single activity display content.
	 *
	 * @since BuddyBoss 1.2.2
	 */
	do_action( 'bp_before_single_activity_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_before_single_activity_content' ) && ! function_exists( 'bp_nouveau_before_single_activity_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_before_single_activity_content()}.
	 *
	 * @deprecated Use bboss_nouveau_before_single_activity_content() instead.
	 */
	function bp_nouveau_before_single_activity_content() {
		return bboss_nouveau_before_single_activity_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * After Single Activity content legacy do_action hooks wrapper
 *
 * @since BuddyBoss 1.2.2
 */
function bboss_nouveau_after_single_activity_content() {
	/**
	 * Fires after the single activity display content.
	 *
	 * @since BuddyBoss 1.2.2
	 */
	do_action( 'bp_after_single_activity_content' );

	/**
	 * Fires after the single activity listing.
	 *
	 * @since BuddyBoss 1.2.2
	 */
	do_action( 'bp_after_single_activity' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_after_single_activity_content' ) && ! function_exists( 'bp_nouveau_after_single_activity_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_after_single_activity_content()}.
	 *
	 * @deprecated Use bboss_nouveau_after_single_activity_content() instead.
	 */
	function bp_nouveau_after_single_activity_content() {
		return bboss_nouveau_after_single_activity_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue needed scripts for the Activity Post Form
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_before_activity_post_form() {
	if ( bboss_nouveau_current_user_can( 'publish_activity' ) ) {
		wp_enqueue_script( 'bp-nouveau-activity-post-form' );
	}

	/**
	 * Fires before the activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_activity_post_form' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_before_activity_post_form' ) && ! function_exists( 'bp_nouveau_before_activity_post_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_before_activity_post_form()}.
	 *
	 * @deprecated Use bboss_nouveau_before_activity_post_form() instead.
	 */
	function bp_nouveau_before_activity_post_form() {
		return bboss_nouveau_before_activity_post_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fires actions after the Activity Post Form
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_after_activity_post_form() {

	/**
	 * Fires after the activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_activity_post_form' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_after_activity_post_form' ) && ! function_exists( 'bp_nouveau_after_activity_post_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_after_activity_post_form()}.
	 *
	 * @deprecated Use bboss_nouveau_after_activity_post_form() instead.
	 */
	function bp_nouveau_after_activity_post_form() {
		return bboss_nouveau_after_activity_post_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display the displayed user activity post form if needed
 *
 * @since BuddyPress 3.0.0
 *
 * @return string HTML.
 */
function bboss_nouveau_activity_member_post_form() {

	/**
	 * Fires before the display of the member activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_member_activity_post_form' );

	if ( is_user_logged_in() && bboss_is_user_activity() ) {
		bboss_get_template_part( 'activity/post-form' );
	}

	/**
	 * Fires after the display of the member activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_member_activity_post_form' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_member_post_form' ) && ! function_exists( 'bp_nouveau_activity_member_post_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_member_post_form()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_member_post_form() instead.
	 */
	function bp_nouveau_activity_member_post_form() {
		return bboss_nouveau_activity_member_post_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire specific hooks into the activity entry template
 *
 * @since BuddyPress 3.0.0
 *
 * @param string $when   Optional. Either 'before' or 'after'.
 * @param string $suffix Optional. Use it to add terms at the end of the hook name.
 */
function bboss_nouveau_activity_hook( $when = '', $suffix = '' ) {
	$hook = array( 'bp' );

	if ( $when ) {
		$hook[] = $when;
	}

	// It's an activity entry hook
	$hook[] = 'activity';

	if ( $suffix ) {
		$hook[] = $suffix;
	}

	bboss_nouveau_hook( $hook );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_hook' ) && ! function_exists( 'bp_nouveau_activity_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_hook()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_hook() instead.
	 */
	function bp_nouveau_activity_hook( $when = '', $suffix = '' ) {
		return bboss_nouveau_activity_hook( $when, $suffix );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if an activity of the loop has some content.
 *
 * @since BuddyPress 3.0.0
 *
 * @return bool True if the activity has some content. False Otherwise.
 */
function bboss_nouveau_activity_has_content() {
	return bboss_activity_has_content() || (bool) has_action( 'bp_activity_entry_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_has_content' ) && ! function_exists( 'bp_nouveau_activity_has_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_has_content()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_has_content() instead.
	 */
	function bp_nouveau_activity_has_content() {
		return bboss_nouveau_activity_has_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity content into the loop.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_activity_content() {
	if ( bboss_nouveau_activity_has_content() ) {
		bboss_activity_content_body();
	}

	/**
	 * Fires after the display of an activity entry content.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_activity_entry_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_content' ) && ! function_exists( 'bp_nouveau_activity_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_content()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_content() instead.
	 */
	function bp_nouveau_activity_content() {
		return bboss_nouveau_activity_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity timestamp into the bp-timestamp attribute.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_activity_timestamp() {
	echo esc_attr( bboss_nouveau_get_activity_timestamp() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_timestamp' ) && ! function_exists( 'bp_nouveau_activity_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_timestamp() instead.
	 */
	function bp_nouveau_activity_timestamp() {
		return bboss_nouveau_activity_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity updated timestamp into the bp-updated-timestamp attribute.
 *
 * @since BuddyBoss 2.8.20
 */
function bboss_nouveau_activity_updated_timestamp() {
	echo esc_attr( bboss_nouveau_get_activity_updated_timestamp() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_updated_timestamp' ) && ! function_exists( 'bb_nouveau_activity_updated_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_updated_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_updated_timestamp() instead.
	 */
	function bb_nouveau_activity_updated_timestamp() {
		return bboss_nouveau_activity_updated_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity timestamp.
 *
 * @since BuddyPress 3.0.0
 *
 * @return integer The Activity timestamp.
 */
function bboss_nouveau_get_activity_timestamp() {
	/**
	 * Filter here to edit the activity timestamp.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param integer $value The Activity timestamp.
	 */
	return apply_filters( 'bp_nouveau_get_activity_timestamp', strtotime( bboss_get_activity_date_recorded() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_timestamp' ) && ! function_exists( 'bp_nouveau_get_activity_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_timestamp() instead.
	 */
	function bp_nouveau_get_activity_timestamp() {
		return bboss_nouveau_get_activity_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity updated timestamp.
 *
 * @since BuddyBoss 2.8.20
 *
 * @return integer The Activity updated timestamp.
 */
function bboss_nouveau_get_activity_updated_timestamp() {
	/**
	 * Filter here to edit the activity updated timestamp.
	 *
	 * @since BuddyBoss 2.8.20
	 *
	 * @param integer $value The Activity updated timestamp.
	 */
	return apply_filters( 'bb_nouveau_get_activity_updated_timestamp', strtotime( bboss_get_activity_date_updated() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_updated_timestamp' ) && ! function_exists( 'bb_nouveau_get_activity_updated_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_updated_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_updated_timestamp() instead.
	 */
	function bb_nouveau_get_activity_updated_timestamp() {
		return bboss_nouveau_get_activity_updated_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the state buttons inside an Activity Loop.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_activity_state() {

	$activity_id    = bboss_get_activity_id();
	$comment_count  = bboss_activity_get_comment_count();
	$reactions      = bboss_active_reactions();
	$reaction       = bboss_load_reaction();
	$reaction_count = $reaction ? $reaction->bb_get_user_reactions_count(
		array(
			'item_id'     => $activity_id,
			'item_type'   => 'activity',
			'reaction_id' => array_keys( $reactions ),
		)
	) : 0;
	?>
	<div class="activity-state <?php echo ! empty( $reaction_count ) ? 'has-likes' : ''; ?> <?php echo $comment_count ? 'has-comments' : ''; ?>">
		<?php
		if ( bboss_is_reaction_activity_posts_enabled() && function_exists( 'bboss_get_activity_post_user_reactions_html' ) ) {
			echo wp_kses_post( bboss_get_activity_post_user_reactions_html( $activity_id ) );
		}

		/**
		 * Fires after reactions display in activity state.
		 *
		 * @since BuddyBoss 2.16.0
		 *
		 * @param int $activity_id The activity ID.
		 */
		do_action( 'bp_activity_state_after_reactions', $activity_id );
		?>

		<?php if ( bboss_activity_can_comment() ) :
			?>
			<?php
			$activity_state_comment_class['activity_state_comment_class'] = 'activity-state-comments';
			if ( $comment_count > 0 ) {
				$activity_state_comment_class['has-comments'] = 'has-comments';
			}
			$activity_state_class = apply_filters( 'bp_nouveau_get_activity_comment_buttons_activity_state', $activity_state_comment_class, $activity_id );
			?>
			<a href="#" class="<?php echo esc_attr( trim( implode( ' ', $activity_state_class ) ) ); ?>">
				<span class="comments-count" data-comments-count="<?php echo esc_attr( $comment_count ); ?>">
					<?php
					if ( $comment_count > 1 || 0 === $comment_count ) {
						/* translators: %d: number of comments. */
						printf( esc_html_x( '%d Comments', 'placeholder: activity comments count', 'buddyboss' ), esc_html( $comment_count ) );
					} else {
						/* translators: %d: number of comments. */
						printf( esc_html_x( '%d Comment', 'placeholder: activity comment count', 'buddyboss' ), esc_html( $comment_count ) );
					}
					?>
				</span>
			</a>
		<?php endif; ?>

		<?php
		/**
		 * Fires after comments display in activity state.
		 *
		 * @since BuddyBoss 2.16.0
		 *
		 * @param int $activity_id The activity ID.
		 */
		do_action( 'bp_activity_state_after_comments', $activity_id );
		?>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_state' ) && ! function_exists( 'bp_nouveau_activity_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_state()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_state() instead.
	 */
	function bp_nouveau_activity_state() {
		return bboss_nouveau_activity_state();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside an Activity inner content.
 *
 * @since BuddyBoss 1.7.2
 *
 * @param array $args See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_activity_inner_buttons( $args = array() ) {

	$output = join( ' ', bboss_nouveau_get_activity_inner_buttons( $args ) );

	ob_start();

	/**
	 * Fires at the end of the activity entry meta data area.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_activity_inner_meta' );

	$output .= ob_get_clean();

	$has_content = trim( $output, ' ' );
	if ( ! $has_content ) {
		return;
	}

	if ( empty( $args ) ) {
		$args = array( 'container_classes' => array( 'activity-inner-meta' ) );
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_inner_buttons' ) && ! function_exists( 'bb_nouveau_activity_inner_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_inner_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_inner_buttons() instead.
	 */
	function bb_nouveau_activity_inner_buttons( $args = array() ) {
		return bboss_nouveau_activity_inner_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons inside an Activity inner content,
 *
 * @since BuddyBoss 1.7.2
 *
 * @param array $args Button attributes.
 *
 * @return array
 */
function bboss_nouveau_get_activity_inner_buttons( $args ) {
	global $activities_template;

	$buttons = array();

	if ( empty( $activities_template ) ) {
		return $buttons;
	}

	$activity_id    = bboss_get_activity_id();
	$activity_type  = bboss_get_activity_type();

	if ( ! $activity_id ) {
		return $buttons;
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyBoss 1.7.2
	 *
	 * @param array $buttons     The list of buttons.
	 * @param int   $activity_id The current activity ID.
	 */
	$buttons_group = apply_filters( 'bb_nouveau_get_activity_inner_buttons', $buttons, $activity_id, $args );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->activity->inner_buttons ) || ! is_a( bboss_nouveau()->activity->inner_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                                 = true;
		bboss_nouveau()->activity->inner_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first entry, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->activity->inner_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->activity->inner_buttons->get( $sort );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_inner_buttons' ) && ! function_exists( 'bb_nouveau_get_activity_inner_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_inner_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_inner_buttons() instead.
	 */
	function bb_nouveau_get_activity_inner_buttons( $args ) {
		return bboss_nouveau_get_activity_inner_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside an Activity Loop.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_activity_entry_buttons( $args = array() ) {
	$output = join( ' ', bboss_nouveau_get_activity_entry_buttons( $args ) );

	ob_start();

	/**
	 * Fires at the end of the activity entry meta data area.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_activity_entry_meta' );

	$output .= ob_get_clean();

	$has_content = trim( $output, ' ' );

	// @bbwt-com-start emotions
	// Added emotion list.
	if ( function_exists( 'bboss_get_activity_post_emotions_popup' ) ) {
		$output .= bboss_get_activity_post_emotions_popup();
	}
	// @bbwt-com-end emotions

	if ( ! $has_content ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'classes' => array( 'activity-meta' ) );
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_entry_buttons' ) && ! function_exists( 'bp_nouveau_activity_entry_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_entry_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_entry_buttons() instead.
	 */
	function bp_nouveau_activity_entry_buttons( $args = array() ) {
		return bboss_nouveau_activity_entry_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons inside an Activity Loop,
 *
 * @since BuddyPress 3.0.0
 * @todo  This function is too large and needs refactoring and reviewing.
 */
function bboss_nouveau_get_activity_entry_buttons( $args ) {
	$buttons = array();

	if ( ! isset( $GLOBALS['activities_template'] ) ) {
		return $buttons;
	}

	$activity_id    = bboss_get_activity_id();
	$activity_type  = bboss_get_activity_type();
	$parent_element = '';
	$button_element = 'a';

	if ( ! $activity_id ) {
		return $buttons;
	}

	/*
	 * If the container is set to 'ul' force the $parent_element to 'li',
	 * else use parent_element args if set.
	 *
	 * This will render li elements around anchors/buttons.
	 */
	if ( isset( $args['container'] ) && 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	}

	$parent_attr = ( ! empty( $args['parent_attr'] ) ) ? $args['parent_attr'] : array();

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor)
	 * Or override & hardcode the 'element' string on $buttons array.
	 *
	 */
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	}

	if ( bboss_activity_can_favorite() && bboss_is_activity_like_active() && function_exists( 'bboss_get_reaction_button_settings' ) ) {

		// If button element set attr needs to be data-* else 'href'.
		if ( 'button' === $button_element ) {
			$key = 'data-bp-nonce';
		} else {
			$key = 'href';
		}

		$button_settings = bboss_get_reaction_button_settings();

		$fav_args = array(
			'link_class'        => 'button fav bp-secondary-action bp-like-button',
			'data-pressed' => 'false',
			'link_attr'    => bboss_get_activity_favorite_link(),
			'link_text'    => sprintf(
				'<span class="bp-screen-reader-text">%1$s</span><span class="like-count">%1$s</span>',
				$button_settings['text']
			),
		);

		$reacted_id = 0;
		if ( ! bboss_activity_is_item_favorite( $activity_id ) ) {
			$fav_args['link_class'] = $fav_args['link_class'] . ' reaction';

			$fav_args['link_text'] = sprintf(
				'<span class="bp-screen-reader-text">%1$s</span>
				<i class="bb-icon-%2$s"></i>
				<span class="like-count">%1$s</span>',
				$button_settings['text'],
				esc_attr( $button_settings['icon'] )
			);

		} else {
			// Get user reacted reaction data and prepare the link.
			$reaction_data = bboss_activity_get_user_reaction_by_item( $activity_id );
			if ( ! empty( $reaction_data['id'] ) ) {
				$reacted_id    = $reaction_data['id'];
				$prepared_icon = bboss_activity_get_reaction_button( $reaction_data['id'], true );
				$link_classes  = ' has-like has-reaction';
				// @bbwt-com-start emotions
				$reaction_type = $reaction_data['type'];
				if ( ! empty( $reaction_type ) ) {
					$link_classes = ' has-emotion has-reaction';
				}
				// @bbwt-com-end emotions

				$fav_args['link_class']   = str_replace( 'fav', 'unfav', $fav_args['link_class'] ) . $link_classes;
				$fav_args['data-pressed'] = true;
				$fav_args['link_attr']    = bboss_get_activity_unfavorite_link();
				$fav_args['link_text']    = sprintf(
					'<span class="bp-screen-reader-text">%1$s</span>
						%2$s
						<span class="like-count reactions_item" style="%3$s">%1$s</span>',
					esc_html( $prepared_icon['icon_text'] ),
					$prepared_icon['icon_html'],
					! empty( $reaction_data['text_color'] ) ? esc_attr( 'color:' . $reaction_data['text_color'] ) : ''
				);
			}
		}

		$buttons['activity_favorite'] = array(
			'id'                => 'activity_favorite',
			'position'          => 4,
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'link_text'         => $fav_args['link_text'],
			'button_attr'       => array(
				$key              => $fav_args['link_attr'],
				'class'           => $fav_args['link_class'],
				'data-pressed'    => $fav_args['data-pressed'],
				'data-reacted-id' => $reacted_id,
			),
		);

		// @bbwt-com-start emotions
		// If migration is in progress, add class and tooltip.
		if (
			function_exists( 'bb_pro_reaction_get_migration_status' ) &&
			'inprogress' === bb_pro_reaction_get_migration_status()
		) {
			$buttons['activity_favorite']['button_attr'] ['class']               = $fav_args['link_class'] . ' bb-reaction-migration-inprogress';
			$buttons['activity_favorite']['button_attr'] ['data-bp-tooltip']     = esc_html__( 'This feature is temporarily unavailable. Please try again later.', 'buddyboss' );
			$buttons['activity_favorite']['button_attr'] ['data-bp-tooltip-pos'] = 'up';
		}
		// @bbwt-com-end emotions
	}

	/*
	 * The view conversation button and the comment one are sharing
	 * the same id because when display_comments is on stream mode,
	 * it is not possible to comment an activity comment and as we
	 * are updating the links to avoid sorting the activity buttons
	 * for each entry of the loop, it's a convenient way to make
	 * sure the right button will be displayed.
	 */

	// Add the Comment button if the user can comment.
	if ( bboss_activity_can_comment() ) {
		if ( 'activity_comment' === $activity_type ) {
			$buttons['activity_conversation'] = array(
				'id'                => 'activity_conversation',
				'position'          => 5,
				'component'         => 'activity',
				'parent_element'    => $parent_element,
				'parent_attr'       => $parent_attr,
				'must_be_logged_in' => false,
				'button_element'    => $button_element,
				'button_attr'       => array(
					'class'               => 'button view bp-secondary-action bp-tooltip',
					'data-bp-tooltip'     => __( 'View Conversation', 'buddyboss' ),
					'data-bp-tooltip-pos' => 'up',
				),
				'link_text'         => sprintf(
					'<span class="bp-screen-reader-text">%1$s</span>',
					__( 'View Conversation', 'buddyboss' )
				),
			);

			// If button element set add url link to data-attr.
			if ( 'button' === $button_element ) {
				$buttons['activity_conversation']['button_attr']['data-bp-url'] = bboss_get_activity_thread_permalink();
			} else {
				$buttons['activity_conversation']['button_attr']['href'] = bboss_get_activity_thread_permalink();
				$buttons['activity_conversation']['button_attr']['role'] = 'button';
			}

			/*
			* We always create the Button to make sure we always have the right numbers of buttons,
			* no matter the previous activity had less.
			*/
		} else {
			$buttons['activity_conversation'] = array(
				'id'                => 'activity_conversation',
				'position'          => 5,
				'component'         => 'activity',
				'parent_element'    => $parent_element,
				'parent_attr'       => $parent_attr,
				'must_be_logged_in' => true,
				'button_element'    => $button_element,
				'button_attr'       => array(
					'id'            => 'acomment-comment-' . $activity_id,
					'class'         => 'button acomment-reply bp-primary-action',
					'aria-expanded' => 'false',
				),
				'link_text'         => sprintf(
					'<span class="bp-screen-reader-text">%1$s</span> <span class="comment-count">%2$s</span>',
					__( 'Comment', 'buddyboss' ),
					__( 'Comment', 'buddyboss' )
				),
			);

			// If button element set add href link to data-attr.
			if ( 'button' === $button_element ) {
				$buttons['activity_conversation']['button_attr']['data-bp-url'] = bboss_get_activity_comment_link();
			} else {
				$buttons['activity_conversation']['button_attr']['href'] = bboss_get_activity_comment_link();
				$buttons['activity_conversation']['button_attr']['role'] = 'button';
			}
		}
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $buttons     The list of buttons.
	 * @param int   $activity_id The current activity ID.
	 */
	$buttons_group = apply_filters( 'bp_nouveau_get_activity_entry_buttons', $buttons, $activity_id );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->activity->entry_buttons ) || ! is_a( bboss_nouveau()->activity->entry_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                                 = true;
		bboss_nouveau()->activity->entry_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first entry, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->activity->entry_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->activity->entry_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $return      The list of buttons ordered.
	 * @param int   $activity_id The current activity ID.
	 */
	do_action_ref_array( 'bp_nouveau_return_activity_entry_buttons', array( &$return, $activity_id ) );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_entry_buttons' ) && ! function_exists( 'bp_nouveau_get_activity_entry_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_entry_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_entry_buttons() instead.
	 */
	function bp_nouveau_get_activity_entry_buttons( $args ) {
		return bboss_nouveau_get_activity_entry_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output Activity Comments if any
 *
 * @since BuddyPress 3.0.0
 *
 * @since BuddyBoss 2.5.80
 * Introduce new param $args to limit the number of comments to load.
 *
 * @param array $args Optional. To limit the number of comments to load.
 */
function bboss_nouveau_activity_comments( $args = array() ) {
	global $activities_template;

	if ( empty( $activities_template->activity->children ) ) {
		return;
	}


	bboss_nouveau_activity_recurse_comments( $activities_template->activity, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comments' ) && ! function_exists( 'bp_nouveau_activity_comments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comments()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comments() instead.
	 */
	function bp_nouveau_activity_comments( $args = array() ) {
		return bboss_nouveau_activity_comments( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Loops through a level of activity comments and loads the template for each.
 * Note: This is an adaptation of the bboss_activity_recurse_comments() BuddyPress core function
 *
 * @since BuddyPress 3.0.0
 *
 * @since BuddyBoss 2.5.80
 * Added new param as args to pass some arguments to the function.
 *
 * @param object $comment        The activity object currently being recursed.
 * @param array  $args Optional. {
 * Array of arguments.
 *
 * @type bool $limit_comments     Limit comments loading or not Default: false.
 * @type int  $comment_load_limit The number of comments to load. Default: 0.
 * }
 *
 */
function bboss_nouveau_activity_recurse_comments( $comment, $args = array() ) {
	global $activities_template;

	if ( empty( $comment ) ) {
		return;
	}

	$r = bboss_parse_args(
		$args,
		array(
			'limit_comments'     => false,
			'comment_load_limit' => 0,
		),
		'bp_nouveau_activity_recurse_comments'
	);

	/**
	 * Filters the opening tag for the template that lists activity comments.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $value Opening tag for the HTML markup to use.
	 */
	echo wp_kses_post( apply_filters( 'bb_activity_recurse_comments_start_ul', "<ul data-activity_id={$activities_template->activity->id} data-parent_comment_id={$comment->id}>" ) );

	$comment_loaded_count = 0;
	$skip_children_loop   = false;
	// get comments children count.
	if ( false !== $r['limit_comments'] ) {

		if ( 0 !== $comment->all_child_count ) {
			$link_text = sprintf(
			/* translators: total replies */
				_n( 'View %d reply', 'View %d replies', $comment->all_child_count, 'buddyboss' ),
				absint( $comment->all_child_count )
			);
			echo "<li class='acomments-view-more' data-child-count='" . esc_attr( $comment->all_child_count ) . "'><i class='bb-icon-l bb-icon-corner-right'></i>" . esc_html( $link_text ) . "</li>";

			$skip_children_loop = true;
		}
	}

	if ( ! $skip_children_loop ) {
		foreach ( (array) $comment->children as $comment_child ) {

			// Put the comment into the global so it's available to filters.
			$activities_template->activity->current_comment = $comment_child;

			/**
			 * Fires before the display of an activity comment.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_before_activity_comment' );

			bboss_get_template_part( 'activity/comment' );

			/**
			 * Fires after the display of an activity comment.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_after_activity_comment' );

			unset( $activities_template->activity->current_comment );

			$comment_loaded_count++;
		}
	}

	/**
	 * Filters the closing tag for the template that list activity comments.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $value Closing tag for the HTML markup to use.
	 */
	echo wp_kses_post( apply_filters( 'bp_activity_recurse_comments_end_ul', '</ul>' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_recurse_comments' ) && ! function_exists( 'bp_nouveau_activity_recurse_comments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_recurse_comments()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_recurse_comments() instead.
	 */
	function bp_nouveau_activity_recurse_comments( $comment, $args = array() ) {
		return bboss_nouveau_activity_recurse_comments( $comment, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity comment action string
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_activity_comment_action() {
	echo wp_kses_post( bboss_nouveau_get_activity_comment_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_action' ) && ! function_exists( 'bp_nouveau_activity_comment_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_action()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_action() instead.
	 */
	function bp_nouveau_activity_comment_action() {
		return bboss_nouveau_activity_comment_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity comment action string
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_get_activity_comment_action() {

	/**
	 * Filter to edit the activity comment action.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param string $value HTML Output
	 */
	return apply_filters(
		'bp_nouveau_get_activity_comment_action',
		sprintf(
			/* translators: 1: User profile link, 2: Username, 3: Edited text */
			__( '<a class="author-name" href="%1$s" %4$s>%2$s</a>%3$s', 'buddyboss' ),
			esc_url( bboss_get_activity_comment_user_link() ),
			esc_html( bboss_get_activity_comment_name() ),
			bboss_nouveau_activity_comment_is_edited(),
			'data-bb-hp-profile="' . esc_attr( bboss_get_activity_comment_user_id() ) . '"',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_comment_action' ) && ! function_exists( 'bp_nouveau_get_activity_comment_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_comment_action()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_comment_action() instead.
	 */
	function bp_nouveau_get_activity_comment_action() {
		return bboss_nouveau_get_activity_comment_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load the Activity comment form
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_activity_comment_form() {
	bboss_get_template_part( 'activity/comment-form' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_form' ) && ! function_exists( 'bp_nouveau_activity_comment_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_form()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_form() instead.
	 */
	function bp_nouveau_activity_comment_form() {
		return bboss_nouveau_activity_comment_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons for the activity comments
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_activity_comment_buttons( $args = array() ) {
	$output = join( ' ', bboss_nouveau_get_activity_comment_buttons( $args ) );

	ob_start();
	/**
	 * Fires after the defualt comment action options display.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_activity_comment_options' );

	$output     .= ob_get_clean();
	$has_content = trim( $output, ' ' );

	// @bbwt-com-start emotions
	// Added emotion list.
	if ( function_exists( 'bboss_get_activity_post_comment_emotions_popup' ) ) {
		$output .= bboss_get_activity_post_comment_emotions_popup();
	}
	// @bbwt-com-end emotions

	if ( ! $has_content ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'classes' => array( 'acomment-options' ) );
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_buttons' ) && ! function_exists( 'bp_nouveau_activity_comment_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_buttons() instead.
	 */
	function bp_nouveau_activity_comment_buttons( $args = array() ) {
		return bboss_nouveau_activity_comment_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons for the activity comments
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 *
 * @return array
 */
function bboss_nouveau_get_activity_comment_buttons( $args ) {
	$buttons = array();

	if ( ! isset( $GLOBALS['activities_template'] ) ) {
		return $buttons;
	}

	$activity_comment_id = bboss_get_activity_comment_id();
	$activity_id         = bboss_get_activity_id();

	if ( ! $activity_comment_id || ! $activity_id ) {
		return $buttons;
	}

	/*
	 * If the 'container' is set to 'ul'
	 * set a var $parent_element to li
	 * otherwise simply pass any value found in args
	 * or set var false.
	 */
	if ( 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	} else {
		$parent_element = false;
	}

	$parent_attr = ( ! empty( $args['parent_attr'] ) ) ? $args['parent_attr'] : array();

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor).
	 */
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	} else {
		$button_element = 'a';
	}

	$buttons = array();

	// Add like button for activity comment.
	if (
		bboss_activity_comment_can_favorite() &&
		bboss_is_reaction_activity_comments_enabled()
	) {

		// If button element set attr needs to be data-* else 'href'.
		$key = ( 'button' === $button_element ) ? 'data-bp-nonce' : 'href';

		$fav_args = array(
			'class'           => 'button fav reaction bp-secondary-action bp-like-button',
			'data-pressed'    => 'false',
			$key              => bboss_get_activity_comment_favorite_link(),
			'link_text'       => sprintf(
				'<span class="bp-screen-reader-text">%1$s</span><span class="like-count">%1$s</span>',
				esc_html__( 'Like', 'buddyboss' )
			),
			'data-reacted-id' => '',
		);

		if ( ! bboss_get_activity_comment_is_favorite() ) {
			$button_settings       = function_exists( 'bboss_get_reaction_button_settings' ) ? bboss_get_reaction_button_settings() : array();
			$fav_args['link_text'] = sprintf(
				'<span class="bp-screen-reader-text">%1$s</span>
				<span class="like-count">%1$s</span>',
				! empty( $button_settings['text'] ) ? esc_html( $button_settings['text'] ) : __( 'Like', 'buddyboss' ),
			);
		} elseif ( function_exists( 'bboss_activity_get_user_reaction_by_item' ) ) {
			// Get user reacted reaction data and prepare the link.
			$reaction_data = bboss_activity_get_user_reaction_by_item( $activity_comment_id, 'activity_comment' );
			if ( ! empty( $reaction_data ) && function_exists( 'bboss_activity_get_reaction_button' ) ) {
				$link_classes = 'has-like has-reaction';
				// @bbwt-com-start emotions
				if ( ! empty( $reaction_data['type'] ) ) {
					$link_classes = 'has-emotion has-reaction';
				}
				// @bbwt-com-end emotions

				$prepared_icon = bboss_activity_get_reaction_button( $reaction_data['id'], true );

				$fav_args['class']           = str_replace( 'fav', 'unfav', $fav_args['class'] ) . ' ' . $link_classes;
				$fav_args['data-pressed']    = true;
				$fav_args[ $key ]            = bboss_get_activity_comment_unfavorite_link();
				$fav_args['link_text']       = sprintf(
					'<span class="bp-screen-reader-text">%1$s</span>
						<span class="like-count reactions_item" style="%2$s">%1$s</span>',
					esc_html( $prepared_icon['icon_text'] ),
					! empty( $reaction_data['text_color'] ) ? esc_attr( 'color:' . $reaction_data['text_color'] ) : ''
				);
				$fav_args['data-reacted-id'] = $reaction_data['id'];
			}
		}

		// @bbwt-com-start emotions
		// If migration is in progress, add class and tooltip.
		if (
			function_exists( 'bb_pro_reaction_get_migration_status' ) &&
			'inprogress' === bb_pro_reaction_get_migration_status()
		) {
			$fav_args['class']               = $fav_args['class'] . ' bb-reaction-migration-inprogress';
			$fav_args['data-bp-tooltip']     = esc_html__( 'This feature is temporarily unavailable. Please try again later.', 'buddyboss' );
			$fav_args['data-bp-tooltip-pos'] = 'up';
		}
		// @bbwt-com-end emotions

		// Remove link text from button attributes.
		$link_text = $fav_args['link_text'];
		unset( $fav_args['link_text'] );

		$buttons['activity_comment_favorite'] = array(
			'id'                => 'activity_comment_favorite',
			'position'          => 4,
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'link_text'         => $link_text,
			'button_attr'       => $fav_args,
		);
	}

	$buttons['activity_comment_reply'] = array(
		'id'                => 'activity_comment_reply',
		'position'          => 5,
		'component'         => 'activity',
		'must_be_logged_in' => true,
		'parent_element'    => $parent_element,
		'parent_attr'       => $parent_attr,
		'button_element'    => $button_element,
		'link_text'         => esc_html__( 'Reply', 'buddyboss' ),
		'button_attr'       => array(
			'class' => "acomment-reply bp-primary-action",
			'id'    => sprintf( 'acomment-reply-%1$s-from-%2$s', $activity_id, $activity_comment_id ),
		),
	);

	// If button element set add nonce link to data-attr attr
	if ( 'button' === $button_element ) {
		$buttons['activity_comment_reply']['button_attr']['data-bp-act-reply-nonce']         = sprintf( '#acomment-%s', $activity_comment_id );
	} else {
		$buttons['activity_comment_reply']['button_attr']['href']  = sprintf( '#acomment-%s', $activity_comment_id );
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $buttons             The list of buttons.
	 * @param int   $activity_comment_id The current activity comment ID.
	 * @param int   $activity_id         The current activity ID.
	 */
	$buttons_group = apply_filters( 'bp_nouveau_get_activity_comment_buttons', $buttons, $activity_comment_id, $activity_id );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first comment of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->activity->comment_buttons ) || ! is_a( bboss_nouveau()->activity->comment_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                                   = true;
		bboss_nouveau()->activity->comment_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first comment, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->activity->comment_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->activity->comment_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	/**
	 * If post comment / Activity comment sync is on, it's safer
	 * to unset the comment button just before returning it.
	 */
	if ( ! bboss_activity_can_comment_reply( bboss_activity_current_comment() ) ) {
		unset( $return['activity_comment_reply'] );
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $return              The list of buttons ordered.
	 * @param int   $activity_comment_id The current activity comment ID.
	 * @param int   $activity_id         The current activity ID.
	 */
	do_action_ref_array(
		'bp_nouveau_return_activity_comment_buttons',
		array(
			&$return,
			$activity_comment_id,
			$activity_id,
		)
	);

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_comment_buttons' ) && ! function_exists( 'bp_nouveau_get_activity_comment_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_comment_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_comment_buttons() instead.
	 */
	function bp_nouveau_get_activity_comment_buttons( $args ) {
		return bboss_nouveau_get_activity_comment_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons for the activity blog post comments
 *
 * @since BuddyBoss 1.7.2
 *
 * @param object $comment Blog post comment.
 * @param array  $args    Comment meta.
 *
 * @return void
 */
function bboss_nouveau_activity_comment_meta_buttons( $comment, $args ) {
	$buttons = array();

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor).
	 */
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	} else {
		$button_element = 'a';
	}

	// Button attributes.
	$buttons['activity_comment_reply'] = array(
		'id'                => 'activity_comment_reply',
		'position'          => 5,
		'component'         => 'activity',
		'must_be_logged_in' => true,
		'parent_element'    => false,
		'parent_attr'       => array(),
		'button_element'    => $button_element,
		'link_text'         => __( 'Reply', 'buddyboss' ),
		'button_attr'       => array(
			'data-comment_id'      => $comment->comment_ID,
			'data-comment_post_id' => $comment->comment_post_ID,
			'data-action-type'     => 'submit',
			'class'                => 'acomment-reply bp-primary-action',
			'id'                   => sprintf( 'acomment-reply-from-%1$s', $comment->comment_ID ),
		),
	);

	$nonce = wp_nonce_url( trailingslashit( bboss_get_activity_directory_permalink() . 'delete/' . $comment->comment_ID ) . '?cid=' . $comment->comment_ID, 'bp_activity_delete_link' );

	// If button element set add nonce link to data-attr attr.
	if ( 'button' === $button_element ) {
		$buttons['activity_comment_reply']['button_attr']['data-bp-act-reply-nonce']         = sprintf( '#acomment-%s', $comment->comment_ID );
		$buttons['activity_comment_delete']['button_attr']['data-bp-act-reply-delete-nonce'] = $nonce;
	} else {
		$buttons['activity_comment_reply']['button_attr']['href']  = sprintf( '#acomment-%s', $comment->comment_ID );
		$buttons['activity_comment_delete']['button_attr']['href'] = $nonce;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	bboss_nouveau()->activity->comment_buttons = new BBoss_Buttons_Group( $buttons );
	$returns                                = bboss_nouveau()->activity->comment_buttons->get( true );

	$content = '';

	// All button in single content.
	foreach ( $returns as $return ) {
		$content .= $return;
	}

	echo empty( $content ) ? '' : wp_kses_post( '<div class="bp-generic-meta activity-meta action">' . $content . '</div>' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_meta_buttons' ) && ! function_exists( 'bb_nouveau_activity_comment_meta_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_meta_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_meta_buttons() instead.
	 */
	function bb_nouveau_activity_comment_meta_buttons( $comment, $args ) {
		return bboss_nouveau_activity_comment_meta_buttons( $comment, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the privacy option inside an Activity Loop.
 *
 * @since BuddyBoss 1.2.3
 */
function bboss_nouveau_activity_privacy() {
	if ( bboss_activity_user_can_edit( false, true ) && ! bboss_is_group() ) {

		if ( bboss_is_active( 'groups' ) && bboss()->groups->id === bboss_get_activity_object_name() ) {
			return;
		}

		$privacy                   = bboss_get_activity_privacy();
		$media_activity            = ( 'media' === $privacy || ( isset( $_REQUEST['action'] ) && ( 'media_get_activity' === $_REQUEST['action'] || 'media_get_media_description' === $_REQUEST['action'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// @bbwt-com-start addons-media
		$document_activity         = ( 'document' === $privacy || ( isset( $_REQUEST['action'] ) && ( 'document_get_activity' === $_REQUEST['action'] || 'document_get_document_description' === $_REQUEST['action'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$video_activity            = ( 'video' === $privacy || ( isset( $_REQUEST['action'] ) && 'video_get_activity' === $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// @bbwt-com-end addons-media
		$parent_activity_id        = false;
		$parent_activity_permalink = false;
		$group_id                  = false;
		$album_id                  = false;
		$album_url                 = '';
		// @bbwt-com-start addons-media
		$folder_id                 = false;
		$folder_url                = '';
		// @bbwt-com-end addons-media

		// Get media privacy to show.
		if ( bboss_is_active( 'media' ) ) {
			if ( $media_activity ) {
				$media_id = BBoss_Media::get_activity_media_id( bboss_get_activity_id() );
				$media    = new BBoss_Media( $media_id );

				if ( ! empty( $media ) ) {
					$privacy  = $media->privacy;
					$group_id = $media->group_id;
					$album_id = $media->album_id;

					if ( ! empty( $album_id ) ) {
						$album     = new BBoss_Media_Album( $album_id );
						$privacy   = $album->privacy;
						$album_url = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
					} else {
						$parent_activity_id        = get_post_meta( $media->attachment_id, 'bp_media_parent_activity_id', true );
						$parent_activity_permalink = bboss_activity_get_permalink( $parent_activity_id );
					}
				}
			}

			// @bbwt-com-start addons-media
			if ( $document_activity && bboss_is_active( 'document' ) ) {
				$document_id = BP_Document::get_activity_document_id( bboss_get_activity_id() );
				$document    = new BP_Document( $document_id );
				if ( ! empty( $document ) ) {
					$privacy   = $document->privacy;
					$group_id  = $document->group_id;
					$folder_id = $document->folder_id;

					if ( ! empty( $folder_id ) ) {
						$folder_id  = bp_document_get_root_parent_id( $folder_id );
						$folder     = new BP_Document_Folder( $folder_id );
						$privacy    = $folder->privacy;
						$folder_url = trailingslashit( bboss_core_get_user_domain( $folder->user_id ) . bp_get_document_slug() . '/folders/' . $folder_id );
					} else {
						$parent_activity_id        = get_post_meta( $document->attachment_id, 'bp_document_parent_activity_id', true );
						$parent_activity_permalink = bboss_activity_get_permalink( $parent_activity_id );
					}
				}
			}

			if ( $video_activity && bboss_is_active( 'video' ) ) {
				$video_id = BP_Video::get_activity_video_id( bboss_get_activity_id() );
				$video    = new BP_Video( $video_id );

				if ( ! empty( $video ) ) {
					$privacy  = $video->privacy;
					$group_id = $video->group_id;
					$album_id = $video->album_id;

					if ( ! empty( $album_id ) ) {
						$album     = new BP_Video_Album( $album_id );
						$privacy   = $album->privacy;
						$album_url = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
					} else {
						$parent_activity_id        = get_post_meta( $video->attachment_id, 'bp_video_parent_activity_id', true );
						$parent_activity_permalink = bboss_activity_get_permalink( $parent_activity_id );
					}
				}
			}
			// @bbwt-com-end addons-media

			$activity_metas = bboss_activity_get_metadata( bboss_get_activity_id() );

			$activity_album_id = $activity_metas['bp_media_album_activity'][0] ?? '';
			if ( ! empty( $activity_album_id ) ) {
				$album_id       = $activity_album_id;
				$album          = new BBoss_Media_Album( $album_id );
				$privacy        = $album->privacy;
				$album_url      = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
				$media_activity = true;
			} else {
				$media_ids = $activity_metas['bp_media_ids'][0] ?? '';
				if ( ! empty( $media_ids ) ) {
					$media_ids = explode( ',', $media_ids );
					$media_id  = ! empty( $media_ids ) ? $media_ids[0] : false;
					$media     = new BBoss_Media( $media_id );

					if ( ! empty( $media->album_id ) ) {
						$album_id       = $media->album_id;
						$album          = new BBoss_Media_Album( $album_id );
						$privacy        = $album->privacy;
						$album_url      = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
						$media_activity = true;
						bboss_activity_update_meta( bboss_get_activity_id(), 'bp_media_album_activity', $album_id );
					}
				}
			}

			// @bbwt-com-start addons-media
			if ( bboss_is_active( 'video' ) ) {
				$activity_video_album_id = $activity_metas['bp_video_album_activity'][0] ?? '';
				if ( ! empty( $activity_video_album_id ) ) {
					$album_id       = $activity_video_album_id;
					$album          = new BP_Video_Album( $album_id );
					$privacy        = $album->privacy;
					$album_url      = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
					$media_activity = true;
				} else {
					$video_ids = $activity_metas['bp_video_ids'][0] ?? '';
					if ( ! empty( $video_ids ) ) {
						$video_ids = explode( ',', $video_ids );
						$video_id  = ! empty( $video_ids ) ? $video_ids[0] : false;
						$video     = new BP_Video( $video_id );

						if ( ! empty( $video->album_id ) ) {
							$album_id       = $video->album_id;
							$album          = new BP_Video_Album( $album_id );
							$privacy        = $album->privacy;
							$album_url      = trailingslashit( bboss_core_get_user_domain( $album->user_id ) . bboss_get_media_slug() . '/albums/' . $album_id );
							$media_activity = true;
							bboss_activity_update_meta( bboss_get_activity_id(), 'bp_video_album_activity', $album_id );
						}
					}
				}
			}

			if ( bboss_is_active( 'document' ) ) {
				$activity_folder_id = $activity_metas['bp_document_folder_activity'][0] ?? '';
				if ( ! empty( $activity_folder_id ) ) {
					$folder_id         = $activity_folder_id;
					$folder_id         = bp_document_get_root_parent_id( $folder_id );
					$folder            = new BP_Document_Folder( $folder_id );
					$privacy           = $folder->privacy;
					$folder_url        = trailingslashit( bboss_core_get_user_domain( $folder->user_id ) . bp_get_document_slug() . '/folders/' . $folder_id );
					$document_activity = true;
				} else {
					$document_ids = $activity_metas['bp_document_ids'][0] ?? '';
					if ( ! empty( $document_ids ) ) {
						$document_ids = explode( ',', $document_ids );
						$document_id  = ! empty( $document_ids ) ? $document_ids[0] : false;
						$document     = new BP_Document( $document_id );

						if ( ! empty( $document->folder_id ) ) {
							$folder_id         = $document->folder_id;
							$folder_id         = bp_document_get_root_parent_id( $folder_id );
							$folder            = new BP_Document_Folder( $folder_id );
							$privacy           = $folder->privacy;
							$folder_url        = trailingslashit( bboss_core_get_user_domain( $folder->user_id ) . bp_get_document_slug() . '/folders/' . $folder_id );
							$document_activity = true;
							bboss_activity_update_meta( bboss_get_activity_id(), 'bp_document_folder_activity', $folder_id );
						}
					}
				}
			}
			// @bbwt-com-end addons-media
		}

		if ( (
			$media_activity
			// @bbwt-com-start addons-media
			|| $document_activity
			// @bbwt-com-end addons-media
			// @bbwt-com-start addons-media
			|| $video_activity
			// @bbwt-com-end addons-media
		) && empty( $group_id ) && $parent_activity_id ) {
			$parent_activity = new BBoss_Activity_Activity( $parent_activity_id );

			if ( ! empty( $parent_activity->id ) ) {
				$group_id = $parent_activity->item_id;
			}
		}

		if ( ! empty( $group_id ) ) {
			return;
		}

		$privacy_items = bboss_activity_get_visibility_levels();

		if ( (
			$media_activity
			// @bbwt-com-start addons-media
			|| $video_activity
			// @bbwt-com-end addons-media
		) && ( ( $parent_activity_id && $parent_activity_permalink && bboss_user_can_create_activity() ) || ( $album_id && ! empty( $album_url ) ) ) ) {
			?>
			<div class="bb-media-privacy-wrap">
				<span class="bp-tooltip privacy-wrap" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo ! empty( $privacy_items[ $privacy ] ) ? esc_attr( $privacy_items[ $privacy ] ) : esc_attr( $privacy ); ?>">
					<span class="privacy selected <?php echo esc_attr( $privacy ); ?>"></span>
				</span>
				<ul class="activity-privacy">
					<?php if ( $album_id && ! empty( $album_url ) ) : ?>
						<li class="bb-edit-privacy" data-value="<?php echo esc_url( $album_url ); ?>">
							<a href="<?php echo esc_url( $album_url ); ?>" data-value="<?php echo esc_url( $album_url ); ?>"><?php esc_html_e( 'Edit Album Privacy', 'buddyboss' ); ?></a>
						</li>
					<?php elseif ( $parent_activity_id && $parent_activity_permalink ) : ?>
						<li class="bb-edit-privacy" data-value="<?php echo esc_url( $parent_activity_permalink ); ?>">
							<a href="<?php echo esc_url( $parent_activity_permalink ); ?>" data-value="<?php echo esc_url( $parent_activity_permalink ); ?>"><?php esc_html_e( 'Edit Post Privacy', 'buddyboss' ); ?></a>
						</li>
					<?php endif; ?>
				</ul>
			</div>
			<?php
			// @bbwt-com-start addons-media
		} elseif ( $document_activity && ( ( $parent_activity_id && $parent_activity_permalink && bboss_user_can_create_activity() ) || ( $folder_id && ! empty( $folder_url ) ) ) ) {
			?>
			<div class="bb-media-privacy-wrap">
				<span class="bp-tooltip privacy-wrap" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo ! empty( $privacy_items[ $privacy ] ) ? esc_attr( $privacy_items[ $privacy ] ) : esc_attr( $privacy ); ?>">
					<span class="privacy selected <?php echo esc_attr( $privacy ); ?>"></span>
				</span>
				<ul class="activity-privacy">
					<?php
					if ( $folder_id && ! empty( $folder_url ) ) :
						$folder_url = $folder_url . '#openEditFolder';
						?>
						<li data-value="<?php echo esc_url( $folder_url ); ?>" class="bb-edit-privacy <?php echo esc_attr( $privacy ); ?>">
							<a data-value="<?php echo esc_url( $folder_url ); ?>" href="<?php echo esc_url( $folder_url ); ?>"><?php esc_html_e( 'Edit Folder Privacy', 'buddyboss' ); ?></a>
						</li>
					<?php elseif ( $parent_activity_id && $parent_activity_permalink ) : ?>
						<li data-value="<?php echo esc_url( $parent_activity_permalink ); ?>" class="bb-edit-privacy <?php echo esc_attr( $privacy ); ?>">
							<a data-value="<?php echo esc_url( $parent_activity_permalink ); ?>" href="<?php echo esc_url( $parent_activity_permalink ); ?>"><?php esc_html_e( 'Edit Post Privacy', 'buddyboss' ); ?></a>
						</li>
					<?php endif; ?>
				</ul>
			</div>
			<?php
			// @bbwt-com-end addons-media
		} elseif ( bboss_user_can_create_activity() ) {
			?>
			<div class="bb-media-privacy-wrap">
				<span class="bp-tooltip privacy-wrap" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo ! empty( $privacy_items[ $privacy ] ) ? esc_attr( $privacy_items[ $privacy ] ) : esc_attr( $privacy ); ?>">
					<span class="privacy selected <?php echo esc_attr( $privacy ); ?>"></span>
				</span>
				<?php
				$class = 'activity-privacy';
				if ( $media_activity ) {
					$class = 'media-privacy';
					// @bbwt-com-start addons-media
				} elseif ( $document_activity ) {
					$class = 'document-privacy';
					// @bbwt-com-end addons-media
				}
				?>
				<ul class="<?php echo esc_attr( $class ); ?>">
					<?php
					foreach ( $privacy_items as $item_key => $privacy_item ) {
						?>
						<li data-value="<?php echo esc_attr( $item_key ); ?>" class="<?php echo esc_attr( $item_key ); ?> <?php echo $item_key === $privacy ? 'selected' : ''; ?>"><?php echo esc_html( $privacy_item ); ?></li>
						<?php
					}
					?>
				</ul>
			</div>
			<?php
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_privacy' ) && ! function_exists( 'bp_nouveau_activity_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_privacy()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_privacy() instead.
	 */
	function bp_nouveau_activity_privacy() {
		return bboss_nouveau_activity_privacy();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get log is edited activity.
 *
 * @since BuddyBoss 1.5.0
 *
 * @param bool $echo        Whether to print or not.
 * @param int  $activity_id Activity id.
 *
 * @return string text.
 */
function bboss_nouveau_activity_is_edited( $activity_id = 0, $echo = true ) {

	if ( empty( $activity_id ) ) {
		$activity_id = bboss_get_activity_id();
	}

	if ( empty( $activity_id ) ) {
		return;
	}

	$activity_metas = bboss_activity_get_metadata( $activity_id );
	$is_edited      = $activity_metas['_is_edited'][0] ?? '';

	if ( $is_edited ) {
		$activity_text = '<span class="bb-activity-edited-text"> ' . __( '(edited)', 'buddyboss' ) . ' </span>';
	} else {
		$activity_text = null;
	}

	$rendered_text = apply_filters( 'bp_nouveau_activity_is_edited', $activity_text, $activity_id );

	if ( $echo ) {
		echo wp_kses_post( (string) $rendered_text ); // Null when the activity was never edited.
	} else {
		return $rendered_text;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_is_edited' ) && ! function_exists( 'bp_nouveau_activity_is_edited' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_is_edited()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_is_edited() instead.
	 */
	function bp_nouveau_activity_is_edited( $activity_id = 0, $echo = true ) {
		return bboss_nouveau_activity_is_edited( $activity_id, $echo );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Fetch and update the video description.
 *
 * @since BuddyBoss 1.5.7
 *
 * @param int $activity_id The current activity ID.
 */
function bboss_nouveau_video_activity_description( $activity_id = 0 ) {
	if ( empty( $activity_id ) ) {
		$activity_id = bboss_get_activity_id();
	}

	if ( empty( $activity_id ) ) {
		return;
	}

	$attachment_id = BP_Video::get_activity_attachment_id( $activity_id );
	$video_id      = BP_Video::get_activity_video_id( $activity_id );

	if ( empty( $attachment_id ) ) {
		return;
	}

	$video = new BP_Video( $video_id );

	echo '<div class="activity-media-description">' .
		'<div class="bp-media-activity-description">' . wp_kses_post( $video->description ) . '</div>';

	if ( bboss_activity_user_can_edit( false, true ) ) {
		?>

		<a class="bp-add-media-activity-description <?php echo( ! empty( $video->description ) ? 'show-edit' : 'show-add' ); ?>" href="#">
			<span class="bb-icon-l bb-icon-edit "></span>
			<span class="add"><?php esc_html_e( 'Add a description', 'buddyboss' ); ?></span>
			<span class="edit"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
		</a>

		<?php
	}

	if ( bboss_activity_user_can_edit( false, true ) ) {
		?>

		<div class="bp-edit-media-activity-description" style="display: none;">
			<div class="innerWrap">
				<textarea id="add-activity-description" title="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" class="textInput" name="caption_text" placeholder="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" role="textbox"><?php echo wp_kses_post( $video->description ); ?></textarea>
			</div>
			<div class="in-profile description-new-submit">
				<input type="hidden" id="bp-attachment-id" value="<?php echo esc_attr( $attachment_id ); ?>">
				<input type="submit" id="bp-activity-description-new-submit" class="button small" name="description-new-submit" value="<?php esc_html_e( 'Done Editing', 'buddyboss' ); ?>">
				<input type="reset" id="bp-activity-description-new-reset" class="text-button small" value="<?php esc_html_e( 'Cancel', 'buddyboss' ); ?>">
			</div>
		</div>

		<?php
	}

	echo '</div>';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_video_activity_description' ) && ! function_exists( 'bp_nouveau_video_activity_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_video_activity_description()}.
	 *
	 * @deprecated Use bboss_nouveau_video_activity_description() instead.
	 */
	function bp_nouveau_video_activity_description( $activity_id = 0 ) {
		return bboss_nouveau_video_activity_description( $activity_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Fetch and update the media description.
 *
 * @since BuddyBoss 1.3.5
 *
 * @param int $activity_id The current activity ID.
 */
function bboss_nouveau_activity_description( $activity_id = 0 ) {
	if ( empty( $activity_id ) ) {
		$activity_id = bboss_get_activity_id();
	}

	if ( empty( $activity_id ) ) {
		return;
	}

	$attachment_id = BBoss_Media::get_activity_attachment_id( $activity_id );
	$media_id      = BBoss_Media::get_activity_media_id( $activity_id );

	if ( empty( $attachment_id ) ) {
		return;
	}

	$media = new BBoss_Media( $media_id );

	echo '<div class="activity-media-description">' .
		 '<div class="bp-media-activity-description">' . esc_html( $media->description ) . '</div>';

	if ( bboss_activity_user_can_edit( false, true ) ) {
		?>

		<a class="bp-add-media-activity-description <?php echo( ! empty( $media->description ) ? 'show-edit' : 'show-add' ); ?>" href="#">
			<span class="bb-icon-l bb-icon-edit"></span>
			<span class="add"><?php esc_html_e( 'Add a description', 'buddyboss' ); ?></span>
			<span class="edit"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
		</a>
		<div class="bp-edit-media-activity-description" style="display: none;">
			<div class="innerWrap">
				<textarea id="add-activity-description" title="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" class="textInput" name="caption_text" placeholder="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" role="textbox"><?php echo esc_textarea( $media->description ); ?></textarea>
			</div>
			<div class="in-profile description-new-submit">
				<input type="hidden" id="bp-attachment-id" value="<?php echo esc_attr( $attachment_id ); ?>">
				<input type="submit" id="bp-activity-description-new-submit" class="button small" name="description-new-submit" value="<?php esc_html_e( 'Done Editing', 'buddyboss' ); ?>">
				<input type="reset" id="bp-activity-description-new-reset" class="text-button small" value="<?php esc_html_e( 'Cancel', 'buddyboss' ); ?>">
			</div>
		</div>

		<?php
	}

	echo '</div>';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_description' ) && ! function_exists( 'bp_nouveau_activity_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_description()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_description() instead.
	 */
	function bp_nouveau_activity_description( $activity_id = 0 ) {
		return bboss_nouveau_activity_description( $activity_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Fetch and update the document description.
 *
 * @since BuddyBoss 1.3.5
 *
 * @param int $activity_id The current activity ID.
 */
function bboss_nouveau_document_activity_description( $activity_id = 0 ) {
	if ( empty( $activity_id ) ) {
		$activity_id = bboss_get_activity_id();
	}

	if ( empty( $activity_id ) ) {
		return;
	}

	$attachment_id = BP_Document::get_activity_attachment_id( $activity_id );
	$document_id   = BP_Document::get_activity_document_id( $activity_id );

	if ( empty( $attachment_id ) ) {
		return;
	}

	$document = new BP_Document( $document_id );

	echo '<div class="activity-media-description">' .
		 '<div class="bp-media-activity-description">' . esc_html( $document->description ) . '</div>';

	if ( bboss_activity_user_can_edit( false, true ) ) {
		?>

		<a class="bp-add-media-activity-description <?php echo( ! empty( $document->description ) ? 'show-edit' : 'show-add' ); ?>" href="#">
			<span class="bb-icon-l bb-icon-edit"></span>
			<span class="add"><?php esc_html_e( 'Add a description', 'buddyboss' ); ?></span>
			<span class="edit"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
		</a>
		<div class="bp-edit-media-activity-description" style="display: none;">
			<div class="innerWrap">
				<textarea id="add-activity-description" title="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" class="textInput" name="caption_text" placeholder="<?php esc_html_e( 'Add a description', 'buddyboss' ); ?>" role="textbox"><?php echo esc_textarea( $document->description ); ?></textarea>
			</div>
			<div class="in-profile description-new-submit">
				<input type="hidden" id="bp-attachment-id" value="<?php echo esc_attr( $attachment_id ); ?>">
				<input type="submit" id="bp-activity-description-new-submit" class="button small" name="description-new-submit" value="<?php esc_html_e( 'Done Editing', 'buddyboss' ); ?>">
				<input type="reset" id="bp-activity-description-new-reset" class="text-button small" value="<?php esc_html_e( 'Cancel', 'buddyboss' ); ?>">
			</div>
		</div>

		<?php
	}

	echo '</div>';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_document_activity_description' ) && ! function_exists( 'bp_nouveau_document_activity_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_document_activity_description()}.
	 *
	 * @deprecated Use bboss_nouveau_document_activity_description() instead.
	 */
	function bp_nouveau_document_activity_description( $activity_id = 0 ) {
		return bboss_nouveau_document_activity_description( $activity_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Clear activity body content
 *
 * @since BuddyBoss 1.4.0
 *
 * @param BBoss_Activity_Activity $activity Activity object.
 *
 * @param integer              $content  Activity Content
 *
 * @return bool
 */
function bboss_nouveau_clear_activity_content_body( $content, $activity ) {
	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_clear_activity_content_body' ) && ! function_exists( 'bp_nouveau_clear_activity_content_body' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_clear_activity_content_body()}.
	 *
	 * @deprecated Use bboss_nouveau_clear_activity_content_body() instead.
	 */
	function bp_nouveau_clear_activity_content_body( $content, $activity ) {
		return bboss_nouveau_clear_activity_content_body( $content, $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity timestamp into the bp-timestamp attribute.
 *
 * @since BuddyBoss 1.5.0
 */
function bboss_nouveau_edit_activity_data() {
	echo bboss_nouveau_get_edit_activity_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Return value is htmlentities-encoded JSON.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_edit_activity_data' ) && ! function_exists( 'bp_nouveau_edit_activity_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_edit_activity_data()}.
	 *
	 * @deprecated Use bboss_nouveau_edit_activity_data() instead.
	 */
	function bp_nouveau_edit_activity_data() {
		return bboss_nouveau_edit_activity_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity edit data.
 *
 * @since BuddyBoss 1.5.0
 *
 * @return string The Activity edit data.
 */
function bboss_nouveau_get_edit_activity_data() {
	return htmlentities( wp_json_encode( bboss_activity_get_edit_data( bboss_get_activity_id() ) ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_edit_activity_data' ) && ! function_exists( 'bp_nouveau_get_edit_activity_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_edit_activity_data()}.
	 *
	 * @deprecated Use bboss_nouveau_get_edit_activity_data() instead.
	 */
	function bp_nouveau_get_edit_activity_data() {
		return bboss_nouveau_get_edit_activity_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the top action buttons inside an Activity Loop.
 *
 * @since BuddyBoss 1.7.2
 *
 * @param array $args See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_activity_entry_bubble_buttons( $args = array() ) {
	$output = join( ' ', bboss_nouveau_get_activity_entry_bubble_buttons( $args ) );

	ob_start();

	/**
	 * Fires at the end of the activity entry top meta data area.
	 *
	 * @since BuddyBoss 1.7.2
	 */
	do_action( 'bp_activity_entry_top_meta' );

	$output .= ob_get_clean();

	$has_content = trim( $output, ' ' );
	if ( ! $has_content ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'container_classes' => array( 'bb-activity-more-options-wrap' ) );
	}

	ob_start();
	bboss_get_template_part( 'common/more-options-view' );
	$template_part_content = ob_get_clean();

	$output = sprintf(
		'<span class="bb-activity-more-options-action" data-balloon-pos="up" data-balloon="%1$s">
		<i class="bb-icon-f bb-icon-ellipsis-h"></i>
		</span>
		<div class="bb-activity-more-options bb_more_dropdown">
			%2$s
			%3$s
		</div>
		<div class="bb_more_dropdown_overlay"></div>',
		esc_html__( 'More Options', 'buddyboss' ),
		$template_part_content,
		$output
	);

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_entry_bubble_buttons' ) && ! function_exists( 'bb_nouveau_activity_entry_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_entry_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_entry_bubble_buttons() instead.
	 */
	function bb_nouveau_activity_entry_bubble_buttons( $args = array() ) {
		return bboss_nouveau_activity_entry_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons inside an Activity Loop,
 *
 * @param array $args See bboss_nouveau_wrapper() for the description of parameters.
 *
 * @since BuddyBoss 1.7.2
 */
function bboss_nouveau_get_activity_entry_bubble_buttons( $args ) {
	$buttons = array();
	if ( ! isset( $GLOBALS['activities_template'] ) ) {
		return $buttons;
	}

	$activity_id    = bboss_get_activity_id();
	$activity_type  = bboss_get_activity_type();
	$parent_element = '';
	$button_element = 'a';

	if ( ! $activity_id ) {
		return $buttons;
	}

	/*
	 * If the container is set to 'ul' force the $parent_element to 'li',
	 * else use parent_element args if set.
	 *
	 * This will render li elements around anchors/buttons.
	 */
	if ( isset( $args['container'] ) && 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	}

	$parent_attr = ( ! empty( $args['parent_attr'] ) ) ? $args['parent_attr'] : array();

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor)
	 * Or override & hardcode the 'element' string on $buttons array.
	 *
	 */
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	}

	// Add activity edit button.
	if ( 'activity_comment' !== $activity_type && bboss_activity_user_can_edit() && bboss_is_activity_edit_enabled() ) {
		$buttons['activity_edit'] = array(
			'id'                => 'activity_edit',
			'position'          => 30,
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'button_attr'       => array(
				'href'  => '#',
				'class' => 'button edit edit-activity bp-secondary-action bp-tooltip',
				'title' => __( 'Edit Activity', 'buddyboss' ),
			),
			'link_text'         => sprintf(
				'<span class="bp-screen-reader-text">%1$s</span><span class="edit-label">%2$s</span>',
				__( 'Edit Activity', 'buddyboss' ),
				__( 'Edit', 'buddyboss' )
			),
		);
	}

	if ( bboss_is_active( 'moderation' ) ) {
		$buttons['activity_report'] = bboss_activity_get_report_link(
			array(
				'position'       => 33,
				'parent_element' => $parent_element,
				'parent_attr'    => $parent_attr,
				'button_element' => $button_element,
			)
		);
	}

	// @bbwt-com-start addons-media
	if ( bboss_is_active( 'video' ) && $activity_type !== 'activity_comment' && ! empty( $_REQUEST['action'] ) && ( 'video_get_activity' === $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only checks which AJAX action is rendering the entry.
		$video_id       = BP_Video::get_activity_video_id( $activity_id );
		$video_group_id = bp_get_video_group_id();
		if ( ! empty( $video_id ) ) {
			$attachment_id = BP_Video::get_activity_attachment_id( $activity_id );
			if ( ! empty( $attachment_id ) ) {
				$video_privacy = bboss_media_user_can_access( $video_id, 'video' );
				$can_edit      = true === (bool) $video_privacy['can_edit'];
				if ( $can_edit && ( bboss_user_can_create_video() || $video_group_id > 0 ) ) {
					$parent_activity_id          = get_post_meta( $attachment_id, 'bp_video_parent_activity_id', true );
					$attachment_urls             = bb_video_get_attachments_symlinks( $attachment_id, $video_id );
					$buttons['change_thumbnail'] = array(
						'id'                => 'change_thumbnail',
						'component'         => 'video',
						'position'          => 10,
						'must_be_logged_in' => true,
						'parent_element'    => $parent_element,
						'parent_attr'       => $parent_attr,
						'button_element'    => $button_element,
						'link_text'         => sprintf(
							'<span class="bp-screen-reader-text">%1$s</span><span class="change-label">%2$s</span>',
							esc_html__( 'Change Thumbnail', 'buddyboss' ),
							esc_html__( 'Change Thumbnail', 'buddyboss' )
						),
						'button_attr'       => array(
							'data-action'              => 'video',
							'data-parent-activity-id'  => $parent_activity_id,
							'data-video-attachments'   => wp_json_encode( $attachment_urls ),
							'data-video-attachment-id' => $attachment_id,
							'data-video-id'            => $video_id,
							'class'                    => 'ac-video-thumbnail-edit'
						),
					);
				}
			}
		}
	}
	// @bbwt-com-end addons-media

	if ( bboss_activity_user_can_delete() ) {
		$delete_args = array();

		/*
		 * As the delete link is filterable we need this workaround
		 * to try to intercept the edits the filter made and build
		 * a button out of it.
		 */
		if ( has_filter( 'bp_get_activity_delete_link' ) ) {
			preg_match( '/<a\s[^>]*>(.*)<\/a>/siU', bboss_get_activity_delete_link(), $link );

			if ( ! empty( $link[0] ) && ! empty( $link[1] ) ) {
				$delete_args['link_text'] = $link[1];
				$subject                  = str_replace( $delete_args['link_text'], '', $link[0] );
			}

			preg_match_all( '/([\w\-]+)=([^"\'> ]+|([\'"]?)(?:[^\3]|\3+)+?\3)/', $subject, $attrs );

			if ( ! empty( $attrs[1] ) && ! empty( $attrs[2] ) ) {
				foreach ( $attrs[1] as $key_attr => $key_value ) {
					$delete_args[ 'link_' . $key_value ] = trim( $attrs[2][ $key_attr ], '"' );
				}
			}

			$delete_args = bboss_parse_args(
				$delete_args,
				array(
					'link_text'   => '',
					'button_attr' => array(
						'link_id'         => '',
						'link_href'       => '',
						'link_class'      => '',
						'link_rel'        => 'nofollow',
						'data_bp_tooltip' => '',
					),
				)
			);
		}

		if ( empty( $delete_args['link_href'] ) ) {
			$delete_args = array(
				'button_element'  => $button_element,
				'link_id'         => '',
				'link_class'      => 'button item-button bp-secondary-action delete-activity confirm',
				'link_rel'        => 'nofollow',
				'data_bp_tooltip' => __( 'Delete', 'buddyboss' ),
				'link_text'       => __( 'Delete', 'buddyboss' ),
			);

			// If button element set add nonce link to data-attr attr.
			if ( 'button' === $button_element ) {
				$delete_args['data-attr'] = bboss_get_activity_delete_url();
				$delete_args['link_href'] = '';
			} else {
				$delete_args['link_href'] = bboss_get_activity_delete_url();
				$delete_args['data-attr'] = '';
			}
		}

		$buttons['activity_delete'] = array(
			'id'                => 'activity_delete',
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'button_attr'       => array(
				'id'            => $delete_args['link_id'],
				'href'          => $delete_args['link_href'],
				'class'         => $delete_args['link_class'],
				'data-bp-nonce' => $delete_args['data-attr'],
			),
			'link_text'         => sprintf(
				'<span class="bp-screen-reader-text">%s</span><span class="delete-label">%s</span>',
				esc_html( $delete_args['data_bp_tooltip'] ),
				esc_html( $delete_args['data_bp_tooltip'] )
			),
		);
	}

	// Close comments related menu.
	if ( bboss_is_close_activity_comments_enabled() && bboss_activity_can_comment() ) {

		$closed_action_label     = esc_html__( 'Turn off commenting', 'buddyboss' );
		$closed_action_class     = 'close-activity-comment';
		$is_closed_comments      = bboss_is_activity_comments_closed( $activity_id );
		$closed_action_permitted = false;

		$check_args = array(
			'activity_id' => $activity_id,
			'action'      => $is_closed_comments ? 'unclose_comments' : 'close_comments',
		);

		$retval = bboss_activity_comments_close_action_allowed( $check_args );
		if ( 'allowed' === $retval ) {
			$closed_action_permitted = true;
		}

		if ( $is_closed_comments ) {
			$closed_action_label = esc_html__( 'Turn on commenting', 'buddyboss' );
			$closed_action_class = 'unclose-activity-comment';
		}

		if ( $closed_action_permitted ) {
			$buttons['close_comments'] = array(
				'id'                => 'close_comments',
				'component'         => 'activity',
				'parent_element'    => $parent_element,
				'parent_attr'       => $parent_attr,
				'must_be_logged_in' => true,
				'button_element'    => $button_element,
				'button_attr'       => array(
					'id'            => '',
					'href'          => '',
					'class'         => 'button item-button bp-secondary-action ' . $closed_action_class,
					'data-bp-nonce' => '',
				),
				'link_text'         => sprintf(
					'<span class="bp-screen-reader-text">%s</span><span class="delete-label">%s</span>',
					$closed_action_label,
					$closed_action_label
				),
			);
		}
	}

	// Download link for the medias and documents.
	$media_id = bboss_is_active( 'media' ) ? BBoss_Media::get_activity_media_id( $activity_id ) : 0;
	if ( ! empty( $media_id ) ) {
		$attachment_id = BBoss_Media::get_activity_attachment_id( $activity_id );
		if ( ! empty( $attachment_id ) ) {
			$media_privacy    = bboss_media_user_can_access( $media_id, 'photo' );
			$can_download_btn = true === (bool) $media_privacy['can_download'];
			if ( $can_download_btn ) {
				$download_url = bboss_media_download_link( $attachment_id, $media_id );
				if ( $download_url ) {
					// Button for media download.
					$buttons['activity_media_download'] = array(
						'id'                => 'activity_media_download',
						'component'         => 'activity',
						'parent_element'    => $parent_element,
						'parent_attr'       => $parent_attr,
						'must_be_logged_in' => true,
						'button_element'    => $button_element,
						'button_attr'       => array(
							'id'            => 'activity-media-download-' . $attachment_id,
							'href'          => esc_url( $download_url ),
							'class'         => 'button item-button bp-secondary-action activity-media-download cloud-download download-activity',
							'data-bp-nonce' => '',
						),
						'link_text'         => sprintf(
							'<span class="bp-screen-reader-text">%s</span><span class="download-label">%s</span>',
							esc_html__( 'Download', 'buddyboss' ),
							esc_html__( 'Download', 'buddyboss' )
						),
					);
				}
			}
		}
	}

	// @bbwt-com-start addons-media
	$video_id = bboss_is_active( 'video' ) ? BP_Video::get_activity_video_id( $activity_id ) : 0;
	if ( ! empty( $video_id ) ) {
		$attachment_id = BP_Video::get_activity_attachment_id( $activity_id );
		if ( ! empty( $attachment_id ) ) {
			$video_privacy    = bboss_media_user_can_access( $video_id, 'video' );
			$can_download_btn = true === (bool) $video_privacy['can_download'];
			if ( $can_download_btn ) {
				$download_url = bp_video_download_link( $attachment_id, $video_id );
				if ( $download_url ) {
					// Button for video download.
					$buttons['activity_video_download'] = array(
						'id'                => 'activity_video_download',
						'component'         => 'activity',
						'parent_element'    => $parent_element,
						'parent_attr'       => $parent_attr,
						'must_be_logged_in' => true,
						'button_element'    => $button_element,
						'button_attr'       => array(
							'id'            => 'activity-video-download-' . $attachment_id,
							'href'          => esc_url( $download_url ),
							'class'         => 'button item-button bp-secondary-action activity-video-download cloud-download',
							'data-bp-nonce' => '',
						),
						'link_text'         => sprintf(
							'<span class="bp-screen-reader-text">%s</span><span class="delete-label">%s</span>',
							esc_html__( 'Download', 'buddyboss' ),
							esc_html__( 'Download', 'buddyboss' )
						),
					);
				}
			}
		}
	}

	$document_id = bboss_is_active( 'document' ) ? BP_Document::get_activity_document_id( $activity_id ) : 0;
	if ( ! empty( $document_id ) ) {
		$attachment_id = BP_Document::get_activity_attachment_id( $activity_id );
		if ( ! empty( $attachment_id ) ) {
			$document_privacy = bboss_media_user_can_access( $document_id, 'document' );
			$can_download_btn = true === (bool) $document_privacy['can_download'];
			if ( $can_download_btn ) {
				$download_url = bp_document_download_link( $attachment_id, $document_id );
				if ( $download_url ) {
					// Button for document download.
					$buttons['activity_document_download'] = array(
						'id'                => 'activity_document_download',
						'component'         => 'activity',
						'parent_element'    => $parent_element,
						'parent_attr'       => $parent_attr,
						'must_be_logged_in' => true,
						'button_element'    => $button_element,
						'button_attr'       => array(
							'id'            => 'activity-document-download-' . $attachment_id,
							'href'          => esc_url( $download_url ),
							'class'         => 'button item-button bp-secondary-action activity-document-download cloud-download',
							'data-bp-nonce' => '',
						),
						'link_text'         => sprintf(
							'<span class="bp-screen-reader-text">%s</span><span class="delete-label">%s</span>',
							esc_html__( 'Download', 'buddyboss' ),
							esc_html__( 'Download', 'buddyboss' )
						),
					);
				}
			}
		}
	}
	// @bbwt-com-end addons-media

	$notification_type = bboss_activity_enabled_notification( 'bb_activity_comment', bboss_loggedin_user_id() );
	if ( ! empty( $notification_type ) && ! empty( array_filter( $notification_type ) ) && ( bboss_get_activity_user_id() === bboss_loggedin_user_id() || in_array( bboss_loggedin_user_id(), bboss_activity_get_comments_user_ids(), true ) ) ) {

		$unmute_action_class = 'bb-icon-bell-slash';
		$unmute_action_label = __( 'Turn off notifications', 'buddyboss' );

		if ( bboss_user_has_mute_notification( $activity_id, bboss_loggedin_user_id() ) ) {
			$unmute_action_class = 'bb-icon-bell';
			$unmute_action_label = __( 'Turn on notifications', 'buddyboss' );
		}

		$buttons['turn_on_off_notification'] = array(
			'id'                => 'turn_on_off_notification',
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'button_attr'       => array(
				'href'  => '',
				'class' => 'button edit bp-secondary-action bp-tooltip ' . $unmute_action_class,
				'title' => $unmute_action_label,
			),
			'link_text'         => sprintf(
				'<span class="bp-screen-reader-text">%1$s</span><span class="turn-off-notification-label">%2$s</span>',
				$unmute_action_label,
				$unmute_action_label
			),
		);
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyBoss 1.7.2
	 * @since BuddyBoss 3.4.0 Added the `$context` parameter.
	 *
	 * @param array $buttons     The list of buttons.
	 * @param int   $activity_id The current activity ID.
	 * @param array $context     Button layout context: activity_type,
	 *                           parent_element, parent_attr, button_element.
	 */
	$buttons_group = apply_filters( 'bb_nouveau_get_activity_entry_bubble_buttons', $buttons, $activity_id, compact( 'activity_type', 'parent_element', 'parent_attr', 'button_element' ) );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->activity->entry_buttons ) || ! is_a( bboss_nouveau()->activity->entry_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                                 = true;
		bboss_nouveau()->activity->entry_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first entry, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->activity->entry_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->activity->entry_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	// Remove the Delete button if the user can't delete.
	if ( ! bboss_activity_user_can_delete() ) {
		unset( $return['activity_delete'] );
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyBoss 1.7.2
	 *
	 * @param array $return      The list of buttons ordered.
	 * @param int   $activity_id The current activity ID.
	 */
	do_action_ref_array( 'bb_nouveau_return_activity_entry_bubble_buttons', array( &$return, $activity_id ) );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_entry_bubble_buttons' ) && ! function_exists( 'bb_nouveau_get_activity_entry_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_entry_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_entry_bubble_buttons() instead.
	 */
	function bb_nouveau_get_activity_entry_bubble_buttons( $args ) {
		return bboss_nouveau_get_activity_entry_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons for the activity comments
 *
 * @since BuddyBoss 1.7.3
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_activity_comment_bubble_buttons( $args = array() ) {
	$output = join( ' ', bboss_nouveau_get_activity_comment_bubble_buttons( $args ) );

	ob_start();
	/**
	 * Fires after the default comment action options display.
	 *
	 * @since BuddyBoss 1.7.3
	 */
	do_action( 'bp_activity_comment_bubble_options' );

	$output      .= ob_get_clean();
	$has_content = trim( $output, ' ' );

	if ( ! $has_content ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'container_classes' => array( 'bb-activity-more-options-wrap' ) );
	}

	ob_start();
	bboss_get_template_part( 'common/more-options-view' );
	$template_part_content = ob_get_clean();

	$output = sprintf(
		'<span class="bb-activity-more-options-action" data-balloon-pos="up" data-balloon="%1$s">
		<i class="bb-icon-f bb-icon-ellipsis-h"></i>
		</span>
		<div class="bb-activity-more-options bb_more_dropdown">
			%2$s
			%3$s
		</div>
		<div class="bb_more_dropdown_overlay"></div>',
		esc_html__( 'More Options', 'buddyboss' ),
		$template_part_content,
		$output
	);

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_bubble_buttons' ) && ! function_exists( 'bb_nouveau_activity_comment_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_bubble_buttons() instead.
	 */
	function bb_nouveau_activity_comment_bubble_buttons( $args = array() ) {
		return bboss_nouveau_activity_comment_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the top action buttons for the activity comments
 *
 * @since BuddyBoss 1.7.3
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 *
 * @return array
 */
function bboss_nouveau_get_activity_comment_bubble_buttons( $args ) {

	$buttons = array();

	if ( ! isset( $GLOBALS['activities_template'] ) ) {
		return $buttons;
	}

	$activity_comment_id = bboss_get_activity_comment_id();
	$activity_id         = bboss_get_activity_id();
	$current_comment     = bboss_activity_current_comment();

	if ( ! $activity_comment_id || ! $activity_id ) {
		return $buttons;
	}

	/*
	 * If the 'container' is set to 'ul'
	 * set a var $parent_element to li
	 * otherwise simply pass any value found in args
	 * or set var false.
	 */
	if ( ! empty( $args['container'] ) && 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	} else {
		$parent_element = false;
	}

	$parent_attr = ( ! empty( $args['parent_attr'] ) ) ? $args['parent_attr'] : array();

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor).
	 */
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	} else {
		$button_element = 'a';
	}

	$buttons = array();

	if ( 'activity_comment' === $current_comment->type && bboss_activity_comment_user_can_edit() && bboss_is_activity_comment_edit_enabled() ) {
		$buttons['activity_comment_edit'] = array(
			'id'                => 'activity_comment_edit',
			'position'          => 30,
			'component'         => 'activity',
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'must_be_logged_in' => true,
			'button_element'    => $button_element,
			'button_attr'       => array(
				'href'  => '#',
				'class' => 'edit acomment-edit bp-secondary-action',
				'title' => __( 'Edit Comment', 'buddyboss' ),
			),
			'link_text'         => sprintf(
				'<span class="bp-screen-reader-text">%1$s</span><span class="edit-label">%2$s</span>',
				__( 'Edit Comment', 'buddyboss' ),
				__( 'Edit', 'buddyboss' )
			),
		);
	}

	if ( bboss_is_active( 'moderation' ) ) {
		$buttons['activity_comment_report'] = bboss_activity_comment_get_report_link(
			array(
				'parent_element' => $parent_element,
				'parent_attr'    => $parent_attr,
				'button_element' => $button_element,
			)
		);
	}

	// If button element set add nonce link to data-attr attr
	if ( 'button' === $button_element ) {
		$buttons['activity_comment_reply']['button_attr']['data-bp-act-reply-nonce']         = sprintf( '#acomment-%s', $activity_comment_id );
	} else {
		$buttons['activity_comment_reply']['button_attr']['href']  = sprintf( '#acomment-%s', $activity_comment_id );
	}

	if ( bboss_activity_user_can_delete() ) {

		$buttons['activity_comment_delete'] = array(
			'id'                => 'activity_comment_delete',
			'component'         => 'activity',
			'must_be_logged_in' => true,
			'parent_element'    => $parent_element,
			'parent_attr'       => $parent_attr,
			'button_element'    => $button_element,
			'link_text'         => esc_html__( 'Delete', 'buddyboss' ),
			'button_attr'       => array(
				'class' => 'delete acomment-delete confirm bp-secondary-action',
				'rel'   => 'nofollow',
			),
		);

		// If button element set add nonce link to data-attr attr.
		if ( 'button' === $button_element ) {
			$buttons['activity_comment_delete']['button_attr']['data-bp-act-reply-delete-nonce'] = bboss_get_activity_comment_delete_link();
		} else {
			$buttons['activity_comment_delete']['button_attr']['href'] = bboss_get_activity_comment_delete_link();
		}
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyBoss 1.7.3
	 *
	 * @param array $buttons             The list of buttons.
	 * @param int   $activity_comment_id The current activity comment ID.
	 * @param int   $activity_id         The current activity ID.
	 */
	$buttons_group = apply_filters( 'bb_nouveau_get_activity_comment_bubble_buttons', $buttons, $activity_comment_id, $activity_id );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first comment of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->activity->comment_buttons ) || ! is_a( bboss_nouveau()->activity->comment_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                                   = true;
		bboss_nouveau()->activity->comment_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first comment, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->activity->comment_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->activity->comment_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyBoss 1.7.3
	 *
	 * @param array $return              The list of buttons ordered.
	 * @param int   $activity_comment_id The current activity comment ID.
	 * @param int   $activity_id         The current activity ID.
	 */
	do_action_ref_array(
		'bb_nouveau_return_activity_comment_bubble_buttons',
		array(
			&$return,
			$activity_comment_id,
			$activity_id,
		)
	);

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_comment_bubble_buttons' ) && ! function_exists( 'bb_nouveau_get_activity_comment_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_comment_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_comment_bubble_buttons() instead.
	 */
	function bb_nouveau_get_activity_comment_bubble_buttons( $args ) {
		return bboss_nouveau_get_activity_comment_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity comment timestamp into the bp-timestamp attribute.
 *
 * @since BuddyBoss 2.4.40
 */
function bboss_nouveau_activity_comment_timestamp() {
	echo esc_attr( bboss_nouveau_get_activity_comment_timestamp() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_timestamp' ) && ! function_exists( 'bb_nouveau_activity_comment_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_timestamp() instead.
	 */
	function bb_nouveau_activity_comment_timestamp() {
		return bboss_nouveau_activity_comment_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity comment timestamp.
 *
 * @since BuddyBoss 2.4.40
 *
 * @return integer The Activity comment timestamp.
 */
function bboss_nouveau_get_activity_comment_timestamp() {
	/**
	 * Filter here to edit the activity comment timestamp.
	 *
	 * @since BuddyBoss 2.4.40
	 *
	 * @param integer $value The Activity comment timestamp.
	 */
	return apply_filters( 'bb_nouveau_get_activity_comment_timestamp', strtotime( bboss_get_activity_comment_date_recorded() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_comment_timestamp' ) && ! function_exists( 'bb_nouveau_get_activity_comment_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_comment_timestamp()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_comment_timestamp() instead.
	 */
	function bb_nouveau_get_activity_comment_timestamp() {
		return bboss_nouveau_get_activity_comment_timestamp();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity comment edit data.
 *
 * @since BuddyBoss 2.4.40
 */
function bboss_nouveau_edit_activity_comment_data() {
	echo bboss_nouveau_get_edit_activity_comment_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Return value is htmlentities-encoded JSON.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_edit_activity_comment_data' ) && ! function_exists( 'bb_nouveau_edit_activity_comment_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_edit_activity_comment_data()}.
	 *
	 * @deprecated Use bboss_nouveau_edit_activity_comment_data() instead.
	 */
	function bb_nouveau_edit_activity_comment_data() {
		return bboss_nouveau_edit_activity_comment_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity comment edit data.
 *
 * @since BuddyBoss 2.4.40
 *
 * @return string The Activity comment edit data.
 */
function bboss_nouveau_get_edit_activity_comment_data() {
	return htmlentities( wp_json_encode( bboss_activity_comment_get_edit_data( bboss_get_activity_comment_id() ) ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_edit_activity_comment_data' ) && ! function_exists( 'bb_nouveau_get_edit_activity_comment_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_edit_activity_comment_data()}.
	 *
	 * @deprecated Use bboss_nouveau_get_edit_activity_comment_data() instead.
	 */
	function bb_nouveau_get_edit_activity_comment_data() {
		return bboss_nouveau_get_edit_activity_comment_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get edited activity comment log.
 *
 * @since BuddyBoss 2.4.40
 *
 * @param int  $activity_comment_id Activity comment id.
 * @param bool $echo                Whether to print or not.
 *
 * @return string text.
 */
function bboss_nouveau_activity_comment_is_edited( $activity_comment_id = 0, $echo = false ) {
	$activity_comment_text = '';

	if ( empty( $activity_comment_id ) ) {
		$activity_comment_id = bboss_get_activity_comment_id();
	}

	if ( empty( $activity_comment_id ) ) {
		return $activity_comment_text;
	}

	$activity_metas = bboss_activity_get_metadata( $activity_comment_id );
	$is_edited      = $activity_metas['_is_edited'][0] ?? '';

	if ( $is_edited ) {
		$activity_comment_text = '<span class="bb-activity-edited-text" data-balloon-pos="up" data-balloon="' . esc_attr( bboss_core_time_since( $is_edited ) ) . '"> ' . __( '(edited)', 'buddyboss' ) . ' </span>';
	}

	$rendered_text = apply_filters( 'bb_nouveau_activity_comment_is_edited', $activity_comment_text, $activity_comment_id );

	if ( $echo ) {
		echo wp_kses_post( $rendered_text );
	} else {
		return $rendered_text;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_is_edited' ) && ! function_exists( 'bb_nouveau_activity_comment_is_edited' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_is_edited()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_is_edited() instead.
	 */
	function bb_nouveau_activity_comment_is_edited( $activity_comment_id = 0, $echo = false ) {
		return bboss_nouveau_activity_comment_is_edited( $activity_comment_id, $echo );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity loading state progress bar.
 *
 * @since BuddyBoss 2.5.80
 */
function bboss_activity_load_progress_bar_state() {
	?>
	<div class="activity-sync-loader">
		<div class="activity-sync-bar"></div>
		<div class="activity-sync-progress inc"></div>
		<div class="activity-sync-progress dec"></div>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_load_progress_bar_state' ) && ! function_exists( 'bb_activity_load_progress_bar_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_load_progress_bar_state()}.
	 *
	 * @deprecated Use bboss_activity_load_progress_bar_state() instead.
	 */
	function bb_activity_load_progress_bar_state() {
		return bboss_activity_load_progress_bar_state();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Activity comment action meta data.
 *
 * @since BuddyBoss 2.5.80
 */
function bboss_nouveau_activity_comment_meta() {
	echo bboss_nouveau_get_activity_comment_meta(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped comment meta markup (esc_url/esc_attr/esc_html per value); wp_kses_post() strips the datetime attribute from the time-since <span>.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_activity_comment_meta' ) && ! function_exists( 'bp_nouveau_activity_comment_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_activity_comment_meta()}.
	 *
	 * @deprecated Use bboss_nouveau_activity_comment_meta() instead.
	 */
	function bp_nouveau_activity_comment_meta() {
		return bboss_nouveau_activity_comment_meta();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Activity comment action meta data.
 *
 * @since BuddyBoss 2.5.80
 */
function bboss_nouveau_get_activity_comment_meta() {

	/**
	 * Filter to the activity comment meta data.
	 *
	 * @since BuddyBoss 2.5.80
	 *
	 * @param string $value HTML Output
	 */
	return apply_filters(
		'bp_nouveau_get_activity_comment_meta',
		sprintf(
			/* translators: 1: activity permalink, 2: activity recorded date, 3: activity timestamp, 4: activity timestamp, 5: activity human time since */
			__( '<a href="%1$s" class="activity-time-since"><span class="time-since" datetime="%2$s" data-bp-timestamp="%3$d" data-livestamp="%4$s">%5$s</span></a>', 'buddyboss' ),
			esc_url( bboss_get_activity_comment_permalink() ),
			esc_attr( bboss_get_activity_comment_date_recorded_raw() ),
			esc_attr( strtotime( bboss_get_activity_comment_date_recorded_raw() ) ),
			esc_attr( bboss_core_get_iso8601_date( bboss_get_activity_comment_date_recorded_raw() ) ),
			esc_attr( bboss_core_time_since( bboss_get_activity_comment_date_recorded() ) )
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_activity_comment_meta' ) && ! function_exists( 'bp_nouveau_get_activity_comment_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_activity_comment_meta()}.
	 *
	 * @deprecated Use bboss_nouveau_get_activity_comment_meta() instead.
	 */
	function bp_nouveau_get_activity_comment_meta() {
		return bboss_nouveau_get_activity_comment_meta();
	}
}
// @bbwt-com-end compat-layer

