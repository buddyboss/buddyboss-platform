<?php
/**
 * ReadyLaunch - The template for activity feed blocked comment.
 *
 * This template is used by bp_activity_comments() functions to show
 * each activity.
 *
 * @package BuddyBoss\Template
 * @subpackage BP_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $activities_template;

$activity_comment_id      = bp_get_activity_comment_id();
$activity_comment_user_id = bp_get_activity_comment_user_id();

$is_user_blocked      = false;
$is_user_suspended    = false;
$is_user_blocked_by   = false;
$check_hidden_content = false;
if ( bp_is_active( 'moderation' ) ) {
	$is_user_suspended    = function_exists( 'bp_moderation_is_user_suspended' ) && bp_moderation_is_user_suspended( $activity_comment_user_id );
	$is_user_blocked      = function_exists( 'bp_moderation_is_user_blocked' ) && bp_moderation_is_user_blocked( $activity_comment_user_id );
	$is_user_blocked_by   = function_exists( 'bb_moderation_is_user_blocked_by' ) && bb_moderation_is_user_blocked_by( $activity_comment_user_id );
	$check_hidden_content = BP_Core_Suspend::check_hidden_content( $activity_comment_id, BP_Moderation_Activity_Comment::$moderation_type );
}
$media_active = bp_is_active( 'media' );
?>

<li id="acomment-<?php echo esc_attr( $activity_comment_id ); ?>" class="<?php bp_activity_comment_css_class(); ?> <?php echo $check_hidden_content ? 'suspended-comment-item' : ''; ?>"
	data-bp-activity-comment-id="<?php echo esc_attr( $activity_comment_id ); ?>" data-bp-timestamp="<?php bb_nouveau_activity_comment_timestamp(); ?>">

	<?php
	if ( bb_is_group_activity_comment( $activity_comment_id ) && ! $check_hidden_content ) {
		bb_nouveau_activity_comment_bubble_buttons();
	}
	?>

	<div class="bb-rl-acomment-display">
		<div class="bb-rl-acomment_inner">
			<div class="bb-rl-acomment-avatar bb-rl-item-avatar">
				<a href="<?php echo esc_url( bp_get_activity_comment_user_link() ); ?>">
					<?php
					bp_activity_avatar(
						array(
							'type'    => 'thumb',
							'user_id' => $activity_comment_user_id,
						)
					);
					?>
				</a>
			</div>

			<div class="bb-rl-acomment-content_wrap">
				<div class="bb-rl-acomment-content_block">
					<div class="bb-rl-acomment-meta">
						<?php bp_nouveau_activity_comment_action(); ?>
					</div>

					<div class="bb-rl-acomment-content">
						<?php
						$activity_comment_content = bp_get_activity_comment_content();
						$hide_media               = false;
						if ( $check_hidden_content ) {
							$activity_comment_content = esc_html__( 'This content has been hidden from site admin.', 'buddyboss' );
							$hide_media               = true;
						} elseif ( $is_user_suspended ) {
							$activity_suspend_comment_content = bb_moderation_is_suspended_message( $activity_comment_content, BP_Moderation_Activity_Comment::$moderation_type, $activity_comment_user_id );
							if ( $activity_comment_content !== $activity_suspend_comment_content ) {
								$activity_comment_content = $activity_suspend_comment_content;
								$hide_media               = true;
							}
						} elseif ( $is_user_blocked_by ) {
							$activity_is_blocked_comment_content = bb_moderation_is_blocked_message( $activity_comment_content, BP_Moderation_Activity_Comment::$moderation_type, $activity_comment_user_id );
							if ( $activity_comment_content !== $activity_is_blocked_comment_content ) {
								$activity_comment_content = $activity_is_blocked_comment_content;
								$hide_media               = true;
							}
						} elseif ( $is_user_blocked ) {
							$activity_has_blocked_comment_content = bb_moderation_has_blocked_message( $activity_comment_content, BP_Moderation_Activity_Comment::$moderation_type, $activity_comment_user_id );
							if ( $activity_comment_content !== $activity_has_blocked_comment_content ) {
								$activity_comment_content = $activity_has_blocked_comment_content;
								$hide_media               = true;
							}
						}

						echo $activity_comment_content; // phpcs:ignore -- Comment content filtered by the activity content filters (wp_kses), or an escaped message.

						if ( true === $hide_media && $media_active ) {
							remove_action( 'bp_activity_after_comment_content', 'bp_media_activity_comment_entry' );
							// @bbwt-com-start addons-media
							remove_action( 'bp_activity_after_comment_content', 'bp_media_comment_embed_gif', 20, 1 );
							if ( bp_is_active( 'video' ) ) {
								remove_action( 'bp_activity_after_comment_content', 'bp_video_activity_comment_entry' );
							}
							if ( bp_is_active( 'document' ) ) {
								remove_action( 'bp_activity_after_comment_content', 'bp_document_activity_comment_entry' );
							}
							// @bbwt-com-end addons-media
						}
						do_action( 'bp_activity_after_comment_content', $activity_comment_id );
						if ( true === $hide_media && $media_active ) {
							add_action( 'bp_activity_after_comment_content', 'bp_media_activity_comment_entry' );
							// @bbwt-com-start addons-media
							// The GIF feature ships in the BuddyBoss Add-ons plugin; only re-add when it is loaded.
							if ( function_exists( 'bp_media_comment_embed_gif' ) ) {
								add_action( 'bp_activity_after_comment_content', 'bp_media_comment_embed_gif', 20, 1 );
							}
							if ( bp_is_active( 'video' ) ) {
								add_action( 'bp_activity_after_comment_content', 'bp_video_activity_comment_entry' );
							}
							if ( bp_is_active( 'document' ) ) {
								add_action( 'bp_activity_after_comment_content', 'bp_document_activity_comment_entry' );
							}
							// @bbwt-com-end addons-media
						}
						?>

					</div>
				</div>
				<div class="bb-rl-acomment-foot-actions">
					<?php
					if ( bb_is_group_activity_comment( $activity_comment_id ) && ! $check_hidden_content ) {
						bp_nouveau_activity_comment_buttons( array( 'container' => 'div' ) );
					}
					?>
				</div>
			</div>

		</div>
	</div>

	<?php
	$args = array(
		'limit_comments'     => isset( $args['limit_comments'] ) && true === $args['limit_comments'],
		'comment_load_limit' => isset( $args['show_replies'] ) && false === $args['show_replies'] ? 0 : bb_get_activity_comment_loading(),
	);
	bp_nouveau_activity_recurse_comments( bp_activity_current_comment(), $args );
	?>
</li>
