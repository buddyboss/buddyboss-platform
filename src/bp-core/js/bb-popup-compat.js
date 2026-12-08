/**
 * Keeps scripts written for Magnific Popup, which BuddyBoss used before bb-popup.js, working.
 *
 * Registered under the old "bp-nouveau-magnific-popup" handle, so code that lists that handle as a
 * dependency gets $.fn.magnificPopup backed by bb-popup.js. Inline popups only.
 * See bb_core_get_popup_scripts() and bb_core_enqueue_legacy_popup().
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
