<?php

/**
 * Forums Common Functions
 *
 * Common functions are ones that are used by more than one component, like
 * forums, topics, replies, users, topic tags, etc...
 *
 * @package BuddyBoss\Functions
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** Formatting ****************************************************************/

/**
 * A Forums specific method of formatting numeric values
 *
 * @since bbPress (r2486)
 *
 * @param string $number Number to format
 * @param string $decimals Optional. Display decimals
 * @uses apply_filters() Calls 'bbp_number_format' with the formatted values,
 *                        number and display decimals bool
 * @return string Formatted string
 */
function bboss_bbp_number_format( $number = 0, $decimals = false, $dec_point = '.', $thousands_sep = ',' ) {

	// If empty, set $number to (int) 0
	if ( ! is_numeric( $number ) ) {
		$number = 0;
	}

	return apply_filters( 'bbp_number_format', number_format( $number, $decimals, $dec_point, $thousands_sep ), $number, $decimals, $dec_point, $thousands_sep );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_number_format' ) && ! function_exists( 'bbp_number_format' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_number_format()}.
	 *
	 * @deprecated Use bboss_bbp_number_format() instead.
	 */
	function bbp_number_format( $number = 0, $decimals = false, $dec_point = '.', $thousands_sep = ',' ) {
		return bboss_bbp_number_format( $number, $decimals, $dec_point, $thousands_sep );
	}
}
// @bbwt-com-end compat-layer


/**
 * A Forums specific method of formatting numeric values
 *
 * @since bbPress (r3857)
 *
 * @param string $number Number to format
 * @param string $decimals Optional. Display decimals
 * @uses apply_filters() Calls 'bbp_number_format' with the formatted values,
 *                        number and display decimals bool
 * @return string Formatted string
 */
function bboss_bbp_number_format_i18n( $number = 0, $decimals = false ) {

	// If empty, set $number to (int) 0
	if ( ! is_numeric( $number ) ) {
		$number = 0;
	}

	return apply_filters( 'bbp_number_format_i18n', number_format_i18n( $number, $decimals ), $number, $decimals );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_number_format_i18n' ) && ! function_exists( 'bbp_number_format_i18n' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_number_format_i18n()}.
	 *
	 * @deprecated Use bboss_bbp_number_format_i18n() instead.
	 */
	function bbp_number_format_i18n( $number = 0, $decimals = false ) {
		return bboss_bbp_number_format_i18n( $number, $decimals );
	}
}
// @bbwt-com-end compat-layer


/**
 * Convert time supplied from database query into specified date format.
 *
 * @since bbPress (r2455)
 *
 * @param int|object $post Optional. Default is global post object. A post_id or
 *                          post object
 * @param string     $d Optional. Default is 'U'. Either 'G', 'U', or php date
 *                                 format
 * @param bool       $translate Optional. Default is false. Whether to translate the
 *                                         result
 * @uses mysql2date() To convert the format
 * @uses apply_filters() Calls 'bbp_convert_date' with the time, date format
 *                        and translate bool
 * @return string Returns timestamp
 */
