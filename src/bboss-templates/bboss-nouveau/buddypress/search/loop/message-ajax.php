<?php
/**
 * Template for displaying the search results of the message ajax
 *
 * This template can be overridden by copying it to yourtheme/buddypress/search/loop/message-ajax.php.
 *
 * @package BuddyBoss\Core
 * @since   BuddyBoss 1.0.0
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
