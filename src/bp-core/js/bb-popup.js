/**
 * BuddyBoss inline popup.
 *
 * Shows an element that is already on the page, hidden with the "mfp-hide" class, as a modal dialog.
 * a11y-dialog (vendor/a11y-dialog.js) provides the dialog role, the focus trap and the focus return.
 * This file moves the element into an overlay, locks the page scroll and puts the element back on close.
 *
 *     $( 'a.open-terms' ).bbPopup( { type: 'inline' } );            // Opens the element the href points to.
 *     $( 'a.block' ).bbPopup( { items: { src: '#block-member' } } ); // Opens the given element.
 *     $( 'a.block' ).bbPopup( 'open' );                              // Opens without a click.
 *     $.bbPopup.open( { items: { src: '#notice' } } );               // Opens without a trigger.
 *     $.bbPopup.close();
 *
 * The overlay keeps the mfp-* class names the BuddyBoss stylesheets, templates and add-ons are
 * written against: .mfp-bg, .mfp-wrap, .mfp-container, .mfp-content and .mfp-close.
 *
 * @since BuddyBoss [BBVERSION]
 */
( function ( $ ) {

	var EVENTS  = '.bbPopup',
		OPTIONS = 'bbPopupOptions',
		Dialog  = window.A11yDialog, // Kept here: another plugin may replace the global with its own copy later.
		strings = window.bbPopupL10n || {},
		named   = 0,
		popup;

	/**
	 * The popup. One object serves every popup on the page, because only one can be open at a time.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	function BBPopup() {
		this.isOpen    = false;
		this.st        = null; // Options of the open popup.
		this.currItem  = null; // { el: trigger, src: content selector or element }.
		this.content   = null; // The element being shown.
		this.bgOverlay = null;
		this.wrap      = null;
		this.container = null;
		this.holder    = null; // .mfp-content.
		this.dialog    = null;
		this.marker    = null; // Keeps the content's place on the page while it is shown.
		this.addedBtn  = null;
		this.closing   = false;
	}

	/**
	 * Create the overlay elements. Done once, on the first open.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	BBPopup.prototype.build = function () {
		var self = this;

		if ( self.wrap ) {
			return;
		}

		self.bgOverlay = $( '<div class="mfp-bg"></div>' );
		self.wrap      = $( '<div class="mfp-wrap"></div>' );
		self.container = $( '<div class="mfp-container mfp-inline-holder mfp-s-ready"></div>' ).appendTo( self.wrap );
		self.holder    = $( '<div class="mfp-content"></div>' ).appendTo( self.container );

		// The overlay scrolls when the content is taller than the screen.
		self.wrap.css(
			{
				overflowX: 'hidden',
				overflowY: 'auto'
			}
		);

		self.wrap.on(
			'click' + EVENTS,
			function ( event ) {
				self.onClick( event );
			}
		);

		if ( 'function' === typeof Dialog ) {
			self.dialog = new Dialog( self.wrap[0] );

			// Esc and anything else that hides the dialog goes through close(), so the content is put back.
			self.dialog.on(
				'hide',
				function ( event ) {
					if ( self.closing ) {
						return;
					}

					event.preventDefault();

					if ( self.st && self.st.enableEscapeKey ) {
						$.bbPopup.instance.close();
					}
				}
			);
		}
	};

	/**
	 * Close on a click on a close button, on the backdrop or, when asked for, on the content.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object} event Click event from the overlay.
	 */
	BBPopup.prototype.onClick = function ( event ) {
		var target    = event.target,
			inContent = this.content && ( target === this.content[0] || $.contains( this.content[0], target ) ),
			close     = false;

		if ( ! this.isOpen ) {
			return;
		}

		if ( $( target ).closest( '.mfp-close', this.wrap[0] ).length ) {
			close = true;
		} else if ( inContent ) {
			close = this.st.closeOnContentClick;
		} else if ( document.documentElement.contains( target ) ) {
			// Outside the content. An element that removed itself on click is not a backdrop click.
			close = this.st.closeOnBgClick;
		}

		if ( close ) {
			$.bbPopup.instance.close();
		}
	};

	/**
	 * Open the popup, or replace its content when it is already open.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object} options Options. See $.bbPopup.defaults.
	 * @param {Object} trigger Optional. jQuery element that asked for the popup.
	 * @param {Object} event   Optional. The click that asked for it.
	 */
	BBPopup.prototype.open = function ( options, trigger, event ) {
		var self   = this,
			item   = options && options.items,
			source;

		trigger = trigger && trigger.length ? trigger : $();

		if ( Array.isArray( item ) ) {
			item = item[0];
		}

		source = item && item.src ? item.src : ( trigger.attr( 'data-mfp-src' ) || trigger.attr( 'href' ) );

		if ( self.isOpen ) {
			// A trigger for the element already shown (a popup can be its own trigger): nothing to swap.
			// The content and its close button stay as they are, with the handlers callers bound to them.
			if ( self.content && self.content.length && self.find( source )[0] === self.content[0] ) {
				self.currItem = { el: trigger, src: source };
				return;
			}

			self.release( true );
			self.currItem = { el: trigger, src: source };
			self.show( source );
			self.focusIn();
			return;
		}

		self.st = $.extend( {}, $.bbPopup.defaults, options );

		if ( self.st.modal ) {
			self.st.closeOnContentClick = false;
			self.st.closeOnBgClick      = false;
			self.st.showCloseBtn        = false;
			self.st.enableEscapeKey     = false;
		}

		self.build();
		self.currItem = { el: trigger, src: source };
		self.wrap.toggleClass( 'mfp-close-btn-in', !! ( self.st.showCloseBtn && self.st.closeBtnInside ) );

		self.lockScroll();
		$( document.body ).prepend( self.bgOverlay, self.wrap );
		self.show( source );
		self.isOpen = true;

		// a11y-dialog hears Esc only while the focus is inside the popup. This covers the moments it
		// is not: the focused control was removed, or the content was replaced.
		$( document ).on(
			'keydown' + EVENTS,
			function ( keyEvent ) {
				if ( 'Escape' !== keyEvent.key || ! self.isOpen || ! self.st.enableEscapeKey ) {
					return;
				}

				if ( self.wrap[0] !== keyEvent.target && ! $.contains( self.wrap[0], keyEvent.target ) ) {
					$.bbPopup.instance.close();
				}
			}
		);

		if ( self.dialog ) {
			self.dialog.show( event );
		} else {
			self.wrap.attr( 'tabindex', '-1' ).trigger( 'focus' );
		}

		if ( self.st.focus && self.content ) {
			self.content.find( self.st.focus ).first().trigger( 'focus' );
		}

		// For stylesheets that animate the popup in.
		window.setTimeout(
			function () {
				if ( self.isOpen ) {
					self.bgOverlay.add( self.wrap ).addClass( 'mfp-ready' );
				}
			},
			20
		);

		self.callback( 'open' );
	};

	/**
	 * Find the element a source points to.
	 *
	 * A string is only ever used as a selector for an element on the page. It can come from a link's
	 * href or data-mfp-src attribute, so it is never handed to $(), which would build elements from a
	 * string that looks like HTML.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {string|Object} source Selector, element or jQuery object.
	 *
	 * @return {Object} jQuery object with the element, or empty.
	 */
	BBPopup.prototype.find = function ( source ) {
		if ( ! source ) {
			return $();
		}

		if ( 'string' !== typeof source ) {
			return $( source ).first();
		}

		try {
			return $( document ).find( source ).first();
		} catch ( error ) {
			// Not a selector, for example a link to another page.
			return $();
		}
	};

	/**
	 * Move the content element into the overlay.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {string|Object} source Selector or element to show.
	 */
	BBPopup.prototype.show = function ( source ) {
		var content = this.find( source ),
			heading;

		this.content = content;

		if ( content.length && content[0].parentNode ) {
			// Leave a marker so the element returns to the same place.
			this.marker = $( '<span class="mfp-hide"></span>' ).insertBefore( content );
		}

		this.holder.append( content.removeClass( 'mfp-hide' ) );

		if ( this.st.showCloseBtn && ! content.find( '.mfp-close' ).length ) {
			// One button per open popup: when the content is replaced the same button moves to the
			// new content, so a handler a caller bound to it keeps working.
			if ( ! this.addedBtn ) {
				this.addedBtn = $( '<button type="button" class="mfp-close">&#215;</button>' ).attr(
					{
						title: strings.close || 'Close',
						'aria-label': strings.close || 'Close'
					}
				);
			}

			this.addedBtn.appendTo( this.st.closeBtnInside && content.length ? content : this.wrap );
		}

		// Name the dialog after its first heading.
		heading = content.find( 'h1, h2, h3, h4, h5, h6, [role="heading"]' ).filter(
			function () {
				return '' !== $( this ).text().trim();
			}
		).first();

		this.wrap.removeAttr( 'aria-labelledby aria-label' );

		if ( heading.length ) {
			if ( ! heading.attr( 'id' ) ) {
				named += 1;
				heading.attr( 'id', 'bb-popup-title-' + named );
			}
			this.wrap.attr( 'aria-labelledby', heading.attr( 'id' ) );
		} else {
			this.wrap.attr( 'aria-label', this.st.ariaLabel || strings.label || 'Popup' );
		}
	};

	/**
	 * Move the focus into the popup when it is not there, so the keyboard keeps working after the
	 * content was replaced.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	BBPopup.prototype.focusIn = function () {
		var active = document.activeElement,
			target = this.st.focus && this.content ? this.content.find( this.st.focus ).first() : $();

		if ( active && active !== this.wrap[0] && $.contains( this.wrap[0], active ) ) {
			return;
		}

		if ( ! target.length ) {
			target = this.wrap.find( 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])' ).filter( ':visible' ).first();
		}

		if ( ! target.length ) {
			target = this.wrap.attr( 'tabindex', '-1' );
		}

		target.trigger( 'focus' );
	};

	/**
	 * Put the content element back where it was on the page.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {boolean} keepButton Optional. True when other content follows: the added close button
	 *                             is kept, with its handlers, for show() to place again.
	 */
	BBPopup.prototype.release = function ( keepButton ) {
		if ( this.addedBtn ) {
			if ( keepButton ) {
				this.addedBtn.detach();
			} else {
				this.addedBtn.remove();
				this.addedBtn = null;
			}
		}

		if ( this.content && this.content.length ) {
			this.content.addClass( 'mfp-hide' );

			if ( this.marker ) {
				this.marker.replaceWith( this.content );
			} else {
				this.content.detach();
			}
		}

		this.marker = null;
		this.holder.empty();
	};

	/**
	 * Close the popup.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	BBPopup.prototype.close = function () {
		if ( ! this.isOpen ) {
			return;
		}

		this.callback( 'beforeClose' );
		this.isOpen = false;
		$( document ).off( 'keydown' + EVENTS );

		this.release();
		this.callback( 'close' );

		this.bgOverlay.add( this.wrap ).removeClass( 'mfp-ready mfp-close-btn-in' ).detach();
		this.unlockScroll();

		// a11y-dialog returns the focus to the element that had it before the popup opened.
		if ( this.dialog ) {
			this.closing = true;
			this.dialog.hide();
			this.closing = false;
		}

		this.callback( 'afterClose' );

		this.content  = null;
		this.currItem = null;
	};

	/**
	 * Stop the page behind the popup from scrolling, without the layout shifting sideways.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	BBPopup.prototype.lockScroll = function () {
		var root = document.documentElement,
			gap  = window.innerWidth - root.clientWidth;

		$( root ).css(
			{
				overflow: 'hidden',
				marginRight: gap > 0 ? gap : ''
			}
		);
	};

	/**
	 * Let the page scroll again.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	BBPopup.prototype.unlockScroll = function () {
		$( document.documentElement ).css(
			{
				overflow: '',
				marginRight: ''
			}
		);
	};

	/**
	 * Run a callback from the options. "this" is the popup: this.currItem.el is the trigger and
	 * this.content the element shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {string} name open, beforeClose, close or afterClose.
	 */
	BBPopup.prototype.callback = function ( name ) {
		var callbacks = this.st && this.st.callbacks;

		if ( callbacks && 'function' === typeof callbacks[ name ] ) {
			callbacks[ name ].call( this );
		}
	};

	popup = new BBPopup();

	$.bbPopup = {
		instance: popup,
		proto: BBPopup.prototype,

		/**
		 * Options every popup starts from.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		defaults: {
			midClick: false,            // Also open on a middle click or a click with a modifier key.
			closeOnContentClick: false,
			closeOnBgClick: true,
			showCloseBtn: true,         // Add a close button when the content has none.
			closeBtnInside: true,       // Put that button inside the content.
			enableEscapeKey: true,
			modal: false,               // True: only code can close the popup.
			focus: '',                  // Selector, inside the content, to focus on open.
			ariaLabel: '',              // Name for a popup whose content has no heading.
			callbacks: {}
		},

		/**
		 * Open a popup without a trigger element.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} options Options. options.items.src is the element to show.
		 */
		open: function ( options ) {
			$.bbPopup.instance.open( options || {} );
		},

		/**
		 * Close the open popup, if there is one.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		close: function () {
			$.bbPopup.instance.close();
		}
	};

	/**
	 * Bind a popup to the matched elements, or open or close the one already bound.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object|string} options Options, or "open" / "close".
	 *
	 * @return {Object} The jQuery set.
	 */
	$.fn.bbPopup = function ( options ) {
		var set = this;

		if ( 'open' === options ) {
			if ( set.data( OPTIONS ) ) {
				$.bbPopup.instance.open( set.data( OPTIONS ), set.first() );
			}
			return set;
		}

		if ( 'close' === options ) {
			$.bbPopup.instance.close();
			return set;
		}

		// Any other method name: leave the popup bound to these elements as it is.
		if ( 'string' === typeof options ) {
			if ( window.console && window.console.warn ) {
				window.console.warn( 'bbPopup: "' + options + '" is not available. Use "open" or "close".' );
			}
			return set;
		}

		options = $.extend( {}, options );

		set.data( OPTIONS, options ).off( 'click' + EVENTS ).on(
			'click' + EVENTS,
			function ( event ) {
				var midClick = undefined !== options.midClick ? options.midClick : $.bbPopup.defaults.midClick;

				// Leave "open in a new tab" clicks to the browser.
				if ( ! midClick && ( 1 === event.button || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey ) ) {
					return;
				}

				// A close button inside a popup that is its own trigger closes it; it must not open it again.
				if ( this !== event.target && $( event.target ).closest( '.mfp-close' ).length ) {
					return;
				}

				event.preventDefault();

				// A trigger inside an open popup replaces the content; the same click must not close it.
				if ( $.bbPopup.instance.isOpen ) {
					event.stopPropagation();
				}

				$.bbPopup.instance.open( options, $( this ), event.originalEvent );
			}
		);

		return set;
	};

} )( jQuery );
