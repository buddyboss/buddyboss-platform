<?php
/**
 * BuddyPress URI catcher.
 *
 * Functions for parsing the URI and determining which BuddyPress template file
 * to use on-screen.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Analyze the URI and break it down into BuddyPress-usable chunks.
 *
 * BuddyPress can use complete custom friendly URIs without the user having to
 * add new rewrite rules. Custom components are able to use their own custom
 * URI structures with very little work.
 *
 * The URIs are broken down as follows:
 *   - http:// example.com / members / andy / [current_component] / [current_action] / [action_variables] / [action_variables] / ...
 *   - OUTSIDE ROOT: http:// example.com / sites / buddypress / members / andy / [current_component] / [current_action] / [action_variables] / [action_variables] / ...
 *
 * Example:
 *    - http://example.com/members/andy/profile/edit/group/5/
 *    - $bp->current_component: string 'xprofile'
 *    - $bp->current_action: string 'edit'
 *    - $bp->action_variables: array ['group', 5]
 *
 * @since BuddyPress 1.0.0
 */
function bboss_core_set_uri_globals() {
	global $current_blog, $wp_rewrite;

	// Don't catch URIs on non-root blogs unless multiblog mode is on.
	if ( ! bboss_is_root_blog() && ! bboss_is_multiblog_mode() ) {
		return false;
	}

	$bp = bboss();

	// Define local variables.
	$root_profile = $match   = false;
	$key_slugs    = $matches = $uri_chunks = array();

	// Fetch all the WP page names for each component.
	if ( empty( $bp->pages ) ) {
		$bp->pages = bboss_core_get_directory_pages();
	}

	/**
	 * Filters the BuddyPress global pages
	 *
	 * - This filter is documented in bboss-core/bboss-core-filters.php
	 *
	 * @since BuddyBoss 1.2.5
	 *
	 * @param object
	 */
	$bp->pages = apply_filters( 'bp_pages', $bp->pages );

	// Exclude site page from bp pages as we removed component to visible publicly.
	if ( isset( $bp->blogs ) && isset( $bp->pages->{$bp->blogs->id} ) ){
		unset( $bp->pages->{$bp->blogs->id} );
	}

	// esc_url_raw(), not sanitize_text_field(): the latter strips %-encoded octets (josé, %20) and breaks routing.
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	// Ajax or not?
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX || strpos( $request_uri, 'wp-load.php' ) ) {
		$path = bboss_get_referer_path();
	} elseif ( ! empty( $_REQUEST['_wp_http_referer'] ) && ! empty( $_REQUEST['action'] ) && in_array( sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ), array( 'bbp-edit-topic', 'bbp-new-topic' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only resolves the path used for routing.
		$path = esc_url( esc_url_raw( wp_unslash( $_REQUEST['_wp_http_referer'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only resolves the path used for routing.
	} else {
		$path = esc_url( $request_uri );
	}

	/**
	 * Filters the BuddyPress global URI path.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $path Path to set.
	 */
	$path = apply_filters( 'bp_uri', $path );

	// Take GET variables off the URL to avoid problems.
	$path = strtok( $path, '?' );

	// Fetch current URI and explode each part separated by '/' into an array.
	$bp_uri = explode( '/', $path );

	// Loop and remove empties.
	foreach ( (array) $bp_uri as $key => $uri_chunk ) {
		if ( empty( $bp_uri[ $key ] ) ) {
			unset( $bp_uri[ $key ] );
		}
	}

	/*
	 * If running off blog other than root, any subdirectory names must be
	 * removed from $bp_uri. This includes two cases:
	 *
	 * 1. when WP is installed in a subdirectory,
	 * 2. when BP is running on secondary blog of a subdirectory
	 * multisite installation. Phew!
	 */
	if ( is_multisite() && ! is_subdomain_install() && ( bboss_is_multiblog_mode() || 1 != bboss_get_root_blog_id() ) ) {

		// Blow chunks.
		$chunks = explode( '/', $current_blog->path );

		// If chunks exist...
		if ( ! empty( $chunks ) ) {

			// ...loop through them...
			foreach ( $chunks as $key => $chunk ) {
				$bkey = array_search( $chunk, $bp_uri );

				// ...and unset offending keys
				if ( false !== $bkey ) {
					unset( $bp_uri[ $bkey ] );
				}

				$bp_uri = array_values( $bp_uri );
			}
		}
	}

	// Get site path items.
	$paths = explode( '/', bboss_core_get_site_path() );

	// Take empties off the end of path.
	if ( empty( $paths[ count( $paths ) - 1 ] ) ) {
		array_pop( $paths );
	}

	// Take empties off the start of path.
	if ( empty( $paths[0] ) ) {
		array_shift( $paths );
	}

	// Reset indexes.
	$bp_uri = array_values( $bp_uri );
	$paths  = array_values( $paths );

	// Unset URI indices if they intersect with the paths.
	foreach ( (array) $bp_uri as $key => $uri_chunk ) {
		if ( isset( $paths[ $key ] ) && $uri_chunk == $paths[ $key ] ) {
			unset( $bp_uri[ $key ] );
		}
	}

	// Reset the keys by merging with an empty array.
	$bp_uri = array_merge( array(), $bp_uri );

	/*
	 * If a component is set to the front page, force its name into $bp_uri
	 * so that $current_component is populated (unless a specific WP post is being requested
	 * via a URL parameter, usually signifying Preview mode).
	 */
	if ( 'page' == get_option( 'show_on_front' ) && get_option( 'page_on_front' ) && empty( $bp_uri ) && empty( $_GET['p'] ) && empty( $_GET['page_id'] ) && empty( $_GET['cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only checks whether a specific post is requested.
		$post = get_post( get_option( 'page_on_front' ) );
		if ( ! empty( $post ) && apply_filters( 'bp_core_set_uri_show_on_front', true ) ) {
			$bp_uri[0] = $post->post_name;
		}
	}

	// Keep the unfiltered URI safe.
	$bp->unfiltered_uri = $bp_uri;

	// Don't use $bp_unfiltered_uri, this is only for backpat with old plugins. Use $bp->unfiltered_uri.
	$GLOBALS['bp_unfiltered_uri'] = &$bp->unfiltered_uri;

	// Get slugs of pages into array.
	foreach ( (array) $bp->pages as $page_key => $bp_page ) {
		$key_slugs[ $page_key ] = trailingslashit( '/' . $bp_page->slug );
	}

	// Bail if keyslugs are empty, as BP is not setup correct.
	if ( empty( $key_slugs ) ) {
		return;
	}

	// Loop through page slugs and look for exact match to path.
	foreach ( $key_slugs as $key => $slug ) {
		if ( $slug == $path ) {
			$match      = $bp->pages->{$key};
			$match->key = $key;
			$matches[]  = 1;
			break;
		}
	}

	// No exact match, so look for partials.
	if ( empty( $match ) ) {

		// Loop through each page in the $bp->pages global.
		foreach ( (array) $bp->pages as $page_key => $bp_page ) {

			// Look for a match (check members first).
			if ( in_array( $bp_page->name, (array) $bp_uri ) ) {

				// Match found, now match the slug to make sure.
				$uri_chunks = explode( '/', $bp_page->slug );

				// Loop through uri_chunks.
				foreach ( (array) $uri_chunks as $key => $uri_chunk ) {

					// Make sure chunk is in the correct position.
					if ( ! empty( $bp_uri[ $key ] ) && ( $bp_uri[ $key ] == $uri_chunk ) ) {
						$matches[] = 1;

						// No match.
					} else {
						$matches[] = 0;
					}
				}

				// Have a match.
				if ( ! in_array( 0, (array) $matches ) ) {
					$match      = $bp_page;
					$match->key = $page_key;
					break;
				};

				// Unset matches.
				unset( $matches );
			}

			// Unset uri chunks.
			unset( $uri_chunks );
		}
	}

	// URLs with BP_ENABLE_ROOT_PROFILES enabled won't be caught above.
	if ( empty( $matches ) && bboss_core_enable_root_profiles() && ! empty( $bp_uri[0] ) ) {

		// Switch field based on compat.
		$field = bboss_is_username_compatibility_mode() ? 'login' : 'slug';

		/**
		 * Filter the portion of the URI that is the displayed user's slug.
		 *
		 * Eg. example.com/ADMIN (when root profiles is enabled)
		 *     example.com/members/ADMIN (when root profiles isn't enabled)
		 *
		 * ADMIN would be the displayed user's slug.
		 *
		 * @since BuddyPress 2.6.0
		 *
		 * @param string $member_slug
		 */
		$member_slug = apply_filters( 'bp_core_set_uri_globals_member_slug', $bp_uri[0] );

		// Make sure there's a user corresponding to $bp_uri[0].
		if ( ! empty( $bp->pages->members ) && $root_profile = get_user_by( $field, $member_slug ) ) {

			// Force BP to recognize that this is a members page.
			$matches[]  = 1;
			$match      = $bp->pages->members;
			$match->key = 'members';
		}
	}

	// Search doesn't have an associated page, so we check for it separately.
	if ( isset( $_POST['search-terms'] ) && ! empty( $bp_uri[0] ) && ( bboss_get_search_slug() == $bp_uri[0] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; only routes to the search component.
		$matches[]   = 1;
		$match       = new stdClass();
		$match->key  = 'search';
		$match->slug = bboss_get_search_slug();
	}

	// This is not a BuddyPress page, so just return.
	if ( empty( $matches ) ) {
		return false;
	}

	// Rewrite rules generated later in this request are rebuilt with the
	// flag WordPress expects, see bb_core_keep_verbose_page_rules_on_generate().
	$wp_rewrite->use_verbose_page_rules = false;

	// Find the offset. With $root_profile set, we fudge the offset down so later parsing works.
	$slug       = ! empty( $match ) ? explode( '/', $match->slug ) : '';
	$uri_offset = empty( $root_profile ) ? 0 : -1;

	// Rejig the offset.
	if ( ! empty( $slug ) && ( 1 < count( $slug ) ) ) {
		// Only offset if not on a root profile. Fixes issue when Members page is nested.
		if ( false === $root_profile ) {
			array_pop( $slug );
			$uri_offset = count( $slug );
		}
	}

	// Global the unfiltered offset to use in bp_core_load_template().
	// To avoid PHP warnings in bp_core_load_template(), it must always be >= 0.
	$bp->unfiltered_uri_offset = $uri_offset >= 0 ? $uri_offset : 0;

	// We have an exact match.
	if ( isset( $match->key ) ) {

		// Set current component to matched key.
		$bp->current_component = $match->key;

		// If members component, do more work to find the actual component.
		if ( 'members' == $match->key ) {

			$after_member_slug = false;
			if ( ! empty( $bp_uri[ $uri_offset + 1 ] ) ) {
				$after_member_slug = $bp_uri[ $uri_offset + 1 ];
			}

			// Are we viewing a specific user?
			if ( $after_member_slug ) {

				/** This filter is documented in bboss-core/bboss-core-catchuri.php */
				$after_member_slug = apply_filters( 'bp_core_set_uri_globals_member_slug', $after_member_slug );

				// If root profile, we've already queried for the user.
				if ( $root_profile instanceof WP_User ) {
					$bp->displayed_user->id = $root_profile->ID;

					// Switch the displayed_user based on compatibility mode.
				} elseif ( bboss_is_username_compatibility_mode() ) {
					$bp->displayed_user->id = (int) bboss_core_get_userid( urldecode( $after_member_slug ) );

				} else {
					$bp->displayed_user->id = (int) bboss_core_get_userid_from_nicename( $after_member_slug );
				}

				// Compatibility for the profile links format.
				if ( empty( $bp->displayed_user->id ) ) {
					if ( 'unique_identifier' === bboss_get_profile_slug_format() ) {
						$bp->displayed_user->id = (int) bboss_get_user_by_profile_slug( $after_member_slug );
						if ( empty( $bp->displayed_user->id ) ) {
							$bp->displayed_user->id = (int) bboss_core_get_userid_from_nicename( $after_member_slug );
						}
					} else {
						$bp->displayed_user->id = (int) bboss_core_get_userid_from_nicename( $after_member_slug );
						if ( empty( $bp->displayed_user->id ) ) {
							$bp->displayed_user->id = (int) bboss_get_user_by_profile_slug( $after_member_slug );
						}
					}
				}
			}

			// Is this a profile type directory?
			if ( ! bboss_displayed_user_id() && $after_member_slug === bboss_get_members_member_type_base() && ! empty( $bp_uri[ $uri_offset + 2 ] ) ) {
				$matched_types = bboss_get_member_types(
					array(
						'has_directory'  => true,
						'directory_slug' => $bp_uri[ $uri_offset + 2 ],
					)
				);

				if ( ! empty( $matched_types ) ) {
					$bp->current_member_type = reset( $matched_types );
					unset( $bp_uri[ $uri_offset + 1 ] );
				}
			}

			// If the slug matches neither a profile type nor a specific member, 404.
			if ( ! bboss_displayed_user_id() && ! bboss_get_current_member_type() && $after_member_slug ) {
				// Prevent components from loading their templates.
				$bp->current_component = '';
				bboss_do_404();
				return;
			}

			// If the displayed user is marked as a spammer, 404 (unless logged-in user is a super admin).
			if ( bboss_displayed_user_id() && bboss_is_user_spammer( bboss_displayed_user_id() ) ) {
				if ( bboss_current_user_can( 'bp_moderate' ) ) {
					bboss_core_add_message( __( 'This user has been marked as a spammer. Only site admins can view this profile.', 'buddyboss' ), 'warning' );
				} else {
					bboss_do_404();
					return;
				}
			}

			// If the displayed user is marked as a pending, 404 (unless logged-in user is a super admin).
			if ( bboss_displayed_user_id() && ! bboss_is_user_active( bboss_displayed_user_id() ) ) {
				if ( bboss_current_user_can( 'bp_moderate' ) ) {
					bboss_core_add_message( __( 'This user\'s profile is not yet activated. Only site admins can view this profile.', 'buddyboss' ), 'warning' );
				} else {
					$bp->displayed_user->id = 0;
					$bp->current_component = '';
					bboss_do_404();
					return;
				}
			}

			// Bump the offset.
			if ( bboss_displayed_user_id() ) {
				if ( isset( $bp_uri[ $uri_offset + 2 ] ) ) {
					$bp_uri                = array_merge( array(), array_slice( $bp_uri, $uri_offset + 2 ) );
					$bp->current_component = $bp_uri[0];

					// No component, so default will be picked later.
				} else {
					$bp_uri                = array_merge( array(), array_slice( $bp_uri, $uri_offset + 2 ) );
					$bp->current_component = '';
				}

				// Reset the offset.
				$uri_offset = 0;
			}
		}
	}

	// Determine the current action.
	$current_action = isset( $bp_uri[ $uri_offset + 1 ] ) ? $bp_uri[ $uri_offset + 1 ] : '';

	/*
	 * If a BuddyPress directory is set to the WP front page, URLs like example.com/members/?s=foo
	 * shouldn't interfere with blog searches.
	 */
	if ( empty( $current_action ) && ! empty( $_GET['s'] ) && 'page' == get_option( 'show_on_front' ) && ! empty( $match->id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only checks whether a blog search is requested.
		$page_on_front = (int) get_option( 'page_on_front' );
		if ( (int) $match->id === $page_on_front ) {
			$bp->current_component = '';
			return false;
		}
	}

	$bp->current_action = $current_action;

	/**
	 * Extend support for the $bp setup based on uri.
	 *
	 * @since BuddyBoss 1.5.9
	 */
	do_action( 'bp_core_set_uri_globals', $bp, $bp_uri );

	// Slice the rest of the $bp_uri array and reset offset.
	$bp_uri     = array_slice( $bp_uri, $uri_offset + 2 );
	$uri_offset = 0;

	// Set the entire URI as the action variables, we will unset the current_component and action in a second.
	$bp->action_variables = $bp_uri;

	// Reset the keys by merging with an empty array.
	$bp->action_variables = array_merge( array(), $bp->action_variables );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_set_uri_globals' ) && ! function_exists( 'bp_core_set_uri_globals' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_set_uri_globals()}.
	 *
	 * @deprecated Use bboss_core_set_uri_globals() instead.
	 */
	function bp_core_set_uri_globals() {
		return bboss_core_set_uri_globals();
	}
}
// @bbwt-com-end compat-layer


/**
 * Are root profiles enabled and allowed?
 *
 * @since BuddyPress 1.6.0
 *
 * @return bool True if yes, false if no.
 */
function bboss_core_enable_root_profiles() {

	$retval = false;

	if ( defined( 'BP_ENABLE_ROOT_PROFILES' ) && ( true == BP_ENABLE_ROOT_PROFILES ) ) {
		$retval = true;
	}

	/**
	 * Filters whether or not root profiles are enabled and allowed.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $retval Whether or not root profiles are available.
	 */
	return apply_filters( 'bp_core_enable_root_profiles', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_enable_root_profiles' ) && ! function_exists( 'bp_core_enable_root_profiles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_enable_root_profiles()}.
	 *
	 * @deprecated Use bboss_core_enable_root_profiles() instead.
	 */
	function bp_core_enable_root_profiles() {
		return bboss_core_enable_root_profiles();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load a specific template file with fallback support.
 *
 * Example:
 *   bp_core_load_template( 'members/index' );
 * Loads:
 *   wp-content/themes/[activated_theme]/members/index.php
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $templates Array of templates to attempt to load.
 */
function bboss_core_load_template( $templates ) {
	global $wp_query;

	// Reset the post.
	bboss_theme_compat_reset_post(
		array(
			'ID'          => 0,
			'is_404'      => true,
			'post_status' => 'publish',
		)
	);

	// Set theme compat to false since the reset post function automatically sets
	// theme compat to true.
	bboss_set_theme_compat_active( false );

	// Fetch each template and add the php suffix.
	$filtered_templates = array();
	foreach ( (array) $templates as $template ) {
		$filtered_templates[] = $template . '.php';
	}

	// Only perform template lookup for bp-default themes.
	if ( ! bboss_use_theme_compat_with_current_theme() ) {
		$template = locate_template( (array) $filtered_templates, false );

		// Theme compat doesn't require a template lookup.
	} else {
		$template = '';
	}

	/**
	 * Filters the template locations.
	 *
	 * Allows plugins to alter where the template files are located.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $template           Located template path.
	 * @param array  $filtered_templates Array of templates to attempt to load.
	 */
	$located_template = apply_filters( 'bp_located_template', $template, $filtered_templates );

	/*
	 * If current page is an embed, wipe out bp-default template.
	 *
	 * Wiping out the bp-default template allows WordPress to use their special
	 * embed template, which is what we want.
	 */
	if ( function_exists( 'is_embed' ) && is_embed() ) {
		$located_template = '';
	}

	if ( ! empty( $located_template ) ) {
		// Template was located, lets set this as a valid page and not a 404.
		status_header( 200 );
		$wp_query->is_page     = true;
		$wp_query->is_singular = true;
		$wp_query->is_404      = false;

		/**
		 * Fires before the loading of a located template file.
		 *
		 * @since BuddyPress 1.6.0
		 *
		 * @param string $located_template Template found to be loaded.
		 */
		do_action( 'bp_core_pre_load_template', $located_template );

		/**
		 * Filters the selected template right before loading.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $located_template Template found to be loaded.
		 */
		load_template( apply_filters( 'bp_load_template', $located_template ) );

		/**
		 * Fires after the loading of a located template file.
		 *
		 * @since BuddyPress 1.6.0
		 *
		 * @param string $located_template Template found that was loaded.
		 */
		do_action( 'bp_core_post_load_template', $located_template );

		// Kill any other output after this.
		exit();

		// No template found, so setup theme compatibility.
		// @todo Some other 404 handling if theme compat doesn't kick in.
	} else {

		// We know where we are, so reset important $wp_query bits here early.
		// The rest will be done by bp_theme_compat_reset_post() later.
		if ( bboss_is_buddypress() ) {
			status_header( 200 );
			$wp_query->is_page     = true;
			$wp_query->is_singular = true;
			$wp_query->is_404      = false;
		}

		/**
		 * Fires if there are no found templates to load and theme compat is needed.
		 *
		 * @since BuddyPress 1.7.0
		 */
		do_action( 'bp_setup_theme_compat' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_load_template' ) && ! function_exists( 'bp_core_load_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_load_template()}.
	 *
	 * @deprecated Use bboss_core_load_template() instead.
	 */
	function bp_core_load_template( $templates ) {
		return bboss_core_load_template( $templates );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect away from /profile URIs if XProfile is not enabled.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_core_catch_profile_uri() {
	if ( ! bboss_is_active( 'xprofile' ) ) {

		/**
		 * Filters the path to redirect users to if XProfile is not enabled.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param string $value Path to redirect users to.
		 */
		bboss_core_load_template( apply_filters( 'bp_core_template_display_profile', 'members/single/home' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_catch_profile_uri' ) && ! function_exists( 'bp_core_catch_profile_uri' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_catch_profile_uri()}.
	 *
	 * @deprecated Use bboss_core_catch_profile_uri() instead.
	 */
	function bp_core_catch_profile_uri() {
		return bboss_core_catch_profile_uri();
	}
}
// @bbwt-com-end compat-layer


/**
 * Members user shortlink redirector.
 *
 * Redirects x.com/members/me/* to x.com/members/{LOGGED_IN_USER_SLUG}/*
 *
 * @since BuddyPress 2.6.0
 *
 * @param string $member_slug The current member slug.
 * @return string $member_slug The current member slug.
 */
function bboss_core_members_shortlink_redirector( $member_slug ) {

	/**
	 * Shortlink slug to redirect to logged-in user.
	 *
	 * The x.com/members/me/* url will redirect to x.com/members/{LOGGED_IN_USER_SLUG}/*
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param string $slug Defaults to 'me'.
	 */
	$me_slug = apply_filters( 'bp_core_members_shortlink_slug', 'me' );

	// Check if we're on our special shortlink slug. If not, bail.
	if ( $me_slug !== $member_slug ) {
		return $member_slug;
	}

	// If logged out, redirect user to login.
	if ( false === is_user_logged_in() ) {
		// Add our login redirector hook.
		add_action( 'template_redirect', 'bp_core_no_access', 0 );

		return $member_slug;
	}

	$user = wp_get_current_user();

	return bboss_core_get_username( $user->ID, $user->user_nicename, $user->user_login );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_members_shortlink_redirector' ) && ! function_exists( 'bp_core_members_shortlink_redirector' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_members_shortlink_redirector()}.
	 *
	 * @deprecated Use bboss_core_members_shortlink_redirector() instead.
	 */
	function bp_core_members_shortlink_redirector( $member_slug ) {
		return bboss_core_members_shortlink_redirector( $member_slug );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_core_set_uri_globals_member_slug', 'bp_core_members_shortlink_redirector' );

/**
 * Catch unauthorized access to certain BuddyPress pages and redirect accordingly.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_core_catch_no_access() {
	global $wp_query;

	$bp = bboss();

	// If coming from bp_core_redirect() and $bp_no_status_set is true,
	// we are redirecting to an accessible page so skip this check.
	if ( ! empty( $bp->no_status_set ) ) {
		return false;
	}

	if ( ! isset( $wp_query->queried_object ) && ! bboss_is_blog_page() ) {
		bboss_do_404();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_catch_no_access' ) && ! function_exists( 'bp_core_catch_no_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_catch_no_access()}.
	 *
	 * @deprecated Use bboss_core_catch_no_access() instead.
	 */
	function bp_core_catch_no_access() {
		return bboss_core_catch_no_access();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_template_redirect', 'bp_core_catch_no_access', 1 );

/**
 * Redirect a user to log in for BP pages that require access control.
 *
 * Add an error message (if one is provided).
 *
 * If authenticated, redirects user back to requested content by default.
 *
 * @since BuddyPress 1.5.0
 *
 * @param array|string $args {
 *     @type int    $mode     Specifies the destination of the redirect. 1 will
 *                            direct to the root domain (home page), which assumes you have a
 *                            log-in form there; 2 directs to wp-login.php. Default: 2.
 *     @type string $redirect The URL the user will be redirected to after successfully
 *                            logging in. Default: the URL originally requested.
 *     @type string $root     The root URL of the site, used in case of error or mode 1 redirects.
 *                            Default: the value of {@link bboss_get_root_domain()}.
 *     @type string $message  An error message to display to the user on the log-in page.
 *                            Default: "You must log in to access the page you requested."
 * }
 */
function bboss_core_no_access( $args = '' ) {

	// Build the redirect URL.
	$redirect_url  = is_ssl() ? 'https://' : 'http://';
	$redirect_url .= isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$redirect_url .= isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	$defaults = array(
		'mode'     => 2,                    // 1 = $root, 2 = wp-login.php.
		'redirect' => $redirect_url,        // the URL you get redirected to when a user successfully logs in.
		'root'     => bboss_get_root_domain(), // the landing page you get redirected to when a user doesn't have access.
		'message'  => __( 'Please login to access this website.', 'buddyboss' ),
	);

	$r = bboss_parse_args( $args, $defaults );

	/**
	 * Filters the arguments used for user redirecting when visiting access controlled areas.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array $r Array of parsed arguments for redirect determination.
	 */
	$r = apply_filters( 'bp_core_no_access', $r );
	extract( $r, EXTR_SKIP );

	/*
	 * @ignore Ignore these filters and use 'bp_core_no_access' above.
	 */
	$mode     = apply_filters( 'bp_no_access_mode', $mode, $root, $redirect, $message );
	$redirect = apply_filters( 'bp_no_access_redirect', $redirect, $root, $message, $mode );
	$root     = apply_filters( 'bp_no_access_root', $root, $redirect, $message, $mode );
	$message  = apply_filters( 'bp_no_access_message', $message, $root, $redirect, $mode );
	$root     = trailingslashit( $root );

	switch ( $mode ) {

		// Option to redirect to wp-login.php.
		// Error message is displayed with bp_core_no_access_wp_login_error().
		case 2:
			if ( ! empty( $redirect ) ) {
				bboss_core_redirect(
					add_query_arg(
						array(
							'bp-auth' => 1,
							'action'  => 'bpnoaccess',
						),
						wp_login_url( $redirect )
					)
				);
			} else {
				bboss_core_redirect( $root );
			}

			break;

		// Redirect to root with "redirect_to" parameter.
		// Error message is displayed with bp_core_add_message().
		case 1:
		default:
			$url = $root;
			if ( ! empty( $redirect ) ) {
				$url = add_query_arg( 'redirect_to', urlencode( $redirect ), $root );
			}

			if ( ! empty( $message ) ) {
				bboss_core_add_message( $message, 'error' );
			}

			bboss_core_redirect( $url );

			break;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_no_access' ) && ! function_exists( 'bp_core_no_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_no_access()}.
	 *
	 * @deprecated Use bboss_core_no_access() instead.
	 */
	function bp_core_no_access( $args = '' ) {
		return bboss_core_no_access( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Login redirector.
 *
 * If a link is not publicly available, we can send members from external
 * locations, like following links in an email, through the login screen.
 *
 * If a user clicks on this link and is already logged in, we should attempt
 * to redirect the user to the authorized content instead of forcing the user
 * to re-authenticate.
 *
 * @since BuddyPress 2.9.0
 */
function bboss_login_redirector() {
	// Redirect links must include the `redirect_to` and `bp-auth` parameters.
	if ( empty( $_GET['redirect_to'] ) || empty( $_GET['bp-auth'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
		return;
	}

	/*
	 * If the user is already logged in,
	 * skip the login form and redirect them to the content.
	 */
	if ( bboss_loggedin_user_id() ) {
		wp_safe_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; redirects an already logged-in user with wp_safe_redirect().
		exit;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_login_redirector' ) && ! function_exists( 'bp_login_redirector' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_login_redirector()}.
	 *
	 * @deprecated Use bboss_login_redirector() instead.
	 */
	function bp_login_redirector() {
		return bboss_login_redirector();
	}
}
// @bbwt-com-end compat-layer

add_action( 'login_init', 'bp_login_redirector', 1 );

/**
 * Add a custom BuddyPress no access error message to wp-login.php.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 2.7.0 Hook moved to 'wp_login_errors' made available since WP 3.6.0.
 *
 * @param  WP_Error $errors Current error container.
 * @return WP_Error
 */
function bboss_core_no_access_wp_login_error( $errors ) {
	if ( empty( $_GET['action'] ) || 'bpnoaccess' !== $_GET['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only chooses the login error message.
		return $errors;
	}

	if ( isset( $_REQUEST['redirect_from'] ) && 'private_group' === $_REQUEST['redirect_from'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only chooses the login error message.
		$bp_error_message = __( 'Please login to access this group.', 'buddyboss' );
	} else {
		$bp_error_message = __( 'Please login to access this website.', 'buddyboss' );
	}

	/**
	 * Filters the error message for wp-login.php when needing to log in before accessing.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Error message to display.
	 * @param string $value URL to redirect user to after successful login.
	 */
	// `redirect_to` may be absent on direct hits to wp-login.php — read
	// defensively to avoid an "Undefined index" notice that masks the
	// real login-error message on PHP 8+.
	$redirect_to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message     = apply_filters( 'bp_wp_login_error', $bp_error_message, $redirect_to );

	$errors->add( 'bp_no_access', $message );

	return $errors;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_no_access_wp_login_error' ) && ! function_exists( 'bp_core_no_access_wp_login_error' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_no_access_wp_login_error()}.
	 *
	 * @deprecated Use bboss_core_no_access_wp_login_error() instead.
	 */
	function bp_core_no_access_wp_login_error( $errors ) {
		return bboss_core_no_access_wp_login_error( $errors );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'wp_login_errors', 'bp_core_no_access_wp_login_error' );

/**
 * Add our custom error code to WP login's shake error codes.
 *
 * @since BuddyPress 2.7.0
 *
 * @param  array $codes Array of WP error codes.
 * @return array
 */
function bboss_core_login_filter_shake_codes( $codes ) {
	$codes[] = 'bp_no_access';
	return $codes;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_login_filter_shake_codes' ) && ! function_exists( 'bp_core_login_filter_shake_codes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_login_filter_shake_codes()}.
	 *
	 * @deprecated Use bboss_core_login_filter_shake_codes() instead.
	 */
	function bp_core_login_filter_shake_codes( $codes ) {
		return bboss_core_login_filter_shake_codes( $codes );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'shake_error_codes', 'bp_core_login_filter_shake_codes' );

/**
 * Canonicalize BuddyPress URLs.
 *
 * This function ensures that requests for BuddyPress content are always
 * redirected to their canonical versions. Canonical versions are always
 * trailingslashed, and are typically the most general possible versions of the
 * URL - eg, example.com/groups/mygroup/ instead of
 * example.com/groups/mygroup/home/.
 *
 * @since BuddyPress 1.6.0
 *
 * @see BBoss_Members_Component::setup_globals() where
 *      $bp->canonical_stack['base_url'] and ['component'] may be set.
 * @see bboss_core_new_nav_item() where $bp->canonical_stack['action'] may be set.
 */
function bboss_redirect_canonical() {

	/**
	 * Filters whether or not to do canonical redirects on BuddyPress URLs.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $value Whether or not to do canonical redirects. Default true.
	 */
	if ( ! bboss_is_blog_page() && apply_filters( 'bp_do_redirect_canonical', true ) ) {
		// If this is a POST request, don't do a canonical redirect.
		// This is for backward compatibility with plugins that submit form requests to
		// non-canonical URLs. Plugin authors should do their best to use canonical URLs in
		// their form actions.
		if ( ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; only skips the canonical redirect.
			return;
		}

		// Build the URL in the address bar.
		$requested_url = bboss_get_requested_url();

		// Stash query args.
		$url_stack     = explode( '?', $requested_url );
		$req_url_clean = $url_stack[0];
		$query_args    = isset( $url_stack[1] ) ? $url_stack[1] : '';

		$canonical_url = bboss_get_canonical_url();

		// Only redirect if we've assembled a URL different from the request.
		if ( $canonical_url !== $req_url_clean ) {

			$bp = bboss();

			// Template messages have been deleted from the cookie by this point, so
			// they must be readded before redirecting.
			if ( isset( $bp->template_message ) ) {
				$message      = stripslashes( $bp->template_message );
				$message_type = isset( $bp->template_message_type ) ? $bp->template_message_type : 'success';

				bboss_core_add_message( $message, $message_type );
			}

			if ( ! empty( $query_args ) ) {
				$canonical_url .= '?' . $query_args;
			}

			bboss_core_redirect( $canonical_url, 301 );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_redirect_canonical' ) && ! function_exists( 'bp_redirect_canonical' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_redirect_canonical()}.
	 *
	 * @deprecated Use bboss_redirect_canonical() instead.
	 */
	function bp_redirect_canonical() {
		return bboss_redirect_canonical();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output rel=canonical header tag for BuddyPress content.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_rel_canonical() {
	$canonical_url = bboss_get_canonical_url();

	// Output rel=canonical tag.
	echo "<link rel='canonical' href='" . esc_attr( $canonical_url ) . "' />\n";
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_rel_canonical' ) && ! function_exists( 'bp_rel_canonical' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_rel_canonical()}.
	 *
	 * @deprecated Use bboss_rel_canonical() instead.
	 */
	function bp_rel_canonical() {
		return bboss_rel_canonical();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the canonical URL of the current page.
 *
 * @since BuddyPress 1.6.0
 *
 * @param array $args {
 *     Optional array of arguments.
 *     @type bool $include_query_args Whether to include current URL arguments
 *                                    in the canonical URL returned from the function.
 * }
 * @return string Canonical URL for the current page.
 */
function bboss_get_canonical_url( $args = array() ) {

	// For non-BP content, return the requested url, and let WP do the work.
	if ( bboss_is_blog_page() ) {
		return bboss_get_requested_url();
	}

	$bp = bboss();

	$defaults = array(
		'include_query_args' => false, // Include URL arguments, eg ?foo=bar&foo2=bar2.
	);
	$r        = bboss_parse_args( $args, $defaults );
	extract( $r );

	// Special case: when a BuddyPress directory (eg example.com/members)
	// is set to be the front page, ensure that the current canonical URL
	// is the home page URL.
	if ( 'page' == get_option( 'show_on_front' ) && $page_on_front = (int) get_option( 'page_on_front' ) ) {
		$front_page_component = array_search( $page_on_front, bboss_core_get_directory_page_ids() );

		/*
		 * If requesting the front page component directory, canonical
		 * URL is the front page. We detect whether we're detecting a
		 * component *directory* by checking that bp_current_action()
		 * is empty - ie, this not a single item, a feed, or an item
		 * type directory.
		 */
		if ( false !== $front_page_component && bboss_is_current_component( $front_page_component ) && ! bboss_current_action() && ! bboss_get_current_member_type() ) {
			$bp->canonical_stack['canonical_url'] = trailingslashit( bboss_get_root_domain() );

			// Except when the front page is set to the registration page
			// and the current user is logged in. In this case we send to
			// the members directory to avoid redirect loops.
		} elseif ( bboss_is_register_page() && 'register' == $front_page_component && is_user_logged_in() ) {

			/**
			 * Filters the logged in register page redirect URL.
			 *
			 * @since BuddyPress 1.5.1
			 *
			 * @param string $value URL to redirect logged in members to.
			 */
			$bp->canonical_stack['canonical_url'] = apply_filters( 'bp_loggedin_register_page_redirect_to', bboss_get_members_directory_permalink() );
		}
	}

	if ( empty( $bp->canonical_stack['canonical_url'] ) ) {
		// Build the URL in the address bar.
		$requested_url = bboss_get_requested_url();

		// Stash query args.
		$url_stack = explode( '?', $requested_url );

		// Build the canonical URL out of the redirect stack.
		if ( isset( $bp->canonical_stack['base_url'] ) ) {
			$url_stack[0] = $bp->canonical_stack['base_url'];
		}

		if ( isset( $bp->canonical_stack['component'] ) ) {
			$url_stack[0] = trailingslashit( $url_stack[0] . $bp->canonical_stack['component'] );
		}

		if ( isset( $bp->canonical_stack['action'] ) ) {
			$url_stack[0] = trailingslashit( $url_stack[0] . $bp->canonical_stack['action'] );
		}

		if ( ! empty( $bp->canonical_stack['action_variables'] ) ) {
			foreach ( (array) $bp->canonical_stack['action_variables'] as $av ) {
				$url_stack[0] = trailingslashit( $url_stack[0] . $av );
			}
		}

		// Add trailing slash.
		$url_stack[0] = trailingslashit( $url_stack[0] );

		// Stash in the $bp global.
		$bp->canonical_stack['canonical_url'] = implode( '?', $url_stack );
	}

	$canonical_url = $bp->canonical_stack['canonical_url'];

	if ( ! $include_query_args ) {
		$canonical_url = array_reverse( explode( '?', $canonical_url ) );
		$canonical_url = array_pop( $canonical_url );
	}

	/**
	 * Filters the canonical url of the current page.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $canonical_url Canonical URL of the current page.
	 * @param array  $args          Array of arguments to help determine canonical URL.
	 */
	return apply_filters( 'bp_get_canonical_url', $canonical_url, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_canonical_url' ) && ! function_exists( 'bp_get_canonical_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_canonical_url()}.
	 *
	 * @deprecated Use bboss_get_canonical_url() instead.
	 */
	function bp_get_canonical_url( $args = array() ) {
		return bboss_get_canonical_url( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the URL as requested on the current page load by the user agent.
 *
 * @since BuddyPress 1.6.0
 *
 * @return string Requested URL string.
 */
function bboss_get_requested_url() {
	$bp = bboss();

	if ( empty( $bp->canonical_stack['requested_url'] ) ) {
		$bp->canonical_stack['requested_url']  = is_ssl() ? 'https://' : 'http://';
		$bp->canonical_stack['requested_url'] .= isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$bp->canonical_stack['requested_url'] .= isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	/**
	 * Filters the URL as requested on the current page load by the user agent.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $value Requested URL string.
	 */
	return apply_filters( 'bp_get_requested_url', $bp->canonical_stack['requested_url'] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_requested_url' ) && ! function_exists( 'bp_get_requested_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_requested_url()}.
	 *
	 * @deprecated Use bboss_get_requested_url() instead.
	 */
	function bp_get_requested_url() {
		return bboss_get_requested_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove WP's canonical redirect when we are trying to load BP-specific content.
 *
 * Avoids issues with WordPress thinking that a BuddyPress URL might actually
 * be a blog post or page.
 *
 * This function should be considered temporary, and may be removed without
 * notice in future versions of BuddyPress.
 *
 * @since BuddyPress 1.6.0
 */
function bboss__bp_maybe_remove_redirect_canonical() {
	if ( ! bboss_is_blog_page() ) {
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_maybe_remove_redirect_canonical' ) && ! function_exists( '_bp_maybe_remove_redirect_canonical' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_maybe_remove_redirect_canonical()}.
	 *
	 * @deprecated Use bboss__bp_maybe_remove_redirect_canonical() instead.
	 */
	function _bp_maybe_remove_redirect_canonical() {
		return bboss__bp_maybe_remove_redirect_canonical();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', '_bp_maybe_remove_redirect_canonical' );

/**
 * Rehook maybe_redirect_404() to run later than the default.
 *
 * WordPress's maybe_redirect_404() allows admins on a multisite installation
 * to define 'NOBLOGREDIRECT', a URL to which 404 requests will be redirected.
 * maybe_redirect_404() is hooked to template_redirect at priority 10, which
 * creates a race condition with bboss_template_redirect(), our piggyback hook.
 * Due to a legacy bug in BuddyPress, internal BP content (such as members and
 * groups) is marked 404 in $wp_query until bboss_core_load_template(), when BP
 * manually overrides the automatic 404. However, the race condition with
 * maybe_redirect_404() means that this manual un-404-ing doesn't happen in
 * time, with the results that maybe_redirect_404() thinks that the page is
 * a legitimate 404, and redirects incorrectly to NOBLOGREDIRECT.
 *
 * By switching maybe_redirect_404() to catch at a higher priority, we avoid
 * the race condition. If bboss_core_load_template() runs, it dies before reaching
 * maybe_redirect_404(). If bboss_core_load_template() does not run, it means that
 * the 404 is legitimate, and maybe_redirect_404() can proceed as expected.
 *
 * This function will be removed in a later version of BuddyPress. Plugins
 * (and plugin authors!) should ignore it.
 *
 * @since BuddyPress 1.6.1
 *
 * @link https://buddypress.trac.wordpress.org/ticket/4329
 * @link https://buddypress.trac.wordpress.org/ticket/4415
 */
function bboss__bp_rehook_maybe_redirect_404() {
	if ( defined( 'NOBLOGREDIRECT' ) && is_multisite() ) {
		remove_action( 'template_redirect', 'maybe_redirect_404' );
		add_action( 'template_redirect', 'maybe_redirect_404', 100 );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_rehook_maybe_redirect_404' ) && ! function_exists( '_bp_rehook_maybe_redirect_404' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_rehook_maybe_redirect_404()}.
	 *
	 * @deprecated Use bboss__bp_rehook_maybe_redirect_404() instead.
	 */
	function _bp_rehook_maybe_redirect_404() {
		return bboss__bp_rehook_maybe_redirect_404();
	}
}
// @bbwt-com-end compat-layer

add_action( 'template_redirect', '_bp_rehook_maybe_redirect_404', 1 );

/**
 * Remove WP's rel=canonical HTML tag if we are trying to load BP-specific content.
 *
 * This function should be considered temporary, and may be removed without
 * notice in future versions of BuddyPress.
 *
 * @since BuddyPress 1.6.0
 */
function bboss__bp_maybe_remove_rel_canonical() {
	if ( ! bboss_is_blog_page() && ! is_404() ) {
		remove_action( 'wp_head', 'rel_canonical' );
		add_action( 'bp_head', 'bp_rel_canonical' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_maybe_remove_rel_canonical' ) && ! function_exists( '_bp_maybe_remove_rel_canonical' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_maybe_remove_rel_canonical()}.
	 *
	 * @deprecated Use bboss__bp_maybe_remove_rel_canonical() instead.
	 */
	function _bp_maybe_remove_rel_canonical() {
		return bboss__bp_maybe_remove_rel_canonical();
	}
}
// @bbwt-com-end compat-layer

add_action( 'wp_head', '_bp_maybe_remove_rel_canonical', 8 );

/**
 * Stop WordPress performing a DB query for its main loop.
 *
 * As of WordPress 4.6, it is possible to bypass the main WP_Query entirely.
 * This saves us one unnecessary database query! :)
 *
 * @since BuddyPress 2.7.0
 *
 * @param  null     $retval Current return value for filter.
 * @param  WP_Query $query  Current WordPress query object.
 * @return null|array
 */
function bboss_core_filter_wp_query( $retval, $query ) {
	if ( ! $query->is_main_query() ) {
		return $retval;
	}

	/*
	 * If not on a BP single page, bail.
	 * Too early to use bp_is_single_item(), so use BP conditionals.
	 */
	if ( false === ( bboss_is_group() || bboss_is_user() || bboss_is_single_activity() ) ) {
		return $retval;
	}

	// Set default properties as recommended in the 'posts_pre_query' DocBlock.
	$query->found_posts   = 0;
	$query->max_num_pages = 0;

	// Return something other than a null value to bypass WP_Query.
	return array();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_wp_query' ) && ! function_exists( 'bp_core_filter_wp_query' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_wp_query()}.
	 *
	 * @deprecated Use bboss_core_filter_wp_query() instead.
	 */
	function bp_core_filter_wp_query( $retval, $query ) {
		return bboss_core_filter_wp_query( $retval, $query );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirects users to login page if Private Network is enabled in BuddyBoss settings.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_private_network_template_redirect() {

	$enable_private_network = bboss_enable_private_network();
	if ( ! $enable_private_network ) {
		// Check for a valid JWT token in the request headers.
		$headers = bboss_get_all_headers();

		// Handle case-insensitive header lookup and immediate validation.
		// Different web servers and proxy configurations can modify HTTP header casing.
		foreach ( $headers as $key => $value ) {
			if ( 'bb-preview-token' === strtolower( $key ) ) {
				if ( ! empty( $value ) && bboss_validate_jwt( $value ) ) {
					unset( $headers );
					return; // Bypass restriction for internal sharing with a valid JWT token.
				}
				break;
			}
		}
	}

	unset( $headers );

	global $wp_query, $wp;

	if ( ! is_user_logged_in() ) {

		$page_ids            = bboss_core_get_directory_page_ids();
		$terms               = false;
		$privacy             = false;
		$current_page_object = $wp_query->get_queried_object();
		$id                  = isset( $current_page_object->ID ) ? $current_page_object->ID : get_the_ID();
		$id                  = ( ! empty( $id ) ) ? $id : 0;
		$activate            = ( bboss_is_activation_page() && ( '' !== bboss_get_current_activation_key() || isset( $_GET['activated'] ) ) ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$server_http_host    = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$server_request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$actual_link         = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;
		// Feeds are restricted by the "Private RSS Feeds" setting instead. Ask the parsed main query,
		// never the URL, so a query parameter that merely contains "feed" cannot skip this redirect.
		if ( is_feed() ) {
			return;
		}
		/**
		 * Filter to check custom registration is enable or not.
		 *
		 * @since BuddyBoss 1.7.9
		 *
		 * @param bool $validated If custom registration is enable then true otherwise false.
		 * @param string $id Current page ID.
		 *
		 * @return bool|mixed
		 */
		$is_enable_custom_registration = apply_filters( 'bb_is_enable_custom_registration', false, $id );

		if ( ! $enable_private_network ) {

			if ( apply_filters( 'bp_private_network_pre_check', false ) ) {
				return;
			}

			$allow_custom_registration = bboss_allow_custom_registration();
			if ( $allow_custom_registration ) {
				if ( untrailingslashit( $actual_link ) === untrailingslashit( bboss_custom_register_page_url() ) ) {
					return;
				}
			}

			// Redirect to MemberPress custom login page.
			if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'memberpress/memberpress.php' ) ) {
				$mepr_options_array = get_option( MEPR_OPTIONS_SLUG );

				if ( isset( $mepr_options_array['login_page_id'] ) && $id === $mepr_options_array['login_page_id'] ) {
					return;
				}
			}

			// If account activate url then it should return.
			if ( $activate ) {
				return;
			}

			// Get excluded list from the settings
			// Allow the media preview when the Symbolic Links is disabled.
			$site_url    = get_site_url();
			$request_url = home_url( add_query_arg( array(), $wp->request ) );

			// Actual URL like https://example.com?abc=1.
			$actual_url         = home_url( add_query_arg( array( rawurlencode_deep( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) ) ), $wp->request ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$explode_actual_url = explode( '?', $actual_url );

			// Actual URL with slash like https://example.com/?abc=1.
			$actual_slash_url = $actual_url;
			if ( ! empty( $explode_actual_url ) && isset( $explode_actual_url[0], $explode_actual_url[1] ) ) {
				$actual_slash_url = trailingslashit( $explode_actual_url[0] ) . '?' . $explode_actual_url[1];
			}

			$media_preview_urls = array(
				'bb-media-preview'               => 'bb-media-preview',
				// @bbwt-com-start addons-media
				'bb-document-preview'            => 'bb-document-preview',
				'bb-video-preview'               => 'bb-video-preview',
				'bb-video-thumb-preview'         => 'bb-video-thumb-preview',
				// @bbwt-com-end addons-media
				'bb-attachment-media-preview'    => 'media-attachment-id',
				// @bbwt-com-start addons-media
				'bb-attachment-document-preview' => 'document-attachment-id',
				'bb-attachment-video-preview'    => 'video-attachment-id',
				// @bbwt-com-end addons-media
			);

			foreach ( $media_preview_urls as $preview_slug => $preview_query_var ) {
				if ( false !== strpos( $request_url, trailingslashit( $site_url ) . trailingslashit( $preview_slug ) ) && ! empty( get_query_var( $preview_query_var ) ) ) {
					return;
				}
			}

			// Get excluded list from the settings.
			$exclude = bboss_enable_private_network_public_content();
			if ( '' !== $exclude ) {
				// Convert string to URL array.
				$exclude_arr_url = preg_split( "/\r\n|\n|\r/", $exclude );

				if ( ! empty( $exclude_arr_url ) && is_array( $exclude_arr_url ) ) {
					foreach ( $exclude_arr_url as $url ) {
						$check_is_full_url        = filter_var( $url, FILTER_VALIDATE_URL );
						$un_trailing_slash_it_url = untrailingslashit( $url );

						// Match request URL(actual/actual with slash) to public URL.
						if ( ! empty( $actual_url ) && ! empty( $actual_slash_url ) && ! empty( $un_trailing_slash_it_url ) && ( ( $actual_url === $un_trailing_slash_it_url ) || ( $actual_slash_url === $un_trailing_slash_it_url ) ) ) {
							return;
						}

						// Check if embed.
						if ( $request_url === $un_trailing_slash_it_url . '/embed' ) {
							return;
						} elseif ( false !== $check_is_full_url && ( ! empty( $request_url ) && ! empty( $un_trailing_slash_it_url ) && $request_url === $un_trailing_slash_it_url ) ) {
							return;
						} elseif ( false === $check_is_full_url && ! empty( $request_url ) && ! empty( $un_trailing_slash_it_url ) && strpos( $request_url, $un_trailing_slash_it_url ) !== false ) {
							$fragments = explode( '/', $request_url );
							// Allow to view if fragment matched.
							foreach ( $fragments as $fragment ) {
								if ( trim( $url, '/' ) === $fragment ) {
									return;
								}
							}

							// Allow to view if fragment matched with the trailing slash.
							$is_matched_fragment = substr( $server_request_uri, 0, strrpos( $server_request_uri, '/' ) );
							if ( $is_matched_fragment === $url ) {
								return;
							}

							// Allow to view if it's matched the fragment in it's sub pages like /de/pages/pricing pages.
							if ( strpos( trailingslashit( $request_url ), trailingslashit( $un_trailing_slash_it_url ) ) !== false ) {
								return;
							}

							// Check URL is fully matched without remove trailing slash.
						} elseif ( false !== $check_is_full_url && ( ! empty( $request_url ) && $request_url === $check_is_full_url ) ) {
							return;
							// Allow to view if it's matched the page URL like /page/:id.
						} elseif (
							false !== $check_is_full_url &&
							! empty( $request_url ) &&
							! empty( $un_trailing_slash_it_url ) &&
							strpos( $request_url, $un_trailing_slash_it_url ) !== false &&
							! empty( get_query_var( 'paged' ) ) &&
							preg_match( '%\/page/[0-9]+%', $request_url ) &&
							$un_trailing_slash_it_url . '/page/' . get_query_var( 'paged' ) === untrailingslashit( $request_url )
						) {
							return;
						}
					}
				}
			}

			if ( get_option( 'users_can_register' ) ) {
				if ( isset( $id ) ) {
					if ( ! bboss_is_register_page() && ! $activate && $terms !== $id && $privacy !== $id ) {

						if ( class_exists( 'woocommerce' ) ) {

							if ( wc_lostpassword_url() !== $actual_link ) {
								if ( $is_enable_custom_registration ) {

									$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

									$defaults = array(
										'mode'     => 2,
										'redirect' => $redirect_url,
										'root'     => bboss_get_root_domain(),
										'message'  => __( 'Please login to access this website.', 'buddyboss' ),
									);

									bboss_core_no_access( $defaults );
									exit();
								}
							}
						} else {
							$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

							$defaults = array(
								'mode'     => 2,
								'redirect' => $redirect_url,
								'root'     => bboss_get_root_domain(),
								'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
							);

							bboss_core_no_access( $defaults );
							exit();
						}
						// 404 redirect
					} elseif ( is_404() ) {
						$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

						$defaults = array(
							'mode'     => 2,
							'redirect' => $redirect_url,
							'root'     => bboss_get_root_domain(),
							'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
						);

						bboss_core_no_access( $defaults );
						exit();
					}
				} else {
					if ( class_exists( 'woocommerce' ) ) {

						if ( wc_lostpassword_url() !== $actual_link ) {
							if ( $is_enable_custom_registration ) {

								$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

								$defaults = array(
									'mode'     => 2,
									'redirect' => $redirect_url,
									'root'     => bboss_get_root_domain(),
									'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
								);

								bboss_core_no_access( $defaults );
								exit();

							}
						}
					} else {
						$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

						$defaults = array(
							'mode'     => 2,
							'redirect' => $redirect_url,
							'root'     => bboss_get_root_domain(),
							'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
						);

						bboss_core_no_access( $defaults );
						exit();
					}
				}
			} else {

				if ( class_exists( 'woocommerce' ) ) {

					if ( wc_lostpassword_url() !== $actual_link && ! bboss_is_activation_page() ) {
						if ( $is_enable_custom_registration ) {

							$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

							$defaults = array(
								'mode'     => 2,
								'redirect' => $redirect_url,
								'root'     => bboss_get_root_domain(),
								'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
							);

							bboss_core_no_access( $defaults );
							exit();
						}
					}
				} else {

					$redirect_url = ( is_ssl() ? 'https://' : 'http://' ) . $server_http_host . $server_request_uri;

					$defaults = array(
						'mode'     => 2,
						// 1 = $root, 2 = wp-login.php.
						'redirect' => $redirect_url,
						// the URL you get redirected to when a user successfully logs in.
						'root'     => bboss_get_root_domain(),
						// the landing page you get redirected to when a user doesn't have access.
						'message'  => __( 'You must log in to access the page you requested.', 'buddyboss' ),
					);

					bboss_core_no_access( $defaults );
					exit();

				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_template_redirect' ) && ! function_exists( 'bp_private_network_template_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_template_redirect()}.
	 *
	 * @deprecated Use bboss_private_network_template_redirect() instead.
	 */
	function bp_private_network_template_redirect() {
		return bboss_private_network_template_redirect();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the guest (logged-out) AJAX actions that Private Website restricts.
 *
 * Private Website is enforced by bboss_private_network_template_redirect(), which never runs for
 * admin-ajax.php. These actions are registered for logged-out visitors and return community
 * content, so they are checked by bboss_private_network_restrict_guest_ajax() instead.
 *
 * Each action maps to the component (or list of components) whose directory page unlocks it when
 * that page is listed in Public Website Content. 'loader' means the shared template loader, which
 * renders whatever component is posted as `object`. An empty value means the action is never
 * allowed for a guest while Private Website is on.
 *
 * @since BuddyBoss 3.8.2
 *
 * @return array Action name => component name, list of component names, 'loader' or ''.
 */
function bboss_private_network_guest_ajax_actions() {
	$actions = array(
		// Directory and tab lists (bp_nouveau_ajax_object_template_loader()).
		'activity_filter'                       => 'loader',
		'members_filter'                        => 'loader',
		'groups_filter'                         => 'loader',
		'media_filter'                          => 'loader',
		// @bbwt-com-start addons-media
		'document_filter'                       => 'loader',
		'video_filter'                          => 'loader',
		// @bbwt-com-end addons-media
		'blogs_filter'                          => 'loader',

		// Activity.
		'get_single_activity_content'           => 'activity',
		'activity_loadmore_comments'            => array(
			'activity',
			'media',
			// @bbwt-com-start addons-media
			'document',
			'video',
			// @bbwt-com-end addons-media
		),
		'bb_rl_activity_loadmore_comments'      => array(
			'activity',
			'media',
			// @bbwt-com-start addons-media
			'document',
			'video',
			// @bbwt-com-end addons-media
		),
		'activity_sync_from_modal'              => 'activity',
		'bb_get_reactions'                      => 'activity',

		// Photos.
		'media_albums_loader'                   => 'media',
		'media_get_media_description'           => array( 'media', 'activity' ),
		'media_get_activity'                    => array( 'media', 'activity' ),

		// @bbwt-com-start addons-media
		// Documents.
		'document_get_activity'                 => array( 'document', 'activity' ),
		'document_get_document_description'     => array( 'document', 'activity' ),

		// Videos.
		'video_albums_loader'                   => 'video',
		'video_get_video_description'           => array( 'video', 'activity' ),
		'video_get_activity'                    => array( 'video', 'activity' ),
		// @bbwt-com-end addons-media

		// Widgets.
		'bboss_widget_members'                  => 'members',
		'bboss_widget_friends'                  => 'members',
		'bboss_widget_follow_my_network'        => 'members',
		'bboss_widget_groups_list'              => 'groups',
		'bboss_widget_groups_members_list'      => 'groups',
		// @bbwt-com-start legacy-ajax-actions
		'widget_members'                        => 'members',
		'widget_friends'                        => 'members',
		'widget_follow_my_network'              => 'members',
		'widget_groups_list'                    => 'groups',
		'widget_groups_members_list'            => 'groups',
		// @bbwt-com-end legacy-ajax-actions

		// Never available to a guest while Private Website is on.
		'bp_search_ajax'                        => '',
		// Returns any album by ID with no nonce or privacy check of its own, so a public Photos
		// directory must not unlock it.
		'media_get_album_view'                  => '',
		'moderation_filter'                     => '',
		'bb_forums_parse_url'                   => '',
		'bp_moderation_content_report'          => '',
		'bp_moderation_block_member'            => '',
		'bp_moderation_unblock_user'            => '',
		'bp_moderation_content_actions_request' => '',
		'bp_moderation_user_actions_request'    => '',
		'media_upload'                          => '',
		'media_save'                            => '',
		'media_delete'                          => '',
		'media_move_to_album'                   => '',
		'media_album_save'                      => '',
		'media_album_delete'                    => '',
		'media_delete_attachment'               => '',
		'media_update_privacy'                  => '',
		'media_description_save'                => '',
		'media_move'                            => '',
		// @bbwt-com-start addons-media
		'document_document_upload'              => '',
		'document_document_save'                => '',
		'document_folder_save'                  => '',
		'document_child_folder_save'            => '',
		'document_move'                         => '',
		'document_update_file_name'             => '',
		'document_edit_folder'                  => '',
		'document_delete'                       => '',
		'document_folder_move'                  => '',
		'document_save_privacy'                 => '',
		'document_activity_delete'              => '',
		'document_folder_delete'                => '',
		'video_upload'                          => '',
		'video_thumbnail_upload'                => '',
		'video_save'                            => '',
		'video_delete'                          => '',
		'video_move'                            => '',
		'video_move_to_album'                   => '',
		'video_album_save'                      => '',
		'video_album_delete'                    => '',
		'video_delete_attachment'               => '',
		'video_update_privacy'                  => '',
		'video_description_save'                => '',
		'video_thumbnail_delete_attachment'     => '',
		'video_get_edit_thumbnail_data'         => '',
		'video_thumbnail_save'                  => '',
		'video_thumbnail_delete'                => '',
		// @bbwt-com-end addons-media
	);

	/**
	 * Filters the guest AJAX actions that Private Website restricts.
	 *
	 * Add-ons that register `wp_ajax_nopriv_` actions returning community content should add them
	 * here. Registration helpers (`bboss_check_email`, `xprofile_get_field`) are intentionally absent.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param array $actions Action name => component name (or list of names) whose directory page
	 *                       unlocks it, 'loader' for the shared template loader (uses the posted
	 *                       `object`), or '' to always restrict it.
	 */
	return (array) apply_filters( 'bb_private_network_guest_ajax_actions', $actions );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_guest_ajax_actions' ) && ! function_exists( 'bb_private_network_guest_ajax_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_guest_ajax_actions()}.
	 *
	 * @deprecated Use bboss_private_network_guest_ajax_actions() instead.
	 */
	function bb_private_network_guest_ajax_actions() {
		return bboss_private_network_guest_ajax_actions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register the Private Website check on the restricted guest AJAX actions.
 *
 * Runs on `admin_init`, which admin-ajax.php fires before it dispatches the action. Priority 1
 * places the check before the handlers, which use the default priority.
 *
 * @since BuddyBoss 3.8.2
 */
function bboss_private_network_register_guest_ajax_restriction() {
	static $deferred = false;

	if ( ! wp_doing_ajax() || is_user_logged_in() ) {
		return;
	}

	/*
	 * With a hook prefix, the listed actions are registered later on this hook, so their hook
	 * names are known only at its end. The check is then added there, still before the request
	 * is sent to its action.
	 */
	if ( ! $deferred && '' !== bboss_ajax_action_prefix() ) {
		$deferred = true;

		add_action( 'admin_init', 'bb_private_network_register_guest_ajax_restriction', PHP_INT_MAX - 1 );

		return;
	}

	foreach ( array_keys( bboss_private_network_guest_ajax_actions() ) as $action ) {
		add_action( bboss_ajax_action_hook( $action, true, false ), 'bb_private_network_restrict_guest_ajax', 1 );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_register_guest_ajax_restriction' ) && ! function_exists( 'bb_private_network_register_guest_ajax_restriction' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_register_guest_ajax_restriction()}.
	 *
	 * @deprecated Use bboss_private_network_register_guest_ajax_restriction() instead.
	 */
	function bb_private_network_register_guest_ajax_restriction() {
		return bboss_private_network_register_guest_ajax_restriction();
	}
}
// @bbwt-com-end compat-layer


/**
 * Stop a restricted guest AJAX action when Private Website is on.
 *
 * The action is allowed only when the directory page of a component it returns is listed in
 * Public Website Content. Profile and group pages never unlock it: the handlers take the
 * component, scope and item from the request, so the page they are called from does not limit
 * what they return.
 *
 * @since BuddyBoss 3.8.2
 */
function bboss_private_network_restrict_guest_ajax() {
	// Inverted option: true means the site is public.
	if ( bboss_enable_private_network() || is_user_logged_in() ) {
		return;
	}

	$action  = substr( current_action(), strlen( 'wp_ajax_nopriv_' ) );
	$actions = bboss_private_network_guest_ajax_actions();
	$prefix  = bboss_ajax_action_prefix();

	// The list is keyed by the action name the scripts send, without the hook prefix.
	if ( '' !== $prefix && ! isset( $actions[ $action ] ) && 0 === strpos( $action, $prefix ) ) {
		$action = substr( $action, strlen( $prefix ) );
	}

	$components = isset( $actions[ $action ] ) ? $actions[ $action ] : '';

	if ( 'loader' === $components ) {
		// Sanitized below once it is known to be a string; the handler checks the nonce.
		$components = isset( $_POST['object'] ) && is_string( $_POST['object'] ) ? sanitize_title( wp_unslash( $_POST['object'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		/*
		 * A public directory unlocks only its own list. The `template` parameter switches the
		 * loader to group member, membership request and notification loops, which take the
		 * group from the referer, so it is never allowed for a guest.
		 */
		if ( ! empty( $_POST['template'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$components = '';
		}
	}

	$components = array_filter( (array) $components );
	$allowed    = false;

	foreach ( $components as $component ) {
		if ( bboss_private_network_is_guest_ajax_component_public( $component, $action ) ) {
			$allowed = true;
			break;
		}
	}

	/*
	 * On AJAX the displayed member and the current group come from the Referer, and the handlers
	 * scope their lists to them (a member's connections, groups, albums). A public directory must
	 * not open those lists unless the member or group page is public itself.
	 */
	if ( $allowed && ! bboss_private_network_is_guest_ajax_context_public() ) {
		$allowed = false;
	}

	/**
	 * Filters whether a logged-out visitor may run a restricted AJAX action while Private Website is on.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param bool     $allowed    True when a component's directory page is in Public Website Content.
	 * @param string   $action     AJAX action name.
	 * @param string[] $components Components the action returns; empty when it is always restricted.
	 */
	if ( apply_filters( 'bb_private_network_guest_ajax_allowed', $allowed, $action, $components ) ) {
		return;
	}

	wp_send_json_error(
		array(
			'message' => __( 'Please login to access this website.', 'buddyboss' ),
		),
		403
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_restrict_guest_ajax' ) && ! function_exists( 'bb_private_network_restrict_guest_ajax' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_restrict_guest_ajax()}.
	 *
	 * @deprecated Use bboss_private_network_restrict_guest_ajax() instead.
	 */
	function bb_private_network_restrict_guest_ajax() {
		return bboss_private_network_restrict_guest_ajax();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a component's directory page unlocks a guest AJAX action.
 *
 * The photo, document and video `*_get_activity` handlers and the comment loaders render any
 * activity ID they are given. A media directory unlocks them only for an activity that carries that
 * media type, so a public Photos page does not expose text posts; any other activity needs the
 * News Feed to be public.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $component Component name.
 * @param string $action    AJAX action name.
 *
 * @return bool True if the component's directory page is in Public Website Content.
 */
function bboss_private_network_is_guest_ajax_component_public( $component, $action ) {
	$page_ids = bboss_core_get_directory_page_ids();
	if ( empty( $page_ids[ $component ] ) ) {
		return false;
	}

	// The comment loaders render the posted `parent_comment_id`; it must be part of the posted activity.
	if ( 'activity_id' === bboss_private_network_guest_ajax_activity_param( $action ) && ! bboss_private_network_guest_ajax_comment_belongs_to_activity() ) {
		return false;
	}

	$activity_param = bboss_private_network_guest_ajax_activity_param( $action );
	if ( $activity_param && in_array(
		$component,
		array(
			'media',
			// @bbwt-com-start addons-media
			'document',
			'video',
			// @bbwt-com-end addons-media
		),
		true
	) ) {
		$activity_id = bboss_private_network_guest_ajax_posted_id( $activity_param );
		if (
			! $activity_id ||
			(
				! bboss_activity_get_meta( $activity_id, 'bp_' . $component . '_activity', true ) &&
				! bboss_activity_get_meta( $activity_id, 'bp_' . $component . '_ids', true )
			)
		) {
			return false;
		}

		// The video handler also renders the posted `video_id`; it must belong to that activity.
		if (
			'video_get_activity' === $action
			// @bbwt-com-start addons-media
			&& ! bboss_private_network_guest_ajax_video_belongs_to_activity( $activity_id )
			// @bbwt-com-end addons-media
		) {
			return false;
		}
	}

	return bboss_is_private_network_public_url( get_permalink( $page_ids[ $component ] ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_is_guest_ajax_component_public' ) && ! function_exists( 'bb_private_network_is_guest_ajax_component_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_is_guest_ajax_component_public()}.
	 *
	 * @deprecated Use bboss_private_network_is_guest_ajax_component_public() instead.
	 */
	function bb_private_network_is_guest_ajax_component_public( $component, $action ) {
		return bboss_private_network_is_guest_ajax_component_public( $component, $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the member or group page a guest AJAX request comes from is public.
 *
 * AJAX requests take the displayed member and the current group from the Referer. A request that
 * resolves to neither is a plain directory request and is not limited here. One that does is
 * allowed only when that Referer URL is listed in Public Website Content, the same rule that
 * decides whether the guest could open the page.
 *
 * The URL is built on the site's own scheme and host, as bboss_private_network_template_redirect()
 * does, because the Host header is sent by the client. Relative entries match a path segment
 * anywhere in the URL, while the member or group is resolved from the start of the path, so a
 * Referer such as `/members/jane/about/` matches a relative `/about/` entry and still resolves
 * Jane. Unless the Referer is listed as a full URL, the member's profile or the group's page must
 * therefore be public as well.
 *
 * @since BuddyBoss 3.8.2
 *
 * @return bool True when the request has no member or group context, or that page is public.
 */
function bboss_private_network_is_guest_ajax_context_public() {
	$user_id  = bboss_displayed_user_id();
	$is_group = bboss_is_group();

	if ( ! $user_id && ! $is_group ) {
		return true;
	}

	// The same source bp_core_set_uri_globals() reads to build the context.
	$path = bboss_get_referer_path();
	if ( empty( $path ) ) {
		return false;
	}

	$path = strtok( $path, '?#' );
	$home = wp_parse_url( home_url() );
	if ( ! is_string( $path ) || '' === $path || empty( $home['scheme'] ) || empty( $home['host'] ) ) {
		return false;
	}

	$url = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $path;
	if ( ! bboss_is_private_network_public_url( $url ) ) {
		return false;
	}

	// A full-URL entry matches exactly, so it cannot be padded with extra segments.
	foreach ( preg_split( "/\r\n|\n|\r/", bboss_enable_private_network_public_content() ) as $entry ) {
		$entry = trim( $entry );
		if ( false !== filter_var( $entry, FILTER_VALIDATE_URL ) && untrailingslashit( $entry ) === untrailingslashit( $url ) ) {
			return true;
		}
	}

	$root = $user_id ? bboss_core_get_user_domain( $user_id ) : bboss_get_group_permalink( bboss_groups_get_current_group() );

	return ! empty( $root ) && bboss_is_private_network_public_url( $root );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_is_guest_ajax_context_public' ) && ! function_exists( 'bb_private_network_is_guest_ajax_context_public' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_is_guest_ajax_context_public()}.
	 *
	 * @deprecated Use bboss_private_network_is_guest_ajax_context_public() instead.
	 */
	function bb_private_network_is_guest_ajax_context_public() {
		return bboss_private_network_is_guest_ajax_context_public();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the POST field that holds the activity ID for a guest AJAX action, when a media directory
 * may unlock it.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $action AJAX action name.
 *
 * @return string Field name, or '' when the action does not take an activity ID.
 */
function bboss_private_network_guest_ajax_activity_param( $action ) {
	if ( in_array(
		$action,
		array(
			'media_get_activity',
			// @bbwt-com-start addons-media
			'document_get_activity',
			'video_get_activity',
			// @bbwt-com-end addons-media
		),
		true
	) ) {
		return 'id';
	}

	if ( in_array( $action, array( 'activity_loadmore_comments', 'bb_rl_activity_loadmore_comments' ), true ) ) {
		return 'activity_id';
	}

	return '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_guest_ajax_activity_param' ) && ! function_exists( 'bb_private_network_guest_ajax_activity_param' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_guest_ajax_activity_param()}.
	 *
	 * @deprecated Use bboss_private_network_guest_ajax_activity_param() instead.
	 */
	function bb_private_network_guest_ajax_activity_param( $action ) {
		return bboss_private_network_guest_ajax_activity_param( $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Read a positive integer ID from the request the way the AJAX handlers read it.
 *
 * The handlers use `FILTER_VALIDATE_INT`, which turns a value such as `2606x` into false and makes
 * them fall back to the sitewide stream. Anything that is not a plain positive integer is
 * therefore refused instead of being cast to a valid ID.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $field POST field name.
 *
 * @return int ID, or 0 when missing or not a positive integer.
 */
function bboss_private_network_guest_ajax_posted_id( $field ) {
	$id = filter_input( INPUT_POST, $field, FILTER_VALIDATE_INT );

	if ( null === $id && isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		// filter_input() reads the raw request, which tests and other callers may not populate.
		$id = filter_var( wp_unslash( $_POST[ $field ] ), FILTER_VALIDATE_INT ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	return ( is_int( $id ) && $id > 0 ) ? $id : 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_guest_ajax_posted_id' ) && ! function_exists( 'bb_private_network_guest_ajax_posted_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_guest_ajax_posted_id()}.
	 *
	 * @deprecated Use bboss_private_network_guest_ajax_posted_id() instead.
	 */
	function bb_private_network_guest_ajax_posted_id( $field ) {
		return bboss_private_network_guest_ajax_posted_id( $field );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check that the `parent_comment_id` posted to a comment loader belongs to the posted activity.
 *
 * The loaders render the comment thread of whatever parent comment is posted, so without this a
 * public activity could be used to read comments from any other activity.
 *
 * @since BuddyBoss 3.8.2
 *
 * @return bool True when the parent is the activity itself or one of its comments.
 */
function bboss_private_network_guest_ajax_comment_belongs_to_activity() {
	$activity_id = bboss_private_network_guest_ajax_posted_id( 'activity_id' );
	$parent_id   = bboss_private_network_guest_ajax_posted_id( 'parent_comment_id' );

	if ( ! $activity_id || ! $parent_id ) {
		return false;
	}

	if ( $activity_id === $parent_id ) {
		return true;
	}

	$parent = new BBoss_Activity_Activity( $parent_id );

	return ! empty( $parent->id ) && 'activity_comment' === $parent->type && (int) $parent->item_id === $activity_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_guest_ajax_comment_belongs_to_activity' ) && ! function_exists( 'bb_private_network_guest_ajax_comment_belongs_to_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_guest_ajax_comment_belongs_to_activity()}.
	 *
	 * @deprecated Use bboss_private_network_guest_ajax_comment_belongs_to_activity() instead.
	 */
	function bb_private_network_guest_ajax_comment_belongs_to_activity() {
		return bboss_private_network_guest_ajax_comment_belongs_to_activity();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Check that the `video_id` posted to the video theatre belongs to the posted activity.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param int $activity_id Activity ID already checked to be a video activity.
 *
 * @return bool True when no video is requested or the video belongs to the activity.
 */
function bboss_private_network_guest_ajax_video_belongs_to_activity( $activity_id ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$requested = isset( $_POST['video_id'] ) ? wp_unslash( $_POST['video_id'] ) : '';

	// The theatre sends 0 when it has no video to render.
	if ( '' === $requested || '0' === $requested || 0 === $requested ) {
		return true;
	}

	$video_id = bboss_private_network_guest_ajax_posted_id( 'video_id' );
	if ( ! $video_id ) {
		return false;
	}

	$video_ids = array_map( 'absint', explode( ',', (string) bboss_activity_get_meta( $activity_id, 'bp_video_ids', true ) ) );
	if ( in_array( $video_id, $video_ids, true ) ) {
		return true;
	}

	if ( class_exists( 'BP_Video' ) ) {
		$video = new BP_Video( $video_id );

		return ! empty( $video->id ) && (int) $video->activity_id === (int) $activity_id;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_guest_ajax_video_belongs_to_activity' ) && ! function_exists( 'bb_private_network_guest_ajax_video_belongs_to_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_guest_ajax_video_belongs_to_activity()}.
	 *
	 * @deprecated Use bboss_private_network_guest_ajax_video_belongs_to_activity() instead.
	 */
	function bb_private_network_guest_ajax_video_belongs_to_activity( $activity_id ) {
		return bboss_private_network_guest_ajax_video_belongs_to_activity( $activity_id );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Remove community content from guest Heartbeat responses when Private Website is on.
 *
 * Heartbeat is a WordPress AJAX action of its own, so the guest AJAX check does not see it. The
 * News Feed "new posts" check and the members widgets answer logged-out Heartbeat requests, which
 * would return activity and member lists that Private Website hides. Their data is kept only when
 * the matching directory page is in Public Website Content.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param array $response Heartbeat response.
 *
 * @return array
 */
function bboss_private_network_restrict_guest_heartbeat( $response ) {
	// Inverted option: true means the site is public.
	if ( ! is_array( $response ) || bboss_enable_private_network() || is_user_logged_in() ) {
		return $response;
	}

	/**
	 * Filters the guest Heartbeat response keys that Private Website removes.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param array $keys Response key => component whose directory page keeps it.
	 */
	$keys = (array) apply_filters(
		'bb_private_network_guest_heartbeat_keys',
		array(
			'bp_activity_newest_activities'            => 'activity',
			'buddyboss_members_widget_active'          => 'members',
			'boss_recently_active_widget'              => 'members',
			'boss_whos_online_widget'                  => 'members',
			'boss_whos_online_widget_total'            => 'members',
			'boss_whos_online_widget_connection'       => 'members',
			'boss_whos_online_widget_total_connection' => 'members',
			'users_presence'                           => 'members',
		)
	);

	$public = array();
	foreach ( $keys as $key => $component ) {
		if ( ! array_key_exists( $key, $response ) ) {
			continue;
		}

		if ( ! isset( $public[ $component ] ) ) {
			$public[ $component ] = bboss_private_network_is_guest_ajax_component_public( $component, 'heartbeat' );
		}

		if ( ! $public[ $component ] ) {
			unset( $response[ $key ] );
		}
	}

	return $response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_private_network_restrict_guest_heartbeat' ) && ! function_exists( 'bb_private_network_restrict_guest_heartbeat' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_private_network_restrict_guest_heartbeat()}.
	 *
	 * @deprecated Use bboss_private_network_restrict_guest_heartbeat() instead.
	 */
	function bb_private_network_restrict_guest_heartbeat( $response ) {
		return bboss_private_network_restrict_guest_heartbeat( $response );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a URL is listed in the Private Website "Public Website Content" setting.
 *
 * Matches a URL without a query string the way bboss_private_network_template_redirect() matches
 * the requested page: full-URL entries match exactly (trailing slash ignored), relative entries
 * match a path segment or the page and its sub-pages.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $url URL to check.
 *
 * @return bool True if the URL is public.
 */
function bboss_is_private_network_public_url( $url ) {
	$exclude = bboss_enable_private_network_public_content();
	if ( empty( $url ) || '' === $exclude ) {
		return false;
	}

	$request_url  = untrailingslashit( $url );
	$request_path = (string) wp_parse_url( $url, PHP_URL_PATH );

	foreach ( preg_split( "/\r\n|\n|\r/", $exclude ) as $entry ) {
		$public_url = untrailingslashit( $entry );
		if ( '' === $public_url ) {
			continue;
		}

		if ( false !== filter_var( $entry, FILTER_VALIDATE_URL ) ) {
			if ( $request_url === $public_url ) {
				return true;
			}
			continue;
		}

		if ( false === strpos( $request_url, $public_url ) ) {
			continue;
		}

		if ( in_array( trim( $entry, '/' ), explode( '/', $request_url ), true ) ) {
			return true;
		}

		if ( substr( $request_path, 0, strrpos( $request_path, '/' ) ) === $entry ) {
			return true;
		}

		if ( false !== strpos( trailingslashit( $request_url ), trailingslashit( $public_url ) ) ) {
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_private_network_public_url' ) && ! function_exists( 'bb_is_private_network_public_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_private_network_public_url()}.
	 *
	 * @deprecated Use bboss_is_private_network_public_url() instead.
	 */
	function bb_is_private_network_public_url( $url ) {
		return bboss_is_private_network_public_url( $url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect member to profile dashboard.
 *
 * @param string $redirect_to redirect to.
 * @param string $redirect_to_raw redirect toraw.
 * @param array  $user user.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return mixed
 */
function bboss_core_login_profile_dashboard_redirect( $redirect_to, $redirect_to_raw, $user ) {

	if ( bboss_nouveau_get_appearance_settings( 'user_front_page' ) ) {

		if ( bboss_nouveau_get_appearance_settings( 'user_front_page_redirect' ) ) {

			$page_ids          = bboss_core_get_directory_page_ids();
			$profile_dashboard = isset( $page_ids['profile_dashboard'] ) ? $page_ids['profile_dashboard'] : false;

			if ( $profile_dashboard > 0 ) {
				$dashboard_link = get_permalink( $profile_dashboard );
				$redirect_to    = $dashboard_link;
			}
		}
	}
	return apply_filters( 'bp_core_login_profile_dashboard_redirect', $redirect_to );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_login_profile_dashboard_redirect' ) && ! function_exists( 'bp_core_login_profile_dashboard_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_login_profile_dashboard_redirect()}.
	 *
	 * @deprecated Use bboss_core_login_profile_dashboard_redirect() instead.
	 */
	function bp_core_login_profile_dashboard_redirect( $redirect_to, $redirect_to_raw, $user ) {
		return bboss_core_login_profile_dashboard_redirect( $redirect_to, $redirect_to_raw, $user );
	}
}
// @bbwt-com-end compat-layer


// @todo will use this later on
// add_filter( 'bp_login_redirect', 'bp_core_login_profile_dashboard_redirect', 10, 3 );

/**
 * Redirect user to profile dashboard if not logged in.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_core_profile_dashboard_non_logged_redirect() {

	if ( ! is_user_logged_in() ) {
		if ( function_exists( 'bboss_nouveau_get_appearance_settings' ) ) {
			if ( bboss_nouveau_get_appearance_settings( 'user_front_page' ) ) {
				$page_ids          = bboss_core_get_directory_page_ids();
				$profile_dashboard = isset( $page_ids['profile_dashboard'] ) ? $page_ids['profile_dashboard'] : false;
				if ( $profile_dashboard > 0 ) {
					if ( is_page( $profile_dashboard ) ) {
						wp_safe_redirect( site_url() );
						exit();
					}
				}
			}
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_profile_dashboard_non_logged_redirect' ) && ! function_exists( 'bp_core_profile_dashboard_non_logged_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_profile_dashboard_non_logged_redirect()}.
	 *
	 * @deprecated Use bboss_core_profile_dashboard_non_logged_redirect() instead.
	 */
	function bp_core_profile_dashboard_non_logged_redirect() {
		return bboss_core_profile_dashboard_non_logged_redirect();
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_template_redirect', 'bp_core_profile_dashboard_non_logged_redirect', 10 );

/**
 * Returns the url to the lost password.
 *
 * @param  string $default_url Default lost password URL.
 * @return string
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_remove_wc_lostpassword_url( $default_url = '' ) {

	if ( ! is_user_logged_in() ) {

		$enable_private_network = bboss_enable_private_network();

		if ( ! $enable_private_network ) {

			$args = array( 'action' => 'lostpassword' );
			if ( ! empty( $redirect ) ) {
				$args['redirect_to'] = rawurlencode( $redirect );
			}

			$default_url = add_query_arg( $args, network_site_url( 'wp-login.php', 'login' ) );
		}
	}

	return $default_url;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_wc_lostpassword_url' ) && ! function_exists( 'bp_remove_wc_lostpassword_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_wc_lostpassword_url()}.
	 *
	 * @deprecated Use bboss_remove_wc_lostpassword_url() instead.
	 */
	function bp_remove_wc_lostpassword_url( $default_url = '' ) {
		return bboss_remove_wc_lostpassword_url( $default_url );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'lostpassword_url', 'bp_remove_wc_lostpassword_url', 11, 1 );

add_filter( 'the_privacy_policy_link', 'bp_core_change_privacy_policy_link_on_private_network', 999999, 2 );

/**
 * Change the Privacy Policy link if private network is enabled.
 *
 * @param string $link link.
 * @param string $privacy_policy_url privacy policy link.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string
 */
function bboss_core_change_privacy_policy_link_on_private_network( $link, $privacy_policy_url ) {

	// Bail if not login page.
	if ( ! did_action( 'login_init' ) ) {
		return $link;
	}

	$page_ids           = bboss_core_get_directory_page_ids();
	$privacy_policy_url = get_privacy_policy_url();

	// Get pages.
	$terms   = isset( $page_ids['terms'] ) ? $page_ids['terms'] : false;
	$privacy = isset( $page_ids['privacy'] ) ? $page_ids['privacy'] : (int) get_option( 'wp_page_for_privacy_policy' );

	// Do not show the page if page is not published.
	if ( false !== $terms && 'publish' !== get_post_status( $terms ) ) {
		$terms = false;
	}

	// Do not show the page if page is not published.
	if ( false !== $privacy && 'publish' !== get_post_status( $privacy ) ) {
		$privacy = false;
	}

	if ( ! $terms && ! $privacy ) {
		return $link;
	}

	if ( ! empty( $terms ) && ! empty( $privacy ) ) {
		$page_title       = ! empty( $terms ) ? get_the_title( $terms ) : '';
		$get_terms        = get_post( $terms );
		$get_term_content = apply_filters( 'bp_term_of_service_content', apply_filters( 'the_content', $get_terms->post_content ), $get_terms->post_content );
		$link             = sprintf(
			'<a class="terms-link popup-modal-login popup-terms" href="%s">%s</a><div id="terms-modal" class="mfp-hide login-popup bb-modal"><h1>%s</h1>%s<button title="%s" type="button" class="mfp-close">%s</button></div>',
			'#terms-modal',
			$page_title,
			$page_title,
			$get_term_content,
			esc_html( 'Close (Esc)' ),
			esc_html( '×' )
		);
		$page_title       = ( $privacy ) ? get_the_title( $privacy ) : '';
		$get_privacy      = get_post( $privacy );
		$get_content      = apply_filters( 'bp_privacy_policy_content', apply_filters( 'the_content', $get_privacy->post_content ), $get_privacy->post_content );
		$link            .= ' ' . __( 'and', 'buddyboss' ) . ' ';
		$link            .= sprintf(
			'<a class="privacy-link popup-modal-login popup-privacy" href="%s">%s</a><div id="privacy-modal" class="mfp-hide login-popup bb-modal"><h1>%s</h1>%s<button title="%s" type="button" class="mfp-close">%s</button></div>',
			'#privacy-modal',
			$page_title,
			$page_title,
			$get_content,
			esc_html( 'Close (Esc)' ),
			esc_html( '×' )
		);
	} elseif ( empty( $terms ) && ! empty( $privacy ) ) {
		$page_title  = ! empty( $privacy ) ? get_the_title( $privacy ) : '';
		$get_privacy = get_post( $privacy );
		$get_content = apply_filters( 'bp_privacy_policy_content', apply_filters( 'the_content', $get_privacy->post_content ), $get_privacy->post_content );
		$link        = sprintf(
			'<a class="privacy-link popup-modal-login popup-privacy" href="%s">%s</a><div id="privacy-modal" class="mfp-hide login-popup bb-modal"><h1>%s</h1>%s<button title="%s" type="button" class="mfp-close">%s</button></div>',
			'#privacy-modal',
			$page_title,
			$page_title,
			$get_content,
			esc_html( 'Close (Esc)' ),
			esc_html( '×' )
		);
	} elseif ( ! empty( $terms ) && empty( $privacy ) ) {
		$page_title       = ! empty( $terms ) ? get_the_title( $terms ) : '';
		$get_terms        = get_post( $terms );
		$get_term_content = apply_filters( 'bp_term_of_service_content', apply_filters( 'the_content', $get_terms->post_content ), $get_terms->post_content );
		$link             = sprintf( '<a class="terms-link popup-modal-login popup-terms" href="%s">%s</a><div id="terms-modal" class="mfp-hide login-popup bb-modal"><h1>%s</h1>%s<button title="%s" type="button" class="mfp-close">%s</button></div>', '#terms-modal', $page_title, $page_title, $get_term_content, esc_html( 'Close (Esc)' ), esc_html( '×' ) );

		$privacy_policy_url = '';
	}

	return apply_filters( 'bp_core_change_privacy_policy_link_on_private_network', $link, $privacy_policy_url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_change_privacy_policy_link_on_private_network' ) && ! function_exists( 'bp_core_change_privacy_policy_link_on_private_network' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_change_privacy_policy_link_on_private_network()}.
	 *
	 * @deprecated Use bboss_core_change_privacy_policy_link_on_private_network() instead.
	 */
	function bp_core_change_privacy_policy_link_on_private_network( $link, $privacy_policy_url ) {
		return bboss_core_change_privacy_policy_link_on_private_network( $link, $privacy_policy_url );
	}
}
// @bbwt-com-end compat-layer


/**
 * Rebuild rewrite rules with verbose page rules when they are generated while
 * BuddyBoss has switched them off for the current request.
 *
 * The bboss_core_set_uri_globals() sets $wp_rewrite->use_verbose_page_rules to false on
 * every BuddyBoss page request. WP_Rewrite::rewrite_rules() places the page rule
 * after the post rule while that flag is false. If the rules are regenerated in
 * the same request (a deferred flush on wp_loaded or shutdown, a flush from
 * WP-CLI, or the lazy regeneration of an emptied rewrite_rules option), the
 * stored rules match every page slug as a post and regular pages return 404
 * until the rules are regenerated again. This filter rebuilds the rules once
 * with the value WordPress derives from the permalink structure and restores
 * the flag afterwards, so the parsing of the current request is unchanged.
 *
 * @since BuddyBoss 3.8.0
 *
 * @param array $rules Generated rewrite rules, keyed by their regex pattern.
 *
 * @return array
 */
function bboss_core_keep_verbose_page_rules_on_generate( $rules ) {
	global $wp_rewrite;
	static $rebuilding = false;

	if ( $rebuilding || ! ( $wp_rewrite instanceof WP_Rewrite ) || ! is_array( $rules ) ) {
		return $rules;
	}

	// Mirrors the test WP_Rewrite::init() uses to decide the flag.
	$needs_verbose = (bool) preg_match( '/^[^%]*%(?:postname|category|tag|author)%/', (string) $wp_rewrite->permalink_structure );

	if ( ! $needs_verbose || true === $wp_rewrite->use_verbose_page_rules ) {
		return $rules;
	}

	$rebuilding                         = true;
	$wp_rewrite->use_verbose_page_rules = true;
	$rebuilt                            = $wp_rewrite->rewrite_rules();
	$wp_rewrite->use_verbose_page_rules = false;
	$rebuilding                         = false;

	return ( is_array( $rebuilt ) && ! empty( $rebuilt ) ) ? $rebuilt : $rules;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_keep_verbose_page_rules_on_generate' ) && ! function_exists( 'bb_core_keep_verbose_page_rules_on_generate' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_keep_verbose_page_rules_on_generate()}.
	 *
	 * @deprecated Use bboss_core_keep_verbose_page_rules_on_generate() instead.
	 */
	function bb_core_keep_verbose_page_rules_on_generate( $rules ) {
		return bboss_core_keep_verbose_page_rules_on_generate( $rules );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'rewrite_rules_array', 'bb_core_keep_verbose_page_rules_on_generate', PHP_INT_MAX );
