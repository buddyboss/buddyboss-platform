<?php
/**
 * BuddyPress Blogs Template Tags.
 *
 * @package BuddyBoss\Blogs\Template
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Output the blogs component slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_blogs_slug() {
	echo esc_attr( bboss_get_blogs_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_slug' ) && ! function_exists( 'bp_blogs_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_slug()}.
	 *
	 * @deprecated Use bboss_blogs_slug() instead.
	 */
	function bp_blogs_slug() {
		return bboss_blogs_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the blogs component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string The 'blogs' slug.
	 */
function bboss_get_blogs_slug() {

	/**
	 * Filters the blogs component slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $slug Slug for the blogs component.
	 */
	return apply_filters( 'bp_get_blogs_slug', bboss()->blogs->slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_slug' ) && ! function_exists( 'bp_get_blogs_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_slug()}.
	 *
	 * @deprecated Use bboss_get_blogs_slug() instead.
	 */
	function bp_get_blogs_slug() {
		return bboss_get_blogs_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the blogs component root slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_blogs_root_slug() {
	echo esc_attr( bboss_get_blogs_root_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_root_slug' ) && ! function_exists( 'bp_blogs_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_root_slug()}.
	 *
	 * @deprecated Use bboss_blogs_root_slug() instead.
	 */
	function bp_blogs_root_slug() {
		return bboss_blogs_root_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the blogs component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string The 'blogs' root slug.
	 */
function bboss_get_blogs_root_slug() {

	/**
	 * Filters the blogs component root slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $root_slug Root slug for the blogs component.
	 */
	return apply_filters( 'bp_get_blogs_root_slug', bboss()->blogs->root_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_root_slug' ) && ! function_exists( 'bp_get_blogs_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_root_slug()}.
	 *
	 * @deprecated Use bboss_get_blogs_root_slug() instead.
	 */
	function bp_get_blogs_root_slug() {
		return bboss_get_blogs_root_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output blog directory permalink.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_blogs_directory_permalink() {
	echo esc_url( bboss_get_blogs_directory_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_directory_permalink' ) && ! function_exists( 'bp_blogs_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_directory_permalink()}.
	 *
	 * @deprecated Use bboss_blogs_directory_permalink() instead.
	 */
	function bp_blogs_directory_permalink() {
		return bboss_blogs_directory_permalink();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return blog directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string The URL of the Blogs directory.
	 */
function bboss_get_blogs_directory_permalink() {

	/**
	 * Filters the blog directory permalink.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Permalink URL for the blog directory.
	 */
	return apply_filters( 'bp_get_blogs_directory_permalink', trailingslashit( bboss_get_root_domain() . '/' . bboss_get_blogs_root_slug() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_directory_permalink' ) && ! function_exists( 'bp_get_blogs_directory_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_directory_permalink()}.
	 *
	 * @deprecated Use bboss_get_blogs_directory_permalink() instead.
	 */
	function bp_get_blogs_directory_permalink() {
		return bboss_get_blogs_directory_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Rewind the blogs and reset blog index.
 */
function bboss_rewind_blogs() {
	global $blogs_template;

	$blogs_template->rewind_blogs();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_rewind_blogs' ) && ! function_exists( 'bp_rewind_blogs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_rewind_blogs()}.
	 *
	 * @deprecated Use bboss_rewind_blogs() instead.
	 */
	function bp_rewind_blogs() {
		return bboss_rewind_blogs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Initialize the blogs loop.
 *
 * Based on the $args passed, bboss_has_blogs() populates the $blogs_template
 * global, enabling the use of BuddyPress templates and template functions to
 * display a list of activity items.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 1.2.0 Added $type, $page, $search_terms parameters
 * @since BuddyPress 1.6.0 Added $page_arg parameter
 * @since BuddyPress 2.0.0 Added $include_blog_ids, $update_meta_cache parameters
 * @since BuddyPress 10.0.0 Added $date_query parameter
 * @since BuddyBoss 2.3.90 Added $date_query parameter
 *
 * @global object $blogs_template {@link BBoss_Blogs_Template}
 *
 * @param array|string $args {
 *     Arguments for limiting the contents of the blogs loop. Most arguments
 *     are in the same format as {@link BBoss_Blogs_Blog::get()}. However, because
 *     the format of the arguments accepted here differs in a number of ways,
 *     and because bboss_has_blogs() determines some default arguments in a
 *     dynamic fashion, we list all accepted arguments here as well.
 *
 *     @type int      $page             Which page of results to fetch. Using page=1 without
 *                                      per_page will result in no pagination. Default: 1.
 *     @type int|bool $per_page         Number of results per page. Default: 20.
 *     @type string   $page_arg         The string used as a query parameter in
 *                                      pagination links. Default: 'bpage'.
 *     @type int|bool $max              Maximum number of results to return.
 *                                      Default: false (unlimited).
 *     @type string   $type             The order in which results should be fetched.
 *                                      'active', 'alphabetical', 'newest', or 'random'.
 *     @type array    $include_blog_ids Array of blog IDs to limit results to.
 *     @type string   $sort             'ASC' or 'DESC'. Default: 'DESC'.
 *     @type string   $search_terms     Limit results by a search term. Default: the value of `$_REQUEST['s']` or
 *                                      `$_REQUEST['sites_search']`, if present.
 *     @type int      $user_id          The ID of the user whose blogs should be retrieved.
 *                                      When viewing a user profile page, 'user_id' defaults to the
 *                                      ID of the displayed user. Otherwise the default is false.
 *     @type array    $date_query       Filter results by site last activity date. See first parameter of
 *                                      {@link WP_Date_Query::__construct()} for syntax. Only applicable if
 *                                      $type is either 'newest' or 'active'.
 * }
 *
 * @return bool Returns true when blogs are found, otherwise false.
 */
function bboss_has_blogs( $args = '' ) {
	global $blogs_template;

	// Check for and use search terms.
	$search_terms_default = false;
	$search_query_arg     = bboss_core_get_component_search_query_arg( 'blogs' );
	if ( ! empty( $_REQUEST[ $search_query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; directory search term.
		$search_terms_default = stripslashes( bboss_sanitize_posted_content( $_REQUEST[ $search_query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- read-only directory search term; unslashed here and escaped with bp_esc_like() and $wpdb->prepare() in BP_Blogs_Blog::get().
	} elseif ( ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; directory search term.
		$search_terms_default = stripslashes( bboss_sanitize_posted_content( $_REQUEST['s'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- read-only directory search term; unslashed here and escaped with bp_esc_like() and $wpdb->prepare() in BP_Blogs_Blog::get().
	}

	// Parse arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'              => 'active',
			'page_arg'          => 'bpage', // See https://buddypress.trac.wordpress.org/ticket/3679.
			'page'              => 1,
			'per_page'          => 20,
			'max'               => false,
			'user_id'           => bboss_displayed_user_id(), // Pass a user_id to limit to only blogs this user is a member of.
			'include_blog_ids'  => false,
			'search_terms'      => $search_terms_default,
			'update_meta_cache' => true,
			'date_query'        => false,
		),
		'has_blogs'
	);

	// Set per_page to maximum if max is enforced.
	if ( ! empty( $r['max'] ) && ( (int) $r['per_page'] > (int) $r['max'] ) ) {
		$r['per_page'] = (int) $r['max'];
	}

	// Get the blogs.
	$blogs_template = new BBoss_Blogs_Template( $r );

	/**
	 * Filters whether or not there are blogs to list.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool              $value          Whether or not there are blogs to list.
	 * @param BBoss_Blogs_Template $blogs_template Current blogs template object.
	 * @param array             $r              Parsed arguments used in blogs template query.
	 */
	return apply_filters( 'bp_has_blogs', $blogs_template->has_blogs(), $blogs_template, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_blogs' ) && ! function_exists( 'bp_has_blogs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_blogs()}.
	 *
	 * @deprecated Use bboss_has_blogs() instead.
	 */
	function bp_has_blogs( $args = '' ) {
		return bboss_has_blogs( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine if there are still blogs left in the loop.
 *
 * @global object $blogs_template {@link BBoss_Blogs_Template}
 *
 * @return bool Returns true when blogs are found.
 */
function bboss_blogs() {
	global $blogs_template;

	return $blogs_template->blogs();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs' ) && ! function_exists( 'bp_blogs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs()}.
	 *
	 * @deprecated Use bboss_blogs() instead.
	 */
	function bp_blogs() {
		return bboss_blogs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the current blog object in the loop.
 *
 * @global object $blogs_template {@link BBoss_Blogs_Template}
 *
 * @return object The current blog within the loop.
 */
function bboss_the_blog() {
	global $blogs_template;

	return $blogs_template->the_blog();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_blog' ) && ! function_exists( 'bp_the_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_blog()}.
	 *
	 * @deprecated Use bboss_the_blog() instead.
	 */
	function bp_the_blog() {
		return bboss_the_blog();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the blogs pagination count.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_blogs_pagination_count() {
	echo esc_html( bboss_get_blogs_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_pagination_count' ) && ! function_exists( 'bp_blogs_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_pagination_count()}.
	 *
	 * @deprecated Use bboss_blogs_pagination_count() instead.
	 */
	function bp_blogs_pagination_count() {
		return bboss_blogs_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the blogs pagination count.
 *
 * @since BuddyPress 2.7.0
 *
 * @global object $blogs_template {@link BBoss_Blogs_Template}
 *
 * @return string
 */
function bboss_get_blogs_pagination_count() {
	global $blogs_template;

	$start_num = intval( ( $blogs_template->pag_page - 1 ) * $blogs_template->pag_num ) + 1;
	$from_num  = bboss_core_number_format( $start_num );
	$to_num    = bboss_core_number_format( ( $start_num + ( $blogs_template->pag_num - 1 ) > $blogs_template->total_blog_count ) ? $blogs_template->total_blog_count : $start_num + ( $blogs_template->pag_num - 1 ) );
	$total     = bboss_core_number_format( $blogs_template->total_blog_count );

	/* translators: 1: number, 2: number, 3: number. */
	$message = sprintf( _n( 'Viewing 1 site', 'Viewing %1$s - %2$s of %3$s sites', $blogs_template->total_blog_count, 'buddyboss' ), $from_num, $to_num, $total ); // phpcs:ignore WordPress.WP.I18n.MissingSingularPlaceholder -- Singular keeps its literal form to preserve existing translations (msgid unchanged); upstream BuddyPress pagination string.

	/**
	 * Filters the "Viewing x-y of z blogs" pagination message.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $message  "Viewing x-y of z blogs" text.
	 * @param string $from_num Total amount for the low value in the range.
	 * @param string $to_num   Total amount for the high value in the range.
	 * @param string $total    Total amount of blogs found.
	 */
	return apply_filters( 'bp_get_blogs_pagination_count', $message, $from_num, $to_num, $total );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_pagination_count' ) && ! function_exists( 'bp_get_blogs_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_pagination_count()}.
	 *
	 * @deprecated Use bboss_get_blogs_pagination_count() instead.
	 */
	function bp_get_blogs_pagination_count() {
		return bboss_get_blogs_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the blogs pagination links.
 */
function bboss_blogs_pagination_links() {
	echo wp_kses_post( bboss_get_blogs_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_pagination_links' ) && ! function_exists( 'bp_blogs_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_pagination_links()}.
	 *
	 * @deprecated Use bboss_blogs_pagination_links() instead.
	 */
	function bp_blogs_pagination_links() {
		return bboss_blogs_pagination_links();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the blogs pagination links.
	 *
	 * @global object $blogs_template {@link BBoss_Blogs_Template}
	 *
	 * @return string HTML pagination links.
	 */
function bboss_get_blogs_pagination_links() {
	global $blogs_template;

	/**
	 * Filters the blogs pagination links.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $pag_links HTML pagination links.
	 */
	return apply_filters( 'bp_get_blogs_pagination_links', $blogs_template->pag_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_pagination_links' ) && ! function_exists( 'bp_get_blogs_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_pagination_links()}.
	 *
	 * @deprecated Use bboss_get_blogs_pagination_links() instead.
	 */
	function bp_get_blogs_pagination_links() {
		return bboss_get_blogs_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a blog's avatar.
 *
 * @see bboss_get_blog_avatar() for description of arguments.
 *
 * @param array|string $args See {@link bboss_get_blog_avatar()}.
 */
function bboss_blog_avatar( $args = '' ) {
	echo wp_kses_post( bboss_get_blog_avatar( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_avatar' ) && ! function_exists( 'bp_blog_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_avatar()}.
	 *
	 * @deprecated Use bboss_blog_avatar() instead.
	 */
	function bp_blog_avatar( $args = '' ) {
		return bboss_blog_avatar( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get a blog's avatar.
	 *
	 * At the moment, blog avatars are simply the user avatars of the blog
	 * admin. Filter 'bp_get_blog_avatar_' . $blog_id to customize.
	 *
	 * @since BuddyPress 2.4.0 Introduced `$title` argument.
	 *
	 * @see bboss_core_fetch_avatar() For a description of arguments and
	 *      return values.
	 *
	 * @param array|string $args  {
	 *     Arguments are listed here with an explanation of their defaults.
	 *     For more information about the arguments, see
	 *     {@link bboss_core_fetch_avatar()}.
	 *     @type string   $alt     Default: 'Profile picture of site author [user name]'.
	 *     @type string   $class   Default: 'avatar'.
	 *     @type string   $type    Default: 'full'.
	 *     @type int|bool $width   Default: false.
	 *     @type int|bool $height  Default: false.
	 *     @type bool     $id      Currently unused.
	 *     @type bool     $no_grav Default: true.
	 * }
	 * @return string User avatar string.
	 */
function bboss_get_blog_avatar( $args = '' ) {
	global $blogs_template;

	// Bail if avatars are turned off
	// @todo Should we maybe still filter this?
	if ( ! bboss()->avatar->show_avatars ) {
		return false;
	}

	// Set default values.
	$author_displayname = '';
	$admin_user_id      = 0;
	$blog_id            = 0;

	if ( ! $blogs_template && isset( $args['admin_user_id'] ) && $args['admin_user_id'] ) {
		$admin_user_id      = (int) $args['admin_user_id'];
		$author_displayname = bboss_core_get_user_displayname( $admin_user_id );
	} else {
		$admin_user_id      = $blogs_template->blog->admin_user_id;
		$author_displayname = bboss_core_get_user_displayname( $blogs_template->blog->admin_user_id );
	}

	if ( ! $blogs_template && isset( $args['blog_id'] ) && $args['blog_id'] ) {
		$blog_id = (int) $args['blog_id'];
	} else {
		$blog_id = bboss_get_blog_id();
	}

	// Parse the arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'    => 'full',
			'width'   => false,
			'height'  => false,
			'class'   => 'avatar',
			'id'      => false,
			/* translators: %s: site author display name. */
			'alt'     => sprintf( __( 'Profile photo of site author %s', 'buddyboss' ), esc_attr( $author_displayname ) ),
			'no_grav' => true,
		)
	);

	// Use site icon if available.
	$avatar = '';
	if ( bboss_is_active( 'blogs', 'site-icon' ) && function_exists( 'has_site_icon' ) ) {
		$site_icon = bboss_blogs_get_blogmeta( $blog_id, "site_icon_url_{$r['type']}" );

		// Never attempted to fetch site icon before; do it now!
		if ( '' === $site_icon ) {
			switch_to_blog( $blog_id );

			// Fetch the other size first.
			if ( 'full' === $r['type'] ) {
				$size      = bboss_core_avatar_thumb_width();
				$save_size = 'thumb';
			} else {
				$size      = bboss_core_avatar_full_width();
				$save_size = 'full';
			}

			$site_icon = get_site_icon_url( $size );
			// Empty site icons get saved as integer 0.
			if ( empty( $site_icon ) ) {
				$site_icon = 0;
			}

			// Sync site icon for other size to blogmeta.
			bboss_blogs_update_blogmeta( $blog_id, "site_icon_url_{$save_size}", $site_icon );

			// Now, fetch the size we want.
			if ( 0 !== $site_icon ) {
				$size      = 'full' === $r['type'] ? bboss_core_avatar_full_width() : bboss_core_avatar_thumb_width();
				$site_icon = get_site_icon_url( $size );
			}

			// Sync site icon to blogmeta.
			bboss_blogs_update_blogmeta( $blog_id, "site_icon_url_{$r['type']}", $site_icon );

			restore_current_blog();
		}

		// We have a site icon.
		if ( ! is_numeric( $site_icon ) ) {
			if ( empty( $r['width'] ) && ! isset( $size ) ) {
				$size = 'full' === $r['type'] ? bboss_core_avatar_full_width() : bboss_core_avatar_thumb_width();
			} else {
				$size = (int) $r['width'];
			}

			$avatar = sprintf(
				'<img src="%1$s" class="%2$s" width="%3$s" height="%3$s" alt="%4$s" />',
				esc_url( $site_icon ),
				esc_attr( "{$r['class']} avatar-{$size}" ),
				esc_attr( $size ),
				/* translators: %s: site name. */
				sprintf( esc_attr__( 'Site icon for %s', 'buddyboss' ), bboss_get_blog_name() )
			);
		}
	}

	// Fallback to user ID avatar.
	if ( '' === $avatar ) {
		$avatar = bboss_core_fetch_avatar(
			array(
				'item_id' => $admin_user_id,
				// 'avatar_dir' => 'blog-avatars',
				// 'object'     => 'blog',
				'type'    => $r['type'],
				'alt'     => $r['alt'],
				'css_id'  => $r['id'],
				'class'   => $r['class'],
				'width'   => $r['width'],
				'height'  => $r['height'],
			)
		);
	}

	/**
	 * In future BuddyPress versions you will be able to set the avatar for a blog.
	 * Right now you can use a filter with the ID of the blog to change it if you wish.
	 * By default it will return the avatar for the primary blog admin.
	 *
	 * This filter is deprecated as of BuddyPress 1.5 and may be removed in a future version.
	 * Use the 'bp_get_blog_avatar' filter instead.
	 */
	$avatar = apply_filters( 'bp_get_blog_avatar_' . $blog_id, $avatar );

	/**
	 * Filters a blog's avatar.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $avatar  Formatted HTML <img> element, or raw avatar
	 *                        URL based on $html arg.
	 * @param int    $blog_id ID of the blog whose avatar is being displayed.
	 * @param array  $r       Array of arguments used when fetching avatar.
	 */
	return apply_filters( 'bp_get_blog_avatar', $avatar, $blog_id, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_avatar' ) && ! function_exists( 'bp_get_blog_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_avatar()}.
	 *
	 * @deprecated Use bboss_get_blog_avatar() instead.
	 */
	function bp_get_blog_avatar( $args = '' ) {
		return bboss_get_blog_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


function bboss_blog_permalink() {
	echo esc_url( bboss_get_blog_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_permalink' ) && ! function_exists( 'bp_blog_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_permalink()}.
	 *
	 * @deprecated Use bboss_blog_permalink() instead.
	 */
	function bp_blog_permalink() {
		return bboss_blog_permalink();
	}
}
// @bbwt-com-end compat-layer

function bboss_get_blog_permalink() {
	global $blogs_template;

	if ( empty( $blogs_template->blog->domain ) ) {
		$permalink = bboss_get_root_domain() . $blogs_template->blog->path;
	} else {
		$protocol = 'http://';
		if ( is_ssl() ) {
			$protocol = 'https://';
		}

		$permalink = $protocol . $blogs_template->blog->domain . $blogs_template->blog->path;
	}

	/**
	 * Filters the blog permalink.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $permalink Permalink URL for the blog.
	 */
	return apply_filters( 'bp_get_blog_permalink', $permalink );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_permalink' ) && ! function_exists( 'bp_get_blog_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_permalink()}.
	 *
	 * @deprecated Use bboss_get_blog_permalink() instead.
	 */
	function bp_get_blog_permalink() {
		return bboss_get_blog_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the name of the current blog in the loop.
 */
function bboss_blog_name() {
	echo esc_html( bboss_get_blog_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_name' ) && ! function_exists( 'bp_blog_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_name()}.
	 *
	 * @deprecated Use bboss_blog_name() instead.
	 */
	function bp_blog_name() {
		return bboss_blog_name();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the name of the current blog in the loop.
	 *
	 * @return string The name of the current blog in the loop.
	 */
function bboss_get_blog_name() {
	global $blogs_template;

	/**
	 * Filters the name of the current blog in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $name Name of the current blog in the loop.
	 */
	return apply_filters( 'bp_get_blog_name', $blogs_template->blog->name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_name' ) && ! function_exists( 'bp_get_blog_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_name()}.
	 *
	 * @deprecated Use bboss_get_blog_name() instead.
	 */
	function bp_get_blog_name() {
		return bboss_get_blog_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the ID of the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_blog_id() {
	echo esc_attr( bboss_get_blog_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_id' ) && ! function_exists( 'bp_blog_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_id()}.
	 *
	 * @deprecated Use bboss_blog_id() instead.
	 */
	function bp_blog_id() {
		return bboss_blog_id();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the ID of the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @return int ID of the current blog in the loop.
	 */
function bboss_get_blog_id() {
	global $blogs_template;

	/**
	 * Filters the ID of the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param int $blog_id ID of the current blog in the loop.
	 */
	return apply_filters( 'bp_get_blog_id', $blogs_template->blog->blog_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_id' ) && ! function_exists( 'bp_get_blog_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_id()}.
	 *
	 * @deprecated Use bboss_get_blog_id() instead.
	 */
	function bp_get_blog_id() {
		return bboss_get_blog_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the description of the current blog in the loop.
 */
function bboss_blog_description() {

	/**
	 * Filters the description of the current blog in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Description of the current blog in the loop.
	 */
	echo esc_html( apply_filters( 'bp_blog_description', bboss_get_blog_description() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_description' ) && ! function_exists( 'bp_blog_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_description()}.
	 *
	 * @deprecated Use bboss_blog_description() instead.
	 */
	function bp_blog_description() {
		return bboss_blog_description();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the description of the current blog in the loop.
	 *
	 * @return string Description of the current blog in the loop.
	 */
function bboss_get_blog_description() {
	global $blogs_template;

	/**
	 * Filters the description of the current blog in the loop.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Description of the current blog in the loop.
	 */
	return apply_filters( 'bp_get_blog_description', $blogs_template->blog->description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_description' ) && ! function_exists( 'bp_get_blog_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_description()}.
	 *
	 * @deprecated Use bboss_get_blog_description() instead.
	 */
	function bp_get_blog_description() {
		return bboss_get_blog_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the row class of the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @param array $classes Array of custom classes.
 */
function bboss_blog_class( $classes = array() ) {
	echo bboss_get_blog_class( $classes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_class' ) && ! function_exists( 'bp_blog_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_class()}.
	 *
	 * @deprecated Use bboss_blog_class() instead.
	 */
	function bp_blog_class( $classes = array() ) {
		return bboss_blog_class( $classes );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the row class of the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @global BBoss_Blogs_Template $blogs_template
	 *
	 * @param array $classes Array of custom classes.
	 * @return string Row class of the site.
	 */
function bboss_get_blog_class( $classes = array() ) {
	global $blogs_template;

	// Add even/odd classes, but only if there's more than 1 group.
	if ( $blogs_template->blog_count > 1 ) {
		$pos_in_loop = (int) $blogs_template->current_blog;
		$classes[]   = ( $pos_in_loop % 2 ) ? 'even' : 'odd';

		// If we've only one site in the loop, don't bother with odd and even.
	} else {
		$classes[] = 'bp-single-blog';
	}

	/**
	 * Filters the row class of the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $classes Array of classes to be applied to row.
	 */
	$classes = apply_filters( 'bp_get_blog_class', $classes );
	$classes = array_merge( $classes, array() );
	$retval  = 'class="' . join( ' ', $classes ) . '"';

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_class' ) && ! function_exists( 'bp_get_blog_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_class()}.
	 *
	 * @deprecated Use bboss_get_blog_class() instead.
	 */
	function bp_get_blog_class( $classes = array() ) {
		return bboss_get_blog_class( $classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the last active date of the current blog in the loop.
 *
 * @param array $args See {@link bboss_get_blog_last_active()}.
 */
function bboss_blog_last_active( $args = array() ) {
	echo esc_html( bboss_get_blog_last_active( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_last_active' ) && ! function_exists( 'bp_blog_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_last_active()}.
	 *
	 * @deprecated Use bboss_blog_last_active() instead.
	 */
	function bp_blog_last_active( $args = array() ) {
		return bboss_blog_last_active( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the last active date of the current blog in the loop.
	 *
	 * @param array $args {
	 *     Array of optional arguments.
	 *     @type bool $active_format If true, formatted "Active 5 minutes ago".
	 *                               If false, formatted "5 minutes ago".
	 *                               Default: true.
	 * }
	 * @return string Last active date.
	 */
function bboss_get_blog_last_active( $args = array() ) {
	global $blogs_template;

	// Parse the activity format.
	$r = bboss_parse_args(
		$args,
		array(
			'active_format' => true,
		)
	);

	// Backwards compatibility for anyone forcing a 'true' active_format.
	if ( true === $r['active_format'] ) {
		/* translators: %s: human-readable time since the site was last active. */
		$r['active_format'] = __( 'active %s', 'buddyboss' );
	}

	// Blog has been posted to at least once.
	if ( isset( $blogs_template->blog->last_activity ) ) {

		// Backwards compatibility for pre 1.5 'ago' strings.
		$last_activity = ! empty( $r['active_format'] )
			? bboss_core_get_last_activity( $blogs_template->blog->last_activity, $r['active_format'] )
			: bboss_core_time_since( $blogs_template->blog->last_activity );

		// Blog has never been posted to.
	} else {
		$last_activity = __( 'Never active', 'buddyboss' );
	}

	/**
	 * Filters the last active date of the current blog in the loop.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $last_activity Last active date.
	 * @param array  $r             Array of parsed args used to determine formatting.
	 */
	return apply_filters( 'bp_blog_last_active', $last_activity, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_last_active' ) && ! function_exists( 'bp_get_blog_last_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_last_active()}.
	 *
	 * @deprecated Use bboss_get_blog_last_active() instead.
	 */
	function bp_get_blog_last_active( $args = array() ) {
		return bboss_get_blog_last_active( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the latest post from the current blog in the loop.
 *
 * @param array $args See {@link bboss_get_blog_latest_post()}.
 */
function bboss_blog_latest_post( $args = array() ) {
	echo wp_kses_post( bboss_get_blog_latest_post( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post' ) && ! function_exists( 'bp_blog_latest_post' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post()}.
	 *
	 * @deprecated Use bboss_blog_latest_post() instead.
	 */
	function bp_blog_latest_post( $args = array() ) {
		return bboss_blog_latest_post( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the latest post from the current blog in the loop.
	 *
	 * @param array $args {
	 *     Array of optional arguments.
	 *     @type bool $latest_format If true, formatted "Latest post: [link to post]".
	 *                               If false, formatted "[link to post]".
	 *                               Default: true.
	 * }
	 * @return string $retval String of the form 'Latest Post: [link to post]'.
	 */
function bboss_get_blog_latest_post( $args = array() ) {
	global $blogs_template;

	$r = bboss_parse_args(
		$args,
		array(
			'latest_format' => true,
		)
	);

	$retval = bboss_get_blog_latest_post_title();

	if ( ! empty( $retval ) ) {
		if ( ! empty( $r['latest_format'] ) ) {

			/**
			 * Filters the title text of the latest post for the current blog in loop.
			 *
			 * @since BuddyPress 1.0.0
			 *
			 * @param string $retval Title of the latest post.
			 */
			/* translators: %s: latest post link. */
			$retval = sprintf( __( 'Latest Post: %s', 'buddyboss' ), '<a href="' . $blogs_template->blog->latest_post->guid . '">' . apply_filters( 'the_title', $retval, $blogs_template->blog->latest_post->ID ) . '</a>' );
		} else {

			/** This filter is documented in bboss-blogs/bboss-blogs-template.php */
			$retval = '<a href="' . $blogs_template->blog->latest_post->guid . '">' . apply_filters( 'the_title', $retval, $blogs_template->blog->latest_post->ID ) . '</a>';
		}
	}

	/**
	 * Filters the HTML markup result for the latest blog post in loop.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param string $retval HTML markup for the latest post.
	 * @param array  $r      Array of parsed arguments.
	 */
	return apply_filters( 'bp_get_blog_latest_post', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_latest_post' ) && ! function_exists( 'bp_get_blog_latest_post' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_latest_post()}.
	 *
	 * @deprecated Use bboss_get_blog_latest_post() instead.
	 */
	function bp_get_blog_latest_post( $args = array() ) {
		return bboss_get_blog_latest_post( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the title of the latest post on the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @see bboss_get_blog_latest_post_title()
 */
function bboss_blog_latest_post_title() {
	echo esc_html( bboss_get_blog_latest_post_title() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post_title' ) && ! function_exists( 'bp_blog_latest_post_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post_title()}.
	 *
	 * @deprecated Use bboss_blog_latest_post_title() instead.
	 */
	function bp_blog_latest_post_title() {
		return bboss_blog_latest_post_title();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the title of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @global BBoss_Blogs_Template
	 *
	 * @return string Post title.
	 */
function bboss_get_blog_latest_post_title() {
	global $blogs_template;

	$retval = '';

	if ( ! empty( $blogs_template->blog->latest_post ) && ! empty( $blogs_template->blog->latest_post->post_title ) ) {
		$retval = $blogs_template->blog->latest_post->post_title;
	}

	/**
	 * Filters the title text of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $retval Title text for the latest post.
	 */
	return apply_filters( 'bp_get_blog_latest_post_title', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_latest_post_title' ) && ! function_exists( 'bp_get_blog_latest_post_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_latest_post_title()}.
	 *
	 * @deprecated Use bboss_get_blog_latest_post_title() instead.
	 */
	function bp_get_blog_latest_post_title() {
		return bboss_get_blog_latest_post_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the permalink of the latest post on the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @see bboss_get_blog_latest_post_title()
 */
function bboss_blog_latest_post_permalink() {
	echo esc_url( bboss_get_blog_latest_post_permalink() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post_permalink' ) && ! function_exists( 'bp_blog_latest_post_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post_permalink()}.
	 *
	 * @deprecated Use bboss_blog_latest_post_permalink() instead.
	 */
	function bp_blog_latest_post_permalink() {
		return bboss_blog_latest_post_permalink();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the permalink of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @global BBoss_Blogs_Template
	 *
	 * @return string URL of the blog's latest post.
	 */
function bboss_get_blog_latest_post_permalink() {
	global $blogs_template;

	$retval = '';

	if ( ! empty( $blogs_template->blog->latest_post ) && ! empty( $blogs_template->blog->latest_post->ID ) ) {
		$retval = add_query_arg( 'p', $blogs_template->blog->latest_post->ID, bboss_get_blog_permalink() );
	}

	/**
	 * Filters the permalink of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $retval Permalink URL of the latest post.
	 */
	return apply_filters( 'bp_get_blog_latest_post_permalink', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_latest_post_permalink' ) && ! function_exists( 'bp_get_blog_latest_post_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_latest_post_permalink()}.
	 *
	 * @deprecated Use bboss_get_blog_latest_post_permalink() instead.
	 */
	function bp_get_blog_latest_post_permalink() {
		return bboss_get_blog_latest_post_permalink();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the content of the latest post on the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_blog_latest_post_content() {
	echo wp_kses_post( bboss_get_blog_latest_post_content() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post_content' ) && ! function_exists( 'bp_blog_latest_post_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post_content()}.
	 *
	 * @deprecated Use bboss_blog_latest_post_content() instead.
	 */
	function bp_blog_latest_post_content() {
		return bboss_blog_latest_post_content();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the content of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @global BBoss_Blogs_Template
	 *
	 * @return string Content of the blog's latest post.
	 */
function bboss_get_blog_latest_post_content() {
	global $blogs_template;

	$retval = '';

	if ( ! empty( $blogs_template->blog->latest_post ) && ! empty( $blogs_template->blog->latest_post->post_content ) ) {
		$retval = $blogs_template->blog->latest_post->post_content;
	}

	/**
	 * Filters the content of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $retval Content of the latest post on the current blog in the loop.
	 */
	return apply_filters( 'bp_get_blog_latest_post_content', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_latest_post_content' ) && ! function_exists( 'bp_get_blog_latest_post_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_latest_post_content()}.
	 *
	 * @deprecated Use bboss_get_blog_latest_post_content() instead.
	 */
	function bp_get_blog_latest_post_content() {
		return bboss_get_blog_latest_post_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the featured image of the latest post on the current blog in the loop.
 *
 * @since BuddyPress 1.7.0
 *
 * @see bboss_get_blog_latest_post_content() For description of parameters.
 *
 * @param string $size See {@link bboss_get_blog_latest_post_featured_image()}.
 */
function bboss_blog_latest_post_featured_image( $size = 'thumbnail' ) {
	echo esc_url( bboss_get_blog_latest_post_featured_image( $size ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post_featured_image' ) && ! function_exists( 'bp_blog_latest_post_featured_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post_featured_image()}.
	 *
	 * @deprecated Use bboss_blog_latest_post_featured_image() instead.
	 */
	function bp_blog_latest_post_featured_image( $size = 'thumbnail' ) {
		return bboss_blog_latest_post_featured_image( $size );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the featured image of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @global BBoss_Blogs_Template
	 *
	 * @param string $size Image version to return. 'thumbnail', 'medium',
	 *                     'large', or 'post-thumbnail'. Default: 'thumbnail'.
	 * @return string URL of the image.
	 */
function bboss_get_blog_latest_post_featured_image( $size = 'thumbnail' ) {
	global $blogs_template;

	$retval = '';

	if ( ! empty( $blogs_template->blog->latest_post ) && ! empty( $blogs_template->blog->latest_post->images[ $size ] ) ) {
		$retval = $blogs_template->blog->latest_post->images[ $size ];
	}

	/**
	 * Filters the featured image of the latest post on the current blog in the loop.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $retval The featured image of the latest post on the current blog in the loop.
	 */
	return apply_filters( 'bp_get_blog_latest_post_featured_image', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_latest_post_featured_image' ) && ! function_exists( 'bp_get_blog_latest_post_featured_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_latest_post_featured_image()}.
	 *
	 * @deprecated Use bboss_get_blog_latest_post_featured_image() instead.
	 */
	function bp_get_blog_latest_post_featured_image( $size = 'thumbnail' ) {
		return bboss_get_blog_latest_post_featured_image( $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the latest blog post have a featured image?
 *
 * @since BuddyPress 1.7.0
 *
 * @param string $thumbnail Image version to return. 'thumbnail', 'medium', 'large',
 *                          or 'post-thumbnail'. Default: 'thumbnail'.
 * @return bool True if the latest blog post from the current blog has a
 *              featured image of the given size.
 */
function bboss_blog_latest_post_has_featured_image( $thumbnail = 'thumbnail' ) {
	$image = bboss_get_blog_latest_post_featured_image( $thumbnail );

	/**
	 * Filters whether or not the latest blog post has a featured image.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param bool   $value     Whether or not the latest blog post has a featured image.
	 * @param string $thumbnail Image version to return.
	 * @param string $image     Returned value from bp_get_blog_latest_post_featured_image.
	 */
	return apply_filters( 'bp_blog_latest_post_has_featured_image', ! empty( $image ), $thumbnail, $image );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_latest_post_has_featured_image' ) && ! function_exists( 'bp_blog_latest_post_has_featured_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_latest_post_has_featured_image()}.
	 *
	 * @deprecated Use bboss_blog_latest_post_has_featured_image() instead.
	 */
	function bp_blog_latest_post_has_featured_image( $thumbnail = 'thumbnail' ) {
		return bboss_blog_latest_post_has_featured_image( $thumbnail );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output hidden fields to help with form submissions in Sites directory.
 *
 * This function detects whether 's', 'letter', or 'blogs_search' requests are
 * currently being made (as in a URL parameter), and creates corresponding
 * hidden fields.
 */
function bboss_blog_hidden_fields() {
	if ( isset( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
	}

	if ( isset( $_REQUEST['letter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
		echo '<input type="hidden" id="selected_letter" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['letter'] ) ) ) . '" name="selected_letter" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
	}

	if ( isset( $_REQUEST['blogs_search'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
		echo '<input type="hidden" id="search_terms" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['blogs_search'] ) ) ) . '" name="search_terms" />'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; value is only echoed back into a hidden field.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_hidden_fields' ) && ! function_exists( 'bp_blog_hidden_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_hidden_fields()}.
	 *
	 * @deprecated Use bboss_blog_hidden_fields() instead.
	 */
	function bp_blog_hidden_fields() {
		return bboss_blog_hidden_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the total number of blogs on the site.
 */
function bboss_total_blog_count() {
	echo esc_html( bboss_get_total_blog_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_blog_count' ) && ! function_exists( 'bp_total_blog_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_blog_count()}.
	 *
	 * @deprecated Use bboss_total_blog_count() instead.
	 */
	function bp_total_blog_count() {
		return bboss_total_blog_count();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the total number of blogs on the site.
	 *
	 * @return int Total number of blogs.
	 */
function bboss_get_total_blog_count() {

	/**
	 * Filters the total number of blogs on the site.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $value Total number of blogs on the site.
	 */
	return apply_filters( 'bp_get_total_blog_count', bboss_blogs_total_blogs() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_blog_count' ) && ! function_exists( 'bp_get_total_blog_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_blog_count()}.
	 *
	 * @deprecated Use bboss_get_total_blog_count() instead.
	 */
	function bp_get_total_blog_count() {
		return bboss_get_total_blog_count();
	}
}
// @bbwt-com-end compat-layer

	add_filter( 'bp_get_total_blog_count', 'bp_core_number_format' );

/**
 * Output the total number of blogs for a given user.
 *
 * @param int $user_id ID of the user.
 */
function bboss_total_blog_count_for_user( $user_id = 0 ) {
	echo esc_html( bboss_get_total_blog_count_for_user( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_blog_count_for_user' ) && ! function_exists( 'bp_total_blog_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_blog_count_for_user()}.
	 *
	 * @deprecated Use bboss_total_blog_count_for_user() instead.
	 */
	function bp_total_blog_count_for_user( $user_id = 0 ) {
		return bboss_total_blog_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the total number of blogs for a given user.
	 *
	 * @param int $user_id ID of the user.
	 * @return int Total number of blogs for the user.
	 */
function bboss_get_total_blog_count_for_user( $user_id = 0 ) {

	/**
	 * Filters the total number of blogs for a given user.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$user_id` parameter.
	 *
	 * @param int $value   Total number of blogs for a given user.
	 * @param int $user_id ID of the queried user.
	 */
	return apply_filters( 'bp_get_total_blog_count_for_user', bboss_blogs_total_blogs_for_user( $user_id ), $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_blog_count_for_user' ) && ! function_exists( 'bp_get_total_blog_count_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_blog_count_for_user()}.
	 *
	 * @deprecated Use bboss_get_total_blog_count_for_user() instead.
	 */
	function bp_get_total_blog_count_for_user( $user_id = 0 ) {
		return bboss_get_total_blog_count_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer

	add_filter( 'bp_get_total_blog_count_for_user', 'bp_core_number_format' );


/** Blog Registration ********************************************************/

/**
 * Checks whether blog creation is enabled.
 *
 * Returns true when blog creation is enabled for logged-in users only, or
 * when it's enabled for new registrations.
 *
 * @return bool True if blog registration is enabled.
 */
function bboss_blog_signup_enabled() {
	$bp = bboss();

	$active_signup = isset( $bp->site_options['registration'] )
		? $bp->site_options['registration']
		: 'all';

	/**
	 * Filters whether or not blog creation is enabled.
	 *
	 * Return "all", "none", "blog" or "user".
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $active_signup Value of the registration site option creation status.
	 */
	$active_signup = apply_filters( 'wpmu_active_signup', $active_signup );

	if ( 'none' == $active_signup || 'user' == $active_signup ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_signup_enabled' ) && ! function_exists( 'bp_blog_signup_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_signup_enabled()}.
	 *
	 * @deprecated Use bboss_blog_signup_enabled() instead.
	 */
	function bp_blog_signup_enabled() {
		return bboss_blog_signup_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the wrapper markup for the blog signup form.
 *
 * @param string          $blogname   Optional. The default blog name (path or domain).
 * @param string          $blog_title Optional. The default blog title.
 * @param string|WP_Error $errors     Optional. The WP_Error object returned by a previous
 *                                    submission attempt.
 */
function bboss_show_blog_signup_form( $blogname = '', $blog_title = '', $errors = '' ) {
	global $current_user;

	if ( isset( $_POST['submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_blogs_validate_blog_signup().
		bboss_blogs_validate_blog_signup();
	} else {
		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		/**
		 * Filters the default values for Blog name, title, and any current errors.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param array $value {
		 *      string   $blogname   Default blog name provided.
		 *      string   $blog_title Default blog title provided.
		 *      WP_Error $errors     WP_Error object.
		 * }
		 */
		$filtered_results = apply_filters(
			'signup_another_blog_init',
			array(
				'blogname'   => $blogname,
				'blog_title' => $blog_title,
				'errors'     => $errors,
			)
		);
		$blogname         = $filtered_results['blogname'];
		$blog_title       = $filtered_results['blog_title'];
		$errors           = $filtered_results['errors'];

		if ( $errors->get_error_code() ) {
			echo '<p>' . esc_html__( 'There was a problem; please correct the form below and try again.', 'buddyboss' ) . '</p>';
		}
		?>
		<p><?php echo wp_kses_post( sprintf( __( "By filling out the form below, you can <strong>add a site to your account</strong>. There is no limit to the number of sites that you can have, so create to your heart's content, but blog responsibly!", 'buddyboss' ), $current_user->data->display_name ) ); ?></p>

		<p><?php esc_html_e( "If you\'re not going to use a great domain, leave it for a new user. Now have at it!", 'buddyboss' ); ?></p>

		<form class="standard-form" id="setupform" method="post" action="">

			<input type="hidden" name="stage" value="gimmeanotherblog" />
			<?php

			/**
			 * Fires after the default hidden fields in blog signup form markup.
			 *
			 * @since BuddyPress 1.0.0
			 */
			do_action( 'signup_hidden_fields' );
			?>

			<?php bboss_blogs_signup_blog( $blogname, $blog_title, $errors ); ?>
			<p>
				<input id="submit" type="submit" name="submit" class="submit" value="<?php esc_attr_e( 'Create Site', 'buddyboss' ); ?>" />
			</p>

			<?php wp_nonce_field( 'bp_blog_signup_form' ); ?>
		</form>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_show_blog_signup_form' ) && ! function_exists( 'bp_show_blog_signup_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_show_blog_signup_form()}.
	 *
	 * @deprecated Use bboss_show_blog_signup_form() instead.
	 */
	function bp_show_blog_signup_form( $blogname = '', $blog_title = '', $errors = '' ) {
		return bboss_show_blog_signup_form( $blogname, $blog_title, $errors );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the input fields for the blog creation form.
 *
 * @param string          $blogname   Optional. The default blog name (path or domain).
 * @param string          $blog_title Optional. The default blog title.
 * @param string|WP_Error $errors     Optional. The WP_Error object returned by a previous
 *                                    submission attempt.
 */
function bboss_blogs_signup_blog( $blogname = '', $blog_title = '', $errors = '' ) {
	global $current_site;

	// Blog name.
	if ( ! is_subdomain_install() ) {
		echo '<label for="blogname">' . esc_html__( 'Site Name:', 'buddyboss' ) . '</label>';
	} else {
		echo '<label for="blogname">' . esc_html__( 'Site Domain:', 'buddyboss' ) . '</label>';
	}

	if ( $errmsg = $errors->get_error_message( 'blogname' ) ) {
		?>

		<p class="error"><?php echo esc_html( $errmsg ); ?></p>

		<?php
	}

	if ( ! is_subdomain_install() ) {
		echo '<span class="prefix_address">' . esc_html( $current_site->domain . $current_site->path ) . '</span> <input name="blogname" type="text" id="blogname" value="' . esc_attr( $blogname ) . '" maxlength="63" /><br />';
	} else {
		echo '<input name="blogname" type="text" id="blogname" value="' . esc_attr( $blogname ) . '" maxlength="63" ' . bboss_get_form_field_attributes( 'blogname' ) . '/> <span class="suffix_address">.' . esc_html( bboss_signup_get_subdomain_base() ) . '</span><br />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bp_get_form_field_attributes() returns esc_attr'd attribute markup; other interpolations are escaped inline.
	}

	if ( ! is_user_logged_in() ) {
		print '(<strong>' . esc_html__( 'Your address will be ', 'buddyboss' );

		if ( ! is_subdomain_install() ) {
			print esc_html( $current_site->domain . $current_site->path ) . esc_html__( 'blogname', 'buddyboss' );
		} else {
			print esc_html__( 'domain.', 'buddyboss' ) . esc_html( $current_site->domain . $current_site->path );
		}

		echo '.</strong> ' . esc_html__( 'Must be at least 4 characters, letters and numbers only. It cannot be changed so choose carefully!)', 'buddyboss' ) . '</p>';
	}

	// Blog Title.
	?>

	<label for="blog_title"><?php esc_html_e( 'Site Title:', 'buddyboss' ); ?></label>

	<?php if ( $errmsg = $errors->get_error_message( 'blog_title' ) ) { ?>

		<p class="error"><?php echo esc_html( $errmsg ); ?></p>

		<?php
	}
	echo '<input name="blog_title" type="text" id="blog_title" value="' . esc_html( $blog_title, 1 ) . '" /></p>';
	?>

	<fieldset class="create-site">
		<legend class="label"><?php esc_html_e( 'Privacy: I would like my site to appear in search engines, and in public listings around this network', 'buddyboss' ); ?></legend>

		<label class="checkbox" for="blog_public_on">
			<input type="radio" id="blog_public_on" name="blog_public" value="1"
			<?php
			if ( ! isset( $_POST['blog_public'] ) || '1' == $_POST['blog_public'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only re-selects the radio button when the form is shown again.
				?>
				checked="checked"<?php } ?> />
			<strong><?php esc_html_e( 'Yes', 'buddyboss' ); ?></strong>
		</label>
		<label class="checkbox" for="blog_public_off">
			<input type="radio" id="blog_public_off" name="blog_public" value="0"
			<?php
			if ( isset( $_POST['blog_public'] ) && '0' == $_POST['blog_public'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only re-selects the radio button when the form is shown again.
				?>
				checked="checked"<?php } ?> />
			<strong><?php esc_html_e( 'No', 'buddyboss' ); ?></strong>
		</label>
	</fieldset>

	<?php

	/**
	 * Fires at the end of all of the default input fields for blog creation form.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param WP_Error $errors WP_Error object if any present.
	 */
	do_action( 'signup_blogform', $errors );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_signup_blog' ) && ! function_exists( 'bp_blogs_signup_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_signup_blog()}.
	 *
	 * @deprecated Use bboss_blogs_signup_blog() instead.
	 */
	function bp_blogs_signup_blog( $blogname = '', $blog_title = '', $errors = '' ) {
		return bboss_blogs_signup_blog( $blogname, $blog_title, $errors );
	}
}
// @bbwt-com-end compat-layer


/**
 * Process a blog registration submission.
 *
 * Passes submitted values to {@link wpmu_create_blog()}.
 *
 * @return bool True on success, false on failure.
 */
function bboss_blogs_validate_blog_signup() {
	global $wpdb, $current_user, $blogname, $blog_title, $errors, $domain, $path, $current_site;

	if ( ! check_admin_referer( 'bp_blog_signup_form' ) ) {
		return false;
	}

	$current_user = wp_get_current_user();

	if ( ! is_user_logged_in() ) {
		die();
	}

	$result = bboss_blogs_validate_blog_form();
	extract( $result );

	if ( $errors->get_error_code() ) {
		unset( $_POST['submit'] );
		bboss_show_blog_signup_form( $blogname, $blog_title, $errors );
		return false;
	}

	$public = isset( $_POST['blog_public'] ) ? (int) $_POST['blog_public'] : 0;

	// Depreciated.
	$meta = apply_filters(
		'signup_create_blog_meta',
		array(
			'lang_id' => 1,
			'public'  => $public,
		)
	);

	/**
	 * Filters the default values for Blog meta.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array $meta {
	 *      string $value  Default blog language ID.
	 *      string $public Default public status.
	 * }
	 */
	$meta = apply_filters( 'add_signup_meta', $meta );

	// If this is a subdomain install, set up the site inside the root domain.
	if ( is_subdomain_install() ) {
		$domain = $blogname . '.' . preg_replace( '|^www\.|', '', $current_site->domain );
	}

	$blog_id = wpmu_create_blog( $domain, $path, $blog_title, $current_user->ID, $meta, $wpdb->siteid );
	bboss_blogs_confirm_blog_signup( $domain, $path, $blog_title, $current_user->user_login, $current_user->user_email, $meta, $blog_id );
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_validate_blog_signup' ) && ! function_exists( 'bp_blogs_validate_blog_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_validate_blog_signup()}.
	 *
	 * @deprecated Use bboss_blogs_validate_blog_signup() instead.
	 */
	function bp_blogs_validate_blog_signup() {
		return bboss_blogs_validate_blog_signup();
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate a blog creation submission.
 *
 * Essentially, a wrapper for {@link wpmu_validate_blog_signup()}.
 *
 * @return array Contains the new site data and error messages.
 */
function bboss_blogs_validate_blog_form() {
	$user = '';
	if ( is_user_logged_in() ) {
		$user = wp_get_current_user();
	}

	return wpmu_validate_blog_signup( isset( $_POST['blogname'] ) ? bboss_sanitize_posted_content( $_POST['blogname'] ) : '', isset( $_POST['blog_title'] ) ? bboss_sanitize_posted_content( $_POST['blog_title'] ) : '', $user ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce checked in bp_blogs_validate_blog_signup(); wpmu_validate_blog_signup() sanitises both values (sanitize_user(), strip_tags()), as WordPress core passes them in wp-signup.php.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_validate_blog_form' ) && ! function_exists( 'bp_blogs_validate_blog_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_validate_blog_form()}.
	 *
	 * @deprecated Use bboss_blogs_validate_blog_form() instead.
	 */
	function bp_blogs_validate_blog_form() {
		return bboss_blogs_validate_blog_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display a message after successful blog registration.
 *
 * @since BuddyPress 2.6.0 Introduced `$blog_id` parameter.
 *
 * @param string       $domain     The new blog's domain.
 * @param string       $path       The new blog's path.
 * @param string       $blog_title The new blog's title.
 * @param string       $user_name  The user name of the user who created the blog. Unused.
 * @param string       $user_email The email of the user who created the blog. Unused.
 * @param string|array $meta       Meta values associated with the new blog. Unused.
 * @param int|null     $blog_id    ID of the newly created blog.
 */
function bboss_blogs_confirm_blog_signup( $domain, $path, $blog_title, $user_name, $user_email = '', $meta = '', $blog_id = null ) {
	switch_to_blog( $blog_id );
	$blog_url  = set_url_scheme( home_url() );
	$login_url = set_url_scheme( wp_login_url() );
	restore_current_blog();

	?>
	<p><?php esc_html_e( 'Congratulations! You have successfully registered a new site.', 'buddyboss' ); ?></p>
	<p>
		<?php
		echo wp_kses_post(
			sprintf(
				'%s %s',
				sprintf(
					// translators: %s: the URL of the newly registered site.
					esc_html__( '%s is your new site.', 'buddyboss' ),
					sprintf( '<a href="%s">%s</a>', esc_url( $blog_url ), esc_url( $blog_url ) )
				),
				sprintf(
					/* translators: 1: Login URL, 2: User name */
					__( '<a href="%1$s">Log in</a> as "%2$s" using your existing password.', 'buddyboss' ),
					esc_url( $login_url ),
					esc_html( $user_name )
				)
			)
		);
		?>
	</p>

	<?php

	/**
	 * Fires after the default successful blog registration message markup.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'signup_finished' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_confirm_blog_signup' ) && ! function_exists( 'bp_blogs_confirm_blog_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_confirm_blog_signup()}.
	 *
	 * @deprecated Use bboss_blogs_confirm_blog_signup() instead.
	 */
	function bp_blogs_confirm_blog_signup( $domain, $path, $blog_title, $user_name, $user_email = '', $meta = '', $blog_id = null ) {
		return bboss_blogs_confirm_blog_signup( $domain, $path, $blog_title, $user_name, $user_email, $meta, $blog_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a "Create a Site" link for users viewing their own profiles.
 *
 * This function is not used by BuddyPress as of 1.2, but is kept here for older
 * themes that may still be using it.
 */
function bboss_create_blog_link() {

	// Don't show this link when not on your own profile.
	if ( ! bboss_is_my_profile() ) {
		return;
	}

	/**
	 * Filters "Create a Site" links for users viewing their own profiles.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value HTML link for creating a site.
	 */
	echo wp_kses_post( apply_filters( 'bp_create_blog_link', '<a href="' . esc_url( trailingslashit( bboss_get_blogs_directory_permalink() . 'create' ) ) . '">' . esc_html__( 'Create a Site', 'buddyboss' ) . '</a>' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_create_blog_link' ) && ! function_exists( 'bp_create_blog_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_create_blog_link()}.
	 *
	 * @deprecated Use bboss_create_blog_link() instead.
	 */
	function bp_create_blog_link() {
		return bboss_create_blog_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output navigation tabs for a user Blogs page.
 *
 * Currently unused by BuddyPress.
 */
function bboss_blogs_blog_tabs() {

	// Don't show these tabs on a user's own profile.
	if ( bboss_is_my_profile() ) {
		return false;
	}
	?>

	<ul class="content-header-nav">
		<li
		<?php
		if ( bboss_is_current_action( 'my-blogs' ) || ! bboss_current_action() ) :
			?>
			 class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( bboss_displayed_user_domain() . bboss_get_blogs_slug() . '/my-blogs' ) ); ?>"><?php /* translators: %s: member display name. */ printf( esc_html__( "%s's Sites", 'buddyboss' ), esc_html( bboss_get_displayed_user_fullname() ) ); ?></a></li>
		<li
		<?php
		if ( bboss_is_current_action( 'recent-posts' ) ) :
			?>
			 class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( bboss_displayed_user_domain() . bboss_get_blogs_slug() . '/recent-posts' ) ); ?>"><?php /* translators: %s: member display name. */ printf( esc_html__( "%s's Recent Posts", 'buddyboss' ), esc_html( bboss_get_displayed_user_fullname() ) ); ?></a></li>
		<li
		<?php
		if ( bboss_is_current_action( 'recent-comments' ) ) :
			?>
			 class="current"<?php endif; ?>><a href="<?php echo esc_url( trailingslashit( bboss_displayed_user_domain() . bboss_get_blogs_slug() . '/recent-comments' ) ); ?>"><?php /* translators: %s: member display name. */ printf( esc_html__( "%s's Recent Comments", 'buddyboss' ), esc_html( bboss_get_displayed_user_fullname() ) ); ?></a></li>
	</ul>

	<?php

	/**
	 * Fires after the markup for the navigation tabs for a user Blogs page.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'bp_blogs_blog_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_blog_tabs' ) && ! function_exists( 'bp_blogs_blog_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_blog_tabs()}.
	 *
	 * @deprecated Use bboss_blogs_blog_tabs() instead.
	 */
	function bp_blogs_blog_tabs() {
		return bboss_blogs_blog_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the blog directory search form.
 */
function bboss_directory_blogs_search_form() {

	$query_arg = bboss_core_get_component_search_query_arg( 'blogs' );

	if ( ! empty( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; directory search term.
		$search_value = stripslashes( bboss_sanitize_posted_content( $_REQUEST[ $query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- read-only directory search term; unslashed here and escaped with esc_attr() when the form is built below.
	} else {
		$search_value = bboss_get_search_default_text( 'blogs' );
	}

	$search_form_html = '<form action="" method="get" id="search-blogs-form">
		<label for="blogs_search"><input type="text" name="' . esc_attr( $query_arg ) . '" id="blogs_search" placeholder="' . esc_attr( $search_value ) . '" /></label>
		<input type="submit" id="blogs_search_submit" name="blogs_search_submit" value="' . __( 'Search', 'buddyboss' ) . '" />
	</form>';

	/**
	 * Filters the output for the blog directory search form.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $search_form_html HTML markup for blog directory search form.
	 */
	echo apply_filters( 'bp_directory_blogs_search_form', $search_form_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered search-form template (contains <form>/<input>); wp_kses_post() would strip the form controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_directory_blogs_search_form' ) && ! function_exists( 'bp_directory_blogs_search_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_directory_blogs_search_form()}.
	 *
	 * @deprecated Use bboss_directory_blogs_search_form() instead.
	 */
	function bp_directory_blogs_search_form() {
		return bboss_directory_blogs_search_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Create a Site button.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_blog_create_button() {
	echo wp_kses_post( bboss_get_blog_create_button() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_create_button' ) && ! function_exists( 'bp_blog_create_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_create_button()}.
	 *
	 * @deprecated Use bboss_blog_create_button() instead.
	 */
	function bp_blog_create_button() {
		return bboss_blog_create_button();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the Create a Site button.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @return false|string
	 */
function bboss_get_blog_create_button() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( ! bboss_blog_signup_enabled() ) {
		return false;
	}

	$button_args = array(
		'id'         => 'create_blog',
		'component'  => 'blogs',
		'link_text'  => __( 'Create a Site', 'buddyboss' ),
		'link_class' => 'blog-create no-ajax',
		'link_href'  => trailingslashit( bboss_get_blogs_directory_permalink() . 'create' ),
		'wrapper'    => false,
		'block_self' => false,
	);

	/**
	 * Filters the Create a Site button.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $button_args Array of arguments to be used for the Create a Site button.
	 */
	return bboss_get_button( apply_filters( 'bp_get_blog_create_button', $button_args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_create_button' ) && ! function_exists( 'bp_get_blog_create_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_create_button()}.
	 *
	 * @deprecated Use bboss_get_blog_create_button() instead.
	 */
	function bp_get_blog_create_button() {
		return bboss_get_blog_create_button();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the Create a Site nav item.
 *
 * @since BuddyPress 2.2.0
 */
function bboss_blog_create_nav_item() {
	echo wp_kses_post( bboss_get_blog_create_nav_item() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_create_nav_item' ) && ! function_exists( 'bp_blog_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_create_nav_item()}.
	 *
	 * @deprecated Use bboss_blog_create_nav_item() instead.
	 */
	function bp_blog_create_nav_item() {
		return bboss_blog_create_nav_item();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the Create a Site nav item.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @return string
	 */
function bboss_get_blog_create_nav_item() {
	// Get the create a site button.
	$create_blog_button = bboss_get_blog_create_button();

	// Make sure the button is available.
	if ( empty( $create_blog_button ) ) {
		return;
	}

	$output = '<li id="blog-create-nav">' . $create_blog_button . '</li>';

	/**
	 * Filters the Create A Site nav item output.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $output Nav item output.
	 */
	return apply_filters( 'bp_get_blog_create_nav_item', $output );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_create_nav_item' ) && ! function_exists( 'bp_get_blog_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_create_nav_item()}.
	 *
	 * @deprecated Use bboss_get_blog_create_nav_item() instead.
	 */
	function bp_get_blog_create_nav_item() {
		return bboss_get_blog_create_nav_item();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if a specific theme is still filtering the Blogs directory title
 * if so, transform the title button into a Blogs directory nav item.
 *
 * @since BuddyPress 2.2.0
 *
 * @return string|null HTML Output
 */
function bboss_blog_backcompat_create_nav_item() {
	// Bail if the theme is not filtering the Blogs directory title.
	if ( ! has_filter( 'bp_blogs_directory_header' ) ) {
		return;
	}

	bboss_blog_create_nav_item();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_backcompat_create_nav_item' ) && ! function_exists( 'bp_blog_backcompat_create_nav_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_backcompat_create_nav_item()}.
	 *
	 * @deprecated Use bboss_blog_backcompat_create_nav_item() instead.
	 */
	function bp_blog_backcompat_create_nav_item() {
		return bboss_blog_backcompat_create_nav_item();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_blogs_directory_blog_types', 'bp_blog_backcompat_create_nav_item', 1000 );

/**
 * Output button for visiting a blog in a loop.
 *
 * @see bboss_get_blogs_visit_blog_button() for description of arguments.
 *
 * @param array|string $args See {@link bboss_get_blogs_visit_blog_button()}.
 */
function bboss_blogs_visit_blog_button( $args = '' ) {
	echo wp_kses_post( bboss_get_blogs_visit_blog_button( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_visit_blog_button' ) && ! function_exists( 'bp_blogs_visit_blog_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_visit_blog_button()}.
	 *
	 * @deprecated Use bboss_blogs_visit_blog_button() instead.
	 */
	function bp_blogs_visit_blog_button( $args = '' ) {
		return bboss_blogs_visit_blog_button( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return button for visiting a blog in a loop.
	 *
	 * @see BBoss_Button for a complete description of arguments and return
	 *      value.
	 *
	 * @param array|string $args {
	 *     Arguments are listed below, with their default values. For a
	 *     complete description of arguments, see {@link BBoss_Button}.
	 *     @type string $id                Default: 'visit_blog'.
	 *     @type string $component         Default: 'blogs'.
	 *     @type bool   $must_be_logged_in Default: false.
	 *     @type bool   $block_self        Default: false.
	 *     @type string $wrapper_class     Default: 'blog-button visit'.
	 *     @type string $link_href         Permalink of the current blog in the loop.
	 *     @type string $link_class        Default: 'blog-button visit'.
	 *     @type string $link_text         Default: 'Visit Site'.
	 * }
	 * @return string The HTML for the Visit button.
	 */
function bboss_get_blogs_visit_blog_button( $args = '' ) {
	$defaults = array(
		'id'                => 'visit_blog',
		'component'         => 'blogs',
		'must_be_logged_in' => false,
		'block_self'        => false,
		'wrapper_class'     => 'blog-button visit',
		'link_href'         => bboss_get_blog_permalink(),
		'link_class'        => 'blog-button visit',
		'link_text'         => __( 'Visit Site', 'buddyboss' ),
	);

	$button = bboss_parse_args( $args, $defaults );

	/**
	 * Filters the button for visiting a blog in a loop.
	 *
	 * @since BuddyPress 1.2.10
	 *
	 * @param array $button Array of arguments to be used for the button to visit a blog.
	 */
	return bboss_get_button( apply_filters( 'bp_get_blogs_visit_blog_button', $button ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blogs_visit_blog_button' ) && ! function_exists( 'bp_get_blogs_visit_blog_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blogs_visit_blog_button()}.
	 *
	 * @deprecated Use bboss_get_blogs_visit_blog_button() instead.
	 */
	function bp_get_blogs_visit_blog_button( $args = '' ) {
		return bboss_get_blogs_visit_blog_button( $args );
	}
}
// @bbwt-com-end compat-layer


/** Stats **********************************************************************/

/**
 * Display the number of blogs in user's profile.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array|string $args Before|after|user_id.
 */
function bboss_blogs_profile_stats( $args = '' ) {
	echo wp_kses_post( bboss_blogs_get_profile_stats( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_profile_stats' ) && ! function_exists( 'bp_blogs_profile_stats' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_profile_stats()}.
	 *
	 * @deprecated Use bboss_blogs_profile_stats() instead.
	 */
	function bp_blogs_profile_stats( $args = '' ) {
		return bboss_blogs_profile_stats( $args );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_members_admin_user_stats', 'bp_blogs_profile_stats', 9, 1 );

/**
 * Return the number of blogs in user's profile.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array|string $args Before|after|user_id.
 * @return string HTML for stats output.
 */
function bboss_blogs_get_profile_stats( $args = '' ) {

	// Parse the args.
	$r = bboss_parse_args(
		$args,
		array(
			'before'  => '<li class="bp-blogs-profile-stats">',
			'after'   => '</li>',
			'user_id' => bboss_displayed_user_id(),
			'blogs'   => 0,
			'output'  => '',
		),
		'blogs_get_profile_stats'
	);

	// Allow completely overloaded output.
	if ( is_multisite() && empty( $r['output'] ) ) {

		// Only proceed if a user ID was passed.
		if ( ! empty( $r['user_id'] ) ) {

			// Get the user's blogs.
			if ( empty( $r['blogs'] ) ) {
				$r['blogs'] = absint( bboss_blogs_total_blogs_for_user( $r['user_id'] ) );
			}

			// If blogs exist, show some formatted output.
			/* translators: %s: number of sites (wrapped in <strong>). */
			$r['output'] = $r['before'] . sprintf( _n( '%s site', '%s sites', $r['blogs'], 'buddyboss' ), '<strong>' . $r['blogs'] . '</strong>' ) . $r['after'];
		}
	}

	/**
	 * Filters the number of blogs in user's profile.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $value Output determined for the profile stats.
	 * @param array  $r     Array of arguments used for default output if none provided.
	 */
	return apply_filters( 'bp_blogs_get_profile_stats', $r['output'], $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_get_profile_stats' ) && ! function_exists( 'bp_blogs_get_profile_stats' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_get_profile_stats()}.
	 *
	 * @deprecated Use bboss_blogs_get_profile_stats() instead.
	 */
	function bp_blogs_get_profile_stats( $args = '' ) {
		return bboss_blogs_get_profile_stats( $args );
	}
}
// @bbwt-com-end compat-layer

