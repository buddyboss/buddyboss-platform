/**
 * Keeps scripts written for the popup library BuddyBoss used before bb-popup.js working.
 *
 * Loaded only for older add-on versions. See bb_core_enqueue_legacy_popup().
 *
 * @since BuddyBoss [BBVERSION]
 * @deprecated BuddyBoss [BBVERSION] Use $.fn.bbPopup and $.bbPopup.
 */
( function ( $ ) {

	if ( ! $.fn.bbPopup || $.fn.magnificPopup ) {
		return;
	}

	$.fn.magnificPopup = $.fn.bbPopup;
	$.magnificPopup    = $.bbPopup;

} )( jQuery );
