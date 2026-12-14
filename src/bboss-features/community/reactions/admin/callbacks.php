<?php
/**
 * BuddyBoss Admin Settings - Reactions Callbacks.
 *
 * Sanitize and render callback functions for Reactions feature settings.
 *
 * @package BuddyBoss\Features\Community\Reactions
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Sanitize reaction content types.
 *
 * Handles the toggle_list field type for bb_all_reactions option.
 * Accepts associative array like: { activity: 1, activity_comment: 1, blogs: 0, private_message: 0 }
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return array
 */
function bboss_reactions_sanitize_content_types( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	/**
	 * Filters the allowed reaction content type keys.
	 *
	 * Allows Pro or third-party plugins to add support for additional
	 * content types (e.g. 'blogs', 'private_message').
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $allowed_keys Allowed content type slugs.
	 */
	$allowed_keys = apply_filters( 'bb_reactions_allowed_content_types', array( 'activity', 'activity_comment' ) );
	$sanitized    = array();

	foreach ( $allowed_keys as $key ) {
		$sanitized[ $key ] = isset( $value[ $key ] ) ? absint( $value[ $key ] ) : 0;
	}

	return $sanitized;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_reactions_sanitize_content_types' ) && ! function_exists( 'bb_reactions_sanitize_content_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_reactions_sanitize_content_types()}.
	 *
	 * @deprecated Use bboss_reactions_sanitize_content_types() instead.
	 */
	function bb_reactions_sanitize_content_types( $value ) {
		return bboss_reactions_sanitize_content_types( $value );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start emotions
/**
 * Sanitize reactions button settings.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return array
 */
function bboss_reactions_sanitize_button_settings( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$sanitized = array();

	if ( isset( $value['icon'] ) ) {
		$sanitized['icon'] = sanitize_text_field( $value['icon'] );
	}

	if ( isset( $value['text'] ) ) {
		$text              = trim( stripslashes( sanitize_text_field( $value['text'] ) ) );
		$sanitized['text'] = mb_strlen( $text ) > 12 ? mb_substr( $text, 0, 12 ) : $text;
	}

	return $sanitized;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_reactions_sanitize_button_settings' ) && ! function_exists( 'bb_reactions_sanitize_button_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_reactions_sanitize_button_settings()}.
	 *
	 * @deprecated Use bboss_reactions_sanitize_button_settings() instead.
	 */
	function bb_reactions_sanitize_button_settings( $value ) {
		return bboss_reactions_sanitize_button_settings( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize reaction mode setting.
 *
 * Ensures value is one of the allowed modes ('likes' or 'emotions').
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The value to sanitize.
 *
 * @return string Sanitized mode value.
 */
function bboss_reactions_sanitize_mode( $value ) {
	$value   = sanitize_text_field( $value );
	$allowed = array( 'likes', 'emotions' );

	if ( ! in_array( $value, $allowed, true ) ) {
		return 'likes';
	}

	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_reactions_sanitize_mode' ) && ! function_exists( 'bb_reactions_sanitize_mode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_reactions_sanitize_mode()}.
	 *
	 * @deprecated Use bboss_reactions_sanitize_mode() instead.
	 */
	function bb_reactions_sanitize_mode( $value ) {
		return bboss_reactions_sanitize_mode( $value );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end emotions

/**
 * Get all of the reactions settings fields.
 *
 * @since BuddyBoss 2.5.20
 * @since BuddyBoss 3.0.0 Moved to Settings 2.0 location.
 *
 * @return array
 */
function bboss_reactions_get_settings_fields() {

	$fields = array();

	$fields['bp_reaction_settings_section'] = array(
		'bb_all_reactions'     => array(
			'title' => esc_html__( 'Enable Reactions', 'buddyboss' ),
		),
		// @bbwt-com-start emotions

		'bb_reaction_mode'     => array(
			'title'             => esc_html__( 'Reactions Mode', 'buddyboss' ),
			'sanitize_callback' => 'bboss_reactions_sanitize_mode',
		),

		'bb_reaction_emotions' => array(),

		'bb_reactions_button'  => array(
			'title' => esc_html__( 'Reactions Button', 'buddyboss' ),
		),
		// @bbwt-com-end emotions
	);

	/**
	 * Filters the reactions settings fields array.
	 *
	 * Allows third-party plugins to add, modify, or remove reactions settings fields.
	 *
	 * @since BuddyBoss 3.0.0
	 *
	 * @param array $fields Reactions settings fields array.
	 */
	return (array) apply_filters( 'bb_reactions_get_settings_fields', $fields );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_reactions_get_settings_fields' ) && ! function_exists( 'bb_reactions_get_settings_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_reactions_get_settings_fields()}.
	 *
	 * @deprecated Use bboss_reactions_get_settings_fields() instead.
	 */
	function bb_reactions_get_settings_fields() {
		return bboss_reactions_get_settings_fields();
	}
}
// @bbwt-com-end compat-layer

