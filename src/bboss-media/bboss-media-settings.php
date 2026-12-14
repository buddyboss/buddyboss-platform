<?php
/**
 * Media Settings
 *
 * @package BuddyBoss\Media
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks if media profile media support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media profile media support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_profile_media_support_enabled( $default = 1 ) {
	return (bool) apply_filters( 'bp_is_profile_media_support_enabled', (bool) get_option( 'bp_media_profile_media_support', $default ) );
}

/**
 * Checks if media profile albums support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media profile albums support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_profile_albums_support_enabled( $default = 1 ) {
	return (bool) apply_filters( 'bp_is_profile_albums_support_enabled', (bool) get_option( 'bp_media_profile_albums_support', $default ) );
}

/**
 * Checks if media group media support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media group media support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_group_media_support_enabled( $default = 1 ) {
	return (bool) apply_filters( 'bp_is_group_media_support_enabled', (bool) get_option( 'bp_media_group_media_support', $default ) );
}

/**
 * Checks if media group album support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media group album support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_group_albums_support_enabled( $default = 1 ) {
	return (bool) apply_filters( 'bp_is_group_albums_support_enabled', (bool) get_option( 'bp_media_group_albums_support', $default ) );
}

/**
 * Checks if media messages media support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media messages media support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_messages_media_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_messages_media_support_enabled', (bool) get_option( 'bp_media_messages_media_support', $default ) );
}

/**
 * Checks if media forums media support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media forums media support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_is_forums_media_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_forums_media_support_enabled', (bool) get_option( 'bp_media_forums_media_support', $default ) );
}

/**
 * Checks if media emoji support is enabled in profiles.
 *
 * @param int $default default value.
 *
 * @return bool Is media emoji support enabled or not in profiles
 * @since BuddyBoss 1.0.0
 */
function bboss_is_profiles_emoji_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_profiles_emoji_support_enabled', (bool) get_option( 'bp_media_profiles_emoji_support', $default ) );
}

/**
 * Checks if media emoji support is enabled in groups.
 *
 * @param int $default default value.
 *
 * @return bool Is media emoji support enabled or not in groups
 * @since BuddyBoss 1.0.0
 */
function bboss_is_groups_emoji_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_groups_emoji_support_enabled', (bool) get_option( 'bp_media_groups_emoji_support', $default ) );
}

/**
 * Checks if media emoji support is enabled in messages.
 *
 * @param int $default default value.
 *
 * @return bool Is media emoji support enabled or not in messages
 * @since BuddyBoss 1.0.0
 */
function bboss_is_messages_emoji_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_messages_emoji_support_enabled', (bool) get_option( 'bp_media_messages_emoji_support', $default ) );
}

/**
 * Checks if media emoji support is enabled in forums.
 *
 * @param int $default default value.
 *
 * @return bool Is media emoji support enabled or not in forums
 * @since BuddyBoss 1.0.0
 */
function bboss_is_forums_emoji_support_enabled( $default = 0 ) {
	return (bool) apply_filters( 'bp_is_forums_emoji_support_enabled', (bool) get_option( 'bp_media_forums_emoji_support', $default ) );
}


/**
 * Checks if media gif support is enabled in profiles.
 *
 * @param $default integer
 *
 * @return bool Is media gif support enabled or not in profiles
 * @since BuddyBoss 1.0.0
 */
function bboss_is_profiles_gif_support_enabled( $default = 0 ) {
	$result = false;
	return $result;
}

/**
 * Checks if media gif support is enabled in groups.
 *
 * @param $default integer
 *
 * @return bool Is media gif support enabled or not in groups
 * @since BuddyBoss 1.0.0
 */
function bboss_is_groups_gif_support_enabled( $default = 0 ) {
	$result = false;
	return $result;
}

/**
 * Checks if media gif support is enabled in messages.
 *
 * @param $default integer
 *
 * @return bool Is media gif support enabled or not in messages
 * @since BuddyBoss 1.0.0
 */
function bboss_is_messages_gif_support_enabled( $default = 0 ) {
	$result = false;
	return $result;
}

/**
 * Checks if media gif support is enabled in forums.
 *
 * @param $default integer
 *
 * @return bool Is media gif support enabled or not in forums
 * @since BuddyBoss 1.0.0
 */
function bboss_is_forums_gif_support_enabled( $default = 0 ) {
	$result = false;
	return $result;
}

/**
 * Checks if media messages doc support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media messages doc support enabled or not
 * @since BuddyBoss 1.2.3
 */
function bboss_is_messages_document_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if media group document support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media group document support enabled or not
 * @since BuddyBoss 1.2.3
 */
function bboss_is_group_document_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if media forums document support is enabled.
 *
 * @param $default integer
 *
 * @return bool Is media forums document support enabled or not
 * @since BuddyBoss 1.2.3
 */
