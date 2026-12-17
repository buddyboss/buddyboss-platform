<?php
/**
 * BuddyPress XProfile Template Tags.
 *
 * @package BuddyBoss\XProfile
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Query for XProfile groups and fields.
 *
 * @since BuddyPress 1.0.0
 * @since BuddyPress 2.4.0 Introduced `$member_type` argument.
 * @since BuddyPress 11.0.0 `$profile_group_id` accepts an array of profile group ids.
 * @since BuddyBoss 2.3.90 `$profile_group_id` accepts an array of profile group ids.
 *
 * @global object $profile_template
 * @see BBoss_XProfile_Group::get() for full description of `$args` array.
 *
 * @param array|string $args {
 *     Array of arguments. See BBoss_XProfile_Group::get() for full description. Those arguments whose defaults differ
 *     from that method are described here:
 *     @type int            $user_id                Default: ID of the displayed user.
 *     @type string|array   $member_type            Default: 'any'.
 *     @type int|int[]|bool $profile_group_id       Default: false.
 *     @type bool           $hide_empty_groups      Default: true.
 *     @type bool           $hide_empty_fields      Defaults to true on the Dashboard, on a user's Edit Profile page,
 *                                                  or during registration. Otherwise false.
 *     @type bool           $fetch_fields           Default: true.
 *     @type bool           $fetch_field_data       Default: true.
 *     @type bool           $fetch_visibility_level Defaults to true when an admin is viewing a profile, or when a user is
 *                                                  viewing her own profile, or during registration. Otherwise false.
 *     @type int|bool       $exclude_groups         Default: false.
 *     @type int|bool       $exclude_fields         Default: false
 *     @type int|bool       $include_fields         Default: false
 *     @type bool           $update_meta_cache      Default: true.\
 * }
 *
 * @return bool
 */
