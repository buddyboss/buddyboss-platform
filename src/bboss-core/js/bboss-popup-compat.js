/**
 * Keeps scripts written for Magnific Popup, which BuddyBoss used before bboss-popup.js, working.
 *
 * Registered under the old "bp-nouveau-magnific-popup" handle, so code that lists that handle as a
 * dependency gets $.fn.magnificPopup backed by bboss-popup.js. Inline popups only: a call for an
 * image, iframe, ajax or gallery popup, or one that uses the "delegate" option, is left alone
 * with a console warning, so a bound link still opens its href. A "data-mfp-src" attribute on
 * the trigger is read; method names other than "open" and "close" are ignored with a warning.
 * See bb_core_get_popup_scripts() and bb_core_enqueue_legacy_popup().
 *
 * @since BuddyBoss [BBVERSION]
 * @deprecated BuddyBoss [BBVERSION] Use $.fn.bbPopup and $.bbPopup.
 */
( function ( $ ) {

	if ( ! $.fn.bbPopup || $.fn.magnificPopup ) {
		return;
	}

	/**
	 * Whether the options ask for an inline popup, the only type bboss-popup.js shows.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object|string} options Magnific Popup options, or a method name.
	 *
	 * @return {boolean}
	 */
	function isInline( options ) {
		var type, item;

		if ( ! options || 'string' === typeof options ) {
			return true;
		}

		// One popup bound to a container for the links inside it: bboss-popup.js binds each element itself.
		if ( options.delegate ) {
			if ( window.console && window.console.warn ) {
				window.console.warn( 'BuddyBoss no longer includes Magnific Popup. The "delegate" option is not available; bind the popup to each link, or load your own copy of Magnific Popup to keep using it.' );
			}

			return false;
		}

		type = options.type;
		item = Array.isArray( options.items ) ? options.items[0] : options.items;

		if ( item && item.type ) {
			type = item.type;
		}

		if ( ! type || 'inline' === type ) {
			return true;
		}

		if ( window.console && window.console.warn ) {
			window.console.warn( 'BuddyBoss no longer includes Magnific Popup. The "' + type + '" popup type is not available; only inline popups are. Load your own copy of Magnific Popup to keep using it.' );
		}

		return false;
	}

	$.fn.magnificPopup = function ( options ) {
		return isInline( options ) ? $.fn.bbPopup.apply( this, arguments ) : this;
	};

	// A copy, so open() can be wrapped. instance, proto and defaults stay the objects bboss-popup.js uses.
	$.magnificPopup = $.extend(
		{},
		$.bbPopup,
		{
			open: function ( options ) {
				return isInline( options ) ? $.bbPopup.open( options ) : undefined;
			}
		}
	);

} )( jQuery );
