<?php
/**
 * BuddyPress Member Template Tags.
 *
 * Functions that are safe to use inside your template files and themes.
 *
 * @package BuddyBoss\Members
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Output the profile component slug.
 *
 * @since BuddyPress 2.4.0
 */
function bboss_profile_slug() {
	echo esc_attr( bboss_get_profile_slug() );
}
	/**
	 * Return the profile component slug.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @return string
	 */
function bboss_get_profile_slug() {

	/**
	 * Filters the profile component slug.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param string $slug Profile component slug.
	 */
	return apply_filters( 'bp_get_profile_slug', bboss()->profile->slug );
}

/**
 * Output the members component slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_members_slug() {
	echo esc_attr( bboss_get_members_slug() );
}
	/**
	 * Return the members component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_members_slug() {

	/**
	 * Filters the Members component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Members component slug.
	 */
	return apply_filters( 'bp_get_members_slug', bboss()->members->slug );
}

/**
 * Output the members component root slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_members_root_slug() {
	echo esc_attr( bboss_get_members_root_slug() );
}
	/**
	 * Return the members component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_members_root_slug() {

	/**
	 * Filters the Members component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Members component root slug.
	 */
	return apply_filters( 'bp_get_members_root_slug', bboss()->members->root_slug );
}

/**
 * Output the profile type base slug.
 *
 * @since BuddyPress 2.5.0
 */
function bboss_members_member_type_base() {
	echo esc_url( bboss_get_members_member_type_base() );
}
	/**
	 * Get the profile type base slug.
	 *
	 * The base slug is the string used as the base prefix when generating profile type directory URLs.
	 * For example, in example.com/members/type/foo/, 'foo' is the profile type and 'type' is the
	 * base slug.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @return string
	 */
function bboss_get_members_member_type_base() {
	/**
	 * Filters the profile type URL base.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param string $base
	 * @todo if this is changed what will it break? Should we allow this?
	 */
	return apply_filters( 'bp_members_member_type_base', _x( 'type', 'profile type URL base', 'buddyboss-community-social-network-groups-forums' ) );
}

/**
 * Output member directory permalink.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_members_directory_permalink() {
	echo esc_url( bboss_get_members_directory_permalink() );
}
	/**
	 * Return member directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_members_directory_permalink() {

	/**
	 * Filters the member directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Members directory permalink.
	 */
	return apply_filters( 'bp_get_members_directory_permalink', trailingslashit( bboss_get_root_domain() . '/' . bboss_get_members_root_slug() ) );
}

/**
 * Output profile type directory permalink.
 *
 * @since BuddyPress 2.5.0
 *
 * @param string $member_type Optional. profile type.
 */
function bboss_member_type_directory_permalink( $member_type = '' ) {
	echo esc_url( bboss_get_member_type_directory_permalink( $member_type ) );
}
	/**
	 * Return profile type directory permalink.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $member_type Optional. profile type. Defaults to current profile type.
	 * @return string profile type directory URL on success, an empty string on failure.
	 */
function bboss_get_member_type_directory_permalink( $member_type = '' ) {

	if ( $member_type ) {
		$_member_type = $member_type;
	} else {
		// Fall back on the current profile type.
		$_member_type = bboss_get_current_member_type();
	}

	$type = bboss_get_member_type_object( $_member_type );

	// Bail when profile type is not found or has no directory.
	if ( ! $type || ! $type->has_directory ) {
		return '';
	}

	/**
	 * Filters the profile type directory permalink.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $value       profile type directory permalink.
	 * @param object $type        profile type object.
	 * @param string $member_type profile type name, as passed to the function.
	 */
	return apply_filters( 'bp_get_member_type_directory_permalink', trailingslashit( bboss_get_members_directory_permalink() . bboss_get_members_member_type_base() . '/' . $type->directory_slug ), $type, $member_type );
}

/**
 * Output the sign-up slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_signup_slug() {
	echo esc_attr( bboss_get_signup_slug() );
}
	/**
	 * Return the sign-up slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_signup_slug() {
	$bp = bboss();

	if ( ! empty( $bp->pages->register->slug ) ) {
		$slug = $bp->pages->register->slug;
	} elseif ( defined( 'BBOSS_REGISTER_SLUG' ) ) {
		$slug = BBOSS_REGISTER_SLUG;
	} else {
		$slug = 'register';
	}

	/**
	 * Filters the sign-up slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Sign-up slug.
	 */
	return apply_filters( 'bp_get_signup_slug', $slug );
}

/**
 * Output the activation slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_activate_slug() {
	echo esc_attr( bboss_get_activate_slug() );
}
	/**
	 * Return the activation slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_activate_slug() {
	$bp = bboss();

	if ( ! empty( $bp->pages->activate->slug ) ) {
		$slug = $bp->pages->activate->slug;
	} elseif ( defined( 'BBOSS_ACTIVATION_SLUG' ) ) {
		$slug = BBOSS_ACTIVATION_SLUG;
	} else {
		$slug = 'activate';
	}

	/**
	 * Filters the activation slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Activation slug.
	 */
	return apply_filters( 'bp_get_activate_slug', $slug );
}

/**
 * Initialize the members loop.
 *
 * Based on the $args passed, bboss_has_members() populates the $members_template
 * global, enabling the use of BuddyPress templates and template functions to
 * display a list of members.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 7.0.0 Added `xprofile_query` and `user_ids` parameters.
 * @since BuddyPress 10.0.0 Added `$date_query` parameter.
 * @since BuddyBoss 2.3.90 Added `xprofile_query`, `user_ids`, `date_query` parameters.
 *
 * @global object $members_template {@link BP_Members_Template}
 *
 * @param array|string $args {
 *     Arguments for limiting the contents of the members loop. Most arguments
 *     are in the same format as {@link BBoss_User_Query}. However, because
 *     the format of the arguments accepted here differs in a number of ways,
 *     and because bboss_has_members() determines some default arguments in a
 *     dynamic fashion, we list all accepted arguments here as well.
 *
 *     Arguments can be passed as an associative array, or as a URL query
 *     string (eg, 'user_id=4&per_page=3').
 *
 *     @type int                   $type                Sort order. Accepts 'active', 'random', 'newest', 'popular',
 *                                                      'online', 'alphabetical'. Default: 'active'.
 *     @type int|bool              $page                Page of results to display. Default: 1.
 *     @type int|bool              $per_page            Number of results per page. Default: 20.
 *     @type int|bool              $max                 Maximum number of results to return. Default: false (unlimited).
 *     @type string                $page_arg            The string used as a query parameter in pagination links.
 *                                                      Default: 'bpage'.
 *     @type array|int|string|bool $include             Limit results by a list of user IDs. Accepts an array, a
 *                                                      single integer, a comma-separated list of IDs, or false (to
 *                                                      disable this limiting). Accepts 'active', 'alphabetical',
 *                                                      'newest', or 'random'. Default: false.
 *     @type array|int|string|bool $exclude             Exclude users from results by ID. Accepts an array, a single
 *                                                      integer, a comma-separated list of IDs, or false (to disable
 *                                                      this limiting). Default: false.
 *     @type array|string|bool     $user_ids            An array or comma-separated list of IDs, or false (to
 *                                                      disable this limiting). Default: false.
 *     @type int                   $user_id             If provided, results are limited to the friends of the specified
 *                                                      user. When on a user's Connections page, defaults to the ID of the
 *                                                      displayed user. Otherwise defaults to 0.
 *     @type string|array          $member_type         Array or comma-separated list of profile types to limit
 *                                                      results to.
 *     @type string|array          $member_type__in     Array or comma-separated list of profile types to limit
 *                                                      results to.
 *     @type string|array          $member_type__not_in Array or comma-separated list of profile types to exclude
 *                                                      from results.
 *     @type string                $search_terms        Limit results by a search term. Default: value of
 *                                                      `$_REQUEST['members_search']` or `$_REQUEST['s']`, if present.
 *                                                      Otherwise false.
 *     @type string                $meta_key            Limit results by the presence of a usermeta key.
 *                                                      Default: false.
 *     @type mixed                 $meta_value          When used with meta_key, limits results by the a matching
 *                                                      usermeta value. Default: false.
 *     @type array                 $xprofile_query      Filter results by xprofile data. Requires the xprofile
 *                                                      component. See {@see BBoss_XProfile_Query} for details.
 *     @type array                 $date_query          Filter results by member last activity date. See first parameter of
 *                                                      {@link WP_Date_Query::__construct()} for syntax. Only applicable if
 *                                                      $type is either 'active', 'random', 'newest', or 'online'.
 *     @type bool                  $populate_extras     Whether to fetch optional data, such as friend counts.
 *                                                      Default: true.
 * }
 * @return bool Returns true when blogs are found, otherwise false.
 */