function bboss_has_profile( $args = '' ) {
	global $profile_template;

	// Only show empty fields if we're on the Dashboard, or we're on a user's
	// profile edit page, or this is a registration page.
	$hide_empty_fields_default = ( ! is_network_admin() && ! is_admin() && ! bboss_is_user_profile_edit() && ! bboss_is_register_page() );

	// We only need to fetch visibility levels when viewing your own profile.
	if ( bboss_is_my_profile() || bboss_current_user_can( 'bp_moderate' ) || bboss_is_register_page() ) {
		$fetch_visibility_level_default = true;
	} else {
		$fetch_visibility_level_default = false;
	}

	// Parse arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'user_id'                => bboss_displayed_user_id(),
			'member_type'            => 'any',
			'profile_group_id'       => false,
			'hide_empty_groups'      => true,
			'hide_empty_fields'      => $hide_empty_fields_default,
			'fetch_fields'           => true,
			'fetch_field_data'       => true,
			'fetch_visibility_level' => $fetch_visibility_level_default,
			'exclude_groups'         => false, // Comma-separated list of profile field group IDs to exclude.
			'exclude_fields'         => false, // Comma-separated list of profile field IDs to exclude.
			'include_fields'         => false, // Comma-separated list of profile field IDs to include.
			'update_meta_cache'      => true,
		),
		'has_profile'
	);

	// Populate the template loop global.
	$profile_template = new BBoss_XProfile_Data_Template( $r );

	/**
	 * Filters whether or not a group has a profile to display.
	 *
	 * @since BuddyPress 1.1.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param bool   $has_groups       Whether or not there are group profiles to display.
	 * @param string $profile_template Current profile template being used.
	 * @param array  $r                Array of arguments passed into the BBoss_XProfile_Data_Template class.
	 */
	return apply_filters( 'bp_has_profile', $profile_template->has_groups(), $profile_template, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_has_profile' ) && ! function_exists( 'bp_has_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_has_profile()}.
	 *
	 * @deprecated Use bboss_has_profile() instead.
	 */
	function bp_has_profile( $args = '' ) {
		return bboss_has_profile( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Start off the profile groups.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_profile_groups() {
	global $profile_template;
	return $profile_template->profile_groups();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_groups' ) && ! function_exists( 'bp_profile_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_groups()}.
	 *
	 * @deprecated Use bboss_profile_groups() instead.
	 */
	function bp_profile_groups() {
		return bboss_profile_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Set up the profile groups.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_the_profile_group() {
	global $profile_template;
	return $profile_template->the_profile_group();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group' ) && ! function_exists( 'bp_the_profile_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group()}.
	 *
	 * @deprecated Use bboss_the_profile_group() instead.
	 */
	function bp_the_profile_group() {
		return bboss_the_profile_group();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether or not the group has fields to display.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_profile_group_has_fields() {
	global $profile_template;
	return $profile_template->has_fields();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_group_has_fields' ) && ! function_exists( 'bp_profile_group_has_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_group_has_fields()}.
	 *
	 * @deprecated Use bboss_profile_group_has_fields() instead.
	 */
	function bp_profile_group_has_fields() {
		return bboss_profile_group_has_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the class attribute for a field.
 *
 * @since BuddyPress 1.0.0
 *
 * @param mixed $class Extra classes to append to class attribute.
 *                     Pass mutiple class names as an array or
 *                     space-delimited string.
 */
function bboss_field_css_class( $class = false ) {
	echo bboss_get_field_css_class( $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns class="..." attribute markup; esc_attr would corrupt it.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_field_css_class' ) && ! function_exists( 'bp_field_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_field_css_class()}.
	 *
	 * @deprecated Use bboss_field_css_class() instead.
	 */
	function bp_field_css_class( $class = false ) {
		return bboss_field_css_class( $class );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the class attribute for a field.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string|bool $class Extra classes to append to class attribute.
	 * @return string
	 */
function bboss_get_field_css_class( $class = false ) {
	global $profile_template;

	$css_classes = array();

	if ( ! empty( $class ) ) {
		if ( ! is_array( $class ) ) {
			$class = preg_split( '#\s+#', $class );
		}
		$css_classes = array_map( 'sanitize_html_class', $class );
	}

	// Set a class with the field ID.
	$css_classes[] = 'field_' . $profile_template->field->id;

	// Set a class with the field name (sanitized).
	$css_classes[] = 'field_' . sanitize_title( $profile_template->field->name );

	$css_classes[] = 'field_order_' . $profile_template->field->field_order;

	// Set a class indicating whether the field is required or optional.
	if ( ! empty( $profile_template->field->is_required ) ) {
		$css_classes[] = 'required-field';
	} else {
		$css_classes[] = 'optional-field';
	}

	// Add the field visibility level.
	$css_classes[] = 'visibility-' . esc_attr( bboss_get_the_profile_field_visibility_level() );

	if ( 1 === $profile_template->current_field % 2 ) {
		$css_classes[] = 'alt';
	}

	$css_classes[] = 'field_type_' . sanitize_title( $profile_template->field->type );

	/**
	 * Filters the field classes to be applied to a field.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $css_classes Array of classes to be applied to field. Passed by reference.
	 */
	$css_classes = apply_filters_ref_array( 'bp_field_css_classes', array( &$css_classes ) );

	/**
	 * Filters the class HTML attribute to be used on a field.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value class HTML attribute with imploded classes.
	 */
	return apply_filters( 'bp_get_field_css_class', ' class="' . esc_attr( implode( ' ', $css_classes ) ) . '"' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_field_css_class' ) && ! function_exists( 'bp_get_field_css_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_field_css_class()}.
	 *
	 * @deprecated Use bboss_get_field_css_class() instead.
	 */
	function bp_get_field_css_class( $class = false ) {
		return bboss_get_field_css_class( $class );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether or not the XProfile field has data to display.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $profile_template
 *
 * @return mixed
 */
function bboss_field_has_data() {
	global $profile_template;

	/**
	 * Filters whether or not the XProfile field has data to display.
	 *
	 * @since BuddyPress 2.8.0
	 *
	 * @param bool   $value            Whether or not there is data to display.
	 * @param object $profile_template Profile template object.
	 * @param string $value            Profile field being displayed.
	 * @param string $value            Profile field ID being displayed.
	 */
	return apply_filters( 'bp_field_has_data', $profile_template->field_has_data, $profile_template, $profile_template->field, $profile_template->field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_field_has_data' ) && ! function_exists( 'bp_field_has_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_field_has_data()}.
	 *
	 * @deprecated Use bboss_field_has_data() instead.
	 */
	function bp_field_has_data() {
		return bboss_field_has_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether or not the XProfile field has public data to display.
 *
 * @since BuddyPress 1.0.0
 *
 * @global object $profile_template
 *
 * @return bool
 */
function bboss_field_has_public_data() {
	global $profile_template;

	/**
	 * Filters whether or not the XProfile field has public data to display.
	 *
	 * @since BuddyPress 2.8.0
	 *
	 * @param bool   $value            Whether or not there is public data to display.
	 * @param object $profile_template Profile template object.
	 * @param string $value            Profile field being displayed.
	 * @param string $value            Profile field ID being displayed.
	 */
	return apply_filters( 'bp_field_has_public_data', ( ! empty( $profile_template->field_has_data ) ), $profile_template, $profile_template->field, $profile_template->field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_field_has_public_data' ) && ! function_exists( 'bp_field_has_public_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_field_has_public_data()}.
	 *
	 * @deprecated Use bboss_field_has_public_data() instead.
	 */
	function bp_field_has_public_data() {
		return bboss_field_has_public_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group ID.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_the_profile_group_id() {
	echo esc_attr( bboss_get_the_profile_group_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_id' ) && ! function_exists( 'bp_the_profile_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_id()}.
	 *
	 * @deprecated Use bboss_the_profile_group_id() instead.
	 */
	function bp_the_profile_group_id() {
		return bboss_the_profile_group_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return int
	 */
function bboss_get_the_profile_group_id() {
	global $group;

	/**
	 * Filters the XProfile group ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $id ID for the profile group.
	 */
	return (int) apply_filters( 'bp_get_the_profile_group_id', $group->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_id' ) && ! function_exists( 'bp_get_the_profile_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_id()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_id() instead.
	 */
	function bp_get_the_profile_group_id() {
		return bboss_get_the_profile_group_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_the_profile_group_name() {
	echo bboss_get_the_profile_group_name(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via the wp_filter_kses filter chain; inline esc_html would double-encode intentional entities/HTML.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_name' ) && ! function_exists( 'bp_the_profile_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_name()}.
	 *
	 * @deprecated Use bboss_the_profile_group_name() instead.
	 */
	function bp_the_profile_group_name() {
		return bboss_the_profile_group_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_group_name() {
	global $group;

	/**
	 * Filters the XProfile group name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $name Name for the profile group.
	 */
	return apply_filters( 'bp_get_the_profile_group_name', $group->name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_name' ) && ! function_exists( 'bp_get_the_profile_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_name()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_name() instead.
	 */
	function bp_get_the_profile_group_name() {
		return bboss_get_the_profile_group_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group slug.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_group_slug() {
	echo esc_attr( bboss_get_the_profile_group_slug() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_slug' ) && ! function_exists( 'bp_the_profile_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_slug()}.
	 *
	 * @deprecated Use bboss_the_profile_group_slug() instead.
	 */
	function bp_the_profile_group_slug() {
		return bboss_the_profile_group_slug();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group slug.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_group_slug() {
	global $group;

	/**
	 * Filters the XProfile group slug.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Slug for the profile group.
	 */
	return apply_filters( 'bp_get_the_profile_group_slug', sanitize_title( $group->name ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_slug' ) && ! function_exists( 'bp_get_the_profile_group_slug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_slug()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_slug() instead.
	 */
	function bp_get_the_profile_group_slug() {
		return bboss_get_the_profile_group_slug();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group description.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_the_profile_group_description() {
	echo bboss_get_the_profile_group_description(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via the wp_filter_kses filter chain; inline esc_html would double-encode intentional entities/HTML.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_description' ) && ! function_exists( 'bp_the_profile_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_description()}.
	 *
	 * @deprecated Use bboss_the_profile_group_description() instead.
	 */
	function bp_the_profile_group_description() {
		return bboss_the_profile_group_description();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group description.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_group_description() {
	global $group;

	/**
	 * Filters the XProfile group description.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $description Description for the profile group.
	 */
	return apply_filters( 'bp_get_the_profile_group_description', $group->description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_description' ) && ! function_exists( 'bp_get_the_profile_group_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_description()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_description() instead.
	 */
	function bp_get_the_profile_group_description() {
		return bboss_get_the_profile_group_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group edit form action.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_group_edit_form_action() {
	echo esc_url( bboss_get_the_profile_group_edit_form_action() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_edit_form_action' ) && ! function_exists( 'bp_the_profile_group_edit_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_edit_form_action()}.
	 *
	 * @deprecated Use bboss_the_profile_group_edit_form_action() instead.
	 */
	function bp_the_profile_group_edit_form_action() {
		return bboss_the_profile_group_edit_form_action();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group edit form action.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_group_edit_form_action() {
	global $group;

	// Build the form action URL.
	$form_action = trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit/group/' . $group->id );

	/**
	 * Filters the action for the XProfile group edit form.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value URL for the action attribute on the
	 *                      profile group edit form.
	 */
	return apply_filters( 'bp_get_the_profile_group_edit_form_action', $form_action );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_edit_form_action' ) && ! function_exists( 'bp_get_the_profile_group_edit_form_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_edit_form_action()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_edit_form_action() instead.
	 */
	function bp_get_the_profile_group_edit_form_action() {
		return bboss_get_the_profile_group_edit_form_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group field IDs.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_group_field_ids() {
	echo esc_attr( bboss_get_the_profile_group_field_ids() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_group_field_ids' ) && ! function_exists( 'bp_the_profile_group_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_group_field_ids()}.
	 *
	 * @deprecated Use bboss_the_profile_group_field_ids() instead.
	 */
	function bp_the_profile_group_field_ids() {
		return bboss_the_profile_group_field_ids();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group field IDs.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_group_field_ids() {
	global $group;

	$field_ids = '';

	if ( ! empty( $group->fields ) ) {
		foreach ( (array) $group->fields as $field ) {
			$field_ids .= $field->id . ',';
		}
	}

	return substr( $field_ids, 0, -1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_group_field_ids' ) && ! function_exists( 'bp_get_the_profile_group_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_group_field_ids()}.
	 *
	 * @deprecated Use bboss_get_the_profile_group_field_ids() instead.
	 */
	function bp_get_the_profile_group_field_ids() {
		return bboss_get_the_profile_group_field_ids();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output a comma-separated list of field IDs that are to be submitted on profile edit.
 *
 * @since BuddyPress 2.1.0
 */
function bboss_the_profile_field_ids() {
	echo esc_attr( bboss_get_the_profile_field_ids() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_ids' ) && ! function_exists( 'bp_the_profile_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_ids()}.
	 *
	 * @deprecated Use bboss_the_profile_field_ids() instead.
	 */
	function bp_the_profile_field_ids() {
		return bboss_the_profile_field_ids();
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Generate a comma-separated list of field IDs that are to be submitted on profile edit.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_ids() {
	global $profile_template;

	$field_ids = array();
	foreach ( $profile_template->groups as $group ) {
		if ( ! empty( $group->fields ) ) {
			$field_ids = array_merge( $field_ids, wp_list_pluck( $group->fields, 'id' ) );
		}
	}

	// Remove member type field if already added in DB and if profile type is disabled.
	if ( function_exists( 'bboss_member_type_enable_disable' ) && false === bboss_member_type_enable_disable() ) {
		if ( function_exists( 'bboss_get_xprofile_member_type_field_id' ) ) {
			$field_ids = array_diff( $field_ids, array( bboss_get_xprofile_member_type_field_id() ) );
		}
	}

	// Remove member type field if there is no any member type in options.
	if ( function_exists( 'bboss_check_member_type_field_have_options' ) && false === bboss_check_member_type_field_have_options() ) {
		$field_ids = array_diff( $field_ids, array( bboss_get_xprofile_member_type_field_id() ) );
	}

	$field_ids = implode( ',', wp_parse_id_list( $field_ids ) );

	/**
	 * Filters the comma-separated list of field IDs.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param string $field_ids Comma-separated field IDs.
	 */
	return apply_filters( 'bp_get_the_profile_field_ids', $field_ids );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_ids' ) && ! function_exists( 'bp_get_the_profile_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_ids()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_ids() instead.
	 */
	function bp_get_the_profile_field_ids() {
		return bboss_get_the_profile_field_ids();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the XProfile fields.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_profile_fields() {
	global $profile_template;
	return $profile_template->profile_fields();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_fields' ) && ! function_exists( 'bp_profile_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_fields()}.
	 *
	 * @deprecated Use bboss_profile_fields() instead.
	 */
	function bp_profile_fields() {
		return bboss_profile_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sets up the XProfile field.
 *
 * @since BuddyPress 1.0.0
 *
 * @return mixed
 */
function bboss_the_profile_field() {
	global $profile_template;
	return $profile_template->the_profile_field();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field' ) && ! function_exists( 'bp_the_profile_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field()}.
	 *
	 * @deprecated Use bboss_the_profile_field() instead.
	 */
	function bp_the_profile_field() {
		return bboss_the_profile_field();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile field ID.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_id() {
	echo esc_attr( bboss_get_the_profile_field_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_id' ) && ! function_exists( 'bp_the_profile_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_id()}.
	 *
	 * @deprecated Use bboss_the_profile_field_id() instead.
	 */
	function bp_the_profile_field_id() {
		return bboss_the_profile_field_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile field ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return int
	 */
function bboss_get_the_profile_field_id() {
	global $field;

	/**
	 * Filters the XProfile field ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $id ID for the profile field.
	 */
	return (int) apply_filters( 'bp_get_the_profile_field_id', $field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_id' ) && ! function_exists( 'bp_get_the_profile_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_id()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_id() instead.
	 */
	function bp_get_the_profile_field_id() {
		return bboss_get_the_profile_field_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field name.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_the_profile_field_name() {
	echo bboss_get_the_profile_field_name(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via the wp_filter_kses filter chain; inline esc_html would double-encode intentional entities/HTML.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_name' ) && ! function_exists( 'bp_the_profile_field_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_name()}.
	 *
	 * @deprecated Use bboss_the_profile_field_name() instead.
	 */
	function bp_the_profile_field_name() {
		return bboss_the_profile_field_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Returns the XProfile field name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_name() {
	global $field;

	/**
	 * Filters the XProfile field name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $name Name for the profile field.
	 */
	return apply_filters( 'bp_get_the_profile_field_name', $field->name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_name' ) && ! function_exists( 'bp_get_the_profile_field_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_name()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_name() instead.
	 */
	function bp_get_the_profile_field_name() {
		return bboss_get_the_profile_field_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the XProfile field's alternate name, if added, empty otherwise.
 *
 * @global \BP_XProfile_Field_Type $field
 * @since BuddyBoss 1.0.0
 *
 * @param \BBoss_XProfile_Field_Type $the_field field object. Optional. Defaults to global $field object.
 * @return string
 */
function bboss_get_the_profile_field_alternate_name( $the_field = false ) {
	if ( ! $the_field ) {
		global $field;
		$the_field = $field;
	}

	/**
	 * Filters the XProfile field's alternate name.
	 *
	 * @since BuddyBoss 1.0.0
	 *
	 * @param string Alternate name for the profile field.
	 */
	return apply_filters( 'bp_get_the_profile_field_alternate_name', $the_field->get_alternate_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_alternate_name' ) && ! function_exists( 'bp_get_the_profile_field_alternate_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_alternate_name()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_alternate_name() instead.
	 */
	function bp_get_the_profile_field_alternate_name( $the_field = false ) {
		return bboss_get_the_profile_field_alternate_name( $the_field );
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field value.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_the_profile_field_value() {
	echo bboss_get_the_profile_field_value(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filter-escaped via bp_xprofile_escape_field_data (esc_html / xprofile_filter_kses).
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_value' ) && ! function_exists( 'bp_the_profile_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_value()}.
	 *
	 * @deprecated Use bboss_the_profile_field_value() instead.
	 */
	function bp_the_profile_field_value() {
		return bboss_the_profile_field_value();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Returns the XProfile field value.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_value() {
	global $field;

	$field->data->value = bboss_unserialize_profile_field( $field->data->value );

	if ( 'gender' === $field->type ) {
		$split_string       = explode( '_', $field->data->value, 2 );
		$field->data->value = $split_string[1];
	}

	if ( 'membertypes' === $field->type ) {

		// Check member type function exists.
		if ( function_exists( 'bboss_get_member_type' ) ) {

			// Get member existing member type.
			$member_type = bboss_get_member_type( bboss_displayed_user_id() );
			if ( '' === trim( $member_type ) ) {
				$field->data->value = '---';
				if ( function_exists( 'bboss_get_xprofile_member_type_field_id' ) && bboss_get_xprofile_member_type_field_id() > 0 ) {
					bboss_xprofile_set_field_data( bboss_get_xprofile_member_type_field_id(), bboss_displayed_user_id(), '' );
				}
			} else {
				if ( function_exists( 'bboss_get_xprofile_member_type_field_id' ) && bboss_get_xprofile_member_type_field_id() > 0 ) {
					bboss_xprofile_set_field_data( bboss_get_xprofile_member_type_field_id(), bboss_displayed_user_id(), bboss_member_type_post_by_type( $member_type ) );
				}
				$member_type_name = get_post_meta( $field->data->value, '_bp_member_type_label_singular_name', true );
				if ( '' === $member_type_name || false === $member_type_name ) {
					$field->data->value = '---';
				} else {
					$field->data->value = $member_type_name;
				}
			}
		} else {
			$field->data->value = '---';
		}
	}

	if ( 'socialnetworks' === $field->type ) {
		$field->data->value = bboss_get_user_social_networks_urls();
	}

	/**
	 * Filters the XProfile field value.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $value Value for the profile field.
	 * @param string $type  Type for the profile field.
	 * @param int    $id    ID for the profile field.
	 */
	return apply_filters( 'bp_get_the_profile_field_value', $field->data->value, $field->type, $field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_value' ) && ! function_exists( 'bp_get_the_profile_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_value()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_value() instead.
	 */
	function bp_get_the_profile_field_value() {
		return bboss_get_the_profile_field_value();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field edit value.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_edit_value() {
	echo bboss_get_the_profile_field_edit_value(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filter-escaped via bp_xprofile_escape_field_data (esc_html / xprofile_filter_kses).
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_edit_value' ) && ! function_exists( 'bp_the_profile_field_edit_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_edit_value()}.
	 *
	 * @deprecated Use bboss_the_profile_field_edit_value() instead.
	 */
	function bp_the_profile_field_edit_value() {
		return bboss_the_profile_field_edit_value();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Returns the XProfile field edit value.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_edit_value() {
	global $field;

	// Make sure field data object exists
	if ( ! isset( $field->data ) ) {
		$field->data = new stdClass();
	}

	// Default to empty value
	if ( ! isset( $field->data->value ) ) {
		$field->data->value = '';
	}

	// Was a new value posted? If so, use it instead.
	if ( isset( $_POST[ 'field_' . $field->id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: redisplays the submitted value after a failed save; nothing is changed.

		// This is sanitized via the filter below (based on the field type)
		$field->data->value = map_deep( $_POST[ 'field_' . $field->id ], 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only redisplay after a failed save; sanitised by the bp_get_the_profile_field_edit_value filters below (xprofile_sanitize_data_value_before_display(), bp_xprofile_escape_field_data(), stripslashes).
	}

	/**
	 * Filters the XProfile field edit value.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $field_value Current field edit value.
	 * @param string $type        Type for the profile field.
	 * @param int    $id          ID for the profile field.
	 */
	return apply_filters( 'bp_get_the_profile_field_edit_value', $field->data->value, $field->type, $field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_edit_value' ) && ! function_exists( 'bp_get_the_profile_field_edit_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_edit_value()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_edit_value() instead.
	 */
	function bp_get_the_profile_field_edit_value() {
		return bboss_get_the_profile_field_edit_value();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field type.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_type() {
	echo esc_attr( bboss_get_the_profile_field_type() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_type' ) && ! function_exists( 'bp_the_profile_field_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_type()}.
	 *
	 * @deprecated Use bboss_the_profile_field_type() instead.
	 */
	function bp_the_profile_field_type() {
		return bboss_the_profile_field_type();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Returns the XProfile field type.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_type() {
	global $field;

	/**
	 * Filters the XProfile field type.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $type Type for the profile field.
	 */
	return apply_filters( 'bp_the_profile_field_type', $field->type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_type' ) && ! function_exists( 'bp_get_the_profile_field_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_type()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_type() instead.
	 */
	function bp_get_the_profile_field_type() {
		return bboss_get_the_profile_field_type();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field description.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_description() {
	echo bboss_get_the_profile_field_description(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped via the wp_filter_kses filter chain; inline esc_html would double-encode intentional entities/HTML.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_description' ) && ! function_exists( 'bp_the_profile_field_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_description()}.
	 *
	 * @deprecated Use bboss_the_profile_field_description() instead.
	 */
	function bp_the_profile_field_description() {
		return bboss_the_profile_field_description();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Returns the XProfile field description.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_description() {
	global $field;

	/**
	 * Filters the XProfile field description.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $description Description for the profile field.
	 */
	return apply_filters( 'bp_get_the_profile_field_description', $field->description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_description' ) && ! function_exists( 'bp_get_the_profile_field_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_description()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_description() instead.
	 */
	function bp_get_the_profile_field_description() {
		return bboss_get_the_profile_field_description();
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the XProfile field input name.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_input_name() {
	echo esc_html( bboss_get_the_profile_field_input_name() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_input_name' ) && ! function_exists( 'bp_the_profile_field_input_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_input_name()}.
	 *
	 * @deprecated Use bboss_the_profile_field_input_name() instead.
	 */
	function bp_the_profile_field_input_name() {
		return bboss_the_profile_field_input_name();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Retursn the XProfile field input name.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_input_name() {
	global $field;

	/**
	 * Filters the profile field input name.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Value used for the name attribute on an input.
	 */
	return apply_filters( 'bp_get_the_profile_field_input_name', 'field_' . $field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_input_name' ) && ! function_exists( 'bp_get_the_profile_field_input_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_input_name()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_input_name() instead.
	 */
	function bp_get_the_profile_field_input_name() {
		return bboss_get_the_profile_field_input_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the action name for any signup errors related to this profile field.
 *
 * In the registration templates, signup errors are pulled from the global
 * object and rendered at actions that look like 'bp_field_12_errors'. This
 * function allows the action name to be easily concatenated and called in the
 * following fashion:
 *   do_action( bboss_get_the_profile_field_errors_action() );
 *
 * @since BuddyPress 1.8.0
 *
 * @return string The _errors action name corresponding to this profile field.
 */
function bboss_get_the_profile_field_errors_action() {
	global $field;
	return 'bp_field_' . $field->id . '_errors';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_errors_action' ) && ! function_exists( 'bp_get_the_profile_field_errors_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_errors_action()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_errors_action() instead.
	 */
	function bp_get_the_profile_field_errors_action() {
		return bboss_get_the_profile_field_errors_action();
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays field options HTML for field types of 'selectbox', 'multiselectbox',
 * 'radio', 'checkbox', and 'datebox'.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array $args Specify type for datebox. Allowed 'day', 'month', 'year'.
 */
function bboss_the_profile_field_options( $args = array() ) {
	echo bboss_get_the_profile_field_options( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns field option markup pre-escaped per option (esc_attr/esc_html); contains form controls wp_kses_post would strip.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_options' ) && ! function_exists( 'bp_the_profile_field_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_options()}.
	 *
	 * @deprecated Use bboss_the_profile_field_options() instead.
	 */
	function bp_the_profile_field_options( $args = array() ) {
		return bboss_the_profile_field_options( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Retrieves field options HTML for field types of 'selectbox', 'multiselectbox', 'radio', 'checkbox', and 'datebox'.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $args {
	 *     Array of optional arguments.
	 *     @type string|bool $type    Type of datebox. False if it's not a
	 *                                datebox, otherwise 'day, 'month', or 'year'. Default: false.
	 *     @type int         $user_id ID of the user whose profile values should be
	 *                                used when rendering options. Default: displayed user.
	 * }
	 *
	 * @return string $vaue Field options markup.
	 */
function bboss_get_the_profile_field_options( $args = array() ) {
	global $field;

	$args = bboss_parse_args(
		$args,
		array(
			'type'    => false,
			'user_id' => bboss_displayed_user_id(),
		),
		'get_the_profile_field_options'
	);

	/**
	 * In some cases, the $field global is not an instantiation of the BBoss_XProfile_Field class.
	 * However, we have to make sure that all data originally in $field gets merged back in, after reinstantiation.
	 */
	if ( ! method_exists( $field, 'get_children' ) ) {
		$field_obj = bboss_xprofile_get_field( $field->id );

		foreach ( $field as $field_prop => $field_prop_value ) {
			if ( ! isset( $field_obj->{$field_prop} ) ) {
				$field_obj->{$field_prop} = $field_prop_value;
			}
		}

		$field = $field_obj;
	}

	ob_start();
	$field->type_obj->edit_field_options_html( $args );
	$html = ob_get_contents();
	ob_end_clean();

	return $html;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_options' ) && ! function_exists( 'bp_get_the_profile_field_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_options()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_options() instead.
	 */
	function bp_get_the_profile_field_options( $args = array() ) {
		return bboss_get_the_profile_field_options( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Render whether or not a profile field is required.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_the_profile_field_is_required() {
	echo esc_html( bboss_get_the_profile_field_is_required() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_is_required' ) && ! function_exists( 'bp_the_profile_field_is_required' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_is_required()}.
	 *
	 * @deprecated Use bboss_the_profile_field_is_required() instead.
	 */
	function bp_the_profile_field_is_required() {
		return bboss_the_profile_field_is_required();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return whether or not a profile field is required.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return bool
	 */
function bboss_get_the_profile_field_is_required() {
	global $field;

	$retval = false;

	if ( isset( $field->is_required ) ) {
		$retval = $field->is_required;
	}

	/**
	 * Filters whether or not a profile field is required.
	 *
	 * @since BuddyPress 1.1.0
	 * @since BuddyPress 2.8.0 Added field ID.
	 *
	 * @param bool   $retval Whether or not the field is required.
	 * @param string $value  Field ID that may be required.
	 */
	return (bool) apply_filters( 'bp_get_the_profile_field_is_required', $retval, $field->id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_is_required' ) && ! function_exists( 'bp_get_the_profile_field_is_required' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_is_required()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_is_required() instead.
	 */
	function bp_get_the_profile_field_is_required() {
		return bboss_get_the_profile_field_is_required();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the visibility level of this field.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_the_profile_field_visibility_level() {
	echo esc_attr( bboss_get_the_profile_field_visibility_level() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_visibility_level' ) && ! function_exists( 'bp_the_profile_field_visibility_level' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_visibility_level()}.
	 *
	 * @deprecated Use bboss_the_profile_field_visibility_level() instead.
	 */
	function bp_the_profile_field_visibility_level() {
		return bboss_the_profile_field_visibility_level();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the visibility level of this field.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_visibility_level() {
	global $field;

	// On the registration page, values stored in POST should take
	// precedence over default visibility, so that submitted values
	// are not lost on failure.
	if ( bboss_is_register_page() && ! empty( $_POST[ 'field_' . $field->id . '_visibility' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: redisplays the visibility submitted on the registration form; nothing is changed.
		$retval = sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field->id . '_visibility' ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: redisplays the visibility submitted on the registration form; nothing is changed.
	} else {
		$retval = ! empty( $field->visibility_level ) ? $field->visibility_level : 'public';
	}

	/**
	 * Filters the profile field visibility level.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $retval Field visibility level.
	 */
	return apply_filters( 'bp_get_the_profile_field_visibility_level', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_visibility_level' ) && ! function_exists( 'bp_get_the_profile_field_visibility_level' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_visibility_level()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_visibility_level() instead.
	 */
	function bp_get_the_profile_field_visibility_level() {
		return bboss_get_the_profile_field_visibility_level();
	}
}
// @bbwt-com-end compat-layer


/**
 * Echo the visibility level label of this field.
 *
 * @since BuddyPress 1.6.0
 */
function bboss_the_profile_field_visibility_level_label() {
	echo esc_html( bboss_get_the_profile_field_visibility_level_label() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_visibility_level_label' ) && ! function_exists( 'bp_the_profile_field_visibility_level_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_visibility_level_label()}.
	 *
	 * @deprecated Use bboss_the_profile_field_visibility_level_label() instead.
	 */
	function bp_the_profile_field_visibility_level_label() {
		return bboss_the_profile_field_visibility_level_label();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the visibility level label of this field.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @return string
	 */
function bboss_get_the_profile_field_visibility_level_label() {
	global $field;

	// On the registration page, values stored in POST should take
	// precedence over default visibility, so that submitted values
	// are not lost on failure.
	if ( bboss_is_register_page() && ! empty( $_POST[ 'field_' . $field->id . '_visibility' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: redisplays the visibility submitted on the registration form; nothing is changed.
		$level = sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field->id . '_visibility' ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: redisplays the visibility submitted on the registration form; nothing is changed.
	} else {
		$level = ! empty( $field->visibility_level ) ? $field->visibility_level : 'public';
	}

	$fields = bboss_xprofile_get_visibility_levels();

	/**
	 * Filters the profile field visibility level label.
	 *
	 * @since BuddyPress 1.6.0
	 * @since BuddyPress 2.6.0 Added the `$level` parameter.
	 *
	 * @param string $retval Field visibility level label.
	 * @param string $level  Field visibility level.
	 */
	return apply_filters( 'bp_get_the_profile_field_visibility_level_label', $fields[ $level ]['label'], $level );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_visibility_level_label' ) && ! function_exists( 'bp_get_the_profile_field_visibility_level_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_visibility_level_label()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_visibility_level_label() instead.
	 */
	function bp_get_the_profile_field_visibility_level_label() {
		return bboss_get_the_profile_field_visibility_level_label();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return unserialized profile field data, and combine any array items into a
 * comma-separated string.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $value Content to maybe unserialize.
 * @return string
 */
function bboss_unserialize_profile_field( $value ) {
	if ( is_serialized( $value ) ) {
		// Disallow object instantiation to prevent PHP object injection from stored field values.
		$field_value = bboss_xprofile_safe_unserialize( $value );
		if ( is_array( $field_value ) ) {
			$field_value = implode( ', ', $field_value );
		}
		return $field_value;
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_unserialize_profile_field' ) && ! function_exists( 'bp_unserialize_profile_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_unserialize_profile_field()}.
	 *
	 * @deprecated Use bboss_unserialize_profile_field() instead.
	 */
	function bp_unserialize_profile_field( $value ) {
		return bboss_unserialize_profile_field( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output XProfile field data.
 *
 * @since BuddyPress 1.2.0
 *
 * @param string|array $args Array of arguments for field data. See {@link bp_get_profile_field_data}
 */
function bboss_profile_field_data( $args = '' ) {
	echo wp_kses_post( bboss_get_profile_field_data( $args ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_field_data' ) && ! function_exists( 'bp_profile_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_field_data()}.
	 *
	 * @deprecated Use bboss_profile_field_data() instead.
	 */
	function bp_profile_field_data( $args = '' ) {
		return bboss_profile_field_data( $args );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return XProfile field data.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param string|array $args {
	 *    Array of arguments for field data.
	 *
	 *    @type string|int|bool $field   Field identifier.
	 *    @type int             $user_id ID of the user to get field data for.
	 * }
	 * @return mixed
	 */
function bboss_get_profile_field_data( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'field'   => false, // Field name or ID.
			'user_id' => bboss_displayed_user_id(),
		)
	);

	/**
	 * Filters the profile field data.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.6.0 Added the `$r` parameter.
	 *
	 * @param mixed $value Profile data for a specific field for the user.
	 * @param array $r     Array of parsed arguments.
	 */
	return apply_filters( 'bp_get_profile_field_data', bboss_xprofile_get_field_data( $r['field'], $r['user_id'] ), $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_field_data' ) && ! function_exists( 'bp_get_profile_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_field_data()}.
	 *
	 * @deprecated Use bboss_get_profile_field_data() instead.
	 */
	function bp_get_profile_field_data( $args = '' ) {
		return bboss_get_profile_field_data( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get all profile field groups.
 *
 * @since BuddyPress 2.1.0
 * @since BuddyBoss [BBVERSION] The cache holds field properties instead of field objects, and
 *                              every key (also the per-profile-type ones) is invalidated on change.
 *
 * @return array $groups
 */
function bboss_profile_get_field_groups() {
	$cache_key = 'all';

	// Get user id.
	$user_id = bboss_displayed_user_id() ? bboss_displayed_user_id() : bboss_loggedin_user_id();

	// Get all member types for user.
	$member_types = bboss_get_member_type( $user_id, false );
	if ( ! empty( $member_types ) ) {

		// Prepare cache key for multiple member types.
		if ( is_array( $member_types ) ) {
			$member_types = md5( implode( '', $member_types ) );
		}

		// Cache key for member types.
		$cache_key = $member_types;
	}

	/*
	 * The cache holds the fields' public properties, not BP_XProfile_Field objects:
	 * a cached object can only be read back while its class name exists. Anything
	 * else (e.g. objects cached by an older version) is treated as a miss and replaced.
	 *
	 * Only 'all' is deleted by name when groups or fields change; the per-profile-type
	 * keys are invalidated through the group's last_changed value stored with the entry.
	 */
	$last_changed = wp_cache_get_last_changed( 'bp_xprofile_groups' );

	$groups = false;
	$cached = wp_cache_get( $cache_key, 'bp_xprofile_groups' );
	if (
		is_array( $cached ) &&
		isset( $cached['bb_fields_as_arrays'], $cached['groups'], $cached['last_changed'] ) &&
		is_array( $cached['groups'] ) &&
		$cached['last_changed'] === $last_changed
	) {
		$groups = array();
		foreach ( $cached['groups'] as $cached_group ) {
			$group = is_object( $cached_group ) ? clone $cached_group : $cached_group;
			if ( is_object( $group ) && isset( $group->fields ) && is_array( $group->fields ) ) {
				$fields = array();
				foreach ( $group->fields as $properties ) {
					if ( ! is_array( $properties ) ) {
						$fields[] = $properties;
						continue;
					}
					$field = new BBoss_XProfile_Field();
					foreach ( $properties as $property => $value ) {
						$field->{$property} = $value;
					}
					$field->type_obj            = bboss_xprofile_create_field_type( $field->type );
					$field->type_obj->field_obj = $field;
					$fields[]                   = $field;
				}
				$group->fields = $fields;
			}
			$groups[] = $group;
		}
	}

	if ( false === $groups ) {
		$groups = bboss_xprofile_get_groups( array( 'fetch_fields' => true ) );

		$to_cache = array();
		foreach ( (array) $groups as $group ) {
			$cached_group = is_object( $group ) ? clone $group : $group;
			if ( is_object( $cached_group ) && isset( $cached_group->fields ) && is_array( $cached_group->fields ) ) {
				$fields = array();
				foreach ( $cached_group->fields as $field ) {
					if ( ! $field instanceof BBoss_XProfile_Field ) {
						$fields[] = $field;
						continue;
					}
					$properties = get_object_vars( $field );
					unset( $properties['type_obj'] );
					$fields[] = $properties;
				}
				$cached_group->fields = $fields;
			}
			$to_cache[] = $cached_group;
		}
		wp_cache_set(
			$cache_key,
			array(
				'bb_fields_as_arrays' => 1,
				'last_changed'        => $last_changed,
				'groups'              => $to_cache,
			),
			'bp_xprofile_groups'
		);
	}

	/**
	 * Filters all profile field groups.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array $groups Array of available profile field groups.
	 */
	return apply_filters( 'bp_profile_get_field_groups', $groups );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_get_field_groups' ) && ! function_exists( 'bp_profile_get_field_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_get_field_groups()}.
	 *
	 * @deprecated Use bboss_profile_get_field_groups() instead.
	 */
	function bp_profile_get_field_groups() {
		return bboss_profile_get_field_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if there is more than one group of fields for the profile being edited.
 *
 * @since BuddyPress 2.1.0
 *
 * @return bool True if there is more than one profile field group.
 */
function bboss_profile_has_multiple_groups() {
	$has_multiple_groups = count( (array) bboss_profile_get_field_groups() ) > 1;

	/**
	 * Filters if there is more than one group of fields for the profile being edited.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param bool $has_multiple_groups Whether or not there are multiple groups.
	 */
	return (bool) apply_filters( 'bp_profile_has_multiple_groups', $has_multiple_groups );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_has_multiple_groups' ) && ! function_exists( 'bp_profile_has_multiple_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_has_multiple_groups()}.
	 *
	 * @deprecated Use bboss_profile_has_multiple_groups() instead.
	 */
	function bp_profile_has_multiple_groups() {
		return bboss_profile_has_multiple_groups();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the tabs to switch between profile field groups.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_profile_group_tabs() {
	echo wp_kses_post( bboss_get_profile_group_tabs() );

	/**
	 * Fires at the end of the tab output for switching between profile field
	 * groups. This action is in a strange place for legacy reasons.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'xprofile_profile_group_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_group_tabs' ) && ! function_exists( 'bp_profile_group_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_group_tabs()}.
	 *
	 * @deprecated Use bboss_profile_group_tabs() instead.
	 */
	function bp_profile_group_tabs() {
		return bboss_profile_group_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the XProfile group tabs.
 *
 * @since BuddyPress 2.3.0
 *
 * @return string
 */
function bboss_get_profile_group_tabs() {

	// Get field group data.
	$groups     = bboss_profile_get_field_groups();
	$group_name = bboss_get_profile_group_name();
	$tabs       = array();

	// Loop through field groups and put a tab-lst together.
	for ( $i = 0, $count = count( $groups ); $i < $count; ++$i ) {

		// Setup the selected class.
		$selected = '';
		if ( $group_name === $groups[ $i ]->name ) {
			$selected = ' class="current"';
		}

		// Skip if group has no fields.
		if ( empty( $groups[ $i ]->fields ) ) {
			continue;
		}

		// Build the profile field group link.
		$link = trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit/group/' . $groups[ $i ]->id );

		// Add tab to end of tabs array.
		$tabs[] = sprintf(
			'<li %1$s><a href="%2$s">%3$s</a></li>',
			$selected,
			esc_url( $link ),
			esc_html( apply_filters( 'bp_get_the_profile_group_name', $groups[ $i ]->name ) )
		);
	}

	/**
	 * Filters the tabs to display for profile field groups.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param array  $tabs       Array of tabs to display.
	 * @param array  $groups     Array of profile groups.
	 * @param string $group_name Name of the current group displayed.
	 */
	$tabs = apply_filters( 'xprofile_filter_profile_group_tabs', $tabs, $groups, $group_name );

	return join( '', $tabs );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_group_tabs' ) && ! function_exists( 'bp_get_profile_group_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_group_tabs()}.
	 *
	 * @deprecated Use bboss_get_profile_group_tabs() instead.
	 */
	function bp_get_profile_group_tabs() {
		return bboss_get_profile_group_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile group name.
 *
 * @since BuddyPress 1.0.0
 *
 * @param bool $deprecated Deprecated boolean parameter.
 *
 * @return string|null
 */
function bboss_profile_group_name( $deprecated = true ) {
	if ( ! $deprecated ) {
		return bboss_get_profile_group_name();
	} else {
		echo esc_html( bboss_get_profile_group_name() );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_group_name' ) && ! function_exists( 'bp_profile_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_group_name()}.
	 *
	 * @deprecated Use bboss_profile_group_name() instead.
	 */
	function bp_profile_group_name( $deprecated = true ) {
		return bboss_profile_group_name( $deprecated );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the XProfile group name.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return string
	 */
function bboss_get_profile_group_name() {

	// Check action variable.
	$group_id = bboss_action_variable( 1 );
	if ( empty( $group_id ) || ! is_numeric( $group_id ) ) {
		$group_id = 1;
	}

	// Check for cached group.
	$group = new BBoss_XProfile_Group( $group_id );

	/**
	 * Filters the profile group name.
	 *
	 * @since BuddyPress 1.0.0
	 * @since BuddyPress 2.6.0 Added the `$group_id` parameter
	 *
	 * @param string $name     Name of the profile group.
	 * @param int    $group_id ID of the profile group.
	 */
	return apply_filters( 'bp_get_profile_group_name', $group->name, $group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_group_name' ) && ! function_exists( 'bp_get_profile_group_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_group_name()}.
	 *
	 * @deprecated Use bboss_get_profile_group_name() instead.
	 */
	function bp_get_profile_group_name() {
		return bboss_get_profile_group_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render a formatted string displaying when a profile was last updated.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_profile_last_updated() {

	$last_updated = bboss_get_profile_last_updated();

	if ( empty( $last_updated ) ) {
		esc_html_e( 'Profile not recently updated.', 'buddyboss' );
	} else {
		echo esc_html( $last_updated );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_last_updated' ) && ! function_exists( 'bp_profile_last_updated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_last_updated()}.
	 *
	 * @deprecated Use bboss_profile_last_updated() instead.
	 */
	function bp_profile_last_updated() {
		return bboss_profile_last_updated();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return a formatted string displaying when a profile was last updated.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return bool|string
	 */
function bboss_get_profile_last_updated() {

	$last_updated = bboss_get_user_meta( bboss_displayed_user_id(), 'profile_last_updated', true );

	if ( ! empty( $last_updated ) ) {

		/**
		 * Filters the formatted string used to display when a profile was last updated.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param string $value Formatted last updated indicator string.
		 */
		/* translators: %s: human-readable time since the profile was last updated. */
		return apply_filters( 'bp_get_profile_last_updated', sprintf( __( 'Profile updated %s', 'buddyboss' ), bboss_core_time_since( strtotime( $last_updated ) ) ) );
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_last_updated' ) && ! function_exists( 'bp_get_profile_last_updated' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_last_updated()}.
	 *
	 * @deprecated Use bboss_get_profile_last_updated() instead.
	 */
	function bp_get_profile_last_updated() {
		return bboss_get_profile_last_updated();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display the current profile group ID.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_current_profile_group_id() {
	echo esc_attr( bboss_get_current_profile_group_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_current_profile_group_id' ) && ! function_exists( 'bp_current_profile_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_current_profile_group_id()}.
	 *
	 * @deprecated Use bboss_current_profile_group_id() instead.
	 */
	function bp_current_profile_group_id() {
		return bboss_current_profile_group_id();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the current profile group ID.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return int
	 */
function bboss_get_current_profile_group_id() {
	$profile_group_id = bboss_action_variable( 1 );
	if ( empty( $profile_group_id ) ) {
		$profile_group_id = 1;
	}

	/**
	 * Filters the current profile group ID.
	 *
	 * Possible values are admin/profile/edit/[group-id].
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param int $profile_group_id Current profile group ID.
	 */
	return (int) apply_filters( 'bp_get_current_profile_group_id', $profile_group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_current_profile_group_id' ) && ! function_exists( 'bp_get_current_profile_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_current_profile_group_id()}.
	 *
	 * @deprecated Use bboss_get_current_profile_group_id() instead.
	 */
	function bp_get_current_profile_group_id() {
		return bboss_get_current_profile_group_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render an avatar delete link.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_avatar_delete_link() {
	echo wp_kses_post( bboss_get_avatar_delete_link() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_avatar_delete_link' ) && ! function_exists( 'bp_avatar_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_avatar_delete_link()}.
	 *
	 * @deprecated Use bboss_avatar_delete_link() instead.
	 */
	function bp_avatar_delete_link() {
		return bboss_avatar_delete_link();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return an avatar delete link.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @return string
	 */
function bboss_get_avatar_delete_link() {

	/**
	 * Filters the link used for deleting an avatar.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $value Nonced URL used for deleting an avatar.
	 */
	return apply_filters( 'bp_get_avatar_delete_link', wp_nonce_url( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/change-avatar/delete-avatar/', 'bp_delete_avatar_link' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_avatar_delete_link' ) && ! function_exists( 'bp_get_avatar_delete_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_avatar_delete_link()}.
	 *
	 * @deprecated Use bboss_get_avatar_delete_link() instead.
	 */
	function bp_get_avatar_delete_link() {
		return bboss_get_avatar_delete_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render an edit profile button.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_edit_profile_button() {
	bboss_button(
		array(
			'id'                => 'edit_profile',
			'component'         => 'xprofile',
			'must_be_logged_in' => true,
			'block_self'        => true,
			'link_href'         => trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit' ),
			'link_class'        => 'edit',
			'link_text'         => __( 'Edit Profile', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_edit_profile_button' ) && ! function_exists( 'bp_edit_profile_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_edit_profile_button()}.
	 *
	 * @deprecated Use bboss_edit_profile_button() instead.
	 */
	function bp_edit_profile_button() {
		return bboss_edit_profile_button();
	}
}
// @bbwt-com-end compat-layer


/** Visibility ****************************************************************/

/**
 * Echo the field visibility radio buttons.
 *
 * @since BuddyPress 1.6.0
 *
 * @param array|string $args Args for the radio buttons. See {@link bp_profile_get_visibility_radio_buttons}
 */
function bboss_profile_visibility_radio_buttons( $args = '' ) {
	echo bboss_profile_get_visibility_radio_buttons( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns form-control markup (<select>/<option>/<input>) pre-escaped per value at construction; wp_kses_post strips the controls.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_visibility_radio_buttons' ) && ! function_exists( 'bp_profile_visibility_radio_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_visibility_radio_buttons()}.
	 *
	 * @deprecated Use bboss_profile_visibility_radio_buttons() instead.
	 */
	function bp_profile_visibility_radio_buttons( $args = '' ) {
		return bboss_profile_visibility_radio_buttons( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the field visibility radio buttons.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array|string $args {
	 *    Args for the radio buttons.
	 *
	 *    @type int    $field_id     ID of the field to render.
	 *    @type string $before       Markup to render before the field.
	 *    @type string $after        Markup to render after the field.
	 *    @type string $before_radio Markup to render before the radio button.
	 *    @type string $after_radio  Markup to render after the radio button.
	 *    @type string $class        Class to apply to the field markup.
	 * }
	 * @return string $retval
	 */
function bboss_profile_get_visibility_radio_buttons( $args = '' ) {

	// Parse optional arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'field_id'     => bboss_get_the_profile_field_id(),
			'before'       => '<div class="radio">',
			'after'        => '</div>',
			'before_radio' => '',
			'after_radio'  => '',
			'class'        => 'bp-xprofile-visibility',
		),
		'xprofile_visibility_radio_buttons'
	);

	// Empty return value, filled in below if a valid field ID is found.
	$retval = '';

	// Only do-the-do if there's a valid field ID.
	if ( ! empty( $r['field_id'] ) ) :

		// Start the output buffer.
		ob_start();

		// Output anything before.
		echo wp_kses_post( $r['before'] ); ?>

			<?php if ( bboss_current_user_can( 'bp_xprofile_change_field_visibility' ) ) : ?>

				<?php foreach ( bboss_xprofile_get_visibility_levels() as $level ) : ?>

					<?php echo wp_kses_post( sprintf( $r['before_radio'], esc_attr( $level['id'] ) ) ); ?>

					<div class="bp-radio-wrap">
						<input class="bs-styled-radio" type="radio" id="<?php echo esc_attr( 'see-field_' . $r['field_id'] . '_' . $level['id'] ); ?>" name="<?php echo esc_attr( 'field_' . $r['field_id'] . '_visibility' ); ?>" value="<?php echo esc_attr( $level['id'] ); ?>" <?php checked( $level['id'], bboss_get_the_profile_field_visibility_level() ); ?> />
						<label for="<?php echo esc_attr( 'see-field_' . $r['field_id'] . '_' . $level['id'] ); ?>"><span class="field-visibility-text"><?php echo esc_html( $level['label'] ); ?></span></label>
					</div>

					<?php echo wp_kses_post( $r['after_radio'] ); ?>

				<?php endforeach; ?>

				<?php
			endif;

			// Output anything after.
			echo wp_kses_post( $r['after'] );

			// Get the output buffer and empty it.
			$retval = ob_get_clean();
		endif;

	/**
	 * Filters the radio buttons for setting visibility.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $retval HTML output for the visibility radio buttons.
	 * @param array  $r      Parsed arguments to be used with display.
	 * @param array  $args   Original passed in arguments to be used with display.
	 */
	return apply_filters( 'bp_profile_get_visibility_radio_buttons', $retval, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_get_visibility_radio_buttons' ) && ! function_exists( 'bp_profile_get_visibility_radio_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_get_visibility_radio_buttons()}.
	 *
	 * @deprecated Use bboss_profile_get_visibility_radio_buttons() instead.
	 */
	function bp_profile_get_visibility_radio_buttons( $args = '' ) {
		return bboss_profile_get_visibility_radio_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the XProfile field visibility select list for settings.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array|string $args Args for the select list. See {@link bp_profile_get_settings_visibility_select}
 */
function bboss_profile_settings_visibility_select( $args = '' ) {
	echo bboss_profile_get_settings_visibility_select( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns pre-escaped select/radio markup (esc_attr/esc_html, wp_kses_post on wrappers); contains form controls wp_kses_post would strip.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_settings_visibility_select' ) && ! function_exists( 'bp_profile_settings_visibility_select' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_settings_visibility_select()}.
	 *
	 * @deprecated Use bboss_profile_settings_visibility_select() instead.
	 */
	function bp_profile_settings_visibility_select( $args = '' ) {
		return bboss_profile_settings_visibility_select( $args );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return the XProfile field visibility select list for settings.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array|string $args {
	 *    Args for the select list.
	 *
	 *    @type int    $field_id ID of the field to render.
	 *    @type string $before   Markup to render before the field.
	 *    @type string $before_controls  markup before form controls.
	 *    @type string $after    Markup to render after the field.
	 *    @type string $after_controls Markup after the form controls.
	 *    @type string $class    Class to apply to the field markup.
	 *    @type string $label_class Class to apply for the label element.
	 *    @type string $notoggle_tag Markup element to use for notoggle tag.
	 *    @type string $notoggle_class Class to apply to the notoggle element.
	 * }
	 * @return string $retval
	 */
function bboss_profile_get_settings_visibility_select( $args = '' ) {

	// Parse optional arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'field_id'        => bboss_get_the_profile_field_id(),
			'before'          => '',
			'before_controls' => '',
			'after'           => '',
			'after_controls'  => '',
			'class'           => 'bp-xprofile-visibility',
			'label_class'     => 'bp-screen-reader-text',
			'notoggle_tag'    => 'span',
			'notoggle_class'  => 'field-visibility-settings-notoggle',
		),
		'xprofile_settings_visibility_select'
	);

	// Empty return value, filled in below if a valid field ID is found.
	$retval = '';

	// Only do-the-do if there's a valid field ID.
	if ( ! empty( $r['field_id'] ) ) :

		// Start the output buffer.
		ob_start();

		// Output anything before.
		echo wp_kses_post( $r['before'] );
		?>

			<?php if ( bboss_current_user_can( 'bp_xprofile_change_field_visibility' ) ) : ?>

				<?php echo wp_kses_post( $r['before_controls'] ); ?>

				<label for="<?php echo esc_attr( 'field_' . $r['field_id'] ); ?>_visibility" class="<?php echo esc_attr( $r['label_class'] ); ?>">
					<?php esc_html_e( 'Select visibility', 'buddyboss' ); /* translators: accessibility text */ ?>
				</label>
				<select class="<?php echo esc_attr( $r['class'] ); ?>" name="<?php echo esc_attr( 'field_' . $r['field_id'] ); ?>_visibility" id="<?php echo esc_attr( 'field_' . $r['field_id'] ); ?>_visibility">

					<?php foreach ( bboss_xprofile_get_visibility_levels() as $level ) : ?>

						<option value="<?php echo esc_attr( $level['id'] ); ?>" <?php selected( $level['id'], bboss_get_the_profile_field_visibility_level() ); ?>><?php echo esc_html( $level['label'] ); ?></option>

					<?php endforeach; ?>

				</select>

				<?php echo wp_kses_post( $r['after_controls'] ); ?>

			<?php else : ?>

				<<?php echo esc_html( $r['notoggle_tag'] ); ?> class="<?php echo esc_attr( $r['notoggle_class'] ); ?>"><?php bboss_the_profile_field_visibility_level_label(); ?></<?php echo esc_html( $r['notoggle_tag'] ); ?>>

				<?php
			endif;

			// Output anything after.
			echo wp_kses_post( $r['after'] );

			// Get the output buffer and empty it.
			$retval = ob_get_clean();
		endif;

	/**
	 * Filters the dropdown list for setting visibility.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param string $retval HTML output for the visibility dropdown list.
	 * @param array  $r      Parsed arguments to be used with display.
	 * @param array  $args   Original passed in arguments to be used with display.
	 */
	return apply_filters( 'bp_profile_settings_visibility_select', $retval, $r, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_get_settings_visibility_select' ) && ! function_exists( 'bp_profile_get_settings_visibility_select' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_get_settings_visibility_select()}.
	 *
	 * @deprecated Use bboss_profile_get_settings_visibility_select() instead.
	 */
	function bp_profile_get_settings_visibility_select( $args = '' ) {
		return bboss_profile_get_settings_visibility_select( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'required' markup in extended profile field labels.
 *
 * @since BuddyPress 2.4.0
 */
function bboss_the_profile_field_required_label() {
	echo wp_kses_post( bboss_get_the_profile_field_required_label() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_required_label' ) && ! function_exists( 'bp_the_profile_field_required_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_required_label()}.
	 *
	 * @deprecated Use bboss_the_profile_field_required_label() instead.
	 */
	function bp_the_profile_field_required_label() {
		return bboss_the_profile_field_required_label();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the 'required' markup in extended profile field labels.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @return string HTML for the required label.
	 */
function bboss_get_the_profile_field_required_label() {
	$retval = '';

	if ( bboss_get_the_profile_field_is_required() ) {
		$translated_string = __( '(required)', 'buddyboss' );

		$retval  = ' <span class="bp-required-field-label">';
		$retval .= apply_filters( 'bp_get_the_profile_field_required_label', $translated_string, bboss_get_the_profile_field_id() );
		$retval .= '</span>';

	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_required_label' ) && ! function_exists( 'bp_get_the_profile_field_required_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_required_label()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_required_label() instead.
	 */
	function bp_get_the_profile_field_required_label() {
		return bboss_get_the_profile_field_required_label();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the 'optional' markup in extended profile field labels.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_the_profile_field_optional_label() {
	echo wp_kses_post( bboss_get_the_profile_field_optional_label() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_the_profile_field_optional_label' ) && ! function_exists( 'bp_the_profile_field_optional_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_the_profile_field_optional_label()}.
	 *
	 * @deprecated Use bboss_the_profile_field_optional_label() instead.
	 */
	function bp_the_profile_field_optional_label() {
		return bboss_the_profile_field_optional_label();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the 'optional' markup in extended profile field labels.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return string HTML for the optional label.
 */
function bboss_get_the_profile_field_optional_label() {
	$retval = '';

	if ( ! bboss_get_the_profile_field_is_required() ) {

		// @note Removed (optional) text from here for the future reference.
		$translated_string = __( '(optional)', 'buddyboss' );

		$retval  = ' <span class="bp-optional-field-label">';
		$retval .= apply_filters( 'bp_get_the_profile_field_optional_label', $translated_string, bboss_get_the_profile_field_id() );
		$retval .= '</span>';

	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_the_profile_field_optional_label' ) && ! function_exists( 'bp_get_the_profile_field_optional_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_the_profile_field_optional_label()}.
	 *
	 * @deprecated Use bboss_get_the_profile_field_optional_label() instead.
	 */
	function bp_get_the_profile_field_optional_label() {
		return bboss_get_the_profile_field_optional_label();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the data attribute for a field.
 *
 * @since BuddyBoss 1.1.6
 *
 * @param mixed $class Extra data to append to data attribute.
 *                     Pass mutiple data names as an array or
 *                     space-delimited string.
 */
function bboss_field_data_attribute( $attribute = false ) {
	echo bboss_get_field_data_attribute( $attribute ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- returns built data-attribute markup; escaping would corrupt the attribute string.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_field_data_attribute' ) && ! function_exists( 'bp_field_data_attribute' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_field_data_attribute()}.
	 *
	 * @deprecated Use bboss_field_data_attribute() instead.
	 */
	function bp_field_data_attribute( $attribute = false ) {
		return bboss_field_data_attribute( $attribute );
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Return the data attribute for a field.
	 *
	 * @since BuddyBoss 1.1.6
	 *
	 * @param string|bool $attribute Extra data to append to data attribute.
	 * @return string
	 */
function bboss_get_field_data_attribute( $attribute = false ) {
	global $profile_template;

	$data_attribute = array();

	$data_attribute[] = ' data-index="' . esc_attr( $profile_template->field->field_order ) . '" ';

	/**
	 * Filters the field data to be applied to a field.
	 *
	 * @since BuddyBoss 1.1.6
	 *
	 * @param array $data_attribute Array of data attribute to be applied to field. Passed by reference.
	 */
	$data_attribute = apply_filters_ref_array( 'bp_field_data_attribute', array( &$data_attribute ) );

	/**
	 * Filters the data HTML attribute to be used on a field.
	 *
	 * @since BuddyBoss 1.1.6
	 *
	 * @param string $value data HTML attribute with imploded data attributes.
	 */
	return apply_filters( 'bp_get_field_data_attribute', implode( ' ', $data_attribute ) . '"' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_field_data_attribute' ) && ! function_exists( 'bp_get_field_data_attribute' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_field_data_attribute()}.
	 *
	 * @deprecated Use bboss_get_field_data_attribute() instead.
	 */
	function bp_get_field_data_attribute( $attribute = false ) {
		return bboss_get_field_data_attribute( $attribute );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate social networks field values.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param string $html The member social networks.
 * @param string $original_option_values The field value.
 * @param string $social_networks_id The social network id.
 *
 * @return string|null
 */
function bboss_get_user_social_networks_urls_with_visibility( $html, $original_option_values, $social_networks_id ) {

	if ( strpos( $html, 'social-networks-wrap' ) === false ) {
		return '';
	}

	return $html;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_social_networks_urls_with_visibility' ) && ! function_exists( 'bb_get_user_social_networks_urls_with_visibility' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_social_networks_urls_with_visibility()}.
	 *
	 * @deprecated Use bboss_get_user_social_networks_urls_with_visibility() instead.
	 */
	function bb_get_user_social_networks_urls_with_visibility( $html, $original_option_values, $social_networks_id ) {
		return bboss_get_user_social_networks_urls_with_visibility( $html, $original_option_values, $social_networks_id );
	}
}
// @bbwt-com-end compat-layer

