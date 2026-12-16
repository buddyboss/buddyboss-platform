<?php
/**
 * Template for displaying the search results of the message
 *
 * This template can be overridden by copying it to yourtheme/buddypress/search/loop/message.php.
 *
 * @package BuddyBoss\Core
 * @since BuddyBoss 1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_current_message; ?>
<li class="bp-search-item bp-search-item_message">
	<p class="message_participants">
		<?php
		esc_html_e( 'Conversation between', 'buddyboss-community-social-network-groups-forums' );
		$participants = array();
		foreach ( $bboss_current_message->recepients as $recepient_id ) {
			if ( (int) $recepient_id === get_current_user_id() ) {
				continue;
			}

			$participants[] = bboss_core_get_userlink( $recepient_id );
		}

		echo ' ' . wp_kses_post( implode( ', ', $participants ) ) . ' ' . esc_html__( 'and you.', 'buddyboss-community-social-network-groups-forums' );
		?>

		<span class='view_thread_link'>
			<a href='<?php echo esc_url( trailingslashit( bboss_loggedin_user_domain() ) . 'messages/view/' . $bboss_current_message->thread_id . '/' ); ?>'>
				<?php esc_html_e( 'View Conversation', 'buddyboss-community-social-network-groups-forums' ); ?>
			</a>
		</span>
	</p>

	<div class="conversation">
		<div class="item-avatar">
			<a href="<?php echo esc_url( bboss_core_get_userlink( $bboss_current_message->sender_id, true, true ) ); ?>" data-bb-hp-profile="<?php echo esc_attr( $bboss_current_message->sender_id ); ?>">
				<?php
				echo wp_kses_post( bboss_core_fetch_avatar(
					array(
						'item_id' => $bboss_current_message->sender_id,
						'width'   => 50,
						'height'  => 50,
					)
				) );
				?>
			</a>
		</div>

		<div class="item">
			<div class="item-title">
				<a href="<?php echo esc_url( trailingslashit( bboss_loggedin_user_domain() ) . 'messages/view/' . $bboss_current_message->thread_id . '/' ); ?>">
					<?php echo wp_kses_post( stripslashes( $bboss_current_message->subject ) ); ?>
				</a>
			</div>
			<div class="item-desc">
				<?php
					$content         = wp_strip_all_tags( $bboss_current_message->message );
					$trimmed_content = wp_trim_words( $content, 20, '&hellip;' );
					echo wp_kses_post( $trimmed_content );
				?>
			</div>
		</div>
	</div>

</li>