function bboss_has_members( $args = array() ) {
	global $bboss_members_template;

	// Default user ID.
	$user_id = 0;

	// User filtering.
	if ( bboss_is_user_friends() && ! bboss_is_user_friend_requests() && ! bboss_is_user_mutual_friends() ) {
		$user_id = bboss_displayed_user_id();
	}

	$include = false;
	$type    = 'active';

	// Mutual User filtering.
	/**
	 * Removed below from the IF condition becuase of mutual tab showing the all the user instead of mutual connections
	 * isset( $args['type'] ) && 'online' != $args['type'] &&
	 */
	if ( bboss_is_user_friends() && bboss_is_user_mutual_friends() ) {
		$include = bboss_get_mutual_friendships();
		$type    = 'alphabetical';
	}

	$member_type = '';

	if ( isset( $_REQUEST['member_type'] ) && ! empty( $_REQUEST['member_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; filters the members list by profile type.
		if ( is_array( $_REQUEST['member_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; filters the members list by profile type.
			$member_type = $_REQUEST['member_type']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; each type is validated with bp_get_member_type_object() in BP_User_Query::get_sql_clause_for_member_types().
		} else {
			// Can be a comma-separated list.
			$member_type = explode( ',', $_REQUEST['member_type'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; each type is validated with bp_get_member_type_object() in BP_User_Query::get_sql_clause_for_member_types().
		}
	}

	if ( empty( $member_type ) ) {
		$member_type = bboss_get_current_member_type();
	} elseif ( is_array( $member_type ) ) {
		$member_type = array_merge( $member_type, bboss_get_current_member_type() );
	} elseif ( '' !== $member_type ) {
		$member_type = explode( ',', $member_type );
		$member_type = array_merge( $member_type, bboss_get_current_member_type() );
	}

	$search_terms_default = null;
	$search_query_arg     = bboss_core_get_component_search_query_arg( 'members' );
	if ( ! empty( $_REQUEST[ $search_query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; members search term.
		$search_terms_default = stripslashes( bboss_sanitize_posted_content( $_REQUEST[ $search_query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; unslashed with stripslashes(), then escaped with bp_esc_like() and prepared in BP_User_Query.
	}

	$member_type__not_in = array();

	$args = bboss_parse_args( $args, array() );
	// Exclude Member Types.
	if ( ( empty( $args['scope'] ) || 'all' === $args['scope'] ) && ( ! bboss_is_user() && empty( $member_type ) && empty( $args['member_type'] ) ) ) {
		// get all excluded member types.
		$bp_member_type_ids = bboss_get_removed_member_types();
		if ( isset( $bp_member_type_ids ) && ! empty( $bp_member_type_ids ) ) {
			foreach ( $bp_member_type_ids as $single ) {
				$member_type__not_in[] = $single['name'];
			}
		}
	}

	// Type: active ( default ) | random | newest | popular | online | alphabetical.
	$r = bboss_parse_args(
		$args,
		array(
			'type'                => $type,
			'page'                => 1,
			'per_page'            => 20,
			'max'                 => false,

			'page_arg'            => 'upage',  // See https://buddypress.trac.wordpress.org/ticket/3679.

			'include'             => $include,    // Pass a user_id or a list (comma-separated or array) of user_ids to only show these users.
			'exclude'             => false,    // Pass a user_id or a list (comma-separated or array) of user_ids to exclude these users.
			'user_ids'            => false,

			'user_id'             => $user_id, // Pass a user_id to only show friends of this user.
			'member_type'         => $member_type,
			'member_type__in'     => '',
			'member_type__not_in' => $member_type__not_in,
			'search_terms'        => $search_terms_default,

			'meta_key'            => false,    // Only return users with this usermeta.
			'meta_value'          => false,    // Only return users where the usermeta value matches. Requires meta_key.

			'populate_extras'     => true,     // Fetch usermeta? Connection count, last active etc.
			'xprofile_query'      => false,
			'date_query'          => false,    // Filter members by last activity.
		),
		'has_members'
	);

	// Pass a filter if ?s= is set.
	if ( is_null( $r['search_terms'] ) ) {
		if ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; members search term.
			$r['search_terms'] = bboss_sanitize_posted_content( $_REQUEST['s'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the search term is escaped with bp_esc_like() and prepared in BP_User_Query.
		} else {
			$r['search_terms'] = false;
		}
	}

	// Set per_page to max if max is larger than per_page.
	if ( ! empty( $r['max'] ) && ( $r['per_page'] > $r['max'] ) ) {
		$r['per_page'] = $r['max'];
	}

	// Query for members and populate $members_template global.
	$bboss_members_template = new BBoss_Core_Members_Template( $r );

	/**
	 * Filters whether or not BuddyPress has members to iterate over.
	 *
	 * @since BuddyPress 1.2.4
	 * @since BuddyPress 2.6.0 Added the `$r` parameter
	 *
	 * @param bool  $value            Whether or not there are members to iterate over.
	 * @param array $members_template Populated $members_template global.
	 * @param array $r                Array of arguments passed into the BBoss_Core_Members_Template class.
	 */
	return apply_filters( 'bp_has_members', $bboss_members_template->has_members(), $bboss_members_template, $r );
}

/**
 * Set up the current member inside the loop.
 *
 * @since BuddyPress 1.2.0
 *
 * @return object
 */
function bboss_the_member() {
	global $bboss_members_template;
	return $bboss_members_template->the_member();
}

/**
 * Check whether there are more members to iterate over.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool
 */
function bboss_members() {
	global $bboss_members_template;
	return $bboss_members_template->members();
}

/**
 * Output the members pagination count.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_members_pagination_count() {
	echo esc_html( bboss_get_members_pagination_count() );
}
	/**
	 * Generate the members pagination count.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_members_pagination_count() {
	global $bboss_members_template;

	if ( empty( $bboss_members_template->type ) ) {
		$bboss_members_template->type = '';
	}

	$start_num = intval( ( $bboss_members_template->pag_page - 1 ) * $bboss_members_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $bboss_members_template->pag_num - 1 ) > $bboss_members_template->total_member_count ) ? $bboss_members_template->total_member_count : $start_num + ( $bboss_members_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $bboss_members_template->total_member_count );

	if ( 'active' == $bboss_members_template->type ) {
		/* translators: 1: from number, 2: to number, 3: total member count. */
		$pag = sprintf( _n( 'Viewing 1 member', 'Viewing %1$s - %2$s of %3$s members', $bboss_members_template->total_member_count, 'buddyboss-community-social-network-groups-forums' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.
	} elseif ( 'popular' == $bboss_members_template->type ) {
		/* translators: 1: from number, 2: to number, 3: total member count. */
		$pag = sprintf( _n( 'Viewing 1 member with connections', 'Viewing %1$s - %2$s of %3$s members with connections', $bboss_members_template->total_member_count, 'buddyboss-community-social-network-groups-forums' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.
	} elseif ( 'online' == $bboss_members_template->type ) {
		/* translators: 1: from number, 2: to number, 3: total online member count. */
		$pag = sprintf( _n( 'Viewing 1 online member', 'Viewing %1$s - %2$s of %3$s online members', $bboss_members_template->total_member_count, 'buddyboss-community-social-network-groups-forums' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.
	} else {
		/* translators: 1: from number, 2: to number, 3: total member count. */
		$pag = sprintf( _n( 'Viewing 1 member', 'Viewing %1$s - %2$s of %3$s members', $bboss_members_template->total_member_count, 'buddyboss-community-social-network-groups-forums' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	}

	/**
	 * Filters the members pagination count.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $pag Pagination count string.
	 */
	return apply_filters( 'bp_members_pagination_count', $pag );
}

/**
 * Output the members pagination links.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_members_pagination_links() {
	echo wp_kses_post( bboss_get_members_pagination_links() );
}
	/**
	 * Fetch the members pagination links.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_members_pagination_links() {
	global $bboss_members_template;

	/**
	 * Filters the members pagination link.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $pag_links HTML markup for pagination links.
	 */
	return apply_filters( 'bp_get_members_pagination_links', $bboss_members_template->pag_links );
}

/**
 * Output the ID of the current member in the loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_user_id() {
	echo esc_attr( bboss_get_member_user_id() );
}
	/**
	 * Get the ID of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string Member ID.
	 */
function bboss_get_member_user_id() {
	global $bboss_members_template;
	$member_id = isset( $bboss_members_template->member->id ) ? (int) $bboss_members_template->member->id : false;

	/**
	 * Filters the ID of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $member_id ID of the member being iterated over.
	 */
	return apply_filters( 'bp_get_member_user_id', $member_id );
}

/**
 * Output the row class of the current member in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param array $classes Array of custom classes.
 */
function bboss_member_class( $classes = array() ) {
	echo bboss_get_member_class( $classes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_get_member_class returns class="..." attribute markup; esc_attr would corrupt it.
}
	/**
	 * Return the row class of the current member in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $classes Array of custom classes.
	 * @return string Row class of the member
	 */
function bboss_get_member_class( $classes = array() ) {
	global $bboss_members_template;

	// Add even/odd classes, but only if there's more than 1 member.
	if ( $bboss_members_template->member_count > 1 ) {
		$pos_in_loop = (int) $bboss_members_template->current_member;
		$classes[]   = ( $pos_in_loop % 2 ) ? 'even' : 'odd';

		// If we've only one member in the loop, don't bother with odd and even.
	} else {
		$classes[] = 'bp-single-member';
	}

	// Maybe add 'is-online' class.
	if ( ! empty( $bboss_members_template->member->last_activity ) ) {

		// Calculate some times.
		$current_time  = bboss_core_current_time( true, 'timestamp' );
		$last_activity = strtotime( $bboss_members_template->member->last_activity );
		$still_online  = strtotime( '+5 minutes', $last_activity );

		// Has the user been active recently?
		if ( $current_time <= $still_online ) {
			$classes[] = 'is-online';
		}
	}

	// Add current user class.
	if ( bboss_loggedin_user_id() === (int) $bboss_members_template->member->id ) {
		$classes[] = 'is-current-user';
	}

	// Add current user profile types.
	if ( $member_types = bboss_get_member_type( $bboss_members_template->member->id, false ) ) {
		foreach ( $member_types as $member_type ) {
			$classes[] = sprintf( 'member-type-%s', esc_attr( $member_type ) );
		}
	}

	/**
	 * Filters the determined classes to add to the HTML element.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $classes Classes to be added to the HTML element.
	 */
	$classes = apply_filters( 'bp_get_member_class', $classes );
	$classes = array_merge( $classes, array() );
	$retval  = 'class="' . join( ' ', $classes ) . '"';

	return $retval;
}

/**
 * Output nicename of current member in the loop.
 *
 * @since BuddyPress 1.2.5
 */
function bboss_member_user_nicename() {
	echo esc_html( bboss_get_member_user_nicename() );
}
	/**
	 * Get the nicename of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @return string Members nicename.
	 */
function bboss_get_member_user_nicename() {
	global $bboss_members_template;

	/**
	 * Filters the nicename of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @param string $user_nicename Nicename for the current member.
	 */
	return apply_filters( 'bp_get_member_user_nicename', $bboss_members_template->member->user_nicename );
}

/**
 * Output login for current member in the loop.
 *
 * @since BuddyPress 1.2.5
 */
function bboss_member_user_login() {
	echo esc_html( bboss_get_member_user_login() );
}
	/**
	 * Get the login of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @return string Member's login.
	 */
function bboss_get_member_user_login() {
	global $bboss_members_template;

	/**
	 * Filters the login of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @param string $user_login Login for the current member.
	 */
	return apply_filters( 'bp_get_member_user_login', $bboss_members_template->member->user_login );
}

/**
 * Output the email address for the current member in the loop.
 *
 * @since BuddyPress 1.2.5
 */
function bboss_member_user_email() {
	echo esc_html( bboss_get_member_user_email() );
}
	/**
	 * Get the email address of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @return string Member's email address.
	 */
function bboss_get_member_user_email() {
	global $bboss_members_template;

	/**
	 * Filters the email address of the current member in the loop.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @param string $user_email Email address for the current member.
	 */
	return apply_filters( 'bp_get_member_user_email', $bboss_members_template->member->user_email );
}

/**
 * Check whether the current member in the loop is the logged-in user.
 *
 * @since BuddyPress 1.2.5
 *
 * @return bool
 */
function bboss_member_is_loggedin_user() {
	global $bboss_members_template;

	/**
	 * Filters whether the current member in the loop is the logged-in user.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @param bool $value Whether current member in the loop is logged in.
	 */
	return apply_filters( 'bp_member_is_loggedin_user', bboss_loggedin_user_id() == $bboss_members_template->member->id ? true : false );
}

/**
 * Output a member's avatar.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_member_avatar() for description of arguments.
 *
 * @param array|string $args See {@link bboss_get_member_avatar()}.
 */
function bboss_member_avatar( $args = '' ) {

	/**
	 * Filters a members avatar.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$args` parameter.
	 *
	 * @param string       $value Formatted HTML <img> element, or raw avatar URL based on $html arg.
	 * @param array|string $args  See {@link bboss_get_member_avatar()}.
	 */
	echo wp_kses_post( apply_filters( 'bp_member_avatar', bboss_get_member_avatar( $args ), $args ) );
}
	/**
	 * Get a member's avatar.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and
	 *      return values.
	 *
	 * @param array|string $args  {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see
	 *     {@link bboss_core_fetch_avatar()}.
	 *     @type string   $alt     Default: 'Profile picture of [user name]'.
	 *     @type string   $class   Default: 'avatar'.
	 *     @type string   $type    Default: 'thumb'.
	 *     @type int|bool $width   Default: false.
	 *     @type int|bool $height  Default: false.
	 *     @type bool     $id      Currently unused.
	 *     @type bool     $no_grav Default: false.
	 * }
	 * @return string User avatar string.
	 */
function bboss_get_member_avatar( $args = '' ) {
	global $bboss_members_template;

	// Used only for the avatar alt/title. The default members query populates `fullname` from a
	// viewer-scoped value, but the alphabetical (A-Z / BP_Core_User letter) directory path sets
	// `fullname` to the RAW xprofile Full Name (class-bboss-core-user.php), which would expose a last
	// name hidden from this viewer. Resolve through the viewer-scoped bp_core_get_user_displayname()
	// so the alt never leaks a hidden name part regardless of which query populated the loop.
	$fullname = bboss_core_get_user_displayname( $bboss_members_template->member->id );

	$defaults = array(
		'type'   => 'thumb',
		'width'  => false,
		'height' => false,
		'class'  => 'avatar',
		'id'     => false,
		/* translators: %s: member full name. */
		'alt'    => sprintf( __( 'Profile photo of %s', 'buddyboss-community-social-network-groups-forums' ), $fullname ),
	);

	$r = bboss_parse_args( $args, $defaults );
	extract( $r, EXTR_SKIP );

	/**
	 * Filters a members avatar.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param string $value Formatted HTML <img> element, or raw avatar URL based on $html arg.
	 * @param array  $r     Array of parsed arguments. See {@link bboss_get_member_avatar()}.
	 */
	return apply_filters(
		'bp_get_member_avatar',
		bboss_core_fetch_avatar(
			array(
				'item_id' => $bboss_members_template->member->id,
				'type'    => $type,
				'alt'     => $alt,
				'css_id'  => $id,
				'class'   => $class,
				'width'   => $width,
				'height'  => $height,
				'email'   => $bboss_members_template->member->user_email,
			)
		),
		$r
	);
}

/**
 * Output the permalink for the current member in the loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_permalink() {
	echo esc_url( bboss_get_member_permalink() );
}
	/**
	 * Get the permalink for the current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_member_permalink() {
	global $bboss_members_template;

	/**
	 * Filters the permalink for the current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Permalink for the current member in the loop.
	 */
	return apply_filters( 'bp_get_member_permalink', bboss_core_get_user_domain( $bboss_members_template->member->id, $bboss_members_template->member->user_nicename, $bboss_members_template->member->user_login ) );
}

	/**
	 * Alias of {@link bboss_member_permalink()}.
	 *
	 * @since BuddyPress 1.2.0
	 */
function bboss_member_link() {
	echo esc_url( bboss_get_member_permalink() ); }

	/**
	 * Alias of {@link bboss_get_member_permalink()}.
	 *
	 * @since BuddyPress 1.2.0
	 */
function bboss_get_member_link() {
	return bboss_get_member_permalink(); }

/**
 * Output display name of current member in the loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_name() {

	/**
	 * Filters the display name of current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Display name for current member.
	 */
	echo esc_html( apply_filters( 'bp_member_name', bboss_get_member_name() ) );
}
	/**
	 * Get the display name of the current member in the loop.
	 *
	 * Full name is, by default, pulled from xprofile's Full Name field.
	 * When this field is empty, we try to get an alternative name from the
	 * WP users table, in the following order of preference: display_name,
	 * user_nicename, user_login.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string The user's fullname for display.
	 */
function bboss_get_member_name() {
	global $bboss_members_template;

	$member_id = 0;
	if ( isset( $bboss_members_template->member->ID ) ) {
		$member_id = (int) $bboss_members_template->member->ID;
	} elseif ( isset( $bboss_members_template->member->id ) ) {
		$member_id = (int) $bboss_members_template->member->id;
	}

	// Resolve through the canonical, viewer-scoped function rather than trusting the loop's own
	// `fullname`. Two shapes made the previous logic leak a name part the viewer may not see:
	//
	// (1) `fullname` is empty on loops that do not populate it, and the fallback chain then
	// reached for the raw `display_name` column, which always holds the member's full name.
	// (2) The redaction was a naive str_replace( ' ' . $last_name, ... ), which silently no-ops on
	// a display_name that has drifted - glued ("AnnaSmith"), punctuation-joined, casing-drifted or
	// reduced to the surname alone - and on the letter-browse directory, where BP_Core_User
	// populates `fullname` from raw xprofile data that was never viewer-filtered.
	//
	// bp_core_get_user_displayname() handles every one of those and is the same function
	// bp_get_member_avatar() below uses for the avatar alt text.
	$full_name = $member_id ? bboss_core_get_user_displayname( $member_id ) : '';

	if ( ! is_string( $full_name ) || '' === trim( $full_name ) ) {
		// No resolvable member (a loop that carries no ID, or a deleted user): fall back to the
		// loop's own non-name identifiers, never to display_name, which is the raw full name.
		$full_name = '';
		foreach ( array( 'user_nicename', 'user_login' ) as $source ) {
			if ( ! empty( $bboss_members_template->member->{$source} ) ) {
				$full_name = $bboss_members_template->member->{$source};
				break;
			}
		}
	}

	/**
	 * Filters the display name of current member in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyBoss 3.5.0 The value is now resolved for the current viewer, so it already
	 *                              has the name parts this viewer may not see removed. A callback
	 *                              that rebuilds it from the member's stored fields undoes that.
	 *
	 * @param string $fullname Display name for current member.
	 */
	return apply_filters( 'bp_get_member_name', trim( $full_name ) );
}
	add_filter( 'bp_get_member_name', 'wp_filter_kses' );
	add_filter( 'bp_get_member_name', 'stripslashes' );
	add_filter( 'bp_get_member_name', 'strip_tags' );
	add_filter( 'bp_get_member_name', 'esc_html' );

/**
 * Output the current member's last active time.
 *
 * @since BuddyPress 1.2.0
 *
 * @param array $args {@see bboss_get_member_last_active()}.
 */
function bboss_member_last_active( $args = array() ) {
	echo esc_html( bboss_get_member_last_active( $args ) );
}
	/**
	 * Return the current member's last active time.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.7.0 Added 'relative' as a parameter to $args.
	 *
	 * @param array $args {
	 *     Array of optional arguments.
	 *     @type mixed $active_format If true, formatted "active 5 minutes ago". If false, formatted "5 minutes
	 *                                ago". If string, should be sprintf'able like 'last seen %s ago'.
	 *     @type bool  $relative      If true, will return relative time "5 minutes ago". If false, will return
	 *                                date from database. Default: true.
	 * }
	 * @return string
	 */
function bboss_get_member_last_active( $args = array() ) {
	global $bboss_members_template;

	// Parse the activity format.
	$r = bboss_parse_args(
		$args,
		array(
			'active_format' => true,
			'relative'      => true,
		)
	);

	// Backwards compatibility for anyone forcing a 'true' active_format.
	if ( true === $r['active_format'] ) {
		/* translators: %s: human-readable time-since string (e.g. "5 minutes"). */
		$r['active_format'] = __( 'active %s', 'buddyboss-community-social-network-groups-forums' );
	}

	// Member has logged in at least one time.
	if ( isset( $bboss_members_template->member->last_activity ) ) {
		// We do not want relative time, so return now.
		// @todo Should the 'bp_member_last_active' filter be applied here?
		if ( ! $r['relative'] ) {
			return esc_attr( $bboss_members_template->member->last_activity );
		}

		// Backwards compatibility for pre 1.5 'ago' strings.
		$last_activity = ! empty( $r['active_format'] )
			? bboss_core_get_last_activity( $bboss_members_template->member->last_activity, $r['active_format'] )
			: bboss_core_time_since( $bboss_members_template->member->last_activity );

		// Member has never logged in or been active.
	} else {
		$last_activity = __( 'Never active', 'buddyboss-community-social-network-groups-forums' );
	}

	/**
	 * Filters the current members last active time.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $last_activity Formatted time since last activity.
	 * @param array  $r             Array of parsed arguments for query.
	 */
	return apply_filters( 'bp_member_last_active', $last_activity, $r );
}

/**
 * Output a piece of user profile data.
 *
 * @since BuddyPress 1.2.0
 *
 * @see bboss_get_member_profile_data() for a description of params.
 *
 * @param array|string $args See {@link bboss_get_member_profile_data()}.
 */
function bboss_member_profile_data( $args = '' ) {
	echo wp_kses_post( bboss_get_member_profile_data( $args ) );
}
	/**
	 * Get a piece of user profile data.
	 *
	 * When used in a bboss_has_members() loop, this function will attempt
	 * to fetch profile data cached in the template global. It is also safe
	 * to use outside of the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array|string $args {
	 *     Array of config parameters.
	 *     @type string $field   Name of the profile field.
	 *     @type int    $user_id ID of the user whose data is being fetched.
	 *                           Defaults to the current member in the loop, or if not
	 *                           present, to the currently displayed user.
	 * }
	 * @return string|bool Profile data if found, otherwise false.
	 */
function bboss_get_member_profile_data( $args = '' ) {
	global $bboss_members_template;

	if ( ! bboss_is_active( 'xprofile' ) ) {
		return false;
	}

	// Declare local variables.
	$data = false;

	// Guess at default $user_id.
	$default_user_id = 0;
	if ( ! empty( $bboss_members_template->member->id ) ) {
		$default_user_id = $bboss_members_template->member->id;
	} elseif ( bboss_displayed_user_id() ) {
		$default_user_id = bboss_displayed_user_id();
	}

	$defaults = array(
		'field'   => false,
		'user_id' => $default_user_id,
	);

	$r = bboss_parse_args( $args, $defaults );

	// If we're in a members loop, get the data from the global.
	if ( ! empty( $bboss_members_template->member->profile_data ) ) {
		$profile_data = $bboss_members_template->member->profile_data;
	}

	// Otherwise query for the data.
	if ( empty( $profile_data ) && method_exists( 'BBoss_XProfile_ProfileData', 'get_all_for_user' ) ) {
		$profile_data = BBoss_XProfile_ProfileData::get_all_for_user( $r['user_id'] );
	}

	// If we're in the members loop, but the profile data has not
	// been loaded into the global, cache it there for later use.
	if ( ! empty( $bboss_members_template->member ) && empty( $bboss_members_template->member->profile_data ) ) {
		$bboss_members_template->member->profile_data = $profile_data;
	}

	// Get the data for the specific field requested.
	if ( ! empty( $profile_data ) && ! empty( $profile_data[ $r['field'] ]['field_type'] ) && ! empty( $profile_data[ $r['field'] ]['field_data'] ) ) {
		$data = bboss_xprofile_format_profile_field( $profile_data[ $r['field'] ]['field_type'], $profile_data[ $r['field'] ]['field_data'] );
	}

	/**
	 * Filters resulting piece of member profile data.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param string|bool $data Profile data if found, otherwise false.
	 * @param array       $r    Array of parsed arguments.
	 */
	$data = apply_filters( 'bp_get_member_profile_data', $data, $r );

	/**
	 * Filters the resulting piece of member profile data by field type.
	 *
	 * This is a dynamic filter based on field type of the current field requested.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string|bool $data Profile data if found, otherwise false.
	 * @param array       $r    Array of parsed arguments.
	 */
	if ( ! empty( $profile_data[ $r['field'] ]['field_type'] ) ) {
		$data = apply_filters( 'bp_get_member_profile_data_' . $profile_data[ $r['field'] ]['field_type'], $data, $r );
	}

	return $data;
}

/**
 * Output the 'registered [x days ago]' string for the current member.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 2.7.0 Added $args as a parameter.
 *
 * @param array $args Optional. {@see bboss_get_member_registered()}
 */
function bboss_member_registered( $args = array() ) {
	echo bboss_get_member_registered( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_get_member_registered() escapes its return value with esc_attr().
}
	/**
	 * Get the 'registered [x days ago]' string for the current member.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.7.0 Added $args as a parameter.
	 *
	 * @param array $args {
	 *     Array of optional parameters.
	 *
	 *     @type bool $relative Optional. If true, returns relative registered date. eg. registered 5 months ago.
	 *                          If false, returns registered date value from database.
	 * }
	 *
	 * @return string
	 */
function bboss_get_member_registered( $args = array() ) {
	global $bboss_members_template;

	$r = bboss_parse_args(
		$args,
		array(
			'relative' => true,
		)
	);

	// We do not want relative time, so return now.
	// @todo Should the 'bp_member_registered' filter be applied here?
	if ( ! $r['relative'] ) {
		return esc_attr( $bboss_members_template->member->user_registered );
	}

	/* translators: %s: human-readable time-since string (e.g. "5 minutes"). */
	$registered = esc_attr( bboss_core_get_last_activity( $bboss_members_template->member->user_registered, _x( 'registered %s', 'Records the timestamp that the user registered into the activity feed', 'buddyboss-community-social-network-groups-forums' ) ) );

	/**
	 * Filters the 'registered [x days ago]' string for the current member.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $registered The 'registered [x days ago]' string.
	 */
	return apply_filters( 'bp_member_registered', $registered );
}

/**
 * Output a random piece of profile data for the current member in the loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_random_profile_data() {
	global $bboss_members_template;

	if ( bboss_is_active( 'xprofile' ) ) { ?>
		<?php $random_data = bboss_xprofile_get_random_profile_data( $bboss_members_template->member->id, true ); ?>
			<strong><?php echo wp_filter_kses( $random_data[0]->name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_filter_kses() sanitizes the value. ?></strong>
			<?php echo wp_filter_kses( $random_data[0]->value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_filter_kses() sanitizes the value. ?>
		<?php
	}
}

/**
 * Output hidden input for preserving member search params on form submit.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_member_hidden_fields() {
	$query_arg = bboss_core_get_component_search_query_arg( 'members' );

	if ( isset( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
	}

	if ( isset( $_REQUEST['letter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
		echo '<input type="hidden" id="selected_letter" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['letter'] ) ) ) . '" name="selected_letter" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
	}

	if ( isset( $_REQUEST['members_search'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['members_search'] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only repeats the search parameters in hidden fields.
	}
}

/**
 * Output the Members directory search form.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_directory_members_search_form() {

	$query_arg = bboss_core_get_component_search_query_arg( 'members' );

	if ( ! empty( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; members search term.
		$search_value = stripslashes( bboss_sanitize_posted_content( $_REQUEST[ $query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; unslashed with stripslashes() and escaped with esc_attr() below.
	} else {
		$search_value = bboss_get_search_default_text( 'members' );
	}

	$search_form_html = '<form action="" method="get" id="search-members-form">
		<label for="members_search"><input type="text" name="' . esc_attr( $query_arg ) . '" id="members_search" placeholder="' . esc_attr( $search_value ) . '" /></label>
		<input type="submit" id="members_search_submit" name="members_search_submit" value="' . __( 'Search', 'buddyboss-community-social-network-groups-forums' ) . '" />
	</form>';

	/**
	 * Filters the Members component search form.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $search_form_html HTML markup for the member search form.
	 */
	echo wp_kses_post( apply_filters( 'bp_directory_members_search_form', $search_form_html ) );
}

/**
 * Output the total member count.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_total_site_member_count() {
	echo esc_html( bboss_get_total_site_member_count() );
}
	/**
	 * Get the total site member count.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return int
	 */
function bboss_get_total_site_member_count() {

	/**
	 * Filters the total site member count.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $value Number-formatted total site member count.
	 */
	return apply_filters( 'bp_get_total_site_member_count', bboss_core_number_format( bboss_core_get_total_member_count() ) );
}

/** Navigation and other misc template tags ***********************************/

/**
 * Render the navigation markup for the logged-in user.
 *
 * Each component adds to this navigation array within its own
 * [component_name]setup_nav() function.
 *
 * This navigation array is the top level navigation, so it contains items such as:
 *      [Blog, Profile, Messages, Groups, Connections] ...
 *
 * The function will also analyze the current component the user is in, to
 * determine whether or not to highlight a particular nav item.
 *
 * @since BuddyPress 1.1.0
 *
 * @todo Move to a back-compat file?
 * @deprecated Does not seem to be called anywhere in BP core.
 */
function bboss_get_loggedin_user_nav() {
	$bp = bboss();

	// Loop through each navigation item.
	foreach ( (array) $bp->members->nav->get_primary() as $nav_item ) {

		$selected = '';

		// If the current component matches the nav item id, then add a highlight CSS class.
		if ( ! bboss_is_directory() && ! empty( $bp->active_components[ bboss_current_component() ] ) && $bp->active_components[ bboss_current_component() ] == $nav_item->css_id ) {
			$selected = ' class="current selected"';
		}

		// If we are viewing another person (current_userid does not equal
		// loggedin_user->id then check to see if the two users are friends.
		// if they are, add a highlight CSS class to the friends nav item
		// if it exists.
		if ( ! bboss_is_my_profile() && bboss_displayed_user_id() ) {
			$selected = '';

			if ( bboss_is_active( 'friends' ) ) {
				if ( $nav_item->css_id == $bp->friends->id ) {
					if ( bboss_friends_check_friendship( bboss_loggedin_user_id(), bboss_displayed_user_id() ) ) {
						$selected = ' class="current selected"';
					}
				}
			}
		}

		// Echo out the final list item.
		echo wp_kses_post( apply_filters_ref_array( 'bp_get_loggedin_user_nav_' . $nav_item->css_id, array( '<li id="li-nav-' . $nav_item->css_id . '" ' . $selected . '><a id="my-' . $nav_item->css_id . '" href="' . $nav_item->link . '">' . $nav_item->name . '</a></li>', &$nav_item ) ) );
	}

	// Always add a log out list item to the end of the navigation.
	$logout_link = '<li><a id="wp-logout" href="' . wp_logout_url( bboss_get_root_domain() ) . '">' . __( 'Log Out', 'buddyboss-community-social-network-groups-forums' ) . '</a></li>';

	echo wp_kses_post( apply_filters( 'bp_logout_nav_link', $logout_link ) );
}

/**
 * Output the contents of the current user's home page.
 *
 * @since BuddyPress 2.6.0
 */
function bboss_displayed_user_front_template_part() {
	$located = bboss_displayed_user_get_front_template();

	if ( false !== $located ) {
		$slug = str_replace( '.php', '', $located );
		$name = null;

		/**
		 * Let plugins adding an action to bp_get_template_part get it from here
		 *
		 * @param string $slug Template part slug requested.
		 * @param string $name Template part name requested.
		 */
		do_action( 'get_template_part_' . $slug, $slug, $name );

		load_template( $located, true );
	}

	return $located;
}

/**
 * Locate a custom user front template if it exists.
 *
 * @since BuddyPress 2.6.0
 *
 * @param  object|null $displayed_user Optional. Falls back to current user if not passed.
 * @return string|bool                 Path to front template on success; boolean false on failure.
 */
function bboss_displayed_user_get_front_template( $displayed_user = null ) {
	if ( ! is_object( $displayed_user ) || empty( $displayed_user->id ) ) {
		$displayed_user = bboss_get_displayed_user();
	}

	if ( ! isset( $displayed_user->id ) ) {
		return false;
	}

	if ( isset( $displayed_user->front_template ) ) {
		return $displayed_user->front_template;
	}

	// Init the hierarchy
	$template_names = array(
		'members/single/front-id-' . (int) $displayed_user->id . '.php',
		'members/single/front-nicename-' . sanitize_file_name( $displayed_user->userdata->user_nicename ) . '.php',
	);

	/**
	 * Check for profile types and add it to the hierarchy
	 *
	 * Make sure to register your member
	 * type using the hook 'bp_register_member_types'
	 */
	if ( bboss_get_member_types() ) {
		$displayed_user_member_type = bboss_get_member_type( $displayed_user->id );
		if ( ! $displayed_user_member_type ) {
			$displayed_user_member_type = 'none';
		}

		$template_names[] = 'members/single/front-member-type-' . sanitize_file_name( $displayed_user_member_type ) . '.php';
	}

	// Add The generic template to the end of the hierarchy
	$template_names[] = 'members/single/front.php';

	/**
	 * Filters the hierarchy of user front templates corresponding to a specific user.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param array  $template_names Array of template paths.
	 */
	return bboss_locate_template( apply_filters( 'bp_displayed_user_get_front_template', $template_names ), false, true );
}

/**
 * Check if the displayed user has a custom front template.
 *
 * @since BuddyPress 2.6.0
 */
function bboss_displayed_user_has_front_template() {
	$displayed_user = bboss_get_displayed_user();

	return ! empty( $displayed_user->front_template );
}

/**
 * Render the navigation markup for the displayed user.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_get_displayed_user_nav() {
	$bp = bboss();

	foreach ( $bp->members->nav->get_primary() as $user_nav_item ) {
		if ( empty( $user_nav_item->show_for_displayed_user ) && ! bboss_is_my_profile() ) {
			continue;
		}

		$selected = '';
		if ( bboss_is_current_component( $user_nav_item->slug ) ) {
			$selected = ' class="current selected"';
		}

		if ( bboss_loggedin_user_domain() ) {
			$link = str_replace( bboss_loggedin_user_domain(), bboss_displayed_user_domain(), $user_nav_item->link );
		} else {
			$link = trailingslashit( bboss_displayed_user_domain() . $user_nav_item->link );
		}

		/**
		 * Filters the navigation markup for the displayed user.
		 *
		 * This is a dynamic filter that is dependent on the navigation tab component being rendered.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $value         Markup for the tab list item including link.
		 * @param array  $user_nav_item Array holding parts used to construct tab list item.
		 *                              Passed by reference.
		 */
		echo wp_kses_post( apply_filters_ref_array( 'bp_get_displayed_user_nav_' . $user_nav_item->css_id, array( '<li id="' . $user_nav_item->css_id . '-personal-li" ' . $selected . '><a id="user-' . $user_nav_item->css_id . '" href="' . $link . '">' . $user_nav_item->name . '</a></li>', &$user_nav_item ) ) );
	}
}

/** cover photo ***************************************************************/

/**
 * Should we use the cover photo header
 *
 * @since BuddyPress 2.4.0
 *
 * @return bool True if the displayed user has a cover photo,
 *              False otherwise
 */
function bboss_displayed_user_use_cover_image_header() {
	return (bool) bboss_is_active( 'xprofile', 'cover_image' ) && ! bboss_disable_cover_image_uploads() && bboss_attachments_is_wp_version_supported();
}

/** Avatars *******************************************************************/

/**
 * Output the logged-in user's avatar.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_get_loggedin_user_avatar() for a description of params.
 *
 * @param array|string $args {@see bboss_get_loggedin_user_avatar()}.
 */
function bboss_loggedin_user_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_loggedin_user_avatar( $args ) );
}
	/**
	 * Get the logged-in user's avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and
	 *      return values.
	 *
	 * @param array|string $args  {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see
	 *     {@link bboss_core_fetch_avatar()}.
	 *     @type string   $alt    Default: 'Profile picture of [user name]'.
	 *     @type bool     $html   Default: true.
	 *     @type string   $type   Default: 'thumb'.
	 *     @type int|bool $width  Default: false.
	 *     @type int|bool $height Default: false.
	 * }
	 * @return string User avatar string.
	 */
function bboss_get_loggedin_user_avatar( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'item_id' => bboss_loggedin_user_id(),
			'type'    => 'thumb',
			'width'   => false,
			'height'  => false,
			'html'    => true,
			/* translators: %s: logged-in user full name. */
			'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss-community-social-network-groups-forums' ), bboss_get_loggedin_user_fullname() ),
		)
	);

	/**
	 * Filters the logged in user's avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value User avatar string.
	 * @param array  $r     Array of parsed arguments.
	 * @param array  $args  Array of initial arguments.
	 */
	return apply_filters( 'bp_get_loggedin_user_avatar', bboss_core_fetch_avatar( $r ), $r, $args );
}

/**
 * Output the displayed user's avatar.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_get_displayed_user_avatar() for a description of params.
 *
 * @param array|string $args {@see bboss_get_displayed_user_avatar()}.
 */
function bboss_displayed_user_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_displayed_user_avatar( $args ) );
}
	/**
	 * Get the displayed user's avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and
	 *      return values.
	 *
	 * @param array|string $args  {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see
	 *     {@link bboss_core_fetch_avatar()}.
	 *     @type string   $alt    Default: 'Profile picture of [user name]'.
	 *     @type bool     $html   Default: true.
	 *     @type string   $type   Default: 'thumb'.
	 *     @type int|bool $width  Default: false.
	 *     @type int|bool $height Default: false.
	 * }
	 * @return string User avatar string.
	 */
function bboss_get_displayed_user_avatar( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'item_id' => bboss_displayed_user_id(),
			'type'    => 'thumb',
			'width'   => false,
			'height'  => false,
			'html'    => true,
			/* translators: %s: displayed user full name. */
			'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss-community-social-network-groups-forums' ), bboss_get_displayed_user_fullname() ),
		)
	);

	/**
	 * Filters the displayed user's avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value User avatar string.
	 * @param array  $r     Array of parsed arguments.
	 * @param array  $args  Array of initial arguments.
	 */
	return apply_filters( 'bp_get_displayed_user_avatar', bboss_core_fetch_avatar( $r ), $r, $args );
}

/**
 * Output the email address of the displayed user.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_displayed_user_email() {
	echo bboss_get_displayed_user_email(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_get_displayed_user_email() self-escapes its return value.
}
	/**
	 * Get the email address of the displayed user.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_displayed_user_email() {
	$bp = bboss();

	// If displayed user exists, return email address.
	if ( isset( $bp->displayed_user->userdata->user_email ) ) {
		$retval = $bp->displayed_user->userdata->user_email;
	} else {
		$retval = '';
	}

	/**
	 * Filters the email address of the displayed user.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $retval Email address for displayed user.
	 */
	return apply_filters( 'bp_get_displayed_user_email', esc_attr( $retval ) );
}

/**
 * Output the "active [x days ago]" string for a user.
 *
 * @since BuddyPress 1.0.0
 *
 * @see bboss_get_last_activity() for a description of parameters.
 *
 * @param int $user_id See {@link bboss_get_last_activity()}.
 */
function bboss_last_activity( $user_id = 0 ) {

	/**
	 * Filters the 'active [x days ago]' string for a user.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Formatted 'active [x days ago]' string.
	 */
	echo esc_html( apply_filters( 'bp_last_activity', bboss_get_last_activity( $user_id ) ) );
}
	/**
	 * Get the "active [x days ago]" string for a user.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $user_id ID of the user. Default: displayed user ID.
	 * @return string
	 */
function bboss_get_last_activity( $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	$last_activity = bboss_core_get_last_activity(
		bboss_get_user_last_activity( $user_id ),
		/* translators: %s: The last activity human-readable date. */
		esc_html__( 'Active %s', 'buddyboss-community-social-network-groups-forums' )
	);

	/**
	 * Filters the 'active [x days ago]' string for a user.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.6.0 Added the `$user_id` parameter.
	 *
	 * @param string $value   Formatted 'active [x days ago]' string.
	 * @param int    $user_id ID of the user.
	 */
	return apply_filters( 'bp_get_last_activity', $last_activity, $user_id );
}

/**
 * Output the calculated first name of the displayed or logged-in user.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_user_firstname() {
	echo esc_html( bboss_get_user_firstname() );
}
	/**
	 * Output the first name of a user.
	 *
	 * Simply takes all the characters before the first space in a name.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string|bool $name Full name to use when generating first name.
	 *                          Defaults to displayed user's first name, or to
	 *                          logged-in user's first name if it's unavailable.
	 * @return string
	 */
function bboss_get_user_firstname( $name = false ) {

	// Try to get displayed user.
	if ( empty( $name ) ) {
		$name = bboss_get_displayed_user_fullname();
	}

	// Fall back on logged in user.
	if ( empty( $name ) ) {
		$name = bboss_get_loggedin_user_fullname();
	}

	$fullname = (array) explode( ' ', $name );

	/**
	 * Filters the first name of a user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value    First name of user.
	 * @param string $fullname Full name of user.
	 */
	return apply_filters( 'bp_get_user_firstname', $fullname[0], $fullname );
}

/**
 * Output the link for the logged-in user's profile.
 *
 * @since BuddyPress 1.2.4
 */
function bboss_loggedin_user_link() {
	echo esc_url( bboss_get_loggedin_user_link() );
}
	/**
	 * Get the link for the logged-in user's profile.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_loggedin_user_link() {

	/**
	 * Filters the link for the logged-in user's profile.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param string $value Link for the logged-in user's profile.
	 */
	return apply_filters( 'bp_get_loggedin_user_link', bboss_loggedin_user_domain() );
}

