<?php
/**
 * Members: Register screen handler
 *
 * @package BuddyBoss\Members\Screens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of the signup screen.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_screen_signup() {
	$bp = bboss();

	if ( ! bboss_is_current_component( 'register' ) || bboss_current_action() ) {
		return;
	}

	$allow_custom_registration = bboss_allow_custom_registration();
	if ( $allow_custom_registration && '' !== bboss_custom_register_page_url() ) {

		// Check it's not a Email Invites
		if ( bboss_is_active( 'invites' ) && isset( $_GET ) && isset( $_GET['bp-invites'] ) && 'accept-member-invitation' === $_GET['bp-invites'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only redirects an invitation link to the custom registration page.
			if ( wp_parse_url( bboss_custom_register_page_url(), PHP_URL_QUERY ) ) {
				$email   = isset( $_GET ) && isset( $_GET['email'] ) ? bboss_sanitize_posted_content( $_GET['email'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the value is only passed on in the redirect URL, which bp_core_redirect() sends through wp_safe_redirect().
				$inviter = isset( $_GET ) && isset( $_GET['inviter'] ) ? sanitize_text_field( wp_unslash( $_GET['inviter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the value is only passed on in the redirect URL, which bp_core_redirect() sends through wp_safe_redirect().
				$url = bboss_custom_register_page_url() . '&bp-invites=accept-member-invitation&email=' . $email . '&inviter=' .$inviter . '&user_email=' . $email;
			} else {
				$email   = isset( $_GET ) && isset( $_GET['email'] ) ? bboss_sanitize_posted_content( $_GET['email'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the value is only passed on in the redirect URL, which bp_core_redirect() sends through wp_safe_redirect().
				$inviter = isset( $_GET ) && isset( $_GET['inviter'] ) ? sanitize_text_field( wp_unslash( $_GET['inviter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only request; the value is only passed on in the redirect URL, which bp_core_redirect() sends through wp_safe_redirect().
				$url = bboss_custom_register_page_url() . '?bp-invites=accept-member-invitation&email=' . $email . '&inviter=' .$inviter . '&user_email=' . $email;
			}
			bboss_core_redirect( $url );
			return;
		} else {
			bboss_core_redirect( bboss_custom_register_page_url() );
			return;
		}
	}

	// Not a directory.
	bboss_update_is_directory( false, 'register' );

	// If the user is logged in, redirect away from here.
	if ( is_user_logged_in() ) {

		$redirect_to = bboss_is_component_front_page( 'register' )
			? bboss_get_members_directory_permalink()
			: bboss_get_root_domain();

		/**
		 * Filters the URL to redirect logged in users to when visiting registration page.
		 *
		 * @since BuddyPress 1.5.1
		 *
		 * @param string $redirect_to URL to redirect user to.
		 */
		bboss_core_redirect( apply_filters( 'bp_loggedin_register_page_redirect_to', $redirect_to ) );

		return;
	}

	$bp->signup->step = 'request-details';

	if ( ! bboss_get_signup_allowed() ) {
		$bp->signup->step = 'registration-disabled';

		// If the signup page is submitted, validate and save.
	} elseif ( isset( $_POST['signup_submit'] ) && bboss_verify_nonce_request( 'bp_new_signup' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked on this line with bp_verify_nonce_request( 'bp_new_signup' ).

		/**
		 * Fires before the validation of a new signup.
		 *
		 * @since BuddyPress 2.0.0
		 */
		do_action( 'bp_signup_pre_validate' );

		// Check the base account details for problems.
		$account_details = bboss_core_validate_user_signup( bboss_get_signup_username_value(), bboss_get_signup_email_value() );

		$email_opt    = function_exists( 'bboss_register_confirm_email' ) && true === bboss_register_confirm_email() ? true : false;
		$password_opt = function_exists( 'bboss_register_confirm_password' ) && true === bboss_register_confirm_password() ? true : false;

		// If there are errors with account details, set them for display.
		if ( ! empty( $account_details['errors']->errors['user_name'] ) ) {
			$nickname_field                        = 'field_' . bboss_xprofile_nickname_field_id();
			$bp->signup->errors[ $nickname_field ] = $account_details['errors']->errors['user_name'][0];
		}

		if ( ! empty( $account_details['errors']->errors['user_email'] ) ) {
			$bp->signup->errors['signup_email'] = $account_details['errors']->errors['user_email'][0];
		}

		// Check that both password fields are filled in.
		if ( empty( $_POST['signup_password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
			$bp->signup->errors['signup_password'] = __( 'Please make sure to enter your password.', 'buddyboss' );
		}

		// if email opt enabled.
		if ( true === $email_opt ) {

			// Check that both password fields are filled in.
			if ( empty( $_POST['signup_email'] ) || empty( $_POST['signup_email_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
				$bp->signup->errors['signup_email'] = __( 'Please make sure to enter your email twice.', 'buddyboss' );
			}

			// Check that the passwords match.
			if ( ( ! empty( $_POST['signup_email'] ) && ! empty( $_POST['signup_email_confirm'] ) ) && strcasecmp( bboss_sanitize_posted_content( $_POST['signup_email'] ), bboss_sanitize_posted_content( $_POST['signup_email_confirm'] ) ) !== 0 ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the two addresses are only compared with each other.
				$bp->signup->errors['signup_email'] = __( 'The emails entered do not match.', 'buddyboss' );
			}
		}

		// if password opt enabled.
		if ( true === $password_opt ) {

			// Check that both password fields are filled in.
			if ( empty( $_POST['signup_password'] ) || empty( $_POST['signup_password_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
				$bp->signup->errors['signup_password'] = __( 'Please make sure to enter your password twice.', 'buddyboss' );
			}

			// Check that the passwords match.
			if ( ( ! empty( $_POST['signup_password'] ) && ! empty( $_POST['signup_password_confirm'] ) ) && $_POST['signup_password'] != $_POST['signup_password_confirm'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
				$bp->signup->errors['signup_password'] = __( 'The passwords entered do not match.', 'buddyboss' );
			}
		}

		$bp->signup->username = bboss_get_signup_username_value();
		$bp->signup->email    = bboss_get_signup_email_value();

		// Now we've checked account details, we can check profile information.
		if ( bboss_is_active( 'xprofile' ) ) {

			// Make sure hidden field is passed and populated.
			if ( isset( $_POST['signup_profile_field_ids'] ) && ! empty( $_POST['signup_profile_field_ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.

				// Let's compact any profile field info into an array.
				$profile_field_ids = wp_parse_id_list( wp_unslash( $_POST['signup_profile_field_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.

				// Loop through the posted fields formatting any datebox values then validate the field.
				foreach ( (array) $profile_field_ids as $field_id ) {
					bboss_xprofile_maybe_format_datebox_post_data( $field_id );

					// Trim post fields.
					if ( isset( $_POST[ 'field_' . $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
						if ( is_array( $_POST[ 'field_' . $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
							$_POST[ 'field_' . $field_id ] = array_map( 'trim', map_deep( $_POST[ 'field_' . $field_id ], 'bboss_sanitize_posted_content' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the profile field value is kept as submitted and sanitised by xprofile_set_field_data() when it is saved.
						} else {
							$_POST[ 'field_' . $field_id ] = trim( bboss_sanitize_posted_content( $_POST[ 'field_' . $field_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the profile field value is kept as submitted and sanitised by xprofile_set_field_data() when it is saved.
						}
					}

					// Create errors for required fields without values.
					if ( bboss_xprofile_check_is_required_field( $field_id ) && empty( $_POST[ 'field_' . $field_id ] ) && ! bboss_current_user_can( 'bp_moderate' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
						$bp->signup->errors[ 'field_' . $field_id ] = sprintf(
							'<div class="bp-messages bp-feedback error">
								<span class="bp-icon" aria-hidden="true"></span>
								<p>%s</p>
							</div>',
							__( 'This is a required field.', 'buddyboss' )
						);
					} else {
						// Validate xprofile.
						if ( isset( $_POST[ 'field_' . $field_id ] ) && $message = bboss_xprofile_validate_field( $field_id, map_deep( $_POST[ 'field_' . $field_id ], 'bboss_sanitize_posted_content' ), '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the value is only validated here by the xprofile_validate_field filters.
							if ( is_array( $message ) ) {
								$message = implode( '<br>', $message ) . '</br>';
							}
							$bp->signup->errors[ 'field_' . $field_id ] = sprintf(
								'<div class="bp-messages bp-feedback error">
								<span class="bp-icon" aria-hidden="true"></span>
								<p>%s</p>
							</div>',
								$message
							);
						}
					}

					/*
					 * Reject a Profile Type that is not actually offered on the registration
					 * form. The hidden signup_profile_field_ids and field_<id> values are
					 * attacker-controllable, so a Profile Type not shown in the registration
					 * dropdown could otherwise be submitted and, via its WP role mapping,
					 * assigned at activation. The activation-time gate in
					 * bp_assign_default_member_type_to_activate_user() remains as a backstop
					 * for any path that bypasses this validation.
					 */
					// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Registration is a public form processed without a nonce by design; the value is rejected outright when it is an array and otherwise passed through absint() below.
					$bb_submitted_member_type = isset( $_POST[ 'field_' . $field_id ] ) ? map_deep( wp_unslash( $_POST[ 'field_' . $field_id ] ), 'bboss_sanitize_posted_content' ) : '';
					if (
						// Guard against the memoized 0 this helper returns when no membertypes
						// field exists, which would otherwise match a posted field id of "0".
						bboss_get_xprofile_member_type_field_id() > 0
						&& (int) bboss_get_xprofile_member_type_field_id() === (int) $field_id
						&& ! empty( $bb_submitted_member_type )
						&& ! bboss_current_user_can( 'bp_moderate' )
						&& (
							// An array is never a valid single-select submission; reject it
							// (rather than skip validation) and short-circuit absint() so it
							// is not called on an array.
							is_array( $bb_submitted_member_type )
							|| ! bboss_is_member_type_allowed_on_registration( absint( $bb_submitted_member_type ) )
						)
					) {
						$bp->signup->errors[ 'field_' . $field_id ] = sprintf(
							'<div class="bp-messages bp-feedback error">
								<span class="bp-icon" aria-hidden="true"></span>
								<p>%s</p>
							</div>',
							__( 'Please select a valid profile type.', 'buddyboss' )
						);
					}
				}

				// This situation doesn't naturally occur so bounce to website root.
			} else {
				bboss_core_redirect( bboss_get_root_domain() );
			}
		}

		// Finally, let's check the blog details, if the user wants a blog and blog creation is enabled.
		if ( isset( $_POST['signup_with_blog'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
			$active_signup = bboss_core_get_root_option( 'registration' );

			if ( 'blog' == $active_signup || 'all' == $active_signup ) {
				$blog_details = bboss_core_validate_blog_signup( isset( $_POST['signup_blog_url'] ) ? bboss_sanitize_posted_content( $_POST['signup_blog_url'] ) : null, isset( $_POST['signup_blog_title'] ) ? bboss_sanitize_posted_content( $_POST['signup_blog_title'] ) : null ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the site name and title are validated by wpmu_validate_blog_signup().

				// If there are errors with blog details, set them for display.
				if ( ! empty( $blog_details['errors']->errors['blogname'] ) ) {
					$bp->signup->errors['signup_blog_url'] = $blog_details['errors']->errors['blogname'][0];
				}

				if ( ! empty( $blog_details['errors']->errors['blog_title'] ) ) {
					$bp->signup->errors['signup_blog_title'] = $blog_details['errors']->errors['blog_title'][0];
				}
			}
		}

		/**
		 * Fires after the validation of a new signup.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_signup_validate' );

		// Adding error message for the legal agreement checkbox.
		if ( true === bboss_register_legal_agreement() && empty( $_POST['legal_agreement'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
			$bp->signup->errors['legal_agreement'] = __( 'This is a required field.', 'buddyboss' );
		}

		// Add any errors to the action for the field in the template for display.
		if ( ! empty( $bp->signup->errors ) ) {
			foreach ( (array) $bp->signup->errors as $fieldname => $error_message ) {
				/**
				 * Filters the error message in the loop.
				 *
				 * @since BuddyPress 1.5.0
				 *
				 * @param string $value Error message wrapped in html.
				 */
				add_action(
					'bp_' . $fieldname . '_errors',
					function() use ( $error_message ) {
						echo wp_kses_post( apply_filters( 'bp_members_signup_error_message', '<div class="error">' . $error_message . '</div>' ) );
					}
				);
			}
		} else {
			$bp->signup->step = 'save-details';

			// No errors! Let's register those deets.
			$active_signup = bboss_core_get_root_option( 'registration' );

			if ( 'none' != $active_signup ) {

				// Make sure the profiles fields module is enabled.
				if ( bboss_is_active( 'xprofile' ) ) {
					// Let's compact any profile field info into usermeta.
					$profile_field_ids = wp_parse_id_list( wp_unslash( $_POST['signup_profile_field_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.

					/*
					 * Loop through the posted fields, formatting any
					 * datebox values, then add to usermeta.
					 */
					foreach ( (array) $profile_field_ids as $field_id ) {
						bboss_xprofile_maybe_format_datebox_post_data( $field_id );

						if ( ! empty( $_POST[ 'field_' . $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
							$usermeta[ 'field_' . $field_id ] = map_deep( $_POST[ 'field_' . $field_id ], 'bboss_sanitize_posted_content' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the profile field value is kept as submitted and sanitised by xprofile_set_field_data() when it is saved.
						}

						if ( ! empty( $_POST[ 'field_' . $field_id . '_visibility' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
							$usermeta[ 'field_' . $field_id . '_visibility' ] = sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field_id . '_visibility' ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; the level is checked against the allowed levels in xprofile_set_field_visibility_level() when it is saved.
						}
					}

					// Store the profile field ID's in usermeta.
					$usermeta['profile_field_ids'] = sanitize_text_field( wp_unslash( $_POST['signup_profile_field_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
				}

				// Hash and store the password.
				$usermeta['password'] = wp_hash_password( $_POST['signup_password'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; a password must not be changed by sanitising, it is only hashed here.

				// If the user decided to create a blog, save those details to usermeta.
				if ( 'blog' == $active_signup || 'all' == $active_signup ) {
					$usermeta['public'] = ( isset( $_POST['signup_blog_privacy'] ) && 'public' == $_POST['signup_blog_privacy'] ) ? true : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
				}

				/**
				 * Filters the user meta used for signup.
				 *
				 * @since BuddyPress 1.1.0
				 *
				 * @param array $usermeta Array of user meta to add to signup.
				 */
				$usermeta = apply_filters( 'bp_signup_usermeta', $usermeta );

				// Finally, sign up the user and/or blog.
				if ( isset( $_POST['signup_with_blog'] ) && is_multisite() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
					$wp_user_id = bboss_core_signup_blog(
						$blog_details['domain'],
						$blog_details['path'],
						$blog_details['blog_title'],
						bboss_get_signup_username_value(),
						bboss_get_signup_email_value(),
						$usermeta
					);
				} else {
					$wp_user_id = bboss_core_signup_user(
						bboss_get_signup_username_value(),
						$_POST['signup_password'], // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch; a password must not be changed by sanitising, it is hashed when the user is created.
						bboss_get_signup_email_value(),
						$usermeta
					);
				}

				if ( is_wp_error( $wp_user_id ) ) {
					$bp->signup->step = 'request-details';
					bboss_core_add_message( $wp_user_id->get_error_message(), 'error' );
				} else {
					if ( ! empty( $wp_user_id ) && ! is_wp_error( $wp_user_id ) && ! empty( $_POST['legal_agreement'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked with bp_verify_nonce_request( 'bp_new_signup' ) at the top of this branch.
						update_user_meta( $wp_user_id, 'bb_legal_agreement', true );
					}
					$bp->signup->step = 'completed-confirmation';
				}
			}

			/**
			 * Fires after the completion of a new signup.
			 *
			 * @since BuddyPress 1.1.0
			 */
			do_action( 'bp_complete_signup' );
		}
	}

	/**
	 * Fires right before the loading of the Member registration screen template file.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_core_screen_signup' );

	/**
	 * Filters the template to load for the Member registration page screen.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value Path to the Member registration template to load.
	 */
	bboss_core_load_template( apply_filters( 'bp_core_template_register', array( 'register', 'registration/register' ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_screen_signup' ) && ! function_exists( 'bp_core_screen_signup' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_screen_signup()}.
	 *
	 * @deprecated Use bboss_core_screen_signup() instead.
	 */
	function bp_core_screen_signup() {
		return bboss_core_screen_signup();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_screens', 'bp_core_screen_signup' );

/**
 * for check email id exist or not on ajax submit.
 *
 * @since BuddyBoss 1.2.1
 */
function bboss_signup_check_email_username() {

	$signup_username = '';
	$signup_email    = '';

	// The request is the serialized register form, which carries the form's nonce.
	// Without it nothing is looked up; the form submission validates everything again.
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'bp_new_signup' ) ) {
		wp_send_json(
			array(
				'field_id'        => bboss_xprofile_nickname_field_id(),
				'signup_email'    => $signup_email,
				'signup_username' => $signup_username,
			)
		);
	}

	$account_details = bboss_core_validate_user_signup( bboss_get_signup_username_value(), bboss_get_signup_email_value() );
	$email_opt       = function_exists( 'bboss_register_confirm_email' ) && true === bboss_register_confirm_email() ? true : false;
	$password_opt    = function_exists( 'bboss_register_confirm_password' ) && true === bboss_register_confirm_password() ? true : false;
	// If there are errors with account details, set them for display.
	if ( ! empty( $account_details['errors']->errors['user_name'] ) ) {
		$signup_username = $account_details['errors']->errors['user_name'][0];
	}

	if ( ! empty( $account_details['errors']->errors['user_email'] ) ) {
		$signup_email = $account_details['errors']->errors['user_email'][0];
	}
	// if email opt enabled.
	if ( true === $email_opt ) {

		// Check that both password fields are filled in.
		$posted_email         = isset( $_POST['signup_email'] ) ? sanitize_email( wp_unslash( $_POST['signup_email'] ) ) : '';
		$posted_email_confirm = isset( $_POST['signup_email_confirm'] ) ? sanitize_email( wp_unslash( $_POST['signup_email_confirm'] ) ) : '';

		if ( empty( $posted_email ) || empty( $posted_email_confirm ) ) {
			$signup_email = __( 'Please make sure to enter your email twice.', 'buddyboss' );
		}

		// Check that the passwords match.
		if ( ( ! empty( $posted_email ) && ! empty( $posted_email_confirm ) ) && strcasecmp( $posted_email, $posted_email_confirm ) !== 0 ) {
			$signup_email = __( 'The emails entered do not match.', 'buddyboss' );
		}
	}
	$nickname_field = 'field_' . bboss_xprofile_nickname_field_id();
	$return         = array(
		'field_id'        => bboss_xprofile_nickname_field_id(),
		'signup_email'    => $signup_email,
		'signup_username' => $signup_username,

	);

	wp_send_json( $return, true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_signup_check_email_username' ) && ! function_exists( 'bp_signup_check_email_username' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_signup_check_email_username()}.
	 *
	 * @deprecated Use bboss_signup_check_email_username() instead.
	 */
	function bp_signup_check_email_username() {
		return bboss_signup_check_email_username();
	}
}
// @bbwt-com-end compat-layer


// The prefixed action is the one the scripts post. The old name stays for pages and scripts cached before the change.
add_action( 'wp_ajax_nopriv_bboss_check_email', 'bp_signup_check_email_username' );
// @bbwt-com-start legacy-ajax-actions
add_action( 'wp_ajax_nopriv_check_email', 'bp_signup_check_email_username' );
// @bbwt-com-end legacy-ajax-actions
