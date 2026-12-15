<?php
/**
 * BuddyBoss Profile Search Request
 *
 * @package BuddyBoss\Core\ProfileSearch
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action( 'wp', 'bp_ps_set_request' );
/**
 * Set BuddyBoss Profile Search request.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_set_request() {
	global $post;
	global $shortcode_tags;

	if ( isset( $post->post_type ) && $post->post_type == 'page' ) {
		$saved_shortcodes = $shortcode_tags;
		$shortcode_tags   = array();
		add_shortcode( 'bp_ps_directory', 'bboss_ps_save_hidden_filters' );
		do_shortcode( $post->post_content );
		$shortcode_tags = $saved_shortcodes;
	}

	$filters = bboss_ps_hidden_filters();
	if ( ! empty( $filters ) ) {
		$cookie = apply_filters( 'bp_ps_cookie_name', 'bp_ps_filters' );
		setcookie( $cookie, http_build_query( $filters ), 0, COOKIEPATH );
	}

	if ( isset( $_REQUEST['bp_ps_debug'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.
		$cookie = apply_filters( 'bp_ps_cookie_name', 'bp_ps_debug' );
		setcookie( $cookie, 1, 0, COOKIEPATH );
	}

	$persistent = bboss_ps_get_option( 'persistent', '1' );
	$new_search = isset( $_REQUEST[ bboss_core_get_component_search_query_arg( 'members' ) ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.

	if ( $new_search || ! $persistent ) {
		if ( ! isset( $_REQUEST[ BBOSS_PS_FORM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.
			$_REQUEST[ BBOSS_PS_FORM ] = 'clear';
		}
	}

	// Search query string for the non-persistent redirect below (see PRG note).
	// Empty for a "clear" submission and for persistent mode (which uses the cookie).
	$redirect_query = '';

	if ( isset( $_REQUEST[ BBOSS_PS_FORM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.

		$cookie = apply_filters( 'bp_ps_cookie_name', 'bp_ps_request' );
		if ( $_REQUEST[ BBOSS_PS_FORM ] != 'clear' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.
			$filtered_request = array_filter( $_REQUEST ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; only cookies are set.

			/*
			* removing arrays with empty value
			* specifically for date range only
			*/
			foreach ( $filtered_request as $key => $value ) {
				if ( ! is_array( $value ) || strpos( $key, 'date_range' ) === false ) {
					continue;
				}

				foreach ( $value as $subfields ) {

					if ( ! is_array( $subfields ) || empty( $subfields ) ) {
						continue;
					}

					$subfield_checker = array();

					foreach ( $subfields as $subfield ) {
						if ( empty( $subfield ) ) {
							continue;
						}

						$subfield_checker[] = $subfield;
					}
				}

				if ( empty( $subfield_checker ) ) {
					unset( $filtered_request[ $key ] );
				}
			}

			$filtered_request['bp_ps_directory'] = bboss_ps_current_page();

			$redirect_query = http_build_query( $filtered_request );
			setcookie( $cookie, $redirect_query, 0, COOKIEPATH );
		} else {
			setcookie( $cookie, '', 0, COOKIEPATH );
		}
	}

	// Post/Redirect/Get: the form posts to the directory, so its result is a
	// POST page; on a `no-store` logged-in page the browser Back button then
	// shows "Confirm Form Resubmission / ERR_CACHE_MISS". Redirect the POST to a
	// GET so Back lands on a cacheable page. How the search survives the redirect
	// depends on the persistent-search mode. Persistent ON (default): redirect to
	// the same URL WITHOUT a query string; the search is re-read from the
	// bp_ps_request cookie set above (see bp_ps_get_request()/bp_ps_filter_members()),
	// so nothing is exposed in the URL. Persistent OFF: that mode deliberately
	// clears the cookie on any formless request (the redirected GET), so the
	// cookie cannot carry the search; redirect WITH the search as query params
	// instead. Params in the URL are acceptable in this non-default mode, and
	// BP_PS_FORM in the query keeps the cookie from being cleared and is read
	// back by bp_ps_get_request().
	// Guards: fire only on a real form POST (the redirected GET has no $_POST, so
	// it never loops); skip AJAX/REST.
	if (
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only presence check of the search-form marker; profile search performs no state change and the whole flow is intentionally nonce-less (matching the $_REQUEST reads above).
		isset( $_POST[ BBOSS_PS_FORM ] )
		&& ! wp_doing_ajax()
		&& ! ( function_exists( 'bboss_is_rest' ) && bboss_is_rest() )
		&& isset( $_SERVER['REQUEST_URI'] )
	) {
		$redirect_path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		if ( ! empty( $redirect_path ) ) {
			$redirect_url = $redirect_path;
			if ( ! $persistent && ! empty( $redirect_query ) ) {
				$redirect_url .= '?' . $redirect_query;
			}
			// 303 See Other is the spec-correct status for a POST -> GET redirect
			// (guarantees the follow-up request is a GET, rather than relying on
			// the de-facto browser downgrade of a 302 POST).
			wp_safe_redirect( $redirect_url, 303 );
			exit;
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_set_request' ) && ! function_exists( 'bp_ps_set_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_set_request()}.
	 *
	 * @deprecated Use bboss_ps_set_request() instead.
	 */
	function bp_ps_set_request() {
		return bboss_ps_set_request();
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets BuddyBoss Profile Search request.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_get_request( $type, $form = 0 ) {
	$current = bboss_ps_current_page();

	$cookie  = apply_filters( 'bp_ps_cookie_name', 'bp_ps_request' );
	$request = isset( $_REQUEST[ BBOSS_PS_FORM ] ) ? map_deep( $_REQUEST, 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; nothing is changed.
	if ( empty( $request ) && isset( $_COOKIE[ $cookie ] ) ) {
		parse_str( bboss_sanitize_encoded_string( wp_unslash( $_COOKIE[ $cookie ] ) ), $request ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- unslashed with wp_unslash(), cleared of characters a query string cannot contain by bb_sanitize_encoded_string(), and sanitised by map_deep( ..., sanitize_text_field ) below.
	}
	$request = map_deep( $request, 'sanitize_text_field' );

	$cookie  = apply_filters( 'bp_ps_cookie_name', 'bp_ps_filters' );
	$filters = bboss_ps_hidden_filters();
	if ( empty( $filters ) && isset( $_COOKIE[ $cookie ] ) ) {
		parse_str( bboss_sanitize_encoded_string( wp_unslash( $_COOKIE[ $cookie ] ) ), $filters ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- unslashed with wp_unslash(), cleared of characters a query string cannot contain by bb_sanitize_encoded_string(), and sanitised by map_deep( ..., sanitize_text_field ) below.
	}
	$filters = map_deep( $filters, 'sanitize_text_field' );

	switch ( $type ) {
		case 'form':
			if ( isset( $request[ BBOSS_PS_FORM ] ) && $request[ BBOSS_PS_FORM ] != $form ) {
				$request = array();
			}
			break;

		case 'filters':
			if ( isset( $request['bp_ps_directory'] ) && $request['bp_ps_directory'] != $current ) {
				$request = array();
			}
			break;

		case 'search':
			if ( isset( $request['bp_ps_directory'] ) && $request['bp_ps_directory'] != $current ) {
				$request = array();
			}
			if ( isset( $filters['bp_ps_directory'] ) && $filters['bp_ps_directory'] != $current ) {
				$filters = array();
			}
			foreach ( $filters as $key => $value ) {
				$request[ $key ] = $value;
			}
			break;
	}

	return apply_filters( 'bp_ps_request', $request, $type, $form );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_get_request' ) && ! function_exists( 'bp_ps_get_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_get_request()}.
	 *
	 * @deprecated Use bboss_ps_get_request() instead.
	 */
	function bp_ps_get_request( $type, $form = 0 ) {
		return bboss_ps_get_request( $type, $form );
	}
}
// @bbwt-com-end compat-layer


/**
 * Saves BuddyBoss Profile Search hidden filters.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_save_hidden_filters( $attr, $content ) {
	global $bp_ps_hidden_filters;

	$bp_ps_hidden_filters = array( 'bp_ps_directory' => bboss_ps_current_page() );

	list (, $fields) = bboss_ps_get_fields();
	$split           = isset( $attr['split'] ) ? $attr['split'] : ',';

	if ( is_array( $attr ) ) {
		foreach ( $attr as $key => $value ) {
			$k = bboss_ps_match_key( $key, $fields );
			if ( $k === false ) {
				continue;
			}

			$f      = $fields[ $k ];
			$filter = ( $key == $f->code ) ? '' : substr( $key, strlen( $f->code ) + 1 );
			if ( ! BBoss_ps_Fields::is_filter( $f, $filter ) ) {
				continue;
			}

			$selector = $filter . ( count( $f->options ) ? '/e' : '' );
			switch ( $selector ) {
				case 'contains':
				case '':
				case 'like':
					$value = trim( addslashes( $value ) );
					if ( $value !== '' ) {
						$bp_ps_hidden_filters[ $key ] = $value;
					}
					break;

				case 'range':
				case 'age_range':
					list ($min, $max) = explode( $split, $value );
					$values           = array();
					if ( ( $min = trim( $min ) ) !== '' ) {
						$values['min'] = $min;
					}
					if ( ( $max = trim( $max ) ) !== '' ) {
						$values['max'] = $max;
					}
					if ( ! empty( $values ) ) {
						$bp_ps_hidden_filters[ $key ] = $values;
					}
					break;

				case 'match_any/e':
				case 'match_all/e':
				case '/e':
				case 'one_of/e':
					$flipped = array_flip( $f->options );
					$values  = explode( $split, $value );
					$keys    = array();
					foreach ( $values as $value ) {
						$value = trim( $value );
						if ( isset( $flipped[ $value ] ) ) {
							$keys[] = addslashes( $flipped[ $value ] );
						}
					}
					if ( ! empty( $keys ) ) {
						$bp_ps_hidden_filters[ $key ] = $keys;
					}
					break;
			}
		}
	}

	add_filter(
		'body_class',
		function ( $classes ) {
			return array_merge( array( 'directory', 'members', 'buddypress' ), $classes );
		}
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_save_hidden_filters' ) && ! function_exists( 'bp_ps_save_hidden_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_save_hidden_filters()}.
	 *
	 * @deprecated Use bboss_ps_save_hidden_filters() instead.
	 */
	function bp_ps_save_hidden_filters( $attr, $content ) {
		return bboss_ps_save_hidden_filters( $attr, $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Hides BuddyBoss Profile Search filters.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_hidden_filters() {
	global $bp_ps_hidden_filters;

	$filters = isset( $bp_ps_hidden_filters ) ? $bp_ps_hidden_filters : array();
	return apply_filters( 'bp_ps_hidden_filters', $filters );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_hidden_filters' ) && ! function_exists( 'bp_ps_hidden_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_hidden_filters()}.
	 *
	 * @deprecated Use bboss_ps_hidden_filters() instead.
	 */
	function bp_ps_hidden_filters() {
		return bboss_ps_hidden_filters();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return current BuddyBoss Profile Search page.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_current_page() {
	 $current = defined( 'DOING_AJAX' ) ?
		wp_parse_url( isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '', PHP_URL_PATH ) :
		wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );

	return $current;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_current_page' ) && ! function_exists( 'bp_ps_current_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_current_page()}.
	 *
	 * @deprecated Use bboss_ps_current_page() instead.
	 */
	function bp_ps_current_page() {
		return bboss_ps_current_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if BuddyBoss Profile Search debugging is set.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_debug() {
	$cookie = apply_filters( 'bp_ps_cookie_name', 'bp_ps_debug' );
	return isset( $_REQUEST['bp_ps_debug'] ) ? true : ( isset( $_COOKIE[ $cookie ] ) ? true : false ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only search request; nothing is changed.
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_debug' ) && ! function_exists( 'bp_ps_debug' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_debug()}.
	 *
	 * @deprecated Use bboss_ps_debug() instead.
	 */
	function bp_ps_debug() {
		return bboss_ps_debug();
	}
}
// @bbwt-com-end compat-layer


// add_action ('bp_before_directory_members_content', 'bp_ps_display_filters');

/**
 * Output BuddyBoss Profile Search filters template.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_display_filters() {
	$request = bboss_ps_get_request( 'filters' );
	if ( ! empty( $request ) ) {
		bp_ps_call_template( 'members/bp-ps-filters', array( $request, true ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_display_filters' ) && ! function_exists( 'bp_ps_display_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_display_filters()}.
	 *
	 * @deprecated Use bboss_ps_display_filters() instead.
	 */
	function bp_ps_display_filters() {
		return bboss_ps_display_filters();
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_ajax_querystring', 'bp_ps_filter_members', 99, 2 );

/**
 * Filters and returns BuddyBoss Profile Search query members.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_filter_members( $qs, $object ) {
	if ( ! in_array( $object, array( 'members', 'group_members' ) ) ) {
		return $qs;
	}

	$request = bboss_ps_get_request( 'search' );
	if ( empty( $request ) ) {
		return $qs;
	}

	$results = bboss_ps_search( $request );
	if ( $results['validated'] ) {
		$args  = bboss_parse_args( $qs );
		$users = $results['users'];

		if ( isset( $args['include'] ) ) {
			$included = explode( ',', $args['include'] );
			$users    = array_intersect( $users, $included );
			if ( count( $users ) == 0 ) {
				$users = array( 0 );
			}
		}

		$users           = apply_filters( 'bp_ps_search_results', $users );
		$args['include'] = implode( ',', $users );
		$qs              = build_query( $args );
	}

	return $qs;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_filter_members' ) && ! function_exists( 'bp_ps_filter_members' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_filter_members()}.
	 *
	 * @deprecated Use bboss_ps_filter_members() instead.
	 */
	function bp_ps_filter_members( $qs, $object ) {
		return bboss_ps_filter_members( $qs, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns BuddyBoss Profile Search results.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_search( $request, $users = null ) {
	$results = array(
		'users'     => array( 0 ),
		'validated' => true,
	);

	$fields = bboss_ps_parse_request( $request );

	foreach ( $fields as $f ) {
		// Disable search for some individual field.
		if ( ! apply_filters( 'bp_ps_field_can_filter', true, $f, $request ) ) {
			continue;
		}

		if ( ! isset( $f->filter ) || ! is_callable( $f->search ) ) {
			continue;
		}

		// Skip if value is an array and all values (recursively) are empty or 0.
		if ( is_array( $f->value ) ) {
			$has_non_empty_value = false;
			array_walk_recursive(
				$f->value,
				function( $v ) use ( &$has_non_empty_value ) {
					if ( $has_non_empty_value ) {
						return;
					}
					if ( ! empty( $v ) ) { // treats '', null, 0, '0', false as empty
						$has_non_empty_value = true;
					}
				}
			);

			if ( ! $has_non_empty_value ) {
				continue;
			}
		}

		$f = apply_filters( 'bp_ps_field_before_query', $f );

		$found = call_user_func( $f->search, $f );
		$found = apply_filters( 'bp_ps_field_search_results', $found, $f );

		$match_all = apply_filters( 'bp_ps_match_all', true );
		if ( $match_all ) {
			$users = isset( $users ) ? array_intersect( $users, $found ) : $found;
			if ( count( $users ) == 0 ) {
				return $results;
			}
		} else {
			$users = isset( $users ) ? array_merge( $users, $found ) : $found;
		}
	}

	if ( isset( $users ) ) {
		$results['users'] = $users;
	} else {
		$results['validated'] = false;
	}

	return $results;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_search' ) && ! function_exists( 'bp_ps_search' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_search()}.
	 *
	 * @deprecated Use bboss_ps_search() instead.
	 */
	function bp_ps_search( $request, $users = null ) {
		return bboss_ps_search( $request, $users );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns escaped $text with backslashes before characters _%\.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_ps_esc_like( $text ) {
	return addcslashes( $text, '_%\\' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_ps_esc_like' ) && ! function_exists( 'bp_ps_esc_like' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_ps_esc_like()}.
	 *
	 * @deprecated Use bboss_ps_esc_like() instead.
	 */
	function bp_ps_esc_like( $text ) {
		return bboss_ps_esc_like( $text );
	}
}
// @bbwt-com-end compat-layer

