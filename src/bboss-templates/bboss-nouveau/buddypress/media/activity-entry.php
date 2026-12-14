<?php
/**
 * The template for activity media
 *
 * This template can be overridden by copying it to yourtheme/buddypress/media/activity-entry.php.
 *
 * @since   BuddyBoss 1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_media_template;

$bp_get_media_id          = bboss_get_media_id();
$media_activity_id        = bboss_get_media_activity_id();
$media_parent_activity_id = bboss_get_media_parent_activity_id();
$width                    = $bboss_media_template->media->attachment_data->meta['width'] ?? 0;
$height                   = $bboss_media_template->media->attachment_data->meta['height'] ?? 0;
$attachment_id            = bboss_get_media_attachment_id();
$download_url             = bboss_media_download_link( $attachment_id, $bp_get_media_id );
$group_id                 = bboss_get_media_group_id();
$move_id                  = '';
$move_type                = '';
$media_privacy            = bboss_media_user_can_access( $bp_get_media_id, 'photo' );
$can_move                 = true === (bool) $media_privacy['can_move'];
$can_delete               = true === (bool) $media_privacy['can_delete'];
$db_privacy               = bboss_get_media_privacy();

if ( $group_id > 0 ) {
	$move_id   = $group_id;
	$move_type = 'group';
} else {
	$move_id   = bboss_get_media_user_id();
	$move_type = 'profile';
}
$is_comment_pic = bboss_media_is_activity_comment_photo( $bboss_media_template->media );
$max_length     = $is_comment_pic ? bboss_media_get_activity_comment_max_thumb_length() : bboss_media_get_activity_max_thumb_length();
$more_media     = $bboss_media_template->media_count > $max_length ? true : false;
?>

<div class="bb-activity-media-elem media-activity
	<?php
	echo esc_attr( $bp_get_media_id ) . ' ';
	echo $bboss_media_template->current_media > ( $max_length - 1 ) ? esc_attr( 'hide ' ) : '';
	echo 1 === $bboss_media_template->media_count || $bboss_media_template->media_count > 1 && 0 === $bboss_media_template->current_media ? esc_attr( 'act-grid-1-1 ' ) : '';
	echo $bboss_media_template->media_count > 1 && $bboss_media_template->current_media > 0 ? 'act-grid-1-2 ' : '';
	echo $width > $height ? 'bb-horizontal-layout' : '';
	echo $height > $width || $width === $height ? esc_attr( 'bb-vertical-layout' ) : '';
	echo ( $more_media && ( $max_length - 1 ) === $bboss_media_template->current_media ) ? esc_attr( ' no_more_option ' ) : '';
	?>
	" data-id="<?php echo esc_attr( $bp_get_media_id ); ?>">
	<div class="media-action-wrap">
		<?php
		if ( $can_move || $can_delete ) {
			$item_id = 0;
			if ( bboss_loggedin_user_id() === bboss_get_media_user_id() || bboss_current_user_can( 'bp_moderate' ) ) {
				?>
				<a href="#" class="media-action_more" data-balloon-pos="up" data-balloon="<?php esc_attr_e( 'More actions', 'buddyboss-community-social-network-groups-forums' ); ?>">
					<i class="bb-icon-rl bb-icon-ellipsis-v"></i>
				</a>
				<div class="media-action_list bb_more_dropdown">
					<?php bboss_get_template_part( 'common/more-options-view' ); ?>
					<ul class="conflict-activity-ul-li-comment">
						<?php
						if ( ! in_array( $db_privacy, array( 'forums', 'message' ), true ) ) {
							if ( $is_comment_pic ) {
								?>
								<li class="move_file media-action-class move-disabled" data-balloon-pos="down" data-balloon="<?php esc_html_e( 'Photo inherits activity privacy in comment. You are not allowed to move.', 'buddyboss-community-social-network-groups-forums' ); ?>">
									<a href="#"><?php esc_attr_e( 'Move', 'buddyboss-community-social-network-groups-forums' ); ?></a>
								</li>
								<?php
							} elseif ( $can_move ) {
								?>
								<li class="move_file media-action-class">
									<a href="#" data-media-id="<?php echo esc_attr( $bp_get_media_id ); ?>" data-action="activity" data-parent-activity-id="<?php echo esc_attr( $media_parent_activity_id ); ?>" data-item-activity-id="<?php echo esc_attr( $media_activity_id ); ?>" data-type="<?php echo esc_attr( $move_type ); ?>" id="<?php echo esc_attr( $move_id ); ?>" class="ac-media-move"><?php esc_attr_e( 'Move', 'buddyboss-community-social-network-groups-forums' ); ?></a>
								</li>
								<?php
							}
						}
						$item_id = 0;
						if ( bboss_is_active( 'activity' ) ) {
							$bp_get_activity_comment_id = bboss_get_activity_comment_id();
							$item_id                    = $bp_get_activity_comment_id ? $bp_get_activity_comment_id : bboss_get_activity_id();
						}
						if ( $can_delete ) {
							?>
							<li class="delete_file media-action-class">
								<a class="media-file-delete" data-item-activity-id="<?php echo esc_attr( $item_id ); ?>" data-parent-activity-id="<?php echo esc_attr( $media_parent_activity_id ); ?>" data-item-from="activity" data-item-id="<?php echo esc_attr( $bp_get_media_id ); ?>" data-type="media" href="#"><?php esc_html_e( 'Delete', 'buddyboss-community-social-network-groups-forums' ); ?></a>
							</li>
							<?php
						}
						?>
					</ul>
				</div>
				<div class="bb_more_dropdown_overlay"></div>
			<?php } ?>
		<?php } ?>
	</div> <!--.media-action-wrap-->
	<a href="#"
		class="bb-open-media-theatre entry-img"
		data-id="<?php echo esc_attr( $bp_get_media_id ); ?>"
		data-attachment-id="<?php echo esc_attr( $attachment_id ); ?>"
		data-attachment-full="<?php bboss_media_photos_theatre_popup_image(); ?>"
		data-activity-id="<?php echo esc_attr( $media_activity_id ); ?>"
		data-privacy="<?php echo esc_attr( $db_privacy ); ?>"
		data-parent-activity-id="<?php echo esc_attr( $media_parent_activity_id ); ?>"
		data-album-id="<?php bboss_media_album_id(); ?>"
		data-group-id="<?php echo esc_attr( $group_id ); ?>"
		data-can-edit="<?php echo esc_attr( bboss_media_user_can_edit( $bp_get_media_id ) ); ?>"
	>
		<?php $size = 1 === $bboss_media_template->media_count ? 'bb-media-activity-image' : 'bb-media-photos-album-directory-image-medium'; ?>
		<img src="<?php echo esc_url( bboss()->plugin_url ); ?>bboss-templates/bboss-nouveau/images/placeholder.png" data-src="<?php echo 1 === $bboss_media_template->media_count ? esc_url( bboss_get_media_attachment_image_activity_thumbnail() ) : esc_url( bboss_get_media_photos_directory_image_thumbnail() ); ?>" class="no-round photo lazy" alt="<?php bboss_media_title(); ?>" />

		<?php
		if ( $bboss_media_template->media_count > $max_length && ( $max_length - 1 ) === $bboss_media_template->current_media ) {
			$count = $bboss_media_template->media_count - $max_length;
			?>
			<span class="bb-photos-length"><span><strong>+<?php echo esc_html( $count ); ?></strong> <span><?php esc_html_e( 'More Photos', 'buddyboss-community-social-network-groups-forums' ); ?></span></span></span>
			<?php
		}
		?>
	</a>
</div>
