<?php
/**
 * BuddyBoss Connections Widgets.
 *
 * @package BuddyBoss\Connections
 * @since BuddyPress 1.9.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register the friends widget.
 *
 * @since BuddyPress 1.9.0
 */
function bboss_friends_register_widgets() {
	if ( ! bboss_is_active( 'friends' ) ) {
		return;
	}

	// The Connections widget works only when looking at a displayed user,
	// and the concept of "displayed user" doesn't exist on non-root blogs,
	// so we don't register the widget there.
	if ( ! bboss_is_root_blog() ) {
		return;
	}

	add_action(
		'widgets_init',
		function() {
			register_widget( 'BBoss_Core_Friends_Widget' );
		}
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_friends_register_widgets' ) && ! function_exists( 'bp_friends_register_widgets' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_friends_register_widgets()}.
	 *
	 * @deprecated Use bboss_friends_register_widgets() instead.
	 */
	function bp_friends_register_widgets() {
		return bboss_friends_register_widgets();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_register_widgets', 'bp_friends_register_widgets' );

/** Widget AJAX ***************************************************************/

/**
 * Process AJAX pagination or filtering for the Connections widget.
 *
 * @since BuddyPress 1.9.0
 */
function bboss_core_ajax_widget_friends() {

	check_ajax_referer( 'bp_core_widget_friends' );

	switch ( isset( $_POST['filter'] ) ? sanitize_text_field( wp_unslash( $_POST['filter'] ) ) : '' ) {
		case 'newest-friends':
			$type = 'newest';
			break;

		case 'recently-active-friends':
			$type = 'active';
			break;

		case 'popular-friends':
			$type = 'popular';
			break;
	}

	$user_id = bboss_displayed_user_id();

	if ( ! $user_id ) {

		// If member widget is putted on other pages then will not get the bp_displayed_user_id so set the bp_loggedin_user_id to bp_displayed_user_id.
		$user_id = bboss_loggedin_user_id();

	}

	// If $user_id still blank then return.
	if ( ! $user_id ) {
		return;
	}

	$members_args = array(
		'user_id'         => absint( $user_id ),
		'type'            => $type,
		'max'             => isset( $_POST['max-friends'] ) ? absint( wp_unslash( $_POST['max-friends'] ) ) : 0,
		'populate_extras' => 1,
	);

	global $members_template;

	if ( bboss_has_members( $members_args ) ) : ?>
		<?php echo '0[[SPLIT]]'; // Return valid result. TODO: remove this. ?>
		<?php
		while ( bboss_members() ) :
			bboss_the_member();
			?>
			<li class="vcard">
				<div class="item-avatar">
					<a href="<?php bboss_member_permalink(); ?>" class="bb-item-avatar-connection-widget-<?php echo esc_attr( bboss_get_member_user_id() ); ?>"<?php echo bboss_get_hover_card_profile_attr( bboss_get_member_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper. ?>>
						<?php bboss_member_avatar(); ?>
						<?php bboss_user_presence_html( bboss_get_member_user_id() ); ?>
					</a>
				</div>

				<div class="item">
					<div class="item-title fn"><a href="<?php bboss_member_permalink(); ?>"<?php echo bboss_get_hover_card_profile_attr( bboss_get_member_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper. ?>><?php bboss_member_name(); ?></a></div>
					<?php if ( 'active' === $type ) : ?>
						<div class="item-meta"><span class="activity" data-livestamp="<?php bboss_core_iso8601_date( bboss_get_member_last_active( array( 'relative' => false ) ) ); ?>"><?php bboss_member_last_active(); ?></span></div>
					<?php elseif ( 'newest' === $type ) : ?>
						<div class="item-meta"><span class="activity" data-livestamp="<?php bboss_core_iso8601_date( bboss_get_member_registered( array( 'relative' => false ) ) ); ?>"><?php bboss_member_registered(); ?></span></div>
					<?php elseif ( bboss_is_active( 'friends' ) ) : ?>
						<div class="item-meta"><span class="activity"><?php bboss_member_total_friend_count(); ?></span></div>
					<?php endif; ?>
				</div>
			</li>
		<?php endwhile; ?>

	<?php else : ?>
		<?php echo '-1[[SPLIT]]<li>'; ?>
		<?php esc_html_e( 'There were no members found, please try another filter.', 'buddyboss' ); ?>
		<?php echo '</li>'; ?>
		<?php
	endif;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_ajax_widget_friends' ) && ! function_exists( 'bp_core_ajax_widget_friends' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_ajax_widget_friends()}.
	 *
	 * @deprecated Use bboss_core_ajax_widget_friends() instead.
	 */
	function bp_core_ajax_widget_friends() {
		return bboss_core_ajax_widget_friends();
	}
}
// @bbwt-com-end compat-layer

// The prefixed action is the one the scripts post. The old name stays for pages and scripts cached before the change.
add_action( 'wp_ajax_bboss_widget_friends', 'bp_core_ajax_widget_friends' );
add_action( 'wp_ajax_nopriv_bboss_widget_friends', 'bp_core_ajax_widget_friends' );
// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_widget_friends', 'bp_core_ajax_widget_friends' );
add_action( 'wp_ajax_nopriv_widget_friends', 'bp_core_ajax_widget_friends' );
// @bbwt-com-end legacy-ajax-actions