/**
 * Output the link for the displayed user's profile.
 *
 * @since BuddyPress 1.2.4
 */
function bboss_displayed_user_link() {
	echo esc_url( bboss_get_displayed_user_link() );
}
	/**
	 * Get the link for the displayed user's profile.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_displayed_user_link() {

	/**
	 * Filters the link for the displayed user's profile.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param string $value Link for the displayed user's profile.
	 */
	return apply_filters( 'bp_get_displayed_user_link', bboss_displayed_user_domain() );
}

	/**
	 * Alias of {@link bboss_displayed_user_domain()}.
	 *
	 * @deprecated
	 */
function bboss_user_link() {
	bboss_displayed_user_domain(); }

/**
 * Alias of {@link bboss_displayed_user_id()}.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_current_user_id() {
	return bboss_displayed_user_id(); }

/**
 * Generate the link for the displayed user's profile.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string
 */
function bboss_displayed_user_domain() {
	$bp = bboss();

	/**
	 * Filters the generated link for the displayed user's profile.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Generated link for the displayed user's profile.
	 */
	return apply_filters( 'bp_displayed_user_domain', isset( $bp->displayed_user->domain ) ? $bp->displayed_user->domain : '' );
}

/**
 * Generate the link for the logged-in user's profile.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string
 */
