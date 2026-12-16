<?php
/**
 * AJAX action hook names.
 *
 * Loaded before every other file of the plugin, so any file can register its AJAX actions
 * through bboss_ajax_action_hook().
 *
 * @package BuddyBoss\Core
 * @since BuddyBoss [BBVERSION]
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prefix of the AJAX actions the plugin registers from a list of names.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return string Prefix, an empty string when the actions keep the name the scripts send.
 */
function bboss_ajax_action_prefix() {

	/**
	 * Filters the prefix of the AJAX actions the plugin registers from a list of names.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param string $prefix Prefix placed before the action name in the hook name.
	 */
	return (string) apply_filters( 'bb_ajax_action_prefix', 'bboss_' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_action_prefix' ) && ! function_exists( 'bb_ajax_action_prefix' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_action_prefix()}.
	 *
	 * @deprecated Use bboss_ajax_action_prefix() instead.
	 */
	function bb_ajax_action_prefix() {
		return bboss_ajax_action_prefix();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-start legacy-ajax-actions
add_filter( 'bb_ajax_action_prefix', '__return_empty_string' );
// @bbwt-com-end legacy-ajax-actions

/**
 * Hook name of an AJAX action the plugin registers from a list of names.
 *
 * With a prefix the hook is `wp_ajax_{prefix}{action}`: the name is recorded so a request that
 * sends the action without the prefix reaches it (see bboss_ajax_route_request_action()).
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $action   Action name as the scripts send it.
 * @param bool   $nopriv   Optional. True for the hook of logged-out requests. Default false.
 * @param bool   $register Optional. False to look the hook name up only: an action that was not
 *                         registered through this function keeps its own hook name. Default true.
 *
 * @return string Hook name.
 */
function bboss_ajax_action_hook( $action, $nopriv = false, $register = true ) {
	static $registered = array();

	$base   = $nopriv ? 'wp_ajax_nopriv_' : 'wp_ajax_';
	$prefix = bboss_ajax_action_prefix();

	if ( '' === $prefix ) {
		return $base . $action;
	}

	if ( ! $register ) {
		return isset( $registered[ $action ] ) ? $base . $prefix . $action : $base . $action;
	}

	if ( ! isset( $registered[ $action ][ $base ] ) ) {
		$registered[ $action ][ $base ] = true;

		// Before the handler runs, the request gets back the action name the scripts sent.
		add_action( $base . $prefix . $action, 'bb_ajax_restore_request_action', 0 );
	}

	return $base . $prefix . $action;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_action_hook' ) && ! function_exists( 'bb_ajax_action_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_action_hook()}.
	 *
	 * @deprecated Use bboss_ajax_action_hook() instead.
	 */
	function bb_ajax_action_hook( $action, $nopriv = false, $register = true ) {
		return bboss_ajax_action_hook( $action, $nopriv, $register );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends a request for one of the plugin's listed AJAX actions to its prefixed hook.
 *
 * Runs last on `admin_init`, which admin-ajax.php fires right before it reads the action. Nothing
 * is changed when the prefix is empty, when the action is not one registered through
 * bboss_ajax_action_hook(), or when something else already answers the name as it was sent.
 *
 * @since BuddyBoss [BBVERSION]
 */
function bboss_ajax_route_request_action() {
	$prefix = bboss_ajax_action_prefix();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks the hook; each handler checks its own nonce.
	if ( '' === $prefix || ! wp_doing_ajax() || empty( $_REQUEST['action'] ) || ! is_string( $_REQUEST['action'] ) ) {
		return;
	}

	$action = sanitize_text_field( wp_unslash( $_REQUEST['action'] ) );
	$nopriv = ! is_user_logged_in();
	$sent   = ( $nopriv ? 'wp_ajax_nopriv_' : 'wp_ajax_' ) . $action;

	if ( bboss_ajax_action_hook( $action, $nopriv, false ) === $sent || has_action( $sent ) ) {
		return;
	}

	$_REQUEST['action'] = $prefix . $action;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_route_request_action' ) && ! function_exists( 'bb_ajax_route_request_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_route_request_action()}.
	 *
	 * @deprecated Use bboss_ajax_route_request_action() instead.
	 */
	function bb_ajax_route_request_action() {
		return bboss_ajax_route_request_action();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_init', 'bb_ajax_route_request_action', PHP_INT_MAX );

/**
 * Gives the request back the action name the scripts sent, before a prefixed handler runs.
 *
 * The handlers and the code they call compare the posted action with the names of the list, so
 * they must not see the prefix.
 *
 * @since BuddyBoss [BBVERSION]
 */
function bboss_ajax_restore_request_action() {
	$prefix = bboss_ajax_action_prefix();
	$hook   = current_action();
	$base   = 0 === strpos( $hook, 'wp_ajax_nopriv_' ) ? 'wp_ajax_nopriv_' : 'wp_ajax_';

	if ( '' === $prefix || 0 !== strpos( $hook, $base . $prefix ) ) {
		return;
	}

	$action = substr( $hook, strlen( $base . $prefix ) );

	// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- sets the name of the running action; each handler checks its own nonce.
	$_REQUEST['action'] = $action;

	if ( isset( $_POST['action'] ) ) {
		$_POST['action'] = $action;
	}

	if ( isset( $_GET['action'] ) ) {
		$_GET['action'] = $action;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ajax_restore_request_action' ) && ! function_exists( 'bb_ajax_restore_request_action' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ajax_restore_request_action()}.
	 *
	 * @deprecated Use bboss_ajax_restore_request_action() instead.
	 */
	function bb_ajax_restore_request_action() {
		return bboss_ajax_restore_request_action();
	}
}
// @bbwt-com-end compat-layer

