<?php
/**
 * ReadyLaunch - Search Loop Message AJAX template.
 *
 * The template for AJAX search results for messages.
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_current_message; ?>
<div class="bp-search-ajax-item bp-search-ajax-item_ajax">
	<a href='<?php echo esc_url( add_query_arg( array( 'no_frame' => '1' ), trailingslashit( bboss_loggedin_user_domain() ) . 'messages/view/' . $bboss_current_message->thread_id . '/' ) ); ?>'>
		<div class="item">
			<div class="item-title">
				<?php echo esc_html( stripslashes( wp_strip_all_tags( $bboss_current_message->subject ) ) ); ?>
			</div>
			<div class="item-desc">
				<?php esc_html_e( 'From:', 'buddyboss-community-social-network-groups-forums' ); ?> <?php echo esc_html( bboss_core_get_user_displayname( $bboss_current_message->sender_id ) ); ?>
			</div>
		</div>
	</a>
</div>
