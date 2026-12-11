<?php
/**
 * Members: Activate screen handler
 *
 * @package BuddyBoss\Members\Screens
 * @since BuddyPress 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Handle the loading of the Activate screen.
 *
 * @since BuddyPress 1.1.0
 */
function bboss_core_screen_activation() {

	// Bail if not viewing the activation page.
	if ( ! bboss_is_current_component( 'activate' ) ) {
		return false;
	}

	// If the user is already logged in, redirect away from here.
	if ( is_user_logged_in() ) {

		// If activation page is also front page, set to members directory to
		// avoid an infinite loop. Otherwise, set to root domain.
		$redirect_to = bboss_is_component_front_page( 'activate' )
			? bboss_get_members_directory_permalink()
			: bboss_get_root_domain();

		// Trailing slash it, as we expect these URL's to be.
		$redirect_to = trailingslashit( $redirect_to );

		/**
		 * Filters the URL to redirect logged in users to when visiting activation page.
		 *
		 * @since BuddyPress 1.9.0
		 *
		 * @param string $redirect_to URL to redirect user to.
		 */
		$redirect_to = apply_filters( 'bp_loggedin_activate_page_redirect_to', $redirect_to );

		// Redirect away from the activation page.
		bboss_core_redirect( $redirect_to );
	}

	// Get BuddyPress.
	$bp = bboss();

	/**
	 * Filters the template to load for the Member activation page screen.
	 *
	 * @since BuddyPress 1.1.1
	 *
	 * @param string $value Path to the Member activation template to load.
	 */
	bboss_core_load_template( apply_filters( 'bp_core_template_activate', array( 'activate', 'registration/activate' ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_screen_activation' ) && ! function_exists( 'bp_core_screen_activation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_screen_activation()}.
	 *
	 * @deprecated Use bboss_core_screen_activation() instead.
	 */
	function bp_core_screen_activation() {
		return bboss_core_screen_activation();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_screens', 'bp_core_screen_activation' );


/**
 * Catches and processes account activation requests.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_members_action_activate_account() {
	if ( ! bboss_is_current_component( 'activate' ) ) {
		return;
	}

	if ( is_user_logged_in() ) {
		return;
	}

	if ( ! empty( $_POST['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- account activation by a logged-out visitor from the emailed link or the activation form; the activation key is the secret and the link cannot carry a nonce.
		$key = sanitize_text_field( wp_unslash( $_POST['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- account activation by a logged-out visitor from the emailed link or the activation form; the activation key is the secret and the link cannot carry a nonce.

		// Backward compatibility with templates using `method="get"` in their activation forms.
	} elseif ( ! empty( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- account activation by a logged-out visitor from the emailed link; the activation key is the secret and the link cannot carry a nonce.
		$key = sanitize_text_field( wp_unslash( $_GET['key'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- account activation by a logged-out visitor from the emailed link; the activation key is the secret and the link cannot carry a nonce.
	}

	if ( empty( $key ) ) {
		return;
	}

	$bp = bboss();

	/**
	 * Filters the activation signup.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param bool|int $value Value returned by activation.
	 *                        Integer on success, boolean on failure.
	 */
	$user = apply_filters( 'bp_core_activate_account', bboss_core_activate_signup( $key ) );

	// If there were errors, add a message and redirect.
	if ( ! empty( $user->errors ) ) {
		bboss_core_add_message( $user->get_error_message(), 'error' );
		bboss_core_redirect( trailingslashit( bboss_get_root_domain() . '/' . $bp->pages->activate->slug ) );
	}

	bboss_core_add_message( __( 'Your account is now active!', 'buddyboss' ) );
	bboss_core_redirect( add_query_arg( 'activated', '1', bboss_get_activation_page() ) );

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_action_activate_account' ) && ! function_exists( 'bp_members_action_activate_account' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_action_activate_account()}.
	 *
	 * @deprecated Use bboss_members_action_activate_account() instead.
	 */
	function bp_members_action_activate_account() {
		return bboss_members_action_activate_account();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_actions', 'bp_members_action_activate_account' );
