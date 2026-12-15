<?php
/**
 * Deprecated functions.
 *
 * @deprecated BuddyBoss 1.7.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;


/**
 * Check user have a permission to manage the album.
 *
 * @param int $album_id Album id.
 * @param int $user_id  User id.
 *
 * @return mixed|void
 * @since BuddyBoss 1.4.7
 */
function bboss_media_user_can_manage_album( $album_id = 0, $user_id = 0 ) {

	_deprecated_function( __FUNCTION__, '1.7.0', 'bboss_media_user_can_access' );

	$data = bboss_media_user_can_access( $album_id, 'album' );

	if ( isset( $data['can_edit'] ) ) {
		$data['can_manage'] = $data['can_edit'];
	}

	/**
	 * Filter to get the album access.
	 *
	 * @deprecated 1.7.0 Use {@see 'bb_media_user_can_access'} instead.
	 *
	 * @param array $data     Access data.
	 * @param int   $album_id Album id.
	 * @param int   $user_id  User id.
	 */
	return apply_filters( 'bp_media_user_can_manage_album', $data, $album_id, $user_id );
}

/**
 * Check user have a permission to manage the media.
 *
 * @param int $media_id   Media id.
 * @param int $user_id    User id.
 *
 * @return mixed|void
 * @since BuddyBoss 1.4.4
 */
function bboss_media_user_can_manage_media( $media_id = 0, $user_id = 0 ) {

	_deprecated_function( __FUNCTION__, '1.7.0', 'bboss_media_user_can_access' );

	$data = bboss_media_user_can_access( $media_id, 'photo' );

	if ( isset( $data['can_edit'] ) ) {
		$data['can_manage'] = $data['can_edit'];
	}

	/**
	 * Filter to get the media access.
	 *
	 * @deprecated 1.7.0 Use {@see 'bb_media_user_can_access'} instead.
	 *
	 * @param array $data     Access data.
	 * @param int   $media_id Media id.
	 * @param int   $user_id  User id.
	 */
	return apply_filters( 'bp_media_user_can_manage_media', $data, $media_id, $user_id );
}


