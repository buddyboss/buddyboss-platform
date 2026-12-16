<?php
/**
 * Replies Loop - Single Blocked Reply Template
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

$reply_id             = bboss_bbp_get_reply_id();
$reply_author_id      = bboss_bbp_get_reply_author_id( $reply_id );
$is_user_blocked      = false;
$is_user_suspended    = false;
$is_user_blocked_by   = false;
$check_hidden_content = false;
if ( bboss_is_active( 'moderation' ) ) {
	$is_user_suspended    = bboss_moderation_is_user_suspended( $reply_author_id );
	$is_user_blocked      = bboss_moderation_is_user_blocked( $reply_author_id );
	$is_user_blocked_by   = bboss_moderation_is_user_blocked_by( $reply_author_id );
	$check_hidden_content = BBoss_Core_Suspend::check_hidden_content( $reply_id, BBoss_Moderation_Forum_Replies::$moderation_type );
}
?>

<div id="post-<?php bboss_bbp_reply_id(); ?>" class="bbp-reply-header <?php echo $check_hidden_content ? esc_attr( 'bs-reply-suspended-block' ) : ''; ?>">

	<div <?php bboss_bbp_reply_class(); ?>>

		<div class="bbp-reply-author">
			<?php
			bboss_bbp_reply_author_link(
				array(
					'sep'       => '<br />',
					'show_role' => true,
				)
			);
			?>
		</div>

		<div class="bbp-reply-content">

			<?php do_action( 'bbp_theme_before_reply_content' ); ?>

			<?php
			$reply_content = bboss_bbp_kses_data( bboss_bbp_get_reply_content( $reply_id ) );
			if ( $check_hidden_content ) {
				$reply_content = esc_html__( 'This content has been hidden from site admin.', 'buddyboss-community-social-network-groups-forums' );
			} elseif ( $is_user_suspended ) {
				$reply_content = bboss_moderation_is_suspended_message( $reply_content, BBoss_Moderation_Forum_Replies::$moderation_type, $reply_id );
			} elseif ( $is_user_blocked_by ) {
				$reply_content = bboss_moderation_is_blocked_message( $reply_content, BBoss_Moderation_Forum_Replies::$moderation_type, $reply_id );
			} elseif ( $is_user_blocked ) {
				$reply_content = bboss_moderation_has_blocked_message( $reply_content, BBoss_Moderation_Forum_Replies::$moderation_type, $reply_id );
			}
			echo $reply_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtered with bbp_kses_data() or replaced by an escaped message above.
			?>

			<?php do_action( 'bbp_theme_after_reply_content' ); ?>

		</div><!-- .bbp-reply-content -->

	</div>

</div><!-- #post-<?php bboss_bbp_reply_id(); ?> -->
