<?php
/**
 * BuddyPress Common Functions.
 *
 * @package BuddyBoss\Functions
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases-pre — pluggable functions (decision 0013): a site that defined the
// pre-rename name first keeps its override, and Platform's guarded declaration below stands down.
if ( function_exists( 'bb_filter_input_string' ) && ! function_exists( 'bboss_filter_input_string' ) ) {
	// Pluggable: bb_filter_input_string() was defined first (bp-custom.php, a plugin); bboss_filter_input_string() delegates to it.
	function bboss_filter_input_string( $type, $variable_name, $flags = array() ) {
		return bb_filter_input_string( $type, $variable_name, $flags );
	}
}
if ( function_exists( 'bb_filter_var_string' ) && ! function_exists( 'bboss_filter_var_string' ) ) {
	// Pluggable: bb_filter_var_string() was defined first (bp-custom.php, a plugin); bboss_filter_var_string() delegates to it.
	function bboss_filter_var_string( $variable_name, $flags = array() ) {
		return bb_filter_var_string( $variable_name, $flags );
	}
}
if ( function_exists( 'bb_media_delete_legacy_gif_attachment' ) && ! function_exists( 'bboss_media_delete_legacy_gif_attachment' ) ) {
	// Pluggable: bb_media_delete_legacy_gif_attachment() was defined first (bp-custom.php, a plugin); bboss_media_delete_legacy_gif_attachment() delegates to it.
	function bboss_media_delete_legacy_gif_attachment( $value, $author_id ) {
		return bb_media_delete_legacy_gif_attachment( $value, $author_id );
	}
}
if ( function_exists( 'bb_media_sanitize_gif_url' ) && ! function_exists( 'bboss_media_sanitize_gif_url' ) ) {
	// Pluggable: bb_media_sanitize_gif_url() was defined first (bp-custom.php, a plugin); bboss_media_sanitize_gif_url() delegates to it.
	function bboss_media_sanitize_gif_url( $value ) {
		return bb_media_sanitize_gif_url( $value );
	}
}
if ( function_exists( 'bb_user_can_adopt_attachment' ) && ! function_exists( 'bboss_user_can_adopt_attachment' ) ) {
	// Pluggable: bb_user_can_adopt_attachment() was defined first (bp-custom.php, a plugin); bboss_user_can_adopt_attachment() delegates to it.
	function bboss_user_can_adopt_attachment( $attachment_id, $user_id = 0 ) {
		return bb_user_can_adopt_attachment( $attachment_id, $user_id );
	}
}
if ( function_exists( 'bb_video_can_delete_stored_thumbnail' ) && ! function_exists( 'bboss_video_can_delete_stored_thumbnail' ) ) {
	// Pluggable: bb_video_can_delete_stored_thumbnail() was defined first (bp-custom.php, a plugin); bboss_video_can_delete_stored_thumbnail() delegates to it.
	function bboss_video_can_delete_stored_thumbnail( $video, $thumbnail_id ) {
		return bb_video_can_delete_stored_thumbnail( $video, $thumbnail_id );
	}
}
if ( function_exists( 'bb_video_get_thumbnail_editable_video' ) && ! function_exists( 'bboss_video_get_thumbnail_editable_video' ) ) {
	// Pluggable: bb_video_get_thumbnail_editable_video() was defined first (bp-custom.php, a plugin); bboss_video_get_thumbnail_editable_video() delegates to it.
	function bboss_video_get_thumbnail_editable_video( $video_id, $video_attachment_id, $permission = 'edit' ) {
		return bb_video_get_thumbnail_editable_video( $video_id, $video_attachment_id, $permission );
	}
}
if ( function_exists( 'bb_video_is_trusted_thumbnail' ) && ! function_exists( 'bboss_video_is_trusted_thumbnail' ) ) {
	// Pluggable: bb_video_is_trusted_thumbnail() was defined first (bp-custom.php, a plugin); bboss_video_is_trusted_thumbnail() delegates to it.
	function bboss_video_is_trusted_thumbnail( $video, $attachment_id ) {
		return bb_video_is_trusted_thumbnail( $video, $attachment_id );
	}
}
if ( function_exists( 'bb_video_is_valid_thumbnail_for_video' ) && ! function_exists( 'bboss_video_is_valid_thumbnail_for_video' ) ) {
	// Pluggable: bb_video_is_valid_thumbnail_for_video() was defined first (bp-custom.php, a plugin); bboss_video_is_valid_thumbnail_for_video() delegates to it.
	function bboss_video_is_valid_thumbnail_for_video( $video, $thumbnail_id, $allow_auto_generated = true ) {
		return bb_video_is_valid_thumbnail_for_video( $video, $thumbnail_id, $allow_auto_generated );
	}
}
if ( function_exists( 'bp_core_get_post_id_by_slug' ) && ! function_exists( 'bboss_core_get_post_id_by_slug' ) ) {
	// Pluggable: bp_core_get_post_id_by_slug() was defined first (bp-custom.php, a plugin); bboss_core_get_post_id_by_slug() delegates to it.
	function bboss_core_get_post_id_by_slug( $slug ) {
		return bp_core_get_post_id_by_slug( $slug );
	}
}
// @bbwt-com-end compat-layer

/** Versions ******************************************************************/

/**
 * Output the BuddyPress version.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_version() {
	echo esc_html( bboss_get_version() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_version' ) && ! function_exists( 'bp_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_version()}.
	 *
	 * @deprecated Use bboss_version() instead.
	 */
	function bp_version() {
		return bboss_version();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the BuddyPress version.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string The BuddyPress version.
	 */
function bboss_get_version() {
	return bboss()->version;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_version' ) && ! function_exists( 'bp_get_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_version()}.
	 *
	 * @deprecated Use bboss_get_version() instead.
	 */
	function bp_get_version() {
		return bboss_get_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the BuddyPress database version.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_db_version() {
	echo esc_html( bboss_get_db_version() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_db_version' ) && ! function_exists( 'bp_db_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_db_version()}.
	 *
	 * @deprecated Use bboss_db_version() instead.
	 */
	function bp_db_version() {
		return bboss_db_version();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the BuddyPress database version.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string The BuddyPress database version.
	 */
function bboss_get_db_version() {
	return bboss()->db_version;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_db_version' ) && ! function_exists( 'bp_get_db_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_db_version()}.
	 *
	 * @deprecated Use bboss_get_db_version() instead.
	 */
	function bp_get_db_version() {
		return bboss_get_db_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the BuddyPress database version.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_db_version_raw() {
	echo esc_html( bboss_get_db_version_raw() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_db_version_raw' ) && ! function_exists( 'bp_db_version_raw' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_db_version_raw()}.
	 *
	 * @deprecated Use bboss_db_version_raw() instead.
	 */
	function bp_db_version_raw() {
		return bboss_db_version_raw();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the BuddyPress database version.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string The BuddyPress version direct from the database.
	 */
function bboss_get_db_version_raw() {
	$bp = bboss();
	return ! empty( $bp->db_version_raw ) ? $bp->db_version_raw : 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_db_version_raw' ) && ! function_exists( 'bp_get_db_version_raw' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_db_version_raw()}.
	 *
	 * @deprecated Use bboss_get_db_version_raw() instead.
	 */
	function bp_get_db_version_raw() {
		return bboss_get_db_version_raw();
	}
}
// @bbwt-com-end compat-layer


/** Functions *****************************************************************/

/**
 * Get the $wpdb base prefix, run through the 'bp_core_get_table_prefix' filter.
 *
 * The filter is intended primarily for use in multinetwork installations.
 *
 * @since BuddyPress 1.2.6
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @return string Filtered database prefix.
 */
function bboss_core_get_table_prefix() {
	global $wpdb;

	/**
	 * Filters the $wpdb base prefix.
	 *
	 * Intended primarily for use in multinetwork installations.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string $base_prefix Base prefix to use.
	 */
	return apply_filters( 'bp_core_get_table_prefix', $wpdb->base_prefix );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_table_prefix' ) && ! function_exists( 'bp_core_get_table_prefix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_table_prefix()}.
	 *
	 * @deprecated Use bboss_core_get_table_prefix() instead.
	 */
	function bp_core_get_table_prefix() {
		return bboss_core_get_table_prefix();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sort an array of objects or arrays by a specific key/property.
 *
 * The main purpose for this function is so that you can avoid having to create
 * your own awkward callback function for usort().
 *
 * @since BuddyPress 2.2.0
 * @since BuddyPress 2.7.0 Added $preserve_keys parameter.
 *
 * @param array      $items         The items to be sorted. Its constituent items
 *                                  can be either associative arrays or objects.
 * @param string|int $key           The array index or property name to sort by.
 * @param string     $type          Sort type. 'alpha' for alphabetical, 'num'
 *                                  for numeric. Default: 'alpha'.
 * @param bool       $preserve_keys Whether to keep the keys or not.
 *
 * @return array $items The sorted array.
 */
function bboss_sort_by_key( $items, $key, $type = 'alpha', $preserve_keys = false ) {
	$callback = function( $a, $b ) use ( $key, $type ) {
		$values = array(
			0 => false,
			1 => false,
		);
		foreach ( func_get_args() as $indexi => $index ) {
			if ( isset( $index->{$key} ) ) {
				$values[ $indexi ] = $index->{$key};
			} elseif ( isset( $index[ $key ] ) ) {
				$values[ $indexi ] = $index[ $key ];
			}
		}

		if ( isset( $values[0], $values[1] ) ) {
			if ( 'num' === $type ) {
				$cmp = $values[0] - $values[1];
			} else {
				$cmp = strcmp( $values[0], $values[1] );
			}

			if ( 0 > $cmp ) {
				$retval = -1;
			} elseif ( 0 < $cmp ) {
				$retval = 1;
			} else {
				$retval = 0;
			}
			return $retval;
		} else {
			return 0;
		}
	};

	if ( true === $preserve_keys ) {
		uasort( $items, $callback );
	} else {
		usort( $items, $callback );
	}

	return $items;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sort_by_key' ) && ! function_exists( 'bp_sort_by_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sort_by_key()}.
	 *
	 * @deprecated Use bboss_sort_by_key() instead.
	 */
	function bp_sort_by_key( $items, $key, $type = 'alpha', $preserve_keys = false ) {
		return bboss_sort_by_key( ...func_get_args() );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sort an array of objects or arrays by alphabetically sorting by a specific key/property.
 *
 * For instance, if you have an array of WordPress post objects, you can sort
 * them by post_name as follows:
 *     $sorted_posts = bp_alpha_sort_by_key( $posts, 'post_name' );
 *
 * @since BuddyPress 1.9.0
 *
 * @param array      $items The items to be sorted. Its constituent items can be either associative arrays or objects.
 * @param string|int $key   The array index or property name to sort by.
 * @return array $items The sorted array.
 */
function bboss_alpha_sort_by_key( $items, $key ) {
	return bboss_sort_by_key( $items, $key, 'alpha' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_alpha_sort_by_key' ) && ! function_exists( 'bp_alpha_sort_by_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_alpha_sort_by_key()}.
	 *
	 * @deprecated Use bboss_alpha_sort_by_key() instead.
	 */
	function bp_alpha_sort_by_key( $items, $key ) {
		return bboss_alpha_sort_by_key( $items, $key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Format numbers the BuddyPress way.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int  $number   The number to be formatted.
 * @param bool $decimals Whether to use decimals. See {@link number_format_i18n()}.
 * @return string The formatted number.
 */
function bboss_core_number_format( $number = 0, $decimals = false ) {

	// Force number to 0 if needed.
	if ( ! is_numeric( $number ) ) {
		$number = 0;
	}

	/**
	 * Filters the BuddyPress formatted number.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param string $value    BuddyPress formatted value.
	 * @param int    $number   The number to be formatted.
	 * @param bool   $decimals Whether or not to use decimals.
	 */
	return apply_filters( 'bp_core_number_format', number_format_i18n( $number, $decimals ), $number, $decimals );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_number_format' ) && ! function_exists( 'bp_core_number_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_number_format()}.
	 *
	 * @deprecated Use bboss_core_number_format() instead.
	 */
	function bp_core_number_format( $number = 0, $decimals = false ) {
		return bboss_core_number_format( $number, $decimals );
	}
}
// @bbwt-com-end compat-layer


/**
 * A utility for parsing individual function arguments into an array.
 *
 * The purpose of this function is to help with backward compatibility in cases where
 *
 *   function foo( $bar = 1, $baz = false, $barry = array(), $blip = false ) { // ...
 *
 * is deprecated in favor of
 *
 *   function foo( $args = array() ) {
 *       $defaults = array(
 *           'bar'  => 1,
 *           'arg2' => false,
 *           'arg3' => array(),
 *           'arg4' => false,
 *       );
 *       $r = bp_parse_args( $args, $defaults ); // ...
 *
 * The first argument, $old_args_keys, is an array that matches the parameter positions (keys) to
 * the new $args keys (values):
 *
 *   $old_args_keys = array(
 *       0 => 'bar', // because $bar was the 0th parameter for foo()
 *       1 => 'baz', // because $baz was the 1st parameter for foo()
 *       2 => 'barry', // etc
 *       3 => 'blip'
 *   );
 *
 * For the second argument, $func_args, you should just pass the value of func_get_args().
 *
 * @since BuddyPress 1.6.0
 *
 * @param array $old_args_keys Old argument indexs, keyed to their positions.
 * @param array $func_args     The parameters passed to the originating function.
 * @return array $new_args The parsed arguments.
 */
function bboss_core_parse_args_array( $old_args_keys, $func_args ) {
	$new_args = array();

	foreach ( $old_args_keys as $arg_num => $arg_key ) {
		if ( isset( $func_args[ $arg_num ] ) ) {
			$new_args[ $arg_key ] = $func_args[ $arg_num ];
		}
	}

	return $new_args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_parse_args_array' ) && ! function_exists( 'bp_core_parse_args_array' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_parse_args_array()}.
	 *
	 * @deprecated Use bboss_core_parse_args_array() instead.
	 */
	function bp_core_parse_args_array( $old_args_keys, $func_args ) {
		return bboss_core_parse_args_array( $old_args_keys, $func_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Merge user defined arguments into defaults array.
 *
 * This function is used throughout BuddyPress to allow for either a string or
 * array to be merged into another array. It is identical to wp_parse_args()
 * except it allows for arguments to be passively or aggressively filtered using
 * the optional $filter_key parameter. If no $filter_key is passed, no filters
 * are applied.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string|array $args       Value to merge with $defaults.
 * @param array        $defaults   Array that serves as the defaults.
 * @param string       $filter_key String to key the filters from.
 * @return array Merged user defined values with defaults.
 */
function bboss_parse_args( $args, $defaults = array(), $filter_key = '' ) {

	// Setup a temporary array from $args.
	if ( is_object( $args ) ) {
		$r = get_object_vars( $args );
	} elseif ( is_array( $args ) ) {
		$r =& $args;
	} else {
		wp_parse_str( $args, $r );
	}

	// Passively filter the args before the parse.
	if ( ! empty( $filter_key ) ) {

		/**
		 * Filters the arguments key before parsing if filter key provided.
		 *
		 * This is a dynamic filter dependent on the specified key.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param array $r Array of arguments to use.
		 */
		$r = apply_filters( 'bp_before_' . $filter_key . '_parse_args', $r );
	}

	// Parse.
	if ( is_array( $defaults ) && ! empty( $defaults ) ) {
		$r = array_merge( $defaults, $r );
	}

	// Aggressively filter the args after the parse.
	if ( ! empty( $filter_key ) ) {

		/**
		 * Filters the arguments key after parsing if filter key provided.
		 *
		 * This is a dynamic filter dependent on the specified key.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param array $r Array of parsed arguments.
		 */
		$r = apply_filters( 'bp_after_' . $filter_key . '_parse_args', $r );
	}

	// Return the parsed results.
	return $r;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_parse_args' ) && ! function_exists( 'bp_parse_args' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_parse_args()}.
	 *
	 * @deprecated Use bboss_parse_args() instead.
	 */
	function bp_parse_args( $args, $defaults = array(), $filter_key = '' ) {
		return bboss_parse_args( $args, $defaults, $filter_key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes a pagination argument based on both the request override and the
 * original value submitted via a query argument, likely to a template class
 * responsible for limiting the resultset of a template loop.
 *
 * @since BuddyPress 2.2.0
 *
 * @param string $page_arg The $_REQUEST argument to look for.
 * @param int    $page     The original page value to fall back to.
 * @return int A sanitized integer value, good for pagination.
 */
function bboss_sanitize_pagination_arg( $page_arg = '', $page = 1 ) {

	// Check if request overrides exist.
	if ( isset( $_REQUEST[ $page_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; pagination argument.

		// Get the absolute integer value of the override.
		$int = absint( $_REQUEST[ $page_arg ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; pagination argument.

		// If override is 0, do not use it. This prevents unlimited result sets.
		// @see https://buddypress.trac.wordpress.org/ticket/5796.
		if ( $int ) {
			$page = $int;
		}
	}

	return intval( $page );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_pagination_arg' ) && ! function_exists( 'bp_sanitize_pagination_arg' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_pagination_arg()}.
	 *
	 * @deprecated Use bboss_sanitize_pagination_arg() instead.
	 */
	function bp_sanitize_pagination_arg( $page_arg = '', $page = 1 ) {
		return bboss_sanitize_pagination_arg( $page_arg, $page );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize an 'order' parameter for use in building SQL queries.
 *
 * Strings like 'DESC', 'desc', ' desc' will be interpreted into 'DESC'.
 * Everything else becomes 'ASC'.
 *
 * @since BuddyPress 1.8.0
 *
 * @param string $order The 'order' string, as passed to the SQL constructor.
 * @return string The sanitized value 'DESC' or 'ASC'.
 */
function bboss_esc_sql_order( $order = '' ) {
	$order = strtoupper( trim( $order ) );
	return 'DESC' === $order ? 'DESC' : 'ASC';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_esc_sql_order' ) && ! function_exists( 'bp_esc_sql_order' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_esc_sql_order()}.
	 *
	 * @deprecated Use bboss_esc_sql_order() instead.
	 */
	function bp_esc_sql_order( $order = '' ) {
		return bboss_esc_sql_order( $order );
	}
}
// @bbwt-com-end compat-layer


/**
 * Escape special characters in a SQL LIKE clause.
 *
 * In WordPress 4.0, like_escape() was deprecated, due to incorrect
 * documentation and improper sanitization leading to a history of misuse. To
 * maintain compatibility with versions of WP before 4.0, we duplicate the
 * logic of the replacement, wpdb::esc_like().
 *
 * @since BuddyPress 2.1.0
 *
 * @see wpdb::esc_like() for more details on proper use.
 *
 * @param string $text The raw text to be escaped.
 * @return string Text in the form of a LIKE phrase. Not SQL safe. Run through
 *                wpdb::prepare() before use.
 */
function bboss_esc_like( $text ) {
	global $wpdb;

	if ( method_exists( $wpdb, 'esc_like' ) ) {
		return $wpdb->esc_like( $text );
	} else {
		return addcslashes( $text, '_%\\' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_esc_like' ) && ! function_exists( 'bp_esc_like' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_esc_like()}.
	 *
	 * @deprecated Use bboss_esc_like() instead.
	 */
	function bp_esc_like( $text ) {
		return bboss_esc_like( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Are we running username compatibility mode?
 *
 * @since BuddyPress 1.5.0
 *
 * @todo Move to members component?
 *
 * @return bool False when compatibility mode is disabled, true when enabled.
 *              Default: false.
 */
function bboss_is_username_compatibility_mode() {

	/**
	 * Filters whether or not to use username compatibility mode.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $value Whether or not username compatibility mode should be used.
	 */
	return apply_filters( 'bp_is_username_compatibility_mode', defined( 'BP_ENABLE_USERNAME_COMPATIBILITY_MODE' ) && BP_ENABLE_USERNAME_COMPATIBILITY_MODE );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_username_compatibility_mode' ) && ! function_exists( 'bp_is_username_compatibility_mode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_username_compatibility_mode()}.
	 *
	 * @deprecated Use bboss_is_username_compatibility_mode() instead.
	 */
	function bp_is_username_compatibility_mode() {
		return bboss_is_username_compatibility_mode();
	}
}
// @bbwt-com-end compat-layer


/**
 * Should we use the WP Toolbar?
 *
 * The WP Toolbar, introduced in WP 3.1, is fully supported in BuddyPress as
 * of BP 1.5. For BP 1.6, the WP Toolbar is the default.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool Default: true. False when WP Toolbar support is disabled.
 */
function bboss_use_wp_admin_bar() {

	// Default to true (to avoid loading deprecated BuddyBar code).
	$use_admin_bar = true;

	// Has the WP Toolbar constant been explicitly opted into?
	if ( defined( 'BP_USE_WP_ADMIN_BAR' ) ) {
		$use_admin_bar = (bool) BP_USE_WP_ADMIN_BAR;

		// ...or is the old BuddyBar being forced back into use?
	} elseif ( bboss_force_buddybar( false ) ) {
		$use_admin_bar = false;
	}

	/**
	 * Filters whether or not to use the admin bar.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $use_admin_bar Whether or not to use the admin bar.
	 */
	return (bool) apply_filters( 'bp_use_wp_admin_bar', $use_admin_bar );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_use_wp_admin_bar' ) && ! function_exists( 'bp_use_wp_admin_bar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_use_wp_admin_bar()}.
	 *
	 * @deprecated Use bboss_use_wp_admin_bar() instead.
	 */
	function bp_use_wp_admin_bar() {
		return bboss_use_wp_admin_bar();
	}
}
// @bbwt-com-end compat-layer



/**
 * Return the parent forum ID for the Legacy Forums abstraction layer.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 3.0.0 Supported for compatibility with bbPress 2.
 *
 * @return int Forum ID.
 */
function bboss_forums_parent_forum_id() {

	/**
	 * Filters the parent forum ID for the bbPress abstraction layer.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int BP_FORUMS_PARENT_FORUM_ID The Parent forum ID constant.
	 */
	return apply_filters( 'bp_forums_parent_forum_id', BBOSS_FORUMS_PARENT_FORUM_ID );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_parent_forum_id' ) && ! function_exists( 'bp_forums_parent_forum_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_parent_forum_id()}.
	 *
	 * @deprecated Use bboss_forums_parent_forum_id() instead.
	 */
	function bp_forums_parent_forum_id() {
		return bboss_forums_parent_forum_id();
	}
}
// @bbwt-com-end compat-layer


/** Directory *****************************************************************/

/**
 * Returns an array of core component IDs.
 *
 * @since BuddyPress 2.1.0
 *
 * @return array
 */
function bboss_core_get_packaged_component_ids() {
	$components = array(
		'activity',
		'members',
		'groups',
		'blogs',
		'xprofile',
		'friends',
		'media',
		// @bbwt-com-start addons-media
		'document',
		'video',
		// @bbwt-com-end addons-media
		'messages',
		'settings',
		'notifications',
		'search',
		'moderation',
	);

	return $components;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_packaged_component_ids' ) && ! function_exists( 'bp_core_get_packaged_component_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_packaged_component_ids()}.
	 *
	 * @deprecated Use bboss_core_get_packaged_component_ids() instead.
	 */
	function bp_core_get_packaged_component_ids() {
		return bboss_core_get_packaged_component_ids();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch a list of BP directory pages from the appropriate meta table.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $status 'active' to return only pages associated with active components, 'all' to return all saved
 *                       pages. When running save routines, use 'all' to avoid removing data related to inactive
 *                       components. Default: 'active'.
 * @return array|string An array of page IDs, keyed by component names, or an
 *                      empty string if the list is not found.
 */
function bboss_core_get_directory_page_ids( $status = 'active' ) {
	$page_ids = bboss_get_option( 'bp-pages', array() );

	// Loop through pages.
	foreach ( $page_ids as $component_name => $page_id ) {

		// Ensure that empty indexes are unset. Should only matter in edge cases.
		if ( empty( $component_name ) || empty( $page_id ) ) {
			unset( $page_ids[ $component_name ] );
		}

		// Trashed pages should never appear in results.
		if ( 'trash' === get_post_status( $page_id ) ) {
			unset( $page_ids[ $component_name ] );
		}

		// 'register', 'activate', 'terms' and 'privacy' do not have components, but should be whitelisted.
		if ( in_array( $component_name, array( 'register', 'activate', 'terms', 'privacy', 'profile_dashboard', 'new_forums_page' ), true ) ) {
			continue;
		}

		// Remove inactive component pages.
		if ( ( 'active' === $status ) && ! bboss_is_active( $component_name ) ) {
			unset( $page_ids[ $component_name ] );
		}
	}

	/**
	 * Filters the list of BP directory pages from the appropriate meta table.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.9.0 Add $status parameter
	 *
	 * @param array  $page_ids Array of directory pages.
	 * @param string $status   Page status to limit results to
	 */
	return (array) apply_filters( 'bp_core_get_directory_page_ids', $page_ids, $status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_directory_page_ids' ) && ! function_exists( 'bp_core_get_directory_page_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_directory_page_ids()}.
	 *
	 * @deprecated Use bboss_core_get_directory_page_ids() instead.
	 */
	function bp_core_get_directory_page_ids( $status = 'active' ) {
		return bboss_core_get_directory_page_ids( $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the page ID corresponding to a component directory.
 *
 * @since BuddyPress 2.6.0
 *
 * @param string|null $component The slug representing the component. Defaults to the current component.
 * @return int|false The ID of the directory page associated with the component. False if none is found.
 */
function bboss_core_get_directory_page_id( $component = null ) {
	if ( ! $component ) {
		$component = bboss_current_component();
	}

	$bp_pages = bboss_core_get_directory_page_ids( 'all' );

	$page_id = false;
	if ( $component && isset( $bp_pages[ $component ] ) ) {
		$page_id = (int) $bp_pages[ $component ];
	}

	return $page_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_directory_page_id' ) && ! function_exists( 'bp_core_get_directory_page_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_directory_page_id()}.
	 *
	 * @deprecated Use bboss_core_get_directory_page_id() instead.
	 */
	function bp_core_get_directory_page_id( $component = null ) {
		return bboss_core_get_directory_page_id( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Store the list of BP directory pages in the appropriate meta table.
 *
 * The bp-pages data is stored in site_options (falls back to options on non-MS),
 * in an array keyed by blog_id. This allows you to change your
 * bboss_get_root_blog_id() and go through the setup process again.
 *
 * @since BuddyPress 1.5.0
 *
 * @param array $blog_page_ids The IDs of the WP pages corresponding to BP
 *                             component directories.
 */
function bboss_core_update_directory_page_ids( $blog_page_ids ) {
	bboss_update_option( 'bp-pages', $blog_page_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_update_directory_page_ids' ) && ! function_exists( 'bp_core_update_directory_page_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_update_directory_page_ids()}.
	 *
	 * @deprecated Use bboss_core_update_directory_page_ids() instead.
	 */
	function bp_core_update_directory_page_ids( $blog_page_ids ) {
		return bboss_core_update_directory_page_ids( $blog_page_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get names and slugs for BuddyPress component directory pages.
 *
 * @since BuddyPress 1.5.0
 *
 * @return object Page names, IDs, and slugs.
 */
function bboss_core_get_directory_pages() {
	global $wpdb;

	$cache_key = 'directory_pages';

	if ( is_multisite() ) {
		$cache_key = $cache_key . '_' . get_current_blog_id();
	}

	// Look in cache first.
	$pages = wp_cache_get( $cache_key, 'bp_pages' );

	if ( false === $pages ) {

		// Set pages as standard class.
		$pages = new stdClass();

		// Get pages and IDs.
		$page_ids = bboss_core_get_directory_page_ids();
		if ( ! empty( $page_ids ) ) {

			// Always get page data from the root blog, except on multiblog mode, when it comes
			// from the current blog.
			$posts_table_name = bboss_is_multiblog_mode() ? $wpdb->posts : $wpdb->get_blog_prefix( bboss_get_root_blog_id() ) . 'posts';
			$page_ids_sql     = implode( ',', wp_parse_id_list( $page_ids ) );
			$page_names       = $wpdb->get_results( "SELECT ID, post_name, post_parent, post_title FROM {$posts_table_name} WHERE ID IN ({$page_ids_sql}) AND post_status = 'publish' " );

			foreach ( (array) $page_ids as $component_id => $page_id ) {
				foreach ( (array) $page_names as $page_name ) {
					if ( $page_name->ID == $page_id ) {
						if ( ! isset( $pages->{$component_id} ) || ! is_object( $pages->{$component_id} ) ) {
							$pages->{$component_id} = new stdClass();
						}

						$pages->{$component_id}->name  = $page_name->post_name;
						$pages->{$component_id}->id    = $page_name->ID;
						$pages->{$component_id}->title = $page_name->post_title;
						$slug[]                        = $page_name->post_name;

						// Get the slug.
						while ( $page_name->post_parent != 0 ) {
							$parent                 = $wpdb->get_results( $wpdb->prepare( "SELECT post_name, post_parent FROM {$posts_table_name} WHERE ID = %d", $page_name->post_parent ) );
							$slug[]                 = $parent[0]->post_name;
							$page_name->post_parent = $parent[0]->post_parent;
						}

						$pages->{$component_id}->slug = implode( '/', array_reverse( (array) $slug ) );
					}

					unset( $slug );
				}
			}
		}

		wp_cache_set( $cache_key, $pages, 'bp_pages' );
	}

	/**
	 * Filters the names and slugs for BuddyPress component directory pages.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param object $pages Object holding page names and slugs.
	 */
	return apply_filters( 'bp_core_get_directory_pages', $pages );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_directory_pages' ) && ! function_exists( 'bp_core_get_directory_pages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_directory_pages()}.
	 *
	 * @deprecated Use bboss_core_get_directory_pages() instead.
	 */
	function bp_core_get_directory_pages() {
		return bboss_core_get_directory_pages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Creates necessary directory pages.
 *
 * Directory pages are those WordPress pages used by BP components to display
 * content (eg, the 'groups' page created by BP).
 *
 * @since BuddyPress 1.7.0
 *
 * @param array  $components   Components to create pages for.
 * @param string $existing     'delete' if you want to delete existing page mappings
 *                             and replace with new ones. Otherwise existing page mappings
 *                             are kept, and the gaps filled in with new pages. Default: 'keep'.
 * @param bool   $map_register Whether or not mapping the registration pages.
 *                             Default: true
 */
function bboss_core_add_page_mappings( $components, $existing = 'keep', $map_register = true ) {

	// If no value is passed, there's nothing to do.
	if ( empty( $components ) ) {
		return;
	}

	// Make sure that the pages are created on the root blog no matter which
	// dashboard the setup is being run on.
	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
	}

	$pages = bboss_core_get_directory_page_ids( 'all' );

	// Delete any existing pages.
	if ( 'delete' === $existing ) {
		foreach ( $pages as $page_id ) {
			wp_delete_post( $page_id, true );
		}

		$pages = array();
	}

	$page_titles = bboss_core_get_directory_page_default_titles();

	$pages_to_create = array();
	foreach ( array_keys( $components ) as $component_name ) {
		if ( ! isset( $pages[ $component_name ] ) && isset( $page_titles[ $component_name ] ) ) {
			$pages_to_create[ $component_name ] = $page_titles[ $component_name ];
		}
	}

	// Register and Activate are not components, but need pages when
	// registration is enabled and mapping for registration is required.
	if ( bboss_get_signup_allowed() && $map_register ) {
		foreach ( array( 'register', 'activate' ) as $slug ) {
			if ( ! isset( $pages[ $slug ] ) ) {
				$pages_to_create[ $slug ] = $page_titles[ $slug ];
			}
		}
	}

	// Mapping Policy and Term pages when registration pages required.
	if ( $map_register ) {

		// Check for privacy page if already exists in WP settings > privacy.
		$policy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );
		$static_pages   = array( 'terms' );

		if ( empty( $policy_page_id ) ) {
			$static_pages[] = 'privacy';
		} else {
			$pages_to_create['privacy'] = $page_titles['privacy'];
		}

		// Create terms and privacy pages.
		foreach ( $static_pages as $slug ) {
			if ( ! isset( $pages[ $slug ] ) ) {
				$pages_to_create[ $slug ] = $page_titles[ $slug ];
			}
		}
	}

	// No need for a Sites directory unless we're on multisite.
	if ( ! is_multisite() && isset( $pages_to_create['blogs'] ) ) {
		unset( $pages_to_create['blogs'] );
	}

	// Members must always have a page, no matter what.
	if ( ! isset( $pages['members'] ) && ! isset( $pages_to_create['members'] ) ) {
		$pages_to_create['members'] = $page_titles['members'];
	}

	// Create the pages.
	foreach ( $pages_to_create as $component_name => $page_name ) {
		$exists = get_page_by_path( $component_name );

		// WordPress loads post_exists() in wp-admin only, and this also runs from REST, WP-CLI and the front end.
		if ( ! function_exists( 'post_exists' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		$page_exist = post_exists( $page_name, '', '', 'page' );

		// If page already exists, use it.
		if ( ! empty( $exists ) ) {
			$pages[ $component_name ] = $exists->ID;
		} elseif ( ! empty( $page_exist ) ) {
			$pages[ $component_name ] = $page_exist;
		} else {
			$pages[ $component_name ] = wp_insert_post(
				array(
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'post_status'    => 'publish',
					'post_title'     => $page_name,
					'post_type'      => 'page',
				)
			);
		}
	}

	// Save the page mapping.
	bboss_update_option( 'bp-pages', $pages );

	// If we had to switch_to_blog, go back to the original site.
	if ( ! bboss_is_root_blog() ) {
		restore_current_blog();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_add_page_mappings' ) && ! function_exists( 'bp_core_add_page_mappings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_add_page_mappings()}.
	 *
	 * @deprecated Use bboss_core_add_page_mappings() instead.
	 */
	function bp_core_add_page_mappings( $components, $existing = 'keep', $map_register = true ) {
		return bboss_core_add_page_mappings( $components, $existing, $map_register );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the default page titles for BP directory pages.
 *
 * @since BuddyPress 2.7.0
 *
 * @return array
 * @todo pretty sure these need to be deprecated
 */
function bboss_core_get_directory_page_default_titles() {
	$page_default_titles = array(
		'activity'        => __( 'News Feed', 'buddyboss' ),
		'groups'          => __( 'Groups', 'buddyboss' ),
		'blogs'           => __( 'Sites', 'buddyboss' ),
		'members'         => __( 'Members', 'buddyboss' ),
		'media'           => __( 'Photos', 'buddyboss' ),
		// @bbwt-com-start addons-media
		'document'        => __( 'Documents', 'buddyboss' ),
		'video'           => __( 'Videos', 'buddyboss' ),
		// @bbwt-com-end addons-media
		'activate'        => __( 'Activate', 'buddyboss' ),
		'register'        => __( 'Register', 'buddyboss' ),
		'new_forums_page' => __( 'Forums', 'buddyboss' ),
		'terms'           => __( 'Terms of Service', 'buddyboss' ),
		'privacy'         => __( 'Privacy Policy', 'buddyboss' ),
	);

	/**
	 * Filters the default page titles array
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param array $page_default_titles the array of default WP (post_title) titles.
	 */
	return apply_filters( 'bp_core_get_directory_page_default_titles', $page_default_titles );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_directory_page_default_titles' ) && ! function_exists( 'bp_core_get_directory_page_default_titles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_directory_page_default_titles()}.
	 *
	 * @deprecated Use bboss_core_get_directory_page_default_titles() instead.
	 */
	function bp_core_get_directory_page_default_titles() {
		return bboss_core_get_directory_page_default_titles();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove the entry from bp_pages when the corresponding WP page is deleted.
 *
 * Bails early on multisite installations when not viewing the root site.
 *
 * @link https://buddypress.trac.wordpress.org/ticket/6226
 *
 * @since BuddyPress 2.2.0
 *
 * @param int $post_id Post ID.
 */
function bboss_core_on_directory_page_delete( $post_id ) {

	// Stop if we are not on the main BP root blog.
	if ( ! bboss_is_root_blog() ) {
		return;
	}

	$page_ids       = bboss_core_get_directory_page_ids( 'all' );
	$component_name = array_search( $post_id, $page_ids );

	if ( ! empty( $component_name ) ) {
		unset( $page_ids[ $component_name ] );
	}

	bboss_core_update_directory_page_ids( $page_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_on_directory_page_delete' ) && ! function_exists( 'bp_core_on_directory_page_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_on_directory_page_delete()}.
	 *
	 * @deprecated Use bboss_core_on_directory_page_delete() instead.
	 */
	function bp_core_on_directory_page_delete( $post_id ) {
		return bboss_core_on_directory_page_delete( $post_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'delete_post', 'bp_core_on_directory_page_delete' );

/**
 * Create a default component slug from a WP page root_slug.
 *
 * Since 1.5, BP components get their root_slug (the slug used immediately
 * following the root domain) from the slug of a corresponding WP page.
 *
 * E.g. if your BP installation at example.com has its members page at
 * example.com/community/people, $bp->members->root_slug will be
 * 'community/people'.
 *
 * By default, this function creates a shorter version of the root_slug for
 * use elsewhere in the URL, by returning the content after the final '/'
 * in the root_slug ('people' in the example above).
 *
 * Filter on 'bp_core_component_slug_from_root_slug' to override this method
 * in general, or define a specific component slug constant (e.g.
 * BP_MEMBERS_SLUG) to override specific component slugs.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $root_slug The root slug, which comes from $bp->pages->[component]->slug.
 * @return string The short slug for use in the middle of URLs.
 */
function bboss_core_component_slug_from_root_slug( $root_slug ) {
	$slug_chunks = explode( '/', $root_slug );
	$slug        = array_pop( $slug_chunks );

	/**
	 * Filters the default component slug from a WP page root_slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug      Short slug for use in the middle of URLs.
	 * @param string $root_slug The root slug which comes from $bp->pages-[component]->slug.
	 */
	return apply_filters( 'bp_core_component_slug_from_root_slug', $slug, $root_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_component_slug_from_root_slug' ) && ! function_exists( 'bp_core_component_slug_from_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_component_slug_from_root_slug()}.
	 *
	 * @deprecated Use bboss_core_component_slug_from_root_slug() instead.
	 */
	function bp_core_component_slug_from_root_slug( $root_slug ) {
		return bboss_core_component_slug_from_root_slug( $root_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add support for a top-level ("root") component.
 *
 * This function originally (pre-1.5) let plugins add support for pages in the
 * root of the install. These root level pages are now handled by actual
 * WordPress pages and this function is now a convenience for compatibility
 * with the new method.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $slug The slug of the component being added to the root list.
 */
function bboss_core_add_root_component( $slug ) {
	$bp = bboss();

	if ( empty( $bp->pages ) ) {
		$bp->pages = bboss_core_get_directory_pages();
	}

	$match = false;

	// Check if the slug is registered in the $bp->pages global.
	foreach ( (array) $bp->pages as $key => $page ) {
		if ( $key == $slug || $page->slug == $slug ) {
			$match = true;
		}
	}

	// Maybe create the add_root array.
	if ( empty( $bp->add_root ) ) {
		$bp->add_root = array();
	}

	// If there was no match, add a page for this root component.
	if ( empty( $match ) ) {
		$add_root_items   = $bp->add_root;
		$add_root_items[] = $slug;
		$bp->add_root     = $add_root_items;
	}

	// Make sure that this component is registered as requiring a top-level directory.
	if ( isset( $bp->{$slug} ) ) {
		$bp->loaded_components[ $bp->{$slug}->slug ] = $bp->{$slug}->id;
		$bp->{$slug}->has_directory                  = true;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_add_root_component' ) && ! function_exists( 'bp_core_add_root_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_add_root_component()}.
	 *
	 * @deprecated Use bboss_core_add_root_component() instead.
	 */
	function bp_core_add_root_component( $slug ) {
		return bboss_core_add_root_component( $slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create WordPress pages to be used as BP component directories.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_core_create_root_component_page() {

	// Get BuddyPress.
	$bp = bboss();

	$new_page_ids = array();

	foreach ( (array) $bp->add_root as $slug ) {
		$new_page_ids[ $slug ] = wp_insert_post(
			array(
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'post_title'     => ucwords( $slug ),
				'post_status'    => 'publish',
				'post_type'      => 'page',
			)
		);
	}

	$page_ids = array_merge( $new_page_ids, bboss_core_get_directory_page_ids( 'all' ) );
	bboss_core_update_directory_page_ids( $page_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_create_root_component_page' ) && ! function_exists( 'bp_core_create_root_component_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_create_root_component_page()}.
	 *
	 * @deprecated Use bboss_core_create_root_component_page() instead.
	 */
	function bp_core_create_root_component_page() {
		return bboss_core_create_root_component_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add illegal blog names to WP so that root components will not conflict with blog names on a subdirectory installation.
 *
 * For example, it would stop someone creating a blog with the slug "groups".
 *
 * @since BuddyPress 1.0.0
 *
 * @todo Deprecate?
 */
function bboss_core_add_illegal_names() {
	update_site_option( 'illegal_names', get_site_option( 'illegal_names' ), array() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_add_illegal_names' ) && ! function_exists( 'bp_core_add_illegal_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_add_illegal_names()}.
	 *
	 * @deprecated Use bboss_core_add_illegal_names() instead.
	 */
	function bp_core_add_illegal_names() {
		return bboss_core_add_illegal_names();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'search' query argument for a given component.
 *
 * @since BuddyPress 2.4.0
 * @since BuddyPress 2.7.0 The `$component` parameter was made optional, with the current component
 *              as the fallback value.
 *
 * @param string|null $component Optional. Component name. Defaults to current component.
 * @return string|bool Query argument on success. False on failure.
 */
function bboss_core_get_component_search_query_arg( $component = null ) {
	if ( ! $component ) {
		$component = bboss_current_component();
	}

	$query_arg = false;
	if ( isset( bboss()->{$component}->search_query_arg ) ) {
		$query_arg = sanitize_title( bboss()->{$component}->search_query_arg );
	}

	/**
	 * Filters the query arg for a component search string.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param string $query_arg Query argument.
	 * @param string $component Component name.
	 */
	return apply_filters( 'bp_core_get_component_search_query_arg', $query_arg, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_component_search_query_arg' ) && ! function_exists( 'bp_core_get_component_search_query_arg' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_component_search_query_arg()}.
	 *
	 * @deprecated Use bboss_core_get_component_search_query_arg() instead.
	 */
	function bp_core_get_component_search_query_arg( $component = null ) {
		return bboss_core_get_component_search_query_arg( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of all active component objects.
 *
 * @since BuddyBoss 2.9.00
 *
 * @param array $args {
 *     Optional. An array of key => value arguments to match against the component objects.
 *     Default empty array.
 *
 *     @type string $name          Translatable name for the component.
 *     @type string $id            Unique ID for the component.
 *     @type string $slug          Unique slug for the component, for use in query strings and URLs.
 *     @type bool   $has_directory True if the component has a top-level directory. False otherwise.
 *     @type string $root_slug     Slug used by the component's directory page.
 * }
 * @param string $output   Optional. The type of output to return. Accepts 'ids'
 *                         or 'objects'. Default 'ids'.
 * @param string $operator Optional. The logical operation to perform. 'or' means only one
 *                         element from the array needs to match; 'and' means all elements
 *                         must match. Accepts 'or' or 'and'. Default 'and'.
 * @return array A list of component ids or objects.
 */
function bboss_core_get_active_components( $args = array(), $output = 'ids', $operator = 'and' ) {
	$bp = bboss();

	$active_components = array_keys( $bp->active_components );

	$xprofile_id = array_search( 'xprofile', $active_components, true );
	if ( false !== $xprofile_id ) {
		$active_components[ $xprofile_id ] = 'profile';
	}

	$components = array();
	foreach ( $active_components as $id ) {
		if ( isset( $bp->{$id} ) && $bp->{$id} instanceof BBoss_Component ) {
			$components[ $id ] = $bp->{$id};
		}
	}

	$components = wp_filter_object_list( $components, $args, $operator );

	if ( 'ids' === $output ) {
		$components = wp_list_pluck( $components, 'id' );
	}

	return $components;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_active_components' ) && ! function_exists( 'bb_core_get_active_components' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_active_components()}.
	 *
	 * @deprecated Use bboss_core_get_active_components() instead.
	 */
	function bb_core_get_active_components( $args = array(), $output = 'ids', $operator = 'and' ) {
		return bboss_core_get_active_components( $args, $output, $operator );
	}
}
// @bbwt-com-end compat-layer


/** URI ***********************************************************************/

/**
 * Return the domain for the root blog.
 *
 * Eg: http://example.com OR https://example.com
 *
 * @since BuddyPress 1.0.0
 *
 * @return string The domain URL for the blog.
 */
function bboss_core_get_root_domain() {

	$domain = get_home_url( bboss_get_root_blog_id() );

	/**
	 * Filters the domain for the root blog.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string $domain The domain URL for the blog.
	 */
	return apply_filters( 'bp_core_get_root_domain', $domain );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_root_domain' ) && ! function_exists( 'bp_core_get_root_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_root_domain()}.
	 *
	 * @deprecated Use bboss_core_get_root_domain() instead.
	 */
	function bp_core_get_root_domain() {
		return bboss_core_get_root_domain();
	}
}
// @bbwt-com-end compat-layer


/**
 * Perform a status-safe wp_redirect() that is compatible with BP's URI parser.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $location The redirect URL.
 * @param int    $status   Optional. The numeric code to give in the redirect
 *                         headers. Default: 302.
 */
function bboss_core_redirect( $location = '', $status = 302 ) {

	// On some setups, passing the value of wp_get_referer() may result in an
	// empty value for $location, which results in an error. Ensure that we
	// have a valid URL.
	if ( empty( $location ) ) {
		$location = bboss_get_root_domain();
	}

	// Make sure we don't call status_header() in bp_core_do_catch_uri() as this
	// conflicts with wp_redirect() and wp_safe_redirect().
	bboss()->no_status_set = true;

	wp_safe_redirect( $location, $status );

	// If PHPUnit is running, do not kill execution.
	if ( ! defined( 'BP_TESTS_DIR' ) ) {
		die;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_redirect' ) && ! function_exists( 'bp_core_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_redirect()}.
	 *
	 * @deprecated Use bboss_core_redirect() instead.
	 */
	function bp_core_redirect( $location = '', $status = 302 ) {
		return bboss_core_redirect( $location, $status );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the URL path of the referring page.
 *
 * This is a wrapper for `wp_get_referer()` that sanitizes the referer URL to
 * a webroot-relative path. For example, 'http://example.com/foo/' will be
 * reduced to '/foo/'.
 *
 * @since BuddyPress 2.3.0
 *
 * @return bool|string Returns false on error, a URL path on success.
 */
function bboss_get_referer_path() {
	$referer = wp_get_referer();

	if ( false === $referer ) {
		return false;
	}

	// Turn into an absolute path.
	$referer = preg_replace( '|https?\://[^/]+/|', '/', $referer );

	return $referer;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_referer_path' ) && ! function_exists( 'bp_get_referer_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_referer_path()}.
	 *
	 * @deprecated Use bboss_get_referer_path() instead.
	 */
	function bp_get_referer_path() {
		return bboss_get_referer_path();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the path of the current site.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $current_site
 *
 * @return string URL to the current site.
 */
function bboss_core_get_site_path() {
	global $current_site;

	if ( is_multisite() ) {
		$site_path = $current_site->path;
	} else {
		$site_path = (array) explode( '/', home_url() );

		if ( count( $site_path ) < 2 ) {
			$site_path = '/';
		} else {
			// Unset the first three segments (http(s)://example.com part).
			unset( $site_path[0] );
			unset( $site_path[1] );
			unset( $site_path[2] );

			if ( ! count( $site_path ) ) {
				$site_path = '/';
			} else {
				$site_path = '/' . implode( '/', $site_path ) . '/';
			}
		}
	}

	/**
	 * Filters the path of the current site.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $site_path URL to the current site.
	 */
	return apply_filters( 'bp_core_get_site_path', $site_path );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_site_path' ) && ! function_exists( 'bp_core_get_site_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_site_path()}.
	 *
	 * @deprecated Use bboss_core_get_site_path() instead.
	 */
	function bp_core_get_site_path() {
		return bboss_core_get_site_path();
	}
}
// @bbwt-com-end compat-layer


/** Time **********************************************************************/

/**
 * Get the current GMT time to save into the DB.
 *
 * @since BuddyPress 1.2.6
 *
 * @param bool   $gmt  True to use GMT (rather than local) time. Default: true.
 * @param string $type See the 'type' parameter in {@link current_time()}.
 *                     Default: 'mysql'.
 * @return string Current time in 'Y-m-d h:i:s' format.
 */
function bboss_core_current_time( $gmt = true, $type = 'mysql' ) {

	/**
	 * Filters the current GMT time to save into the DB.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string $value Current GMT time.
	 */
	return apply_filters( 'bp_core_current_time', current_time( $type, $gmt ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_current_time' ) && ! function_exists( 'bp_core_current_time' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_current_time()}.
	 *
	 * @deprecated Use bboss_core_current_time() instead.
	 */
	function bp_core_current_time( $gmt = true, $type = 'mysql' ) {
		return bboss_core_current_time( $gmt, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get an English-language representation of the time elapsed since a given date.
 *
 * Based on function created by Dunstan Orchard - http://1976design.com
 *
 * This function will return an English representation of the time elapsed
 * since a given date.
 * eg: 2 hours
 * eg: 4 days
 * eg: 4 weeks
 *
 * @since BuddyPress 1.0.0
 *
 * @param int|string $older_date The earlier time from which you're calculating
 *                               the time elapsed. Enter either as an integer Unix timestamp,
 *                               or as a date string of the format 'Y-m-d h:i:s'.
 * @param int|bool   $newer_date Optional. Unix timestamp of date to compare older
 *                               date to. Default: false (current time).
 * @return string String representing the time since the older date, eg
 *         "2 hours".
 */
function bboss_core_time_since( $older_date, $newer_date = false ) {

	/**
	 * Filters whether or not to bypass BuddyPress' time_since calculations.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param bool   $value      Whether or not to bypass.
	 * @param string $older_date Earlier time from which we're calculating time elapsed.
	 * @param string $newer_date Unix timestamp of date to compare older time to.
	 */
	$pre_value = apply_filters( 'bp_core_time_since_pre', false, $older_date, $newer_date );
	if ( false !== $pre_value ) {
		return $pre_value;
	}

	/**
	 * Filters the value to use if the time since is unknown.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value String representing the time since the older date.
	 */
	$unknown_text = apply_filters( 'bp_core_time_since_unknown_text', esc_html__( 'sometime', 'buddyboss' ) );

	/**
	 * Filters the value to use if the time since is right now.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value String representing the time since the older date.
	 */
	$right_now_text = apply_filters( 'bp_core_time_since_right_now_text', esc_html__( 'Just now', 'buddyboss' ) );

	/**
	 * Filters the value to use if the time since is some time ago.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value String representing the time since the older date.
	 */
	/* translators: The time since the older date. */
	$ago_text = apply_filters( 'bp_core_time_since_ago_text', esc_html__( '%s ago', 'buddyboss' ) );

	// Array of time period chunks.
	$chunks = array(
		YEAR_IN_SECONDS,
		YEAR_IN_SECONDS / 6,
		30 * DAY_IN_SECONDS,
		WEEK_IN_SECONDS,
		DAY_IN_SECONDS,
		HOUR_IN_SECONDS,
		MINUTE_IN_SECONDS,
		1,
	);

	if ( ! empty( $older_date ) && ! is_numeric( $older_date ) ) {
		$time_chunks = explode( ':', str_replace( ' ', ':', $older_date ) );
		$date_chunks = explode( '-', str_replace( ' ', '-', $older_date ) );
		$older_date  = gmmktime( (int) $time_chunks[1], (int) $time_chunks[2], (int) $time_chunks[3], (int) $date_chunks[1], (int) $date_chunks[2], (int) $date_chunks[0] );
	}

	/**
	 * $newer_date will equal false if we want to know the time elapsed between
	 * a date and the current time. $newer_date will have a value if we want to
	 * work out time elapsed between two known dates.
	 */
	$newer_date = ( ! $newer_date ) ? bboss_core_current_time( true, 'timestamp' ) : $newer_date;

	// Difference in seconds.
	$since = $newer_date - $older_date;

	// Something went wrong with date calculation and we ended up with a negative date.
	if ( 0 > $since ) {
		$output = $unknown_text;

		/**
		 * We only want to output only one chunk of time here, eg:
		 * x years
		 * x days
		 * so there's only one bit of calculation below:
		 */
	} else {

		/**
		 * Initializing the count variable to avoid undefined notice
		 */
		$count = 0;

		for ( $i = 0, $j = count( $chunks ); $i < $j; ++$i ) {
			$seconds = $chunks[ $i ];

			// Finding the biggest chunk (if the chunk fits, break).
			$count = floor( $since / $seconds );
			if ( 0 != $count ) {
				break;
			}
		}

		// If $i iterates all the way to $j, then the event happened 0 seconds ago.
		if ( ! isset( $chunks[ $i ] ) ) {
			$output = $right_now_text;

		} else {

			// Set output var.
			switch ( $seconds ) {
				case YEAR_IN_SECONDS:
					$output = $count < 2 ? esc_html__( 'a year', 'buddyboss' ) : sprintf(
						/* translators: The display years count from the older date. */
						_n( '%s year', '%s years', $count, 'buddyboss' ),
						$count
					);
					break;
				case YEAR_IN_SECONDS / 6:
					$month_seconds = floor( $since / ( 30 * DAY_IN_SECONDS ) );
					$output        = sprintf(
						/* translators: The display months count from the older date. */
						_n( '%s month', '%s months', $month_seconds, 'buddyboss' ),
						$month_seconds
					);
					break;
				case 30 * DAY_IN_SECONDS:
					$week_seconds = floor( $since / WEEK_IN_SECONDS );
					$output       = $count < 2 ? sprintf(
						/* translators: The display weeks count from the older date. */
						_n( '%s week', '%s weeks', $week_seconds, 'buddyboss' ),
						$week_seconds
					) : sprintf(
						/* translators: The display months count from the older date. */
						_n( '%s month', '%s months', $count, 'buddyboss' ),
						$count
					);
					break;
				case WEEK_IN_SECONDS:
					$output = $count < 2 ? esc_html__( 'a week', 'buddyboss' ) : sprintf(
						/* translators: The display weeks count from the older date. */
						_n( '%s week', '%s weeks', $count, 'buddyboss' ),
						$count
					);
					break;
				case DAY_IN_SECONDS:
					$output = $count < 2 ? esc_html__( 'a day', 'buddyboss' ) : sprintf(
						/* translators: The display days count from the older date. */
						_n( '%s day', '%s days', $count, 'buddyboss' ),
						$count
					);
					break;
				case HOUR_IN_SECONDS:
					$output = $count < 2 ? esc_html__( 'an hour', 'buddyboss' ) : sprintf(
						/* translators: The display hours count from the older date.. */
						_n( '%s hour', '%s hours', $count, 'buddyboss' ),
						$count
					);
					break;
				case MINUTE_IN_SECONDS:
					$output = $count < 2 ? esc_html__( 'a minute', 'buddyboss' ) : sprintf(
						/* translators: The display minutes count from the older date. */
						_n( '%s minute', '%s minutes', $count, 'buddyboss' ),
						$count
					);
					break;
				default:
					if ( $count >= 1 && $count <= 59 ) {
						$output = $right_now_text;
					} else {
						$output = sprintf(
							/* translators: %s: number of seconds. */
							_n( '%s second', '%s seconds', $count, 'buddyboss' ),
							$count
						);
					}
					break;
			}

			// No output, so happened right now.
			if ( ! (int) $count ) {
				$output = $right_now_text;
			}
		}
	}

	// Append 'ago' to the end of time-since if not 'right now'.
	if ( $output !== $right_now_text ) {
		$output = sprintf( $ago_text, $output );
	}

	/**
	 * Filters the English-language representation of the time elapsed since a given date.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $output     Final 'time since' string.
	 * @param string $older_date Earlier time from which we're calculating time elapsed.
	 * @param string $newer_date Unix timestamp of date to compare older time to.
	 */
	return apply_filters( 'bp_core_time_since', $output, $older_date, $newer_date );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_time_since' ) && ! function_exists( 'bp_core_time_since' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_time_since()}.
	 *
	 * @deprecated Use bboss_core_time_since() instead.
	 */
	function bp_core_time_since( $older_date, $newer_date = false ) {
		return bboss_core_time_since( $older_date, $newer_date );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output an ISO-8601 date from a date string.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string String of date to convert. Timezone should be UTC before using this.
 * @return string|null
 */
function bboss_core_iso8601_date( $timestamp = '' ) {
	echo esc_html( bboss_core_get_iso8601_date( $timestamp ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_iso8601_date' ) && ! function_exists( 'bp_core_iso8601_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_iso8601_date()}.
	 *
	 * @deprecated Use bboss_core_iso8601_date() instead.
	 */
	function bp_core_iso8601_date( $timestamp = '' ) {
		return bboss_core_iso8601_date( $timestamp );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return an ISO-8601 date from a date string.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string String of date to convert. Timezone should be UTC before using this.
	 * @return string
	 */
function bboss_core_get_iso8601_date( $timestamp = '' ) {
	if ( ! $timestamp ) {
			return '';
	}

	try {
		$date = new DateTime( $timestamp, new DateTimeZone( 'UTC' ) );

		// Not a valid date, so return blank string.
	} catch ( Exception $e ) {
		return '';
	}

	return $date->format( DateTime::ISO8601 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_iso8601_date' ) && ! function_exists( 'bp_core_get_iso8601_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_iso8601_date()}.
	 *
	 * @deprecated Use bboss_core_get_iso8601_date() instead.
	 */
	function bp_core_get_iso8601_date( $timestamp = '' ) {
		return bboss_core_get_iso8601_date( $timestamp );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the Default date format
 *
 * @param bool   $date
 * @param bool   $time
 * @param string $symbol
 *
 * @return mixed
 */
function bboss_core_date_format( $time = false, $date = true, $symbol = ' @ ' ) {

	$format = $date ? get_option( 'date_format' ) : '';

	if ( $time ) {
		$format .= empty( $format ) ? get_option( 'time_format' ) : $symbol . get_option( 'time_format' );
	}
	return $format;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_date_format' ) && ! function_exists( 'bp_core_date_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_date_format()}.
	 *
	 * @deprecated Use bboss_core_date_format() instead.
	 */
	function bp_core_date_format( $time = false, $date = true, $symbol = ' @ ' ) {
		return bboss_core_date_format( $time, $date, $symbol );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output formatted date from a date string.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string String of date to convert. Timezone should be UTC before using this.
 * @param string String of format of date.
 * @return string|null
 */
function bboss_core_format_date( $date = '', $format = '' ) {
	echo esc_html( bboss_core_get_format_date( $date, $format ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_format_date' ) && ! function_exists( 'bp_core_format_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_format_date()}.
	 *
	 * @deprecated Use bboss_core_format_date() instead.
	 */
	function bp_core_format_date( $date = '', $format = '' ) {
		return bboss_core_format_date( $date, $format );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return formatted date from a date string.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string String of date to convert. Timezone should be UTC before using this.
 * @param string String of format of date.
 * @return string
 */
function bboss_core_get_format_date( $date = '', $format = '' ) {
	if ( ! $date ) {
		return '';
	}

	$date = strtotime( $date );

	if ( empty( $format ) ) {
		$format = bboss_core_date_format();
	}

	return date_i18n( $format, $date );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_format_date' ) && ! function_exists( 'bp_core_get_format_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_format_date()}.
	 *
	 * @deprecated Use bboss_core_get_format_date() instead.
	 */
	function bp_core_get_format_date( $date = '', $format = '' ) {
		return bboss_core_get_format_date( $date, $format );
	}
}
// @bbwt-com-end compat-layer



/** Messages ******************************************************************/

/**
 * Add a feedback (error/success) message to the WP cookie so it can be displayed after the page reloads.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $message Feedback message to be displayed.
 * @param string $type    Message type. 'updated', 'success', 'error', 'warning'.
 *                        Default: 'success'.
 */
function bboss_core_add_message( $message, $type = '' ) {

	// Success is the default.
	if ( empty( $type ) ) {
		$type = 'success';
	}

	// Send the values to the cookie for page reload display.
	@setcookie( 'bp-message', rawurlencode( $message ), time() + 60 * 60 * 24, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
	@setcookie( 'bp-message-type', rawurlencode( $type ), time() + 60 * 60 * 24, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );

	// Get BuddyPress.
	$bp = bboss();

	/**
	 * Send the values to the $bp global so we can still output messages
	 * without a page reload
	 */
	$bp->template_message      = $message;
	$bp->template_message_type = $type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_add_message' ) && ! function_exists( 'bp_core_add_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_add_message()}.
	 *
	 * @deprecated Use bboss_core_add_message() instead.
	 */
	function bp_core_add_message( $message, $type = '' ) {
		return bboss_core_add_message( $message, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up the display of the 'template_notices' feedback message.
 *
 * Checks whether there is a feedback message in the WP cookie and, if so, adds
 * a "template_notices" action so that the message can be parsed into the
 * template and displayed to the user.
 *
 * After the message is displayed, it removes the message vars from the cookie
 * so that the message is not shown to the user multiple times.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_setup_message() {

	if ( ! is_user_logged_in() ) {
		return;
	}

	// Get BuddyPress.
	$bp = bboss();

	if ( empty( $bp->template_message ) && isset( $_COOKIE['bp-message'] ) ) {
		$bp->template_message = strip_shortcodes( wp_kses_post( stripslashes( rawurldecode( wp_kses( wp_unslash( $_COOKIE['bp-message'] ), array() ) ) ) ) );
	}

	if ( empty( $bp->template_message_type ) && isset( $_COOKIE['bp-message-type'] ) ) {
		$bp->template_message_type = sanitize_text_field( stripslashes( rawurldecode( wp_kses( wp_unslash( $_COOKIE['bp-message-type'] ), array() ) ) ) );
	}

	add_action( 'template_notices', 'bp_core_render_message' );

	if ( isset( $_COOKIE['bp-message'] ) ) {
		@setcookie( 'bp-message', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
	}

	if ( isset( $_COOKIE['bp-message-type'] ) ) {
		@setcookie( 'bp-message-type', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_setup_message' ) && ! function_exists( 'bp_core_setup_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_setup_message()}.
	 *
	 * @deprecated Use bboss_core_setup_message() instead.
	 */
	function bp_core_setup_message() {
		return bboss_core_setup_message();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_core_setup_message', 5 );

/**
 * Render the 'template_notices' feedback message.
 *
 * The hook action 'template_notices' is used to call this function, it is not
 * called directly.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_render_message() {

	// Get BuddyPress.
	$bp = bboss();

	if ( ! empty( $bp->template_message ) ) :
		$type = ( 'success' === $bp->template_message_type ) ? 'updated' : 'error';

		/**
		 * Filters the 'template_notices' feedback message content.
		 *
		 * @since BuddyPress 1.5.5
		 *
		 * @param string $template_message Feedback message content.
		 * @param string $type             The type of message being displayed.
		 *                                 Either 'updated' or 'error'.
		 */
		$content = apply_filters( 'bp_core_render_message_content', $bp->template_message, $type ); ?>

		<div id="message" class="bp-template-notice <?php echo esc_attr( $type ); ?>">

			<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template message built from translated strings and escaped parts, filtered by bp_core_render_message_content; may carry links. ?>

		</div>

		<?php

		/**
		 * Fires after the display of any template_notices feedback messages.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_core_render_message' );

	endif;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_render_message' ) && ! function_exists( 'bp_core_render_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_render_message()}.
	 *
	 * @deprecated Use bboss_core_render_message() instead.
	 */
	function bp_core_render_message() {
		return bboss_core_render_message();
	}
}
// @bbwt-com-end compat-layer


/** Last active ***************************************************************/

/**
 * Listener function for the logged-in user's 'last_activity' metadata.
 *
 * Many functions use a "last active" feature to show the length of time since
 * the user was last active. This function will update that time as a usermeta
 * setting for the user every 5 minutes while the user is actively browsing the
 * site.
 *
 * @since BuddyPress 1.0.0
 *
 *       usermeta table.
 * *
 * @return false|null Returns false if there is nothing to do.
 */
function bboss_core_record_activity() {

	// Bail if user is not logged in.
	if ( ! is_user_logged_in() ) {
		return false;
	}

	// Get the user ID.
	$user_id = bboss_loggedin_user_id();

	// Bail if user is not active.
	if ( bboss_is_user_inactive( $user_id ) ) {
		return false;
	}

	// Get the user's last activity.
	$activity = bboss_get_user_last_activity( $user_id );

	// Make sure it's numeric.
	if ( ! is_numeric( $activity ) ) {
		$activity = strtotime( $activity );
	}

	// Get current time.
	$current_time = bboss_core_current_time( true, 'timestamp' );

	// Use this action to detect the very first activity for a given member.
	if ( empty( $activity ) ) {

		/**
		 * Fires inside the recording of an activity item.
		 *
		 * Use this action to detect the very first activity for a given member.
		 *
		 * @since BuddyPress 1.6.0
		 *
		 * @param int $user_id ID of the user whose activity is recorded.
		 */
		do_action( 'bp_first_activity_for_member', $user_id );
	}

	// updated users last activity on each page refresh.
	bboss_update_user_last_activity( $user_id, gmdate( 'Y-m-d H:i:s', $current_time ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_record_activity' ) && ! function_exists( 'bp_core_record_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_record_activity()}.
	 *
	 * @deprecated Use bboss_core_record_activity() instead.
	 */
	function bp_core_record_activity() {
		return bboss_core_record_activity();
	}
}
// @bbwt-com-end compat-layer

add_action( 'wp_head', 'bp_core_record_activity' );

/**
 * Format last activity string based on time since date given.
 *
 * @since BuddyPress 1.0.0
 *
 *       representation of the time elapsed.
 *
 * @param int|string $last_activity_date The date of last activity.
 * @param string     $string             A sprintf()-able statement of the form 'active %s'.
 * @return string $last_active A string of the form '3 years ago'.
 */
function bboss_core_get_last_activity( $last_activity_date = '', $string = '' ) {

	// Setup a default string if none was passed.
	$string = empty( $string )
		? '%s'     // Gettext placeholder.
		: $string;

	// Use the string if a last activity date was passed.
	$last_active = empty( $last_activity_date )
		? __( 'Not recently active', 'buddyboss' )
		: sprintf( $string, bboss_core_time_since( $last_activity_date ) );

	/**
	 * Filters last activity string based on time since date given.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $last_active        Last activity string based on time since date given.
	 * @param string $last_activity_date The date of last activity.
	 * @param string $string             A sprintf()-able statement of the form 'active %s'.
	 */
	return apply_filters( 'bp_core_get_last_activity', $last_active, $last_activity_date, $string );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_last_activity' ) && ! function_exists( 'bp_core_get_last_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_last_activity()}.
	 *
	 * @deprecated Use bboss_core_get_last_activity() instead.
	 */
	function bp_core_get_last_activity( $last_activity_date = '', $string = '' ) {
		return bboss_core_get_last_activity( $last_activity_date, $string );
	}
}
// @bbwt-com-end compat-layer


/** Meta **********************************************************************/

/**
 * Get the meta_key for a given piece of user metadata
 *
 * BuddyPress stores a number of pieces of userdata in the WordPress central
 * usermeta table. In order to allow plugins to enable multiple instances of
 * BuddyPress on a single WP installation, BP's usermeta keys are filtered
 * through this function, so that they can be altered on the fly.
 *
 * Plugin authors should use BP's _user_meta() functions, which bakes in
 * bboss_get_user_meta_key():
 *    $friend_count = bp_get_user_meta( $user_id, 'total_friend_count', true );
 * If you must use WP's _user_meta() functions directly for some reason, you
 * should use this function to determine the $key parameter, eg
 *    $friend_count = get_user_meta( $user_id, bp_get_user_meta_key( 'total_friend_count' ), true );
 * If using the WP functions, do not not hardcode your meta keys.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string|bool $key The usermeta meta_key.
 * @return string $key The usermeta meta_key.
 */
function bboss_get_user_meta_key( $key = false ) {

	/**
	 * Filters the meta_key for a given piece of user metadata.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $key The usermeta meta key.
	 */
	return apply_filters( 'bp_get_user_meta_key', $key );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_meta_key' ) && ! function_exists( 'bp_get_user_meta_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_meta_key()}.
	 *
	 * @deprecated Use bboss_get_user_meta_key() instead.
	 */
	function bp_get_user_meta_key( $key = false ) {
		return bboss_get_user_meta_key( $key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a piece of usermeta.
 *
 * This is a wrapper for get_user_meta() that allows for easy use of
 * bboss_get_user_meta_key(), thereby increasing compatibility with non-standard
 * BP setups.
 *
 * @since BuddyPress 1.5.0
 *
 * @see get_user_meta() For complete details about parameters and return values.
 *
 * @param int    $user_id The ID of the user whose meta you're fetching.
 * @param string $key     The meta key to retrieve.
 * @param bool   $single  Whether to return a single value.
 * @return mixed Will be an array if $single is false. Will be value of meta data field if $single
 *               is true.
 */
function bboss_get_user_meta( $user_id, $key, $single = false ) {
	return get_user_meta( $user_id, bboss_get_user_meta_key( $key ), $single );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_meta' ) && ! function_exists( 'bp_get_user_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_meta()}.
	 *
	 * @deprecated Use bboss_get_user_meta() instead.
	 */
	function bp_get_user_meta( $user_id, $key, $single = false ) {
		return bboss_get_user_meta( $user_id, $key, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update a piece of usermeta.
 *
 * This is a wrapper for update_user_meta() that allows for easy use of
 * bboss_get_user_meta_key(), thereby increasing compatibility with non-standard
 * BP setups.
 *
 * @since BuddyPress 1.5.0
 *
 * @see update_user_meta() For complete details about parameters and return values.
 *
 * @param int    $user_id    The ID of the user whose meta you're setting.
 * @param string $key        The meta key to set.
 * @param mixed  $value      Metadata value.
 * @param mixed  $prev_value Optional. Previous value to check before removing.
 * @return bool False on failure, true on success.
 */
function bboss_update_user_meta( $user_id, $key, $value, $prev_value = '' ) {
	return update_user_meta( $user_id, bboss_get_user_meta_key( $key ), $value, $prev_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_user_meta' ) && ! function_exists( 'bp_update_user_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_user_meta()}.
	 *
	 * @deprecated Use bboss_update_user_meta() instead.
	 */
	function bp_update_user_meta( $user_id, $key, $value, $prev_value = '' ) {
		return bboss_update_user_meta( $user_id, $key, $value, $prev_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a piece of usermeta.
 *
 * This is a wrapper for delete_user_meta() that allows for easy use of
 * bboss_get_user_meta_key(), thereby increasing compatibility with non-standard
 * BP setups.
 *
 * @since BuddyPress 1.5.0
 *
 * @see delete_user_meta() For complete details about parameters and return values.
 *
 * @param int    $user_id The ID of the user whose meta you're deleting.
 * @param string $key     The meta key to delete.
 * @param mixed  $value   Optional. Metadata value.
 * @return bool False for failure. True for success.
 */
function bboss_delete_user_meta( $user_id, $key, $value = '' ) {
	return delete_user_meta( $user_id, bboss_get_user_meta_key( $key ), $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_delete_user_meta' ) && ! function_exists( 'bp_delete_user_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_delete_user_meta()}.
	 *
	 * @deprecated Use bboss_delete_user_meta() instead.
	 */
	function bp_delete_user_meta( $user_id, $key, $value = '' ) {
		return bboss_delete_user_meta( $user_id, $key, $value );
	}
}
// @bbwt-com-end compat-layer


/** Embeds ********************************************************************/

/**
 * Initializes {@link BBoss_Embed} after everything is loaded.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_embed_init() {

	// Get BuddyPress.
	$bp = bboss();

	if ( empty( $bp->embed ) ) {
		$bp->embed = new BBoss_Embed();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_embed_init' ) && ! function_exists( 'bp_embed_init' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_embed_init()}.
	 *
	 * @deprecated Use bboss_embed_init() instead.
	 */
	function bp_embed_init() {
		return bboss_embed_init();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_embed_init', 9 );

/**
 * Are oembeds allowed in activity items?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool False when activity embed support is disabled; true when
 *              enabled. Default: true.
 */
function bboss_use_embed_in_activity() {

	/**
	 * Filters whether or not oEmbeds are allowed in activity items.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $value Whether or not oEmbeds are allowed.
	 */
	return apply_filters( 'bp_use_oembed_in_activity', ! defined( 'BP_EMBED_DISABLE_ACTIVITY' ) || ! BP_EMBED_DISABLE_ACTIVITY );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_use_embed_in_activity' ) && ! function_exists( 'bp_use_embed_in_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_use_embed_in_activity()}.
	 *
	 * @deprecated Use bboss_use_embed_in_activity() instead.
	 */
	function bp_use_embed_in_activity() {
		return bboss_use_embed_in_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Are oembeds allowed in activity replies?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool False when activity replies embed support is disabled; true
 *              when enabled. Default: true.
 */
function bboss_use_embed_in_activity_replies() {

	/**
	 * Filters whether or not oEmbeds are allowed in activity replies.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $value Whether or not oEmbeds are allowed.
	 */
	return apply_filters( 'bp_use_embed_in_activity_replies', ! defined( 'BP_EMBED_DISABLE_ACTIVITY_REPLIES' ) || ! BP_EMBED_DISABLE_ACTIVITY_REPLIES );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_use_embed_in_activity_replies' ) && ! function_exists( 'bp_use_embed_in_activity_replies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_use_embed_in_activity_replies()}.
	 *
	 * @deprecated Use bboss_use_embed_in_activity_replies() instead.
	 */
	function bp_use_embed_in_activity_replies() {
		return bboss_use_embed_in_activity_replies();
	}
}
// @bbwt-com-end compat-layer


/**
 * Are oembeds allowed in private messages?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool False when private message embed support is disabled; true when
 *              enabled. Default: true.
 */
function bboss_use_embed_in_private_messages() {

	/**
	 * Filters whether or not oEmbeds are allowed in private messages.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $value Whether or not oEmbeds are allowed.
	 */
	return apply_filters( 'bp_use_embed_in_private_messages', ! defined( 'BP_EMBED_DISABLE_PRIVATE_MESSAGES' ) || ! BP_EMBED_DISABLE_PRIVATE_MESSAGES );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_use_embed_in_private_messages' ) && ! function_exists( 'bp_use_embed_in_private_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_use_embed_in_private_messages()}.
	 *
	 * @deprecated Use bboss_use_embed_in_private_messages() instead.
	 */
	function bp_use_embed_in_private_messages() {
		return bboss_use_embed_in_private_messages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Extracts media metadata from a given content.
 *
 * @since BuddyPress 2.6.0
 *
 * @param string     $content The content to check.
 * @param string|int $type    The type to check. Can also use a bitmask. See the class constants in the
 *                             BBoss_Media_Extractor class for more info.
 * @return false|array If media exists, will return array of media metadata. Else, boolean false.
 */
function bboss_core_extract_media_from_content( $content = '', $type = 'all' ) {
	if ( is_string( $type ) ) {
		$class   = new ReflectionClass( 'BBoss_Media_Extractor' );
		$bitmask = $class->getConstant( strtoupper( $type ) );
	} else {
		$bitmask = (int) $type;
	}

	// Type isn't valid, so bail.
	if ( empty( $bitmask ) ) {
		return false;
	}

	$x     = new BBoss_Media_Extractor();
	$media = $x->extract( $content, $bitmask );

	unset( $media['has'] );
	$retval = array_filter( $media );

	return ! empty( $retval ) ? $retval : false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_extract_media_from_content' ) && ! function_exists( 'bp_core_extract_media_from_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_extract_media_from_content()}.
	 *
	 * @deprecated Use bboss_core_extract_media_from_content() instead.
	 */
	function bp_core_extract_media_from_content( $content = '', $type = 'all' ) {
		return bboss_core_extract_media_from_content( $content, $type );
	}
}
// @bbwt-com-end compat-layer


/** Admin *********************************************************************/

/**
 * Output the correct admin URL based on BuddyPress and WordPress configuration.
 *
 * @since BuddyPress 1.5.0
 *
 * @see bboss_get_admin_url() For description of parameters.
 *
 * @param string $path   See {@link bboss_get_admin_url()}.
 * @param string $scheme See {@link bboss_get_admin_url()}.
 */
function bboss_admin_url( $path = '', $scheme = 'admin' ) {
	echo esc_url( bboss_get_admin_url( $path, $scheme ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_url' ) && ! function_exists( 'bp_admin_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_url()}.
	 *
	 * @deprecated Use bboss_admin_url() instead.
	 */
	function bp_admin_url( $path = '', $scheme = 'admin' ) {
		return bboss_admin_url( $path, $scheme );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the correct admin URL based on BuddyPress and WordPress configuration.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $path   Optional. The sub-path under /wp-admin to be
	 *                       appended to the admin URL.
	 * @param string $scheme The scheme to use. Default is 'admin', which
	 *                       obeys {@link force_ssl_admin()} and {@link is_ssl()}. 'http'
	 *                       or 'https' can be passed to force those schemes.
	 * @return string Admin url link with optional path appended.
	 */
function bboss_get_admin_url( $path = '', $scheme = 'admin' ) {

	// Links belong in network admin.
	if ( bboss_core_do_network_admin() ) {
		$url = network_admin_url( $path, $scheme );

		// Links belong in site admin.
	} else {
		$url = admin_url( $path, $scheme );
	}

	return $url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_admin_url' ) && ! function_exists( 'bp_get_admin_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_admin_url()}.
	 *
	 * @deprecated Use bboss_get_admin_url() instead.
	 */
	function bp_get_admin_url( $path = '', $scheme = 'admin' ) {
		return bboss_get_admin_url( $path, $scheme );
	}
}
// @bbwt-com-end compat-layer


/**
 * Should BuddyPress appear in network admin (vs a single site Dashboard)?
 *
 * Because BuddyPress can be installed in multiple ways and with multiple
 * configurations, we need to check a few things to be confident about where
 * to hook into certain areas of WordPress's admin.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the BP admin screen should appear in the Network Admin,
 *              otherwise false.
 */
function bboss_core_do_network_admin() {

	// Default.
	$retval = bboss_is_network_activated();

	if ( bboss_is_multiblog_mode() ) {
		$retval = false;
	}

	/**
	 * Filters whether or not BuddyPress should appear in network admin.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $retval Whether or not BuddyPress should be in the network admin.
	 */
	return (bool) apply_filters( 'bp_core_do_network_admin', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_do_network_admin' ) && ! function_exists( 'bp_core_do_network_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_do_network_admin()}.
	 *
	 * @deprecated Use bboss_core_do_network_admin() instead.
	 */
	function bp_core_do_network_admin() {
		return bboss_core_do_network_admin();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the action name that BuddyPress nav setup callbacks should be hooked to.
 *
 * Functions used to set up BP Dashboard pages (wrapping such admin-panel
 * functions as add_submenu_page()) should use bboss_core_admin_hook() for the
 * first parameter in add_action(). BuddyPress will then determine
 * automatically whether to load the panels in the Network Admin. Ie:
 *
 *     add_action( bboss_core_admin_hook(), 'myplugin_dashboard_panel_setup' );
 *
 * @since BuddyPress 1.5.0
 *
 * @return string $hook The proper hook ('network_admin_menu' or 'admin_menu').
 */
function bboss_core_admin_hook() {
	$hook = bboss_core_do_network_admin() ? 'network_admin_menu' : 'admin_menu';

	/**
	 * Filters the action name that BuddyPress nav setup callbacks should be hooked to.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $hook Action name to be attached to.
	 */
	return apply_filters( 'bp_core_admin_hook', $hook );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_admin_hook' ) && ! function_exists( 'bp_core_admin_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_admin_hook()}.
	 *
	 * @deprecated Use bboss_core_admin_hook() instead.
	 */
	function bp_core_admin_hook() {
		return bboss_core_admin_hook();
	}
}
// @bbwt-com-end compat-layer


/** Multisite *****************************************************************/

/**
 * Is this the root blog?
 *
 * @since BuddyPress 1.5.0
 *
 * @param int $blog_id Optional. Default: the ID of the current blog.
 * @return bool $is_root_blog Returns true if this is bboss_get_root_blog_id().
 */
function bboss_is_root_blog( $blog_id = 0 ) {

	// Assume false.
	$is_root_blog = false;

	// Use current blog if no ID is passed.
	if ( empty( $blog_id ) || ! is_int( $blog_id ) ) {
		$blog_id = get_current_blog_id();
	}

	// Compare to root blog ID.
	if ( bboss_get_root_blog_id() === $blog_id ) {
		$is_root_blog = true;
	}

	/**
	 * Filters whether or not we're on the root blog.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $is_root_blog Whether or not we're on the root blog.
	 */
	return (bool) apply_filters( 'bp_is_root_blog', (bool) $is_root_blog );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_root_blog' ) && ! function_exists( 'bp_is_root_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_root_blog()}.
	 *
	 * @deprecated Use bboss_is_root_blog() instead.
	 */
	function bp_is_root_blog( $blog_id = 0 ) {
		return bboss_is_root_blog( $blog_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the ID of the root blog.
 *
 * The "root blog" is the blog on a WordPress network where BuddyPress content
 * appears (where member profile URLs resolve, where a given theme is loaded,
 * etc.).
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The root site ID.
 */
function bboss_get_root_blog_id() {

	/**
	 * Filters the ID for the root blog.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $root_blog_id ID for the root blog.
	 */
	return (int) apply_filters( 'bp_get_root_blog_id', (int) bboss()->root_blog_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_root_blog_id' ) && ! function_exists( 'bp_get_root_blog_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_root_blog_id()}.
	 *
	 * @deprecated Use bboss_get_root_blog_id() instead.
	 */
	function bp_get_root_blog_id() {
		return bboss_get_root_blog_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Are we running multiblog mode?
 *
 * Note that BP_ENABLE_MULTIBLOG is different from (but dependent on) WordPress
 * Multisite. "Multiblog" is BuddyPress setup that allows BuddyPress components
 * to be viewed on every blog on the network, each with their own settings.
 *
 * Thus, instead of having all 'boonebgorges' links go to
 *   http://example.com/members/boonebgorges
 * on the root blog, each blog will have its own version of the same content, eg
 *   http://site2.example.com/members/boonebgorges (for subdomains)
 *   http://example.com/site2/members/boonebgorges (for subdirectories)
 *
 * Multiblog mode is disabled by default, meaning that all BuddyPress content
 * must be viewed on the root blog. It's also recommended not to use the
 * BP_ENABLE_MULTIBLOG constant beyond 1.7, as BuddyPress can now be activated
 * on individual sites.
 *
 * Why would you want to use this? Originally it was intended to allow
 * BuddyPress to live in mu-plugins and be visible on mapped domains. This is
 * a very small use-case with large architectural shortcomings, so do not go
 * down this road unless you specifically need to.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool False when multiblog mode is disabled; true when enabled.
 *              Default: false.
 */
function bboss_is_multiblog_mode() {

	// Setup some default values.
	$retval         = false;
	$is_multisite   = is_multisite();
	$network_active = bboss_is_network_activated();
	$is_multiblog   = defined( 'BP_ENABLE_MULTIBLOG' ) && BP_ENABLE_MULTIBLOG;

	// Multisite, Network Activated, and Specifically Multiblog.
	if ( $is_multisite && $network_active && $is_multiblog ) {
		$retval = true;

		// Multisite, but not network activated.
	} elseif ( $is_multisite && ! $network_active ) {
		$retval = true;
	}

	/**
	 * Filters whether or not we're running in multiblog mode.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $retval Whether or not we're running multiblog mode.
	 */
	return apply_filters( 'bp_is_multiblog_mode', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_multiblog_mode' ) && ! function_exists( 'bp_is_multiblog_mode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_multiblog_mode()}.
	 *
	 * @deprecated Use bboss_is_multiblog_mode() instead.
	 */
	function bp_is_multiblog_mode() {
		return bboss_is_multiblog_mode();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is BuddyPress active at the network level for this network?
 *
 * Used to determine admin menu placement, and where settings and options are
 * stored. If you're being *really* clever and manually pulling BuddyPress in
 * with an mu-plugin or some other method, you'll want to filter
 * 'bp_is_network_activated' and override the auto-determined value.
 *
 * @since BuddyPress 1.7.0
 *
 * @return bool True if BuddyPress is network activated.
 */
function bboss_is_network_activated() {

	// Default to is_multisite().
	$retval = is_multisite();

	// Check the sitewide plugins array.
	$base    = bboss()->basename;
	$plugins = get_site_option( 'active_sitewide_plugins' );

	// Override is_multisite() if not network activated.
	if ( ! is_array( $plugins ) || ! isset( $plugins[ $base ] ) ) {
		$retval = false;
	}

	/**
	 * Filters whether or not we're active at the network level.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param bool $retval Whether or not we're network activated.
	 */
	return (bool) apply_filters( 'bp_is_network_activated', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_network_activated' ) && ! function_exists( 'bp_is_network_activated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_network_activated()}.
	 *
	 * @deprecated Use bboss_is_network_activated() instead.
	 */
	function bp_is_network_activated() {
		return bboss_is_network_activated();
	}
}
// @bbwt-com-end compat-layer


/** Global Manipulators *******************************************************/

/**
 * Set the "is_directory" global.
 *
 * @since BuddyPress 1.5.0
 *
 * @param bool   $is_directory Optional. Default: false.
 * @param string $component    Optional. Component name. Default: the current
 *                             component.
 */
function bboss_update_is_directory( $is_directory = false, $component = '' ) {

	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	/**
	 * Filters the "is_directory" global value.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $is_directory Whether or not we're "is_directory".
	 * @param string $component    Component name. Default: the current component.
	 */
	bboss()->is_directory = apply_filters( 'bp_update_is_directory', $is_directory, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_is_directory' ) && ! function_exists( 'bp_update_is_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_is_directory()}.
	 *
	 * @deprecated Use bboss_update_is_directory() instead.
	 */
	function bp_update_is_directory( $is_directory = false, $component = '' ) {
		return bboss_update_is_directory( $is_directory, $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set the "is_item_admin" global.
 *
 * @since BuddyPress 1.5.0
 *
 * @param bool   $is_item_admin Optional. Default: false.
 * @param string $component     Optional. Component name. Default: the current
 *                              component.
 */
function bboss_update_is_item_admin( $is_item_admin = false, $component = '' ) {

	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	/**
	 * Filters the "is_item_admin" global value.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $is_item_admin Whether or not we're "is_item_admin".
	 * @param string $component     Component name. Default: the current component.
	 */
	bboss()->is_item_admin = apply_filters( 'bp_update_is_item_admin', $is_item_admin, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_is_item_admin' ) && ! function_exists( 'bp_update_is_item_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_is_item_admin()}.
	 *
	 * @deprecated Use bboss_update_is_item_admin() instead.
	 */
	function bp_update_is_item_admin( $is_item_admin = false, $component = '' ) {
		return bboss_update_is_item_admin( $is_item_admin, $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set the "is_item_mod" global.
 *
 * @since BuddyPress 1.5.0
 *
 * @param bool   $is_item_mod Optional. Default: false.
 * @param string $component   Optional. Component name. Default: the current
 *                            component.
 */
function bboss_update_is_item_mod( $is_item_mod = false, $component = '' ) {

	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	/**
	 * Filters the "is_item_mod" global value.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $is_item_mod Whether or not we're "is_item_mod".
	 * @param string $component   Component name. Default: the current component.
	 */
	bboss()->is_item_mod = apply_filters( 'bp_update_is_item_mod', $is_item_mod, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_is_item_mod' ) && ! function_exists( 'bp_update_is_item_mod' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_is_item_mod()}.
	 *
	 * @deprecated Use bboss_update_is_item_mod() instead.
	 */
	function bp_update_is_item_mod( $is_item_mod = false, $component = '' ) {
		return bboss_update_is_item_mod( $is_item_mod, $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Trigger a 404.
 *
 * @since BuddyPress 1.5.0
 *
 * @global WP_Query $wp_query WordPress query object.
 *
 * @param string $redirect If 'remove_canonical_direct', remove WordPress' "helpful"
 *                         redirect_canonical action. Default: 'remove_canonical_redirect'.
 */
function bboss_do_404( $redirect = 'remove_canonical_direct' ) {
	global $wp_query;

	/**
	 * Fires inside the triggering of a 404.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $redirect Redirect type used to determine if redirect_canonical
	 *                         function should be be removed.
	 */
	do_action( 'bp_do_404', $redirect );

	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();

	if ( 'remove_canonical_direct' === $redirect ) {
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_do_404' ) && ! function_exists( 'bp_do_404' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_do_404()}.
	 *
	 * @deprecated Use bboss_do_404() instead.
	 */
	function bp_do_404( $redirect = 'remove_canonical_direct' ) {
		return bboss_do_404( $redirect );
	}
}
// @bbwt-com-end compat-layer


/** Nonces ********************************************************************/

/**
 * Makes sure the user requested an action from another page on this site.
 *
 * To avoid security exploits within the theme.
 *
 * @since BuddyPress 1.6.0
 *
 * @param string $action    Action nonce.
 * @param string $query_arg Where to look for nonce in $_REQUEST.
 * @return bool True if the nonce is verified, otherwise false.
 */
function bboss_verify_nonce_request( $action = '', $query_arg = '_wpnonce' ) {

	/* Home URL **************************************************************/

	// Parse home_url() into pieces to remove query-strings, strange characters,
	// and other funny things that plugins might to do to it.
	$parsed_home = wp_parse_url( home_url( '/', ( is_ssl() ? 'https' : 'http' ) ) );

	// Maybe include the port, if it's included in home_url().
	if ( isset( $parsed_home['port'] ) ) {
		$parsed_host = $parsed_home['host'] . ':' . $parsed_home['port'];
	} else {
		$parsed_host = $parsed_home['host'];
	}

	// Set the home URL for use in comparisons.
	$home_url = trim( strtolower( $parsed_home['scheme'] . '://' . $parsed_host . $parsed_home['path'] ), '/' );

	/* Requested URL *********************************************************/

	$http_host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	// Maybe include the port, if it's included in home_url().
	if ( isset( $parsed_home['port'] ) && false === strpos( $http_host, ':' ) ) {
		$server_port  = isset( $_SERVER['SERVER_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PORT'] ) ) : '';
		$request_host = $http_host . ':' . $server_port;
	} else {
		$request_host = $http_host;
	}

	// Build the currently requested URL.
	$scheme        = is_ssl() ? 'https://' : 'http://';
	$requested_url = strtolower( $scheme . $request_host . $request_uri );

	/* Look for match ********************************************************/

	/**
	 * Filters the requested URL being nonce-verified.
	 *
	 * Useful for configurations like reverse proxying.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $requested_url The requested URL.
	 */
	$matched_url = apply_filters( 'bp_verify_nonce_request_url', $requested_url );

	// Check the nonce.
	$result = isset( $_REQUEST[ $query_arg ] ) ? wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ), $action ) : false;

	// Nonce check failed.
	if ( empty( $result ) || empty( $action ) || ( strpos( $matched_url, $home_url ) !== 0 ) ) {
		$result = false;
	}

	/**
	 * Fires at the end of the nonce verification check.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $action Action nonce.
	 * @param bool   $result Boolean result of nonce verification.
	 */
	do_action( 'bp_verify_nonce_request', $action, $result );

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_verify_nonce_request' ) && ! function_exists( 'bp_verify_nonce_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_verify_nonce_request()}.
	 *
	 * @deprecated Use bboss_verify_nonce_request() instead.
	 */
	function bp_verify_nonce_request( $action = '', $query_arg = '_wpnonce' ) {
		return bboss_verify_nonce_request( $action, $query_arg );
	}
}
// @bbwt-com-end compat-layer


/** Requests ******************************************************************/

/**
 * Return true|false if this is a POST request.
 *
 * @since BuddyPress 1.9.0
 *
 * @return bool
 */
function bboss_is_post_request() {
	return (bool) ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_post_request' ) && ! function_exists( 'bp_is_post_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_post_request()}.
	 *
	 * @deprecated Use bboss_is_post_request() instead.
	 */
	function bp_is_post_request() {
		return bboss_is_post_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return true|false if this is a GET request.
 *
 * @since BuddyPress 1.9.0
 *
 * @return bool
 */
function bboss_is_get_request() {
	return (bool) ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_get_request' ) && ! function_exists( 'bp_is_get_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_get_request()}.
	 *
	 * @deprecated Use bboss_is_get_request() instead.
	 */
	function bp_is_get_request() {
		return bboss_is_get_request();
	}
}
// @bbwt-com-end compat-layer



/** Miscellaneous hooks *******************************************************/

/**
 * A JavaScript-free implementation of the search functions in BuddyPress.
 *
 * @since BuddyPress 1.0.1
 *
 * @param string $slug The slug to redirect to for searching.
 */
function bboss_core_action_search_site( $slug = '' ) {

	if ( ! bboss_is_current_component( bboss_get_search_slug() ) ) {
		return;
	}

	if ( empty( $_POST['search-terms'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; redirects to the search results URL.
		bboss_core_redirect( bboss_get_root_domain() );
		return;
	}

	$search_terms = sanitize_text_field( wp_unslash( $_POST['search-terms'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; redirects to the search results URL; the term is unslashed, sanitised with sanitize_text_field() and urlencode()d.
	$search_which = ! empty( $_POST['search-which'] ) ? sanitize_text_field( wp_unslash( $_POST['search-which'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; redirects to the search results URL.
	$query_string = '/?s=';

	if ( empty( $slug ) ) {
		switch ( $search_which ) {
			case 'posts':
				$slug = '';
				$var  = '/?s=';

				// If posts aren't displayed on the front page, find the post page's slug.
				if ( 'page' == get_option( 'show_on_front' ) ) {
					$page = get_post( get_option( 'page_for_posts' ) );

					if ( ! is_wp_error( $page ) && ! empty( $page->post_name ) ) {
						$slug = $page->post_name;
						$var  = '?s=';
					}
				}
				break;

			case 'blogs':
				$slug = bboss_is_active( 'blogs' ) ? bboss_get_blogs_root_slug() : '';
				break;

			case 'groups':
				$slug = bboss_is_active( 'groups' ) ? bboss_get_groups_root_slug() : '';
				break;

			case 'members':
			default:
				$slug = bboss_get_members_root_slug();
				break;
		}

		if ( empty( $slug ) && 'posts' != $search_which ) {
			bboss_core_redirect( bboss_get_root_domain() );
			return;
		}
	}

	/**
	 * Filters the constructed url for use with site searching.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value        URL for use with site searching.
	 * @param array  $search_terms Array of search terms.
	 */
	bboss_core_redirect( apply_filters( 'bp_core_search_site', home_url( $slug . $query_string . urlencode( $search_terms ) ), $search_terms ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_action_search_site' ) && ! function_exists( 'bp_core_action_search_site' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_action_search_site()}.
	 *
	 * @deprecated Use bboss_core_action_search_site() instead.
	 */
	function bp_core_action_search_site( $slug = '' ) {
		return bboss_core_action_search_site( $slug );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_core_action_search_site', 7 );

/**
 * Remove "prev" and "next" relational links from <head> on BuddyPress pages.
 *
 * WordPress automatically generates these relational links to the current
 * page.  However, BuddyPress doesn't adhere to these links.  In this
 * function, we remove these links when on a BuddyPress page.  This also
 * prevents additional, unnecessary queries from running.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_remove_adjacent_posts_rel_link() {
	if ( ! bboss_is_buddypress() ) {
		return;
	}

	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_adjacent_posts_rel_link' ) && ! function_exists( 'bp_remove_adjacent_posts_rel_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_adjacent_posts_rel_link()}.
	 *
	 * @deprecated Use bboss_remove_adjacent_posts_rel_link() instead.
	 */
	function bp_remove_adjacent_posts_rel_link() {
		return bboss_remove_adjacent_posts_rel_link();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_remove_adjacent_posts_rel_link' );

/**
 * Strip the span count of a menu item or of a title part.
 *
 * @since BuddyPress 2.2.2
 *
 * @param string $title_part Title part to clean up.
 * @return string
 */
function bboss__bp_strip_spans_from_title( $title_part = '' ) {
	$title = $title_part;
	$span  = strpos( $title, '<span' );
	if ( false !== $span ) {
		$title = substr( $title, 0, $span - 1 );
	}
	return trim( $title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_strip_spans_from_title' ) && ! function_exists( '_bp_strip_spans_from_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_strip_spans_from_title()}.
	 *
	 * @deprecated Use bboss__bp_strip_spans_from_title() instead.
	 */
	function _bp_strip_spans_from_title( $title_part = '' ) {
		return bboss__bp_strip_spans_from_title( $title_part );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the correct filename suffix for minified assets.
 *
 * @since BuddyPress 2.5.0
 *
 * @return string
 */
function bboss_core_get_minified_asset_suffix() {
	$ext = '.min';
	// @bbwt-com-start zip-size
	// The WordPress.org build ships minified assets only (rule zip-size); the sources are on GitHub.
	if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		$ext = '';
	}
	// @bbwt-com-end zip-size
	return $ext;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_minified_asset_suffix' ) && ! function_exists( 'bp_core_get_minified_asset_suffix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_minified_asset_suffix()}.
	 *
	 * @deprecated Use bboss_core_get_minified_asset_suffix() instead.
	 */
	function bp_core_get_minified_asset_suffix() {
		return bboss_core_get_minified_asset_suffix();
	}
}
// @bbwt-com-end compat-layer


/**
 * Path of a component's loader file in this build, or '' when the build has no such component.
 *
 * A build may carry the component under its original names (`bp-{id}/bp-{id}-loader.php`) or
 * under the prefixed names a generated edition uses (`bboss-{id}/bboss-{id}-loader.php`); a
 * provider plugin that keeps the original names is found either way.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $component Component id, e.g. 'activity'.
 * @return string Absolute path, or '' when none of the candidates exists.
 */
function bboss_core_component_loader_file( $component ) {
	$base = bboss()->plugin_dir;
	foreach ( array( 'bboss-', 'bp-' ) as $dir_prefix ) {
		foreach ( array( 'bboss-', 'bp-' ) as $file_prefix ) {
			$path = $base . $dir_prefix . $component . '/' . $file_prefix . $component . '-loader.php';
			if ( file_exists( $path ) ) {
				return $path;
			}
		}
	}
	return '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_component_loader_file' ) && ! function_exists( 'bb_core_component_loader_file' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_component_loader_file()}.
	 *
	 * @deprecated Use bboss_core_component_loader_file() instead.
	 */
	function bb_core_component_loader_file( $component ) {
		return bboss_core_component_loader_file( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a component's directory is present in this build.
 *
 * Optional components can be absent from a distribution. This checks for
 * the component's loader file on disk, and lets a provider plugin claim the
 * component through the `bb_component_directory_available` filter.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $component Component ID (e.g. 'video', 'document').
 * @return bool True when the component's code is available to load.
 */
function bboss_is_component_directory_available( $component ) {
	static $available = array();

	if ( isset( $available[ $component ] ) ) {
		return $available[ $component ];
	}

	$exists = '' !== bboss_core_component_loader_file( $component );

	/**
	 * Filters whether a component's code is available to load.
	 *
	 * By default this reflects whether the component's loader file exists
	 * inside the Platform build. An external plugin that provides a
	 * component returns
	 * true for its component so the availability scrub keeps it active
	 * and the admin UI keeps offering the toggle.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param bool   $exists    Whether the component's loader file exists in this build.
	 * @param string $component Component ID (e.g. 'video', 'document').
	 */
	$is_available = (bool) apply_filters( 'bb_component_directory_available', $exists, $component );

	// @bbwt-com-start addons-media
	/*
	 * Videos and Documents moved their template pack code, settings panels and
	 * group screens from Platform into BuddyBoss Add-ons. An older Add-ons
	 * build still claims the components but lacks that code, so they stay off
	 * (their data is kept) until Add-ons is updated to the required version.
	 */
	if (
		$is_available &&
		! $exists &&
		in_array( $component, array( 'video', 'document' ), true ) &&
		defined( 'BB_ADDONS_PLUGIN_VERSION' ) &&
		bboss_is_addons_below_required_version( (string) BB_ADDONS_PLUGIN_VERSION )
	) {
		$is_available = false;
	}
	// @bbwt-com-end addons-media

	// Providers register their claims on `bp_loaded`, so only memoise once it
	// has finished — an earlier call must not freeze a premature `false`.
	if ( did_action( 'bp_loaded' ) && ! doing_action( 'bp_loaded' ) ) {
		$available[ $component ] = $is_available;
	}

	return $is_available;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_component_directory_available' ) && ! function_exists( 'bb_is_component_directory_available' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_component_directory_available()}.
	 *
	 * @deprecated Use bboss_is_component_directory_available() instead.
	 */
	function bb_is_component_directory_available( $component ) {
		return bboss_is_component_directory_available( $component );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Record that Videos or Documents are not available on this site.
 *
 * Their cleanup and moderation hooks load with the components, so members,
 * posts and messages deleted, and members suspended, while they are off leave
 * their files behind. The record is read when the components are back, so the
 * data can be repaired.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return void
 */
function bboss_media_record_unavailable_components() {
	// The record lives on the root blog, like the active components option.
	if ( is_multisite() && ! bboss_is_root_blog() ) {
		return;
	}

	$pending = bboss_get_option( 'bb_media_reconcile_pending', false );
	$changed = false === $pending;
	$pending = $changed ? array() : (array) $pending;

	foreach ( array( 'video', 'document' ) as $component ) {
		if ( ! bboss_is_active( $component ) && empty( $pending[ $component ] ) ) {
			$pending[ $component ] = time();
			$changed               = true;
		}
	}

	if ( $changed ) {
		bboss_update_option( 'bb_media_reconcile_pending', $pending );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_record_unavailable_components' ) && ! function_exists( 'bb_media_record_unavailable_components' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_record_unavailable_components()}.
	 *
	 * @deprecated Use bboss_media_record_unavailable_components() instead.
	 */
	function bb_media_record_unavailable_components() {
		return bboss_media_record_unavailable_components();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bb_media_record_unavailable_components', 20 );
// @bbwt-com-end addons-media

/**
 * Return a list of component information.
 *
 * @since BuddyPress 2.6.0
 *
 * @param string $type Optional; component type to fetch. Default value is 'all', or 'optional', 'required', 'default'.
 * @return array Requested components' data.
 */
function bboss_core_get_components( $type = 'all' ) {

	$required_components = array(
		'members'  => array(
			'title'       => __( 'Member Profiles', 'buddyboss' ),
			'settings'    => bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members' ),
			'description' => __( 'Everything in a community website revolves around its members. All website users are given member profiles.', 'buddyboss' ),
		),
		'xprofile' => array(
			'title'       => __( 'Profile Fields', 'buddyboss' ),
			'settings'    => bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members&panel=profile_fields' ),
			'description' => __( 'Customize your community with fully editable profile fields that allow members to share details about themselves.', 'buddyboss' ),
			'default'     => true,
		),
	);

	$optional_components = array(
		'settings'      => array(
			'title'       => __( 'Account Settings', 'buddyboss' ),
			'description' => __( 'Allow members to modify their account and notification settings from within their profile.', 'buddyboss' ),
			'default'     => true,
		),
		'notifications' => array(
			'title'       => __( 'Notifications', 'buddyboss' ),
			'description' => __( 'Notify members of relevant activity with a toolbar bubble and/or via email and allow them to customize their notification settings.', 'buddyboss' ),
			'default'     => true,
		),
		'groups'        => array(
			'title'       => __( 'Social Groups', 'buddyboss' ),
			'settings'    => bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-groups',
					),
					'admin.php'
				)
			),
			'description' => __( 'Allow members to organize themselves into public, private or hidden social groups with separate activity feeds and member listings.', 'buddyboss' ),
			'default'     => false,
		),
		'forums'        => array(
			'title'       => __( 'Forum Discussions', 'buddyboss' ),
			'settings'    => bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-forums',
					),
					'admin.php'
				)
			),
			'description' => __( 'Allow members to have discussions using Q&A style message boards. Forums can be standalone or connected to social groups.', 'buddyboss' ),
			'default'     => false,
		),
		'activity'      => array(
			'title'       => __( 'Activity Feeds', 'buddyboss' ),
			'settings'    => bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-activity',
					),
					'admin.php'
				)
			),
			'description' => __( 'Global, personal, and group activity feeds with threaded commenting, direct posting, and @mentions, with email notification support.', 'buddyboss' ),
			'default'     => false,
		),
		'media'         => array(
			'title'       => __( 'Media Uploading', 'buddyboss' ),
			'settings'    => bboss_get_feature_settings_url( 'media' ),
			'description' => __( 'Allow members to upload photos and to organize them into albums.', 'buddyboss' ),
			'default'     => false,
		),
		// @bbwt-com-start addons-media
		'document'      => array(
			'title'       => __( 'Document Uploading', 'buddyboss' ),
			'settings'    => bboss_get_feature_settings_url( 'media', 'documents' ),
			'description' => __( 'Allow members to upload documents, and to organize documents into folders.', 'buddyboss' ),
			'default'     => false,
		),
		'video'         => array(
			'title'       => __( 'Video Uploading', 'buddyboss' ),
			'settings'    => bboss_get_feature_settings_url( 'media', 'videos' ),
			'description' => __( 'Allow members to upload videos, and to organize videos into albums.', 'buddyboss' ),
			'default'     => false,
		),
		// @bbwt-com-end addons-media
		'messages'      => array(
			'title'       => __( 'Private Messaging', 'buddyboss' ),
			'description' => __( 'Allow members to send private messages. Messages can be sent to one member or a group of members.', 'buddyboss' ),
			'default'     => false,
		),
		'friends'       => array(
			'title'       => __( 'Member Connections', 'buddyboss' ),
			'settings'    => bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members&panel=member_connection' ),
			'description' => __( 'Allow members to make connections with one another and focus on those they care about most.', 'buddyboss' ),
			'default'     => false,
		),
		'invites'       => array(
			'title'       => __( 'Email Invites', 'buddyboss' ),
			'settings'    => bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-invites',
					),
					'admin.php'
				)
			),
			'description' => __( 'Allow members to send email invitations to non-members to join the network.', 'buddyboss' ),
			'default'     => false,
		),
		'moderation'    => array(
			'title'                => __( 'Moderation', 'buddyboss' ),
			'description'          => __( 'Allow members to block each other, and report inappropriate content to be reviewed by the site admin.', 'buddyboss' ),
			'settings'             => bboss_get_admin_url( 'admin.php?page=bb-settings&tab=moderation&panel=member_moderation' ),
			'default'              => false,
			'deactivation_confirm' => true,
			'deactivation_message' => '<p>' . __( 'Please confirm you want to deactivate the Moderation component.', 'buddyboss' ) . '</p>' .
										'<h4>' . __( 'On Deactivation:', 'buddyboss' ) . '</h4>' .
										'<ul>' .
											'<li>' . __( 'All suspended members will regain permission to login and their content will be unhidden', 'buddyboss' ) . '</li>' .
											'<li>' . __( 'Members on the network will no longer be able to block other members. Any members they have blocked will be unblocked.', 'buddyboss' ) . '</li>' .
											'<li>' . __( 'All hidden content will be unhidden', 'buddyboss' ) . '</li>' .
										'</ul>' .
										'<p>' . __( 'Please note: Data will not be deleted when you deactivate the Moderation component. On reactivation, members who have previously been suspended or blocked will once again have their access removed or limited. Content that was previously unhidden will be hidden again.', 'buddyboss' ) . '</p>',
		),
		// @todo: used for bp-performance will enable in feature.
		/*
		'performance'       => array(
			'title'       => __( 'API Caching', 'buddyboss' ),
			'settings'    => bp_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-performance',
					),
					'admin.php'
				)
			),
			'description' => __( 'Allow REST API data to be cached to improve performance.', 'buddyboss' ),
			'default'     => false,
		),
		*/
		'search'        => array(
			'title'       => __( 'Network Search', 'buddyboss' ),
			'settings'    => bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-search',
					),
					'admin.php'
				)
			),
			'description' => __( 'Allow members to search the entire network, along with custom post types of your choice, all in one unified search bar.', 'buddyboss' ),
			'default'     => false,
		),
		'blogs'         => array(
			'title'       => __( 'Blog Feeds', 'buddyboss' ),
			'description' => __( 'Have new blog posts and comments appear in site activity feeds. Make sure to enable Activity Feeds first.', 'buddyboss' ),
			'default'     => false,
		),
	);

	// @bbwt-com-start addons-media
	$optional_components['media']['description'] = __( 'Allow members to upload photos, documents, videos, emojis and animated GIFs, and to organize photos and videos into albums and documents into folders.', 'buddyboss' );
	// @bbwt-com-end addons-media

	// @bbwt-com-start pro-gates
	if ( class_exists( 'BB_Platform_Pro' ) && function_exists( 'is_plugin_active' ) && is_plugin_active( 'buddyboss-platform-pro/buddyboss-platform-pro.php' ) ) {
		$plugin_data    = get_plugin_data( trailingslashit( WP_PLUGIN_DIR ) . 'buddyboss-platform-pro/buddyboss-platform-pro.php', false, false );
		$plugin_version = ! empty( $plugin_data['Version'] ) ? $plugin_data['Version'] : 0;
		if ( $plugin_version && version_compare( $plugin_version, '1.0.9', '>' ) ) {
			$optional_components['messages']['settings'] = bboss_get_admin_url(
				add_query_arg(
					array(
						'page' => 'bp-settings',
						'tab'  => 'bp-messages',
					),
					'admin.php'
				)
			);
		}
	}
	// @bbwt-com-end pro-gates

	// Add blogs tracking if multisite.
	if ( is_multisite() ) {
		$optional_components['blogs']['description'] = __( 'Record activity for new sites, posts, and comments across your network.', 'buddyboss' );
	}

	// Hide optional components whose directories are not present in this build
	// (e.g. the video and document components stripped from the free package).
	foreach ( array_keys( $optional_components ) as $component_key ) {
		if ( ! bboss_is_component_directory_available( $component_key ) ) {
			unset( $optional_components[ $component_key ] );
		}
	}

	$default_components = array();
	foreach ( array_merge( $required_components, $optional_components ) as $key => $component ) {
		if ( isset( $component['default'] ) && true === $component['default'] ) {
			$default_components[ $key ] = $component;
		}
	}

	switch ( $type ) {
		case 'required':
			$components = $required_components;
			break;
		case 'optional':
			$components = $optional_components;
			break;
		case 'default':
			$components = $default_components;
			break;
		case 'all':
		default:
			$components = array_merge( $required_components, $optional_components );
			break;
	}

	/**
	 * Filters the list of component information.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param array  $components Array of component information.
	 * @param string $type       Type of component list requested.
	 *                           Possible values are 'all', 'optional', 'required'.
	 */
	return apply_filters( 'bp_core_get_components', $components, $type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_components' ) && ! function_exists( 'bp_core_get_components' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_components()}.
	 *
	 * @deprecated Use bboss_core_get_components() instead.
	 */
	function bp_core_get_components( $type = 'all' ) {
		return bboss_core_get_components( $type );
	}
}
// @bbwt-com-end compat-layer


/** Nav Menu ******************************************************************/

/**
 * Create fake "post" objects for BP's logged-in nav menu for use in the WordPress "Menus" settings page.
 *
 * WordPress nav menus work by representing post or tax term data as a custom
 * post type, which is then used to populate the checkboxes that appear on
 * Dashboard > Appearance > Menu as well as the menu as rendered on the front
 * end. Most of the items in the BuddyPress set of nav items are neither posts
 * nor tax terms, so we fake a post-like object so as to be compatible with the
 * menu.
 *
 * This technique also allows us to generate links dynamically, so that, for
 * example, "My Profile" will always point to the URL of the profile of the
 * logged-in user.
 *
 * @since BuddyPress 1.9.0
 *
 * @return mixed A URL or an array of dummy pages.
 */
function bboss_nav_menu_get_loggedin_pages() {

	// Try to catch the cached version first.
	if ( ! empty( bboss()->wp_nav_menu_items->loggedin ) ) {
		return bboss()->wp_nav_menu_items->loggedin;
	}

	// `->members->nav` is populated by `BP_Members_Component::setup_nav()`,
	// which only runs when the members component is active. Although the
	// `members` key is in the always-on autoload list (src/class-bboss-platform.php),
	// the per-component `nav` property is unset when the component is
	// deactivated via Settings 2.0 — and `null->get_primary()` would fatal
	// on PHP 8+. Bail when the primary nav is not built.
	if (
		! bboss_is_active( 'members' ) ||
		! isset( bboss()->members->nav ) ||
		! is_object( bboss()->members->nav )
	) {
		return false;
	}

	// Pull up a list of items registered in BP's primary nav for the member.
	$bp_menu_items = bboss()->members->nav->get_primary();

	// Some BP nav menu items will not be represented in bp_nav, because
	// they are not real BP components. We add them manually here.
	$bp_menu_items[] = array(
		'name' => __( 'Log Out', 'buddyboss' ),
		'slug' => 'logout',
		'link' => wp_logout_url(),
	);

	// If there's nothing to show, we're done.
	if ( count( $bp_menu_items ) < 1 ) {
		return false;
	}

	$page_args = array();

	foreach ( $bp_menu_items as $bp_item ) {

		$nav_counter = hexdec( uniqid() );

		// Remove <span>number</span>.
		$item_name = bboss__bp_strip_spans_from_title( $bp_item['name'] );

		$page_args[ $bp_item['slug'] ] = (object) array(
			'ID'             => $nav_counter,
			'post_title'     => $item_name,
			'post_author'    => 0,
			'post_date'      => 0,
			'post_excerpt'   => $bp_item['slug'],
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'comment_status' => 'closed',
			'guid'           => $bp_item['link'],
			'post_parent'    => 0,
		);

		$nav_sub = bboss()->members->nav->get_secondary(
			array(
				'parent_slug' => $bp_item['slug'],
			)
		);

		if ( 'messages' === $bp_item['slug'] && bboss_is_active( 'messages' ) ) {
			$page_args['compose-messages'] =
			(object) array(
				'ID'             => hexdec( uniqid() ),
				'post_title'     => __( 'New Messages', 'buddyboss' ),
				'object_id'      => hexdec( uniqid() ),
				'post_author'    => 0,
				'post_date'      => 0,
				'post_excerpt'   => 'compose-messages',
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'guid'           => trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() ) . 'compose',
				'post_parent'    => $nav_counter,
			);

			// Add archived menu to display archived threads.
			$page_args['archived-messages'] = (object) array(
				'ID'             => hexdec( uniqid() ),
				'post_title'     => __( 'Archived', 'buddyboss' ),
				'object_id'      => hexdec( uniqid() ),
				'post_author'    => 0,
				'post_date'      => 0,
				'post_excerpt'   => 'archived-messages',
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'guid'           => trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() ) . 'archived',
				'post_parent'    => $nav_counter,
			);

			if ( bboss_current_user_can( 'bp_moderate' ) ) {
				$page_args['site-notice'] = (object) array(
					'ID'             => hexdec( uniqid() ),
					'post_title'     => __( 'Site Notices', 'buddyboss' ),
					'object_id'      => hexdec( uniqid() ),
					'post_author'    => 0,
					'post_date'      => 0,
					'post_excerpt'   => 'site-notice',
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'comment_status' => 'closed',
					'guid'           => admin_url( '/admin.php?page=bp-notices' ),
					'post_parent'    => $nav_counter,
				);
			}
		}

		if ( 'groups' === $bp_item['slug'] && bboss_is_active( 'groups' ) && bboss_user_can_create_groups() ) {
			$page_args['groups-create'] = (object) array(
				'ID'             => hexdec( uniqid() ),
				'post_title'     => __( 'Create Group', 'buddyboss' ),
				'object_id'      => hexdec( uniqid() ),
				'post_author'    => 0,
				'post_date'      => 0,
				'post_excerpt'   => 'groups-create',
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'guid'           => trailingslashit( bboss_get_groups_directory_permalink() . 'create' ),
				'post_parent'    => $nav_counter,
			);
		}

		if ( ! empty( $nav_sub ) ) {
			foreach ( $nav_sub as $s_nav ) {

				$sub_name          = preg_replace( '/^(.*)(<(.*)<\/(.*)>)/', '$1', $s_nav['name'] );
				$sub_name          = trim( $sub_name );
				$nav_counter_child = hexdec( uniqid() );

				$key = $s_nav['slug'];

				if ( in_array( $key, array( 'capabilities', 'delete-account' ), true ) ) {
					continue;
				}

				if ( 'settings' === $bp_item['slug'] && 'notifications' === $key ) {
					$key = 'settings-notifications';

					$parent_slug   = $s_nav->parent_slug . '_' . $s_nav->slug;
					$child_nav_sub = bboss()->members->nav->get_secondary( array( 'parent_slug' => $parent_slug ) );

					if ( ! empty( $child_nav_sub ) ) {
						$s_nav_counter_child = hexdec( uniqid() );

						foreach ( $child_nav_sub as $c_nav ) {
							$c_sub_name = preg_replace( '/^(.*)(<(.*)<\/(.*)>)/', '$1', $c_nav['name'] );
							$c_sub_name = trim( $c_sub_name );
							$c_arr_key  = $c_nav['slug'] . '-sub';

							if ( false === bboss_enabled_legacy_email_preference() && bboss_is_active( 'notifications' ) ) {
								/* translators: Navigation name */
								$c_sub_name = sprintf( __( 'Notification %s', 'buddyboss' ), $c_sub_name );
							} else {
								/* translators: Navigation name */
								$c_sub_name = sprintf( __( 'Email %s', 'buddyboss' ), $c_sub_name );
							}

							$page_args[ $c_arr_key ] =
								(object) array(
									'ID'             => $s_nav_counter_child,
									'post_title'     => $c_sub_name,
									'object_id'      => $s_nav_counter_child,
									'post_author'    => 0,
									'post_date'      => 0,
									'post_excerpt'   => $c_arr_key,
									'post_type'      => 'page',
									'post_status'    => 'publish',
									'comment_status' => 'closed',
									'guid'           => $c_nav['link'],
									'post_parent'    => $nav_counter_child,
								);
						}
					}
				}

				if ( 'profile' === $key ) {
					$key = 'view';
				} elseif ( 'groups' === $bp_item['slug'] && 'invites' === $key ) {
					$key = 'group-invites';
				}

				if ( 'my-friends' === $s_nav['slug'] ) {
					$sub_name = __( 'My Connections', 'buddyboss' );
				}

				// @bbwt-com-start addons-media
				if ( 'my-document' === $s_nav['slug'] ) {
					$sub_name = __( 'My Documents', 'buddyboss' );
				}
				// @bbwt-com-end addons-media

				if ( 'my-media' === $s_nav['slug'] ) {
					$sub_name = __( 'My Photos', 'buddyboss' );
				}

				// @bbwt-com-start addons-media
				if ( 'my-video' === $s_nav['slug'] ) {
					$sub_name = __( 'My Videos', 'buddyboss' );
				}
				// @bbwt-com-end addons-media

				if ( 'my-courses' === $s_nav['slug'] ) {
					/**
					 * Resolve the label used for the "my-courses" nav sub-item.
					 *
					 * Integrations that own the courses nav (e.g. the
					 * buddyboss-learndash addon, Tutor LMS, MemberPress Courses)
					 * filter this to return their LMS-specific "Course(s)"
					 * label. Pre-BuddyBoss 3.0.0, Platform called
					 * `LearnDash_Custom_Label::get_label( 'courses' )` inline —
					 * that inline call moved into the addon subscriber.
					 *
					 * Subscribers should return an already-singular string
					 * (e.g. "Course"); this call site wraps the result with
					 * the "My %s" translation itself.
					 *
					 * @since BuddyBoss 3.0.0
					 *
					 * @param string $course_label Current label. Defaults to "Course".
					 */
					$course_label = apply_filters(
						'bb_nav_sub_item_course_label',
						__( 'Course', 'buddyboss' )
					);

					/* translators: My Course, e.g. "My Course". */
					$sub_name = sprintf( __( 'My %s', 'buddyboss' ), $course_label );
				}

				if ( 'settings' === $bp_item['slug'] && 'invites' === $s_nav['slug'] ) {
					$key = 'group-invites-settings';
				}

				$link                  = $s_nav['link'];
				$arr_key               = $key . '-sub';
				$page_args[ $arr_key ] =
					(object) array(
						'ID'             => $nav_counter_child,
						'post_title'     => $sub_name,
						'object_id'      => $nav_counter_child,
						'post_author'    => 0,
						'post_date'      => 0,
						'post_excerpt'   => $arr_key,
						'post_type'      => 'page',
						'post_status'    => 'publish',
						'comment_status' => 'closed',
						'guid'           => $link,
						'post_parent'    => $nav_counter,
					);
			}
		}

		if ( 'settings' === $bp_item['slug'] && ! bboss_disable_account_deletion() ) {
			$page_args['delete-account'] = (object) array(
				'ID'             => hexdec( uniqid() ),
				'post_title'     => __( 'Delete Account', 'buddyboss' ),
				'object_id'      => hexdec( uniqid() ),
				'post_author'    => 0,
				'post_date'      => 0,
				'post_excerpt'   => 'delete-account',
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'guid'           => trailingslashit( bboss_loggedin_user_domain() . bboss_get_settings_slug() . '/delete-account' ),
				'post_parent'    => $nav_counter,
			);
		}
	}

	if ( empty( bboss()->wp_nav_menu_items ) ) {
		bboss()->wp_nav_menu_items = new stdClass();
	}

	bboss()->wp_nav_menu_items->loggedin = $page_args;

	return $page_args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nav_menu_get_loggedin_pages' ) && ! function_exists( 'bp_nav_menu_get_loggedin_pages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nav_menu_get_loggedin_pages()}.
	 *
	 * @deprecated Use bboss_nav_menu_get_loggedin_pages() instead.
	 */
	function bp_nav_menu_get_loggedin_pages() {
		return bboss_nav_menu_get_loggedin_pages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create fake "post" objects for BP's logged-out nav menu for use in the WordPress "Menus" settings page.
 *
 * WordPress nav menus work by representing post or tax term data as a custom
 * post type, which is then used to populate the checkboxes that appear on
 * Dashboard > Appearance > Menu as well as the menu as rendered on the front
 * end. Most of the items in the BuddyPress set of nav items are neither posts
 * nor tax terms, so we fake a post-like object so as to be compatible with the
 * menu.
 *
 * @since BuddyPress 1.9.0
 *
 * @return mixed A URL or an array of dummy pages.
 */
function bboss_nav_menu_get_loggedout_pages() {

	// Try to catch the cached version first.
	if ( ! empty( bboss()->wp_nav_menu_items->loggedout ) ) {
		return bboss()->wp_nav_menu_items->loggedout;
	}

	$bp_menu_items = array();

	// Some BP nav menu items will not be represented in bp_nav, because
	// they are not real BP components. We add them manually here.
	$bp_menu_items[] = array(
		'name' => __( 'Log In', 'buddyboss' ),
		'slug' => 'login',
		'link' => wp_login_url(),
	);

	// The Register page will not always be available (ie, when
	// registration is disabled).
	$bp_directory_page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $bp_directory_page_ids['register'] ) ) {
		$register_page = get_post( $bp_directory_page_ids['register'] );

		// `get_post()` returns null when the stored page ID is stale
		// (page trashed or deleted from the DB while still referenced
		// in the `bp-pages` option). Skip the menu item rather than
		// fatal on `null->post_title`.
		if ( $register_page instanceof WP_Post ) {
			$bp_menu_items[] = array(
				'name' => $register_page->post_title,
				'slug' => 'register',
				'link' => get_permalink( $register_page->ID ),
			);
		}
	}

	// If there's nothing to show, we're done.
	if ( count( $bp_menu_items ) < 1 ) {
		return false;
	}

	$page_args = array();

	foreach ( $bp_menu_items as $bp_item ) {
		$page_args[ $bp_item['slug'] ] = (object) array(
			'ID'             => -1,
			'post_title'     => $bp_item['name'],
			'post_author'    => 0,
			'post_date'      => 0,
			'post_excerpt'   => $bp_item['slug'],
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'comment_status' => 'closed',
			'guid'           => $bp_item['link'],
		);
	}

	if ( empty( bboss()->wp_nav_menu_items ) ) {
		bboss()->wp_nav_menu_items = new stdClass();
	}

	bboss()->wp_nav_menu_items->loggedout = $page_args;

	return $page_args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nav_menu_get_loggedout_pages' ) && ! function_exists( 'bp_nav_menu_get_loggedout_pages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nav_menu_get_loggedout_pages()}.
	 *
	 * @deprecated Use bboss_nav_menu_get_loggedout_pages() instead.
	 */
	function bp_nav_menu_get_loggedout_pages() {
		return bboss_nav_menu_get_loggedout_pages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the URL for a BuddyPress WP nav menu item, based on slug.
 *
 * BuddyPress-specific WP nav menu items have dynamically generated URLs,
 * based on the identity of the current user. This function lets you fetch the
 * proper URL for a given nav item slug (such as 'login' or 'messages').
 *
 * @since BuddyPress 1.9.0
 *
 * @param string $slug The slug of the nav item: login, register, or one of the
 *                     slugs from the members navigation.
 * @return string $nav_item_url The URL generated for the current user.
 */
function bboss_nav_menu_get_item_url( $slug ) {
	$nav_item_url   = '';
	$nav_menu_items = bboss_nav_menu_get_loggedin_pages();

	if ( isset( $nav_menu_items[ $slug ] ) ) {
		$nav_item_url = $nav_menu_items[ $slug ]->guid;
	}

	return $nav_item_url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nav_menu_get_item_url' ) && ! function_exists( 'bp_nav_menu_get_item_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nav_menu_get_item_url()}.
	 *
	 * @deprecated Use bboss_nav_menu_get_item_url() instead.
	 */
	function bp_nav_menu_get_item_url( $slug ) {
		return bboss_nav_menu_get_item_url( $slug );
	}
}
// @bbwt-com-end compat-layer


/** Suggestions***************************************************************/

/**
 * BuddyPress Suggestions API for types of at-mentions.
 *
 * This is used to power BuddyPress' at-mentions suggestions, but it is flexible enough to be used
 * for similar kinds of future requirements, or those implemented by third-party developers.
 *
 * @since BuddyPress 2.1.0
 *
 * @param array $args Array of args for the suggestions.
 * @return array|WP_Error Array of results. If there were any problems, returns a WP_Error object.
 */
function bboss_core_get_suggestions( $args ) {
	$args = bboss_parse_args( $args, array(), 'get_suggestions' );

	if ( ! $args['type'] ) {
		return new WP_Error( 'missing_parameter' );
	}

	// Members @name suggestions.
	if ( 'members' === $args['type'] ) {
		$class = 'BBoss_Members_Suggestions';

		// Members @name suggestions for users in a specific Group.
		if ( isset( $args['group_id'] ) ) {
			$class = 'BBoss_Groups_Member_Suggestions';
		}
	} else {

		/**
		 * Filters the default suggestions service to use.
		 *
		 * Use this hook to tell BP the name of your class
		 * if you've built a custom suggestions service.
		 *
		 * @since BuddyPress 2.1.0
		 *
		 * @param string $value Custom class to use. Default: none.
		 * @param array  $args  Array of arguments for sugggestions.
		 */
		$class = apply_filters( 'bp_suggestions_services', '', $args );
	}

	if ( ! $class || ! class_exists( $class ) ) {
		return new WP_Error( 'missing_parameter' );
	}

	// The xprofile hook swap is only meaningful when the xprofile
	// component is active — both the default xprofile search callback
	// AND our first/last/nickname override live in
	// bboss-xprofile-functions.php, which is not loaded when xprofile is
	// deactivated via Settings 2.0. Calling `add_action()` with a
	// missing handler name is itself safe, but the moment the hook
	// fires inside `$suggestions->get_suggestions()` the override
	// would call `bp_xprofile_firstname_field_id()` and friends — and
	// those would fatal. Skip the swap entirely when xprofile is off.
	$xprofile_active = bboss_is_active( 'xprofile' );

	if ( $xprofile_active ) {
		// Remove action for remove search against xprofile fields.
		remove_action( 'bp_user_query_uid_clauses', 'bp_xprofile_bp_user_query_search', 10, 2 );

		// Add action only for xprofile fields First, last and nickname.
		add_action( 'bp_user_query_uid_clauses', 'bb_xprofile_search_bp_user_query_search_first_last_nickname', 10, 2 );
	}

	$suggestions = new $class( $args );
	$validation  = $suggestions->validate();

	if ( is_wp_error( $validation ) ) {
		$retval = $validation;
	} else {
		$retval = $suggestions->get_suggestions();
	}

	if ( $xprofile_active ) {
		// Add action again for search against xprofile fields.
		add_action( 'bp_user_query_uid_clauses', 'bp_xprofile_bp_user_query_search', 10, 2 );

		// Removed action only for xprofile fields First, last and nickname.
		remove_action( 'bp_user_query_uid_clauses', 'bb_xprofile_search_bp_user_query_search_first_last_nickname', 10, 2 );
	}

	/**
	 * Filters the available type of at-mentions.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array|WP_Error $retval Array of results or WP_Error object.
	 * @param array          $args   Array of arguments for suggestions.
	 */
	return apply_filters( 'bp_core_get_suggestions', $retval, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_suggestions' ) && ! function_exists( 'bp_core_get_suggestions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_suggestions()}.
	 *
	 * @deprecated Use bboss_core_get_suggestions() instead.
	 */
	function bp_core_get_suggestions( $args ) {
		return bboss_core_get_suggestions( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set data from the BP root blog's upload directory.
 *
 * Handy for multisite instances because all uploads are made on the BP root
 * blog and we need to query the BP root blog for the upload directory data.
 *
 * This function ensures that we only need to use {@link switch_to_blog()}
 * once to get what we need.
 *
 * @since BuddyPress 2.3.0
 *
 * @return bool|array
 */
function bboss_upload_dir() {
	$bp = bboss();

	if ( empty( $bp->upload_dir ) ) {
		$need_switch = (bool) ( is_multisite() && ! bboss_is_root_blog() );

		// Maybe juggle to root blog.
		if ( true === $need_switch ) {
			switch_to_blog( bboss_get_root_blog_id() );
		}

		// Get the upload directory (maybe for root blog).
		$wp_upload_dir = wp_upload_dir();

		// Maybe juggle back to current blog.
		if ( true === $need_switch ) {
			restore_current_blog();
		}

		// Bail if an error occurred.
		if ( ! empty( $wp_upload_dir['error'] ) ) {
			return false;
		}

		$bp->upload_dir = $wp_upload_dir;
	}

	return $bp->upload_dir;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_upload_dir' ) && ! function_exists( 'bp_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_upload_dir()}.
	 *
	 * @deprecated Use bboss_upload_dir() instead.
	 */
	function bp_upload_dir() {
		return bboss_upload_dir();
	}
}
// @bbwt-com-end compat-layer



/** Post Types *****************************************************************/

/**
 * Output the name of the email post type.
 *
 * @since BuddyPress 2.5.0
 */
function bboss_email_post_type() {
	echo esc_attr( bboss_get_email_post_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_post_type' ) && ! function_exists( 'bp_email_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_post_type()}.
	 *
	 * @deprecated Use bboss_email_post_type() instead.
	 */
	function bp_email_post_type() {
		return bboss_email_post_type();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the name of the email post type.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @return string The name of the email post type.
	 */
function bboss_get_email_post_type() {

	/**
	 * Filters the name of the email post type.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $value Email post type name.
	 */
	return apply_filters( 'bp_get_email_post_type', bboss()->email_post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_post_type' ) && ! function_exists( 'bp_get_email_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_post_type()}.
	 *
	 * @deprecated Use bboss_get_email_post_type() instead.
	 */
	function bp_get_email_post_type() {
		return bboss_get_email_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return labels used by the email post type.
 *
 * @since BuddyPress 2.5.0
 *
 * @return array
 */
function bboss_get_email_post_type_labels() {

	/**
	 * Filters email post type labels.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array $value Associative array (name => label).
	 */
	return apply_filters(
		'bp_get_email_post_type_labels',
		array(
			'add_new'               => __( 'New Email', 'buddyboss' ),
			'add_new_item'          => __( 'Add New Email', 'buddyboss' ),
			'all_items'             => __( 'All Emails', 'buddyboss' ),
			'edit_item'             => __( 'Edit Email', 'buddyboss' ),
			'filter_items_list'     => __( 'Filter email list', 'buddyboss' ),
			'items_list'            => __( 'Email list', 'buddyboss' ),
			'items_list_navigation' => __( 'Email list navigation', 'buddyboss' ),
			'menu_name'             => __( 'Emails', 'buddyboss' ),
			'name'                  => __( 'Email Templates', 'buddyboss' ),
			'new_item'              => __( 'New Email', 'buddyboss' ),
			'not_found'             => __( 'No emails found', 'buddyboss' ),
			'not_found_in_trash'    => __( 'No emails found in trash', 'buddyboss' ),
			'search_items'          => __( 'Search Emails', 'buddyboss' ),
			'singular_name'         => __( 'Email', 'buddyboss' ),
			'uploaded_to_this_item' => __( 'Uploaded to this email', 'buddyboss' ),
			'view_item'             => __( 'View Email', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_post_type_labels' ) && ! function_exists( 'bp_get_email_post_type_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_post_type_labels()}.
	 *
	 * @deprecated Use bboss_get_email_post_type_labels() instead.
	 */
	function bp_get_email_post_type_labels() {
		return bboss_get_email_post_type_labels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of features that the email post type supports.
 *
 * @since BuddyPress 2.5.0
 *
 * @return array
 */
function bboss_get_email_post_type_supports() {

	/**
	 * Filters the features that the email post type supports.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array $value Supported features.
	 */
	return apply_filters(
		'bp_get_email_post_type_supports',
		array(
			'custom-fields',
			'editor',
			'excerpt',
			'revisions',
			'title',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_post_type_supports' ) && ! function_exists( 'bp_get_email_post_type_supports' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_post_type_supports()}.
	 *
	 * @deprecated Use bboss_get_email_post_type_supports() instead.
	 */
	function bp_get_email_post_type_supports() {
		return bboss_get_email_post_type_supports();
	}
}
// @bbwt-com-end compat-layer



/** Taxonomies *****************************************************************/

/**
 * Output the name of the email type taxonomy.
 *
 * @since BuddyPress 2.5.0
 */
function bboss_email_tax_type() {
	echo esc_attr( bboss_get_email_tax_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_tax_type' ) && ! function_exists( 'bp_email_tax_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_tax_type()}.
	 *
	 * @deprecated Use bboss_email_tax_type() instead.
	 */
	function bp_email_tax_type() {
		return bboss_email_tax_type();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the name of the email type taxonomy.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @return string The unique email taxonomy type ID.
	 */
function bboss_get_email_tax_type() {

	/**
	 * Filters the name of the email type taxonomy.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $value Email type taxonomy name.
	 */
	return apply_filters( 'bp_get_email_tax_type', bboss()->email_taxonomy_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_tax_type' ) && ! function_exists( 'bp_get_email_tax_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_tax_type()}.
	 *
	 * @deprecated Use bboss_get_email_tax_type() instead.
	 */
	function bp_get_email_tax_type() {
		return bboss_get_email_tax_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return labels used by the email type taxonomy.
 *
 * @since BuddyPress 2.5.0
 *
 * @return array
 */
function bboss_get_email_tax_type_labels() {

	/**
	 * Filters email type taxonomy labels.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array $value Associative array (name => label).
	 */
	return apply_filters(
		'bp_get_email_tax_type_labels',
		array(
			'add_new_item'          => __( 'New Email Situation', 'buddyboss' ),
			'all_items'             => __( 'All Email Situations', 'buddyboss' ),
			'edit_item'             => __( 'Edit Email Situations', 'buddyboss' ),
			'items_list'            => __( 'Email list', 'buddyboss' ),
			'items_list_navigation' => __( 'Email list navigation', 'buddyboss' ),
			'menu_name'             => __( 'Situations', 'buddyboss' ),
			'name'                  => __( 'Situation', 'buddyboss' ),
			'new_item_name'         => __( 'New email situation name', 'buddyboss' ),
			'not_found'             => __( 'No email situations found', 'buddyboss' ),
			'no_terms'              => __( 'No email situations', 'buddyboss' ),
			'popular_items'         => __( 'Popular Email Situation', 'buddyboss' ),
			'search_items'          => __( 'Search Emails', 'buddyboss' ),
			'singular_name'         => __( 'Email', 'buddyboss' ),
			'update_item'           => __( 'Update Email Situation', 'buddyboss' ),
			'view_item'             => __( 'View Email Situation', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_tax_type_labels' ) && ! function_exists( 'bp_get_email_tax_type_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_tax_type_labels()}.
	 *
	 * @deprecated Use bboss_get_email_tax_type_labels() instead.
	 */
	function bp_get_email_tax_type_labels() {
		return bboss_get_email_tax_type_labels();
	}
}
// @bbwt-com-end compat-layer



/** Email *****************************************************************/

/**
 * Get an BBoss_Email object for the specified email type.
 *
 * This function pre-populates the object with the subject, content, and template from the appropriate
 * email post type item. It does not replace placeholder tokens in the content with real values.
 *
 * @since BuddyPress 2.5.0
 *
 * @param string $email_type Unique identifier for a particular type of email.
 * @return BBoss_Email|WP_Error BBoss_Email object, or WP_Error if there was a problem.
 */
function bboss_get_email( $email_type ) {
	$switched = false;

	// Switch to the root blog, where the email posts live.
	if ( ! bboss_is_root_blog() ) {
		switch_to_blog( bboss_get_root_blog_id() );
		$switched = true;
	}

	$args = array(
		'no_found_rows'          => true,
		'numberposts'            => 1,
		'post_status'            => 'publish',
		'post_type'              => bboss_get_email_post_type(),
		'suppress_filters'       => false,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,

		'tax_query'              => array(
			array(
				'field'    => 'slug',
				'taxonomy' => bboss_get_email_tax_type(),
				'terms'    => $email_type,
			),
		),
	);

	/**
	 * Filters arguments used to find an email post type object.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array  $args       Arguments for get_posts() used to fetch a post object.
	 * @param string $email_type Unique identifier for a particular type of email.
	 */
	$args = apply_filters( 'bp_get_email_args', $args, $email_type );
	$post = get_posts( $args );
	if ( ! $post ) {
		if ( $switched ) {
			restore_current_blog();
		}

		return new WP_Error( 'missing_email', __FUNCTION__, array( $email_type, $args ) );
	}

	/**
	 * Filters arguments used to create the BBoss_Email object.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param WP_Post $post       Post object containing the contents of the email.
	 * @param string  $email_type Unique identifier for a particular type of email.
	 * @param array   $args       Arguments used with get_posts() to fetch a post object.
	 * @param WP_Post $post       All posts retrieved by get_posts( $args ). May only contain $post.
	 */
	$post  = apply_filters( 'bp_get_email_post', $post[0], $email_type, $args, $post );
	$email = new BBoss_Email( $email_type );

	/*
	 * Set some email properties for convenience.
	 */

	// Post object (sets subject, content, template).
	$email->set_post_object( $post );

	/**
	 * Filters the BBoss_Email object returned by bboss_get_email().
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param BBoss_Email $email      An object representing a single email, ready for mailing.
	 * @param string   $email_type Unique identifier for a particular type of email.
	 * @param array    $args       Arguments used with get_posts() to fetch a post object.
	 * @param WP_Post  $post       All posts retrieved by get_posts( $args ). May only contain $post.
	 */
	$retval = apply_filters( 'bp_get_email', $email, $email_type, $args, $post );

	if ( $switched ) {
		restore_current_blog();
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email' ) && ! function_exists( 'bp_get_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email()}.
	 *
	 * @deprecated Use bboss_get_email() instead.
	 */
	function bp_get_email( $email_type ) {
		return bboss_get_email( $email_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Send email, similar to WordPress' wp_mail().
 *
 * A true return value does not automatically mean that the user received the
 * email successfully. It just only means that the method used was able to
 * process the request without any errors.
 *
 * @since BuddyPress 2.5.0
 * @since BuddyBoss 3.8.0 Added the `bb_pre_bp_send_email` filter, which can stop a validated
 *                              email before any mail transport runs.
 *
 * @param string                   $email_type Type of email being sent.
 * @param string|array|int|WP_User $to         Either an email address, user ID, WP_User object,
 *                                             or an array containg the address and name.
 * @param array                    $args {
 *     Optional. Array of extra parameters.
 *
 *     @type array $tokens Optional. Assocative arrays of string replacements for the email.
 * }
 * @return bool|WP_Error True if the email was sent successfully. Otherwise, a WP_Error object
 *                       describing why the email failed to send. The contents will vary based
 *                       on the email delivery class you are using.
 */
function bboss_send_email( $email_type, $to, $args = array() ) {
	static $is_default_wpmail = null;
	static $wp_html_emails    = null;

	if ( function_exists( 'pmpro_wp_mail_content_type' ) ) {
		/**
		 * Removed Paid Memberships Pro plugin's filter.
		 */
		remove_filter( 'wp_mail_content_type', 'pmpro_wp_mail_content_type' );
	}

	// Has wp_mail() been filtered to send HTML emails?
	if ( is_null( $wp_html_emails ) ) {
		/** This filter is documented in wp-includes/pluggable.php */
		$wp_html_emails = apply_filters( 'wp_mail_content_type', 'text/plain' ) === 'text/html';
	}

	// Since wp_mail() is a pluggable function, has it been re-defined by another plugin?
	if ( is_null( $is_default_wpmail ) ) {
		try {
			$mirror            = new ReflectionFunction( 'wp_mail' );
			$is_default_wpmail = substr( $mirror->getFileName(), -strlen( 'pluggable.php' ) ) === 'pluggable.php';
		} catch ( Exception $e ) {
			$is_default_wpmail = true;
		}
	}

	$args = bboss_parse_args(
		$args,
		array(
			'tokens' => array(),
		),
		'send_email'
	);

	/*
	 * Build the email.
	 */

	$email = bboss_get_email( $email_type );
	if ( is_wp_error( $email ) ) {
		return $email;
	}

	// Set all original token are used for email without a replacement.
	$email->bb_set_original_tokens( $args['tokens'] );

	// From, subject, content are set automatically.
	$email->set_to( $to );
	$email->set_tokens( $args['tokens'] );

	/**
	 * Gives access to an email before it is sent.
	 *
	 * @since BuddyPress 2.8.0
	 *
	 * @param BBoss_Email                 $email      The email (object) about to be sent.
	 * @param string                   $email_type Type of email being sent.
	 * @param string|array|int|WP_User $to         Either an email address, user ID, WP_User object,
	 *                                             or an array containg the address and name.
	 * @param array                    $args {
	 *     Optional. Array of extra parameters.
	 *
	 *     @type array $tokens Optional. Assocative arrays of string replacements for the email.
	 * }
	 */
	do_action_ref_array( 'bp_send_email', array( &$email, $email_type, $to, $args ) );

	$status = $email->validate();
	if ( is_wp_error( $status ) ) {
		return $status;
	}

	/**
	 * Filters whether to stop a validated email before it reaches a mail transport.
	 *
	 * Return anything other than null to end bboss_send_email() here: that value is returned to
	 * the caller and neither wp_mail() nor the delivery class runs. This fires before the
	 * transport is chosen, so it behaves the same whichever mail plugin the site uses,
	 * including plugins that declare their own wp_mail(), which may not apply `pre_wp_mail`.
	 * Return true when the email was handled another way (for example held for a digest), or
	 * a WP_Error to report that it was not sent.
	 *
	 * Plugins should check for bboss_email_supports_pre_send_filter() before relying on it.
	 *
	 * @since BuddyBoss 3.8.0
	 *
	 * @param null|bool|WP_Error       $pre_send   Null to send the email as usual.
	 * @param BBoss_Email                 $email      The validated email.
	 * @param string                   $email_type Type of email being sent.
	 * @param string|array|int|WP_User $to         The recipient passed to bboss_send_email().
	 * @param array                    $args       Extra parameters, notably `tokens`.
	 */
	$pre_send = apply_filters( 'bb_pre_bp_send_email', null, $email, $email_type, $to, $args );
	if ( null !== $pre_send ) {
		return $pre_send;
	}

	/**
	 * Filter this to skip BP's email handling and instead send everything to wp_mail().
	 *
	 * This is done if wp_mail_content_type() has been configured for HTML,
	 * or if wp_mail() has been redeclared (it's a pluggable function).
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param bool $wp_html_emails || ! $is_default_wpmail $is_default_wpmail Whether to fallback to the regular wp_mail() function or not.
	 */
	$must_use_wpmail = apply_filters( 'bp_email_use_wp_mail', $wp_html_emails || ! $is_default_wpmail );

	/**
	 * Filter to forcefully use template
	 *
	 * This is done if wp_mail_content_type() has been configured for HTML,
	 * or if wp_mail() has been redeclared (it's a pluggable function).
	 *
	 * @since BuddyBoss 1.2.9
	 *
	 * @param bool true default fallback will be always true.
	 */
	$force_use_template = apply_filters( 'bp_email_force_use_templates', true );

	if ( $force_use_template ) {
		add_filter( 'wp_mail_content_type', 'bp_email_set_content_type' );
	}

	if ( $must_use_wpmail ) {

		$to = $email->get( 'to' );

		return wp_mail(
			array_shift( $to )->get_address(),
			$email->get( 'subject', 'replace-tokens' ),
			$force_use_template ?
				$email->get_template( 'add-content' ) :
				$email->get( 'content_plaintext', 'replace-tokens' )
		);
	}

	$must_use_bp_mail = apply_filters( 'bp_email_use_bp_mail', false );

	if ( $must_use_bp_mail ) {

		/*
		 * Send the email.
		 */

		/**
		 * Filter the email delivery class.
		 *
		 * Defaults to BBoss_PHPMailer, which as you can guess, implements PHPMailer.
		 *
		 * @param string $deliver_class The email delivery class name.
		 * @param string $email_type Type of email being sent.
		 * @param array|string $to Array or comma-separated list of email addresses to the email to.
		 * @param array $args {
		 *     Optional. Array of extra parameters.
		 *
		 * @type array $tokens Optional. Assocative arrays of string replacements for the email.
		 * }
		 * @since BuddyPress 2.5.0
		 */
		$delivery_class = apply_filters( 'bp_send_email_delivery_class', 'BBoss_PHPMailer', $email_type, $to, $args );
		if ( ! class_exists( $delivery_class ) ) {
			return new WP_Error( 'missing_class', 'No class found by that name', $delivery_class );
		}

		$delivery = new $delivery_class();
		$status   = $delivery->bp_email( $email );

		if ( is_wp_error( $status ) ) {

			/**
			 * Fires after BuddyPress has tried - and failed - to send an email.
			 *
			 * @param WP_Error $status A WP_Error object describing why the email failed to send. The contents
			 *                         will vary based on the email delivery class you are using.
			 * @param BBoss_Email $email The email we tried to send.
			 *
			 * @since BuddyPress 2.5.0
			 */
			do_action( 'bp_send_email_failure', $status, $email );

		} else {

			/**
			 * Fires after BuddyPress has succesfully sent an email.
			 *
			 * @param bool $status True if the email was sent successfully.
			 * @param BBoss_Email $email The email sent.
			 *
			 * @since BuddyPress 2.5.0
			 */
			do_action( 'bp_send_email_success', $status, $email );
		}

		return $status;

	} else {

		$to = $email->get( 'to' );

		return wp_mail(
			array_shift( $to )->get_address(),
			$email->get( 'subject', 'replace-tokens' ),
			$force_use_template ?
				$email->get_template( 'add-content' ) :
				$email->get( 'content_plaintext', 'replace-tokens' )
		);

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_send_email' ) && ! function_exists( 'bp_send_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_send_email()}.
	 *
	 * @deprecated Use bboss_send_email() instead.
	 */
	function bp_send_email( $email_type, $to, $args = array() ) {
		return bboss_send_email( $email_type, $to, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether bboss_send_email() applies the `bb_pre_bp_send_email` filter.
 *
 * A capability marker. Plugins that hold or reroute BuddyBoss emails should gate their
 * `bb_pre_bp_send_email` callback on function_exists() of this function and keep their older
 * route (such as `pre_wp_mail`) for Platform versions without the filter.
 *
 * @since BuddyBoss 3.8.0
 *
 * @return bool Always true when this function exists.
 */
function bboss_email_supports_pre_send_filter() {
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_supports_pre_send_filter' ) && ! function_exists( 'bb_email_supports_pre_send_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_supports_pre_send_filter()}.
	 *
	 * @deprecated Use bboss_email_supports_pre_send_filter() instead.
	 */
	function bb_email_supports_pre_send_filter() {
		return bboss_email_supports_pre_send_filter();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return email appearance settings.
 *
 * @since BuddyPress 2.5.0
 * @since BuddyPress 3.0.0 Added "direction" parameter for LTR/RTL email support, and
 *              "link_text_color" to override that in the email body.
 *
 * @return array
 */
function bboss_email_get_appearance_settings() {
	$default_args = array(
		'body_bg'                   => '#FFFFFF',
		'quote_bg'                  => '#F7FAFE',
		'body_border_color'         => '#E7E9EC',
		'body_text_color'           => '#7F868F',
		'body_secondary_text_color' => '#122B46',
		'body_text_size'            => 16,
		'email_bg'                  => '#FAFBFD',
		'footer_text_color'         => '#7F868F',
		'footer_text_size'          => 12,
		'highlight_color'           => '#007CFF',
		'site_title_logo_size'      => 180,
		'site_title_text_color'     => '#122B46',
		'site_title_text_size'      => 20,
		'recipient_text_color'      => '#7F868F',
		'recipient_text_size'       => 14,
		'direction'                 => is_rtl() ? 'right' : 'left',

		'footer_text'               => sprintf(
			/* translators: email disclaimer, e.g. "© 2016 Site Name". */
			__( '&copy; %1$s %2$s', 'buddyboss' ),
			date_i18n( 'Y' ),
			bboss_get_option( 'blogname' )
		),
	);

	$options = bboss_parse_args(
		bboss_get_option( 'bp_email_options', array() ),
		$default_args,
		'email_appearance_settings'
	);

	// Link text colour defaults to the highlight colour.
	if ( ! isset( $options['link_text_color'] ) ) {
		$options['link_text_color'] = $options['highlight_color'];
	}

	return $options;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_appearance_settings' ) && ! function_exists( 'bp_email_get_appearance_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_appearance_settings()}.
	 *
	 * @deprecated Use bboss_email_get_appearance_settings() instead.
	 */
	function bp_email_get_appearance_settings() {
		return bboss_email_get_appearance_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the paths to possible templates for the specified email object.
 *
 * @since BuddyPress 2.5.0
 *
 * @param WP_Post $object Post to get email template for.
 * @return array
 */
function bboss_email_get_template( WP_Post $object ) {
	$single = "single-{$object->post_type}";

	/**
	 * Filter the possible template paths for the specified email object.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array   $value  Array of possible template paths.
	 * @param WP_Post $object WP_Post object.
	 */
	return apply_filters(
		'bp_email_get_template',
		array(
			"assets/emails/{$single}-{$object->post_name}.php",
			"{$single}-{$object->post_name}.php",
			"{$single}.php",
			"assets/emails/{$single}.php",
		),
		$object
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_template' ) && ! function_exists( 'bp_email_get_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_template()}.
	 *
	 * @deprecated Use bboss_email_get_template() instead.
	 */
	function bp_email_get_template( WP_Post $object ) {
		return bboss_email_get_template( $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replace all tokens in the input text with appropriate values.
 *
 * Intended for use with the email system introduced in BuddyPress 2.5.0.
 *
 * @since BuddyPress 2.5.0
 * @since BuddyBoss 3.8.1 Removes the scheme that the link dialog adds in front of a URL token in a link and its text.
 *
 * @param string $text   Text to replace tokens in.
 * @param array  $tokens Token names and replacement values for the $text.
 * @return string
 */
function bboss_core_replace_tokens_in_text( $text, $tokens ) {
	$unescaped  = array();
	$escaped    = array();
	$url_tokens = array();

	foreach ( $tokens as $token => $value ) {
		if ( ! is_string( $value ) && is_callable( $value ) ) {
			$value = call_user_func( $value );
		}

		// Tokens could be objects or arrays.
		if ( ! is_scalar( $value ) ) {
			continue;
		}

		$unescaped[ '{{{' . $token . '}}}' ] = $value;
		$escaped[ '{{' . $token . '}}' ]     = esc_html( $value );

		if ( is_string( $value ) && preg_match( '#^https?://#i', $value ) ) {
			$url_tokens[] = preg_quote( $token, '/' );
		}
	}

	// WordPress's link dialog adds "http://" in front of a URL it doesn't
	// recognise, so a link to a token is saved as href="http://{{{message.url}}}".
	// With no text selected it also uses that URL as the link text. When the
	// token's value is already a full http(s) URL, drop that scheme from the href and
	// from link text that is only the token, so neither is sent as http://http://...
	if ( ! empty( $url_tokens ) && false !== strpos( $text, '://{{' ) ) {
		$names     = implode( '|', $url_tokens );
		$url_token = '(\{\{\{(?:' . $names . ')\}\}\}|\{\{(?:' . $names . ')\}\})';
		$text      = preg_replace(
			array(
				'/(\bhref\s*=\s*["\'])https?:\/\/' . $url_token . '/i',
				'/(<a\b[^<>]*>)https?:\/\/' . $url_token . '(<\/a>)/i',
			),
			array( '$1$2', '$1$2$3' ),
			$text
		);
	}

	$text = strtr( $text, $unescaped );  // Do first.
	$text = strtr( $text, $escaped );

	/**
	 * Filters text that has had tokens replaced.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $text
	 * @param array $tokens Token names and replacement values for the $text.
	 */
	return apply_filters( 'bp_core_replace_tokens_in_text', $text, $tokens );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_replace_tokens_in_text' ) && ! function_exists( 'bp_core_replace_tokens_in_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_replace_tokens_in_text()}.
	 *
	 * @deprecated Use bboss_core_replace_tokens_in_text() instead.
	 */
	function bp_core_replace_tokens_in_text( $text, $tokens ) {
		return bboss_core_replace_tokens_in_text( $text, $tokens );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of emails for populating the email post type.
 *
 * @since BuddyPress 2.5.1
 *
 * @return array
 */
function bboss_email_get_schema() {

	$schema = array(
		'activity-at-message'              => array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'   => __( '[{{{site.name}}}] {{poster.name}} mentioned you in a status update', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content' => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> mentioned you in a status update:\n\n{{{status_update}}}", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt' => __( "{{poster.name}} mentioned you in a status update:\n\n{{{status_update}}}\n\nGo to the discussion to reply or catch up on the conversation: {{{mentioned.url}}}", 'buddyboss' ),
		),
		'groups-at-message'                => array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'   => __( '[{{{site.name}}}] {{poster.name}} mentioned you in a group update', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content' => __( "<a href=\"{{{poster.url}}}\">{{poster.name}}</a> mentioned you in the group \"<a href=\"{{{group.url}}}\">{{group.name}}</a>\":\n\n{{{status_update}}}", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt' => __( "{{poster.name}} mentioned you in the group \"{{group.name}}\":\n\n{{{status_update}}}\n\nGo to the discussion to reply or catch up on the conversation: {{{mentioned.url}}}", 'buddyboss' ),
		),
		'core-user-registration'           => array(
			/* translators: do not remove {} brackets or translate its contents. */
				'post_title'   => __( '[{{{site.name}}}] Activate your account', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_content' => __( "Thanks for registering!\n\nTo complete the activation of your account, go to the following link: <a href=\"{{{activate.url}}}\">{{{activate.url}}}</a>", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_excerpt' => __( "Thanks for registering!\n\nTo complete the activation of your account, go to the following link: {{{activate.url}}}", 'buddyboss' ),
		),
		'core-user-registration-with-blog' => array(
			/* translators: do not remove {} brackets or translate its contents. */
				'post_title'   => __( '[{{{site.name}}}] Activate {{{user-site.url}}}', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_content' => __( "Thanks for registering!\n\nTo complete the activation of your account and site, go to the following link: <a href=\"{{{activate-site.url}}}\">{{{activate-site.url}}}</a>.\n\nAfter you activate, you can visit your site at <a href=\"{{{user-site.url}}}\">{{{user-site.url}}}</a>.", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_excerpt' => __( "Thanks for registering!\n\nTo complete the activation of your account and site, go to the following link: {{{activate-site.url}}}\n\nAfter you activate, you can visit your site at {{{user-site.url}}}.", 'buddyboss' ),
			'args'             => array(
				'multisite' => true,
			),
		),
		'settings-verify-email-change'     => array(
			/* translators: do not remove {} brackets or translate its contents. */
				'post_title'   => __( '[{{{site.name}}}] Verify your new email address', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_content' => __( "You recently changed the email address associated with your account on {{site.name}} to {{user.email}}. If this is correct, <a href=\"{{{verify.url}}}\">click here</a> to confirm the change. \n\nOtherwise, you can safely ignore and delete this email if you have changed your mind, or if you think you have received this email in error.", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_excerpt' => __( "You recently changed the email address associated with your account on {{site.name}} to {{user.email}}. If this is correct, go to the following link to confirm the change: {{{verify.url}}}\n\nOtherwise, you can safely ignore and delete this email if you have changed your mind, or if you think you have received this email in error.", 'buddyboss' ),
		),
		'invites-member-invite'            => array(
			/* translators: do not remove {} brackets or translate its contents. */
				'post_title'   => __( 'An invitation from {{inviter.name}} to join [{{{site.name}}}]', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_content' => __( 'You have been invited by {{inviter.name}} to join the <a href="{{{site.url}}}">[{{{site.name}}}]</a> community.', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
				'post_excerpt' => __( 'You have been invited by {{inviter.name}} to join the [{{{site.name}}}] community.', 'buddyboss' ),
		),
		'content-moderation-email'         => array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'   => __( '[{{{site.name}}}] Content has been automatically hidden', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content' => __( "<a href='{{{content.link}}}'>{{content.type}}</a> has been automatically hidden from your network as it has been reported {{timesreported}} time(s). \n\n <a href='{{{reportlink}}}' style='color: #007CFF;font-size: 14px;text-decoration: none;border: 1px solid #007CFF;border-radius: 100px;min-width: 64px;text-align: center;height: 16px;line-height: 16px;padding: 8px 12px; display: inline-block;'>View Reports</a>", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt' => __( "{{content.type}} [{{content.link}}] has been automatically hidden from your network as it has been reported {{timesreported}} time(s). \n\n View Reports: {{reportlink}}", 'buddyboss' ),
		),
		'user-moderation-email'            => array(
			/* translators: do not remove {} brackets or translate its contents. */
			'post_title'   => __( '[{{{site.name}}}] {{user.name}} has been suspended', 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_content' => __( "<a href='{{{user.link}}}'>{{user.name}}</a> has been automatically suspended from your network as they have been reported {{timesblocked}} time(s). \n\n <a href='{{{reportlink}}}' style='font-size: 14px;color: #007CFF;text-decoration: none;border: 1px solid #007CFF;border-radius: 100px;min-width: 64px;text-align: center;height: 16px;line-height: 16px;padding: 8px 12px;display: inline-block;'>View Reports</a>", 'buddyboss' ),
			/* translators: do not remove {} brackets or translate its contents. */
			'post_excerpt' => __( "{{user.name}} [{{user.link}}] has been automatically suspended from your network as they have been reported {{user.timesblocked}} time(s). \n\n View Reports: {{reportlink}}", 'buddyboss' ),
		),
	);

	/**
	 * Filters registered email schema.
	 *
	 * @param array $schema Email schema.
	 *
	 * @returns array $schema Email schema array.
	 * @since BuddyBoss 1.5.4
	 */
	return apply_filters( 'bp_email_get_schema', $schema );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_schema' ) && ! function_exists( 'bp_email_get_schema' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_schema()}.
	 *
	 * @deprecated Use bboss_email_get_schema() instead.
	 */
	function bp_email_get_schema() {
		return bboss_email_get_schema();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of emails for populating email type taxonomy terms.
 *
 * @since BuddyPress 2.5.1
 * @since BuddyPress 2.7.0 $field argument added.
 *
 * @param string $field Optional; defaults to "description" for backwards compatibility. Other values: "all".
 * @return array {
 *     The array of email types and their schema.
 *
 *     @type string $description The description of the action which causes this to trigger.
 *     @type array  $unsubscribe {
 *         Replacing this with false indicates that a user cannot unsubscribe from this type.
 *
 *         @type string $meta_key The meta_key used to toggle the email setting for this notification.
 *         @type string $message  The message shown when the user has successfully unsubscribed.
 *     }
 * @todo check if these can be deprecated
 */
function bboss_email_get_type_schema( $field = 'description' ) {
	$core_user_registration = array(
		'description' => esc_html__( 'Activate a new account', 'buddyboss' ),
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$core_user_registration_with_blog = array(
		'description' => esc_html__( 'Activate a new account and site', 'buddyboss' ),
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$activity_at_message = array(
		'description' => esc_html__( 'A member is mentioned in an activity post', 'buddyboss' ),
		'unsubscribe' => array(
			'meta_key' => 'notification_activity_new_mention',
			'message'  => esc_html__( 'You will no longer receive emails when someone mentions you in an update.', 'buddyboss' ),
		),
		'group'       => 'activity',
	);

	$groups_at_message = array(
		'description' => esc_html__( 'A member is mentioned in a group activity post', 'buddyboss' ),
		'unsubscribe' => array(
			'meta_key' => 'notification_activity_new_mention',
			'message'  => esc_html__( 'You will no longer receive emails when someone mentions you in an update.', 'buddyboss' ),
		),
		'group'       => 'groups_discussions',
	);

	$settings_verify_email_change = array(
		'description' => esc_html__( 'A member\'s email is changed', 'buddyboss' ),
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$invites_member_invite = array(
		'description' => esc_html__( 'Recepient is invited to the site by a member', 'buddyboss' ),
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$content_moderation_email = array(
		'description' => esc_html__( 'Content is automatically hidden due to reaching the reporting threshold', 'buddyboss' ), // Todo: Add proper description of email.
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$user_moderation_email = array(
		'description' => esc_html__( 'A member is automatically suspended due to reaching the reporting threshold', 'buddyboss' ), // Todo: Add proper description of email.
		'unsubscribe' => false,
		'group'       => 'account',
	);

	$types = array(
		'core-user-registration'           => $core_user_registration,
		'core-user-registration-with-blog' => $core_user_registration_with_blog,
		'activity-at-message'              => $activity_at_message,
		'groups-at-message'                => $groups_at_message,
		'settings-verify-email-change'     => $settings_verify_email_change,
		'invites-member-invite'            => $invites_member_invite,
		'content-moderation-email'         => $content_moderation_email,
		'user-moderation-email'            => $user_moderation_email,
	);

	/**
	 * Filters Email type schema
	 *
	 * @param array $types Types array.
	 *
	 * @since BuddyBoss 1.5.4
	 */
	$types = apply_filters( 'bp_email_get_type_schema', $types );

	if ( 'all' !== $field ) {
		return wp_list_pluck( $types, $field );
	} else {
		return $types;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_type_schema' ) && ! function_exists( 'bp_email_get_type_schema' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_type_schema()}.
	 *
	 * @deprecated Use bboss_email_get_type_schema() instead.
	 */
	function bp_email_get_type_schema( $field = 'description' ) {
		return bboss_email_get_type_schema( $field );
	}
}
// @bbwt-com-end compat-layer


/**
 * Handles unsubscribing user from notification emails.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_email_unsubscribe_handler() {
	$emails         = bboss_email_get_unsubscribe_type_schema();
	$raw_email_type = ! empty( $_GET['nt'] ) ? sanitize_text_field( wp_unslash( $_GET['nt'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request is authenticated by the HMAC hash checked with hash_equals() below.
	$raw_hash       = ! empty( $_GET['nh'] ) ? sanitize_text_field( wp_unslash( $_GET['nh'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request is authenticated by the HMAC hash checked with hash_equals() below.
	$raw_user_id    = ! empty( $_GET['uid'] ) ? absint( $_GET['uid'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- request is authenticated by the HMAC hash checked with hash_equals() below.
	$new_hash       = hash_hmac( 'sha1', "{$raw_email_type}:{$raw_user_id}", bboss_email_get_salt() );
	$message_type   = 'error';

	// Check required values.
	if ( ! $raw_user_id || ! $raw_email_type || ! $raw_hash || ! array_key_exists( $raw_email_type, $emails ) ) {
		$redirect_to = wp_login_url();
		$result_msg  = __( 'Something has gone wrong.', 'buddyboss' );
		$unsub_msg   = __( 'Please log in and go to your settings to unsubscribe from notification emails.', 'buddyboss' );

		// Don't let authenticated users unsubscribe other users' email notifications.
	} elseif ( is_user_logged_in() && get_current_user_id() !== $raw_user_id ) {
		$result_msg = __( 'Something has gone wrong.', 'buddyboss' );
		$unsub_msg  = __( 'Please go to your notifications settings to unsubscribe from emails.', 'buddyboss' );

		if ( bboss_is_active( 'settings' ) ) {
			$redirect_to = sprintf(
				'%s%s/notifications/',
				bboss_core_get_user_domain( get_current_user_id() ),
				bboss_get_settings_slug()
			);
		} else {
			$redirect_to = bboss_core_get_user_domain( get_current_user_id() );
		}
		// Check valid hash
	} elseif ( ! hash_equals( $new_hash, $raw_hash ) ) {
		$redirect_to = wp_login_url();
		$result_msg  = __( 'Something has gone wrong.', 'buddyboss' );
		$unsub_msg   = __( 'Please log in and go to your settings to unsubscribe from notification emails.', 'buddyboss' );
	} else {
		if ( bboss_is_active( 'settings' ) ) {
			$redirect_to = sprintf(
				'%s%s/notifications/',
				bboss_core_get_user_domain( $raw_user_id ),
				bboss_get_settings_slug()
			);
		} else {
			$redirect_to = bboss_core_get_user_domain( $raw_user_id );
		}

		// Unsubscribe.
		$meta_key = $emails[ $raw_email_type ]['unsubscribe']['meta_key'];
		bboss_update_user_meta( $raw_user_id, $meta_key, 'no' );

		$result_msg   = $emails[ $raw_email_type ]['unsubscribe']['message'];
		$unsub_msg    = __( 'You can change this or any other email notification preferences in your email settings.', 'buddyboss' );
		$message_type = 'success';
	}

	$message = sprintf(
		'%1$s <a href="%2$s">%3$s</a>',
		$result_msg,
		esc_url( $redirect_to ),
		esc_html( $unsub_msg )
	);

	bboss_core_add_message( $message , $message_type );
	bboss_core_redirect( bboss_core_get_user_domain( $raw_user_id ) );

	exit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_unsubscribe_handler' ) && ! function_exists( 'bp_email_unsubscribe_handler' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_unsubscribe_handler()}.
	 *
	 * @deprecated Use bboss_email_unsubscribe_handler() instead.
	 */
	function bp_email_unsubscribe_handler() {
		return bboss_email_unsubscribe_handler();
	}
}
// @bbwt-com-end compat-layer


/**
 * Creates unsubscribe link for notification emails.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $redirect_to The URL to which the unsubscribe query string is appended.
 * @param array  $args {
 *     Used to build unsubscribe query string.
 *
 *    @type string $notification_type Which notification type is being sent.
 *    @type string $user_id           The ID of the user to whom the notification is sent.
 *    @type string $redirect_to       Optional. The url to which the user will be redirected. Default is the activity directory.
 * }
 * @return string The unsubscribe link.
 */
function bboss_email_get_unsubscribe_link( $args ) {
	$emails = bboss_email_get_unsubscribe_type_schema();

	if ( empty( $args['notification_type'] ) || ! array_key_exists( $args['notification_type'], $emails ) ) {
		return wp_login_url();
	}

	$email_type  = $args['notification_type'];
	$redirect_to = ! empty( $args['redirect_to'] ) ? $args['redirect_to'] : site_url();
	$user_id     = (int) $args['user_id'];

	// Bail out if the activity type is not un-unsubscribable.
	if ( empty( $emails[ $email_type ]['unsubscribe'] ) ) {
		return '';
	}

	$link = add_query_arg(
		array(
			'action' => 'unsubscribe',
			'nh'     => hash_hmac( 'sha1', "{$email_type}:{$user_id}", bboss_email_get_salt() ),
			'nt'     => $args['notification_type'],
			'uid'    => $user_id,
		),
		$redirect_to
	);

	/**
	 * Filters the unsubscribe link.
	 *
	 * @since BuddyPress 2.7.0
	 */
	return apply_filters( 'bp_email_get_link', $link, $redirect_to, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_unsubscribe_link' ) && ! function_exists( 'bp_email_get_unsubscribe_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_unsubscribe_link()}.
	 *
	 * @deprecated Use bboss_email_get_unsubscribe_link() instead.
	 */
	function bp_email_get_unsubscribe_link( $args ) {
		return bboss_email_get_unsubscribe_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a persistent salt for email unsubscribe links.
 *
 * @since BuddyPress 2.7.0
 *
 * @return string|null Returns null if value isn't set, otherwise string.
 */
function bboss_email_get_salt() {
	return bboss_get_option( 'bp-emails-unsubscribe-salt', null );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_salt' ) && ! function_exists( 'bp_email_get_salt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_salt()}.
	 *
	 * @deprecated Use bboss_email_get_salt() instead.
	 */
	function bp_email_get_salt() {
		return bboss_email_get_salt();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of emails for use in our unsubscribe functions.
 *
 * @since BuddyPress 2.8.0
 *
 * @see https://buddypress.trac.wordpress.org/ticket/7431
 *
 * @return array The array of email types and their schema.
 */
function bboss_email_get_unsubscribe_type_schema() {
	$emails = bboss_email_get_type_schema( 'all' );

	/**
	 * Filters the return of `bp_email_get_type_schema( 'all' )` for use with
	 * our unsubscribe functionality.
	 *
	 * @since BuddyPress 2.8.0
	 *
	 * @param array $emails The array of email types and their schema.
	 */
	return (array) apply_filters( 'bp_email_get_unsubscribe_type_schema', $emails );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_unsubscribe_type_schema' ) && ! function_exists( 'bp_email_get_unsubscribe_type_schema' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_unsubscribe_type_schema()}.
	 *
	 * @deprecated Use bboss_email_get_unsubscribe_type_schema() instead.
	 */
	function bp_email_get_unsubscribe_type_schema() {
		return bboss_email_get_unsubscribe_type_schema();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get BuddyPress content allowed tags.
 *
 * @since BuddyPress  3.0.0
 *
 * @global array $allowedtags KSES allowed HTML elements.
 * @return array              BuddyPress content allowed tags.
 */
function bboss_get_allowedtags() {
	global $allowedtags;

	return array_merge_recursive(
		$allowedtags,
		array(
			'a'       => array(
				'aria-label'         => array(),
				'class'              => array(),
				'data-bp-tooltip'    => array(),
				'data-bb-hp-profile' => array(), // used to show the profie hover popup.
				'data-bb-hp-group'   => array(), // used to show the group hover popup.
				'id'                 => array(),
				'rel'                => array(),
			),
			'img'     => array(
				'src'    => array(),
				'alt'    => array(),
				'width'  => array(),
				'height' => array(),
				'class'  => array(),
				'id'     => array(),
			),
			'span'    => array(
				'class'          => array(),
				'data-livestamp' => array(),
				'id'             => array(),
			),
			'ul'      => array(),
			'ol'      => array(),
			'li'      => array(),
			'p'       => array(
				'class' => array(),
				'id'    => array(),
				'style' => array(),
			),
			'abbr'    => array( 'title' => true ),
			'acronym' => array( 'title' => true ),
			'b'       => array(),
			'u'       => array(),
			'i'       => array(),
			'br'      => array(),
			'pre'     => array(),

		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_allowedtags' ) && ! function_exists( 'bp_get_allowedtags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_allowedtags()}.
	 *
	 * @deprecated Use bboss_get_allowedtags() instead.
	 */
	function bp_get_allowedtags() {
		return bboss_get_allowedtags();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove script and style tags from a string.
 *
 * @since BuddyPress 3.0.1
 *
 * @param  string $string The string to strip tags from.
 * @return string         The stripped tags string.
 */
function bboss_strip_script_and_style_tags( $string ) {
	return preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $string );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_strip_script_and_style_tags' ) && ! function_exists( 'bp_strip_script_and_style_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_strip_script_and_style_tags()}.
	 *
	 * @deprecated Use bboss_strip_script_and_style_tags() instead.
	 */
	function bp_strip_script_and_style_tags( $string ) {
		return bboss_strip_script_and_style_tags( $string );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if a member's profile type is allowed to select the invitee's profile type.
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.1 Added the `$user_id` parameter.
 *
 * @param int $user_id Optional. Member to check. Default: the logged-in member.
 *
 * @return bool
 */
function bboss_check_member_send_invites_tab_member_type_allowed( $user_id = 0 ) {

	// default allowed false
	$allowed = false;

	// Check BuddyBoss > Settings > Profiles > Enable profile types to give members unique profile fields and permission.
	if ( true === bboss_member_type_enable_disable() ) {
		// Check BuddyBoss > Settings > Email Invites > Allow users to select profile type of invitee.
		if ( true === bboss_disable_invite_member_type() ) {
			$current_user = ! empty( $user_id ) ? (int) $user_id : bboss_loggedin_user_id();
			$member_type  = bboss_get_member_type( $current_user );
			// If current user don't have any profile type then we are not allow.
			if ( false === $member_type ) {
				$allowed = false;
			} else {
				$member_type_post_id = bboss_member_type_post_by_type( $member_type );
				$meta                = get_post_custom( $member_type_post_id );
				$enable_invite       = isset( $meta['_bp_member_type_enable_invite'] ) ? intval( $meta['_bp_member_type_enable_invite'][0] ) : 1; // enabled by default
				if ( 1 === $enable_invite ) {
					$get_all_registered_member_types = bboss_get_active_member_types();
					if ( isset( $get_all_registered_member_types ) && ! empty( $get_all_registered_member_types ) ) {
						$allowed = true;
					}
				}
			}
		}
	}
	return $allowed;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_member_send_invites_tab_member_type_allowed' ) && ! function_exists( 'bp_check_member_send_invites_tab_member_type_allowed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_member_send_invites_tab_member_type_allowed()}.
	 *
	 * @deprecated Use bboss_check_member_send_invites_tab_member_type_allowed() instead.
	 */
	function bp_check_member_send_invites_tab_member_type_allowed( $user_id = 0 ) {
		return bboss_check_member_send_invites_tab_member_type_allowed( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks whether the current installation is "large".
 *
 * By default, an installation counts as "large" if there are 10000 users or more.
 * Filter 'bp_is_large_install' to adjust.
 *
 * @since BuddyPress 4.1.0
 *
 * @return bool
 */
function bboss_is_large_install() {
	// Use the Multisite function if available.
	if ( function_exists( 'wp_is_large_network' ) ) {
		$is_large = wp_is_large_network( 'users' );
	} else {
		$is_large = bboss_core_get_total_member_count() > 10000;
	}

	/**
	 * Filters whether the current installation is "large".
	 *
	 * @since BuddyPress 4.1.0
	 *
	 * @param bool $is_large True if the network is "large".
	 */
	return (bool) apply_filters( 'bp_is_large_install', $is_large );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_large_install' ) && ! function_exists( 'bp_is_large_install' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_large_install()}.
	 *
	 * @deprecated Use bboss_is_large_install() instead.
	 */
	function bp_is_large_install() {
		return bboss_is_large_install();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the upper limit on the "max" item count, for widgets that support it.
 *
 * @since BuddyPress 5.0.0
 *
 * @param string $widget_class Optional. Class name of the calling widget.
 * @return int
 */
function bboss_get_widget_max_count_limit( $widget_class = '' ) {
	/**
	 * Filters the upper limit on the "max" item count, for widgets that support it.
	 *
	 * @since BuddyPress 5.0.0
	 *
	 * @param int    $count        Defaults to 50.
	 * @param string $widget_class Class name of the calling widget.
	 */
	return apply_filters( 'bp_get_widget_max_count_limit', 50, $widget_class );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_widget_max_count_limit' ) && ! function_exists( 'bp_get_widget_max_count_limit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_widget_max_count_limit()}.
	 *
	 * @deprecated Use bboss_get_widget_max_count_limit() instead.
	 */
	function bp_get_widget_max_count_limit( $widget_class = '' ) {
		return bboss_get_widget_max_count_limit( $widget_class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the active custom post type activity feed CPT array.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_core_get_active_custom_post_type_feed() {

	// Get site-wide all the CPT array.
	$custom_post_types = bboss_get_option( 'bp_core_admin_get_active_custom_post_type_feed', array() );

	$cpt_arr = array();
	foreach ( $custom_post_types as $single_post ) {

		// check custom post type feed is enabled from the BuddyBoss > Settings > Activity > Custom Post Types metabox settings.
		$enabled = bboss_is_post_type_feed_enable( $single_post );

		// If enabled put in $cpt_arr
		if ( $enabled ) {
			$cpt_arr[] = $single_post;
		}
	}

	return $cpt_arr;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_active_custom_post_type_feed' ) && ! function_exists( 'bp_core_get_active_custom_post_type_feed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_active_custom_post_type_feed()}.
	 *
	 * @deprecated Use bboss_core_get_active_custom_post_type_feed() instead.
	 */
	function bp_core_get_active_custom_post_type_feed() {
		return bboss_core_get_active_custom_post_type_feed();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return all the default activity of platform.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_platform_default_activity_types() {

	$settings_fields = array(
		array(
			'activity_name'  => 'new_avatar',
			'activity_label' => __( 'Member changes their profile photo', 'buddyboss' ),
		),
		array(
			'activity_name'  => 'updated_profile',
			'activity_label' => __( 'Member updates their profile details', 'buddyboss' ),
		),
	);

	// Check the registration is enabled or not.
	if ( function_exists( 'bboss_enable_site_registration' ) && bboss_enable_site_registration() ) {
		$settings_fields = array_merge(
			$settings_fields,
			array(
				array(
					'activity_name'  => 'new_member',
					'activity_label' => __( 'Member registers to the site', 'buddyboss' ),
				),
				array(
					'activity_name'  => 'friendship_created',
					'activity_label' => __( 'Two members become connected', 'buddyboss' ),
				),
			)
		);
	}

	// settings field that dependent on group.
	if ( bboss_is_active( 'groups' ) ) {
		$settings_fields = array_merge(
			$settings_fields,
			array(
				array(
					'activity_name'  => 'created_group',
					'activity_label' => __( 'Member creates a group', 'buddyboss' ),
				),
				array(
					'activity_name'  => 'joined_group',
					'activity_label' => __( 'Member joins a group', 'buddyboss' ),
				),
				array(
					'activity_name'  => 'group_details_updated',
					'activity_label' => __( 'Group details are updated', 'buddyboss' ),
				),
			)
		);
	}

	// Settings field that dependent on forum.
	if ( bboss_is_active( 'forums' ) ) {
		$settings_fields = array_merge(
			$settings_fields,
			array(
				array(
					'activity_name'  => 'bbp_topic_create',
					'activity_label' => __( 'Member creates a forum discussion', 'buddyboss' ),
				),
				array(
					'activity_name'  => 'bbp_reply_create',
					'activity_label' => __( 'Member replies to a forum discussion', 'buddyboss' ),
				),
			)
		);
	}

	return apply_filters( 'bb_platform_default_activity_types', $settings_fields );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_platform_default_activity_types' ) && ! function_exists( 'bp_platform_default_activity_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_platform_default_activity_types()}.
	 *
	 * @deprecated Use bboss_platform_default_activity_types() instead.
	 */
	function bp_platform_default_activity_types() {
		return bboss_platform_default_activity_types();
	}
}
// @bbwt-com-end compat-layer


if ( ! function_exists( 'bboss_core_get_post_id_by_slug' ) ) {
	/**
	 * Get Post id by Post SLUG
	 *
	 * @param $slug
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @return array
	 */
	function bboss_core_get_post_id_by_slug( $slug ) {
		$post_id = array();
		$args    = array(
			'posts_per_page'         => 1,
			'post_type'              => 'docs',
			'name'                   => $slug,
			'post_parent'            => 0,
			'suppress_filters'       => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);
		$docs    = get_posts( $args );
		if ( ! empty( $docs ) ) {
			foreach ( $docs as $doc ) {
				$post_id[] = $doc->ID;
			}
		}

		return $post_id;
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_core_get_post_id_by_slug' ) && ! function_exists( 'bp_core_get_post_id_by_slug' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_core_get_post_id_by_slug()}.
		 *
		 * @deprecated Use bboss_core_get_post_id_by_slug() instead.
		 */
		function bp_core_get_post_id_by_slug( $slug ) {
			return bboss_core_get_post_id_by_slug( $slug );
		}
	}
	// @bbwt-com-end compat-layer

}

/**
 * Generate post slug by files name
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $dir_index_file
 *
 * @return string
 */
function bboss_core_get_post_slug_by_index( $dir_index_file ) {
	$dir_file_array = explode( '/', $dir_index_file );
	$index_file     = bp_core_help_remove_file_extension_from_slug( end( $dir_file_array ) );

	return bp_core_help_remove_file_number_from_slug( $index_file );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_post_slug_by_index' ) && ! function_exists( 'bp_core_get_post_slug_by_index' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_post_slug_by_index()}.
	 *
	 * @deprecated Use bboss_core_get_post_slug_by_index() instead.
	 */
	function bp_core_get_post_slug_by_index( $dir_index_file ) {
		return bboss_core_get_post_slug_by_index( $dir_index_file );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove H1 tag from Content
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $content
 *
 * @return mixed|null|string|string[]
 */
function bboss_core_strip_header_tags( $content ) {
	$content = preg_replace( '/<h1[^>]*>([\s\S]*?)<\/h1[^>]*>/', '', $content );

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_strip_header_tags' ) && ! function_exists( 'bp_core_strip_header_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_strip_header_tags()}.
	 *
	 * @deprecated Use bboss_core_strip_header_tags() instead.
	 */
	function bp_core_strip_header_tags( $content ) {
		return bboss_core_strip_header_tags( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX endpoint for Suggestions API lookups.
 *
 * @since BuddyPress 2.1.0
 *
 * @info Moved from /bboss-activity/bboss-activity-functions.php
 */
function bboss_ajax_get_suggestions() {
	if ( ! bboss_is_user_active() || empty( $_GET['term'] ) || empty( $_GET['type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
		wp_send_json_error( 'missing_parameter' );
		exit;
	}

	$args = array(
			'term'        => sanitize_text_field( wp_unslash( $_GET['term'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
			'type'        => sanitize_text_field( wp_unslash( $_GET['type'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
			'count_total' => 'count_query',
	);

	if ( ! empty( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
		$args['page'] = absint( $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
	}

	if ( ! empty( $_GET['only_friends'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
		$args['only_friends'] = absint( $_GET['only_friends'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
	}

	// Support per-Group suggestions.
	if ( ! empty( $_GET['group-id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
		$args['group_id'] = absint( $_GET['group-id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; suggestions lookup.
	}

	$results = bboss_core_get_suggestions( $args );

	if ( is_wp_error( $results ) ) {
		wp_send_json_error( $results->get_error_message() );
		exit;
	}

	$results_total = apply_filters( 'bb_members_suggestions_results_total', $results['total'] ?? 0 );
	$results       = apply_filters( 'bb_members_suggestions_results', $results['members'] ?? array() );

	wp_send_json_success(
		array(
			'results'     => $results,
			'total_pages' => ceil( $results_total / 10 ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_get_suggestions' ) && ! function_exists( 'bp_ajax_get_suggestions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_get_suggestions()}.
	 *
	 * @deprecated Use bboss_ajax_get_suggestions() instead.
	 */
	function bp_ajax_get_suggestions() {
		return bboss_ajax_get_suggestions();
	}
}
// @bbwt-com-end compat-layer

add_action( 'wp_ajax_bp_get_suggestions', 'bp_ajax_get_suggestions' );

/**
 * Locate usernames in an content string, as designated by an @ sign.
 *
 * @since BuddyBoss 1.2.8
 *
 * @param  array  $mentioned_users Associative array with user IDs as keys and usernames as values.
 * @param string $content Content
 * @return array|bool Associative array with user ID as key and username as
 *                    value. Boolean false if no mentions found.
 */
function bboss_find_mentions_by_at_sign( $mentioned_users, $content ) {

	// Exclude mention in URL.
	$pattern = '/(?<=[^A-Za-z0-9\_\/\.\-\*\+\=\%\$\#\?]|^)@([A-Za-z0-9-_\.@]+)/';
	preg_match_all( $pattern, $content, $usernames );

	// Make sure there's only one instance of each username.
	$usernames = array_unique( $usernames[1] );

	// Bail if no usernames.
	if ( empty( $usernames ) ) {
		return $mentioned_users;
	}

	// We've found some mentions! Check to see if users exist.
	foreach ( (array) array_values( $usernames ) as $username ) {
		$user_id = bboss_get_userid_from_mentionname( trim( $username ) );

		// The user ID exists, so let's add it to our array.
		if ( ! empty( $user_id ) ) {
			$mentioned_users[ $user_id ] = $username;
		}
	}

	if ( empty( $mentioned_users ) ) {
		return $mentioned_users;
	}

	return $mentioned_users;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_find_mentions_by_at_sign' ) && ! function_exists( 'bp_find_mentions_by_at_sign' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_find_mentions_by_at_sign()}.
	 *
	 * @deprecated Use bboss_find_mentions_by_at_sign() instead.
	 */
	function bp_find_mentions_by_at_sign( $mentioned_users, $content ) {
		return bboss_find_mentions_by_at_sign( $mentioned_users, $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a user ID from a "mentionname", the name used for a user in @-mentions.
 *
 * @since BuddyBoss 1.2.8
 *
 * @param string $mentionname Username of user in @-mentions.
 * @return int|bool ID of the user, if one is found. Otherwise false.
 */
function bboss_get_userid_from_mentionname( $mentionname ) {
	$user_id = false;

	/*
	 * In username compatibility mode, hyphens are ambiguous between
	 * actual hyphens and converted spaces.
	 *
	 * @todo There is the potential for username clashes between 'foo bar'
	 * and 'foo-bar' in compatibility mode. Come up with a system for
	 * unique mentionnames.
	 */
	if ( bboss_is_username_compatibility_mode() ) {
		// First, try the raw username.
		$userdata = get_user_by( 'login', $mentionname );

		// Doing a direct query to use proper regex. Necessary to
		// account for hyphens + spaces in the same user_login.
		if ( empty( $userdata ) || ! is_a( $userdata, 'WP_User' ) ) {
			global $wpdb;
			// Defense-in-depth: pass the regex value through prepare's %s
			// placeholder so SQL-level quoting is enforced even though the
			// upstream extractor at bp_find_mentions_by_at_sign() restricts
			// $mentionname to [A-Za-z0-9-_.@]+ (no quotes possible today).
			// The literal `-` is intentionally expanded to `[ \-]` so users
			// stored with spaces match against hyphen-encoded mentions; only
			// `-` is replaced, the rest stays literal.
			$regex   = str_replace( '-', '[ \-]', $mentionname );
			$user_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->users} WHERE user_login REGEXP %s",
					$regex
				)
			);
		} else {
			$user_id = $userdata->ID;
		}

		// When username compatibility mode is disabled, the mentionname is
		// the same as the nicename.
	} else {
		$user_id = bboss_core_get_userid_from_nickname( $mentionname );
	}

	return $user_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_userid_from_mentionname' ) && ! function_exists( 'bp_get_userid_from_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_userid_from_mentionname()}.
	 *
	 * @deprecated Use bboss_get_userid_from_mentionname() instead.
	 */
	function bp_get_userid_from_mentionname( $mentionname ) {
		return bboss_get_userid_from_mentionname( $mentionname );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get unique ID.
 *
 * This is a PHP implementation of Underscore's uniqueId method. A static variable
 * contains an integer that is incremented with each call. This number is returned
 * with the optional prefix. As such the returned value is not universally unique,
 * but it is unique across the life of the PHP process.
 *
 * @since 1.2.10
 *
 * @staticvar int $id_counter
 *
 * @param string $prefix Prefix for the returned ID.
 * @return string Unique ID.
 */
function bboss_unique_id( $prefix = '' ) {
	static $id_counter = 0;
	return $prefix . (string) ++$id_counter;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_unique_id' ) && ! function_exists( 'bp_unique_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_unique_id()}.
	 *
	 * @deprecated Use bboss_unique_id() instead.
	 */
	function bp_unique_id( $prefix = '' ) {
		return bboss_unique_id( $prefix );
	}
}
// @bbwt-com-end compat-layer


function bboss_array_flatten( $array ) {
	if ( ! is_array( $array ) ) {
		return false;
	}
	$result = array();
	foreach ( $array as $key => $value ) {
		if ( is_array( $value ) ) {
			$result = array_merge( $result, bboss_array_flatten( $value ) );
		} else {
			$result[ $key ] = $value;
		}
	}
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_array_flatten' ) && ! function_exists( 'bp_array_flatten' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_array_flatten()}.
	 *
	 * @deprecated Use bboss_array_flatten() instead.
	 */
	function bp_array_flatten( $array ) {
		return bboss_array_flatten( $array );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get Group avatar.
 *
 * This function will give you the group avatar if previously group is created and
 * group is not deleted but if admin disabled group component then in Messages
 * section if previously group thread created then will show the actual group avatar
 * in messages view.
 *
 * @since BuddyBoss 1.3.0
 *
 * @param $avatar_size
 * @param $avatar_folder_dir
 * @param $avatar_folder_url
 *
 * @return mixed
 */
function bboss_core_get_group_avatar( $legacy_user_avatar_name, $legacy_group_avatar_name, $avatar_size, $avatar_folder_dir, $avatar_folder_url ) {

	$group_avatar = '';

	if ( file_exists( $avatar_folder_dir ) ) {

		// Open directory.
		if ( $av_dir = opendir( $avatar_folder_dir ) ) {

			// Stash files in an array once to check for one that matches.
			$avatar_files = array();
			while ( false !== ( $avatar_file = readdir( $av_dir ) ) ) {
				// Only add files to the array (skip directories).
				if ( 2 < strlen( $avatar_file ) ) {
					$avatar_files[] = $avatar_file;
				}
			}

			// Check for array.
			if ( 0 < count( $avatar_files ) ) {

				// Check for current avatar.
				foreach ( $avatar_files as $key => $value ) {
					if ( strpos( $value, $avatar_size ) !== false ) {
						$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
					}
				}

				// Legacy avatar check.
				if ( ! isset( $group_avatar ) ) {
					foreach ( $avatar_files as $key => $value ) {
						if ( strpos( $value, $legacy_user_avatar_name ) !== false ) {
							$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
						}
					}

					// Legacy group avatar check.
					if ( ! isset( $group_avatar ) ) {
						foreach ( $avatar_files as $key => $value ) {
							if ( strpos( $value, $legacy_group_avatar_name ) !== false ) {
								$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
							}
						}
					}
				}
			}

			// Close the avatar directory.
			closedir( $av_dir );
		}
	}

	return $group_avatar;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_group_avatar' ) && ! function_exists( 'bp_core_get_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_group_avatar()}.
	 *
	 * @deprecated Use bboss_core_get_group_avatar() instead.
	 */
	function bp_core_get_group_avatar( $legacy_user_avatar_name, $legacy_group_avatar_name, $avatar_size, $avatar_folder_dir, $avatar_folder_url ) {
		return bboss_core_get_group_avatar( $legacy_user_avatar_name, $legacy_group_avatar_name, $avatar_size, $avatar_folder_dir, $avatar_folder_url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Parse url and get data about URL.
 *
 * @param string $url URL to parse data.
 *
 * @return array Parsed URL data.
 * @since BuddyBoss 1.3.2
 * @since BuddyBoss 3.8.0 Skips avatar images when collecting the page images.
 */
function bboss_core_parse_url( $url ) {

	$parse_url_data = wp_parse_url( $url, PHP_URL_HOST );
	$original_url   = $url;
	$user_agent     = bboss_get_url_preview_user_agent();

	if ( in_array( $parse_url_data, apply_filters( 'bp_core_parse_url_shorten_url_provider', array( 'bit.ly', 'snip.ly', 'rb.gy', 'tinyurl.com', 'tiny.one', 'rotf.lol', 'b.link', '4ubr.short.gy', 'maps.app.goo.gl', '' ) ), true ) ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'stream'  => true,
				'headers' => array(
					'user-agent' => $user_agent,
				),
			)
		);

		if ( ! is_wp_error( $response ) && ! empty( $response['http_response']->get_response_object()->url ) && $response['http_response']->get_response_object()->url !== $url ) {
			$new_url = $response['http_response']->get_response_object()->url;
			if ( filter_var( $new_url, FILTER_VALIDATE_URL ) ) {
				$url = $new_url;
			}
		}

		if ( $original_url === $url ) {
			// Stop at the first response so the Location header reflects the redirect.
			// wp_safe_remote_get() also refuses private and loopback addresses.
			$redirect_response = wp_safe_remote_get(
				$url,
				array(
					'redirection' => 0,
					'headers'     => array(
						'user-agent' => $user_agent,
					),
				)
			);

			if ( ! is_wp_error( $redirect_response ) ) {
				$new_url = wp_remote_retrieve_header( $redirect_response, 'location' );
				if ( is_array( $new_url ) ) {
					$new_url = reset( $new_url );
				}
				$new_url = trim( (string) $new_url );
				if ( filter_var( $new_url, FILTER_VALIDATE_URL ) ) {
					$url = $new_url;
				}
			}
		}
	}

	$cache_key = 'bb_oembed_' . md5( maybe_serialize( $url ) );

	// get transient data for url.
	$parsed_url_data = get_transient( $cache_key );
	if ( ! empty( $parsed_url_data ) ) {
		return $parsed_url_data;
	}

	$parsed_url_data = array();

	if ( strstr( $url, site_url() ) && ( strstr( $url, 'download_document_file' ) || strstr( $url, 'download_media_file' ) || strstr( $url, 'download_video_file' ) ) ) {
		return array();
	}

	$embed_code = '';
	$oembed_obj = _wp_oembed_get_object();
	$discover   = apply_filters( 'bb_oembed_discover_support', false, $url );
	$is_oembed  = $oembed_obj->get_data( $url, array( 'discover' => $discover ) );

	if ( $is_oembed ) {
		$embed_code = wp_oembed_get( $url, array( 'discover' => $discover ) );
	}

	// Fetch the oembed code for URL.
	if ( ! empty( $embed_code ) ) {
		$parsed_url_data['title']       = ' ';
		$parsed_url_data['description'] = $embed_code;
		$parsed_url_data['images']      = '';
		$parsed_url_data['error']       = '';
		$parsed_url_data['wp_embed']    = true;
	} else {
		$args = array( 'user-agent' => $user_agent );

		if ( bboss_is_same_site_url( $url ) ) {
			if ( ! bboss_enable_private_network() ) {
				// Add the custom header with the JWT token.
				$args['headers'] = array(
					'bb-preview-token' => bboss_create_jwt(
						array(
							'url' => $url,
							'iat' => time(),
							'exp' => time() + 120, // Token validity 2 minutes.
						)
					),
				);
			}
			$args['sslverify'] = apply_filters( 'https_local_ssl_verify', false ); // Same-site request (checked above).
		}

		// safely get URL and response body.
		$response = wp_safe_remote_get( $url, $args );
		$body     = wp_remote_retrieve_body( $response );

		// if response is not empty.
		if ( ! is_wp_error( $body ) && ! empty( $body ) ) {

			// Load HTML to DOM Object.
			$dom = new DOMDocument();
			@$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );

			$meta_tags   = array();
			$images      = array();
			$description = '';
			$title       = '';

			$xpath       = new DOMXPath( $dom );
			$query       = '//*/meta[starts-with(@property, \'og:\')]';
			$metas_query = $xpath->query( $query );
			foreach ( $metas_query as $meta ) {
				$property    = $meta->getAttribute( 'property' );
				$content     = $meta->getAttribute( 'content' );
				$meta_tags[] = array( $property, $content );
			}

			if ( is_array( $meta_tags ) && ! empty( $meta_tags ) ) {
				foreach ( $meta_tags as $tag ) {
					if ( is_array( $tag ) && ! empty( $tag ) ) {
						if ( $tag[0] == 'og:title' ) {
							$title = $tag[1];
						}
						if ( $tag[0] == 'og:description' || 'description' === strtolower( $tag[0] ) ) {
							$description = html_entity_decode( $tag[1], ENT_QUOTES, 'utf-8' );
						}
						if ( $tag[0] == 'og:image' ) {
							$images[] = $tag[1];
						}
					}
				}
			}

			// Parse DOM to get Title.
			if ( empty( $title ) ) {
				$nodes = $dom->getElementsByTagName( 'title' );
				$title = $nodes && $nodes->length > 0 ? $nodes->item( 0 )->nodeValue : '';
			}

			// Parse DOM to get Meta Description.
			if ( empty( $description ) ) {
				$metas = $dom->getElementsByTagName( 'meta' );
				for ( $i = 0; $i < $metas->length; $i ++ ) {
					$meta = $metas->item( $i );
					if ( 'description' === $meta->getAttribute( 'name' ) ) {
						$description = $meta->getAttribute( 'content' );
						break;
					}
				}
			}

			// Parse DOM to get Images.
			$image_elements = $dom->getElementsByTagName( 'img' );
			for ( $i = 0; $i < $image_elements->length; $i ++ ) {
				$image = $image_elements->item( $i );
				$src   = $image->getAttribute( 'src' );

				// Skip avatars (get_avatar() and BuddyBoss avatars carry an "avatar" class token),
				// so a member photo is not used as the preview image when the page has no og:image.
				if ( preg_match( '/(^|\s)avatar(\s|$)/i', $image->getAttribute( 'class' ) ) ) {
					continue;
				}

				if ( filter_var( $src, FILTER_VALIDATE_URL ) ) {
					$images[] = $src;
				}
			}

			if ( ! empty( $description ) && '' === trim( $title ) ) {
				$title = $description;
			}

			if ( ! empty( $title ) && '' === trim( $description ) ) {
				$description = $title;
			}

			if ( ! empty( $title ) ) {
				$parsed_url_data['title'] = $title;
			}

			if ( ! empty( $description ) ) {
				$parsed_url_data['description'] = $description;
			}

			if ( ! empty( $images ) ) {
				$parsed_url_data['images'] = $images;
			}

			if ( ! empty( $title ) || ! empty( $description ) || ! empty( $images ) ) {
				$parsed_url_data['error'] = '';
			}
		}
	}

	if ( ! empty( $parsed_url_data ) ) {
		// set the transient.
		set_transient( $cache_key, $parsed_url_data, DAY_IN_SECONDS );
	}

	/**
	 * Filters parsed URL data.
	 *
	 * @since BuddyBoss 1.3.2
	 * @param array $parsed_url_data Parse URL data.
	 */
	return apply_filters( 'bp_core_parse_url', $parsed_url_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_parse_url' ) && ! function_exists( 'bp_core_parse_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_parse_url()}.
	 *
	 * @deprecated Use bboss_core_parse_url() instead.
	 */
	function bp_core_parse_url( $url ) {
		return bboss_core_parse_url( $url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Format file size units
 *
 * @param int    $bytes
 * @param bool   $unit_label
 * @param string $type
 *
 * @return string
 * @since BuddyBoss 1.3.5
 */
function bboss_core_format_size_units( $bytes, $unit_label = false, $type = '' ) {

	if ( $bytes > 0 && ! $unit_label ) {
		if ( 'GB' === $type ) {
			return $bytes / 1073741824;
		} elseif ( 'MB' === $type ) {
			return $bytes / 1048576;
		} elseif ( 'KB' === $type ) {
			return $bytes / 1024;
		} else {
			return $bytes;
		}
	}

	if ( empty( $type ) ) {
		if ( $bytes >= 1073741824 ) {
			$bytes = number_format( ( $bytes / 1073741824 ), 2, '.', '' ) . ' GB';
		} elseif ( $bytes >= 1048576 ) {
			$bytes = number_format( ( $bytes / 1048576 ), 2, '.', '' ) . ' MB';
		} elseif ( $bytes >= 1024 ) {
			$bytes = number_format( ( $bytes / 1024 ), 2, '.', '' ) . ' KB';
		} elseif ( $bytes > 1 ) {
			$bytes = $bytes . ' bytes';
		} elseif ( $bytes == 1 ) {
			$bytes = $bytes . ' byte';
		} else {
			$bytes = '0' . ' bytes';
		}
	} elseif ( 'GB' === $type ) {
		$bytes = number_format( ( $bytes / 1073741824 ), 2, '.', '' ) . ' GB';
	} elseif ( 'MB' === $type ) {
		$bytes = number_format( ( $bytes / 1048576 ), 2, '.', '' ) . ' MB';
	} elseif ( 'KB' === $type ) {
		$bytes = number_format( ( $bytes / 1024 ), 2, '.', '' ) . ' KB';
	} elseif ( 'bytes' === $type ) {
		$bytes = $bytes . ' bytes';
	} elseif ( 1 === $bytes ) {
		$bytes = $bytes . ' byte';
	} else {
		$bytes = '0' . ' bytes';
	}

	return $bytes;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_format_size_units' ) && ! function_exists( 'bp_core_format_size_units' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_format_size_units()}.
	 *
	 * @deprecated Use bboss_core_format_size_units() instead.
	 */
	function bp_core_format_size_units( $bytes, $unit_label = false, $type = '' ) {
		return bboss_core_format_size_units( $bytes, $unit_label, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether or not profile field is hidden.
 *
 * @since BuddyBoss 1.4.7
 *
 * @param int $field_id ID for the profile field.
 *
 * @return bool Whether or not profile field is hidden.
 */
function bboss_core_hide_display_name_field( $field_id = 0 ) {
	if (
		! function_exists( 'bboss_is_active' )
		|| ! bboss_is_active( 'xprofile' )
		|| empty( $field_id )
	) {
		return false;
	}

	$retval = false;

	// Get the current display settings from BuddyBoss > Settings > Profiles > Display Name Format.
	$current_value = bboss_get_option( 'bp-display-name-format' );

	// If First Name selected then do not add last name field.
	if ( 'first_name' === $current_value && $field_id === bboss_xprofile_lastname_field_id() ) {
		if ( function_exists( 'bboss_hide_last_name' ) && false === bboss_hide_last_name() ) {
			$retval = true;
		}
		// If Nick Name selected then do not add first & last name field.
	} elseif ( 'nickname' === $current_value && $field_id === bboss_xprofile_lastname_field_id() ) {
		if ( function_exists( 'bboss_hide_nickname_last_name' ) && false === bboss_hide_nickname_last_name() ) {
			$retval = true;
		}
	} elseif ( 'nickname' === $current_value && $field_id === bboss_xprofile_firstname_field_id() ) {
		if ( function_exists( 'bboss_hide_nickname_first_name' ) && false === bboss_hide_nickname_first_name() ) {
			$retval = true;
		}
	}

	/**
	 * Filters Hide Display name field.
	 *
	 * @since BuddyBoss 1.4.7
	 *
	 * @param bool $retval   Return value.
	 * @param int  $field_id ID for the profile field.
	 */
	return (bool) apply_filters( 'bp_core_hide_display_name_field', $retval, $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_hide_display_name_field' ) && ! function_exists( 'bp_core_hide_display_name_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_hide_display_name_field()}.
	 *
	 * @deprecated Use bboss_core_hide_display_name_field() instead.
	 */
	function bp_core_hide_display_name_field( $field_id = 0 ) {
		return bboss_core_hide_display_name_field( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the file upload max size in bytes.
 *
 * @return mixed|void
 *
 * @since BuddyBoss 1.4.8
 */
function bboss_core_upload_max_size() {

	static $max_size = - 1;

	if ( $max_size < 0 ) {
		// Start with post_max_size.
		$size = @ini_get( 'post_max_size' );
		$unit = preg_replace( '/[^bkmgtpezy]/i', '', $size ); // Remove the non-unit characters from the size.
		$size = preg_replace( '/[^0-9\.]/', '', $size ); // Remove the non-numeric characters from the size.
		if ( $unit ) {
			$post_max_size = round( $size * pow( 1024, stripos( 'bkmgtpezy', $unit[0] ) ) );
		} else {
			$post_max_size = round( $size );
		}

		if ( $post_max_size > 0 ) {
			$max_size = $post_max_size;
		}

		// If upload_max_size is less, then reduce. Except if upload_max_size is
		// zero, which indicates no limit.
		$size = @ini_get( 'upload_max_filesize' );
		$unit = preg_replace( '/[^bkmgtpezy]/i', '', $size ); // Remove the non-unit characters from the size.
		$size = preg_replace( '/[^0-9\.]/', '', $size ); // Remove the non-numeric characters from the size.
		if ( $unit ) {
			$upload_max = round( $size * pow( 1024, stripos( 'bkmgtpezy', $unit[0] ) ) );
		} else {
			$upload_max = round( $size );
		}
		if ( $upload_max > 0 && $upload_max < $max_size ) {
			$max_size = $upload_max;
		}
	}

	/**
	 * Filters file upload max limit.
	 *
	 * @param mixed $max_size file upload max limit.
	 *
	 * @since BuddyBoss 1.4.8
	 */
	return apply_filters( 'bp_core_upload_max_size', $max_size );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_upload_max_size' ) && ! function_exists( 'bp_core_upload_max_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_upload_max_size()}.
	 *
	 * @deprecated Use bboss_core_upload_max_size() instead.
	 */
	function bp_core_upload_max_size() {
		return bboss_core_upload_max_size();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will return the default fields groups and avatar/cover is enabled or not.
 *
 * @since BuddyBoss 1.5.4
 */
function bboss_core_profile_completion_steps_options() {

	/* Profile Groups and Profile Cover Photo VARS. */
	$options                              = array();
	$options['profile_groups']            = bboss_xprofile_get_groups();
	$options['is_profile_photo_disabled'] = bboss_disable_avatar_uploads();
	$options['is_cover_photo_disabled']   = bboss_disable_cover_image_uploads();

	/**
	 * Filters will return the default fields groups and avatar/cover is enabled or not.
	 *
	 * @param array $options of default Profile Groups and Profile Cover/Photo enabled.
	 *
	 * @since BuddyBoss 1.5.4
	 */
	return apply_filters( 'bp_core_profile_completion_steps_options', $options );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_profile_completion_steps_options' ) && ! function_exists( 'bp_core_profile_completion_steps_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_profile_completion_steps_options()}.
	 *
	 * @deprecated Use bboss_core_profile_completion_steps_options() instead.
	 */
	function bp_core_profile_completion_steps_options() {
		return bboss_core_profile_completion_steps_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function trigger when profile updated. Profile field added/updated/deleted.
 * Deletes Profile Completion Transient here.
 *
 * @since BuddyBoss 1.4.9
 */
function bboss_core_xprofile_update_profile_completion_user_progress( $user_id = '', $posted_field_ids = array(), $errors = array(), $old_values = array(), $new_values = array() ) {

	if ( empty( $user_id ) ) {
		$user_id = get_current_user_id();
	}

	$steps_options      = bboss_core_profile_completion_steps_options();
	$profile_groups     = wp_list_pluck( $steps_options['profile_groups'], 'id' );
	$profile_photo_type = array();

	if ( ! $steps_options['is_profile_photo_disabled'] ) {
		$profile_photo_type[] = 'profile_photo';
	}
	if ( ! $steps_options['is_cover_photo_disabled'] ) {
		$profile_photo_type[] = 'cover_photo';
	}

	// Get logged in user Progress.
	$user_progress_arr = bboss_xprofile_get_user_progress( $profile_groups, $profile_photo_type );
	bboss_update_user_meta( $user_id, 'bp_profile_completion_widgets', $user_progress_arr );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_xprofile_update_profile_completion_user_progress' ) && ! function_exists( 'bp_core_xprofile_update_profile_completion_user_progress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_xprofile_update_profile_completion_user_progress()}.
	 *
	 * @deprecated Use bboss_core_xprofile_update_profile_completion_user_progress() instead.
	 */
	function bp_core_xprofile_update_profile_completion_user_progress( $user_id = '', $posted_field_ids = array(), $errors = array(), $old_values = array(), $new_values = array() ) {
		return bboss_core_xprofile_update_profile_completion_user_progress( $user_id, $posted_field_ids, $errors, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will return the user progress based on the settings you provided.
 *
 * @since BuddyBoss 3.6.1 The photo staleness check compares the cached
 *                              is_uploaded flags against the live avatar and
 *                              cover state instead of against the gravatar
 *                              probe alone, so a stale value in either
 *                              direction triggers one recalculation and a
 *                              consistent value serves the cached meter.
 *
 * @param array $settings set of fieldset selected to show in progress & profile or cover photo selected to show in
 *                        progress.
 *
 * @return array $response user progress based on widget settings.
 */
function bboss_xprofile_get_selected_options_user_progress( $settings ) {

	$profile_groups     = $settings['profile_groups'];
	$profile_photo_type = $settings['profile_photo_type'];
	// Get user profile data if exists.
	$get_user_data = bboss_get_user_meta( get_current_user_id(), 'bp_profile_completion_widgets', true );

	/*
	 * Recalculate only when the cached photo status no longer matches reality.
	 *
	 * The previous check compared bb_validate_gravatar() — false unless
	 * something populated its transient — against the stored is_uploaded flag
	 * (avatar OR gravatar), so every member with an uploaded avatar mismatched
	 * permanently and paid a full recalculation on every widget render, while
	 * a stale 0 (avatar detection unavailable while an offload/CDN plugin was
	 * inactive) never recalculated at all. Compare like for like using cheap
	 * checks only; the outbound gravatar probe stays confined to the
	 * recalculation itself.
	 *
	 * Gravatar boundaries: staleness honors the recalculation's own counting
	 * gate (profile gravatars enabled, non-blank default) before trusting a
	 * cached gravatar, and a newly-countable gravatar (stored 0) is detected
	 * only from a warm probe cache whose headers match the recalculation's
	 * own predicate (200 + Link) — never by probing outbound here, and never
	 * on markers the recalculation would disagree with, which would loop a
	 * full recalculation on every render. A member whose gravatar was never
	 * probed through the avatar render path recalculates on their next
	 * profile/avatar event instead.
	 */
	$bb_pc_stale = false;

	if ( isset( $get_user_data['photo_type']['profile_photo']['is_uploaded'] ) ) {
		$bb_pc_stored_avatar = (bool) $get_user_data['photo_type']['profile_photo']['is_uploaded'];
		$bb_pc_live_avatar   = bboss_get_user_has_avatar( get_current_user_id() );

		// Whether the recalculation is allowed to count a gravatar at all.
		$bb_pc_gravatar_countable = bboss_enable_profile_gravatar() && 'blank' !== get_option( 'avatar_default', 'mystery' );

		if ( $bb_pc_live_avatar && ! $bb_pc_stored_avatar ) {
			// An avatar exists but the cached meter says otherwise.
			$bb_pc_stale = true;
		} elseif ( ! $bb_pc_live_avatar && $bb_pc_stored_avatar ) {
			if ( ! $bb_pc_gravatar_countable ) {
				// Gravatars cannot be counted (same gate the recalculation
				// uses), so a stored 1 with no uploaded avatar is stale —
				// e.g. the admin disabled gravatars after this member's
				// gravatar was counted.
				$bb_pc_stale = true;
			} elseif ( function_exists( 'bboss_validate_gravatar' ) ) {
				// No uploaded avatar, but the cached flag is set — it may be
				// a gravatar, so disambiguate the way the previous check did
				// for exactly this subset.
				$current_user_data = get_userdata( get_current_user_id() );
				if ( $current_user_data && ! bboss_validate_gravatar( $current_user_data->user_email ) ) {
					$bb_pc_stale = true;
				}
			}
		} elseif ( ! $bb_pc_live_avatar && ! $bb_pc_stored_avatar && $bb_pc_gravatar_countable ) {
			// Stored 0 with no uploaded avatar — a gravatar may have become
			// countable since (member added one, or the admin re-enabled
			// gravatars). Consult only the cached probe headers, and fire
			// only when they carry the same "HTTP/1.1 200 OK" + Link markers
			// the recalculation's own probe requires — that guarantees the
			// recalculation agrees and cannot loop back here.
			$current_user_data = get_userdata( get_current_user_id() );
			if ( $current_user_data ) {
				// Same cache key bp_core_fetch_avatar() writes and bb_validate_gravatar() reads.
				$bb_pc_grav_key     = base64_encode( 'https://www.gravatar.com/avatar/' . md5( strtolower( $current_user_data->user_email ) ) . '?d=404' );
				$bb_pc_grav_headers = get_transient( $bb_pc_grav_key );

				if ( is_array( $bb_pc_grav_headers ) && isset( $bb_pc_grav_headers[0] ) && 'HTTP/1.1 200 OK' === $bb_pc_grav_headers[0] ) {
					foreach ( $bb_pc_grav_headers as $bb_pc_grav_header ) {
						if ( is_string( $bb_pc_grav_header ) && 0 === stripos( $bb_pc_grav_header, 'link:' ) ) {
							$bb_pc_stale = true;
							break;
						}
					}
				}
			}
		}
	}

	if ( ! $bb_pc_stale && isset( $get_user_data['photo_type']['cover_photo']['is_uploaded'] ) ) {
		$bb_pc_stored_cover = (bool) $get_user_data['photo_type']['cover_photo']['is_uploaded'];
		$bb_pc_stale        = ( (bool) bboss_attachments_get_user_has_cover_image( get_current_user_id() ) !== $bb_pc_stored_cover );
	}

	if ( $bb_pc_stale ) {
		bboss_core_xprofile_update_profile_completion_user_progress();
	}

	// Get logged in user Progress.
	$get_user_data = bboss_get_user_meta( get_current_user_id(), 'bp_profile_completion_widgets', true );
	if ( ! $get_user_data ) {
		bboss_core_xprofile_update_profile_completion_user_progress();
		$get_user_data = bboss_get_user_meta( get_current_user_id(), 'bp_profile_completion_widgets', true );
	}

	$response                     = array();
	$response['photo_type']       = array();
	$response['groups']           = array();
	$response['total_fields']     = 0;
	$response['completed_fields'] = 0;
	$total_count                  = 0;
	$total_completed_count        = 0;

	if ( ! empty( $profile_photo_type ) ) {
		foreach ( $profile_photo_type as $option ) {
			if ( 'profile_photo' === $option && isset( $get_user_data['photo_type'] ) && isset( $get_user_data['photo_type']['profile_photo'] ) ) {
				$response['photo_type']['profile_photo'] = $get_user_data['photo_type']['profile_photo'];
				$total_count                             = ++ $total_count;
				if ( isset( $get_user_data['photo_type']['profile_photo']['is_uploaded'] ) && 1 === (int) $get_user_data['photo_type']['profile_photo']['is_uploaded'] ) {
					$total_completed_count = ++ $total_completed_count;
				}
			} elseif ( 'cover_photo' === $option && isset( $get_user_data['photo_type'] ) && isset( $get_user_data['photo_type']['cover_photo'] ) ) {
				$response['photo_type']['cover_photo'] = $get_user_data['photo_type']['cover_photo'];
				$total_count                           = ++ $total_count;
				if ( isset( $get_user_data['photo_type']['cover_photo']['is_uploaded'] ) && 1 === (int) $get_user_data['photo_type']['cover_photo']['is_uploaded'] ) {
					$total_completed_count = ++ $total_completed_count;
				}
			}
		}
	}

	if ( ! empty( $profile_groups ) ) {
		foreach ( $profile_groups as $group ) {
			if ( isset( $get_user_data['groups'][ $group ] ) ) {
				$response['groups'][ $group ] = $get_user_data['groups'][ $group ];
				$total_count                  = $total_count + (int) $get_user_data['groups'][ $group ]['group_total_fields'];
				if ( isset( $get_user_data['groups'][ $group ]['group_completed_fields'] ) && (int) $get_user_data['groups'][ $group ]['group_completed_fields'] > 0 ) {
					$total_completed_count = $total_completed_count + (int) $get_user_data['groups'][ $group ]['group_completed_fields'];
				}
			}
		}
	}

	if ( $total_count > 0 ) {
		$response['total_fields'] = $total_count;
	}

	if ( $total_completed_count > 0 ) {
		$response['completed_fields'] = $total_completed_count;
	}

	/**
	 * Filters will return the user progress based on the settings you provided.
	 *
	 * @param array $response           user progress array.
	 * @param array $profile_groups     user profile groups.
	 * @param array $profile_photo_type user profile photo/cover data.
	 * @param array $get_user_data      user profile cached data.
	 *
	 * @since BuddyBoss 1.5.4
	 */
	return apply_filters( 'bp_xprofile_get_selected_options_user_progress', $response, $profile_groups, $profile_photo_type, $get_user_data );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_selected_options_user_progress' ) && ! function_exists( 'bp_xprofile_get_selected_options_user_progress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_selected_options_user_progress()}.
	 *
	 * @deprecated Use bboss_xprofile_get_selected_options_user_progress() instead.
	 */
	function bp_xprofile_get_selected_options_user_progress( $settings ) {
		return bboss_xprofile_get_selected_options_user_progress( $settings );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function trigger when admin make an profile field or settings changes on backend.
 *
 * @since BuddyBoss 1.5.4
 */
function bboss_core_xprofile_clear_all_user_progress_cache() {

	delete_metadata(
		'user',        // the meta type.
		0,             // this doesn't actually matter in this call.
		'bp_profile_completion_widgets', // the meta key to be removed everywhere.
		'',            // this also doesn't actually matter in this call.
		true           // tells the function "yes, please remove them all".
	);

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_xprofile_clear_all_user_progress_cache' ) && ! function_exists( 'bp_core_xprofile_clear_all_user_progress_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_xprofile_clear_all_user_progress_cache()}.
	 *
	 * @deprecated Use bboss_core_xprofile_clear_all_user_progress_cache() instead.
	 */
	function bp_core_xprofile_clear_all_user_progress_cache() {
		return bboss_core_xprofile_clear_all_user_progress_cache();
	}
}
// @bbwt-com-end compat-layer


/**
 * Build a search leg's WHERE clause without inlining a match set the size of the member table.
 *
 * Every search leg in this codebase resolves its matches in PHP - it has to, because the
 * visibility filters run over them - and then spells the survivors out as `IN ( … )`. On a term
 * that matches most of the community that is a statement measured in hundreds of kilobytes: the
 * member directory sent 140,698 ids across two OR'd lists in one 824 KB statement to exclude a
 * grand total of ONE member.
 *
 * The survivors and the removals describe the same set, so the clause is built from whichever of
 * the two is smaller. Where the removals win, the match set is named by the subquery that produced
 * it rather than by its ids, and only the removals are spelled out. The visibility filters are what
 * make this worth doing: they are built to remove the few members who restricted something, so the
 * removals are normally a handful and the survivors are nearly everybody.
 *
 * Never worse than the inclusive list, by construction - when the removals are NOT the smaller
 * half, or no subquery is available to stand in for the match set, the inclusive list is what comes
 * back. The clause is parenthesised because callers OR these legs together, and `A AND B OR C AND D`
 * is only correct by SQL's precedence rules; spelling it out removes the question.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $column           Qualified column the clause tests, e.g. `u.ID`.
 * @param array  $matched_user_ids Ids the producer matched, BEFORE visibility filtering.
 * @param array  $kept_user_ids    Ids that survived visibility filtering.
 * @param string $match_subquery   Optional. A prepared SELECT returning the same ids as
 *                                 $matched_user_ids. Without it the inclusive list is used.
 * @return string WHERE clause. `IN (NULL)` - which matches nothing - when nothing survived.
 */
function bboss_core_get_search_match_clause( $column, $matched_user_ids, $kept_user_ids, $match_subquery = '' ) {
	$kept = array_values( array_unique( array_filter( array_map( 'intval', (array) $kept_user_ids ) ) ) );

	// Nothing survived the visibility filter: the leg must match nobody. This is the shape the
	// released code used for an empty match set and callers already OR it with their other legs.
	if ( empty( $kept ) ) {
		return $column . ' IN (NULL)';
	}

	$matched = array_values( array_unique( array_filter( array_map( 'intval', (array) $matched_user_ids ) ) ) );

	// array_flip + isset rather than array_diff(): this runs on sets the size of the member table
	// and array_diff() sorts and string-casts both operands. The lookup is O(n) and the whole point
	// of the exercise is to stop paying member-table-sized costs on an anonymous request.
	$keep_lookup = array_flip( $kept );
	$removed     = array();

	foreach ( $matched as $matched_user_id ) {
		if ( ! isset( $keep_lookup[ $matched_user_id ] ) ) {
			$removed[] = $matched_user_id;
		}
	}

	// Below the threshold the inclusive list is already small enough to be a non-issue, and it is
	// what every released version of these legs emitted. Leaving it alone there keeps the rewritten
	// shape - and the planner's subquery - off the overwhelming majority of searches, which match a
	// handful of members; the rewrite then applies only where the list was the actual problem.
	/**
	 * Filters how many surviving ids a search leg may spell out before the clause is inverted.
	 *
	 * At or below this many ids the clause stays the inclusive `IN ( … )` list every released
	 * version emitted. Above it, the match set is named by the subquery that produced it and only
	 * the removals are listed - which is a large win exactly when the list is large, and pointless
	 * churn when it is not.
	 *
	 * Raising this is how a site opts back out of the rewrite; 0 applies it to every leg.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param int    $inline_limit Maximum surviving ids to inline. Default 1000.
	 * @param string $column       Qualified column the clause tests, e.g. `u.ID`.
	 */
	$inline_limit = (int) apply_filters( 'bb_core_search_match_clause_inline_limit', 1000, $column );

	if ( '' === $match_subquery || count( $kept ) <= $inline_limit || count( $removed ) >= count( $kept ) ) {
		return $column . ' IN (' . implode( ',', $kept ) . ')';
	}

	if ( empty( $removed ) ) {
		return '( ' . $column . ' IN ( ' . $match_subquery . ' ) )';
	}

	return '( ' . $column . ' IN ( ' . $match_subquery . ' ) AND ' . $column . ' NOT IN ( ' . implode( ',', $removed ) . ' ) )';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_search_match_clause' ) && ! function_exists( 'bb_core_get_search_match_clause' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_search_match_clause()}.
	 *
	 * @deprecated Use bboss_core_get_search_match_clause() instead.
	 */
	function bb_core_get_search_match_clause( $column, $matched_user_ids, $kept_user_ids, $match_subquery = '' ) {
		return bboss_core_get_search_match_clause( $column, $matched_user_ids, $kept_user_ids, $match_subquery );
	}
}
// @bbwt-com-end compat-layer


/**
 * When search_terms are passed to BBoss_User_Query, search against xprofile fields.
 *
 * @since BuddyBoss 1.6.3
 *
 * @param array         $sql   Clauses in the user_id SQL query.
 * @param BBoss_User_Query $query User query object.
 * @return array
 */
function bboss_xprofile_search_bp_user_query_search_first_last_nickname( $sql, BBoss_User_Query $query ) {

	global $wpdb;
	if ( empty( $query->query_vars['search_terms'] ) || empty( $sql['where']['search'] ) ) {
		return $sql;
	}

	$bp                 = bboss();
	$search_terms_clean = bboss_esc_like( wp_kses_normalize_entities( $query->query_vars['search_terms'] ) );
	if ( 'left' === $query->query_vars['search_wildcard'] ) {
		$search_terms_nospace = '%' . $search_terms_clean;
		$search_terms_space   = '%' . $search_terms_clean . ' %';
	} elseif ( 'right' === $query->query_vars['search_wildcard'] ) {
		$search_terms_nospace = $search_terms_clean . '%';
		$search_terms_space   = '% ' . $search_terms_clean . '%';
	} else {
		$search_terms_nospace = '%' . $search_terms_clean . '%';
		$search_terms_space   = '%' . $search_terms_clean . '%';
	}

	// Get the firstname,last and nickname field id.
	$firstname_field_id = bboss_xprofile_firstname_field_id();
	$last_field_id      = bboss_xprofile_lastname_field_id();
	$nickname_field_id  = bboss_xprofile_nickname_field_id();

	// Get the current display settings from BuddyBoss > Settings > Profiles > Display Name Format.
	$current_value  = bboss_get_option( 'bp-display-name-format' );
	$enabled_fields = array();

	// If First Name selected then do not add last name field.
	if ( 'first_name' === $current_value ) {
		$enabled_fields['first_name'] = bboss_xprofile_firstname_field_id();
		$enabled_fields['nickname']   = bboss_xprofile_nickname_field_id();
		if ( ! empty( bboss_hide_last_name() ) ) {
			$enabled_fields['lastname'] = bboss_xprofile_lastname_field_id();
		}
		// If Nick Name selected then do not add first & last name field.
	} elseif ( 'nickname' === $current_value ) {
		$enabled_fields['nickname'] = bboss_xprofile_nickname_field_id();
		if ( ! empty( bboss_hide_nickname_first_name() ) ) {
			$enabled_fields['first_name'] = bboss_xprofile_firstname_field_id();
		}
		if ( ! empty( bboss_hide_last_name() ) ) {
			$enabled_fields['lastname'] = bboss_xprofile_lastname_field_id();
		}
	} else {
		$enabled_fields['first_name'] = bboss_xprofile_firstname_field_id();
		$enabled_fields['lastname']   = bboss_xprofile_lastname_field_id();
		$enabled_fields['nickname']   = bboss_xprofile_nickname_field_id();
	}

	// Bound, never interpolated. bp_esc_like() escapes the LIKE wildcards `%` and `_`; it does NOT
	// escape quotes, so spelling the term into the statement let a single quote in a member's search
	// close the string literal early - an at-mention autocomplete is reachable by any logged-in
	// member, and bp_core_get_suggestions() is where this leg is registered. The placeholders carry
	// the same three values per enabled field, in the same order, so the clause is unchanged.
	$where_condition = array();
	$where_values    = array();
	if ( ! empty( $enabled_fields ) ) {
		foreach ( $enabled_fields as $field_name => $field_id ) {
			$where_condition[] = ' ( ( field_id = %d ) AND ( value LIKE %s OR value LIKE %s ) )';
			$where_values[]    = (int) $field_id;
			$where_values[]    = $search_terms_nospace;
			$where_values[]    = $search_terms_space;
		}
	}

	// No enabled name field means no clause to build; returning here avoids emitting a statement
	// that ends in a bare `WHERE`.
	if ( empty( $where_condition ) ) {
		return $sql;
	}

	$where_sql = implode( ' OR ', $where_condition );

	// Combine the core search (against wp_users) into a single OR clause with the xprofile_data search.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- search must read current values.
	$matched_user_ids = $wpdb->get_col(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the clause is built from the literal placeholder strings above; the table name is trusted and every user value is bound via $where_values.
			"SELECT DISTINCT user_id FROM {$bp->profile->table_name_data} WHERE " . $where_sql,
			$where_values
		)
	);

	// Checked profile fields based on privacy settings of particular user while searching.
	if ( ! empty( $matched_user_ids ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- search must read current values.
		$matched_user_data = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the clause is built from the literal placeholder strings above; the table name is trusted and every user value is bound via $where_values.
				"SELECT user_id, field_id FROM {$bp->profile->table_name_data} WHERE " . $where_sql,
				$where_values
			)
		);

		$matched_user_ids = bboss_xprofile_filter_field_search_matches( $matched_user_ids, $matched_user_data );
	}

	// Not rewritten the way the two member-directory legs are. That rewrite names the match set by
	// the subquery that produced it, and this leg's clause is a prepared statement, so reusing it
	// would mean threading its bound values through a second prepare(). The inversion is a
	// performance change rather than a correctness one, so it is left to a separate pass.
	if ( ! empty( $matched_user_ids ) ) {
		// Cast before inlining: these are ids read back from the database, and the list is spliced
		// into the clause rather than bound.
		$matched_user_ids = array_map( 'intval', (array) $matched_user_ids );

		$search_core            = $sql['where']['search'];
		$search_combined        = " ( u.{$query->uid_name} IN (" . implode( ',', $matched_user_ids ) . ") OR {$search_core} )";
		$sql['where']['search'] = $search_combined;
	}

	return $sql;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_search_bp_user_query_search_first_last_nickname' ) && ! function_exists( 'bb_xprofile_search_bp_user_query_search_first_last_nickname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_search_bp_user_query_search_first_last_nickname()}.
	 *
	 * @deprecated Use bboss_xprofile_search_bp_user_query_search_first_last_nickname() instead.
	 */
	function bb_xprofile_search_bp_user_query_search_first_last_nickname( $sql, BBoss_User_Query $query ) {
		return bboss_xprofile_search_bp_user_query_search_first_last_nickname( $sql, $query );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check given directory is empty or not.
 *
 * @since BuddyBoss 1.7.0
 *
 * @param string $dir The directory path.
 *
 * @return bool|null True if empty, false if not empty, null if directory does not exist.
 */
function bboss_core_is_empty_directory( $dir ) {
	if ( ! is_dir( $dir ) ) {
		// Directory does not exist.
		return null;
	}
	$handle = opendir( $dir );
	if ( false === $handle ) {
		return true;
	}

	while ( ( $entry = readdir( $handle ) ) !== $entry ) {
		if ( '.' !== $entry && '..' !== $entry ) {
			closedir( $handle );

			return false;
		}
	}
	closedir( $handle );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_is_empty_directory' ) && ! function_exists( 'bp_core_is_empty_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_is_empty_directory()}.
	 *
	 * @deprecated Use bboss_core_is_empty_directory() instead.
	 */
	function bp_core_is_empty_directory( $dir ) {
		return bboss_core_is_empty_directory( $dir );
	}
}
// @bbwt-com-end compat-layer


/**
 * Regenerate attachment thumbnails
 *
 * @param int $attachment_id Attachment ID.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_core_regenerate_attachment_thumbnails( $attachment_id ) {

	/**
	 * Action to perform before regenerating attachment thumbnails.
	 *
	 * @since BuddyBoss 1.8.7
	 */
	do_action( 'bp_core_before_regenerate_attachment_thumbnails' );

	if ( function_exists( 'wp_get_original_image_path' ) ) {
		$fullsizepath = wp_get_original_image_path( $attachment_id );
	} else {
		$fullsizepath = get_attached_file( $attachment_id );
	}

	// wp_generate_attachment_metadata() calls wp_read_video_metadata() and wp_read_audio_metadata() for video and audio files.
	if ( ! function_exists( 'wp_read_video_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
	}
	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$new_metadata = wp_generate_attachment_metadata( $attachment_id, $fullsizepath );
	wp_update_attachment_metadata( $attachment_id, $new_metadata );

	/**
	 * Action to perform after regenerating attachment thumbnails.
	 *
	 * @since BuddyBoss 1.8.7
	 */
	do_action( 'bp_core_after_regenerate_attachment_thumbnails' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_regenerate_attachment_thumbnails' ) && ! function_exists( 'bp_core_regenerate_attachment_thumbnails' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_regenerate_attachment_thumbnails()}.
	 *
	 * @deprecated Use bboss_core_regenerate_attachment_thumbnails() instead.
	 */
	function bp_core_regenerate_attachment_thumbnails( $attachment_id ) {
		return bboss_core_regenerate_attachment_thumbnails( $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function which remove the temporary created directory.
 *
 * @param string $directory Directory to remove.
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_core_remove_temp_directory( $directory = '' ) {
	if ( is_dir( $directory ) ) {
		$objects = scandir( $directory );
		foreach ( $objects as $object ) {
			if ( '.' !== $object && '..' !== $object ) {
				if ( 'dir' === filetype( $directory . '/' . $object ) ) {
					bboss_core_remove_temp_directory( $directory . '/' . $object );
				} else {
					wp_delete_file( $directory . '/' . $object );
				}
			}
		}
		reset( $objects );
		rmdir( $directory ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- recursive removal of the plugin's own temporary directory inside uploads.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_remove_temp_directory' ) && ! function_exists( 'bp_core_remove_temp_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_remove_temp_directory()}.
	 *
	 * @deprecated Use bboss_core_remove_temp_directory() instead.
	 */
	function bp_core_remove_temp_directory( $directory = '' ) {
		return bboss_core_remove_temp_directory( $directory );
	}
}
// @bbwt-com-end compat-layer


/**
 * Symlink Generator
 *
 * @since BuddyBoss 1.7.0
 *
 * @param string $type            Item Type ( media, document, video ).
 * @param object $item            Item Object( Media, Document, Video ).
 * @param string $size            Image Size.
 * @param array  $file            Array of file relative path, width, and height.
 * @param string $output_file_src Absolute path of the site.
 * @param string $attachment_path Symbolising path to generate.
 */
function bboss_core_symlink_generator( $type, $item, $size, $file, $output_file_src, string $attachment_path ) {

	if ( true === bboss_check_server_disabled_symlink() ) {
		return;
	}

	if ( empty( $type ) || empty( $item ) ) {
		return;
	}

	if ( ! bboss_is_active( 'media' ) ) {
		return;
	}

	$key           = '';
	$sym_path      = '';
	$filename      = '';
	$attachment_id = $item->attachment_id;

	switch ( $type ) {
		case 'media':
			$key      = 'bb_media_symlink_type';
			$sym_path = bboss_media_symlink_path();
			$filename = md5( $item->id . $attachment_id . $item->privacy . $size );
			if ( $item->group_id > 0 && bboss_is_active( 'groups' ) ) {
				$group_object = bboss_groups_get_group( $item->group_id );
				$group_status = bboss_get_group_status( $group_object );
				$filename     = md5( $item->id . $attachment_id . $group_status . $item->privacy . $size );
			}
			break;
		// @bbwt-com-start addons-media
		case 'document':
			$key      = 'bb_document_symlink_type';
			$sym_path = bp_document_symlink_path();
			$filename = md5( $item->id . $attachment_id . $item->privacy . $size );
			if ( $item->group_id > 0 && bboss_is_active( 'groups' ) ) {
				$group_object = bboss_groups_get_group( $item->group_id );
				$group_status = bboss_get_group_status( $group_object );
				$filename     = md5( $item->id . $attachment_id . $group_status . $item->privacy . $size );
			}
			break;
		case 'document_video':
			$key      = 'bb_document_video_symlink_type';
			$sym_path = bp_document_symlink_path();
			$filename = md5( $item->id . $attachment_id . $item->privacy );
			if ( $item->group_id > 0 && bboss_is_active( 'groups' ) ) {
				$group_object = bboss_groups_get_group( $item->group_id );
				$group_status = bboss_get_group_status( $group_object );
				$filename     = md5( $item->id . $attachment_id . $group_status . $item->privacy );
			}
			break;
		case 'video':
			$key      = 'bb_video_symlink_type';
			$sym_path = bb_video_symlink_path();
			$filename = md5( $item->id . $attachment_id . $item->privacy . $size );
			if ( $item->group_id > 0 && bboss_is_active( 'groups' ) ) {
				$group_object = bboss_groups_get_group( $item->group_id );
				$group_status = bboss_get_group_status( $group_object );
				$filename     = md5( $item->id . $attachment_id . $group_status . $item->privacy . $size );
			}
			break;
		case 'video_thumb':
			$key      = 'bb_video_thumb_symlink_type';
			$sym_path = bb_video_symlink_path();
			$filename = md5( $item->id . $attachment_id . $item->privacy . $size );
			if ( $item->group_id > 0 && bboss_is_active( 'groups' ) ) {
				$group_object = bboss_groups_get_group( $item->group_id );
				$group_status = bboss_get_group_status( $group_object );
				$filename     = md5( $item->id . $attachment_id . $group_status . $item->privacy . $size );
			}
			break;
		// @bbwt-com-end addons-media
	}

	if ( file_exists( $output_file_src ) && is_file( $output_file_src ) && ! is_dir( $output_file_src ) && ! file_exists( $attachment_path ) ) {
		if ( ! is_link( $attachment_path ) ) {

			$sym_status = bboss_get_option( $key );

			/*
			 * Symlinks are on but the type was never detected (sites installed before the
			 * add_option hook existed): detect it once per request instead of producing no link.
			 */
			static $bb_symlink_type_checked = false;
			if ( empty( $sym_status ) && ! $bb_symlink_type_checked && bboss_enable_symlinks() && function_exists( 'bboss_media_symlink_validate' ) ) {
				$bb_symlink_type_checked = true;
				bboss_media_symlink_validate( 1 );
				$sym_status = bboss_get_option( $key );
			}

			if ( 'default' === $sym_status ) {
				symlink( $output_file_src, $attachment_path );
			} elseif ( 'relative' === $sym_status ) {
				$tmp = getcwd();
				// Enter the symlink directory itself (inside uploads) so the link target can be relative.
				if ( is_dir( $sym_path ) ) {
					chdir( $sym_path );

					// Callers pass false when the image size is missing.
					if ( ! is_array( $file ) ) {
						$file = array();
					}

					if ( empty( $file['path'] ) ) {
						$file['path'] = get_post_meta( $attachment_id, '_wp_attached_file', true );
						// @bbwt-com-start addons-media
						if ( 'document' === $type ) {
							$is_image         = wp_attachment_is_image( $attachment_id );
							$img_url          = get_attached_file( $attachment_id );
							$meta             = wp_get_attachment_metadata( $attachment_id );
							$img_url_basename = wp_basename( $img_url );
							$upl_dir          = wp_get_upload_dir();

							if ( ! $is_image ) {
								if ( ! empty( $meta['sizes'][ $size ] ) ) {
									$img_url = str_replace( $img_url_basename, $meta['sizes'][ $size ]['file'], $img_url );
								} elseif ( ! empty( $meta['sizes']['full']['file'] ) ) {
									$img_url = str_replace( $img_url_basename, $meta['sizes']['full']['file'], $img_url );
								}
							}
							$file['path'] = str_replace( trailingslashit( $upl_dir['basedir'] ), '', $img_url );
						}
						// @bbwt-com-end addons-media
					}
					$output_file_src = '../../' . $file['path'];

					// Use the same file name the caller checks and serves (includes the extension).
					$filename = wp_basename( $attachment_path );
					if ( file_exists( $output_file_src ) ) {
						symlink( $output_file_src, $filename );
					}
				}
				chdir( $tmp );
			}
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_symlink_generator' ) && ! function_exists( 'bb_core_symlink_generator' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_symlink_generator()}.
	 *
	 * @deprecated Use bboss_core_symlink_generator() instead.
	 */
	function bb_core_symlink_generator( $type, $item, $size, $file, $output_file_src, string $attachment_path ) {
		return bboss_core_symlink_generator( $type, $item, $size, $file, $output_file_src, $attachment_path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete document preview symlinks that point at a directory.
 *
 * In the relative symlink mode, documents without image sizes (for example audio files) used to
 * get a symlink to their uploads month directory instead of the file. A preview symlink never
 * points at a directory, so any such symlink is removed.
 *
 * @since BuddyBoss 3.8.1
 *
 * @return array List of deleted symlink paths.
 */
function bboss_core_delete_directory_symlinks() {
	$deleted = array();

	// Same directory as bp_document_symlink_path(), which is not loaded when documents are inactive.
	$upload_dir = wp_upload_dir();
	$dir        = $upload_dir['basedir'] . '/bb-platform-previews/' . md5( 'bb-documents' );

	if ( is_dir( $dir ) ) {
		$dh = opendir( $dir );
		if ( false !== $dh ) {
			while ( false !== ( $file = readdir( $dh ) ) ) {
				if ( '.' === $file || '..' === $file ) {
					continue;
				}

				$file = $dir . '/' . $file;
				if ( is_link( $file ) && is_dir( $file ) ) {
					wp_delete_file( $file );
					$deleted[] = $file;
				}
			}
			closedir( $dh );
		}
	}

	// Per-site flag: the uploads directory, and so the symlinks, belong to the current site.
	update_option( 'bb_directory_symlinks_deleted', 1 );

	return $deleted;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_delete_directory_symlinks' ) && ! function_exists( 'bb_core_delete_directory_symlinks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_delete_directory_symlinks()}.
	 *
	 * @deprecated Use bboss_core_delete_directory_symlinks() instead.
	 */
	function bb_core_delete_directory_symlinks() {
		return bboss_core_delete_directory_symlinks();
	}
}
// @bbwt-com-end compat-layer


function bboss_core_symlink_absolute_path( $preview_attachment_path, $upload_directory ) {

	$attachment_url = str_replace( $upload_directory['basedir'], $upload_directory['baseurl'], $preview_attachment_path );

	return str_replace( 'uploads/uploads', 'uploads', $attachment_url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_symlink_absolute_path' ) && ! function_exists( 'bb_core_symlink_absolute_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_symlink_absolute_path()}.
	 *
	 * @deprecated Use bboss_core_symlink_absolute_path() instead.
	 */
	function bb_core_symlink_absolute_path( $preview_attachment_path, $upload_directory ) {
		return bboss_core_symlink_absolute_path( $preview_attachment_path, $upload_directory );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return absolute path of the document file.
 *
 * @param $path
 * @since BuddyBoss 1.7.0
 */
function bboss_core_scaled_attachment_path( $attachment_id ) {
	$is_image         = wp_attachment_is_image( $attachment_id );
	$img_url          = get_attached_file( $attachment_id );
	$meta             = wp_get_attachment_metadata( $attachment_id );
	$img_url_basename = wp_basename( $img_url );
	if ( ! $is_image ) {
		if ( ! empty( $meta['sizes']['full'] ) ) {
			$img_url = str_replace( $img_url_basename, $meta['sizes']['full']['file'], $img_url );
		}
	}

	return $img_url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_scaled_attachment_path' ) && ! function_exists( 'bb_core_scaled_attachment_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_scaled_attachment_path()}.
	 *
	 * @deprecated Use bboss_core_scaled_attachment_path() instead.
	 */
	function bb_core_scaled_attachment_path( $attachment_id ) {
		return bboss_core_scaled_attachment_path( $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check is device is IOS.
 *
 * @return bool
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_check_ios_device() {

	$is_ios     = false;
	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$ipod       = ( '' !== $user_agent ? stripos( $user_agent, 'iPod' ) : false );
	$iphone     = ( '' !== $user_agent ? stripos( $user_agent, 'iPhone' ) : false );
	$ipad       = ( '' !== $user_agent ? stripos( $user_agent, 'iPad' ) : false );
	$safari     = bboss_core_get_browser();
	$safari     = ( isset( $safari['name'] ) ? 'Safari' === $safari['b_name'] : false );

	if ( $ipod || $iphone || $ipad || $safari ) {
		$is_ios = true;
	}

	/**
	 * Filter for the check if it's ios devices or not.
	 *
	 * @since BuddyBoss 1.7.0.1
	 */
	return apply_filters( 'bb_check_ios_device', $is_ios );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_ios_device' ) && ! function_exists( 'bb_check_ios_device' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_ios_device()}.
	 *
	 * @deprecated Use bboss_check_ios_device() instead.
	 */
	function bb_check_ios_device() {
		return bboss_check_ios_device();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create a dummy attachment and return the id.
 *
 * @return int|WP_Error
 *
 * @since BuddyBoss 1.7.0
 */
function bboss_core_upload_dummy_attachment() {

	$file          = bboss()->plugin_dir . 'bboss-core/images/suspended-mystery-man.jpg';
	$filename      = basename( $file );
	$upload_file   = wp_upload_bits( $filename, null, file_get_contents( $file ) );
	$attachment_id = 0;
	if ( ! $upload_file['error'] ) {
		$wp_filetype   = wp_check_filetype( $filename, null );
		$attachment    = array(
			'post_mime_type' => $wp_filetype['type'],
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $filename ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);
		$attachment_id = wp_insert_attachment( $attachment, $upload_file['file'] );
		if ( ! is_wp_error( $attachment_id ) ) {
			if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
			}
			$attachment_data = wp_generate_attachment_metadata( $attachment_id, $upload_file['file'] );
			wp_update_attachment_metadata( $attachment_id, $attachment_data );
		}
	}

	return $attachment_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_upload_dummy_attachment' ) && ! function_exists( 'bb_core_upload_dummy_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_upload_dummy_attachment()}.
	 *
	 * @deprecated Use bboss_core_upload_dummy_attachment() instead.
	 */
	function bb_core_upload_dummy_attachment() {
		return bboss_core_upload_dummy_attachment();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function which will return the browser useragent, name, version, platform and pattern.
 *
 * @return array
 *
 * @since BuddyBoss 1.7.2
 */
function bboss_core_get_browser() {

	$u_agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$bname    = 'Unknown';
	$platform = 'Unknown';
	$version  = '';
	$ub       = '';

	// First get the platform?
	if ( preg_match( '/linux/i', $u_agent ) ) {
		$platform = 'linux';
	} elseif ( preg_match( '/macintosh|mac os x/i', $u_agent ) ) {
		$platform = 'mac';
	} elseif ( preg_match( '/windows|win32/i', $u_agent ) ) {
		$platform = 'windows';
	}

	// Next get the name of the useragent yes seperately and for good reason.
	$ub = '';
	if ( preg_match( '/MSIE/i', $u_agent ) && ! preg_match( '/Opera/i', $u_agent ) ) {
		$bname = 'Internet Explorer';
		$ub    = 'MSIE';
	} elseif ( preg_match( '/Firefox/i', $u_agent ) ) {
		$bname = 'Mozilla Firefox';
		$ub    = 'Firefox';
	} elseif ( preg_match( '/Chrome/i', $u_agent ) ) {
		$bname = 'Google Chrome';
		$ub    = 'Chrome';
	} elseif ( preg_match( '/Safari/i', $u_agent ) ) {
		$bname = 'Apple Safari';
		$ub    = 'Safari';
	} elseif ( preg_match( '/Opera/i', $u_agent ) ) {
		$bname = 'Opera';
		$ub    = 'Opera';
	} elseif ( preg_match( '/Netscape/i', $u_agent ) ) {
		$bname = 'Netscape';
		$ub    = 'Netscape';
	}

	// finally get the correct version number.
	$known   = array( 'Version', $ub, 'other' );
	$pattern = '#(?<browser>' . join( '|', $known ) . ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
	if ( ! preg_match_all( $pattern, $u_agent, $matches ) ) {
		// we have no matching number just continue.
	}

	// see how many we have.
	$i = count( $matches['browser'] );
	if ( 1 !== $i ) {
		// we will have two since we are not using 'other' argument yet.
		// see if version is before or after the name.
		if ( strripos( $u_agent, 'Version' ) < strripos( $u_agent, $ub ) ) {
			$version = isset( $matches['version'][0] ) ? $matches['version'][0] : '';
		} else {
			$version = isset( $matches['version'][1] ) ? $matches['version'][1] : '';
		}
	} else {
		$version = isset( $matches['version'][0] ) ? $matches['version'][0] : '';
	}

	// check if we have a number.
	if ( null === $version || '' === $version ) {
		$version = '?';
	}

	return array(
		'userAgent' => $u_agent,
		'name'      => $bname,
		'version'   => $version,
		'platform'  => $platform,
		'pattern'   => $pattern,
		'b_name'    => $ub,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_browser' ) && ! function_exists( 'bb_core_get_browser' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_browser()}.
	 *
	 * @deprecated Use bboss_core_get_browser() instead.
	 */
	function bb_core_get_browser() {
		return bboss_core_get_browser();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check if media record is exist.
 *
 * @param int    $id   media id.
 * @param string $type media type.
 *
 * @since BuddyBoss 1.7.5
 *
 * @return null|array|object|void
 */
function bboss_moderation_get_media_record_by_id( $id, $type ) {
	global $wpdb;

	$record         = array();
	$media_table    = "{$wpdb->base_prefix}bp_media";
	// @bbwt-com-start addons-media
	$document_table = "{$wpdb->base_prefix}bp_document";
	// @bbwt-com-end addons-media

	if ( in_array( $type, array(
		'media',
		// @bbwt-com-start addons-media
		'video',
		// @bbwt-com-end addons-media
	) ) ) {
		$cache_key   = 'bb_' . $type . '_activity_' . $id;
		$cache_group = 'bp_' . $type;
		$record      = wp_cache_get( $cache_key, $cache_group );

		if ( false === $record ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$media_sql = $wpdb->prepare( "SELECT activity_id FROM {$media_table} WHERE id=%d", $id );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, Generic.Formatting.MultipleStatementAlignment.IncorrectWarning
			$record = $wpdb->get_row( $media_sql );
			wp_cache_set( $cache_key, $record, $cache_group );
		}
	}

	// @bbwt-com-start addons-media
	if ( 'document' === $type ) {
		$cache_key = 'bb_document_activity_' . $id;
		$record    = wp_cache_get( $cache_key, 'bp_document' );

		if ( false === $record ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$document_sql = $wpdb->prepare( "SELECT activity_id FROM {$document_table} WHERE id=%d", $id );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, Generic.Formatting.MultipleStatementAlignment.IncorrectWarning
			$record       = $wpdb->get_row( $document_sql );
			wp_cache_set( $cache_key, $record, 'bp_document' );
		}
	}
	// @bbwt-com-end addons-media

	return $record;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_get_media_record_by_id' ) && ! function_exists( 'bb_moderation_get_media_record_by_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_get_media_record_by_id()}.
	 *
	 * @deprecated Use bboss_moderation_get_media_record_by_id() instead.
	 */
	function bb_moderation_get_media_record_by_id( $id, $type ) {
		return bboss_moderation_get_media_record_by_id( $id, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check if suspend record is exist.
 *
 * @param int $id id.
 *
 * @since BuddyBoss 1.7.5
 *
 * @return null|array|object|void
 */
function bboss_moderation_suspend_record_exist( $id ) {
	global $wpdb;

	$record = array();

	if ( ! $id ) {
		return $record;
	}

	$suspend_table = "{$wpdb->base_prefix}bp_suspend";

	$cache_key = 'bb_suspend_' . $id;
	$record    = wp_cache_get( $cache_key, 'bp_moderation' );

	if ( false === $record ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$suspend_record_sql = $wpdb->prepare( "SELECT id,item_id,item_type,reported FROM {$suspend_table} WHERE item_id=%d", $id );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$record = $wpdb->get_row( $suspend_record_sql );
		wp_cache_set( $cache_key, $record, 'bp_moderation' );
	}

	return $record;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_suspend_record_exist' ) && ! function_exists( 'bb_moderation_suspend_record_exist' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_suspend_record_exist()}.
	 *
	 * @deprecated Use bboss_moderation_suspend_record_exist() instead.
	 */
	function bb_moderation_suspend_record_exist( $id ) {
		return bboss_moderation_suspend_record_exist( $id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update suspend data.
 *
 * @param object $moderated_activities Suspend records.
 * @param int    $offset               Pagination object.
 *
 * @since BuddyBoss 1.7.5
 *
 * @return int|mixed
 */
function bboss_moderation_update_suspend_data( $moderated_activities, $offset = 0 ) {
	global $wpdb;

	$suspend_table = "{$wpdb->base_prefix}bp_suspend";

	if ( ! empty( $moderated_activities ) ) {
		foreach ( $moderated_activities as $moderated_activity ) {
			if ( in_array( $moderated_activity->item_type, array(
				'media',
				// @bbwt-com-start addons-media
				'video',
				// @bbwt-com-end addons-media
			) ) ) {
				$media_results = bboss_moderation_get_media_record_by_id( $moderated_activity->item_id, $moderated_activity->item_type );
				if ( ! empty( $media_results ) ) {
					$suspend_record = bboss_moderation_suspend_record_exist( $media_results->activity_id );
					if ( ! empty( $suspend_record ) && 1 === (int) $suspend_record->reported ) {
						$wpdb->update(
							$suspend_table,
							array(
								'item_id'   => $suspend_record->item_id,
								'item_type' => $suspend_record->item_type,
							),
							array( 'id' => $moderated_activity->id )
						);

						$wpdb->update(
							$suspend_table,
							array(
								'item_id'   => $moderated_activity->item_id,
								'item_type' => $moderated_activity->item_type,
							),
							array( 'id' => $suspend_record->id )
						);
					}
				}
			}

			// @bbwt-com-start addons-media
			if ( 'document' === $moderated_activity->item_type ) {
				$document_results = bboss_moderation_get_media_record_by_id( $moderated_activity->item_id, 'document' );
				if ( ! empty( $document_results ) ) {
					$suspend_record = bboss_moderation_suspend_record_exist( $document_results->activity_id );
					if ( ! empty( $suspend_record ) && 1 === (int) $suspend_record->reported ) {
						$wpdb->update(
							$suspend_table,
							array(
								'item_id'   => $suspend_record->item_id,
								'item_type' => $suspend_record->item_type,
							),
							array( 'id' => $moderated_activity->id )
						);

						$wpdb->update(
							$suspend_table,
							array(
								'item_id'   => $moderated_activity->item_id,
								'item_type' => $moderated_activity->item_type,
							),
							array( 'id' => $suspend_record->id )
						);
					}
				}
			}
			// @bbwt-com-end addons-media
			++$offset;
		}
	}

	return $offset;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_update_suspend_data' ) && ! function_exists( 'bb_moderation_update_suspend_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_update_suspend_data()}.
	 *
	 * @deprecated Use bboss_moderation_update_suspend_data() instead.
	 */
	function bb_moderation_update_suspend_data( $moderated_activities, $offset = 0 ) {
		return bboss_moderation_update_suspend_data( $moderated_activities, $offset );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update moderation data on plugin update.
 *
 * @since BuddyBoss 1.7.5
 *
 * @return int|mixed|void
 */
function bboss_moderation_bg_update_moderation_data() {
	global $wpdb;
	$suspend_table = "{$wpdb->base_prefix}bp_suspend";
	$table_exists  = (bool) $wpdb->get_results( "DESCRIBE {$suspend_table}" );

	if ( ! $table_exists ) {
		return;
	}

	$moderated_activities = $wpdb->get_results( "SELECT id,item_id,item_type FROM {$suspend_table} WHERE item_type IN ('media','video','document') GROUP BY id ORDER BY id DESC" );

	if ( ! empty( $moderated_activities ) ) {
		bboss_moderation_update_suspend_data( $moderated_activities, 0 );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_moderation_bg_update_moderation_data' ) && ! function_exists( 'bb_moderation_bg_update_moderation_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_moderation_bg_update_moderation_data()}.
	 *
	 * @deprecated Use bboss_moderation_bg_update_moderation_data() instead.
	 */
	function bb_moderation_bg_update_moderation_data() {
		return bboss_moderation_bg_update_moderation_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get all admin users.
 *
 * @since BuddyBoss 1.7.6
 *
 * @return array
 */
function bboss_get_all_admin_users() {
	$args  = array(
		'role'    => 'administrator',
		'orderby' => 'user_nicename',
		'order'   => 'ASC',
		'fields'  => 'id',
	);
	$users = get_users( $args );
	if ( ! empty( $users ) ) {
		$users = array_map( 'intval', $users );
	}
	return $users;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_all_admin_users' ) && ! function_exists( 'bb_get_all_admin_users' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_all_admin_users()}.
	 *
	 * @deprecated Use bboss_get_all_admin_users() instead.
	 */
	function bb_get_all_admin_users() {
		return bboss_get_all_admin_users();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the symlink function was disabled by server or not.
 *
 * @since BuddyBoss 1.7.6
 *
 * @return bool
 */
function bboss_check_server_disabled_symlink() {
	if ( function_exists( 'ini_get' ) && ini_get( 'disable_functions' ) ) {

		$disabled = explode( ',', ini_get( 'disable_functions' ) );
		$disabled = array_map( 'trim', $disabled );

		if ( ! empty( $disabled ) && in_array( 'symlink', $disabled, true ) ) {
			bboss_update_option( 'bp_media_symlink_support', 0 );
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_server_disabled_symlink' ) && ! function_exists( 'bb_check_server_disabled_symlink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_server_disabled_symlink()}.
	 *
	 * @deprecated Use bboss_check_server_disabled_symlink() instead.
	 */
	function bb_check_server_disabled_symlink() {
		return bboss_check_server_disabled_symlink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current request is a non-feed request type that the RSS feed restriction must leave alone.
 *
 * Decided from how the request is being served, never from the URL text, so a query
 * parameter such as `?x=wp-json` cannot exempt a feed.
 *
 * @since BuddyBoss 3.6.1
 *
 * @return bool True for cron, AJAX, wp-login.php and REST API requests.
 */
function bboss_is_rss_feed_restriction_exempt_request() {
	if ( wp_doing_cron() || wp_doing_ajax() ) {
		return true;
	}

	// The login page must stay reachable (e.g. `redirect_to=/feed/`) or the login redirect loops.
	// SCRIPT_NAME is the script actually executed; $pagenow is not used as it is derived from PHP_SELF, which includes PATH_INFO.
	$script_name = isset( $_SERVER['SCRIPT_NAME'] ) ? wp_basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
	if ( 'wp-login.php' === $script_name ) {
		return true;
	}

	// REST requests are answered by rest_api_loaded() before any feed renders and have their own "Private REST APIs" setting.
	if ( ! empty( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}

	if ( ! get_option( 'permalink_structure' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return false;
	}

	$request_path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	$rest_path    = (string) wp_parse_url( get_rest_url(), PHP_URL_PATH );

	return '' !== $rest_path && 0 === strpos( trailingslashit( $request_path ), trailingslashit( $rest_path ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_rss_feed_restriction_exempt_request' ) && ! function_exists( 'bb_is_rss_feed_restriction_exempt_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_rss_feed_restriction_exempt_request()}.
	 *
	 * @deprecated Use bboss_is_rss_feed_restriction_exempt_request() instead.
	 */
	function bb_is_rss_feed_restriction_exempt_request() {
		return bboss_is_rss_feed_restriction_exempt_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will restrict RSS feed.
 *
 * @since BuddyBoss 1.8.6
 * @since BuddyBoss 3.6.1 Added the `$is_feed` parameter. Exempt requests are detected from the
 *                              request type instead of the URL text, and relative Public RSS Feeds
 *                              entries are matched without the query string.
 *
 * @param bool $is_feed Optional. Whether the parsed main query has already identified a feed request,
 *                      in which case the URL is not inspected. Default false.
 */
function bboss_restricate_rss_feed( $is_feed = false ) {
	if (
		empty( $_SERVER['HTTP_HOST'] ) ||
		empty( $_SERVER['REQUEST_URI'] )
	) {
		return;
	}

	$http_host   = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
	$request_uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$actual_link = ( is_ssl() ? 'https://' : 'http://' ) . $http_host . $request_uri;
	if (
		! $is_feed &&
		strpos( $actual_link, '/feed/' ) === false &&
		strpos( $actual_link, 'feed=' ) === false
	) { // if permalink has ? then need to check with feed=.
		return;
	}

	if ( $is_feed || ! bboss_is_rss_feed_restriction_exempt_request() ) {
		$request_url      = untrailingslashit( $actual_link );
		$exclude_rss_feed = bboss_enable_private_rss_feeds_public_content();

		// Relative entries (URI fragments) are matched without the query string, like the Public Website
		// Content list, so a parameter that merely contains an allowed fragment cannot make a feed public.
		$request_url_without_query = untrailingslashit( explode( '?', $actual_link, 2 )[0] );
		$request_path              = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		if ( '' !== $exclude_rss_feed ) {
			$exclude_arr_rss_feeds = preg_split( "/\r\n|\n|\r/", $exclude_rss_feed );
			$exclude_arr_rss_feeds = array_map( 'trailingslashit', $exclude_arr_rss_feeds );
			if ( ! empty( $exclude_arr_rss_feeds ) && is_array( $exclude_arr_rss_feeds ) ) {
				// Check if current url has slash in the last if not then add because we allow to add
				// feed url like this one - /feed/.
				foreach ( $exclude_arr_rss_feeds as $url ) {
					$check_is_full_url        = filter_var( $url, FILTER_VALIDATE_URL );
					$un_trailing_slash_it_url = untrailingslashit( $url );
					// Check if strict match.
					if ( false !== $check_is_full_url && ( ! empty( $request_url ) && ! empty( $un_trailing_slash_it_url ) && $request_url === $un_trailing_slash_it_url ) ) {
						return;
					} elseif ( false === $check_is_full_url && ! empty( $request_url_without_query ) && ! empty( $un_trailing_slash_it_url ) && strpos( $request_url_without_query, $un_trailing_slash_it_url ) !== false ) {
						$fragments = explode( '/', $request_url_without_query );
						// Allow to view if fragment matched.
						foreach ( $fragments as $fragment ) {
							if ( $fragment === trim( $url, '/' ) ) {
								return;
							}
						}
						// Allow to view if fragment matched with the trailing slash.
						$is_matched_fragment = substr( $request_path, 0, strrpos( $request_path, '/' ) );
						if ( $is_matched_fragment === $url ) {
							return;
						}
						// Allow to view if it's matched the fragment in it's sub pages like /de/pages/pricing pages.
						if ( strpos( trailingslashit( $request_url_without_query ), trailingslashit( $un_trailing_slash_it_url ) ) !== false ) {
							return;
						}
						// Check URL is fully matched without remove trailing slash.
					} elseif ( false !== $check_is_full_url && ( ! empty( $request_url ) && $request_url === $check_is_full_url ) ) {
						return;
					}
				}
			}
		}

		$defaults = array(
			'mode'     => 2,
			'redirect' => $actual_link,
			'root'     => bboss_get_root_domain(),
			'message'  => __( 'Please login to access this website.', 'buddyboss' ),
		);
		bboss_core_no_access( $defaults );
		exit();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_restricate_rss_feed' ) && ! function_exists( 'bb_restricate_rss_feed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_restricate_rss_feed()}.
	 *
	 * @deprecated Use bboss_restricate_rss_feed() instead.
	 */
	function bb_restricate_rss_feed( $is_feed = false ) {
		return bboss_restricate_rss_feed( $is_feed );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether Private Website blocks the current file download for a guest.
 *
 * Document, folder, photo and video downloads are streamed on `init` and exit
 * before bboss_private_network_template_redirect() runs on `template_redirect`,
 * so they need their own check.
 *
 * The `bp_private_network_pre_check` filter is not applied here. Its callbacks are
 * written for page requests (The Events Calendar returns true for any URL with
 * ?ical=1), so downloads use the `bb_is_private_network_download_restricted` filter.
 * The public Content list is page-level and intentionally not applied; site owners
 * can use the new filter instead.
 *
 * @since BuddyBoss 3.6.1
 *
 * @param string $type Download type. Accepts 'document', 'folder', 'photo' or 'video'.
 *
 * @return bool True if the download must be blocked, otherwise false.
 */
function bboss_is_private_network_download_restricted( $type = '' ) {

	// The option stores 1 for a public site, so false means Private Website is on.
	if ( is_user_logged_in() || bboss_enable_private_network() ) {
		return false;
	}

	/**
	 * Filters whether Private Website blocks a guest file download.
	 *
	 * @since BuddyBoss 3.6.1
	 *
	 * @param bool   $restricted Whether the download is blocked. Default true.
	 * @param string $type       Download type: 'document', 'folder', 'photo' or 'video'.
	 */
	return (bool) apply_filters( 'bb_is_private_network_download_restricted', true, $type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_private_network_download_restricted' ) && ! function_exists( 'bb_is_private_network_download_restricted' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_private_network_download_restricted()}.
	 *
	 * @deprecated Use bboss_is_private_network_download_restricted() instead.
	 */
	function bb_is_private_network_download_restricted( $type = '' ) {
		return bboss_is_private_network_download_restricted( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Send a guest to the login page when Private Website blocks a file download.
 *
 * After login, the member returns to the same download URL.
 *
 * @since BuddyBoss 3.6.1
 *
 * @param string $type Download type. Accepts 'document', 'folder', 'photo' or 'video'.
 *
 * @return void
 */
function bboss_private_network_restrict_download( $type = '' ) {
	if ( ! bboss_is_private_network_download_restricted( $type ) ) {
		return;
	}

	bboss_core_no_access(
		array(
			'mode'    => 2,
			'message' => __( 'You must log in to access the page you requested.', 'buddyboss' ),
		)
	);
	exit();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_restrict_download' ) && ! function_exists( 'bb_private_network_restrict_download' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_restrict_download()}.
	 *
	 * @deprecated Use bboss_private_network_restrict_download() instead.
	 */
	function bb_private_network_restrict_download( $type = '' ) {
		return bboss_private_network_restrict_download( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will remove all endpoints as well as exclude specific endpoints which added in admin side.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response Result to send to the client.
 *                                                                   Usually a WP_REST_Response or WP_Error.
 * @param array                                            $handler  Route handler used for the request.
 * @param WP_REST_Request                                  $request  Request used to generate the response.
 *
 * @return WP_REST_Response $response
 */
function bboss_restricate_rest_api( $response, $handler, $request ) {
	// Get current route.
	$current_endpoint = $request->get_route();
	// Add mandatory endpoint here for app which you want to exclude from restriction.
	// ex: /buddyboss-app/auth/v1/jwt/token.
	$default_exclude_endpoint   = array(
		'/buddyboss/v1/signup/form',
		'/buddyboss/v1/signup/(?P<id>[\w-]+)',
		'/buddyboss/v1/signup/activate/(?P<id>[\w-]+)',
		'/buddyboss/v1/settings',
		'/buddyboss/v1/signup',
	);
	$exclude_required_endpoints = apply_filters( 'bb_exclude_endpoints_from_restriction', $default_exclude_endpoint, $current_endpoint );
	// Allow some endpoints which is mandatory for app.
	if ( ! empty( $exclude_required_endpoints ) && in_array( $current_endpoint, $exclude_required_endpoints, true ) ) {
		return $response;
	}

	// Allow endpoints for terms and privacy policy pages.
	if ( '/wp/v2/pages' === $current_endpoint ) {
		$query_params = $request->get_query_params();
		if ( ! empty( $query_params['include'] ) ) {
			$page_ids = bboss_core_get_directory_page_ids();
			// Get terms and privacy policy page IDs.
			$terms       = isset( $page_ids['terms'] ) ? (int) $page_ids['terms'] : false;
			$privacy     = isset( $page_ids['privacy'] ) ? (int) $page_ids['privacy'] : (int) get_option( 'wp_page_for_privacy_policy' );
			$valid_pages = array( $terms, $privacy );
			if ( ! empty( $valid_pages ) ) {
				$matches = array_intersect( $query_params['include'], $valid_pages );
				if ( count( $matches ) === count( $query_params['include'] ) ) {
					return $response;
				}
			}
		}
	}

	if ( ! bboss_is_allowed_endpoint( $current_endpoint ) ) {
		$error_message = esc_html__( 'Only authenticated users can access the REST API.', 'buddyboss' );
		$error         = new WP_Error( 'bb_rest_authorization_required', $error_message, array( 'status' => rest_authorization_required_code() ) );
		$response      = rest_ensure_response( $error );
	}

	return $response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_restricate_rest_api' ) && ! function_exists( 'bb_restricate_rest_api' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_restricate_rest_api()}.
	 *
	 * @deprecated Use bboss_restricate_rest_api() instead.
	 */
	function bb_restricate_rest_api( $response, $handler, $request ) {
		return bboss_restricate_rest_api( $response, $handler, $request );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will check current REST APIs endpoint is allow or not.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $current_endpoint Current endpoint.
 *
 * @return bool true Return true if allow endpoint otherwise return false.
 */
function bboss_is_allowed_endpoint( $current_endpoint ) {
	// The REST prefix is 'wp-json' unless the site changes it with the 'rest_url_prefix' filter.
	$rest_prefix = trim( (string) rest_get_url_prefix(), '/' );
	if ( '' === $rest_prefix ) {
		$rest_prefix = 'wp-json';
	}
	$route             = $current_endpoint;
	$current_endpoint  = trailingslashit( bboss_get_root_domain() ) . $rest_prefix . $current_endpoint;
	$exploded_endpoint = explode( 'wp-json', $current_endpoint );
	if ( 'wp-json' !== $rest_prefix ) {
		// A custom prefix can be a short word that also occurs inside a route, so the route is taken as passed in.
		$exploded_endpoint = array( $route );
	}
	$exclude_endpoints = bboss_enable_private_rest_apis_public_content();
	if ( '' !== $exclude_endpoints ) {
		$exclude_arr_endpoints = preg_split( "/\r\n|\n|\r/", $exclude_endpoints );
		if ( ! empty( $exclude_arr_endpoints ) && is_array( $exclude_arr_endpoints ) ) {
			foreach ( $exclude_arr_endpoints as $endpoints ) {
				if ( ! empty( $endpoints ) ) {
					$endpoints = untrailingslashit( trim( $endpoints ) );
					if ( strpos( $current_endpoint, $endpoints ) !== false ) {
						return true;
					} else {
						if ( strpos( $endpoints, bboss_get_root_domain() ) !== false ) {
							$endpoints = str_replace( trailingslashit( bboss_get_root_domain() ), '', $endpoints );
						}
						if ( 'wp-json' !== $rest_prefix && 0 === strpos( ltrim( $endpoints, '/' ), $rest_prefix . '/' ) ) {
							// Only a leading prefix segment is dropped, never the same letters inside a route.
							$endpoints = substr( ltrim( $endpoints, '/' ), strlen( $rest_prefix ) );
						}
						// Entries saved with the default prefix keep working on a site that changed it later.
						if ( strpos( $endpoints, 'wp-json' ) !== false ) {
							$endpoints = str_replace( 'wp-json', '', $endpoints );
						}
						$endpoints                = str_replace( '//', '/', $endpoints );
						$endpoints                = str_replace( '///', '/', $endpoints );
						$endpoints                = '/' . ltrim( $endpoints, '/' );
						$current_endpoint_allowed = preg_match( '@' . preg_quote( $endpoints, '@' ) . '$@i', end( $exploded_endpoint ) );
						if ( $current_endpoint_allowed ) {
							return true;
						}
					}
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_allowed_endpoint' ) && ! function_exists( 'bb_is_allowed_endpoint' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_allowed_endpoint()}.
	 *
	 * @deprecated Use bboss_is_allowed_endpoint() instead.
	 */
	function bb_is_allowed_endpoint( $current_endpoint ) {
		return bboss_is_allowed_endpoint( $current_endpoint );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default BuddyBoss profile avatar URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $size This parameter specifies whether you'd like the 'full' or 'thumb' avatar. Default: 'full'.
 * @return string Return default BuddyBoss profile avatar URL.
 */
function bboss_get_buddyboss_profile_avatar( $size = 'full' ) {

	$bb_avatar_filename = 'profile-avatar-buddyboss.png';
	if ( 'full' !== $size ) {
		$bb_avatar_filename = 'profile-avatar-buddyboss-50.png';
	}
	/**
	 * Filters default BuddyBoss avatar image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss profile avatar URL.
	 * @param string $size  This parameter specifies whether you'd like the 'full' or 'thumb' avatar.
	 */
	return apply_filters( 'bb_get_buddyboss_profile_avatar', esc_url( bboss()->plugin_url . 'bboss-core/images/' . $bb_avatar_filename ), $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_buddyboss_profile_avatar' ) && ! function_exists( 'bb_get_buddyboss_profile_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_buddyboss_profile_avatar()}.
	 *
	 * @deprecated Use bboss_get_buddyboss_profile_avatar() instead.
	 */
	function bb_get_buddyboss_profile_avatar( $size = 'full' ) {
		return bboss_get_buddyboss_profile_avatar( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default legacy profile avatar URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $size This parameter specifies whether you'd like the 'full' or 'thumb' avatar. Default: 'full'.
 * @return string Return default legacy profile avatar URL.
 */
function bboss_get_legacy_profile_avatar( $size = 'full' ) {

	$legacy_avatar_filename = 'profile-avatar-legacy.png';
	if ( 'full' !== $size ) {
		$legacy_avatar_filename = 'profile-avatar-legacy-50.png';
	}
	/**
	 * Filters default legacy avatar image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss profile avatar URL.
	 * @param string $size  This parameter specifies whether you'd like the 'full' or 'thumb' avatar.
	 */
	return apply_filters( 'bb_get_legacy_profile_avatar', esc_url( bboss()->plugin_url . 'bboss-core/images/' . $legacy_avatar_filename ), $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_legacy_profile_avatar' ) && ! function_exists( 'bb_get_legacy_profile_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_legacy_profile_avatar()}.
	 *
	 * @deprecated Use bboss_get_legacy_profile_avatar() instead.
	 */
	function bb_get_legacy_profile_avatar( $size = 'full' ) {
		return bboss_get_legacy_profile_avatar( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default blank profile avatar URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $size This parameter specifies whether you'd like the 'full' or 'thumb' avatar. Default: 'full'.
 * @return string Return default blank profile avatar URL.
 */
function bboss_get_blank_profile_avatar( $size = 'full' ) {

	$blank_avatar_filename = 'profile-avatar-blank.png';
	if ( 'full' !== $size ) {
		$blank_avatar_filename = 'profile-avatar-blank-50.png';
	}
	/**
	 * Filters default blank avatar image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss profile avatar URL.
	 * @param string $size  This parameter specifies whether you'd like the 'full' or 'thumb' avatar.
	 */
	return apply_filters( 'bb_get_blank_profile_avatar', esc_url( bboss()->plugin_url . 'bboss-core/images/' . $blank_avatar_filename ), $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blank_profile_avatar' ) && ! function_exists( 'bb_get_blank_profile_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blank_profile_avatar()}.
	 *
	 * @deprecated Use bboss_get_blank_profile_avatar() instead.
	 */
	function bb_get_blank_profile_avatar( $size = 'full' ) {
		return bboss_get_blank_profile_avatar( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Has default custom upload avatar?.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return bool True if found the custom profile avatar otherwise false.
 */
function bboss_has_default_custom_upload_profile_avatar() {
	$item_id = 0;
	$retval  = false;
	$avatar  = bboss_core_fetch_avatar(
		array(
			'item_id'   => $item_id,
			'item_type' => null,
			'no_grav'   => true,
			'html'      => false,
			'type'      => 'full',
		)
	);

	if ( false !== strpos( $avatar, '/' . $item_id . '/' ) ) {
		$retval = true;
	}

	// Support WP User Avatar Plugin default avatar image.
	$avatar_option = bboss_get_option( 'avatar_default', 'mystery' );
	if ( 'wp_user_avatar' === $avatar_option ) {
		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'wp-user-avatar/wp-user-avatar.php' ) ) {
			$default_image_id = bboss_get_option( 'avatar_default_wp_user_avatar', '' );
			if ( '' !== $default_image_id ) {
				$image_attributes = wp_get_attachment_image_src( (int) $default_image_id );
				if ( isset( $image_attributes[0] ) && '' !== $image_attributes[0] ) {

					$wp_user_avatar = apply_filters( 'bp_core_avatar_default_local_size', $image_attributes[0] );

					if ( $avatar != $avatar_option ) {
						$retval = true;
					}
				}
			}
		}
	}

	/**
	 * Filters has custom upload avatar image?
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param bool $retval  Whether or not a user has an uploaded avatar.
	 * @param int  $item_id ID of the user being checked.
	 */
	return apply_filters( 'bb_has_default_custom_upload_profile_avatar', $retval, $item_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_default_custom_upload_profile_avatar' ) && ! function_exists( 'bb_has_default_custom_upload_profile_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_default_custom_upload_profile_avatar()}.
	 *
	 * @deprecated Use bboss_has_default_custom_upload_profile_avatar() instead.
	 */
	function bb_has_default_custom_upload_profile_avatar() {
		return bboss_has_default_custom_upload_profile_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default custom cover photo Width and Height.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $component The BuddyPress component concerned ("xprofile" for user or "groups").
 * @return array|bool An associative array containing the advised width and height for the cover photo. False if settings are empty.
 */
function bboss_attachments_get_default_custom_cover_image_dimensions( $component = 'xprofile' ) {
	$cover_dimensions = bboss_attachments_get_cover_image_dimensions( $component );

	if ( ! $cover_dimensions ) {
		$cover_dimensions = array(
			'width'  => 1950,
			'height' => 450,
		);
	}

	return $cover_dimensions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_attachments_get_default_custom_cover_image_dimensions' ) && ! function_exists( 'bb_attachments_get_default_custom_cover_image_dimensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_attachments_get_default_custom_cover_image_dimensions()}.
	 *
	 * @deprecated Use bboss_attachments_get_default_custom_cover_image_dimensions() instead.
	 */
	function bb_attachments_get_default_custom_cover_image_dimensions( $component = 'xprofile' ) {
		return bboss_attachments_get_default_custom_cover_image_dimensions( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default BuddyBoss profile cover URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return string Return default BuddyBoss profile cover URL.
 */
function bboss_get_buddyboss_profile_cover() {
	/**
	 * Filters default cover image.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss profile cover URL.
	 */
	return apply_filters( 'bb_get_buddyboss_profile_cover', esc_url( bboss()->plugin_url . 'bboss-core/images/cover-image.png' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_buddyboss_profile_cover' ) && ! function_exists( 'bb_get_buddyboss_profile_cover' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_buddyboss_profile_cover()}.
	 *
	 * @deprecated Use bboss_get_buddyboss_profile_cover() instead.
	 */
	function bb_get_buddyboss_profile_cover() {
		return bboss_get_buddyboss_profile_cover();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default BuddyBoss group avatar URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $size This parameter specifies whether you'd like the 'full' or 'thumb' avatar. Default: 'full'.
 * @return string Return default BuddyBoss group avatar URL.
 */
function bboss_get_buddyboss_group_avatar( $size = 'full' ) {

	$bb_group_avatar_filename = 'group-avatar-buddyboss.png';
	if ( 'full' !== $size ) {
		$bb_group_avatar_filename = 'group-avatar-buddyboss-50.png';
	}
	/**
	 * Filters to change default BuddyBoss avatar image.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss profile avatar URL.
	 * @param string $size  This parameter specifies whether you'd like the 'full' or 'thumb' avatar.
	 */
	return apply_filters( 'bb_get_buddyboss_group_avatar', esc_url( bboss()->plugin_url . 'bboss-core/images/' . $bb_group_avatar_filename ), $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_buddyboss_group_avatar' ) && ! function_exists( 'bb_get_buddyboss_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_buddyboss_group_avatar()}.
	 *
	 * @deprecated Use bboss_get_buddyboss_group_avatar() instead.
	 */
	function bb_get_buddyboss_group_avatar( $size = 'full' ) {
		return bboss_get_buddyboss_group_avatar( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default legacy group avatar URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $size This parameter specifies whether you'd like the 'full' or 'thumb' avatar. Default: 'full'.
 * @return string Return default legacy group avatar URL.
 */
function bboss_get_legacy_group_avatar( $size = 'full' ) {

	$legacy_group_avatar_filename = 'group-avatar-legacy.png';
	if ( 'full' !== $size ) {
		$legacy_group_avatar_filename = 'group-avatar-legacy-50.png';
	}
	/**
	 * Filters to change default legacy avatar image.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default legacy group avatar URL.
	 * @param string $size  This parameter specifies whether you'd like the 'full' or 'thumb' avatar.
	 */
	return apply_filters( 'bb_get_legacy_group_avatar', esc_url( bboss()->plugin_url . 'bboss-core/images/' . $legacy_group_avatar_filename ), $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_legacy_group_avatar' ) && ! function_exists( 'bb_get_legacy_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_legacy_group_avatar()}.
	 *
	 * @deprecated Use bboss_get_legacy_group_avatar() instead.
	 */
	function bb_get_legacy_group_avatar( $size = 'full' ) {
		return bboss_get_legacy_group_avatar( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default custom avatars for Profile and Group.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $object The object to get the settings for ("user" for user or "group").
 * @param string $size   This parameter specifies whether you'd like the 'full' or smaller 'thumb' avatar. Default: 'thumb'.
 * @return string Return avatar URL if found the custom default avatar otherwise false.
 */
function bboss_get_default_custom_avatar( $object = 'user', $size = 'thumb' ) {
	$avatar_dir = 'avatars';
	if ( 'group' === $object ) {
		$avatar_dir = 'group-avatars';
	}

	$item_id          = 0;
	$scheme           = null;
	$avatar_loc       = new stdClass();
	$avatar_loc->path = trailingslashit( bboss_core_avatar_upload_path() );
	$avatar_loc->url  = trailingslashit( bboss_core_avatar_url() );
	$avatar_loc->dir  = trailingslashit( $avatar_dir );

	$avatar_folder_url = $avatar_loc->url . $avatar_loc->dir . $item_id;
	$avatar_folder_dir = $avatar_loc->path . $avatar_loc->dir . $item_id;
	$avatar_size       = ( 'thumb' == $size ) ? '-bpthumb' : '-bpfull';

	$avatar_url = '';

	if ( file_exists( $avatar_folder_dir ) ) {

		// Open directory.
		if ( $av_dir = opendir( $avatar_folder_dir ) ) {

			// Stash files in an array once to check for one that matches.
			$avatar_files = array();
			while ( false !== ( $avatar_file = readdir( $av_dir ) ) ) {
				// Only add files to the array (skip directories).
				if ( 2 < strlen( $avatar_file ) ) {
					$avatar_files[] = $avatar_file;
				}
			}

			// Check for array.
			if ( 0 < count( $avatar_files ) ) {

				// Check for current avatar.
				foreach ( $avatar_files as $key => $value ) {
					if ( strpos( $value, $avatar_size ) !== false ) {
						$avatar_url = $avatar_folder_url . '/' . $avatar_files[ $key ];
					}
				}
			}

			// Close the avatar directory.
			closedir( $av_dir );
		}

		// If we found a locally uploaded avatar.
		if ( isset( $avatar_url ) && ! empty( $avatar_url ) ) {
			// Support custom scheme.
			$avatar_url = set_url_scheme( $avatar_url, $scheme );
		}
	}

	/**
	 * Filters get default custom avatars for Profile and Group.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $avatar_url The avatar URL if found the custom default avatar otherwise false.
	 * @param string $object     The object to get the settings for ("user" for user or "group").
	 * @param string $size       This parameter specifies whether you'd like the 'full' or smaller 'thumb' avatar. Default: 'thumb'.
	 */
	return apply_filters( 'bb_get_default_custom_avatar', $avatar_url, $object, $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_default_custom_avatar' ) && ! function_exists( 'bb_get_default_custom_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_default_custom_avatar()}.
	 *
	 * @deprecated Use bboss_get_default_custom_avatar() instead.
	 */
	function bb_get_default_custom_avatar( $object = 'user', $size = 'thumb' ) {
		return bboss_get_default_custom_avatar( $object, $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Has default custom upload group avatar?
 *
 * @since BuddyBoss 1.8.6
 *
 * @return bool True if found the custom group avatar otherwise false.
 */
function bboss_has_default_custom_upload_group_avatar() {
	/**
	 * Filters has custom upload group avatar image?
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param bool $value True if found the custom group avatar otherwise false.
	 */
	return apply_filters( 'bb_has_default_custom_upload_group_avatar', (bool) bboss_get_default_custom_upload_group_avatar() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_default_custom_upload_group_avatar' ) && ! function_exists( 'bb_has_default_custom_upload_group_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_default_custom_upload_group_avatar()}.
	 *
	 * @deprecated Use bboss_has_default_custom_upload_group_avatar() instead.
	 */
	function bb_has_default_custom_upload_group_avatar() {
		return bboss_has_default_custom_upload_group_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default BuddyBoss group cover URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return string Return default BuddyBoss group cover URL.
 */
function bboss_get_custom_buddyboss_group_cover() {
	/**
	 * Filters default BuddyBoss group cover image.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string $value Default BuddyBoss group cover URL.
	 */
	return apply_filters( 'bb_get_custom_buddyboss_group_cover', esc_url( bboss()->plugin_url . 'bboss-core/images/cover-image.png' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_custom_buddyboss_group_cover' ) && ! function_exists( 'bb_get_custom_buddyboss_group_cover' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_custom_buddyboss_group_cover()}.
	 *
	 * @deprecated Use bboss_get_custom_buddyboss_group_cover() instead.
	 */
	function bb_get_custom_buddyboss_group_cover() {
		return bboss_get_custom_buddyboss_group_cover();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default avatar image URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param array $params Parameters passed to bboss_core_fetch_avatar().
 * @return false|string The avatar photo URL, false on failure.
 */
function bboss_attachments_get_default_profile_group_avatar_image( $params ) {

	$object = $params['object'] ?? 'user';
	$size   = $params['type'] ?? 'full';

	$avatar_image_url       = false;
	$disable_avatar_uploads = ( 'user' === $object ) ? bboss_disable_avatar_uploads() : bboss_disable_group_avatar_uploads();

	if ( 'user' === $object ) {

		$show_avatar                 = bboss_get_option( 'show_avatars' );
		$profile_avatar_type         = bboss_get_profile_avatar_type();
		$default_profile_avatar_type = bboss_get_default_profile_avatar_type();

		/**
		 * Profile Avatars = BuddyBoss.
		 * Upload Avatars = checked.
		 */
		if ( 'BuddyBoss' === $profile_avatar_type ) {

			// Default Profile Avatar = BuddyBoss.
			if ( 'buddyboss' === $default_profile_avatar_type ) {
				$avatar_image_url = bboss_get_buddyboss_profile_avatar( $size );

				// Default Profile Avatar = Legacy.
			} elseif ( 'legacy' === $default_profile_avatar_type ) {
				$avatar_image_url = bboss_get_legacy_profile_avatar( $size );

				// Default Profile Avatar = Display Name.
			} elseif ( 'display-name' === $default_profile_avatar_type ) {
				$avatar_image_url = empty( $params['item_id'] ) ? bboss_get_buddyboss_profile_avatar( $size ) : bboss_get_default_png_avatar( $params );

				// Default Profile Avatar = Custom.
			} elseif ( 'custom' === $default_profile_avatar_type ) {
				$avatar_image_url = bboss_get_default_custom_upload_profile_avatar( bboss_get_buddyboss_profile_avatar( $size ), $size );
			}

			/**
			 * Avatar Display = checked.
			 * Profile Avatars = WordPress.
			 * Default Avatar = Blank.
			 */
		} elseif ( $show_avatar && 'WordPress' === $profile_avatar_type && 'blank' === bboss_get_option( 'avatar_default', 'mystery' ) ) {
			$avatar_image_url = bboss_get_blank_profile_avatar( $size );

			/**
			 * Avatar Display = unchecked.
			 * Profile Avatars = WordPress.
			 */
		} elseif ( $show_avatar && 'WordPress' === $profile_avatar_type && 'blank' !== bboss_get_option( 'avatar_default', 'mystery' ) ) {
			$avatar_image_url = $avatar = get_avatar_url( '', array( 'size' => $size ) );
		} elseif ( ! $show_avatar && 'WordPress' === $profile_avatar_type ) {
			$avatar_image_url = bboss_get_blank_profile_avatar( $size );
		}
	} elseif ( ! $disable_avatar_uploads && 'group' === $object ) {

		$group_avatar_type = bboss_get_default_group_avatar_type();

		if ( 'buddyboss' === $group_avatar_type ) {
			$avatar_image_url = bboss_get_buddyboss_group_avatar( $size );
		} elseif ( 'legacy' === $group_avatar_type ) {
			$avatar_image_url = bboss_get_legacy_group_avatar( $size );
		} elseif ( 'group-name' === $group_avatar_type ) {
			$avatar_image_url = empty( $params['item_id'] ) ? bboss_get_buddyboss_group_avatar( $size ) : bboss_get_default_png_avatar( $params );
		} elseif ( 'custom' === $group_avatar_type ) {
			$avatar_image_url = bboss_get_default_custom_upload_group_avatar( bboss_get_buddyboss_group_avatar( $size ), $size );
		}
	}

	/**
	 * Filters default avatar image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string|bool $avatar_image_url Default avatar URL, false otherwise.
	 * @param array       $params           Parameters passed to bboss_core_fetch_avatar().
	 */
	return apply_filters( 'bb_attachments_get_default_profile_group_avatar_image', $avatar_image_url, $params );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_attachments_get_default_profile_group_avatar_image' ) && ! function_exists( 'bb_attachments_get_default_profile_group_avatar_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_attachments_get_default_profile_group_avatar_image()}.
	 *
	 * @deprecated Use bboss_attachments_get_default_profile_group_avatar_image() instead.
	 */
	function bb_attachments_get_default_profile_group_avatar_image( $params ) {
		return bboss_attachments_get_default_profile_group_avatar_image( $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default cover image URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $component The component to get the settings for ("members" or "xprofile" for user or "groups").
 * @return false|array The cover photo settings in array, false on failure.
 */
function bboss_attachments_get_default_profile_group_cover_image( $component ) {

	if ( 'xprofile' === $component ) {
		$component = 'members';
	}

	$cover_image_url        = false;
	$disable_avatar_uploads = ( 'members' === $component ) ? bboss_disable_cover_image_uploads() : bboss_disable_group_cover_image_uploads();

	if ( 'members' === $component ) {
		$profile_cover_type = bboss_get_default_profile_cover_type();

		if ( ! $disable_avatar_uploads && 'buddyboss' === $profile_cover_type ) {
			$cover_image_url = bboss_get_buddyboss_profile_cover();
		} elseif ( ! $disable_avatar_uploads && 'custom' === $profile_cover_type ) {
			$cover_image_url = bboss_get_default_custom_upload_profile_cover();

			if ( empty( $cover_image_url ) ) {
				$cover_image_url = bboss_get_buddyboss_profile_cover();
			}
		}
	} elseif ( 'groups' === $component ) {
		$group_cover_type = bboss_get_default_group_cover_type();

		if ( ! $disable_avatar_uploads && 'buddyboss' === $group_cover_type ) {
			$cover_image_url = bboss_get_custom_buddyboss_group_cover();
		} elseif ( ! $disable_avatar_uploads && 'custom' === $group_cover_type ) {
			$cover_image_url = bboss_get_default_custom_upload_group_cover();

			if ( empty( $cover_image_url ) ) {
				$cover_image_url = bboss_get_custom_buddyboss_group_cover();
			}
		}
	}

	/**
	 * Filters default cover image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string|bool $cover_image_url Default cover URL, false otherwise.
	 * @param string $component The component to get the settings for ("members" for user or "groups").
	 */
	return apply_filters( 'bb_attachments_get_default_profile_group_cover_image', $cover_image_url, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_attachments_get_default_profile_group_cover_image' ) && ! function_exists( 'bb_attachments_get_default_profile_group_cover_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_attachments_get_default_profile_group_cover_image()}.
	 *
	 * @deprecated Use bboss_attachments_get_default_profile_group_cover_image() instead.
	 */
	function bb_attachments_get_default_profile_group_cover_image( $component ) {
		return bboss_attachments_get_default_profile_group_cover_image( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get default cover image URL.
 *
 * @since BuddyBoss 1.8.6
 *
 * @param string $data whether to get the url or the path.
 * @param array  $args {
 *     @type string $object_dir  The object dir (eg: members/groups). Defaults to members.
 *     @type int    $item_id     The object id (eg: a user or a group id). Defaults to current user.
 *     @type string $type        The type of the attachment which is also the subdir where files are saved.
 *                               Defaults to 'cover-image'
 *     @type string $file        The name of the file.
 * }
 * @return string|bool The url or the path to the attachment, false otherwise.
 */
function bboss_get_default_profile_group_cover( $data, $args ) {

	if ( isset( $_POST['action'] ) && 'bp_cover_image_delete' === sanitize_text_field( wp_unslash( $_POST['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only check of the current action.
		return false;
	}

	$cover_image_url = bboss_attachments_get_default_profile_group_cover_image( $args['object_dir'] );

	/**
	 * Filters default cover image URL.
	 *
	 * @since BuddyBoss 1.8.6
	 *
	 * @param string|bool $cover_image_url Default cover URL, false otherwise.
	 * @param string $data whether to get the url or the path.
	 * @param array $r {
	 *     @type string $object_dir The object dir (eg: members/groups). Defaults to members.
	 *     @type int    $item_id    The object id (eg: a user or a group id). Defaults to current user.
	 *     @type string $type       The type of the attachment which is also the subdir where files are saved.
	 *                              Defaults to 'cover-image'
	 *     @type string $file       The name of the file.
	 * }
	 */
	return apply_filters( 'bb_get_default_profile_group_cover', $cover_image_url, $data, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_default_profile_group_cover' ) && ! function_exists( 'bb_get_default_profile_group_cover' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_default_profile_group_cover()}.
	 *
	 * @deprecated Use bboss_get_default_profile_group_cover() instead.
	 */
	function bb_get_default_profile_group_cover( $data, $args ) {
		return bboss_get_default_profile_group_cover( $data, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get settings for live preview default profile and group images.
 *
 * @since BuddyBoss 1.8.6
 *
 * @return array Array contains information text and background colors.
 */
function bboss_get_settings_live_preview_default_profile_group_images() {

	$is_buddyboss_app_plugin_active = class_exists( 'bbapp' ) ? true : false;
	$is_buddyboss_theme_active      = function_exists( 'buddyboss_theme' ) ? true : false;

	$info_text                  = __( 'The <strong>Cover Image Background</strong> color can be changed with custom CSS.', 'buddyboss' );
	$web_cover_background_color = '#e2e9ef';
	$app_cover_background_color = '#EDEEF2';

	if ( $is_buddyboss_theme_active ) {
		$web_cover_background_color = ( function_exists( 'buddyboss_theme_get_option' ) ) ? buddyboss_theme_get_option( 'buddyboss_theme_group_cover_bg' ) : $web_cover_background_color;
	}

	if ( $is_buddyboss_app_plugin_active ) {
		$bbapp_styling = (array) get_option( 'bbapp_styling', array() );

		if ( isset( $bbapp_styling['styles']['styles.colors.coverImageBg'] ) && ! empty( $bbapp_styling['styles']['styles.colors.coverImageBg'] ) ) {
			$app_cover_background_color = $bbapp_styling['styles']['styles.colors.coverImageBg'];
		}
	}

	if ( $is_buddyboss_theme_active && $is_buddyboss_app_plugin_active ) {
		$info_text = sprintf(
			/* translators: 1: theme setting url 2: app plugin url */
			__( 'In a browser, the <strong>Cover Image Background</strong> color can be changed in the <a href="%1$s">Theme Options</a>. In the app, it can be changed in the <a href="%2$s">Color</a> settings.', 'buddyboss' ),
			admin_url( 'admin.php?page=buddyboss_theme_options&tab=5#info-color_options_info' ),
			admin_url( 'admin.php?page=bbapp-appearance&setting=styling&screen=color-general' )
		);
	} elseif ( $is_buddyboss_theme_active && ! $is_buddyboss_app_plugin_active ) {
		$info_text = sprintf(
			/* translators: 1: theme setting url */
			__( 'The <strong>Cover Image Background</strong> color can be changed in the <a href="%s">Theme Options</a>.', 'buddyboss' ),
			admin_url( 'admin.php?page=buddyboss_theme_options&tab=5#info-color_options_info' )
		);
	} elseif ( ! $is_buddyboss_theme_active && $is_buddyboss_app_plugin_active ) {
		$info_text = sprintf(
			/* translators: 1: app plugin url */
			__( 'In a browser, the <strong>Cover Image Background</strong> color can be changed with custom CSS. In the app, it can be changed in the <a href="%s">Color</a> settings.', 'buddyboss' ),
			admin_url( 'admin.php?page=bbapp-appearance&setting=styling&screen=color-general' )
		);
	}

	return array(
		'info'                           => $info_text,
		'app_background_color'           => $app_cover_background_color,
		'web_background_color'           => $web_cover_background_color,
		'is_buddyboss_theme_active'      => $is_buddyboss_theme_active,
		'is_buddyboss_app_plugin_active' => $is_buddyboss_app_plugin_active,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_settings_live_preview_default_profile_group_images' ) && ! function_exists( 'bb_get_settings_live_preview_default_profile_group_images' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_settings_live_preview_default_profile_group_images()}.
	 *
	 * @deprecated Use bboss_get_settings_live_preview_default_profile_group_images() instead.
	 */
	function bb_get_settings_live_preview_default_profile_group_images() {
		return bboss_get_settings_live_preview_default_profile_group_images();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove all the unfiltered html from the string.
 *
 * @since BuddyBoss 1.8.7
 *
 * @param string $content Given string.
 *
 * @return string
 */
function bboss_core_remove_unfiltered_html( $content ) {
	return wp_strip_all_tags( $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_remove_unfiltered_html' ) && ! function_exists( 'bb_core_remove_unfiltered_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_remove_unfiltered_html()}.
	 *
	 * @deprecated Use bboss_core_remove_unfiltered_html() instead.
	 */
	function bb_core_remove_unfiltered_html( $content ) {
		return bboss_core_remove_unfiltered_html( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the notification is enabled for the user ot not.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param int    $user_id           User ID.
 * @param string $notification_type Notification type.
 * @param string $type              Type of notification.
 *
 * @return bool
 */
function bboss_is_notification_enabled( $user_id, $notification_type, $type = 'email' ) {

	if ( empty( $user_id ) || empty( $notification_type ) ) {
		return false;
	}

	if ( bboss_enabled_legacy_email_preference() ) {
		if ( 'no' !== bboss_get_user_meta( $user_id, $notification_type, true ) ) {
			return true;
		}

		return false;
	}

	// All preferences registered.
	$preferences = bboss_register_notification_preferences();

	// Saved notification from backend default settings.
	$enabled_notification = bboss_get_option( 'bb_enabled_notification', array() );
	$all_notifications    = array();
	$settings_by_admin    = array();

	if ( ! empty( $preferences ) ) {
		$preferences = array_column( $preferences, 'fields', null );
		foreach ( $preferences as $key => $val ) {
			$all_notifications = array_merge( $all_notifications, $val );
		}
	}

	$all_notifications = array_map(
		function ( $n ) use ( $type ) {
			if (
				in_array( $type, array( 'web', 'app' ), true )
			) {
				$n['key'] = $n['key'] . '_' . $type;

				return $n;
			} elseif (
				'email' === $type
			) {
				return $n;
			}

		},
		$all_notifications
	);

	$read_only_notifications = array_column( $all_notifications, null, 'key' );
	if (
		! empty( $read_only_notifications ) &&
		isset( $read_only_notifications[ $notification_type ] ) &&
		! empty( $read_only_notifications[ $notification_type ]['notification_read_only'] ) &&
		! empty( $read_only_notifications[ $notification_type ]['default'] ) &&
		'no' === $read_only_notifications[ $notification_type ]['default']
	) {
		return false;
	}

	$main = array();

	$all_notifications = array_column( array_filter( $all_notifications ), 'default', 'key' );

	if ( ! empty( $enabled_notification ) ) {
		foreach ( $enabled_notification as $key => $types ) {
			if ( isset( $types['main'] ) ) {
				$main[ $key ] = $types['main'];
			}

			if ( isset( $types[ $type ] ) ) {
				$key_type                       = in_array( $type, array( 'web', 'app' ), true ) ? $key . '_' . $type : $key;
				$settings_by_admin[ $key_type ] = $types[ $type ];
			}
		}
	}

	if ( ! empty( $main ) && isset( $main[ $notification_type ] ) && 'no' === $main[ $notification_type ] ) {
		return false;
	}

	$notifications     = bboss_parse_args( $settings_by_admin, $all_notifications );
	$notification_type = in_array( $type, array( 'web', 'app' ), true ) ? $notification_type . '_' . $type : $notification_type;
	$enable_type_key   = in_array( $type, array( 'web', 'app' ), true ) ? 'enable_notification_' . $type : 'enable_notification';

	if (
		'no' !== bboss_get_user_meta( $user_id, $enable_type_key, true ) &&
		(
			(
				metadata_exists( 'user', $user_id, $notification_type ) &&
				'yes' === bboss_get_user_meta( $user_id, $notification_type, true )
			) ||
			(
				! metadata_exists( 'user', $user_id, $notification_type ) &&
				array_key_exists( $notification_type, $notifications ) &&
				'yes' === $notifications[ $notification_type ]
			)
		)
	) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_notification_enabled' ) && ! function_exists( 'bb_is_notification_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_notification_enabled()}.
	 *
	 * @deprecated Use bboss_is_notification_enabled() instead.
	 */
	function bb_is_notification_enabled( $user_id, $notification_type, $type = 'email' ) {
		return bboss_is_notification_enabled( $user_id, $notification_type, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Functions to get all registered notifications.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $component component name.
 */
function bboss_register_notifications( $component = '' ) {

	$notifications = apply_filters( 'bb_register_notifications', array() );

	if ( ! empty( $component ) && isset( $notifications[ $component ] ) ) {
		return $notifications[ $component ];
	}

	return $notifications;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_notifications' ) && ! function_exists( 'bb_register_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_notifications()}.
	 *
	 * @deprecated Use bboss_register_notifications() instead.
	 */
	function bb_register_notifications( $component = '' ) {
		return bboss_register_notifications( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Functions to get all registered notifications.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $component component name.
 */
function bboss_register_notification_preferences( $component = '' ) {
	static $cache = null;

	if ( null === $cache ) {
		$cache = apply_filters( 'bb_register_notification_preferences', array() );
	}

	if ( ! empty( $component ) && isset( $cache[ $component ] ) ) {
		return $cache[ $component ];
	}

	return $cache;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_notification_preferences' ) && ! function_exists( 'bb_register_notification_preferences' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_notification_preferences()}.
	 *
	 * @deprecated Use bboss_register_notification_preferences() instead.
	 */
	function bb_register_notification_preferences( $component = '' ) {
		return bboss_register_notification_preferences( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether to send notification to user or not based on their preferences.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param int    $user_id          User id.
 * @param string $component_name   Component Name.
 * @param string $component_action Component Action.
 * @param string $pref_type        Preference type.
 *
 * @return bool
 */
function bboss_can_send_notification( $user_id, $component_name, $component_action = '', $pref_type = 'email' ) {

	$all_notifications = bboss_register_notifications();

	$notification_type = array_filter(
		array_map(
			function ( $n ) use ( $component_name, $component_action ) {

				if (
					'bb_new_mention' === $component_action &&
					in_array( $component_name, array( 'activity', 'forums', 'members', 'core' ), true ) &&
					$component_action === $n['component_action']
				) {
					return $n['notification_type'];
				} elseif (
					'bb_groups_new_message' === $component_action &&
					in_array( $component_name, array( 'messages', 'groups' ), true ) &&
					$component_action === $n['component_action']
				) {
					return $n['notification_type'];
				} elseif (
					! empty( $n['component'] ) &&
					! empty( $n['component_action'] ) &&
					$component_name === $n['component'] &&
					$component_action === $n['component_action']
				) {
					return $n['notification_type'];
				}
			},
			$all_notifications
		)
	);

	if ( empty( $notification_type ) ) {
		return false;
	}

	$notification_type = current( $notification_type );

	return (bool) bboss_is_notification_enabled( $user_id, $notification_type, $pref_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_can_send_notification' ) && ! function_exists( 'bp_can_send_notification' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_can_send_notification()}.
	 *
	 * @deprecated Use bboss_can_send_notification() instead.
	 */
	function bp_can_send_notification( $user_id, $component_name, $component_action = '', $pref_type = 'email' ) {
		return bboss_can_send_notification( $user_id, $component_name, $component_action, $pref_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get user notification preference values.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param int    $user_id   User id.
 * @param string $pref_type Notification preference type.
 *
 * @return array
 */
function bboss_core_get_user_notifications_preferences_value( $user_id = 0, $pref_type = 'email' ) {

	$keys              = array();
	$all_notifications = bboss_register_notifications();
	$user_id           = ( 0 === $user_id ) ? bboss_loggedin_user_id() : $user_id;

	foreach ( $all_notifications as $notification ) {
		$user_meta_key = $notification['notification_type'] . ( ( 'email' !== $pref_type ) ? '_' . $pref_type : '' );
		$keys[]        = array(
			'notification_type' => $user_meta_key,
			'component_name'    => $notification['component'],
			'component_action'  => $notification['component_action'],
			'value'             => bboss_is_notification_enabled( $user_id, $notification['notification_type'], $pref_type ),
		);
	}

	return $keys;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_notifications_preferences_value' ) && ! function_exists( 'bb_core_get_user_notifications_preferences_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_notifications_preferences_value()}.
	 *
	 * @deprecated Use bboss_core_get_user_notifications_preferences_value() instead.
	 */
	function bb_core_get_user_notifications_preferences_value( $user_id = 0, $pref_type = 'email' ) {
		return bboss_core_get_user_notifications_preferences_value( $user_id, $pref_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Functions to get all/specific email templates which associates with notification type.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $notification_type Notification type.
 */
function bboss_register_notification_email_templates( $notification_type = '' ) {

	static $notification_emails = null;

	if ( null === $notification_emails ) {
		$notification_emails = apply_filters( 'bb_register_notification_emails', array() );
	}

	if ( ! empty( $notification_emails ) && ! empty( $notification_type ) ) {
		return ( isset( $notification_emails[ $notification_type ] ) ? $notification_emails[ $notification_type ] : array() );
	}

	return $notification_emails;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_notification_email_templates' ) && ! function_exists( 'bb_register_notification_email_templates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_notification_email_templates()}.
	 *
	 * @deprecated Use bboss_register_notification_email_templates() instead.
	 */
	function bb_register_notification_email_templates( $notification_type = '' ) {
		return bboss_register_notification_email_templates( $notification_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the web notification enabled or not.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return bool
 */
function bboss_web_notification_enabled() {
	return (bool) apply_filters( 'bb_web_notification_enabled', ( bboss_is_active( 'notifications' ) && bboss_get_option( '_bp_on_screen_notifications_enable', 0 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_web_notification_enabled' ) && ! function_exists( 'bb_web_notification_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_web_notification_enabled()}.
	 *
	 * @deprecated Use bboss_web_notification_enabled() instead.
	 */
	function bb_web_notification_enabled() {
		return bboss_web_notification_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the web push notification enabled or not.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return bool
 */
function bboss_web_push_notification_enabled() {
	return (bool) apply_filters( 'bb_web_push_notification_enabled', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_web_push_notification_enabled' ) && ! function_exists( 'bb_web_push_notification_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_web_push_notification_enabled()}.
	 *
	 * @deprecated Use bboss_web_push_notification_enabled() instead.
	 */
	function bb_web_push_notification_enabled() {
		return bboss_web_push_notification_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the app push notification enabled or not.
 * - enabled from app plugin.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return bool
 */
function bboss_app_notification_enabled() {
	return (bool) apply_filters( 'bb_app_notification_enabled', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_app_notification_enabled' ) && ! function_exists( 'bb_app_notification_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_app_notification_enabled()}.
	 *
	 * @deprecated Use bboss_app_notification_enabled() instead.
	 */
	function bb_app_notification_enabled() {
		return bboss_app_notification_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * List preferences types.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param array $field   Field data.
 * @param int   $user_id User id.
 *
 * @return array list of options.
 */
function bboss_notification_preferences_types( $field, $user_id = 0 ) {
	$options                  = array();
	$enabled_all_notification = bboss_get_option( 'bb_enabled_notification', array() );

	$email_checked = bboss_get_user_meta( $user_id, $field['key'], true );
	if ( empty( $email_checked ) ) {
		$email_checked = $enabled_all_notification[ $field['key'] ]['email'] ?? $field['default'];
	}

	$options['email'] = array(
		'is_render'  => bboss_check_email_type_registered( $field['key'] ),
		'is_checked' => $email_checked,
		'label'      => esc_html_x( 'Email', 'Notification preference label', 'buddyboss' ),
		'disabled'   => 'no' === bboss_get_user_meta( $user_id, 'enable_notification', true ),
	);

	if ( bboss_web_notification_enabled() ) {
		$web_checked = bboss_get_user_meta( $user_id, $field['key'] . '_web', true );
		if ( empty( $web_checked ) ) {
			$web_checked = $enabled_all_notification[ $field['key'] ]['web'] ?? $field['default'];
		}

		$options['web'] = array(
			'is_render'  => bboss_check_notification_registered( $field['key'] ),
			'is_checked' => $web_checked,
			'label'      => esc_html_x( 'Web', 'Notification preference label', 'buddyboss' ),
			'disabled'   => 'no' === bboss_get_user_meta( $user_id, 'enable_notification_web', true ),
		);
	}

	if ( bboss_app_notification_enabled() ) {
		$app_checked = bboss_get_user_meta( $user_id, $field['key'] . '_app', true );
		if ( empty( $app_checked ) ) {
			$app_checked = $enabled_all_notification[ $field['key'] ]['app'] ?? $field['default'];
		}

		$options['app'] = array(
			'is_render'  => bboss_check_notification_registered( $field['key'] ),
			'is_checked' => $app_checked,
			'label'      => esc_html_x( 'App', 'Notification preference label', 'buddyboss' ),
			'disabled'   => 'no' === bboss_get_user_meta( $user_id, 'enable_notification_app', true ),
		);
	}

	return apply_filters( 'bb_notifications_types', $options );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_preferences_types' ) && ! function_exists( 'bb_notification_preferences_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_preferences_types()}.
	 *
	 * @deprecated Use bboss_notification_preferences_types() instead.
	 */
	function bb_notification_preferences_types( $field, $user_id = 0 ) {
		return bboss_notification_preferences_types( $field, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the notification registered with specific notification type.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $notification_type Notification Type.
 *
 * @return array|mixed
 */
function bboss_check_notification_registered( string $notification_type ) {
	$notifications     = bboss_register_notification_preferences();
	$all_notifications = array();

	if ( ! empty( $notifications ) ) {
		$notifications = array_column( $notifications, 'fields', null );
		foreach ( $notifications as $key => $val ) {
			$all_notifications = array_merge( $all_notifications, $val );
		}
		$all_notifications = array_column( $all_notifications, 'notifications', 'key' );
	}

	if ( empty( $all_notifications ) ) {
		return false;
	}

	if ( $notification_type && isset( $all_notifications[ $notification_type ] ) ) {
		return ! empty( $all_notifications[ $notification_type ] );
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_notification_registered' ) && ! function_exists( 'bb_check_notification_registered' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_notification_registered()}.
	 *
	 * @deprecated Use bboss_check_notification_registered() instead.
	 */
	function bb_check_notification_registered( string $notification_type ) {
		return bboss_check_notification_registered( $notification_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the email type registered with specific notification type.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $notification_type Notification Type.
 *
 * @return array|mixed
 */
function bboss_check_email_type_registered( string $notification_type ) {
	$notifications     = bboss_register_notification_preferences();
	$all_notifications = array();

	if ( ! empty( $notifications ) ) {
		$notifications = array_column( $notifications, 'fields', null );
		foreach ( $notifications as $key => $val ) {
			$all_notifications = array_merge( $all_notifications, $val );
		}
		$all_notifications = array_column( $all_notifications, 'email_types', 'key' );
	}

	if ( empty( $all_notifications ) ) {
		return false;
	}

	if ( $notification_type && isset( $all_notifications[ $notification_type ] ) ) {
		return ! empty( $all_notifications[ $notification_type ] );
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_email_type_registered' ) && ! function_exists( 'bb_check_email_type_registered' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_email_type_registered()}.
	 *
	 * @deprecated Use bboss_check_email_type_registered() instead.
	 */
	function bb_check_email_type_registered( string $notification_type ) {
		return bboss_check_email_type_registered( $notification_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if notification preference is enabled or not with from buddyboss labs.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param int $default Default false.
 *
 * @return bool Is media profile media support enabled or not.
 */
function bboss_is_labs_notification_preferences_support_enabled( $default = 1 ) {
	return (bool) apply_filters( 'bp_is_labs_notification_preferences_support_enabled', (bool) $default );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_labs_notification_preferences_support_enabled' ) && ! function_exists( 'bp_is_labs_notification_preferences_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_labs_notification_preferences_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_labs_notification_preferences_support_enabled() instead.
	 */
	function bp_is_labs_notification_preferences_support_enabled( $default = 1 ) {
		return bboss_is_labs_notification_preferences_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enabled legacy email preferences.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return bool
 */
function bboss_enabled_legacy_email_preference() {
	$retval = apply_filters_deprecated( 'bb_enabled_legacy_email_preference', array( ! bboss_is_labs_notification_preferences_support_enabled() ), '2.1.4', 'bb_enable_legacy_notification_preference' );

	return (bool) apply_filters( 'bb_enable_legacy_notification_preference', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enabled_legacy_email_preference' ) && ! function_exists( 'bb_enabled_legacy_email_preference' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enabled_legacy_email_preference()}.
	 *
	 * @deprecated Use bboss_enabled_legacy_email_preference() instead.
	 */
	function bb_enabled_legacy_email_preference() {
		return bboss_enabled_legacy_email_preference();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the admin "main" setting of each saved notification type.
 *
 * Rows of the `bb_enabled_notification` option that have no `main` key (for example
 * a Settings 2.0 save that only changed an email/web/app sub-type) are skipped, so the
 * notification type falls back to its registered default.
 *
 * @since BuddyBoss 3.8.1
 *
 * @param array $enabled_all_notification Saved `bb_enabled_notification` option value.
 *
 * @return array Map of notification key => 'yes'|'no'.
 */
function bboss_get_enabled_notification_main_settings( $enabled_all_notification ) {
	$enabled_notification = array();

	if ( empty( $enabled_all_notification ) || ! is_array( $enabled_all_notification ) ) {
		return $enabled_notification;
	}

	foreach ( $enabled_all_notification as $key => $value ) {
		if ( is_array( $value ) && isset( $value['main'] ) ) {
			$enabled_notification[ $key ] = $value['main'];
		}
	}

	return array_filter( $enabled_notification );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_enabled_notification_main_settings' ) && ! function_exists( 'bb_get_enabled_notification_main_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_enabled_notification_main_settings()}.
	 *
	 * @deprecated Use bboss_get_enabled_notification_main_settings() instead.
	 */
	function bb_get_enabled_notification_main_settings( $enabled_all_notification ) {
		return bboss_get_enabled_notification_main_settings( $enabled_all_notification );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the member whose notification preferences the settings screen shows.
 *
 * The member settings screen saves to the displayed member (bboss_settings_action_notifications()
 * writes to bboss_displayed_user_id()), so it must also show that member's values. Reading the
 * logged-in member instead showed an administrator their own preferences and mention name on
 * another member's screen, and pressing Save there copied the administrator's values onto
 * that member.
 *
 * Falls back to the logged-in member when no member is displayed, or when the viewer may not
 * edit the displayed member's settings, so every other caller (REST, wp-admin, custom
 * templates) keeps its current behaviour.
 *
 * @since BuddyBoss 3.8.1
 *
 * @return int User ID, or 0 when nobody is logged in.
 */
function bboss_get_notification_settings_user_id() {
	$user_id           = (int) bboss_loggedin_user_id();
	$displayed_user_id = (int) bboss_displayed_user_id();

	if (
		! empty( $displayed_user_id ) &&
		$displayed_user_id !== $user_id &&
		function_exists( 'bboss_core_can_edit_settings' ) &&
		bboss_core_can_edit_settings()
	) {
		$user_id = $displayed_user_id;
	}

	/**
	 * Filters the member whose notification preferences are rendered.
	 *
	 * @since BuddyBoss 3.8.1
	 *
	 * @param int $user_id           Member the preferences are read for.
	 * @param int $displayed_user_id Displayed member, or 0 when no member is displayed.
	 */
	return (int) apply_filters( 'bb_get_notification_settings_user_id', $user_id, $displayed_user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_notification_settings_user_id' ) && ! function_exists( 'bb_get_notification_settings_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_notification_settings_user_id()}.
	 *
	 * @deprecated Use bboss_get_notification_settings_user_id() instead.
	 */
	function bb_get_notification_settings_user_id() {
		return bboss_get_notification_settings_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the notification settings on the front end.
 *
 * @since BuddyBoss 1.9.3
 * @since BuddyBoss 3.8.1 Shows the preferences of the member being edited, see
 *                              bboss_get_notification_settings_user_id().
 *
 * @param string $notification_group Notification group name.
 */
function bboss_render_notification( $notification_group ) {

	if ( empty( $notification_group ) ) {
		return;
	}

	$options                  = bboss_register_notification_preferences( $notification_group );
	$enabled_all_notification = bboss_get_option( 'bb_enabled_notification', array() );

	if ( empty( $options['fields'] ) ) {
		return;
	}

	$default_enabled_notifications = array_column( $options['fields'], 'default', 'key' );
	$enabled_notification          = bboss_get_enabled_notification_main_settings( $enabled_all_notification );
	$enabled_notification          = array_merge( $default_enabled_notifications, $enabled_notification );

	$options['fields'] = array_filter(
		$options['fields'],
		function ( $var ) use ( $enabled_notification ) {
			return ( key_exists( $var['key'], $enabled_notification ) && 'yes' === $enabled_notification[ $var['key'] ] );
		}
	);

	$column_count = 2;
	if ( bboss_web_notification_enabled() ) {
		$column_count += 1;
	}

	if ( bboss_app_notification_enabled() ) {
		$column_count += 1;
	}

	if ( ! empty( $options['fields'] ) ) {
		$options['fields'] = array_filter(
			array_map(
				function ( $fields ) {
					if (
						(
							isset( $fields['notification_read_only'], $fields['default'] ) &&
							true === (bool) $fields['notification_read_only'] &&
							'yes' === (string) $fields['default']
						) ||
						(
							! isset( $fields['notification_read_only'] ) ||
							false === (bool) $fields['notification_read_only']
						)
					) {
						return $fields;
					}
				},
				$options['fields']
			)
		);
	}

	if ( ! empty( $options['fields'] ) ) {
		// The member being edited, which is who the form saves to.
		$user_id = bboss_get_notification_settings_user_id();
		?>

		<table class="main-notification-settings">
			<tbody>

			<?php if ( ! empty( $options['label'] ) ) { ?>
				<tr class="notification_heading">
					<td class="title" colspan="<?php echo esc_attr( $column_count ); ?>"><?php echo esc_html( $options['label'] ); ?></td>
				</tr>
				<?php
			}

			foreach ( $options['fields'] as $field ) {

				if (
					! empty( $field['notification_read_only'] ) &&
					true === $field['notification_read_only'] &&
					'no' === (string) $field['default']
				) {
					continue;
				}

				$options = bboss_notification_preferences_types( $field, $user_id );

				?>
				<tr>
					<td><?php echo( isset( $field['label'] ) ? esc_html( $field['label'] ) : '' ); ?></td>

					<?php
					if ( ! empty( $options ) ) {
						foreach ( $options as $key => $v ) {
							$is_render   = apply_filters( 'bb_is_' . $field['key'] . '_' . $key . '_preference_type_render', $v['is_render'], $field['key'], $key );
							$is_disabled = apply_filters( 'bb_is_' . $field['key'] . '_' . $key . '_preference_type_disabled', $v['disabled'], $field['key'], $key );
							$name        = ( 'email' === $key ) ? 'notifications[' . $field['key'] . ']' : 'notifications[' . $field['key'] . '_' . $key . ']';
							if ( $is_render ) {
								?>
								<td class="<?php echo esc_attr( $key ) . esc_attr( true === $is_disabled ? ' disabled' : '' ); ?>">
									<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="no" <?php disabled( $is_disabled ); ?> />
									<input type="checkbox" id="<?php echo esc_attr( $field['key'] . '_' . $key ); ?>" name="<?php echo esc_attr( $name ); ?>" class="bs-styled-checkbox" value="yes" <?php checked( $v['is_checked'], 'yes' ); ?> <?php disabled( $is_disabled ); ?> />
									<label for="<?php echo esc_attr( $field['key'] . '_' . $key ); ?>"><?php echo esc_html( $v['label'] ); ?></label>
								</td>
								<?php
							} else {
								?>
								<td class="<?php echo esc_attr( $key ); ?> notification_no_option">
									<?php esc_html_e( '-', 'buddyboss' ); ?>
								</td>
								<?php
							}
						}
					}
					?>
				</tr>
				<?php
			}

			?>
			</tbody>
		</table>

		<?php
		if ( 'activity' === $notification_group ) {
			$action_key = 'bp_' . $notification_group . '_screen_notification_settings';
		} else {
			$action_key = $notification_group . '_screen_notification_settings';
		}

		if ( has_action( $action_key ) ) {
			?>
			<table class="notification-settings">
				<thead>
				<?php
				/**
				 * Fires inside the closing </tbody> tag for activity screen notification settings.
				 *
				 * @since BuddyPress 1.2.0
				 */
				do_action( $action_key );
				?>
				</thead>
			</table>
			<?php
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_render_notification' ) && ! function_exists( 'bb_render_notification' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_render_notification()}.
	 *
	 * @deprecated Use bboss_render_notification() instead.
	 */
	function bb_render_notification( $notification_group ) {
		return bboss_render_notification( $notification_group );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update the screen label based on the different scenarios.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return array Settings data.
 */
function bboss_core_notification_preferences_data() {
	$menu_title   = esc_html__( 'Email Preferences', 'buddyboss' );
	$screen_title = esc_html__( 'Email Preferences', 'buddyboss' );
	if ( ! empty( bboss_get_subscriptions_types() ) ) {
		$menu_title   = esc_html__( 'Email Settings', 'buddyboss' );
		$screen_title = esc_html__( 'Email Settings', 'buddyboss' );
	}

	$data = array(
		'menu_title'          => $menu_title,
		'screen_title'        => $screen_title,
		'screen_description'  => esc_html__( 'Choose your email notification preferences.', 'buddyboss' ),
		'show_checkbox_label' => false,
		'item_css_class'      => 'email-preferences',
	);

	if ( false === bboss_enabled_legacy_email_preference() && bboss_is_active( 'notifications' ) ) {
		$data['menu_title']   = esc_html__( 'Notification Preferences', 'buddyboss' );
		$data['screen_title'] = esc_html__( 'Notification Preferences', 'buddyboss' );
		if ( ! empty( bboss_get_subscriptions_types() ) ) {
			$data['menu_title']   = esc_html__( 'Notification Settings', 'buddyboss' );
			$data['screen_title'] = esc_html__( 'Notification Settings', 'buddyboss' );
		}

		$data['screen_description']  = esc_html__( 'Choose which notifications to receive across all your devices.', 'buddyboss' );
		$data['show_checkbox_label'] = true;
		$data['item_css_class']      = 'notification-preferences';

		if ( ! ( bboss_web_notification_enabled() || bboss_app_notification_enabled() ) ) {
			$data['screen_description'] = esc_html__( 'Choose which notifications to receive by email.', 'buddyboss' );
		}
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_notification_preferences_data' ) && ! function_exists( 'bb_core_notification_preferences_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_notification_preferences_data()}.
	 *
	 * @deprecated Use bboss_core_notification_preferences_data() instead.
	 */
	function bb_core_notification_preferences_data() {
		return bboss_core_notification_preferences_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create an option to render the manual notification options.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return array|void
 */
function bboss_enable_notifications_options() {

	if ( true === bboss_enabled_legacy_email_preference() ) {
		return array();
	}

	$data = array(
		'label'  => esc_html__( 'Enable Notifications', 'buddyboss' ),
		'fields' => array(
			'enable_notification' => esc_html__( 'Email', 'buddyboss' ),
		),
	);

	if ( bboss_web_notification_enabled() ) {
		$data['fields']['enable_notification_web'] = esc_html__( 'Web', 'buddyboss' );
	}

	if ( bboss_app_notification_enabled() ) {
		$data['fields']['enable_notification_app'] = esc_html__( 'App', 'buddyboss' );
	}

	return apply_filters( 'bb_enable_notification_options', $data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enable_notifications_options' ) && ! function_exists( 'bb_enable_notifications_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enable_notifications_options()}.
	 *
	 * @deprecated Use bboss_enable_notifications_options() instead.
	 */
	function bb_enable_notifications_options() {
		return bboss_enable_notifications_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the enable notification settings on the front end.
 *
 * @since BuddyBoss 1.9.3
 * @since BuddyBoss 3.8.1 Shows the preferences of the member being edited, see
 *                              bboss_get_notification_settings_user_id().
 */
function bboss_render_enable_notification_options() {
	$enable_notifications = bboss_enable_notifications_options();

	if ( empty( $enable_notifications ) ) {
		return;
	}

	$user_id = bboss_get_notification_settings_user_id();

	?>
	<table class="main-notification-settings" data-text-all="<?php esc_html_e( 'All', 'buddyboss' ); ?> " data-text-none="<?php esc_html_e( 'None', 'buddyboss' ); ?> ">
		<thead>
			<tr>
				<th class="title"><?php echo esc_html( $enable_notifications['label'] ); ?></th>
				<?php
				if ( ! empty( $enable_notifications['fields'] ) ) {
					foreach ( $enable_notifications['fields'] as $key => $label ) {
						$class = 'email';
						if ( 'enable_notification_web' === $key ) {
							$class = 'web';
						} elseif ( 'enable_notification_app' === $key ) {
							$class = 'app';
						}
						if ( ! empty( $key ) && ! empty( $label ) ) {
							$name    = 'notifications[' . $key . ']';
							$checked = bboss_get_user_meta( $user_id, $key, true );
							if ( 'no' !== $checked ) {
								$checked = 'yes';
							}
							?>
							<th class="<?php echo esc_attr( $class ); ?>">
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="no" />
								<input type="checkbox" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" class="bs-styled-checkbox" value="yes" <?php checked( $checked, 'yes' ); ?> />
								<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
							</th>
							<?php
						}
					}
				}
				?>
			</tr>
		</thead>
	</table>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_render_enable_notification_options' ) && ! function_exists( 'bb_render_enable_notification_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_render_enable_notification_options()}.
	 *
	 * @deprecated Use bboss_render_enable_notification_options() instead.
	 */
	function bb_render_enable_notification_options() {
		return bboss_render_enable_notification_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Create an option to render the manual notification options.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return array|void
 */
function bboss_manual_notification_options() {

	if ( ! ( bboss_web_notification_enabled() && bboss_web_push_notification_enabled() ) && ! bboss_app_notification_enabled() ) {
		return array();
	}

	$data = array(
		'label'  => esc_html__( 'A manual notification from a site admin', 'buddyboss' ),
		'fields' => array(),
	);

	if ( bboss_web_notification_enabled() && bboss_web_push_notification_enabled() ) {
		$data['fields']['notification_web_push'] = esc_html__( 'Web', 'buddyboss' );
	} elseif ( bboss_web_notification_enabled() ) {
		$data['fields']['notification_web_push'] = '';
	}

	if ( bboss_app_notification_enabled() ) {
		$data['fields']['notification_app_push'] = esc_html__( 'App', 'buddyboss' );
	}

	return apply_filters( 'bb_manual_notification_options', $data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_manual_notification_options' ) && ! function_exists( 'bb_manual_notification_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_manual_notification_options()}.
	 *
	 * @deprecated Use bboss_manual_notification_options() instead.
	 */
	function bb_manual_notification_options() {
		return bboss_manual_notification_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the manual notification settings on the front end.
 *
 * @since BuddyBoss 1.9.3
 * @since BuddyBoss 3.8.1 Shows the preferences of the member being edited, see
 *                              bboss_get_notification_settings_user_id().
 */
function bboss_render_manual_notification() {

	$manual_notifications = bboss_manual_notification_options();

	if ( empty( $manual_notifications ) ) {
		return;
	}

	$user_id = bboss_get_notification_settings_user_id();

	if ( ! empty( $manual_notifications['fields'] ) ) {
		?>
		<table class="main-notification-settings">
			<tbody>

				<tr>
					<td><?php echo isset( $manual_notifications['label'] ) ? esc_html( $manual_notifications['label'] ) : ''; ?></td>
					<td class="email notification_no_option">
						<?php esc_html_e( '-', 'buddyboss' ); ?>
					</td>
					<?php
					foreach ( $manual_notifications['fields'] as $key => $label ) {
						$class    = '';
						$disabled = false;
						if ( 'notification_web_push' === $key ) {
							$class    = 'web';
							$disabled = 'no' === bboss_get_user_meta( $user_id, 'enable_notification_web', true );
						} elseif ( 'notification_app_push' === $key ) {
							$class    = 'app';
							$disabled = 'no' === bboss_get_user_meta( $user_id, 'enable_notification_app', true );
						}
						if ( ! empty( $key ) && ! empty( $label ) ) {
							$name    = 'notifications[' . $key . ']';
							$checked = bboss_get_user_meta( $user_id, $key, true );
							if ( 'no' !== $checked ) {
								$checked = 'yes';
							}
							?>
							<td class="<?php echo esc_attr( $class ) . esc_attr( true === $disabled ? ' disabled' : '' ); ?>">
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="no" <?php disabled( $disabled ); ?> />
								<input type="checkbox" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" class="bs-styled-checkbox" value="yes" <?php checked( $checked, 'yes' ); ?> <?php disabled( $disabled ); ?> />
								<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
							</td>
							<?php
						} else {
							?>
							<td class="<?php echo esc_attr( $class ); ?> notification_no_option">
								<?php esc_html_e( '-', 'buddyboss' ); ?>
							</td>
							<?php
						}
					}
					?>
				</tr>
			</tbody>
		</table>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_render_manual_notification' ) && ! function_exists( 'bb_render_manual_notification' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_render_manual_notification()}.
	 *
	 * @deprecated Use bboss_render_manual_notification() instead.
	 */
	function bb_render_manual_notification() {
		return bboss_render_manual_notification();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch the settings based on the notification component and notification key.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $notification_key Notification key.
 * @param string $component        Component name.
 *
 * @return bool|void
 */
function bboss_get_modern_notification_admin_settings_is_enabled( $notification_key, $component = '' ) {

	if ( ! bboss_enabled_legacy_email_preference() ) {

		if ( '' === $notification_key ) {
			return false;
		}

		// Groups preferences registered.
		$options = bboss_register_notification_preferences( $component );

		if ( empty( $component ) ) {
			$fields = array();
			$data   = array_column( $options, 'fields' );

			foreach ( $data as $k => $field ) {
				$fields = array_merge( $fields, $field );
				unset( $data[ $k ] );
			}

			$options = array( 'fields' => $fields );
		}

		if ( empty( $options ) ) {
			return false;
		}

		// Saved notification from backend default settings.
		$enabled_all_notification = bboss_get_option( 'bb_enabled_notification', array() );

		if ( empty( $options['fields'] ) ) {
			return false;
		}

		$default_enabled_notifications = array_column( $options['fields'], 'default', 'key' );
		$enabled_notification          = bboss_get_enabled_notification_main_settings( $enabled_all_notification );
		$enabled_notification          = array_merge( $default_enabled_notifications, $enabled_notification );

		$fields = array_filter(
			$options['fields'],
			function ( $var ) use ( $enabled_notification ) {
				return ( key_exists( $var['key'], $enabled_notification ) && 'yes' === $enabled_notification[ $var['key'] ] );
			}
		);

		if ( empty( $fields ) ) {
			return false;
		}

		$keys = array_column( $fields, 'key' );
		if ( ! empty( $keys ) && in_array( $notification_key, $keys, true ) ) {
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_modern_notification_admin_settings_is_enabled' ) && ! function_exists( 'bb_get_modern_notification_admin_settings_is_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_modern_notification_admin_settings_is_enabled()}.
	 *
	 * @deprecated Use bboss_get_modern_notification_admin_settings_is_enabled() instead.
	 */
	function bb_get_modern_notification_admin_settings_is_enabled( $notification_key, $component = '' ) {
		return bboss_get_modern_notification_admin_settings_is_enabled( $notification_key, $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Preferences Array Map.
 *
 * @since BuddyBoss 1.9.3
 *
 * @return array
 */
function bboss_preferences_key_maps() {
	return array(
		'notification_activity_new_mention'           => 'bb_new_mention',
		'notification_activity_new_reply'             => 'bb_activity_comment',
		'notification_groups_invite'                  => 'bb_groups_new_invite',
		'notification_groups_group_updated'           => 'bb_groups_details_updated',
		'notification_groups_admin_promotion'         => 'bb_groups_promoted',
		'notification_groups_membership_request'      => 'bb_groups_new_request',
		'notification_membership_request_completed_0' => 'bb_groups_request_accepted',
		'notification_membership_request_completed_1' => 'bb_groups_request_rejected',
		'notification_group_messages_new_message'     => 'bb_groups_new_message',
		'notification_zoom_meeting_scheduled'         => 'bb_groups_new_zoom',
		'notification_zoom_webinar_scheduled'         => 'bb_groups_new_zoom',
		'notification_forums_following_reply'         => 'bb_forums_subscribed_reply',
		'notification_forums_following_topic'         => 'bb_forums_subscribed_discussion',
		'notification_messages_new_message'           => 'bb_messages_new',
		'notification_friends_friendship_request'     => 'bb_connections_new_request',
		'notification_friends_friendship_accepted'    => 'bb_connections_request_accepted',
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_preferences_key_maps' ) && ! function_exists( 'bb_preferences_key_maps' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_preferences_key_maps()}.
	 *
	 * @deprecated Use bboss_preferences_key_maps() instead.
	 */
	function bb_preferences_key_maps() {
		return bboss_preferences_key_maps();
	}
}
// @bbwt-com-end compat-layer


/**
 * Match the Keys with modern to old.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param string $type   Type of preference 'legacy' or 'modern'.
 * @param string $key    Key name.
 * @param string $action key postfix.
 *
 * @return array|int|mixed|string|string[]
 */
function bboss_get_prefences_key( $type = 'legacy', $key = '', $action = '' ) {
	if ( empty( $key ) ) {
		return '';
	}

	$keys = bboss_preferences_key_maps();

	if ( 'modern' === $type ) {
		$keys = array_flip( $keys );
	}

	$key = ( 'legacy' === $type && '' !== $action ? $key . '_' . $action : $key );

	if ( 'legacy' === $type && array_key_exists( $key, $keys ) ) {
		return $keys[ $key ];
	} elseif ( 'modern' === $type && array_key_exists( $key, $keys ) ) {
		return ( '' !== $action ? str_replace( '_' . $action, '', $keys[ $key ] ) : $keys[ $key ] );
	}

	return '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_prefences_key' ) && ! function_exists( 'bb_get_prefences_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_prefences_key()}.
	 *
	 * @deprecated Use bboss_get_prefences_key() instead.
	 */
	function bb_get_prefences_key( $type = 'legacy', $key = '', $action = '' ) {
		return bboss_get_prefences_key( $type, $key, $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Convert Media to base64 from attachment id.
 *
 * @since BuddyBoss 2.0.0
 *
 * @param int    $attachment_id Attachment id.
 * @param string $size          Image size.
 *
 * @return string
 */
function bboss_core_get_encoded_image( $attachment_id, $size = 'full' ) {
	if ( empty( $attachment_id ) ) {
		return '';
	}

	$file = '';

	if ( 'full' !== $size ) {
		$metadata = image_get_intermediate_size( $attachment_id, $size );
		if ( isset( $metadata['path'] ) ) {
			$wp_uploads     = wp_upload_dir();
			$wp_uploads_dir = $wp_uploads['basedir'];
			$file           = $wp_uploads_dir . '/' . $metadata['path'];
		}
	}

	if ( empty( $file ) ) {
		$file = get_attached_file( $attachment_id );
	}

	$type = pathinfo( $file, PATHINFO_EXTENSION );
	$data = file_get_contents( $file ); // phpcs:ignore

	return 'data:image/' . $type . ';base64,' . base64_encode( $data ); // phpcs:ignore
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_encoded_image' ) && ! function_exists( 'bb_core_get_encoded_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_encoded_image()}.
	 *
	 * @deprecated Use bboss_core_get_encoded_image() instead.
	 */
	function bb_core_get_encoded_image( $attachment_id, $size = 'full' ) {
		return bboss_core_get_encoded_image( $attachment_id, $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will return icon based on section.
 *
 * @since BuddyBoss 2.0.0
 *
 * @param string $id Id of the section.
 *
 * @return string Return icon name.
 */
function bboss_admin_icons( $id ) {
	$bb_icon_bf = 'bb-icon-bf';
	switch ( $id ) {
		case 'bp_main':
			$meta_icon = $bb_icon_bf . ' bb-icon-cog';
			break;
		case 'bp_registration':
		case 'bp_registration_pages':
			$meta_icon = $bb_icon_bf . ' bb-icon-clipboard';
			break;
		case 'bp_privacy':
			$meta_icon = $bb_icon_bf . ' bb-icon-lock-alt';
			break;
		case 'bp_xprofile':
			$meta_icon = $bb_icon_bf . ' bb-icon-user-card';
			break;
		case 'bb_profile_slug_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-link';
			break;
		case 'bp_member_avatar_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-image';
			break;
		case 'bp_profile_headers_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-maximize';
			break;
		case 'bp_profile_list_settings':
		case 'bbp_settings_root_slugs':
			$meta_icon = $bb_icon_bf . ' bb-icon-grid-small';
			break;
		case 'bp_member_type_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-tags';
			break;
		case 'bp_profile_search_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-search-plus';
			break;
		case 'bp_search_settings_community':
		case 'bp_search_settings_post_types':
			$meta_icon = $bb_icon_bf . ' bb-icon-search';
			break;
		case 'bbp_settings_buddypress':
			$meta_icon = $bb_icon_bf . ' bb-icon-users';
			break;
		case 'bbp_settings_users':
		case 'bbp_settings_features':
			$meta_icon = $bb_icon_bf . ' bb-icon-comments-square';
			break;
		case 'bbp_settings_per_page':
			$meta_icon = $bb_icon_bf . ' bb-icon-sort-amount-down';
			break;
		case 'bbp_settings_per_rss_page':
			$meta_icon = $bb_icon_bf . ' bb-icon-rss';
			break;
		case 'bbp_settings_single_slugs':
			$meta_icon = $bb_icon_bf . ' bb-icon-pencil';
			break;
		case 'bbp_settings_user_slugs':
			$meta_icon = $bb_icon_bf . ' bb-icon-user-edit';
			break;
		case 'bbp_settings_akismet':
			$meta_icon = $bb_icon_bf . ' bb-icon-brand-wordpress';
			break;
		case 'bp_activity':
			$meta_icon = $bb_icon_bf . ' bb-icon-activity';
			break;
		case 'bb_activity_comments':
			$meta_icon = $bb_icon_bf . ' bb-icon-activity-comment';
			break;
		case 'bb_activity_topics':
			$meta_icon = $bb_icon_bf . ' bb-icon-grid-large';
			break;
		case 'bp_custom_post_type':
			$meta_icon = $bb_icon_bf . ' bb-icon-thumbtack';
			break;
		case 'bp_notifications':
			$meta_icon = $bb_icon_bf . ' bb-icon-desktop';
			break;
		case 'bp_media_settings_photos':
			$meta_icon = $bb_icon_bf . ' bb-icon-camera';
			break;
		// @bbwt-com-start addons-media
		case 'bp_media_settings_documents':
			$meta_icon = $bb_icon_bf . ' bb-icon-folder-open';
			break;
		case 'bp_media_settings_videos':
			$meta_icon = $bb_icon_bf . ' bb-icon-video';
			break;
		// @bbwt-com-end addons-media
		case 'bp_media_settings_emoji':
			$meta_icon = $bb_icon_bf . ' bb-icon-emoticon-smile';
			break;
		// @bbwt-com-start addons-media
		case 'bp_media_settings_gifs':
			$meta_icon = $bb_icon_bf . ' bb-icon-gif';
			break;
		// @bbwt-com-end addons-media
		case 'bp_media_settings_symlinks':
			$meta_icon = $bb_icon_bf . ' bb-icon-server';
			break;
		case 'bp_friends':
			$meta_icon = $bb_icon_bf . ' bb-icon-user-friends';
			break;
		case 'bp_invites':
			$meta_icon = $bb_icon_bf . ' bb-icon-envelope';
			break;
		case 'bp_search_settings_general':
			$meta_icon = $bb_icon_bf . ' bb-icon-caret-down';
			break;
		case 'bp_pages':
			$meta_icon = $bb_icon_bf . ' bb-icon-paste';
			break;
		// @bbwt-com-start buddyboss-app-integration
		case 'bp_buddyboss_app-integration':
			$meta_icon = $bb_icon_bf . ' bb-icon-brand-buddyboss-app';
			break;
		// @bbwt-com-end buddyboss-app-integration
		case 'bp_compatibility-integration':
			$meta_icon = $bb_icon_bf . ' bb-icon-brand-buddypress';
			break;
		case 'bp_ld_sync-buddypress':
		case 'bp_ld_sync-learndash':
		case 'bp_ld_course_tab-buddypress':
		case 'bp_ld-integration':
			$meta_icon = $bb_icon_bf . ' bb-icon-brand-learndash';
			break;
		case 'repair_community':
		case 'repair_forums':
			$meta_icon = $bb_icon_bf . ' bb-icon-tools';
			break;
		case 'default_data':
		case 'bp-member-type-import':
		case 'bbpress_converter_main':
			$meta_icon = $bb_icon_bf . ' bb-icon-upload';
			break;
		case 'activity_access_control_block':
		case 'messages_access_control_block':
		case 'media_access_control_block':
		case 'connection_access_control_block':
			$meta_icon = $bb_icon_bf . ' bb-icon-lock-alt-open';
			break;
		case 'bp_zoom_settings_section':
		case 'bp_zoom_gutenberg_section':
			$meta_icon = $bb_icon_bf . ' bb-icon-brand-zoom';
			break;
		case 'bp_notification_settings_automatic':
			$meta_icon = $bb_icon_bf . ' bb-icon-bell';
			break;
		case 'bb_registration_restrictions':
			$meta_icon = $bb_icon_bf . ' bb-icon-envelope';
			break;
		case 'bp_web_push_notification_settings':
			$meta_icon = $bb_icon_bf . ' bb-icon-paste';
			break;
		case 'bb_redirection':
			$meta_icon = $bb_icon_bf . ' bb-icon-sign-in';
			break;
		case 'bp_reaction_settings_section':
			$meta_icon = $bb_icon_bf . ' bb-icon-like';
			break;
		case 'bb_performance_general':
			$meta_icon = $bb_icon_bf . ' bb-icon-cog';
			break;
		case 'bb_performance_activity':
			$meta_icon = $bb_icon_bf . ' bb-icon-activity';
			break;
		case 'bb_advanced_telemetry':
			$meta_icon = $bb_icon_bf . ' bb-icon-box';
			break;
		default:
			$meta_icon = '';
	}

	return apply_filters( 'bb_admin_icons', $meta_icon, $id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_icons' ) && ! function_exists( 'bb_admin_icons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_icons()}.
	 *
	 * @deprecated Use bboss_admin_icons() instead.
	 */
	function bb_admin_icons( $id ) {
		return bboss_admin_icons( $id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will validate gravatar image based on email.
 * If gravatar is validate then function will return true otherwise false.
 *
 * @since BuddyBoss 2.0.9
 *
 * @param string $email User email address.
 *
 * @return bool
 */
function bboss_validate_gravatar( $email ) {
	$url              = 'https://www.gravatar.com/avatar/' . md5( strtolower( $email ) ) . '?d=404';
	$key              = base64_encode( $url );
	$response         = get_transient( $key );
	$has_valid_avatar = false;
	if ( isset( $response ) && isset( $response[0] ) && preg_match( '|200|', $response[0] ) ) {
		$has_valid_avatar = true;
	}

	return $has_valid_avatar;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_validate_gravatar' ) && ! function_exists( 'bb_validate_gravatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_validate_gravatar()}.
	 *
	 * @deprecated Use bboss_validate_gravatar() instead.
	 */
	function bb_validate_gravatar( $email ) {
		return bboss_validate_gravatar( $email );
	}
}
// @bbwt-com-end compat-layer


/** Function to get the client machine os.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return string
 */
function bboss_core_get_os() {

	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

	$os_platform = '';
	$os_array    = array(
		'/windows nt 10/i'      => 'Windows 10',
		'/windows nt 6.3/i'     => 'Windows 8.1',
		'/windows nt 6.2/i'     => 'Windows 8',
		'/windows nt 6.1/i'     => 'Windows 7',
		'/windows nt 6.0/i'     => 'Windows Vista',
		'/windows nt 5.2/i'     => 'Windows Server 2003/XP x64',
		'/windows nt 5.1/i'     => 'Windows XP',
		'/windows xp/i'         => 'Windows XP',
		'/windows nt 5.0/i'     => 'Windows 2000',
		'/windows me/i'         => 'Windows ME',
		'/win98/i'              => 'Windows 98',
		'/win95/i'              => 'Windows 95',
		'/win16/i'              => 'Windows 3.11',
		'/macintosh|mac os x/i' => 'Mac OS X',
		'/mac_powerpc/i'        => 'Mac OS 9',
		'/linux/i'              => 'Linux',
		'/ubuntu/i'             => 'Ubuntu',
		'/iphone/i'             => 'iPhone',
		'/ipod/i'               => 'iPod',
		'/ipad/i'               => 'iPad',
		'/android/i'            => 'Android',
		'/blackberry/i'         => 'BlackBerry',
		'/webos/i'              => 'Mobile',
	);

	foreach ( $os_array as $regex => $value ) {
		if ( preg_match( $regex, $user_agent ) ) {
			$os_platform = $value;
		}
	}

	switch ( $os_platform ) {
		case 'Windows 10':
		case 'Windows 8.1':
		case 'Windows 8':
		case 'Windows 7':
		case 'Windows Vista':
		case 'Windows Server 2003/XP x64':
		case 'Windows XP':
		case 'Windows 2000':
		case 'Windows ME':
		case 'Windows 98':
		case 'Windows 3.11':
		case 'Windows 95':
			$os_platform = 'window';
			break;
		case 'Mac OS X':
		case 'Mac OS 9':
			$os_platform = 'mac';
			break;
		case 'Linux':
		case 'Ubuntu':
			$os_platform = 'ubuntu';
			break;
		case 'iPhone':
		case 'iPod':
		case 'iPad':
			$os_platform = 'ios_device';
			break;
		case 'Android':
			$os_platform = 'android_device';
			break;
		case 'BlackBerry':
			$os_platform = 'BlackBerry';
			break;
		case 'Mobile':
			$os_platform = 'Mobile';
			break;
		default:
			$os_platform = 'window';

			break;
	}

	return $os_platform;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_os' ) && ! function_exists( 'bb_core_get_os' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_os()}.
	 *
	 * @deprecated Use bboss_core_get_os() instead.
	 */
	function bb_core_get_os() {
		return bboss_core_get_os();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get week start date with an integer Unix timestamp.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param string $date The date to be converted.
 * @param string $type Start or end of date.
 *
 * @return int
 */
function bboss_get_week_timestamp( $date = false, $type = 'start' ) {

	if ( empty( $date ) ) {
		$date = 'monday this week';
		if ( 'end' === $type ) {
			$date = 'sunday this week';
		}
	}

	// Set based on $type.
	$time = ' 00:00:00';
	if ( 'end' === $type ) {
		$time = ' 23:59:59';
	}

	$start_week      = strtotime( $date );
	$start_week_date = date_i18n( 'Y-m-d', $start_week );
	$start_week_date = $start_week_date . $time;

	$time_chunks = explode( ':', str_replace( ' ', ':', $start_week_date ) );
	$date_chunks = explode( '-', str_replace( ' ', '-', $start_week_date ) );

	return gmmktime( (int) $time_chunks[1], (int) $time_chunks[2], (int) $time_chunks[3], (int) $date_chunks[1], (int) $date_chunks[2], (int) $date_chunks[0] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_week_timestamp' ) && ! function_exists( 'bb_get_week_timestamp' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_week_timestamp()}.
	 *
	 * @deprecated Use bboss_get_week_timestamp() instead.
	 */
	function bb_get_week_timestamp( $date = false, $type = 'start' ) {
		return bboss_get_week_timestamp( $date, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get user ID by their activity mention name.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param string|array $mention_names Username appropriate for @-mentions.
 *
 * @return array
 */
function bboss_get_user_id_by_activity_mentionname( $mention_names ) {
	$mention_user_ids = array();

	if ( empty( $mention_names ) ) {
		return $mention_user_ids;
	}

	if ( is_string( $mention_names ) ) {
		$mention_names = array( $mention_names );
	}

	$mention_names = array_map(
		function ( $username ) {
			return trim( $username, '@' );
		},
		$mention_names
	);

	// Loop the recipients and convert all usernames to user_ids where needed.
	foreach ( (array) $mention_names as $mention_user ) {

		// Trim spaces and skip if empty.
		$mention_user = trim( $mention_user );
		if ( empty( $mention_user ) ) {
			continue;
		}

		// Check user_login / nicename columns first
		// @see http://buddypress.trac.wordpress.org/ticket/5151.
		if ( bboss_is_username_compatibility_mode() ) {
			$user_id = bboss_core_get_userid( urldecode( $mention_user ) );
		} else {
			$user_id = bboss_core_get_userid_from_nicename( $mention_user );
		}

		// Check against user ID column if no match and if passed user is numeric.
		if ( empty( $user_id ) && is_numeric( $mention_user ) ) {
			if ( bboss_core_get_core_userdata( (int) $mention_user ) ) {
				$user_id = (int) $mention_user;
			}
		}

		// If $user_id still blank then try last time to find $user_id via the nickname field.
		if ( empty( $user_id ) ) {
			$user_id = bboss_core_get_userid_from_nickname( $mention_user );
		}

		$mention_user_ids[] = (int) $user_id;
	}

	return $mention_user_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_id_by_activity_mentionname' ) && ! function_exists( 'bb_get_user_id_by_activity_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_id_by_activity_mentionname()}.
	 *
	 * @deprecated Use bboss_get_user_id_by_activity_mentionname() instead.
	 */
	function bb_get_user_id_by_activity_mentionname( $mention_names ) {
		return bboss_get_user_id_by_activity_mentionname( $mention_names );
	}
}
// @bbwt-com-end compat-layer


/**
 * A group of regex replaces used to identify text formatted with newlines.
 * The remaining line breaks after conversion become <<br />> tags, unless $br is set to '0' or 'false'.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param string $pee The text which has to be formatted.
 * @param bool   $br  Optional. If set, this will convert all remaining line breaks
 *                    after paragraphing. Line breaks within `<script>`, `<style>`,
 *                    and `<svg>` tags are not affected. Default true.
 *
 * @return string Text which has been converted into correct paragraph tags.
 */
function bboss_autop( $pee, $br = true ) {
	$pre_tags = array();

	if ( trim( $pee ) === '' ) {
		return '';
	}

	// Just to make things a little easier, pad the end.
	$pee = $pee . "\n";

	/*
	 * Pre tags shouldn't be touched by autop.
	 * Replace pre tags with placeholders and bring them back after autop.
	 */
	if ( strpos( $pee, '<pre' ) !== false ) {
		$pee_parts = explode( '</pre>', $pee );
		$last_pee  = array_pop( $pee_parts );
		$pee       = '';
		$i         = 0;

		foreach ( $pee_parts as $pee_part ) {
			$start = strpos( $pee_part, '<pre' );

			// Malformed HTML?
			if ( false === $start ) {
				$pee .= $pee_part;
				continue;
			}

			$name              = "<pre wp-pre-tag-$i></pre>";
			$pre_tags[ $name ] = substr( $pee_part, $start ) . '</pre>';

			$pee .= substr( $pee_part, 0, $start ) . $name;
			++$i;
		}

		$pee .= $last_pee;
	}

	$allblocks = '(?:table|thead|tfoot|caption|col|colgroup|tbody|tr|td|th|div|dl|dd|dt|ul|ol|li|pre|form|map|area|blockquote|address|math|style|p|h[1-6]|hr|fieldset|legend|section|article|aside|hgroup|header|footer|nav|figure|figcaption|details|menu|summary)';

	// Add a double line break above block-level opening tags.
	$pee = preg_replace( '!(<' . $allblocks . '[\s/>])!', "\n\n$1", $pee );

	// Add a double line break below block-level closing tags.
	$pee = preg_replace( '!(</' . $allblocks . '>)!', "$1\n\n", $pee );

	// Add a double line break after hr tags, which are self closing.
	$pee = preg_replace( '!(<hr\s*?/?>)!', "$1\n\n", $pee );

	// Standardize newline characters to "\n".
	$pee = str_replace( array( "\r\n", "\r" ), "\n", $pee );

	// Find newlines in all elements and add placeholders.
	$pee = wp_replace_in_html_tags( $pee, array( "\n" => ' <!-- wpnl --> ' ) );

	// Collapse line breaks before and after <option> elements so they don't get autop'd.
	if ( strpos( $pee, '<option' ) !== false ) {
		$pee = preg_replace( '|\s*<option|', '<option', $pee );
		$pee = preg_replace( '|</option>\s*|', '</option>', $pee );
	}

	/*
	 * Collapse line breaks inside <object> elements, before <param> and <embed> elements
	 * so they don't get autop'd.
	 */
	if ( strpos( $pee, '</object>' ) !== false ) {
		$pee = preg_replace( '|(<object[^>]*>)\s*|', '$1', $pee );
		$pee = preg_replace( '|\s*</object>|', '</object>', $pee );
		$pee = preg_replace( '%\s*(</?(?:param|embed)[^>]*>)\s*%', '$1', $pee );
	}

	/*
	 * Collapse line breaks inside <audio> and <video> elements,
	 * before and after <source> and <track> elements.
	 */
	if ( strpos( $pee, '<source' ) !== false || strpos( $pee, '<track' ) !== false ) {
		$pee = preg_replace( '%([<\[](?:audio|video)[^>\]]*[>\]])\s*%', '$1', $pee );
		$pee = preg_replace( '%\s*([<\[]/(?:audio|video)[>\]])%', '$1', $pee );
		$pee = preg_replace( '%\s*(<(?:source|track)[^>]*>)\s*%', '$1', $pee );
	}

	// Collapse line breaks before and after <figcaption> elements.
	if ( strpos( $pee, '<figcaption' ) !== false ) {
		$pee = preg_replace( '|\s*(<figcaption[^>]*>)|', '$1', $pee );
		$pee = preg_replace( '|</figcaption>\s*|', '</figcaption>', $pee );
	}

	// Remove more than two contiguous line breaks.
	$pee = preg_replace( "/\n\n+/", "\n\n", $pee );

	// Split up the contents into an array of strings, separated by double line breaks.
	$pees = preg_split( '/\n\s*\n/', $pee, -1, PREG_SPLIT_NO_EMPTY );

	// Reset $pee prior to rebuilding.
	$pee = '';

	// Rebuild the content as a string, wrapping every bit with a <p>.
	foreach ( $pees as $tinkle ) {
		$pee .= '<p>' . trim( $tinkle, "\n" ) . "</p>\n";
	}

	// Under certain strange conditions it could create a P of entirely whitespace.
	$pee = preg_replace( '|<p>\s*</p>|', '', $pee );

	// Add a closing <p> inside <div>, <address>, or <form> tag if missing.
	$pee = preg_replace( '!<p>([^<]+)</(div|address|form)>!', '<p>$1</p></$2>', $pee );

	// If an opening or closing block element tag is wrapped in a <p>, unwrap it.
	$pee = preg_replace( '!<p>\s*(</?' . $allblocks . '[^>]*>)\s*</p>!', '$1', $pee );

	// In some cases <li> may get wrapped in <p>, fix them.
	$pee = preg_replace( '|<p>(<li.+?)</p>|', '$1', $pee );

	// If a <blockquote> is wrapped with a <p>, move it inside the <blockquote>.
	$pee = preg_replace( '|<p><blockquote([^>]*)>|i', '<blockquote$1><p>', $pee );
	$pee = str_replace( '</blockquote></p>', '</p></blockquote>', $pee );

	// If an opening or closing block element tag is preceded by an opening <p> tag, remove it.
	$pee = preg_replace( '!<p>\s*(</?' . $allblocks . '[^>]*>)!', '$1', $pee );

	// If an opening or closing block element tag is followed by a closing <p> tag, remove it.
	$pee = preg_replace( '!(</?' . $allblocks . '[^>]*>)\s*</p>!', '$1', $pee );

	// Optionally insert line breaks.
	if ( $br ) {
		// Replace newlines that shouldn't be touched with a placeholder.
		$pee = preg_replace_callback( '/<(script|style|svg).*?<\/\\1>/s', '_autop_newline_preservation_helper', $pee );

		// Normalize <br>.
		$pee = str_replace( array( '<br>', '<br/>' ), '<br />', $pee );

		// Replace any new line characters that aren't preceded by a <br /> with a <br />.
		$pee = preg_replace( '|(?<!<br />)\s*\n|', "<br />\n", $pee );

		// Replace newline placeholders with newlines.
		$pee = str_replace( '<WPPreserveNewline />', "\n", $pee );
	}

	// If a <br /> tag is after an opening or closing block tag, remove it.
	$pee = preg_replace( '!(</?' . $allblocks . '[^>]*>)\s*<br />!', '$1', $pee );

	// If a <br /> tag is before a subset of opening or closing block tags, remove it.
	$pee = preg_replace( '!<br />(\s*</?(?:p|li|div|dl|dd|dt|th|pre|td|ul|ol)[^>]*>)!', '$1', $pee );
	$pee = preg_replace( "|\n</p>$|", '</p>', $pee );

	// Replace placeholder <pre> tags with their original content.
	if ( ! empty( $pre_tags ) ) {
		$pee = str_replace( array_keys( $pre_tags ), array_values( $pre_tags ), $pee );
	}

	// Restore newlines in all elements.
	if ( false !== strpos( $pee, '<!-- wpnl -->' ) ) {
		$pee = str_replace( array( ' <!-- wpnl --> ', '<!-- wpnl -->' ), "\n", $pee );
	}

	return $pee;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_autop' ) && ! function_exists( 'bb_autop' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_autop()}.
	 *
	 * @deprecated Use bboss_autop() instead.
	 */
	function bb_autop( $pee, $br = true ) {
		return bboss_autop( $pee, $br );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the heartbeat enabled or not.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return bool
 */
function bboss_is_heartbeat_enabled() {
	$heartbeat_disabled = get_option( 'bp_wp_heartbeat_disabled' );

	return 0 === (int) $heartbeat_disabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_heartbeat_enabled' ) && ! function_exists( 'bb_is_heartbeat_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_heartbeat_enabled()}.
	 *
	 * @deprecated Use bboss_is_heartbeat_enabled() instead.
	 */
	function bb_is_heartbeat_enabled() {
		return bboss_is_heartbeat_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return the presence interval time in seconds.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return int
 */
function bboss_presence_interval() {
	$bb_presence_interval = (int) apply_filters( 'bb_presence_interval', bboss_get_option( 'bb_presence_interval', bboss_presence_default_interval() ) );

	if ( $bb_presence_interval !== (int) get_option( 'bb_presence_interval_mu' ) ) {
		update_option( 'bb_presence_interval_mu', $bb_presence_interval );
	}

	return $bb_presence_interval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_presence_interval' ) && ! function_exists( 'bb_presence_interval' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_presence_interval()}.
	 *
	 * @deprecated Use bboss_presence_interval() instead.
	 */
	function bb_presence_interval() {
		return bboss_presence_interval();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to fetch the user's online status based on ids.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param array  $users        Array of user ids.
 * @param string $compare_time Time difference.
 *
 * @return array
 */
function bboss_get_users_presence( $users, $compare_time = false ) {
	if ( empty( $users ) ) {
		return array();
	}

	$presence_data = array();
	foreach ( array_unique( $users ) as $user_id ) {
		$presence_data[] = array(
			'id'     => $user_id,
			'status' => bboss_get_user_presence( $user_id, $compare_time ),
		);
	}

	return $presence_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_users_presence' ) && ! function_exists( 'bb_get_users_presence' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_users_presence()}.
	 *
	 * @deprecated Use bboss_get_users_presence() instead.
	 */
	function bb_get_users_presence( $users, $compare_time = false ) {
		return bboss_get_users_presence( $users, $compare_time );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return string
 */
function bboss_pro_pusher_version() {
	return '2.2';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_pusher_version' ) && ! function_exists( 'bb_pro_pusher_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_pusher_version()}.
	 *
	 * @deprecated Use bboss_pro_pusher_version() instead.
	 */
	function bb_pro_pusher_version() {
		return bboss_pro_pusher_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Function to check the Delay email notifications for new messages is enabled or not.
 *
 * @since BuddyBoss 2.1.4
 *
 * @return int
 */
function bboss_get_delay_email_notifications_time() {
	return (int) apply_filters( 'bb_get_delay_email_notifications_time', bboss_get_option( 'time_delay_email_notification', 15 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_delay_email_notifications_time' ) && ! function_exists( 'bb_get_delay_email_notifications_time' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_delay_email_notifications_time()}.
	 *
	 * @deprecated Use bboss_get_delay_email_notifications_time() instead.
	 */
	function bb_get_delay_email_notifications_time() {
		return bboss_get_delay_email_notifications_time();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return the time span for the presence in seconds.
 *
 * @since BuddyBoss 2.2
 *
 * @return int
 */
function bboss_presence_time_span() {
	$bb_presence_time_span = (int) apply_filters( 'bb_presence_time_span', 20 );

	if ( $bb_presence_time_span !== (int) get_option( 'bb_presence_time_span_mu' ) ) {
		update_option( 'bb_presence_time_span_mu', $bb_presence_time_span );
	}

	return $bb_presence_time_span;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_presence_time_span' ) && ! function_exists( 'bb_presence_time_span' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_presence_time_span()}.
	 *
	 * @deprecated Use bboss_presence_time_span() instead.
	 */
	function bb_presence_time_span() {
		return bboss_presence_time_span();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return the presence default interval time in seconds.
 *
 * @since BuddyBoss 2.2.4
 *
 * @return int
 */
function bboss_presence_default_interval() {
	$bb_presence_default_interval = (int) apply_filters( 'bb_presence_default_interval', 60 );

	if ( $bb_presence_default_interval !== (int) get_option( 'bb_presence_default_interval_mu' ) ) {
		update_option( 'bb_presence_default_interval_mu', $bb_presence_default_interval );
	}

	return $bb_presence_default_interval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_presence_default_interval' ) && ! function_exists( 'bb_presence_default_interval' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_presence_default_interval()}.
	 *
	 * @deprecated Use bboss_presence_default_interval() instead.
	 */
	function bb_presence_default_interval() {
		return bboss_presence_default_interval();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return idle the time span for consider user inactive.
 *
 * @since BuddyBoss 2.2.7
 *
 * @return int
 */
function bboss_idle_inactive_span() {
	return (int) apply_filters( 'bb_idle_inactive_span', 180 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_idle_inactive_span' ) && ! function_exists( 'bb_idle_inactive_span' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_idle_inactive_span()}.
	 *
	 * @deprecated Use bboss_idle_inactive_span() instead.
	 */
	function bb_idle_inactive_span() {
		return bboss_idle_inactive_span();
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieves the number of times a filter has been applied during the current request.
 *
 * @since BuddyBoss 2.2.5
 *
 * @global int[] $wp_filters Stores the number of times each filter was triggered.
 *
 * @param string $hook_name  The name of the filter hook.
 *
 * @return int The number of times the filter hook has been applied.
 */
function bboss_did_filter( $hook_name ) {
	global $wp_filters;

	if ( ! isset( $wp_filters[ $hook_name ] ) ) {
		return 0;
	}

	return $wp_filters[ $hook_name ];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_did_filter' ) && ! function_exists( 'bb_did_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_did_filter()}.
	 *
	 * @deprecated Use bboss_did_filter() instead.
	 */
	function bb_did_filter( $hook_name ) {
		return bboss_did_filter( $hook_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Locate deleted usernames in an content string, as designated by an @ sign.
 *
 * @since BuddyBoss 2.2.7
 *
 * @param array  $mentioned_users Associative array with user IDs as keys and usernames as values.
 * @param string $content         Content.
 *
 * @return array|bool Associative array with username as key and username as
 *                    value for deleted user. Boolean false if no mentions found.
 */
function bboss_mention_deleted_users( $mentioned_users, $content ) {
	$pattern = '/(?<=[^A-Za-z0-9]|^)@([A-Za-z0-9-_\.@]+)/';
	preg_match_all( $pattern, $content, $usernames );

	// Make sure there's only one instance of each username.
	$usernames = ! empty( $usernames[1] ) ? array_unique( $usernames[1] ) : array();

	// Bail if no usernames.
	if ( empty( $usernames ) ) {
		return $mentioned_users;
	}

	// We've found some mentions! Check to see if users exist.
	foreach ( (array) array_values( $usernames ) as $username ) {
		$user_id = bboss_get_userid_from_mentionname( trim( $username ) );

		if ( empty( $user_id ) ) {
			$mentioned_users[ $username ] = $username;
		}
	}

	if ( empty( $mentioned_users ) ) {
		return $mentioned_users;
	}

	return $mentioned_users;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_mention_deleted_users' ) && ! function_exists( 'bb_mention_deleted_users' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_mention_deleted_users()}.
	 *
	 * @deprecated Use bboss_mention_deleted_users() instead.
	 */
	function bb_mention_deleted_users( $mentioned_users, $content ) {
		return bboss_mention_deleted_users( $mentioned_users, $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will remove mention link from content if mentioned member is deleted.
 *
 * @since BuddyBoss 2.2.7
 *
 * @param mixed $content Content.
 *
 * @return mixed
 */
function bboss_mention_remove_deleted_users_link( $content ) {

	if ( empty( $content ) ) {
		return $content;
	}

	$usernames = bboss_mention_deleted_users( array(), $content );
	// No mentions? Stop now!
	if ( empty( $usernames ) ) {
		return $content;
	}

	foreach ( (array) $usernames as $user_id => $username ) {
		if ( bboss_is_user_inactive( $user_id ) ) {
			preg_match_all( "'<a\b[^>]*>@(.*?)<\/a>'si", $content, $content_matches, PREG_SET_ORDER );			/*preg_match_all( "'<a.*?>@(.*?)<\/a>'si", $content, $content_matches, PREG_SET_ORDER );*/
			if ( ! empty( $content_matches ) ) {
				foreach ( $content_matches as $match ) {
					if ( false !== strpos( $match[0], '@' . $username ) ) {
						$content = str_replace( $match[0], '@' . esc_html( $username ), $content );
					}
				}
			}
		}
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_mention_remove_deleted_users_link' ) && ! function_exists( 'bb_mention_remove_deleted_users_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_mention_remove_deleted_users_link()}.
	 *
	 * @deprecated Use bboss_mention_remove_deleted_users_link() instead.
	 */
	function bb_mention_remove_deleted_users_link( $content ) {
		return bboss_mention_remove_deleted_users_link( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch bb icons data.
 *
 * @since BuddyBoss 2.2.9
 *
 * @param string $key Array key.
 *
 * @return array
 */
function bboss_icon_font_map_data( $key = '' ) {
	global $bb_icons_data;
	include bboss()->plugin_dir . 'bboss-templates/bboss-nouveau/icons/font-map.php';

	return ! empty( $key ) ? ( isset( $bb_icons_data[ $key ] ) ? $bb_icons_data[ $key ] : false ) : $bb_icons_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_icon_font_map_data' ) && ! function_exists( 'bb_icon_font_map_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_icon_font_map_data()}.
	 *
	 * @deprecated Use bboss_icon_font_map_data() instead.
	 */
	function bb_icon_font_map_data( $key = '' ) {
		return bboss_icon_font_map_data( $key );
	}
}
// @bbwt-com-end compat-layer


if ( ! function_exists( 'bboss_filter_input_string' ) ) {
	/**
	 * Function used to sanitize user input in a manner similar to the (deprecated) FILTER_SANITIZE_STRING.
	 *
	 * In many cases, the usage of `FILTER_SANITIZE_STRING` can be easily replaced with `FILTER_SANITIZE_FULL_SPECIAL_CHARS` but
	 * in some cases, especially when storing the user input, encoding all special characters can result in an stored XSS injection
	 * so this function can be used to preserve the pre PHP 8.1 behavior where sanitization is expected during the retrieval
	 * of user input.
	 *
	 * @since BuddyBoss 2.3.0
	 *
	 * @param string $type          One of INPUT_GET, INPUT_POST, INPUT_COOKIE, INPUT_SERVER, or INPUT_ENV.
	 * @param string $variable_name Name of a variable to retrieve.
	 * @param int[]  $flags         Array of supported filter options and flags.
	 *                              Accepts `FILTER_REQUIRE_ARRAY` in order to require the input to be an array.
	 *                              Accepts `FILTER_FLAG_NO_ENCODE_QUOTES` to prevent encoding of quotes.
	 * @return string|string[]|null|boolean Value of the requested variable on success, `false` if the filter fails, or `null` if the `$variable_name` variable is not set.
	 */
	function bboss_filter_input_string( $type, $variable_name, $flags = array() ) {

		$require_array = in_array( FILTER_REQUIRE_ARRAY, $flags, true );

		/**
		 * The value is read through wp_strip_all_tags().
		 *
		 * This differs from strip_tags() because it removes the contents of
		 * the `<script>` and `<style>` tags. E.g. `strip_tags( '<script>something</script>' )`
		 * will return 'something'. wp_strip_all_tags will return ''
		 */
		$string = filter_input( $type, $variable_name, FILTER_CALLBACK, array( 'options' => 'wp_strip_all_tags' ) );

		// FILTER_CALLBACK does not enforce the shape: an array where a string is expected (or the reverse) fails.
		if ( null !== $string && is_array( $string ) !== $require_array ) {
			$string = false;
		}

		// If we have an empty string or the input var isn't found we can return early.
		if ( empty( $string ) ) {
			return $string;
		}

		// A nested array is not supported: its place holds an empty string.
		if ( $require_array ) {
			foreach ( $string as $key => $value ) {
				if ( is_array( $value ) ) {
					$string[ $key ] = '';
				}
			}
		}

		if ( ! in_array( FILTER_FLAG_NO_ENCODE_QUOTES, $flags, true ) ) {
			$string = str_replace( array( "'", '"' ), array( '&#39;', '&#34;' ), $string );
		}

		return $string;

	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_filter_input_string' ) && ! function_exists( 'bb_filter_input_string' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_filter_input_string()}.
		 *
		 * @deprecated Use bboss_filter_input_string() instead.
		 */
		function bb_filter_input_string( $type, $variable_name, $flags = array() ) {
			return bboss_filter_input_string( $type, $variable_name, $flags );
		}
	}
	// @bbwt-com-end compat-layer

}

if ( ! function_exists( 'bboss_filter_var_string' ) ) {
	/**
	 * Function used to sanitize user input in a manner similar to the (deprecated) FILTER_SANITIZE_STRING.
	 *
	 * In many cases, the usage of `FILTER_SANITIZE_STRING` can be easily replaced with `FILTER_SANITIZE_FULL_SPECIAL_CHARS` but
	 * in some cases, especially when storing the user input, encoding all special characters can result in an stored XSS injection
	 * so this function can be used to preserve the pre PHP 8.1 behavior where sanitization is expected during the retrieval
	 * of user input.
	 *
	 * @since BuddyBoss 2.3.0
	 *
	 * @param string $variable_name Name of a variable to retrieve.
	 * @param int[]  $flags         Array of supported filter options and flags.
	 *                              Accepts `FILTER_REQUIRE_ARRAY` in order to require the input to be an array.
	 *                              Accepts `FILTER_FLAG_NO_ENCODE_QUOTES` to prevent encoding of quotes.
	 * @return string|string[]|null|boolean Value of the requested variable on success, `false` if the filter fails, or `null` if the `$variable_name` variable is not set.
	 */
	function bboss_filter_var_string( $variable_name, $flags = array() ) {

		$require_array = in_array( FILTER_REQUIRE_ARRAY, $flags, true );

		/**
		 * The value is read through wp_strip_all_tags().
		 *
		 * This differs from strip_tags() because it removes the contents of
		 * the `<script>` and `<style>` tags. E.g. `strip_tags( '<script>something</script>' )`
		 * will return 'something'. wp_strip_all_tags will return ''
		 */
		$string = filter_var( $variable_name, FILTER_CALLBACK, array( 'options' => 'wp_strip_all_tags' ) );

		// FILTER_CALLBACK does not enforce the shape: an array where a string is expected (or the reverse) fails.
		if ( null !== $string && is_array( $string ) !== $require_array ) {
			$string = false;
		}

		// If we have an empty string or the input var isn't found we can return early.
		if ( empty( $string ) ) {
			return $string;
		}

		// A nested array is not supported: its place holds an empty string.
		if ( $require_array ) {
			foreach ( $string as $key => $value ) {
				if ( is_array( $value ) ) {
					$string[ $key ] = '';
				}
			}
		}

		if ( ! in_array( FILTER_FLAG_NO_ENCODE_QUOTES, $flags, true ) ) {
			$string = str_replace( array( "'", '"' ), array( '&#39;', '&#34;' ), $string );
		}

		return $string;

	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_filter_var_string' ) && ! function_exists( 'bb_filter_var_string' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_filter_var_string()}.
		 *
		 * @deprecated Use bboss_filter_var_string() instead.
		 */
		function bb_filter_var_string( $variable_name, $flags = array() ) {
			return bboss_filter_var_string( $variable_name, $flags );
		}
	}
	// @bbwt-com-end compat-layer

}

/**
 * Sanitizes posted content that is read before its save-time filters run.
 *
 * Removes the control characters that every kses filter removes as its first step
 * (tab, line feed and carriage return are kept). Nothing else is changed, so the
 * validation, the hooks and the save-time filters that follow receive the text as
 * it was typed. Values that are not strings are returned unchanged.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $content Posted value.
 *
 * @return mixed Sanitized string, or the value unchanged when it is not a string.
 */
function bboss_sanitize_posted_content( $content ) {
	return is_string( $content ) ? wp_kses_no_null( $content, array( 'slash_zero' => 'keep' ) ) : $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_posted_content' ) && ! function_exists( 'bb_sanitize_posted_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_posted_content()}.
	 *
	 * @deprecated Use bboss_sanitize_posted_content() instead.
	 */
	function bb_sanitize_posted_content( $content ) {
		return bboss_sanitize_posted_content( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes a percent-encoded string before it is decoded.
 *
 * For a query string, or a cookie written with rawurlencode() / http_build_query():
 * removes the characters that percent-encoded data never contains (control
 * characters, space, double quote, less-than and greater-than).
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $value Percent-encoded value.
 *
 * @return string Sanitized string, empty when the value is not scalar.
 */
function bboss_sanitize_encoded_string( $value ) {
	return is_scalar( $value ) ? preg_replace( '/[\x00-\x20\x7F"<>]/', '', (string) $value ) : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_encoded_string' ) && ! function_exists( 'bb_sanitize_encoded_string' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_encoded_string()}.
	 *
	 * @deprecated Use bboss_sanitize_encoded_string() instead.
	 */
	function bb_sanitize_encoded_string( $value ) {
		return bboss_sanitize_encoded_string( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes a string and returns every other type unchanged.
 *
 * Strings go through sanitize_text_field(); numbers, booleans and null keep
 * their type, for decoded values that are compared strictly.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $value Value to sanitize.
 *
 * @return mixed Sanitized string, or the value unchanged when it is not a string.
 */
function bboss_sanitize_text_keep_type( $value ) {
	return is_string( $value ) ? sanitize_text_field( $value ) : $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_text_keep_type' ) && ! function_exists( 'bb_sanitize_text_keep_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_text_keep_type()}.
	 *
	 * @deprecated Use bboss_sanitize_text_keep_type() instead.
	 */
	function bb_sanitize_text_keep_type( $value ) {
		return bboss_sanitize_text_keep_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prefix of the AJAX actions the plugin registers from a list of names.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return string Prefix, an empty string when the actions keep the name the scripts send.
 */
function bboss_ajax_action_prefix() {

	/**
	 * Filters the prefix of the AJAX actions the plugin registers from a list of names.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param string $prefix Prefix placed before the action name in the hook name.
	 */
	return (string) apply_filters( 'bb_ajax_action_prefix', 'bboss_' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_action_prefix' ) && ! function_exists( 'bb_ajax_action_prefix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_action_prefix()}.
	 *
	 * @deprecated Use bboss_ajax_action_prefix() instead.
	 */
	function bb_ajax_action_prefix() {
		return bboss_ajax_action_prefix();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-start legacy-ajax-actions
add_filter( 'bb_ajax_action_prefix', '__return_empty_string' );
// @bbwt-com-end legacy-ajax-actions

/**
 * Hook name of an AJAX action the plugin registers from a list of names.
 *
 * With a prefix the hook is `wp_ajax_{prefix}{action}`: the name is recorded so a request that
 * sends the action without the prefix reaches it (see bboss_ajax_route_request_action()).
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $action   Action name as the scripts send it.
 * @param bool   $nopriv   Optional. True for the hook of logged-out requests. Default false.
 * @param bool   $register Optional. False to look the hook name up only: an action that was not
 *                         registered through this function keeps its own hook name. Default true.
 *
 * @return string Hook name.
 */
function bboss_ajax_action_hook( $action, $nopriv = false, $register = true ) {
	static $registered = array();

	$base   = $nopriv ? 'wp_ajax_nopriv_' : 'wp_ajax_';
	$prefix = bboss_ajax_action_prefix();

	if ( '' === $prefix ) {
		return $base . $action;
	}

	if ( ! $register ) {
		return isset( $registered[ $action ] ) ? $base . $prefix . $action : $base . $action;
	}

	if ( ! isset( $registered[ $action ][ $base ] ) ) {
		$registered[ $action ][ $base ] = true;

		// Before the handler runs, the request gets back the action name the scripts sent.
		add_action( $base . $prefix . $action, 'bb_ajax_restore_request_action', 0 );
	}

	return $base . $prefix . $action;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_action_hook' ) && ! function_exists( 'bb_ajax_action_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_action_hook()}.
	 *
	 * @deprecated Use bboss_ajax_action_hook() instead.
	 */
	function bb_ajax_action_hook( $action, $nopriv = false, $register = true ) {
		return bboss_ajax_action_hook( $action, $nopriv, $register );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends a request for one of the plugin's listed AJAX actions to its prefixed hook.
 *
 * Runs last on `admin_init`, which admin-ajax.php fires right before it reads the action. Nothing
 * is changed when the prefix is empty, when the action is not one registered through
 * bboss_ajax_action_hook(), or when something else already answers the name as it was sent.
 *
 * @since BuddyBoss [BBVERSION]
 */
function bboss_ajax_route_request_action() {
	$prefix = bboss_ajax_action_prefix();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks the hook; each handler checks its own nonce.
	if ( '' === $prefix || ! wp_doing_ajax() || empty( $_REQUEST['action'] ) || ! is_string( $_REQUEST['action'] ) ) {
		return;
	}

	$action = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) );
	$nopriv = ! is_user_logged_in();
	$sent   = ( $nopriv ? 'wp_ajax_nopriv_' : 'wp_ajax_' ) . $action;

	if ( bboss_ajax_action_hook( $action, $nopriv, false ) === $sent || has_action( $sent ) ) {
		return;
	}

	$_REQUEST['action'] = $prefix . $action;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_route_request_action' ) && ! function_exists( 'bb_ajax_route_request_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_route_request_action()}.
	 *
	 * @deprecated Use bboss_ajax_route_request_action() instead.
	 */
	function bb_ajax_route_request_action() {
		return bboss_ajax_route_request_action();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_init', 'bb_ajax_route_request_action', PHP_INT_MAX );

/**
 * Gives the request back the action name the scripts sent, before a prefixed handler runs.
 *
 * The handlers and the code they call compare the posted action with the names of the list, so
 * they must not see the prefix.
 *
 * @since BuddyBoss [BBVERSION]
 */
function bboss_ajax_restore_request_action() {
	$prefix = bboss_ajax_action_prefix();
	$hook   = current_action();
	$base   = 0 === strpos( $hook, 'wp_ajax_nopriv_' ) ? 'wp_ajax_nopriv_' : 'wp_ajax_';

	if ( '' === $prefix || 0 !== strpos( $hook, $base . $prefix ) ) {
		return;
	}

	$action = substr( $hook, strlen( $base . $prefix ) );

	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- sets the name of the running action; each handler checks its own nonce.
	$_REQUEST['action'] = $action;

	if ( isset( $_POST['action'] ) ) {
		$_POST['action'] = $action;
	}

	if ( isset( $_GET['action'] ) ) {
		$_GET['action'] = $action;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_restore_request_action' ) && ! function_exists( 'bb_ajax_restore_request_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_restore_request_action()}.
	 *
	 * @deprecated Use bboss_ajax_restore_request_action() instead.
	 */
	function bb_ajax_restore_request_action() {
		return bboss_ajax_restore_request_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Decodes a JSON string that came from the request and sanitizes every decoded value.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed    $json        JSON string (already unslashed).
 * @param callable $callback    Sanitizer for each value. 'sanitize_text_field' also turns numbers and
 *                              booleans into strings, exactly like map_deep( …, 'sanitize_text_field' );
 *                              pass a callback that returns non-strings unchanged where the type must be kept.
 * @param bool     $associative Decode objects as arrays.
 * @param int      $depth       Maximum nesting depth.
 * @param int      $flags       json_decode() flags.
 *
 * @return mixed Sanitized value, null when the JSON cannot be decoded.
 */
function bboss_sanitize_json_input( $json, $callback = 'sanitize_text_field', $associative = true, $depth = 512, $flags = 0 ) {
	if ( ! is_string( $json ) ) {
		return null;
	}

	$decoded = json_decode( $json, $associative, $depth, $flags );

	// A document that cannot be decoded (or the JSON literal null) stays null whatever the callback is.
	return null === $decoded ? null : map_deep( $decoded, $callback );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_json_input' ) && ! function_exists( 'bb_sanitize_json_input' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_json_input()}.
	 *
	 * @deprecated Use bboss_sanitize_json_input() instead.
	 */
	function bb_sanitize_json_input( $json, $callback = 'sanitize_text_field', $associative = true, $depth = 512, $flags = 0 ) {
		return bboss_sanitize_json_input( $json, $callback, $associative, $depth, $flags );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes one message recipient (a username, nicename, nickname or user ID) read from the request.
 *
 * Removes invalid UTF-8, tags and surrounding whitespace, none of which a recipient
 * can hold. Percent-encoded characters are kept for username compatibility mode.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $recipient Recipient as posted.
 *
 * @return string Sanitized recipient, empty when the value is not scalar.
 */
function bboss_messages_sanitize_recipient( $recipient ) {
	return is_scalar( $recipient ) ? trim( wp_strip_all_tags( wp_check_invalid_utf8( (string) $recipient ) ) ) : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_messages_sanitize_recipient' ) && ! function_exists( 'bb_messages_sanitize_recipient' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_messages_sanitize_recipient()}.
	 *
	 * @deprecated Use bboss_messages_sanitize_recipient() instead.
	 */
	function bb_messages_sanitize_recipient( $recipient ) {
		return bboss_messages_sanitize_recipient( $recipient );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return to check its working with WP CLI or not.
 *
 * @since BuddyBoss 2.3.50
 *
 * @return bool
 */
function bboss_is_wp_cli() {
	return defined( 'WP_CLI' ) && WP_CLI;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_wp_cli' ) && ! function_exists( 'bb_is_wp_cli' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_wp_cli()}.
	 *
	 * @deprecated Use bboss_is_wp_cli() instead.
	 */
	function bb_is_wp_cli() {
		return bboss_is_wp_cli();
	}
}
// @bbwt-com-end compat-layer


/**
 * Download an image from the specified URL and attach it to a post.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param string $file The URL of the image to download.
 *
 * @return int|void
 */
function bboss_bb_media_sideload_attachment( $file ) {
	if ( empty( $file ) ) {
		return;
	}

	// Set variables for storage, fix file filename for query strings.
	preg_match( '/[^\?]+\.(jpe?g|jpe|gif|png|svg|bmp|mp4)\b/i', $file, $matches );
	$file_array = array();

	if ( empty( $matches ) ) {
		return;
	}

	$file_array['name'] = basename( $matches[0] );

	// Download file to temp location.
	$server_protocol = isset( $_SERVER['SERVER_PROTOCOL'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PROTOCOL'] ) ) : 'HTTP/1.1';
	$protocol        = strtolower( substr( $server_protocol, 0, strpos( $server_protocol, '/' ) ) );
	$file            = preg_replace( '/^:*?\/\//', $protocol . '://', $file );
	$file            = str_replace( '&amp;', '&', $file );

	// Load function download_url if not exists.
	if ( ! function_exists( 'download_url' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file_array['tmp_name'] = download_url( $file );

	// If error storing temporarily, return the error.
	if ( is_wp_error( $file_array['tmp_name'] ) ) {
		return;
	}

	// Do the validation and storage stuff.
	$id = bboss_bb_media_handle_sideload( $file_array );

	// If error storing permanently, unlink.
	if ( is_wp_error( $id ) ) {
		return;
	}

	return $id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_media_sideload_attachment' ) && ! function_exists( 'bb_media_sideload_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_media_sideload_attachment()}.
	 *
	 * @deprecated Use bboss_bb_media_sideload_attachment() instead.
	 */
	function bb_media_sideload_attachment( $file ) {
		return bboss_bb_media_sideload_attachment( $file );
	}
}
// @bbwt-com-end compat-layer


/**
 * This handles a sideloaded file in the same way as an uploaded file is handled by {@link media_handle_upload()}
 *
 * @since BuddyBoss 2.3.60
 *
 * @param array $file_array Array similar to a {@link $_FILES} upload array.
 * @param array $post_data  allows you to overwrite some of the attachment.
 *
 * @return int|object The ID of the attachment or a WP_Error on failure
 */
function bboss_bb_media_handle_sideload( $file_array, $post_data = array() ) {

	$overrides = array( 'test_form' => false );

	$time = current_time( 'mysql' );
	if ( $post = get_post() ) {
		if ( substr( $post->post_date, 0, 4 ) > 0 ) {
			$time = $post->post_date;
		}
	}

	if ( ! function_exists( 'wp_handle_sideload' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file = wp_handle_sideload( $file_array, $overrides, $time );
	if ( isset( $file['error'] ) ) {
		return new WP_Error( 'upload_error', $file['error'] );
	}

	$url     = $file['url'];
	$type    = $file['type'];
	$file    = $file['file'];
	$title   = preg_replace( '/\.[^.]+$/', '', basename( $file ) );
	$content = '';

	// Load function wp_read_image_metadata if not exists.
	if ( ! function_exists( 'wp_read_image_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	// Use image exif/iptc data for title and caption defaults if possible.
	if ( $image_meta = @wp_read_image_metadata( $file ) ) {
		if ( trim( $image_meta['title'] ) && ! is_numeric( sanitize_title( $image_meta['title'] ) ) ) {
			$title = $image_meta['title'];
		}
		if ( trim( $image_meta['caption'] ) ) {
			$content = $image_meta['caption'];
		}
	}

	if ( isset( $desc ) ) {
		$title = $desc;
	}

	// Construct the attachment array.
	$attachment = array_merge(
		array(
			'post_mime_type' => $type,
			'guid'           => $url,
			'post_title'     => $title,
			'post_content'   => $content,
		),
		$post_data
	);

	// This should never be set as it would then overwrite an existing attachment.
	if ( isset( $attachment['ID'] ) ) {
		unset( $attachment['ID'] );
	}

	// Save the attachment metadata.
	$id = wp_insert_attachment( $attachment, $file );

	if ( ! is_wp_error( $id ) ) {
		// wp_generate_attachment_metadata() calls wp_read_video_metadata() for the .mp4 files that bb_media_sideload_attachment() accepts.
		if ( ! function_exists( 'wp_read_video_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	}

	return $id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_media_handle_sideload' ) && ! function_exists( 'bb_media_handle_sideload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_media_handle_sideload()}.
	 *
	 * @deprecated Use bboss_bb_media_handle_sideload() instead.
	 */
	function bb_media_handle_sideload( $file_array, $post_data = array() ) {
		return bboss_bb_media_handle_sideload( $file_array, $post_data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the notification type is enabled or not.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param string $notification_type Notification type.
 * @param string $type              Type of notification.
 *
 * @return bool
 */
function bboss_is_notification_type_enabled( $notification_type, $type = 'main' ) {

	if ( empty( $notification_type ) ) {
		return false;
	}

	// Check If given notification type is enabled or disabled in DB.
	$enabled_notifications = bboss_get_option( 'bb_enabled_notification', array() );

	if (
		! empty( $enabled_notifications[ $notification_type ] ) &&
		isset( $enabled_notifications[ $notification_type ][ $type ] )
	) {
		return 'yes' === $enabled_notifications[ $notification_type ][ $type ];
	}

	// Check if default notification type is already set.
	$notification_preferences = bboss_register_notification_preferences();
	$all_preferences          = array();
	if ( ! empty( $notification_preferences ) ) {
		foreach ( $notification_preferences as $preference ) {
			if ( ! empty( $preference['fields'] ) ) {
				$all_preferences = array_merge( $all_preferences, $preference['fields'] );
			}
		}
	}

	if ( ! empty( $all_preferences ) ) {
		$notifications = array_column( $all_preferences, 'default', 'key' );

		return ! empty( $notifications[ $notification_type ] ) && 'yes' === $notifications[ $notification_type ];
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_notification_type_enabled' ) && ! function_exists( 'bb_is_notification_type_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_notification_type_enabled()}.
	 *
	 * @deprecated Use bboss_is_notification_type_enabled() instead.
	 */
	function bb_is_notification_type_enabled( $notification_type, $type = 'main' ) {
		return bboss_is_notification_type_enabled( $notification_type, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enable the notification type if disabled.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param string $notification_type Notification type.
 * @param string $type              Type of notification.
 *
 * @return bool
 */
function bboss_enable_notification_type( $notification_type, $type = 'main' ) {

	if ( empty( $notification_type ) ) {
		return false;
	}

	// Check if notification types is already enable or not.
	if ( bboss_is_notification_type_enabled( $notification_type, $type ) ) {
		return false;
	}

	if (
		( 'web' === $type && ! bboss_web_push_notification_enabled() ) ||
		( 'app' === $type && ! bboss_app_notification_enabled() )
	) {
		return false;
	}

	$enabled_notification = bboss_get_option( 'bb_enabled_notification', array() );

	$enabled_notification[ $notification_type ][ $type ] = 'yes';
	update_option( 'bb_enabled_notification', $enabled_notification );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enable_notification_type' ) && ! function_exists( 'bb_enable_notification_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enable_notification_type()}.
	 *
	 * @deprecated Use bboss_enable_notification_type() instead.
	 */
	function bb_enable_notification_type( $notification_type, $type = 'main' ) {
		return bboss_enable_notification_type( $notification_type, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Disable the notification type if enabled.
 *
 * @since BuddyBoss 2.3.60
 *
 * @param string $notification_type Notification type.
 * @param string $type              Type of notification.
 *
 * @return bool
 */
function bboss_disable_notification_type( $notification_type, $type = 'main' ) {

	if ( empty( $notification_type ) ) {
		return false;
	}

	// Check if notification types is already disable or not.
	if ( ! bboss_is_notification_type_enabled( $notification_type, $type ) ) {
		return false;
	}

	if (
		( 'web' === $type && ! bboss_web_push_notification_enabled() ) ||
		( 'app' === $type && ! bboss_app_notification_enabled() )
	) {
		return false;
	}

	$enabled_notification = bboss_get_option( 'bb_enabled_notification', array() );

	$enabled_notification[ $notification_type ][ $type ] = 'no';
	update_option( 'bb_enabled_notification', $enabled_notification );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_disable_notification_type' ) && ! function_exists( 'bb_disable_notification_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_disable_notification_type()}.
	 *
	 * @deprecated Use bboss_disable_notification_type() instead.
	 */
	function bb_disable_notification_type( $notification_type, $type = 'main' ) {
		return bboss_disable_notification_type( $notification_type, $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the requested URL is from same site.
 *
 * @since BuddyBoss 2.4.00
 *
 * @param string $url URL to check.
 *
 * @return bool
 */
function bboss_is_same_site_url( $url ) {
	$parsed_url = wp_parse_url( $url );
	$home_url   = wp_parse_url( home_url( '/' ) );

	if ( ! empty( $parsed_url['host'] ) && ! empty( $parsed_url['scheme'] ) ) {
		return ( strtolower( $parsed_url['host'] ) === strtolower( $home_url['host'] ) ) && ( $parsed_url['scheme'] === $home_url['scheme'] );
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_same_site_url' ) && ! function_exists( 'bb_is_same_site_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_same_site_url()}.
	 *
	 * @deprecated Use bboss_is_same_site_url() instead.
	 */
	function bb_is_same_site_url( $url ) {
		return bboss_is_same_site_url( $url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if email address allowed to register.
 *
 * @since BuddyBoss 2.4.11
 *
 * @param string $email Email address.
 *
 * @return bool
 */
function bboss_is_allowed_register_email_address( $email = '' ) {

	$email = strtolower( trim( $email ) );
	if ( empty( $email ) || ( ! is_email( $email ) ) ) {
		return false;
	}

	$domain_restrictions = bboss_domain_restrictions_setting();
	$email_restrictions  = bboss_email_restrictions_setting();

	// No restrictions or custom registration enabled then return true.
	if (
		(
			empty( $domain_restrictions ) &&
			empty( $email_restrictions )
		) ||
		bboss_allow_custom_registration()
	) {
		return true;
	}

	// Check if the email address is allowed or not.
	foreach ( $email_restrictions as $key => $rule ) {
		$rule_email = ( ! empty( $rule['address'] ) ? strtolower( trim( $rule['address'] ) ) : '' );

		// Split the email addresses into parts using '@'.
		$rule_email_parts  = explode( '@', $rule_email );
		$input_email_parts = explode( '@', $email );

		// Remove aliases, everything after '+'.
		$rule_email_user  = explode( '+', $rule_email_parts[0] )[0];
		$input_email_user = explode( '+', $input_email_parts[0] )[0];

		// Compose the email address without the alias.
		$rule_email  = $rule_email_user . '@' . $rule_email_parts[1];
		$input_email = $input_email_user . '@' . $input_email_parts[1];

		if ( $input_email === $rule_email ) {
			if ( 'always_allow' === $rule['condition'] ) {
				return true;
			} elseif ( 'never_allow' === $rule['condition'] ) {
				return false;
			}
		}
	}

	// Split the email into parts.
	$email_parts = explode( '@', $email );
	if ( count( $email_parts ) === 2 ) {
		$domain_and_ext = $email_parts[1];
		$domain_parts   = explode( '.', $domain_and_ext );
		if ( count( $domain_parts ) >= 2 ) {
			$extension = array_pop( $domain_parts );
		} else {
			return false;
		}
	} else {
		return false;
	}

	// Check condition the email domain.
	$is_allowed = '';
	$only_allow = false;
	foreach ( $domain_restrictions as $key => $rule ) {

		$rule_domain    = strtolower( trim( $rule['domain'] ) );
		$rule_tld       = strtolower( trim( $rule['tld'] ) );
		$rule_condition = $rule['condition'];

		if ( 'only_allow' === $rule_condition ) {
			$only_allow = true;
		}

		// Exact match with domain and extension.
		if ( $domain_and_ext === $rule_domain . '.' . $rule_tld ) {
			if ( 'only_allow' === $rule_condition ) {
				return true;
			} elseif ( 'always_allow' === $rule_condition ) {
				return true;
			} elseif ( 'never_allow' === $rule_condition ) {
				return false;
			}

			// Domain starting with placeholder.
		} elseif ( 0 === strpos( $rule_domain, '*.' ) && $extension === $rule_tld ) {
			$pattern = preg_quote( $rule_domain . '.' . $rule_tld, '/' );
			$pattern = str_replace( '\*', '[a-zA-Z0-9.-]*', $pattern );
			$pattern = "/$pattern$/";

			if ( preg_match( $pattern, $domain_and_ext ) ) {
				if ( 'only_allow' === $rule_condition ) {
					$is_allowed = true;
				} elseif ( 'always_allow' === $rule_condition ) {
					$is_allowed = true;
				} elseif ( 'never_allow' === $rule_condition ) {
					$is_allowed = false;
				}
			}

			// Domain with * as placeholder.
		} elseif ( '*' === $rule_domain && $extension === $rule_tld ) {
			if ( 'only_allow' === $rule_condition ) {
				$is_allowed = true;
			} elseif ( 'always_allow' === $rule_condition ) {
				$is_allowed = true;
			} elseif ( 'never_allow' === $rule_condition ) {
				$is_allowed = false;
			}
		}
	}

	// If only allowed occurred but rules not matched.
	if ( true === $only_allow && '' === $is_allowed ) {
		return false;
	}

	// If no matching found, allow registration by default.
	if ( '' === $is_allowed ) {
		return true;
	} else {
		return $is_allowed;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_allowed_register_email_address' ) && ! function_exists( 'bb_is_allowed_register_email_address' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_allowed_register_email_address()}.
	 *
	 * @deprecated Use bboss_is_allowed_register_email_address() instead.
	 */
	function bb_is_allowed_register_email_address( $email = '' ) {
		return bboss_is_allowed_register_email_address( $email );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to load the instance of the class BBoss_Reaction.
 *
 * @since BuddyBoss 2.4.30
 *
 * @return BBoss_Reaction|null
 */
function bboss_load_reaction() {
	if ( class_exists( 'BBoss_Reaction' ) ) {
		return BBoss_Reaction::instance();
	}
	return null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_reaction' ) && ! function_exists( 'bb_load_reaction' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_reaction()}.
	 *
	 * @deprecated Use bboss_load_reaction() instead.
	 */
	function bb_load_reaction() {
		return bboss_load_reaction();
	}
}
// @bbwt-com-end compat-layer


/**
 * Wrapper function to get the redirect url as per action.
 *
 * @since BuddyBoss 2.4.70
 *
 * @param string $redirect_to Original redirect URL.
 * @param int    $user_id     User ID.
 * @param string $action      Type of action i.e. login or logout.
 *
 * @return string $redirect_to Updated redirect URL.
 */
function bboss_redirect_after_action( $redirect_to, $user_id = 0, $action = 'login' ) {
	$custom_url       = '';
	$redirect_setting = '';

	if ( 'login' === $action ) {
		$redirect_setting = bboss_login_redirection();
	} elseif ( 'logout' === $action ) {
		$redirect_setting = bboss_logout_redirection();
	}

	// Check if any page or custom URL is set.
	if ( '' !== $redirect_setting ) {
		if ( '0' === $redirect_setting ) {
			if ( 'login' === $action ) {
				$custom_url = esc_url( bboss_custom_login_redirection() );
			} elseif ( 'logout' === $action ) {
				$custom_url = esc_url( bboss_custom_logout_redirection() );
			}

			if ( ! empty( $custom_url ) ) {

				// Custom Page URL.
				$redirect_to = $custom_url;
			}
		} else {

			// Page ID.
			if (
				! empty( $redirect_setting ) &&
				is_numeric( $redirect_setting ) &&
				'publish' === get_post_status( $redirect_setting )
			) {
				$redirect_to = get_permalink( $redirect_setting );
			}
		}
	}

	// Check for profile type settings for login redirection.
	if ( false !== bboss_member_type_enable_disable() ) {
		$member_type = bboss_get_member_type( $user_id );
		if ( false !== $member_type ) {
			$member_type_post_id = bboss_member_type_post_by_type( $member_type );
			if ( ! empty( $member_type_post_id ) ) {

				$member_type_redirect_setting = get_post_meta( $member_type_post_id, '_bp_member_type_' . $action . '_redirection', true );

				// Check if any page or custom URL is set.
				if ( '' !== $member_type_redirect_setting ) {

					$custom_url = '';
					if ( '0' === $member_type_redirect_setting ) {
						$custom_url = get_post_meta( $member_type_post_id, '_bp_member_type_custom_' . $action . '_redirection', true );
						if ( ! empty( $custom_url ) ) {

							// Custom Page URL.
							$redirect_to = $custom_url;
						}
					} else {

						// Page ID.
						if (
							! empty( $member_type_redirect_setting ) &&
							is_numeric( $member_type_redirect_setting ) &&
							'publish' === get_post_status( $member_type_redirect_setting )
						) {
							$redirect_to = get_permalink( $member_type_redirect_setting );
						}
					}
				}
			}
		}
	}

	// Support for custom third party URLs.
	if ( ! empty( $custom_url ) ) {
		add_filter( 'allowed_redirect_hosts', 'bb_redirection_allowed_third_party_domains' );
	}

	return $redirect_to;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_redirect_after_action' ) && ! function_exists( 'bb_redirect_after_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_redirect_after_action()}.
	 *
	 * @deprecated Use bboss_redirect_after_action() instead.
	 */
	function bb_redirect_after_action( $redirect_to, $user_id = 0, $action = 'login' ) {
		return bboss_redirect_after_action( $redirect_to, $user_id, $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove action which used in thord party class.
 *
 * @since BuddyBoss 2.5.00
 *
 * @param string $action Action name.
 * @param string $class  Class name.
 * @param string $method Method name.
 */
function bboss_remove_class_action( $action, $class, $method ) {
	global $wp_filter;
	if ( isset( $wp_filter[ $action ] ) ) {
		$len = strlen( $method );
		foreach ( $wp_filter[ $action ] as $pri => $actions ) {
			foreach ( $actions as $name => $def ) {
				if ( substr( $name, - $len ) === $method ) {
					if ( is_array( $def['function'] ) && ! empty( $def['function'] ) ) {
						if ( get_class( $def['function'][0] ) === $class ) {
							if ( is_object( $wp_filter[ $action ] ) && isset( $wp_filter[ $action ]->callbacks ) ) {
								unset( $wp_filter[ $action ]->callbacks[ $pri ][ $name ] );
							} else {
								unset( $wp_filter[ $action ][ $pri ][ $name ] );
							}
						}
					}
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_class_action' ) && ! function_exists( 'bb_remove_class_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_class_action()}.
	 *
	 * @deprecated Use bboss_remove_class_action() instead.
	 */
	function bb_remove_class_action( $action, $class, $method ) {
		return bboss_remove_class_action( $action, $class, $method );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve the current layout for BuddyBoss directories.
 * This function retrieves the current layout for BuddyBoss directories based on the specified action.
 * It checks whether the user is logged in, retrieves layout preferences from user meta or cookies,
 * and provides a default layout value if no user preferences are found.
 *
 * @since BuddyBoss 2.5.11
 *
 * @param string $action The directory action for which to retrieve the layout
 *                       (e.g. 'members', 'ld-course', 'groups').
 *
 * @return string The current layout format ('grid' or 'list').
 */
function bboss_get_directory_layout_preference( $action ) {
	if ( is_user_logged_in() ) {
		$existing_layouts = get_user_meta( get_current_user_id(), 'bb_layout_view', true );
	} else {
		$existing_layouts = ! empty( $_COOKIE['bb_layout_view'] ) ? bboss_sanitize_json_input( sanitize_text_field( rawurldecode( wp_kses( wp_unslash( $_COOKIE['bb_layout_view'] ), array() ) ) ) ) : array();
		$existing_layouts = is_array( $existing_layouts ) ? map_deep( $existing_layouts, 'sanitize_text_field' ) : array();
	}
	$default_value = '';
	if ( 'members' === $action ) {
		$default_value = bboss_profile_layout_default_format( 'grid' );
	} elseif ( 'groups' === $action ) {
		$default_value = bboss_group_layout_default_format( 'grid' );
	} elseif ( 'ld-course' === $action ) {
		$default_value = apply_filters( 'bb_learndash_course_layout', 'grid' );
	}

	return ! empty( $existing_layouts ) && ! empty( $existing_layouts[ $action ] ) ? $existing_layouts[ $action ] : $default_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_directory_layout_preference' ) && ! function_exists( 'bb_get_directory_layout_preference' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_directory_layout_preference()}.
	 *
	 * @deprecated Use bboss_get_directory_layout_preference() instead.
	 */
	function bb_get_directory_layout_preference( $action ) {
		return bboss_get_directory_layout_preference( $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check WP_Filesystem object available or not.
 *
 * @since BuddyBoss 2.5.50
 *
 * @return object
 */
function bboss_wp_filesystem() {
	global $wp_filesystem;

	if ( ! is_object( $wp_filesystem ) ) {

		// Check if WP_Filesystem not exists then include file.
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		WP_Filesystem();
	}

	return $wp_filesystem;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_wp_filesystem' ) && ! function_exists( 'bb_wp_filesystem' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_wp_filesystem()}.
	 *
	 * @deprecated Use bboss_wp_filesystem() instead.
	 */
	function bb_wp_filesystem() {
		return bboss_wp_filesystem();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to retrieve the first character of the give string and make it uppercase.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param string $string String to find first character.
 *
 * @return string
 */
function bboss_core_get_first_character( $string ) {
	if ( function_exists( 'mb_strtoupper' ) && function_exists( 'mb_substr' ) ) {
		$character = mb_strtoupper( mb_substr( $string, 0, 1 ) );
	} else {
		$character = strtoupper( substr( $string, 0, 1 ) );
	}

	// Allowed only english or number character.
	if ( ! preg_match( '/^[A-Za-z0-9]+$/i', $character ) ) {
		$character = '';
	}

	return strval( $character );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_first_character' ) && ! function_exists( 'bb_core_get_first_character' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_first_character()}.
	 *
	 * @deprecated Use bboss_core_get_first_character() instead.
	 */
	function bb_core_get_first_character( $string ) {
		return bboss_core_get_first_character( $string );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return pre-defined color palettes.
 *
 * @since BuddyBoss 2.5.50
 *
 * @return array
 */
function bboss_get_predefined_palette() {
	/**
	 * Filters the color palette should have a minimum of 12 color codes and a maximum of 21.
	 *
	 * @since BuddyBoss 2.16.0
	 *
	 * @param array $palette Array of color palette.
	 */
	return apply_filters(
		'bb_predefined_palette',
		array(
			1  => '#dc143c',
			2  => '#b22222',
			3  => '#8b0000',
			4  => '#663399',
			5  => '#4682b4',
			6  => '#8a2be2',
			7  => '#9400d3',
			8  => '#9932cc',
			9  => '#800080',
			10 => '#4b0082',
			11 => '#6a5acd',
			12 => '#c71585',
			13 => '#483d8b',
			14 => '#4169e1',
			15 => '#0000cd',
			16 => '#000080',
			17 => '#191970',
			18 => '#008000',
			19 => '#006400',
			20 => '#8b4513',
			21 => '#a0522d',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_predefined_palette' ) && ! function_exists( 'bb_get_predefined_palette' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_predefined_palette()}.
	 *
	 * @deprecated Use bboss_get_predefined_palette() instead.
	 */
	function bb_get_predefined_palette() {
		return bboss_get_predefined_palette();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to retrieve the default PNG avatar if don't exists then generate.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param array $params Array of avatar details.
 *
 * @return string
 */
function bboss_get_default_png_avatar( $params ) {
	$object  = $params['object'] ?? 'user';
	$item_id = $params['item_id'] ?? 0;

	$user_fallback_avatar  = bboss()->plugin_url . 'bboss-core/images/profile-avatar-buddyboss.png';
	$group_fallback_avatar  = bboss()->plugin_url . 'bboss-core/images/group-avatar-buddyboss.png';

	if ( empty( $item_id ) ) {
		return ( 'user' === $object ) ? $user_fallback_avatar : $group_fallback_avatar;
	}

	if ( 'user' === $object ) {

		// If user deleted then fallback the buddyboss avatar.
		$user = get_userdata( $item_id );
		if ( empty( $user ) || ! empty( $user->deleted ) ) {
			bboss_delete_default_user_png_avatar( array( $item_id ) );
			return $user_fallback_avatar;
		}

		$avatar_image_url = get_user_meta( $item_id, 'default-user-avatar-png', true );
	} else {

		// If group deleted then fallback the buddyboss avatar.
		$group = new BBoss_Groups_Group( (int) $item_id );
		if ( empty( $group ) || empty( $group->id ) ) {
			bboss_delete_default_group_png_avatar( array( $item_id ) );
			return $group_fallback_avatar;
		}

		$avatar_image_url = bboss_groups_get_groupmeta( $item_id, 'default-group-avatar-png', true );
	}

	if ( ! empty( $avatar_image_url ) ) {
		$avatar_image_path = str_replace( bboss_core_get_upload_dir( 'url' ), bboss_core_avatar_upload_path(), $avatar_image_url );
		if ( ! file_exists( $avatar_image_path ) ) {
			$avatar_image_url = '';
		}
	}

	if ( empty( $avatar_image_url ) ) {
		$avatar_image_url = bboss_generate_default_avatar( $params )['url'];
	}

	return ! empty( $avatar_image_url ) ? $avatar_image_url : ( ( 'user' === $object ) ? $user_fallback_avatar : $group_fallback_avatar );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_default_png_avatar' ) && ! function_exists( 'bb_get_default_png_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_default_png_avatar()}.
	 *
	 * @deprecated Use bboss_get_default_png_avatar() instead.
	 */
	function bb_get_default_png_avatar( $params ) {
		return bboss_get_default_png_avatar( $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to prepare array to generate the default PNG avatar.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param array $args Array of avatar details.
 *
 * @return array
 */
function bboss_generate_default_avatar( $args ) {
	$r = bboss_parse_args(
		$args,
		array(
			'item_id'   => 0,
			'object'    => 0,
			'item_name' => '',
		)
	);

	$prepare_response = array(
		'path' => '',
		'url'  => '',
	);

	// Check the image library is available or not.
	$image_library = _wp_image_editor_choose();

	if ( empty( $r['item_id'] ) || empty( $r['object'] ) || empty( $image_library ) ) {
		return $prepare_response;
	}

	if ( empty( $r['item_name'] ) ) {
		if ( 'user' === $r['object'] ) {
			$r['item_name'] = bboss_core_get_user_displayname( $r['item_id'] );
		} else {
			$group          = bboss_groups_get_group( $r['item_id'] );
			$r['item_name'] = bboss_get_group_name( $group );
		}
	}

	if ( empty( $r['item_name'] ) ) {
		return $prepare_response;
	}

	$char1 = bboss_core_get_first_character( $r['item_name'] );
	$char2 = '';
	if ( 'user' === $r['object'] ) {
		$display_format = bboss_core_display_name_format();
		if (
			'first_last_name' === $display_format &&
			function_exists( 'bboss_is_active' ) &&
			bboss_is_active( 'xprofile' )
		) {
			// Get the last field ID and its visibility.
			$last_filed_id    = bboss_xprofile_lastname_field_id();
			$field_visibility = bboss_xprofile_get_field_visibility_level( $last_filed_id, $r['item_id'] );

			// If visibility is public, then display the second character.
			if ( 'public' === $field_visibility ) {
				$last_name = bboss_xprofile_get_field_data( $last_filed_id, $r['item_id'] );
				if ( ! empty( $last_name ) ) {
					$char2 = bboss_core_get_first_character( $last_name );
				}
			}
		}
	}

	$item_name = strtoupper( $char1 . $char2 );
	if ( empty( $item_name ) && '0' !== $item_name ) {
		return $prepare_response;
	}

	$all_palettes = bboss_get_predefined_palette();
	if ( 'user' === $r['object'] ) {
		$palette = get_user_meta( $r['item_id'], 'default-user-avatar-png-background-color-palette', true );
	} else {
		$palette = bboss_groups_get_groupmeta( $r['item_id'], 'default-group-avatar-png-background-color-palette' );
	}

	if ( empty( $palette ) ) {
		$palette = array_rand( $all_palettes );
	}

	/**
	 * Set font family full path to render text on image.
	 *
	 * @since BuddyBoss 2.16.0
	 *
	 * @param string $font_family Full path of font family. It should be a TTF file.
	 */
	// Bundled font is a subset of Inter Medium (A-Z, a-z, 0-9, underscore): initials are English letters and digits only.
	$font_family = apply_filters( 'bb_default_png_avatar_font_family', trailingslashit( bboss()->plugin_dir ) . 'bboss-core/fonts/Inter-Medium.ttf' );

	if ( empty( $font_family ) ) {
		return $prepare_response;
	}

	// Setup default if empty.
	$bg_color = ! empty( $all_palettes[ $palette ] ) ? $all_palettes[ $palette ] : '#008000';

	/**
	 * Set font color to render text on image.
	 *
	 * @since BuddyBoss 2.16.0
	 *
	 * @param string $png_text_color The color of the font to display on image.
	 */
	$png_text_color = apply_filters( 'bb_default_png_avatar_text_color', '#FFFFFF' );
	if ( empty( $png_text_color ) ) {
		$png_text_color = '#FFFFFF';
	}

	/**
	 * Set font size to render text on image.
	 *
	 * @since BuddyBoss 2.16.0
	 *
	 * @param int $font_size The font size of the text to display on image.
	 */
	$font_size = (int) apply_filters( 'bb_default_png_avatar_text_font_size', 110 );
	if ( empty( $font_size ) ) {
		$font_size = 120;
	}

	// Generate filename.
	$filename = time() . $r['item_id'] . '.png';

	// Set upload directory and URL based on object.
	$file_path = bboss_core_avatar_upload_path() . '/group-avatars/default/' . $r['item_id'] . '/';
	$file_url  = bboss_core_get_upload_dir( 'url' ) . '/group-avatars/default/' . $r['item_id'] . '/' . $filename;
	if ( 'user' === $r['object'] ) {
		$file_path = bboss_core_avatar_upload_path() . '/avatars/default/' . $r['item_id'] . '/';
		$file_url  = bboss_core_get_upload_dir( 'url' ) . '/avatars/default/' . $r['item_id'] . '/' . $filename;
	}

	$wp_filesystem = bboss_wp_filesystem();
	$wp_filesystem->rmdir( $file_path, true );
	$wp_filesystem->mkdir( $file_path, FS_CHMOD_DIR );

	$file           = $file_path . $filename;
	$chose_editor   = _wp_image_editor_choose();
	$default_avatar = '';

	// Set up image editor object.
	$image_editor = wp_get_image_editor( bboss()->plugin_dir . 'bboss-core/images/blank.png' );

	// Check if image editor is available and create text on the image.
	if ( ! is_wp_error( $image_editor ) ) {
		$text_dimensions = imagettfbbox( $font_size, 0, $font_family, $item_name );

		// Extract width and height from the bounding box.
		$text_width  = abs( $text_dimensions[2] - $text_dimensions[0] ); // Width (right - left).
		$text_height = abs( $text_dimensions[5] - $text_dimensions[3] ); // Height (bottom - top).

		$image_size   = $image_editor->get_size();
		$image_width  = $image_size['width'];
		$image_height = $image_size['height'];

		$text_x = ( ( $image_width - $text_width ) / 2 ) - $text_dimensions[0];
		$text_y = ( ( $image_height + $text_height ) / 2 ) - 3;

		$rf_image_editor = new ReflectionClass( $image_editor );
		$property        = $rf_image_editor->getProperty( 'image' );
		$property->setAccessible( true );
		$image = $property->getValue( $image_editor );

		if ( false !== strpos( $chose_editor, 'WP_Image_Editor_GD' ) || ! class_exists( 'Imagick' ) ) {
			// Define the background color.
			$filtered_bg_color = imagecolorallocate( $image, hexdec( substr( $bg_color, 1, 2 ) ), hexdec( substr( $bg_color, 3, 2 ) ), hexdec( substr( $bg_color, 5, 2 ) ) );
			$text_color        = imagecolorallocate( $image, hexdec( substr( $png_text_color, 1, 2 ) ), hexdec( substr( $png_text_color, 3, 2 ) ), hexdec( substr( $png_text_color, 5, 2 ) ) );

			imagefill( $image, 0, 0, $filtered_bg_color );
			imagettftext( $image, $font_size, 0, $text_x, $text_y, $text_color, $font_family, $item_name );

		} else {
			$image = new Imagick();
			$image->setAntiAlias( true );
			$image->setResolution( 300, 300 );
			$image->newImage( $image_width, $image_height, new ImagickPixel( $bg_color ) );

			// Set up the text properties.
			$draw = new ImagickDraw();
			$draw->setFont( $font_family ); // Path to your TrueType font file.
			$draw->setResolution( 95, 95 ); // text resolution.
			$draw->setFontSize( $font_size ); // Font size.
			$draw->setFillColor( new ImagickPixel( $png_text_color ) ); // Text color.
			$draw->setGravity( Imagick::GRAVITY_CENTER ); // Set the text to be centered.

			// Add text to the image.
			$image->annotateImage( $draw, 0, 0, 0, $item_name );
			$image->setImageFormat( 'png' );
		}

		$property->setValue( $image_editor, $image );

		// Save the image with the text as a PNG.
		$result = $image_editor->save( $file, 'image/png' );

		if ( ! is_wp_error( $result ) ) {
			$default_avatar = $file_url;
		}
	}

	if ( ! empty( $default_avatar ) ) {

		if ( 'user' === $r['object'] ) {
			update_user_meta( $r['item_id'], 'default-user-avatar-png-background-color-palette', $palette );
		} else {
			bboss_groups_update_groupmeta( $r['item_id'], 'default-group-avatar-png-background-color-palette', $palette );
		}

		if ( 'user' === $r['object'] ) {
			update_user_meta( $r['item_id'], 'default-user-avatar-png', $default_avatar );
		} else {
			bboss_groups_update_groupmeta( $r['item_id'], 'default-group-avatar-png', $default_avatar );
		}

		$prepare_response['url']  = $default_avatar;
		$prepare_response['path'] = str_replace( bboss_core_get_upload_dir( 'url' ), bboss_core_avatar_upload_path(), $default_avatar );
	}

	return $prepare_response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_generate_default_avatar' ) && ! function_exists( 'bb_generate_default_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_generate_default_avatar()}.
	 *
	 * @deprecated Use bboss_generate_default_avatar() instead.
	 */
	function bb_generate_default_avatar( $args ) {
		return bboss_generate_default_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to delete the user default PNG avatar.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param array $item_ids      Array of user IDs.
 * @param bool  $is_delete_dir True then delete directory. Default true.
 *
 * @return void
 */
function bboss_delete_default_user_png_avatar( $item_ids = array(), $is_delete_dir = true ) {
	global $wpdb;

	$item_ids     = wp_parse_id_list( $item_ids );
	$delete_query = $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s", 'default-user-avatar-png' );
	if ( ! empty( $item_ids ) ) {
		$delete_query .= $wpdb->prepare( ' AND user_id IN (' . implode( ',', array_fill( 0, count( $item_ids ), '%d' ) ) . ')', $item_ids ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %d per id.
	}

	$wpdb->query( $delete_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- both parts are $wpdb->prepare()'d above (meta_key %s, one %d per user id).

	if ( $is_delete_dir ) {
		$wp_filesystem   = bboss_wp_filesystem();
		$user_avatar_dir = bboss_core_avatar_upload_path() . '/avatars/default/';
		if ( is_dir( $user_avatar_dir ) ) {
			if ( ! empty( $item_ids ) ) {
				foreach ( $item_ids as $user_id ) {
					$wp_filesystem->delete( $user_avatar_dir . $user_id . '/', true );
				}
			} else {
				$wp_filesystem->delete( $user_avatar_dir, true );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_delete_default_user_png_avatar' ) && ! function_exists( 'bb_delete_default_user_png_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_delete_default_user_png_avatar()}.
	 *
	 * @deprecated Use bboss_delete_default_user_png_avatar() instead.
	 */
	function bb_delete_default_user_png_avatar( $item_ids = array(), $is_delete_dir = true ) {
		return bboss_delete_default_user_png_avatar( $item_ids, $is_delete_dir );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to delete the group default PNG avatar.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param array $item_ids      Array of group IDs.
 * @param bool  $is_delete_dir True then delete directory. Default true.
 *
 * @return void
 */
function bboss_delete_default_group_png_avatar( $item_ids = array(), $is_delete_dir = true ) {
	global $wpdb, $bp;

	$item_ids     = wp_parse_id_list( $item_ids );
	$delete_query = $wpdb->prepare( "DELETE FROM {$bp->groups->table_name_groupmeta} WHERE meta_key = %s", 'default-group-avatar-png' );
	if ( ! empty( $item_ids ) ) {
		$delete_query .= $wpdb->prepare( ' AND group_id IN (' . implode( ',', array_fill( 0, count( $item_ids ), '%d' ) ) . ')', $item_ids ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %d per id.
	}

	$wpdb->query( $delete_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- both parts are $wpdb->prepare()'d above (meta_key %s, one %d per group id).

	if ( $is_delete_dir ) {
		$wp_filesystem    = bboss_wp_filesystem();
		$group_avatar_dir = bboss_core_avatar_upload_path() . '/group-avatars/default/';
		if ( is_dir( $group_avatar_dir ) ) {
			if ( ! empty( $item_ids ) ) {
				foreach ( $item_ids as $group_id ) {
					$wp_filesystem->delete( $group_avatar_dir . $group_id . '/', true );
				}
			} else {
				$wp_filesystem->delete( $group_avatar_dir, true );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_delete_default_group_png_avatar' ) && ! function_exists( 'bb_delete_default_group_png_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_delete_default_group_png_avatar()}.
	 *
	 * @deprecated Use bboss_delete_default_group_png_avatar() instead.
	 */
	function bb_delete_default_group_png_avatar( $item_ids = array(), $is_delete_dir = true ) {
		return bboss_delete_default_group_png_avatar( $item_ids, $is_delete_dir );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replace mention placeholders with user URLs in the given content.
 * This function searches for mention placeholders in the provided content (e.g., {{mention_user_id_XXXX}})
 * and replaces them with the corresponding user URLs using bboss_core_get_user_domain().
 *
 * @since BuddyBoss 2.5.50
 *
 * @param mixed $content The content containing mention placeholders to be replaced..
 *
 * @return mixed The content with mention placeholders replaced by user URLs.
 */
function bboss_mention_add_user_dynamic_link( $content ) {

	if ( empty( $content ) ) {
		return $content;
	}

	// Define a callback function for preg_replace_callback.
	$replace_callback = function ( $matches ) {
		$user_id = $matches[1];                     // Extract the user ID from the match.

		return esc_url( bboss_core_get_user_domain( $user_id ) ); // Replace this with your actual BuddyPress URL format.

	};

	return preg_replace_callback( '/{{mention_user_id_(\d+)}}/', $replace_callback, $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_mention_add_user_dynamic_link' ) && ! function_exists( 'bb_mention_add_user_dynamic_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_mention_add_user_dynamic_link()}.
	 *
	 * @deprecated Use bboss_mention_add_user_dynamic_link() instead.
	 */
	function bb_mention_add_user_dynamic_link( $content ) {
		return bboss_mention_add_user_dynamic_link( $content );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return string
 */
function bboss_pro_schedule_posts_version() {
	return '2.5.20';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_schedule_posts_version' ) && ! function_exists( 'bb_pro_schedule_posts_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_schedule_posts_version()}.
	 *
	 * @deprecated Use bboss_pro_schedule_posts_version() instead.
	 */
	function bb_pro_schedule_posts_version() {
		return bboss_pro_schedule_posts_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Function for writing logs to debug.log
 *
 * @param [mixed] $log The log entry that needs to be written into the debug.log.
 * @param [boolean] $always_print Optional. True then always print the log. Default false.
 *
 * @since BuddyBoss 2.6.40
 *
 * @return void
 */
function bboss_error_log( $log = '', $always_print = false ) {
	if (
		(
			defined( 'BB_DEBUG_LOG' ) &&
			true === BB_DEBUG_LOG
		) ||
		true === $always_print
	) {
		if ( is_array( $log ) || is_object( $log ) ) {
			error_log( print_r( $log, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r -- deliberate log entry for site administrators, not left-over debugging.
		} else {
			error_log( $log ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- deliberate log entry for site administrators, not left-over debugging.
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_error_log' ) && ! function_exists( 'bb_error_log' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_error_log()}.
	 *
	 * @deprecated Use bboss_error_log() instead.
	 */
	function bb_error_log( $log = '', $always_print = false ) {
		return bboss_error_log( $log, $always_print );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check if GD or Imagick library is enabled.
 *
 * @since BuddyBoss 2.6.40
 *
 * @return bool
 */
function bboss_is_gd_or_imagick_library_enabled() {
	static $is_enabled = '';

	if ( '' === $is_enabled ) {

		// Check if editor loaded successfully.
		if ( function_exists( '_wp_image_editor_choose' ) ) {
			$lib_loaded = _wp_image_editor_choose();
			if (
				! empty( $lib_loaded  ) &&
				! is_wp_error( $lib_loaded  ) &&
				(
					strpos( $lib_loaded, 'WP_Image_Editor_GD' ) !== false ||
					'WP_Image_Editor_Imagick' === $lib_loaded
				)
			) {
				$is_enabled = true;
			} else {
				$is_enabled = false;
			}
		} else {
			$is_enabled = extension_loaded( 'gd' ) || extension_loaded( 'imagick' );
		}
	}

	/**
	 * Filters the enabled/disabled value for image library.
	 *
	 * @since BuddyBoss 2.6.40
	 *
	 * @param bool $is_enabled True if enabled else false.
	 */
	return apply_filters( 'bb_is_gd_or_imagick_library_enabled', (bool) $is_enabled );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_gd_or_imagick_library_enabled' ) && ! function_exists( 'bb_is_gd_or_imagick_library_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_gd_or_imagick_library_enabled()}.
	 *
	 * @deprecated Use bboss_is_gd_or_imagick_library_enabled() instead.
	 */
	function bb_is_gd_or_imagick_library_enabled() {
		return bboss_is_gd_or_imagick_library_enabled();
	}
}
// @bbwt-com-end compat-layer



/**
 * Remove deleted user's last_activity entries from activity table.
 *
 * @since BuddyBoss 2.6.50
 *
 * @return void
 */
function bboss_remove_deleted_user_last_activities() {
	global $wpdb;

	// Get the BuddyPress table prefix if available, otherwise use the base prefix.
	$bp_prefix = function_exists( 'bboss_core_get_table_prefix' ) ? bboss_core_get_table_prefix() : $wpdb->base_prefix;

	// Check if the 'bp_activity' table exists.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$bp_prefix}bp_activity'" );

	if ( $table_exists ) {
		$sql = "DELETE a FROM {$bp_prefix}bp_activity a LEFT JOIN {$wpdb->users} u ON a.user_id = u.ID WHERE ( u.ID IS NULL OR u.user_status != 0 ) AND a.component = 'members' AND a.type = 'last_activity'";
		$wpdb->query( $sql ); // phpcs:ignore

		// Also remove duplicates last_activity per user if any.
		$duplicate_query = "DELETE a1 FROM {$bp_prefix}bp_activity a1 INNER JOIN {$bp_prefix}bp_activity a2 ON a1.user_id = a2.user_id AND a1.component = 'members' AND a1.type = 'last_activity' AND a1.id < a2.id AND a1.type = a2.type AND a1.component = a2.component";
		$wpdb->query( $duplicate_query ); // phpcs:ignore

		// Remove user meta entries for deleted users.
		$delete_query = "DELETE um FROM {$wpdb->usermeta} um LEFT JOIN {$wpdb->users} u ON um.user_id = u.ID WHERE um.meta_key = 'last_activity' AND u.ID IS NULL;";
		$wpdb->query( $delete_query ); // phpcs:ignore

		// Remove duplicate last_activity on user meta.
		$delete_query = "DELETE dups FROM {$wpdb->usermeta} AS dups INNER JOIN ( SELECT user_id, MAX(umeta_id) AS max_id  FROM {$wpdb->usermeta} WHERE meta_key = 'last_activity' GROUP BY user_id ) AS keepers ON dups.user_id = keepers.user_id AND dups.meta_key = 'last_activity' AND dups.umeta_id <> keepers.max_id;";
		$wpdb->query( $delete_query ); // phpcs:ignore
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_deleted_user_last_activities' ) && ! function_exists( 'bb_remove_deleted_user_last_activities' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_deleted_user_last_activities()}.
	 *
	 * @deprecated Use bboss_remove_deleted_user_last_activities() instead.
	 */
	function bb_remove_deleted_user_last_activities() {
		return bboss_remove_deleted_user_last_activities();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice for poll.
 *
 * @since BuddyBoss 2.6.10
 *
 * @return string
 */
function bboss_pro_poll_version() {
	return '2.6.00';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_poll_version' ) && ! function_exists( 'bb_pro_poll_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_poll_version()}.
	 *
	 * @deprecated Use bboss_pro_poll_version() instead.
	 */
	function bb_pro_poll_version() {
		return bboss_pro_poll_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Generates a JWT (JSON Web Token) that includes a URL, issued-at time, and expiration time.
 *
 * @since BuddyBoss 2.7.10
 *
 * @param array $payload {
 * Array containing the payload data for the JWT.
 *
 * @type string $url  The current URL for which the preview is being generated.
 * @type int    $iat  The issued-at time for the token, typically the current time.
 * @type int    $exp  The expiration time for the token, usually set to 2 minutes after creation.
 * }
 * @return string The generated JWT token as a string.
 */
function bboss_create_jwt( $payload ) {
	$secret_key        = wp_salt( 'nonce' );
	$header            = wp_json_encode(
		array(
			'typ' => 'JWT',
			'alg' => 'HS256',
		)
	);
	$encoded_header    = base64_encode( $header );
	$encoded_payload   = base64_encode( wp_json_encode( $payload ) );
	$signature         = hash_hmac( 'sha256', $encoded_header . '.' . $encoded_payload, $secret_key, true );
	$encoded_signature = base64_encode( $signature );

	return $encoded_header . '.' . $encoded_payload . '.' . $encoded_signature;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_create_jwt' ) && ! function_exists( 'bb_create_jwt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_create_jwt()}.
	 *
	 * @deprecated Use bboss_create_jwt() instead.
	 */
	function bb_create_jwt( $payload ) {
		return bboss_create_jwt( $payload );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validates a JWT (JSON Web Token) to check the signature of the provided JWT token and validates its payload,
 * including checking if the token is expired, and if the URL within the token matches the site's URL.
 *
 * @since BuddyBoss 2.7.10
 *
 * @param string $token The JWT token string to be validated.
 *
 * @return bool True if the token is valid, false if the token is invalid or expired.
 */
function bboss_validate_jwt( $token ) {
	$secret_key      = wp_salt( 'nonce' );
	$token_parts     = explode( '.', $token );
	$header          = ! empty( $token_parts[0] ) ? base64_decode( $token_parts[0] ) : array();
	$payload         = ! empty( $token_parts[1] ) ? base64_decode( $token_parts[1] ) : array();
	$signature       = ! empty( $token_parts[2] ) ? base64_decode( $token_parts[2] ) : '';
	$valid_signature = ! empty( $token_parts[0] ) && ! empty( $token_parts[1] ) ? hash_hmac( 'sha256', $token_parts[0] . '.' . $token_parts[1], $secret_key, true ) : '';

	if ( ! empty( $signature ) && ! empty( $valid_signature ) && hash_equals( $signature, $valid_signature ) ) {
		$decoded_payload = bboss_sanitize_json_input( $payload, 'bboss_sanitize_posted_content' );
		$currentTime     = time();

		if (
			! empty( $decoded_payload['exp'] ) &&
			$decoded_payload['exp'] >= $currentTime &&
			! empty( $decoded_payload['url'] ) &&
			bboss_is_same_site_url( $decoded_payload['url'] )
		) {
			return true; // JWT is valid
		}
	}

	return false; // JWT is invalid
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_validate_jwt' ) && ! function_exists( 'bb_validate_jwt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_validate_jwt()}.
	 *
	 * @deprecated Use bboss_validate_jwt() instead.
	 */
	function bb_validate_jwt( $token ) {
		return bboss_validate_jwt( $token );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieves all HTTP headers from the current request.
 *
 * @since BuddyBoss 2.7.10
 *
 * @return array An associative array of all HTTP headers from the current request.
 */
function bboss_get_all_headers() {

	if ( function_exists( 'getallheaders' ) ) {
		return getallheaders();
	}

	if ( ! is_array( $_SERVER ) ) {
		return array();
	}

	$headers = array();
	foreach ( wp_unslash( $_SERVER ) as $name => $value ) {
		if ( 'HTTP_' === substr( $name, 0, 5 ) ) {
			$headers[ str_replace( ' ', '-', strtolower( str_replace( '_', ' ', substr( $name, 5 ) ) ) ) ] = sanitize_text_field( $value );
		}
	}

	return $headers;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_all_headers' ) && ! function_exists( 'bb_get_all_headers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_all_headers()}.
	 *
	 * @deprecated Use bboss_get_all_headers() instead.
	 */
	function bb_get_all_headers() {
		return bboss_get_all_headers();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice for sso.
 *
 * @since BuddyBoss 2.7.40
 *
 * @return string
 */
function bboss_pro_sso_version() {
	return '2.6.30';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_sso_version' ) && ! function_exists( 'bb_pro_sso_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_sso_version()}.
	 *
	 * @deprecated Use bboss_pro_sso_version() instead.
	 */
	function bb_pro_sso_version() {
		return bboss_pro_sso_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Common function to filter activity filter options or labels based on related components and settings active.
 *
 * @since BuddyBoss 2.8.20
 *
 * @param array $filters Array of filter options.
 *
 * @return array $filters Array of allowed filter options.
 */
function bboss_filter_activity_filter_scope_keys( $filters = array() ) {

	if ( ! empty( $filters ) && is_array( $filters ) ) {

		// Remove filters based on component availability and respecting settings.
		foreach ( array_keys( $filters ) as $key ) {
			if (
				( 'friends' === $key && ! bboss_is_active( 'friends' ) ) ||
				( 'following' === $key && ! bboss_is_activity_follow_active() ) ||
				( 'groups' === $key && ! bboss_is_active( 'groups' ) ) ||
				( 'mentions' === $key && ( ! function_exists( 'bboss_activity_do_mentions' ) || ! bboss_activity_do_mentions() ) ) ||
				( 'favorites' === $key && ! bboss_is_activity_like_active() ) ||
				( 'unanswered' === $key && ! bboss_is_activity_comments_enabled() )
			) {
				unset( $filters[ $key ] );
			}
		}
	}

	return $filters;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_filter_activity_filter_scope_keys' ) && ! function_exists( 'bb_filter_activity_filter_scope_keys' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_filter_activity_filter_scope_keys()}.
	 *
	 * @deprecated Use bboss_filter_activity_filter_scope_keys() instead.
	 */
	function bb_filter_activity_filter_scope_keys( $filters = array() ) {
		return bboss_filter_activity_filter_scope_keys( $filters );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the singleton instance of BBoss_Topics_Manager.
 *
 * @since BuddyBoss 2.8.80
 *
 * @return BBoss_Topics_Manager|null Instance of the topics manager or null if class doesn't exist.
 */
function bboss_topics_manager_instance() {
	if ( class_exists( 'BBoss_Topics_Manager' ) ) {
		return BBoss_Topics_Manager::instance();
	}

	return null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_topics_manager_instance' ) && ! function_exists( 'bb_topics_manager_instance' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_topics_manager_instance()}.
	 *
	 * @deprecated Use bboss_topics_manager_instance() instead.
	 */
	function bb_topics_manager_instance() {
		return bboss_topics_manager_instance();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice for group activity topics.
 *
 * @since BuddyBoss 2.8.80
 *
 * @return string
 */
function bboss_pro_group_activity_topics_version() {
	return '2.7.40';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_group_activity_topics_version' ) && ! function_exists( 'bb_pro_group_activity_topics_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_group_activity_topics_version()}.
	 *
	 * @deprecated Use bboss_pro_group_activity_topics_version() instead.
	 */
	function bb_pro_group_activity_topics_version() {
		return bboss_pro_group_activity_topics_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras


/**
 * Function to check if ReadyLaunch is enabled.
 *
 * @since BuddyBoss 2.9.00
 *
 * @return bool True if ReadyLaunch is enabled, false otherwise.
 */
function bboss_is_readylaunch_enabled() {
	return bboss_get_option( 'bb_rl_enabled', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_readylaunch_enabled' ) && ! function_exists( 'bb_is_readylaunch_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_readylaunch_enabled()}.
	 *
	 * @deprecated Use bboss_is_readylaunch_enabled() instead.
	 */
	function bb_is_readylaunch_enabled() {
		return bboss_is_readylaunch_enabled();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Function to return the minimum pro version to show notice for post feature image.
 *
 * @since BuddyBoss 2.13.0
 *
 * @return string
 */
function bboss_pro_post_feature_image_version() {
	return '2.9.0';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_post_feature_image_version' ) && ! function_exists( 'bb_pro_post_feature_image_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_post_feature_image_version()}.
	 *
	 * @deprecated Use bboss_pro_post_feature_image_version() instead.
	 */
	function bb_pro_post_feature_image_version() {
		return bboss_pro_post_feature_image_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to return the minimum Pro version required for the blog Bookmarking
 * and Subscriptions features.
 *
 * These two features are provided by BuddyBoss Platform Pro's blog module, which
 * ships in Pro 3.1.0. When an older Pro is active the Post Settings toggles stay
 * locked; the blogging settings screen compares against this version to show an
 * "update Pro" notice.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return string
 */
function bboss_pro_blog_version() {
	return '3.1.0';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_pro_blog_version' ) && ! function_exists( 'bb_pro_blog_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_pro_blog_version()}.
	 *
	 * @deprecated Use bboss_pro_blog_version() instead.
	 */
	function bb_pro_blog_version() {
		return bboss_pro_blog_version();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Get the Feature Loader instance.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return BBoss_Feature_Loader
 */
function bboss_feature_loader() {
	return BBoss_Feature_Loader::instance();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_feature_loader' ) && ! function_exists( 'bb_feature_loader' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_feature_loader()}.
	 *
	 * @deprecated Use bboss_feature_loader() instead.
	 */
	function bb_feature_loader() {
		return bboss_feature_loader();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Feature Registry instance.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return BBoss_Feature_Registry
 */
function bboss_feature_registry() {
	return BBoss_Feature_Registry::instance();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_feature_registry' ) && ! function_exists( 'bb_feature_registry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_feature_registry()}.
	 *
	 * @deprecated Use bboss_feature_registry() instead.
	 */
	function bb_feature_registry() {
		return bboss_feature_registry();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a feature.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $args       Feature arguments.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_feature( $feature_id, $args = array() ) {
	return bboss_feature_registry()->bb_register_feature( $feature_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_feature' ) && ! function_exists( 'bb_register_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_feature()}.
	 *
	 * @deprecated Use bboss_register_feature() instead.
	 */
	function bb_register_feature( $feature_id, $args = array() ) {
		return bboss_register_feature( $feature_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the admin URL for a feature's settings page.
 *
 * Returns URL in format: admin.php?page=bb-settings&tab={feature_id}&panel={panel_id}
 *
 * Hierarchy: Feature (tab) → Side Panel (panel) → Sections → Fields
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID (e.g., 'reactions', 'activity').
 * @param string $panel_id   Optional side panel ID.
 * @return string Admin URL for the feature settings.
 */
function bboss_get_feature_settings_url( $feature_id, $panel_id = '' ) {
	$url = bboss_get_admin_url( 'admin.php?page=bb-settings' );

	if ( ! empty( $feature_id ) ) {
		$url = add_query_arg( 'tab', sanitize_key( $feature_id ), $url );
	}

	if ( ! empty( $panel_id ) ) {
		$url = add_query_arg( 'panel', sanitize_key( $panel_id ), $url );
	}

	return $url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_feature_settings_url' ) && ! function_exists( 'bb_get_feature_settings_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_feature_settings_url()}.
	 *
	 * @deprecated Use bboss_get_feature_settings_url() instead.
	 */
	function bb_get_feature_settings_url( $feature_id, $panel_id = '' ) {
		return bboss_get_feature_settings_url( $feature_id, $panel_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the Settings 2.0 framework supports custom field types via wp.hooks.
 *
 * External plugins check this function to decide between embedding custom
 * field components inside Settings 2.0 panels (when available) or falling
 * back to a standalone admin page.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return bool Always true when this function exists.
 */
function bboss_settings_supports_custom_field_types() {
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_settings_supports_custom_field_types' ) && ! function_exists( 'bb_settings_supports_custom_field_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_settings_supports_custom_field_types()}.
	 *
	 * @deprecated Use bboss_settings_supports_custom_field_types() instead.
	 */
	function bb_settings_supports_custom_field_types() {
		return bboss_settings_supports_custom_field_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the admin URL for the main settings page (Features grid).
 *
 * @since BuddyBoss 3.0.0
 *
 * @return string Admin URL for the main settings page.
 */
function bboss_get_settings_url() {
	return bboss_get_admin_url( 'admin.php?page=bb-settings' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_settings_url' ) && ! function_exists( 'bb_get_settings_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_settings_url()}.
	 *
	 * @deprecated Use bboss_get_settings_url() instead.
	 */
	function bb_get_settings_url() {
		return bboss_get_settings_url();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start pro-gates
/**
 * Get structured PRO notice data for the React admin settings UI.
 *
 * Returns an array with badge and video link data that the React UI renders
 * as a visual PRO pill badge + play icon button. This is the Settings 2.0
 * equivalent of `bboss_get_pro_label_notice()` which returns HTML strings.
 *
 * Lives in bboss-core-functions.php (loaded early in core boot) rather than in
 * bboss-core-admin-functions.php so Settings 2.0 panel-registration code, which
 * runs at `bp_loaded` priority 5, can call it before the admin layer (which
 * boots `bboss_admin()` at `bp_loaded` priority 10) has loaded the admin
 * functions file.
 *
 * Two visual contexts:
 *
 *   - 'field'   — badge sits next to a per-field label (e.g. "Reactions Mode",
 *                 "Create Groups"). Default text "PRO". link_url is per-feature
 *                 (tutorial doc URL or empty), so the play icon takes admins to
 *                 feature-specific reading material.
 *
 *   - 'section' — badge sits in the section header (e.g. "Group Headers",
 *                 "Member Access Controls", "Group Topics"). Default text
 *                 "UPGRADE LAUNCH". link_url defaults to the BuddyBoss pricing
 *                 page since the section-level CTA is a straightforward upsell.
 *
 * Both contexts share the same "is Pro locked?" computation — Pro missing,
 * Pro too old for this feature, or Pro license invalid/expired all result in
 * `show: true`. Only the badge text + default link change between contexts.
 *
 * Args are passed as a single associative array so future additions
 * (per-feature link override, badge variant, custom check callback, etc.)
 * land without breaking existing callers' positional expectations.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array $args {
 *     Optional. Configuration array.
 *
 *     @type string $type    Feature type (e.g. 'reaction', 'schedule_posts',
 *                           'polls', 'sso', 'group_activity_topics',
 *                           'post_feature_image', or arbitrary section keys
 *                           like 'group_headers'). Per-feature minimum-version
 *                           gating only fires for the keys it knows about; any
 *                           other key falls through to the generic
 *                           Pro-installed + license-valid check.
 *                           Default 'default'.
 *     @type string $context Either 'field' or 'section'. The AJAX-time field
 *                           auto-compute in class-bboss-admin-settings-ajax.php
 *                           omits this and gets the 'field' default.
 *                           Default 'field'.
 * }
 *
 * @return array {
 *     PRO notice data for React rendering.
 *
 *     @type bool   $show       Whether the notice should be shown.
 *     @type string $badge_text Badge label text ("PRO" for field, "UPGRADE LAUNCH" for section).
 *     @type string $badge_icon BuddyBoss icon CSS class for the badge.
 *     @type string $link_url   URL for the play/video button (per-feature for field, pricing for section).
 *     @type string $link_icon  BuddyBoss icon CSS class for the play button.
 * }
 */
function bboss_admin_settings_get_pro_notice( $args = array() ) {
	static $retval = array();

	$args = wp_parse_args(
		$args,
		array(
			'type'    => 'default',
			'context' => 'field',
		)
	);

	$type       = $args['type'];
	$context    = $args['context'];
	$is_section = ( 'section' === $context );

	// Cache key incorporates type + context so 'field' vs 'section' for the
	// same $type don't collide and serve each other's stale defaults. If
	// future args influence the output, fold them into this key too.
	$cache_key = $type . '|' . $context;
	if ( isset( $retval[ $cache_key ] ) ) {
		return $retval[ $cache_key ];
	}

	$data = array(
		'show'       => false,
		'badge_text' => $is_section
			? __( 'UPGRADE LAUNCH', 'buddyboss' )
			: __( 'LAUNCH', 'buddyboss' ),
		'badge_icon' => 'bb-icons-rl-crown-simple',
		'link_url'   => '',
		'link_icon'  => 'bb-icons-rl-play',
	);
	// @bbwt-com-start pro-field-upgrade-links
	if ( $is_section ) {
		$data['link_url'] = 'https://www.buddyboss.com/pricing/';
	}
	// @bbwt-com-end pro-field-upgrade-links

	$is_pro_locked = false;

	// Whether a loaded BuddyBoss Platform Pro keeps its features locked. Builds that
	// carry no licence code treat a loaded Pro as unlocked; Pro guards its own features.
	$bb_pro_keeps_locked = false;
	// @bbwt-com-start licence-state-probes
	$bb_pro_keeps_locked = function_exists( 'bb_pro_should_lock_features' )
		? bb_pro_should_lock_features()
		: ( function_exists( 'bbp_pro_is_license_valid' ) && ! bbp_pro_is_license_valid() );
	// @bbwt-com-end licence-state-probes

	if ( function_exists( 'bb_platform_pro' ) && version_compare( bb_platform_pro()->version, '1.1.9.1', '<=' ) ) {
		$is_pro_locked = true;
	} elseif (
		function_exists( 'bb_platform_pro' ) &&
		! empty( $type ) &&
		(
			(
				'reaction' === $type &&
				version_compare( bb_platform_pro()->version, '2.4.50', '<' )
			) ||
			(
				'schedule_posts' === $type &&
				function_exists( 'bboss_pro_schedule_posts_version' ) &&
				version_compare( bb_platform_pro()->version, bboss_pro_schedule_posts_version(), '<' )
			) ||
			(
				'polls' === $type &&
				function_exists( 'bboss_pro_poll_version' ) &&
				version_compare( bb_platform_pro()->version, bboss_pro_poll_version(), '<' )
			) ||
			(
				'sso' === $type &&
				function_exists( 'bboss_pro_sso_version' ) &&
				version_compare( bb_platform_pro()->version, bboss_pro_sso_version(), '<' )
			) ||
			(
				'group_activity_topics' === $type &&
				function_exists( 'bboss_pro_group_activity_topics_version' ) &&
				version_compare( bb_platform_pro()->version, bboss_pro_group_activity_topics_version(), '<' )
			) ||
			(
				'post_feature_image' === $type &&
				function_exists( 'bboss_pro_post_feature_image_version' ) &&
				version_compare( bb_platform_pro()->version, bboss_pro_post_feature_image_version(), '<' )
			)
		)
	) {
		$is_pro_locked = true;
	} elseif (
		// Reactions, Polls and Social Login moved to the BuddyBoss Addons plugin.
		// Pro being installed and licensed is no longer proof the feature exists,
		// so these types must lock unless a PROVIDER is actually present: the
		// add-on's licensed module (its class/function only loads when licensed),
		// or a legacy Pro build that still ships the feature (dormancy marker).
		// Checked before the Pro-licence branch below so a licensed Pro without
		// the add-on does not silently unlock features it no longer contains.
		in_array( $type, array( 'reaction', 'reactions', 'polls', 'sso' ), true ) &&
		! (
			( ( 'reaction' === $type || 'reactions' === $type ) && bboss_is_feature_provided( 'reactions' ) ) ||
			( 'polls' === $type && bboss_is_feature_provided( 'polls' ) ) ||
			( 'sso' === $type && bboss_is_feature_provided( 'sso' ) )
		)
	) {
		$is_pro_locked = true;
	} elseif ( ! function_exists( 'bb_platform_pro' ) || $bb_pro_keeps_locked ) {
		$is_pro_locked = true;
	}

	if ( $is_pro_locked ) {
		$data['show'] = true;

		// Field-level badges link to per-feature docs/tutorials. Section-level
		// badges keep the pricing-page default already set above — the section
		// CTA is a top-level upsell, not a feature-specific tutorial.
		if ( ! $is_section ) {
			$feature_urls = array(
				'reaction'              => 'https://www.buddyboss.com/resources/docs/components/reactions/',
				'schedule_posts'        => '',
				'polls'                 => '',
				'sso'                   => '',
				'group_activity_topics' => '',
				'post_feature_image'    => '',
			);

			// Builds without upsell links (the wordpress.org edition) leave other types without a link.
			$default_feature_url = '';
			// @bbwt-com-start pro-field-upgrade-links
			$default_feature_url = 'https://www.buddyboss.com/platform/';
			// @bbwt-com-end pro-field-upgrade-links

			$data['link_url'] = isset( $feature_urls[ $type ] ) ? $feature_urls[ $type ] : $default_feature_url;
		}
	}

	/**
	 * Filters the PRO notice data for the React admin settings UI.
	 *
	 * Receives the resolved $args array (post wp_parse_args) so future args
	 * additions are automatically visible to filter consumers without needing
	 * a signature change here.
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $data PRO notice data.
	 * @param array $args Resolved args: 'type', 'context', plus any future keys.
	 */
	$data = apply_filters( 'bb_admin_settings_pro_notice_data', $data, $args );

	$retval[ $cache_key ] = $data;

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_get_pro_notice' ) && ! function_exists( 'bb_admin_settings_get_pro_notice' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_get_pro_notice()}.
	 *
	 * @deprecated Use bboss_admin_settings_get_pro_notice() instead.
	 */
	function bb_admin_settings_get_pro_notice( $args = array() ) {
		return bboss_admin_settings_get_pro_notice( $args );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end pro-gates

/**
 * Get the denylist of WordPress core options that must never be written
 * through BuddyBoss admin AJAX handlers.
 *
 * Use this to strip dangerous option names from any filterable allowlist
 * before reading or saving. Prevents a compromised or careless extension
 * from adding options like `siteurl`, `admin_email`, or `active_plugins`
 * to an AJAX-writable allowlist.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return array Flat array of option names that must be denied.
 */
function bboss_get_options_denylist() {
	$denylist = array(
		// Site identity.
		'siteurl',
		'home',
		'blogname',
		'blogdescription',
		'admin_email',

		// User registration / roles.
		'users_can_register',
		'default_role',

		// Active plugins and theme.
		'active_plugins',
		'template',
		'stylesheet',

		// Database / core internals.
		'db_version',
		'initial_db_version',
		'wp_user_roles',

		// Filesystem / uploads.
		'upload_path',
		'upload_url_path',

		// Cron.
		'cron',
	);

	/**
	 * Filters the list of WordPress core options that BuddyBoss admin AJAX
	 * handlers must never write.
	 *
	 * Extensions can add entries but must never remove existing ones.
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $denylist Option names to deny.
	 */
	return apply_filters( 'bb_admin_options_denylist', $denylist );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_options_denylist' ) && ! function_exists( 'bb_get_options_denylist' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_options_denylist()}.
	 *
	 * @deprecated Use bboss_get_options_denylist() instead.
	 */
	function bb_get_options_denylist() {
		return bboss_get_options_denylist();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove denylisted options from an allowlist array.
 *
 * Pass an associative array of `option_name => sanitize_callback` and this
 * function returns it with any denylisted keys stripped out.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array $options Associative array of option_name => sanitize_callback.
 * @return array Filtered array with denylisted keys removed.
 */
function bboss_filter_allowed_options( $options ) {
	return array_diff_key( $options, array_flip( bboss_get_options_denylist() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_filter_allowed_options' ) && ! function_exists( 'bb_filter_allowed_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_filter_allowed_options()}.
	 *
	 * @deprecated Use bboss_filter_allowed_options() instead.
	 */
	function bb_filter_allowed_options( $options ) {
		return bboss_filter_allowed_options( $options );
	}
}
// @bbwt-com-end compat-layer


/**
 * Compare two registry items by their 'order' key (ascending).
 *
 * Shared sort callback used by BBoss_Feature_Registry and BBoss_Admin_Settings_Ajax
 * to avoid duplicating the same anonymous function.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array $a First item.
 * @param array $b Second item.
 * @return int Comparison result.
 */
function bboss_sort_by_order( $a, $b ) {
	$a_order = isset( $a['order'] ) ? (int) $a['order'] : 100;
	$b_order = isset( $b['order'] ) ? (int) $b['order'] : 100;

	return $a_order - $b_order;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sort_by_order' ) && ! function_exists( 'bb_sort_by_order' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sort_by_order()}.
	 *
	 * @deprecated Use bboss_sort_by_order() instead.
	 */
	function bb_sort_by_order( $a, $b ) {
		return bboss_sort_by_order( $a, $b );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a side panel for a feature.
 *
 * Side panels appear in the left sidebar navigation when viewing feature settings.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id    Feature ID.
 * @param string $side_panel_id Side panel ID.
 * @param array  $args          Side panel arguments.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_side_panel( $feature_id, $side_panel_id, $args = array() ) {
	return bboss_feature_registry()->bb_register_side_panel( $feature_id, $side_panel_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_side_panel' ) && ! function_exists( 'bb_register_side_panel' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_side_panel()}.
	 *
	 * @deprecated Use bboss_register_side_panel() instead.
	 */
	function bb_register_side_panel( $feature_id, $side_panel_id, $args = array() ) {
		return bboss_register_side_panel( $feature_id, $side_panel_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a feature section.
 *
 * Sections are the white boxes/cards that contain fields.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id    Feature ID.
 * @param string $side_panel_id Side panel ID.
 * @param string $section_id    Section ID.
 * @param array  $args          Section arguments.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_feature_section( $feature_id, $side_panel_id, $section_id, $args = array() ) {
	return bboss_feature_registry()->bb_register_section( $feature_id, $side_panel_id, $section_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_feature_section' ) && ! function_exists( 'bb_register_feature_section' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_feature_section()}.
	 *
	 * @deprecated Use bboss_register_feature_section() instead.
	 */
	function bb_register_feature_section( $feature_id, $side_panel_id, $section_id, $args = array() ) {
		return bboss_register_feature_section( $feature_id, $side_panel_id, $section_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a feature field.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id    Feature ID.
 * @param string $side_panel_id Side panel ID.
 * @param string $section_id    Section ID.
 * @param array  $args {
 *     Field arguments.
 *
 *     @type string $name              Field name (option key).
 *     @type string $label             Field label.
 *     @type string $type              Field type (toggle, select, image_radio, etc.).
 *     @type string $description       Field description.
 *     @type mixed  $default           Default value.
 *     @type callable $sanitize_callback Sanitize callback.
 *     @type array  $options           Options for select/radio fields.
 *     @type array  $conditional       Conditional display config.
 *     @type int    $order             Display order.
 *     @type bool   $invert_value      Whether to invert toggle value for display.
 *     @type array  $upload_config {
 *         Optional. Upload configuration for image_radio fields with custom upload support.
 *
 *         @since BuddyBoss 3.0.0
 *
 *         @type string $type        Upload type: 'avatar' or 'cover'.
 *         @type string $object      Object type for BP handlers (e.g., 'group').
 *         @type int    $item_id     Item ID (0 for defaults).
 *         @type string $item_type   Item type identifier.
 *         @type string $url_getter  PHP function name to resolve current uploaded URL.
 *         @type string $label       Label shown above the upload area (e.g., 'Upload Custom Avatar').
 *         @type string $help_text   Help text shown below the upload area.
 *         @type array  $conditional Conditional display config with 'value' key.
 *     }
 * }
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_feature_field( $feature_id, $side_panel_id, $section_id, $args = array() ) {
	return bboss_feature_registry()->bb_register_field( $feature_id, $side_panel_id, $section_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_feature_field' ) && ! function_exists( 'bb_register_feature_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_feature_field()}.
	 *
	 * @deprecated Use bboss_register_feature_field() instead.
	 */
	function bb_register_feature_field( $feature_id, $side_panel_id, $section_id, $args = array() ) {
		return bboss_register_feature_field( $feature_id, $side_panel_id, $section_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a meta field for admin edit modals (Activity, Groups, Forums, etc.).
 *
 * Fields registered via this API are fetched, rendered, and saved by the modal automatically.
 * Same pattern as register_post_meta + show_in_rest.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $component Component identifier (e.g. 'activity', 'groups', 'forums').
 * @param string $field_id  Unique field ID within the component.
 * @param array  $args      Field arguments: label, type (text|number|url|select|richtext|readonly),
 *                          order, context (normal|after), layout (default|half),
 *                          save_phase (before|after), get_value, get_options (for select),
 *                          save_value, sanitize_callback, is_visible.
 * @return bool True on success.
 */
function bboss_register_admin_meta_field( $component, $field_id, $args = array() ) {
	return BBoss_Admin_Meta_Field_Registry::instance()->register( $component, $field_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_admin_meta_field' ) && ! function_exists( 'bb_register_admin_meta_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_admin_meta_field()}.
	 *
	 * @deprecated Use bboss_register_admin_meta_field() instead.
	 */
	function bb_register_admin_meta_field( $component, $field_id, $args = array() ) {
		return bboss_register_admin_meta_field( $component, $field_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Admin Meta Field Registry instance.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return BBoss_Admin_Meta_Field_Registry
 */
function bboss_admin_meta_field_registry() {
	return BBoss_Admin_Meta_Field_Registry::instance();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_meta_field_registry' ) && ! function_exists( 'bb_admin_meta_field_registry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_meta_field_registry()}.
	 *
	 * @deprecated Use bboss_admin_meta_field_registry() instead.
	 */
	function bb_admin_meta_field_registry() {
		return bboss_admin_meta_field_registry();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a feature navigation item.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $args       Navigation item arguments.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_feature_nav_item( $feature_id, $args = array() ) {
	return bboss_feature_registry()->bb_register_nav_item( $feature_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_feature_nav_item' ) && ! function_exists( 'bb_register_feature_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_feature_nav_item()}.
	 *
	 * @deprecated Use bboss_register_feature_nav_item() instead.
	 */
	function bb_register_feature_nav_item( $feature_id, $args = array() ) {
		return bboss_register_feature_nav_item( $feature_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register an integration feature.
 *
 * Helper function to register a feature as an integration.
 * Automatically sets the category to 'integrations' and
 * integration_id if not provided.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID (integration slug).
 * @param array  $args       Feature arguments (same as bb_register_feature).
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_integration( $feature_id, $args = array() ) {
	// Force category to 'integrations'.
	$args['category'] = 'integrations';

	// Set integration_id if not already set.
	if ( empty( $args['integration_id'] ) ) {
		$args['integration_id'] = $feature_id;
	}

	return bboss_feature_registry()->bb_register_feature( $feature_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_integration' ) && ! function_exists( 'bb_register_integration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_integration()}.
	 *
	 * @deprecated Use bboss_register_integration() instead.
	 */
	function bb_register_integration( $feature_id, $args = array() ) {
		return bboss_register_integration( $feature_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add action only if feature is active.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string   $feature_id Feature ID to check.
 * @param string   $tag        Action hook tag.
 * @param callable $function   Function to call.
 * @param int      $priority   Priority.
 * @param int      $accepted_args Number of arguments.
 * @return bool True if action added, false if feature inactive.
 */
function bboss_add_action_if_active( $feature_id, $tag, $function, $priority = 10, $accepted_args = 1 ) {
	if ( ! bboss_is_active( $feature_id ) ) {
		return false;
	}

	return add_action( $tag, $function, $priority, $accepted_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_action_if_active' ) && ! function_exists( 'bb_add_action_if_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_action_if_active()}.
	 *
	 * @deprecated Use bboss_add_action_if_active() instead.
	 */
	function bb_add_action_if_active( $feature_id, $tag, $function, $priority = 10, $accepted_args = 1 ) {
		return bboss_add_action_if_active( $feature_id, $tag, $function, $priority, $accepted_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add filter only if feature is active.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string   $feature_id Feature ID to check.
 * @param string   $tag        Filter hook tag.
 * @param callable $function   Function to call.
 * @param int      $priority   Priority.
 * @param int      $accepted_args Number of arguments.
 * @return bool True if filter added, false if feature inactive.
 */
function bboss_add_filter_if_active( $feature_id, $tag, $function, $priority = 10, $accepted_args = 1 ) {
	if ( ! bboss_is_active( $feature_id ) ) {
		return false;
	}

	return add_filter( $tag, $function, $priority, $accepted_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_add_filter_if_active' ) && ! function_exists( 'bb_add_filter_if_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_add_filter_if_active()}.
	 *
	 * @deprecated Use bboss_add_filter_if_active() instead.
	 */
	function bb_add_filter_if_active( $feature_id, $tag, $function, $priority = 10, $accepted_args = 1 ) {
		return bboss_add_filter_if_active( $feature_id, $tag, $function, $priority, $accepted_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the Icon Registry instance.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return BBoss_Icon_Registry
 */
function bboss_icon_registry() {
	return BBoss_Icon_Registry::instance();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_icon_registry' ) && ! function_exists( 'bb_icon_registry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_icon_registry()}.
	 *
	 * @deprecated Use bboss_icon_registry() instead.
	 */
	function bb_icon_registry() {
		return bboss_icon_registry();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register an icon.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $icon_id Icon ID.
 * @param array  $args    Icon arguments.
 * @return bool|WP_Error True on success, WP_Error on failure.
 */
function bboss_register_icon( $icon_id, $args = array() ) {
	return bboss_icon_registry()->bb_register_icon( $icon_id, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_icon' ) && ! function_exists( 'bb_register_icon' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_icon()}.
	 *
	 * @deprecated Use bboss_register_icon() instead.
	 */
	function bb_register_icon( $icon_id, $args = array() ) {
		return bboss_register_icon( $icon_id, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the available email type group definitions with labels.
 *
 * Groups are used to visually categorize email situations in the
 * Settings 2.0 email template modal.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return array Associative array of group_key => translated label.
 */
function bboss_email_get_type_groups() {
	$groups = array(
		'activity'           => __( 'Activity', 'buddyboss' ),
		'groups_discussions' => __( 'Groups & Discussions', 'buddyboss' ),
		'messages'           => __( 'Messages', 'buddyboss' ),
		'connections'        => __( 'Connections', 'buddyboss' ),
		'account'            => __( 'Account', 'buddyboss' ),
		'other'              => __( 'Other', 'buddyboss' ),
	);

	/**
	 * Filters the email type group definitions.
	 *
	 * Third-party plugins can add custom groups so their email types
	 * are grouped under a meaningful label instead of "Other".
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $groups Group key => translated label map.
	 */
	return apply_filters( 'bb_email_get_type_groups', $groups );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_type_groups' ) && ! function_exists( 'bb_email_get_type_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_type_groups()}.
	 *
	 * @deprecated Use bboss_email_get_type_groups() instead.
	 */
	function bb_email_get_type_groups() {
		return bboss_email_get_type_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the group key for a given email type slug.
 *
 * Resolution order:
 * 1. Schema 'group' key (from bp_email_get_type_schema — active components).
 * 2. Term meta 'bb_email_group' (persisted — works when component is disabled).
 * 3. Falls back to 'other'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $type_slug The email type taxonomy term slug.
 *
 * @return string The group key (e.g., 'activity', 'account', 'other').
 */
function bboss_email_get_type_group( $type_slug ) {
	$schema = bboss_email_get_type_schema( 'all' );
	$group  = '';

	// 1. Check schema 'group' key (set via register_email_type email_group or core schema).
	if ( isset( $schema[ $type_slug ]['group'] ) ) {
		$group = $schema[ $type_slug ]['group'];
	}

	// 2. Fallback to term meta (persisted when component was last active).
	if ( empty( $group ) ) {
		$term = get_term_by( 'slug', $type_slug, bboss_get_email_tax_type() );
		if ( $term && ! is_wp_error( $term ) ) {
			$group = get_term_meta( $term->term_id, 'bb_email_group', true );
		}
	}

	// 3. Default fallback.
	if ( empty( $group ) ) {
		$group = 'other';
	}

	/**
	 * Filters the resolved group for an email type slug.
	 *
	 * Third-party plugins can override the group for their email types
	 * without needing to hook into `bp_email_get_type_schema`.
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param string $group     The resolved group key.
	 * @param string $type_slug The email type taxonomy term slug.
	 */
	return apply_filters( 'bb_email_type_group', $group, $type_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_type_group' ) && ! function_exists( 'bb_email_get_type_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_type_group()}.
	 *
	 * @deprecated Use bboss_email_get_type_group() instead.
	 */
	function bb_email_get_type_group( $type_slug ) {
		return bboss_email_get_type_group( $type_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Probe function exposed for the buddyboss-tools addon to detect that the
 * current Platform release supports the Settings 2.0 Tools panel slots.
 *
 * This function is intentionally a no-op — its mere existence is the signal
 * Tools checks via `function_exists()` in its requirements probe. Platforms
 * older than the Settings 2.0 Tools release do not define it, and Tools
 * stays silent on those installs.
 *
 * Do not call this function directly; it is a marker for compatibility.
 *
 * @since BuddyBoss 3.1.0
 *
 * @param string $panel_slot_id Reserved for future use; ignored.
 * @return void
 */
function bboss_tools_register_panel_slot( $panel_slot_id = '' ) {
	// Intentionally empty — this function is a presence-detection marker
	// for the buddyboss-tools addon. The `$panel_slot_id` parameter exists
	// so future revisions can extend the contract without breaking callers.
	unset( $panel_slot_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_tools_register_panel_slot' ) && ! function_exists( 'bb_tools_register_panel_slot' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_tools_register_panel_slot()}.
	 *
	 * @deprecated Use bboss_tools_register_panel_slot() instead.
	 */
	function bb_tools_register_panel_slot( $panel_slot_id = '' ) {
		return bboss_tools_register_panel_slot( $panel_slot_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns whether the buddyboss-tools addon is loaded and active.
 *
 * Resolves the `bb_tools_addon_active` filter (the addon subscribes with
 * `__return_true`) and falls back to checking `is_plugin_active()` as a
 * backstop for code paths that run before the addon has had a chance to
 * register its filter.
 *
 * @since BuddyBoss 3.1.0
 *
 * @return bool True if Tools is active and its panel React components are
 *              expected to be registered; false otherwise.
 */
function bboss_tools_addon_active() {
	/**
	 * Filter whether the buddyboss-tools addon is active.
	 *
	 * The addon subscribes to this filter with `__return_true`. Platform
	 * code reading this value falls through to `is_plugin_active()` as a
	 * backstop if the filter has not been hooked yet (e.g. during very
	 * early `plugins_loaded`).
	 *
	 * @since BuddyBoss 3.1.0
	 *
	 * @param bool $active Default false.
	 */
	$filtered = (bool) apply_filters( 'bb_tools_addon_active', false );
	if ( $filtered ) {
		return true;
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	return is_plugin_active( 'buddyboss-tools/buddyboss-tools.php' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_tools_addon_active' ) && ! function_exists( 'bb_tools_addon_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_tools_addon_active()}.
	 *
	 * @deprecated Use bboss_tools_addon_active() instead.
	 */
	function bb_tools_addon_active() {
		return bboss_tools_addon_active();
	}
}
// @bbwt-com-end compat-layer


/**
 * Map of Tools usage areas to their (root-blog) storage option names.
 *
 * Each area gets its own option so the data stays isolated per area. To add a
 * new area later, add one entry here — the recorder, reader, and seed all key
 * off this map.
 *
 * @since BuddyBoss 3.1.0
 *
 * @return array Map of area key => option name.
 */
function bboss_tool_usage_areas() {
	return array(
		'repair'      => 'bb_repair_platform_usage',
		'migration'   => 'bb_tools_migration_usage',
		'sample_data' => 'bb_sample_data_usage',
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_tool_usage_areas' ) && ! function_exists( 'bb_tool_usage_areas' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_tool_usage_areas()}.
	 *
	 * @deprecated Use bboss_tool_usage_areas() instead.
	 */
	function bb_tool_usage_areas() {
		return bboss_tool_usage_areas();
	}
}
// @bbwt-com-end compat-layer


/**
 * Increment the usage counter for one Tools action and stamp last_run.
 *
 * Cumulative per-action usage counts (+ last_run) for the Tools areas
 * (Repair, Sample Data, Migration). Each area is stored in its own root-blog
 * option (see bboss_tool_usage_areas()) as a flat `action => { count, last_run }`
 * map. Read-modify-write; safe because the Tools panels dispatch their AJAX
 * sequentially (one in-flight write per click).
 *
 * @since BuddyBoss 3.1.0
 *
 * @param string $area   Area key: 'repair' | 'sample_data' | 'migration'.
 * @param string $action Action key (repair slug / importer key / platform).
 *                       Normalized by sanitize_key() (lowercased).
 * @param string $label  Optional human label for the action, captured so the
 *                       report can display third-party / mixed-case names
 *                       (e.g. 'phpBB', or a third-party repair tool's title)
 *                       that can't be reconstructed from the slug. Stored once
 *                       and refreshed whenever a non-empty label is supplied.
 *
 * @return bool True on write, false on no-op (empty/unknown args).
 */
function bboss_record_tool_usage( $area, $action, $label = '' ) {
	$area   = sanitize_key( $area );
	$action = sanitize_key( $action );
	if ( '' === $area || '' === $action ) {
		return false;
	}

	$areas = bboss_tool_usage_areas();
	if ( ! isset( $areas[ $area ] ) ) {
		return false;
	}
	$option = $areas[ $area ];

	$usage = bboss_get_option( $option, null );

	// First write: create the option with autoload OFF (read only by the
	// telemetry cron). bp_* wrappers cannot pass the autoload flag, so seed it
	// explicitly; later bp_update_option() calls preserve autoload = 'no'.
	if ( ! is_array( $usage ) ) {
		$usage = array();
		bboss_tools_usage_seed_autoload_off( $option );
	}

	$entry             = ( isset( $usage[ $action ] ) && is_array( $usage[ $action ] ) ) ? $usage[ $action ] : array();
	$entry['count']    = ( isset( $entry['count'] ) ? (int) $entry['count'] : 0 ) + 1;
	$entry['last_run'] = gmdate( 'Y-m-d H:i:s' );

	// Capture the human label (incl. third-party tools whose label the report
	// can't otherwise know). Decode any pre-escaped source label (e.g. an
	// esc_html'd repair title with &quot;) to raw text so the report — which
	// escapes on output — doesn't double-encode it. Only overwrite when a
	// non-empty label is supplied.
	$label = sanitize_text_field( wp_specialchars_decode( (string) $label, ENT_QUOTES ) );
	if ( '' !== $label ) {
		$entry['label'] = $label;
	}

	$usage[ $action ] = $entry;

	return bboss_update_option( $option, $usage );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_record_tool_usage' ) && ! function_exists( 'bb_record_tool_usage' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_record_tool_usage()}.
	 *
	 * @deprecated Use bboss_record_tool_usage() instead.
	 */
	function bb_record_tool_usage( $area, $action, $label = '' ) {
		return bboss_record_tool_usage( $area, $action, $label );
	}
}
// @bbwt-com-end compat-layer


/**
 * One-time seed: create a Tools usage option with autoload 'no' on the
 * BuddyPress root blog.
 *
 * @since BuddyBoss 3.1.0
 *
 * @param string $option Option name to seed.
 *
 * @return void
 */
function bboss_tools_usage_seed_autoload_off( $option ) {
	$option = sanitize_key( $option );
	if ( '' === $option ) {
		return;
	}

	$root     = bboss_get_root_blog_id();
	$switched = false;
	if ( is_multisite() && get_current_blog_id() !== $root ) {
		switch_to_blog( $root );
		$switched = true;
	}
	if ( false === get_option( $option, false ) ) {
		add_option( $option, array(), '', 'no' );
	}
	if ( $switched ) {
		restore_current_blog();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_tools_usage_seed_autoload_off' ) && ! function_exists( 'bb_tools_usage_seed_autoload_off' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_tools_usage_seed_autoload_off()}.
	 *
	 * @deprecated Use bboss_tools_usage_seed_autoload_off() instead.
	 */
	function bb_tools_usage_seed_autoload_off( $option ) {
		return bboss_tools_usage_seed_autoload_off( $option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the full Tools usage map (also the telemetry source), assembled from the
 * per-area options into a single nested map. Root-blog scope.
 *
 * @since BuddyBoss 3.1.0
 *
 * @return array Map of area => action => { count, last_run }.
 */
function bboss_get_tool_usage() {
	$out = array();
	foreach ( bboss_tool_usage_areas() as $area => $option ) {
		$data = bboss_get_option( $option, array() );
		if ( is_array( $data ) && ! empty( $data ) ) {
			$out[ $area ] = $data;
		}
	}
	return $out;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_tool_usage' ) && ! function_exists( 'bb_get_tool_usage' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_tool_usage()}.
	 *
	 * @deprecated Use bboss_get_tool_usage() instead.
	 */
	function bb_get_tool_usage() {
		return bboss_get_tool_usage();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Admin URL of the BuddyBoss licence screen.
 *
 * Builds without the BuddyBoss licence screen (the WordPress.org edition) return an
 * empty string; callers then leave the link or button out.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return string Admin URL, or '' when the screen does not exist.
 */
function bboss_admin_license_screen_url() {
	$url = '';
	// @bbwt-com-start mothership-hub
	$url = bboss_get_admin_url( 'admin.php?page=buddyboss-license' );
	// @bbwt-com-end mothership-hub

	return $url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_license_screen_url' ) && ! function_exists( 'bb_admin_license_screen_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_license_screen_url()}.
	 *
	 * @deprecated Use bboss_admin_license_screen_url() instead.
	 */
	function bb_admin_license_screen_url() {
		return bboss_admin_license_screen_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Admin URL of the BuddyBoss add-ons screen.
 *
 * Builds without the BuddyBoss add-ons screen (the WordPress.org edition) return an
 * empty string; callers then leave the link or button out.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return string Admin URL, or '' when the screen does not exist.
 */
function bboss_admin_addons_screen_url() {
	$url = '';
	// @bbwt-com-start mothership-hub
	$url = bboss_get_admin_url( 'admin.php?page=buddyboss-addons' );
	// @bbwt-com-end mothership-hub

	return $url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_addons_screen_url' ) && ! function_exists( 'bb_admin_addons_screen_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_addons_screen_url()}.
	 *
	 * @deprecated Use bboss_admin_addons_screen_url() instead.
	 */
	function bb_admin_addons_screen_url() {
		return bboss_admin_addons_screen_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether this site has any paid BuddyBoss product.
 *
 * Deliberately broader than `function_exists( 'bb_platform_pro' )`: a Plus
 * customer, or a site running a licensed add-on without the Pro plugin, is
 * still a paid site. Used to decide whether the Telemetry settings panel is
 * shown and, in builds that offer "complete" reporting (not the WordPress.org
 * edition), whether telemetry is forced to "complete".
 *
 * @bbwt-com-start drm
 * Detection is DRM-based, with one deliberate exception for the theme. Plugin
 * activation state is not inspected: an add-on only reaches
 * `BB_DRM_Registry::register_addon()` when it is active, so the registry
 * already carries that meaning.
 * @bbwt-com-end drm
 *
 * 1. The BuddyBoss Theme is active, or is the parent of the active child theme.
 *    The exception, because DRM cannot see it: the theme never calls
 *    `register_addon()`, and its licence key lives under its own connector
 *    (`buddyboss_theme_dynamic_id`) which `BB_DRM_Helper::has_key()` does not
 *    read. Without this check a theme-only Plus customer is invisible.
 * 2. A paid add-on registered with the DRM registry. Every paid BuddyBoss
 *    product registers at `plugins_loaded` priority 9, so the registry is
 *    populated before this runs — in every context, including WP-Cron.
 * 3. A Mothership licence key is stored for the Platform SKU.
 * 4. The pre-Mothership licence option is still present, for sites that never
 *    completed the licence migration.
 *
 * Intentionally does NOT call `BB_DRM_Addon::is_addon_licensed()`, which can
 * reach the Mothership API, or `BB_DRM_Helper::is_valid()`, which returns true
 * on development environments by design. This function runs on every request.
 *
 * @since BuddyBoss 3.4.3
 *
 * @return bool True if a paid BuddyBoss product was detected.
 */
function bboss_has_paid_product() {
	static $memo = null;

	if ( null === $memo ) {
		// The BuddyBoss Theme, including when it is the parent of a child theme.
		$detected = ( 'buddyboss-theme' === get_template() );

		// @bbwt-com-start drm
		// A paid add-on registered itself for DRM.
		if ( ! $detected && class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Registry' ) ) {
			$registered_addons = \BuddyBoss\Core\Admin\DRM\BB_DRM_Registry::get_registered_addons();
			$detected          = ! empty( $registered_addons );
		}

		// A Mothership licence key for the Platform SKU.
		if ( ! $detected && class_exists( '\BuddyBoss\Core\Admin\DRM\BB_DRM_Helper' ) ) {
			try {
				$detected = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::has_key();
			} catch ( \Throwable $e ) {
				// Mothership container unavailable — treat as no key.
				$detected = false;
			}
		}
		// @bbwt-com-end drm

		// @bbwt-com-start licence-state-probes
		// Licence data from before the Mothership migration. Multisite stored
		// this network-wide, so mirror the migration loader's site-option
		// fallback or licensed pre-Mothership networks read as unpaid.
		if ( ! $detected ) {
			$detected = ! empty( get_option( 'bboss_updater_saved_licenses', array() ) );
		}
		if ( ! $detected && is_multisite() ) {
			$detected = ! empty( get_site_option( 'bboss_updater_saved_licenses', array() ) );
		}
		// @bbwt-com-end licence-state-probes

		/*
		 * Only memoize once add-ons have had the chance to register (they do so
		 * at `plugins_loaded` priority 9). did_action() alone is not enough: it
		 * already returns 1 while `plugins_loaded` callbacks are still running,
		 * so an early-priority callback could freeze a false negative for the
		 * remainder of the request — hence the doing_action() exclusion.
		 */
		if ( did_action( 'plugins_loaded' ) && ! doing_action( 'plugins_loaded' ) ) {
			$memo = $detected;
		}
	} else {
		$detected = $memo;
	}

	/**
	 * Filters whether the site has a paid BuddyBoss product.
	 *
	 * Applied on every call rather than memoized alongside the detection
	 * result, so a callback added after the first call is still honoured.
	 *
	 * @since BuddyBoss 3.4.3
	 *
	 * @param bool $detected Whether a paid product was detected.
	 */
	return (bool) apply_filters( 'bb_has_paid_product', $detected );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_paid_product' ) && ! function_exists( 'bb_has_paid_product' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_paid_product()}.
	 *
	 * @deprecated Use bboss_has_paid_product() instead.
	 */
	function bb_has_paid_product() {
		return bboss_has_paid_product();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Resolve the ID of the user on whose behalf the current request is being rendered.
 *
 * `bboss_loggedin_user_id()` reads `bboss()->loggedin_user->id`, which is populated by
 * `bboss_setup_current_user()` on WordPress' `set_current_user` action. On a normal page load that
 * always tracks `get_current_user_id()`. In a REST request it can lag behind: the authentication
 * handler may resolve the user before BuddyPress has registered that action, leaving the BP global
 * at 0 while WordPress already knows who is calling. Anything that derives a *viewer* from
 * `bboss_loggedin_user_id()` then behaves as though the request were anonymous — for
 * `bboss_core_get_user_displayname()` that means an authenticated member is served the guest-level
 * redaction of another member's name.
 *
 * Prefer the BuddyPress global, because code that deliberately re-points the viewer does so by
 * assigning to it (see `bp_messages_*` and the personal-data exporters), and fall back to the
 * WordPress current user only when BP has no value at all. That makes this a no-op on every path
 * where the two already agree.
 *
 * @since BuddyBoss 3.5.0
 *
 * @return int User ID of the current viewer, or 0 when the request is anonymous.
 */
function bboss_core_get_viewer_user_id() {
	$viewer_id = function_exists( 'bboss_loggedin_user_id' ) ? (int) bboss_loggedin_user_id() : 0;

	if ( empty( $viewer_id ) ) {
		$viewer_id = (int) get_current_user_id();
	}

	/**
	 * Filters the resolved viewer user ID.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param int $viewer_id User ID of the current viewer, 0 when anonymous.
	 */
	return (int) apply_filters( 'bb_core_get_viewer_user_id', $viewer_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_viewer_user_id' ) && ! function_exists( 'bb_core_get_viewer_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_viewer_user_id()}.
	 *
	 * @deprecated Use bboss_core_get_viewer_user_id() instead.
	 */
	function bb_core_get_viewer_user_id() {
		return bboss_core_get_viewer_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Viewer ID that means "an anonymous visitor", explicitly.
 *
 * Throughout the profile-visibility API a viewer ID of `0` does NOT mean "logged out" - it means
 * "resolve the viewer from the current request". `bboss_core_get_user_displayname()` replaces it with
 * `bboss_core_get_viewer_user_id()`, and `bboss_xprofile_get_hidden_fields_for_user()` replaces it with
 * `bboss_loggedin_user_id()`. There is therefore no way to say "render this name for someone who is
 * not a member of this site" while a member happens to be logged in.
 *
 * That case is real: a member invitation is composed in the inviter's own session but is delivered
 * to a plain email address with no member behind it. Resolved with the request's viewer, the
 * inviter sees their own profile, so the email carries name parts the site hides from everyone
 * else. Passing this ID pins the resolution to the public, logged-out view.
 *
 * @since BuddyBoss 3.5.0
 *
 * @return int Sentinel viewer ID representing an anonymous visitor.
 */
function bboss_core_guest_viewer_id() {
	return -1;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_guest_viewer_id' ) && ! function_exists( 'bb_core_guest_viewer_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_guest_viewer_id()}.
	 *
	 * @deprecated Use bboss_core_guest_viewer_id() instead.
	 */
	function bb_core_guest_viewer_id() {
		return bboss_core_guest_viewer_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Evaluate a MySQL `LIKE` pattern against a string in PHP.
 *
 * Used where a row set produced by a `LIKE` comparison in SQL has to be re-tested against a value
 * that only exists in PHP — for example a display name that has been redacted for the current
 * viewer, which no column holds. Re-implementing the comparison by hand invites subtle drift from
 * the SQL that produced the candidate rows, so this mirrors it directly: the caller passes the very
 * pattern it gave to `$wpdb`.
 *
 * Supports the two wildcards WordPress' `$wpdb->esc_like()` / `bboss_esc_like()` protect (`%` and `_`)
 * and their backslash escaping, so a literal `%` typed by a member stays literal. Matching is
 * case-insensitive and multibyte-aware, matching MySQL's default `utf8mb4_*_ci` collation.
 *
 * That collation is also ACCENT-insensitive and PCRE is not, so a second pass folds both sides with
 * remove_accents() when the first finds nothing. remove_accents() is WordPress' ASCII-folding
 * APPROXIMATION of the collation rather than an equivalent, and it is LOCALE-DEPENDENT: under a
 * German locale it expands a character to more than one ASCII character ('ß' to 'ss', 'ä' to 'ae'),
 * which a `_` single-character wildcard can see, while under every other locale the same 'ß' folds
 * to a single 's'. So it is used only to ADD a match the collation would have made, never to
 * withdraw one the first pass found.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $pattern LIKE pattern, exactly as passed to the SQL comparison.
 * @param string $subject String to test.
 * @return bool Whether $subject satisfies $pattern.
 */
function bboss_core_sql_like_match( $pattern, $subject ) {
	$pattern = (string) $pattern;
	$subject = (string) $subject;

	$regex  = '';
	$length = strlen( $pattern );

	for ( $i = 0; $i < $length; $i++ ) {
		$char = $pattern[ $i ];

		if ( '\\' === $char && $i + 1 < $length ) {
			// An escaped wildcard is a literal character; consume both bytes.
			++$i;
			$regex .= preg_quote( $pattern[ $i ], '/' );
			continue;
		}

		if ( '%' === $char ) {
			$regex .= '.*';
			continue;
		}

		if ( '_' === $char ) {
			$regex .= '.';
			continue;
		}

		$regex .= preg_quote( $char, '/' );
	}

	$matched = preg_match( '/^' . $regex . '$/iu', $subject );

	// preg_match() returns false only on a malformed pattern or invalid UTF-8. Retry without the
	// unicode modifier so a byte-wise comparison still answers, rather than silently reporting "no
	// match" — for the privacy filter that calls this, "no match" is the destructive answer.
	if ( false === $matched ) {
		$matched = preg_match( '/^' . $regex . '$/i', $subject );
	}

	if ( 1 === $matched ) {
		return true;
	}

	// The rows this re-tests were selected by MySQL under an accent-insensitive collation, which
	// answers 1 for `'Jose' LIKE '%José%'` where PCRE answers no. Without this fold a member who
	// restricted one name part vanished from a search for the unaccented spelling of a part they
	// publish — over-redaction with no privacy benefit, since the member is permitted to appear.
	$folded_pattern = remove_accents( $pattern );
	$folded_subject = remove_accents( $subject );

	if ( $folded_pattern === $pattern && $folded_subject === $subject ) {
		return false;
	}

	// One level only: the folded strings fold to themselves, so this returns above.
	return bboss_core_sql_like_match( $folded_pattern, $folded_subject );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_sql_like_match' ) && ! function_exists( 'bb_core_sql_like_match' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_sql_like_match()}.
	 *
	 * @deprecated Use bboss_core_sql_like_match() instead.
	 */
	function bb_core_sql_like_match( $pattern, $subject ) {
		return bboss_core_sql_like_match( $pattern, $subject );
	}
}
// @bbwt-com-end compat-layer


/**
 * Character class matching the scripts that are written without word separators.
 *
 * Japanese, Chinese, Korean, Thai and their neighbours do not put a space between words, so a
 * character of one of these scripts standing beside a name ENDS that name. Every other script does
 * separate words, and a letter beside a name there really does continue it - "Ann" inside
 * "Annapolis" is one word, not a member's name followed by something else.
 *
 * WordPress answers the same question with wp_get_word_count_type(), but that is a single answer for
 * the whole installation, read from the site's locale. A community is one site running many
 * languages at once: a Latin name sits inside Japanese content on an English site, and a Japanese
 * member posts on a German one. The question has to be asked of the neighbouring character, not of
 * the installation - so the site locale cannot answer it here.
 *
 * @since BuddyBoss 3.5.0
 *
 * @return string Regex character-class body, without the enclosing brackets.
 */
function bboss_core_get_continuous_script_class() {
	$class = '\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}\p{Tibetan}\p{Yi}';

	/**
	 * Filters the scripts treated as written without word separators.
	 *
	 * Extending this class makes name redaction MORE aggressive for the scripts added, never less:
	 * a script listed here gives up the boundary that would have protected an ordinary word.
	 *
	 * The return is interpolated into a character class and must be a valid class body. A value
	 * that does not compile is discarded in favour of the default, because the alternative is a
	 * pattern that matches nothing: preg_replace() would then return null, the name would be left
	 * standing in full, and the filter would have made the redaction LESS aggressive - the one
	 * outcome this docblock rules out.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param string $class Regex character-class body, without the enclosing brackets.
	 */
	$filtered = apply_filters( 'bb_core_continuous_script_class', $class );

	// A listener that returns an array, an object or null is not offering a class body. Casting it
	// would emit "Array to string conversion" on a public extension point and splice the word
	// "Array" into the class; refusing it keeps the default, which is the safe direction.
	if ( ! is_string( $filtered ) || $class === $filtered ) {
		return $class;
	}

	// Union, never replace. The docblock above promises a listener can only make the redaction more
	// aggressive, and only a union delivers that: a listener that RETURNS a narrower body - or one
	// that simply does not repeat the defaults - would otherwise take a script out of the class,
	// restore the boundary it had given up, and leave that script's names standing. The defaults
	// are therefore always present, and the filter adds to them.
	$addition = str_replace( $class, '', $filtered );

	// An unescaped `]` would close the class early wherever it is interpolated, turning the rest of
	// the body into literal pattern text. It compiles, so it cannot be caught by a compile test.
	//
	// Every escape sequence is removed before the check rather than looking behind one character:
	// a one-character lookbehind cannot tell an escaped `]` (`\]`, safe) from one that merely
	// follows an escaped backslash (`\\]`, which closes the class). Any `]` still standing after
	// the escapes are gone is unescaped. A failed preg_replace() returns null and is refused too,
	// because the alternative is accepting a body this check never actually inspected.
	$unescaped = preg_replace( '/\\\\./s', '', $addition );

	if ( '' === $addition || null === $unescaped || false !== strpos( $unescaped, ']' ) ) {
		return $class;
	}

	$combined = $class . $addition;

	return bboss_core_is_valid_character_class( $combined ) ? $combined : $class;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_continuous_script_class' ) && ! function_exists( 'bb_core_get_continuous_script_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_continuous_script_class()}.
	 *
	 * @deprecated Use bboss_core_get_continuous_script_class() instead.
	 */
	function bb_core_get_continuous_script_class() {
		return bboss_core_get_continuous_script_class();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a string is usable as the body of a regex character class.
 *
 * Compiled against a throwaway subject with the same `u` modifier the matcher uses, because a class
 * body can be well-formed for a byte pattern and invalid for a Unicode one. preg_match() emits a
 * warning and returns false on a bad pattern, so the warning is suppressed and the return value is
 * what is trusted.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $class_body Regex character-class body, without the enclosing brackets.
 * @return bool True when `[$class_body]` compiles.
 */
function bboss_core_is_valid_character_class( $class_body ) {
	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- an invalid pattern is the thing being detected; preg_match() reports it by returning false.
	return false !== @preg_match( '/[' . $class_body . ']/u', '' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_is_valid_character_class' ) && ! function_exists( 'bb_core_is_valid_character_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_is_valid_character_class()}.
	 *
	 * @deprecated Use bboss_core_is_valid_character_class() instead.
	 */
	function bb_core_is_valid_character_class( $class_body ) {
		return bboss_core_is_valid_character_class( $class_body );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the assertion that stops one edge of a name from matching inside a longer word.
 *
 * `\b` cannot be used: it is defined against ASCII word characters and fires in the middle of a
 * non-ASCII name. A plain `(?![\p{L}\p{N}_])` is no better, because in "山田太郎さんが投稿しました"
 * nothing but a letter ever follows the name, so the assertion can never hold and the name is left
 * standing in full - the disclosure this exists to prevent. The same assertion fails a LATIN name on
 * a Japanese site ("Alex Quillfeatherさんの記事"), because the kana that follows is still `\p{L}`.
 *
 * So a character from a script written without separators counts as a boundary, and everything else
 * word-forming does not.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string      $char       First or last character of the name being matched.
 * @param bool        $trailing   Optional. Whether this is the name's trailing edge. Default false.
 * @param string|null $continuous Optional. Continuous-script class body, resolved once by a caller
 *                                that builds several assertions. Null resolves it here. Default null.
 * @return string A lookaround assertion, or an empty string where no boundary can be asserted.
 */
function bboss_core_get_name_boundary_assertion( $char, $trailing = false, $continuous = null ) {
	$char = (string) $char;

	// A non-word edge character already stands at a boundary, and asserting one after it would
	// invert the test: after "Ann<emoji>" a word-boundary assertion demands that a letter FOLLOWS.
	if ( '' === $char || 1 !== preg_match( '/[\p{L}\p{N}_]/u', $char ) ) {
		return '';
	}

	// Resolved by the caller where one call builds several assertions, so the filter behind it is
	// dispatched once for the whole pattern instead of twice per name. Passing null keeps the
	// single-argument behaviour every other caller relies on.
	if ( null === $continuous ) {
		$continuous = bboss_core_get_continuous_script_class();
	} else {
		$continuous = (string) $continuous;
	}

	// The name's own edge is written without separators, so no boundary is expressible on this side.
	// Assert nothing rather than an assertion that can never hold: an assertion that never holds
	// withholds nothing, and a name that was supposed to be withheld and silently was not is the leak.
	if ( 1 === preg_match( '/[' . $continuous . ']/u', $char ) ) {
		return '';
	}

	// A combining mark continues the grapheme it follows, so it is word-forming on BOTH edges. The
	// leading edge used to omit it on the argument that a mark belongs to whatever stands before
	// it - true, and beside the point: that is exactly why a name must not start matching straight
	// after one. Omitting it let "oe" match inside a decomposed "Z<combining diaeresis>oe".
	$word = '\p{L}\p{N}\p{M}_';

	return $trailing
		? '(?:(?=[' . $continuous . '])|(?![' . $word . ']))'
		: '(?:(?<=[' . $continuous . '])|(?<![' . $word . ']))';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_name_boundary_assertion' ) && ! function_exists( 'bb_core_get_name_boundary_assertion' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_name_boundary_assertion()}.
	 *
	 * @deprecated Use bboss_core_get_name_boundary_assertion() instead.
	 */
	function bb_core_get_name_boundary_assertion( $char, $trailing = false, $continuous = null ) {
		return bboss_core_get_name_boundary_assertion( $char, $trailing, $continuous );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replace member names inside a string, matching whole words only.
 *
 * `str_replace()` and `strtr()` match anywhere, so a member whose name is a prefix of an ordinary
 * word rewrote the middle of it: a member called "Ann" turned "Ann joined the Annapolis Anniversary
 * group" into "A. joined the A.apolis A.iversary group". Short names, and names that are prefixes of
 * longer words, are common at community scale and the corruption is silent.
 *
 * Each edge of each name is guarded by bboss_core_get_name_boundary_assertion(), which decides from the
 * script of that edge whether a boundary can be asserted there at all.
 *
 * The number of replacements is deliberately NOT limited: a name that genuinely appears twice is
 * replaced twice. Leaving the later occurrence standing would leave a name part this viewer may not
 * see in the string, and that is the direction that discloses.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $text Text that may embed the members' stored names.
 * @param array  $map  Map of stored name => the name this viewer may see.
 * @return string The text with each mapped name replaced where it stands as a whole word.
 */
function bboss_core_replace_names( $text, $map ) {
	$text = (string) $text;

	if ( '' === $text || empty( $map ) || ! is_array( $map ) ) {
		return $text;
	}

	$replacements = array();

	foreach ( $map as $search => $replace ) {
		$search = (string) $search;

		if ( '' === $search ) {
			continue;
		}

		$replacements[ $search ] = (string) $replace;

		// The entity-encoded spelling as well as the raw one. Callers hand over the raw
		// `wp_users.display_name` column, but the text being searched is not always raw: Yoast
		// escapes the document title before passing it on (front-end-integration.php), so the later
		// filters - including this one - see `O&#039;Brien` where the column holds `O'Brien`.
		// Matching only the column found nothing there, and the redaction failed OPEN and silently.
		// esc_html() is idempotent on its own output, so for a name with no special character the
		// two spellings are the same string and this adds nothing.
		$escaped_search = esc_html( $search );

		if ( $escaped_search !== $search && ! isset( $replacements[ $escaped_search ] ) ) {
			$replacements[ $escaped_search ] = esc_html( (string) $replace );
		}
	}

	if ( empty( $replacements ) ) {
		return $text;
	}

	// Longest needle first. PCRE alternation is leftmost-first, so without this a member called
	// "Ann" would claim the opening of a member called "Ann Lee" - which is also how strtr(), the
	// call this replaces, resolved the same ambiguity.
	$needles = array_map( 'strval', array_keys( $replacements ) );
	$lengths = array_map( 'strlen', $needles );

	array_multisort( $lengths, SORT_DESC, SORT_NUMERIC, $needles );

	// Resolved once for the whole pattern. Each needle contributes two boundary assertions and each
	// of those would otherwise dispatch the `bb_core_continuous_script_class` filter again.
	$continuous_class = bboss_core_get_continuous_script_class();

	$branches = array();

	foreach ( $needles as $needle ) {
		$first = ( 1 === preg_match( '/\A./us', $needle, $edge ) ) ? $edge[0] : '';
		$last  = ( 1 === preg_match( '/.\z/us', $needle, $edge ) ) ? $edge[0] : '';

		$branches[] = bboss_core_get_name_boundary_assertion( $first, false, $continuous_class ) .
			'(?:' . preg_quote( $needle, '/' ) . ')' .
			bboss_core_get_name_boundary_assertion( $last, true, $continuous_class );
	}

	$replaced = preg_replace_callback(
		'/(?:' . implode( '|', $branches ) . ')/u',
		static function ( $matches ) use ( $replacements ) {
			return isset( $replacements[ $matches[0] ] ) ? $replacements[ $matches[0] ] : $matches[0];
		},
		$text
	);

	// preg_replace_callback() returns null on invalid UTF-8 or a PCRE limit. Fall back to the
	// unbounded replacement rather than returning the text untouched: a cosmetic over-replacement is
	// recoverable, a name that was supposed to be withheld and silently was not is the leak.
	return ( null === $replaced ) ? strtr( $text, $replacements ) : $replaced;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_replace_names' ) && ! function_exists( 'bb_core_replace_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_replace_names()}.
	 *
	 * @deprecated Use bboss_core_replace_names() instead.
	 */
	function bb_core_replace_names( $text, $map ) {
		return bboss_core_replace_names( $text, $map );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the name a viewer may see from the member's own profile fields.
 *
 * `wp_users.display_name` is a DERIVED column: BuddyBoss writes it from the profile fields when a
 * member saves, and nothing keeps it in step afterwards. An import, the wp-admin "Display name
 * publicly as" dropdown or any third-party write can leave it spelling something a long way from
 * "First Last" - glued ("AlexQuillfeather"), punctuation-joined, reordered, suffixed, or holding a
 * name the member no longer has. Members cannot set it themselves.
 *
 * So when a name part has to be withheld from this viewer, the visible name is NOT that column
 * minus the hidden part. Subtracting one string from another is undecidable on drifted data: a
 * surname sits inside unrelated names as often as it is the name being hidden ("Ng" inside
 * "Armstrong", "Ann" inside "Cann"), and a suffix or a de-duplication digit welded to the hidden
 * part ("AnnJr", "Zebrastripe2") is indistinguishable by shape from somebody else's name. Every
 * heuristic that separates those cases is load-bearing for one shape and wrong for another.
 *
 * The name is therefore assembled from the fields this viewer may see, in the order the site-wide
 * Display Name Format asks for - which is how the logged-in path has always built it
 * (bboss_xprofile_get_member_display_name()), so the guest view and the member view agree by
 * construction rather than by two implementations happening to match.
 *
 * The stored column is still returned untouched when nothing is hidden, so a deliberately
 * customised display name only gives way to the rebuild when something has to be withheld.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int   $user_id          ID of the member whose name is being resolved.
 * @param array $hidden_field_ids XProfile field IDs this viewer may not see, as returned by
 *                                bboss_xprofile_get_hidden_fields_for_user(). The site-wide format
 *                                hide never appears in that list and is applied here instead.
 * @return string The visible name; the nickname, then the user_nicename, when no permitted name
 *                part has a value. '' only for an unusable user ID.
 */
function bboss_core_build_visible_display_name( $user_id, $hidden_field_ids = array() ) {
	$user_id = (int) $user_id;

	if ( $user_id <= 0 ) {
		return '';
	}

	$format = bboss_core_display_name_format();

	// Under the Nickname format the visible name is the nickname and nothing else - neither name
	// field is part of it - so there is nothing to assemble and nothing a visibility level could
	// remove. The Nickname field itself is never excludable (bp_xprofile_get_fields_by_visibility_levels()).
	if ( 'nickname' === $format ) {
		// From the xprofile Nickname FIELD, because that is what the canonical resolver reads for this
		// format (bp_xprofile_get_member_display_name()'s `case 'nickname'`). Resolving it from the
		// `nickname` user meta instead made the guest view disagree with the member view wherever the
		// two have drifted - which is whenever bp_disable_profile_sync() is on, since
		// xprofile_sync_wp_profile() then bails outright, and the product ships a repair tool for
		// exactly that drift. No meta key is passed: the fallback below reads the meta anyway, in the
		// same order, so passing one here would only duplicate it.
		$nickname_field_id = (int) bboss_xprofile_nickname_field_id();
		$nickname          = ( $nickname_field_id > 0 ) ? bboss_core_get_name_field_value( $nickname_field_id, $user_id, '' ) : '';

		return ( '' !== $nickname ) ? $nickname : bboss_core_get_name_fallback_label( $user_id );
	}

	$hidden_field_ids    = array_map( 'intval', (array) $hidden_field_ids );
	$first_name_field_id = (int) bboss_xprofile_firstname_field_id();
	$last_name_field_id  = (int) bboss_xprofile_lastname_field_id();

	$first_name_hidden = ( $first_name_field_id > 0 && in_array( $first_name_field_id, $hidden_field_ids, true ) );

	// The "First Name" format leaves the surname out of the visible name for EVERY viewer, whether
	// or not the Last Name field is enabled as a profile field, and that hide never enters the
	// per-viewer list. Gating on bp_core_hide_display_name_field() instead would be too narrow: it
	// only reports the field being DISABLED, missing the common enabled-field case.
	$last_name_hidden = (
		'first_name' === $format
		|| ( $last_name_field_id > 0 && in_array( $last_name_field_id, $hidden_field_ids, true ) )
	);

	$parts = array();

	if ( ! $first_name_hidden ) {
		$parts[] = bboss_core_get_name_field_value( $first_name_field_id, $user_id, 'first_name' );
	}

	if ( ! $last_name_hidden ) {
		$parts[] = bboss_core_get_name_field_value( $last_name_field_id, $user_id, 'last_name' );
	}

	$name = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

	return ( '' !== $name ) ? $name : bboss_core_get_name_fallback_label( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_build_visible_display_name' ) && ! function_exists( 'bb_core_build_visible_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_build_visible_display_name()}.
	 *
	 * @deprecated Use bboss_core_build_visible_display_name() instead.
	 */
	function bb_core_build_visible_display_name( $user_id, $hidden_field_ids = array() ) {
		return bboss_core_build_visible_display_name( $user_id, $hidden_field_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Read one name profile field for bboss_core_build_visible_display_name().
 *
 * Unicode-aware trim, because a value padded with a non-ASCII space - U+00A0 pasted from a word
 * processor, which PHP's trim() leaves in place - would otherwise reach the assembled name.
 * preg_replace() returns null only on a subject that is not valid UTF-8, which normalises to '' so
 * the caller applies its fallback rather than concatenating a null.
 *
 * The WordPress user meta is read when the profile field has no stored row. That is not a
 * convenience: bboss_xprofile_get_member_display_name() back-fills a missing name field from exactly
 * this meta, and on an imported member the xprofile row genuinely does not exist yet, so reading
 * only the field would drop a name this viewer is entitled to see.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int    $field_id XProfile field ID. 0 when the field is not resolvable.
 * @param int    $user_id  ID of the member the field belongs to.
 * @param string $meta_key WordPress user meta key holding the same name part.
 * @return string The stored value, or '' when there is none.
 */
function bboss_core_get_name_field_value( $field_id, $user_id, $meta_key ) {
	$field_id = (int) $field_id;
	$value    = '';

	if ( $field_id > 0 ) {
		$stored = bboss_xprofile_get_field_data( $field_id, $user_id );
		$value  = is_string( $stored ) ? (string) preg_replace( '/^[\s\p{Zs}]+|[\s\p{Zs}]+$/u', '', $stored ) : '';
	}

	if ( '' === $value && '' !== (string) $meta_key ) {
		$stored = get_user_meta( $user_id, $meta_key, true );
		$value  = is_string( $stored ) ? (string) preg_replace( '/^[\s\p{Zs}]+|[\s\p{Zs}]+$/u', '', $stored ) : '';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_name_field_value' ) && ! function_exists( 'bb_core_get_name_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_name_field_value()}.
	 *
	 * @deprecated Use bboss_core_get_name_field_value() instead.
	 */
	function bb_core_get_name_field_value( $field_id, $user_id, $meta_key ) {
		return bboss_core_get_name_field_value( $field_id, $user_id, $meta_key );
	}
}
// @bbwt-com-end compat-layer


/**
 * The label to show for a member whose permitted name parts hold nothing.
 *
 * Never a blank: the nickname first - it carries no hidden name part - then the public
 * user_nicename, which WordPress guarantees for every real user.
 *
 * The `nickname` USER META is what is read, not the xprofile Nickname field, because that is the
 * chain bboss_xprofile_get_member_display_name() itself falls back through when a name field is empty
 * under the "First Name" and "First Name & Last Name" formats: an empty first-name field is
 * back-filled from `first_name` and then from `nickname`, both user meta. The Nickname FORMAT is the
 * one case that resolves from the field instead, and bboss_core_build_visible_display_name() reads the
 * field itself for that branch before falling through to here.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $user_id ID of the member.
 * @return string The nickname, else the user_nicename, else ''.
 */
function bboss_core_get_name_fallback_label( $user_id ) {
	$nickname = trim( (string) get_the_author_meta( 'nickname', $user_id ) );

	if ( '' !== $nickname ) {
		return $nickname;
	}

	return trim( (string) get_the_author_meta( 'user_nicename', $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_name_fallback_label' ) && ! function_exists( 'bb_core_get_name_fallback_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_name_fallback_label()}.
	 *
	 * @deprecated Use bboss_core_get_name_fallback_label() instead.
	 */
	function bb_core_get_name_fallback_label( $user_id ) {
		return bboss_core_get_name_fallback_label( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a feature extracted to the BuddyBoss Addons plugin is provided by a REAL provider.
 *
 * A moved feature (polls, reactions, social login, pinned posts) is "provided" when either a
 * legacy Platform/Pro build still ships it, or the licensed BuddyBoss Addons module for it is
 * loaded. It is NOT provided when only a deprecation shim is present — Platform/Pro keep the old
 * function names alive so un-updated callers degrade instead of fatalling, but the shims do no
 * real work (e.g. `bb_load_polls()` returns null). Detection keys on symbols the shims never
 * define: the moved classes (one per feature), and for pinned posts the non-stub
 * function (the stub advertises itself via `bboss_activity_pin_unpin_post_is_stub()`).
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $feature One of: 'polls', 'reactions', 'sso', 'pinned_posts'.
 * @return bool True when a real provider is present.
 */
function bboss_is_feature_provided( $feature ) {
	switch ( $feature ) {
		// @bbwt-com-start paid-activity-features
		case 'polls':
			return class_exists( 'BB_Polls' ) || function_exists( 'bb_register_poll' );
		// @bbwt-com-end paid-activity-features
		// @bbwt-com-start emotions
		case 'reactions':
			return class_exists( 'BB_Reactions' ) || function_exists( 'bp_register_reaction' );
		// @bbwt-com-end emotions
		case 'sso':
			return class_exists( 'BB_SSO' ) || function_exists( 'bb_register_sso' );
		// @bbwt-com-start paid-activity-features
		case 'pinned_posts':
			return function_exists( 'bboss_activity_pin_unpin_post' )
				&& ! function_exists( 'bboss_activity_pin_unpin_post_is_stub' );
		// @bbwt-com-end paid-activity-features
		default:
			return false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_feature_provided' ) && ! function_exists( 'bb_is_feature_provided' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_feature_provided()}.
	 *
	 * @deprecated Use bboss_is_feature_provided() instead.
	 */
	function bb_is_feature_provided( $feature ) {
		return bboss_is_feature_provided( $feature );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the signed "receiver" URL segment for a media or video preview URL.
 *
 * Preview URLs embedded in emails (for example message notifications) name the
 * recipient so the image renders where the recipient is not logged in. The segment
 * carries an HMAC bound to the receiver, the item and the attachment, so it cannot be
 * forged or reused for another user or file.
 *
 * @since BuddyBoss 3.6.2
 *
 * @param int        $receiver_id   Receiver user ID.
 * @param int|string $item_id       Media or video ID (a `forbidden_` prefix is ignored).
 * @param int|string $attachment_id Attachment ID (a `forbidden_` prefix is ignored).
 *
 * @return string Base64-encoded URL segment, or an empty string when no receiver is given.
 */
function bboss_media_preview_receiver_segment( $receiver_id, $item_id, $attachment_id ) {
	$receiver_id = absint( $receiver_id );

	if ( empty( $receiver_id ) ) {
		return '';
	}

	return base64_encode( 'receiver_' . $receiver_id . '_' . bboss_media_preview_receiver_signature( $receiver_id, $item_id, $attachment_id ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_preview_receiver_segment' ) && ! function_exists( 'bb_media_preview_receiver_segment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_preview_receiver_segment()}.
	 *
	 * @deprecated Use bboss_media_preview_receiver_segment() instead.
	 */
	function bb_media_preview_receiver_segment( $receiver_id, $item_id, $attachment_id ) {
		return bboss_media_preview_receiver_segment( $receiver_id, $item_id, $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate a "receiver" URL segment of a media or video preview URL.
 *
 * @since BuddyBoss 3.6.2
 *
 * @param string     $segment       Base64-encoded segment taken from the URL.
 * @param int|string $item_id       Media or video ID from the same URL.
 * @param int|string $attachment_id Attachment ID from the same URL.
 *
 * @return int Receiver user ID when the signature is valid, 0 otherwise.
 */
function bboss_media_preview_get_receiver_id( $segment, $item_id, $attachment_id ) {
	if ( empty( $segment ) || ! is_string( $segment ) ) {
		return 0;
	}

	$decoded = base64_decode( $segment, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

	if ( false === $decoded || ! preg_match( '/^receiver_(\d+)_([a-f0-9]{32})$/', $decoded, $matches ) ) {
		return 0;
	}

	$receiver_id = absint( $matches[1] );

	$expected = bboss_media_preview_receiver_signature( $receiver_id, $item_id, $attachment_id );

	if ( empty( $receiver_id ) || '' === $expected || ! hash_equals( $expected, $matches[2] ) ) {
		return 0;
	}

	return $receiver_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_preview_get_receiver_id' ) && ! function_exists( 'bb_media_preview_get_receiver_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_preview_get_receiver_id()}.
	 *
	 * @deprecated Use bboss_media_preview_get_receiver_id() instead.
	 */
	function bb_media_preview_get_receiver_id( $segment, $item_id, $attachment_id ) {
		return bboss_media_preview_get_receiver_id( $segment, $item_id, $attachment_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Compute the signature used in preview receiver segments.
 *
 * @since BuddyBoss 3.6.2
 *
 * @param int        $receiver_id   Receiver user ID.
 * @param int|string $item_id       Media or video ID.
 * @param int|string $attachment_id Attachment ID.
 *
 * @return string 32-character hex signature, or an empty string when the item or attachment ID is malformed.
 */
function bboss_media_preview_receiver_signature( $receiver_id, $item_id, $attachment_id ) {
	// Accept only a plain number with an optional `forbidden_` prefix. Anything else (e.g. `1x2`)
	// would normalise differently here than the endpoint's (int) cast and let one signature cover another item.
	if ( ! preg_match( '/^(?:forbidden_)?(\d+)$/', (string) $item_id, $item_match ) || ! preg_match( '/^(?:forbidden_)?(\d+)$/', (string) $attachment_id, $attachment_match ) ) {
		return '';
	}

	$item_id       = absint( $item_match[1] );
	$attachment_id = absint( $attachment_match[1] );

	return substr( hash_hmac( 'sha256', 'bb_media_preview_receiver|' . absint( $receiver_id ) . '|' . $item_id . '|' . $attachment_id, wp_salt( 'auth' ) ), 0, 32 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_preview_receiver_signature' ) && ! function_exists( 'bb_media_preview_receiver_signature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_preview_receiver_signature()}.
	 *
	 * @deprecated Use bboss_media_preview_receiver_signature() instead.
	 */
	function bb_media_preview_receiver_signature( $receiver_id, $item_id, $attachment_id ) {
		return bboss_media_preview_receiver_signature( $receiver_id, $item_id, $attachment_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
if ( ! function_exists( 'bboss_video_get_thumbnail_editable_video' ) ) {
	/**
	 * Get a video the current user may change the thumbnail of.
	 *
	 * The video must exist, belong to the given video attachment, and the current user
	 * must have the requested permission on it.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param int    $video_id            Video ID.
	 * @param int    $video_attachment_id Attachment ID of the video file.
	 * @param string $permission          'edit' or 'delete'. Default 'edit'.
	 *
	 * @return BP_Video|false Video object on success, false otherwise.
	 */
	function bboss_video_get_thumbnail_editable_video( $video_id, $video_attachment_id, $permission = 'edit' ) {
		$video_id            = absint( $video_id );
		$video_attachment_id = absint( $video_attachment_id );

		if ( ! is_user_logged_in() || empty( $video_id ) || empty( $video_attachment_id ) || ! class_exists( 'BP_Video' ) ) {
			return false;
		}

		$video = new BP_Video( $video_id );

		if ( empty( $video->id ) || (int) $video->attachment_id !== $video_attachment_id ) {
			return false;
		}

		$allowed = ( 'delete' === $permission ) ? bp_video_user_can_delete( $video ) : bp_video_user_can_edit( $video );

		return $allowed ? $video : false;
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_video_get_thumbnail_editable_video' ) && ! function_exists( 'bb_video_get_thumbnail_editable_video' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_video_get_thumbnail_editable_video()}.
		 *
		 * @deprecated Use bboss_video_get_thumbnail_editable_video() instead.
		 */
		function bb_video_get_thumbnail_editable_video( $video_id, $video_attachment_id, $permission = 'edit' ) {
			return bboss_video_get_thumbnail_editable_video( $video_id, $video_attachment_id, $permission );
		}
	}
	// @bbwt-com-end compat-layer

}

if ( ! function_exists( 'bboss_video_is_trusted_thumbnail' ) ) {
	/**
	 * Whether an attachment may be served as a thumbnail (poster) of a video.
	 *
	 * An attachment is trusted only when it is the video's own file, one of the video's
	 * auto-generated previews, a thumbnail stored on this video (current poster, custom
	 * image or default images), or came through the video thumbnail uploader. Any other
	 * attachment, including other attachments of the video owner, is never served.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param BP_Video $video         Video object.
	 * @param int      $attachment_id Thumbnail attachment ID.
	 *
	 * @return bool
	 */
	function bboss_video_is_trusted_thumbnail( $video, $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( empty( $video->id ) || empty( $attachment_id ) || 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}

		$video_attachment_id = ! empty( $video->attachment_id ) ? absint( $video->attachment_id ) : 0;

		// The video's own file.
		if ( $video_attachment_id === $attachment_id ) {
			return true;
		}

		// Thumbnails that came through the video thumbnail uploader.
		if ( get_post_meta( $attachment_id, 'bp_video_thumbnail_upload', true ) ) {
			return true;
		}

		if ( empty( $video_attachment_id ) ) {
			return false;
		}

		// Auto-generated previews of this video.
		$auto_ids   = function_exists( 'bb_video_get_auto_generated_preview_ids' ) ? (array) bb_video_get_auto_generated_preview_ids( $video_attachment_id ) : array();
		$thumbnails = get_post_meta( $video_attachment_id, 'video_preview_thumbnails', true );

		if ( is_array( $thumbnails ) && ! empty( $thumbnails['default_images'] ) ) {
			$auto_ids = array_merge( $auto_ids, (array) $thumbnails['default_images'] );
		}

		if ( in_array( $attachment_id, array_map( 'absint', $auto_ids ), true ) ) {
			return true;
		}

		// A poster or custom image stored on this video is trusted only when the video owner uploaded it.
		$stored_ids = array( get_post_meta( $video_attachment_id, 'bp_video_preview_thumbnail_id', true ) );
		if ( is_array( $thumbnails ) && ! empty( $thumbnails['custom_image'] ) ) {
			$stored_ids[] = $thumbnails['custom_image'];
		}

		return in_array( $attachment_id, array_map( 'absint', $stored_ids ), true ) &&
			(int) get_post_field( 'post_author', $attachment_id ) === (int) $video->user_id;
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_video_is_trusted_thumbnail' ) && ! function_exists( 'bb_video_is_trusted_thumbnail' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_video_is_trusted_thumbnail()}.
		 *
		 * @deprecated Use bboss_video_is_trusted_thumbnail() instead.
		 */
		function bb_video_is_trusted_thumbnail( $video, $attachment_id ) {
			return bboss_video_is_trusted_thumbnail( $video, $attachment_id );
		}
	}
	// @bbwt-com-end compat-layer

}

if ( ! function_exists( 'bboss_video_can_delete_stored_thumbnail' ) ) {
	/**
	 * Whether a thumbnail ID stored on a video may be deleted together with the video.
	 *
	 * The stored poster / custom image IDs may come from meta saved before thumbnail
	 * validation existed, so only a trusted thumbnail attachment uploaded by the video
	 * owner is deleted, or a custom thumbnail that someone else who can edit the video
	 * (a group organizer or a moderator) uploaded through the video thumbnail uploader,
	 * that is stored on this video and that no other video uses. The video's own file
	 * is never deleted through this path.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param BP_Video|object $video        Video object or row with `id`, `user_id` and `attachment_id`.
	 * @param int             $thumbnail_id Stored thumbnail attachment ID.
	 *
	 * @return bool
	 */
	function bboss_video_can_delete_stored_thumbnail( $video, $thumbnail_id ) {
		$thumbnail_id = absint( $thumbnail_id );

		if (
			empty( $video->id ) ||
			empty( $video->user_id ) ||
			empty( $thumbnail_id ) ||
			( ! empty( $video->attachment_id ) && absint( $video->attachment_id ) === $thumbnail_id )
		) {
			return false;
		}

		if ( ! bboss_video_is_trusted_thumbnail( $video, $thumbnail_id ) ) {
			return false;
		}

		// Uploaded by the video owner.
		if ( (int) get_post_field( 'post_author', $thumbnail_id ) === (int) $video->user_id ) {
			return true;
		}

		/*
		 * Uploaded by someone else: only a flagged custom thumbnail stored on this video that
		 * no other video uses. A stale pointer to another member's thumbnail that their own
		 * video still uses is never deleted.
		 */
		$video_attachment_id = ! empty( $video->attachment_id ) ? absint( $video->attachment_id ) : 0;

		if ( empty( $video_attachment_id ) || ! get_post_meta( $thumbnail_id, 'bp_video_thumbnail_upload', true ) ) {
			return false;
		}

		$thumbnails = get_post_meta( $video_attachment_id, 'video_preview_thumbnails', true );
		$stored_ids = array( absint( get_post_meta( $video_attachment_id, 'bp_video_preview_thumbnail_id', true ) ) );

		if ( is_array( $thumbnails ) && ! empty( $thumbnails['custom_image'] ) ) {
			$stored_ids[] = absint( $thumbnails['custom_image'] );
		}

		if ( ! in_array( $thumbnail_id, $stored_ids, true ) ) {
			return false;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$used_elsewhere = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id != %d AND ( ( meta_key = 'bp_video_preview_thumbnail_id' AND meta_value = %s ) OR ( meta_key = 'video_preview_thumbnails' AND ( meta_value LIKE %s OR meta_value LIKE %s ) ) ) LIMIT 1",
				$video_attachment_id,
				(string) $thumbnail_id,
				'%' . $wpdb->esc_like( '"custom_image";i:' . $thumbnail_id . ';' ) . '%',
				'%' . $wpdb->esc_like( '"custom_image";s:' . strlen( (string) $thumbnail_id ) . ':"' . $thumbnail_id . '";' ) . '%'
			)
		);

		return empty( $used_elsewhere );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_video_can_delete_stored_thumbnail' ) && ! function_exists( 'bb_video_can_delete_stored_thumbnail' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_video_can_delete_stored_thumbnail()}.
		 *
		 * @deprecated Use bboss_video_can_delete_stored_thumbnail() instead.
		 */
		function bb_video_can_delete_stored_thumbnail( $video, $thumbnail_id ) {
			return bboss_video_can_delete_stored_thumbnail( $video, $thumbnail_id );
		}
	}
	// @bbwt-com-end compat-layer

}

if ( ! function_exists( 'bboss_video_is_valid_thumbnail_for_video' ) ) {
	/**
	 * Check whether an attachment may be used, or deleted, as a thumbnail of a video.
	 *
	 * Accepts the video's own auto-generated previews (when `$allow_auto_generated` is true)
	 * and custom thumbnails uploaded through the video thumbnail uploader that are already
	 * this video's custom thumbnail / poster, or belong to the current user. On delete paths
	 * (`$allow_auto_generated` false) the current user's upload is accepted only while it is
	 * not yet saved as a thumbnail of any video, and this video's stored custom thumbnail /
	 * poster only when bboss_video_can_delete_stored_thumbnail() allows deleting it.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param BP_Video $video                Video object.
	 * @param int      $thumbnail_id         Attachment ID of the thumbnail.
	 * @param bool     $allow_auto_generated Whether auto-generated previews are accepted. Default true.
	 *
	 * @return bool
	 */
	function bboss_video_is_valid_thumbnail_for_video( $video, $thumbnail_id, $allow_auto_generated = true ) {
		$thumbnail_id = absint( $thumbnail_id );

		if ( empty( $video->id ) || empty( $thumbnail_id ) || 'attachment' !== get_post_type( $thumbnail_id ) ) {
			return false;
		}

		$auto_generated = function_exists( 'bb_video_get_auto_generated_preview_ids' ) ? array_map( 'absint', (array) bb_video_get_auto_generated_preview_ids( $video->attachment_id ) ) : array();

		if ( in_array( $thumbnail_id, $auto_generated, true ) ) {
			return $allow_auto_generated;
		}

		if ( ! get_post_meta( $thumbnail_id, 'bp_video_thumbnail_upload', true ) ) {
			return false;
		}

		$thumbnails = get_post_meta( $video->attachment_id, 'video_preview_thumbnails', true );
		$current_id = absint( get_post_meta( $video->attachment_id, 'bp_video_preview_thumbnail_id', true ) );

		// This video's own custom thumbnail, or its current poster.
		if (
			( ! empty( $thumbnails['custom_image'] ) && absint( $thumbnails['custom_image'] ) === $thumbnail_id ) ||
			$current_id === $thumbnail_id
		) {
			// Stored meta is not trusted on delete paths: it may point at another member's thumbnail.
			if ( ! $allow_auto_generated ) {
				return function_exists( 'bboss_video_can_delete_stored_thumbnail' ) && bboss_video_can_delete_stored_thumbnail( $video, $thumbnail_id );
			}

			return true;
		}

		if ( (int) get_post_field( 'post_author', $thumbnail_id ) !== bboss_loggedin_user_id() ) {
			return false;
		}

		// Selecting the user's own upload is fine; on delete paths it must still be unsaved.
		if ( $allow_auto_generated ) {
			return true;
		}

		// `bp_video_thumbnail_saved` is never flipped after upload, so detect use directly:
		// a saved thumbnail is flagged `bp_video_upload` (legacy save) or referenced by a video.
		if ( get_post_meta( $thumbnail_id, 'bp_video_upload', true ) ) {
			return false;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$in_use = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_id FROM {$wpdb->postmeta} WHERE ( meta_key = 'bp_video_preview_thumbnail_id' AND meta_value = %s ) OR ( meta_key = 'video_preview_thumbnails' AND ( meta_value LIKE %s OR meta_value LIKE %s ) ) LIMIT 1",
				(string) $thumbnail_id,
				'%' . $wpdb->esc_like( '"custom_image";i:' . $thumbnail_id . ';' ) . '%',
				'%' . $wpdb->esc_like( '"custom_image";s:' . strlen( (string) $thumbnail_id ) . ':"' . $thumbnail_id . '";' ) . '%'
			)
		);

		return empty( $in_use );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_video_is_valid_thumbnail_for_video' ) && ! function_exists( 'bb_video_is_valid_thumbnail_for_video' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_video_is_valid_thumbnail_for_video()}.
		 *
		 * @deprecated Use bboss_video_is_valid_thumbnail_for_video() instead.
		 */
		function bb_video_is_valid_thumbnail_for_video( $video, $thumbnail_id, $allow_auto_generated = true ) {
			return bboss_video_is_valid_thumbnail_for_video( $video, $thumbnail_id, $allow_auto_generated );
		}
	}
	// @bbwt-com-end compat-layer

}
// @bbwt-com-end addons-media

/**
 * Check whether a user may flag or delete an attachment referenced by a composer draft.
 *
 * Draft payloads (activity, forum topic/reply) carry client-supplied attachment IDs. Only
 * the user's own attachments may be flagged as drafted, and only the user's own attachments
 * that are not yet linked to a saved media, document, video or activity may be deleted when
 * the draft is discarded.
 *
 * @since BuddyBoss 3.6.1
 *
 * @param mixed $attachment_id Attachment ID from the draft payload. Non-numeric, zero and
 *                             negative values are rejected rather than normalised.
 * @param bool  $for_delete    Whether the attachment is about to be deleted. Default false.
 * @param int   $user_id       User ID. Default the logged-in user.
 *
 * @return bool
 */
function bboss_user_can_manage_draft_attachment( $attachment_id, $for_delete = false, $user_id = 0 ) {
	// Not absint(): it would turn -42 into 42 and array( 42 ) into 1.
	$attachment_id = is_numeric( $attachment_id ) ? (int) $attachment_id : 0;
	$user_id       = $user_id ? absint( $user_id ) : bboss_loggedin_user_id();

	if ( 0 >= $attachment_id || empty( $user_id ) || 'attachment' !== get_post_type( $attachment_id ) ) {
		return false;
	}

	$can_manage = ( (int) get_post_field( 'post_author', $attachment_id ) === $user_id );

	if ( $can_manage && $for_delete ) {
		foreach ( array(
			'bp_media_id',
			// @bbwt-com-start addons-media
			'bp_document_id',
			'bp_video_id',
			// @bbwt-com-end addons-media
			'bb_activity_id',
		) as $meta_key ) {
			if ( get_post_meta( $attachment_id, $meta_key, true ) ) {
				$can_manage = false;
				break;
			}
		}
	}

	/**
	 * Filters whether a user may flag or delete an attachment referenced by a composer draft.
	 *
	 * @since BuddyBoss 3.6.1
	 *
	 * @param bool $can_manage    Whether the user may manage the attachment.
	 * @param int  $attachment_id Attachment ID.
	 * @param bool $for_delete    Whether the attachment is about to be deleted.
	 * @param int  $user_id       User ID.
	 */
	return (bool) apply_filters( 'bb_user_can_manage_draft_attachment', $can_manage, $attachment_id, $for_delete, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_manage_draft_attachment' ) && ! function_exists( 'bb_user_can_manage_draft_attachment' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_manage_draft_attachment()}.
	 *
	 * @deprecated Use bboss_user_can_manage_draft_attachment() instead.
	 */
	function bb_user_can_manage_draft_attachment( $attachment_id, $for_delete = false, $user_id = 0 ) {
		return bboss_user_can_manage_draft_attachment( $attachment_id, $for_delete, $user_id );
	}
}
// @bbwt-com-end compat-layer


if ( ! function_exists( 'bboss_user_can_adopt_attachment' ) ) {
	/**
	 * Check whether a user may wrap an attachment in a new media, video or document item.
	 *
	 * Save handlers (AJAX, forum, message and REST) receive attachment IDs from the client.
	 * A new item may only wrap the user's own upload that went through the BuddyBoss
	 * uploader and is not yet bound to a media, video or document item.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param int $attachment_id Attachment ID from the request.
	 * @param int $user_id       User ID. Default the logged-in user.
	 *
	 * @return bool
	 */
	function bboss_user_can_adopt_attachment( $attachment_id, $user_id = 0 ) {
		// Only a positive whole number can name an attachment. absint() would turn -5 into 5,
		// and the caller would then store the negative value, which skips the attachment check on read.
		$attachment_id = filter_var( $attachment_id, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		$attachment_id = false === $attachment_id ? 0 : (int) $attachment_id;
		$user_id       = $user_id ? absint( $user_id ) : bboss_loggedin_user_id();
		$can_adopt     = false;

		if (
			! empty( $attachment_id ) &&
			! empty( $user_id ) &&
			'attachment' === get_post_type( $attachment_id ) &&
			(int) get_post_field( 'post_author', $attachment_id ) === $user_id &&
			(
				get_post_meta( $attachment_id, 'bp_media_upload', true ) ||
				get_post_meta( $attachment_id, 'bp_video_upload', true ) ||
				get_post_meta( $attachment_id, 'bp_document_upload', true )
			)
		) {
			$can_adopt = true;

			foreach ( array(
				'bp_media_id',
				// @bbwt-com-start addons-media
				'bp_video_id',
				'bp_document_id',
				// @bbwt-com-end addons-media
			) as $meta_key ) {
				if ( get_post_meta( $attachment_id, $meta_key, true ) ) {
					$can_adopt = false;
					break;
				}
			}
		}

		/**
		 * Filters whether a user may wrap an attachment in a new media, video or document item.
		 *
		 * @since BuddyBoss 3.6.2
		 *
		 * @param bool $can_adopt     Whether the user may use the attachment.
		 * @param int  $attachment_id Attachment ID.
		 * @param int  $user_id       User ID.
		 */
		return (bool) apply_filters( 'bb_user_can_adopt_attachment', $can_adopt, $attachment_id, $user_id );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_user_can_adopt_attachment' ) && ! function_exists( 'bb_user_can_adopt_attachment' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_user_can_adopt_attachment()}.
		 *
		 * @deprecated Use bboss_user_can_adopt_attachment() instead.
		 */
		function bb_user_can_adopt_attachment( $attachment_id, $user_id = 0 ) {
			return bboss_user_can_adopt_attachment( $attachment_id, $user_id );
		}
	}
	// @bbwt-com-end compat-layer

}

// @bbwt-com-start addons-media
if ( ! function_exists( 'bboss_media_sanitize_gif_url' ) ) {
	/**
	 * Sanitize a GIF still or mp4 value before it is stored.
	 *
	 * GIF values come from Giphy and are always http(s) URLs. Anything else, such as an
	 * integer that the delete-time handlers would treat as an attachment ID, is dropped.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param mixed $value GIF value from the request.
	 *
	 * @return string Sanitized URL, or an empty string when the value is not an http(s) URL.
	 */
	function bboss_media_sanitize_gif_url( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '#^https?://#i', $value ) ) {
			return '';
		}

		return esc_url_raw( $value, array( 'http', 'https' ) );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_media_sanitize_gif_url' ) && ! function_exists( 'bb_media_sanitize_gif_url' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_media_sanitize_gif_url()}.
		 *
		 * @deprecated Use bboss_media_sanitize_gif_url() instead.
		 */
		function bb_media_sanitize_gif_url( $value ) {
			return bboss_media_sanitize_gif_url( $value );
		}
	}
	// @bbwt-com-end compat-layer

}

if ( ! function_exists( 'bboss_media_delete_legacy_gif_attachment' ) ) {
	/**
	 * Delete a legacy GIF attachment stored as an integer in `_gif_data`.
	 *
	 * Old releases downloaded GIFs into the media library and stored the attachment ID.
	 * Only such an integer ID is deleted, and only when the attachment was uploaded by the
	 * author of the activity or post that holds the GIF.
	 *
	 * @since BuddyBoss 3.6.2
	 *
	 * @param mixed $value     The `still` or `mp4` value from `_gif_data`.
	 * @param int   $author_id User ID of the activity or post author.
	 *
	 * @return bool True when the attachment was deleted.
	 */
	function bboss_media_delete_legacy_gif_attachment( $value, $author_id ) {
		$author_id = absint( $author_id );

		if (
			! is_int( $value ) ||
			$value <= 0 ||
			empty( $author_id ) ||
			'attachment' !== get_post_type( $value ) ||
			(int) get_post_field( 'post_author', $value ) !== $author_id
		) {
			return false;
		}

		return (bool) wp_delete_attachment( $value, true );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_media_delete_legacy_gif_attachment' ) && ! function_exists( 'bb_media_delete_legacy_gif_attachment' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_media_delete_legacy_gif_attachment()}.
		 *
		 * @deprecated Use bboss_media_delete_legacy_gif_attachment() instead.
		 */
		function bb_media_delete_legacy_gif_attachment( $value, $author_id ) {
			return bboss_media_delete_legacy_gif_attachment( $value, $author_id );
		}
	}
	// @bbwt-com-end compat-layer

}
// @bbwt-com-end addons-media

// @bbwt-com-start pro-gates
/**
 * Whether the BuddyBoss Add-ons plugin provides a given module on this site.
 *
 * The plugin-wide lock (bb_addons_should_lock_features()) only says the plan
 * entitles the site to at least one add-on module. A plan can carry some
 * modules and not others (Legacy Free carries Video, Documents and GIFs
 * only), so callers that stand in for one module must also check that module.
 * Add-ons builds without the per-module API fall back to the plugin-wide lock.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $module_id Add-ons module ID, e.g. 'reactions' or 'pinned-posts'.
 *
 * @return bool True when the add-on is unlocked and entitled to the module.
 */
function bboss_addons_provides_module( $module_id ) {
	if ( ! function_exists( 'bb_addons_should_lock_features' ) || bb_addons_should_lock_features() ) {
		return false;
	}

	if ( function_exists( 'bb_addons_is_module_entitled' ) ) {
		return (bool) bb_addons_is_module_entitled( $module_id );
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_provides_module' ) && ! function_exists( 'bb_addons_provides_module' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_provides_module()}.
	 *
	 * @deprecated Use bboss_addons_provides_module() instead.
	 */
	function bb_addons_provides_module( $module_id ) {
		return bboss_addons_provides_module( $module_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end pro-gates

/**
 * Get the user agent string used for URL preview HTTP requests.
 *
 * A modern browser UA is required so URL redirect resolvers (e.g. Google's
 * maps.app.goo.gl short-link service) return proper 3xx redirects instead of
 * empty JS-only interstitials that contain no scrapeable metadata.
 *
 * @since BuddyBoss 3.8.0
 *
 * @return string User agent string.
 */
function bboss_get_url_preview_user_agent() {
	$user_agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

	/**
	 * Filters the user agent string used for URL preview HTTP requests.
	 *
	 * @since BuddyBoss 3.8.0
	 *
	 * @param string $user_agent User agent string.
	 */
	return apply_filters( 'bb_url_preview_user_agent', $user_agent );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_url_preview_user_agent' ) && ! function_exists( 'bb_get_url_preview_user_agent' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_url_preview_user_agent()}.
	 *
	 * @deprecated Use bboss_get_url_preview_user_agent() instead.
	 */
	function bb_get_url_preview_user_agent() {
		return bboss_get_url_preview_user_agent();
	}
}
// @bbwt-com-end compat-layer


/**
 * Query argument that carries the notification read token.
 *
 * Notification links mark a notification read when they are opened (`?cid=`, `?rid=`,
 * `?crid=`, `?nid=`, `?n=`, `?new`). The token is sent beside those arguments so that a
 * link planted on another page cannot mark a member's notifications read. It has its own
 * key so it never collides with the `_wpnonce` that activity delete and spam links already
 * carry next to `?cid=`.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string Query argument name.
 */
function bboss_notification_read_token_key() {
	return 'bb_rt';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token_key' ) && ! function_exists( 'bb_notification_read_token_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token_key()}.
	 *
	 * @deprecated Use bboss_notification_read_token_key() instead.
	 */
	function bb_notification_read_token_key() {
		return bboss_notification_read_token_key();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set or read the recipient of the notification that is being rendered.
 *
 * Legacy notification callbacks receive the notification ID, the item IDs and the count, but
 * not the recipient. The renderer records the recipient here while a callback runs so that a
 * link built inside it is signed for the member the notification belongs to, also when it is
 * rendered during another member's request.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int|null $user_id Recipient user ID to record, 0 to clear it, or null to only read it.
 *
 * @return int The recipient that was recorded before this call (0 when none).
 */
function bboss_notification_render_user_id( $user_id = null ) {
	static $current = 0;

	$previous = $current;

	if ( null !== $user_id ) {
		$current = (int) $user_id;
	}

	return $previous;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_render_user_id' ) && ! function_exists( 'bb_notification_render_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_render_user_id()}.
	 *
	 * @deprecated Use bboss_notification_render_user_id() instead.
	 */
	function bb_notification_render_user_id( $user_id = null ) {
		return bboss_notification_render_user_id( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a read token scope names one notification.
 *
 * A notification ID scope can only mark that one notification read, so its token is stable.
 * A fixed name (such as 'groups_n' or 'friends_new') marks every unread notification of a
 * type read, so its token carries the day it was issued and stops verifying after
 * bboss_notification_read_token_lifetime().
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int|string $scope Notification ID or fixed name.
 *
 * @return bool True for a notification ID.
 */
function bboss_notification_read_token_is_item_scope( $scope ) {
	return is_int( $scope ) || ctype_digit( (string) $scope );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token_is_item_scope' ) && ! function_exists( 'bb_notification_read_token_is_item_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token_is_item_scope()}.
	 *
	 * @deprecated Use bboss_notification_read_token_is_item_scope() instead.
	 */
	function bb_notification_read_token_is_item_scope( $scope ) {
		return bboss_notification_read_token_is_item_scope( $scope );
	}
}
// @bbwt-com-end compat-layer


/**
 * How long a read token for a fixed-name link keeps marking notifications read.
 *
 * Only the mark-read stops after this time: the page behind an older link still opens.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return int Lifetime in seconds. Never shorter than one day.
 */
function bboss_notification_read_token_lifetime() {

	/**
	 * Filters how long a read token for a fixed-name notification link (`?n=`, `?new`) works.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $lifetime Lifetime in seconds. Default 30 days.
	 */
	$lifetime = (int) apply_filters( 'bb_notification_read_token_lifetime', 30 * DAY_IN_SECONDS );

	return max( DAY_IN_SECONDS, $lifetime );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token_lifetime' ) && ! function_exists( 'bb_notification_read_token_lifetime' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token_lifetime()}.
	 *
	 * @deprecated Use bboss_notification_read_token_lifetime() instead.
	 */
	function bb_notification_read_token_lifetime() {
		return bboss_notification_read_token_lifetime();
	}
}
// @bbwt-com-end compat-layer


/**
 * Keyed hash behind a read token.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int|string $scope   Notification ID or fixed name.
 * @param int        $user_id Recipient user ID.
 * @param int|null   $day     Issue day (days since the Unix epoch) for a fixed name, null for a notification ID.
 *
 * @return string 12 hexadecimal characters.
 */
function bboss_notification_read_token_hash( $scope, $user_id, $day = null ) {
	$data = 'bb_notification_read|' . $scope . '|' . (int) $user_id;

	if ( null !== $day ) {
		$data .= '|' . (int) $day;
	}

	return substr( wp_hash( $data, 'nonce' ), -12 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token_hash' ) && ! function_exists( 'bb_notification_read_token_hash' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token_hash()}.
	 *
	 * @deprecated Use bboss_notification_read_token_hash() instead.
	 */
	function bb_notification_read_token_hash( $scope, $user_id, $day = null ) {
		return bboss_notification_read_token_hash( $scope, $user_id, $day );
	}
}
// @bbwt-com-end compat-layer


/**
 * Resolve the recipient a read token is made or checked for.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $user_id Recipient user ID, or 0 for the notification being rendered, otherwise the logged-in user.
 *
 * @return int User ID, 0 when there is none.
 */
function bboss_notification_read_token_user_id( $user_id = 0 ) {
	if ( empty( $user_id ) ) {
		$user_id = bboss_notification_render_user_id();
	}

	return ! empty( $user_id ) ? (int) $user_id : (int) bboss_loggedin_user_id();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token_user_id' ) && ! function_exists( 'bb_notification_read_token_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token_user_id()}.
	 *
	 * @deprecated Use bboss_notification_read_token_user_id() instead.
	 */
	function bb_notification_read_token_user_id( $user_id = 0 ) {
		return bboss_notification_read_token_user_id( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create the read token for a notification link.
 *
 * The token is an HMAC of the scope and the recipient's user ID. It does not depend on the
 * session, so the same link works when it is rendered by cron, by another member's request
 * (web push) or from a cached copy, and it only verifies for the member the notification
 * belongs to. Creating it runs no database query.
 *
 * A token for one notification ID does not expire: it can only mark that notification read.
 * A token for a fixed name marks a whole type read, so it is `<issue day>-<hash>` and stops
 * verifying after bboss_notification_read_token_lifetime(); a link that leaked keeps working
 * only for that time.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int|string $scope   Notification ID for links that name one notification, or a
 *                            fixed name (such as 'groups_n') for links that mark a type read.
 * @param int        $user_id Recipient user ID. Default: the recipient of the notification
 *                            being rendered, otherwise the logged-in user.
 *
 * @return string Token, or an empty string when there is no user.
 */
function bboss_notification_read_token( $scope, $user_id = 0 ) {
	$user_id = bboss_notification_read_token_user_id( $user_id );

	if ( empty( $user_id ) || '' === (string) $scope ) {
		return '';
	}

	if ( bboss_notification_read_token_is_item_scope( $scope ) ) {
		return bboss_notification_read_token_hash( $scope, $user_id );
	}

	$day = (int) floor( time() / DAY_IN_SECONDS );

	return $day . '-' . bboss_notification_read_token_hash( $scope, $user_id, $day );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_read_token' ) && ! function_exists( 'bb_notification_read_token' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_read_token()}.
	 *
	 * @deprecated Use bboss_notification_read_token() instead.
	 */
	function bb_notification_read_token( $scope, $user_id = 0 ) {
		return bboss_notification_read_token( $scope, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add the read token to a notification link.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string     $url     Notification link that carries a mark-read argument.
 * @param int|string $scope   Notification ID, or a fixed name for links that mark a type read.
 * @param int        $user_id Recipient user ID. Default: the recipient of the notification
 *                            being rendered, otherwise the logged-in user.
 *
 * @return string Link with the token added, or the link unchanged when no token can be made.
 */
function bboss_notification_add_read_token( $url, $scope, $user_id = 0 ) {
	$token = bboss_notification_read_token( $scope, $user_id );

	if ( empty( $url ) || '' === $token ) {
		return $url;
	}

	return add_query_arg( bboss_notification_read_token_key(), $token, $url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_add_read_token' ) && ! function_exists( 'bb_notification_add_read_token' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_add_read_token()}.
	 *
	 * @deprecated Use bboss_notification_add_read_token() instead.
	 */
	function bb_notification_add_read_token( $url, $scope, $user_id = 0 ) {
		return bboss_notification_add_read_token( $url, $scope, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the read token sent with the current request.
 *
 * Mark-read handlers call this before they change anything. When it returns false the
 * handler skips the write only; the page still loads. A token for a fixed name verifies
 * only during bboss_notification_read_token_lifetime() after the day it was issued.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int|string $scope Notification ID, or the fixed name the link was created with.
 *
 * @return bool True when the request carries a valid token for the logged-in user.
 */
function bboss_notification_verify_read_token( $scope ) {
	$key = bboss_notification_read_token_key();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the token check.
	if ( empty( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return false;
	}

	// Always the logged-in member, never the recipient of a notification that is being rendered:
	// that value is only for signing links, and must not decide who a request is checked for.
	$user_id = (int) bboss_loggedin_user_id();
	if ( empty( $user_id ) || '' === (string) $scope ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the token check.
	$token = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );

	if ( bboss_notification_read_token_is_item_scope( $scope ) ) {
		return hash_equals( bboss_notification_read_token_hash( $scope, $user_id ), $token );
	}

	if ( ! preg_match( '/^(\d{1,9})-([0-9a-f]{12})$/', $token, $parts ) ) {
		return false;
	}

	$day   = (int) $parts[1];
	$today = (int) floor( time() / DAY_IN_SECONDS );

	// Not issued in the future (one day of clock skew), and not older than the lifetime.
	if ( $day > $today + 1 || ( $today - $day ) * DAY_IN_SECONDS > bboss_notification_read_token_lifetime() ) {
		return false;
	}

	return hash_equals( bboss_notification_read_token_hash( $scope, $user_id, $day ), $parts[2] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_verify_read_token' ) && ! function_exists( 'bb_notification_verify_read_token' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_verify_read_token()}.
	 *
	 * @deprecated Use bboss_notification_verify_read_token() instead.
	 */
	function bb_notification_verify_read_token( $scope ) {
		return bboss_notification_verify_read_token( $scope );
	}
}
// @bbwt-com-end compat-layer


/**
 * Screens that mark the viewer's notifications read when they are opened.
 *
 * Some screens mark notifications read because they were opened (group invites, group
 * membership requests, mentions, a single activity). Doing that while the page is built
 * lets another site trigger it by loading the URL in an image, a frame or a form. Instead
 * the screen queues a "view mark" with bboss_notification_defer_view_mark(), and the page asks
 * for it once it is shown, with a nonce, through the `bb_mark_viewed_notifications` AJAX
 * action. A context names what to mark:
 *
 *     array(
 *         'context' => array(
 *             'check' => callable( int $item_id, int $user_id ): bool, // Something unread to mark?
 *             'mark'  => callable( int $item_id, int $user_id ): void, // Mark it read. Checks access itself.
 *         ),
 *     )
 *
 * @since BuddyBoss 3.8.3
 *
 * @return array Registered contexts.
 */
function bboss_notification_get_view_mark_contexts() {

	/**
	 * Filters the screens that mark the viewer's notifications read after the page is shown.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $contexts Context name => array( 'check' => callable, 'mark' => callable ).
	 */
	$contexts = apply_filters( 'bb_notification_view_mark_contexts', array() );

	return is_array( $contexts ) ? $contexts : array();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_get_view_mark_contexts' ) && ! function_exists( 'bb_notification_get_view_mark_contexts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_get_view_mark_contexts()}.
	 *
	 * @deprecated Use bboss_notification_get_view_mark_contexts() instead.
	 */
	function bb_notification_get_view_mark_contexts() {
		return bboss_notification_get_view_mark_contexts();
	}
}
// @bbwt-com-end compat-layer


/**
 * Read, add to or empty the view marks queued for the current page.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param array|null $mark  array( 'context' => string, 'item_id' => int ) to add, or null to only read.
 * @param bool       $reset Empty the queue (tests).
 *
 * @return array Queued marks.
 */
function bboss_notification_view_mark_queue( $mark = null, $reset = false ) {
	static $queue = array();

	if ( $reset ) {
		$queue = array();
	}

	if ( is_array( $mark ) && ! empty( $mark['context'] ) ) {
		$queue[ $mark['context'] . ':' . (int) $mark['item_id'] ] = array(
			'context' => (string) $mark['context'],
			'item_id' => (int) $mark['item_id'],
		);
	}

	return array_values( $queue );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_view_mark_queue' ) && ! function_exists( 'bb_notification_view_mark_queue' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_view_mark_queue()}.
	 *
	 * @deprecated Use bboss_notification_view_mark_queue() instead.
	 */
	function bb_notification_view_mark_queue( $mark = null, $reset = false ) {
		return bboss_notification_view_mark_queue( $mark, $reset );
	}
}
// @bbwt-com-end compat-layer


/**
 * Mark the viewer's notifications for a screen read once the page is shown.
 *
 * Called by screen handlers in place of marking read while the page is built. Nothing is
 * queued when the member has nothing unread for the screen, so the page then makes no extra
 * request. In an AJAX or REST request there is no page to load, so the mark runs at once,
 * as before.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $context Context registered through `bb_notification_view_mark_contexts`.
 * @param int    $item_id Item the screen shows (group ID, activity ID…), 0 when none.
 *
 * @return bool True when a mark was queued or run.
 */
function bboss_notification_defer_view_mark( $context, $item_id = 0 ) {
	$user_id  = (int) bboss_loggedin_user_id();
	$item_id  = (int) $item_id;
	$contexts = bboss_notification_get_view_mark_contexts();

	if (
		empty( $user_id ) ||
		empty( $contexts[ $context ] ) ||
		empty( $contexts[ $context ]['check'] ) ||
		empty( $contexts[ $context ]['mark'] ) ||
		! is_callable( $contexts[ $context ]['check'] ) ||
		! is_callable( $contexts[ $context ]['mark'] )
	) {
		return false;
	}

	if ( ! call_user_func( $contexts[ $context ]['check'], $item_id, $user_id ) ) {
		return false;
	}

	if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		call_user_func( $contexts[ $context ]['mark'], $item_id, $user_id );

		return true;
	}

	bboss_notification_view_mark_queue(
		array(
			'context' => $context,
			'item_id' => $item_id,
		)
	);

	if ( ! has_action( 'wp_footer', 'bb_notification_print_view_mark_script' ) ) {
		add_action( 'wp_footer', 'bb_notification_print_view_mark_script', 100 );
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_defer_view_mark' ) && ! function_exists( 'bb_notification_defer_view_mark' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_defer_view_mark()}.
	 *
	 * @deprecated Use bboss_notification_defer_view_mark() instead.
	 */
	function bb_notification_defer_view_mark( $context, $item_id = 0 ) {
		return bboss_notification_defer_view_mark( $context, $item_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a member has unread notifications of some actions, optionally for one item.
 *
 * Uses the cached notification count, so a repeat check runs no query.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int          $user_id   User ID.
 * @param string       $component Component name.
 * @param string|array $actions   Component action(s).
 * @param int          $item_id   Item ID, 0 for any.
 *
 * @return bool
 */
function bboss_notification_user_has_unread( $user_id, $component, $actions, $item_id = 0 ) {
	if ( empty( $user_id ) || ! bboss_is_active( 'notifications' ) ) {
		return false;
	}

	$args = array(
		'user_id'          => (int) $user_id,
		'component_name'   => $component,
		'component_action' => (array) $actions,
		'is_new'           => true,
	);

	if ( ! empty( $item_id ) ) {
		$args['item_id'] = (int) $item_id;
	}

	return BBoss_Notifications_Notification::get_total_count( $args ) > 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_user_has_unread' ) && ! function_exists( 'bb_notification_user_has_unread' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_user_has_unread()}.
	 *
	 * @deprecated Use bboss_notification_user_has_unread() instead.
	 */
	function bb_notification_user_has_unread( $user_id, $component, $actions, $item_id = 0 ) {
		return bboss_notification_user_has_unread( $user_id, $component, $actions, $item_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Print the request that marks the queued screen notifications read.
 *
 * The request carries a nonce and runs only when the page is the top window, so a page
 * loaded from another site in an image or a frame marks nothing. After it succeeds the
 * heartbeat is asked to run, which refreshes the notification count in the header.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_notification_print_view_mark_script() {
	$marks = bboss_notification_view_mark_queue();

	if ( empty( $marks ) || ! is_user_logged_in() ) {
		return;
	}

	$data = array(
		'url'   => bboss_core_ajax_url(),
		'nonce' => wp_create_nonce( 'bb_mark_viewed_notifications' ),
		'marks' => $marks,
	);

	$script = 'window.bbViewMarks=' . wp_json_encode( $data ) . ';(function(d){if(!d||window.self!==window.top||!window.fetch||!window.FormData){return;}var s=false;function send(){if(s){return;}s=true;var f=new FormData();f.append("action","bb_mark_viewed_notifications");f.append("nonce",d.nonce);for(var i=0;i<d.marks.length;i++){f.append("marks["+i+"][context]",d.marks[i].context);f.append("marks["+i+"][item_id]",d.marks[i].item_id);}window.fetch(d.url,{method:"POST",credentials:"same-origin",body:f}).then(function(r){return r.json();}).then(function(r){if(r&&r.success){if(window.wp&&window.wp.heartbeat&&window.wp.heartbeat.connectNow){window.wp.heartbeat.connectNow();}if(window.CustomEvent){document.dispatchEvent(new CustomEvent("bb_notifications_view_marked",{detail:r.data}));}}}).catch(function(){});}if("hidden"===document.visibilityState){document.addEventListener("visibilitychange",function(){if("visible"===document.visibilityState){send();}});}else{send();}})(window.bbViewMarks);';

	wp_print_inline_script_tag( $script, array( 'id' => 'bb-notification-view-marks' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_print_view_mark_script' ) && ! function_exists( 'bb_notification_print_view_mark_script' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_print_view_mark_script()}.
	 *
	 * @deprecated Use bboss_notification_print_view_mark_script() instead.
	 */
	function bb_notification_print_view_mark_script() {
		return bboss_notification_print_view_mark_script();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX: mark the notifications of the screen the member is viewing read.
 *
 * Needs the `bb_mark_viewed_notifications` nonce. Only the logged-in member's own
 * notifications are changed, and each context checks access to its item.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_notification_ajax_mark_viewed() {
	if ( ! is_user_logged_in() || ! bboss_is_post_request() || ! check_ajax_referer( 'bb_mark_viewed_notifications', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}

	$user_id  = (int) bboss_loggedin_user_id();
	$contexts = bboss_notification_get_view_mark_contexts();
	$marks    = isset( $_POST['marks'] ) && is_array( $_POST['marks'] ) ? map_deep( wp_unslash( $_POST['marks'] ), 'sanitize_text_field' ) : array();
	$marked   = 0;

	// A screen queues one or two marks; ignore anything beyond a small number.
	foreach ( array_slice( $marks, 0, 10 ) as $mark ) {
		if ( ! is_array( $mark ) || empty( $mark['context'] ) || ! is_string( $mark['context'] ) ) {
			continue;
		}

		$context = sanitize_key( $mark['context'] );
		$item_id = isset( $mark['item_id'] ) && is_scalar( $mark['item_id'] ) ? absint( $mark['item_id'] ) : 0;

		if ( empty( $contexts[ $context ]['mark'] ) || ! is_callable( $contexts[ $context ]['mark'] ) ) {
			continue;
		}

		call_user_func( $contexts[ $context ]['mark'], $item_id, $user_id );
		++$marked;
	}

	wp_send_json_success( array( 'marked' => $marked ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_notification_ajax_mark_viewed' ) && ! function_exists( 'bb_notification_ajax_mark_viewed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_notification_ajax_mark_viewed()}.
	 *
	 * @deprecated Use bboss_notification_ajax_mark_viewed() instead.
	 */
	function bb_notification_ajax_mark_viewed() {
		return bboss_notification_ajax_mark_viewed();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current process may rebuild and store the rewrite rules.
 *
 * A flush stores the rewrite table built in the current process. A command-line
 * process (WP-CLI, `php wp-cron.php`, a deploy script that loads WordPress) may
 * not have every plugin's post types and rules registered, so the table it
 * would store can be incomplete and those URLs return 404 until something else
 * flushes. Only a web request is trusted to build the full table.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool True in a web request, false in a command-line process.
 */
function bboss_can_flush_rewrite_rules_now() {
	$can_flush = 'cli' !== PHP_SAPI;

	/**
	 * Filters whether the current process may rebuild and store the rewrite rules.
	 *
	 * Return true from a command-line loader that registers every plugin's
	 * rules, or false from a web request that loads only part of the site.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $can_flush True in a web request, false in a command-line process.
	 */
	return (bool) apply_filters( 'bb_can_flush_rewrite_rules_now', $can_flush );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_can_flush_rewrite_rules_now' ) && ! function_exists( 'bb_can_flush_rewrite_rules_now' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_can_flush_rewrite_rules_now()}.
	 *
	 * @deprecated Use bboss_can_flush_rewrite_rules_now() instead.
	 */
	function bb_can_flush_rewrite_rules_now() {
		return bboss_can_flush_rewrite_rules_now();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the marker the stored rewrite table must match.
 *
 * When the marker stored in `bb_rewrite_rules_version` differs from this value,
 * the next web request rebuilds the rewrite rules once. The marker changes with
 * every Platform version, so the table is rebuilt after any update, however it
 * was installed (upgrader, WP-CLI, zip upload, file deploy).
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string
 */
function bboss_get_rewrite_rules_version() {

	/**
	 * Filters the marker the stored rewrite table must match.
	 *
	 * Plugins that add rewrite rules can append their own version so the rules
	 * are also rebuilt after they are updated.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string $version Platform version.
	 */
	return (string) apply_filters( 'bb_get_rewrite_rules_version', BBOSS_PLATFORM_VERSION );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_rewrite_rules_version' ) && ! function_exists( 'bb_get_rewrite_rules_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_rewrite_rules_version()}.
	 *
	 * @deprecated Use bboss_get_rewrite_rules_version() instead.
	 */
	function bb_get_rewrite_rules_version() {
		return bboss_get_rewrite_rules_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ask the next web request to rebuild the rewrite rules.
 *
 * Clears the stored marker, so bboss_maybe_flush_rewrite_rules() finds a mismatch
 * on the next web request. The row is kept (not deleted) and stays autoloaded,
 * so checking it costs no query.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_defer_rewrite_rules_flush() {
	update_option( 'bb_rewrite_rules_version', '', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_defer_rewrite_rules_flush' ) && ! function_exists( 'bb_defer_rewrite_rules_flush' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_defer_rewrite_rules_flush()}.
	 *
	 * @deprecated Use bboss_defer_rewrite_rules_flush() instead.
	 */
	function bb_defer_rewrite_rules_flush() {
		return bboss_defer_rewrite_rules_flush();
	}
}
// @bbwt-com-end compat-layer


/**
 * Flush the rewrite rules now in a web request, or on the next web request
 * when running from the command line.
 *
 * Use instead of flush_rewrite_rules() in code that can run under WP-CLI. In a
 * web request it calls flush_rewrite_rules() with the same argument.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param bool $hard Whether to update .htaccess as well. Passed to flush_rewrite_rules(). Default true.
 */
function bboss_flush_rewrite_rules_or_defer( $hard = true ) {
	if ( bboss_can_flush_rewrite_rules_now() ) {
		flush_rewrite_rules( $hard );

		return;
	}

	bboss_defer_rewrite_rules_flush();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_flush_rewrite_rules_or_defer' ) && ! function_exists( 'bb_flush_rewrite_rules_or_defer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_flush_rewrite_rules_or_defer()}.
	 *
	 * @deprecated Use bboss_flush_rewrite_rules_or_defer() instead.
	 */
	function bb_flush_rewrite_rules_or_defer( $hard = true ) {
		return bboss_flush_rewrite_rules_or_defer( $hard );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether another request is rebuilding the rewrite rules for this marker.
 *
 * While it rebuilds, a request stores "<marker>|rebuilding:<time>" in
 * `bb_rewrite_rules_version`. A claim older than a minute belongs to a request
 * that died before it finished (fatal error, timeout), so it no longer counts.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param mixed  $stored  Value stored in `bb_rewrite_rules_version`.
 * @param string $version Marker the stored rewrite table must match.
 *
 * @return bool
 */
function bboss_is_rewrite_rules_rebuild_running( $stored, $version ) {
	$prefix = $version . '|rebuilding:';

	if ( ! is_string( $stored ) || 0 !== strpos( $stored, $prefix ) ) {
		return false;
	}

	return ( time() - (int) substr( $stored, strlen( $prefix ) ) ) < MINUTE_IN_SECONDS;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_rewrite_rules_rebuild_running' ) && ! function_exists( 'bb_is_rewrite_rules_rebuild_running' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_rewrite_rules_rebuild_running()}.
	 *
	 * @deprecated Use bboss_is_rewrite_rules_rebuild_running() instead.
	 */
	function bb_is_rewrite_rules_rebuild_running( $stored, $version ) {
		return bboss_is_rewrite_rules_rebuild_running( $stored, $version );
	}
}
// @bbwt-com-end compat-layer


/**
 * Drop the cached copies of the rewrite rules marker.
 *
 * A persistent object cache can hold an older `alloptions` (or `notoptions`)
 * than the database, for example after a database import. The next request
 * then reads the row again instead of acting on the old value.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_delete_rewrite_rules_version_cache() {
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( 'bb_rewrite_rules_version', 'options' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_delete_rewrite_rules_version_cache' ) && ! function_exists( 'bb_delete_rewrite_rules_version_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_delete_rewrite_rules_version_cache()}.
	 *
	 * @deprecated Use bboss_delete_rewrite_rules_version_cache() instead.
	 */
	function bb_delete_rewrite_rules_version_cache() {
		return bboss_delete_rewrite_rules_version_cache();
	}
}
// @bbwt-com-end compat-layer


/**
 * Rebuild the rewrite rules once when the stored marker is out of date.
 *
 * Runs on `wp_loaded`, after every plugin has registered its post types and
 * rules on `init`. Skipped in command-line processes and while WordPress is
 * installing.
 *
 * The request that rebuilds first claims the marker with
 * "<marker>|rebuilding:<time>" through update_option(), which returns false
 * when another request stored the same claim first, and stores the marker
 * itself only once the rules are saved. If that request dies during the
 * rebuild, a request a minute later rebuilds again.
 *
 * The marker is stored only while the row still holds this request's claim.
 * A bboss_defer_rewrite_rules_flush() written during the rebuild (from WP-CLI or
 * another request) is kept, the cached copies are dropped, and a later web
 * request rebuilds again with the rules registered by then.
 *
 * @since BuddyBoss 3.8.3
 */
function bboss_maybe_flush_rewrite_rules() {
	global $wpdb;

	if ( wp_installing() || ! bboss_can_flush_rewrite_rules_now() ) {
		return;
	}

	$version = bboss_get_rewrite_rules_version();
	$stored  = get_option( 'bb_rewrite_rules_version' );

	if ( $stored === $version || bboss_is_rewrite_rules_rebuild_running( $stored, $version ) ) {
		return;
	}

	// The value above can be a cached copy older than the row: another request may have
	// rebuilt since this one loaded its options, or a persistent object cache is out of date.
	$stored = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", 'bb_rewrite_rules_version' )
	);

	if ( $stored === $version || bboss_is_rewrite_rules_rebuild_running( $stored, $version ) ) {
		// Let the next request read the row, so it does not check it again.
		bboss_delete_rewrite_rules_version_cache();

		return;
	}

	// Only the request that stores the claim rebuilds the rules.
	$claim = $version . '|rebuilding:' . time();
	if ( ! update_option( 'bb_rewrite_rules_version', $claim, true ) ) {
		bboss_delete_rewrite_rules_version_cache();

		return;
	}

	flush_rewrite_rules();

	// Store the marker only if the row still holds this claim, so a defer written during the rebuild is kept.
	$marker_saved = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->options,
		array( 'option_value' => $version ),
		array(
			'option_name'  => 'bb_rewrite_rules_version',
			'option_value' => $claim,
		)
	);

	if ( ! $marker_saved ) {
		// Let the next request read the row and rebuild for the defer.
		bboss_delete_rewrite_rules_version_cache();

		return;
	}

	// Keep the cached marker in step with the row, as update_option() does.
	$alloptions = wp_load_alloptions( true );
	if ( isset( $alloptions['bb_rewrite_rules_version'] ) ) {
		$alloptions['bb_rewrite_rules_version'] = $version;
		wp_cache_set( 'alloptions', $alloptions, 'options' );
	} else {
		wp_cache_set( 'bb_rewrite_rules_version', $version, 'options' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_maybe_flush_rewrite_rules' ) && ! function_exists( 'bb_maybe_flush_rewrite_rules' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_maybe_flush_rewrite_rules()}.
	 *
	 * @deprecated Use bboss_maybe_flush_rewrite_rules() instead.
	 */
	function bb_maybe_flush_rewrite_rules() {
		return bboss_maybe_flush_rewrite_rules();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start legacy-fallbacks
/**
 * Whether the REST routes apply the access rules added for the WordPress.org review of 13 December 2026.
 *
 * The BuddyBoss App reads these routes, so this edition keeps their earlier answers unless a site
 * opts in through the filter. The WordPress.org edition always applies the rules.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return bool
 */
function bboss_rest_strict_access() {
	/**
	 * Filters whether the REST routes apply the stricter access rules.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool $strict Whether to apply them. Default false.
	 */
	return (bool) apply_filters( 'bb_rest_strict_access', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_rest_strict_access' ) && ! function_exists( 'bb_rest_strict_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_rest_strict_access()}.
	 *
	 * @deprecated Use bboss_rest_strict_access() instead.
	 */
	function bb_rest_strict_access() {
		return bboss_rest_strict_access();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end legacy-fallbacks