function bboss_is_forums_document_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if media forums document support is enabled.
 *
 * @param $default false.
 *
 * @return bool Is media forums document support enabled or not
 * @since BuddyBoss 1.2.3
 */
function bboss_is_profile_document_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}


/**
 * Checks if profile video support is enabled.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.7.0 Moved from the video component.
 *
 * @param int $default Default value.
 * @return bool Whether profile video support is enabled.
 */
function bboss_is_profile_video_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if group video support is enabled.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.7.0 Moved from the video component.
 *
 * @param int $default Default value.
 * @return bool Whether group video support is enabled.
 */
function bboss_is_group_video_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if messages video support is enabled.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.7.0 Moved from the video component.
 *
 * @param int $default Default value.
 * @return bool Whether messages video support is enabled.
 */
function bboss_is_messages_video_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if forums video support is enabled.
 *
 * @since BuddyBoss 1.7.0
 * @since BuddyBoss 3.7.0 Moved from the video component.
 *
 * @param int $default Default value.
 * @return bool Whether forums video support is enabled.
 */
function bboss_is_forums_video_support_enabled( $default = 0 ) {
	$enabled = false;
	return $enabled;
}

/**
 * Checks if extension support is enabled.
 *
 * @return array Is media extension support enabled or not
 * @since BuddyBoss 1.0.0
 */
function bboss_document_extensions_list() {

	// The default-type helper loads with the document component, so fall back to the stored option.
	$default = function_exists( 'bp_media_allowed_document_type' ) ? bp_media_allowed_document_type() : array();
	$saved   = bboss_get_option( 'bp_document_extensions_support', $default );
	$merge   = array_merge( (array) $default, (array) $saved );
	$final   = array_unique( $merge, SORT_REGULAR );

	/**
	 * Filter to alllow the document extensions list.
	 *
	 * @param array $final List of extensions.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	return apply_filters( 'bp_document_extensions_list', $final );
}

/**
 * Allowed upload file size for the media.
 *
 * @return int Allowed upload file size for the media.
 * @since BuddyBoss 1.4.8
 */
function bboss_media_allowed_upload_media_size() {

	$max_size = bboss_core_upload_max_size();
	$default  = bboss_media_format_size_units( $max_size, false, 'MB' );
	return (int) apply_filters( 'bp_media_allowed_upload_media_size', (int) get_option( 'bp_media_allowed_size', $default ) );
}

/**
 * Allowed upload file size for the document.
 *
 * @return int Allowed upload file size for the document.
 *
 * @since BuddyBoss 1.4.8
 */
function bboss_media_allowed_upload_document_size() {
	$max_size = bboss_core_upload_max_size();
	$default  = function_exists( 'bp_document_format_size_units' ) ? bp_document_format_size_units( $max_size, false, 'MB' ) : bboss_media_format_size_units( $max_size, false, 'MB' );
	return (int) apply_filters( 'bp_media_allowed_upload_document_size', (int) get_option( 'bp_document_allowed_size', $default ) );
}

/**
 * Allowed per batch for the media.
 *
 * @return int Allowed upload per batch for the media.
 * @since BuddyBoss 1.5.6
 */
function bboss_media_allowed_upload_media_per_batch() {

	$default = apply_filters( 'bp_media_upload_chunk_limit', 10 );
	return (int) apply_filters( 'bp_media_allowed_upload_media_per_batch', (int) get_option( 'bp_media_allowed_per_batch', $default ) );
}

/**
 * Allowed per batch for the document.
 *
 * @return int Allowed per batch for the document.
 * @since BuddyBoss 1.5.6
 */
function bboss_media_allowed_upload_document_per_batch() {

	/**
	 * Filter to allow document upload per batch.
	 *
	 * @param int $default Per batch.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	$default = apply_filters( 'bp_document_upload_chunk_limit', 10 );

	/**
	 * Filter to allow document upload per batch.
	 *
	 * @param int $default Per batch.
	 *
	 * @since BuddyBoss 1.7.0
	 */
	return (int) apply_filters( 'bp_media_allowed_upload_document_per_batch', (int) get_option( 'bp_document_allowed_per_batch', $default ) );
}

/**
 * Checks if extension support is enabled.
 *
 * @return array Is video extension support enabled or not
 * @since BuddyBoss 1.7.0
 */
function bboss_video_extensions_list() {
	// The default-type helper loads with the video component, so fall back to the stored option.
	$default = function_exists( 'bp_video_allowed_video_type' ) ? bp_video_allowed_video_type() : array();

	return apply_filters( 'bp_video_extensions_list', bboss_get_option( 'bp_video_extensions_support', $default ) );
}