function bboss_loggedin_user_domain() {
	$bp = bboss();

	/**
	 * Filters the generated link for the logged-in user's profile.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Generated link for the logged-in user's profile.
	 */
	return apply_filters( 'bp_loggedin_user_domain', isset( $bp->loggedin_user->domain ) ? $bp->loggedin_user->domain : '' );
}

/**
 * Output the displayed user's display name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_displayed_user_fullname() {
	echo esc_html( bboss_get_displayed_user_fullname() );
}
	/**
	 * Get the displayed user's display name.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_displayed_user_fullname() {
	$bp = bboss();

	/**
	 * Filters the displayed user's display name.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Displayed user's display name.
	 */
	return apply_filters( 'bp_displayed_user_fullname', isset( $bp->displayed_user->fullname ) ? $bp->displayed_user->fullname : '' );
}

	/**
	 * Alias of {@link bboss_get_displayed_user_fullname()}.
	 *
	 * @since BuddyPress 1.0.0
	 */
function bboss_user_fullname() {
	echo esc_html( bboss_get_displayed_user_fullname() ); }


/**
 * Output the logged-in user's display name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_loggedin_user_fullname() {
	echo bboss_get_loggedin_user_fullname(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_get_loggedin_user_fullname() self-escapes its return value.
}
	/**
	 * Get the logged-in user's display name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_loggedin_user_fullname() {
	$bp = bboss();

	/**
	 * Filters the logged-in user's display name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Logged-in user's display name.
	 */
	return apply_filters( 'bp_get_loggedin_user_fullname', isset( $bp->loggedin_user->fullname ) ? $bp->loggedin_user->fullname : '' );
}

