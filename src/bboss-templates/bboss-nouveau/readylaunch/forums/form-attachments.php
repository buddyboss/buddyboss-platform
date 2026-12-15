<?php
/**
 * New/Edit Forum Form Attachments Template
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

$group_id = apply_filters( 'bb_forum_attachment_group_id', 0 );
$forum_id = apply_filters( 'bb_forum_attachment_forum_id', 0 );
$topic_id = apply_filters( 'bb_forum_attachment_topic_id', 0 );

if ( bboss_is_active( 'groups' ) && bboss_is_group_single() ) {
	$group_id = bboss_get_current_group_id();
}
if ( bboss_bbp_is_single_forum() ) {
	$forum_id = bboss_bbp_get_forum_id();
} elseif ( bboss_bbp_is_single_topic() ) {
	$forum_id = bboss_bbp_get_topic_forum_id( bboss_bbp_get_topic_id() );
} elseif ( bboss_bbp_is_single_reply() ) {
	$topic_id = bboss_bbp_get_reply_topic_id( bboss_bbp_get_reply_id() );
	$forum_id = bboss_bbp_get_topic_forum_id( $topic_id );
}
$extensions       = bboss_is_active( 'document' ) && function_exists( 'bp_document_get_allowed_extension' ) ? bp_document_get_allowed_extension() : false;
?>

<?php do_action( 'bbp_theme_before_forums_form_attachments' ); ?>

<div id="whats-new-attachments">

	<?php if ( bboss_is_active( 'media' ) && bboss_user_has_access_upload_media( $group_id, bboss_loggedin_user_id(), $forum_id, 0 ) ) : ?>
		<div class="dropzone closed media-dropzone" id="bb-rl-forums-post-media-uploader" data-key="<?php echo esc_attr( bboss_unique_id( 'forums_media_uploader_' ) ); ?>"></div>
		<input name="bbp_media" id="bbp_media" type="hidden" value=""/>
		<div class="forum-post-media-template" style="display:none;">
		<div class="dz-preview">
			<div class="dz-image">
				<img data-dz-thumbnail />
			</div>
			<div class="dz-error-title"><?php esc_html_e( 'Upload Failed', 'buddyboss-community-social-network-groups-forums' ); ?></div>
			<div class="dz-details">
				<div class="dz-progress"><span data-dz-progress></span> <?php esc_html_e( 'Complete', 'buddyboss-community-social-network-groups-forums' ); ?></div>
				<div class="dz-filename" data-dz-name></div>
			</div>
			<div class="dz-progress-ring-wrap">
				<i class="bb-icons-rl-fill bb-icons-rl-camera"></i>
				<svg class="dz-progress-ring" width="48" height="48">
					<circle class="progress-ring__circle" stroke="#4946FE" stroke-width="3" fill="transparent" r="21.5" cx="24" cy="24" stroke-dasharray="185.354, 185.354" stroke-dashoffset="185" />
				</svg>
			</div>
			<div class="dz-error-message"><span data-dz-errormessage></span></div>
		</div>
		</div>
		<?php
	endif;


	?>


</div>

<!-- Medium Editor Toolbar -->
<div id="bb-rl-editor-toolbar"></div>

<div id="whats-new-toolbar" class="<?php echo ( ! bboss_is_active( 'media' ) ) ? esc_attr( 'media-off' ) : ''; ?> ">

	<?php

	if ( bboss_is_active( 'media' ) && bboss_user_has_access_upload_media( $group_id, bboss_loggedin_user_id(), $forum_id, 0, 'forum' ) ) :
		?>
		<div class="bb-rl-post-elements-buttons-item bb-rl-post-media bb-rl-media-support">
			<a href="#" id="bb-rl-forums-media-button" class="bb-rl-toolbar-button bp-tooltip" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icons-rl-camera"></i>
			</a>
		</div>

		<?php
	endif;


	if ( bboss_is_active( 'media' ) && bboss_user_has_access_upload_emoji( $group_id, bboss_loggedin_user_id(), $forum_id, 0, 'forum' ) ) :
		?>
		<div class="bb-rl-post-elements-buttons-item bb-rl-post-emoji bp-tooltip" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php esc_attr_e( 'Emoji', 'buddyboss-community-social-network-groups-forums' ); ?>"></div>
		<?php
	endif;

	if ( bboss_is_active( 'media' ) && bboss_bbp_use_wp_editor() ) :
		?>
		<div class="bb-rl-post-elements-buttons-item bb-rl-show-toolbar" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php esc_attr_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>" data-bp-tooltip-hide="<?php esc_html_e( 'Hide formatting', 'buddyboss-community-social-network-groups-forums' ); ?>" data-bp-tooltip-show="<?php esc_html_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>">
			<a href="#" id="bb-rl-show-toolbar-button" class="bb-rl-toolbar-button bp-tooltip" aria-label="<?php esc_attr_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icons-rl-text-aa"></i>
			</a>
		</div>
	<?php endif; ?>

</div>

<?php do_action( 'bbp_theme_after_forums_form_attachments' ); ?>
