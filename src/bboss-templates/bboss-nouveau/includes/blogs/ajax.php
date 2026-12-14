<?php
/**
 * Blogs Ajax functions
 *
 * @since BuddyPress 3.0.0
 * @version 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', function() {
	$ajax_actions = array(
		array(
			'blogs_filter' => array(
				'function' => 'bboss_nouveau_ajax_object_template_loader',
				'nopriv'   => true,
			),
		),
	);

	foreach ( $ajax_actions as $ajax_action ) {
		$action = key( $ajax_action );

		add_action( bboss_ajax_action_hook( $action ), $ajax_action[ $action ]['function'] );

		if ( ! empty( $ajax_action[ $action ]['nopriv'] ) ) {
			add_action( bboss_ajax_action_hook( $action, true ), $ajax_action[ $action ]['function'] );
		}
	}
}, 12 );