/**
 * Output the username of the displayed user.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_displayed_user_username() {
	echo esc_html( bboss_get_displayed_user_username() );
}
	/**
	 * Get the username of the displayed user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_displayed_user_username() {
	$bp = bboss();

	if ( bboss_displayed_user_id() ) {
		$username = bboss_core_get_username( bboss_displayed_user_id(), $bp->displayed_user->userdata->user_nicename, $bp->displayed_user->userdata->user_login );
	} else {
		$username = '';
	}

	/**
	 * Filters the username of the displayed user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $username Username of the displayed user.
	 */
	return apply_filters( 'bp_get_displayed_user_username', $username );
}

/**
 * Output the username of the logged-in user.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_loggedin_user_username() {
	echo esc_html( bboss_get_loggedin_user_username() );
}
	/**
	 * Get the username of the logged-in user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_loggedin_user_username() {
	$bp = bboss();

	if ( bboss_loggedin_user_id() ) {
		$username = bboss_core_get_username( bboss_loggedin_user_id(), $bp->loggedin_user->userdata->user_nicename, $bp->loggedin_user->userdata->user_login );
	} else {
		$username = '';
	}

	/**
	 * Filters the username of the logged-in user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $username Username of the logged-in user.
	 */
	return apply_filters( 'bp_get_loggedin_user_username', $username );
}

