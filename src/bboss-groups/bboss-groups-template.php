<?php
/**
 * BuddyBoss Groups Template Functions.
 *
 * @package BuddyBoss\Groups\Templates
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Output the groups component slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_groups_slug() {
	echo esc_attr( bboss_get_groups_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_slug' ) && ! function_exists( 'bp_groups_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_slug()}.
	 *
	 * @deprecated Use bboss_groups_slug() instead.
	 */
	function bp_groups_slug() {
		return bboss_groups_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the groups component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_groups_slug() {

	/**
	 * Filters the groups component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Groups component slug.
	 */
	return apply_filters( 'bp_get_groups_slug', bboss()->groups->slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_slug' ) && ! function_exists( 'bp_get_groups_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_slug()}.
	 *
	 * @deprecated Use bboss_get_groups_slug() instead.
	 */
	function bp_get_groups_slug() {
		return bboss_get_groups_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the groups component root slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_groups_root_slug() {
	echo esc_attr( bboss_get_groups_root_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_root_slug' ) && ! function_exists( 'bp_groups_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_root_slug()}.
	 *
	 * @deprecated Use bboss_groups_root_slug() instead.
	 */
	function bp_groups_root_slug() {
		return bboss_groups_root_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the groups component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_groups_root_slug() {

	/**
	 * Filters the groups component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $root_slug Groups component root slug.
	 */
	return apply_filters( 'bp_get_groups_root_slug', bboss()->groups->root_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_root_slug' ) && ! function_exists( 'bp_get_groups_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_root_slug()}.
	 *
	 * @deprecated Use bboss_get_groups_root_slug() instead.
	 */
	function bp_get_groups_root_slug() {
		return bboss_get_groups_root_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group type base slug.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_groups_group_type_base() {
	echo esc_url( bboss_get_groups_group_type_base() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_group_type_base' ) && ! function_exists( 'bp_groups_group_type_base' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_group_type_base()}.
	 *
	 * @deprecated Use bboss_groups_group_type_base() instead.
	 */
	function bp_groups_group_type_base() {
		return bboss_groups_group_type_base();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the group type base slug.
	 *
	 * The base slug is the string used as the base prefix when generating group
	 * type directory URLs. For example, in example.com/groups/type/foo/, 'foo' is
	 * the group type and 'type' is the base slug.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @return string
	 */
function bboss_get_groups_group_type_base() {
	/**
	 * Filters the group type URL base.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $base
	 * @todo why would you change this and what is this going to break?
	 */
	return apply_filters( 'bp_groups_group_type_base', _x( 'type', 'Group type URL base slug', 'buddyboss' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_group_type_base' ) && ! function_exists( 'bp_get_groups_group_type_base' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_group_type_base()}.
	 *
	 * @deprecated Use bboss_get_groups_group_type_base() instead.
	 */
	function bp_get_groups_group_type_base() {
		return bboss_get_groups_group_type_base();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group directory permalink.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_groups_directory_permalink() {
	echo esc_url( bboss_get_groups_directory_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_directory_permalink' ) && ! function_exists( 'bp_groups_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_directory_permalink()}.
	 *
	 * @deprecated Use bboss_groups_directory_permalink() instead.
	 */
	function bp_groups_directory_permalink() {
		return bboss_groups_directory_permalink();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return group directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_groups_directory_permalink() {

	/**
	 * Filters the group directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Permalink for the group directory.
	 */
	return apply_filters( 'bp_get_groups_directory_permalink', trailingslashit( bboss_get_root_domain() . '/' . bboss_get_groups_root_slug() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_directory_permalink' ) && ! function_exists( 'bp_get_groups_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_directory_permalink()}.
	 *
	 * @deprecated Use bboss_get_groups_directory_permalink() instead.
	 */
	function bp_get_groups_directory_permalink() {
		return bboss_get_groups_directory_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group type directory permalink.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $group_type Optional. Group type.
 */
function bboss_group_type_directory_permalink( $group_type = '' ) {
	echo esc_url( bboss_get_group_type_directory_permalink( $group_type ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_directory_permalink' ) && ! function_exists( 'bp_group_type_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_directory_permalink()}.
	 *
	 * @deprecated Use bboss_group_type_directory_permalink() instead.
	 */
	function bp_group_type_directory_permalink( $group_type = '' ) {
		return bboss_group_type_directory_permalink( $group_type );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return group type directory permalink.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $group_type Optional. Group type. Defaults to current group type.
	 * @return string Group type directory URL on success, an empty string on failure.
	 */
function bboss_get_group_type_directory_permalink( $group_type = '' ) {

	if ( $group_type ) {
		$_group_type = $group_type;
	} else {
		// Fall back on the current group type.
		$_group_type = bboss_get_current_group_directory_type();
	}

	$type = bboss_groups_get_group_type_object( $_group_type );

	// Bail when profile type is not found or has no directory.
	if ( ! $type || ! $type->has_directory ) {
		return '';
	}

	/**
	 * Filters the group type directory permalink.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $value       Group type directory permalink.
	 * @param object $type        Group type object.
	 * @param string $member_type Group type name, as passed to the function.
	 */
	return apply_filters( 'bp_get_group_type_directory_permalink', trailingslashit( bboss_get_groups_directory_permalink() . bboss_get_groups_group_type_base() . '/' . $type->directory_slug ), $type, $group_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_type_directory_permalink' ) && ! function_exists( 'bp_get_group_type_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_type_directory_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_type_directory_permalink() instead.
	 */
	function bp_get_group_type_directory_permalink( $group_type = '' ) {
		return bboss_get_group_type_directory_permalink( $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group type directory link.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $group_type Unique group type identifier as used in bboss_groups_register_group_type().
 */
function bboss_group_type_directory_link( $group_type = '' ) {
	echo wp_kses_post( bboss_get_group_type_directory_link( $group_type ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_directory_link' ) && ! function_exists( 'bp_group_type_directory_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_directory_link()}.
	 *
	 * @deprecated Use bboss_group_type_directory_link() instead.
	 */
	function bp_group_type_directory_link( $group_type = '' ) {
		return bboss_group_type_directory_link( $group_type );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return group type directory link.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $group_type Unique group type identifier as used in bboss_groups_register_group_type().
	 * @return string
	 */
function bboss_get_group_type_directory_link( $group_type = '' ) {
	if ( empty( $group_type ) ) {
		return '';
	}

	return sprintf( '<a href="%s">%s</a>', esc_url( bboss_get_group_type_directory_permalink( $group_type ) ), bboss_groups_get_group_type_object( $group_type )->labels['singular_name'] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_type_directory_link' ) && ! function_exists( 'bp_get_group_type_directory_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_type_directory_link()}.
	 *
	 * @deprecated Use bboss_get_group_type_directory_link() instead.
	 */
	function bp_get_group_type_directory_link( $group_type = '' ) {
		return bboss_get_group_type_directory_link( $group_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a comma-delimited list of group types.
 *
 * @since BuddyPress 2.7.0
 * @see   bboss_get_group_type_list() for parameter documentation.
 */
function bboss_group_type_list( $group_id = 0, $r = array() ) {
	echo wp_kses_post( bboss_get_group_type_list( $group_id, $r ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type_list' ) && ! function_exists( 'bp_group_type_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type_list()}.
	 *
	 * @deprecated Use bboss_group_type_list() instead.
	 */
	function bp_group_type_list( $group_id = 0, $r = array() ) {
		return bboss_group_type_list( $group_id, $r );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return a comma-delimited list of group types.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param int          $group_id Group ID. Defaults to current group ID if on a group page.
	 * @param array|string $r {
	 *     Array of parameters. All items are optional.
	 *     @type string $parent_element Element to wrap around the list. Defaults to 'p'.
	 *     @type array  $parent_attr    Element attributes for parent element. Defaults to
	 *                                  array( 'class' => 'bp-group-type-list' ).
	 *     @type string $label          Label to add before the list. Defaults to 'Group Types:'.
	 *     @type string $label_element  Element to wrap around the label. Defaults to 'strong'.
	 *     @type array  $label_attr     Element attributes for label element. Defaults to array().
	 *     @type bool   $show_all       Whether to show all registered group types. Defaults to 'false'. If
	 *                                 'false', only shows group types with the 'show_in_list' parameter set to
	 *                                  true. See bboss_groups_register_group_type() for more info.
	 * }
	 * @return string
	 */
function bboss_get_group_type_list( $group_id = 0, $r = array() ) {
	if ( empty( $group_id ) ) {
		$group_id = bboss_get_current_group_id();
	}

	$r = bboss_parse_args(
		$r,
		array(
			'parent_element' => 'p',
			'parent_attr'    => array(
				'class' => 'bp-group-type-list',
			),
			'label'          => __( 'Group Types:', 'buddyboss' ),
			'label_element'  => 'strong',
			'label_attr'     => array(),
			'show_all'       => false,
		),
		'group_type_list'
	);

	$retval = '';

	if ( $types = bboss_groups_get_group_type( $group_id, false ) ) {
		// Make sure we can show the type in the list.
		if ( false === $r['show_all'] ) {
			$types = array_intersect( bboss_groups_get_group_types( array( 'show_in_list' => true ) ), $types );
			if ( empty( $types ) ) {
				return $retval;
			}
		}

		$before = $after = $label = '';

		// Render parent element.
		if ( ! empty( $r['parent_element'] ) ) {
			$parent_elem = new BBoss_Core_HTML_Element(
				array(
					'element' => $r['parent_element'],
					'attr'    => $r['parent_attr'],
				)
			);

			// Set before and after.
			$before = $parent_elem->get( 'open_tag' );
			$after  = $parent_elem->get( 'close_tag' );
		}

		// Render label element.
		if ( ! empty( $r['label_element'] ) ) {
			$label = new BBoss_Core_HTML_Element(
				array(
					'element'    => $r['label_element'],
					'attr'       => $r['label_attr'],
					'inner_html' => esc_html( $r['label'] ),
				)
			);
			$label = $label->contents() . ' ';

			// No element, just the label.
		} else {
			$label = esc_html( $r['label'] );
		}

		// Comma-delimit each type into the group type directory link.
		$label .= implode( ', ', array_map( 'bboss_get_group_type_directory_link', $types ) );

		// Retval time!
		$retval = $before . $label . $after;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_type_list' ) && ! function_exists( 'bp_get_group_type_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_type_list()}.
	 *
	 * @deprecated Use bboss_get_group_type_list() instead.
	 */
	function bp_get_group_type_list( $group_id = 0, $r = array() ) {
		return bboss_get_group_type_list( $group_id, $r );
	}
}
// @bbwt-com-end compat-layer


/**
 * Start the Groups Template Loop.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.6.0 Added `$group_type`, `$group_type__in`, and `$group_type__not_in` parameters.
 * @since BuddyPress 2.7.0 Added `$update_admin_cache` parameter.
 * @since BuddyBoss 2.3.90 Added `$status` parameter.
 *
 * @param array|string $args {
 *     Array of parameters. All items are optional.
 *     @type string       $type               Shorthand for certain orderby/order combinations. 'newest', 'active',
 *                                            'popular', 'alphabetical', 'random'. When present, will override
 *                                            orderby and order params. Default: null.
 *     @type string       $order              Sort order. 'ASC' or 'DESC'. Default: 'DESC'.
 *     @type string       $orderby            Property to sort by. 'date_created', 'last_activity',
 *                                            'total_member_count', 'name', 'random'. Default: 'last_activity'.
 *     @type int          $page               Page offset of results to return. Default: 1 (first page of results).
 *     @type int          $per_page           Number of items to return per page of results. Default: 20.
 *     @type int          $max                Does NOT affect query. May change the reported number of total groups
 *                                            found, but not the actual number of found groups. Default: false.
 *     @type bool         $show_hidden        Whether to include hidden groups in results. Default: false.
 *     @type string       $page_arg           Query argument used for pagination. Default: 'grpage'.
 *     @type int          $user_id            If provided, results will be limited to groups of which the specified
 *                                            user is a member. Default: value of bboss_displayed_user_id().
 *     @type string       $slug               If provided, only the group with the matching slug will be returned.
 *                                            Default: false.
 *     @type string       $search_terms       If provided, only groups whose names or descriptions match the search
 *                                            terms will be returned. Default: value of `$_REQUEST['groups_search']` or
 *                                            `$_REQUEST['s']`, if present. Otherwise false.
 *     @type array|string $group_type         Array or comma-separated list of group types to limit results to.
 *     @type array|string $group_type__in     Array or comma-separated list of group types to limit results to.
 *     @type array|string $group_type__not_in Array or comma-separated list of group types that will be
 *                                            excluded from results.
 *     @type array|string $status             Array or comma-separated list of group statuses to limit results to.
 *     @type array        $meta_query         An array of meta_query conditions.
 *                                            See {@link WP_Meta_Query::queries} for description.
 *     @type array        $date_query         Filter results by group last activity date. See first parameter of
 *                                            {@link WP_Date_Query::__construct()} for syntax. Only applicable if
 *                                            $type is either 'newest' or 'active'.
 *     @type array|string $include            Array or comma-separated list of group IDs. Results will be limited
 *                                            to groups within the list. Default: false.
 *     @type array|string $exclude            Array or comma-separated list of group IDs. Results will exclude
 *                                            the listed groups. Default: false.
 *     @type array|string $parent_id          Array or comma-separated list of group IDs. Results will include only
 *                                            child groups of the listed groups. Default: null.
 *     @type bool         $update_meta_cache  Whether to fetch groupmeta for queried groups. Default: true.
 *     @type bool         $update_admin_cache Whether to pre-fetch group admins for queried groups.
 *                                            Defaults to true when on a group directory, where this
 *                                            information is needed in the loop. Otherwise false.
 * }
 * @return bool True if there are groups to display that match the params
 */
function bboss_has_groups( $args = '' ) {
	global $groups_template;

	/*
	 * Defaults based on the current page & overridden by parsed $args
	 */
	$slug         = false;
	$type         = '';
	$search_terms = false;

	// When looking your own groups, check for two action variables.
	if ( bboss_is_current_action( 'my-groups' ) ) {
		if ( bboss_is_action_variable( 'most-popular', 0 ) ) {
			$type = 'popular';
		} elseif ( bboss_is_action_variable( 'alphabetically', 0 ) ) {
			$type = 'alphabetical';
		}

		// When looking at invites, set type to invites.
	} elseif ( bboss_is_current_action( 'invites' ) ) {
		$type = 'invites';

		// When looking at a single group, set the type and slug.
	} elseif ( bboss_get_current_group_slug() ) {
		$type = 'single-group';
		$slug = bboss_get_current_group_slug();
	}

	$group_type = bboss_get_current_group_directory_type();
	if ( ! $group_type && ! empty( $_REQUEST['group_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
		if ( is_array( $_REQUEST['group_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
			$group_type = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['group_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
		} else {
			// Can be a comma-separated list.
			$group_type = explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['group_type'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
		}
	}

	$status = array();
 	if ( ! empty( $_GET['status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
 		if ( is_array( $_GET['status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
 			$status = array_map( 'sanitize_text_field', wp_unslash( $_GET['status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
 		} else {
			// Can be a comma-separated list.
			$status = explode( ',', sanitize_text_field( wp_unslash( $_GET['status'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only directory filter; nothing is changed.
		}
	}

	// Default search string (too soon to escape here).
	$search_query_arg = bboss_core_get_component_search_query_arg( 'groups' );
	if ( ! empty( $_REQUEST[ $search_query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_terms = sanitize_text_field( wp_unslash( $_REQUEST[ $search_query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search term, unslashed and sanitised with sanitize_text_field() here, and escaped by BP_Groups_Group::get() (bp_esc_like() and $wpdb->prepare()).
	} elseif ( ! empty( $_REQUEST['group-filter-box'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_terms = wp_slash( sanitize_text_field( wp_unslash( $_REQUEST['group-filter-box'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search term, escaped by BP_Groups_Group::get() (bp_esc_like() and $wpdb->prepare()).
	} elseif ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_terms = wp_slash( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search term, escaped by BP_Groups_Group::get() (bp_esc_like() and $wpdb->prepare()).
	}

	$group_type__not_in = array();

	$args = bboss_parse_args( $args, array() );
	// Exclude Group Types
	if (
		( empty( $args['scope'] ) || ( ! empty( $args['scope'] ) && 'all' === $args['scope'] ) ) &&
		! bboss_is_user_groups() && ! bboss_is_group_subgroups() &&
		empty( $group_type ) &&
		( ! is_admin() || wp_doing_ajax() ) &&
		! bboss_is_elementor_maintenance_mode_enabled()
	) {
		// get all excluded group types.
		$bp_group_type_ids = bboss_groups_get_excluded_group_types();
		if ( isset( $bp_group_type_ids ) && ! empty( $bp_group_type_ids ) ) {
			foreach ( $bp_group_type_ids as $single ) {
				$group_type__not_in[] = $single['name'];
			}
		}
	}

	$parent_id = null;

	if ( bboss_is_groups_directory() && true === (bool) bboss_enable_group_hide_subgroups() ) {
		$parent_id = 0;
	}

	$show_hidden = true;
	if ( ! empty( bboss_displayed_user_id() ) && ! empty( bboss_current_user_id() ) && bboss_displayed_user_id() === bboss_current_user_id() ) {
		$show_hidden = false;
	}

	// Parse defaults and requested arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'               => $type,
			'order'              => 'DESC',
			'orderby'            => 'last_activity',
			'page'               => 1,
			'per_page'           => 20,
			'max'                => false,
			'show_hidden'        => $show_hidden,
			'page_arg'           => 'grpage',
			'user_id'            => bboss_displayed_user_id(),
			'slug'               => $slug,
			'search_terms'       => $search_terms,
			'group_type'         => $group_type,
			'group_type__in'     => '',
			'group_type__not_in' => $group_type__not_in,
			'status'             => $status,
			'meta_query'         => false,
			'date_query'         => false,
			'include'            => false,
			'exclude'            => false,
			'parent_id'          => $parent_id,
			'update_meta_cache'  => true,
			'update_admin_cache' => bboss_is_groups_directory() || bboss_is_user_groups(),
		),
		'has_groups'
	);

	$args = array(
		'type'               => $r['type'],
		'order'              => $r['order'],
		'orderby'            => $r['orderby'],
		'page'               => (int) $r['page'],
		'per_page'           => (int) $r['per_page'],
		'max'                => (int) $r['max'],
		'show_hidden'        => $r['show_hidden'],
		'page_arg'           => $r['page_arg'],
		'user_id'            => (int) $r['user_id'],
		'slug'               => $r['slug'],
		'search_terms'       => $r['search_terms'],
		'group_type'         => $r['group_type'],
		'group_type__in'     => $r['group_type__in'],
		'group_type__not_in' => $r['group_type__not_in'],
		'status'             => $r['status'],
		'meta_query'         => $r['meta_query'],
		'date_query'         => $r['date_query'],
		'include'            => $r['include'],
		'exclude'            => $r['exclude'],
		'parent_id'          => $r['parent_id'],
		'update_meta_cache'  => (bool) $r['update_meta_cache'],
		'update_admin_cache' => (bool) $r['update_admin_cache'],
	);

	// Setup the Groups template global.
	$groups_template = new BBoss_Groups_Template( $args );

	/**
	 * Filters whether or not there are groups to iterate over for the groups loop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool               $value           Whether or not there are groups to iterate over.
	 * @param BBoss_Groups_Template $groups_template BBoss_Groups_Template object based on parsed arguments.
	 * @param array              $r               Array of parsed arguments for the query.
	 */
	return apply_filters( 'bp_has_groups', $groups_template->has_groups(), $groups_template, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_groups' ) && ! function_exists( 'bp_has_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_groups()}.
	 *
	 * @deprecated Use bboss_has_groups() instead.
	 */
	function bp_has_groups( $args = '' ) {
		return bboss_has_groups( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether there are more groups to iterate over.
 *
 * @since BuddyPress 1.0.0
 *
 * @return bool
 */
function bboss_groups() {
	global $groups_template;
	return $groups_template->groups();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups' ) && ! function_exists( 'bp_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups()}.
	 *
	 * @deprecated Use bboss_groups() instead.
	 */
	function bp_groups() {
		return bboss_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up the current group inside the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @return object
 */
function bboss_the_group() {
	global $groups_template;
	return $groups_template->the_group();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_group' ) && ! function_exists( 'bp_the_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_group()}.
	 *
	 * @deprecated Use bboss_the_group() instead.
	 */
	function bp_the_group() {
		return bboss_the_group();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the group accessible to the currently logged-in user?
 * Despite the name of the function, it has historically checked
 * whether a user has access to a group.
 * In BP 2.9, a property was added to the BBoss_Groups_Group class,
 * `is_visible`, that describes whether a user can know the group exists.
 * If you wish to check that property, use the check:
 * bp_current_user_can( 'groups_see_group' ).
 *
 * @since BuddyPress 1.0.0
 *
 * @param BBoss_Groups_Group|null $group Optional. Group object. Default: current group in loop.
 * @return bool
 */
function bboss_group_is_visible( $group = null ) {
	global $groups_template;

	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	return bboss_current_user_can( 'groups_access_group', array( 'group_id' => $group->id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_visible' ) && ! function_exists( 'bp_group_is_visible' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_visible()}.
	 *
	 * @deprecated Use bboss_group_is_visible() instead.
	 */
	function bp_group_is_visible( $group = null ) {
		return bboss_group_is_visible( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the ID of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object. Default: current group in loop.
 */
function bboss_group_id( $group = false ) {
	echo esc_attr( bboss_get_group_id( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_id' ) && ! function_exists( 'bp_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_id()}.
	 *
	 * @deprecated Use bboss_group_id() instead.
	 */
	function bp_group_id( $group = false ) {
		return bboss_group_id( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the ID of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return int
	 */
function bboss_get_group_id( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the ID of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param int    $id    ID of the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_id', $group->id, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_id' ) && ! function_exists( 'bp_get_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_id()}.
	 *
	 * @deprecated Use bboss_get_group_id() instead.
	 */
	function bp_get_group_id( $group = false ) {
		return bboss_get_group_id( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the row class of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param array $classes Array of custom classes.
 */
function bboss_group_class( $classes = array() ) {
	echo bboss_get_group_class( $classes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_class' ) && ! function_exists( 'bp_group_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_class()}.
	 *
	 * @deprecated Use bboss_group_class() instead.
	 */
	function bp_group_class( $classes = array() ) {
		return bboss_group_class( $classes );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the row class of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $classes Array of custom classes.
	 * @return string Row class of the group.
	 */
function bboss_get_group_class( $classes = array() ) {
	global $groups_template;

	// Add even/odd classes, but only if there's more than 1 group.
	if ( $groups_template->group_count > 1 ) {
		$pos_in_loop = (int) $groups_template->current_group;
		$classes[]   = ( $pos_in_loop % 2 ) ? 'even' : 'odd';

		// If we've only one group in the loop, don't bother with odd and even.
	} else {
		$classes[] = 'bp-single-group';
	}

	// Group type - public, private, hidden.
	$classes[] = sanitize_key( $groups_template->group->status );

	// Add current group types.
	if ( $group_types = bboss_groups_get_group_type( bboss_get_group_id(), false ) ) {
		foreach ( $group_types as $group_type ) {
			$classes[] = sprintf( 'group-type-%s', esc_attr( $group_type ) );
		}
	}

	// User's group role.
	if ( bboss_is_user_active() ) {

		// Admin.
		if ( bboss_group_is_admin() ) {
			$classes[] = 'is-admin';
		}

		// Moderator.
		if ( bboss_group_is_mod() ) {
			$classes[] = 'is-mod';
		}

		// Member.
		if ( bboss_group_is_member() ) {
			$classes[] = 'is-member';
		}
	}

	// Whether a group avatar will appear.
	if ( bboss_disable_group_avatar_uploads() || ! bboss()->avatar->show_avatars ) {
		$classes[] = 'group-no-avatar';
	} else {
		$classes[] = 'group-has-avatar';
	}

	// If group has child group and invite restriction is enabled.
	if (
		true === bboss_enable_group_hierarchies() &&
		true === bboss_enable_group_restrict_invites() &&
		! empty( bboss_get_descendent_groups( bboss_get_group_id() ) )
	) {
		$classes[] = 'has-child';
	}

	/**
	 * Filters classes that will be applied to row class of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $classes Array of determined classes for the row.
	 */
	$classes = apply_filters( 'bp_get_group_class', $classes );
	$classes = array_merge( $classes, array() );
	$retval  = 'class="' . esc_attr( join( ' ', $classes ) ) . '"';

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_class' ) && ! function_exists( 'bp_get_group_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_class()}.
	 *
	 * @deprecated Use bboss_get_group_class() instead.
	 */
	function bp_get_group_class( $classes = array() ) {
		return bboss_get_group_class( $classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the name of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_name( $group = false ) {
	echo esc_html( bboss_get_group_name( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_name' ) && ! function_exists( 'bp_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_name()}.
	 *
	 * @deprecated Use bboss_group_name() instead.
	 */
	function bp_group_name( $group = false ) {
		return bboss_group_name( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the name of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_name( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( empty( $group->id ) || empty( $group->name ) ) {
		return '';
	}

	/**
	 * Filters the name of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $name  Name of the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_name', $group->name, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_name' ) && ! function_exists( 'bp_get_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_name()}.
	 *
	 * @deprecated Use bboss_get_group_name() instead.
	 */
	function bp_get_group_name( $group = false ) {
		return bboss_get_group_name( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the type of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_type( $group = false ) {
	echo wp_kses_post( bboss_get_group_type( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_type' ) && ! function_exists( 'bp_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_type()}.
	 *
	 * @deprecated Use bboss_group_type() instead.
	 */
	function bp_group_type( $group = false ) {
		return bboss_group_type( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the type of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 * @return string
 */
function bboss_get_group_type( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( true === bboss_disable_group_type_creation() ) {

		$type_slug  = bboss_groups_get_group_type( $group->id );
		$group_type = bboss_groups_get_group_type_object( $type_slug );
		$group_type = $group_type->labels['singular_name'] ?? '';

		if ( 'public' == $group->status ) {

			$group_visibility = esc_html__( 'Public', 'buddyboss' );
			$type             = ! empty( $group_type ) ? '<span class="group-visibility public">' . $group_visibility . '</span> <span class="group-type bb-current-group-' . esc_attr( $type_slug ) . '">' . $group_type . '</span>' : '<span class="group-visibility public">' . esc_html__( 'Public', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';

		} elseif ( 'hidden' == $group->status ) {

			$group_visibility = esc_html__( 'Hidden', 'buddyboss' );
			$type             = ! empty( $group_type ) ? '<span class="group-visibility hidden">' . $group_visibility . '</span> <span class="group-type bb-current-group-' . esc_attr( $type_slug ) . '">' . $group_type . '</span>' : '<span class="group-visibility hidden">' . esc_html__( 'Hidden', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';

		} elseif ( 'private' == $group->status ) {

			$group_visibility = esc_html__( 'Private', 'buddyboss' );
			$type             = ! empty( $group_type ) ? '<span class="group-visibility private">' . $group_visibility . '</span> <span class="group-type bb-current-group-' . esc_attr( $type_slug ) . '">' . $group_type . '</span>' : '<span class="group-visibility private">' . esc_html__( 'Private', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';

		} else {
			$type = ucwords( $group->status ) . ' ' . esc_html__( 'Group', 'buddyboss' );
		}
	} else {

		if ( 'public' == $group->status ) {
			$type = '<span class="group-visibility public">' . esc_html__( 'Public', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';
		} elseif ( 'hidden' == $group->status ) {
			$type = '<span class="group-visibility hidden">' . esc_html__( 'Hidden', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';
		} elseif ( 'private' == $group->status ) {
			$type = '<span class="group-visibility private">' . esc_html__( 'Private', 'buddyboss' ) . '</span> <span class="group-type">' . esc_html__( 'Group', 'buddyboss' ) . '</span>';
		} else {
			$type = ucwords( $group->status ) . ' ' . esc_html__( 'Group', 'buddyboss' );
		}
	}

	/**
	 * Filters the type for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $type  Type for the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_type', $type, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_type' ) && ! function_exists( 'bp_get_group_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_type()}.
	 *
	 * @deprecated Use bboss_get_group_type() instead.
	 */
	function bp_get_group_type( $group = false ) {
		return bboss_get_group_type( $group );
	}
}
// @bbwt-com-end compat-layer

/**
 * Output the status of the current group in the loop.
 *
 * @since BuddyPress 1.1.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_status( $group = false ) {
	echo esc_attr( bboss_get_group_status( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_status' ) && ! function_exists( 'bp_group_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_status()}.
	 *
	 * @deprecated Use bboss_group_status() instead.
	 */
	function bp_group_status( $group = false ) {
		return bboss_group_status( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the status of the current group in the loop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_status( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the status of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $status Status of the current group in the loop.
	 * @param object $group  Group object.
	 */
	return apply_filters( 'bp_get_group_status', $group->status, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_status' ) && ! function_exists( 'bp_get_group_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_status()}.
	 *
	 * @deprecated Use bboss_get_group_status() instead.
	 */
	function bp_get_group_status( $group = false ) {
		return bboss_get_group_status( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the status description of the current group in the loop.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_status_description( $group = false ) {
	echo esc_html( bboss_get_group_status_description( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_status_description' ) && ! function_exists( 'bp_group_status_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_status_description()}.
	 *
	 * @deprecated Use bboss_group_status_description() instead.
	 */
	function bp_group_status_description( $group = false ) {
		return bboss_group_status_description( $group );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the status description of the current group in the loop.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_status_description( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( 'public' == $group->status ) {
		$description = __( 'This group\'s content, including its members and activity, are visible to any site member.', 'buddyboss' );
	} elseif ( 'hidden' == $group->status ) {
		$description = __( 'This group and its content are only visible to members of the group.', 'buddyboss' );
	} elseif ( 'private' == $group->status ) {
		$description = __( 'This group\'s content is only visible to members of the group.', 'buddyboss' );
	} else {
		$description = ucwords( $group->status ) . ' ' . __( 'Group', 'buddyboss' );
	}

	/**
	 * Filters the status description of the current group in the loop.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $description Status description of the current group in the loop.
	 * @param object $group  Group object.
	 */
	return apply_filters( 'bp_get_group_status_description', $description, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_status_description' ) && ! function_exists( 'bp_get_group_status_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_status_description()}.
	 *
	 * @deprecated Use bboss_get_group_status_description() instead.
	 */
	function bp_get_group_status_description( $group = false ) {
		return bboss_get_group_status_description( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group avatar while in the groups loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *      See {@link bboss_get_group_avatar()} for description of arguments.
 * }
 */
function bboss_group_avatar( $args = '' ) {
	echo bboss_get_group_avatar( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_avatar' ) && ! function_exists( 'bp_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_avatar()}.
	 *
	 * @deprecated Use bboss_group_avatar() instead.
	 */
	function bp_group_avatar( $args = '' ) {
		return bboss_group_avatar( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get a group's avatar.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and return values.
	 *
	 * @param array|string $args {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see {@link bboss_core_fetch_avatar()}.
	 *
	 *     @type string   $alt     Default: 'Group logo of [group name]'.
	 *     @type string   $class   Default: 'avatar'.
	 *     @type string   $type    Default: 'full'.
	 *     @type int|bool $width   Default: false.
	 *     @type int|bool $height  Default: false.
	 *     @type bool     $id      Passed to `$css_id` parameter.
	 * }
	 * @return string Group avatar string.
	 */
function bboss_get_group_avatar( $args = '' ) {
	global $groups_template;

	// Bail if avatars are turned off.
	if ( bboss_disable_group_avatar_uploads() || ! bboss()->avatar->show_avatars ) {
		return false;
	}

	// Parse the arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'   => 'full',
			'width'  => false,
			'height' => false,
			'class'  => 'avatar',
			'id'     => false,
			/* translators: %s: group name. */
			'alt'    => sprintf( __( 'Group logo of %s', 'buddyboss' ), $groups_template->group->name ),
		)
	);

	// Fetch the avatar from the folder.
	$avatar = bboss_core_fetch_avatar(
		array(
			'item_id'    => $groups_template->group->id,
			'avatar_dir' => 'group-avatars',
			'object'     => 'group',
			'type'       => $r['type'],
			'alt'        => $r['alt'],
			'css_id'     => $r['id'],
			'class'      => $r['class'],
			'width'      => $r['width'],
			'height'     => $r['height'],
		)
	);

	// If No avatar found, provide some backwards compatibility.
	if ( empty( $avatar ) ) {
		$avatar = '<img src="' . esc_url( $groups_template->group->avatar_thumb ) . '" class="avatar" alt="' . esc_attr( $groups_template->group->name ) . '" />';
	}

	/**
	 * Filters the group avatar while in the groups loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $avatar HTML image element holding the group avatar.
	 * @param array  $r      Array of parsed arguments for the group avatar.
	 */
	return apply_filters( 'bp_get_group_avatar', $avatar, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_avatar' ) && ! function_exists( 'bp_get_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_avatar() instead.
	 */
	function bp_get_group_avatar( $args = '' ) {
		return bboss_get_group_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group avatar thumbnail while in the groups loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_avatar_thumb( $group = false ) {
	echo bboss_get_group_avatar_thumb( $group ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_avatar_thumb' ) && ! function_exists( 'bp_group_avatar_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_avatar_thumb()}.
	 *
	 * @deprecated Use bboss_group_avatar_thumb() instead.
	 */
	function bp_group_avatar_thumb( $group = false ) {
		return bboss_group_avatar_thumb( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the group avatar thumbnail while in the groups loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_avatar_thumb( $group = false ) {
	return bboss_get_group_avatar(
		array(
			'type' => 'thumb',
			'id'   => ! empty( $group->id ) ? $group->id : false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_avatar_thumb' ) && ! function_exists( 'bp_get_group_avatar_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_avatar_thumb()}.
	 *
	 * @deprecated Use bboss_get_group_avatar_thumb() instead.
	 */
	function bp_get_group_avatar_thumb( $group = false ) {
		return bboss_get_group_avatar_thumb( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the miniature group avatar thumbnail while in the groups loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_avatar_mini( $group = false ) {
	echo bboss_get_group_avatar_mini( $group ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_avatar_mini' ) && ! function_exists( 'bp_group_avatar_mini' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_avatar_mini()}.
	 *
	 * @deprecated Use bboss_group_avatar_mini() instead.
	 */
	function bp_group_avatar_mini( $group = false ) {
		return bboss_group_avatar_mini( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the miniature group avatar thumbnail while in the groups loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_avatar_mini( $group = false ) {
	return bboss_get_group_avatar(
		array(
			'type'   => 'thumb',
			'width'  => 30,
			'height' => 30,
			'id'     => ! empty( $group->id ) ? $group->id : false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_avatar_mini' ) && ! function_exists( 'bp_get_group_avatar_mini' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_avatar_mini()}.
	 *
	 * @deprecated Use bboss_get_group_avatar_mini() instead.
	 */
	function bp_get_group_avatar_mini( $group = false ) {
		return bboss_get_group_avatar_mini( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the group avatar URL.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param object|bool $group Optional. Group object. Default current group in loop.
 * @param string      $type  Optional. The type of the avatar ('full' or 'thumb'). Default 'full'.
 * @return string The avatar URL.
 */
function bboss_get_group_avatar_url( $group = false, $type = 'full' ) {
	$group_id = bboss_get_group_id( $group );

	if ( ! $group_id ) {
		return '';
	}

	return bboss_core_fetch_avatar(
		array(
			'type'    => $type,
			'object'  => 'group',
			'item_id' => $group_id,
			'html'    => false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_avatar_url' ) && ! function_exists( 'bp_get_group_avatar_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_avatar_url()}.
	 *
	 * @deprecated Use bboss_get_group_avatar_url() instead.
	 */
	function bp_get_group_avatar_url( $group = false, $type = 'full' ) {
		return bboss_get_group_avatar_url( $group, $type );
	}
}
// @bbwt-com-end compat-layer


/** Group cover photo *********************************************************/

/**
 * Should we use the group's cover photo header.
 *
 * @since BuddyPress 2.4.0
 *
 * @return bool True if the displayed user has a cover photo,
 *              False otherwise
 */
function bboss_group_use_cover_image_header() {
	return (bool) bboss_is_active( 'groups', 'cover_image' ) && ! bboss_disable_group_cover_image_uploads() && bboss_attachments_is_wp_version_supported();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_use_cover_image_header' ) && ! function_exists( 'bp_group_use_cover_image_header' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_use_cover_image_header()}.
	 *
	 * @deprecated Use bboss_group_use_cover_image_header() instead.
	 */
	function bp_group_use_cover_image_header() {
		return bboss_group_use_cover_image_header();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the group cover image URL.
 *
 * @since BuddyBoss 1.3.5
 * @since BuddyPress 5.0.0
 *
 * @param object|bool $group Optional. Group object. Default current group in loop.
 * @return string The cover image URL or empty string if not found.
 */
function bboss_get_group_cover_url( $group = false ) {
	$group_id = bboss_get_group_id( $group );

	if ( ! $group_id ) {
		return '';
	}

	$cover_url = bboss_attachments_get_attachment(
		'url',
		array(
			'object_dir' => 'groups',
			'item_id'    => $group_id,
		)
	);

	if ( ! $cover_url ) {
		return '';
	}

	return $cover_url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_cover_url' ) && ! function_exists( 'bp_get_group_cover_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_cover_url()}.
	 *
	 * @deprecated Use bboss_get_group_cover_url() instead.
	 */
	function bp_get_group_cover_url( $group = false ) {
		return bboss_get_group_cover_url( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'last active' string for the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.7.0 Added $args as a parameter.
 *
 * @param object|bool  $group Optional. Group object. Default: current group in loop.
 * @param array|string $args Optional. {@see bboss_get_group_last_active()}.
 */
function bboss_group_last_active( $group = false, $args = array() ) {
	echo esc_html( bboss_get_group_last_active( $group, $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_last_active' ) && ! function_exists( 'bp_group_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_last_active()}.
	 *
	 * @deprecated Use bboss_group_last_active() instead.
	 */
	function bp_group_last_active( $group = false, $args = array() ) {
		return bboss_group_last_active( $group, $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the 'last active' string for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.7.0 Added $args as a parameter.
	 *
	 * @param object|bool  $group Optional. Group object. Default: current group in loop.
	 * @param array|string $args {
	 *     Array of optional parameters.
	 *
	 *     @type bool $relative Optional. If true, returns relative activity date. eg. active 5 months ago.
	 *                          If false, returns active date value from database. Default: true.
	 * }
	 * @return string
	 */
function bboss_get_group_last_active( $group = false, $args = array() ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$r = bboss_parse_args(
		$args,
		array(
			'relative' => true,
		),
		'group_last_active'
	);

	$last_active = $group->last_activity;
	if ( ! $last_active ) {
		$last_active = bboss_groups_get_groupmeta( $group->id, 'last_activity' );
	}

	// We do not want relative time, so return now.
	// @todo Should the 'bp_get_group_last_active' filter be applied here?
	if ( ! $r['relative'] ) {
		return esc_attr( $last_active );
	}

	if ( empty( $last_active ) ) {
		return __( 'not yet active', 'buddyboss' );
	} else {

		/**
		 * Filters the 'last active' string for the current group in the loop.
		 *
		 * @since BuddyPress 1.0.0
		 * @since BuddyPress 2.5.0 Added the `$group` parameter.
		 *
		 * @param string $value Determined last active value for the current group.
		 * @param object $group Group object.
		 */
		return apply_filters( 'bp_get_group_last_active', bboss_core_time_since( $last_active ), $group );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_last_active' ) && ! function_exists( 'bp_get_group_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_last_active()}.
	 *
	 * @deprecated Use bboss_get_group_last_active() instead.
	 */
	function bp_get_group_last_active( $group = false, $args = array() ) {
		return bboss_get_group_last_active( $group, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the permalink for the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param BBoss_Groups_Group|null $group Optional. Group object. Default: current group in loop.
 */
function bboss_group_permalink( $group = null ) {
	echo esc_url( bboss_get_group_permalink( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_permalink' ) && ! function_exists( 'bp_group_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_permalink()}.
	 *
	 * @deprecated Use bboss_group_permalink() instead.
	 */
	function bp_group_permalink( $group = null ) {
		return bboss_group_permalink( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param BBoss_Groups_Group|null $group Optional. Group object. Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_permalink( $group = null ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the permalink for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Permalink for the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_permalink', trailingslashit( bboss_get_groups_directory_permalink() . bboss_get_group_slug( $group ) . '/' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_permalink' ) && ! function_exists( 'bp_get_group_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_permalink() instead.
	 */
	function bp_get_group_permalink( $group = null ) {
		return bboss_get_group_permalink( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output an HTML-formatted link for the current group in the loop.
 *
 * @since BuddyPress 2.9.0
 *
 * @param BBoss_Groups_Group|null $group Optional. Group object.
 *                                    Default: current group in loop.
 */
function bboss_group_link( $group = null ) {
	echo wp_kses_post( bboss_get_group_link( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_link' ) && ! function_exists( 'bp_group_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_link()}.
	 *
	 * @deprecated Use bboss_group_link() instead.
	 */
	function bp_group_link( $group = null ) {
		return bboss_group_link( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return an HTML-formatted link for the current group in the loop.
	 *
	 * @since BuddyPress 2.9.0
	 *
	 * @param BBoss_Groups_Group|null $group Optional. Group object.
	 *                                    Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_link( $group = null ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$link = sprintf(
		'<a href="%s" class="bp-group-home-link %s-home-link" data-bb-hp-group="%s">%s</a>',
		esc_url( bboss_get_group_permalink( $group ) ),
		esc_attr( bboss_get_group_slug( $group ) ),
		esc_attr( $group->id ),
		esc_html( bboss_get_group_name( $group ) )
	);

	/**
	 * Filters the HTML-formatted link for the current group in the loop.
	 *
	 * @since BuddyPress 2.9.0
	 *
	 * @param string          $value HTML-formatted link for the
	 *                               current group in the loop.
	 * @param BBoss_Groups_Group $group The current group object.
	 */
	return apply_filters( 'bp_get_group_link', $link, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_link' ) && ! function_exists( 'bp_get_group_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_link()}.
	 *
	 * @deprecated Use bboss_get_group_link() instead.
	 */
	function bp_get_group_link( $group = null ) {
		return bboss_get_group_link( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the permalink for the admin section of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_admin_permalink( $group = false ) {
	echo esc_url( bboss_get_group_admin_permalink( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_permalink' ) && ! function_exists( 'bp_group_admin_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_permalink()}.
	 *
	 * @deprecated Use bboss_group_admin_permalink() instead.
	 */
	function bp_group_admin_permalink( $group = false ) {
		return bboss_group_admin_permalink( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink for the admin section of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_admin_permalink( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the permalink for the admin section of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Permalink for the admin section of the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_admin_permalink', trailingslashit( bboss_get_group_permalink( $group ) . 'admin' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_admin_permalink' ) && ! function_exists( 'bp_get_group_admin_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_admin_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_admin_permalink() instead.
	 */
	function bp_get_group_admin_permalink( $group = false ) {
		return bboss_get_group_admin_permalink( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the slug for the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_slug( $group = false ) {
	echo esc_attr( bboss_get_group_slug( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_slug' ) && ! function_exists( 'bp_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_slug()}.
	 *
	 * @deprecated Use bboss_group_slug() instead.
	 */
	function bp_group_slug( $group = false ) {
		return bboss_group_slug( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the slug for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_slug( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the slug for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $slug  Slug for the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_slug', $group->slug, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_slug' ) && ! function_exists( 'bp_get_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_slug()}.
	 *
	 * @deprecated Use bboss_get_group_slug() instead.
	 */
	function bp_get_group_slug( $group = false ) {
		return bboss_get_group_slug( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the description for the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_description( $group = false ) {
	echo wp_kses_post( bboss_get_group_description( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_description' ) && ! function_exists( 'bp_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_description()}.
	 *
	 * @deprecated Use bboss_group_description() instead.
	 */
	function bp_group_description( $group = false ) {
		return bboss_group_description( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the description for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_description( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the description for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Description for the current group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_description', stripslashes( $group->description ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_description' ) && ! function_exists( 'bp_get_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_description()}.
	 *
	 * @deprecated Use bboss_get_group_description() instead.
	 */
	function bp_get_group_description( $group = false ) {
		return bboss_get_group_description( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the description for the current group in the loop, for use in a textarea.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_description_editable( $group = false ) {
	echo esc_textarea( bboss_get_group_description_editable( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_description_editable' ) && ! function_exists( 'bp_group_description_editable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_description_editable()}.
	 *
	 * @deprecated Use bboss_group_description_editable() instead.
	 */
	function bp_group_description_editable( $group = false ) {
		return bboss_group_description_editable( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink for the current group in the loop, for use in a textarea.
	 *
	 * 'bp_get_group_description_editable' does not have the formatting
	 * filters that 'bp_get_group_description' has, which makes it
	 * appropriate for "raw" editing.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_description_editable( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the permalink for the current group in the loop, for use in a textarea.
	 *
	 * 'bp_get_group_description_editable' does not have the formatting filters that
	 * 'bp_get_group_description' has, which makes it appropriate for "raw" editing.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $description Description for the current group in the loop.
	 * @param object $group       Group object.
	 */
	return apply_filters( 'bp_get_group_description_editable', $group->description, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_description_editable' ) && ! function_exists( 'bp_get_group_description_editable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_description_editable()}.
	 *
	 * @deprecated Use bboss_get_group_description_editable() instead.
	 */
	function bp_get_group_description_editable( $group = false ) {
		return bboss_get_group_description_editable( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the name for the current group in the loop, for use in a textbox.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_name_editable( $group = false ) {
	echo esc_attr( bboss_get_group_name_editable( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_name_editable' ) && ! function_exists( 'bp_group_name_editable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_name_editable()}.
	 *
	 * @deprecated Use bboss_group_name_editable() instead.
	 */
	function bp_group_name_editable( $group = false ) {
		return bboss_group_name_editable( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the permalink for the current group in the loop, for use in a textarea.
 *
 * 'bp_get_group_name_editable' does not have the formatting
 * filters that 'bp_get_group_name' has, which makes it
 * appropriate for "raw" editing.
 *
 * @since BuddyBoss 2.0.4
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 * @return string
 */
function bboss_get_group_name_editable( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the name of the current group in the loop.
	 *
	 * @since BuddyBoss 2.0.4
	 *
	 * @param string $name  Name of the current group in the loop.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_name_editable', $group->name, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_name_editable' ) && ! function_exists( 'bp_get_group_name_editable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_name_editable()}.
	 *
	 * @deprecated Use bboss_get_group_name_editable() instead.
	 */
	function bp_get_group_name_editable( $group = false ) {
		return bboss_get_group_name_editable( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output an excerpt of the group description.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group  Optional. The group being referenced.
 *                            Defaults to the group currently being
 *                            iterated on in the groups loop.
 * @param int         $length Optional. Length of returned string, including ellipsis.
 *                            Default: 225.
 */
function bboss_group_description_excerpt( $group = false, $length = 225 ) {
	echo wp_kses_post( bboss_get_group_description_excerpt( $group, $length ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_description_excerpt' ) && ! function_exists( 'bp_group_description_excerpt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_description_excerpt()}.
	 *
	 * @deprecated Use bboss_group_description_excerpt() instead.
	 */
	function bp_group_description_excerpt( $group = false, $length = 225 ) {
		return bboss_group_description_excerpt( $group, $length );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get an excerpt of a group description.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group  Optional. The group being referenced.
	 *                            Defaults to the group currently being
	 *                            iterated on in the groups loop.
	 * @param int         $length Optional. Length of returned string, including ellipsis.
	 *                            Default: 225.
	 * @return string Excerpt.
	 */
function bboss_get_group_description_excerpt( $group = false, $length = 225 ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the excerpt of a group description.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Excerpt of a group description.
	 * @param object $group Object for group whose description is made into an excerpt.
	 */
	return apply_filters( 'bp_get_group_description_excerpt', bboss_create_excerpt( $group->description, $length ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_description_excerpt' ) && ! function_exists( 'bp_get_group_description_excerpt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_description_excerpt()}.
	 *
	 * @deprecated Use bboss_get_group_description_excerpt() instead.
	 */
	function bp_get_group_description_excerpt( $group = false, $length = 225 ) {
		return bboss_get_group_description_excerpt( $group, $length );
	}
}
// @bbwt-com-end compat-layer



/**
 * Get an excerpt of a group description with view more link.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string      $excerpt  The group being referenced.
 * @param object|bool $group    The group being referenced.
 * @return string Excerpt.
 */
function bboss_get_group_description_excerpt_view_more( $excerpt, $group ) {
	$group_link = '... <a href="' . esc_url( bboss_get_group_permalink( $group ) ) . '" class="bb-more-link">' . esc_html__( 'View more', 'buddyboss' ) . '</a>';
	if ( bboss_is_single_item() && bboss_is_current_item( $group->slug ) ) {
		$group_link = '... <a href="#group-description-popup" class="bb-more-link show-action-popup">' . esc_html__( 'View more', 'buddyboss' ) . '</a>';
	}
	return bboss_create_excerpt( $excerpt, 120, array( 'ending' => $group_link ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_description_excerpt_view_more' ) && ! function_exists( 'bb_get_group_description_excerpt_view_more' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_description_excerpt_view_more()}.
	 *
	 * @deprecated Use bboss_get_group_description_excerpt_view_more() instead.
	 */
	function bb_get_group_description_excerpt_view_more( $excerpt, $group ) {
		return bboss_get_group_description_excerpt_view_more( $excerpt, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the status of the current group in the loop.
 *
 * Either 'Public' or 'Private'.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_public_status( $group = false ) {
	echo esc_attr( bboss_get_group_public_status( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_public_status' ) && ! function_exists( 'bp_group_public_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_public_status()}.
	 *
	 * @deprecated Use bboss_group_public_status() instead.
	 */
	function bp_group_public_status( $group = false ) {
		return bboss_group_public_status( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the status of the current group in the loop.
	 *
	 * Either 'Public' or 'Private'.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_public_status( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( $group->is_public ) {
		return __( 'Public', 'buddyboss' );
	} else {
		return __( 'Private', 'buddyboss' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_public_status' ) && ! function_exists( 'bp_get_group_public_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_public_status()}.
	 *
	 * @deprecated Use bboss_get_group_public_status() instead.
	 */
	function bp_get_group_public_status( $group = false ) {
		return bboss_get_group_public_status( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output whether the current group in the loop is public.
 *
 * No longer used in BuddyPress.
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_is_public( $group = false ) {
	echo esc_html( bboss_get_group_is_public( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_public' ) && ! function_exists( 'bp_group_is_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_public()}.
	 *
	 * @deprecated Use bboss_group_is_public() instead.
	 */
	function bp_group_is_public( $group = false ) {
		return bboss_group_is_public( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return whether the current group in the loop is public.
	 *
	 * No longer used in BuddyPress.
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return mixed
	 */
function bboss_get_group_is_public( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters whether the current group in the loop is public.
	 *
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param bool   $public True if the group is public.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_is_public', $group->is_public, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_is_public' ) && ! function_exists( 'bp_get_group_is_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_is_public()}.
	 *
	 * @deprecated Use bboss_get_group_is_public() instead.
	 */
	function bp_get_group_is_public( $group = false ) {
		return bboss_get_group_is_public( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the created date of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.7.0 Added $args as a parameter.
 *
 * @param object|bool  $group Optional. Group object. Default: current group in loop.
 * @param array|string $args  {@see bboss_get_group_date_created()}.
 */
function bboss_group_date_created( $group = false, $args = array() ) {
	echo esc_html( bboss_get_group_date_created( $group, $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_date_created' ) && ! function_exists( 'bp_group_date_created' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_date_created()}.
	 *
	 * @deprecated Use bboss_group_date_created() instead.
	 */
	function bp_group_date_created( $group = false, $args = array() ) {
		return bboss_group_date_created( $group, $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the created date of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.7.0 Added $args as a parameter.
	 *
	 * @param object|bool  $group Optional. Group object. Default: current group in loop.
	 * @param array|string $args {
	 *     Array of optional parameters.
	 *
	 *     @type bool $relative Optional. If true, returns relative created date. eg. active 5 months ago.
	 *                          If false, returns created date value from database. Default: true.
	 * }
	 * @return string
	 */
function bboss_get_group_date_created( $group = false, $args = array() ) {
	global $groups_template;

	$r = bboss_parse_args(
		$args,
		array(
			'relative' => true,
		),
		'group_date_created'
	);

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	// We do not want relative time, so return now.
	// @todo Should the 'bp_get_group_date_created' filter be applied here?
	if ( ! $r['relative'] ) {
		return esc_attr( $group->date_created );
	}

	/**
	 * Filters the created date of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Created date for the current group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_date_created', bboss_core_time_since( $group->date_created ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_date_created' ) && ! function_exists( 'bp_get_group_date_created' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_date_created()}.
	 *
	 * @deprecated Use bboss_get_group_date_created() instead.
	 */
	function bp_get_group_date_created( $group = false, $args = array() ) {
		return bboss_get_group_date_created( $group, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the username of the creator of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_creator_username( $group = false ) {
	echo esc_html( bboss_get_group_creator_username( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creator_username' ) && ! function_exists( 'bp_group_creator_username' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creator_username()}.
	 *
	 * @deprecated Use bboss_group_creator_username() instead.
	 */
	function bp_group_creator_username( $group = false ) {
		return bboss_group_creator_username( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the username of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_creator_username( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the username of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Username of the group creator.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_creator_username', bboss_core_get_user_displayname( $group->creator_id ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creator_username' ) && ! function_exists( 'bp_get_group_creator_username' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creator_username()}.
	 *
	 * @deprecated Use bboss_get_group_creator_username() instead.
	 */
	function bp_get_group_creator_username( $group = false ) {
		return bboss_get_group_creator_username( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the user ID of the creator of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_creator_id( $group = false ) {
	echo esc_attr( bboss_get_group_creator_id( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creator_id' ) && ! function_exists( 'bp_group_creator_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creator_id()}.
	 *
	 * @deprecated Use bboss_group_creator_id() instead.
	 */
	function bp_group_creator_id( $group = false ) {
		return bboss_group_creator_id( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the user ID of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return int
	 */
function bboss_get_group_creator_id( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the user ID of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param int $creator_id User ID of the group creator.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_creator_id', $group->creator_id, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creator_id' ) && ! function_exists( 'bp_get_group_creator_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creator_id()}.
	 *
	 * @deprecated Use bboss_get_group_creator_id() instead.
	 */
	function bp_get_group_creator_id( $group = false ) {
		return bboss_get_group_creator_id( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the permalink of the creator of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_creator_permalink( $group = false ) {
	echo esc_url( bboss_get_group_creator_permalink( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creator_permalink' ) && ! function_exists( 'bp_group_creator_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creator_permalink()}.
	 *
	 * @deprecated Use bboss_group_creator_permalink() instead.
	 */
	function bp_group_creator_permalink( $group = false ) {
		return bboss_group_creator_permalink( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_creator_permalink( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the permalink of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Permalink of the group creator.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_creator_permalink', bboss_core_get_user_domain( $group->creator_id ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creator_permalink' ) && ! function_exists( 'bp_get_group_creator_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creator_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_creator_permalink() instead.
	 */
	function bp_get_group_creator_permalink( $group = false ) {
		return bboss_get_group_creator_permalink( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether a user is the creator of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param BBoss_Groups_Group|null $group   Optional. Group object. Default: current group in loop.
 * @param int                  $user_id ID of the user.
 * @return bool
 */
function bboss_is_group_creator( $group = null, $user_id = 0 ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	return (bool) ( $group->creator_id == $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_creator' ) && ! function_exists( 'bp_is_group_creator' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_creator()}.
	 *
	 * @deprecated Use bboss_is_group_creator() instead.
	 */
	function bp_is_group_creator( $group = null, $user_id = 0 ) {
		return bboss_is_group_creator( $group, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the avatar of the creator of the current group in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 * @param array       $args {
 *     Array of optional arguments. See {@link bboss_get_group_creator_avatar()}
 *     for description.
 * }
 */
function bboss_group_creator_avatar( $group = false, $args = array() ) {
	echo bboss_get_group_creator_avatar( $group, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creator_avatar' ) && ! function_exists( 'bp_group_creator_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creator_avatar()}.
	 *
	 * @deprecated Use bboss_group_creator_avatar() instead.
	 */
	function bp_group_creator_avatar( $group = false, $args = array() ) {
		return bboss_group_creator_avatar( $group, $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the avatar of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @param array       $args {
	 *     Array of optional arguments. See {@link bboss_core_fetch_avatar()}
	 *     for detailed description of arguments.
	 *     @type string $type   Default: 'full'.
	 *     @type int    $width  Default: false.
	 *     @type int    $height Default: false.
	 *     @type int    $class  Default: 'avatar'.
	 *     @type string $id     Passed to 'css_id'. Default: false.
	 *     @type string $alt    Alt text. Default: 'Group creator profile
	 *                          photo of [user display name]'.
	 * }
	 * @return string
	 */
function bboss_get_group_creator_avatar( $group = false, $args = array() ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$r = bboss_parse_args(
		$args,
		array(
			'type'   => 'full',
			'width'  => false,
			'height' => false,
			'class'  => 'avatar',
			'id'     => false,
			/* translators: %s: member display name. */
			'alt'    => sprintf( __( 'Group organizer profile photo of %s', 'buddyboss' ), bboss_core_get_user_displayname( $group->creator_id ) ),
		),
		'group_creator_avatar'
	);
	extract( $r, EXTR_SKIP );

	$avatar = bboss_core_fetch_avatar(
		array(
			'item_id' => $group->creator_id,
			'type'    => $type,
			'css_id'  => $id,
			'class'   => $class,
			'width'   => $width,
			'height'  => $height,
			'alt'     => $alt,
		)
	);

	/**
	 * Filters the avatar of the creator of the current group in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $avatar Avatar of the group creator.
	 * @param object $group  Group object.
	 */
	return apply_filters( 'bp_get_group_creator_avatar', $avatar, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creator_avatar' ) && ! function_exists( 'bp_get_group_creator_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creator_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_creator_avatar() instead.
	 */
	function bp_get_group_creator_avatar( $group = false, $args = array() ) {
		return bboss_get_group_creator_avatar( $group, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the current user is the admin of the current group.
 *
 * Alias of {@link bboss_is_item_admin()}.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool
 */
function bboss_group_is_admin() {
	return bboss_is_item_admin();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_admin' ) && ! function_exists( 'bp_group_is_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_admin()}.
	 *
	 * @deprecated Use bboss_group_is_admin() instead.
	 */
	function bp_group_is_admin() {
		return bboss_group_is_admin();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the current user is a mod of the current group.
 *
 * Alias of {@link bboss_is_item_mod()}.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool
 */
function bboss_group_is_mod() {
	return bboss_is_item_mod();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_mod' ) && ! function_exists( 'bp_group_is_mod' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_mod()}.
	 *
	 * @deprecated Use bboss_group_is_mod() instead.
	 */
	function bp_group_is_mod() {
		return bboss_group_is_mod();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output markup listing group admins.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 * @todo there is always an organizer, why is there text for "No Admin"?
 */
function bboss_group_list_admins( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! empty( $group->admins ) ) { ?>
		<ul id="group-admins">
			<?php
			$i = 0;
			foreach ( (array) $group->admins as $admin ) {
				$i++;
				if ( $i > 3 ) {
					break;
				}
				?>
				<li>
					<a href="<?php echo esc_url( bboss_core_get_user_domain( $admin->user_id, $admin->user_nicename, $admin->user_login ) ); ?>" class="bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo esc_attr( bboss_core_get_user_displayname( $admin->user_id ) ); ?>">
					<?php
					echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
						array(
							'item_id' => $admin->user_id,
							'email'   => $admin->user_email,
							'alt'     => sprintf( // translators: Profile photo of %s.
								esc_html__(
									'Profile photo of %s',
									'buddyboss'
								),
								bboss_core_get_user_displayname( $admin->user_id )
							),
						)
					);
					?>
					</a>
				</li>
			<?php } ?>
			<?php
			if ( count( (array) $group->admins ) > 3 ) {
				$member_count = count( (array) $group->admins ) - 3;
				?>
				<li>
					<a href="<?php echo esc_url( bboss_get_group_permalink( $group ) . 'members' ); ?>" class="bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="+
						<?php
						$organizer_text = ( $member_count > 1 ) ? bboss_get_group_role_label( bboss_get_current_group_id(), 'organizer_plural_label_name' ) : bboss_get_group_role_label( bboss_get_current_group_id(), 'organizer_singular_label_name' );
						printf( '%s ' . esc_attr( $organizer_text ), esc_attr( $member_count ) );
						?>
						" aria-label="+
						<?php
						$organizer_text = ( $member_count > 1 ) ? bboss_get_group_role_label( bboss_get_current_group_id(), 'organizer_plural_label_name' ) : bboss_get_group_role_label( bboss_get_current_group_id(), 'organizer_singular_label_name' );
						printf( '%s ' . esc_attr( $organizer_text ), esc_attr( $member_count ) );
						?>
						">
						<span class="bb-icon-f bb-icon-ellipsis-h"></span>
					</a>
				</li>
			<?php } ?>
		</ul>
	<?php } else { ?>
		<span class="activity"><?php esc_html_e( 'No Organizers', 'buddyboss' ); ?></span>
	<?php } ?>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_list_admins' ) && ! function_exists( 'bp_group_list_admins' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_list_admins()}.
	 *
	 * @deprecated Use bboss_group_list_admins() instead.
	 */
	function bp_group_list_admins( $group = false ) {
		return bboss_group_list_admins( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output markup listing group parents.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_list_parents( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! empty( $group->parent_id ) ) {
		$parent_group      = bboss_groups_get_group( $group->parent_id );
		$group_type        = bboss_groups_get_group_type( $group->parent_id );
		$group_type_object = bboss_groups_get_group_type_object( $group_type );
		$group_type        = ( isset( $group_type_object ) && isset( $group_type_object->labels['singular_name'] ) ) ?: esc_html__( 'Subgroup of', 'buddyboss' );
		?>
		<dl class="parent-list">
			<dt class="parent-title"><?php echo esc_html( $group_type ); ?></dt>
			<dd class="group-list parent">
				<ul id="group-parent">
					<li>
						<a href="<?php bboss_group_permalink( $parent_group ); ?>" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo esc_attr( bboss_get_group_name( $parent_group ) ); ?>">
						<?php
						echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
							array(
								'item_id' => $parent_group->id,
								'object'  => 'group',
								/* translators: %s: group name. */
								'alt'     => sprintf( __( 'Group photo of %s', 'buddyboss' ), bboss_get_group_name( $parent_group ) ),
							)
						)
						?>
						</a>
					</li>
				</ul>
			</dd>
		</dl>

		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_list_parents' ) && ! function_exists( 'bp_group_list_parents' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_list_parents()}.
	 *
	 * @deprecated Use bboss_group_list_parents() instead.
	 */
	function bp_group_list_parents( $group = false ) {
		return bboss_group_list_parents( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output markup listing group mod.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in loop.
 */
function bboss_group_list_mods( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! empty( $group->mods ) ) :
		?>

		<ul id="group-mods">

			<?php foreach ( (array) $group->mods as $mod ) { ?>

				<li>
					<a href="<?php echo esc_url( bboss_core_get_user_domain( $mod->user_id, $mod->user_nicename, $mod->user_login ) ); ?>" class="bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo esc_attr( bboss_core_get_user_displayname( $mod->user_id ) ); ?>">
						<?php
						echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
							array(
								'item_id' => $mod->user_id,
								'email'   => $mod->user_email,
								'alt'     => sprintf(
									/* translators: %s: member display name. */
									__(
										'Profile photo of %s',
										'buddyboss'
									),
									bboss_core_get_user_displayname( $mod->user_id )
								),
							)
						);
						?>
					</a>
				</li>

			<?php } ?>

		</ul>

	<?php else : ?>

		<span class="activity"><?php esc_html_e( 'No Moderators', 'buddyboss' ); ?></span>

		<?php
	endif;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_list_mods' ) && ! function_exists( 'bp_group_list_mods' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_list_mods()}.
	 *
	 * @deprecated Use bboss_group_list_mods() instead.
	 */
	function bp_group_list_mods( $group = false ) {
		return bboss_group_list_mods( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return a list of user IDs for a group's admins.
 *
 * @since BuddyPress 1.5.0
 *
 * @param BBoss_Groups_Group|bool $group     Optional. The group being queried. Defaults
 *                                        to the current group in the loop.
 * @param string               $format    Optional. 'string' to get a comma-separated string,
 *                                        'array' to get an array.
 * @return mixed               $admin_ids A string or array of user IDs.
 */
function bboss_group_admin_ids( $group = false, $format = 'string' ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$admin_ids = array();

	if ( $group->admins ) {
		foreach ( $group->admins as $admin ) {
			$admin_ids[] = $admin->user_id;
		}
	}

	if ( 'string' == $format ) {
		$admin_ids = implode( ',', $admin_ids );
	}

	/**
	 * Filters a list of user IDs for a group's admins.
	 *
	 * This filter may return either an array or a comma separated string.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param array|string $admin_ids List of user IDs for a group's admins.
	 * @param object       $group     Group object.
	 */
	return apply_filters( 'bp_group_admin_ids', $admin_ids, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_ids' ) && ! function_exists( 'bp_group_admin_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_ids()}.
	 *
	 * @deprecated Use bboss_group_admin_ids() instead.
	 */
	function bp_group_admin_ids( $group = false, $format = 'string' ) {
		return bboss_group_admin_ids( $group, $format );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return a list of user IDs for a group's moderators.
 *
 * @since BuddyPress 1.5.0
 *
 * @param BBoss_Groups_Group|bool $group   Optional. The group being queried.
 *                                      Defaults to the current group in the loop.
 * @param string               $format  Optional. 'string' to get a comma-separated string,
 *                                      'array' to get an array.
 * @return mixed               $mod_ids A string or array of user IDs.
 */
function bboss_group_mod_ids( $group = false, $format = 'string' ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$mod_ids = array();

	if ( $group->mods ) {
		foreach ( $group->mods as $mod ) {
			$mod_ids[] = $mod->user_id;
		}
	}

	if ( 'string' == $format ) {
		$mod_ids = implode( ',', $mod_ids );
	}

	/**
	 * Filters a list of user IDs for a group's moderators.
	 *
	 * This filter may return either an array or a comma separated string.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param array|string $admin_ids List of user IDs for a group's moderators.
	 * @param object       $group     Group object.
	 */
	return apply_filters( 'bp_group_mod_ids', $mod_ids, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_mod_ids' ) && ! function_exists( 'bp_group_mod_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_mod_ids()}.
	 *
	 * @deprecated Use bboss_group_mod_ids() instead.
	 */
	function bp_group_mod_ids( $group = false, $format = 'string' ) {
		return bboss_group_mod_ids( $group, $format );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the permalink of the current group's Members page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_all_members_permalink() {
	echo esc_url( bboss_get_group_all_members_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_all_members_permalink' ) && ! function_exists( 'bp_group_all_members_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_all_members_permalink()}.
	 *
	 * @deprecated Use bboss_group_all_members_permalink() instead.
	 */
	function bp_group_all_members_permalink() {
		return bboss_group_all_members_permalink();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink of the Members page of the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_all_members_permalink( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the permalink of the Members page for the current group in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Permalink of the Members page for the current group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_all_members_permalink', trailingslashit( bboss_get_group_permalink( $group ) . 'members' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_all_members_permalink' ) && ! function_exists( 'bp_get_group_all_members_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_all_members_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_all_members_permalink() instead.
	 */
	function bp_get_group_all_members_permalink( $group = false ) {
		return bboss_get_group_all_members_permalink( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Display a Groups search form.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_group_search_form() {

	$action = bboss_displayed_user_domain() . bboss_get_groups_slug() . '/my-groups/search/';
	$label  = __( 'Filter Groups', 'buddyboss' );
	$name   = 'group-filter-box';

	$search_form_html = '<form action="' . esc_url( $action ) . '" id="group-search-form" method="post">
		<label for="' . $name . '" id="' . $name . '-label">' . $label . '</label>
		<input type="search" name="' . $name . '" id="' . $name . '" value="' . $value . '"' . $disabled . ' />

		' . wp_nonce_field( 'group-filter-box', '_wpnonce_group_filter', true, false ) . '
		</form>';

	echo apply_filters( 'bp_group_search_form', $search_form_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered search-form template (contains <form>/<input>); wp_kses_post() would strip the form controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_search_form' ) && ! function_exists( 'bp_group_search_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_search_form()}.
	 *
	 * @deprecated Use bboss_group_search_form() instead.
	 */
	function bp_group_search_form() {
		return bboss_group_search_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the displayed user has no groups.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 *
 * @return bool True if the displayed user has no groups, otherwise false.
 */
function bboss_group_show_no_groups_message() {
	if ( ! bboss_groups_total_groups_for_user( bboss_displayed_user_id() ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_no_groups_message' ) && ! function_exists( 'bp_group_show_no_groups_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_no_groups_message()}.
	 *
	 * @deprecated Use bboss_group_show_no_groups_message() instead.
	 */
	function bp_group_show_no_groups_message() {
		return bboss_group_show_no_groups_message();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the current page is a group activity permalink.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 *
 * @return bool True if this is a group activity permalink, otherwise false.
 */
function bboss_group_is_activity_permalink() {

	if ( ! bboss_is_single_item() || ! bboss_is_groups_component() || ! bboss_is_current_action( bboss_get_activity_slug() ) ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_activity_permalink' ) && ! function_exists( 'bp_group_is_activity_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_activity_permalink()}.
	 *
	 * @deprecated Use bboss_group_is_activity_permalink() instead.
	 */
	function bp_group_is_activity_permalink() {
		return bboss_group_is_activity_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the pagination HTML for a group loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_groups_pagination_links() {
	echo wp_kses_post( bboss_get_groups_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_pagination_links' ) && ! function_exists( 'bp_groups_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_pagination_links()}.
	 *
	 * @deprecated Use bboss_groups_pagination_links() instead.
	 */
	function bp_groups_pagination_links() {
		return bboss_groups_pagination_links();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the pagination HTML for a group loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_groups_pagination_links() {
	global $groups_template;

	/**
	 * Filters the pagination HTML for a group loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $pag_links HTML markup for the pagination links.
	 */
	return apply_filters( 'bp_get_groups_pagination_links', $groups_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_pagination_links' ) && ! function_exists( 'bp_get_groups_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_pagination_links()}.
	 *
	 * @deprecated Use bboss_get_groups_pagination_links() instead.
	 */
	function bp_get_groups_pagination_links() {
		return bboss_get_groups_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the "Viewing x-y of z groups" pagination message.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_groups_pagination_count() {
	echo esc_html( bboss_get_groups_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_pagination_count' ) && ! function_exists( 'bp_groups_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_pagination_count()}.
	 *
	 * @deprecated Use bboss_groups_pagination_count() instead.
	 */
	function bp_groups_pagination_count() {
		return bboss_groups_pagination_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the "Viewing x-y of z groups" pagination message.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_groups_pagination_count() {
	global $groups_template;

	$start_num = intval( ( $groups_template->pag_page - 1 ) * $groups_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $groups_template->pag_num - 1 ) > $groups_template->total_group_count ) ? $groups_template->total_group_count : $start_num + ( $groups_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $groups_template->total_group_count );

	/* translators: 1: number, 2: number, 3: number. */
	$message = sprintf( _n( 'Viewing 1 group', 'Viewing %1$s - %2$s of %3$s groups', $groups_template->total_group_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	/**
	 * Filters the "Viewing x-y of z groups" pagination message.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $message  "Viewing x-y of z groups" text.
	 * @param string $from_num Total amount for the low value in the range.
	 * @param string $to_num   Total amount for the high value in the range.
	 * @param string $total    Total amount of groups found.
	 */
	return apply_filters( 'bp_get_groups_pagination_count', $message, $from_num, $to_num, $total );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_pagination_count' ) && ! function_exists( 'bp_get_groups_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_groups_pagination_count() instead.
	 */
	function bp_get_groups_pagination_count() {
		return bboss_get_groups_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether groups auto-join is enabled.
 *
 * "Auto-join" is the toggle that determines whether users are joined to a
 * public group automatically when creating content in that group.
 *
 * @since BuddyPress 1.2.6
 *
 * @return bool
 */
function bboss_groups_auto_join() {

	/**
	 * Filters whether groups auto-join is enabled.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param bool $value Enabled status.
	 */
	return apply_filters( 'bp_groups_auto_join', (bool) bboss()->groups->auto_join );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_auto_join' ) && ! function_exists( 'bp_groups_auto_join' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_auto_join()}.
	 *
	 * @deprecated Use bboss_groups_auto_join() instead.
	 */
	function bp_groups_auto_join() {
		return bboss_groups_auto_join();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total member count for a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object. Default: current group in loop.
 */
function bboss_group_total_members( $group = false ) {
	echo esc_html( bboss_get_group_total_members( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_total_members' ) && ! function_exists( 'bp_group_total_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_total_members()}.
	 *
	 * @deprecated Use bboss_group_total_members() instead.
	 */
	function bp_group_total_members( $group = false ) {
		return bboss_group_total_members( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the total member count for a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return int
	 */
function bboss_get_group_total_members( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the total member count for a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param int    $total_member_count Total member count for a group.
	 * @param object $group              Group object.
	 */
	return apply_filters( 'bp_get_group_total_members', $group->total_member_count, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_total_members' ) && ! function_exists( 'bp_get_group_total_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_total_members()}.
	 *
	 * @deprecated Use bboss_get_group_total_members() instead.
	 */
	function bp_get_group_total_members( $group = false ) {
		return bboss_get_group_total_members( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the "x members" count string for a group.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_group_member_count() {
	echo esc_html( bboss_get_group_member_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_count' ) && ! function_exists( 'bp_group_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_count()}.
	 *
	 * @deprecated Use bboss_group_member_count() instead.
	 */
	function bp_group_member_count() {
		return bboss_group_member_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the "x members" count string for a group.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string
	 */
function bboss_get_group_member_count() {
	global $groups_template;

	if ( isset( $groups_template->group->total_member_count ) ) {
		$count = (int) $groups_template->group->total_member_count;
	} else {
		$count = 0;
	}

	/* translators: %s: number. */
	$count_string = sprintf( _n( '%s member', '%s members', $count, 'buddyboss' ), bboss_core_number_format( $count ) );

	/**
	 * Filters the "x members" count string for a group.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $count_string The "x members" count string for a group.
	 */
	return apply_filters( 'bp_get_group_member_count', $count_string );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_count' ) && ! function_exists( 'bp_get_group_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_count()}.
	 *
	 * @deprecated Use bboss_get_group_member_count() instead.
	 */
	function bp_get_group_member_count() {
		return bboss_get_group_member_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL of the Forum page of the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_forum_permalink() {
	echo esc_url( bboss_get_group_forum_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_forum_permalink' ) && ! function_exists( 'bp_group_forum_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_forum_permalink()}.
	 *
	 * @deprecated Use bboss_group_forum_permalink() instead.
	 */
	function bp_group_forum_permalink() {
		return bboss_group_forum_permalink();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the URL of the Forum page of a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in loop.
	 * @return string
	 */
function bboss_get_group_forum_permalink( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the URL of the Forum page of a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL permalink for the Forum Page.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_forum_permalink', trailingslashit( bboss_get_group_permalink( $group ) . 'forum' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_forum_permalink' ) && ! function_exists( 'bp_get_group_forum_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_forum_permalink()}.
	 *
	 * @deprecated Use bboss_get_group_forum_permalink() instead.
	 */
	function bp_get_group_forum_permalink( $group = false ) {
		return bboss_get_group_forum_permalink( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether forums are enabled for a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object. Default: current group in loop.
 * @return bool
 */
function bboss_group_is_forum_enabled( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! empty( $group->enable_forum ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_forum_enabled' ) && ! function_exists( 'bp_group_is_forum_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_forum_enabled()}.
	 *
	 * @deprecated Use bboss_group_is_forum_enabled() instead.
	 */
	function bp_group_is_forum_enabled( $group = false ) {
		return bboss_group_is_forum_enabled( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' attribute for the group forums settings UI.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_forum_setting( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( $group->enable_forum ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_forum_setting' ) && ! function_exists( 'bp_group_show_forum_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_forum_setting()}.
	 *
	 * @deprecated Use bboss_group_show_forum_setting() instead.
	 */
	function bp_group_show_forum_setting( $group = false ) {
		return bboss_group_show_forum_setting( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' attribute for a given status in the settings UI.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string      $setting Group status. 'public', 'private', 'hidden'.
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_status_setting( $setting, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( $setting == $group->status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_status_setting' ) && ! function_exists( 'bp_group_show_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_status_setting() instead.
	 */
	function bp_group_show_status_setting( $setting, $group = false ) {
		return bboss_group_show_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given invite_status on the group create/admin screens
 *
 * @since BuddyPress 1.5.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_invite_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$invite_status = bboss_group_get_invite_status( $group_id );

	if ( $setting == $invite_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_invite_status_setting' ) && ! function_exists( 'bp_group_show_invite_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_invite_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_invite_status_setting() instead.
	 */
	function bp_group_show_invite_status_setting( $setting, $group = false ) {
		return bboss_group_show_invite_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the invite status of a group.
 *
 * 'invite_status' became part of BuddyPress in BP 1.5. In order to provide
 * backward compatibility with earlier installations, groups without a status
 * set will default to 'members', ie all members in a group can send
 * invitations. Filter 'bp_group_invite_status_fallback' to change this
 * fallback behavior.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group invite status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_invite_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$invite_status = bboss_groups_get_groupmeta( $group_id, 'invite_status' );

	// Backward compatibility. When 'invite_status' is not set, fall back to a default value.
	if ( ! $invite_status ) {
		$allowed_invite_status = bboss_groups_get_settings_status( 'invite' );
		$invite_status         = bboss_groups_settings_default_fallback( 'invite', current( $allowed_invite_status ) );
	}

	/**
	 * Filters the invite status of a group.
	 *
	 * Invite status in this case means who from the group can send invites.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $invite_status Membership level needed to send an invite.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_invite_status', $invite_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_invite_status' ) && ! function_exists( 'bp_group_get_invite_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_invite_status()}.
	 *
	 * @deprecated Use bboss_group_get_invite_status() instead.
	 */
	function bp_group_get_invite_status( $group_id = false ) {
		return bboss_group_get_invite_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given activity_feed_status on the group create/admin screens
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_activity_feed_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$activity_feed_status = bboss_group_get_activity_feed_status( $group_id );

	if ( $setting == $activity_feed_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_activity_feed_status_setting' ) && ! function_exists( 'bp_group_show_activity_feed_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_activity_feed_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_activity_feed_status_setting() instead.
	 */
	function bp_group_show_activity_feed_status_setting( $setting, $group = false ) {
		return bboss_group_show_activity_feed_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the activity feed status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose activity feed status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group invite status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_activity_feed_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$activity_feed_status = bboss_groups_get_groupmeta( $group_id, 'activity_feed_status' );

	// Backward compatibility. When 'invite_status' is not set, fall back to a default value.
	if ( ! $activity_feed_status ) {
		$allowed_activity_feed_status = bboss_groups_get_settings_status( 'activity_feed' );
		$activity_feed_status         = bboss_groups_settings_default_fallback( 'activity_feed', current( $allowed_activity_feed_status ) );
	}

	/**
	 * Filters the invite status of a group.
	 *
	 * Activity feed status in this case means who from the group can send invites.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $activity_feed_status Membership level needed to send an invite.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_activity_feed_status', $activity_feed_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_activity_feed_status' ) && ! function_exists( 'bp_group_get_activity_feed_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_activity_feed_status()}.
	 *
	 * @deprecated Use bboss_group_get_activity_feed_status() instead.
	 */
	function bp_group_get_activity_feed_status( $group_id = false ) {
		return bboss_group_get_activity_feed_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given album_status on the group create/admin screens
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_albums_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$album_status = bboss_group_get_album_status( $group_id );

	if ( $setting == $album_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_albums_status_setting' ) && ! function_exists( 'bp_group_show_albums_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_albums_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_albums_status_setting() instead.
	 */
	function bp_group_show_albums_status_setting( $setting, $group = false ) {
		return bboss_group_show_albums_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the album status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group album status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_album_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$album_status = bboss_groups_get_groupmeta( $group_id, 'album_status' );

	// Backward compatibility. When 'album_status' is not set, fall back to a default value.
	if ( ! $album_status ) {
		$allowed_album_status = bboss_groups_get_settings_status( 'album' );
		$album_status         = bboss_groups_settings_default_fallback( 'album', current( $allowed_album_status ) );
	}

	/**
	 * Filters the album status of a group.
	 *
	 * Invite status in this case means who from the group can send invites.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $album_status Membership level needed to manage albums.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_album_status', $album_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_album_status' ) && ! function_exists( 'bp_group_get_album_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_album_status()}.
	 *
	 * @deprecated Use bboss_group_get_album_status() instead.
	 */
	function bp_group_get_album_status( $group_id = false ) {
		return bboss_group_get_album_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given media_status on the group create/admin screens
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_media_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$media_status = bboss_group_get_media_status( $group_id );

	if ( $setting == $media_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_media_status_setting' ) && ! function_exists( 'bp_group_show_media_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_media_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_media_status_setting() instead.
	 */
	function bp_group_show_media_status_setting( $setting, $group = false ) {
		return bboss_group_show_media_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Output the 'checked' value, if needed, for a given document_status on the group create/admin screens
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_document_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$document_status = bboss_group_get_document_status( $group_id );

	if ( $setting === $document_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_document_status_setting' ) && ! function_exists( 'bp_group_show_document_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_document_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_document_status_setting() instead.
	 */
	function bp_group_show_document_status_setting( $setting, $group = false ) {
		return bboss_group_show_document_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given video_status on the group create/admin screens
 *
 * @since BuddyBoss 1.7.0
 *
 * @param string      $setting The setting you want to check against ('members',
 *                             'mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_video_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$video_status = bboss_group_get_video_status( $group_id );

	if ( $setting === $video_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_video_status_setting' ) && ! function_exists( 'bp_group_show_video_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_video_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_video_status_setting() instead.
	 */
	function bp_group_show_video_status_setting( $setting, $group = false ) {
		return bboss_group_show_video_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Get the media status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group album status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_media_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$media_status = bboss_groups_get_groupmeta( $group_id, 'media_status' );

	// Backward compatibility. When 'media_status' is not set, fall back to a default value.
	if ( ! $media_status ) {
		$allowed_media_status = bboss_groups_get_settings_status( 'media' );
		$media_status         = bboss_groups_settings_default_fallback( 'media', current( $allowed_media_status ) );
	}

	/**
	 * Filters the album status of a group.
	 *
	 * Invite status in this case means who from the group can send invites.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $media_status Membership level needed to manage albums.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_media_status', $media_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_media_status' ) && ! function_exists( 'bp_group_get_media_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_media_status()}.
	 *
	 * @deprecated Use bboss_group_get_media_status() instead.
	 */
	function bp_group_get_media_status( $group_id = false ) {
		return bboss_group_get_media_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Get the media status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group album status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_document_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$document_status = bboss_groups_get_groupmeta( $group_id, 'document_status' );

	// Backward compatibility. When 'media_status' is not set, fall back to a default value.
	if ( ! $document_status ) {
		$allowed_document_status = bboss_groups_get_settings_status( 'document' );
		$document_status         = bboss_groups_settings_default_fallback( 'document', current( $allowed_document_status ) );
	}

	/**
	 * Filters the album status of a group.
	 *
	 * Invite status in this case means who from the group can send invites.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $media_status Membership level needed to manage albums.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_document_status', $document_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_document_status' ) && ! function_exists( 'bp_group_get_document_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_document_status()}.
	 *
	 * @deprecated Use bboss_group_get_document_status() instead.
	 */
	function bp_group_get_document_status( $group_id = false ) {
		return bboss_group_get_document_status( $group_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Get the parent group ID for a specific group.
 *
 * To return the parent group regardless of visibility, leave the $user_id
 * parameter empty. To return the parent only when visible to a specific user,
 * specify a $user_id.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id ID of the group.
 * @param int|bool $user_id  ID of a user to check group visibility for.
 * @param string   $context  See bboss_include_group_by_context() for description.
 *
 * @return int ID of parent group.
 */
function bboss_get_parent_group_id( $group_id = false, $user_id = false, $context = 'normal' ) {
	if ( false === $group_id ) {
		$group_id = bboss_get_current_group_id();
		if ( ! $group_id ) {
			// If we can't resolve the group_id, don't proceed.
			return 0;
		}
	}

	$group     = bboss_groups_get_group( $group_id );
	$parent_id = $group->parent_id;

	// If the user is specified, is the parent group visible to that user?
	// @TODO: This could make use of group visibility when available.
	if ( false !== $user_id && ! bboss_user_can( $user_id, 'bp_moderate' ) ) {
		$parent_group = bboss_groups_get_group( $parent_id );
		if ( ! bboss_include_group_by_context( $parent_group, $user_id, $context ) ) {
			$parent_id = 0;
		}
	}

	return (int) $parent_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_parent_group_id' ) && ! function_exists( 'bp_get_parent_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_parent_group_id()}.
	 *
	 * @deprecated Use bboss_get_parent_group_id() instead.
	 */
	function bp_get_parent_group_id( $group_id = false, $user_id = false, $context = 'normal' ) {
		return bboss_get_parent_group_id( $group_id, $user_id, $context );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get an array of possible parent group ids for a specific group and user.
 *
 * To be a candidate for group parenthood, the group cannot be a descendent of
 * this group, and the user must be allowed to create child groups in that group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param  int|bool $group_id ID of the group.
 * @param  int|bool $user_id  ID of a user to check group visibility for.
 *
 * @return array Array of group objects.
 */
function bboss_get_possible_parent_groups( $group_id = false, $user_id = false ) {
	/*
	 * Passing a group id of 0 would find all top-level groups, which could be
	 * intentional. We only try to find the current group when the $group_id is false.
	 */
	if ( false === $group_id ) {
		$group_id = bboss_get_current_group_id();
		if ( ! $group_id ) {
			// If we can't resolve the group_id, don't proceed with a zero value.
			return array();
		}
	}

	if ( false === $user_id ) {
		$user_id = bboss_loggedin_user_id();
		if ( ! $user_id ) {
			// If we can't resolve the user_id, don't proceed with a zero value.
			return array();
		}
	}

	if ( bboss_user_can( $user_id, 'bp_moderate' ) ) {
		$user_id = false;
	}

	// First, get a list of descendants (don't pass a user id--we want them all).
	$descendants = bboss_get_descendent_groups( $group_id );
	$exclude_ids = wp_list_pluck( $descendants, 'id' );
	// Also exclude the current group.
	$exclude_ids[] = $group_id;
	$args          = array();
	$args          = bboss_parse_args(
		$args,
		array(
			'orderby'         => 'name',
			'order'           => 'ASC',
			'populate_extras' => false,
			'exclude'         => $exclude_ids, // Exclude descendants and this group.
			'show_hidden'     => true,
			'per_page'        => false, // Do not limit the number returned.
			'page'            => false, // Do not limit the number returned.
			'user_id'         => $user_id, // get loggedin users groups
		),
		'get_possible_parent_groups'
	);

	$possible_parents = bboss_groups_get_groups( $args );

	return $possible_parents['groups'];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_possible_parent_groups' ) && ! function_exists( 'bp_get_possible_parent_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_possible_parent_groups()}.
	 *
	 * @deprecated Use bboss_get_possible_parent_groups() instead.
	 */
	function bp_get_possible_parent_groups( $group_id = false, $user_id = false ) {
		return bboss_get_possible_parent_groups( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get all groups that are descendants of a specific group.
 *
 * To return all descendent groups, leave the $user_id parameter empty. To return
 * only those child groups visible to a specific user, specify a $user_id.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int|bool $group_id ID of the group.
 * @param int|bool $user_id  ID of a user to check group visibility for.
 * @param string   $context  See bboss_include_group_by_context() for description.
 *
 * @return array Array of group objects.
 */
function bboss_get_descendent_groups( $group_id = false, $user_id = false, $context = 'normal' ) {
	/*
	 * Passing a group id of 0 would find all top-level groups, which could be
	 * intentional. We only try to find the current group when the $group_id is false.
	 */
	if ( false === $group_id ) {
		$group_id = bboss_get_current_group_id();
		if ( ! $group_id ) {
			// If we can't resolve the group_id, don't proceed with a zero value.
			return array();
		}
	}

	// Prepare the return set.
	$groups = array();
	// If a user ID has been specified, we filter hidden groups accordingly.
	$filter = ( false !== $user_id && ! bboss_user_can( $user_id, 'bp_moderate' ) );

	// Start from the group specified.
	$parents     = array( $group_id );
	$descendants = array();

	// We work down the tree until no new children are found.
	// while ( $parents ) {
		// Fetch all child groups.
		$child_args = array(
			'parent_id'   => $parents,
			'show_hidden' => true,
			'per_page'    => false,
			'page'        => false,
		);
		$children   = bboss_groups_get_groups( $child_args );

		// Reset parents array to rebuild for next round.
		$parents = array();
		foreach ( $children['groups'] as $group ) {
			if ( $filter ) {
				if ( bboss_include_group_by_context( $group, $user_id, $context ) ) {
					$groups[]  = $group;
					$parents[] = $group->id;
				}
			} else {
				$groups[]  = $group;
				$parents[] = $group->id;
			}
		}
		// }

		return $groups;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_descendent_groups' ) && ! function_exists( 'bp_get_descendent_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_descendent_groups()}.
	 *
	 * @deprecated Use bboss_get_descendent_groups() instead.
	 */
	function bp_get_descendent_groups( $group_id = false, $user_id = false, $context = 'normal' ) {
		return bboss_get_descendent_groups( $group_id, $user_id, $context );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether a group should be included in results sets for a
 * user in a specific context.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param object|bool $group   BBoss_Groups_Group object to check.
 * @param int|bool    $user_id ID of a user to check group visibility for.
 * @param string      $context 'normal' filters hidden groups only that the user doesn't belong to.
 *                             'activity' includes only groups for which the user should see
 *                             the activity streams.
 *                             'exclude_hidden' filters all hidden groups out (for directories).
 *
 * @return bool True if group meets context requirements.
 */
function bboss_include_group_by_context( $group = false, $user_id = false, $context = 'normal' ) {
	$include = false;
	if ( ! isset( $group->id ) ) {
		return $include;
	}

	if ( current_user_can( 'bp_moderate' ) ) {
		$include = true;
	}

	/*
	 * 'exclude_hidden' is useful on directories, where hidden groups
	 * are excluded by BP.
	 */
	if ( 'exclude_hidden' == $context ) {
		if ( 'hidden' != $group->status ) {
			$include = true;
		}
		/*
		 * 'activity' includes only groups for which the user can view the activity streams.
		 */
	} elseif ( 'activity' == $context ) {
		// For activity stream inclusion, require public status or membership.
		if ( 'public' == $group->status || bboss_groups_is_user_member( $user_id, $group->id ) ) {
			$include = true;
		}
		/*
		 * 'mygroups' is useful on user-specific directories, where only groups the
		 * user belongs to are returned, and the group status is irrelevant.
		 */
	} elseif ( 'mygroups' == $context ) {
		if ( bboss_groups_is_user_member( $user_id, $group->id ) ) {
			$include = true;
		}
	} elseif ( 'normal' == $context ) {
		if ( 'hidden' != $group->status || bboss_groups_is_user_member( $user_id, $group->id ) ) {
			$include = true;
		}
	}

	/**
	 * Filters whether this group should be included for this user and context combination.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param bool            $include Whether to include this group.
	 * @param BBoss_Groups_Group $group   The group object in question.
	 * @param int             $user_id ID of user to check.
	 * @param string          $user_id Current context.
	 */
	return apply_filters( 'bp_include_group_by_context', $include, $group, $user_id, $context );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_include_group_by_context' ) && ! function_exists( 'bp_include_group_by_context' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_include_group_by_context()}.
	 *
	 * @deprecated Use bboss_include_group_by_context() instead.
	 */
	function bp_include_group_by_context( $group = false, $user_id = false, $context = 'normal' ) {
		return bboss_include_group_by_context( $group, $user_id, $context );
	}
}
// @bbwt-com-end compat-layer


/**
 * Can a user send invitations in the specified group?
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 2.2.0 Added the $user_id parameter.
 *
 * @param int $group_id The group ID to check.
 * @param int $user_id  The user ID to check.
 * @return bool
 */
function bboss_groups_user_can_send_invites( $group_id = 0, $user_id = 0 ) {
	$can_send_invites = false;
	$invite_status    = false;

	// If $user_id isn't specified, we check against the logged-in user.
	if ( ! $user_id ) {
		$user_id = bboss_loggedin_user_id();
	}

	// If $group_id isn't specified, use existing one if available.
	if ( ! $group_id ) {
		$group_id = bboss_get_current_group_id();
	}

	if ( $user_id ) {
		$can_send_invites = bboss_user_can( $user_id, 'groups_send_invitation', array( 'group_id' => $group_id ) );
	}

	/**
	 * Filters whether a user can send invites in a group.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.2.0 Added the $user_id parameter.
	 *
	 * @param bool $can_send_invites Whether the user can send invites
	 * @param int  $group_id         The group ID being checked
	 * @param bool $invite_status    The group's current invite status
	 * @param int  $user_id          The user ID being checked
	 */
	return apply_filters( 'bp_groups_user_can_send_invites', $can_send_invites, $group_id, $invite_status, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_user_can_send_invites' ) && ! function_exists( 'bp_groups_user_can_send_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_user_can_send_invites()}.
	 *
	 * @deprecated Use bboss_groups_user_can_send_invites() instead.
	 */
	function bp_groups_user_can_send_invites( $group_id = 0, $user_id = 0 ) {
		return bboss_groups_user_can_send_invites( $group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Since BuddyPress 1.0, this generated the group settings admin/member screen.
 * As of BuddyPress 1.5 (r4489), and because this function outputs HTML, it was moved into /bp-default/groups/single/admin.php.
 *
 * @deprecated 1.5
 * @deprecated No longer used.
 * @since BuddyPress 1.0.0
 * @todo Remove in 1.4
 *
 * @param bool $admin_list
 * @param bool $group
 */
function bboss_group_admin_memberlist( $admin_list = false, $group = false ) {
	global $groups_template;

	_deprecated_function( __FUNCTION__, '1.5', 'No longer used. See /bp-default/groups/single/admin.php' );

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( $admins = bboss_groups_get_group_admins( $group->id ) ) :
		?>

		<ul id="admins-list" class="item-list
		<?php
		if ( ! empty( $admin_list ) ) :
			?>
			 single-line<?php endif; ?>">

		<?php foreach ( (array) $admins as $admin ) { ?>

			<?php if ( ! empty( $admin_list ) ) : ?>

			<li>

				<?php
				echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
					array(
						'item_id' => $admin->user_id,
						'type'    => 'thumb',
						'width'   => 30,
						'height'  => 30,
						'alt'     => sprintf(
							/* translators: %s: member display name. */
							__(
								'Profile photo of %s',
								'buddyboss'
							),
							bboss_core_get_user_displayname( $admin->user_id )
						),
					)
				);
				?>

				<h5>

					<?php echo wp_kses_post( bboss_core_get_userlink( $admin->user_id ) ); ?>

					<span class="small">
						<a class="button confirm admin-demote-to-member" href="<?php bboss_group_member_demote_link( $admin->user_id ); ?>"><?php esc_html_e( 'Demote to member', 'buddyboss' ); ?></a>
					</span>
				</h5>
			</li>

			<?php else : ?>

			<li>

				<?php
				echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
					array(
						'item_id' => $admin->user_id,
						'type'    => 'thumb',
						'alt'     => sprintf(
							/* translators: %s: member display name. */
							__(
								'Profile photo of %s',
								'buddyboss'
							),
							bboss_core_get_user_displayname( $admin->user_id )
						),
					)
				);
				?>

				<h5><?php echo wp_kses_post( bboss_core_get_userlink( $admin->user_id ) ); ?></h5>
				<span class="activity">
					<?php /* translators: %s: human-readable time since joining. */ echo esc_html( bboss_core_get_last_activity( strtotime( $admin->date_modified ), __( 'joined %s', 'buddyboss' ) ) ); ?>
				</span>

				<?php if ( bboss_is_active( 'friends' ) ) : ?>

					<div class="action">

						<?php bboss_add_friend_button( $admin->user_id ); ?>

					</div>

				<?php endif; ?>

			</li>

				<?php
			endif;
		}
		?>

		</ul>

	<?php else : ?>

		<div id="message" class="info">
			<p><?php esc_html_e( 'This group has no organizers', 'buddyboss' ); ?></p>
		</div>

		<?php
	endif;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_memberlist' ) && ! function_exists( 'bp_group_admin_memberlist' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_memberlist()}.
	 *
	 * @deprecated Use bboss_group_admin_memberlist() instead.
	 */
	function bp_group_admin_memberlist( $admin_list = false, $group = false ) {
		return bboss_group_admin_memberlist( $admin_list, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Generate the HTML for a list of group moderators.
 *
 * No longer used.
 *
 * @todo Deprecate.
 *
 * @param bool $admin_list
 * @param bool $group
 */
function bboss_group_mod_memberlist( $admin_list = false, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( $group_mods = bboss_groups_get_group_mods( $group->id ) ) {
		?>

		<ul id="mods-list" class="item-list
		<?php
		if ( $admin_list ) {
			?>
			 single-line<?php } ?>">

		<?php foreach ( (array) $group_mods as $mod ) { ?>

			<?php if ( ! empty( $admin_list ) ) { ?>

			<li>

				<?php
				echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
					array(
						'item_id' => $mod->user_id,
						'type'    => 'thumb',
						'width'   => 30,
						'height'  => 30,
						'alt'     => sprintf(
							/* translators: %s: member display name. */
							__(
								'Profile photo of %s',
								'buddyboss'
							),
							bboss_core_get_user_displayname( $mod->user_id )
						),
					)
				);
				?>

				<h5>
					<?php echo wp_kses_post( bboss_core_get_userlink( $mod->user_id ) ); ?>

					<span class="small">
						<a href="<?php bboss_group_member_promote_admin_link( array( 'user_id' => $mod->user_id ) ); ?>" class="button confirm mod-promote-to-admin"><?php esc_html_e( 'Promote to co-organizer', 'buddyboss' ); ?></a>
						<a class="button confirm mod-demote-to-member" href="<?php bboss_group_member_demote_link( $mod->user_id ); ?>"><?php esc_html_e( 'Demote to member', 'buddyboss' ); ?></a>
					</span>
				</h5>
			</li>

			<?php } else { ?>

			<li>

				<?php
				echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
					array(
						'item_id' => $mod->user_id,
						'type'    => 'thumb',
						'alt'     => sprintf(
							/* translators: %s: member display name. */
							__(
								'Profile photo of %s',
								'buddyboss'
							),
							bboss_core_get_user_displayname( $mod->user_id )
						),
					)
				);
				?>

				<h5><?php echo wp_kses_post( bboss_core_get_userlink( $mod->user_id ) ); ?></h5>

				<span class="activity"><?php /* translators: %s: human-readable time since joining. */ echo esc_html( bboss_core_get_last_activity( strtotime( $mod->date_modified ), __( 'joined %s', 'buddyboss' ) ) ); ?></span>

				<?php if ( bboss_is_active( 'friends' ) ) : ?>

					<div class="action">
						<?php bboss_add_friend_button( $mod->user_id ); ?>
					</div>

				<?php endif; ?>

			</li>

			<?php } ?>
		<?php } ?>

		</ul>

	<?php } else { ?>

		<div id="message" class="info">
			<p><?php esc_html_e( 'This group has no moderators', 'buddyboss' ); ?></p>
		</div>

		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_mod_memberlist' ) && ! function_exists( 'bp_group_mod_memberlist' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_mod_memberlist()}.
	 *
	 * @deprecated Use bboss_group_mod_memberlist() instead.
	 */
	function bp_group_mod_memberlist( $admin_list = false, $group = false ) {
		return bboss_group_mod_memberlist( $admin_list, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether a group has moderators.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object. Default: current group in loop.
 * @return array Info about group admins (user_id + date_modified).
 */
function bboss_group_has_moderators( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters whether a group has moderators.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param array  $value Array of user IDs who are a moderator of the provided group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_group_has_moderators', bboss_groups_get_group_mods( $group->id ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_has_moderators' ) && ! function_exists( 'bp_group_has_moderators' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_has_moderators()}.
	 *
	 * @deprecated Use bboss_group_has_moderators() instead.
	 */
	function bp_group_has_moderators( $group = false ) {
		return bboss_group_has_moderators( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for promoting a user to moderator.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|string $args See {@link bboss_get_group_member_promote_mod_link()}.
 */
function bboss_group_member_promote_mod_link( $args = '' ) {
	echo esc_url( bboss_get_group_member_promote_mod_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_promote_mod_link' ) && ! function_exists( 'bp_group_member_promote_mod_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_promote_mod_link()}.
	 *
	 * @deprecated Use bboss_group_member_promote_mod_link() instead.
	 */
	function bp_group_member_promote_mod_link( $args = '' ) {
		return bboss_group_member_promote_mod_link( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for promoting a user to moderator.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array|string $args {
	 *     @type int    $user_id ID of the member to promote. Default:
	 *                           current member in a group member loop.
	 *     @type object $group   Group object. Default: current group.
	 * }
	 * @return string
	 */
function bboss_get_group_member_promote_mod_link( $args = '' ) {
	global $members_template, $groups_template;

	$r = bboss_parse_args(
		$args,
		array(
			'user_id' => $members_template->member->user_id,
			'group'   => &$groups_template->group,
		),
		'group_member_promote_mod_link'
	);
	extract( $r, EXTR_SKIP );

	/**
	 * Filters a URL for promoting a user to moderator.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value URL to use for promoting a user to moderator.
	 */
	return apply_filters( 'bp_get_group_member_promote_mod_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/promote/mod/' . $user_id ), 'groups_promote_member' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_promote_mod_link' ) && ! function_exists( 'bp_get_group_member_promote_mod_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_promote_mod_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_promote_mod_link() instead.
	 */
	function bp_get_group_member_promote_mod_link( $args = '' ) {
		return bboss_get_group_member_promote_mod_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for promoting a user to admin.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|string $args See {@link bboss_get_group_member_promote_admin_link()}.
 */
function bboss_group_member_promote_admin_link( $args = '' ) {
	echo esc_url( bboss_get_group_member_promote_admin_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_promote_admin_link' ) && ! function_exists( 'bp_group_member_promote_admin_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_promote_admin_link()}.
	 *
	 * @deprecated Use bboss_group_member_promote_admin_link() instead.
	 */
	function bp_group_member_promote_admin_link( $args = '' ) {
		return bboss_group_member_promote_admin_link( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for promoting a user to admin.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array|string $args {
	 *     @type int    $user_id ID of the member to promote. Default:
	 *                           current member in a group member loop.
	 *     @type object $group   Group object. Default: current group.
	 * }
	 * @return string
	 */
function bboss_get_group_member_promote_admin_link( $args = '' ) {
	global $members_template, $groups_template;

	$r = bboss_parse_args(
		$args,
		array(
			'user_id' => ! empty( $members_template->member->user_id ) ? $members_template->member->user_id : false,
			'group'   => &$groups_template->group,
		),
		'group_member_promote_admin_link'
	);
	extract( $r, EXTR_SKIP );

	/**
	 * Filters a URL for promoting a user to admin.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value URL to use for promoting a user to admin.
	 */
	return apply_filters( 'bp_get_group_member_promote_admin_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/promote/admin/' . $user_id ), 'groups_promote_member' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_promote_admin_link' ) && ! function_exists( 'bp_get_group_member_promote_admin_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_promote_admin_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_promote_admin_link() instead.
	 */
	function bp_get_group_member_promote_admin_link( $args = '' ) {
		return bboss_get_group_member_promote_admin_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for demoting a user to member.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the member to demote. Default: current member in
 *                     a member loop.
 */
function bboss_group_member_demote_link( $user_id = 0 ) {
	global $members_template;

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	echo esc_url( bboss_get_group_member_demote_link( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_demote_link' ) && ! function_exists( 'bp_group_member_demote_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_demote_link()}.
	 *
	 * @deprecated Use bboss_group_member_demote_link() instead.
	 */
	function bp_group_member_demote_link( $user_id = 0 ) {
		return bboss_group_member_demote_link( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for demoting a user to member.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int         $user_id ID of the member to demote. Default: current
	 *                             member in a member loop.
	 * @param object|bool $group   Optional. Group object. Default: current group.
	 * @return string
	 */
function bboss_get_group_member_demote_link( $user_id = 0, $group = false ) {
	global $members_template, $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	/**
	 * Filters a URL for demoting a user to member.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL to use for demoting a user to member.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_member_demote_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/demote/' . $user_id ), 'groups_demote_member' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_demote_link' ) && ! function_exists( 'bp_get_group_member_demote_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_demote_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_demote_link() instead.
	 */
	function bp_get_group_member_demote_link( $user_id = 0, $group = false ) {
		return bboss_get_group_member_demote_link( $user_id, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for banning a member from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the member to ban.
 *                     Default: current member in a member loop.
 */
function bboss_group_member_ban_link( $user_id = 0 ) {
	global $members_template;

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	echo esc_url( bboss_get_group_member_ban_link( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_ban_link' ) && ! function_exists( 'bp_group_member_ban_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_ban_link()}.
	 *
	 * @deprecated Use bboss_group_member_ban_link() instead.
	 */
	function bp_group_member_ban_link( $user_id = 0 ) {
		return bboss_group_member_ban_link( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for banning a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int         $user_id ID of the member to ban.
	 *                             Default: current member in a member loop.
	 * @param object|bool $group   Optional. Group object. Default: current group.
	 * @return string
	 */
function bboss_get_group_member_ban_link( $user_id = 0, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters a URL for banning a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value URL to use for banning a member.
	 */
	return apply_filters( 'bp_get_group_member_ban_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/ban/' . $user_id ), 'groups_ban_member' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_ban_link' ) && ! function_exists( 'bp_get_group_member_ban_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_ban_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_ban_link() instead.
	 */
	function bp_get_group_member_ban_link( $user_id = 0, $group = false ) {
		return bboss_get_group_member_ban_link( $user_id, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for unbanning a member from a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the member to unban.
 *                     Default: current member in a member loop.
 */
function bboss_group_member_unban_link( $user_id = 0 ) {
	global $members_template;

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	echo esc_url( bboss_get_group_member_unban_link( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_unban_link' ) && ! function_exists( 'bp_group_member_unban_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_unban_link()}.
	 *
	 * @deprecated Use bboss_group_member_unban_link() instead.
	 */
	function bp_group_member_unban_link( $user_id = 0 ) {
		return bboss_group_member_unban_link( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for unbanning a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int         $user_id ID of the member to unban.
	 *                             Default: current member in a member loop.
	 * @param object|bool $group   Optional. Group object. Default: current group.
	 * @return string
	 */
function bboss_get_group_member_unban_link( $user_id = 0, $group = false ) {
	global $members_template, $groups_template;

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters a URL for unbanning a member from a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value URL to use for unbanning a member.
	 */
	return apply_filters( 'bp_get_group_member_unban_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/unban/' . $user_id ), 'groups_unban_member' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_unban_link' ) && ! function_exists( 'bp_get_group_member_unban_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_unban_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_unban_link() instead.
	 */
	function bp_get_group_member_unban_link( $user_id = 0, $group = false ) {
		return bboss_get_group_member_unban_link( $user_id, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for removing a member from a group.
 *
 * @since BuddyPress 1.2.6
 *
 * @param int $user_id ID of the member to remove.
 *                     Default: current member in a member loop.
 */
function bboss_group_member_remove_link( $user_id = 0 ) {
	global $members_template;

	if ( ! $user_id ) {
		$user_id = $members_template->member->user_id;
	}

	echo esc_url( bboss_get_group_member_remove_link( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_remove_link' ) && ! function_exists( 'bp_group_member_remove_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_remove_link()}.
	 *
	 * @deprecated Use bboss_group_member_remove_link() instead.
	 */
	function bp_group_member_remove_link( $user_id = 0 ) {
		return bboss_group_member_remove_link( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a URL for removing a member from a group.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param int         $user_id ID of the member to remove.
	 *                             Default: current member in a member loop.
	 * @param object|bool $group   Optional. Group object. Default: current group.
	 * @return string
	 */
function bboss_get_group_member_remove_link( $user_id = 0, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters a URL for removing a member from a group.
	 *
	 * @since BuddyPress 1.2.6
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL to use for removing a member.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_member_remove_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'admin/manage-members/remove/' . $user_id ), 'groups_remove_member' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_remove_link' ) && ! function_exists( 'bp_get_group_member_remove_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_remove_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_remove_link() instead.
	 */
	function bp_get_group_member_remove_link( $user_id = 0, $group = false ) {
		return bboss_get_group_member_remove_link( $user_id, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * HTML admin subnav items for group pages.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in the loop.
 */
function bboss_group_admin_tabs( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group = ( $groups_template->group ) ? $groups_template->group : bboss_groups_get_current_group();
	}

	$css_id = 'manage-members';

	if ( 'private' == $group->status ) {
		$css_id = 'membership-requests';
	}

	add_filter( "bp_get_options_nav_{$css_id}", 'bp_group_admin_tabs_backcompat', 10, 3 );

	bboss_get_options_nav( $group->slug . '_manage' );

	remove_filter( "bp_get_options_nav_{$css_id}", 'bp_group_admin_tabs_backcompat', 10 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_tabs' ) && ! function_exists( 'bp_group_admin_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_tabs()}.
	 *
	 * @deprecated Use bboss_group_admin_tabs() instead.
	 */
	function bp_group_admin_tabs( $group = false ) {
		return bboss_group_admin_tabs( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * BackCompat for plugins/themes directly hooking groups_admin_tabs
 * without using the Groups Extension API.
 *
 * @since BuddyPress 2.2.0
 *
 * @param  string $subnav_output Subnav item output.
 * @param  string $subnav_item   subnav item params.
 * @param  string $selected_item Surrent selected tab.
 * @return string HTML output
 */
function bboss_group_admin_tabs_backcompat( $subnav_output = '', $subnav_item = '', $selected_item = '' ) {
	if ( ! has_action( 'groups_admin_tabs' ) ) {
		return $subnav_output;
	}

	$group = bboss_groups_get_current_group();

	ob_start();

	do_action( 'groups_admin_tabs', $selected_item, $group->slug );

	$admin_tabs_backcompat = trim( ob_get_contents() );
	ob_end_clean();

	if ( ! empty( $admin_tabs_backcompat ) ) {
		_doing_it_wrong( "do_action( 'groups_admin_tabs' )", esc_html__( 'This action should not be used directly. Please use the BuddyPress Group Extension API to generate Manage tabs.', 'buddyboss' ), '2.2.0' );
		$subnav_output .= $admin_tabs_backcompat;
	}

	return $subnav_output;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_tabs_backcompat' ) && ! function_exists( 'bp_group_admin_tabs_backcompat' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_tabs_backcompat()}.
	 *
	 * @deprecated Use bboss_group_admin_tabs_backcompat() instead.
	 */
	function bp_group_admin_tabs_backcompat( $subnav_output = '', $subnav_item = '', $selected_item = '' ) {
		return bboss_group_admin_tabs_backcompat( $subnav_output, $subnav_item, $selected_item );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group count for the displayed user.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_total_for_member() {
	echo esc_html( bboss_get_group_total_for_member() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_total_for_member' ) && ! function_exists( 'bp_group_total_for_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_total_for_member()}.
	 *
	 * @deprecated Use bboss_group_total_for_member() instead.
	 */
	function bp_group_total_for_member() {
		return bboss_group_total_for_member();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the group count for the displayed user.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_group_total_for_member() {

	/**
	 * FIlters the group count for a displayed user.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $value Total group count for a displayed user.
	 */
	return apply_filters( 'bp_get_group_total_for_member', BBoss_Groups_Member::total_group_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_total_for_member' ) && ! function_exists( 'bp_get_group_total_for_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_total_for_member()}.
	 *
	 * @deprecated Use bboss_get_group_total_for_member() instead.
	 */
	function bp_get_group_total_for_member() {
		return bboss_get_group_total_for_member();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'action' attribute for a group form.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $page Page slug.
 */
function bboss_group_form_action( $page ) {
	echo esc_url( bboss_get_group_form_action( $page ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_form_action' ) && ! function_exists( 'bp_group_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_form_action()}.
	 *
	 * @deprecated Use bboss_group_form_action() instead.
	 */
	function bp_group_form_action( $page ) {
		return bboss_group_form_action( $page );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the 'action' attribute for a group form.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string      $page  Page slug.
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in the loop.
	 * @return string
	 */
function bboss_get_group_form_action( $page, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the 'action' attribute for a group form.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Action attribute for a group form.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_group_form_action', trailingslashit( bboss_get_group_permalink( $group ) . $page ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_form_action' ) && ! function_exists( 'bp_get_group_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_form_action()}.
	 *
	 * @deprecated Use bboss_get_group_form_action() instead.
	 */
	function bp_get_group_form_action( $page, $group = false ) {
		return bboss_get_group_form_action( $page, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'action' attribute for a group admin form.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string|bool $page Optional. Page slug.
 */
function bboss_group_admin_form_action( $page = false ) {
	echo esc_url( bboss_get_group_admin_form_action( $page ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_admin_form_action' ) && ! function_exists( 'bp_group_admin_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_admin_form_action()}.
	 *
	 * @deprecated Use bboss_group_admin_form_action() instead.
	 */
	function bp_group_admin_form_action( $page = false ) {
		return bboss_group_admin_form_action( $page );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the 'action' attribute for a group admin form.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string|bool $page  Optional. Page slug.
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in the loop.
	 * @return string
	 */
function bboss_get_group_admin_form_action( $page = false, $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( empty( $page ) ) {
		$page = bboss_action_variable( 0 );
	}

	/**
	 * Filters the 'action' attribute for a group admin form.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Action attribute for a group admin form.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_group_admin_form_action', trailingslashit( bboss_get_group_permalink( $group ) . 'admin/' . $page ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_admin_form_action' ) && ! function_exists( 'bp_get_group_admin_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_admin_form_action()}.
	 *
	 * @deprecated Use bboss_get_group_admin_form_action() instead.
	 */
	function bp_get_group_admin_form_action( $page = false, $group = false ) {
		return bboss_get_group_admin_form_action( $page, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the logged-in user has requested membership to a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in the loop.
 * @return bool
 */
function bboss_group_has_requested_membership( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( bboss_groups_check_for_membership_request( bboss_loggedin_user_id(), $group->id ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_has_requested_membership' ) && ! function_exists( 'bp_group_has_requested_membership' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_has_requested_membership()}.
	 *
	 * @deprecated Use bboss_group_has_requested_membership() instead.
	 */
	function bp_group_has_requested_membership( $group = false ) {
		return bboss_group_has_requested_membership( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current user is member of a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $groups_template
 *
 * @param object|bool $group Optional. Group to check is_member.
 *                           Default: current group in the loop.
 * @return bool If user is member of group or not.
 */
function bboss_group_is_member( $group = false ) {
	global $groups_template;

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters whether current user is member of a group.
	 *
	 * @since BuddyPress 1.2.4
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param bool   $is_member If user is a member of group or not.
	 * @param object $group     Group object.
	 */
	return apply_filters( 'bp_group_is_member', ! empty( $group->is_member ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_member' ) && ! function_exists( 'bp_group_is_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_member()}.
	 *
	 * @deprecated Use bboss_group_is_member() instead.
	 */
	function bp_group_is_member( $group = false ) {
		return bboss_group_is_member( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if current user is allowed to post in a group.
 *
 * @since BuddyBoss 1.0.0
 *
 * @global object $groups_template
 *
 * @param object|bool $group Optional. Group to check is_member.
 *                           Default: current group in the loop.
 * @return bool true if the user is allowed, otherwise false.
 */
function bboss_group_is_member_allowed_posting( $group = false ) {
	global $groups_template;

	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	return bboss_groups_is_user_allowed_posting( bboss_loggedin_user_id(), $group->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_member_allowed_posting' ) && ! function_exists( 'bp_group_is_member_allowed_posting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_member_allowed_posting()}.
	 *
	 * @deprecated Use bboss_group_is_member_allowed_posting() instead.
	 */
	function bp_group_is_member_allowed_posting( $group = false ) {
		return bboss_group_is_member_allowed_posting( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current user has an outstanding invite to the current group in the loop.
 *
 * @since BuddyPress 2.1.0
 *
 * @param object|bool $group Optional. Group data object.
 *                           Default: the current group in the groups loop.
 * @return bool True if the user has an outstanding invite, otherwise false.
 */
function bboss_group_is_invited( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters whether current user has an outstanding invite to current group in loop.
	 *
	 * @since BuddyPress 2.1.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param bool   $is_invited If user has an outstanding group invite.
	 * @param object $group      Group object.
	 */
	return apply_filters( 'bp_group_is_invited', ! empty( $group->is_invited ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_invited' ) && ! function_exists( 'bp_group_is_invited' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_invited()}.
	 *
	 * @deprecated Use bboss_group_is_invited() instead.
	 */
	function bp_group_is_invited( $group = false ) {
		return bboss_group_is_invited( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if a user is banned from a group.
 *
 * If this function is invoked inside the groups template loop, then we check
 * $groups_template->group->is_banned instead of using {@link bboss_groups_is_user_banned()}
 * and making another SQL query.
 *
 * In BuddyPress 2.1, to standardize this function, we are defaulting the
 * return value to a boolean.  In previous versions, using this function would
 * return either a string of the integer (0 or 1) or null if a result couldn't
 * be found from the database.  If the logged-in user had the 'bp_moderate'
 * capability, the return value would be boolean false.
 *
 * @since BuddyPress 1.5.0
 *
 * @global BBoss_Groups_Template $groups_template Group template loop object.
 *
 * @param BBoss_Groups_Group|bool $group   Group to check if user is banned.
 * @param int                  $user_id The user ID to check.
 * @return bool True if user is banned.  False if user isn't banned.
 */
function bboss_group_is_user_banned( $group = false, $user_id = 0 ) {
	global $groups_template;

	// Site admins always have access.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return false;
	}

	// Check groups loop first
	// @see BP_Groups_Group::get_group_extras().
	if ( ! empty( $groups_template->in_the_loop ) && isset( $groups_template->group->is_banned ) ) {
		$retval = $groups_template->group->is_banned;

		// Not in loop.
	} else {
		// Default to not banned.
		$retval = false;

		if ( empty( $group ) ) {
			$group = $groups_template->group;
		}

		if ( empty( $user_id ) ) {
			$user_id = bboss_loggedin_user_id();
		}

		if ( ! empty( $user_id ) && ! empty( $group->id ) ) {
			$retval = bboss_groups_is_user_banned( $user_id, $group->id );
		}
	}

	/**
	 * Filters whether current user has been banned from current group in loop.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param bool   $is_invited If user has been from current group.
	 * @param object $group      Group object.
	 */
	return (bool) apply_filters( 'bp_group_is_user_banned', $retval, $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_is_user_banned' ) && ! function_exists( 'bp_group_is_user_banned' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_is_user_banned()}.
	 *
	 * @deprecated Use bboss_group_is_user_banned() instead.
	 */
	function bp_group_is_user_banned( $group = false, $user_id = 0 ) {
		return bboss_group_is_user_banned( $group, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for accepting an invitation to the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_accept_invite_link() {
	echo esc_url( bboss_get_group_accept_invite_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_accept_invite_link' ) && ! function_exists( 'bp_group_accept_invite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_accept_invite_link()}.
	 *
	 * @deprecated Use bboss_group_accept_invite_link() instead.
	 */
	function bp_group_accept_invite_link() {
		return bboss_group_accept_invite_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the URL for accepting an invitation to a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: Current group in the loop.
	 * @return string
	 */
function bboss_get_group_accept_invite_link( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$bp = bboss();

	/**
	 * Filters the URL for accepting an invitation to a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL for accepting an invitation to a group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_accept_invite_link', wp_nonce_url( trailingslashit( bboss_loggedin_user_domain() . bboss_get_groups_slug() . '/invites/accept/' . $group->id ), 'groups_accept_invite' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_accept_invite_link' ) && ! function_exists( 'bp_get_group_accept_invite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_accept_invite_link()}.
	 *
	 * @deprecated Use bboss_get_group_accept_invite_link() instead.
	 */
	function bp_get_group_accept_invite_link( $group = false ) {
		return bboss_get_group_accept_invite_link( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for accepting an invitation to the current group in the loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_reject_invite_link() {
	echo esc_url( bboss_get_group_reject_invite_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_reject_invite_link' ) && ! function_exists( 'bp_group_reject_invite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_reject_invite_link()}.
	 *
	 * @deprecated Use bboss_group_reject_invite_link() instead.
	 */
	function bp_group_reject_invite_link() {
		return bboss_group_reject_invite_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the URL for rejecting an invitation to a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: Current group in the loop.
	 * @return string
	 */
function bboss_get_group_reject_invite_link( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	$bp = bboss();

	/**
	 * Filters the URL for rejecting an invitation to a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL for rejecting an invitation to a group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_reject_invite_link', wp_nonce_url( trailingslashit( bboss_loggedin_user_domain() . bboss_get_groups_slug() . '/invites/reject/' . $group->id ), 'groups_reject_invite' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_reject_invite_link' ) && ! function_exists( 'bp_get_group_reject_invite_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_reject_invite_link()}.
	 *
	 * @deprecated Use bboss_get_group_reject_invite_link() instead.
	 */
	function bp_get_group_reject_invite_link( $group = false ) {
		return bboss_get_group_reject_invite_link( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for confirming a request to leave a group.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_leave_confirm_link() {
	echo esc_url( bboss_get_group_leave_confirm_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_leave_confirm_link' ) && ! function_exists( 'bp_group_leave_confirm_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_leave_confirm_link()}.
	 *
	 * @deprecated Use bboss_group_leave_confirm_link() instead.
	 */
	function bp_group_leave_confirm_link() {
		return bboss_group_leave_confirm_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the URL for confirming a request to leave a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: Current group in the loop.
	 * @return string
	 */
function bboss_get_group_leave_confirm_link( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the URL for confirming a request to leave a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL for confirming a request to leave a group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_group_leave_confirm_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'leave-group/yes' ), 'groups_leave_group' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_leave_confirm_link' ) && ! function_exists( 'bp_get_group_leave_confirm_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_leave_confirm_link()}.
	 *
	 * @deprecated Use bboss_get_group_leave_confirm_link() instead.
	 */
	function bp_get_group_leave_confirm_link( $group = false ) {
		return bboss_get_group_leave_confirm_link( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for rejecting a request to leave a group.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_leave_reject_link() {
	echo esc_url( bboss_get_group_leave_reject_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_leave_reject_link' ) && ! function_exists( 'bp_group_leave_reject_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_leave_reject_link()}.
	 *
	 * @deprecated Use bboss_group_leave_reject_link() instead.
	 */
	function bp_group_leave_reject_link() {
		return bboss_group_leave_reject_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the URL for rejecting a request to leave a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: Current group in the loop.
	 * @return string
	 */
function bboss_get_group_leave_reject_link( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the URL for rejecting a request to leave a group.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value URL for rejecting a request to leave a group.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_get_group_leave_reject_link', bboss_get_group_permalink( $group ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_leave_reject_link' ) && ! function_exists( 'bp_get_group_leave_reject_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_leave_reject_link()}.
	 *
	 * @deprecated Use bboss_get_group_leave_reject_link() instead.
	 */
	function bp_get_group_leave_reject_link( $group = false ) {
		return bboss_get_group_leave_reject_link( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'action' attribute for a group send invite form.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_send_invite_form_action() {
	echo esc_url( bboss_get_group_send_invite_form_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_send_invite_form_action' ) && ! function_exists( 'bp_group_send_invite_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_send_invite_form_action()}.
	 *
	 * @deprecated Use bboss_group_send_invite_form_action() instead.
	 */
	function bp_group_send_invite_form_action() {
		return bboss_group_send_invite_form_action();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Output the 'action' attribute for a group send invite form.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Optional. Group object.
	 *                           Default: current group in the loop.
	 * @return string
	 */
function bboss_get_group_send_invite_form_action( $group = false ) {
	global $groups_template;

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	/**
	 * Filters the 'action' attribute for a group send invite form.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param string $value Action attribute for a group send invite form.
	 * @param object $group Group object.
	 */
	return apply_filters( 'bp_group_send_invite_form_action', trailingslashit( bboss_get_group_permalink( $group ) . 'send-invites/send' ), $group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_send_invite_form_action' ) && ! function_exists( 'bp_get_group_send_invite_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_send_invite_form_action()}.
	 *
	 * @deprecated Use bboss_get_group_send_invite_form_action() instead.
	 */
	function bp_get_group_send_invite_form_action( $group = false ) {
		return bboss_get_group_send_invite_form_action( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine whether the current user has friends to invite to a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Optional. Group object.
 *                           Default: current group in the loop.
 * @return bool
 */
function bboss_has_friends_to_invite( $group = false ) {
	global $groups_template;

	if ( ! bboss_is_active( 'friends' ) ) {
		return false;
	}

	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	if ( ! bboss_friends_check_user_has_friends( bboss_loggedin_user_id() ) || ! bboss_friends_count_invitable_friends( bboss_loggedin_user_id(), $group->id ) ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_friends_to_invite' ) && ! function_exists( 'bp_has_friends_to_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_friends_to_invite()}.
	 *
	 * @deprecated Use bboss_has_friends_to_invite() instead.
	 */
	function bp_has_friends_to_invite( $group = false ) {
		return bboss_has_friends_to_invite( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output button to join a group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param object|bool $group Single group object.
 */
function bboss_group_join_button( $group = false ) {
	echo wp_kses_post( bboss_get_group_join_button( $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_join_button' ) && ! function_exists( 'bp_group_join_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_join_button()}.
	 *
	 * @deprecated Use bboss_group_join_button() instead.
	 */
	function bp_group_join_button( $group = false ) {
		return bboss_group_join_button( $group );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return button to join a group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param object|bool $group Single group object.
	 * @return false|string
	 */
function bboss_get_group_join_button( $group = false ) {
	global $groups_template;

	// Set group to current loop group if none passed.
	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	// Don't show button if not logged in or previously banned.
	if ( ! is_user_logged_in() || bboss_group_is_user_banned( $group ) ) {
		return false;
	}

	// Don't Show the button if restrict invite is enabled and member is not a part of parent group.
	$parent_group_id = bboss_get_parent_group_id( $group->id );
	if ( isset( $parent_group_id ) && $parent_group_id > 0 && true === bboss_enable_group_hierarchies() && true === bboss_enable_group_restrict_invites() ) {
		$is_member = bboss_groups_is_user_member( bboss_loggedin_user_id(), $parent_group_id );
		if ( false === $is_member ) {
			return false;
		}
	}

	// Group creation was not completed or status is unknown.
	if ( empty( $group->status ) ) {
		return false;
	}

	// Already a member.
	if ( ! empty( $group->is_member ) ) {

		$is_only_admin = false;
		// Stop sole admins from abandoning their group.
		$group_admins = bboss_groups_get_group_admins( $group->id );
		if ( ( 1 === count( $group_admins ) ) && ( bboss_loggedin_user_id() === (int) $group_admins[0]->user_id ) ) {
			$is_only_admin = true;
		}

		if ( bboss_groups_is_user_admin( bboss_loggedin_user_id(), $group->id ) ) {
			$button_text = apply_filters( 'bp_group_organizer_label_text', bboss_get_group_role_label( $group->id, 'organizer_singular_label_name' ), $group->id, bboss_get_group_role_label( $group->id, 'organizer_singular_label_name' ) );
		} elseif ( bboss_groups_is_user_mod( bboss_loggedin_user_id(), $group->id ) ) {
			$button_text = apply_filters( 'bp_group_moderator_label_text', bboss_get_group_role_label( $group->id, 'moderator_singular_label_name' ), $group->id, bboss_get_group_role_label( $group->id, 'moderator_singular_label_name' ) );
		} else {
			$button_text = apply_filters( 'bp_group_member_label_text', bboss_get_group_role_label( $group->id, 'member_singular_label_name' ), $group->id, bboss_get_group_role_label( $group->id, 'member_singular_label_name' ) );
		}

		// Setup button attributes.
		$button = array(
			'id'                => 'leave_group',
			'component'         => 'groups',
			'must_be_logged_in' => true,
			'block_self'        => false,
			'wrapper_class'     => 'group-button ' . $group->status,
			'wrapper_id'        => 'groupbutton-' . $group->id,
			'link_href'         => wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'leave-group' ), 'groups_leave_group' ),
			'link_text'         => $button_text,
			'link_class'        => 'group-button leave-group bp-toggle-action-button',
			'button_attr'       => array(
				'data-title'           => esc_html__( 'Leave Group', 'buddyboss' ),
				'data-title-displayed' => $button_text,
				'data-bb-group-name'   => esc_attr( $group->name ),
				'data-bb-group-link'   => esc_url( bboss_get_group_permalink( $group ) ),
			),
		);

		if ( $is_only_admin ) {
			$button['button_attr']['data-only-admin'] = '1';
		}

		// Not a member.
	} else {

		// Show different buttons based on group status.
		switch ( $group->status ) {
			case 'hidden':
				return false;

			case 'public':
				$button = array(
					'id'                => 'join_group',
					'component'         => 'groups',
					'must_be_logged_in' => true,
					'block_self'        => false,
					'wrapper_class'     => 'group-button ' . $group->status,
					'wrapper_id'        => 'groupbutton-' . $group->id,
					'link_href'         => wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'join' ), 'groups_join_group' ),
					'link_text'         => esc_html__( 'Join Group', 'buddyboss' ),
					'link_class'        => 'group-button join-group',
				);
				break;

			case 'private':
				// Member has outstanding invitation -
				// show an "Accept Invitation" button.
				if ( $group->is_invited ) {
					$button = array(
						'id'                => 'accept_invite',
						'component'         => 'groups',
						'must_be_logged_in' => true,
						'block_self'        => false,
						'wrapper_class'     => 'group-button ' . $group->status,
						'wrapper_id'        => 'groupbutton-' . $group->id,
						'link_href'         => add_query_arg( 'redirect_to', bboss_get_group_permalink( $group ), bboss_get_group_accept_invite_link( $group ) ),
						'link_text'         => esc_html__( 'Accept Invitation', 'buddyboss' ),
						'link_class'        => 'group-button accept-invite',
					);

					// Member has requested membership but request is pending -
					// show a "Request Sent" button.
				} elseif ( $group->is_pending ) {
					$button = array(
						'id'                => 'membership_requested',
						'component'         => 'groups',
						'must_be_logged_in' => true,
						'block_self'        => false,
						'wrapper_class'     => 'group-button pending ' . $group->status,
						'wrapper_id'        => 'groupbutton-' . $group->id,
						'link_href'         => bboss_get_group_permalink( $group ),
						'link_text'         => esc_html__( 'Request Sent', 'buddyboss' ),
						'link_class'        => 'group-button pending membership-requested',
					);

					// Member has not requested membership yet -
					// show a "Request Membership" button.
				} else {

					if ( true === bboss_member_type_enable_disable() && true === bboss_disable_group_type_creation() ) {

						$group_type = bboss_groups_get_group_type( $group->id );

						$group_type_id = bboss_group_get_group_type_id( $group_type );

						$get_selected_member_type_join   = get_post_meta( $group_type_id, '_bp_group_type_enabled_member_type_join', true );
						$get_selected_member_type_join   = ( isset( $get_selected_member_type_join ) && ! empty( $get_selected_member_type_join ) ) ? $get_selected_member_type_join : array();
						$get_requesting_user_member_type = bboss_get_member_type( bboss_loggedin_user_id() );

						if ( in_array( $get_requesting_user_member_type, $get_selected_member_type_join, true ) ) {
							$button = array(
								'id'                => 'request_membership',
								'component'         => 'groups',
								'must_be_logged_in' => true,
								'block_self'        => false,
								'wrapper_class'     => 'group-button ' . $group->status,
								'wrapper_id'        => 'groupbutton-' . $group->id,
								'link_href'         => wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'request-membership' ), 'groups_request_membership' ),
								'link_text'         => esc_html__( 'Join Group', 'buddyboss' ),
								'link_class'        => 'group-button request-membership',
							);
						} else {
							$button = array(
								'id'                => 'request_membership',
								'component'         => 'groups',
								'must_be_logged_in' => true,
								'block_self'        => false,
								'wrapper_class'     => 'group-button ' . $group->status,
								'wrapper_id'        => 'groupbutton-' . $group->id,
								'link_href'         => wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'request-membership' ), 'groups_request_membership' ),
								'link_text'         => esc_html__( 'Request Access', 'buddyboss' ),
								'link_class'        => 'group-button request-membership',
							);
						}
					} else {
						$button = array(
							'id'                => 'request_membership',
							'component'         => 'groups',
							'must_be_logged_in' => true,
							'block_self'        => false,
							'wrapper_class'     => 'group-button ' . $group->status,
							'wrapper_id'        => 'groupbutton-' . $group->id,
							'link_href'         => wp_nonce_url( trailingslashit( bboss_get_group_permalink( $group ) . 'request-membership' ), 'groups_request_membership' ),
							'link_text'         => esc_html__( 'Request Access', 'buddyboss' ),
							'link_class'        => 'group-button request-membership',
						);
					}
				}

				break;
		}
	}

	/**
	 * Filters if the current logged in user can join group.
	 *
	 * @since BuddyBoss 1.5.4
	 *
	 * @param string $button HTML button for joining a group.
	 * @param object $group BuddyPress group object
	 */
	$button = apply_filters( 'bp_user_can_join_groups', $button, $group );

	/**
	 * Filters the HTML button for joining a group.
	 *
	 * @since BuddyPress 1.2.6
	 * @since BuddyPress 2.4.0 Added $group parameter to filter args.
	 *
	 * @param string $button HTML button for joining a group.
	 * @param object $group BuddyPress group object
	 */
	return bboss_get_button( apply_filters( 'bp_get_group_join_button', $button, $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_join_button' ) && ! function_exists( 'bp_get_group_join_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_join_button()}.
	 *
	 * @deprecated Use bboss_get_group_join_button() instead.
	 */
	function bp_get_group_join_button( $group = false ) {
		return bboss_get_group_join_button( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Create a Group button.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_group_create_button() {
	echo wp_kses_post( bboss_get_group_create_button() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_create_button' ) && ! function_exists( 'bp_group_create_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_create_button()}.
	 *
	 * @deprecated Use bboss_group_create_button() instead.
	 */
	function bp_group_create_button() {
		return bboss_group_create_button();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the Create a Group button.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return false|string
	 */
function bboss_get_group_create_button() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( ! bboss_user_can_create_groups() ) {
		return false;
	}

	$button_args = array(
		'id'         => 'create_group',
		'component'  => 'groups',
		'link_text'  => __( 'Create a Group', 'buddyboss' ),
		'link_class' => 'group-create no-ajax',
		'link_href'  => trailingslashit( bboss_get_groups_directory_permalink() . 'create' ),
		'wrapper'    => false,
		'block_self' => false,
	);

	/**
	 * Filters the HTML button for creating a group.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $button HTML button for creating a group.
	 */
	return bboss_get_button( apply_filters( 'bp_get_group_create_button', $button_args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_create_button' ) && ! function_exists( 'bp_get_group_create_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_create_button()}.
	 *
	 * @deprecated Use bboss_get_group_create_button() instead.
	 */
	function bp_get_group_create_button() {
		return bboss_get_group_create_button();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Create a Group nav item.
 *
 * @since BuddyPress 2.2.0
 */
function bboss_group_create_nav_item() {
	echo wp_kses_post( bboss_get_group_create_nav_item() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_create_nav_item' ) && ! function_exists( 'bp_group_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_create_nav_item()}.
	 *
	 * @deprecated Use bboss_group_create_nav_item() instead.
	 */
	function bp_group_create_nav_item() {
		return bboss_group_create_nav_item();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the Create a Group nav item.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @return string
	 */
function bboss_get_group_create_nav_item() {
	// Get the create a group button.
	$create_group_button = bboss_get_group_create_button();

	// Make sure the button is available.
	if ( empty( $create_group_button ) ) {
		return;
	}

	$output = '<li id="group-create-nav">' . $create_group_button . '</li>';

	/**
	 * Filters the Create a Group nav item.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $output HTML output for nav item.
	 */
	return apply_filters( 'bp_get_group_create_nav_item', $output );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_create_nav_item' ) && ! function_exists( 'bp_get_group_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_create_nav_item()}.
	 *
	 * @deprecated Use bboss_get_group_create_nav_item() instead.
	 */
	function bp_get_group_create_nav_item() {
		return bboss_get_group_create_nav_item();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if a specific theme is still filtering the Groups directory title
 * if so, transform the title button into a Groups directory nav item.
 *
 * @since BuddyPress 2.2.0
 *
 * @return string|null HTML Output
 */
function bboss_group_backcompat_create_nav_item() {
	// Bail if the theme is not filtering the Groups directory title.
	if ( ! has_filter( 'bp_groups_directory_header' ) ) {
		return;
	}

	bboss_group_create_nav_item();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_backcompat_create_nav_item' ) && ! function_exists( 'bp_group_backcompat_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_backcompat_create_nav_item()}.
	 *
	 * @deprecated Use bboss_group_backcompat_create_nav_item() instead.
	 */
	function bp_group_backcompat_create_nav_item() {
		return bboss_group_backcompat_create_nav_item();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_groups_directory_group_filter', 'bp_group_backcompat_create_nav_item', 1000 );

/**
 * Prints a message if the group is not visible to the current user (it is a
 * hidden or private group, and the user does not have access).
 *
 * @since BuddyPress 1.0.0
 *
 * @global BBoss_Groups_Template $groups_template Groups template object.
 *
 * @param object|null $group Group to get status message for. Optional; defaults to current group.
 */
function bboss_group_status_message( $group = null ) {
	global $groups_template;

	// Group not passed so look for loop.
	if ( empty( $group ) ) {
		$group =& $groups_template->group;
	}

	// Group status is not set (maybe outside of group loop?).
	if ( empty( $group->status ) ) {
		$message = __( 'This group is not currently accessible.', 'buddyboss' );

		// Group has a status.
	} else {
		switch ( $group->status ) {

			// Private group.
			case 'private':
				if ( ! bboss_group_has_requested_membership( $group ) ) {
					if ( is_user_logged_in() ) {
						if ( bboss_group_is_invited( $group ) ) {
							$message = __( 'You must accept your pending invitation before you can access this private group.', 'buddyboss' );
						} else {
							$message = __( 'This is a private group and you must request group membership in order to join.', 'buddyboss' );
						}
					} else {
						$message = __( 'This is a private group. To join you must be a registered site member and request group membership.', 'buddyboss' );
					}
				} else {
					$message = __( 'This is a private group. Your membership request is awaiting approval from the group organizer.', 'buddyboss' );
				}

				break;

			// Hidden group.
			case 'hidden':
			default:
				$message = __( 'This is a hidden group. You must be invited to join.', 'buddyboss' );
				break;
		}
	}

	/**
	 * Filters a message if the group is not visible to the current user.
	 *
	 * This will be true if it is a hidden or private group, and the user does not have access.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $message Message to display to the current user.
	 * @param object $group   Group to get status message for.
	 */
	echo wp_kses_post( apply_filters( 'bp_group_status_message', $message, $group ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_status_message' ) && ! function_exists( 'bp_group_status_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_status_message()}.
	 *
	 * @deprecated Use bboss_group_status_message() instead.
	 */
	function bp_group_status_message( $group = null ) {
		return bboss_group_status_message( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output hidden form fields for group.
 *
 * This function is no longer used, but may still be used by older themes.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_hidden_fields() {
	$query_arg = bboss_core_get_component_search_query_arg( 'groups' );

	if ( isset( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
	}

	if ( isset( $_REQUEST['letter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		echo '<input type="hidden" id="selected_letter" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['letter'] ) ) ) . '" name="selected_letter" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
	}

	if ( isset( $_REQUEST['groups_search'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['groups_search'] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_hidden_fields' ) && ! function_exists( 'bp_group_hidden_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_hidden_fields()}.
	 *
	 * @deprecated Use bboss_group_hidden_fields() instead.
	 */
	function bp_group_hidden_fields() {
		return bboss_group_hidden_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total number of groups.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_total_group_count() {
	echo esc_html( bboss_get_total_group_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_group_count' ) && ! function_exists( 'bp_total_group_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_group_count()}.
	 *
	 * @deprecated Use bboss_total_group_count() instead.
	 */
	function bp_total_group_count() {
		return bboss_total_group_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the total number of groups.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return int
	 */
function bboss_get_total_group_count() {

	/**
	 * Filters the total number of groups.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $value Total number of groups found.
	 */
	return apply_filters( 'bp_get_total_group_count', bboss_groups_get_total_group_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_group_count' ) && ! function_exists( 'bp_get_total_group_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_group_count()}.
	 *
	 * @deprecated Use bboss_get_total_group_count() instead.
	 */
	function bp_get_total_group_count() {
		return bboss_get_total_group_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total number of groups a user belongs to.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id User ID to get group membership count.
 */
function bboss_total_group_count_for_user( $user_id = 0 ) {
	echo esc_html( bboss_get_total_group_count_for_user( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_group_count_for_user' ) && ! function_exists( 'bp_total_group_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_group_count_for_user()}.
	 *
	 * @deprecated Use bboss_total_group_count_for_user() instead.
	 */
	function bp_total_group_count_for_user( $user_id = 0 ) {
		return bboss_total_group_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the total number of groups a user belongs to.
	 *
	 * Filtered by `bboss_core_number_format()` by default
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $user_id User ID to get group membership count.
	 * @return string
	 */
function bboss_get_total_group_count_for_user( $user_id = 0 ) {
	$count = bboss_groups_total_groups_for_user( $user_id );

	/**
	 * Filters the total number of groups a user belongs to.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $count   Total number of groups for the user.
	 * @param int $user_id ID of the user being checked.
	 */
	return apply_filters( 'bp_get_total_group_count_for_user', $count, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_group_count_for_user' ) && ! function_exists( 'bp_get_total_group_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_group_count_for_user()}.
	 *
	 * @deprecated Use bboss_get_total_group_count_for_user() instead.
	 */
	function bp_get_total_group_count_for_user( $user_id = 0 ) {
		return bboss_get_total_group_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/* Group Members *************************************************************/

/**
 * Initialize a group member query loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *     An array of optional arguments.
 *     @type int      $group_id           ID of the group whose members are being queried.
 *                                        Default: current group ID.
 *     @type int      $page               Page of results to be queried. Default: 1.
 *     @type int      $per_page           Number of items to return per page of results.
 *                                        Default: 20.
 *     @type int      $max                Optional. Max number of items to return.
 *     @type array    $exclude            Optional. Array of user IDs to exclude.
 *     @type bool|int $exclude_admin_mods True (or 1) to exclude admins and mods from results.
 *                                        Default: 1.
 *     @type bool|int $exclude_banned     True (or 1) to exclude banned users from results.
 *                                        Default: 1.
 *     @type array    $group_role         Optional. Array of group roles to include.
 *     @type string   $type               Optional. Sort order of results. 'last_joined',
 *                                        'first_joined', or any of the $type params available in
 *                                        {@link BBoss_User_Query}. Default: 'last_joined'.
 *     @type string   $search_terms       Optional. Search terms to match. Pass an
 *                                        empty string to force-disable search, even in
 *                                        the presence of $_REQUEST['s']. Default: false.
 * }
 *
 * @return bool
 */
function bboss_group_has_members( $args = '' ) {
	global $members_template;

	$exclude_admins_mods = 1;

	if ( bboss_is_group_members() || bboss_is_group_leaders() ) {
		$exclude_admins_mods = 0;
	}

	$group_role = false;
	if ( bboss_is_group_leaders() ) {
		$group_role = 'admin,mod';
	}

	/*
	 * Use false as the search_terms default so that BP_User_Query
	 * doesn't add a search clause.
	 */
	$search_terms_default = false;
	$search_query_arg     = bboss_core_get_component_search_query_arg( 'members' );
	if ( ! empty( $_REQUEST[ $search_query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_terms_default = sanitize_text_field( wp_unslash( $_REQUEST[ $search_query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search term, unslashed and sanitised with sanitize_text_field() here, and escaped by BP_User_Query (bp_esc_like() and $wpdb->prepare()).
	}

	$r = bboss_parse_args(
		$args,
		array(
			'group_id'            => bboss_get_current_group_id(),
			'page'                => 1,
			'per_page'            => 20,
			'max'                 => false,
			'exclude'             => false,
			'exclude_admins_mods' => $exclude_admins_mods,
			'exclude_banned'      => 1,
			'group_role'          => $group_role,
			'search_terms'        => $search_terms_default,
			'type'                => 'last_joined',
		),
		'group_has_members'
	);

	/*
	 * If an empty search_terms string has been passed,
	 * the developer is force-disabling search.
	 */
	if ( '' === $r['search_terms'] ) {
		// Set the search_terms to false for BP_User_Query efficiency.
		$r['search_terms'] = false;
	} elseif ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$r['search_terms'] = wp_slash( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search term, escaped by BP_User_Query (bp_esc_like() and $wpdb->prepare()).
	}

	$members_template = new BBoss_Groups_Group_Members_Template( $r );

	/**
	 * Filters whether or not a group member query has members to display.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool                             $value            Whether there are members to display.
	 * @param BBoss_Groups_Group_Members_Template $members_template Object holding the member query results.
	 */
	return apply_filters( 'bp_group_has_members', $members_template->has_members(), $members_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_has_members' ) && ! function_exists( 'bp_group_has_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_has_members()}.
	 *
	 * @deprecated Use bboss_group_has_members() instead.
	 */
	function bp_group_has_members( $args = '' ) {
		return bboss_group_has_members( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if there is another member in the loop to display.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_group_members() {
	global $members_template;

	return $members_template->members();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_members' ) && ! function_exists( 'bp_group_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_members()}.
	 *
	 * @deprecated Use bboss_group_members() instead.
	 */
	function bp_group_members() {
		return bboss_group_members();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the group member info to display.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_group_the_member() {
	global $members_template;

	return $members_template->the_member();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_the_member' ) && ! function_exists( 'bp_group_the_member' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_the_member()}.
	 *
	 * @deprecated Use bboss_group_the_member() instead.
	 */
	function bp_group_the_member() {
		return bboss_group_the_member();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group members section header while in the groups members loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_section_title() {
	echo wp_kses_post( bboss_get_group_member_section_title() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_section_title' ) && ! function_exists( 'bp_group_member_section_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_section_title()}.
	 *
	 * @deprecated Use bboss_group_member_section_title() instead.
	 */
	function bp_group_member_section_title() {
		return bboss_group_member_section_title();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the group member section header while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_group_member_section_title() {
	static $last_user_group_role_title = null;

	$user_id               = bboss_get_group_member_id();
	$group_id              = bboss_get_current_group_id();
	$user_group_role_title = bboss_get_user_group_role_title( $user_id, $group_id );

	ob_start();

	if ( $last_user_group_role_title != $user_group_role_title ) {
		$last_user_group_role_title = $user_group_role_title;
		?>
			<li class="item-entry item-entry-header">

				<?php bboss_nouveau_group_hook( 'before', 'member_section_title' ); ?>

				<?php
				if ( bboss_groups_is_user_admin( $user_id, $group_id ) ) {
					echo esc_html( bboss_get_group_role_label( $group_id, 'organizer_plural_label_name' ) );
				} elseif ( bboss_groups_is_user_mod( $user_id, $group_id ) ) {
					echo esc_html( bboss_get_group_role_label( $group_id, 'moderator_plural_label_name' ) );
				} elseif ( bboss_groups_is_user_member( $user_id, $group_id ) ) {
					echo esc_html( bboss_get_group_role_label( $group_id, 'member_plural_label_name' ) );
				}
				?>

				<?php bboss_nouveau_group_hook( 'after', 'member_section_title' ); ?>

			</li>
		<?php
	}

	return ob_get_clean();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_section_title' ) && ! function_exists( 'bp_get_group_member_section_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_section_title()}.
	 *
	 * @deprecated Use bboss_get_group_member_section_title() instead.
	 */
	function bp_get_group_member_section_title() {
		return bboss_get_group_member_section_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group member avatar while in the groups members loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {@see bboss_core_fetch_avatar()}.
 */
function bboss_group_member_avatar( $args = '' ) {
	echo bboss_get_group_member_avatar( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_avatar' ) && ! function_exists( 'bp_group_member_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_avatar()}.
	 *
	 * @deprecated Use bboss_group_member_avatar() instead.
	 */
	function bp_group_member_avatar( $args = '' ) {
		return bboss_group_member_avatar( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the group member avatar while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array|string $args {@see bboss_core_fetch_avatar()}.
	 * @return string
	 */
function bboss_get_group_member_avatar( $args = '' ) {
	global $members_template;

	$r = bboss_parse_args(
		$args,
		array(
			'item_id' => $members_template->member->user_id,
			'type'    => 'full',
			'email'   => $members_template->member->user_email,
			/* translators: %s: Member display name. */
			'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_get_group_member_display_name() ),
		)
	);

	/**
	 * Filters the group member avatar while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value HTML markup for group member avatar.
	 * @param array  $r     Parsed args used for the avatar query.
	 */
	return apply_filters( 'bp_get_group_member_avatar', bboss_core_fetch_avatar( $r ), $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_avatar' ) && ! function_exists( 'bp_get_group_member_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_member_avatar() instead.
	 */
	function bp_get_group_member_avatar( $args = '' ) {
		return bboss_get_group_member_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group member avatar while in the groups members loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {@see bboss_core_fetch_avatar()}.
 */
function bboss_group_member_avatar_thumb( $args = '' ) {
	echo bboss_get_group_member_avatar_thumb( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_avatar_thumb' ) && ! function_exists( 'bp_group_member_avatar_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_avatar_thumb()}.
	 *
	 * @deprecated Use bboss_group_member_avatar_thumb() instead.
	 */
	function bp_group_member_avatar_thumb( $args = '' ) {
		return bboss_group_member_avatar_thumb( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the group member avatar while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array|string $args {@see bboss_core_fetch_avatar()}.
	 * @return string
	 */
function bboss_get_group_member_avatar_thumb( $args = '' ) {
	global $members_template;

	$r = bboss_parse_args(
		$args,
		array(
			'item_id' => $members_template->member->user_id,
			'type'    => 'thumb',
			'email'   => $members_template->member->user_email,
			/* translators: %s: Member display name. */
			'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_get_group_member_display_name() ),
		)
	);

	/**
	 * Filters the group member avatar thumb while in the groups members loop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value HTML markup for group member avatar thumb.
	 * @param array  $r     Parsed args used for the avatar query.
	 */
	return apply_filters( 'bp_get_group_member_avatar_thumb', bboss_core_fetch_avatar( $r ), $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_avatar_thumb' ) && ! function_exists( 'bp_get_group_member_avatar_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_avatar_thumb()}.
	 *
	 * @deprecated Use bboss_get_group_member_avatar_thumb() instead.
	 */
	function bp_get_group_member_avatar_thumb( $args = '' ) {
		return bboss_get_group_member_avatar_thumb( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group member avatar while in the groups members loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $width  Width of avatar to fetch.
 * @param int $height Height of avatar to fetch.
 */
function bboss_group_member_avatar_mini( $width = 30, $height = 30 ) {
	echo bboss_get_group_member_avatar_mini( $width, $height ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_avatar_mini' ) && ! function_exists( 'bp_group_member_avatar_mini' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_avatar_mini()}.
	 *
	 * @deprecated Use bboss_group_member_avatar_mini() instead.
	 */
	function bp_group_member_avatar_mini( $width = 30, $height = 30 ) {
		return bboss_group_member_avatar_mini( $width, $height );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Output the group member avatar while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $width  Width of avatar to fetch.
	 * @param int $height Height of avatar to fetch.
	 * @return string
	 */
function bboss_get_group_member_avatar_mini( $width = 30, $height = 30 ) {
	global $members_template;

	$r = bboss_parse_args(
		array(),
		array(
			'item_id' => $members_template->member->user_id,
			'type'    => 'thumb',
			'email'   => $members_template->member->user_email,
			/* translators: %s: Member display name. */
			'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_get_group_member_display_name() ),
			'width'   => absint( $width ),
			'height'  => absint( $height ),
		)
	);

	/**
	 * Filters the group member avatar mini while in the groups members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value HTML markup for group member avatar mini.
	 * @param array  $r     Parsed args used for the avatar query.
	 */
	return apply_filters( 'bp_get_group_member_avatar_mini', bboss_core_fetch_avatar( $r ), $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_avatar_mini' ) && ! function_exists( 'bp_get_group_member_avatar_mini' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_avatar_mini()}.
	 *
	 * @deprecated Use bboss_get_group_member_avatar_mini() instead.
	 */
	function bp_get_group_member_avatar_mini( $width = 30, $height = 30 ) {
		return bboss_get_group_member_avatar_mini( $width, $height );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the display name of the current member in the group members loop, as the current viewer may see it.
 *
 * The group members loop does not populate a viewer-scoped `fullname`, so resolution goes through
 * bboss_core_get_user_displayname() (which honours last-name visibility for the current viewer).
 *
 * @since BuddyBoss 3.5.0
 *
 * @global BBoss_Groups_Group_Members_Template $members_template
 *
 * @return string
 */
function bboss_get_group_member_display_name() {
	global $members_template;

	if ( ! isset( $members_template->member ) ) {
		return '';
	}

	// Always resolve through the canonical, viewer-scoped function. The loop's own `fullname` is
	// not a viewer-scoped value by contract - depending on which query populated the loop it can be
	// unset, or carry raw xprofile data that was never filtered for this viewer - and preferring it
	// is how bp_get_member_name() came to leak a hidden surname on the members directory. One
	// resolution per row is cheap: bp_core_get_user_displaynames() primes the caches it reads.
	$name = bboss_core_get_user_displayname( bboss_get_group_member_id() );

	return is_string( $name ) ? $name : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_display_name' ) && ! function_exists( 'bb_get_group_member_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_display_name()}.
	 *
	 * @deprecated Use bboss_get_group_member_display_name() instead.
	 */
	function bb_get_group_member_display_name() {
		return bboss_get_group_member_display_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group member displayed name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_name() {
	echo esc_html( bboss_get_group_member_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_name' ) && ! function_exists( 'bp_group_member_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_name()}.
	 *
	 * @deprecated Use bboss_group_member_name() instead.
	 */
	function bp_group_member_name() {
		return bboss_group_member_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the group member displayed name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_name() {
	global $members_template;

	/**
	 * Filters the group member display name of the current user in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $display_name Display name of the current user.
	 */
	return apply_filters( 'bp_get_group_member_name', bboss_get_group_member_display_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_name' ) && ! function_exists( 'bp_get_group_member_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_name()}.
	 *
	 * @deprecated Use bboss_get_group_member_name() instead.
	 */
	function bp_get_group_member_name() {
		return bboss_get_group_member_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output an anchor tag of the group member profile url with link of displayed name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_link() {
	echo wp_kses_post( bboss_get_group_member_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_link' ) && ! function_exists( 'bp_group_member_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_link()}.
	 *
	 * @deprecated Use bboss_group_member_link() instead.
	 */
	function bp_group_member_link() {
		return bboss_group_member_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the anchor tag of the group member profile url with link of displayed name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_link() {
	global $members_template;

	/**
	 * Filters the group member HTML link for the current user in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value HTML link for the current user.
	 */
	return apply_filters( 'bp_get_group_member_link', '<a href="' . esc_url( bboss_core_get_user_domain( $members_template->member->user_id, $members_template->member->user_nicename, $members_template->member->user_login ) ) . '">' . esc_html( bboss_core_get_user_displayname( $members_template->member->user_id ) ) . '</a>' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_link' ) && ! function_exists( 'bp_get_group_member_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_link()}.
	 *
	 * @deprecated Use bboss_get_group_member_link() instead.
	 */
	function bp_get_group_member_link() {
		return bboss_get_group_member_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the current group member profile url in the loop.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_group_member_domain() {
	echo esc_url( bboss_get_group_member_domain() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_domain' ) && ! function_exists( 'bp_group_member_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_domain()}.
	 *
	 * @deprecated Use bboss_group_member_domain() instead.
	 */
	function bp_group_member_domain() {
		return bboss_group_member_domain();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the current group member profile url in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_domain() {
	global $members_template;

	/**
	 * Filters the group member domain for the current user in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Domain for the current user.
	 */
	return apply_filters( 'bp_get_group_member_domain', bboss_core_get_user_domain( $members_template->member->user_id, $members_template->member->user_nicename, $members_template->member->user_login ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_domain' ) && ! function_exists( 'bp_get_group_member_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_domain()}.
	 *
	 * @deprecated Use bboss_get_group_member_domain() instead.
	 */
	function bp_get_group_member_domain() {
		return bboss_get_group_member_domain();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output connection status between current member and displayed member in group (pending/connected/not connected).
 *
 * @since BuddyPress 1.2.0
 */
function bboss_group_member_is_friend() {
	echo esc_html( bboss_get_group_member_is_friend() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_is_friend' ) && ! function_exists( 'bp_group_member_is_friend' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_is_friend()}.
	 *
	 * @deprecated Use bboss_group_member_is_friend() instead.
	 */
	function bp_group_member_is_friend() {
		return bboss_group_member_is_friend();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get connection status between current member and displayed member in group (pending/connected/not connected).
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_is_friend() {
	global $members_template;

	if ( ! isset( $members_template->member->is_friend ) ) {
		$friend_status = 'not_friends';
	} else {
		$friend_status = ( 0 == $members_template->member->is_friend )
			? 'pending'
			: 'is_friend';
	}

	/**
	 * Filters the friendship status between current user and displayed user in group member loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $friend_status Current status of the friendship.
	 */
	return apply_filters( 'bp_get_group_member_is_friend', $friend_status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_is_friend' ) && ! function_exists( 'bp_get_group_member_is_friend' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_is_friend()}.
	 *
	 * @deprecated Use bboss_get_group_member_is_friend() instead.
	 */
	function bp_get_group_member_is_friend() {
		return bboss_get_group_member_is_friend();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output if current group member is banned.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_is_banned() {
	echo esc_html( bboss_get_group_member_is_banned() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_is_banned' ) && ! function_exists( 'bp_group_member_is_banned' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_is_banned()}.
	 *
	 * @deprecated Use bboss_group_member_is_banned() instead.
	 */
	function bp_group_member_is_banned() {
		return bboss_group_member_is_banned();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Check if current group member is banned.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_is_banned() {
	global $members_template;

	/**
	 * Filters whether the member is banned from the current group.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param bool $is_banned Whether or not the member is banned.
	 */
	return apply_filters( 'bp_get_group_member_is_banned', $members_template->member->is_banned );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_is_banned' ) && ! function_exists( 'bp_get_group_member_is_banned' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_is_banned()}.
	 *
	 * @deprecated Use bboss_get_group_member_is_banned() instead.
	 */
	function bp_get_group_member_is_banned() {
		return bboss_get_group_member_is_banned();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group member class 'banned-user' for banned members.
 *
 * @since BuddyPress 1.2.6
 */
function bboss_group_member_css_class() {
	global $members_template;

	if ( $members_template->member->is_banned ) {

		/**
		 * Filters the class to add to the HTML if member is banned.
		 *
		 * @since BuddyPress 1.2.6
		 *
		 * @param string $value HTML class to add.
		 */
		echo esc_attr( apply_filters( 'bp_group_member_css_class', 'banned-user' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_css_class' ) && ! function_exists( 'bp_group_member_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_css_class()}.
	 *
	 * @deprecated Use bboss_group_member_css_class() instead.
	 */
	function bp_group_member_css_class() {
		return bboss_group_member_css_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the joined date for the current member in the group member loop.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.7.0 Added $args as a parameter.
 *
 * @param array|string $args {@see bboss_get_group_member_joined_since()}
 * @return string|null
 */
function bboss_group_member_joined_since( $args = array() ) {
	echo esc_html( bboss_get_group_member_joined_since( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_joined_since' ) && ! function_exists( 'bp_group_member_joined_since' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_joined_since()}.
	 *
	 * @deprecated Use bboss_group_member_joined_since() instead.
	 */
	function bp_group_member_joined_since( $args = array() ) {
		return bboss_group_member_joined_since( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the joined date for the current member in the group member loop.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.7.0 Added $args as a parameter.
	 *
	 * @param array|string $args {
	 *     Array of optional parameters.
	 *
	 *     @type bool $relative Optional. If true, returns relative joined date. eg. joined 5 months ago.
	 *                          If false, returns joined date value from database. Default: true.
	 * }
	 * @return string
	 */
function bboss_get_group_member_joined_since( $args = array() ) {
	global $wpdb, $members_template;

	$bp = bboss();

	$r = bboss_parse_args(
		$args,
		array(
			'relative' => true,
		),
		'group_member_joined_since'
	);

	/**
	 * Set user date to user registered date when date_modified is 0000-00-00 00:00:00
	 * This 0000-00-00 00:00:00 issue will occur only in previously created group via LD > BP group sync functionality.
	 */
	if ( strtotime( $members_template->member->date_modified ) < 0 ) {

		// Get current group id.
		$current_group_id = bboss_get_current_group_id();

		// Get group object.
		$args  = array(
			'group_id' => $current_group_id,
		);
		$group = bboss_groups_get_group( $args );

		$wpdb->query( $wpdb->prepare( "UPDATE {$bp->groups->table_name_members} SET date_modified = %s WHERE group_id = %d AND user_id = %d ", $group->date_created, $current_group_id, $members_template->member->ID ) );

		$members_template->member->date_modified = $group->date_created;
	}

	// We do not want relative time, so return now.
	// @todo Should the 'bp_get_group_member_joined_since' filter be applied here?
	if ( ! $r['relative'] ) {
		return esc_attr( $members_template->member->date_modified );
	}

	/**
	 * Filters the joined since time for the current member in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Joined since time.
	 */
	return apply_filters(
		'bp_get_group_member_joined_since',
		bboss_core_get_last_activity(
			$members_template->member->date_modified,
			/* translators: %s: Last joined date of member in the group. */
			esc_html__( 'Joined %s', 'buddyboss' )
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_joined_since' ) && ! function_exists( 'bp_get_group_member_joined_since' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_joined_since()}.
	 *
	 * @deprecated Use bboss_get_group_member_joined_since() instead.
	 */
	function bp_get_group_member_joined_since( $args = array() ) {
		return bboss_get_group_member_joined_since( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the current group member id in the loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_id() {
	echo esc_attr( bboss_get_group_member_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_id' ) && ! function_exists( 'bp_group_member_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_id()}.
	 *
	 * @deprecated Use bboss_group_member_id() instead.
	 */
	function bp_group_member_id() {
		return bboss_group_member_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the current group member id in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_id() {
	global $members_template;

	/**
	 * Filters the member's user ID for group members loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $user_id User ID of the member.
	 */
	return apply_filters( 'bp_get_group_member_id', $members_template->member->user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_id' ) && ! function_exists( 'bp_get_group_member_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_id()}.
	 *
	 * @deprecated Use bboss_get_group_member_id() instead.
	 */
	function bp_get_group_member_id() {
		return bboss_get_group_member_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if total group member count is greater than set pagination limit.
 *
 * @since BuddyPress 1.0.0
 *
 * @return bool
 */
function bboss_group_member_needs_pagination() {
	global $members_template;

	if ( $members_template->total_member_count > $members_template->pag_num ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_needs_pagination' ) && ! function_exists( 'bp_group_member_needs_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_needs_pagination()}.
	 *
	 * @deprecated Use bboss_group_member_needs_pagination() instead.
	 */
	function bp_group_member_needs_pagination() {
		return bboss_group_member_needs_pagination();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the current page id in the loop.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_pag_id() {
	echo esc_attr( bboss_get_group_pag_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_pag_id' ) && ! function_exists( 'bp_group_pag_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_pag_id()}.
	 *
	 * @deprecated Use bboss_group_pag_id() instead.
	 */
	function bp_group_pag_id() {
		return bboss_group_pag_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the current page id in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_pag_id() {

	/**
	 * Filters the string to be used as the group pag id.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Value to use for the pag id.
	 */
	return apply_filters( 'bp_get_group_pag_id', 'pag' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_pag_id' ) && ! function_exists( 'bp_get_group_pag_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_pag_id()}.
	 *
	 * @deprecated Use bboss_get_group_pag_id() instead.
	 */
	function bp_get_group_pag_id() {
		return bboss_get_group_pag_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output HTML group member pagination.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_pagination() {
	echo wp_kses_post( bboss_get_group_member_pagination() );
	wp_nonce_field( 'bp_groups_member_list', '_member_pag_nonce' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_pagination' ) && ! function_exists( 'bp_group_member_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_pagination()}.
	 *
	 * @deprecated Use bboss_group_member_pagination() instead.
	 */
	function bp_group_member_pagination() {
		return bboss_group_member_pagination();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get HTML group member pagination.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_pagination() {
	global $members_template;

	/**
	 * Filters the HTML markup to be used for group member listing pagination.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $pag_links HTML markup for the pagination.
	 */
	return apply_filters( 'bp_get_group_member_pagination', $members_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_pagination' ) && ! function_exists( 'bp_get_group_member_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_pagination()}.
	 *
	 * @deprecated Use bboss_get_group_member_pagination() instead.
	 */
	function bp_get_group_member_pagination() {
		return bboss_get_group_member_pagination();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output total number of group member pages and total number of group members.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_pagination_count() {
	echo esc_html( bboss_get_group_member_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_pagination_count' ) && ! function_exists( 'bp_group_member_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_pagination_count()}.
	 *
	 * @deprecated Use bboss_group_member_pagination_count() instead.
	 */
	function bp_group_member_pagination_count() {
		return bboss_group_member_pagination_count();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get total number of group member pages and total number of group members.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_member_pagination_count() {
	global $members_template;

	$start_num = intval( ( $members_template->pag_page - 1 ) * $members_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $members_template->pag_num - 1 ) > $members_template->total_member_count ) ? $members_template->total_member_count : $start_num + ( $members_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $members_template->total_member_count );

	/* translators: 1: number, 2: number, 3: number. */
	$message = sprintf( _n( 'Viewing 1 member', 'Viewing %1$s - %2$s of %3$s members', $members_template->total_member_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	/**
	 * Filters the "Viewing x-y of z members" pagination message.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value    "Viewing x-y of z members" text.
	 * @param string $from_num Total amount for the low value in the range.
	 * @param string $to_num   Total amount for the high value in the range.
	 * @param string $total    Total amount of members found.
	 */
	return apply_filters( 'bp_get_group_member_pagination_count', $message, $from_num, $to_num, $total );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_pagination_count' ) && ! function_exists( 'bp_get_group_member_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_group_member_pagination_count() instead.
	 */
	function bp_get_group_member_pagination_count() {
		return bboss_get_group_member_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group member pagination for admin.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_member_admin_pagination() {
	echo wp_kses_post( bboss_get_group_member_admin_pagination() );
	wp_nonce_field( 'bp_groups_member_admin_list', '_member_admin_pag_nonce' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_member_admin_pagination' ) && ! function_exists( 'bp_group_member_admin_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_member_admin_pagination()}.
	 *
	 * @deprecated Use bboss_group_member_admin_pagination() instead.
	 */
	function bp_group_member_admin_pagination() {
		return bboss_group_member_admin_pagination();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get group member pagination for admin.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return mixed
	 */
function bboss_get_group_member_admin_pagination() {
	global $members_template;

	return $members_template->pag_links;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_member_admin_pagination' ) && ! function_exists( 'bp_get_group_member_admin_pagination' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_member_admin_pagination()}.
	 *
	 * @deprecated Use bboss_get_group_member_admin_pagination() instead.
	 */
	function bp_get_group_member_admin_pagination() {
		return bboss_get_group_member_admin_pagination();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the contents of the current group's home page.
 *
 * You should only use this when on a single group page.
 *
 * @since BuddyPress 2.4.0
 */
function bboss_groups_front_template_part() {
	$located = bboss_groups_get_front_template();

	if ( false !== $located ) {
		$slug = str_replace( '.php', '', $located );

		/**
		 * Let plugins adding an action to bp_get_template_part get it from here
		 *
		 * @param string $slug Template part slug requested.
		 * @param string $name Template part name requested.
		 */
		do_action( 'get_template_part_' . $slug, $slug, false );

		load_template( $located, true );

	} elseif ( bboss_is_active( 'activity' ) ) {
		bboss_get_template_part( 'groups/single/activity' );

	} elseif ( bboss_is_active( 'members' ) ) {
		bboss_groups_members_template_part();
	}

	return $located;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_front_template_part' ) && ! function_exists( 'bp_groups_front_template_part' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_front_template_part()}.
	 *
	 * @deprecated Use bboss_groups_front_template_part() instead.
	 */
	function bp_groups_front_template_part() {
		return bboss_groups_front_template_part();
	}
}
// @bbwt-com-end compat-layer


/**
 * Locate a custom group front template if it exists.
 *
 * @since BuddyPress 2.4.0
 * @since BuddyPress 2.6.0 Adds the Group Type to the front template hierarchy.
 *
 * @param  BBoss_Groups_Group|null $group Optional. Falls back to current group if not passed.
 * @return string|bool                 Path to front template on success; boolean false on failure.
 */
function bboss_groups_get_front_template( $group = null ) {
	if ( ! is_a( $group, 'BBoss_Groups_Group' ) ) {
		$group = bboss_groups_get_current_group();
	}

	if ( ! isset( $group->id ) ) {
		return false;
	}

	if ( isset( $group->front_template ) ) {
		return $group->front_template;
	}

	$template_names = array(
		'groups/single/front-id-' . (int) $group->id . '.php',
		'groups/single/front-slug-' . sanitize_file_name( $group->slug ) . '.php',
	);

	if ( bboss_groups_get_group_types() ) {
		$group_type = bboss_groups_get_group_type( $group->id );
		if ( ! $group_type ) {
			$group_type = 'none';
		}

		$template_names[] = 'groups/single/front-group-type-' . sanitize_file_name( $group_type ) . '.php';
	}

	$template_names = array_merge(
		$template_names,
		array(
			'groups/single/front-status-' . sanitize_file_name( $group->status ) . '.php',
			'groups/single/front.php',
		)
	);

	/**
	 * Filters the hierarchy of group front templates corresponding to a specific group.
	 *
	 * @since BuddyPress 2.4.0
	 * @since BuddyPress 2.5.0 Added the `$group` parameter.
	 *
	 * @param array  $template_names Array of template paths.
	 * @param object $group          Group object.
	 */
	return bboss_locate_template( apply_filters( 'bp_groups_get_front_template', $template_names, $group ), false, true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_front_template' ) && ! function_exists( 'bp_groups_get_front_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_front_template()}.
	 *
	 * @deprecated Use bboss_groups_get_front_template() instead.
	 */
	function bp_groups_get_front_template( $group = null ) {
		return bboss_groups_get_front_template( $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Group members template.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_groups_members_template_part() {
	?>
	<div class="item-list-tabs" id="subnav" aria-label="<?php esc_attr_e( 'Group secondary navigation', 'buddyboss' ); ?>" role="navigation">
		<ul>
			<li class="groups-members-search" role="search">
				<?php bboss_directory_members_search_form(); ?>
			</li>

			<?php bboss_groups_members_filter(); ?>
			<?php

			/**
			 * Fires at the end of the group members search unordered list.
			 *
			 * Part of bboss_groups_members_template_part().
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_members_directory_member_sub_types' );
			?>

		</ul>
	</div>

	<h2 class="bp-screen-reader-text">
	<?php
		/* translators: accessibility text */
		esc_html_e( 'Members', 'buddyboss' );
	?>
	</h2>

	<div id="members-group-list" class="group_members dir-list">

		<?php bboss_get_template_part( 'groups/single/members' ); ?>

	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_members_template_part' ) && ! function_exists( 'bp_groups_members_template_part' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_members_template_part()}.
	 *
	 * @deprecated Use bboss_groups_members_template_part() instead.
	 */
	function bp_groups_members_template_part() {
		return bboss_groups_members_template_part();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Group members filters
 *
 * @since BuddyPress 2.0.0
 */
function bboss_groups_members_filter() {
	?>
	<li id="group_members-order-select" class="last filter">
		<label for="group_members-order-by"><?php esc_html_e( 'Order By:', 'buddyboss' ); ?></label>
		<select id="group_members-order-by">
			<option value="last_joined"><?php esc_html_e( 'Newest', 'buddyboss' ); ?></option>
			<option value="first_joined"><?php esc_html_e( 'Oldest', 'buddyboss' ); ?></option>

			<?php if ( bboss_is_active( 'activity' ) ) : ?>
				<option value="group_activity"><?php esc_html_e( 'Group Activity', 'buddyboss' ); ?></option>
			<?php endif; ?>

			<option value="alphabetical"><?php esc_html_e( 'Alphabetical', 'buddyboss' ); ?></option>

			<?php

			/**
			 * Fires at the end of the Group members filters select input.
			 *
			 * Useful for plugins to add more filter options.
			 *
			 * @since BuddyPress 2.0.0
			 */
			do_action( 'bp_groups_members_order_options' );
			?>

		</select>
	</li>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_members_filter' ) && ! function_exists( 'bp_groups_members_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_members_filter()}.
	 *
	 * @deprecated Use bboss_groups_members_filter() instead.
	 */
	function bp_groups_members_filter() {
		return bboss_groups_members_filter();
	}
}
// @bbwt-com-end compat-layer


/*
 * Group Creation Process Template Tags
 */

/**
 * Determine if the current logged in user can create groups.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if user can create groups. False otherwise.
 */
function bboss_user_can_create_groups() {

	// Super admin can always create groups.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		return true;
	}

	// Get group creation option, default to 0 (allowed).
	$restricted = (int) bboss_get_option( 'bp_restrict_group_creation', 0 );

	// Allow by default.
	$can_create = true;

	// Are regular users restricted?
	if ( $restricted ) {
		$can_create = false;
	}

	/**
	 * Filters if the current logged in user can create groups.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $can_create Whether the person can create groups.
	 * @param int  $restricted Whether or not group creation is restricted.
	 */
	return apply_filters( 'bp_user_can_create_groups', $can_create, $restricted );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_create_groups' ) && ! function_exists( 'bp_user_can_create_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_create_groups()}.
	 *
	 * @deprecated Use bboss_user_can_create_groups() instead.
	 */
	function bp_user_can_create_groups() {
		return bboss_user_can_create_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output HTML for group creation steps.
 *
 * @since BuddyPress 1.0.0
 *
 * @return bool
 */
function bboss_group_creation_tabs() {
	$bp = bboss();

	if ( ! is_array( $bp->groups->group_creation_steps ) ) {
		return false;
	}

	if ( ! bboss_get_groups_current_create_step() ) {
		$keys                            = array_keys( $bp->groups->group_creation_steps );
		$bp->groups->current_create_step = array_shift( $keys );
	}

	$counter = 1;

	foreach ( (array) $bp->groups->group_creation_steps as $slug => $step ) {
		$is_enabled = bboss_are_previous_group_creation_steps_complete( $slug );
		?>

		<li <?php echo ( ( bboss_get_groups_current_create_step() == $slug ) ? 'class="current"' : '' ); ?>>
			<?php
			if ( $is_enabled ) {
				?>
				<a href="<?php bboss_groups_directory_permalink(); ?>create/step/<?php echo esc_attr( $slug ); ?>/">
				<?php
			} else {
				?>
				<span>
				<?php
			}

			// The filtered number may carry markup (ReadyLaunch wraps it in a span), so allow only that.
			echo wp_kses(
				apply_filters( 'bb_group_creation_tab_number', $counter . '. ', $counter ),
				array(
					'span' => array(
						'class' => true,
					),
				)
			) . esc_html( $step['name'] );

			if ( $is_enabled ) {
				?>
				</a>
				<?php
			} else {
				?>
				</span>
			<?php } ?>
		</li>
		<?php
		$counter++;
	}

	unset( $is_enabled );

	/**
	 * Fires at the end of the creation of the group tabs.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'groups_creation_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creation_tabs' ) && ! function_exists( 'bp_group_creation_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creation_tabs()}.
	 *
	 * @deprecated Use bboss_group_creation_tabs() instead.
	 */
	function bp_group_creation_tabs() {
		return bboss_group_creation_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group creation step title.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_creation_stage_title() {
	$bp = bboss();

	/**
	 * Filters the group creation stage title.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value HTML markup for the group creation stage title.
	 */
	echo wp_kses_post( apply_filters( 'bp_group_creation_stage_title', '<span>- ' . $bp->groups->group_creation_steps[ bboss_get_groups_current_create_step() ]['name'] . '</span>' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creation_stage_title' ) && ! function_exists( 'bp_group_creation_stage_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creation_stage_title()}.
	 *
	 * @deprecated Use bboss_group_creation_stage_title() instead.
	 */
	function bp_group_creation_stage_title() {
		return bboss_group_creation_stage_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group creation next step url.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_creation_form_action() {
	echo esc_url( bboss_get_group_creation_form_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creation_form_action' ) && ! function_exists( 'bp_group_creation_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creation_form_action()}.
	 *
	 * @deprecated Use bboss_group_creation_form_action() instead.
	 */
	function bp_group_creation_form_action() {
		return bboss_group_creation_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the group creation next step url.
 *
 * @since BuddyPress 1.1.0
 *
 * @return mixed|void
 */
function bboss_get_group_creation_form_action() {
	$bp = bboss();

	if ( ! bboss_action_variable( 1 ) ) {
		$keys                    = array_keys( $bp->groups->group_creation_steps );
		$bp->action_variables[1] = array_shift( $keys );
	}

	/**
	 * Filters the group creation form action.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Action to be used with group creation form.
	 */
	return apply_filters( 'bp_get_group_creation_form_action', trailingslashit( bboss_get_groups_directory_permalink() . 'create/step/' . bboss_action_variable( 1 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creation_form_action' ) && ! function_exists( 'bp_get_group_creation_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creation_form_action()}.
	 *
	 * @deprecated Use bboss_get_group_creation_form_action() instead.
	 */
	function bp_get_group_creation_form_action() {
		return bboss_get_group_creation_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check which step is displayed during the group creation process.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $step_slug
 *
 * @return bool
 */
function bboss_is_group_creation_step( $step_slug ) {

	// Make sure we are in the groups component.
	if ( ! bboss_is_groups_component() || ! bboss_is_current_action( 'create' ) ) {
		return false;
	}

	$bp = bboss();

	// If this the first step, we can just accept and return true.
	$keys = array_keys( $bp->groups->group_creation_steps );
	if ( ! bboss_action_variable( 1 ) && array_shift( $keys ) == $step_slug ) {
		return true;
	}

	// Before allowing a user to see a group creation step we must make sure
	// previous steps are completed.
	if ( ! bboss_is_first_group_creation_step() ) {
		if ( ! bboss_are_previous_group_creation_steps_complete( $step_slug ) ) {
			return false;
		}
	}

	// Check the current step against the step parameter.
	if ( bboss_is_action_variable( $step_slug ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_creation_step' ) && ! function_exists( 'bp_is_group_creation_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_creation_step()}.
	 *
	 * @deprecated Use bboss_is_group_creation_step() instead.
	 */
	function bp_is_group_creation_step( $step_slug ) {
		return bboss_is_group_creation_step( $step_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check which group creation steps have been completed.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array $step_slugs
 *
 * @return bool
 */
function bboss_is_group_creation_step_complete( $step_slugs ) {
	$bp = bboss();

	if ( ! isset( $bp->groups->completed_create_steps ) ) {
		return false;
	}

	if ( is_array( $step_slugs ) ) {
		$found = true;

		foreach ( (array) $step_slugs as $step_slug ) {
			if ( ! in_array( $step_slug, $bp->groups->completed_create_steps ) ) {
				$found = false;
			}
		}

		return $found;
	} else {
		return in_array( $step_slugs, $bp->groups->completed_create_steps );
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_creation_step_complete' ) && ! function_exists( 'bp_is_group_creation_step_complete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_creation_step_complete()}.
	 *
	 * @deprecated Use bboss_is_group_creation_step_complete() instead.
	 */
	function bp_is_group_creation_step_complete( $step_slugs ) {
		return bboss_is_group_creation_step_complete( $step_slugs );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check all previous group creation steps are complete.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $step_slug
 *
 * @return bool
 */
function bboss_are_previous_group_creation_steps_complete( $step_slug ) {
	$bp = bboss();

	// If this is the first group creation step, return true.
	$keys = array_keys( $bp->groups->group_creation_steps );
	if ( array_shift( $keys ) == $step_slug ) {
		return true;
	}

	reset( $bp->groups->group_creation_steps );

	$previous_steps = array();

	// Get previous steps.
	foreach ( (array) $bp->groups->group_creation_steps as $slug => $name ) {
		if ( $slug === $step_slug ) {
			break;
		}

		$previous_steps[] = $slug;
	}

	return bboss_is_group_creation_step_complete( $previous_steps );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_are_previous_group_creation_steps_complete' ) && ! function_exists( 'bp_are_previous_group_creation_steps_complete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_are_previous_group_creation_steps_complete()}.
	 *
	 * @deprecated Use bboss_are_previous_group_creation_steps_complete() instead.
	 */
	function bp_are_previous_group_creation_steps_complete( $step_slug ) {
		return bboss_are_previous_group_creation_steps_complete( $step_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the newly created group ID after the creation process.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_new_group_id() {
	echo esc_attr( bboss_get_new_group_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_id' ) && ! function_exists( 'bp_new_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_id()}.
	 *
	 * @deprecated Use bboss_new_group_id() instead.
	 */
	function bp_new_group_id() {
		return bboss_new_group_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the newly created group ID after the creation process.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return int
	 */
function bboss_get_new_group_id() {
	$bp           = bboss();
	$new_group_id = isset( $bp->groups->new_group_id )
		? $bp->groups->new_group_id
		: 0;

	/**
	 * Filters the new group ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $new_group_id ID of the new group.
	 */
	return (int) apply_filters( 'bp_get_new_group_id', $new_group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_id' ) && ! function_exists( 'bp_get_new_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_id()}.
	 *
	 * @deprecated Use bboss_get_new_group_id() instead.
	 */
	function bp_get_new_group_id() {
		return bboss_get_new_group_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the newly created group name after the creation process.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_new_group_name() {
	echo bboss_get_new_group_name(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the getter's own esc_attr()/esc_textarea() filter.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_name' ) && ! function_exists( 'bp_new_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_name()}.
	 *
	 * @deprecated Use bboss_new_group_name() instead.
	 */
	function bp_new_group_name() {
		return bboss_new_group_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the newly created group name after the creation process.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_new_group_name() {
	$bp   = bboss();
	$name = isset( $bp->groups->current_group->name )
		? $bp->groups->current_group->name
		: '';

	/**
	 * Filters the new group name.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $name Name of the new group.
	 */
	return apply_filters( 'bp_get_new_group_name', $name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_name' ) && ! function_exists( 'bp_get_new_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_name()}.
	 *
	 * @deprecated Use bboss_get_new_group_name() instead.
	 */
	function bp_get_new_group_name() {
		return bboss_get_new_group_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the newly created group description after the creation process.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_new_group_description() {
	echo bboss_get_new_group_description(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the getter's own esc_attr()/esc_textarea() filter.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_description' ) && ! function_exists( 'bp_new_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_description()}.
	 *
	 * @deprecated Use bboss_new_group_description() instead.
	 */
	function bp_new_group_description() {
		return bboss_new_group_description();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the newly created group description after the creation process.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_new_group_description() {
	$bp          = bboss();
	$description = isset( $bp->groups->current_group->description )
		? $bp->groups->current_group->description
		: '';

	/**
	 * Filters the new group description.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $name Description of the new group.
	 */
	return apply_filters( 'bp_get_new_group_description', $description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_description' ) && ! function_exists( 'bp_get_new_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_description()}.
	 *
	 * @deprecated Use bboss_get_new_group_description() instead.
	 */
	function bp_get_new_group_description() {
		return bboss_get_new_group_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output if the newly created group has forums enabled.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_new_group_enable_forum() {
	echo esc_html( bboss_get_new_group_enable_forum() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_enable_forum' ) && ! function_exists( 'bp_new_group_enable_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_enable_forum()}.
	 *
	 * @deprecated Use bboss_new_group_enable_forum() instead.
	 */
	function bp_new_group_enable_forum() {
		return bboss_new_group_enable_forum();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Check if the newly created group has forums enabled.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return int
	 */
function bboss_get_new_group_enable_forum() {
	$bp    = bboss();
	$forum = isset( $bp->groups->current_group->enable_forum )
		? $bp->groups->current_group->enable_forum
		: false;

	/**
	 * Filters whether or not to enable forums for the new group.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $forum Whether or not to enable forums.
	 */
	return (int) apply_filters( 'bp_get_new_group_enable_forum', $forum );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_enable_forum' ) && ! function_exists( 'bp_get_new_group_enable_forum' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_enable_forum()}.
	 *
	 * @deprecated Use bboss_get_new_group_enable_forum() instead.
	 */
	function bp_get_new_group_enable_forum() {
		return bboss_get_new_group_enable_forum();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the newly created group privacy.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_new_group_status() {
	echo esc_attr( bboss_get_new_group_status() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_status' ) && ! function_exists( 'bp_new_group_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_status()}.
	 *
	 * @deprecated Use bboss_new_group_status() instead.
	 */
	function bp_new_group_status() {
		return bboss_new_group_status();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the newly created group privacy.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_new_group_status() {
	$bp     = bboss();
	$status = isset( $bp->groups->current_group->status )
		? $bp->groups->current_group->status
		: 'public';

	/**
	 * Filters the new group status.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $status Status for the new group.
	 */
	return apply_filters( 'bp_get_new_group_status', $status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_status' ) && ! function_exists( 'bp_get_new_group_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_status()}.
	 *
	 * @deprecated Use bboss_get_new_group_status() instead.
	 */
	function bp_get_new_group_status() {
		return bboss_get_new_group_status();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the avatar for the group currently being created
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_core_fetch_avatar() For more information on accepted arguments
 *
 * @param array|string $args See bboss_core_fetch_avatar().
 */
function bboss_new_group_avatar( $args = '' ) {
	echo bboss_get_new_group_avatar( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_avatar' ) && ! function_exists( 'bp_new_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_avatar()}.
	 *
	 * @deprecated Use bboss_new_group_avatar() instead.
	 */
	function bp_new_group_avatar( $args = '' ) {
		return bboss_new_group_avatar( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the avatar for the group currently being created
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and return values.
	 *
	 * @param array|string $args {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see {@link bboss_core_fetch_avatar()}.
	 *
	 *     @type string   $alt     Default: 'Group photo'.
	 *     @type string   $class   Default: 'avatar'.
	 *     @type string   $type    Default: 'full'.
	 *     @type int|bool $width   Default: false.
	 *     @type int|bool $height  Default: false.
	 *     @type string   $id      Passed to $css_id parameter. Default: 'avatar-crop-preview'.
	 * }
	 * @return string       The avatar for the group being created
	 */
function bboss_get_new_group_avatar( $args = '' ) {

	// Parse arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'   => 'full',
			'width'  => false,
			'height' => false,
			'class'  => 'avatar',
			'id'     => 'avatar-crop-preview',
			'alt'    => __( 'Group photo', 'buddyboss' ),
		),
		'get_new_group_avatar'
	);

	// Merge parsed arguments with object specific data.
	$r = array_merge(
		$r,
		array(
			'item_id'    => bboss_get_current_group_id(),
			'object'     => 'group',
			'avatar_dir' => 'group-avatars',
		)
	);

	// Get the avatar.
	$avatar = bboss_core_fetch_avatar( $r );

	/**
	 * Filters the new group avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $avatar HTML markup for the new group avatar.
	 * @param array  $r      Array of parsed arguments for the group avatar.
	 * @param array  $args   Array of original arguments passed to the function.
	 */
	return apply_filters( 'bp_get_new_group_avatar', $avatar, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_avatar' ) && ! function_exists( 'bp_get_new_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_avatar()}.
	 *
	 * @deprecated Use bboss_get_new_group_avatar() instead.
	 */
	function bp_get_new_group_avatar( $args = '' ) {
		return bboss_get_new_group_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Escape & output the URL to the previous group creation step
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_creation_previous_link() {
	echo esc_url( bboss_get_group_creation_previous_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_creation_previous_link' ) && ! function_exists( 'bp_group_creation_previous_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_creation_previous_link()}.
	 *
	 * @deprecated Use bboss_group_creation_previous_link() instead.
	 */
	function bp_group_creation_previous_link() {
		return bboss_group_creation_previous_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the URL to the previous group creation step
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_group_creation_previous_link() {
	$bp    = bboss();
	$steps = array_keys( $bp->groups->group_creation_steps );

	// Loop through steps.
	foreach ( $steps as $slug ) {

		// Break when the current step is found.
		if ( bboss_is_action_variable( $slug ) ) {
			break;
		}

		// Add slug to previous steps.
		$previous_steps[] = $slug;
	}

	// Generate the URL for the previous step.
	$group_directory = bboss_get_groups_directory_permalink();
	$create_step     = 'create/step/';
	$previous_step   = array_pop( $previous_steps );
	$url             = trailingslashit( $group_directory . $create_step . $previous_step );

	/**
	 * Filters the permalink for the previous step with the group creation process.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $url Permalink for the previous step.
	 */
	return apply_filters( 'bp_get_group_creation_previous_link', $url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_creation_previous_link' ) && ! function_exists( 'bp_get_group_creation_previous_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_creation_previous_link()}.
	 *
	 * @deprecated Use bboss_get_group_creation_previous_link() instead.
	 */
	function bp_get_group_creation_previous_link() {
		return bboss_get_group_creation_previous_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echoes the current group creation step.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_groups_current_create_step() {
	echo esc_attr( bboss_get_groups_current_create_step() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_current_create_step' ) && ! function_exists( 'bp_groups_current_create_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_current_create_step()}.
	 *
	 * @deprecated Use bboss_groups_current_create_step() instead.
	 */
	function bp_groups_current_create_step() {
		return bboss_groups_current_create_step();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the current group creation step. If none is found, returns an empty string.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string $current_create_step
	 */
function bboss_get_groups_current_create_step() {
	$bp = bboss();

	if ( ! empty( $bp->groups->current_create_step ) ) {
		$current_create_step = $bp->groups->current_create_step;
	} else {
		$current_create_step = '';
	}

	/**
	 * Filters the current group creation step.
	 *
	 * If none is found, returns an empty string.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $current_create_step Current step in the group creation process.
	 */
	return apply_filters( 'bp_get_groups_current_create_step', $current_create_step );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_current_create_step' ) && ! function_exists( 'bp_get_groups_current_create_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_current_create_step()}.
	 *
	 * @deprecated Use bboss_get_groups_current_create_step() instead.
	 */
	function bp_get_groups_current_create_step() {
		return bboss_get_groups_current_create_step();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the user looking at the last step in the group creation process.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $step Step to compare.
 * @return bool True if yes, False if no
 */
function bboss_is_last_group_creation_step( $step = '' ) {

	// Use current step, if no step passed.
	if ( empty( $step ) ) {
		$step = bboss_get_groups_current_create_step();
	}

	// Get the last step.
	$bp     = bboss();
	$steps  = array_keys( $bp->groups->group_creation_steps );
	$l_step = array_pop( $steps );

	// Compare last step to step.
	$retval = ( $l_step === $step );

	/**
	 * Filters whether or not user is looking at last step in group creation process.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param bool   $retval Whether or not we are looking at last step.
	 * @param array  $steps  Array of steps from the group creation process.
	 * @param string $step   Step to compare.
	 */
	return (bool) apply_filters( 'bp_is_last_group_creation_step', $retval, $steps, $step );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_last_group_creation_step' ) && ! function_exists( 'bp_is_last_group_creation_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_last_group_creation_step()}.
	 *
	 * @deprecated Use bboss_is_last_group_creation_step() instead.
	 */
	function bp_is_last_group_creation_step( $step = '' ) {
		return bboss_is_last_group_creation_step( $step );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the user looking at the first step in the group creation process
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $step Step to compare.
 * @return bool True if yes, False if no
 */
function bboss_is_first_group_creation_step( $step = '' ) {

	// Use current step, if no step passed.
	if ( empty( $step ) ) {
		$step = bboss_get_groups_current_create_step();
	}

	// Get the first step.
	$bp     = bboss();
	$steps  = array_keys( $bp->groups->group_creation_steps );
	$f_step = array_shift( $steps );

	// Compare first step to step.
	$retval = ( $f_step === $step );

	/**
	 * Filters whether or not user is looking at first step in group creation process.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param bool   $retval Whether or not we are looking at first step.
	 * @param array  $steps  Array of steps from the group creation process.
	 * @param string $step   Step to compare.
	 */
	return (bool) apply_filters( 'bp_is_first_group_creation_step', $retval, $steps, $step );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_first_group_creation_step' ) && ! function_exists( 'bp_is_first_group_creation_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_first_group_creation_step()}.
	 *
	 * @deprecated Use bboss_is_first_group_creation_step() instead.
	 */
	function bp_is_first_group_creation_step( $step = '' ) {
		return bboss_is_first_group_creation_step( $step );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a list of friends who can be invited to a group
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $args Array of arguments for friends list output.
 */
function bboss_new_group_invite_friend_list( $args = array() ) {
	echo bboss_get_new_group_invite_friend_list( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup escaped per value when built; wp_kses_post() would strip the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_group_invite_friend_list' ) && ! function_exists( 'bp_new_group_invite_friend_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_group_invite_friend_list()}.
	 *
	 * @deprecated Use bboss_new_group_invite_friend_list() instead.
	 */
	function bp_new_group_invite_friend_list( $args = array() ) {
		return bboss_new_group_invite_friend_list( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return a list of friends who can be invited to a group
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array $args Array of arguments for friends list output.
	 * @return false|string HTML list of checkboxes, or false
	 */
function bboss_get_new_group_invite_friend_list( $args = array() ) {

	// Bail if no friends component.
	if ( ! bboss_is_active( 'friends' ) ) {
		return false;
	}

	// Parse arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'user_id'   => bboss_loggedin_user_id(),
			'group_id'  => false,
			'before'    => '',
			'separator' => 'li',
			'after'     => '',
		),
		'group_invite_friend_list'
	);

	// No group passed, so look for new or current group ID's.
	if ( empty( $r['group_id'] ) ) {
		$bp            = bboss();
		$r['group_id'] = ! empty( $bp->groups->new_group_id )
			? $bp->groups->new_group_id
			: $bp->groups->current_group->id;
	}

	// Setup empty items array.
	$items = array();

	// Build list markup parent elements.
	$before = '';
	if ( ! empty( $r['before'] ) ) {
		$before = $r['before'];
	}

	$after = '';
	if ( ! empty( $r['after'] ) ) {
		$after = $r['after'];
	}

	// Get user's friends who are not in this group already.
	$friends = bboss_friends_get_friends_invite_list( $r['user_id'], $r['group_id'] );

	if ( ! empty( $friends ) ) {

		// Get already invited users.
		$invites = bboss_groups_get_invites_for_group( $r['user_id'], $r['group_id'] );

		for ( $i = 0, $count = count( $friends ); $i < $count; ++$i ) {
			$checked = in_array( (int) $friends[ $i ]['id'], (array) $invites );
			$items[] = '<' . $r['separator'] . '><label for="f-' . esc_attr( $friends[ $i ]['id'] ) . '"><input' . checked( $checked, true, false ) . ' type="checkbox" name="friends[]" id="f-' . esc_attr( $friends[ $i ]['id'] ) . '" value="' . esc_attr( $friends[ $i ]['id'] ) . '" /> ' . esc_html( $friends[ $i ]['full_name'] ) . '</label></' . $r['separator'] . '>';
		}
	}

	/**
	 * Filters the array of friends who can be invited to a group.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param array $items Array of friends.
	 * @param array $r     Parsed arguments from bboss_get_new_group_invite_friend_list()
	 * @param array $args  Unparsed arguments from bboss_get_new_group_invite_friend_list()
	 */
	$invitable_friends = apply_filters( 'bp_get_new_group_invite_friend_list', $items, $r, $args );

	if ( ! empty( $invitable_friends ) && is_array( $invitable_friends ) ) {
		$retval = $before . implode( "\n", $invitable_friends ) . $after;
	} else {
		$retval = false;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_new_group_invite_friend_list' ) && ! function_exists( 'bp_get_new_group_invite_friend_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_new_group_invite_friend_list()}.
	 *
	 * @deprecated Use bboss_get_new_group_invite_friend_list() instead.
	 */
	function bp_get_new_group_invite_friend_list( $args = array() ) {
		return bboss_get_new_group_invite_friend_list( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output group search form on group directory page.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_directory_groups_search_form() {

	$query_arg = bboss_core_get_component_search_query_arg( 'groups' );

	if ( ! empty( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		$search_value = sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; unslashed and sanitised with sanitize_text_field() here, and escaped with esc_attr() where it is printed.
	} else {
		$search_value = bboss_get_search_default_text( 'groups' );
	}

	$search_form_html = '<form action="" method="get" id="search-groups-form">
		<label for="groups_search"><input type="text" name="' . esc_attr( $query_arg ) . '" id="groups_search" placeholder="' . esc_attr( $search_value ) . '" /></label>
		<input type="submit" id="groups_search_submit" name="groups_search_submit" value="' . __( 'Search', 'buddyboss' ) . '" />
	</form>';

	/**
	 * Filters the HTML markup for the groups search form.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $search_form_html HTML markup for the search form.
	 */
	echo apply_filters( 'bp_directory_groups_search_form', $search_form_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered search-form template (contains <form>/<input>); wp_kses_post() would strip the form controls.

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_directory_groups_search_form' ) && ! function_exists( 'bp_directory_groups_search_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_directory_groups_search_form()}.
	 *
	 * @deprecated Use bboss_directory_groups_search_form() instead.
	 */
	function bp_directory_groups_search_form() {
		return bboss_directory_groups_search_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays group header tabs.
 *
 * @since BuddyPress 1.0.0
 *
 * @todo Deprecate?
 */
function bboss_groups_header_tabs() {
	$user_groups = bboss_displayed_user_domain() . bboss_get_groups_slug();
	?>

	<li
	<?php
	if ( ! bboss_action_variable( 0 ) || bboss_is_action_variable( 'recently-active', 0 ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/recently-active' ) ); ?>"><?php esc_html_e( 'Recently Active', 'buddyboss' ); ?></a></li>
	<li
	<?php
	if ( bboss_is_action_variable( 'recently-joined', 0 ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/recently-joined' ) ); ?>"><?php esc_html_e( 'Recently Joined', 'buddyboss' ); ?></a></li>
	<li
	<?php
	if ( bboss_is_action_variable( 'most-popular', 0 ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/most-popular' ) ); ?>"><?php esc_html_e( 'Most Popular', 'buddyboss' ); ?></a></li>
	<li
	<?php
	if ( bboss_is_action_variable( 'admin-of', 0 ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/admin-of' ) ); ?>"><?php esc_html_e( 'Organizer Of', 'buddyboss' ); ?></a></li>
	<li
	<?php
	if ( bboss_is_action_variable( 'mod-of', 0 ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/mod-of' ) ); ?>"><?php esc_html_e( 'Moderator Of', 'buddyboss' ); ?></a></li>
	<li
	<?php
	if ( bboss_is_action_variable( 'alphabetically' ) ) :
		?>
		class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( $user_groups . '/my-groups/alphabetically' ) ); ?>"><?php esc_html_e( 'Alphabetically', 'buddyboss' ); ?></a></li>

	<?php
	do_action( 'groups_header_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_header_tabs' ) && ! function_exists( 'bp_groups_header_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_header_tabs()}.
	 *
	 * @deprecated Use bboss_groups_header_tabs() instead.
	 */
	function bp_groups_header_tabs() {
		return bboss_groups_header_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays group filter titles.
 *
 * @since BuddyPress 1.0.0
 *
 * @todo Deprecate?
 */
function bboss_groups_filter_title() {
	$current_filter = bboss_action_variable( 0 );

	switch ( $current_filter ) {
		case 'recently-active':
		default:
			esc_html_e( 'Recently Active', 'buddyboss' );
			break;
		case 'recently-joined':
			esc_html_e( 'Recently Joined', 'buddyboss' );
			break;
		case 'most-popular':
			esc_html_e( 'Most Popular', 'buddyboss' );
			break;
		case 'admin-of':
			esc_html_e( 'Administrator Of', 'buddyboss' );
			break;
		case 'mod-of':
			esc_html_e( 'Moderator Of', 'buddyboss' );
			break;
		case 'alphabetically':
			esc_html_e( 'Alphabetically', 'buddyboss' );
			break;
	}
	do_action( 'bp_groups_filter_title' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_filter_title' ) && ! function_exists( 'bp_groups_filter_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_filter_title()}.
	 *
	 * @deprecated Use bboss_groups_filter_title() instead.
	 */
	function bp_groups_filter_title() {
		return bboss_groups_filter_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo the current group type message.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_current_group_directory_type_message() {
	echo wp_kses_post( bboss_get_current_group_directory_type_message() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_group_directory_type_message' ) && ! function_exists( 'bp_current_group_directory_type_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_group_directory_type_message()}.
	 *
	 * @deprecated Use bboss_current_group_directory_type_message() instead.
	 */
	function bp_current_group_directory_type_message() {
		return bboss_current_group_directory_type_message();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate the current group type message.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @return string
	 */
function bboss_get_current_group_directory_type_message() {
	$type_object = bboss_groups_get_group_type_object( bboss_get_current_group_directory_type() );
	$message     = '';

	// Unknown type (e.g. a mistyped shortcode attribute): avoid a broken sentence and PHP warnings.
	if ( ! empty( $type_object ) && ! empty( $type_object->labels['name'] ) ) {
		/* translators: %s: group type label (wrapped in <strong>). */
		$message = sprintf( __( 'Viewing all groups that are %s', 'buddyboss' ), '<strong>' . $type_object->labels['name'] . '</strong>' );
	}

	/**
	 * Filters the current group type message.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $message Message to filter.
	 */
	return apply_filters( 'bp_get_current_group_type_message', $message );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_directory_type_message' ) && ! function_exists( 'bp_get_current_group_directory_type_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_directory_type_message()}.
	 *
	 * @deprecated Use bboss_get_current_group_directory_type_message() instead.
	 */
	function bp_get_current_group_directory_type_message() {
		return bboss_get_current_group_directory_type_message();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a specific group admin screen?
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $slug Admin screen slug.
 * @return bool
 */
function bboss_is_group_admin_screen( $slug = '' ) {
	return (bool) ( bboss_is_group_admin_page() && bboss_is_action_variable( $slug ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_admin_screen' ) && ! function_exists( 'bp_is_group_admin_screen' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_admin_screen()}.
	 *
	 * @deprecated Use bboss_is_group_admin_screen() instead.
	 */
	function bp_is_group_admin_screen( $slug = '' ) {
		return bboss_is_group_admin_screen( $slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Echoes the current group admin tab slug.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_group_current_admin_tab() {
	echo esc_attr( bboss_get_group_current_admin_tab() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_current_admin_tab' ) && ! function_exists( 'bp_group_current_admin_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_current_admin_tab()}.
	 *
	 * @deprecated Use bboss_group_current_admin_tab() instead.
	 */
	function bp_group_current_admin_tab() {
		return bboss_group_current_admin_tab();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the current group admin tab slug.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string $tab The current tab's slug.
	 */
function bboss_get_group_current_admin_tab() {
	if ( bboss_is_groups_component() && bboss_is_current_action( 'admin' ) ) {
		$tab = bboss_action_variable( 0 );
	} else {
		$tab = '';
	}

	/**
	 * Filters the current group admin tab slug.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $tab Current group admin tab slug.
	 */
	return apply_filters( 'bp_get_current_group_admin_tab', $tab );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_current_admin_tab' ) && ! function_exists( 'bp_get_group_current_admin_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_current_admin_tab()}.
	 *
	 * @deprecated Use bboss_get_group_current_admin_tab() instead.
	 */
	function bp_get_group_current_admin_tab() {
		return bboss_get_group_current_admin_tab();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the current group members tab slug.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_group_current_members_tab() {
	echo esc_attr( bboss_get_group_current_members_tab() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_current_members_tab' ) && ! function_exists( 'bp_group_current_members_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_current_members_tab()}.
	 *
	 * @deprecated Use bboss_group_current_members_tab() instead.
	 */
	function bp_group_current_members_tab() {
		return bboss_group_current_members_tab();
	}
}
// @bbwt-com-end compat-layer

/**
 * Returns the current group members tab slug.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string $tab The current tab's slug.
 */
function bboss_get_group_current_members_tab() {
	if ( bboss_is_groups_component() && bboss_is_current_action( 'members' ) ) {
		$tab = bboss_action_variable( 0 );
	} else {
		$tab = '';
	}

	/**
	 * Filters the current group members tab slug.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $tab Current group members tab slug.
	 */
	return apply_filters( 'bp_get_current_group_members_tab', $tab );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_current_members_tab' ) && ! function_exists( 'bp_get_group_current_members_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_current_members_tab()}.
	 *
	 * @deprecated Use bboss_get_group_current_members_tab() instead.
	 */
	function bp_get_group_current_members_tab() {
		return bboss_get_group_current_members_tab();
	}
}
// @bbwt-com-end compat-layer


/** Group Avatar Template Tags ************************************************/

/**
 * Outputs the current group avatar.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $type Thumb or full.
 */
function bboss_group_current_avatar( $type = 'thumb' ) {
	echo bboss_get_group_current_avatar( $type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_current_avatar' ) && ! function_exists( 'bp_group_current_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_current_avatar()}.
	 *
	 * @deprecated Use bboss_group_current_avatar() instead.
	 */
	function bp_group_current_avatar( $type = 'thumb' ) {
		return bboss_group_current_avatar( $type );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the current group avatar.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $type Thumb or full.
	 * @return string $tab The current tab's slug.
	 */
function bboss_get_group_current_avatar( $type = 'thumb' ) {

	$group_avatar = bboss_core_fetch_avatar(
		array(
			'item_id'    => bboss_get_current_group_id(),
			'object'     => 'group',
			'type'       => $type,
			'avatar_dir' => 'group-avatars',
			'alt'        => __( 'Group avatar', 'buddyboss' ),
			'class'      => 'avatar',
		)
	);

	/**
	 * Filters the current group avatar.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $group_avatar HTML markup for current group avatar.
	 */
	return apply_filters( 'bp_get_group_current_avatar', $group_avatar );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_current_avatar' ) && ! function_exists( 'bp_get_group_current_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_current_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_current_avatar() instead.
	 */
	function bp_get_group_current_avatar( $type = 'thumb' ) {
		return bboss_get_group_current_avatar( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return whether a group has an avatar.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int|bool $group_id Group ID to check.
 * @return boolean
 */
function bboss_get_group_has_avatar( $group_id = false ) {

	if ( false === $group_id ) {
		$group_id = bboss_get_current_group_id();
	}

	$group_avatar = bboss_core_fetch_avatar(
		array(
			'item_id' => $group_id,
			'object'  => 'group',
			'no_grav' => true,
			'html'    => false,
			'type'    => 'thumb',
		)
	);

	// Check that the avatar has '/default/GROUP_ID/' path.
	if ( false !== strpos( $group_avatar, '/default/' . $group_id . '/' ) ) {
		return false;
	}

	if ( false !== strpos( $group_avatar, '/' . $group_id . '/' ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_has_avatar' ) && ! function_exists( 'bp_get_group_has_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_has_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_has_avatar() instead.
	 */
	function bp_get_group_has_avatar( $group_id = false ) {
		return bboss_get_group_has_avatar( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output displayed group delete avatar url.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_avatar_delete_link() {
	echo esc_url( bboss_get_group_avatar_delete_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_avatar_delete_link' ) && ! function_exists( 'bp_group_avatar_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_avatar_delete_link()}.
	 *
	 * @deprecated Use bboss_group_avatar_delete_link() instead.
	 */
	function bp_group_avatar_delete_link() {
		return bboss_group_avatar_delete_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get displayed group delete avatar url.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_avatar_delete_link() {
	$bp = bboss();

	/**
	 * Filters the URL to delete the group avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value URL to delete the group avatar.
	 */
	return apply_filters( 'bp_get_group_avatar_delete_link', wp_nonce_url( trailingslashit( bboss_get_group_permalink( $bp->groups->current_group ) . 'admin/group-avatar/delete' ), 'bp_group_avatar_delete' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_avatar_delete_link' ) && ! function_exists( 'bp_get_group_avatar_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_avatar_delete_link()}.
	 *
	 * @deprecated Use bboss_get_group_avatar_delete_link() instead.
	 */
	function bp_get_group_avatar_delete_link() {
		return bboss_get_group_avatar_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Do action 'groups_custom_group_boxes'
 *
 * @todo deprecate?
 *
 * @since BuddyPress 1.0.0
 */
function bboss_custom_group_boxes() {
	do_action( 'groups_custom_group_boxes' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_group_boxes' ) && ! function_exists( 'bp_custom_group_boxes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_group_boxes()}.
	 *
	 * @deprecated Use bboss_custom_group_boxes() instead.
	 */
	function bp_custom_group_boxes() {
		return bboss_custom_group_boxes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Do action 'groups_custom_group_admin_tabs'
 *
 * @todo deprecate?
 *
 * @since BuddyPress 1.0.0
 */
function bboss_custom_group_admin_tabs() {
	do_action( 'groups_custom_group_admin_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_group_admin_tabs' ) && ! function_exists( 'bp_custom_group_admin_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_group_admin_tabs()}.
	 *
	 * @deprecated Use bboss_custom_group_admin_tabs() instead.
	 */
	function bp_custom_group_admin_tabs() {
		return bboss_custom_group_admin_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Do action 'groups_custom_group_fields_editable'
 *
 * @todo deprecate?
 *
 * @since BuddyPress 1.0.0
 */
function bboss_custom_group_fields_editable() {
	do_action( 'groups_custom_group_fields_editable' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_group_fields_editable' ) && ! function_exists( 'bp_custom_group_fields_editable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_group_fields_editable()}.
	 *
	 * @deprecated Use bboss_custom_group_fields_editable() instead.
	 */
	function bp_custom_group_fields_editable() {
		return bboss_custom_group_fields_editable();
	}
}
// @bbwt-com-end compat-layer


/**
 * Do action 'groups_custom_group_fields'
 *
 * @todo deprecate?
 *
 * @since BuddyPress 1.0.0
 */
function bboss_custom_group_fields() {
	do_action( 'groups_custom_group_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_group_fields' ) && ! function_exists( 'bp_custom_group_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_group_fields()}.
	 *
	 * @deprecated Use bboss_custom_group_fields() instead.
	 */
	function bp_custom_group_fields() {
		return bboss_custom_group_fields();
	}
}
// @bbwt-com-end compat-layer


/* Group Membership Requests *************************************************/

/**
 * Initialize a group membership request template loop.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *     @type int $group_id ID of the group. Defaults to current group.
 *     @type int $per_page Number of records to return per page. Default: 10.
 *     @type int $page     Page of results to return. Default: 1.
 *     @type int $max      Max number of items to return. Default: false.
 * }
 * @return bool True if there are requests, otherwise false.
 */
function bboss_group_has_membership_requests( $args = '' ) {
	global $requests_template;

	$r = bboss_parse_args(
		$args,
		array(
			'group_id' => bboss_get_current_group_id(),
			'per_page' => 10,
			'page'     => 1,
			'max'      => false,
		),
		'group_has_membership_requests'
	);

	$requests_template = new BBoss_Groups_Membership_Requests_Template( $r );

	/**
	 * Filters whether or not a group membership query has requests to display.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool                                   $value             Whether there are requests to display.
	 * @param BBoss_Groups_Membership_Requests_Template $requests_template Object holding the requests query results.
	 */
	return apply_filters( 'bp_group_has_membership_requests', $requests_template->has_requests(), $requests_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_has_membership_requests' ) && ! function_exists( 'bp_group_has_membership_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_has_membership_requests()}.
	 *
	 * @deprecated Use bboss_group_has_membership_requests() instead.
	 */
	function bp_group_has_membership_requests( $args = '' ) {
		return bboss_group_has_membership_requests( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the total number of group membership requests.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_group_membership_requests() {
	global $requests_template;

	return $requests_template->requests();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_membership_requests' ) && ! function_exists( 'bp_group_membership_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_membership_requests()}.
	 *
	 * @deprecated Use bboss_group_membership_requests() instead.
	 */
	function bp_group_membership_requests() {
		return bboss_group_membership_requests();
	}
}
// @bbwt-com-end compat-layer


/**
 * Start the loop to display all group membership requests.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_group_the_membership_request() {
	global $requests_template;

	return $requests_template->the_request();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_the_membership_request' ) && ! function_exists( 'bp_group_the_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_the_membership_request()}.
	 *
	 * @deprecated Use bboss_group_the_membership_request() instead.
	 */
	function bp_group_the_membership_request() {
		return bboss_group_the_membership_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output avatar of current membership request.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_user_avatar_thumb() {
	global $requests_template;

	/**
	 * Filters the requesting user's avatar thumbnail.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value HTML markup for the user's avatar thumbnail.
	 */
	echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
		'bp_group_request_user_avatar_thumb',
		bboss_core_fetch_avatar(
			array(
				'item_id' => $requests_template->request->user_id,
				'type'    => 'thumb',
				'alt'     => sprintf(
					/* translators: %s: member display name. */
					__(
						'Profile photo of %s',
						'buddyboss'
					),
					bboss_core_get_user_displayname( $requests_template->request->user_id )
				),
			)
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_user_avatar_thumb' ) && ! function_exists( 'bp_group_request_user_avatar_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_user_avatar_thumb()}.
	 *
	 * @deprecated Use bboss_group_request_user_avatar_thumb() instead.
	 */
	function bp_group_request_user_avatar_thumb() {
		return bboss_group_request_user_avatar_thumb();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reject group membership link.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_reject_link() {
	echo esc_url( bboss_get_group_request_reject_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_reject_link' ) && ! function_exists( 'bp_group_request_reject_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_reject_link()}.
	 *
	 * @deprecated Use bboss_group_request_reject_link() instead.
	 */
	function bp_group_request_reject_link() {
		return bboss_group_request_reject_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the reject group membership link.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @return mixed|void
	 */
function bboss_get_group_request_reject_link() {
	global $requests_template;

	$link = add_query_arg(
		array(
			'_wpnonce' => wp_create_nonce( 'groups_reject_membership_request' ),
			'user_id'  => $requests_template->request->user_id,
			'action'   => 'reject',
		),
		trailingslashit( bboss_get_group_permalink( bboss_groups_get_current_group() ) ) . 'admin/membership-requests/'
	);

	/**
	 * Filters the URL to use to reject a membership request.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string $value URL to use to reject a membership request.
	 */
	return apply_filters( 'bp_get_group_request_reject_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_request_reject_link' ) && ! function_exists( 'bp_get_group_request_reject_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_request_reject_link()}.
	 *
	 * @deprecated Use bboss_get_group_request_reject_link() instead.
	 */
	function bp_get_group_request_reject_link() {
		return bboss_get_group_request_reject_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the accept group membership link.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_accept_link() {
	echo esc_url( bboss_get_group_request_accept_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_accept_link' ) && ! function_exists( 'bp_group_request_accept_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_accept_link()}.
	 *
	 * @deprecated Use bboss_group_request_accept_link() instead.
	 */
	function bp_group_request_accept_link() {
		return bboss_group_request_accept_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the accept group membership link.
	 *
	 * @since BuddyPress 1.2.6
	 * @return mixed|void
	 */
function bboss_get_group_request_accept_link() {
	global $requests_template;

	$link = add_query_arg(
		array(
			'_wpnonce' => wp_create_nonce( 'groups_accept_membership_request' ),
			'user_id'  => $requests_template->request->user_id,
			'action'   => 'accept',
		),
		trailingslashit( bboss_get_group_permalink( bboss_groups_get_current_group() ) ) . 'admin/membership-requests/'
	);

	/**
	 * Filters the URL to use to accept a membership request.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string $value URL to use to accept a membership request.
	 */
	return apply_filters( 'bp_get_group_request_accept_link', $link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_request_accept_link' ) && ! function_exists( 'bp_get_group_request_accept_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_request_accept_link()}.
	 *
	 * @deprecated Use bboss_get_group_request_accept_link() instead.
	 */
	function bp_get_group_request_accept_link() {
		return bboss_get_group_request_accept_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the anchor tag with profile link of the member who requested group membership.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_user_link() {
	echo wp_kses_post( bboss_get_group_request_user_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_user_link' ) && ! function_exists( 'bp_group_request_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_user_link()}.
	 *
	 * @deprecated Use bboss_group_request_user_link() instead.
	 */
	function bp_group_request_user_link() {
		return bboss_group_request_user_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the anchor tag with profile link of the member who requested group membership.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @return mixed|void
	 */
function bboss_get_group_request_user_link() {
	global $requests_template;

	/**
	 * Filters the URL for the user requesting membership.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string $value URL for the user requestion membership.
	 */
	return apply_filters( 'bp_get_group_request_user_link', bboss_core_get_userlink( $requests_template->request->user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_request_user_link' ) && ! function_exists( 'bp_get_group_request_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_request_user_link()}.
	 *
	 * @deprecated Use bboss_get_group_request_user_link() instead.
	 */
	function bp_get_group_request_user_link() {
		return bboss_get_group_request_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the time when group membership was requested for displayed member.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_time_since_requested() {
	global $requests_template;

	/**
	 * Filters the formatted time since membership was requested.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Formatted time since membership was requested.
	 */
	/* translators: %s: date or time. */
	echo esc_html( apply_filters( 'bp_group_request_time_since_requested', sprintf( __( 'requested %s', 'buddyboss' ), bboss_core_time_since( $requests_template->request->date_modified ) ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_time_since_requested' ) && ! function_exists( 'bp_group_request_time_since_requested' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_time_since_requested()}.
	 *
	 * @deprecated Use bboss_group_request_time_since_requested() instead.
	 */
	function bp_group_request_time_since_requested() {
		return bboss_group_request_time_since_requested();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the member comments submitted with group membership request.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_group_request_comment() {
	global $requests_template;

	/**
	 * Filters the membership request comment left by user.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Membership request comment left by user.
	 */
	echo esc_html( apply_filters( 'bp_group_request_comment', wp_strip_all_tags( stripslashes( $requests_template->request->comments ) ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_request_comment' ) && ! function_exists( 'bp_group_request_comment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_request_comment()}.
	 *
	 * @deprecated Use bboss_group_request_comment() instead.
	 */
	function bp_group_request_comment() {
		return bboss_group_request_comment();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output pagination links for group membership requests.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_group_requests_pagination_links() {
	echo wp_kses_post( bboss_get_group_requests_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_requests_pagination_links' ) && ! function_exists( 'bp_group_requests_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_requests_pagination_links()}.
	 *
	 * @deprecated Use bboss_group_requests_pagination_links() instead.
	 */
	function bp_group_requests_pagination_links() {
		return bboss_group_requests_pagination_links();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get pagination links for group membership requests.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return string
	 */
function bboss_get_group_requests_pagination_links() {
	global $requests_template;

	/**
	 * Filters pagination links for group membership requests.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $value Pagination links for group membership requests.
	 */
	return apply_filters( 'bp_get_group_requests_pagination_links', $requests_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_requests_pagination_links' ) && ! function_exists( 'bp_get_group_requests_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_requests_pagination_links()}.
	 *
	 * @deprecated Use bboss_get_group_requests_pagination_links() instead.
	 */
	function bp_get_group_requests_pagination_links() {
		return bboss_get_group_requests_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output pagination count text for group membership requests.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_group_requests_pagination_count() {
	echo esc_html( bboss_get_group_requests_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_requests_pagination_count' ) && ! function_exists( 'bp_group_requests_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_requests_pagination_count()}.
	 *
	 * @deprecated Use bboss_group_requests_pagination_count() instead.
	 */
	function bp_group_requests_pagination_count() {
		return bboss_group_requests_pagination_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get pagination count text for group membership requests.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return string
	 */
function bboss_get_group_requests_pagination_count() {
	global $requests_template;

	$start_num = intval( ( $requests_template->pag_page - 1 ) * $requests_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $requests_template->pag_num - 1 ) > $requests_template->total_request_count ) ? $requests_template->total_request_count : $start_num + ( $requests_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $requests_template->total_request_count );

		/* translators: 1: number, 2: number, 3: number. */
		$message = sprintf( _n( 'Viewing 1 request', 'Viewing %1$s - %2$s of %3$s requests', $requests_template->total_request_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	/**
	 * Filters pagination count text for group membership requests.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $message  Pagination count text for group membership requests.
	 * @param string $from_num Total amount for the low value in the range.
	 * @param string $to_num   Total amount for the high value in the range.
	 * @param string $total    Total amount of members found.
	 */
	return apply_filters( 'bp_get_group_requests_pagination_count', $message, $from_num, $to_num, $total );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_requests_pagination_count' ) && ! function_exists( 'bp_get_group_requests_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_requests_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_group_requests_pagination_count() instead.
	 */
	function bp_get_group_requests_pagination_count() {
		return bboss_get_group_requests_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/** Group Invitations *********************************************************/

/**
 * Whether or not there are invites.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $args
 * @return bool|mixed|void
 */
function bboss_group_has_invites( $args = '' ) {
	global $invites_template, $group_id;

	$r = bboss_parse_args(
		$args,
		array(
			'group_id' => false,
			'user_id'  => bboss_loggedin_user_id(),
			'per_page' => 20,
			'page'     => 1,
		),
		'group_has_invites'
	);

	if ( empty( $r['group_id'] ) ) {
		if ( bboss_groups_get_current_group() ) {
			$r['group_id'] = bboss_get_current_group_id();
		} elseif ( ! empty( bboss()->groups->new_group_id ) ) {
			$r['group_id'] = bboss()->groups->new_group_id;
		}
	}

	// Set the global (for use in BP_Groups_Invite_Template::the_invite()).
	if ( empty( $group_id ) ) {
		$group_id = $r['group_id'];
	}

	if ( ! $group_id ) {
		return false;
	}

	$invites_template = new BBoss_Groups_Invite_Template( $r );

	/**
	 * Filters whether or not a group invites query has invites to display.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool                      $value            Whether there are requests to display.
	 * @param BBoss_Groups_Invite_Template $invites_template Object holding the invites query results.
	 */
	return apply_filters( 'bp_group_has_invites', $invites_template->has_invites(), $invites_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_has_invites' ) && ! function_exists( 'bp_group_has_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_has_invites()}.
	 *
	 * @deprecated Use bboss_group_has_invites() instead.
	 */
	function bp_group_has_invites( $args = '' ) {
		return bboss_group_has_invites( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Display group invite loop.
 *
 * @since BuddyPress 1.1.0
 *
 * @return mixed
 */
function bboss_group_invites() {
	global $invites_template;

	return $invites_template->invites();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invites' ) && ! function_exists( 'bp_group_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invites()}.
	 *
	 * @deprecated Use bboss_group_invites() instead.
	 */
	function bp_group_invites() {
		return bboss_group_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display group invite item within loop.
 *
 * @since BuddyPress 1.1.0
 *
 * @return mixed
 */
function bboss_group_the_invite() {
	global $invites_template;

	return $invites_template->the_invite();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_the_invite' ) && ! function_exists( 'bp_group_the_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_the_invite()}.
	 *
	 * @deprecated Use bboss_group_the_invite() instead.
	 */
	function bp_group_the_invite() {
		return bboss_group_the_invite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the displayed group invite item id within loop.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_invite_item_id() {
	echo esc_attr( bboss_get_group_invite_item_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_item_id' ) && ! function_exists( 'bp_group_invite_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_item_id()}.
	 *
	 * @deprecated Use bboss_group_invite_item_id() instead.
	 */
	function bp_group_invite_item_id() {
		return bboss_group_invite_item_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the displayed group invite item id within loop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_invite_item_id() {
	global $invites_template;

	/**
	 * Filters the group invite item ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Group invite item ID.
	 */
	return apply_filters( 'bp_get_group_invite_item_id', 'uid-' . $invites_template->invite->user->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_item_id' ) && ! function_exists( 'bp_get_group_invite_item_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_item_id()}.
	 *
	 * @deprecated Use bboss_get_group_invite_item_id() instead.
	 */
	function bp_get_group_invite_item_id() {
		return bboss_get_group_invite_item_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the displayed group invite member avatar.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_invite_user_avatar() {
	echo bboss_get_group_invite_user_avatar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_user_avatar' ) && ! function_exists( 'bp_group_invite_user_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_user_avatar()}.
	 *
	 * @deprecated Use bboss_group_invite_user_avatar() instead.
	 */
	function bp_group_invite_user_avatar() {
		return bboss_group_invite_user_avatar();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the displayed group invite member avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_invite_user_avatar() {
	global $invites_template;

	/**
	 * Filters the group invite user avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Group invite user avatar.
	 */
	return apply_filters( 'bp_get_group_invite_user_avatar', $invites_template->invite->user->avatar_thumb );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_user_avatar' ) && ! function_exists( 'bp_get_group_invite_user_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_user_avatar()}.
	 *
	 * @deprecated Use bboss_get_group_invite_user_avatar() instead.
	 */
	function bp_get_group_invite_user_avatar() {
		return bboss_get_group_invite_user_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group invite member profile link.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_invite_user_link() {
	echo wp_kses_post( bboss_get_group_invite_user_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_user_link' ) && ! function_exists( 'bp_group_invite_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_user_link()}.
	 *
	 * @deprecated Use bboss_group_invite_user_link() instead.
	 */
	function bp_group_invite_user_link() {
		return bboss_group_invite_user_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the group invite member profile link.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_invite_user_link() {
	global $invites_template;

	/**
	 * Filters the group invite user link.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Group invite user link.
	 */
	return apply_filters( 'bp_get_group_invite_user_link', bboss_core_get_userlink( $invites_template->invite->user->id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_user_link' ) && ! function_exists( 'bp_get_group_invite_user_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_user_link()}.
	 *
	 * @deprecated Use bboss_get_group_invite_user_link() instead.
	 */
	function bp_get_group_invite_user_link() {
		return bboss_get_group_invite_user_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the group invite member's last active time.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_invite_user_last_active() {
	echo esc_html( bboss_get_group_invite_user_last_active() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_user_last_active' ) && ! function_exists( 'bp_group_invite_user_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_user_last_active()}.
	 *
	 * @deprecated Use bboss_group_invite_user_last_active() instead.
	 */
	function bp_group_invite_user_last_active() {
		return bboss_group_invite_user_last_active();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the group invite member's last active time.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return mixed|void
	 */
function bboss_get_group_invite_user_last_active() {
	global $invites_template;

	/**
	 * Filters the group invite user's last active time.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Group invite user's last active time.
	 */
	return apply_filters( 'bp_get_group_invite_user_last_active', $invites_template->invite->user->last_active );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_user_last_active' ) && ! function_exists( 'bp_get_group_invite_user_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_user_last_active()}.
	 *
	 * @deprecated Use bboss_get_group_invite_user_last_active() instead.
	 */
	function bp_get_group_invite_user_last_active() {
		return bboss_get_group_invite_user_last_active();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output cancel invite url for displayed member group invite in loop.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_group_invite_user_remove_invite_url() {
	echo esc_url( bboss_get_group_invite_user_remove_invite_url() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_user_remove_invite_url' ) && ! function_exists( 'bp_group_invite_user_remove_invite_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_user_remove_invite_url()}.
	 *
	 * @deprecated Use bboss_group_invite_user_remove_invite_url() instead.
	 */
	function bp_group_invite_user_remove_invite_url() {
		return bboss_group_invite_user_remove_invite_url();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get cancel invite url for displayed member group invite in loop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_group_invite_user_remove_invite_url() {
	global $invites_template;

	$user_id = intval( $invites_template->invite->user->id );

	if ( bboss_is_current_action( 'create' ) ) {
		$uninvite_url = bboss_get_groups_directory_permalink() . 'create/step/group-invites/?user_id=' . $user_id;
	} else {
		$uninvite_url = trailingslashit( bboss_get_group_permalink( bboss_groups_get_current_group() ) . 'send-invites/remove/' . $user_id );
	}

	return wp_nonce_url( $uninvite_url, 'groups_invite_uninvite_user' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_user_remove_invite_url' ) && ! function_exists( 'bp_get_group_invite_user_remove_invite_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_user_remove_invite_url()}.
	 *
	 * @deprecated Use bboss_get_group_invite_user_remove_invite_url() instead.
	 */
	function bp_get_group_invite_user_remove_invite_url() {
		return bboss_get_group_invite_user_remove_invite_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output pagination links for group invitations.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_group_invite_pagination_links() {
	echo wp_kses_post( bboss_get_group_invite_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_pagination_links' ) && ! function_exists( 'bp_group_invite_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_pagination_links()}.
	 *
	 * @deprecated Use bboss_group_invite_pagination_links() instead.
	 */
	function bp_group_invite_pagination_links() {
		return bboss_group_invite_pagination_links();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get pagination links for group invitations.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return string
	 */
function bboss_get_group_invite_pagination_links() {
	global $invites_template;

	/**
	 * Filters the pagination links for group invitations.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $value Pagination links for group invitations.
	 */
	return apply_filters( 'bp_get_group_invite_pagination_links', $invites_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_pagination_links' ) && ! function_exists( 'bp_get_group_invite_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_pagination_links()}.
	 *
	 * @deprecated Use bboss_get_group_invite_pagination_links() instead.
	 */
	function bp_get_group_invite_pagination_links() {
		return bboss_get_group_invite_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output pagination count text for group invitations.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_group_invite_pagination_count() {
	echo esc_html( bboss_get_group_invite_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_invite_pagination_count' ) && ! function_exists( 'bp_group_invite_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_invite_pagination_count()}.
	 *
	 * @deprecated Use bboss_group_invite_pagination_count() instead.
	 */
	function bp_group_invite_pagination_count() {
		return bboss_group_invite_pagination_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get pagination count text for group invitations.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return string
	 */
function bboss_get_group_invite_pagination_count() {
	global $invites_template;

	$start_num = intval( ( $invites_template->pag_page - 1 ) * $invites_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $invites_template->pag_num - 1 ) > $invites_template->total_invite_count ) ? $invites_template->total_invite_count : $start_num + ( $invites_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $invites_template->total_invite_count );

	/* translators: 1: number, 2: number, 3: number. */
	$message = sprintf( _n( 'Viewing 1 invitation', 'Viewing %1$s - %2$s of %3$s invitations', $invites_template->total_invite_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	/** This filter is documented in bboss-groups/bboss-groups-template.php */
	return apply_filters( 'bp_get_groups_pagination_count', $message, $from_num, $to_num, $total );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_invite_pagination_count' ) && ! function_exists( 'bp_get_group_invite_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_invite_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_group_invite_pagination_count() instead.
	 */
	function bp_get_group_invite_pagination_count() {
		return bboss_get_group_invite_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/** Group RSS *****************************************************************/

/**
 * Hook group activity feed to <head>.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_groups_activity_feed() {

	// Bail if not viewing a single group or activity is not active.
	if ( ! bboss_is_active( 'groups' ) || ! bboss_is_active( 'activity' ) || ! bboss_is_group() ) {
		return;
	}
	?>

	<link rel="alternate" type="application/rss+xml" title="<?php bloginfo( 'name' ); ?> | <?php bboss_current_group_name(); ?> | <?php esc_html_e( 'Group Activity RSS Feed', 'buddyboss' ); ?>" href="<?php bboss_group_activity_feed_link(); ?>" />

	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_activity_feed' ) && ! function_exists( 'bp_groups_activity_feed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_activity_feed()}.
	 *
	 * @deprecated Use bboss_groups_activity_feed() instead.
	 */
	function bp_groups_activity_feed() {
		return bboss_groups_activity_feed();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_head', 'bp_groups_activity_feed' );

/**
 * Output the current group activity-stream RSS URL.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_group_activity_feed_link() {
	echo esc_url( bboss_get_group_activity_feed_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_activity_feed_link' ) && ! function_exists( 'bp_group_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_group_activity_feed_link() instead.
	 */
	function bp_group_activity_feed_link() {
		return bboss_group_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the current group activity-stream RSS URL.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string
	 */
function bboss_get_group_activity_feed_link() {
	$current_group = bboss_groups_get_current_group();
	$group_link    = bboss_get_group_permalink( $current_group ) . 'feed';
	$feed_link     = trailingslashit( $group_link );

	/**
	 * Filters the current group activity-stream RSS URL.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $feed_link Current group activity-stream RSS URL.
	 */
	return apply_filters( 'bp_get_group_activity_feed_link', $feed_link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_activity_feed_link' ) && ! function_exists( 'bp_get_group_activity_feed_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_activity_feed_link()}.
	 *
	 * @deprecated Use bboss_get_group_activity_feed_link() instead.
	 */
	function bp_get_group_activity_feed_link() {
		return bboss_get_group_activity_feed_link();
	}
}
// @bbwt-com-end compat-layer


/** Current Group *************************************************************/

/**
 * Echoes the output of bboss_get_current_group_id().
 *
 * @since BuddyPress 1.5.0
 */
function bboss_current_group_id() {
	echo esc_attr( bboss_get_current_group_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_group_id' ) && ! function_exists( 'bp_current_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_group_id()}.
	 *
	 * @deprecated Use bboss_current_group_id() instead.
	 */
	function bp_current_group_id() {
		return bboss_current_group_id();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the ID of the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return int $current_group_id The id of the current group, if there is one.
	 */
function bboss_get_current_group_id() {
	$current_group    = bboss_groups_get_current_group();
	$current_group_id = isset( $current_group->id ) ? (int) $current_group->id : 0;

	/**
	 * Filters the ID of the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int    $current_group_id ID of the current group.
	 * @param object $current_group    Instance holding the current group.
	 */
	return apply_filters( 'bp_get_current_group_id', $current_group_id, $current_group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_id' ) && ! function_exists( 'bp_get_current_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_id()}.
	 *
	 * @deprecated Use bboss_get_current_group_id() instead.
	 */
	function bp_get_current_group_id() {
		return bboss_get_current_group_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echoes the output of bboss_get_current_group_slug().
 *
 * @since BuddyPress 1.5.0
 */
function bboss_current_group_slug() {
	echo esc_attr( bboss_get_current_group_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_group_slug' ) && ! function_exists( 'bp_current_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_group_slug()}.
	 *
	 * @deprecated Use bboss_current_group_slug() instead.
	 */
	function bp_current_group_slug() {
		return bboss_current_group_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the slug of the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string $current_group_slug The slug of the current group, if there is one.
	 */
function bboss_get_current_group_slug() {
	$current_group      = bboss_groups_get_current_group();
	$current_group_slug = isset( $current_group->slug ) ? $current_group->slug : '';

	/**
	 * Filters the slug of the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $current_group_slug Slug of the current group.
	 * @param object $current_group      Instance holding the current group.
	 */
	return apply_filters( 'bp_get_current_group_slug', $current_group_slug, $current_group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_slug' ) && ! function_exists( 'bp_get_current_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_slug()}.
	 *
	 * @deprecated Use bboss_get_current_group_slug() instead.
	 */
	function bp_get_current_group_slug() {
		return bboss_get_current_group_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echoes the output of bboss_get_current_group_name().
 *
 * @since BuddyPress 1.5.0
 */
function bboss_current_group_name() {
	echo esc_html( bboss_get_current_group_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_group_name' ) && ! function_exists( 'bp_current_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_group_name()}.
	 *
	 * @deprecated Use bboss_current_group_name() instead.
	 */
	function bp_current_group_name() {
		return bboss_current_group_name();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the name of the current group.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string The name of the current group, if there is one.
	 */
function bboss_get_current_group_name() {
	$current_group = bboss_groups_get_current_group();
	$current_name  = bboss_get_group_name( $current_group );

	/**
	 * Filters the name of the current group.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $current_name  Name of the current group.
	 * @param object $current_group Instance holding the current group.
	 */
	return apply_filters( 'bp_get_current_group_name', $current_name, $current_group );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_name' ) && ! function_exists( 'bp_get_current_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_name()}.
	 *
	 * @deprecated Use bboss_get_current_group_name() instead.
	 */
	function bp_get_current_group_name() {
		return bboss_get_current_group_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echoes the output of bboss_get_current_group_description().
 *
 * @since BuddyPress 2.1.0
 */
function bboss_current_group_description() {
	echo wp_kses_post( bboss_get_current_group_description() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_group_description' ) && ! function_exists( 'bp_current_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_group_description()}.
	 *
	 * @deprecated Use bboss_current_group_description() instead.
	 */
	function bp_current_group_description() {
		return bboss_current_group_description();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the description of the current group.
	 *
	 * @since BuddyPress 2.1.0
	 *                       this output.
	 *
	 * @return string The description of the current group, if there is one.
	 */
function bboss_get_current_group_description() {
	$current_group      = bboss_groups_get_current_group();
	$current_group_desc = isset( $current_group->description ) ? $current_group->description : '';

	/**
	 * Filters the description of the current group.
	 *
	 * This filter is used to apply extra filters related to formatting.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $current_group_desc Description of the current group.
	 */
	$desc = apply_filters( 'bp_get_group_description', $current_group_desc );

	/**
	 * Filters the description of the current group.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $desc Description of the current group.
	 */
	return apply_filters( 'bp_get_current_group_description', $desc );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_group_description' ) && ! function_exists( 'bp_get_current_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_group_description()}.
	 *
	 * @deprecated Use bboss_get_current_group_description() instead.
	 */
	function bp_get_current_group_description() {
		return bboss_get_current_group_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a URL for a group component action.
 *
 * @since BuddyPress 1.2.0
 *
 * @param string $action
 * @param string $query_args
 * @param bool   $nonce
 * @return string|null
 */
function bboss_groups_action_link( $action = '', $query_args = '', $nonce = false ) {
	echo esc_url( bboss_get_groups_action_link( $action, $query_args, $nonce ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_action_link' ) && ! function_exists( 'bp_groups_action_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_action_link()}.
	 *
	 * @deprecated Use bboss_groups_action_link() instead.
	 */
	function bp_groups_action_link( $action = '', $query_args = '', $nonce = false ) {
		return bboss_groups_action_link( $action, $query_args, $nonce );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get a URL for a group component action.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $action
	 * @param string $query_args
	 * @param bool   $nonce
	 * @return string
	 */
function bboss_get_groups_action_link( $action = '', $query_args = '', $nonce = false ) {

	$current_group = bboss_groups_get_current_group();
	$url           = '';

	// Must be a group.
	if ( ! empty( $current_group->id ) ) {

		// Append $action to $url if provided
		if ( ! empty( $action ) ) {
			$url = bboss_get_group_permalink( $current_group ) . $action;
		} else {
			$url = bboss_get_group_permalink( $current_group );
		}

		// Add a slash at the end of our user url.
		$url = trailingslashit( $url );

		// Add possible query args.
		if ( ! empty( $query_args ) && is_array( $query_args ) ) {
			$url = add_query_arg( $query_args, $url );
		}

		// To nonce, or not to nonce...
		if ( true === $nonce ) {
			$url = wp_nonce_url( $url );
		} elseif ( is_string( $nonce ) ) {
			$url = wp_nonce_url( $url, $nonce );
		}
	}

	/**
	 * Filters a URL for a group component action.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $url        URL for a group component action.
	 * @param string $action     Action being taken for the group.
	 * @param string $query_args Query arguments being passed.
	 * @param bool   $nonce      Whether or not to add a nonce.
	 */
	return apply_filters( 'bp_get_groups_action_link', $url, $action, $query_args, $nonce );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_action_link' ) && ! function_exists( 'bp_get_groups_action_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_action_link()}.
	 *
	 * @deprecated Use bboss_get_groups_action_link() instead.
	 */
	function bp_get_groups_action_link( $action = '', $query_args = '', $nonce = false ) {
		return bboss_get_groups_action_link( $action, $query_args, $nonce );
	}
}
// @bbwt-com-end compat-layer


/** Stats **********************************************************************/

/**
 * Display the number of groups in user's profile.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array|string $args before|after|user_id
 */
function bboss_groups_profile_stats( $args = '' ) {
	echo wp_kses_post( bboss_groups_get_profile_stats( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_profile_stats' ) && ! function_exists( 'bp_groups_profile_stats' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_profile_stats()}.
	 *
	 * @deprecated Use bboss_groups_profile_stats() instead.
	 */
	function bp_groups_profile_stats( $args = '' ) {
		return bboss_groups_profile_stats( $args );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_members_admin_user_stats', 'bp_groups_profile_stats', 8, 1 );

/**
 * Return the number of groups in user's profile.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array|string $args before|after|user_id
 * @return string HTML for stats output.
 */
function bboss_groups_get_profile_stats( $args = '' ) {

	// Parse the args
	$r = bboss_parse_args(
		$args,
		array(
			'before'  => '<li class="bp-groups-profile-stats">',
			'after'   => '</li>',
			'user_id' => bboss_displayed_user_id(),
			'groups'  => 0,
			'output'  => '',
		),
		'groups_get_profile_stats'
	);

	// Allow completely overloaded output.
	if ( empty( $r['output'] ) ) {

		// Only proceed if a user ID was passed.
		if ( ! empty( $r['user_id'] ) ) {

			// Get the user groups.
			if ( empty( $r['groups'] ) ) {
				$r['groups'] = absint( bboss_get_total_group_count_for_user( $r['user_id'] ) );
			}

			// If groups exist, show some formatted output.
			/* translators: %s: number of groups (wrapped in <strong>). */
			$r['output'] = $r['before'] . sprintf( _n( '%s group', '%s groups', $r['groups'], 'buddyboss' ), '<strong>' . $r['groups'] . '</strong>' ) . $r['after'];
		}
	}

	/**
	 * Filters the number of groups in user's profile.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $value HTML for stats output.
	 * @param array  $r     Array of parsed arguments for query.
	 */
	return apply_filters( 'bp_groups_get_profile_stats', $r['output'], $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_get_profile_stats' ) && ! function_exists( 'bp_groups_get_profile_stats' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_get_profile_stats()}.
	 *
	 * @deprecated Use bboss_groups_get_profile_stats() instead.
	 */
	function bp_groups_get_profile_stats( $args = '' ) {
		return bboss_groups_get_profile_stats( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo the current group invite tab slug.
 *
 * @since BuddyBoss 1.2.3
 */
function bboss_group_current_invite_tab() {
	echo esc_attr( bboss_get_group_current_invite_tab() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_current_invite_tab' ) && ! function_exists( 'bp_group_current_invite_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_current_invite_tab()}.
	 *
	 * @deprecated Use bboss_group_current_invite_tab() instead.
	 */
	function bp_group_current_invite_tab() {
		return bboss_group_current_invite_tab();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the current group invite tab slug.
 *
 * @since BuddyBoss 1.2.3
 *
 * @return string $tab The current tab's slug.
 */
function bboss_get_group_current_invite_tab() {
	if ( bboss_is_groups_component() && bboss_is_current_action( 'invite' ) ) {
		$tab = bboss_action_variable( 0 );
	} else {
		$tab = '';
	}

	/**
	 * Filters the current group invite tab slug.
	 *
	 * @since BuddyBoss 1.2.3
	 *
	 * @param string $tab Current group invite tab slug.
	 */
	return apply_filters( 'bp_get_group_current_invite_tab', $tab );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_current_invite_tab' ) && ! function_exists( 'bp_get_group_current_invite_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_current_invite_tab()}.
	 *
	 * @deprecated Use bboss_get_group_current_invite_tab() instead.
	 */
	function bp_get_group_current_invite_tab() {
		return bboss_get_group_current_invite_tab();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo the current group invite tab slug.
 *
 * @since BuddyBoss 1.5.7
 */
function bboss_group_current_messages_tab() {
	echo esc_attr( bboss_get_group_current_messages_tab() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_current_messages_tab' ) && ! function_exists( 'bp_group_current_messages_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_current_messages_tab()}.
	 *
	 * @deprecated Use bboss_group_current_messages_tab() instead.
	 */
	function bp_group_current_messages_tab() {
		return bboss_group_current_messages_tab();
	}
}
// @bbwt-com-end compat-layer

/**
 * Returns the current group invite tab slug.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return string $tab The current tab's slug.
 */
function bboss_get_group_current_messages_tab() {
	if ( bboss_is_groups_component() && bboss_is_current_action( 'messages' ) ) {
		$tab = bboss_action_variable( 0 );
	} else {
		$tab = '';
	}

	/**
	 * Filters the current group invite tab slug.
	 *
	 * @since BuddyBoss 1.5.7
	 *
	 * @param string $tab Current group invite tab slug.
	 */
	return apply_filters( 'bp_get_group_current_messages_tab', $tab );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_group_current_messages_tab' ) && ! function_exists( 'bp_get_group_current_messages_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_group_current_messages_tab()}.
	 *
	 * @deprecated Use bboss_get_group_current_messages_tab() instead.
	 */
	function bp_get_group_current_messages_tab() {
		return bboss_get_group_current_messages_tab();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return string with the article prefix "a/an".
 *
 * @since BuddyBoss 1.2.8
 *
 * @param string $string  Text string for adding the article prefix.
 * @return string
 */
function bboss_get_article_prefix( $string ) {
	if ( empty( $string ) ) {
		return $string;
	}

	$supported_languages = array(
		'en_US',
		'en_NZ',
		'en_ZA',
		'en_AU',
		'en_GB',
		'en_CA',
	);

	if ( ! in_array( get_locale(), $supported_languages ) ) {
		return apply_filters( 'bp_get_article_prefix', __( 'a', 'buddyboss' ) . ' ' . $string, $string );
	}

	$vowel_array = array( 'a', 'e', 'i', 'o', 'u' );  // array of vowel
	$prefix      = in_array( strtolower( substr( $string, 0, 1 ) ), $vowel_array ) ? __( 'an', 'buddyboss' ) : __( 'a', 'buddyboss' );

	return apply_filters( 'bp_get_article_prefix', $prefix . ' ' . $string, $string );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_article_prefix' ) && ! function_exists( 'bp_get_article_prefix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_article_prefix()}.
	 *
	 * @deprecated Use bboss_get_article_prefix() instead.
	 */
	function bp_get_article_prefix( $string ) {
		return bboss_get_article_prefix( $string );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the message status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.2.9
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group message status, from among 'mods', and 'admins'.
 */
function bboss_group_get_message_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$message_status = bboss_groups_get_groupmeta( $group_id, 'message_status' );

	// Backward compatibility. When 'message_status' is not set, fall back to a default value.
	if ( ! $message_status ) {
		$allowed_message_status = bboss_groups_get_settings_status( 'message' );
		$message_status         = bboss_groups_settings_default_fallback( 'message', current( $allowed_message_status ) );
	}

	/**
	 * Filters the message status of a group.
	 *
	 * Message status in this case means who from the group can send messages.
	 *
	 * @since BuddyBoss 1.2.3
	 *
	 * @param string $message_status Membership level needed to manage messages.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_message_status', $message_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_message_status' ) && ! function_exists( 'bp_group_get_message_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_message_status()}.
	 *
	 * @deprecated Use bboss_group_get_message_status() instead.
	 */
	function bp_group_get_message_status( $group_id = false ) {
		return bboss_group_get_message_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'checked' value, if needed, for a given message_status on the group create/admin screens
 *
 * @since BuddyBoss 1.2.9
 *
 * @param string      $setting The setting you want to check against ('mods', or 'admins').
 * @param object|bool $group   Optional. Group object. Default: current group in loop.
 */
function bboss_group_show_messages_status_setting( $setting, $group = false ) {
	$group_id = isset( $group->id ) ? $group->id : false;

	$message_status = bboss_group_get_message_status( $group_id );

	if ( $setting == $message_status ) {
		echo ' checked="checked"';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_show_messages_status_setting' ) && ! function_exists( 'bp_group_show_messages_status_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_show_messages_status_setting()}.
	 *
	 * @deprecated Use bboss_group_show_messages_status_setting() instead.
	 */
	function bp_group_show_messages_status_setting( $setting, $group = false ) {
		return bboss_group_show_messages_status_setting( $setting, $group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo the current group message tab slug.
 *
 * @since BuddyBoss 1.5.7
 */
function bboss_bb_group_current_messages_tab() {
	echo esc_attr( bboss_bb_get_group_current_messages_tab() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_group_current_messages_tab' ) && ! function_exists( 'bb_group_current_messages_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_group_current_messages_tab()}.
	 *
	 * @deprecated Use bboss_bb_group_current_messages_tab() instead.
	 */
	function bb_group_current_messages_tab() {
		return bboss_bb_group_current_messages_tab();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the current group message tab slug.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return string $tab The current tab's slug.
 */
function bboss_bb_get_group_current_messages_tab() {
	if ( bboss_is_groups_component() && bboss_is_current_action( 'messages' ) ) {
		$tab = bboss_action_variable( 0 );
	} else {
		$tab = '';
	}

	/**
	 * Filters the current group message tab slug.
	 *
	 * @since BuddyBoss 1.5.7
	 *
	 * @param string $tab Current group message tab slug.
	 */
	return apply_filters( 'bb_get_group_current_messages_tab', $tab );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_get_group_current_messages_tab' ) && ! function_exists( 'bb_get_group_current_messages_tab' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_get_group_current_messages_tab()}.
	 *
	 * @deprecated Use bboss_bb_get_group_current_messages_tab() instead.
	 */
	function bb_get_group_current_messages_tab() {
		return bboss_bb_get_group_current_messages_tab();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Get the video status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group album status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_video_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$video_status = bboss_groups_get_groupmeta( $group_id, 'video_status' );

	// Backward compatibility. When 'video_status' is not set, fall back to a default value.
	if ( ! $video_status ) {
		$allowed_video_status = bboss_groups_get_settings_status( 'video' );
		$video_status         = bboss_groups_settings_default_fallback( 'video', current( $allowed_video_status ) );
	}

	/**
	 * Filters the video status of a group.
	 *
	 * Video status in this case means who can manage the videos.
	 *
	 * @since BuddyBoss 1.7.0
	 *
	 * @param string $video_status Membership level needed to manage video.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_video_status', $video_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_video_status' ) && ! function_exists( 'bp_group_get_video_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_video_status()}.
	 *
	 * @deprecated Use bboss_group_get_video_status() instead.
	 */
	function bp_group_get_video_status( $group_id = false ) {
		return bboss_group_get_video_status( $group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the video album status of a group.
 *
 * This function can be used either in or out of the loop.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param int|bool $group_id Optional. The ID of the group whose status you want to
 *                           check. Default: the displayed group, or the current group
 *                           in the loop.
 * @return bool|string Returns false when no group can be found. Otherwise
 *                     returns the group album status, from among 'members',
 *                     'mods', and 'admins'.
 */
function bboss_group_get_video_album_status( $group_id = false ) {
	global $groups_template;

	if ( ! $group_id ) {
		$bp = bboss();

		if ( isset( $bp->groups->current_group->id ) ) {
			// Default to the current group first.
			$group_id = $bp->groups->current_group->id;
		} elseif ( isset( $groups_template->group->id ) ) {
			// Then see if we're in the loop.
			$group_id = $groups_template->group->id;
		} else {
			return false;
		}
	}

	$album_status = bboss_groups_get_groupmeta( $group_id, 'video_album_status' );

	// Backward compatibility. When 'album_status' is not set, fall back to a default value.
	if ( ! $album_status ) {
		$album_status = apply_filters( 'bp_group_video_album_status_fallback', 'members' );
	}

	/**
	 * Filters the album status of a group.
	 *
	 * Invite status in this case means who from the group can send invites.
	 *
	 * @since BuddyBoss 1.7.0
	 *
	 * @param string $album_status Membership level needed to manage albums.
	 * @param int    $group_id      ID of the group whose status is being checked.
	 */
	return apply_filters( 'bp_group_get_video_album_status', $album_status, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_get_video_album_status' ) && ! function_exists( 'bp_group_get_video_album_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_get_video_album_status()}.
	 *
	 * @deprecated Use bboss_group_get_video_album_status() instead.
	 */
	function bp_group_get_video_album_status( $group_id = false ) {
		return bboss_group_get_video_album_status( $group_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Checks if default platform group element is enabled.
 *
 * @since 1.9.1
 *
 * @param string $element Group element.
 * @return bool Is group element enabled or not
 */
function bboss_platform_group_headers_element_enable( $element ) {

	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_group_headers_element_enable' ) ) {
		return bb_platform_pro_group_headers_element_enable( $element );
	}
	// @bbwt-com-end paid-extras

	/**
	 * Filters whether an element of the single group header is shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool   $enabled Whether the element is shown. Default true.
	 * @param string $element Element name, for example 'group-type'.
	 */
	return (bool) apply_filters( 'bboss_group_header_element_enabled', true, $element );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_platform_group_headers_element_enable' ) && ! function_exists( 'bb_platform_group_headers_element_enable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_platform_group_headers_element_enable()}.
	 *
	 * @deprecated Use bboss_platform_group_headers_element_enable() instead.
	 */
	function bb_platform_group_headers_element_enable( $element ) {
		return bboss_platform_group_headers_element_enable( $element );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Get group grid style setting
 *
 * @since 1.9.1
 *
 * @param string $default Optional. Fallback value if not found in the database.
 *                      Default: left.
 *
 * @return string grid style for group directory
 */
function bboss_platform_group_header_style( $default = 'left' ) {

	if ( function_exists( 'bb_platform_pro_group_header_style' ) ) {
		return bb_platform_pro_group_header_style();
	}

	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_platform_group_header_style' ) && ! function_exists( 'bb_platform_group_header_style' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_platform_group_header_style()}.
	 *
	 * @deprecated Use bboss_platform_group_header_style() instead.
	 */
	function bb_platform_group_header_style( $default = 'left' ) {
		return bboss_platform_group_header_style( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Checks if default platform group element is enabled.
 *
 * @since 1.9.1
 *
 * @param string $element Group element.
 * @return bool Is group element enabled or not
 */
function bboss_platform_group_element_enable( $element ) {

	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_group_element_enable' ) ) {
		return bb_platform_pro_group_element_enable( $element );
	}
	// @bbwt-com-end paid-extras

	/**
	 * Filters whether an element of the group directory card is shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool   $enabled Whether the element is shown. Default true.
	 * @param string $element Element name, for example 'last-activity'.
	 */
	return (bool) apply_filters( 'bboss_group_directory_element_enabled', true, $element );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_platform_group_element_enable' ) && ! function_exists( 'bb_platform_group_element_enable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_platform_group_element_enable()}.
	 *
	 * @deprecated Use bboss_platform_group_element_enable() instead.
	 */
	function bb_platform_group_element_enable( $element ) {
		return bboss_platform_group_element_enable( $element );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Get group grid style setting
 *
 * @since 1.9.1
 *
 * @param string $default Optional. Fallback value if not found in the database.
 *                      Default: left.
 *
 * @return string grid style for group directory
 */
function bboss_platform_group_grid_style( $default = 'left' ) {

	if ( function_exists( 'bb_platform_pro_group_grid_style' ) ) {
		return bb_platform_pro_group_grid_style();
	}

	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_platform_group_grid_style' ) && ! function_exists( 'bb_platform_group_grid_style' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_platform_group_grid_style()}.
	 *
	 * @deprecated Use bboss_platform_group_grid_style() instead.
	 */
	function bb_platform_group_grid_style( $default = 'left' ) {
		return bboss_platform_group_grid_style( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Return true when there are more group members' items to be shown than currently appear.
 *
 * @since BuddyBoss 2.9.30
 *
 * @global object $members_template {@link BP_Members_Template}
 *
 * @return bool $has_more_items True if more items, false if not.
 */
function bboss_group_members_has_more_items() {
	global $members_template;

	if ( ! empty( $members_template->has_more_items ) ) {
		$has_more_items = true;
	} else {
		$remaining_pages = 0;

		if ( ! empty( $members_template->pag_page ) ) {
			$remaining_pages = floor( ( $members_template->total_member_count - 1 ) / ( $members_template->pag_num * $members_template->pag_page ) );
		}

		$has_more_items = (int) $remaining_pages > 0;
	}

	/**
	 * Filters whether there are more group members' items to display.
	 *
	 * @since BuddyBoss 2.9.30
	 *
	 * @param bool $has_more_items Whether or not there are more members' items to display.
	 */
	return apply_filters( 'bb_group_members_has_more_items', $has_more_items );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_group_members_has_more_items' ) && ! function_exists( 'bb_group_members_has_more_items' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_group_members_has_more_items()}.
	 *
	 * @deprecated Use bboss_group_members_has_more_items() instead.
	 */
	function bb_group_members_has_more_items() {
		return bboss_group_members_has_more_items();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL for the Load More link.
 *
 * @since BuddyBoss 2.9.30
 */
function bboss_groups_members_load_more_link() {
	echo esc_url( bboss_get_groups_members_load_more_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_members_load_more_link' ) && ! function_exists( 'bb_groups_members_load_more_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_members_load_more_link()}.
	 *
	 * @deprecated Use bboss_groups_members_load_more_link() instead.
	 */
	function bb_groups_members_load_more_link() {
		return bboss_groups_members_load_more_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the URL for the Load More link.
 *
 * @since BuddyBoss 2.9.30
 *
 * @return string $link
 */
function bboss_get_groups_members_load_more_link() {
	global $members_template;

	$url  = bboss_get_requested_url();
	$link = add_query_arg( $members_template->pag_arg, $members_template->pag_page + 1, $url );

	/**
	 * Filters the Load More link URL.
	 *
	 * @since BuddyBoss 2.9.30
	 *
	 * @param string $link                The "Load More" link URL with appropriate query args.
	 * @param string $url                 The original URL.
	 * @param object $members_template The members template loop global.
	 */
	return apply_filters( 'bb_get_groups_members_load_more_link', $link, $url, $members_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_groups_members_load_more_link' ) && ! function_exists( 'bb_get_groups_members_load_more_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_groups_members_load_more_link()}.
	 *
	 * @deprecated Use bboss_get_groups_members_load_more_link() instead.
	 */
	function bb_get_groups_members_load_more_link() {
		return bboss_get_groups_members_load_more_link();
	}
}
// @bbwt-com-end compat-layer

