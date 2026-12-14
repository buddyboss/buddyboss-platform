<?php

/**
 * Forums Reply Template Tags
 *
 * @package BuddyBoss\Template\Tags
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** Post Type *****************************************************************/

/**
 * Return the unique id of the custom post type for replies
 *
 * @since bbPress (r2857)
 *
 * @uses  bboss_bbp_get_reply_post_type() To get the reply post type
 */
function bboss_bbp_reply_post_type() {
	echo esc_attr( bboss_bbp_get_reply_post_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_post_type' ) && ! function_exists( 'bbp_reply_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_post_type()}.
	 *
	 * @deprecated Use bboss_bbp_reply_post_type() instead.
	 */
	function bbp_reply_post_type() {
		return bboss_bbp_reply_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the unique id of the custom post type for replies
 *
 * @since                 bbPress (r2857)
 *
 * @return string The unique reply post type id
 * @uses                  apply_filters() Calls 'bbp_get_forum_post_type' with the forum
 *                        post type id
 */
function bboss_bbp_get_reply_post_type() {
	return apply_filters( 'bbp_get_reply_post_type', bboss_forums()->reply_post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_post_type' ) && ! function_exists( 'bbp_get_reply_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_post_type()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_post_type() instead.
	 */
	function bbp_get_reply_post_type() {
		return bboss_bbp_get_reply_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of labels used by the reply post type
 *
 * @since bbPress (r5129)
 *
 * @return array
 */
function bboss_bbp_get_reply_post_type_labels() {
	return apply_filters(
		'bbp_get_reply_post_type_labels',
		array(
			'name'               => __( 'Replies', 'buddyboss' ),
			'menu_name'          => __( 'Replies', 'buddyboss' ),
			'singular_name'      => __( 'Reply', 'buddyboss' ),
			'all_items'          => __( 'All Replies', 'buddyboss' ),
			'add_new'            => __( 'New Reply', 'buddyboss' ),
			'add_new_item'       => __( 'Create New Reply', 'buddyboss' ),
			'edit'               => __( 'Edit', 'buddyboss' ),
			'edit_item'          => __( 'Edit Reply', 'buddyboss' ),
			'new_item'           => __( 'New Reply', 'buddyboss' ),
			'view'               => __( 'View Reply', 'buddyboss' ),
			'view_item'          => __( 'View Reply', 'buddyboss' ),
			'search_items'       => __( 'Search Replies', 'buddyboss' ),
			'not_found'          => __( 'No replies found', 'buddyboss' ),
			'not_found_in_trash' => __( 'No replies found in trash', 'buddyboss' ),
			'parent_item_colon'  => __( 'Discussion:', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_post_type_labels' ) && ! function_exists( 'bbp_get_reply_post_type_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_post_type_labels()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_post_type_labels() instead.
	 */
	function bbp_get_reply_post_type_labels() {
		return bboss_bbp_get_reply_post_type_labels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of reply post type rewrite settings
 *
 * @since bbPress (r5129)
 *
 * @return array
 */
function bboss_bbp_get_reply_post_type_rewrite() {
	return apply_filters(
		'bbp_get_reply_post_type_rewrite',
		array(
			'slug'       => bboss_bbp_get_reply_slug(),
			'with_front' => false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_post_type_rewrite' ) && ! function_exists( 'bbp_get_reply_post_type_rewrite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_post_type_rewrite()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_post_type_rewrite() instead.
	 */
	function bbp_get_reply_post_type_rewrite() {
		return bboss_bbp_get_reply_post_type_rewrite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of features the reply post type supports
 *
 * @since bbPress (rx5129)
 *
 * @return array
 */
function bboss_bbp_get_reply_post_type_supports() {
	return apply_filters(
		'bbp_get_reply_post_type_supports',
		array(
			'title',
			'editor',
			'revisions',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_post_type_supports' ) && ! function_exists( 'bbp_get_reply_post_type_supports' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_post_type_supports()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_post_type_supports() instead.
	 */
	function bbp_get_reply_post_type_supports() {
		return bboss_bbp_get_reply_post_type_supports();
	}
}
// @bbwt-com-end compat-layer


/** Reply Loop Functions ******************************************************/

/**
 * The main reply loop. WordPress makes this easy for us
 *
 * @since                    bbPress (r2553)
 *
 * @param mixed $args All the arguments supported by {@link WP_Query}
 *
 * @return object Multidimensional array of reply information
 * @uses                     bboss_bbp_show_lead_topic() Are we showing the topic as a lead?
 * @uses                     bboss_bbp_get_topic_id() To get the topic id
 * @uses                     bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses                     bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses                     get_option() To get the replies per page option
 * @uses                     bboss_bbp_get_paged() To get the current page value
 * @uses                     current_user_can() To check if the current user is capable of editing
 *                           others' replies
 * @uses                     WP_Query To make query and get the replies
 * @uses                     bboss_bbp_use_pretty_urls() To check if the site is using pretty URLs
 * @uses                     get_permalink() To get the permalink
 * @uses                     add_query_arg() To add custom args to the url
 * @uses                     apply_filters() Calls 'bbp_replies_pagination' with the pagination args
 * @uses                     paginate_links() To paginate the links
 * @uses                     apply_filters() Calls 'bbp_has_replies' with
 *                           bbPres::reply_query::have_posts()
 *                           and bbPres::reply_query
 */
function bboss_bbp_has_replies( $args = '' ) {

	/** Defaults */

	// Other defaults
	$default_reply_search   = bboss_bbp_sanitize_search_request( 'rs' );
	$default_post_parent    = ( bboss_bbp_is_single_topic() ) ? bboss_bbp_get_topic_id() : 'any';
	$default_post_type      = ( bboss_bbp_is_single_topic() && bboss_bbp_show_lead_topic() ) ? bboss_bbp_get_reply_post_type() : array(
		bboss_bbp_get_topic_post_type(),
		bboss_bbp_get_reply_post_type(),
	);
	$default_thread_replies = (bool) ( bboss_bbp_is_single_topic() && bboss_bbp_thread_replies() );

	// Default query args
	$default = array(
		'post_type'                => $default_post_type,         // Only replies
		'post_parent'              => $default_post_parent,       // Of this topic
		'posts_per_page'           => bboss_bbp_get_replies_per_page(), // This many
		'paged'                    => bboss_bbp_get_paged(),            // On this page
		'orderby'                  => 'date',                     // Sorted by date
		'order'                    => 'ASC',                      // Oldest to newest
		'hierarchical'             => $default_thread_replies,    // Hierarchical replies
		'ignore_sticky_posts'      => true,                       // Stickies not supported
		's'                        => $default_reply_search,      // Maybe search
		'moderation_query'         => false,
		'update_post_family_cache' => true,

	);

	// What are the default allowed statuses (based on user caps)
	if ( bboss_bbp_get_view_all() ) {

		// Default view=all statuses
		$post_statuses = array(
			bboss_bbp_get_public_status_id(),
			bboss_bbp_get_closed_status_id(),
			bboss_bbp_get_spam_status_id(),
			bboss_bbp_get_trash_status_id(),
		);

		// Add support for private status
		if ( current_user_can( 'read_private_replies' ) ) {
			$post_statuses[] = bboss_bbp_get_private_status_id();
		}

		// Join post statuses together
		$default['post_status'] = implode( ',', $post_statuses );

		// Lean on the 'perm' query var value of 'readable' to provide statuses
	} else {
		$default['perm'] = 'readable';
	}

	/** Setup */

	// Parse arguments against default values
	$r = bboss_bbp_parse_args( $args, $default, 'has_replies' );

	// Set posts_per_page value if replies are threaded
	$replies_per_page = $r['posts_per_page'];
	if ( true === $r['hierarchical'] ) {
		$r['posts_per_page'] = - 1;
	}

	// Get Forums
	$bbp = bboss_forums();

	// Call the query
	$bbp->reply_query = new WP_Query( $r );

	// Maybe prime last active posts.
	if ( ! empty( $r['update_post_family_cache'] ) ) {
		bboss_bbp_update_post_family_caches( $bbp->reply_query->posts );
	}

	// Add pagination values to query object
	$bbp->reply_query->posts_per_page = $replies_per_page;
	$bbp->reply_query->paged          = $r['paged'];

	// Never home, regardless of what parse_query says
	$bbp->reply_query->is_home = false;

	// Reset is_single if single topic
	if ( bboss_bbp_is_single_topic() ) {
		$bbp->reply_query->is_single = true;
	}

	// Only add reply to if query returned results
	if ( (int) $bbp->reply_query->found_posts ) {

		// Get reply to for each reply
		foreach ( $bbp->reply_query->posts as &$post ) {

			// Check for reply post type
			if ( bboss_bbp_get_reply_post_type() === $post->post_type ) {
				$reply_to = bboss_bbp_get_reply_to( $post->ID );

				// Make sure it's a reply to a reply
				if ( empty( $reply_to ) || ( bboss_bbp_get_reply_topic_id( $post->ID ) === $reply_to ) ) {
					$reply_to = 0;
				}

				// Add reply_to to the post object so we can walk it later
				$post->reply_to = $reply_to;
			}
		}
	}

	// Only add pagination if query returned results
	if ( (int) $bbp->reply_query->found_posts && (int) $bbp->reply_query->posts_per_page ) {

		// If pretty permalinks are enabled, make our pagination pretty
		if ( bboss_bbp_use_pretty_urls() ) {

			// User's replies
			if ( bboss_bbp_is_single_user_replies() ) {
				$base = bboss_bbp_get_user_replies_created_url( bboss_bbp_get_displayed_user_id() );

				// Root profile page
			} elseif ( bboss_bbp_is_single_user() ) {
				$base = bboss_bbp_get_user_profile_url( bboss_bbp_get_displayed_user_id() );

				// Any single post (for shortcodes)
			} elseif ( is_singular() ) {
				$base = get_permalink();

				// Single topic
			} else {
				$base = get_permalink( bboss_bbp_get_topic_id() );
			}

			$base = trailingslashit( $base ) . user_trailingslashit( bboss_bbp_get_paged_slug() . '/%#%/' );

			// Unpretty permalinks
		} else {
			$base = add_query_arg( 'paged', '%#%' );
		}

		// Figure out total pages
		$bbp->reply_query->total_count = '';
		if ( true === $r['hierarchical'] ) {
			$walker      = new BBoss_BBP_Walker_Reply();
			$total_count = (int) $walker->get_number_of_root_elements( $bbp->reply_query->posts ); // thread_reply
			$total_pages = ceil( $total_count / (int) $replies_per_page );
		} else {
			$total_count = (int) $bbp->reply_query->found_posts; // thread_reply
			$total_pages = ceil( (int) $total_count / (int) $replies_per_page );
		}
		$bbp->reply_query->total_count = $total_count; // thread_reply
		$bbp->reply_query->total_pages = $total_pages; // total_pages
		// Add pagination to query object
		$bbp->reply_query->pagination_links = paginate_links(
			apply_filters(
				'bbp_replies_pagination',
				array(
					'base'      => $base,
					'format'    => '',
					'total'     => $total_pages,
					'current'   => (int) $bbp->reply_query->paged,
					'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
					'next_text' => is_rtl() ? '&larr;' : '&rarr;',
					'mid_size'  => 1,
					'add_args'  => ( bboss_bbp_get_view_all() ) ? array( 'view' => 'all' ) : false,
				)
			)
		);

		// Remove first page from pagination
		if ( $bbp->reply_query->pagination_links ) {
			if ( bboss_bbp_use_pretty_urls() ) {
				$bbp->reply_query->pagination_links = str_replace( bboss_bbp_get_paged_slug() . '/1/', '', $bbp->reply_query->pagination_links );
			} else {
				$bbp->reply_query->pagination_links = str_replace( '&#038;paged=1', '', $bbp->reply_query->pagination_links );
			}
		}
	}

	$have_replies = ( isset( $total_pages ) && $bbp->reply_query->paged > $total_pages ) ? false : $bbp->reply_query->have_posts();

	// Return object
	return apply_filters( 'bbp_has_replies', $have_replies, $bbp->reply_query );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_has_replies' ) && ! function_exists( 'bbp_has_replies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_has_replies()}.
	 *
	 * @deprecated Use bboss_bbp_has_replies() instead.
	 */
	function bbp_has_replies( $args = '' ) {
		return bboss_bbp_has_replies( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether there are more replies available in the loop
 *
 * @since                                             bbPress (r2553)
 *
 * @return object Replies information
 * @uses                                              WP_Query bbPress::reply_query::have_posts() To check if there are more
 *                                                    replies available
 */
function bboss_bbp_replies() {

	// Put into variable to check against next
	$have_posts = bboss_forums()->reply_query->have_posts();

	// Reset the post data when finished
	if ( empty( $have_posts ) ) {
		wp_reset_postdata();
	}

	return $have_posts;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_replies' ) && ! function_exists( 'bbp_replies' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_replies()}.
	 *
	 * @deprecated Use bboss_bbp_replies() instead.
	 */
	function bbp_replies() {
		return bboss_bbp_replies();
	}
}
// @bbwt-com-end compat-layer


/**
 * Loads up the current reply in the loop
 *
 * @since bbPress (r2553)
 *
 * @return object Reply information
 * @uses  WP_Query bbPress::reply_query::the_post() To get the current reply
 */
function bboss_bbp_the_reply() {
	return bboss_forums()->reply_query->the_post();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_the_reply' ) && ! function_exists( 'bbp_the_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_the_reply()}.
	 *
	 * @deprecated Use bboss_bbp_the_reply() instead.
	 */
	function bbp_the_reply() {
		return bboss_bbp_the_reply();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output reply id
 *
 * @since bbPress (r2553)
 *
 * @param $reply_id Optional. Used to check emptiness
 *
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_reply_id( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_id( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_id' ) && ! function_exists( 'bbp_reply_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_id()}.
	 *
	 * @deprecated Use bboss_bbp_reply_id() instead.
	 */
	function bbp_reply_id( $reply_id = 0 ) {
		return bboss_bbp_reply_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the id of the reply in a replies loop
 *
 * @since                 bbPress (r2553)
 *
 * @param $reply_id Optional. Used to check emptiness
 *
 * @return int The reply id
 * @uses                  bbPress::reply_query::post::ID To get the reply id
 * @uses                  bboss_bbp_is_reply() To check if the search result is a reply
 * @uses                  bboss_bbp_is_single_reply() To check if it's a reply page
 * @uses                  bboss_bbp_is_reply_edit() To check if it's a reply edit page
 * @uses                  get_post_field() To get the post's post type
 * @uses                  WP_Query::post::ID To get the reply id
 * @uses                  bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses                  apply_filters() Calls 'bbp_get_reply_id' with the reply id and
 *                        supplied reply id
 */
function bboss_bbp_get_reply_id( $reply_id = 0 ) {
	global $wp_query;

	$bbp = bboss_forums();

	// Easy empty checking
	if ( ! empty( $reply_id ) && is_numeric( $reply_id ) ) {
		$bbp_reply_id = $reply_id;

		// Currently inside a replies loop
	} elseif ( ! empty( $bbp->reply_query->in_the_loop ) && isset( $bbp->reply_query->post->ID ) ) {
		$bbp_reply_id = $bbp->reply_query->post->ID;

		// Currently inside a search loop
	} elseif ( ! empty( $bbp->search_query->in_the_loop ) && isset( $bbp->search_query->post->ID ) && bboss_bbp_is_reply( $bbp->search_query->post->ID ) ) {
		$bbp_reply_id = $bbp->search_query->post->ID;

		// Currently viewing a forum
	} elseif ( ( bboss_bbp_is_single_reply() || bboss_bbp_is_reply_edit() ) && ! empty( $bbp->current_reply_id ) ) {
		$bbp_reply_id = $bbp->current_reply_id;

		// Currently viewing a reply
	} elseif ( ( bboss_bbp_is_single_reply() || bboss_bbp_is_reply_edit() ) && isset( $wp_query->post->ID ) ) {
		$bbp_reply_id = $wp_query->post->ID;

		// Fallback
	} else {
		$bbp_reply_id = 0;
	}

	return (int) apply_filters( 'bbp_get_reply_id', $bbp_reply_id, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_id' ) && ! function_exists( 'bbp_get_reply_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_id() instead.
	 */
	function bbp_get_reply_id( $reply_id = 0 ) {
		return bboss_bbp_get_reply_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets a reply
 *
 * @since                 bbPress (r2787)
 *
 * @param int|object $reply  reply id or reply object
 * @param string     $output Optional. OBJECT, ARRAY_A, or ARRAY_N. Default = OBJECT
 * @param string     $filter Optional Sanitation filter. See {@link sanitize_post()}
 *
 * @return mixed Null if error or reply (in specified form) if success
 * @uses                  bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses                  apply_filters() Calls 'bbp_get_reply' with the reply, output type and
 *                        sanitation filter
 * @uses                  get_post() To get the reply
 */
function bboss_bbp_get_reply( $reply, $output = OBJECT, $filter = 'raw' ) {
	if ( empty( $reply ) || is_numeric( $reply ) ) {
		$reply = bboss_bbp_get_reply_id( $reply );
	}

	$reply = get_post( $reply, OBJECT, $filter );
	if ( empty( $reply ) ) {
		return $reply;
	}

	if ( bboss_bbp_get_reply_post_type() !== $reply->post_type ) {
		return null;
	}

	if ( ARRAY_A === $output ) {
		$reply = get_object_vars( $reply );
	} elseif ( ARRAY_N === $output ) {
		$reply = array_values( get_object_vars( $reply ) );
	}

	return apply_filters( 'bbp_get_reply', $reply, $output, $filter );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply' ) && ! function_exists( 'bbp_get_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply() instead.
	 */
	function bbp_get_reply( $reply, $output = OBJECT, $filter = 'raw' ) {
		return bboss_bbp_get_reply( $reply, $output, $filter );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the link to the reply in the reply loop
 *
 * @since bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_permalink() To get the reply permalink
 */
function bboss_bbp_reply_permalink( $reply_id = 0 ) {
	echo esc_url( bboss_bbp_get_reply_permalink( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_permalink' ) && ! function_exists( 'bbp_reply_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_permalink()}.
	 *
	 * @deprecated Use bboss_bbp_reply_permalink() instead.
	 */
	function bbp_reply_permalink( $reply_id = 0 ) {
		return bboss_bbp_reply_permalink( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the link to the reply
 *
 * @since                 bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Permanent link to reply
 * @uses                  get_permalink() To get the permalink of the reply
 * @uses                  apply_filters() Calls 'bbp_get_reply_permalink' with the link
 *                        and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_permalink( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	return apply_filters( 'bbp_get_reply_permalink', get_permalink( $reply_id ), $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_permalink' ) && ! function_exists( 'bbp_get_reply_permalink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_permalink()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_permalink() instead.
	 */
	function bbp_get_reply_permalink( $reply_id = 0 ) {
		return bboss_bbp_get_reply_permalink( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the paginated url to the reply in the reply loop
 *
 * @since bbPress (r2679)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_url() To get the reply url
 */
function bboss_bbp_reply_url( $reply_id = 0 ) {
	echo esc_url( bboss_bbp_get_reply_url( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_url' ) && ! function_exists( 'bbp_reply_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_url()}.
	 *
	 * @deprecated Use bboss_bbp_reply_url() instead.
	 */
	function bbp_reply_url( $reply_id = 0 ) {
		return bboss_bbp_reply_url( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the paginated url to the reply in the reply loop
 *
 * @since                                bbPress (r2679)
 *
 * @param int    $reply_id      Optional. Reply id
 * @param string $redirect_to   Optional. Pass a redirect value for use with
 *                              shortcodes and other fun things.
 *
 * @return string Link to reply relative to paginated topic
 * @uses                                 bboss_bbp_get_reply_id() To get the reply id
 * @uses                                 bboss_bbp_get_reply_topic_id() To get the reply topic id
 * @uses                                 bboss_bbp_get_topic_permalink() To get the topic permalink
 * @uses                                 bboss_bbp_get_reply_position() To get the reply position
 * @uses                                 get_option() To get the replies per page option
 * @uses                                 bboss_bbp_use_pretty_urls() To check if the site uses pretty URLs
 *                                       permalinks
 * @uses                                 add_query_arg() To add custom args to the url
 * @uses                                 apply_filters() Calls 'bbp_get_reply_url' with the reply url,
 *                                       reply id and bool count hidden
 */
function bboss_bbp_get_reply_url( $reply_id = 0, $redirect_to = '' ) {

	// Set needed variables
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	$topic_id = bboss_bbp_get_reply_topic_id( $reply_id );

	// Hierarchical reply page
	if ( bboss_bbp_thread_replies() ) {
		$reply_page = ceil( (int) bboss_get_parent_reply_position( $reply_id, $topic_id ) / (int) bboss_bbp_get_replies_per_page() );
		if ( 0 === (int) $reply_page ) {
			$reply_page = 1;
		}
		// Standard reply page
	} else {
		$reply_page = ceil( (int) bboss_bbp_get_reply_position( $reply_id, $topic_id ) / (int) bboss_bbp_get_replies_per_page() );
	}

	$reply_hash = '#post-' . $reply_id;
	$topic_link = bboss_bbp_get_topic_permalink( $topic_id, $redirect_to );
	$topic_url  = remove_query_arg( 'view', $topic_link );

	// Don't include pagination if on first page
	if ( 1 >= $reply_page ) {
		$url = trailingslashit( $topic_url ) . $reply_hash;

		// Include pagination
	} else {

		// Pretty permalinks
		if ( bboss_bbp_use_pretty_urls() ) {
			$url = trailingslashit( $topic_url ) . trailingslashit( bboss_bbp_get_paged_slug() ) . trailingslashit( $reply_page ) . $reply_hash;

			// Yucky links
		} else {
			$url = add_query_arg( 'paged', $reply_page, $topic_url ) . $reply_hash;
		}
	}

	// Add topic view query arg back to end if it is set
	if ( bboss_bbp_get_view_all() ) {
		$url = bboss_bbp_add_view_all( $url );
	}

	return apply_filters( 'bbp_get_reply_url', $url, $reply_id, $redirect_to );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_url' ) && ! function_exists( 'bbp_get_reply_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_url() instead.
	 */
	function bbp_get_reply_url( $reply_id = 0, $redirect_to = '' ) {
		return bboss_bbp_get_reply_url( $reply_id, $redirect_to );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the title of the reply
 *
 * @since bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_title() To get the reply title
 */
function bboss_bbp_reply_title( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_title( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_title' ) && ! function_exists( 'bbp_reply_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_title()}.
	 *
	 * @deprecated Use bboss_bbp_reply_title() instead.
	 */
	function bbp_reply_title( $reply_id = 0 ) {
		return bboss_bbp_reply_title( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the title of the reply
 *
 * @since                 bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Title of reply
 * @uses                  get_the_title() To get the reply title
 * @uses                  apply_filters() Calls 'bbp_get_reply_title' with the title and
 *                        reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_title( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	return apply_filters( 'bbp_get_reply_title', get_the_title( $reply_id ), $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_title' ) && ! function_exists( 'bbp_get_reply_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_title()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_title() instead.
	 */
	function bbp_get_reply_title( $reply_id = 0 ) {
		return bboss_bbp_get_reply_title( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get empty reply title fallback.
 *
 * @since bbPress (r5177)
 *
 * @param string $reply_title Required. Reply Title
 * @param int    $reply_id    Required. Reply ID
 *
 * @return string Title of reply
 * @uses  apply_filters() Calls 'bbp_get_reply_title_fallback' with the title and reply ID
 * @uses  bboss_bbp_get_reply_topic_title() To get the reply topic title
 */
function bboss_bbp_get_reply_title_fallback( $post_title = '', $post_id = 0 ) {

	// Bail if title not empty, or post is not a reply
	if ( ! empty( $post_title ) || ! bboss_bbp_is_reply( $post_id ) ) {
		return $post_title;
	}

	// Get reply topic title.
	$topic_title = bboss_bbp_get_reply_topic_title( $post_id );

	// Get empty reply title fallback.
	/* translators: %s: discussion title. */
	$reply_title = sprintf( __( 'Reply To: %s', 'buddyboss' ), $topic_title );

	return apply_filters( 'bbp_get_reply_title_fallback', $reply_title, $post_id, $topic_title );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_title_fallback' ) && ! function_exists( 'bbp_get_reply_title_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_title_fallback()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_title_fallback() instead.
	 */
	function bbp_get_reply_title_fallback( $post_title = '', $post_id = 0 ) {
		return bboss_bbp_get_reply_title_fallback( $post_title, $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the content of the reply
 *
 * @since bbPress (r2553)
 *
 * @param int $reply_id Optional. reply id
 *
 * @uses  bboss_bbp_get_reply_content() To get the reply content
 */
function bboss_bbp_reply_content( $reply_id = 0 ) {
	echo bboss_bbp_get_reply_content( $reply_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- content is kses-filtered on save and run through the display filter chain (autoembed); wp_kses_post() would strip embeds.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_content' ) && ! function_exists( 'bbp_reply_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_content()}.
	 *
	 * @deprecated Use bboss_bbp_reply_content() instead.
	 */
	function bbp_reply_content( $reply_id = 0 ) {
		return bboss_bbp_reply_content( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the content of the reply
 *
 * @since                 bbPress (r2780)
 *
 * @param int $reply_id Optional. reply id
 *
 * @return string Content of the reply
 * @uses                  post_password_required() To check if the reply requires pass
 * @uses                  get_the_password_form() To get the password form
 * @uses                  get_post_field() To get the content post field
 * @uses                  apply_filters() Calls 'bbp_get_reply_content' with the content
 *                        and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_content( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// Check if password is required
	if ( post_password_required( $reply_id ) ) {
		return get_the_password_form();
	}

	$content = get_post_field( 'post_content', $reply_id );

	return apply_filters( 'bbp_get_reply_content', $content, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_content' ) && ! function_exists( 'bbp_get_reply_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_content()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_content() instead.
	 */
	function bbp_get_reply_content( $reply_id = 0 ) {
		return bboss_bbp_get_reply_content( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the excerpt of the reply
 *
 * @since bbPress (r2751)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $length   Optional. Length of the excerpt. Defaults to 100 letters
 *
 * @uses  bboss_bbp_get_reply_excerpt() To get the reply excerpt
 */
function bboss_bbp_reply_excerpt( $reply_id = 0, $length = 100 ) {
	echo wp_kses_post( bboss_bbp_get_reply_excerpt( $reply_id, $length ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_excerpt' ) && ! function_exists( 'bbp_reply_excerpt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_excerpt()}.
	 *
	 * @deprecated Use bboss_bbp_reply_excerpt() instead.
	 */
	function bbp_reply_excerpt( $reply_id = 0, $length = 100 ) {
		return bboss_bbp_reply_excerpt( $reply_id, $length );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the excerpt of the reply
 *
 * @since                 bbPress (r2751)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $length   Optional. Length of the excerpt. Defaults to 100
 *                      letters
 *
 * @return string Reply Excerpt
 * @uses                  get_post_field() To get the excerpt
 * @uses                  bboss_bbp_get_reply_content() To get the reply content
 * @uses                  apply_filters() Calls 'bbp_get_reply_excerpt' with the excerpt,
 *                        reply id and length
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_excerpt( $reply_id = 0, $length = 100 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	$length   = (int) $length;
	$excerpt  = get_post_field( 'post_excerpt', $reply_id );

	if ( empty( $excerpt ) ) {
		$excerpt = bboss_bbp_get_reply_content( $reply_id );
	}

	$excerpt = trim( wp_strip_all_tags( $excerpt ) );

	// Multibyte support
	if ( function_exists( 'mb_strlen' ) ) {
		$excerpt_length = mb_strlen( $excerpt );
	} else {
		$excerpt_length = strlen( $excerpt );
	}

	if ( ! empty( $length ) && ( $excerpt_length > $length ) ) {
		$excerpt  = function_exists( 'mb_substr' ) ? mb_substr( $excerpt, 0, $length - 1 ) : substr( $excerpt, 0, $length - 1 );
		$excerpt .= '&hellip;';
	}

	return apply_filters( 'bbp_get_reply_excerpt', $excerpt, $reply_id, $length );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_excerpt' ) && ! function_exists( 'bbp_get_reply_excerpt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_excerpt()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_excerpt() instead.
	 */
	function bbp_get_reply_excerpt( $reply_id = 0, $length = 100 ) {
		return bboss_bbp_get_reply_excerpt( $reply_id, $length );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the post date and time of a reply
 *
 * @since bbPress (r4155)
 *
 * @param int  $reply_id Optional. Reply id.
 * @param bool $humanize Optional. Humanize output using time_since
 * @param bool $gmt      Optional. Use GMT
 *
 * @uses  bboss_bbp_get_reply_post_date() to get the output
 */
function bboss_bbp_reply_post_date( $reply_id = 0, $humanize = false, $gmt = false ) {
	echo esc_html( bboss_bbp_get_reply_post_date( $reply_id, $humanize, $gmt ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_post_date' ) && ! function_exists( 'bbp_reply_post_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_post_date()}.
	 *
	 * @deprecated Use bboss_bbp_reply_post_date() instead.
	 */
	function bbp_reply_post_date( $reply_id = 0, $humanize = false, $gmt = false ) {
		return bboss_bbp_reply_post_date( $reply_id, $humanize, $gmt );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the post date and time of a reply
 *
 * @since bbPress (r4155)
 *
 * @param int  $reply_id Optional. Reply id.
 * @param bool $humanize Optional. Humanize output using time_since
 * @param bool $gmt      Optional. Use GMT
 *
 * @return string
 * @uses  get_post_time() to get the reply post time
 * @uses  bboss_bbp_get_time_since() to maybe humanize the reply post time
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_post_date( $reply_id = 0, $humanize = false, $gmt = false ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// 4 days, 4 hours ago
	if ( ! empty( $humanize ) ) {
		$gmt_s  = ! empty( $gmt ) ? 'G' : 'U';
		$date   = get_post_time( $gmt_s, $gmt, $reply_id );
		$time   = false; // For filter below
		$result = bboss_bbp_get_time_since( $date );

		// August 4, 2012 at 2:37 pm
	} else {
		$date   = get_post_time( get_option( 'date_format' ), $gmt, $reply_id, true );
		$time   = get_post_time( get_option( 'time_format' ), $gmt, $reply_id, true );
		/* translators: 1: date or time, 2: date or time. */
		$result = sprintf( _x( '%1$s at %2$s', 'date at time', 'buddyboss' ), $date, $time );
	}

	return apply_filters( 'bbp_get_reply_post_date', $result, $reply_id, $humanize, $gmt, $date, $time );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_post_date' ) && ! function_exists( 'bbp_get_reply_post_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_post_date()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_post_date() instead.
	 */
	function bbp_get_reply_post_date( $reply_id = 0, $humanize = false, $gmt = false ) {
		return bboss_bbp_get_reply_post_date( $reply_id, $humanize, $gmt );
	}
}
// @bbwt-com-end compat-layer


/**
 * Append revisions to the reply content
 *
 * @since                 bbPress (r2782)
 *
 * @param string $content  Optional. Content to which we need to append the revisions to
 * @param int    $reply_id Optional. Reply id
 *
 * @return string Content with the revisions appended
 * @uses                  apply_filters() Calls 'bbp_reply_append_revisions' with the processed
 *                        content, original content and reply id
 * @uses                  bboss_bbp_get_reply_revision_log() To get the reply revision log
 */
function bboss_bbp_reply_content_append_revisions( $content = '', $reply_id = 0 ) {

	// Bail if in admin or feed
	if ( is_admin() || is_feed() ) {
		return $content;
	}

	// Validate the ID
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	return apply_filters( 'bbp_reply_append_revisions', $content . bboss_bbp_get_reply_revision_log( $reply_id ), $content, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_content_append_revisions' ) && ! function_exists( 'bbp_reply_content_append_revisions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_content_append_revisions()}.
	 *
	 * @deprecated Use bboss_bbp_reply_content_append_revisions() instead.
	 */
	function bbp_reply_content_append_revisions( $content = '', $reply_id = 0 ) {
		return bboss_bbp_reply_content_append_revisions( $content, $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the revision log of the reply
 *
 * @since bbPress (r2782)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_revision_log() To get the reply revision log
 */
function bboss_bbp_reply_revision_log( $reply_id = 0 ) {
	echo wp_kses_post( bboss_bbp_get_reply_revision_log( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_revision_log' ) && ! function_exists( 'bbp_reply_revision_log' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_revision_log()}.
	 *
	 * @deprecated Use bboss_bbp_reply_revision_log() instead.
	 */
	function bbp_reply_revision_log( $reply_id = 0 ) {
		return bboss_bbp_reply_revision_log( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the formatted revision log of the reply
 *
 * @since                 bbPress (r2782)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Revision log of the reply
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 * @uses                  bboss_bbp_get_reply_revisions() To get the reply revisions
 * @uses                  bboss_bbp_get_reply_raw_revision_log() To get the raw revision log
 * @uses                  bboss_bbp_get_reply_author_display_name() To get the reply author
 * @uses                  bboss_bbp_get_reply_author_link() To get the reply author link
 * @uses                  bboss_bbp_convert_date() To convert the date
 * @uses                  bboss_bbp_get_time_since() To get the time in since format
 * @uses                  apply_filters() Calls 'bbp_get_reply_revision_log' with the
 *                        log and reply id
 */
function bboss_bbp_get_reply_revision_log( $reply_id = 0 ) {

	// Create necessary variables
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// Show the topic reply log if this is a topic in a reply loop
	if ( bboss_bbp_is_topic( $reply_id ) ) {
		return bboss_bbp_get_topic_revision_log( $reply_id );
	}

	// Get the reply revision log (out of post meta
	$revision_log = bboss_bbp_get_reply_raw_revision_log( $reply_id );

	// Check reply and revision log exist
	if ( empty( $reply_id ) || empty( $revision_log ) || ! is_array( $revision_log ) ) {
		return false;
	}

	// Get the actual revisions
	$revisions = bboss_bbp_get_reply_revisions( $reply_id );
	if ( empty( $revisions ) ) {
		return false;
	}

	$r = "\n\n" . '<ul id="bbp-reply-revision-log-' . esc_attr( $reply_id ) . '" class="bbp-reply-revision-log">' . "\n\n";

	// Loop through revisions
	foreach ( (array) $revisions as $revision ) {

		if ( empty( $revision_log[ $revision->ID ] ) ) {
			$author_id = $revision->post_author;
			$reason    = '';
		} else {
			$author_id = $revision_log[ $revision->ID ]['author'];
			$reason    = $revision_log[ $revision->ID ]['reason'];
		}

		$author = bboss_bbp_get_author_link(
			array(
				'size'      => 14,
				'link_text' => bboss_bbp_get_reply_author_display_name( $revision->ID ),
				'post_id'   => $revision->ID,
			)
		);
		$since  = bboss_bbp_get_time_since( bboss_bbp_convert_date( $revision->post_modified ) );

		$r .= "\t" . '<li id="bbp-reply-revision-log-' . esc_attr( $reply_id ) . '-item-' . esc_attr( $revision->ID ) . '" class="bbp-reply-revision-log-item">' . "\n";
		if ( ! empty( $reason ) ) {
			/* translators: 1: time since the edit, 2: editor display name, 3: edit reason. */
			$r .= "\t\t" . sprintf( esc_html__( 'This reply was modified %1$s by %2$s. Reason: %3$s', 'buddyboss' ), esc_html( $since ), $author, esc_html( $reason ) ) . "\n";
		} else {
			/* translators: 1: time since the edit, 2: editor display name. */
			$r .= "\t\t" . sprintf( esc_html__( 'This reply was modified %1$s by %2$s.', 'buddyboss' ), esc_html( $since ), $author ) . "\n";
		}
		$r .= "\t" . '</li>' . "\n";

	}

	$r .= "\n" . '</ul>' . "\n\n";

	return apply_filters( 'bbp_get_reply_revision_log', $r, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_revision_log' ) && ! function_exists( 'bbp_get_reply_revision_log' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_revision_log()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_revision_log() instead.
	 */
	function bbp_get_reply_revision_log( $reply_id = 0 ) {
		return bboss_bbp_get_reply_revision_log( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the raw revision log of the reply
 *
 * @since                 bbPress (r2782)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Raw revision log of the reply
 * @uses                  get_post_meta() To get the revision log meta
 * @uses                  apply_filters() Calls 'bbp_get_reply_raw_revision_log'
 *                        with the log and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_raw_revision_log( $reply_id = 0 ) {
	$reply_id     = bboss_bbp_get_reply_id( $reply_id );
	$revision_log = get_post_meta( $reply_id, '_bbp_revision_log', true );
	$revision_log = empty( $revision_log ) ? array() : $revision_log;

	return apply_filters( 'bbp_get_reply_raw_revision_log', $revision_log, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_raw_revision_log' ) && ! function_exists( 'bbp_get_reply_raw_revision_log' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_raw_revision_log()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_raw_revision_log() instead.
	 */
	function bbp_get_reply_raw_revision_log( $reply_id = 0 ) {
		return bboss_bbp_get_reply_raw_revision_log( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the revisions of the reply
 *
 * @since                 bbPress (r2782)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string reply revisions
 * @uses                  wp_get_post_revisions() To get the reply revisions
 * @uses                  apply_filters() Calls 'bbp_get_reply_revisions'
 *                        with the revisions and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_revisions( $reply_id = 0 ) {
	$reply_id  = bboss_bbp_get_reply_id( $reply_id );
	$revisions = wp_get_post_revisions( $reply_id, array( 'order' => 'ASC' ) );

	return apply_filters( 'bbp_get_reply_revisions', $revisions, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_revisions' ) && ! function_exists( 'bbp_get_reply_revisions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_revisions()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_revisions() instead.
	 */
	function bbp_get_reply_revisions( $reply_id = 0 ) {
		return bboss_bbp_get_reply_revisions( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the revision count of the reply
 *
 * @since                 bbPress (r2782)
 *
 * @param int     $reply_id Optional. Reply id
 * @param boolean $integer  Optional. Whether or not to format the result
 *
 * @return string reply revision count
 * @uses                  apply_filters() Calls 'bbp_get_reply_revision_count'
 *                        with the revision count and reply id
 * @uses                  bboss_bbp_get_reply_revisions() To get the reply revisions
 */
function bboss_bbp_get_reply_revision_count( $reply_id = 0, $integer = false ) {
	$count  = (int) count( bboss_bbp_get_reply_revisions( $reply_id ) );
	$filter = ( true === $integer ) ? 'bbp_get_reply_revision_count_int' : 'bbp_get_reply_revision_count';

	return apply_filters( $filter, $count, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_revision_count' ) && ! function_exists( 'bbp_get_reply_revision_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_revision_count()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_revision_count() instead.
	 */
	function bbp_get_reply_revision_count( $reply_id = 0, $integer = false ) {
		return bboss_bbp_get_reply_revision_count( $reply_id, $integer );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the status of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_status() To get the reply status
 */
function bboss_bbp_reply_status( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_status( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_status' ) && ! function_exists( 'bbp_reply_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_status()}.
	 *
	 * @deprecated Use bboss_bbp_reply_status() instead.
	 */
	function bbp_reply_status( $reply_id = 0 ) {
		return bboss_bbp_reply_status( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the status of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Status of reply
 * @uses  get_post_status() To get the reply status
 * @uses  apply_filters() Calls 'bbp_get_reply_status' with the reply id
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_status( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	return apply_filters( 'bbp_get_reply_status', get_post_status( $reply_id ), $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_status' ) && ! function_exists( 'bbp_get_reply_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_status()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_status() instead.
	 */
	function bbp_get_reply_status( $reply_id = 0 ) {
		return bboss_bbp_get_reply_status( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the reply not spam or deleted?
 *
 * @since bbPress (r3496)
 *
 * @param int $reply_id Optional. Topic id
 *
 * @return bool True if published, false if not.
 * @uses  bboss_bbp_get_reply_status() To get the reply status
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_is_reply_published( $reply_id = 0 ) {
	$reply_status = bboss_bbp_get_reply_status( bboss_bbp_get_reply_id( $reply_id ) ) === bboss_bbp_get_public_status_id();

	return (bool) apply_filters( 'bbp_is_reply_published', (bool) $reply_status, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_published' ) && ! function_exists( 'bbp_is_reply_published' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_published()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_published() instead.
	 */
	function bbp_is_reply_published( $reply_id = 0 ) {
		return bboss_bbp_is_reply_published( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the reply marked as spam?
 *
 * @since bbPress (r2740)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return bool True if spam, false if not.
 * @uses  bboss_bbp_get_reply_status() To get the reply status
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_is_reply_spam( $reply_id = 0 ) {
	$reply_status = bboss_bbp_get_reply_status( bboss_bbp_get_reply_id( $reply_id ) ) === bboss_bbp_get_spam_status_id();

	return (bool) apply_filters( 'bbp_is_reply_spam', (bool) $reply_status, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_spam' ) && ! function_exists( 'bbp_is_reply_spam' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_spam()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_spam() instead.
	 */
	function bbp_is_reply_spam( $reply_id = 0 ) {
		return bboss_bbp_is_reply_spam( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the reply trashed?
 *
 * @since bbPress (r2884)
 *
 * @param int $reply_id Optional. Topic id
 *
 * @return bool True if spam, false if not.
 * @uses  bboss_bbp_get_reply_status() To get the reply status
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_is_reply_trash( $reply_id = 0 ) {
	$reply_status = bboss_bbp_get_reply_status( bboss_bbp_get_reply_id( $reply_id ) ) === bboss_bbp_get_trash_status_id();

	return (bool) apply_filters( 'bbp_is_reply_trash', (bool) $reply_status, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_trash' ) && ! function_exists( 'bbp_is_reply_trash' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_trash()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_trash() instead.
	 */
	function bbp_is_reply_trash( $reply_id = 0 ) {
		return bboss_bbp_is_reply_trash( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the reply by an anonymous user?
 *
 * @since bbPress (r2753)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return bool True if the post is by an anonymous user, false if not.
 * @uses  bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses  get_post_meta() To get the anonymous name and email metas
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_is_reply_anonymous( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	$retval   = false;

	if ( ! bboss_bbp_get_reply_author_id( $reply_id ) ) {
		$retval = true;

	} elseif ( get_post_meta( $reply_id, '_bbp_anonymous_name', true ) ) {
		$retval = true;

	} elseif ( get_post_meta( $reply_id, '_bbp_anonymous_email', true ) ) {
		$retval = true;
	}

	return (bool) apply_filters( 'bbp_is_reply_anonymous', $retval, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_is_reply_anonymous' ) && ! function_exists( 'bbp_is_reply_anonymous' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_is_reply_anonymous()}.
	 *
	 * @deprecated Use bboss_bbp_is_reply_anonymous() instead.
	 */
	function bbp_is_reply_anonymous( $reply_id = 0 ) {
		return bboss_bbp_is_reply_anonymous( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Deprecated. Use bboss_bbp_reply_author_display_name() instead.
 *
 * Output the author of the reply
 *
 * @since      bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @deprecated bbPress (r5119)
 *
 * @uses       bboss_bbp_get_reply_author() To get the reply author
 */
function bboss_bbp_reply_author( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_author( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author' ) && ! function_exists( 'bbp_reply_author' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author() instead.
	 */
	function bbp_reply_author( $reply_id = 0 ) {
		return bboss_bbp_reply_author( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Deprecated. Use bboss_bbp_get_reply_author_display_name() instead.
 *
 * Return the author of the reply
 *
 * @since                          bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Author of reply
 * @uses                           bboss_bbp_get_reply_id() To get the reply id
 * @uses                           bboss_bbp_is_reply_anonymous() To check if the reply is by an
 *                                 anonymous user
 * @uses                           get_the_author_meta() To get the reply author display name
 * @uses                           get_post_meta() To get the anonymous poster name
 * @uses                           apply_filters() Calls 'bbp_get_reply_author' with the reply
 *                                 author and reply id
 * @deprecated                     bbPress (r5119)
 */
function bboss_bbp_get_reply_author( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	if ( ! bboss_bbp_is_reply_anonymous( $reply_id ) ) {
		// Resolved for the current viewer: the raw display_name ignores the Last Name
		// field's visibility level.
		$author = get_the_author_meta( 'display_name', bboss_bbp_get_reply_author_id( $reply_id ) );
	} else {
		$author = get_post_meta( $reply_id, '_bbp_anonymous_name', true );
	}

	return apply_filters( 'bbp_get_reply_author', $author, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author' ) && ! function_exists( 'bbp_get_reply_author' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author() instead.
	 */
	function bbp_get_reply_author( $reply_id = 0 ) {
		return bboss_bbp_get_reply_author( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author ID of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_author_id() To get the reply author id
 */
function bboss_bbp_reply_author_id( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_author_id( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_id' ) && ! function_exists( 'bbp_reply_author_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_id()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_id() instead.
	 */
	function bbp_reply_author_id( $reply_id = 0 ) {
		return bboss_bbp_reply_author_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author ID of the reply
 *
 * @since                 bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Author id of reply
 * @uses                  get_post_field() To get the reply author id
 * @uses                  apply_filters() Calls 'bbp_get_reply_author_id' with the author
 *                        id and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_author_id( $reply_id = 0 ) {
	$reply_id  = bboss_bbp_get_reply_id( $reply_id );
	$author_id = get_post_field( 'post_author', $reply_id );

	return (int) apply_filters( 'bbp_get_reply_author_id', $author_id, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_id' ) && ! function_exists( 'bbp_get_reply_author_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_id() instead.
	 */
	function bbp_get_reply_author_id( $reply_id = 0 ) {
		return bboss_bbp_get_reply_author_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author display_name of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_author_display_name()
 */
function bboss_bbp_reply_author_display_name( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_author_display_name( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_display_name' ) && ! function_exists( 'bbp_reply_author_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_display_name()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_display_name() instead.
	 */
	function bbp_reply_author_display_name( $reply_id = 0 ) {
		return bboss_bbp_reply_author_display_name( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author display_name of the reply
 *
 * @since                          bbPress (r2667)
 * @since BuddyBoss 2.5.90 Added the `$viewer_user_id` parameter.
 *
 * @param int $reply_id Optional. Reply id
 * @param int $viewer_user_id Optional. ID of the user the name is being rendered for. Defaults to
 *                            0, the current request's viewer. Pass it explicitly when the audience
 *                            is someone other than the current user - an email fan-out resolves one
 *                            author's name for many different recipients, and profile-field
 *                            visibility is evaluated per recipient.
 *                            The RSS <dc:creator> element resolves through WordPress' own
 *                            the_author() instead, as it always has: a feed's audience IS the
 *                            requester, so the `the_author` filter already answers for that viewer,
 *                            it stays the hook third parties can reach there, and it keeps an
 *                            anonymous post unnamed in a machine-readable feed.
 *
 * @return string Reply's author's display name
 * @uses                           bboss_bbp_is_reply_anonymous() To check if the reply is by an
 *                                 anonymous user
 * @uses                           bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                           get_the_author_meta() To get the reply author's display name
 * @uses                           get_post_meta() To get the anonymous poster's name
 * @uses                           apply_filters() Calls 'bbp_get_reply_author_display_name' with
 *                                 the author display name and reply id
 * @uses                           bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_author_display_name( $reply_id = 0, $viewer_user_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// User is not a guest.
	if ( ! bboss_bbp_is_reply_anonymous( $reply_id ) ) {

		// Get the author ID.
		$author_id = bboss_bbp_get_reply_author_id( $reply_id );

		// Get the author display name based on the last name privacy.
		$author_name = ( function_exists( 'bboss_core_get_user_displayname' ) ) ? bboss_core_get_user_displayname( $author_id, $viewer_user_id ) : '';

		if ( empty( $author_name ) ) {
			$author_name = get_the_author_meta( 'display_name', $author_id );
		}

		// Fall back to user login.
		if ( empty( $author_name ) ) {
			$author_name = get_the_author_meta( 'user_login', $author_id );
		}

		// User does not have an account.
	} else {
		$author_name = get_post_meta( $reply_id, '_bbp_anonymous_name', true );
	}

	// If nothing could be found anywhere, use Anonymous.
	if ( empty( $author_name ) ) {
		$author_name = __( 'Anonymous', 'buddyboss' );
	}

	// Encode possible UTF8 display names (utf8_encode() is deprecated since PHP 8.2).
	// wp_is_valid_utf8() was added in WP 6.9.0; fall back to seems_utf8() on older versions.
	$bbp_is_valid_utf8 = function_exists( 'wp_is_valid_utf8' ) ? wp_is_valid_utf8( $author_name ) : seems_utf8( $author_name ); // phpcs:ignore WordPress.WP.DeprecatedFunctions.seems_utf8Found -- fallback for WordPress older than 6.9 only.
	if ( false === $bbp_is_valid_utf8 && function_exists( 'mb_convert_encoding' ) ) {
		$author_name = mb_convert_encoding( $author_name, 'UTF-8', 'ISO-8859-1' );
	}

	return apply_filters( 'bbp_get_reply_author_display_name', $author_name, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_display_name' ) && ! function_exists( 'bbp_get_reply_author_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_display_name()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_display_name() instead.
	 */
	function bbp_get_reply_author_display_name( $reply_id = 0, $viewer_user_id = 0 ) {
		return bboss_bbp_get_reply_author_display_name( $reply_id, $viewer_user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author avatar of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $size     Optional. Size of the avatar. Defaults to 40
 *
 * @uses  bboss_bbp_get_reply_author_avatar() To get the reply author id
 */
function bboss_bbp_reply_author_avatar( $reply_id = 0, $size = 40 ) {
	echo bboss_bbp_get_reply_author_avatar( $reply_id, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped markup incl. get_avatar() output; wp_kses_post() strips the avatar srcset.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_avatar' ) && ! function_exists( 'bbp_reply_author_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_avatar()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_avatar() instead.
	 */
	function bbp_reply_author_avatar( $reply_id = 0, $size = 40 ) {
		return bboss_bbp_reply_author_avatar( $reply_id, $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author avatar of the reply
 *
 * @since                          bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $size     Optional. Size of the avatar. Defaults to 40
 *
 * @return string Avatar of author of the reply
 * @uses                           bboss_bbp_get_reply_id() To get the reply id
 * @uses                           bboss_bbp_is_reply_anonymous() To check if the reply is by an
 *                                 anonymous user
 * @uses                           bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                           get_post_meta() To get the anonymous poster's email id
 * @uses                           get_avatar() To get the avatar
 * @uses                           apply_filters() Calls 'bbp_get_reply_author_avatar' with the
 *                                 author avatar, reply id and size
 */
function bboss_bbp_get_reply_author_avatar( $reply_id = 0, $size = 40 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	if ( ! empty( $reply_id ) ) {
		// Check for anonymous user
		if ( ! bboss_bbp_is_reply_anonymous( $reply_id ) ) {
			$author_avatar = get_avatar( bboss_bbp_get_reply_author_id( $reply_id ), $size );
		} else {
			$author_avatar = get_avatar( get_post_meta( $reply_id, '_bbp_anonymous_email', true ), $size );
		}
	} else {
		$author_avatar = '';
	}

	return apply_filters( 'bbp_get_reply_author_avatar', $author_avatar, $reply_id, $size );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_avatar' ) && ! function_exists( 'bbp_get_reply_author_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_avatar()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_avatar() instead.
	 */
	function bbp_get_reply_author_avatar( $reply_id = 0, $size = 40 ) {
		return bboss_bbp_get_reply_author_avatar( $reply_id, $size );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author link of the reply
 *
 * @since bbPress (r2717)
 *
 * @param mixed $args Optional. If it is an integer, it is used as reply id.
 *
 * @uses  bboss_bbp_get_reply_author_link() To get the reply author link
 */
function bboss_bbp_reply_author_link( $args = '' ) {
	echo bboss_bbp_get_reply_author_link( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped markup incl. get_avatar() output; wp_kses_post() strips the avatar srcset.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_link' ) && ! function_exists( 'bbp_reply_author_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_link() instead.
	 */
	function bbp_reply_author_link( $args = '' ) {
		return bboss_bbp_reply_author_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author link of the reply
 *
 * @since                               bbPress (r2717)
 *
 * @param mixed $args Optional. If an integer, it is used as reply id.
 *
 * @return string Author link of reply
 * @uses                                bboss_bbp_get_reply_id() To get the reply id
 * @uses                                bboss_bbp_is_reply_anonymous() To check if the reply is by an
 *                                      anonymous user
 * @uses                                bboss_bbp_get_reply_author_url() To get the reply author url
 * @uses                                bboss_bbp_get_reply_author_avatar() To get the reply author avatar
 * @uses                                bboss_bbp_get_reply_author_display_name() To get the reply author display
 *                                      name
 * @uses                                bboss_bbp_get_user_display_role() To get the reply author display role
 * @uses                                bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                                apply_filters() Calls 'bbp_get_reply_author_link' with the
 *                                      author link and args
 */
function bboss_bbp_get_reply_author_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'post_id'    => 0,
			'link_title' => '',
			'type'       => 'both',
			'size'       => 80,
			'sep'        => '<span class="bbp-author-link-sep"></span>',
			'show_role'  => false,
		),
		'get_reply_author_link'
	);

	// Default return value
	$author_link = '';

	// Used as reply_id
	if ( is_numeric( $args ) ) {
		$reply_id = bboss_bbp_get_reply_id( $args );
	} else {
		$reply_id = bboss_bbp_get_reply_id( $r['post_id'] );
	}

	// Reply ID is good
	if ( ! empty( $reply_id ) ) {

		// Get some useful reply information
		$author_url = bboss_bbp_get_reply_author_url( $reply_id );
		$anonymous  = bboss_bbp_is_reply_anonymous( $reply_id );

		// Tweak link title if empty
		if ( empty( $r['link_title'] ) ) {
			/* translators: %s: reply author display name. */
			$link_title = sprintf( empty( $anonymous ) ? __( 'View %s\'s profile', 'buddyboss' ) : __( 'Visit %s\'s website', 'buddyboss' ), bboss_bbp_get_reply_author_display_name( $reply_id ) );

			// Use what was passed if not
		} else {
			$link_title = $r['link_title'];
		}

		// Setup title and author_links array
		$link_title   = ! empty( $link_title ) ? ' title="' . esc_attr( $link_title ) . '"' : '';
		$author_links = array();

		// Get avatar
		if ( 'avatar' === $r['type'] || 'both' === $r['type'] ) {
			if ( bboss_is_active( 'moderation' ) ) {
				add_filter( 'bb_get_blocked_avatar_url', 'bb_moderation_fetch_avatar_url_filter', 10, 3 );
			}
			$author_links['avatar'] = bboss_bbp_get_reply_author_avatar( $reply_id, $r['size'] );
			if ( bboss_is_active( 'moderation' ) ) {
				remove_filter( 'bb_get_blocked_avatar_url', 'bb_moderation_fetch_avatar_url_filter', 10, 3 );
			}
		}

		// Get display name
		if ( 'name' === $r['type'] || 'both' === $r['type'] ) {
			$author_links['name'] = esc_html( bboss_bbp_get_reply_author_display_name( $reply_id ) );
		}

		// Empty array
		$links  = array();
		$sprint = '<span %1$s>%2$s</span>';

		// Wrap each link
		foreach ( $author_links as $link => $link_text ) {
			$link_class = ' class="bbp-author-' . esc_attr( $link ) . '"';
			$links[]    = sprintf( $sprint, $link_class, $link_text );
		}

		// Juggle
		$author_links = $links;
		unset( $links );

		// Filter sections if avatar size is 1 or type is name else assign the author links array itself. Added condition not to show verified badges on avatar.
		if ( 1 == $r['size'] || 'name' === $r['type'] ) {
			$sections = apply_filters( 'bbp_get_reply_author_links', $author_links, $r, $args );
		} else {
			$sections = $author_links;
		}

		// Assemble sections into author link
		$author_link = implode( $r['sep'], $sections );

		// Only wrap in link if profile exists
		if ( empty( $anonymous ) && bboss_bbp_user_has_profile( bboss_bbp_get_reply_author_id( $reply_id ) ) ) {
			// Through the shared helper rather than a hard-coded attribute so a
			// suspended, blocked or blocking author gets no hover trigger here,
			// matching the Recent Replies widget and every other swept surface.
			$bb_hp_attr  = bboss_get_hover_card_profile_attr( bboss_bbp_get_reply_author_id( $reply_id ) );
			$author_link = sprintf( '<a href="%1$s"%2$s%3$s%5$s>%4$s</a>', esc_url( $author_url ), $link_title, ' class="bbp-author-link"', $author_link, $bb_hp_attr );
		}

		// Role is not linked
		if ( true === $r['show_role'] ) {
			$author_link .= bboss_bbp_get_reply_author_role( array( 'reply_id' => $reply_id ) );
		}
	}

	// Filter & return
	return apply_filters( 'bbp_get_reply_author_link', $author_link, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_link' ) && ! function_exists( 'bbp_get_reply_author_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_link() instead.
	 */
	function bbp_get_reply_author_link( $args = '' ) {
		return bboss_bbp_get_reply_author_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the author url of the reply
 *
 * @since bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_author_url() To get the reply author url
 */
function bboss_bbp_reply_author_url( $reply_id = 0 ) {
	echo esc_url( bboss_bbp_get_reply_author_url( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_url' ) && ! function_exists( 'bbp_reply_author_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_url()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_url() instead.
	 */
	function bbp_reply_author_url( $reply_id = 0 ) {
		return bboss_bbp_reply_author_url( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the author url of the reply
 *
 * @since                          bbPress (r2667)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Author URL of the reply
 * @uses                           bboss_bbp_get_reply_id() To get the reply id
 * @uses                           bboss_bbp_is_reply_anonymous() To check if the reply is by an anonymous
 *                                 user
 * @uses                           bboss_bbp_user_has_profile() To check if the user has a profile
 * @uses                           bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                           bboss_bbp_get_user_profile_url() To get the user profile url
 * @uses                           get_post_meta() To get the anonymous poster's website url
 * @uses                           apply_filters() Calls bbp_get_reply_author_url with the author
 *                                 url & reply id
 */
function bboss_bbp_get_reply_author_url( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// Check for anonymous user or non-existant user
	if ( ! bboss_bbp_is_reply_anonymous( $reply_id ) && bboss_bbp_user_has_profile( bboss_bbp_get_reply_author_id( $reply_id ) ) ) {
		$author_url = bboss_bbp_get_user_profile_url( bboss_bbp_get_reply_author_id( $reply_id ) );
	} else {
		$author_url = get_post_meta( $reply_id, '_bbp_anonymous_website', true );
		if ( empty( $author_url ) ) {
			$author_url = '';
		}
	}

	return apply_filters( 'bbp_get_reply_author_url', $author_url, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_url' ) && ! function_exists( 'bbp_get_reply_author_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_url() instead.
	 */
	function bbp_get_reply_author_url( $reply_id = 0 ) {
		return bboss_bbp_get_reply_author_url( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reply author email address
 *
 * @since bbPress (r3445)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_author_email() To get the reply author email
 */
function bboss_bbp_reply_author_email( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_author_email( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_email' ) && ! function_exists( 'bbp_reply_author_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_email()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_email() instead.
	 */
	function bbp_reply_author_email( $reply_id = 0 ) {
		return bboss_bbp_reply_author_email( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the reply author email address
 *
 * @since                          bbPress (r3445)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Reply author email address
 * @uses                           bboss_bbp_is_reply_anonymous() To check if the reply is by an anonymous
 *                                 user
 * @uses                           bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                           get_userdata() To get the user data
 * @uses                           get_post_meta() To get the anonymous poster's website email
 * @uses                           apply_filters() Calls bbp_get_reply_author_email with the author
 *                                 email & reply id
 * @uses                           bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_author_email( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// Not anonymous
	if ( ! bboss_bbp_is_reply_anonymous( $reply_id ) ) {

		// Use reply author email address
		$user_id      = bboss_bbp_get_reply_author_id( $reply_id );
		$user         = get_userdata( $user_id );
		$author_email = ! empty( $user->user_email ) ? $user->user_email : '';

		// Anonymous
	} else {

		// Get email from post meta
		$author_email = get_post_meta( $reply_id, '_bbp_anonymous_email', true );

		// Sanity check for missing email address
		if ( empty( $author_email ) ) {
			$author_email = '';
		}
	}

	return apply_filters( 'bbp_get_reply_author_email', $author_email, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_email' ) && ! function_exists( 'bbp_get_reply_author_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_email()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_email() instead.
	 */
	function bbp_get_reply_author_email( $reply_id = 0 ) {
		return bboss_bbp_get_reply_author_email( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reply author role
 *
 * @since bbPress (r3860)
 *
 * @param array $args Optional.
 *
 * @uses  bboss_bbp_get_reply_author_role() To get the reply author role
 */
function bboss_bbp_reply_author_role( $args = array() ) {
	echo wp_kses_post( bboss_bbp_get_reply_author_role( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_author_role' ) && ! function_exists( 'bbp_reply_author_role' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_author_role()}.
	 *
	 * @deprecated Use bboss_bbp_reply_author_role() instead.
	 */
	function bbp_reply_author_role( $args = array() ) {
		return bboss_bbp_reply_author_role( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the reply author role
 *
 * @since                 bbPress (r3860)
 *
 * @param array $args Optional.
 *
 * @return string Reply author role
 * @uses                  bboss_bbp_get_user_display_role() To get the user display role
 * @uses                  bboss_bbp_get_reply_author_id() To get the reply author id
 * @uses                  apply_filters() Calls bbp_get_reply_author_role with the author
 *                        role & args
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_author_role( $args = array() ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'reply_id' => 0,
			'class'    => 'bbp-author-role',
			'before'   => '',
			'after'    => '',
		),
		'get_reply_author_role'
	);

	$reply_id    = bboss_bbp_get_reply_id( $r['reply_id'] );
	$role        = bboss_bbp_get_user_display_role( bboss_bbp_get_reply_author_id( $reply_id ) );
	$author_role = sprintf( '%1$s<div class="%2$s">%3$s</div>%4$s', $r['before'], esc_attr( $r['class'] ), esc_html( $role ), $r['after'] );

	return apply_filters( 'bbp_get_reply_author_role', $author_role, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_author_role' ) && ! function_exists( 'bbp_get_reply_author_role' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_author_role()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_author_role() instead.
	 */
	function bbp_get_reply_author_role( $args = array() ) {
		return bboss_bbp_get_reply_author_role( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the topic title a reply belongs to
 *
 * @since bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_topic_title() To get the reply topic title
 */
function bboss_bbp_reply_topic_title( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_topic_title( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_topic_title' ) && ! function_exists( 'bbp_reply_topic_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_topic_title()}.
	 *
	 * @deprecated Use bboss_bbp_reply_topic_title() instead.
	 */
	function bbp_reply_topic_title( $reply_id = 0 ) {
		return bboss_bbp_reply_topic_title( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the topic title a reply belongs to
 *
 * @since                 bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Reply's topic's title
 * @uses                  bboss_bbp_get_reply_topic_id() To get the reply topic id
 * @uses                  bboss_bbp_get_topic_title() To get the reply topic title
 * @uses                  apply_filters() Calls 'bbp_get_reply_topic_title' with the
 *                        topic title and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_topic_title( $reply_id = 0 ) {
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	$topic_id = bboss_bbp_get_reply_topic_id( $reply_id );

	return apply_filters( 'bbp_get_reply_topic_title', bboss_bbp_get_topic_title( $topic_id ), $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_topic_title' ) && ! function_exists( 'bbp_get_reply_topic_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_topic_title()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_topic_title() instead.
	 */
	function bbp_get_reply_topic_title( $reply_id = 0 ) {
		return bboss_bbp_get_reply_topic_title( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the topic id a reply belongs to
 *
 * @since bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_topic_id() To get the reply topic id
 */
function bboss_bbp_reply_topic_id( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_topic_id( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_topic_id' ) && ! function_exists( 'bbp_reply_topic_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_topic_id()}.
	 *
	 * @deprecated Use bboss_bbp_reply_topic_id() instead.
	 */
	function bbp_reply_topic_id( $reply_id = 0 ) {
		return bboss_bbp_reply_topic_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the topic id a reply belongs to
 *
 * @since                 bbPress (r2553)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return int Reply's topic id
 * @uses                  get_post_meta() To get the reply topic id from meta
 * @uses                  bboss_bbp_get_topic_id() To get the topic id
 * @uses                  apply_filters() Calls 'bbp_get_reply_topic_id' with the topic
 *                        id and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_topic_id( $reply_id = 0 ) {

	// Assume there is no topic id
	$topic_id = 0;

	// Check that reply_id is valid
	if ( $reply_id = bboss_bbp_get_reply_id( $reply_id ) ) {

		// Get topic_id from reply
		if ( $topic_id = get_post_meta( $reply_id, '_bbp_topic_id', true ) ) {

			// Validate the topic_id
			$topic_id = bboss_bbp_get_topic_id( $topic_id );
		}
	}

	return (int) apply_filters( 'bbp_get_reply_topic_id', $topic_id, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_topic_id' ) && ! function_exists( 'bbp_get_reply_topic_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_topic_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_topic_id() instead.
	 */
	function bbp_get_reply_topic_id( $reply_id = 0 ) {
		return bboss_bbp_get_reply_topic_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the forum id a reply belongs to
 *
 * @since bbPress (r2679)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_forum_id() To get the reply forum id
 */
function bboss_bbp_reply_forum_id( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_forum_id( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_forum_id' ) && ! function_exists( 'bbp_reply_forum_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_forum_id()}.
	 *
	 * @deprecated Use bboss_bbp_reply_forum_id() instead.
	 */
	function bbp_reply_forum_id( $reply_id = 0 ) {
		return bboss_bbp_reply_forum_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the forum id a reply belongs to
 *
 * @since                 bbPress (r2679)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return int Reply's forum id
 * @uses                  get_post_meta() To get the reply forum id
 * @uses                  apply_filters() Calls 'bbp_get_reply_forum_id' with the forum
 *                        id and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_forum_id( $reply_id = 0 ) {

	// Assume there is no forum
	$forum_id = 0;

	// Check that reply_id is valid
	if ( $reply_id = bboss_bbp_get_reply_id( $reply_id ) ) {

		// Get forum_id from reply
		if ( $forum_id = get_post_meta( $reply_id, '_bbp_forum_id', true ) ) {

			// Validate the forum_id
			$forum_id = bboss_bbp_get_forum_id( $forum_id );
		}
	}

	return (int) apply_filters( 'bbp_get_reply_forum_id', $forum_id, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_forum_id' ) && ! function_exists( 'bbp_get_reply_forum_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_forum_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_forum_id() instead.
	 */
	function bbp_get_reply_forum_id( $reply_id = 0 ) {
		return bboss_bbp_get_reply_forum_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reply's ancestor reply id
 *
 * @since bbPress (r4944)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_ancestor_id() To get the reply's ancestor id
 */
function bboss_bbp_reply_ancestor_id( $reply_id = 0 ) {
	echo esc_attr( bboss_bbp_get_reply_ancestor_id( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_ancestor_id' ) && ! function_exists( 'bbp_reply_ancestor_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_ancestor_id()}.
	 *
	 * @deprecated Use bboss_bbp_reply_ancestor_id() instead.
	 */
	function bbp_reply_ancestor_id( $reply_id = 0 ) {
		return bboss_bbp_reply_ancestor_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the reply's ancestor reply id
 *
 * @since bbPress (r4944)
 *
 * @param in $reply_id Reply id
 *
 * @uses  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_ancestor_id( $reply_id = 0 ) {

	// Validation
	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	if ( empty( $reply_id ) ) {
		return false;
	}

	// Find highest reply ancestor
	$ancestor_id = $reply_id;
	while ( $parent_id = bboss_bbp_get_reply_to( $ancestor_id ) ) {
		if ( empty( $parent_id ) || ( $parent_id === $ancestor_id ) || ( bboss_bbp_get_reply_topic_id( $reply_id ) === $parent_id ) || ( $parent_id === $reply_id ) ) {
			break;
		}
		$ancestor_id = $parent_id;
	}

	return (int) $ancestor_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_ancestor_id' ) && ! function_exists( 'bbp_get_reply_ancestor_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_ancestor_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_ancestor_id() instead.
	 */
	function bbp_get_reply_ancestor_id( $reply_id = 0 ) {
		return bboss_bbp_get_reply_ancestor_id( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reply to id of a reply
 *
 * @since bbPress (r4944)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_to() To get the reply to id
 */
function bboss_bbp_reply_to( $reply_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_to( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_to' ) && ! function_exists( 'bbp_reply_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_to()}.
	 *
	 * @deprecated Use bboss_bbp_reply_to() instead.
	 */
	function bbp_reply_to( $reply_id = 0 ) {
		return bboss_bbp_reply_to( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the reply to id of a reply
 *
 * @since                 bbPress (r4944)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return int Reply's reply to id
 * @uses                  get_post_meta() To get the reply to id
 * @uses                  apply_filters() Calls 'bbp_get_reply_to' with the reply to id and
 *                        reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_to( $reply_id = 0 ) {

	// Assume there is no reply_to set
	$reply_to = 0;

	// Check that reply_id is valid
	$reply_id = bboss_bbp_get_reply_id( $reply_id );

	// Get reply_to value
	if ( ! empty( $reply_id ) ) {
		$reply_to = (int) get_post_meta( $reply_id, '_bbp_reply_to', true );
	}

	return (int) apply_filters( 'bbp_get_reply_to', $reply_to, $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_to' ) && ! function_exists( 'bbp_get_reply_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_to()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_to() instead.
	 */
	function bbp_get_reply_to( $reply_id = 0 ) {
		return bboss_bbp_get_reply_to( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the link for the reply to
 *
 * @since bbPress (r4944)
 *
 * @param array $args
 *
 * @uses  bboss_bbp_get_reply_to_link() To get the reply to link
 */
function bboss_bbp_reply_to_link( $args = array() ) {
	echo bboss_bbp_get_reply_to_link( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link markup built with esc_url()/esc_attr(); wp_kses_post() strips its onclick handler.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_to_link' ) && ! function_exists( 'bbp_reply_to_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_to_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_to_link() instead.
	 */
	function bbp_reply_to_link( $args = array() ) {
		return bboss_bbp_reply_to_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the link for a reply to a reply
 *
 * @since                 bbPress (r4944)
 *
 * @param array $args Arguments
 *
 * @return string Link for a reply to a reply
 * @uses                  bboss_bbp_get_reply_id() To validate the reply id
 * @uses                  bboss_bbp_get_reply() To get the reply
 * @uses                  apply_filters() Calls 'bbp_get_reply_to_link' with the formatted link,
 *                        the arguments array, and the reply
 * @uses                  bboss_bbp_current_user_can_access_create_reply_form() To check permissions
 */
function bboss_bbp_get_reply_to_link( $args = array() ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'          => 0,
			'link_before' => '',
			'link_after'  => '',
			'reply_text'  => __( 'Reply', 'buddyboss' ),
			'depth'       => 0,
			'add_below'   => 'post',
			'respond_id'  => 'new-reply-' . bboss_bbp_get_topic_id(),
		),
		'get_reply_to_link'
	);

	// Get the reply to use it's ID and post_parent
	$reply = bboss_bbp_get_reply( bboss_bbp_get_reply_id( (int) $r['id'] ) );

	// Bail if no reply or user cannot reply
	if ( empty( $reply ) || ! bboss_bbp_current_user_can_access_create_reply_form() ) {
		return;
	}

	// Build the URI and return value
	$uri = remove_query_arg( array( 'bbp_reply_to' ) );
	$uri = add_query_arg( array( 'bbp_reply_to' => $reply->ID ), bboss_bbp_get_topic_permalink( bboss_bbp_get_reply_topic_id( $reply->ID ) ) );
	$uri = wp_nonce_url( $uri, 'respond_id_' . $reply->ID );
	$uri = $uri . '#new-post';

	// Only add onclick if replies are threaded
	if ( bboss_bbp_thread_replies() ) {

		// Array of classes to pass to moveForm
		$move_form = array(
			$r['add_below'] . '-' . $reply->ID,
			$reply->ID,
			$r['respond_id'],
			$reply->post_parent,
		);

		// Build the onclick
		$onclick = ' onclick="return addReply.moveForm(\'' . implode( "','", $move_form ) . '\');"';

		// No onclick if replies are not threaded
	} else {
		$onclick = '';
	}

	// Add $uri to the array, to be passed through the filter
	$r['uri'] = $uri;
	$retval   = $r['link_before'] . '<a href="' . esc_url( $r['uri'] ) . '" class="bbp-reply-to-link" data-balloon=" ' . esc_html__( 'Reply', 'buddyboss' ) . ' " data-balloon-pos="up" ' . $onclick . '><i class="bb-icon-l bb-icon-reply"></i><span class="bb-forum-reply-text">' . esc_html( $r['reply_text'] ) . '</span></a>' . $r['link_after'];

	return apply_filters( 'bbp_get_reply_to_link', $retval, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_to_link' ) && ! function_exists( 'bbp_get_reply_to_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_to_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_to_link() instead.
	 */
	function bbp_get_reply_to_link( $args = array() ) {
		return bboss_bbp_get_reply_to_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the reply to a reply cancellation link
 *
 * @since bbPress (r4944)
 *
 * @uses  bboss_bbp_get_cancel_reply_to_link() To get the reply cancellation link
 */
function bboss_bbp_cancel_reply_to_link( $text = '' ) {
	echo bboss_bbp_get_cancel_reply_to_link( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link markup built with esc_url()/esc_attr(); wp_kses_post() strips its onclick handler.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_cancel_reply_to_link' ) && ! function_exists( 'bbp_cancel_reply_to_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_cancel_reply_to_link()}.
	 *
	 * @deprecated Use bboss_bbp_cancel_reply_to_link() instead.
	 */
	function bbp_cancel_reply_to_link( $text = '' ) {
		return bboss_bbp_cancel_reply_to_link( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the cancellation link for a reply to a reply
 *
 * @since                 bbPress (r4944)
 *
 * @param string $text The cancel text
 *
 * @return string The cancellation link
 * @uses                  apply_filters() Calls 'bbp_get_cancel_reply_to_link' with the cancellation
 *                        link and the cancel text
 */
function bboss_bbp_get_cancel_reply_to_link( $text = '' ) {

	// Bail if not hierarchical or editing a reply
	if ( ! bboss_bbp_thread_replies() || bboss_bbp_is_reply_edit() ) {
		return;
	}

	// Set default text
	if ( empty( $text ) ) {
		$text = __( 'Cancel', 'buddyboss' );
	}

	$reply_to = isset( $_GET['bbp_reply_to'] ) ? (int) $_GET['bbp_reply_to'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only builds the cancel link.

	// Set visibility
	$style  = ! empty( $reply_to ) ? '' : ' style="display:none;"';
	$link   = remove_query_arg( array( 'bbp_reply_to', '_wpnonce' ) ) . '#post-' . $reply_to;
	$retval = '<a rel="nofollow" id="bbp-cancel-reply-to-link" href="' . esc_url( $link ) . '"' . $style . '>' . esc_html( $text ) . '</a>';

	return apply_filters( 'bbp_get_cancel_reply_to_link', $retval, $link, $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_cancel_reply_to_link' ) && ! function_exists( 'bbp_get_cancel_reply_to_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_cancel_reply_to_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_cancel_reply_to_link() instead.
	 */
	function bbp_get_cancel_reply_to_link( $text = '' ) {
		return bboss_bbp_get_cancel_reply_to_link( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the numeric position of a reply within a topic
 *
 * @since bbPress (r2984)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $topic_id Optional. Topic id
 *
 * @uses  bboss_bbp_get_reply_position() To get the reply position
 */
function bboss_bbp_reply_position( $reply_id = 0, $topic_id = 0 ) {
	echo esc_html( bboss_bbp_get_reply_position( $reply_id, $topic_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_position' ) && ! function_exists( 'bbp_reply_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_position()}.
	 *
	 * @deprecated Use bboss_bbp_reply_position() instead.
	 */
	function bbp_reply_position( $reply_id = 0, $topic_id = 0 ) {
		return bboss_bbp_reply_position( $reply_id, $topic_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the numeric position of a reply within a topic
 *
 * @since                 bbPress (r2984)
 *
 * @param int $reply_id Optional. Reply id
 * @param int $topic_id Optional. Topic id
 *
 * @return int Reply position
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 * @uses                  bboss_bbp_get_reply_topic_id() Get the topic id of the reply id
 * @uses                  bboss_bbp_get_topic_reply_count() To get the topic reply count
 * @uses                  bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses                  bboss_bbp_get_reply_position_raw() To get calculate the reply position
 * @uses                  bboss_bbp_update_reply_position() To update the reply position
 * @uses                  bboss_bbp_show_lead_topic() Bump the count if lead topic is included
 * @uses                  apply_filters() Calls 'bbp_get_reply_position' with the reply
 *                        position, reply id and topic id
 */
function bboss_bbp_get_reply_position( $reply_id = 0, $topic_id = 0 ) {

	// Get required data
	$reply_id       = bboss_bbp_get_reply_id( $reply_id );
	$reply_position = get_post_field( 'menu_order', $reply_id );

	// Reply doesn't have a position so get the raw value
	if ( empty( $reply_position ) ) {
		$topic_id = ! empty( $topic_id ) ? bboss_bbp_get_topic_id( $topic_id ) : bboss_bbp_get_reply_topic_id( $reply_id );

		// Post is not the topic
		if ( $reply_id !== $topic_id ) {
			$reply_position = bboss_bbp_get_reply_position_raw( $reply_id, $topic_id );

			// Update the reply position in the posts table so we'll never have
			// to hit the DB again.
			if ( ! empty( $reply_position ) ) {
				bboss_bbp_update_reply_position( $reply_id, $reply_position );
			}

			// Topic's position is always 0
		} else {
			$reply_position = 0;
		}
	}

	// Bump the position by one if the lead topic is in the replies loop
	if ( ! bboss_bbp_show_lead_topic() ) {
		$reply_position ++;
	}

	return (int) apply_filters( 'bbp_get_reply_position', $reply_position, $reply_id, $topic_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_position' ) && ! function_exists( 'bbp_get_reply_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_position()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_position() instead.
	 */
	function bbp_get_reply_position( $reply_id = 0, $topic_id = 0 ) {
		return bboss_bbp_get_reply_position( $reply_id, $topic_id );
	}
}
// @bbwt-com-end compat-layer


/** Reply Admin Links *********************************************************/

/**
 * Output admin links for reply
 *
 * @since bbPress (r2667)
 *
 * @param array $args See {@link bboss_bbp_get_reply_admin_links()}
 *
 * @uses  bboss_bbp_get_reply_admin_links() To get the reply admin links
 */
function bboss_bbp_reply_admin_links( $args = array() ) {
	echo bboss_bbp_get_reply_admin_links( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- admin links built with esc_url()/esc_attr(); they include the reply-to link whose onclick handler wp_kses_post() strips.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_admin_links' ) && ! function_exists( 'bbp_reply_admin_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_admin_links()}.
	 *
	 * @deprecated Use bboss_bbp_reply_admin_links() instead.
	 */
	function bbp_reply_admin_links( $args = array() ) {
		return bboss_bbp_reply_admin_links( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return admin links for reply
 *
 * @since                    bbPress (r2667)
 *
 * @param array $args This function supports these arguments:
 *                    - id: Optional. Reply id
 *                    - before: HTML before the links. Defaults to
 *                    '<span class="bbp-admin-links">'
 *                    - after: HTML after the links. Defaults to '</span>'
 *                    - sep: Separator. Defaults to ' | '
 *                    - links: Array of the links to display. By default, edit, trash,
 *                    spam, reply move, and topic split links are displayed
 *
 * @return string Reply admin links
 * @uses                     bboss_bbp_is_topic() To check if it's the topic page
 * @uses                     bboss_bbp_is_reply() To check if it's the reply page
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 * @uses                     bboss_bbp_get_reply_edit_link() To get the reply edit link
 * @uses                     bboss_bbp_get_reply_trash_link() To get the reply trash link
 * @uses                     bboss_bbp_get_reply_spam_link() To get the reply spam link
 * @uses                     bboss_bbp_get_reply_move_link() To get the reply move link
 * @uses                     bboss_bbp_get_topic_split_link() To get the topic split link
 * @uses                     current_user_can() To check if the current user can edit or
 *                           delete the reply
 * @uses                     apply_filters() Calls 'bbp_get_reply_admin_links' with the
 *                           reply admin links and args
 */
function bboss_bbp_get_reply_admin_links( $args = array() ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'     => 0,
			'before' => '<span class="bbp-admin-links">',
			'after'  => '</span>',
			'sep'    => ' | ',
			'links'  => array(),
		),
		'get_reply_admin_links'
	);

	$r['id'] = bboss_bbp_get_reply_id( (int) $r['id'] );

	// If post is a topic, return the topic admin links instead
	if ( bboss_bbp_is_topic( $r['id'] ) ) {
		return bboss_bbp_get_topic_admin_links( $args );
	}

	// If post is not a reply, return
	if ( ! bboss_bbp_is_reply( $r['id'] ) ) {
		return;
	}

	// If topic is trashed, do not show admin links
	if ( bboss_bbp_is_topic_trash( bboss_bbp_get_reply_topic_id( $r['id'] ) ) ) {
		return;
	}

	// If no links were passed, default to the standard
	if ( empty( $r['links'] ) ) {
		$r['links'] = apply_filters(
			'bbp_reply_admin_links',
			array(
				'edit'  => bboss_bbp_get_reply_edit_link( $r ),
				'move'  => bboss_bbp_get_reply_move_link( $r ),
				'split' => bboss_bbp_get_topic_split_link( $r ),
				'trash' => bboss_bbp_get_reply_trash_link( $r ),
				'spam'  => bboss_bbp_get_reply_spam_link( $r ),
				'reply' => bboss_bbp_get_reply_to_link( $r ),
			),
			$r['id']
		);
	}

	if ( bboss_is_active( 'moderation' ) ) {
		$r['links']['report'] = bboss_bbp_get_reply_report_link( $r );
	}

	// See if links need to be unset
	$reply_status = bboss_bbp_get_reply_status( $r['id'] );
	if ( in_array( $reply_status, array( bboss_bbp_get_spam_status_id(), bboss_bbp_get_trash_status_id() ) ) ) {

		// Spam link shouldn't be visible on trashed topics
		if ( bboss_bbp_get_trash_status_id() === $reply_status ) {
			unset( $r['links']['spam'] );

			// Trash link shouldn't be visible on spam topics
		} elseif ( bboss_bbp_get_spam_status_id() === $reply_status ) {
			unset( $r['links']['trash'] );
		}
	}

	// Process the admin links
	$links  = implode( $r['sep'], array_filter( $r['links'] ) );
	$retval = $r['before'] . $links . $r['after'];

	return apply_filters( 'bbp_get_reply_admin_links', $retval, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_admin_links' ) && ! function_exists( 'bbp_get_reply_admin_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_admin_links()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_admin_links() instead.
	 */
	function bbp_get_reply_admin_links( $args = array() ) {
		return bboss_bbp_get_reply_admin_links( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the edit link of the reply
 *
 * @since bbPress (r2740)
 *
 * @param mixed $args See {@link bboss_bbp_get_reply_edit_link()}
 *
 * @uses  bboss_bbp_get_reply_edit_link() To get the reply edit link
 */
function bboss_bbp_reply_edit_link( $args = '' ) {
	echo wp_kses_post( bboss_bbp_get_reply_edit_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_edit_link' ) && ! function_exists( 'bbp_reply_edit_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_edit_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_edit_link() instead.
	 */
	function bbp_reply_edit_link( $args = '' ) {
		return bboss_bbp_reply_edit_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the edit link of the reply
 *
 * @since                    bbPress (r2740)
 *
 * @param mixed $args This function supports these arguments:
 *                    - id: Reply id
 *                    - link_before: HTML before the link
 *                    - link_after: HTML after the link
 *                    - edit_text: Edit text. Defaults to 'Edit'
 *
 * @return string Reply edit link
 * @uses                     bboss_bbp_get_reply() To get the reply
 * @uses                     current_user_can() To check if the current user can edit the
 *                           reply
 * @uses                     bboss_bbp_get_reply_edit_url() To get the reply edit url
 * @uses                     apply_filters() Calls 'bbp_get_reply_edit_link' with the reply
 *                           edit link and args
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_edit_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'          => 0,
			'link_before' => '',
			'link_after'  => '',
			'edit_text'   => esc_html__( 'Edit', 'buddyboss' ),
		),
		'get_reply_edit_link'
	);

	$reply = bboss_bbp_get_reply( bboss_bbp_get_reply_id( (int) $r['id'] ) );

	// Bypass check if user has caps
	if ( ! current_user_can( 'edit_others_replies' ) ) {

		// User cannot edit or it is past the lock time
		if ( empty( $reply ) || ! current_user_can( 'edit_reply', $reply->ID ) || bboss_bbp_past_edit_lock( $reply->post_date_gmt ) ) {
			return;
		}
	}

	// Get uri
	$uri = bboss_bbp_get_reply_edit_url( $r['id'] );

	// Bail if no uri
	if ( empty( $uri ) ) {
		return;
	}

	$retval = $r['link_before'] . '<a href="' . esc_url( $uri ) . '" class="bbp-reply-edit-link">' . $r['edit_text'] . '</a>' . $r['link_after'];

	return apply_filters( 'bbp_get_reply_edit_link', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_edit_link' ) && ! function_exists( 'bbp_get_reply_edit_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_edit_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_edit_link() instead.
	 */
	function bbp_get_reply_edit_link( $args = '' ) {
		return bboss_bbp_get_reply_edit_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output URL to the reply edit page
 *
 * @since bbPress (r2753)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @uses  bboss_bbp_get_reply_edit_url() To get the reply edit url
 */
function bboss_bbp_reply_edit_url( $reply_id = 0 ) {
	echo esc_url( bboss_bbp_get_reply_edit_url( $reply_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_edit_url' ) && ! function_exists( 'bbp_reply_edit_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_edit_url()}.
	 *
	 * @deprecated Use bboss_bbp_reply_edit_url() instead.
	 */
	function bbp_reply_edit_url( $reply_id = 0 ) {
		return bboss_bbp_reply_edit_url( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return URL to the reply edit page
 *
 * @since                 bbPress (r2753)
 *
 * @param int $reply_id Optional. Reply id
 *
 * @return string Reply edit url
 * @uses                  bboss_bbp_get_reply() To get the reply
 * @uses                  bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses                  add_query_arg() To add custom args to the url
 * @uses                  apply_filters() Calls 'bbp_get_reply_edit_url' with the edit
 *                        url and reply id
 * @uses                  bboss_bbp_get_reply_id() To get the reply id
 */
function bboss_bbp_get_reply_edit_url( $reply_id = 0 ) {

	$reply = bboss_bbp_get_reply( bboss_bbp_get_reply_id( $reply_id ) );
	if ( empty( $reply ) ) {
		return;
	}

	$reply_link = bboss_bbp_remove_view_all( bboss_bbp_get_reply_permalink( $reply_id ) );

	// Pretty permalinks
	if ( false === strpos( $reply_link, '?' ) ) {
		$url = trailingslashit( $reply_link ) . bboss_bbp_get_edit_slug();
		$url = user_trailingslashit( $url );

		// Unpretty permalinks
	} else {
		$url = add_query_arg(
			array(
				bboss_bbp_get_reply_post_type() => $reply->post_name,
				bboss_bbp_get_edit_rewrite_id() => '1'
			),
			$reply_link
		);
	}

	// Maybe add view all
	$url = bboss_bbp_add_view_all( $url );

	return apply_filters( 'bbp_get_reply_edit_url', esc_url( $url ), $reply_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_edit_url' ) && ! function_exists( 'bbp_get_reply_edit_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_edit_url()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_edit_url() instead.
	 */
	function bbp_get_reply_edit_url( $reply_id = 0 ) {
		return bboss_bbp_get_reply_edit_url( $reply_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the trash link of the reply
 *
 * @since bbPress (r2740)
 *
 * @param mixed $args See {@link bboss_bbp_get_reply_trash_link()}
 *
 * @uses  bboss_bbp_get_reply_trash_link() To get the reply trash link
 */
function bboss_bbp_reply_trash_link( $args = '' ) {
	echo wp_kses_post( bboss_bbp_get_reply_trash_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_trash_link' ) && ! function_exists( 'bbp_reply_trash_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_trash_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_trash_link() instead.
	 */
	function bbp_reply_trash_link( $args = '' ) {
		return bboss_bbp_reply_trash_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the trash link of the reply
 *
 * @since                    bbPress (r2740)
 *
 * @param mixed $args This function supports these arguments:
 *                    - id: Reply id
 *                    - link_before: HTML before the link
 *                    - link_after: HTML after the link
 *                    - sep: Separator
 *                    - trash_text: Trash text
 *                    - restore_text: Restore text
 *                    - delete_text: Delete text
 *
 * @return string Reply trash link
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 * @uses                     bboss_bbp_get_reply() To get the reply
 * @uses                     current_user_can() To check if the current user can delete the
 *                           reply
 * @uses                     bboss_bbp_is_reply_trash() To check if the reply is trashed
 * @uses                     bboss_bbp_get_reply_status() To get the reply status
 * @uses                     add_query_arg() To add custom args to the url
 * @uses                     wp_nonce_url() To nonce the url
 * @uses                     esc_url() To escape the url
 * @uses                     bboss_bbp_get_reply_edit_url() To get the reply edit url
 * @uses                     apply_filters() Calls 'bbp_get_reply_trash_link' with the reply
 *                           trash link and args
 */
function bboss_bbp_get_reply_trash_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'           => 0,
			'link_before'  => '',
			'link_after'   => '',
			'sep'          => ' | ',
			'trash_text'   => esc_html__( 'Trash', 'buddyboss' ),
			'restore_text' => esc_html__( 'Restore', 'buddyboss' ),
			'delete_text'  => esc_html__( 'Delete', 'buddyboss' ),
		),
		'get_reply_trash_link'
	);

	$actions = array();
	$reply   = bboss_bbp_get_reply( bboss_bbp_get_reply_id( (int) $r['id'] ) );

	if ( empty( $reply ) ) {
		return;
	} elseif ( ! current_user_can( 'delete_reply', $reply->ID ) ) {

		// Is groups component active.
		if ( bboss_is_active( 'groups' ) ) {
			$author_id    = bboss_bbp_get_reply_author_id( $reply->ID );
			$forum_id     = bboss_bbp_get_reply_forum_id( $reply->ID );
			$args         = array( 'author_id' => $author_id, 'forum_id' => $forum_id );
			$allow_delete = bboss_moderator_can_delete_topic_reply( $reply, $args );
			if ( ! $allow_delete ) {
				return;
			}
		} else {
			return;
		}
	}

	if ( bboss_bbp_is_reply_trash( $reply->ID ) ) {
		$actions['untrash'] = '<a title="' . esc_attr__( 'Restore this item from the Trash', 'buddyboss' ) . '" href="' . esc_url(
			wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'bbp_toggle_reply_trash',
						'sub_action' => 'untrash',
						'reply_id'   => $reply->ID,
					)
				),
				'untrash-' . $reply->post_type . '_' . $reply->ID
			)
		) . '" class="bbp-reply-restore-link">' . $r['restore_text'] . '</a>';
	} elseif ( EMPTY_TRASH_DAYS ) {
		$actions['trash'] = '<a title="' . esc_attr__( 'Move this item to the Trash', 'buddyboss' ) . '" href="' . esc_url(
			wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'bbp_toggle_reply_trash',
						'sub_action' => 'trash',
						'reply_id'   => $reply->ID,
					)
				),
				'trash-' . $reply->post_type . '_' . $reply->ID
			)
		) . '" class="bbp-reply-trash-link">' . $r['trash_text'] . '</a>';
	}

	if ( bboss_bbp_is_reply_trash( $reply->ID ) || ! EMPTY_TRASH_DAYS ) {
		$actions['delete'] = '<a title="' . esc_attr__( 'Delete this item permanently', 'buddyboss' ) . '" href="' . esc_url(
			wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'bbp_toggle_reply_trash',
						'sub_action' => 'delete',
						'reply_id'   => $reply->ID,
					)
				),
				'delete-' . $reply->post_type . '_' . $reply->ID
			)
		) . '" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to delete that permanently?', 'buddyboss' ) ) . '\' );" class="bbp-reply-delete-link">' . $r['delete_text'] . '</a>';
	}

	// Process the admin links
	$retval = $r['link_before'] . implode( $r['sep'], $actions ) . $r['link_after'];

	return apply_filters( 'bbp_get_reply_trash_link', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_trash_link' ) && ! function_exists( 'bbp_get_reply_trash_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_trash_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_trash_link() instead.
	 */
	function bbp_get_reply_trash_link( $args = '' ) {
		return bboss_bbp_get_reply_trash_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the spam link of the reply
 *
 * @since bbPress (r2740)
 *
 * @param mixed $args See {@link bboss_bbp_get_reply_spam_link()}
 *
 * @uses  bboss_bbp_get_reply_spam_link() To get the reply spam link
 */
function bboss_bbp_reply_spam_link( $args = '' ) {
	echo wp_kses_post( bboss_bbp_get_reply_spam_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_spam_link' ) && ! function_exists( 'bbp_reply_spam_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_spam_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_spam_link() instead.
	 */
	function bbp_reply_spam_link( $args = '' ) {
		return bboss_bbp_reply_spam_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the spam link of the reply
 *
 * @since                    bbPress (r2740)
 *
 * @param mixed $args This function supports these arguments:
 *                    - id: Reply id
 *                    - link_before: HTML before the link
 *                    - link_after: HTML after the link
 *                    - spam_text: Spam text
 *                    - unspam_text: Unspam text
 *
 * @return string Reply spam link
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 * @uses                     bboss_bbp_get_reply() To get the reply
 * @uses                     current_user_can() To check if the current user can edit the
 *                           reply
 * @uses                     bboss_bbp_is_reply_spam() To check if the reply is marked as spam
 * @uses                     add_query_arg() To add custom args to the url
 * @uses                     wp_nonce_url() To nonce the url
 * @uses                     esc_url() To escape the url
 * @uses                     bboss_bbp_get_reply_edit_url() To get the reply edit url
 * @uses                     apply_filters() Calls 'bbp_get_reply_spam_link' with the reply
 *                           spam link and args
 */
function bboss_bbp_get_reply_spam_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'          => 0,
			'link_before' => '',
			'link_after'  => '',
			'spam_text'   => esc_html__( 'Spam', 'buddyboss' ),
			'unspam_text' => esc_html__( 'Unspam', 'buddyboss' ),
		),
		'get_reply_spam_link'
	);

	$reply = bboss_bbp_get_reply( bboss_bbp_get_reply_id( (int) $r['id'] ) );

	if ( empty( $reply ) || ! current_user_can( 'moderate', $reply->ID ) ) {
		return;
	}

	$display = bboss_bbp_is_reply_spam( $reply->ID ) ? $r['unspam_text'] : $r['spam_text'];
	$uri     = add_query_arg(
		array(
			'action'   => 'bbp_toggle_reply_spam',
			'reply_id' => $reply->ID,
		)
	);
	$uri     = wp_nonce_url( $uri, 'spam-reply_' . $reply->ID );
	$retval  = $r['link_before'] . '<a href="' . esc_url( $uri ) . '" class="bbp-reply-spam-link">' . $display . '</a>' . $r['link_after'];

	return apply_filters( 'bbp_get_reply_spam_link', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_spam_link' ) && ! function_exists( 'bbp_get_reply_spam_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_spam_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_spam_link() instead.
	 */
	function bbp_get_reply_spam_link( $args = '' ) {
		return bboss_bbp_get_reply_spam_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Move reply link
 *
 * Output the move link of the reply
 *
 * @since bbPress (r4521)
 *
 * @param mixed $args See {@link bboss_bbp_get_reply_move_link()}
 *
 * @uses  bboss_bbp_get_reply_move_link() To get the reply move link
 */
function bboss_bbp_reply_move_link( $args = '' ) {
	echo wp_kses_post( bboss_bbp_get_reply_move_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_move_link' ) && ! function_exists( 'bbp_reply_move_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_move_link()}.
	 *
	 * @deprecated Use bboss_bbp_reply_move_link() instead.
	 */
	function bbp_reply_move_link( $args = '' ) {
		return bboss_bbp_reply_move_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get move reply link
 *
 * Return the move link of the reply
 *
 * @since                    bbPress (r4521)
 *
 * @param mixed $args This function supports these arguments:
 *                    - id: Reply id
 *                    - link_before: HTML before the link
 *                    - link_after: HTML after the link
 *                    - move_text: Move text
 *                    - move_title: Move title attribute
 *
 * @return string Reply move link
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 * @uses                     bboss_bbp_get_reply() To get the reply
 * @uses                     current_user_can() To check if the current user can edit the
 *                           topic
 * @uses                     bboss_bbp_get_reply_topic_id() To get the reply topic id
 * @uses                     bboss_bbp_get_reply_edit_url() To get the reply edit url
 * @uses                     add_query_arg() To add custom args to the url
 * @uses                     wp_nonce_url() To nonce the url
 * @uses                     esc_url() To escape the url
 * @uses                     apply_filters() Calls 'bbp_get_reply_move_link' with the reply
 *                           move link and args
 */
function bboss_bbp_get_reply_move_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'          => 0,
			'link_before' => '',
			'link_after'  => '',
			'split_text'  => esc_html__( 'Move', 'buddyboss' ),
			'split_title' => esc_attr__( 'Move this reply', 'buddyboss' ),
		),
		'get_reply_move_link'
	);

	$reply_id = bboss_bbp_get_reply_id( $r['id'] );
	$topic_id = bboss_bbp_get_reply_topic_id( $reply_id );

	if ( empty( $reply_id ) || ! current_user_can( 'moderate', $topic_id ) ) {
		return;
	}

	$uri = add_query_arg(
		array(
			'action'   => 'move',
			'reply_id' => $reply_id,
		),
		bboss_bbp_get_reply_edit_url( $reply_id )
	);

	$retval = $r['link_before'] . '<a href="' . esc_url( $uri ) . '" title="' . $r['split_title'] . '" class="bbp-reply-move-link">' . $r['split_text'] . '</a>' . $r['link_after'];

	return apply_filters( 'bbp_get_reply_move_link', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_move_link' ) && ! function_exists( 'bbp_get_reply_move_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_move_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_move_link() instead.
	 */
	function bbp_get_reply_move_link( $args = '' ) {
		return bboss_bbp_get_reply_move_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Split topic link
 *
 * Output the split link of the topic (but is bundled with each reply)
 *
 * @since bbPress (r2756)
 *
 * @param mixed $args See {@link bboss_bbp_get_topic_split_link()}
 *
 * @uses  bboss_bbp_get_topic_split_link() To get the topic split link
 */
function bboss_bbp_topic_split_link( $args = '' ) {
	echo wp_kses_post( bboss_bbp_get_topic_split_link( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_topic_split_link' ) && ! function_exists( 'bbp_topic_split_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_topic_split_link()}.
	 *
	 * @deprecated Use bboss_bbp_topic_split_link() instead.
	 */
	function bbp_topic_split_link( $args = '' ) {
		return bboss_bbp_topic_split_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get split topic link
 *
 * Return the split link of the topic (but is bundled with each reply)
 *
 * @since                    bbPress (r2756)
 *
 * @param mixed $args This function supports these arguments:
 *                    - id: Reply id
 *                    - link_before: HTML before the link
 *                    - link_after: HTML after the link
 *                    - split_text: Split text
 *                    - split_title: Split title attribute
 *
 * @return string Topic split link
 * @uses                     bboss_bbp_get_reply_id() To get the reply id
 * @uses                     bboss_bbp_get_reply() To get the reply
 * @uses                     current_user_can() To check if the current user can edit the
 *                           topic
 * @uses                     bboss_bbp_get_reply_topic_id() To get the reply topic id
 * @uses                     bboss_bbp_get_topic_edit_url() To get the topic edit url
 * @uses                     add_query_arg() To add custom args to the url
 * @uses                     wp_nonce_url() To nonce the url
 * @uses                     esc_url() To escape the url
 * @uses                     apply_filters() Calls 'bbp_get_topic_split_link' with the topic
 *                           split link and args
 */
function bboss_bbp_get_topic_split_link( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'id'          => 0,
			'link_before' => '',
			'link_after'  => '',
			'split_text'  => esc_html__( 'Split', 'buddyboss' ),
			'split_title' => esc_attr__( 'Split the topic from this reply', 'buddyboss' ),
		),
		'get_topic_split_link'
	);

	$reply_id = bboss_bbp_get_reply_id( $r['id'] );
	$topic_id = bboss_bbp_get_reply_topic_id( $reply_id );

	if ( empty( $reply_id ) || ! current_user_can( 'moderate', $topic_id ) ) {
		return;
	}

	$uri = add_query_arg(
		array(
			'action'   => 'split',
			'reply_id' => $reply_id,
		),
		bboss_bbp_get_topic_edit_url( $topic_id )
	);

	$retval = $r['link_before'] . '<a href="' . esc_url( $uri ) . '" title="' . $r['split_title'] . '" class="bbp-topic-split-link">' . $r['split_text'] . '</a>' . $r['link_after'];

	return apply_filters( 'bbp_get_topic_split_link', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_topic_split_link' ) && ! function_exists( 'bbp_get_topic_split_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_topic_split_link()}.
	 *
	 * @deprecated Use bboss_bbp_get_topic_split_link() instead.
	 */
	function bbp_get_topic_split_link( $args = '' ) {
		return bboss_bbp_get_topic_split_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the row class of a reply
 *
 * @since bbPress (r2678)
 *
 * @param int   $reply_id Optional. Reply ID
 * @param array Extra classes you can pass when calling this function
 *
 * @uses  bboss_bbp_get_reply_class() To get the reply class
 */
function bboss_bbp_reply_class( $reply_id = 0, $classes = array() ) {
	echo bboss_bbp_get_reply_class( $reply_id, $classes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_reply_class' ) && ! function_exists( 'bbp_reply_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_reply_class()}.
	 *
	 * @deprecated Use bboss_bbp_reply_class() instead.
	 */
	function bbp_reply_class( $reply_id = 0, $classes = array() ) {
		return bboss_bbp_reply_class( $reply_id, $classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the row class of a reply
 *
 * @since bbPress (r2678)
 *
 * @param int   $reply_id Optional. Reply ID
 * @param array Extra classes you can pass when calling this function
 *
 * @return string Row class of the reply
 * @uses  bboss_bbp_get_reply_forum_id() To get the reply's forum id
 * @uses  bboss_bbp_get_reply_topic_id() To get the reply's topic id
 * @uses  get_post_class() To get all the classes including ours
 * @uses  apply_filters() Calls 'bbp_get_reply_class' with the classes
 * @uses  bboss_bbp_get_reply_id() To validate the reply id
 */
function bboss_bbp_get_reply_class( $reply_id = 0, $classes = array() ) {
	$bbp       = bboss_forums();
	$reply_id  = bboss_bbp_get_reply_id( $reply_id );
	$count     = isset( $bbp->reply_query->current_post ) ? $bbp->reply_query->current_post : 1;
	$classes   = (array) $classes;
	$classes[] = ( (int) $count % 2 ) ? 'even' : 'odd';
	$classes[] = 'bbp-parent-forum-' . bboss_bbp_get_reply_forum_id( $reply_id );
	$classes[] = 'bbp-parent-topic-' . bboss_bbp_get_reply_topic_id( $reply_id );
	$classes[] = 'bbp-reply-position-' . bboss_bbp_get_reply_position( $reply_id );
	$classes[] = 'user-id-' . bboss_bbp_get_reply_author_id( $reply_id );
	$classes[] = ( bboss_bbp_get_reply_author_id( $reply_id ) === bboss_bbp_get_topic_author_id( bboss_bbp_get_reply_topic_id( $reply_id ) ) ? 'topic-author' : '' );
	$classes   = array_filter( $classes );
	$classes   = get_post_class( $classes, $reply_id );
	$classes   = apply_filters( 'bbp_get_reply_class', $classes, $reply_id );
	$retval    = 'class="' . implode( ' ', $classes ) . '"';

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_reply_class' ) && ! function_exists( 'bbp_get_reply_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_reply_class()}.
	 *
	 * @deprecated Use bboss_bbp_get_reply_class() instead.
	 */
	function bbp_get_reply_class( $reply_id = 0, $classes = array() ) {
		return bboss_bbp_get_reply_class( $reply_id, $classes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the topic pagination count
 *
 * @since bbPress (r2519)
 *
 * @uses  bboss_bbp_get_topic_pagination_count() To get the topic pagination count
 */
function bboss_bbp_topic_pagination_count() {
	echo esc_html( bboss_bbp_get_topic_pagination_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_topic_pagination_count' ) && ! function_exists( 'bbp_topic_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_topic_pagination_count()}.
	 *
	 * @deprecated Use bboss_bbp_topic_pagination_count() instead.
	 */
	function bbp_topic_pagination_count() {
		return bboss_bbp_topic_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the topic pagination count
 *
 * @since                 bbPress (r2519)
 *
 * @return string Topic pagination count
 * @uses                  bboss_bbp_show_lead_topic() Are we showing the topic as a lead?
 * @uses                  apply_filters() Calls 'bbp_get_topic_pagination_count' with the
 *                        pagination count
 * @uses                  bboss_bbp_number_format() To format the number value
 */
function bboss_bbp_get_topic_pagination_count() {
	$bbp = bboss_forums();

	// Define local variable(s)
	$retstr      = '';
	$curr_page   = $bbp->reply_query->paged; // thread_reply
	$total_pages = $bbp->reply_query->total_pages; // total_pages

	if( (int) $total_pages > 1 ) {
		/* translators: 1: current page number, 2: total number of pages. */
		$retstr = sprintf( __( 'Page %1$s of %2$s', 'buddyboss' ), $curr_page, $total_pages );
	}

	// Filter and return
	return apply_filters( 'bbp_get_topic_pagination_count', esc_html( $retstr ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_topic_pagination_count' ) && ! function_exists( 'bbp_get_topic_pagination_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_topic_pagination_count()}.
	 *
	 * @deprecated Use bboss_bbp_get_topic_pagination_count() instead.
	 */
	function bbp_get_topic_pagination_count() {
		return bboss_bbp_get_topic_pagination_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output topic pagination links
 *
 * @since bbPress (r2519)
 *
 * @uses  bboss_bbp_get_topic_pagination_links() To get the topic pagination links
 */
function bboss_bbp_topic_pagination_links() {
	echo wp_kses_post( bboss_bbp_get_topic_pagination_links() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_topic_pagination_links' ) && ! function_exists( 'bbp_topic_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_topic_pagination_links()}.
	 *
	 * @deprecated Use bboss_bbp_topic_pagination_links() instead.
	 */
	function bbp_topic_pagination_links() {
		return bboss_bbp_topic_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return topic pagination links
 *
 * @since                 bbPress (r2519)
 *
 * @return string Topic pagination links
 * @uses                  apply_filters() Calls 'bbp_get_topic_pagination_links' with the
 *                        pagination links
 */
function bboss_bbp_get_topic_pagination_links() {
	$bbp = bboss_forums();

	if ( ! isset( $bbp->reply_query->pagination_links ) || empty( $bbp->reply_query->pagination_links ) ) {
		return false;
	}

	return apply_filters( 'bbp_get_topic_pagination_links', $bbp->reply_query->pagination_links );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_topic_pagination_links' ) && ! function_exists( 'bbp_get_topic_pagination_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_topic_pagination_links()}.
	 *
	 * @deprecated Use bboss_bbp_get_topic_pagination_links() instead.
	 */
	function bbp_get_topic_pagination_links() {
		return bboss_bbp_get_topic_pagination_links();
	}
}
// @bbwt-com-end compat-layer


/** Forms *********************************************************************/

/**
 * Output the value of reply content field
 *
 * @since bbPress (r31301)
 *
 * @uses  bboss_bbp_get_form_reply_content() To get value of reply content field
 */
function bboss_bbp_form_reply_content() {
	echo bboss_bbp_get_form_reply_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the getter's own esc_attr()/esc_textarea() filter.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_form_reply_content' ) && ! function_exists( 'bbp_form_reply_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_form_reply_content()}.
	 *
	 * @deprecated Use bboss_bbp_form_reply_content() instead.
	 */
	function bbp_form_reply_content() {
		return bboss_bbp_form_reply_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the value of reply content field
 *
 * @since bbPress (r31301)
 *
 * @return string Value of reply content field
 * @uses  apply_filters() Calls 'bbp_get_form_reply_content' with the content
 * @uses  bboss_bbp_is_reply_edit() To check if it's the reply edit page
 */
function bboss_bbp_get_form_reply_content() {

	// Get _POST data
	if ( bboss_bbp_is_post_request() && isset( $_POST['bbp_reply_content'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only re-fills the form after a failed submit, nothing is saved.
		$reply_content = stripslashes( bboss_sanitize_posted_content( $_POST['bbp_reply_content'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- unslashed by stripslashes(); only re-displayed, escaped by the esc_textarea filter on bbp_get_form_reply_content; read-only; only re-fills the form after a failed submit, nothing is saved.

		// Remove unintentional empty paragraph coming from the medium editor when only link preview.
		if ( preg_match('/^(<p><br><\/p>|<p><br \/><\/p>|<p><\/p>|<p><br\/><\/p>)$/i', $reply_content ) ) {
			$reply_content = '';
		}

		// Get edit data
	} elseif ( bboss_bbp_is_reply_edit() ) {
		$reply_content = bboss_bbp_get_global_post_field( 'post_content', 'raw' );

		// No data
	} else {
		$reply_content = '';
	}

	return apply_filters( 'bbp_get_form_reply_content', $reply_content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_form_reply_content' ) && ! function_exists( 'bbp_get_form_reply_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_form_reply_content()}.
	 *
	 * @deprecated Use bboss_bbp_get_form_reply_content() instead.
	 */
	function bbp_get_form_reply_content() {
		return bboss_bbp_get_form_reply_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the value of the reply to field
 *
 * @since bbPress (r4944)
 *
 * @uses  bboss_bbp_get_form_reply_to() To get value of the reply to field
 */
function bboss_bbp_form_reply_to() {
	echo esc_attr( bboss_bbp_get_form_reply_to() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_form_reply_to' ) && ! function_exists( 'bbp_form_reply_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_form_reply_to()}.
	 *
	 * @deprecated Use bboss_bbp_form_reply_to() instead.
	 */
	function bbp_form_reply_to() {
		return bboss_bbp_form_reply_to();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the value of reply to field
 *
 * @since bbPress (r4944)
 *
 * @return string Value of reply to field
 * @uses  apply_filters() Calls 'bbp_get_form_reply_to' with the reply to
 * @uses  bboss_bbp_get_reply_id() To validate the reply to
 */
function bboss_bbp_get_form_reply_to() {

	// Set initial value
	$reply_to = 0;

	// Get $_REQUEST data
	if ( isset( $_REQUEST['bbp_reply_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only; only re-fills the form after a failed submit, nothing is saved.
		$reply_to = bboss_bbp_validate_reply_to( sanitize_text_field( wp_unslash( $_REQUEST['bbp_reply_to'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by bbp_validate_reply_to() (must be a reply) and returned as an integer; read-only; only re-fills the form after a failed submit, nothing is saved.
	}

	// If empty, get from meta
	if ( empty( $reply_to ) ) {
		$reply_to = bboss_bbp_get_reply_to();
	}

	return (int) apply_filters( 'bbp_get_form_reply_to', $reply_to );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_form_reply_to' ) && ! function_exists( 'bbp_get_form_reply_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_form_reply_to()}.
	 *
	 * @deprecated Use bboss_bbp_get_form_reply_to() instead.
	 */
	function bbp_get_form_reply_to() {
		return bboss_bbp_get_form_reply_to();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output checked value of reply log edit field
 *
 * @since bbPress (r31301)
 *
 * @uses  bboss_bbp_get_form_reply_log_edit() To get the reply log edit value
 */
function bboss_bbp_form_reply_log_edit() {
	echo bboss_bbp_get_form_reply_log_edit(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_form_reply_log_edit' ) && ! function_exists( 'bbp_form_reply_log_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_form_reply_log_edit()}.
	 *
	 * @deprecated Use bboss_bbp_form_reply_log_edit() instead.
	 */
	function bbp_form_reply_log_edit() {
		return bboss_bbp_form_reply_log_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return checked value of reply log edit field
 *
 * @since                 bbPress (r31301)
 *
 * @return string Reply log edit checked value
 * @uses                  apply_filters() Calls 'bbp_get_form_reply_log_edit' with the
 *                        log edit value
 */
function bboss_bbp_get_form_reply_log_edit() {

	// Get _POST data
	if ( bboss_bbp_is_post_request() && isset( $_POST['bbp_log_reply_edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only re-fills the form after a failed submit, nothing is saved.
		$reply_revision = sanitize_text_field( wp_unslash( $_POST['bbp_log_reply_edit'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- only compared with checked() in the return below; read-only; only re-fills the form after a failed submit, nothing is saved.

		// No data
	} else {
		$reply_revision = 1;
	}

	return apply_filters( 'bbp_get_form_reply_log_edit', checked( $reply_revision, true, false ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_form_reply_log_edit' ) && ! function_exists( 'bbp_get_form_reply_log_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_form_reply_log_edit()}.
	 *
	 * @deprecated Use bboss_bbp_get_form_reply_log_edit() instead.
	 */
	function bbp_get_form_reply_log_edit() {
		return bboss_bbp_get_form_reply_log_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the value of the reply edit reason
 *
 * @since bbPress (r31301)
 *
 * @uses  bboss_bbp_get_form_reply_edit_reason() To get the reply edit reason value
 */
function bboss_bbp_form_reply_edit_reason() {
	echo esc_attr( bboss_bbp_get_form_reply_edit_reason() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_form_reply_edit_reason' ) && ! function_exists( 'bbp_form_reply_edit_reason' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_form_reply_edit_reason()}.
	 *
	 * @deprecated Use bboss_bbp_form_reply_edit_reason() instead.
	 */
	function bbp_form_reply_edit_reason() {
		return bboss_bbp_form_reply_edit_reason();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the value of the reply edit reason
 *
 * @since                 bbPress (r31301)
 *
 * @return string Reply edit reason value
 * @uses                  apply_filters() Calls 'bbp_get_form_reply_edit_reason' with the
 *                        reply edit reason value
 */
function bboss_bbp_get_form_reply_edit_reason() {

	// Get _POST data
	if ( bboss_bbp_is_post_request() && isset( $_POST['bbp_reply_edit_reason'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only re-fills the form after a failed submit, nothing is saved.
		$reply_edit_reason = bboss_sanitize_posted_content( $_POST['bbp_reply_edit_reason'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- only re-displayed; escaped with esc_attr() in the return below; read-only; only re-fills the form after a failed submit, nothing is saved.

		// No data
	} else {
		$reply_edit_reason = '';
	}

	return apply_filters( 'bbp_get_form_reply_edit_reason', esc_attr( $reply_edit_reason ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_form_reply_edit_reason' ) && ! function_exists( 'bbp_get_form_reply_edit_reason' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_form_reply_edit_reason()}.
	 *
	 * @deprecated Use bboss_bbp_get_form_reply_edit_reason() instead.
	 */
	function bbp_get_form_reply_edit_reason() {
		return bboss_bbp_get_form_reply_edit_reason();
	}
}
// @bbwt-com-end compat-layer


/**
 * Update parent reply count in DB.
 * Excluded sub reply from below query.
 *
 * @param string $topic_id Current topic ID.
 *
 * @param string $new_topic_reply_count Get all topic reply count.
 *
 * @since 1.6.3
 */
function bboss_bbp_update_total_parent_reply( $reply_id, $topic_id, $new_topic_reply_count, $action ) {
	global $wpdb;
	if ( ! empty( $topic_id ) ) {
		$parent_reply_count = bboss_bbp_get_total_parent_reply( $topic_id );
		if ( 'add' === $action ) {
			if ( empty( $parent_reply_count ) ) {

				// Get child reply. The (filterable) public status goes in as a placeholder too.
				$reply_count = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT({$wpdb->posts}.ID) FROM {$wpdb->posts} LEFT JOIN {$wpdb->postmeta}
				ON {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID WHERE {$wpdb->posts}.post_parent = %d AND {$wpdb->posts}.post_status
				IN ( %s ) AND {$wpdb->posts}.post_type = %s AND {$wpdb->posts}.post_type = %s
				AND {$wpdb->postmeta}.meta_key = %s;",
						$topic_id,
						bboss_bbp_get_public_status_id(),
						bboss_bbp_get_reply_post_type(),
						'reply',
						'_bbp_reply_to'
					)
				);
				$replies     = (int) get_post_meta( $topic_id, '_bbp_reply_count', true );

				// Find parent reply - Subtract child reply from total reply count.
				$parent_count = (int) $new_topic_reply_count - (int) $reply_count;

				update_post_meta( $topic_id, '_bbp_parent_reply_count', $parent_count );
			} else {
				update_post_meta( $topic_id, '_bbp_parent_reply_count', (int) $parent_reply_count + 1 );
			}
		} else {
			if ( ! empty( $reply_id ) ) {
				$reply_to = get_post_meta( $reply_id, '_bbp_reply_to', true );
				if ( empty( $reply_to ) ) {
					$parent_reply_count = (int) $parent_reply_count - 1;
					update_post_meta( $topic_id, '_bbp_parent_reply_count', $parent_reply_count );
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_update_total_parent_reply' ) && ! function_exists( 'bbp_update_total_parent_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_update_total_parent_reply()}.
	 *
	 * @deprecated Use bboss_bbp_update_total_parent_reply() instead.
	 */
	function bbp_update_total_parent_reply( $reply_id, $topic_id, $new_topic_reply_count, $action ) {
		return bboss_bbp_update_total_parent_reply( $reply_id, $topic_id, $new_topic_reply_count, $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get parent reply count from DB.
 *
 * @param string $topic_id Current topic ID.
 *
 * @return string $parent_reply_count Count of total parent reply.
 *
 * @since 1.6.3
 */
function bboss_bbp_get_total_parent_reply( $topic_id ) {
	$parent_reply_count = '';
	if ( ! empty( $topic_id ) ) {
		$parent_reply_count = get_post_meta( $topic_id, '_bbp_parent_reply_count', true );
		return $parent_reply_count;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_total_parent_reply' ) && ! function_exists( 'bbp_get_total_parent_reply' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_total_parent_reply()}.
	 *
	 * @deprecated Use bboss_bbp_get_total_parent_reply() instead.
	 */
	function bbp_get_total_parent_reply( $topic_id ) {
		return bboss_bbp_get_total_parent_reply( $topic_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the numeric position of a parent reply within a topic.
 *
 * @since BuddyBoss 2.0.6
 *
 * @param int $reply_id Optional. Reply id.
 * @param int $topic_id Optional. Topic id.
 *
 * @uses  bboss_bbp_get_reply_ancestor_id() To get the reply id.
 * @uses  bboss_get_parent_replies_ids() Get the topic id of the reply id.
 *
 * @return int Reply position.
 */
function bboss_get_parent_reply_position( $reply_id = 0, $topic_id = 0 ) {

	// Bail if nothing passed.
	if ( empty( $reply_id ) ) {
		return false;
	}

	$topic_id = ! empty( $topic_id ) ? bboss_bbp_get_topic_id( $topic_id ) : bboss_bbp_get_reply_topic_id( $reply_id );

	$reply_position     = get_post_field( 'menu_order', $reply_id );
	// Fetch top level reply id if current reply id is the child reply.
	$top_level_reply_id = bboss_bbp_get_reply_ancestor_id( $reply_id );
	$parent_replies_ids = bboss_get_parent_replies_ids( $topic_id, bboss_bbp_get_reply_post_type() );
	if ( ! empty( $parent_replies_ids ) ) {
		$topic_replies = array_reverse( $parent_replies_ids );
		// Reverse replies array and search for current reply position.
		$reply_position = array_search( (string) $top_level_reply_id, $topic_replies );
		// Bump the position to compensate for the lead topic post.
		$reply_position ++;
	}

	return (int) apply_filters( 'bb_get_parent_reply_position', $reply_position, $reply_id, $topic_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_parent_reply_position' ) && ! function_exists( 'bb_get_parent_reply_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_parent_reply_position()}.
	 *
	 * @deprecated Use bboss_get_parent_reply_position() instead.
	 */
	function bb_get_parent_reply_position( $reply_id = 0, $topic_id = 0 ) {
		return bboss_get_parent_reply_position( $reply_id, $topic_id );
	}
}
// @bbwt-com-end compat-layer

