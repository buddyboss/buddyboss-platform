/*!
 * BuddyBoss inline popup (bb-popup.js).
 *
 * Derived from Magnific Popup 1.1.0, http://dimsemenov.com/plugins/magnific-popup/
 * Copyright (c) 2014-2016 Dmitry Semenov. Released under the MIT License.
 * Full licence text: bb-popup.txt next to this file.
 */

/**
 * BuddyBoss inline popup.
 *
 * Shows a hidden element as a modal. a11y-dialog handles the dialog semantics, focus trap and
 * focus return; this file builds the mfp-* wrapper the stylesheets are written against.
 *
 * @since BuddyBoss [BBVERSION]
 */
( function ( $ ) {

	var EVENT_NS    = '.bbPopup',
		DATA_KEY    = 'bbPopup',
		READY_CLASS = 'mfp-ready',
		$window     = $( window ),
		$document   = $( document ),
		l10n        = window.bbPopupL10n || {},
		// Keep the a11y-dialog that loaded as this script's dependency. Another plugin
		// printing its own copy later replaces the global, and a different major version
		// has a different event API.
		Dialog      = window.A11yDialog,
		titleId     = 0,
		popup,
		prevStatus,
		inlinePlaceholder,
		lastInlineElement;

	/**
	 * Create a wrapper element.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {string} className Class suffix, added after "mfp-".
	 * @param {Object} appendTo  Optional. Element to append the new one to.
	 * @param {string} html      Optional. Inner HTML.
	 *
	 * @return {Object} jQuery element.
	 */
	function getEl( className, appendTo, html ) {
		var el = $( '<div>' ).addClass( 'mfp-' + className );

		if ( html ) {
			el.html( html );
		}

		if ( appendTo ) {
			el.appendTo( appendTo );
		}

		return el;
	}

	/**
	 * Put the element shown last back where it came from.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	function putInlineElementBack() {
		if ( lastInlineElement ) {
			inlinePlaceholder.after( lastInlineElement.addClass( 'mfp-hide' ) ).detach();
			lastInlineElement = null;
		}
	}

	/**
	 * Popup controller. A single instance serves every popup on the page.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	function Popup() {
		var appVersion = navigator.appVersion;

		this.isOpen     = false;
		this.isAndroid  = ( /android/gi ).test( appVersion );
		this.isIOS      = ( /iphone|ipad|ipod/gi ).test( appVersion );
		this.currItem   = null;
		this.content    = null;
		this.dialog     = null;
		this.readyTimer = null;

		// Fixed positioning is switched off on devices that handle it badly.
		this.probablyMobile = ( this.isAndroid || this.isIOS || /(Opera Mini)|Kindle|webOS|BlackBerry|(Opera Mobi)|(Windows Phone)|IEMobile/i.test( navigator.userAgent ) );
	}

	Popup.prototype = {

		constructor: Popup,

		/**
		 * Open a popup, or swap its content when one is already open.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} data  Options. See $.bbPopup.defaults.
		 * @param {Object} event Optional. The click that asked for the popup.
		 */
		open: function ( data, event ) {
			var self         = this,
				wrapClasses  = '',
				windowStyles = {},
				windowHeight,
				scrollbarSize;

			self.item = self.parseItem( data );

			if ( self.isOpen ) {
				self.updateItemHTML();
				return;
			}

			self.st              = $.extend( true, {}, $.bbPopup.defaults, data );
			self.fixedContentPos = 'auto' === self.st.fixedContentPos ? ! self.probablyMobile : self.st.fixedContentPos;

			if ( self.st.modal ) {
				self.st.closeOnContentClick = false;
				self.st.closeOnBgClick      = false;
				self.st.showCloseBtn        = false;
				self.st.enableEscapeKey     = false;
			}

			// The overlay and the wrapper are built once and reused.
			if ( ! self.bgOverlay ) {
				self.bgOverlay = getEl( 'bg' ).on(
					'click' + EVENT_NS,
					function () {
						self.close();
					}
				);

				self.wrap = getEl( 'wrap' ).attr( 'tabindex', -1 ).on(
					'click' + EVENT_NS,
					function ( e ) {
						if ( self.checkIfClose( e.target ) ) {
							self.close();
						}
					}
				);

				self.container = getEl( 'container', self.wrap );
				self.initDialog();
			}

			self.contentContainer = getEl( 'content' );
			self.closeBtn         = null;
			self.preloader        = self.st.preloader ? getEl( 'preloader', self.container, self.st.tLoading ) : null;

			if ( self.st.showCloseBtn ) {
				if ( ! self.st.closeBtnInside ) {
					self.wrap.append( self.getCloseBtn() );
				} else {
					wrapClasses += ' mfp-close-btn-in';
				}
			}

			if ( self.st.alignTop ) {
				wrapClasses += ' mfp-align-top';
			}

			if ( self.fixedContentPos ) {
				self.wrap.css(
					{
						overflow: self.st.overflowY,
						overflowX: 'hidden',
						overflowY: self.st.overflowY
					}
				);
			} else {
				self.wrap.css(
					{
						top: $window.scrollTop(),
						position: 'absolute'
					}
				);
			}

			if ( false === self.st.fixedBgPos || ( 'auto' === self.st.fixedBgPos && ! self.fixedContentPos ) ) {
				self.bgOverlay.css(
					{
						height: $document.height(),
						position: 'absolute'
					}
				);
			}

			if ( self.st.enableEscapeKey ) {
				$document.on(
					'keyup' + EVENT_NS,
					function ( e ) {
						if ( 27 === e.keyCode ) {
							self.close();
						}
					}
				);
			}

			$window.on(
				'resize' + EVENT_NS,
				function () {
					self.updateSize();
				}
			);

			if ( ! self.st.closeOnContentClick ) {
				wrapClasses += ' mfp-auto-cursor';
			}

			if ( wrapClasses ) {
				self.wrap.addClass( wrapClasses );
			}

			windowHeight = self.wH = $window.height();

			if ( self.fixedContentPos ) {
				if ( self.hasScrollBar( windowHeight ) ) {
					scrollbarSize = self.getScrollbarSize();
					if ( scrollbarSize ) {
						windowStyles.marginRight = scrollbarSize;
					}
				}
				windowStyles.overflow = 'hidden';
			}

			if ( self.st.mainClass ) {
				self.addClassToPopup( self.st.mainClass );
			}

			self.updateItemHTML();

			// Lock the page scroll and make up for the scrollbar that goes away.
			$( 'html' ).css( windowStyles );

			self.bgOverlay.add( self.wrap ).prependTo( self.st.prependTo || $( document.body ) );

			if ( self.dialog ) {
				if ( ! self.st.autoFocusLast ) {
					event = null;
				}
				self.dialog.show( event && event.originalEvent ? event.originalEvent : undefined );
			} else {
				self.lastFocusedEl = document.activeElement;
			}

			// Wait a frame so stylesheets can transition on the ready class.
			self.readyTimer = setTimeout(
				function () {
					self.readyTimer = null;
					if ( self.content ) {
						self.addClassToPopup( READY_CLASS );
						self.setFocus();
					} else {
						self.bgOverlay.addClass( READY_CLASS );
					}
				},
				16
			);

			self.isOpen = true;
			self.updateSize( windowHeight );
			self.trigger( 'open' );

			return data;
		},

		/**
		 * Close the popup.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		close: function () {
			var classesToRemove = READY_CLASS + ' ',
				windowStyles    = { marginRight: '' };

			if ( ! this.isOpen ) {
				return;
			}

			this.trigger( 'beforeClose' );
			this.isOpen = false;

			putInlineElementBack();
			this.trigger( 'close' );

			if ( this.readyTimer ) {
				clearTimeout( this.readyTimer );
				this.readyTimer = null;
			}

			this.bgOverlay.detach();
			this.wrap.detach();
			this.container.empty();

			if ( this.st.mainClass ) {
				classesToRemove += this.st.mainClass + ' ';
			}

			this.removeClassFromPopup( classesToRemove );

			if ( this.fixedContentPos ) {
				windowStyles.overflow = '';
				$( 'html' ).css( windowStyles );
			}

			$document.off( 'keyup' + EVENT_NS );
			$window.off( 'resize' + EVENT_NS );

			this.wrap.attr( 'class', 'mfp-wrap' ).removeAttr( 'style' );
			this.bgOverlay.attr( 'class', 'mfp-bg' ).removeAttr( 'style' );
			this.container.attr( 'class', 'mfp-container' );

			if ( this.closeBtn ) {
				this.closeBtn.detach();
			}

			this.wrap.removeAttr( 'aria-labelledby aria-label' );

			// Hand focus back to whatever had it before the popup opened.
			if ( this.dialog ) {
				if ( ! this.st.autoFocusLast ) {
					this.dialog.previouslyFocused = null;
				}
				this.hiding = true;
				this.dialog.hide();
				this.hiding = false;
			} else if ( this.st.autoFocusLast && this.lastFocusedEl ) {
				$( this.lastFocusedEl ).trigger( 'focus' );
			}

			this.currItem = null;
			this.content  = null;

			this.trigger( 'afterClose' );
		},

		/**
		 * Set up a11y-dialog on the wrapper.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		initDialog: function () {
			var self = this;

			if ( 'function' !== typeof Dialog ) {
				return;
			}

			self.dialog = new Dialog( self.wrap[0] );

			// Closing always goes through close(), so the content is put back and callbacks run.
			self.dialog.on(
				'hide',
				function ( e ) {
					var source = e && e.detail;

					if ( self.hiding ) {
						return;
					}

					if ( e && 'function' === typeof e.preventDefault ) {
						e.preventDefault();
					}

					if ( source && 'keydown' === source.type && ! self.st.enableEscapeKey ) {
						return;
					}

					self.close();
				}
			);
		},

		/**
		 * Turn the open request into an item: where the content is and which element asked for it.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} data Options passed to open().
		 *
		 * @return {Object} Item.
		 */
		parseItem: function ( data ) {
			var item, raw;

			if ( false === data.isObj ) {
				item     = { el: data.el };
				item.src = item.el.attr( 'data-mfp-src' );
				if ( ! item.src ) {
					item.src = item.el.attr( 'href' );
				}
			} else {
				raw  = Array.isArray( data.items ) ? data.items[ data.index || 0 ] : data.items;
				raw  = raw || {};
				item = { data: raw, src: raw.src };
			}

			item.type   = 'inline';
			item.index  = 0;
			item.parsed = true;

			return item;
		},

		/**
		 * Put the current item's content in the wrapper.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		updateItemHTML: function () {
			this.contentContainer.detach();

			if ( this.content ) {
				this.content.detach();
			}

			this.currItem = this.item;
			this.content  = this.getInline( this.currItem );

			if ( this.st.showCloseBtn && this.st.closeBtnInside && ! this.content.find( '.mfp-close' ).length ) {
				this.content.append( this.getCloseBtn() );
			}

			this.container.addClass( 'mfp-inline-holder' );
			this.contentContainer.append( this.content );
			this.container.prepend( this.contentContainer );
			this.setLabel();
		},

		/**
		 * Name the dialog after the first heading in its content, or give it a generic label.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		setLabel: function () {
			var heading = this.content.find( 'h1, h2, h3, h4, h5, h6, [role="heading"]' ).filter(
				function () {
					return '' !== $( this ).text().trim();
				}
			).first();

			this.wrap.removeAttr( 'aria-labelledby aria-label' );

			if ( heading.length ) {
				if ( ! heading.attr( 'id' ) ) {
					titleId += 1;
					heading.attr( 'id', 'bb-popup-title-' + titleId );
				}
				this.wrap.attr( 'aria-labelledby', heading.attr( 'id' ) );
			} else if ( this.st.ariaLabel ) {
				this.wrap.attr( 'aria-label', this.st.ariaLabel );
			}
		},

		/**
		 * Take the inline element out of the page, leaving a placeholder to return it to.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} item Item from parseItem().
		 *
		 * @return {Object} jQuery element to show.
		 */
		getInline: function ( item ) {
			var el, parent;

			// Return the previous element first: it may be the one asked for again.
			putInlineElementBack();

			el = item.src ? $( item.src ) : $();

			if ( el.length ) {
				parent = el[0].parentNode;
				if ( parent && parent.tagName ) {
					if ( ! inlinePlaceholder ) {
						inlinePlaceholder = getEl( 'hide' );
					}
					lastInlineElement = el.after( inlinePlaceholder ).detach().removeClass( 'mfp-hide' );
				}
				this.updateStatus( 'ready' );
			} else {
				this.updateStatus( 'error', this.st.tNotFound );
				el = $( '<div>' );
			}

			item.inlineElement = el;

			return el;
		},

		/**
		 * Reflect the loading status on the wrapper.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} status Status slug.
		 * @param {string} text   Optional. Text for the preloader.
		 */
		updateStatus: function ( status, text ) {
			if ( ! this.preloader ) {
				return;
			}

			if ( prevStatus !== status ) {
				this.container.removeClass( 'mfp-s-' + prevStatus );
			}

			if ( undefined !== text ) {
				this.preloader.html( text );
			}

			this.container.addClass( 'mfp-s-' + status );
			prevStatus = status;
		},

		/**
		 * Get the close button for the popup being opened.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {Object} jQuery element.
		 */
		getCloseBtn: function () {
			if ( ! this.closeBtn ) {
				this.closeBtn = $( this.st.closeMarkup.replace( '%title%', this.st.tClose ) );
			}

			return this.closeBtn;
		},

		/**
		 * Whether a click on the given element should close the popup.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} target Clicked element.
		 *
		 * @return {boolean} True to close.
		 */
		checkIfClose: function ( target ) {
			var closeOnContent = this.st.closeOnContentClick,
				closeOnBg      = this.st.closeOnBgClick;

			if ( $( target ).hasClass( 'mfp-prevent-close' ) ) {
				return false;
			}

			if ( closeOnContent && closeOnBg ) {
				return true;
			}

			if ( ! this.content || $( target ).hasClass( 'mfp-close' ) || ( this.preloader && target === this.preloader[0] ) ) {
				return true;
			}

			if ( target !== this.content[0] && ! $.contains( this.content[0], target ) ) {
				// The clicked element may have removed itself on click.
				if ( closeOnBg && $.contains( document, target ) ) {
					return true;
				}
			} else if ( closeOnContent ) {
				return true;
			}

			return false;
		},

		/**
		 * Keep the wrapper as tall as the viewport where fixed positioning is off.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {number} winHeight Optional. Known window height.
		 */
		updateSize: function ( winHeight ) {
			var zoomLevel, height;

			if ( this.isIOS ) {
				zoomLevel = document.documentElement.clientWidth / window.innerWidth;
				height    = window.innerHeight * zoomLevel;
				this.wrap.css( 'height', height );
				this.wH = height;
			} else {
				this.wH = winHeight || $window.height();
			}

			if ( ! this.fixedContentPos ) {
				this.wrap.css( 'height', this.wH );
			}
		},

		/**
		 * Run a callback from the options, with the popup as "this".
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} name Callback name: open, beforeClose, close or afterClose.
		 */
		trigger: function ( name ) {
			if ( this.st && this.st.callbacks && 'function' === typeof this.st.callbacks[ name ] ) {
				this.st.callbacks[ name ].call( this );
			}
		},

		addClassToPopup: function ( className ) {
			this.bgOverlay.addClass( className );
			this.wrap.addClass( className );
		},

		removeClassFromPopup: function ( className ) {
			this.bgOverlay.removeClass( className );
			this.wrap.removeClass( className );
		},

		hasScrollBar: function ( winHeight ) {
			return document.body.scrollHeight > ( winHeight || $window.height() );
		},

		setFocus: function () {
			( this.st.focus ? this.content.find( this.st.focus ).eq( 0 ) : this.wrap ).trigger( 'focus' );
		},

		getScrollbarSize: function () {
			var scrollDiv;

			if ( undefined === this.scrollbarSize ) {
				scrollDiv               = document.createElement( 'div' );
				scrollDiv.style.cssText = 'width: 99px; height: 99px; overflow: scroll; position: absolute; top: -9999px;';
				document.body.appendChild( scrollDiv );
				this.scrollbarSize = scrollDiv.offsetWidth - scrollDiv.clientWidth;
				document.body.removeChild( scrollDiv );
			}

			return this.scrollbarSize;
		}
	};

	/**
	 * Open the popup for a click on a bound element.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object} e       Click event, or an object carrying only "popupEl".
	 * @param {Object} el      Bound jQuery set.
	 * @param {Object} options Options stored for the set.
	 */
	function openClick( e, el, options ) {
		var midClick = undefined !== options.midClick ? options.midClick : $.bbPopup.defaults.midClick;

		if ( ! midClick && ( 2 === e.which || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey ) ) {
			return;
		}

		if ( e.type ) {
			e.preventDefault();

			// A click inside an open popup must not also close it.
			if ( popup.isOpen ) {
				e.stopPropagation();
			}
		}

		options.el = $( e.popupEl );
		if ( options.delegate ) {
			options.items = el.find( options.delegate );
		}

		popup.open( options, e.type ? e : null );
	}

	$.bbPopup = {
		instance: null,
		proto: Popup.prototype,

		/**
		 * Open a popup without a trigger element.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} options Options. "items.src" is the element to show.
		 */
		open: function ( options ) {
			options       = options ? $.extend( true, {}, options ) : {};
			options.isObj = true;

			return popup.open( options );
		},

		/**
		 * Close the open popup, if any.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		close: function () {
			return $.bbPopup.instance.close();
		},

		defaults: {
			midClick: false,
			mainClass: '',
			preloader: true,
			focus: '',
			closeOnContentClick: false,
			closeOnBgClick: true,
			closeBtnInside: true,
			showCloseBtn: true,
			enableEscapeKey: true,
			modal: false,
			alignTop: false,
			prependTo: null,
			fixedContentPos: 'auto',
			fixedBgPos: 'auto',
			overflowY: 'auto',
			closeMarkup: '<button title="%title%" type="button" class="mfp-close">&#215;</button>',
			tClose: 'Close (Esc)',
			tLoading: 'Loading...',
			tNotFound: 'Content not found',
			ariaLabel: l10n.label || 'Popup',
			autoFocusLast: true
		}
	};

	/**
	 * Bind a popup to the matched elements, or open the one already bound.
	 *
	 * $( '.trigger' ).bbPopup( { type: 'inline' } ) shows the element the trigger's href points to.
	 * $( '.trigger' ).bbPopup( 'open' ) opens it without a click.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object|string} options Options, or "open" / "close".
	 *
	 * @return {Object} The jQuery set.
	 */
	$.fn.bbPopup = function ( options ) {
		var el = $( this ),
			stored,
			target;

		if ( 'string' === typeof options ) {
			if ( 'open' === options ) {
				stored = el.data( DATA_KEY );
				if ( stored ) {
					if ( stored.delegate && ! stored.isObj ) {
						target = el.find( stored.delegate ).eq( 0 );
					} else if ( ! stored.isObj ) {
						target = el.eq( 0 );
					}
					openClick( { popupEl: target }, el, stored );
				}
			} else if ( 'close' === options ) {
				popup.close();
			}

			return el;
		}

		options = $.extend( true, {}, options );
		el.data( DATA_KEY, options );

		options.mainEl = el;

		if ( options.items ) {
			options.isObj = true;
		} else {
			options.isObj = false;
			if ( ! options.delegate ) {
				options.items = el;
			}
		}

		el.off( 'click' + EVENT_NS );

		if ( options.delegate && ! options.isObj ) {
			el.on(
				'click' + EVENT_NS,
				options.delegate,
				function ( e ) {
					e.popupEl = this;
					openClick( e, el, options );
				}
			);
		} else {
			el.on(
				'click' + EVENT_NS,
				function ( e ) {
					e.popupEl = this;
					openClick( e, el, options );
				}
			);
		}

		return el;
	};

	popup = $.bbPopup.instance = new Popup();

} )( jQuery );
