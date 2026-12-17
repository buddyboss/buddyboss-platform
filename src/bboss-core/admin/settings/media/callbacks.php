<?php
/**
 * BuddyBoss Admin Settings - Media Callbacks.
 *
 * Sanitize callback functions for Media feature settings.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Get the server maximum upload size in megabytes.
 *
 * Uses bboss_media_format_size_units() when available, otherwise falls back
 * to wp_max_upload_size(). Result is always >= 1.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return int Server max upload size in MB.
 */
function bboss_media_get_server_max_upload_size() {
	if ( function_exists( 'bboss_media_format_size_units' ) ) {
		return max( 1, (int) bboss_media_format_size_units( bboss_core_upload_max_size(), false, 'MB' ) );
	}

	return max( 1, (int) ( wp_max_upload_size() / ( 1024 * 1024 ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_server_max_upload_size' ) && ! function_exists( 'bb_media_get_server_max_upload_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_server_max_upload_size()}.
	 *
	 * @deprecated Use bboss_media_get_server_max_upload_size() instead.
	 */
	function bb_media_get_server_max_upload_size() {
		return bboss_media_get_server_max_upload_size();
	}
}
// @bbwt-com-end compat-layer


/**
 * Build a human-readable description from a prefix and a list of context words.
 *
 * Joins the list with commas and "and" before the last item to produce strings
 * like "Allow members to upload photos in groups, activity posts, messages and forums".
 *
 * Used by Photos, Videos, Documents, Emoji, and GIFs panels to dynamically
 * describe where uploading is enabled based on active components.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $prefix   The opening text (e.g., "Allow members to upload photos in").
 * @param array  $contexts List of context words (e.g., array( 'groups', 'activity posts' )).
 *
 * @return string The formatted description string.
 */
function bboss_media_build_context_description( $prefix, $contexts ) {
	if ( empty( $contexts ) ) {
		return $prefix;
	}

	$last = array_pop( $contexts );

	if ( count( $contexts ) > 0 ) {
		/* translators: Conjunction used between the last two items in a list (e.g., "groups, activity posts and forums"). */
		return $prefix . ' ' . implode( ', ', $contexts ) . ' ' . __( 'and', 'buddyboss' ) . ' ' . $last;
	}

	return $prefix . ' ' . $last;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_build_context_description' ) && ! function_exists( 'bb_media_build_context_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_build_context_description()}.
	 *
	 * @deprecated Use bboss_media_build_context_description() instead.
	 */
	function bb_media_build_context_description( $prefix, $contexts ) {
		return bboss_media_build_context_description( $prefix, $contexts );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build a group context description for media upload fields.
 *
 * Checks which components are active (activity, messages, forums) and builds
 * a human-readable description like "Allow members to upload photos in groups,
 * activity posts, messages and forums".
 *
 * This is the single source of truth for the repeated group-context-building
 * logic used across Photos, Videos, Documents, Emoji, and GIFs panels.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $prefix The opening text (e.g., "Allow members to upload photos in").
 *
 * @return string The formatted group context description.
 */
function bboss_media_get_group_context_description( $prefix ) {
	$group_contexts = array( __( 'groups', 'buddyboss' ) );

	if ( bboss_is_active( 'activity' ) ) {
		$group_contexts[] = __( 'activity posts', 'buddyboss' );
	}

	if ( bboss_is_active( 'messages' ) && bboss_disable_group_messages() ) {
		$group_contexts[] = __( 'messages', 'buddyboss' );
	}

	if ( bboss_is_active( 'forums' ) ) {
		$group_contexts[] = __( 'forums', 'buddyboss' );
	}

	return bboss_media_build_context_description( $prefix, $group_contexts );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_group_context_description' ) && ! function_exists( 'bb_media_get_group_context_description' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_group_context_description()}.
	 *
	 * @deprecated Use bboss_media_get_group_context_description() instead.
	 */
	function bb_media_get_group_context_description( $prefix ) {
		return bboss_media_get_group_context_description( $prefix );
	}
}
// @bbwt-com-end compat-layer


// Master section-toggle force-disable filters (Photos / Videos / Documents /
// Emoji / GIFs) live in src/bboss-media/bboss-media-filters.php so they load on
// frontend requests too — this admin-only callbacks file is gated by
// is_admin() || wp_doing_ajax() in bboss-admin-settings-init.php and would
// otherwise leave the master toggles unenforced on the frontend.

/**
 * Sanitize upload size fields.
 *
 * Ensures the value is a positive integer that does not exceed the server's max upload size.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return int Sanitized upload size in MB.
 */
function bboss_media_sanitize_upload_size( $value ) {
	$value      = absint( $value );
	$server_max = bboss_media_get_server_max_upload_size();

	if ( $value > $server_max ) {
		$value = $server_max;
	}

	return max( 1, $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_upload_size' ) && ! function_exists( 'bb_media_sanitize_upload_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_upload_size()}.
	 *
	 * @deprecated Use bboss_media_sanitize_upload_size() instead.
	 */
	function bb_media_sanitize_upload_size( $value ) {
		return bboss_media_sanitize_upload_size( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize upload limit (per batch) fields.
 *
 * Ensures the value is a positive integer with a reasonable maximum.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return int Sanitized upload limit.
 */
function bboss_media_sanitize_upload_limit( $value ) {
	$value = absint( $value );

	return max( 1, min( $value, 100 ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_upload_limit' ) && ! function_exists( 'bb_media_sanitize_upload_limit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_upload_limit()}.
	 *
	 * @deprecated Use bboss_media_sanitize_upload_limit() instead.
	 */
	function bb_media_sanitize_upload_limit( $value ) {
		return bboss_media_sanitize_upload_limit( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the hard-coded default extension list for an extensions option.
 *
 * Centralizes the option-name-to-defaults mapping so the sanitize and
 * getter helpers below can't drift out of sync (they previously each
 * duplicated this mapping, and the getters always fell back to the
 * document list regardless of `$option_name`, silently handing the video
 * field document defaults on a site where the video option was never
 * saved).
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $option_name The DB option name (bp_video_extensions_support
 *                             or bp_document_extensions_support).
 *
 * @return array Hard-coded default extensions for the given option, or an
 *               empty array if the option is unrecognized or its source
 *               function isn't loaded yet.
 */
function bboss_media_get_default_extensions( $option_name ) {
	$defaults = array();

	if ( 'bp_video_extensions_support' === $option_name && function_exists( 'bp_video_allowed_video_type' ) ) {
		$defaults = bp_video_allowed_video_type();
		// @bbwt-com-start addons-media
	} elseif ( 'bp_document_extensions_support' === $option_name && function_exists( 'bp_media_allowed_document_type' ) ) {
		$defaults = bp_media_allowed_document_type();
		// @bbwt-com-end addons-media
	}

	/**
	 * Filters the default extension list used by the Settings 2.0 extensions fields.
	 *
	 * @since BuddyBoss 3.8.2
	 *
	 * @param array  $defaults    Default extensions keyed by extension ID.
	 * @param string $option_name The DB option name.
	 */
	return (array) apply_filters( 'bb_media_default_extensions', $defaults, $option_name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_default_extensions' ) && ! function_exists( 'bb_media_get_default_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_default_extensions()}.
	 *
	 * @deprecated Use bboss_media_get_default_extensions() instead.
	 */
	function bb_media_get_default_extensions( $option_name ) {
		return bboss_media_get_default_extensions( $option_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a stored extensions option, falling back to defaults only when unset.
 *
 * `bp_get_option( $option_name, $default )` already substitutes `$default`
 * when the option row is missing entirely, but it returns the *stored*
 * value — including an empty array — when the row exists. That distinction
 * matters here: an admin can deliberately clear every extension via the
 * React modal (see the "delete all" short-circuit in
 * bboss_media_sanitize_extensions()), which persists an empty array on
 * purpose. Naively treating "empty" the same as "missing" would silently
 * resurrect the defaults on the next page load and make that deletion
 * impossible to keep. A private sentinel default lets us tell "never
 * saved" (get back the sentinel) apart from "saved empty" (get back the
 * real empty array) with a strict comparison.
 *
 * A non-empty saved list that holds at least one entry with `is_default`
 * set gets the default types it is missing (matched on extension + MIME
 * type). A list with no `is_default` entry is returned as saved.
 *
 * @since BuddyBoss 3.8.2
 *
 * @param string $option_name The DB option name.
 * @param array  $default_extensions Hard-coded defaults to use when the option was never saved.
 *
 * @return array The stored extensions, reconciled with the defaults as described above,
 *               or the defaults outright when the option row doesn't exist yet.
 */
function bboss_media_get_saved_extensions( $option_name, $default_extensions ) {
	$unset    = "\0bb_media_extensions_unset\0";
	$existing = bboss_get_option( $option_name, $unset );

	if ( $unset === $existing || ! is_array( $existing ) ) {
		return $default_extensions;
	}

	// A deliberate "delete all" save (the short-circuit in
	// bb_media_sanitize_extensions()) always persists a genuinely empty
	// array — respect that as-is rather than backfilling it back to the
	// defaults.
	if ( empty( $existing ) ) {
		return $existing;
	}

	// Backfill only a list that already holds at least one default entry,
	// i.e. an entry saved with `is_default` set. A list with none (e.g. a
	// video list the admin reduced to custom types) is deliberate: the video
	// upload allow-list reads the saved list as-is, so adding the defaults
	// back on a toggle save would re-allow those uploads. The key is not a
	// marker: the React modal names custom entries bb_vid_0, bb_vid_1, ...
	// (bb_doc_0, ...), which reuses default keys, and a default type the
	// admin adds back by hand is saved with `is_default` 0.
	$has_default_entry = false;
	foreach ( $existing as $ext ) {
		if ( is_array( $ext ) && ! empty( $ext['is_default'] ) ) {
			$has_default_entry = true;
			break;
		}
	}

	if ( ! $has_default_entry ) {
		return $existing;
	}

	// Backfill a default entry that a *non-empty* saved list does not have
	// yet, such as a default added in a later release. Match on the
	// extension and MIME type, not on the key: older sites stored some of
	// today's defaults (e.g. .mp4, .mov) as custom entries under other keys,
	// and a key-only check would list those types twice and save the
	// duplicates on the next toggle save. The MIME type is part of the match
	// because the defaults list some extensions more than once with
	// different MIME types (e.g. .ai, .csv). Every saved entry, including one
	// toggled off, is left untouched.
	$saved_types = array();
	foreach ( $existing as $ext ) {
		if ( is_array( $ext ) && ! empty( $ext['extension'] ) ) {
			$saved_types[ bboss_media_get_extension_type_key( $ext ) ] = true;
		}
	}

	foreach ( $default_extensions as $key => $ext ) {
		if ( isset( $existing[ $key ] ) || ! is_array( $ext ) || empty( $ext['extension'] ) ) {
			continue;
		}

		if ( isset( $saved_types[ bboss_media_get_extension_type_key( $ext ) ] ) ) {
			continue;
		}

		$existing[ $key ] = $ext;
	}

	return $existing;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_saved_extensions' ) && ! function_exists( 'bb_media_get_saved_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_saved_extensions()}.
	 *
	 * @deprecated Use bboss_media_get_saved_extensions() instead.
	 */
	function bb_media_get_saved_extensions( $option_name, $default_extensions ) {
		return bboss_media_get_saved_extensions( $option_name, $default_extensions );
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the comparison key for an extension entry (extension + MIME type).
 *
 * @since BuddyBoss 3.8.2
 *
 * @param array $ext Extension entry with `extension` and `mime_type`.
 *
 * @return string Lower-cased "extension|mime_type".
 */
function bboss_media_get_extension_type_key( $ext ) {
	$extension = isset( $ext['extension'] ) ? strtolower( trim( (string) $ext['extension'] ) ) : '';
	$mime_type = isset( $ext['mime_type'] ) ? strtolower( trim( (string) $ext['mime_type'] ) ) : '';

	return $extension . '|' . $mime_type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_extension_type_key' ) && ! function_exists( 'bb_media_get_extension_type_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_extension_type_key()}.
	 *
	 * @deprecated Use bboss_media_get_extension_type_key() instead.
	 */
	function bb_media_get_extension_type_key( $ext ) {
		return bboss_media_get_extension_type_key( $ext );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize file extensions array (video/document).
 *
 * Handles two input formats from the React admin UI:
 *
 * 1. Toggle-only update: { bb_vid_0: 1, bb_vid_1: 0, ... }
 *    Merges is_active values into the existing stored extension data.
 *
 * 2. Full extension data: { bb_vid_0: { extension: '.mp4', ... }, ... }
 *    Full sanitization of each entry (used when adding new extensions).
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed  $value       The value to sanitize.
 * @param string $option_name Optional. The DB option name for toggle-only updates.
 *                            When provided, avoids key-prefix detection.
 *
 * @return array Sanitized extensions array.
 */
function bboss_media_sanitize_extensions( $value, $option_name = '' ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	// Explicit "delete all" intent: when the admin removes every extension
	// in the React modal, the save payload arrives as an empty array.
	// Without this short-circuit the toggle-only branch below sees no
	// entries to apply against `$existing`, then returns `$existing`
	// unchanged — so the deletion is silently ignored on reload and the
	// old extensions resurrect. An empty payload is unambiguous because
	// the toggle-only flow always sends every registered key with its
	// 0/1 state, never an empty map.
	//
	// @since BuddyBoss 3.0.3.
	if ( empty( $value ) ) {
		return array();
	}

	// Determine format: if the first value is scalar (int), it's a toggle-only update.
	$first_value    = reset( $value );
	$is_toggle_only = ! is_array( $first_value );

	if ( $is_toggle_only ) {
		// Use the explicit option name if provided, otherwise infer from key prefix.
		if ( empty( $option_name ) ) {
			$first_key = key( $value );
			if ( 0 === strpos( $first_key, 'bb_vid' ) ) {
				$option_name = 'bp_video_extensions_support';
			} elseif ( 0 === strpos( $first_key, 'bb_doc' ) ) {
				$option_name = 'bp_document_extensions_support';
			} else {
				return array();
			}
		}

		// Merge toggle states into existing stored data, falling back to the
		// hard-coded defaults only when the option has never been saved yet.
		// See bb_media_get_saved_extensions() — an admin-emptied option must
		// stay empty here too, or a toggle flip on a freshly-cleared list
		// would resurrect every default extension.
		//
		// @since BuddyBoss 3.8.2.
		$default_extensions = bboss_media_get_default_extensions( $option_name );
		$existing           = bboss_media_get_saved_extensions( $option_name, $default_extensions );

		foreach ( $value as $key => $is_active ) {
			// Defense in depth: a toggle-only payload's values must be
			// scalar (0/1). absint() on an array returns 1 for any
			// non-empty array, which would silently force an untouched
			// extension back to active on a malformed/mixed-shape payload
			// instead of leaving it as already stored.
			//
			// @since BuddyBoss 3.8.2.
			if ( is_array( $is_active ) ) {
				continue;
			}

			$sanitized_key = sanitize_key( $key );

			if ( isset( $existing[ $sanitized_key ] ) ) {
				$existing[ $sanitized_key ]['is_active'] = absint( $is_active );
			}
		}

		return $existing;
	}

	// Full extension data format.
	$sanitized = array();

	foreach ( $value as $key => $ext ) {
		if ( ! is_array( $ext ) ) {
			continue;
		}

		$sanitized_key = sanitize_key( $key );

		$sanitized[ $sanitized_key ] = array(
			'extension'   => isset( $ext['extension'] ) ? sanitize_text_field( $ext['extension'] ) : '',
			'mime_type'   => isset( $ext['mime_type'] ) ? sanitize_mime_type( $ext['mime_type'] ) : '',
			'description' => isset( $ext['description'] ) ? sanitize_text_field( $ext['description'] ) : '',
			'is_default'  => isset( $ext['is_default'] ) ? absint( $ext['is_default'] ) : 0,
			'is_active'   => isset( $ext['is_active'] ) ? absint( $ext['is_active'] ) : 0,
			'icon'        => isset( $ext['icon'] ) ? sanitize_text_field( $ext['icon'] ) : '',
		);
	}

	return $sanitized;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_extensions' ) && ! function_exists( 'bb_media_sanitize_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_extensions()}.
	 *
	 * @deprecated Use bboss_media_sanitize_extensions() instead.
	 */
	function bb_media_sanitize_extensions( $value, $option_name = '' ) {
		return bboss_media_sanitize_extensions( $value, $option_name );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Sanitize video extension data.
 *
 * Wrapper around bb_media_sanitize_extensions that passes the video option name
 * explicitly, avoiding fragile key-prefix detection.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return array Sanitized extensions array.
 */
function bboss_media_sanitize_video_extensions( $value ) {
	return bboss_media_sanitize_extensions( $value, 'bp_video_extensions_support' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_video_extensions' ) && ! function_exists( 'bb_media_sanitize_video_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_video_extensions()}.
	 *
	 * @deprecated Use bboss_media_sanitize_video_extensions() instead.
	 */
	function bb_media_sanitize_video_extensions( $value ) {
		return bboss_media_sanitize_video_extensions( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize document extension data.
 *
 * Wrapper around bb_media_sanitize_extensions that passes the document option name
 * explicitly, avoiding fragile key-prefix detection.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return array Sanitized extensions array.
 */
function bboss_media_sanitize_document_extensions( $value ) {
	return bboss_media_sanitize_extensions( $value, 'bp_document_extensions_support' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_document_extensions' ) && ! function_exists( 'bb_media_sanitize_document_extensions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_document_extensions()}.
	 *
	 * @deprecated Use bboss_media_sanitize_document_extensions() instead.
	 */
	function bb_media_sanitize_document_extensions( $value ) {
		return bboss_media_sanitize_document_extensions( $value );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

/**
 * Sanitize symbolic links support toggle.
 *
 * Forces the value to 0 if symlinks are disabled on the server or media is offloaded.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return int 0 or 1.
 */
function bboss_media_sanitize_symlink_support( $value ) {
	$value = absint( $value );

	// Force off if server has symlink function disabled.
	if ( function_exists( 'bboss_check_server_disabled_symlink' ) && bboss_check_server_disabled_symlink() ) {
		return 0;
	}

	// Force off if media is offloaded.
	if ( (bool) apply_filters( 'bb_media_offload_delivered', false ) ) {
		return 0;
	}

	return $value ? 1 : 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_symlink_support' ) && ! function_exists( 'bb_media_sanitize_symlink_support' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_symlink_support()}.
	 *
	 * @deprecated Use bboss_media_sanitize_symlink_support() instead.
	 */
	function bb_media_sanitize_symlink_support( $value ) {
		return bboss_media_sanitize_symlink_support( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX handler for Symbolic Links status check.
 *
 * Returns the current symlink status as a notice (success/warning)
 * by re-evaluating server state and the current option value.
 * Called on mount and whenever the Symbolic Links toggle changes.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_media_ajax_check_symlink_status() {
	// Capability check first (cheaper than nonce verification).
	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Permission denied.', 'buddyboss' ) ),
			403
		);
	}

	// Verify nonce.
	if ( ! check_ajax_referer( 'bb_admin_settings', 'nonce', false ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Security check failed.', 'buddyboss' ) ),
			403
		);
	}

	$is_offloaded        = (bool) apply_filters( 'bb_media_offload_delivered', false );
	$is_symlink_disabled = function_exists( 'bboss_check_server_disabled_symlink' ) && bboss_check_server_disabled_symlink();

	// Use the watch_value from the client if provided (reflects the current toggle
	// state which may not be saved to the DB yet due to auto-save debounce).
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above.
	if ( isset( $_POST['watch_field'] ) && 'bp_media_symlink_support' === sanitize_text_field( wp_unslash( $_POST['watch_field'] ) ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce already verified above.
		$is_symlinks_enabled = ! empty( sanitize_text_field( wp_unslash( $_POST['watch_value'] ) ) );
	} else {
		$is_symlinks_enabled = function_exists( 'bboss_enable_symlinks' ) && bboss_enable_symlinks();
	}

	$symlink_type        = bboss_get_option( 'bb_media_symlink_type' );
	$display_support_err = (bool) bboss_get_option( 'bb_display_support_error' );

	if ( $is_offloaded ) {
		$delivery_provider = apply_filters( 'bb_media_offload_delivery_provider', __( 'Other', 'buddyboss' ) );
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => sprintf(
					/* translators: %s: Offload delivery provider name. */
					__( 'Symbolic links are disabled due to media being offloaded to %s', 'buddyboss' ),
					$delivery_provider
				),
			)
		);
	} elseif ( $is_symlink_disabled ) {
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => __( 'Symbolic function disabled on your server. Please contact your hosting provider.', 'buddyboss' ),
			)
		);
	} elseif ( $is_symlinks_enabled && empty( $symlink_type ) ) {
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => __( 'Symbolic links don\'t seem to work on your server. Please contact BuddyBoss for support.', 'buddyboss' ),
			)
		);
	} elseif ( $display_support_err ) {
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => __( 'Symbolic links don\'t seem to work on your server. Please contact BuddyBoss for support.', 'buddyboss' ),
			)
		);
	} elseif ( ! $is_symlinks_enabled ) {
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => __( 'Symbolic links are disabled', 'buddyboss' ),
			)
		);
	} else {
		wp_send_json_success(
			array(
				'status'  => 'success',
				'message' => __( 'Symbolic links are activated', 'buddyboss' ),
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ajax_check_symlink_status' ) && ! function_exists( 'bb_media_ajax_check_symlink_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ajax_check_symlink_status()}.
	 *
	 * @deprecated Use bboss_media_ajax_check_symlink_status() instead.
	 */
	function bb_media_ajax_check_symlink_status() {
		return bboss_media_ajax_check_symlink_status();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_media_check_symlink_status' ), 'bb_media_ajax_check_symlink_status' );

// @bbwt-com-start addons-media
/**
 * AJAX handler for FFmpeg status check.
 *
 * Checks whether the FFmpeg PHP library is installed and whether
 * the FFmpeg binary is accessible on the server. Returns a warning
 * notice if FFmpeg is missing or misconfigured.
 *
 * @since BuddyBoss 3.0.0
 * @since BuddyBoss 3.8.3 Asks to update BuddyBoss Add-ons when the active build does not bundle the FFmpeg library.
 */
function bboss_media_ajax_check_ffmpeg_status() {
	// Capability check first (cheaper than nonce verification).
	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Permission denied.', 'buddyboss' ) ),
			403
		);
	}

	// Verify nonce.
	if ( ! check_ajax_referer( 'bb_admin_settings', 'nonce', false ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Security check failed.', 'buddyboss' ) ),
			403
		);
	}

	// The FFmpeg PHP library ships with BuddyBoss Add-ons (Video), not with Platform. An
	// active Add-ons build without bb_addons_library_class() is older than the first one
	// that bundles it: the fix is an Add-ons update, not the web host.
	if ( defined( 'BB_ADDONS_PLUGIN_VERSION' ) && ! function_exists( 'bb_addons_library_class' ) ) {
		wp_send_json_success(
			array(
				'status'  => 'info',
				'message' => esc_html(
					sprintf(
						/* translators: %s: BuddyBoss Add-ons version, e.g. 1.3.7. */
						__( 'Update BuddyBoss Add-ons to version %s or later to generate thumbnails from video files with FFmpeg.', 'buddyboss' ),
						bboss_get_addons_update_target_version()
					)
				),
			)
		);
		return;
	}

	$has_ffmpeg_class = function_exists( 'bb_addons_library_class' ) && '' !== bb_addons_library_class( 'FFMpeg\FFMpeg' );

	if ( ! $has_ffmpeg_class ) {
		// FFmpeg library not installed at all.
		wp_send_json_success(
			array(
				'status'  => 'info',
				'message' => sprintf(
					/* translators: %s: FFmpeg link */
					_x(
						'Your server needs %s installed to automatically generate multiple thumbnails from video files (optional). Ask your web host.',
						'extension notification',
						'buddyboss'
					),
					'<code><a href="https://ffmpeg.org/" target="_blank" rel="noopener noreferrer">FFmpeg</a></code>'
				),
			)
		);
		return;
	}

	// FFmpeg class exists — check if the binary is accessible.
	if ( function_exists( 'bb_video_check_is_ffmpeg_binary' ) ) {
		$ffmpeg = bb_video_check_is_ffmpeg_binary();
		if ( ! empty( $ffmpeg->error ) && ! empty( trim( $ffmpeg->error ) ) ) {
			wp_send_json_success(
				array(
					'status'  => 'info',
					'message' => sprintf(
						/* translators: 1: FFmpeg link, 2: wp-config.php, 3: FFMPEG constant, 4: FFPROBE constant */
						_x(
							'Your server needs %1$s installed to automatically create thumbnails after uploading videos (optional). Ask your web host.<br /><br />If FFmpeg is already installed on your server and you still see the above warning, this means BuddyBoss Platform is unable to auto-detect the binary file path for FFmpeg. You will need to add the below FFmpeg absolute path constants into your %2$s file, replacing PATH_OF_BINARY_FILE with the actual file path to the FFmpeg binary file. Ask your web host to provide the absolute path for the FFmpeg binary file.<br /><br />%3$s<br />%4$s',
							'extension notification',
							'buddyboss'
						),
						'<code><a href="https://ffmpeg.org/" target="_blank" rel="noopener noreferrer">FFmpeg</a></code>',
						'<code>wp-config.php</code>',
						'<code>define( "BB_FFMPEG_BINARY_PATH", "PATH_OF_BINARY_FILE" );</code>',
						'<code>define( "BB_FFPROBE_BINARY_PATH", "PATH_OF_BINARY_FILE" );</code>'
					),
				)
			);
			return;
		}
	}

	// FFmpeg is installed and binary is accessible — no notice needed.
	wp_send_json_success(
		array(
			'status'  => 'success',
			'message' => '',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ajax_check_ffmpeg_status' ) && ! function_exists( 'bb_media_ajax_check_ffmpeg_status' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ajax_check_ffmpeg_status()}.
	 *
	 * @deprecated Use bboss_media_ajax_check_ffmpeg_status() instead.
	 */
	function bb_media_ajax_check_ffmpeg_status() {
		return bboss_media_ajax_check_ffmpeg_status();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_media_check_ffmpeg_status' ), 'bb_media_ajax_check_ffmpeg_status' );
// @bbwt-com-end addons-media

/**
 * AJAX handler for Direct Access status check.
 *
 * Creates test file uploads in video, media, and document directories,
 * then checks via HTTP if those files are directly accessible.
 * Reports whether direct access is blocked or not.
 *
 * Replicates the legacy `bb_media_settings_callback_symlink_direct_access()` behavior
 * as an on-demand AJAX call instead of running on every settings page load.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_media_ajax_check_direct_access() {
	// Capability check first (cheaper than nonce verification).
	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Permission denied.', 'buddyboss' ) ),
			403
		);
	}

	// Verify nonce.
	if ( ! check_ajax_referer( 'bb_admin_settings', 'nonce', false ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Security check failed.', 'buddyboss' ) ),
			403
		);
	}

	$bypass_check = (bool) apply_filters( 'bb_media_check_default_access', false );

	if ( $bypass_check ) {
		$delivery_provider = apply_filters( 'bb_media_offload_delivery_provider', __( 'Other', 'buddyboss' ) );

		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => sprintf(
					/* translators: %s: Offload delivery provider name. */
					__( 'Direct access to your media files and folders is disabled due to media being offloaded to %s', 'buddyboss' ),
					$delivery_provider
				),
			)
		);
		return;
	}

	$get_sample_local_urls  = array();
	// @bbwt-com-start addons-media
	$video_attachment_id    = 0;
	// @bbwt-com-end addons-media
	$media_attachment_id    = 0;
	// @bbwt-com-start addons-media
	$document_attachment_id = 0;

	// Upload test files to video directory.
	if ( function_exists( 'bp_video_upload_dir_script' ) ) {
		add_filter( 'upload_dir', 'bp_video_upload_dir_script' );
		$upload_result       = bboss_media_create_test_upload();
		$video_attachment_id = $upload_result['attachment_id'];
		if ( ! empty( $upload_result['url'] ) ) {
			$get_sample_local_urls['bb_videos'] = $upload_result['url'];
		}
		remove_filter( 'upload_dir', 'bp_video_upload_dir_script' );
	}
	// @bbwt-com-end addons-media

	// Upload test files to media directory.
	if ( function_exists( 'bboss_media_upload_dir_script' ) ) {
		add_filter( 'upload_dir', 'bp_media_upload_dir_script' );
		$upload_result       = bboss_media_create_test_upload();
		$media_attachment_id = $upload_result['attachment_id'];
		if ( ! empty( $upload_result['url'] ) ) {
			$get_sample_local_urls['bb_medias'] = $upload_result['url'];
		}
		remove_filter( 'upload_dir', 'bp_media_upload_dir_script' );
	}

	// @bbwt-com-start addons-media
	// Upload test files to document directory.
	if ( function_exists( 'bp_document_upload_dir_script' ) ) {
		add_filter( 'upload_dir', 'bp_document_upload_dir_script' );
		$upload_result          = bboss_media_create_test_upload();
		$document_attachment_id = $upload_result['attachment_id'];
		if ( ! empty( $upload_result['url'] ) ) {
			$get_sample_local_urls['bb_documents'] = $upload_result['url'];
		}
		remove_filter( 'upload_dir', 'bp_document_upload_dir_script' );
	}
	// @bbwt-com-end addons-media

	// Check each uploaded file for direct HTTP access.
	$accessible_directories = array();
	foreach ( $get_sample_local_urls as $dir_id => $url ) {
		$fetch = wp_remote_get( $url, array( 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );
		if ( ! is_wp_error( $fetch ) && isset( $fetch['response']['code'] ) && 200 === $fetch['response']['code'] ) {
			$accessible_directories[] = $dir_id;
		}
	}

	// @bbwt-com-start addons-media
	// Clean up test attachments.
	if ( 0 !== $video_attachment_id && ! is_wp_error( $video_attachment_id ) ) {
		wp_delete_attachment( $video_attachment_id, true );
	}
	// @bbwt-com-end addons-media
	if ( 0 !== $media_attachment_id && ! is_wp_error( $media_attachment_id ) ) {
		wp_delete_attachment( $media_attachment_id, true );
	}
	// @bbwt-com-start addons-media
	if ( 0 !== $document_attachment_id && ! is_wp_error( $document_attachment_id ) ) {
		wp_delete_attachment( $document_attachment_id, true );
	}
	// @bbwt-com-end addons-media

	if ( ! empty( $accessible_directories ) ) {
		wp_send_json_success(
			array(
				'status'  => 'warning',
				'message' => __( 'Direct access to your media files and folders is not blocked', 'buddyboss' ),
			)
		);
		return;
	}

	wp_send_json_success(
		array(
			'status'  => 'success',
			'message' => __( 'Direct access to your media files and folders is blocked', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ajax_check_direct_access' ) && ! function_exists( 'bb_media_ajax_check_direct_access' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ajax_check_direct_access()}.
	 *
	 * @deprecated Use bboss_media_ajax_check_direct_access() instead.
	 */
	function bb_media_ajax_check_direct_access() {
		return bboss_media_ajax_check_direct_access();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_media_check_direct_access' ), 'bb_media_ajax_check_direct_access' );

/**
 * Create a test upload attachment for direct access checks.
 *
 * Uses the BuddyBoss core fallback image as a test file.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return array { attachment_id: int, url: string }
 */
function bboss_media_create_test_upload() {
	$result = array(
		'attachment_id' => 0,
		'url'           => '',
	);

	$file     = bboss()->plugin_dir . 'bboss-core/images/suspended-mystery-man.jpg';
	$filename = basename( $file );

	if ( ! file_exists( $file ) ) {
		return $result;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local file.
	$upload_file = wp_upload_bits( $filename, null, file_get_contents( $file ) );

	if ( ! empty( $upload_file['error'] ) ) {
		return $result;
	}

	$wp_filetype   = wp_check_filetype( $filename, null );
	$attachment    = array(
		'post_mime_type' => $wp_filetype['type'],
		'post_title'     => preg_replace( '/\.[^.]+$/', '', $filename ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	);
	$attachment_id = wp_insert_attachment( $attachment, $upload_file['file'] );

	if ( is_wp_error( $attachment_id ) ) {
		// Clean up the uploaded file if attachment insert failed.
		wp_delete_file( $upload_file['file'] );
		return $result;
	}

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$attachment_data = wp_generate_attachment_metadata( $attachment_id, $upload_file['file'] );
	wp_update_attachment_metadata( $attachment_id, $attachment_data );
	$result['attachment_id'] = $attachment_id;
	$result['url']           = $upload_file['url'];

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_create_test_upload' ) && ! function_exists( 'bb_media_create_test_upload' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_create_test_upload()}.
	 *
	 * @deprecated Use bboss_media_create_test_upload() instead.
	 */
	function bb_media_create_test_upload() {
		return bboss_media_create_test_upload();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get extension toggle options from a stored option.
 *
 * Reads extension data from the database and formats each entry as a
 * toggle list option with label, value, and is_default flag.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $option_name The option name storing extension data.
 * @param bool   $include_default Whether to include the is_default flag.
 *
 * @return array Toggle list options.
 */
function bboss_media_get_extension_options( $option_name, $include_default = false ) {
	$default_extensions = bboss_media_get_default_extensions( $option_name );
	$extensions         = bboss_media_get_saved_extensions( $option_name, $default_extensions );

	$options = array();

	foreach ( $extensions as $key => $ext ) {
		if ( ! is_array( $ext ) || empty( $ext['extension'] ) ) {
			continue;
		}
		$option = array(
			'label' => ! empty( $ext['description'] ) ? $ext['extension'] . ' (' . $ext['description'] . ')' : $ext['extension'],
			'value' => $key,
		);

		if ( $include_default ) {
			$option['is_default'] = ! empty( $ext['is_default'] ) ? 1 : 0;
		}

		$options[] = $option;
	}

	return $options;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_extension_options' ) && ! function_exists( 'bb_media_get_extension_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_extension_options()}.
	 *
	 * @deprecated Use bboss_media_get_extension_options() instead.
	 */
	function bb_media_get_extension_options( $option_name, $include_default = false ) {
		return bboss_media_get_extension_options( $option_name, $include_default );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get full extension data from a stored option.
 *
 * Returns the raw extension array so the React UI can display extension
 * details and support adding/removing custom extensions.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $option_name The option name storing extension data.
 *
 * @return array Full extension data keyed by extension ID.
 */
function bboss_media_get_extension_data( $option_name ) {
	$default_extensions = bboss_media_get_default_extensions( $option_name );
	$extensions         = bboss_media_get_saved_extensions( $option_name, $default_extensions );

	$data = array();

	foreach ( $extensions as $key => $ext ) {
		if ( ! is_array( $ext ) || empty( $ext['extension'] ) ) {
			continue;
		}
		$data[ $key ] = array(
			'extension'   => $ext['extension'] ?? '',
			'mime_type'   => $ext['mime_type'] ?? '',
			'description' => $ext['description'] ?? '',
			'is_default'  => ! empty( $ext['is_default'] ) ? 1 : 0,
			'is_active'   => ! empty( $ext['is_active'] ) ? 1 : 0,
			'icon'        => $ext['icon'] ?? '',
		);
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_extension_data' ) && ! function_exists( 'bb_media_get_extension_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_extension_data()}.
	 *
	 * @deprecated Use bboss_media_get_extension_data() instead.
	 */
	function bb_media_get_extension_data( $option_name ) {
		return bboss_media_get_extension_data( $option_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Format a document icon class for display.
 *
 * Applies the bb_document_icon_class filter and adds the appropriate
 * icon font prefix (ReadyLaunch or legacy).
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $icon_value The raw icon identifier (e.g., 'bb-icon-file-pdf').
 *
 * @return string Formatted icon class string.
 */
function bboss_media_format_icon_class( $icon_value ) {
	$render_icon = apply_filters( 'bb_document_icon_class', $icon_value );

	return ( false !== strpos( $render_icon, 'bb-icons-rl' ) )
		? 'bb-icons-rl ' . $render_icon
		: 'bb-icon-l ' . $render_icon;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_format_icon_class' ) && ! function_exists( 'bb_media_format_icon_class' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_format_icon_class()}.
	 *
	 * @deprecated Use bboss_media_format_icon_class() instead.
	 */
	function bb_media_format_icon_class( $icon_value ) {
		return bboss_media_format_icon_class( $icon_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize access control field data.
 *
 * Access control values are nested arrays of role/type/value mappings.
 * Each entry is sanitized to ensure only safe strings and integers are stored.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The access control data to sanitize.
 *
 * @return array Sanitized access control array.
 */
function bboss_media_sanitize_access_control( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	return map_deep( $value, 'sanitize_text_field' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_sanitize_access_control' ) && ! function_exists( 'bb_media_sanitize_access_control' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_sanitize_access_control()}.
	 *
	 * @deprecated Use bboss_media_sanitize_access_control() instead.
	 */
	function bb_media_sanitize_access_control( $value ) {
		return bboss_media_sanitize_access_control( $value );
	}
}
// @bbwt-com-end compat-layer

