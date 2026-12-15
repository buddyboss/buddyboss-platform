<?php
/**
 * XProfile: User's "Profile > Edit" screen handler
 *
 * @package BuddyBoss\XProfileScreens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handles the display of the profile edit page by loading the correct template file.
 * Also checks to make sure this can only be accessed for the logged in users profile.
 *
 * @since BuddyPress 1.0.0
 */
function bboss_xprofile_screen_edit_profile() {

	global $wpdb;

	if ( ! bboss_is_my_profile() && ! bboss_current_user_can( 'bp_moderate' ) ) {
		return false;
	}

	// Make sure a group is set.
	if ( ! bboss_action_variable( 1 ) ) {
		bboss_core_redirect( trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit/group/' . bboss_xprofile_base_group_id() ) );
	}

	// Check the field group exists.
	if ( ! bboss_is_action_variable( 'group' ) || ! bboss_xprofile_get_field_group( bboss_action_variable( 1 ) ) ) {
		bboss_do_404();
		return;
	}

	// No errors.
	$errors = false;

	// Check to see if any new information has been submitted.
	if ( isset( $_POST['field_ids'] ) ) {

		// Check the nonce.
		check_admin_referer( 'bp_xprofile_edit' );

		// First, clear the data for deleted fields, if any.
		if ( isset( $_POST['deleted_field_ids'] ) && ! empty( $_POST['deleted_field_ids'] ) ) {
			$deleted_field_ids = wp_parse_id_list( wp_unslash( $_POST['deleted_field_ids'] ) );
			foreach ( $deleted_field_ids as $deleted_field_id ) {
				bboss_xprofile_delete_field_data( $deleted_field_id, bboss_displayed_user_id() );
			}
		}

		// Check we have field ID's.
		if ( empty( $_POST['field_ids'] ) ) {
			if ( isset( $_POST['repeater_set_sequence'] ) && (int) bboss_action_variable( 1 ) > 0 ) {
				$field_set_sequence = wp_parse_id_list( wp_unslash( $_POST['repeater_set_sequence'] ) );
				bboss_set_profile_field_set_count( (int) bboss_action_variable( 1 ), bboss_displayed_user_id(), count( (array) $field_set_sequence ) );
			}
			bboss_core_redirect( trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit/group/' . bboss_action_variable( 1 ) ) );
		}

		// Explode the posted field IDs into an array so we know which
		// fields have been submitted.
		$posted_field_ids         = wp_parse_id_list( wp_unslash( $_POST['field_ids'] ) );
		$is_required              = array();
		$validations              = array();
		$is_required_fields_error = array();
		$social_fields_validation = array();

		// Loop through the posted fields formatting any datebox values then validate the field.
		foreach ( (array) $posted_field_ids as $field_id ) {
			bboss_xprofile_maybe_format_datebox_post_data( $field_id );

			$is_required[ $field_id ] = bboss_xprofile_check_is_required_field( $field_id );
			if ( $is_required[ $field_id ] && empty( $_POST[ 'field_' . $field_id ] ) ) {
				$errors                                = true;
				$field                                 = new BBoss_XProfile_Field( $field_id );
				$is_required_fields_error[]            = $field->name;
				/* translators: %s: field name. */
				$social_fields_validation[ $field_id ] = sprintf( __( '%s is required and not allowed to be empty.', 'buddyboss' ), $field->name );
			}

			$field = new BBoss_XProfile_Field( $field_id );
			if ( 'membertypes' === $field->type ) {

				$submitted_profile_type_post_id = (int) $_POST[ 'field_' . $field_id ];

				// Get the user's current profile type to check if they're trying to keep the same one
				$current_member_type            = bboss_get_member_type( bboss_displayed_user_id() );
				$current_profile_type_post_id   = ! empty( $current_member_type )
					? bboss_member_type_post_by_type( $current_member_type )
					: 0;

				// Check if user is trying to keep their current profile type.
				// This allows users to save their profile without changing type even when self-selection is disabled.
				$is_keeping_current_type = (
					! empty( $current_profile_type_post_id ) &&
					(int) $current_profile_type_post_id === (int) $submitted_profile_type_post_id
				);

				// Only validate self-selection restrictions if user is trying to CHANGE to a different profile type
				if ( ! $is_keeping_current_type ) {
					$enabled = get_post_meta( $submitted_profile_type_post_id, '_bp_member_type_enable_profile_field', true );

					/*
					 * An absent meta row ('') counts as OFFERED, matching the registration
					 * dropdown and bb_is_member_type_allowed_on_registration(). This screen
					 * used to reject '', which contradicted both and left any member whose
					 * type had no row unable to save their profile at all. A row is absent
					 * whenever the type was not saved through the Settings 2.0 panel that
					 * submits this field (WP-CLI, importers, wp_insert_post(), partial saves).
					 */
					if ( '' !== $enabled && '1' !== $enabled ) {
						$errors        = true;
						$validations[] = __( 'Invalid option selected. Please try again', 'buddyboss' );
						continue;
					}
				}

				$member_type_name = bboss_get_member_type_key( (int) $_POST[ 'field_' . $field_id ] );

				// Get selected profile type role.
				$selected_member_type_wp_roles = get_post_meta( (int) $_POST[ 'field_' . $field_id ], '_bp_member_type_wp_roles', true );

				if ( bboss_current_user_can( 'administrator' ) ) {
					if ( empty( $selected_member_type_wp_roles ) || ( isset( $selected_member_type_wp_roles[0] ) && 'none' === $selected_member_type_wp_roles[0] ) ) {
						bboss_set_member_type( bboss_displayed_user_id(), '' );
						bboss_set_member_type( bboss_displayed_user_id(), $member_type_name );

						// If selected profile type is empty then bypass required field error for admin.
						$is_required[ $field_id ] = false;
					} elseif (
						(
							isset( $selected_member_type_wp_roles[0] ) &&
							'administrator' !== $selected_member_type_wp_roles[0]
						) ||
						! isset( $selected_member_type_wp_roles[0] )
					) {
						$errors                  = true;
						$bp_error_message_string = __( 'Changing this profile type would remove your Administrator role and lock you out of the WordPress admin.', 'buddyboss' );
						$validations[]           = $bp_error_message_string;
					}
				} elseif ( bboss_current_user_can( 'editor' ) ) {
					if ( empty( $selected_member_type_wp_roles ) || ( isset( $selected_member_type_wp_roles[0] ) && 'none' === $selected_member_type_wp_roles[0] ) ) {
						bboss_set_member_type( bboss_displayed_user_id(), '' );
						bboss_set_member_type( bboss_displayed_user_id(), $member_type_name );

						// If selected profile type is empty then bypass required field error for editor.
						$is_required[ $field_id ] = false;
					} elseif (
						(
							isset( $selected_member_type_wp_roles[0] ) &&
							! in_array( $selected_member_type_wp_roles[0], array( 'editor', 'administrator' ) )
						) ||
						! isset( $selected_member_type_wp_roles[0] )
					) {
						$errors                  = true;
						$bp_error_message_string = __( 'Changing this profile type would remove your Editor role and lock you out of the WordPress admin.', 'buddyboss' );
						$validations[]           = $bp_error_message_string;
					}
				} else {
					bboss_set_member_type( bboss_displayed_user_id(), '' );
					bboss_set_member_type( bboss_displayed_user_id(), $member_type_name );

					if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
						$bp_current_user = new WP_User( bboss_displayed_user_id() );

						foreach ( $bp_current_user->roles as $role ) {
							// Remove role.
							$bp_current_user->remove_role( $role );
						}

						// Add role.
						$bp_current_user->add_role( $selected_member_type_wp_roles[0] );
					}
				}
			}

			if ( empty( $social_fields_validation[ $field_id ] ) && isset( $_POST[ 'field_' . $field_id ] ) && $message = bboss_xprofile_validate_field( $field_id, map_deep( $_POST[ 'field_' . $field_id ], 'bboss_sanitize_posted_content' ), bboss_displayed_user_id() ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked by the xprofile_validate_field callbacks; the saved value is sanitised by xprofile_sanitize_data_value_before_save().
				$errors = true;

				// Add social networks validation messages to validations array.
				if ( is_array( $message ) ) {
					$validations = array_merge( $validations, array_values( $message ) );
				} else {
					$validations[] = $message;
				}

				$social_fields_validation[ $field_id ] = $message;
			}
		}

		if ( ! empty( $errors ) ) {

			// Now we've checked for required fields, lets save the values.
			$old_values = $new_values = array();
			foreach ( (array) $posted_field_ids as $field_id ) {

				$field_visibility = bboss_xprofile_get_field_visibility_level( $field_id, bboss_displayed_user_id() );

				$old_values[ $field_id ] = array(
					'value'      => bboss_xprofile_get_field_data( $field_id, bboss_displayed_user_id() ),
					'visibility' => $field_visibility,
				);

				$new_values[ $field_id ] = array(
					'value'      => map_deep( $_POST[ 'field_' . $field_id ] ?? '', 'bboss_sanitize_posted_content' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- not saved here: the submitted value is only handed to the bb_xprofile_error_on_updated_profile hook, in the same slashed form xprofile_updated_profile receives, with only control characters removed (bb_sanitize_posted_content()).
					'visibility' => $field_visibility,
				);
			}

			/**
			 * Fires after getting error while updating the profile.
			 *
			 * @since BuddyBoss 2.2.5
			 *
			 * @param int   $value            Displayed user ID.
			 * @param array $posted_field_ids Array of field IDs that were edited.
			 * @param bool  $errors           Whether or not any errors occurred.
			 * @param array $old_values       Array of original values before updated.
			 * @param array $new_values       Array of newly saved values after update.
			 */
			do_action( 'bb_xprofile_error_on_updated_profile', bboss_displayed_user_id(), $posted_field_ids, $errors, $old_values, $new_values );
		}

		// Check the social field error and remove it to save.
		if ( ! empty( $errors ) && ! empty( $social_fields_validation ) ) {
			$social_posted_id = 0;
			foreach ( $social_fields_validation as $field_id => $message ) {
				$field = new BBoss_XProfile_Field( $field_id );
				if ( 'socialnetworks' === $field->type && ! empty( $_POST[ 'field_' . $field_id ] ) ) {
					$providers = array_keys( $message );
					if ( ! empty( $providers ) ) {
						foreach ( $providers as $provider ) {
							// If any provider has error then remove it from post request.
							if ( isset( $_POST[ 'field_' . $field_id ][ $provider ] ) ) {
								unset( $_POST[ 'field_' . $field_id ][ $provider ] );
							}
						}
					}
					$social_posted_id = $field_id;
					break;
				}
			}

			// Save other social fields.
			if ( ! empty( $social_posted_id ) && isset( $_POST[ 'field_' . $social_posted_id ] ) && count( $social_fields_validation ) <= 1 ) {
				bboss_xprofile_save_fields( $posted_field_ids, $is_required );
			}
		}

		// Required fields error.
		if ( ! empty( $errors ) && ! empty( $is_required_fields_error ) ) {
			if ( count( $is_required_fields_error ) > 1 ) {
				$validations[] = __( 'Please fill in all required fields, and save your changes again.', 'buddyboss' );
			} else {
				/* translators: %s: comma-separated list of required field names. */
				$validations[] = sprintf( __( '%s is required and not allowed to be empty.', 'buddyboss' ), implode( ', ', $is_required_fields_error ) );
			}
		}

		// There are validation errors.
		if ( ! empty( $errors ) && $validations ) {

			// Add validation messages all together.
			bboss_core_add_message( implode( "\n", $validations ), 'error' );
		} else {

			// Reset the errors var.
			$errors = bboss_xprofile_save_fields( $posted_field_ids, $is_required );

			// Set the feedback messages.
			if ( ! empty( $errors ) ) {
				bboss_core_add_message( __( 'There was a problem updating some of your profile information. Please try again.', 'buddyboss' ), 'error' );
			} else {
				bboss_core_add_message( __( 'Changes saved.', 'buddyboss' ) );
			}
		}

		// Redirect back to the edit screen to display the updates and message.
		bboss_core_redirect( trailingslashit( bboss_displayed_user_domain() . bboss_get_profile_slug() . '/edit/group/' . bboss_action_variable( 1 ) ) );
	}

	/**
	 * Fires right before the loading of the XProfile edit screen template file.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'xprofile_screen_edit_profile' );

	/**
	 * Filters the template to load for the XProfile edit screen.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param string $template Path to the XProfile edit template to load.
	 */
	bboss_core_load_template( apply_filters( 'xprofile_template_edit_profile', 'members/single/home' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_screen_edit_profile' ) && ! function_exists( 'xprofile_screen_edit_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_screen_edit_profile()}.
	 *
	 * @deprecated Use bboss_xprofile_screen_edit_profile() instead.
	 */
	function xprofile_screen_edit_profile() {
		return bboss_xprofile_screen_edit_profile();
	}
}
// @bbwt-com-end compat-layer

