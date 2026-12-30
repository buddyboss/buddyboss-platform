/* jshint browser: true */
/* global bp, BP_Nouveau */
/* @version 1.0.0 */
window.bp = window.bp || {};

( function ( exports, $ ) {

	// Bail if not set.
	if ( typeof BP_Nouveau === 'undefined' ) {
		return;
	}

	bp.Nouveau = bp.Nouveau || {};

	/**
	 * [Media description]
	 *
	 * @type {Object}
	 */
	bp.Nouveau.Moderation = {

		/**
		 * [start description]
		 *
		 * @return {[type]} [description]
		 */
		start: function () {
			this.setupGlobals();

			// Listen to events ("Add hooks!").
			this.addListeners();

			this.unblockUser();
		},

		/**
		 * [setupGlobals description]
		 *
		 * @return {[type]} [description]
		 */
		setupGlobals: function () {
			// Init current page.
			this.current_page = 1;

			// Rows unblocked since the list was loaded: the members after them move back on the server pages.
			// Unblocks sent and not finished yet (request pending or row fading out) are counted apart.
			this.removed_count    = 0;
			this.pending_unblocks = 0;
		},

		/**
		 * [addListeners description]
		 */
		addListeners: function () {

			$( document ).on( 'click', '.bp-nouveau [data-bp-list="moderation"] .pager .md-more-container.load-more', this.injectModerations.bind( this ) );
			$('#buddypress [data-bp-list="members"]').on('bp_ajax_request', this.bp_ajax_connection_request);
		},

		injectModerations: function ( event ) {

			var store = bp.Nouveau.getStorage( 'bp-moderation' ),
				scope = store.scope || null, filter = store.filter || null, currentTarget = $( event.currentTarget );

			if ( currentTarget.hasClass( 'load-more' ) ) {
				var next_page = ( Number( this.current_page ) * 1 ) + 1, self = this, search_terms = '';

				// Stop event propagation.
				event.preventDefault();

				// An unblock in progress has not removed its row yet, so the page to ask for is not known.
				if ( 0 < this.pending_unblocks ) {
					return;
				}

				currentTarget.find( 'a' ).first().addClass( 'loading' );

				if ( $( '#buddypress .dir-search input[type=search]' ).length ) {
					search_terms = $( '#buddypress .dir-search input[type=search]' ).val();
				}

				// After unblocks, ask for the page holding the first member not listed yet; the rows
				// of that page that are already listed are dropped once it is appended.
				var removed_count = this.removed_count;

				if ( 0 < removed_count ) {
					var shown_rows = currentTarget.closest( '.moderation' ).find( '#moderation-list >tbody >tr' ).length;
					var per_page   = Math.round( ( shown_rows + removed_count ) / this.current_page );

					next_page = Math.floor( shown_rows / Math.max( 1, per_page ) ) + 1;

					// The first page carries the table itself, so it is loaded again instead of appended.
					if ( 1 === next_page ) {
						this.reloadList( currentTarget.closest( '.moderation' ) );
						return;
					}
				}

				var moderationList = currentTarget.closest( '.moderation' );

				var queryData;
				queryData = {
					object: 'moderation',
					scope: scope,
					filter: filter,
					search_terms: search_terms,
					page: next_page,
					method: 'append',
					target: '#buddypress [data-bp-list] table#moderation-list tbody',
				};

				bp.Nouveau.objectRequest(
					queryData
				).done(
					function ( response ) {
						self.holdUnblock( moderationList, false );

						if ( true === response.success ) {
							currentTarget.parent( '.pager' ).remove();

							// The Load More of the next page comes with the rows and is lost when they go into
							// the table body: parse it as the browser would (moved out of the table) and put it
							// after the table, where the first page has it.
							var nextPager = $( '<div>' ).html( '<table><tbody>' + response.data.contents + '</tbody></table>' ).children( '.pager' );

							$( queryData.target ).closest( 'table' ).after( nextPager );

							if ( 0 < removed_count ) {
								var listed = {};

								$( queryData.target ).children( 'tr' ).each( function () {
									var item_id = $( this ).find( '.moderation-item-actions [data-id]' ).attr( 'data-id' );

									if ( item_id && listed[ item_id ] ) {
										$( this ).remove();
									} else {
										listed[ item_id ] = true;
									}
								} );

								self.removed_count -= removed_count;
							}

							// Update the current page.
							self.current_page = next_page;

							jQuery( window ).scroll();
						}
					}
				).fail(
					function () {
						self.holdUnblock( moderationList, false );
					}
				);

				// A member unblocked now could come back with the page on its way, or shift the next one.
				// After the request: starting it aborts the previous one, which releases the rows.
				this.holdUnblock( moderationList, true );
			}
		},

		/**
		 * Load the blocked members list again from its first page.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} moderationList The blocked members list container.
		 */
		reloadList: function ( moderationList ) {
			var store        = bp.Nouveau.getStorage( 'bp-moderation' ),
				self         = this,
				search_terms = '';

			if ( $( '#buddypress .dir-search input[type=search]' ).length ) {
				search_terms = $( '#buddypress .dir-search input[type=search]' ).val();
			}

			// The list stays as it is: Load More and Unblock can be clicked again.
			var showError = function () {
				self.holdUnblock( moderationList, false );
				moderationList.find( '.pager a' ).removeClass( 'loading' );
				// Not any .bp-feedback: a message sent by the server (e.g. to log in) has replaced the list.
				moderationList.find( '.moderation_notice' ).removeClass( 'is_hidden' ).children( 'span' ).not( '.bp-icon' ).html( BP_Nouveau.moderation.unblock_error_msg );
			};

			moderationList.find( '.pager a' ).addClass( 'loading' );

			bp.Nouveau.objectRequest(
				{
					object: 'moderation',
					scope: store.scope || null,
					filter: store.filter || null,
					search_terms: search_terms,
					page: 1,
					method: 'reset',
					target: '#buddypress [data-bp-list="moderation"]',
				}
			).done(
				function ( response ) {
					if ( response && true === response.success ) {
						self.current_page  = 1;
						self.removed_count = 0;
					} else {
						// Refused by the server, e.g. the page was open long enough for its nonce to expire.
						showError();
					}
				}
			).fail(
				function ( jqXHR, textStatus ) {
					// A newer list request took its place.
					if ( 'abort' === textStatus ) {
						self.holdUnblock( moderationList, false );
						return;
					}

					showError();
				}
			);

			// Unblock is ignored on the listed rows until the reload has replaced them.
			// After the request: starting it aborts the previous one, which releases the rows.
			this.holdUnblock( moderationList, true );
		},

		/**
		 * Ignore Unblock on the listed members while a list request is running, or accept it again.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object}  moderationList The blocked members list container.
		 * @param {boolean} hold           True to ignore Unblock, false to accept it again.
		 */
		holdUnblock: function ( moderationList, hold ) {
			moderationList.find( '.bp-unblock-user' ).data( 'bb-busy', hold );
		},

		bp_ajax_connection_request: function (event, data) {
			var selector = $( '#friends-personal-li' ).find( '.count' );
			var oldValue = selector.html();
			if ( oldValue !== data.response.count ) {
				selector.html( data.response.count );
			}
		},

		unblockUser: function () {
			var self = this;

			$( document ).on( 'click', '.moderation-item-actions .bp-unblock-user', function ( event ) {

				// This member is already being unblocked, or the list is being loaded again.
				if ( $( this ).data( 'bb-busy' ) ) {
					return false;
				}

				if ( !confirm( BP_Nouveau.moderation.unblock_user_msg ) ) {
					return false;
				}

				$(event.currentTarget).append(' <i class="bb-icon-l bb-icon-spinner animate-spin"></i>');

				var curObj = $( this ).data( 'bb-busy', true );
				var id = curObj.attr( 'data-id' );
				var type = curObj.attr( 'data-type' );
				var nonce = curObj.attr( 'data-nonce' );
				var data = {
					action: 'bp_moderation_unblock_user',
					id: id,
					type: type,
					nonce: nonce,
				};

				// The list notice of this blocked members list; its text sits in the span next to the icon.
				var moderationList = curObj.closest( '.moderation' );
				var listNotice     = moderationList.find( '.bp-feedback' );
				var listNoticeText = listNotice.children( 'span' ).not( '.bp-icon' );

				if (!curObj.parent().closest('.moderation').find('.bp-feedback').hasClass('is_hidden')) {
					curObj.parent().closest('.moderation').find('.bp-feedback').addClass('is_hidden');
				}

				// Failed requests and answers that are not the JSON reply (logged out, PHP error) end here too.
				var showError = function ( response ) {
					var errors = ( response && response.data && response.data.message && response.data.message.errors ) ? response.data.message.errors : {};
					var msg    = BP_Nouveau.moderation.unblock_error_msg;

					self.pending_unblocks--;
					curObj.data( 'bb-busy', false );

					$(event.currentTarget).find('.bb-icon-spinner').remove();
					if (errors.bp_moderation_missing_data) {
						msg = errors.bp_moderation_missing_data;
					} else if (errors.bp_moderation_not_exit) {
						msg = errors.bp_moderation_not_exit;
					} else if (errors.bp_rest_invalid_id) {
						msg = errors.bp_rest_invalid_id;
					} else if (errors.bp_moderation_block_error) {
						msg = errors.bp_moderation_block_error;
					}
					curObj.parent().closest('.moderation').find('.bp-feedback').removeClass('is_hidden');
					listNoticeText.html( msg );
				};

				self.pending_unblocks++;

				$.post( ajaxurl, data, function ( response ) {
					if ( response && true === response.success ) {
						curObj.parent().closest('.moderation-item-wrp').fadeOut('normal', function () {
							curObj.parent().closest('.moderation-item-wrp').remove();
							self.removed_count++;
							var TableRow = moderationList.find( '#moderation-list >tbody >tr' ).length;

							if ( 0 >= TableRow && moderationList.find( '.pager' ).length ) {
								// More blocked members are on the next pages: show them instead of the empty state.
								self.reloadList( moderationList );
							} else if ( 0 >= TableRow ) {
								moderationList.find( '#moderation-list' ).remove();
								listNotice.removeClass( 'error bb-rl-notice--error' ).addClass( 'info bb-rl-notice--info' ).removeClass( 'is_hidden' );
								listNoticeText.html( BP_Nouveau.moderation.no_user_msg );
							}

							self.pending_unblocks--;
						});
					} else {
						showError( response );
					}
				} ).fail( function () {
					showError( null );
				} );
			} );
		},
	};

	// Launch BP Nouveau Moderation.
	bp.Nouveau.Moderation.start();

} )( bp, jQuery );
