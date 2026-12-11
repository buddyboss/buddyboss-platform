<?php
/**
 * BuddyPress Blogs Caching.
 *
 * Caching functions handle the clearing of cached objects and pages on specific
 * actions throughout BuddyPress.
 *
 * @package BuddyBoss\Blogs\Cache
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Slurp up blogmeta for a specified set of blogs.
 *
 * It grabs all blogmeta associated with all of the blogs passed
 * in $blog_ids and adds it to the WP cache. This improves efficiency when
 * using querying blogmeta inline.
 *
 * @param int|string|array|bool $blog_ids Accepts a single blog ID, or a comma-
 *                                        separated list or array of blog IDs.
 */
function bboss_blogs_update_meta_cache( $blog_ids = false ) {
	$cache_args = array(
		'object_ids'    => $blog_ids,
		'object_type'   => bboss()->blogs->id,
		'object_column' => 'blog_id',
		'cache_group'   => 'bp_blog_meta',
		'meta_table'    => bboss()->blogs->table_name_blogmeta,
	);

	bboss_update_meta_cache( $cache_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_update_meta_cache' ) && ! function_exists( 'bp_blogs_update_meta_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_update_meta_cache()}.
	 *
	 * @deprecated Use bboss_blogs_update_meta_cache() instead.
	 */
	function bp_blogs_update_meta_cache( $blog_ids = false ) {
		return bboss_blogs_update_meta_cache( $blog_ids );
	}
}
// @bbwt-com-end compat-layer

/**
 * Clear the blog object cache.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $blog_id ID of the current blog.
 * @param int $user_id ID of the user whose blog cache should be cleared.
 */
function bboss_blogs_clear_blog_object_cache( $blog_id = 0, $user_id = 0 ) {
	if ( ! empty( $user_id ) ) {
		wp_cache_delete( 'bp_blogs_of_user_' . $user_id, 'bp' );
		wp_cache_delete( 'bp_total_blogs_for_user_' . $user_id, 'bp' );
	}

	wp_cache_delete( 'bp_total_blogs', 'bp' );
	wp_cache_delete( $blog_id, 'bp_blogs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_clear_blog_object_cache' ) && ! function_exists( 'bp_blogs_clear_blog_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_clear_blog_object_cache()}.
	 *
	 * @deprecated Use bboss_blogs_clear_blog_object_cache() instead.
	 */
	function bp_blogs_clear_blog_object_cache( $blog_id = 0, $user_id = 0 ) {
		return bboss_blogs_clear_blog_object_cache( $blog_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


// List actions to clear object caches on.
add_action( 'bp_blogs_remove_blog_for_user', 'bp_blogs_clear_blog_object_cache', 10, 2 );
add_action( 'wpmu_new_blog', 'bp_blogs_clear_blog_object_cache', 10, 2 );
add_action( 'bp_blogs_remove_blog', 'bp_blogs_clear_blog_object_cache' );

/**
 * Clear the blog caches after a user's blog data has been removed.
 *
 * `BBoss_Blogs_Blog::delete_blogs_for_user()` deletes the user's blog rows with a
 * direct query, which can change the sitewide blog total as well as the user's
 * own blog list and count.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $user_id ID of the user whose blog data was removed.
 */
function bboss_blogs_clear_cache_on_remove_data( $user_id ) {
	bboss_blogs_clear_blog_object_cache( 0, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_clear_cache_on_remove_data' ) && ! function_exists( 'bb_blogs_clear_cache_on_remove_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_clear_cache_on_remove_data()}.
	 *
	 * @deprecated Use bboss_blogs_clear_cache_on_remove_data() instead.
	 */
	function bb_blogs_clear_cache_on_remove_data( $user_id ) {
		return bboss_blogs_clear_cache_on_remove_data( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_blogs_remove_data', 'bb_blogs_clear_cache_on_remove_data' );

// List actions to clear super cached pages on, if super cache is installed.
add_action( 'bp_blogs_remove_data_for_blog', 'bp_core_clear_cache' );
add_action( 'bp_blogs_remove_comment', 'bp_core_clear_cache' );
add_action( 'bp_blogs_remove_post', 'bp_core_clear_cache' );
add_action( 'bp_blogs_remove_blog_for_user', 'bp_core_clear_cache' );
add_action( 'bp_blogs_remove_blog', 'bp_core_clear_cache' );
add_action( 'bp_blogs_new_blog_comment', 'bp_core_clear_cache' );
add_action( 'bp_blogs_new_blog_post', 'bp_core_clear_cache' );
add_action( 'bp_blogs_new_blog', 'bp_core_clear_cache' );
add_action( 'bp_blogs_remove_data', 'bp_core_clear_cache' );

/**
 * Clear cache while blog has been updated/deleted.
 *
 * @since BuddyBoss 1.9.0
 *
 * @param BBoss_Blogs_Blog $blog Instance of the class.
 */
function bboss_blogs_clear_cache( $blog ) {
	if ( ! empty( $blog->user_id ) ) {
		wp_cache_delete( 'bp_blogs_of_user_' . $blog->user_id, 'bp' );
		wp_cache_delete( 'bp_total_blogs_for_user_' . $blog->user_id, 'bp' );
	}

	if ( ! empty( $blog->id ) ) {
		wp_cache_delete( $blog->id, 'bp_blogs' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogs_clear_cache' ) && ! function_exists( 'bb_blogs_clear_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogs_clear_cache()}.
	 *
	 * @deprecated Use bboss_blogs_clear_cache() instead.
	 */
	function bb_blogs_clear_cache( $blog ) {
		return bboss_blogs_clear_cache( $blog );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_blogs_blog_after_save', 'bb_blogs_clear_cache' );
