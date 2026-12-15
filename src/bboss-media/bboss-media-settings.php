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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profile_media_support_enabled' ) && ! function_exists( 'bp_is_profile_media_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profile_media_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profile_media_support_enabled() instead.
	 */
	function bp_is_profile_media_support_enabled( $default = 1 ) {
		return bboss_is_profile_media_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profile_albums_support_enabled' ) && ! function_exists( 'bp_is_profile_albums_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profile_albums_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profile_albums_support_enabled() instead.
	 */
	function bp_is_profile_albums_support_enabled( $default = 1 ) {
		return bboss_is_profile_albums_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_media_support_enabled' ) && ! function_exists( 'bp_is_group_media_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_media_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_group_media_support_enabled() instead.
	 */
	function bp_is_group_media_support_enabled( $default = 1 ) {
		return bboss_is_group_media_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_albums_support_enabled' ) && ! function_exists( 'bp_is_group_albums_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_albums_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_group_albums_support_enabled() instead.
	 */
	function bp_is_group_albums_support_enabled( $default = 1 ) {
		return bboss_is_group_albums_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_media_support_enabled' ) && ! function_exists( 'bp_is_messages_media_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_media_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_messages_media_support_enabled() instead.
	 */
	function bp_is_messages_media_support_enabled( $default = 0 ) {
		return bboss_is_messages_media_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_media_support_enabled' ) && ! function_exists( 'bp_is_forums_media_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_media_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_forums_media_support_enabled() instead.
	 */
	function bp_is_forums_media_support_enabled( $default = 0 ) {
		return bboss_is_forums_media_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profiles_emoji_support_enabled' ) && ! function_exists( 'bp_is_profiles_emoji_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profiles_emoji_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profiles_emoji_support_enabled() instead.
	 */
	function bp_is_profiles_emoji_support_enabled( $default = 0 ) {
		return bboss_is_profiles_emoji_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_groups_emoji_support_enabled' ) && ! function_exists( 'bp_is_groups_emoji_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_groups_emoji_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_groups_emoji_support_enabled() instead.
	 */
	function bp_is_groups_emoji_support_enabled( $default = 0 ) {
		return bboss_is_groups_emoji_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_emoji_support_enabled' ) && ! function_exists( 'bp_is_messages_emoji_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_emoji_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_messages_emoji_support_enabled() instead.
	 */
	function bp_is_messages_emoji_support_enabled( $default = 0 ) {
		return bboss_is_messages_emoji_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_emoji_support_enabled' ) && ! function_exists( 'bp_is_forums_emoji_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_emoji_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_forums_emoji_support_enabled() instead.
	 */
	function bp_is_forums_emoji_support_enabled( $default = 0 ) {
		return bboss_is_forums_emoji_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
/**
 * Whether a GIPHY integration provider is available to power the GIF feature.
 *
 * The provider is the code that saves, renders and deletes GIF attachments
 * (`bp_media_activity_embed_gif()` and friends). It ships in the BuddyBoss
 * Add-ons plugin (older Platform builds had it in the media component), with
 * the same function names. When neither is
 * loaded, every `bp_is_*_gif_support_enabled()` gate returns false (via
 * {@see bboss_media_gifs_force_disable()}), so GIF UI never renders against a
 * missing backend.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return bool True when a GIF provider (Platform-bundled or addon) is loaded.
 */
function bboss_giphy_provider_available() {
	$available = function_exists( 'bp_media_activity_embed_gif' );

	/**
	 * Filters whether a GIPHY integration provider is available.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param bool $available True when the GIF save/render/delete functions are loaded.
	 */
	return (bool) apply_filters( 'bb_giphy_module_active', $available );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_giphy_provider_available' ) && ! function_exists( 'bb_giphy_provider_available' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_giphy_provider_available()}.
	 *
	 * @deprecated Use bboss_giphy_provider_available() instead.
	 */
	function bb_giphy_provider_available() {
		return bboss_giphy_provider_available();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return GIFs API Key
 *
 * @param string $default Optional. Fallback value if not found in the database.
 *                      Default: true.
 *
 * @return GIF Api Key if, empty string.
 * @since BuddyBoss 1.0.0
 */
function bboss_media_get_gif_api_key( $default = '' ) {

	/**
	 * Filters whether GIF key.
	 *
	 * @param GIF Api Key if, empty sting.
	 *
	 * @since BuddyBoss 1.0.0
	 */
	return apply_filters( 'bp_media_get_gif_api_key', bboss_get_option( 'bp_media_gif_api_key', $default ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_gif_api_key' ) && ! function_exists( 'bp_media_get_gif_api_key' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_gif_api_key()}.
	 *
	 * @deprecated Use bboss_media_get_gif_api_key() instead.
	 */
	function bp_media_get_gif_api_key( $default = '' ) {
		return bboss_media_get_gif_api_key( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start addons-media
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
	// @bbwt-com-start addons-media
	if ( function_exists( 'bb_check_valid_giphy_api_key' ) && bb_check_valid_giphy_api_key() ) {
		$result = (bool) get_option( 'bp_media_profiles_gif_support', $default );
	}
	$result = (bool) apply_filters( 'bp_is_profiles_gif_support_enabled', $result );
	// @bbwt-com-end addons-media
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profiles_gif_support_enabled' ) && ! function_exists( 'bp_is_profiles_gif_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profiles_gif_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profiles_gif_support_enabled() instead.
	 */
	function bp_is_profiles_gif_support_enabled( $default = 0 ) {
		return bboss_is_profiles_gif_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	if ( function_exists( 'bb_check_valid_giphy_api_key' ) && bb_check_valid_giphy_api_key() ) {
		$result = (bool) get_option( 'bp_media_groups_gif_support', $default );
	}
	$result = (bool) apply_filters( 'bp_is_groups_gif_support_enabled', $result );
	// @bbwt-com-end addons-media
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_groups_gif_support_enabled' ) && ! function_exists( 'bp_is_groups_gif_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_groups_gif_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_groups_gif_support_enabled() instead.
	 */
	function bp_is_groups_gif_support_enabled( $default = 0 ) {
		return bboss_is_groups_gif_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	if ( function_exists( 'bb_check_valid_giphy_api_key' ) && bb_check_valid_giphy_api_key() ) {
		$result = (bool) get_option( 'bp_media_messages_gif_support', $default );
	}
	$result = (bool) apply_filters( 'bp_is_messages_gif_support_enabled', $result );
	// @bbwt-com-end addons-media
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_gif_support_enabled' ) && ! function_exists( 'bp_is_messages_gif_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_gif_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_messages_gif_support_enabled() instead.
	 */
	function bp_is_messages_gif_support_enabled( $default = 0 ) {
		return bboss_is_messages_gif_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	if ( function_exists( 'bb_check_valid_giphy_api_key' ) && bb_check_valid_giphy_api_key() ) {
		$result = (bool) get_option( 'bp_media_forums_gif_support', $default );
	}
	$result = (bool) apply_filters( 'bp_is_forums_gif_support_enabled', $result );
	// @bbwt-com-end addons-media
	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_gif_support_enabled' ) && ! function_exists( 'bp_is_forums_gif_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_gif_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_forums_gif_support_enabled() instead.
	 */
	function bp_is_forums_gif_support_enabled( $default = 0 ) {
		return bboss_is_forums_gif_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_messages_document_support_enabled', (bool) get_option( 'bp_media_messages_document_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_document_support_enabled' ) && ! function_exists( 'bp_is_messages_document_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_document_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_messages_document_support_enabled() instead.
	 */
	function bp_is_messages_document_support_enabled( $default = 0 ) {
		return bboss_is_messages_document_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_group_document_support_enabled', (bool) get_option( 'bp_media_group_document_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_document_support_enabled' ) && ! function_exists( 'bp_is_group_document_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_document_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_group_document_support_enabled() instead.
	 */
	function bp_is_group_document_support_enabled( $default = 0 ) {
		return bboss_is_group_document_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_forums_document_support_enabled', (bool) get_option( 'bp_media_forums_document_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_document_support_enabled' ) && ! function_exists( 'bp_is_forums_document_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_document_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_forums_document_support_enabled() instead.
	 */
	function bp_is_forums_document_support_enabled( $default = 0 ) {
		return bboss_is_forums_document_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_profile_document_support_enabled', (bool) get_option( 'bp_media_profile_document_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profile_document_support_enabled' ) && ! function_exists( 'bp_is_profile_document_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profile_document_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profile_document_support_enabled() instead.
	 */
	function bp_is_profile_document_support_enabled( $default = 0 ) {
		return bboss_is_profile_document_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

// @bbwt-com-start addons-media
/*
 * Video support helpers.
 *
 * These mirror the document twins above and live in the Platform (not the video
 * component) on purpose: the video component was extracted to the buddyboss-addons
 * plugin, but Platform code (REST endpoints, group settings, templates) calls these
 * helpers directly and unconditionally. Keeping them here means those callers resolve
 * whether or not the addon is present. When the video component is inactive,
 * bb_media_videos_force_disable() (bboss-media-filters.php) forces all four to false via
 * their filters — so an unlicensed/absent addon degrades cleanly instead of fataling.
 * Option names are the frozen video contract (bp_video_*_video_support).
 *
 * @since BuddyBoss 3.7.0
 */
// @bbwt-com-end addons-media

// @bbwt-com-start addons-media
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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_profile_video_support_enabled', (bool) get_option( 'bp_video_profile_video_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_profile_video_support_enabled' ) && ! function_exists( 'bp_is_profile_video_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_profile_video_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_profile_video_support_enabled() instead.
	 */
	function bp_is_profile_video_support_enabled( $default = 0 ) {
		return bboss_is_profile_video_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_group_video_support_enabled', (bool) get_option( 'bp_video_group_video_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_group_video_support_enabled' ) && ! function_exists( 'bp_is_group_video_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_group_video_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_group_video_support_enabled() instead.
	 */
	function bp_is_group_video_support_enabled( $default = 0 ) {
		return bboss_is_group_video_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_messages_video_support_enabled', (bool) get_option( 'bp_video_messages_video_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_messages_video_support_enabled' ) && ! function_exists( 'bp_is_messages_video_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_messages_video_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_messages_video_support_enabled() instead.
	 */
	function bp_is_messages_video_support_enabled( $default = 0 ) {
		return bboss_is_messages_video_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
	// @bbwt-com-start addons-media
	$enabled = (bool) apply_filters( 'bp_is_forums_video_support_enabled', (bool) get_option( 'bp_video_forums_video_support', $default ) );
	// @bbwt-com-end addons-media
	return $enabled;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_is_forums_video_support_enabled' ) && ! function_exists( 'bp_is_forums_video_support_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_is_forums_video_support_enabled()}.
	 *
	 * @deprecated Use bboss_is_forums_video_support_enabled() instead.
	 */
	function bp_is_forums_video_support_enabled( $default = 0 ) {
		return bboss_is_forums_video_support_enabled( $default );
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_document_extensions_list' ) && ! function_exists( 'bp_document_extensions_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_document_extensions_list()}.
	 *
	 * @deprecated Use bboss_document_extensions_list() instead.
	 */
	function bp_document_extensions_list() {
		return bboss_document_extensions_list();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_allowed_upload_media_size' ) && ! function_exists( 'bp_media_allowed_upload_media_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_allowed_upload_media_size()}.
	 *
	 * @deprecated Use bboss_media_allowed_upload_media_size() instead.
	 */
	function bp_media_allowed_upload_media_size() {
		return bboss_media_allowed_upload_media_size();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_allowed_upload_document_size' ) && ! function_exists( 'bp_media_allowed_upload_document_size' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_allowed_upload_document_size()}.
	 *
	 * @deprecated Use bboss_media_allowed_upload_document_size() instead.
	 */
	function bp_media_allowed_upload_document_size() {
		return bboss_media_allowed_upload_document_size();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media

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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_allowed_upload_media_per_batch' ) && ! function_exists( 'bp_media_allowed_upload_media_per_batch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_allowed_upload_media_per_batch()}.
	 *
	 * @deprecated Use bboss_media_allowed_upload_media_per_batch() instead.
	 */
	function bp_media_allowed_upload_media_per_batch() {
		return bboss_media_allowed_upload_media_per_batch();
	}
}
// @bbwt-com-end compat-layer


// @bbwt-com-start addons-media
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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_allowed_upload_document_per_batch' ) && ! function_exists( 'bp_media_allowed_upload_document_per_batch' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_allowed_upload_document_per_batch()}.
	 *
	 * @deprecated Use bboss_media_allowed_upload_document_per_batch() instead.
	 */
	function bp_media_allowed_upload_document_per_batch() {
		return bboss_media_allowed_upload_document_per_batch();
	}
}
// @bbwt-com-end compat-layer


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
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_video_extensions_list' ) && ! function_exists( 'bp_video_extensions_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_video_extensions_list()}.
	 *
	 * @deprecated Use bboss_video_extensions_list() instead.
	 */
	function bp_video_extensions_list() {
		return bboss_video_extensions_list();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end addons-media