/**
 * Echo the current profile type message.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_current_member_type_message() {
	echo wp_kses_post( bboss_get_current_member_type_message() );
}
	/**
	 * Generate the current profile type message.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @return string
	 */
function bboss_get_current_member_type_message() {
	$type_object = bboss_get_member_type_object( bboss_get_current_member_type() );

	/* translators: %s: member type label. */
	$message = sprintf( __( 'Viewing all members who are %s', 'buddyboss-community-social-network-groups-forums' ), '<strong>' . $type_object->labels['name'] . '</strong>' );

	/**
	 * Filters the current profile type message.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param string $message Message to filter.
	 */
	return apply_filters( 'bp_get_current_member_type_message', $message );
}

/** Signup Form ***************************************************************/

/**
 * Do we have a working custom sign up page?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if page and template exist, false if not.
 */
function bboss_has_custom_signup_page() {
	static $has_page = false;

	if ( empty( $has_page ) ) {
		$has_page = bboss_get_signup_slug() && bboss_locate_template( array( 'registration/register.php', 'members/register.php', 'register.php' ), false );
	}

	return (bool) $has_page;
}

/**
 * Output the URL to the signup page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_signup_page() {
	echo esc_url( bboss_get_signup_page() );
}
	/**
	 * Get the URL to the signup page.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_signup_page() {
	if ( bboss_has_custom_signup_page() && ! bboss_allow_custom_registration() ) {
		$page = trailingslashit( bboss_get_root_domain() . '/' . bboss_get_signup_slug() );
	} elseif ( bboss_has_custom_signup_page() && bboss_allow_custom_registration() && '' === bboss_custom_register_page_url() ) {
		$page = trailingslashit( bboss_get_root_domain() . '/' . bboss_get_signup_slug() );
	} elseif ( bboss_allow_custom_registration() && '' !== bboss_custom_register_page_url() ) {
		$page = bboss_custom_register_page_url();
	} else {
		$page = bboss_get_root_domain() . '/wp-signup.php';

		// wp-signup.php is a WordPress file: when WordPress is installed in its own directory it is under the site URL, not the home URL.
		if ( untrailingslashit( get_home_url( bboss_get_root_blog_id() ) ) !== untrailingslashit( get_site_url( bboss_get_root_blog_id() ) ) ) {
			$page = get_site_url( bboss_get_root_blog_id(), 'wp-signup.php', 'login' );
		}
	}

	/**
	 * Filters the URL to the signup page.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $page URL to the signup page.
	 */
	return apply_filters( 'bp_get_signup_page', $page );
}

/**
 * Do we have a working custom activation page?
 *
 * @since BuddyPress 1.5.0
 *
 * @return boolean True if page and template exist, false if not.
 */
function bboss_has_custom_activation_page() {
	static $has_page = false;

	if ( empty( $has_page ) ) {
		$has_page = bboss_get_activate_slug() && bboss_locate_template( array( 'registration/activate.php', 'members/activate.php', 'activate.php' ), false );
	}

	return (bool) $has_page;
}

/**
 * Output the URL of the activation page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_activation_page() {
	echo esc_url( bboss_get_activation_page() );
}
	/**
	 * Get the URL of the activation page.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_activation_page() {
	if ( bboss_has_custom_activation_page() ) {
		$page = trailingslashit( bboss_get_root_domain() . '/' . bboss_get_activate_slug() );
	} else {
		$page = trailingslashit( bboss_get_root_domain() ) . 'wp-activate.php';

		// wp-activate.php is a WordPress file: when WordPress is installed in its own directory it is under the site URL, not the home URL.
		if ( untrailingslashit( get_home_url( bboss_get_root_blog_id() ) ) !== untrailingslashit( get_site_url( bboss_get_root_blog_id() ) ) ) {
			$page = get_site_url( bboss_get_root_blog_id(), 'wp-activate.php', 'login' );
		}
	}

	/**
	 * Filters the URL of the activation page.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $page URL to the activation page.
	 */
	return apply_filters( 'bp_get_activation_page', $page );
}

/**
 * Get the activation key from the current request URL.
 *
 * @since BuddyPress 3.0.0
 *
 * @return string
 */
