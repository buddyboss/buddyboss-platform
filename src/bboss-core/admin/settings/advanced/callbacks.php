<?php
/**
 * BuddyBoss Admin Settings - Advanced Sanitize Callbacks.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Sanitize the telemetry reporting value.
 *
 * Ensures only valid telemetry modes are saved.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized telemetry mode.
 */
function bboss_advanced_sanitize_telemetry_reporting( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'anonymous', 'disable' );
	// @bbwt-com-start telemetry-complete
	$allowed = array( 'complete', 'anonymous', 'disable' );
	// @bbwt-com-end telemetry-complete

	return in_array( $value, $allowed, true ) ? $value : 'disable';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_sanitize_telemetry_reporting' ) && ! function_exists( 'bb_advanced_sanitize_telemetry_reporting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_sanitize_telemetry_reporting()}.
	 *
	 * @deprecated Use bboss_advanced_sanitize_telemetry_reporting() instead.
	 */
	function bb_advanced_sanitize_telemetry_reporting( $value ) {
		return bboss_advanced_sanitize_telemetry_reporting( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize the activity load type value.
 *
 * Ensures only valid autoload types are saved.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized activity load type.
 */
function bboss_advanced_sanitize_activity_load_type( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array_keys(
		bboss_parse_args(
			apply_filters( 'bb_performance_activity_autoload', array() ),
			array(
				'infinite'  => __( 'Infinite Scroll', 'buddyboss' ),
				'load_more' => __( 'Load More', 'buddyboss' ),
			)
		)
	);

	return in_array( $value, $allowed, true ) ? $value : 'infinite';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_sanitize_activity_load_type' ) && ! function_exists( 'bb_advanced_sanitize_activity_load_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_sanitize_activity_load_type()}.
	 *
	 * @deprecated Use bboss_advanced_sanitize_activity_load_type() instead.
	 */
	function bb_advanced_sanitize_activity_load_type( $value ) {
		return bboss_advanced_sanitize_activity_load_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize the directory load type value.
 *
 * Ensures only valid directory loading types are saved.
 *
 * @since BuddyBoss 3.8.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized directory load type.
 */
function bboss_advanced_sanitize_directory_load_type( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array_keys(
		bboss_parse_args(
			/** This filter is documented in bboss-core/admin/settings/advanced/settings-general.php */
			apply_filters( 'bb_performance_directory_autoload', array() ),
			array(
				'pagination' => __( 'Pagination', 'buddyboss' ),
				'infinite'   => __( 'Infinite Scroll', 'buddyboss' ),
			)
		)
	);

	return in_array( $value, $allowed, true ) ? $value : 'pagination';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_sanitize_directory_load_type' ) && ! function_exists( 'bb_advanced_sanitize_directory_load_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_sanitize_directory_load_type()}.
	 *
	 * @deprecated Use bboss_advanced_sanitize_directory_load_type() instead.
	 */
	function bb_advanced_sanitize_directory_load_type( $value ) {
		return bboss_advanced_sanitize_directory_load_type( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Capture telemetry value before save for change detection.
 *
 * Stores the pre-save value in a static so the after-save handler
 * can compare old vs new (bp_get_option reads the already-saved value
 * in the after hook, making direct comparison impossible).
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Submitted settings (required by hook signature, unused here).
 *
 * @return void
 */
function bboss_advanced_capture_telemetry_before_save( $feature_id, $settings ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	unset( $settings );

	if ( 'advanced' !== $feature_id ) {
		return;
	}

	// Capture old value before the save loop overwrites it.
	bboss_advanced_get_pre_save_telemetry( bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_capture_telemetry_before_save' ) && ! function_exists( 'bb_advanced_capture_telemetry_before_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_capture_telemetry_before_save()}.
	 *
	 * @deprecated Use bboss_advanced_capture_telemetry_before_save() instead.
	 */
	function bb_advanced_capture_telemetry_before_save( $feature_id, $settings ) {
		return bboss_advanced_capture_telemetry_before_save( $feature_id, $settings );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_admin_settings_before_save_feature', 'bb_advanced_capture_telemetry_before_save', 10, 2 );

/**
 * Store, retrieve, or clear the pre-save telemetry value.
 *
 * Acts as a tiny request-scoped state holder used by the before/after save
 * pair so the after handler can compare old vs new without re-reading from
 * the database (which would already contain the new value at that point).
 *
 * Pass a non-null string to store. Pass the special sentinel `false` to
 * clear after consumption — this guarantees that a second save within the
 * same request never re-uses a stale value from the first save.
 * Call with no argument (or null) to retrieve.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string|false|null $set_value Value to store, false to clear, null to read.
 *
 * @return string|null The stored telemetry value or null if unset.
 */
function bboss_advanced_get_pre_save_telemetry( $set_value = null ) {
	static $old_value = null;

	if ( false === $set_value ) {
		$old_value = null;
	} elseif ( null !== $set_value ) {
		$old_value = $set_value;
	}

	return $old_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_get_pre_save_telemetry' ) && ! function_exists( 'bb_advanced_get_pre_save_telemetry' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_get_pre_save_telemetry()}.
	 *
	 * @deprecated Use bboss_advanced_get_pre_save_telemetry() instead.
	 */
	function bb_advanced_get_pre_save_telemetry( $set_value = null ) {
		return bboss_advanced_get_pre_save_telemetry( $set_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Handle telemetry mode change after save.
 *
 * Dismisses the telemetry notice on any change. On builds with "complete"
 * reporting, when the admin opts in (from "disable" to either mode) or
 * switches to "complete", it also triggers an immediate telemetry report.
 *
 * @since BuddyBoss 3.0.0
 * @since BuddyBoss 3.8.2 Also sends when switching from "disable" to "anonymous", and sends under the mode just saved.
 *
 * @param string $feature_id Feature ID.
 * @param array  $settings   Submitted settings.
 * @param array  $saved      Saved settings (sanitized).
 *
 * @return void
 */
function bboss_advanced_handle_telemetry_save( $feature_id, $settings, $saved ) {
	if ( 'advanced' !== $feature_id ) {
		return;
	}

	if ( ! isset( $saved['bb_advanced_telemetry_reporting'] ) ) {
		return;
	}

	$new_value = $saved['bb_advanced_telemetry_reporting'];
	$old_value = bboss_advanced_get_pre_save_telemetry();

	// Clear the static immediately so a follow-up save in the same request
	// does not re-use a stale value if its before-save capture is bypassed.
	bboss_advanced_get_pre_save_telemetry( false );

	// If the before-save capture did not run (e.g. direct REST save or unusual hook
	// priority), there is no reliable old value to compare against. Skip the
	// side effects — it is safer to do nothing than to fire a telemetry send
	// that may duplicate the scheduled cron report.
	if ( null === $old_value || $old_value === $new_value ) {
		return;
	}

	// Dismiss telemetry notice since the user has made an explicit choice.
	bboss_update_option( 'bb_telemetry_notice_dismissed', 1 );
	// @bbwt-com-start telemetry-complete

	// Send a report straight away when the admin opts in (from "disable" to either mode) or switches to "complete".
	if ( ( 'complete' === $new_value || 'disable' === $old_value ) && 'disable' !== $new_value && class_exists( 'BBoss_Telemetry' ) ) {
		// Clear single scheduled cron.
		if ( wp_next_scheduled( 'bb_telemetry_report_single_cron_event' ) ) {
			wp_clear_scheduled_hook( 'bb_telemetry_report_single_cron_event' );
		}

		$bb_telemetry = BBoss_Telemetry::instance();

		// The mode was read before this save, so the sender would still see the old one and skip the send.
		BBoss_Telemetry::$bb_telemetry_option = apply_filters( 'bb_advanced_telemetry_reporting_value', $new_value );

		$bb_telemetry->bb_send_telemetry_report_to_analytics();
	}
	// @bbwt-com-end telemetry-complete
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_handle_telemetry_save' ) && ! function_exists( 'bb_advanced_handle_telemetry_save' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_handle_telemetry_save()}.
	 *
	 * @deprecated Use bboss_advanced_handle_telemetry_save() instead.
	 */
	function bb_advanced_handle_telemetry_save( $feature_id, $settings, $saved ) {
		return bboss_advanced_handle_telemetry_save( $feature_id, $settings, $saved );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_admin_save_feature_settings_after', 'bb_advanced_handle_telemetry_save', 10, 3 );

/**
 * Sanitize the public content textarea values.
 *
 * Strips HTML tags and slashes, preserving newlines.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized value.
 */
function bboss_advanced_sanitize_public_content( $value ) {
	return wp_strip_all_tags( stripslashes( $value ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_advanced_sanitize_public_content' ) && ! function_exists( 'bb_advanced_sanitize_public_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_advanced_sanitize_public_content()}.
	 *
	 * @deprecated Use bboss_advanced_sanitize_public_content() instead.
	 */
	function bb_advanced_sanitize_public_content( $value ) {
		return bboss_advanced_sanitize_public_content( $value );
	}
}
// @bbwt-com-end compat-layer

