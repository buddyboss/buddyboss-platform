<?php
/**
 * BuddyPress Avatars.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Set up the constants we need for avatar support.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_core_set_avatar_constants() {

	$bp = bboss();

	if ( ! defined( 'BBOSS_AVATAR_THUMB_WIDTH' ) ) {
		define( 'BBOSS_AVATAR_THUMB_WIDTH', 150 );
	}

	if ( ! defined( 'BBOSS_AVATAR_THUMB_HEIGHT' ) ) {
		define( 'BBOSS_AVATAR_THUMB_HEIGHT', 150 );
	}

	if ( ! defined( 'BBOSS_AVATAR_FULL_WIDTH' ) ) {
		define( 'BBOSS_AVATAR_FULL_WIDTH', 300 );
	}

	if ( ! defined( 'BBOSS_AVATAR_FULL_HEIGHT' ) ) {
		define( 'BBOSS_AVATAR_FULL_HEIGHT', 300 );
	}

	if ( ! defined( 'BBOSS_AVATAR_ORIGINAL_MAX_WIDTH' ) ) {
		define( 'BBOSS_AVATAR_ORIGINAL_MAX_WIDTH', 450 );
	}

	if ( ! defined( 'BBOSS_AVATAR_ORIGINAL_MAX_FILESIZE' ) ) {
		define( 'BBOSS_AVATAR_ORIGINAL_MAX_FILESIZE', bboss_attachments_get_max_upload_file_size( 'avatar' ) );
	}

	if ( ! defined( 'BBOSS_SHOW_AVATARS' ) ) {
		define( 'BBOSS_SHOW_AVATARS', true );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_set_avatar_constants' ) && ! function_exists( 'bp_core_set_avatar_constants' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_set_avatar_constants()}.
	 *
	 * @deprecated Use bboss_core_set_avatar_constants() instead.
	 */
	function bp_core_set_avatar_constants() {
		return bboss_core_set_avatar_constants();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_init', 'bp_core_set_avatar_constants', 3 );

/**
 * Set up global variables related to avatars.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_core_set_avatar_globals() {
	$bp = bboss();

	$bp->avatar        = new stdClass();
	$bp->avatar->thumb = new stdClass();
	$bp->avatar->full  = new stdClass();

	// Dimensions.
	$bp->avatar->thumb->width  = BBOSS_AVATAR_THUMB_WIDTH;
	$bp->avatar->thumb->height = BBOSS_AVATAR_THUMB_HEIGHT;
	$bp->avatar->full->width   = BBOSS_AVATAR_FULL_WIDTH;
	$bp->avatar->full->height  = BBOSS_AVATAR_FULL_HEIGHT;

	// Upload maximums.
	$bp->avatar->original_max_width    = BBOSS_AVATAR_ORIGINAL_MAX_WIDTH;
	$bp->avatar->original_max_filesize = BBOSS_AVATAR_ORIGINAL_MAX_FILESIZE;

	// Defaults.
	$bp->avatar->thumb->default = bboss_core_avatar_default_thumb();
	$bp->avatar->full->default  = bboss_core_avatar_default();

	// These have to be set on page load in order to avoid infinite filter loops at runtime.
	$bp->avatar->upload_path = bboss_core_avatar_upload_path();
	$bp->avatar->url         = bboss_core_avatar_url();

	// Cache the root blog's show_avatars setting, to avoid unnecessary
	// calls to switch_to_blog().
	$bp->avatar->show_avatars = (bool) BBOSS_SHOW_AVATARS;

	// Backpat for pre-1.5.
	if ( ! defined( 'BBOSS_AVATAR_UPLOAD_PATH' ) ) {
		define( 'BBOSS_AVATAR_UPLOAD_PATH', $bp->avatar->upload_path );
	}

	// Backpat for pre-1.5.
	if ( ! defined( 'BBOSS_AVATAR_URL' ) ) {
		define( 'BBOSS_AVATAR_URL', $bp->avatar->url );
	}

	/**
	 * Fires at the end of the core avatar globals setup.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_core_set_avatar_globals' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_set_avatar_globals' ) && ! function_exists( 'bp_core_set_avatar_globals' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_set_avatar_globals()}.
	 *
	 * @deprecated Use bboss_core_set_avatar_globals() instead.
	 */
	function bp_core_set_avatar_globals() {
		return bboss_core_set_avatar_globals();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_setup_globals', 'bp_core_set_avatar_globals' );

/**
 * Get an avatar for a BuddyPress object.
 *
 * Supports avatars for users, groups, and blogs by default, but can be
 * extended to support custom components as well.
 *
 * This function gives precedence to locally-uploaded avatars. When a local
 * avatar is not found, Gravatar is queried. To disable Gravatar fallbacks
 * locally:
 *    add_filter( 'bp_core_fetch_avatar_no_grav', '__return_true' );
 *
 * @since BuddyPress 1.1.0
 * @since BuddyPress 2.4.0 Added 'extra_attr', 'scheme', 'rating' and 'force_default' for $args.
 *              These are inherited from WordPress 4.2.0. See {@link get_avatar()}.
 *
 * @param array|string $args {
 *     An array of arguments. All arguments are technically optional; some
 *     will, if not provided, be auto-detected by bboss_core_fetch_avatar(). This
 *     auto-detection is described more below, when discussing specific
 *     arguments.
 *
 *     @type int|bool    $item_id    The numeric ID of the item for which you're requesting
 *                                   an avatar (eg, a user ID). If no 'item_id' is present,
 *                                   the function attempts to infer an ID from the 'object' + the
 *                                   current context: if 'object' is 'user' and the current page is a
 *                                   user page, 'item_id' will default to the displayed user ID; if
 *                                   'group' and on a group page, to the current group ID; if 'blog',
 *                                   to the current blog's ID. If no 'item_id' can be determined in
 *                                   this way, the function returns false. Default: false.
 *     @type string     $item_type   This param is use for find the type of avatar. If upload default then
 *                                   $item_type is 'default' otherwise null.  Default: null.
 *     @type string      $object     The kind of object for which you're getting an
 *                                   avatar. BuddyPress natively supports three options: 'user',
 *                                   'group', 'blog'; a plugin may register more.  Default: 'user'.
 *     @type string      $type       When a new avatar is uploaded to BP, 'thumb' and
 *                                   'full' versions are saved. This parameter specifies whether you'd
 *                                   like the 'full' or smaller 'thumb' avatar. Default: 'thumb'.
 *     @type string|bool $avatar_dir The name of the subdirectory where the
 *                                   requested avatar should be found. If no value is passed,
 *                                   'avatar_dir' is inferred from 'object': 'user' becomes 'avatars',
 *                                   'group' becomes 'group-avatars', 'blog' becomes 'blog-avatars'.
 *                                   Remember that this string denotes a subdirectory of BP's main
 *                                   avatar directory (usually based on {@link wp_upload_dir()}); it's a
 *                                   string like 'group-avatars' rather than the full directory path.
 *                                   Generally, it'll only be necessary to override the default value if
 *                                   storing avatars in a non-default location. Defaults to false
 *                                   (auto-detected).
 *     @type int|bool    $width      Requested avatar width. The unit is px. This value
 *                                   is used to build the 'width' attribute for the <img> element. If
 *                                   no value is passed, BP uses the global avatar width for this
 *                                   avatar type. Default: false (auto-detected).
 *     @type int|bool    $height     Requested avatar height. The unit is px. This
 *                                   value is used to build the 'height' attribute for the <img>
 *                                   element. If no value is passed, BP uses the global avatar height
 *                                   for this avatar type. Default: false (auto-detected).
 *     @type string      $class      The CSS class for the <img> element. Note that BP
 *                                   uses the 'avatar' class fairly extensively in its default styling,
 *                                   so if you plan to pass a custom value, consider appending it to
 *                                   'avatar' (eg 'avatar foo') rather than replacing it altogether.
 *                                   Default: 'avatar'.
 *     @type string|bool $css_id     The CSS id for the <img> element.
 *                                   Default: false.
 *     @type string      $title      The title attribute for the <img> element.
 *                                   Default: false.
 *     @type string      $alt        The alt attribute for the <img> element. In BP, this
 *                                   value is generally passed by the wrapper functions, where the data
 *                                   necessary for concatenating the string is at hand; see
 *                                   {@link bboss_get_activity_avatar()} for an example. Default: ''.
 *     @type string|bool $email      An email to use in Gravatar queries. Unless
 *                                   otherwise configured, BP uses Gravatar as a fallback for avatars
 *                                   that are not provided locally. Gravatar's API requires using a hash
 *                                   of the user's email address; this argument provides it. If not
 *                                   provided, the function will infer it: for users, by getting the
 *                                   user's email from the database, for groups/blogs, by concatenating
 *                                   "{$item_id}-{$object}@{bboss_get_root_domain()}". The user query adds
 *                                   overhead, so it's recommended that wrapper functions provide a
 *                                   value for 'email' when querying user IDs. Default: false.
 *     @type bool       $no_grav     Whether to disable the default Gravatar fallback.
 *                                   By default, BP will fall back on Gravatar when it cannot find a
 *                                   local avatar. In some cases, this may be undesirable, in which
 *                                   case 'no_grav' should be set to true. To disable Gravatar
 *                                   fallbacks globally, see the 'bp_core_fetch_avatar_no_grav' filter.
 *                                   Default: true for groups, otherwise false.
 *     @type bool       $html        Whether to return an <img> HTML element, vs a raw URL
 *                                   to an avatar. If false, <img>-specific arguments (like 'css_id')
 *                                   will be ignored. Default: true.
 *     @type string     $extra_attr  HTML attributes to insert in the IMG element. This is pre-escaped
 *                                   attribute markup supplied by the caller (for example
 *                                   'data-id="5"'): it is added to the element as given, so the caller
 *                                   must escape every value in it with esc_attr(). Default: ''.
 *     @type string     $scheme      URL scheme to use. See set_url_scheme() for accepted values.
 *                                   Default null.
 *     @type string     $rating      What rating to display Gravatars for. Accepts 'G', 'PG', 'R', 'X'.
 *                                   Default is the value of the 'avatar_rating' option.
 *     @type bool       $force_default Used when creating the Gravatar URL. Whether to force the default
 *                                     image regardless if the Gravatar exists. Default: false.
 * }
 * @return string Formatted HTML <img> element, or raw avatar URL based on $html arg.
 */
function bboss_core_fetch_avatar( $args = '' ) {
	$bp = bboss();

	// If avatars are disabled for the root site, obey that request and bail.
	if ( ! $bp->avatar || ! $bp->avatar->show_avatars ) {
		return;
	}

	global $current_blog;

	// Set the default variables array and parse it against incoming $args array.
	$params = bboss_parse_args(
		$args,
		array(
			'item_id'       => false,
			'item_type'     => null,
			'object'        => 'user',
			'type'          => 'thumb',
			'avatar_dir'    => false,
			'width'         => false,
			'height'        => false,
			'class'         => 'avatar',
			'css_id'        => false,
			'alt'           => '',
			'email'         => false,
			'no_grav'       => null,
			'html'          => true,
			'title'         => '',
			'extra_attr'    => '',
			'scheme'        => null,
			'rating'        => get_option( 'avatar_rating' ),
			'force_default' => false,
		)
	);

	/* Set item_id ***********************************************************/

	if ( empty( $params['item_id'] ) && ( ! is_admin() && ! empty( $params['item_type'] ) ) ) {

		switch ( $params['object'] ) {

			case 'blog':
				$params['item_id'] = $current_blog->id;
				break;

			case 'group':
				if ( bboss_is_active( 'groups' ) ) {
					$params['item_id'] = $bp->groups->current_group->id;
				} else {
					$params['item_id'] = false;
				}

				break;

			case 'user':
			default:
				$params['item_id'] = bboss_displayed_user_id();
				break;
		}

		/**
		 * Filters the ID of the item being requested.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $value  ID of avatar item being requested.
		 * @param string $value  Avatar type being requested.
		 * @param array  $params Array of parameters for the request.
		 */
		$params['item_id'] = apply_filters( 'bp_core_avatar_item_id', $params['item_id'], $params['object'], $params );

		if ( empty( $params['item_id'] ) ) {
			return false;
		}
	}

	/* Set avatar_dir ********************************************************/

	if ( empty( $params['avatar_dir'] ) ) {

		switch ( $params['object'] ) {

			case 'blog':
				$params['avatar_dir'] = 'blog-avatars';
				break;

			case 'group':
				if ( bboss_is_active( 'groups' ) ) {
					$params['avatar_dir'] = 'group-avatars';
				} else {
					$params['avatar_dir'] = false;
				}

				break;

			case 'user':
			default:
				$params['avatar_dir'] = 'avatars';
				break;
		}

		/**
		 * Filters the avatar directory to use.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $value  Name of the subdirectory where the requested avatar should be found.
		 * @param string $value  Avatar type being requested.
		 * @param array  $params Array of parameters for the request.
		 */
		$params['avatar_dir'] = apply_filters( 'bp_core_avatar_dir', $params['avatar_dir'], $params['object'], $params );

		if ( empty( $params['avatar_dir'] ) ) {
			return false;
		}
	}

	/* <img> alt *************************************************************/

	if ( false !== strpos( $params['alt'], '%s' ) || false !== strpos( $params['alt'], '%1$s' ) ) {

		switch ( $params['object'] ) {

			case 'blog':
				$item_name = get_blog_option( $params['item_id'], 'blogname' );
				break;

			case 'group':
				$item_name = bboss_get_group_name( bboss_groups_get_group( $params['item_id'] ) );
				break;

			case 'user':
			default:
				$item_name = bboss_core_get_user_displayname( $params['item_id'] );
				break;
		}

		/**
		 * Filters the alt attribute value to be applied to avatar.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param string $value  alt to be applied to avatar.
		 * @param string $value  ID of avatar item being requested.
		 * @param string $value  Avatar type being requested.
		 * @param array  $params Array of parameters for the request.
		 */
		$item_name     = apply_filters( 'bp_core_avatar_alt', $item_name, $params['item_id'], $params['object'], $params );
		$params['alt'] = sprintf( $params['alt'], $item_name );
	}

	/* Sanity Checks *********************************************************/

	// Get a fallback for the 'alt' parameter, create html output.
	if ( empty( $params['alt'] ) ) {
		$params['alt'] = __( 'Profile Photo', 'buddyboss' );
	}
	$html_alt = ' alt="' . esc_attr( $params['alt'] ) . '"';

	// Filter image title and create html string.
	$html_title = '';

	/**
	 * Filters the title attribute value to be applied to avatar.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value  Title to be applied to avatar.
	 * @param string $value  ID of avatar item being requested.
	 * @param string $value  Avatar type being requested.
	 * @param array  $params Array of parameters for the request.
	 */
	$params['title'] = apply_filters( 'bp_core_avatar_title', $params['title'], $params['item_id'], $params['object'], $params );

	if ( ! empty( $params['title'] ) ) {
		$html_title = ' title="' . esc_attr( $params['title'] ) . '"';
	}

	// Extra attributes.
	$extra_attr = ! empty( $args['extra_attr'] ) ? ' ' . $args['extra_attr'] : '';

	// Set CSS ID and create html string.
	$html_css_id = '';

	/**
	 * Filters the ID attribute to be applied to avatar.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $value  ID to be applied to avatar.
	 * @param string $value  ID of avatar item being requested.
	 * @param string $value  Avatar type being requested.
	 * @param array  $params Array of parameters for the request.
	 */
	$params['css_id'] = apply_filters( 'bp_core_css_id', $params['css_id'], $params['item_id'], $params['object'], $params );

	if ( ! empty( $params['css_id'] ) ) {
		$html_css_id = ' id="' . esc_attr( $params['css_id'] ) . '"';
	}

	// Set image width.
	if ( false !== $params['width'] ) {
		// Width has been specified. No modification necessary.
	} elseif ( 'thumb' == $params['type'] ) {
		$params['width'] = bboss_core_avatar_thumb_width();
	} else {
		$params['width'] = bboss_core_avatar_full_width();
	}
	$html_width = ' width="' . esc_attr( $params['width'] ) . '"';

	// Set image height.
	if ( false !== $params['height'] ) {
		// Height has been specified. No modification necessary.
	} elseif ( 'thumb' == $params['type'] ) {
		$params['height'] = bboss_core_avatar_thumb_height();
	} else {
		$params['height'] = bboss_core_avatar_full_height();
	}
	$html_height = ' height="' . esc_attr( $params['height'] ) . '"';

	/**
	 * Filters the classes to be applied to the avatar.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array|string $value  Class(es) to be applied to the avatar.
	 * @param string       $value  ID of the avatar item being requested.
	 * @param string       $value  Avatar type being requested.
	 * @param array        $params Array of parameters for the request.
	 */
	$params['class'] = apply_filters( 'bp_core_avatar_class', $params['class'], $params['item_id'], $params['object'], $params );

	// Use an alias to leave the param unchanged.
	$avatar_classes = ! empty( $params['class'] ) ? $params['class'] : array();
	if ( ! is_array( $avatar_classes ) ) {
		$avatar_classes = explode( ' ', $avatar_classes );
	}

	// Merge classes.
	$avatar_classes = array_merge(
		$avatar_classes,
		array(
			$params['object'] . '-' . $params['item_id'] . '-avatar',
			'avatar-' . $params['width'],
		)
	);

	// Sanitize each class.
	$avatar_classes = array_map( 'sanitize_html_class', $avatar_classes );

	// Populate the class attribute.
	$html_class = ' class="' . esc_attr( join( ' ', $avatar_classes ) . ' photo' ) . '"';

	// Set img URL and DIR based on prepopulated constants.
	$avatar_loc       = new stdClass();
	$avatar_loc->path = trailingslashit( bboss_core_avatar_upload_path() );
	$avatar_loc->url  = trailingslashit( bboss_core_avatar_url() );

	$avatar_loc->dir = trailingslashit( $params['avatar_dir'] );

	/**
	 * Filters the avatar folder directory URL.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Path to the avatar folder URL.
	 * @param int    $value ID of the avatar item being requested.
	 * @param string $value Avatar type being requested.
	 * @param string $value Subdirectory where the requested avatar should be found.
	 */
	$avatar_folder_url = apply_filters( 'bp_core_avatar_folder_url', ( $avatar_loc->url . $avatar_loc->dir . $params['item_id'] ), $params['item_id'], $params['object'], $params['avatar_dir'] );

	/**
	 * Filters the avatar folder directory path.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Path to the avatar folder directory.
	 * @param int    $value ID of the avatar item being requested.
	 * @param string $value Avatar type being requested.
	 * @param string $value Subdirectory where the requested avatar should be found.
	 */
	$avatar_folder_dir = apply_filters( 'bp_core_avatar_folder_dir', ( $avatar_loc->path . $avatar_loc->dir . $params['item_id'] ), $params['item_id'], $params['object'], $params['avatar_dir'] );

	/**
	 * Look for uploaded avatar first. Use it if it exists.
	 * Set the file names to search for, to select the full size
	 * or thumbnail image.
	 */
	$avatar_size              = ( 'full' == $params['type'] ) ? '-bpfull' : '-bpthumb';
	$legacy_user_avatar_name  = ( 'full' == $params['type'] ) ? '-avatar2' : '-avatar1';
	$legacy_group_avatar_name = ( 'full' == $params['type'] ) ? '-groupavatar-full' : '-groupavatar-thumb';

	// Check for directory.
	if ( file_exists( $avatar_folder_dir ) ) {

		$avatar_url = '';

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

				// Legacy avatar check.
				if ( ! isset( $avatar_url ) ) {
					foreach ( $avatar_files as $key => $value ) {
						if ( strpos( $value, $legacy_user_avatar_name ) !== false ) {
							$avatar_url = $avatar_folder_url . '/' . $avatar_files[ $key ];
						}
					}

					// Legacy group avatar check.
					if ( ! isset( $avatar_url ) ) {
						foreach ( $avatar_files as $key => $value ) {
							if ( strpos( $value, $legacy_group_avatar_name ) !== false ) {
								$avatar_url = $avatar_folder_url . '/' . $avatar_files[ $key ];
							}
						}
					}
				}
			}
			// Close the avatar directory.
			closedir( $av_dir );
		}

		/**
		 * Filters a locally uploaded avatar URL.
		 *
		 * @since BuddyBoss 1.0.0
		 *
		 * @param string $avatar_url URL for a locally uploaded avatar.
		 * @param array  $params     Array of parameters for the request.
		 */
		$avatar_url = apply_filters( 'bp_core_fetch_avatar_url_check', $avatar_url, $params );

		// If we found a locally uploaded avatar.
		if ( isset( $avatar_url ) && ! empty( $avatar_url ) ) {
			// Support custom scheme.
			$avatar_url = set_url_scheme( $avatar_url, $params['scheme'] );

			// Return it wrapped in an <img> element.
			if ( true === $params['html'] ) {

				/**
				 * Filters an avatar URL wrapped in an <img> element.
				 *
				 * @since BuddyPress 1.1.0
				 *
				 * @param string $value             Full <img> element for an avatar.
				 * @param array  $params            Array of parameters for the request.
				 * @param string $value             ID of the item requested.
				 * @param string $value             Subdirectory where the requested avatar should be found.
				 * @param string $html_css_id       ID attribute for avatar.
				 * @param string $html_width        Width attribute for avatar.
				 * @param string $html_height       Height attribute for avatar.
				 * @param string $avatar_folder_url Avatar URL path.
				 * @param string $avatar_folder_dir Avatar DIR path.
				 */
				return apply_filters( 'bp_core_fetch_avatar', '<img src="' . esc_url( $avatar_url, array_merge( wp_allowed_protocols(), array( 'data' ) ) ) . '"' . $html_class . $html_css_id . $html_width . $html_height . $html_alt . $html_title . $extra_attr . ' />', $params, $params['item_id'], $params['avatar_dir'], $html_css_id, $html_width, $html_height, $avatar_folder_url, $avatar_folder_dir );

				// ...or only the URL
			} else {

				/**
				 * Filters a locally uploaded avatar URL.
				 *
				 * @since BuddyPress 1.2.5
				 *
				 * @param string $avatar_url URL for a locally uploaded avatar.
				 * @param array  $params     Array of parameters for the request.
				 */
				return apply_filters( 'bp_core_fetch_avatar_url', $avatar_url, $params );
			}
		}
	}

	// By default, Gravatar is not pinged for groups.
	if ( null === $params['no_grav'] ) {
		$params['no_grav'] = 'group' === $params['object'];
	}

	/**
	 * Filters whether or not to skip Gravatar check.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool  $value  Whether or not to skip Gravatar.
	 * @param array $params Array of parameters for the avatar request.
	 */
	if ( ! apply_filters( 'bp_core_fetch_avatar_no_grav', $params['no_grav'], $params ) ) {

		// Set gravatar type.
		if ( empty( $bp->grav_default->{$params['object']} ) ) {
			$default_grav = 'wavatar';
		} elseif ( 'mystery' == $bp->grav_default->{$params['object']} ) {

			/**
			 * Filters the Mystery person avatar src value.
			 *
			 * @since BuddyPress 1.2.0
			 *
			 * @param string $value Avatar value.
			 * @param string $value Width to display avatar at.
			 */
			$default_grav = apply_filters( 'bp_core_mysteryman_src', 'mm', $params['width'] );
		} else {
			$default_grav = $bp->grav_default->{$params['object']};
		}

		// Set gravatar object.
		if ( empty( $params['email'] ) ) {
			if ( 'user' == $params['object'] ) {
				$params['email'] = bboss_core_get_user_email( $params['item_id'] );
			} elseif ( 'group' == $params['object'] || 'blog' == $params['object'] ) {
				$params['email'] = $params['item_id'] . '-' . $params['object'] . '@' . bboss_get_root_domain();
			}
		}

		/**
		 * Filters the Gravatar email to use.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $value Email to use in Gravatar request.
		 * @param string $value ID of the item being requested.
		 * @param string $value Object type being requested.
		 */
		$params['email'] = apply_filters( 'bp_core_gravatar_email', $params['email'], $params['item_id'], $params['object'] );

		/**
		 * Filters the Gravatar URL host.
		 *
		 * @since BuddyPress 1.0.2
		 *
		 * @param string $value Gravatar URL host.
		 */
		$gravatar = apply_filters( 'bp_gravatar_url', 'https://www.gravatar.com/avatar/' );

		// Append email hash to Gravatar.
		$gravatar .= md5( strtolower( $params['email'] ) );

		// Main Gravatar URL args.
		$url_args = array(
			's' => $params['width'],
		);

		// Custom Gravatar URL args.
		if ( ! empty( $params['force_default'] ) ) {
			$url_args['f'] = 'y';
		}
		if ( ! empty( $params['rating'] ) ) {
			$url_args['r'] = strtolower( $params['rating'] );
		}

		/**
		 * Filters the Gravatar "d" parameter.
		 *
		 * @since BuddyPress 2.6.0
		 *
		 * @param string $default_grav The avatar default.
		 * @param array  $params       The avatar's data.
		 */
		$default_grav = apply_filters( 'bp_core_avatar_default', $default_grav, $params );

		// Only set default image if 'Gravatar Logo' is not requested.
		if ( 'gravatar_default' !== $default_grav ) {
			$url_args['d'] = $default_grav;
		}

		// Filter the URL args to the Gravatar URL.
		$url_args = apply_filters( 'bp_core_gravatar_url_args', $url_args, $params );

		if ( isset( $url_args['d'] ) && 'blank' === $url_args['d'] ) {
			$gravatar = apply_filters( 'bp_discussion_blank_option_default_avatar', bboss_get_blank_profile_avatar() );
		} elseif ( isset( $url_args['d'] ) && 'mm' === $url_args['d'] ) {
			$key      = base64_encode( 'https://www.gravatar.com/avatar/' . md5( strtolower( $params['email'] ) ) . '?d=404' );
			$response = get_transient( $key );
			if ( false === $response ) {
				$gravcheck = 'https://www.gravatar.com/avatar/' . md5( strtolower( $params['email'] ) ) . '?d=404';
				$response  = get_headers( $gravcheck );
				set_transient( $key, $response, 3 * HOUR_IN_SECONDS );
			}
			if ( isset( $response[0] ) && $response[0] == 'HTTP/1.1 404 Not Found' ) {

				// Find default avatar option.
				$gravatar = bboss_attachments_get_default_profile_group_avatar_image( $params );

				if ( ! $gravatar || empty( $gravatar ) ) {
					/**
					 * Filters the Gravatar URL host.
					 *
					 * @since BuddyPress 1.0.2
					 *
					 * @param string $value Gravatar URL host.
					 */
					$gravatar_url = apply_filters( 'bp_gravatar_url', 'https://www.gravatar.com/avatar/' );

					// Append email hash to Gravatar.
					$gravatar_url .= md5( strtolower( $params['email'] ) );

					$gravatar = esc_url(
						add_query_arg(
							rawurlencode_deep( array_filter( $url_args ) ),
							$gravatar_url
						)
					);

					$gravatar = apply_filters( 'bp_gravatar_not_found_avatar', $gravatar );
				}

				/**
				 * Filters a default avatar URL.
				 *
				 * @since BuddyBoss 1.8.6
				 *
				 * @param string $avatar_url URL for a default avatar.
				 * @param array  $params     Array of parameters for the request.
				 */
				$gravatar = apply_filters( 'bb_default_fetch_avatar_url_' . $params['object'], $gravatar, $params );

			} else {

				// Set up the Gravatar URL.
				$gravatar = esc_url(
					add_query_arg(
						rawurlencode_deep( array_filter( $url_args ) ),
						$gravatar
					)
				);
			}
		} else {
			// Set up the Gravatar URL.
			$gravatar = esc_url(
				add_query_arg(
					rawurlencode_deep( array_filter( $url_args ) ),
					$gravatar
				)
			);
		}

		// Set up the Gravatar URL.
		// $gravatar = esc_url( add_query_arg(
		// rawurlencode_deep( array_filter( $url_args ) ),
		// $gravatar
		// ) );

		// No avatar was found, and we've been told not to use a gravatar.
	} else {

		// Find default avatar option.
		$gravatar = bboss_attachments_get_default_profile_group_avatar_image( $params );

		if ( ! $gravatar || empty( $gravatar ) ) {
			remove_filter( 'get_avatar_url', 'bb_core_get_avatar_data_url_filter', 10, 3 );
			$gravatar = get_avatar_url(
				$params['email'],
				array(
					'force_default' => true,
					'size'          => $params['width'],
				)
			);
			add_filter( 'get_avatar_url', 'bb_core_get_avatar_data_url_filter', 10, 3 );
		}

		/**
		 * Filters a default avatar URL.
		 *
		 * @since BuddyBoss 1.8.6
		 *
		 * @param string $avatar_url URL for a default avatar.
		 * @param array  $params     Array of parameters for the request.
		 */
		$gravatar = apply_filters( 'bb_default_fetch_avatar_url_' . $params['object'], $gravatar, $params );

		/**
		 * Filters the avatar default when Gravatar is not used.
		 *
		 * This is a variable filter dependent on the avatar type being requested.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param string $value  Default avatar for non-gravatar requests.
		 * @param array  $params Array of parameters for the avatar request.
		 */
		$gravatar = apply_filters( 'bp_core_default_avatar_' . $params['object'], $gravatar, $params );
	}

	/**
	 * Filters a gravatar avatar URL.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param string $avatar_url URL for a gravatar.
	 * @param array  $params     Array of parameters for the request.
	 */
	$gravatar = apply_filters( 'bp_core_fetch_gravatar_url_check', $gravatar, $params );

	if ( true === $params['html'] ) {

		/** This filter is documented in bboss-core/bboss-core-avatars.php */
		return apply_filters( 'bp_core_fetch_avatar', '<img src="' . esc_url( $gravatar, array_merge( wp_allowed_protocols(), array( 'data' ) ) ) . '"' . $html_css_id . $html_class . $html_width . $html_height . $html_alt . $html_title . $extra_attr . ' />', $params, $params['item_id'], $params['avatar_dir'], $html_css_id, $html_width, $html_height, $avatar_folder_url, $avatar_folder_dir );
	} else {

		/** This filter is documented in bboss-core/bboss-core-avatars.php */
		return apply_filters( 'bp_core_fetch_avatar_url', $gravatar, $params );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_fetch_avatar' ) && ! function_exists( 'bp_core_fetch_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_fetch_avatar()}.
	 *
	 * @deprecated Use bboss_core_fetch_avatar() instead.
	 */
	function bp_core_fetch_avatar( $args = '' ) {
		return bboss_core_fetch_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete an existing avatar.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|string $args {
 *     Array of function parameters.
 *     @type bool|int    $item_id    ID of the item whose avatar you're deleting.
 *                                   Defaults to the current item of type $object.
 *     @type string      $object     Object type of the item whose avatar you're
 *                                   deleting. 'user', 'group', 'blog', or custom.
 *                                   Default: 'user'.
 *     @type bool|string $avatar_dir Subdirectory where avatar is located.
 *                                   Default: false, which falls back on the default location
 *                                   corresponding to the $object.
 * }
 * @return bool True on success, false on failure.
 */
function bboss_core_delete_existing_avatar( $args = '' ) {

	$defaults = array(
		'item_id'    => false,
		'item_type'  => null,
		'object'     => 'user', // User OR group OR blog OR custom type (if you use filters).
		'avatar_dir' => false,
	);

	$args = bboss_parse_args( $args, $defaults );
	extract( $args, EXTR_SKIP );

	/**
	 * Filters whether or not to handle deleting an existing avatar.
	 *
	 * If you want to override this function, make sure you return false.
	 *
	 * @since BuddyPress 2.5.1
	 *
	 * @param bool  $value Whether or not to delete the avatar.
	 * @param array $args {
	 *     Array of function parameters.
	 *
	 *     @type bool|int    $item_id    ID of the item whose avatar you're deleting.
	 *                                   Defaults to the current item of type $object.
	 *     @type string      $object     Object type of the item whose avatar you're
	 *                                   deleting. 'user', 'group', 'blog', or custom.
	 *                                   Default: 'user'.
	 *     @type bool|string $avatar_dir Subdirectory where avatar is located.
	 *                                   Default: false, which falls back on the default location
	 *                                   corresponding to the $object.
	 * }
	 */
	if ( ! apply_filters( 'bp_core_pre_delete_existing_avatar', true, $args ) ) {
		return true;
	}

	if ( empty( $item_id ) && empty( $args['item_type'] ) ) {
		if ( 'user' == $object ) {
			$item_id = bboss_displayed_user_id();
		} elseif ( 'group' == $object ) {
			// `buddypress()->groups->current_group` is populated by
			// `BP_Groups_Component`; when groups is deactivated via
			// Settings 2.0, `->groups` is unset and accessing
			// `->current_group->id` would fatal on PHP 8+. Leave
			// `$item_id` at 0 in that case — the `if ( ! $item_id )`
			// guard below will then return false cleanly.
			if (
				bboss_is_active( 'groups' ) &&
				isset( bboss()->groups->current_group->id )
			) {
				$item_id = bboss()->groups->current_group->id;
			}
		} elseif ( 'blog' == $object ) {
			$item_id = get_current_blog_id();
		}

		/** This filter is documented in bboss-core/bboss-core-avatars.php */
		$item_id = apply_filters( 'bp_core_avatar_item_id', $item_id, $object );

		if ( ! $item_id ) {
			return false;
		}
	}

	if ( empty( $avatar_dir ) ) {
		if ( 'user' == $object ) {
			$avatar_dir = 'avatars';
		} elseif ( 'group' == $object ) {
			$avatar_dir = 'group-avatars';
		} elseif ( 'blog' == $object ) {
			$avatar_dir = 'blog-avatars';
		}

		/** This filter is documented in bboss-core/bboss-core-avatars.php */
		$avatar_dir = apply_filters( 'bp_core_avatar_dir', $avatar_dir, $object );

		if ( ! $avatar_dir ) {
			return false;
		}
	}

	/** This filter is documented in bboss-core/bboss-core-avatars.php */
	$avatar_folder_dir = apply_filters( 'bp_core_avatar_folder_dir', bboss_core_avatar_upload_path() . '/' . $avatar_dir . '/' . $item_id, $item_id, $object, $avatar_dir );

	if ( ! is_dir( $avatar_folder_dir ) ) {
		return false;
	}

	if ( $av_dir = opendir( $avatar_folder_dir ) ) {
		while ( false !== ( $avatar_file = readdir( $av_dir ) ) ) {
			if ( ( preg_match( '/-bpfull/', $avatar_file ) || preg_match( '/-bpthumb/', $avatar_file ) ) && '.' != $avatar_file && '..' != $avatar_file ) {
				wp_delete_file( $avatar_folder_dir . '/' . $avatar_file );
			}
		}
		closedir( $av_dir );
	}

	@rmdir( $avatar_folder_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- removes the now-empty avatar directory inside uploads; a non-empty directory is left alone.

	/**
	 * Fires after deleting an existing avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $args Array of arguments used for avatar deletion.
	 */
	do_action( 'bp_core_delete_existing_avatar', $args );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_delete_existing_avatar' ) && ! function_exists( 'bp_core_delete_existing_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_delete_existing_avatar()}.
	 *
	 * @deprecated Use bboss_core_delete_existing_avatar() instead.
	 */
	function bp_core_delete_existing_avatar( $args = '' ) {
		return bboss_core_delete_existing_avatar( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Ajax delete an avatar for a given object and item id.
 *
 * @since BuddyPress 2.3.0
 *
 * @return string|null A JSON object containing success data if the avatar was deleted,
 *                     error message otherwise.
 */
function bboss_avatar_ajax_delete() {
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error();
	}

	$avatar_data              = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked below with check_admin_referer().
	$avatar_data['item_type'] = isset( $_POST['item_type'] ) ? sanitize_text_field( wp_unslash( $_POST['item_type'] ) ) : null;

	if ( empty( $avatar_data['object'] ) || ( empty( $avatar_data['item_id'] ) && empty( $avatar_data['item_type'] ) ) ) {
		wp_send_json_error();
	}

	$nonce = 'bp_delete_avatar_link';
	if ( 'group' === $avatar_data['object'] ) {
		$nonce = 'bp_group_avatar_delete';
	}

	// Check the nonce.
	check_admin_referer( $nonce, 'nonce' );

	// Capability check.
	if ( ! bboss_attachments_current_user_can( 'edit_avatar', $avatar_data ) ) {
		wp_send_json_error();
	}

	// Handle delete.
	if ( bboss_core_delete_existing_avatar(
		array(
			'item_id'   => $avatar_data['item_id'],
			'item_type' => $avatar_data['item_type'],
			'object'    => $avatar_data['object'],
		)
	) ) {

		$avatar = '';
		if ( ! empty( $avatar_data['item_id'] ) || empty( $avatar_data['item_type'] ) ) {
			$avatar = esc_url(
				bboss_core_fetch_avatar(
					array(
						'object'    => $avatar_data['object'],
						'item_id'   => $avatar_data['item_id'],
						'item_type' => $avatar_data['item_type'],
						'html'      => false,
						'type'      => 'full',
					)
				)
			);
		}

		$return = array(
			'avatar'        => html_entity_decode( $avatar, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ),
			'feedback_code' => 4,
			'item_id'       => $avatar_data['item_id'],
		);

		wp_send_json_success( $return );
	} else {
		wp_send_json_error(
			array(
				'feedback_code' => 3,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_ajax_delete' ) && ! function_exists( 'bp_avatar_ajax_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_ajax_delete()}.
	 *
	 * @deprecated Use bboss_avatar_ajax_delete() instead.
	 */
	function bp_avatar_ajax_delete() {
		return bboss_avatar_ajax_delete();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bp_avatar_delete' ), 'bp_avatar_ajax_delete' );

/**
 * Handle avatar uploading.
 *
 * The functions starts off by checking that the file has been uploaded
 * properly using bboss_core_check_avatar_upload(). It then checks that the file
 * size is within limits, and that it has an accepted file extension (jpg, gif,
 * png). If everything checks out, crop the image and move it to its real
 * location.
 *
 * @since BuddyPress 1.1.0
 *
 * @see bboss_core_check_avatar_upload()
 * @see bboss_core_check_avatar_type()
 *
 * @param array  $file              The appropriate entry the from $_FILES superglobal.
 * @param string $upload_dir_filter A filter to be applied to 'upload_dir'.
 * @return bool True on success, false on failure.
 */
function bboss_core_avatar_handle_upload( $file, $upload_dir_filter ) {

	/**
	 * Filters whether or not to handle uploading.
	 *
	 * If you want to override this function, make sure you return false.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param bool   $value             Whether or not to crop.
	 * @param array  $file              Appropriate entry from $_FILES superglobal.
	 * @parma string $upload_dir_filter A filter to be applied to 'upload_dir'.
	 */
	if ( ! apply_filters( 'bp_core_pre_avatar_handle_upload', true, $file, $upload_dir_filter ) ) {
		return true;
	}

	// Setup some variables.
	$bp          = bboss();
	$upload_path = bboss_core_avatar_upload_path();

	// Upload the file.
	$avatar_attachment          = new BBoss_Attachment_Avatar();
	$bp->avatar_admin->original = $avatar_attachment->upload( $file, $upload_dir_filter );

	// In case of an error, stop the process and display a feedback to the user.
	if ( ! empty( $bp->avatar_admin->original['error'] ) ) {
		/* translators: %s: the upload error message. */
		bboss_core_add_message( sprintf( __( 'Upload Failed! Error was: %s', 'buddyboss' ), $bp->avatar_admin->original['error'] ), 'error' );
		return false;
	}

	// The Avatar UI available width.
	$ui_available_width = 0;

	// Try to set the ui_available_width using the avatar_admin global.
	if ( isset( $bp->avatar_admin->ui_available_width ) ) {
		$ui_available_width = $bp->avatar_admin->ui_available_width;
	}

	// Maybe resize.
	$bp->avatar_admin->resized = $avatar_attachment->shrink( $bp->avatar_admin->original['file'], $ui_available_width );
	$bp->avatar_admin->image   = new stdClass();

	if ( is_wp_error( $bp->avatar_admin->resized ) ) {
		/* translators: %s: the upload error message. */
		bboss_core_add_message( sprintf( __( 'Upload Error: %s', 'buddyboss' ), $bp->avatar_admin->resized->get_error_message() ), 'error' );
		return false;
	}

	// We only want to handle one image after resize.
	if ( empty( $bp->avatar_admin->resized ) ) {
		$bp->avatar_admin->image->file = $bp->avatar_admin->original['file'];
		$bp->avatar_admin->image->dir  = str_replace( $upload_path, '', $bp->avatar_admin->original['file'] );
	} else {
		$bp->avatar_admin->image->file = $bp->avatar_admin->resized['path'];
		$bp->avatar_admin->image->dir  = str_replace( $upload_path, '', $bp->avatar_admin->resized['path'] );
		if ( file_exists( $bp->avatar_admin->original['file'] ) ) {
			wp_delete_file( $bp->avatar_admin->original['file'] );
		}
	}

	// Check for WP_Error on what should be an image.
	if ( is_wp_error( $bp->avatar_admin->image->dir ) ) {
		/* translators: %s: the upload error message. */
		bboss_core_add_message( sprintf( __( 'Upload Error: %s', 'buddyboss' ), $bp->avatar_admin->image->dir->get_error_message() ), 'error' );
		return false;
	}

	// If the uploaded image is smaller than the "full" dimensions, throw a warning.
	if ( $avatar_attachment->is_too_small( $bp->avatar_admin->image->file ) ) {
		/* translators: 1: recommended width in pixels, 2: recommended height in pixels. */
		bboss_core_add_message( sprintf( __( 'For best results, upload an image that is %1$spx by %2$spx or larger.', 'buddyboss' ), bboss_core_avatar_full_width(), bboss_core_avatar_full_height() ), 'error' );
	}

	// Set the url value for the image.
	$bp->avatar_admin->image->url = bboss_core_avatar_url() . $bp->avatar_admin->image->dir;

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_handle_upload' ) && ! function_exists( 'bp_core_avatar_handle_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_handle_upload()}.
	 *
	 * @deprecated Use bboss_core_avatar_handle_upload() instead.
	 */
	function bp_core_avatar_handle_upload( $file, $upload_dir_filter ) {
		return bboss_core_avatar_handle_upload( $file, $upload_dir_filter );
	}
}
// @bbwt-com-end compat-layer


/**
 * Ajax upload an avatar.
 *
 * @since BuddyPress 2.3.0
 *
 * @return string|null A JSON object containing success data if the upload succeeded
 *                     error message otherwise.
 */
function bboss_avatar_ajax_upload() {
	if ( ! bboss_is_post_request() ) {
		wp_die();
	}

	/**
	 * Sending the json response will be different if
	 * the current Plupload runtime is html4.
	 */
	$is_html4 = false;
	if ( ! empty( $_POST['html4'] ) ) {
		$is_html4 = true;
	}

	// Check the nonce.
	check_admin_referer( 'bp-uploader' );

	// Init the BuddyPress parameters.
	$bp_params = array();

	// We need it to carry on.
	if ( ! empty( $_POST['bp_params'] ) ) {
		$bp_params = map_deep( wp_unslash( $_POST['bp_params'] ), 'sanitize_text_field' );
	} else {
		bboss_attachments_json_response( false, $is_html4 );
	}

	// We need the object to set the uploads dir filter.
	if ( empty( $bp_params['object'] ) ) {
		bboss_attachments_json_response( false, $is_html4 );
	}

	// Capability check.
	if ( ! bboss_attachments_current_user_can( 'edit_avatar', $bp_params ) ) {
		bboss_attachments_json_response( false, $is_html4 );
	}

	$bp                             = bboss();
	$bp_params['upload_dir_filter'] = '';
	$needs_reset                    = array();

	if ( 'user' === $bp_params['object'] && bboss_is_active( 'xprofile' ) ) {
		$bp_params['upload_dir_filter'] = 'bboss_xprofile_avatar_upload_dir';

		if ( ! bboss_displayed_user_id() && ! empty( $bp_params['item_id'] ) ) {
			$needs_reset            = array(
				'key'   => 'displayed_user',
				'value' => $bp->displayed_user,
			);
			$bp->displayed_user->id = $bp_params['item_id'];
		}
	} elseif ( 'group' === $bp_params['object'] && bboss_is_active( 'groups' ) ) {
		$bp_params['upload_dir_filter'] = 'bboss_groups_avatar_upload_dir';

		if ( ! bboss_get_current_group_id() && ! empty( $bp_params['item_id'] ) ) {
			$needs_reset               = array(
				'component' => 'groups',
				'key'       => 'current_group',
				'value'     => $bp->groups->current_group,
			);
			$bp->groups->current_group = bboss_groups_get_group( $bp_params['item_id'] );
		}
	} else {
		/**
		 * Filter here to deal with other components.
		 *
		 * @since BuddyPress 2.3.0
		 *
		 * @var array $bp_params the BuddyPress Ajax parameters.
		 */
		$bp_params = apply_filters( 'bp_core_avatar_ajax_upload_params', $bp_params );
	}

	if ( ! isset( $bp->avatar_admin ) ) {
		$bp->avatar_admin = new stdClass();
	}

	/**
	 * The BuddyPress upload parameters is including the Avatar UI Available width,
	 * add it to the avatar_admin global for a later use.
	 */
	if ( isset( $bp_params['ui_available_width'] ) ) {
		$bp->avatar_admin->ui_available_width = (int) $bp_params['ui_available_width'];
	}

	// Upload the avatar.
	$avatar = bboss_core_avatar_handle_upload( $_FILES, $bp_params['upload_dir_filter'] );

	// Reset objects.
	if ( ! empty( $needs_reset ) ) {
		if ( ! empty( $needs_reset['component'] ) ) {
			$bp->{$needs_reset['component']}->{$needs_reset['key']} = $needs_reset['value'];
		} else {
			$bp->{$needs_reset['key']} = $needs_reset['value'];
		}
	}

	// Init the feedback message.
	$feedback_message = false;

	if ( ! empty( $bp->template_message ) ) {
		$feedback_message = $bp->template_message;

		// Remove template message.
		$bp->template_message      = false;
		$bp->template_message_type = false;

		@setcookie( 'bp-message', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
		@setcookie( 'bp-message-type', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
	}

	if ( empty( $avatar ) ) {
		// Default upload error.
		$message = __( 'Upload failed.', 'buddyboss' );

		// Use the template message if set.
		if ( ! empty( $feedback_message ) ) {
			$message = $feedback_message;
		}

		// Upload error reply.
		bboss_attachments_json_response(
			false,
			$is_html4,
			array(
				'type'    => 'upload_error',
				'message' => $message,
			)
		);
	}

	if ( empty( $bp->avatar_admin->image->file ) ) {
		bboss_attachments_json_response( false, $is_html4 );
	}

	$uploaded_image = @getimagesize( $bp->avatar_admin->image->file );

	// Set the name of the file.
	$name       = bboss_sanitize_posted_content( $_FILES['file']['name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- file validated and stored by bp_core_avatar_handle_upload() above; only the display name is read, with control characters removed by bb_sanitize_posted_content().
	$name_parts = pathinfo( $name );
	$name       = trim( substr( $name, 0, - ( 1 + strlen( $name_parts['extension'] ) ) ) );

	// Finally return the avatar to the editor.
	bboss_attachments_json_response(
		true,
		$is_html4,
		array(
			'name'     => $name,
			'url'      => $bp->avatar_admin->image->url,
			'width'    => $uploaded_image[0],
			'height'   => $uploaded_image[1],
			'feedback' => $feedback_message,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_ajax_upload' ) && ! function_exists( 'bp_avatar_ajax_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_ajax_upload()}.
	 *
	 * @deprecated Use bboss_avatar_ajax_upload() instead.
	 */
	function bp_avatar_ajax_upload() {
		return bboss_avatar_ajax_upload();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bp_avatar_upload' ), 'bp_avatar_ajax_upload' );

/**
 * Handle avatar webcam capture.
 *
 * @since BuddyPress 2.3.0
 * @since BuddyBoss 3.8.3 The capture is validated as a PNG/JPEG image of limited dimensions and re-encoded
 *                              as a PNG without metadata before it is stored. The item ID must be a whole number.
 *
 * @param string $data    Decoded image data of the capture.
 * @param int    $item_id Item to associate.
 * @return bool True on success, false on failure.
 */
function bboss_avatar_handle_capture( $data = '', $item_id = 0 ) {
	$item_type = isset( $_POST['item_type'] ) ? sanitize_text_field( wp_unslash( $_POST['item_type'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_avatar_ajax_set().

	if ( empty( $data ) || ( empty( $item_id ) && empty( $item_type ) ) ) {
		return false;
	}

	// The item ID names the avatar folder and file, so it has to be a whole number.
	if ( ! empty( $item_id ) && ! is_int( $item_id ) && ! ( is_string( $item_id ) && ctype_digit( $item_id ) ) ) {
		return false;
	}

	$item_id = absint( $item_id );

	/**
	 * Filters whether or not to handle avatar webcam capture.
	 *
	 * If you want to override this function, make sure you return false.
	 *
	 * @since BuddyPress 2.5.1
	 *
	 * @param bool   $value   Whether or not to crop.
	 * @param string $data    Base64 encoded image.
	 * @param int    $item_id Item to associate.
	 */
	if ( ! apply_filters( 'bp_avatar_pre_handle_capture', true, $data, $item_id ) ) {
		return true;
	}

	// The capture must not be bigger than a regular avatar upload.
	if ( ! is_string( $data ) || strlen( $data ) > bboss_core_avatar_original_max_filesize() ) {
		return false;
	}

	/*
	 * The posted data only ever lives in a temporary file outside of the avatars
	 * folder, readable by the server user only. It is checked there, then
	 * re-encoded by the image editor, so only image data produced by the editor
	 * is stored in the avatars folder.
	 */
	if ( ! function_exists( 'wp_tempnam' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$temp_file = wp_tempnam( 'webcam-capture' );

	if ( empty( $temp_file ) ) {
		return false;
	}

	if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
	}
	$file_system_direct = new WP_Filesystem_Direct( false );

	if ( ! $file_system_direct->put_contents( $temp_file, $data, 0600 ) ) {
		wp_delete_file( $temp_file );

		return false;
	}

	// The capture must be a real image of an allowed type.
	$image_info = wp_getimagesize( $temp_file );

	if ( empty( $image_info['mime'] ) || ! in_array( $image_info['mime'], array( 'image/png', 'image/jpeg' ), true ) ) {
		wp_delete_file( $temp_file );

		return false;
	}

	/**
	 * Filters the largest width or height, in pixels, a webcam capture can have.
	 *
	 * The dimensions are read from the image header before the image is decoded,
	 * so a small file declaring huge dimensions is refused before it uses memory.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $max_dimension Largest width or height in pixels. Default 4096.
	 * @param int $item_id       ID of the item the capture is for.
	 */
	$max_dimension = (int) apply_filters( 'bb_avatar_capture_max_dimension', 4096, $item_id );

	if ( empty( $image_info[0] ) || empty( $image_info[1] ) || $image_info[0] > $max_dimension || $image_info[1] > $max_dimension ) {
		wp_delete_file( $temp_file );

		return false;
	}

	$avatar_dir = bboss_core_avatar_upload_path() . '/avatars';

	// It's not a regular upload, we may need to create this folder.
	if ( ! file_exists( $avatar_dir ) ) {
		if ( ! wp_mkdir_p( $avatar_dir ) ) {
			wp_delete_file( $temp_file );

			return false;
		}
	}

	/**
	 * Filters the Avatar folder directory.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param string $avatar_dir Directory for storing avatars.
	 * @param int    $item_id    ID of the item being acted on.
	 * @param string $value      Avatar type.
	 * @param string $value      Avatars word.
	 */
	$avatar_folder_dir = apply_filters( 'bp_core_avatar_folder_dir', $avatar_dir . '/' . $item_id, $item_id, 'user', 'avatars' );

	// It's not a regular upload, we may need to create this folder.
	if ( ! is_dir( $avatar_folder_dir ) ) {
		if ( ! wp_mkdir_p( $avatar_folder_dir ) ) {
			wp_delete_file( $temp_file );

			return false;
		}
	}

	$original_file = $avatar_folder_dir . '/webcam-capture-' . $item_id . '.png';
	$saved         = false;

	/*
	 * Store the capture as a PNG even when the site maps PNG or JPEG images to
	 * another format (eg: WebP): the avatar crop only reads JPEG, PNG and GIF files.
	 */
	$keep_output_format = static function ( $output_format ) {
		unset( $output_format['image/png'], $output_format['image/jpeg'] );

		return $output_format;
	};

	add_filter( 'image_editor_output_format', $keep_output_format, PHP_INT_MAX );

	try {
		$editor = wp_get_image_editor( $temp_file, array( 'mime_type' => $image_info['mime'] ) );

		if ( ! is_wp_error( $editor ) ) {
			$saved = $editor->save( $original_file, 'image/png' );
		}
	} finally {
		remove_filter( 'image_editor_output_format', $keep_output_format, PHP_INT_MAX );
		wp_delete_file( $temp_file );
	}

	if ( empty( $saved ) || is_wp_error( $saved ) || empty( $saved['path'] ) ) {
		return false;
	}

	if ( empty( $saved['mime-type'] ) || 'image/png' !== $saved['mime-type'] ) {
		wp_delete_file( $saved['path'] );

		return false;
	}

	/*
	 * GD does not write the metadata of the posted image. Imagick keeps its text
	 * chunks, comments and profiles, which can hold any text: remove them.
	 */
	if ( $editor instanceof WP_Image_Editor_Imagick ) {
		try {
			$imagick = new Imagick( $saved['path'] );
			$imagick->stripImage();
			$imagick->setOption( 'png:exclude-chunk', 'all' );
			$imagick->writeImage( $saved['path'] );
			$imagick->clear();
		} catch ( Exception $e ) {
			wp_delete_file( $saved['path'] );

			return false;
		}
	}

	$avatar_to_crop = str_replace( bboss_core_avatar_upload_path(), '', $saved['path'] );

	// Crop to default values.
	$crop_args = array(
		'item_id'       => $item_id,
		'item_type'     => $item_type,
		'original_file' => $avatar_to_crop,
		'crop_x'        => 0,
		'crop_y'        => 0,
	);

	$cropped = bboss_core_avatar_handle_crop( $crop_args );

	// The crop removes the capture once it is done, do it when the crop fails too.
	if ( ! $cropped && file_exists( $saved['path'] ) ) {
		wp_delete_file( $saved['path'] );
	}

	return $cropped;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_handle_capture' ) && ! function_exists( 'bp_avatar_handle_capture' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_handle_capture()}.
	 *
	 * @deprecated Use bboss_avatar_handle_capture() instead.
	 */
	function bp_avatar_handle_capture( $data = '', $item_id = 0 ) {
		return bboss_avatar_handle_capture( $data, $item_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Crop an uploaded avatar.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|string $args {
 *     Array of function parameters.
 *
 *     @type string      $object        Object type of the item whose avatar you're
 *                                      handling. 'user', 'group', 'blog', or custom.
 *                                      Default: 'user'.
 *     @type string      $avatar_dir    Subdirectory where avatar should be stored.
 *                                      Default: 'avatars'.
 *     @type bool|int    $item_id       ID of the item that the avatar belongs to.
 *     @type bool|string $original_file Absolute path to the original avatar file.
 *     @type int         $crop_w        Crop width. Default: the global 'full' avatar width,
 *                                      as retrieved by bboss_core_avatar_full_width().
 *     @type int         $crop_h        Crop height. Default: the global 'full' avatar height,
 *                                      as retrieved by bboss_core_avatar_full_height().
 *     @type int         $crop_x        The horizontal starting point of the crop. Default: 0.
 *     @type int         $crop_y        The vertical starting point of the crop. Default: 0.
 * }
 * @return bool True on success, false on failure.
 */
function bboss_core_avatar_handle_crop( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'object'        => 'user',
			'avatar_dir'    => 'avatars',
			'item_id'       => false,
			'item_type'     => null,
			'original_file' => false,
			'crop_w'        => bboss_core_avatar_full_width(),
			'crop_h'        => bboss_core_avatar_full_height(),
			'crop_x'        => 0,
			'crop_y'        => 0,
		)
	);

	/**
	 * Filters whether to do cropping.
	 *
	 * If you want to override this function, make sure you return false.
	 *
	 * @since BuddyBoss 2.0.4
	 *
	 * @param bool  $value Whether to do crop.
	 * @param array $r     Array of parsed arguments for function.
	 */
	if ( apply_filters( 'bp_core_do_avatar_handle_crop', true, $r ) ) {

		/**
		 * Filters whether or not to handle cropping.
		 *
		 * If you want to override this function, make sure you return false.
		 *
		 * @since BuddyPress 1.2.4
		 *
		 * @param bool  $value Whether or not to crop.
		 * @param array $r     Array of parsed arguments for function.
		 */
		if ( ! apply_filters( 'bp_core_pre_avatar_handle_crop', true, $r ) ) {
			return true;
		}
	}

	// Crop the file.
	$avatar_attachment = new BBoss_Attachment_Avatar();
	$cropped           = $avatar_attachment->crop( $r );

	// Check for errors.
	if ( empty( $cropped['full'] ) || empty( $cropped['thumb'] ) || is_wp_error( $cropped['full'] ) || is_wp_error( $cropped['thumb'] ) ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_handle_crop' ) && ! function_exists( 'bp_core_avatar_handle_crop' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_handle_crop()}.
	 *
	 * @deprecated Use bboss_core_avatar_handle_crop() instead.
	 */
	function bp_core_avatar_handle_crop( $args = '' ) {
		return bboss_core_avatar_handle_crop( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Ajax set an avatar for a given object and item id.
 *
 * @since BuddyPress 2.3.0
 *
 * @return string|null A JSON object containing success data if the crop/capture succeeded
 *                     error message otherwise.
 */
function bboss_avatar_ajax_set() {
	if ( ! bboss_is_post_request() ) {
		wp_send_json_error();
	}

	// Check the nonce.
	check_admin_referer( 'bp_avatar_cropstore', 'nonce' );

	$avatar_data = bboss_parse_args(
		$_POST,
		array(
			'crop_w' => bboss_core_avatar_full_width(),
			'crop_h' => bboss_core_avatar_full_height(),
			'crop_x' => 0,
			'crop_y' => 0,
		)
	);

	$avatar_data['item_type'] = isset( $_POST['item_type'] ) ? sanitize_text_field( wp_unslash( $_POST['item_type'] ) ) : null;

	if ( empty( $avatar_data['object'] ) || ( empty( $avatar_data['item_id'] ) && empty( $avatar_data['item_type'] ) ) || empty( $avatar_data['original_file'] ) ) {
		wp_send_json_error();
	}

	// Capability check.
	if ( ! bboss_attachments_current_user_can( 'edit_avatar', $avatar_data ) ) {
		wp_send_json_error();
	}

	if ( ! empty( $avatar_data['type'] ) && 'camera' === $avatar_data['type'] && 'user' === $avatar_data['object'] ) {
		$webcam_avatar = false;

		if ( ! empty( $avatar_data['original_file'] ) ) {
			$webcam_avatar = str_replace( array( 'data:image/png;base64,', ' ' ), array( '', '+' ), $avatar_data['original_file'] );
			$webcam_avatar = base64_decode( $webcam_avatar );
		}

		if ( ! bboss_avatar_handle_capture( $webcam_avatar, $avatar_data['item_id'] ) ) {
			$feedback_code = 1;
			if ( ! bboss_is_gd_or_imagick_library_enabled() ) {
				$feedback_code = 5;
			}

			wp_send_json_error(
				array(
					'feedback_code' => $feedback_code,
				)
			);

		} else {
			$return = array(
				'avatar'        => esc_url(
					bboss_core_fetch_avatar(
						array(
							'object'  => $avatar_data['object'],
							'item_id' => $avatar_data['item_id'],
							'html'    => false,
							'type'    => 'full',
						)
					)
				),
				'feedback_code' => 2,
				'item_id'       => $avatar_data['item_id'],
			);

			/**
			 * Fires if the new avatar was successfully captured.
			 *
			 * @since BuddyPress 1.1.0 Used to inform the avatar was successfully cropped
			 * @since BuddyPress 2.3.4 Add two new parameters to inform about the user id and
			 *              about the way the avatar was set (eg: 'crop' or 'camera')
			 *              Move the action at the right place, once the avatar is set
			 * @since BuddyPress 2.8.0 Added the `$avatar_data` parameter.
			 *
			 * @param string $item_id     Inform about the user id the avatar was set for.
			 * @param string $type        Inform about the way the avatar was set ('camera').
			 * @param array  $avatar_data Array of parameters passed to the avatar handler.
			 */
			do_action( 'xprofile_avatar_uploaded', (int) $avatar_data['item_id'], $avatar_data['type'], $avatar_data );

			wp_send_json_success( $return );
		}

		return;
	}

	$original_file = str_replace( bboss_core_avatar_url(), '', $avatar_data['original_file'] );

	// Set avatars dir & feedback part.
	if ( 'user' === $avatar_data['object'] ) {
		$avatar_dir = 'avatars';

		// Defaults to object-avatars dir.
	} else {
		$avatar_dir = sanitize_key( $avatar_data['object'] ) . '-avatars';
	}

	/**
	 * Update avatar directory based on avatar data conditionally.
	 *
	 * @since BuddyBoss 2.0.4
	 *
	 * @param string $avatar_dir  Avatar Directory
	 * @param array  $avatar_data Avatar Data.
	 */
	$avatar_dir = apply_filters( 'bb_avatar_ajax_set_avatar_dir', $avatar_dir, $avatar_data );

	// Crop args.
	$r = array(
		'item_id'       => $avatar_data['item_id'],
		'item_type'     => $avatar_data['item_type'],
		'object'        => $avatar_data['object'],
		'avatar_dir'    => $avatar_dir,
		'original_file' => $original_file,
		'crop_w'        => $avatar_data['crop_w'],
		'crop_h'        => $avatar_data['crop_h'],
		'crop_x'        => $avatar_data['crop_x'],
		'crop_y'        => $avatar_data['crop_y'],
	);

	// Handle crop.
	if ( bboss_core_avatar_handle_crop( $r ) ) {
		$return = array(
			'avatar'        => esc_url(
				bboss_core_fetch_avatar(
					array(
						'object'    => $avatar_data['object'],
						'item_id'   => $avatar_data['item_id'],
						'item_type' => $avatar_data['item_type'],
						'html'      => false,
						'type'      => 'full',
					)
				)
			),
			'feedback_code' => 2,
			'item_id'       => $avatar_data['item_id'],
		);

		$r['avatar'] = $return['avatar'];

		if ( 'user' === $avatar_data['object'] ) {
			/** This action is documented in bboss-core/bboss-core-avatars.php */
			do_action( 'xprofile_avatar_uploaded', (int) $avatar_data['item_id'], $avatar_data['type'], $r );
		} elseif ( 'group' === $avatar_data['object'] ) {
			/** This action is documented in bboss-groups/bp-groups-screens.php */
			do_action( 'groups_avatar_uploaded', (int) $avatar_data['item_id'], $avatar_data['type'], $r );
		} else {
			/** action to used for other component. **/
			do_action( sanitize_title( $avatar_data['object'] ) . '_avatar_uploaded', (int) $avatar_data['item_id'], $avatar_data['type'], $r );
		}

		wp_send_json_success( $return );
	} else {
		wp_send_json_error(
			array(
				'feedback_code' => 1,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_ajax_set' ) && ! function_exists( 'bp_avatar_ajax_set' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_ajax_set()}.
	 *
	 * @deprecated Use bboss_avatar_ajax_set() instead.
	 */
	function bp_avatar_ajax_set() {
		return bboss_avatar_ajax_set();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bp_avatar_set' ), 'bp_avatar_ajax_set' );

/**
 * Is the current avatar upload error-free?
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $file The $_FILES array.
 * @return bool True if no errors are found. False if there are errors.
 */
function bboss_core_check_avatar_upload( $file ) {
	if ( isset( $file['error'] ) && $file['error'] ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_check_avatar_upload' ) && ! function_exists( 'bp_core_check_avatar_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_check_avatar_upload()}.
	 *
	 * @deprecated Use bboss_core_check_avatar_upload() instead.
	 */
	function bp_core_check_avatar_upload( $file ) {
		return bboss_core_check_avatar_upload( $file );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the file size of the current avatar upload permitted?
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $file The $_FILES array.
 * @return bool True if the avatar is under the size limit, otherwise false.
 */
function bboss_core_check_avatar_size( $file ) {
	if ( $file['file']['size'] > bboss_core_avatar_original_max_filesize() ) {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_check_avatar_size' ) && ! function_exists( 'bp_core_check_avatar_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_check_avatar_size()}.
	 *
	 * @deprecated Use bboss_core_check_avatar_size() instead.
	 */
	function bp_core_check_avatar_size( $file ) {
		return bboss_core_check_avatar_size( $file );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get allowed avatar types.
 *
 * @since BuddyPress 2.3.0
 *
 * @return array
 */
function bboss_core_get_allowed_avatar_types() {
	$allowed_types = bboss_attachments_get_allowed_types( 'avatar' );

	/**
	 * Filters the list of allowed image types.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param array $allowed_types List of image types.
	 */
	$avatar_types = (array) apply_filters( 'bp_core_get_allowed_avatar_types', $allowed_types );

	if ( empty( $avatar_types ) ) {
		$avatar_types = $allowed_types;
	} else {
		$avatar_types = array_intersect( $allowed_types, $avatar_types );
	}

	return array_values( $avatar_types );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_allowed_avatar_types' ) && ! function_exists( 'bp_core_get_allowed_avatar_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_allowed_avatar_types()}.
	 *
	 * @deprecated Use bboss_core_get_allowed_avatar_types() instead.
	 */
	function bp_core_get_allowed_avatar_types() {
		return bboss_core_get_allowed_avatar_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get allowed avatar mime types.
 *
 * @since BuddyPress 2.3.0
 *
 * @return array
 */
function bboss_core_get_allowed_avatar_mimes() {
	$allowed_types = bboss_core_get_allowed_avatar_types();

	return bboss_attachments_get_allowed_mimes( 'avatar', $allowed_types );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_allowed_avatar_mimes' ) && ! function_exists( 'bp_core_get_allowed_avatar_mimes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_allowed_avatar_mimes()}.
	 *
	 * @deprecated Use bboss_core_get_allowed_avatar_mimes() instead.
	 */
	function bp_core_get_allowed_avatar_mimes() {
		return bboss_core_get_allowed_avatar_mimes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the current avatar upload have an allowed file type?
 *
 * Permitted file types are JPG, GIF and PNG.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array $file The $_FILES array.
 * @return bool True if the file extension is permitted, otherwise false.
 */
function bboss_core_check_avatar_type( $file ) {
	return bboss_attachments_check_filetype( $file['file']['tmp_name'], $file['file']['name'], bboss_core_get_allowed_avatar_mimes() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_check_avatar_type' ) && ! function_exists( 'bp_core_check_avatar_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_check_avatar_type()}.
	 *
	 * @deprecated Use bboss_core_check_avatar_type() instead.
	 */
	function bp_core_check_avatar_type( $file ) {
		return bboss_core_check_avatar_type( $file );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch data from the BP root blog's upload directory.
 *
 * @since BuddyPress 1.8.0
 *
 * @param string $type The variable we want to return from the $bp->avatars object.
 *                     Only 'upload_path' and 'url' are supported. Default: 'upload_path'.
 * @return string The avatar upload directory path.
 */
function bboss_core_get_upload_dir( $type = 'upload_path' ) {
	$bp = bboss();

	switch ( $type ) {
		case 'upload_path':
			$constant = 'BBOSS_AVATAR_UPLOAD_PATH';
			$key      = 'basedir';

			break;

		case 'url':
			$constant = 'BBOSS_AVATAR_URL';
			$key      = 'baseurl';

			break;

		default:
			return false;

			break;
	}

	// See if the value has already been calculated and stashed in the $bp global.
	if ( isset( $bp->avatar->$type ) ) {
		$retval = $bp->avatar->$type;
	} else {
		if ( ! isset( $bp->avatar ) ) {
			$bp->avatar = new stdClass();
		}

		// If this value has been set in a constant, just use that.
		if ( defined( $constant ) ) {
			$retval = constant( $constant );
		} else {

			// Use cached upload dir data if available.
			if ( ! empty( $bp->avatar->upload_dir ) ) {
				$upload_dir = $bp->avatar->upload_dir;

				// No cache, so query for it.
			} else {

				// Get upload directory information from current site.
				$upload_dir = bboss_upload_dir();

				// Stash upload directory data for later use.
				$bp->avatar->upload_dir = $upload_dir;
			}

			// Directory does not exist and cannot be created.
			if ( ! empty( $upload_dir['error'] ) ) {
				$retval = '';

			} else {
				$retval = $upload_dir[ $key ];

				// If $key is 'baseurl', check to see if we're on SSL
				// Workaround for WP13941, WP15928, WP19037.
				if ( $key == 'baseurl' && is_ssl() ) {
					$retval = str_replace( 'http://', 'https://', $retval );
				}
			}
		}

		// Stash in $bp for later use.
		$bp->avatar->$type = $retval;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_upload_dir' ) && ! function_exists( 'bp_core_get_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_upload_dir()}.
	 *
	 * @deprecated Use bboss_core_get_upload_dir() instead.
	 */
	function bp_core_get_upload_dir( $type = 'upload_path' ) {
		return bboss_core_get_upload_dir( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the absolute upload path for the WP installation.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string Absolute path to WP upload directory.
 */
function bboss_core_avatar_upload_path() {

	/**
	 * Filters the absolute upload path for the WP installation.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Absolute upload path for the WP installation.
	 */
	return apply_filters( 'bp_core_avatar_upload_path', bboss_core_get_upload_dir() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_upload_path' ) && ! function_exists( 'bp_core_avatar_upload_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_upload_path()}.
	 *
	 * @deprecated Use bboss_core_avatar_upload_path() instead.
	 */
	function bp_core_avatar_upload_path() {
		return bboss_core_avatar_upload_path();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the raw base URL for root site upload location.
 *
 * @since BuddyPress 1.2.0
 *
 * @return string Full URL to current upload location.
 */
function bboss_core_avatar_url() {

	/**
	 * Filters the raw base URL for root site upload location.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $value Raw base URL for the root site upload location.
	 */
	return apply_filters( 'bp_core_avatar_url', bboss_core_get_upload_dir( 'url' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_url' ) && ! function_exists( 'bp_core_avatar_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_url()}.
	 *
	 * @deprecated Use bboss_core_avatar_url() instead.
	 */
	function bp_core_avatar_url() {
		return bboss_core_avatar_url();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if a given user ID has an uploaded avatar.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user whose avatar is being checked.
 * @return bool True if the user has uploaded a local avatar. Otherwise false.
 */
function bboss_get_user_has_avatar( $user_id = 0 ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	$retval = false;
	$avatar = bboss_core_fetch_avatar(
		array(
			'item_id'   => $user_id,
			'item_type' => null,
			'no_grav'   => true,
			'html'      => false,
			'type'      => 'full',
		)
	);

	if ( false !== strpos( $avatar, '/' . $user_id . '/' ) ) {
		$retval = true;
	}

	// Check that the avatar has '/default/USER_ID/' path.
	if ( false !== strpos( $avatar, '/default/' . $user_id . '/' ) ) {
		$retval = false;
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
	 * Filters whether or not a user has an uploaded avatar.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param bool $retval  Whether or not a user has an uploaded avatar.
	 * @param int  $user_id ID of the user being checked.
	 */
	return (bool) apply_filters( 'bp_get_user_has_avatar', $retval, $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_has_avatar' ) && ! function_exists( 'bp_get_user_has_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_has_avatar()}.
	 *
	 * @deprecated Use bboss_get_user_has_avatar() instead.
	 */
	function bp_get_user_has_avatar( $user_id = 0 ) {
		return bboss_get_user_has_avatar( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Utility function for fetching an avatar dimension setting.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $type   Dimension type you're fetching dimensions for. 'thumb'
 *                       or 'full'. Default: 'thumb'.
 * @param string $h_or_w Which dimension is being fetched. 'height' or 'width'.
 *                       Default: 'height'.
 * @return int|bool $dim The dimension.
 */
function bboss_core_avatar_dimension( $type = 'thumb', $h_or_w = 'height' ) {
	$bp  = bboss();
	$dim = isset( $bp->avatar->{$type}->{$h_or_w} ) ? (int) $bp->avatar->{$type}->{$h_or_w} : false;

	/**
	 * Filters the avatar dimension setting.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int|bool $dim    Dimension setting for the type.
	 * @param string   $type   The type of avatar whose dimensions are requested. Default 'thumb'.
	 * @param string   $h_or_w The dimension parameter being requested. Default 'height'.
	 */
	return apply_filters( 'bp_core_avatar_dimension', $dim, $type, $h_or_w );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_dimension' ) && ! function_exists( 'bp_core_avatar_dimension' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_dimension()}.
	 *
	 * @deprecated Use bboss_core_avatar_dimension() instead.
	 */
	function bp_core_avatar_dimension( $type = 'thumb', $h_or_w = 'height' ) {
		return bboss_core_avatar_dimension( $type, $h_or_w );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'thumb' avatar width setting.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The 'thumb' width.
 */
function bboss_core_avatar_thumb_width() {

	/**
	 * Filters the 'thumb' avatar width setting.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the 'thumb' avatar width setting.
	 */
	return apply_filters( 'bp_core_avatar_thumb_width', bboss_core_avatar_dimension( 'thumb', 'width' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_thumb_width' ) && ! function_exists( 'bp_core_avatar_thumb_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_thumb_width()}.
	 *
	 * @deprecated Use bboss_core_avatar_thumb_width() instead.
	 */
	function bp_core_avatar_thumb_width() {
		return bboss_core_avatar_thumb_width();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'thumb' avatar height setting.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The 'thumb' height.
 */
function bboss_core_avatar_thumb_height() {

	/**
	 * Filters the 'thumb' avatar height setting.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the 'thumb' avatar height setting.
	 */
	return apply_filters( 'bp_core_avatar_thumb_height', bboss_core_avatar_dimension( 'thumb', 'height' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_thumb_height' ) && ! function_exists( 'bp_core_avatar_thumb_height' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_thumb_height()}.
	 *
	 * @deprecated Use bboss_core_avatar_thumb_height() instead.
	 */
	function bp_core_avatar_thumb_height() {
		return bboss_core_avatar_thumb_height();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'full' avatar width setting.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The 'full' width.
 */
function bboss_core_avatar_full_width() {

	/**
	 * Filters the 'full' avatar width setting.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the 'full' avatar width setting.
	 */
	return apply_filters( 'bp_core_avatar_full_width', bboss_core_avatar_dimension( 'full', 'width' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_full_width' ) && ! function_exists( 'bp_core_avatar_full_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_full_width()}.
	 *
	 * @deprecated Use bboss_core_avatar_full_width() instead.
	 */
	function bp_core_avatar_full_width() {
		return bboss_core_avatar_full_width();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'full' avatar height setting.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The 'full' height.
 */
function bboss_core_avatar_full_height() {

	/**
	 * Filters the 'full' avatar height setting.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the 'full' avatar height setting.
	 */
	return apply_filters( 'bp_core_avatar_full_height', bboss_core_avatar_dimension( 'full', 'height' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_full_height' ) && ! function_exists( 'bp_core_avatar_full_height' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_full_height()}.
	 *
	 * @deprecated Use bboss_core_avatar_full_height() instead.
	 */
	function bp_core_avatar_full_height() {
		return bboss_core_avatar_full_height();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the max width for original avatar uploads.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The max width for original avatar uploads.
 */
function bboss_core_avatar_original_max_width() {

	/**
	 * Filters the max width for original avatar uploads.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the max width.
	 */
	return apply_filters( 'bp_core_avatar_original_max_width', (int) bboss()->avatar->original_max_width );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_original_max_width' ) && ! function_exists( 'bp_core_avatar_original_max_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_original_max_width()}.
	 *
	 * @deprecated Use bboss_core_avatar_original_max_width() instead.
	 */
	function bp_core_avatar_original_max_width() {
		return bboss_core_avatar_original_max_width();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the max filesize for original avatar uploads.
 *
 * @since BuddyPress 1.5.0
 *
 * @return int The max filesize for original avatar uploads.
 */
function bboss_core_avatar_original_max_filesize() {

	/**
	 * Filters the max filesize for original avatar uploads.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $value Value for the max filesize.
	 */
	return apply_filters( 'bp_core_avatar_original_max_filesize', (int) bboss()->avatar->original_max_filesize );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_original_max_filesize' ) && ! function_exists( 'bp_core_avatar_original_max_filesize' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_original_max_filesize()}.
	 *
	 * @deprecated Use bboss_core_avatar_original_max_filesize() instead.
	 */
	function bp_core_avatar_original_max_filesize() {
		return bboss_core_avatar_original_max_filesize();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the URL of the 'full' default avatar.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 2.6.0 Introduced `$params` and `$object_type` parameters.
 *
 * @param string $type   'local' if the fallback should be the locally-hosted version
 *                       of the mystery person, 'gravatar' if the fallback should be
 *                       Gravatar's version. Default: 'gravatar'.
 * @param array  $params Parameters passed to bboss_core_fetch_avatar().
 * @return string The URL of the default avatar.
 */
function bboss_core_avatar_default( $type = 'gravatar', $params = array() ) {
	// Local override.
	if ( defined( 'BP_AVATAR_DEFAULT' ) ) {
		$avatar = BP_AVATAR_DEFAULT;

		// Use the local default image.
	} elseif ( 'local' === $type ) {
		$size = '';
		if (
			( isset( $params['type'] ) && 'thumb' === $params['type'] && bboss_core_avatar_thumb_width() <= 50 ) ||
			( isset( $params['width'] ) && $params['width'] <= 50 )
		) {

			$size = '-50';
		}

		// Support WP User Avatar Plugin default avatar image.
		$avatar        = '';
		$avatar_option = bboss_get_option( 'avatar_default', 'mystery' );
		if ( 'wp_user_avatar' === $avatar_option ) {
			if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'wp-user-avatar/wp-user-avatar.php' ) ) {
				$default_image_id = bboss_get_option( 'avatar_default_wp_user_avatar', '' );
				if ( '' !== $default_image_id ) {
					$image_attributes = wp_get_attachment_image_src( (int) $default_image_id );
					if ( isset( $image_attributes[0] ) && '' !== $image_attributes[0] ) {
						$avatar = apply_filters( 'bp_core_avatar_default_local_size', $image_attributes[0], $size );
					}
				}
			}
		}

		if ( empty( $avatar ) ) {
			$component = isset( $params['object'] ) ? $params['object'] : 'user';
			$avatar    = apply_filters( 'bp_core_avatar_default_local_size', bboss_attachments_get_default_profile_group_avatar_image( $params ), $size );
		}

		// Use Gravatar's mystery person as fallback.
	} else {
		$size = '';
		if ( isset( $params['type'] ) && 'thumb' === $params['type'] ) {
			$size = bboss_core_avatar_thumb_width();
		} else {
			$size = bboss_core_avatar_full_width();
		}
		$avatar = 'https://www.gravatar.com/avatar/00000000000000000000000000000000?d=mm&amp;s=' . $size;
	}

	/**
	 * Filters the URL of the 'full' default avatar.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.6.0 Added `$params`.
	 *
	 * @param string $avatar URL of the default avatar.
	 * @param array  $params Params provided to bboss_core_fetch_avatar().
	 */
	return apply_filters( 'bp_core_avatar_default', $avatar, $params );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_default' ) && ! function_exists( 'bp_core_avatar_default' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_default()}.
	 *
	 * @deprecated Use bboss_core_avatar_default() instead.
	 */
	function bp_core_avatar_default( $type = 'gravatar', $params = array() ) {
		return bboss_core_avatar_default( $type, $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the URL of the 'thumb' default avatar.
 *
 * Uses Gravatar's mystery-person avatar, unless BP_AVATAR_DEFAULT_THUMB has been
 * defined.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 2.6.0 Introduced `$object_type` parameter.
 *
 * @param string $type   'local' if the fallback should be the locally-hosted version
 *                       of the mystery person, 'gravatar' if the fallback should be
 *                       Gravatar's version. Default: 'gravatar'.
 * @param array  $params Parameters passed to bboss_core_fetch_avatar().
 * @return string The URL of the default avatar thumb.
 */
function bboss_core_avatar_default_thumb( $type = 'gravatar', $params = array() ) {
	// Local override.
	if ( defined( 'BP_AVATAR_DEFAULT_THUMB' ) ) {
		$avatar = BP_AVATAR_DEFAULT_THUMB;

		// Use the local default image.
	} elseif ( 'local' === $type ) {
		$avatar = apply_filters( 'bp_core_avatar_default_thumb_local', bboss_attachments_get_default_profile_group_avatar_image( $params ) );

		// Use Gravatar's mystery person as fallback.
	} else {
		$avatar = 'https://www.gravatar.com/avatar/00000000000000000000000000000000?d=mm&amp;s=' . bboss_core_avatar_thumb_width();
	}

	/**
	 * Filters the URL of the 'thumb' default avatar.
	 *
	 * @since BuddyPress 1.5.0
	 * @since BuddyPress 2.6.0 Added `$params`.
	 *
	 * @param string $avatar URL of the default avatar.
	 * @param string $params Params provided to bboss_core_fetch_avatar().
	 */
	return apply_filters( 'bp_core_avatar_thumb', $avatar, $params );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_default_thumb' ) && ! function_exists( 'bp_core_avatar_default_thumb' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_default_thumb()}.
	 *
	 * @deprecated Use bboss_core_avatar_default_thumb() instead.
	 */
	function bp_core_avatar_default_thumb( $type = 'gravatar', $params = array() ) {
		return bboss_core_avatar_default_thumb( $type, $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset the week parameter of the WordPress main query if needed.
 *
 * When cropping an avatar, a $_POST['w'] var is sent, setting the 'week'
 * parameter of the WordPress main query to this posted var. To avoid
 * notices, we need to make sure this 'week' query var is reset to 0.
 *
 * @since BuddyPress 2.2.0
 *
 * @param WP_Query|null $posts_query The main query object.
 */
function bboss_core_avatar_reset_query( $posts_query = null ) {
	$reset_w = false;

	// Group's avatar edit screen.
	if ( bboss_is_group_admin_page() ) {
		$reset_w = bboss_is_group_admin_screen( 'group-avatar' );

		// Group's avatar create screen.
	} elseif ( bboss_is_group_create() ) {
		/**
		 * We can't use bboss_get_groups_current_create_step().
		 * as it's not set yet
		 */
		$reset_w = 'group-avatar' === bboss_action_variable( 1 );

		// User's change avatar screen.
	} else {
		$reset_w = bboss_is_user_change_avatar();
	}

	// A user or a group is cropping an avatar.
	if ( true === $reset_w && isset( $_POST['avatar-crop-submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only request; only resets the 'w' query var.
		$posts_query->set( 'w', 0 );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_avatar_reset_query' ) && ! function_exists( 'bp_core_avatar_reset_query' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_avatar_reset_query()}.
	 *
	 * @deprecated Use bboss_core_avatar_reset_query() instead.
	 */
	function bp_core_avatar_reset_query( $posts_query = null ) {
		return bboss_core_avatar_reset_query( $posts_query );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_parse_query', 'bp_core_avatar_reset_query', 10, 1 );

/**
 * Checks whether Avatar UI should be loaded.
 *
 * @since BuddyPress 2.3.0
 *
 * @return bool True if Avatar UI should load, false otherwise.
 */
function bboss_avatar_is_front_edit() {
	$retval = false;

	// No need to carry on if the current WordPress version is not supported.
	if ( ! bboss_attachments_is_wp_version_supported() ) {
		return $retval;
	}

	if ( bboss_is_user_change_avatar() && 'crop-image' !== bboss_get_avatar_admin_step() ) {
		$retval = ! bboss_core_get_root_option( 'bp-disable-avatar-uploads' );
	}

	if ( bboss_is_active( 'groups' ) ) {
		// Group creation.
		if ( bboss_is_group_create() && bboss_is_group_creation_step( 'group-avatar' ) && 'crop-image' !== bboss_get_avatar_admin_step() ) {
			$retval = ! bboss_disable_group_avatar_uploads();

			// Group Manage.
		} elseif ( bboss_is_group_admin_page() && bboss_is_group_admin_screen( 'group-avatar' ) && 'crop-image' !== bboss_get_avatar_admin_step() ) {
			$retval = ! bboss_disable_group_avatar_uploads();
		}
	}

	/**
	 * Use this filter if you need to :
	 * - Load the avatar UI for a component that is !groups or !user (return true regarding your conditions)
	 * - Completely disable the avatar UI introduced in 2.3 (eg: __return_false())
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param bool $retval Whether or not to load the Avatar UI.
	 */
	return apply_filters( 'bp_avatar_is_front_edit', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_is_front_edit' ) && ! function_exists( 'bp_avatar_is_front_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_is_front_edit()}.
	 *
	 * @deprecated Use bboss_avatar_is_front_edit() instead.
	 */
	function bp_avatar_is_front_edit() {
		return bboss_avatar_is_front_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks whether the Webcam Avatar UI part should be loaded.
 *
 * @since BuddyPress 2.3.0
 *
 * @global $is_safari
 * @global $is_IE
 *
 * @return bool True to load the Webcam Avatar UI part. False otherwise.
 */
function bboss_avatar_use_webcam() {
	global $is_safari, $is_IE, $is_chrome;
	$browser	= bboss_core_get_browser();
	$is_firefox	= isset( $browser['name'] ) ? 'Firefox' === $browser['b_name'] : false;

	/**
	 * Do not use the webcam feature for mobile devices
	 * to avoid possible confusions.
	 */
	if ( wp_is_mobile() ) {
		return false;
	}

	/**
	 * Bail when the browser does not support getUserMedia.
	 *
	 * @see http://caniuse.com/#feat=stream
	 */
	if ( ( $is_safari && isset( $browser['version'] ) && $browser['version'] < 11 ) || $is_IE || ( ( $is_chrome || $is_firefox ) && ! is_ssl() ) ) {
		return false;
	}

	/**
	 * Use this filter if you need to disable the webcam capture feature
	 * by returning false.
	 *
	 * @since BuddyPress 2.3.0
	 *
	 * @param bool $value Whether or not to load Webcam Avatar UI part.
	 */
	return apply_filters( 'bp_avatar_use_webcam', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_use_webcam' ) && ! function_exists( 'bp_avatar_use_webcam' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_use_webcam()}.
	 *
	 * @deprecated Use bboss_avatar_use_webcam() instead.
	 */
	function bp_avatar_use_webcam() {
		return bboss_avatar_use_webcam();
	}
}
// @bbwt-com-end compat-layer


/**
 * Template function to load the Avatar UI javascript templates.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_avatar_get_templates() {
	if ( ! bboss_avatar_is_front_edit() ) {
		return;
	}

	bboss_attachments_get_template_part( 'avatars/index' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_get_templates' ) && ! function_exists( 'bp_avatar_get_templates' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_get_templates()}.
	 *
	 * @deprecated Use bboss_avatar_get_templates() instead.
	 */
	function bp_avatar_get_templates() {
		return bboss_avatar_get_templates();
	}
}
// @bbwt-com-end compat-layer


/**
 * Trick to check if the theme's BuddyPress templates are up to date.
 *
 * If the "avatar templates" are not including the new template tag, this will
 * help users to get the avatar UI.
 *
 * @since BuddyPress 2.3.0
 */
function bboss_avatar_template_check() {
	if ( ! bboss_avatar_is_front_edit() ) {
		return;
	}

	if ( ! did_action( 'bp_attachments_avatar_check_template' ) ) {
		bboss_attachments_get_template_part( 'avatars/index' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_template_check' ) && ! function_exists( 'bp_avatar_template_check' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_template_check()}.
	 *
	 * @deprecated Use bboss_avatar_template_check() instead.
	 */
	function bp_avatar_template_check() {
		return bboss_avatar_template_check();
	}
}
// @bbwt-com-end compat-layer


/**
 * Inject uploaded profile photo as avatar into get_avatar()
 *
 * @param string|null $data      HTML for the user's avatar. Default null.
 * @param mixed       $id_or_email The avatar to retrieve. Accepts a user_id, Gravatar MD5 hash,
 *                                 user email, WP_User object, WP_Post object, or WP_Comment object.
 * @param array       $args        Arguments passed to get_avatar_url(), after processing.
 *
 * @return mixed|void
 *
 * @since BuddyBoss 1.6.4
 */
function bboss_core_pre_get_avatar_filter( $data, $id_or_email, $args ) {

	if ( isset( $args['force_default'] ) && true === $args['force_default'] ) {
		return $data;
	}

	$user = false;

	// Ugh, hate duplicating code; process the user identifier.
	if ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', absint( $id_or_email ) );
	} elseif ( $id_or_email instanceof WP_User ) {
		// User Object.
		$user = $id_or_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		// Post Object.
		$user = get_user_by( 'id', (int) $id_or_email->post_author );
	} elseif ( $id_or_email instanceof WP_Comment ) {
		if ( ! empty( $id_or_email->user_id ) ) {
			$user = get_user_by( 'id', (int) $id_or_email->user_id );
		}
	} elseif ( is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}

	// No user, so bail.
	if ( false === $user instanceof WP_User ) {
		return $data;
	}

	// Set BuddyPress-specific avatar args.
	$args['item_id'] = $user->ID;
	$args['html']    = false;
	// Use the 'full' type if size is larger than BP's thumb width.
	if ( (int) $args['size'] > bboss_core_avatar_thumb_width() ) {
		$args['type'] = 'full';
	}

	// Get the BuddyPress avatar URL.
	if ( $bp_avatar = bboss_core_fetch_avatar( $args ) ) {
		$url = $bp_avatar;

		// Avatar classes.
		$class = array( 'avatar', 'avatar-' . (int) $args['size'], 'photo' );
		if ( ( isset( $args['found_avatar'] ) && ! $args['found_avatar'] ) || $args['force_default'] ) {
			$class[] = 'avatar-default';
		}
		if ( $args['class'] ) {
			if ( is_array( $args['class'] ) ) {
				$class = array_merge( $class, $args['class'] );
			} else {
				$class[] = $args['class'];
			}
		}

		// Add `loading` attribute.
		$extra_attr = isset( $args['extra_attr'] ) ? $args['extra_attr'] : '';
		$loading    = isset( $args['loading'] ) ? $args['loading'] : '';
		if ( in_array( $loading, array( 'lazy', 'eager' ), true ) && ! preg_match( '/\bloading\s*=/', $extra_attr ) ) {
			if ( ! empty( $extra_attr ) ) {
				$extra_attr .= ' ';
			}
			$extra_attr .= "loading='{$loading}'";
		}

		$data = sprintf(
			"<img alt='%s' src='%s' srcset='%s' class='%s' height='%d' width='%d' %s/>",
			esc_attr( $args['alt'] ),
			esc_url( $url ),
			esc_url( $url ) . ' 2x',
			esc_attr( join( ' ', $class ) ),
			(int) $args['height'],
			(int) $args['width'],
			$extra_attr
		);
	}

	return apply_filters( 'bp_core_pre_get_avatar_data_url_filter', $data, $id_or_email, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_pre_get_avatar_filter' ) && ! function_exists( 'bp_core_pre_get_avatar_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_pre_get_avatar_filter()}.
	 *
	 * @deprecated Use bboss_core_pre_get_avatar_filter() instead.
	 */
	function bp_core_pre_get_avatar_filter( $data, $id_or_email, $args ) {
		return bboss_core_pre_get_avatar_filter( $data, $id_or_email, $args );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'pre_get_avatar', 'bp_core_pre_get_avatar_filter', 10, 3 );

/**
 * Filter {@link get_avatar_url()} to use the BuddyPress user avatar URL.
 *
 * @since BuddyBoss 1.7.3
 *
 * @param  string $retval      The URL of the avatar.
 * @param  mixed  $id_or_email The Gravatar to retrieve. Accepts a user_id, gravatar md5 hash,
 *                             user email, WP_User object, WP_Post object, or WP_Comment object.
 * @param  array  $args        Arguments passed to get_avatar_data(), after processing.
 * @return string
 */
function bboss_bb_core_get_avatar_data_url_filter( $retval, $id_or_email, $args ) {
	$user = null;

	// Added this check for the display proper images in /wp-admin/options-discussion.php page Default Avatar page.
	global $pagenow;
	if ( 'options-discussion.php' === $pagenow ) {
		if ( true === $args['force_default'] && 'mm' === $args['default'] ) {
			return $retval;
		} elseif ( true === $args['force_default'] ) {
			return $retval;
		}
	}

	// Ugh, hate duplicating code; process the user identifier.
	if ( is_numeric( $id_or_email ) ) {
		$user = get_user_by( 'id', absint( $id_or_email ) );
	} elseif ( $id_or_email instanceof WP_User ) {
		// User Object
		$user = $id_or_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		// Post Object
		$user = get_user_by( 'id', (int) $id_or_email->post_author );
	} elseif ( $id_or_email instanceof WP_Comment ) {
		if ( ! empty( $id_or_email->user_id ) ) {
			$user = get_user_by( 'id', (int) $id_or_email->user_id );
		}
	} elseif ( is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}

	// No user, so bail.
	if ( false === $user instanceof WP_User ) {
		return $retval;
	}

	// Set BuddyPress-specific avatar args.
	$args['item_id'] = $user->ID;
	$args['html']    = false;

	// Use the 'full' type if size is larger than BP's thumb width.
	if ( (int) $args['size'] > bboss_core_avatar_thumb_width() ) {
		$args['type'] = 'full';
	}

	// Get the BuddyPress avatar URL.
	if ( $bp_avatar = bboss_core_fetch_avatar( $args ) ) {
		return $bp_avatar;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bb_core_get_avatar_data_url_filter' ) && ! function_exists( 'bb_core_get_avatar_data_url_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bb_core_get_avatar_data_url_filter()}.
	 *
	 * @deprecated Use bboss_bb_core_get_avatar_data_url_filter() instead.
	 */
	function bb_core_get_avatar_data_url_filter( $retval, $id_or_email, $args ) {
		return bboss_bb_core_get_avatar_data_url_filter( $retval, $id_or_email, $args );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'get_avatar_url', 'bb_core_get_avatar_data_url_filter', 10, 3 );