function bboss_get_current_activation_key() {
	$key = '';

	if ( bboss_is_current_component( 'activate' ) ) {
		if ( isset( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only reads the activation key from the URL.
			$key = sanitize_text_field( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only reads the activation key from the URL.
		} else {
			$key = bboss_current_action();
		}
	}

	/**
	 * Filters the activation key from the current request URL.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param string $key Activation key.
	 */
	return apply_filters( 'bp_get_current_activation_key', $key );
}

/**
 * Output the username submitted during signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_username_value() {
	echo esc_attr( bboss_get_signup_username_value() );
}
	/**
	 * Get the username submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @todo This should be properly escaped.
	 *
	 * @return string
	 */
function bboss_get_signup_username_value() {
	$value = '';

	// grab the nickname field first
	$nickname_field = 'field_' . bboss_xprofile_nickname_field_id();
	if ( isset( $_POST[ $nickname_field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = bboss_sanitize_posted_content( $_POST[ $nickname_field ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}
	// fallback to grab the username
	elseif ( isset( $_POST['signup_username'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = bboss_sanitize_posted_content( $_POST['signup_username'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the username submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Username submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_username_value', $value );
}

/**
 * Output the user email address submitted during signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_email_value() {
	echo esc_attr( bboss_get_signup_email_value() );
}
	/**
	 * Get the email address submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @todo This should be properly escaped.
	 *
	 * @return string
	 */
function bboss_get_signup_email_value() {
	$value = '';
	if ( isset( $_POST['signup_email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = bboss_sanitize_posted_content( $_POST['signup_email'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the wp_filter_kses, stripslashes and sanitize_email filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the email address submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Email address submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_email_value', $value );
}

/**
 * Output the 'signup_with_blog' value submitted during signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_with_blog_value() {
	echo esc_attr( bboss_get_signup_with_blog_value() );
}
	/**
	 * Get the 'signup_with_blog' value submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_signup_with_blog_value() {
	$value = '';
	if ( isset( $_POST['signup_with_blog'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = sanitize_text_field( $_POST['signup_with_blog'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the 'signup_with_blog' value submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value 'signup_with_blog' value submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_with_blog_value', $value );
}

/**
 * Output the 'signup_blog_url' value submitted at signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_blog_url_value() {
	echo esc_attr( bboss_get_signup_blog_url_value() );
}
	/**
	 * Get the 'signup_blog_url' value submitted at signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @todo Should be properly escaped.
	 *
	 * @return string
	 */
function bboss_get_signup_blog_url_value() {
	$value = '';
	if ( isset( $_POST['signup_blog_url'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = bboss_sanitize_posted_content( $_POST['signup_blog_url'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the 'signup_blog_url' value submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value 'signup_blog_url' value submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_blog_url_value', $value );
}

/**
 * Output the base URL for subdomain installations of WordPress Multisite.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_signup_subdomain_base() {
	echo esc_attr( bboss_signup_get_subdomain_base() );
}
	/**
	 * Return the base URL for subdomain installations of WordPress Multisite.
	 *
	 * Replaces bboss_blogs_get_subdomain_base()
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @return string The base URL - eg, 'example.com' for site_url() example.com or www.example.com.
	 */
function bboss_signup_get_subdomain_base() {
	global $current_site;

	// In case plugins are still using this filter.
	$subdomain_base = apply_filters( 'bp_blogs_subdomain_base', preg_replace( '|^www\.|', '', $current_site->domain ) . $current_site->path );

	/**
	 * Filters the base URL for subdomain installations of WordPress Multisite.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $subdomain_base The base URL - eg, 'example.com' for
	 *                               site_url() example.com or www.example.com.
	 */
	return apply_filters( 'bp_signup_subdomain_base', $subdomain_base );
}

/**
 * Output the 'signup_blog_titl' value submitted at signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_blog_title_value() {
	echo esc_attr( bboss_get_signup_blog_title_value() );
}
	/**
	 * Get the 'signup_blog_title' value submitted at signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @todo Should be properly escaped.
	 *
	 * @return string
	 */
function bboss_get_signup_blog_title_value() {
	$value = '';
	if ( isset( $_POST['signup_blog_title'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = bboss_sanitize_posted_content( $_POST['signup_blog_title'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the 'signup_blog_title' value submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value 'signup_blog_title' value submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_blog_title_value', $value );
}

/**
 * Output the 'signup_blog_privacy' value submitted at signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_blog_privacy_value() {
	echo esc_attr( bboss_get_signup_blog_privacy_value() );
}
	/**
	 * Get the 'signup_blog_privacy' value submitted at signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @todo Should be properly escaped.
	 *
	 * @return string
	 */
function bboss_get_signup_blog_privacy_value() {
	$value = '';
	if ( isset( $_POST['signup_blog_privacy'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = sanitize_text_field( $_POST['signup_blog_privacy'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	/**
	 * Filters the 'signup_blog_privacy' value submitted during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value 'signup_blog_privacy' value submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_blog_privacy_value', $value );
}

/**
 * Output the avatar dir used during signup.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_signup_avatar_dir_value() {
	echo esc_attr( bboss_get_signup_avatar_dir_value() );
}
	/**
	 * Get the avatar dir used during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_signup_avatar_dir_value() {
	$bp = bboss();

	// Check if signup_avatar_dir is passed.
	if ( ! empty( $_POST['signup_avatar_dir'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$signup_avatar_dir = bboss_sanitize_posted_content( $_POST['signup_avatar_dir'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup(); sanitised by the esc_html, wp_filter_kses and stripslashes filters added in bp_members_signup_sanitization().
	}

	// If not, check if global is set.
	elseif ( ! empty( $bp->signup->avatar_dir ) ) {
		$signup_avatar_dir = $bp->signup->avatar_dir;
	}

	// If not, set false.
	else {
		$signup_avatar_dir = false;
	}

	/**
	 * Filters the avatar dir used during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string|bool $signup_avatar_dir Avatar dir used during signup or false.
	 */
	return apply_filters( 'bp_get_signup_avatar_dir_value', $signup_avatar_dir );
}

/**
 * Output the current signup step.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_current_signup_step() {
	echo esc_html( bboss_get_current_signup_step() );
}
	/**
	 * Get the current signup step.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_current_signup_step() {
	return bboss()->signup->step;
}

/**
 * Output the user avatar during signup.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_get_signup_avatar() for description of arguments.
 *
 * @param array|string $args See {@link bp_get_signup_avatar(}.
 */
function bboss_signup_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_signup_avatar( $args ) );
}
	/**
	 * Get the user avatar during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @see bboss_core_fetch_avatar() for description of arguments.
	 *
	 * @param array|string $args {
	 *     Array of optional arguments.
	 *     @type int    $size  Height/weight in pixels. Default: value of
	 *                         bboss_core_avatar_full_width().
	 *     @type string $class CSS class. Default: 'avatar'.
	 *     @type string $alt   HTML 'alt' attribute. Default: 'Your Avatar'.
	 * }
	 * @return string
	 */
function bboss_get_signup_avatar( $args = '' ) {
	$bp = bboss();

	$defaults = array(
		'size'  => bboss_core_avatar_full_width(),
		'class' => 'avatar',
		'alt'   => __( 'Your Profile Photo', 'buddyboss-community-social-network-groups-forums' ),
	);

	$r = bboss_parse_args( $args, $defaults );
	extract( $r, EXTR_SKIP );

	// Avatar DIR is found.
	if ( $signup_avatar_dir = bboss_get_signup_avatar_dir_value() ) {
		$gravatar_img = bboss_core_fetch_avatar(
			array(
				'item_id'    => $signup_avatar_dir,
				'object'     => 'signup',
				'avatar_dir' => 'avatars/signups',
				'type'       => 'full',
				'width'      => $size,
				'height'     => $size,
				'alt'        => $alt,
				'class'      => $class,
			)
		);

		// No avatar DIR was found.
	} else {

		$gravatar_url = bboss_attachments_get_default_profile_group_avatar_image( array( 'object' => 'user' ) );

		if ( empty( $gravatar_url ) ) {

			// Set default gravatar type.
			if ( empty( $bp->grav_default->user ) ) {
				$default_grav = 'wavatar';
			}

			$default_grav = $bp->grav_default->user;

			/**
			 * Filters the base Gravatar url used for signup avatars when no avatar dir found.
			 *
			 * @since BuddyPress 1.0.2
			 *
			 * @param string $value Gravatar url to use.
			 */
			$gravatar_url    = apply_filters( 'bp_gravatar_url', 'https://www.gravatar.com/avatar/' );
			$md5_lcase_email = md5( strtolower( bboss_get_signup_email_value() ) );
			$gravatar_url    = $gravatar_url . $md5_lcase_email . '?d=' . $default_grav . '&amp;s=' . $size;
		}

		$gravatar_img = '<img src="' . esc_url( $gravatar_url ) . '" width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" alt="' . esc_attr( $alt ) . '" class="' . esc_attr( $class ) . '" />';
	}

	/**
	 * Filters the user avatar during signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $gravatar_img Avatar HTML image tag.
	 * @param array  $args         Array of parsed args for avatar query.
	 */
	return apply_filters( 'bp_get_signup_avatar', $gravatar_img, $args );
}

/**
 * Output whether signup is allowed.
 *
 * @since BuddyPress 1.1.0
 *
 * @todo Remove this function. Echoing a bool is pointless.
 */
function bboss_signup_allowed() {
	echo esc_html( bboss_get_signup_allowed() );
}
	/**
	 * Is user signup allowed?
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return bool
	 */
function bboss_get_signup_allowed() {
	/**
	 * Filters whether or not new signups are allowed.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $signup_allowed Whether or not new signups are allowed.
	 */
	return apply_filters( 'bp_get_signup_allowed', (bool) bboss_get_option( 'users_can_register' ) );
}

/**
 * Hook member activity feed to <head>.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_members_activity_feed() {
	if ( ! bboss_is_active( 'activity' ) || ! bboss_is_user() ) {
		return;
	}
	?>

	<link rel="alternate" type="application/rss+xml" title="<?php bloginfo( 'name' ); ?> | <?php bboss_displayed_user_fullname(); ?> | <?php esc_html_e( 'Activity RSS Feed', 'buddyboss-community-social-network-groups-forums' ); ?>" href="<?php bboss_member_activity_feed_link(); ?>" />

	<?php
}
add_action( 'bp_head', 'bboss_members_activity_feed' );

/**
 * Output a link to a members component subpage.
 *
 * @since BuddyPress 1.5.0
 *
 * @see bboss_get_members_component_link() for description of parameters.
 *
 * @param string      $component See {@bboss_get_members_component_link()}.
 * @param string      $action See {@bboss_get_members_component_link()}.
 * @param string      $query_args See {@bboss_get_members_component_link()}.
 * @param string|bool $nonce See {@bboss_get_members_component_link()}.
 */
function bboss_members_component_link( $component, $action = '', $query_args = '', $nonce = false ) {
	echo esc_url( bboss_get_members_component_link( $component, $action, $query_args, $nonce ) );
}
	/**
	 * Generate a link to a members component subpage.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string       $component  ID of the component (eg 'friends').
	 * @param string       $action     Optional. 'action' slug (eg 'invites').
	 * @param array|string $query_args Optional. Array of URL params to add to the
	 *                                 URL. See {@link add_query_arg()} for format.
	 * @param array|bool   $nonce      Optional. If provided, the URL will be passed
	 *                                 through wp_nonce_url() with $nonce as the
	 *                                 action string.
	 * @return string
	 */
function bboss_get_members_component_link( $component, $action = '', $query_args = '', $nonce = false ) {

	// Must be displayed user.
	if ( ! bboss_displayed_user_id() ) {
		return;
	}

	$bp = bboss();

	// Append $action to $url if there is no $type.
	if ( ! empty( $action ) ) {
		$url = bboss_displayed_user_domain() . $bp->{$component}->slug . '/' . $action;
	} else {
		$url = bboss_displayed_user_domain() . $bp->{$component}->slug;
	}

	// Add a slash at the end of our user url.
	$url = trailingslashit( $url );

	// Add possible query arg.
	if ( ! empty( $query_args ) && is_array( $query_args ) ) {
		$url = add_query_arg( $query_args, $url );
	}

	// To nonce, or not to nonce...
	if ( true === $nonce ) {
		$url = wp_nonce_url( $url );
	} elseif ( is_string( $nonce ) ) {
		$url = wp_nonce_url( $url, $nonce );
	}

	// Return the url, if there is one.
	if ( ! empty( $url ) ) {
		return $url;
	}
}


/**
 * Output the Switch button.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int   $user_id The user ID of the person we want to switch to.
 * @param array $button_args See BBoss_Button class for more information.
 */
function bboss_add_switch_button( $user_id, $button_args = array() ) {
	echo wp_kses_post( bboss_get_add_switch_button( $user_id, $button_args ) );
}

/**
 * Returns a view as/back to button for a given user depending on the switching status.
 *
 * Checks to see if the admin user is already switched.  If is switched, returns
 * "Back to Admin" button; if not switched, returns "View As" button.
 *
 * @param int   $user_id The user ID of the person we want to switch to.
 * @param array $button_args See BBoss_Button class for more information.
 *
 * @return mixed String of the button on success.  Boolean false on failure.
 * @uses bboss_get_button() Renders a button using the BP Button API
 * @since BuddyBoss 1.0.0
 */
function bboss_get_add_switch_button( $user_id, $button_args = array() ) {

	if ( ! $user_id ) {
		return false;
	}

	// If user is pending then view as button should not show to admin.
	if ( ! bboss_is_user_active( $user_id ) ) {
		return false;
	}

	$old_user = bboss_current_member_switched();

	$button_args = bboss_parse_args( $button_args, get_class_vars( 'BBoss_Button' ) );

	$user = get_userdata( $user_id );
	$link = BBoss_Core_Members_Switching::maybe_switch_url( $user );

	if ( ! $link ) {
		return;
	}

	$link = add_query_arg(
		array(
			'redirect_to' => urlencode( bboss_core_get_user_domain( $user->ID ) ),
		),
		$link
	);

	if ( $old_user && ( $old_user->ID === $user->ID || bboss_is_my_profile() ) ) {
		$button = bboss_parse_args(
			array(
				'id'                => 'member_switch',
				'component'         => 'members',
				'must_be_logged_in' => true,
				'block_self'        => false,
				'wrapper_class'     => 'switch-button back-to-admin',
				'wrapper_id'        => 'switch-button-' . $old_user->ID,
				'link_href'         => esc_url( $link ),
				'link_text'         => __( 'Back to Admin', 'buddyboss-community-social-network-groups-forums' ),
				'link_id'           => 'switch-' . $old_user->ID,
				'link_rel'          => 'stop',
				'link_class'        => 'switch-button back-to-admin stop bp-toggle-action-button outline',
			),
			$button_args
		);
	} else {
		$button = bboss_parse_args(
			array(
				'id'                => 'member_switch',
				'component'         => 'members',
				'must_be_logged_in' => true,
				'block_self'        => true,
				'wrapper_class'     => 'switch-button view-as',
				'wrapper_id'        => 'switch-button-' . $user_id,
				'link_href'         => esc_url( $link ),
				'link_text'         => __( 'View As', 'buddyboss-community-social-network-groups-forums' ),
				'link_id'           => 'switch-' . $user_id,
				'link_rel'          => 'start',
				'link_class'        => 'switch-button view-as start outline',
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
	return bboss_get_button( apply_filters( 'bp_get_add_switch_button', $button ) );
}

/**
 * Output the user confirm email address submitted during signup.
 *
 * @since BuddyBoss 1.1.6
 */
function bboss_signup_confirm_email_value() {
	echo esc_attr( bboss_get_signup_confirm_email_value() );
}
	/**
	 * Get the confirm email address submitted during signup.
	 *
	 * @since BuddyBoss 1.1.6
	 *
	 * @return string
	 */
function bboss_get_signup_confirm_email_value() {
	$value = '';
	if ( isset( $_POST['signup_email_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
		$value = sanitize_email( wp_unslash( $_POST['signup_email_confirm'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only reads the submitted value back for the form; the signup is verified with bp_verify_nonce_request( 'bp_new_signup' ) in bp_core_screen_signup().
	}

	/**
	 * Filters the confirm email address submitted during signup.
	 *
	 * @since BuddyBoss 1.1.6
	 *
	 * @param string $value Email address submitted during signup.
	 */
	return apply_filters( 'bp_get_signup_confirm_email_value', $value );
}

/**
 * Get user followers count.
 *
 * @param int|null $user_id user id to get followers count. If user id is null then get current logged-in user id.
 *                 Default false.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return string
 */
function bboss_get_followers_count( $user_id = false ) {

	if ( ! function_exists( 'bboss_is_active' ) && ! function_exists( 'bboss_is_activity_follow_active' ) ) {
		return;
	}

	$is_follow_active = bboss_is_active( 'activity' ) && bboss_is_activity_follow_active();

	if ( false === $user_id ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( $is_follow_active && is_user_logged_in() ) {
		$total_followers = 0;
		$follower_ids    = bboss_get_follower_ids( array( 'user_id' => $user_id ) );

		if ( ! empty( $follower_ids ) ) {
			$total_followers = count( explode( ',', $follower_ids ) );
		}

		if ( 0 === $total_followers ) {
			$followers = sprintf(
				/* translators: Follower string. */
				'<strong>0</strong> %1$s',
				esc_html__( 'followers', 'buddyboss-community-social-network-groups-forums' ),
			);
		} elseif ( 1 === $total_followers ) {
			$followers = sprintf(
				/* translators: Follower string. */
				'<strong>1</strong> %1$s',
				esc_html__( 'follower', 'buddyboss-community-social-network-groups-forums' ),
			);
		} else {
			$followers = sprintf(
				/* translators: 1: Total followers count. 2: Follower string. */
				'<strong>%1$s</strong> %2$s',
				$total_followers,
				esc_html__( 'followers', 'buddyboss-community-social-network-groups-forums' ),
			);
		}
		?>

		<div class="followers-wrap"><?php echo wp_kses_post( $followers ); ?></div>
		<?php
	}
}

/**
 * Get user following count.
 *
 * @param int|null $user_id user id to get following count. If user id is null then get current logged-in user id.
 *                 Default false.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return string
 */
function bboss_get_following_count( $user_id = false ) {

	if ( ! function_exists( 'bboss_is_active' ) && ! function_exists( 'bboss_is_activity_follow_active' ) ) {
		return;
	}

	$is_follow_active = bboss_is_active( 'activity' ) && bboss_is_activity_follow_active();

	if ( false === $user_id ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( $is_follow_active && is_user_logged_in() ) {
		$total_following = 0;
		$following_ids   = bboss_get_following_ids( array( 'user_id' => $user_id ) );

		if ( ! empty( $following_ids ) ) {
			$total_following = count( explode( ',', $following_ids ) );
		}

		if ( 0 === $total_following ) {
			$following = sprintf(
				/* translators: Following string. */
				'<strong>0</strong> %1$s',
				esc_html__( 'following', 'buddyboss-community-social-network-groups-forums' ),
			);
		} elseif ( 1 === $total_following ) {
			$following = sprintf(
				/* translators: Following string. */
				'<strong>1</strong> %1$s',
				esc_html__( 'following', 'buddyboss-community-social-network-groups-forums' ),
			);
		} else {
			$following = sprintf(
				/* translators: 1: Total following count. 2: Following string. */
				'<strong>%1$s</strong> %2$s',
				$total_following,
				esc_html__( 'following', 'buddyboss-community-social-network-groups-forums' ),
			);
		}
		?>

		<div class="following-wrap"><?php echo wp_kses_post( $following ); ?></div>
		<?php
	}
}


/**
 * Get member actions for member directories.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param int    $user_id Member ID.
 * @param string $button_type Which type of buttons need "primary", "secondary" or "both".
 *                            Default false.
 *
 * @return array|string Return the member actions.
 */
function bboss_member_directories_get_profile_actions( $user_id, $button_type = false ) {
	$buttons = array();

	// Member directories profile actions.
	$enabled_follow_action  = function_exists( 'bboss_enabled_member_directory_profile_action' ) ? bboss_enabled_member_directory_profile_action( 'follow' ) : true;
	$enabled_connect_action = function_exists( 'bboss_enabled_member_directory_profile_action' ) ? bboss_enabled_member_directory_profile_action( 'connect' ) : true;
	$enabled_message_action = function_exists( 'bboss_enabled_member_directory_profile_action' ) ? bboss_enabled_member_directory_profile_action( 'message' ) : true;

	// Member directories primary actions.
	$primary_action_btn = function_exists( 'bboss_get_member_directory_primary_action' ) ? bboss_get_member_directory_primary_action() : '';

	// Is follow active or not?
	$is_follow_active = bboss_is_active( 'activity' ) && function_exists( 'bboss_is_activity_follow_active' ) && bboss_is_activity_follow_active() && $enabled_follow_action;

	// Show "Message" button or not?
	$is_message_active = apply_filters( 'bb_member_loop_show_message_button', (bool) $enabled_message_action && bboss_is_active( 'messages' ), $user_id, bboss_loggedin_user_id() );

	// Is follow active or not?
	$is_friend_active = ( $enabled_connect_action && bboss_is_active( 'friends' ) && bboss_loggedin_user_id() !== $user_id );

	// Get actions button arguments to add tooltips and "<i>" tag.
	$primary_button_args   = function_exists( 'bboss_member_get_profile_action_arguments' ) ? bboss_member_get_profile_action_arguments() : array();
	$secondary_button_args = function_exists( 'bboss_member_get_profile_action_arguments' ) ? bboss_member_get_profile_action_arguments( 'directory', 'secondary' ) : array();

	if ( 'follow' === $primary_action_btn ) {
		// Primary button.
		$buttons['primary'] = $is_follow_active ? bboss_get_add_follow_button( $user_id, bboss_loggedin_user_id(), $primary_button_args ) : '';

		// Secondary buttons.
		$buttons['secondary'] = $is_friend_active ? bboss_get_add_friend_button( $user_id, false, $secondary_button_args ) : '';

		if ( $is_message_active ) {
			add_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			add_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
			$buttons['secondary'] .= bboss_get_send_message_button( $secondary_button_args );
			remove_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			remove_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
		}
	} elseif ( 'connect' === $primary_action_btn ) {
		// Primary button.
		$buttons['primary'] = $is_friend_active ? bboss_get_add_friend_button( $user_id, false, $primary_button_args ) : '';

		// Secondary buttons.
		$buttons['secondary'] = $is_follow_active ? bboss_get_add_follow_button( $user_id, bboss_loggedin_user_id(), $secondary_button_args ) : '';

		if ( $is_message_active ) {
			add_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			add_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
			$buttons['secondary'] .= bboss_get_send_message_button( $secondary_button_args );
			remove_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			remove_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
		}
	} elseif ( 'message' === $primary_action_btn ) {
		// Primary button.
		if ( $is_message_active ) {
			add_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			add_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
			$buttons['primary'] = bboss_get_send_message_button( $primary_button_args );
			remove_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			remove_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
		}

		// Secondary buttons.
		$buttons['secondary']  = $is_follow_active ? bboss_get_add_follow_button( $user_id, bboss_loggedin_user_id(), $secondary_button_args ) : '';
		$buttons['secondary'] .= $is_friend_active ? bboss_get_add_friend_button( $user_id, false, $secondary_button_args ) : '';
	} else {
		// Primary button.
		$buttons['primary'] = '';

		// Secondary buttons.
		$buttons['secondary']  = $is_follow_active ? bboss_get_add_follow_button( $user_id, bboss_loggedin_user_id(), $secondary_button_args ) : '';
		$buttons['secondary'] .= $is_friend_active ? bboss_get_add_friend_button( $user_id, false, $secondary_button_args ) : '';

		if ( $is_message_active ) {
			add_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			add_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
			$buttons['secondary'] .= bboss_get_send_message_button( $secondary_button_args );
			remove_filter( 'bp_displayed_user_id', 'bboss_member_loop_set_member_id' );
			remove_filter( 'bp_is_my_profile', 'bboss_member_loop_set_my_profile' );
		}
	}

	/**
	 * Filters the member actions for member directories.
	 *
	 * @since BuddyBoss 1.9.1
	 *
	 * @param array  $buttons     Member profile actions.
	 * @param int    $user_id     Member ID.
	 * @param string $button_type Which type of buttons need "primary", "secondary" or "both".
	 */
	$buttons = apply_filters( 'bb_member_directories_get_profile_actions', $buttons, $user_id, $button_type );

	if ( ! $button_type ) {
		return $buttons;
	} elseif ( 'primary' === $button_type ) {
		return $buttons['primary'];
	} elseif ( 'secondary' === $button_type ) {
		return $buttons['secondary'];
	}
}

/**
 * Get the member last activity time.
 *
 * @since BuddyBoss 2.0.0
 *
 * @param array $args Array of arguments.
 *
 * @return mixed|string|void
 */
function bboss_get_member_last_activity_time( $args = array() ) {
	global $bboss_members_template;

	// Parse the activity format.
	$r = bboss_parse_args(
		$args,
		array(
			'active_format' => true,
			'relative'      => true,
		)
	);

	// Backwards compatibility for anyone forcing a 'true' active_format.
	if ( true === $r['active_format'] ) {
		$r['active_format'] = '%s';
	}

	// Member has logged in at least one time.
	if ( isset( $bboss_members_template->member->last_activity ) ) {
		// We do not want relative time, so return now.
		// @todo Should the 'bp_member_last_active' filter be applied here?
		if ( ! $r['relative'] ) {
			return esc_attr( $bboss_members_template->member->last_activity );
		}

		// Backwards compatibility for pre 1.5 'ago' strings.
		$last_activity = ! empty( $r['active_format'] )
			? bboss_core_get_last_activity( $bboss_members_template->member->last_activity, $r['active_format'] )
			: bboss_core_time_since( $bboss_members_template->member->last_activity );

		// Member has never logged in or been active.
	} else {
		$last_activity = esc_html__( 'Never active', 'buddyboss-community-social-network-groups-forums' );
	}

	/**
	 * Filters the current members last active time.
	 *
	 * @since BuddyBoss 2.0.0
	 *
	 * @param string $last_activity Formatted time since last activity.
	 * @param array  $r             Array of parsed arguments for query.
	 */
	return apply_filters( 'bb_get_member_last_activity_time', $last_activity, $r );
}
