<?php
/**
 * BuddyPress Member Functions.
 *
 * Functions specific to the members component.
 *
 * @package BuddyBoss\Members\Functions
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Check for the existence of a Members directory page.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if found, otherwise false.
 */
function bboss_members_has_directory() {
	$bp = bboss();

	return (bool) ! empty( $bp->pages->members->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_has_directory' ) && ! function_exists( 'bp_members_has_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_has_directory()}.
	 *
	 * @deprecated Use bboss_members_has_directory() instead.
	 */
	function bp_members_has_directory() {
		return bboss_members_has_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Define the slug constants for the Members component.
 *
 * Handles the three slug constants used in the Members component -
 * BP_MEMBERS_SLUG, BP_REGISTER_SLUG, and BP_ACTIVATION_SLUG. If these
 * constants are not overridden in wp-config.php or bp-custom.php, they are
 * defined here to match the slug of the corresponding WP pages.
 *
 * In general, fallback values are only used during initial BP page creation,
 * when no slugs have been explicitly defined.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_core_define_slugs() {
	$bp = bboss();

	// No custom members slug.
	if ( ! defined( 'BBOSS_MEMBERS_SLUG' ) ) {
		if ( ! empty( $bp->pages->members ) ) {
			define( 'BBOSS_MEMBERS_SLUG', $bp->pages->members->slug );
		} else {
			define( 'BBOSS_MEMBERS_SLUG', 'members' );
		}
	}

	// No custom registration slug.
	if ( ! defined( 'BBOSS_REGISTER_SLUG' ) ) {
		if ( ! empty( $bp->pages->register ) ) {
			define( 'BBOSS_REGISTER_SLUG', $bp->pages->register->slug );
		} else {
			define( 'BBOSS_REGISTER_SLUG', 'register' );
		}
	}

	// No custom activation slug.
	if ( ! defined( 'BBOSS_ACTIVATION_SLUG' ) ) {
		if ( ! empty( $bp->pages->activate ) ) {
			define( 'BBOSS_ACTIVATION_SLUG', $bp->pages->activate->slug );
		} else {
			define( 'BBOSS_ACTIVATION_SLUG', 'activate' );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_define_slugs' ) && ! function_exists( 'bp_core_define_slugs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_define_slugs()}.
	 *
	 * @deprecated Use bboss_core_define_slugs() instead.
	 */
	function bp_core_define_slugs() {
		return bboss_core_define_slugs();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_setup_globals', 'bp_core_define_slugs', 11 );

/**
 * Fetch an array of users based on the parameters passed.
 *
 * Since BuddyPress 1.7, bboss_core_get_users() uses BBoss_User_Query. If you
 * need backward compatibility with BBoss_Core_User::get_users(), filter the
 * bp_use_legacy_user_query value, returning true.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 7.0.0 Added `xprofile_query` parameter. Added `user_ids` parameter.
 * @since BuddyBoss 2.3.90 Added `xprofile_query` parameter. Added `user_ids` parameter.
 *
 * @param array|string $args {
 *     Array of arguments. All are optional. See {@link BBoss_User_Query} for
 *     a more complete description of arguments.
 *     @type string       $type                Sort order. Default: 'active'.
 *     @type int          $user_id             Limit results to friends of a user. Default: false.
 *     @type mixed        $exclude             IDs to exclude from results. Default: false.
 *     @type string       $search_terms        Limit to users matching search terms. Default: false.
 *     @type string       $meta_key            Limit to users with a meta_key. Default: false.
 *     @type string       $meta_value          Limit to users with a meta_value (with meta_key). Default: false.
 *     @type array|string $member_type         Array or comma-separated string of profile types.
 *     @type array|string $member_type__in     Array or comma-separated string of profile types.
 *                                             `$member_type` takes precedence over this parameter.
 *     @type array|string $member_type__not_in Array or comma-separated string of profile types to be excluded.
 *     @type mixed        $include             Limit results by user IDs. Default: false.
 *     @type mixed        $user_ids            IDs corresponding to the users. Default: false.
 *     @type int          $per_page            Results per page. Default: 20.
 *     @type int          $page                Page of results. Default: 1.
 *     @type bool         $populate_extras     Fetch optional extras. Default: true.
 *     @type string|bool  $count_total         How to do total user count. Default: 'count_query'.
 * }
 * @return array
 */
function bboss_core_get_users( $args = '' ) {
	static $bp_core_get_users = array();
	// Parse the user query arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'type'                => 'active',      // Active, newest, alphabetical, random or popular.
			'user_id'             => false,         // Pass a user_id to limit to only friend connections for this user.
			'exclude'             => false,         // Users to exclude from results.
			'search_terms'        => false,         // Limit to users that match these search terms.
			'meta_key'            => false,         // Limit to users who have this piece of usermeta.
			'meta_value'          => false,         // With meta_key, limit to users where usermeta matches this value.
			'member_type'         => '',
			'member_type__in'     => '',
			'member_type__not_in' => '',
			'include'             => false,         // Pass comma separated list of user_ids to limit to only these users.
			'user_ids'            => false,
			'per_page'            => 20,            // The number of results to return per page.
			'page'                => 1,             // The page to return if limiting per page.
			'populate_extras'     => true,          // Fetch the last active, where the user is a friend, total friend count, latest update.
			'xprofile_query'      => false,
			'count_total'         => 'count_query', // What kind of total user count to do, if any. 'count_query', 'sql_calc_found_rows', or false.
		),
		'core_get_users'
	);

	// For legacy users. Use of BP_Core_User::get_users() is deprecated.
	if ( apply_filters( 'bp_use_legacy_user_query', false, __FUNCTION__, $r ) ) {
		$retval = BBoss_Core_User::get_users(
			$r['type'],
			$r['per_page'],
			$r['page'],
			$r['user_id'],
			$r['include'],
			$r['search_terms'],
			$r['populate_extras'],
			$r['exclude'],
			$r['meta_key'],
			$r['meta_value']
		);

		// Default behavior as of BuddyPress 1.7.0.
	} else {

		// Get users like we were asked to do...
		$cache_key = 'bp_core_get_users_' . md5( maybe_serialize( $r ) );
		if ( ! isset( $bp_core_get_users[ $cache_key ] ) ) {
			$users = new BBoss_User_Query( $r );

			$bp_core_get_users[ $cache_key ] = $users;
		} else {
			$users = $bp_core_get_users[ $cache_key ];
		}

		// ...but reformat the results to match bp_core_get_users() behavior.
		$retval = array(
			'users' => array_values( $users->results ),
			'total' => $users->total_users,
		);
	}

	/**
	 * Filters the results of the user query.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $retval Array of users for the current query.
	 * @param array $r      Array of parsed query arguments.
	 */
	return apply_filters( 'bp_core_get_users', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_users' ) && ! function_exists( 'bp_core_get_users' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_users()}.
	 *
	 * @deprecated Use bboss_core_get_users() instead.
	 */
	function bp_core_get_users( $args = '' ) {
		return bboss_core_get_users( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the domain for the passed user: e.g. http://example.com/members/andy/.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int         $user_id       The ID of the user.
 * @param string|bool $user_nicename Optional. user_nicename of the user.
 * @param string|bool $user_login    Optional. user_login of the user.
 * @return string
 */
function bboss_core_get_user_domain( $user_id = 0, $user_nicename = false, $user_login = false ) {

	if ( empty( $user_id ) ) {
		return;
	}

	$username = bboss_core_get_username( $user_id, $user_nicename, $user_login );

	if ( 'unique_identifier' === bboss_get_profile_slug_format() ) {
		$username = bboss_core_get_user_slug( $user_id );
		if ( empty( $username ) ) {
			$username = bboss_set_user_profile_slug( $user_id );
		}
	}

	if ( bboss_is_username_compatibility_mode() ) {
		$username = rawurlencode( $username );
	}

	$after_domain = bboss_core_enable_root_profiles() ? $username : bboss_get_members_root_slug() . '/' . $username;
	$domain       = trailingslashit( bboss_get_root_domain() . '/' . $after_domain );

	// Don't use this filter.  Subject to removal in a future release.
	// Use the 'bp_core_get_user_domain' filter instead.
	$domain = apply_filters( 'bp_core_get_user_domain_pre_cache', $domain, $user_id, $user_nicename, $user_login );

	$user_data = get_userdata( $user_id );
	if ( empty( $user_data ) ) {
		$domain = '';
	}
	/**
	 * Filters the domain for the passed user.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string $domain        Domain for the passed user.
	 * @param int    $user_id       ID of the passed user.
	 * @param string $user_nicename User nicename of the passed user.
	 * @param string $user_login    User login of the passed user.
	 */
	return apply_filters( 'bp_core_get_user_domain', $domain, $user_id, $user_nicename, $user_login );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_domain' ) && ! function_exists( 'bp_core_get_user_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_domain()}.
	 *
	 * @deprecated Use bboss_core_get_user_domain() instead.
	 */
	function bp_core_get_user_domain( $user_id = 0, $user_nicename = false, $user_login = false ) {
		return bboss_core_get_user_domain( $user_id, $user_nicename, $user_login );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch everything in the wp_users table for a user, without any usermeta.
 *
 * @since BuddyPress 1.2.0
 *
 * @param  int $user_id The ID of the user.
 * @return array|bool Array of data on success, boolean false on failure.
 */
function bboss_core_get_core_userdata( $user_id = 0 ) {
	if ( empty( $user_id ) ) {
		return false;
	}

	// Get core user data.
	$userdata = BBoss_Core_User::get_core_userdata( $user_id );

	/**
	 * Filters the userdata for a passed user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array|bool $userdata Array of user data for a passed user on success, boolean false on failure.
	 */
	return apply_filters( 'bp_core_get_core_userdata', $userdata );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_core_userdata' ) && ! function_exists( 'bp_core_get_core_userdata' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_core_userdata()}.
	 *
	 * @deprecated Use bboss_core_get_core_userdata() instead.
	 */
	function bp_core_get_core_userdata( $user_id = 0 ) {
		return bboss_core_get_core_userdata( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the ID of a user, based on user_login.
 *
 * No longer used.
 *
 * @todo Deprecate.
 *
 * @param string $user_login user_login of the user being queried.
 * @return int
 */
function bboss_core_get_displayed_userid( $user_login ) {
	return apply_filters( 'bp_core_get_displayed_userid', bboss_core_get_userid( $user_login ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_displayed_userid' ) && ! function_exists( 'bp_core_get_displayed_userid' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_displayed_userid()}.
	 *
	 * @deprecated Use bboss_core_get_displayed_userid() instead.
	 */
	function bp_core_get_displayed_userid( $user_login ) {
		return bboss_core_get_displayed_userid( $user_login );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user ID based on a user's user_login.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $username user_login to check.
 * @return int|null The ID of the matched user on success, null on failure.
 */
function bboss_core_get_userid( $username = '' ) {
	if ( empty( $username ) ) {
		return false;
	}

	$user = get_user_by( 'login', $username );

	/**
	 * Filters the ID of a user, based on user_login.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param int|null $value    ID of the user or null.
	 * @param string   $username User login to check.
	 */
	return apply_filters( 'bp_core_get_userid', ! empty( $user->ID ) ? $user->ID : null, $username );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userid' ) && ! function_exists( 'bp_core_get_userid' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userid()}.
	 *
	 * @deprecated Use bboss_core_get_userid() instead.
	 */
	function bp_core_get_userid( $username = '' ) {
		return bboss_core_get_userid( $username );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user ID based on user_nicename.
 *
 * @since BuddyPress 1.2.3
 *
 * @param string $user_nicename user_nicename to check.
 * @return int|null The ID of the matched user on success, null on failure.
 */
function bboss_core_get_userid_from_nicename( $user_nicename = '' ) {
	if ( empty( $user_nicename ) ) {
		return false;
	}

	$user = get_user_by( 'slug', $user_nicename );

	/**
	 * Filters the user ID based on user_nicename.
	 *
	 * @since BuddyPress 1.2.3
	 *
	 * @param int|null $value         ID of the user or null.
	 * @param string   $user_nicename User nicename to check.
	 */
	return apply_filters( 'bp_core_get_userid_from_nicename', ! empty( $user->ID ) ? $user->ID : null, $user_nicename );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userid_from_nicename' ) && ! function_exists( 'bp_core_get_userid_from_nicename' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userid_from_nicename()}.
	 *
	 * @deprecated Use bboss_core_get_userid_from_nicename() instead.
	 */
	function bp_core_get_userid_from_nicename( $user_nicename = '' ) {
		return bboss_core_get_userid_from_nicename( $user_nicename );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user ID based on nickname.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $nickname nickname to check.
 * @return int|null The ID of the matched user on success, null on failure.
 */
function bboss_core_get_userid_from_nickname( $nickname ) {
	if ( empty( $nickname ) ) {
		return false;
	}

	static $cache = array();

	$cache_key = 'bp_core_get_userid_from_nickname' . $nickname;
	if ( ! isset( $cache[ $cache_key ] ) ) {
		$cache[ $cache_key ] = get_users(
			array(
				'meta_key'    => 'nickname',
				'meta_value'  => $nickname,
				'number'      => 1,
				'count_total' => false,
			)
		);

		$user = $cache[ $cache_key ] ? $cache[ $cache_key ][0] : null;
	} else {
		$user = $cache[ $cache_key ] ? $cache[ $cache_key ][0] : null;
	}

	return apply_filters( 'bp_core_get_userid_from_nickname', ! empty( $user->ID ) ? $user->ID : null, $nickname );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userid_from_nickname' ) && ! function_exists( 'bp_core_get_userid_from_nickname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userid_from_nickname()}.
	 *
	 * @deprecated Use bboss_core_get_userid_from_nickname() instead.
	 */
	function bp_core_get_userid_from_nickname( $nickname ) {
		return bboss_core_get_userid_from_nickname( $nickname );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve member info based on nickname.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $nickname nickname to check.
 * @return WP_User|null WP_User object on success, null on failure.
 */
function bboss_get_user_by_nickname( $nickname ) {
	$user_id = bboss_core_get_userid_from_nickname( $nickname );
	return $user_id ? get_user_by( 'ID', $user_id ) : null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_by_nickname' ) && ! function_exists( 'bp_get_user_by_nickname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_by_nickname()}.
	 *
	 * @deprecated Use bboss_get_user_by_nickname() instead.
	 */
	function bp_get_user_by_nickname( $nickname ) {
		return bboss_get_user_by_nickname( $nickname );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the username for a user based on their user id.
 *
 * This function is sensitive to the BP_ENABLE_USERNAME_COMPATIBILITY_MODE,
 * so it will return the user_login or user_nicename as appropriate.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int         $user_id       User ID to check.
 * @param string|bool $user_nicename Optional. user_nicename of user being checked.
 * @param string|bool $user_login    Optional. user_login of user being checked.
 * @return string The username of the matched user or an empty string if no user is found.
 */
function bboss_core_get_username( $user_id = 0, $user_nicename = false, $user_login = false ) {

	if ( ! $user_nicename && ! $user_login ) {
		// Pull an audible and maybe use the login over the nicename.
		if ( bboss_is_username_compatibility_mode() ) {
			$username = get_the_author_meta( 'login', $user_id );
		} else {
			$username = get_the_author_meta( 'nicename', $user_id );
		}
	} else {
		$username = bboss_is_username_compatibility_mode() ? $user_login : $user_nicename;
	}

	/**
	 * Filters the username based on originally provided user ID.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string $username Username determined by user ID.
	 */
	return apply_filters( 'bp_core_get_username', $username );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_username' ) && ! function_exists( 'bp_core_get_username' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_username()}.
	 *
	 * @deprecated Use bboss_core_get_username() instead.
	 */
	function bp_core_get_username( $user_id = 0, $user_nicename = false, $user_login = false ) {
		return bboss_core_get_username( $user_id, $user_nicename, $user_login );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user_nicename for a user based on their user_id.
 *
 * This should be used for linking to user profiles and anywhere else a
 * sanitized and unique slug to a user is needed.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int $user_id User ID to check.
 * @return string The username of the matched user or an empty string if no user is found.
 */
function bboss_members_get_user_nicename( $user_id ) {
	/**
	 * Filters the user_nicename based on originally provided user ID.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $username User nice name determined by user ID.
	 */
	return apply_filters( 'bp_members_get_user_nicename', get_the_author_meta( 'nicename', $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_get_user_nicename' ) && ! function_exists( 'bp_members_get_user_nicename' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_get_user_nicename()}.
	 *
	 * @deprecated Use bboss_members_get_user_nicename() instead.
	 */
	function bp_members_get_user_nicename( $user_id ) {
		return bboss_members_get_user_nicename( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the email address for the user based on user ID.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $uid User ID to check.
 * @return string The email for the matched user. Empty string if no user
 *                matches the $user_id.
 */
function bboss_core_get_user_email( $user_id ) {
	/**
	 * Filters the user email for user based on user ID.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string $email Email determined for the user.
	 */
	return apply_filters( 'bp_core_get_user_email', get_the_author_meta( 'email', $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_email' ) && ! function_exists( 'bp_core_get_user_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_email()}.
	 *
	 * @deprecated Use bboss_core_get_user_email() instead.
	 */
	function bp_core_get_user_email( $user_id ) {
		return bboss_core_get_user_email( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return a HTML formatted link for a user with the user's full name as the link text.
 *
 * Eg: <a href="http://andy.example.com/">Andy Peatling</a>
 *
 * Optional parameters will return just the name or just the URL. Those two are
 * returned as plain values, not escaped: the caller escapes them for its own context.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int  $user_id   User ID to check.
 * @param bool $no_anchor Disable URL and HTML and just return full name.
 *                        Default: false.
 * @param bool $just_link Disable full name and HTML and just return the URL
 *                        text. Default false.
 * @return string|bool The link text based on passed parameters, or false on
 *                     no match.
 */
function bboss_core_get_userlink( $user_id, $no_anchor = false, $just_link = false ) {
	$display_name = bboss_core_get_user_displayname( $user_id );

	if ( empty( $display_name ) ) {
		return false;
	}

	if ( ! empty( $no_anchor ) ) {
		return $display_name;
	}

	$url = bboss_core_get_user_domain( $user_id );

	if ( ! empty( $just_link ) ) {
		return $url;
	}

	/*
	 * The URL and the name are escaped here, where the link is built. The name cannot be
	 * trusted as HTML when it arrives: the 'bp_core_get_user_displayname' filters escape it
	 * and then decode it again (wp_specialchars_decode at priority 16). esc_html() does not
	 * encode an existing entity a second time.
	 */

	/**
	 * Filters the link text for the passed in user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value   Link text based on passed parameters.
	 * @param int    $user_id ID of the user to check.
	 */
	return apply_filters( 'bp_core_get_userlink', '<a href="' . esc_url( $url ) . '" data-bb-hp-profile="' . esc_attr( $user_id ) . '">' . esc_html( $display_name ) . '</a>', $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userlink' ) && ! function_exists( 'bp_core_get_userlink' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userlink()}.
	 *
	 * @deprecated Use bboss_core_get_userlink() instead.
	 */
	function bp_core_get_userlink( $user_id, $no_anchor = false, $just_link = false ) {
		return bboss_core_get_userlink( $user_id, $no_anchor, $just_link );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch the display name for a group of users.
 *
 * Uses the 'Name' field in xprofile if available. Falls back on WP
 * display_name, and then user_nicename.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $user_ids Array of user IDs to get display names for.
 * @return array Associative array of the format "id" => "displayname".
 */
function bboss_core_get_user_displaynames( $user_ids ) {

	// Sanitize.
	$user_ids = wp_parse_id_list( $user_ids );

	// Remove dupes and empties.
	$user_ids = array_unique( array_filter( $user_ids ) );

	if ( empty( $user_ids ) ) {
		return array();
	}

	// Warm the WP users cache with a targeted bulk update.
	cache_users( $user_ids );

	// Warm the xprofile caches this loop is about to read. bp_core_get_user_displayname() resolves
	// a name from the first/last/nickname field values and the per-user visibility rows; left cold
	// each of those is an individual query per user, so a 50-member loop pays ~13 queries per row
	// before a single name is rendered. Priming turns the whole batch into a handful of queries and
	// changes no behaviour — the per-user calls below read the very caches filled here.
	bboss_core_prime_user_displayname_caches( $user_ids );

	$retval = array();
	foreach ( $user_ids as $user_id ) {
		$retval[ $user_id ] = bboss_core_get_user_displayname( $user_id );
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_displaynames' ) && ! function_exists( 'bp_core_get_user_displaynames' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_displaynames()}.
	 *
	 * @deprecated Use bboss_core_get_user_displaynames() instead.
	 */
	function bp_core_get_user_displaynames( $user_ids ) {
		return bboss_core_get_user_displaynames( $user_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prime the caches that bboss_core_get_user_displayname() reads, for a batch of users.
 *
 * Fills three caches, all of which the single-user resolution already consults, so this is purely a
 * query-count optimisation with no effect on the value returned:
 *
 * - the WordPress user rows and their meta, via cache_users(): the name assembly falls back to the
 *   `first_name` / `last_name` / `nickname` user meta for a member whose profile field has no
 *   stored row, and ends its chain at user_nicename.
 *
 * - `bp_xprofile_data` for the First Name, Last Name and Nickname fields, via
 *   BBoss_XProfile_ProfileData::get_value_byid(), which is the same primer bboss_xprofile_get_field_data()
 *   goes through — one query per field for the whole batch instead of one per user per field.
 * - the visibility reads bboss_xprofile_get_hidden_fields_for_user() performs, through
 *   bboss_xprofile_prime_hidden_fields_for_users(): the user_data_exists() probe, the field-ids memo
 *   per distinct hidden-level set, and the user-meta fallback. Where a key cannot be predicted -
 *   a site filtering the hidden level set - the per-user call falls back to its own query and
 *   behaviour is unchanged.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $user_ids  User IDs whose display names are about to be resolved.
 * @param int   $viewer_id Optional. Viewer the names will be resolved for. Defaults to the current
 *                         viewer, which is what bboss_core_get_user_displayname() will use.
 */
function bboss_core_prime_user_displayname_caches( $user_ids, $viewer_id = 0 ) {
	$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );

	if ( empty( $user_ids ) || ! bboss_is_active( 'xprofile' ) ) {
		return;
	}

	if ( empty( $viewer_id ) ) {
		$viewer_id = bboss_core_get_viewer_user_id();
	}

	// Prime the WordPress user rows and their meta. bb_core_build_visible_display_name() reads the
	// `first_name` / `last_name` / `nickname` user meta whenever the matching profile field has no
	// stored row - the imported member whose name never reached the profile tables - and ends its
	// chain at user_nicename. bp_core_get_user_displaynames() warms those itself before calling
	// this, but the member-search re-test does not, and that one resolves up to
	// `bb_xprofile_user_search_visibility_candidate_limit` names on an anonymous request. Core's
	// own primer answers the whole batch in two queries and skips anything already cached.
	cache_users( $user_ids );

	// Prime the name field values for the whole batch.
	if ( class_exists( 'BBoss_XProfile_ProfileData' ) ) {
		$name_field_ids = array_filter(
			array(
				(int) bboss_xprofile_firstname_field_id(),
				(int) bboss_xprofile_lastname_field_id(),
				(int) bboss_xprofile_nickname_field_id(),
			)
		);

		foreach ( array_unique( $name_field_ids ) as $field_id ) {
			BBoss_XProfile_ProfileData::get_value_byid( $field_id, $user_ids );
		}
	}

	// Prime the visibility reads. Shared with the member-search producers, which resolve the same
	// caches once per matched row - keeping one primer means the two cannot drift into priming
	// different subsets of what the resolution actually reads.
	bboss_xprofile_prime_hidden_fields_for_users( $user_ids, $viewer_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_prime_user_displayname_caches' ) && ! function_exists( 'bb_core_prime_user_displayname_caches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_prime_user_displayname_caches()}.
	 *
	 * @deprecated Use bboss_core_prime_user_displayname_caches() instead.
	 */
	function bb_core_prime_user_displayname_caches( $user_ids, $viewer_id = 0 ) {
		return bboss_core_prime_user_displayname_caches( $user_ids, $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch the display name for a user.
 *
 * @since BuddyPress 1.0.1
 * @since BuddyBoss 2.5.90 Added the `$current_user_id` parameter.
 *
 * @param int|string|bool $user_id_or_username User ID or username.
 * @param int             $current_user_id   Optional. ID of the user viewing the profile. Default
 *                                             0, which resolves the viewer from the current request.
 *                                             Pass bboss_core_guest_viewer_id() to force the public,
 *                                             logged-out view - required when the audience is
 *                                             provably not a member (an invitation email sent to a
 *                                             plain email address).
 * @return string|bool The display name for the user in question, or false if
 *                     user not found.
 */
function bboss_core_get_user_displayname( $user_id_or_username, $current_user_id = 0 ) {
	if ( empty( $user_id_or_username ) ) {
		return false;
	}

	if ( ! is_numeric( $user_id_or_username ) ) {
		$user_id = bboss_core_get_userid( $user_id_or_username );
	} else {
		$user_id = $user_id_or_username;
	}

	if ( empty( $user_id ) ) {
		return false;
	}

	if ( empty( $current_user_id ) ) {
		// Not bp_loggedin_user_id() directly: in a REST request BuddyPress' logged-in global can
		// still be 0 while WordPress has already resolved the user, which would serve an
		// authenticated caller the guest-level redaction of someone else's name. See
		// bb_core_get_viewer_user_id().
		$current_user_id = bboss_core_get_viewer_user_id();
	}

	$list_fields = bboss_xprofile_get_hidden_fields_for_user( $user_id, $current_user_id );

	// The site-wide Display Name Format can drop a name part for EVERYONE - the "First Name" and
	// "Nickname" formats leave the surname out of the visible name entirely, whether or not the
	// Last Name field is enabled - independently of any per-field visibility level. That
	// format-level hide never enters bp_xprofile_get_hidden_fields_for_user(), so it has to be
	// asked about separately: the format -> display_name resync is a manual repair tool rather than
	// something that runs on every save, so a stored display_name that has drifted to the full name
	// would otherwise hand a guest the very name part the format exists to suppress.
	$active_display_format  = function_exists( 'bboss_core_display_name_format' ) ? bboss_core_display_name_format() : 'first_last_name';
	$format_hides_last_name = in_array( $active_display_format, array( 'first_name', 'nickname' ), true );

	// Only a hidden NAME field can change the visible name. bp_xprofile_get_hidden_fields_for_user()
	// reports EVERY restricted field on the profile - a Phone, an Address, any custom field - so
	// testing that list for emptiness stood the stored display_name down for members whose name
	// parts are entirely public. Where the column had drifted away from "First Last" that did not
	// merely rebuild it, it DISCLOSED a name part the column withheld: a member with a public
	// surname but a display_name of just "bb3" was rendered to guests as "bb3 Smith1" because one
	// unrelated field was set to friends-only. And because a field's own default_visibility applies
	// to every member with no per-user row, a single restricted field definition turned the rebuild
	// on for the whole member table at once.
	//
	// The two sibling producers written for this same fix already scope it this way -
	// BP_REST_Members_Endpoint::get_visible_display_name() and
	// BuddyBoss\Sharing\Helpers\Member_Name::redacted_display_name() both test the two name field
	// ids rather than the whole hidden list - so this keeps the three in agreement.
	$name_field_ids = array_filter(
		array(
			(int) bboss_xprofile_firstname_field_id(),
			(int) bboss_xprofile_lastname_field_id(),
		)
	);

	$hidden_name_fields = array_intersect( array_map( 'intval', (array) $list_fields ), $name_field_ids );

	if ( ! empty( $hidden_name_fields ) || $format_hides_last_name ) {
		// Something has to be withheld from this viewer, so the answer cannot come from the stored
		// display_name column at all - it is a derived value that drifts, and removing a name part
		// from a drifted string is not decidable. Assemble the name from the fields this viewer may
		// see instead; see bb_core_build_visible_display_name(). That is also what the logged-in
		// path resolves (xprofile_filter_get_user_display_name()), so guest and member agree.
		$full_name = bboss_core_build_visible_display_name( $user_id, $list_fields );
	} else {
		// Nothing is hidden from this viewer, so the stored column IS the public name and is
		// returned untouched - which is what keeps a deliberately customised display name intact.
		//
		// That read fires `get_the_author_display_name`, which is where
		// bb_core_filter_the_author_display_name() applies this same redaction to WordPress core's
		// own author output. Without the marker the two chase each other: the column would come
		// back already redacted, for the current REQUEST's viewer rather than the
		// $current_user_id this call was asked about. try/finally so a throw cannot leave the
		// marker raised for the rest of the request, which would stand those filters down and fail
		// OPEN on the surfaces they protect.
		bboss_core_is_resolving_user_displayname( true );

		try {
			$full_name = get_the_author_meta( 'display_name', $user_id );

			if ( empty( $full_name ) ) {
				$full_name = get_the_author_meta( 'nickname', $user_id );
			}
		} finally {
			bboss_core_is_resolving_user_displayname( false );
		}
	}

	$user_data = get_userdata( $user_id );

	// Redacting every part of a name can leave nothing behind - a member whose only stored name was
	// the hidden one, with no nickname to fall back to. Never return a blank label: user_nicename is
	// public and cannot carry a hidden name part.
	if ( '' === trim( (string) $full_name ) && ! empty( $user_data ) ) {
		$full_name = $user_data->user_nicename;
	}

	if ( empty( $full_name ) && empty( $user_data ) ) {
		$full_name = __( 'Deleted User', 'buddyboss' );
	}

	/**
	 * Filters the display name for the passed in user.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string $fullname Display name for the user.
	 * @param int    $user_id  ID of the user to check.
	 */
	return apply_filters( 'bp_core_get_user_displayname', trim( $full_name ), $user_id, $current_user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_displayname' ) && ! function_exists( 'bp_core_get_user_displayname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_displayname()}.
	 *
	 * @deprecated Use bboss_core_get_user_displayname() instead.
	 */
	function bp_core_get_user_displayname( $user_id_or_username, $current_user_id = 0 ) {
		return bboss_core_get_user_displayname( $user_id_or_username, $current_user_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_core_get_user_displayname', 'wp_filter_kses' );
add_filter( 'bp_core_get_user_displayname', 'strip_tags', 1 );
add_filter( 'bp_core_get_user_displayname', 'trim' );
add_filter( 'bp_core_get_user_displayname', 'stripslashes' );
add_filter( 'bp_core_get_user_displayname', 'esc_html' );
add_filter( 'bp_core_get_user_displayname', 'wp_specialchars_decode', 16 );

/**
 * Whether a member display-name resolution is currently reading the stored `display_name` column.
 *
 * The resolver bboss_core_get_user_displayname() takes the stored column as its INPUT and strips the name parts the
 * viewer may not see out of it. It reads that column with get_the_author_meta(), which is also the
 * hook BuddyBoss uses to apply the same redaction to WordPress core's author output
 * (bboss_core_filter_the_author_display_name()). Left unmarked the two chase each other: the
 * resolution asks core for the column, core hands back a name already redacted for the current
 * request's viewer - not for the `$current_user_id` the resolution was asked about - and every
 * resolution costs two.
 *
 * While this reports true, the WordPress-core author filters stand down and leave the stored value
 * alone. It is a re-entrancy marker, not a switch: nothing outside those filters should consult it,
 * and nothing should leave it raised.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param bool|null $resolving Optional. True to mark a resolution as started, false to mark it as
 *                             finished, null (default) to only read the current state.
 * @return bool Whether a resolution is in progress.
 */
function bboss_core_is_resolving_user_displayname( $resolving = null ) {
	static $depth = 0;

	if ( true === $resolving ) {
		++$depth;
	} elseif ( false === $resolving ) {
		$depth = max( 0, $depth - 1 );
	}

	return $depth > 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_is_resolving_user_displayname' ) && ! function_exists( 'bb_core_is_resolving_user_displayname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_is_resolving_user_displayname()}.
	 *
	 * @deprecated Use bboss_core_is_resolving_user_displayname() instead.
	 */
	function bb_core_is_resolving_user_displayname( $resolving = null ) {
		return bboss_core_is_resolving_user_displayname( $resolving );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user link for the user based on user email address.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $email The email address for the user.
 * @return string The link to the users home base. False on no match.
 */
function bboss_core_get_userlink_by_email( $email ) {
	$user = get_user_by( 'email', $email );

	/**
	 * Filters the user link for the user based on user email address.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string|bool $value URL for the user if found, otherwise false.
	 */
	return apply_filters( 'bp_core_get_userlink_by_email', bboss_core_get_userlink( $user->ID, false, false, true ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userlink_by_email' ) && ! function_exists( 'bp_core_get_userlink_by_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userlink_by_email()}.
	 *
	 * @deprecated Use bboss_core_get_userlink_by_email() instead.
	 */
	function bp_core_get_userlink_by_email( $email ) {
		return bboss_core_get_userlink_by_email( $email );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the user link for the user based on the supplied identifier.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $username If BP_ENABLE_USERNAME_COMPATIBILITY_MODE is set,
 *                         this should be user_login, otherwise it should
 *                         be user_nicename.
 * @return string|bool The link to the user's domain, false on no match.
 */
function bboss_core_get_userlink_by_username( $username ) {
	if ( bboss_is_username_compatibility_mode() ) {
		$user_id = bboss_core_get_userid( $username );
	} else {
		$user_id = bboss_core_get_userid_from_nicename( $username );
	}

	/**
	 * Filters the user link for the user based on username.
	 *
	 * @since BuddyPress 1.0.1
	 *
	 * @param string|bool $value URL for the user if found, otherwise false.
	 */
	return apply_filters( 'bp_core_get_userlink_by_username', bboss_core_get_userlink( $user_id, false, false, true ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_userlink_by_username' ) && ! function_exists( 'bp_core_get_userlink_by_username' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_userlink_by_username()}.
	 *
	 * @deprecated Use bboss_core_get_userlink_by_username() instead.
	 */
	function bp_core_get_userlink_by_username( $username ) {
		return bboss_core_get_userlink_by_username( $username );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total number of members for the installation.
 *
 * Note that this is a raw count of non-spam, activated users. It does not
 * account for users who have logged activity (last_active). See
 * {@link bboss_core_get_active_member_count()}.
 *
 * @since BuddyPress 1.2.0
 *
 * @return int The total number of members.
 */
function bboss_core_get_total_member_count() {
	global $wpdb;

	$count = wp_cache_get( 'bp_total_member_count', 'bp' );

	if ( false === $count ) {
		$status_sql = bboss_core_get_status_sql();
		$count      = $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->users} WHERE {$status_sql}" ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $status_sql is the constant clause from bp_core_get_status_sql(); table name from $wpdb.
		wp_cache_set( 'bp_total_member_count', $count, 'bp' );
	}

	/**
	 * Filters the total number of members for the installation.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $count Total number of members.
	 */
	return apply_filters( 'bp_core_get_total_member_count', $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_total_member_count' ) && ! function_exists( 'bp_core_get_total_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_total_member_count()}.
	 *
	 * @deprecated Use bboss_core_get_total_member_count() instead.
	 */
	function bp_core_get_total_member_count() {
		return bboss_core_get_total_member_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total number of members for the installation.
 *
 * @since BuddyPress 1.2.9.1
 *
 * @return int The total number of members.
 */
function bboss_core_get_all_member_count() {
	add_filter( 'bp_ajax_querystring', 'bp_member_object_template_results_members_all_scope', 20, 2 );
	bboss_has_members( bboss_ajax_querystring( 'members' ) );
	$count = $GLOBALS['members_template']->total_member_count;
	remove_filter( 'bp_ajax_querystring', 'bp_member_object_template_results_members_all_scope', 20, 2 );

	/**
	 * Filters the total number of members for the installation.
	 *
	 * @since BuddyPress 1.2.9.1
	 *
	 * @param int $count Total number of members.
	 */
	return apply_filters( 'bp_core_get_all_member_count', $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_all_member_count' ) && ! function_exists( 'bp_core_get_all_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_all_member_count()}.
	 *
	 * @deprecated Use bboss_core_get_all_member_count() instead.
	 */
	function bp_core_get_all_member_count() {
		return bboss_core_get_all_member_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Object template results members all scope.
 *
 * @since BuddyBoss 1.2.10
 */
function bboss_member_object_template_results_members_all_scope( $querystring, $object ) {
	if ( 'members' !== $object ) {
		return $querystring;
	}

	$querystring = bboss_parse_args( $querystring );

	if (
		bboss_is_active( 'activity' ) &&
		bboss_is_activity_follow_active() &&
		isset( $querystring['scope'] ) &&
		(
			'following' === $querystring['scope'] ||
			'followers' === $querystring['scope']
		)

	) {
		$counts = bboss_total_follow_counts();
		if ( 'following' === $querystring['scope'] && ! empty( $counts['following'] ) ) {
			unset( $querystring['include'] );
		} elseif ( 'followers' === $querystring['scope'] && ! empty( $counts['followers'] ) ) {
			unset( $querystring['include'] );
		}
	}

	$querystring['scope']    = 'all';
	$querystring['page']     = 1;
	$querystring['per_page'] = '1';
	$querystring['user_id']  = 0;
	return http_build_query( $querystring );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_object_template_results_members_all_scope' ) && ! function_exists( 'bp_member_object_template_results_members_all_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_object_template_results_members_all_scope()}.
	 *
	 * @deprecated Use bboss_member_object_template_results_members_all_scope() instead.
	 */
	function bp_member_object_template_results_members_all_scope( $querystring, $object ) {
		return bboss_member_object_template_results_members_all_scope( $querystring, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total number of members, limited to those members with last_activity.
 *
 * @since BuddyPress 1.6.0
 *
 * @return int The number of active members.
 */
function bboss_core_get_active_member_count() {
	global $wpdb;

	$count = get_transient( 'bp_active_member_count' );
	if ( false === $count ) {
		$bp = bboss();

		// Avoid a costly join by splitting the lookup.
		if ( is_multisite() ) {
			$sql = "SELECT ID FROM {$wpdb->users} WHERE (user_status != 0 OR deleted != 0 OR user_status != 0)";
		} else {
			$sql = "SELECT ID FROM {$wpdb->users} WHERE user_status != 0";
		}

		$exclude_users     = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql is one of the two literal statements above (table name $wpdb->users, no variable input).
		$exclude_users_sql = ! empty( $exclude_users ) ? 'AND user_id NOT IN (' . implode( ',', wp_parse_id_list( $exclude_users ) ) . ')' : '';
		$count             = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(user_id) FROM {$bp->members->table_name_last_activity} WHERE component = %s AND type = 'last_activity' {$exclude_users_sql}", $bp->members->id ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $exclude_users_sql is an int list from wp_parse_id_list() or empty; table name from buddypress().

		set_transient( 'bp_active_member_count', $count );
	}

	/**
	 * Filters the total number of members for the installation limited to those with last_activity.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param int $count Total number of active members.
	 */
	return apply_filters( 'bp_core_get_active_member_count', $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_active_member_count' ) && ! function_exists( 'bp_core_get_active_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_active_member_count()}.
	 *
	 * @deprecated Use bboss_core_get_active_member_count() instead.
	 */
	function bp_core_get_active_member_count() {
		return bboss_core_get_active_member_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Process a spammed or unspammed user.
 *
 * This function is called from three places:
 *
 * - in bboss_settings_action_capabilities() (from the front-end)
 * - by bboss_core_mark_user_spam_admin()    (from wp-admin)
 * - bboss_core_mark_user_ham_admin()        (from wp-admin)
 *
 * @since BuddyPress 1.6.0
 *
 * @param int    $user_id       The ID of the user being spammed/hammed.
 * @param string $status        'spam' if being marked as spam, 'ham' otherwise.
 * @param bool   $do_wp_cleanup True to force the cleanup of WordPress content
 *                              and status, otherwise false. Generally, this should
 *                              only be false if WordPress is expected to have
 *                              performed this cleanup independently, as when hooked
 *                              to 'make_spam_user'.
 * @return bool True on success, false on failure.
 */
function bboss_core_process_spammer_status( $user_id, $status, $do_wp_cleanup = true ) {
	global $wpdb;

	// Bail if no user ID.
	if ( empty( $user_id ) ) {
		return;
	}

	// Bail if user ID is super admin.
	if ( is_super_admin( $user_id ) ) {
		return;
	}

	$is_spam = ( 'spam' == $status );

	// Only you can prevent infinite loops.
	remove_action( 'make_spam_user', 'bp_core_mark_user_spam_admin' );
	remove_action( 'make_ham_user', 'bp_core_mark_user_ham_admin' );

	// Force the cleanup of WordPress content and status for multisite configs.
	if ( $do_wp_cleanup ) {

		// Get the blogs for the user.
		$blogs = get_blogs_of_user( $user_id, true );

		foreach ( (array) array_values( $blogs ) as $details ) {

			// Do not mark the main or current root blog as spam.
			if ( 1 == $details->userblog_id || bboss_get_root_blog_id() == $details->userblog_id ) {
				continue;
			}

			// Update the blog status.
			update_blog_status( $details->userblog_id, 'spam', $is_spam );
		}

		// Finally, mark this user as a spammer.
		if ( is_multisite() ) {
			wp_update_user(
				array(
					'ID'   => $user_id,
					'spam' => $is_spam,
				)
			);
		}
	}

	// Update the user status.
	$wpdb->update( $wpdb->users, array( 'user_status' => $is_spam ), array( 'ID' => $user_id ) );

	// Clean user cache.
	clean_user_cache( $user_id );

	if ( ! is_multisite() ) {
		// Call multisite actions in single site mode for good measure.
		if ( true === $is_spam ) {

			/**
			 * Fires at end of processing spammer in Dashboard if not multisite and user is spam.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param int $value user ID.
			 */
			do_action( 'make_spam_user', $user_id );
		} else {

			/**
			 * Fires at end of processing spammer in Dashboard if not multisite and user is not spam.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param int $value user ID.
			 */
			do_action( 'make_ham_user', $user_id );
		}
	}

	// Hide this user's activity.
	if ( ( true === $is_spam ) && bboss_is_active( 'activity' ) ) {
		bboss_activity_hide_user_activity( $user_id );
	}

	// We need a special hook for is_spam so that components can delete data at spam time.
	if ( true === $is_spam ) {

		/**
		 * Fires at the end of the process spammer process if the user is spam.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param int $value Displayed user ID.
		 */
		do_action( 'bp_make_spam_user', $user_id );
	} else {

		/**
		 * Fires at the end of the process spammer process if the user is not spam.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param int $value Displayed user ID.
		 */
		do_action( 'bp_make_ham_user', $user_id );
	}

	/**
	 * Fires at the end of the process for hanlding spammer status.
	 *
	 * @since BuddyPress 1.5.5
	 *
	 * @param int  $user_id ID of the processed user.
	 * @param bool $is_spam The determined spam status of processed user.
	 */
	do_action( 'bp_core_process_spammer_status', $user_id, $is_spam );

	// Put things back how we found them.
	add_action( 'make_spam_user', 'bp_core_mark_user_spam_admin' );
	add_action( 'make_ham_user', 'bp_core_mark_user_ham_admin' );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_process_spammer_status' ) && ! function_exists( 'bp_core_process_spammer_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_process_spammer_status()}.
	 *
	 * @deprecated Use bboss_core_process_spammer_status() instead.
	 */
	function bp_core_process_spammer_status( $user_id, $status, $do_wp_cleanup = true ) {
		return bboss_core_process_spammer_status( $user_id, $status, $do_wp_cleanup );
	}
}
// @bbwt-com-end compat-layer

/**
 * Hook to WP's make_spam_user and run our custom BP spam functions.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id The user ID passed from the make_spam_user hook.
 */
function bboss_core_mark_user_spam_admin( $user_id ) {
	bboss_core_process_spammer_status( $user_id, 'spam', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_mark_user_spam_admin' ) && ! function_exists( 'bp_core_mark_user_spam_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_mark_user_spam_admin()}.
	 *
	 * @deprecated Use bboss_core_mark_user_spam_admin() instead.
	 */
	function bp_core_mark_user_spam_admin( $user_id ) {
		return bboss_core_mark_user_spam_admin( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'make_spam_user', 'bp_core_mark_user_spam_admin' );

/**
 * Hook to WP's make_ham_user and run our custom BP spam functions.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id The user ID passed from the make_ham_user hook.
 */
function bboss_core_mark_user_ham_admin( $user_id ) {
	bboss_core_process_spammer_status( $user_id, 'ham', false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_mark_user_ham_admin' ) && ! function_exists( 'bp_core_mark_user_ham_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_mark_user_ham_admin()}.
	 *
	 * @deprecated Use bboss_core_mark_user_ham_admin() instead.
	 */
	function bp_core_mark_user_ham_admin( $user_id ) {
		return bboss_core_mark_user_ham_admin( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'make_ham_user', 'bp_core_mark_user_ham_admin' );

/**
 * Check whether a user has been marked as a spammer.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id The ID for the user.
 * @return bool True if spammer, otherwise false.
 */
function bboss_is_user_spammer( $user_id = 0 ) {

	// No user to check.
	if ( empty( $user_id ) ) {
		return false;
	}

	$bp = bboss();

	// Assume user is not spam.
	$is_spammer = false;

	// Setup our user.
	$user = false;

	// Get locally-cached data if available.
	switch ( $user_id ) {
		case bboss_loggedin_user_id():
			$user = ! empty( $bp->loggedin_user->userdata ) ? $bp->loggedin_user->userdata : false;
			break;

		case bboss_displayed_user_id():
			$user = ! empty( $bp->displayed_user->userdata ) ? $bp->displayed_user->userdata : false;
			break;

		case bboss_get_member_user_id():
			global $members_template;
			$user = isset( $members_template ) && isset( $members_template->member ) ? $members_template->member : false;
			break;
	}

	// Manually get userdata if still empty.
	if ( empty( $user ) ) {
		$user = get_userdata( $user_id );
	}

	// No user found.
	if ( empty( $user ) ) {
		$is_spammer = false;

		// User found.
	} else {

		// Check if spam.
		if ( ! empty( $user->spam ) ) {
			$is_spammer = true;
		}

		if ( 1 == $user->user_status ) {
			$is_spammer = true;
		}
	}

	/**
	 * Filters whether a user is marked as a spammer.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $is_spammer Whether or not user is marked as spammer.
	 */
	return apply_filters( 'bp_is_user_spammer', (bool) $is_spammer );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_spammer' ) && ! function_exists( 'bp_is_user_spammer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_spammer()}.
	 *
	 * @deprecated Use bboss_is_user_spammer() instead.
	 */
	function bp_is_user_spammer( $user_id = 0 ) {
		return bboss_is_user_spammer( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user has been marked as deleted.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id The ID for the user.
 * @return bool True if deleted, otherwise false.
 */
function bboss_is_user_deleted( $user_id = 0 ) {

	// No user to check.
	if ( empty( $user_id ) ) {
		return false;
	}

	$bp = bboss();

	// Assume user is not deleted.
	$is_deleted = false;

	// Setup our user.
	$user = false;

	// Get locally-cached data if available.
	switch ( $user_id ) {
		case bboss_loggedin_user_id():
			$user = ! empty( $bp->loggedin_user->userdata ) ? $bp->loggedin_user->userdata : false;
			break;

		case bboss_displayed_user_id():
			$user = ! empty( $bp->displayed_user->userdata ) ? $bp->displayed_user->userdata : false;
			break;
	}

	// Manually get userdata if still empty.
	if ( empty( $user ) ) {
		$user = get_userdata( $user_id );
	}

	// No user found.
	if ( empty( $user ) ) {
		$is_deleted = true;

		// User found.
	} else {

		// Check if deleted.
		if ( ! empty( $user->deleted ) ) {
			$is_deleted = true;
		}

		if ( 2 == $user->user_status ) {
			$is_deleted = true;
		}
	}

	/**
	 * Filters whether a user is marked as deleted.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $is_deleted Whether or not user is marked as deleted.
	 */
	return apply_filters( 'bp_is_user_deleted', (bool) $is_deleted );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_deleted' ) && ! function_exists( 'bp_is_user_deleted' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_deleted()}.
	 *
	 * @deprecated Use bboss_is_user_deleted() instead.
	 */
	function bp_is_user_deleted( $user_id = 0 ) {
		return bboss_is_user_deleted( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a user is "active", ie neither deleted nor spammer.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id The user ID to check.
 * @return bool True if active, otherwise false.
 */
function bboss_is_user_active( $user_id = 0 ) {

	// Default to current user.
	if ( empty( $user_id ) && is_user_logged_in() ) {
		$user_id = bboss_loggedin_user_id();
	}

	// No user to check.
	if ( empty( $user_id ) ) {
		return false;
	}

	// Check spam.
	if ( bboss_is_user_spammer( $user_id ) ) {
		return false;
	}

	// Check deleted.
	if ( bboss_is_user_deleted( $user_id ) ) {
		return false;
	}

	// Assume true if not spam or deleted.
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_active' ) && ! function_exists( 'bp_is_user_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_active()}.
	 *
	 * @deprecated Use bboss_is_user_active() instead.
	 */
	function bp_is_user_active( $user_id = 0 ) {
		return bboss_is_user_active( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether user is not active.
 *
 * @since BuddyPress 1.6.0
 *
 * @todo No need for the user fallback checks, since they're done in
 *       bboss_is_user_active().
 *
 * @param int $user_id The user ID to check.
 * @return bool True if inactive, otherwise false.
 */
function bboss_is_user_inactive( $user_id = 0 ) {

	// Default to current user.
	if ( empty( $user_id ) && is_user_logged_in() ) {
		$user_id = bboss_loggedin_user_id();
	}

	// No user to check.
	if ( empty( $user_id ) ) {
		return false;
	}

	// Return the inverse of active.
	return ! bboss_is_user_active( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_inactive' ) && ! function_exists( 'bp_is_user_inactive' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_inactive()}.
	 *
	 * @deprecated Use bboss_is_user_inactive() instead.
	 */
	function bp_is_user_inactive( $user_id = 0 ) {
		return bboss_is_user_inactive( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update a user's last activity.
 *
 * @since BuddyPress 1.9.0
 *
 * @param int    $user_id ID of the user being updated.
 * @param string $time    Time of last activity, in 'Y-m-d H:i:s' format.
 * @return bool True on success, false on failure.
 */
function bboss_update_user_last_activity( $user_id = 0, $time = '' ) {

	// Fall back on current user.
	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	// Bail if the user id is 0, as there's nothing to update.
	if ( empty( $user_id ) ) {
		return false;
	}

	// Bail if this is switched user.
	$old_user = bboss_current_member_switched();
	if ( $old_user instanceof WP_User ) {
		return false;
	}

	// Fall back on current time.
	if ( empty( $time ) ) {
		$time = bboss_core_current_time();
	}

	return BBoss_Core_User::update_last_activity( $user_id, $time );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_user_last_activity' ) && ! function_exists( 'bp_update_user_last_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_user_last_activity()}.
	 *
	 * @deprecated Use bboss_update_user_last_activity() instead.
	 */
	function bp_update_user_last_activity( $user_id = 0, $time = '' ) {
		return bboss_update_user_last_activity( $user_id, $time );
	}
}
// @bbwt-com-end compat-layer


/**
 * Backward compatibility for 'last_activity' usermeta fetching.
 *
 * In BuddyPress 2.0, user last_activity data was moved out of usermeta. For
 * backward compatibility, we continue to mirror the data there. This function
 * serves two purposes: it warns plugin authors of the change, and it returns
 * the data from the proper location.
 *
 * @since BuddyPress 2.0.0
 * @since BuddyPress 2.9.3 Added the `$single` parameter.
 *
 * @access private For internal use only.
 *
 * @param null   $retval Null retval value.
 * @param int    $object_id ID of the user.
 * @param string $meta_key  Meta key being fetched.
 * @param bool   $single    Whether a single key is being fetched (vs an array).
 * @return string|null
 */
function bboss__bp_get_user_meta_last_activity_warning( $retval, $object_id, $meta_key, $single ) {
	static $warned = false;

	if ( 'last_activity' === $meta_key ) {
		// Don't send the warning more than once per pageload.
		if ( false === $warned ) {
			_doing_it_wrong( 'get_user_meta( $user_id, \'last_activity\' )', esc_html__( 'User last_activity data is no longer stored in usermeta. Use bp_get_user_last_activity() instead.', 'buddyboss' ), '2.0.0' );
			$warned = true;
		}

		$user_last_activity = bboss_get_user_last_activity( $object_id );
		if ( $single ) {
			return $user_last_activity;
		} else {
			return array( $user_last_activity );
		}
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_get_user_meta_last_activity_warning' ) && ! function_exists( '_bp_get_user_meta_last_activity_warning' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_get_user_meta_last_activity_warning()}.
	 *
	 * @deprecated Use bboss__bp_get_user_meta_last_activity_warning() instead.
	 */
	function _bp_get_user_meta_last_activity_warning( $retval, $object_id, $meta_key, $single ) {
		return bboss__bp_get_user_meta_last_activity_warning( $retval, $object_id, $meta_key, $single );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'get_user_metadata', '_bp_get_user_meta_last_activity_warning', 10, 4 );

/**
 * Backward compatibility for 'last_activity' usermeta setting.
 *
 * In BuddyPress 2.0, user last_activity data was moved out of usermeta. For
 * backward compatibility, we continue to mirror the data there. This function
 * serves two purposes: it warns plugin authors of the change, and it updates
 * the data in the proper location.
 *
 * @since BuddyPress 2.0.0
 *
 * @access private For internal use only.
 *
 * @param int    $meta_id    ID of the just-set usermeta row.
 * @param int    $object_id  ID of the user.
 * @param string $meta_key   Meta key being fetched.
 * @param string $meta_value Active time.
 */
function bboss__bp_update_user_meta_last_activity_warning( $meta_id, $object_id, $meta_key, $meta_value ) {
	if ( 'last_activity' === $meta_key ) {
		_doing_it_wrong( 'update_user_meta( $user_id, \'last_activity\' )', esc_html__( 'User last_activity data is no longer stored in usermeta. Use bp_update_user_last_activity() instead.', 'buddyboss' ), '2.0.0' );
		bboss_update_user_last_activity( $object_id, $meta_value );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_update_user_meta_last_activity_warning' ) && ! function_exists( '_bp_update_user_meta_last_activity_warning' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_update_user_meta_last_activity_warning()}.
	 *
	 * @deprecated Use bboss__bp_update_user_meta_last_activity_warning() instead.
	 */
	function _bp_update_user_meta_last_activity_warning( $meta_id, $object_id, $meta_key, $meta_value ) {
		return bboss__bp_update_user_meta_last_activity_warning( $meta_id, $object_id, $meta_key, $meta_value );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'update_user_metadata', '_bp_update_user_meta_last_activity_warning', 10, 4 );

/**
 * Get the last activity for a given user.
 *
 * @since BuddyPress 1.9.0
 *
 * @param int $user_id The ID of the user.
 * @return string Time of last activity, in 'Y-m-d H:i:s' format, or an empty
 *                string if none is found.
 */
function bboss_get_user_last_activity( $user_id = 0 ) {
	$activity = '';

	$last_activity = BBoss_Presence::bb_get_users_last_activity( $user_id );

	if ( ! empty( $last_activity[ $user_id ] ) ) {
		$activity = $last_activity[ $user_id ]['date_recorded'];
	}

	/**
	 * Filters the last activity for a given user.
	 *
	 * @since BuddyPress 1.9.0
	 *
	 * @param string $activity Time of last activity, in 'Y-m-d H:i:s' format or
	 *                         an empty string if none found.
	 * @param int    $user_id  ID of the user being checked.
	 */
	return apply_filters( 'bp_get_user_last_activity', $activity, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_last_activity' ) && ! function_exists( 'bp_get_user_last_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_last_activity()}.
	 *
	 * @deprecated Use bboss_get_user_last_activity() instead.
	 */
	function bp_get_user_last_activity( $user_id = 0 ) {
		return bboss_get_user_last_activity( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Migrate last_activity data from the usermeta table to the activity table.
 *
 * Generally, this function is only run when BP is upgraded to 2.0. It can also
 * be called directly from the BuddyBoss Tools panel.
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool
 */
function bboss_last_activity_migrate() {
	global $wpdb;

	$bp = bboss();

	// Wipe out existing last_activity data in the activity table -
	// this helps to prevent duplicates when pulling from the usermeta
	// table.
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->members->table_name_last_activity} WHERE component = %s AND type = 'last_activity'", $bp->members->id ) );

	// Remove usermeta entries for deleted users.
	$delete_query = "DELETE um FROM {$wpdb->usermeta} um LEFT JOIN {$wpdb->users} u ON um.user_id = u.ID WHERE um.meta_key = 'last_activity' AND u.ID IS NULL;";
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$wpdb->query( $delete_query );

	// Remove duplicate last_activity on user meta.
	// Query to delete duplicates based on the provided SQL logic.
	$delete_query = "DELETE dups FROM {$wpdb->usermeta} AS dups INNER JOIN ( SELECT user_id, MAX(umeta_id) AS max_id  FROM {$wpdb->usermeta} WHERE meta_key = 'last_activity' GROUP BY user_id ) AS keepers ON dups.user_id = keepers.user_id AND dups.meta_key = 'last_activity' AND dups.umeta_id <> keepers.max_id;";
	// Execute the query
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$wpdb->query( $delete_query );

	$sql = "INSERT INTO {$bp->members->table_name_last_activity} (`user_id`, `component`, `type`, `action`, `content`, `primary_link`, `item_id`, `date_recorded` ) (
		  SELECT user_id, '{$bp->members->id}' as component, 'last_activity' as type, '' as action, '' as content, '' as primary_link, 0 as item_id, meta_value AS date_recorded
		  FROM {$wpdb->usermeta}
		  WHERE
		    meta_key = 'last_activity'
	);";

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	return $wpdb->query( $sql );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_last_activity_migrate' ) && ! function_exists( 'bp_last_activity_migrate' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_last_activity_migrate()}.
	 *
	 * @deprecated Use bboss_last_activity_migrate() instead.
	 */
	function bp_last_activity_migrate() {
		return bboss_last_activity_migrate();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch every post that is authored by the given user for the current blog.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 *
 * @param int $user_id ID of the user being queried.
 * @return array Post IDs.
 */
function bboss_core_get_all_posts_for_user( $user_id = 0 ) {
	global $wpdb;

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	$cache_key = 'bp_get_all_posts_for_user_' . $user_id;
	$result    = wp_cache_get( $cache_key, 'bp_member' );

	if ( false === $result ) {
		$result = apply_filters( 'bp_core_get_all_posts_for_user', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_author = %d AND post_status = 'publish' AND post_type = 'post'", $user_id ) ) );
		wp_cache_set( $cache_key, $result, 'bp_member' );
	}

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_all_posts_for_user' ) && ! function_exists( 'bp_core_get_all_posts_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_all_posts_for_user()}.
	 *
	 * @deprecated Use bboss_core_get_all_posts_for_user() instead.
	 */
	function bp_core_get_all_posts_for_user( $user_id = 0 ) {
		return bboss_core_get_all_posts_for_user( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Process account deletion requests.
 *
 * Primarily used for self-deletions, as requested through Settings.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id Optional. ID of the user to be deleted. Default: the
 *                     logged-in user.
 * @return bool True on success, false on failure.
 */
function bboss_core_delete_account( $user_id = 0 ) {

	// Use logged in user ID if none is passed.
	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	// Site admins cannot be deleted.
	if ( is_super_admin( $user_id ) ) {
		return false;
	}

	// Extra checks if user is not deleting themselves.
	if ( bboss_loggedin_user_id() !== absint( $user_id ) ) {

		// Bail if current user cannot delete any users.
		if ( ! bboss_current_user_can( 'delete_users' ) ) {
			return false;
		}

		// Bail if current user cannot delete this user.
		// Capability on the root site (current_user_can_for_blog() is deprecated since WP 6.7).
		if ( is_multisite() && bboss_get_root_blog_id() !== get_current_blog_id() ) {
			switch_to_blog( bboss_get_root_blog_id() );
			$can_delete_user = current_user_can( 'delete_user', $user_id );
			restore_current_blog();
		} else {
			$can_delete_user = current_user_can( 'delete_user', $user_id );
		}
		if ( ! $can_delete_user ) {
			return false;
		}
	}

	/**
	 * Fires before the processing of an account deletion.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param int $user_id ID of the user account being deleted.
	 */
	do_action( 'bp_core_pre_delete_account', $user_id );

	// Specifically handle multi-site environment.
	if ( is_multisite() ) {
		if ( ! function_exists( 'wpmu_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/ms.php';
		}
		$retval = wpmu_delete_user( $user_id );

		// Single site user deletion.
	} else {
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		$retval = wp_delete_user( $user_id );
	}

	/**
	 * Fires after the deletion of an account.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param int $user_id ID of the user account that was deleted.
	 */
	do_action( 'bp_core_deleted_account', $user_id );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_delete_account' ) && ! function_exists( 'bp_core_delete_account' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_delete_account()}.
	 *
	 * @deprecated Use bboss_core_delete_account() instead.
	 */
	function bp_core_delete_account( $user_id = 0 ) {
		return bboss_core_delete_account( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a user's avatar when the user is deleted.
 *
 * @since BuddyPress 1.9.0
 *
 * @param int $user_id ID of the user who is about to be deleted.
 * @return bool True on success, false on failure.
 */
function bboss_core_delete_avatar_on_user_delete( $user_id ) {
	return bboss_core_delete_existing_avatar(
		array(
			'item_id' => $user_id,
			'object'  => 'user',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_delete_avatar_on_user_delete' ) && ! function_exists( 'bp_core_delete_avatar_on_user_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_delete_avatar_on_user_delete()}.
	 *
	 * @deprecated Use bboss_core_delete_avatar_on_user_delete() instead.
	 */
	function bp_core_delete_avatar_on_user_delete( $user_id ) {
		return bboss_core_delete_avatar_on_user_delete( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'bp_core_delete_avatar_on_user_delete' );
add_action( 'delete_user', 'bp_core_delete_avatar_on_user_delete' );

/**
 * Multibyte-safe ucfirst() support.
 *
 * Uses multibyte functions when available on the PHP build.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $str String to be upper-cased.
 * @return string
 */
function bboss_core_ucfirst( $str ) {
	if ( function_exists( 'mb_strtoupper' ) && function_exists( 'mb_substr' ) ) {
		$fc = mb_strtoupper( mb_substr( $str, 0, 1 ) );
		return $fc . mb_substr( $str, 1 );
	} else {
		return ucfirst( $str );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_ucfirst' ) && ! function_exists( 'bp_core_ucfirst' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_ucfirst()}.
	 *
	 * @deprecated Use bboss_core_ucfirst() instead.
	 */
	function bp_core_ucfirst( $str ) {
		return bboss_core_ucfirst( $str );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prevent spammers from logging in.
 *
 * When a user logs in, check if they have been marked as a spammer. If yes
 * then simply redirect them to the home page and stop them from logging in.
 *
 * @since BuddyPress 1.1.2
 *
 * @param WP_User|WP_Error $user Either the WP_User object or the WP_Error
 *                               object, as passed to the 'authenticate' filter.
 * @return WP_User|WP_Error If the user is not a spammer, return the WP_User
 *                          object. Otherwise a new WP_Error object.
 */
function bboss_core_boot_spammer( $user ) {

	// Check to see if the $user has already failed logging in, if so return $user as-is.
	if ( is_wp_error( $user ) || empty( $user ) ) {
		return $user;
	}

	// The user exists; now do a check to see if the user is a spammer
	// if the user is a spammer, stop them in their tracks!
	if ( is_a( $user, 'WP_User' ) && ( ( is_multisite() && (int) $user->spam ) || 1 == $user->user_status ) ) {
		return new WP_Error( 'invalid_username', __( '<strong>ERROR</strong>: Your account has been marked as a spammer.', 'buddyboss' ) );
	}

	// User is good to go!
	return $user;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_boot_spammer' ) && ! function_exists( 'bp_core_boot_spammer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_boot_spammer()}.
	 *
	 * @deprecated Use bboss_core_boot_spammer() instead.
	 */
	function bp_core_boot_spammer( $user ) {
		return bboss_core_boot_spammer( $user );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'authenticate', 'bp_core_boot_spammer', 30 );

/**
 * Delete last_activity data for the user when the user is deleted.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyBoss 3.8.3 Replaced the global `wp_cache_flush()` with
 *              targeted cache deletions scoped to the affected user, so the
 *              rest of the object cache stays warm when a user is deleted
 *              or marked as a spammer.
 *
 * @param int $user_id The user ID for the user to delete usermeta for.
 */
function bboss_core_remove_data( $user_id ) {

	// Remove last_activity data. Clears its own 'bp_last_activity' cache entry.
	BBoss_Core_User::delete_last_activity( $user_id );

	// Clear the legacy BuddyPress `bp_user_{$user_id}` cache entry. Platform no longer
	// sets it, but third-party code may. Caches that other members hold about this
	// user are cleared by each component's own remove-data listeners (for example
	// `friends_remove_data`, `bp_remove_follow_data` and `bb_messages_after_delete_user_message`).
	bboss_core_clear_user_object_cache( $user_id );
	// Clear the user's profile type caches and their cached `bb_user` row. Also hooked to
	// `delete_user`/`wpmu_delete_user` directly; called here so the
	// `bp_make_spam_user` flow is covered as well.
	bboss_members_clear_member_type_cache( $user_id );
	// Clear member count caches and transients.
	bboss_core_clear_member_count_caches();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_remove_data' ) && ! function_exists( 'bp_core_remove_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_remove_data()}.
	 *
	 * @deprecated Use bboss_core_remove_data() instead.
	 */
	function bp_core_remove_data( $user_id ) {
		return bboss_core_remove_data( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'bp_core_remove_data' );
add_action( 'delete_user', 'bp_core_remove_data' );
add_action( 'bp_make_spam_user', 'bp_core_remove_data' );

/**
 * Check whether the logged-in user can edit settings for the displayed user.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if editing is allowed, otherwise false.
 */
function bboss_core_can_edit_settings() {
	$status = false;

	if ( bboss_is_my_profile() ) {
		$status = true;
	} elseif ( is_super_admin( bboss_displayed_user_id() ) && ! is_super_admin() ) {
		$status = false;
	} elseif ( bboss_current_user_can( 'bp_moderate' ) || current_user_can( 'edit_users' ) ) {
		$status = true;
	}

	/**
	 * Filters the status of whether the logged-in user can edit settings for the displayed user or not.
	 *
	 * @since BuddyPress 2.8.0
	 *
	 * @param bool True if editing is allowed, otherwise false.
	 */
	return apply_filters( 'bp_core_can_edit_settings', $status );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_can_edit_settings' ) && ! function_exists( 'bp_core_can_edit_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_can_edit_settings()}.
	 *
	 * @deprecated Use bboss_core_can_edit_settings() instead.
	 */
	function bp_core_can_edit_settings() {
		return bboss_core_can_edit_settings();
	}
}
// @bbwt-com-end compat-layer


/** Sign-up *******************************************************************/

/**
 * Flush illegal names by getting and setting 'illegal_names' site option.
 *
 * @since BuddyPress 1.2.5
 */
function bboss_core_flush_illegal_names() {
	$illegal_names = get_site_option( 'illegal_names' );
	update_site_option( 'illegal_names', $illegal_names );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_flush_illegal_names' ) && ! function_exists( 'bp_core_flush_illegal_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_flush_illegal_names()}.
	 *
	 * @deprecated Use bboss_core_flush_illegal_names() instead.
	 */
	function bp_core_flush_illegal_names() {
		return bboss_core_flush_illegal_names();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add BuddyPress-specific items to the illegal_names array.
 *
 * @since BuddyPress 1.2.7
 *
 * @param array|string $value    Illegal names as being saved defined in
 *                               Multisite settings.
 * @param array|string $oldvalue The old value of the option.
 * @return array Merged and unique array of illegal names.
 */
function bboss_core_get_illegal_names( $value = '', $oldvalue = '' ) {

	// Make sure $value is array.
	if ( empty( $value ) ) {
		$db_illegal_names = array();
	}

	if ( is_array( $value ) ) {
		$db_illegal_names = $value;
	} elseif ( is_string( $value ) ) {
		$db_illegal_names = explode( ' ', $value );
	}

	// Add the core components' slugs to the banned list even if their components aren't active.
	$bp_component_slugs = array(
		'groups',
		'members',
		'forums',
		'blogs',
		'activity',
		'profile',
		'friends',
		'search',
		'settings',
		'notifications',
		'register',
		'activate',
	);

	// Core constants.
	$slug_constants = array(
		'BBOSS_GROUPS_SLUG',
		'BBOSS_MEMBERS_SLUG',
		'BBOSS_FORUMS_SLUG',
		'BBOSS_BLOGS_SLUG',
		'BBOSS_ACTIVITY_SLUG',
		'BBOSS_XPROFILE_SLUG',
		'BBOSS_FRIENDS_SLUG',
		'BBOSS_SEARCH_SLUG',
		'BBOSS_SETTINGS_SLUG',
		'BBOSS_NOTIFICATIONS_SLUG',
		'BBOSS_REGISTER_SLUG',
		'BBOSS_ACTIVATION_SLUG',
	);
	foreach ( $slug_constants as $constant ) {
		if ( defined( $constant ) ) {
			$bp_component_slugs[] = constant( $constant );
		}
	}

	/**
	 * Filters the array of default illegal usernames.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param array $value Merged and unique array of illegal usernames.
	 */
	$filtered_illegal_names = apply_filters( 'bp_core_illegal_usernames', array_merge( array( 'www', 'web', 'root', 'admin', 'main', 'invite', 'administrator' ), $bp_component_slugs ) );

	/**
	 * Filters the list of illegal usernames from WordPress.
	 *
	 * @since BuddyPress 3.0
	 *
	 * @param array Array of illegal usernames.
	 */
	$wp_filtered_illegal_names = apply_filters( 'illegal_user_logins', array() );

	// First merge BuddyPress illegal names.
	$bp_merged_names = array_merge( (array) $filtered_illegal_names, (array) $db_illegal_names );

	// Then merge WordPress and BuddyPress illegal names.
	$merged_names = array_merge( (array) $wp_filtered_illegal_names, (array) $bp_merged_names );

	// Remove duplicates.
	$illegal_names = array_unique( (array) $merged_names );

	/**
	 * Filters the array of default illegal names.
	 *
	 * @since BuddyPress 1.2.5
	 *
	 * @param array $value Merged and unique array of illegal names.
	 */
	return apply_filters( 'bp_core_illegal_names', $illegal_names );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_illegal_names' ) && ! function_exists( 'bp_core_get_illegal_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_illegal_names()}.
	 *
	 * @deprecated Use bboss_core_get_illegal_names() instead.
	 */
	function bp_core_get_illegal_names( $value = '', $oldvalue = '' ) {
		return bboss_core_get_illegal_names( $value, $oldvalue );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'pre_update_site_option_illegal_names', 'bp_core_get_illegal_names', 10, 2 );

/**
 * Check that an email address is valid for use.
 *
 * Performs the following checks:
 *   - Is the email address well-formed?
 *   - Is the email address already used?
 *   - If there's an email domain blacklist, is the current domain on it?
 *   - If there's an email domain whitelest, is the current domain on it?
 *
 * @since BuddyPress 1.6.2
 *
 * @param string $user_email The email being checked.
 * @return bool|array True if the address passes all checks; otherwise an array
 *                    of error codes.
 */
function bboss_core_validate_email_address( $user_email ) {
	$errors = array();

	$user_email = sanitize_email( $user_email );

	// Is the email well-formed?
	if ( ! is_email( $user_email ) ) {
		$errors['invalid'] = 1;
	}

	// Is the email on the Banned Email Domains list?
	// Note: This check only works on Multisite.
	if ( function_exists( 'is_email_address_unsafe' ) && is_email_address_unsafe( $user_email ) ) {
		$errors['domain_banned'] = 1;
	}

	// Is the email on the Limited Email Domains list?
	// Note: This check only works on Multisite.
	$limited_email_domains = get_site_option( 'limited_email_domains' );
	if ( is_array( $limited_email_domains ) && empty( $limited_email_domains ) == false ) {
		$emaildomain = substr( $user_email, 1 + strpos( $user_email, '@' ) );
		if ( ! in_array( $emaildomain, $limited_email_domains ) ) {
			$errors['domain_not_allowed'] = 1;
		}
	}

	// Check buddyboss enmail restrictions.
	if ( function_exists( 'bboss_is_allowed_register_email_address' ) && ! bboss_is_allowed_register_email_address( $user_email ) ) {
		$errors['bb_restricted_email'] = 1;
	}

	// Is the email alreday in use?
	if ( email_exists( $user_email ) ) {
		$errors['in_use'] = 1;
	}

	$retval = ! empty( $errors ) ? $errors : true;

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_validate_email_address' ) && ! function_exists( 'bp_core_validate_email_address' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_validate_email_address()}.
	 *
	 * @deprecated Use bboss_core_validate_email_address() instead.
	 */
	function bp_core_validate_email_address( $user_email ) {
		return bboss_core_validate_email_address( $user_email );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add the appropriate errors to a WP_Error object, given results of a validation test.
 *
 * Functions like bboss_core_validate_email_address() return a structured array
 * of error codes. bboss_core_add_validation_error_messages() takes this array and
 * parses, adding the appropriate error messages to the WP_Error object.
 *
 * @since BuddyPress 1.7.0
 *
 * @see bboss_core_validate_email_address()
 *
 * @param WP_Error $errors             WP_Error object.
 * @param array    $validation_results The return value of a validation function
 *                                     like bboss_core_validate_email_address().
 */
function bboss_core_add_validation_error_messages( WP_Error $errors, $validation_results ) {
	if ( ! empty( $validation_results['invalid'] ) ) {
		$errors->add( 'user_email', __( 'Please enter a valid email address.', 'buddyboss' ) );
	}

	if ( ! empty( $validation_results['domain_banned'] ) ) {
		$errors->add( 'user_email', __( 'Sorry, that email address is not allowed!', 'buddyboss' ) );
	}

	if ( ! empty( $validation_results['domain_not_allowed'] ) ) {
		$errors->add( 'user_email', __( 'Sorry, that email address is not allowed!', 'buddyboss' ) );
	}

	if ( ! empty( $validation_results['in_use'] ) ) {
		$errors->add( 'user_email', __( 'Sorry, that email address is already used!', 'buddyboss' ) );
	}

	if ( ! empty( $validation_results['bb_restricted_email'] ) ) {
		$errors->add( 'user_email', __( 'This email address or domain has been blacklisted. If you think you are seeing this in error, please contact the site administrator.', 'buddyboss' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_add_validation_error_messages' ) && ! function_exists( 'bp_core_add_validation_error_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_add_validation_error_messages()}.
	 *
	 * @deprecated Use bboss_core_add_validation_error_messages() instead.
	 */
	function bp_core_add_validation_error_messages( WP_Error $errors, $validation_results ) {
		return bboss_core_add_validation_error_messages( $errors, $validation_results );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate a user name and email address when creating a new user.
 *
 * @since BuddyPress 1.2.2
 *
 * @param string $user_name  Username to validate.
 * @param string $user_email Email address to validate.
 * @return array Results of user validation including errors, if any.
 */
function bboss_core_validate_user_signup( $user_name, $user_email ) {

	// Make sure illegal names include BuddyPress slugs and values.
	bboss_core_flush_illegal_names();

	// WordPress Multisite has its own validation. Use it, so that we
	// properly mirror restrictions on username, etc.
	if ( function_exists( 'wpmu_validate_user_signup' ) ) {
		$result = wpmu_validate_user_signup( $user_name, $user_email );

		// When not running Multisite, we perform our own validation. What
		// follows reproduces much of the logic of wpmu_validate_user_signup(),
		// minus the multisite-specific restrictions on user_login.
	} else {
		$errors = new WP_Error();

		/**
		 * Filters the username before being validated.
		 *
		 * @since BuddyPress 1.5.5
		 *
		 * @param string $user_name Username to validate.
		 */
		$user_name = apply_filters( 'pre_user_login', $user_name );

		// User name can't be empty.
		if ( empty( $user_name ) ) {
			$errors->add( 'user_name', __( 'Please enter a username', 'buddyboss' ) );
		}

		// User name can't be on the blacklist.
		$illegal_names = get_site_option( 'illegal_names' );
		if ( in_array( $user_name, (array) $illegal_names ) ) {
			$errors->add( 'user_name', __( 'That username is not allowed', 'buddyboss' ) );
		}

		// User name must pass WP's validity check.
		if ( ! validate_username( $user_name ) ) {
			$field_name = bboss_xprofile_get_field( bboss_xprofile_nickname_field_id() )->name;
			/* translators: %s: nickname field name. */
			$errors->add( 'user_name', sprintf( __( 'Invalid %s. Only "a-z", "0-9", "-", "_" and "." are allowed.', 'buddyboss' ), $field_name ) );
		}

		// Minimum of 4 characters.
		if ( strlen( $user_name ) < 3 ) {
			$errors->add( 'user_name', __( 'Username must be at least 3 characters', 'buddyboss' ) );
		}

		// Check into signups.
		$signups = BBoss_Signup::get(
			array(
				'user_login' => $user_name,
			)
		);

		$signup = isset( $signups['signups'] ) && ! empty( $signups['signups'][0] ) ? $signups['signups'][0] : false;

		// Check if the username has been used already.
		if ( username_exists( $user_name ) || ! empty( $signup ) ) {
			$errors->add( 'user_name', __( 'Sorry, that username already exists!', 'buddyboss' ) );
		}

		// Validate the email address and process the validation results into
		// error messages.
		$validate_email = bboss_core_validate_email_address( $user_email );
		bboss_core_add_validation_error_messages( $errors, $validate_email );

		// Assemble the return array.
		$result = array(
			'user_name'  => $user_name,
			'user_email' => $user_email,
			'errors'     => $errors,
		);

		// Apply WPMU legacy filter.
		$result = apply_filters( 'wpmu_validate_user_signup', $result );
	}

	/**
	 * Filters the result of the user signup validation.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param array $result Results of user validation including errors, if any.
	 */
	return apply_filters( 'bp_core_validate_user_signup', $result );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_validate_user_signup' ) && ! function_exists( 'bp_core_validate_user_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_validate_user_signup()}.
	 *
	 * @deprecated Use bboss_core_validate_user_signup() instead.
	 */
	function bp_core_validate_user_signup( $user_name, $user_email ) {
		return bboss_core_validate_user_signup( $user_name, $user_email );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate blog URL and title provided at signup.
 *
 * @since BuddyPress 1.2.2
 *
 * @todo Why do we have this wrapper?
 *
 * @param string $blog_url   Blog URL requested during registration.
 * @param string $blog_title Blog title requested during registration.
 * @return array
 */
function bboss_core_validate_blog_signup( $blog_url, $blog_title ) {
	if ( ! is_multisite() || ! function_exists( 'wpmu_validate_blog_signup' ) ) {
		return false;
	}

	/**
	 * Filters the validated blog url and title provided at signup.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param array $value Array with the new site data and error messages.
	 */
	return apply_filters( 'bp_core_validate_blog_signup', wpmu_validate_blog_signup( $blog_url, $blog_title ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_validate_blog_signup' ) && ! function_exists( 'bp_core_validate_blog_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_validate_blog_signup()}.
	 *
	 * @deprecated Use bboss_core_validate_blog_signup() instead.
	 */
	function bp_core_validate_blog_signup( $blog_url, $blog_title ) {
		return bboss_core_validate_blog_signup( $blog_url, $blog_title );
	}
}
// @bbwt-com-end compat-layer


/**
 * Process data submitted at user registration and convert to a signup object.
 *
 * @since BuddyPress 1.2.0
 *
 * @todo There appears to be a bug in the return value on success.
 *
 * @param string $user_login    Login name requested by the user.
 * @param string $user_password Password requested by the user.
 * @param string $user_email    Email address entered by the user.
 * @param array  $usermeta      Miscellaneous metadata about the user (blog-specific
 *                              signup data, xprofile data, etc).
 * @return int|false True on success, WP_Error on failure.
 */
function bboss_core_signup_user( $user_login, $user_password, $user_email, $usermeta ) {
	$bp = bboss();

	$user_login = strtolower( $user_login );

	// We need to cast $user_id to pass to the filters.
	$user_id = false;

	$activation_key = '';

	// Multisite installs have their own install procedure.
	if ( is_multisite() ) {
		wpmu_signup_user( $user_login, $user_email, $usermeta );

	} else {
		// Format data.
		$user_login     = preg_replace( '/\s+/', '', sanitize_user( $user_login, true ) );
		$user_email     = sanitize_email( $user_email );
		$activation_key = wp_generate_password( 32, false );

		/**
		 * WordPress's default behavior is to create user accounts
		 * immediately at registration time. BuddyPress uses a system
		 * borrowed from WordPress Multisite, where signups are stored
		 * separately and accounts are only created at the time of
		 * activation. For backward compatibility with plugins that may
		 * be anticipating WP's default behavior, BP silently creates
		 * accounts for registrations (though it does not use them). If
		 * you know that you are not running any plugins dependent on
		 * these pending accounts, you may want to save a little DB
		 * clutter by defining setting the BP_SIGNUPS_SKIP_USER_CREATION
		 * to true in your wp-config.php file.
		 */
		if ( ! defined( 'BP_SIGNUPS_SKIP_USER_CREATION' ) || ! BP_SIGNUPS_SKIP_USER_CREATION ) {
			$user_id = BBoss_Signup::add_backcompat( $user_login, $user_password, $user_email, $usermeta );

			if ( is_wp_error( $user_id ) ) {
				return $user_id;
			}

			bboss_update_user_meta( $user_id, 'activation_key', $activation_key );
		}

		$args = array(
			'user_login'     => $user_login,
			'user_email'     => $user_email,
			'activation_key' => $activation_key,
			'meta'           => $usermeta,
		);

		BBoss_Signup::add( $args );
	}

	$bp->signup->username = $user_login;

	/**
	 * Fires at the end of the process to sign up a user.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param bool|WP_Error   $user_id       True on success, WP_Error on failure.
	 * @param string          $user_login    Login name requested by the user.
	 * @param string          $user_password Password requested by the user.
	 * @param string          $user_email    Email address requested by the user.
	 * @param array           $usermeta      Miscellaneous metadata about the user (blog-specific
	 *                                       signup data, xprofile data, etc).
	 */
	do_action( 'bp_core_signup_user', $user_id, $user_login, $user_password, $user_email, $usermeta );

	/**
	 * Filters if BuddyPress should send an activation key for a new signup.
	 *
	 * @since BuddyPress 1.2.3
	 *
	 * @param bool   $value          Whether or not to send the activation key.
	 * @param int    $user_id        User ID to send activation key to.
	 * @param string $user_email     User email to send activation key to.
	 * @param string $activation_key Activation key to be sent.
	 * @param array  $usermeta       Miscellaneous metadata about the user (blog-specific
	 *                               signup data, xprofile data, etc).
	 */
	if (
		! empty( $activation_key ) &&
		apply_filters( 'bp_core_signup_send_activation_key', true, $user_id, $user_email, $activation_key, $usermeta )
	) {
		bboss_core_signup_send_validation_email( $user_id, $user_email, $activation_key, $user_login );
	}

	return $user_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_signup_user' ) && ! function_exists( 'bp_core_signup_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_signup_user()}.
	 *
	 * @deprecated Use bboss_core_signup_user() instead.
	 */
	function bp_core_signup_user( $user_login, $user_password, $user_email, $usermeta ) {
		return bboss_core_signup_user( $user_login, $user_password, $user_email, $usermeta );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create a blog and user based on data supplied at user registration.
 *
 * @since BuddyPress 1.2.2
 *
 * @param string $blog_domain Domain requested by user.
 * @param string $blog_path   Path requested by user.
 * @param string $blog_title  Title as entered by user.
 * @param string $user_name   user_login of requesting user.
 * @param string $user_email  Email address of requesting user.
 * @param string $usermeta    Miscellaneous metadata for the user.
 * @return bool
 */
function bboss_core_signup_blog( $blog_domain, $blog_path, $blog_title, $user_name, $user_email, $usermeta ) {
	if ( ! is_multisite() || ! function_exists( 'wpmu_signup_blog' ) ) {
		return false;
	}

	/**
	 * Filters the result of wpmu_signup_blog().
	 *
	 * This filter provides no value and is retained for
	 * backwards compatibility.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param void $value
	 */
	return apply_filters( 'bp_core_signup_blog', wpmu_signup_blog( $blog_domain, $blog_path, $blog_title, $user_name, $user_email, $usermeta ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_signup_blog' ) && ! function_exists( 'bp_core_signup_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_signup_blog()}.
	 *
	 * @deprecated Use bboss_core_signup_blog() instead.
	 */
	function bp_core_signup_blog( $blog_domain, $blog_path, $blog_title, $user_name, $user_email, $usermeta ) {
		return bboss_core_signup_blog( $blog_domain, $blog_path, $blog_title, $user_name, $user_email, $usermeta );
	}
}
// @bbwt-com-end compat-layer


/**
 * Activate a signup, as identified by an activation key.
 *
 * @since BuddyPress 1.2.2
 *
 * @param string $key Activation key.
 * @return int|bool User ID on success, false on failure.
 */
function bboss_core_activate_signup( $key ) {
	global $wpdb;

	$user = false;

	$is_valid = apply_filters( 'bb_before_core_activate_signup', true );
	if ( is_wp_error( $is_valid ) ) {
		return $is_valid;
	}

	// Multisite installs have their own activation routine.
	if ( is_multisite() ) {
		$user = wpmu_activate_signup( $key );

		// If there were errors, add a message and redirect.
		if ( ! empty( $user->errors ) ) {
			return $user;
		}

		$user_id = $user['user_id'];

	} else {
		$signups = BBoss_Signup::get(
			array(
				'exclude_active' => false,
				'activation_key' => $key,
			)
		);

		if ( empty( $signups['signups'] ) ) {
			return new WP_Error( 'invalid_key', __( 'Invalid activation key.', 'buddyboss' ) );
		}

		$signup = $signups['signups'][0];

		if ( $signup->active ) {
			if ( empty( $signup->domain ) ) {
				return new WP_Error( 'already_active', __( 'The user is already active.', 'buddyboss' ), $signup );
			} else {
				return new WP_Error( 'already_active', __( 'The site is already active.', 'buddyboss' ), $signup );
			}
		}

		// Password is hashed again in wp_insert_user.
		$password = wp_generate_password( 12, false );

		$user_id = username_exists( $signup->user_login );

		// Create the user. This should only be necessary if BP_SIGNUPS_SKIP_USER_CREATION is true.
		if ( ! $user_id ) {
			$user_id = wp_create_user( $signup->user_login, $password, $signup->user_email );

			// Otherwise, update the existing user's status.
		} elseif ( $key === bboss_get_user_meta( $user_id, 'activation_key', true ) || $key === wp_hash( $user_id ) ) {

			// Change the user's status so they become active.
			if ( ! $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->users} SET user_status = 0 WHERE ID = %d", $user_id ) ) ) {
				return new WP_Error( 'invalid_key', __( 'Invalid activation key.', 'buddyboss' ) );
			}

			bboss_delete_user_meta( $user_id, 'activation_key' );

			$user_already_created = true;

		} else {
			$user_already_exists = true;
		}

		if ( ! $user_id ) {
			return new WP_Error( 'create_user', __( 'Could not create user', 'buddyboss' ), $signup );
		}

		// Fetch the signup so we have the data later on.
		$signups = BBoss_Signup::get(
			array(
				'activation_key' => $key,
			)
		);

		$signup = isset( $signups['signups'] ) && ! empty( $signups['signups'][0] ) ? $signups['signups'][0] : false;

		// Activate the signup.
		BBoss_Signup::validate( $key );

		if ( isset( $user_already_exists ) ) {
			return new WP_Error( 'user_already_exists', __( 'That username is already activated.', 'buddyboss' ), $signup );
		}

		// Set up data to pass to the legacy filter.
		$user = array(
			'user_id'  => $user_id,
			'password' => isset( $signup->meta['password'] ) ? $signup->meta['password'] : '',
			'meta'     => $signup->meta,
		);

		/**
		 * Maybe notify the site admin of a new user registration.
		 *
		 * @since BuddyPress 1.2.2
		 *
		 * @param bool $notification Whether to send the notification or not.
		 */
		if ( apply_filters( 'bp_core_send_user_registration_admin_notification', true ) ) {
			wp_new_user_notification( $user_id );
		}

		if ( isset( $user_already_created ) ) {

			/**
			 * Fires if the user has already been created.
			 *
			 * @since BuddyPress 1.2.2
			 *
			 * @param int    $user_id ID of the user being checked.
			 * @param string $key     Activation key.
			 * @param array  $user    Array of user data.
			 */
			do_action( 'bp_core_activated_user', $user_id, $key, $user );
			return $user_id;
		}
	}

	// Set any profile data.
	if ( bboss_is_active( 'xprofile' ) ) {
		if ( ! empty( $user['meta']['profile_field_ids'] ) ) {
			$profile_field_ids = explode( ',', $user['meta']['profile_field_ids'] );

			foreach ( (array) $profile_field_ids as $field_id ) {
				$current_field = isset( $user['meta'][ "field_{$field_id}" ] ) ? $user['meta'][ "field_{$field_id}" ] : false;

				if ( ! empty( $current_field ) ) {
					bboss_xprofile_set_field_data( $field_id, $user_id, $current_field );
				}

				/*
				 * Save the visibility level.
				 *
				 * Use the field's default visibility if not present, and 'public' if a
				 * default visibility is not defined. Fields the member may not change -
				 * "Enforce field visibility" or a display-name-format lock (nickname
				 * always, first name under the first-name / first-last-name formats) -
				 * always take the default: a crafted registration POST could otherwise
				 * persist a member-chosen level. bb_xprofile_can_change_field_visibility()
				 * resolves the same capability the profile settings screen and the REST
				 * endpoints use and evaluates correctly for the logged-out activation
				 * request, so it is the single source of truth for the lock here too.
				 *
				 * Note: do not reuse the $key parameter for the per-field POST key - it
				 * carries the activation key that the bp_core_activated_user hook below
				 * receives.
				 */
				$visibility_meta_key = "field_{$field_id}_visibility";
				$vfield              = bboss_xprofile_get_field( $field_id, null, false );
				$default             = isset( $vfield->default_visibility ) ? $vfield->default_visibility : 'public';
				$can_change          = bboss_xprofile_can_change_field_visibility( $field_id );

				if ( $can_change && isset( $user['meta'][ $visibility_meta_key ] ) ) {
					$visibility_level = $user['meta'][ $visibility_meta_key ];
				} else {
					$visibility_level = $default;
				}
				bboss_xprofile_set_field_visibility_level( $field_id, $user_id, $visibility_level );
			}
		}
	}

	// Replace the password automatically generated by WordPress by the one the user chose.
	if ( ! empty( $user['meta']['password'] ) ) {
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->users} SET user_pass = %s WHERE ID = %d", $user['meta']['password'], $user_id ) );

		/**
		 * Make sure to clean the user's cache as we've
		 * directly edited the password without using
		 * wp_update_user().
		 *
		 * If we can't use wp_update_user() that's because
		 * we already hashed the password at the signup step.
		 */
		$uc = wp_cache_get( $user_id, 'users' );

		if ( ! empty( $uc->ID ) ) {
			clean_user_cache( $uc->ID );
		}
	}

	/**
	 * Fires at the end of the user activation process.
	 *
	 * @since BuddyPress 1.2.2
	 *
	 * @param int    $user_id ID of the user being checked.
	 * @param string $key     Activation key.
	 * @param array  $user    Array of user data.
	 */
	do_action( 'bp_core_activated_user', $user_id, $key, $user );

	return $user_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_activate_signup' ) && ! function_exists( 'bp_core_activate_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_activate_signup()}.
	 *
	 * @deprecated Use bboss_core_activate_signup() instead.
	 */
	function bp_core_activate_signup( $key ) {
		return bboss_core_activate_signup( $key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add default WordPress role for new signups on the BP root blog.
 *
 * @since BuddyPress 3.0.0
 *
 * @param int $user_id The user ID to add the default role for.
 */
function bboss_members_add_role_after_activation( $user_id ) {
	// Get default role to add.
	$role = bboss_get_option( 'default_role' );

	// Multisite.
	if ( is_multisite() && ! is_user_member_of_blog( $user_id, bboss_get_root_blog_id() ) ) {
		add_user_to_blog( bboss_get_root_blog_id(), $user_id, $role );

		// Single-site.
	} elseif ( ! is_multisite() ) {
		$member = get_userdata( $user_id );
		$member->set_role( $role );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_add_role_after_activation' ) && ! function_exists( 'bp_members_add_role_after_activation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_add_role_after_activation()}.
	 *
	 * @deprecated Use bboss_members_add_role_after_activation() instead.
	 */
	function bp_members_add_role_after_activation( $user_id ) {
		return bboss_members_add_role_after_activation( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_core_activated_user', 'bp_members_add_role_after_activation', 1 );

/**
 * Migrate signups from pre-2.0 configuration to wp_signups.
 *
 * @since BuddyPress 2.0.1
 */
function bboss_members_migrate_signups() {
	global $wpdb;

	$status_2_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->users} WHERE user_status = '2'" );

	if ( ! empty( $status_2_ids ) ) {
		$signups = get_users(
			array(
				'fields'  => array(
					'ID',
					'user_login',
					'user_pass',
					'user_registered',
					'user_email',
					'display_name',
				),
				'include' => $status_2_ids,
			)
		);

		// Fetch activation keys separately, to avoid the all_with_meta
		// overhead.
		$status_2_ids_sql = implode( ',', wp_parse_id_list( $status_2_ids ) );
		$ak_data          = $wpdb->get_results( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = 'activation_key' AND user_id IN ({$status_2_ids_sql})" ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $status_2_ids_sql is an int list (ids read from the users table, wp_parse_id_list()'d); table name from $wpdb.

		// Rekey.
		$activation_keys = array();
		foreach ( $ak_data as $ak_datum ) {
			$activation_keys[ intval( $ak_datum->user_id ) ] = $ak_datum->meta_value;
		}

		unset( $status_2_ids_sql, $status_2_ids, $ak_data );

		// Merge.
		foreach ( $signups as &$signup ) {
			if ( isset( $activation_keys[ $signup->ID ] ) ) {
				$signup->activation_key = $activation_keys[ $signup->ID ];
			}
		}

		// Reset the signup var as we're using it to process the migration.
		unset( $signup );

	} else {
		return;
	}

	foreach ( $signups as $signup ) {
		$meta = array();

		// Rebuild the activation key, if missing.
		if ( empty( $signup->activation_key ) ) {
			$signup->activation_key = wp_generate_password( 32, false );
		}

		if ( bboss_is_active( 'xprofile' ) ) {
			$meta['field_1'] = $signup->display_name;
		}

		$meta['password'] = $signup->user_pass;

		$user_login = preg_replace( '/\s+/', '', sanitize_user( $signup->user_login, true ) );
		$user_email = sanitize_email( $signup->user_email );

		BBoss_Signup::add(
			array(
				'user_login'     => $user_login,
				'user_email'     => $user_email,
				'registered'     => $signup->user_registered,
				'activation_key' => $signup->activation_key,
				'meta'           => $meta,
			)
		);

		// Deleting these options will remove signups from users count.
		delete_user_option( $signup->ID, 'capabilities' );
		delete_user_option( $signup->ID, 'user_level' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_migrate_signups' ) && ! function_exists( 'bp_members_migrate_signups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_migrate_signups()}.
	 *
	 * @deprecated Use bboss_members_migrate_signups() instead.
	 */
	function bp_members_migrate_signups() {
		return bboss_members_migrate_signups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Map a user's WP display name to the XProfile fullname field, if necessary.
 *
 * This only happens when a user is registered in wp-admin by an administrator;
 * during normal registration, XProfile data is provided directly by the user.
 *
 * @since BuddyPress 1.2.0
 *
 * @param int  $user_id ID of the user.
 * @param bool $by_pass ByPass is admin conditions.
 *
 * @return bool
 */
function bboss_core_map_user_registration( $user_id, $by_pass = false ) {

	// Only map data when the site admin is adding users, not on registration.
	if ( ! is_admin() && empty( $by_pass ) ) {
		return false;
	}

	// Add the user's fullname to Xprofile.
	if ( bboss_is_active( 'xprofile' ) ) {
		$user      = get_user_by( 'ID', $user_id );
		$firstname = bboss_get_user_meta( $user_id, 'first_name', true );
		$lastname  = bboss_get_user_meta( $user_id, 'last_name', true );
		$nickname  = $user->nickname;

		bboss_xprofile_set_field_data( bboss_xprofile_firstname_field_id(), $user_id, $firstname );
		bboss_xprofile_set_field_data( bboss_xprofile_lastname_field_id(), $user_id, $lastname );
		bboss_xprofile_set_field_data( bboss_xprofile_nickname_field_id(), $user_id, $nickname );

		$default_field_ids = array(
			bboss_xprofile_firstname_field_id(),
			bboss_xprofile_lastname_field_id(),
			bboss_xprofile_nickname_field_id(),
		);

		// Set visibility levels for the default fields.
		foreach ( $default_field_ids as $field_id ) {
			$visibility = bboss_xprofile_get_field_visibility_level( $field_id, $user_id );
			bboss_xprofile_set_field_visibility_level( $field_id, $user_id, $visibility );
		}

		bboss_xprofile_update_display_name( $user_id );
	}

	// Generate user profile slug on user registration.
	$username = bboss_core_get_user_slug( $user_id );
	if ( empty( $username ) ) {
		bboss_set_user_profile_slug( $user_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_map_user_registration' ) && ! function_exists( 'bp_core_map_user_registration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_map_user_registration()}.
	 *
	 * @deprecated Use bboss_core_map_user_registration() instead.
	 */
	function bp_core_map_user_registration( $user_id, $by_pass = false ) {
		return bboss_core_map_user_registration( $user_id, $by_pass );
	}
}
// @bbwt-com-end compat-layer

add_action( 'user_register', 'bp_core_map_user_registration' );

/**
 * Get the avatar storage directory for use during registration.
 *
 * @since BuddyPress 1.1.0
 *
 * @return string|bool Directory path on success, false on failure.
 */
function bboss_core_signup_avatar_upload_dir() {
	$bp = bboss();

	if ( empty( $bp->signup->avatar_dir ) ) {
		return false;
	}

	$directory = 'avatars/signups';
	$path      = bboss_core_avatar_upload_path() . '/' . $directory . '/' . $bp->signup->avatar_dir;
	$newbdir   = $path;
	$newurl    = bboss_core_avatar_url() . '/' . $directory . '/' . $bp->signup->avatar_dir;
	$newburl   = $newurl;
	$newsubdir = '/' . $directory . '/' . $bp->signup->avatar_dir;

	/**
	 * Filters the avatar storage directory for use during registration.
	 *
	 * @since BuddyPress 1.1.1
	 *
	 * @param array $value Array of path and URL values for created storage directory.
	 */
	return apply_filters(
		'bp_core_signup_avatar_upload_dir',
		array(
			'path'    => $path,
			'url'     => $newurl,
			'subdir'  => $newsubdir,
			'basedir' => $newbdir,
			'baseurl' => $newburl,
			'error'   => false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_signup_avatar_upload_dir' ) && ! function_exists( 'bp_core_signup_avatar_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_signup_avatar_upload_dir()}.
	 *
	 * @deprecated Use bboss_core_signup_avatar_upload_dir() instead.
	 */
	function bp_core_signup_avatar_upload_dir() {
		return bboss_core_signup_avatar_upload_dir();
	}
}
// @bbwt-com-end compat-layer


/**
 * Send activation email to a newly registered user.
 *
 * @since BuddyPress 1.2.2
 * @since BuddyPress 2.5.0 Add the $user_login parameter.
 *
 * @param int|bool $user_id    ID of the new user, false if BP_SIGNUPS_SKIP_USER_CREATION is true.
 * @param string   $user_email Email address of the new user.
 * @param string   $key        Activation key.
 * @param string   $user_login Optional. The user login name.
 */
function bboss_core_signup_send_validation_email( $user_id, $user_email, $key, $user_login = '' ) {
	$args = array(
		'tokens' => array(
			'activate.url' => esc_url( trailingslashit( bboss_get_activation_page() ) . "{$key}/" ),
			'key'          => $key,
			'user.email'   => $user_email,
			'user.id'      => $user_id,
		),
	);

	if ( $user_id ) {
		$to = $user_id;
	} else {
		$to = array( array( $user_email => $user_login ) );
	}

	bboss_send_email( 'core-user-registration', $to, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_signup_send_validation_email' ) && ! function_exists( 'bp_core_signup_send_validation_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_signup_send_validation_email()}.
	 *
	 * @deprecated Use bboss_core_signup_send_validation_email() instead.
	 */
	function bp_core_signup_send_validation_email( $user_id, $user_email, $key, $user_login = '' ) {
		return bboss_core_signup_send_validation_email( $user_id, $user_email, $key, $user_login );
	}
}
// @bbwt-com-end compat-layer


/**
 * Display a "resend email" link when an unregistered user attempts to log in.
 *
 * @since BuddyPress 1.2.2
 *
 * @param WP_User|WP_Error|null $user     Either the WP_User or the WP_Error object.
 * @param string                $username The inputted, attempted username.
 * @param string                $password The inputted, attempted password.
 * @return WP_User|WP_Error
 */
function bboss_core_signup_disable_inactive( $user = null, $username = '', $password = '' ) {
	// Login form not used.
	if ( empty( $username ) && empty( $password ) ) {
		return $user;
	}

	// An existing WP_User with a user_status of 2 is either a legacy
	// signup, or is a user created for backward compatibility. See
	// {@link bp_core_signup_user()} for more details.
	if ( is_a( $user, 'WP_User' ) && 2 == $user->user_status ) {
		$user_login = $user->user_login;

		// If no WP_User is found corresponding to the username, this
		// is a potential signup.
	} elseif ( is_wp_error( $user ) && 'invalid_username' == $user->get_error_code() ) {
		$user_login = $username;

		// This is an activated user, so bail.
	} else {
		return $user;
	}

	// Look for the unactivated signup corresponding to the login name.
	$signup = BBoss_Signup::get( array( 'user_login' => sanitize_user( $user_login ) ) );

	// No signup or more than one, something is wrong. Let's bail.
	if ( empty( $signup['signups'][0] ) || $signup['total'] > 1 ) {
		return $user;
	}

	// Unactivated user account found!
	// Set up the feedback message.
	$signup_id = $signup['signups'][0]->signup_id;

	$resend_url_params = array(
		'action' => 'bp-resend-activation',
		'id'     => $signup_id,
	);

	$resend_url = wp_nonce_url(
		add_query_arg( $resend_url_params, wp_login_url() ),
		'bp-resend-activation'
	);

	/* translators: %s: URL to resend the activation email. */
	$resend_string = '<br /><br />' . sprintf( __( 'If you have not received an email yet, <a href="%s">click here to resend it</a>.', 'buddyboss' ), esc_url( $resend_url ) );

	return new WP_Error( 'bp_account_not_activated', __( '<strong>ERROR</strong>: Your account has not been activated. Check your email for the activation link.', 'buddyboss' ) . $resend_string );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_signup_disable_inactive' ) && ! function_exists( 'bp_core_signup_disable_inactive' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_signup_disable_inactive()}.
	 *
	 * @deprecated Use bboss_core_signup_disable_inactive() instead.
	 */
	function bp_core_signup_disable_inactive( $user = null, $username = '', $password = '' ) {
		return bboss_core_signup_disable_inactive( $user, $username, $password );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'authenticate', 'bp_core_signup_disable_inactive', 30, 3 );

/**
 * On the login screen, resends the activation email for a user.
 *
 * @since BuddyPress 2.0.0
 *
 * @see bboss_core_signup_disable_inactive()
 */
function bboss_members_login_resend_activation_email() {
	global $error;

	if ( empty( $_GET['id'] ) || empty( $_GET['_wpnonce'] ) ) {
		return;
	}

	// Verify nonce.
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bp-resend-activation' ) ) {
		die( 'Security check' );
	}

	$signup_id = (int) $_GET['id'];

	// Resend the activation email.
	// also updates the 'last sent' and '# of emails sent' values.
	$resend = BBoss_Signup::resend( array( $signup_id ) );

	// Add feedback message.
	if ( ! empty( $resend['errors'] ) ) {
		$error = __( '<strong>ERROR</strong>: Your account has already been activated.', 'buddyboss' );
	} else {
		$error = __( 'Activation email resent! Please check your inbox or spam folder.', 'buddyboss' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_login_resend_activation_email' ) && ! function_exists( 'bp_members_login_resend_activation_email' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_login_resend_activation_email()}.
	 *
	 * @deprecated Use bboss_members_login_resend_activation_email() instead.
	 */
	function bp_members_login_resend_activation_email() {
		return bboss_members_login_resend_activation_email();
	}
}
// @bbwt-com-end compat-layer

add_action( 'login_form_bp-resend-activation', 'bp_members_login_resend_activation_email' );

/**
 * Redirect away from wp-signup.php if BP registration templates are present.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_wpsignup_redirect() {

	do_action( 'bp_core_before_wpsignup_redirect' );

	// Bail in admin or if custom signup page is broken.
	if ( is_admin() || ! bboss_has_custom_signup_page() ) {
		return;
	}

	$action = ! empty( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides whether to redirect to the registration page.

	// Not at the WP core signup page and action is not register.
	if ( ! empty( $_SERVER['SCRIPT_NAME'] ) && false === strpos( 'wp-signup.php', sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) && ( 'register' != $action ) ) {
		return;
	}

	$allow_custom_registration = bboss_allow_custom_registration();

	if ( apply_filters( 'bp_core_wpsignup_redirect', true ) && ! $allow_custom_registration ) {
		bboss_core_redirect( bboss_get_signup_page() );
	} elseif ( apply_filters( 'bp_core_wpsignup_redirect', true ) && $allow_custom_registration && '' === bboss_custom_register_page_url() ) {
		bboss_core_redirect( bboss_get_signup_page() );
	} elseif ( apply_filters( 'bp_core_wpsignup_redirect', true ) && $allow_custom_registration && '' !== bboss_custom_register_page_url() ) {
		$bp_custom_register_page_url = bboss_custom_register_page_url();

		// Check if custom registration URL is https://site.com/wp-login.php?action=register then we do not need to redirect again.
		if (
			false === strpos( $bp_custom_register_page_url, 'wp-login.php' ) &&
			'register' !== $action
		) {
			bboss_core_redirect( $bp_custom_register_page_url );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_wpsignup_redirect' ) && ! function_exists( 'bp_core_wpsignup_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_wpsignup_redirect()}.
	 *
	 * @deprecated Use bboss_core_wpsignup_redirect() instead.
	 */
	function bp_core_wpsignup_redirect() {
		return bboss_core_wpsignup_redirect();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_core_wpsignup_redirect' );

/**
 * Stop a logged-in user who is marked as a spammer.
 *
 * When an admin marks a live user as a spammer, that user can still surf
 * around and cause havoc on the site until that person is logged out.
 *
 * This code checks to see if a logged-in user is marked as a spammer.  If so,
 * we redirect the user back to wp-login.php with the 'reauth' parameter.
 *
 * This clears the logged-in spammer's cookies and will ask the spammer to
 * reauthenticate.
 *
 * Note: A spammer cannot log back in - {@see bboss_core_boot_spammer()}.
 *
 * Runs on 'bp_init' at priority 5 so the members component globals are setup
 * before we do our spammer checks.
 *
 * This is important as the $bp->loggedin_user object is setup at priority 4.
 *
 * @since BuddyPress 1.8.0
 */
function bboss_stop_live_spammer() {
	// If we're on the login page, stop now to prevent redirect loop.
	$is_login = false;
	if ( isset( $GLOBALS['pagenow'] ) && ( false !== strpos( $GLOBALS['pagenow'], 'wp-login.php' ) ) ) {
		$is_login = true;
	} elseif ( isset( $_SERVER['SCRIPT_NAME'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ), 'wp-login.php' ) ) {
		$is_login = true;
	}

	if ( $is_login ) {
		return;
	}

	// User isn't logged in, so stop!
	if ( ! is_user_logged_in() ) {
		return;
	}

	// If spammer, redirect to wp-login.php and reauthorize.
	if ( bboss_is_user_spammer( bboss_loggedin_user_id() ) ) {
		// Setup login args.
		$args = array(
			// Custom action used to throw an error message.
			'action' => 'bp-spam',

			// Reauthorize user to login.
			'reauth' => 1,
		);

		/**
		 * Filters the url used for redirection for a logged in user marked as spam.
		 *
		 * @since BuddyPress 1.8.0
		 *
		 * @param string $value URL to redirect user to.
		 */
		$login_url = apply_filters( 'bp_live_spammer_redirect', add_query_arg( $args, wp_login_url() ) );

		// Redirect user to login page.
		wp_safe_redirect( $login_url );
		die();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_stop_live_spammer' ) && ! function_exists( 'bp_stop_live_spammer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_stop_live_spammer()}.
	 *
	 * @deprecated Use bboss_stop_live_spammer() instead.
	 */
	function bp_stop_live_spammer() {
		return bboss_stop_live_spammer();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_stop_live_spammer', 5 );

/**
 * Show a custom error message when a logged-in user is marked as a spammer.
 *
 * @since BuddyPress 1.8.0
 */
function bboss_live_spammer_login_error() {
	global $error;

	$error = __( '<strong>ERROR</strong>: Your account has been marked as a spammer.', 'buddyboss' );

	// Shake shake shake!
	add_action( 'login_head', 'wp_shake_js', 12 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_live_spammer_login_error' ) && ! function_exists( 'bp_live_spammer_login_error' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_live_spammer_login_error()}.
	 *
	 * @deprecated Use bboss_live_spammer_login_error() instead.
	 */
	function bp_live_spammer_login_error() {
		return bboss_live_spammer_login_error();
	}
}
// @bbwt-com-end compat-layer

add_action( 'login_form_bp-spam', 'bp_live_spammer_login_error' );

/**
 * Get the displayed user Object
 *
 * @since BuddyPress 2.6.0
 *
 * @return object The displayed user object, null otherwise.
 */
function bboss_get_displayed_user() {
	$bp = bboss();

	$displayed_user = null;
	if ( ! empty( $bp->displayed_user->id ) ) {
		$displayed_user = $bp->displayed_user;
	}

	/**
	 * Filters the displayed_user object corresponding to the displayed member.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @param object $displayed_user The displayed_user object.
	 */
	return apply_filters( 'bp_get_displayed_user', $displayed_user );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_displayed_user' ) && ! function_exists( 'bp_get_displayed_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_displayed_user()}.
	 *
	 * @deprecated Use bboss_get_displayed_user() instead.
	 */
	function bp_get_displayed_user() {
		return bboss_get_displayed_user();
	}
}
// @bbwt-com-end compat-layer


/** Profile Types *************************************************************/

/**
 * Output the slug of the profile type taxonomy.
 *
 * @since BuddyPress 2.7.0
 */
function bboss_member_type_tax_name() {
	echo esc_attr( bboss_get_member_type_tax_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_tax_name' ) && ! function_exists( 'bp_member_type_tax_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_tax_name()}.
	 *
	 * @deprecated Use bboss_member_type_tax_name() instead.
	 */
	function bp_member_type_tax_name() {
		return bboss_member_type_tax_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the slug of the profile type taxonomy.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @return string The unique member taxonomy slug.
	 */
function bboss_get_member_type_tax_name() {
	/**
	 * Filters the slug of the profile type taxonomy.
	 *
	 * @since BuddyPress 2.7.0
	 *
	 * @param string $value profile type taxonomy slug.
	 */
	return apply_filters( 'bp_get_member_type_tax_name', 'bp_member_type' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_tax_name' ) && ! function_exists( 'bp_get_member_type_tax_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_tax_name()}.
	 *
	 * @deprecated Use bboss_get_member_type_tax_name() instead.
	 */
	function bp_get_member_type_tax_name() {
		return bboss_get_member_type_tax_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register a profile type.
 *
 * @since BuddyPress 2.2.0
 *
 * @param string $member_type Unique string identifier for the profile type.
 * @param array  $args {
 *     Array of arguments describing the profile type.
 *
 *     @type array       $labels {
 *         Array of labels to use in various parts of the interface.
 *
 *         @type string $name          Default name. Should typically be plural.
 *         @type string $singular_name Singular name.
 *     }
 *     @type bool|string $has_directory Whether the profile type should have its own type-specific directory.
 *                                      Pass `true` to use the `$member_type` string as the type's slug.
 *                                      Pass a string to customize the slug. Pass `false` to disable.
 *                                      Default: true.
 * }
 * @return object|WP_Error profile type object on success, WP_Error object on failure.
 */
function bboss_register_member_type( $member_type, $args = array() ) {
	$bp = bboss();

	if ( isset( $bp->members->types[ $member_type ] ) ) {
		return new WP_Error( 'bp_member_type_exists', __( 'Profile type already exists.', 'buddyboss' ), $member_type );
	}

	$r = bboss_parse_args(
		$args,
		array(
			'labels'        => array(),
			'has_directory' => true,
		),
		'register_member_type'
	);

	$member_type = sanitize_key( $member_type );

	/**
	 * Filters the list of illegal profile type names.
	 *
	 * - 'any' is a special pseudo-type, representing items unassociated with any profile type.
	 * - 'null' is a special pseudo-type, representing users without any type.
	 * - '_none' is used internally to denote an item that should not apply to any profile types.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param array $illegal_names Array of illegal names.
	 */
	$illegal_names = apply_filters( 'bp_member_type_illegal_names', array( 'any', 'null', '_none' ) );
	if ( in_array( $member_type, $illegal_names, true ) ) {
		return new WP_Error( 'bp_member_type_illegal_name', __( 'You may not register a profile type with this name.', 'buddyboss' ), $member_type );
	}

	// Store the post type name as data in the object (not just as the array key).
	$r['name'] = $member_type;

	// Make sure the relevant labels have been filled in.
	$default_name = isset( $r['labels']['name'] ) ? $r['labels']['name'] : ucfirst( $r['name'] );
	$r['labels']  = array_merge(
		array(
			'name'          => $default_name,
			'singular_name' => $default_name,
		),
		$r['labels']
	);

	// Directory slug.
	if ( $r['has_directory'] ) {
		// A string value is intepreted as the directory slug. Otherwise fall back on profile type.
		if ( is_string( $r['has_directory'] ) ) {
			$directory_slug = $r['has_directory'];
		} else {
			$directory_slug = $member_type;
		}

		// Sanitize for use in URLs.
		$r['directory_slug'] = sanitize_title( $directory_slug );
		$r['has_directory']  = true;
	} else {
		$r['directory_slug'] = '';
		$r['has_directory']  = false;
	}

	$bp->members->types[ $member_type ] = $type = (object) $r;

	/**
	 * Fires after a profile type is registered.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $member_type profile type identifier.
	 * @param object $type        profile type object.
	 */
	do_action( 'bp_registered_member_type', $member_type, $type );

	return $type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_member_type' ) && ! function_exists( 'bp_register_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_member_type()}.
	 *
	 * @deprecated Use bboss_register_member_type() instead.
	 */
	function bp_register_member_type( $member_type, $args = array() ) {
		return bboss_register_member_type( $member_type, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve a profile type object by name.
 *
 * @since BuddyPress 2.2.0
 *
 * @param string $member_type The name of the profile type.
 * @return object A profile type object.
 */
function bboss_get_member_type_object( $member_type ) {
	$types = bboss_get_member_types( array(), 'objects' );

	if ( empty( $types[ $member_type ] ) ) {
		return null;
	}

	return $types[ $member_type ];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_object' ) && ! function_exists( 'bp_get_member_type_object' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_object()}.
	 *
	 * @deprecated Use bboss_get_member_type_object() instead.
	 */
	function bp_get_member_type_object( $member_type ) {
		return bboss_get_member_type_object( $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a list of all registered profile type objects.
 *
 * @since BuddyPress 2.2.0
 *
 * @see bboss_register_member_type() for accepted arguments.
 *
 * @param array|string $args     Optional. An array of key => value arguments to match against
 *                               the profile type objects. Default empty array.
 * @param string       $output   Optional. The type of output to return. Accepts 'names'
 *                               or 'objects'. Default 'names'.
 * @param string       $operator Optional. The logical operation to perform. 'or' means only one
 *                               element from the array needs to match; 'and' means all elements
 *                               must match. Accepts 'or' or 'and'. Default 'and'.
 * @return array A list of profile type names or objects.
 */
function bboss_get_member_types( $args = array(), $output = 'names', $operator = 'and' ) {
	$types = bboss()->members->types;

	$types = wp_filter_object_list( $types, $args, $operator );

	/**
	 * Filters the array of profile type objects.
	 *
	 * This filter is run before the $output filter has been applied, so that
	 * filtering functions have access to the entire profile type objects.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param array  $types     profile type objects, keyed by name.
	 * @param array  $args      Array of key=>value arguments for filtering.
	 * @param string $operator  'or' to match any of $args, 'and' to require all.
	 */
	$types = apply_filters( 'bp_get_member_types', $types, $args, $operator );

	if ( 'names' === $output ) {
		$types = wp_list_pluck( $types, 'name' );
	}

	return $types;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_types' ) && ! function_exists( 'bp_get_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_types()}.
	 *
	 * @deprecated Use bboss_get_member_types() instead.
	 */
	function bp_get_member_types( $args = array(), $output = 'names', $operator = 'and' ) {
		return bboss_get_member_types( $args, $output, $operator );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set type for a member.
 *
 * @since BuddyPress 2.2.0
 *
 * @param int    $user_id     ID of the user.
 * @param string $member_type profile type.
 * @param bool   $append      Optional. True to append this to existing types for user,
 *                            false to replace. Default: false.
 * @return false|array $retval See {@see bboss_set_object_terms()}.
 */
function bboss_set_member_type( $user_id, $member_type, $append = false ) {
	// Pass an empty $member_type to remove a user's type.
	if ( ! empty( $member_type ) && ! bboss_get_member_type_object( $member_type ) ) {
		return false;
	}

	$retval = bboss_set_object_terms( $user_id, $member_type, bboss_get_member_type_tax_name(), $append );

	// Bust the cache if the type has been updated.
	if ( ! is_wp_error( $retval ) ) {
		wp_cache_delete( $user_id, 'bp_member_member_type' );

		/**
		 * Fires just after a user's profile type has been changed.
		 *
		 * @since BuddyPress 2.2.0
		 *
		 * @param int    $user_id     ID of the user whose profile type has been updated.
		 * @param string $member_type profile type.
		 * @param bool   $append      Whether the type is being appended to existing types.
		 */
		do_action( 'bp_set_member_type', $user_id, $member_type, $append );
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_member_type' ) && ! function_exists( 'bp_set_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_member_type()}.
	 *
	 * @deprecated Use bboss_set_member_type() instead.
	 */
	function bp_set_member_type( $user_id, $member_type, $append = false ) {
		return bboss_set_member_type( $user_id, $member_type, $append );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove type for a member.
 *
 * @since BuddyPress 2.3.0
 *
 * @param int    $user_id     ID of the user.
 * @param string $member_type profile type.
 * @return bool|WP_Error
 */
function bboss_remove_member_type( $user_id, $member_type ) {
	// Bail if no valid profile type was passed.
	if ( empty( $member_type ) || ! bboss_get_member_type_object( $member_type ) ) {
		return false;
	}

	// No need to continue if the member doesn't have the type.
	$existing_types = bboss_get_member_type( $user_id, false );
	if ( empty( $existing_types ) || ! in_array( $member_type, (array) $existing_types, true ) ) {
		return false;
	}

	$deleted = bboss_remove_object_terms( $user_id, $member_type, bboss_get_member_type_tax_name() );

	// Bust the cache if the type has been removed.
	if ( ! is_wp_error( $deleted ) ) {
		wp_cache_delete( $user_id, 'bp_member_member_type' );

		/**
		 * Fires just after a user's profile type has been removed.
		 *
		 * @since BuddyPress 2.3.0
		 *
		 * @param int    $user_id     ID of the user whose profile type has been updated.
		 * @param string $member_type profile type.
		 */
		do_action( 'bp_remove_member_type', $user_id, $member_type );
	}

	return $deleted;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_member_type' ) && ! function_exists( 'bp_remove_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_member_type()}.
	 *
	 * @deprecated Use bboss_remove_member_type() instead.
	 */
	function bp_remove_member_type( $user_id, $member_type ) {
		return bboss_remove_member_type( $user_id, $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get type for a member.
 *
 * @since BuddyPress 2.2.0
 *
 * @param int  $user_id ID of the user.
 * @param bool $single  Optional. Whether to return a single type string. If multiple types are found
 *                      for the user, the oldest one will be returned. Default: true.
 * @return string|array|bool On success, returns a single profile type (if $single is true) or an array of member
 *                           types (if $single is false). Returns false on failure.
 */
function bboss_get_member_type( $user_id, $single = true ) {
	$types = wp_cache_get( $user_id, 'bp_member_member_type' );

	if ( empty( $types ) ) {
		$raw_types = bboss_get_object_terms( $user_id, bboss_get_member_type_tax_name() );

		if ( ! is_wp_error( $raw_types ) ) {
			$types = array();

			// Only include currently registered group types.
			foreach ( $raw_types as $mtype ) {
				if ( bboss_get_member_type_object( $mtype->name ) ) {
					$types[] = $mtype->name;
				}
			}

			wp_cache_set( $user_id, $types, 'bp_member_member_type' );
		}
	}

	$type = false;
	if ( ! empty( $types ) ) {
		if ( $single ) {
			$type = array_pop( $types );
		} else {
			$type = $types;
		}
	}

	/**
	 * Filters a user's profile type(s).
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $type    profile type.
	 * @param int    $user_id ID of the user.
	 * @param bool   $single  Whether to return a single type string, or an array.
	 */
	return apply_filters( 'bp_get_member_type', $type, $user_id, $single );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type' ) && ! function_exists( 'bp_get_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type()}.
	 *
	 * @deprecated Use bboss_get_member_type() instead.
	 */
	function bp_get_member_type( $user_id, $single = true ) {
		return bboss_get_member_type( $user_id, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the given user has a certain profile type.
 *
 * @since BuddyPress 2.3.0
 *
 * @param int    $user_id     $user_id ID of the user.
 * @param string $member_type profile type.
 * @return bool Whether the user has the given profile type.
 */
function bboss_has_member_type( $user_id, $member_type ) {
	// Bail if no valid profile type was passed.
	if ( empty( $member_type ) || ! bboss_get_member_type_object( $member_type ) ) {
		return false;
	}

	// Get all user's profile types.
	$types = bboss_get_member_type( $user_id, false );

	if ( ! is_array( $types ) ) {
		return false;
	}

	return in_array( $member_type, $types );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_member_type' ) && ! function_exists( 'bp_has_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_member_type()}.
	 *
	 * @deprecated Use bboss_has_member_type() instead.
	 */
	function bp_has_member_type( $user_id, $member_type ) {
		return bboss_has_member_type( $user_id, $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a user's profile type when the user when the user is deleted.
 *
 * @since BuddyPress 2.2.0
 *
 * @param int $user_id ID of the user.
 * @return false|array $value See {@see bboss_set_member_type()}.
 */
function bboss_remove_member_type_on_user_delete( $user_id ) {
	return bboss_set_member_type( $user_id, '' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_member_type_on_user_delete' ) && ! function_exists( 'bp_remove_member_type_on_user_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_member_type_on_user_delete()}.
	 *
	 * @deprecated Use bboss_remove_member_type_on_user_delete() instead.
	 */
	function bp_remove_member_type_on_user_delete( $user_id ) {
		return bboss_remove_member_type_on_user_delete( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'bp_remove_member_type_on_user_delete' );
add_action( 'delete_user', 'bp_remove_member_type_on_user_delete' );

/**
 * Get the "current" profile type, if one is provided, in member directories.
 *
 * @since BuddyPress 2.3.0
 *
 * @return string
 */
function bboss_get_current_member_type() {

	/**
	 * Filters the "current" profile type, if one is provided, in member directories.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param string $value "Current" profile type.
	 */
	return apply_filters( 'bp_get_current_member_type', bboss()->current_member_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_member_type' ) && ! function_exists( 'bp_get_current_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_member_type()}.
	 *
	 * @deprecated Use bboss_get_current_member_type() instead.
	 */
	function bp_get_current_member_type() {
		return bboss_get_current_member_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enable/disable profile type functionality.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_register_member_type_section() {

	$is_member_type_enabled = bboss_member_type_enable_disable();

	if ( false === $is_member_type_enabled ) {

		// action for remove profile type metabox.
		add_action( 'bp_members_admin_user_metaboxes', 'bp_remove_member_type_metabox_globally' );

		return;
	}

	// profile types.
	register_post_type(
		bboss_get_member_type_post_type(),
		apply_filters(
			'bp_register_member_type_post_type',
			array(
				'description'        => __( 'BuddyBoss profile type', 'buddyboss' ),
				'labels'             => bboss_get_member_type_post_type_labels(),
				'public'             => false,
				'publicly_queryable' => false,
				'query_var'          => false,
				'rewrite'            => false,
				'show_in_admin_bar'  => false,
				'show_in_menu'       => false,
				'map_meta_cap'       => true,
				'show_in_rest'       => true,
				'show_ui'            => false,
				'supports'           => bboss_get_member_type_post_type_supports(),
			)
		)
	);

	// set profile type while update user profile.
	// add_action( 'set_user_role', 'bp_update_user_member_type_type_set', 10, 2 );

	// action for remove profile type metabox.
	add_action( 'bp_members_admin_user_metaboxes', 'bp_remove_member_type_metabox' );

	// filter for adding body class where the shortcode added.
	add_filter( 'body_class', 'bp_member_type_shortcode_add_body_class' );

	// Hook for creating a profile type shortcode.
	add_shortcode( 'profile', 'bboss_member_type_shortcode_callback' );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_member_type_section' ) && ! function_exists( 'bp_register_member_type_section' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_member_type_section()}.
	 *
	 * @deprecated Use bboss_register_member_type_section() instead.
	 */
	function bp_register_member_type_section() {
		return bboss_register_member_type_section();
	}
}
// @bbwt-com-end compat-layer


// Register enable/disable profile type functionality.
add_action( 'bp_init', 'bp_register_member_type_section' );

// action for registering active profile types.
add_action( 'bp_register_member_types', 'bp_register_active_member_types' );

/**
 * Output the name of the profile type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string   custom post type of profile type.
 */
function bboss_member_type_post_type() {
	echo esc_attr( bboss_get_member_type_post_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_post_type' ) && ! function_exists( 'bp_member_type_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_post_type()}.
	 *
	 * @deprecated Use bboss_member_type_post_type() instead.
	 */
	function bp_member_type_post_type() {
		return bboss_member_type_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the name of the profile type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string The name of the profile type post type.
 */
function bboss_get_member_type_post_type() {

	/**
	 * Filters the name of the profile type post type.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string $value profile type post type name.
	 */
	return apply_filters( 'bp_get_member_type_post_type', bboss()->member_type_post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_post_type' ) && ! function_exists( 'bp_get_member_type_post_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_post_type()}.
	 *
	 * @deprecated Use bboss_get_member_type_post_type() instead.
	 */
	function bp_get_member_type_post_type() {
		return bboss_get_member_type_post_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return labels used by the profile type post type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_get_member_type_post_type_labels() {

	/**
	 * Filters profile type post type labels.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param array $value Associative array (name => label).
	 */
	return apply_filters(
		'bp_get_member_type_post_type_labels',
		array(
			'add_new'            => __( 'Add New', 'buddyboss' ),
			'add_new_item'       => __( 'New Profile Type', 'buddyboss' ),
			'all_items'          => __( 'Profile Types', 'buddyboss' ),
			'edit_item'          => __( 'Edit Profile Type', 'buddyboss' ),
			'menu_name'          => __( 'Users', 'buddyboss' ),
			'name'               => __( 'Profile Types', 'buddyboss' ),
			'new_item'           => __( 'New Profile Type', 'buddyboss' ),
			'not_found'          => __( 'No Profile Types found', 'buddyboss' ),
			'not_found_in_trash' => __( 'No Profile Types found in trash', 'buddyboss' ),
			'search_items'       => __( 'Search Profile Types', 'buddyboss' ),
			'singular_name'      => __( 'Profile Type', 'buddyboss' ),
			'attributes'         => __( 'Dropdown Order', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_post_type_labels' ) && ! function_exists( 'bp_get_member_type_post_type_labels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_post_type_labels()}.
	 *
	 * @deprecated Use bboss_get_member_type_post_type_labels() instead.
	 */
	function bp_get_member_type_post_type_labels() {
		return bboss_get_member_type_post_type_labels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of features that the profile type post type supports.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_get_member_type_post_type_supports() {

	/**
	 * Filters the features that the profile type post type supports.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param array $value Supported features.
	 */
	return apply_filters(
		'bp_get_member_type_post_type_supports',
		array(
			'page-attributes',
			'title',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_post_type_supports' ) && ! function_exists( 'bp_get_member_type_post_type_supports' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_post_type_supports()}.
	 *
	 * @deprecated Use bboss_get_member_type_post_type_supports() instead.
	 */
	function bp_get_member_type_post_type_supports() {
		return bboss_get_member_type_post_type_supports();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return profile type key.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $post_id
 * @return mixed|string
 */
function bboss_get_member_type_key( $post_id ) {

	if ( empty( $post_id ) ) {
		return '';
	}

	$key = get_post_meta( $post_id, '_bp_member_type_key', true );

	// Fallback to legacy way of generating profile type key from singular label
	// if Key is not set by admin user.
	if ( empty( $key ) ) {
		$key  = get_post_field( 'post_name', $post_id );
		$term = term_exists( sanitize_key( $key ), bboss_get_member_type_tax_name() );
		if ( 0 !== $term && null !== $term ) {
			$digits = 3;
			$unique = wp_rand( pow( 10, $digits - 1 ), pow( 10, $digits ) - 1 );
			$key    = $key . $unique;
		}
		update_post_meta( $post_id, '_bp_member_type_key', sanitize_key( $key ) );
	}

	return apply_filters( 'bp_get_member_type_key', $key );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_key' ) && ! function_exists( 'bp_get_member_type_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_key()}.
	 *
	 * @deprecated Use bboss_get_member_type_key() instead.
	 */
	function bp_get_member_type_key( $post_id ) {
		return bboss_get_member_type_key( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get members by role.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $role
 *
 * @return array
 */
function bboss_get_member_type_by_wp_role( $role ) {
	$bp_member_type_ids = array();
	$post_type          = bboss_get_member_type_post_type();

	$bp_member_type_args = array(
		'post_type' => $post_type,
		'nopaging'  => true,
	);

	$bp_member_type_query = new WP_Query( $bp_member_type_args );
	if ( $bp_member_type_query->have_posts() ) :
		while ( $bp_member_type_query->have_posts() ) :
			$bp_member_type_query->the_post();

			$post_id        = get_the_ID();
			$selected_roles = get_post_meta( $post_id, '_bp_member_type_wp_roles', true );
			$selected_roles = (array) $selected_roles;
			$singular_name  = strtolower( get_post_meta( $post_id, '_bp_member_type_label_singular_name', true ) );
			$name           = bboss_get_member_type_key( $post_id );
			if ( in_array( $role, $selected_roles ) ) {
				$bp_member_type_ids[] = array(
					'ID'        => $post_id,
					'name'      => $name,
					'nice_name' => $singular_name,
				);
			}
		endwhile;
	endif;
	wp_reset_query();
	wp_reset_postdata();
	return $bp_member_type_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_by_wp_role' ) && ! function_exists( 'bp_get_member_type_by_wp_role' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_by_wp_role()}.
	 *
	 * @deprecated Use bboss_get_member_type_by_wp_role() instead.
	 */
	function bp_get_member_type_by_wp_role( $role ) {
		return bboss_get_member_type_by_wp_role( $role );
	}
}
// @bbwt-com-end compat-layer


/**
 * Removes the role from profile type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $wp_roles
 * @param $member_type
 */
function bboss_remove_member_type_to_roles( $wp_roles, $member_type ) {
	$users = bboss_get_users_by_roles( $wp_roles );
	if ( isset( $users ) && ! empty( $users ) ) {
		foreach ( $users as $single ) {
			bboss_remove_member_type( $single, $member_type );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_member_type_to_roles' ) && ! function_exists( 'bp_remove_member_type_to_roles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_member_type_to_roles()}.
	 *
	 * @deprecated Use bboss_remove_member_type_to_roles() instead.
	 */
	function bp_remove_member_type_to_roles( $wp_roles, $member_type ) {
		return bboss_remove_member_type_to_roles( $wp_roles, $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sets the profile type to roles.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $wp_roles
 * @param $member_type
 */
function bboss_set_member_type_to_roles( $wp_roles, $member_type ) {
	$users = bboss_get_users_by_roles( $wp_roles );
	if ( isset( $users ) && ! empty( $users ) ) {
		foreach ( $users as $single ) {
			bboss_set_user_member_type( $single, $member_type );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_member_type_to_roles' ) && ! function_exists( 'bp_set_member_type_to_roles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_member_type_to_roles()}.
	 *
	 * @deprecated Use bboss_set_member_type_to_roles() instead.
	 */
	function bp_set_member_type_to_roles( $wp_roles, $member_type ) {
		return bboss_set_member_type_to_roles( $wp_roles, $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets a user by their role.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $roles
 *
 * @return array
 */
function bboss_get_users_by_roles( $roles ) {
	$roles = (array) $roles;
	$users = array();

	foreach ( $roles as $role ) :
		$users_query = new WP_User_Query(
			array(
				'fields' => 'ID',
				'role'   => $role,
			)
		);
		$results     = $users_query->get_results();
		if ( $results ) {
			$users = array_merge( $users, $results );
		}
	endforeach;

	return $users;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_users_by_roles' ) && ! function_exists( 'bp_get_users_by_roles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_users_by_roles()}.
	 *
	 * @deprecated Use bboss_get_users_by_roles() instead.
	 */
	function bp_get_users_by_roles( $roles ) {
		return bboss_get_users_by_roles( $roles );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set type for a member profile.
 * Set profile types on save_post
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int    $user_id     ID of the user.
 * @param string $member_type profile type.
 * @param bool   $append      Optional. True to append this to existing types for user,
 *                            false to replace. Default: false.
 * @return See {@see bboss_set_object_terms()}.
 */
function bboss_set_user_member_type( $user_id, $member_type, $append = false ) {

	$retval = bboss_set_object_terms( $user_id, $member_type, 'bp_member_type', $append );

	// Bust the cache if the type has been updated.
	if ( ! is_wp_error( $retval ) ) {
		wp_cache_delete( $user_id, 'bp_member_member_type' );

		/**
		 * Fires just after a user's profile type has been changed.
		 *
		 * @since BuddyPress (2.2.0)
		 *
		 * @param int    $user_id     ID of the user whose profile type has been updated.
		 * @param string $member_type profile type.
		 * @param bool   $append      Whether the type is being appended to existing types.
		 */
		do_action( 'bp_set_user_member_type', $user_id, $member_type, $append );
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_user_member_type' ) && ! function_exists( 'bp_set_user_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_user_member_type()}.
	 *
	 * @deprecated Use bboss_set_user_member_type() instead.
	 */
	function bp_set_user_member_type( $user_id, $member_type, $append = false ) {
		return bboss_set_user_member_type( $user_id, $member_type, $append );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets profile type term taxonomy id.
 *
 * @param $type_name
 *
 * @return int
 * @since BuddyBoss 1.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bboss_member_type_term_taxonomy_id( $member_type_name ) {
	$member_type = get_term_by( 'slug', $member_type_name, 'bp_member_type' );
	if ( ! $member_type ) {
		return 0;
	}

	$term_taxonomy_id = $member_type->term_taxonomy_id;

	return $term_taxonomy_id;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_term_taxonomy_id' ) && ! function_exists( 'bp_member_type_term_taxonomy_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_term_taxonomy_id()}.
	 *
	 * @deprecated Use bboss_member_type_term_taxonomy_id() instead.
	 */
	function bp_member_type_term_taxonomy_id( $member_type_name ) {
		return bboss_member_type_term_taxonomy_id( $member_type_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get Member post by profile type.
 *
 * @param $member_type
 *
 * @return int
 * @since BuddyBoss 1.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bboss_member_type_post_by_type( $member_type ) {
	static $member_type_post = array();
	global $wpdb;

	$cache_key = 'bb_member_type_post_by_type_' . sanitize_title( $member_type );

	if ( isset( $member_type_post[ $cache_key ] ) ) {
		return $member_type_post[ $cache_key ];
	}

	$post_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND LOWER(meta_value) = %s", '_bp_member_type_key', $member_type ) );

	// Fallback to legacy way to retrieve profile type from name by using singular label.
	if ( ! $post_id ) {
		$name    = str_replace( array( '-', '-' ), array( ' ', ',' ), $member_type );
		$post_id = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND LOWER(meta_value) = %s", '_bp_member_type_label_singular_name', $name ) );
	}

	$member_type_post[ $cache_key ] = apply_filters( 'bp_member_type_post_by_type', $post_id );

	return $member_type_post[ $cache_key ];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_post_by_type' ) && ! function_exists( 'bp_member_type_post_by_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_post_by_type()}.
	 *
	 * @deprecated Use bboss_member_type_post_by_type() instead.
	 */
	function bp_member_type_post_by_type( $member_type ) {
		return bboss_member_type_post_by_type( $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets member by type id.
 *
 * @param $type_id
 *
 * @return array
 * @since BuddyBoss 1.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function bboss_member_type_by_type( $type_id ) {
	global $wpdb;

	$member_ids = array();

	if ( empty( $type_id ) ) {
		return $member_ids;
	}

	$cache_key  = 'bp_member_type_by_type_' . $type_id;
	$member_ids = wp_cache_get( $cache_key, 'bp_member_member_type' );
	if ( false === $member_ids ) {
		$member_ids = $wpdb->get_col( $wpdb->prepare( "SELECT u.ID FROM {$wpdb->users} u INNER JOIN {$wpdb->term_relationships} r ON u.ID = r.object_id WHERE u.user_status = 0 AND r.term_taxonomy_id = %d", $type_id ) );
		wp_cache_set( $cache_key, $member_ids, 'bp_member_member_type' );
	}

	return $member_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_by_type' ) && ! function_exists( 'bp_member_type_by_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_by_type()}.
	 *
	 * @deprecated Use bboss_member_type_by_type() instead.
	 */
	function bp_member_type_by_type( $type_id ) {
		return bboss_member_type_by_type( $type_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get all profile types.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array $args Arguments
 *
 * @return array Member types
 */
function bboss_get_active_member_types( $args = array() ) {

	if ( ! bboss_member_type_enable_disable() ) {
		return array();
	}

	static $cache           = array();
	$bp_active_member_types = array();

	$args = bboss_parse_args(
		$args,
		array(
			'posts_per_page' => - 1,
			'post_type'      => bboss_get_member_type_post_type(),
			'post_status'    => 'publish',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'fields'         => 'ids',
		),
		'member_types'
	);

	$cache_key = 'bp_get_active_member_types_' . md5( maybe_serialize( $args ) );

	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$bp_active_member_types_query = new \WP_Query( $args );

	if ( $bp_active_member_types_query->have_posts() ) {
		$bp_active_member_types = $bp_active_member_types_query->posts;
	}
	wp_reset_postdata();

	$bp_active_member_types = apply_filters( 'bp_get_active_member_types', $bp_active_member_types );
	$cache[ $cache_key ]    = $bp_active_member_types;

	return $bp_active_member_types;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_active_member_types' ) && ! function_exists( 'bp_get_active_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_active_member_types()}.
	 *
	 * @deprecated Use bboss_get_active_member_types() instead.
	 */
	function bp_get_active_member_types( $args = array() ) {
		return bboss_get_active_member_types( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Removed profile type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_get_removed_member_types() {
	$bp_member_type_ids  = array();
	$post_type           = bboss_get_member_type_post_type();
	$bp_member_type_args = array(
		'post_type'  => $post_type,
		'meta_query' => array(
			array(
				'key'     => '_bp_member_type_enable_remove',
				'value'   => 1,
				'compare' => '=',
			),
		),
		'nopaging'   => true,
	);

	$bp_member_type_query = wp_cache_get( 'bp_get_removed_member_types', 'bp_member_member_type' );

	if ( false === $bp_member_type_query ) {
		$bp_member_type_query = new WP_Query( $bp_member_type_args );
		wp_cache_set( 'bp_get_removed_member_types', $bp_member_type_query, 'bp_member_member_type' );
	}
	if ( $bp_member_type_query->have_posts() ) :
		while ( $bp_member_type_query->have_posts() ) :
			$bp_member_type_query->the_post();

			$post_id              = get_the_ID();
			$name                 = bboss_get_member_type_key( $post_id );
			$bp_member_type_ids[] = array(
				'ID'   => $post_id,
				'name' => $name,
			);
		endwhile;
	endif;
	wp_reset_query();
	wp_reset_postdata();
	return $bp_member_type_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_removed_member_types' ) && ! function_exists( 'bp_get_removed_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_removed_member_types()}.
	 *
	 * @deprecated Use bboss_get_removed_member_types() instead.
	 */
	function bp_get_removed_member_types() {
		return bboss_get_removed_member_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get members removed profile type.
 *
 * @return array
 * @since BuddyBoss 1.0.0
 */
function bboss_get_users_of_removed_member_types() {
	$user_ids = array();
	// get removed profile type post ids.
	$bp_member_type_ids = bboss_get_removed_member_types();
	// get removed profile type names/slugs.
	$bp_member_type_names = array();
	if ( isset( $bp_member_type_ids ) && ! empty( $bp_member_type_ids ) ) {
		foreach ( $bp_member_type_ids as $single ) {
			$bp_member_type_names[] = $single['name'];
		}
	}

	// get member user ids.
	if ( isset( $bp_member_type_names ) && ! empty( $bp_member_type_names ) ) {
		foreach ( $bp_member_type_names as $type_name ) {
			$type_id           = bboss_member_type_term_taxonomy_id( $type_name );
			$member_type_users = bboss_member_type_by_type( $type_id );
			if ( isset( $member_type_users ) && ! empty( $member_type_users ) ) {
				foreach ( $member_type_users as $single ) {
					$user_ids[] = $single;
				}
			}
		}
	}

	return $user_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_users_of_removed_member_types' ) && ! function_exists( 'bp_get_users_of_removed_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_users_of_removed_member_types()}.
	 *
	 * @deprecated Use bboss_get_users_of_removed_member_types() instead.
	 */
	function bp_get_users_of_removed_member_types() {
		return bboss_get_users_of_removed_member_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register all active profile types.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_register_active_member_types() {
	$member_type_ids = bboss_get_active_member_types();

	if ( ! empty( $member_type_ids ) ) {

		foreach ( $member_type_ids as $member_type_id ) {
			$key = bboss_get_member_type_key( $member_type_id );

			$label_name    = get_post_meta( $member_type_id, '_bp_member_type_label_name', true );
			$singular_name = get_post_meta( $member_type_id, '_bp_member_type_label_singular_name', true );
			bboss_register_member_type(
				$key,
				array(
					'labels'        => array(
						'name'          => ! empty( $label_name ) ? wp_specialchars_decode( $label_name ) : '',
						'singular_name' => ! empty( $singular_name ) ? wp_specialchars_decode( $singular_name ) : '',
					),
					'has_directory' => true,
				)
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_active_member_types' ) && ! function_exists( 'bp_register_active_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_active_member_types()}.
	 *
	 * @deprecated Use bboss_register_active_member_types() instead.
	 */
	function bp_register_active_member_types() {
		return bboss_register_active_member_types();
	}
}
// @bbwt-com-end compat-layer




/**
 * Set profile type while updating user profile.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $user_id
 * @param $user_role
 */
function bboss_update_user_member_type_type_set( $user_id, $user_role ) {

	$get_member_type = bboss_get_member_type_by_wp_role( $user_role );

	if ( isset( $get_member_type[0]['name'] ) && ! empty( $get_member_type[0]['name'] ) ) {
		bboss_set_member_type( $user_id, $get_member_type[0]['name'] );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_update_user_member_type_type_set' ) && ! function_exists( 'bp_update_user_member_type_type_set' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_update_user_member_type_type_set()}.
	 *
	 * @deprecated Use bboss_update_user_member_type_type_set() instead.
	 */
	function bp_update_user_member_type_type_set( $user_id, $user_role ) {
		return bboss_update_user_member_type_type_set( $user_id, $user_role );
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays a user by it's type.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_member_type_directory() {
	$member_types = bboss_get_active_member_types();

	foreach ( $member_types as $member_type_id ) {

		if ( ! get_post_meta( $member_type_id, '_bp_member_type_enable_filter', true ) ) {
			continue;
		}

		$type_name        = bboss_get_member_type_key( $member_type_id );
		$type_id          = bboss_member_type_term_taxonomy_id( $type_name );
		$members_count    = count( bboss_member_type_by_type( $type_id ) );
		$member_type_name = get_post_meta( $member_type_id, '_bp_member_type_label_name', true );

		if ( empty( $type_id ) ) {
			$type_id = 0;
		}
		?>
		<li id="members-<?php echo esc_attr( $type_id ); ?>">
			<a href="<?php echo esc_url( bboss_member_type_directory_permalink( $type_name ) ); ?>"><?php printf( '%s <span>%s</span>', esc_html( $member_type_name ), esc_html( $members_count ) ); // @todo no variables in the text domain please ?></a>
		</li>
		<?php
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_directory' ) && ! function_exists( 'bp_member_type_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_directory()}.
	 *
	 * @deprecated Use bboss_member_type_directory() instead.
	 */
	function bp_member_type_directory() {
		return bboss_member_type_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove profile type metabox for users who doesn't have permission to change profile types.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_remove_member_type_metabox() {
	if ( ! current_user_can( 'manage_options' ) ) {
		remove_meta_box( 'bp_members_admin_member_type', get_current_screen()->id, 'side' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_member_type_metabox' ) && ! function_exists( 'bp_remove_member_type_metabox' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_member_type_metabox()}.
	 *
	 * @deprecated Use bboss_remove_member_type_metabox() instead.
	 */
	function bp_remove_member_type_metabox() {
		return bboss_remove_member_type_metabox();
	}
}
// @bbwt-com-end compat-layer


/**
 * Removes metabox from member profile if profile types are disabled.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_remove_member_type_metabox_globally() {
	remove_meta_box( 'bp_members_admin_member_type', get_current_screen()->id, 'side' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_member_type_metabox_globally' ) && ! function_exists( 'bp_remove_member_type_metabox_globally' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_member_type_metabox_globally()}.
	 *
	 * @deprecated Use bboss_remove_member_type_metabox_globally() instead.
	 */
	function bp_remove_member_type_metabox_globally() {
		return bboss_remove_member_type_metabox_globally();
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds body class where the shortcode is added.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $class
 *
 * @return array
 */
function bboss_member_type_shortcode_add_body_class( $class ) {

	global $post;

	if ( isset( $post->post_content ) && has_shortcode( $post->post_content, 'profile' ) ) {
		$class[] = 'directory';
		$class[] = 'members';
		$class[] = 'buddypress';
		$class[] = 'buddyboss';
		/**
		 *This class commented because this class will add when buddypanel enable
		 *and this condition already in the theme
		 */
		// $class[] = 'bb-buddypanel';
	}
	return $class;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_shortcode_add_body_class' ) && ! function_exists( 'bp_member_type_shortcode_add_body_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_shortcode_add_body_class()}.
	 *
	 * @deprecated Use bboss_member_type_shortcode_add_body_class() instead.
	 */
	function bp_member_type_shortcode_add_body_class( $class ) {
		return bboss_member_type_shortcode_add_body_class( $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays shortcode data.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $atts
 *
 * @return false|string
 */
function bboss_member_type_shortcode_callback( $atts ) {

	ob_start();

	echo '<div id="buddypress" class="buddypress-wrap bp-dir-hori-nav bp-shortcode-wrap">';
	echo '<div class="members">';
	echo '<div class="subnav-filters filters no-ajax" id="subnav-filters">';
	bboss_get_template_part( 'common/filters/grid-filters', null, array( 'shortcode_type' => 'members' ) );
	echo '</div>';
	echo '<div class="screen-content members-directory-content">';

	echo '<div id="members-dir-list" class="members dir-list">';

	if ( ! empty( $atts['type'] ) ) {

		$name = str_replace( array( ' ', ',' ), array( '-', '-' ), strtolower( $atts['type'] ) );

		// Set the "current" profile type, if one is provided, in member directories.
		bboss()->current_member_type = $name;
		bboss()->current_component   = 'members';
		bboss()->is_directory        = true;
	}

	// The shortcode marks its page as a members directory, but Members & Groups Loading only
	// applies to the real directory and the profile/group lists, so the shortcode keeps pagination.
	add_filter( 'bb_is_list_autoload_active', '__return_false', 9999 );

	// Get a BuddyPress members-loop template part for display in a theme.
	bboss_get_template_part( 'members/members-loop' );

	remove_filter( 'bb_is_list_autoload_active', '__return_false', 9999 );

	echo '</div> <!-- #members-dir-list -->';
	echo '</div><!-- .members-directory-content -->';
	echo '</div><!-- .members -->';
	echo '</div><!-- #buddypress -->';

	return ob_get_clean();

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_type_shortcode_callback' ) && ! function_exists( 'bp_member_type_shortcode_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_type_shortcode_callback()}.
	 *
	 * @deprecated Use bboss_member_type_shortcode_callback() instead.
	 */
	function bp_member_type_shortcode_callback( $atts ) {
		return bboss_member_type_shortcode_callback( $atts );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get profile type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $user_id
 *
 * @return string
 */
function bboss_get_user_member_type( $user_id ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	$member_type = __( 'Member', 'buddyboss' );

	if (
		true === bboss_member_type_enable_disable() &&
		true === bboss_member_type_display_on_profile() &&
		! in_array( bboss_get_xprofile_member_type_field_id(), bboss_xprofile_get_hidden_fields_for_user( $user_id ), true )
	) {
		// Get the profile type.
		$type     = bboss_get_member_type( $user_id );
		$type_obj = bboss_get_member_type_object( $type );

		// Output the.
		if ( ! empty( $type_obj ) && isset( $type_obj->labels ) ) {
			$member_type = $type_obj->labels['singular_name'];
		}

		$string = '<span class="bp-member-type bb-current-member-' . esc_attr( $type ) . '">' . $member_type . '</span>';
	} else {
		$string = '<span class="bp-member-type">' . $member_type . '</span>';
	}

	return apply_filters( 'bp_member_type_name_string', $string, $member_type, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_member_type' ) && ! function_exists( 'bp_get_user_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_member_type()}.
	 *
	 * @deprecated Use bboss_get_user_member_type() instead.
	 */
	function bp_get_user_member_type( $user_id ) {
		return bboss_get_user_member_type( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return "his", "her" or "their" based on member selected gender, used in activity feeds.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param string $user_id
 *
 * @return string
 */
function bboss_get_user_gender_pronoun_type( $user_id = '' ) {
	global $wpdb;
	static $static_cache = '';

	if ( '' === $user_id ) {
		$gender_pronoun = esc_html__( 'their', 'buddyboss' );
	} else {
		if ( empty( $static_cache ) ) {
			$table         = bboss_core_get_table_prefix() . 'bp_xprofile_fields';
			$exists_gender = $wpdb->get_results( "SELECT COUNT(*) as count, id FROM {$table} a WHERE parent_id = 0 AND type = 'gender' " );
			$static_cache = $exists_gender;
		} else {
			$exists_gender = $static_cache;
		}

		if ( $exists_gender[0]->count > 0 ) {
			$field_id = $exists_gender[0]->id;
			$gender   = bboss_xprofile_get_field_data( $field_id, $user_id );
			if ( empty( $gender ) ) {
				$gender_pronoun = esc_html__( 'their', 'buddyboss' );
			} else {
				$split_value = explode( '_', $gender );
				if ( 'his' === $split_value[0] ) {
					$gender_pronoun = esc_html__( 'his', 'buddyboss' );
				} elseif ( 'her' === $split_value[0] ) {
					$gender_pronoun = esc_html__( 'her', 'buddyboss' );
				} else {
					$gender_pronoun = esc_html__( 'their', 'buddyboss' );
				}
			}
		} else {
			$gender_pronoun = esc_html__( 'their', 'buddyboss' );
		}
	}
	return $gender_pronoun;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_gender_pronoun_type' ) && ! function_exists( 'bp_get_user_gender_pronoun_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_gender_pronoun_type()}.
	 *
	 * @deprecated Use bboss_get_user_gender_pronoun_type() instead.
	 */
	function bp_get_user_gender_pronoun_type( $user_id = '' ) {
		return bboss_get_user_gender_pronoun_type( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sets authorization cookies containing the originating user information.
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.3 Added the `$expiration` parameter, so the switched session can be given
 *                              the same expiration as these cookies.
 *
 * @param int    $old_user_id The ID of the originating user, usually the current logged in user.
 * @param bool   $pop Optional. Pop the latest user off the auth cookie, instead of appending the new one. Default false.
 * @param string $token Optional. The old user's session token to store for later reuse. Default empty string.
 * @param int    $expiration Optional. Expiration of the cookies as a Unix timestamp. Default 0, which uses
 *                           48 hours from now.
 */
function bboss_member_switching_set_olduser_cookie( $old_user_id, $pop = false, $token = '', $expiration = 0 ) {
	$secure_auth_cookie    = BBoss_Core_Members_Switching::secure_auth_cookie();
	$secure_olduser_cookie = BBoss_Core_Members_Switching::secure_olduser_cookie();
	$expiration            = $expiration > 0 ? (int) $expiration : time() + 172800; // 48 hours
	$auth_cookie           = bboss_member_switching_get_auth_cookie();
	$olduser_cookie        = wp_generate_auth_cookie( $old_user_id, $expiration, 'logged_in', $token );

	if ( $secure_auth_cookie ) {
		$auth_cookie_name = BBOSS_MEMBER_SWITCHING_SECURE_COOKIE;
		$scheme           = 'secure_auth';
	} else {
		$auth_cookie_name = BBOSS_MEMBER_SWITCHING_COOKIE;
		$scheme           = 'auth';
	}

	if ( $pop ) {
		array_pop( $auth_cookie );
	} else {
		array_push( $auth_cookie, wp_generate_auth_cookie( $old_user_id, $expiration, $scheme, $token ) );
	}

	$auth_cookie = json_encode( $auth_cookie );

	/** This filter is documented in wp-includes/pluggable.php */
	if ( ! apply_filters( 'send_auth_cookies', true ) ) {
		return;
	}

	setcookie( $auth_cookie_name, $auth_cookie, $expiration, SITECOOKIEPATH, COOKIE_DOMAIN, $secure_auth_cookie, true );
	setcookie( BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE, $olduser_cookie, $expiration, COOKIEPATH, COOKIE_DOMAIN, $secure_olduser_cookie, true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_set_olduser_cookie' ) && ! function_exists( 'bp_member_switching_set_olduser_cookie' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_set_olduser_cookie()}.
	 *
	 * @deprecated Use bboss_member_switching_set_olduser_cookie() instead.
	 */
	function bp_member_switching_set_olduser_cookie( $old_user_id, $pop = false, $token = '', $expiration = 0 ) {
		return bboss_member_switching_set_olduser_cookie( $old_user_id, $pop, $token, $expiration );
	}
}
// @bbwt-com-end compat-layer



/**
 * Clears the cookies containing the originating user, or pops the latest item off the end if there's more than one.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param bool $clear_all Optional. Whether to clear the cookies (as opposed to just popping the last user off the end). Default true.
 */
function bboss_member_switching_clear_olduser_cookie( $clear_all = true ) {
	$auth_cookie = bboss_member_switching_get_auth_cookie();
	if ( ! empty( $auth_cookie ) ) {
		array_pop( $auth_cookie );
	}
	if ( $clear_all || empty( $auth_cookie ) ) {

		/** This filter is documented in wp-includes/pluggable.php */
		if ( ! apply_filters( 'send_auth_cookies', true ) ) {
			return;
		}

		$expire = time() - 31536000;
		setcookie( BBOSS_MEMBER_SWITCHING_COOKIE, ' ', $expire, SITECOOKIEPATH, COOKIE_DOMAIN );
		setcookie( BBOSS_MEMBER_SWITCHING_SECURE_COOKIE, ' ', $expire, SITECOOKIEPATH, COOKIE_DOMAIN );
		setcookie( BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE, ' ', $expire, COOKIEPATH, COOKIE_DOMAIN );
	} else {
		if ( BBoss_Core_Members_Switching::secure_auth_cookie() ) {
			$scheme = 'secure_auth';
		} else {
			$scheme = 'auth';
		}

		$old_cookie = end( $auth_cookie );

		$old_user_id = wp_validate_auth_cookie( $old_cookie, $scheme );
		if ( $old_user_id ) {
			$parts = wp_parse_auth_cookie( $old_cookie, $scheme );
			bboss_member_switching_set_olduser_cookie( $old_user_id, true, $parts['token'] );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_clear_olduser_cookie' ) && ! function_exists( 'bp_member_switching_clear_olduser_cookie' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_clear_olduser_cookie()}.
	 *
	 * @deprecated Use bboss_member_switching_clear_olduser_cookie() instead.
	 */
	function bp_member_switching_clear_olduser_cookie( $clear_all = true ) {
		return bboss_member_switching_clear_olduser_cookie( $clear_all );
	}
}
// @bbwt-com-end compat-layer



/**
 * Gets the value of the cookie containing the originating user.
 *
 * @since BuddyBoss 1.0.0
 * @return string|false The old user cookie, or boolean false if there isn't one.
 */
function bboss_member_switching_get_olduser_cookie() {
	if ( isset( $_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] ) ) {
		return sanitize_text_field( wp_unslash( $_COOKIE[ BBOSS_MEMBER_SWITCHING_OLDUSER_COOKIE ] ) );
	} else {
		return false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_get_olduser_cookie' ) && ! function_exists( 'bp_member_switching_get_olduser_cookie' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_get_olduser_cookie()}.
	 *
	 * @deprecated Use bboss_member_switching_get_olduser_cookie() instead.
	 */
	function bp_member_switching_get_olduser_cookie() {
		return bboss_member_switching_get_olduser_cookie();
	}
}
// @bbwt-com-end compat-layer



/**
 * Gets the value of the auth cookie containing the list of originating users.
 *
 * @since BuddyBoss 1.0.0
 * @return string[] Array of originating user authentication cookie values. Empty array if there are none.
 */
function bboss_member_switching_get_auth_cookie() {
	if ( BBoss_Core_Members_Switching::secure_auth_cookie() ) {
		$auth_cookie_name = BBOSS_MEMBER_SWITCHING_SECURE_COOKIE;
	} else {
		$auth_cookie_name = BBOSS_MEMBER_SWITCHING_COOKIE;
	}

	if ( isset( $_COOKIE[ $auth_cookie_name ] ) && is_string( $_COOKIE[ $auth_cookie_name ] ) ) {
		$cookie = bboss_sanitize_json_input( sanitize_text_field( wp_unslash( $_COOKIE[ $auth_cookie_name ] ) ), 'sanitize_text_field', false );
	}
	if ( ! isset( $cookie ) || ! is_array( $cookie ) ) {
		$cookie = array();
	}

	return map_deep( $cookie, 'sanitize_text_field' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_get_auth_cookie' ) && ! function_exists( 'bp_member_switching_get_auth_cookie' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_get_auth_cookie()}.
	 *
	 * @deprecated Use bboss_member_switching_get_auth_cookie() instead.
	 */
	function bp_member_switching_get_auth_cookie() {
		return bboss_member_switching_get_auth_cookie();
	}
}
// @bbwt-com-end compat-layer



/**
 * Switches the current logged in user to the specified user.
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.3 Stores the original user ID and a keyed hash of their session token
 *                              (`bb_switched_from_id`, `bb_switched_from_session_hash`) instead of the
 *                              plain token, under keys of its own so sessions created by the User
 *                              Switching plugin (`switched_from_id`, `switched_from_session`) are
 *                              never read as BuddyBoss switches. The switched session expires no
 *                              later than the switching cookies, also with "remember me". A chained
 *                              switch, from a session that was itself created by switching from the
 *                              user in the switching cookies, keeps pointing at that original user
 *                              and ends the intermediate switched session. When the current session
 *                              can't be checked (there is no session record, or it carries no switch
 *                              data because a custom `session_token_manager` does not store extra
 *                              session data), valid switching cookies for another user are kept as
 *                              before, but the current session is not ended. A session that was
 *                              switched from a different user, or a normal session stored by the
 *                              default session manager, is never ended here; the switch starts a new
 *                              list from the current user. The session filter is added only when
 *                              switching to a user and is removed right after the new session is
 *                              created.
 * @since BuddyBoss 3.8.3 Stores no hash when the original user has no session token, so switch
 *                              back is not refused for a hash of an empty token. A chained switch
 *                              from a session created before the update (one that holds the plain
 *                              token or was rewritten from it) can't be checked: the switching
 *                              cookies keep pointing at the original user and that session is kept.
 *
 * @param  int  $user_id The ID of the user to switch to.
 * @param  bool $remember Optional. Whether to 'remember' the user in the form of a persistent browser cookie. Default false.
 * @param  bool $set_old_user Optional. Whether to set the old user cookie. Default true.
 *
 * @return false|WP_User WP_User object on success, false on failure.
 */
function bboss_member_switch_to( $user_id, $remember = false, $set_old_user = true ) {
	$user = get_userdata( $user_id );

	if ( ! $user ) {
		return false;
	}

	$old_user_id        = ( is_user_logged_in() ) ? get_current_user_id() : false;
	$old_token          = function_exists( 'wp_get_session_token' ) ? wp_get_session_token() : '';
	$auth_cookie        = bboss_member_switching_get_auth_cookie();
	$cookie_parts       = wp_parse_auth_cookie( end( $auth_cookie ) );
	$session_filter     = null;
	$expiration_filter  = null;
	$intermediate_token = '';

	if ( $set_old_user && $old_user_id ) {
		// Switching to another user.
		$new_token     = '';
		$original_user = ! empty( $auth_cookie ) ? BBoss_Core_Members_Switching::get_old_user() : false;
		$old_session   = $original_user ? bboss_member_switching_get_current_session() : null;
		$from_original = false;
		$unverifiable  = false;

		if (
			$original_user &&
			(int) $original_user->ID !== (int) $old_user_id &&
			! empty( $cookie_parts['token'] ) &&
			BBoss_Core_Members_Switching::authenticate_old_user( $original_user )
		) {
			if ( isset( $old_session['bb_switched_from_id'] ) && (int) $old_session['bb_switched_from_id'] === (int) $original_user->ID ) {
				$from_original = true;
			} elseif ( null === $old_session ) {
				$unverifiable = true;
			} elseif ( bboss_member_switching_is_legacy_session( $old_session ) ) {
				// Created before the update: a chained switch stored the intermediate user there, not
				// the user in the switching cookies, so it can't be told apart from another switch.
				$unverifiable = true;
			} elseif ( ! isset( $old_session['bb_switched_from_id'] ) && ! isset( $old_session['bb_switched_from_session_hash'] ) ) {
				// The default session manager stores the switch data, so a session it holds without
				// that data is a normal session. A custom manager may drop it, so it can't be told apart.
				$unverifiable = ! bboss_member_switching_session_manager_stores_data( $old_user_id );
			}
		}

		if ( $from_original || $unverifiable ) {
			// Chained switch: the switching cookies keep pointing at the original user. The
			// intermediate session is ended only when it was created by switching from the original
			// user, so it does not outlive the switch. A session that can't be checked is kept.
			$switched_from_id    = (int) $original_user->ID;
			$switched_from_token = $cookie_parts['token'];
			$intermediate_token  = $from_original ? $old_token : '';
			$switch_expiration   = ! empty( $cookie_parts['expiration'] ) ? (int) $cookie_parts['expiration'] : time() + 172800;
		} else {
			if ( ! empty( $auth_cookie ) ) {
				// Switching cookies left over from a switch that has ended, or a current session
				// that was not created by switching from the cookies' user: start a new list.
				unset( $_COOKIE[ BBOSS_MEMBER_SWITCHING_COOKIE ], $_COOKIE[ BBOSS_MEMBER_SWITCHING_SECURE_COOKIE ] );
			}

			// The switching cookies last 48 hours.
			$switch_expiration = time() + 172800;

			bboss_member_switching_set_olduser_cookie( $old_user_id, false, $old_token, $switch_expiration );

			$switched_from_id    = (int) $old_user_id;
			$switched_from_token = $old_token;
		}

		$switched_from_hash = bboss_member_switching_hash_token( $switched_from_token );

		/**
		 * Attaches the original user ID and a keyed hash of their session token to the new session.
		 * No hash is stored when the original user has no session token.
		 *
		 * @param array $session Array of extra data.
		 *
		 * @return array Array of extra data.
		 */
		$session_filter = static function ( $session ) use ( $switched_from_id, $switched_from_hash ) {
			$session = (array) $session;

			$session['bb_switched_from_id'] = $switched_from_id;

			if ( '' !== $switched_from_hash ) {
				$session['bb_switched_from_session_hash'] = $switched_from_hash;
			}

			return $session;
		};

		/**
		 * Keeps the switched session from outliving the switching cookies, so a browser is never left
		 * logged in as the member without a way to switch back. A "remember me" session would
		 * otherwise last 14 days while the cookies last 48 hours.
		 *
		 * @param int $length Session length in seconds.
		 *
		 * @return int Session length in seconds, at most until the switching cookies expire.
		 */
		$expiration_filter = static function ( $length ) use ( $switch_expiration ) {
			return min( (int) $length, max( 0, $switch_expiration - time() ) );
		};

		add_filter( 'attach_session_information', $session_filter, 99 );
		add_filter( 'auth_cookie_expiration', $expiration_filter, PHP_INT_MAX );
	} else {
		// Switching back, either after being switched off or after being switched to another user.
		$new_token = isset( $cookie_parts['token'] ) ? $cookie_parts['token'] : '';
		bboss_member_switching_clear_olduser_cookie( false );
	}

	wp_clear_auth_cookie();
	wp_set_auth_cookie( $user_id, $remember, '', $new_token );

	if ( $session_filter ) {
		remove_filter( 'attach_session_information', $session_filter, 99 );
		remove_filter( 'auth_cookie_expiration', $expiration_filter, PHP_INT_MAX );
	}

	wp_set_current_user( $user_id );

	if ( $intermediate_token && $old_user_id ) {
		// Chained switch: end the intermediate user's switched session.
		WP_Session_Tokens::get_instance( $old_user_id )->destroy( $intermediate_token );
	}

	if ( $old_token && $old_user_id && ! $set_old_user ) {
		// When switching back, destroy the session for the old user.
		$manager = WP_Session_Tokens::get_instance( $old_user_id );
		$manager->destroy( $old_token );
	}

	return $user;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switch_to' ) && ! function_exists( 'bp_member_switch_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switch_to()}.
	 *
	 * @deprecated Use bboss_member_switch_to() instead.
	 */
	function bp_member_switch_to( $user_id, $remember = false, $set_old_user = true ) {
		return bboss_member_switch_to( $user_id, $remember, $set_old_user );
	}
}
// @bbwt-com-end compat-layer


/**
 * Hashes a session token before it is stored in another user's session data.
 *
 * The hash is keyed with the `auth` salt, so it differs from the `sha256` verifier WordPress
 * uses as the session key. It can't be used as a cookie value or to look up the original
 * user's session.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $token Session token.
 *
 * @return string Keyed hash, or an empty string for an empty token.
 */
function bboss_member_switching_hash_token( $token ) {
	$token = is_string( $token ) ? $token : '';

	if ( '' === $token ) {
		return '';
	}

	return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_hash_token' ) && ! function_exists( 'bb_member_switching_hash_token' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_hash_token()}.
	 *
	 * @deprecated Use bboss_member_switching_hash_token() instead.
	 */
	function bb_member_switching_hash_token( $token ) {
		return bboss_member_switching_hash_token( $token );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the data stored with the current user's session.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return array|null Session data, or null when there is no current session or the session
 *                    token manager does not return an array.
 */
function bboss_member_switching_get_current_session() {
	$user_id = get_current_user_id();
	$token   = wp_get_session_token();

	if ( ! $user_id || '' === $token ) {
		return null;
	}

	$session = WP_Session_Tokens::get_instance( $user_id )->get( $token );

	return is_array( $session ) ? $session : null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_get_current_session' ) && ! function_exists( 'bb_member_switching_get_current_session' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_get_current_session()}.
	 *
	 * @deprecated Use bboss_member_switching_get_current_session() instead.
	 */
	function bb_member_switching_get_current_session() {
		return bboss_member_switching_get_current_session();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the session token manager for a user stores the extra session data member switching adds.
 *
 * The default manager (`WP_User_Meta_Session_Tokens`) stores everything `attach_session_information`
 * returns. A custom `session_token_manager` may drop it, so a session without switch data can't be
 * told apart from a switched one there.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int $user_id User ID.
 *
 * @return bool
 */
function bboss_member_switching_session_manager_stores_data( $user_id ) {
	return 'WP_User_Meta_Session_Tokens' === get_class( WP_Session_Tokens::get_instance( $user_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_session_manager_stores_data' ) && ! function_exists( 'bb_member_switching_session_manager_stores_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_session_manager_stores_data()}.
	 *
	 * @deprecated Use bboss_member_switching_session_manager_stores_data() instead.
	 */
	function bb_member_switching_session_manager_stores_data( $user_id ) {
		return bboss_member_switching_session_manager_stores_data( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the standalone User Switching plugin is active.
 *
 * That plugin stores `switched_from_id` and the plain `switched_from_session` token in the sessions it
 * creates, the same keys member switching stored before the update. While it is active those values
 * may be its own, so they are left as they are.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_member_switching_user_switching_plugin_active() {
	/**
	 * Filters whether the standalone User Switching plugin is active.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param bool $active Whether the User Switching plugin is active.
	 */
	return (bool) apply_filters( 'bb_member_switching_user_switching_plugin_active', class_exists( 'user_switching' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_user_switching_plugin_active' ) && ! function_exists( 'bb_member_switching_user_switching_plugin_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_user_switching_plugin_active()}.
	 *
	 * @deprecated Use bboss_member_switching_user_switching_plugin_active() instead.
	 */
	function bb_member_switching_user_switching_plugin_active() {
		return bboss_member_switching_user_switching_plugin_active();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the member switching data stored with a session.
 *
 * Reads the keys member switching stores now (`bb_switched_from_id`, `bb_switched_from_session_hash`,
 * `bb_switched_from_legacy`) and, when they are absent, the keys it stored before the update
 * (`switched_from_id` and the plain `switched_from_session` token). The User Switching plugin uses
 * those older keys too; such a session is read as one created before the update, which can't be
 * checked, so it never gains anything here.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param mixed $session Session data.
 *
 * @return array|null Array with `id`, `hash`, `plain` and `legacy`, or null when the session holds no
 *                    switch data.
 */
function bboss_member_switching_get_session_switch_data( $session ) {
	if ( ! is_array( $session ) ) {
		return null;
	}

	if ( isset( $session['bb_switched_from_id'] ) || isset( $session['bb_switched_from_session_hash'] ) ) {
		return array(
			'id'     => isset( $session['bb_switched_from_id'] ) ? $session['bb_switched_from_id'] : null,
			'hash'   => isset( $session['bb_switched_from_session_hash'] ) ? $session['bb_switched_from_session_hash'] : '',
			'plain'  => '',
			'legacy' => ! empty( $session['bb_switched_from_legacy'] ),
		);
	}

	if ( isset( $session['switched_from_id'] ) || isset( $session['switched_from_session'] ) ) {
		return array(
			'id'     => isset( $session['switched_from_id'] ) ? $session['switched_from_id'] : null,
			'hash'   => '',
			'plain'  => isset( $session['switched_from_session'] ) ? $session['switched_from_session'] : '',
			'legacy' => true,
		);
	}

	return null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_get_session_switch_data' ) && ! function_exists( 'bb_member_switching_get_session_switch_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_get_session_switch_data()}.
	 *
	 * @deprecated Use bboss_member_switching_get_session_switch_data() instead.
	 */
	function bb_member_switching_get_session_switch_data( $session ) {
		return bboss_member_switching_get_session_switch_data( $session );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a session was created by member switching before the original session token was hashed.
 *
 * Such a session holds the plain token in `switched_from_session`, or was rewritten from it and is
 * marked with `bb_switched_from_legacy`. On a chained switch the code before the update stored the
 * intermediate user in `switched_from_id`, not the user in the switching cookies.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param array $session Session data.
 *
 * @return bool
 */
function bboss_member_switching_is_legacy_session( $session ) {
	$data = bboss_member_switching_get_session_switch_data( $session );

	return null !== $data && $data['legacy'];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_is_legacy_session' ) && ! function_exists( 'bb_member_switching_is_legacy_session' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_is_legacy_session()}.
	 *
	 * @deprecated Use bboss_member_switching_is_legacy_session() instead.
	 */
	function bb_member_switching_is_legacy_session( $session ) {
		return bboss_member_switching_is_legacy_session( $session );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replaces the plain session tokens stored by member switching before the update with the keyed hash.
 *
 * Before the update, switching to a member stored `switched_from_id` and the original user's plain
 * session token as `switched_from_session` in the member's session data. Each such session is moved to
 * the keys member switching stores now: `bb_switched_from_id`, `bb_switched_from_session_hash` (only for
 * a non-empty token) and `bb_switched_from_legacy`. The old keys are removed. Sessions without the key
 * are returned unchanged.
 *
 * The standalone User Switching plugin stores the same two keys in the sessions it creates, and the
 * values can't be told apart, so nothing is changed while that plugin is active.
 *
 * Used by the upgrade batch and on every write of the `session_tokens` user meta, so values written
 * after the batch has passed (a stale read written back, or a server still on the old code) are
 * replaced on the next write too.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param mixed $sessions Sessions, as stored in the `session_tokens` user meta.
 *
 * @return mixed The sessions without plain tokens, or the value unchanged when it is not an array.
 */
function bboss_member_switching_hash_legacy_sessions( $sessions ) {
	if ( ! is_array( $sessions ) || bboss_member_switching_user_switching_plugin_active() ) {
		return $sessions;
	}

	foreach ( $sessions as $verifier => $session ) {
		if ( ! is_array( $session ) || ! array_key_exists( 'switched_from_session', $session ) ) {
			continue;
		}

		$plain = $session['switched_from_session'];

		if ( ! isset( $session['bb_switched_from_id'] ) && isset( $session['switched_from_id'] ) ) {
			$session['bb_switched_from_id'] = $session['switched_from_id'];
		}

		if ( ! isset( $session['bb_switched_from_session_hash'] ) && is_string( $plain ) && '' !== $plain ) {
			$session['bb_switched_from_session_hash'] = bboss_member_switching_hash_token( $plain );
		}

		unset( $session['switched_from_session'], $session['switched_from_id'] );

		$session['bb_switched_from_legacy'] = true;
		$sessions[ $verifier ]              = $session;
	}

	return $sessions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_hash_legacy_sessions' ) && ! function_exists( 'bb_member_switching_hash_legacy_sessions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_hash_legacy_sessions()}.
	 *
	 * @deprecated Use bboss_member_switching_hash_legacy_sessions() instead.
	 */
	function bb_member_switching_hash_legacy_sessions( $sessions ) {
		return bboss_member_switching_hash_legacy_sessions( $sessions );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks that the current switched session was created from the original user's session.
 *
 * Used only when switching back. Whether the original session still exists and has not
 * expired is checked before this, by `wp_validate_auth_cookie()` on the switching cookies.
 * The session must name the original user in `bb_switched_from_id`, and its stored hash must
 * match the original session token. A session written before this check existed holds
 * `switched_from_id` and the plain token in `switched_from_session`; it is accepted once, because
 * switching back destroys it. A session with no stored token (the original user had no session
 * token when switching) can't be checked and is accepted. When nobody is logged in, or the current
 * user has no session token (for example the switched session was destroyed elsewhere, so the
 * browser is logged out but still holds the switching cookies), no session is being left:
 * switch back is decided by the switching cookies alone, as it was before this check existed.
 * A logged-in session that carries no switch data at all is accepted only with a custom
 * `session_token_manager` that does not store extra data; the default session manager always
 * stores it, so there it is refused.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int    $original_user_id ID of the user to switch back to.
 * @param string $original_token   Session token of that user, from the switching auth cookie.
 *
 * @return bool True when the session matches or can't be checked, false when it doesn't match.
 */
function bboss_member_switching_verify_switched_session( $original_user_id, $original_token ) {
	if ( ! get_current_user_id() || '' === wp_get_session_token() ) {
		// No session to check: the switching cookies, already validated, decide.
		return true;
	}

	$session = bboss_member_switching_get_current_session();
	$data    = bboss_member_switching_get_session_switch_data( $session );

	if ( null === $data ) {
		// No switch data: fail closed unless a custom session manager may have dropped it.
		return ! bboss_member_switching_session_manager_stores_data( get_current_user_id() );
	}

	if ( null === $data['id'] || (int) $data['id'] !== (int) $original_user_id ) {
		return false;
	}

	$stored_hash  = $data['hash'];
	$stored_plain = $data['plain'];

	if ( ! is_string( $stored_hash ) || ! is_string( $stored_plain ) ) {
		return false;
	}

	if ( '' === $stored_hash && '' === $stored_plain ) {
		// The original user had no session token when switching, so there is nothing to compare.
		return true;
	}

	$original_token = is_string( $original_token ) ? $original_token : '';

	if ( '' === $original_token ) {
		return false;
	}

	if ( '' !== $stored_hash ) {
		return hash_equals( $stored_hash, bboss_member_switching_hash_token( $original_token ) );
	}

	return hash_equals( $stored_plain, $original_token );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_verify_switched_session' ) && ! function_exists( 'bb_member_switching_verify_switched_session' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_verify_switched_session()}.
	 *
	 * @deprecated Use bboss_member_switching_verify_switched_session() instead.
	 */
	function bb_member_switching_verify_switched_session( $original_user_id, $original_token ) {
		return bboss_member_switching_verify_switched_session( $original_user_id, $original_token );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current session is a switched session whose original user can no longer switch back.
 *
 * True when the old-user switching cookie names another user, that cookie no longer
 * validates (the original session was destroyed or has expired, or the user was deleted),
 * and the current session was created by member switching.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_member_switching_is_orphaned_switch() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	$cookie = bboss_member_switching_get_olduser_cookie();

	if ( empty( $cookie ) || ! is_string( $cookie ) || BBoss_Core_Members_Switching::get_old_user() ) {
		return false;
	}

	$parts = wp_parse_auth_cookie( $cookie, 'logged_in' );

	if ( empty( $parts['username'] ) || wp_get_current_user()->user_login === $parts['username'] ) {
		return false;
	}

	$session = bboss_member_switching_get_current_session();

	return null !== bboss_member_switching_get_session_switch_data( $session );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_is_orphaned_switch' ) && ! function_exists( 'bb_member_switching_is_orphaned_switch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_is_orphaned_switch()}.
	 *
	 * @deprecated Use bboss_member_switching_is_orphaned_switch() instead.
	 */
	function bb_member_switching_is_orphaned_switch() {
		return bboss_member_switching_is_orphaned_switch();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ends the current switched session and clears the switching cookies.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_member_switching_end_switch() {
	bboss_member_switching_clear_olduser_cookie( true );
	wp_logout();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_end_switch' ) && ! function_exists( 'bb_member_switching_end_switch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_end_switch()}.
	 *
	 * @deprecated Use bboss_member_switching_end_switch() instead.
	 */
	function bb_member_switching_end_switch() {
		return bboss_member_switching_end_switch();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the login URL used after a switched session has been ended.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string
 */
function bboss_member_switching_ended_login_url() {
	return add_query_arg( 'bb_switch_ended', '1', wp_login_url() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_ended_login_url' ) && ! function_exists( 'bb_member_switching_ended_login_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_ended_login_url()}.
	 *
	 * @deprecated Use bboss_member_switching_ended_login_url() instead.
	 */
	function bb_member_switching_ended_login_url() {
		return bboss_member_switching_ended_login_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Logs out a switched session whose original user can no longer switch back, and asks to log in.
 *
 * Runs only on page requests: AJAX, REST, cron and XML-RPC requests are left alone.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_member_switching_maybe_end_orphaned_switch() {
	if (
		wp_doing_ajax() ||
		wp_doing_cron() ||
		( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
		( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ||
		( defined( 'WP_CLI' ) && WP_CLI )
	) {
		return;
	}

	if ( ! bboss_member_switching_is_orphaned_switch() ) {
		return;
	}

	bboss_member_switching_end_switch();

	wp_safe_redirect( bboss_member_switching_ended_login_url() );
	exit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_maybe_end_orphaned_switch' ) && ! function_exists( 'bb_member_switching_maybe_end_orphaned_switch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_maybe_end_orphaned_switch()}.
	 *
	 * @deprecated Use bboss_member_switching_maybe_end_orphaned_switch() instead.
	 */
	function bb_member_switching_maybe_end_orphaned_switch() {
		return bboss_member_switching_maybe_end_orphaned_switch();
	}
}
// @bbwt-com-end compat-layer


/**
 * Ends the sessions left behind by member switching when a user logs in or out.
 *
 * When the switching cookies are present, this destroys the original user's session held only
 * by those cookies and, on login, the switched session of the request's previous logged-in
 * cookie. `bboss_member_switching_clear_olduser_cookie()` stays hooked to clear the cookies.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_member_switching_end_sessions_on_auth_change() {
	$auth_cookie = bboss_member_switching_get_auth_cookie();

	if ( empty( $auth_cookie ) ) {
		return;
	}

	// The original user's session, held only by the switching auth cookie.
	$scheme           = BBoss_Core_Members_Switching::secure_auth_cookie() ? 'secure_auth' : 'auth';
	$original_cookie  = end( $auth_cookie );
	$original_user_id = is_string( $original_cookie ) ? wp_validate_auth_cookie( $original_cookie, $scheme ) : false;

	if ( $original_user_id ) {
		$parts = wp_parse_auth_cookie( $original_cookie, $scheme );

		if ( ! empty( $parts['token'] ) ) {
			WP_Session_Tokens::get_instance( $original_user_id )->destroy( $parts['token'] );
		}
	}

	// The switched session of the request's logged-in cookie (already destroyed by core on logout).
	if ( empty( $_COOKIE[ LOGGED_IN_COOKIE ] ) || ! is_string( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) {
		return;
	}

	$parts = wp_parse_auth_cookie( sanitize_text_field( wp_unslash( $_COOKIE[ LOGGED_IN_COOKIE ] ) ), 'logged_in' );

	if ( empty( $parts['username'] ) || empty( $parts['token'] ) ) {
		return;
	}

	$switched_user = get_user_by( 'login', $parts['username'] );

	if ( ! $switched_user ) {
		return;
	}

	$manager = WP_Session_Tokens::get_instance( $switched_user->ID );
	$session = $manager->get( $parts['token'] );

	if ( null !== bboss_member_switching_get_session_switch_data( $session ) ) {
		$manager->destroy( $parts['token'] );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_switching_end_sessions_on_auth_change' ) && ! function_exists( 'bb_member_switching_end_sessions_on_auth_change' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_switching_end_sessions_on_auth_change()}.
	 *
	 * @deprecated Use bboss_member_switching_end_sessions_on_auth_change() instead.
	 */
	function bb_member_switching_end_sessions_on_auth_change() {
		return bboss_member_switching_end_sessions_on_auth_change();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns whether or not the current user switched into their account.
 *
 * @since BuddyBoss 1.0.0
 * @return false|WP_User False if the user isn't logged in or they didn't switch in; old user object (which evaluates to
 *                       true) if the user switched into the current user account.
 */
function bboss_current_member_switched() {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	return BBoss_Core_Members_Switching::get_old_user();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_member_switched' ) && ! function_exists( 'bp_current_member_switched' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_member_switched()}.
	 *
	 * @deprecated Use bboss_current_member_switched() instead.
	 */
	function bp_current_member_switched() {
		return bboss_current_member_switched();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add members to Auto Group Membership Approval based on their profile type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id The user ID to add the Auto Group Membership Approval.
 */
function bboss_member_add_auto_join_groups( $user_id, $key, $user ) {

	$user_member_type = bboss_get_member_type( $user_id );

	// Get post id of selected profile type.
	$post_id = bboss_member_type_post_by_type( $user_member_type );

	// Get selected Auto Membership Approval group types.
	$group_types = get_post_meta( $post_id, '_bp_member_type_enabled_group_type_auto_join', true );

	if ( ! empty( $group_types ) && isset( $group_types ) ) {

		foreach ( $group_types as $group_type ) {

			$groups_args = array(
				'object'     => 'groups',
				'per_page'   => 0,
				'group_type' => array( $group_type ),
			);

			if ( bboss_has_groups( $groups_args ) ) :

				while ( bboss_groups() ) :
					bboss_the_group();

					$group_id = bboss_get_group_id();

					// check if already member.
					$membership = new BBoss_Groups_Member( $user_id, $group_id );
					if ( ! isset( $membership->id ) ) {
						// add as member.
						bboss_groups_join_group( $group_id, $user_id );
					}

				endwhile;

			endif;
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_add_auto_join_groups' ) && ! function_exists( 'bp_member_add_auto_join_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_add_auto_join_groups()}.
	 *
	 * @deprecated Use bboss_member_add_auto_join_groups() instead.
	 */
	function bp_member_add_auto_join_groups( $user_id, $key, $user ) {
		return bboss_member_add_auto_join_groups( $user_id, $key, $user );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_core_activated_user', 'bp_member_add_auto_join_groups', 99, 3 );

/**
 * Set default profile type on registration.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param $user_id
 * @param $key
 * @param $user
 */
function bboss_assign_default_member_type_to_activate_user( $user_id, $key, $user ) {
	global $bp, $wpdb;

	// Check whether member type is enabled.
	if ( true === bboss_member_type_enable_disable() ) {

		// Check Member Type Dropdown added on register page.
		$get_parent_id_of_member_types_field  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->base_prefix}bp_xprofile_fields WHERE type = %s AND parent_id = %d ", 'membertypes', 0 ) );
		$get_selected_member_type_on_register = $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$wpdb->base_prefix}bp_xprofile_data WHERE user_id = %s AND field_id = %d ", $user_id, $get_parent_id_of_member_types_field ) );
		if ( ! empty( $get_selected_member_type_on_register ) ) {
			$get_selected_member_type_on_register = trim( $get_selected_member_type_on_register );
		} else {
			$get_selected_member_type_on_register = '';
		}

		/*
		 * Harden the self-submitted Profile Type before it is trusted below.
		 *
		 * The registration form fully controls this value, so a visitor can post
		 * the ID of a Profile Type that is not offered on the registration form
		 * (its "_bp_member_type_enable_profile_field" is off) and have it — and
		 * its mapped WP role — assigned at activation. Ignore it, falling back
		 * to the admin-configured default type, whenever it is not actually
		 * offered at registration.
		 *
		 * The admin-configured default registration type is unaffected. The
		 * send-invite type is NOT admin-only — any member who can send invites
		 * chooses it — so it is gated separately: at each invite input, and
		 * again when applied, by bb_get_invite_allowed_member_type().
		 */
		if (
			'' !== $get_selected_member_type_on_register
			&& ! bboss_is_member_type_allowed_on_registration( $get_selected_member_type_on_register )
		) {
			$get_selected_member_type_on_register = '';
		}

		// return to user if default member type is not set.
		$existing_selected = bboss_member_type_default_on_registration();

		// Check one of them is added.
		if ( '' !== $existing_selected || '' !== $get_selected_member_type_on_register ) {

			$email = bboss_core_get_user_email( $user_id );

			// Check if invites component enabled.
			if ( bboss_is_active( 'invites' ) ) {
				$inviters = array();

				$args = array(
					'post_type'      => bboss_get_invite_post_type(),
					'posts_per_page' => - 1,
					'meta_query'     => array(
						array(
							'key'     => '_bp_invitee_email',
							'value'   => $email,
							'compare' => '=',
						),
					),
				);

				$bp_get_invitee_email = new WP_Query( $args );

				if ( $bp_get_invitee_email->have_posts() ) {

					$member_type = bboss_get_invite_allowed_member_type( $bp_get_invitee_email->posts[0]->ID );
					// Check if user is invited for specific member type.
					if ( isset( $member_type ) && ! empty( $member_type ) ) {

						// Assign the invited member type to user.
						bboss_set_member_type( $user_id, '' );
						bboss_set_member_type( $user_id, $member_type );
						$member_type_id                = bboss_member_type_post_by_type( $member_type );
						$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

						if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
							$bp_user = new WP_User( $user_id );
							foreach ( $bp_user->roles as $role ) {
								// Remove role.
								$bp_user->remove_role( $role );
							}
							// Add role.
							$bp_user->add_role( $selected_member_type_wp_roles[0] );
						}
					} else {

						if ( '' !== $get_selected_member_type_on_register ) {
							// Get selected profile type role.
							$selected_member_type_wp_roles = get_post_meta( $get_selected_member_type_on_register, '_bp_member_type_wp_roles', true );
							$type_name                     = bboss_get_member_type_key( $get_selected_member_type_on_register );

							// Assign the default member type to user.
							bboss_set_member_type( $user_id, '' );
							bboss_set_member_type( $user_id, $type_name );
							if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
								$bp_user = new WP_User( $user_id );
								foreach ( $bp_user->roles as $role ) {
									// Remove role.
									$bp_user->remove_role( $role );
								}
								// Add role.
								$bp_user->add_role( $selected_member_type_wp_roles[0] );
							}
						} else {
							// Assign the default member type to user.
							bboss_set_member_type( $user_id, '' );
							bboss_set_member_type( $user_id, $existing_selected );
							$member_type_id                = bboss_member_type_post_by_type( $existing_selected );
							$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

							if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
								$bp_user = new WP_User( $user_id );
								foreach ( $bp_user->roles as $role ) {
									// Remove role.
									$bp_user->remove_role( $role );
								}
								// Add role.
								$bp_user->add_role( $selected_member_type_wp_roles[0] );
							}
						}
					}
					// If user is not invited by send invites then assign default member type.
				} else {

					if ( '' !== $get_selected_member_type_on_register ) {
						// Get selected profile type role.
						$selected_member_type_wp_roles = get_post_meta( $get_selected_member_type_on_register, '_bp_member_type_wp_roles', true );
						$type_name                     = bboss_get_member_type_key( $get_selected_member_type_on_register );

						// Assign the default member type to user.
						bboss_set_member_type( $user_id, '' );
						bboss_set_member_type( $user_id, $type_name );

						if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
							$bp_user = new WP_User( $user_id );
							foreach ( $bp_user->roles as $role ) {
								// Remove role.
								$bp_user->remove_role( $role );
							}
							// Add role.
							$bp_user->add_role( $selected_member_type_wp_roles[0] );
						}
					} else {
						// Assign the default member type to user.
						bboss_set_member_type( $user_id, '' );
						bboss_set_member_type( $user_id, $existing_selected );
						$member_type_id                = bboss_member_type_post_by_type( $existing_selected );
						$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

						if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
							$bp_user = new WP_User( $user_id );
							foreach ( $bp_user->roles as $role ) {
								// Remove role.
								$bp_user->remove_role( $role );
							}
							// Add role.
							$bp_user->add_role( $selected_member_type_wp_roles[0] );
						}
					}
				}
			} else {

				if ( '' !== $get_selected_member_type_on_register ) {
					// Get selected profile type role.
					$selected_member_type_wp_roles = get_post_meta( $get_selected_member_type_on_register, '_bp_member_type_wp_roles', true );
					$type_name                     = bboss_get_member_type_key( $get_selected_member_type_on_register );

					// Assign the default member type to user.
					bboss_set_member_type( $user_id, '' );
					bboss_set_member_type( $user_id, $type_name );

					if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
						$bp_user = new WP_User( $user_id );
						foreach ( $bp_user->roles as $role ) {
							// Remove role.
							$bp_user->remove_role( $role );
						}
						// Add role.
						$bp_user->add_role( $selected_member_type_wp_roles[0] );
					}
				} else {
					// Assign the default member type to user.
					bboss_set_member_type( $user_id, '' );
					bboss_set_member_type( $user_id, $existing_selected );

					$member_type_id                = bboss_member_type_post_by_type( $existing_selected );
					$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

					if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
						$bp_user = new WP_User( $user_id );
						foreach ( $bp_user->roles as $role ) {
							// Remove role.
							$bp_user->remove_role( $role );
						}
						// Add role.
						$bp_user->add_role( $selected_member_type_wp_roles[0] );
					}
				}
			}
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_assign_default_member_type_to_activate_user' ) && ! function_exists( 'bp_assign_default_member_type_to_activate_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_assign_default_member_type_to_activate_user()}.
	 *
	 * @deprecated Use bboss_assign_default_member_type_to_activate_user() instead.
	 */
	function bp_assign_default_member_type_to_activate_user( $user_id, $key, $user ) {
		return bboss_assign_default_member_type_to_activate_user( $user_id, $key, $user );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_core_activated_user', 'bp_assign_default_member_type_to_activate_user', 10, 3 );

/**
 * Set default profile type on registration.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $user_id User Id.
 */
function bboss_assign_default_member_type_to_activate_user_on_admin( $user_id ) {
	global $bp;

	// Check whether member type is enabled.
	if ( true === bboss_member_type_enable_disable() ) {

		// return to user if default member type is not set.
		$existing_selected = bboss_member_type_default_on_registration();
		if ( '' === $existing_selected ) {
			return;
		}

		$email = bboss_core_get_user_email( $user_id );

		// Check if invites component enabled.
		if ( bboss_is_active( 'invites' ) ) {
			$inviters = array();

			$args = array(
				'post_type'      => bboss_get_invite_post_type(),
				'posts_per_page' => - 1,
				'meta_query'     => array(
					array(
						'key'     => '_bp_invitee_email',
						'value'   => $email,
						'compare' => '=',
					),
				),
			);

			$bp_get_invitee_email = new WP_Query( $args );

			if ( $bp_get_invitee_email->have_posts() ) {

				$member_type = bboss_get_invite_allowed_member_type( $bp_get_invitee_email->posts[0]->ID );
				// Check if user is invited for specific member type.
				if ( isset( $member_type ) && ! empty( $member_type ) ) {
					// Assign the invited member type to user.
					bboss_set_member_type( $user_id, '' );
					bboss_set_member_type( $user_id, $member_type );

					$member_type_id                = bboss_member_type_post_by_type( $member_type );
					$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

					if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
						$bp_user = new WP_User( $user_id );
						foreach ( $bp_user->roles as $role ) {
							// Remove role.
							$bp_user->remove_role( $role );
						}
						// Add role.
						$bp_user->add_role( $selected_member_type_wp_roles[0] );
					}
				} else {
					/**
					 * Assign the default member type to user on Admin.
					 *
					 * @since BuddyBoss 2.3.2
					 *
					 * @param int $user_id ID of user.
					 * @param string $member_type Default selected member type.
					 */
					do_action( 'bb_assign_default_member_type_to_activate_user_on_admin', $user_id, $existing_selected );
				}
				// If user is not invited by send invites then assign default member type.
			} else {
				/**
				 * Assign the default member type to user on Admin.
				 *
				 * @since BuddyBoss 2.3.2
				 *
				 * @param int $user_id ID of user.
				 * @param string $member_type Default selected member type.
				 */
				do_action( 'bb_assign_default_member_type_to_activate_user_on_admin', $user_id, $existing_selected );
			}
		} else {
			/**
			 * Assign the default member type to user on Admin.
			 *
			 * @since BuddyBoss 2.3.2
			 *
			 * @param int $user_id ID of user.
			 * @param string $member_type Default selected member type.
			 */
			do_action( 'bb_assign_default_member_type_to_activate_user_on_admin', $user_id, $existing_selected );
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_assign_default_member_type_to_activate_user_on_admin' ) && ! function_exists( 'bp_assign_default_member_type_to_activate_user_on_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_assign_default_member_type_to_activate_user_on_admin()}.
	 *
	 * @deprecated Use bboss_assign_default_member_type_to_activate_user_on_admin() instead.
	 */
	function bp_assign_default_member_type_to_activate_user_on_admin( $user_id ) {
		return bboss_assign_default_member_type_to_activate_user_on_admin( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'user_register', 'bp_assign_default_member_type_to_activate_user_on_admin', 10, 1 );

/**
 * Show/Hide Email Invites tab in user profile navigation if member type enabled and restrict member type via
 * BuddyBoss > Settings > Invites > Allowed Profile Type.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool
 */
function bboss_allow_user_to_send_invites() {

	// if user not logged in and component not active then return false.
	if ( ! bboss_is_active( 'invites' ) || ! is_user_logged_in() ) {
		return false;
	}

	// Get all active member type.
	$member_types = bboss_get_active_member_types();
	if ( ! empty( $member_types ) ) {
		$allowed_member_type    = array();
		$disallowed_member_type = array();
		foreach ( $member_types as $member_type_id ) {
			$type_name = bboss_get_member_type_key( $member_type_id );
			$set_value = bboss_enable_send_invite_member_type( 'bp-enable-send-invite-member-type-' . $type_name );
			if ( true === $set_value ) {
				$allowed_member_type[] = $type_name;
			} else {
				$disallowed_member_type[] = $type_name;
			}
		}

		if ( empty( $allowed_member_type ) ) {
			return true;
		}

		// Get the member type of current logged in user.
		$member_type = bboss_get_member_type( bboss_loggedin_user_id() );
		if ( ( is_admin() || is_network_admin() ) && current_user_can( 'manage_options' ) ) {
			return true;
		} elseif ( false === $member_type && ! current_user_can( 'manage_options' ) ) {
			return false;
		} elseif ( false === $member_type && current_user_can( 'manage_options' ) ) {
			return true;
		} elseif ( empty( $allowed_member_type ) || count( $allowed_member_type ) === count( $member_types ) ) {
			return true;
		} elseif ( in_array( $member_type, $disallowed_member_type, true ) ) {
			return false;
		} elseif ( in_array( $member_type, $allowed_member_type, true ) ) {
			return true;
		}
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_allow_user_to_send_invites' ) && ! function_exists( 'bp_allow_user_to_send_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_allow_user_to_send_invites()}.
	 *
	 * @deprecated Use bboss_allow_user_to_send_invites() instead.
	 */
	function bp_allow_user_to_send_invites() {
		return bboss_allow_user_to_send_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Disable the WP Editor buttons not allowed in invites content.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param  array $buttons  The WP Editor buttons list.
 * @return array           The filtered WP Editor buttons list.
 */
function bboss_nouveau_btn_invites_mce_buttons( $buttons = array() ) {
	$buttons = array(
		'bold',
		'italic',
		'bullist',
		'numlist',
		'blockquote',
		'link',
	);

	// Provide extensibility.
	return apply_filters( 'bp_nouveau_btn_invites_mce_buttons', $buttons );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_btn_invites_mce_buttons' ) && ! function_exists( 'bp_nouveau_btn_invites_mce_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_btn_invites_mce_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_btn_invites_mce_buttons() instead.
	 */
	function bp_nouveau_btn_invites_mce_buttons( $buttons = array() ) {
		return bboss_nouveau_btn_invites_mce_buttons( $buttons );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the member type xprofile field id.
 *
 * @return string|null
 */
function bboss_get_xprofile_member_type_field_id() {
	global $wpdb;

	static $get_parent_id_of_member_types_field = false;

	if ( false === $get_parent_id_of_member_types_field ) {
		$table                               = bboss_core_get_table_prefix() . 'bp_xprofile_fields';
		$get_parent_id_of_member_types_field = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE type = %s AND parent_id = %d ", 'membertypes', 0 ) );
	}

	return (int) $get_parent_id_of_member_types_field;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_xprofile_member_type_field_id' ) && ! function_exists( 'bp_get_xprofile_member_type_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_xprofile_member_type_field_id()}.
	 *
	 * @deprecated Use bboss_get_xprofile_member_type_field_id() instead.
	 */
	function bp_get_xprofile_member_type_field_id() {
		return bboss_get_xprofile_member_type_field_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the gender type xprofile field id.
 *
 * @return string|null
 */
function bboss_get_xprofile_gender_type_field_id() {
	static $get_parent_id_of_gender_types_field = false;

	if ( false === $get_parent_id_of_gender_types_field ) {
		global $wpdb;
		$table                               = bboss_core_get_table_prefix() . 'bp_xprofile_fields';
		$get_parent_id_of_gender_types_field = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE type = %s AND parent_id = %d ", 'gender', 0 ) );
	}

	return (int) $get_parent_id_of_gender_types_field;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_xprofile_gender_type_field_id' ) && ! function_exists( 'bp_get_xprofile_gender_type_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_xprofile_gender_type_field_id()}.
	 *
	 * @deprecated Use bboss_get_xprofile_gender_type_field_id() instead.
	 */
	function bp_get_xprofile_gender_type_field_id() {
		return bboss_get_xprofile_gender_type_field_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sync the BP data based on the WP data via infusion soft API.
 *
 * @param $user_id
 *
 * @since BuddyBoss 1.1.5
 */
function bboss_infusion_soft_sync_bp_data( $user_id ) {

	if ( function_exists( 'iMember360' ) ) {

		$first_name_id = (int) get_option( 'bp-xprofile-firstname-field-id' );
		$nickname_id   = (int) get_option( 'bp-xprofile-nickname-field-id' );
		$last_name_id  = (int) get_option( 'bp-xprofile-lastname-field-id' );

		$xprofile_nick_name  = bboss_xprofile_get_field_data( $nickname_id, $user_id );
		$xprofile_first_name = bboss_xprofile_get_field_data( $first_name_id, $user_id );
		$xprofile_last_name  = bboss_xprofile_get_field_data( $last_name_id, $user_id );

		if ( '' === $xprofile_first_name ) {
			$result_first_name = get_user_meta( $user_id, 'first_name', true );
			if ( empty( $result_first_name ) ) {
				$result_first_name = get_user_meta( $user_id, 'nickname', true );
			}
			bboss_xprofile_set_field_data( $first_name_id, $user_id, $result_first_name );
		}

		if ( '' === trim( $xprofile_nick_name ) ) {
			$user = get_userdata( $user_id );
			// make sure nickname is valid.
			$nickname = get_user_meta( $user_id, 'nickname', true );
			$nickname = sanitize_title( $nickname );
			$invalid  = bboss_xprofile_validate_nickname_value( '', $nickname_id, $nickname, $user_id );

			// or use the user_nicename.
			if ( ! $nickname || $invalid ) {
				$nickname = $user->user_nicename;
			}
			bboss_xprofile_set_field_data( $nickname_id, $user_id, $nickname );
		}

		if ( '' === $xprofile_last_name ) {
			$result_last_name = get_user_meta( $user_id, 'last_name', true );
			bboss_xprofile_set_field_data( $last_name_id, $user_id, $result_last_name );
		}
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_infusion_soft_sync_bp_data' ) && ! function_exists( 'bp_infusion_soft_sync_bp_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_infusion_soft_sync_bp_data()}.
	 *
	 * @deprecated Use bboss_infusion_soft_sync_bp_data() instead.
	 */
	function bp_infusion_soft_sync_bp_data( $user_id ) {
		return bboss_infusion_soft_sync_bp_data( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'user_register', 'bp_infusion_soft_sync_bp_data', 10, 1 );

/**
 * Function to add the content on top of members listing.
 *
 * @since BuddyBoss 1.2.5
 */
function bboss_members_directory_page_content() {

	$page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $page_ids['members'] ) ) {
		$members_page_content = get_post_field( 'post_content', $page_ids['members'] );
		echo apply_filters( 'the_content', $members_page_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content run through the_content (kses on save); wp_kses_post() strips oEmbed <iframe>s and block <svg>s.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_directory_page_content' ) && ! function_exists( 'bp_members_directory_page_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_directory_page_content()}.
	 *
	 * @deprecated Use bboss_members_directory_page_content() instead.
	 */
	function bp_members_directory_page_content() {
		return bboss_members_directory_page_content();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_before_directory_members_page', 'bp_members_directory_page_content' );

/**
 * Function to add the content on activate page.
 *
 * @since BuddyBoss 1.2.5
 */
function bboss_activate_page_content() {

	$page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $page_ids['activate'] ) ) {
		$activate_page_content = get_post_field( 'post_content', $page_ids['activate'] );
		echo apply_filters( 'the_content', $activate_page_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content run through the_content (kses on save); wp_kses_post() strips oEmbed <iframe>s and block <svg>s.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activate_page_content' ) && ! function_exists( 'bp_activate_page_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activate_page_content()}.
	 *
	 * @deprecated Use bboss_activate_page_content() instead.
	 */
	function bp_activate_page_content() {
		return bboss_activate_page_content();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_before_activation_page', 'bp_activate_page_content' );

/**
 * Function to add the content on register page
 *
 * @since BuddyBoss 1.2.5
 */
function bboss_register_page_content() {

	$page_ids = bboss_core_get_directory_page_ids();

	if ( ! empty( $page_ids['register'] ) ) {
		$register_page_content = get_post_field( 'post_content', $page_ids['register'] );
		echo apply_filters( 'the_content', $register_page_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- page content run through the_content (kses on save); wp_kses_post() strips oEmbed <iframe>s and block <svg>s.
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_page_content' ) && ! function_exists( 'bp_register_page_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_page_content()}.
	 *
	 * @deprecated Use bboss_register_page_content() instead.
	 */
	function bp_register_page_content() {
		return bboss_register_page_content();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_before_register_page', 'bp_register_page_content' );

/**
 * Return the link to report Member
 *
 * @since BuddyBoss 1.5.6
 *
 * @param array $args Arguments.
 *
 * @return string|false Link for a report a Member.
 */
function bboss_member_get_report_link( $args = array() ) {

	// Restricted Report link for admin user.
	$displayed_user_roles = bboss_get_member_roles( bboss_displayed_user_id() );
	if ( in_array( 'administrator', $displayed_user_roles, true ) ) {
		return false;
	}

	$args = bboss_parse_args(
		$args,
		array(
			'id'                => isset( $args['report_user'] ) ? 'member_report' : 'member_block',
			'component'         => 'moderation',
			'position'          => 50,
			'must_be_logged_in' => true,
			'button_attr'       => array(
				'data-bp-content-id'   => bboss_displayed_user_id(),
				'data-bp-content-type' => isset( $args['report_user'] ) ? BBoss_Moderation_Members::$moderation_type_report : BBoss_Moderation_Members::$moderation_type,
			),
		)
	);

	/**
	 * Filter to update Member report link
	 *
	 * @since BuddyBoss 1.5.6
	 */
	return apply_filters( 'bp_member_get_report_link', bboss_moderation_get_report_button( $args, false ), $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_get_report_link' ) && ! function_exists( 'bp_member_get_report_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_get_report_link()}.
	 *
	 * @deprecated Use bboss_member_get_report_link() instead.
	 */
	function bp_member_get_report_link( $args = array() ) {
		return bboss_member_get_report_link( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get member roles.
 *
 * @param int $user_id User ID.
 *
 * @return array|false List of user roles or false otherwise.
 */
function bboss_get_member_roles( $user_id = 0 ) {

	// Default return value.
	$roles = array();

	// Bail if cannot query the user.
	if ( ! class_exists( 'WP_User' ) || empty( $user_id ) ) {
		return $roles;
	}

	// User ID.
	$user = new WP_User( $user_id );
	if ( isset( $user->roles ) ) {
		$roles = (array) $user->roles;
	}

	// Super admin.
	if ( is_multisite() && is_super_admin( $user_id ) ) {
		$roles[] = 'super_admin';
	}

	return $roles;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_roles' ) && ! function_exists( 'bb_get_member_roles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_roles()}.
	 *
	 * @deprecated Use bboss_get_member_roles() instead.
	 */
	function bb_get_member_roles( $user_id = 0 ) {
		return bboss_get_member_roles( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to get the hidden profile type.
 *
 * @since BuddyBoss 1.7.9
 *
 * @return array|false
 */
function bboss_get_hidden_member_types() {
	$args = array(
		'posts_per_page' => - 1,
		'post_type'      => bboss_get_member_type_post_type(),
		'meta_query'     => array(
			array(
				'key'     => '_bp_member_type_enable_search_remove',
				'value'   => 1,
				'compare' => '=',
			),
		),
		'nopaging'       => true,
	);

	$cache_key            = 'bp_get_hidden_member_types_cache';
	$hidden_profile_types = wp_cache_get( $cache_key, 'bp_member_type' );
	if ( false === $hidden_profile_types ) {
		$hidden_profile_types = new WP_Query( $args );
		wp_cache_set( $cache_key, $hidden_profile_types, 'bp_member_type' );
	}

	/**
	 * Filters hidden profile types.
	 *
	 * @since BuddyBoss 1.7.9
	 *
	 * @param array $post_name Hidden profile type names.
	 */
	return apply_filters( 'bp_get_hidden_member_types', isset( $hidden_profile_types->posts ) ? wp_list_pluck( $hidden_profile_types->posts, 'post_name' ) : false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_hidden_member_types' ) && ! function_exists( 'bp_get_hidden_member_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_hidden_member_types()}.
	 *
	 * @deprecated Use bboss_get_hidden_member_types() instead.
	 */
	function bp_get_hidden_member_types() {
		return bboss_get_hidden_member_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Current user online activity time.
 *
 * @since BuddyPress 1.7.0
 *
 * @param int      $user_id User id.
 * @param bool|int $expiry  Given time or whether to check degault timeframe.
 *
 * @return string
 */
function bboss_is_online_user( $user_id, $expiry = false ) {

	if ( ! function_exists( 'bboss_get_user_last_activity' ) ) {
		return;
	}

	$last_activity = strtotime( bboss_get_user_last_activity( $user_id ) );

	if ( empty( $last_activity ) ) {
		return false;
	}

	if ( is_int( $expiry ) && ! empty( $expiry ) ) {
		$timeframe = $expiry;
	} else {
		$timeframe = bboss_presence_interval() + bboss_presence_time_span();
	}

	$online_time = apply_filters( 'bb_default_online_presence_time', $timeframe );

	return apply_filters( 'bb_is_online_user', ( time() - $last_activity <= $online_time ), $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_online_user' ) && ! function_exists( 'bb_is_online_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_online_user()}.
	 *
	 * @deprecated Use bboss_is_online_user() instead.
	 */
	function bb_is_online_user( $user_id, $expiry = false ) {
		return bboss_is_online_user( $user_id, $expiry );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Get profile cover image width.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $default Optional. Fallback value if not found in the database.
 *                             Default: 'default'.
 *
 * @return string Return profile cover image width.
 */
function bboss_get_profile_cover_image_width( $default = 'default' ) {
	$width = $default;
	// @bbwt-com-start pro-gates
	$width = bboss_get_option( 'bb-pro-cover-profile-width', $default );
	// @bbwt-com-end pro-gates

	return $width;
	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_cover_image_width' ) && ! function_exists( 'bb_get_profile_cover_image_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_cover_image_width()}.
	 *
	 * @deprecated Use bboss_get_profile_cover_image_width() instead.
	 */
	function bb_get_profile_cover_image_width( $default = 'default' ) {
		return bboss_get_profile_cover_image_width( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

// @bbwt-com-start paid-extras
/**
 * Get profile cover image height.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $default Optional. Fallback value if not found in the database.
 *                             Default: 'small'.
 *
 * @return string Return profile cover image height.
 */
function bboss_get_profile_cover_image_height( $default = 'small' ) {
	$height = $default;
	// @bbwt-com-start pro-gates
	$height = bboss_get_option( 'bb-pro-cover-profile-height', $default );
	// @bbwt-com-end pro-gates

	return $height;
	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_cover_image_height' ) && ! function_exists( 'bb_get_profile_cover_image_height' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_cover_image_height()}.
	 *
	 * @deprecated Use bboss_get_profile_cover_image_height() instead.
	 */
	function bb_get_profile_cover_image_height( $default = 'small' ) {
		return bboss_get_profile_cover_image_height( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

// @bbwt-com-start paid-extras
/**
 * Get profile header layout style.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $default Optional. Fallback value if not found in the database.
 *                             Default: 'left'.
 *
 * @return string Return profile header layout style.
 */
function bboss_get_profile_header_layout_style( $default = 'left' ) {
	if ( function_exists( 'bb_platform_pro_profile_headers_style' ) ) {
		return bb_platform_pro_profile_headers_style( $default );
	}

	return $default;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_header_layout_style' ) && ! function_exists( 'bb_get_profile_header_layout_style' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_header_layout_style()}.
	 *
	 * @deprecated Use bboss_get_profile_header_layout_style() instead.
	 */
	function bb_get_profile_header_layout_style( $default = 'left' ) {
		return bboss_get_profile_header_layout_style( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Get profile header layout style.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string $element Profile header element.
 *                        Default: online-status.
 *
 * @return bool True if profile element is enabled otherwise false.
 */
function bboss_enabled_profile_header_layout_element( $element = 'online-status' ) {
	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_profile_header_element_enable' ) ) {
		return bb_platform_pro_profile_header_element_enable( $element );
	}
	// @bbwt-com-end paid-extras

	/**
	 * Filters whether an element of the member profile header is shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool   $enabled Whether the element is shown. Default true.
	 * @param string $element Element name, for example 'online-status'.
	 */
	return (bool) apply_filters( 'bboss_profile_header_element_enabled', true, $element );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enabled_profile_header_layout_element' ) && ! function_exists( 'bb_enabled_profile_header_layout_element' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enabled_profile_header_layout_element()}.
	 *
	 * @deprecated Use bboss_enabled_profile_header_layout_element() instead.
	 */
	function bb_enabled_profile_header_layout_element( $element = 'online-status' ) {
		return bboss_enabled_profile_header_layout_element( $element );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the member directory element is enabled or not.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string $element Member directory element.
 *                        Default: online-status.
 *
 * @return bool True if member directory element is enabled otherwise false.
 */
function bboss_enabled_member_directory_element( $element = 'online-status' ) {
	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_enable_member_directory_element' ) ) {
		return bb_platform_pro_enable_member_directory_element( $element );
	}
	// @bbwt-com-end paid-extras

	/**
	 * Filters whether an element of the member directory card is shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool   $enabled Whether the element is shown. Default true.
	 * @param string $element Element name, for example 'online-status'.
	 */
	return (bool) apply_filters( 'bboss_member_directory_element_enabled', true, $element );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enabled_member_directory_element' ) && ! function_exists( 'bb_enabled_member_directory_element' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enabled_member_directory_element()}.
	 *
	 * @deprecated Use bboss_enabled_member_directory_element() instead.
	 */
	function bb_enabled_member_directory_element( $element = 'online-status' ) {
		return bboss_enabled_member_directory_element( $element );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get enabled the profile actions.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return array Return selected profile actions.
 */
function bboss_get_enabled_member_directory_profile_actions() {
	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_get_member_directory_profile_actions' ) ) {
		return bb_platform_pro_get_member_directory_profile_actions();
	}
	// @bbwt-com-end paid-extras

	return function_exists( 'bboss_get_member_directory_profile_actions' ) ? array_column( bboss_get_member_directory_profile_actions(), 'element_name' ) : array();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_enabled_member_directory_profile_actions' ) && ! function_exists( 'bb_get_enabled_member_directory_profile_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_enabled_member_directory_profile_actions()}.
	 *
	 * @deprecated Use bboss_get_enabled_member_directory_profile_actions() instead.
	 */
	function bb_get_enabled_member_directory_profile_actions() {
		return bboss_get_enabled_member_directory_profile_actions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the member profile action is enabled or not.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string|null $action Member directory profile action.
 *                            Default: null.
 *
 * @return bool True if member profile action is enabled otherwise false.
 */
function bboss_enabled_member_directory_profile_action( $action = '' ) {

	if ( empty( $action ) ) {
		return false;
	}

	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_enable_member_directory_profile_action' ) ) {
		return bb_platform_pro_enable_member_directory_profile_action( $action );
	}
	// @bbwt-com-end paid-extras

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enabled_member_directory_profile_action' ) && ! function_exists( 'bb_enabled_member_directory_profile_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enabled_member_directory_profile_action()}.
	 *
	 * @deprecated Use bboss_enabled_member_directory_profile_action() instead.
	 */
	function bb_enabled_member_directory_profile_action( $action = '' ) {
		return bboss_enabled_member_directory_profile_action( $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the primary action for member directories.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return string Return the primary action for member directories.
 */
function bboss_get_member_directory_primary_action() {
	// @bbwt-com-start paid-extras
	if ( function_exists( 'bb_platform_pro_get_member_directory_primary_action' ) ) {
		return bb_platform_pro_get_member_directory_primary_action();
	}
	// @bbwt-com-end paid-extras

	return bboss_get_option( 'bb-member-profile-primary-action' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_directory_primary_action' ) && ! function_exists( 'bb_get_member_directory_primary_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_directory_primary_action()}.
	 *
	 * @deprecated Use bboss_get_member_directory_primary_action() instead.
	 */
	function bb_get_member_directory_primary_action() {
		return bboss_get_member_directory_primary_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function which will return the member id if $id > 0 then it will return the original displayed id
 * else it will return the member loop member id.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param int $id Member ID.
 *
 * @return int Member ID.
 */
function bboss_member_loop_set_member_id( $id ) {

	if ( $id > 0 ) {

		// This will fix the issues in theme members directory page & members connections tab send message issue.
		if ( is_user_logged_in() && bboss_loggedin_user_id() === $id ) {
			if ( 'my-friends' === bboss_current_action() && function_exists( 'bboss_get_friends_slug' ) && bboss_get_friends_slug() === bboss_current_component() ) {
				// This will fix the issues in theme members directory page & members connections tab send message issue.
				return bboss_get_member_user_id();
			} elseif ( 'requests' === bboss_current_action() && function_exists( 'bboss_get_friends_slug' ) && bboss_get_friends_slug() === bboss_current_component() ) {
				// This will fix the issues in theme members directory page & members connections tab send message issue.
				return bboss_get_member_user_id();
			} else {
				return $id;
			}
		} else {
			if (
				function_exists( 'bboss_get_friends_slug' ) &&
				bboss_get_friends_slug() === bboss_current_component() &&
				( 'my-friends' === bboss_current_action() || 'mutual' === bboss_current_action() )
			) {
				// This will fix the issues in theme members directory page & members connections tab send message issue.
				return bboss_get_member_user_id();
			} else {
				return $id;
			}
		}
	}

	// This will fix the issues in theme members directory page & members connections tab send message issue.
	return bboss_get_member_user_id();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_loop_set_member_id' ) && ! function_exists( 'bb_member_loop_set_member_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_loop_set_member_id()}.
	 *
	 * @deprecated Use bboss_member_loop_set_member_id() instead.
	 */
	function bb_member_loop_set_member_id( $id ) {
		return bboss_member_loop_set_member_id( $id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function which will return the false in even if user is in h/her own profile page in connections members listing.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param bool $my_profile The current page is profile page or not.
 *
 * @return bool
 */
function bboss_member_loop_set_my_profile( $my_profile ) {

	if ( 'my-friends' === bboss_current_action() && function_exists( 'bboss_get_friends_slug' ) && bboss_get_friends_slug() === bboss_current_component() ) {
		if ( $my_profile && bboss_loggedin_user_id() === bboss_displayed_user_id() ) {
			return false;
		}
	}
	if ( 'requests' === bboss_current_action() && function_exists( 'bboss_get_friends_slug' ) && bboss_get_friends_slug() === bboss_current_component() ) {
		if ( $my_profile && bboss_loggedin_user_id() === bboss_displayed_user_id() ) {
			return false;
		}
	}
	return $my_profile;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_loop_set_my_profile' ) && ! function_exists( 'bb_member_loop_set_my_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_loop_set_my_profile()}.
	 *
	 * @deprecated Use bboss_member_loop_set_my_profile() instead.
	 */
	function bb_member_loop_set_my_profile( $my_profile ) {
		return bboss_member_loop_set_my_profile( $my_profile );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get member directories and header page button arguments.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string $page    The current page is member directories or header page. Default: 'directory'.
 * @param string $clicked The button clicked from primary or secondary button. Default: 'primary'.
 *
 * @return array Return button arguments.
 */
function bboss_member_get_profile_action_arguments( $page = 'directory', $clicked = 'primary' ) {
	$button_args = array();
	if ( 'directory' === $page ) {
		$button_args = array(
			'prefix_link_text' => '<i></i>',
			'button_attr'      => array(
				'hover_type' => 'hover',
			),
		);

		if ( 'secondary' === $clicked ) {
			$button_args = array_merge(
				array(
					'is_tooltips'      => true,
					'data-balloon-pos' => 'up',
				),
				$button_args
			);
		}
	} elseif ( 'single' === $page ) {
		if ( 'primary' === $clicked ) {
			$button_args = array(
				'prefix_link_text' => '<i></i>',
				'is_tooltips'      => false,
				'button_attr'      => array(
					'hover_type' => 'hover',
				),
			);
		} elseif ( 'secondary' === $clicked ) {
			$button_args = array(
				'is_tooltips' => false,
				'button_attr' => array(
					'hover_type' => 'static',
				),
			);
		}
	}

	return $button_args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_get_profile_action_arguments' ) && ! function_exists( 'bb_member_get_profile_action_arguments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_get_profile_action_arguments()}.
	 *
	 * @deprecated Use bboss_member_get_profile_action_arguments() instead.
	 */
	function bb_member_get_profile_action_arguments( $page = 'directory', $clicked = 'primary' ) {
		return bboss_member_get_profile_action_arguments( $page, $clicked );
	}
}
// @bbwt-com-end compat-layer


/**
 * Mark Member notification read.
 *
 * @since BuddyBoss 1.9.3
 * @since BuddyBoss 3.8.3 Marks a notification read only when the link carries its read token.
 *
 * @return void
 */
function bboss_members_notifications_mark_read() {
	if ( ! is_user_logged_in() ) {
		return;
	}

	// The notification link carries a read token; without it, only the page loads.
	if ( empty( $_GET['rid'] ) || ! bboss_notification_verify_read_token( (int) $_GET['rid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the read token is the check.
		return;
	}

	// Mark individual notification as read for member following.
	if ( ! empty( $_GET['rid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- identifies the logged-in member's own notification from a stored notification link; it is marked read only after bb_notification_verify_read_token() accepts the link's read token.
		BBoss_Notifications_Notification::update(
			array(
				'is_new' => false,
			),
			array(
				'user_id'          => bboss_loggedin_user_id(),
				'id'               => (int) $_GET['rid'], // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- identifies the logged-in member's own notification from a stored notification link; it is marked read only after bb_notification_verify_read_token() accepts the link's read token.
				'component_action' => 'bb_following_new',
			)
		);
	}

	if ( ! bboss_core_can_edit_settings() || ! bboss_current_action() ) {
		return;
	}

	if ( 'general' === bboss_current_action() ) {
		$n_id = 0;
		// For replies to a parent update.
		if ( ! empty( $_GET['rid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- identifies the logged-in member's own notification from a stored notification link; it is marked read only after bb_notification_verify_read_token() accepts the link's read token.
			$n_id = (int) $_GET['rid']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- identifies the logged-in member's own notification from a stored notification link; it is marked read only after bb_notification_verify_read_token() accepts the link's read token.
		}

		// Mark individual notification as read.
		if ( ! empty( $n_id ) ) {
			BBoss_Notifications_Notification::update(
				array(
					'is_new' => false,
				),
				array(
					'user_id' => bboss_loggedin_user_id(),
					'id'      => $n_id,
				)
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_notifications_mark_read' ) && ! function_exists( 'bb_members_notifications_mark_read' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_notifications_mark_read()}.
	 *
	 * @deprecated Use bboss_members_notifications_mark_read() instead.
	 */
	function bb_members_notifications_mark_read() {
		return bboss_members_notifications_mark_read();
	}
}
// @bbwt-com-end compat-layer

add_action( 'template_redirect', 'bb_members_notifications_mark_read' );

/**
 * Determine a user's "mentionname", the name used for that user in @-mentions.
 *
 * @since BuddyBoss 1.9.3
 *
 * @param int|string $user_id ID of the user to get @-mention name for.
 *
 * @return string $mentionname User name appropriate for @-mentions.
 */
function bboss_members_get_user_mentionname( $user_id ) {
	$mentionname = '';

	$userdata = bboss_core_get_core_userdata( $user_id );

	if ( $userdata ) {
		if ( bboss_is_username_compatibility_mode() ) {
			$mentionname = str_replace( ' ', '-', $userdata->user_login );
		} else {
			$mentionname = get_user_meta( $userdata->ID, 'nickname', true );
		}
	}

	return $mentionname;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_get_user_mentionname' ) && ! function_exists( 'bb_members_get_user_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_get_user_mentionname()}.
	 *
	 * @deprecated Use bboss_members_get_user_mentionname() instead.
	 */
	function bb_members_get_user_mentionname( $user_id ) {
		return bboss_members_get_user_mentionname( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will return label background and text color's for specific member type.
 *
 * @since BuddyBoss 2.0.0
 *
 * @param string $type Type of the member
 *
 * @return array Return array of label color data
 */
function bboss_get_member_type_label_colors( $type ) {
	if ( empty( $type ) ) {
		return false;
	}
	$post_id                    = bboss_member_type_post_by_type( $type );
	$cache_key                  = 'bb-member-type-label-color-' . $type;
	$bp_member_type_label_color = wp_cache_get( $cache_key, 'bp_member_member_type' );
	if ( false === $bp_member_type_label_color && ! empty( $post_id ) ) {
		$label_colors_meta = get_post_meta( $post_id, '_bp_member_type_label_color', true );
		$label_color_data  = ! empty( $label_colors_meta ) ? maybe_unserialize( $label_colors_meta ) : array();
		$color_type        = isset( $label_color_data['type'] ) ? $label_color_data['type'] : 'default';
		if ( function_exists( 'buddyboss_theme_get_option' ) && 'default' === $color_type ) {
			$background_color = buddyboss_theme_get_option( 'label_background_color' );
			$text_color       = buddyboss_theme_get_option( 'label_text_color' );
		} else {
			$background_color = isset( $label_color_data['background_color'] ) ? $label_color_data['background_color'] : '';
			$text_color       = isset( $label_color_data['text_color'] ) ? $label_color_data['text_color'] : '';
		}
		// Array of label's text and background color data.
		$bp_member_type_label_color = array(
			'color_type'       => $color_type,
			'background-color' => $background_color,
			'color'            => $text_color,
		);
		wp_cache_set( $cache_key, $bp_member_type_label_color, 'bp_member_member_type' );
	}

	return apply_filters( 'bb_get_member_type_label_colors', $bp_member_type_label_color );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_type_label_colors' ) && ! function_exists( 'bb_get_member_type_label_colors' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_type_label_colors()}.
	 *
	 * @deprecated Use bboss_get_member_type_label_colors() instead.
	 */
	function bb_get_member_type_label_colors( $type ) {
		return bboss_get_member_type_label_colors( $type );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'gettext', 'bb_profile_drop_down_order_metabox_translate_order_text', 10, 3 );

/**
 * Translate the order text in the Profile Drop Down Order metabox.
 *
 * @since BuddyBoss 2.1.6
 *
 * @param string $translated_text   Translated text.
 * @param string $untranslated_text Untranslated text.
 * @param string $domain            Domain.
 *
 * @return mixed|string|void
 */
function bboss_profile_drop_down_order_metabox_translate_order_text( $translated_text, $untranslated_text, $domain ) {

	if ( ! function_exists( 'get_current_screen' ) ) {
		return $translated_text;
	}
	$current_screen = get_current_screen();

	if ( ! is_admin() || empty( $current_screen ) || ! isset( $current_screen->id ) || ! function_exists( 'bboss_get_member_type_post_type' ) || bboss_get_member_type_post_type() !== $current_screen->id ) {
		return $translated_text;
	}

	if ( 'Order' === $untranslated_text ) {
		return __( 'Number', 'buddyboss' );
	}

	return $translated_text;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_drop_down_order_metabox_translate_order_text' ) && ! function_exists( 'bb_profile_drop_down_order_metabox_translate_order_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_drop_down_order_metabox_translate_order_text()}.
	 *
	 * @deprecated Use bboss_profile_drop_down_order_metabox_translate_order_text() instead.
	 */
	function bb_profile_drop_down_order_metabox_translate_order_text( $translated_text, $untranslated_text, $domain ) {
		return bboss_profile_drop_down_order_metabox_translate_order_text( $translated_text, $untranslated_text, $domain );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the given user ID online/offline status.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int $user_id User id.
 *
 * @return string
 */
function bboss_get_user_presence( $user_id, $expiry = false ) {
	if ( bboss_is_online_user( $user_id, $expiry ) ) {
		return 'online';
	} else {
		return 'offline';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_presence' ) && ! function_exists( 'bb_get_user_presence' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_presence()}.
	 *
	 * @deprecated Use bboss_get_user_presence() instead.
	 */
	function bb_get_user_presence( $user_id, $expiry = false ) {
		return bboss_get_user_presence( $user_id, $expiry );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get online html string.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int  $user_id User id.
 * @param bool $expiry  Consider expiry time.
 *
 * @return string
 */
function bboss_get_user_presence_html( $user_id, $expiry = true ) {
	return sprintf(
		'<span class="member-status %s" data-bb-user-id="%d" data-bb-user-presence="%s"></span>',
		esc_attr( bboss_get_user_presence( $user_id, $expiry ) ),
		(int) $user_id,
		esc_attr( bboss_get_user_presence( $user_id, $expiry ) )
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_presence_html' ) && ! function_exists( 'bb_get_user_presence_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_presence_html()}.
	 *
	 * @deprecated Use bboss_get_user_presence_html() instead.
	 */
	function bb_get_user_presence_html( $user_id, $expiry = true ) {
		return bboss_get_user_presence_html( $user_id, $expiry );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get online html string.
 *
 * @since BuddyBoss 2.1.4
 *
 * @param int  $user_id User id.
 * @param bool $expiry  Consider expiry time.
 *
 * @return void
 */
function bboss_user_presence_html( $user_id, $expiry = true ) {
	echo bboss_get_user_presence_html( $user_id, $expiry ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bb_get_user_presence_html(), which escapes its attribute values with esc_attr().
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_presence_html' ) && ! function_exists( 'bb_user_presence_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_presence_html()}.
	 *
	 * @deprecated Use bboss_user_presence_html() instead.
	 */
	function bb_user_presence_html( $user_id, $expiry = true ) {
		return bboss_user_presence_html( $user_id, $expiry );
	}
}
// @bbwt-com-end compat-layer


/**
 * Generate user profile slug.
 *
 * @since BuddyBoss 2.3.1
 * @since BuddyBoss 2.3.41 The `$force` parameter was added.
 *
 * @param int  $user_id user id.
 * @param bool $force   Optional. If true then will generate new slug forcefully.
 *
 * @return string
 */
function bboss_generate_user_profile_slug( int $user_id, bool $force = false ) {
	$unique_identifier = '';

	// If empty user ID.
	if ( empty( $user_id ) ) {
		return $unique_identifier;
	}

	if ( ! $force ) {
		// Get user slug if already exists.
		$user_profile_slug = bboss_core_get_user_slug( $user_id );

		// Check the slug and it's not long.
		if (
			! empty( $user_profile_slug ) &&
			bboss_is_short_user_unique_identifier( $user_profile_slug )
		) {
			return $user_profile_slug;
		}
	}

	// Get user by ID.
	$user = get_user_by( 'ID', (int) $user_id );

	if ( $user ) {
		$new_unique_identifier = bboss_generate_user_random_profile_slugs();
		$unique_identifier     = ! empty( $new_unique_identifier ) ? current( $new_unique_identifier ) : '';
	}

	return $unique_identifier;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_generate_user_profile_slug' ) && ! function_exists( 'bb_generate_user_profile_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_generate_user_profile_slug()}.
	 *
	 * @deprecated Use bboss_generate_user_profile_slug() instead.
	 */
	function bb_generate_user_profile_slug( int $user_id, bool $force = false ) {
		return bboss_generate_user_profile_slug( $user_id, $force );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the user ID based on the profile hash.
 *
 * @since BuddyBoss 2.3.1
 *
 * @param string $profile_slug profile slug to check.
 *
 * @return int The ID of the matched user on success, null on failure.
 */
function bboss_get_user_by_profile_slug( $profile_slug ) {

	// Bail if empty.
	if ( empty( $profile_slug ) ) {
		return false;
	}

	static $cache = array();

	$cache_key = 'bb_profile_slug_' . $profile_slug;

	if ( ! isset( $cache[ $cache_key ] ) ) {
		global $wpdb;

		// Backward compatible to check 40 characters long unique slug or new slug as well.
		$user_query = $wpdb->prepare(
			"SELECT user_id FROM `{$wpdb->usermeta}` WHERE `meta_key` IN ( %s, %s )",
			"bb_profile_slug_{$profile_slug}",
			"bb_profile_long_slug_{$profile_slug}"
		);

		// Get the user ID from the created query based on string length.
		$found_users = $wpdb->get_var( $user_query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		// Validate the user ID.
		$user = ( ! empty( $found_users ) && ! is_wp_error( $found_users ) ? $found_users : 0 );

		// Set in static cache.
		$cache[ $cache_key ] = $user;
	} else {

		// If already cached then return from the cache.
		$user = isset( $cache[ $cache_key ] ) ? $cache[ $cache_key ] : 0;
	}

	return apply_filters( 'bb_get_user_by_profile_slug', ! empty( $user ) ? $user : 0, $profile_slug );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_by_profile_slug' ) && ! function_exists( 'bb_get_user_by_profile_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_by_profile_slug()}.
	 *
	 * @deprecated Use bboss_get_user_by_profile_slug() instead.
	 */
	function bb_get_user_by_profile_slug( $profile_slug ) {
		return bboss_get_user_by_profile_slug( $profile_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the profile slug based on the user ID.
 *
 * @since BuddyBoss 2.3.1
 *
 * @param int $user_id User ID to check.
 *
 * @return string
 */
function bboss_core_get_user_slug( int $user_id ) {

	if ( empty( $user_id ) ) {
		return '';
	}

	$profile_slug = bboss_get_user_meta( $user_id, 'bb_profile_slug', true );

	/**
	 * Filters the profile slug based on originally provided user ID.
	 *
	 * @since BuddyBoss 2.3.1
	 *
	 * @param string $profile_slug User profile slug.
	 * @param int    $user_id User ID.
	 */
	return apply_filters( 'bb_core_get_user_slug', $profile_slug, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_user_slug' ) && ! function_exists( 'bb_core_get_user_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_user_slug()}.
	 *
	 * @deprecated Use bboss_core_get_user_slug() instead.
	 */
	function bb_core_get_user_slug( int $user_id ) {
		return bboss_core_get_user_slug( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup the user profile hash to the user meta.
 *
 * @since BuddyBoss 2.3.1
 * @since BuddyBoss 2.3.41 The `$force` parameter was added.
 *
 * @param int  $user_id User ID.
 * @param bool $force   Optional. If true then will generate new slug and update forcefully.
 *
 * @return string
 */
function bboss_set_user_profile_slug( int $user_id, bool $force = false ) {

	$unique_identifier = bboss_generate_user_profile_slug( $user_id, $force );
	if ( ! empty( $unique_identifier ) ) {

		// Backward compatible to store 40 characters long unique slug.
		$old_unique_identifier = bboss_core_get_user_slug( $user_id );
		if ( ! empty( $old_unique_identifier ) ) {

			// Delete the existing meta.
			bboss_delete_user_meta( $user_id, 'bb_profile_slug_' . $old_unique_identifier );

			// Backed up 40 characters long unique identifier.
			if ( ! bboss_is_short_user_unique_identifier( $old_unique_identifier ) ) {
				bboss_update_user_meta( $user_id, 'bb_profile_long_slug_' . $old_unique_identifier, $user_id );
			}
		}

		bboss_update_user_meta( $user_id, 'bb_profile_slug', $unique_identifier );
		bboss_update_user_meta( $user_id, 'bb_profile_slug_' . $unique_identifier, $user_id );
	}

	return $unique_identifier;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_user_profile_slug' ) && ! function_exists( 'bb_set_user_profile_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_user_profile_slug()}.
	 *
	 * @deprecated Use bboss_set_user_profile_slug() instead.
	 */
	function bb_set_user_profile_slug( int $user_id, bool $force = false ) {
		return bboss_set_user_profile_slug( $user_id, $force );
	}
}
// @bbwt-com-end compat-layer


/**
 * Setup the user profile hash to the user meta.
 *
 * @since BuddyBoss 2.3.1
 *
 * @param array $user_ids User IDs.
 */
function bboss_set_bulk_user_profile_slug( $user_ids ) {
	global $wpdb, $is_member_slug_background;

	if ( empty( $user_ids ) ) {
		return;
	}

	$implode_user_ids = implode( ',', array_map( 'absint', $user_ids ) );

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.LikeWildcardsInQuery -- literal LIKE 'bb_profile_slug_%' prefix wildcard (not a placeholder); $implode_user_ids is an absint()-mapped ID list; table name from $wpdb.
			"UPDATE {$wpdb->usermeta} SET meta_key = REPLACE(meta_key, %s, %s) WHERE meta_key LIKE 'bb_profile_slug_%' AND LENGTH(meta_key) >= 56 AND user_id IN ({$implode_user_ids})",
			'bb_profile_slug_',
			'bb_profile_long_slug_'
		)
	);

	foreach ( $user_ids as $key => $user_id ) {

		// removed old user meta which have value length 40.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s AND user_id = %d AND LENGTH(meta_value) = 40", 'bb_profile_slug', $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb.

		// Remove duplicate log slug with same value.
		$wpdb->query( $wpdb->prepare( "DELETE um1 FROM {$wpdb->usermeta} um1, {$wpdb->usermeta} um2 WHERE um1.umeta_id > um2.umeta_id AND um1.meta_key = um2.meta_key AND um1.meta_key LIKE %s AND LENGTH(um1.meta_key) >= 61 AND um1.user_id = %d", $wpdb->esc_like( 'bb_profile_long_slug_' ) . '%', $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb.

		// fetch user slug if already exists.
		$p_slug = bboss_core_get_user_slug( $user_id );
		if ( ! empty( $p_slug ) && strlen( $p_slug ) <= 12 ) {

			// Remove duplicate meta with same value.
			delete_user_meta( $user_id, 'bb_profile_slug', $p_slug );
			update_user_meta( $user_id, 'bb_profile_slug', $p_slug );

			// Remove duplicate meta with same value.
			delete_user_meta( $user_id, 'bb_profile_slug_' . $p_slug, $user_id );
			update_user_meta( $user_id, 'bb_profile_slug_' . $p_slug, $user_id );

			bboss_remove_orphaned_profile_slug( $user_id );

			// Unset user if already setup.
			unset( $user_ids[$key] );
		}
	}

	$prefix                = ! empty( $is_member_slug_background ) ? 'b' : '';
	$new_unique_identifier = bboss_generate_user_random_profile_slugs( count( $user_ids ), $prefix );

	$bps_sql_data = array();
	foreach ( $user_ids as $key => $user_id ) {
		if ( isset( $new_unique_identifier[ $key ] ) ) {
			$uuid           = $new_unique_identifier[ $key ];
			$bps_sql_data[] = "({$user_id}, 'bb_profile_slug', '{$uuid}'), ({$user_id}, 'bb_profile_slug_{$uuid}', $user_id)";
		}
	}

	// Insert 'bb_profile_slug' metakey.
	if ( ! empty( $bps_sql_data ) ) {
		$bps_sql = "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) VALUES " . implode( ', ', $bps_sql_data ); // Remove the trailing comma and space.
		$wpdb->query( $bps_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	// Rest the global variable.
	$is_member_slug_background = false;

	// Purge all the cache for API.
	if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
		BuddyBoss\Performance\Cache::instance()->purge_all();
	}

	// Flush WP cache.
	wp_cache_flush();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_bulk_user_profile_slug' ) && ! function_exists( 'bb_set_bulk_user_profile_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_bulk_user_profile_slug()}.
	 *
	 * @deprecated Use bboss_set_bulk_user_profile_slug() instead.
	 */
	function bb_set_bulk_user_profile_slug( $user_ids ) {
		return bboss_set_bulk_user_profile_slug( $user_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to generate the unique keys.
 *
 * @since BuddyBoss 2.3.41
 * @since BuddyBoss 2.4.41 Added $prefix argument.
 *
 * @param int    $max_ids How many unique IDs need to be generated? Default 1.
 * @param string $prefix  Prefix key to add in UUID. In backgound it will be 'b' or empty.
 *
 * @return array
 */
function bboss_generate_user_random_profile_slugs( $max_ids = 1, $prefix = '' ) {
	$max_ids       = absint( $max_ids );
	$start         = 0;
	$length        = 8;
	$loop_count    = 1;
	$max_length    = 12;
	$generated_ids = array(); // holds the generated ids.

	/**
	 * Generate the missing ids.
	 */
	$generate_ids_func = function( $generated_ids ) use ( $max_ids, $start, $length, $prefix ) {
		while ( count( $generated_ids ) < $max_ids ) { // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found
			$generated_ids[] = strtolower( substr( $prefix . sha1( wp_generate_password( 40 ) ), $start, $length ) );
		}

		return $generated_ids;
	};

	// Initially generate the UUIDs.
	$generated_ids = $generate_ids_func( $generated_ids );

	// Check the generated UUIDs already exists or not?
	$match_found = bboss_is_exists_user_unique_identifier( $generated_ids );

	// Validate the ID's with existing matches in DB.
	while ( ! empty( $match_found ) ) {
		// unset the match which are found.
		foreach ( $match_found as $k ) {
			if ( isset( $generated_ids[ array_search( $k, $generated_ids, true ) ] ) ) {
				unset( $generated_ids[ array_search( $k, $generated_ids, true ) ] );
			}
		}

		// Break the loop if run more than 6 times.
		if ( 6 < $loop_count ) {
			$loop_count = 1;

			if ( $length < $max_length ) {
				$length ++;
			}
		}

		$generated_ids = $generate_ids_func( $generated_ids );
		$match_found   = bboss_is_exists_user_unique_identifier( $generated_ids );
		$loop_count ++;
	}

	return array_values( $generated_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_generate_user_random_profile_slugs' ) && ! function_exists( 'bb_generate_user_random_profile_slugs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_generate_user_random_profile_slugs()}.
	 *
	 * @deprecated Use bboss_generate_user_random_profile_slugs() instead.
	 */
	function bb_generate_user_random_profile_slugs( $max_ids = 1, $prefix = '' ) {
		return bboss_generate_user_random_profile_slugs( $max_ids, $prefix );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the newly generated slug is exists or not.
 *
 * @since BuddyBoss 2.3.41
 *
 * @param array|string $unique_identifier Newly generated unique identifier.
 * @param int          $user_id           Optional. ID of user to exclude from the search.
 *
 * @return array
 */
function bboss_is_exists_user_unique_identifier( $unique_identifier, $user_id = 0 ) {
	global $wpdb;

	if ( empty( $unique_identifier ) ) {
		return $unique_identifier;
	}

	if ( is_array( $unique_identifier ) ) {
		$unique_identifier = array_filter( $unique_identifier );
		if ( empty( $unique_identifier ) ) {
			return $unique_identifier;
		}
		$prefixed_array = array_map( function ( $item ) {
			return 'bb_profile_slug_' . $item;
		}, $unique_identifier );

		$profile_keys = '"' . implode( '","', $prefixed_array ) . '"';
		$unique_identifier = '"' . implode( '","', $unique_identifier ) . '"';
	} else {
		$profile_keys      = '"bb_profile_slug_' . $unique_identifier . '"';
		$unique_identifier = '"' . $unique_identifier . '"';
	}

	// Prepare the statement to check unique identifier.
	$prepare_user_query = "SELECT u.user_nicename, u.user_login FROM `{$wpdb->users}` AS u WHERE ( u.user_login IN ({$unique_identifier}) OR u.user_nicename IN ({$unique_identifier}) )";

	// Exclude the user to check unique identifier.
	if ( ! empty( $user_id ) ) {
		$prepare_user_query = $wpdb->prepare(
			$prepare_user_query . ' AND u.ID != %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$user_id
		);
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$user_val = $wpdb->get_results( $prepare_user_query );

	$matched_uuids = array();
	if ( ! empty( $user_val ) ) {
		$user_val      = array_unique( $user_val );
		$matched_uuids = array_column( $user_val, 'user_nicename' );
		$matched_uuids = array_merge( $matched_uuids, array_column( $user_val, 'user_login' ) );
	}

	// Prepare the statement to check unique identifier.
	$prepare_meta_query = "SELECT REPLACE( um.meta_key, 'bb_profile_slug_', '' ) as value FROM `{$wpdb->usermeta}` AS um WHERE ( um.meta_key IN ({$profile_keys}) )";

	// Exclude the user to check unique identifier.
	if ( ! empty( $user_id ) ) {
		$prepare_meta_query = $wpdb->prepare(
			$prepare_meta_query . ' AND um.user_id != %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$user_id
		);
	}

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$meta_val = $wpdb->get_col( $prepare_meta_query );

	if ( ! empty( $meta_val ) ) {
		$matched_uuids = array_merge( $matched_uuids, $meta_val );
	}

	return array_filter( array_unique( $matched_uuids ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_exists_user_unique_identifier' ) && ! function_exists( 'bb_is_exists_user_unique_identifier' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_exists_user_unique_identifier()}.
	 *
	 * @deprecated Use bboss_is_exists_user_unique_identifier() instead.
	 */
	function bb_is_exists_user_unique_identifier( $unique_identifier, $user_id = 0 ) {
		return bboss_is_exists_user_unique_identifier( $unique_identifier, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to check the unique identifier slug is short or not.
 *
 * @since BuddyBoss 2.3.41
 *
 * @param string $unique_identifier User unique identifier.
 *
 * @return bool False if unique identifier is 40 characters long otherwise return true.
 */
function bboss_is_short_user_unique_identifier( $unique_identifier ) {
	// Get length of provided unique identifier.
	if ( function_exists( 'mb_strlen' ) ) {
		$length = mb_strlen( $unique_identifier );
	} else {
		$length = strlen( $unique_identifier );
	}

	// Check the unique identifier is short then return true.
	if ( $length >= 8 && $length <= 12 ) {
		return true;
	}

	// Return false because unique identifier is 40 characters long.
	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_short_user_unique_identifier' ) && ! function_exists( 'bb_is_short_user_unique_identifier' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_short_user_unique_identifier()}.
	 *
	 * @deprecated Use bboss_is_short_user_unique_identifier() instead.
	 */
	function bb_is_short_user_unique_identifier( $unique_identifier ) {
		return bboss_is_short_user_unique_identifier( $unique_identifier );
	}
}
// @bbwt-com-end compat-layer


/**
 * Removed orphaned user meta.
 *
 * @param int $user_id user meta.
 *
 * @since BuddyBoss 2.4.71
 *
 * @return void
 */
function bboss_remove_orphaned_profile_slug( $user_id ) {
	global $wpdb;

	$p_slug = bboss_core_get_user_slug( $user_id );

	if ( empty( $p_slug ) || empty( $user_id ) ) {
		return;
	}

	// Initial deletion: LIKE patterns are bound as %s (literal wildcards, same patterns as before).
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->usermeta} WHERE (( meta_key LIKE %s AND meta_key != %s ) OR ( meta_key LIKE %s AND LENGTH(meta_key) < 61 ) OR ( meta_key LIKE %s AND meta_value != %s )) AND user_id = %d LIMIT 500",
			'bb_profile_slug_%',
			"bb_profile_slug_{$p_slug}",
			'bb_profile_long_slug_%',
			'bb_profile_slug',
			$p_slug,
			$user_id
		)
	);

	// Recursive deletion until no more rows are affected
	while ( $wpdb->rows_affected > 0 ) {
		bboss_remove_orphaned_profile_slug( $user_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_orphaned_profile_slug' ) && ! function_exists( 'bb_remove_orphaned_profile_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_orphaned_profile_slug()}.
	 *
	 * @deprecated Use bboss_remove_orphaned_profile_slug() instead.
	 */
	function bb_remove_orphaned_profile_slug( $user_id ) {
		return bboss_remove_orphaned_profile_slug( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the hover-card profile attribute for a member avatar/name link.
 *
 * Returns an empty string for empty ids, suspended members, blocked members,
 * and members who have blocked the viewer,
 * so member-facing surfaces never offer a hover card the viewer should not see.
 * The returned fragment is fully escaped.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $user_id Member ID.
 *
 * @return string ` data-bb-hp-profile="{id}"` attribute fragment, or empty string.
 */
function bboss_get_hover_card_profile_attr( $user_id ) {
	$user_id = (int) $user_id;

	if ( empty( $user_id ) ) {
		return '';
	}

	// One statically-cached merged list (suspended + viewer-hidden + blocked-by)
	// instead of three per-member checks — widgets emit this attribute per row
	// (including on the logged-out heartbeat), and the per-member variants each
	// cost a query on a cold cache. The merged list runs three small queries once
	// per request and answers every subsequent member with an array lookup.
	if ( function_exists( 'bboss_moderation_moderated_user_ids' ) && bboss_moderation_moderated_user_ids( $user_id ) ) {
		return '';
	}

	return ' data-bb-hp-profile="' . esc_attr( $user_id ) . '"';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_hover_card_profile_attr' ) && ! function_exists( 'bb_get_hover_card_profile_attr' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_hover_card_profile_attr()}.
	 *
	 * @deprecated Use bboss_get_hover_card_profile_attr() instead.
	 */
	function bb_get_hover_card_profile_attr( $user_id ) {
		return bboss_get_hover_card_profile_attr( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a profile type may be self-selected on the registration form.
 *
 * Mirrors the gate the registration Profile Type dropdown itself uses
 * (see BBoss_XProfile_Field_Type_Member_Types::edit_field_options_html()): the
 * type must be an active member-type post whose "_bp_member_type_enable_profile_field"
 * meta is unset or '1'. Used to reject a Profile Type that was submitted at
 * signup but is not actually offered on the registration form, closing the
 * mass-assignment path where a hidden, role-mapped Profile Type could be
 * self-assigned during registration.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $member_type_id Member type post ID submitted at registration.
 *
 * @return bool True when the type is offered on the registration form.
 */
function bboss_is_member_type_allowed_on_registration( $member_type_id ) {
	$member_type_id = absint( $member_type_id );

	if ( empty( $member_type_id ) ) {
		return false;
	}

	// Must be one of the active member-type posts (same source the dropdown iterates).
	$active_member_types = array_map( 'absint', (array) bboss_get_active_member_types() );
	if ( ! in_array( $member_type_id, $active_member_types, true ) ) {
		return false;
	}

	// Must be enabled for the registration profile field (same gate as the dropdown).
	$enabled = get_post_meta( $member_type_id, '_bp_member_type_enable_profile_field', true );

	return ( '' === $enabled || '1' === $enabled );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_member_type_allowed_on_registration' ) && ! function_exists( 'bb_is_member_type_allowed_on_registration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_member_type_allowed_on_registration()}.
	 *
	 * @deprecated Use bboss_is_member_type_allowed_on_registration() instead.
	 */
	function bb_is_member_type_allowed_on_registration( $member_type_id ) {
		return bboss_is_member_type_allowed_on_registration( $member_type_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a profile type may be selected for an invitee on the Send Invites form.
 *
 * Mirrors the set the send-invites Profile Type dropdown itself offers (see
 * bboss-templates/bboss-nouveau/buddypress/members/single/invites/send-invites.php): the
 * inviter's own type must be permitted to choose invitee types, and the submitted
 * type must be in that inviter's `_bp_member_type_allowed_member_type_invite`
 * allowlist, or — when no allowlist is configured — an active member type.
 *
 * Used to reject a profile type that was posted to the invite form but is not
 * actually offered there. `_bp_invitee_member_type` is read back at activation by
 * bboss_assign_default_member_type_to_activate_user(), which applies the type's
 * `_bp_member_type_wp_roles` mapping, so an ungated value is a privilege-escalation
 * path for any member who can send invites.
 *
 * @since BuddyBoss 3.5.0
 * @since BuddyBoss 3.8.1 Added the `$inviter_id` parameter.
 *
 * @param string $member_type_key Profile type key submitted on the invite form.
 * @param int    $inviter_id      Optional. Inviter to check. Default: the logged-in member.
 *
 * @return bool True when the type is offered to this inviter.
 */
function bboss_is_member_type_allowed_on_invite( $member_type_key, $inviter_id = 0 ) {
	$member_type_key = is_string( $member_type_key ) ? trim( $member_type_key ) : '';
	$inviter_id      = ! empty( $inviter_id ) ? (int) $inviter_id : bboss_loggedin_user_id();

	if ( '' === $member_type_key || empty( $inviter_id ) ) {
		return false;
	}

	// The invitee type selector is only rendered when this gate passes.
	if ( ! bboss_check_member_send_invites_tab_member_type_allowed( $inviter_id ) ) {
		return false;
	}

	$inviter_member_type = bboss_get_member_type( $inviter_id );
	$inviter_type_id     = ! empty( $inviter_member_type ) ? bboss_member_type_post_by_type( $inviter_member_type ) : 0;

	// Same source, and same fallback, the dropdown iterates.
	$offered_types = ! empty( $inviter_type_id )
		? get_post_meta( $inviter_type_id, '_bp_member_type_allowed_member_type_invite', true )
		: '';

	if ( empty( $offered_types ) ) {
		$offered_types = bboss_get_active_member_types();
	}

	foreach ( (array) $offered_types as $offered_type_id ) {
		if ( bboss_get_member_type_key( $offered_type_id ) === $member_type_key ) {
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_member_type_allowed_on_invite' ) && ! function_exists( 'bb_is_member_type_allowed_on_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_member_type_allowed_on_invite()}.
	 *
	 * @deprecated Use bboss_is_member_type_allowed_on_invite() instead.
	 */
	function bb_is_member_type_allowed_on_invite( $member_type_key, $inviter_id = 0 ) {
		return bboss_is_member_type_allowed_on_invite( $member_type_key, $inviter_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the profile type stored on an invite, if its inviter may still choose it.
 *
 * Every place that applies an invite's profile type (and its mapped WordPress role)
 * reads it through here, so a type the inviter could not have selected on the Send
 * Invites form is never applied, whichever path saved it, including invites saved
 * before the input checks existed.
 *
 * @since BuddyBoss 3.8.1
 *
 * @param int $invite_id Invite post ID.
 *
 * @return string Profile type key, or an empty string.
 */
function bboss_get_invite_allowed_member_type( $invite_id ) {
	$invite = get_post( $invite_id );

	// Without an author there is no inviter to check, and the fallback would test the current user.
	if ( ! $invite || bboss_get_invite_post_type() !== $invite->post_type || empty( $invite->post_author ) ) {
		return '';
	}

	$member_type = get_post_meta( $invite->ID, '_bp_invitee_member_type', true );

	if ( empty( $member_type ) || ! bboss_is_member_type_allowed_on_invite( $member_type, (int) $invite->post_author ) ) {
		return '';
	}

	return $member_type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_invite_allowed_member_type' ) && ! function_exists( 'bb_get_invite_allowed_member_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_invite_allowed_member_type()}.
	 *
	 * @deprecated Use bboss_get_invite_allowed_member_type() instead.
	 */
	function bb_get_invite_allowed_member_type( $invite_id ) {
		return bboss_get_invite_allowed_member_type( $invite_id );
	}
}
// @bbwt-com-end compat-layer

