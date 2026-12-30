<?php
/**
 * BuddyPress Moderation Functions.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 1.6.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/** Moderation ****************************************************************/

/**
 * Check for flooding.
 *
 * Check to make sure that a user is not making too many posts in a short amount
 * of time.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int $user_id User id to check for flood.
 * @return bool True if there is no flooding, false if there is.
 */
function bp_core_check_for_flood( $user_id = 0 ) {

	// Option disabled. No flood checks.
	if ( ! $throttle_time = bp_get_option( '_bp_throttle_time' ) ) {
		return true;
	}

	// Bail if no user ID passed.
	if ( empty( $user_id ) ) {
		return false;
	}

	$last_posted = get_user_meta( $user_id, '_bp_last_posted', true );
	if ( isset( $last_posted ) && ( time() < ( $last_posted + $throttle_time ) ) && ! current_user_can( 'throttle' ) ) {
		return false;
	}

	return true;
}

/**
 * Count the addresses that are only the visible text of a link to that same address.
 *
 * The link limit of bp_core_check_for_moderation() counts every http://, https:// and ftp:// in the content. A link
 * made with the link button and no selected text holds its address twice, as href and as text:
 * <a href="https://example.com/">https://example.com/</a>. This returns how many of the counted
 * addresses are such a repeat, so the caller can count that link once, as WordPress does for
 * comments.
 *
 * The check is strict on purpose. The text must be nothing but the address (no other tag, no
 * other word) and must equal the quoted href of its own tag, with only the surrounding white
 * space and the "&amp;" form of "&" left out of the comparison. Anything else, such as another
 * address, a missing or extra trailing slash or another letter case, is not a repeat and stays
 * counted. The address in the href is always counted, and so is an address outside a link.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param string $content The content being posted.
 * @return int Number of http://, https:// and ftp:// occurrences that only repeat the href of their own link.
 */
function bb_core_count_link_addresses_repeated_as_text( $content ) {
	if ( ! is_string( $content ) || false === stripos( $content, '</a' ) ) {
		return 0;
	}

	// Links whose text holds no other tag.
	if ( ! preg_match_all( '#<a(?=\s)[^>]*>([^<]*)</a\s*>#i', $content, $links, PREG_SET_ORDER ) ) {
		return 0;
	}

	$entities = array( '&amp;', '&#038;', '&#38;' );
	$repeated = 0;

	foreach ( $links as $link ) {
		$text = trim( $link[1] );

		// How often the counter saw this text.
		$in_text = preg_match_all( '/(http|ftp|https):\/\//i', $text );
		if ( empty( $in_text ) ) {
			continue;
		}

		// The first quoted href of the tag.
		if ( ! preg_match( '#^<a(?=\s)[^>]*?\shref\s*=\s*(["\'])(.*?)\1#is', $link[0], $href ) ) {
			continue;
		}

		if ( str_replace( $entities, '&', $text ) === str_replace( $entities, '&', trim( $href[2] ) ) ) {
			$repeated += $in_text;
		}
	}

	return $repeated;
}

/**
 * Check for moderation keys and too many links.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyPress 2.6.0 Added $error_type parameter.
 * @since BuddyBoss [BBVERSION] A link whose text is the same address as its href counts as one link.
 *
 * @param int    $user_id    User ID.
 * @param string $title      The title of the content.
 * @param string $content    The content being posted.
 * @param string $error_type The error type to return. Either 'bool' or 'wp_error'.
 * @return bool|WP_Error True if test is passed, false if fail.
 */
function bp_core_check_for_moderation( $user_id = 0, $title = '', $content = '', $error_type = 'bool' ) {

	/**
	 * Filters whether or not to bypass checking for moderation keys and too many links.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param bool   $value   Whether or not to bypass checking. Default false.
	 * @param int    $user_id Topic of reply author ID.
	 * @param string $title   The title of the content.
	 * @param string $content $the content being posted.
	 */
	if ( apply_filters( 'bp_bypass_check_for_moderation', false, $user_id, $title, $content ) ) {
		return true;
	}

	// Bail if super admin is author.
	if ( is_super_admin( $user_id ) ) {
		return true;
	}

	// Define local variable(s).
	$_post     = array();
	$match_out = '';

	/** User Data ************************************************************
	 */

	if ( ! empty( $user_id ) ) {

		// Get author data.
		$user = get_userdata( $user_id );

		// If data exists, map it.
		if ( ! empty( $user ) ) {
			$_post['author'] = $user->display_name;
			$_post['email']  = $user->user_email;
			$_post['url']    = $user->user_url;
		}
	}

	// Current user IP and user agent.
	$_post['user_ip'] = bp_core_current_user_ip();
	$_post['user_ua'] = bp_core_current_user_ua();

	// Post title and content.
	$_post['title']   = $title;
	$_post['content'] = $content;

	/** Max Links ************************************************************
	 */

	$max_links = get_option( 'comment_max_links' );
	if ( ! empty( $max_links ) ) {

		// How many links?
		$num_links = preg_match_all( '/(http|ftp|https):\/\//i', $content, $match_out );

		// The link button writes the address as the link text too. That is one link, not two.
		if ( $num_links ) {
			$num_links -= bb_core_count_link_addresses_repeated_as_text( $content );
		}

		// Allow for bumping the max to include the user's URL.
		$url = '';
		if ( ! empty( $_post['url'] ) ) {
			$url = $_post['url'];
		}

		/**
		 * Filters the maximum amount of links allowed to include the user's URL.
		 *
		 * @since BuddyPress 1.6.0
		 *
		 * @param string $num_links How many links found.
		 * @param string $value     User's url.
		 */
		$num_links = apply_filters( 'comment_max_links_url', $num_links, $url, $content );

		// Das ist zu viele links!
		if ( $num_links >= $max_links ) {
			if ( 'bool' === $error_type ) {
				return false;
			} else {
				return new WP_Error( 'bp_moderation_too_many_links', __( 'You have posted too many links', 'buddyboss' ) );
			}
		}
	}

	/** Blacklist ************************************************************
	 */

	// Get the moderation keys.
	$blacklist = trim( get_option( 'moderation_keys' ) );

	// Bail if blacklist is empty.
	if ( ! empty( $blacklist ) ) {

		// Get words separated by new lines.
		$words = explode( "\n", $blacklist );

		// Loop through words.
		foreach ( (array) $words as $word ) {

			// Trim the whitespace from the word.
			$word = trim( $word );

			// Skip empty lines.
			if ( empty( $word ) ) {
				continue;
			}

			// Do some escaping magic so that '#' chars in the
			// spam words don't break things.
			$word    = preg_quote( $word, '#' );
			$pattern = "#$word#i";

			// Loop through post data.
			foreach ( $_post as $post_data ) {

				// Check each user data for current word.
				if ( preg_match( $pattern, $post_data ) ) {
					if ( 'bool' === $error_type ) {
						return false;
					} else {
						return new WP_Error( 'bp_moderation_word_match', __( 'You have posted an inappropriate word.', 'buddyboss' ) );
					}
				}
			}
		}
	}

	// Check passed successfully.
	return true;
}

