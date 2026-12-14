<?php
/**
 * Xprofile Ajax functions
 *
 * @since BuddyBoss 1.1.6
 * @version 1.1.6
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', function() {
	$ajax_actions = array(
		array(
			'xprofile_get_field' => array(
				'function' => 'bboss_nouveau_ajax_xprofile_get_field',
				'nopriv'   => true,
			),
		)
	);

	foreach ( $ajax_actions as $ajax_action ) {
		$action = key( $ajax_action );

		add_action( bboss_ajax_action_hook( $action ), $ajax_action[ $action ]['function'] );

		if ( ! empty( $ajax_action[ $action ]['nopriv'] ) ) {
			add_action( bboss_ajax_action_hook( $action, true ), $ajax_action[ $action ]['function'] );
		}
	}
}, 12 );



// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_nopriv_', 'bp_get_xprofile_field_ajax' );
// @bbwt-com-end legacy-ajax-actions

/**
 * Ajax callback for get the conditional field based on the selected member type.
 *
 * @since BuddyBoss 1.1.6
 *
 */
function bboss_nouveau_ajax_xprofile_get_field() {
	global $wpdb;

	$response = array(
		'feedback' => sprintf(
			'<div class="bp-feedback error bp-ajax-message"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
			esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' )
		),
	);

	// Bail if not a GET action.
	if ( ! bboss_is_get_request() ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_GET['_wpnonce'] ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce
	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
	$check = 'bp-core-register-page-js';

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$bp                        = bboss();
	$member_type_id            = filter_input( INPUT_GET, 'type', FILTER_VALIDATE_INT );
	$existing_fields           = bboss_filter_input_string( INPUT_GET, 'fields' );
	$existing_fields_exclude   = bboss_filter_input_string( INPUT_GET, 'fields' );
	$existing_fields_fixed_ids = bboss_filter_input_string( INPUT_GET, 'fixedIds' );
	$prevId                    = bboss_filter_input_string( INPUT_GET, 'prevId' );
	$member_type_key           = bboss_get_member_type_key( $member_type_id );
	$prev_type_key             = bboss_get_member_type_key( $prevId );
	$existing_fields_arr       = explode( ',', $existing_fields );
	$signup_group_id           = bboss_xprofile_base_group_id();

	//FOr prev data
	$get_prev_ids = [];
	if ( 0 < strlen( $prev_type_key ) ) {
		$query           = $wpdb->prepare( "SELECT object_id FROM {$bp->profile->table_name_meta} WHERE meta_key = 'member_type' AND meta_value = %s AND object_type = 'field'", $prev_type_key );
		$get_db_prev_ids = $wpdb->get_results( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $query is $wpdb->prepare()'d above (member type key as %s); table name from buddypress().
		if ( isset( $get_db_prev_ids ) ) {
			foreach ( $get_db_prev_ids as $id ) {
				$get_prev_ids[] = $id->object_id;
			}
		}
	}

	$query      = $wpdb->prepare( "SELECT object_id FROM {$bp->profile->table_name_meta} WHERE meta_key = 'member_type' AND meta_value = %s AND object_type = 'field'", $member_type_key );
	$get_db_ids = $wpdb->get_results( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $query is $wpdb->prepare()'d above (member type key as %s); table name from buddypress().

	$new_fields = array();
	if ( isset( $get_db_ids ) ) {
		foreach ( $get_db_ids as $id ) {
			if ( ! in_array( $id->object_id, $existing_fields_arr ) ) {
				$field = bboss_xprofile_get_field( $id->object_id, null, false );
				if ( $field->group_id === (int) $signup_group_id ) {
					if ( ! in_array( $id->object_id, $get_prev_ids ) ) {
						$new_fields[] = $id->object_id;
					}
					$existing_fields_arr[] = $id->object_id;
				}
			}
		}
	}

	$existing_fields  = implode( ',', $existing_fields_arr );
	$include_fields   = implode( ',', $new_fields );
	$fixed_fields_arr = explode( ',', $existing_fields_fixed_ids );

	ob_start();

	if ( bboss_has_profile( "profile_group_id=$signup_group_id&exclude_fields=$existing_fields_exclude&include_fields=$include_fields" ) ) :

		while ( bboss_profile_groups() ) : bboss_the_profile_group();
			while ( bboss_profile_fields() ) : bboss_the_profile_field();
				?>
				<div<?php bboss_field_css_class( 'editfield ajax_added' ); bboss_field_data_attribute(); ?>>
					<fieldset>
						<?php
						$field_type = bboss_xprofile_create_field_type( bboss_get_the_profile_field_type() );
						$field_type->edit_field_html();
						?>
					</fieldset>
				</div>
			<?php
			endwhile;
		endwhile;
	endif;

	$content                = ob_get_clean();
	$response               = array();
	$response['field_ids']  = $existing_fields;
	$response['field_html'] = $content;


	wp_send_json_success( $response );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_xprofile_get_field' ) && ! function_exists( 'bp_nouveau_ajax_xprofile_get_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_xprofile_get_field()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_xprofile_get_field() instead.
	 */
	function bp_nouveau_ajax_xprofile_get_field() {
		return bboss_nouveau_ajax_xprofile_get_field();
	}
}
// @bbwt-com-end compat-layer

