<?php

/**
 * Main Forums BuddyBoss Class
 *
 * @package BuddyBoss\Forums
 * @todo    maybe move to BuddyBoss Forums once bbPress 1.1 can be removed
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/** BuddyBoss Helpers ********************************************************/

/**
 * Return Forums' component name/ID ('forums' by default)
 *
 * This is used primarily for Notifications integration.
 *
 * @since bbPress (r5232)
 * @return string
 */
function bboss_bbp_get_component_name() {

	// Use existing ID.
	if ( ! empty( bboss_forums()->extend->buddypress->id ) ) {
		$retval = bboss_forums()->extend->buddypress->id;

		// Use default.
	} else {
		$retval = 'forums';
	}

	return apply_filters( 'bbp_get_component_name', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_component_name' ) && ! function_exists( 'bbp_get_component_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_component_name()}.
	 *
	 * @deprecated Use bboss_bbp_get_component_name() instead.
	 */
	function bbp_get_component_name() {
		return bboss_bbp_get_component_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter the current Forums user ID with the current BuddyBoss user ID
 *
 * @since bbPress (r3552)
 *
 * @param int  $user_id
 * @param bool $displayed_user_fallback
 * @param bool $current_user_fallback
 *
 * @return int User ID
 */
function bboss_bbp_filter_user_id( $user_id = 0, $displayed_user_fallback = true, $current_user_fallback = false ) {

	// Define local variable.
	$bbp_user_id = 0;

	// Get possible user ID's.
	$did = bboss_displayed_user_id();
	$lid = bboss_loggedin_user_id();

	// Easy empty checking.
	if ( ! empty( $user_id ) && is_numeric( $user_id ) ) {
		$bbp_user_id = $user_id;
		// Currently viewing or editing a user.
	} elseif ( ( true === $displayed_user_fallback ) && ! empty( $did ) ) {
		$bbp_user_id = $did;
		// Maybe fallback on the current_user ID.
	} elseif ( ( true === $current_user_fallback ) && ! empty( $lid ) ) {
		$bbp_user_id = $lid;
	}

	return $bbp_user_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_user_id' ) && ! function_exists( 'bbp_filter_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_user_id()}.
	 *
	 * @deprecated Use bboss_bbp_filter_user_id() instead.
	 */
	function bbp_filter_user_id( $user_id = 0, $displayed_user_fallback = true, $current_user_fallback = false ) {
		return bboss_bbp_filter_user_id( $user_id, $displayed_user_fallback, $current_user_fallback );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bbp_get_user_id', 'bbp_filter_user_id', 10, 3 );

/**
 * Filter the Forums is_single_user function with BuddyBoss equivalent
 *
 * @since bbPress (r3552)
 *
 * @param bool $is Optional. Default false
 *
 * @return bool True if viewing single user, false if not
 */
function bboss_bbp_filter_is_single_user( $is = false ) {
	if ( ! empty( $is ) ) {
		return $is;
	}

	return bboss_is_user();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_is_single_user' ) && ! function_exists( 'bbp_filter_is_single_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_is_single_user()}.
	 *
	 * @deprecated Use bboss_bbp_filter_is_single_user() instead.
	 */
	function bbp_filter_is_single_user( $is = false ) {
		return bboss_bbp_filter_is_single_user( $is );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bbp_is_single_user', 'bbp_filter_is_single_user', 10, 1 );

/**
 * Filter the Forums is_user_home function with BuddyBoss equivalent
 *
 * @since bbPress (r3552)
 *
 * @param bool $is Optional. Default false
 *
 * @return bool True if viewing single user, false if not
 */
function bboss_bbp_filter_is_user_home( $is = false ) {
	if ( ! empty( $is ) ) {
		return $is;
	}

	return bboss_is_my_profile();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_is_user_home' ) && ! function_exists( 'bbp_filter_is_user_home' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_is_user_home()}.
	 *
	 * @deprecated Use bboss_bbp_filter_is_user_home() instead.
	 */
	function bbp_filter_is_user_home( $is = false ) {
		return bboss_bbp_filter_is_user_home( $is );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bbp_is_user_home', 'bbp_filter_is_user_home', 10, 1 );

/**
 * Add the topic title to the <title> if viewing a single group forum topic
 *
 * @since bbPress (r5161)
 *
 * @param string $old_title (Not used)
 * @param string $sep       The separator to use
 *
 * @param string $new_title The title to filter
 *
 * @return string The possibly modified title
 */
function bboss_bbp_filter_modify_page_title( $new_title = '', $old_title = '', $sep = '' ) {

	// Only filter if group forums are active.
	if ( bboss_bbp_is_group_forums_active() ) {

		// Only filter for single group forum topics.
		if ( bboss_is_group_forum_topic() || bboss_is_group_forum_topic_edit() ) {

			// Get the topic.
			$topic = get_posts(
				array(
					'name'                   => bboss_action_variable( 1 ),
					'post_status'            => 'publish',
					'post_type'              => bboss_bbp_get_topic_post_type(),
					'numberposts'            => 1,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			// Add the topic title to the <title>.
			$new_title .= bboss_bbp_get_topic_title( $topic[0]->ID ) . ' ' . $sep . ' ';
		}
	}

	// Return the title.
	return $new_title;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_modify_page_title' ) && ! function_exists( 'bbp_filter_modify_page_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_modify_page_title()}.
	 *
	 * @deprecated Use bboss_bbp_filter_modify_page_title() instead.
	 */
	function bbp_filter_modify_page_title( $new_title = '', $old_title = '', $sep = '' ) {
		return bboss_bbp_filter_modify_page_title( $new_title, $old_title, $sep );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_modify_page_title', 'bbp_filter_modify_page_title', 10, 3 );

/** BuddyBoss Screens ********************************************************/

/**
 * Hook Forums topics template into plugins template
 *
 * @since bbPress (r3552)
 *
 * @uses  add_action() To add the content hook
 * @uses  bboss_core_load_template() To load the plugins template
 */
function bboss_bbp_member_forums_screen_topics() {
	add_action( 'bp_template_content', 'bbp_member_forums_topics_content' );
	bboss_core_load_template( apply_filters( 'bbp_member_forums_screen_topics', 'members/single/plugins' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_screen_topics' ) && ! function_exists( 'bbp_member_forums_screen_topics' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_screen_topics()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_screen_topics() instead.
	 */
	function bbp_member_forums_screen_topics() {
		return bboss_bbp_member_forums_screen_topics();
	}
}
// @bbwt-com-end compat-layer


/**
 * Hook Forums replies template into plugins template
 *
 * @since bbPress (r3552)
 *
 * @uses  add_action() To add the content hook
 * @uses  bboss_core_load_template() To load the plugins template
 */
function bboss_bbp_member_forums_screen_replies() {
	add_action( 'bp_template_content', 'bbp_member_forums_replies_content' );
	bboss_core_load_template( apply_filters( 'bbp_member_forums_screen_replies', 'members/single/plugins' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_screen_replies' ) && ! function_exists( 'bbp_member_forums_screen_replies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_screen_replies()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_screen_replies() instead.
	 */
	function bbp_member_forums_screen_replies() {
		return bboss_bbp_member_forums_screen_replies();
	}
}
// @bbwt-com-end compat-layer


/**
 * Hook Forums favorites template into plugins template
 *
 * @since bbPress (r3552)
 *
 * @uses  add_action() To add the content hook
 * @uses  bboss_core_load_template() To load the plugins template
 */
function bboss_bbp_member_forums_screen_favorites() {
	add_action( 'bp_template_content', 'bbp_member_forums_favorites_content' );
	bboss_core_load_template( apply_filters( 'bbp_member_forums_screen_favorites', 'members/single/plugins' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_screen_favorites' ) && ! function_exists( 'bbp_member_forums_screen_favorites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_screen_favorites()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_screen_favorites() instead.
	 */
	function bbp_member_forums_screen_favorites() {
		return bboss_bbp_member_forums_screen_favorites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Hook Forums subscriptions template into plugins template
 *
 * @since bbPress (r3552)
 *
 * @uses  add_action() To add the content hook
 * @uses  bboss_core_load_template() To load the plugins template
 */
function bboss_bbp_member_forums_screen_subscriptions() {
	add_action( 'bp_template_content', 'bbp_member_forums_subscriptions_content' );
	bboss_core_load_template( apply_filters( 'bbp_member_forums_screen_subscriptions', 'members/single/plugins' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_screen_subscriptions' ) && ! function_exists( 'bbp_member_forums_screen_subscriptions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_screen_subscriptions()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_screen_subscriptions() instead.
	 */
	function bbp_member_forums_screen_subscriptions() {
		return bboss_bbp_member_forums_screen_subscriptions();
	}
}
// @bbwt-com-end compat-layer


/** BuddyBoss Templates ******************************************************/

/**
 * Get the topics created template part
 *
 * @since bbPress (r3552)
 *
 * @uses  bboss_bbp_get_template_part()s
 */
function bboss_bbp_member_forums_topics_content() {
	?>
	<div id="bbpress-forums">
		<?php bboss_bbp_get_template_part( 'user', 'topics-created' ); ?>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_topics_content' ) && ! function_exists( 'bbp_member_forums_topics_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_topics_content()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_topics_content() instead.
	 */
	function bbp_member_forums_topics_content() {
		return bboss_bbp_member_forums_topics_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the topics replied to template part
 *
 * @since bbPress (r3552)
 *
 * @uses  bboss_bbp_get_template_part()
 */
function bboss_bbp_member_forums_replies_content() {
	?>
	<div id="bbpress-forums">
		<?php bboss_bbp_get_template_part( 'user', 'replies-created' ); ?>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_replies_content' ) && ! function_exists( 'bbp_member_forums_replies_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_replies_content()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_replies_content() instead.
	 */
	function bbp_member_forums_replies_content() {
		return bboss_bbp_member_forums_replies_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the topics favorited template part
 *
 * @since bbPress (r3552)
 *
 * @uses  bboss_bbp_get_template_part()
 */
function bboss_bbp_member_forums_favorites_content() {
	?>
	<div id="bbpress-forums">
		<?php bboss_bbp_get_template_part( 'user', 'favorites' ); ?>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_favorites_content' ) && ! function_exists( 'bbp_member_forums_favorites_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_favorites_content()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_favorites_content() instead.
	 */
	function bbp_member_forums_favorites_content() {
		return bboss_bbp_member_forums_favorites_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the topics subscribed template part
 *
 * @since bbPress (r3552)
 *
 * @uses  bboss_bbp_get_template_part()
 */
function bboss_bbp_member_forums_subscriptions_content() {
	?>
	<div id="bbpress-forums">
		<?php bboss_bbp_get_template_part( 'user', 'subscriptions' ); ?>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_member_forums_subscriptions_content' ) && ! function_exists( 'bbp_member_forums_subscriptions_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_member_forums_subscriptions_content()}.
	 *
	 * @deprecated Use bboss_bbp_member_forums_subscriptions_content() instead.
	 */
	function bbp_member_forums_subscriptions_content() {
		return bboss_bbp_member_forums_subscriptions_content();
	}
}
// @bbwt-com-end compat-layer


/** Forum/Group Sync **********************************************************/

/**
 * These functions are used to keep the many-to-many relationships between
 * groups and forums synchronized. Each forum and group stores ponters to each
 * other in their respective meta. This way if a group or forum is deleted
 * their associattions can be updated without much effort.
 */

/**
 * Get forum ID's for a group
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_get_group_forum_ids( $group_id = 0 ) {

	// Assume no forums.
	$forum_ids = array();

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get the forums.
	if ( ! empty( $group_id ) ) {
		$forum_ids = bboss_groups_get_groupmeta( $group_id, 'forum_id' );
	}

	// Make sure result is an array.
	if ( ! is_array( $forum_ids ) ) {
		$forum_ids = (array) $forum_ids;
	}

	// Trim out any empty array items.
	$forum_ids = array_filter( $forum_ids );

	return (array) apply_filters( 'bbp_get_group_forum_ids', $forum_ids, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_group_forum_ids' ) && ! function_exists( 'bbp_get_group_forum_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_group_forum_ids()}.
	 *
	 * @deprecated Use bboss_bbp_get_group_forum_ids() instead.
	 */
	function bbp_get_group_forum_ids( $group_id = 0 ) {
		return bboss_bbp_get_group_forum_ids( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get group ID's for a forum
 *
 * @since bbPress (r3653)
 *
 * @param type $forum_id
 */
function bboss_bbp_get_forum_group_ids( $forum_id = 0 ) {

	// Assume no forums.
	$group_ids = array();

	// Use current group if none is set.
	if ( empty( $forum_id ) ) {
		$forum_id = bboss_bbp_get_forum_id();
	}

	// Get the forums.
	if ( ! empty( $forum_id ) ) {
		$group_ids = get_post_meta( $forum_id, '_bbp_group_ids', true );
	}

	// Make sure result is an array.
	if ( ! is_array( $group_ids ) ) {
		$group_ids = (array) $group_ids;
	}

	// Trim out any empty array items.
	$group_ids = array_filter( $group_ids );

	return (array) apply_filters( 'bbp_get_forum_group_ids', $group_ids, $forum_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_forum_group_ids' ) && ! function_exists( 'bbp_get_forum_group_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_forum_group_ids()}.
	 *
	 * @deprecated Use bboss_bbp_get_forum_group_ids() instead.
	 */
	function bbp_get_forum_group_ids( $forum_id = 0 ) {
		return bboss_bbp_get_forum_group_ids( $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get forum ID's for a group
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_update_group_forum_ids( $group_id = 0, $forum_ids = array() ) {

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Trim out any empties.
	$forum_ids = array_filter( $forum_ids );

	// Get the forums.
	return bboss_groups_update_groupmeta( $group_id, 'forum_id', $forum_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_update_group_forum_ids' ) && ! function_exists( 'bbp_update_group_forum_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_update_group_forum_ids()}.
	 *
	 * @deprecated Use bboss_bbp_update_group_forum_ids() instead.
	 */
	function bbp_update_group_forum_ids( $group_id = 0, $forum_ids = array() ) {
		return bboss_bbp_update_group_forum_ids( $group_id, $forum_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update group ID's for a forum
 *
 * @since bbPress (r3653)
 *
 * @param type $forum_id
 */
function bboss_bbp_update_forum_group_ids( $forum_id = 0, $group_ids = array() ) {
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Trim out any empties.
	$group_ids = array_filter( $group_ids );

	// Get the forums.
	return update_post_meta( $forum_id, '_bbp_group_ids', $group_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_update_forum_group_ids' ) && ! function_exists( 'bbp_update_forum_group_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_update_forum_group_ids()}.
	 *
	 * @deprecated Use bboss_bbp_update_forum_group_ids() instead.
	 */
	function bbp_update_forum_group_ids( $forum_id = 0, $group_ids = array() ) {
		return bboss_bbp_update_forum_group_ids( $forum_id, $group_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add a group to a forum
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_add_group_id_to_forum( $forum_id = 0, $group_id = 0 ) {

	// Validate forum_id.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get current group IDs.
	$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );

	// Maybe update the groups forums.
	if ( ! in_array( $group_id, $group_ids ) ) {
		$group_ids[] = $group_id;

		return bboss_bbp_update_forum_group_ids( $forum_id, $group_ids );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_add_group_id_to_forum' ) && ! function_exists( 'bbp_add_group_id_to_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_add_group_id_to_forum()}.
	 *
	 * @deprecated Use bboss_bbp_add_group_id_to_forum() instead.
	 */
	function bbp_add_group_id_to_forum( $forum_id = 0, $group_id = 0 ) {
		return bboss_bbp_add_group_id_to_forum( $forum_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove a forum from a group
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_add_forum_id_to_group( $group_id = 0, $forum_id = 0 ) {

	// Validate forum_id.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get current group IDs.
	$forum_ids = bboss_bbp_get_group_forum_ids( $group_id );

	// Maybe update the groups forums.
	if ( ! in_array( $forum_id, $forum_ids ) ) {
		$forum_ids[] = $forum_id;

		return bboss_bbp_update_group_forum_ids( $group_id, $forum_ids );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_add_forum_id_to_group' ) && ! function_exists( 'bbp_add_forum_id_to_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_add_forum_id_to_group()}.
	 *
	 * @deprecated Use bboss_bbp_add_forum_id_to_group() instead.
	 */
	function bbp_add_forum_id_to_group( $group_id = 0, $forum_id = 0 ) {
		return bboss_bbp_add_forum_id_to_group( $group_id, $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove a group from a forum
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_remove_group_id_from_forum( $forum_id = 0, $group_id = 0 ) {

	// Validate forum_id.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get current group IDs.
	$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );

	// Maybe update the groups forums.
	if ( in_array( $group_id, $group_ids, true ) ) {
		$group_ids = array_diff( array_values( $group_ids ), (array) $group_id );
		bboss_update_last_group_forum_associations( $group_id, $forum_id );
		return bboss_bbp_update_forum_group_ids( $forum_id, $group_ids );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_group_id_from_forum' ) && ! function_exists( 'bbp_remove_group_id_from_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_group_id_from_forum()}.
	 *
	 * @deprecated Use bboss_bbp_remove_group_id_from_forum() instead.
	 */
	function bbp_remove_group_id_from_forum( $forum_id = 0, $group_id = 0 ) {
		return bboss_bbp_remove_group_id_from_forum( $forum_id, $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove a forum from a group
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_remove_forum_id_from_group( $group_id = 0, $forum_id = 0 ) {

	// Validate forum_id.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get current group IDs.
	$forum_ids = bboss_bbp_get_group_forum_ids( $group_id );

	// Maybe update the groups forums.
	if ( in_array( $forum_id, $forum_ids, true ) ) {
		$forum_ids = array_diff( array_values( $forum_ids ), (array) $forum_id );
		bboss_update_last_group_forum_associations( $group_id, $forum_id );
		return bboss_bbp_update_group_forum_ids( $group_id, $forum_ids );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_forum_id_from_group' ) && ! function_exists( 'bbp_remove_forum_id_from_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_forum_id_from_group()}.
	 *
	 * @deprecated Use bboss_bbp_remove_forum_id_from_group() instead.
	 */
	function bbp_remove_forum_id_from_group( $group_id = 0, $forum_id = 0 ) {
		return bboss_bbp_remove_forum_id_from_group( $group_id, $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove a group from aall forums
 *
 * @since bbPress (r3653)
 *
 * @param type $group_id
 */
function bboss_bbp_remove_group_id_from_all_forums( $group_id = 0 ) {

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get current group IDs.
	$forum_ids = bboss_bbp_get_group_forum_ids( $group_id );

	// Loop through forums and remove this group from each one.
	foreach ( (array) $forum_ids as $forum_id ) {
		bboss_bbp_remove_group_id_from_forum( $group_id, $forum_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_group_id_from_all_forums' ) && ! function_exists( 'bbp_remove_group_id_from_all_forums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_group_id_from_all_forums()}.
	 *
	 * @deprecated Use bboss_bbp_remove_group_id_from_all_forums() instead.
	 */
	function bbp_remove_group_id_from_all_forums( $group_id = 0 ) {
		return bboss_bbp_remove_group_id_from_all_forums( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove a forum from all groups
 *
 * @since bbPress (r3653)
 *
 * @param type $forum_id
 */
function bboss_bbp_remove_forum_id_from_all_groups( $forum_id = 0 ) {

	// Validate.
	$forum_id  = bboss_bbp_get_forum_id( $forum_id );
	$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );

	// Loop through groups and remove this forum from each one.
	foreach ( (array) $group_ids as $group_id ) {
		bboss_bbp_remove_forum_id_from_group( $forum_id, $group_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_forum_id_from_all_groups' ) && ! function_exists( 'bbp_remove_forum_id_from_all_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_forum_id_from_all_groups()}.
	 *
	 * @deprecated Use bboss_bbp_remove_forum_id_from_all_groups() instead.
	 */
	function bbp_remove_forum_id_from_all_groups( $forum_id = 0 ) {
		return bboss_bbp_remove_forum_id_from_all_groups( $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return true if a forum is a group forum
 *
 * @since bbPress (r4571)
 *
 * @param int $forum_id
 *
 * @return bool True if it is a group forum, false if not
 * @uses  bboss_bbp_get_forum_group_ids() To get the forum's group ids
 * @uses  apply_filters() Calls 'bbp_forum_is_group_forum' with the forum id
 * @uses  bboss_bbp_get_forum_id() To get the forum id
 */
function bboss_bbp_is_forum_group_forum( $forum_id = 0 ) {

	// Validate.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Check for group ID's.
	$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );

	// Check if the forum has groups.
	$retval = (bool) ! empty( $group_ids );

	return (bool) apply_filters( 'bbp_is_forum_group_forum', $retval, $forum_id, $group_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_forum_group_forum' ) && ! function_exists( 'bbp_is_forum_group_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_forum_group_forum()}.
	 *
	 * @deprecated Use bboss_bbp_is_forum_group_forum() instead.
	 */
	function bbp_is_forum_group_forum( $forum_id = 0 ) {
		return bboss_bbp_is_forum_group_forum( $forum_id );
	}
}
// @bbwt-com-end compat-layer


/*** Group Member Status ******************************************************/

/**
 * Is the current user an admin of the current group
 *
 * @since bbPress (r4632)
 *
 * @return bool If current user is an admin of the current group
 * @uses  bboss_is_group()
 * @uses  bboss_forums()
 * @uses  get_current_user_id()
 * @uses  bboss_get_current_group_id()
 * @uses  bboss_groups_is_user_admin()
 * @uses  is_user_logged_in()
 */
function bboss_bbp_group_is_admin() {

	// Bail if user is not logged in or not looking at a group.
	if ( ! is_user_logged_in() || ! bboss_is_group() ) {
		return false;
	}

	$bbp = bboss_forums();

	// Set the global if not set.
	if ( ! isset( $bbp->current_user->is_group_admin ) ) {
		$bbp->current_user->is_group_admin = bboss_groups_is_user_admin( get_current_user_id(), bboss_get_current_group_id() );
	}

	// Return the value.
	return (bool) $bbp->current_user->is_group_admin;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_group_is_admin' ) && ! function_exists( 'bbp_group_is_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_group_is_admin()}.
	 *
	 * @deprecated Use bboss_bbp_group_is_admin() instead.
	 */
	function bbp_group_is_admin() {
		return bboss_bbp_group_is_admin();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current user a moderator of the current group
 *
 * @since bbPress (r4632)
 *
 * @return bool If current user is a moderator of the current group
 * @uses  bboss_is_group()
 * @uses  bboss_forums()
 * @uses  get_current_user_id()
 * @uses  bboss_get_current_group_id()
 * @uses  bboss_groups_is_user_admin()
 * @uses  is_user_logged_in()
 */
function bboss_bbp_group_is_mod() {

	// Bail if user is not logged in or not looking at a group.
	if ( ! is_user_logged_in() || ! bboss_is_group() ) {
		return false;
	}

	$bbp = bboss_forums();

	// Set the global if not set.
	if ( ! isset( $bbp->current_user->is_group_mod ) ) {
		$bbp->current_user->is_group_mod = bboss_groups_is_user_mod( get_current_user_id(), bboss_get_current_group_id() );
	}

	// Return the value.
	return (bool) $bbp->current_user->is_group_mod;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_group_is_mod' ) && ! function_exists( 'bbp_group_is_mod' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_group_is_mod()}.
	 *
	 * @deprecated Use bboss_bbp_group_is_mod() instead.
	 */
	function bbp_group_is_mod() {
		return bboss_bbp_group_is_mod();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current user a member of the current group
 *
 * @since bbPress (r4632)
 *
 * @return bool If current user is a member of the current group
 * @uses  bboss_is_group()
 * @uses  bboss_forums()
 * @uses  get_current_user_id()
 * @uses  bboss_get_current_group_id()
 * @uses  bboss_groups_is_user_admin()
 * @uses  is_user_logged_in()
 */
function bboss_bbp_group_is_member() {

	// Bail if user is not logged in or not looking at a group.
	if ( ! is_user_logged_in() || ! bboss_is_group() ) {
		return false;
	}

	$bbp = bboss_forums();

	// Set the global if not set.
	if ( ! isset( $bbp->current_user->is_group_member ) ) {
		$bbp->current_user->is_group_member = bboss_groups_is_user_member( get_current_user_id(), bboss_get_current_group_id() );
	}

	// Return the value.
	return (bool) $bbp->current_user->is_group_member;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_group_is_member' ) && ! function_exists( 'bbp_group_is_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_group_is_member()}.
	 *
	 * @deprecated Use bboss_bbp_group_is_member() instead.
	 */
	function bbp_group_is_member() {
		return bboss_bbp_group_is_member();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current user banned from the current group
 *
 * @since bbPress (r4632)
 *
 * @return bool If current user is banned from the current group
 * @uses  bboss_is_group()
 * @uses  bboss_forums()
 * @uses  get_current_user_id()
 * @uses  bboss_get_current_group_id()
 * @uses  bboss_groups_is_user_admin()
 * @uses  is_user_logged_in()
 */
function bboss_bbp_group_is_banned() {

	// Bail if user is not logged in or not looking at a group.
	if ( ! is_user_logged_in() || ! bboss_is_group() ) {
		return false;
	}

	$bbp = bboss_forums();

	// Set the global if not set.
	if ( ! isset( $bbp->current_user->is_group_banned ) ) {
		$bbp->current_user->is_group_banned = bboss_groups_is_user_banned( get_current_user_id(), bboss_get_current_group_id() );
	}

	// Return the value.
	return (bool) $bbp->current_user->is_group_banned;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_group_is_banned' ) && ! function_exists( 'bbp_group_is_banned' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_group_is_banned()}.
	 *
	 * @deprecated Use bboss_bbp_group_is_banned() instead.
	 */
	function bbp_group_is_banned() {
		return bboss_bbp_group_is_banned();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current user the creator of the current group
 *
 * @since bbPress (r4632)
 *
 * @return bool If current user the creator of the current group
 * @uses  bboss_is_group()
 * @uses  bboss_forums()
 * @uses  get_current_user_id()
 * @uses  bboss_get_current_group_id()
 * @uses  bboss_groups_is_user_admin()
 * @uses  is_user_logged_in()
 */
function bboss_bbp_group_is_creator() {

	// Bail if user is not logged in or not looking at a group.
	if ( ! is_user_logged_in() || ! bboss_is_group() ) {
		return false;
	}

	$bbp = bboss_forums();

	// Set the global if not set.
	if ( ! isset( $bbp->current_user->is_group_creator ) ) {
		$bbp->current_user->is_group_creator = bboss_groups_is_user_creator( get_current_user_id(), bboss_get_current_group_id() );
	}

	// Return the value.
	return (bool) $bbp->current_user->is_group_creator;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_group_is_creator' ) && ! function_exists( 'bbp_group_is_creator' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_group_is_creator()}.
	 *
	 * @deprecated Use bboss_bbp_group_is_creator() instead.
	 */
	function bbp_group_is_creator() {
		return bboss_bbp_group_is_creator();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enables the TinyMce in Forum Topic and reply content.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array $args
 *
 * @return array
 */
function bboss_bbp_forum_topics_reply_enable_tinymce_editor( $args = array() ) {

	// Filter for removing the visual/text tabs hide..
	add_filter( 'wp_editor_settings', 'bbp_forum_topics_reply_tinymce_settings' );

	// Enable the tinyMce..
	$args['tinymce'] = true;
	$args['tinymce'] = array(
		'toolbar1' => 'bold, italic, bullist, numlist, blockquote, link',
	);

	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_topics_reply_enable_tinymce_editor' ) && ! function_exists( 'bbp_forum_topics_reply_enable_tinymce_editor' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_topics_reply_enable_tinymce_editor()}.
	 *
	 * @deprecated Use bboss_bbp_forum_topics_reply_enable_tinymce_editor() instead.
	 */
	function bbp_forum_topics_reply_enable_tinymce_editor( $args = array() ) {
		return bboss_bbp_forum_topics_reply_enable_tinymce_editor( $args );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bbp_after_get_the_content_parse_args', 'bbp_forum_topics_reply_enable_tinymce_editor' );

/**
 * Enable TinyMce Quicktags in Forum Topic and reply content.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $settings
 *
 * @return mixed
 */
function bboss_bbp_forum_topics_reply_tinymce_settings( $settings ) {

	// visual/text tabs hide..
	$settings['quicktags'] = false;

	return $settings;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_topics_reply_tinymce_settings' ) && ! function_exists( 'bbp_forum_topics_reply_tinymce_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_topics_reply_tinymce_settings()}.
	 *
	 * @deprecated Use bboss_bbp_forum_topics_reply_tinymce_settings() instead.
	 */
	function bbp_forum_topics_reply_tinymce_settings( $settings ) {
		return bboss_bbp_forum_topics_reply_tinymce_settings( $settings );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update Forum status depending on the group status
 *
 * @since BuddyBoss 1.1.5
 */
function bboss_bbp_forum_update_forum_status_when_group_updates( $group_id ) {

	if ( $group_id ) {
		$forum_ids = array_values( bboss_bbp_get_group_forum_ids( $group_id ) );
		if ( ! empty( $forum_ids ) ) {
			// Get the group.
			$group = bboss_groups_get_group( absint( $group_id ) );

			foreach ( $forum_ids as $forum_id ) {
				if ( ! empty( $forum_id ) ) {

					// Set the default forum status.
					switch ( $group->status ) {
						case 'hidden':
							$status = bboss_bbp_get_hidden_status_id();
							break;
						case 'private':
							$status = bboss_bbp_get_private_status_id();
							break;
						case 'public':
						default:
							$status = bboss_bbp_get_public_status_id();
							break;
					}

					wp_update_post(
						array(
							'ID'          => $forum_id,
							'post_status' => $status,
						)
					);

					$child_forums = bboss_get_all_nested_subforums( $forum_id );
					if ( $child_forums ) {
						foreach ( $child_forums as $child_forum_id ) {
							if ( get_post_status( $child_forum_id ) !== $status ) {
								wp_update_post(
									array(
										'ID'          => $child_forum_id,
										'post_status' => $status,
									)
								);
							}
						}
					}
				}
			}
		}

		// Update Forums' internal private and forum ID variables
		bboss_bbp_repair_forum_visibility();

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_update_forum_status_when_group_updates' ) && ! function_exists( 'bbp_forum_update_forum_status_when_group_updates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_update_forum_status_when_group_updates()}.
	 *
	 * @deprecated Use bboss_bbp_forum_update_forum_status_when_group_updates() instead.
	 */
	function bbp_forum_update_forum_status_when_group_updates( $group_id ) {
		return bboss_bbp_forum_update_forum_status_when_group_updates( $group_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'groups_group_settings_edited', 'bbp_forum_update_forum_status_when_group_updates', 100 );
add_action( 'bp_group_admin_after_edit_screen_save', 'bbp_forum_update_forum_status_when_group_updates', 10 );

/**
 * Get Sub Forum's group id,
 * if not associated with any group then it searches for the parent forums to fetch group associated
 * otherwise returns false
 *
 * @since BuddyBoss 1.1.9
 *
 * @param $forum_id
 *
 * @return bool|int|mixed
 */
function bboss_bbp_forum_recursive_group_id( $forum_id ) {

	if ( empty( $forum_id ) ) {
		return false;
	}

	// initialize a few things.
	$group_id          = 0;
	$found_group_forum = false;
	$reached_the_top   = false;

	// This loop works our way up to the top of the topic->sub-forum->parent-forum hierarchy..
	// We will stop climbing when we find a forum_id that is also the id of a group's forum..
	// When we find that, we've found the group, and we can stop looking..
	// Or if we get to the top of the hierarchy, we'll bail out of the loop, never having found a forum.
	// that is associated with a group..
	while ( ! $found_group_forum && ! $reached_the_top ) {
		$forum_group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $forum_group_ids ) ) {
			// We've found the forum_id that corresponds to the group's forum.
			$found_group_forum = true;
			$group_id          = $forum_group_ids[0];
		} else {
			$current_post = get_post( $forum_id );
			if ( $current_post->post_parent ) {
				// $post->post_parent will be the ID of the parent, not an object.
				$forum_id = $current_post->post_parent;
			} else {
				// We've reached the top of the hierarchy.
				$reached_the_top = true;
			}
		}
	}

	if ( $group_id ) {
		return $group_id;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_recursive_group_id' ) && ! function_exists( 'bbp_forum_recursive_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_recursive_group_id()}.
	 *
	 * @deprecated Use bboss_bbp_forum_recursive_group_id() instead.
	 */
	function bbp_forum_recursive_group_id( $forum_id ) {
		return bboss_bbp_forum_recursive_group_id( $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a user may read a forum, its discussions and replies.
 *
 * Group forums and their sub-forums follow access to the group: anyone for a public group, members for a
 * private or hidden one. Other forums follow their own visibility and that of their parent forums: a logged-out
 * visitor can only read a published forum with no private or hidden parent, and a member needs
 * read_private_forums or read_hidden_forums. bboss_bbp_user_can_view_forum() is still applied on top, so its filter
 * can refuse access, but it is not enough on its own: it lets anyone read private and hidden forums outside groups.
 * A logged-in member who cannot spectate (Forums role "Blocked") reads no forum, as on forum pages.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int      $forum_id Forum ID.
 * @param int|null $user_id  Optional. User ID, 0 for a logged-out visitor. Default is the current user.
 *
 * @return bool
 */
function bboss_forums_user_can_read_forum( $forum_id, $user_id = null ) {
	$forum_id = (int) $forum_id;
	$user_id  = null === $user_id ? bboss_bbp_get_current_user_id() : (int) $user_id;
	$forum    = ! empty( $forum_id ) ? get_post( $forum_id ) : null;
	$retval   = false;

	if ( empty( $forum ) || bboss_bbp_get_forum_post_type() !== $forum->post_type ) {
		$retval = false;
	} elseif ( ! empty( $user_id ) && ( bboss_bbp_is_user_keymaster( $user_id ) || bboss_user_can( $user_id, 'bp_moderate' ) ) ) {
		$retval = true;
	} elseif (
		! empty( $user_id ) &&
		! ( (int) bboss_bbp_get_current_user_id() === $user_id ? current_user_can( 'spectate' ) : user_can( $user_id, 'spectate' ) )
	) {
		// A logged-in member who cannot spectate (Forums role "Blocked") is refused, as bbp_forum_enforce_blocked()
		// does on forum pages. The current user is checked with current_user_can(), which includes the forum role
		// bbp_set_current_user_default_role() can grant without saving it. Logged-out visitors are not affected.
		$retval = false;
	} else {
		/*
		 * bbp_user_can_view_forum() has to allow the forum as well. It runs first because it is the cheaper check:
		 * it refuses a visitor or non-member reading a private or hidden group's forum without loading the group.
		 */
		$retval = (bool) bboss_bbp_user_can_view_forum(
			array(
				'user_id'         => $user_id,
				'forum_id'        => $forum_id,
				'check_ancestors' => false,
			)
		);

		if ( $retval ) {
			$group_id = bboss_is_active( 'groups' ) ? (int) bboss_bbp_forum_recursive_group_id( $forum_id ) : 0;

			if ( ! empty( $group_id ) ) {
				$group  = bboss_groups_get_group( $group_id );
				$retval = ! empty( $group->id ) && (
					'public' === bboss_get_group_status( $group ) ||
					(
						! empty( $user_id ) &&
						(
							bboss_groups_is_user_member( $user_id, $group_id ) ||
							bboss_groups_is_user_mod( $user_id, $group_id ) ||
							bboss_groups_is_user_admin( $user_id, $group_id )
						)
					)
				);
			} elseif ( bboss_bbp_is_forum_hidden( $forum_id, true ) ) {
				$retval = ! empty( $user_id ) && user_can( $user_id, 'read_hidden_forums' );
			} elseif ( bboss_bbp_is_forum_private( $forum_id, true ) ) {
				$retval = ! empty( $user_id ) && user_can( $user_id, 'read_private_forums' );
			} else {
				$retval = bboss_bbp_is_forum_public( $forum_id, false );
			}
		}
	}

	/**
	 * Filters whether a user may read a forum, its discussions and replies.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $retval   Whether the user may read the forum.
	 * @param int  $forum_id Forum ID.
	 * @param int  $user_id  User ID, 0 for a logged-out visitor.
	 */
	return (bool) apply_filters( 'bb_forums_user_can_read_forum', $retval, $forum_id, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_user_can_read_forum' ) && ! function_exists( 'bb_forums_user_can_read_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_user_can_read_forum()}.
	 *
	 * @deprecated Use bboss_forums_user_can_read_forum() instead.
	 */
	function bb_forums_user_can_read_forum( $forum_id, $user_id = null ) {
		return bboss_forums_user_can_read_forum( $forum_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'wp_ajax_bboss_search_tags', 'bbp_forum_topic_reply_ajax_form_search_tags' );
// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_search_tags', 'bbp_forum_topic_reply_ajax_form_search_tags' );
// @bbwt-com-end legacy-ajax-actions

/**
 * Search the tags that already added on forums previously and give the suggestions list.
 *
 * @since BuddyBoss 1.1.9
 */
function bboss_bbp_forum_topic_reply_ajax_form_search_tags() {

	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a POST action..
	if ( ! bboss_is_get_request() ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_GET['_wpnonce'] ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce.
	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
	$check = 'search_tag';

	// Nonce check!.
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_GET['term'] ) ) {
		wp_send_json_error( $response );
	}

	// WP_Term_Query arguments.
	$args = array(
		'taxonomy'   => array( 'topic-tag' ),
		'search'     => bboss_sanitize_posted_content( $_GET['term'] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- search term for WP_Term_Query, which escapes it for the LIKE query itself.
		'hide_empty' => false,
	);

	// The Term Query.
	$term_query = new WP_Term_Query( $args );

	$tags = array();

	// The Loop.
	if ( ! empty( $term_query ) && ! is_wp_error( $term_query ) ) {
		$tags = $term_query->terms;
	}

	if ( empty( $tags ) ) {
		$tags = array();
	}

	wp_send_json_success(
		array(
			'results' => array_map(
				function ( $result ) {
					return array(
						'id'   => $result->slug,
						'text' => $result->name,
					);
				},
				$tags
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_topic_reply_ajax_form_search_tags' ) && ! function_exists( 'bbp_forum_topic_reply_ajax_form_search_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_topic_reply_ajax_form_search_tags()}.
	 *
	 * @deprecated Use bboss_bbp_forum_topic_reply_ajax_form_search_tags() instead.
	 */
	function bbp_forum_topic_reply_ajax_form_search_tags() {
		return bboss_bbp_forum_topic_reply_ajax_form_search_tags();
	}
}
// @bbwt-com-end compat-layer


/**
 * Email queue get record
 *
 * @since BuddyBoss 1.7.8
 *
 * @param array  $terms          terms name.
 * @param int    $topic_id       topic id.
 * @param string $taxonomy       taxonomy name.
 * @param string $existing_terms comma separated existing terms name.
 *
 * @return array|false|WP_Error Array of term taxonomy IDs of affected terms. WP_Error or false on failure.
 */
function bboss_add_topic_tags( $terms, $topic_id, $taxonomy, $existing_terms = '' ) {
	if ( ! empty( $existing_terms ) ) {
		$existing_terms = explode( ',', $existing_terms );
		$existing_terms = array_map(
			function ( $single ) {
				return trim( $single );
			},
			$existing_terms
		);

		$deleted_terms = array_diff( $existing_terms, $terms );

		if ( ! empty( $deleted_terms ) ) {
			$deleted_terms = array_map(
				function ( $single ) use ( $taxonomy ) {
					$get_term = get_term_by( 'name', $single, $taxonomy );
					if ( ! empty( $get_term->slug ) ) {
						return $get_term->slug;
					}
				},
				$deleted_terms
			);
			wp_remove_object_terms( $topic_id, $deleted_terms, $taxonomy );
		}
	}

	// update tags.
	if ( ! empty( $terms ) ) {
		$term_ids = array();

		foreach ( $terms as $term_name ) {
			$args['name']     = $term_name;
			$args['slug']     = $term_name;
			$args['taxonomy'] = $taxonomy;

			$term_info = get_term_by( 'name', $term_name, $taxonomy, ARRAY_A );
			if ( ! $term_info ) {
				$term_info = wp_insert_term( $term_name, $taxonomy, $args );
			}
			if ( ! empty( $term_info ) && ! is_wp_error( $term_info ) ) {
				$term_ids[] = $term_info['term_id'];
			}
		}

		if ( ! empty( $term_ids ) ) {
			$terms = wp_set_post_terms( $topic_id, $term_ids, $taxonomy, true );
		}
	}

	return $terms;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_topic_tags' ) && ! function_exists( 'bb_add_topic_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_topic_tags()}.
	 *
	 * @deprecated Use bboss_add_topic_tags() instead.
	 */
	function bb_add_topic_tags( $terms, $topic_id, $taxonomy, $existing_terms = '' ) {
		return bboss_add_topic_tags( $terms, $topic_id, $taxonomy, $existing_terms );
	}
}
// @bbwt-com-end compat-layer


/**
 * Localize the strings needed for the Forum/Topic UI
 *
 * @since BuddyBoss 2.0.4
 *
 * @param array $params Associative array containing the JS Strings needed by scripts.
 *
 * @return array The same array with specific strings for the Forum/Topic UI if needed.
 */
function bboss_nouveau_forum_localize_scripts( $params = array() ) {

	if ( function_exists( 'bboss_is_active' ) && ! bboss_is_active( 'forums' ) ) {
		return $params;
	}

	$user_id = bboss_loggedin_user_id();

	$params['forums'] = array(
		'params'  => array(
			'bb_current_user_id' => $user_id,
			'link_preview'       => bboss_bbp_use_autoembed() ? true : false,
		),
		'nonces'  => array(
			'post_topic_reply_draft' => wp_create_nonce( 'post_topic_reply_draft_data' ),
		),
		'strings' => array(
			'discardButton' => esc_html__( 'Discard Draft', 'buddyboss' ),
		),
	);

	// Localize only whether server drafts exist - the aggregated draft row is
	// no longer echoed into every forum page's HTML; the JS fetches
	// it once through bb_get_topic_reply_drafts before initializing the forms.
	// The `draft` key keeps its historical empty-map shape for third parties.
	$params['forums']['draft'] = array();

	// Whether a RESTORABLE draft exists, not merely whether the row does.
	// The row can hold entries with no text and no attachment, which
	// bb_get_topic_reply_drafts() now filters out (Q12) - claiming
	// has_draft for one would fire the lazy fetch on every forum page view
	// and get an empty map back every time.
	//
	// Read through bp_get_user_meta() to match the writers, which all store
	// through bp_update_user_meta() and so resolve the key through
	// bp_get_user_meta_key(). The whole row is already in the user-meta cache
	// this request primed, so this costs no extra query.
	$params['forums']['has_draft'] = false;
	$draft_row                     = bboss_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

	// The keys of those drafts, so a page fetches only when one of its own forms
	// has a draft. `has_draft` is site-wide: on its own it sent the fetch from
	// every forum page once the member had a draft anywhere.
	$params['forums']['draft_keys']       = array();
	$params['forums']['has_evicted_hold'] = false;

	// An evicted forum draft whose hand-back never reached this browser is
	// fetched and restored like a stored one (V06). It is fetched from any
	// forum page, since that fetch is also what hands it back.
	if ( get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ) ) {
		// Drafts waiting in the overflow count too; the fetch hands them back.
		$held_keys = array_merge( array_keys( bboss_draft_pending_evicted( $user_id ) ), bboss_draft_get_evicted_overflow_keys( $user_id ) );

		foreach ( $held_keys as $held_key ) {
			if ( 0 === strpos( (string) $held_key, 'bb_user_topic_reply_draft:' ) ) {
				$params['forums']['has_draft']        = true;
				$params['forums']['has_evicted_hold'] = true;
				break;
			}
		}
	}

	if ( ! empty( $draft_row ) && is_array( $draft_row ) ) {
		foreach ( $draft_row as $draft_entry ) {
			if ( is_array( $draft_entry ) && ! empty( $draft_entry['data_key'] ) && bboss_draft_topic_reply_entry_has_payload( $draft_entry ) ) {
				$params['forums']['has_draft']    = true;
				$params['forums']['draft_keys'][] = (string) $draft_entry['data_key'];
			}
		}
	}

	// Same retention disclosure as the activity composer - a draft that
	// vanishes after the retention window must never be a surprise.
	$draft_retention_days = bboss_draft_retention_days();
	$params['forums']['draft_retention_days']   = (int) $draft_retention_days;
	$params['forums']['draft_conflict_message'] = bboss_draft_conflict_message();

	$params['forums']['draft_retention_message'] = $draft_retention_days ? sprintf(
		/* translators: %s: Number of days a draft is kept. */
		_n( 'Drafts are kept for %s day.', 'Drafts are kept for %s days.', $draft_retention_days, 'buddyboss' ),
		number_format_i18n( $draft_retention_days )
	) : '';

	// Forum-composer copies of the activity composer's draft messages. They are
	// localized separately because the activity params are not present on
	// forum-only pages.
	$params['forums']['paste_image_blocked_message'] = __( 'Pasting images isn\'t supported. Please use the photo button to attach images.', 'buddyboss' );
	$params['forums']['draft_evicted_message']       = __( 'You had too many saved drafts, so your oldest draft is now saved only in this browser.', 'buddyboss' );

	// The lazy fetch can fail on a flaky connection. When it does, the member
	// sees an empty composer even though a draft exists, and anything they type
	// would otherwise overwrite the draft they were never shown.
	$params['forums']['draft_fetch_failed_message'] = __( 'We could not load your saved draft. Reload the page before writing here, or your saved draft may be replaced.', 'buddyboss' );

	// Shown on a form that waits for the draft read before it accepts input,
	// so a member whose typing is ignored knows why and that it is brief.
	$params['forums']['draft_loading_message'] = __( 'Loading your saved draft. You can start writing in a moment.', 'buddyboss' );

	// Shown when a draft SAVE is refused and the server sent no message of its
	// own - a bare wp_send_json_error() carries none, which is what the nonce
	// check and the authorization gate emit. Without it those rejections were
	// indistinguishable from a successful save (H1).
	$params['forums']['draft_save_failed_message'] = __( 'Your draft could not be saved. Please copy your text before leaving this page.', 'buddyboss' );

	// Shown when a DISCARD is refused (e.g. an expired nonce, or the forum made
	// private mid-session). The save message would wrongly say the draft "could
	// not be saved" when the member was trying to remove it.
	$params['forums']['draft_discard_failed_message'] = __( 'Your draft could not be discarded. Please reload the page and try again.', 'buddyboss' );

	// The restore is suppressed when the member has already typed into the
	// form, and that suppression used to be silent - the stored draft is
	// intact but nothing on screen said so.
	$params['forums']['draft_not_restored_message'] = __( 'You have a saved draft. It was not loaded because you had already started writing here.', 'buddyboss' );

	return $params;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_forum_localize_scripts' ) && ! function_exists( 'bb_nouveau_forum_localize_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_forum_localize_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_forum_localize_scripts() instead.
	 */
	function bb_nouveau_forum_localize_scripts( $params = array() ) {
		return bboss_nouveau_forum_localize_scripts( $params );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_core_get_js_strings', 'bb_nouveau_forum_localize_scripts', 10, 1 );

/**
 * Update the forum/topic subscription when topic and forum merge/split/update parent.
 *
 * @since BuddyBoss 2.2.6
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function bboss_subscription_update_secondary_item( $post_id, $post ) {
	if ( empty( $post_id ) || empty( $post ) ) {
		return;
	}

	// Check the post type.
	if ( empty( $post->post_type ) || ! in_array( $post->post_type, array( bboss_bbp_get_forum_post_type(), bboss_bbp_get_topic_post_type() ), true ) ) {
		return;
	}

	$subscription_type = '';
	if ( bboss_bbp_get_forum_post_type() === $post->post_type ) {
		$subscription_type = 'forum';
	} elseif ( bboss_bbp_get_topic_post_type() === $post->post_type ) {
		$subscription_type = 'topic';
	}

	if ( empty( $subscription_type ) ) {
		return;
	}

	// Update the secondary item ID.
	BBoss_Subscriptions::update_secondary_item_id(
		array(
			'type'              => $subscription_type,
			'item_id'           => $post->ID,
			'secondary_item_id' => $post->post_parent,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_subscription_update_secondary_item' ) && ! function_exists( 'bb_subscription_update_secondary_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_subscription_update_secondary_item()}.
	 *
	 * @deprecated Use bboss_subscription_update_secondary_item() instead.
	 */
	function bb_subscription_update_secondary_item( $post_id, $post ) {
		return bboss_subscription_update_secondary_item( $post_id, $post );
	}
}
// @bbwt-com-end compat-layer


add_action( 'edit_post', 'bb_subscription_update_secondary_item', 999, 2 );

/**
 * Return true if a forum is a group forum.
 *
 * @since BuddyBoss 2.2.8
 *
 * @param int $forum_id Forum ID.
 *
 * @return bool True if it is a group forum, false if not.
 */
function bboss_is_forum_group_forum( $forum_id = 0 ) {

	// Validate.
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	$retval = function_exists( 'bboss_bbp_is_group_forums_active' ) && function_exists( 'bboss_bbp_is_forum_group_forum' ) && bboss_bbp_is_group_forums_active() && bboss_bbp_is_forum_group_forum( $forum_id );

	return (bool) apply_filters( 'bb_is_forum_group_forum', $retval, $forum_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forum_group_forum' ) && ! function_exists( 'bb_is_forum_group_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forum_group_forum()}.
	 *
	 * @deprecated Use bboss_is_forum_group_forum() instead.
	 */
	function bb_is_forum_group_forum( $forum_id = 0 ) {
		return bboss_is_forum_group_forum( $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX endpoint for link preview URL parser.
 *
 * @since BuddyBoss 2.3.60
 * @since BuddyBoss [BBVERSION] Checks the link preview nonce.
 */
function bboss_forums_link_preview_parse_url() {
	// Only a request from one of our own forms may ask the server to fetch a URL.
	if ( ! check_ajax_referer( 'bb_link_preview', 'nonce', false ) ) {
		wp_send_json( array( 'error' => esc_html__( 'There was a problem generating a link preview.', 'buddyboss' ) ) );
	}

	// Get URL.
	$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

	// Check if URL is validated.
	if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
		wp_send_json( array( 'error' => __( 'URL is not valid.', 'buddyboss' ) ) );
	}

	// Get URL parsed data.
	$parse_url_data = bboss_core_parse_url( $url );

	// If empty data then send error.
	if ( empty( $parse_url_data ) ) {
		wp_send_json( array( 'error' => esc_html__( 'There was a problem generating a link preview.', 'buddyboss' ) ) );
	}

	// send json success.
	wp_send_json( $parse_url_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_link_preview_parse_url' ) && ! function_exists( 'bb_forums_link_preview_parse_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_link_preview_parse_url()}.
	 *
	 * @deprecated Use bboss_forums_link_preview_parse_url() instead.
	 */
	function bb_forums_link_preview_parse_url() {
		return bboss_forums_link_preview_parse_url();
	}
}
// @bbwt-com-end compat-layer


add_action( 'wp_ajax_bb_forums_parse_url', 'bb_forums_link_preview_parse_url' );
if ( bboss_bbp_allow_anonymous() ) {
	add_action( 'wp_ajax_nopriv_bb_forums_parse_url', 'bb_forums_link_preview_parse_url' );
}

/**
 * Backup the last group forum associations.
 *
 * @since BuddyBoss 2.4.30
 *
 * @param int $group_id Group ID.
 * @param int $forum_id Forum ID.
 */
function bboss_update_last_group_forum_associations( $group_id = 0, $forum_id = 0 ) {
	if ( empty( $forum_id ) ) {
		return;
	}
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	// Use current group if none is set.
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	// Get the values to backup.
	$group_ids = array_filter( bboss_bbp_get_forum_group_ids( $forum_id ) );
	$forum_ids = array_filter( bboss_bbp_get_group_forum_ids( $group_id ) );

	if (
		in_array( $group_id, $group_ids, true ) &&
		in_array( $forum_id, $forum_ids, true )
	) {
		// Save the backups.
		update_post_meta( $forum_id, '_last_bbp_group_ids', $group_ids );
		bboss_groups_update_groupmeta( $group_id, 'last_forum_id', $forum_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_last_group_forum_associations' ) && ! function_exists( 'bb_update_last_group_forum_associations' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_last_group_forum_associations()}.
	 *
	 * @deprecated Use bboss_update_last_group_forum_associations() instead.
	 */
	function bb_update_last_group_forum_associations( $group_id = 0, $forum_id = 0 ) {
		return bboss_update_last_group_forum_associations( $group_id, $forum_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Run migration for resolving the issue related to the forums.
 *
 * @since BuddyBoss 2.4.50
 *
 * @param int $raw_db_version Raw database version.
 */
function bboss_forums_migration( $raw_db_version ) {
	global $wpdb, $bb_background_updater;

	$is_already_run = get_transient( 'bb_forums_migration' );

	if ( $is_already_run ) {
		return;
	}

	if ( bboss_is_active( 'groups' ) && $raw_db_version < 20674 ) { // Release version 2.4.50.

		/**
		 * Migrate orphan group's forum discussion notification subscriptions.
		 *
		 * @since BuddyBoss 2.4.50
		 */
		$subscription_tbl = BBoss_Subscriptions::get_subscription_tbl();

		// phpcs:ignore
		$results = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT DISTINCT secondary_item_id FROM {$subscription_tbl} WHERE type = %s ORDER BY id DESC",
				'topic',
			)
		);

		if ( ! empty( $results ) ) {
			$min_count = apply_filters( 'bb_update_group_discussion_subscription_count', 10 );
			if ( count( $results ) > $min_count ) {
				foreach ( array_chunk( $results, $min_count ) as $chunk ) {
					$bb_background_updater->push_to_queue(
						array(
							'type'     => 'migration',
							'group'    => 'bb_forums_notification_subscriptions',
							'priority' => 5,
							'callback' => 'bboss_update_groups_discussion_subscriptions_background_process',
							'args'     => array( $chunk ),
						)
					);
					$bb_background_updater->save()->schedule_event();
				}
			} else {
				$bb_background_updater->push_to_queue(
					array(
						'type'     => 'migration',
						'group'    => 'bb_forums_notification_subscriptions',
						'priority' => 5,
						'callback' => 'bboss_update_groups_discussion_subscriptions_background_process',
						'args'     => array( $results ),
					)
				);

				$bb_background_updater->save()->schedule_event();
			}
		}
	}

	set_transient( 'bb_forums_migration', true, HOUR_IN_SECONDS );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_migration' ) && ! function_exists( 'bb_forums_migration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_migration()}.
	 *
	 * @deprecated Use bboss_forums_migration() instead.
	 */
	function bb_forums_migration( $raw_db_version ) {
		return bboss_forums_migration( $raw_db_version );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to run discussion notification subscription within background process.
 *
 * @since BuddyBoss 2.4.50
 *
 * @param array $subscriptions Subscription results.
 *
 * @return void
 */
function bboss_update_groups_discussion_subscriptions_background_process( $subscriptions ) {

	if ( empty( $subscriptions ) ) {
		return;
	}

	// Remove orphan forum topics notification subscriptions if user is not a member of related private/hidden group.
	foreach ( $subscriptions as $subscription ) {
		$forum_id  = $subscription->secondary_item_id;
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		$group_id  = ( ! empty( $group_ids ) ? current( $group_ids ) : 0 );

		if (
			! empty( $group_id ) &&
			(
				bboss_bbp_is_forum_private( $forum_id ) ||
				bboss_bbp_is_forum_hidden( $forum_id )
			)
		) {
			$topics = BBoss_Subscriptions::get(
				array(
					'type'              => 'topic',
					'secondary_item_id' => $forum_id,
				)
			);

			if ( empty( $topics['subscriptions'] ) ) {
				continue;
			}

			foreach ( $topics['subscriptions'] as $topic ) {
				if ( ! bboss_groups_is_user_member( $topic->user_id, $group_id ) ) {
					bboss_bbp_remove_user_topic_subscription( $topic->user_id, $topic->item_id );
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_groups_discussion_subscriptions_background_process' ) && ! function_exists( 'bb_update_groups_discussion_subscriptions_background_process' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_groups_discussion_subscriptions_background_process()}.
	 *
	 * @deprecated Use bboss_update_groups_discussion_subscriptions_background_process() instead.
	 */
	function bb_update_groups_discussion_subscriptions_background_process( $subscriptions ) {
		return bboss_update_groups_discussion_subscriptions_background_process( $subscriptions );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check if the moderator can delete the topic/reply.
 *
 * @since BuddyBoss 2.6.70
 *
 * @param object $obj  Topic or reply data.
 * @param array  $args {
 *     An associative array of topic or reply parameters.
 *     @type int $author_id Author id of the topic or reply.
 *     @type int $forum_id  Forum id of the topic or reply.
 * }
 *
 * @return bool
 */
function bboss_moderator_can_delete_topic_reply( $obj, $args = array() ) {
	$allow_delete = true;

	$r = bboss_parse_args(
		$args,
		array(
			'author_id' => bboss_bbp_get_topic_author_id( $obj->ID ),
			'forum_id'  => bboss_bbp_get_topic_forum_id( $obj->ID ),
		)
	);

	if ( empty( $r['author_id'] ) || empty( $r['forum_id'] ) ) {
		return false;
	}

	$author_id       = $r['author_id'];
	$group_id        = bboss_bbp_get_forum_group_ids( $r['forum_id'] );
	$group_id        = ! empty( $group_id ) ? current( $group_id ) : 0;
	$current_user_id = get_current_user_id();

	// If group moderator then no delete link, if topic author is admin/group organizer/moderator.
	if (
		! empty( $group_id ) &&
		bboss_groups_is_user_mod( $current_user_id, $group_id )
	) {
		if (
			(
				bboss_groups_is_user_admin( $author_id, $group_id ) ||
				bboss_groups_is_user_mod( $author_id, $group_id ) ||
				user_can( $author_id, 'administrator' )
			)
			&& $author_id !== $current_user_id
		) {
			$allow_delete = false;
		}
	} else {
		$allow_delete = false;
	}

	return $allow_delete;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderator_can_delete_topic_reply' ) && ! function_exists( 'bb_moderator_can_delete_topic_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderator_can_delete_topic_reply()}.
	 *
	 * @deprecated Use bboss_moderator_can_delete_topic_reply() instead.
	 */
	function bb_moderator_can_delete_topic_reply( $obj, $args = array() ) {
		return bboss_moderator_can_delete_topic_reply( $obj, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Strip inline data-URL images from a draft entry's content fields.
 *
 * Split out of {@see bboss_forums_sanitize_draft_entry()} so the cheap step can
 * run before the per-draft cap and the expensive kses pass runs only on a
 * payload the cap has already accepted (M4).
 *
 * @since BuddyBoss 3.7.1
 *
 * @param array $draft_entry Draft entry with a `data` member.
 * @return array Entry with data URLs removed from its content fields.
 */
function bboss_forums_strip_draft_data_urls( $draft_entry ) {
	if ( ! is_array( $draft_entry ) || empty( $draft_entry['data'] ) || ! is_array( $draft_entry['data'] ) ) {
		return $draft_entry;
	}

	/** This filter is documented in bboss-forums/functions.php */
	$content_keys = apply_filters( 'bb_draft_topic_reply_content_keys', array( 'bbp_topic_content', 'bbp_reply_content' ) );

	foreach ( $content_keys as $content_key ) {
		if ( isset( $draft_entry['data'][ $content_key ] ) && is_string( $draft_entry['data'][ $content_key ] ) ) {
			$draft_entry['data'][ $content_key ] = bboss_draft_strip_data_urls( $draft_entry['data'][ $content_key ] );
		}
	}

	return $draft_entry;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_strip_draft_data_urls' ) && ! function_exists( 'bb_forums_strip_draft_data_urls' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_strip_draft_data_urls()}.
	 *
	 * @deprecated Use bboss_forums_strip_draft_data_urls() instead.
	 */
	function bb_forums_strip_draft_data_urls( $draft_entry ) {
		return bboss_forums_strip_draft_data_urls( $draft_entry );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize one topic/reply draft entry before it is stored in usermeta.
 *
 * Strips inline data-URL images and applies the forum publish path's kses
 * allowlist to the drafted content fields, then stamps the save time used
 * by draft expiry and size-budget eviction. Extension data members are
 * left untouched.
 *
 * @since BuddyBoss 3.7.1
 *
 * @param array $draft_entry Draft entry with a `data` member.
 * @return array Sanitized draft entry.
 */
function bboss_forums_sanitize_draft_entry( $draft_entry ) {
	if ( ! is_array( $draft_entry ) ) {
		return $draft_entry;
	}

	if ( ! empty( $draft_entry['data'] ) && is_array( $draft_entry['data'] ) ) {

		/**
		 * Filters which forum draft data members carry member-authored HTML content.
		 *
		 * @since BuddyBoss 3.7.1
		 *
		 * @param string[] $content_keys Draft data keys holding HTML content.
		 */
		$content_keys = apply_filters( 'bb_draft_topic_reply_content_keys', array( 'bbp_topic_content', 'bbp_reply_content' ) );

		foreach ( $content_keys as $content_key ) {
			if ( isset( $draft_entry['data'][ $content_key ] ) && is_string( $draft_entry['data'][ $content_key ] ) ) {
				// Same allowed tags as the topic/reply publish path (bbp_filter_kses), unslashed variant.
				// Data URLs are stripped by bb_forums_strip_draft_data_urls()
				// before the cap; kept idempotent here so any other caller of
				// this function still gets the full treatment.
				$draft_entry['data'][ $content_key ] = bboss_bbp_kses_data( bboss_draft_strip_data_urls( $draft_entry['data'][ $content_key ] ) );
			}
		}

		/**
		 * Free-text forum draft fields sanitized as PLAIN text (bbp_topic_title),
		 * mirroring the M17 activity-draft fix and the topic publish path. The
		 * content keys above are HTML (kses); the title is a short single-line
		 * value that reached storage byte-for-byte from client JSON before -
		 * harmless while a draft is only read back to its owner, but inconsistent
		 * with the rest of the draft sanitization and one .html()-vs-.val() mistake
		 * in any consumer of this usermeta row away from a stored-XSS (M21).
		 *
		 * @since BuddyBoss 3.7.1
		 *
		 * @param string[] $text_keys Draft data keys holding plain text.
		 */
		$text_keys = apply_filters( 'bb_draft_topic_reply_text_keys', array( 'bbp_topic_title' ) );

		foreach ( $text_keys as $text_key ) {
			if ( isset( $draft_entry['data'][ $text_key ] ) && is_string( $draft_entry['data'][ $text_key ] ) ) {
				$draft_entry['data'][ $text_key ] = sanitize_text_field( $draft_entry['data'][ $text_key ] );
			}
		}
	}

	$draft_entry['_draft_saved_at'] = time();

	return $draft_entry;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_sanitize_draft_entry' ) && ! function_exists( 'bb_forums_sanitize_draft_entry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_sanitize_draft_entry()}.
	 *
	 * @deprecated Use bboss_forums_sanitize_draft_entry() instead.
	 */
	function bb_forums_sanitize_draft_entry( $draft_entry ) {
		return bboss_forums_sanitize_draft_entry( $draft_entry );
	}
}
// @bbwt-com-end compat-layer


/**
 * Trim the aggregated forum draft row to a byte budget, oldest drafts first.
 *
 * The forum draft row holds ALL of a user's topic/reply drafts, so the row
 * itself must respect the per-user draft budget. Inner drafts other than
 * the protected (just-saved) one are removed oldest-first until the
 * serialized row fits.
 *
 * PURE with respect to storage: this only rewrites the in-memory row and
 * reports what it removed. Releasing attachment stamps and firing
 * `bb_draft_evicted` belong to the caller, AFTER the row is actually
 * written — a budget refusal downstream abandons the write, and an eviction
 * that never happened must not unprotect attachments or notify listeners
 * (H4).
 *
 * @since BuddyBoss 3.7.1
 *
 * @param array  $draft_row   Aggregated draft row (inner key => draft entry).
 * @param string $protect_key Inner key that must not be evicted.
 * @param int    $user_id     Owning user ID.
 * @param int    $max_bytes   Byte budget for the serialized row.
 * @return array {
 *     @type array    $row     Trimmed draft row.
 *     @type string[] $evicted Evicted inner keys ("meta_key:inner_key").
 *     @type array    $entries Removed entries, inner key => entry, for the
 *                             caller's deferred unstamping.
 * }
 */
function bboss_forums_trim_draft_row( $draft_row, $protect_key, $user_id, $max_bytes ) {
	$result = array(
		'row'     => $draft_row,
		'evicted' => array(),
		'entries' => array(),
	);

	if ( empty( $draft_row ) || ! is_array( $draft_row ) ) {
		return $result;
	}

	// Steady state first, and cheaply: a row that already fits needs no
	// candidate list, no sort and no per-entry accounting. One serialization,
	// which is what the old implementation also cost on this path - the
	// optimisation below must not make the common case more expensive than the
	// rare one (R1).
	$row_bytes = strlen( maybe_serialize( $draft_row ) );

	if ( $row_bytes <= $max_bytes ) {
		return $result;
	}

	$candidates = array();

	foreach ( $draft_row as $inner_key => $inner_draft ) {
		if ( (string) $inner_key === (string) $protect_key ) {
			continue;
		}

		$candidates[] = array(
			'inner_key' => (string) $inner_key,
			'saved_at'  => isset( $inner_draft['_draft_saved_at'] ) ? (int) $inner_draft['_draft_saved_at'] : 0,
		);
	}

	usort(
		$candidates,
		function ( $a, $b ) {
			if ( $a['saved_at'] === $b['saved_at'] ) {
				return 0;
			}

			return ( $a['saved_at'] < $b['saved_at'] ) ? -1 : 1;
		}
	);

	// Size accounting is incremental, and exact.
	//
	// The loop below used to ask "does the row fit yet?" with
	// strlen( maybe_serialize( $result['row'] ) ) on EVERY iteration, so an
	// over-budget row with N eviction candidates serialized O(N) copies of a
	// row that is by definition close to the cap. Measured on a 200-entry /
	// 10 MB row: 182 whole-row serialize() calls moving 954 MB - and this runs
	// on the live autosave endpoint, not a cron (R1).
	//
	// serialize() writes an array as `a:{count}:{` + the concatenated
	// key/value serializations + `}`, and elements serialize independently, so
	// the row's exact width is the sum of per-entry costs measured once plus
	// that envelope, and an eviction is a subtraction. Same shape as the
	// sibling bb_draft_enforce_user_budget(), which has always precomputed
	// per-entry `bytes` and subtracted.
	//
	// Exactness matters in both directions: drifting high evicts a draft the
	// member did not need to lose, drifting low leaves the row over budget and
	// the caller's own budget check then refuses the whole save. The
	// authoritative re-measure after the loop is the backstop.
	$entry_bytes = array();
	$payload_sum = 0;

	foreach ( $draft_row as $inner_key => $inner_draft ) {
		// serialize() rather than maybe_serialize(): this must mirror how the
		// element appears INSIDE the serialized row, and maybe_serialize()
		// passes a string element through unchanged instead of writing it as
		// s:len:"...";.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- measuring serialized WIDTH only; the result is never stored, transmitted or unserialized.
		$bytes = bboss_draft_serialized_key_bytes( $inner_key ) + strlen( serialize( $inner_draft ) );

		$entry_bytes[ (string) $inner_key ] = $bytes;
		$payload_sum                       += $bytes;
	}

	$row_count = count( $draft_row );

	// Tie the derived width to the authoritative one measured above. If they
	// ever disagree the derivation is wrong for this PHP build, so re-base the
	// running total on the measured value and let the backstop finish the job.
	$derived_bytes = strlen( 'a:' . $row_count . ':{' ) + 1 + $payload_sum;

	if ( $derived_bytes !== $row_bytes ) {
		$payload_sum = $row_bytes - ( strlen( 'a:' . $row_count . ':{' ) + 1 );
	}

	foreach ( $candidates as $candidate ) {
		if ( $row_bytes <= $max_bytes ) {
			break;
		}

		$inner_key = $candidate['inner_key'];

		// Only the in-memory row is changed here. Releasing the attachment
		// stamps and firing the public bb_draft_evicted action are deferred to
		// the caller, because a later budget refusal abandons this write
		// entirely - and an eviction that never reached storage must not leave
		// its attachments unprotected or announce itself to listeners
		// (H4).
		$result['entries'][ $inner_key ] = $result['row'][ $inner_key ];

		unset( $result['row'][ $inner_key ] );

		$result['evicted'][] = 'bb_user_topic_reply_draft:' . $inner_key;

		--$row_count;
		$payload_sum -= isset( $entry_bytes[ $inner_key ] ) ? $entry_bytes[ $inner_key ] : 0;
		$row_bytes    = strlen( 'a:' . $row_count . ':{' ) + 1 + $payload_sum;
	}

	// Authoritative backstop: measure the real row once and keep evicting only
	// if the accounting above somehow left it over budget. With the formula
	// exact this measures once and stops, so the O(N) behaviour does not come
	// back - but accounting drift cannot silently turn an under-trim into a
	// refused save. Drift is not hypothetical: legacy rows whose inner keys
	// are []-appended INTEGERS priced each key 4 bytes high until
	// bb_draft_serialized_key_bytes() learned the i:N; form, and 487 of 3,204
	// swept budget/row combinations came back over budget with evictable
	// candidates remaining (GH2).
	//
	// Seeded with the candidates the loop above has NOT already evicted.
	// Reseeding from the full list made this backstop dead code: its first
	// array_shift() returned an already-evicted candidate, the isset() check
	// broke the loop immediately, and the row was handed back over budget -
	// which the caller's budget check then turned into a false "too many
	// drafts" refusal (GH2).
	$remaining = array();

	foreach ( $candidates as $candidate ) {
		if ( isset( $result['row'][ $candidate['inner_key'] ] ) ) {
			$remaining[] = $candidate;
		}
	}

	$measured_size = strlen( maybe_serialize( $result['row'] ) );

	while ( $measured_size > $max_bytes ) {
		$candidate = array_shift( $remaining );

		// List exhausted - nothing evictable remains (the protected entry is
		// never a candidate), so the caller's budget check owns the outcome.
		if ( null === $candidate ) {
			break;
		}

		// Defensive only: entries cannot vanish mid-loop, but an already-gone
		// key must be SKIPPED, never allowed to end the loop while later
		// candidates are still evictable.
		if ( ! isset( $result['row'][ $candidate['inner_key'] ] ) ) {
			continue;
		}

		$result['entries'][ $candidate['inner_key'] ] = $result['row'][ $candidate['inner_key'] ];

		unset( $result['row'][ $candidate['inner_key'] ] );

		$result['evicted'][] = 'bb_user_topic_reply_draft:' . $candidate['inner_key'];

		$measured_size = strlen( maybe_serialize( $result['row'] ) );
	}

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_trim_draft_row' ) && ! function_exists( 'bb_forums_trim_draft_row' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_trim_draft_row()}.
	 *
	 * @deprecated Use bboss_forums_trim_draft_row() instead.
	 */
	function bb_forums_trim_draft_row( $draft_row, $protect_key, $user_id, $max_bytes ) {
		return bboss_forums_trim_draft_row( $draft_row, $protect_key, $user_id, $max_bytes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove one published inner draft from the aggregated forum draft row.
 *
 * The topic/reply publish handlers used to read the whole aggregate row once,
 * unset the just-published key, and write the rest back - with no fresh read.
 * The save handler (bb_post_topic_reply_draft) deliberately drops the meta
 * cache and re-reads before its own write, "Only the keys this request actually
 * decided about are ours to write", because a second tab autosaving or
 * discarding a DIFFERENT inner draft commits inside that window. The publish
 * handlers had the same window but not the guard: a stale read wrote a whole-row
 * value (or, since the emptied-row case became bboss_delete_user_meta(), a
 * whole-row DELETE) over a sibling another request had just written, and
 * keymasters/moderators skip the bboss_bbp_update_user_last_posted() cache bust that
 * narrows it for ordinary members (M2).
 *
 * This gives the publish path the save handler's three steps: drop the cache,
 * re-read, and remove only the one key - so a concurrent sibling survives.
 *
 * @since BuddyBoss 3.7.1
 *
 * @param int    $user_id        Owning user ID.
 * @param string $draft_data_key Inner draft key just published.
 * @return void
 */
function bboss_forums_delete_published_draft_key( $user_id, $draft_data_key ) {
	$user_id      = (int) $user_id;
	$usermeta_key = 'bb_user_topic_reply_draft';

	if ( $user_id <= 0 ) {
		return;
	}

	// Re-read on a fresh cache so a sibling another request wrote inside the
	// publish window is not overwritten with this request's stale copy (M2).
	wp_cache_delete( $user_id, 'user_meta' );
	$existing_draft = bboss_get_user_meta( $user_id, $usermeta_key, true );

	if ( ! is_array( $existing_draft ) ) {
		// A legacy-empty or corrupt non-array row carries no member content and
		// keeps has_draft true forever; a genuinely absent row reads as '' and
		// the delete is a harmless no-op.
		if ( ! empty( $existing_draft ) ) {
			bboss_delete_user_meta( $user_id, $usermeta_key );

			// This request removed usermeta, so any size memo primed earlier is
			// now stale. Every other draft mutator flushes after its write; this
			// publish path is the only writer that used to skip it (M2 LOW).
			bboss_draft_flush_user_meta_sizes( $user_id );
		}

		return;
	}

	if ( isset( $existing_draft[ $draft_data_key ] ) ) {
		// Clear it only when the form was showing this version. A draft the
		// form never loaded, or a newer one another tab saved, stays stored. A
		// form that sends no base (an older cached script) clears as before.
		if ( ! bboss_draft_base_matches( $existing_draft[ $draft_data_key ], bboss_draft_request_base() ) ) {
			return;
		}

		unset( $existing_draft[ $draft_data_key ] );
	}

	// An emptied aggregate row is deleted, never written back as array() - a
	// stored empty row keeps has_draft true (one wasted lazy-fetch AJAX per
	// forum page load, forever) and no cleanup pass can remove it while ordinary
	// publishes keep re-creating it.
	if ( empty( $existing_draft ) ) {
		bboss_delete_user_meta( $user_id, $usermeta_key );
	} else {
		// wp_slash(): the row came back UNSLASHED from bp_get_user_meta() and
		// update_metadata() unslashes once more on write, so re-slash to store
		// the member's OTHER drafts byte-for-byte (R2).
		bboss_update_user_meta( $user_id, $usermeta_key, wp_slash( $existing_draft ) );
	}

	// Flush the per-user size memo after the write, in step with every other
	// draft mutator - both the delete and the update above change the member's
	// total usermeta bytes, so a memo primed earlier in the request goes stale.
	bboss_draft_flush_user_meta_sizes( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_delete_published_draft_key' ) && ! function_exists( 'bb_forums_delete_published_draft_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_delete_published_draft_key()}.
	 *
	 * @deprecated Use bboss_forums_delete_published_draft_key() instead.
	 */
	function bb_forums_delete_published_draft_key( $user_id, $draft_data_key ) {
		return bboss_forums_delete_published_draft_key( $user_id, $draft_data_key );
	}
}
// @bbwt-com-end compat-layer

