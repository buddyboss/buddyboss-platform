<?php
/**
 * Core component template tag functions.
 *
 * @package BuddyBoss\Template\Functions
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Output the "options nav", the secondary-level single item navigation menu.
 *
 * Uses the component's nav global to render out the sub navigation for the
 * current component. Each component adds to its sub navigation array within
 * its own setup_nav() function.
 *
 * This sub navigation array is the secondary level navigation, so for profile
 * it contains:
 *      [Public, Edit Profile, Change Avatar]
 *
 * The function will also analyze the current action for the current component
 * to determine whether or not to highlight a particular sub nav item.
 *
 * @since BuddyPress 1.0.0
 *
 *       viewed user.
 *
 * @param string $parent_slug Options nav slug.
 * @return string
 */
function bboss_get_options_nav( $parent_slug = '' ) {
	$bp = bboss();

	// If we are looking at a member profile, then the we can use the current
	// component as an index. Otherwise we need to use the component's root_slug.
	$component_index = ! empty( $bp->displayed_user ) ? bboss_current_component() : bboss_get_root_slug( bboss_current_component() );
	$selected_item   = bboss_current_action();

	// Default to the Members nav.
	if ( ! bboss_is_single_item() ) {
		// Set the parent slug, if not provided.
		if ( empty( $parent_slug ) ) {
			$parent_slug = $component_index;
		}

		$secondary_nav_items = $bp->members->nav->get_secondary( array( 'parent_slug' => $parent_slug ) );

		if ( ! $secondary_nav_items ) {
			return false;
		}

		// For a single item, try to use the component's nav.
	} else {
		$current_item          = bboss_current_item();
		$single_item_component = bboss_current_component();

		// Adjust the selected nav item for the current single item if needed.
		if ( ! empty( $parent_slug ) ) {
			$current_item  = $parent_slug;
			$selected_item = bboss_action_variable( 0 );
		}

		// If the nav is not defined by the parent component, look in the Members nav.
		if ( ! isset( $bp->{$single_item_component}->nav ) ) {
			$secondary_nav_items = $bp->members->nav->get_secondary( array( 'parent_slug' => $current_item ) );
		} else {
			$secondary_nav_items = $bp->{$single_item_component}->nav->get_secondary( array( 'parent_slug' => $current_item ) );
		}

		if ( ! $secondary_nav_items ) {
			return false;
		}
	}

	// Loop through each navigation item.
	foreach ( $secondary_nav_items as $subnav_item ) {
		if ( empty( $subnav_item->user_has_access ) ) {
			continue;
		}

		// If the current action or an action variable matches the nav item id, then add a highlight CSS class.
		if ( $subnav_item->slug === $selected_item ) {
			$selected = ' class="current selected"';
		} else {
			$selected = '';
		}

		// List type depends on our current component.
		$list_type = bboss_is_group() ? 'groups' : 'personal';

		/**
		 * Filters the "options nav", the secondary-level single item navigation menu.
		 *
		 * This is a dynamic filter that is dependent on the provided css_id value.
		 *
		 * @since BuddyPress 1.1.0
		 *
		 * @param string $value         HTML list item for the submenu item.
		 * @param array  $subnav_item   Submenu array item being displayed.
		 * @param string $selected_item Current action.
		 */
		echo wp_kses_post( apply_filters( 'bp_get_options_nav_' . $subnav_item->css_id, '<li id="' . esc_attr( $subnav_item->css_id . '-' . $list_type . '-li' ) . '" ' . $selected . '><a id="' . esc_attr( $subnav_item->css_id ) . '" href="' . esc_url( $subnav_item->link ) . '">' . $subnav_item->name . '</a></li>', $subnav_item, $selected_item ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_options_nav' ) && ! function_exists( 'bp_get_options_nav' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_options_nav()}.
	 *
	 * @deprecated Use bboss_get_options_nav() instead.
	 */
	function bp_get_options_nav( $parent_slug = '' ) {
		return bboss_get_options_nav( $parent_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'bp_options_title' property from the BP global.
 *
 * Not currently used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_get_options_title() {
	$bp = bboss();

	if ( empty( $bp->bp_options_title ) ) {
		$bp->bp_options_title = __( 'Options', 'buddyboss' );
	}

	// Already escaped before the filter; wp_kses_post() keeps entities as they are instead of encoding them twice.
	echo wp_kses_post( apply_filters( 'bp_get_options_title', esc_attr( $bp->bp_options_title ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_options_title' ) && ! function_exists( 'bp_get_options_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_options_title()}.
	 *
	 * @deprecated Use bboss_get_options_title() instead.
	 */
	function bp_get_options_title() {
		return bboss_get_options_title();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the directory title for a component.
 *
 * Used for the <title> element and the page header on the component directory
 * page.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $component Component to get directory title for.
 * @return string
 */
function bboss_get_directory_title( $component = '' ) {
	$title = '';

	// Use the string provided by the component.
	if ( ! empty( bboss()->{$component}->directory_title ) ) {
		$title = bboss()->{$component}->directory_title;

		// If none is found, concatenate.
	} elseif ( isset( bboss()->{$component}->name ) ) {
		/* translators: %s: component name. */
		$title = sprintf( __( '%s Directory', 'buddyboss' ), bboss()->{$component}->name );
	}

	/**
	 * Filters the directory title for a component.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $title     Text to be used in <title> tag.
	 * @param string $component Current componet being displayed.
	 */
	return apply_filters( 'bp_get_directory_title', $title, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_directory_title' ) && ! function_exists( 'bp_get_directory_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_directory_title()}.
	 *
	 * @deprecated Use bboss_get_directory_title() instead.
	 */
	function bp_get_directory_title( $component = '' ) {
		return bboss_get_directory_title( $component );
	}
}
// @bbwt-com-end compat-layer


/** Avatars *******************************************************************/

/**
 * Check to see if there is an options avatar.
 *
 * An options avatar is an avatar for something like a group, or a friend.
 * Basically an avatar that appears in the sub nav options bar.
 *
 * Not currently used in BuddyPress.
 *
 * @return bool $value Returns true if an options avatar has been set, otherwise false.
 */
function bboss_has_options_avatar() {
	return (bool) bboss()->bp_options_avatar;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_options_avatar' ) && ! function_exists( 'bp_has_options_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_options_avatar()}.
	 *
	 * @deprecated Use bboss_has_options_avatar() instead.
	 */
	function bp_has_options_avatar() {
		return bboss_has_options_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the options avatar.
 *
 * Not currently used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_get_options_avatar() {
	echo wp_kses_post( apply_filters( 'bp_get_options_avatar', bboss()->bp_options_avatar ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_options_avatar' ) && ! function_exists( 'bp_get_options_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_options_avatar()}.
	 *
	 * @deprecated Use bboss_get_options_avatar() instead.
	 */
	function bp_get_options_avatar() {
		return bboss_get_options_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a comment author's avatar.
 *
 * Not currently used in BuddyPress.
 */
function bboss_comment_author_avatar() {
	global $comment;

	if ( function_exists( 'bboss_core_fetch_avatar' ) ) {
		echo wp_kses_post(
			apply_filters(
				'bp_comment_author_avatar',
				bboss_core_fetch_avatar(
					array(
						'item_id' => $comment->user_id,
						'type'    => 'thumb',
						/* translators: %s: member display name. */
						'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_core_get_user_displayname( $comment->user_id ) ),
					)
				)
			)
		);
	} elseif ( function_exists( 'get_avatar' ) ) {
		get_avatar();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_comment_author_avatar' ) && ! function_exists( 'bp_comment_author_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_comment_author_avatar()}.
	 *
	 * @deprecated Use bboss_comment_author_avatar() instead.
	 */
	function bp_comment_author_avatar() {
		return bboss_comment_author_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a post author's avatar.
 *
 * Not currently used in BuddyPress.
 */
function bboss_post_author_avatar() {
	global $post;

	if ( function_exists( 'bboss_core_fetch_avatar' ) ) {
		echo wp_kses_post(
			apply_filters(
				'bp_post_author_avatar',
				bboss_core_fetch_avatar(
					array(
						'item_id' => $post->post_author,
						'type'    => 'thumb',
						/* translators: %s: member display name. */
						'alt'     => sprintf( __( 'Profile photo of %s', 'buddyboss' ), bboss_core_get_user_displayname( $post->post_author ) ),
					)
				)
			)
		);
	} elseif ( function_exists( 'get_avatar' ) ) {
		get_avatar();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_post_author_avatar' ) && ! function_exists( 'bp_post_author_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_post_author_avatar()}.
	 *
	 * @deprecated Use bboss_post_author_avatar() instead.
	 */
	function bp_post_author_avatar() {
		return bboss_post_author_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the current avatar upload step.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_avatar_admin_step() {
	echo esc_html( bboss_get_avatar_admin_step() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_admin_step' ) && ! function_exists( 'bp_avatar_admin_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_admin_step()}.
	 *
	 * @deprecated Use bboss_avatar_admin_step() instead.
	 */
	function bp_avatar_admin_step() {
		return bboss_avatar_admin_step();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the current avatar upload step.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string The current avatar upload step. Returns 'upload-image'
	 *         if none is found.
	 */
function bboss_get_avatar_admin_step() {
	$bp         = bboss();
	$step       = isset( $bp->avatar_admin->step )
		? $step = $bp->avatar_admin->step
		: 'upload-image';

	/**
	 * Filters the current avatar upload step.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $step The current avatar upload step.
	 */
	return apply_filters( 'bp_get_avatar_admin_step', $step );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_avatar_admin_step' ) && ! function_exists( 'bp_get_avatar_admin_step' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_avatar_admin_step()}.
	 *
	 * @deprecated Use bboss_get_avatar_admin_step() instead.
	 */
	function bp_get_avatar_admin_step() {
		return bboss_get_avatar_admin_step();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the URL of the avatar to crop.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_avatar_to_crop() {
	echo esc_url( bboss_get_avatar_to_crop() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_to_crop' ) && ! function_exists( 'bp_avatar_to_crop' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_to_crop()}.
	 *
	 * @deprecated Use bboss_avatar_to_crop() instead.
	 */
	function bp_avatar_to_crop() {
		return bboss_avatar_to_crop();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the URL of the avatar to crop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string URL of the avatar awaiting cropping.
	 */
function bboss_get_avatar_to_crop() {
	$bp  = bboss();
	$url = isset( $bp->avatar_admin->image->url )
		? $bp->avatar_admin->image->url
		: '';

	/**
	 * Filters the URL of the avatar to crop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $url URL for the avatar.
	 */
	return apply_filters( 'bp_get_avatar_to_crop', $url );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_avatar_to_crop' ) && ! function_exists( 'bp_get_avatar_to_crop' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_avatar_to_crop()}.
	 *
	 * @deprecated Use bboss_get_avatar_to_crop() instead.
	 */
	function bp_get_avatar_to_crop() {
		return bboss_get_avatar_to_crop();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the relative file path to the avatar to crop.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_avatar_to_crop_src() {
	echo esc_url( bboss_get_avatar_to_crop_src() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_to_crop_src' ) && ! function_exists( 'bp_avatar_to_crop_src' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_to_crop_src()}.
	 *
	 * @deprecated Use bboss_avatar_to_crop_src() instead.
	 */
	function bp_avatar_to_crop_src() {
		return bboss_avatar_to_crop_src();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the relative file path to the avatar to crop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string Relative file path to the avatar.
	 */
function bboss_get_avatar_to_crop_src() {
	$bp  = bboss();
	// The avatar upload path is already removed from this value where it is set, in bp_core_avatar_handle_upload().
	$src = isset( $bp->avatar_admin->image->dir )
		? $bp->avatar_admin->image->dir
		: '';

	/**
	 * Filters the relative file path to the avatar to crop.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $src Relative file path for the avatar.
	 */
	return apply_filters( 'bp_get_avatar_to_crop_src', $src );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_avatar_to_crop_src' ) && ! function_exists( 'bp_get_avatar_to_crop_src' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_avatar_to_crop_src()}.
	 *
	 * @deprecated Use bboss_get_avatar_to_crop_src() instead.
	 */
	function bp_get_avatar_to_crop_src() {
		return bboss_get_avatar_to_crop_src();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the avatar cropper <img> markup.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_avatar_cropper() {
	?>
	<img id="avatar-to-crop" class="avatar" src="<?php echo esc_url( bboss()->avatar_admin->image ); ?>" />
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_cropper' ) && ! function_exists( 'bp_avatar_cropper' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_cropper()}.
	 *
	 * @deprecated Use bboss_avatar_cropper() instead.
	 */
	function bp_avatar_cropper() {
		return bboss_avatar_cropper();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the name of the BP site. Used in RSS headers.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_site_name() {
	echo esc_html( bboss_get_site_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_site_name' ) && ! function_exists( 'bp_site_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_site_name()}.
	 *
	 * @deprecated Use bboss_site_name() instead.
	 */
	function bp_site_name() {
		return bboss_site_name();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Returns the name of the BP site. Used in RSS headers.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string
	 */
function bboss_get_site_name() {

	/**
	 * Filters the name of the BP site. Used in RSS headers.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Current BP site name.
	 */
	return apply_filters( 'bp_site_name', get_bloginfo( 'name', 'display' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_site_name' ) && ! function_exists( 'bp_get_site_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_site_name()}.
	 *
	 * @deprecated Use bboss_get_site_name() instead.
	 */
	function bp_get_site_name() {
		return bboss_get_site_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Format a date based on a UNIX timestamp.
 *
 * This function can be used to turn a UNIX timestamp into a properly formatted
 * (and possibly localized) string, userful for ouputting the date & time an
 * action took place.
 *
 * Not to be confused with `bboss_core_time_since()`, this function is best used
 * for displaying a more exact date and time vs. a human-readable time.
 *
 * Note: This function may be improved or removed at a later date, as it is
 * hardly used and adds an additional layer of complexity to calculating dates
 * and times together with timezone offsets and i18n.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int|string $time         The UNIX timestamp to be formatted.
 * @param bool       $exclude_time Optional. True to return only the month + day, false
 *                                 to return month, day, and time. Default: false.
 * @param bool       $gmt          Optional. True to display in local time, false to
 *                                  leave in GMT. Default: true.
 * @return mixed A string representation of $time, in the format
 *               "March 18, 2014 at 2:00 pm" (or whatever your
 *               'date_format' and 'time_format' settings are
 *               on your root blog). False on failure.
 */
function bboss_format_time( $time = '', $exclude_time = false, $gmt = true ) {

	// Bail if time is empty or not numeric
	// @todo We should output something smarter here.
	if ( empty( $time ) || ! is_numeric( $time ) ) {
		return false;
	}

	// Get GMT offset from root blog.
	if ( true === $gmt ) {

		// Use Timezone string if set.
		$timezone_string = bboss_get_option( 'timezone_string' );
		if ( ! empty( $timezone_string ) ) {
			$timezone_object = timezone_open( $timezone_string );
			$datetime_object = date_create( "@{$time}" );

			if ( false !== $timezone_object && false !== $datetime_object ) {
				$timezone_offset = timezone_offset_get( $timezone_object, $datetime_object ) / HOUR_IN_SECONDS;
			} else {
				$timezone_offset = bboss_get_option( 'gmt_offset' );
			}

			// Fall back on less reliable gmt_offset.
		} else {
			$timezone_offset = bboss_get_option( 'gmt_offset' );
		}

		// Calculate time based on the offset.
		$calculated_time = $time + ( $timezone_offset * HOUR_IN_SECONDS );

		// No localizing, so just use the time that was submitted.
	} else {
		$calculated_time = $time;
	}

	// Formatted date: "March 18, 2014".
	$formatted_date = date_i18n( bboss_get_option( 'date_format' ), $calculated_time, $gmt );

	// Should we show the time also?
	if ( true !== $exclude_time ) {

		// Formatted time: "2:00 pm".
		$formatted_time = date_i18n( bboss_get_option( 'time_format' ), $calculated_time, $gmt );

		// Return string formatted with date and time.
		/* translators: 1: formatted date, 2: formatted time. */
		$formatted_date = sprintf( esc_html__( '%1$s at %2$s', 'buddyboss' ), $formatted_date, $formatted_time );
	}

	/**
	 * Filters the date based on a UNIX timestamp.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $formatted_date Formatted date from the timestamp.
	 */
	return apply_filters( 'bp_format_time', $formatted_date );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_format_time' ) && ! function_exists( 'bp_format_time' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_format_time()}.
	 *
	 * @deprecated Use bboss_format_time() instead.
	 */
	function bp_format_time( $time = '', $exclude_time = false, $gmt = true ) {
		return bboss_format_time( $time, $exclude_time, $gmt );
	}
}
// @bbwt-com-end compat-layer


/**
 * Select between two dynamic strings, according to context.
 *
 * This function can be used in cases where a phrase used in a template will
 * differ for a user looking at his own profile and a user looking at another
 * user's profile (eg, "My Connections" and "Joe's Connections"). Pass both versions
 * of the phrase, and bboss_word_or_name() will detect which is appropriate, and
 * do the necessary argument swapping for dynamic phrases.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $youtext    The "you" version of the phrase (eg "Your Connections").
 * @param string $nametext   The other-user version of the phrase. Should be in
 *                           a format appropriate for sprintf() - use %s in place of the displayed
 *                           user's name (eg "%'s Connections").
 * @param bool   $capitalize Optional. Force into title case. Default: true.
 * @param bool   $echo       Optional. True to echo the results, false to return them.
 *                           Default: true.
 * @return string|null $nametext If ! $echo, returns the appropriate string.
 */
function bboss_word_or_name( $youtext, $nametext, $capitalize = true, $echo = true ) {

	if ( ! empty( $capitalize ) ) {
		$youtext = bboss_core_ucfirst( $youtext );
	}

	if ( bboss_displayed_user_id() == bboss_loggedin_user_id() ) {
		if ( true == $echo ) {

			/**
			 * Filters the text used based on context of own profile or someone else's profile.
			 *
			 * @since BuddyPress 1.0.0
			 *
			 * @param string $youtext Context-determined string to display.
			 */
			echo esc_html( apply_filters( 'bp_word_or_name', $youtext ) );
		} else {

			/** This filter is documented in bboss-core/bboss-core-template.php */
			return apply_filters( 'bp_word_or_name', $youtext );
		}
	} else {
		$fullname = bboss_get_displayed_user_fullname();
		$fullname = (array) explode( ' ', $fullname );
		$nametext = sprintf( $nametext, $fullname[0] );
		if ( true == $echo ) {

			/** This filter is documented in bboss-core/bboss-core-template.php */
			echo esc_html( apply_filters( 'bp_word_or_name', $nametext ) );
		} else {

			/** This filter is documented in bboss-core/bboss-core-template.php */
			return apply_filters( 'bp_word_or_name', $nametext );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_word_or_name' ) && ! function_exists( 'bp_word_or_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_word_or_name()}.
	 *
	 * @deprecated Use bboss_word_or_name() instead.
	 */
	function bp_word_or_name( $youtext, $nametext, $capitalize = true, $echo = true ) {
		return bboss_word_or_name( $youtext, $nametext, $capitalize, $echo );
	}
}
// @bbwt-com-end compat-layer


/**
 * Do the 'bp_styles' action, and call wp_print_styles().
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_styles() {
	/**
	 * @todo add title/description
	 *
	 * @since BuddyBoss 1.0.0
	 */
	do_action( 'bp_styles' );
	wp_print_styles();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_styles' ) && ! function_exists( 'bp_styles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_styles()}.
	 *
	 * @deprecated Use bboss_styles() instead.
	 */
	function bp_styles() {
		return bboss_styles();
	}
}
// @bbwt-com-end compat-layer


/** Search Form ***************************************************************/

/**
 * Return the "action" attribute for search forms.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string URL action attribute for search forms, eg example.com/search/.
 */
function bboss_search_form_action() {

	/**
	 * Filters the "action" attribute for search forms.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Search form action url.
	 */
	return apply_filters( 'bp_search_form_action', trailingslashit( bboss_get_root_domain() . '/' . bboss_get_search_slug() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_form_action' ) && ! function_exists( 'bp_search_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_form_action()}.
	 *
	 * @deprecated Use bboss_search_form_action() instead.
	 */
	function bp_search_form_action() {
		return bboss_search_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Generate the basic search form as used in BP-Default's header.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string HTML <select> element.
 */
function bboss_search_form_type_select() {

	$options = array();

	if ( bboss_is_active( 'xprofile' ) ) {
		$options['members'] = __( 'Members', 'buddyboss' );
	}

	if ( bboss_is_active( 'groups' ) ) {
		$options['groups'] = __( 'Groups', 'buddyboss' );
	}

	if ( bboss_is_active( 'blogs' ) && is_multisite() ) {
		$options['blogs'] = __( 'Blogs', 'buddyboss' );
	}

	$options['posts'] = __( 'Posts', 'buddyboss' );

	// Eventually this won't be needed and a page will be built to integrate all search results.
	$selection_box  = '<label for="search-which" class="accessibly-hidden">' . __( 'Search these:', 'buddyboss' ) . '</label>';
	$selection_box .= '<select name="search-which" id="search-which" style="width: auto">';

	/**
	 * Filters all of the component options available for search scope.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param array $options Array of options to add to select field.
	 */
	$options = apply_filters( 'bp_search_form_type_select_options', $options );
	foreach ( (array) $options as $option_value => $option_title ) {
		$selection_box .= sprintf( '<option value="%s">%s</option>', $option_value, $option_title );
	}

	$selection_box .= '</select>';

	/**
	 * Filters the complete <select> input used for search scope.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $selection_box <select> input for selecting search scope.
	 */
	return apply_filters( 'bp_search_form_type_select', $selection_box );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_form_type_select' ) && ! function_exists( 'bp_search_form_type_select' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_form_type_select()}.
	 *
	 * @deprecated Use bboss_search_form_type_select() instead.
	 */
	function bp_search_form_type_select() {
		return bboss_search_form_type_select();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'name' attribute for search form input element.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $component See bboss_get_search_input_name().
 */
function bboss_search_input_name( $component = '' ) {
	echo esc_attr( bboss_get_search_input_name( $component ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_input_name' ) && ! function_exists( 'bp_search_input_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_input_name()}.
	 *
	 * @deprecated Use bboss_search_input_name() instead.
	 */
	function bp_search_input_name( $component = '' ) {
		return bboss_search_input_name( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the 'name' attribute for the search form input element.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $component Component name. Defaults to current component.
 * @return string Text for the 'name' attribute.
 */
function bboss_get_search_input_name( $component = '' ) {
	if ( ! $component ) {
		$component = bboss_current_component();
	}

	$bp = bboss();

	$name = '';
	if ( isset( $bp->{$component}->id ) ) {
		$name = $bp->{$component}->id . '_search';
	}

	return $name;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_search_input_name' ) && ! function_exists( 'bp_get_search_input_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_search_input_name()}.
	 *
	 * @deprecated Use bboss_get_search_input_name() instead.
	 */
	function bp_get_search_input_name( $component = '' ) {
		return bboss_get_search_input_name( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the placeholder text for the search box for a given component.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $component See bboss_get_search_placeholder().
 */
function bboss_search_placeholder( $component = '' ) {
	echo esc_attr( bboss_get_search_placeholder( $component ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_placeholder' ) && ! function_exists( 'bp_search_placeholder' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_placeholder()}.
	 *
	 * @deprecated Use bboss_search_placeholder() instead.
	 */
	function bp_search_placeholder( $component = '' ) {
		return bboss_search_placeholder( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the placeholder text for the search box for a given component.
 *
 * @since BuddyPress 2.7.0
 *
 * @param string $component Component name. Defaults to current component.
 * @return string Placeholder text for the search field.
 */
function bboss_get_search_placeholder( $component = '' ) {
	$query_arg = bboss_core_get_component_search_query_arg( $component );

	if ( $query_arg && ! empty( $_REQUEST[ $query_arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; search term shown back in the search box.
		$placeholder = sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; search term shown back in the search box, escaped with esc_attr() in bp_search_placeholder().
	} else {
		$placeholder = bboss_get_search_default_text( $component );
	}

	return $placeholder;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_search_placeholder' ) && ! function_exists( 'bp_get_search_placeholder' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_search_placeholder()}.
	 *
	 * @deprecated Use bboss_get_search_placeholder() instead.
	 */
	function bp_get_search_placeholder( $component = '' ) {
		return bboss_get_search_placeholder( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the default text for the search box for a given component.
 *
 * @since BuddyPress 1.5.0
 *
 * @see bboss_get_search_default_text()
 *
 * @param string $component See {@link bboss_get_search_default_text()}.
 */
function bboss_search_default_text( $component = '' ) {
	echo esc_html( bboss_get_search_default_text( $component ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_default_text' ) && ! function_exists( 'bp_search_default_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_default_text()}.
	 *
	 * @deprecated Use bboss_search_default_text() instead.
	 */
	function bp_search_default_text( $component = '' ) {
		return bboss_search_default_text( $component );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the default text for the search box for a given component.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $component Component name. Default: current component.
	 * @return string Placeholder text for search field.
	 */
function bboss_get_search_default_text( $component = '' ) {

	$bp = bboss();

	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	$default_text = __( 'Search anything&hellip;', 'buddyboss' );

	// Most of the time, $component will be the actual component ID.
	if ( ! empty( $component ) ) {
		if ( ! empty( $bp->{$component}->search_string ) ) {
			$default_text = $bp->{$component}->search_string;
		} else {
			// When the request comes through AJAX, we need to get the component
			// name out of $bp->pages.
			if ( ! empty( $bp->pages->{$component}->slug ) ) {
				$key = $bp->pages->{$component}->slug;
				if ( ! empty( $bp->{$key}->search_string ) ) {
					$default_text = $bp->{$key}->search_string;
				}
			}
		}
	}

	/**
	 * Filters the default text for the search box for a given component.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $default_text Default text for search box.
	 * @param string $component    Current component displayed.
	 */
	return apply_filters( 'bp_get_search_default_text', $default_text, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_search_default_text' ) && ! function_exists( 'bp_get_search_default_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_search_default_text()}.
	 *
	 * @deprecated Use bboss_get_search_default_text() instead.
	 */
	function bp_get_search_default_text( $component = '' ) {
		return bboss_get_search_default_text( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire the 'bp_custom_profile_boxes' action.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_custom_profile_boxes() {
	do_action( 'bp_custom_profile_boxes' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_profile_boxes' ) && ! function_exists( 'bp_custom_profile_boxes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_profile_boxes()}.
	 *
	 * @deprecated Use bboss_custom_profile_boxes() instead.
	 */
	function bp_custom_profile_boxes() {
		return bboss_custom_profile_boxes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire the 'bp_custom_profile_sidebar_boxes' action.
 *
 * No longer used in BuddyPress.
 *
 * @todo Deprecate.
 */
function bboss_custom_profile_sidebar_boxes() {
	do_action( 'bp_custom_profile_sidebar_boxes' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_custom_profile_sidebar_boxes' ) && ! function_exists( 'bp_custom_profile_sidebar_boxes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_custom_profile_sidebar_boxes()}.
	 *
	 * @deprecated Use bboss_custom_profile_sidebar_boxes() instead.
	 */
	function bp_custom_profile_sidebar_boxes() {
		return bboss_custom_profile_sidebar_boxes();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the attributes for a form field.
 *
 * @since BuddyPress 2.2.0
 *
 * @param string $name       The field name to output attributes for.
 * @param array  $attributes Array of existing attributes to add.
 */
function bboss_form_field_attributes( $name = '', $attributes = array() ) {
	echo bboss_get_form_field_attributes( $name, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns attribute markup built with esc_attr(); escaping it again would corrupt the attribute.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_form_field_attributes' ) && ! function_exists( 'bp_form_field_attributes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_form_field_attributes()}.
	 *
	 * @deprecated Use bboss_form_field_attributes() instead.
	 */
	function bp_form_field_attributes( $name = '', $attributes = array() ) {
		return bboss_form_field_attributes( $name, $attributes );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the attributes for a form field.
	 *
	 * Primarily to add better support for touchscreen devices, but plugin devs
	 * can use the 'bp_get_form_field_extra_attributes' filter for further
	 * manipulation.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param string $name       The field name to get attributes for.
	 * @param array  $attributes Array of existing attributes to add.
	 * @return string
	 */
function bboss_get_form_field_attributes( $name = '', $attributes = array() ) {
	$retval = '';

	if ( empty( $attributes ) ) {
		$attributes = array();
	}

	$name = strtolower( $name );

	switch ( $name ) {
		case 'username':
		case 'blogname':
			$attributes['autocomplete']   = 'off';
			$attributes['autocapitalize'] = 'none';
			break;

		case 'email':
			if ( wp_is_mobile() ) {
				$attributes['autocapitalize'] = 'none';
			}
			break;

		case 'password':
			$attributes['spellcheck']   = 'false';
			$attributes['autocomplete'] = 'off';

			if ( wp_is_mobile() ) {
				$attributes['autocorrect']    = 'false';
				$attributes['autocapitalize'] = 'none';
			}
			break;
	}

	/**
	 * Filter the attributes for a field before rendering output.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param array  $attributes The field attributes.
	 * @param string $name       The field name.
	 */
	$attributes = (array) apply_filters( 'bp_get_form_field_attributes', $attributes, $name );

	foreach ( $attributes as $attr => $value ) {
		// Numeric keyed array.
		if ( is_numeric( $attr ) ) {
			$retval .= sprintf( ' %s', esc_attr( $value ) );

			// Associative keyed array.
		} else {
			$retval .= sprintf( ' %s="%s"', sanitize_key( $attr ), esc_attr( $value ) );
		}
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_form_field_attributes' ) && ! function_exists( 'bp_get_form_field_attributes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_form_field_attributes()}.
	 *
	 * @deprecated Use bboss_get_form_field_attributes() instead.
	 */
	function bp_get_form_field_attributes( $name = '', $attributes = array() ) {
		return bboss_get_form_field_attributes( $name, $attributes );
	}
}
// @bbwt-com-end compat-layer


/**
 * Create and output a button.
 *
 * @since BuddyPress 1.2.6
 *
 * @see bboss_get_button()
 *
 * @param array|string $args See {@link BBoss_Button}.
 */
function bboss_button( $args = '' ) {
	echo wp_kses_post( bboss_get_button( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_button' ) && ! function_exists( 'bp_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_button()}.
	 *
	 * @deprecated Use bboss_button() instead.
	 */
	function bp_button( $args = '' ) {
		return bboss_button( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Create and return a button.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @see BBoss_Button for a description of arguments and return value.
	 *
	 * @param array|string $args See {@link BBoss_Button}.
	 * @return string HTML markup for the button.
	 */
function bboss_get_button( $args = '' ) {
	$button = new BBoss_Button( $args );

	/**
	 * Filters the requested button output.
	 *
	 * @since BuddyPress 1.2.6
	 *
	 * @param string    $contents  Button context to be used.
	 * @param array     $args      Array of args for the button.
	 * @param BBoss_Button $button    BBoss_Button object.
	 */
	return apply_filters( 'bp_get_button', $button->contents, $args, $button );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_button' ) && ! function_exists( 'bp_get_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_button()}.
	 *
	 * @deprecated Use bboss_get_button() instead.
	 */
	function bp_get_button( $args = '' ) {
		return bboss_get_button( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Truncate text.
 *
 * Cuts a string to the length of $length and replaces the last characters
 * with the ending if the text is longer than length.
 *
 * This function is borrowed from CakePHP v2.0, under the MIT license. See
 * http://book.cakephp.org/view/1469/Text#truncate-1625
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.6.0 Added 'strip_tags' and 'remove_links' as $options args.
 *
 * @param string $text   String to truncate.
 * @param int    $length Optional. Length of returned string, including ellipsis.
 *                       Default: 225.
 * @param array  $options {
 *     An array of HTML attributes and options. Each item is optional.
 *     @type string $ending            The string used after truncation.
 *                                     Default: ' [&hellip;]'.
 *     @type bool   $exact             If true, $text will be trimmed to exactly $length.
 *                                     If false, $text will not be cut mid-word. Default: false.
 *     @type bool   $html              If true, don't include HTML tags when calculating
 *                                     excerpt length. Default: true.
 *     @type bool   $filter_shortcodes If true, shortcodes will be stripped.
 *                                     Default: true.
 *     @type bool   $strip_tags        If true, HTML tags will be stripped. Default: false.
 *                                     Only applicable if $html is set to false.
 *     @type bool   $remove_links      If true, URLs will be stripped. Default: false.
 *                                     Only applicable if $html is set to false.
 * }
 * @return string Trimmed string.
 */
function bboss_create_excerpt( $text, $length = 225, $options = array() ) {

	// Backward compatibility. The third argument used to be a boolean $filter_shortcodes.
	$filter_shortcodes_default = is_bool( $options ) ? $options : true;

	$r = bboss_parse_args(
		$options,
		array(
			'ending'            => __( ' [&hellip;]', 'buddyboss' ),
			'exact'             => false,
			'html'              => true,
			'filter_shortcodes' => $filter_shortcodes_default,
			'strip_tags'        => false,
			'remove_links'      => false,
		),
		'create_excerpt'
	);

	// Save the original text, to be passed along to the filter.
	$original_text = $text;

	/**
	 * Filters the excerpt length to trim text to.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int $length Length of returned string, including ellipsis.
	 */
	$length = apply_filters( 'bp_excerpt_length', $length );

	/**
	 * Filters the excerpt appended text value.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Text to append to the end of the excerpt.
	 */
	$ending = apply_filters( 'bp_excerpt_append_text', $r['ending'] );

	// Remove shortcodes if necessary.
	if ( ! empty( $r['filter_shortcodes'] ) ) {
		$text = strip_shortcodes( $text );
	}

	// Remove all matched wp block comments from the content.
	if ( function_exists( 'has_blocks' ) && has_blocks( $text ) ) {
		$pattern = '/<!--\s*\/?wp:[^>]+-->/';
		$text    = preg_replace( $pattern, '', $text );
	}

	// When $html is true, the excerpt should be created without including HTML tags in the
	// excerpt length.
	if ( ! empty( $r['html'] ) ) {

		// The text is short enough. No need to truncate.
		if ( mb_strlen( preg_replace( '/<.*?>/', '', $text ) ) <= $length ) {
			return $text;
		}

		$totalLength = mb_strlen( strip_tags( $ending ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- wp_strip_all_tags() also trims, which changes the excerpt length arithmetic below.
		$openTags    = array();
		$truncate    = '';

		// Find all the tags and HTML comments and put them in a stack for later use.
		preg_match_all( '/(<\/?([\w+!]+)[^>]*>)?([^<>]*)/', $text, $tags, PREG_SET_ORDER );

		foreach ( $tags as $tag ) {
			// Process tags that need to be closed.
			if ( ! preg_match( '/img|br|input|hr|area|base|basefont|col|frame|isindex|link|meta|param/s', $tag[2] ) ) {
				if ( preg_match( '/<[\w]+[^>]*>/s', $tag[0] ) ) {
					array_unshift( $openTags, $tag[2] );
				} elseif ( preg_match( '/<\/([\w]+)[^>]*>/s', $tag[0], $closeTag ) ) {
					$pos = array_search( $closeTag[1], $openTags );
					if ( $pos !== false ) {
						array_splice( $openTags, $pos, 1 );
					}
				}
			}

			$truncate     .= $tag[1];
			$contentLength = mb_strlen( preg_replace( '/&[0-9a-z]{2,8};|&#[0-9]{1,7};|&#x[0-9a-f]{1,6};/i', ' ', $tag[3] ) );

			if ( $contentLength + $totalLength > $length ) {
				$left           = $length - $totalLength;
				$entitiesLength = 0;
				if ( preg_match_all( '/&[0-9a-z]{2,8};|&#[0-9]{1,7};|&#x[0-9a-f]{1,6};/i', $tag[3], $entities, PREG_OFFSET_CAPTURE ) ) {
					foreach ( $entities[0] as $entity ) {
						if ( $entity[1] + 1 - $entitiesLength <= $left ) {
							$left--;
							$entitiesLength += mb_strlen( $entity[0] );
						} else {
							break;
						}
					}
				}

				$truncate .= mb_substr( $tag[3], 0, $left + $entitiesLength );
				break;
			} else {
				$truncate    .= $tag[3];
				$totalLength += $contentLength;
			}
			if ( $totalLength >= $length ) {
				break;
			}
		}
	} else {
		// Strip HTML tags if necessary.
		if ( ! empty( $r['strip_tags'] ) ) {
			$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- wp_strip_all_tags() also trims, which changes the excerpt length arithmetic below.
		}

		// Remove links if necessary.
		if ( ! empty( $r['remove_links'] ) ) {
			$text = preg_replace( '#^\s*(https?://[^\s"]+)\s*$#im', '', $text );
		}

		if ( mb_strlen( $text ) <= $length ) {
			/**
			 * Filters the final generated excerpt.
			 *
			 * @since BuddyPress 1.1.0
			 *
			 * @param string $text          Generated excerpt.
			 * @param string $original_text Original text provided.
			 * @param int    $length        Length of returned string, including ellipsis.
			 * @param array  $options       Array of HTML attributes and options.
			 */
			return apply_filters( 'bp_create_excerpt', $text, $original_text, $length, $options );
		} else {
			$truncate = mb_substr( $text, 0, $length - mb_strlen( $ending ) );
		}
	}

	// If $exact is false, we can't break on words.
	if ( empty( $r['exact'] ) ) {
		// Find the position of the last space character not part of a tag.
		preg_match_all( '/<[a-z\!\/][^>]*>/', $truncate, $_truncate_tags, PREG_OFFSET_CAPTURE );

		// Rekey tags by the string index of their last character.
		$truncate_tags = array();
		if ( ! empty( $_truncate_tags[0] ) ) {
			foreach ( $_truncate_tags[0] as $_tt ) {
				$_tt['start']                 = $_tt[1];
				$_tt['end']                   = $_tt[1] + strlen( $_tt[0] );
				$truncate_tags[ $_tt['end'] ] = $_tt;
			}
		}

		$truncate_length = mb_strlen( $truncate );
		$spacepos        = $truncate_length + 1;
		for ( $pos = $truncate_length - 1; $pos >= 0; $pos-- ) {
			// Word boundaries are spaces and the close of HTML tags, when the tag is preceded by a space.
			$is_word_boundary = ' ' === $truncate[ $pos ];
			if ( ! $is_word_boundary && isset( $truncate_tags[ $pos - 1 ] ) ) {
				$preceding_tag = $truncate_tags[ $pos - 1 ];
				if ( ' ' === $truncate[ $preceding_tag['start'] - 1 ] ) {
					$is_word_boundary = true;
					break;
				}
			}

			if ( ! $is_word_boundary ) {
				continue;
			}

			// If there are no tags in the string, the first space found is the right one.
			if ( empty( $truncate_tags ) ) {
				$spacepos = $pos;
				break;
			}

			// Look at each tag to see if the space is inside of it.
			$intag = false;
			foreach ( $truncate_tags as $tt ) {
				if ( $pos > $tt['start'] && $pos < $tt['end'] ) {
					$intag = true;
					break;
				}
			}

			if ( ! $intag ) {
				$spacepos = $pos;
				break;
			}
		}

		if ( $r['html'] ) {
			$bits = mb_substr( $truncate, $spacepos );
			preg_match_all( '/<\/([a-z]+)>/', $bits, $droppedTags, PREG_SET_ORDER );
			if ( ! empty( $droppedTags ) ) {
				foreach ( $droppedTags as $closingTag ) {
					if ( ! in_array( $closingTag[1], $openTags ) ) {
						array_unshift( $openTags, $closingTag[1] );
					}
				}
			}
		}

		$truncate = rtrim( mb_substr( $truncate, 0, $spacepos ) );

		// If there's a space or broken link within the trimmed content.
		$last_space      = mb_strrpos( $truncate, ' ' );
		$last_link_start = mb_strrpos( $truncate, '<a' );
		$last_link_end   = mb_strrpos( $truncate, '</a>' );

		if ( false !== $last_link_start && false === $last_link_end ) {
			// If last_link_start exist and last_link_end is not exist.

			$truncate = mb_substr( $truncate, 0, $last_link_start );
		} elseif ( false !== $last_link_start && false !== $last_link_end ) {
			// If last_link_start exist and last_link_end is exist.

			if ( $last_link_start > $last_link_end ) {
				// But last_link_start greater than last_link_end.

				$truncate = mb_substr( $truncate, 0, $last_link_start );
			}
		}

		// If the link in plain text
		if ( false !== $last_space ) {
			$truncate = mb_substr( $truncate, 0, $last_space );
		}
	}
	$truncate .= $ending;

	if ( ! empty( $r['html'] ) ) {
		foreach ( $openTags as $tag ) {
			$truncate .= '</' . $tag . '>';
		}
	}

	/** This filter is documented in /bboss-core/bboss-core-template.php */
	return apply_filters( 'bp_create_excerpt', $truncate, $original_text, $length, $options );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_create_excerpt' ) && ! function_exists( 'bp_create_excerpt' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_create_excerpt()}.
	 *
	 * @deprecated Use bboss_create_excerpt() instead.
	 */
	function bp_create_excerpt( $text, $length = 225, $options = array() ) {
		return bboss_create_excerpt( $text, $length, $options );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_create_excerpt', 'stripslashes_deep' );
add_filter( 'bp_create_excerpt', 'force_balance_tags' );

/**
 * Output the total member count for the site.
 *
 * @since BuddyPress 1.2.0
 */
function bboss_total_member_count() {
	echo esc_html( bboss_get_total_member_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_total_member_count' ) && ! function_exists( 'bp_total_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_total_member_count()}.
	 *
	 * @deprecated Use bboss_total_member_count() instead.
	 */
	function bp_total_member_count() {
		return bboss_total_member_count();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the total member count in your BP instance.
 *
 * Since BuddyBoss 1.0.0, members directory lists all members, even if they have never been active.
 * So, this function also uses bp_core_get_total_member_count, again.
 *
 * Since BuddyPress 1.6, this function has used bboss_core_get_active_member_count(),
 * which counts non-spam, non-deleted users who have last_activity.
 * This value will correctly match the total member count number used
 * for pagination on member directories.
 *
 * Before BuddyPress 1.6, this function used bboss_core_get_total_member_count(),
 * which did not take into account last_activity, and thus often
 * resulted in higher counts than shown by member directory pagination.
 *
 * @since BuddyPress 1.2.0
 * @since BuddyBoss 1.0.0 Uses bp_core_get_total_member_count instead of bp_core_get_active_member_count
 *
 * @return int Member count.
 */
function bboss_get_total_member_count() {

	/**
	 * Filters the total member count in your BP instance.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $value Member count.
	 */
	return apply_filters( 'bp_get_total_member_count', bboss_core_get_total_member_count() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_total_member_count' ) && ! function_exists( 'bp_get_total_member_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_total_member_count()}.
	 *
	 * @deprecated Use bboss_get_total_member_count() instead.
	 */
	function bp_get_total_member_count() {
		return bboss_get_total_member_count();
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_get_total_member_count', 'bp_core_number_format' );

/**
 * Output whether blog signup is allowed.
 *
 * @todo Deprecate. It doesn't make any sense to echo a boolean.
 */
function bboss_blog_signup_allowed() {
	echo esc_html( bboss_get_blog_signup_allowed() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_signup_allowed' ) && ! function_exists( 'bp_blog_signup_allowed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_signup_allowed()}.
	 *
	 * @deprecated Use bboss_blog_signup_allowed() instead.
	 */
	function bp_blog_signup_allowed() {
		return bboss_blog_signup_allowed();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Is blog signup allowed?
	 *
	 * Returns true if is_multisite() and blog creation is enabled at
	 * Network Admin > Settings.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return bool True if blog signup is allowed, otherwise false.
	 */
function bboss_get_blog_signup_allowed() {

	if ( ! is_multisite() ) {
		return false;
	}

	$status = bboss_core_get_root_option( 'registration' );
	if ( ( 'none' !== $status ) && ( 'user' !== $status ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_blog_signup_allowed' ) && ! function_exists( 'bp_get_blog_signup_allowed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_blog_signup_allowed()}.
	 *
	 * @deprecated Use bboss_get_blog_signup_allowed() instead.
	 */
	function bp_get_blog_signup_allowed() {
		return bboss_get_blog_signup_allowed();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether an activation has just been completed.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the activation_complete global flag has been set,
 *              otherwise false.
 */
function bboss_account_was_activated() {
	$activation_complete = ! empty( bboss()->activation_complete ) || ( bboss_is_current_component( 'activate' ) && ! empty( $_GET['activated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.

	return $activation_complete;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_account_was_activated' ) && ! function_exists( 'bp_account_was_activated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_account_was_activated()}.
	 *
	 * @deprecated Use bboss_account_was_activated() instead.
	 */
	function bp_account_was_activated() {
		return bboss_account_was_activated();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether registrations require activation on this installation.
 *
 * On a normal BuddyPress installation, all registrations require email
 * activation. This filter exists so that customizations that omit activation
 * can remove certain notification text from the registration screen.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool True by default.
 */
function bboss_registration_needs_activation() {

	/**
	 * Filters whether registrations require activation on this installation.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param bool $value Whether registrations require activation. Default true.
	 */
	return apply_filters( 'bp_registration_needs_activation', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_registration_needs_activation' ) && ! function_exists( 'bp_registration_needs_activation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_registration_needs_activation()}.
	 *
	 * @deprecated Use bboss_registration_needs_activation() instead.
	 */
	function bp_registration_needs_activation() {
		return bboss_registration_needs_activation();
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve a client friendly version of the root blog name.
 *
 * The blogname option is escaped with esc_html on the way into the database in
 * sanitize_option, we want to reverse this for the plain text arena of emails.
 *
 * @since BuddyPress 1.7.0
 * @since BuddyPress 2.5.0 No longer used by BuddyPress, but not deprecated in case any existing plugins use it.
 *
 * @see https://buddypress.trac.wordpress.org/ticket/4401
 *
 * @param array $args {
 *     Array of optional parameters.
 *     @type string $before  String to appear before the site name in the
 *                           email subject. Default: '['.
 *     @type string $after   String to appear after the site name in the
 *                           email subject. Default: ']'.
 *     @type string $default The default site name, to be used when none is
 *                           found in the database. Default: 'Community'.
 *     @type string $text    Text to append to the site name (ie, the main text of
 *                           the email subject).
 * }
 * @return string Sanitized email subject.
 */
function bboss_get_email_subject( $args = array() ) {

	$r = bboss_parse_args(
		$args,
		array(
			'before'  => '[',
			'after'   => ']',
			'default' => __( 'Community', 'buddyboss' ),
			'text'    => '',
		),
		'get_email_subject'
	);

	$subject = $r['before'] . wp_specialchars_decode( bboss_get_option( 'blogname', $r['default'] ), ENT_QUOTES ) . $r['after'] . ' ' . $r['text'];

	/**
	 * Filters a client friendly version of the root blog name.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $subject Client friendy version of the root blog name.
	 * @param array  $r       Array of arguments for the email subject.
	 */
	return apply_filters( 'bp_get_email_subject', $subject, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_email_subject' ) && ! function_exists( 'bp_get_email_subject' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_email_subject()}.
	 *
	 * @deprecated Use bboss_get_email_subject() instead.
	 */
	function bp_get_email_subject( $args = array() ) {
		return bboss_get_email_subject( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Allow templates to pass parameters directly into the template loops via AJAX.
 *
 * For the most part this will be filtered in a theme's functions.php for
 * example in the default theme it is filtered via bp_dtheme_ajax_querystring().
 *
 * By using this template tag in the templates it will stop them from showing
 * errors if someone copies the templates from the default theme into another
 * WordPress theme without coping the functions from functions.php.
 *
 * @since BuddyPress 1.2.0
 *
 * @param string|bool $object Current template component.
 * @return string The AJAX querystring.
 */
function bboss_ajax_querystring( $object = false ) {
	$bp = bboss();

	if ( ! isset( $bp->ajax_querystring ) ) {
		$bp->ajax_querystring = '';
	}

	/**
	 * Filters the template paramenters to be used in the query string.
	 *
	 * Allows templates to pass parameters into the template loops via AJAX.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string $ajax_querystring Current query string.
	 * @param string $object           Current template component.
	 */
	return apply_filters( 'bp_ajax_querystring', $bp->ajax_querystring, $object );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_querystring' ) && ! function_exists( 'bp_ajax_querystring' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_querystring()}.
	 *
	 * @deprecated Use bboss_ajax_querystring() instead.
	 */
	function bp_ajax_querystring( $object = false ) {
		return bboss_ajax_querystring( $object );
	}
}
// @bbwt-com-end compat-layer


/** Template Classes and _is functions ****************************************/

/**
 * Return the name of the current component.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string Component name.
 */
function bboss_current_component() {
	$bp                = bboss();
	$current_component = ! empty( $bp->current_component )
		? $bp->current_component
		: false;

	/**
	 * Filters the name of the current component.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string|bool $current_component Current component if available or false.
	 */
	return apply_filters( 'bp_current_component', $current_component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_component' ) && ! function_exists( 'bp_current_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_component()}.
	 *
	 * @deprecated Use bboss_current_component() instead.
	 */
	function bp_current_component() {
		return bboss_current_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the name of the current action.
 *
 * @since BuddyPress 1.0.0
 *
 * @return string Action name.
 */
function bboss_current_action() {
	$bp             = bboss();
	$current_action = ! empty( $bp->current_action )
		? $bp->current_action
		: '';

	/**
	 * Filters the name of the current action.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $current_action Current action.
	 */
	return apply_filters( 'bp_current_action', $current_action );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_action' ) && ! function_exists( 'bp_current_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_action()}.
	 *
	 * @deprecated Use bboss_current_action() instead.
	 */
	function bp_current_action() {
		return bboss_current_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the name of the current item.
 *
 * @since BuddyPress 1.1.0
 *
 * @return string|bool
 */
function bboss_current_item() {
	$bp           = bboss();
	$current_item = ! empty( $bp->current_item )
		? $bp->current_item
		: false;

	/**
	 * Filters the name of the current item.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string|bool $current_item Current item if available or false.
	 */
	return apply_filters( 'bp_current_item', $current_item );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_item' ) && ! function_exists( 'bp_current_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_item()}.
	 *
	 * @deprecated Use bboss_current_item() instead.
	 */
	function bp_current_item() {
		return bboss_current_item();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the value of $bp->action_variables.
 *
 * @since BuddyPress 1.0.0
 *
 * @return array|bool $action_variables The action variables array, or false
 *                                      if the array is empty.
 */
function bboss_action_variables() {
	$bp               = bboss();
	$action_variables = ! empty( $bp->action_variables )
		? $bp->action_variables
		: false;

	/**
	 * Filters the value of $bp->action_variables.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array|bool $action_variables Available action variables.
	 */
	return apply_filters( 'bp_action_variables', $action_variables );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_action_variables' ) && ! function_exists( 'bp_action_variables' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_action_variables()}.
	 *
	 * @deprecated Use bboss_action_variables() instead.
	 */
	function bp_action_variables() {
		return bboss_action_variables();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the value of a given action variable.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int $position The key of the action_variables array that you want.
 * @return string|bool $action_variable The value of that position in the
 *                                      array, or false if not found.
 */
function bboss_action_variable( $position = 0 ) {
	$action_variables = bboss_action_variables();
	$action_variable  = isset( $action_variables[ $position ] )
		? $action_variables[ $position ]
		: false;

	/**
	 * Filters the value of a given action variable.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string|bool $action_variable Requested action variable based on position.
	 * @param int         $position        The key of the action variable requested.
	 */
	return apply_filters( 'bp_action_variable', $action_variable, $position );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_action_variable' ) && ! function_exists( 'bp_action_variable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_action_variable()}.
	 *
	 * @deprecated Use bboss_action_variable() instead.
	 */
	function bp_action_variable( $position = 0 ) {
		return bboss_action_variable( $position );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the "root domain", the URL of the BP root blog.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_root_domain() {
	echo esc_url( bboss_get_root_domain() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_root_domain' ) && ! function_exists( 'bp_root_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_root_domain()}.
	 *
	 * @deprecated Use bboss_root_domain() instead.
	 */
	function bp_root_domain() {
		return bboss_root_domain();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the "root domain", the URL of the BP root blog.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string URL of the BP root blog.
	 */
function bboss_get_root_domain() {
	$bp = bboss();

	if ( ! empty( $bp->root_domain ) ) {
		$domain = $bp->root_domain;
	} else {
		$domain          = bboss_core_get_root_domain();
		$bp->root_domain = $domain;
	}

	/**
	 * Filters the "root domain", the URL of the BP root blog.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param string $domain URL of the BP root blog.
	 */
	return apply_filters( 'bp_get_root_domain', $domain );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_root_domain' ) && ! function_exists( 'bp_get_root_domain' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_root_domain()}.
	 *
	 * @deprecated Use bboss_get_root_domain() instead.
	 */
	function bp_get_root_domain() {
		return bboss_get_root_domain();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the root slug for a given component.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $component The component name.
 */
function bboss_root_slug( $component = '' ) {
	echo esc_attr( bboss_get_root_slug( $component ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_root_slug' ) && ! function_exists( 'bp_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_root_slug()}.
	 *
	 * @deprecated Use bboss_root_slug() instead.
	 */
	function bp_root_slug( $component = '' ) {
		return bboss_root_slug( $component );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Get the root slug for given component.
	 *
	 * The "root slug" is the string used when concatenating component
	 * directory URLs. For example, on an installation where the Groups
	 * component's directory is located at http://example.com/groups/, the
	 * root slug for the Groups component is 'groups'. This string
	 * generally corresponds to page_name of the component's directory
	 * page.
	 *
	 * In order to maintain backward compatibility, the following procedure
	 * is used:
	 * 1) Use the short slug to get the canonical component name from the
	 *    active component array.
	 * 2) Use the component name to get the root slug out of the
	 *    appropriate part of the $bp global.
	 * 3) If nothing turns up, it probably means that $component is itself
	 *    a root slug.
	 *
	 * Example: If your groups directory is at /community/companies, this
	 * function first uses the short slug 'companies' (ie the current
	 * component) to look up the canonical name 'groups' in
	 * $bp->active_components. Then it uses 'groups' to get the root slug,
	 * from $bp->groups->root_slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $component Optional. Defaults to the current component.
	 * @return string $root_slug The root slug.
	 */
function bboss_get_root_slug( $component = '' ) {
	$bp        = bboss();
	$root_slug = '';

	// Use current global component if none passed.
	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	// Component is active.
	if ( ! empty( $bp->active_components[ $component ] ) ) {

		// Backward compatibility: in legacy plugins, the canonical component id
		// was stored as an array value in $bp->active_components.
		$component_name = ( '1' == $bp->active_components[ $component ] )
			? $component
			: $bp->active_components[ $component ];

		// Component has specific root slug.
		if ( ! empty( $bp->{$component_name}->root_slug ) ) {
			$root_slug = $bp->{$component_name}->root_slug;
		}
	}

	// No specific root slug, so fall back to component slug.
	if ( empty( $root_slug ) ) {
		$root_slug = $component;
	}

	/**
	 * Filters the root slug for given component.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $root_slug Root slug for given component.
	 * @param string $component Current component.
	 */
	return apply_filters( 'bp_get_root_slug', $root_slug, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_root_slug' ) && ! function_exists( 'bp_get_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_root_slug()}.
	 *
	 * @deprecated Use bboss_get_root_slug() instead.
	 */
	function bp_get_root_slug( $component = '' ) {
		return bboss_get_root_slug( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the component name based on a root slug.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $root_slug Needle to our active component haystack.
 * @return mixed False if none found, component name if found.
 */
function bboss_get_name_from_root_slug( $root_slug = '' ) {
	$bp = bboss();

	// If no slug is passed, look at current_component.
	if ( empty( $root_slug ) ) {
		$root_slug = bboss_current_component();
	}

	// No current component or root slug, so flee.
	if ( empty( $root_slug ) ) {
		return false;
	}

	// Loop through active components and look for a match.
	foreach ( array_keys( $bp->active_components ) as $component ) {
		if ( ( ! empty( $bp->{$component}->slug ) && ( $bp->{$component}->slug == $root_slug ) ) || ( ! empty( $bp->{$component}->root_slug ) && ( $bp->{$component}->root_slug === $root_slug ) ) ) {
			return $bp->{$component}->name;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_name_from_root_slug' ) && ! function_exists( 'bp_get_name_from_root_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_name_from_root_slug()}.
	 *
	 * @deprecated Use bboss_get_name_from_root_slug() instead.
	 */
	function bp_get_name_from_root_slug( $root_slug = '' ) {
		return bboss_get_name_from_root_slug( $root_slug );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns whether or not a user has access.
 *
 * @since BuddyPress 1.2.4
 *
 * @return bool
 */
function bboss_user_has_access() {
	$has_access = bboss_current_user_can( 'bp_moderate' ) || bboss_is_my_profile();

	/**
	 * Filters whether or not a user has access.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param bool $has_access Whether or not user has access.
	 */
	return (bool) apply_filters( 'bp_user_has_access', $has_access );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access' ) && ! function_exists( 'bp_user_has_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access()}.
	 *
	 * @deprecated Use bboss_user_has_access() instead.
	 */
	function bp_user_has_access() {
		return bboss_user_has_access();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the search slug.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_search_slug() {
	echo esc_attr( bboss_get_search_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_slug' ) && ! function_exists( 'bp_search_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_slug()}.
	 *
	 * @deprecated Use bboss_search_slug() instead.
	 */
	function bp_search_slug() {
		return bboss_search_slug();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the search slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @return string The search slug. Default: 'search'.
	 */
function bboss_get_search_slug() {

	/**
	 * Filters the search slug.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @const string BP_SEARCH_SLUG The search slug. Default "search".
	 */
	return apply_filters( 'bp_get_search_slug', BBOSS_SEARCH_SLUG );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_search_slug' ) && ! function_exists( 'bp_get_search_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_search_slug()}.
	 *
	 * @deprecated Use bboss_get_search_slug() instead.
	 */
	function bp_get_search_slug() {
		return bboss_get_search_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the ID of the currently displayed user.
 *
 * @since BuddyPress 1.0.0
 *
 * @return int $id ID of the currently displayed user.
 */
function bboss_displayed_user_id() {
	$bp = bboss();
	$id = ! empty( $bp->displayed_user->id )
		? $bp->displayed_user->id
		: 0;

	/**
	 * Filters the ID of the currently displayed user.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $id ID of the currently displayed user.
	 */
	return (int) apply_filters( 'bp_displayed_user_id', $id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_displayed_user_id' ) && ! function_exists( 'bp_displayed_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_displayed_user_id()}.
	 *
	 * @deprecated Use bboss_displayed_user_id() instead.
	 */
	function bp_displayed_user_id() {
		return bboss_displayed_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the ID of the currently logged-in user.
 *
 * @since BuddyPress 1.0.0
 *
 * @return int ID of the logged-in user.
 */
function bboss_loggedin_user_id() {
	$bp = bboss();
	$id = ! empty( $bp->loggedin_user->id )
		? $bp->loggedin_user->id
		: 0;

	/**
	 * Filters the ID of the currently logged-in user.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $id ID of the currently logged-in user.
	 */
	return (int) apply_filters( 'bp_loggedin_user_id', $id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_loggedin_user_id' ) && ! function_exists( 'bp_loggedin_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_loggedin_user_id()}.
	 *
	 * @deprecated Use bboss_loggedin_user_id() instead.
	 */
	function bp_loggedin_user_id() {
		return bboss_loggedin_user_id();
	}
}
// @bbwt-com-end compat-layer


/** The is_() functions to determine the current page *****************************/

/**
 * Check to see whether the current page belongs to the specified component.
 *
 * This function is designed to be generous, accepting several different kinds
 * of value for the $component parameter. It checks $component_name against:
 * - the component's root_slug, which matches the page slug in $bp->pages.
 * - the component's regular slug.
 * - the component's id, or 'canonical' name.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $component Name of the component being checked.
 * @return bool Returns true if the component matches, or else false.
 */
function bboss_is_current_component( $component = '' ) {

	// Default is no match. We'll check a few places for matches.
	$is_current_component = false;

	// Always return false if a null value is passed to the function.
	if ( empty( $component ) ) {
		return false;
	}

	// Backward compatibility: 'xprofile' should be read as 'profile'.
	if ( 'xprofile' === $component ) {
		$component = 'profile';
	}

	$bp = bboss();

	// Only check if BuddyPress found a current_component.
	if ( ! empty( $bp->current_component ) ) {

		// First, check to see whether $component_name and the current
		// component are a simple match.
		if ( $bp->current_component == $component ) {
			$is_current_component = true;

			// Since the current component is based on the visible URL slug let's
			// check the component being passed and see if its root_slug matches.
		} elseif ( isset( $bp->{$component}->root_slug ) && $bp->{$component}->root_slug == $bp->current_component ) {
			$is_current_component = true;

			// Because slugs can differ from root_slugs, we should check them too.
		} elseif ( isset( $bp->{$component}->slug ) && $bp->{$component}->slug == $bp->current_component ) {
			$is_current_component = true;

			// Next, check to see whether $component is a canonical,
			// non-translatable component name. If so, we can return its
			// corresponding slug from $bp->active_components.
		} elseif ( $key = array_search( $component, $bp->active_components ) ) {
			if ( strstr( $bp->current_component, $key ) ) {
				$is_current_component = true;
			}

			// If we haven't found a match yet, check against the root_slugs
			// created by $bp->pages, as well as the regular slugs.
		} else {
			foreach ( $bp->active_components as $id ) {
				// If the $component parameter does not match the current_component,
				// then move along, these are not the droids you are looking for.
				if ( empty( $bp->{$id}->root_slug ) || $bp->{$id}->root_slug != $bp->current_component ) {
					continue;
				}

				if ( $id == $component ) {
					$is_current_component = true;
					break;
				}
			}
		}
	}

	/**
	 * Filters whether the current page belongs to the specified component.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $is_current_component Whether or not the current page belongs to specified component.
	 * @param string $component            Name of the component being checked.
	 */
	return apply_filters( 'bp_is_current_component', $is_current_component, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_current_component' ) && ! function_exists( 'bp_is_current_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_current_component()}.
	 *
	 * @deprecated Use bboss_is_current_component() instead.
	 */
	function bp_is_current_component( $component = '' ) {
		return bboss_is_current_component( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check to see whether the current page matches a given action.
 *
 * Along with bboss_is_current_component() and bboss_is_action_variable(), this
 * function is mostly used to help determine when to use a given screen
 * function.
 *
 * In BP parlance, the current_action is the URL chunk that comes directly
 * after the current item slug. E.g., in
 *   http://example.com/groups/my-group/members
 * the current_action is 'members'.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $action The action being tested against.
 * @return bool True if the current action matches $action.
 */
function bboss_is_current_action( $action = '' ) {
	return (bool) ( $action === bboss_current_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_current_action' ) && ! function_exists( 'bp_is_current_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_current_action()}.
	 *
	 * @deprecated Use bboss_is_current_action() instead.
	 */
	function bp_is_current_action( $action = '' ) {
		return bboss_is_current_action( $action );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check to see whether the current page matches a given action_variable.
 *
 * Along with bboss_is_current_component() and bboss_is_current_action(), this
 * function is mostly used to help determine when to use a given screen
 * function.
 *
 * In BP parlance, action_variables are an array made up of the URL chunks
 * appearing after the current_action in a URL. For example,
 *   http://example.com/groups/my-group/admin/group-settings
 * $action_variables[0] is 'group-settings'.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string   $action_variable The action_variable being tested against.
 * @param int|bool $position        Optional. The array key you're testing against. If you
 *                                  don't provide a $position, the function will return true if the
 *                                  $action_variable is found *anywhere* in the action variables array.
 * @return bool True if $action_variable matches at the $position provided.
 */
function bboss_is_action_variable( $action_variable = '', $position = false ) {
	$is_action_variable = false;

	if ( false !== $position ) {
		// When a $position is specified, check that slot in the action_variables array.
		if ( $action_variable ) {
			$is_action_variable = $action_variable == bboss_action_variable( $position );
		} else {
			// If no $action_variable is provided, we are essentially checking to see
			// whether the slot is empty.
			$is_action_variable = ! bboss_action_variable( $position );
		}
	} else {
		// When no $position is specified, check the entire array.
		$is_action_variable = in_array( $action_variable, (array) bboss_action_variables() );
	}

	/**
	 * Filters whether the current page matches a given action_variable.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $is_action_variable Whether the current page matches a given action_variable.
	 * @param string $action_variable    The action_variable being tested against.
	 * @param int    $position           The array key tested against.
	 */
	return apply_filters( 'bp_is_action_variable', $is_action_variable, $action_variable, $position );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_action_variable' ) && ! function_exists( 'bp_is_action_variable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_action_variable()}.
	 *
	 * @deprecated Use bboss_is_action_variable() instead.
	 */
	function bp_is_action_variable( $action_variable = '', $position = false ) {
		return bboss_is_action_variable( $action_variable, $position );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check against the current_item.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $item The item being checked.
 * @return bool True if $item is the current item.
 */
function bboss_is_current_item( $item = '' ) {
	$retval = ( $item === bboss_current_item() );

	/**
	 * Filters whether or not an item is the current item.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool   $retval Whether or not an item is the current item.
	 * @param string $item   The item being checked.
	 */
	return (bool) apply_filters( 'bp_is_current_item', $retval, $item );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_current_item' ) && ! function_exists( 'bp_is_current_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_current_item()}.
	 *
	 * @deprecated Use bboss_is_current_item() instead.
	 */
	function bp_is_current_item( $item = '' ) {
		return bboss_is_current_item( $item );
	}
}
// @bbwt-com-end compat-layer


/**
 * Are we looking at a single item? (group, user, etc).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if looking at a single item, otherwise false.
 */
function bboss_is_single_item() {
	$bp     = bboss();
	$retval = false;

	if ( isset( $bp->is_single_item ) ) {
		$retval = $bp->is_single_item;
	}

	/**
	 * Filters whether or not an item is the a single item. (group, user, etc)
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $retval Whether or not an item is a single item.
	 */
	return (bool) apply_filters( 'bp_is_single_item', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_item' ) && ! function_exists( 'bp_is_single_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_item()}.
	 *
	 * @deprecated Use bboss_is_single_item() instead.
	 */
	function bp_is_single_item() {
		return bboss_is_single_item();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the logged-in user an admin for the current item?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current user is an admin for the current item,
 *              otherwise false.
 */
function bboss_is_item_admin() {
	$bp     = bboss();
	$retval = false;

	if ( isset( $bp->is_item_admin ) ) {
		$retval = $bp->is_item_admin;
	}

	/**
	 * Filters whether or not the logged-in user is an admin for the current item.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $retval Whether or not the logged-in user is an admin.
	 */
	return (bool) apply_filters( 'bp_is_item_admin', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_item_admin' ) && ! function_exists( 'bp_is_item_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_item_admin()}.
	 *
	 * @deprecated Use bboss_is_item_admin() instead.
	 */
	function bp_is_item_admin() {
		return bboss_is_item_admin();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the logged-in user a mod for the current item?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current user is a mod for the current item,
 *              otherwise false.
 */
function bboss_is_item_mod() {
	$bp     = bboss();
	$retval = false;

	if ( isset( $bp->is_item_mod ) ) {
		$retval = $bp->is_item_mod;
	}

	/**
	 * Filters whether or not the logged-in user is a mod for the current item.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $retval Whether or not the logged-in user is a mod.
	 */
	return (bool) apply_filters( 'bp_is_item_mod', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_item_mod' ) && ! function_exists( 'bp_is_item_mod' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_item_mod()}.
	 *
	 * @deprecated Use bboss_is_item_mod() instead.
	 */
	function bp_is_item_mod() {
		return bboss_is_item_mod();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a component directory page?
 *
 * @since BuddyPress 1.0.0
 *
 * @return bool True if the current page is a component directory, otherwise false.
 */
function bboss_is_directory() {
	$bp     = bboss();
	$retval = false;

	if ( isset( $bp->is_directory ) ) {
		$retval = $bp->is_directory;
	}

	/**
	 * Filters whether or not user is on a component directory page.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $retval Whether or not user is on a component directory page.
	 */
	return (bool) apply_filters( 'bp_is_directory', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_directory' ) && ! function_exists( 'bp_is_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_directory()}.
	 *
	 * @deprecated Use bboss_is_directory() instead.
	 */
	function bp_is_directory() {
		return bboss_is_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check to see if a component's URL should be in the root, not under a member page.
 *
 * - Yes ('groups' is root)    : http://example.com/groups/the-group
 * - No  ('groups' is not-root): http://example.com/members/andy/groups/the-group
 *
 * This function is on the chopping block. It's currently only used by a few
 * already deprecated functions.
 *
 * @since BuddyPress 1.5.0
 *
 * @param string $component_name Component name to check.
 *
 * @return bool True if root component, else false.
 */
function bboss_is_root_component( $component_name = '' ) {
	$bp     = bboss();
	$retval = false;

	// Default to the current component if none is passed.
	if ( empty( $component_name ) ) {
		$component_name = bboss_current_component();
	}

	// Loop through active components and check for key/slug matches.
	if ( ! empty( $bp->active_components ) ) {
		foreach ( (array) $bp->active_components as $key => $slug ) {
			if ( ( $key === $component_name ) || ( $slug === $component_name ) ) {
				$retval = true;
				break;
			}
		}
	}

	/**
	 * Filters whether or not a component's URL should be in the root, not under a member page.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $retval Whether or not URL should be in the root.
	 */
	return (bool) apply_filters( 'bp_is_root_component', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_root_component' ) && ! function_exists( 'bp_is_root_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_root_component()}.
	 *
	 * @deprecated Use bboss_is_root_component() instead.
	 */
	function bp_is_root_component( $component_name = '' ) {
		return bboss_is_root_component( $component_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if the specified BuddyPress component directory is set to be the front page.
 *
 * Corresponds to the setting in wp-admin's Settings > Reading screen.
 *
 * @since BuddyPress 1.5.0
 *
 * @global int $current_blog WordPress global for the current blog.
 *
 * @param string $component Optional. Name of the component to check for.
 *                          Default: current component.
 * @return bool True if the specified component is set to be the site's front
 *              page, otherwise false.
 */
function bboss_is_component_front_page( $component = '' ) {
	global $current_blog;

	$bp = bboss();

	// Default to the current component if none is passed.
	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	// Get the path for the current blog/site.
	$path = is_main_site()
		? bboss_core_get_site_path()
		: $current_blog->path;

	// Get the front page variables.
	$show_on_front = get_option( 'show_on_front' );
	$page_on_front = get_option( 'page_on_front' );

	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

	if ( ( 'page' !== $show_on_front ) || empty( $component ) || empty( $bp->pages->{$component} ) || ( $request_uri !== $path ) ) {
		return false;
	}

	/**
	 * Filters whether or not the specified BuddyPress component directory is set to be the front page.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool   $value     Whether or not the specified component directory is set as front page.
	 * @param string $component Current component being checked.
	 */
	return (bool) apply_filters( 'bp_is_component_front_page', ( $bp->pages->{$component}->id == $page_on_front ), $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_component_front_page' ) && ! function_exists( 'bp_is_component_front_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_component_front_page()}.
	 *
	 * @deprecated Use bboss_is_component_front_page() instead.
	 */
	function bp_is_component_front_page( $component = '' ) {
		return bboss_is_component_front_page( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a blog page, ie a non-BP page?
 *
 * You can tell if a page is displaying BP content by whether the
 * current_component has been defined.
 *
 * @since BuddyPress 1.0.0
 *
 * @return bool True if it's a non-BP page, false otherwise.
 */
function bboss_is_blog_page() {

	$is_blog_page = false;

	// Generally, we can just check to see that there's no current component.
	// The one exception is single user home tabs, where $bp->current_component
	// is unset. Thus the addition of the bp_is_user() check.
	if ( ! bboss_current_component() && ! bboss_is_user() ) {
		$is_blog_page = true;
	}

	/**
	 * Filters whether or not current page is a blog page or not.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param bool $is_blog_page Whether or not current page is a blog page.
	 */
	return (bool) apply_filters( 'bp_is_blog_page', $is_blog_page );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_blog_page' ) && ! function_exists( 'bp_is_blog_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_blog_page()}.
	 *
	 * @deprecated Use bboss_is_blog_page() instead.
	 */
	function bp_is_blog_page() {
		return bboss_is_blog_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a BuddyPress component?
 *
 * You can tell if a page is displaying BP content by whether the
 * current_component has been defined.
 *
 * Generally, we can just check to see that there's no current component.
 * The one exception is single user home tabs, where $bp->current_component
 * is unset. Thus the addition of the bboss_is_user() check.
 *
 * @since BuddyPress 1.7.0
 *
 * @return bool True if it's a BuddyPress page, false otherwise.
 */
function bboss_is_buddypress() {
	$retval = (bool) ( bboss_current_component() || bboss_is_user() );

	/**
	 * Filters whether or not this is a BuddyPress component.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param bool $retval Whether or not this is a BuddyPress component.
	 */
	return apply_filters( 'is_buddypress', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_buddypress' ) && ! function_exists( 'is_buddypress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_buddypress()}.
	 *
	 * @deprecated Use bboss_is_buddypress() instead.
	 */
	function is_buddypress() {
		return bboss_is_buddypress();
	}
}
// @bbwt-com-end compat-layer


/** Components ****************************************************************/

/**
 * Check whether a given component (or feature of a component) is active.
 *
 * @since BuddyPress 1.2.0 See r2539.
 * @since BuddyPress 2.3.0 Added $feature as a parameter.
 *
 * @param string $component The component name.
 * @param string $feature   The feature name.
 * @return bool
 */
function bboss_is_active( $component = '', $feature = '' ) {
	$retval = false;

	// Default to the current component if none is passed.
	if ( empty( $component ) ) {
		$component = bboss_current_component();
	}

	// Is component in either the active or required components arrays.
	if ( isset( bboss()->active_components[ $component ] ) || isset( bboss()->required_components[ $component ] ) ) {
		$retval = true;

		// Is feature active?
		if ( ! empty( $feature ) ) {
			// The xProfile component is specific.
			if ( 'xprofile' === $component ) {
				$component = 'profile';
			}

			if ( empty( bboss()->$component->features ) || false === in_array( $feature, bboss()->$component->features, true ) ) {
				$retval = false;
			}

			/**
			 * Filters whether or not a given feature for a component is active.
			 *
			 * This is a variable filter that is based on the component and feature
			 * that you are checking of active status of.
			 *
			 * @since BuddyPress 2.3.0
			 *
			 * @param bool $retval
			 */
			$retval = apply_filters( "bp_is_{$component}_{$feature}_active", $retval );
		}
	}

	/**
	 * Filters whether or not a given component has been activated by the admin.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool   $retval    Whether or not a given component has been activated by the admin.
	 * @param string $component Current component being checked.
	 */
	return apply_filters( 'bp_is_active', $retval, $component );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_active' ) && ! function_exists( 'bp_is_active' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_active()}.
	 *
	 * @deprecated Use bboss_is_active() instead.
	 */
	function bp_is_active( $component = '', $feature = '' ) {
		return bboss_is_active( $component, $feature );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Members component.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is part of the Members component.
 */
function bboss_is_members_component() {
	return (bool) bboss_is_current_component( 'members' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_members_component' ) && ! function_exists( 'bp_is_members_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_members_component()}.
	 *
	 * @deprecated Use bboss_is_members_component() instead.
	 */
	function bp_is_members_component() {
		return bboss_is_members_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Profile component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Profile component.
 */
function bboss_is_profile_component() {
	return (bool) bboss_is_current_component( 'xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profile_component' ) && ! function_exists( 'bp_is_profile_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profile_component()}.
	 *
	 * @deprecated Use bboss_is_profile_component() instead.
	 */
	function bp_is_profile_component() {
		return bboss_is_profile_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Activity component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Activity component.
 */
function bboss_is_activity_component() {
	return (bool) bboss_is_current_component( 'activity' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_activity_component' ) && ! function_exists( 'bp_is_activity_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_activity_component()}.
	 *
	 * @deprecated Use bboss_is_activity_component() instead.
	 */
	function bp_is_activity_component() {
		return bboss_is_activity_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Blogs component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Blogs component.
 */
function bboss_is_blogs_component() {
	return (bool) ( is_multisite() && bboss_is_current_component( 'blogs' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_blogs_component' ) && ! function_exists( 'bp_is_blogs_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_blogs_component()}.
	 *
	 * @deprecated Use bboss_is_blogs_component() instead.
	 */
	function bp_is_blogs_component() {
		return bboss_is_blogs_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Messages component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Messages component.
 */
function bboss_is_messages_component() {
	return (bool) bboss_is_current_component( 'messages' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_component' ) && ! function_exists( 'bp_is_messages_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_component()}.
	 *
	 * @deprecated Use bboss_is_messages_component() instead.
	 */
	function bp_is_messages_component() {
		return bboss_is_messages_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Connections component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Connections component.
 */
function bboss_is_friends_component() {
	return (bool) bboss_is_current_component( 'friends' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_friends_component' ) && ! function_exists( 'bp_is_friends_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_friends_component()}.
	 *
	 * @deprecated Use bboss_is_friends_component() instead.
	 */
	function bp_is_friends_component() {
		return bboss_is_friends_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Groups component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Groups component.
 */
function bboss_is_groups_component() {
	return (bool) bboss_is_current_component( 'groups' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_groups_component' ) && ! function_exists( 'bp_is_groups_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_groups_component()}.
	 *
	 * @deprecated Use bboss_is_groups_component() instead.
	 */
	function bp_is_groups_component() {
		return bboss_is_groups_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Forums component.
 *
 * @since BuddyPress 1.5.0
 * @since BuddyPress 3.0.0 Required for bbPress 2 integration.
 *
 * @return bool True if the current page is part of the Forums component.
 */
function bboss_is_forums_component() {
	return (bool) bboss_is_current_component( 'forums' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_component' ) && ! function_exists( 'bp_is_forums_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_component()}.
	 *
	 * @deprecated Use bboss_is_forums_component() instead.
	 */
	function bp_is_forums_component() {
		return bboss_is_forums_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Notifications component.
 *
 * @since BuddyPress 1.9.0
 *
 * @return bool True if the current page is part of the Notifications component.
 */
function bboss_is_notifications_component() {
	return (bool) bboss_is_current_component( 'notifications' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_notifications_component' ) && ! function_exists( 'bp_is_notifications_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_notifications_component()}.
	 *
	 * @deprecated Use bboss_is_notifications_component() instead.
	 */
	function bp_is_notifications_component() {
		return bboss_is_notifications_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Settings component.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the Settings component.
 */
function bboss_is_settings_component() {
	return (bool) bboss_is_current_component( 'settings' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_settings_component' ) && ! function_exists( 'bp_is_settings_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_settings_component()}.
	 *
	 * @deprecated Use bboss_is_settings_component() instead.
	 */
	function bp_is_settings_component() {
		return bboss_is_settings_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Invites component.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is part of the Invites component.
 */
function bboss_is_invites_component() {
	return (bool) bboss_is_current_component( 'invites' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_invites_component' ) && ! function_exists( 'bp_is_invites_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_invites_component()}.
	 *
	 * @deprecated Use bboss_is_invites_component() instead.
	 */
	function bp_is_invites_component() {
		return bboss_is_invites_component();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether the current page is part of the Media component.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is part of the Media component.
 */
function bboss_is_media_component() {
	return (bool) bboss_is_current_component( 'media' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_media_component' ) && ! function_exists( 'bp_is_media_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_media_component()}.
	 *
	 * @deprecated Use bboss_is_media_component() instead.
	 */
	function bp_is_media_component() {
		return bboss_is_media_component();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Check whether the current page is part of the Document component.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is part of the Media component.
 */
function bboss_is_document_component() {
	return (bool) bboss_is_current_component( 'document' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_document_component' ) && ! function_exists( 'bp_is_document_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_document_component()}.
	 *
	 * @deprecated Use bboss_is_document_component() instead.
	 */
	function bp_is_document_component() {
		return bboss_is_document_component();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Check whether the current page is part of the Moderation component.
 *
 * @since BuddyBoss 1.5.6
 *
 * @return bool True if the current page is part of the Moderation component.
 */
function bboss_is_moderation_component() {
	return (bool) bboss_is_current_component( 'moderation' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_moderation_component' ) && ! function_exists( 'bp_is_moderation_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_moderation_component()}.
	 *
	 * @deprecated Use bboss_is_moderation_component() instead.
	 */
	function bp_is_moderation_component() {
		return bboss_is_moderation_component();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Check whether the current page is part of the Video component.
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is part of the Video component.
 */
function bboss_is_video_component() {
	return (bool) bboss_is_current_component( 'video' ) || (bool) bboss_is_current_component( 'media' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_video_component' ) && ! function_exists( 'bp_is_video_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_video_component()}.
	 *
	 * @deprecated Use bboss_is_video_component() instead.
	 */
	function bp_is_video_component() {
		return bboss_is_video_component();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Is the current component an active core component?
 *
 * Use this function when you need to check if the current component is an
 * active core component of BuddyPress. If the current component is inactive, it
 * will return false. If the current component is not part of BuddyPress core,
 * it will return false. If the current component is active, and is part of
 * BuddyPress core, it will return true.
 *
 * @since BuddyPress 1.7.0
 *
 * @return bool True if the current component is active and is one of BP's
 *              packaged components.
 */
function bboss_is_current_component_core() {
	$retval = false;

	foreach ( bboss_core_get_packaged_component_ids() as $active_component ) {
		if ( bboss_is_current_component( $active_component ) ) {
			$retval = true;
			break;
		}
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_current_component_core' ) && ! function_exists( 'bp_is_current_component_core' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_current_component_core()}.
	 *
	 * @deprecated Use bboss_is_current_component_core() instead.
	 */
	function bp_is_current_component_core() {
		return bboss_is_current_component_core();
	}
}
// @bbwt-com-end compat-layer


/** Activity ******************************************************************/

/**
 * Is the current page the activity directory?
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is the activity directory.
 */
function bboss_is_activity_directory() {
	if ( ! bboss_displayed_user_id() && bboss_is_activity_component() && ! bboss_current_action() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_activity_directory' ) && ! function_exists( 'bp_is_activity_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_activity_directory()}.
	 *
	 * @deprecated Use bboss_is_activity_directory() instead.
	 */
	function bp_is_activity_directory() {
		return bboss_is_activity_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a single activity item permalink?
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a single activity item permalink.
 */
function bboss_is_single_activity() {
	return (bool) ( bboss_is_activity_component() && is_numeric( bboss_current_action() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_activity' ) && ! function_exists( 'bp_is_single_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_activity()}.
	 *
	 * @deprecated Use bboss_is_single_activity() instead.
	 */
	function bp_is_single_activity() {
		return bboss_is_single_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a single activity item edit permalink?
 *
 * @since BuddyBoss 1.5.1
 *
 * @return bool True if the current page is a single activity item edit permalink.
 */
function bboss_is_activity_edit() {
	return (bool) ( bboss_is_activity_component() && is_numeric( bboss_current_action() ) && 'edit' === bboss_action_variable() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_activity_edit' ) && ! function_exists( 'bp_is_activity_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_activity_edit()}.
	 *
	 * @deprecated Use bboss_is_activity_edit() instead.
	 */
	function bp_is_activity_edit() {
		return bboss_is_activity_edit();
	}
}
// @bbwt-com-end compat-layer


/** User **********************************************************************/

/**
 * Is the current page the members directory?
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is the members directory.
 */
function bboss_is_members_directory() {
	if ( ! bboss_is_user() && bboss_is_members_component() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_members_directory' ) && ! function_exists( 'bp_is_members_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_members_directory()}.
	 *
	 * @deprecated Use bboss_is_members_directory() instead.
	 */
	function bp_is_members_directory() {
		return bboss_is_members_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of the profile of the logged-in user?
 *
 * Will return true for any subpage of the logged-in user's profile, eg
 * http://example.com/members/joe/friends/.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool True if the current page is part of the profile of the logged-in user.
 */
function bboss_is_my_profile() {
	if ( is_user_logged_in() && bboss_loggedin_user_id() == bboss_displayed_user_id() ) {
		$my_profile = true;
	} else {
		$my_profile = false;
	}

	/**
	 * Filters whether or not current page is part of the profile for the logged-in user.
	 *
	 * @since BuddyPress 1.2.4
	 *
	 * @param bool $my_profile Whether or not current page is part of the profile for the logged-in user.
	 */
	return apply_filters( 'bp_is_my_profile', $my_profile );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_my_profile' ) && ! function_exists( 'bp_is_my_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_my_profile()}.
	 *
	 * @deprecated Use bboss_is_my_profile() instead.
	 */
	function bp_is_my_profile() {
		return bboss_is_my_profile();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user page?
 *
 * Will return true anytime there is a displayed user.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user page.
 */
function bboss_is_user() {
	return (bool) bboss_displayed_user_id();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user' ) && ! function_exists( 'bp_is_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user()}.
	 *
	 * @deprecated Use bboss_is_user() instead.
	 */
	function bp_is_user() {
		return bboss_is_user();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user custom front page?
 *
 * Will return true anytime there is a custom front page for the displayed user.
 *
 * @since BuddyPress 2.6.0
 *
 * @return bool True if the current page is a user custom front page.
 */
function bboss_is_user_front() {
	return (bool) ( bboss_is_user() && bboss_is_current_component( 'front' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_front' ) && ! function_exists( 'bp_is_user_front' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_front()}.
	 *
	 * @deprecated Use bboss_is_user_front() instead.
	 */
	function bp_is_user_front() {
		return bboss_is_user_front();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's activity feed page?
 *
 * Eg http://example.com/members/joe/activity/ (or any subpages thereof).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's activity feed page.
 */
function bboss_is_user_activity() {
	return (bool) ( bboss_is_user() && bboss_is_activity_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_activity' ) && ! function_exists( 'bp_is_user_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_activity()}.
	 *
	 * @deprecated Use bboss_is_user_activity() instead.
	 */
	function bp_is_user_activity() {
		return bboss_is_user_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Connections activity feed?
 *
 * Eg http://example.com/members/joe/friends/
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Connections activity feed.
 */
function bboss_is_user_friends_activity() {

	if ( ! bboss_is_active( 'friends' ) ) {
		return false;
	}

	$slug = bboss_get_friends_slug();

	if ( empty( $slug ) ) {
		$slug = 'friends';
	}

	if ( bboss_is_user_activity() && bboss_is_current_action( $slug ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_friends_activity' ) && ! function_exists( 'bp_is_user_friends_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_friends_activity()}.
	 *
	 * @deprecated Use bboss_is_user_friends_activity() instead.
	 */
	function bp_is_user_friends_activity() {
		return bboss_is_user_friends_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Groups activity feed?
 *
 * Eg http://example.com/members/joe/groups/
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's Groups activity feed.
 */
function bboss_is_user_groups_activity() {

	if ( ! bboss_is_active( 'groups' ) ) {
		return false;
	}

	$slug = ( bboss_get_groups_slug() )
		? bboss_get_groups_slug()
		: 'groups';

	if ( bboss_is_user_activity() && bboss_is_current_action( $slug ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_groups_activity' ) && ! function_exists( 'bp_is_user_groups_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_groups_activity()}.
	 *
	 * @deprecated Use bboss_is_user_groups_activity() instead.
	 */
	function bp_is_user_groups_activity() {
		return bboss_is_user_groups_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's extended profile?
 *
 * Eg http://example.com/members/joe/profile/ (or a subpage thereof).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of a user's extended profile.
 */
function bboss_is_user_profile() {
	return (bool) ( bboss_is_profile_component() || bboss_is_current_component( 'profile' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_profile' ) && ! function_exists( 'bp_is_user_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_profile()}.
	 *
	 * @deprecated Use bboss_is_user_profile() instead.
	 */
	function bp_is_user_profile() {
		return bboss_is_user_profile();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's profile editing section?
 *
 * Eg http://example.com/members/joe/profile/edit/ (or a subpage thereof).
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's profile edit page.
 */
function bboss_is_user_profile_edit() {
	return (bool) ( bboss_is_profile_component() && bboss_is_current_action( 'edit' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_profile_edit' ) && ! function_exists( 'bp_is_user_profile_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_profile_edit()}.
	 *
	 * @deprecated Use bboss_is_user_profile_edit() instead.
	 */
	function bp_is_user_profile_edit() {
		return bboss_is_user_profile_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's profile avatar editing section?
 *
 * Eg http://example.com/members/joe/profile/change-avatar/ (or a subpage thereof).
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is the user's avatar edit page.
 */
function bboss_is_user_change_avatar() {
	return (bool) ( bboss_is_profile_component() && bboss_is_current_action( 'change-avatar' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_change_avatar' ) && ! function_exists( 'bp_is_user_change_avatar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_change_avatar()}.
	 *
	 * @deprecated Use bboss_is_user_change_avatar() instead.
	 */
	function bp_is_user_change_avatar() {
		return bboss_is_user_change_avatar();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the a user's change cover photo profile page?
 *
 * Eg http://example.com/members/joe/profile/change-cover-image/ (or a subpage thereof).
 *
 * @since BuddyPress 2.4.0
 *
 * @return bool True if the current page is a user's profile edit cover photo page.
 */
function bboss_is_user_change_cover_image() {
	return (bool) ( bboss_is_profile_component() && bboss_is_current_action( 'change-cover-image' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_change_cover_image' ) && ! function_exists( 'bp_is_user_change_cover_image' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_change_cover_image()}.
	 *
	 * @deprecated Use bboss_is_user_change_cover_image() instead.
	 */
	function bp_is_user_change_cover_image() {
		return bboss_is_user_change_cover_image();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's Groups page?
 *
 * Eg http://example.com/members/joe/groups/ (or a subpage thereof).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Groups page.
 */
function bboss_is_user_groups() {
	return (bool) ( bboss_is_user() && bboss_is_groups_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_groups' ) && ! function_exists( 'bp_is_user_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_groups()}.
	 *
	 * @deprecated Use bboss_is_user_groups() instead.
	 */
	function bp_is_user_groups() {
		return bboss_is_user_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's Groups invite page?
 *
 * Eg http://example.com/members/joe/groups/invites/ (or a subpage thereof).
 *
 * @since BuddyBoss 1.5.3
 *
 * @return bool True if the current page is a user's Groups invite page.
 */
function bboss_is_user_groups_invites() {
	return (bool) ( bboss_is_user_groups() && bboss_is_current_action( 'invites' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_groups_invites' ) && ! function_exists( 'bp_is_user_groups_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_groups_invites()}.
	 *
	 * @deprecated Use bboss_is_user_groups_invites() instead.
	 */
	function bp_is_user_groups_invites() {
		return bboss_is_user_groups_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a user's Blogs page?
 *
 * Eg http://example.com/members/joe/blogs/ (or a subpage thereof).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Blogs page.
 */
function bboss_is_user_blogs() {
	return (bool) ( bboss_is_user() && bboss_is_blogs_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_blogs' ) && ! function_exists( 'bp_is_user_blogs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_blogs()}.
	 *
	 * @deprecated Use bboss_is_user_blogs() instead.
	 */
	function bp_is_user_blogs() {
		return bboss_is_user_blogs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Recent Blog Posts page?
 *
 * Eg http://example.com/members/joe/blogs/recent-posts/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Recent Blog Posts page.
 */
function bboss_is_user_recent_posts() {
	return (bool) ( bboss_is_user_blogs() && bboss_is_current_action( 'recent-posts' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_recent_posts' ) && ! function_exists( 'bp_is_user_recent_posts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_recent_posts()}.
	 *
	 * @deprecated Use bboss_is_user_recent_posts() instead.
	 */
	function bp_is_user_recent_posts() {
		return bboss_is_user_recent_posts();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Recent Blog Comments page?
 *
 * Eg http://example.com/members/joe/blogs/recent-comments/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Recent Blog Comments page.
 */
function bboss_is_user_recent_commments() {
	return (bool) ( bboss_is_user_blogs() && bboss_is_current_action( 'recent-comments' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_recent_commments' ) && ! function_exists( 'bp_is_user_recent_commments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_recent_commments()}.
	 *
	 * @deprecated Use bboss_is_user_recent_commments() instead.
	 */
	function bp_is_user_recent_commments() {
		return bboss_is_user_recent_commments();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Connections page?
 *
 * Eg http://example.com/members/joe/blogs/friends/ (or a subpage thereof).
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Connections page.
 */
function bboss_is_user_friends() {
	return (bool) ( bboss_is_user() && bboss_is_friends_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_friends' ) && ! function_exists( 'bp_is_user_friends' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_friends()}.
	 *
	 * @deprecated Use bboss_is_user_friends() instead.
	 */
	function bp_is_user_friends() {
		return bboss_is_user_friends();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Connection Requests page?
 *
 * Eg http://example.com/members/joe/friends/requests/.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's Connections Requests page.
 */
function bboss_is_user_friend_requests() {
	return (bool) ( bboss_is_user_friends() && bboss_is_current_action( 'requests' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_friend_requests' ) && ! function_exists( 'bp_is_user_friend_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_friend_requests()}.
	 *
	 * @deprecated Use bboss_is_user_friend_requests() instead.
	 */
	function bp_is_user_friend_requests() {
		return bboss_is_user_friend_requests();
	}
}
// @bbwt-com-end compat-layer



/**
 * Is the current page a user's Mutual Connections page?
 *
 * Eg http://example.com/members/joe/friends/mutual/.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a user's Mutual Connections page.
 */
function bboss_is_user_mutual_friends() {
	return (bool) ( bboss_is_user_friends() && bboss_is_current_action( 'mutual' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_mutual_friends' ) && ! function_exists( 'bp_is_user_mutual_friends' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_mutual_friends()}.
	 *
	 * @deprecated Use bboss_is_user_mutual_friends() instead.
	 */
	function bp_is_user_mutual_friends() {
		return bboss_is_user_mutual_friends();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's notifications page?
 *
 * Eg http://example.com/members/joe/notifications/ (or a subpage thereof).
 *
 * @since BuddyPress 1.9.0
 *
 * @return bool True if the current page is a user's Notifications page.
 */
function bboss_is_user_notifications() {
	return (bool) ( bboss_is_user() && bboss_is_notifications_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_notifications' ) && ! function_exists( 'bp_is_user_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_notifications()}.
	 *
	 * @deprecated Use bboss_is_user_notifications() instead.
	 */
	function bp_is_user_notifications() {
		return bboss_is_user_notifications();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's settings page?
 *
 * Eg http://example.com/members/joe/settings/ (or a subpage thereof).
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's Settings page.
 */
function bboss_is_user_settings() {
	return (bool) ( bboss_is_user() && bboss_is_settings_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_settings' ) && ! function_exists( 'bp_is_user_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_settings()}.
	 *
	 * @deprecated Use bboss_is_user_settings() instead.
	 */
	function bp_is_user_settings() {
		return bboss_is_user_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's General Settings page?
 *
 * Eg http://example.com/members/joe/settings/general/.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's General Settings page.
 */
function bboss_is_user_settings_general() {
	return (bool) ( bboss_is_user_settings() && bboss_is_current_action( 'general' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_settings_general' ) && ! function_exists( 'bp_is_user_settings_general' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_settings_general()}.
	 *
	 * @deprecated Use bboss_is_user_settings_general() instead.
	 */
	function bp_is_user_settings_general() {
		return bboss_is_user_settings_general();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's Notification Settings page?
 *
 * Eg http://example.com/members/joe/settings/notifications/.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's Notification Settings page.
 */
function bboss_is_user_settings_notifications() {
	return (bool) ( bboss_is_user_settings() && bboss_is_current_action( 'notifications' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_settings_notifications' ) && ! function_exists( 'bp_is_user_settings_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_settings_notifications()}.
	 *
	 * @deprecated Use bboss_is_user_settings_notifications() instead.
	 */
	function bp_is_user_settings_notifications() {
		return bboss_is_user_settings_notifications();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's Account Deletion page?
 *
 * Eg http://example.com/members/joe/settings/delete-account/.
 *
 * @since BuddyPress 1.5.0
 *
 * @return bool True if the current page is a user's Delete Account page.
 */
function bboss_is_user_settings_account_delete() {
	return (bool) ( bboss_is_user_settings() && bboss_is_current_action( 'delete-account' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_settings_account_delete' ) && ! function_exists( 'bp_is_user_settings_account_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_settings_account_delete()}.
	 *
	 * @deprecated Use bboss_is_user_settings_account_delete() instead.
	 */
	function bp_is_user_settings_account_delete() {
		return bboss_is_user_settings_account_delete();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's profile settings?
 *
 * Eg http://example.com/members/joe/settings/profile/.
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is a user's Profile Settings page.
 */
function bboss_is_user_settings_profile() {
	return (bool) ( bboss_is_user_settings() && bboss_is_current_action( 'profile' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_settings_profile' ) && ! function_exists( 'bp_is_user_settings_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_settings_profile()}.
	 *
	 * @deprecated Use bboss_is_user_settings_profile() instead.
	 */
	function bp_is_user_settings_profile() {
		return bboss_is_user_settings_profile();
	}
}
// @bbwt-com-end compat-layer


/** Invites ********************************************************************/

/**
 * Is this a user's send invites page?
 *
 * Eg http://example.com/members/joe/invites/ (or a subpage thereof).
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a user's send invites page.
 */
function bboss_is_user_invites() {
	return (bool) ( bboss_is_user() && bboss_is_invites_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_invites' ) && ! function_exists( 'bp_is_user_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_invites()}.
	 *
	 * @deprecated Use bboss_is_user_invites() instead.
	 */
	function bp_is_user_invites() {
		return bboss_is_user_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's send invites?
 *
 * Eg http://example.com/members/joe/invites/.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a user's send invites page.
 */
function bboss_is_user_invites_send_invites() {
	return (bool) ( bboss_is_user_invites() && bboss_is_current_action( 'invites' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_invites_send_invites' ) && ! function_exists( 'bp_is_user_invites_send_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_invites_send_invites()}.
	 *
	 * @deprecated Use bboss_is_user_invites_send_invites() instead.
	 */
	function bp_is_user_invites_send_invites() {
		return bboss_is_user_invites_send_invites();
	}
}
// @bbwt-com-end compat-layer


/** Media ********************************************************************/

/**
 * Is this a user's media page?
 *
 * Eg http://example.com/members/joe/media/ (or a subpage thereof).
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a user's media page.
 */
function bboss_is_user_media() {
	return (bool) ( bboss_is_user() && bboss_is_media_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_media' ) && ! function_exists( 'bp_is_user_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_media()}.
	 *
	 * @deprecated Use bboss_is_user_media() instead.
	 */
	function bp_is_user_media() {
		return bboss_is_user_media();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Is this a user's video page?
 *
 * Eg http://example.com/members/joe/videos/ (or a subpage thereof).
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is a user's video page.
 */
function bboss_is_user_video() {
	return (bool) ( bboss_is_user() && bboss_is_video_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_video' ) && ! function_exists( 'bp_is_user_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_video()}.
	 *
	 * @deprecated Use bboss_is_user_video() instead.
	 */
	function bp_is_user_video() {
		return bboss_is_user_video();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is this a user's document page?
 *
 * Eg http://example.com/members/joe/documents/ (or a subpage thereof).
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a user's media page.
 */
function bboss_is_user_document() {
	return (bool) ( bboss_is_user() && bboss_is_document_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_document' ) && ! function_exists( 'bp_is_user_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_document()}.
	 *
	 * @deprecated Use bboss_is_user_document() instead.
	 */
	function bp_is_user_document() {
		return bboss_is_user_document();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Is this a user's moderation page?
 *
 * Eg http://example.com/members/joe/moderation/ (or a subpage thereof).
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is a user's moderation page.
 */
function bboss_is_user_moderation() {
	return (bool) ( bboss_is_user() && bboss_is_moderation_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_moderation' ) && ! function_exists( 'bp_is_user_moderation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_moderation()}.
	 *
	 * @deprecated Use bboss_is_user_moderation() instead.
	 */
	function bp_is_user_moderation() {
		return bboss_is_user_moderation();
	}
}
// @bbwt-com-end compat-layer



/**
 * Is the current page the media directory?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is the media directory.
 */
function bboss_is_media_directory() {
	if ( ! bboss_displayed_user_id() && bboss_is_media_component() && ! bboss_current_action() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_media_directory' ) && ! function_exists( 'bp_is_media_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_media_directory()}.
	 *
	 * @deprecated Use bboss_is_media_directory() instead.
	 */
	function bp_is_media_directory() {
		return bboss_is_media_directory();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Is the current page the video directory?
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is the video directory.
 */
function bboss_is_video_directory() {
	if ( ! bboss_displayed_user_id() && bboss_is_video_component() && ! bboss_current_action() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_video_directory' ) && ! function_exists( 'bp_is_video_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_video_directory()}.
	 *
	 * @deprecated Use bboss_is_video_directory() instead.
	 */
	function bp_is_video_directory() {
		return bboss_is_video_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the media directory?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is the media directory.
 */
function bboss_is_document_directory() {
	if ( ! bboss_displayed_user_id() && bboss_is_document_component() && ! bboss_current_action() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_document_directory' ) && ! function_exists( 'bp_is_document_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_document_directory()}.
	 *
	 * @deprecated Use bboss_is_document_directory() instead.
	 */
	function bp_is_document_directory() {
		return bboss_is_document_directory();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Is the current page a single album item permalink?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a single album item permalink.
 */
function bboss_is_single_album() {

	if ( bboss_is_active( 'groups' ) && bboss_is_group() && bboss_is_group_albums() && is_numeric( bboss_action_variable( 0 ) ) ) {
		return true;
	}

	return (bool) ( bboss_is_media_component() && 'albums' == bboss_current_action() && is_numeric( bboss_action_variable( 0 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_album' ) && ! function_exists( 'bp_is_single_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_album()}.
	 *
	 * @deprecated Use bboss_is_single_album() instead.
	 */
	function bp_is_single_album() {
		return bboss_is_single_album();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Is the current page a single video album item permalink?
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is a single album item permalink.
 */
function bboss_is_single_video_album() {

	if ( bboss_is_active( 'groups' ) && bboss_is_group() && bboss_is_group_video_albums() && is_numeric( bboss_action_variable( 0 ) ) ) {
		return true;
	}

	return (bool) ( bboss_is_video_component() && 'albums' === bboss_current_action() && is_numeric( bboss_action_variable( 0 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_video_album' ) && ! function_exists( 'bp_is_single_video_album' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_video_album()}.
	 *
	 * @deprecated Use bboss_is_single_video_album() instead.
	 */
	function bp_is_single_video_album() {
		return bboss_is_single_video_album();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a single folder item permalink?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a single album item permalink.
 */
function bboss_is_single_folder() {

	if ( bboss_is_active( 'groups' ) && bboss_is_group() && is_numeric( bboss_action_variable( 1 ) ) ) {
		return true;
	}

	return (bool) ( bboss_is_document_component() && 'folders' == bboss_current_action() && is_numeric( bboss_action_variable( 0 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_folder' ) && ! function_exists( 'bp_is_single_folder' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_folder()}.
	 *
	 * @deprecated Use bboss_is_single_folder() instead.
	 */
	function bp_is_single_folder() {
		return bboss_is_single_folder();
	}
}
// @bbwt-com-end compat-layer



/**
 * Is the current page a single document item permalink?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a single document item permalink.
 */
function bboss_is_single_document() {

	if ( bboss_is_active( 'groups' ) && bboss_is_group() && bboss_is_group_document() && is_numeric( bboss_action_variable( 0 ) ) ) {
		return true;
	}

	return (bool) ( bboss_is_media_component() && 'my-document' == bboss_current_action() && is_numeric( bboss_action_variable( 0 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single_document' ) && ! function_exists( 'bp_is_single_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single_document()}.
	 *
	 * @deprecated Use bboss_is_single_document() instead.
	 */
	function bp_is_single_document() {
		return bboss_is_single_document();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media


/** Groups ********************************************************************/

/**
 * Is the current page the groups directory?
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is the groups directory.
 */
function bboss_is_groups_directory() {
	if ( bboss_is_groups_component() && ! bboss_is_group() && ( ! bboss_current_action() || ( bboss_action_variable() && bboss_is_current_action( bboss_get_groups_group_type_base() ) ) ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_groups_directory' ) && ! function_exists( 'bp_is_groups_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_groups_directory()}.
	 *
	 * @deprecated Use bboss_is_groups_directory() instead.
	 */
	function bp_is_groups_directory() {
		return bboss_is_groups_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the current page belong to a single group?
 *
 * Will return true for any subpage of a single group.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool True if the current page is part of a single group.
 */
function bboss_is_group() {
	$retval = bboss_is_active( 'groups' );

	if ( ! empty( $retval ) ) {
		$retval = bboss_is_groups_component() && bboss_groups_get_current_group();
	}

	return (bool) $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group' ) && ! function_exists( 'bp_is_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group()}.
	 *
	 * @deprecated Use bboss_is_group() instead.
	 */
	function bp_is_group() {
		return bboss_is_group();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a single group's home page?
 *
 * URL will vary depending on which group tab is set to be the "home". By
 * default, it's the group's recent activity.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a single group's home page.
 */
function bboss_is_group_home() {
	if ( bboss_is_single_item() && bboss_is_groups_component() && ( ! bboss_current_action() || bboss_is_current_action( 'home' ) ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_home' ) && ! function_exists( 'bp_is_group_home' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_home()}.
	 *
	 * @deprecated Use bboss_is_group_home() instead.
	 */
	function bp_is_group_home() {
		return bboss_is_group_home();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of the group creation process?
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of the group creation process.
 */
function bboss_is_group_create() {
	return (bool) ( bboss_is_groups_component() && bboss_is_current_action( 'create' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_create' ) && ! function_exists( 'bp_is_group_create' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_create()}.
	 *
	 * @deprecated Use bboss_is_group_create() instead.
	 */
	function bp_is_group_create() {
		return bboss_is_group_create();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a single group's admin screens?
 *
 * Eg http://example.com/groups/mygroup/admin/settings/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of a single group's admin.
 */
function bboss_is_group_admin_page() {
	return (bool) ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'admin' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_admin_page' ) && ! function_exists( 'bp_is_group_admin_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_admin_page()}.
	 *
	 * @deprecated Use bboss_is_group_admin_page() instead.
	 */
	function bp_is_group_admin_page() {
		return bboss_is_group_admin_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's activity page?
 *
 * @since BuddyPress 1.2.1
 *
 * @return bool True if the current page is a group's activity page.
 */
function bboss_is_group_activity() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'activity' ) ) {
		$retval = true;
	}

	if ( bboss_is_group_home() && bboss_is_active( 'activity' ) && ! bboss_is_group_custom_front() ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_activity' ) && ! function_exists( 'bp_is_group_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_activity()}.
	 *
	 * @deprecated Use bboss_is_group_activity() instead.
	 */
	function bp_is_group_activity() {
		return bboss_is_group_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's subgroups page?
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is a group's subgroups page.
 */
function bboss_is_group_subgroups() {
	return (bool) ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'subgroups' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_subgroups' ) && ! function_exists( 'bp_is_group_subgroups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_subgroups()}.
	 *
	 * @deprecated Use bboss_is_group_subgroups() instead.
	 */
	function bp_is_group_subgroups() {
		return bboss_is_group_subgroups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group forum topic?
 *
 * @since BuddyPress 1.1.0
 * @since BuddyPress 3.0.0 Required for bbPress 2 integration.
 *
 * @return bool True if the current page is part of a group forum topic.
 */
function bboss_is_group_forum_topic() {
	return (bool) ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( urlencode( get_option( '_bbp_forum_slug', 'forum' ) ) ) && bboss_is_action_variable( urlencode( get_option( '_bbp_topic_slug', 'discussions' ) ), 0 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_forum_topic' ) && ! function_exists( 'bp_is_group_forum_topic' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_forum_topic()}.
	 *
	 * @deprecated Use bboss_is_group_forum_topic() instead.
	 */
	function bp_is_group_forum_topic() {
		return bboss_is_group_forum_topic();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group forum topic edit page?
 *
 * @since BuddyPress 1.2.0
 * @since BuddyPress 3.0.0 Required for bbPress 2 integration.
 *
 * @return bool True if the current page is part of a group forum topic edit page.
 */
function bboss_is_group_forum_topic_edit() {
	return (bool) ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( urlencode( get_option( '_bbp_forum_slug', 'forum' ) ) ) && bboss_is_action_variable( 'topic', 0 ) && bboss_is_action_variable( 'edit', 2 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_forum_topic_edit' ) && ! function_exists( 'bp_is_group_forum_topic_edit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_forum_topic_edit()}.
	 *
	 * @deprecated Use bboss_is_group_forum_topic_edit() instead.
	 */
	function bp_is_group_forum_topic_edit() {
		return bboss_is_group_forum_topic_edit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's Members page?
 *
 * Eg http://example.com/groups/mygroup/members/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is part of a group's Members page.
 */
function bboss_is_group_members() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'members' ) ) {
		$retval = true;
	}

	if ( bboss_is_group_home() && ! bboss_is_active( 'activity' ) && ! bboss_is_group_custom_front() ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_members' ) && ! function_exists( 'bp_is_group_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_members()}.
	 *
	 * @deprecated Use bboss_is_group_members() instead.
	 */
	function bp_is_group_members() {
		return bboss_is_group_members();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's Leaders page?
 *
 * Eg http://example.com/groups/mygroup/members/leaders.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return bool True if the current page is part of a group's Members page.
 */
function bboss_is_group_leaders() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && 'leaders' == bboss_action_variable( 0 ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_leaders' ) && ! function_exists( 'bp_is_group_leaders' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_leaders()}.
	 *
	 * @deprecated Use bboss_is_group_leaders() instead.
	 */
	function bp_is_group_leaders() {
		return bboss_is_group_leaders();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's Invites page?
 *
 * Eg http://example.com/groups/mygroup/send-invites/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a group's Send Invites page.
 */
function bboss_is_group_invites() {
	return (bool) ( bboss_is_groups_component() && bboss_is_current_action( 'invite' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_invites' ) && ! function_exists( 'bp_is_group_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_invites()}.
	 *
	 * @deprecated Use bboss_is_group_invites() instead.
	 */
	function bp_is_group_invites() {
		return bboss_is_group_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's Request Membership page?
 *
 * Eg http://example.com/groups/mygroup/request-membership/.
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool True if the current page is a group's Request Membership page.
 */
function bboss_is_group_membership_request() {
	return (bool) ( bboss_is_groups_component() && bboss_is_current_action( 'request-membership' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_membership_request' ) && ! function_exists( 'bp_is_group_membership_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_membership_request()}.
	 *
	 * @deprecated Use bboss_is_group_membership_request() instead.
	 */
	function bp_is_group_membership_request() {
		return bboss_is_group_membership_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a leave group attempt?
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a Leave Group attempt.
 */
function bboss_is_group_leave() {
	return (bool) ( bboss_is_groups_component() && bboss_is_single_item() && bboss_is_current_action( 'leave-group' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_leave' ) && ! function_exists( 'bp_is_group_leave' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_leave()}.
	 *
	 * @deprecated Use bboss_is_group_leave() instead.
	 */
	function bp_is_group_leave() {
		return bboss_is_group_leave();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page part of a single group?
 *
 * Not currently used by BuddyPress.
 *
 * @todo How is this functionally different from bboss_is_group()?
 *
 * @return bool True if the current page is part of a single group.
 */
function bboss_is_group_single() {
	return (bool) ( bboss_is_groups_component() && bboss_is_single_item() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_single' ) && ! function_exists( 'bp_is_group_single' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_single()}.
	 *
	 * @deprecated Use bboss_is_group_single() instead.
	 */
	function bp_is_group_single() {
		return bboss_is_group_single();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current group page a custom front?
 *
 * @since BuddyPress 2.4.0
 *
 * @return bool True if the current group page is a custom front.
 */
function bboss_is_group_custom_front() {
	$bp = bboss();
	return (bool) bboss_is_group_home() && ! empty( $bp->groups->current_group->front_template );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_custom_front' ) && ! function_exists( 'bp_is_group_custom_front' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_custom_front()}.
	 *
	 * @deprecated Use bboss_is_group_custom_front() instead.
	 */
	function bp_is_group_custom_front() {
		return bboss_is_group_custom_front();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the Create a Blog page?
 *
 * Eg http://example.com/sites/create/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is the Create a Blog page.
 */
function bboss_is_create_blog() {
	return (bool) ( bboss_is_blogs_component() && bboss_is_current_action( 'create' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_create_blog' ) && ! function_exists( 'bp_is_create_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_create_blog()}.
	 *
	 * @deprecated Use bboss_is_create_blog() instead.
	 */
	function bp_is_create_blog() {
		return bboss_is_create_blog();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the blogs directory ?
 *
 * @since BuddyPress 2.0.0
 *
 * @return bool True if the current page is the blogs directory.
 */
function bboss_is_blogs_directory() {
	if ( is_multisite() && bboss_is_blogs_component() && ! bboss_current_action() ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_blogs_directory' ) && ! function_exists( 'bp_is_blogs_directory' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_blogs_directory()}.
	 *
	 * @deprecated Use bboss_is_blogs_directory() instead.
	 */
	function bp_is_blogs_directory() {
		return bboss_is_blogs_directory();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's activity page?
 *
 * @since BuddyPress 1.2.1
 *
 * @return bool True if the current page is a group's activity page.
 */
function bboss_is_group_media() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'photos' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_media' ) && ! function_exists( 'bp_is_group_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_media()}.
	 *
	 * @deprecated Use bboss_is_group_media() instead.
	 */
	function bp_is_group_media() {
		return bboss_is_group_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's activity page?
 *
 * @since BuddyPress 1.2.1
 *
 * @return bool True if the current page is a group's activity page.
 */
function bboss_is_group_albums() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'albums' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_albums' ) && ! function_exists( 'bp_is_group_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_albums()}.
	 *
	 * @deprecated Use bboss_is_group_albums() instead.
	 */
	function bp_is_group_albums() {
		return bboss_is_group_albums();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Is the current page a group's video albums page?
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is a group's video album page.
 */
function bboss_is_group_video_albums() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'albums' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_video_albums' ) && ! function_exists( 'bp_is_group_video_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_video_albums()}.
	 *
	 * @deprecated Use bboss_is_group_video_albums() instead.
	 */
	function bp_is_group_video_albums() {
		return bboss_is_group_video_albums();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's document page?
 *
 * @since BuddyPress 1.2.3
 *
 * @return bool True if the current page is a group's document page.
 */
function bboss_is_group_document() {
	$retval = false;

	if ( bboss_is_active( 'media' ) && function_exists( 'bboss_is_group_document_support_enabled' ) && ! bboss_is_group_document_support_enabled() ) {
		return $retval;
	}

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'documents' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_document' ) && ! function_exists( 'bp_is_group_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_document()}.
	 *
	 * @deprecated Use bboss_is_group_document() instead.
	 */
	function bp_is_group_document() {
		return bboss_is_group_document();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's folder page?
 *
 * @since BuddyPress 1.2.1
 *
 * @return bool True if the current page is a group's folder page.
 */
function bboss_is_group_folders() {
	$retval = false;

	if ( bboss_is_active( 'media' ) && function_exists( 'bboss_is_group_document_support_enabled' ) && ! bboss_is_group_document_support_enabled() ) {
		return $retval;
	}

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'documents' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_folders' ) && ! function_exists( 'bp_is_group_folders' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_folders()}.
	 *
	 * @deprecated Use bboss_is_group_folders() instead.
	 */
	function bp_is_group_folders() {
		return bboss_is_group_folders();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's folder page?
 *
 * @since BuddyPress 1.2.1
 *
 * @return bool True if the current page is a group's folder page.
 */
function bboss_is_user_folders() {
	$retval = false;

	if ( bboss_is_active( 'media' ) && function_exists( 'bboss_is_document_component' ) && bboss_is_document_component() && bboss_is_current_action( 'folders' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_folders' ) && ! function_exists( 'bp_is_user_folders' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_folders()}.
	 *
	 * @deprecated Use bboss_is_user_folders() instead.
	 */
	function bp_is_user_folders() {
		return bboss_is_user_folders();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/** Messages ******************************************************************/

/**
 * Is the current page part of a user's Messages pages?
 *
 * Eg http://example.com/members/joe/messages/ (or a subpage thereof).
 *
 * @since BuddyPress 1.2.0
 *
 * @return bool True if the current page is part of a user's Messages pages.
 */
function bboss_is_user_messages() {
	return (bool) ( bboss_is_user() && bboss_is_messages_component() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_messages' ) && ! function_exists( 'bp_is_user_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_messages()}.
	 *
	 * @deprecated Use bboss_is_user_messages() instead.
	 */
	function bp_is_user_messages() {
		return bboss_is_user_messages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Messages Inbox?
 *
 * Eg http://example.com/members/joe/messages/inbox/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Messages Inbox.
 */
function bboss_is_messages_inbox() {
	if ( bboss_is_user_messages() && ( ! bboss_current_action() || bboss_is_current_action( 'inbox' ) ) ) {
		return true;
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_inbox' ) && ! function_exists( 'bp_is_messages_inbox' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_inbox()}.
	 *
	 * @deprecated Use bboss_is_messages_inbox() instead.
	 */
	function bp_is_messages_inbox() {
		return bboss_is_messages_inbox();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's Messages Compose screen??
 *
 * Eg http://example.com/members/joe/messages/compose/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is a user's Messages Compose screen.
 */
function bboss_is_messages_compose_screen() {
	return (bool) ( bboss_is_user_messages() && bboss_is_current_action( 'compose' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_compose_screen' ) && ! function_exists( 'bp_is_messages_compose_screen' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_compose_screen()}.
	 *
	 * @deprecated Use bboss_is_messages_compose_screen() instead.
	 */
	function bp_is_messages_compose_screen() {
		return bboss_is_messages_compose_screen();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the Notices screen?
 *
 * Eg http://example.com/members/joe/messages/notices/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is the Notices screen.
 */
function bboss_is_notices() {
	return (bool) ( bboss_is_user_messages() && bboss_is_current_action( 'notices' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_notices' ) && ! function_exists( 'bp_is_notices' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_notices()}.
	 *
	 * @deprecated Use bboss_is_notices() instead.
	 */
	function bp_is_notices() {
		return bboss_is_notices();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a single Messages conversation thread?
 *
 * @since BuddyPress 1.6.0
 *
 * @return bool True if the current page a single Messages conversation thread?
 */
function bboss_is_messages_conversation() {
	return (bool) ( bboss_is_user_messages() && ( bboss_is_current_action( 'view' ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_conversation' ) && ! function_exists( 'bp_is_messages_conversation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_conversation()}.
	 *
	 * @deprecated Use bboss_is_messages_conversation() instead.
	 */
	function bp_is_messages_conversation() {
		return bboss_is_messages_conversation();
	}
}
// @bbwt-com-end compat-layer


/**
 * Not currently used by BuddyPress.
 *
 * @param string $component Current component to check for.
 * @param string $callback  Callback to invoke.
 * @return bool
 */
function bboss_is_single( $component, $callback ) {
	return (bool) ( bboss_is_current_component( $component ) && ( true === call_user_func( $callback ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_single' ) && ! function_exists( 'bp_is_single' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_single()}.
	 *
	 * @deprecated Use bboss_is_single() instead.
	 */
	function bp_is_single( $component, $callback ) {
		return bboss_is_single( $component, $callback );
	}
}
// @bbwt-com-end compat-layer


/** Registration **************************************************************/

/**
 * Is the current page the Activate page?
 *
 * Eg http://example.com/activate/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is the Activate page.
 */
function bboss_is_activation_page() {
	return (bool) bboss_is_current_component( 'activate' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_activation_page' ) && ! function_exists( 'bp_is_activation_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_activation_page()}.
	 *
	 * @deprecated Use bboss_is_activation_page() instead.
	 */
	function bp_is_activation_page() {
		return bboss_is_activation_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page the Register page?
 *
 * Eg http://example.com/register/.
 *
 * @since BuddyPress 1.1.0
 *
 * @return bool True if the current page is the Register page.
 */
function bboss_is_register_page() {
	return (bool) bboss_is_current_component( 'register' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_register_page' ) && ! function_exists( 'bp_is_register_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_register_page()}.
	 *
	 * @deprecated Use bboss_is_register_page() instead.
	 */
	function bp_is_register_page() {
		return bboss_is_register_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the title parts of the BuddyPress displayed page
 *
 * @since BuddyPress 2.4.3
 *
 * @param string $seplocation Location for the separator.
 * @return array the title parts
 */
function bboss_get_title_parts( $seplocation = 'right' ) {
	$bp = bboss();

	// Defaults to an empty array.
	$bp_title_parts = array();

	// If this is not a BP page, return the empty array.
	if ( bboss_is_blog_page() ) {
		return $bp_title_parts;
	}

	// If this is a 404, return the empty array.
	if ( is_404() ) {
		return $bp_title_parts;
	}

	// If this is the front page of the site, return the empty array.
	if ( is_front_page() || is_home() ) {
		return $bp_title_parts;
	}

	// Return the empty array if not a BuddyPress page.
	if ( ! bboss_is_buddypress() ) {
		return $bp_title_parts;
	}

	// Now we can build the BP Title Parts
	// Is there a displayed user, and do they have a name?
	$displayed_user_name = bboss_core_get_user_displayname( bboss_displayed_user_id() );

	// Displayed user.
	if ( ! empty( $displayed_user_name ) && ! is_404() ) {

		// Get the component's ID to try and get its name.
		$component_id = $component_name = bboss_current_component();

		// Set empty subnav name.
		$component_subnav_name = '';

		if ( ! empty( $bp->members->nav ) ) {
			$primary_nav_item = $bp->members->nav->get_primary( array( 'slug' => $component_id ), false );
			if ( is_array( $primary_nav_item ) ) {
				$primary_nav_item = reset( $primary_nav_item );
			}
		}

		// Use the component nav name.
		if ( ! empty( $primary_nav_item->name ) ) {
			$component_name = bboss__bp_strip_spans_from_title( $primary_nav_item->name );

			// Fall back on the component ID.
		} elseif ( ! empty( $bp->{$component_id}->id ) ) {
			$component_name = ucwords( $bp->{$component_id}->id );
		}

		if ( ! empty( $bp->members->nav ) ) {
			$secondary_nav_item = $bp->members->nav->get_secondary(
				array(
					'parent_slug' => $component_id,
					'slug'        => bboss_current_action(),
				),
				false
			);

			if ( $secondary_nav_item ) {
				$secondary_nav_item = reset( $secondary_nav_item );
			}
		}

		// Append action name if we're on a member component sub-page.
		if ( ! empty( $secondary_nav_item->name ) && ! empty( $bp->canonical_stack['action'] ) ) {
			$component_subnav_name = $secondary_nav_item->name;
		}

		// If on the user profile's landing page, just use the fullname.
		if ( bboss_is_current_component( $bp->default_component ) && ( bboss_get_requested_url() === bboss_displayed_user_domain() ) ) {
			$bp_title_parts[] = $displayed_user_name;

			// Use component name on member pages.
		} else {
			$bp_title_parts = array_merge(
				$bp_title_parts,
				array_map(
					'strip_tags',
					array(
						$displayed_user_name,
						$component_name,
					)
				)
			);

			// If we have a subnav name, add it separately for localization.
			if ( ! empty( $component_subnav_name ) ) {
				$bp_title_parts[] = wp_strip_all_tags( $component_subnav_name );
			}
		}

		// A single item from a component other than Members.
	} elseif ( bboss_is_single_item() ) {
		$component_id = bboss_current_component();

		if ( ! empty( $bp->{$component_id}->nav ) ) {
			$secondary_nav_item = $bp->{$component_id}->nav->get_secondary(
				array(
					'parent_slug' => bboss_current_item(),
					'slug'        => bboss_current_action(),
				),
				false
			);

			if ( $secondary_nav_item ) {
				$secondary_nav_item = reset( $secondary_nav_item );
			}
		}

		$single_item_subnav = '';

		if ( ! empty( $secondary_nav_item->name ) ) {
			$single_item_subnav = $secondary_nav_item->name;
		}

		$bp_title_parts = array( $bp->bp_options_title, $single_item_subnav );

		// An index or directory.
	} elseif ( bboss_is_directory() ) {
		$current_component = bboss_current_component();

		// No current component (when does this happen?).
		$bp_title_parts = array( __( 'Directory', 'buddyboss' ) );

		if ( ! empty( $current_component ) ) {
			$bp_title_parts = array( bboss_get_directory_title( $current_component ) );
		}

		// Sign up page.
	} elseif ( bboss_is_register_page() ) {
		$bp_title_parts = array( __( 'Create an Account', 'buddyboss' ) );

		// Activation page.
	} elseif ( bboss_is_activation_page() ) {
		$bp_title_parts = array( __( 'Activate Your Account', 'buddyboss' ) );

		// Group creation page.
	} elseif ( bboss_is_group_create() ) {
		$bp_title_parts = array( __( 'Create a Group', 'buddyboss' ) );

		// Blog creation page.
	} elseif ( bboss_is_create_blog() ) {
		$bp_title_parts = array( __( 'Create a Site', 'buddyboss' ) );
	}

	// Strip spans.
	$bp_title_parts = array_map( 'bboss__bp_strip_spans_from_title', $bp_title_parts );

	// Sep on right, so reverse the order.
	if ( 'right' === $seplocation ) {
		$bp_title_parts = array_reverse( $bp_title_parts );
	}

	/**
	 * Filter BuddyPress title parts before joining.
	 *
	 * @since BuddyPress 2.4.3
	 *
	 * @param array $bp_title_parts Current BuddyPress title parts.
	 * @return array
	 */
	return (array) apply_filters( 'bp_get_title_parts', $bp_title_parts );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_title_parts' ) && ! function_exists( 'bp_get_title_parts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_title_parts()}.
	 *
	 * @deprecated Use bboss_get_title_parts() instead.
	 */
	function bp_get_title_parts( $seplocation = 'right' ) {
		return bboss_get_title_parts( $seplocation );
	}
}
// @bbwt-com-end compat-layer


/**
 * Customize the body class, according to the currently displayed BP content.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_body_class() {
	echo esc_attr( bboss_get_the_body_class() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_body_class' ) && ! function_exists( 'bp_the_body_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_body_class()}.
	 *
	 * @deprecated Use bboss_the_body_class() instead.
	 */
	function bp_the_body_class() {
		return bboss_the_body_class();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Customize the body class, according to the currently displayed BP content.
	 *
	 * Uses the above is_() functions to output a body class for each scenario.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array      $wp_classes     The body classes coming from WP.
	 * @param array|bool $custom_classes Classes that were passed to get_body_class().
	 * @return array $classes The BP-adjusted body classes.
	 */
function bboss_get_the_body_class( $wp_classes = array(), $custom_classes = false ) {

	$bp_classes = array();

	/* Pages *************************************************************/

	if ( is_front_page() ) {
		$bp_classes[] = 'home-page';
	}

	if ( bboss_is_directory() ) {
		$bp_classes[] = 'directory';
	}

	if ( bboss_is_single_item() ) {
		$bp_classes[] = 'single-item';
	}

	/* Components ********************************************************/

	if ( ! bboss_is_blog_page() ) {
		if ( bboss_is_user_profile() ) {
			$bp_classes[] = 'xprofile';
		}

		if ( bboss_is_activity_component() ) {
			$bp_classes[] = 'activity';
		}

		if ( bboss_is_blogs_component() ) {
			$bp_classes[] = 'blogs';
		}

		if ( bboss_is_messages_component() ) {
			$bp_classes[] = 'messages';
		}

		if ( bboss_is_friends_component() ) {
			$bp_classes[] = 'friends';
		}

		if ( bboss_is_groups_component() ) {
			$bp_classes[] = 'groups';
		}

		if ( bboss_is_settings_component() ) {
			$bp_classes[] = 'settings';
		}

		if ( bboss_is_invites_component() ) {
			$bp_classes[] = 'invites';
		}
	}

	/* User **************************************************************/

	if ( bboss_is_user() ) {
		$bp_classes[] = 'bp-user';

		// Add current user profile types.
		if ( $member_types = bboss_get_member_type( bboss_displayed_user_id(), false ) ) {
			foreach ( $member_types as $member_type ) {
				$bp_classes[] = sprintf( 'member-type-%s', esc_attr( $member_type ) );
			}
		}
	}

	if ( ! bboss_is_directory() ) {
		if ( bboss_is_user_blogs() ) {
			$bp_classes[] = 'my-blogs';
		}

		if ( bboss_is_user_groups() ) {
			$bp_classes[] = 'my-groups';
		}

		if ( bboss_is_user_activity() ) {
			$bp_classes[] = 'my-activity';
		}
	} else {
		if ( bboss_get_current_member_type() || ( bboss_is_groups_directory() && bboss_get_current_group_directory_type() ) ) {
			$bp_classes[] = 'type';
		}
	}

	if ( bboss_is_my_profile() ) {
		$bp_classes[] = 'my-account';
	}

	if ( bboss_is_user_profile() ) {
		$bp_classes[] = 'my-profile';
	}

	if ( bboss_is_user_friends() ) {
		$bp_classes[] = 'my-friends';
	}

	if ( bboss_is_user_messages() ) {
		$bp_classes[] = 'my-messages';
	}

	if ( bboss_is_user_recent_commments() ) {
		$bp_classes[] = 'recent-comments';
	}

	if ( bboss_is_user_recent_posts() ) {
		$bp_classes[] = 'recent-posts';
	}

	if ( bboss_is_user_change_avatar() ) {
		$bp_classes[] = 'change-avatar';
	}

	if ( bboss_is_user_profile_edit() ) {
		$bp_classes[] = 'profile-edit';
	}

	if ( bboss_is_user_friends_activity() ) {
		$bp_classes[] = 'friends-activity';
	}

	if ( bboss_is_user_groups_activity() ) {
		$bp_classes[] = 'groups-activity';
	}

	/* Messages **********************************************************/

	if ( bboss_is_messages_inbox() ) {
		$bp_classes[] = 'inbox';
	}

	if ( bboss_is_messages_compose_screen() ) {
		$bp_classes[] = 'compose';
	}

	if ( bboss_is_notices() ) {
		$bp_classes[] = 'notices';
	}

	if ( bboss_is_user_friend_requests() ) {
		$bp_classes[] = 'friend-requests';
	}

	if ( bboss_is_create_blog() ) {
		$bp_classes[] = 'create-blog';
	}

	/* Groups ************************************************************/

	if ( bboss_is_group() ) {
		$bp_classes[] = 'group-' . bboss_groups_get_current_group()->slug;

		// Add current group types.
		if ( $group_types = bboss_groups_get_group_type( bboss_get_current_group_id(), false ) ) {
			foreach ( $group_types as $group_type ) {
				$bp_classes[] = sprintf( 'group-type-%s', esc_attr( $group_type ) );
			}
		}
	}

	if ( bboss_is_group_leave() ) {
		$bp_classes[] = 'leave-group';
	}

	if ( bboss_is_group_invites() ) {
		$bp_classes[] = 'group-invites';

		if ( 'send-invites' === bboss_get_group_current_invite_tab() ) {
			$bp_classes[] = 'send-invites';
		}

		if ( 'pending-invites' === bboss_get_group_current_invite_tab() ) {
			$bp_classes[] = 'pending-invites';
		}
	}

	if ( bboss_is_group_messages() ) {
		$bp_classes[] = 'group-messages';

		if ( 'public-message' === bboss_get_group_current_messages_tab() ) {
			$bp_classes[] = 'public-message';
		}

		if ( 'private-message' === bboss_get_group_current_messages_tab() ) {
			$bp_classes[] = 'private-message';
		}
	}

	if ( bboss_is_group_members() ) {
		$bp_classes[] = 'group-members';
	}

	if ( bboss_is_group_admin_page() ) {
		$bp_classes[] = 'group-admin';
		$bp_classes[] = bboss_get_group_current_admin_tab();
	}

	if ( bboss_is_group_create() ) {
		$bp_classes[] = 'group-create';
		$bp_classes[] = bboss_get_groups_current_create_step();
	}

	if ( bboss_is_group_home() ) {
		$bp_classes[] = 'group-home';
	}

	if ( bboss_is_single_activity() ) {
		$bp_classes[] = 'activity-permalink activity-singular';
	}

	/* Registration ******************************************************/

	if ( bboss_is_register_page() ) {
		$bp_classes[] = 'registration';
	}

	if ( bboss_is_activation_page() ) {
		$bp_classes[] = 'activation';
	}

	/* Current Component & Action ****************************************/

	if ( ! bboss_is_blog_page() ) {
		$bp_classes[] = bboss_current_component();
		$bp_classes[] = str_replace( ',', ' ', bboss_current_action() );
	}

	/* Clean up ***********************************************************/

	// Add BuddyPress class if we are within a BuddyPress page.
	if ( ! bboss_is_blog_page() ) {
		$bp_classes[] = 'buddypress';
	}

	// Add bb-is-mobile class if we are in mobile device
	if ( wp_is_mobile() ) { // https://developer.wordpress.org/reference/functions/wp_is_mobile/
		$bp_classes[] = 'bb-is-mobile';
	}

	// Add the theme name/id to the body classes
	$bp_classes[] = 'bp-' . bboss_get_theme_compat_id();

	// Merge WP classes with BuddyPress classes and remove any duplicates.
	$classes = array_unique( array_merge( (array) $bp_classes, (array) $wp_classes ) );

	/**
	 * Filters the BuddyPress classes to be added to body_class()
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $classes        Array of body classes to add.
	 * @param array $bp_classes     Array of BuddyPress-based classes.
	 * @param array $wp_classes     Array of WordPress-based classes.
	 * @param array $custom_classes Array of classes that were passed to get_body_class().
	 */
	return apply_filters( 'bp_get_the_body_class', $classes, $bp_classes, $wp_classes, $custom_classes );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_body_class' ) && ! function_exists( 'bp_get_the_body_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_body_class()}.
	 *
	 * @deprecated Use bboss_get_the_body_class() instead.
	 */
	function bp_get_the_body_class( $wp_classes = array(), $custom_classes = false ) {
		return bboss_get_the_body_class( $wp_classes, $custom_classes );
	}
}
// @bbwt-com-end compat-layer

	add_filter( 'body_class', 'bp_get_the_body_class', 10, 2 );

/**
 * Customizes the post CSS class according to BuddyPress content.
 *
 * Hooked to the 'post_class' filter.
 *
 * @since BuddyPress 2.1.0
 *
 * @param array $wp_classes The post classes coming from WordPress.
 * @return array
 */
function bboss_get_the_post_class( $wp_classes = array() ) {
	// Don't do anything if we're not on a BP page.
	if ( ! bboss_is_buddypress() ) {
		return $wp_classes;
	}

	$bp_classes = array();

	if ( bboss_is_user() || bboss_is_single_activity() ) {
		$bp_classes[] = 'bp_members';

	} elseif ( bboss_is_group() ) {
		$bp_classes[] = 'bp_group';

	} elseif ( bboss_is_activity_component() ) {
		$bp_classes[] = 'bp_activity';

	} elseif ( bboss_is_blogs_component() ) {
		$bp_classes[] = 'bp_blogs';

	} elseif ( bboss_is_register_page() ) {
		$bp_classes[] = 'bp_register';

	} elseif ( bboss_is_activation_page() ) {
		$bp_classes[] = 'bp_activate';
	}

	if ( empty( $bp_classes ) ) {
		return $wp_classes;
	}

	// Emulate post type css class.
	foreach ( $bp_classes as $bp_class ) {
		$bp_classes[] = "type-{$bp_class}";
	}

	// Okay let's merge!
	return array_unique( array_merge( $bp_classes, $wp_classes ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_post_class' ) && ! function_exists( 'bp_get_the_post_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_post_class()}.
	 *
	 * @deprecated Use bboss_get_the_post_class() instead.
	 */
	function bp_get_the_post_class( $wp_classes = array() ) {
		return bboss_get_the_post_class( $wp_classes );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'post_class', 'bp_get_the_post_class' );

/**
 * Sort BuddyPress nav menu items by their position property.
 *
 * This is an internal convenience function and it will probably be removed in
 * a later release. Do not use.
 *
 * @access private
 * @since BuddyPress 1.7.0
 *
 * @param array $a First item.
 * @param array $b Second item.
 * @return int Returns an integer less than, equal to, or greater than zero if
 *             the first argument is considered to be respectively less than,
 *             equal to, or greater than the second.
 */
function bboss__bp_nav_menu_sort( $a, $b ) {
	if ( $a['position'] == $b['position'] ) {
		return 0;
	} elseif ( $a['position'] < $b['position'] ) {
		return -1;
	} else {
		return 1;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss__bp_nav_menu_sort' ) && ! function_exists( '_bp_nav_menu_sort' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss__bp_nav_menu_sort()}.
	 *
	 * @deprecated Use bboss__bp_nav_menu_sort() instead.
	 */
	function _bp_nav_menu_sort( $a, $b ) {
		return bboss__bp_nav_menu_sort( $a, $b );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the items registered in the primary and secondary BuddyPress navigation menus.
 *
 * @since BuddyPress 1.7.0
 * @since BuddyPress 2.6.0 Introduced the `$component` parameter.
 *
 * @param string $component Optional. Component whose nav items are being fetched.
 * @return array A multidimensional array of all navigation items.
 */
function bboss_get_nav_menu_items( $component = 'members' ) {
	$bp    = bboss();
	$menus = array();

	if ( ! isset( $bp->{$component}->nav ) ) {
		return $menus;
	}

	// Get the item nav and build the menus.
	foreach ( $bp->{$component}->nav->get_item_nav() as $nav_menu ) {
		// Get the correct menu link. See https://buddypress.trac.wordpress.org/ticket/4624.
		$link = bboss_loggedin_user_domain() ? str_replace( bboss_loggedin_user_domain(), bboss_displayed_user_domain(), $nav_menu->link ) : trailingslashit( bboss_displayed_user_domain() . $nav_menu->link );

		// Add this menu.
		$menu         = new stdClass();
		$menu->class  = array( 'menu-parent' );
		$menu->css_id = $nav_menu->css_id;
		$menu->link   = $link;
		$menu->name   = $nav_menu->name;
		$menu->parent = 0;

		if ( ! empty( $nav_menu->children ) ) {
			$submenus = array();

			foreach ( $nav_menu->children as $sub_menu ) {
				$submenu         = new stdClass();
				$submenu->class  = array( 'menu-child' );
				$submenu->css_id = $sub_menu->css_id;
				$submenu->link   = $sub_menu->link;
				$submenu->name   = $sub_menu->name;
				$submenu->parent = $nav_menu->slug;

				// If we're viewing this item's screen, record that we need to mark its parent menu to be selected.
				if ( bboss_is_current_action( $sub_menu->slug ) && bboss_is_current_component( $nav_menu->slug ) ) {
					$menu->class[]    = 'current-menu-parent';
					$submenu->class[] = 'current-menu-item';
				}

				$submenus[] = $submenu;
			}
		}

		$menus[] = $menu;

		if ( ! empty( $submenus ) ) {
			$menus = array_merge( $menus, $submenus );
		}
	}

	/**
	 * Filters the items registered in the primary and secondary BuddyPress navigation menus.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $menus Array of items registered in the primary and secondary BuddyPress navigation.
	 */
	return apply_filters( 'bp_get_nav_menu_items', $menus );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_nav_menu_items' ) && ! function_exists( 'bp_get_nav_menu_items' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_nav_menu_items()}.
	 *
	 * @deprecated Use bboss_get_nav_menu_items() instead.
	 */
	function bp_get_nav_menu_items( $component = 'members' ) {
		return bboss_get_nav_menu_items( $component );
	}
}
// @bbwt-com-end compat-layer


/**
 * Display a navigation menu.
 *
 * @since BuddyPress 1.7.0
 *
 * @param string|array $args {
 *     An array of optional arguments.
 *
 *     @type string $after           Text after the link text. Default: ''.
 *     @type string $before          Text before the link text. Default: ''.
 *     @type string $container       The name of the element to wrap the navigation
 *                                   with. 'div' or 'nav'. Default: 'div'.
 *     @type string $container_class The class that is applied to the container.
 *                                   Default: 'menu-bp-container'.
 *     @type string $container_id    The ID that is applied to the container.
 *                                   Default: ''.
 *     @type int    $depth           How many levels of the hierarchy are to be included.
 *                                   0 means all. Default: 0.
 *     @type bool   $echo            True to echo the menu, false to return it.
 *                                   Default: true.
 *     @type bool   $fallback_cb     If the menu doesn't exist, should a callback
 *                                   function be fired? Default: false (no fallback).
 *     @type string $items_wrap      How the list items should be wrapped. Should be
 *                                   in the form of a printf()-friendly string, using numbered
 *                                   placeholders. Default: '<ul id="%1$s" class="%2$s">%3$s</ul>'.
 *     @type string $link_after      Text after the link. Default: ''.
 *     @type string $link_before     Text before the link. Default: ''.
 *     @type string $menu_class      CSS class to use for the <ul> element which
 *                                   forms the menu. Default: 'menu'.
 *     @type string $menu_id         The ID that is applied to the <ul> element which
 *                                   forms the menu. Default: 'menu-bp', incremented.
 *     @type string $walker          Allows a custom walker class to be specified.
 *                                   Default: 'BBoss_Walker_Nav_Menu'.
 * }
 * @return string|null If $echo is false, returns a string containing the nav
 *                     menu markup.
 */
function bboss_nav_menu( $args = array() ) {
	static $menu_id_slugs = array();

	$defaults = array(
		'after'           => '',
		'before'          => '',
		'container'       => 'div',
		'container_class' => '',
		'container_id'    => '',
		'depth'           => 0,
		'echo'            => true,
		'fallback_cb'     => false,
		'items_wrap'      => '<ul id="%1$s" class="%2$s">%3$s</ul>',
		'link_after'      => '',
		'link_before'     => '',
		'menu_class'      => 'menu',
		'menu_id'         => '',
		'walker'          => '',
	);
	$args     = bboss_parse_args( $args, $defaults );

	/**
	 * Filters the parsed bp_nav_menu arguments.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $args Array of parsed arguments.
	 */
	$args = apply_filters( 'bp_nav_menu_args', $args );
	$args = (object) $args;

	$items          = $nav_menu = '';
	$show_container = false;

	// Create custom walker if one wasn't set.
	if ( empty( $args->walker ) ) {
		$args->walker = new BBoss_Walker_Nav_Menu();
	}

	// Sanitise values for class and ID.
	$args->container_class = sanitize_html_class( $args->container_class );
	$args->container_id    = sanitize_html_class( $args->container_id );

	// Whether to wrap the ul, and what to wrap it with.
	if ( $args->container ) {

		/**
		 * Filters the allowed tags for the wp_nav_menu_container.
		 *
		 * @since BuddyPress 1.7.0
		 *
		 * @param array $value Array of allowed tags. Default 'div' and 'nav'.
		 */
		$allowed_tags = apply_filters( 'wp_nav_menu_container_allowedtags', array( 'div', 'nav' ) );

		if ( in_array( $args->container, $allowed_tags ) ) {
			$show_container = true;

			$class     = $args->container_class ? ' class="' . esc_attr( $args->container_class ) . '"' : ' class="menu-bp-container"';
			$id        = $args->container_id ? ' id="' . esc_attr( $args->container_id ) . '"' : '';
			$nav_menu .= '<' . $args->container . $id . $class . '>';
		}
	}

	/**
	 * Filters the BuddyPress menu objects.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $value Array of nav menu objects.
	 * @param array $args  Array of arguments for the menu.
	 */
	$menu_items = apply_filters( 'bp_nav_menu_objects', bboss_get_nav_menu_items(), $args );
	$items      = walk_nav_menu_tree( $menu_items, $args->depth, $args );
	unset( $menu_items );

	// Set the ID that is applied to the ul element which forms the menu.
	if ( ! empty( $args->menu_id ) ) {
		$wrap_id = $args->menu_id;

	} else {
		$wrap_id = 'menu-bp';

		// If a specific ID wasn't requested, and there are multiple menus on the same screen, make sure the autogenerated ID is unique.
		while ( in_array( $wrap_id, $menu_id_slugs ) ) {
			if ( preg_match( '#-(\d+)$#', $wrap_id, $matches ) ) {
				$wrap_id = preg_replace( '#-(\d+)$#', '-' . ++$matches[1], $wrap_id );
			} else {
				$wrap_id = $wrap_id . '-1';
			}
		}
	}
	$menu_id_slugs[] = $wrap_id;

	/**
	 * Filters the BuddyPress menu items.
	 *
	 * Allow plugins to hook into the menu to add their own <li>'s
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param array $items Array of nav menu items.
	 * @param array $args  Array of arguments for the menu.
	 */
	$items = apply_filters( 'bp_nav_menu_items', $items, $args );

	// Build the output.
	$wrap_class = $args->menu_class ? $args->menu_class : '';
	$nav_menu  .= sprintf( $args->items_wrap, esc_attr( $wrap_id ), esc_attr( $wrap_class ), $items );
	unset( $items );

	// If we've wrapped the ul, close it.
	if ( ! empty( $show_container ) ) {
		$nav_menu .= '</' . $args->container . '>';
	}

	/**
	 * Filters the final BuddyPress menu output.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $nav_menu Final nav menu output.
	 * @param array  $args     Array of arguments for the menu.
	 */
	$nav_menu = apply_filters( 'bp_nav_menu', $nav_menu, $args );

	if ( ! empty( $args->echo ) ) {
		echo wp_kses_post( $nav_menu );
	} else {
		return $nav_menu;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nav_menu' ) && ! function_exists( 'bp_nav_menu' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nav_menu()}.
	 *
	 * @deprecated Use bboss_nav_menu() instead.
	 */
	function bp_nav_menu( $args = array() ) {
		return bboss_nav_menu( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prints the Recipient Salutation.
 *
 * @since BuddyPress 2.5.0
 *
 * @param array $settings Email Settings.
 */
function bboss_email_the_salutation( $settings = array() ) {
	echo wp_kses_post( bboss_email_get_salutation( $settings ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_the_salutation' ) && ! function_exists( 'bp_email_the_salutation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_the_salutation()}.
	 *
	 * @deprecated Use bboss_email_the_salutation() instead.
	 */
	function bp_email_the_salutation( $settings = array() ) {
		return bboss_email_the_salutation( $settings );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Gets the Recipient Salutation.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param array $settings Email Settings.
	 * @return string The Recipient Salutation.
	 */
function bboss_email_get_salutation( $settings = array() ) {
	$token = '<table cellspacing="0" cellpadding="0" border="0"><tbody><tr><td style="vertical-align: middle;font-family:sans-serif;font-weight:normal;color:#7f868f;font-size:14px;padding-right: 12px;">{{recipient.name}} </td><td style="vertical-align: middle;"><img src="{{recipient.avatar}}" height="34" width="34" style="border: 1px solid #b9babc;border-radius: 50%;max-width: 34px;vertical-align: middle;" /></td></tr></tbody></table>';

	/**
	 * Filters The Recipient Salutation inside the Email Template.
	 *
	 * @since BuddyPress 2.5.0
	 *
	 * @param string $value    The Recipient Salutation.
	 * @param array  $settings Email Settings.
	 * @param string $token    The Recipient token.
	 */
	return apply_filters( 'bp_email_get_salutation', sprintf( '%s', $token ), $settings, $token );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_email_get_salutation' ) && ! function_exists( 'bp_email_get_salutation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_email_get_salutation()}.
	 *
	 * @deprecated Use bboss_email_get_salutation() instead.
	 */
	function bp_email_get_salutation( $settings = array() ) {
		return bboss_email_get_salutation( $settings );
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a group's message page?
 *
 * @since BuddyBoss 1.2.9
 *
 * @return bool True if the current page is a group's message page.
 */
function bboss_is_group_messages() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'messages' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_messages' ) && ! function_exists( 'bp_is_group_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_messages()}.
	 *
	 * @deprecated Use bboss_is_group_messages() instead.
	 */
	function bp_is_group_messages() {
		return bboss_is_group_messages();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is the current page a user's album page?
 *
 * @since BuddyBoss 1.5.6
 *
 * @return bool True if the current page is a album page.
 */
function bboss_is_user_albums() {
	$retval = false;

	if ( bboss_is_active( 'media' ) && bboss_is_media_component() && bboss_is_current_action( 'albums' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_user_albums' ) && ! function_exists( 'bp_is_user_albums' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_user_albums()}.
	 *
	 * @deprecated Use bboss_is_user_albums() instead.
	 */
	function bp_is_user_albums() {
		return bboss_is_user_albums();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Checks if user can create a document or not.
 *
 * @return bool Is user can create document or not.
 * @since BuddyBoss 1.5.7
 */
function bboss_user_can_create_document() {
	return (bool) apply_filters( 'bb_user_can_create_document', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_create_document' ) && ! function_exists( 'bb_user_can_create_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_create_document()}.
	 *
	 * @deprecated Use bboss_user_can_create_document() instead.
	 */
	function bb_user_can_create_document() {
		return bboss_user_can_create_document();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Checks if user can create a media or not.
 *
 * @return bool Is user can create media or not.
 * @since BuddyBoss 1.5.7
 */
function bboss_user_can_create_media() {
	return (bool) apply_filters( 'bb_user_can_create_media', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_create_media' ) && ! function_exists( 'bb_user_can_create_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_create_media()}.
	 *
	 * @deprecated Use bboss_user_can_create_media() instead.
	 */
	function bb_user_can_create_media() {
		return bboss_user_can_create_media();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if user can create a activity or not.
 *
 * @return bool Is user can create activity or not.
 * @since BuddyBoss 1.5.7
 */
function bboss_user_can_create_activity() {
	return (bool) apply_filters( 'bb_user_can_create_activity', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_create_activity' ) && ! function_exists( 'bb_user_can_create_activity' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_create_activity()}.
	 *
	 * @deprecated Use bboss_user_can_create_activity() instead.
	 */
	function bb_user_can_create_activity() {
		return bboss_user_can_create_activity();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if user can send messages or not.
 *
 * @param object $thread          The thread object.
 * @param object $thread_template The thread template.
 * @param string $error_type      Return error type.
 *
 * @return bool Is user can send messages or not.
 * @since BuddyBoss 1.5.7
 */
function bboss_user_can_send_messages( $thread, $thread_template, $error_type = 'wp_error' ) {
	return apply_filters( 'bb_user_can_send_messages', $thread, $thread_template, $error_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_send_messages' ) && ! function_exists( 'bb_user_can_send_messages' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_send_messages()}.
	 *
	 * @deprecated Use bboss_user_can_send_messages() instead.
	 */
	function bb_user_can_send_messages( $thread, $thread_template, $error_type = 'wp_error' ) {
		return bboss_user_can_send_messages( $thread, $thread_template, $error_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if user can send group membership requests or not.
 *
 * @param bool $default  Default send the group membership requests.
 * @param int  $group_id  Group id to send membership requests.
 *
 * @return bool Is user can send group membership requests or not.
 * @since BuddyBoss 1.5.7
 */
function bboss_groups_user_can_send_membership_requests( $group_id ) {
	return (bool) apply_filters( 'bb_groups_user_can_send_membership_requests', true, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_user_can_send_membership_requests' ) && ! function_exists( 'bb_groups_user_can_send_membership_requests' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_user_can_send_membership_requests()}.
	 *
	 * @deprecated Use bboss_groups_user_can_send_membership_requests() instead.
	 */
	function bb_groups_user_can_send_membership_requests( $group_id ) {
		return bboss_groups_user_can_send_membership_requests( $group_id );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Whether user has access to upload documents or not.
 *
 * @param int    $group_id  group id to be check if passed.
 * @param int    $user_id   user id to be check if passed.
 * @param int    $forum_id  forum id to be check if passed.
 * @param int    $thread_id thread id.
 * @param string $type      from where permission to follow.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return mixed|void
 */
function bboss_user_has_access_upload_document( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {

	if ( empty( $user_id ) || ! bboss_is_active( 'media' ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		return bboss_groups_can_user_manage_document( $user_id, $group_id );
	} elseif ( ! empty( $forum_id ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ) {
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $group_ids ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_document( $user_id, current( $group_ids ) );
		} else {
			return ( function_exists( 'bboss_is_forums_document_support_enabled' ) && bboss_is_forums_document_support_enabled() ) && bboss_user_can_create_document();
		}
	} elseif ( ! empty( $thread_id ) && bboss_is_active( 'messages' ) ) {
		$is_group_message_thread = bboss_messages_is_group_thread( (int) $thread_id );
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		if ( $is_group_message_thread && ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_document( $user_id, $group_id );
		} else {
			return ( function_exists( 'bboss_is_messages_document_support_enabled' ) && bboss_is_messages_document_support_enabled() ) && bboss_user_can_create_document();
		}
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'message' === $type && bboss_is_active( 'messages' ) ) {
		return ( function_exists( 'bboss_is_messages_document_support_enabled' ) && bboss_is_messages_document_support_enabled() ) && bboss_user_can_create_document();
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'profile' === $type ) {
		return ( function_exists( 'bboss_is_profile_document_support_enabled' ) && bboss_is_profile_document_support_enabled() && bboss_user_can_create_document() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'forum' === $type ) {
		return ( function_exists( 'bboss_is_forums_document_support_enabled' ) && bboss_is_forums_document_support_enabled() ) && bboss_user_can_create_document();
	}

	return false;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access_upload_document' ) && ! function_exists( 'bb_user_has_access_upload_document' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access_upload_document()}.
	 *
	 * @deprecated Use bboss_user_has_access_upload_document() instead.
	 */
	function bb_user_has_access_upload_document( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {
		return bboss_user_has_access_upload_document( $group_id, $user_id, $forum_id, $thread_id, $type );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Whether user has access to upload media or not.
 *
 * @param int    $group_id  group id to be check if passed.
 * @param int    $user_id   user id to be check if passed.
 * @param int    $forum_id  forum id to be check if passed.
 * @param int    $thread_id thread id.
 * @param string $type      from where permission to follow.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return mixed|void
 */
function bboss_user_has_access_upload_media( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {

	if ( empty( $user_id ) || ! bboss_is_active( 'media' ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		return bboss_groups_can_user_manage_media( $user_id, $group_id );
	} elseif ( ! empty( $forum_id ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ) {
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $group_ids ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_media( $user_id, current( $group_ids ) );
		} else {
			return ( function_exists( 'bboss_is_forums_media_support_enabled' ) && bboss_is_forums_media_support_enabled() ) && bboss_user_can_create_media();
		}
	} elseif ( ! empty( $thread_id ) && bboss_is_active( 'messages' ) ) {
		$is_group_message_thread = bboss_messages_is_group_thread( (int) $thread_id );
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		if ( $is_group_message_thread && ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_media( $user_id, $group_id );
		} else {
			return ( function_exists( 'bboss_is_messages_media_support_enabled' ) && bboss_is_messages_media_support_enabled() ) && bboss_user_can_create_media();
		}
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'message' === $type && bboss_is_active( 'messages' ) ) {
		return ( function_exists( 'bboss_is_messages_media_support_enabled' ) && bboss_is_messages_media_support_enabled() ) && bboss_user_can_create_media();
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'profile' === $type ) {
		return ( function_exists( 'bboss_is_profile_media_support_enabled' ) && bboss_is_profile_media_support_enabled() && bboss_user_can_create_media() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'forum' === $type ) {
		return ( function_exists( 'bboss_is_forums_media_support_enabled' ) && bboss_is_forums_media_support_enabled() ) && bboss_user_can_create_media();
	}

	return false;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access_upload_media' ) && ! function_exists( 'bb_user_has_access_upload_media' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access_upload_media()}.
	 *
	 * @deprecated Use bboss_user_has_access_upload_media() instead.
	 */
	function bb_user_has_access_upload_media( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {
		return bboss_user_has_access_upload_media( $group_id, $user_id, $forum_id, $thread_id, $type );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Whether user has access to upload GIF or not.
 *
 * @param int    $group_id  group id to be check if passed.
 * @param int    $user_id   user id to be check if passed.
 * @param int    $forum_id  forum id to be check if passed.
 * @param int    $thread_id thread id.
 * @param string $type      from where permission to follow.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return mixed|void
 */
function bboss_user_has_access_upload_gif( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {

	if ( empty( $user_id ) || ! bboss_is_active( 'media' ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		return bboss_is_groups_gif_support_enabled();
	} elseif ( ! empty( $forum_id ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ) {
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $group_ids ) && bboss_is_active( 'groups' ) ) {
			return bboss_is_groups_gif_support_enabled();
		} else {
			return ( function_exists( 'bboss_is_forums_gif_support_enabled' ) && bboss_is_forums_gif_support_enabled() );
		}
	} elseif ( ! empty( $thread_id ) && bboss_is_active( 'messages' ) ) {
		$is_group_message_thread = bboss_messages_is_group_thread( (int) $thread_id );
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		if ( $is_group_message_thread && ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
			return bboss_is_groups_gif_support_enabled();
		} else {
			return ( function_exists( 'bboss_is_messages_gif_support_enabled' ) && bboss_is_messages_gif_support_enabled() );
		}
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'message' === $type && bboss_is_active( 'messages' ) ) {
		return ( function_exists( 'bboss_is_messages_gif_support_enabled' ) && bboss_is_messages_gif_support_enabled() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'profile' === $type ) {
		return ( function_exists( 'bboss_is_profiles_gif_support_enabled' ) && bboss_is_profiles_gif_support_enabled() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'forum' === $type ) {
		return ( function_exists( 'bboss_is_forums_gif_support_enabled' ) && bboss_is_forums_gif_support_enabled() );
	}

	return false;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access_upload_gif' ) && ! function_exists( 'bb_user_has_access_upload_gif' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access_upload_gif()}.
	 *
	 * @deprecated Use bboss_user_has_access_upload_gif() instead.
	 */
	function bb_user_has_access_upload_gif( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {
		return bboss_user_has_access_upload_gif( $group_id, $user_id, $forum_id, $thread_id, $type );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start addons-media
/**
 * Whether the active Add-ons build is missing a player or picker library that moved into it.
 *
 * The video.js player and the GIPHY library moved from Platform into Add-ons.
 * Add-ons builds without them still provide GIFs, so the GIF picker would have no
 * library behind it. Used by bboss_media_gif_picker_available(). This checks the
 * running code, not the version number, so any build without the assets is
 * matched.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $register_function Add-ons function that registers the library.
 *
 * @return bool True when Add-ons is active and does not ship the library.
 */
function bboss_addons_lacks_moved_assets( $register_function ) {
	return defined( 'BB_ADDONS_PLUGIN_VERSION' ) && ! function_exists( $register_function );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_lacks_moved_assets' ) && ! function_exists( 'bb_addons_lacks_moved_assets' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_lacks_moved_assets()}.
	 *
	 * @deprecated Use bboss_addons_lacks_moved_assets() instead.
	 */
	function bb_addons_lacks_moved_assets( $register_function ) {
		return bboss_addons_lacks_moved_assets( $register_function );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start addons-media
/**
 * Whether the GIF picker can be shown on the front end.
 *
 * Works in AJAX requests too, where scripts are not registered.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return bool True when the GIF picker can be shown.
 */
function bboss_media_gif_picker_available() {
	$available = false;
	// @bbwt-com-start addons-media
	// The GIPHY library ships with BuddyBoss Add-ons. An Add-ons build from before
	// the library moved still provides GIFs, but the picker would fail without the
	// library. This checks the running Add-ons code. Saved GIFs, the REST API and
	// the settings are not affected.
	$available = ! bboss_addons_lacks_moved_assets( 'bb_addons_giphy_register_scripts' );
	// @bbwt-com-end addons-media
	return $available;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_gif_picker_available' ) && ! function_exists( 'bb_media_gif_picker_available' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_gif_picker_available()}.
	 *
	 * @deprecated Use bboss_media_gif_picker_available() instead.
	 */
	function bb_media_gif_picker_available() {
		return bboss_media_gif_picker_available();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Whether user has access to upload Emoji or not.
 *
 * @param int    $group_id  group id to be check if passed.
 * @param int    $user_id   user id to be check if passed.
 * @param int    $forum_id  forum id to be check if passed.
 * @param int    $thread_id thread id.
 * @param string $type      from where permission to follow.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return mixed|void
 */
function bboss_user_has_access_upload_emoji( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {

	if ( empty( $user_id ) || ! bboss_is_active( 'media' ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		return bboss_is_groups_emoji_support_enabled();
	} elseif ( ! empty( $forum_id ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ) {
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $group_ids ) && bboss_is_active( 'groups' ) ) {
			return bboss_is_groups_emoji_support_enabled();
		} else {
			return ( function_exists( 'bboss_is_forums_emoji_support_enabled' ) && bboss_is_forums_emoji_support_enabled() );
		}
	} elseif ( ! empty( $thread_id ) && bboss_is_active( 'messages' ) ) {
		$is_group_message_thread = bboss_messages_is_group_thread( (int) $thread_id );
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		if ( $is_group_message_thread && ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
			return bboss_is_groups_emoji_support_enabled();
		} else {
			return ( function_exists( 'bboss_is_messages_emoji_support_enabled' ) && bboss_is_messages_emoji_support_enabled() );
		}
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'message' === $type && bboss_is_active( 'messages' ) ) {
		return ( function_exists( 'bboss_is_messages_emoji_support_enabled' ) && bboss_is_messages_emoji_support_enabled() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'profile' === $type ) {
		return ( function_exists( 'bboss_is_profiles_emoji_support_enabled' ) && bboss_is_profiles_emoji_support_enabled() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'forum' === $type ) {
		return ( function_exists( 'bboss_is_forums_emoji_support_enabled' ) && bboss_is_forums_emoji_support_enabled() );
	}

	return false;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access_upload_emoji' ) && ! function_exists( 'bb_user_has_access_upload_emoji' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access_upload_emoji()}.
	 *
	 * @deprecated Use bboss_user_has_access_upload_emoji() instead.
	 */
	function bb_user_has_access_upload_emoji( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {
		return bboss_user_has_access_upload_emoji( $group_id, $user_id, $forum_id, $thread_id, $type );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Is the current page a group's video page?
 *
 * @since BuddyBoss 1.7.0
 *
 * @return bool True if the current page is a group's video page.
 */
function bboss_is_group_video() {
	$retval = false;

	if ( bboss_is_single_item() && bboss_is_groups_component() && bboss_is_current_action( 'videos' ) ) {
		$retval = true;
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_video' ) && ! function_exists( 'bp_is_group_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_video()}.
	 *
	 * @deprecated Use bboss_is_group_video() instead.
	 */
	function bp_is_group_video() {
		return bboss_is_group_video();
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks if user can create a video or not.
 *
 * @return bool Is user can create video or not.
 * @since BuddyBoss 1.7.0
 */
function bboss_user_can_create_video() {
	return (bool) apply_filters( 'bb_user_can_create_video', true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_can_create_video' ) && ! function_exists( 'bb_user_can_create_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_can_create_video()}.
	 *
	 * @deprecated Use bboss_user_can_create_video() instead.
	 */
	function bb_user_can_create_video() {
		return bboss_user_can_create_video();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether user has access to upload video or not.
 *
 * @param int    $group_id  group id to be check if passed.
 * @param int    $user_id   user id to be check if passed.
 * @param int    $forum_id  forum id to be check if passed.
 * @param int    $thread_id thread id.
 * @param string $type      from where permission to follow.
 *
 * @since BuddyBoss 1.7.0
 *
 * @return mixed|void
 */
function bboss_user_has_access_upload_video( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {

	if ( empty( $user_id ) || ! bboss_is_active( 'media' ) ) {
		return false;
	}

	if ( ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
		return bboss_groups_can_user_manage_video( $user_id, $group_id );
	} elseif ( ! empty( $forum_id ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ) {
		$group_ids = bboss_bbp_get_forum_group_ids( $forum_id );
		if ( ! empty( $group_ids ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_video( $user_id, current( $group_ids ) );
		} else {
			return ( function_exists( 'bboss_is_forums_video_support_enabled' ) && bboss_is_forums_video_support_enabled() ) && bboss_user_can_create_video();
		}
	} elseif ( ! empty( $thread_id ) && bboss_is_active( 'messages' ) ) {
		$is_group_message_thread = bboss_messages_is_group_thread( (int) $thread_id );
		$first_message           = BBoss_Messages_Thread::get_first_message( $thread_id );
		$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		if ( $is_group_message_thread && ! empty( $group_id ) && bboss_is_active( 'groups' ) ) {
			return bboss_groups_can_user_manage_video( $user_id, $group_id );
		} else {
			return ( function_exists( 'bboss_is_messages_video_support_enabled' ) && bboss_is_messages_video_support_enabled() ) && bboss_user_can_create_video();
		}
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'message' === $type && bboss_is_active( 'messages' ) ) {
		return ( function_exists( 'bboss_is_messages_video_support_enabled' ) && bboss_is_messages_video_support_enabled() ) && bboss_user_can_create_video();
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'profile' === $type ) {
		return ( function_exists( 'bboss_is_profile_video_support_enabled' ) && bboss_is_profile_video_support_enabled() && bboss_user_can_create_video() );
	} elseif ( empty( $group_id ) && empty( $forum_id ) && empty( $thread_id ) && 'forum' === $type ) {
		return ( function_exists( 'bboss_is_forums_video_support_enabled' ) && bboss_is_forums_video_support_enabled() ) && bboss_user_can_create_video();
	}

	return false;

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_user_has_access_upload_video' ) && ! function_exists( 'bb_user_has_access_upload_video' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_user_has_access_upload_video()}.
	 *
	 * @deprecated Use bboss_user_has_access_upload_video() instead.
	 */
	function bb_user_has_access_upload_video( $group_id = 0, $user_id = 0, $forum_id = 0, $thread_id = 0, $type = 'profile' ) {
		return bboss_user_has_access_upload_video( $group_id, $user_id, $forum_id, $thread_id, $type );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media
