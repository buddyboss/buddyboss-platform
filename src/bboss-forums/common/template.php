<?php

/**
 * Forums Common Template Tags
 *
 * Common template tags are ones that are used by more than one component, like
 * forums, topics, replies, users, topic tags, etc...
 *
 * @package BuddyBoss\Template\Tags
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** URLs **********************************************************************/

/**
 * Ouput the forum URL
 *
 * @since bbPress (r3979)
 *
 * @uses bboss_bbp_get_forums_url() To get the forums URL
 * @param string $path Additional path with leading slash
 */
function bboss_bbp_forums_url( $path = '/' ) {
	echo esc_url( bboss_bbp_get_forums_url( $path ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forums_url' ) && ! function_exists( 'bbp_forums_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forums_url()}.
	 *
	 * @deprecated Use bboss_bbp_forums_url() instead.
	 */
	function bbp_forums_url( $path = '/' ) {
		return bboss_bbp_forums_url( $path );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the forum URL
	 *
	 * @since bbPress (r3979)
	 *
	 * @uses home_url() To get the home URL
	 * @uses bboss_bbp_get_root_slug() To get the forum root location
	 * @param string $path Additional path with leading slash
	 */
function bboss_bbp_get_forums_url( $path = '/' ) {
	return home_url( bboss_bbp_get_root_slug() . $path );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_forums_url' ) && ! function_exists( 'bbp_get_forums_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_forums_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_forums_url() instead.
	 */
	function bbp_get_forums_url( $path = '/' ) {
		return bboss_bbp_get_forums_url( $path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Ouput the forum URL
 *
 * @since bbPress (r3979)
 *
 * @uses bboss_bbp_get_topics_url() To get the topics URL
 * @param string $path Additional path with leading slash
 */
function bboss_bbp_topics_url( $path = '/' ) {
	echo esc_url( bboss_bbp_get_topics_url( $path ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_topics_url' ) && ! function_exists( 'bbp_topics_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_topics_url()}.
	 *
	 * @deprecated Use bboss_bbp_topics_url() instead.
	 */
	function bbp_topics_url( $path = '/' ) {
		return bboss_bbp_topics_url( $path );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the forum URL
	 *
	 * @since bbPress (r3979)
	 *
	 * @uses home_url() To get the home URL
	 * @uses bboss_bbp_get_topic_archive_slug() To get the topics archive location
	 * @param string $path Additional path with leading slash
	 * @return The URL to the topics archive
	 */
function bboss_bbp_get_topics_url( $path = '/' ) {
	return home_url( bboss_bbp_get_topic_archive_slug() . $path );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_topics_url' ) && ! function_exists( 'bbp_get_topics_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_topics_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_topics_url() instead.
	 */
	function bbp_get_topics_url( $path = '/' ) {
		return bboss_bbp_get_topics_url( $path );
	}
}
// @bbwt-com-end compat-layer


/** Add-on Actions ************************************************************/

/**
 * Add our custom head action to wp_head
 *
 * @since bbPress (r2464)
 *
 * @uses do_action() Calls 'bbp_head'
 */
function bboss_bbp_head() {
	do_action( 'bbp_head' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_head' ) && ! function_exists( 'bbp_head' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_head()}.
	 *
	 * @deprecated Use bboss_bbp_head() instead.
	 */
	function bbp_head() {
		return bboss_bbp_head();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add our custom head action to wp_head
 *
 * @since bbPress (r2464)
 *
 * @uses do_action() Calls 'bbp_footer'
 */
function bboss_bbp_footer() {
	do_action( 'bbp_footer' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_footer' ) && ! function_exists( 'bbp_footer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_footer()}.
	 *
	 * @deprecated Use bboss_bbp_footer() instead.
	 */
	function bbp_footer() {
		return bboss_bbp_footer();
	}
}
// @bbwt-com-end compat-layer


/** is_ ***********************************************************************/

/**
 * Check if current site is public
 *
 * @since bbPress (r3398)
 *
 * @param int $site_id
 * @uses get_current_blog_id()
 * @uses get_blog_option()
 * @uses apply_filters()
 * @return bool True if site is public, false if private
 */
function bboss_bbp_is_site_public( $site_id = 0 ) {

	// Get the current site ID.
	if ( empty( $site_id ) ) {
		$site_id = get_current_blog_id();
	}

	// Get the site visibility setting.
	$public = is_multisite()
		? get_blog_option( $site_id, 'blog_public', 1 )
		: get_option( 'blog_public', 1 );

	return (bool) apply_filters( 'bbp_is_site_public', $public, $site_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_site_public' ) && ! function_exists( 'bbp_is_site_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_site_public()}.
	 *
	 * @deprecated Use bboss_bbp_is_site_public() instead.
	 */
	function bbp_is_site_public( $site_id = 0 ) {
		return bboss_bbp_is_site_public( $site_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a Forums forum
 *
 * @since bbPress (r2549)
 *
 * @param int $post_id Possible post_id to check
 * @uses bboss_bbp_get_forum_post_type() To get the forum post type
 * @return bool True if it's a forum page, false if not
 */
function bboss_bbp_is_forum( $post_id = 0 ) {

	// Assume false
	$retval = false;

	// Supplied ID is a forum
	if ( ! empty( $post_id ) && ( bboss_bbp_get_forum_post_type() === get_post_type( $post_id ) ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_forum', $retval, $post_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_forum' ) && ! function_exists( 'bbp_is_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_forum()}.
	 *
	 * @deprecated Use bboss_bbp_is_forum() instead.
	 */
	function bbp_is_forum( $post_id = 0 ) {
		return bboss_bbp_is_forum( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if we are viewing a forum archive.
 *
 * @since bbPress (r3251)
 *
 * @uses is_post_type_archive() To check if we are looking at the forum archive
 * @uses bboss_bbp_get_forum_post_type() To get the forum post type ID
 *
 * @return bool
 */
function bboss_bbp_is_forum_archive() {

	// Default to false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Forum page id.
	$forum_page_id = (int) bboss_get_option( '_bbp_root_slug_custom_slug' );

	// In forum archive.
	if (
		is_post_type_archive( bboss_bbp_get_forum_post_type() ) ||
		bboss_bbp_is_query_name( 'bbp_forum_archive' ) ||
		! empty( $wp_query->bbp_show_topics_on_root ) ||
		(
			! empty( $forum_page_id ) &&
			absint( $wp_query->get( 'page_id' ) ) === $forum_page_id
		)
	) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_forum_archive', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_forum_archive' ) && ! function_exists( 'bbp_is_forum_archive' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_forum_archive()}.
	 *
	 * @deprecated Use bboss_bbp_is_forum_archive() instead.
	 */
	function bbp_is_forum_archive() {
		return bboss_bbp_is_forum_archive();
	}
}
// @bbwt-com-end compat-layer


/**
 * Viewing a single forum
 *
 * @since bbPress (r3338)
 *
 * @uses is_single()
 * @uses bboss_bbp_get_forum_post_type()
 * @uses get_post_type()
 * @uses apply_filters()
 *
 * @return bool
 */
function bboss_bbp_is_single_forum() {

	// Assume false
	$retval = false;

	// Edit is not a single forum
	if ( bboss_bbp_is_forum_edit() ) {
		return false;
	}

	// Single and a match
	if ( is_singular( bboss_bbp_get_forum_post_type() ) || bboss_bbp_is_query_name( 'bbp_single_forum' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_forum', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_forum' ) && ! function_exists( 'bbp_is_single_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_forum()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_forum() instead.
	 */
	function bbp_is_single_forum() {
		return bboss_bbp_is_single_forum();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a forum edit page
 *
 * @since bbPress (r3553)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_forum_edit is true
 * @return bool True if it's the forum edit page, false if not
 */
function bboss_bbp_is_forum_edit() {
	global $pagenow;

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_forum_edit ) && ( $wp_query->bbp_is_forum_edit === true ) ) {
		$retval = true;
	}

	// Editing in admin.
	elseif ( is_admin() && ( 'post.php' === $pagenow ) && ( get_post_type() === bboss_bbp_get_forum_post_type() ) && ( ! empty( $_GET['action'] ) && ( 'edit' === $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_forum_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_forum_edit' ) && ! function_exists( 'bbp_is_forum_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_forum_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_forum_edit() instead.
	 */
	function bbp_is_forum_edit() {
		return bboss_bbp_is_forum_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a Forums topic
 *
 * @since bbPress (r2549)
 *
 * @param int $post_id Possible post_id to check
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses get_post_type() To get the post type of the post id
 * @return bool True if it's a topic page, false if not
 */
function bboss_bbp_is_topic( $post_id = 0 ) {

	// Assume false
	$retval = false;

	// Supplied ID is a topic
	if ( ! empty( $post_id ) && ( bboss_bbp_get_topic_post_type() === get_post_type( $post_id ) ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic', $retval, $post_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic' ) && ! function_exists( 'bbp_is_topic' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic() instead.
	 */
	function bbp_is_topic( $post_id = 0 ) {
		return bboss_bbp_is_topic( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Viewing a single topic
 *
 * @since bbPress (r3338)
 *
 * @uses is_single()
 * @uses bboss_bbp_get_topic_post_type()
 * @uses get_post_type()
 * @uses apply_filters()
 *
 * @return bool
 */
function bboss_bbp_is_single_topic() {

	// Assume false
	$retval = false;

	// Edit is not a single topic
	if ( bboss_bbp_is_topic_edit() ) {
		return false;
	}

	// Single and a match
	if ( is_singular( bboss_bbp_get_topic_post_type() ) || bboss_bbp_is_query_name( 'bbp_single_topic' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_topic', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_topic' ) && ! function_exists( 'bbp_is_single_topic' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_topic()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_topic() instead.
	 */
	function bbp_is_single_topic() {
		return bboss_bbp_is_single_topic();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if we are viewing a topic archive.
 *
 * @since bbPress (r3251)
 *
 * @uses is_post_type_archive() To check if we are looking at the topic archive
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type ID
 *
 * @return bool
 */
function bboss_bbp_is_topic_archive() {

	// Default to false
	$retval = false;

	// In topic archive
	if ( is_post_type_archive( bboss_bbp_get_topic_post_type() ) || bboss_bbp_is_query_name( 'bbp_topic_archive' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic_archive', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_archive' ) && ! function_exists( 'bbp_is_topic_archive' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_archive()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_archive() instead.
	 */
	function bbp_is_topic_archive() {
		return bboss_bbp_is_topic_archive();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a topic edit page
 *
 * @since bbPress (r2753)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_topic_edit is true
 * @return bool True if it's the topic edit page, false if not
 */
function bboss_bbp_is_topic_edit() {
	global $pagenow;

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query
	if ( ! empty( $wp_query->bbp_is_topic_edit ) && ( $wp_query->bbp_is_topic_edit === true ) ) {
		$retval = true;

	} elseif ( function_exists( 'bboss_action_variable' ) && bboss_action_variable( 0 ) == get_option( '_bbp_topic_slug', 'discussions' ) && bboss_action_variable( 2 ) === bboss_bbp_get_edit_slug() ) {
		$retval = true;
	}

	// Editing in admin
	elseif ( is_admin() && ( 'post.php' === $pagenow ) && ( get_post_type() === bboss_bbp_get_topic_post_type() ) && ( ! empty( $_GET['action'] ) && ( 'edit' === $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_edit' ) && ! function_exists( 'bbp_is_topic_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_edit() instead.
	 */
	function bbp_is_topic_edit() {
		return bboss_bbp_is_topic_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a topic merge page
 *
 * @since bbPress (r2756)
 *
 * @uses bboss_bbp_is_topic_edit() To check if it's a topic edit page
 * @return bool True if it's the topic merge page, false if not
 */
function bboss_bbp_is_topic_merge() {

	// Assume false
	$retval = false;

	// Check topic edit and GET params
	if ( bboss_bbp_is_topic_edit() && ! empty( $_GET['action'] ) && ( 'merge' === $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		return true;
	}

	return (bool) apply_filters( 'bbp_is_topic_merge', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_merge' ) && ! function_exists( 'bbp_is_topic_merge' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_merge()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_merge() instead.
	 */
	function bbp_is_topic_merge() {
		return bboss_bbp_is_topic_merge();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a topic split page
 *
 * @since bbPress (r2756)
 *
 * @uses bboss_bbp_is_topic_edit() To check if it's a topic edit page
 * @return bool True if it's the topic split page, false if not
 */
function bboss_bbp_is_topic_split() {

	// Assume false
	$retval = false;

	// Check topic edit and GET params
	if ( bboss_bbp_is_topic_edit() && ! empty( $_GET['action'] ) && ( 'split' === $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic_split', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_split' ) && ! function_exists( 'bbp_is_topic_split' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_split()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_split() instead.
	 */
	function bbp_is_topic_split() {
		return bboss_bbp_is_topic_split();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the current page is a topic tag
 *
 * @since bbPress (r3311)
 *
 * @return bool True if it's a topic tag, false if not
 */
function bboss_bbp_is_topic_tag() {

	// Bail if topic-tags are off
	if ( ! bboss_bbp_allow_topic_tags() ) {
		return false;
	}

	// Return false if editing a topic tag
	if ( bboss_bbp_is_topic_tag_edit() ) {
		return false;
	}

	// Assume false
	$retval = false;

	// Check tax and query vars
	if ( is_tax( bboss_bbp_get_topic_tag_tax_id() ) || ! empty( bboss_forums()->topic_query->is_tax ) || get_query_var( 'bbp_topic_tag' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic_tag', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_tag' ) && ! function_exists( 'bbp_is_topic_tag' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_tag()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_tag() instead.
	 */
	function bbp_is_topic_tag() {
		return bboss_bbp_is_topic_tag();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the current page is editing a topic tag
 *
 * @since bbPress (r3346)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_topic_tag_edit is true
 * @return bool True if editing a topic tag, false if not
 */
function bboss_bbp_is_topic_tag_edit() {
	global $pagenow, $taxnow;

	// Bail if topic-tags are off.
	if ( ! bboss_bbp_allow_topic_tags() ) {
		return false;
	}

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_topic_tag_edit ) && ( true === $wp_query->bbp_is_topic_tag_edit ) ) {
		$retval = true;
	}

	// Editing in admin.
	elseif ( is_admin() && ( 'edit-tags.php' === $pagenow ) && ( bboss_bbp_get_topic_tag_tax_id() === $taxnow ) && ( ! empty( $_GET['action'] ) && ( 'edit' === $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topic_tag_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topic_tag_edit' ) && ! function_exists( 'bbp_is_topic_tag_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topic_tag_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_topic_tag_edit() instead.
	 */
	function bbp_is_topic_tag_edit() {
		return bboss_bbp_is_topic_tag_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the current post type is one of Forums'
 *
 * @since bbPress (r3311)
 *
 * @param mixed $the_post Optional. Post object or post ID.
 * @uses get_post_type()
 * @uses bboss_bbp_get_forum_post_type()
 * @uses bboss_bbp_get_topic_post_type()
 * @uses bboss_bbp_get_reply_post_type()
 *
 * @return bool
 */
function bboss_bbp_is_custom_post_type( $the_post = false ) {

	// Assume false
	$retval = false;

	// Viewing one of the Forums post types
	if ( in_array(
		get_post_type( $the_post ),
		array(
			bboss_bbp_get_forum_post_type(),
			bboss_bbp_get_topic_post_type(),
			bboss_bbp_get_reply_post_type(),
		),
		true
	) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_custom_post_type', $retval, $the_post );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_custom_post_type' ) && ! function_exists( 'bbp_is_custom_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_custom_post_type()}.
	 *
	 * @deprecated Use bboss_bbp_is_custom_post_type() instead.
	 */
	function bbp_is_custom_post_type( $the_post = false ) {
		return bboss_bbp_is_custom_post_type( $the_post );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a Forums reply
 *
 * @since bbPress (r2549)
 *
 * @param int $post_id Possible post_id to check
 * @uses bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses get_post_type() To get the post type of the post id
 * @return bool True if it's a reply page, false if not
 */
function bboss_bbp_is_reply( $post_id = 0 ) {

	// Assume false
	$retval = false;

	// Supplied ID is a reply
	if ( ! empty( $post_id ) && ( bboss_bbp_get_reply_post_type() === get_post_type( $post_id ) ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_reply', $retval, $post_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply' ) && ! function_exists( 'bbp_is_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply() instead.
	 */
	function bbp_is_reply( $post_id = 0 ) {
		return bboss_bbp_is_reply( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a reply edit page
 *
 * @since bbPress (r2753)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_reply_edit is true
 * @return bool True if it's the reply edit page, false if not
 */
function bboss_bbp_is_reply_edit() {
	global $pagenow;

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_reply_edit ) && ( true === $wp_query->bbp_is_reply_edit ) ) {
		$retval = true;

	} elseif ( function_exists( 'bboss_action_variable' ) && bboss_action_variable( 0 ) == get_option( '_bbp_reply_slug', 'reply' ) && bboss_action_variable( 2 ) === bboss_bbp_get_edit_slug() ) {
		$retval = true;
	}

	// Editing in admin.
	elseif ( is_admin() && ( 'post.php' === $pagenow ) && ( get_post_type() === bboss_bbp_get_reply_post_type() ) && ( ! empty( $_GET['action'] ) && ( 'edit' === $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_reply_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_edit' ) && ! function_exists( 'bbp_is_reply_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_edit() instead.
	 */
	function bbp_is_reply_edit() {
		return bboss_bbp_is_reply_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a reply move page
 *
 * @uses bboss_bbp_is_reply_move() To check if it's a reply move page
 * @return bool True if it's the reply move page, false if not
 */
function bboss_bbp_is_reply_move() {

	// Assume false
	$retval = false;

	// Check reply edit and GET params
	if ( bboss_bbp_is_reply_edit() && ! empty( $_GET['action'] ) && ( 'move' === $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects which screen is being viewed.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_reply_move', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_move' ) && ! function_exists( 'bbp_is_reply_move' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_move()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_move() instead.
	 */
	function bbp_is_reply_move() {
		return bboss_bbp_is_reply_move();
	}
}
// @bbwt-com-end compat-layer


/**
 * Viewing a single reply
 *
 * @since bbPress (r3344)
 *
 * @uses is_single()
 * @uses bboss_bbp_get_reply_post_type()
 * @uses get_post_type()
 * @uses apply_filters()
 *
 * @return bool
 */
function bboss_bbp_is_single_reply() {

	// Assume false
	$retval = false;

	// Edit is not a single reply
	if ( bboss_bbp_is_reply_edit() ) {
		return false;
	}

	// Single and a match
	if ( is_singular( bboss_bbp_get_reply_post_type() ) || ( bboss_bbp_is_query_name( 'bbp_single_reply' ) ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_reply', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_reply' ) && ! function_exists( 'bbp_is_single_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_reply()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_reply() instead.
	 */
	function bbp_is_single_reply() {
		return bboss_bbp_is_single_reply();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a Forums user's favorites page (profile page)
 *
 * @since bbPress (r2652)
 *
 * @return bool True if it's the favorites page, false if not
 */
function bboss_bbp_is_favorites() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_favs ) && ( true === $wp_query->bbp_is_single_user_favs ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_favorites', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_favorites' ) && ! function_exists( 'bbp_is_favorites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_favorites()}.
	 *
	 * @deprecated Use bboss_bbp_is_favorites() instead.
	 */
	function bbp_is_favorites() {
		return bboss_bbp_is_favorites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a Forums user's subscriptions page (profile page)
 *
 * @since bbPress (r2652)
 *
 * @return bool True if it's the subscriptions page, false if not
 */
function bboss_bbp_is_subscriptions() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_subs ) && ( true === $wp_query->bbp_is_single_user_subs ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_subscriptions', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_subscriptions' ) && ! function_exists( 'bbp_is_subscriptions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_subscriptions()}.
	 *
	 * @deprecated Use bboss_bbp_is_subscriptions() instead.
	 */
	function bbp_is_subscriptions() {
		return bboss_bbp_is_subscriptions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page shows the topics created by a Forums user (profile
 * page)
 *
 * @since bbPress (r2688)
 *
 * @return bool True if it's the topics created page, false if not
 */
function bboss_bbp_is_topics_created() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_topics ) && ( true === $wp_query->bbp_is_single_user_topics ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_topics_created', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_topics_created' ) && ! function_exists( 'bbp_is_topics_created' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_topics_created()}.
	 *
	 * @deprecated Use bboss_bbp_is_topics_created() instead.
	 */
	function bbp_is_topics_created() {
		return bboss_bbp_is_topics_created();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page shows the topics created by a Forums user (profile
 * page)
 *
 * @since bbPress (r4225)
 *
 * @return bool True if it's the topics created page, false if not
 */
function bboss_bbp_is_replies_created() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_replies ) && ( true === $wp_query->bbp_is_single_user_replies ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_replies_created', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_replies_created' ) && ! function_exists( 'bbp_is_replies_created' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_replies_created()}.
	 *
	 * @deprecated Use bboss_bbp_is_replies_created() instead.
	 */
	function bbp_is_replies_created() {
		return bboss_bbp_is_replies_created();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is the currently logged in users author page
 *
 * @since bbPress (r2688)
 * @uses bboss_bbp_is_single_user() Check query variable
 * @uses is_user_logged_in() Must be logged in to be home
 * @uses bboss_bbp_get_displayed_user_id()
 * @uses bboss_bbp_get_current_user_id()
 * @return bool True if it's the user's home, false if not
 */
function bboss_bbp_is_user_home() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_home ) && ( true === $wp_query->bbp_is_single_user_home ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_user_home', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_user_home' ) && ! function_exists( 'bbp_is_user_home' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_user_home()}.
	 *
	 * @deprecated Use bboss_bbp_is_user_home() instead.
	 */
	function bbp_is_user_home() {
		return bboss_bbp_is_user_home();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is the currently logged in users author edit page
 *
 * @since bbPress (r3918)
 * @uses bboss_bbp_is_single_user_edit() Check query variable
 * @uses is_user_logged_in() Must be logged in to be home
 * @uses bboss_bbp_get_displayed_user_id()
 * @uses bboss_bbp_get_current_user_id()
 * @return bool True if it's the user's home, false if not
 */
function bboss_bbp_is_user_home_edit() {

	// Assume false
	$retval = false;

	if ( bboss_bbp_is_user_home() && bboss_bbp_is_single_user_edit() ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_user_home_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_user_home_edit' ) && ! function_exists( 'bbp_is_user_home_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_user_home_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_user_home_edit() instead.
	 */
	function bbp_is_user_home_edit() {
		return bboss_bbp_is_user_home_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user profile page
 *
 * @since bbPress (r2688)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_single_user is set to true
 * @return bool True if it's a user's profile page, false if not
 */
function bboss_bbp_is_single_user() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user ) && ( true === $wp_query->bbp_is_single_user ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_user', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user' ) && ! function_exists( 'bbp_is_single_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user() instead.
	 */
	function bbp_is_single_user() {
		return bboss_bbp_is_single_user();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user profile edit page
 *
 * @since bbPress (r2688)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_single_user_edit is set to true
 * @return bool True if it's a user's profile edit page, false if not
 */
function bboss_bbp_is_single_user_edit() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_edit ) && ( true === $wp_query->bbp_is_single_user_edit ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_user_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user_edit' ) && ! function_exists( 'bbp_is_single_user_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user_edit() instead.
	 */
	function bbp_is_single_user_edit() {
		return bboss_bbp_is_single_user_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user profile page
 *
 * @since bbPress (r4225)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_single_user_profile is set to true
 * @return bool True if it's a user's profile page, false if not
 */
function bboss_bbp_is_single_user_profile() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_profile ) && ( true === $wp_query->bbp_is_single_user_profile ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_user_profile', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user_profile' ) && ! function_exists( 'bbp_is_single_user_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user_profile()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user_profile() instead.
	 */
	function bbp_is_single_user_profile() {
		return bboss_bbp_is_single_user_profile();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user topics created page
 *
 * @since bbPress (r4225)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_single_user_topics is set to true
 * @return bool True if it's a user's topics page, false if not
 */
function bboss_bbp_is_single_user_topics() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_topics ) && ( true === $wp_query->bbp_is_single_user_topics ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_user_topics', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user_topics' ) && ! function_exists( 'bbp_is_single_user_topics' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user_topics()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user_topics() instead.
	 */
	function bbp_is_single_user_topics() {
		return bboss_bbp_is_single_user_topics();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user replies created page
 *
 * @since bbPress (r4225)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_single_user_replies is set to true
 * @return bool True if it's a user's replies page, false if not
 */
function bboss_bbp_is_single_user_replies() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_replies ) && ( true === $wp_query->bbp_is_single_user_replies ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_user_replies', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user_replies' ) && ! function_exists( 'bbp_is_single_user_replies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user_replies()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user_replies() instead.
	 */
	function bbp_is_single_user_replies() {
		return bboss_bbp_is_single_user_replies();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a user engagements page
 *
 * @since 2.6.0 bbPress (r6320)
 *
 * @return bool True if it's a user's replies page, false if not
 */
function bboss_bbp_is_single_user_engagements() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_single_user_engagements ) && ( true === $wp_query->bbp_is_single_user_engagements ) ) {
		$retval = true;
	}

	// Filter & return.
	return (bool) apply_filters( 'bbp_is_single_user_engagements', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_user_engagements' ) && ! function_exists( 'bbp_is_single_user_engagements' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_user_engagements()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_user_engagements() instead.
	 */
	function bbp_is_single_user_engagements() {
		return bboss_bbp_is_single_user_engagements();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a view page
 *
 * @since bbPress (r2789)
 *
 * @global WP_Query $wp_query To check if WP_Query::bbp_is_view is true
 * @uses bboss_bbp_is_query_name() To get the query name
 * @return bool Is it a view page?
 */
function bboss_bbp_is_single_view() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_view ) && ( true === $wp_query->bbp_is_view ) ) {
		$retval = true;
	}

	// Check query name.
	if ( empty( $retval ) && bboss_bbp_is_query_name( 'bbp_single_view' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_single_view', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_single_view' ) && ! function_exists( 'bbp_is_single_view' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_single_view()}.
	 *
	 * @deprecated Use bboss_bbp_is_single_view() instead.
	 */
	function bbp_is_single_view() {
		return bboss_bbp_is_single_view();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a search page
 *
 * @since bbPress (r4579)
 *
 * @global WP_Query $wp_query To check if WP_Query::bbp_is_search is true
 * @uses bboss_bbp_is_query_name() To get the query name
 * @return bool Is it a search page?
 */
function bboss_bbp_is_search() {

	// Bail if search is disabled.
	if ( ! bboss_bbp_allow_search() ) {
		return false;
	}

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Get the rewrite ID (one time, to avoid repeated calls).
	$rewrite_id = bboss_bbp_get_search_rewrite_id();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_search ) && ( true === $wp_query->bbp_is_search ) ) {
		$retval = true;
	}

	// Check query name.
	if ( empty( $retval ) && bboss_bbp_is_query_name( $rewrite_id ) ) {
		$retval = true;
	}

	// Check $_GET.
	if ( empty( $retval ) && isset( $_REQUEST[ $rewrite_id ] ) && empty( $_REQUEST[ $rewrite_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects a search request.
		$retval = true;
	}

	// Filter & return.
	return (bool) apply_filters( 'bbp_is_search', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_search' ) && ! function_exists( 'bbp_is_search' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_search()}.
	 *
	 * @deprecated Use bboss_bbp_is_search() instead.
	 */
	function bbp_is_search() {
		return bboss_bbp_is_search();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a search results page
 *
 * @since bbPress (r4919)
 *
 * @global WP_Query $wp_query To check if WP_Query::bbp_is_search is true
 * @uses bboss_bbp_is_query_name() To get the query name
 * @return bool Is it a search page?
 */
function bboss_bbp_is_search_results() {

	// Bail if search is disabled.
	if ( ! bboss_bbp_allow_search() ) {
		return false;
	}

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_search_terms ) ) {
		$retval = true;
	}

	// Check query name.
	if ( empty( $retval ) && bboss_bbp_is_query_name( 'bbp_search_results' ) ) {
		$retval = true;
	}

	// Check $_REQUEST.
	if ( empty( $retval ) && ! empty( $_REQUEST[ bboss_bbp_get_search_rewrite_id() ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only detects a search request.
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_search_results', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_search_results' ) && ! function_exists( 'bbp_is_search_results' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_search_results()}.
	 *
	 * @deprecated Use bboss_bbp_is_search_results() instead.
	 */
	function bbp_is_search_results() {
		return bboss_bbp_is_search_results();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is a bbPress shortcode
 *
 * @since BuddyBoss 1.2.0
 *
 * @uses bboss_bbp_is_query_name() To get the query name
 * @return bool Is it a bbPress shortcode page?
 */
function bboss_bbp_is_shortcode() {
	// Assume false
	$retval = false;

	// Check query name
	if ( empty( $retval ) && 'bbp_shortcodes' === get_query_var( '_bbp_shortcode_query' ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_shortcode', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_shortcode' ) && ! function_exists( 'bbp_is_shortcode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_shortcode()}.
	 *
	 * @deprecated Use bboss_bbp_is_shortcode() instead.
	 */
	function bbp_is_shortcode() {
		return bboss_bbp_is_shortcode();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current page is an edit page
 *
 * @since bbPress (r3585)
 *
 * @uses WP_Query Checks if WP_Query::bbp_is_edit is true
 * @return bool True if it's the edit page, false if not
 */
function bboss_bbp_is_edit() {

	// Assume false.
	$retval = false;

	// Get the main query global.
	$wp_query = bboss_bbp_get_wp_query();

	// Check query.
	if ( ! empty( $wp_query->bbp_is_edit ) && ( $wp_query->bbp_is_edit === true ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_edit' ) && ! function_exists( 'bbp_is_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_edit()}.
	 *
	 * @deprecated Use bboss_bbp_is_edit() instead.
	 */
	function bbp_is_edit() {
		return bboss_bbp_is_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Use the above is_() functions to output a body class for each scenario
 *
 * @since bbPress (r2926)
 *
 * @param array $wp_classes
 * @param array $custom_classes
 * @uses bboss_bbp_is_single_forum()
 * @uses bboss_bbp_is_single_topic()
 * @uses bboss_bbp_is_topic_edit()
 * @uses bboss_bbp_is_topic_merge()
 * @uses bboss_bbp_is_topic_split()
 * @uses bboss_bbp_is_single_reply()
 * @uses bboss_bbp_is_reply_edit()
 * @uses bboss_bbp_is_reply_move()
 * @uses bboss_bbp_is_single_view()
 * @uses bboss_bbp_is_single_user_edit()
 * @uses bboss_bbp_is_single_user()
 * @uses bboss_bbp_is_user_home()
 * @uses bboss_bbp_is_subscriptions()
 * @uses bboss_bbp_is_favorites()
 * @uses bboss_bbp_is_topics_created()
 * @uses bboss_bbp_is_forum_archive()
 * @uses bboss_bbp_is_topic_archive()
 * @uses bboss_bbp_is_topic_tag()
 * @uses bboss_bbp_is_topic_tag_edit()
 * @uses bboss_bbp_get_topic_tag_tax_id()
 * @uses bboss_bbp_get_topic_tag_slug()
 * @uses bboss_bbp_get_topic_tag_id()
 * @return array Body Classes
 */
function bboss_bbp_body_class( $wp_classes, $custom_classes = false ) {

	global $post;

	$bbp_classes = array();

	/** Archives */

	if ( bboss_bbp_is_forum_archive() ) {
		$bbp_classes[] = bboss_bbp_get_forum_post_type() . '-archive';

	} elseif ( bboss_bbp_is_topic_archive() ) {
		$bbp_classes[] = bboss_bbp_get_topic_post_type() . '-archive';

		/** Topic Tags */

	} elseif ( bboss_bbp_is_topic_tag() ) {
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id();
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id() . '-' . bboss_bbp_get_topic_tag_slug();
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id() . '-' . bboss_bbp_get_topic_tag_id();
	} elseif ( bboss_bbp_is_topic_tag_edit() ) {
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id() . '-edit';
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id() . '-' . bboss_bbp_get_topic_tag_slug() . '-edit';
		$bbp_classes[] = bboss_bbp_get_topic_tag_tax_id() . '-' . bboss_bbp_get_topic_tag_id() . '-edit';

		/** Components */

	} elseif ( bboss_bbp_is_single_forum() ) {
		$bbp_classes[] = bboss_bbp_get_forum_post_type();

	} elseif ( bboss_bbp_is_single_topic() ) {
		$bbp_classes[] = bboss_bbp_get_topic_post_type();

	} elseif ( bboss_bbp_is_single_reply() ) {
		$bbp_classes[] = bboss_bbp_get_reply_post_type();

	} elseif ( bboss_bbp_is_topic_edit() ) {
		$bbp_classes[] = bboss_bbp_get_topic_post_type() . '-edit';

	} elseif ( bboss_bbp_is_topic_merge() ) {
		$bbp_classes[] = bboss_bbp_get_topic_post_type() . '-merge';

	} elseif ( bboss_bbp_is_topic_split() ) {
		$bbp_classes[] = bboss_bbp_get_topic_post_type() . '-split';

	} elseif ( bboss_bbp_is_reply_edit() ) {
		$bbp_classes[] = bboss_bbp_get_reply_post_type() . '-edit';

	} elseif ( bboss_bbp_is_reply_move() ) {
		$bbp_classes[] = bboss_bbp_get_reply_post_type() . '-move';

	} elseif ( bboss_bbp_is_single_view() ) {
		$bbp_classes[] = 'bbp-view';
		$bbp_classes[] = 'bbp-view-' . bboss_bbp_get_view_id();

		/** User */

	} elseif ( bboss_bbp_is_single_user_edit() ) {
		$bbp_classes[] = 'bbp-user-edit';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_single_user() ) {
		$bbp_classes[] = 'bbp-user-page';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_user_home() ) {
		$bbp_classes[] = 'bbp-user-home';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_user_home_edit() ) {
		$bbp_classes[] = 'bbp-user-home-edit';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_topics_created() ) {
		$bbp_classes[] = 'bbp-topics-created';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_favorites() ) {
		$bbp_classes[] = 'bbp-favorites';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

	} elseif ( bboss_bbp_is_subscriptions() ) {
		$bbp_classes[] = 'bbp-subscriptions';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'singular';

		/** Search */

	} elseif ( bboss_bbp_is_search() ) {
		$bbp_classes[] = 'bbp-search';
		$bbp_classes[] = 'forum-search';

	} elseif ( bboss_bbp_is_search_results() ) {
		$bbp_classes[] = 'bbp-search-results';
		$bbp_classes[] = 'forum-search-results';
	} elseif (
		(
			isset( $post->post_content ) &&
			(
				has_shortcode( $post->post_content, 'bbp-forum-form' ) ||
				has_shortcode( $post->post_content, 'bbp-reply-form' ) ||
				has_shortcode( $post->post_content, 'bbp-topic-form' )
			)
		) ||
		bboss_bbp_has_shortcode()
	) {
		$bbp_classes[] = 'forum';
		$bbp_classes[] = 'bbpress';
		$bbp_classes[] = 'forum-template-default';
		$bbp_classes[] = 'single';
		$bbp_classes[] = 'single-forum';
		$bbp_classes[] = 'bbp-shortcode';
	}

	/** Clean up */

	// Add Forums class if we are within a Forums page.
	if ( ! empty( $bbp_classes ) ) {
		$bbp_classes[] = 'bbpress';
	}

	// Merge WP classes with Forums classes and remove any duplicates.
	$classes = array_unique( array_merge( (array) $bbp_classes, (array) $wp_classes ) );

	// Deprecated filter (do not use).
	$classes = apply_filters( 'bbp_get_the_body_class', $classes, $bbp_classes, $wp_classes, $custom_classes );

	return apply_filters( 'bbp_body_class', $classes, $bbp_classes, $wp_classes, $custom_classes );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_body_class' ) && ! function_exists( 'bbp_body_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_body_class()}.
	 *
	 * @deprecated Use bboss_bbp_body_class() instead.
	 */
	function bbp_body_class( $wp_classes, $custom_classes = false ) {
		return bboss_bbp_body_class( $wp_classes, $custom_classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if text contains a bbPress shortcode.
 *
 * Loops through registered bbPress shortcodes and keeps track of which ones
 * were used in a blob of text. If no text is passed, the current global post
 * content is assumed.
 *
 * A preliminary strpos() is performed before looping through each shortcode, to
 * prevent unnecessarily processing.
 *
 * @since 2.6.0
 * @since BuddyBoss 2.4.00
 *
 * @param string $text Text to check for shortcodes exists into it or not.
 * @return bool
 */
function bboss_bbp_has_shortcode( $text = '' ) {

	// Default return value.
	$retval = false;
	$found  = array();

	// Fallback to global post_content.
	if ( empty( $text ) && is_singular() ) {
		$text = bboss_bbp_get_global_post_field( 'post_content', 'raw' );
	}

	// Skip if empty, or string doesn't contain the bbPress shortcode prefix.
	if ( ! empty( $text ) && ( false !== strpos( $text, '[bbp' ) ) ) {

		// Get possible shortcodes.
		$codes = array_keys( bboss_forums()->shortcodes->codes );

		// Loop through codes.
		foreach ( $codes as $code ) {

			// Looking for shortcode in text.
			if ( has_shortcode( $text, $code ) ) {
				$retval  = true;
				$found[] = $code;
			}
		}
	}

	// Filter & return.
	return (bool) apply_filters( 'bbp_has_shortcode', $retval, $found, $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_has_shortcode' ) && ! function_exists( 'bbp_has_shortcode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_has_shortcode()}.
	 *
	 * @deprecated Use bboss_bbp_has_shortcode() instead.
	 */
	function bbp_has_shortcode( $text = '' ) {
		return bboss_bbp_has_shortcode( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Use the above is_() functions to return if in any Forums page
 *
 * @since bbPress (r3344)
 *
 * @uses bboss_bbp_is_single_forum()
 * @uses bboss_bbp_is_single_topic()
 * @uses bboss_bbp_is_topic_edit()
 * @uses bboss_bbp_is_topic_merge()
 * @uses bboss_bbp_is_topic_split()
 * @uses bboss_bbp_is_single_reply()
 * @uses bboss_bbp_is_reply_edit()
 * @uses bboss_bbp_is_reply_move()
 * @uses bboss_bbp_is_single_view()
 * @uses bboss_bbp_is_single_user_edit()
 * @uses bboss_bbp_is_single_user()
 * @uses bboss_bbp_is_user_home()
 * @uses bboss_bbp_is_subscriptions()
 * @uses bboss_bbp_is_favorites()
 * @uses bboss_bbp_is_topics_created()
 * @return bool In a Forums page
 */
function bboss_is_bbpress() {

	// Default to false
	$retval = false;

	// Bail if main query has not been populated.
	if ( ! bboss_bbp_get_wp_query() ) {
		_doing_it_wrong(
			__FUNCTION__,
			esc_html__( 'Conditional query tags do not work before the query is run. Before then, they always return false.', 'buddyboss' ),
			'1.4.0'
		);

		return $retval;
	}

	/** Archives */

	if ( bboss_bbp_is_forum_archive() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topic_archive() ) {
		$retval = true;

		/** Topic Tags */

	} elseif ( bboss_bbp_is_topic_tag() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topic_tag_edit() ) {
		$retval = true;

		/** Components */

	} elseif ( bboss_bbp_is_single_forum() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_single_topic() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_single_reply() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topic_edit() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topic_merge() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topic_split() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_reply_edit() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_reply_move() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_single_view() ) {
		$retval = true;

		/** User */

	} elseif ( bboss_bbp_is_single_user_edit() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_single_user() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_user_home() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_user_home_edit() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_topics_created() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_favorites() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_subscriptions() ) {
		$retval = true;

		/** Search */

	} elseif ( bboss_bbp_is_search() ) {
		$retval = true;

	} elseif ( bboss_bbp_is_search_results() ) {
		$retval = true;

		/** Shortcode */

	} elseif ( bboss_bbp_is_shortcode() ) {
		$retval = true;
	}

	/** Done */

	return (bool) apply_filters( 'is_bbpress', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_bbpress' ) && ! function_exists( 'is_bbpress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_bbpress()}.
	 *
	 * @deprecated Use bboss_is_bbpress() instead.
	 */
	function is_bbpress() {
		return bboss_is_bbpress();
	}
}
// @bbwt-com-end compat-layer


/** Forms *********************************************************************/

/**
 * Output the login form action url
 *
 * @since bbPress (r2815)
 *
 * @param string $args Pass a URL to redirect to
 * @uses add_query_arg() To add an arg to the url
 * @uses site_url() Toget the site url
 * @uses apply_filters() Calls 'bbp_wp_login_action' with the url and args
 */
function bboss_bbp_wp_login_action( $args = '' ) {
	echo esc_url( bboss_bbp_get_wp_login_action( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_wp_login_action' ) && ! function_exists( 'bbp_wp_login_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_wp_login_action()}.
	 *
	 * @deprecated Use bboss_bbp_wp_login_action() instead.
	 */
	function bbp_wp_login_action( $args = '' ) {
		return bboss_bbp_wp_login_action( $args );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the login form action url
	 *
	 * @since bbPress (r5691)
	 *
	 * @param string $args Pass a URL to redirect to
	 * @uses add_query_arg() To add an arg to the url
	 * @uses site_url() Toget the site url
	 * @uses apply_filters() Calls 'bbp_wp_login_action' with the url and args
	 */
function bboss_bbp_get_wp_login_action( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'action'  => '',
			'context' => '',
			'url'     => 'wp-login.php',
		),
		'login_action'
	);

	// Add action as query arg.
	$login_url = ! empty( $r['action'] )
		? add_query_arg( array( 'action' => $r['action'] ), $r['url'] )
		: $r['url'];

	$login_url = site_url( $login_url, $r['context'] );

	return apply_filters( 'bbp_get_wp_login_action', $login_url, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_wp_login_action' ) && ! function_exists( 'bbp_get_wp_login_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_wp_login_action()}.
	 *
	 * @deprecated Use bboss_bbp_get_wp_login_action() instead.
	 */
	function bbp_get_wp_login_action( $args = '' ) {
		return bboss_bbp_get_wp_login_action( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output hidden request URI field for user forms.
 *
 * The referer link is the current Request URI from the server super global. To
 * check the field manually, use bboss_bbp_get_redirect_to().
 *
 * @since bbPress (r2815)
 *
 * @param string $redirect_to Pass a URL to redirect to
 *
 * @uses wp_get_referer() To get the referer
 * @uses remove_query_arg() To remove the `loggedout` argument
 * @uses esc_url() To escape the url
 * @uses apply_filters() Calls 'bbp_redirect_to_field', passes field and to
 */
function bboss_bbp_redirect_to_field( $redirect_to = '' ) {

	// Make sure we are directing somewhere
	if ( empty( $redirect_to ) ) {
		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$redirect_to = bboss_bbp_get_url_scheme() . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		} else {
			$redirect_to = wp_get_referer();
		}
	}

	// Remove loggedout query arg if it's there
	$redirect_to    = remove_query_arg( 'loggedout', $redirect_to );
	$redirect_field = '<input type="hidden" id="bbp_redirect_to" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />';

	echo apply_filters( 'bbp_redirect_to_field', $redirect_field, $redirect_to ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hidden-input markup built with esc_attr(); wp_kses_post() strips <input>.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_redirect_to_field' ) && ! function_exists( 'bbp_redirect_to_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_redirect_to_field()}.
	 *
	 * @deprecated Use bboss_bbp_redirect_to_field() instead.
	 */
	function bbp_redirect_to_field( $redirect_to = '' ) {
		return bboss_bbp_redirect_to_field( $redirect_to );
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo sanitized $_REQUEST value.
 *
 * Use the $input_type parameter to properly process the value. This
 * ensures correct sanitization of the value for the receiving input.
 *
 * @since bbPress (r2815)
 *
 * @param string $request Name of $_REQUEST to look for
 * @param string $input_type Type of input. Default: text. Accepts:
 *                            textarea|password|select|radio|checkbox
 * @uses bboss_bbp_get_sanitize_val() To sanitize the value.
 */
function bboss_bbp_sanitize_val( $request = '', $input_type = 'text' ) {
	echo esc_attr( bboss_bbp_get_sanitize_val( $request, $input_type ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_sanitize_val' ) && ! function_exists( 'bbp_sanitize_val' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_sanitize_val()}.
	 *
	 * @deprecated Use bboss_bbp_sanitize_val() instead.
	 */
	function bbp_sanitize_val( $request = '', $input_type = 'text' ) {
		return bboss_bbp_sanitize_val( $request, $input_type );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return sanitized $_REQUEST value.
	 *
	 * Use the $input_type parameter to properly process the value. This
	 * ensures correct sanitization of the value for the receiving input.
	 *
	 * @since bbPress (r2815)
	 *
	 * @param string $request Name of $_REQUEST to look for
	 * @param string $input_type Type of input. Default: text. Accepts:
	 *                            textarea|password|select|radio|checkbox
	 * @uses esc_attr() To escape the string
	 * @uses apply_filters() Calls 'bbp_get_sanitize_val' with the sanitized
	 *                        value, request and input type
	 * @return string Sanitized value ready for screen display
	 */
function bboss_bbp_get_sanitize_val( $request = '', $input_type = 'text' ) {

	// Check that requested
	if ( empty( $_REQUEST[ $request ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; value is only re-displayed in a form field.
		return false;
	}

	// Treat different kinds of fields in different ways
	switch ( $input_type ) {
		case 'text':
		case 'textarea':
			$retval = esc_attr( sanitize_textarea_field( wp_unslash( $_REQUEST[ $request ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; value is only re-displayed in a form field.
			break;

		case 'password':
		case 'select':
		case 'radio':
		case 'checkbox':
		default:
			$retval = esc_attr( sanitize_text_field( wp_unslash( $_REQUEST[ $request ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; value is only re-displayed in a form field.
			break;
	}

	return apply_filters( 'bbp_get_sanitize_val', $retval, $request, $input_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_sanitize_val' ) && ! function_exists( 'bbp_get_sanitize_val' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_sanitize_val()}.
	 *
	 * @deprecated Use bboss_bbp_get_sanitize_val() instead.
	 */
	function bbp_get_sanitize_val( $request = '', $input_type = 'text' ) {
		return bboss_bbp_get_sanitize_val( $request, $input_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the current tab index of a given form
 *
 * Use this function to handle the tab indexing of user facing forms within a
 * template file. Calling this function will automatically increment the global
 * tab index by default.
 *
 * @since bbPress (r2810)
 *
 * @param int $auto_increment Optional. Default true. Set to false to prevent
 *                             increment
 */
function bboss_bbp_tab_index( $auto_increment = true ) {
	echo esc_attr( bboss_bbp_get_tab_index( $auto_increment ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_tab_index' ) && ! function_exists( 'bbp_tab_index' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_tab_index()}.
	 *
	 * @deprecated Use bboss_bbp_tab_index() instead.
	 */
	function bbp_tab_index( $auto_increment = true ) {
		return bboss_bbp_tab_index( $auto_increment );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Output the current tab index of a given form
	 *
	 * Use this function to handle the tab indexing of user facing forms
	 * within a template file. Calling this function will automatically
	 * increment the global tab index by default.
	 *
	 * @since bbPress (r2810)
	 *
	 * @uses apply_filters Allows return value to be filtered
	 * @param int $auto_increment Optional. Default true. Set to false to
	 *                             prevent the increment
	 * @return int $bbp->tab_index The global tab index
	 */
function bboss_bbp_get_tab_index( $auto_increment = true ) {
	$bbp = bboss_forums();

	if ( true === $auto_increment ) {
		++$bbp->tab_index;
	}

	return apply_filters( 'bbp_get_tab_index', (int) $bbp->tab_index );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_tab_index' ) && ! function_exists( 'bbp_get_tab_index' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_tab_index()}.
	 *
	 * @deprecated Use bboss_bbp_get_tab_index() instead.
	 */
	function bbp_get_tab_index( $auto_increment = true ) {
		return bboss_bbp_get_tab_index( $auto_increment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a select box allowing to pick which forum/topic a new topic/reply
 * belongs in.
 *
 * Can be used for any post type, but is mostly used for topics and forums.
 *
 * @since bbPress (r2746)
 *
 * @param mixed $args See {@link bboss_bbp_get_dropdown()} for arguments
 */
function bboss_bbp_dropdown( $args = '' ) {
	echo bboss_bbp_get_dropdown( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup escaped per value when built; wp_kses_post() would strip the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_dropdown' ) && ! function_exists( 'bbp_dropdown' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_dropdown()}.
	 *
	 * @deprecated Use bboss_bbp_dropdown() instead.
	 */
	function bbp_dropdown( $args = '' ) {
		return bboss_bbp_dropdown( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Output a select box allowing to pick which forum/topic a new
	 * topic/reply belongs in.
	 *
	 * @since bbPress (r2746)
	 *
	 * @param mixed $args The function supports these args:
	 *  - post_type: Post type, defaults to bboss_bbp_get_forum_post_type() (bbp_forum)
	 *  - selected: Selected ID, to not have any value as selected, pass
	 *               anything smaller than 0 (due to the nature of select
	 *               box, the first value would of course be selected -
	 *               though you can have that as none (pass 'show_none' arg))
	 *  - orderby: Defaults to 'menu_order title'
	 *  - post_parent: Post parent. Defaults to 0
	 *  - post_status: Which all post_statuses to find in? Can be an array
	 *                  or CSV of publish, category, closed, private, spam,
	 *                  trash (based on post type) - if not set, these are
	 *                  automatically determined based on the post_type
	 *  - posts_per_page: Retrieve all forums/topics. Defaults to -1 to get
	 *                     all posts
	 *  - walker: Which walker to use? Defaults to
	 *             {@link BBoss_BBP_Walker_Dropdown}
	 *  - select_id: ID of the select box. Defaults to 'bbp_forum_id'
	 *  - tab: Tabindex value. False or integer
	 *  - options_only: Show only <options>? No <select>?
	 *  - show_none: Boolean or String __( '(No Forum)', 'buddyboss' )
	 *  - disable_categories: Disable forum categories and closed forums?
	 *                         Defaults to true. Only for forums and when
	 *                         the category option is displayed.
	 * @uses BBP_Walker_Dropdown() As the default walker to generate the
	 *                              dropdown
	 * @uses current_user_can() To check if the current user can read
	 *                           private forums
	 * @uses bboss_bbp_get_forum_post_type() To get the forum post type
	 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
	 * @uses walk_page_dropdown_tree() To generate the dropdown using the
	 *                                  walker
	 * @uses apply_filters() Calls 'bbp_get_dropdown' with the dropdown
	 *                        and args
	 * @return string The dropdown
	 */
function bboss_bbp_get_dropdown( $args = '' ) {
	static $bbp_get_dropdown_cache = array();
	/** Arguments */

	// Parse arguments against default values.
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'post_type'             => bboss_bbp_get_forum_post_type(),
			'post_parent'           => null,
			'post_status'           => null,
			'selected'              => 0,
			'exclude'               => array(),
			'numberposts'           => - 1,
			'orderby'               => 'menu_order title',
			'order'                 => 'ASC',
			'walker'                => '',

			// Preloaded content.
			'posts'                 => array(),

			// Output-related.
			'select_id'             => 'bbp_forum_id',
			'select_class'          => 'bbp_dropdown',
			'tab'                   => bboss_bbp_get_tab_index(),
			'options_only'          => false,
			'show_none'             => false,
			'show_none_default_val' => '',
			'disable_categories'    => true,
			'disabled'              => '',
			'disabled_walker'       => true,
		),
		'get_dropdown'
	);

	if ( empty( $r['walker'] ) ) {
		$r['walker']            = new BBoss_BBP_Walker_Dropdown();
		$r['walker']->tree_type = $r['post_type'];
	}

	// Force 0.
	if ( is_numeric( $r['selected'] ) && $r['selected'] < 0 ) {
		$r['selected'] = 0;
	}

	// Force array.
	if ( ! empty( $r['exclude'] ) && ! is_array( $r['exclude'] ) ) {
		$r['exclude'] = explode( ',', $r['exclude'] );
	}

	/** Setup variables */
	$retval = '';

	/**
	 * Allow passing of custom posts data.
	 *
	 * @see bbp_get_reply_to_dropdown() as an example
	 */
	if ( empty( $r['posts'] ) ) {
		$post_args = array(
			'post_type'              => $r['post_type'],
			'post_status'            => $r['post_status'],
			'exclude'                => $r['exclude'],
			'post_parent'            => $r['post_parent'],
			'numberposts'            => $r['numberposts'],
			'orderby'                => $r['orderby'],
			'order'                  => $r['order'],
			'walker'                 => $r['walker'],
			'disable_categories'     => $r['disable_categories'],
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$cache_key = 'bbp_get_dropdown_' . md5( maybe_serialize( $post_args ) );
		if ( ! isset( $bbp_get_dropdown_cache[ $cache_key ] ) ) {
			$r['posts'] = get_posts( $post_args );

			$bbp_get_dropdown_cache[ $cache_key ] = $r['posts'];
		} else {
			$r['posts'] = $bbp_get_dropdown_cache[ $cache_key ];
		}
	}

	/** Drop Down */

	// Build the opening tag for the select element.
	if ( empty( $r['options_only'] ) ) {

		// Should this select appear disabled?
		if ( is_bool( $r['disabled'] ) ) {
			$disabled = disabled( $r['disabled'], true, false );
		} else {
			$disabled = disabled( isset( bboss_forums()->options[ $r['disabled'] ] ), true, false );
		}

		// Setup the tab index attribute.
		$tab = ! empty( $r['tab'] ) ? ' tabindex="' . intval( $r['tab'] ) . '"' : '';

		// Open the select tag.
		$retval .= '<select name="' . esc_attr( $r['select_id'] ) . '" id="' . esc_attr( $r['select_id'] ) . '" class="' . esc_attr( $r['select_class'] ) . '"' . $disabled . $tab . '>' . "\n";
	}

	// Display a leading 'no-value' option, with or without custom text.
	if ( ! empty( $r['show_none'] ) || ! empty( $r['none_found'] ) ) {

		// Set none field value.
		$val = $r['show_none_default_val'];

		// Open the 'no-value' option tag.
		$retval .= "\t<option value=\"$val\" class=\"level-0\">";

		// Use deprecated 'none_found' first for backpat.
		if ( ! empty( $r['none_found'] ) && is_string( $r['none_found'] ) ) {
			$retval .= esc_html( $r['none_found'] );

			// Use 'show_none' second.
		} elseif ( ! empty( $r['show_none'] ) && is_string( $r['show_none'] ) ) {
			$retval .= esc_html( $r['show_none'] );

			// Otherwise, make some educated guesses.
		} else {

			// Switch the response based on post type.
			switch ( $r['post_type'] ) {

				// Topics.
				case bboss_bbp_get_topic_post_type():
					$retval .= esc_html__( 'No discussions available', 'buddyboss' );
					break;

				// Forums.
				case bboss_bbp_get_forum_post_type():
					$retval .= esc_html__( 'No forums available', 'buddyboss' );
					break;

				// Any other.
				default:
					$retval .= esc_html__( 'None available', 'buddyboss' );
					break;
			}
		}

		// Close the 'no-value' option tag.
		$retval .= '</option>';
	}

	// Items found so walk the tree.
	if ( ! empty( $r['posts'] ) ) {
		add_filter( 'list_pages', 'bbp_reply_attributes_meta_box_discussion_reply_title', 999, 2 );

		if ( ! empty( $r['disabled_walker'] ) && true === $r['disabled_walker'] ) {
			unset( $r['walker'] );
		}

		$retval .= walk_page_dropdown_tree( $r['posts'], 0, $r );
		remove_filter( 'list_pages', 'bbp_reply_attributes_meta_box_discussion_reply_title', 999, 2 );
	}

	// Close the selecet tag.
	if ( empty( $r['options_only'] ) ) {
		$retval .= '</select>';
	}

	return apply_filters( 'bbp_get_dropdown', $retval, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_dropdown' ) && ! function_exists( 'bbp_get_dropdown' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_dropdown()}.
	 *
	 * @deprecated Use bboss_bbp_get_dropdown() instead.
	 */
	function bbp_get_dropdown( $args = '' ) {
		return bboss_bbp_get_dropdown( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set the ID if title is blank.
 *
 * @param $title
 * @param $post
 *
 * @since BuddyBoss 1.0.0
 *
 * @return mixed
 */
function bboss_bbp_reply_attributes_meta_box_discussion_reply_title( $title, $post ) {

	if ( bboss_bbp_get_topic_post_type() === get_post_type( $post->ID ) || bboss_bbp_get_reply_post_type() === get_post_type( $post->ID ) ) {
		$title = get_the_date( 'm/d/y', $post->ID ) . ' - ' . esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 8, '...' ) );
	}

	return apply_filters( 'bbp_reply_attributes_meta_box_discussion_reply_title', $title, $post );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_attributes_meta_box_discussion_reply_title' ) && ! function_exists( 'bbp_reply_attributes_meta_box_discussion_reply_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_attributes_meta_box_discussion_reply_title()}.
	 *
	 * @deprecated Use bboss_bbp_reply_attributes_meta_box_discussion_reply_title() instead.
	 */
	function bbp_reply_attributes_meta_box_discussion_reply_title( $title, $post ) {
		return bboss_bbp_reply_attributes_meta_box_discussion_reply_title( $title, $post );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the required hidden fields when creating/editing a forum
 *
 * @since bbPress (r3553)
 *
 * @uses bboss_bbp_is_forum_edit() To check if it's the forum edit page
 * @uses wp_nonce_field() To generate hidden nonce fields
 * @uses bboss_bbp_forum_id() To output the forum id
 * @uses bboss_bbp_is_single_forum() To check if it's a forum page
 * @uses bboss_bbp_forum_id() To output the forum id
 */
function bboss_bbp_forum_form_fields() {

	if ( bboss_bbp_is_forum_edit() ) : ?>

		<input type="hidden" name="action"       id="bbp_post_action" value="bbp-edit-forum" />
		<input type="hidden" name="bbp_forum_id" id="bbp_forum_id"    value="<?php bboss_bbp_forum_id(); ?>" />

		<?php

		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-forum_' . bboss_bbp_get_forum_id(), '_bbp_unfiltered_html_forum', false );
		}

		?>

		<?php
		wp_nonce_field( 'bbp-edit-forum_' . bboss_bbp_get_forum_id() );

	else :

		if ( bboss_bbp_is_single_forum() ) :
			?>

			<input type="hidden" name="bbp_forum_parent_id" id="bbp_forum_parent_id" value="<?php bboss_bbp_forum_parent_id(); ?>" />

		<?php endif; ?>

		<input type="hidden" name="action" id="bbp_post_action" value="bbp-new-forum" />

		<?php

		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-forum_new', '_bbp_unfiltered_html_forum', false );
		}

		?>

		<?php
		wp_nonce_field( 'bbp-new-forum' );

	endif;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_forum_form_fields' ) && ! function_exists( 'bbp_forum_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_forum_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_forum_form_fields() instead.
	 */
	function bbp_forum_form_fields() {
		return bboss_bbp_forum_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the required hidden fields when creating/editing a topic
 *
 * @since bbPress (r2753)
 *
 * @uses bboss_bbp_is_topic_edit() To check if it's the topic edit page
 * @uses wp_nonce_field() To generate hidden nonce fields
 * @uses bboss_bbp_topic_id() To output the topic id
 * @uses bboss_bbp_is_single_forum() To check if it's a forum page
 * @uses bboss_bbp_forum_id() To output the forum id
 */
function bboss_bbp_topic_form_fields() {

	if ( bboss_bbp_use_autoembed() ) {
		?>
		<input type="hidden" name="link_preview_data" id="link_preview_data" />
		<?php
	}

	if ( bboss_bbp_is_topic_edit() ) {
		?>

		<input type="hidden" name="action"       id="bbp_post_action" value="bbp-edit-topic" />
		<input type="hidden" name="bbp_topic_id" id="bbp_topic_id"    value="<?php bboss_bbp_topic_id(); ?>" />

		<?php

		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-topic_' . bboss_bbp_get_topic_id(), '_bbp_unfiltered_html_topic', false );
		}

		?>

		<?php
		wp_nonce_field( 'bbp-edit-topic_' . bboss_bbp_get_topic_id() );

		bboss_forums_edit_link_preview_field( bboss_bbp_get_topic_id() );

	} else {

		if ( bboss_bbp_is_single_forum() ) :
			?>

			<input type="hidden" name="bbp_forum_id" id="bbp_forum_id" value="<?php bboss_bbp_forum_id(); ?>" />

		<?php endif; ?>

		<input type="hidden" name="action" id="bbp_post_action" value="bbp-new-topic" />

		<?php
		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-topic_new', '_bbp_unfiltered_html_topic', false );}
		?>

		<?php
		wp_nonce_field( 'bbp-new-topic' );

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_topic_form_fields' ) && ! function_exists( 'bbp_topic_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_topic_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_topic_form_fields() instead.
	 */
	function bbp_topic_form_fields() {
		return bboss_bbp_topic_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the required hidden fields when creating/editing a reply
 *
 * @since bbPress (r2753)
 *
 * @uses bboss_bbp_is_reply_edit() To check if it's the reply edit page
 * @uses wp_nonce_field() To generate hidden nonce fields
 * @uses bboss_bbp_reply_id() To output the reply id
 * @uses bboss_bbp_topic_id() To output the topic id
 * @uses bboss_bbp_forum_id() To output the forum id
 */
function bboss_bbp_reply_form_fields() {

	if ( bboss_bbp_use_autoembed() ) {
		?>
		<input type="hidden" name="link_preview_data" id="link_preview_data" />
		<?php
	}

	if ( bboss_bbp_is_reply_edit() ) {
		$forum_redirect_to = isset( $_REQUEST['forum_redirect_to'] ) ? (int) $_REQUEST['forum_redirect_to'] : 1 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only pre-fills a hidden form field.
		?>

		<input type="hidden" name="bbp_reply_id"    id="bbp_reply_id"    value="<?php bboss_bbp_reply_id(); ?>" />
		<input type="hidden" name="bbp_reply_to"    id="bbp_reply_to"    value="<?php bboss_bbp_form_reply_to(); ?>" />
		<input type="hidden" name="action"          id="bbp_post_action" value="bbp-edit-reply" />
		<input type="hidden" name="bbp_redirect_page_to" id="bbp_redirect_page_to" value="<?php echo intval( $forum_redirect_to ); ?>" />

		<?php
		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-reply_' . bboss_bbp_get_reply_id(), '_bbp_unfiltered_html_reply', false );}
		?>

		<?php
		wp_nonce_field( 'bbp-edit-reply_' . bboss_bbp_get_reply_id() );

		bboss_forums_edit_link_preview_field( bboss_bbp_get_reply_id() );

	} else {
		?>

		<input type="hidden" name="bbp_topic_id"    id="bbp_topic_id"    value="<?php bboss_bbp_topic_id(); ?>" />
		<input type="hidden" name="bbp_reply_to"    id="bbp_reply_to"    value="<?php bboss_bbp_form_reply_to(); ?>" />
		<input type="hidden" name="action"          id="bbp_post_action" value="bbp-new-reply" />

		<?php
		if ( current_user_can( 'unfiltered_html' ) ) {
			wp_nonce_field( 'bbp-unfiltered-html-reply_' . bboss_bbp_get_topic_id(), '_bbp_unfiltered_html_reply', false );}
		?>

		<?php
		wp_nonce_field( 'bbp-new-reply' );

		// Show redirect field if not viewing a specific topic.
		if ( bboss_bbp_is_query_name( 'bbp_single_topic' ) ) :
			bboss_bbp_redirect_to_field( get_permalink() );

		endif;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_form_fields' ) && ! function_exists( 'bbp_reply_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_reply_form_fields() instead.
	 */
	function bbp_reply_form_fields() {
		return bboss_bbp_reply_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the required hidden fields when editing a user
 *
 * @since bbPress (r2690)
 *
 * @uses bboss_bbp_displayed_user_id() To output the displayed user id
 * @uses wp_nonce_field() To generate a hidden referer field
 */
function bboss_bbp_edit_user_form_fields() {
	?>

	<input type="hidden" name="action"  id="bbp_post_action" value="bbp-update-user" />
	<input type="hidden" name="user_id" id="user_id"         value="<?php bboss_bbp_displayed_user_id(); ?>" />

	<?php
	wp_nonce_field( 'update-user_' . bboss_bbp_get_displayed_user_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_edit_user_form_fields' ) && ! function_exists( 'bbp_edit_user_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_edit_user_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_edit_user_form_fields() instead.
	 */
	function bbp_edit_user_form_fields() {
		return bboss_bbp_edit_user_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Merge topic form fields
 *
 * Output the required hidden fields when merging a topic
 *
 * @since bbPress (r2756)
 *
 * @uses wp_nonce_field() To generate a hidden nonce field
 * @uses bboss_bbp_topic_id() To output the topic id
 */
function bboss_bbp_merge_topic_form_fields() {
	?>

	<input type="hidden" name="action"       id="bbp_post_action" value="bbp-merge-topic" />
	<input type="hidden" name="bbp_topic_id" id="bbp_topic_id"    value="<?php bboss_bbp_topic_id(); ?>" />

	<?php
	wp_nonce_field( 'bbp-merge-topic_' . bboss_bbp_get_topic_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_merge_topic_form_fields' ) && ! function_exists( 'bbp_merge_topic_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_merge_topic_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_merge_topic_form_fields() instead.
	 */
	function bbp_merge_topic_form_fields() {
		return bboss_bbp_merge_topic_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Split topic form fields
 *
 * Output the required hidden fields when splitting a topic
 *
 * @since bbPress (r2756)
 *
 * @uses wp_nonce_field() To generate a hidden nonce field
 */
function bboss_bbp_split_topic_form_fields() {
	?>

	<input type="hidden" name="action"       id="bbp_post_action" value="bbp-split-topic" />
	<input type="hidden" name="bbp_reply_id" id="bbp_reply_id"    value="<?php echo isset( $_GET['reply_id'] ) ? absint( wp_unslash( $_GET['reply_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only pre-fills the hidden reply id of the split form; nothing is changed until the form is posted with its 'bbp-split-topic_' nonce. ?>" />

	<?php
	wp_nonce_field( 'bbp-split-topic_' . bboss_bbp_get_topic_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_split_topic_form_fields' ) && ! function_exists( 'bbp_split_topic_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_split_topic_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_split_topic_form_fields() instead.
	 */
	function bbp_split_topic_form_fields() {
		return bboss_bbp_split_topic_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Move reply form fields
 *
 * Output the required hidden fields when moving a reply
 *
 * @uses wp_nonce_field() To generate a hidden nonce field
 */
function bboss_bbp_move_reply_form_fields() {
	?>

	<input type="hidden" name="action"       id="bbp_post_action" value="bbp-move-reply" />
	<input type="hidden" name="bbp_reply_id" id="bbp_reply_id"    value="<?php echo isset( $_GET['reply_id'] ) ? absint( wp_unslash( $_GET['reply_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only pre-fills the hidden reply id of the move form; nothing is changed until the form is posted with its 'bbp-move-reply_' nonce. ?>" />

	<?php
	wp_nonce_field( 'bbp-move-reply_' . bboss_bbp_get_reply_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_move_reply_form_fields' ) && ! function_exists( 'bbp_move_reply_form_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_move_reply_form_fields()}.
	 *
	 * @deprecated Use bboss_bbp_move_reply_form_fields() instead.
	 */
	function bbp_move_reply_form_fields() {
		return bboss_bbp_move_reply_form_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a textarea or TinyMCE if enabled
 *
 * @since bbPress (r3586)
 *
 * @param array $args
 * @uses bboss_bbp_get_the_content() To return the content to output
 */
function bboss_bbp_the_content( $args = array() ) {
	echo bboss_bbp_get_the_content( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup escaped per value when built; wp_kses_post() would strip the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_the_content' ) && ! function_exists( 'bbp_the_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_the_content()}.
	 *
	 * @deprecated Use bboss_bbp_the_content() instead.
	 */
	function bbp_the_content( $args = array() ) {
		return bboss_bbp_the_content( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return a textarea or TinyMCE if enabled
	 *
	 * @since bbPress (r3586)
	 *
	 * @param array $args
	 *
	 * @uses apply_filter() To filter args and output
	 * @uses wp_parse_pargs() To compare args
	 * @uses bboss_bbp_use_wp_editor() To see if WP editor is in use
	 * @uses bboss_bbp_is_edit() To see if we are editing something
	 * @uses wp_editor() To output the WordPress editor
	 *
	 * @return string HTML from output buffer
	 */
function bboss_bbp_get_the_content( $args = array() ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'context'           => 'topic',
			'before'            => '<div class="bbp-the-content-wrapper">',
			'after'             => '</div>',
			'wpautop'           => true,
			'media_buttons'     => false,
			'textarea_rows'     => '12',
			'tabindex'          => bboss_bbp_get_tab_index(),
			'tabfocus_elements' => 'bbp_topic_title,bbp_topic_tags',
			'editor_class'      => 'bbp-the-content',
			'tinymce'           => false,
			'teeny'             => true,
			'quicktags'         => true,
			'dfw'               => false,
		),
		'get_the_content'
	);

	// If using tinymce, remove our escaping and trust tinymce
	if ( bboss_bbp_use_wp_editor() && ( false !== $r['tinymce'] ) ) {
		remove_filter( 'bbp_get_form_forum_content', 'esc_textarea' );
		remove_filter( 'bbp_get_form_topic_content', 'esc_textarea' );
		remove_filter( 'bbp_get_form_topic_content', 'bbp_code_trick_reverse' );
		remove_filter( 'bbp_get_form_reply_content', 'esc_textarea' );
		remove_filter( 'bbp_get_form_reply_content', 'bbp_code_trick_reverse' );
	}

	// Assume we are not editing
	$post_content = call_user_func( 'bboss_bbp_get_form_' . $r['context'] . '_content' );

	// Start an output buffor
	ob_start();

	// Output something before the editor
	if ( ! empty( $r['before'] ) ) {
		echo wp_kses_post( $r['before'] );
	}

	// Use TinyMCE if available
	if ( bboss_bbp_use_wp_editor() ) :

		// Enable additional TinyMCE plugins before outputting the editor
		add_filter( 'tiny_mce_plugins', 'bbp_get_tiny_mce_plugins' );
		add_filter( 'teeny_mce_plugins', 'bbp_get_tiny_mce_plugins' );
		add_filter( 'teeny_mce_buttons', 'bbp_get_teeny_mce_buttons' );
		add_filter( 'quicktags_settings', 'bbp_get_quicktags_settings' );

		$editor_unique_id = bboss_unique_id( 'forums_editor_' );

		?>
			<div id="bbp_editor_<?php echo esc_attr( $r['context'] ); ?>_content_<?php echo esc_attr( $editor_unique_id ); ?>" class="<?php echo esc_attr( $r['editor_class'] ); ?> bbp_editor_<?php echo esc_attr( $r['context'] ); ?>_content" tabindex="<?php echo esc_attr( $r['tabindex'] ); ?>" data-key="<?php echo esc_attr( $editor_unique_id ); ?>" <?php echo bboss_is_group() ? 'data-suggestions-group-id="' . esc_attr( bboss_get_current_group_id() ) . '"' : ''; ?>><?php echo $post_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the esc_textarea filter on bbp_get_form_forum_content, bbp_get_form_topic_content and bbp_get_form_reply_content. ?></div>
			<input type="hidden" id="bbp_<?php echo esc_attr( $r['context'] ); ?>_content" name="bbp_<?php echo esc_attr( $r['context'] ); ?>_content" value="<?php echo esc_attr( $post_content ); ?>" />
			<?php

			// Output the editor
			// wp_editor( $post_content, 'bbp_' . $r['context'] . '_content', array(
			// 'wpautop'           => $r['wpautop'],
			// 'media_buttons'     => $r['media_buttons'],
			// 'textarea_rows'     => $r['textarea_rows'],
			// 'tabindex'          => $r['tabindex'],
			// 'tabfocus_elements' => $r['tabfocus_elements'],
			// 'editor_class'      => $r['editor_class'],
			// 'tinymce'           => $r['tinymce'],
			// 'teeny'             => $r['teeny'],
			// 'quicktags'         => $r['quicktags'],
			// 'dfw'               => $r['dfw'],
			// ) );

			// Remove additional TinyMCE plugins after outputting the editor
			remove_filter( 'tiny_mce_plugins', 'bbp_get_tiny_mce_plugins' );
			remove_filter( 'teeny_mce_plugins', 'bbp_get_tiny_mce_plugins' );
			remove_filter( 'teeny_mce_buttons', 'bbp_get_teeny_mce_buttons' );
			remove_filter( 'quicktags_settings', 'bbp_get_quicktags_settings' );

			/**
			 * Fallback to normal textarea.
			 *
			 * Note that we do not use esc_textarea() here to prevent double
			 * escaping the editable output, mucking up existing content.
			 */
		else :
			?>

			<textarea id="bbp_<?php echo esc_attr( $r['context'] ); ?>_content" class="<?php echo esc_attr( $r['editor_class'] ); ?>" name="bbp_<?php echo esc_attr( $r['context'] ); ?>_content" cols="60" rows="<?php echo esc_attr( $r['textarea_rows'] ); ?>" tabindex="<?php echo esc_attr( $r['tabindex'] ); ?>" <?php echo bboss_is_group() ? 'data-suggestions-group-id="' . esc_attr( bboss_get_current_group_id() ) . '"' : ''; ?>><?php echo esc_textarea( $post_content ); ?></textarea>

			<?php
		endif;

		// Output something after the editor
		if ( ! empty( $r['after'] ) ) {
			echo wp_kses_post( $r['after'] );
		}

		// Put the output into a usable variable
		$output = ob_get_clean();

		return apply_filters( 'bbp_get_the_content', $output, $args, $post_content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_the_content' ) && ! function_exists( 'bbp_get_the_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_the_content()}.
	 *
	 * @deprecated Use bboss_bbp_get_the_content() instead.
	 */
	function bbp_get_the_content( $args = array() ) {
		return bboss_bbp_get_the_content( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit TinyMCE plugins to match core behaviour
 *
 * @since bbPress (r4574)
 *
 * @param array $plugins
 * @see tiny_mce_plugins, teeny_mce_plugins
 * @return array
 */
function bboss_bbp_get_tiny_mce_plugins( $plugins = array() ) {

	$plugins = (array) $plugins;

	// Unset fullscreen.
	foreach ( $plugins as $key => $value ) {
		if ( 'fullscreen' === $value ) {
			unset( $plugins[ $key ] );
			break;
		}
	}

	// Add the tabfocus plugin.
	$plugins[] = 'tabfocus';

	return apply_filters( 'bbp_get_tiny_mce_plugins', $plugins );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_tiny_mce_plugins' ) && ! function_exists( 'bbp_get_tiny_mce_plugins' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_tiny_mce_plugins()}.
	 *
	 * @deprecated Use bboss_bbp_get_tiny_mce_plugins() instead.
	 */
	function bbp_get_tiny_mce_plugins( $plugins = array() ) {
		return bboss_bbp_get_tiny_mce_plugins( $plugins );
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit TeenyMCE buttons to match allowedtags
 *
 * @since bbPress (r4605)
 *
 * @param array $buttons
 * @see teeny_mce_buttons
 * @return array
 */
function bboss_bbp_get_teeny_mce_buttons( $buttons = array() ) {

	// Remove some buttons from TeenyMCE.
	$buttons = array_diff(
		$buttons,
		array(
			'underline',
			'justifyleft',
			'justifycenter',
			'justifyright',
		)
	);

	// Images
	// array_push( $buttons, 'image' );

	return apply_filters( 'bbp_get_teeny_mce_buttons', $buttons );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_teeny_mce_buttons' ) && ! function_exists( 'bbp_get_teeny_mce_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_teeny_mce_buttons()}.
	 *
	 * @deprecated Use bboss_bbp_get_teeny_mce_buttons() instead.
	 */
	function bbp_get_teeny_mce_buttons( $buttons = array() ) {
		return bboss_bbp_get_teeny_mce_buttons( $buttons );
	}
}
// @bbwt-com-end compat-layer


/**
 * Edit TinyMCE quicktags buttons to match allowedtags
 *
 * @since bbPress (r4606)
 *
 * @param array $buttons
 * @see quicktags_settings
 * @return array Quicktags settings
 */
function bboss_bbp_get_quicktags_settings( $settings = array() ) {

	// Get buttons out of settings.
	$buttons_array = explode( ',', $settings['buttons'] );

	// Diff the ones we don't want out.
	$buttons = array_diff(
		$buttons_array,
		array(
			'ins',
			'more',
			'spell',
		)
	);

	// Put them back into a string in the $settings array.
	$settings['buttons'] = implode( ',', $buttons );

	return apply_filters( 'bbp_get_quicktags_settings', $settings );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_quicktags_settings' ) && ! function_exists( 'bbp_get_quicktags_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_quicktags_settings()}.
	 *
	 * @deprecated Use bboss_bbp_get_quicktags_settings() instead.
	 */
	function bbp_get_quicktags_settings( $settings = array() ) {
		return bboss_bbp_get_quicktags_settings( $settings );
	}
}
// @bbwt-com-end compat-layer


/** Views *********************************************************************/

/**
 * Output the view id
 *
 * @since bbPress (r2789)
 *
 * @param string $view Optional. View id.
 * @uses bboss_bbp_get_view_id() To get the view id
 */
function bboss_bbp_view_id( $view = '' ) {
	echo esc_attr( bboss_bbp_get_view_id( $view ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_view_id' ) && ! function_exists( 'bbp_view_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_view_id()}.
	 *
	 * @deprecated Use bboss_bbp_view_id() instead.
	 */
	function bbp_view_id( $view = '' ) {
		return bboss_bbp_view_id( $view );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the view id.
 *
 * Use view id if supplied, otherwise bboss_bbp_get_view_rewrite_id() query var.
 *
 * @since bbPress (r2789)
 *
 * @param string $view Optional. View id.
 * @uses sanitize_key() To sanitize the view id
 * @uses get_query_var() To get the view id query variable
 * @uses bboss_bbp_get_view_rewrite_id() To get the view rewrite ID
 * @return bool|string ID on success, false on failure
 */
function bboss_bbp_get_view_id( $view = '' ) {
	$bbp = bboss_forums();

	// User supplied string.
	if ( ! empty( $view ) && is_string( $view ) ) {
		$view_id = sanitize_key( $view );

		// Current view ID.
	} elseif ( ! empty( $bbp->current_view_id ) ) {
		$view_id = $bbp->current_view_id;

		// Querying for view.
	} else {
		$view_id = get_query_var( bboss_bbp_get_view_rewrite_id() );
	}

	// Filter & return.
	return apply_filters( 'bbp_get_view_id', $view_id, $view );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_view_id' ) && ! function_exists( 'bbp_get_view_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_view_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_view_id() instead.
	 */
	function bbp_get_view_id( $view = '' ) {
		return bboss_bbp_get_view_id( $view );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the view name aka title
 *
 * @since bbPress (r2789)
 *
 * @param string $view Optional. View id.
 * @uses bboss_bbp_get_view_title() To get the view title
 */
function bboss_bbp_view_title( $view = '' ) {
	echo esc_html( bboss_bbp_get_view_title( $view ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_view_title' ) && ! function_exists( 'bbp_view_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_view_title()}.
	 *
	 * @deprecated Use bboss_bbp_view_title() instead.
	 */
	function bbp_view_title( $view = '' ) {
		return bboss_bbp_view_title( $view );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the view name aka title
	 *
	 * If a view id is supplied, that is used. Otherwise the bbp_view
	 * query var is checked for.
	 *
	 * @since bbPress (r2789)
	 *
	 * @param string $view Optional. View id.
	 * @uses bboss_bbp_get_view_id() To get the view id
	 * @return bool|string Title on success, false on failure
	 */
function bboss_bbp_get_view_title( $view = '' ) {
	$bbp = bboss_forums();

	$view = bboss_bbp_get_view_id( $view );
	if ( empty( $view ) ) {
		return false;
	}

	return $bbp->views[ $view ]['title'];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_view_title' ) && ! function_exists( 'bbp_get_view_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_view_title()}.
	 *
	 * @deprecated Use bboss_bbp_get_view_title() instead.
	 */
	function bbp_get_view_title( $view = '' ) {
		return bboss_bbp_get_view_title( $view );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the view url
 *
 * @since bbPress (r2789)
 *
 * @param string $view Optional. View id.
 * @uses bboss_bbp_get_view_url() To get the view url
 */
function bboss_bbp_view_url( $view = false ) {
	echo esc_url( bboss_bbp_get_view_url( $view ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_view_url' ) && ! function_exists( 'bbp_view_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_view_url()}.
	 *
	 * @deprecated Use bboss_bbp_view_url() instead.
	 */
	function bbp_view_url( $view = false ) {
		return bboss_bbp_view_url( $view );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the view url
	 *
	 * @since bbPress (r2789)
	 *
	 * @param string $view Optional. View id.
	 * @uses sanitize_title() To sanitize the view id
	 * @uses home_url() To get blog home url
	 * @uses add_query_arg() To add custom args to the url
	 * @uses apply_filters() Calls 'bbp_get_view_url' with the view url,
	 *                        used view id
	 * @return string View url (or home url if the view was not found)
	 */
function bboss_bbp_get_view_url( $view = false ) {

	$view = bboss_bbp_get_view_id( $view );
	if ( empty( $view ) ) {
		return home_url();
	}

	// Pretty permalinks.
	if ( bboss_bbp_use_pretty_urls() ) {
		$url = trailingslashit( bboss_bbp_get_root_url() . bboss_bbp_get_view_slug() ) . $view;
		$url = home_url( user_trailingslashit( $url ) );

		// Unpretty permalinks.
	} else {
		$url = add_query_arg( array( bboss_bbp_get_view_rewrite_id() => $view ), home_url( '/' ) );
	}

	return apply_filters( 'bbp_get_view_link', $url, $view );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_view_url' ) && ! function_exists( 'bbp_get_view_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_view_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_view_url() instead.
	 */
	function bbp_get_view_url( $view = false ) {
		return bboss_bbp_get_view_url( $view );
	}
}
// @bbwt-com-end compat-layer


/** Query *********************************************************************/

/**
 * Check the passed parameter against the current _bbp_query_name
 *
 * @since bbPress (r2980)
 *
 * @uses bboss_bbp_get_query_name() Get the query var '_bbp_query_name'
 * @return bool True if match, false if not
 */
function bboss_bbp_is_query_name( $name = '' ) {
	return (bool) ( bboss_bbp_get_query_name() === $name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_query_name' ) && ! function_exists( 'bbp_is_query_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_query_name()}.
	 *
	 * @deprecated Use bboss_bbp_is_query_name() instead.
	 */
	function bbp_is_query_name( $name = '' ) {
		return bboss_bbp_is_query_name( $name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the '_bbp_query_name' setting
 *
 * @since bbPress (r2695)
 *
 * @uses get_query_var() To get the query var '_bbp_query_name'
 * @return string To return the query var value
 */
function bboss_bbp_get_query_name() {
	return get_query_var( '_bbp_query_name' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_query_name' ) && ! function_exists( 'bbp_get_query_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_query_name()}.
	 *
	 * @deprecated Use bboss_bbp_get_query_name() instead.
	 */
	function bbp_get_query_name() {
		return bboss_bbp_get_query_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set the '_bbp_query_name' setting to $name
 *
 * @since bbPress (r2692)
 *
 * @param string $name What to set the query var to
 * @uses set_query_var() To set the query var '_bbp_query_name'
 */
function bboss_bbp_set_query_name( $name = '' ) {
	set_query_var( '_bbp_query_name', $name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_set_query_name' ) && ! function_exists( 'bbp_set_query_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_set_query_name()}.
	 *
	 * @deprecated Use bboss_bbp_set_query_name() instead.
	 */
	function bbp_set_query_name( $name = '' ) {
		return bboss_bbp_set_query_name( $name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Used to clear the '_bbp_query_name' setting
 *
 * @since bbPress (r2692)
 *
 * @uses bboss_bbp_set_query_name() To set the query var '_bbp_query_name' value to ''
 */
function bboss_bbp_reset_query_name() {
	bboss_bbp_set_query_name();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reset_query_name' ) && ! function_exists( 'bbp_reset_query_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reset_query_name()}.
	 *
	 * @deprecated Use bboss_bbp_reset_query_name() instead.
	 */
	function bbp_reset_query_name() {
		return bboss_bbp_reset_query_name();
	}
}
// @bbwt-com-end compat-layer


/** Breadcrumbs ***************************************************************/

/**
 * Output the page title as a breadcrumb
 *
 * @since bbPress (r2589)
 *
 * @param string $sep Separator. Defaults to '&larr;'
 * @param bool   $current_page Include the current item
 * @param bool   $root Include the root page if one exists
 * @uses bboss_bbp_get_breadcrumb() To get the breadcrumb
 */
function bboss_bbp_title_breadcrumb( $args = array() ) {
	echo wp_kses_post( bboss_bbp_get_breadcrumb( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_title_breadcrumb' ) && ! function_exists( 'bbp_title_breadcrumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_title_breadcrumb()}.
	 *
	 * @deprecated Use bboss_bbp_title_breadcrumb() instead.
	 */
	function bbp_title_breadcrumb( $args = array() ) {
		return bboss_bbp_title_breadcrumb( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a breadcrumb
 *
 * @since bbPress (r2589)
 *
 * @uses bboss_bbp_get_breadcrumb() To get the breadcrumb
 *
 * @param bool   $current_page Include the current item.
 * @param bool   $root         Include the root page if one exists.
 * @param string $sep          Separator. Defaults to '&larr;'.
 */
function bboss_bbp_breadcrumb( $args = array() ) {
	echo wp_kses_post( bboss_bbp_get_breadcrumb( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_breadcrumb' ) && ! function_exists( 'bbp_breadcrumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_breadcrumb()}.
	 *
	 * @deprecated Use bboss_bbp_breadcrumb() instead.
	 */
	function bbp_breadcrumb( $args = array() ) {
		return bboss_bbp_breadcrumb( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return a breadcrumb ( forum -> topic -> reply )
	 *
	 * @since bbPress (r2589)
	 *
	 * @param string $sep          Separator. Defaults to '&larr;'.
	 * @param bool   $current_page Include the current item.
	 * @param bool   $root         Include the root page if one exists.
	 *
	 * @uses get_post() To get the post
	 * @uses bboss_bbp_get_forum_permalink() To get the forum link
	 * @uses bboss_bbp_get_topic_permalink() To get the topic link
	 * @uses bboss_bbp_get_reply_permalink() To get the reply link
	 * @uses get_permalink() To get the permalink
	 * @uses bboss_bbp_get_forum_post_type() To get the forum post type
	 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
	 * @uses bboss_bbp_get_reply_post_type() To get the reply post type
	 * @uses bboss_bbp_get_forum_title() To get the forum title
	 * @uses bboss_bbp_get_topic_title() To get the topic title
	 * @uses bboss_bbp_get_reply_title() To get the reply title
	 * @uses get_the_title() To get the title
	 * @uses apply_filters() Calls 'bbp_get_breadcrumb' with the crumbs
	 * @return string Breadcrumbs
	 */
function bboss_bbp_get_breadcrumb( $args = array() ) {

	// Turn off breadcrumbs.
	if ( apply_filters( 'bbp_no_breadcrumb', is_front_page() ) ) {
		return;
	}

	// Define variables.
	$front_id         = $root_id                                 = 0;
	$ancestors        = $crumbs           = $tag_data            = array();
	$pre_root_text    = $pre_front_text   = $pre_current_text    = '';
	$pre_include_root = $pre_include_home = $pre_include_current = true;

	/** Home Text */

	// No custom home text.
	if ( empty( $args['home_text'] ) ) {

		$front_id = get_option( 'page_on_front' );

		// Set home text to page title.
		if ( ! empty( $front_id ) ) {
			$pre_front_text = get_the_title( $front_id );

			// Default to 'Home'.
		} else {
			$pre_front_text = __( 'Home', 'buddyboss' );
		}
	}

	/** Root Text */

	// No custom root text.
	if ( empty( $args['root_text'] ) ) {
		$page = bboss_bbp_get_page_by_path( bboss_bbp_get_root_slug() );
		if ( ! empty( $page ) ) {
			$root_id = $page->ID;
		}
		$pre_root_text = bboss_bbp_get_forum_archive_title();
	}

	/** Includes */

	// Root slug is also the front page.
	if ( ! empty( $front_id ) && ( $front_id === $root_id ) ) {
		$pre_include_root = false;
	}

	// Don't show root if viewing forum archive.
	if ( bboss_bbp_is_forum_archive() ) {
		$pre_include_root = false;
	}

	// Don't show root if viewing page in place of forum archive.
	if ( ! empty( $root_id ) && ( ( is_single() || is_page() ) && ( $root_id === get_the_ID() ) ) ) {
		$pre_include_root = false;
	}

	/** Current Text */

	// Search page.
	if ( bboss_bbp_is_search() ) {
		$pre_current_text = bboss_bbp_get_search_title();

		// Forum archive.
	} elseif ( bboss_bbp_is_forum_archive() ) {
		$pre_current_text = bboss_bbp_get_forum_archive_title();

		// Topic archive.
	} elseif ( bboss_bbp_is_topic_archive() ) {
		$pre_current_text = bboss_bbp_get_topic_archive_title();

		// View.
	} elseif ( bboss_bbp_is_single_view() ) {
		$pre_current_text = bboss_bbp_get_view_title();

		// Single Forum.
	} elseif ( bboss_bbp_is_single_forum() ) {
		$pre_current_text = bboss_bbp_get_forum_title();

		// Single Topic.
	} elseif ( bboss_bbp_is_single_topic() ) {
		$pre_current_text = bboss_bbp_get_topic_title();

		// Single Topic.
	} elseif ( bboss_bbp_is_single_reply() ) {
		$pre_current_text = bboss_bbp_get_reply_title();

		// Topic Tag (or theme compat topic tag).
	} elseif ( bboss_bbp_is_topic_tag() || ( get_query_var( 'bbp_topic_tag' ) && ! bboss_bbp_is_topic_tag_edit() ) ) {

		// Always include the tag name.
		$tag_data[] = bboss_bbp_get_topic_tag_name();

		// If capable, include a link to edit the tag.
		if ( current_user_can( 'manage_topic_tags' ) ) {
			$tag_data[] = '<a href="' . esc_url( bboss_bbp_get_topic_tag_edit_link() ) . '" class="bbp-edit-topic-tag-link">' . esc_html__( '(Edit)', 'buddyboss' ) . '</a>';
		}

		// Implode the results of the tag data.
		/* translators: %s: tag name(s). */
		$pre_current_text = sprintf( __( 'Discussion Tag: %s', 'buddyboss' ), implode( ' ', $tag_data ) );

		// Edit Topic Tag.
	} elseif ( bboss_bbp_is_topic_tag_edit() ) {
		$pre_current_text = __( 'Edit', 'buddyboss' );

		// Single.
	} else {
		$pre_current_text = get_the_title();
	}

	/** Parse Args */

	// Parse args.
	$r = bboss_bbp_parse_args(
		$args,
		array(

			// HTML.
			'before'          => '<div class="bbp-breadcrumb"><p>',
			'after'           => '</p></div>',

			// Separator.
			'sep'             => is_rtl() ? __( '&lsaquo;', 'buddyboss' ) : __( '&rsaquo;', 'buddyboss' ),
			'pad_sep'         => 1,
			'sep_before'      => '<span class="bbp-breadcrumb-sep">',
			'sep_after'       => '</span>',

			// Crumbs.
			'crumb_before'    => '',
			'crumb_after'     => '',

			// Home.
			'include_home'    => $pre_include_home,
			'home_text'       => $pre_front_text,

			// Forum root.
			'include_root'    => $pre_include_root,
			'root_text'       => $pre_root_text,

			// Current.
			'include_current' => $pre_include_current,
			'current_text'    => $pre_current_text,
			'current_before'  => '<span class="bbp-breadcrumb-current">',
			'current_after'   => '</span>',
		),
		'get_breadcrumb'
	);

	/** Ancestors */

	// Get post ancestors.
	if ( is_singular() || bboss_bbp_is_forum_edit() || bboss_bbp_is_topic_edit() || bboss_bbp_is_reply_edit() ) {
		$ancestors = array_reverse( (array) get_post_ancestors( get_the_ID() ) );
	}

	// Do we want to include a link to home?
	if ( ! empty( $r['include_home'] ) || empty( $r['home_text'] ) ) {
		$crumbs[] = '<a href="' . esc_url( trailingslashit( home_url() ) ) . '" class="bbp-breadcrumb-home">' . $r['home_text'] . '</a>';
	}

	// Do we want to include a link to the forum root?
	if ( ! empty( $r['include_root'] ) || empty( $r['root_text'] ) ) {

		// Page exists at root slug path, so use its permalink.
		$page = bboss_bbp_get_page_by_path( bboss_bbp_get_root_slug() );
		if ( ! empty( $page ) ) {
			$root_url = get_permalink( $page->ID );

			// Use the root slug.
		} else {
			$root_url = get_post_type_archive_link( bboss_bbp_get_forum_post_type() );
		}

		// Add the breadcrumb.
		$crumbs[] = '<a href="' . esc_url( $root_url ) . '" class="bbp-breadcrumb-root">' . $r['root_text'] . '</a>';
	}

	// Ancestors exist.
	if ( ! empty( $ancestors ) ) {

		// Loop through parents.
		foreach ( (array) $ancestors as $parent_id ) {

			// Parents.
			$parent = get_post( $parent_id );

			// Skip parent if empty or error.
			if ( empty( $parent ) || is_wp_error( $parent ) ) {
				continue;
			}

			// Switch through post_type to ensure correct filters are applied.
			switch ( $parent->post_type ) {

				// Forum.
				case bboss_bbp_get_forum_post_type():
					$crumbs[] = '<a href="' . esc_url( bboss_bbp_get_forum_permalink( $parent->ID ) ) . '" class="bbp-breadcrumb-forum">' . bboss_bbp_get_forum_title( $parent->ID ) . '</a>';
					break;

				// Topic.
				case bboss_bbp_get_topic_post_type():
					$crumbs[] = '<a href="' . esc_url( bboss_bbp_get_topic_permalink( $parent->ID ) ) . '" class="bbp-breadcrumb-topic">' . bboss_bbp_get_topic_title( $parent->ID ) . '</a>';
					break;

				// Reply (Note: not in most themes).
				case bboss_bbp_get_reply_post_type():
					$crumbs[] = '<a href="' . esc_url( bboss_bbp_get_reply_permalink( $parent->ID ) ) . '" class="bbp-breadcrumb-reply">' . bboss_bbp_get_reply_title( $parent->ID ) . '</a>';
					break;

				// WordPress Post/Page/Other.
				default:
					$crumbs[] = '<a href="' . esc_url( get_permalink( $parent->ID ) ) . '" class="bbp-breadcrumb-item">' . get_the_title( $parent->ID ) . '</a>';
					break;
			}
		}

		// Edit topic tag.
	} elseif ( bboss_bbp_is_topic_tag_edit() ) {
		/* translators: %s: topic tag name. */
		$crumbs[] = '<a href="' . esc_url( get_term_link( bboss_bbp_get_topic_tag_id(), bboss_bbp_get_topic_tag_tax_id() ) ) . '" class="bbp-breadcrumb-topic-tag">' . sprintf( __( 'Discussion Tag: %s', 'buddyboss' ), bboss_bbp_get_topic_tag_name() ) . '</a>';

		// Search.
	} elseif ( bboss_bbp_is_search() && bboss_bbp_get_search_terms() ) {
		$crumbs[] = '<a href="' . esc_url( bboss_bbp_get_search_url() ) . '" class="bbp-breadcrumb-search">' . esc_html__( 'Search', 'buddyboss' ) . '</a>';
	}

	/** Current */

	// Add current page to breadcrumb.
	if ( ! empty( $r['include_current'] ) || empty( $r['current_text'] ) ) {
		$crumbs[] = $r['current_before'] . $r['current_text'] . $r['current_after'];
	}

	/** Separator */

	// Wrap the separator in before/after before padding and filter.
	if ( ! empty( $r['sep'] ) ) {
		$sep = $r['sep_before'] . $r['sep'] . $r['sep_after'];
	}

	// Pad the separator.
	if ( ! empty( $r['pad_sep'] ) ) {
		if ( function_exists( 'mb_strlen' ) ) {
			$sep = str_pad( $sep, mb_strlen( $sep ) + ( (int) $r['pad_sep'] * 2 ), ' ', STR_PAD_BOTH );
		} else {
			$sep = str_pad( $sep, strlen( $sep ) + ( (int) $r['pad_sep'] * 2 ), ' ', STR_PAD_BOTH );
		}
	}

	/** Finish Up */

	// Filter the separator and breadcrumb.
	$sep    = apply_filters( 'bbp_breadcrumb_separator', $sep );
	$crumbs = apply_filters( 'bbp_breadcrumbs', $crumbs );

	// Build the trail.
	$trail = ! empty( $crumbs ) ? ( $r['before'] . $r['crumb_before'] . implode( $sep . $r['crumb_after'] . $r['crumb_before'], $crumbs ) . $r['crumb_after'] . $r['after'] ) : '';

	return apply_filters( 'bbp_get_breadcrumb', $trail, $crumbs, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_breadcrumb' ) && ! function_exists( 'bbp_get_breadcrumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_breadcrumb()}.
	 *
	 * @deprecated Use bboss_bbp_get_breadcrumb() instead.
	 */
	function bbp_get_breadcrumb( $args = array() ) {
		return bboss_bbp_get_breadcrumb( $args );
	}
}
// @bbwt-com-end compat-layer


/** Topic Tags ***************************************************************/

/**
 * Output all of the allowed tags in HTML format with attributes.
 *
 * This is useful for displaying in the post area, which elements and
 * attributes are supported. As well as any plugins which want to display it.
 *
 * @since bbPress (r2780)
 *
 * @uses bboss_bbp_get_allowed_tags()
 */
function bboss_bbp_allowed_tags() {
	echo wp_kses_post( bboss_bbp_get_allowed_tags() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_allowed_tags' ) && ! function_exists( 'bbp_allowed_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_allowed_tags()}.
	 *
	 * @deprecated Use bboss_bbp_allowed_tags() instead.
	 */
	function bbp_allowed_tags() {
		return bboss_bbp_allowed_tags();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display all of the allowed tags in HTML format with attributes.
 *
 * This is useful for displaying in the post area, which elements and
 * attributes are supported. As well as any plugins which want to display it.
 *
 * @since bbPress (r2780)
 *
 * @uses bboss_bbp_kses_allowed_tags() To get the allowed tags
 * @uses apply_filters() Calls 'bbp_allowed_tags' with the tags
 * @return string HTML allowed tags entity encoded.
 */
function bboss_bbp_get_allowed_tags() {

	$allowed = '';

	foreach ( (array) bboss_bbp_kses_allowed_tags() as $tag => $attributes ) {
		$allowed .= '<' . $tag;
		if ( 0 < count( $attributes ) ) {
			foreach ( array_keys( $attributes ) as $attribute ) {
				$allowed .= ' ' . $attribute . '=""';
			}
		}
		$allowed .= '> ';
	}

	return apply_filters( 'bbp_get_allowed_tags', htmlentities( $allowed, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_allowed_tags' ) && ! function_exists( 'bbp_get_allowed_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_allowed_tags()}.
	 *
	 * @deprecated Use bboss_bbp_get_allowed_tags() instead.
	 */
	function bbp_get_allowed_tags() {
		return bboss_bbp_get_allowed_tags();
	}
}
// @bbwt-com-end compat-layer


/** Errors & Messages *********************************************************/

/**
 * Display possible errors & messages inside a template file
 *
 * @since bbPress (r2688)
 *
 * @uses WP_Error bbPress::errors::get_error_codes() To get the error codes
 * @uses WP_Error bbPress::errors::get_error_data() To get the error data
 * @uses WP_Error bbPress::errors::get_error_messages() To get the error
 *                                                       messages
 * @uses is_wp_error() To check if it's a {@link WP_Error}
 */
function bboss_bbp_template_notices() {

	// Bail if no notices or errors
	if ( ! bboss_bbp_has_errors() ) {
		return;
	}

	// Define local variable(s)
	$errors = $messages = array();

	// Get Forums
	$bbp = bboss_forums();

	// Loop through notices
	foreach ( $bbp->errors->get_error_codes() as $code ) {

		// Get notice severity
		$severity = $bbp->errors->get_error_data( $code );

		// Loop through notices and separate errors from messages
		foreach ( $bbp->errors->get_error_messages( $code ) as $error ) {
			if ( 'message' === $severity ) {
				$messages[] = $error;
			} else {
				$errors[] = $error;
			}
		}
	}

	// Display errors first...
	if ( ! empty( $errors ) ) :
		?>

		<div class="bp-feedback error">
			<span class="bp-icon" aria-hidden="true"></span>
			<p>
				<?php echo wp_kses_post( implode( "</p>
<p>", $errors ) ); ?>
			</p>
		</div>

		<?php
	endif;

	// ...and messages last
	if ( ! empty( $messages ) ) :
		?>

		<div class="bp-feedback info">
			<span class="bp-icon" aria-hidden="true"></span>
			<p>
				<?php echo wp_kses_post( implode( "</p>
<p>", $messages ) ); ?>
			</p>
		</div>

		<?php
	endif;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_template_notices' ) && ! function_exists( 'bbp_template_notices' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_template_notices()}.
	 *
	 * @deprecated Use bboss_bbp_template_notices() instead.
	 */
	function bbp_template_notices() {
		return bboss_bbp_template_notices();
	}
}
// @bbwt-com-end compat-layer


/** Login/logout/register/lost pass *******************************************/

/**
 * Output the logout link
 *
 * @since bbPress (r2827)
 *
 * @param string $redirect_to Redirect to url
 * @uses bboss_bbp_get_logout_link() To get the logout link
 */
function bboss_bbp_logout_link( $redirect_to = '' ) {
	echo wp_kses_post( bboss_bbp_get_logout_link( $redirect_to ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_logout_link' ) && ! function_exists( 'bbp_logout_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_logout_link()}.
	 *
	 * @deprecated Use bboss_bbp_logout_link() instead.
	 */
	function bbp_logout_link( $redirect_to = '' ) {
		return bboss_bbp_logout_link( $redirect_to );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the logout link
	 *
	 * @since bbPress (r2827)
	 *
	 * @param string $redirect_to Redirect to url
	 * @uses wp_logout_url() To get the logout url
	 * @uses apply_filters() Calls 'bbp_get_logout_link' with the logout link and
	 *                        redirect to url
	 * @return string The logout link
	 */
function bboss_bbp_get_logout_link( $redirect_to = '' ) {
	return apply_filters( 'bbp_get_logout_link', '<a href="' . esc_url( wp_logout_url( $redirect_to ) ) . '" class="button logout-link">' . esc_html__( 'Log Out', 'buddyboss' ) . '</a>', $redirect_to );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_logout_link' ) && ! function_exists( 'bbp_get_logout_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_logout_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_logout_link() instead.
	 */
	function bbp_get_logout_link( $redirect_to = '' ) {
		return bboss_bbp_get_logout_link( $redirect_to );
	}
}
// @bbwt-com-end compat-layer


/** Title *********************************************************************/

/**
 * Custom page title for Forums pages
 *
 * @since bbPress (r2788)
 *
 * @param string $title Optional. The title (not used).
 * @param string $sep Optional, default is '&raquo;'. How to separate the
 *                     various items within the page title.
 * @param string $seplocation Optional. Direction to display title, 'right'.
 * @uses bboss_bbp_is_single_user() To check if it's a user profile page
 * @uses bboss_bbp_is_single_user_edit() To check if it's a user profile edit page
 * @uses bboss_bbp_is_user_home() To check if the profile page is of the current user
 * @uses get_query_var() To get the user id
 * @uses get_userdata() To get the user data
 * @uses bboss_bbp_is_single_forum() To check if it's a forum
 * @uses bboss_bbp_get_forum_title() To get the forum title
 * @uses bboss_bbp_is_single_topic() To check if it's a topic
 * @uses bboss_bbp_get_topic_title() To get the topic title
 * @uses bboss_bbp_is_single_reply() To check if it's a reply
 * @uses bboss_bbp_get_reply_title() To get the reply title
 * @uses is_tax() To check if it's the tag page
 * @uses get_queried_object() To get the queried object
 * @uses bboss_bbp_is_single_view() To check if it's a view
 * @uses bboss_bbp_get_view_title() To get the view title
 * @uses apply_filters() Calls 'bbp_raw_title' with the title
 * @uses apply_filters() Calls 'bbp_profile_page_wp_title' with the title,
 *                        separator and separator location
 * @return string The tite
 */
function bboss_bbp_title( $title = '', $sep = '&raquo;', $seplocation = '' ) {

	// Title array.
	$new_title = array();

	/** Archives */

	// Forum Archive.
	if ( bboss_bbp_is_forum_archive() ) {
		$new_title['text'] = bboss_bbp_get_forum_archive_title();

		// Topic Archive.
	} elseif ( bboss_bbp_is_topic_archive() ) {
		$new_title['text'] = bboss_bbp_get_topic_archive_title();

		/** Edit */

		// Forum edit page.
	} elseif ( bboss_bbp_is_forum_edit() ) {
		$new_title['text']   = bboss_bbp_get_forum_title();
		/* translators: %s: forum title. */
		$new_title['format'] = esc_attr__( 'Forum Edit: %s', 'buddyboss' );

		// Topic edit page.
	} elseif ( bboss_bbp_is_topic_edit() ) {
		$new_title['text']   = bboss_bbp_get_topic_title();
		/* translators: %s: discussion title. */
		$new_title['format'] = esc_attr__( 'Discussion Edit: %s', 'buddyboss' );

		// Reply edit page.
	} elseif ( bboss_bbp_is_reply_edit() ) {
		$new_title['text']   = bboss_bbp_get_reply_title();
		/* translators: %s: reply title. */
		$new_title['format'] = esc_attr__( 'Reply Edit: %s', 'buddyboss' );

		// Topic tag edit page.
	} elseif ( bboss_bbp_is_topic_tag_edit() ) {
		$new_title['text']   = bboss_bbp_get_topic_tag_name();
		/* translators: %s: topic tag name. */
		$new_title['format'] = esc_attr__( 'Discussion Tag Edit: %s', 'buddyboss' );

		/** Singles */

		// Forum page.
	} elseif ( bboss_bbp_is_single_forum() ) {
		$new_title['text']   = bboss_bbp_get_forum_title();
		/* translators: %s: forum title. */
		$new_title['format'] = esc_attr__( 'Forum: %s', 'buddyboss' );

		// Topic page.
	} elseif ( bboss_bbp_is_single_topic() ) {
		$new_title['text']   = bboss_bbp_get_topic_title();
		/* translators: %s: discussion title. */
		$new_title['format'] = esc_attr__( 'Discussion: %s', 'buddyboss' );

		// Replies.
	} elseif ( bboss_bbp_is_single_reply() ) {
		$new_title['text'] = bboss_bbp_get_reply_title();

		// Topic tag page.
	} elseif ( bboss_bbp_is_topic_tag() || get_query_var( 'bbp_topic_tag' ) ) {
		$new_title['text']   = bboss_bbp_get_topic_tag_name();
		/* translators: %s: topic tag name. */
		$new_title['format'] = esc_attr__( 'Discussion Tag: %s', 'buddyboss' );

		/** Users */

		// Profile page.
	} elseif ( bboss_bbp_is_single_user() ) {

		// User is viewing their own profile
		if ( bboss_bbp_is_user_home() ) {
			$new_title['text'] = esc_attr_x( 'Your', 'User viewing his/her own profile', 'buddyboss' );

			// User is viewing someone else's profile (so use their display name)
		} else {
			/* translators: %s: User display name. */
			$new_title['text'] = sprintf( esc_attr_x( "%s's", 'User viewing another users profile', 'buddyboss' ), bboss_core_get_user_displayname( bboss_bbp_get_user_id() ) );
		}

		// User topics created
		if ( bboss_bbp_is_single_user_topics() ) {
			/* translators: %s: user display name. */
			$new_title['format'] = esc_attr__( '%s Discussions', 'buddyboss' );

			// User rueplies created
		} elseif ( bboss_bbp_is_single_user_replies() ) {
			/* translators: %s: user display name. */
			$new_title['format'] = esc_attr__( '%s Replies', 'buddyboss' );

			// User favorites
		} elseif ( bboss_bbp_is_favorites() ) {
			/* translators: %s: user display name. */
			$new_title['format'] = esc_attr__( '%s Saved', 'buddyboss' );

			// User subscriptions
		} elseif ( bboss_bbp_is_subscriptions() ) {
			/* translators: %s: user display name. */
			$new_title['format'] = esc_attr__( '%s Subscriptions', 'buddyboss' );

			// User "home"
		} else {
			/* translators: %s: user display name. */
			$new_title['format'] = esc_attr__( '%s Profile', 'buddyboss' );
		}

		// Profile edit page
	} elseif ( bboss_bbp_is_single_user_edit() ) {

		// Current user
		if ( bboss_bbp_is_user_home_edit() ) {
			$new_title['text'] = esc_attr__( 'Edit Your Profile', 'buddyboss' );

			// Other user
		} else {
			$new_title['text']   = bboss_core_get_user_displayname( bboss_bbp_get_user_id() );
			/* translators: %s: User display name. */
			$new_title['format'] = esc_attr__( "Edit %s's Profile", 'buddyboss' );
		}

		/** Views */

		// Views
	} elseif ( bboss_bbp_is_single_view() ) {
		$new_title['text']   = bboss_bbp_get_view_title();
		/* translators: %s: view title. */
		$new_title['format'] = esc_attr__( 'View: %s', 'buddyboss' );

		/** Search */

		// Search
	} elseif ( bboss_bbp_is_search() ) {
		$new_title['text'] = bboss_bbp_get_search_title();
	}

	// This filter is deprecated. Use 'bbp_before_title_parse_args' instead.
	$new_title = apply_filters( 'bbp_raw_title_array', $new_title );

	// Set title array defaults
	$new_title = bboss_bbp_parse_args(
		$new_title,
		array(
			'text'   => $title,
			'format' => '%s',
		),
		'title'
	);

	// Get the formatted raw title
	$new_title = sprintf( $new_title['format'], $new_title['text'] );

	// Filter the raw title
	$new_title = apply_filters( 'bbp_raw_title', $new_title, $sep, $seplocation );

	// Compare new title with original title
	if ( $new_title === $title ) {
		return $title;
	}

	// The title is built from forum, discussion, tag and member names: escape it for output.
	$new_title = esc_html( $new_title );

	// Temporary separator, for accurate flipping, if necessary
	$t_sep  = '%WP_TITILE_SEP%';
	$prefix = '';

	if ( ! empty( $new_title ) ) {
		$prefix = " $sep ";
	}

	// sep on right, so reverse the order
	if ( 'right' === $seplocation ) {
		$new_title_array = array_reverse( explode( $t_sep, $new_title ) );
		$new_title       = implode( " $sep ", $new_title_array ) . $prefix;

		// sep on left, do not reverse
	} else {
		$new_title_array = explode( $t_sep, $new_title );
		$new_title       = $prefix . implode( " $sep ", $new_title_array );
	}

	// Filter and return
	return apply_filters( 'bbp_title', $new_title, $sep, $seplocation );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_title' ) && ! function_exists( 'bbp_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_title()}.
	 *
	 * @deprecated Use bboss_bbp_title() instead.
	 */
	function bbp_title( $title = '', $sep = '&raquo;', $seplocation = '' ) {
		return bboss_bbp_title( $title, $sep, $seplocation );
	}
}
// @bbwt-com-end compat-layer


/**
 * Link preview edit field.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param integer $post_id Topic or Reply id.
 */
function bboss_forums_edit_link_preview_field( $post_id ) {
	$link_data         = array();
	$link_preview_data = get_post_meta( $post_id, '_link_preview_data', true );
	if ( ! empty( $link_preview_data ) && count( $link_preview_data ) ) {
		$link_data['embed']                 = 0;
		$link_data['url']                   = ( ! empty( $link_preview_data['url'] ) ? $link_preview_data['url'] : '' );
		$link_data['link_image_index_save'] = $link_preview_data['link_image_index_save'];
	}

	$link_embed = get_post_meta( $post_id, '_link_embed', true );
	if ( ! empty( $link_embed ) ) {
		$link_data['url']   = $link_embed;
		$link_data['embed'] = 1;
	}

	if ( isset( $link_data['url'] ) && ! empty( $link_data['url'] ) ) {
		$link_data_string = htmlentities( wp_json_encode( $link_data ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
		?>
		<input type="hidden" name="bb_link_url" id="bb_link_url" value="<?php echo esc_attr( $link_data_string ); ?>"/>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_edit_link_preview_field' ) && ! function_exists( 'bb_forums_edit_link_preview_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_edit_link_preview_field()}.
	 *
	 * @deprecated Use bboss_forums_edit_link_preview_field() instead.
	 */
	function bb_forums_edit_link_preview_field( $post_id ) {
		return bboss_forums_edit_link_preview_field( $post_id );
	}
}
// @bbwt-com-end compat-layer

