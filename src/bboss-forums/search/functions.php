<?php

/**
 * Forums Search Functions
 *
 * @package BuddyBoss\Functions
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** Query *********************************************************************/

/**
 * Run the search query
 *
 * @since bbPress (r4579)
 *
 * @param mixed $new_args New arguments
 * @uses bboss_bbp_get_search_query_args() To get the search query args
 * @uses bboss_bbp_parse_args() To parse the args
 * @uses bboss_bbp_has_search_results() To make the search query
 * @return bool False if no results, otherwise if search results are there
 */
function bboss_bbp_search_query( $new_args = array() ) {

	// Existing arguments
	$query_args = bboss_bbp_get_search_query_args();

	// Merge arguments
	if ( ! empty( $new_args ) ) {
		$new_args   = bboss_bbp_parse_args( $new_args, array(), 'search_query' );
		$query_args = array_merge( $query_args, $new_args );
	}

	return bboss_bbp_has_search_results( $query_args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_search_query' ) && ! function_exists( 'bbp_search_query' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_search_query()}.
	 *
	 * @deprecated Use bboss_bbp_search_query() instead.
	 */
	function bbp_search_query( $new_args = array() ) {
		return bboss_bbp_search_query( $new_args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the search's query args
 *
 * @since bbPress (r4579)
 *
 * @uses bboss_bbp_get_search_terms() To get the search terms
 * @return array Query arguments
 */
function bboss_bbp_get_search_query_args() {

	// Get search terms
	$search_terms = bboss_bbp_get_search_terms();
	$retval       = ! empty( $search_terms ) ? array( 's' => $search_terms ) : array();

	return apply_filters( 'bbp_get_search_query_args', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_search_query_args' ) && ! function_exists( 'bbp_get_search_query_args' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_search_query_args()}.
	 *
	 * @deprecated Use bboss_bbp_get_search_query_args() instead.
	 */
	function bbp_get_search_query_args() {
		return bboss_bbp_get_search_query_args();
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect to search results page if needed
 *
 * @since bbPress (r4928)
 * @return If a redirect is not needed
 */
function bboss_bbp_search_results_redirect() {

	// Bail if not a search request action
	if ( empty( $_GET['action'] ) || ( 'bbp-search-request' !== $_GET['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only redirects to the pretty search URL.
		return;
	}

	// Bail if not using pretty permalinks
	if ( ! bboss_bbp_use_pretty_urls() ) {
		return;
	}

	// Get the redirect URL
	$redirect_to = bboss_bbp_get_search_results_url();
	if ( empty( $redirect_to ) ) {
		return;
	}

	// Redirect and bail
	bboss_bbp_redirect( $redirect_to );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_search_results_redirect' ) && ! function_exists( 'bbp_search_results_redirect' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_search_results_redirect()}.
	 *
	 * @deprecated Use bboss_bbp_search_results_redirect() instead.
	 */
	function bbp_search_results_redirect() {
		return bboss_bbp_search_results_redirect();
	}
}
// @bbwt-com-end compat-layer



/**
 * Return an array of search types
 *
 * @since 2.6.0 bbPress (r6903)
 *
 * @return array
 */
function bboss_bbp_get_search_type_ids() {
	return apply_filters( 'bbp_get_search_types', array( 's', 'fs', 'ts', 'rs' ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_search_type_ids' ) && ! function_exists( 'bbp_get_search_type_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_search_type_ids()}.
	 *
	 * @deprecated Use bboss_bbp_get_search_type_ids() instead.
	 */
	function bbp_get_search_type_ids() {
		return bboss_bbp_get_search_type_ids();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize a query argument used to pass some search terms.
 *
 * Accepts a single parameter to be used for forums, topics, or replies.
 *
 * @since 2.6.0 bbPress (r6903)
 *
 * @param string $query_arg s|fs|ts|rs
 *
 * @return mixed
 */
function bboss_bbp_sanitize_search_request( $query_arg = 's' ) {

	// Define allowed keys
	$allowed = bboss_bbp_get_search_type_ids();

	// Bail if not an allowed query string key
	if ( ! in_array( $query_arg, $allowed, true ) ) {
		return false;
	}

	// Get search terms if requested
	$terms = ! empty( $_REQUEST[ $query_arg ] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; nothing is changed.
		? map_deep( $_REQUEST[ $query_arg ], 'bboss_sanitize_posted_content' ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised with sanitize_title() below, after an array value is imploded; read-only search request; nothing is changed.
		: false;

	// Bail if query argument does not exist
	if ( empty( $terms ) ) {
		return false;
	}

	// Maybe implode if an array
	if ( is_array( $terms ) ) {
		$terms = implode( ' ', $terms );
	}

	// Sanitize
	$retval = sanitize_title( trim( $terms ) );

	// Filter & return
	return apply_filters( 'bbp_sanitize_search_request', $retval, $query_arg );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_sanitize_search_request' ) && ! function_exists( 'bbp_sanitize_search_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_sanitize_search_request()}.
	 *
	 * @deprecated Use bboss_bbp_sanitize_search_request() instead.
	 */
	function bbp_sanitize_search_request( $query_arg = 's' ) {
		return bboss_bbp_sanitize_search_request( $query_arg );
	}
}
// @bbwt-com-end compat-layer

