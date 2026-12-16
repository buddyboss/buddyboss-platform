<?php
/**
 * Recaptcha integration actions.
 *
 * @since   BuddyBoss 2.5.60
 * @package BuddyBoss\Recaptcha
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action( bboss_ajax_action_hook( 'bb_recaptcha_verification_admin_settings' ), 'bb_recaptcha_verification_admin_settings' );
add_action( 'login_form', 'bb_recaptcha_login', 99 );
add_filter( 'login_form_middle', 'bb_recaptcha_wp_login_form', 99 );
add_action( 'lostpassword_form', 'bb_recaptcha_lost_password' );
add_action( 'lostpassword_post', 'bb_recaptcha_validate_lost_password', 10, 2 );
add_action( 'bp_before_registration_submit_buttons', 'bb_recaptcha_registration' );
add_action( 'bp_signup_validate', 'bb_recaptcha_validate_registration' );
add_action( 'bb_before_activate_submit_buttons', 'bb_recaptcha_activate_form' );

/**
 * Handles AJAX request for reCAPTCHA verification in admin settings.
 *
 * @sicne BuddyBoss 2.5.60
 */
function bboss_recaptcha_verification_admin_settings() {

	$nonce = bboss_filter_input_string( INPUT_POST, 'nonce' );
	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'bb-recaptcha-verification' ) ) {
		wp_send_json_error(
			array(
				'code'    => 403,
				'message' => esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' ),
			)
		);
	}

	// This handler saves the site-wide reCAPTCHA settings, so only site admins may run it.
	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error(
			array(
				'code'    => 403,
				'message' => esc_html__( 'Sorry, you are not allowed to do that.', 'buddyboss' ),
			)
		);
	}

	$selected_version = bboss_filter_input_string( INPUT_POST, 'selected_version' );
	$site_key         = bboss_filter_input_string( INPUT_POST, 'site_key' );
	$secret_key       = bboss_filter_input_string( INPUT_POST, 'secret_key' );
	$captcha_response = bboss_filter_input_string( INPUT_POST, 'captcha_response' );
	$v2_option        = bboss_filter_input_string( INPUT_POST, 'v2_option' );

	// Fetch settings data.
	$settings = bboss_recaptcha_options();
	$settings = ! empty( $settings ) ? $settings : array();

	$connection_status = 'not_connected';
	$data              = '';
	if ( ! empty( $selected_version ) ) {
		if ( empty( $captcha_response ) ) {
			$data = '<img src="' . bboss_recaptcha_integration_url( 'assets/images/error.png' ) . '" alt="" class="recaptcha-status-icon" />
					<p>' . __( 'reCAPTCHA verification failed, please try again', 'buddyboss' ) . '</p>';
		} else {
			$response = bboss_get_google_recaptcha_api_response( $secret_key, $captcha_response );
			if ( $response && ! empty( $response['success'] ) ) {
				$connection_status = 'connected';
				$data              = '<img src="' . bboss_recaptcha_integration_url( 'assets/images/success.png' ) . '" alt="" class="recaptcha-status-icon" />
					<p>' . __( 'reCAPTCHA verification was successful', 'buddyboss' ) . '</p>';
			} else {
				$data = '<img src="' . bboss_recaptcha_integration_url( 'assets/images/error.png' ) . '" alt="" class="recaptcha-status-icon" />
					<p>' . __( 'reCAPTCHA verification failed, please try again', 'buddyboss' ) . '</p>';
			}
		}
	}

	// Store verification data.
	$settings['recaptcha_version'] = $selected_version;
	$settings['site_key']          = $site_key;
	$settings['secret_key']        = $secret_key;
	$settings['connection_status'] = $connection_status;
	$settings['v2_option']         = $v2_option;
	bboss_update_option( 'bb_recaptcha', $settings );
	if ( 'not_connected' === $connection_status ) {
		wp_send_json_error( $data );
	}
	wp_send_json_success( $data );
	exit();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_verification_admin_settings' ) && ! function_exists( 'bb_recaptcha_verification_admin_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_verification_admin_settings()}.
	 *
	 * @deprecated Use bboss_recaptcha_verification_admin_settings() instead.
	 */
	function bb_recaptcha_verification_admin_settings() {
		return bboss_recaptcha_verification_admin_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays the reCAPTCHA on the login form.
 *
 * @sicne BuddyBoss 2.5.60
 */
function bboss_recaptcha_login() {
	$enable_for_login = bboss_recaptcha_is_enabled( 'bb_login' );
	if ( $enable_for_login ) {
		bboss_recaptcha_display( 'bb_login' );

		add_action( 'login_footer', 'bb_recaptcha_add_scripts_login_footer' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_login' ) && ! function_exists( 'bb_recaptcha_login' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_login()}.
	 *
	 * @deprecated Use bboss_recaptcha_login() instead.
	 */
	function bb_recaptcha_login() {
		return bboss_recaptcha_login();
	}
}
// @bbwt-com-end compat-layer


/**
 * Injects the reCAPTCHA widget into front-end login forms rendered by
 * wp_login_form().
 *
 * The core `login_form` action only fires on wp-login.php, so themes/plugins that
 * embed a login form via wp_login_form() would otherwise carry no reCAPTCHA field
 * and be rejected by the (fail-closed) login validator. Hooking the
 * `login_form_middle` filter injects the same widget/token into those forms so
 * they are protected rather than broken. bboss_recaptcha_display() self-gates on the
 * connection status, IP exclusion and bypass URL.
 *
 * @since BuddyBoss 3.4.2
 *
 * @param string $content Markup injected in the middle of wp_login_form().
 *
 * @return string Content with the reCAPTCHA widget appended when enabled.
 */
function bboss_recaptcha_wp_login_form( $content ) {
	if (
		! bboss_recaptcha_is_enabled( 'bb_login' ) ||
		'connected' !== bboss_recaptcha_connection_status()
	) {
		return $content;
	}

	ob_start();
	bboss_recaptcha_display( 'bb_login' );
	$widget = ob_get_clean();

	// bb_recaptcha_display() prints nothing when the widget is not actually
	// rendered (e.g. the current IP is excluded). In that case there is no
	// script to enqueue, so leave the form untouched.
	if ( '' === trim( $widget ) ) {
		return $content;
	}

	$content .= $widget;

	// Enqueue the reCAPTCHA scripts in the site footer (registered by display()).
	add_action( 'wp_footer', 'bb_recaptcha_add_scripts_login_footer' );

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_wp_login_form' ) && ! function_exists( 'bb_recaptcha_wp_login_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_wp_login_form()}.
	 *
	 * @deprecated Use bboss_recaptcha_wp_login_form() instead.
	 */
	function bb_recaptcha_wp_login_form( $content ) {
		return bboss_recaptcha_wp_login_form( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays reCAPTCHA on the lost password form if enabled.
 *
 * @since BuddyBoss 2.5.60
 */
function bboss_recaptcha_lost_password() {
	$enable_for_lost_password = bboss_recaptcha_is_enabled( 'bb_lost_password' );
	if ( $enable_for_lost_password ) {
		bboss_recaptcha_display( 'bb_lost_password' );

		add_action( 'login_footer', 'bb_recaptcha_add_scripts_login_footer' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_lost_password' ) && ! function_exists( 'bb_recaptcha_lost_password' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_lost_password()}.
	 *
	 * @deprecated Use bboss_recaptcha_lost_password() instead.
	 */
	function bb_recaptcha_lost_password() {
		return bboss_recaptcha_lost_password();
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate recaptcha for a lost password form.
 *
 * @since  BuddyBoss 2.5.60
 * @since  BuddyBoss 3.7.0 Added the `$user_data` parameter and skip admin-initiated resets.
 *
 * @param WP_Error      $errors    A WP_Error object containing any errors generated
 *                                 by using invalid credentials.
 * @param WP_User|false $user_data WP_User object if found, false if the user does not exist.
 *
 * @return WP_Error $errors A WP_Error object containing any errors generated
 *                  by using invalid credentials.
 */
function bboss_recaptcha_validate_lost_password( $errors, $user_data = false ) {
	/**
	 * Filters whether reCAPTCHA validation should be bypassed for the
	 * current request. Default: true on REST requests, false otherwise.
	 *
	 * Documented here; also fires in:
	 *   - bboss-recaptcha-actions.php (registration validator)
	 *   - bboss-recaptcha-filters.php (login + activate validators)
	 *
	 * Each validator dispatches the filter independently so subscribers
	 * can return per-validator decisions if they want.
	 *
	 * @since BuddyBoss 2.5.60
	 *
	 * @param bool $bypass Default: bboss_is_rest().
	 */
	if ( apply_filters( 'bb_recaptcha_rest_api_bypass', bboss_is_rest() ) ) {
		return $errors;
	}

	/*
	 * Bypass a reset sent from wp-admin by a logged-in user for another account
	 * they can edit: Users → "Send password reset" (row and bulk) and user-edit.php
	 * "Send Reset Link" (admin-ajax). These never render the widget. WordPress
	 * offers these tools for other accounts only, so self-service and logged-out
	 * requests, including admin-ajax ones, stay protected. is_admin() keeps the
	 * wp-login.php form, which has no nonce, verified even for a logged-in admin,
	 * so a cross-site POST cannot skip the check on the admin's cookie.
	 */
	if (
		is_admin() &&
		$user_data instanceof WP_User &&
		is_user_logged_in() &&
		get_current_user_id() !== $user_data->ID &&
		current_user_can( 'edit_user', $user_data->ID )
	) {
		return $errors;
	}

	$verified = bboss_recaptcha_connection_status();

	// If connection not verified and not enable for lost password then allow to reset password.
	if (
		empty( $verified ) ||
		'connected' !== $verified ||
		! bboss_recaptcha_is_enabled( 'bb_lost_password' )
	) {
		return $errors;
	}

	$captcha = bboss_recaptcha_verification_front( 'bb_lost_password' );
	if ( is_wp_error( $captcha ) ) {
		$errors->add( 'bb_recaptcha', $captcha->get_error_message() );
	}

	return $errors;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_validate_lost_password' ) && ! function_exists( 'bb_recaptcha_validate_lost_password' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_validate_lost_password()}.
	 *
	 * @deprecated Use bboss_recaptcha_validate_lost_password() instead.
	 */
	function bb_recaptcha_validate_lost_password( $errors, $user_data = false ) {
		return bboss_recaptcha_validate_lost_password( $errors, $user_data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays reCAPTCHA on the registration form if enabled.
 *
 * @since BuddyBoss 2.5.60
 */
function bboss_recaptcha_registration() {
	$enable_for_register = bboss_recaptcha_is_enabled( 'bb_register' );
	if ( $enable_for_register ) {
		do_action( 'bp_recaptcha_register_errors' );

		bboss_recaptcha_display( 'bb_register' );

		add_action( 'wp_footer', 'bb_recaptcha_add_scripts_login_footer' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_registration' ) && ! function_exists( 'bb_recaptcha_registration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_registration()}.
	 *
	 * @deprecated Use bboss_recaptcha_registration() instead.
	 */
	function bb_recaptcha_registration() {
		return bboss_recaptcha_registration();
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate recaptcha for a registration form.
 *
 * @since BuddyBoss 2.5.60
 */
function bboss_recaptcha_validate_registration() {
	$verified = bboss_recaptcha_connection_status();

	// If connection verified and enable for register, then allow to do register.
	if (
		! apply_filters( 'bb_recaptcha_rest_api_bypass', bboss_is_rest() ) && // Bypass recaptcha.
		! empty( $verified ) &&
		'connected' === $verified &&
		bboss_recaptcha_is_enabled( 'bb_register' )
	) {
		$captcha = bboss_recaptcha_verification_front( 'bb_register' );
		if ( is_wp_error( $captcha ) ) {
			global $bp;
			$error_message                            = '<div class="bb-recaptcha-register error">' . $captcha->get_error_message() . '</div>';
			$bp->signup->errors['recaptcha_register'] = $error_message;
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_validate_registration' ) && ! function_exists( 'bb_recaptcha_validate_registration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_validate_registration()}.
	 *
	 * @deprecated Use bboss_recaptcha_validate_registration() instead.
	 */
	function bb_recaptcha_validate_registration() {
		return bboss_recaptcha_validate_registration();
	}
}
// @bbwt-com-end compat-layer


/**
 * Displays reCAPTCHA on the account activation form if enabled.
 *
 * @since BuddyBoss 2.5.60
 */
function bboss_recaptcha_activate_form() {
	$enable_for_bb_activate = bboss_recaptcha_is_enabled( 'bb_activate' );
	if ( $enable_for_bb_activate ) {
		bboss_recaptcha_display( 'bb_activate' );

		add_action( 'wp_footer', 'bb_recaptcha_add_scripts_login_footer' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_activate_form' ) && ! function_exists( 'bb_recaptcha_activate_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_activate_form()}.
	 *
	 * @deprecated Use bboss_recaptcha_activate_form() instead.
	 */
	function bb_recaptcha_activate_form() {
		return bboss_recaptcha_activate_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue scripts for recaptcha.
 *
 * @since BuddyBoss 2.5.60
 *
 * @return void
 */
function bboss_recaptcha_add_scripts_login_footer() {
	wp_enqueue_script( 'bb-recaptcha' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_recaptcha_add_scripts_login_footer' ) && ! function_exists( 'bb_recaptcha_add_scripts_login_footer' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_recaptcha_add_scripts_login_footer()}.
	 *
	 * @deprecated Use bboss_recaptcha_add_scripts_login_footer() instead.
	 */
	function bb_recaptcha_add_scripts_login_footer() {
		return bboss_recaptcha_add_scripts_login_footer();
	}
}
// @bbwt-com-end compat-layer