function bboss_bbp_convert_date( $time, $d = 'U', $translate = false ) {
	$time = mysql2date( $d, $time, $translate );

	return apply_filters( 'bbp_convert_date', $time, $d, $translate );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_convert_date' ) && ! function_exists( 'bbp_convert_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_convert_date()}.
	 *
	 * @deprecated Use bboss_bbp_convert_date() instead.
	 */
	function bbp_convert_date( $time, $d = 'U', $translate = false ) {
		return bboss_bbp_convert_date( $time, $d, $translate );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output formatted time to display human readable time difference.
 *
 * @since bbPress (r2544)
 *
 * @param string $older_date Unix timestamp from which the difference begins.
 * @param string $newer_date Optional. Unix timestamp from which the
 *                            difference ends. False for current time.
 * @param int    $gmt Optional. Whether to use GMT timezone. Default is false.
 * @uses bboss_bbp_get_time_since() To get the formatted time
 */
function bboss_bbp_time_since( $older_date, $newer_date = false, $gmt = false ) {
	echo esc_html( bboss_bbp_get_time_since( $older_date, $newer_date, $gmt ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_time_since' ) && ! function_exists( 'bbp_time_since' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_time_since()}.
	 *
	 * @deprecated Use bboss_bbp_time_since() instead.
	 */
	function bbp_time_since( $older_date, $newer_date = false, $gmt = false ) {
		return bboss_bbp_time_since( $older_date, $newer_date, $gmt );
	}
}
// @bbwt-com-end compat-layer

	/**
	 * Return formatted time to display human readable time difference.
	 *
	 * @since bbPress (r2544)
	 *
	 * @param string $older_date Unix timestamp from which the difference begins.
	 * @param string $newer_date Optional. Unix timestamp from which the
	 *                            difference ends. False for current time.
	 * @param int    $gmt Optional. Whether to use GMT timezone. Default is false.
	 * @uses current_time() To get the current time in mysql format
	 * @uses human_time_diff() To get the time differene in since format
	 * @uses apply_filters() Calls 'bbp_get_time_since' with the time
	 *                        difference and time
	 * @return string Formatted time
	 */
function bboss_bbp_get_time_since( $older_date, $newer_date = false, $gmt = false ) {

	// Setup the strings
	$unknown_text   = apply_filters( 'bbp_core_time_since_unknown_text', __( 'sometime', 'buddyboss' ) );
	$right_now_text = apply_filters( 'bbp_core_time_since_right_now_text', __( 'right now', 'buddyboss' ) );
	/* translators: %s: human-readable time span. */
	$ago_text       = apply_filters( 'bbp_core_time_since_ago_text', __( '%s ago', 'buddyboss' ) );

	// array of time period chunks
	$chunks = array(
		array( 60 * 60 * 24 * 365, __( 'year', 'buddyboss' ), __( 'years', 'buddyboss' ) ),
		array( 60 * 60 * 24 * 30, __( 'month', 'buddyboss' ), __( 'months', 'buddyboss' ) ),
		array( 60 * 60 * 24 * 7, __( 'week', 'buddyboss' ), __( 'weeks', 'buddyboss' ) ),
		array( 60 * 60 * 24, __( 'day', 'buddyboss' ), __( 'days', 'buddyboss' ) ),
		array( 60 * 60, __( 'hour', 'buddyboss' ), __( 'hours', 'buddyboss' ) ),
		array( 60, __( 'minute', 'buddyboss' ), __( 'minutes', 'buddyboss' ) ),
		array( 1, __( 'second', 'buddyboss' ), __( 'seconds', 'buddyboss' ) ),
	);

	if ( ! empty( $older_date ) && ! is_numeric( $older_date ) ) {
		$time_chunks = explode( ':', str_replace( ' ', ':', $older_date ) );
		$date_chunks = explode( '-', str_replace( ' ', '-', $older_date ) );
		$older_date  = gmmktime( (int) $time_chunks[1], (int) $time_chunks[2], (int) $time_chunks[3], (int) $date_chunks[1], (int) $date_chunks[2], (int) $date_chunks[0] );
	}

	// $newer_date will equal false if we want to know the time elapsed
	// between a date and the current time. $newer_date will have a value if
	// we want to work out time elapsed between two known dates.
	$newer_date = ( ! $newer_date ) ? strtotime( current_time( 'mysql', $gmt ) ) : $newer_date;

	// Difference in seconds
	$since = $newer_date - $older_date;

	// Something went wrong with date calculation and we ended up with a negative date.
	if ( 0 > $since ) {
		$output = $unknown_text;

		// We only want to output two chunks of time here, eg:
		// x years, xx months
		// x days, xx hours
		// so there's only two bits of calculation below:
	} else {

		// Step one: the first chunk
		for ( $i = 0, $j = count( $chunks ); $i < $j; ++$i ) {
			$seconds = $chunks[ $i ][0];

			// Finding the biggest chunk (if the chunk fits, break)
			$count = floor( $since / $seconds );
			if ( 0 != $count ) {
				break;
			}
		}

		// If $i iterates all the way to $j, then the event happened 0 seconds ago
		if ( ! isset( $chunks[ $i ] ) ) {
			$output = $right_now_text;

		} else {

			// Set output var
			$output = ( 1 == $count ) ? '1 ' . $chunks[ $i ][1] : $count . ' ' . $chunks[ $i ][2];

			// Step two: the second chunk
			if ( $i + 2 < $j ) {
				$seconds2 = $chunks[ $i + 1 ][0];
				$name2    = $chunks[ $i + 1 ][1];
				$count2   = floor( ( $since - ( $seconds * $count ) ) / $seconds2 );

				// Add to output var
				if ( 0 != $count2 ) {
					$output .= ( 1 == $count2 ) ? _x( ',', 'Separator in time since', 'buddyboss' ) . ' 1 ' . $name2 : _x( ',', 'Separator in time since', 'buddyboss' ) . ' ' . $count2 . ' ' . $chunks[ $i + 1 ][2];
				}
			}

			// No output, so happened right now
			if ( ! (int) trim( $output ) ) {
				$output = $right_now_text;
			}
		}
	}

	// Append 'ago' to the end of time-since if not 'right now'
	if ( $output != $right_now_text ) {
		$output = sprintf( $ago_text, $output );
	}

	return apply_filters( 'bbp_get_time_since', $output, $older_date, $newer_date );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_time_since' ) && ! function_exists( 'bbp_get_time_since' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_time_since()}.
	 *
	 * @deprecated Use bboss_bbp_get_time_since() instead.
	 */
	function bbp_get_time_since( $older_date, $newer_date = false, $gmt = false ) {
		return bboss_bbp_get_time_since( $older_date, $newer_date, $gmt );
	}
}
// @bbwt-com-end compat-layer


/**
 * Formats the reason for editing the topic/reply.
 *
 * Does these things:
 *  - Trimming
 *  - Removing periods from the end of the string
 *  - Trimming again
 *
 * @since bbPress (r2782)
 *
 * @param int $topic_id Optional. Topic id
 * @return string Status of topic
 */
function bboss_bbp_format_revision_reason( $reason = '' ) {
	$reason = (string) $reason;

	// Format reason for proper display
	if ( empty( $reason ) ) {
		return $reason;
	}

	// Trimming
	$reason = trim( $reason );

	// We add our own full stop.
	while ( substr( $reason, -1 ) === '.' ) {
		$reason = substr( $reason, 0, -1 );
	}

	// Trim again
	$reason = trim( $reason );

	return $reason;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_format_revision_reason' ) && ! function_exists( 'bbp_format_revision_reason' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_format_revision_reason()}.
	 *
	 * @deprecated Use bboss_bbp_format_revision_reason() instead.
	 */
	function bbp_format_revision_reason( $reason = '' ) {
		return bboss_bbp_format_revision_reason( $reason );
	}
}
// @bbwt-com-end compat-layer


/** Misc **********************************************************************/

/**
 * Return the unique non-empty values of an array.
 *
 * @since 2.6.0 bbPress (r6481)
 *
 * @param array $array Array to get values of.
 *
 * @return array
 */
function bboss_bbp_get_unique_array_values( $array = array() ) {
	return array_unique( array_filter( array_values( $array ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_unique_array_values' ) && ! function_exists( 'bbp_get_unique_array_values' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_unique_array_values()}.
	 *
	 * @deprecated Use bboss_bbp_get_unique_array_values() instead.
	 */
	function bbp_get_unique_array_values( $array = array() ) {
		return bboss_bbp_get_unique_array_values( $array );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the unescaped redirect_to request value
 *
 * @bbPress (r4655)
 *
 * @return string The URL to redirect to, if set
 */
function bboss_bbp_get_redirect_to() {
	$retval = ! empty( $_REQUEST['redirect_to'] ) ? bboss_sanitize_posted_content( $_REQUEST['redirect_to'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- control characters removed by bb_sanitize_posted_content(), otherwise returned as sent by design (see the docblock); callers hand it to bbp_get_topic_permalink() / bbp_get_reply_url() and bbp_redirect(); read-only; returns the redirect target, nothing is changed.

	return apply_filters( 'bbp_get_redirect_to', $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_redirect_to' ) && ! function_exists( 'bbp_get_redirect_to' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_redirect_to()}.
	 *
	 * @deprecated Use bboss_bbp_get_redirect_to() instead.
	 */
	function bbp_get_redirect_to() {
		return bboss_bbp_get_redirect_to();
	}
}
// @bbwt-com-end compat-layer


/**
 * Append 'view=all' to query string if it's already there from referer
 *
 * @since bbPress (r3325)
 *
 * @param string $original_link Original Link to be modified
 * @param bool   $force Override bboss_bbp_get_view_all() check
 * @uses current_user_can() To check if the current user can moderate
 * @uses add_query_arg() To add args to the url
 * @uses apply_filters() Calls 'bbp_add_view_all' with the link and original link
 * @return string The link with 'view=all' appended if necessary
 */
function bboss_bbp_add_view_all( $original_link = '', $force = false ) {

	// Are we appending the view=all vars?
	if ( bboss_bbp_get_view_all() || ! empty( $force ) ) {
		$link = add_query_arg( array( 'view' => 'all' ), $original_link );
	} else {
		$link = $original_link;
	}

	return apply_filters( 'bbp_add_view_all', $link, $original_link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_add_view_all' ) && ! function_exists( 'bbp_add_view_all' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_add_view_all()}.
	 *
	 * @deprecated Use bboss_bbp_add_view_all() instead.
	 */
	function bbp_add_view_all( $original_link = '', $force = false ) {
		return bboss_bbp_add_view_all( $original_link, $force );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove 'view=all' from query string
 *
 * @since bbPress (r3325)
 *
 * @param string $original_link Original Link to be modified
 * @uses current_user_can() To check if the current user can moderate
 * @uses remove_query_arg() To add args to the url
 * @uses apply_filters() Calls 'bbp_add_view_all' with the link and original link
 * @return string The link with 'view=all' appended if necessary
 */
function bboss_bbp_remove_view_all( $original_link = '' ) {
	return apply_filters( 'bbp_add_view_all', remove_query_arg( 'view', $original_link ), $original_link );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_view_all' ) && ! function_exists( 'bbp_remove_view_all' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_view_all()}.
	 *
	 * @deprecated Use bboss_bbp_remove_view_all() instead.
	 */
	function bbp_remove_view_all( $original_link = '' ) {
		return bboss_bbp_remove_view_all( $original_link );
	}
}
// @bbwt-com-end compat-layer


/**
 * If current user can and is vewing all topics/replies
 *
 * @since bbPress (r3325)
 *
 * @uses current_user_can() To check if the current user can moderate
 * @uses apply_filters() Calls 'bbp_get_view_all' with the link and original link
 * @return bool Whether current user can and is viewing all
 */
function bboss_bbp_get_view_all( $cap = 'moderate' ) {
	$retval = ( ( ! empty( $_GET['view'] ) && ( 'all' === $_GET['view'] ) && current_user_can( $cap ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; nothing is changed.
	return apply_filters( 'bbp_get_view_all', (bool) $retval );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_view_all' ) && ! function_exists( 'bbp_get_view_all' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_view_all()}.
	 *
	 * @deprecated Use bboss_bbp_get_view_all() instead.
	 */
	function bbp_get_view_all( $cap = 'moderate' ) {
		return bboss_bbp_get_view_all( $cap );
	}
}
// @bbwt-com-end compat-layer


/**
 * Assist pagination by returning correct page number
 *
 * @since bbPress (r2628)
 *
 * @uses get_query_var() To get the 'paged' value
 * @return int Current page number
 */
function bboss_bbp_get_paged() {
	global $wp_query;

	// Check the query var
	if ( get_query_var( 'paged' ) ) {
		$paged = get_query_var( 'paged' );

		// Check query paged
	} elseif ( ! empty( $wp_query->query['paged'] ) ) {
		$paged = $wp_query->query['paged'];
	}

	// Paged found
	if ( ! empty( $paged ) ) {
		return (int) $paged;
	}

	// Default to first page
	return 1;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_paged' ) && ! function_exists( 'bbp_get_paged' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_paged()}.
	 *
	 * @deprecated Use bboss_bbp_get_paged() instead.
	 */
	function bbp_get_paged() {
		return bboss_bbp_get_paged();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix post author id on post save
 *
 * When a logged in user changes the status of an anonymous reply or topic, or
 * edits it, the post_author field is set to the logged in user's id. This
 * function fixes that.
 *
 * @since bbPress (r2734)
 *
 * @param array $data Post data
 * @param array $postarr Original post array (includes post id)
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses bboss_bbp_is_topic_anonymous() To check if the topic is by an anonymous user
 * @uses bboss_bbp_is_reply_anonymous() To check if the reply is by an anonymous user
 * @return array Data
 */
function bboss_bbp_fix_post_author( $data = array(), $postarr = array() ) {

	// Post is not being updated or the post_author is already 0, return
	if ( empty( $postarr['ID'] ) || empty( $data['post_author'] ) ) {
		return $data;
	}

	// Post is not a topic or reply, return
	if ( ! in_array( $data['post_type'], array( bboss_bbp_get_topic_post_type(), bboss_bbp_get_reply_post_type() ) ) ) {
		return $data;
	}

	// Is the post by an anonymous user?
	if ( ( bboss_bbp_get_topic_post_type() === $data['post_type'] && ! bboss_bbp_is_topic_anonymous( $postarr['ID'] ) ) ||
		 ( bboss_bbp_get_reply_post_type() === $data['post_type'] && ! bboss_bbp_is_reply_anonymous( $postarr['ID'] ) ) ) {
		return $data;
	}

	// The post is being updated. It is a topic or a reply and is written by an anonymous user.
	// Set the post_author back to 0
	$data['post_author'] = 0;

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_fix_post_author' ) && ! function_exists( 'bbp_fix_post_author' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_fix_post_author()}.
	 *
	 * @deprecated Use bboss_bbp_fix_post_author() instead.
	 */
	function bbp_fix_post_author( $data = array(), $postarr = array() ) {
		return bboss_bbp_fix_post_author( $data, $postarr );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fix code tags when saving from the backend editor.
 * Converts <code> tags to <pre> tags to preserve formatting.
 *
 * @since BuddyBoss 2.12.0
 *
 * @param array $data    Post data.
 * @param array $postarr Original post array (includes post id).
 *
 * @return array Data
 */
function bboss_bbp_admin_fix_code_tags( $data = array(), $postarr = array() ) {

	// Only process when saving from admin area.
	if ( ! is_admin() || wp_doing_ajax() ) {
		return $data;
	}

	// Only process forum post types.
	$forum_post_types = array(
		bboss_bbp_get_forum_post_type(),
		bboss_bbp_get_topic_post_type(),
		bboss_bbp_get_reply_post_type(),
	);

	if ( ! in_array( $data['post_type'], $forum_post_types, true ) ) {
		return $data;
	}

	// Convert <code> tags to <pre> tags and apply proper pre block formatting.
	if ( ! empty( $data['post_content'] ) ) {
		$data['post_content'] = bboss_bbp_admin_convert_code_to_pre_and_apply_encoding( $data['post_content'] );
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_admin_fix_code_tags' ) && ! function_exists( 'bbp_admin_fix_code_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_admin_fix_code_tags()}.
	 *
	 * @deprecated Use bboss_bbp_admin_fix_code_tags() instead.
	 */
	function bbp_admin_fix_code_tags( $data = array(), $postarr = array() ) {
		return bboss_bbp_admin_fix_code_tags( $data, $postarr );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check the date against the _bbp_edit_lock setting.
 *
 * @since bbPress (r3133)
 *
 * @param string $post_date_gmt
 *
 * @uses get_option() Get the edit lock time
 * @uses current_time() Get the current time
 * @uses strtotime() Convert strings to time
 * @uses apply_filters() Allow output to be manipulated
 *
 * @return bool
 */
function bboss_bbp_past_edit_lock( $post_date_gmt ) {

	// Assume editing is allowed
	$retval = false;

	// Bail if empty date
	if ( ! empty( $post_date_gmt ) ) {

		// Period of time
		$lockable = '+' . get_option( '_bbp_edit_lock', '5' ) . ' minutes';

		// Now
		$cur_time = current_time( 'timestamp', true );

		// Add lockable time to post time
		$lock_time = strtotime( $lockable, strtotime( $post_date_gmt ) );

		// Compare
		if ( $cur_time >= $lock_time ) {
			$retval = true;
		}
	}

	return apply_filters( 'bbp_past_edit_lock', (bool) $retval, $cur_time, $lock_time, $post_date_gmt );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_past_edit_lock' ) && ! function_exists( 'bbp_past_edit_lock' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_past_edit_lock()}.
	 *
	 * @deprecated Use bboss_bbp_past_edit_lock() instead.
	 */
	function bbp_past_edit_lock( $post_date_gmt ) {
		return bboss_bbp_past_edit_lock( $post_date_gmt );
	}
}
// @bbwt-com-end compat-layer


/** Statistics ****************************************************************/

/**
 * Get the forum statistics
 *
 * @since bbPress (r2769)
 *
 * @param mixed $args Optional. The function supports these arguments (all
 *                     default to true):
 *  - count_users: Count users?
 *  - count_forums: Count forums?
 *  - count_topics: Count topics? If set to false, private, spammed and trashed
 *                   topics are also not counted.
 *  - count_private_topics: Count private topics? (only counted if the current
 *                           user has read_private_topics cap)
 *  - count_spammed_topics: Count spammed topics? (only counted if the current
 *                           user has edit_others_topics cap)
 *  - count_trashed_topics: Count trashed topics? (only counted if the current
 *                           user has view_trash cap)
 *  - count_replies: Count replies? If set to false, private, spammed and
 *                   trashed replies are also not counted.
 *  - count_private_replies: Count private replies? (only counted if the current
 *                           user has read_private_replies cap)
 *  - count_spammed_replies: Count spammed replies? (only counted if the current
 *                           user has edit_others_replies cap)
 *  - count_trashed_replies: Count trashed replies? (only counted if the current
 *                           user has view_trash cap)
 *  - count_tags: Count tags? If set to false, empty tags are also not counted
 *  - count_empty_tags: Count empty tags?
 * @uses bbp_count_users() To count the number of registered users
 * @uses bboss_bbp_get_forum_post_type() To get the forum post type
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses bboss_bbp_get_reply_post_type() To get the reply post type
 * @uses wp_count_posts() To count the number of forums, topics and replies
 * @uses wp_count_terms() To count the number of topic tags
 * @uses current_user_can() To check if the user is capable of doing things
 * @uses number_format_i18n() To format the number
 * @uses apply_filters() Calls 'bbp_get_statistics' with the statistics and args
 * @return object Walked forum tree
 */
function bboss_bbp_get_statistics( $args = '' ) {

	// Parse arguments against default values.
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'count_users'           => true,
			'count_forums'          => true,
			'count_topics'          => true,
			'count_private_topics'  => true,
			'count_spammed_topics'  => true,
			'count_trashed_topics'  => true,
			'count_replies'         => true,
			'count_private_replies' => true,
			'count_spammed_replies' => true,
			'count_trashed_replies' => true,
			'count_tags'            => true,
			'count_empty_tags'      => true,
		),
		'get_statistics'
	);

	// Defaults.
	$user_count            = 0;
	$forum_count           = 0;
	$topic_count           = 0;
	$topic_count_hidden    = 0;
	$reply_count           = 0;
	$reply_count_hidden    = 0;
	$topic_tag_count       = 0;
	$empty_topic_tag_count = 0;

	// Users.
	if ( ! empty( $r['count_users'] ) ) {
		$user_count = bboss_bbp_get_total_users();
	}

	// Forums.
	if ( ! empty( $r['count_forums'] ) ) {
		$forum_count = wp_count_posts( bboss_bbp_get_forum_post_type() )->publish;
	}

	// Post statuses.
	$private = bboss_bbp_get_private_status_id();
	$spam    = bboss_bbp_get_spam_status_id();
	$trash   = bboss_bbp_get_trash_status_id();
	$closed  = bboss_bbp_get_closed_status_id();

	// Topics.
	if ( ! empty( $r['count_topics'] ) ) {
		$all_topics = wp_count_posts( bboss_bbp_get_topic_post_type() );

		// Published (publish + closed).
		$topic_count = $all_topics->publish + $all_topics->{$closed};

		if ( current_user_can( 'read_private_topics' ) || current_user_can( 'edit_others_topics' ) || current_user_can( 'view_trash' ) ) {

			// Declare empty arrays.
			$topics       = array();
			$topic_titles = array();

			// Private.
			$topics['private'] = ( ! empty( $r['count_private_topics'] ) && current_user_can( 'read_private_topics' ) ) ? (int) $all_topics->{$private} : 0;

			// Spam.
			$topics['spammed'] = ( ! empty( $r['count_spammed_topics'] ) && current_user_can( 'edit_others_topics' ) ) ? (int) $all_topics->{$spam} : 0;

			// Trash.
			$topics['trashed'] = ( ! empty( $r['count_trashed_topics'] ) && current_user_can( 'view_trash' ) ) ? (int) $all_topics->{$trash} : 0;

			// Total hidden (private + spam + trash).
			$topic_count_hidden = $topics['private'] + $topics['spammed'] + $topics['trashed'];

			// Generate the hidden topic count's title attribute.
			/* translators: %s: private topics count */
			$topic_titles[] = ! empty( $topics['private'] ) ? sprintf( __( 'Private: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $topics['private'] ) ) : '';
			/* translators: %s: spammed topics count */
			$topic_titles[] = ! empty( $topics['spammed'] ) ? sprintf( __( 'Spammed: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $topics['spammed'] ) ) : '';
			/* translators: %s: trashed topics count */
			$topic_titles[] = ! empty( $topics['trashed'] ) ? sprintf( __( 'Trashed: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $topics['trashed'] ) ) : '';

			// Compile the hidden topic title.
			$hidden_topic_title = implode( ' | ', array_filter( $topic_titles ) );
		}
	}

	// Replies.
	if ( ! empty( $r['count_replies'] ) ) {

		$all_replies = wp_count_posts( bboss_bbp_get_reply_post_type() );

		// Published.
		$reply_count = $all_replies->publish;

		if ( current_user_can( 'read_private_replies' ) || current_user_can( 'edit_others_replies' ) || current_user_can( 'view_trash' ) ) {

			// Declare empty arrays.
			$replies      = array();
			$reply_titles = array();

			// Private.
			$replies['private'] = ( ! empty( $r['count_private_replies'] ) && current_user_can( 'read_private_replies' ) ) ? (int) $all_replies->{$private} : 0;

			// Spam.
			$replies['spammed'] = ( ! empty( $r['count_spammed_replies'] ) && current_user_can( 'edit_others_replies' ) ) ? (int) $all_replies->{$spam} : 0;

			// Trash.
			$replies['trashed'] = ( ! empty( $r['count_trashed_replies'] ) && current_user_can( 'view_trash' ) ) ? (int) $all_replies->{$trash} : 0;

			// Total hidden (private + spam + trash).
			$reply_count_hidden = $replies['private'] + $replies['spammed'] + $replies['trashed'];

			// Generate the hidden topic count's title attribute.
			/* translators: %s: private replies count */
			$reply_titles[] = ! empty( $replies['private'] ) ? sprintf( __( 'Private: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $replies['private'] ) ) : '';
			/* translators: %s: spammed replies count */
			$reply_titles[] = ! empty( $replies['spammed'] ) ? sprintf( __( 'Spammed: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $replies['spammed'] ) ) : '';
			/* translators: %s: trashed replies count */
			$reply_titles[] = ! empty( $replies['trashed'] ) ? sprintf( __( 'Trashed: %s', 'buddyboss' ), bboss_bbp_number_format_i18n( $replies['trashed'] ) ) : '';

			// Compile the hidden replies title.
			$hidden_reply_title = implode( ' | ', array_filter( $reply_titles ) );

		}
	}

	// Topic Tags.
	if ( ! empty( $r['count_tags'] ) && bboss_bbp_allow_topic_tags() ) {

		// Get the count.
		$topic_tag_count = wp_count_terms( array( 'taxonomy' => bboss_bbp_get_topic_tag_tax_id(), 'hide_empty' => true ) );

		// Empty tags.
		if ( ! empty( $r['count_empty_tags'] ) && current_user_can( 'edit_topic_tags' ) ) {
			$empty_topic_tag_count = wp_count_terms( bboss_bbp_get_topic_tag_tax_id() ) - $topic_tag_count;
		}
	}

	// Tally the tallies.
	$counts = array_filter(
		array_map(
			'absint',
			compact(
				'user_count',
				'forum_count',
				'topic_count',
				'topic_count_hidden',
				'reply_count',
				'reply_count_hidden',
				'topic_tag_count',
				'empty_topic_tag_count'
			)
		)
	);

	// Define return value.
	$statistics = array();

	// Loop through and store the integer and i18n formatted counts.
	foreach ( $counts as $key => $count ) {
		$statistics[ $key ]         = bboss_bbp_number_format_i18n( $count );
		$statistics[ "{$key}_int" ] = $count;
	}

	// Add the hidden (topic/reply) count title attribute strings because we
	// don't need to run the math functions on these (see above).
	$statistics['hidden_topic_title'] = isset( $hidden_topic_title ) ? $hidden_topic_title : '';
	$statistics['hidden_reply_title'] = isset( $hidden_reply_title ) ? $hidden_reply_title : '';

	return (array) apply_filters( 'bbp_get_statistics', $statistics, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_statistics' ) && ! function_exists( 'bbp_get_statistics' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_statistics()}.
	 *
	 * @deprecated Use bboss_bbp_get_statistics() instead.
	 */
	function bbp_get_statistics( $args = '' ) {
		return bboss_bbp_get_statistics( $args );
	}
}
// @bbwt-com-end compat-layer


/** New/edit topic/reply helpers **********************************************/

/**
 * Filter anonymous post data
 *
 * We use REMOTE_ADDR here directly. If you are behind a proxy, you should
 * ensure that it is properly set, such as in wp-config.php, for your
 * environment. See {@link http://core.trac.wordpress.org/ticket/9235}
 *
 * Note that bbp_pre_anonymous_filters() is responsible for sanitizing each
 * of the filtered core anonymous values here.
 *
 * If there are any errors, those are directly added to {@link bbPress:errors}
 *
 * @since bbPress (r2734)
 *
 * @param mixed $args Optional. If no args are there, then $_POST values are
 *                     used.
 * @uses apply_filters() Calls 'bbp_pre_anonymous_post_author_name' with the
 *                        anonymous user name
 * @uses apply_filters() Calls 'bbp_pre_anonymous_post_author_email' with the
 *                        anonymous user email
 * @uses apply_filters() Calls 'bbp_pre_anonymous_post_author_website' with the
 *                        anonymous user website
 * @return bool|array False on errors, values in an array on success
 */
function bboss_bbp_filter_anonymous_post_data( $args = '' ) {

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'bbp_anonymous_name'    => ! empty( $_POST['bbp_anonymous_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bbp_anonymous_name'] ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the topic and reply handlers that call this (bbp_verify_nonce_request()) before anything is saved.
			'bbp_anonymous_email'   => ! empty( $_POST['bbp_anonymous_email'] ) ? sanitize_email( wp_unslash( $_POST['bbp_anonymous_email'] ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the topic and reply handlers that call this (bbp_verify_nonce_request()) before anything is saved.
			'bbp_anonymous_website' => ! empty( $_POST['bbp_anonymous_website'] ) ? sanitize_text_field( wp_unslash( $_POST['bbp_anonymous_website'] ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the topic and reply handlers that call this (bbp_verify_nonce_request()) before anything is saved.
		),
		'filter_anonymous_post_data'
	);

	// Filter variables and add errors if necessary
	$r['bbp_anonymous_name'] = apply_filters( 'bbp_pre_anonymous_post_author_name', $r['bbp_anonymous_name'] );
	if ( empty( $r['bbp_anonymous_name'] ) ) {
		bboss_bbp_add_error( 'bbp_anonymous_name', __( '<strong>ERROR</strong>: Invalid author name submitted!', 'buddyboss' ) );
	}

	$r['bbp_anonymous_email'] = apply_filters( 'bbp_pre_anonymous_post_author_email', $r['bbp_anonymous_email'] );
	if ( empty( $r['bbp_anonymous_email'] ) ) {
		bboss_bbp_add_error( 'bbp_anonymous_email', __( '<strong>ERROR</strong>: Invalid email address submitted!', 'buddyboss' ) );
	}

	// Website is optional
	$r['bbp_anonymous_website'] = apply_filters( 'bbp_pre_anonymous_post_author_website', $r['bbp_anonymous_website'] );

	// Return false if we have any errors
	$retval = bboss_bbp_has_errors() ? false : $r;

	// Finally, return sanitized data or false
	return apply_filters( 'bbp_filter_anonymous_post_data', $retval, $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_anonymous_post_data' ) && ! function_exists( 'bbp_filter_anonymous_post_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_anonymous_post_data()}.
	 *
	 * @deprecated Use bboss_bbp_filter_anonymous_post_data() instead.
	 */
	function bbp_filter_anonymous_post_data( $args = '' ) {
		return bboss_bbp_filter_anonymous_post_data( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check for duplicate topics/replies
 *
 * Check to make sure that a user is not making a duplicate post
 *
 * @since bbPress (r2763)
 *
 * @param array $post_data Contains information about the comment
 * @uses current_user_can() To check if the current user can throttle
 * @uses get_meta_sql() To generate the meta sql for checking anonymous email
 * @uses apply_filters() Calls 'bbp_check_for_duplicate_query' with the
 *                        duplicate check query and post data
 * @uses wpdb::get_var() To execute our query and get the var back
 * @uses get_post_meta() To get the anonymous user email post meta
 * @uses do_action() Calls 'bbp_post_duplicate_trigger' with the post data when
 *                    it is found that it is a duplicate
 * @return bool True if it is not a duplicate, false if it is
 */
function bboss_bbp_check_for_duplicate( $post_data = array() ) {

	// No duplicate checks for those who can throttle
	if ( current_user_can( 'throttle' ) ) {
		return true;
	}

	// Parse arguments against default values
	$r = bboss_bbp_parse_args(
		$post_data,
		array(
			'post_author'    => 0,
			'post_type'      => array( bboss_bbp_get_topic_post_type(), bboss_bbp_get_reply_post_type() ),
			'post_parent'    => 0,
			'post_content'   => '',
			'post_status'    => bboss_bbp_get_trash_status_id(),
			'anonymous_data' => false,
		),
		'check_for_duplicate'
	);

	// If reply/topic content is NULL then skip checking duplicate post
	if ( empty( $r['post_content'] ) ) {
		return true;
	}

	// Get the DB.
	$bbp_db = bboss_bbp_db();

	// Check for anonymous post
	if ( empty( $r['post_author'] ) && ( ! empty( $r['anonymous_data'] ) && ! empty( $r['anonymous_data']['bbp_anonymous_email'] ) ) ) {
		$clauses = get_meta_sql(
			array(
				array(
					'key'   => '_bbp_anonymous_email',
					'value' => sanitize_email( $r['anonymous_data']['bbp_anonymous_email'] ),
				),
			),
			'post',
			$bbp_db->posts,
			'ID'
		);

		$join  = $clauses['join'];
		$where = $clauses['where'];
	} else {
		$join = $where = '';
	}

	// Unslash $r to pass through DB->prepare()
	//
	// @see: http://bbpress.trac.wordpress.org/ticket/2185/
	// @see: http://core.trac.wordpress.org/changeset/23973/
	$r = function_exists( 'wp_unslash' ) ? wp_unslash( $r ) : stripslashes_deep( $r );

	// Prepare duplicate check query
	$query  = $bbp_db->prepare( "SELECT ID FROM {$bbp_db->posts} {$join} WHERE post_type = %s AND post_status != %s AND post_author = %d AND post_content = %s {$where}", $r['post_type'], $r['post_status'], $r['post_author'], $r['post_content'] );
	$query .= ! empty( $r['post_parent'] ) ? $bbp_db->prepare( ' AND post_parent = %d', $r['post_parent'] ) : '';
	$query .= ' LIMIT 1';
	$dupe   = apply_filters( 'bbp_check_for_duplicate_query', $query, $r );

	if ( $bbp_db->get_var( $dupe ) ) {
		do_action( 'bbp_check_for_duplicate_trigger', $post_data );
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_check_for_duplicate' ) && ! function_exists( 'bbp_check_for_duplicate' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_check_for_duplicate()}.
	 *
	 * @deprecated Use bboss_bbp_check_for_duplicate() instead.
	 */
	function bbp_check_for_duplicate( $post_data = array() ) {
		return bboss_bbp_check_for_duplicate( $post_data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check for flooding
 *
 * Check to make sure that a user is not making too many posts in a short amount
 * of time.
 *
 * @since bbPress (r2734)
 *
 * @param false|array $anonymous_data Optional - if it's an anonymous post. Do
 *                                     not supply if supplying $author_id.
 *                                     Should have key 'bbp_author_ip'.
 *                                     Should be sanitized (see
 *                                     {@link bboss_bbp_filter_anonymous_post_data()}
 *                                     for sanitization)
 * @param int         $author_id Optional. Supply if it's a post by a logged in user.
 *                                Do not supply if supplying $anonymous_data.
 * @uses get_option() To get the throttle time
 * @uses get_transient() To get the last posted transient of the ip
 * @uses bboss_bbp_get_user_last_posted() To get the last posted time of the user
 * @uses current_user_can() To check if the current user can throttle
 * @return bool True if there is no flooding, false if there is
 */
function bboss_bbp_check_for_flood( $anonymous_data = false, $author_id = 0 ) {

	// Option disabled. No flood checks.
	$throttle_time = get_option( '_bbp_throttle_time' );
	if ( empty( $throttle_time ) ) {
		return true;
	}

	// User is anonymous, so check a transient based on the IP
	if ( ! empty( $anonymous_data ) && is_array( $anonymous_data ) ) {
		$last_posted = get_transient( '_bbp_' . bboss_bbp_current_author_ip() . '_last_posted' );

		if ( ! empty( $last_posted ) && time() < $last_posted + $throttle_time ) {
			return false;
		}

		// User is logged in, so check their last posted time
	} elseif ( ! empty( $author_id ) ) {
		$author_id   = (int) $author_id;
		$last_posted = bboss_bbp_get_user_last_posted( $author_id );

		if ( isset( $last_posted ) && time() < $last_posted + $throttle_time && ! current_user_can( 'throttle' ) ) {
			return false;
		}
	} else {
		return false;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_check_for_flood' ) && ! function_exists( 'bbp_check_for_flood' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_check_for_flood()}.
	 *
	 * @deprecated Use bboss_bbp_check_for_flood() instead.
	 */
	function bbp_check_for_flood( $anonymous_data = false, $author_id = 0 ) {
		return bboss_bbp_check_for_flood( $anonymous_data, $author_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks topics and replies against the discussion moderation of blocked keys
 *
 * @since bbPress (r3581)
 *
 * @param array  $anonymous_data Anonymous user data
 * @param int    $author_id Topic or reply author ID
 * @param string $title The title of the content
 * @param string $content The content being posted
 * @uses bboss_bbp_is_user_keymaster() Allow keymasters to bypass blacklist
 * @uses bboss_bbp_current_author_ip() To get current user IP address
 * @uses bboss_bbp_current_author_ua() To get current user agent
 * @return bool True if test is passed, false if fail
 */
function bboss_bbp_check_for_moderation( $anonymous_data = false, $author_id = 0, $title = '', $content = '' ) {

	// Allow for moderation check to be skipped
	if ( apply_filters( 'bbp_bypass_check_for_moderation', false, $anonymous_data, $author_id, $title, $content ) ) {
		return true;
	}

	// Bail if keymaster is author
	if ( ! empty( $author_id ) && bboss_bbp_is_user_keymaster( $author_id ) ) {
		return true;
	}

	// Define local variable(s)
	$_post     = array();
	$match_out = '';

	/** Blacklist */

	// Get the moderation keys
	$blacklist = trim( get_option( 'moderation_keys' ) );

	// Bail if blacklist is empty
	if ( empty( $blacklist ) ) {
		return true;
	}

	/** User Data */

	// Map anonymous user data
	if ( ! empty( $anonymous_data ) ) {
		$_post['author'] = $anonymous_data['bbp_anonymous_name'];
		$_post['email']  = $anonymous_data['bbp_anonymous_email'];
		$_post['url']    = $anonymous_data['bbp_anonymous_website'];

		// Map current user data
	} elseif ( ! empty( $author_id ) ) {

		// Get author data
		$user = get_userdata( $author_id );

		// If data exists, map it
		if ( ! empty( $user ) ) {
			$_post['author'] = $user->display_name;
			$_post['email']  = $user->user_email;
			$_post['url']    = $user->user_url;
		}
	}

	// Current user IP and user agent
	$_post['user_ip'] = bboss_bbp_current_author_ip();
	$_post['user_ua'] = bboss_bbp_current_author_ua();

	// Post title and content
	$_post['title']   = $title;
	$_post['content'] = $content;

	/** Max Links */

	$max_links = get_option( 'comment_max_links' );
	if ( ! empty( $max_links ) ) {

		// How many links?
		$num_links = preg_match_all( '/<a [^>]*href/i', $content, $match_out );

		// Allow for bumping the max to include the user's URL
		$num_links = apply_filters( 'comment_max_links_url', $num_links, $_post['url'], $content );

		// Das ist zu viele links!
		if ( $num_links >= $max_links ) {
			return false;
		}
	}

	/** Words */

	// Get words separated by new lines
	$words = explode( "\n", $blacklist );

	// Loop through words
	foreach ( (array) $words as $word ) {

		// Trim the whitespace from the word
		$word = trim( $word );

		// Skip empty lines
		if ( empty( $word ) ) {
			continue; }

		// Do some escaping magic so that '#' chars in the
		// spam words don't break things:
		$word    = preg_quote( $word, '#' );
		$pattern = "#$word#i";

		// Loop through post data
		foreach ( $_post as $post_data ) {

			// Check each user data for current word
			if ( preg_match( $pattern, $post_data ) ) {

				// Post does not pass
				return false;
			}
		}
	}

	// Check passed successfully
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_check_for_moderation' ) && ! function_exists( 'bbp_check_for_moderation' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_check_for_moderation()}.
	 *
	 * @deprecated Use bboss_bbp_check_for_moderation() instead.
	 */
	function bbp_check_for_moderation( $anonymous_data = false, $author_id = 0, $title = '', $content = '' ) {
		return bboss_bbp_check_for_moderation( $anonymous_data, $author_id, $title, $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Checks topics and replies against the discussion blacklist of blocked keys
 *
 * @since bbPress (r3446)
 *
 * @param array  $anonymous_data Anonymous user data
 * @param int    $author_id Topic or reply author ID
 * @param string $title The title of the content
 * @param string $content The content being posted
 * @uses bboss_bbp_is_user_keymaster() Allow keymasters to bypass blacklist
 * @uses bboss_bbp_current_author_ip() To get current user IP address
 * @uses bboss_bbp_current_author_ua() To get current user agent
 * @return bool True if test is passed, false if fail
 */
function bboss_bbp_check_for_blacklist( $anonymous_data = false, $author_id = 0, $title = '', $content = '' ) {

	// Allow for blacklist check to be skipped
	if ( apply_filters( 'bbp_bypass_check_for_blacklist', false, $anonymous_data, $author_id, $title, $content ) ) {
		return true;
	}

	// Bail if keymaster is author
	if ( ! empty( $author_id ) && bboss_bbp_is_user_keymaster( $author_id ) ) {
		return true;
	}

	// Define local variable
	$_post = array();

	/** Blacklist */

	$blacklist_option_name = 'blacklist_keys';
	if ( function_exists( 'wp_check_comment_disallowed_list' ) ) {
		$blacklist_option_name = 'disallowed_keys';
	}

	// Get the moderation keys
	$blacklist = trim( get_option( $blacklist_option_name ) );

	// Bail if blacklist is empty
	if ( empty( $blacklist ) ) {
		return true;
	}

	/** User Data */

	// Map anonymous user data
	if ( ! empty( $anonymous_data ) ) {
		$_post['author'] = $anonymous_data['bbp_anonymous_name'];
		$_post['email']  = $anonymous_data['bbp_anonymous_email'];
		$_post['url']    = $anonymous_data['bbp_anonymous_website'];

		// Map current user data
	} elseif ( ! empty( $author_id ) ) {

		// Get author data
		$user = get_userdata( $author_id );

		// If data exists, map it
		if ( ! empty( $user ) ) {
			$_post['author'] = $user->display_name;
			$_post['email']  = $user->user_email;
			$_post['url']    = $user->user_url;
		}
	}

	// Current user IP and user agent
	$_post['user_ip'] = bboss_bbp_current_author_ip();
	$_post['user_ua'] = bboss_bbp_current_author_ua();

	// Post title and content
	$_post['title']   = $title;
	$_post['content'] = $content;

	/** Words */

	// Get words separated by new lines
	$words = explode( "\n", $blacklist );

	// Loop through words
	foreach ( (array) $words as $word ) {

		// Trim the whitespace from the word
		$word = trim( $word );

		// Skip empty lines
		if ( empty( $word ) ) {
			continue; }

		// Do some escaping magic so that '#' chars in the
		// spam words don't break things:
		$word    = preg_quote( $word, '#' );
		$pattern = "#$word#i";

		// Loop through post data
		foreach ( $_post as $post_data ) {

			// Check each user data for current word
			if ( preg_match( $pattern, $post_data ) ) {

				// Post does not pass
				return false;
			}
		}
	}

	// Check passed successfully
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_check_for_blacklist' ) && ! function_exists( 'bbp_check_for_blacklist' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_check_for_blacklist()}.
	 *
	 * @deprecated Use bboss_bbp_check_for_blacklist() instead.
	 */
	function bbp_check_for_blacklist( $anonymous_data = false, $author_id = 0, $title = '', $content = '' ) {
		return bboss_bbp_check_for_blacklist( $anonymous_data, $author_id, $title, $content );
	}
}
// @bbwt-com-end compat-layer


/** Subscriptions *************************************************************/

/**
 * Get the "Do Not Reply" email address to use when sending subscription emails.
 *
 * We make some educated guesses here based on the home URL. Filters are
 * available to customize this address further. In the future, we may consider
 * using `admin_email` instead, though this is not normally publicized.
 *
 * We use `$_SERVER['SERVER_NAME']` here to mimic similar functionality in
 * WordPress core. Previously, we used `get_home_url()` to use already validated
 * user input, but it was causing issues in some installations.
 *
 * @since bbPress (r5409)
 *
 * @see  wp_mail
 * @see  wp_notify_postauthor
 * @link https://bbpress.trac.wordpress.org/ticket/2618
 *
 * @return string
 */
function bboss_bbp_get_do_not_reply_address() {
	$sitename = strtolower( isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '' );
	if ( substr( $sitename, 0, 4 ) === 'www.' ) {
		$sitename = substr( $sitename, 4 );
	}
	return apply_filters( 'bbp_get_do_not_reply_address', 'noreply@' . $sitename );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_do_not_reply_address' ) && ! function_exists( 'bbp_get_do_not_reply_address' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_do_not_reply_address()}.
	 *
	 * @deprecated Use bboss_bbp_get_do_not_reply_address() instead.
	 */
	function bbp_get_do_not_reply_address() {
		return bboss_bbp_get_do_not_reply_address();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends notification emails for new replies to subscribed topics
 *
 * Gets new post's ID and check if there are subscribed users to that topic, and
 * if there are, send notifications
 *
 * Note: in bbPress 2.6, we've moved away from 1 email per subscriber to 1 email
 * with everyone BCC'd. This may have negative repercussions for email services
 * that limit the number of addresses in a BCC field (often to around 500.) In
 * those cases, we recommend unhooking this function and creating your own
 * custom emailer script.
 *
 * @since bbPress (r5413)
 *
 * @param int   $reply_id ID of the newly made reply
 * @param int   $topic_id ID of the topic of the reply
 * @param int   $forum_id ID of the forum of the reply
 * @param mixed $anonymous_data Array of anonymous user data
 * @param int   $reply_author ID of the topic author ID
 *
 * @uses bboss_is_enabled_subscription() To check if the subscriptions are active
 * @uses bboss_bbp_get_reply_id() To validate the reply ID
 * @uses bboss_bbp_get_topic_id() To validate the topic ID
 * @uses bboss_bbp_get_forum_id() To validate the forum ID
 * @uses bboss_bbp_get_reply() To get the reply
 * @uses bboss_bbp_is_reply_published() To make sure the reply is published
 * @uses bboss_bbp_get_topic_id() To validate the topic ID
 * @uses bboss_bbp_get_topic() To get the reply's topic
 * @uses bboss_bbp_is_topic_published() To make sure the topic is published
 * @uses bboss_bbp_get_reply_author_display_name() To get the reply author's display name
 * @uses do_action() Calls 'bbp_pre_notify_subscribers' with the reply id,
 *                    topic id and user id
 * @uses bboss_bbp_get_topic_subscribers() To get the topic subscribers
 * @uses apply_filters() Calls 'bbp_subscription_mail_message' with the
 *                    message, reply id, topic id and user id
 * @uses apply_filters() Calls 'bbp_subscription_mail_title' with the
 *                    topic title, reply id, topic id and user id
 * @uses apply_filters() Calls 'bbp_subscription_mail_headers'
 * @uses get_userdata() To get the user data
 * @uses wp_mail() To send the mail
 * @uses do_action() Calls 'bbp_post_notify_subscribers' with the reply id,
 *                    topic id and user id
 * @return bool True on success, false on failure
 */
function bboss_bbp_notify_topic_subscribers( $reply_id = 0, $topic_id = 0, $forum_id = 0, $anonymous_data = false, $reply_author = 0 ) {

	// Bail if subscriptions are turned off.
	if ( ! bboss_is_enabled_subscription( 'topic' ) ) {
		return false;
	}

	/** Validation */

	$reply_id = bboss_bbp_get_reply_id( $reply_id );
	$topic_id = bboss_bbp_get_topic_id( $topic_id );
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	/** Topic */

	// Bail if topic is not published.
	if ( ! bboss_bbp_is_topic_published( $topic_id ) ) {
		return false;
	}

	/** Reply */

	// Bail if reply is not published.
	if ( ! bboss_bbp_is_reply_published( $reply_id ) ) {
		return false;
	}

	// Poster name.
	$reply_author_name = bboss_bbp_get_reply_author_display_name( $reply_id );

	/** Mail */

	// Remove filters from reply content and topic title to prevent content
	// from being encoded with HTML entities, wrapped in paragraph tags, etc...
	remove_all_filters( 'bbp_get_reply_content' );
	remove_all_filters( 'bbp_get_topic_title' );
	add_filter( 'bbp_get_reply_content', 'convert_smilies', 20 );
	add_filter( 'bbp_get_reply_content', 'bb_mention_add_user_dynamic_link' );

	// Strip tags from text and setup mail data.
	$topic_title   = wp_strip_all_tags( bboss_bbp_get_topic_title( $topic_id ) );
	$topic_url     = get_permalink( $topic_id );
	$reply_content = bboss_bbp_kses_data( bboss_bbp_get_reply_content( $reply_id ) );

	// Check if link embed or link preview and append the content accordingly.
	if ( bboss_bbp_use_autoembed() ) {
		$link_embed = get_post_meta( $reply_id, '_link_embed', true );
		if ( empty( preg_replace( '/(?:<p>\s*<\/p>\s*)+|<p>(\s|(?:<br>|<\/br>|<br\/?>))*<\/p>/', '', $reply_content ) ) && ! empty( $link_embed ) ) {
			$reply_content .= bboss_bbp_make_clickable( $link_embed );
		} else {
			$reply_content = bboss_forums_link_preview( $reply_content, $reply_id );
		}
	}

	$reply_url = bboss_bbp_get_reply_url( $reply_id );

	$forum_title = wp_strip_all_tags( get_post_field( 'post_title', $forum_id ) );
	$forum_url   = esc_url( bboss_bbp_get_forum_permalink( $forum_id ) );

	$args = array(
		'tokens' => array(
			'forum.title'      => $forum_title,
			'forum.url'        => $forum_url,
			'discussion.title' => $topic_title,
			'discussion.url'   => $topic_url,
			'reply.id'         => $reply_id,
			'reply.url'        => $reply_url,
			'reply.content'    => $reply_content,
			'poster.name'      => $reply_author_name,
			'unsubscribe'      => $topic_url,
		),
	);

	// Get topic subscribers and bail if empty.
	$user_ids = bboss_bbp_get_topic_subscribers( $topic_id, true );

	// Dedicated filter to manipulate user ID's to send emails to.
	$user_ids = (array) apply_filters( 'bbp_topic_subscription_user_ids', $user_ids, $reply_id, $topic_id );
	if ( empty( $user_ids ) ) {
		return false;
	}

	/** Send it */

	do_action( 'bbp_pre_notify_subscribers', $reply_id, $topic_id, $user_ids );

	bboss_send_notifications_to_subscribers(
		array(
			'type'    => 'topic',
			'item_id' => $topic_id,
			'data'    => array(
				'reply_id'     => $reply_id,
				'author_id'    => $reply_author,
				'email_tokens' => $args,
			),
		)
	);

	do_action( 'bbp_post_notify_subscribers', $reply_id, $topic_id, $user_ids );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_notify_topic_subscribers' ) && ! function_exists( 'bbp_notify_topic_subscribers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_notify_topic_subscribers()}.
	 *
	 * @deprecated Use bboss_bbp_notify_topic_subscribers() instead.
	 */
	function bbp_notify_topic_subscribers( $reply_id = 0, $topic_id = 0, $forum_id = 0, $anonymous_data = false, $reply_author = 0 ) {
		return bboss_bbp_notify_topic_subscribers( $reply_id, $topic_id, $forum_id, $anonymous_data, $reply_author );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends notification emails for new topics to subscribed forums
 *
 * Gets new post's ID and check if there are subscribed users to that forum, and
 * if there are, send notifications
 *
 * Note: in bbPress 2.6, we've moved away from 1 email per subscriber to 1 email
 * with everyone BCC'd. This may have negative repercussions for email services
 * that limit the number of addresses in a BCC field (often to around 500.) In
 * those cases, we recommend unhooking this function and creating your own
 * custom emailer script.
 *
 * @since bbPress (r5156)
 *
 * @param int   $topic_id ID of the newly made reply
 * @param int   $forum_id ID of the forum for the topic
 * @param mixed $anonymous_data Array of anonymous user data
 * @param int   $topic_author ID of the topic author ID
 *
 * @uses bboss_is_enabled_subscription() To check if the subscriptions are active
 * @uses bboss_bbp_get_topic_id() To validate the topic ID
 * @uses bboss_bbp_get_forum_id() To validate the forum ID
 * @uses bboss_bbp_is_topic_published() To make sure the topic is published
 * @uses bboss_bbp_get_forum_subscribers() To get the forum subscribers
 * @uses bboss_bbp_get_topic_author_display_name() To get the topic author's display name
 * @uses do_action() Calls 'bbp_pre_notify_forum_subscribers' with the topic id,
 *                    forum id and user id
 * @uses apply_filters() Calls 'bbp_forum_subscription_mail_message' with the
 *                    message, topic id, forum id and user id
 * @uses apply_filters() Calls 'bbp_forum_subscription_mail_title' with the
 *                    topic title, topic id, forum id and user id
 * @uses apply_filters() Calls 'bbp_forum_subscription_mail_headers'
 * @uses get_userdata() To get the user data
 * @uses wp_mail() To send the mail
 * @uses do_action() Calls 'bbp_post_notify_forum_subscribers' with the topic,
 *                    id, forum id and user id
 * @return bool True on success, false on failure
 */
function bboss_bbp_notify_forum_subscribers( $topic_id = 0, $forum_id = 0, $anonymous_data = false, $topic_author = 0 ) {

	// Bail if subscriptions are turned off.
	if ( ! bboss_is_enabled_subscription( 'forum' ) && ! bboss_is_enabled_subscription( 'group' ) ) {
		return false;
	}

	/** Validation */

	$topic_id = bboss_bbp_get_topic_id( $topic_id );
	$forum_id = bboss_bbp_get_forum_id( $forum_id );

	/** Topic */

	// Bail if topic is not published.
	if ( ! bboss_bbp_is_topic_published( $topic_id ) ) {
		return false;
	}

	// Poster name.
	$topic_author_name = bboss_bbp_get_topic_author_display_name( $topic_id );

	/** Mail */

	// Remove filters from reply content and topic title to prevent content
	// from being encoded with HTML entities, wrapped in paragraph tags, etc...
	remove_all_filters( 'bbp_get_topic_content' );
	remove_all_filters( 'bbp_get_topic_title' );
	add_filter( 'bbp_get_topic_content', 'convert_smilies', 20 );
	add_filter( 'bbp_get_topic_content', 'bb_mention_add_user_dynamic_link' );

	// Strip tags from text and setup mail data.
	$topic_title   = wp_strip_all_tags( bboss_bbp_get_topic_title( $topic_id ) );
	$topic_content = bboss_bbp_kses_data( bboss_bbp_get_topic_content( $topic_id ) );
	$topic_url     = get_permalink( $topic_id );
	$forum_title   = wp_strip_all_tags( get_post_field( 'post_title', $forum_id ) );
	$forum_url     = esc_url( bboss_bbp_get_forum_permalink( $forum_id ) );

	// Check if link embed or link preview and append the content accordingly.
	if ( bboss_bbp_use_autoembed() ) {
		$link_embed = get_post_meta( $topic_id, '_link_embed', true );
		if ( empty( preg_replace( '/(?:<p>\s*<\/p>\s*)+|<p>(\s|(?:<br>|<\/br>|<br\/?>))*<\/p>/', '', $topic_content ) ) && ! empty( $link_embed ) ) {
			$topic_content .= bboss_bbp_make_clickable( $link_embed );
		} else {
			$topic_content = bboss_forums_link_preview( $topic_content, $topic_id );
		}
	}

	$args = array(
		'tokens' => array(
			'forum.title'        => $forum_title,
			'forum.url'          => $forum_url,
			'discussion.id'      => $topic_id,
			'discussion.title'   => $topic_title,
			'discussion.url'     => $topic_url,
			'discussion.content' => $topic_content,
			'poster.name'        => $topic_author_name,
			'unsubscribe'        => $forum_url,
		),
	);

	// Check if discussion is attached in a group then send group subscription notifications.
	$group_ids = bboss_is_active( 'groups' ) && function_exists( 'bboss_bbp_get_forum_group_ids' ) ? bboss_bbp_get_forum_group_ids( $forum_id ) : array();
	$item_id   = ( ! empty( $group_ids ) ? current( $group_ids ) : 0 );
	if ( bboss_is_active( 'groups' ) && bboss_is_enabled_subscription( 'group' ) && ! empty( $item_id ) ) {
		$type  = 'group';
		$group = bboss_groups_get_group( $item_id );

		if ( empty( $group ) ) {
			return false;
		}

		// Get group subscribers and bail if empty.
		$get_subscriptions = bboss_get_subscription_users(
			array(
				'item_id' => $item_id,
				'type'    => 'group',
				'count'   => false,
			),
			true
		);

		$user_ids = array();
		if ( ! empty( $get_subscriptions['subscriptions'] ) ) {
			$user_ids = array_filter( wp_parse_id_list( $get_subscriptions['subscriptions'] ) );
		}

		$args['tokens']['group.name'] = bboss_get_group_name( $group );
		$args['tokens']['group.url']  = esc_url( bboss_get_group_permalink( $group ) );
		$notification_from            = 'bb_groups_subscribed_discussion';
	} else {
		// Get topic subscribers and bail if empty.
		$user_ids          = bboss_bbp_get_forum_subscribers( $forum_id );
		$type              = 'forum';
		$item_id           = $forum_id;
		$notification_from = 'bb_forums_subscribed_discussion';
	}

	// Dedicated filter to manipulate user ID's to send emails to.
	$user_ids = (array) apply_filters( 'bbp_forum_subscription_user_ids', $user_ids, $topic_id, $forum_id );
	if ( empty( $user_ids ) ) {
		return false;
	}

	/** Send it */

	do_action( 'bbp_pre_notify_forum_subscribers', $topic_id, $forum_id, $user_ids );

	if ( empty( $item_id ) ) {
		return false;
	}

	bboss_send_notifications_to_subscribers(
		array(
			'type'              => $type,
			'item_id'           => $item_id,
			'notification_from' => $notification_from,
			'data'              => array(
				'topic_id'     => $topic_id,
				'author_id'    => bboss_bbp_get_topic_author_id( $topic_id ),
				'email_tokens' => $args,
			),
		)
	);

	do_action( 'bbp_post_notify_forum_subscribers', $topic_id, $forum_id, $user_ids );

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_notify_forum_subscribers' ) && ! function_exists( 'bbp_notify_forum_subscribers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_notify_forum_subscribers()}.
	 *
	 * @deprecated Use bboss_bbp_notify_forum_subscribers() instead.
	 */
	function bbp_notify_forum_subscribers( $topic_id = 0, $forum_id = 0, $anonymous_data = false, $topic_author = 0 ) {
		return bboss_bbp_notify_forum_subscribers( $topic_id, $forum_id, $anonymous_data, $topic_author );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sends notification emails for new replies to subscribed topics
 *
 * This function is deprecated. Please use: bboss_bbp_notify_topic_subscribers()
 *
 * @since bbPress (r2668)
 * @deprecated bbPress (r5412)
 *
 * @param int   $reply_id ID of the newly made reply
 * @param int   $topic_id ID of the topic of the reply
 * @param int   $forum_id ID of the forum of the reply
 * @param mixed $anonymous_data Array of anonymous user data
 * @param int   $reply_author ID of the topic author ID
 *
 * @return bool True on success, false on failure
 */
function bboss_bbp_notify_subscribers( $reply_id = 0, $topic_id = 0, $forum_id = 0, $anonymous_data = false, $reply_author = 0 ) {
	return bboss_bbp_notify_topic_subscribers( $reply_id, $topic_id, $forum_id, $anonymous_data, $reply_author );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_notify_subscribers' ) && ! function_exists( 'bbp_notify_subscribers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_notify_subscribers()}.
	 *
	 * @deprecated Use bboss_bbp_notify_subscribers() instead.
	 */
	function bbp_notify_subscribers( $reply_id = 0, $topic_id = 0, $forum_id = 0, $anonymous_data = false, $reply_author = 0 ) {
		return bboss_bbp_notify_subscribers( $reply_id, $topic_id, $forum_id, $anonymous_data, $reply_author );
	}
}
// @bbwt-com-end compat-layer


/** Queries *******************************************************************/

/**
 * Merge user defined arguments into defaults array.
 *
 * This function is used throughout Forums to allow for either a string or array
 * to be merged into another array. It is identical to wp_parse_args() except
 * it allows for arguments to be passively or aggressively filtered using the
 * optional $filter_key parameter.
 *
 * @since bbPress (r3839)
 *
 * @param string|array $args Value to merge with $defaults
 * @param array        $defaults Array that serves as the defaults.
 * @param string       $filter_key String to key the filters from
 * @return array Merged user defined values with defaults.
 */
function bboss_bbp_parse_args( $args, $defaults = array(), $filter_key = '' ) {

	// Setup a temporary array from $args
	if ( is_object( $args ) ) {
		$r = get_object_vars( $args );
	} elseif ( is_array( $args ) ) {
		$r =& $args;
	} else {
		wp_parse_str( $args, $r );
	}

	// Passively filter the args before the parse
	if ( ! empty( $filter_key ) ) {
		$r = apply_filters( 'bbp_before_' . $filter_key . '_parse_args', $r );
	}

	// Parse
	if ( is_array( $defaults ) && ! empty( $defaults ) ) {
		$r = array_merge( $defaults, $r );
	}

	// Aggressively filter the args after the parse
	if ( ! empty( $filter_key ) ) {
		$r = apply_filters( 'bbp_after_' . $filter_key . '_parse_args', $r );
	}

	// Return the parsed results
	return $r;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_parse_args' ) && ! function_exists( 'bbp_parse_args' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_parse_args()}.
	 *
	 * @deprecated Use bboss_bbp_parse_args() instead.
	 */
	function bbp_parse_args( $args, $defaults = array(), $filter_key = '' ) {
		return bboss_bbp_parse_args( $args, $defaults, $filter_key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds ability to include or exclude specific post_parent ID's
 *
 * @since bbPress (r2996)
 *
 * @deprecated bbPress (r5820)
 *
 * @global WP $wp
 * @param string   $where
 * @param WP_Query $object
 * @return string
 */
function bboss_bbp_query_post_parent__in( $where, $object = '' ) {
	global $wp;

	// Noop if WP core supports this already
	if ( in_array( 'post_parent__in', $wp->private_query_vars ) ) {
		return $where;
	}

	// Bail if no object passed
	if ( empty( $object ) ) {
		return $where;
	}

	// Only 1 post_parent so return $where
	if ( is_numeric( $object->query_vars['post_parent'] ) ) {
		return $where;
	}

	// Get the DB.
	$bbp_db = bboss_bbp_db();

	// Including specific post_parent's
	if ( ! empty( $object->query_vars['post_parent__in'] ) ) {
		$ids    = implode( ',', wp_parse_id_list( $object->query_vars['post_parent__in'] ) );
		$where .= " AND {$bbp_db->posts}.post_parent IN ($ids)";

		// Excluding specific post_parent's
	} elseif ( ! empty( $object->query_vars['post_parent__not_in'] ) ) {
		$ids    = implode( ',', wp_parse_id_list( $object->query_vars['post_parent__not_in'] ) );
		$where .= " AND {$bbp_db->posts}.post_parent NOT IN ($ids)";
	}

	// Return possibly modified $where
	return $where;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_query_post_parent__in' ) && ! function_exists( 'bbp_query_post_parent__in' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_query_post_parent__in()}.
	 *
	 * @deprecated Use bboss_bbp_query_post_parent__in() instead.
	 */
	function bbp_query_post_parent__in( $where, $object = '' ) {
		return bboss_bbp_query_post_parent__in( $where, $object );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the DB and get the last public post_id that has parent_id as post_parent
 *
 * @param int    $parent_id Parent id
 * @param string $post_type Post type. Defaults to 'post'
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses wp_cache_get() To check if there is a cache of the last child id
 * @uses wpdb::prepare() To prepare the query
 * @uses wpdb::get_var() To get the result of the query in a variable
 * @uses wp_cache_set() To set the cache for future use
 * @uses apply_filters() Calls 'bbp_get_public_child_last_id' with the child
 *                        id, parent id and post type
 * @return int The last active post_id
 */
function bboss_bbp_get_public_child_last_id( $parent_id = 0, $post_type = 'post' ) {
	$bbp_db = bboss_bbp_db();

	// Bail if nothing passed
	if ( empty( $parent_id ) ) {
		return false;
	}

	// The ID of the cached query
	$cache_id = 'bbp_parent_' . $parent_id . '_type_' . $post_type . '_child_last_id';

	// Check for cache and set if needed
	$child_id = wp_cache_get( $cache_id, 'bbpress_posts' );
	if ( false === $child_id ) {
		$post_status = array( bboss_bbp_get_public_status_id() );

		// Add closed status if topic post type
		if ( $post_type === bboss_bbp_get_topic_post_type() ) {
			$post_status[] = bboss_bbp_get_closed_status_id();
		}

		// Join post statuses together
		$post_status = "'" . implode( "', '", $post_status ) . "'";

		$child_id = $bbp_db->get_var( $bbp_db->prepare( "SELECT ID FROM {$bbp_db->posts} WHERE post_parent = %d AND post_status IN ( {$post_status} ) AND post_type = '%s' ORDER BY ID DESC LIMIT 1;", $parent_id, $post_type ) );
		wp_cache_set( $cache_id, $child_id, 'bbpress_posts' );
	}

	// Filter and return
	return apply_filters( 'bbp_get_public_child_last_id', (int) $child_id, $parent_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_public_child_last_id' ) && ! function_exists( 'bbp_get_public_child_last_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_public_child_last_id()}.
	 *
	 * @deprecated Use bboss_bbp_get_public_child_last_id() instead.
	 */
	function bbp_get_public_child_last_id( $parent_id = 0, $post_type = 'post' ) {
		return bboss_bbp_get_public_child_last_id( $parent_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the DB and get a count of public children
 *
 * @param int    $parent_id Parent id
 * @param string $post_type Post type. Defaults to 'post'
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses wp_cache_get() To check if there is a cache of the children count
 * @uses wpdb::prepare() To prepare the query
 * @uses wpdb::get_var() To get the result of the query in a variable
 * @uses wp_cache_set() To set the cache for future use
 * @uses apply_filters() Calls 'bbp_get_public_child_count' with the child
 *                        count, parent id and post type
 * @return int The number of children
 */
function bboss_bbp_get_public_child_count( $parent_id = 0, $post_type = 'post' ) {
	$bbp_db = bboss_bbp_db();

	// Bail if nothing passed
	if ( empty( $parent_id ) ) {
		return false;
	}

	// The ID of the cached query
	$cache_id = 'bbp_parent_' . $parent_id . '_type_' . $post_type . '_child_count';

	// Check for cache and set if needed
	$child_count = wp_cache_get( $cache_id, 'bbpress_posts' );
	if ( false === $child_count ) {
		$post_status = array( bboss_bbp_get_public_status_id() );

		// Add closed status if topic post type
		if ( $post_type === bboss_bbp_get_topic_post_type() ) {
			$post_status[] = bboss_bbp_get_closed_status_id();
		}

		// Join post statuses together
		$post_status = "'" . implode( "', '", $post_status ) . "'";
		$child_count = $bbp_db->get_var( $bbp_db->prepare( "SELECT COUNT(ID) FROM {$bbp_db->posts} WHERE post_parent = %d AND post_status IN ( {$post_status} ) AND post_type = '%s';", $parent_id, $post_type ) );
		wp_cache_set( $cache_id, $child_count, 'bbpress_posts' );
	}

	// Filter and return
	return apply_filters( 'bbp_get_public_child_count', (int) $child_count, $parent_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_public_child_count' ) && ! function_exists( 'bbp_get_public_child_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_public_child_count()}.
	 *
	 * @deprecated Use bboss_bbp_get_public_child_count() instead.
	 */
	function bbp_get_public_child_count( $parent_id = 0, $post_type = 'post' ) {
		return bboss_bbp_get_public_child_count( $parent_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the DB and get a the child id's of public children
 *
 * @param int     $parent_id Parent id
 * @param string  $post_type Post type. Defaults to 'post'
 * @param boolean $force_cache flag to update cache
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses wp_cache_get() To check if there is a cache of the children
 * @uses wpdb::prepare() To prepare the query
 * @uses wpdb::get_col() To get the result of the query in an array
 * @uses wp_cache_set() To set the cache for future use
 * @uses apply_filters() Calls 'bbp_get_public_child_ids' with the child ids,
 *                        parent id and post type
 * @return array The array of children
 */
function bboss_bbp_get_public_child_ids( $parent_id = 0, $post_type = 'post' ) {
	// Bail if nothing passed
	if ( empty( $parent_id ) || empty( $post_type ) ) {
		return array();
	}

	// Which statuses
	switch ( $post_type ) {

		// Forum
		case bboss_bbp_get_forum_post_type():
			$post_status = bboss_bbp_get_public_forum_statuses();
			break;

		// Topic
		case bboss_bbp_get_topic_post_type():
			$post_status = bboss_bbp_get_public_topic_statuses();
			break;

		// Reply
		case bboss_bbp_get_reply_post_type():
		default:
			$post_status = bboss_bbp_get_public_reply_statuses();
			break;
	}

	$query = new WP_Query(
		array(
			'fields'                 => 'ids',
			'post_parent'            => $parent_id,
			'post_status'            => $post_status,
			'post_type'              => $post_type,
			'posts_per_page'         => -1,
			'orderby'                => array(
				'post_date' => 'DESC',
				'ID'        => 'DESC',
			),

			// Performance
			'nopaging'               => true,
			'suppress_filters'       => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- internal forum/moderation lookup; bbPress applies its own visibility rules, extra query filters must not change the set.
			'update_post_term_cache' => false,
			'update_post_meta_cache' => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
		)
	);

	$child_ids = ! empty( $query->posts )
		? $query->posts
		: array();

	unset( $query );

	// Filter & return
	return (array) apply_filters( 'bbp_get_public_child_ids', $child_ids, $parent_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_public_child_ids' ) && ! function_exists( 'bbp_get_public_child_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_public_child_ids()}.
	 *
	 * @deprecated Use bboss_bbp_get_public_child_ids() instead.
	 */
	function bbp_get_public_child_ids( $parent_id = 0, $post_type = 'post' ) {
		return bboss_bbp_get_public_child_ids( $parent_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the DB and get the child id's of all children.
 *
 * @param int    $parent_id Parent id
 * @param string $post_type Post type. Defaults to 'post'
 * @uses bboss_bbp_get_topic_post_type() To get the topic post type
 * @uses wp_cache_get() To check if there is a cache of the children
 * @uses wpdb::prepare() To prepare the query
 * @uses wpdb::get_col() To get the result of the query in an array
 * @uses wp_cache_set() To set the cache for future use
 * @uses apply_filters() Calls 'bbp_get_public_child_ids' with the child ids,
 *                        parent id and post type
 * @return array The array of children
 */
function bboss_bbp_get_all_child_ids( $parent_id = 0, $post_type = 'post' ) {
	$bbp_db = bboss_bbp_db();

	// Bail if nothing passed
	if ( empty( $parent_id ) || empty( $post_type ) ) {
		return array();
	}

	// The ID of the cached query
	$cache_id = 'bbp_parent_all_' . $parent_id . '_type_' . $post_type . '_child_ids';

	// Check for cache and set if needed
	$child_ids = wp_cache_get( $cache_id, 'bbpress_posts' );
	if ( empty( $child_ids ) ) {

		// Join post statuses to specifically exclude together
		$not_in      = array( 'draft', 'future' );
		$post_status = "'" . implode( "', '", $not_in ) . "'";
		$child_ids   = $bbp_db->get_col( $bbp_db->prepare( "SELECT ID FROM {$bbp_db->posts} WHERE post_parent = %d AND post_status NOT IN ( {$post_status} ) AND post_type = '%s' ORDER BY ID DESC;", $parent_id, $post_type ) );
		wp_cache_set( $cache_id, $child_ids, 'bbpress_posts' );
	}

	// Filter and return
	return apply_filters( 'bbp_get_all_child_ids', $child_ids, (int) $parent_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_all_child_ids' ) && ! function_exists( 'bbp_get_all_child_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_all_child_ids()}.
	 *
	 * @deprecated Use bboss_bbp_get_all_child_ids() instead.
	 */
	function bbp_get_all_child_ids( $parent_id = 0, $post_type = 'post' ) {
		return bboss_bbp_get_all_child_ids( $parent_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prime familial post caches.
 *
 * This function uses _prime_post_caches() to prepare the object cache for
 * imminent requests to post objects that aren't naturally cached by the primary
 * WP_Query calls themselves. Post author caches are also primed.
 *
 * This is triggered when a `update_post_family_cache` argument is set to true.
 *
 * Also see: bboss_bbp_update_post_author_caches()
 *
 * @since 2.6.0 bbPress (r6699)
 *
 * @param array $objects Array of objects, fresh from a query.
 *
 * @return bool True if some IDs were cached
 */
function bboss_bbp_update_post_family_caches( $objects = array() ) {

	// Bail if no posts.
	if ( empty( $objects ) ) {
		return false;
	}

	// Default value.
	$post_ids = array();

	// Filter the types of IDs to prime.
	$ids = apply_filters(
		'bbp_update_post_family_caches',
		array(
			'_bbp_last_active_id',
			'_bbp_last_reply_id',
			'_bbp_last_topic_id',
			'_bbp_reply_to',
		),
		$objects
	);

	// Get the last active IDs.
	foreach ( $objects as $object ) {
		$object = get_post( $object );

		// Skip if post ID is empty.
		if ( empty( $object->ID ) ) {
			continue;
		}

		// Meta IDs.
		foreach ( $ids as $key ) {
			$post_ids[] = get_post_meta( $object->ID, $key, true );
		}

		// This post ID is already cached, but the post author may not be.
		$post_ids[] = $object->ID;
	}

	// Unique, non-zero values.
	$post_ids = bboss_bbp_get_unique_array_values( $post_ids );

	// Bail if no IDs to prime.
	if ( empty( $post_ids ) ) {
		return false;
	}

	// Prime post caches.
	// _prime_post_caches() is public since WP 6.1; guard for WP 6.0 compat.
	if ( function_exists( '_prime_post_caches' ) ) {
		_prime_post_caches( $post_ids, true, true );
	}

	// Prime post author caches.
	bboss_bbp_update_post_author_caches( $post_ids );

	// Return.
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_update_post_family_caches' ) && ! function_exists( 'bbp_update_post_family_caches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_update_post_family_caches()}.
	 *
	 * @deprecated Use bboss_bbp_update_post_family_caches() instead.
	 */
	function bbp_update_post_family_caches( $objects = array() ) {
		return bboss_bbp_update_post_family_caches( $objects );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prime post author caches.
 *
 * This function uses cache_users() to prepare the object cache for
 * imminent requests to user objects that aren't naturally cached by the primary
 * WP_Query calls themselves.
 *
 * This is triggered when a `update_post_author_cache` argument is set to true.
 *
 * @since 2.6.0 bbPress (r6699)
 *
 * @param array $objects Array of objects, fresh from a query.
 *
 * @return bool True if some IDs were cached
 */
function bboss_bbp_update_post_author_caches( $objects = array() ) {

	// Bail if no posts.
	if ( empty( $objects ) ) {
		return false;
	}

	// Default value.
	$user_ids = array();

	// Get the user IDs (could use wp_list_pluck() if this is ever a bottleneck).
	foreach ( $objects as $object ) {
		$object = get_post( $object );

		// Skip if post does not have an author ID.
		if ( empty( $object->post_author ) ) {
			continue;
		}

		// If post exists, add post author to the array.
		$user_ids[] = (int) $object->post_author;
	}

	// Unique, non-zero values.
	$user_ids = bboss_bbp_get_unique_array_values( $user_ids );

	// Bail if no IDs to prime.
	if ( empty( $user_ids ) ) {
		return false;
	}

	// Try to prime user caches.
	cache_users( $user_ids );

	// Return.
	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_update_post_author_caches' ) && ! function_exists( 'bbp_update_post_author_caches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_update_post_author_caches()}.
	 *
	 * @deprecated Use bboss_bbp_update_post_author_caches() instead.
	 */
	function bbp_update_post_author_caches( $objects = array() ) {
		return bboss_bbp_update_post_author_caches( $objects );
	}
}
// @bbwt-com-end compat-layer


/** Globals *******************************************************************/

/**
 * Get the unfiltered value of a global $post's key
 *
 * Used most frequently when editing a forum/topic/reply
 *
 * @since bbPress (r3694)
 *
 * @global WP_Query $post
 * @param string $field Name of the key
 * @param string $context How to sanitize - raw|edit|db|display|attribute|js
 * @return string Field value
 */
function bboss_bbp_get_global_post_field( $field = 'ID', $context = 'edit' ) {
	global $post;

	$retval = isset( $post->$field ) ? $post->$field : '';
	$retval = sanitize_post_field( $field, $retval, $post->ID, $context );

	return apply_filters( 'bbp_get_global_post_field', $retval, $post );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_global_post_field' ) && ! function_exists( 'bbp_get_global_post_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_global_post_field()}.
	 *
	 * @deprecated Use bboss_bbp_get_global_post_field() instead.
	 */
	function bbp_get_global_post_field( $field = 'ID', $context = 'edit' ) {
		return bboss_bbp_get_global_post_field( $field, $context );
	}
}
// @bbwt-com-end compat-layer


/** Nonces ********************************************************************/

/**
 * Makes sure the user requested an action from another page on this site.
 *
 * To avoid security exploits within the theme.
 *
 * @since bbPress (r4022)
 *
 * @uses do_action() Calls 'bbp_check_referer' on $action.
 * @param string $action Action nonce
 * @param string $query_arg where to look for nonce in $_REQUEST
 */
function bboss_bbp_verify_nonce_request( $action = '', $query_arg = '_wpnonce' ) {

	/** Home URL */

	// Parse home_url() into pieces to remove query-strings, strange characters,
	// and other funny things that plugins might to do to it.
	$parsed_home = wp_parse_url( home_url( '/', ( is_ssl() ? 'https' : 'http' ) ) );

	// Maybe include the port, if it's included
	if ( isset( $parsed_home['port'] ) ) {
		$parsed_host = $parsed_home['host'] . ':' . $parsed_home['port'];
	} else {
		$parsed_host = $parsed_home['host'];
	}

	// Set the home URL for use in comparisons
	$home_url = trim( strtolower( $parsed_home['scheme'] . '://' . $parsed_host . $parsed_home['path'] ), '/' );

	/** Requested URL */

	// Maybe include the port, if it's included in home_url().
	$http_host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	if ( isset( $parsed_home['port'] ) && false === strpos( $http_host, ':' ) ) {
		$request_host = $http_host . ':' . ( isset( $_SERVER['SERVER_PORT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_PORT'] ) ) : '' );
	} else {
		$request_host = $http_host;
	}

	// Build the currently requested URL
	$scheme        = bboss_bbp_get_url_scheme();
	$request_uri   = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$requested_url = strtolower( $scheme . $request_host . $request_uri );

	/** Look for match */

	// Filter the requested URL, for configurations like reverse proxying
	$matched_url = apply_filters( 'bbp_verify_nonce_request_url', $requested_url );

	// Check the nonce
	$result = isset( $_REQUEST[ $query_arg ] ) ? wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) ), $action ) : false;

	// Nonce check failed
	if ( empty( $result ) || empty( $action ) || ( strpos( $matched_url, $home_url ) !== 0 ) ) {
		$result = false;
	}

	// Do extra things
	do_action( 'bbp_verify_nonce_request', $action, $result );

	return $result;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_verify_nonce_request' ) && ! function_exists( 'bbp_verify_nonce_request' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_verify_nonce_request()}.
	 *
	 * @deprecated Use bboss_bbp_verify_nonce_request() instead.
	 */
	function bbp_verify_nonce_request( $action = '', $query_arg = '_wpnonce' ) {
		return bboss_bbp_verify_nonce_request( $action, $query_arg );
	}
}
// @bbwt-com-end compat-layer


/** Feeds *********************************************************************/

/**
 * This function is hooked into the WordPress 'request' action and is
 * responsible for sniffing out the query vars and serving up RSS2 feeds if
 * the stars align and the user has requested a feed of any Forums type.
 *
 * @since bbPress (r3171)
 *
 * @param array $query_vars
 * @return array
 */
function bboss_bbp_request_feed_trap( $query_vars = array() ) {

	// Looking at a feed
	if ( isset( $query_vars['feed'] ) ) {

		// Forum/Topic/Reply Feed
		if ( isset( $query_vars['post_type'] ) ) {

			// Matched post type
			$post_type = false;

			// Post types to check
			$post_types = array(
				bboss_bbp_get_forum_post_type(),
				bboss_bbp_get_topic_post_type(),
				bboss_bbp_get_reply_post_type(),
			);

			// Cast query vars as array outside of foreach loop
			$qv_array = (array) $query_vars['post_type'];

			// Check if this query is for a Forums post type
			foreach ( $post_types as $bbp_pt ) {
				if ( in_array( $bbp_pt, $qv_array, true ) ) {
					$post_type = $bbp_pt;
					break;
				}
			}

			// Looking at a Forums post type
			if ( ! empty( $post_type ) ) {

				// Supported select query vars
				$select_query_vars = array(
					'p'        => false,
					'name'     => false,
					$post_type => false,
				);

				// Setup matched variables to select
				foreach ( $query_vars as $key => $value ) {
					if ( isset( $select_query_vars[ $key ] ) ) {
						$select_query_vars[ $key ] = $value;
					}
				}

				// Remove any empties
				$select_query_vars = array_filter( $select_query_vars );

				// What Forums post type are we looking for feeds on?
				switch ( $post_type ) {

					// Forum
					case bboss_bbp_get_forum_post_type():
						// Define local variable(s)
						$meta_query = array();

						// Single forum
						if ( ! empty( $select_query_vars ) ) {

							// Load up our own query
							query_posts(
								array_merge(
									array(
										'post_type' => bboss_bbp_get_forum_post_type(),
										'feed'      => true,
									),
									$select_query_vars
								)
							);

							// Restrict to specific forum ID
							$meta_query = array(
								array(
									'key'     => '_bbp_forum_id',
									'value'   => bboss_bbp_get_forum_id(),
									'type'    => 'numeric',
									'compare' => '=',
								),
							);
						}

						// Only forum replies
						if ( ! empty( $_GET['type'] ) && ( bboss_bbp_get_reply_post_type() === $_GET['type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only selects which feed to output.

							// The query
							$the_query = array(
								'author'         => 0,
								'feed'           => true,
								'post_type'      => bboss_bbp_get_reply_post_type(),
								'post_parent'    => 'any',
								'post_status'    => bboss_bbp_get_public_reply_statuses(),
								'posts_per_page' => bboss_bbp_get_replies_per_rss_page(),
								'order'          => 'DESC',
								'meta_query'     => $meta_query,
							);

							// Output the feed
							bboss_bbp_display_replies_feed_rss2( $the_query );

							// Only forum topics
						} elseif ( ! empty( $_GET['type'] ) && ( bboss_bbp_get_topic_post_type() === $_GET['type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only selects which feed to output.

							// The query
							$the_query = array(
								'author'         => 0,
								'feed'           => true,
								'post_type'      => bboss_bbp_get_topic_post_type(),
								'post_parent'    => 'any',
								'post_status'    => bboss_bbp_get_public_topic_statuses(),
								'posts_per_page' => bboss_bbp_get_topics_per_rss_page(),
								'order'          => 'DESC',
							);

							// Output the feed
							bboss_bbp_display_topics_feed_rss2( $the_query );

							// All forum topics and replies
						} else {

							// Exclude private/hidden forums if not looking at single
							if ( empty( $select_query_vars ) ) {
								$meta_query = array( bboss_bbp_exclude_forum_ids( 'meta_query' ) );
							}

							// The query
							$the_query = array(
								'author'         => 0,
								'feed'           => true,
								'post_type'      => array( bboss_bbp_get_reply_post_type(), bboss_bbp_get_topic_post_type() ),
								'post_parent'    => 'any',
								'post_status'    => bboss_bbp_get_public_topic_statuses(),
								'posts_per_page' => bboss_bbp_get_replies_per_rss_page(),
								'order'          => 'DESC',
								'meta_query'     => $meta_query,
							);

							// Output the feed
							bboss_bbp_display_replies_feed_rss2( $the_query );
						}

						break;

					// Topic feed - Show replies
					case bboss_bbp_get_topic_post_type():
						// Single topic
						if ( ! empty( $select_query_vars ) ) {

							// Load up our own query
							query_posts(
								array_merge(
									array(
										'post_type' => bboss_bbp_get_topic_post_type(),
										'feed'      => true,
									),
									$select_query_vars
								)
							);

							// Output the feed
							bboss_bbp_display_replies_feed_rss2( array( 'feed' => true ) );

							// All topics
						} else {

							// The query
							$the_query = array(
								'author'         => 0,
								'feed'           => true,
								'post_parent'    => 'any',
								'posts_per_page' => bboss_bbp_get_topics_per_rss_page(),
								'show_stickies'  => false,
							);

							// Output the feed
							bboss_bbp_display_topics_feed_rss2( $the_query );
						}

						break;

					// Replies
					case bboss_bbp_get_reply_post_type():
						// The query
						$the_query = array(
							'posts_per_page' => bboss_bbp_get_replies_per_rss_page(),
							'meta_query'     => array( array() ),
							'feed'           => true,
						);

						// All replies
						if ( empty( $select_query_vars ) ) {
							bboss_bbp_display_replies_feed_rss2( $the_query );
						}

						break;
				}
			}

			// Single Topic Vview
		} elseif ( isset( $query_vars[ bboss_bbp_get_view_rewrite_id() ] ) ) {

			// Get the view
			$view = $query_vars[ bboss_bbp_get_view_rewrite_id() ];

			// We have a view to display a feed
			if ( ! empty( $view ) ) {

				// Get the view query
				$the_query = bboss_bbp_get_view_query_args( $view );

				// Output the feed
				bboss_bbp_display_topics_feed_rss2( $the_query );
			}
		}

		// @todo User profile feeds
	}

	// No feed so continue on
	return $query_vars;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_request_feed_trap' ) && ! function_exists( 'bbp_request_feed_trap' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_request_feed_trap()}.
	 *
	 * @deprecated Use bboss_bbp_request_feed_trap() instead.
	 */
	function bbp_request_feed_trap( $query_vars = array() ) {
		return bboss_bbp_request_feed_trap( $query_vars );
	}
}
// @bbwt-com-end compat-layer


/** Templates ******************************************************************/

/**
 * Used to guess if page exists at requested path
 *
 * @since bbPress (r3304)
 *
 * @uses get_option() To see if pretty permalinks are enabled
 * @uses get_page_by_path() To see if page exists at path
 *
 * @param string $path
 * @return mixed False if no page, Page object if true
 */
function bboss_bbp_get_page_by_path( $path = '' ) {

	// Default to false
	$retval = false;

	// Path is not empty
	if ( ! empty( $path ) ) {

		// Pretty permalinks are on so path might exist
		if ( get_option( 'permalink_structure' ) ) {
			$retval = get_page_by_path( $path );
		}
	}

	return apply_filters( 'bbp_get_page_by_path', $retval, $path );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_page_by_path' ) && ! function_exists( 'bbp_get_page_by_path' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_page_by_path()}.
	 *
	 * @deprecated Use bboss_bbp_get_page_by_path() instead.
	 */
	function bbp_get_page_by_path( $path = '' ) {
		return bboss_bbp_get_page_by_path( $path );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sets the 404 status.
 *
 * Used primarily with topics/replies inside hidden forums.
 *
 * @since bbPress (r3051)
 *
 * @global WP_Query $wp_query
 * @uses WP_Query::set_404()
 */
function bboss_bbp_set_404() {
	global $wp_query;

	if ( ! isset( $wp_query ) ) {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Conditional query tags do not work before the query is run. Before then, they always return false.', 'buddyboss' ), '3.1' );
		return false;
	}

	$wp_query->set_404();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_set_404' ) && ! function_exists( 'bbp_set_404' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_set_404()}.
	 *
	 * @deprecated Use bboss_bbp_set_404() instead.
	 */
	function bbp_set_404() {
		return bboss_bbp_set_404();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render forum/topic subscriber into background.
 *
 * @since BuddyBoss 1.9.0
 *
 * @param array  $user_ids   Array of members ids.
 * @param string $email_type Email type.
 * @param int    $sender_id  Sender user id.
 * @param string $meta_key   Meta key to verify the notification enabled or not.
 * @param array  $args       Array of email arguments with token.
 */
function bboss_render_email_notify_subscribers( $user_ids, $email_type, $sender_id, $meta_key, $args ) {

	if ( empty( $user_ids ) ) {
		return;
	}

	// Loop through users.
	foreach ( (array) $user_ids as $user_id ) {

		// Don't send notifications to the person who made the post.
		if ( ! empty( $sender_id ) && (int) $user_id === (int) $sender_id ) {
			continue;
		}

		// Bail if member opted out of receiving this email.
		if ( false === bboss_is_notification_enabled( $user_id, $meta_key ) ) {
			continue;
		}

		if ( true === (bool) apply_filters( 'bb_is_recipient_moderated', false, $user_id, $sender_id ) ) {
			continue;
		}

		// Send notification email.
		bboss_send_email( $email_type, (int) $user_id, $args );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_render_email_notify_subscribers' ) && ! function_exists( 'bb_render_email_notify_subscribers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_render_email_notify_subscribers()}.
	 *
	 * @deprecated Use bboss_render_email_notify_subscribers() instead.
	 */
	function bb_render_email_notify_subscribers( $user_ids, $email_type, $sender_id, $meta_key, $args ) {
		return bboss_render_email_notify_subscribers( $user_ids, $email_type, $sender_id, $meta_key, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will get all parent ids of the topic replies.
 *
 * @since BuddyBoss 2.0.6
 *
 * @param int    $topic_id  Topic ID.
 * @param string $post_type Post type.
 *
 * @return array Array of topic parent reply ids.
 */
function bboss_get_parent_replies_ids( $topic_id, $post_type = 'post' ) {

	// Bail if nothing passed.
	if ( empty( $topic_id ) || empty( $post_type ) ) {
		return array();
	}
	$cache_id   = 'bb_parent_all_' . $topic_id . '_type_' . $post_type . '_parent_ids';
	$parent_ids = wp_cache_get( $cache_id, 'bbpress_posts' );

	// If nothing is found, build the object.
	if ( false === $parent_ids ) {
		$post_status = "'" . implode( "','", array( bboss_bbp_get_public_status_id() ) ) . "'";
		// WP_Query arguments.
		$args = array(
			'fields'         => 'ids',
			'post_parent'    => $topic_id,
			'posts_per_page' => - 1,
			'post_type'      => $post_type,
			'post_status'    => $post_status,
			'meta_query'     => array(
				array(
					'key'     => '_bbp_reply_to',
					'compare' => 'NOT EXISTS',
				),
			),
		);

		$get_replies_parent = new WP_Query( $args );

		if ( ! is_wp_error( $get_replies_parent ) && $get_replies_parent->have_posts() ) {
			$parent_ids = $get_replies_parent->posts;
			// Cache the whole WP_Query object in the cache.
			wp_cache_set( $cache_id, $parent_ids, 'bbpress_posts' );
		}
	}

	// Filter and return.
	return apply_filters( 'bb_get_parent_replies_ids', $parent_ids, (int) $topic_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_parent_replies_ids' ) && ! function_exists( 'bb_get_parent_replies_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_parent_replies_ids()}.
	 *
	 * @deprecated Use bboss_get_parent_replies_ids() instead.
	 */
	function bb_get_parent_replies_ids( $topic_id, $post_type = 'post' ) {
		return bboss_get_parent_replies_ids( $topic_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return array of bbPress registered post types
 *
 * @since 2.6.0 bbPress (r6813)
 *
 * @param array $args Array of arguments to pass into `get_post_types()`
 *
 * @return array
 */
function bboss_bbp_get_post_types( $args = array() ) {

	// Parse args
	$r = bboss_bbp_parse_args(
		$args,
		array(
			'source' => 'bbpress',
		),
		'get_post_types'
	);

	// Return post types
	return get_post_types( $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_post_types' ) && ! function_exists( 'bbp_get_post_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_post_types()}.
	 *
	 * @deprecated Use bboss_bbp_get_post_types() instead.
	 */
	function bbp_get_post_types( $args = array() ) {
		return bboss_bbp_get_post_types( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Assist pagination by returning correct page number for sub-forums.
 *
 * @since BuddyBoss 2.2.4
 *
 * @uses  get_query_var() To get the 'forum-paged' value.
 *
 * @return int Current page number
 */
function bboss_get_forum_paged() {
	global $wp_query;

	// Check the query var.
	if ( get_query_var( 'forum-paged' ) ) {
		$paged = get_query_var( 'forum-paged' );

		// Check query paged.
	} elseif ( ! empty( $wp_query->query['forum-paged'] ) ) {
		$paged = $wp_query->query['forum-paged'];
	} elseif ( isset( $_GET['forum-paged'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged = intval( $_GET['forum-paged'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	// Paged found.
	if ( ! empty( $paged ) ) {
		return (int) $paged;
	}

	// Default to first page.
	return 1;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_forum_paged' ) && ! function_exists( 'bb_get_forum_paged' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_forum_paged()}.
	 *
	 * @deprecated Use bboss_get_forum_paged() instead.
	 */
	function bb_get_forum_paged() {
		return bboss_get_forum_paged();
	}
}
// @bbwt-com-end compat-layer


/**
 * Never let a numeric value be less than zero.
 *
 * @since bbPress 2.6.0 (r6300)
 * @since BuddyBoss 2.4.00
 *
 * @param int $number
 */
function bboss_bbp_number_not_negative( $number = 0 ) {

	// Protect against formatted strings.
	if ( is_string( $number ) ) {
		$number = wp_strip_all_tags( $number );                               // No HTML.
		$number = preg_replace( '/[^0-9-]/', '', $number ); // No number-format.

		// Protect against objects, arrays, scalars, etc...
	} elseif ( ! is_numeric( $number ) ) {
		$number = 0;
	}

	// Make the number an integer.
	$int = intval( $number );

	// Pick the maximum value, never less than zero.
	$not_less_than_zero = max( 0, $int );

	// Filter & return.
	return (int) apply_filters( 'bbp_number_not_negative', $not_less_than_zero, $int, $number );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_number_not_negative' ) && ! function_exists( 'bbp_number_not_negative' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_number_not_negative()}.
	 *
	 * @deprecated Use bboss_bbp_number_not_negative() instead.
	 */
	function bbp_number_not_negative( $number = 0 ) {
		return bboss_bbp_number_not_negative( $number );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the DB and get a count of public children.
 *
 * @since bbPress 2.0.0 (r2868)
 * @since bbPress 2.6.0 (r5954) Replace direct queries with WP_Query() objects
 * @since BuddyBoss 2.4.00
 *
 * @param int    $parent_id Parent id.
 * @param string $post_type Post type. Defaults to 'post'.
 *
 * @return int The number of children
 */
function bboss_bbp_get_non_public_child_count( $parent_id = 0, $post_type = 'post' ) {

	// Bail if nothing passed.
	if ( empty( $parent_id ) || empty( $post_type ) ) {
		return false;
	}

	// Which statuses.
	switch ( $post_type ) {

		// Forum.
		case bboss_bbp_get_forum_post_type():
			$post_status = bboss_bbp_get_non_public_forum_statuses();
			break;

		// Topic.
		case bboss_bbp_get_topic_post_type():
			$post_status = bboss_bbp_get_non_public_topic_statuses();
			break;

		// Reply.
		case bboss_bbp_get_reply_post_type():
			$post_status = bboss_bbp_get_non_public_reply_statuses();
			break;

		// Any.
		default:
			$post_status = bboss_bbp_get_public_status_id();
			break;
	}

	// Get counts.
	$counts      = bboss_bbp_filter_child_counts_list( $parent_id, $post_type, $post_status );
	$child_count = isset( $counts[ $post_type ] )
		? bboss_bbp_number_not_negative( array_sum( array_values( $counts[ $post_type ] ) ) )
		: 0;

	// Filter & return.
	return (int) apply_filters( 'bbp_get_non_public_child_count', $child_count, $parent_id, $post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_non_public_child_count' ) && ! function_exists( 'bbp_get_non_public_child_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_non_public_child_count()}.
	 *
	 * @deprecated Use bboss_bbp_get_non_public_child_count() instead.
	 */
	function bbp_get_non_public_child_count( $parent_id = 0, $post_type = 'post' ) {
		return bboss_bbp_get_non_public_child_count( $parent_id, $post_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter a list of child counts, from `bboss_bbp_get_child_counts()`.
 *
 * @since bbPress 2.6.0 (r6826)
 * @since BuddyBoss 2.4.00
 *
 * @param int   $parent_id  ID of post to get child counts from.
 * @param array $types      Optional. An array of post types to filter by.
 * @param array $statuses   Optional. An array of post statuses to filter by.
 *
 * @return array A list of objects or object fields.
 */
function bboss_bbp_filter_child_counts_list( $parent_id = 0, $types = array( 'post' ), $statuses = array() ) {

	// Setup local vars.
	$retval   = array();
	$types    = array_flip( (array) $types );
	$statuses = array_flip( (array) $statuses );
	$counts   = bboss_bbp_get_child_counts( $parent_id );

	// Loop through counts by type.
	foreach ( $counts as $type => $type_counts ) {

		// Skip if not this type.
		if ( ! isset( $types[ $type ] ) ) {
			continue;
		}

		// Maybe filter statuses.
		if ( ! empty( $statuses ) ) {
			$type_counts = array_intersect_key( $type_counts, $statuses );
		}

		// Add type counts to return array.
		$retval[ $type ] = $type_counts;
	}

	// Filter & return.
	return (array) apply_filters( 'bbp_filter_child_counts_list', $retval, $parent_id, $types, $statuses );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_child_counts_list' ) && ! function_exists( 'bbp_filter_child_counts_list' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_child_counts_list()}.
	 *
	 * @deprecated Use bboss_bbp_filter_child_counts_list() instead.
	 */
	function bbp_filter_child_counts_list( $parent_id = 0, $types = array( 'post' ), $statuses = array() ) {
		return bboss_bbp_filter_child_counts_list( $parent_id, $types, $statuses );
	}
}
// @bbwt-com-end compat-layer


/**
 * Query the database for child counts, grouped by type & status.
 *
 * @since bbPress 2.6.0 (r6826)
 * @since BuddyBoss 2.4.00
 *
 * @param int $parent_id Parent ID.
 */
function bboss_bbp_get_child_counts( $parent_id = 0 ) {

	// Create cache key.
	$parent_id    = absint( $parent_id );
	$key          = md5(
		maybe_serialize(
			array(
				'parent_id' => $parent_id,
				'post_type' => bboss_bbp_get_post_types(),
			)
		)
	);
	$last_changed = wp_cache_get_last_changed( 'bbpress_posts' );
	$cache_key    = "bbp_child_counts:{$key}:{$last_changed}";

	// Check for cache and set if needed.
	$retval = wp_cache_get( $cache_key, 'bbpress_posts' );
	if ( false === $retval ) {

		// Setup the DB & query.
		$bbp_db = bboss_bbp_db();
		$sql    = "SELECT
						p.post_type AS type,
						p.post_status AS status,
						COUNT( * ) AS count
					FROM {$bbp_db->posts} AS p
						LEFT JOIN {$bbp_db->postmeta} AS pm
							ON p.ID = pm.post_id
							AND pm.meta_key = %s
					WHERE pm.meta_value = %s
					GROUP BY p.post_status, p.post_type";

		// Get prepare vars.
		$post_type = get_post_type( $parent_id );
		$meta_key  = "_bbp_{$post_type}_id";

		// Prepare & get results.
		$query   = $bbp_db->prepare( $sql, $meta_key, $parent_id );
		$results = $bbp_db->get_results( $query, ARRAY_A );

		// Setup return value.
		$retval   = wp_list_pluck( $results, 'type', 'type' );
		$statuses = get_post_stati();

		// Loop through results.
		foreach ( $results as $row ) {

			// Setup empties.
			if ( ! is_array( $retval[ $row['type'] ] ) ) {
				$retval[ $row['type'] ] = array_fill_keys( $statuses, 0 );
			}

			// Set statuses.
			$retval[ $row['type'] ][ $row['status'] ] = bboss_bbp_number_not_negative( $row['count'] );
		}

		// Always cache the results.
		wp_cache_set( $cache_key, $retval, 'bbpress_posts' );
	}

	// Make sure results are INTs.
	return (array) apply_filters( 'bbp_get_child_counts', $retval, $parent_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_child_counts' ) && ! function_exists( 'bbp_get_child_counts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_child_counts()}.
	 *
	 * @deprecated Use bboss_bbp_get_child_counts() instead.
	 */
	function bbp_get_child_counts( $parent_id = 0 ) {
		return bboss_bbp_get_child_counts( $parent_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get scheme for a URL based on is_ssl() results.
 *
 * @since 2.6.0 bbPress (r6759)
 * @since BuddyBoss 2.4.00
 *
 * @return string https:// if is_ssl(), otherwise http://
 */
function bboss_bbp_get_url_scheme() {
	return is_ssl()
		? 'https://'
		: 'http://';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_get_url_scheme' ) && ! function_exists( 'bbp_get_url_scheme' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_get_url_scheme()}.
	 *
	 * @deprecated Use bboss_bbp_get_url_scheme() instead.
	 */
	function bbp_get_url_scheme() {
		return bboss_bbp_get_url_scheme();
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete media, document and video attachments when a topic or reply is deleted.
 *
 * @since BuddyBoss 2.9.00
 * @since BuddyBoss 3.6.2 Deletes stored video poster / custom thumbnails only when owned by the video owner.
 *
 * @param int    $post_id Post ID (topic or reply) being deleted.
 * @param object $post    Post object.
 *
 * @return void
 */
function bboss_forums_delete_topic_reply_media_attachments( $post_id = 0, $post = null ) {
	global $wpdb;

	if ( empty( $post ) || empty( $post->post_type ) || ! in_array( $post->post_type, array( bboss_bbp_get_topic_post_type(), bboss_bbp_get_reply_post_type() ), true ) ) {
		return;
	}

	// Process Media attachments.
	$media_ids = get_post_meta( $post_id, 'bp_media_ids', true );
	if ( ! empty( $media_ids ) ) {
		$media_ids_array = explode( ',', $media_ids );
		$media_ids_array = array_map( 'intval', $media_ids_array );

		if ( ! empty( $media_ids_array ) ) {
			if ( bboss_is_active( 'media' ) ) {
				foreach ( $media_ids_array as $media_id ) {
					bboss_media_delete( array( 'id' => $media_id ) );
				}
			} else {

				// Get attachment IDs before deleting media records.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$attachment_ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT attachment_id FROM {$wpdb->base_prefix}bp_media WHERE id IN (" . implode( ',', array_fill( 0, count( $media_ids_array ), '%d' ) ) . ') AND attachment_id > 0',
						$media_ids_array
					)
				);

				// Execute delete query on media table as fallback and delete related attachments.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->base_prefix}bp_media WHERE id IN (" . implode( ',', array_fill( 0, count( $media_ids_array ), '%d' ) ) . ')',
						$media_ids_array
					)
				);

				// Delete attachments.
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {
						if ( ! empty( $attachment_id ) ) {
							wp_delete_attachment( (int) $attachment_id, true );
						}
					}
				}
			}
		}

		unset( $media_ids, $media_ids_array );
	}

	// @bbwt-com-start addons-media
	// Process Video attachments.
	$video_ids = get_post_meta( $post_id, 'bp_video_ids', true );
	if ( ! empty( $video_ids ) ) {
		$video_ids_array = explode( ',', $video_ids );
		$video_ids_array = array_map( 'intval', $video_ids_array );

		if ( ! empty( $video_ids_array ) ) {
			if ( bboss_is_active( 'video' ) ) {
				foreach ( $video_ids_array as $video_id ) {
					bp_video_delete( array( 'id' => $video_id ) );
				}
			} else {

				// Get the video rows before deleting them, to validate stored thumbnail IDs.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$video_rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, user_id, attachment_id FROM {$wpdb->base_prefix}bp_media WHERE id IN (" . implode( ',', array_fill( 0, count( $video_ids_array ), '%d' ) ) . ') AND attachment_id > 0',
						$video_ids_array
					)
				);

				// Execute delete query on media table as fallback and delete related attachments.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->base_prefix}bp_media WHERE id IN (" . implode( ',', array_fill( 0, count( $video_ids_array ), '%d' ) ) . ')',
						$video_ids_array
					)
				);

				// Delete attachments.
				if ( ! empty( $video_rows ) ) {
					foreach ( $video_rows as $video_row ) {
						$attachment_id = (int) $video_row->attachment_id;
						if ( ! empty( $attachment_id ) ) {
							// Delete poster images.
							$get_auto_generated_thumbnails = get_post_meta( $attachment_id, 'video_preview_thumbnails', true );
							if ( ! empty( $get_auto_generated_thumbnails ) && is_array( $get_auto_generated_thumbnails ) ) {
								foreach ( $get_auto_generated_thumbnails as $key => $attachment ) {
									if ( is_array( $attachment ) && ! empty( $attachment ) ) {
										foreach ( $attachment as $thumb_id ) {
											wp_delete_attachment( (int) $thumb_id, true );
										}
									} elseif ( ! empty( $attachment ) && bboss_video_can_delete_stored_thumbnail( $video_row, $attachment ) ) {
										wp_delete_attachment( (int) $attachment, true );
									}
								}
							}
							$preview_thumbnail = get_post_meta( $attachment_id, 'bp_video_preview_thumbnail_id', true );
							if ( ! empty( $preview_thumbnail ) && bboss_video_can_delete_stored_thumbnail( $video_row, $preview_thumbnail ) ) {
								wp_delete_attachment( (int) $preview_thumbnail, true );
							}

							wp_delete_attachment( (int) $attachment_id, true );
						}
					}
				}
			}
		}

		unset( $video_ids, $video_ids_array );
	}

	// Process Document attachments.
	$document_ids = get_post_meta( $post_id, 'bp_document_ids', true );
	if ( ! empty( $document_ids ) ) {
		$document_ids_array = explode( ',', $document_ids );
		$document_ids_array = array_map( 'intval', $document_ids_array );

		if ( ! empty( $document_ids_array ) ) {
			if ( bboss_is_active( 'document' ) ) {
				foreach ( $document_ids_array as $document_id ) {
					bp_document_delete( array( 'id' => $document_id ) );
				}
			} else {

				// Get attachment IDs before deleting document records.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$attachment_ids = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT attachment_id FROM {$wpdb->base_prefix}bp_document WHERE id IN (" . implode( ',', array_fill( 0, count( $document_ids_array ), '%d' ) ) . ') AND attachment_id > 0',
						$document_ids_array
					)
				);

				// Execute delete query on document table as fallback and delete related attachments.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->base_prefix}bp_document WHERE id IN (" . implode( ',', array_fill( 0, count( $document_ids_array ), '%d' ) ) . ')',
						$document_ids_array
					)
				);

				// Delete attachments.
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {
						if ( ! empty( $attachment_id ) ) {
							wp_delete_attachment( (int) $attachment_id, true );
						}
					}
				}
			}
		}

		unset( $document_ids, $document_ids_array );
	}
	// @bbwt-com-end addons-media
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_forums_delete_topic_reply_media_attachments' ) && ! function_exists( 'bb_forums_delete_topic_reply_media_attachments' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_forums_delete_topic_reply_media_attachments()}.
	 *
	 * @deprecated Use bboss_forums_delete_topic_reply_media_attachments() instead.
	 */
	function bb_forums_delete_topic_reply_media_attachments( $post_id = 0, $post = null ) {
		return bboss_forums_delete_topic_reply_media_attachments( $post_id, $post );
	}
}
// @bbwt-com-end compat-layer

