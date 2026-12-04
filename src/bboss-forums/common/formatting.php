<?php

/**
 * Forums Formatting
 *
 * @package BuddyBoss\Formatting
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/** Kses **********************************************************************/

/**
 * Custom allowed tags for forum topics and replies
 *
 * Allows all users to post paragraphs, links, quotes, code, formatting, lists, and images
 *
 * @since bbPress (r4603)
 *
 * @return array Associative array of allowed tags and attributes
 */
function bboss_bbp_kses_allowed_tags() {
	return apply_filters(
		'bbp_kses_allowed_tags',
		array(

			// Paragraph
			'p'          => array(
				'class' => array(),
				'id'    => array(),
				'style' => array(),
			),

			'abbr'       => array( 'title' => true ),

			'acronym'    => array( 'title' => true ),

			// Bold
			'b'          => array(),

			// Underline
			'u'          => array(),

			// Italic
			'i'          => array(),

			// Br
			'br'         => array(),

			// Links
			'a'          => array(
				'href'   => array(),
				'title'  => array(),
				'rel'    => array(),
				'class'  => array(),
				'id'     => array(),
				'target' => array(),
			),

			// Span
			'span'       => array(
				'class' => array(),
				'id'    => array(),
			),

			// Quotes
			'blockquote' => array(
				'cite' => array(),
			),

			// Code
			'code'       => array(),
			'pre'        => array(),

			// Formatting
			'em'         => array(),
			'strong'     => array(),
			'del'        => array(
				'datetime' => true,
			),

			// Lists
			'ul'         => array(),
			'ol'         => array(
				'start' => true,
				'class' => true,
			),
			'li'         => array(
				'class' => true,
			),

			// Images
			'img'        => array(
				'src'             => true,
				'border'          => true,
				'alt'             => true,
				'height'          => true,
				'width'           => true,
				'class'           => true,
				'data-emoji-char' => true,
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_kses_allowed_tags' ) && ! function_exists( 'bbp_kses_allowed_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_kses_allowed_tags()}.
	 *
	 * @deprecated Use bboss_bbp_kses_allowed_tags() instead.
	 */
	function bbp_kses_allowed_tags() {
		return bboss_bbp_kses_allowed_tags();
	}
}
// @bbwt-com-end compat-layer


/**
 * Custom kses filter for forum topics and replies, for filtering incoming data
 *
 * @since bbPress (r4603)
 *
 * @param string $data Content to filter, expected to be escaped with slashes
 * @return string Filtered content
 */
function bboss_bbp_filter_kses( $data = '' ) {
	return addslashes( wp_kses( stripslashes( $data ), bboss_bbp_kses_allowed_tags() ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_filter_kses' ) && ! function_exists( 'bbp_filter_kses' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_filter_kses()}.
	 *
	 * @deprecated Use bboss_bbp_filter_kses() instead.
	 */
	function bbp_filter_kses( $data = '' ) {
		return bboss_bbp_filter_kses( $data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Custom kses filter for forum topics and replies, for raw data
 *
 * @since bbPress (r4603)
 *
 * @param string $data Content to filter, expected to not be escaped
 * @return string Filtered content
 */
function bboss_bbp_kses_data( $data = '' ) {
	return wp_kses( $data, bboss_bbp_kses_allowed_tags() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_kses_data' ) && ! function_exists( 'bbp_kses_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_kses_data()}.
	 *
	 * @deprecated Use bboss_bbp_kses_data() instead.
	 */
	function bbp_kses_data( $data = '' ) {
		return bboss_bbp_kses_data( $data );
	}
}
// @bbwt-com-end compat-layer


/** Formatting ****************************************************************/

/**
 * Filter the topic or reply content and output code and pre tags
 *
 * @since bbPress (r4641)
 *
 * @param string $content Topic and reply content
 * @return string Partially encodedd content
 */
function bboss_bbp_code_trick( $content = '' ) {

	$content = str_replace( array( "\r\n", "\r" ), "\n", $content );
	/**
	 * Added for convert &nbsp; to space fron content
	 */
	$content = str_replace( '&nbsp;', " ", $content );
	$content = preg_replace_callback( '|(`)(.*?)`|', 'bboss_bbp_encode_callback', $content );
	$content = preg_replace_callback( "!(^|\n)`(.*?)`!s", 'bboss_bbp_encode_callback', $content );

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_code_trick' ) && ! function_exists( 'bbp_code_trick' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_code_trick()}.
	 *
	 * @deprecated Use bboss_bbp_code_trick() instead.
	 */
	function bbp_code_trick( $content = '' ) {
		return bboss_bbp_code_trick( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * When editing a topic or reply, reverse the code trick so the textarea
 * contains the correct editable content.
 *
 * @since bbPress (r4641)
 *
 * @param string $content Topic and reply content
 * @return string Partially encodedd content
 */
function bboss_bbp_code_trick_reverse( $content = '' ) {

	// Setup variables
	$openers = array( '<p>', '<br />' );
	$content = preg_replace_callback( '!(<pre><code>|<code>)(.*?)(</code></pre>|</code>)!s', 'bboss_bbp_decode_callback', $content );

	// Do the do
	$content = str_replace( $openers, '', $content );
	$content = str_replace( '</p>', "\n", $content );
	$content = str_replace( '<coded_br />', '<br />', $content );
	$content = str_replace( '<coded_p>', '<p>', $content );
	$content = str_replace( '</coded_p>', '</p>', $content );

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_code_trick_reverse' ) && ! function_exists( 'bbp_code_trick_reverse' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_code_trick_reverse()}.
	 *
	 * @deprecated Use bboss_bbp_code_trick_reverse() instead.
	 */
	function bbp_code_trick_reverse( $content = '' ) {
		return bboss_bbp_code_trick_reverse( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter the content and encode any bad HTML tags
 *
 * @since bbPress (r4641)
 *
 * @param string $content Topic and reply content
 * @return string Partially encodedd content
 */
function bboss_bbp_encode_bad( $content = '' ) {

	// Setup variables
	$content = _wp_specialchars( $content, ENT_NOQUOTES );
	$content = preg_split( '@(`[^`]*`)@m', $content, -1, PREG_SPLIT_NO_EMPTY + PREG_SPLIT_DELIM_CAPTURE );
	$allowed = bboss_bbp_kses_allowed_tags();
	$empty   = array(
		'br'    => true,
		'hr'    => true,
		'img'   => true,
		'input' => true,
		'param' => true,
		'area'  => true,
		'col'   => true,
		'embed' => true,
	);

	// Loop through allowed tags and compare for empty and normal tags
	foreach ( $allowed as $tag => $args ) {
		$preg = $args ? "{$tag}(?:\s.*?)?" : $tag;

		// Which walker to use based on the tag and arguments
		if ( isset( $empty[ $tag ] ) ) {
			array_walk( $content, 'bboss_bbp_encode_empty_callback', $preg );
		} else {
			array_walk( $content, 'bboss_bbp_encode_normal_callback', $preg );
		}
	}

	// Return the joined content array
	return implode( '', $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_encode_bad' ) && ! function_exists( 'bbp_encode_bad' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_encode_bad()}.
	 *
	 * @deprecated Use bboss_bbp_encode_bad() instead.
	 */
	function bbp_encode_bad( $content = '' ) {
		return bboss_bbp_encode_bad( $content );
	}
}
// @bbwt-com-end compat-layer


/** Code Callbacks ************************************************************/

/**
 * Callback to encode the tags in topic or reply content
 *
 * @since bbPress (r4641)
 *
 * @param array $matches
 * @return string
 */
function bboss_bbp_encode_callback( $matches = array() ) {

	// Trim inline code, not pre blocks (to prevent removing indentation)
	if ( '`' === $matches[1] ) {
		$content = trim( $matches[2] );
	} else {
		$content = $matches[2];
	}

	// Do some replacing
	$content = htmlspecialchars( $content, ENT_QUOTES );
	$content = str_replace( array( "\r\n", "\r" ), "\n", $content );
	$content = preg_replace( "|\n\n\n+|", "\n\n", $content );
	$content = str_replace( '&amp;amp;', '&amp;', $content );
	$content = str_replace( '&amp;lt;', '&lt;', $content );
	$content = str_replace( '&amp;gt;', '&gt;', $content );

	// Wrap in code tags
	$content = '<code>' . $content . '</code>';

	// Wrap blocks in pre tags
	if ( '`' !== $matches[1] ) {
		$content = "\n<pre>" . $content . "</pre>\n";
	}

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_encode_callback' ) && ! function_exists( 'bbp_encode_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_encode_callback()}.
	 *
	 * @deprecated Use bboss_bbp_encode_callback() instead.
	 */
	function bbp_encode_callback( $matches = array() ) {
		return bboss_bbp_encode_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/**
 * Callback to decode the tags in topic or reply content
 *
 * @since bbPress (r4641)
 *
 * @param array $matches
 * @todo Experiment with _wp_specialchars()
 * @return string
 */
function bboss_bbp_decode_callback( $matches = array() ) {

	// Setup variables
	$trans_table = array_flip( get_html_translation_table( HTML_ENTITIES, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) );
	$amps        = array( '&#38;', '&#038;', '&amp;' );
	$single      = array( '&#39;', '&#039;' );
	$content     = $matches[2];
	$content     = strtr( $content, $trans_table );

	// Do the do
	$content = str_replace( '<br />', '<coded_br />', $content );
	$content = str_replace( '<p>', '<coded_p>', $content );
	$content = str_replace( '</p>', '</coded_p>', $content );
	$content = str_replace( $amps, '&', $content );
	$content = str_replace( $single, "'", $content );

	// Return content wrapped in code tags
	return '`' . $content . '`';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_decode_callback' ) && ! function_exists( 'bbp_decode_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_decode_callback()}.
	 *
	 * @deprecated Use bboss_bbp_decode_callback() instead.
	 */
	function bbp_decode_callback( $matches = array() ) {
		return bboss_bbp_decode_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/**
 * Callback to replace empty HTML tags in a content string
 *
 * @since bbPress (r4641)
 *
 * @internal Used by bboss_bbp_encode_bad()
 * @param string $content
 * @param string $key Not used
 * @param string $preg
 */
function bboss_bbp_encode_empty_callback( &$content = '', $key = '', $preg = '' ) {
	if ( strpos( $content, '`' ) !== 0 ) {
		$content = preg_replace( "|&lt;({$preg})\s*?/*?&gt;|i", '<$1 />', $content );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_encode_empty_callback' ) && ! function_exists( 'bbp_encode_empty_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_encode_empty_callback()}.
	 *
	 * @deprecated Use bboss_bbp_encode_empty_callback() instead.
	 */
	function bbp_encode_empty_callback( &$content = '', $key = '', $preg = '' ) {
		return bboss_bbp_encode_empty_callback( $content, $key, $preg );
	}
}
// @bbwt-com-end compat-layer


/**
 * Callback to replace normal HTML tags in a content string
 *
 * @since bbPress (r4641)
 *
 * @internal Used by bboss_bbp_encode_bad()
 * @param type $content
 * @param type $key
 * @param type $preg
 */
function bboss_bbp_encode_normal_callback( &$content = '', $key = '', $preg = '' ) {
	if ( strpos( $content, '`' ) !== 0 ) {
		$content = preg_replace( "|&lt;(/?{$preg})&gt;|i", '<$1>', $content );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_encode_normal_callback' ) && ! function_exists( 'bbp_encode_normal_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_encode_normal_callback()}.
	 *
	 * @deprecated Use bboss_bbp_encode_normal_callback() instead.
	 */
	function bbp_encode_normal_callback( &$content = '', $key = '', $preg = '' ) {
		return bboss_bbp_encode_normal_callback( $content, $key, $preg );
	}
}
// @bbwt-com-end compat-layer


/** No Follow *****************************************************************/

/**
 * Catches links so rel=nofollow can be added (on output, not save)
 *
 * @since bbPress (r4865)
 * @param string $text Post text
 * @return string $text Text with rel=nofollow added to any links
 */
function bboss_bbp_rel_nofollow( $text = '' ) {
	return preg_replace_callback( '|<a (.+?)>|i', 'bboss_bbp_rel_nofollow_callback', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_rel_nofollow' ) && ! function_exists( 'bbp_rel_nofollow' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_rel_nofollow()}.
	 *
	 * @deprecated Use bboss_bbp_rel_nofollow() instead.
	 */
	function bbp_rel_nofollow( $text = '' ) {
		return bboss_bbp_rel_nofollow( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds rel=nofollow to a link
 *
 * @since bbPress (r4865)
 * @param array $matches
 * @return string $text Link with rel=nofollow added
 */
function bboss_bbp_rel_nofollow_callback( $matches = array() ) {
	$text = $matches[1];
	$text = str_replace( array( ' rel="nofollow"', " rel='nofollow'" ), '', $text );

	// Extract URL from href.
	preg_match_all( '#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#', $text, $match );

	$url_host      = ( isset( $match[0] ) && isset( $match[0][0] ) ? wp_parse_url( $match[0][0], PHP_URL_HOST ) : '' );
	$base_url_host = wp_parse_url( site_url(), PHP_URL_HOST );

	// If site link then nothing to do.
	if ( $url_host === $base_url_host || empty( $url_host ) ) {
		return "<a $text rel=\"nofollow\">";
		// Else open in new tab.
	} else {
		return "<a target='_blank' $text rel=\"nofollow\">";
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_rel_nofollow_callback' ) && ! function_exists( 'bbp_rel_nofollow_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_rel_nofollow_callback()}.
	 *
	 * @deprecated Use bboss_bbp_rel_nofollow_callback() instead.
	 */
	function bbp_rel_nofollow_callback( $matches = array() ) {
		return bboss_bbp_rel_nofollow_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/** Make Clickable ************************************************************/

/**
 * Convert plaintext URI to HTML links.
 *
 * Converts URI, www and ftp, and email addresses. Finishes by fixing links
 * within links.
 *
 * This custom version of WordPress's make_clickable() skips links inside of
 * pre and code tags.
 *
 * @since bbPress (r4941)
 *
 * @param string $text Content to convert URIs.
 * @return string Content with converted URIs.
 */
function bboss_bbp_make_clickable( $text ) {
	$r               = '';
	$textarr         = preg_split( '/(<[^<>]+>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE ); // split out HTML tags
	$nested_code_pre = 0; // Keep track of how many levels link is nested inside <pre> or <code>

	foreach ( $textarr as $piece ) {

		if ( preg_match( '|^<code[\s>]|i', $piece ) || preg_match( '|^<pre[\s>]|i', $piece ) || preg_match( '|^<script[\s>]|i', $piece ) || preg_match( '|^<style[\s>]|i', $piece ) ) {
			$nested_code_pre++;
		} elseif ( $nested_code_pre && ( '</code>' === strtolower( $piece ) || '</pre>' === strtolower( $piece ) || '</script>' === strtolower( $piece ) || '</style>' === strtolower( $piece ) ) ) {
			$nested_code_pre--;
		}

		if ( $nested_code_pre || empty( $piece ) || ( $piece[0] === '<' && ! preg_match( '|^<\s*[\w]{1,20}+://|', $piece ) ) ) {
			$r .= $piece;
			continue;
		}

		// Long strings might contain expensive edge cases ...
		if ( 10000 < strlen( $piece ) ) {
			// ... break it up
			foreach ( _split_str_by_whitespace( $piece, 2100 ) as $chunk ) { // 2100: Extra room for scheme and leading and trailing paretheses
				if ( 2101 < strlen( $chunk ) ) {
					$r .= $chunk; // Too big, no whitespace: bail.
				} else {
					$r .= bboss_bbp_make_clickable( $chunk );
				}
			}
		} else {
			$ret = " {$piece} "; // Pad with whitespace to simplify the regexes
			$ret = apply_filters( 'bbp_make_clickable', $ret );
			$ret = substr( $ret, 1, -1 ); // Remove our whitespace padding.
			$r  .= $ret;
		}
	}

	// Cleanup of accidental links within links
	return preg_replace( '#(<a([ \r\n\t]+[^>]+?>|>))<a [^>]+?>([^>]+?)</a></a>#i', '$1$3</a>', $r );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_clickable' ) && ! function_exists( 'bbp_make_clickable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_clickable()}.
	 *
	 * @deprecated Use bboss_bbp_make_clickable() instead.
	 */
	function bbp_make_clickable( $text ) {
		return bboss_bbp_make_clickable( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Make URLs clickable in content areas
 *
 * @since BuddyPress 2.6.0
 *
 * @param  string $text
 * @return string
 */
function bboss_bbp_make_urls_clickable( $text = '' ) {
	$url_clickable = '~
		([\\s(<.,;:!?])                                # 1: Leading whitespace, or punctuation
		(                                              # 2: URL
			[\\w]{1,20}+://                            # Scheme and hier-part prefix
			(?=\S{1,2000}\s)                           # Limit to URLs less than about 2000 characters long
			[\\w\\x80-\\xff#%\\~/@\\[\\]*(+=&$-]*+     # Non-punctuation URL character
			(?:                                        # Unroll the Loop: Only allow puctuation URL character if followed by a non-punctuation URL character
				[\'.,;:!?)]                            # Punctuation URL character
				[\\w\\x80-\\xff#%\\~/@\\[\\]*(+=&$-]++ # Non-punctuation URL character
			)*
		)
		(\)?)                                          # 3: Trailing closing parenthesis (for parethesis balancing post processing)
	~xS';

	// The regex is a non-anchored pattern and does not have a single fixed starting character.
	// Tell PCRE to spend more time optimizing since, when used on a page load, it will probably be used several times.
	return preg_replace_callback( $url_clickable, '_make_url_clickable_cb', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_urls_clickable' ) && ! function_exists( 'bbp_make_urls_clickable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_urls_clickable()}.
	 *
	 * @deprecated Use bboss_bbp_make_urls_clickable() instead.
	 */
	function bbp_make_urls_clickable( $text = '' ) {
		return bboss_bbp_make_urls_clickable( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Make FTP clickable in content areas
 *
 * @since BuddyPress 2.6.0
 *
 * @see make_clickable()
 *
 * @param  string $text
 * @return string
 */
function bboss_bbp_make_ftps_clickable( $text = '' ) {
	return preg_replace_callback( '#([\s>])((www|ftp)\.[\w\\x80-\\xff\#$%&~/.\-;:=,?@\[\]+]+)#is', '_make_web_ftp_clickable_cb', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_ftps_clickable' ) && ! function_exists( 'bbp_make_ftps_clickable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_ftps_clickable()}.
	 *
	 * @deprecated Use bboss_bbp_make_ftps_clickable() instead.
	 */
	function bbp_make_ftps_clickable( $text = '' ) {
		return bboss_bbp_make_ftps_clickable( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Make emails clickable in content areas
 *
 * @since BuddyPress 2.6.0
 *
 * @see make_clickable()
 *
 * @param  string $text
 * @return string
 */
function bboss_bbp_make_emails_clickable( $text = '' ) {
	return preg_replace_callback( '#([\s>])([.0-9a-z_+-]+)@(([0-9a-z-]+\.)+[0-9a-z]{2,})#i', '_make_email_clickable_cb', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_emails_clickable' ) && ! function_exists( 'bbp_make_emails_clickable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_emails_clickable()}.
	 *
	 * @deprecated Use bboss_bbp_make_emails_clickable() instead.
	 */
	function bbp_make_emails_clickable( $text = '' ) {
		return bboss_bbp_make_emails_clickable( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Make mentions clickable in content areas
 *
 * @since BuddyPress 2.6.0
 *
 * @see make_clickable()
 *
 * @param  string $text
 * @return string
 */
function bboss_bbp_make_mentions_clickable( $text = '' ) {
	return preg_replace_callback( '#([\s>])@([0-9a-zA-Z-_]+)#i', 'bboss_bbp_make_mentions_clickable_callback', $text );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_mentions_clickable' ) && ! function_exists( 'bbp_make_mentions_clickable' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_mentions_clickable()}.
	 *
	 * @deprecated Use bboss_bbp_make_mentions_clickable() instead.
	 */
	function bbp_make_mentions_clickable( $text = '' ) {
		return bboss_bbp_make_mentions_clickable( $text );
	}
}
// @bbwt-com-end compat-layer


/**
 * Callback to convert mention matchs to HTML A tag.
 *
 * @since BuddyPress 2.6.0
 *
 * @param array $matches Single Regex Match.
 *
 * @return string HTML A tag with link to user profile.
 */
function bboss_bbp_make_mentions_clickable_callback( $matches = array() ) {

	$user_id = bboss_get_userid_from_mentionname( $matches[2] );

	// If not userid then return.
	if ( ! $user_id ) {
		return $matches[0];
	}

	// Get user; bail if not found
	$user = get_userdata( $user_id );
	if ( empty( $user ) || bboss_bbp_is_user_inactive( $user->ID ) ) {
		return $matches[0];
	}

	// Create the link to the user's profile
	$url    = bboss_bbp_get_user_profile_url( $user->ID );
	$anchor = '<a href="%1$s" rel="nofollow">@%2$s</a>';
	$link   = sprintf( $anchor, esc_url( $url ), esc_html( $matches[2] ) );

	return $matches[1] . $link;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_make_mentions_clickable_callback' ) && ! function_exists( 'bbp_make_mentions_clickable_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_make_mentions_clickable_callback()}.
	 *
	 * @deprecated Use bboss_bbp_make_mentions_clickable_callback() instead.
	 */
	function bbp_make_mentions_clickable_callback( $matches = array() ) {
		return bboss_bbp_make_mentions_clickable_callback( $matches );
	}
}
// @bbwt-com-end compat-layer


/**
 * Convert mentions into links
 *
 * @since BuddyBoss 1.2.8
 *
 * @param string $data Content to convert mentions
 * @return string Filtered content
 */
function bboss_bbp_convert_mentions( $data ) {

	// Search mentions in the content.
	$usernames = bboss_find_mentions_by_at_sign( array(), $data );

	// We have mentions!
	if ( ! empty( $usernames ) ) {
		foreach ( (array) $usernames as $user_id => $username ) {
			$replacement = "<a class='bp-suggestions-mention' data-bb-hp-profile='" . esc_attr( $user_id ) . "' href='{{mention_user_id_" . esc_attr( $user_id ) . "}}' rel='nofollow'>@" . esc_html( $username ) . '</a>';
			if ( false === strpos( $data, $replacement ) ) {
				// Pattern for cases with existing <a>@mention</a> or @mention.
				$pattern = '/(?<=[^A-Za-z0-9\_\/\.\-\*\+\=\%\$\#\?]|^)@' . preg_quote( $username, '/' ) . '(?!\/)|<a[^>]*>@' . preg_quote( $username, '/' ) . '<\/a>/';
				$data    = preg_replace( $pattern, $replacement, $data );
			}
		}

		// Temporary variable to avoid having to run bp_find_mentions_by_at_sign() again.
		bboss()->forums->mentioned_users = $usernames;
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_convert_mentions' ) && ! function_exists( 'bbp_convert_mentions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_convert_mentions()}.
	 *
	 * @deprecated Use bboss_bbp_convert_mentions() instead.
	 */
	function bbp_convert_mentions( $data ) {
		return bboss_bbp_convert_mentions( $data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove HTML tags from the content.
 *
 * @since BuddyBoss 1.5.6
 *
 * @param string $content Content to filter.
 *
 * @return null|string|string[]
 */
function bboss_bbp_remove_html_tags( $content ) {
	// Removed html comments.
	$content = preg_replace( '/<!--(.|\s)*?-->/', '', $content );
	$content = preg_replace( '/&lt;!&#8211;(.|\s)*?&#8211;&gt;/', '', $content );

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_remove_html_tags' ) && ! function_exists( 'bbp_remove_html_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_remove_html_tags()}.
	 *
	 * @deprecated Use bboss_bbp_remove_html_tags() instead.
	 */
	function bbp_remove_html_tags( $content ) {
		return bboss_bbp_remove_html_tags( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Helper function to encode content if not already encoded.
 *
 * @since BuddyBoss 2.12.0
 *
 * @param string $content Content to potentially encode.
 *
 * @return string Encoded content.
 */
function bboss_bbp_encode_content_if_needed( $content ) {

	// Check if the content is already encoded (contains any HTML entities).
	if ( preg_match( '/&[a-zA-Z0-9#]+;/', $content ) ) {
		return $content;
	}

	return htmlspecialchars( $content, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_encode_content_if_needed' ) && ! function_exists( 'bbp_encode_content_if_needed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_encode_content_if_needed()}.
	 *
	 * @deprecated Use bboss_bbp_encode_content_if_needed() instead.
	 */
	function bbp_encode_content_if_needed( $content ) {
		return bboss_bbp_encode_content_if_needed( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Convert <code> tags to <pre> tags when saving from backend editor.
 * Also apply encoding to the content.
 * This ensures code snippets maintain their formatting when edited in the backend.
 *
 * @since BuddyBoss 2.12.0
 *
 * @param string $content Content to filter.
 *
 * @return string Content with <code> converted to <pre> when appropriate.
 */
function bboss_bbp_admin_convert_code_to_pre_and_apply_encoding( $content ) {
	// Only apply this conversion when saving from the admin area.
	if ( ! is_admin() || wp_doing_ajax() ) {
		return $content;
	}

	// Combined pattern to match both outermost <code> and <pre> tags using recursive regex.
	// This prevents issues with nested tags and ensures proper tag closure.
	$combined_pattern = '/(<code\b[^>]*>(?:(?>[^<]+)|(?R)|<(?!\/code\b)[^<]*)*<\/code>)|(<pre\b[^>]*>(?:(?>[^<]+)|(?R)|<(?!\/pre\b)[^<]*)*<\/pre>)/is';

	// Handle both <code> and <pre> tags in a single pass.
	$content = preg_replace_callback(
		$combined_pattern,
		function ( $matches ) {

			// Check if this is a <code> tag match (group 1 will be set).
			if ( ! empty( $matches[1] ) ) {
				// This is a <code> tag.
				$full_match = $matches[1];

				// Extract content between <code> and </code> tags.
				$code_content = preg_replace( '/^<code\b[^>]*>(.*)<\/code>$/is', '$1', $full_match );

				// Trim the content to remove leading/trailing whitespace.
				$code_content = trim( $code_content );

				// If the content contains line breaks, treat it as a pre block.
				// Otherwise, keep it as inline code.
				if ( false !== strpos( $code_content, "\n" ) || false !== strpos( $code_content, '<br' ) ) {
					// When converting to <pre>, we need to encode the content to maintain proper formatting, just like regular <pre> tags.
					$formatted_content = bboss_bbp_encode_content_if_needed( $code_content );

					// Ensure the entire content is properly wrapped in <pre> tags.
					return '<pre>' . $formatted_content . '</pre>';
				} else {
					$formatted_content = bboss_bbp_encode_content_if_needed( $code_content );
					// Keep inline code.
					return '<code>' . $formatted_content . '</code>';
				}
			} else {
				// This is a <pre> tag (group 2 will be set).
				$full_match = $matches[2];

				// Extract content between <pre> and </pre> tags.
				$pre_content = preg_replace( '/^<pre\b[^>]*>(.*)<\/pre>$/is', '$1', $full_match );

				// For <pre> tags, we always want to encode the content to prevent.
				// HTML injection and maintain proper formatting.
				$formatted_content = bboss_bbp_encode_content_if_needed( $pre_content );

				return '<pre>' . $formatted_content . '</pre>';
			}
		},
		$content
	);

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_admin_convert_code_to_pre_and_apply_encoding' ) && ! function_exists( 'bbp_admin_convert_code_to_pre_and_apply_encoding' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_admin_convert_code_to_pre_and_apply_encoding()}.
	 *
	 * @deprecated Use bboss_bbp_admin_convert_code_to_pre_and_apply_encoding() instead.
	 */
	function bbp_admin_convert_code_to_pre_and_apply_encoding( $content ) {
		return bboss_bbp_admin_convert_code_to_pre_and_apply_encoding( $content );
	}
}
// @bbwt-com-end compat-layer

