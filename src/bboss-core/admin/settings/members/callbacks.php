<?php
/**
 * BuddyBoss Admin Settings - Members Callbacks.
 *
 * Sanitize callback functions for Members feature settings.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Sanitize display name format setting.
 *
 * Accepts only allowed display name format values.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized display name format value.
 */
function bboss_members_sanitize_display_name_format( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'first_name', 'first_last_name', 'nickname' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'first_name';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_display_name_format' ) && ! function_exists( 'bb_members_sanitize_display_name_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_display_name_format()}.
	 *
	 * @deprecated Use bboss_members_sanitize_display_name_format() instead.
	 */
	function bb_members_sanitize_display_name_format( $value ) {
		return bboss_members_sanitize_display_name_format( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize profile slug format setting.
 *
 * Accepts only 'username' or 'unique_id'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized slug format value.
 */
function bboss_members_sanitize_slug_format( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'username', 'unique_identifier' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'username';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_slug_format' ) && ! function_exists( 'bb_members_sanitize_slug_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_slug_format()}.
	 *
	 * @deprecated Use bboss_members_sanitize_slug_format() instead.
	 */
	function bb_members_sanitize_slug_format( $value ) {
		return bboss_members_sanitize_slug_format( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize profile avatar type setting.
 *
 * Accepts only 'BuddyBoss' or 'WordPress'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized avatar type value.
 */
function bboss_members_sanitize_avatar_type( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'BuddyBoss', 'WordPress' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'BuddyBoss';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_avatar_type' ) && ! function_exists( 'bb_members_sanitize_avatar_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_avatar_type()}.
	 *
	 * @deprecated Use bboss_members_sanitize_avatar_type() instead.
	 */
	function bb_members_sanitize_avatar_type( $value ) {
		return bboss_members_sanitize_avatar_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize default profile avatar type setting.
 *
 * Accepts only allowed default avatar type values.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized default avatar type value.
 */
function bboss_members_sanitize_default_avatar_type( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'buddyboss', 'display-name', 'custom' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'buddyboss';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_default_avatar_type' ) && ! function_exists( 'bb_members_sanitize_default_avatar_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_default_avatar_type()}.
	 *
	 * @deprecated Use bboss_members_sanitize_default_avatar_type() instead.
	 */
	function bb_members_sanitize_default_avatar_type( $value ) {
		return bboss_members_sanitize_default_avatar_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize default profile cover type setting.
 *
 * Accepts only allowed cover type values.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized default cover type value.
 */
function bboss_members_sanitize_default_cover_type( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'buddyboss', 'none', 'custom' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'buddyboss';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_default_cover_type' ) && ! function_exists( 'bb_members_sanitize_default_cover_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_default_cover_type()}.
	 *
	 * @deprecated Use bboss_members_sanitize_default_cover_type() instead.
	 */
	function bb_members_sanitize_default_cover_type( $value ) {
		return bboss_members_sanitize_default_cover_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize member layout format setting.
 *
 * Accepts only allowed layout format values.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized layout format value.
 */
function bboss_members_sanitize_layout_format( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'list_grid', 'grid', 'list' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'list_grid';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_layout_format' ) && ! function_exists( 'bb_members_sanitize_layout_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_layout_format()}.
	 *
	 * @deprecated Use bboss_members_sanitize_layout_format() instead.
	 */
	function bb_members_sanitize_layout_format( $value ) {
		return bboss_members_sanitize_layout_format( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize member layout default format setting.
 *
 * Accepts only 'grid' or 'list'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized default format value.
 */
function bboss_members_sanitize_default_format( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'grid', 'list' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'grid';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_default_format' ) && ! function_exists( 'bb_members_sanitize_default_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_default_format()}.
	 *
	 * @deprecated Use bboss_members_sanitize_default_format() instead.
	 */
	function bb_members_sanitize_default_format( $value ) {
		return bboss_members_sanitize_default_format( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize member toggle list elements.
 *
 * Expects an associative array where keys are element slugs and values are 0/1.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return array Sanitized array of element_slug => 0|1.
 */
function bboss_members_sanitize_toggle_list( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$sanitized = array();
	foreach ( $value as $key => $val ) {
		$sanitized[ sanitize_key( $key ) ] = absint( $val ) ? 1 : 0;
	}

	return $sanitized;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_toggle_list' ) && ! function_exists( 'bb_members_sanitize_toggle_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_toggle_list()}.
	 *
	 * @deprecated Use bboss_members_sanitize_toggle_list() instead.
	 */
	function bb_members_sanitize_toggle_list( $value ) {
		return bboss_members_sanitize_toggle_list( $value );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start paid-extras
/**
 * Sanitize profile header style setting.
 *
 * Accepts only 'left' or 'centered'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized header style value.
 */
function bboss_members_sanitize_header_style( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'left', 'centered' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'left';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_header_style' ) && ! function_exists( 'bb_members_sanitize_header_style' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_header_style()}.
	 *
	 * @deprecated Use bboss_members_sanitize_header_style() instead.
	 */
	function bb_members_sanitize_header_style( $value ) {
		return bboss_members_sanitize_header_style( $value );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

// @bbwt-com-start paid-extras
/**
 * Sanitize profile cover image width setting.
 *
 * Accepts only 'default' or 'full'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized cover width value.
 */
function bboss_members_sanitize_cover_width( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'default', 'full' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'default';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_cover_width' ) && ! function_exists( 'bb_members_sanitize_cover_width' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_cover_width()}.
	 *
	 * @deprecated Use bboss_members_sanitize_cover_width() instead.
	 */
	function bb_members_sanitize_cover_width( $value ) {
		return bboss_members_sanitize_cover_width( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize profile cover image height setting.
 *
 * Accepts only 'small' or 'large'.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized cover height value.
 */
function bboss_members_sanitize_cover_height( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'small', 'large' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'small';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sanitize_cover_height' ) && ! function_exists( 'bb_members_sanitize_cover_height' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sanitize_cover_height()}.
	 *
	 * @deprecated Use bboss_members_sanitize_cover_height() instead.
	 */
	function bb_members_sanitize_cover_height( $value ) {
		return bboss_members_sanitize_cover_height( $value );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

// =========================================================================
// POST-SAVE HOOKS (bb_admin_save_feature_settings_after)
//
// Priority ordering — must run in this order:
// 2  - bb_members_sync_connection_component          (sync friends to bp-active-components + bb-active-features)
// 3  - bb_members_handle_avatar_type_wordpress       (force-disable gravatar when avatar type is WordPress)
// 5  - bb_members_validate_image_settings_after_save (revert invalid avatar/cover selections)
// 10 - bb_members_handle_display_name_format_change  (update xprofile field meta on name format change)
// 10 - bb_members_handle_slug_format_change          (flush caches when profile slug format changes)
//
// PRE-SAVE HOOK (bb_admin_settings_before_get_feature):
// 10 - bb_members_capture_pre_save_state             (capture avatar/cover/slug values before save loop)
//
// RESPONSE FILTER (bb_admin_save_feature_settings_response):
// 10 - bb_members_sync_reverted_image_values         (sync reverted avatar/cover/gravatar values to AJAX response)
// @bbwt-com-start paid-extras
//
// PRO HOOKS (registered in buddyboss-platform-pro):
// 5  - bb_reset_primary_action_on_connection_toggle   (reset directory primary action when connections disabled)
// @bbwt-com-end paid-extras
// =========================================================================

/**
 * Sync friends component activation state when connection toggle is saved.
 *
 * Adds or removes 'friends' from bp-active-components based on the
 * bb_enable_member_connections toggle value. Runs at priority 2 so
 * component state is updated before other connection-related save hooks.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID being saved.
 * @param array  $settings   Full submitted settings.
 * @param array  $saved      Keys and values saved by core.
 *
 * @return void
 */
function bboss_members_sync_connection_component( $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id || ! array_key_exists( 'bb_enable_member_connections', $settings ) ) {
		return;
	}

	$enable = ! empty( $settings['bb_enable_member_connections'] );

	// Sync to bp-active-components (legacy, so bp_is_active('friends') works).
	$active_components = bboss_get_option( 'bp-active-components', array() );
	if ( ! is_array( $active_components ) ) {
		$active_components = array();
	}

	$was_active = ! empty( $active_components['friends'] );

	// Only run install/uninstall when the state actually changes.
	// bp_core_install() is expensive (creates DB tables, flushes cache, flushes rewrite rules).
	if ( $enable !== $was_active ) {
		$previously_active = $active_components;

		if ( $enable ) {
			$active_components['friends'] = 1;
		} else {
			unset( $active_components['friends'] );
		}

		// Replicate legacy component toggle: install pages, update option, uninstall removed.
		// Schema file is not auto-loaded in AJAX context, so require it explicitly.
		require_once bboss()->plugin_dir . '/bboss-core/admin/bboss-core-admin-schema.php';

		bboss_core_install( $active_components );
		bboss_core_add_page_mappings( $active_components );
		bboss_update_option( 'bp-active-components', $active_components );

		$uninstalled = array_diff_key( $previously_active, $active_components );
		if ( ! empty( $uninstalled ) ) {
			bboss_core_uninstall( $uninstalled );
		}
	}

	// Sync to bb-active-features (primary storage for Settings 2.0).
	$active_features = bboss_get_option( 'bb-active-features', array() );
	if ( ! is_array( $active_features ) ) {
		$active_features = array();
	}

	$active_features['friends'] = $enable ? 1 : 0;
	bboss_update_option( 'bb-active-features', $active_features );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sync_connection_component' ) && ! function_exists( 'bb_members_sync_connection_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sync_connection_component()}.
	 *
	 * @deprecated Use bboss_members_sync_connection_component() instead.
	 */
	function bb_members_sync_connection_component( $feature_id, $settings, $saved ) {
		return bboss_members_sync_connection_component( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_save_feature_settings_after', 'bb_members_sync_connection_component', 2, 3 );

/**
 * Get or set members pre-save state for post-save comparison.
 *
 * Uses a static variable instead of a PHP global for cross-hook state.
 * Call with no arguments to read, or pass an array to set.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array|null $state Optional. Pass an array to set state. Omit or null to read.
 *
 * @return array The pre-save state array.
 */
function bboss_members_get_pre_save_state( $state = null ) {
	static $saved_state = array();

	if ( null !== $state && is_array( $state ) ) {
		$saved_state = $state;
	}

	return $saved_state;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_get_pre_save_state' ) && ! function_exists( 'bb_members_get_pre_save_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_get_pre_save_state()}.
	 *
	 * @deprecated Use bboss_members_get_pre_save_state() instead.
	 */
	function bb_members_get_pre_save_state( $state = null ) {
		return bboss_members_get_pre_save_state( $state );
	}
}
// @bbwt-com-end compat-layer


/**
 * Capture members settings state before save for post-save comparison.
 *
 * Captures the current value of settings that need before/after comparison
 * (e.g., avatar type, cover type, slug format) before the save loop updates them.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID being saved.
 *
 * @return void
 */
function bboss_members_capture_pre_save_state( $feature_id ) {
	if ( 'members' !== $feature_id ) {
		return;
	}

	bboss_members_get_pre_save_state(
		array(
			'profile_avatar_type'         => bboss_get_profile_avatar_type(),
			'disable_avatar_uploads'      => bboss_disable_avatar_uploads(),
			'default_profile_avatar_type' => bboss_get_default_profile_avatar_type(),
			'enable_profile_gravatar'     => bboss_enable_profile_gravatar(),
			'default_profile_cover_type'  => bboss_get_default_profile_cover_type(),
			'profile_slug_format'         => bboss_get_profile_slug_format(),
			'display_name_format'         => bboss_get_option( 'bp-display-name-format', 'first_name' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_capture_pre_save_state' ) && ! function_exists( 'bb_members_capture_pre_save_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_capture_pre_save_state()}.
	 *
	 * @deprecated Use bboss_members_capture_pre_save_state() instead.
	 */
	function bb_members_capture_pre_save_state( $feature_id ) {
		return bboss_members_capture_pre_save_state( $feature_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_settings_before_save_feature', 'bb_members_capture_pre_save_state', 10, 1 );

/**
 * Handle display name format change after save.
 *
 * When the display name format changes, update xprofile field meta
 * for visibility and required status based on the selected format.
 * Replicates legacy BP_Admin_Setting_Xprofile::settings_save() logic.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Full submitted settings.
 * @param array  $saved      Keys and values saved by core.
 *
 * @return void
 */
function bboss_members_handle_display_name_format_change( $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id ) {
		return;
	}

	if ( ! array_key_exists( 'bp-display-name-format', $settings ) ) {
		return;
	}

	$display_name_format = bboss_get_option( 'bp-display-name-format', 'first_name' );

	// Skip field meta updates if the format hasn't actually changed.
	$pre_save_state = bboss_members_get_pre_save_state();
	$format_before  = ! empty( $pre_save_state['display_name_format'] ) ? $pre_save_state['display_name_format'] : '';
	if ( $format_before === $display_name_format ) {
		return;
	}

	if ( 'first_last_name' === $display_name_format || 'first_name' === $display_name_format ) {
		$firstname_field_id = bboss_xprofile_firstname_field_id();
		bboss_xprofile_update_field_meta( $firstname_field_id, 'default_visibility', 'public' );
		bboss_xprofile_update_field_meta( $firstname_field_id, 'allow_custom_visibility', 'disabled' );

		// Make the first name field required if not already.
		$field = bboss_xprofile_get_field( $firstname_field_id );
		if ( $field ) {
			$field->is_required = true;
			$field->save();
		}

		if ( 'first_last_name' === $display_name_format ) {
			$lastname_field_id = bboss_xprofile_lastname_field_id();
			bboss_xprofile_update_field_meta( $lastname_field_id, 'default_visibility', 'public' );
		}
	} elseif ( 'nickname' === $display_name_format ) {
		$nickname_field_id = bboss_xprofile_nickname_field_id();
		bboss_xprofile_update_field_meta( $nickname_field_id, 'default_visibility', 'public' );
		bboss_xprofile_update_field_meta( $nickname_field_id, 'allow_custom_visibility', 'disabled' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_handle_display_name_format_change' ) && ! function_exists( 'bb_members_handle_display_name_format_change' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_handle_display_name_format_change()}.
	 *
	 * @deprecated Use bboss_members_handle_display_name_format_change() instead.
	 */
	function bb_members_handle_display_name_format_change( $feature_id, $settings, $saved ) {
		return bboss_members_handle_display_name_format_change( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_save_feature_settings_after', 'bb_members_handle_display_name_format_change', 10, 3 );

/**
 * Handle avatar type WordPress selection after save.
 *
 * When avatar type is set to WordPress, force-disable Gravatar setting.
 * Replicates legacy BP_Admin_Setting_Xprofile::settings_save() logic.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Full submitted settings.
 * @param array  $saved      Keys and values saved by core.
 *
 * @return void
 */
function bboss_members_handle_avatar_type_wordpress( $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id ) {
		return;
	}

	if ( ! array_key_exists( 'bp-profile-avatar-type', $settings ) ) {
		return;
	}

	$avatar_type = bboss_get_profile_avatar_type();

	if ( 'WordPress' === $avatar_type ) {
		bboss_update_option( 'bp-enable-profile-gravatar', '' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_handle_avatar_type_wordpress' ) && ! function_exists( 'bb_members_handle_avatar_type_wordpress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_handle_avatar_type_wordpress()}.
	 *
	 * @deprecated Use bboss_members_handle_avatar_type_wordpress() instead.
	 */
	function bb_members_handle_avatar_type_wordpress( $feature_id, $settings, $saved ) {
		return bboss_members_handle_avatar_type_wordpress( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_save_feature_settings_after', 'bb_members_handle_avatar_type_wordpress', 3, 3 );

/**
 * Validate profile avatar and cover image type selections after save.
 *
 * In the legacy admin, the Upload Custom Avatar block is always in the DOM; when the user
 * selects Custom they see it immediately and upload, then Save (hidden field has the URL).
 * In Settings 2.0 the upload is a separate step: user selects Custom → must Save first →
 * then the Upload section stays visible and they can upload. So we only revert when they
 * *had* Custom with an image and then removed the image. We do not revert when they just
 * selected Custom (no image yet), so the selection persists and they can upload after Save.
 *
 * - If avatar type is 'custom' and no custom avatar URL: revert only when previous type was
 *   also 'custom' (they removed the image). Otherwise keep 'custom' so Upload section stays open.
 * - If avatar type is 'display-name' but no image editor available, revert to 'buddyboss'.
 * - Same for cover: revert only when prev was 'custom' and image is now empty.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Full submitted settings.
 * @param array  $saved      Keys and values saved by core.
 *
 * @return void
 */
function bboss_members_validate_image_settings_after_save( $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id ) {
		return;
	}

	$has_avatar = array_key_exists( 'bp-default-profile-avatar-type', $settings );
	$has_cover  = array_key_exists( 'bp-default-profile-cover-type', $settings );

	if ( ! $has_avatar && ! $has_cover ) {
		return;
	}

	$pre_save_state = bboss_members_get_pre_save_state();

	// --- Avatar type validation ---
	// Only validate avatar sub-options when avatar type is BuddyBoss.
	// When WordPress is selected, these sub-options are irrelevant.
	$current_avatar_type = isset( $settings['bp-profile-avatar-type'] ) ? $settings['bp-profile-avatar-type'] : bboss_get_profile_avatar_type();

	if ( $has_avatar && 'BuddyBoss' === $current_avatar_type ) {
		$avatar_type = bboss_get_default_profile_avatar_type();

		// Revert only when they had Custom and then removed the image. Do not revert when they
		// just selected Custom (so Save keeps Custom and Upload Custom Avatar section stays visible).
		if ( 'custom' === $avatar_type ) {
			$custom_avatar = bboss_get_default_custom_upload_profile_avatar();
			$prev_type     = ! empty( $pre_save_state['default_profile_avatar_type'] ) ? $pre_save_state['default_profile_avatar_type'] : 'buddyboss';

			if ( empty( $custom_avatar ) && 'custom' === $prev_type ) {
				bboss_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
			}
		}

		// If 'display-name' but no image editor available, revert.
		if ( 'display-name' === $avatar_type && ! wp_image_editor_supports() ) {
			bboss_update_option( 'bp-default-profile-avatar-type', 'buddyboss' );
		}
	}
	// When avatar type is WordPress, no avatar sub-option validation is needed
	// because the UI hides these fields when WordPress is selected.

	// --- Cover type validation ---
	if ( $has_cover ) {
		$cover_type = bboss_get_default_profile_cover_type();

		// Revert only when they had Custom and then removed the image.
		if ( 'custom' === $cover_type ) {
			$custom_cover = bboss_get_default_custom_upload_profile_cover();
			$prev_type    = ! empty( $pre_save_state['default_profile_cover_type'] ) ? $pre_save_state['default_profile_cover_type'] : 'buddyboss';

			if ( empty( $custom_cover ) && 'custom' === $prev_type ) {
				bboss_update_option( 'bp-default-profile-cover-type', 'buddyboss' );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_validate_image_settings_after_save' ) && ! function_exists( 'bb_members_validate_image_settings_after_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_validate_image_settings_after_save()}.
	 *
	 * @deprecated Use bboss_members_validate_image_settings_after_save() instead.
	 */
	function bb_members_validate_image_settings_after_save( $feature_id, $settings, $saved ) {
		return bboss_members_validate_image_settings_after_save( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_save_feature_settings_after', 'bb_members_validate_image_settings_after_save', 5, 3 );

/**
 * Sync reverted image setting values into the save response.
 *
 * After bboss_members_validate_image_settings_after_save() may revert avatar/cover
 * type values, this filter updates only the affected keys in the response so
 * React stays in sync.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array  $response_data Response data being sent.
 * @param string $feature_id    Feature ID.
 * @param array  $settings      Full submitted settings.
 * @param array  $saved         Keys and values saved by core.
 *
 * @return array Modified response data.
 */
function bboss_members_sync_reverted_image_values( $response_data, $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id ) {
		return $response_data;
	}

	// Only re-read the specific keys that post-save hooks may have modified:
	// - bp-default-profile-avatar-type / bp-default-profile-cover-type: reverted by bb_members_validate_image_settings_after_save() at priority 5.
	// - bp-enable-profile-gravatar: force-disabled by bb_members_handle_avatar_type_wordpress() at priority 3 when avatar type is WordPress.
	$revertable_keys = array(
		'bp-default-profile-avatar-type',
		'bp-default-profile-cover-type',
		'bp-enable-profile-gravatar',
	);

	foreach ( $revertable_keys as $key ) {
		if ( isset( $saved[ $key ] ) ) {
			$actual = bboss_get_option( $key, $saved[ $key ] );
			if ( $actual !== $saved[ $key ] ) {
				$response_data['saved'][ $key ] = $actual;
			}
		}
	}

	return $response_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_sync_reverted_image_values' ) && ! function_exists( 'bb_members_sync_reverted_image_values' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_sync_reverted_image_values()}.
	 *
	 * @deprecated Use bboss_members_sync_reverted_image_values() instead.
	 */
	function bb_members_sync_reverted_image_values( $response_data, $feature_id, $settings, $saved ) {
		return bboss_members_sync_reverted_image_values( $response_data, $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_save_feature_settings_response', 'bb_members_sync_reverted_image_values', 10, 4 );

/**
 * Handle slug format change after save.
 *
 * When the profile slug format changes, flush all caches including
 * Performance API cache. Replicates legacy settings_save() logic.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Full submitted settings.
 * @param array  $saved      Keys and values saved by core.
 *
 * @return void
 */
function bboss_members_handle_slug_format_change( $feature_id, $settings, $saved ) {
	if ( 'members' !== $feature_id ) {
		return;
	}

	if ( ! array_key_exists( 'bb_profile_slug_format', $settings ) ) {
		return;
	}

	$pre_save_state = bboss_members_get_pre_save_state();
	$slug_before    = ! empty( $pre_save_state['profile_slug_format'] ) ? $pre_save_state['profile_slug_format'] : '';
	$slug_after     = bboss_get_profile_slug_format();

	if ( $slug_before !== $slug_after ) {
		// Flush all caches — slug format affects every member URL site-wide.
		// Legacy BP_Admin_Setting_Xprofile::settings_save() uses the same approach.
		wp_cache_flush();

		// Purge all the cache for API (member URLs changed).
		if ( class_exists( 'BuddyBoss\Performance\Cache' ) ) {
			BuddyBoss\Performance\Cache::instance()->purge_all();
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_handle_slug_format_change' ) && ! function_exists( 'bb_members_handle_slug_format_change' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_handle_slug_format_change()}.
	 *
	 * @deprecated Use bboss_members_handle_slug_format_change() instead.
	 */
	function bb_members_handle_slug_format_change( $feature_id, $settings, $saved ) {
		return bboss_members_handle_slug_format_change( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_admin_save_feature_settings_after', 'bb_members_handle_slug_format_change', 10, 3 );

// =========================================================================
// AJAX-TIME FIELD ENRICHMENT
//
// These filters hook into bb_admin_settings_format_field_data and run
// during bb_admin_get_feature_settings AJAX requests — NOT at page load.
//
// Why a field may need enrichment:
//
// 1. TIMING — The data source (e.g., xprofile fields, component state) is
// not available at registration time (bp_loaded priority 4). Options are
// registered as empty [] and populated here when everything is loaded.
// @bbwt-com-start paid-extras
//
// 2. PRO KEY MISMATCH — Several fields (header elements, directory elements,
// directory actions) are Pro-only features. Pro stores its enabled/disabled
// state under its own DB keys. Settings 2.0 registers new distinct DB keys.
// On first open, get_option() on the new key returns empty, so React would
// show all toggles as OFF even on a live site with a saved Pro config.
// The back-fill reads from Pro's getter functions (which read the Pro keys)
// and injects the correct { slug: 0|1 } map. Once the admin saves through
// Settings 2.0, the new key is written and the back-fill is skipped.
// @bbwt-com-end paid-extras
// =========================================================================

// @bbwt-com-start paid-extras
/**
 * Convert an element array to a Settings 2.0 option format.
 *
 * Public utility used by Pro and extensions to transform element arrays
 * (from bboss_get_profile_header_elements(), bboss_get_member_directory_elements(),
 * bboss_get_member_directory_profile_actions()) into the Settings 2.0 options format.
 * Platform itself no longer calls this directly — it is kept as a public
 * API for Pro and third-party plugins that need to transform element arrays
 * into Settings 2.0 option format.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array $elements Array of elements with 'element_label', 'element_name', 'element_class' keys.
 *
 * @return array Options array with 'label', 'value', and optional 'disabled' keys.
 */
function bboss_members_elements_to_options( $elements ) {
	$options = array();

	foreach ( $elements as $element ) {
		$option = array(
			'label' => $element['element_label'],
			'value' => $element['element_name'],
		);

		if ( ! empty( $element['element_class'] ) && false !== strpos( $element['element_class'], 'bp-hide' ) ) {
			$option['disabled'] = true;
		}

		$options[] = $option;
	}

	return $options;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_elements_to_options' ) && ! function_exists( 'bb_members_elements_to_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_elements_to_options()}.
	 *
	 * @deprecated Use bboss_members_elements_to_options() instead.
	 */
	function bb_members_elements_to_options( $elements ) {
		return bboss_members_elements_to_options( $elements );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras

/**
 * Inject dynamic cover image dimensions into the upload help text at AJAX time.
 *
 * At field registration time (bp_loaded priority 5), theme compat features are
 * not yet available (they register at priority 12). This filter runs when the
 * admin fetches settings via AJAX, by which time theme compat is fully loaded.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array  $field_data Formatted field data.
 * @param array  $field      Original field registration data.
 * @param string $feature_id Feature ID.
 *
 * @return array Modified field data.
 */
function bboss_members_enrich_cover_upload_help_text( $field_data, $field, $feature_id ) {
	if ( 'members' !== $feature_id || 'bp-default-profile-cover-type' !== ( isset( $field_data['name'] ) ? $field_data['name'] : '' ) ) {
		return $field_data;
	}

	if ( ! empty( $field_data['upload_config'] ) ) {
		// Cover dimensions drive both the help-text recommendation and the
		// React `<CoverCropModal>` aspect ratio. Component slug 'members' here
		// is the public alias the theme-compat layer accepts; internally it
		// maps to the `xprofile` cover settings just like the AJAX upload
		// dispatch in `bp_attachments_cover_image_ajax_upload()` does.
		$cover_dimensions = bboss_attachments_get_default_custom_cover_image_dimensions( 'members' );

		if ( empty( $field_data['upload_config']['help_text'] ) ) {
			$field_data['upload_config']['help_text'] = sprintf(
				/* translators: 1: width in pixels, 2: height in pixels. */
				__( 'Upload a default cover image (JPG or PNG, recommended size: %1$s×%2$s px).', 'buddyboss' ),
				(int) $cover_dimensions['width'],
				(int) $cover_dimensions['height']
			);
		}

		// Inject the dimensions so React's CoverCropModal can read the cover
		// aspect ratio without hardcoding it. Falls back to the modal's own
		// FALLBACK_RATIO (1950×450) if this key is missing on older builds.
		if ( empty( $field_data['upload_config']['dimensions'] ) && is_array( $cover_dimensions ) ) {
			$field_data['upload_config']['dimensions'] = array(
				'width'  => isset( $cover_dimensions['width'] ) ? (int) $cover_dimensions['width'] : 0,
				'height' => isset( $cover_dimensions['height'] ) ? (int) $cover_dimensions['height'] : 0,
			);
		}
	}

	return $field_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_enrich_cover_upload_help_text' ) && ! function_exists( 'bb_members_enrich_cover_upload_help_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_enrich_cover_upload_help_text()}.
	 *
	 * @deprecated Use bboss_members_enrich_cover_upload_help_text() instead.
	 */
	function bb_members_enrich_cover_upload_help_text( $field_data, $field, $feature_id ) {
		return bboss_members_enrich_cover_upload_help_text( $field_data, $field, $feature_id );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_settings_format_field_data', 'bb_members_enrich_cover_upload_help_text', 10, 3 );

/**
 * Allow member profile url_getter functions in the image upload allowlist.
 *
 * The AJAX handler restricts which functions can be called as url_getters for
 * security. This filter adds the two member-profile-specific getters so that
 * saved custom avatar and cover image URLs are resolved and returned to React.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array $allowed_url_getters List of allowed url_getter function names.
 *
 * @return array Extended list including member profile getter functions.
 */
function bboss_members_allow_image_url_getters( $allowed_url_getters ) {
	$allowed_url_getters[] = 'bboss_get_default_custom_upload_profile_avatar';
	$allowed_url_getters[] = 'bboss_get_default_custom_upload_profile_cover';

	return $allowed_url_getters;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_allow_image_url_getters' ) && ! function_exists( 'bb_members_allow_image_url_getters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_allow_image_url_getters()}.
	 *
	 * @deprecated Use bboss_members_allow_image_url_getters() instead.
	 */
	function bb_members_allow_image_url_getters( $allowed_url_getters ) {
		return bboss_members_allow_image_url_getters( $allowed_url_getters );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_settings_allowed_url_getters', 'bb_members_allow_image_url_getters' );

/**
 * Inject dynamic avatar dimensions into the upload help text at AJAX time.
 *
 * `bp_core_avatar_full_width`/`bp_core_avatar_full_height` return 0 at registration time (bp_loaded
 * priority 5) because avatar setup hasn't run yet. This filter runs during
 * the AJAX request when dimensions are fully available.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array  $field_data Formatted field data.
 * @param array  $field      Original field registration data.
 * @param string $feature_id Feature ID.
 *
 * @return array Modified field data.
 */
function bboss_members_enrich_avatar_upload_help_text( $field_data, $field, $feature_id ) {
	if ( 'members' !== $feature_id || 'bp-default-profile-avatar-type' !== ( isset( $field_data['name'] ) ? $field_data['name'] : '' ) ) {
		return $field_data;
	}

	if ( ! empty( $field_data['upload_config'] ) && empty( $field_data['upload_config']['help_text'] ) ) {
		$field_data['upload_config']['help_text'] = sprintf(
			/* translators: 1: width in pixels, 2: height in pixels. */
			__( 'Upload a default avatar image (JPG or PNG, recommended size: %1$s×%2$s px).', 'buddyboss' ),
			absint( bboss_core_avatar_full_width() ),
			absint( bboss_core_avatar_full_height() )
		);
	}

	return $field_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_enrich_avatar_upload_help_text' ) && ! function_exists( 'bb_members_enrich_avatar_upload_help_text' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_enrich_avatar_upload_help_text()}.
	 *
	 * @deprecated Use bboss_members_enrich_avatar_upload_help_text() instead.
	 */
	function bb_members_enrich_avatar_upload_help_text( $field_data, $field, $feature_id ) {
		return bboss_members_enrich_avatar_upload_help_text( $field_data, $field, $feature_id );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_settings_format_field_data', 'bb_members_enrich_avatar_upload_help_text', 10, 3 );

/**
 * Inject profile type options at AJAX time.
 *
 * The bboss_get_active_member_types() runs a WP_Query for bp-member-type CPT which
 * should not execute on every admin page load. This filter populates the
 * Default Profile Type select options only when the admin fetches settings.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array  $field_data Formatted field data.
 * @param array  $field      Original field registration data.
 * @param string $feature_id Feature ID.
 *
 * @return array Modified field data.
 */
function bboss_members_enrich_profile_type_options( $field_data, $field, $feature_id ) {
	if ( 'members' !== $feature_id || 'bp-member-type-default-on-registration' !== ( isset( $field_data['name'] ) ? $field_data['name'] : '' ) ) {
		return $field_data;
	}

	if ( ! empty( $field_data['options'] ) ) {
		return $field_data;
	}

	$type_options = array(
		array(
			'label' => __( 'Select', 'buddyboss' ),
			'value' => '',
		),
	);

	$member_types = bboss_get_active_member_types();

	// Prime post caches to avoid N+1 get_post_meta() calls in the loop.
	// _prime_post_caches() is public since WP 6.1; guard for WP 6.0 compat.
	if ( ! empty( $member_types ) && function_exists( '_prime_post_caches' ) ) {
		_prime_post_caches( $member_types, false, true );
	}

	foreach ( $member_types as $member_type_id ) {
		$type_name        = bboss_get_member_type_key( $member_type_id );
		$member_type_name = get_post_meta( $member_type_id, '_bp_member_type_label_name', true );

		if ( ! empty( $type_name ) ) {
			$type_options[] = array(
				'label' => $member_type_name,
				'value' => $type_name,
			);
		}
	}

	$field_data['options'] = $type_options;

	return $field_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_enrich_profile_type_options' ) && ! function_exists( 'bb_members_enrich_profile_type_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_enrich_profile_type_options()}.
	 *
	 * @deprecated Use bboss_members_enrich_profile_type_options() instead.
	 */
	function bb_members_enrich_profile_type_options( $field_data, $field, $feature_id ) {
		return bboss_members_enrich_profile_type_options( $field_data, $field, $feature_id );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_settings_format_field_data', 'bb_members_enrich_profile_type_options', 10, 3 );

/**
 * Push updated profile-types-enabled flag back to the React layer after save.
 *
 * The Profile Type Redirects section on the Login Redirects panel hides via a
 * section-level conditional that reads `window.bbAdminData.isProfileTypesEnabled`.
 * That flag is set on page load via wp_localize_script, but it must also stay
 * fresh whenever the `bp-member-type-enable-disable` toggle is saved — from
 * any feature page in the SPA. We attach the current value to every save
 * response that touched the toggle so the React layer can merge it into
 * window.bbAdminData and re-evaluate section conditionals without a reload.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param array  $response_data Response data being returned to the React app.
 * @param string $feature_id    Feature ID that initiated the save.
 * @param array  $settings      Full submitted settings.
 * @param array  $saved         Keys and values saved to options by core.
 *
 * @return array Filtered response data, possibly with bbAdminDataUpdates appended.
 */
function bboss_members_push_profile_types_flag_after_save( $response_data, $feature_id, $settings, $saved ) {
	if ( ! is_array( $saved ) || ! array_key_exists( 'bp-member-type-enable-disable', $saved ) ) {
		return $response_data;
	}

	if ( ! isset( $response_data['bbAdminDataUpdates'] ) || ! is_array( $response_data['bbAdminDataUpdates'] ) ) {
		$response_data['bbAdminDataUpdates'] = array();
	}

	$response_data['bbAdminDataUpdates']['isProfileTypesEnabled'] = (
		bboss_is_active( 'xprofile' )
		&& function_exists( 'bboss_member_type_enable_disable' )
		&& bboss_member_type_enable_disable()
	);

	return $response_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_push_profile_types_flag_after_save' ) && ! function_exists( 'bb_members_push_profile_types_flag_after_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_push_profile_types_flag_after_save()}.
	 *
	 * @deprecated Use bboss_members_push_profile_types_flag_after_save() instead.
	 */
	function bb_members_push_profile_types_flag_after_save( $response_data, $feature_id, $settings, $saved ) {
		return bboss_members_push_profile_types_flag_after_save( $response_data, $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bb_admin_save_feature_settings_response', 'bb_members_push_profile_types_flag_after_save', 10, 4 );