/**
 * Check for blocked keys.
 *
 * @since BuddyPress 1.6.0
 * @since BuddyPress 2.6.0 Added $error_type parameter.
 *
 * @todo Why don't we use wp_check_comment_disallowed_list() for this?
 *
 * @param int    $user_id    User ID.
 * @param string $title      The title of the content.
 * @param string $content    The content being posted.
 * @param string $error_type The error type to return. Either 'bool' or 'wp_error'.
 * @return bool|WP_Error True if test is passed, false if fail.
 */
function bp_core_check_for_blacklist( $user_id = 0, $title = '', $content = '', $error_type = 'bool' ) {

	/**
	 * Filters whether or not to bypass checking for blocked keys.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param bool   $value   Whether or not to bypass checking. Default false.
	 * @param int    $user_id Topic of reply author ID.
	 * @param string $title   The title of the content.
	 * @param string $content $the content being posted.
	 */
	if ( apply_filters( 'bp_bypass_check_for_blacklist', false, $user_id, $title, $content ) ) {
		return true;
	}

	// Bail if super admin is author.
	if ( is_super_admin( $user_id ) ) {
		return true;
	}

	// Define local variable.
	$_post = array();

	/** Blacklist ************************************************************
	 */
	$disallowed_keys_option_name = 'blacklist_keys';
	if ( function_exists( 'wp_check_comment_disallowed_list' ) ) {
		$disallowed_keys_option_name = 'disallowed_keys';
 	}

	// Get the moderation keys.
	$blacklist = trim( get_option( $disallowed_keys_option_name ) );

	// Bail if blacklist is empty.
	if ( empty( $blacklist ) ) {
		return true;
	}

	/** User Data ************************************************************
	 */

	// Map current user data.
	if ( ! empty( $user_id ) ) {

		// Get author data.
		$user = get_userdata( $user_id );

		// If data exists, map it.
		if ( ! empty( $user ) ) {
			$_post['author'] = $user->display_name;
			$_post['email']  = $user->user_email;
			$_post['url']    = $user->user_url;
		}
	}

	// Current user IP and user agent.
	$_post['user_ip'] = bp_core_current_user_ip();
	$_post['user_ua'] = bp_core_current_user_ua();

	// Post title and content.
	$_post['title']   = $title;
	$_post['content'] = $content;

	/** Words ****************************************************************
	 */

	// Get words separated by new lines.
	$words = explode( "\n", $blacklist );

	// Loop through words.
	foreach ( (array) $words as $word ) {

		// Trim the whitespace from the word.
		$word = trim( $word );

		// Skip empty lines.
		if ( empty( $word ) ) {
			continue; }

		// Do some escaping magic so that '#' chars in the
		// spam words don't break things.
		$word    = preg_quote( $word, '#' );
		$pattern = "#$word#i";

		// Loop through post data.
		foreach ( $_post as $post_data ) {

			// Check each user data for current word.
			if ( preg_match( $pattern, $post_data ) ) {
				if ( 'bool' === $error_type ) {
					return false;
				} else {
					return new WP_Error( 'bp_moderation_blacklist_match', __( 'You have posted an inappropriate word.', 'buddyboss' ) );
				}
			}
		}
	}

	// Check passed successfully.
	return true;
}

/**
 * Get the current user's IP address.
 *
 * @since BuddyPress 1.6.0
 *
 * @return string IP address.
 */
function bp_core_current_user_ip() {
	$retval = preg_replace( '/[^0-9a-fA-F:., ]/', '', $_SERVER['REMOTE_ADDR'] );

	/**
	 * Filters the current user's IP address.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $retval Current user's IP Address.
	 */
	return apply_filters( 'bp_core_current_user_ip', $retval );
}

/**
 * Get the current user's user-agent.
 *
 * @since BuddyPress 1.6.0
 *
 * @return string User agent string.
 */
function bp_core_current_user_ua() {

	// Sanity check the user agent.
	if ( ! empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
		$retval = substr( $_SERVER['HTTP_USER_AGENT'], 0, 254 );
	} else {
		$retval = '';
	}

	/**
	 * Filters the current user's user-agent.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param string $retval Current user's user-agent.
	 */
	return apply_filters( 'bp_core_current_user_ua', $retval );
}
