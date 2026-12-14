<?php
/**
 * BuddyBoss Activity Template Functions.
 *
 * @package BuddyBoss\Activity
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Output the activity component slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_slug() {
	echo esc_attr( bboss_get_activity_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_slug' ) && ! function_exists( 'bp_activity_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_slug()}.
	 *
	 * @deprecated Use bboss_activity_slug() instead.
	 */
	function bp_activity_slug() {
		return bboss_activity_slug();
	}
}
// @bbwt-com-end compat-layer

/**
 * Return the activity component slug.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string The activity component slug.
 */
function bboss_get_activity_slug() {

	/**
	 * Filters the activity component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Activity component slug.
	 */
	return apply_filters( 'bp_get_activity_slug', bboss()->activity->slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_slug' ) && ! function_exists( 'bp_get_activity_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_slug()}.
	 *
	 * @deprecated Use bboss_get_activity_slug() instead.
	 */
	function bp_get_activity_slug() {
		return bboss_get_activity_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity component root slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_root_slug() {
	echo esc_attr( bboss_get_activity_root_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_root_slug' ) && ! function_exists( 'bp_activity_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_root_slug()}.
	 *
	 * @deprecated Use bboss_activity_root_slug() instead.
	 */
	function bp_activity_root_slug() {
		return bboss_activity_root_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity component root slug.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string The activity component root slug.
 */
function bboss_get_activity_root_slug() {

	/**
	 * Filters the activity component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $root_slug Activity component root slug.
	 */
	return apply_filters( 'bp_get_activity_root_slug', bboss()->activity->root_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_root_slug' ) && ! function_exists( 'bp_get_activity_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_root_slug()}.
	 *
	 * @deprecated Use bboss_get_activity_root_slug() instead.
	 */
	function bp_get_activity_root_slug() {
		return bboss_get_activity_root_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output activity directory permalink.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_directory_permalink() {
	echo esc_url( bboss_get_activity_directory_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_directory_permalink' ) && ! function_exists( 'bp_activity_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_directory_permalink()}.
	 *
	 * @deprecated Use bboss_activity_directory_permalink() instead.
	 */
	function bp_activity_directory_permalink() {
		return bboss_activity_directory_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return activity directory permalink.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string Activity directory permalink.
 */
function bboss_get_activity_directory_permalink() {

	/**
	 * Filters the activity directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $url Permalink url for the activity directory.
	 */
	return apply_filters( 'bp_get_activity_directory_permalink', trailingslashit( bboss_get_root_domain() . '/' . bboss_get_activity_root_slug() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_directory_permalink' ) && ! function_exists( 'bp_get_activity_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_directory_permalink()}.
	 *
	 * @deprecated Use bboss_get_activity_directory_permalink() instead.
	 */
	function bp_get_activity_directory_permalink() {
		return bboss_get_activity_directory_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Initialize the activity loop.
 *
 * Based on the $args passed, bboss_has_activities() populates the
 * $activities_template global, enabling the use of BuddyPress templates and
 * template functions to display a list of activity items.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.4.0 Introduced the `$fields` parameter.
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param array|string $args {
 *     Arguments for limiting the contents of the activity loop. Most arguments
 *     are in the same format as {@link BBoss_Activity_Activity::get()}. However,
 *     because the format of the arguments accepted here differs in a number of
 *     ways, and because bboss_has_activities() determines some default arguments in
 *     a dynamic fashion, we list all accepted arguments here as well.
 *
 *     Arguments can be passed as an associative array, or as a URL querystring
 *     (eg, 'user_id=4&display_comments=threaded').
 *
 *     @type int               $page             Which page of results to fetch. Using page=1 without per_page will result
 *                                               in no pagination. Default: 1.
 *     @type int|bool          $per_page         Number of results per page. Default: 20.
 *     @type string            $page_arg         String used as a query parameter in pagination links. Default: 'acpage'.
 *     @type int|bool          $max              Maximum number of results to return. Default: false (unlimited).
 *     @type string            $fields           Activity fields to retrieve. 'all' to fetch entire activity objects,
 *                                               'ids' to get only the activity IDs. Default 'all'.
 *     @type string|bool       $count_total      If true, an additional DB query is run to count the total activity items
 *                                               for the query. Default: false.
 *     @type string            $sort             'ASC' or 'DESC'. Default: 'DESC'.
 *     @type array|bool        $exclude          Array of activity IDs to exclude. Default: false.
 *     @type array|bool        $in               Array of IDs to limit query by (IN). 'in' is intended to be used in
 *                                               conjunction with other filter parameters. Default: false.
 *     @type array|bool        $include          Array of exact activity IDs to query. Providing an 'include' array will
 *                                               override all other filters passed in the argument array. When viewing the
 *                                               permalink page for a single activity item, this value defaults to the ID of
 *                                               that item. Otherwise the default is false.
 *     @type array             $meta_query       Limit by activitymeta by passing an array of meta_query conditions. See
 *                                               {@link WP_Meta_Query::queries} for a description of the syntax.
 *     @type array             $date_query       Limit by date by passing an array of date_query conditions. See first
 *                                               parameter of {@link WP_Date_Query::__construct()} for syntax.
 *     @type array             $filter_query     Advanced activity filtering.  See {@link BBoss_Activity_Query::__construct()}.
 *     @type string            $search_terms     Limit results by a search term. Default: false.
 *     @type string            $scope            Use a BuddyPress pre-built filter.
 *                                                 - 'just-me' retrieves items belonging only to a user; this is equivalent
 *                                                   to passing a 'user_id' argument.
 *                                                 - 'friends' retrieves items belonging to the friends of a user.
 *                                                 - 'groups' retrieves items belonging to groups to which a user belongs to.
 *                                                 - 'favorites' retrieves a user's favorited activity items.
 *                                                 - 'mentions' retrieves items where a user has received an @-mention.
 *                                               The default value of 'scope' is set to one of the above if that value
 *                                               appears in the appropriate place in the URL; eg, 'scope' will be 'groups'
 *                                               when visiting http://example.com/members/joe/activity/groups/. Otherwise
 *                                               defaults to false.
 *     @type int|array|bool    $user_id          The ID(s) of user(s) whose activity should be fetched. Pass a single ID or
 *                                               an array of IDs. When viewing a user profile page (but not that user's
 *                                               activity subpages, ie My Connections, My Groups, etc), 'user_id' defaults to
 *                                               the ID of the displayed user. Otherwise the default is false.
 *     @type string|array|bool $object           Filters by the `component` column in the database, which is generally the
 *                                               component ID in the case of BuddyPress components, or the plugin slug in
 *                                               the case of plugins. For example, 'groups' will limit results to those that
 *                                               are associated with the BP Groups component. Accepts a single component
 *                                               string, or an array of multiple components. Defaults to 'groups' when
 *                                               viewing the page of a single group, the My Groups activity filter, or the
 *                                               Activity > Groups filter of a user profile. Otherwise defaults to false.
 *     @type string|array|bool $action           Filters by the `type` column in the database, which is a string
 *                                               categorizing the activity item (eg, 'new_blog_post', 'created_group').
 *                                               Accepts a comma-delimited string or an array of types. Default: false.
 *     @type int|array|bool    $primary_id       Filters by the `item_id` column in the database. The meaning of
 *                                               'primary_id' differs between components/types; for example, in the case of
 *                                               'created_group', 'primary_id' is the ID of the group. Accepts a single ID,
 *                                               or an array of multiple IDs. When viewing a single group, defaults to the
 *                                               current group ID. When viewing a user's Groups stream page, defaults to the
 *                                               IDs of the user's groups. Otherwise defaults to false.
 *     @type int|array|bool    $secondary_id     Filters by the `secondary_item_id` column in the database. The meaning of
 *                                               'secondary_id' differs between components/types. Accepts a single ID, or an
 *                                               array of multiple IDs. Defaults to false.
 *     @type int               $offset           Return only activity items with an ID greater than or equal to this one.
 *                                               Note that providing an offset will disable pagination. Default: false.
 *     @type string|bool       $display_comments How to handle activity comments. Possible values:
 *                                                 - 'threaded' - comments appear in a threaded tree, under their parent
 *                                                   items.
 *                                                 - 'stream' - the activity feed is presented in a flat manner, with
 *                                                   comments sorted in chronological order alongside other activity items.
 *                                                 - false - don't fetch activity comments at all.
 *                                               Default: 'threaded'.
 *     @type bool              $show_hidden      Whether to show items marked hide_sitewide. Defaults to false, except in
 *                                               the following cases:
 *                                                 - User is viewing his own activity feed.
 *                                                 - User is viewing the activity feed of a non-public group of which he
 *                                                   is a member.
 *     @type string|bool       $spam             Spam status. 'ham_only', 'spam_only', or false to show all activity
 *                                               regardless of spam status. Default: 'ham_only'.
 *     @type bool              $populate_extras  Whether to pre-fetch the activity metadata for the queried items.
 *                                               Default: true.
 * }
 * @return bool Returns true when activities are found, otherwise false.
 */
function bboss_has_activities( $args = '' ) {
	global $activities_template;

	$args = bboss_parse_args( $args );

	// Get BuddyPress.
	$bp = bboss();

	/*
	 * Smart Defaults.
	 */

	// User filtering.
	$user_id = bboss_displayed_user_id()
		? bboss_displayed_user_id()
		: false;

	// The default scope should recognize custom slugs.
	$scope = array_key_exists( bboss_current_action(), (array) $bp->loaded_components )
		? $bp->loaded_components[ bboss_current_action() ]
		: (
		( ! empty( bboss_current_action() ) && ! is_numeric( bboss_current_action() ) )
			? bboss_current_action()
			: ( isset( $_REQUEST['scope'] ) ? bboss_activity_get_request_scope( map_deep( wp_unslash( $_REQUEST['scope'] ), 'sanitize_text_field' ) ) : 'all' ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only registered scope names pass.
		);

	// AJAX takes the URL from the Referer, so its segment can be anything. Outside a group,
	// one that no scope handles would add no condition to the query (PROD-10890).
	if ( ! bboss_is_group() ) {
		$scope = bboss_activity_get_request_scope( $scope );
	}

	if ( bboss_is_user_activity() || bboss_is_activity_directory() ) {

		// Scope from the heartbeat passed from the filter dropdown.
		$scope = ! empty( $args['scope'] ) ? $args['scope'] : $scope;
	}

	$scope = bboss_activity_default_scope( $scope );

	// Group filtering.
	if ( bboss_is_group() ) {
		$object          = $bp->groups->id;
		$args['privacy'] = ( isset( $args['privacy'] ) ? $args['privacy'] : array( 'public' ) );
		$primary_id      = bboss_get_current_group_id();
		$show_hidden     = (bool) ( bboss_groups_is_user_member( bboss_loggedin_user_id(), $primary_id ) || bboss_current_user_can( 'bp_moderate' ) );
	} else {
		$object      = false;
		$primary_id  = false;
		$show_hidden = false;
	}

	// Support for permalinks on single item pages: /groups/my-group/activity/124/.
	$include = bboss_is_current_action( bboss_get_activity_slug() )
		? bboss_action_variable( 0 )
		: false;

	$search_terms_default = false;
	$search_query_arg     = bboss_core_get_component_search_query_arg( 'activity' );
	if ( ! empty( $_REQUEST[ $search_query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_terms_default = stripslashes( bboss_sanitize_posted_content( $_REQUEST[ $search_query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only search term, unslashed here and escaped by BP_Activity_Activity::get() (bp_esc_like() and $wpdb->prepare()).
	}

	/*
	 * Parse Args.
	 */

	// Note: any params used for filtering can be a single value, or multiple
	// values comma separated.
	$r = bboss_parse_args(
		$args,
		array(
			'display_comments'  => 'threaded',   // False for none, stream/threaded - show comments in the stream or threaded under items.
			'include'           => $include,     // Pass an activity_id or string of IDs comma-separated.
			'exclude'           => false,        // Pass an activity_id or string of IDs comma-separated.
			'in'                => false,        // Comma-separated list or array of activity IDs among which to search.
			'sort'              => 'DESC',       // Sort DESC or ASC.
			'page'              => 1,            // Which page to load.
			'per_page'          => 20,           // Number of items per page.
			'page_arg'          => 'acpage',     // See https://buddypress.trac.wordpress.org/ticket/3679.
			'max'               => false,        // Max number to return.
			'fields'            => 'all',
			'count_total'       => false,
			'show_hidden'       => $show_hidden, // Show activity items that are hidden site-wide?
			'spam'              => 'ham_only',   // Hide spammed items.

			// Scope - pre-built activity filters for a user (friends/groups/favorites/mentions).
			'scope'             => $scope,

			// Filtering.
			'user_id'           => $user_id,     // user_id to filter on.
			'object'            => $object,      // Object to filter on e.g. groups, profile, status, friends.
			'action'            => false,        // Action to filter on e.g. activity_update, profile_updated.
			'primary_id'        => $primary_id,  // Object ID to filter on e.g. a group_id or blog_id etc.
			'secondary_id'      => false,        // Secondary object ID to filter on e.g. a post_id.
			'offset'            => false,        // Return only items >= this ID.
			'since'             => false,        // Return only items recorded since this Y-m-d H:i:s date.
			'privacy'           => false,        // privacy to filter on - public, onlyme, loggedin, friends, media, document.

			'meta_query'        => false,        // Filter on activity meta. See WP_Meta_Query for format.
			'date_query'        => false,        // Filter by date. See first parameter of WP_Date_Query for format.
			'filter_query'      => false,        // Advanced filtering.  See BP_Activity_Query for format.

			// @bbwt-com-start paid-activity-features
			// Pinned post.
			'pin_type'          => '',           // Show pinned post for type of feed - group, activity.
			// @bbwt-com-end paid-activity-features

			// Searching.
			'search_terms'      => $search_terms_default,
			'update_meta_cache' => true,
			'status'            => bboss_get_activity_published_status(),
		),
		'has_activities'
	);

	/*
	 * Smart Overrides.
	 */

	// Translate various values for 'display_comments'
	// This allows disabling comments via ?display_comments=0
	// or =none or =false. Final true is a strict type check. See #5029.
	if ( in_array( $r['display_comments'], array( 0, '0', 'none', 'false' ), true ) ) {
		$r['display_comments'] = false;
	}

	// Ignore pagination if an offset is passed.
	if ( ! empty( $r['offset'] ) ) {
		$r['page'] = 0;
	}

	// Search terms.
	if ( ! empty( $_REQUEST['s'] ) && empty( $r['search_terms'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$r['search_terms'] = bboss_sanitize_posted_content( $_REQUEST['s'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only search term, escaped by BP_Activity_Activity::get() (bp_esc_like() and $wpdb->prepare()).
	}

	// Do not exceed the maximum per page.
	if ( ! empty( $r['max'] ) && ( (int) $r['per_page'] > (int) $r['max'] ) ) {
		$r['per_page'] = $r['max'];
	}

	/**
	 * Filters whether BuddyPress should enable afilter support.
	 *
	 * Support for basic filters in earlier BP versions is disabled by default.
	 * To enable, put add_filter( 'bp_activity_enable_afilter_support', '__return_true' );
	 * into bp-custom.php or your theme's functions.php.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $value True if BuddyPress should enable afilter support.
	 */
	if ( isset( $_GET['afilter'] ) && apply_filters( 'bp_activity_enable_afilter_support', false ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$r['filter'] = array(
			'object' => sanitize_text_field( wp_unslash( $_GET['afilter'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		);
	} elseif (
		(
			'just-me' === $scope &&
			bboss_is_activity_directory()
		) ||
		(
			! empty( $r['user_id'] ) ||
			! empty( $r['object'] ) ||
			! empty( $r['action'] ) ||
			! empty( $r['primary_id'] ) ||
			! empty( $r['secondary_id'] ) ||
			! empty( $r['offset'] ) ||
			! empty( $r['since'] )
		)
	) {
		if ( 'just-me' === $scope && bboss_is_activity_directory() ) {
			$r['user_id'] = bboss_loggedin_user_id();
		}

		$r['filter'] = array(
			'user_id'      => $r['user_id'],
			'object'       => $r['object'],
			'action'       => $r['action'],
			'primary_id'   => $r['primary_id'],
			'secondary_id' => $r['secondary_id'],
			'offset'       => $r['offset'],
			'since'        => $r['since'],
		);
	} else {
		$r['filter'] = false;
	}

	// If specific activity items have been requested, override the $hide_spam
	// argument. This prevents backpat errors with AJAX.
	if ( ! empty( $r['include'] ) && ( 'ham_only' === $r['spam'] ) ) {
		$r['spam'] = 'all';
	}

	// @bbwt-com-start paid-activity-features
	// Pinned post.
	if ( empty( $r['pin_type'] ) ) {
		$r['pin_type'] = bboss_activity_pin_type( $r );
	}
	// @bbwt-com-end paid-activity-features

	/*
	 * Query
	 */

	$activities_template = new BBoss_Activity_Template( $r );

	/**
	 * Filters whether or not there are activity items to display.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool   $value               Whether or not there are activity items to display.
	 * @param string $activities_template Current activities template being used.
	 * @param array  $r                   Array of arguments passed into the BBoss_Activity_Template class.
	 */
	return apply_filters( 'bp_has_activities', $activities_template->has_activities(), $activities_template, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_activities' ) && ! function_exists( 'bp_has_activities' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_activities()}.
	 *
	 * @deprecated Use bboss_has_activities() instead.
	 */
	function bp_has_activities( $args = '' ) {
		return bboss_has_activities( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if there are still activities left in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return bool Returns true when activities are found.
 */
function bboss_activities() {
	global $activities_template;
	return $activities_template->user_activities();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activities' ) && ! function_exists( 'bp_activities' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activities()}.
	 *
	 * @deprecated Use bboss_activities() instead.
	 */
	function bp_activities() {
		return bboss_activities();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the current activity object in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return object The current activity within the loop.
 */
function bboss_the_activity() {
	global $activities_template;
	return $activities_template->the_activity();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_activity' ) && ! function_exists( 'bp_the_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_activity()}.
	 *
	 * @deprecated Use bboss_the_activity() instead.
	 */
	function bp_the_activity() {
		return bboss_the_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for the Load More link.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_activity_load_more_link() {
	echo esc_url( bboss_get_activity_load_more_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_load_more_link' ) && ! function_exists( 'bp_activity_load_more_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_load_more_link()}.
	 *
	 * @deprecated Use bboss_activity_load_more_link() instead.
	 */
	function bp_activity_load_more_link() {
		return bboss_activity_load_more_link();
	}
}
// @bbwt-com-end compat-layer

/**
 * Get the URL for the Load More link.
 *
 * @since BuddyPress 2.1.0
 *
 * @return string $link
 */
function bboss_get_activity_load_more_link() {
	global $activities_template;

	$url  = bboss_get_requested_url();
	$link = add_query_arg( $activities_template->pag_arg, $activities_template->pag_page + 1, $url );

	/**
	 * Filters the Load More link URL.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $link                The "Load More" link URL with appropriate query args.
	 * @param string $url                 The original URL.
	 * @param object $activities_template The activity template loop global.
	 */
	return apply_filters( 'bp_get_activity_load_more_link', $link, $url, $activities_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_load_more_link' ) && ! function_exists( 'bp_get_activity_load_more_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_load_more_link()}.
	 *
	 * @deprecated Use bboss_get_activity_load_more_link() instead.
	 */
	function bp_get_activity_load_more_link() {
		return bboss_get_activity_load_more_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity pagination count.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 */
function bboss_activity_pagination_count() {
	echo esc_html( bboss_get_activity_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_pagination_count' ) && ! function_exists( 'bp_activity_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_pagination_count()}.
	 *
	 * @deprecated Use bboss_activity_pagination_count() instead.
	 */
	function bp_activity_pagination_count() {
		return bboss_activity_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity pagination count.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The pagination text.
 */
function bboss_get_activity_pagination_count() {
	global $activities_template;

	$start_num = intval( ( $activities_template->pag_page - 1 ) * $activities_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $activities_template->pag_num - 1 ) > $activities_template->total_activity_count ) ? $activities_template->total_activity_count : $start_num + ( $activities_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $activities_template->total_activity_count );

	/* translators: 1: number, 2: number, 3: number. */
	$message = sprintf( _n( 'Viewing 1 item', 'Viewing %1$s - %2$s of %3$s items', $activities_template->total_activity_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	return $message;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_pagination_count' ) && ! function_exists( 'bp_get_activity_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_activity_pagination_count() instead.
	 */
	function bp_get_activity_pagination_count() {
		return bboss_get_activity_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity pagination links.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_pagination_links() {
	echo wp_kses_post( bboss_get_activity_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_pagination_links' ) && ! function_exists( 'bp_activity_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_pagination_links()}.
	 *
	 * @deprecated Use bboss_activity_pagination_links() instead.
	 */
	function bp_activity_pagination_links() {
		return bboss_activity_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity pagination links.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The pagination links.
 */
function bboss_get_activity_pagination_links() {
	global $activities_template;

	/**
	 * Filters the activity pagination link output.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $pag_links Output for the activity pagination links.
	 */
	return apply_filters( 'bp_get_activity_pagination_links', $activities_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_pagination_links' ) && ! function_exists( 'bp_get_activity_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_pagination_links()}.
	 *
	 * @deprecated Use bboss_get_activity_pagination_links() instead.
	 */
	function bp_get_activity_pagination_links() {
		return bboss_get_activity_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return true when there are more activity items to be shown than currently appear.
 *
 * @since BuddyPress 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return bool $has_more_items True if more items, false if not.
 */
function bboss_activity_has_more_items() {
	global $activities_template;

	if ( ! empty( $activities_template->has_more_items ) ) {
		$has_more_items = true;
	} else {
		$remaining_pages = 0;

		if ( ! empty( $activities_template->pag_page ) ) {
			$remaining_pages = floor( ( $activities_template->total_activity_count - 1 ) / ( $activities_template->pag_num * $activities_template->pag_page ) );
		}

		$has_more_items = (int) $remaining_pages > 0;
	}

	/**
	 * Filters whether there are more activity items to display.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $has_more_items Whether or not there are more activity items to display.
	 */
	return apply_filters( 'bp_activity_has_more_items', $has_more_items );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_more_items' ) && ! function_exists( 'bp_activity_has_more_items' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_more_items()}.
	 *
	 * @deprecated Use bboss_activity_has_more_items() instead.
	 */
	function bp_activity_has_more_items() {
		return bboss_activity_has_more_items();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity count.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_count() {
	echo esc_html( bboss_get_activity_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_count' ) && ! function_exists( 'bp_activity_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_count()}.
	 *
	 * @deprecated Use bboss_activity_count() instead.
	 */
	function bp_activity_count() {
		return bboss_activity_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity count.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activity count.
 */
function bboss_get_activity_count() {
	global $activities_template;

	/**
	 * Filters the activity count for the activity template.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $activity_count The count for total activity.
	 */
	return apply_filters( 'bp_get_activity_count', (int) $activities_template->activity_count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_count' ) && ! function_exists( 'bp_get_activity_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_count()}.
	 *
	 * @deprecated Use bboss_get_activity_count() instead.
	 */
	function bp_get_activity_count() {
		return bboss_get_activity_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the number of activities per page.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_per_page() {
	echo esc_html( bboss_get_activity_per_page() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_per_page' ) && ! function_exists( 'bp_activity_per_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_per_page()}.
	 *
	 * @deprecated Use bboss_activity_per_page() instead.
	 */
	function bp_activity_per_page() {
		return bboss_activity_per_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the number of activities per page.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activities per page.
 */
function bboss_get_activity_per_page() {
	global $activities_template;

	/**
	 * Filters the activity posts per page value.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $pag_num How many post should be displayed for pagination.
	 */
	return apply_filters( 'bp_get_activity_per_page', (int) $activities_template->pag_num );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_per_page' ) && ! function_exists( 'bp_get_activity_per_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_per_page()}.
	 *
	 * @deprecated Use bboss_get_activity_per_page() instead.
	 */
	function bp_get_activity_per_page() {
		return bboss_get_activity_per_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activities title.
 *
 * @since BuddyPress 1.0.0
 *
 * @todo Deprecate.
 */
function bboss_activities_title() {
	echo esc_html( bboss_get_activities_title() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activities_title' ) && ! function_exists( 'bp_activities_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activities_title()}.
	 *
	 * @deprecated Use bboss_activities_title() instead.
	 */
	function bp_activities_title() {
		return bboss_activities_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activities title.
 *
 * @since BuddyPress 1.0.0
 *
 * @global string $bp_activity_title
 * @todo Deprecate.
 *
 * @return string The activities title.
 */
function bboss_get_activities_title() {
	global $bp_activity_title;

	/**
	 * Filters the activities title for the activity template.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $bp_activity_title The title to be displayed.
	 */
	return apply_filters( 'bp_get_activities_title', $bp_activity_title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activities_title' ) && ! function_exists( 'bp_get_activities_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activities_title()}.
	 *
	 * @deprecated Use bboss_get_activities_title() instead.
	 */
	function bp_get_activities_title() {
		return bboss_get_activities_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output text when there is no activity
 *
 * @since BuddyPress 1.0.0
 *
 * @todo Deprecate.
 */
function bboss_activities_no_activity() {
	echo esc_html( bboss_get_activities_no_activity() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activities_no_activity' ) && ! function_exists( 'bp_activities_no_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activities_no_activity()}.
	 *
	 * @deprecated Use bboss_activities_no_activity() instead.
	 */
	function bp_activities_no_activity() {
		return bboss_activities_no_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get text when there is no activity
 *
 * @since BuddyPress 1.0.0
 *
 * @global string $bp_activity_no_activity
 * @todo Deprecate.
 *
 * @return string
 */
function bboss_get_activities_no_activity() {
	global $bp_activity_no_activity;

	/**
	 * Filters the text used when there is no activity to display.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $bp_activity_no_activity Text to display for no activity.
	 */
	return apply_filters( 'bp_get_activities_no_activity', $bp_activity_no_activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activities_no_activity' ) && ! function_exists( 'bp_get_activities_no_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activities_no_activity()}.
	 *
	 * @deprecated Use bboss_get_activities_no_activity() instead.
	 */
	function bp_get_activities_no_activity() {
		return bboss_get_activities_no_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity ID.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_id() {
	echo esc_attr( bboss_get_activity_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_id' ) && ! function_exists( 'bp_activity_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_id()}.
	 *
	 * @deprecated Use bboss_activity_id() instead.
	 */
	function bp_activity_id() {
		return bboss_activity_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity ID.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activity ID.
 */
function bboss_get_activity_id() {
	global $activities_template;

	$activity_id = 0;
	if ( isset( $activities_template ) && isset( $activities_template->activity ) && isset( $activities_template->activity->id ) ) {
		$activity_id = $activities_template->activity->id;
	}

	/**
	 * Filters the activity ID being displayed.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $id The activity ID.
	 */
	return apply_filters( 'bp_get_activity_id', $activity_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_id' ) && ! function_exists( 'bp_get_activity_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_id()}.
	 *
	 * @deprecated Use bboss_get_activity_id() instead.
	 */
	function bp_get_activity_id() {
		return bboss_get_activity_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity item ID.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_item_id() {
	echo esc_attr( bboss_get_activity_item_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_item_id' ) && ! function_exists( 'bp_activity_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_item_id()}.
	 *
	 * @deprecated Use bboss_activity_item_id() instead.
	 */
	function bp_activity_item_id() {
		return bboss_activity_item_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity item ID.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activity item ID.
 */
function bboss_get_activity_item_id() {
	global $activities_template;

	/**
	 * Filters the activity item ID being displayed.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $item_id The activity item ID.
	 */
	return apply_filters( 'bp_get_activity_item_id', $activities_template->activity->item_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_item_id' ) && ! function_exists( 'bp_get_activity_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_item_id()}.
	 *
	 * @deprecated Use bboss_get_activity_item_id() instead.
	 */
	function bp_get_activity_item_id() {
		return bboss_get_activity_item_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity secondary item ID.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_secondary_item_id() {
	echo esc_attr( bboss_get_activity_secondary_item_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_secondary_item_id' ) && ! function_exists( 'bp_activity_secondary_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_secondary_item_id()}.
	 *
	 * @deprecated Use bboss_activity_secondary_item_id() instead.
	 */
	function bp_activity_secondary_item_id() {
		return bboss_activity_secondary_item_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity secondary item ID.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activity secondary item ID.
 */
function bboss_get_activity_secondary_item_id() {
	global $activities_template;

	/**
	 * Filters the activity secondary item ID being displayed.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $secondary_item_id The activity secondary item ID.
	 */
	return apply_filters( 'bp_get_activity_secondary_item_id', $activities_template->activity->secondary_item_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_secondary_item_id' ) && ! function_exists( 'bp_get_activity_secondary_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_secondary_item_id()}.
	 *
	 * @deprecated Use bboss_get_activity_secondary_item_id() instead.
	 */
	function bp_get_activity_secondary_item_id() {
		return bboss_get_activity_secondary_item_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the date the activity was recorded.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_date_recorded() {
	echo esc_html( bboss_get_activity_date_recorded() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_date_recorded' ) && ! function_exists( 'bp_activity_date_recorded' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_date_recorded()}.
	 *
	 * @deprecated Use bboss_activity_date_recorded() instead.
	 */
	function bp_activity_date_recorded() {
		return bboss_activity_date_recorded();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the date the activity was updated.
 *
 * @since BuddyBoss 2.8.20
 */
function bboss_activity_date_updated() {
	echo esc_html( bboss_get_activity_date_updated() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_date_updated' ) && ! function_exists( 'bb_activity_date_updated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_date_updated()}.
	 *
	 * @deprecated Use bboss_activity_date_updated() instead.
	 */
	function bb_activity_date_updated() {
		return bboss_activity_date_updated();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the date the activity was recorded.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The date the activity was recorded.
 */
function bboss_get_activity_date_recorded() {
	global $activities_template;

	/**
	 * Filters the date the activity was recorded.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $date_recorded The activity's date.
	 */
	return apply_filters( 'bp_get_activity_date_recorded', $activities_template->activity->date_recorded );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_date_recorded' ) && ! function_exists( 'bp_get_activity_date_recorded' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_date_recorded()}.
	 *
	 * @deprecated Use bboss_get_activity_date_recorded() instead.
	 */
	function bp_get_activity_date_recorded() {
		return bboss_get_activity_date_recorded();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the date the activity was updated.
 *
 * @since BuddyBoss 2.8.20
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The date the activity was updated.
 */
function bboss_get_activity_date_updated() {
	global $activities_template;

	/**
	 * Filters the date the activity was updated.
	 *
	 * @since BuddyBoss 2.8.20
	 *
	 * @param int $date_updated The activity's date.
	 */
	return apply_filters( 'bb_get_activity_date_updated', $activities_template->activity->date_updated );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_date_updated' ) && ! function_exists( 'bb_get_activity_date_updated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_date_updated()}.
	 *
	 * @deprecated Use bboss_get_activity_date_updated() instead.
	 */
	function bb_get_activity_date_updated() {
		return bboss_get_activity_date_updated();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the display name of the member who posted the activity.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_activity_member_display_name() {
	echo esc_html( bboss_get_activity_member_display_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_member_display_name' ) && ! function_exists( 'bp_activity_member_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_member_display_name()}.
	 *
	 * @deprecated Use bboss_activity_member_display_name() instead.
	 */
	function bp_activity_member_display_name() {
		return bboss_activity_member_display_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the display name of the member who posted the activity.
 *
 * @since BuddyPress 2.1.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The date the activity was recorded.
 */
function bboss_get_activity_member_display_name() {
	global $activities_template;

	// Resolve for the current viewer (respects last-name visibility); never the raw WP display_name.
	$retval = isset( $activities_template->activity )
		? bboss_activity_get_item_user_displayname( $activities_template->activity )
		: '';

	/**
	 * Filters the display name of the member who posted the activity.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param int $retval Display name for the member who posted.
	 */
	return apply_filters( 'bp_get_activity_member_display_name', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_member_display_name' ) && ! function_exists( 'bp_get_activity_member_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_member_display_name()}.
	 *
	 * @deprecated Use bboss_get_activity_member_display_name() instead.
	 */
	function bp_get_activity_member_display_name() {
		return bboss_get_activity_member_display_name();
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_get_activity_member_display_name', 'wp_filter_kses' );
add_filter( 'bp_get_activity_member_display_name', 'stripslashes' );
add_filter( 'bp_get_activity_member_display_name', 'strip_tags' );
add_filter( 'bp_get_activity_member_display_name', 'esc_html' );

/**
 * Output the activity object name.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_object_name() {
	echo esc_html( bboss_get_activity_object_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_object_name' ) && ! function_exists( 'bp_activity_object_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_object_name()}.
	 *
	 * @deprecated Use bboss_activity_object_name() instead.
	 */
	function bp_activity_object_name() {
		return bboss_activity_object_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity object name.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity object name.
 */
function bboss_get_activity_object_name() {
	global $activities_template;

	/**
	 * Filters the activity object name.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $activity_component The activity object name.
	 */
	return apply_filters( 'bp_get_activity_object_name', $activities_template->activity->component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_object_name' ) && ! function_exists( 'bp_get_activity_object_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_object_name()}.
	 *
	 * @deprecated Use bboss_get_activity_object_name() instead.
	 */
	function bp_get_activity_object_name() {
		return bboss_get_activity_object_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity type.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_type() {
	echo esc_attr( bboss_get_activity_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_type' ) && ! function_exists( 'bp_activity_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_type()}.
	 *
	 * @deprecated Use bboss_activity_type() instead.
	 */
	function bp_activity_type() {
		return bboss_activity_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity type.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity type.
 */
function bboss_get_activity_type() {
	global $activities_template;

	/**
	 * Filters the activity type.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $activity_type The activity type.
	 */
	return apply_filters( 'bp_get_activity_type', $activities_template->activity->type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_type' ) && ! function_exists( 'bp_get_activity_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_type()}.
	 *
	 * @deprecated Use bboss_get_activity_type() instead.
	 */
	function bp_get_activity_type() {
		return bboss_get_activity_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity action name.
 *
 * Just a wrapper for bboss_activity_type().
 *
 * @since BuddyPress 1.2.0
 * @deprecated 1.5.0
 *
 * @todo Properly deprecate in favor of bboss_activity_type() and
 *       remove redundant echo
 */
function bboss_activity_action_name() {
	echo esc_attr( bboss_activity_type() ); }
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_action_name' ) && ! function_exists( 'bp_activity_action_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_action_name()}.
	 *
	 * @deprecated Use bboss_activity_action_name() instead.
	 */
	function bp_activity_action_name() {
		return bboss_activity_action_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity type.
 *
 * Just a wrapper for bboss_get_activity_type().
 *
 * @since BuddyPress 1.2.0
 * @deprecated 1.5.0
 *
 * @todo Properly deprecate in favor of bboss_get_activity_type().
 *
 * @return string The activity type.
 */
function bboss_get_activity_action_name() {
	return bboss_get_activity_type(); }
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_action_name' ) && ! function_exists( 'bp_get_activity_action_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_action_name()}.
	 *
	 * @deprecated Use bboss_get_activity_action_name() instead.
	 */
	function bp_get_activity_action_name() {
		return bboss_get_activity_action_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity user ID.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_activity_user_id() {
	echo esc_attr( bboss_get_activity_user_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_user_id' ) && ! function_exists( 'bp_activity_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_user_id()}.
	 *
	 * @deprecated Use bboss_activity_user_id() instead.
	 */
	function bp_activity_user_id() {
		return bboss_activity_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity user ID.
 *
 * @since BuddyPress 1.1.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int The activity user ID.
 */
function bboss_get_activity_user_id() {
	global $activities_template;

	/**
	 * Filters the activity user ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $user_id The activity user ID.
	 */
	return apply_filters( 'bp_get_activity_user_id', $activities_template->activity->user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_user_id' ) && ! function_exists( 'bp_get_activity_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_user_id()}.
	 *
	 * @deprecated Use bboss_get_activity_user_id() instead.
	 */
	function bp_get_activity_user_id() {
		return bboss_get_activity_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity user link.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_user_link() {
	echo wp_kses_post( bboss_get_activity_user_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_user_link' ) && ! function_exists( 'bp_activity_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_user_link()}.
	 *
	 * @deprecated Use bboss_activity_user_link() instead.
	 */
	function bp_activity_user_link() {
		return bboss_activity_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity user link.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string $link The activity user link.
 */
function bboss_get_activity_user_link() {
	global $activities_template;

	if ( empty( $activities_template->activity->user_id ) || empty( $activities_template->activity->user_nicename ) || empty( $activities_template->activity->user_login ) ) {
		$link = $activities_template->activity->primary_link;
	} else {
		$link = bboss_core_get_user_domain( $activities_template->activity->user_id, $activities_template->activity->user_nicename, $activities_template->activity->user_login );
	}

	/**
	 * Filters the activity user link.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $link The activity user link.
	 */
	return apply_filters( 'bp_get_activity_user_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_user_link' ) && ! function_exists( 'bp_get_activity_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_user_link()}.
	 *
	 * @deprecated Use bboss_get_activity_user_link() instead.
	 */
	function bp_get_activity_user_link() {
		return bboss_get_activity_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the avatar of the user that performed the action.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_get_activity_avatar() for description of arguments.
 *
 * @param array|string $args See {@link bboss_get_activity_avatar()} for description.
 */
function bboss_activity_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_activity_avatar( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_avatar' ) && ! function_exists( 'bp_activity_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_avatar()}.
	 *
	 * @deprecated Use bboss_activity_avatar() instead.
	 */
	function bp_activity_avatar( $args = '' ) {
		return bboss_activity_avatar( $args );
	}
}
// @bbwt-com-end compat-layer

/**
 * Return the avatar of the user that performed the action.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_core_fetch_avatar() For a description of the arguments.
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param array|string $args  {
 *     Arguments are listed here with an explanation of their defaults.
 *     For more information about the arguments, see
 *     {@link bboss_core_fetch_avatar()}.
 *     @type string      $alt     Default: 'Profile picture of [user name]' if
 *                                activity user name is available, otherwise 'Profile picture'.
 *     @type string      $class   Default: 'avatar'.
 *     @type string|bool $email   Default: Email of the activity's
 *                                associated user, if available. Otherwise false.
 *     @type string      $type    Default: 'full' when viewing a single activity
 *                                permalink page, otherwise 'thumb'.
 *     @type int|bool    $user_id Default: ID of the activity's user.
 * }
 * @return string User avatar string.
 */
function bboss_get_activity_avatar( $args = '' ) {
	global $activities_template;

	$bp = bboss();

	// On activity permalink pages, default to the full-size avatar.
	$type_default = bboss_is_single_activity() ? 'full' : 'thumb';

	// Within the activity comment loop, the current activity should be set
	// to current_comment. Otherwise, just use activity.
	$current_activity_item = isset( $activities_template->activity->current_comment ) ? $activities_template->activity->current_comment : $activities_template->activity;

	// Activity user display name, as the current viewer may see it (respects last-name visibility).
	$dn_default = bboss_activity_get_item_user_displayname( $current_activity_item );

	// Prepend some descriptive text to alt.
	/* translators: %s: member display name. */
	$alt_default = ! empty( $dn_default ) ? sprintf( __( 'Profile photo of %s', 'buddyboss' ), $dn_default ) : __( 'Profile photo', 'buddyboss' );

	$defaults = array(
		'alt'     => $alt_default,
		'class'   => 'avatar',
		'email'   => false,
		'type'    => $type_default,
		'user_id' => false,
	);

	$r = bboss_parse_args( $args, $defaults );
	extract( $r, EXTR_SKIP );

	if ( ! isset( $height ) && ! isset( $width ) ) {

		// Backpat.
		if ( isset( $bp->avatar->full->height ) || isset( $bp->avatar->thumb->height ) ) {
			$height = ( 'full' === $type ) ? $bp->avatar->full->height : $bp->avatar->thumb->height;
		} else {
			$height = 20;
		}

		// Backpat.
		if ( isset( $bp->avatar->full->width ) || isset( $bp->avatar->thumb->width ) ) {
			$width = ( 'full' === $type ) ? $bp->avatar->full->width : $bp->avatar->thumb->width;
		} else {
			$width = 20;
		}
	}

	/**
	 * Filters the activity avatar object based on current activity item component.
	 *
	 * This is a variable filter dependent on the component used.
	 * Possible hooks are bp_get_activity_avatar_object_blog,
	 * bp_get_activity_avatar_object_group, and bp_get_activity_avatar_object_user.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $component Component being displayed.
	 */
	$object  = apply_filters( 'bp_get_activity_avatar_object_' . $current_activity_item->component, 'user' );
	$item_id = ! empty( $user_id ) ? $user_id : $current_activity_item->user_id;

	/**
	 * Filters the activity avatar item ID.
	 *
	 * @since BuddyPress 1.2.10
	 *
	 * @param int $item_id Item ID for the activity avatar.
	 */
	$item_id = apply_filters( 'bp_get_activity_avatar_item_id', $item_id );

	// If this is a user object pass the users' email address for Gravatar so we don't have to prefetch it.
	if ( 'user' === $object && empty( $user_id ) && empty( $email ) && isset( $current_activity_item->user_email ) ) {
		$email = $current_activity_item->user_email;
	}

	/**
	 * Filters the value returned by bp_core_fetch_avatar.
	 *
	 * @since BuddyPress 1.1.3
	 *
	 * @param array $value HTML image element containing the activity avatar.
	 */
	return apply_filters(
		'bp_get_activity_avatar',
		bboss_core_fetch_avatar(
			array(
				'item_id' => $item_id,
				'object'  => $object,
				'type'    => $type,
				'alt'     => $alt,
				'class'   => $class,
				'width'   => $width,
				'height'  => $height,
				'email'   => $email,
			)
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_avatar' ) && ! function_exists( 'bp_get_activity_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_avatar()}.
	 *
	 * @deprecated Use bboss_get_activity_avatar() instead.
	 */
	function bp_get_activity_avatar( $args = '' ) {
		return bboss_get_activity_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the avatar of the object that action was performed on.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_activity_secondary_avatar() for description of arguments.
 *
 * @param array|string $args See {@link bp_get_activity_secondary_avatar} for description.
 */
function bboss_activity_secondary_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_activity_secondary_avatar( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_secondary_avatar' ) && ! function_exists( 'bp_activity_secondary_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_secondary_avatar()}.
	 *
	 * @deprecated Use bboss_activity_secondary_avatar() instead.
	 */
	function bp_activity_secondary_avatar( $args = '' ) {
		return bboss_activity_secondary_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the avatar of the object that action was performed on.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_core_fetch_avatar() for description of arguments.
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param array|string $args  {
 *     For a complete description of arguments, see {@link bboss_core_fetch_avatar()}.
 *     @type string      $alt     Default value varies based on current activity
 *                                item component.
 *     @type string      $type    Default: 'full' when viewing a single activity
 *                                permalink page, otherwise 'thumb'.
 *     @type string      $class   Default: 'avatar'.
 *     @type string|bool $email   Default: email of the activity's user.
 *     @type int|bool    $user_id Default: ID of the activity's user.
 * }
 * @return string The secondary avatar.
 */
function bboss_get_activity_secondary_avatar( $args = '' ) {
	global $activities_template;

	$r = bboss_parse_args(
		$args,
		array(
			'alt'        => '',
			'type'       => 'thumb',
			'width'      => 20,
			'height'     => 20,
			'class'      => 'avatar',
			'link_class' => '',
			'linked'     => true,
			'email'      => false,
		)
	);
	extract( $r, EXTR_SKIP );

	$attribute = '';

	// Set item_id and object (default to user).
	switch ( $activities_template->activity->component ) {
		case 'groups':
			if ( bboss_disable_group_avatar_uploads() ) {
				return false;
			}

			$object  = 'group';
			$item_id = $activities_template->activity->item_id;
			$link    = '';
			$name    = '';

			// Only if groups is active.
			if ( bboss_is_active( 'groups' ) ) {
				$group = bboss_groups_get_group( $item_id );
				$link  = bboss_get_group_permalink( $group );
				$name  = $group->name;
			}

			if ( ! empty( $group->id ) ) {
				$attribute = 'data-bb-hp-group="' . esc_attr( $group->id ) . '"';
			}

			if ( empty( $alt ) ) {
				$alt = __( 'Group logo', 'buddyboss' );

				if ( ! empty( $name ) ) {
					/* translators: %s: group name. */
					$alt = sprintf( __( 'Group logo of %s', 'buddyboss' ), $name );
				}
			}

			break;
		case 'blogs':
			$object  = 'blog';
			$item_id = $activities_template->activity->item_id;
			$link    = home_url();

			if ( empty( $alt ) ) {
				/* translators: %s: site name. */
				$alt = sprintf( __( 'Profile photo of the author of the site %s', 'buddyboss' ), get_blog_option( $item_id, 'blogname' ) );
			}

			break;
		case 'friends':
			$object  = 'user';
			$item_id = $activities_template->activity->secondary_item_id;
			$link    = bboss_core_get_userlink( $item_id, false, true );

			if ( empty( $alt ) ) {
				/* translators: %s: member display name. */
				$alt = sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_core_get_user_displayname( $activities_template->activity->secondary_item_id ) );
			}

			if ( ! empty( $item_id ) ) {
				$attribute = 'data-bb-hp-profile="' . esc_attr( $item_id ) . '"';
			}

			break;
		default:
			$object  = 'user';
			$item_id = $activities_template->activity->user_id;
			$email   = $activities_template->activity->user_email;
			$link    = bboss_core_get_userlink( $item_id, false, true );

			if ( ! empty( $item_id ) ) {
				$attribute = 'data-bb-hp-profile="' . esc_attr( $item_id ) . '"';
			}

			if ( empty( $alt ) ) {
				/* translators: %s: Member display name. */
				$alt = sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_activity_get_item_user_displayname( $activities_template->activity ) );
			}

			break;
	}

	/**
	 * Filters the activity secondary avatar object based on current activity item component.
	 *
	 * This is a variable filter dependent on the component used. Possible hooks are
	 * bp_get_activity_secondary_avatar_object_blog, bp_get_activity_secondary_avatar_object_group,
	 * and bp_get_activity_secondary_avatar_object_user.
	 *
	 * @since BuddyPress 1.2.10
	 *
	 * @param string $object Component being displayed.
	 */
	$object = apply_filters( 'bp_get_activity_secondary_avatar_object_' . $activities_template->activity->component, $object );

	/**
	 * Filters the activity secondary avatar item ID.
	 *
	 * @since BuddyPress 1.2.10
	 *
	 * @param int $item_id ID for the secondary avatar item.
	 */
	$item_id = apply_filters( 'bp_get_activity_secondary_avatar_item_id', $item_id );

	// If we have no item_id or object, there is no avatar to display.
	if ( empty( $item_id ) || empty( $object ) ) {
		return false;
	}

	// Get the avatar.
	$avatar = bboss_core_fetch_avatar(
		array(
			'item_id' => $item_id,
			'object'  => $object,
			'type'    => $type,
			'alt'     => $alt,
			'class'   => $class,
			'width'   => $width,
			'height'  => $height,
			'email'   => $email,
		)
	);

	if ( ! empty( $linked ) ) {

		/**
		 * Filters the secondary avatar link for current activity.
		 *
		 * @since BuddyPress 1.7.0
		 *
		 * @param string $link      Link to wrap the avatar image in.
		 * @param string $component Activity component being acted on.
		 */
		$link = apply_filters( 'bp_get_activity_secondary_avatar_link', $link, $activities_template->activity->component );

		/**
		 * Filters the determined avatar for the secondary activity item.
		 *
		 * @since BuddyPress 1.2.10
		 *
		 * @param string $avatar Formatted HTML <img> element, or raw avatar URL.
		 */
		$avatar = apply_filters( 'bp_get_activity_secondary_avatar', $avatar );

		return sprintf(
			'<a href="%s" class="%s" %s>%s</a>',
			$link,
			$link_class,
			$attribute,
			$avatar
		);
	}

	/** This filter is documented in bboss-activity/bboss-activity-template.php */
	return apply_filters( 'bp_get_activity_secondary_avatar', $avatar );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_secondary_avatar' ) && ! function_exists( 'bp_get_activity_secondary_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_secondary_avatar()}.
	 *
	 * @deprecated Use bboss_get_activity_secondary_avatar() instead.
	 */
	function bp_get_activity_secondary_avatar( $args = '' ) {
		return bboss_get_activity_secondary_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity action.
 *
 * @since BuddyPress 1.2.0
 *
 * @param array $args See bboss_get_activity_action().
 */
function bboss_activity_action( $args = array() ) {
	echo wp_kses_post( bboss_get_activity_action( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_action' ) && ! function_exists( 'bp_activity_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_action()}.
	 *
	 * @deprecated Use bboss_activity_action() instead.
	 */
	function bp_activity_action( $args = array() ) {
		return bboss_activity_action( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity action.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param array $args {
 *     @type bool $no_timestamp Whether to exclude the timestamp.
 * }
 *
 * @return string The activity action.
 */
function bboss_get_activity_action( $args = array() ) {
	global $activities_template;

	$r = bboss_parse_args(
		$args,
		array(
			'no_timestamp' => false,
		)
	);

	/**
	 * Filters the activity action before the action is inserted as meta.
	 *
	 * @since BuddyPress 1.2.10
	 *
	 * @param array $value Array containing the current action, the current activity, and the $args array passed into the function.
	 */
	$action = apply_filters_ref_array(
		'bp_get_activity_action_pre_meta',
		array(
			$activities_template->activity->action,
			&$activities_template->activity,
			$r,
		)
	);

	// Prepend the activity action meta (link, time since, etc...).
	if ( ! empty( $action ) && empty( $r['no_timestamp'] ) ) {
		$action = bboss_insert_activity_meta( $action );
	}

	/**
	 * Filters the activity action after the action has been inserted as meta.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $value Array containing the current action, the current activity, and the $args array passed into the function.
	 */
	return apply_filters_ref_array(
		'bp_get_activity_action',
		array(
			$action,
			&$activities_template->activity,
			$r,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_action' ) && ! function_exists( 'bp_get_activity_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_action()}.
	 *
	 * @deprecated Use bboss_get_activity_action() instead.
	 */
	function bp_get_activity_action( $args = array() ) {
		return bboss_get_activity_action( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity content body.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_content_body() {
	echo bboss_get_activity_content_body(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content is kses-filtered on save and run through the display filter chain (autoembed); wp_kses_post() would strip embeds.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_content_body' ) && ! function_exists( 'bp_activity_content_body' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_content_body()}.
	 *
	 * @deprecated Use bboss_activity_content_body() instead.
	 */
	function bp_activity_content_body() {
		return bboss_activity_content_body();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity content body.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity content body.
 */
function bboss_get_activity_content_body() {
	global $activities_template;

	// Backwards compatibility if action is not being used.
	if ( empty( $activities_template->activity->action ) && ! empty( $activities_template->activity->content ) ) {
		$activities_template->activity->content = bboss_insert_activity_meta( $activities_template->activity->content );
	}

	// scrape off activity content if it contain empty characters only
	if ( in_array( $activities_template->activity->content, array( '&nbsp;', '&#8203;' ) ) ) {
		$activities_template->activity->content = '';
	}

	/**
	 * Filters the activity content body.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $content  Content body.
	 * @param object $activity Activity object. Passed by reference.
	 */
	return apply_filters_ref_array( 'bp_get_activity_content_body', array( $activities_template->activity->content, &$activities_template->activity ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_content_body' ) && ! function_exists( 'bp_get_activity_content_body' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_content_body()}.
	 *
	 * @deprecated Use bboss_get_activity_content_body() instead.
	 */
	function bp_get_activity_content_body() {
		return bboss_get_activity_content_body();
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the activity have content?
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return bool True if activity has content, false otherwise.
 */
function bboss_activity_has_content() {
	global $activities_template;

	if ( ! empty( $activities_template->activity->content ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_content' ) && ! function_exists( 'bp_activity_has_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_content()}.
	 *
	 * @deprecated Use bboss_activity_has_content() instead.
	 */
	function bp_activity_has_content() {
		return bboss_activity_has_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity content.
 *
 * @since BuddyPress 1.0.0
 * @deprecated 1.5.0
 *
 * @todo properly deprecate this function.
 */
function bboss_activity_content() {
	echo wp_kses_post( bboss_get_activity_content() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_content' ) && ! function_exists( 'bp_activity_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_content()}.
	 *
	 * @deprecated Use bboss_activity_content() instead.
	 */
	function bp_activity_content() {
		return bboss_activity_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity content.
 *
 * @since BuddyPress 1.0.0
 * @deprecated 1.5.0
 *
 * @todo properly deprecate this function.
 *
 * @return string The activity content.
 */
function bboss_get_activity_content() {

	global $activities_template;

	/**
	 * If you want to filter activity update content, please use
	 * the filter 'bp_get_activity_content_body'.
	 *
	 * This function is mainly for backwards compatibility.
	 */
	$content = bboss_get_activity_action() . ' ' . bboss_get_activity_content_body();
	// return apply_filters( 'bp_get_activity_content', $content );
	return apply_filters_ref_array( 'bp_get_activity_content', array( $content, &$activities_template->activity ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_content' ) && ! function_exists( 'bp_get_activity_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_content()}.
	 *
	 * @deprecated Use bboss_get_activity_content() instead.
	 */
	function bp_get_activity_content() {
		return bboss_get_activity_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity privacy.
 *
 * @since BuddyBoss 1.2.0
 */
function bboss_activity_privacy() {
	echo esc_html( bboss_get_activity_privacy() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_privacy' ) && ! function_exists( 'bp_activity_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_privacy()}.
	 *
	 * @deprecated Use bboss_activity_privacy() instead.
	 */
	function bp_activity_privacy() {
		return bboss_activity_privacy();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity privacy.
 *
 * @since BuddyBoss 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity privacy.
 */
function bboss_get_activity_privacy() {
	global $activities_template;

	/**
	 * Filters the activity privacy.
	 *
	 * @since BuddyBoss1.2.0
	 *
	 * @param string $privacy  Content body.
	 * @param object $activity Activity object. Passed by reference.
	 */
	return apply_filters_ref_array( 'bp_get_activity_privacy', array( $activities_template->activity->privacy, &$activities_template->activity ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_privacy' ) && ! function_exists( 'bp_get_activity_privacy' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_privacy()}.
	 *
	 * @deprecated Use bboss_get_activity_privacy() instead.
	 */
	function bp_get_activity_privacy() {
		return bboss_get_activity_privacy();
	}
}
// @bbwt-com-end compat-layer


/**
 * Attach metadata about an activity item to the activity content.
 *
 * This metadata includes the time since the item was posted (which will appear
 * as a link to the item's permalink).
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param string $content The activity content.
 * @return string The activity content with the metadata string attached.
 */
function bboss_insert_activity_meta( $content = '' ) {
	global $activities_template;

	// Strip any legacy time since placeholders from BP 1.0-1.1.
	$new_content = str_replace( '<span class="time-since">%s</span>', '', $content );

	// Get the time since this activity was recorded.
	$date_recorded = bboss_core_time_since( $activities_template->activity->date_recorded );

	$time_since = '';
	// Remove time since from single activity page.
	if ( ! bboss_is_single_activity() ) {
		// Set up 'time-since' <span>.
		$time_since = sprintf(
			'<span class="time-since" data-livestamp="%1$s">%2$s</span>',
			bboss_core_get_iso8601_date( $activities_template->activity->date_recorded ),
			$date_recorded
		);
	}

	/**
	 * Filters the activity item time since markup.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $value Array containing the time since markup and the current activity component.
	 */
	$time_since = apply_filters_ref_array(
		'bp_activity_time_since',
		array(
			$time_since,
			&$activities_template->activity,
		)
	);

	// Insert the permalink.
	if ( ! bboss_is_single_activity() ) {

		// Setup variables for activity meta.
		$activity_permalink = bboss_activity_get_permalink( $activities_template->activity->id, $activities_template->activity );
		$activity_meta      = sprintf(
			'%1$s <a href="%2$s" class="view activity-time-since">%3$s</a>',
			$new_content,
			$activity_permalink,
			$time_since
		);

		/**
		 * Filters the activity permalink to be added to the activity content.
		 *
		 * @since BuddyPress 1.2.0
		 *
		 * @param array $value Array containing the html markup for the activity permalink, after being parsed by
		 *                     sprintf and current activity component.
		 */
		$new_content = apply_filters_ref_array(
			'bp_activity_permalink',
			array(
				$activity_meta,
				&$activities_template->activity,
			)
		);
	} else {
		$new_content .= str_pad( $time_since, strlen( $time_since ) + 2, ' ', STR_PAD_BOTH );
	}

	/**
	 * Filters the activity content after activity metadata has been attached.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $content Activity content with the activity metadata added.
	 */
	return apply_filters( 'bp_insert_activity_meta', $new_content, $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_insert_activity_meta' ) && ! function_exists( 'bp_insert_activity_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_insert_activity_meta()}.
	 *
	 * @deprecated Use bboss_insert_activity_meta() instead.
	 */
	function bp_insert_activity_meta( $content = '' ) {
		return bboss_insert_activity_meta( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if the current user can delete an activity item.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param false|BBoss_Activity_Activity $activity Optional. Falls back on the current item in the loop.
 * @return bool True if can delete, false otherwise.
 */
function bboss_activity_user_can_delete( $activity = false ) {
	global $activities_template;

	// Try to use current activity if none was passed.
	if ( empty( $activity ) && ! empty( $activities_template->activity ) ) {
		$activity = $activities_template->activity;
	}

	// If current_comment is set, we'll use that in place of the main activity.
	if ( isset( $activity->current_comment ) ) {
		$activity = $activity->current_comment;
	}

	// Assume the user cannot delete the activity item.
	$can_delete = false;

	// Only logged in users can delete activity.
	if ( is_user_logged_in() ) {

		// Community moderators can always delete activity (at least for now).
		if ( bboss_current_user_can( 'bp_moderate' ) ) {
			$can_delete = true;
		}

		// Users are allowed to delete their own activity. This is actually
		// quite powerful, because doing so also deletes all comments to that
		// activity item. We should revisit this eventually.
		if ( isset( $activity->user_id ) && ( $activity->user_id === bboss_loggedin_user_id() ) ) {
			$can_delete = true;
		}

		// Viewing a single item, and this user is an admin of that item.
		if ( 'groups' !== $activity->component && bboss_is_single_item() && bboss_is_item_admin() ) {
			$can_delete = true;
		}
	}

	/**
	 * Filters whether the current user can delete an activity item.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $can_delete Whether the user can delete the item.
	 * @param object $activity   Current activity item object.
	 */
	return (bool) apply_filters( 'bp_activity_user_can_delete', $can_delete, $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_user_can_delete' ) && ! function_exists( 'bp_activity_user_can_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_user_can_delete()}.
	 *
	 * @deprecated Use bboss_activity_user_can_delete() instead.
	 */
	function bp_activity_user_can_delete( $activity = false ) {
		return bboss_activity_user_can_delete( $activity );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if the current user can edit an activity item.
 *
 * @param false|BBoss_Activity_Activity $activity            Optional. Falls back on the current item in the loop.
 * @param bool                       $privacy_edit        Optional. True if editing privacy.
 *
 * @return bool True if can edit, false otherwise.
 * @global object                    $activities_template {@link BBoss_Activity_Template}
 *
 * @since BuddyBoss 1.2.0
 * @since BuddyBoss 3.5.1 Returns false while activity editing is disabled, unless `$privacy_edit`.
 */
function bboss_activity_user_can_edit( $activity = false, $privacy_edit = false ) {
	global $activities_template;

	// Try to use current activity if none was passed.
	if ( empty( $activity ) && ! empty( $activities_template->activity ) ) {
		$activity = $activities_template->activity;
	}

	// If current_comment is set, we'll use that in place of the main activity.
	if ( isset( $activity->current_comment ) ) {
		$activity = $activity->current_comment;
	}

	// Assume the user cannot edit the activity item.
	$can_edit = false;

	// Only logged in users can edit activity and Activity must be of type 'activity_update', 'activity_comment'
	if ( is_user_logged_in() && in_array( $activity->type, array( 'activity_update', 'activity_comment' ) ) ) {

		// Users are allowed to edit their own activity.
		if ( isset( $activity->user_id ) && ( bboss_loggedin_user_id() === $activity->user_id ) ) {
			$can_edit = true;
		}

		// Viewing a single item, and this user is an admin of that item.
		if ( bboss_is_single_item() && bboss_is_item_admin() ) {
			$can_edit = true;
		}
	}

	if ( $can_edit && ! $privacy_edit ) {

		if ( ! bboss_is_activity_edit_enabled() ) {
			// Editing is switched off; without it there is no edit window at all.
			$can_edit = false;
		} else {
			// Check activity edit time expiration.
			$activity_edit_time        = (int) bboss_get_activity_edit_time(); // for 10 minutes, 600
			$bp_dd_get_time            = bboss_core_current_time( true, 'timestamp' );
			$activity_edit_expire_time = strtotime( $activity->date_recorded ) + $activity_edit_time;

			// Checking if expire time still greater than current time.
			if ( - 1 !== $activity_edit_time && $activity_edit_expire_time <= $bp_dd_get_time ) {
				$can_edit = false;
			}
		}
	}

	/**
	 * Filters whether the current user can edit an activity item.
	 *
	 * @param bool   $can_edit Whether the user can edit the item.
	 * @param object $activity Current activity item object.
	 *
	 * @since BuddyBoss 1.2.0
	 */
	return (bool) apply_filters( 'bp_activity_user_can_edit', $can_edit, $activity );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_user_can_edit' ) && ! function_exists( 'bp_activity_user_can_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_user_can_edit()}.
	 *
	 * @deprecated Use bboss_activity_user_can_edit() instead.
	 */
	function bp_activity_user_can_edit( $activity = false, $privacy_edit = false ) {
		return bboss_activity_user_can_edit( $activity, $privacy_edit );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity parent content.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_activity_parent_content() for a description of arguments.
 *
 * @param array|string $args See {@link bp_get_activity_parent_content} for description.
 */
function bboss_activity_parent_content( $args = '' ) {
	echo wp_kses_post( bboss_get_activity_parent_content( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_parent_content' ) && ! function_exists( 'bp_activity_parent_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_parent_content()}.
	 *
	 * @deprecated Use bboss_activity_parent_content() instead.
	 */
	function bp_activity_parent_content( $args = '' ) {
		return bboss_activity_parent_content( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity content.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param string $args Unused. Left over from an earlier implementation.
 * @return mixed False on failure, otherwise the activity parent content.
 */
function bboss_get_activity_parent_content( $args = '' ) {
	global $activities_template;

	// Bail if no activity on no item ID.
	if ( empty( $activities_template->activity ) || empty( $activities_template->activity->item_id ) ) {
		return false;
	}

	// Get the ID of the parent activity content.
	$parent_id = $activities_template->activity->item_id;

	// Bail if no parent content.
	if ( empty( $activities_template->activity_parents[ $parent_id ] ) ) {
		return false;
	}

	// Bail if no action.
	if ( empty( $activities_template->activity_parents[ $parent_id ]->action ) ) {
		return false;
	}

	// Content always includes action.
	$content = $activities_template->activity_parents[ $parent_id ]->action;

	// Maybe append activity content, if it exists.
	if ( ! empty( $activities_template->activity_parents[ $parent_id ]->content ) ) {
		$content .= ' ' . $activities_template->activity_parents[ $parent_id ]->content;
	}

	// Remove the time since content for backwards compatibility.
	$content = str_replace( '<span class="time-since">%s</span>', '', $content );

	// Remove images.
	$content = preg_replace( '/<img[^>]*>/Ui', '', $content );

	/**
	 * Filters the activity parent content.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $content Content set to be displayed as parent content.
	 */
	return apply_filters( 'bp_get_activity_parent_content', $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_parent_content' ) && ! function_exists( 'bp_get_activity_parent_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_parent_content()}.
	 *
	 * @deprecated Use bboss_get_activity_parent_content() instead.
	 */
	function bp_get_activity_parent_content( $args = '' ) {
		return bboss_get_activity_parent_content( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the parent activity's user ID.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_activity_parent_user_id() {
	echo esc_attr( bboss_get_activity_parent_user_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_parent_user_id' ) && ! function_exists( 'bp_activity_parent_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_parent_user_id()}.
	 *
	 * @deprecated Use bboss_activity_parent_user_id() instead.
	 */
	function bp_activity_parent_user_id() {
		return bboss_activity_parent_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the parent activity's user ID.
 *
 * @since BuddyPress 1.7.0
 *
 * @global BBoss_Activity_Template $activities_template
 *
 * @return bool|int False if parent activity can't be found, otherwise
 *                  the parent activity's user ID.
 */
function bboss_get_activity_parent_user_id() {
	global $activities_template;

	// Bail if no activity on no item ID.
	if ( empty( $activities_template->activity ) || empty( $activities_template->activity->item_id ) ) {
		return false;
	}

	// Get the ID of the parent activity content.
	$parent_id = $activities_template->activity->item_id;

	// Bail if no parent item.
	if ( empty( $activities_template->activity_parents[ $parent_id ] ) ) {
		return false;
	}

	// Bail if no parent user ID.
	if ( empty( $activities_template->activity_parents[ $parent_id ]->user_id ) ) {
		return false;
	}

	$retval = $activities_template->activity_parents[ $parent_id ]->user_id;

	/**
	 * Filters the activity parent item's user ID.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param int $retval ID for the activity parent's user.
	 */
	return (int) apply_filters( 'bp_get_activity_parent_user_id', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_parent_user_id' ) && ! function_exists( 'bp_get_activity_parent_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_parent_user_id()}.
	 *
	 * @deprecated Use bboss_get_activity_parent_user_id() instead.
	 */
	function bp_get_activity_parent_user_id() {
		return bboss_get_activity_parent_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output whether or not the current activity is in a current user's favorites.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_is_favorite() {
	echo esc_attr( bboss_get_activity_is_favorite() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_is_favorite' ) && ! function_exists( 'bp_activity_is_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_is_favorite()}.
	 *
	 * @deprecated Use bboss_activity_is_favorite() instead.
	 */
	function bp_activity_is_favorite() {
		return bboss_activity_is_favorite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return whether the current activity is in a current user's favorites.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return bool True if user favorite, false otherwise.
 */
function bboss_get_activity_is_favorite() {
	global $activities_template;

	/**
	 * Filters whether the current activity item is in the current user's favorites.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param bool $value Whether or not the current activity item is in the current user's favorites.
	 */
	return (bool) apply_filters( 'bp_get_activity_is_favorite', in_array( $activities_template->activity->id, (array) $activities_template->my_favs ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_is_favorite' ) && ! function_exists( 'bp_get_activity_is_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_is_favorite()}.
	 *
	 * @deprecated Use bboss_get_activity_is_favorite() instead.
	 */
	function bp_get_activity_is_favorite() {
		return bboss_get_activity_is_favorite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the comment markup for an activity item.
 *
 * @since BuddyPress 1.2.0
 *
 * @todo deprecate $args param
 *
 * @param array|string $args See {@link bp_activity_get_comments} for description.
 */
function bboss_activity_comments( $args = '' ) {
	echo bboss_activity_get_comments( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup escaped per value when built; wp_kses_post() would strip the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comments' ) && ! function_exists( 'bp_activity_comments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comments()}.
	 *
	 * @deprecated Use bboss_activity_comments() instead.
	 */
	function bp_activity_comments( $args = '' ) {
		return bboss_activity_comments( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the comment markup for an activity item.
 *
 * @since BuddyPress 1.2.0
 *
 * @todo deprecate $args param
 * @todo Given that checks for children already happen in bboss_activity_recurse_comments(),
 *       this function can probably be streamlined or removed.
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param string $args Unused. Left over from an earlier implementation.
 * @return bool
 */
function bboss_activity_get_comments( $args = '' ) {
	global $activities_template;

	if ( in_array( $activities_template->activity->component, array( 'blogs' ), true ) && ! bboss_activity_can_comment() ) {
		return false;
	}

	if ( empty( $activities_template->activity->all_child_count ) ) {
		return false;
	}

	$args = array(
		'limit_comments'     => bboss_is_single_activity() ? false : true,
		'comment_load_limit' => bboss_get_activity_comment_visibility(),
	);
	bboss_activity_recurse_comments( $activities_template->activity, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_comments' ) && ! function_exists( 'bp_activity_get_comments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_comments()}.
	 *
	 * @deprecated Use bboss_activity_get_comments() instead.
	 */
	function bp_activity_get_comments( $args = '' ) {
		return bboss_activity_get_comments( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Loops through a level of activity comments and loads the template for each.
 * Note: The recursion itself used to happen entirely in this function. Now it is
 * split between here and the comment.php template.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyBoss 2.5.80
 * Added new param as args to pass some arguments to the function.
 *
 * @global object $activities_template    {@link BBoss_Activity_Template}
 *
 * @param object $comment The activity object currently being recursed.
 * @param array  $args {
 * Array of arguments.
 *
 * @type bool   $limit_comments         Limit comments loading or not Default: false.
 * @type int    $comment_load_limit     The number of comments to load. Default: 0.
 * @type int    $parent_comment_id      The ID of the parent comment.
 * @type int    $main_activity_id       The ID of the main activity.
 * @type bool   $is_ajax_load_more      Whether the comments are being loaded via AJAX.
 * @type string $last_comment_timestamp The timestamp of the last comment. Default: empty string.
 * }
 *
 * @return bool|string
 */
function bboss_activity_recurse_comments( $comment, $args = array() ) {
	global $activities_template;

	/**
	 * Filters the direction of the activity comment paging ("View more comments").
	 *
	 * @since BuddyBoss 2.5.80
	 * @since BuddyBoss 3.8.3 Defaults to the direction of the comment query
	 *                              (`bp_activity_comments_get_misc_sql`) instead of 'ASC'.
	 *
	 * @param string $order 'ASC' or 'DESC'.
	 */
	$comment_order_by = apply_filters( 'bb_activity_recurse_comments_order_by', bboss_get_activity_comments_order() );

	$r = bboss_parse_args(
		$args,
		array(
			'limit_comments'         => false,
			'comment_load_limit'     => 0,
			'parent_comment_id'      => 0,
			'main_activity_id'       => 0,
			'is_ajax_load_more'      => false,
			'last_comment_timestamp' => '',
			'last_comment_id'        => 0,
			'comment_order_by'       => $comment_order_by,
		),
		'bb_activity_recurse_comments'
	);

	if ( empty( $comment ) ) {
		return false;
	}

	if ( empty( $comment->all_child_count ) ) {
		return false;
	}

	/**
	 * Filters the opening tag for the template that lists activity comments.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $value Opening tag for the HTML markup to use.
	 */
	if ( ! $r['is_ajax_load_more'] ) {
		if (
			false !== $r['limit_comments'] &&
			0 !== $r['comment_load_limit'] &&
			(
				$comment->top_level_count > $r['comment_load_limit']
			)
		) {
			echo '<a href="javascript:void(0);" class="view-more-comments">' . esc_html__( 'View more comments', 'buddyboss' ) . '</a>';
		}

		/**
		 * Filters the start of nested comment list in the activity.
		 *
		 * @since BuddyBoss 2.5.80
		 *
		 * @param string $output The HTML output of the start of the UL element.
		 */
		echo wp_kses_post( apply_filters( 'bb_activity_recurse_comments_start_ul', "<ul data-activity_id={$activities_template->activity->id} data-parent_comment_id={$comment->id}>" ) );
	}

	$comment_loaded_count = 0;
	foreach ( (array) $comment->children as $comment_child ) {

		if (
			false !== $r['limit_comments'] &&
			(
				$comment_loaded_count === $r['comment_load_limit']
			)
		) {
			if ( ! empty( $r['parent_comment_id'] ) && $r['main_activity_id'] !== $r['parent_comment_id'] ) {
				$view_more_text = __( 'View more replies', 'buddyboss' );
				$view_more_icon = "<i class='bb-icon-l bb-icon-corner-right'></i>";
			} else {
				$view_more_text = __( 'View more comments', 'buddyboss' );
				$view_more_icon = '';
			}

			$hidden_class = '';
			if ( ! $r['is_ajax_load_more'] ) {
				$hidden_class = 'acomments-view-more--hide';
			}

			echo '<li class="acomments-view-more acomments-view-more--root ' . esc_attr( $hidden_class ) . '">' . wp_kses_post( $view_more_icon ) . esc_html( $view_more_text ) . '</li>';
			break;
		}
		// Put the comment into the global so it's available to filters.
		$activities_template->activity->current_comment = $comment_child;

		$template = bboss_locate_template( 'activity/comment.php', false, false );

		$comment_template_args = array( 'limit_comments' => $r['limit_comments'] );
		if (
			false !== $r['limit_comments'] &&
			(
				$comment->id === $comment_child->secondary_item_id ||
				$comment->item_id === $comment->secondary_item_id ||
				in_array( $comment->component, array( 'groups', 'blogs' ), true )
			)
		) {
			// First level comments.
			$comment_template_args['show_replies'] = false;
		}

		load_template( $template, false, $comment_template_args );

		unset( $activities_template->activity->current_comment );

		++$comment_loaded_count;
	}

	if ( ! $r['is_ajax_load_more'] ) {

		/**
		 * Filters the closing tag for the template that list activity comments.
		 *
		 * @since BuddyPress  1.6.0
		 *
		 * @param string $value Closing tag for the HTML markup to use.
		 */
		echo wp_kses_post( apply_filters( 'bp_activity_recurse_comments_end_ul', '</ul>' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_recurse_comments' ) && ! function_exists( 'bp_activity_recurse_comments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_recurse_comments()}.
	 *
	 * @deprecated Use bboss_activity_recurse_comments() instead.
	 */
	function bp_activity_recurse_comments( $comment, $args = array() ) {
		return bboss_activity_recurse_comments( $comment, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Utility function that returns the comment currently being recursed.
 *
 * @since BuddyPress 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return object|bool $current_comment The activity comment currently being
 *                                      displayed. False on failure.
 */
function bboss_activity_current_comment() {
	global $activities_template;

	$current_comment = ! empty( $activities_template->activity->current_comment )
		? $activities_template->activity->current_comment
		: false;

	/**
	 * Filters the current comment being recursed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param object|bool $current_comment The activity comment currently being displayed. False on failure.
	 */
	return apply_filters( 'bp_activity_current_comment', $current_comment );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_current_comment' ) && ! function_exists( 'bp_activity_current_comment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_current_comment()}.
	 *
	 * @deprecated Use bboss_activity_current_comment() instead.
	 */
	function bp_activity_current_comment() {
		return bboss_activity_current_comment();
	}
}
// @bbwt-com-end compat-layer



/**
 * Output the ID of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_id() {
	echo esc_attr( bboss_get_activity_comment_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_id' ) && ! function_exists( 'bp_activity_comment_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_id()}.
	 *
	 * @deprecated Use bboss_activity_comment_id() instead.
	 */
	function bp_activity_comment_id() {
		return bboss_activity_comment_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the ID of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int|bool $comment_id The ID of the activity comment currently
 *                              being displayed, false if none is found.
 */
function bboss_get_activity_comment_id() {
	global $activities_template;

	$comment_id = isset( $activities_template->activity->current_comment->id ) ? $activities_template->activity->current_comment->id : false;

	/**
	 * Filters the ID of the activity comment currently being displayed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int|bool $comment_id ID for the comment currently being displayed.
	 */
	return apply_filters( 'bp_activity_comment_id', $comment_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_id' ) && ! function_exists( 'bp_get_activity_comment_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_id()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_id() instead.
	 */
	function bp_get_activity_comment_id() {
		return bboss_get_activity_comment_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the ID of the author of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_user_id() {
	echo esc_attr( bboss_get_activity_comment_user_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_user_id' ) && ! function_exists( 'bp_activity_comment_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_user_id()}.
	 *
	 * @deprecated Use bboss_activity_comment_user_id() instead.
	 */
	function bp_activity_comment_user_id() {
		return bboss_activity_comment_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the ID of the author of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return int|bool $user_id The user_id of the author of the displayed
 *                           activity comment. False on failure.
 */
function bboss_get_activity_comment_user_id() {
	global $activities_template;

	$user_id = isset( $activities_template->activity->current_comment->user_id ) ? $activities_template->activity->current_comment->user_id : false;

	/**
	 * Filters the ID of the author of the activity comment currently being displayed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int|bool $user_id ID for the author of the comment currently being displayed.
	 */
	return apply_filters( 'bp_activity_comment_user_id', $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_user_id' ) && ! function_exists( 'bp_get_activity_comment_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_user_id()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_user_id() instead.
	 */
	function bp_get_activity_comment_user_id() {
		return bboss_get_activity_comment_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author link for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_user_link() {
	echo wp_kses_post( bboss_get_activity_comment_user_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_user_link' ) && ! function_exists( 'bp_activity_comment_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_user_link()}.
	 *
	 * @deprecated Use bboss_activity_comment_user_link() instead.
	 */
	function bp_activity_comment_user_link() {
		return bboss_activity_comment_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author link for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string $user_link The URL of the activity comment author's profile.
 */
function bboss_get_activity_comment_user_link() {
	$user_link = bboss_core_get_user_domain( bboss_get_activity_comment_user_id() );

	/**
	 * Filters the author link for the activity comment currently being displayed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $user_link Link for the author of the activity comment currently being displayed.
	 */
	return apply_filters( 'bp_activity_comment_user_link', $user_link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_user_link' ) && ! function_exists( 'bp_get_activity_comment_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_user_link()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_user_link() instead.
	 */
	function bp_get_activity_comment_user_link() {
		return bboss_get_activity_comment_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author name for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_name() {
	echo esc_html( bboss_get_activity_comment_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_name' ) && ! function_exists( 'bp_activity_comment_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_name()}.
	 *
	 * @deprecated Use bboss_activity_comment_name() instead.
	 */
	function bp_activity_comment_name() {
		return bboss_activity_comment_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author name for the activity comment currently being displayed.
 *
 * The use of the 'bp_acomment_name' filter is deprecated. Please use
 * 'bp_activity_comment_name'.
 *
 * @since BuddyPress 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string $name The full name of the activity comment author.
 */
function bboss_get_activity_comment_name() {
	global $activities_template;

	if ( isset( $activities_template->activity->current_comment->user_fullname ) ) {

		$name = apply_filters( 'bp_acomment_name', $activities_template->activity->current_comment->user_fullname, $activities_template->activity->current_comment );  // Backward compatibility.
	} else {
		$name = bboss_activity_get_item_user_displayname( $activities_template->activity->current_comment );
	}

	/**
	 * Filters the name of the author for the activity comment.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $name Name to be displayed with the activity comment.
	 */
	return apply_filters( 'bp_activity_comment_name', $name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_name' ) && ! function_exists( 'bp_get_activity_comment_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_name()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_name() instead.
	 */
	function bp_get_activity_comment_name() {
		return bboss_get_activity_comment_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the formatted date_recorded of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_date_recorded() {
	echo esc_html( bboss_get_activity_comment_date_recorded() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_date_recorded' ) && ! function_exists( 'bp_activity_comment_date_recorded' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_date_recorded()}.
	 *
	 * @deprecated Use bboss_activity_comment_date_recorded() instead.
	 */
	function bp_activity_comment_date_recorded() {
		return bboss_activity_comment_date_recorded();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the formatted date_recorded for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string|bool $date_recorded Time since the activity was recorded,
 *                                    in the form "%s ago". False on failure.
 */
function bboss_get_activity_comment_date_recorded() {

	/**
	 * Filters the recorded date of the activity comment currently being displayed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @since BuddyBoss 2.5.80
	 * Updated param.
	 *
	 * @param string|bool string|bool $date_recorded Time since the activity was recorded,
	 *                    in the form "%s ago". False on failure.
	 */
	return apply_filters( 'bp_activity_comment_date_recorded', bboss_get_activity_comment_date_recorded_raw() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_date_recorded' ) && ! function_exists( 'bp_get_activity_comment_date_recorded' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_date_recorded()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_date_recorded() instead.
	 */
	function bp_get_activity_comment_date_recorded() {
		return bboss_get_activity_comment_date_recorded();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the date_recorded of the activity comment currently being displayed.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_activity_comment_date_recorded_raw() {
	echo esc_html( bboss_get_activity_comment_date_recorded_raw() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_date_recorded_raw' ) && ! function_exists( 'bp_activity_comment_date_recorded_raw' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_date_recorded_raw()}.
	 *
	 * @deprecated Use bboss_activity_comment_date_recorded_raw() instead.
	 */
	function bp_activity_comment_date_recorded_raw() {
		return bboss_activity_comment_date_recorded_raw();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the date_recorded for the activity comment currently being displayed.
 *
 * @since BuddyPress 2.3.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string|bool $date_recorded Time since the activity was recorded,
 *                                    in the form "%s ago". False on failure.
 */
function bboss_get_activity_comment_date_recorded_raw() {
	global $activities_template;

	/**
	 * Filters the raw recorded date of the activity comment currently being displayed.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param string|bool Raw date for the activity comment currently being displayed.
	 */
	return apply_filters( 'bp_activity_comment_date_recorded', $activities_template->activity->current_comment->date_recorded );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_date_recorded_raw' ) && ! function_exists( 'bp_get_activity_comment_date_recorded_raw' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_date_recorded_raw()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_date_recorded_raw() instead.
	 */
	function bp_get_activity_comment_date_recorded_raw() {
		return bboss_get_activity_comment_date_recorded_raw();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'delete' URL for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_delete_link() {
	echo wp_kses_post( bboss_get_activity_comment_delete_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_delete_link' ) && ! function_exists( 'bp_activity_comment_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_delete_link()}.
	 *
	 * @deprecated Use bboss_activity_comment_delete_link() instead.
	 */
	function bp_activity_comment_delete_link() {
		return bboss_activity_comment_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets the 'delete' URL for the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string $link The nonced URL for deleting the current
 *                      activity comment.
 */
function bboss_get_activity_comment_delete_link() {
	$link = wp_nonce_url( trailingslashit( bboss_get_activity_directory_permalink() . 'delete/' . bboss_get_activity_comment_id() ) . '?cid=' . bboss_get_activity_comment_id(), 'bp_activity_delete_link' );

	/**
	 * Filters the link used for deleting the activity comment currently being displayed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $link Link to use for deleting the currently displayed activity comment.
	 */
	return apply_filters( 'bp_activity_comment_delete_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_delete_link' ) && ! function_exists( 'bp_get_activity_comment_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_delete_link()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_delete_link() instead.
	 */
	function bp_get_activity_comment_delete_link() {
		return bboss_get_activity_comment_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the content of the activity comment currently being displayed.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_comment_content() {
	echo wp_kses_post( bboss_get_activity_comment_content() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_content' ) && ! function_exists( 'bp_activity_comment_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_content()}.
	 *
	 * @deprecated Use bboss_activity_comment_content() instead.
	 */
	function bp_activity_comment_content() {
		return bboss_activity_comment_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the content of the activity comment currently being displayed.
 *
 * The content is run through two filters. 'bp_get_activity_content'
 * will apply all filters applied to activity items in general. Use
 * 'bp_activity_comment_content' to modify the content of activity
 * comments only.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyBoss 2.4.40 Added $activity_comment_id parameter to get activity comment content.
 *
 * @param int $activity_comment_id Activity comment ID.
 *
 * @return string $content The content of the current activity comment.
 * @global object $activities_template {@link BBoss_Activity_Template}
 */
function bboss_get_activity_comment_content( $activity_comment_id = 0 ) {
	global $activities_template;

	$activity_comment = new stdClass();
	if ( ! empty( $activity_comment_id ) ) {
		$activity_comment = new BBoss_Activity_Activity( $activity_comment_id );
	} elseif ( ! empty( $activities_template->activity->current_comment ) ) {
		$activity_comment = $activities_template->activity->current_comment;
	}

	// check activity comment exists.
	if ( empty( $activity_comment->id ) ) {
		return '';
	}

	// scrape off activity content if it contain empty characters only
	if ( in_array( $activity_comment->content, array( '&nbsp;', '&#8203;' ) ) ) {
		$activity_comment->content = '';
	}

	/** This filter is documented in bboss-activity/bboss-activity-template.php */
	$content = apply_filters_ref_array( 'bp_get_activity_content', array( $activity_comment->content, &$activity_comment ) );

	/**
	 * Filters the content of the current activity comment.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 3.0.0 Added $context parameter to disambiguate from bboss_get_activity_comment_content().
	 *
	 * @param string $content The content of the current activity comment.
	 * @param string $context This filter's context ("get").
	 */
	return apply_filters( 'bp_activity_comment_content', $content, 'get' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_content' ) && ! function_exists( 'bp_get_activity_comment_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_content()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_content() instead.
	 */
	function bp_get_activity_comment_content( $activity_comment_id = 0 ) {
		return bboss_get_activity_comment_content( $activity_comment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment count.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_comment_count() {
	echo esc_html( bboss_activity_get_comment_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_count' ) && ! function_exists( 'bp_activity_comment_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_count()}.
	 *
	 * @deprecated Use bboss_activity_comment_count() instead.
	 */
	function bp_activity_comment_count() {
		return bboss_activity_comment_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the comment count of an activity item.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @param array|null $deprecated Deprecated.
 * @return int $count The activity comment count.
 */
function bboss_activity_get_comment_count( $deprecated = null ) {
	global $activities_template;

	// Deprecated notice about $args.
	if ( ! empty( $deprecated ) ) {
		/* translators: 1: function name, 2: file path. */
		_deprecated_argument( __FUNCTION__, '1.2', sprintf( esc_html__( '%1$s no longer accepts arguments. See the inline documentation at %2$s for more details.', 'buddyboss' ), __FUNCTION__, __FILE__ ) );
	}

	$count = $activities_template->activity->all_child_count ?? 0;

	/**
	 * Filters the activity comment count.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $count The activity comment count.
	 */
	return apply_filters( 'bp_activity_get_comment_count', (int) $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_comment_count' ) && ! function_exists( 'bp_activity_get_comment_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_comment_count()}.
	 *
	 * @deprecated Use bboss_activity_get_comment_count() instead.
	 */
	function bp_activity_get_comment_count( $deprecated = null ) {
		return bboss_activity_get_comment_count( $deprecated );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total number of comments to the current comment.
 *
 * This function recursively adds the total number of comments each
 * activity child has, and returns them.
 *
 * @since BuddyPress 1.2.0
 *
 * @param object $comment Activity comment object.
 * @param int    $count The current iteration count.
 * @return int $count The activity comment count.
 */
function bboss_activity_recurse_comment_count( $comment, $count = 0 ) {

	// Copy the count.
	$new_count = $count;

	// Loop through children and recursively count comments.
	if ( ! empty( $comment->children ) ) {
		foreach ( (array) $comment->children as $comment ) {
			++$new_count;
			$new_count = bboss_activity_recurse_comment_count( $comment, $new_count );
		}
	}

	/**
	 * Filters the total number of comments for the current comment.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param int    $new_count New total count for the current comment.
	 * @param object $comment   Activity comment object.
	 * @param int    $count     Current iteration count for the current comment.
	 */
	return apply_filters( 'bp_activity_recurse_comment_count', $new_count, $comment, $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_recurse_comment_count' ) && ! function_exists( 'bp_activity_recurse_comment_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_recurse_comment_count()}.
	 *
	 * @deprecated Use bboss_activity_recurse_comment_count() instead.
	 */
	function bp_activity_recurse_comment_count( $comment, $count = 0 ) {
		return bboss_activity_recurse_comment_count( $comment, $count );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the depth of the current activity comment.
 *
 * @since BuddyPress 2.0.0
 * @since BuddyPress 2.8.0 Added $comment as a parameter.
 *
 * @param object|int $comment Object of the activity comment or activity comment ID. Usually unnecessary
 *                            when used in activity comment loop.
 */
function bboss_activity_comment_depth( $comment = 0 ) {
	echo esc_html( bboss_activity_get_comment_depth( $comment ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_depth' ) && ! function_exists( 'bp_activity_comment_depth' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_depth()}.
	 *
	 * @deprecated Use bboss_activity_comment_depth() instead.
	 */
	function bp_activity_comment_depth( $comment = 0 ) {
		return bboss_activity_comment_depth( $comment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the current activity comment depth.
 *
 * @since BuddyPress 2.0.0
 * @since BuddyPress 2.8.0 Added $comment as a parameter.
 *
 * @param  object|int $comment Object of the activity comment or activity comment ID. Usually unnecessary
 *                             when used in activity comment loop.
 * @return int
 */
function bboss_activity_get_comment_depth( $comment = 0 ) {
	$depth = 0;

	// Activity comment loop takes precedence.
	if ( isset( $GLOBALS['activities_template']->activity->current_comment->depth ) ) {
		$depth = $GLOBALS['activities_template']->activity->current_comment->depth;

		// Get depth for activity comment manually.
	} elseif ( ! empty( $comment ) ) {
		// We passed an activity ID, so fetch the activity object.
		if ( is_int( $comment ) ) {
			$comment = new BBoss_Activity_Activity( $comment );
		}

		// Recurse through activity tree to find the depth.
		if ( is_object( $comment ) && isset( $comment->type ) && 'activity_comment' === $comment->type ) {
			// Fetch the entire root comment tree... ugh.
			$comments = BBoss_Activity_Activity::get_activity_comments( $comment->item_id, 1, constant( 'PHP_INT_MAX' ) );

			// Recursively find our comment object from the comment tree.
			$iterator  = new RecursiveArrayIterator( $comments );
			$recursive = new RecursiveIteratorIterator( $iterator, RecursiveIteratorIterator::SELF_FIRST );
			foreach ( $recursive as $cid => $cobj ) {
				// Skip items that are not a comment object.
				if ( ! is_numeric( $cid ) || ! is_object( $cobj ) ) {
					continue;
				}

				// We found the activity comment! Set the depth.
				if ( $cid === $comment->id && isset( $cobj->depth ) ) {
					$depth = $cobj->depth;
					break;
				}
			}
		}
	}

	/**
	 * Filters the comment depth of the current activity comment.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param int $depth Depth for the current activity comment.
	 */
	return apply_filters( 'bp_activity_get_comment_depth', $depth );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_comment_depth' ) && ! function_exists( 'bp_activity_get_comment_depth' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_comment_depth()}.
	 *
	 * @deprecated Use bboss_activity_get_comment_depth() instead.
	 */
	function bp_activity_get_comment_depth( $comment = 0 ) {
		return bboss_activity_get_comment_depth( $comment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment link.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_comment_link() {
	echo wp_kses_post( bboss_get_activity_comment_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_link' ) && ! function_exists( 'bp_activity_comment_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_link()}.
	 *
	 * @deprecated Use bboss_activity_comment_link() instead.
	 */
	function bp_activity_comment_link() {
		return bboss_activity_comment_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity comment link.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity comment link.
 */
function bboss_get_activity_comment_link() {
	global $activities_template;

	/**
	 * Filters the comment link for the current activity comment.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Constructed URL parameters with activity IDs.
	 */
	return apply_filters( 'bp_get_activity_comment_link', '?ac=' . $activities_template->activity->id . '/#ac-form-' . $activities_template->activity->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_link' ) && ! function_exists( 'bp_get_activity_comment_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_link()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_link() instead.
	 */
	function bp_get_activity_comment_link() {
		return bboss_get_activity_comment_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment form no JavaScript display CSS.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_comment_form_nojs_display() {
	echo bboss_get_activity_comment_form_nojs_display(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_form_nojs_display' ) && ! function_exists( 'bp_activity_comment_form_nojs_display' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_form_nojs_display()}.
	 *
	 * @deprecated Use bboss_activity_comment_form_nojs_display() instead.
	 */
	function bp_activity_comment_form_nojs_display() {
		return bboss_activity_comment_form_nojs_display();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity comment form no JavaScript display CSS.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string|false The activity comment form no JavaScript
 *                      display CSS. False on failure.
 */
function bboss_get_activity_comment_form_nojs_display() {
	global $activities_template;

	if ( isset( $_GET['ac'] ) && ( $_GET['ac'] === ( $activities_template->activity->id . '/' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		return 'style="display: block"';
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_form_nojs_display' ) && ! function_exists( 'bp_get_activity_comment_form_nojs_display' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_form_nojs_display()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_form_nojs_display() instead.
	 */
	function bp_get_activity_comment_form_nojs_display() {
		return bboss_get_activity_comment_form_nojs_display();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment form action.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_comment_form_action() {
	echo esc_url( bboss_get_activity_comment_form_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_form_action' ) && ! function_exists( 'bp_activity_comment_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_form_action()}.
	 *
	 * @deprecated Use bboss_activity_comment_form_action() instead.
	 */
	function bp_activity_comment_form_action() {
		return bboss_activity_comment_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity comment form action.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string The activity comment form action.
 */
function bboss_get_activity_comment_form_action() {

	/**
	 * Filters the activity comment form action URL.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value URL to use in the comment form's action attribute.
	 */
	return apply_filters( 'bp_get_activity_comment_form_action', home_url( bboss_get_activity_root_slug() . '/reply/' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_form_action' ) && ! function_exists( 'bp_get_activity_comment_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_form_action()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_form_action() instead.
	 */
	function bp_get_activity_comment_form_action() {
		return bboss_get_activity_comment_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity permalink ID.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_permalink_id() {
	echo esc_attr( bboss_get_activity_permalink_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_permalink_id' ) && ! function_exists( 'bp_activity_permalink_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_permalink_id()}.
	 *
	 * @deprecated Use bboss_activity_permalink_id() instead.
	 */
	function bp_activity_permalink_id() {
		return bboss_activity_permalink_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity permalink ID.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string The activity permalink ID.
 */
function bboss_get_activity_permalink_id() {

	/**
	 * Filters the activity action permalink ID.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Current action for the activity item.
	 */
	return apply_filters( 'bp_get_activity_permalink_id', bboss_current_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_permalink_id' ) && ! function_exists( 'bp_get_activity_permalink_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_permalink_id()}.
	 *
	 * @deprecated Use bboss_get_activity_permalink_id() instead.
	 */
	function bp_get_activity_permalink_id() {
		return bboss_get_activity_permalink_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity thread permalink.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_thread_permalink() {
	echo esc_url( bboss_get_activity_thread_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_thread_permalink' ) && ! function_exists( 'bp_activity_thread_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_thread_permalink()}.
	 *
	 * @deprecated Use bboss_activity_thread_permalink() instead.
	 */
	function bp_activity_thread_permalink() {
		return bboss_activity_thread_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity thread permalink.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string $link The activity thread permalink.
 */
function bboss_get_activity_thread_permalink() {
	global $activities_template;

	$link = bboss_activity_get_permalink( $activities_template->activity->id, $activities_template->activity );

	/**
	 * Filters the activity thread permalink.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $link The activity thread permalink.
	 */
	return apply_filters( 'bp_get_activity_thread_permalink', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_thread_permalink' ) && ! function_exists( 'bp_get_activity_thread_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_thread_permalink()}.
	 *
	 * @deprecated Use bboss_get_activity_thread_permalink() instead.
	 */
	function bp_get_activity_thread_permalink() {
		return bboss_get_activity_thread_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment permalink.
 *
 * @since BuddyPress 1.8.0
 */
function bboss_activity_comment_permalink() {
	echo esc_url( bboss_get_activity_comment_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_permalink' ) && ! function_exists( 'bp_activity_comment_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_permalink()}.
	 *
	 * @deprecated Use bboss_activity_comment_permalink() instead.
	 */
	function bp_activity_comment_permalink() {
		return bboss_activity_comment_permalink();
	}
}
// @bbwt-com-end compat-layer

/**
 * Return the activity comment permalink.
 *
 * @since BuddyPress 1.8.0
 *
 * @return string $link The activity comment permalink.
 */
function bboss_get_activity_comment_permalink() {
	global $activities_template;

	$link = bboss_activity_get_permalink( $activities_template->activity->id, $activities_template->activity );

	// Used for filter below.
	$comment_id = isset( $activities_template->activity->current_comment->id )
		? $activities_template->activity->current_comment->id
		: 0;

	/**
	 * Filters the activity comment permalink.
	 *
	 * @since BuddyPress 1.8.0
	 *
	 * @param string $link       Activity comment permalink.
	 * @param int    $comment_id ID for the current activity comment.
	 */
	return apply_filters( 'bp_get_activity_comment_permalink', $link, $comment_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_permalink' ) && ! function_exists( 'bp_get_activity_comment_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_permalink()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_permalink() instead.
	 */
	function bp_get_activity_comment_permalink() {
		return bboss_get_activity_comment_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity favorite link.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_favorite_link() {
	echo wp_kses_post( bboss_get_activity_favorite_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_favorite_link' ) && ! function_exists( 'bp_activity_favorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_favorite_link()}.
	 *
	 * @deprecated Use bboss_activity_favorite_link() instead.
	 */
	function bp_activity_favorite_link() {
		return bboss_activity_favorite_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity favorite link.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int $activity_id The activity ID.
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity favorite link.
 */
function bboss_get_activity_favorite_link( $activity_id = 0 ) {

	if ( empty( $activity_id ) ) {
		global $activities_template;

		$activity_id = $activities_template->activity->id;
	}

	/**
	 * Filters the activity favorite link.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Constructed link for favoriting the activity comment.
	 */
	return apply_filters( 'bp_get_activity_favorite_link', wp_nonce_url( home_url( bboss_get_activity_root_slug() . '/favorite/' . $activity_id . '/' ), 'mark_favorite' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_favorite_link' ) && ! function_exists( 'bp_get_activity_favorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_favorite_link()}.
	 *
	 * @deprecated Use bboss_get_activity_favorite_link() instead.
	 */
	function bp_get_activity_favorite_link( $activity_id = 0 ) {
		return bboss_get_activity_favorite_link( $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity unfavorite link.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_unfavorite_link() {
	echo wp_kses_post( bboss_get_activity_unfavorite_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_unfavorite_link' ) && ! function_exists( 'bp_activity_unfavorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_unfavorite_link()}.
	 *
	 * @deprecated Use bboss_activity_unfavorite_link() instead.
	 */
	function bp_activity_unfavorite_link() {
		return bboss_activity_unfavorite_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity unfavorite link.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int $activity_id The activity ID.
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity unfavorite link.
 */
function bboss_get_activity_unfavorite_link( $activity_id = 0 ) {

	if ( empty( $activity_id ) ) {
		global $activities_template;

		$activity_id = $activities_template->activity->id;
	}

	/**
	 * Filters the activity unfavorite link.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Constructed link for unfavoriting the activity comment.
	 */
	return apply_filters( 'bp_get_activity_unfavorite_link', wp_nonce_url( home_url( bboss_get_activity_root_slug() . '/unfavorite/' . $activity_id . '/' ), 'unmark_favorite' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_unfavorite_link' ) && ! function_exists( 'bp_get_activity_unfavorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_unfavorite_link()}.
	 *
	 * @deprecated Use bboss_get_activity_unfavorite_link() instead.
	 */
	function bp_get_activity_unfavorite_link( $activity_id = 0 ) {
		return bboss_get_activity_unfavorite_link( $activity_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity CSS class.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_css_class() {
	echo esc_attr( bboss_get_activity_css_class() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_css_class' ) && ! function_exists( 'bp_activity_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_css_class()}.
	 *
	 * @deprecated Use bboss_activity_css_class() instead.
	 */
	function bp_activity_css_class() {
		return bboss_activity_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the current activity item's CSS class.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity item's CSS class.
 */
function bboss_get_activity_css_class() {
	global $activities_template;

	/**
	 * Filters the available mini activity actions available as CSS classes.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $value Array of classes used to determine classes applied to HTML element.
	 */
	$mini_activity_actions = apply_filters(
		'bp_activity_mini_activity_types',
		array(
			'friendship_accepted',
			'friendship_created',
			'new_blog',
			'joined_group',
			'created_group',
			'new_member',
		)
	);

	$class = ' activity-item';

	if ( in_array( $activities_template->activity->type, (array) $mini_activity_actions ) || empty( $activities_template->activity->content ) ) {
		$class .= ' mini';
	}

	if ( bboss_activity_get_comment_count() && bboss_activity_can_comment() ) {
		$class .= ' has-comments';
	}

	if ( bboss_is_close_activity_comments_enabled() && bboss_is_activity_comments_closed( $activities_template->activity->id ) ) {
		$class .= ' bb-closed-comments';
	}

	$activity_metas    = bboss_activity_get_metadata( bboss_get_activity_id() );
	$link_embed        = $activity_metas['_link_embed'][0] ?? '';
	$link_preview_data = ! empty( $activity_metas['_link_preview_data'][0] ) ? maybe_unserialize( $activity_metas['_link_preview_data'][0] ) : array();

	if (
		! empty( $link_embed ) ||
		! empty( $link_preview_data )
	) {
		$class .= ' wp-link-embed';
	}

	// @bbwt-com-start paid-activity-features
	if ( ! empty( $activities_template->pinned_id ) && bboss_get_activity_id() === (int) $activities_template->pinned_id ) {
		$class .= ' bb-pinned';
	}
	// @bbwt-com-end paid-activity-features

	if ( bboss_user_has_mute_notification( bboss_get_activity_id(), bboss_loggedin_user_id() ) ) {
		$class .= ' bb-muted';
	}

	// @bbwt-com-start paid-activity-features
	// Check if activity has featured image.
	if (
		function_exists( 'bb_pro_activity_post_feature_image_instance' ) &&
		bb_pro_activity_post_feature_image_instance() &&
		method_exists( bb_pro_activity_post_feature_image_instance(), 'bb_get_feature_image_data' )
	) {
		$feature_image_data = bb_pro_activity_post_feature_image_instance()->bb_get_feature_image_data( bboss_get_activity_id() );
		if ( ! empty( $feature_image_data ) ) {
			$class .= ' has-featured-image';
		}
	}
	// @bbwt-com-end paid-activity-features

	if ( 'groups' === $activities_template->activity->component ) {
		$class .= ' group-' . $activities_template->activity->item_id;
	}

	/**
	 * Filters the determined classes to add to the HTML element.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Classes to be added to the HTML element.
	 */
	return apply_filters( 'bp_get_activity_css_class', $activities_template->activity->component . ' ' . $activities_template->activity->type . $class );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_css_class' ) && ! function_exists( 'bp_get_activity_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_css_class()}.
	 *
	 * @deprecated Use bboss_get_activity_css_class() instead.
	 */
	function bp_get_activity_css_class() {
		return bboss_get_activity_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity comment CSS class.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_activity_comment_css_class() {
	echo esc_attr( bboss_get_activity_comment_css_class() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_css_class' ) && ! function_exists( 'bp_activity_comment_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_css_class()}.
	 *
	 * @deprecated Use bboss_activity_comment_css_class() instead.
	 */
	function bp_activity_comment_css_class() {
		return bboss_activity_comment_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the current activity comment's CSS class.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string The activity comment's CSS class.
 */
function bboss_get_activity_comment_css_class() {

	$class = ' comment-item activity-comment';

	// Fall back on current comment in activity loop.
	$comment_depth = bboss_activity_get_comment_depth();

	// Threading is turned on, so check the depth.
	if ( 'blogs' === bboss_get_activity_object_name() ) {
		if ( get_option( 'thread_comments' ) ) {
			$class .= ( $comment_depth > get_option( 'thread_comments_depth' ) ) ? ' detached-comment-item' : '';
		}
	} elseif ( bboss_is_activity_comment_threading_enabled() ) {
		$class .= ( $comment_depth > bboss_get_activity_comment_threading_depth() ) ? ' detached-comment-item' : '';
	}

	// Has children's.
	$comments_count = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
		array(
			'spam'     => 'ham_only',
			'activity' => bboss_activity_current_comment(),
		)
	);
	if ( ! empty( $comments_count['all_child_count'] ) > 0 ) {
		$class .= ' has-child-comments';
	}

	return apply_filters( 'bp_get_activity_comment_css_class', $class );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_css_class' ) && ! function_exists( 'bp_get_activity_comment_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_css_class()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_css_class() instead.
	 */
	function bp_get_activity_comment_css_class() {
		return bboss_get_activity_comment_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity delete link.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_activity_delete_link() {
	echo wp_kses_post( bboss_get_activity_delete_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_delete_link' ) && ! function_exists( 'bp_activity_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_delete_link()}.
	 *
	 * @deprecated Use bboss_activity_delete_link() instead.
	 */
	function bp_activity_delete_link() {
		return bboss_activity_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity delete link.
 *
 * @since BuddyPress 1.1.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string $link Activity delete link. Contains $redirect_to arg
 *                      if on single activity page.
 */
function bboss_get_activity_delete_link() {

	$url   = bboss_get_activity_delete_url();
	$class = 'delete-activity';

	// Determine if we're on a single activity page, and customize accordingly.
	if ( bboss_is_activity_component() && is_numeric( bboss_current_action() ) ) {
		$class = 'delete-activity-single';
	}

	$link = '<a href="' . esc_url( $url ) . '" class="button item-button bp-secondary-action ' . $class . ' confirm" rel="nofollow">' . __( 'Delete', 'buddyboss' ) . '</a>';

	/**
	 * Filters the activity delete link.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $link Activity delete HTML link.
	 */
	return apply_filters( 'bp_get_activity_delete_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_delete_link' ) && ! function_exists( 'bp_get_activity_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_delete_link()}.
	 *
	 * @deprecated Use bboss_get_activity_delete_link() instead.
	 */
	function bp_get_activity_delete_link() {
		return bboss_get_activity_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL to delete a single activity feed item.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_activity_delete_url() {
	echo esc_url( bboss_get_activity_delete_url() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_delete_url' ) && ! function_exists( 'bp_activity_delete_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_delete_url()}.
	 *
	 * @deprecated Use bboss_activity_delete_url() instead.
	 */
	function bp_activity_delete_url() {
		return bboss_activity_delete_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the URL to delete a single activity item.
 *
 * @since BuddyPress 2.1.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string $link Activity delete link. Contains $redirect_to arg
 *                      if on single activity page.
 */
function bboss_get_activity_delete_url() {
	global $activities_template;

	$url = trailingslashit( bboss_get_root_domain() . '/' . bboss_get_activity_root_slug() . '/delete/' . $activities_template->activity->id );

	// Determine if we're on a single activity page, and customize accordingly.
	if ( bboss_is_activity_component() && is_numeric( bboss_current_action() ) ) {
		$url = add_query_arg( array( 'redirect_to' => wp_get_referer() ), $url );
	}

	$url = wp_nonce_url( $url, 'bp_activity_delete_link' );

	/**
	 * Filters the activity delete URL.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $url Activity delete URL.
	 */
	return apply_filters( 'bp_get_activity_delete_url', $url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_delete_url' ) && ! function_exists( 'bp_get_activity_delete_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_delete_url()}.
	 *
	 * @deprecated Use bboss_get_activity_delete_url() instead.
	 */
	function bp_get_activity_delete_url() {
		return bboss_get_activity_delete_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity latest update link.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_activity_latest_update() for description of parameters.
 *
 * @param int $user_id See {@link bboss_get_activity_latest_update()} for description.
 */
function bboss_activity_latest_update( $user_id = 0 ) {
	echo wp_kses_post( bboss_get_activity_latest_update( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_latest_update' ) && ! function_exists( 'bp_activity_latest_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_latest_update()}.
	 *
	 * @deprecated Use bboss_activity_latest_update() instead.
	 */
	function bp_activity_latest_update( $user_id = 0 ) {
		return bboss_activity_latest_update( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity latest update link.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int $user_id If empty, will fall back on displayed user.
 * @return string|bool $latest_update The activity latest update link.
 *                                    False on failure.
 */
function bboss_get_activity_latest_update( $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( bboss_is_user_inactive( $user_id ) ) {
		return false;
	}

	if ( ! $update = bboss_get_user_meta( $user_id, 'bp_latest_update', true ) ) {
		return false;
	}

	/**
	 * Filters the latest update excerpt.
	 *
	 * @since BuddyPress 1.2.10
	 * @since BuddyPress 2.6.0  Added the `$user_id` parameter.
	 *
	 * @param string $value   The excerpt for the latest update.
	 * @param int    $user_id ID of the queried user.
	 */
	$latest_update = apply_filters( 'bp_get_activity_latest_update_excerpt', trim( wp_strip_all_tags( bboss_create_excerpt( $update['content'], bboss_activity_get_excerpt_length() ) ) ), $user_id );

	$latest_update = sprintf(
		'%s <a href="%s">%s</a>',
		$latest_update,
		esc_url_raw( bboss_activity_get_permalink( $update['id'] ) ),
		esc_attr__( 'View', 'buddyboss' )
	);

	/**
	 * Filters the latest update excerpt with view link appended to the end.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$user_id` parameter.
	 *
	 * @param string $latest_update The latest update with "view" link appended to it.
	 * @param int    $user_id       ID of the queried user.
	 */
	return apply_filters( 'bp_get_activity_latest_update', $latest_update, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_latest_update' ) && ! function_exists( 'bp_get_activity_latest_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_latest_update()}.
	 *
	 * @deprecated Use bboss_get_activity_latest_update() instead.
	 */
	function bp_get_activity_latest_update( $user_id = 0 ) {
		return bboss_get_activity_latest_update( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity filter links.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_get_activity_filter_links() for description of parameters.
 *
 * @param array|bool $args See {@link bboss_get_activity_filter_links()} for description.
 */
function bboss_activity_filter_links( $args = false ) {
	echo wp_kses_post( bboss_get_activity_filter_links( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_filter_links' ) && ! function_exists( 'bp_activity_filter_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_filter_links()}.
	 *
	 * @deprecated Use bboss_activity_filter_links() instead.
	 */
	function bp_activity_filter_links( $args = false ) {
		return bboss_activity_filter_links( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity filter links.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|bool $args {
 *     @type string $style The type of markup to use for the links.
 *                         'list', 'paragraph', or 'span'. Default: 'list'.
 * }
 * @return string|bool $component_links The activity filter links.
 *         False on failure.
 */
function bboss_get_activity_filter_links( $args = false ) {

	$r = bboss_parse_args(
		$args,
		array(
			'style' => 'list',
		)
	);

	// Define local variable.
	$component_links = array();

	// Fetch the names of components that have activity recorded in the DB.
	$components = BBoss_Activity_Activity::get_recorded_components();

	if ( empty( $components ) ) {
		return false;
	}

	foreach ( (array) $components as $component ) {

		// Skip the activity comment filter.
		if ( 'activity' === $component ) {
			continue;
		}

		if ( isset( $_GET['afilter'] ) && $component === $_GET['afilter'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
			$selected = ' class="selected"';
		} else {
			$selected = '';
		}

		$component = esc_attr( $component );

		switch ( $r['style'] ) {
			case 'list':
				$tag    = 'li';
				$before = '<li id="afilter-' . $component . '"' . $selected . '>';
				$after  = '</li>';
				break;
			case 'paragraph':
				$tag    = 'p';
				$before = '<p id="afilter-' . $component . '"' . $selected . '>';
				$after  = '</p>';
				break;
			case 'span':
				$tag    = 'span';
				$before = '<span id="afilter-' . $component . '"' . $selected . '>';
				$after  = '</span>';
				break;
		}

		$link = add_query_arg( 'afilter', $component );
		$link = remove_query_arg( 'acpage', $link );

		/**
		 * Filters the activity filter link URL for the current activity component.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $link      The URL for the current component.
		 * @param string $component The current component getting links constructed for.
		 */
		$link = apply_filters( 'bp_get_activity_filter_link_href', $link, $component );

		$component_links[] = $before . '<a href="' . esc_url( $link ) . '">' . ucwords( $component ) . '</a>' . $after;
	}

	$link = remove_query_arg( 'afilter', $link );

	if ( isset( $_GET['afilter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$component_links[] = '<' . $tag . ' id="afilter-clear"><a href="' . esc_url( $link ) . '">' . __( 'Clear Filter', 'buddyboss' ) . '</a></' . $tag . '>';
	}

	/**
	 * Filters all of the constructed filter links.
	 *
	 * @since BuddyPress 1.1.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param string $value All of the links to be displayed to the user.
	 * @param array  $r     Array of parsed arguments.
	 */
	return apply_filters( 'bp_get_activity_filter_links', implode( "\n", $component_links ), $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_filter_links' ) && ! function_exists( 'bp_get_activity_filter_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_filter_links()}.
	 *
	 * @deprecated Use bboss_get_activity_filter_links() instead.
	 */
	function bp_get_activity_filter_links( $args = false ) {
		return bboss_get_activity_filter_links( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if a comment can be made on an activity item.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return bool $can_comment True if item can receive comments.
 */
function bboss_activity_can_comment() {
	global $activities_template;
	$bp = bboss();

	// Determine ability to comment based on activity type name.
	$activity_type = bboss_get_activity_type();

	// Get the 'comment-reply' support for the current activity type.
	$can_comment = bboss_activity_type_supports( $activity_type, 'comment-reply' );

	// Neutralize activity_comment.
	if ( 'activity_comment' === $activity_type ) {
		$can_comment = false;
	}

	/**
	 * Filters whether a comment can be made on an activity item.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.5.0 Use $activity_type instead of $activity_name for the second parameter.
	 *
	 * @param bool   $can_comment     Status on if activity can be commented on.
	 * @param string $activity_type   Current activity type being checked on.
	 */
	return apply_filters( 'bp_activity_can_comment', $can_comment, $activity_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_can_comment' ) && ! function_exists( 'bp_activity_can_comment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_can_comment()}.
	 *
	 * @deprecated Use bboss_activity_can_comment() instead.
	 */
	function bp_activity_can_comment() {
		return bboss_activity_can_comment();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether a comment can be made on an activity reply item.
 *
 * @since BuddyPress 1.5.0
 *
 * @param  bool|object $comment     Activity comment.
 * @return bool        $can_comment True if comment can receive comments,
 *                                  otherwise false.
 */
function bboss_activity_can_comment_reply( $comment = false ) {

	// Assume activity can be commented on.
	$can_comment = true;

	// Check that comment exists.
	if ( empty( $comment ) ) {
		$comment = bboss_activity_current_comment();
	}

	/**
	 * Filters whether a comment can be made on an activity reply item.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $can_comment Status on if activity reply can be commented on.
	 * @param object $comment     Current comment object being checked on.
	 */
	return (bool) apply_filters( 'bp_activity_can_comment_reply', $can_comment, $comment );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_can_comment_reply' ) && ! function_exists( 'bp_activity_can_comment_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_can_comment_reply()}.
	 *
	 * @deprecated Use bboss_activity_can_comment_reply() instead.
	 */
	function bp_activity_can_comment_reply( $comment = false ) {
		return bboss_activity_can_comment_reply( $comment );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether favorites are allowed.
 *
 * Defaults to true, but can be modified by plugins.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if comment can receive comments.
 */
function bboss_activity_can_favorite() {

	$retval = is_user_logged_in() && bboss_is_reaction_activity_posts_enabled();

	/**
	 * Filters whether users can favorite activity items.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $value Whether favoriting is enabled.
	 */
	return apply_filters( 'bp_activity_can_favorite', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_can_favorite' ) && ! function_exists( 'bp_activity_can_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_can_favorite()}.
	 *
	 * @deprecated Use bboss_activity_can_favorite() instead.
	 */
	function bp_activity_can_favorite() {
		return bboss_activity_can_favorite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total favorite count for a specified user.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyBoss 2.5.20 Added `$activity_type` property to indicate whether the current ID is activity or comment.
 *
 * @param int    $user_id       See {@link bboss_get_total_favorite_count_for_user()}.
 * @param string $activity_type Activity type.
 *
 * @see   bboss_get_total_favorite_count_for_user() for description of parameters.
 */
function bboss_total_favorite_count_for_user( $user_id = 0, $activity_type = 'activity' ) {
	echo esc_html( bboss_get_total_favorite_count_for_user( $user_id, $activity_type ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_favorite_count_for_user' ) && ! function_exists( 'bp_total_favorite_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_favorite_count_for_user()}.
	 *
	 * @deprecated Use bboss_total_favorite_count_for_user() instead.
	 */
	function bp_total_favorite_count_for_user( $user_id = 0, $activity_type = 'activity' ) {
		return bboss_total_favorite_count_for_user( $user_id, $activity_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total favorite count for a specified user.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyBoss 2.5.20 Added `$activity_type` property to indicate whether the current ID is activity or comment.
 *
 * @param int    $user_id       ID of user being queried. Default: displayed user ID.
 * @param string $activity_type Activity type.
 *
 * @return int The total favorite count for the specified user.
 */
function bboss_get_total_favorite_count_for_user( $user_id = 0, $activity_type = 'activity' ) {
	$retval = false;

	if ( bboss_activity_can_favorite() ) {
		// Default to displayed user if none is passed.
		$user_id = empty( $user_id )
			? bboss_displayed_user_id()
			: $user_id;

		// Get user meta if user ID exists.
		if ( ! empty( $user_id ) ) {
			$retval = bboss_activity_total_favorites_for_user( $user_id, $activity_type );
		}
	}

	/**
	 * Filters the total favorite count for a user.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$user_id` parameter.
	 * @since BuddyBoss 2.5.20 Added `$activity_type` property to indicate whether the current ID is activity or comment.
	 *
	 * @param int|bool $retval        Total favorite count for a user. False on no favorites.
	 * @param int      $user_id       ID of the queried user.
	 * @param string   $activity_type Activity type.
	 */
	return apply_filters( 'bp_get_total_favorite_count_for_user', $retval, $user_id, $activity_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_favorite_count_for_user' ) && ! function_exists( 'bp_get_total_favorite_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_favorite_count_for_user()}.
	 *
	 * @deprecated Use bboss_get_total_favorite_count_for_user() instead.
	 */
	function bp_get_total_favorite_count_for_user( $user_id = 0, $activity_type = 'activity' ) {
		return bboss_get_total_favorite_count_for_user( $user_id, $activity_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total mention count for a specified user.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_total_mention_count_for_user() for description of parameters.
 *
 * @param int $user_id See {@link bboss_get_total_mention_count_for_user()}.
 */
function bboss_total_mention_count_for_user( $user_id = 0 ) {
	echo esc_html( bboss_get_total_mention_count_for_user( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_mention_count_for_user' ) && ! function_exists( 'bp_total_mention_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_mention_count_for_user()}.
	 *
	 * @deprecated Use bboss_total_mention_count_for_user() instead.
	 */
	function bp_total_mention_count_for_user( $user_id = 0 ) {
		return bboss_total_mention_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total mention count for a specified user.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int $user_id ID of user being queried. Default: displayed user ID.
 * @return int The total mention count for the specified user.
 */
function bboss_get_total_mention_count_for_user( $user_id = 0 ) {

	// Default to displayed user if none is passed.
	$user_id = empty( $user_id )
		? bboss_displayed_user_id()
		: $user_id;

	// Get user meta if user ID exists.
	$retval = ! empty( $user_id )
		? bboss_get_user_meta( $user_id, 'bp_new_mention_count', true )
		: false;

	/**
	 * Filters the total mention count for a user.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$user_id` parameter.
	 *
	 * @param int|bool $retval  Total mention count for a user. False on no mentions.
	 * @param int      $user_id ID of the queried user.
	 */
	return apply_filters( 'bp_get_total_mention_count_for_user', $retval, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_mention_count_for_user' ) && ! function_exists( 'bp_get_total_mention_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_mention_count_for_user()}.
	 *
	 * @deprecated Use bboss_get_total_mention_count_for_user() instead.
	 */
	function bp_get_total_mention_count_for_user( $user_id = 0 ) {
		return bboss_get_total_mention_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the public message link for displayed user.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_send_public_message_link() {
	echo esc_url( bboss_get_send_public_message_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_send_public_message_link' ) && ! function_exists( 'bp_send_public_message_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_send_public_message_link()}.
	 *
	 * @deprecated Use bboss_send_public_message_link() instead.
	 */
	function bp_send_public_message_link() {
		return bboss_send_public_message_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the public message link for the displayed user.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string The public message link for the displayed user.
 */
function bboss_get_send_public_message_link() {

	// No link if not logged in, not looking at someone else's profile.
	if ( ! is_user_logged_in() || ! bboss_is_user() || bboss_is_my_profile() ) {
		$retval = '';
	} else {
		$args   = array( 'r' => bboss_get_displayed_user_mentionname() );
		$url    = add_query_arg( $args, bboss_get_activity_directory_permalink() );
		$retval = wp_nonce_url( $url );
	}

	/**
	 * Filters the public message link for the displayed user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $retval The URL for the public message link.
	 */
	return apply_filters( 'bp_get_send_public_message_link', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_send_public_message_link' ) && ! function_exists( 'bp_get_send_public_message_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_send_public_message_link()}.
	 *
	 * @deprecated Use bboss_get_send_public_message_link() instead.
	 */
	function bp_get_send_public_message_link() {
		return bboss_get_send_public_message_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recurse through all activity comments and return the activity comment IDs.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $activity Array of activities generated from {@link bboss_activity_get()}.
 * @param array $activity_ids Used for recursion purposes in this function.
 * @return array
 */
function bboss_activity_recurse_comments_activity_ids( $activity = array(), $activity_ids = array() ) {
	if ( is_array( $activity ) && ! empty( $activity['activities'] ) ) {
		$activity = $activity['activities'][0];
	}

	if ( ! empty( $activity->children ) ) {
		foreach ( $activity->children as $child ) {
			$activity_ids[] = $child->id;

			if ( ! empty( $child->children ) ) {
				$activity_ids = bboss_activity_recurse_comments_activity_ids( $child, $activity_ids );
			}
		}
	}

	return $activity_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_recurse_comments_activity_ids' ) && ! function_exists( 'bp_activity_recurse_comments_activity_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_recurse_comments_activity_ids()}.
	 *
	 * @deprecated Use bboss_activity_recurse_comments_activity_ids() instead.
	 */
	function bp_activity_recurse_comments_activity_ids( $activity = array(), $activity_ids = array() ) {
		return bboss_activity_recurse_comments_activity_ids( $activity, $activity_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the mentioned user display name.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_mentioned_user_display_name() for description of parameters.
 *
 * @param int|string|bool $user_id_or_username See {@link bboss_get_mentioned_user_display_name()}.
 */
function bboss_mentioned_user_display_name( $user_id_or_username = false ) {
	echo esc_html( bboss_get_mentioned_user_display_name( $user_id_or_username ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_mentioned_user_display_name' ) && ! function_exists( 'bp_mentioned_user_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_mentioned_user_display_name()}.
	 *
	 * @deprecated Use bboss_mentioned_user_display_name() instead.
	 */
	function bp_mentioned_user_display_name( $user_id_or_username = false ) {
		return bboss_mentioned_user_display_name( $user_id_or_username );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the mentioned user display name.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int|string|bool $user_id_or_username User ID or username.
 * @return string The mentioned user's display name.
 */
function bboss_get_mentioned_user_display_name( $user_id_or_username = false ) {

	// Get user display name.
	$name = bboss_core_get_user_displayname( $user_id_or_username );

	// If user somehow has no name, return this really lame string.
	if ( empty( $name ) ) {
		$name = __( 'a user', 'buddyboss' );
	}

	/**
	 * Filters the mentioned user display name.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string     $name                Display name for the mentioned user.
	 * @param int|string $user_id_or_username User ID or username use for query.
	 */
	return apply_filters( 'bp_get_mentioned_user_display_name', $name, $user_id_or_username );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_mentioned_user_display_name' ) && ! function_exists( 'bp_get_mentioned_user_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_mentioned_user_display_name()}.
	 *
	 * @deprecated Use bboss_get_mentioned_user_display_name() instead.
	 */
	function bp_get_mentioned_user_display_name( $user_id_or_username = false ) {
		return bboss_get_mentioned_user_display_name( $user_id_or_username );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity post form action.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_activity_post_form_action() {
	echo esc_url( bboss_get_activity_post_form_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_post_form_action' ) && ! function_exists( 'bp_activity_post_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_post_form_action()}.
	 *
	 * @deprecated Use bboss_activity_post_form_action() instead.
	 */
	function bp_activity_post_form_action() {
		return bboss_activity_post_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity post form action.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string The activity post form action.
 */
function bboss_get_activity_post_form_action() {

	/**
	 * Filters the action url used for the activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value URL to be used for the activity post form.
	 */
	return apply_filters( 'bp_get_activity_post_form_action', home_url( bboss_get_activity_root_slug() . '/post/' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_post_form_action' ) && ! function_exists( 'bp_get_activity_post_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_post_form_action()}.
	 *
	 * @deprecated Use bboss_get_activity_post_form_action() instead.
	 */
	function bp_get_activity_post_form_action() {
		return bboss_get_activity_post_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo a list of linked avatars of users who have commented on the current activity item.
 *
 * Use this function to easily output activity comment authors' avatars.
 *
 * Avatars are wrapped in <li> elements, but you've got to provide your own
 * <ul> or <ol> wrapper markup.
 *
 * @since BuddyPress 1.7.0
 *
 * @see bboss_core_fetch_avatar() for a description of arguments.
 *
 * @param array $args See {@link bboss_core_fetch_avatar()}.
 */
function bboss_activity_comments_user_avatars( $args = array() ) {

	$r = bboss_parse_args(
		$args,
		array(
			'height' => false,
			'html'   => true,
			'type'   => 'thumb',
			'width'  => false,
		)
	);

	// Get the user IDs of everyone who has left a comment to the current activity item.
	$user_ids = bboss_activity_get_comments_user_ids();
	$output   = array();
	$retval   = '';

	if ( ! empty( $user_ids ) ) {
		foreach ( (array) $user_ids as $user_id ) {

			// Skip an empty user ID.
			if ( empty( $user_id ) ) {
				continue;
			}

			// Get profile link for this user.
			$profile_link = bboss_core_get_user_domain( $user_id );

			// Get avatar for this user.
			$image_html = bboss_core_fetch_avatar(
				array(
					'item_id' => $user_id,
					'height'  => $r['height'],
					'html'    => $r['html'],
					'type'    => $r['type'],
					'width'   => $r['width'],
				)
			);

			// If user has link & avatar, add them to the output array.
			if ( ! empty( $profile_link ) && ! empty( $image_html ) ) {
				$output[] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( $profile_link ), $image_html );
			}
		}

		// If output array is not empty, wrap everything in some list items.
		if ( ! empty( $output ) ) {
			$retval = '<li>' . implode( '</li><li>', $output ) . '</li>';
		}
	}

	/**
	 * Filters the list of linked avatars for users who have commented on the current activity item.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $retval HTML markup for the list of avatars.
	 * @param array  $r      Array of arguments used for each avatar.
	 * @param array  $output Array of each avatar found, before imploded into single string.
	 */
	echo wp_kses_post( apply_filters( 'bp_activity_comments_user_avatars', $retval, $r, $output ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comments_user_avatars' ) && ! function_exists( 'bp_activity_comments_user_avatars' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comments_user_avatars()}.
	 *
	 * @deprecated Use bboss_activity_comments_user_avatars() instead.
	 */
	function bp_activity_comments_user_avatars( $args = array() ) {
		return bboss_activity_comments_user_avatars( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the IDs of every user who's left a comment on the current activity item.
 *
 * @since BuddyPress 1.7.0
 *
 * @return bool|array An array of IDs, or false if none are found.
 */
function bboss_activity_get_comments_user_ids() {
	global $activities_template;

	$user_ids = ! empty( $activities_template->activity->children )
		? (array) bboss_activity_recurse_comments_user_ids( $activities_template->activity->children )
		: array();

	/**
	 * Filters the list of user IDs for the current activity item.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $value Array of unique user IDs for the current activity item.
	 */
	return apply_filters( 'bp_activity_get_comments_user_ids', array_unique( $user_ids ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_comments_user_ids' ) && ! function_exists( 'bp_activity_get_comments_user_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_comments_user_ids()}.
	 *
	 * @deprecated Use bboss_activity_get_comments_user_ids() instead.
	 */
	function bp_activity_get_comments_user_ids() {
		return bboss_activity_get_comments_user_ids();
	}
}
// @bbwt-com-end compat-layer


/**
 * Recurse through all activity comments and collect the IDs of the users who wrote them.
 *
 * @since BuddyPress 1.7.0
 *
 * @param array $comments Array of {@link BBoss_Activity_Activity} items.
 * @return array Array of user IDs.
 */
function bboss_activity_recurse_comments_user_ids( array $comments = array() ) {

	// Default user ID's array.
	$user_ids = array();

	// Loop through comments and try to get user ID's.
	if ( ! empty( $comments ) ) {
		foreach ( $comments as $comment ) {

			// If a user is a spammer, their activity items will have been
			// automatically marked as spam. Skip these.
			if ( ! empty( $comment->is_spam ) ) {
				continue;
			}

			// Add user ID to array.
			$user_ids[] = $comment->user_id;

			// Check for commentception.
			if ( ! empty( $comment->children ) ) {
				$user_ids = array_merge( $user_ids, bboss_activity_recurse_comments_user_ids( $comment->children ) );
			}
		}
	}

	/**
	 * Filters the list of user IDs for the current activity comment item.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array $user_ids Array of user IDs for the current activity comment item.
	 * @param array $comments Array of comments being checked for user IDs.
	 */
	return apply_filters( 'bp_activity_recurse_comments_user_ids', $user_ids, $comments );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_recurse_comments_user_ids' ) && ! function_exists( 'bp_activity_recurse_comments_user_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_recurse_comments_user_ids()}.
	 *
	 * @deprecated Use bboss_activity_recurse_comments_user_ids() instead.
	 */
	function bp_activity_recurse_comments_user_ids( array $comments = array() ) {
		return bboss_activity_recurse_comments_user_ids( $comments );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the mentionname for the displayed user.
 *
 * @since BuddyPress 1.9.0
 */
function bboss_displayed_user_mentionname() {
	echo esc_html( bboss_get_displayed_user_mentionname() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_displayed_user_mentionname' ) && ! function_exists( 'bp_displayed_user_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_displayed_user_mentionname()}.
	 *
	 * @deprecated Use bboss_displayed_user_mentionname() instead.
	 */
	function bp_displayed_user_mentionname() {
		return bboss_displayed_user_mentionname();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the mentionname for the displayed user.
 *
 * @since BuddyPress 1.9.0
 *
 * @return string Mentionname for the displayed user, if available.
 */
function bboss_get_displayed_user_mentionname() {

	/**
	 * Filters the mentionname for the displayed user.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $value The mentionanme for the displayed user.
	 */
	return apply_filters( 'bp_get_displayed_user_mentionname', bboss_activity_get_user_mentionname( bboss_displayed_user_id() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_displayed_user_mentionname' ) && ! function_exists( 'bp_get_displayed_user_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_displayed_user_mentionname()}.
	 *
	 * @deprecated Use bboss_get_displayed_user_mentionname() instead.
	 */
	function bp_get_displayed_user_mentionname() {
		return bboss_get_displayed_user_mentionname();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo a list of all registered activity types for use in dropdowns or checkbox lists.
 *
 * @since BuddyPress 1.7.0
 *
 * @param string       $output Optional. Either 'select' or 'checkbox'. Default: 'select'.
 * @param array|string $args {
 *     Optional extra arguments.
 *     @type string       $checkbox_name When returning checkboxes, sets the 'name'
 *                                       attribute.
 *     @type array|string $selected      A list of types that should be checked/
 *                                       selected.
 * }
 */
function bboss_activity_types_list( $output = 'select', $args = '' ) {

	$args = bboss_parse_args(
		$args,
		array(
			'checkbox_name' => 'bp_activity_types',
			'selected'      => array(),
		)
	);

	$activities = bboss_activity_get_types();
	natsort( $activities );

	// Loop through the activity types and output markup.
	foreach ( $activities as $type => $description ) {

		// See if we need to preselect the current type.
		$checked  = checked( true, in_array( $type, (array) $args['selected'] ), false );
		$selected = selected( true, in_array( $type, (array) $args['selected'] ), false );

		// Switch output based on the element.
		switch ( $output ) {
			case 'select':
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $type ), $selected, esc_html( $description ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $selected is selected() output.
				break;
			case 'checkbox':
				printf( '<label style="" for="%1$s[]">%2$s<input type="checkbox" id="%1$s[]" name="%1$s[]" value="%3$s" %4$s/></label>', esc_attr( $args['checkbox_name'] ), esc_html( $description ), esc_attr( $args['checkbox_name'] ), esc_attr( $args['checkbox_name'] ), esc_attr( $type ), $checked ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the last argument is checked() output; the others are escaped.
				break;
		}

		/**
		 * Fires at the end of the listing of activity types.
		 *
		 * This is a variable action hook. The actual hook to use will depend on the output type specified.
		 * Two default hooks are bp_activity_types_list_select and bp_activity_types_list_checkbox.
		 *
		 * @since BuddyPress 1.7.0
		 *
		 * @param array  $args        Array of arguments passed into function.
		 * @param string $type        Activity type being rendered in the output.
		 * @param string $description Description of the activity type being rendered.
		 */
		do_action( 'bp_activity_types_list_' . $output, $args, $type, $description );
	}

	// Backpat with BP-Default for dropdown boxes only.
	if ( 'select' === $output ) {
		/**
		 * @todo add title/description
		 *
		 * @since BuddyBoss 1.0.0
		 */
		do_action( 'bp_activity_filter_options' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_types_list' ) && ! function_exists( 'bp_activity_types_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_types_list()}.
	 *
	 * @deprecated Use bboss_activity_types_list() instead.
	 */
	function bp_activity_types_list( $output = 'select', $args = '' ) {
		return bboss_activity_types_list( $output, $args );
	}
}
// @bbwt-com-end compat-layer



/* RSS Feed Template Tags ****************************************************/

/**
 * Output the sitewide activity feed link.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_sitewide_activity_feed_link() {
	echo wp_kses_post( bboss_get_sitewide_activity_feed_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sitewide_activity_feed_link' ) && ! function_exists( 'bp_sitewide_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sitewide_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_sitewide_activity_feed_link() instead.
	 */
	function bp_sitewide_activity_feed_link() {
		return bboss_sitewide_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the sitewide activity feed link.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string The sitewide activity feed link.
 */
function bboss_get_sitewide_activity_feed_link() {

	/**
	 * Filters the sidewide activity feed link.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value The feed link for sitewide activity.
	 */
	return apply_filters( 'bp_get_sitewide_activity_feed_link', bboss_get_root_domain() . '/' . bboss_get_activity_root_slug() . '/feed/' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_sitewide_activity_feed_link' ) && ! function_exists( 'bp_get_sitewide_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_sitewide_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_get_sitewide_activity_feed_link() instead.
	 */
	function bp_get_sitewide_activity_feed_link() {
		return bboss_get_sitewide_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the member activity feed link.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_activity_feed_link() {
	echo esc_url( bboss_get_member_activity_feed_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_activity_feed_link' ) && ! function_exists( 'bp_member_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_member_activity_feed_link() instead.
	 */
	function bp_member_activity_feed_link() {
		return bboss_member_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the member activity feed link.
 *
 * @since BuddyPress 1.0.0
 * @deprecated 1.2.0
 *
 * @todo properly deprecate in favor of bboss_member_activity_feed_link().
 */
function bboss_activities_member_rss_link() {
	echo esc_url( bboss_get_member_activity_feed_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activities_member_rss_link' ) && ! function_exists( 'bp_activities_member_rss_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activities_member_rss_link()}.
	 *
	 * @deprecated Use bboss_activities_member_rss_link() instead.
	 */
	function bp_activities_member_rss_link() {
		return bboss_activities_member_rss_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the member activity feed link.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string $link The member activity feed link.
 */
function bboss_get_member_activity_feed_link() {

	// Single member activity feed link.
	if ( bboss_is_profile_component() || bboss_is_current_action( 'just-me' ) ) {
		$link = bboss_displayed_user_domain() . bboss_get_activity_slug() . '/feed/';

		// Friend feed link.
	} elseif ( bboss_is_active( 'friends' ) && bboss_is_current_action( bboss_get_friends_slug() ) ) {
		$link = bboss_displayed_user_domain() . bboss_get_activity_slug() . '/' . bboss_get_friends_slug() . '/feed/';

		// Group feed link.
	} elseif ( bboss_is_active( 'groups' ) && bboss_is_current_action( bboss_get_groups_slug() ) ) {
		$link = bboss_displayed_user_domain() . bboss_get_activity_slug() . '/' . bboss_get_groups_slug() . '/feed/';

		// Favorites activity feed link.
	} elseif ( 'favorites' === bboss_current_action() ) {
		$link = bboss_displayed_user_domain() . bboss_get_activity_slug() . '/favorites/feed/';

		// Mentions activity feed link.
	} elseif ( ( 'mentions' === bboss_current_action() ) && bboss_activity_do_mentions() ) {
		$link = bboss_displayed_user_domain() . bboss_get_activity_slug() . '/mentions/feed/';

		// No feed link.
	} else {
		$link = '';
	}

	/**
	 * Filters the member activity feed link.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $link URL for the member activity feed.
	 */
	return apply_filters( 'bp_get_activities_member_rss_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_activity_feed_link' ) && ! function_exists( 'bp_get_member_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_get_member_activity_feed_link() instead.
	 */
	function bp_get_member_activity_feed_link() {
		return bboss_get_member_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the member activity feed link.
 *
 * @since BuddyPress 1.0.0
 * @deprecated 1.2.0
 *
 * @todo properly deprecate in favor of bboss_get_member_activity_feed_link().
 *
 * @return string The member activity feed link.
 */
function bboss_get_activities_member_rss_link() {
	return bboss_get_member_activity_feed_link(); }
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activities_member_rss_link' ) && ! function_exists( 'bp_get_activities_member_rss_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activities_member_rss_link()}.
	 *
	 * @deprecated Use bboss_get_activities_member_rss_link() instead.
	 */
	function bp_get_activities_member_rss_link() {
		return bboss_get_activities_member_rss_link();
	}
}
// @bbwt-com-end compat-layer



/** Template tags for RSS feed output ****************************************/

/**
 * Outputs the activity feed item guid.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_feed_item_guid() {
	echo esc_url( bboss_get_activity_feed_item_guid() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_feed_item_guid' ) && ! function_exists( 'bp_activity_feed_item_guid' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_feed_item_guid()}.
	 *
	 * @deprecated Use bboss_activity_feed_item_guid() instead.
	 */
	function bp_activity_feed_item_guid() {
		return bboss_activity_feed_item_guid();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the activity feed item guid.
 *
 * @since BuddyPress 1.2.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity feed item guid.
 */
function bboss_get_activity_feed_item_guid() {
	global $activities_template;

	/**
	 * Filters the activity feed item guid.
	 *
	 * @since BuddyPress 1.1.3
	 *
	 * @param string $value Calculated md5 value for the activity feed item.
	 */
	return apply_filters( 'bp_get_activity_feed_item_guid', md5( $activities_template->activity->date_recorded . '-' . $activities_template->activity->content ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_feed_item_guid' ) && ! function_exists( 'bp_get_activity_feed_item_guid' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_feed_item_guid()}.
	 *
	 * @deprecated Use bboss_get_activity_feed_item_guid() instead.
	 */
	function bp_get_activity_feed_item_guid() {
		return bboss_get_activity_feed_item_guid();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity feed item title.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_feed_item_title() {
	echo wp_kses_post( bboss_get_activity_feed_item_title() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_feed_item_title' ) && ! function_exists( 'bp_activity_feed_item_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_feed_item_title()}.
	 *
	 * @deprecated Use bboss_activity_feed_item_title() instead.
	 */
	function bp_activity_feed_item_title() {
		return bboss_activity_feed_item_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity feed item title.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string $title The activity feed item title.
 */
function bboss_get_activity_feed_item_title() {
	global $activities_template;

	if ( ! empty( $activities_template->activity->action ) ) {
		$content = $activities_template->activity->action;
	} else {
		$content = $activities_template->activity->content;
	}

	$content = explode( '<span', $content );
	$title   = wp_strip_all_tags( ent2ncr( trim( convert_chars( $content[0] ) ) ) );

	if ( ':' === substr( $title, -1 ) ) {
		$title = substr( $title, 0, -1 );
	}

	if ( 'activity_update' === $activities_template->activity->type ) {
		$title .= ': ' . wp_strip_all_tags( ent2ncr( trim( convert_chars( bboss_create_excerpt( $activities_template->activity->content, 70, array( 'ending' => ' [&#133;]' ) ) ) ) ) );
	}

	/**
	 * Filters the activity feed item title.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $title The title for the activity feed item.
	 */
	return apply_filters( 'bp_get_activity_feed_item_title', $title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_feed_item_title' ) && ! function_exists( 'bp_get_activity_feed_item_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_feed_item_title()}.
	 *
	 * @deprecated Use bboss_get_activity_feed_item_title() instead.
	 */
	function bp_get_activity_feed_item_title() {
		return bboss_get_activity_feed_item_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity feed item link.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_feed_item_link() {
	echo wp_kses_post( bboss_get_activity_feed_item_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_feed_item_link' ) && ! function_exists( 'bp_activity_feed_item_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_feed_item_link()}.
	 *
	 * @deprecated Use bboss_activity_feed_item_link() instead.
	 */
	function bp_activity_feed_item_link() {
		return bboss_activity_feed_item_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity feed item link.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity feed item link.
 */
function bboss_get_activity_feed_item_link() {
	global $activities_template;

	$retval = ! empty( $activities_template->activity->primary_link )
		? $activities_template->activity->primary_link
		: '';

	/**
	 * Filters the activity feed item link.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $retval The URL for the activity feed item.
	 */
	return apply_filters( 'bp_get_activity_feed_item_link', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_feed_item_link' ) && ! function_exists( 'bp_get_activity_feed_item_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_feed_item_link()}.
	 *
	 * @deprecated Use bboss_get_activity_feed_item_link() instead.
	 */
	function bp_get_activity_feed_item_link() {
		return bboss_get_activity_feed_item_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity feed item date.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_feed_item_date() {
	echo esc_html( bboss_get_activity_feed_item_date() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_feed_item_date' ) && ! function_exists( 'bp_activity_feed_item_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_feed_item_date()}.
	 *
	 * @deprecated Use bboss_activity_feed_item_date() instead.
	 */
	function bp_activity_feed_item_date() {
		return bboss_activity_feed_item_date();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity feed item date.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity feed item date.
 */
function bboss_get_activity_feed_item_date() {
	global $activities_template;

	$retval = ! empty( $activities_template->activity->date_recorded )
		? $activities_template->activity->date_recorded
		: '';

	/**
	 * Filters the activity feed item date.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $retval The date for the activity feed item.
	 */
	return apply_filters( 'bp_get_activity_feed_item_date', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_feed_item_date' ) && ! function_exists( 'bp_get_activity_feed_item_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_feed_item_date()}.
	 *
	 * @deprecated Use bboss_get_activity_feed_item_date() instead.
	 */
	function bp_get_activity_feed_item_date() {
		return bboss_get_activity_feed_item_date();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity feed item description.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activity_feed_item_description() {
	echo wp_kses_post( bboss_get_activity_feed_item_description() ); // Feed item HTML (CDATA): keep allowed markup.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_feed_item_description' ) && ! function_exists( 'bp_activity_feed_item_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_feed_item_description()}.
	 *
	 * @deprecated Use bboss_activity_feed_item_description() instead.
	 */
	function bp_activity_feed_item_description() {
		return bboss_activity_feed_item_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity feed item description.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity feed item description.
 */
function bboss_get_activity_feed_item_description() {
	global $activities_template;

	// Get the content, if exists.
	$content = ! empty( $activities_template->activity->content )
		? $activities_template->activity->content
		: '';

	// Perform a few string conversions on the content, if it's not empty.
	if ( ! empty( $content ) ) {
		$content = ent2ncr( convert_chars( str_replace( '%s', '', $content ) ) );
	}

	/**
	 * Filters the activity feed item description.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $content The description for the activity feed item.
	 */
	return apply_filters( 'bp_get_activity_feed_item_description', $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_feed_item_description' ) && ! function_exists( 'bp_get_activity_feed_item_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_feed_item_description()}.
	 *
	 * @deprecated Use bboss_get_activity_feed_item_description() instead.
	 */
	function bp_get_activity_feed_item_description() {
		return bboss_get_activity_feed_item_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Template tag so we can hook activity feed to <head>.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activity_sitewide_feed() {
	?>

	<link rel="alternate" type="application/rss+xml" title="<?php bloginfo( 'name' ); ?> | <?php esc_html_e( 'Site Wide Activity RSS Feed', 'buddyboss' ); ?>" href="<?php bboss_sitewide_activity_feed_link(); ?>" />

	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_sitewide_feed' ) && ! function_exists( 'bp_activity_sitewide_feed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_sitewide_feed()}.
	 *
	 * @deprecated Use bboss_activity_sitewide_feed() instead.
	 */
	function bp_activity_sitewide_feed() {
		return bboss_activity_sitewide_feed();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_head', 'bp_activity_sitewide_feed' );

/**
 * Display available filters depending on the scope.
 *
 * @since BuddyPress 2.1.0
 *
 * @param string $context The current context. 'activity', 'member',
 *                        'member_groups', 'group'.
 */
function bboss_activity_show_filters( $context = '' ) {
	echo bboss_get_activity_show_filters( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup escaped per value when built; wp_kses_post() would strip the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_show_filters' ) && ! function_exists( 'bp_activity_show_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_show_filters()}.
	 *
	 * @deprecated Use bboss_activity_show_filters() instead.
	 */
	function bp_activity_show_filters( $context = '' ) {
		return bboss_activity_show_filters( $context );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get available filters depending on the scope.
 *
 * @since BuddyPress 2.1.0
 *
 * @param string $context The current context. 'activity', 'member',
 *                        'member_groups', 'group'.
 *
 * @return string HTML for <option> values.
 */
function bboss_get_activity_show_filters( $context = '' ) {
	$filters = array();
	$actions = bboss_activity_get_actions_for_context( $context );
	foreach ( $actions as $action ) {
		// Connections activity collapses two filters into one.
		if ( in_array( $action['key'], array( 'friendship_accepted', 'friendship_created' ) ) ) {
			$action['key'] = 'friendship_accepted,friendship_created';
		}

		$filters[ $action['key'] ] = $action['label'];
	}

	/**
	 * Filters the options available in the activity filter dropdown.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param array  $filters Array of filter options for the given context, in the following format: $option_value => $option_name.
	 * @param string $context Context for the filter. 'activity', 'member', 'member_groups', 'group'.
	 */
	$filters = apply_filters( 'bp_get_activity_show_filters_options', $filters, $context );

	// Build the options output.
	$output = '';

	if ( ! empty( $filters ) ) {
		foreach ( $filters as $value => $filter ) {
			$output .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $filter ) . '</option>' . "\n";
		}
	}

	/**
	 * Filters the HTML markup result for the activity filter dropdown.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $output  HTML output for the activity filter dropdown.
	 * @param array  $filters Array of filter options for the given context, in the following format: $option_value => $option_name.
	 * @param string $context Context for the filter. 'activity', 'member', 'member_groups', 'group'.
	 */
	return apply_filters( 'bp_get_activity_show_filters', $output, $filters, $context );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_show_filters' ) && ! function_exists( 'bp_get_activity_show_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_show_filters()}.
	 *
	 * @deprecated Use bboss_get_activity_show_filters() instead.
	 */
	function bp_get_activity_show_filters( $context = '' ) {
		return bboss_get_activity_show_filters( $context );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the follow component slug.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_follow_slug() {
	echo esc_attr( bboss_get_follow_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_follow_slug' ) && ! function_exists( 'bp_follow_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_follow_slug()}.
	 *
	 * @deprecated Use bboss_follow_slug() instead.
	 */
	function bp_follow_slug() {
		return bboss_follow_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the follow component slug.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string
 */
function bboss_get_follow_slug() {

	/**
	 * Filters the follow component slug.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value Follow component slug.
	 */
	return apply_filters( 'bp_get_follow_slug', BBOSS_FOLLOW_SLUG );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_follow_slug' ) && ! function_exists( 'bp_get_follow_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_follow_slug()}.
	 *
	 * @deprecated Use bboss_get_follow_slug() instead.
	 */
	function bp_get_follow_slug() {
		return bboss_get_follow_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a comma-separated list of user_ids for a given user's followers.
 *
 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string
 * @global $bp The global BuddyPress settings variable created in bp_core_setup_globals()
 * @uses bboss_get_follower_ids() Returns comma-seperated string of user IDs on success. Integer zero on failure.
 */
function bboss_follower_ids( $args = '' ) {
	echo esc_attr( bboss_get_follower_ids( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_follower_ids' ) && ! function_exists( 'bp_follower_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_follower_ids()}.
	 *
	 * @deprecated Use bboss_follower_ids() instead.
	 */
	function bp_follower_ids( $args = '' ) {
		return bboss_follower_ids( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns a comma separated list of user_ids for a given user's followers.
 *
 * This can then be passed directly into the members loop querystring.
 * On failure, returns an integer of zero. Needed when used in a members loop to prevent SQL errors.
 *
 * Arguments include:
 *  'user_id' - The user ID you want to check for followers
 *
 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string
 * @global $bp The global BuddyPress settings variable created in bp_core_setup_globals()
 * @return Mixed Comma-seperated string of user IDs on success. Integer zero on failure.
 */
function bboss_get_follower_ids( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'user_id'  => bboss_displayed_user_id(),
			'page'     => false,
			'per_page' => false,
		)
	);

	$ids = implode( ',', (array) bboss_get_followers( $r ) );

	$ids = empty( $ids ) ? 0 : $ids;

	return apply_filters( 'bp_get_follower_ids', $ids, $r['user_id'], $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_follower_ids' ) && ! function_exists( 'bp_get_follower_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_follower_ids()}.
	 *
	 * @deprecated Use bboss_get_follower_ids() instead.
	 */
	function bp_get_follower_ids( $args = '' ) {
		return bboss_get_follower_ids( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a comma-separated list of user_ids for a given user's following.
 *
 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string
 * @global $bp The global BuddyPress settings variable created in bp_core_setup_globals()
 * @uses bboss_get_following_ids() Returns comma-seperated string of user IDs on success. Integer zero on failure.
 */
function bboss_following_ids( $args = '' ) {
	echo esc_attr( bboss_get_following_ids( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_following_ids' ) && ! function_exists( 'bp_following_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_following_ids()}.
	 *
	 * @deprecated Use bboss_following_ids() instead.
	 */
	function bp_following_ids( $args = '' ) {
		return bboss_following_ids( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns a comma separated list of user_ids for a given user's following.
 *
 * This can then be passed directly into the members loop querystring.
 * On failure, returns an integer of zero. Needed when used in a members loop to prevent SQL errors.
 *
 * Arguments include:
 *  'user_id' - The user ID you want to check for a following
 *
 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string
 * @global $bp The global BuddyPress settings variable created in bp_core_setup_globals()
 * @return Mixed Comma-seperated string of user IDs on success. Integer zero on failure.
 */
function bboss_get_following_ids( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'user_id'  => bboss_displayed_user_id(),
			'page'     => false,
			'per_page' => false,
		)
	);

	$ids = implode( ',', (array) bboss_get_following( $r ) );

	$ids = empty( $ids ) ? 0 : $ids;

	return apply_filters( 'bp_get_following_ids', $ids, $r['user_id'], $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_following_ids' ) && ! function_exists( 'bp_get_following_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_following_ids()}.
	 *
	 * @deprecated Use bboss_get_following_ids() instead.
	 */
	function bp_get_following_ids( $args = '' ) {
		return bboss_get_following_ids( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Follow button.
 *
 * @since BuddyBoss 1.0.0
 *
 * @see bboss_add_follow_button() for information on arguments.
 *
 * @param int   $leader_id The user ID of the person we want to follow.
 * @param int   $follower_id The user ID initiating the follow request.
 * @param array $button_args See BBoss_Button class for more information.
 */
function bboss_add_follow_button( $leader_id = false, $follower_id = false, $button_args = array() ) {
	echo wp_kses_post( bboss_get_add_follow_button( $leader_id, $follower_id, $button_args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_follow_button' ) && ! function_exists( 'bp_add_follow_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_follow_button()}.
	 *
	 * @deprecated Use bboss_add_follow_button() instead.
	 */
	function bp_add_follow_button( $leader_id = false, $follower_id = false, $button_args = array() ) {
		return bboss_add_follow_button( $leader_id, $follower_id, $button_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns a follow / unfollow button for a given user depending on the follower status.
 *
 * Checks to see if the follower is already following the leader.  If is following, returns
 * "Stop following" button; if not following, returns "Follow" button.
 *
 * @param int   $leader_id The user ID of the person we want to follow.
 * @param int   $follower_id The user ID initiating the follow request.
 * @param array $button_args See BBoss_Button class for more information.
 *
 * @return mixed String of the button on success.  Boolean false on failure.
 * @uses bboss_get_button() Renders a button using the BP Button API
 * @since BuddyBoss 1.0.0
 */
function bboss_get_add_follow_button( $leader_id = false, $follower_id = false, $button_args = array() ) {

	if ( ! $leader_id || ! $follower_id ) {
		return false;
	}

	$is_following = bboss_is_following(
		array(
			'leader_id'   => $leader_id,
			'follower_id' => $follower_id,
		)
	);

	$button_args = bboss_parse_args( $button_args, get_class_vars( 'BBoss_Button' ) );

	if ( $is_following ) {
		$button = bboss_parse_args(
			array(
				'id'                => 'member_follow',
				'component'         => 'members',
				'must_be_logged_in' => true,
				'block_self'        => true,
				'wrapper_class'     => 'follow-button following',
				'wrapper_id'        => 'follow-button-' . $leader_id,
				'link_href'         => wp_nonce_url( bboss_loggedin_user_domain() . bboss_get_follow_slug() . '/stop-following/' . $leader_id . '/', 'follow_unfollow' ),
				'link_text'         => esc_html__( 'Following', 'buddyboss' ),
				'link_id'           => 'follow-' . $leader_id,
				'link_rel'          => 'stop',
				'link_class'        => 'follow-button following stop bp-toggle-action-button',
				'data-balloon'      => esc_html__( 'Stop Following', 'buddyboss' ),
				'button_attr'       => array(
					'data-bp-nonce'        => wp_nonce_url( bboss_loggedin_user_domain() . bboss_get_follow_slug() . '/stop-following/' . $leader_id . '/', 'follow_unfollow' ),
					'hover_type'           => $button_args['button_attr']['hover_type'] ?? false,
					'data-title'           => esc_html__( 'Unfollow', 'buddyboss' ),
					'data-title-displayed' => esc_html__( 'Following', 'buddyboss' ),
				),
			),
			$button_args
		);
	} else {
		$button = bboss_parse_args(
			array(
				'id'                => 'member_follow',
				'component'         => 'members',
				'must_be_logged_in' => true,
				'block_self'        => true,
				'wrapper_class'     => 'follow-button not_following',
				'wrapper_id'        => 'follow-button-' . $leader_id,
				'link_href'         => wp_nonce_url( bboss_loggedin_user_domain() . bboss_get_follow_slug() . '/start-following/' . $leader_id . '/', 'follow_follow' ),
				'link_text'         => esc_html__( 'Follow', 'buddyboss' ),
				'link_id'           => 'follow-' . $leader_id,
				'link_rel'          => 'start',
				'link_class'        => 'follow-button not_following start',
				'button_attr'       => array(
					'data-bp-nonce'        => wp_nonce_url( bboss_loggedin_user_domain() . bboss_get_follow_slug() . '/start-following/' . $leader_id . '/', 'follow_follow' ),
					'hover_type'           => $button_args['button_attr']['hover_type'] ?? false,
					'data-title'           => '',
					'data-title-displayed' => '',
				),
			),
			$button_args
		);
	}

	/**
	 * Filters the HTML for the follow button.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $button HTML markup for follow button.
	 */
	return bboss_get_button( apply_filters( 'bp_get_add_follow_button', $button ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_add_follow_button' ) && ! function_exists( 'bp_get_add_follow_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_add_follow_button()}.
	 *
	 * @deprecated Use bboss_get_add_follow_button() instead.
	 */
	function bp_get_add_follow_button( $leader_id = false, $follower_id = false, $button_args = array() ) {
		return bboss_get_add_follow_button( $leader_id, $follower_id, $button_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the activity entry CSS class.
 *
 * @since BuddyBoss 1.5.0
 */
function bboss_activity_entry_css_class() {
	echo esc_attr( bboss_get_activity_entry_css_class() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_entry_css_class' ) && ! function_exists( 'bp_activity_entry_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_entry_css_class()}.
	 *
	 * @deprecated Use bboss_activity_entry_css_class() instead.
	 */
	function bp_activity_entry_css_class() {
		return bboss_activity_entry_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the current activity entry item's CSS class.
 *
 * @since BuddyBoss 1.5.0
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity entry item's CSS class.
 */
function bboss_get_activity_entry_css_class() {
	global $activities_template;

	$class = '';

	/**
	 * Filters the determined classes to add to the HTML element.
	 *
	 * @since BuddyBoss 1.5.0
	 *
	 * @param string $value Classes to be added to the HTML element.
	 */
	return apply_filters( 'bp_get_activity_entry_css_class', $class );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_entry_css_class' ) && ! function_exists( 'bp_get_activity_entry_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_entry_css_class()}.
	 *
	 * @deprecated Use bboss_get_activity_entry_css_class() instead.
	 */
	function bp_get_activity_entry_css_class() {
		return bboss_get_activity_entry_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if the current user can edit an activity comment item.
 *
 * @since BuddyBoss 2.4.40
 * @since BuddyBoss 3.5.1 Returns false while comment editing is disabled, unless `$privacy_edit`.
 *
 * @param false|BBoss_Activity_Activity $activity_comment Optional. Falls back on the current item in the loop.
 * @param bool                       $privacy_edit     Optional. True if editing privacy.
 *
 * @return bool True if can edit, false otherwise.
 */
function bboss_activity_comment_user_can_edit( $activity_comment = false, $privacy_edit = false ) {

	// Try to use current activity comment if none was passed.
	if ( empty( $activity_comment ) ) {
		$activity_comment = bboss_activity_current_comment();
	}

	// Assume the user cannot edit the activity item.
	$can_edit = false;

	// Only logged in users can edit activity comment and Activity must be of type 'activity_update', 'activity_comment'.
	if (
		is_user_logged_in() &&
		in_array( $activity_comment->type, array( 'activity_update', 'activity_comment' ), true )
	) {

		// Users are allowed to edit their own activity.
		if ( isset( $activity_comment->user_id ) && ( bboss_loggedin_user_id() === $activity_comment->user_id ) ) {
			$can_edit = true;
		}

		// Viewing a single item, and this user is an admin of that item.
		if ( bboss_is_single_item() && bboss_is_item_admin() ) {
			$can_edit = true;
		}
	}

	if ( $can_edit && ! $privacy_edit ) {

		if ( ! bboss_is_activity_comment_edit_enabled() ) {
			// Editing is switched off; without it there is no edit window at all.
			$can_edit = false;
		} else {
			// Check activity comment edit time expiration.
			$activity_comment_edit_time        = (int) bboss_get_activity_comment_edit_time(); // for 10 minutes, 600.
			$bp_dd_get_time                    = bboss_core_current_time( true, 'timestamp' );
			$activity_comment_edit_expire_time = strtotime( $activity_comment->date_recorded ) + $activity_comment_edit_time;

			// Checking if expire time still greater than current time.
			if ( - 1 !== $activity_comment_edit_time && $activity_comment_edit_expire_time <= $bp_dd_get_time ) {
				$can_edit = false;
			}
		}
	}

	/**
	 * Filters whether the current user can edit an activity comment item.
	 *
	 * @since BuddyBoss 2.4.40
	 *
	 * @param bool   $can_edit         Whether the user can edit the item.
	 * @param object $activity_comment Current activity item object.
	 */
	return (bool) apply_filters( 'bb_activity_comment_user_can_edit', $can_edit, $activity_comment );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_user_can_edit' ) && ! function_exists( 'bb_activity_comment_user_can_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_user_can_edit()}.
	 *
	 * @deprecated Use bboss_activity_comment_user_can_edit() instead.
	 */
	function bb_activity_comment_user_can_edit( $activity_comment = false, $privacy_edit = false ) {
		return bboss_activity_comment_user_can_edit( $activity_comment, $privacy_edit );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether favorites are allowed.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return bool
 */
function bboss_activity_comment_can_favorite() {

	$retval = is_user_logged_in() && bboss_is_reaction_activity_comments_enabled();

	/**
	 * Filters whether users can favorite activity comment items.
	 *
	 * @since BuddyBoss 2.5.20
	 *
	 * @param bool $value Whether comment favoriting is enabled.
	 */
	return (bool) apply_filters( 'bb_activity_comment_can_favorite', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_comment_can_favorite' ) && ! function_exists( 'bb_activity_comment_can_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_comment_can_favorite()}.
	 *
	 * @deprecated Use bboss_activity_comment_can_favorite() instead.
	 */
	function bb_activity_comment_can_favorite() {
		return bboss_activity_comment_can_favorite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return whether the current activity comment is in a current user's favorites.
 *
 * @since BuddyBoss 2.5.20
 *
 * @return bool
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 */
function bboss_get_activity_comment_is_favorite() {
	/**
	 * Filters whether the current activity comment item is in the current user's favorites.
	 *
	 * @since BuddyBoss 2.5.20
	 *
	 * @param bool $value Whether the current activity item is in the current user's favorites.
	 */
	$is_favorite = function_exists( 'bboss_activity_is_item_favorite' )
		? bboss_activity_is_item_favorite( bboss_get_activity_comment_id(), 'activity_comment' )
		: false;

	return (bool) apply_filters( 'bb_get_activity_comment_is_favorite', $is_favorite );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_is_favorite' ) && ! function_exists( 'bb_get_activity_comment_is_favorite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_is_favorite()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_is_favorite() instead.
	 */
	function bb_get_activity_comment_is_favorite() {
		return bboss_get_activity_comment_is_favorite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity comment favorite link.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int $activity_comment_id The activity comment ID.
 *
 * @return string The activity favorite link.
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 */
function bboss_get_activity_comment_favorite_link( $activity_comment_id = 0 ) {

	if ( empty( $activity_comment_id ) ) {
		$activity_comment_id = bboss_get_activity_comment_id();
	}

	/**
	 * Filters the activity comment favorite link.
	 *
	 * @since BuddyBoss 2.5.20
	 *
	 * @param string $value Constructed link for favoriting the activity comment.
	 */
	return apply_filters( 'bb_get_activity_comment_favorite_link', wp_nonce_url( home_url( bboss_get_activity_root_slug() . '/favorite/' . $activity_comment_id . '/' ), 'mark_favorite' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_favorite_link' ) && ! function_exists( 'bb_get_activity_comment_favorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_favorite_link()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_favorite_link() instead.
	 */
	function bb_get_activity_comment_favorite_link( $activity_comment_id = 0 ) {
		return bboss_get_activity_comment_favorite_link( $activity_comment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity comment unfavorite link.
 *
 * @since BuddyBoss 2.5.20
 *
 * @param int $activity_comment_id The activity comment ID.
 *
 * @return string The activity comment unfavorite link.
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 */
function bboss_get_activity_comment_unfavorite_link( $activity_comment_id = 0 ) {

	if ( empty( $activity_comment_id ) ) {
		$activity_comment_id = bboss_get_activity_comment_id();
	}
	/**
	 * Filters the activity comment unfavorite link.
	 *
	 * @since BuddyBoss 2.5.20
	 *
	 * @param string $value Constructed link for unfavoriting the activity comment.
	 */
	return apply_filters( 'bb_get_activity_comment_unfavorite_link', wp_nonce_url( home_url( bboss_get_activity_root_slug() . '/unfavorite/' . $activity_comment_id . '/' ), 'unmark_favorite' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_activity_comment_unfavorite_link' ) && ! function_exists( 'bb_get_activity_comment_unfavorite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_activity_comment_unfavorite_link()}.
	 *
	 * @deprecated Use bboss_get_activity_comment_unfavorite_link() instead.
	 */
	function bb_get_activity_comment_unfavorite_link( $activity_comment_id = 0 ) {
		return bboss_get_activity_comment_unfavorite_link( $activity_comment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the Activity has a title.
 *
 * @since BuddyBoss 2.13.0
 *
 * @param null|BBoss_Activity_Activity $activity_object Optional. Activity object to check. If null, use current activity in loop.
 *
 * @return bool True if the activity has a title, false otherwise.
 */
function bboss_activity_has_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
	$post_title = bboss_activity_get_post_title( $activity_object );
	return ! empty( $post_title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_has_post_title' ) && ! function_exists( 'bb_activity_has_post_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_has_post_title()}.
	 *
	 * @deprecated Use bboss_activity_has_post_title() instead.
	 */
	function bb_activity_has_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
		return bboss_activity_has_post_title( $activity_object );
	}
}
// @bbwt-com-end compat-layer



/**
 * Output the activity post title.
 *
 * @since BuddyBoss 2.13.0
 *
 * @param null|BBoss_Activity_Activity $activity_object Optional. Activity object to get post title from. If null, uses current activity in loop.
 */
function bboss_activity_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
	echo esc_html( bboss_activity_get_post_title( $activity_object ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_post_title' ) && ! function_exists( 'bb_activity_post_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_post_title()}.
	 *
	 * @deprecated Use bboss_activity_post_title() instead.
	 */
	function bb_activity_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
		return bboss_activity_post_title( $activity_object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the activity post title.
 *
 * @since BuddyBoss 2.13.0
 *
 * @param null|BBoss_Activity_Activity $activity_object Optional. Activity object to get post title from. If null, uses current activity in loop.
 *
 * @global object $activities_template {@link BBoss_Activity_Template}
 *
 * @return string The activity post title.
 */
function bboss_activity_get_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
	global $activities_template;

	if ( ! is_object( $activities_template ) ) {
		$activities_template = new stdClass();
	}

	if ( ! isset( $activities_template->activity ) ) {
		$activities_template->activity = $activity_object;
	}

	$activity_post_title = '';
	if ( ! empty( $activities_template->activity ) && isset( $activities_template->activity->post_title ) ) {
		$activity_post_title = $activities_template->activity->post_title;
	}

	$activity_post_title = apply_filters_ref_array(
		'bb_activity_get_post_title',
		array(
			$activity_post_title,
			&$activities_template->activity,
		)
	);

	if ( ! empty( $activity_post_title ) ) {
		$activity_post_title = bboss_activity_strip_post_title( $activity_post_title );
	}

	return $activity_post_title;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_post_title' ) && ! function_exists( 'bb_activity_get_post_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_post_title()}.
	 *
	 * @deprecated Use bboss_activity_get_post_title() instead.
	 */
	function bb_activity_get_post_title( ?BBoss_Activity_Activity $activity_object = null ) {
		return bboss_activity_get_post_title( $activity_object );
	}
}
// @bbwt-com-end compat-layer

