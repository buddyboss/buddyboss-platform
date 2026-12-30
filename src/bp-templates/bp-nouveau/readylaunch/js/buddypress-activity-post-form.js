/* global bp, BP_Nouveau, _, Backbone, tinymce, bp_media_dropzone, BBTopicsManager, BBActivityPostFeatureImage, unescape */
/* @version [BBVERSION] */
/*jshint esversion: 6 */
window.wp = window.wp || {};
window.bp = window.bp || {};

( function ( exports, $ ) {

	/**
	 * UTF-8 byte length of a string.
	 *
	 * The draft cap is a BYTE budget measured server-side with strlen().
	 * String.length counts UTF-16 code units, which undercounts every
	 * non-ASCII script - measured in-browser at 2.93x for CJK, 1.96x for
	 * emoji and 1.81x for Arabic. Comparing that against a byte cap meant the
	 * poster shed never fired on those communities: the payload looked small,
	 * js_preview stayed in, and the server refused the whole save instead - so
	 * the member simply lost the draft.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {string} str String to measure.
	 * @return {number} Length in bytes.
	 */
	var bbDraftByteLength = function ( str ) {
		try {
			return new Blob( [ str ] ).size;
		} catch ( e ) {
			// No Blob: encodeURIComponent percent-escapes each non-ASCII byte.
			return unescape( encodeURIComponent( str ) ).length;
		}
	};
	bp.Nouveau = bp.Nouveau || {};

	// Bail if not set.
	if ( 'undefined' === typeof bp.Nouveau.Activity || 'undefined' === typeof BP_Nouveau ) {
		return;
	}

	var bpNouveau              = 'undefined' === typeof bp.Nouveau.Activity.LocalizeActivityVars ? BP_Nouveau : bp.Nouveau.Activity.LocalizeActivityVars,
		bbRlAjaxUrl            = bpNouveau.ajaxurl,
		bbRlMedia              = bpNouveau.media,
		bbRlActivity           = bpNouveau.activity,
		bbRlNonce              = bpNouveau.nonces,
		bbRlDocument           = bpNouveau.document,
		bbRlVideo              = bpNouveau.video,
		bbRlIsActivitySchedule = bpNouveau.activity_schedule,
		bbRlIsActivityPolls    = bpNouveau.activity_polls,
		bbRlPlaceholderText    = bpNouveau.anchorPlaceholderText;

	// Build the WYSIWYG toolbar buttons list, applying translated tooltip labels when available
	// so the format toolbar (bold, ordered list, quote, etc.) isn't stuck in MediumEditor's English defaults.
	function bbGetActivityEditorToolbarButtons() {
		var buttonNames  = [ 'bold', 'italic', 'unorderedlist', 'orderedlist', 'quote', 'anchor', 'pre', 'h3', 'h4' ],
			buttonLabels = bpNouveau.activityEditorButtonLabels || {};

		return buttonNames.map(
			function ( buttonName ) {
				return buttonLabels[ buttonName ] ? { name: buttonName, aria: buttonLabels[ buttonName ] } : buttonName;
			}
		);
	}

	_.extend( bp, _.pick( wp, 'Backbone', 'ajax', 'template' ) );

	bp.Models      = bp.Models || {};
	bp.Collections = bp.Collections || {};
	bp.Views       = bp.Views || {};

	// Set the global variable for the edit activity privacy/album_id/folder_id/group_id maintain.
	bp.privacyEditable       = true;
	bp.album_id              = 0;
	bp.folder_id             = 0;
	bp.group_id              = 0;
	bp.privacy               = 'public';
	bp.draft_ajax_request    = null;
	bp.draft_inflight        = null;
	bp.draft_publishing      = false;
	bp.draft_feedback_timer  = null;
	bp.draft_feedback_transient = false;
	bp.old_draft_data        = false;
	bp.draft_activity        = {
		object: false,
		data_key: false,
		data: false,
		post_action: 'update',
		allow_delete_media: false,
		display_post: ''
	};
	bp.draft_local_interval  = false;
	bp.draft_ajax_interval   = false;
	bp.draft_content_changed = false;
	bp.draft_pending_sync    = false;
	bp.draft_base            = [ 'none' ];
	bp.draft_conflict        = false;
	bp.draft_save_blocked    = false;

	// Set by suspendDraft() while another feature borrows the composer, and
	// the timer that ends a borrow whose composer never opened.
	bp.draft_suspended       = false;
	bp.draft_suspend_timer   = false;

	// Set when a borrow ends (resumeDraft()) until the member's draft is back in
	// the editor (displayEditDraftActivityData()), or there is none to show.
	bp.draft_awaiting_open   = false;

	// Local copy state (watchOtherTabDrafts(), checkAndStoreDraftToLocalStorage()):
	// the draft data this tab held when another tab stored a newer copy, whether
	// this tab now leaves the local copy to that tab, and whether a refused
	// local write was reported. The revisions a discard or publish removed
	// (deletedDraftRevs()), while the next fetch decides what to show.
	bp.draft_local_written     = '';
	bp.draft_local_yielded     = false;
	bp.draft_local_full_notice = false;
	bp.draft_deleted_revs      = false;

	// Key of the draft whose local copy this browser refused to update; the
	// copy is settled once the server confirms a save (settleRefusedLocalDraft()).
	bp.draft_local_refused = '';

	// Held-draft hand-back state (handleHeldRefusal()): keys whose hand-back
	// this browser could not store, whether the conflict is that case, the
	// held revision this composer showed, and the one silent re-send.
	bp.draft_handback_unstored = {};
	bp.draft_conflict_unstored = false;
	bp.draft_shown_handback    = '';
	bp.draft_held_retry        = false;

	// A save sent from this page that the server has not confirmed yet. Its
	// text counts as typed here (guardHandbackCopy()): bp.draft_content_changed
	// is reset when a save is sent, not when it is stored.
	bp.draft_save_unconfirmed = false;

	/**
	 * [Activity description]
	 *
	 * @type {Object}
	 */
	bp.Nouveau.Activity.postForm = {
		start: function () {
			this.views           = new Backbone.Collection();
			this.ActivityObjects = new bp.Collections.ActivityObjects();
			this.buttons         = new Backbone.Collection();

			this.dropzoneView();

			this.postFormView();

			this.postFormPlaceholderView();

			// Get current draft activity.
			this.getCurrentDraftActivity();
			this.syncDraftActivity();
			this.setupPasteImageGuard();
			this.reloadWindow();
			this.watchOtherTabDrafts();
		},

		postFormView: function () {
			this.model        = new bp.Models.Activity(
				_.pick(
					bbRlActivity.params,
					[ 'user_id', 'item_id', 'object' ]
				)
			);
			var $activityForm = $( '.bb-rl-activity-update-form' );
			// Do not carry on if the main element is not available.
			if ( ! $activityForm.length ) {
				return;
			}

			// Create the BuddyPress Uploader.
			this.postForm = new bp.Views.PostForm();

			// Add it to views.
			this.views.add( { id: 'post_form', view: this.postForm } );

			// Display it.
			this.postForm.inject( '#' + $activityForm[0].id );

			// Wrap Avatar and Content section into header.
			var $formHeaderElements = $activityForm.find(
				'#bb-rl-user-status-huddle, #bb-rl-whats-new-privacy-stage, #bb-rl-whats-new-content, #bb-rl-whats-new-attachments'
			);

			// Wrap elements into the header section.
			if ( $formHeaderElements.length ) {
				$formHeaderElements.wrapAll( '<div class="bb-rl-whats-new-form-header"></div>' );
			}

			// Move Privacy stage into status huddle.
			var $privacyStage = $activityForm.find( '#bb-rl-whats-new-privacy-stage' );
			if ( $privacyStage.length ) {
				$privacyStage.appendTo( $activityForm.find( '.bb-rl-activity-post-name-status' ) );
			}

			var $this = this;

			$( document ).on(
				'click',
				'.bb-rl-activity-update-form.modal-popup:not(.bb-rl-activity-edit) .bb-rl-activity-update-form-overlay',
				function () {

					// Store data forcefully.
					if ( ! $this.postForm.$el.hasClass( 'bb-rl-activity-edit' ) ) {
						bp.Nouveau.Activity.postForm.clearDraftInterval();
						bp.Nouveau.Activity.postForm.collectDraftActivity();
						bp.Nouveau.Activity.postForm.postDraftActivity( false, false );
					}

					setTimeout(
						function () {
							$( '.bb-rl-activity-update-form.modal-popup #bb-rl-whats-new' ).blur();
							$( '.bb-rl-activity-update-form.modal-popup #bb-rl-aw-whats-new-reset' ).trigger( 'click' );
							// Post activity hide modal.
							var $singleActivityFormWrap = $( '#bb-rl-single-activity-edit-form-wrap' );
							if ( $singleActivityFormWrap.length ) {
								$singleActivityFormWrap.hide();
							}
						},
						0
					);
				}
			);

			Backbone.trigger( 'mediaprivacy' );
		},

		postFormPlaceholderView: function () {
			// Do not carry on if the main element is not available.
			var $activityFormPlaceholder = $( '#bb-rl-activity-form-placeholder' );
			if ( ! $activityFormPlaceholder.length ) {
				return;
			}

			// Create placeholder.
			this.postFormPlaceholder = new bp.Views.PostFormPlaceholder();

			// Add it to a view collection.
			this.views.add( { id: 'bb_rl_post_form_placeholder', view: this.postFormPlaceholder } );

			// Display it within selector.
			this.postFormPlaceholder.inject( '#' + $activityFormPlaceholder[0].id );

			var $headerElements = $( '.bb-rl-activity-form-placeholder #bb-rl-user-status-huddle, .bb-rl-activity-form-placeholder #bb-rl-whats-new-content-placeholder' );

			// Wrap the elements in a header container if they exist.
			if ( $headerElements.length ) {
				$headerElements.wrapAll( '<div class="bb-rl-whats-new-form-header"></div>' );
			}
		},

		dropzoneView: function () {
			this.dropzone = null;

			// set up dropzones auto discover to false so it does not automatically set dropzones.
			// Guarded — `bp-media-dropzone` (which loads the Dropzone library) is only
			// enqueued when at least one media feature is active (see
			// bp-templates/bp-nouveau/includes/media/functions.php). When all of
			// profile/group/messages media + group docs/albums + GIF + emoji are off,
			// Dropzone is undefined and the unguarded assignment throws TypeError,
			// halting `start()` so the post form composer never renders. Mirrors
			// the same guard pattern used at buddypress-activity.js:76.
			if ( 'undefined' !== typeof window.Dropzone ) {
				window.Dropzone.autoDiscover = false;
			}

			if ( ! _.isUndefined( bbRlMedia ) ) {
				this.dropzone_options = {
					url                          : bbRlAjaxUrl,
					timeout                      : 3 * 60 * 60 * 1000,
					dictFileTooBig               : bbRlMedia.dictFileTooBig,
					dictDefaultMessage           : bbRlMedia.dropzone_media_message,
					acceptedFiles                : 'image/*',
					autoProcessQueue             : true,
					addRemoveLinks               : true,
					uploadMultiple               : false,
					maxFiles                     : ! _.isUndefined( bbRlMedia.maxFiles ) ? bbRlMedia.maxFiles : 10,
					maxFilesize                  : ! _.isUndefined( bbRlMedia.max_upload_size ) ? bbRlMedia.max_upload_size : 2,
					dictMaxFilesExceeded         : bbRlMedia.media_dict_file_exceeded,
					dictCancelUploadConfirmation : bbRlMedia.dictCancelUploadConfirmation,
					// previewTemplate : document.getElementsByClassName( 'activity-post-media-template' )[0].innerHTML.
					maxThumbnailFilesize : ! _.isUndefined( bbRlMedia.max_upload_size ) ? bbRlMedia.max_upload_size : 2,
				};

				// if defined, add custom dropzone options.
				if ( ! _.isUndefined( bbRlMedia.dropzone_options ) ) {
					Object.assign( this.dropzone_options, bbRlMedia.dropzone_options );
				}
			}
		},

		displayEditActivity: function ( activity_data, activity_URL_preview ) {
			// A posted activity is edited here, not the draft being checked.
			this.lockComposerForCheck( false );

			bp.draft_activity.allow_delete_media = true;
			bp.draft_activity.display_post       = 'edit';
			var self                             = this;

			// reset post form before editing.
			self.postForm.$el.trigger( 'reset' );

			// set edit activity data.
			self.editActivityData = activity_data;

			this.model.set( 'edit_activity', true );
			self.postForm.$el.addClass( 'bb-rl-activity-edit' ).addClass( 'loading' );
			self.postForm.$el.find( '.bb-rl-activity-privacy__label-group' ).hide().find( 'input#group' ).attr( 'disabled', true ); // disable group visibility level.
			self.postForm.$el.removeClass( 'bp-hide' );
			self.postForm.$el.find( '#bb-rl-whats-new-toolbar' ).addClass( 'hidden' );

			// add a pause to form to let it cool down a bit.
			setTimeout(
				function () {

					var bpActivityEvent = new Event( 'bp_activity_edit' );
					bp.Nouveau.Activity.postForm.displayEditDraftActivityData( activity_data, bpActivityEvent, activity_URL_preview );
				},
				0
			);

		},

		/**
		 *
		 * Renamed it displayEditActivityPopup to displayEditActivityForm();
		 *
		 * @param activity_data
		 * @param activity_URL_preview
		 */
		displayEditActivityForm : function ( activity_data, activity_URL_preview ) {
			var self                     = this,
				$activityForm            = $( '#bb-rl-activity-form' ),
				$activityFormPlaceholder = $( '#bb-rl-activity-form-placeholder' ),
				$singleActivityFormWrap  = $( '#bb-rl-single-activity-edit-form-wrap' );
			if ( $singleActivityFormWrap.length ) {
				$singleActivityFormWrap.show();
			}
			var $whatsNew = $( '#bb-rl-whats-new' );

			// Set the global variable for the edit activity privacy/album_id/folder_id/group_id maintain.
			bp.privacyEditable = activity_data.can_edit_privacy;
			bp.album_id        = activity_data.album_id;
			bp.folder_id       = activity_data.folder_id;
			bp.group_id        = activity_data.group_id;
			bp.privacy         = activity_data.privacy;

			// Set the activity value.
			self.displayEditActivity( activity_data, activity_URL_preview );
			this.model.set( 'edit_activity', true );

			var edit_activity_editor         = $whatsNew[0];
			var edit_activity_editor_content = $( '#bb-rl-whats-new-content' )[0];

			window.activity_edit_editor = new window.MediumEditor(
				edit_activity_editor,
				{
					placeholder: {
						text: '',
						hideOnClick: true
					},
					toolbar: {
						buttons: bbGetActivityEditorToolbarButtons(),
						relativeContainer: edit_activity_editor_content,
						static: true,
						updateOnEmptySelection: true
					},
					imageDragging: false,
					anchor: {
						linkValidation: true
					}
				}
			);

			window.activity_edit_editor.subscribe(
				'editablePaste',
				function ( e ) {
					setTimeout(
						function () {
							// Wrap all target <li> elements in a single <ul>.
							var targetLiElements = $( e.target ).find( 'li' ).filter(
								function () {
									return ! $( this ).parent().is( 'ul' ) && ! $( this ).parent().is( 'ol' );
								}
							);
							if (targetLiElements.length > 0) {
								targetLiElements.wrapAll( '<ul></ul>' );
							}
						},
						0
					);
				}
			);

			// Now Show the Modal.
			$activityForm.addClass( 'modal-popup' ).closest( 'body' ).addClass( 'bb-rl-activity-modal-open' );

			$activityFormPlaceholder.show();

			setTimeout(
				function () {
					$( '#bb-rl-whats-new img.emoji' ).each(
						function ( index, Obj) {
							$( Obj ).addClass( 'emojioneemoji' );
							var emojis = $( Obj ).attr( 'alt' );
							$( Obj ).attr( 'data-emoji-char', emojis );
							$( Obj ).removeClass( 'emoji' );
						}
					);
				},
				10
			);

			self.activityEditHideModalEvent();
		},

		activityEditHideModalEvent: function () {
			var self      = this,
				$document = $( document );

			$document.on(
				'keyup',
				function ( event ) {
					if ( 27 === event.keyCode && false === event.ctrlKey ) {
						$( '.bb-rl-activity-update-form.modal-popup.bb-rl-activity-edit #bb-rl-aw-whats-new-reset' ).trigger( 'click' );
					}
				}
			);

			$document.on(
				'click',
				'.bb-rl-activity-update-form.modal-popup.bb-rl-activity-edit #bb-rl-aw-whats-new-reset',
				function () {
					self.postActivityEditHideModal();
				}
			);

		},

		postActivityEditHideModal: function () {

			// Reset Global variable after edit activity.
			bp.privacyEditable = true;
			bp.album_id        = 0;
			bp.folder_id       = 0;
			bp.group_id        = 0;
			bp.privacy         = 'public';

			$( '.bb-rl-activity-update-form.modal-popup' ).removeClass( 'modal-popup bb-rl-group-activity' ).closest( 'body' ).removeClass( 'bb-rl-activity-modal-open' );

			var $activityFormPlaceholder = $( '#bb-rl-activity-form-placeholder' ),
				$singleActivityFormWrap  = $( '#bb-rl-single-activity-edit-form-wrap' ),
				$tabActivityFormWrap     = $( '#bb-rl-activity-form' ),
				$whatsNewContent         = $( '#bb-rl-whats-new-content' );

			if ( $whatsNewContent.parent().is( '.bb-rl-edit-activity-content-wrap' ) ) {
				$whatsNewContent.unwrap();
			}

			$activityFormPlaceholder.hide();

			if ( $singleActivityFormWrap.length ) {
				$singleActivityFormWrap.hide();
			}

			if ( $tabActivityFormWrap.hasClass( 'is-bp-hide' ) ) {
				$tabActivityFormWrap.addClass( 'bp-hide' );
			}

			bp.Views.ActivityHeader.prototype.resetMultiMediaOptions();
		},

		/**
		 * Puts the fresh topic list into a restored draft and keeps the stored choice only when it is still in that list.
		 *
		 * A draft stores a copy of the topic list taken when it was saved. Topics can be deleted, renamed,
		 * reordered or restricted after that, so the list and the choice are taken from the current page instead.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draftTopics Draft topics data: topic_id, topic_name and topic_lists. Changed in place.
		 * @param {Array}  freshLists  Topic list localized for the current page.
		 */
		reconcileDraftTopics: function ( draftTopics, freshLists ) {
			freshLists              = _.isArray( freshLists ) ? freshLists : [];
			draftTopics.topic_lists = freshLists;

			var draftTopicId = parseInt( draftTopics.topic_id, 10 ) || 0;
			if ( ! draftTopicId ) {
				return;
			}

			var chosenTopic = _.find( freshLists, function ( topic ) {
				return parseInt( topic.topic_id, 10 ) === draftTopicId;
			} );

			if ( chosenTopic ) {
				// Pick up a rename made after the draft was saved.
				draftTopics.topic_name = chosenTopic.name;
			} else {
				// The topic was deleted or the member can no longer post in it.
				draftTopics.topic_id   = 0;
				draftTopics.topic_name = '';
			}
		},

		displayEditDraftActivityData: function ( activity_data, bpActivityEvent, activity_URL_preview ) {
			var self = this;

			self.postForm.$el.parent( '#bb-rl-activity-form' ).removeClass( 'bp-hide' );
			// Delay content application to ensure emojioneArea should not override the content.
			setTimeout( function() {
				// The composer was closed (Esc) before a draft was restored: leave it
				// empty, the next open restores the draft.
				var draftActivityId = parseInt( activity_data.id, 10 ),
					isDraft         = isNaN( draftActivityId ) || draftActivityId <= 0;
				if ( isDraft && ! $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) ) {
					return;
				}

				var $whatsNew = self.postForm.$el.find( '#bb-rl-whats-new' );
				$whatsNew.html( activity_data.content );

				// Place the caret at the end once the content is in, as the theme form does.
				if ( 0 < parseInt( activity_data.id ) && 'undefined' !== typeof window.getSelection && 'undefined' !== typeof document.createRange ) {
					var range = document.createRange();
					range.selectNodeContents( $whatsNew.get( 0 ) );
					range.collapse( false );
					var selection = window.getSelection();
					selection.removeAllRanges();
					selection.addRange( range );
				}

				// A restored draft (no activity ID) stores emoji as characters.
				if ( isDraft ) {
					self.wrapDraftEmoji( $whatsNew );
					bp.draft_awaiting_open = false;
				}
			}, 0 );

			self.postForm.$el.find( '#bb-rl-whats-new-title' ).val( activity_data.post_title );
			if ( activity_URL_preview != null ) {
				self.postForm.$el.find( '#bb-rl-whats-new' ).data( 'activity-url-preview', activity_URL_preview );
			}
			var element = self.postForm.$el.find( '#bb-rl-whats-new' ).get( 0 );
			element.focus();

			if ( 0 < parseInt( activity_data.id ) ) {
				self.postForm.$el.find( '#bb-rl-activity-id' ).val( activity_data.id );
			} else {
				activity_data.gif          = activity_data.gif_data;
				activity_data.group_name   = activity_data.item_name;
				activity_data.group_avatar = activity_data.group_image;

				if ( 'group' === activity_data.object ) {
					activity_data.object = 'groups';
				}
			}

			// Trigger custom event for edit activity loaded.
			$( 'body' ).trigger( 'bb_activity_event',
				{
					type          : 'bb_activity_edit_loaded_at_start',
					model         : self.model,
					activity_data : activity_data,
				}
			);

			// Set link image index and confirm image index.
			self.postForm.model.set(
				{
					link_image_index      : activity_data.link_image_index_save,
					link_image_index_save : activity_data.link_image_index_save
				}
			);

			if ( 'undefined' !== typeof bbRlIsActivitySchedule && bbRlIsActivitySchedule.strings.activity_schedule_enabled ) {
				if ( 'scheduled' === activity_data.activity_action_type || 'scheduled' === activity_data.status ) {

					// Set Schedule post data.
					self.postForm.model.set(
						{
							activity_schedule_date_raw: activity_data.activity_schedule_date_raw,
							activity_schedule_date    : activity_data.activity_schedule_date,
							activity_schedule_time    : activity_data.activity_schedule_time,
							activity_schedule_meridiem: activity_data.activity_schedule_meridiem
						}
					);

					if ( 'scheduled' === activity_data.status ) {
						self.postForm.model.set( 'activity_action_type', activity_data.status );
					} else {
						self.postForm.model.set( 'activity_action_type', activity_data.activity_action_type );
						// Check if time has passed and trigger warning.
						var activity_schedule_datetime = activity_data.activity_schedule_date_raw + ' ' + activity_data.activity_schedule_time + ' ' + activity_data.activity_schedule_meridiem,
							activity_schedule_date     = new Date( activity_schedule_datetime ),
							current_date               = new Date( bp.Nouveau.bbServerTime().currentServerTime );
						if ( current_date > activity_schedule_date ) {
							Backbone.trigger( 'onError', 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.scheduleWarning : '', 'warning' );
						}
					}
				} else if ( 'published' === activity_data.status ) {
					self.postForm.$el.addClass( 'hide-schedule-button' );
				}
			}

			// Display schedule button icon when privacy is not group for admin.
			var $whatsNewForm = $( '#bb-rl-whats-new-form' );
			if (
				'group' !== activity_data.privacy &&
				! _.isUndefined( bbRlIsActivitySchedule ) &&
				! _.isUndefined( bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
				true === bbRlIsActivitySchedule.params.can_schedule_in_feed
			) {
				$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
			}

			// Display poll button icon when privacy is not group for admin.
			if (
				'group' !== activity_data.privacy &&
				! _.isUndefined( bbRlIsActivityPolls ) &&
				! _.isUndefined( bbRlIsActivityPolls.params.can_create_poll_activity ) &&
				true === bbRlIsActivityPolls.params.can_create_poll_activity
			) {
				$whatsNewForm.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
			}

			// Show Hide Schedule post button according to group privacy.
			if ( 'group' === activity_data.privacy ) {
				// When change group from news feed.
				var schedule_allowed = $whatsNewForm.find( '#bb-rl-item-opt-' + activity_data.item_id ).data( 'allow-schedule-post' );
				if ( _.isUndefined( schedule_allowed ) ) {
					// When change group from news feed.
					if ( ! _.isUndefined( activity_data.schedule_allowed ) && 'enabled' === activity_data.schedule_allowed ) {
						schedule_allowed = activity_data.schedule_allowed;
						self.postForm.model.set( 'schedule_allowed', activity_data.schedule_allowed );
					} else if ( ! _.isUndefined( activity_data.schedule_allowed ) && 'disabled' === activity_data.schedule_allowed ) {
						schedule_allowed = 'disabled';
						self.postForm.model.set( 'schedule_allowed', activity_data.schedule_allowed );
					} else if (
						// On group page.
						! _.isUndefined( bbRlIsActivitySchedule ) &&
						! _.isUndefined( bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
						true === bbRlIsActivitySchedule.params.can_schedule_in_feed
					) {
						schedule_allowed = 'enabled';
					}
				}

				if ( ! _.isUndefined( schedule_allowed ) && 'enabled' === schedule_allowed ) {
					$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
				} else {

					// If schedule post is not allowed, then reset schedule post data.
					self.postForm.model.set(
						{
							activity_action_type      : null,
							activity_schedule_date_raw: null,
							activity_schedule_date    : null,
							activity_schedule_time    : null,
							activity_schedule_meridiem: null,
							schedule_allowed          : 'disabled'
						}
					);
					$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).addClass( 'bp-hide' );
				}

				// Poll data.
				var polls_allowed = $whatsNewForm.find( '#bb-rl-item-opt-' + activity_data.item_id ).data( 'allow-polls' );
				if ( _.isUndefined( polls_allowed ) ) {
					// When change group from news feed.
					if ( ! _.isUndefined( activity_data.polls_allowed ) && 'enabled' === activity_data.polls_allowed ) {
						polls_allowed = activity_data.polls_allowed;
						self.postForm.model.set( 'polls_allowed', activity_data.polls_allowed );
					} else if ( ! _.isUndefined( activity_data.polls_allowed ) && 'disabled' === activity_data.polls_allowed ) {
						polls_allowed = 'disabled';
						self.postForm.model.set( 'polls_allowed', activity_data.polls_allowed );
					} else if (
						// On group page.
						! _.isUndefined( bbRlIsActivityPolls ) &&
						! _.isUndefined( bbRlIsActivityPolls.params.can_create_poll_activity ) &&
						true === bbRlIsActivityPolls.params.can_create_poll_activity
					) {
						polls_allowed = 'enabled';
					}
				}

				if ( ! _.isUndefined( polls_allowed ) && 'enabled' === polls_allowed ) {
					$whatsNewForm.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
				} else {
					$whatsNewForm.find( '.bb-post-poll-button' ).addClass( 'bp-hide' );
				}
			}

			// Set poll data.
			if ( ! _.isUndefined( activity_data.poll ) && ! $.isEmptyObject( activity_data.poll ) ) {
				var pollObject = {
					id: activity_data.poll.id,
					user_id: parseInt( activity_data.poll.user_id ),
					item_id: ! _.isUndefined( activity_data.poll.item_id ) ? activity_data.poll.item_id : 0,
					vote_disabled_date: activity_data.poll.vote_disabled_date,
					question: activity_data.poll.question,
					options: activity_data.poll.options,
					allow_multiple_options: activity_data.poll.allow_multiple_options || false,
					allow_new_option: activity_data.poll.allow_new_option || false,
					duration: activity_data.poll.duration || 3,
					total_votes: activity_data.poll.total_votes,
					edit_poll: activity_data.edit_poll,
				};

				self.postForm.model.set(
					{
						poll    : pollObject,
						poll_id : activity_data.poll.id
					}
				);
			}

			var tool_box = $( '.bb-rl-activity-form.bb-rl-focus-in #bb-rl-whats-new-toolbar' );

			if ( ! _.isUndefined( self.activityToolbar ) ) {
				// Close and destroy existing gif,media,document,video instance.
				self.activityToolbar.closeSelectors( ['gif', 'media', 'document', 'video'] );
			}

			// Inject GIF.
			if ( ! _.isUndefined( activity_data.gif ) && Object.keys( activity_data.gif ).length ) {
				// Open the GIF picker when it is available. The saved GIF goes on the form model either
				// way, so it is kept on save without a GIF provider.
				if ( ! _.isUndefined( self.activityToolbar ) ) {
					self.activityToolbar.toggleGifSelector( bpActivityEvent );
				}
				self.postForm.model.set( 'gif_data', activity_data.gif );

				// Make tool box button disable.
				self.bbMakeToolBoxButtonDisabled(
					{
						toolBox  : tool_box,
						btnId    : '#bb-rl-activity-gif-button',
						btnClass : 'active'
					}
				);
				// END Toolbox Button.
			}

			// Inject medias.
			if ( ! _.isUndefined( activity_data.media ) && activity_data.media.length ) {
				// open media uploader for editing media.
				if ( ! _.isUndefined( self.activityToolbar ) ) {
					self.activityToolbar.toggleMediaSelector( bpActivityEvent );
				}

				// Make tool box button disable.
				self.bbMakeToolBoxButtonDisabled(
					{
						toolBox  : tool_box,
						btnId    : '#bb-rl-activity-media-button',
						btnClass : 'active no-click'
					}
				);
				// END Toolbox Button.

				bp.Readylaunch.Utilities.injectFiles(
					{
						commonData  : activity_data.media,
						id          : activity_data.id,
						self        : self,
						fileType    : 'media',
						dropzoneObj : self.dropzone,
						draftData   : true,
					}
				);
			}

			// Inject Documents.
			if ( ! _.isUndefined( activity_data.document ) && activity_data.document.length ) {
				// open document uploader for editing document.

				if ( ! _.isUndefined( self.activityToolbar ) ) {
					self.activityToolbar.toggleDocumentSelector( bpActivityEvent );
				}

				// Make tool box button disable.
				self.bbMakeToolBoxButtonDisabled(
					{
						toolBox  : tool_box,
						btnId    : '#bb-rl-activity-document-button',
						btnClass : 'active no-click'
					}
				);

				// END Toolbox Button.
				bp.Readylaunch.Utilities.injectFiles(
					{
						commonData  : activity_data.document,
						id          : activity_data.id,
						self        : self,
						fileType    : 'document',
						dropzoneObj : self.dropzone,
						draftData   : true,
					}
				);
			}

			// Inject Videos.
			if ( ! _.isUndefined( activity_data.video ) && activity_data.video.length ) {

				if ( ! _.isUndefined( self.activityToolbar ) ) {
					self.activityToolbar.toggleVideoSelector( bpActivityEvent );
				}

				// Make tool box button disable.
				self.bbMakeToolBoxButtonDisabled(
					{
						toolBox  : tool_box,
						btnId    : '#bb-rl-activity-video-button',
						btnClass : 'active no-click'
					}
				);
				// END Toolbox Button.
				bp.Readylaunch.Utilities.injectFiles(
					{
						commonData  : activity_data.video,
						id          : activity_data.id,
						self        : self,
						fileType    : 'video',
						dropzoneObj : self.dropzone,
						draftData   : true,
					}
				);
			}

			self.postForm.$el.find( '#bb-rl-whats-new' ).trigger( 'keyup' );
			self.postForm.$el.removeClass( 'loading' );

			// Update privacy status label.
			var privacy_label = self.postForm.$el.find( '#' + activity_data.privacy ).data( 'title' );
			self.postForm.$el.find( '#bb-rl-activity-privacy-point' ).removeClass().addClass( activity_data.privacy );
			self.postForm.$el.find( '.bb-rl-activity-privacy-status' ).text( privacy_label );
			self.postForm.$el.find( '.bb-rl-activity-privacy__input#' + activity_data.privacy ).prop( 'checked', true );

			// Update privacy status.
			var bpListActivity     = $( '[data-bp-list="activity"] #bb-rl-activity-' + activity_data.id ),
				privacy            = bpListActivity.find( 'ul.activity-privacy li.selected' ).data( 'value' ),
				privacy_edit_label = bpListActivity.find( 'ul.activity-privacy li.selected' ).text();

			if ( ! _.isUndefined( privacy ) ) {
				self.postForm.$el.find( '#bb-rl-activity-privacy-point' ).removeClass().addClass( privacy );
				self.postForm.$el.find( '.bb-rl-activity-privacy-status' ).text( privacy_edit_label );
				self.postForm.$el.find( '.bb-rl-activity-privacy__input#' + privacy ).prop( 'checked', true );
			}

			if ( ! _.isUndefined( activity_data ) ) {
				var typeSupport = $( '#bb-rl-whats-new-toolbar' ),
					$postEmoji  = $( '#bb-rl-editor-toolbar .bb-rl-post-emoji' ),
					// Same rule as isProfileDraftActivity(): a "Post in group" draft
					// with no group chosen (item_id 0) is restored in profile
					// context, so its toolbar must not offer the group's uploads.
					context     = (
						! _.isUndefined( activity_data.object ) && 'groups' === activity_data.object && 0 < parseInt( activity_data.item_id, 10 )
					) ? 'group' : 'profile',
					types       = ['media', 'document', 'video'];

				types.forEach(
					function ( type ) {
						var subtype        = type,
						activityKeyGroup   = 'group_' + type,
						activityKeyProfile = 'profile_' + type;
						if ( 'group' === context ) {
							if ( ! _.isUndefined( activity_data[ activityKeyGroup ] ) && false === activity_data[ activityKeyGroup ] ) {
								typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
								$( '.bb-rl-edit-activity-content-wrap #bb-rl-whats-new-attachments .bb-rl-activity-' + type + '-container #bb-rl-activity-post-' + type + '-uploader .dz-default.dz-message' ).hide();
							} else {
								// Un-hide the button the hide branch above hides, not
								// the toolbar container, which never carries this
								// class. A button hidden in the composer's starting
								// context stayed hidden after a restored draft or
								// edited post switched to a context that allows it.
								typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'bb-rl-' + type + '-support-hide' );
							}
						} else {
							var activityContainerElem = $( '.bb-rl-activity-' + type + '-container' );
							if ( ! _.isUndefined( activity_data[ activityKeyProfile ] ) && false === activity_data[ activityKeyProfile ] ) {
								typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
								activityContainerElem.find( '#bb-rl-activity-post-' + type + '-uploader .dz-default.dz-message' ).hide();
								activityContainerElem.css( 'pointer-events', 'none' );
							} else {
								activityContainerElem.css( 'pointer-events', 'auto' );
								typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'bb-rl-' + type + '-support-hide' );
							}
						}
					}
				);

				var emojiElement = $( '#bb-rl-whats-new-textarea' ).find( 'img.emojioneemoji' ),
					contextKey   = context === 'groups' ? 'groups' : 'profile';
				if ( 'groups' === context ) {
					bp.Nouveau.Activity.postForm.postGifGroup = new bp.Views.PostGifGroup( { model : this.model } );
				} else {
					bp.Nouveau.Activity.postForm.postGifProfile = new bp.Views.PostGifProfile( { model : this.model } );
				}

				// Check if emoji is enabled for the current context.
				if ( ! _.isUndefined( bbRlMedia ) && ! _.isUndefined( bbRlMedia.emoji ) && ! _.isUndefined( bbRlMedia.emoji[ contextKey ] ) && false === bbRlMedia.emoji[ contextKey ] ) {
					bp.Nouveau.Activity.postForm.unwrapEmoji( emojiElement );
					$postEmoji.addClass( 'bb-rl-post-emoji-hide' );
				} else {
					$postEmoji.removeClass( 'bb-rl-post-emoji-hide' );
				}
			}

			// set object of activity and item id when group activity.
			if ( ! _.isUndefined( activity_data.object ) && ! _.isUndefined( activity_data.item_id ) && 'groups' === activity_data.object ) {
				self.postForm.model.set(
					{
						item_id    : activity_data.item_id,
						object     : 'group',
						group_name : activity_data.group_name,
					}
				);

				self.postForm.$el.find( 'input#group' ).prop( 'checked', true );
				var $privacyPointElem = self.postForm.$el.find( '#bb-rl-activity-privacy-point' );
				if ( 0 < parseInt( activity_data.id ) ) {
					$privacyPointElem.removeClass().addClass( 'group bb-rl-activity-edit-group' );
				} else {
					if ( ! _.isUndefined( bp.draft_activity ) && '' !== bp.draft_activity.object && 'group' === bp.draft_activity.object && bp.draft_activity.data && '' !== bp.draft_activity.data ) {
						$privacyPointElem.removeClass().addClass( 'group bb-rl-activity-edit-group' );
					} else {
						$privacyPointElem.removeClass().addClass( 'group' );
					}
				}

				$privacyPointElem.find( 'i.bb-icon-angle-down' ).remove();
				self.postForm.$el.find( '.bb-rl-activity-privacy-status' ).text( activity_data.group_name );
				// display group avatar when edit any feed.
				if ( activity_data.group_avatar && false === activity_data.group_avatar.includes( 'mystery-group' ) ) {
					$privacyPointElem.find( 'span.bb-rl-privacy-point-icon' ).removeClass( 'bb-rl-privacy-point-icon' ).addClass( 'group-bb-rl-privacy-point-icon' ).html( '<img src="' + activity_data.group_avatar + '" alt=""/>' );
				}
			}

			// Do not allow the edit privacy if activity is belongs to any folder/album.
			if ( ! bp.privacyEditable && 'groups' !== activity_data.object ) {
				self.postForm.$el.addClass( 'bb-rl-activity-edit--privacy-idle' );
			} else {
				self.postForm.$el.removeClass( 'bb-rl-activity-edit--privacy-idle' );
			}

			if (
				! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
				! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
				BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
				! _.isUndefined( activity_data.topics )
			) {
				activity_data.topics.topic_id   = activity_data.topics.topic_id || 0;
				activity_data.topics.topic_name = activity_data.topics.topic_name || '';

				var isEditActivity = 0 < parseInt( activity_data.id, 10 );
				if (
					isEditActivity &&
					activity_data.item_id &&
					'groups' === activity_data.object
				) {
					// Edit a group post: keep the fresh group topic list supplied with the activity (PROD-8796).
					activity_data.topics.topic_lists = activity_data.topics.topic_lists;
				} else if (
					! isEditActivity &&
					activity_data.item_id &&
					'groups' === activity_data.object
				) {
					// Group draft: the page list belongs to this group only on the group's own page.
					// Elsewhere there is no fresh list for the group, so the draft's list is kept.
					if (
						'group' === BP_Nouveau.activity.params.object &&
						parseInt( BP_Nouveau.activity.params.item_id, 10 ) === parseInt( activity_data.item_id, 10 )
					) {
						self.reconcileDraftTopics( activity_data.topics, BP_Nouveau.activity.params.topics.topic_lists );
					}
				} else if ( ! isEditActivity ) {
					// Draft: use the fresh list for this page and drop a stored choice that is no longer in it.
					self.reconcileDraftTopics( activity_data.topics, BP_Nouveau.activity.params.topics.topic_lists );
				} else {
					activity_data.topics.topic_lists = BP_Nouveau.activity.params.topics.topic_lists;
				}
			}

			if ( 0 < parseInt( activity_data.id ) ) {
				Backbone.trigger( 'editactivity' );
			} else {
				self.postForm.$el.removeClass( 'bb-rl-focus-in--empty loading' );
			}

			// Validate Post title after draft/activity is loaded.
			if ( self.postForm && typeof self.postForm.postValidate === 'function' ) {
				setTimeout( function() {
					self.postForm.postValidate();
				}, 100 );
			}

			if (
				! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
				BP_Nouveau.activity.params.topics.topic_lists.length > 0 &&
				! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
				BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
				! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_activity_topic_required ) &&
				BP_Nouveau.activity.params.topics.bb_is_activity_topic_required
			) {
				BBTopicsManager.bbTopicValidateContent( {
					self         : self,
					selector     : self.postForm.$el,
					validContent : bp.Nouveau.Activity.postForm.validateContent(),
					class        : 'bb-rl-focus-in--empty',
					data         : activity_data,
					action       : 'draft_activity_loaded'
				} );
			}

			if ( activity_data && activity_data.topics ) {
				if ( '' === bp.draft_activity.display_post || 'edit' === bp.draft_activity.display_post ) {
					if ( 'scheduled' !== activity_data.status ) {
						self.postForm.model.set( 'topics', activity_data.topics );
						bp.draft_activity.data.topics = activity_data.topics;
					}
				}
				if ( 0 !== parseInt( activity_data.topics.topic_id ) ) {
					var $topicElement = $( '.bb-rl-topic-selector-list a[data-topic-id="' + activity_data.topics.topic_id + '"]' );
					if ( $topicElement.length > 0 ) {
						$topicElement.addClass( 'selected' );
						var topicName = activity_data.topics.topic_name;
						if ( ! topicName ) {
							topicName = $topicElement.text();
						}
						$( '.bb-rl-topic-selector-button' ).text( topicName );
					}
				} else {
					Backbone.trigger( 'topic:update', activity_data.topics );
				}
			}

			// Trigger custom event after edit activity loaded
			$( 'body' ).trigger( 'bb_activity_event',
				{
					type          : 'bb_activity_edit_loaded_at_end',
					model         : self.model,
					activity_data : activity_data,
				}
			);
		},

		getCurrentDraftActivity: function () {
			this.sweepExpiredLocalDrafts();

			if ( $( 'body' ).hasClass( 'activity' ) && ! _.isUndefined( bbRlActivity.params.object ) ) {
				bp.draft_activity.object = bbRlActivity.params.object;

				// Draft activity data.
				var activityDraftKey = 'draft_' + bbRlActivity.params.object;
				if ( 'group' === bbRlActivity.params.object ) {
					activityDraftKey = 'draft_' + bbRlActivity.params.object + '_' + bbRlActivity.params.item_id;
				} else if ( 0 < bbRlActivity.params.displayed_user_id ) {
					activityDraftKey = 'draft_' + bbRlActivity.params.object + '_' + bbRlActivity.params.displayed_user_id;
				}

				bp.draft_activity.data_key = activityDraftKey; // Save back to the object.
				var draft_data             = localStorage.getItem( activityDraftKey );
				if ( ! _.isUndefined( draft_data ) && null !== draft_data && 0 < draft_data.length ) {
					if ( null === this.deletedDraftRevs( activityDraftKey ) ) {
						// Parse data with JSON.
						// A corrupted value - a partial write from a crashed/killed
						// tab, a leftover from an incompatible older client, or
						// tampering - would otherwise throw a SyntaxError that aborts
						// the rest of start(): syncDraftActivity() (the server
						// fallback), the paste guard and the save-on-close handlers
						// would never wire up, silently. Treat a parse failure as
						// "no local draft" - drop the bad key and carry on (M13).
						var draft_activity_local_data = null;
						try {
							draft_activity_local_data = JSON.parse( draft_data );
						} catch ( e ) {
							localStorage.removeItem( activityDraftKey );
							$.removeCookie( activityDraftKey );
						}

						// The localStorage key is not scoped per user, so on a
						// shared/kiosk browser it can hold a DIFFERENT member's
						// draft. Server storage is per-user, but this cache is
						// per-browser - restoring it would leak one member's draft
						// into another's composer. Drop it when the stored owner is
						// not the current member (privacy).
						var draft_owner   = ( draft_activity_local_data && draft_activity_local_data.data && ! _.isUndefined( draft_activity_local_data.data.user_id ) ) ? parseInt( draft_activity_local_data.data.user_id, 10 ) : 0;
						var current_owner = parseInt( bbRlActivity.params.user_id, 10 );

						if ( draft_owner && current_owner && draft_owner !== current_owner ) {
							localStorage.removeItem( activityDraftKey );
							$.removeCookie( activityDraftKey );
						} else if ( draft_activity_local_data ) {
							bp.draft_activity.data = draft_activity_local_data.data;

							// A copy the server may not hold - handed back by an
							// eviction, or last sent by an unload beacon whose
							// response nobody read. It stays protected until a
							// save is confirmed (see postDraftActivity()).
							bp.draft_pending_sync = true === draft_activity_local_data.bb_draft_pending_sync;

							// The revisions this copy was built on; a save from
							// it may only replace one of those (bb_draft_base).
							bp.draft_base               = bp.Nouveau.Activity.postForm.draftBaseFrom( draft_activity_local_data );
							bp.draft_activity._draft_rev = draft_activity_local_data._draft_rev;
							bp.draft_shown_handback      = draft_activity_local_data._draft_handback ? String( draft_activity_local_data._draft_handback ) : '';
						}
					} else {
						$.removeCookie( activityDraftKey );
					}
				}
			}

			return bp.draft_activity;
		},

		/**
		 * Reset a draft saved on the "Select a group" step before a group was chosen.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} data The draft data.
		 *
		 * @return {Object} The draft data.
		 */
		resetUnconfirmedGroupDraft: function ( data ) {
			if ( ! data || 'group' === bbRlActivity.params.object || 0 < parseInt( data.item_id, 10 ) ) {
				return data;
			}

			// No group was chosen, so the draft is still a profile post.
			if ( 'group' === data.object || 'groups' === data.object ) {
				data.object = 'user';
			}
			if ( 'group' === data.privacy ) {
				data.privacy = 'public';
			}

			return data;
		},

		isProfileDraftActivity: function ( activity_data ) {
			// A stored draft carries the composer model's object, 'group'. Only
			// edit data, or a draft already passed through
			// displayEditDraftActivityData(), carries the component name
			// 'groups'. Matching 'groups' alone treated every restored group
			// draft as a profile draft, so the profile media settings stripped
			// its attachments. A group draft also needs a real group ID, the
			// same rule the server uses for a group draft key: "Post in: Group"
			// with no group chosen (item_id 0) stays a profile draft.
			return ! (
				! _.isUndefined( activity_data ) && ! _.isUndefined( activity_data.object ) && ! _.isUndefined( activity_data.item_id ) && ( 'group' === activity_data.object || 'groups' === activity_data.object ) && 0 < parseInt( activity_data.item_id, 10 )
			);
		},


		/**
		 * Fire the public bb_activity_draft_loaded event for the restored draft.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object|boolean} activity_data The restored draft data, or false when no draft exists.
		 * @param {jQuery} $whatsNewForm The composer form element.
		 *
		 * @return {void}
		 */
		triggerDraftLoadedEvent: function ( activity_data, $whatsNewForm ) {
			bp.draft_loaded_event_deferred = false;

			// Trigger custom event for draft activity loaded.
			$( 'body' ).trigger( 'bb_activity_event',
				{
					type           : 'bb_activity_draft_loaded',
					model          : this.model,
					activity_data  : activity_data,
					draft_activity : bp.draft_activity,
					$whatsNewForm  : $whatsNewForm
				}
			);
		},

		/**
		 * Mark the lazy fetch settled and replay the draft-loaded event deferred during the empty priming pass.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		settleDeferredDraftLoadedEvent: function () {
			// No server draft arrived: mark the fetch settled and replay the
			// event displayDraftActivity() deferred, so listeners still receive
			// exactly one fire - the empty one they got before the lazy path.
			bp.draft_fetch_settled = true;

			if ( ! bp.draft_loaded_event_deferred ) {
				return;
			}

			this.triggerDraftLoadedEvent( false, $( '#bb-rl-whats-new-form' ) );
		},

		/**
		 * Strip scriptable markup from a restored draft's content.
		 *
		 * The localStorage copy of a draft is member-editable storage that
		 * never passes through the server's kses sanitization, so a tampered
		 * local copy could otherwise inject script-capable markup into the
		 * composer when the draft is restored. The content is parsed in an
		 * inert document, so nothing executes or loads during the cleanup;
		 * normal composer markup passes through untouched.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} content Draft HTML content.
		 *
		 * @return {string} The content with scriptable markup removed.
		 */
		sanitizeDraftContent: function ( content ) {
			if ( ! content || 'string' !== typeof content ) {
				return content;
			}

			var doc            = document.implementation.createHTMLDocument( '' );
			doc.body.innerHTML = content;

			// Elements that can execute script, restyle the page, or hijack the host form.
			var blocked = doc.body.querySelectorAll( 'script, style, iframe, frame, frameset, object, embed, applet, form, input, button, textarea, select, link, meta, base, template, noscript, svg, math' );
			for ( var i = 0; i < blocked.length; i++ ) {
				if ( blocked[ i ].parentNode ) {
					blocked[ i ].parentNode.removeChild( blocked[ i ] );
				}
			}

			var nodes = doc.body.querySelectorAll( '*' );
			for ( var j = 0; j < nodes.length; j++ ) {
				var attrs = nodes[ j ].attributes;
				for ( var k = attrs.length - 1; 0 <= k; k-- ) {
					var attr_name = attrs[ k ].name.toLowerCase();

					// Drop non-printable characters so schemes like "java\nscript:" can't hide from the test below.
					var attr_value = attrs[ k ].value.replace( /[^\x21-\x7E]/g, '' ).toLowerCase();

					if (
						0 === attr_name.indexOf( 'on' ) ||
						// A style attribute can position an overlay for UI-redress and load
						// remote URLs via url(...), so it is dropped like the <style> element.
						'style' === attr_name ||
						(
							-1 !== [ 'href', 'src', 'srcset', 'poster' ].indexOf( attr_name ) &&
							/(^|,)(javascript|vbscript|data):/.test( attr_value )
						)
					) {
						nodes[ j ].removeAttribute( attrs[ k ].name );
					}
				}
			}

			return doc.body.innerHTML;
		},

		/**
		 * Scrub a URL taken from a restored draft before it is concatenated into
		 * an img `src` attribute.
		 *
		 * `group_image` / `group_avatar` come from the same member-editable
		 * localStorage copy as the draft body, and the restore path builds
		 * `'<img src="' + url + '"'` by string concatenation, so a value carrying
		 * a quote or angle bracket would break out of the attribute and a
		 * scriptable scheme would run. Anything unsafe collapses to a blank URL
		 * (M1). Legitimate http(s) avatar URLs pass through untouched.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} url Draft-supplied URL.
		 *
		 * @return {string} The URL, or '' when it is unsafe to inline.
		 */
		sanitizeDraftUrl: function ( url ) {
			if ( ! url || 'string' !== typeof url ) {
				return '';
			}

			var probe = url.replace( /[^\x21-\x7E]/g, '' ).toLowerCase();

			if ( /[<>"']/.test( url ) || /^(javascript|vbscript|data):/.test( probe ) ) {
				return '';
			}

			return url;
		},

		/**
		 * Turn emoji images back into their characters.
		 *
		 * Used where the emoji picker is off for the composer's context. The
		 * member may still type emoji there, and publishing sends characters
		 * anyway, so the text keeps them; removing the images deleted them from
		 * a restored draft.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {jQuery} $images The emoji images.
		 *
		 * @return {void}
		 */
		unwrapEmoji: function ( $images ) {
			$images.replaceWith(
				function () {
					return document.createTextNode( this.getAttribute( 'data-emoji-char' ) || this.getAttribute( 'alt' ) || '' );
				}
			);
		},

		/**
		 * Show a restored draft's emoji as the emoji picker's images again.
		 *
		 * A draft stores emoji as characters on purpose (collectDraftActivity()),
		 * so the text survives kses and publishing keeps it. Restoring put the
		 * characters back as plain text. Each emoji character becomes the
		 * picker's `img.emojioneemoji` again, with the character itself in
		 * alt and data-emoji-char: publish and the draft save turn exactly that
		 * class back into the same character. Only characters in the emoji
		 * library's own list are converted (the list the picker inserts from),
		 * and nothing changes when the library is not loaded.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {jQuery} $content The composer's content element.
		 *
		 * @return {void}
		 */
		wrapDraftEmoji: function ( $content ) {
			var lib = window.emojione;

			if ( ! $content || ! $content.length || ! lib || ! lib.emojioneList || 'function' !== typeof lib.escapeRegExp || 'function' !== typeof lib.unicodeCharRegex || 'function' !== typeof lib.shortnameConversionMap ) {
				return;
			}

			// Every emoji the library knows, longest sequence first - the same
			// list emojione.toShort() matches. Built once per page.
			if ( ! this.draftEmojiPattern ) {
				this.draftEmojiPattern = new RegExp( '(?:' + lib.escapeRegExp( lib.unicodeCharRegex() ) + ')', 'g' );
				this.draftEmojiMap     = lib.shortnameConversionMap();
			}

			var imageType = lib.imageType || 'png',
				settings  = window._wpemojiSettings,
				imagePath = 'svg' === imageType ?
					( settings && settings.svgUrl ? settings.svgUrl : 'https://s.w.org/images/core/emoji/12.0.0-1/svg/' ) :
					( settings && settings.baseUrl ? settings.baseUrl : 'https://s.w.org/images/core/emoji/12.0.0-1/72x72/' ),
				pattern   = this.draftEmojiPattern,
				charMap   = this.draftEmojiMap,
				doc       = $content[ 0 ].ownerDocument,
				walker    = doc.createTreeWalker( $content[ 0 ], 4 ), // NodeFilter.SHOW_TEXT.
				textNodes = [],
				node;

			while ( ( node = walker.nextNode() ) ) {
				textNodes.push( node );
			}

			_.each(
				textNodes,
				function ( textNode ) {
					var value = textNode.nodeValue,
						last  = 0,
						frag  = null,
						match;

					pattern.lastIndex = 0;

					while ( ( match = pattern.exec( value ) ) ) {
						var chr = match[ 0 ];

						if ( ! chr.length ) {
							pattern.lastIndex++;
							continue;
						}

						var entry = charMap[ chr ] ? lib.emojioneList[ charMap[ chr ] ] : null;

						if ( ! entry || ! entry.uc_output ) {
							continue;
						}

						var img = doc.createElement( 'img' );
						img.className = 'emojioneemoji';
						img.setAttribute( 'alt', chr );
						img.setAttribute( 'data-emoji-char', chr );
						img.setAttribute( 'src', imagePath + entry.uc_output + '.' + imageType );

						frag = frag || doc.createDocumentFragment();
						frag.appendChild( doc.createTextNode( value.slice( last, match.index ) ) );
						frag.appendChild( img );
						last = match.index + chr.length;
					}

					if ( frag ) {
						frag.appendChild( doc.createTextNode( value.slice( last ) ) );
						textNode.parentNode.replaceChild( frag, textNode );
					}
				}
			);
		},

		displayDraftActivity: function () {
			// The composer is borrowed (suspendDraft()): leave the member's draft alone.
			if ( bp.draft_suspended ) {
				return;
			}

			// A copy from this browser whose files are still being checked
			// (checkLocalDraftAttachments()) is shown once the answer is in.
			if ( 'pending' === bp.draft_attachment_check ) {
				bp.draft_display_after_check = true;
				this.lockComposerForCheck( true );
				return;
			}

			var activity_data = bp.draft_activity.data,
				$this         = this;

			// The composer was opened in this page view (collectDraftActivity()).
			bp.draft_composer_opened = true;

			// With a draft to show, the editor stays empty until the restore below
			// has run, and Esc can collect it before that.
			if ( ! activity_data ) {
				bp.draft_awaiting_open = false;
			}

			// The local copy of the draft is member-editable storage - scrub
			// scriptable markup before it reaches listeners or the editor.
			if ( activity_data && activity_data.content ) {
				activity_data.content = this.sanitizeDraftContent( activity_data.content );
			}

			// Same untrusted source: the group avatar URL is concatenated into an
			// img src on restore, so scrub it before any sink reads it (M1).
			if ( activity_data ) {
				if ( activity_data.group_image ) {
					activity_data.group_image = this.sanitizeDraftUrl( activity_data.group_image );
				}
				if ( activity_data.group_avatar ) {
					activity_data.group_avatar = this.sanitizeDraftUrl( activity_data.group_avatar );
				}
			}

			activity_data = this.resetUnconfirmedGroupDraft( activity_data );

			bp.draft_activity.allow_delete_media = true;

			var $whatsNewForm = $( '#bb-rl-whats-new-form' );

			// The draft is fetched lazily, so this method can run once before the
			// server copy arrives and again after. Firing the public event on
			// that empty priming pass would hand listeners a falsy activity_data
			// and then fire again with the real draft - they were built for a
			// single fire. Defer it instead; fetchServerDraftActivity() replays
			// the empty event if no draft ever materialises.
			if ( ! activity_data && true === bbRlActivity.params.has_draft && ! bp.draft_fetch_settled ) {
				bp.draft_loaded_event_deferred = true;
				return;
			}

			this.triggerDraftLoadedEvent( activity_data, $whatsNewForm );

			// Checked the draft is available or doesn't edit activity.
			if ( ! activity_data || $whatsNewForm.hasClass( 'bb-rl-activity-edit' ) ) {
				return;
			}

			var is_profile_activity = this.isProfileDraftActivity( activity_data ),
				types               = ['media', 'document', 'video'],
				typesLength         = types.length;
			for ( var i = 0; i < typesLength; i++ ) {
				if ( !_.isUndefined( BP_Nouveau[ types[ i ] ] ) ) {
					// Sync profile/group media/document/video.
					$this.syncMediaDocVideo( activity_data, types[ i ], is_profile_activity );
				}
			}

			setTimeout(
				function () {

					if ( $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) ) {

						// Add loader.
						$this.postForm.$el.addClass( 'loading' ).addClass( 'has-draft' );
						$this.showDraftRetentionNotice( true );

						var bpActivityEvent = new Event( 'bp_activity_edit' );

						bp.Nouveau.Activity.postForm.displayEditDraftActivityData( activity_data, bpActivityEvent, activity_data.link_url );
					}

				},
				0
			);
		},

		syncDraftActivity: function () {
			var self = this;
			// A draft restored from this browser's own copy never passes the
			// server's filter for files posted since: ask once which to drop.
			if ( bp.draft_activity.data && '' !== bp.draft_activity.data ) {
				self.checkLocalDraftAttachments();
			}

			if ( ! bp.draft_activity.data || '' === bp.draft_activity.data ) {

				const draftKey = bp.draft_activity.data_key;
				var deleted_revs = self.deletedDraftRevs( bp.draft_activity.data_key );

				// A discard or publish in this browser left the deleted marker.
				// When the marker names the revisions it removed, the stored
				// draft is still fetched and only those stay hidden
				// (deletedDraftHidden()), so a draft saved later on another
				// device shows. A marker that names none hides every source on
				// this load, as before.
				bp.draft_deleted_revs = ( deleted_revs && deleted_revs.length ) ? deleted_revs : false;

				// The server has no draft of this key, so the removed one is gone and
				// the marker is done. Left set, it would make the next load skip a
				// new draft that only this browser holds yet.
				if ( bp.draft_deleted_revs && true !== bbRlActivity.params.has_draft ) {
					$.removeCookie( bp.draft_activity.data_key );
				}

				if ( deleted_revs && ! deleted_revs.length ) {
					// A discard whose server delete may not have landed yet - never
					// resurrect the draft from any source on this load.
					bp.draft_activity.data             = false;
					bbRlActivity.params.draft_activity = '';
					localStorage.removeItem( draftKey );
					$.removeCookie( draftKey );

					// No lazy fetch is issued on this branch, so nothing would ever
					// settle a deferred draft-loaded event and the public event would
					// never fire at all. Mark it settled here.
					bp.draft_fetch_settled = true;
				} else if ( ! _.isUndefined( bbRlActivity.params.draft_activity.data_key ) && ! self.deletedDraftHidden( bbRlActivity.params.draft_activity ) ) {
					bp.old_draft_data = bbRlActivity.params.draft_activity.data;
					bp.draft_activity = self.withComposerFlags( bbRlActivity.params.draft_activity );
					bp.draft_activity.data = self.restoreVideoJsPreview( bp.draft_activity.data, bp.old_draft_data );
					// Route through the quota-safe helper, exactly as the Nouveau pack
					// does at the equivalent spot. A raw localStorage.setItem() here
					// would reintroduce the QuotaExceededError path the shedding helper
					// exists to avoid, were this (currently dead) inline-param branch
					// ever repopulated (L5).
					self.checkAndStoreDraftToLocalStorage( bp.draft_activity );
				} else if ( true === bbRlActivity.params.has_draft ) {
					// The draft is no longer echoed into page HTML - fetch the
					// server copy once when localStorage held nothing.
					self.fetchServerDraftActivity();
				}

			}
		},

		/**
		 * Fetch the server draft copy once when localStorage held nothing, then settle the draft-loaded event.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		fetchServerDraftActivity: function () {
			var self = this;

			// An in-flight fetch will settle on its own; a missing data_key means no
			// request is ever made, so settle here or the deferred event is stranded.
			if ( ! bp.draft_activity.data_key ) {
				self.settleDeferredDraftLoadedEvent();

				return;
			}

			if ( bp.draft_fetch_in_progress ) {
				return;
			}

			bp.draft_fetch_in_progress = true;

			bp.ajax.post(
				'bb_get_draft_activity',
				{
					_wpnonce_post_draft: bbRlActivity.params.post_draft_nonce,
					data_key: bp.draft_activity.data_key,
					object: bp.draft_activity.object,
					item_id: bbRlActivity.params.item_id
				}
			).done(
				function ( response ) {
					bp.draft_fetch_in_progress = false;

					// What the member typed in the composer while the fetch was in
					// flight. While the composer is borrowed (suspendDraft()) its text
					// belongs to the borrower, a share being written, and not to the
					// member's draft: counting it would block saving and withhold the
					// stored draft for the rest of the page view. The fetched draft is
					// kept instead and loads when the composer next opens after
					// resumeDraft().
					var bbTypedContent = ( ! bp.draft_suspended && ! _.isUndefined( self.postForm ) && self.postForm.$el ) ?
						$.trim( self.postForm.$el.find( '#bb-rl-whats-new' ).text().replace( /\u00a0/g, ' ' ) ) : '';

					// Evictions whose hand-back never reached this browser.
					// Typing in this composer before its draft loaded: a hand-back for
					// this key would be replaced by that text, so it stays held on the
					// server and the text is not saved over it in this page view.
					if (
						response && response.evicted_drafts && response.evicted_drafts[ bp.draft_activity.data_key ] &&
						(
							( bp.draft_activity.data && '' !== bp.draft_activity.data ) ||
							bp.draft_content_changed ||
							'' !== bbTypedContent
						)
					) {
						window.bbDraftHandbackSkipKeys = window.bbDraftHandbackSkipKeys || {};
						window.bbDraftHandbackSkipKeys[ bp.draft_activity.data_key ] = true;
						bp.draft_save_blocked = true;
					}

					self.handleEvictedDrafts( response );

					// A successful read clears any earlier failure state, so a
					// transient network blip at page load no longer disables server
					// sync for the rest of the page view - postDraftActivity()
					// re-attempts the read while the flag is set (M12).
					bp.draft_fetch_failed        = false;
					bp.draft_fetch_attempts      = 0;
					bp.draft_tick_retry_attempts = 0;

					if ( ! response.draft_activity || ! response.draft_activity.data ) {
						if ( bp.draft_deleted_revs ) {
							$.removeCookie( bp.draft_activity.data_key );
						}

						self.settleDeferredDraftLoadedEvent();
						return;
					}

					// Loaded after a discard or publish in this browser: keep the
					// draft it removed hidden (deletedDraftHidden()).
					if ( self.deletedDraftHidden( response.draft_activity ) ) {
						self.settleDeferredDraftLoadedEvent();
						return;
					}

					// The member may have started typing while the fetch was in
					// flight - never clobber newer local content with the older
					// server copy the fetch was only needed to seed.
					//
					// bp.draft_content_changed is only raised by the 3s autosave
					// interval, so it misses typing in the first ~3s of a slow
					// fetch. Read the composer's live content directly - the same
					// content check the forum packs use - so a keystroke in that
					// window is respected (M11).
					var hasLocalDraftData    = bp.draft_activity.data && '' !== bp.draft_activity.data,
						memberStartedWriting = bp.draft_content_changed || '' !== bbTypedContent;

					if ( hasLocalDraftData || memberStartedWriting ) {
						self.settleDeferredDraftLoadedEvent();

						// Suppressed because the member typed while the fetch was in
						// flight: the stored draft is intact but not loaded. Silence
						// reads as a lost draft, so tell them - the same notice the
						// forum packs show (M11 parity). Not shown when a local draft
						// was already present, since that draft stays on screen and
						// nothing was withheld.
						if ( ! hasLocalDraftData && memberStartedWriting && BP_Nouveau.activity.params.draft_not_restored_message ) {
							self.showDraftFeedback( BP_Nouveau.activity.params.draft_not_restored_message );

							// What the member typed is not based on the stored draft,
							// so it must not be saved over it in this page view.
							bp.draft_save_blocked = true;
						}

						return;
					}

					bp.draft_activity = self.withComposerFlags( response.draft_activity );
					bp.draft_base   = [ response.draft_activity._draft_rev || '' ];
					bp.draft_shown_handback = String( response.draft_activity._draft_rev || '' );
					bp.old_draft_data = response.draft_activity.data;
					// Restore video posters by ID (M20) - parity with the Nouveau pack.
					bp.draft_activity.data = self.restoreVideoJsPreview( bp.draft_activity.data, bp.old_draft_data );

					// A held draft handed back with this response is the server's
					// only copy, and the acknowledgement for it is already queued.
					// Keep the local copy marked pending, or closing the page
					// without opening the composer removes it (F-01).
					if ( self.isLocalDraftPending( bp.draft_activity.data_key ) || ( response.evicted_drafts && response.evicted_drafts[ bp.draft_activity.data_key ] ) ) {
						bp.draft_pending_sync = true;
					}

					// Routed through the shedding helper (ported from the nouveau
					// pack) rather than a bare setItem: a large video draft can
					// exceed the localStorage quota, and without shedding the
					// base64 poster the write throws QuotaExceededError, the copy
					// is never cached, and RL re-fetches over AJAX on every later
					// page load. The helper's own try/catch also keeps a throw from
					// aborting the restore below - caching is an optimisation,
					// displaying the draft is the point.
					self.checkAndStoreDraftToLocalStorage( bp.draft_activity );

					// When the composer opened before the fetch resolved, restore
					// into the open form now (fires bb_activity_draft_loaded).
					// ReadyLaunch toggles bb-rl-activity-modal-open, not the
					// nouveau pack's activity-modal-open class.
					if ( $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) && ! _.isUndefined( self.postForm ) && ! self.postForm.$el.hasClass( 'bb-rl-activity-edit' ) ) {
						self.displayDraftActivity();
					}
				}
			).fail(
				function () {
					bp.draft_fetch_in_progress = false;

					// One bounded retry, then refuse to overwrite. A failed read
					// used to settle silently, leaving the composer empty over a
					// draft that still exists on the server: the member assumes
					// nothing was saved, retypes, and the next autosave replaces
					// the draft the fetch could not read. The forum packs got this
					// protection; the activity packs created the same lazy-fetch
					// window and did not.
					bp.draft_fetch_attempts = ( bp.draft_fetch_attempts || 0 ) + 1;

					if ( bp.draft_fetch_attempts < 2 ) {
						window.setTimeout(
							function () {
								self.fetchServerDraftActivity();
							},
							2000
						);

						return;
					}

					bp.draft_fetch_failed = true;
					self.settleDeferredDraftLoadedEvent();

					if ( BP_Nouveau.activity.params.draft_fetch_failed_message ) {
						self.showDraftFeedback( BP_Nouveau.activity.params.draft_fetch_failed_message );
					}
				}
			);
		},

		/**
		 * Block image-only clipboard pastes into the composer; embedded data URLs are stripped server-side.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		setupPasteImageGuard: function () {
			var self = this;

			if ( bp.draft_paste_guard_bound || ! document.addEventListener ) {
				return;
			}

			bp.draft_paste_guard_bound = true;

			// A keyboard Cmd/Ctrl+V moves the paste into MediumEditor's body-level
			// paste bin, outside this form, so note that it started here.
			document.addEventListener(
				'keydown',
				function ( event ) {
					if ( ( event.metaKey || event.ctrlKey ) && 86 === event.keyCode && $( event.target ).closest( '#bb-rl-whats-new-form [contenteditable="true"]' ).length ) {
						bp.draft_keyboard_paste_at = Date.now();
					}
				},
				true
			);

			// Interim guard: a pasted bitmap becomes an inline base64
			// image of 1MB+, which the draft and publish pipelines strip anyway.
			// Refuse it at the moment of intent instead of silently losing it.
			// Capture phase, so it runs before MediumEditor's own paste handlers
			// on the editable and on the paste bin, which then skip the paste.
			document.addEventListener(
				'paste',
				function ( event ) {
					var $target     = $( event.target && 1 === event.target.nodeType ? event.target : ( event.target ? event.target.parentNode : null ) ),
						in_composer = $target.closest( '#bb-rl-whats-new-form [contenteditable="true"]' ).length,
						in_bin      = $target.closest( '[id^="medium-editor-pastebin-"]' ).length && bp.draft_keyboard_paste_at && 2000 > ( Date.now() - bp.draft_keyboard_paste_at );

					if ( ! in_composer && ! in_bin ) {
						return;
					}

					bp.draft_keyboard_paste_at = 0;

					if ( self.isImageOnlyPaste( event.clipboardData ) ) {
						event.preventDefault();
						self.showTransientDraftFeedback( bbRlActivity.params.paste_image_blocked_message );
					}
				},
				true
			);

			// A keyboard Cmd/Ctrl+V the listener above did not attribute to this
			// form is still refused by the editor, which reports it with this
			// event (V03).
			$( document ).on( 'bb-image-paste-blocked.bbDraftImageGuard', '#bb-rl-whats-new-form', function () {
				self.showTransientDraftFeedback( bbRlActivity.params.paste_image_blocked_message );
			} );
		},

		/**
		 * Whether a paste carries an image and no text.
		 *
		 * Office-suite copies (spreadsheet cells, rich text) put a bitmap
		 * rendition on the clipboard NEXT TO the text - the member is pasting
		 * text, so that goes through (embedded data: URLs are stripped
		 * server-side). A browser's "Copy image" puts the image file next to
		 * HTML that holds only an <img>, which the editor strips: nothing would
		 * be inserted, so it counts as an image paste (F-06).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {DataTransfer} clipboard The paste event's clipboard data.
		 *
		 * @return {boolean}
		 */
		isImageOnlyPaste: function( clipboard ) {
			var has_image = false,
				html      = '',
				html_text = '',
				plain     = '',
				doc,
				i;

			if ( ! clipboard || ! clipboard.items ) {
				return false;
			}

			for ( i = 0; i < clipboard.items.length; i++ ) {
				if ( 'file' === clipboard.items[ i ].kind && 0 === clipboard.items[ i ].type.indexOf( 'image/' ) ) {
					has_image = true;
				}
			}

			if ( ! has_image ) {
				return false;
			}

			try {
				plain = clipboard.getData( 'text/plain' ) || '';
				html  = clipboard.getData( 'text/html' ) || '';
			} catch ( e ) {
				return false;
			}

			if ( html ) {
				if ( 'function' !== typeof window.DOMParser ) {
					return false;
				}

				// An inert document: nothing in the pasted markup loads or runs.
				doc = ( new window.DOMParser() ).parseFromString( html, 'text/html' );
				$( doc ).find( 'style, script, title, meta' ).remove();
				html_text = doc.body ? ( doc.body.textContent || '' ) : '';
			}

			return '' === $.trim( plain.replace( /\u00a0/g, ' ' ) ) && '' === $.trim( html_text.replace( /\u00a0/g, ' ' ) );
		},

		/**
		 * Paste rewrites that keep the text of a pasted spreadsheet range.
		 *
		 * The composer's paste cleanup removes table markup together with its
		 * text, so a range copied from a spreadsheet pasted nothing (F-07).
		 * MediumEditor applies these to the pasted HTML before that cleanup:
		 * cells become space-separated text and each row a paragraph, the same
		 * as the forum and message editors.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {Array}
		 */
		tablePasteReplacements: function() {
			return [
				[ new RegExp( /<style[\s\S]*?<\/style>/gi ), '' ],
				[ new RegExp( /<\/?(?:colgroup|col)\b[^>]*>/gi ), '' ],
				[ new RegExp( /<\/?google-sheets-html-origin\b[^>]*>/gi ), '' ],
				[ new RegExp( /<\/?(?:table|thead|tbody|tfoot|caption)\b[^>]*>/gi ), '' ],
				[ new RegExp( /<tr\b[^>]*>/gi ), '<p>' ],
				[ new RegExp( /<\/tr>/gi ), '</p>' ],
				[ new RegExp( /<t[dh]\b[^>]*>/gi ), '' ],
				[ new RegExp( /<\/t[dh]>/gi ), ' ' ]
			];
		},

		/**
		 * A new random revision id for one draft save.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {string}
		 */
		newDraftRev: function() {
			var chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
				rev   = '',
				i;

			for ( i = 0; i < 16; i++ ) {
				rev += chars.charAt( Math.floor( Math.random() * chars.length ) );
			}

			return rev;
		},

		/**
		 * The revisions a stored or local draft copy was built on.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} copy Draft entry or local copy.
		 *
		 * @return {Array}
		 */
		draftBaseFrom: function( copy ) {
			if ( copy && _.isArray( copy._draft_base ) && copy._draft_base.length ) {
				return copy._draft_base.slice( -8 );
			}

			return [ ( copy && copy._draft_rev ) ? String( copy._draft_rev ) : '' ];
		},

		/**
		 * Whether this browser's copy of a draft key is marked pending.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key localStorage key.
		 *
		 * @return {boolean}
		 */
		isLocalDraftPending: function( key ) {
			try {
				var copy = JSON.parse( localStorage.getItem( key ) || 'null' );

				return !! ( copy && true === copy.bb_draft_pending_sync );
			} catch ( e ) {
				return false;
			}
		},

		/**
		 * Keep the newer stored draft after the server refused a save over it.
		 *
		 * The stored draft becomes the local copy, so a reload shows it; the
		 * member's text stays in the composer; saving stops for the page view.
		 * When the composer shows a held draft this browser restored and no
		 * save has stored yet, that local copy is the only one outside the
		 * screen: the composer's text is added to the stored draft instead
		 * ({@see mergeHandback}), so the reload shows both and saves them over
		 * the stored version, which the merge holds (NEW-HF-3).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} response The refusal, carrying `draft_activity`.
		 *
		 * @return {void}
		 */
		handleDraftConflict: function( response ) {
			var stored        = response.draft_activity,
				keep_handback = bp.draft_pending_sync && '' !== bp.draft_shown_handback && this.draftDataHasPayload( bp.draft_activity.data ),
				copy;

			// A held refusal of a composer whose text already is the held draft
			// is no conflict: saving carries on (handleHeldRefusal()).
			if ( response.held && this.handleHeldRefusal( response ) ) {
				return;
			}

			bp.draft_conflict     = true;
			bp.draft_pending_sync = false;
			this.clearDraftInterval();

			try {
				// Refused because a held draft of this key had not reached this
				// composer: handleEvictedDrafts() stored it and handleHeldRefusal()
				// added the member's text to that copy, which is what a reload
				// restores. When this browser could not store it, the notice says
				// the text was not saved (draftBlockMessage()).
				if ( response.held ) {
					this.showDraftFeedback( this.draftBlockMessage() || response.message || '' );

					return;
				}

				if ( stored && 'object' === typeof stored && stored.data_key ) {
					copy = _.extend( {}, stored, { _draft_local_at: Math.floor( Date.now() / 1000 ) } );

					// Keep the held revision this composer showed, not the stored
					// one, so a tab that shows the stored version does not write
					// over the merge (guardHandbackCopy()). The held draft's own
					// data is dropped: a publish elsewhere keeps the whole merge
					// (heldCopyToKeep()).
					if ( keep_handback ) {
						copy                 = _.omit( this.mergeHandback( { data: bp.draft_activity.data }, stored, parseInt( bbRlActivity.params.user_id, 10 ), false ), '_draft_handback_data' );
						copy._draft_handback = bp.draft_shown_handback;
					}

					localStorage.setItem( stored.data_key, JSON.stringify( copy ) );
				} else {
					localStorage.removeItem( bp.draft_activity.data_key );
				}
			} catch ( e ) {
				// Over quota: the server still holds the stored draft.
			}

			this.showDraftFeedback( bbRlActivity.params.draft_conflict_message || response.message || '' );
		},

		/**
		 * Settle a save refused because a held draft of its key had not reached
		 * this composer ({@see bb_draft_save_waits_for_handback()}).
		 *
		 * handleEvictedDrafts() has already stored the handed-back draft for the
		 * key: kept, replaced or merged with this browser's copy. When that copy
		 * holds exactly what the composer shows, the composer's text is the held
		 * draft or a later edit of it: the held revision joins the base and the
		 * save is sent again once, with no notice (V-05). Otherwise the
		 * composer's text is added to the stored copy, so the reload the
		 * conflict notice asks for shows both, and the caller stops saving.
		 * When this browser could not store the hand-back at all, nothing is
		 * added and the caller shows the save-failed notice; the server keeps
		 * the held draft (V-11).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} response The held refusal.
		 *
		 * @return {boolean} True when saving carries on.
		 */
		handleHeldRefusal: function( response ) {
			var key   = bp.draft_activity.data_key,
				entry = ( response.evicted_drafts && response.evicted_drafts[ key ] ) ? response.evicted_drafts[ key ] : null,
				rev   = ( entry && entry._draft_rev ) ? String( entry._draft_rev ) : '',
				copy  = this.localDraftCopy( key );

			if ( bp.draft_handback_unstored[ key ] ) {
				bp.draft_conflict_unstored = true;

				return false;
			}

			if ( ! copy ) {
				return false;
			}

			// The stored copy must itself be built on the held draft: a hand-back
			// that was skipped or not stored leaves this tab's own copy, which
			// is not.
			if ( rev && ! bp.draft_held_retry && -1 !== _.indexOf( [ String( copy._draft_rev || '' ) ].concat( this.draftBaseFrom( copy ) ), rev ) && this.canonicalDraftJson( copy.data ) === this.canonicalDraftJson( bp.draft_activity.data ) ) {
				bp.draft_held_retry     = true;
				bp.draft_shown_handback = rev;
				bp.draft_base           = _.uniq( bp.draft_base.concat( [ rev ] ) ).slice( -8 );
				bp.draft_pending_sync   = true;

				setTimeout(
					function () {
						bp.Nouveau.Activity.postForm.postDraftActivity( true, false );
					},
					0
				);

				return true;
			}

			this.absorbIntoHandback( copy );

			return false;
		},

		/**
		 * Add the composer's text to this browser's copy of a held draft the
		 * composer was not built on.
		 *
		 * The copy is the handed-back draft, or this browser's merge with it. The
		 * member's text is appended ({@see mergeHandback}), so a reload shows
		 * both, and the copy keeps the held revision as its base, so its save
		 * goes through. The merge holds the composer's draft too, so it is also
		 * based on the revisions the composer was built on: a composer that
		 * showed a version saved after the held one (another device saved over
		 * the key once this browser had acknowledged the hand-back) would
		 * otherwise get the merge refused as a conflict on the next page view,
		 * and the conflict would replace it with that version (NEW-HF-3). Not
		 * when the composer is not based on the stored draft, or the merge does
		 * not hold every other field of the composer's draft
		 * ({@see mergeKeepsComposerFields}).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} copy This browser's copy of the composer's key.
		 *
		 * @return {void}
		 */
		absorbIntoHandback: function( copy ) {
			var merged;

			if ( ! this.draftDataHasPayload( bp.draft_activity.data ) || this.canonicalDraftJson( copy.data ) === this.canonicalDraftJson( bp.draft_activity.data ) ) {
				return;
			}

			try {
				merged = this.mergeHandback( { data: bp.draft_activity.data }, copy, parseInt( bbRlActivity.params.user_id, 10 ), false );

				if ( ! bp.draft_save_blocked && ! bp.draft_fetch_failed && this.mergeKeepsComposerFields( merged.data, bp.draft_activity.data ) ) {
					merged._draft_base = _.uniq( bp.draft_base.concat( merged._draft_base ) ).slice( -8 );
				}

				localStorage.setItem( bp.draft_activity.data_key, JSON.stringify( merged ) );
			} catch ( e ) {
				// Over quota: the text stays on screen and the notice says it was not saved.
				bp.draft_conflict_unstored = true;
			}
		},

		/**
		 * Whether a hand-back merge holds every field of the composer's draft.
		 *
		 * mergeHandback() appends the composer's text and joins its attachment
		 * lists by ID. Every other field of the merge is the held draft's: its
		 * title, GIF, poll, topic, privacy, schedule and link preview, and any
		 * field a third party adds to the draft. A merge that dropped one of
		 * the composer's (a poll the held draft lacks, say) does not hold the
		 * composer's whole draft, so a save of it must not replace the version
		 * the composer was built on (H3-1): that version survives as the
		 * conflict instead. Fields blank in the composer have nothing to lose,
		 * and fields it derives from the group ({@see isDerivedDraftField}) are
		 * derived again on reload.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} merged_data The merged draft data.
		 * @param {Object} local_data  The composer's draft data.
		 *
		 * @return {boolean}
		 */
		mergeKeepsComposerFields: function( merged_data, local_data ) {
			var self = this,
				// What mergeHandback() merges from the composer: its text, its
				// attachment lists, and the owner it stamps.
				merged_fields = [ 'content', 'media', 'document', 'video', 'user_id' ];

			merged_data = ( merged_data && 'object' === typeof merged_data ) ? merged_data : {};
			local_data  = ( local_data && 'object' === typeof local_data ) ? local_data : {};

			return _.every(
				_.keys( local_data ),
				function ( field ) {
					var local_value;

					// What the merge takes from the composer, or what the
					// composer derives from the group (isDerivedDraftField()):
					// a restore adds those, so the held draft may lack them,
					// and a reload derives them again (NEW-HF-5).
					if ( -1 !== _.indexOf( merged_fields, field ) || self.isDerivedDraftField( field ) ) {
						return true;
					}

					local_value = self.draftFieldCompareValue( field, local_data[ field ] );

					return self.isBlankDraftValue( local_value ) || self.sameStoredDraftValue( local_value, self.draftFieldCompareValue( field, merged_data[ field ] ) );
				}
			);
		},

		/**
		 * Whether two draft field values are stored as the same value.
		 *
		 * The server stores a draft form-encoded, so its copy carries numbers
		 * and booleans as strings and drops empty lists and objects. Values
		 * are compared in that shape, with object keys sorted and empty
		 * members left out. A value that cannot be encoded counts as
		 * different, which keeps the caller on its safe path.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} first  A draft field value.
		 * @param {*} second Another draft field value.
		 *
		 * @return {boolean}
		 */
		sameStoredDraftValue: function( first, second ) {
			var self = this,
				// Encoded as a save sends it, without the members that carry
				// nothing: undefined, null and '' are all sent as an empty
				// value, and a member the stored copy never had is absent, so
				// the composer's `topics.topic_lists: undefined` and a stored
				// copy without the key are the same value (NEW-HF-5).
				stored = function ( value ) {
					return _.reject(
						$.param( { v: JSON.parse( self.canonicalDraftJson( value ) ) } ).split( '&' ),
						function ( pair ) {
							return '' === pair || '=' === pair.charAt( pair.length - 1 );
						}
					).join( '&' );
				};

			try {
				return stored( first ) === stored( second );
			} catch ( e ) {
				return false;
			}
		},

		/**
		 * Whether a draft field is derived by the composer rather than set by the member.
		 *
		 * The composer sets these from the group it posts to: whether the
		 * group allows scheduled posts and polls (`schedule_allowed`,
		 * `polls_allowed`, read from the group option or set to 'disabled'
		 * when a group draft is restored), and the group's name, avatar and
		 * selector id (`group_name`, `group_avatar`, `group-privacy`), all of
		 * which follow `item_id`. They change only with the group, which
		 * `item_id` already tracks, and a restore can add them although the
		 * stored draft lacks them. The member's own choices (`privacy`,
		 * `object`, `item_id`, the schedule date, the poll, the topic) are
		 * not derived.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} field Draft field name.
		 *
		 * @return {boolean}
		 */
		isDerivedDraftField: function( field ) {
			return -1 !== _.indexOf( [ 'schedule_allowed', 'polls_allowed', 'group_name', 'group_avatar', 'group-privacy' ], field );
		},

		/**
		 * A draft field's value in the form two drafts are compared in.
		 *
		 * `topics` holds the member's choice (`topic_id`) next to the label
		 * and list of topics the composer loads (`topic_name`, `topic_lists`),
		 * so only the chosen ID counts, and no topic (0) is blank. `object`
		 * is 'group' in the composer and 'groups' once restored. Any other
		 * value is returned unchanged.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} field Draft field name.
		 * @param {*}      value Field value.
		 *
		 * @return {*}
		 */
		draftFieldCompareValue: function( field, value ) {
			var topic_id;

			if ( 'topics' === field ) {
				topic_id = ( value && 'object' === typeof value ) ? parseInt( value.topic_id, 10 ) : 0;

				return topic_id ? String( topic_id ) : undefined;
			}

			if ( 'object' === field && 'group' === value ) {
				return 'groups';
			}

			return value;
		},

		/**
		 * Stop this composer writing over a held draft it never showed.
		 *
		 * Another tab, or the response to a save of another key, may have
		 * stored a handed-back draft under this composer's key, marked with its
		 * revision (`_draft_handback`). A composer that did not show it is not
		 * built on it, and its local save would replace the only copy this
		 * browser holds, before the acknowledgement it queued lets the server
		 * drop its own (V-09). When the member changed the composer since this
		 * page restored or last sent its draft, that text is added to the copy
		 * instead and saving stops, with the conflict notice. Otherwise the
		 * composer only shows a draft this browser already holds (another tab
		 * showing the same restored draft, say): the copy is left alone, with
		 * no notice, and nothing is sent, because the autosave sends only
		 * changed text (NEW-HF-2). The member's next change takes the conflict
		 * path above; a reload restores the copy.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draft The composer's draft about to be stored.
		 *
		 * @return {boolean} True when the local save must not run.
		 */
		guardHandbackCopy: function( draft ) {
			var copy = this.localDraftCopy( draft.data_key ),
				rev  = ( copy && copy._draft_handback ) ? String( copy._draft_handback ) : '';

			if ( ! rev || true !== copy.bb_draft_pending_sync || rev === bp.draft_shown_handback || -1 !== _.indexOf( bp.draft_base, rev ) ) {
				return false;
			}

			if ( this.draftDataHasPayload( draft.data ) && ( bp.draft_content_changed || bp.draft_save_unconfirmed ) ) {
				bp.draft_conflict     = true;
				bp.draft_pending_sync = false;
				this.clearDraftInterval();
				this.absorbIntoHandback( copy );
				this.showDraftFeedback( this.draftBlockMessage() );
			}

			return true;
		},

		/**
		 * The held draft to keep in this browser when the composer publishes.
		 *
		 * Publishing removes the key's local copy. When that copy is a held
		 * draft the composer never showed, or this browser's merge with one,
		 * the post did not include it, and removing the copy leaves it in no
		 * store once the queued acknowledgement reaches the server (V-08). The
		 * held draft alone is kept instead, pending, so the next visit restores
		 * it.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key localStorage key.
		 *
		 * @return {Object|null} The copy to store again, or null.
		 */
		heldCopyToKeep: function( key ) {
			var copy = this.localDraftCopy( key ),
				rev  = ( copy && copy._draft_handback ) ? String( copy._draft_handback ) : '';

			if ( ! rev || rev === bp.draft_shown_handback || -1 !== _.indexOf( bp.draft_base, rev ) ) {
				return null;
			}

			copy = _.extend( {}, copy, { bb_draft_pending_sync: true, _draft_unsynced: true } );

			if ( copy._draft_handback_data && 'object' === typeof copy._draft_handback_data ) {
				copy.data = copy._draft_handback_data;
			}

			return _.omit( copy, '_draft_handback_data' );
		},

		/**
		 * This browser's parsed copy of a draft key, or null.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key localStorage key.
		 *
		 * @return {Object|null}
		 */
		localDraftCopy: function( key ) {
			var copy = null;

			try {
				copy = JSON.parse( localStorage.getItem( key ) || 'null' );
			} catch ( e ) {
				copy = null;
			}

			return ( copy && 'object' === typeof copy ) ? copy : null;
		},

		/**
		 * Whether draft data holds anything to keep (text, a title, a GIF or an attachment).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} data Draft data.
		 *
		 * @return {boolean}
		 */
		draftDataHasPayload: function( data ) {
			var self = this;

			if ( ! data || 'object' !== typeof data ) {
				return false;
			}

			return this.draftHtmlHasContent( data.content ) || _.some(
				[ 'post_title', 'gif_data', 'media', 'document', 'video' ],
				function ( field ) {
					return ! self.isBlankDraftValue( data[ field ] );
				}
			);
		},

		/**
		 * The `_draft_unsynced` mark for a draft about to be stored locally.
		 *
		 * False only while the copy holds what the server confirmed it stored: a
		 * first copy read from the server, or one marked after a confirmed save
		 * ({@see markLocalDraftSynced}). Any change makes it true. Unlike an edit
		 * time it compares no clocks, so a skewed device clock cannot make a
		 * copy with unsaved text look older than a handed-back draft (V-10).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draft Draft about to be stored.
		 *
		 * @return {boolean}
		 */
		draftUnsynced: function( draft ) {
			var previous = this.localDraftCopy( draft.data_key );

			if ( previous ) {
				return this.canonicalDraftJson( previous.data ) === this.canonicalDraftJson( draft.data ) ? false !== previous._draft_unsynced : true;
			}

			return ! draft._draft_saved_at;
		},

		/**
		 * Mark the local copy synced after the server confirmed storing it.
		 *
		 * Only when the copy still holds what was sent: text typed while the
		 * save was in flight stays unsynced.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key       localStorage key.
		 * @param {string} sent_json canonicalDraftJson() of the data the save sent.
		 *
		 * @return {void}
		 */
		markLocalDraftSynced: function( key, sent_json ) {
			var copy = this.localDraftCopy( key );

			if ( ! copy || true === copy.bb_draft_pending_sync || false === copy._draft_unsynced || this.canonicalDraftJson( copy.data ) !== sent_json ) {
				return;
			}

			copy._draft_unsynced = false;

			try {
				localStorage.setItem( key, JSON.stringify( copy ) );
			} catch ( e ) {
				// Left unsynced: a later hand-back is merged with it, never dropped.
			}
		},

		/**
		 * Drop local draft copies older than the draft retention.
		 *
		 * The server deletes drafts untouched for that long; a local copy of
		 * one (a hand-back, for instance) goes at the same age.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		sweepExpiredLocalDrafts: function() {
			var days   = parseInt( bbRlActivity.params.draft_retention_days, 10 ),
				cutoff = Math.floor( Date.now() / 1000 ) - ( days * 86400 ),
				keys   = [],
				i;

			if ( ! days || 1 > days ) {
				return;
			}

			try {
				for ( i = 0; i < localStorage.length; i++ ) {
					if ( /^draft_/.test( localStorage.key( i ) ) ) {
						keys.push( localStorage.key( i ) );
					}
				}

				_.each(
					keys,
					function ( key ) {
						var copy;

						// One corrupt copy must not stop the sweep for the rest;
						// the composer repairs its own key when it opens.
						try {
							copy = JSON.parse( localStorage.getItem( key ) || 'null' );
						} catch ( e ) {
							return;
						}

						if ( copy && copy._draft_local_at && parseInt( copy._draft_local_at, 10 ) < cutoff ) {
							localStorage.removeItem( key );
						}
					}
				);
			} catch ( e ) {
				// Storage unavailable or a corrupt copy: the composer repairs its own key.
			}
		},

		/**
		 * Hand-back keys this browser stored and has not reported to the server yet.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {Array}
		 */
		getEvictionAcks: function() {
			try {
				return _.compact( String( localStorage.getItem( bp.Nouveau.Activity.postForm.evictionAckStorageKey() ) || '' ).split( ',' ) );
			} catch ( e ) {
				return [];
			}
		},

		/**
		 * Record a stored hand-back so the next request acknowledges it.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key Evicted key.
		 *
		 * @return {void}
		 */
		addEvictionAck: function( key ) {
			try {
				localStorage.setItem( bp.Nouveau.Activity.postForm.evictionAckStorageKey(), _.uniq( this.getEvictionAcks().concat( [ String( key ) ] ) ).slice( -50 ).join( ',' ) );
			} catch ( e ) {
				// Without the acknowledgement the server simply sends it again.
			}
		},

		/**
		 * Forget acknowledgements a request delivered.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Array} sent Keys the request carried.
		 *
		 * @return {void}
		 */
		clearEvictionAcks: function( sent ) {
			try {
				var left = _.difference( this.getEvictionAcks(), sent || [] );

				if ( left.length ) {
					localStorage.setItem( bp.Nouveau.Activity.postForm.evictionAckStorageKey(), left.join( ',' ) );
				} else {
					localStorage.removeItem( bp.Nouveau.Activity.postForm.evictionAckStorageKey() );
				}
			} catch ( e ) {
				// Harmless: the server drops entries it already holds again.
			}
		},

		/**
		 * localStorage key of the hand-back keys this browser still has to
		 * acknowledge, per member: on a shared browser another member's
		 * pending acknowledgement must never be sent with this member's
		 * requests, or it ends this member's hold for the same key unseen.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {string}
		 */
		evictionAckStorageKey: function() {
			return 'bb_draft_evicted_ack_' + ( parseInt( bbRlActivity.params.user_id, 10 ) || 0 );
		},

		/**
		 * The member a local draft copy belongs to, or 0 when it carries no owner.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object}  copy     Local draft copy.
		 * @param {boolean} is_forum Whether it is a forum composer copy.
		 *
		 * @return {number}
		 */
		localCopyOwner: function( copy, is_forum ) {
			if ( ! copy || 'object' !== typeof copy ) {
				return 0;
			}

			if ( is_forum ) {
				return parseInt( copy.bb_draft_owner, 10 ) || 0;
			}

			return ( copy.data && ! _.isUndefined( copy.data.user_id ) ) ? ( parseInt( copy.data.user_id, 10 ) || 0 ) : 0;
		},

		/**
		 * JSON with object keys sorted, so equal drafts compare equal.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} value Draft data.
		 *
		 * @return {string}
		 */
		canonicalDraftJson: function( value ) {
			var self = this;

			if ( _.isArray( value ) ) {
				return '[' + _.map(
					value,
					function ( item ) {
						return self.canonicalDraftJson( item );
					}
				).join( ',' ) + ']';
			}

			if ( value && 'object' === typeof value ) {
				return '{' + _.map(
					_.keys( value ).sort(),
					function ( name ) {
						return JSON.stringify( name ) + ':' + self.canonicalDraftJson( value[ name ] );
					}
				).join( ',' ) + '}';
			}

			return JSON.stringify( _.isUndefined( value ) ? null : value );
		},

		/**
		 * What to keep when a draft is handed back for a key this browser may
		 * already hold: 'local', 'entry' or 'merge'.
		 *
		 * The hand-back is the server's only remaining copy, and the key is
		 * acknowledged once the result is stored, so neither the handed-back
		 * draft nor the member's local text may be lost:
		 * 1. no local copy, or one stamped with another member (a shared
		 *    browser): the entry;
		 * 2. the entry carries a revision and the local copy is that revision
		 *    or was built on it: the local copy, which is at least as new;
		 * 3. an ownerless local copy: the entry - text whose owner is unproven
		 *    is never merged into this member's draft;
		 * 4. the same content: the local copy;
		 * 5. the local copy is pending, or holds text the server has not
		 *    confirmed storing (`_draft_unsynced`, {@see draftUnsynced}): both,
		 *    merged ({@see mergeHandback}). No clocks are compared: the device's
		 *    edit time and the server's save time are on different clocks
		 *    (V-10);
		 * 6. otherwise the local copy is a stored version the entry replaced:
		 *    the entry.
		 * Stored drafts carry no base list, so an entry never proves the local
		 * copy is its ancestor beyond rule 6.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object|null} existing This browser's copy of the key.
		 * @param {Object}      entry    The handed-back draft.
		 * @param {number}      owner_id The current member.
		 * @param {boolean}     is_forum Whether the key is a forum composer key.
		 *
		 * @return {string} 'local', 'entry' or 'merge'.
		 */
		handbackDecision: function( existing, entry, owner_id, is_forum ) {
			var owner, entry_rev;

			if ( ! existing || 'object' !== typeof existing ) {
				return 'entry';
			}

			owner = this.localCopyOwner( existing, is_forum );

			if ( owner && owner !== owner_id ) {
				return 'entry';
			}

			entry_rev = entry._draft_rev ? String( entry._draft_rev ) : '';

			if ( entry_rev && ( String( existing._draft_rev || '' ) === entry_rev || -1 !== _.indexOf( this.draftBaseFrom( existing ), entry_rev ) ) ) {
				return 'local';
			}

			if ( ! owner ) {
				return 'entry';
			}

			if ( this.canonicalDraftJson( existing.data ) === this.canonicalDraftJson( entry.data ) ) {
				return 'local';
			}

			if ( true === existing.bb_draft_pending_sync || false !== existing._draft_unsynced ) {
				return 'merge';
			}

			return 'entry';
		},

		/**
		 * Whether draft HTML holds anything to keep (text or an image).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} html Draft HTML.
		 *
		 * @return {boolean}
		 */
		draftHtmlHasContent: function( html ) {
			return 'string' === typeof html && '' !== $.trim( html.replace( /<(?!img\b)[^>]*>/gi, '' ).replace( /&nbsp;| /g, ' ' ) );
		},

		/**
		 * Append the local text to the handed-back text, unless it adds nothing.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} base  Handed-back HTML.
		 * @param {*} extra Local HTML.
		 *
		 * @return {*} The merged HTML, or the handed-back value unchanged.
		 */
		appendDraftHtml: function( base, extra ) {
			var base_html = 'string' === typeof base ? base : '',
				base_blocks,
				extra_blocks,
				tail,
				start,
				run,
				shared    = 0;

			if ( ! this.draftHtmlHasContent( extra ) || extra === base_html || -1 !== base_html.indexOf( extra ) ) {
				return base;
			}

			if ( ! this.draftHtmlHasContent( base_html ) ) {
				return extra;
			}

			// The local text already holds the handed-back text (typed on after
			// it was restored): the local text alone, never both (V-05).
			if ( /^\s*</.test( base_html ) && />\s*$/.test( base_html ) && -1 !== extra.indexOf( base_html ) ) {
				return extra;
			}

			// The longest run of the local text's leading blocks that the
			// handed-back text already holds is not repeated: at its start (both
			// texts begin with the same restored draft) or further in (the
			// handed-back text is a merge that already holds an older copy of
			// this local text, NEW-HF-1). Nothing is added when the rest already
			// ends the handed-back text (an earlier merge of the same local text).
			base_blocks  = this.draftHtmlBlocks( base_html );
			extra_blocks = this.draftHtmlBlocks( extra );

			if ( base_blocks && extra_blocks ) {
				for ( start = 0; start < base_blocks.length; start++ ) {
					run = 0;

					while ( run < extra_blocks.length && start + run < base_blocks.length && base_blocks[ start + run ] === extra_blocks[ run ] ) {
						run++;
					}

					shared = Math.max( shared, run );
				}

				tail = extra_blocks.slice( shared );

				if ( ! tail.length || ( tail.length <= base_blocks.length && base_blocks.slice( -tail.length ).join( '' ) === tail.join( '' ) ) ) {
					return base;
				}

				if ( shared ) {
					extra = tail.join( '' );

					if ( ! this.draftHtmlHasContent( extra ) ) {
						return base;
					}
				}
			}

			return base_html + ( /<\/(?:p|div|ul|ol|li|blockquote|pre|h[1-6]|table)>\s*$/i.test( base_html ) ? '' : '<br>' ) + extra;
		},

		/**
		 * The top-level blocks of draft HTML, each serialised, or null when the
		 * browser cannot parse it.
		 *
		 * Parsed in an inert document (DOMParser), so nothing in the draft loads
		 * or runs.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} html Draft HTML.
		 *
		 * @return {Array|null}
		 */
		draftHtmlBlocks: function( html ) {
			var blocks = [],
				doc;

			if ( 'function' !== typeof window.DOMParser ) {
				return null;
			}

			try {
				doc = new window.DOMParser().parseFromString( '<!DOCTYPE html><body>' + html + '</body>', 'text/html' );
			} catch ( e ) {
				return null;
			}

			if ( ! doc || ! doc.body ) {
				return null;
			}

			_.each(
				_.toArray( doc.body.childNodes ),
				function ( node ) {
					var wrap = doc.createElement( 'div' );

					wrap.appendChild( node.cloneNode( true ) );

					if ( '' !== $.trim( wrap.innerHTML ) ) {
						blocks.push( wrap.innerHTML );
					}
				}
			);

			return blocks;
		},

		/**
		 * Whether a draft field is empty (unset, blank, or an empty list).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*} value Field value.
		 *
		 * @return {boolean}
		 */
		isBlankDraftValue: function( value ) {
			if ( _.isUndefined( value ) || null === value || false === value ) {
				return true;
			}

			if ( 'string' === typeof value ) {
				return -1 !== _.indexOf( [ '', '[]', '{}' ], $.trim( value ) );
			}

			return 'object' === typeof value && _.isEmpty( value );
		},

		/**
		 * Add the local copy's attachments to the handed-back ones, by ID.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {*}       base    Handed-back list.
		 * @param {*}       extra   Local list.
		 * @param {boolean} as_json Whether the lists are JSON strings (forum).
		 *
		 * @return {*} The merged list, or the handed-back value unchanged.
		 */
		unionDraftAttachments: function( base, extra, as_json ) {
			var parse = function ( value ) {
					if ( as_json ) {
						if ( ! value ) {
							return [];
						}

						try {
							value = JSON.parse( value );
						} catch ( e ) {
							return null;
						}
					}

					if ( _.isArray( value ) ) {
						return value.slice( 0 );
					}

					return value ? null : [];
				},
				list  = parse( base ),
				more  = parse( extra ),
				ids   = [],
				added = false;

			if ( null === list || null === more || ! more.length ) {
				return base;
			}

			_.each(
				list,
				function ( item ) {
					if ( item && item.id ) {
						ids.push( String( item.id ) );
					}
				}
			);

			_.each(
				more,
				function ( item ) {
					var id = ( item && item.id ) ? String( item.id ) : '';

					if ( id && -1 === _.indexOf( ids, id ) ) {
						list.push( item );
						ids.push( id );
						added = true;
					}
				}
			);

			if ( ! added ) {
				return base;
			}

			return as_json ? JSON.stringify( list ) : list;
		},

		/**
		 * The handed-back draft with the member's local text and attachments added.
		 *
		 * The entry keeps its revision; the local text is appended after its
		 * text and the attachment lists are joined by ID. The result is marked
		 * pending and based on the entry's revision (and the entry's own base,
		 * when the entry is a local copy): a save of it goes through while the
		 * entry is held ({@see bb_draft_save_waits_for_handback()}), and is
		 * refused over any other stored version. It also carries the held
		 * revision (`_draft_handback`) and the held draft's own data
		 * (`_draft_handback_data`), so a composer that never showed it does not
		 * write over it, and publishing other text keeps it
		 * ({@see guardHandbackCopy}, {@see heldCopyToKeep}).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object}  existing This browser's copy of the key.
		 * @param {Object}  entry    The handed-back draft.
		 * @param {number}  owner_id The current member.
		 * @param {boolean} is_forum Whether the key is a forum composer key.
		 *
		 * @return {Object}
		 */
		mergeHandback: function( existing, entry, owner_id, is_forum ) {
			var self   = this,
				merged = $.extend( true, {}, entry ),
				local  = ( existing.data && 'object' === typeof existing.data ) ? existing.data : {},
				data   = ( merged.data && 'object' === typeof merged.data ) ? merged.data : {},
				now    = Math.floor( Date.now() / 1000 ),
				entry_base = _.compact( _.uniq( ( entry._draft_rev ? [ String( entry._draft_rev ) ] : [] ).concat( _.isArray( entry._draft_base ) ? entry._draft_base : [] ) ) ).slice( -8 ),
				fields = is_forum ?
					{ html: [ 'bbp_topic_content', 'bbp_reply_content' ], fill: [ 'bbp_topic_title', 'bbp_topic_tags', 'bbp_media_gif' ], lists: [ 'bbp_media', 'bbp_document', 'bbp_video' ] } :
					{ html: [ 'content' ], fill: [ 'post_title', 'gif_data' ], lists: [ 'media', 'document', 'video' ] };

			_.each(
				fields.html,
				function ( field ) {
					var value = self.appendDraftHtml( data[ field ], local[ field ] );

					if ( ! _.isUndefined( value ) ) {
						data[ field ] = value;
					}
				}
			);

			_.each(
				fields.fill,
				function ( field ) {
					if ( self.isBlankDraftValue( data[ field ] ) && ! self.isBlankDraftValue( local[ field ] ) ) {
						data[ field ] = local[ field ];
					}
				}
			);

			_.each(
				fields.lists,
				function ( field ) {
					var value = self.unionDraftAttachments( data[ field ], local[ field ], is_forum );

					if ( ! _.isUndefined( value ) ) {
						data[ field ] = value;
					}
				}
			);

			if ( is_forum ) {
				merged.bb_draft_owner = owner_id;
			} else if ( owner_id ) {
				data.user_id = owner_id;
			}

			merged.data                  = data;
			merged.bb_draft_pending_sync = true;
			merged._draft_local_at       = now;
			merged._draft_unsynced       = true;
			merged._draft_base           = entry_base.length ? entry_base : [ 'none' ];
			merged._draft_handback_data  = entry._draft_handback_data || entry.data;
			delete merged.bb_draft_interim;

			if ( entry._draft_handback || entry._draft_rev ) {
				merged._draft_handback = String( entry._draft_handback || entry._draft_rev );
			}

			return merged;
		},

		/**
		 * Keep drafts the server evicted from the draft budget in localStorage.
		 *
		 * Activity keys are stored in this composer's own shape, forum inner
		 * keys ("meta_key:inner_key") in the forum composer's shape. A copy this
		 * browser already holds is kept, replaced or merged with the hand-back
		 * ({@see handbackDecision}). Each stored copy is marked pending, because
		 * the server no longer holds it, and a key is acknowledged only once its
		 * copy is stored. A key the member is typing over unloaded is skipped
		 * (window.bbDraftHandbackSkipKeys) and stays held on the server.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} drafts   Evicted entries keyed like `evicted_draft_keys`.
		 * @param {number} owner_id The current member, stamped on forum copies.
		 *
		 * @return {void}
		 */
		storeEvictedDrafts: function( drafts, owner_id ) {
			if ( ! drafts || 'object' !== typeof drafts ) {
				return;
			}

			_.each(
				drafts,
				function ( entry, key ) {
					var storage_key = String( key ).split( ':' ).pop(),
						copy;

					if ( ! entry || 'object' !== typeof entry || ! storage_key ) {
						return;
					}

					var is_forum = -1 !== String( key ).indexOf( ':' ),
						existing,
						decision;

					// The member is typing in this key's composer over a draft that
					// was not loaded: storing the hand-back there would be replaced
					// by their text. Leave it held on the server, unacknowledged; it
					// is merged with their text on the next visit.
					if ( window.bbDraftHandbackSkipKeys && window.bbDraftHandbackSkipKeys[ storage_key ] ) {
						return;
					}

					try {
						existing = JSON.parse( localStorage.getItem( storage_key ) || 'null' );
					} catch ( e ) {
						existing = null;
					}

					try {
						decision = bp.Nouveau.Activity.postForm.handbackDecision( existing, entry, owner_id, is_forum );

						// The local copy is kept, or merged with the hand-back, only
						// when it is this member's (handbackDecision). Either is
						// marked pending, or another tab's composer close wipes what
						// is now the only copy (V07). Otherwise the handed-back entry
						// wins, stamped with its owner, so the composer for that key
						// does not drop it as another member's copy (F-02).
						// A kept copy is the held revision or a later edit of it, so
						// the held revision joins its base: its save goes through.
						if ( 'local' === decision ) {
							existing.bb_draft_pending_sync = true;
							if ( entry._draft_rev ) {
								existing._draft_base = _.uniq( bp.Nouveau.Activity.postForm.draftBaseFrom( existing ).concat( [ String( entry._draft_rev ) ] ) ).slice( -8 );
							}
							localStorage.setItem( storage_key, JSON.stringify( existing ) );
						} else if ( 'merge' === decision ) {
							localStorage.setItem( storage_key, JSON.stringify( bp.Nouveau.Activity.postForm.mergeHandback( existing, entry, owner_id, is_forum ) ) );
						} else {
							copy = _.extend( {}, entry, { bb_draft_pending_sync: true, _draft_local_at: Math.floor( Date.now() / 1000 ) } );
							if ( entry._draft_rev ) {
								copy._draft_handback = String( entry._draft_rev );
							}
							if ( is_forum ) {
								copy.bb_draft_owner = owner_id;
							} else if ( owner_id && copy.data && 'object' === typeof copy.data && _.isUndefined( copy.data.user_id ) ) {
								copy.data = _.extend( {}, copy.data, { user_id: owner_id } );
							}

							localStorage.setItem( storage_key, JSON.stringify( copy ) );
						}
					} catch ( e ) {
						// Over quota: not acknowledged, so the server keeps holding
						// it and hands it back again on the next request. Its
						// composer says the text was not saved (V-11).
						bp.draft_handback_unstored                = bp.draft_handback_unstored || {};
						bp.draft_handback_unstored[ storage_key ] = true;

						return;
					}

					if ( bp.draft_handback_unstored ) {
						delete bp.draft_handback_unstored[ storage_key ];
					}

					// Acknowledge only a copy this browser actually stored.
					bp.Nouveau.Activity.postForm.addEvictionAck( key );
				}
			);
		},

		/**
		 * Tell the member the server evicted older drafts from the draft budget.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} response The autosave AJAX response carrying any evicted draft keys.
		 *
		 * @return {void}
		 */
		handleEvictedDrafts: function ( response ) {
			var keys = ( response && response.evicted_draft_keys ) ? response.evicted_draft_keys : [];

			// Store every hand-back, including ones re-sent because an earlier
			// response was lost; announce only this request's evictions.
			if ( response && response.evicted_drafts ) {
				bp.Nouveau.Activity.postForm.storeEvictedDrafts( response.evicted_drafts, parseInt( bbRlActivity.params.user_id, 10 ) );
			}

			if ( ! keys || ! keys.length ) {
				return;
			}

			// The server evicted older drafts to keep this member under the
			// draft budget and handed their entries back. Keep each one in
			// localStorage, marked pending: it is now the only copy, and the
			// composer for that key restores it and saves it again. A copy this
			// browser already holds is kept, replaced or merged with the
			// hand-back (handbackDecision), so neither text is lost.

			this.showDraftFeedback( bbRlActivity.params.draft_evicted_message );
		},

		/**
		 * Put a draft notice at the top of the composer BODY, below the header.
		 *
		 * Not `$form.prepend()`, which placed the notice above the modal title and
		 * outside the modal's rounded top edge. Core solves the same problem by
		 * absolutely positioning `#message-feedabck` at the header's height;
		 * inserting after the header in normal flow reaches the same spot without
		 * pinning to a hard-coded 58px.
		 *
		 * The header's depth differs by composer, so both levels are searched. In
		 * the activity composers it is a direct child of the form; in every forum
		 * composer it is a grandchild wrapped in `fieldset.bbp-form` - a `legend`
		 * on the default pack, `.bb-rl-forum-modal-header` on ReadyLaunch. An
		 * earlier revision of this docblock claimed forum composers had no header
		 * at all; they do, and `.children()` alone could never see it.
		 *
		 * The fallback still matters: a composer rendered without a header, or one
		 * a theme has restructured, prepends as before.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {jQuery} $form The composer form.
		 * @param {jQuery} $node The notice node to insert.
		 *
		 * @return {void}
		 */
		insertDraftNotice: function ( $form, $node ) {
			var headerSelector = '#activity-header, #bb-rl-activity-header, .bb-model-header, .bb-rl-bb-model-header',
				forumSelector  = 'fieldset.bbp-form > legend, fieldset.bbp-form > .bb-rl-forum-modal-header, fieldset.bbp-form > .bbp_topic_title_wrapper',
				$header        = $form.children( headerSelector ).first();

			if ( ! $header.length ) {
				$header = $form.find( forumSelector ).first();
			}

			if ( $header.length ) {
				$node.insertAfter( $header );
			} else {
				$form.prepend( $node );
			}
		},

		/**
		 * The refusal notice that must stay on screen while saving is stopped.
		 *
		 * bp.draft_conflict / bp.draft_save_blocked stop saving for the whole page
		 * view, but the notice that says so is torn down with the composer. Every
		 * open re-shows it from here, so the member is never left typing into a
		 * composer that silently saves nothing.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {string} The message, or '' when saving is not stopped.
		 */
		draftBlockMessage: function() {
			// The hand-back could not be stored in this browser (V-11).
			if ( bp.draft_conflict && bp.draft_conflict_unstored ) {
				return bbRlActivity.params.draft_save_failed_message || '';
			}

			if ( bp.draft_conflict ) {
				return bbRlActivity.params.draft_conflict_message || '';
			}

			if ( bp.draft_save_blocked ) {
				return bbRlActivity.params.draft_not_restored_message || '';
			}

			return '';
		},

		/**
		 * Show a short-lived draft notice without losing a refusal notice.
		 *
		 * The composer has one feedback node, so a refused image paste used to
		 * replace a standing refusal ("A different version of this draft is
		 * already saved...") for good, and the member was left believing their
		 * text was being kept. Once the transient notice has had time to be
		 * read, put the refusal back, or take the notice down.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} message The transient message to display.
		 *
		 * @return {void}
		 */
		showTransientDraftFeedback: function ( message ) {
			var self = this;

			this.showDraftFeedback( message );

			if ( ! message ) {
				return;
			}

			bp.draft_feedback_transient = true;
			bp.draft_feedback_timer     = setTimeout(
				function () {
					// showDraftFeedback() resets both, so a notice shown since
					// then has already cancelled this timer.
					self.showDraftFeedback( self.draftBlockMessage() );
				},
				5000
			);
		},

		/**
		 * Toggle the draft-retention notice on the composer.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {boolean} show Whether to show (true) or hide (false) the notice.
		 *
		 * @return {void}
		 */
		showDraftRetentionNotice: function ( show ) {
			var $form   = $( '#bb-rl-whats-new-form' ),
				message = bbRlActivity.params.draft_retention_message,
				$note;

			if ( ! $form.length ) {
				return;
			}

			$note = $form.find( '.bb-draft-retention-note' );

			// Saving is stopped: the refusal notice is the one notice, never
			// "Drafts are kept for N days." over text that is not being kept.
			if ( show && this.draftBlockMessage() ) {
				$note.remove();
				this.showDraftFeedback( this.draftBlockMessage() );
				return;
			}

			// Expiry disabled (empty message) or no draft on screen - say nothing.
			if ( ! show || ! message ) {
				$note.remove();
				return;
			}

			if ( $note.length ) {
				$note.find( 'p' ).text( message );

				return;
			}

			// Text set before insertion.
			$note = $( '<div class="bb-draft-retention-note bp-messages bp-feedback info"></div>' )
				.append( $( '<span class="bp-icon" aria-hidden="true"></span>' ) )
				.append( $( '<p></p>' ).text( message ) );

			// One draft notice at a time: a notice about this draft's saving
			// takes precedence over the retention note.
			if ( $form.find( '.bb-draft-save-feedback' ).length ) {
				return;
			}

			this.insertDraftNotice( $form, $note );
		},

		// Ported from the nouveau pack so the RL lazy fetch caches a trimmed copy
		// instead of throwing QuotaExceededError on a large video draft (and then
		// re-fetching over AJAX on every later page load). Sheds the base64 video
		// poster (js_preview) when the payload is too big for localStorage, and
		// its try/catch keeps a storage failure from aborting the caller.
		/**
		 * Store the draft in localStorage, shedding oversized base64 media and swallowing quota errors.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draft_activity The draft object to persist.
		 *
		 * @return {void}
		 */
		checkAndStoreDraftToLocalStorage: function ( draft_activity ) {
			// No key yet (the composer's default `data_key: false`): storing would
			// write a stray localStorage entry literally named "false".
			if ( ! draft_activity || ! draft_activity.data_key ) {
				return;
			}

			// After a conflict the local copy is the newer STORED draft; the
			// composer's text must not replace it (bb_draft_base).
			if ( bp.draft_conflict && draft_activity && draft_activity.data_key === bp.draft_activity.data_key ) {
				return;
			}

			// Never write over a held draft this composer did not show (V-09).
			if ( draft_activity.data_key === bp.draft_activity.data_key && bp.Nouveau.Activity.postForm.guardHandbackCopy( draft_activity ) ) {
				return;
			}

			// Another tab stored a newer copy of this key and nothing was typed
			// here since (watchOtherTabDrafts()): writing now would replace it
			// with this tab's older text. Typing here makes this tab's copy the
			// newest again.
			if ( bp.draft_local_yielded && draft_activity.data_key === bp.draft_activity.data_key ) {
				if ( bp.Nouveau.Activity.postForm.canonicalDraftJson( draft_activity.data || false ) === bp.draft_local_written ) {
					return;
				}

				bp.draft_local_yielded = false;
			}

			if ( draft_activity && draft_activity.data_key === bp.draft_activity.data_key ) {
				draft_activity = _.extend(
					{},
					draft_activity,
					{
						_draft_base: bp.draft_base,
						_draft_local_at: Math.floor( Date.now() / 1000 ),
						_draft_unsynced: bp.Nouveau.Activity.postForm.draftUnsynced( draft_activity )
					}
				);
			}

			try {
				// Strip inline base64 data: URLs before storing. The paste guard
				// converts pasted images to uploads, but a drag-and-drop drops a raw
				// base64 <img> straight into the editor, outside that guard - a single
				// dropped photo can be several MB and blow the per-origin localStorage
				// quota, whose failure the catch below silently swallows, disabling
				// local persistence for every draft on the origin. The server strips
				// these on save too, so neither store persists the blob (M19).
				if ( draft_activity && draft_activity.data && 'string' === typeof draft_activity.data.content && /data:[^"']*base64/i.test( draft_activity.data.content ) ) {
					draft_activity = JSON.parse( JSON.stringify( draft_activity ) );
					draft_activity.data.content = draft_activity.data.content.replace(
						/(\s(?:src|href)\s*=\s*)(["'])data:[^"']*base64[^"']*\2/gi,
						'$1$2$2'
					);
				}

				if ( bp.draft_pending_sync && draft_activity && draft_activity.data_key === bp.draft_activity.data_key ) {
					draft_activity = _.extend( {}, draft_activity, { bb_draft_pending_sync: true } );
				}
				var json_data    = JSON.stringify( draft_activity );
				var encoder      = new TextEncoder();
				var data_size_mb = encoder.encode( json_data ).length / ( 1024 * 1024 );
				data_size_mb     = data_size_mb.toFixed( 2 );

				if ( data_size_mb > 4 && draft_activity.data && draft_activity.data.video && draft_activity.data.video.length ) {

					var storage_copy = JSON.parse( json_data );
					if ( storage_copy.data && storage_copy.data.video ) {
						for ( var i = 0; i < storage_copy.data.video.length; i++ ) {
							if ( storage_copy.data.video[i].js_preview ) {
								// Remove one js_preview.
								storage_copy.data.video[i].js_preview = null;

								// Recalculate size.
								json_data    = JSON.stringify( storage_copy );
								data_size_mb = encoder.encode( json_data ).length / ( 1024 * 1024 );
								data_size_mb = data_size_mb.toFixed( 2 );

								// Stop removing if size is acceptable.
								if ( data_size_mb <= 4 ) {
									break;
								}
							}
						}
					}

					localStorage.setItem( draft_activity.data_key, json_data );
				} else {
					localStorage.setItem( draft_activity.data_key, json_data );
				}

				if ( bp.draft_local_refused === draft_activity.data_key ) {
					bp.draft_local_refused = '';
				}
			} catch ( e ) {
				// Deliberately swallowed, and not logged. localStorage is the
				// convenience copy only - the draft is still autosaved to the
				// server on its own tick - so a quota rejection or a private
				// window costs this session its local copy and nothing else.
				// Production code here must not write to the console.

				// The browser refused the write (storage full or blocked). The copy
				// already stored is older than the composer, and a reload would
				// restore it, so it goes as soon as the server has its text.
				bp.Nouveau.Activity.postForm.dropStaleLocalDraft( draft_activity && draft_activity.data_key );
			}
		},

		/**
		 * Display a transient feedback message on the draft composer.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} message The feedback message to display.
		 *
		 * @return {void}
		 */
		showDraftFeedback: function ( message ) {
			var $form = $( '#bb-rl-whats-new-form' );

			if ( ! $form.length ) {
				return;
			}

			var $notice = $form.find( '.bb-draft-save-feedback' );

			// Whatever is shown now replaces a pending transient notice.
			clearTimeout( bp.draft_feedback_timer );
			bp.draft_feedback_timer     = null;
			bp.draft_feedback_transient = false;

			if ( ! message ) {
				$notice.remove();
				this.lastSpokenDraftFeedback = '';
				return;
			}

			// One draft notice at a time: "Drafts are kept for N days." does not
			// belong next to a notice about this draft's saving.
			$form.find( '.bb-draft-retention-note' ).remove();

			// The visible notice is CSS-gated to the OPEN composer, so one raised
			// while the composer is shut renders display:none - and a role="alert"
			// that is hidden at insertion is never announced, nor is it announced
			// by being revealed later. M2 and M3 are raised by the page-load draft
			// fetch, with the composer still closed, so without this a screen-reader
			// user is never told the draft failed to load.
			//
			// Only while the composer is SHUT: when it is open the visible alert
			// announces on its own and speaking as well would say it twice.
			// Deduped because the fetch retries on later autosave ticks, and
			// feature-guarded because wp-a11y can be dequeued by a site.
			if ( ! $form.hasClass( 'bb-rl-focus-in' ) ) {
				if (
					message !== this.lastSpokenDraftFeedback &&
					window.wp && wp.a11y && _.isFunction( wp.a11y.speak )
				) {
					wp.a11y.speak( message, 'assertive' );
				}

				this.lastSpokenDraftFeedback = message;
			}

			if ( $notice.length ) {
				$notice.find( 'p' ).text( message );

				return;
			}

			// Built with its text already in place: an empty role="alert" node
			// inserted first and filled afterwards is not announced by several
			// screen readers, and this is the only signal a member gets that a
			// save was refused.
			this.insertDraftNotice(
				$form,
				$( '<div class="bb-draft-save-feedback bp-messages bp-feedback error" role="alert"></div>' )
					.append( $( '<span class="bp-icon" aria-hidden="true"></span>' ) )
					.append( $( '<p></p>' ).text( message ) )
			);
		},

		/**
		 * Tear down both draft notices.
		 *
		 * Called from the one statement that actually hides the composer, so the
		 * notices disappear in the SAME frame as the modal. Clearing them from
		 * the close handlers instead left a ~190ms window in which the member
		 * watched the notice vanish and only then the modal close - two steps
		 * where there is one action.
		 *
		 * Closing is not discarding, so this must never be routed through
		 * resetDraftActivity(): the stored draft has to survive. The notices
		 * belong to the OPEN composer; the draft does not.
		 *
		 * Both calls are no-ops when the nodes are absent.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		clearDraftNotices: function() {
			this.showDraftRetentionNotice( false );
			this.showDraftFeedback( '' );
		},

		// Splice a video's base64 js_preview poster back in by matching video IDs
		// against a pre-overwrite backup. The server needs that frame to build the
		// video's real thumbnail on publish (bp_video_base64_to_jpeg); a shed copy
		// that later becomes the working draft would otherwise publish with no
		// thumbnail. Ported from the Nouveau pack, which had it and RL did not
		// (M20). "A missing poster beats a lost draft."
		restoreVideoJsPreview: function ( draft_data, backup_data ) {
			if ( draft_data && draft_data.video && draft_data.video.length &&
				backup_data && backup_data.video && backup_data.video.length ) {
				for ( var i = 0; i < draft_data.video.length; i++ ) {
					for ( var j = 0; j < backup_data.video.length; j++ ) {
						if ( draft_data.video[i].id && backup_data.video[j].id &&
							draft_data.video[i].id === backup_data.video[j].id ) {
							if ( backup_data.video[j].js_preview ) {
								draft_data.video[i].js_preview = backup_data.video[j].js_preview;
							}
							break;
						}
					}
				}
				$( 'form.draft-video-uploading.media-uploading' ).removeClass( 'draft-video-uploading media-uploading' );
			}

			return draft_data;
		},

		collectDraftActivity: function () {
			// The composer is borrowed (suspendDraft()): leave the member's draft alone.
			if ( bp.draft_suspended ) {
				return;
			}

			// The composer was emptied when a borrow ended and the member's draft is
			// not back in it yet, so its content says nothing about that draft.
			if ( bp.draft_awaiting_open ) {
				return;
			}

			// The stored draft is not on screen yet (checkLocalDraftAttachments()),
			// so the composer's content says nothing about it.
			if ( 'pending' === bp.draft_attachment_check ) {
				return;
			}

			var self = this,
				meta = {};

			if ( _.isUndefined( this.postForm ) || this.postForm.$el.hasClass( 'bb-rl-activity-edit' ) ) {
				return;
			}

			// Set the content and meta.
			_.each(
				self.postForm.$el.serializeArray(),
				function ( pair ) {
					pair.name = pair.name.replace( '[]', '' );
					if ( pair.name.startsWith( 'bb-poll-question-option[' ) ) {
						pair.name = pair.name.replace( /\[\d+\]/, '' );
					}
					if ( - 1 === _.indexOf( ['aw-whats-new-submit', 'whats-new-post-in', 'bb-schedule-activity-date-field', 'bb-schedule-activity-meridian', 'bb-schedule-activity-time-field', 'bb-poll-question-field', 'bb-poll-duration', 'bb-poll-question-option', 'bb-poll-allow-multiple-answer', 'bb-poll-allow-new-option', 'bb-rl-whats-new-title'], pair.name ) ) {
						if ( _.isUndefined( meta[ pair.name ] ) ) {
							meta[ pair.name ] = pair.value;
						} else {
							if ( ! _.isArray( meta[ pair.name ] ) ) {
								meta[ pair.name ] = [meta[ pair.name ]];
							}

							meta[ pair.name ].push( pair.value );
						}
					}
				}
			);

			// The privacy screen is open, so the checked option is not confirmed yet.
			if ( self.postForm.$el.hasClass( 'bb-rl-focus-in--privacy' ) ) {
				delete meta.privacy;
			}

			// Add valid line breaks.
			// Convert emoji images to their unicode character before storing, the
			// same way the publish path does. The stored draft otherwise keeps the
			// raw <img class="emojioneemoji">, and bp_activity_filter_kses() strips
			// data-emoji-char on save - so after a restore the publish path finds no
			// character to substitute and jQuery drops the image, losing the emoji
			// from the published post.
			//
			// Done on a CLONE: this runs from a 20s autosave while the member is
			// still typing, and rewriting the live editor would move their caret.
			var $draftContent = self.postForm.$el.find( '#bb-rl-whats-new' ).clone();

			$draftContent.find( 'img.emoji' ).each(
				function ( index, Obj ) {
					$( Obj ).addClass( 'emojioneemoji' ).attr( 'data-emoji-char', $( Obj ).attr( 'alt' ) ).removeClass( 'emoji' );
				}
			);

			$draftContent.find( 'img.emojioneemoji' ).replaceWith(
				function () {
					// alt survives kses, so it is the reliable fallback for an image
					// restored from a previously stored draft.
					return this.dataset.emojiChar || $( this ).attr( 'alt' ) || '';
				}
			);

			var content = $.trim( $draftContent[ 0 ].innerHTML.replace( /<div>/gi, '\n' ).replace( /<\/div>/gi, '' ) );
			content     = content.replace( /&nbsp;/g, ' ' );

			self.postForm.model.set( 'content', content, {silent: true} );

			var activityPostTitle = self.postForm.$el.find( '#bb-rl-whats-new-title' ).val() || '';
			self.postForm.model.set( 'post_title', activityPostTitle, {silent: true} );

			// Silently add meta.
			self.postForm.model.set( meta, {silent: true} );

			// Process attachments (media, document, video).
			var isUndefinedOrEmpty = function ( value ) {
				return _.isUndefined( value ) || ! value.length;
			};
			var processAttachments = function ( type ) {
				var attachments = self.postForm.model.get( type );
				if ( ! isUndefinedOrEmpty( attachments ) ) {
					_.each(
						attachments,
						function ( attachment ) {
							if ( 'group' === self.postForm.model.get( 'object' ) ) {
								attachment.group_id = self.postForm.model.get( 'item_id' );
							} else {
								delete attachment.group_id;
							}
						}
					);
					self.postForm.model.set( type, attachments );
				}
			};
			['media', 'document', 'video'].forEach(
				function ( type ) {
					processAttachments( type );
				}
			);

			$( 'body' ).trigger( 'bb_activity_event',
				{
					type          : 'bb_activity_draft_collect_activity',
					model         : this.model,
					activity_data : self.postForm.model.attributes,
					meta          : meta
				}
			);

			var noFeatureImages = (
				'undefined' === typeof BBActivityPostFeatureImage ||
				'function' !== typeof BBActivityPostFeatureImage.hasFeatureImages ||
				! BBActivityPostFeatureImage.hasFeatureImages()
			);

			var filteredContent = $( $.parseHTML( content ) ).text().trim();
			if ( content.includes( 'data-emoji-char' ) && '' === filteredContent ) {
				filteredContent = content;
			}

			// validation for content editor.
			if ( '' === filteredContent &&
				_.every( [self.postForm.model.get( 'media' ), self.postForm.model.get( 'document' ), self.postForm.model.get( 'video' ), self.postForm.model.get( 'gif_data' ), noFeatureImages ], isUndefinedOrEmpty ) &&
				(
					(
						! _.isUndefined( self.postForm.model.get( 'poll' ) ) &&
						! $.isEmptyObject( self.postForm.model.get( 'poll' ) ) &&
						! Object.keys( self.postForm.model.get( 'poll' ) ).length
					) ||
					_.isUndefined( self.postForm.model.get( 'poll' ) )
				) &&
				(
					(
						! _.isUndefined( self.postForm.model.get( 'topics' ) ) &&
						! $.isEmptyObject( self.postForm.model.get( 'topics' ) ) &&
						! Object.keys( self.postForm.model.get( 'topics' ) ).length &&
						! self.postForm.model.get( 'topics' ).topic_id
					) ||
					(
						_.isUndefined( self.postForm.model.get( 'topics' ) ) ||
						1 > parseInt( self.postForm.model.get( 'topics' ).topic_id )
					)
				)
			) {
				if ( bp.draft_content_changed && ( bp.draft_fetch_failed || bp.draft_save_blocked || bp.draft_conflict ) ) {
					// The composer is not based on the stored draft (it failed to
					// load, was not loaded, or is older than a stored version).
					// Emptying it is not a discard of that draft - only the
					// Discard button is - so touch neither copy (V08).
					bp.draft_activity.data = false;
				} else if ( bp.draft_content_changed ) {
					localStorage.removeItem( bp.draft_activity.data_key );
					bp.Nouveau.Activity.postForm.resetDraftActivity( true );
				} else {
					bp.draft_activity.data = false;

					// The composer is just closed, not emptied by the member. A
					// pending copy is the ONLY copy of this draft, so keep it -
					// whether this tab or another one marked it pending (V07).
					// A composer never opened in this page view was never shown
					// the draft, so its empty form says nothing about it; keep
					// the copy, or every later page load fetches it again (F-12).
					if ( bp.draft_composer_opened && ! bp.draft_pending_sync && ! bp.Nouveau.Activity.postForm.isLocalDraftPending( bp.draft_activity.data_key ) ) {
						localStorage.removeItem( bp.draft_activity.data_key );
					}
				}

				return false;
			}

			var data = {};

			// Remove all unused model attribute.
			data = _.omit(
				_.extend( data, self.postForm.model.attributes ),
				[
					'link_images',
					'link_image_index',
					'link_success',
					'link_error',
					'link_error_msg',
					'link_scrapping',
					'link_loading',
					'posting',
				]
			);

			if ( 0 < bp.draft_activity.data.item_id && 'group' === data.privacy && ( 0 === parseInt( data.item_id ) || parseInt( bp.draft_activity.data.item_id ) === parseInt( data.item_id ) ) ) {
				var itemID = bp.draft_activity.data.item_id;
				_.assign(
					data,
					{
						item_id        : parseInt( itemID ),
						item_name      : bp.draft_activity.data.item_name,
						group_image    : bp.draft_activity.data.group_image,
						'group-privacy': 'bb-rl-item-opt-' + itemID
					}
				);
				self.postForm.model.set( data );
			}

			data = self.resetUnconfirmedGroupDraft( data );

			// Form link preview data to pass in request if available.
			if ( self.postForm.model.get( 'link_success' ) ) {
				var images = self.postForm.model.get( 'link_images' ),
					index  = self.postForm.model.get( 'link_image_index' );
				if ( images && images.length ) {
					data = _.extend(
						data,
						{
							'link_image': images[ index ],
						}
					);
				}

			} else {
				data = _.omit(
					data,
					[
						'link_title',
						'link_description',
						'link_url',
					]
				);
			}

			// Set Draft activity data.
			self.checkedActivityDataChanged( bp.old_draft_data, data );

			// Back up the current data before overwriting, then splice the video
			// posters back in by ID (M20) - parity with the Nouveau pack.
			var bak_draft_activity_data = bp.draft_activity.data;
			bp.draft_activity.data = data;
			bp.draft_activity.data = self.restoreVideoJsPreview( bp.draft_activity.data, bak_draft_activity_data );
			// Route through the shedding helper, not a raw setItem: a video-heavy
			// draft can exceed the localStorage quota, and an uncaught QuotaExceededError
			// here aborts the composer-close/modal handlers BEFORE postDraftActivity()
			// runs - dropping both the local AND the server save at the moment the
			// member expects it kept.
			self.checkAndStoreDraftToLocalStorage( bp.draft_activity );
		},

		checkedActivityDataChanged: function ( old_data, new_data ) {
			var self = this;

			if ( bp.draft_content_changed ) {
				return;
			}

			var draft_data_keys = [
				'object',
				'user_id',
				'content',
				// The title is the member's text too. Missing here, a title-only
				// edit of a restored draft was saved only while another field
				// (an equal topic object) wrongly counted as changed (NEW-HF-5).
				'post_title',
				'item_id',
				'item_name',
				'group_image',
				'media',
				'document',
				'video',
				'gif_data',
				'privacy',
				'privacy_modal',
				'link_embed',
				'link_description',
				'link_image',
				'link_title',
				'link_url',
				'activity_action_type',
				'activity_schedule_date_raw',
				'activity_schedule_date',
				'activity_schedule_time',
				'activity_schedule_meridiem',
				'schedule_allowed',
				'poll',
				'poll_id',
				'polls_allowed',
				'topics',
			];

			// Trigger custom event for draft activity loaded.
			$( 'body' ).trigger( 'bb_activity_event',
				{
					type            : 'bb_activity_draft_data_keys',
					model           : this.model,
					draft_data_keys : draft_data_keys
				}
			);

			_.each(
				draft_data_keys,
				function ( pair ) {
					var old_value, new_value;

					// Fields the composer derives from the group it is in, not
					// from the member, carry no member content
					// (isDerivedDraftField()). Restoring a group draft sets them
					// on the composer although the stored draft may lack them,
					// so comparing them marked a composer the member only
					// opened as typed (NEW-HF-5).
					if ( bp.draft_content_changed || self.isDerivedDraftField( pair ) ) {
						return;
					}

					old_value = self.draftFieldCompareValue( pair, old_data[ pair ] );
					new_value = self.draftFieldCompareValue( pair, new_data[ pair ] );

					// Missing and empty are the same draft field. The server
					// stores the draft form-encoded, so its copy has no empty
					// lists or objects (media: [], topics: {}, poll: {}) and
					// carries null as ''. Counting that as a change marked a
					// composer the member only opened as typed, so the
					// hand-back guard showed the conflict notice
					// (guardHandbackCopy()). A field cleared from a value to
					// empty is not blank on both sides and still counts below.
					if ( self.isBlankDraftValue( old_value ) && self.isBlankDraftValue( new_value ) ) {
						return;
					}

					if ( _.isUndefined( old_value ) !== _.isUndefined( new_value ) ) {
						bp.draft_content_changed = true;
					} else if (
						-1 === _.indexOf( [ 'media', 'document', 'video', 'gif_data' ], pair ) &&
						! self.sameStoredDraftValue( old_value, new_value )
					) {
						// Compared as stored, not with !==: two equal objects
						// (a restored topic or poll) are never identical, and
						// the server's copy carries numbers as strings. The
						// attachment lists and the GIF are tracked by their own
						// add/remove handlers, as before.
						bp.draft_content_changed = true;
					}
				}
			);
		},

		storeDraftActivity: function () {
			// The composer is borrowed (suspendDraft()): leave the member's draft alone.
			if ( bp.draft_suspended ) {
				return;
			}

			var self = this;

			if ( ! $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) || self.postForm.$el.hasClass( 'bb-rl-activity-edit' ) ) {
				return;
			}

			bp.Nouveau.Activity.postForm.collectDraftActivity();
		},

		postDraftActivity: function ( is_force_saved, is_reload_window ) {
			// The composer is borrowed (suspendDraft()): leave the member's draft alone.
			if ( bp.draft_suspended ) {
				return;
			}

			// Nothing here is based on the stored draft while its files are still
			// being checked (checkLocalDraftAttachments()).
			if ( 'pending' === bp.draft_attachment_check && ( _.isUndefined( bp.draft_activity ) || 'delete' !== bp.draft_activity.post_action ) ) {
				return;
			}


			if ( _.isUndefined( this.postForm ) || this.postForm.$el.hasClass( 'bb-rl-activity-edit' ) ) {
				return;
			}

			// The lazy fetch could not read the stored draft, so whatever is in
			// this composer is not based on it. Writing would replace a draft the
			// member was never shown, which is the loss this refusal exists to
			// prevent. A DISCARD is still allowed: refusing a deliberate delete
			// would trap the member with a draft they cannot clear.
			if (
				bp.draft_fetch_failed &&
				( _.isUndefined( bp.draft_activity ) || 'delete' !== bp.draft_activity.post_action )
			) {
				// The earlier read failed, so this composer is not based on the
				// stored draft and overwriting it would lose the draft the member was
				// never shown. But the network may have recovered since page load, so
				// re-attempt the read now (this runs on the periodic autosave tick)
				// instead of refusing for the whole page view - a success clears
				// draft_fetch_failed in fetchServerDraftActivity()'s done handler and
				// the next tick saves normally (M12).
				// Ceiling on the per-tick re-attempt so a DURABLE failure (an
				// expired nonce that never recovers on a long-open tab, a 403, a
				// dead endpoint) does not fire a request every autosave tick
				// forever. Without it the inner budget below is reset on each
				// tick and can never be exhausted, so the composer retries for as
				// long as the tab stays open. A success clears the flag and
				// resets this counter in fetchServerDraftActivity()'s done
				// handler, so a later fresh failure gets its own budget.
				//
				// The budget, stated exactly because it is NOT the same as the
				// forum packs': this allows up to 5 re-attempt ticks, and each one
				// resets draft_fetch_attempts, so fetchServerDraftActivity() may
				// still make its own second try within that tick - up to 2
				// requests per permitted tick, 10 across the five. The forum
				// twin's retryDraftFetch() issues exactly ONE request per
				// permitted attempt. The inner reset is kept deliberately, so a
				// re-attempt gets a real chance rather than a single shot against
				// a blip; the point of this gate is that the total is BOUNDED, not
				// that it matches the twin (M16).
				if (
					! bp.draft_fetch_in_progress &&
					! _.isUndefined( bp.draft_activity ) &&
					bp.draft_activity.data_key &&
					( bp.draft_tick_retry_attempts || 0 ) < 5
				) {
					bp.draft_tick_retry_attempts = ( bp.draft_tick_retry_attempts || 0 ) + 1;
					bp.draft_fetch_attempts      = 0;
					this.fetchServerDraftActivity();
				}

				if ( BP_Nouveau.activity.params.draft_fetch_failed_message ) {
					this.showDraftFeedback( BP_Nouveau.activity.params.draft_fetch_failed_message );
				}

				return;
			}

			if ( ! is_force_saved && ( _.isUndefined( bp.draft_activity ) || ( ! _.isUndefined( bp.draft_activity ) && ( ! bp.draft_activity.data || '' === bp.draft_activity.data ) ) ) ) {
				return;
			}

			// Checked the content changed or not.
			if ( ! is_force_saved && ! bp.draft_content_changed ) {
				return;
			}

			// A delete never needs the draft data - the server disposes from its
			// stored copy, and the slim payload fits the sendBeacon quota.
			// A conflict or a "not loaded" outcome stops saving this key for the
			// page view, and nothing is sent while the stored draft is still
			// being read - the composer is not based on it yet (V02). Nor while the
			// composer is being published: a save landing after the publish would
			// store the posted text again as a draft.
			if ( bp.draft_conflict || bp.draft_save_blocked || ( ( bp.draft_fetch_in_progress || bp.draft_publishing ) && 'delete' !== bp.draft_activity.post_action ) ) {
				return;
			}

			// Each save carries a new revision id and the revisions it was built
			// on; the server refuses to replace any other stored version.
			var draft_rev  = this.newDraftRev(),
				draft_base = bp.draft_base.slice( 0 ),
				draft_acks = this.getEvictionAcks();

			// A save of this key still in flight is cancelled below, but PHP
			// finishes a request it already received, so it may be stored. Keep
			// its revision an acceptable stored version, or this save is refused
			// as a conflict with the member's own earlier save (D-01).
			if ( bp.draft_inflight && bp.draft_inflight.key === bp.draft_activity.data_key ) {
				draft_base    = _.uniq( draft_base.concat( [ bp.draft_inflight.rev ] ) ).slice( -8 );
				bp.draft_base = draft_base.slice( 0 );
			}

			if ( 'delete' !== bp.draft_activity.post_action ) {
				bp.draft_activity._draft_rev = draft_rev;

				// The member wrote this after any discard of the key in this page
				// view (a discard empties the composer), so the deleted marker no
				// longer guards anything: the local copy now holds this text, or
				// a merge of it with a held draft. Left set, the next load skips
				// that copy, shows the server's draft, and stores it over the copy
				// (NEW-HF-4). A reload racing the discard itself still sees the
				// marker, because it is cleared only once new text is sent.
				if ( null !== bp.Nouveau.Activity.postForm.deletedDraftRevs( bp.draft_activity.data_key ) ) {
					$.removeCookie( bp.draft_activity.data_key );
					bp.draft_deleted_revs = false;
				}
			}

			var draft_payload = bp.draft_activity;

			if ( 'delete' === bp.draft_activity.post_action ) {
				draft_payload = _.omit( bp.draft_activity, 'data' );
			} else if ( bp.draft_activity.data && bp.draft_activity.data.video && bp.draft_activity.data.video.length ) {
				// js_preview is a canvas.toDataURL() frame grab, tens to hundreds
				// of KB of base64 per video. It is NOT a throwaway: on publish the
				// server feeds it to bp_video_base64_to_jpeg() to build the video's
				// real thumbnail (bp-video-functions.php), so dropping it means a
				// cold-restored video draft publishes with no generated thumbnail.
				//
				// But left in, it can single-handedly push a video draft past the
				// per-draft cap and get the whole save REFUSED. So keep it whenever
				// it fits and shed it only when that is the difference between
				// saving and being rejected - a missing poster beats a lost draft
				//.
				var draft_cap = ( BP_Nouveau.activity.params && BP_Nouveau.activity.params.draft_max_size ) ?
					parseInt( BP_Nouveau.activity.params.draft_max_size, 10 ) : 0;

				// The server enforces the cap on strlen( maybe_serialize() ),
				// which is systematically WIDER than JSON.stringify() (every
				// string carries s:LEN:"...", every key likewise), and it adds
				// _draft_saved_at plus a bb_media_draft flag per attachment AFTER
				// the client has measured. Measuring JSON bytes against the raw
				// cap therefore under-fires: a draft just under by JSON can be
				// over by serialize, so the shed does not run and the server
				// refuses the whole save with the poster still attached. Shed at
				// a margin below the cap to stay under the server's measurement -
				// a missing poster beats a lost draft (M8). The margin is 15%:
				// measured serialize-over-JSON overhead reaches ~9% on
				// attachment-heavy drafts (the media Upload Limit allows up to
				// 100), and the server adds _draft_saved_at plus a bb_media_draft
				// flag per attachment on top, so 5% under-covered that case.
				var draft_cap_margin = draft_cap > 0 ? Math.floor( draft_cap * 0.85 ) : 0;

				if ( draft_cap > 0 && bbDraftByteLength( JSON.stringify( bp.draft_activity ) ) > draft_cap_margin ) {
					draft_payload      = _.clone( bp.draft_activity );
					draft_payload.data = _.clone( bp.draft_activity.data );

					draft_payload.data.video = _.map(
						bp.draft_activity.data.video,
						function ( item ) {
							return _.omit( item, 'js_preview' );
						}
					);
				}
			}

			// The server strips inline base64 images anyway; stripping them here
			// stops every autosave tick uploading them (V27).
			if ( draft_payload.data && 'string' === typeof draft_payload.data.content && /data:[^"']*base64/i.test( draft_payload.data.content ) ) {
				draft_payload = JSON.parse( JSON.stringify( draft_payload ) );
				draft_payload.data.content = draft_payload.data.content.replace(
					/(\s(?:src|href)\s*=\s*)(["'])data:[^"']*base64[^"']*\2/gi,
					'$1$2$2'
				);
			}

			if ( ! is_reload_window ) {
				// A discard sends post_action 'delete'; a save sends 'update'. The
				// fail handler needs this to pick the right message when the server
				// rejects with no message of its own (M3).
				var isDiscardRequest = ! _.isUndefined( bp.draft_activity ) && 'delete' === bp.draft_activity.post_action;

				// What a failed discard has to put back. Read here because
				// resetDraftActivity() removes the local copy right after this call.
				var discard_key  = isDiscardRequest ? bp.draft_activity.data_key : '',
					discard_copy = isDiscardRequest ? localStorage.getItem( discard_key ) : null;

				if ( bp.draft_ajax_request ) {
					bp.draft_ajax_request.abort();
				}

				var draft_data = {
					_wpnonce_post_draft: bbRlActivity.params.post_draft_nonce,
					draft_activity: draft_payload,
					bb_draft_base: draft_base.join( ',' ),
					bb_draft_evicted_ack: draft_acks.join( ',' )
				};

				// Some firewalls restrict iframe tag in form post like wordfence.
				if (
					! _.isUndefined( draft_data.draft_activity ) &&
					! _.isUndefined( draft_data.draft_activity.data ) &&
					! _.isUndefined( draft_data.draft_activity.data.link_description ) &&
					! _.isUndefined( draft_data.draft_activity.data.link_embed ) &&
					true === draft_data.draft_activity.data.link_embed
				) {
					draft_data.draft_activity.data.link_description = '';
				}

				var draft_inflight = isDiscardRequest ? null : { key: bp.draft_activity.data_key, rev: draft_rev };
				bp.draft_inflight  = draft_inflight;

				// What this save sends, to mark the local copy synced once stored.
				var draft_sent_json = isDiscardRequest ? '' : bp.Nouveau.Activity.postForm.canonicalDraftJson( draft_payload.data );

				if ( ! isDiscardRequest ) {
					bp.draft_save_unconfirmed = true;
				}

				// Send data to server.
				bp.draft_ajax_request = bp.ajax.post( 'post_draft_activity', draft_data ).done(
					function ( response ) {
						// A save that went through answers an earlier failure
						// notice; a refused-paste notice is not about saving and
						// takes itself down (showTransientDraftFeedback).
						if ( ! bp.draft_feedback_transient ) {
							bp.Nouveau.Activity.postForm.showDraftFeedback( '' );
						}
						bp.Nouveau.Activity.postForm.handleEvictedDrafts( response );

						bp.draft_base = isDiscardRequest ? [ 'none' ] : [ draft_rev ];
						bp.Nouveau.Activity.postForm.clearEvictionAcks( draft_acks );

						// The server now holds this draft, so its local copy is an
						// ordinary cache again.
						if ( ! isDiscardRequest && bp.draft_pending_sync ) {
							bp.draft_pending_sync = false;
							if ( null !== localStorage.getItem( bp.draft_activity.data_key ) ) {
								bp.Nouveau.Activity.postForm.checkAndStoreDraftToLocalStorage( bp.draft_activity );
							}
						}

						if ( ! isDiscardRequest ) {
							bp.draft_held_retry       = false;
							bp.draft_save_unconfirmed = false;
							bp.Nouveau.Activity.postForm.settleRefusedLocalDraft( draft_inflight.key );
							bp.Nouveau.Activity.postForm.markLocalDraftSynced( draft_inflight.key, draft_sent_json );
						}
					}
				).fail(
					function ( response, textStatus ) {
						// An abort is not a failure. This pack aborts its own
						// in-flight autosave before each new save and before the
						// unload beacon (M14), so treating an abort as a failed save
						// showed the member a data-loss warning on the way out of a
						// page that had saved perfectly well.
						//
						// `readyState === 0` is deliberately NOT part of this test. It is true
						// for a real abort AND for any request the client kills before it
						// completes - an ad blocker or privacy extension targeting
						// admin-ajax.php, a corporate proxy, a connection dropping mid-save.
						// Those are genuine failures, reported as `statusText: 'error'`, and
						// swallowing them left the member typing into a composer that had
						// silently stopped saving: the exact regression this notice exists to
						// prevent. jQuery sets BOTH textStatus and statusText to 'abort' on a
						// real abort, so the checks below already cover that case.
						if (
							'abort' === textStatus ||
							( response && 'abort' === response.statusText )
						) {
							return;
						}

						// A budget refusal may have evicted older drafts before it
						// gave up; keep their hand-back (H1). No-op when the
						// response carries none.
						bp.Nouveau.Activity.postForm.handleEvictedDrafts( response );

						// A newer version is stored: keep it, keep the member's text
						// on screen, and stop saving this key (bb_draft_base).
						if ( response && response.conflict ) {
							bp.Nouveau.Activity.postForm.handleDraftConflict( response );

							return;
						}

						// The stored draft survived the failed discard (or its fate is
						// unknown). Undo the local half of the discard so the reload the
						// notice asks for offers the draft, with its Discard button,
						// again: drop the reload guard and put the local copy back,
						// pending, so closing the composer does not delete it (N-1).
						if ( isDiscardRequest && discard_key ) {
							$.removeCookie( discard_key );

							if ( discard_copy && null === localStorage.getItem( discard_key ) ) {
								try {
									var discard_restore = JSON.parse( discard_copy );

									discard_restore.bb_draft_pending_sync = true;
									// Re-base on the revision this page last saved: the copy
									// can predate that save, and a stale base gets the
									// member's own draft refused as a conflict next time.
									if ( _.isArray( draft_base ) && draft_base.length && 'none' !== draft_base[0] ) {
										discard_restore._draft_base = draft_base.slice( 0 );
									}
									localStorage.setItem( discard_key, JSON.stringify( discard_restore ) );
								} catch ( e ) {
									// Unreadable copy or full storage: the server copy
									// still comes back on reload now the guard is gone.
								}
							}
						}

						// The outcome is unknown when the response was lost - the
						// server may have stored this save - so its revision stays an
						// acceptable stored version. Without it, every later save
						// of this key was a false conflict (NEW-2).
						if ( ! isDiscardRequest ) {
							bp.draft_base = _.uniq( draft_base.concat( [ draft_rev ] ) ).slice( -8 );
						}

						// Any other refusal leaves the server without this text, so
						// the local copy must survive closing the composer (V12).
						if ( ! isDiscardRequest ) {
							bp.draft_pending_sync = true;
							bp.Nouveau.Activity.postForm.checkAndStoreDraftToLocalStorage( bp.draft_activity );
						}

						// Surface guardrail rejections (draft too large, too many
						// drafts) with the server's message when it sends one;
						// otherwise fall back to the generic save/discard-failed
						// notice so a message-less rejection (an expired nonce, lost
						// posting rights) is not read as success (M3).
						var message = ( response && response.message ) ? response.message :
							( isDiscardRequest ?
								( bbRlActivity.params.draft_discard_failed_message || '' ) :
								( bbRlActivity.params.draft_save_failed_message || '' ) );

						if ( message ) {
							bp.Nouveau.Activity.postForm.showDraftFeedback( message );
						}
					}
				);

				// Settled, or cancelled after its revision was read above.
				if ( 'function' === typeof bp.draft_ajax_request.always ) {
					bp.draft_ajax_request.always(
						function () {
							if ( bp.draft_inflight === draft_inflight ) {
								bp.draft_inflight = null;
							}
						}
					);
				}

			} else {
				// Abort any in-flight autosave XHR before the unload beacon,
				// mirroring the in-page branch. A slow 20s autosave still uploading
				// when the tab closes carries OLDER content; without this it could
				// reach the server AFTER this newer beacon and overwrite it - the
				// server does not order writes by recency - silently reverting the
				// member's last edits. Aborting cancels a request still in flight;
				// one already being processed server-side is a narrower residual
				// race (M14).
				if ( bp.draft_ajax_request ) {
					bp.draft_ajax_request.abort();
				}

				const formData = new FormData();
				formData.append( '_wpnonce_post_draft', bbRlActivity.params.post_draft_nonce );
				formData.append( 'action', 'post_draft_activity' );
				formData.append( 'draft_activity', JSON.stringify( draft_payload ) );

				// The server never evicts on a beacon save, because this
				// response is never read and an evicted draft could not be
				// handed back. It may refuse instead, so keep the local copy
				// pending until a later save is confirmed.
				formData.append( 'bb_draft_beacon', '1' );
				formData.append( 'bb_draft_base', draft_base.join( ',' ) );
				formData.append( 'bb_draft_evicted_ack', draft_acks.join( ',' ) );
				if ( 'delete' !== bp.draft_activity.post_action ) {
					// Either outcome is acceptable as the stored version later:
					// the beacon's revision if it landed, the old one if not.
					bp.draft_base         = _.uniq( draft_base.concat( [ draft_rev ] ) ).slice( -8 );
					bp.draft_pending_sync = true;
					bp.Nouveau.Activity.postForm.checkAndStoreDraftToLocalStorage( bp.draft_activity );
				}

				// Known limitation: browsers cap sendBeacon payloads (~64KB). An
				// at-cap UPDATE draft can exceed that and this unload sync is then
				// silently skipped; the periodic XHR saves remain the durable path.
				// Slim DELETE payloads always fit.
				navigator.sendBeacon( bbRlAjaxUrl, formData );
			}

			bp.old_draft_data        = bp.draft_activity.data;
			bp.draft_content_changed = false;
		},

		resetDraftActivity: function ( is_send_server ) {
			// The composer is borrowed (suspendDraft()): leave the member's draft alone.
			if ( bp.draft_suspended ) {
				return;
			}

			var self      = this,
				held_copy = is_send_server ? null : this.heldCopyToKeep( bp.draft_activity.data_key );

			// Delete the activity from the database. The deleted marker names the
			// revisions this draft had here (and a save still in flight), so the
			// next load can tell it from a draft saved later on another device
			// (deletedDraftHidden()).
			var deleted_revs = _.without(
				_.compact(
					_.uniq(
						( bp.draft_base || [] ).concat(
							[
								bp.draft_activity._draft_rev,
								( bp.draft_inflight && bp.draft_inflight.key === bp.draft_activity.data_key ) ? bp.draft_inflight.rev : ''
							]
						)
					)
				),
				'none'
			).slice( -10 );

			if ( deleted_revs.length || _.some( bp.draft_base || [], function ( rev ) { return 'none' !== rev; } ) ) {
				$.cookie( bp.draft_activity.data_key, deleted_revs.length ? 'deleted:' + deleted_revs.join( ',' ) : 'deleted' );
			} else {
				// No draft of this key was ever stored from here, so there is none to
				// hide: a marker would hide one another device saves.
				$.removeCookie( bp.draft_activity.data_key );
			}
			bp.draft_pending_sync = false;
			bp.draft_activity.post_action = 'delete';
			if ( is_send_server ) {
				// In-page discard goes over XHR; the beacon transport is reserved
				// for actual page unloads (and refuses oversized payloads).
				bp.Nouveau.Activity.postForm.postDraftActivity( true, false );
			}
			bp.draft_activity.data = false;
			// Also reset the previous-content snapshot. resetDraftActivity(false) -
			// the post-publish path - does not call postDraftActivity(), the only
			// other place old_draft_data is cleared, so without this the next
			// collectDraftActivity() compares the just-published content against the
			// now-blank composer, flips draft_content_changed true, and saves a
			// near-empty "update" draft the member never asked for - recreating the
			// row publish just cleared (M15).
			bp.old_draft_data = false;
			// Settle the deferred draft-loaded event. On the warm-localStorage
			// path no fetch runs, so draft_fetch_settled stays undefined; once a
			// publish/discard clears the draft here, displayDraftActivity()'s
			// deferral ( ! activity_data && has_draft && ! settled ) would become
			// permanently true and the public bb_activity_draft_loaded event
			// would never fire again for the rest of the page load (M7).
			bp.draft_fetch_settled = true;
			localStorage.removeItem( bp.draft_activity.data_key );

			// Published text that did not include a held draft: keep the held
			// draft for the next visit (heldCopyToKeep()). The deleted marker
			// guards the published draft, not this one.
			if ( held_copy ) {
				try {
					localStorage.setItem( bp.draft_activity.data_key, JSON.stringify( held_copy ) );
					$.removeCookie( bp.draft_activity.data_key );
				} catch ( e ) {
					// Over quota: the server still holds it until the acknowledgement arrives.
				}
			}

			self.postForm.$el.removeClass( 'has-draft' );
			self.showDraftRetentionNotice( false );
			bp.draft_activity.post_action        = 'update';
			bp.draft_activity.display_post       = '';

			// Check if user can schedule in feed after discard draft.
			var $whatsNewForm = $( '#bb-rl-whats-new-form' );
			if (
				! _.isUndefined( bbRlIsActivitySchedule ) &&
				! _.isUndefined( bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
				true === bbRlIsActivitySchedule.params.can_schedule_in_feed
			) {
				$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
			}

			// Check if user can create poll in feed after discard draft.
			if (
				! _.isUndefined( bbRlIsActivityPolls ) &&
				! _.isUndefined( bbRlIsActivityPolls.params.can_create_poll_activity ) &&
				true === bbRlIsActivityPolls.params.can_create_poll_activity
			) {
				$whatsNewForm.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
			}

			// Trigger custom event for reset draft.
			$( 'body' ).trigger( 'bb_activity_event',
				{
					type  : 'bb_activity_reset_draft',
					model : self.model
				}
			);
		},

		reloadWindow: function () {

			const postDraftActivityHandler = function ( event ) {
				if ( 'undefined' !== typeof event ) {
					bp.Nouveau.Activity.postForm.collectDraftActivity();
					bp.Nouveau.Activity.postForm.postDraftActivity( false, true );
				}
			};

			// This will work only for Chrome.
			window.onbeforeunload = postDraftActivityHandler;

			// This will work only for other browsers.
			window.unload = postDraftActivityHandler;
		},

		syncMediaDocVideo : function ( activity_data, type, is_profile_activity ) {
			// ReadyLaunch renders the toolbar as #bb-rl-whats-new-toolbar with
			// .bb-rl-post-<type>.bb-rl-<type>-support buttons (document has its
			// own .bb-rl-post-document button). The default pack's
			// #whats-new-toolbar selectors matched nothing here, so this
			// toolbar update never ran.
			var $whatsNewToolbarElem = $( '#bb-rl-whats-new-toolbar' ),
				profileKey           = 'profile_' + type,
				groupKey             = 'group_' + type,
				subToolbarSelector   = '.bb-rl-post-' + type + '.bb-rl-' + type + '-support';

			activity_data[ profileKey ] = BP_Nouveau[ type ][ profileKey ];
			activity_data[ groupKey ]   = BP_Nouveau[ type ][ groupKey ];
			if ( 'document' === type ) {
				// A document reads its settings from the media localize var.
				var changeType              = 'media';
				activity_data[ profileKey ] = BP_Nouveau[ changeType ][ profileKey ];
				activity_data[ groupKey ]   = BP_Nouveau[ changeType ][ groupKey ];
			}
			var toolbarSelector = $whatsNewToolbarElem.find( subToolbarSelector );

			// Delete it from activity data if not supported.
			if ( activity_data[ profileKey ] === false && is_profile_activity ) {
				delete activity_data[ type ];
			} else if ( activity_data[ groupKey ] === false && ! is_profile_activity ) {
				delete activity_data[ type ];
			}

			// Update toolbar UI based on the setting of the draft's own context,
			// the same one the sync above used. Checking profileKey for every
			// draft closed the uploader of a group draft that may use
			// attachments, and left it open for a group draft that may not.
			// Read the value the sync stored on activity_data: BP_Nouveau.document
			// carries no profile_document/group_document (they live on
			// BP_Nouveau.media), so reading BP_Nouveau[ type ] would always
			// show the document button.
			if ( activity_data[ is_profile_activity ? profileKey : groupKey ] === false ) {
				$( toolbarSelector ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
				Backbone.trigger( 'activity_' + type + '_close' );
			} else {
				$( toolbarSelector ).removeClass( 'bb-rl-' + type + '-support-hide' );
			}
		},

		bbMakeToolBoxButtonDisabled : function ( args ) {
			var uploaderButtons = [
				'#bb-rl-activity-media-button',
				'#bb-rl-activity-video-button',
				'#bb-rl-activity-document-button',
				'#bb-rl-activity-gif-button'
			];
			uploaderButtons.forEach(
				function ( buttonClass ) {
					bp.Nouveau.Activity.disabledCommentUploader( args.toolBox, buttonClass, buttonClass === args.btnId ? args.btnClass : '' );
				}
			);
		},

		/**
		 * Give a draft taken from storage the composer's own state flags.
		 *
		 * allow_delete_media, is_discard_draft_activity and display_post are
		 * composer state, but they travel with every save. The server copy
		 * holds them form-encoded, as the strings "true" and "false", so a
		 * draft restored from it never had is_discard_draft_activity === false:
		 * closing the composer left deleting on and removed the draft's own
		 * files while the stored draft still listed them. The composer's
		 * current values are kept instead, as booleans.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draft The stored draft about to become bp.draft_activity.
		 *
		 * @return {Object} The same draft with the composer's flags.
		 */
		withComposerFlags: function ( draft ) {
			if ( ! draft || 'object' !== typeof draft ) {
				return draft;
			}

			var current = bp.draft_activity || {};

			draft.allow_delete_media        = true === current.allow_delete_media;
			draft.is_discard_draft_activity = true === current.is_discard_draft_activity;
			draft.display_post              = 'edit' === current.display_post ? 'edit' : '';

			return draft;
		},

		/**
		 * Draft key to send when a file is removed from this composer.
		 *
		 * Sent with media_delete_attachment (bb_draft_key) so the server sets
		 * this composer's own draft aside when it checks whether the file is
		 * still in use: a file only this draft lists is deleted at once, one
		 * another draft or a post uses is kept. Empty while the composer is
		 * borrowed (suspendDraft()) or edits a posted activity, whose files
		 * are not the member's draft.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {string} The draft key, or ''.
		 */
		removalDraftKey: function () {
			if ( bp.draft_suspended || _.isUndefined( bp.draft_activity ) || ! bp.draft_activity.data_key || 'edit' === bp.draft_activity.display_post ) {
				return '';
			}

			return String( bp.draft_activity.data_key );
		},

		/**
		 * Revisions to send with removalDraftKey().
		 *
		 * The server sets the draft aside only when the stored version is one of
		 * these, so a file a newer version from another tab or device uses is
		 * kept. A save still in flight may be the stored version by then.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {string} Comma-separated revisions.
		 */
		removalDraftBase: function () {
			var base = ( bp.draft_base || [ 'none' ] ).slice( 0 );

			if ( bp.draft_inflight && ! _.isUndefined( bp.draft_activity ) && bp.draft_inflight.key === bp.draft_activity.data_key ) {
				base.push( bp.draft_inflight.rev );
			}

			return _.uniq( base ).slice( -8 ).join( ',' );
		},

		/**
		 * Attachment IDs a draft lists: photos, documents, videos and the feature image.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} data Draft data.
		 * @return {Array} Up to 100 attachment IDs.
		 */
		draftAttachmentIds: function ( data ) {
			var ids = [];

			if ( ! data || 'object' !== typeof data ) {
				return ids;
			}

			_.each(
				[ 'media', 'document', 'video' ],
				function ( type ) {
					_.each(
						_.isArray( data[ type ] ) ? data[ type ] : [],
						function ( item ) {
							var id = item ? parseInt( item.id, 10 ) : 0;

							if ( 0 < id ) {
								ids.push( id );
							}
						}
					);
				}
			);

			if ( data.bb_activity_post_feature_image && 0 < parseInt( data.bb_activity_post_feature_image.id, 10 ) ) {
				ids.push( parseInt( data.bb_activity_post_feature_image.id, 10 ) );
			}

			return _.uniq( ids ).slice( 0, 100 );
		},

		/**
		 * Remove the named files from draft data, in place.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} data Draft data.
		 * @param {Array}  ids  Attachment IDs to remove.
		 * @return {number} How many were removed.
		 */
		dropDraftAttachments: function ( data, ids ) {
			var gone    = {},
				removed = 0;

			if ( ! data || 'object' !== typeof data || ! ids || ! ids.length ) {
				return 0;
			}

			_.each(
				ids,
				function ( id ) {
					gone[ parseInt( id, 10 ) ] = true;
				}
			);

			_.each(
				[ 'media', 'document', 'video' ],
				function ( type ) {
					if ( ! _.isArray( data[ type ] ) ) {
						return;
					}

					var kept = _.filter(
						data[ type ],
						function ( item ) {
							return ! ( item && gone[ parseInt( item.id, 10 ) ] );
						}
					);

					removed     += data[ type ].length - kept.length;
					data[ type ] = kept;
				}
			);

			if ( data.bb_activity_post_feature_image && gone[ parseInt( data.bb_activity_post_feature_image.id, 10 ) ] ) {
				delete data.bb_activity_post_feature_image;
				removed++;
			}

			return removed;
		},

		/**
		 * Ask once which files of a draft restored from this browser to drop.
		 *
		 * The server leaves out files posted since a draft was saved (another
		 * tab or device, or a publish whose response was lost), but a copy
		 * restored from localStorage never reaches that filter, so those files
		 * showed as unsent uploads. When the copy lists files, the draft read
		 * is sent with check_attachments and the files in drop_attachment_ids
		 * (posted, gone or not the member's) are removed from the copy. A
		 * composer opened before the answer shows the draft once it is in
		 * (displayDraftActivity()). One request per such page view.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		checkLocalDraftAttachments: function () {
			var self = this,
				held = bp.draft_activity.data,
				key  = bp.draft_activity.data_key,
				ids;

			if ( bp.draft_attachment_check || ! key || ! held || 'object' !== typeof held ) {
				return;
			}

			ids = self.draftAttachmentIds( held );

			if ( ! ids.length ) {
				return;
			}

			bp.draft_attachment_check = 'pending';

			var check_timer   = null,
				check_request = bp.ajax.post(
					'bb_get_draft_activity',
					{
						_wpnonce_post_draft: bbRlActivity.params.post_draft_nonce,
						data_key: key,
						object: bp.draft_activity.object,
						item_id: bbRlActivity.params.item_id,
						check_attachments: ids.join( ',' )
					}
				);

			// The composer stays read-only until the answer is in, so a slow request
			// must not hold it: after this the draft is shown as this browser has
			// it, and the server still refuses to delete a file that was posted.
			if ( check_request && 'function' === typeof check_request.abort ) {
				check_timer = setTimeout(
					function () {
						check_request.abort();
					},
					10000
				);
			}

			check_request.done(
				function ( response ) {
					var drop = ( response && _.isArray( response.drop_attachment_ids ) ) ? response.drop_attachment_ids : [];

					if ( ! drop.length ) {
						return;
					}

					self.dropDraftAttachments( held, drop );

					if ( key === bp.draft_activity.data_key && bp.draft_activity.data && bp.draft_activity.data !== held ) {
						self.dropDraftAttachments( bp.draft_activity.data, drop );
					}

					try {
						var copy = JSON.parse( localStorage.getItem( key ) || 'null' );

						if ( copy && copy.data && self.dropDraftAttachments( copy.data, drop ) ) {
							localStorage.setItem( key, JSON.stringify( copy ) );
						}
					} catch ( e ) {
						// The copy only got smaller; a refused write leaves the files
						// listed, which the server's delete guard keeps safe.
					}
				}
			).always(
				function () {
					var deferred = bp.draft_display_after_check;

					clearTimeout( check_timer );

					bp.draft_attachment_check    = 'done';
					bp.draft_display_after_check = false;

					self.lockComposerForCheck( false );

					self.showCheckedDraft( held, key, deferred );
				}
			);
		},

		/**
		 * Keep the composer read-only while its stored draft is being checked.
		 *
		 * The draft is shown when the answer is in, over whatever the composer
		 * holds then, so text typed before that could not be kept. The forum
		 * forms wait for their drafts the same way (bbDraftLockFormsWithLocalCopy()).
		 * Input is refused at the document, so it holds whenever the editor
		 * itself starts; closing the composer still works.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {boolean} lock True to lock, false to release.
		 *
		 * @return {void}
		 */
		lockComposerForCheck: function ( lock ) {
			var $form   = $( '#bb-rl-whats-new-form' ),
				message = bbRlActivity.params.draft_loading_message;

			if ( ! lock ) {
				$form.removeData( 'bbDraftLocked' )
					.removeAttr( 'aria-busy' )
					.removeClass( 'bb-draft-loading' )
					.find( '.bb-draft-loading-note' ).remove();

				return;
			}

			if ( ! $form.length || $form.hasClass( 'bb-rl-activity-edit' ) ) {
				return;
			}

			$form.data( 'bbDraftLocked', true ).attr( 'aria-busy', 'true' ).addClass( 'bb-draft-loading' );

			if ( message && ! $form.find( '.bb-draft-loading-note' ).length ) {
				this.insertDraftNotice(
					$form,
					$( '<div class="bb-draft-loading-note bp-messages bp-feedback info" role="status"></div>' )
						.append( $( '<span class="bp-icon" aria-hidden="true"></span>' ) )
						.append( $( '<p></p>' ).text( message ) )
				);
			}

			if ( ! document.addEventListener || bp.draft_lock_bound ) {
				return;
			}

			bp.draft_lock_bound = true;

			// keydown too: a keyboard Cmd/Ctrl+V is moved into MediumEditor's paste
			// bin outside the form and inserted without a beforeinput event. A
			// click is refused only on the controls that add to or post the draft.
			_.each(
				[ 'beforeinput', 'keypress', 'keydown', 'paste', 'drop', 'click' ],
				function ( type ) {
					document.addEventListener(
						type,
						function ( event ) {
							var $target = $( event.target );

							if ( 'keydown' === type && ! ( ( event.metaKey || event.ctrlKey ) && 86 === event.keyCode ) ) {
								return;
							}

							if ( 'click' === type && ! $target.closest( '#bb-rl-whats-new-toolbar, #bb-rl-editor-toolbar, #bb-rl-whats-new-attachments, #whats-new-submit, #bb-rl-whats-new-status' ).length ) {
								return;
							}

							if ( $target.closest( 'form' ).data( 'bbDraftLocked' ) ) {
								event.preventDefault();
								event.stopImmediatePropagation();
							}
						},
						true
					);
				}
			);
		},

		/**
		 * Put the checked draft back in memory, and show it in a composer opened meanwhile.
		 *
		 * An empty composer closed while the check was running clears the
		 * draft from memory (collectDraftActivity()), so it is restored from the
		 * copy that was checked. Text the member typed meanwhile is kept and the
		 * draft is not loaded over it, the same rule as the server read.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object}  held     The checked draft data.
		 * @param {string}  key      Its draft key.
		 * @param {boolean} deferred Whether a composer waited for the check.
		 * @return {void}
		 */
		showCheckedDraft: function ( held, key, deferred ) {
			var $form = ( ! _.isUndefined( this.postForm ) && this.postForm.$el ) ? this.postForm.$el : null,
				typed = $form ? $.trim( $form.find( '#bb-rl-whats-new' ).text().replace( /\u00a0/g, ' ' ) ) : '';

			if ( key !== bp.draft_activity.data_key ) {
				return;
			}

			if ( bp.draft_content_changed || '' !== typed ) {
				if ( deferred ) {
					// What the member typed is not based on the stored draft,
					// so it must not be saved over it in this page view.
					bp.draft_save_blocked = true;

					// Files added here are still the member's to remove.
					bp.draft_activity.allow_delete_media = true;

					if ( bbRlActivity.params.draft_not_restored_message ) {
						this.showDraftFeedback( bbRlActivity.params.draft_not_restored_message );
					}
				}

				return;
			}

			if ( ! bp.draft_activity.data ) {
				bp.draft_activity.data = held;
			}

			if ( deferred && $form && $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) && ! $form.hasClass( 'bb-rl-activity-edit' ) ) {
				this.displayDraftActivity();
			}
		},

		/**
		 * Pause the member's draft while another feature borrows the composer.
		 *
		 * Activity Sharing writes a share in the member's own composer. Until
		 * now it made room by discarding the member's draft, on the server and
		 * in local storage, which also released the draft's files to the
		 * orphan cron. While suspended the draft is neither loaded into the
		 * composer, saved, posted nor discarded, and the autosave timers stop,
		 * so the share text never becomes the draft. Nothing is written: the
		 * stored draft, its local copy and its files stay as they are.
		 *
		 * Idempotent. Call resumeDraft() when the composer is handed back.
		 * The pause also ends on its own, so a borrower that fails or loses
		 * track of the composer cannot leave the draft paused for the rest of
		 * the page view: closing the composer ends it (resetForm()), and so
		 * does a composer that is still not open a minute after the pause.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		suspendDraft: function () {
			bp.draft_suspended = true;
			this.clearDraftInterval();
			this.lockComposerForCheck( false );

			clearTimeout( bp.draft_suspend_timer );
			bp.draft_suspend_timer = setTimeout(
				function () {
					bp.draft_suspend_timer = false;

					if ( bp.draft_suspended && ! $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) ) {
						bp.Nouveau.Activity.postForm.resumeDraft();
					}
				},
				60000
			);
		},

		/**
		 * Hand the composer back to the member's draft after suspendDraft().
		 *
		 * The draft loads and the autosave timers start again the next time
		 * the composer opens. Idempotent.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		resumeDraft: function () {
			if ( bp.draft_suspended ) {
				bp.draft_awaiting_open = true;
			}

			bp.draft_suspended = false;

			clearTimeout( bp.draft_suspend_timer );
			bp.draft_suspend_timer = false;
		},

		/**
		 * The deleted marker a discard or publish leaves for its key.
		 *
		 * The marker names the revisions the removed draft had in this browser
		 * (resetDraftActivity()), so a later load can tell that draft, or an
		 * autosave of it that landed after the delete, from a draft saved
		 * afterwards on another device or tab.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key Draft key.
		 *
		 * @return {Array|null} The removed revisions, an empty array for a marker that names none, or null when there is no marker.
		 */
		deletedDraftRevs: function ( key ) {
			var value = key ? $.cookie( key ) : null;

			if ( ! value || 0 !== String( value ).indexOf( 'deleted' ) ) {
				return null;
			}

			return _.compact( String( value ).slice( 7 ).replace( /^:/, '' ).split( ',' ) );
		},

		/**
		 * Whether a stored draft is the one a discard or publish here removed.
		 *
		 * Applies only while the deleted marker names revisions
		 * (syncDraftActivity()). A removed revision stays hidden, and the
		 * member's next save may replace it. Any other draft was saved after
		 * the discard, so the marker is dropped and the draft is shown.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {Object} draft Stored draft entry.
		 *
		 * @return {boolean} True when the draft stays hidden.
		 */
		deletedDraftHidden: function ( draft ) {
			if ( ! bp.draft_deleted_revs || ! draft ) {
				return false;
			}

			var rev = String( draft._draft_rev || '' );

			if ( rev && -1 !== _.indexOf( bp.draft_deleted_revs, rev ) ) {
				bp.draft_base = [ rev ];

				return true;
			}

			bp.draft_deleted_revs = false;
			$.removeCookie( bp.draft_activity.data_key );

			return false;
		},

		/**
		 * Handle a local copy the browser no longer lets this tab update.
		 *
		 * The stored copy is older than the composer, and a reload would restore
		 * it. When the server has that text, it is removed at once. A copy the
		 * server has not confirmed may be the only one, so it stays until a save
		 * goes through (settleRefusedLocalDraft()).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key Draft key whose write was refused.
		 *
		 * @return {void}
		 */
		dropStaleLocalDraft: function ( key ) {
			if ( ! key ) {
				return;
			}

			var stale = this.localDraftCopy( key );

			if ( stale && false === stale._draft_unsynced && true !== stale.bb_draft_pending_sync ) {
				localStorage.removeItem( key );
			}

			if ( key === bp.draft_activity.data_key ) {
				bp.draft_local_refused = key;
			}
		},

		/**
		 * Settle a refused local copy once the server has confirmed a save.
		 *
		 * The server now holds newer text than the copy that could not be
		 * updated, whatever that copy was marked. It is removed, which may also
		 * free enough space to store the current draft. When it does not, the
		 * member is told once per page view that only the account keeps the
		 * draft. A copy another tab stored meanwhile is left alone.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param {string} key Draft key the server confirmed.
		 *
		 * @return {void}
		 */
		settleRefusedLocalDraft: function ( key ) {
			if ( ! key || bp.draft_local_refused !== key || bp.draft_local_yielded ) {
				return;
			}

			bp.draft_local_refused = '';

			try {
				localStorage.removeItem( key );
			} catch ( e ) {
				// Storage is blocked altogether.
				return;
			}

			if ( key !== bp.draft_activity.data_key || ! bp.draft_activity.data ) {
				return;
			}

			this.checkAndStoreDraftToLocalStorage( bp.draft_activity );

			if ( bp.draft_local_refused === key && ! bp.draft_local_full_notice && bbRlActivity.params.draft_local_storage_full_message ) {
				bp.draft_local_full_notice = true;
				this.showTransientDraftFeedback( bbRlActivity.params.draft_local_storage_full_message );
			}
		},

		/**
		 * Keep this tab in step with the draft copy another tab stores.
		 *
		 * Every tab with the composer shares one local copy per key and
		 * rewrites it every 3 seconds, so the tab that ticked last won, even
		 * with older text. When another tab stores this key and nothing was
		 * typed here since this tab's own copy, a closed composer takes the new
		 * copy (it shows when the composer opens), and an open composer stops
		 * writing until the member types in it again. A copy removed by a
		 * discard or publish (the deleted marker is set) is dropped from a
		 * closed composer. The server copy keeps its own revision check.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return {void}
		 */
		watchOtherTabDrafts: function () {
			var self = this;

			window.addEventListener(
				'storage',
				function ( event ) {
					var key = bp.draft_activity ? bp.draft_activity.data_key : false;

					if ( ! key || event.key !== key ) {
						return;
					}

					var ours = self.canonicalDraftJson( bp.draft_activity.data || false ),
						prev = null,
						copy = null;

					try {
						prev = JSON.parse( event.oldValue || 'null' );
						copy = JSON.parse( event.newValue || 'null' );
					} catch ( e ) {
						return;
					}

					// Text typed here that this tab has not stored yet is newer
					// than the other tab's copy: this tab's next write keeps it.
					if ( ! bp.draft_local_yielded && bp.draft_activity.data && ours !== self.canonicalDraftJson( ( prev && prev.data ) || false ) ) {
						return;
					}

					var is_open = $( 'body' ).hasClass( 'bb-rl-activity-modal-open' ) && ! $( '#bb-rl-whats-new-form' ).hasClass( 'bb-rl-activity-edit' );

					if ( ! copy || ! copy.data ) {
						// Removed by another tab. Only a discard or publish (the
						// deleted marker) means this draft is gone.
						if ( null === event.newValue && null !== self.deletedDraftRevs( key ) ) {
							bp.draft_local_written = ours;
							bp.draft_local_yielded = true;

							if ( ! is_open ) {
								bp.draft_activity.data = false;
								bp.old_draft_data      = false;
								bp.draft_local_written = self.canonicalDraftJson( false );
							}
						}

						return;
					}

					// Same per-browser privacy rule as getCurrentDraftActivity().
					var owner   = ! _.isUndefined( copy.data.user_id ) ? parseInt( copy.data.user_id, 10 ) : 0,
						current = parseInt( bbRlActivity.params.user_id, 10 );

					if ( owner && current && owner !== current ) {
						return;
					}

					if ( is_open ) {
						bp.draft_local_written = ours;
						bp.draft_local_yielded = true;

						return;
					}

					bp.draft_activity.data       = copy.data;
					bp.old_draft_data            = copy.data;
					bp.draft_base                = self.draftBaseFrom( copy );
					bp.draft_activity._draft_rev = copy._draft_rev;
					bp.draft_pending_sync        = true === copy.bb_draft_pending_sync;
					bp.draft_local_written       = self.canonicalDraftJson( copy.data );
					bp.draft_local_yielded       = false;
				}
			);
		},

		clearDraftInterval: function () {
			clearInterval( bp.draft_local_interval );
			bp.draft_local_interval = false;
			clearInterval( bp.draft_ajax_interval );
			bp.draft_ajax_interval = false;
		},

		validateContent: function() {
			var $whatsNew = $( '#bb-rl-whats-new-form' ).find( '#bb-rl-whats-new' );
			var content = $.trim( $whatsNew[0].innerHTML.replace( /<div>/gi, '\n' ).replace( /<\/div>/gi, '' ) );
			content     = content.replace( /&nbsp;/g, ' ' );

			if ( content.replace( /<p>/gi, '' ).replace( /<\/p>/gi, '' ).replace( /<br>/gi, '' ) === '' ) {
				$whatsNew[0].innerHTML = '';
			}

			// Get title from the dedicated title input field.
			var isTitleRequired = BP_Nouveau.activity.params.is_activity_post_title_required;
			var title           = isTitleRequired ? $.trim( $( '#bb-rl-whats-new-title' ).val() || '' ) : true;

			var contentValidate = (
				$( $.parseHTML( content ) ).text().trim() !== '' ||
				// Typed emoji render as img.emoji, while the emoji picker and restored drafts or edits use img.emojioneemoji.
				0 < $( '<div></div>' ).append( $.parseHTML( content ) ).find( 'img.emoji, img.emojioneemoji, img.bb-rl-emojioneemoji' ).length ||
				(
					! _.isUndefined( this.postForm.model.get( 'link_success' ) ) &&
					true === this.postForm.model.get( 'link_success' )
				) ||
				(
					! _.isUndefined( this.postForm.model.get( 'video' ) ) &&
					0 !== this.postForm.model.get( 'video' ).length
				) ||
				(
					! _.isUndefined( this.postForm.model.get( 'document' ) ) &&
					0 !== this.postForm.model.get( 'document' ).length
				) ||
				(
					! _.isUndefined( this.postForm.model.get( 'media' ) ) &&
					0 !== this.postForm.model.get( 'media' ).length
				) ||
				(
					! _.isUndefined( this.postForm.model.get( 'gif_data' ) ) &&
					! _.isEmpty( this.postForm.model.get( 'gif_data' ) )
				) ||
				(
					! _.isUndefined( this.postForm.model.get( 'poll' ) ) &&
					! _.isEmpty( this.postForm.model.get( 'poll' ) )
				) ||
				(
					$( '#bb-rl-whats-new-form' ).find( '.buddyboss-shared-activity-preview' ).length > 0
				)
			);

			return !! (
				title && contentValidate
			);
		},

	};

	bp.Backbone.View.prototype.close = function () {
		this.remove();
		this.unbind();
		if ( this.onClose ) {
			this.onClose();
		}
	};

	if ( _.isUndefined( bp.View ) ) {
		// Extend wp.Backbone.View with .prepare() and .inject().
		bp.View = bp.Backbone.View.extend(
			{
				inject: function ( selector ) {
					this.render();
					$( selector ).html( this.el );
					this.views.ready();
				},

				prepare: function () {
					if ( ! _.isUndefined( this.model ) && _.isFunction( this.model.toJSON ) ) {
						return this.model.toJSON();
					} else {
						return {};
					}
				}
			}
		);
	}

	/** Models ****************************************************************/

	// The Activity to post.
	bp.Models.Activity = Backbone.Model.extend(
		{
			defaults: {
				id: 0,
				user_id: 0,
				item_id: 0,
				item_name: '',
				object: '',
				content: '',
				post_title: '',
				posting: false,
				link_success: false,
				link_error: false,
				link_error_msg: '',
				link_scrapping: false,
				link_images: [],
				link_image_index: 0,
				link_title: '',
				link_description: '',
				link_url: '',
				gif_data: {},
				privacy: 'public',
				privacy_modal: 'general',
				edit_activity: false,
				group_image: '',
				link_image_index_save: '0',
			}
		}
	);

	bp.Models.GifResults = Backbone.Model.extend(
		{
			defaults: {
				q: '',
				data: []
			}
		}
	);

	bp.Models.GifData = Backbone.Model.extend( {} );

	// Git results collection returned from giphy api.
	bp.Collections.GifDatas = Backbone.Collection.extend(
		{
			// Reference to this collection's model.
			model: bp.Models.GifData
		}
	);

	// Object, the activity is attached to (group or blog or any other).
	bp.Models.ActivityObject = Backbone.Model.extend(
		{
			defaults: {
				id: 0,
				name: '',
				avatar_url: '',
				object_type: 'group'
			}
		}
	);

	// Model object, to fetch ajax data for activity group when load more.
	bp.Models.fetchData = Backbone.Model.extend( {} );

	/** Collections ***********************************************************/

	// Objects, the activity can be attached to (groups or blogs or any others).
	bp.Collections.ActivityObjects = Backbone.Collection.extend(
		{
			model: bp.Models.ActivityObject,

			sync: function ( method, model, options ) {

				if ( 'read' === method ) {
					options         = options || {};
					options.context = this;
					options.data    = _.extend(
						options.data || {},
						{
							action: 'bp_nouveau_get_activity_objects'
						}
					);

					return bp.ajax.send( options );
				}
			},

			parse: function ( resp ) {
				if ( ! _.isArray( resp ) ) {
					resp = [ resp ];
				}

				return resp;
			}

		}
	);

	// Pass ajax url if we use any model to fetch data via load more.
	bp.Collections.fetchCollection = Backbone.Collection.extend(
		{
			model: bp.Models.fetchData,
			url: bbRlAjaxUrl
		}
	);

	/** Views *****************************************************************/

	// Header.
	bp.Views.ActivityHeader = bp.View.extend(
		{
			tagName: 'header',
			id: 'bb-rl-activity-header',
			template: bp.template( 'activity-header' ),
			className: 'bb-rl-bb-model-header',

			events: {
				'click .bb-rl-model-close-button': 'close'
			},

			initialize: function () {
				this.listenTo( Backbone, 'editactivity', this.updateEditActivityHeader );
				this.model.on( 'change:edit_activity', this.render, this );
			},

			render: function () {
				this.$el.html( this.template( this.model.toJSON() ) );

				if ( bp.Views.activitySchedulePost !== undefined ) {
					// Check if template exists before adding the view.
					if ( document.getElementById( 'tmpl-activity-schedule-post' ) ) {
						this.views.add( new bp.Views.activitySchedulePost( { model: this.model } ) );
						$( '.bb-rl-activity-form' ).addClass( 'bb-rl-activity-form--schedule' );

						// Display schedule button icon when privacy is not group for admin.
						var $whatsNewForm = $( '#bb-rl-whats-new-form' );
						if (
							'group' !== this.model.get( 'privacy' ) &&
							! _.isUndefined( bbRlIsActivitySchedule ) &&
							! _.isUndefined( bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
							true === bbRlIsActivitySchedule.params.can_schedule_in_feed
						) {
							$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
						}
					}
				}

				return this;
			},

			updateEditActivityHeader: function () {
				this.model.set( 'edit_activity', true );
			},

			close: function ( e ) {

				// Store data forcefully.
				if ( ! this.$el.parent().hasClass( 'bb-rl-activity-edit' ) ) {
					bp.Nouveau.Activity.postForm.clearDraftInterval();
					bp.Nouveau.Activity.postForm.collectDraftActivity();
					bp.Nouveau.Activity.postForm.postDraftActivity( false, false );
				}

				// Reset Global variable after edit activity.
				bp.privacyEditable = true;
				bp.album_id        = 0;
				bp.folder_id       = 0;
				bp.group_id        = 0;
				bp.privacy         = 'public';

				e.preventDefault();

				$( 'body' ).removeClass( 'bb-rl-initial-post-form-open' );
				this.$el.parent().find( '#bb-rl-aw-whats-new-reset' ).trigger( 'click' ); // Trigger reset.
				this.model.set( 'privacy_modal', 'general' );

				// Loose post form textarea focus for Safari.
				if ( navigator.userAgent.includes( 'Safari' ) && ! navigator.userAgent.includes( 'Chrome' ) ) {
					$( 'input' ).focus().blur();
				}

				var $formElem = this.$el.closest( '#bb-rl-whats-new-form' );
				$formElem.removeClass( 'bb-rl-focus-in--blank-group' ); // Reset privacy status submit button.
				$formElem.removeClass( 'bb-rl-activity-edit--privacy-idle' ); // Update privacy editable state class.

				// Post activity hide modal.
				var $singleActivityFormWrap = $( '#bb-rl-single-activity-edit-form-wrap' );
				$singleActivityFormWrap.hide();

				var $tabActivityFormWrap = $( '#bb-rl-activity-form' );
				if ( $tabActivityFormWrap.hasClass( 'is-bp-hide' ) ) {
					$tabActivityFormWrap.addClass( 'bp-hide' );
				}

				this.resetMultiMediaOptions();
			},

			resetMultiMediaOptions: function () {

				if ( null !== window.activityMediaAction ) {
					$( '.bb-rl-activity-update-form.modal-popup' ).find( '#' + window.activityMediaAction ).trigger( 'click' );
					window.activityMediaAction = null;
				}

				$( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
			}
		}
	);

	// Feedback messages.
	bp.Views.activityFeedback = bp.View.extend(
		{
			tagName: 'div',
			id: 'message-feedback',
			template: bp.template( 'activity-post-form-feedback' ),
			events: {
				'click .bb-rl-notice__close': 'removeNotice'
			},

			removeNotice: function () {
				Backbone.trigger( 'cleanFeedBack' );
			},

			initialize: function () {
				this.model = new Backbone.Model();

				if ( this.options.value ) {
					this.model.set( 'message', this.options.value, { silent: true } );
				}

				this.type = 'info';

				if ( ! _.isUndefined( this.options.type ) && 'info' !== this.options.type ) {
					this.type = this.options.type;
				}

				this.el.className = 'bb-rl-notice bb-rl-notice--' + this.type;
			}
		}
	);

	// Activity Media View.
	bp.Views.ActivityMedia = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-media-container',
			template: bp.template( 'activity-media' ),
			media: [],

			initialize: function () {
				this.model.set( 'media', this.media );
				this.listenTo( Backbone, 'activity_media_toggle', this.toggle_media_uploader );
				this.listenTo( Backbone, 'activity_media_close', this.destroy );
			},

			toggle_media_uploader: function () {
				var self = this;
				if (self.$el.find( '#bb-rl-activity-post-media-uploader' ).hasClass( 'open' )) {
					self.destroy();
				} else {
					self.open_media_uploader();
				}
			},

			destroy: function () {
				var self               = this;
				var $mediaUploaderElem = self.$el.find( '#bb-rl-activity-post-media-uploader' );
				if ( ! _.isNull( bp.Nouveau.Activity.postForm.dropzone )) {
					bp.Nouveau.Activity.postForm.dropzone.destroy();
					$mediaUploaderElem.html( '' );
				}
				self.media = [];
				$mediaUploaderElem.removeClass( 'open' ).addClass( 'closed' );
				$( '#bb-rl-whats-new-attachments' ).addClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
			},

			open_media_uploader: function () {
				var self = this;
				if ( self.$el.find( '#bb-rl-activity-post-media-uploader' ).hasClass( 'open' ) ) {
					return false;
				}
				self.destroy();

				var dropzoneOptions = bp.Readylaunch.Utilities.createDropzoneOptions(
					{
						dictFileTooBig               : bbRlMedia.dictFileTooBig,
						dictDefaultMessage           : bbRlMedia.dropzone_media_message,
						acceptedFiles                : 'image/*',
						maxFiles                     : ! _.isUndefined( bbRlMedia.maxFiles ) ? bbRlMedia.maxFiles : 10,
						maxFilesize                  : ! _.isUndefined( bbRlMedia.max_upload_size ) ? bbRlMedia.max_upload_size : 2,
						thumbnailWidth               : 140,
						thumbnailHeight              : 140,
						dictMaxFilesExceeded         : bbRlMedia.media_dict_file_exceeded,
						previewTemplate              : document.getElementsByClassName( 'activity-post-default-template' )[ 0 ].innerHTML,
						dictCancelUploadConfirmation : bbRlMedia.dictCancelUploadConfirmation,
						dictInvalidFileType          : bp_media_dropzone.dictInvalidFileType,
					}
				);

				bp.Nouveau.Activity.postForm.dropzone = new window.Dropzone( '#bb-rl-activity-post-media-uploader', dropzoneOptions );

				// Convert HEIC/HEIF photos to JPEG before upload.
				if ( ! _.isUndefined( bp.HeicConverter ) ) {
					bp.HeicConverter.attach( bp.Nouveau.Activity.postForm.dropzone );
				}

				bp.Readylaunch.Utilities.setupDropzoneEventHandlers(
					this,
					bp.Nouveau.Activity.postForm.dropzone,
					{
						ActiveComponent          : 'activity',
						modelKey                 : 'media',
						uploaderSelector         : '#bb-rl-activity-post-media-uploader',
						parentSelector           : '#bb-rl-whats-new-form',
						parentAttachmentSelector : '#bb-rl-whats-new-attachments',
						actionName               : 'media_upload',
						draftUpload              : function () {
							// Editing an activity does not draft.
							return ! this.model.get( 'edit_activity' );
						}.bind( this ),
						nonceName                : 'media',
						mediaType                : 'media',
						otherButtonSelectors     : [
							'#bb-rl-activity-document-button',
							'#bb-rl-activity-video-button',
							'#bb-rl-activity-gif-button'
						],
						errorMessage             : bbRlMedia.bb_rl_invalid_media_type,
					}
				);
			}
		}
	);

	// Activity Document View.
	bp.Views.ActivityDocument = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-document-container',
			template: bp.template( 'activity-document' ),
			document: [],

			initialize: function () {
				this.model.set( 'document', this.document );
				this.listenTo( Backbone, 'activity_document_toggle', this.toggle_document_uploader );
				this.listenTo( Backbone, 'activity_document_close', this.destroyDocument );
			},

			toggle_document_uploader: function () {
				var self = this;
				if ( self.$el.find( '#bb-rl-activity-post-document-uploader' ).hasClass( 'open' ) ) {
					self.destroyDocument();
				} else {
					self.open_document_uploader();
				}
			},

			destroyDocument: function () {
				var self                  = this;
				var $documentUploaderElem = self.$el.find( '#bb-rl-activity-post-document-uploader' );
				if ( ! _.isNull( bp.Nouveau.Activity.postForm.dropzone ) ) {
					bp.Nouveau.Activity.postForm.dropzone.destroy();
					$documentUploaderElem.html( '' );
				}
				self.document = [];
				$documentUploaderElem.removeClass( 'open' ).addClass( 'closed' );
				$( '#bb-rl-whats-new-attachments' ).addClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
			},

			open_document_uploader: function () {
				var self = this;
				if ( self.$el.find( '#bb-rl-activity-post-document-uploader' ).hasClass( 'open' ) ) {
					return false;
				}
				self.destroyDocument();

				var dropzoneOptions = bp.Readylaunch.Utilities.createDropzoneOptions(
					{
						dictFileTooBig               : bbRlMedia.dictFileTooBig,
						acceptedFiles                : bbRlMedia.document_type,
						createImageThumbnails        : false,
						dictDefaultMessage           : bbRlMedia.dropzone_document_message,
						maxFiles                     : ! _.isUndefined( bbRlDocument.maxFiles ) ? bbRlDocument.maxFiles : 10,
						maxFilesize                  : ! _.isUndefined( bbRlDocument.max_upload_size ) ? bbRlDocument.max_upload_size : 2,
						dictInvalidFileType          : bbRlDocument.dictInvalidFileType,
						dictMaxFilesExceeded         : bbRlMedia.document_dict_file_exceeded,
						previewTemplate              : document.getElementsByClassName( 'activity-post-document-template' )[ 0 ].innerHTML,
						dictCancelUploadConfirmation : bbRlMedia.dictCancelUploadConfirmation,
					}
				);

				bp.Nouveau.Activity.postForm.dropzone = new window.Dropzone( '#bb-rl-activity-post-document-uploader', dropzoneOptions );

				bp.Readylaunch.Utilities.setupDropzoneEventHandlers(
					this,
					bp.Nouveau.Activity.postForm.dropzone,
					{
						ActiveComponent          : 'activity',
						modelKey                 : 'document',
						uploaderSelector         : '#bb-rl-activity-post-document-uploader',
						parentSelector           : '#bb-rl-whats-new-form',
						parentAttachmentSelector : '#bb-rl-whats-new-attachments',
						actionName               : 'document_document_upload',
						draftUpload              : function () {
							// Editing an activity does not draft.
							return ! this.model.get( 'edit_activity' );
						}.bind( this ),
						nonceName                : 'media',
						mediaType                : 'document',
						otherButtonSelectors     : [
							'#bb-rl-activity-media-button',
							'#bb-rl-activity-gif-button',
							'#bb-rl-activity-video-button'
						],
						errorMessage             : bbRlMedia.bb_rl_invalid_media_type,
					}
				);
			}
		}
	);

	// Activity Video View.
	bp.Views.ActivityVideo = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-video-container',
			template: bp.template( 'activity-video' ),
			video: [],
			videoDropzoneObj: null,
			editActivityData: null,

			initialize: function () {
				this.model.set( 'video', this.video );
				this.listenTo( Backbone, 'activity_video_toggle', this.toggle_video_uploader );
				this.listenTo( Backbone, 'activity_video_close', this.destroyVideo );
			},

			toggle_video_uploader: function () {
				var self = this;
				if ( self.$el.find( '#bb-rl-activity-post-video-uploader' ).hasClass( 'open' ) ) {
					self.destroyVideo();
				} else {
					self.open_video_uploader();
				}
			},

			destroyVideo: function () {
				var self               = this;
				var $videoUploaderElem = self.$el.find( '#bb-rl-activity-post-video-uploader' );
				if ( ! _.isNull( bp.Nouveau.Activity.postForm.dropzone ) ) {
					bp.Nouveau.Activity.postForm.dropzone.destroy();
					$videoUploaderElem.html( '' );
				}
				self.video = [];
				$videoUploaderElem.removeClass( 'open' ).addClass( 'closed' );
				$( '#bb-rl-whats-new-attachments' ).addClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
				$( 'body' ).removeClass( 'video-post-form-open' );
			},

			open_video_uploader: function () {
				var self = this;
				if ( self.$el.find( '#bb-rl-activity-post-video-uploader' ).hasClass( 'open' ) ) {
					return false;
				}
				self.destroyVideo();

				var dropzoneOptions = bp.Readylaunch.Utilities.createDropzoneOptions(
					{
						dictFileTooBig               : bbRlVideo.dictFileTooBig,
						acceptedFiles                : bbRlVideo.video_type,
						createImageThumbnails        : false,
						dictDefaultMessage           : bbRlVideo.dropzone_video_message,
						maxFiles                     : ! _.isUndefined( bbRlVideo.maxFiles ) ? bbRlVideo.maxFiles : 10,
						maxFilesize                  : ! _.isUndefined( bbRlVideo.max_upload_size ) ? bbRlVideo.max_upload_size : 2,
						dictInvalidFileType          : bbRlVideo.dictInvalidFileType,
						dictMaxFilesExceeded         : bbRlVideo.video_dict_file_exceeded,
						previewTemplate              : document.getElementsByClassName( 'activity-post-video-template' )[ 0 ].innerHTML,
						dictCancelUploadConfirmation: bbRlVideo.dictCancelUploadConfirmation,
						chunking 					 : true,
						chunkSize					 : 30*1024*1024,
						retryChunks					 : true,
						retryChunksLimit			 : 3,
					}
				);

				bp.Nouveau.Activity.postForm.dropzone = new window.Dropzone( '#bb-rl-activity-post-video-uploader', dropzoneOptions );

				bp.Readylaunch.Utilities.setupDropzoneEventHandlers(
					this,
					bp.Nouveau.Activity.postForm.dropzone,
					{
						ActiveComponent          : 'activity',
						modelKey                 : 'video',
						uploaderSelector         : '#bb-rl-activity-post-video-uploader',
						parentSelector           : '#bb-rl-whats-new-form',
						parentAttachmentSelector : '#bb-rl-whats-new-attachments',
						actionName               : 'video_upload',
						draftUpload              : function () {
							// Editing an activity does not draft.
							return ! this.model.get( 'edit_activity' );
						}.bind( this ),
						nonceName                : 'video',
						mediaType                : 'video',
						otherButtonSelectors     : [
							'#bb-rl-activity-media-button',
							'#bb-rl-activity-gif-button',
							'#bb-rl-activity-document-button'
						],
						errorMessage             : bbRlMedia.bb_rl_invalid_media_type,
					}
				);

				$( 'body' ).addClass( 'video-post-form-open' );
			},

			createVideoThumbnailFromUrl: function ( mock_file ) {
				var self = this;
				self.videoDropzoneObj.createVideoThumbnailFromUrl(
					mock_file,
					self.videoDropzoneObj.options.thumbnailWidth,
					self.videoDropzoneObj.options.thumbnailHeight,
					self.videoDropzoneObj.options.thumbnailMethod,
					true,
					function ( thumbnail ) {
						self.videoDropzoneObj.emit( 'thumbnail', mock_file, thumbnail );
						self.videoDropzoneObj.emit( 'complete', mock_file );
					}
				);
			}
		}
	);

	// Activity link preview.
	bp.Views.ActivityLinkPreview = bp.View.extend(
		{
			tagName: 'div',
			className: 'activity-url-scrapper-container',
			template: bp.template( 'activity-link-preview' ),
			events: {
				'click #activity-link-preview-button': 'toggleURLInput',
				'click #activity-url-prevPicButton': 'prev',
				'click #activity-url-nextPicButton': 'next',
				'click #activity-link-preview-remove-image': 'close',
				'click #activity-close-link-suggestion': 'destroy',
				'click .icon-exchange': 'displayPrevNextButton',
				'click #activity-link-preview-select-image': 'selectImageForPreview'
			},

			initialize: function () {
				this.model.set(
					{
						'link_scrapping': false,
						'link_embed'    : false,
					}
				);
				this.listenTo( this.model, 'change', this.render );
				document.addEventListener( 'activity_link_preview_open', this.open.bind( this ) );
				document.addEventListener( 'activity_link_preview_close', this.destroy.bind( this ) );
			},

			render: function () {
				// do not re render if post form is submitting.
				if ( this.model.get( 'posting' ) ) {
					return;
				}

				this.$el.html( this.template( this.model.toJSON() ) );
				// Show/Hide Preview Link image button.
				if (
					'undefined' !== typeof this.model.get( 'link_swap_image_button' ) &&
					1 === this.model.get( 'link_swap_image_button' )
				) {
					this.displayNextPrevButtonView();
				}

				// if link embed is used then add class to container.
				if ( this.model.get( 'link_embed' ) ) {

					// support for instgram embed after ajax.
					if ( ! _.isUndefined( window.instgrm ) ) {
						window.instgrm.Embeds.process();
					}

					// support for facebook embed after ajax.
					if ( ! _.isUndefined( window.FB ) && ! _.isUndefined( window.FB.XFBML ) ) {
						window.FB.XFBML.parse( this.el );
					}

					this.$el.addClass( 'activity-post-form-link-wp-embed' );
				} else {
					this.$el.removeClass( 'activity-post-form-link-wp-embed' );
				}
				return this;
			},

			prev: function () {
				var imageIndex = this.model.get( 'link_image_index' );
				if ( imageIndex > 0 ) {
					this.model.set( 'link_image_index', imageIndex - 1 );
				}
			},

			next: function () {
				var imageIndex = this.model.get( 'link_image_index' );
				var images     = this.model.get( 'link_images' );
				if ( imageIndex < images.length - 1 ) {
					this.model.link_image_index++;
					this.model.set( 'link_image_index', imageIndex + 1 );
				}
			},

			open: function ( e ) {
				e.preventDefault();
				this.model.set( 'link_scrapping', true );
				this.$el.addClass( 'open' );
			},

			close: function ( e ) {
				e.preventDefault();
				this.model.set(
					{
						link_images: [],
						link_image_index: 0,
						link_image_index_save: '0',
					}
				);
			},

			destroy: function ( e ) {
				if ( ! _.isUndefined( e ) ) {
					e.preventDefault();
				}
				// Set default values.
				this.model.set(
					{
						link_success: false,
						link_error: false,
						link_error_msg: '',
						link_scrapping: false,
						link_images: [],
						link_image_index: 0,
						link_title: '',
						link_description: '',
						link_url: '',
						link_embed: false,
						link_swap_image_button: 0,
						link_image_index_save: '0',
					}
				);
				document.removeEventListener( 'activity_link_preview_open', this.open.bind( this ) );
				document.removeEventListener( 'activity_link_preview_close', this.destroy.bind( this ) );

				$( '#bb-rl-whats-new' ).removeData( 'activity-url-preview' );
				$( '#bb-rl-whats-new-attachments' ).addClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
			},

			displayPrevNextButton: function ( e ) {
				e.preventDefault();
				this.model.set( 'link_swap_image_button', 1 );
				this.displayNextPrevButtonView();
			},

			displayNextPrevButtonView: function () {
				$( '#activity-url-prevPicButton' ).show();
				$( '#activity-url-nextPicButton' ).show();
				$( '#activity-link-preview-select-image' ).show();
				$( '#icon-exchange' ).hide();
				$( '#activity-link-preview-remove-image' ).hide();
			},

			selectImageForPreview: function ( e ) {
				e.preventDefault();
				var imageIndex = this.model.get( 'link_image_index' );
				this.model.set( 'link_image_index_save', imageIndex );
				$( '#icon-exchange' ).show();
				$( '#activity-link-preview-remove-image' ).show();
				$( '#activity-link-preview-select-image' ).hide();
				$( '#activity-url-prevPicButton' ).hide();
				$( '#activity-url-nextPicButton' ).hide();
			}
		}
	);

	// Activity gif selector.
	bp.Views.ActivityAttachedGifPreview = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-attached-gif-container',
			template: bp.template( 'activity-attached-gif' ),
			standalone: false,
			events: {
				'click .gif-image-remove': 'destroy'
			},

			initialize: function ( options ) {
				this.destroy = this.destroy.bind( this );

				// Check if standalone is provided in options and update the property.
				if ( options && options.standalone !== undefined ) {
					this.standalone = options.standalone;
				}

				this.listenTo( this.model, 'change', this.render );
				this.listenTo( Backbone, 'activity_gif_close', this.destroy );
			},

			render: function () {
				this.$el.html( this.template( this.model.toJSON() ) );

				var gifData = this.model.get( 'gif_data' );
				if ( ! _.isEmpty( gifData ) ) {
					this.el.style.backgroundImage = 'url(' + gifData.images.fixed_width.url + ')';
					this.el.style.backgroundSize  = 'contain';
					this.el.style.minHeight       = gifData.images.original.height + 'px';
					this.el.style.width           = gifData.images.original.width + 'px';
					$( '#bb-rl-whats-new-attachments' ).removeClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).addClass( 'focus-in--attm' );

					if ( ! _.isUndefined( bp.draft_activity.data.gif_data ) && bp.draft_activity.data.gif_data.id !== gifData.id ) {
						bp.draft_content_changed = true;
					} else if ( _.isUndefined( bp.draft_activity.data.gif_data ) ) {
						bp.draft_content_changed = true;
					}
				}

				return this;
			},

			destroy: function ( event ) {
				var old_gif_data = this.model.get( 'gif_data' );

				this.model.set( 'gif_data', {} );
				if ( $( '#message-feedback' ).hasClass( 'noMediaError' ) ) {
					this.model.unset( 'errors' );
				}
				this.el.style.backgroundImage = '';
				this.el.style.backgroundSize  = '';
				this.el.style.minHeight       = '0px';
				this.el.style.width           = '0px';
				$( '#bb-rl-whats-new-attachments' ).addClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).removeClass( 'focus-in--attm' );
				var tool_box = this.$el.parents( '#bb-rl-whats-new-form' );
				this.enableButtonsInToolBox(
					tool_box,
					[
					'#bb-rl-activity-document-button',
					'#bb-rl-activity-media-button',
					'#bb-rl-activity-video-button',
					'#bb-rl-activity-gif-button'
					]
				);

				if ( this.standalone ) {
					this.$el.closest( '.screen-content, .elementor-widget-container, .buddypress-wrap' ).find( '#bb-rl-activity-modal .ac-form' ).removeClass( 'has-gif' );
				} else {
					this.$el.closest( '.ac-form' ).removeClass( 'has-gif' );
				}

				var tool_box_comment = this.$el.parents( '.bb-rl-ac-form-container' );
				this.enableButtonsInToolBox(
					tool_box_comment,
					[
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-media-button',
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-document-button',
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-video-button',
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-gif-button'
					]
				);

				if ( tool_box_comment.find( '.ac-textarea' ).children( '.ac-input' ).length > 0 ) {
					var $activity_comment_content = tool_box_comment.find( '.ac-textarea' ).children( '.ac-input' ).html();

					var content = $.trim( $activity_comment_content.replace( /<div>/gi, '\n' ).replace( /<\/div>/gi, '' ) );
					content     = content.replace( /&nbsp;/g, ' ' );

					var content_text = tool_box_comment.find( '.ac-textarea' ).children( '.ac-input' ).text().trim();
					if ( content_text !== '' || content.indexOf( 'emojioneemoji' ) >= 0 ) {
						$( tool_box_comment ).closest( 'form' ).addClass( 'has-content' );
					} else {
						$( tool_box_comment ).closest( 'form' ).removeClass( 'has-content' );
					}
				}

				if ( ! _.isUndefined( event ) && ! _.isEmpty( old_gif_data ) && _.isEmpty( this.model.get( 'gif_data' ) ) ) {
					bp.draft_content_changed = true;
				}
			},

			enableButtonsInToolBox: function ( toolBox, selectors ) {
				selectors.forEach(
					function ( selector ) {
						var button = toolBox.find( selector );
						if ( button.length ) {
								button.parents( '.bb-rl-post-elements-buttons-item' ).removeClass( 'disable no-click' );
								button.removeClass( 'open' );
						}
					}
				);
			}
		}
	);

	// Gif search dropdown.
	bp.Views.GifMediaSearchDropdown = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-attached-gif-container',
			template: bp.template( 'gif-media-search-dropdown' ),
			total_count: 0,
			offset: 0,
			limit: 20,
			q: null,
			requests: [],
			standalone: false,
			events: {
				'keydown .search-query-input': 'search',
				'click .found-media-item': 'select'
			},

			initialize: function ( options ) {
				this.select = this.select.bind( this );

				// Check if standalone is provided in options and update the property.
				if ( options && options.standalone !== undefined ) {
					this.standalone = options.standalone;
				}

				this.options = options || {};
				// The GIPHY library ships with BuddyBoss Add-ons. Without it the view still keeps
				// an attached GIF (activity and comment edits) but cannot search.
				this.giphy   = 'undefined' !== typeof window.Giphy ? new window.Giphy( bbRlMedia.gif_api_key ) : null;

				this.gifDataItems = new bp.Collections.GifDatas();
				this.listenTo( this.gifDataItems, 'add', this.addOne );
				this.listenTo( this.gifDataItems, 'reset', this.addAll );

				document.addEventListener( 'scroll', _.bind( this.loadMore, this ), true );

			},

			render: function () {
				this.$el.html( this.template( this.model.toJSON() ) );
				this.$gifResultItem = this.$el.find( '.gif-search-results-list' );
				this.loadTrending();
				return this;
			},

			search: function ( e ) {

				// Prevent search dropdown from closing with an enter key.
				if ( e.key === 'Enter' || e.keyCode === 13 ) {
					e.preventDefault();
					return false;
				}

				var self = this;

				if ( this.Timeout != null ) {
					clearTimeout( this.Timeout );
				}

				if ( '' === e.target.value ) {
					this.loadTrending();
					return;
				}

				this.Timeout = setTimeout(
					function () {
						this.Timeout = null;
						self.searchGif( e.target.value );
					},
					1000
				);

			},

			searchGif: function ( q ) {
				if ( ! this.giphy ) {
					return;
				}

				var self    = this;
				self.q      = q;
				self.offset = 0;

				self.clearRequests();
				self.el.classList.add( 'loading' );
				this.$el.find( '.gif-no-results' ).removeClass( 'show' );
				this.$el.find( '.gif-no-connection' ).removeClass( 'show' );

				var request = self.giphy.search(
					{
						q: q,
						offset: self.offset,
						fmt: 'json',
						limit: this.limit
					},
					function ( response ) {
						if ( undefined !== response.data.length && 0 === response.data.length ) {
							$( self.el ).find( '.gif-no-results' ).addClass( 'show' );
						}
						if ( undefined !== response.meta.status && 200 !== response.meta.status ) {
							$( self.el ).find( '.gif-no-connection' ).addClass( 'show' );
						}
						self.gifDataItems.reset( response.data );
						self.total_count = response.pagination.total_count;
						self.el.classList.remove( 'loading' );
					},
					function () {
						$( self.el ).find( '.gif-no-connection' ).addClass( 'show' );
					}
				);

				self.requests.push( request );
				self.offset = self.offset + self.limit;
			},

			select: function ( e ) {
				e.preventDefault();
				this.$el.parent().removeClass( 'open' );
				var model = this.gifDataItems.findWhere( { id: e.currentTarget.dataset.id } );
				this.model.set( 'gif_data', model.attributes );

				var toolBox = this.$el.parents( '#bb-rl-whats-new-form' );
				// Disable buttons in the main form.
				this.disableButtonsInToolBox(
					toolBox,
					[
					'#bb-rl-activity-document-button',
					'#bb-rl-activity-media-button',
					'#bb-rl-activity-video-button'
					]
				);

				var toolBoxComment = this.$el.parents( '.bb-rl-ac-reply-content' );
				this.disableButtonsInToolBox(
					toolBoxComment,
					[
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-media-button',
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-document-button',
					'.bb-rl-ac-reply-toolbar .bb-rl-ac-reply-video-button'
					]
				);

				var whatNewForm = this.$el.closest( '#bb-rl-whats-new-form' );

				if ( this.standalone ) {
					this.$el.closest( '.screen-content, .elementor-widget-container, .bb-rl-wrap, .buddypress-wrap' ).find( '#bb-rl-activity-modal .ac-form' ).addClass( 'has-gif' );
				} else {
					this.$el.closest( '.ac-form' ).addClass( 'has-gif' );
				}

				var whatNewScroll = whatNewForm.find( '.bb-rl-whats-new-scroll-view' );
				if ( whatNewScroll.length > 0 ) {
					whatNewScroll.stop().animate(
						{
							scrollTop: whatNewScroll[0].scrollHeight
						},
						300
					);
				}

				e.stopPropagation();
			},

			// Add a single GifDataItem to the list by creating a view for it, and
			// appending its element to the `<ul>`.
			addOne: function ( data ) {
				var view = new bp.Views.GifDataItem( { model: data } );
				this.$gifResultItem.append( view.render().el );
			},

			// Add all items in the **GifDataItem** collection at once.
			addAll: function () {
				this.$gifResultItem.html( '' );
				this.gifDataItems.each( this.addOne, this );
			},

			loadTrending: function () {
				if ( ! this.giphy ) {
					return;
				}

				var self    = this;
				self.offset = 0;
				self.q      = null;

				self.clearRequests();
				self.el.classList.add( 'loading' );

				var request = self.giphy.trending(
					{
						offset: self.offset,
						fmt: 'json',
						limit: this.limit
					},
					function ( response ) {
						self.gifDataItems.reset( response.data );
						self.total_count = response.pagination.total_count;
						self.el.classList.remove( 'loading' );
					}
				);

				self.requests.push( request );
				self.offset = self.offset + self.limit;
			},

			loadMore: function ( event ) {
				if ( 'gif-search-results' === event.target.id ) { // or any other filtering condition.
					var el = event.target;
					if ( el.scrollTop + el.offsetHeight >= el.scrollHeight && ! el.classList.contains( 'loading' ) ) {
						if ( this.total_count > 0 && this.offset <= this.total_count ) {
							var self   = this,
								params = {
									offset: self.offset,
									fmt   : 'json',
									limit : self.limit
							};

							self.el.classList.add( 'loading' );
							var request;
							if ( _.isNull( self.q ) ) {
								request = self.giphy.trending( params, _.bind( self.loadMoreResponse, self ) );
							} else {
								request = self.giphy.search( _.extend( { q: self.q }, params ), _.bind( self.loadMoreResponse, self ) );
							}

							self.requests.push( request );
							this.offset = this.offset + this.limit;
						}
					}
				}
			},

			clearRequests: function () {
				this.gifDataItems.reset();
				var requestLength = this.requests.length;
				for ( var i = 0; i < requestLength; i++ ) {
					this.requests[ i ].abort();
				}

				this.requests = [];
			},

			loadMoreResponse: function ( response ) {
				this.el.classList.remove( 'loading' );
				this.gifDataItems.add( response.data );
			},

			disableButtonsInToolBox: function ( toolBox, selectors ) {
				selectors.forEach(
					function ( selector ) {
						var button = toolBox.find( selector );
						if ( button.length ) {
								button.parents( '.bb-rl-post-elements-buttons-item' ).addClass( 'disable' );
						}
					}
				);
			}
		}
	);

	// Gif search dropdown single item.
	bp.Views.GifDataItem = bp.View.extend(
		{
			tagName: 'li',
			template: wp.template( 'gif-result-item' ),
			initialize: function () {
				this.listenTo( this.model, 'change', this.render );
				this.listenTo( this.model, 'destroy', this.remove );

				window.addEventListener( 'resize', this.render.bind( this ) );
			},

			render: function () {
				var bgNo           = Math.floor( Math.random() * ( 6 - 1 + 1 ) ) + 1,
					images         = this.model.get( 'images' ),
					strictWidth    = window.innerWidth > 768 ? 140 : 130,
					originalWidth  = images.original.width,
					originalHeight = images.original.height,
					relativeHeight = ( strictWidth * originalHeight ) / originalWidth;

				this.$el.html( this.template( this.model.toJSON() ) );
				this.el.classList.add( 'bg' + bgNo );
				this.el.style.height = relativeHeight + 'px';

				return this;
			}

		}
	);

	// Regular input.
	bp.Views.ActivityInput = bp.View.extend(
		{
			tagName: 'input',
			attributes: {
				type: 'text'
			},

			initialize: function () {
				if ( ! _.isObject( this.options ) ) {
					return;
				}

				_.each(
					this.options,
					function ( value, key ) {
						this.$el.prop( key, value );
					},
					this
				);

				this.listenTo( this.model, 'change:link_loading', this.onLinkScrapping );
			},

			onLinkScrapping: function () {
				this.$el.prop( 'disabled', false );
			}
		}
	);

	// The content of the activity.
	bp.Views.WhatsNew = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-suggestions',
			id: 'bb-rl-whats-new',
			events: {
				'paste': 'handlePaste',
				'keyup': 'handleKeyUp',
				'click': 'handleClick'
			},
			attributes: {
				name: 'whats-new',
				cols: '50',
				rows: '4',
				placeholder: bbRlActivity.strings.whatsnewPlaceholder,
				'aria-label': bbRlActivity.strings.whatsnewLabel,
				contenteditable: true,
				autocorrect: 'off',
				'data-suggestions-group-id': ! _.isUndefined( bbRlActivity.params.object ) && 'group' === bbRlActivity.params.object ? bbRlActivity.params.item_id : false,
			},
			loadURLAjax: null,
			loadedURLs: [],

			initialize: function () {
				this.on( 'ready', this.adjustContent, this );
				this.on( 'ready', this.activateTinyMce, this );
				this.options.activity.on( 'change:content change:post_title', this.resetContent, this );
				this.linkTimeout = null;
			},

			adjustContent: function () {

				// First adjust layout.
				this.$el.css(
					{
						resize: 'none',
						height: '50px'
					}
				);

				// Check for mention.
				var mention = bp.Nouveau.getLinkParams( null, 'r' ) || null;

				if ( ! _.isNull( mention ) ) {
					this.$el.text( '@' + _.escape( mention ) + ' ' );
					this.$el.focus();
				}
			},

			resetContent: function ( activity ) {
				if ( _.isUndefined( activity ) ) {
					return;
				}

				this.$el.html( activity.get( 'content' ) );
				this.$el.closest( '#bb-rl-whats-new-content' ).find( '#bb-rl-whats-new-title' ).val( activity.get( 'title' ) );
			},

			handlePaste: function () {
				// trigger keyup event of this view to handle changes.
				this.$el.trigger( 'keyup' );
			},

			handleKeyUp: function () {
				var self = this;

				if ( ! _.isUndefined( bbRlActivity.params.link_preview ) ) {
					if ( this.linkTimeout != null ) {
						clearTimeout( this.linkTimeout );
					}

					this.linkTimeout = setTimeout(
						function () {
							this.linkTimeout = null;
							self.scrapURL( window.activity_editor.getContent() );
						},
						500
					);
				}

				this.saveCaretPosition();

				var scrollView   = this.$el.closest( '.bb-rl-whats-new-scroll-view' ),
					scrollHeight = scrollView.prop( 'scrollHeight' ),
					clientHeight = scrollView.prop( 'clientHeight' ),
					form         = this.$el.closest( '#bb-rl-whats-new-form' );
				if ( scrollHeight > clientHeight ) {
					form.addClass( 'focus-in--scroll' );
				} else {
					form.removeClass( 'focus-in--scroll' );
				}
			},

			handleClick: function () {
				this.saveCaretPosition();
			},

			saveCaretPosition: function () {
				if ( window.getSelection && document.createRange ) {
					var sel = window.getSelection && window.getSelection();
					if ( sel && sel.rangeCount > 0 ) {
						window.activityCaretPosition = sel.getRangeAt( 0 );
					}
				} else {
					window.activityCaretPosition = document.selection.createRange();
				}
			},

			scrapURL: function ( urlText ) {
				var urlString            = '',
					activity_URL_preview = this.$el.closest( '#bb-rl-whats-new' ).data( 'activity-url-preview' );

				if ( urlText === null && activity_URL_preview === undefined ) {
					return;
				}

				// Create a DOM parser.
				var parser         = new DOMParser(),
					doc            = parser.parseFromString( urlText, 'text/html' ),
					anchorElements = doc.querySelectorAll( 'a.bp-suggestions-mention' ); // Exclude the mention links from the urlText.
				anchorElements.forEach(
					function ( anchor ) {
						anchor.remove();
					}
				);

				// parse html now to get the url.
				urlText = doc.body.innerHTML;

				if ( urlText.indexOf( '<img' ) >= 0 ) {
					urlText = urlText.replace( /<img .*?>/g, '' );
				}

				if ( urlText.indexOf( 'http://' ) >= 0 ) {
					urlString = this.getURL( 'http://', urlText );
				} else if ( urlText.indexOf( 'https://' ) >= 0 ) {
					urlString = this.getURL( 'https://', urlText );
				} else if ( urlText.indexOf( 'www.' ) >= 0 ) {
					urlString = this.getURL( 'www', urlText );

					// The content has no scheme here, so keep the one of the preview this post already has.
					if (
						'string' === typeof activity_URL_preview &&
						'' !== urlString &&
						activity_URL_preview.replace( /^https?:\/\//i, '' ) === urlString.replace( /^https?:\/\//i, '' )
					) {
						urlString = activity_URL_preview;
					}
				}

				if ( urlString !== '' ) {
					// check if the url of any of the excluded video oembeds.
					var url_a    = document.createElement( 'a' );
					url_a.href   = urlString;
					var hostname = url_a.hostname;
					if ( bbRlActivity.params.excluded_hosts.indexOf( hostname ) !== -1 ) {
						urlString = '';
					}
				}

				if ( '' !== urlString ) {
					this.loadURLPreview( urlString );
				} else if ( activity_URL_preview !== undefined ) {
					this.loadURLPreview( activity_URL_preview );
				}
			},

			getURL: function ( prefix, urlText ) {
				var urlString   = '';
				urlText         = urlText.replace( /&nbsp;/g, '' );
				var startIndex  = urlText.indexOf( prefix ),
					responseUrl = '',
					noScheme    = 'www' === prefix;

				if ( ! _.isUndefined( $( $.parseHTML( urlText ) ).attr( 'href' ) ) ) {
					urlString = $( urlText ).attr( 'href' );
				} else {
					var urlTextLength = urlText.length;
					var quoted        = '"' === urlText[ startIndex - 1 ] || urlText.lastIndexOf( '<', startIndex ) > urlText.lastIndexOf( '>', startIndex );
					for ( var i = startIndex; i < urlTextLength; i++ ) {
						if (
							urlText[ i ] === ' ' ||
							urlText[ i ] === '\n' ||
							// Inside a tag, or when the address opens after a quote, a bare quote ends it. Otherwise a typed quote is part of the address (?q="foo").
							( urlText[ i ] === '"' && ( quoted || urlText[ i + 1 ] === '>' ) ) ||
							( urlText[ i ] === '<' && urlText[ i + 1 ] === 'b' && urlText[ i + 2 ] === 'r' )
						) {
							break;
						} else {
							urlString += urlText[ i ];
						}
					}
					if ( prefix === 'www' ) {
						prefix    = 'http://';
						urlString = prefix + urlString;
					}
				}

				var div       = document.createElement( 'div' );
				div.innerHTML = urlString;
				var elements  = div.getElementsByTagName( '*' );

				while ( elements[ 0 ] ) {
					elements[ 0 ].parentNode.removeChild( elements[ 0 ] );
				}

				// The address as text ("&", not "&amp;").
				responseUrl = div.textContent;

				// A link that lost its scheme on save also gained a stray quote at either end. An address
				// with a scheme keeps a quote typed at its end (?q="phrase").
				if ( noScheme ) {
					responseUrl = responseUrl.replace( /^"+|"+$/g, '' );
				}

				return responseUrl;
			},

			loadURLPreview: function ( url ) {
				var self   = this,
					regexp = /^(http:\/\/www\.|https:\/\/www\.|http:\/\/|https:\/\/)?[a-z0-9]+([\-\.]{1}[a-z0-9]+)*\.[a-z]{2,24}(:[0-9]{1,5})?(\/.*)?$/i;
				url        = $.trim( url );
				if ( regexp.test( url ) ) {
					if ( ( ! _.isUndefined( self.options.activity.get( 'link_success' ) ) && true === self.options.activity.get( 'link_success' ) ) && self.options.activity.get( 'link_url' ) === url ) {
						return false;
					}

					if ( url.includes( window.location.hostname ) && ( url.includes( 'download_document_file' ) || url.includes( 'download_media_file' ) || url.includes( 'download_video_file' ) ) ) {
						return false;
					}

					var urlResponse = false;
					if ( self.loadedURLs.length ) {
						$.each(
							self.loadedURLs,
							function ( index, urlObj ) {
								if ( urlObj.url === url ) {
									urlResponse = urlObj.response;
									return false;
								}
							}
						);
					}

					if ( self.loadURLAjax != null ) {
						self.loadURLAjax.abort();
					}

					self.options.activity.set(
						{
							link_scrapping: true,
							link_loading: true,
							link_error: false,
							link_url: url,
							link_embed: false
						}
					);

					if ( ! urlResponse ) {
						self.loadURLAjax = bp.ajax.send(
							'bp_activity_parse_url',
							{
								data: { url: url },
								// End a slow request with the same error instead of an endless loader.
								timeout: BP_Nouveau.link_preview_timeout
							}
						).always(
							function ( response, textStatus ) {
								// A failed request passes the jqXHR here, not the parsed preview data.
								if ( ! _.isObject( response ) || ! _.isUndefined( response.readyState ) ) {

									// A newer request replaced this one.
									if ( 'abort' === textStatus ) {
										return;
									}

									response = { error: BP_Nouveau.link_preview_error };
								}

								self.setURLResponse( response, url );
							}
						);
					} else {
						self.setURLResponse( urlResponse, url );
					}
				}
			},

			setURLResponse: function ( response, url ) {
				var self = this;

				self.options.activity.set( 'link_loading', false );

				if ( response.title === '' && response.images === '' ) {
					self.options.activity.set( 'link_scrapping', false );
					return;
				}

				if ( response.error === '' ) {
					var urlImages = response.images;
					if (
						true === self.options.activity.get( 'edit_activity' ) && 'undefined' === typeof self.options.activity.get( 'link_image_index_save' ) && '' === self.options.activity.get( 'link_image_index_save' )
					) {
						urlImages = '';
					}
					var urlImagesIndex = '';
					if ( '' !== self.options.activity.get( 'link_image_index' ) ) {
						urlImagesIndex = parseInt( self.options.activity.get( 'link_image_index' ) );
					}

					var prev_activity_preview_url = this.$el.closest( '#bb-rl-whats-new' ).data( 'activity-url-preview' ),
						link_image_index_save     = self.options.activity.get( 'link_image_index_save' );
					// A draft saved by an older version holds this address as HTML ("&amp;"); the requested one holds "&".
					var same_preview_url = 'string' === typeof prev_activity_preview_url && prev_activity_preview_url.replace( /&amp;/g, '&' ) === url;
					if ( '' !== prev_activity_preview_url && prev_activity_preview_url !== url && ! same_preview_url ) {

						// Reset older preview data.
						urlImagesIndex        = 0;
						link_image_index_save = 0;
						this.$el.closest( '#bb-rl-whats-new' ).data( 'activity-url-preview', url );

					}
					self.options.activity.set(
						{
							link_success: true,
							link_title: ! _.isUndefined( response.title ) ? response.title : '',
							link_description: ! _.isUndefined( response.description ) ? response.description : '',
							link_images: urlImages,
							link_image_index: urlImagesIndex,
							link_image_index_save: link_image_index_save,
							link_embed: ! _.isUndefined( response.wp_embed ) && response.wp_embed
						}
					);

					var $whatsNewAttachments = $( '#bb-rl-whats-new-attachments' );
					$whatsNewAttachments.removeClass( 'empty' ).closest( '#bb-rl-whats-new-form' ).addClass( 'focus-in--attm' );

					if ( $whatsNewAttachments.hasClass( 'activity-video-preview' ) ) {
						$whatsNewAttachments.removeClass( 'activity-video-preview' );
					}

					if ( $whatsNewAttachments.hasClass( 'activity-link-preview' ) ) {
						$whatsNewAttachments.removeClass( 'activity-link-preview' );
					}

					if ( $( '.bb-rl-activity-media-container' ).length ) {
						if ( ( 'undefined' !== typeof response.description && response.description.indexOf( 'iframe' ) > -1 ) || ( ! _.isUndefined( response.wp_embed ) && response.wp_embed ) ) {
							$whatsNewAttachments.addClass( 'activity-video-preview' );
						} else {
							$whatsNewAttachments.addClass( 'activity-link-preview' );
						}
					}

					self.loadedURLs.push( { 'url': url, 'response': response } );

				} else {
					self.options.activity.set(
						{
							link_success: false,
							link_error: true,
							link_error_msg: response.error
						}
					);
				}
			},
			activateTinyMce: function () {

				if ( ! _.isUndefined( window.MediumEditor ) ) {
					var $whatsNew = $( '#bb-rl-whats-new' );
					$whatsNew.each(
						function () {
							var $this           = $( this ),
								whatsnewcontent = $this.closest( '#bb-rl-whats-new-form' ).find( '.bb-rl-editor-toolbar__medium' )[ 0 ];

							if ( ! $( this ).closest( '.edit-activity-modal-body' ).length ) {

								window.activity_editor = new window.MediumEditor(
									$this,
									{
										placeholder: {
											text: '',
											hideOnClick: true
										},
										toolbar: {
											buttons: bbGetActivityEditorToolbarButtons(),
											relativeContainer: whatsnewcontent,
											static: true,
											updateOnEmptySelection: true
										},
										paste: {
											forcePlainText: false,
											cleanPastedHTML: true,
											preCleanReplacements: bp.Nouveau.Activity.postForm.tablePasteReplacements(),
											cleanReplacements: [
												[ new RegExp( /<div/gi ), '<p' ],
												[ new RegExp( /<\/div/gi ), '</p' ],
												[ new RegExp( /<h[1256]/gi ), '<b' ],
												[ new RegExp( /<\/h[1256]/gi ), '</b' ],
											],
											cleanAttrs: [ 'class', 'style', 'dir', 'id' ],
											cleanTags: [ 'meta', 'div', 'main', 'section', 'article', 'aside', 'button', 'svg', 'canvas', 'figure', 'input', 'textarea', 'select', 'label', 'form', 'table', 'thead', 'tfooter', 'colgroup', 'col', 'tr', 'td', 'th', 'dl', 'dd', 'center', 'caption', 'nav', 'img' ],
											unwrapTags: []
										},
										imageDragging: false,
										anchor: {
											placeholderText: bbRlPlaceholderText,
											linkValidation: true
										}
									}
								);

								window.activity_editor.subscribe(
									'editablePaste',
									function ( e ) {
										setTimeout(
											function () {
												// Wrap all target <li> elements in a single <ul>.
												var targetLiElements = $( e.target ).find( 'li' ).filter(
													function () {
														return ! $( this ).parent().is( 'ul' ) && ! $( this ).parent().is( 'ol' );
													}
												);
												if (targetLiElements.length > 0) {
													targetLiElements.wrapAll( '<ul></ul>' );
												}
											},
											0
										);
									}
								);
							}
						}
					);

					$( document ).on(
						'keyup',
						'.bb-rl-activity-form .medium-editor-toolbar-input',
						function ( event ) {

							var URL = event.target.value;

							if ( bp.Nouveau.isURL( URL ) ) {
								$( event.target ).removeClass( 'isNotValid' ).addClass( 'isValid' );
							} else {
								$( event.target ).removeClass( 'isValid' ).addClass( 'isNotValid' );
							}

						}
					);

					// check for mentions in the url, if set any then focus to editor.
					var mention = bp.Nouveau.getLinkParams( null, 'r' ) || null;

					// Check for mention.
					if ( ! _.isNull( mention ) ) {
						$( '#message_content' ).focus();
					}

				} else if ( ! _.isUndefined( tinymce ) ) {
					tinymce.EditorManager.execCommand( 'mceAddEditor', true, 'bb-rl-whats-new' );
				}
			}
		}
	);

	bp.Views.WhatsNewPostIn = bp.View.extend(
		{
			tagName: 'select',
			id: 'bb-rl-whats-new-post-in',

			attributes: {
				name: 'whats-new-post-in',
				'aria-label': bbRlActivity.strings.whatsnewpostinLabel
			},

			events: {
				change: 'change'
			},

			keys: [],

			initialize: function () {
				this.model = new Backbone.Model();

				this.filters = this.options.filters || {};

				// Build <option> elements, sort by priority, and append to the select element.
				var $options = _.chain( this.filters ).map(
					function ( filter, value ) {
						return {
							el      : $( '<option></option>' ).val( value ).html( filter.text )[0],
							priority: filter.priority || 50
						};
					}
				).sortBy( 'priority' ).pluck( 'el' ).value();

				// Append the sorted options to the select element.
				this.$el.append( $options );
			},

			change: function () {
				var selectedValue = this.el.value,
					filter        = this.filters[ selectedValue ];

				if ( filter ) {
					this.model.set(
						{
							'selected'    : selectedValue,
							'placeholder' : filter.autocomplete_placeholder
						}
					);
				}
			}
		}
	);

	bp.Views.ActivityPrivacy = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-activity-post-form-privacy',
			template: bp.template( 'activity-post-form-privacy' ),

			initialize: function () {
				this.model = new bp.Models.Activity();
			},
		}
	);

	bp.Views.Item = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-activity-object',
			template: bp.template( 'activity-target-item' ),

			initialize: function () {
				if ( this.model.get( 'selected' ) ) {
					this.el.className += ' selected';
				}
			},

			events: {
				click: 'setObject'
			},

			setObject: function ( event ) {
				event.preventDefault();

				var whats_new_form = $( '#bb-rl-whats-new-form' );

				if ( true === this.model.get( 'selected' ) ) {
					this.model.unset( 'selected' );
				}

				whats_new_form.removeClass( 'bb-rl-focus-in--blank-group' );
				var $this = this;
				if (
					$this.model.hasOwnProperty( 'attributes' ) &&
					$this.model.attributes.hasOwnProperty( 'object_type' ) &&
					'group' === $this.model.attributes.object_type
				) {
					var previousSelected = _.find(
						this.model.collection.models,
						function ( model ) {
							return model !== $this.model && model.get( 'selected' );
						}
					);
					if ( previousSelected ) {
						previousSelected.set( 'selected', false );
					}
				}
				this.model.set( 'selected', true );

				var typeSupport     = $( '#bb-rl-whats-new-toolbar' ),
					types           = ['media', 'document', 'video'],
					modelAttributes = this.model.attributes;
				types.forEach(
					function ( type ) {
						var groupType  = 'group_' + type,
							changeType = type;
						if ( 'undefined' !== typeof modelAttributes[ groupType ] && false === modelAttributes[ groupType ] ) {
							var dropzone = bp.Nouveau.Activity.postForm.dropzone;

							if ( ! dropzone || 'bb-rl-activity-post-' + type + '-uploader' === dropzone.element.id ) {
								typeSupport.find( '.bb-rl-post-' + changeType + '.bb-rl-' + type + '-support' ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
								Backbone.trigger( 'activity_' + type + '_close' );
							}
						} else {
							typeSupport.find( '.bb-rl-post-' + changeType + '.bb-rl-' + type + '-support' ).removeClass( 'bb-rl-' + type + '-support-hide' );
						}
					}
				);
			},
		}
	);

	bp.Views.AutoComplete = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-post-in-box-items',
			ac_req: false,

			events: {
				keyup: 'autoComplete'
			},

			initialize: function () {
				var autocomplete = new bp.Views.ActivityInput(
					{
						type: 'text',
						id: 'activity-autocomplete',
						placeholder: this.options.placeholder || ''
					}
				).render();

				this.$el.html( autocomplete.$el );
				autocomplete.$el.wrapAll( '<span class="activity-autocomplete-wrapper" />' ).after( '<span class="activity-autocomplete-clear"><i class="bb-icons-rl-x"></i></span>' );
				this.$el.append( '<div id="bb-rl-activity-group-ac-items"></div>' );

				this.$activityGroupAcItems = this.$el.find( '#bb-rl-activity-group-ac-items' );

				this.on( 'ready', this.setFocus, this );
				if ( 'group' === this.options.type ) {
					var default_group_ac_list_item = bbRlActivity.params.objects.group_list;
					if ( default_group_ac_list_item ) {
						this.collection.add( default_group_ac_list_item );
						_.each(
							this.collection.models,
							function ( item ) {
								this.addItemView( item );
							},
							this
						);
					}

					var group_total_page = bbRlActivity.params.objects.group_total_page,
						group_count      = bbRlActivity.params.objects.group_count;
					if ( group_total_page > 1 && group_count > this.collection.models.length ) {
						var $this = this;
						this.$activityGroupAcItems.addClass( 'group_scrolling load_more_data' );
						var $scrollable = this.$activityGroupAcItems,
							currentPage = 1;
						$scrollable.on(
							'scroll',
							function () {
								window.acScrollPosition = $scrollable.scrollTop();
								if ( $this.$activityGroupAcItems.hasClass( 'load_more_data' ) ) {
									currentPage++;
									if ( currentPage > group_total_page ) {
										$this.$activityGroupAcItems.removeClass( 'load_more_data' );
										currentPage = 1;
										return false;
									} else {
										$this.loadMoreData( $this, currentPage );
									}
								}
							}
						);
					}
				}
				this.collection.on( 'add', this.addItemView, this );
				this.collection.on( 'reset', this.cleanView, this );
			},

			setFocus: function () {
				this.$el.find( '#activity-autocomplete' ).focus();
				// After select any group it will scroll to a particular selected group.
				if ( $( '#bb-rl-activity-group-ac-items .bb-rl-activity-object' ).length ) {
					var activityGroupAcItems = $( '#bb-rl-activity-group-ac-items' );
					$( '.bb-rl-activity-object' ).each(
						function () {
							if ( $( this ).hasClass( 'selected' ) ) {
									activityGroupAcItems.scrollTop( window.acScrollPosition );
									activityGroupAcItems.on(
										'scroll',
										function () {
											window.acScrollPosition = $( this ).scrollTop();
										}
									);
							}
						}
					);
				}
			},

			addItemView: function ( item ) {
				var group_ac_list_item = new bp.Views.Item( { model: item } );
				this.$activityGroupAcItems.append( group_ac_list_item.render().$el );
			},

			autoComplete: function () {
				var $this          = this,
					search         = $( '#activity-autocomplete' ).val(),
					whats_new_form = $this.$el.closest( '#bb-rl-whats-new-form' );

				if ( 0 === parseInt( search.length ) ) {
					this.autoCompleteCollectionData( $this, search );
					$this.$activityGroupAcItems.addClass( 'load_more_data' );
					$this.$el.removeClass( 'activity-is-autocomplete' );

					// Disable the privacy status submit button if groups search filter is cleared.
					whats_new_form.addClass( 'bb-rl-focus-in--blank-group' );
				} else {
					$this.$el.addClass( 'activity-is-autocomplete' );

					$( '#bb-rl-whats-new-post-in-box-items .activity-autocomplete-clear' ).on(
						'click',
						function () {
							$( '#activity-autocomplete' ).val( '' ).keyup();

							// Disable the privacy status submit button if groups search filter is cleared.
							whats_new_form.addClass( 'bb-rl-focus-in--blank-group' );
						}
					);
				}

				if ( 2 > search.length ) {
					return;
				}

				this.autoCompleteCollectionData( $this, search );
			},

			autoCompleteCollectionData: function ( $this, search ) {
				// Reset the collection before starting a new search.
				this.collection.reset();

				if ( this.ac_req ) {
					this.ac_req.abort();
				}

				var $elem = this.$activityGroupAcItems;
				if ( 'group' === this.options.type ) {
					$elem.html( '<div class="groups-selection groups-selection--finding"><i class="bb-rl-loader"></i><span class="groups-selection__label">' + bbRlActivity.params.objects.group.finding_group_placeholder + '</span></div>' );
					$elem.addClass( 'group_scrolling--revive' );
				} else {
					$elem.html( '<i class="dashicons dashicons-update animate-spin"></i>' );
				}

				var attrData = {
					type: this.options.type,
					nonce: bbRlNonce.activity
				};
				if ( '' !== search ) {
					attrData.search = search;
				}

				this.ac_req = this.collection.fetch(
					{
						data: attrData,
						success: _.bind( this.itemFetched, this, $this.options.type ),
						error: _.bind( this.itemFetched, this, $this.options.type ),
					}
				);
			},

			itemFetched: function ( optionType, items ) {
				if ( ! items.length ) {
					this.cleanView( optionType );
				}
				var $elem = this.$activityGroupAcItems;
				if ( 'group' === optionType ) {
					$elem.find( '.groups-selection--finding' ).remove();
					$elem.removeClass( 'group_scrolling--revive' );
				} else {
					$elem.find( 'i.dashicons' ).remove();
				}
			},

			cleanView: function ( optionType ) {
				var $elem = this.$activityGroupAcItems;
				if ( 'group' === optionType ) {
					$elem.html( '<span class="groups-selection groups-selection--no-groups">' + bbRlActivity.params.objects.group.no_groups_found + '</span>' );
				} else {
					$elem.html( '' );
				}
				_.each(
					this.views._views[''],
					function ( view ) {
						view.remove();
					}
				);
			},

			loadMoreData: function ( $this, currentPage ) {
				if ( ! this.$el.find( '#bb-rl-activity-group-ac-items .groups-selection--loading' ).length ) {
					this.$el.find( '#bb-rl-activity-group-ac-items .bb-rl-activity-object:last' ).after( '<div class="groups-selection groups-selection--loading"><i class="bb-rl-loader"></i><span class="groups-selection__label">' + bbRlActivity.params.objects.group.loading_group_placeholder + '</span></div>' );
				}
				var checkSucessData = false,
					fetchGroup      = new bp.Collections.fetchCollection();
				fetchGroup.fetch(
					{
						type: 'POST',
						data: {
							type: $this.options.type,
							nonce: bbRlNonce.activity,
							page: currentPage,
							action: 'bp_nouveau_get_activity_objects'
						},
						success: function ( collection, object ) {
							if ( true === object.success ) {
								$this.collection.add( object.data );
								$( '#bb-rl-activity-group-ac-items .groups-selection--loading' ).remove();
								checkSucessData = true;
							}
						},
					}
				);
				return checkSucessData;
			}
		}
	);

	bp.Views.UserStatusHuddle = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-user-status-huddle',
			className: 'bp-activity-huddle',

			initialize: function () {
				this.views.add( new bp.Views.CaseAvatar( { model: this.model } ) );
				this.views.add( new bp.Views.CaseHeading( { model: this.model } ) );
				this.views.add( new bp.Views.CasePrivacy( { model: this.model } ) );

				$( '#bb-rl-whats-new-heading, #bb-rl-whats-new-status' ).wrapAll( '<div class="bb-rl-activity-post-name-status" />' );
				setTimeout(
					function () {
						$( '.activity-singular #bb-rl-whats-new-heading, .activity-singular #bb-rl-whats-new-status, .activity-singular #activity-schedule-section' ).wrapAll( '<div class="bb-rl-activity-post-name-status" />' );
					},
					1000
				);
			},
		}
	);

	bp.Views.CaseAvatar = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-avatar',
			template: bp.template( 'activity-post-case-avatar' ),

			initialize: function () {
				this.model = new Backbone.Model(
					_.pick(
						bbRlActivity.params,
						[
							'user_id',
							'avatar_url',
							'avatar_width',
							'avatar_height',
							'avatar_alt',
							'user_domain',
							'user_display_name'
						]
					)
				);

				if ( this.model.has( 'avatar_url' ) ) {
					this.model.set( 'display_avatar', true );
				}
			}
		}
	);

	bp.Views.CaseHeading = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-heading',
			template: bp.template( 'activity-post-case-heading' ),

			initialize: function () {
				this.model = new Backbone.Model(
					_.pick(
						bbRlActivity.params,
						[
							'user_id',
							'avatar_url',
							'avatar_width',
							'avatar_height',
							'avatar_alt',
							'user_domain',
							'user_display_name'
						]
					)
				);

				if ( this.model.has( 'avatar_url' ) ) {
					this.model.set( 'display_avatar', true );
				}
			}
		}
	);

	bp.Views.CasePrivacy = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-status',
			template: bp.template( 'activity-post-case-privacy' ),
			events: {
				'click #bb-rl-activity-privacy-point': 'privacyTarget'
			},

			initialize: function () {
				this.listenTo( Backbone, 'privacy:updatestatus', this.updateStatus );
				this.model.on( 'change:privacy', this.render, this );
			},

			render: function () {
				this.$el.html( this.template( this.model.toJSON() ) );
				var whats_new_form = $( '#bb-rl-whats-new-form' );

				if ( ! _.isUndefined( bbRlActivity.params.object ) && 'group' === bbRlActivity.params.object ) {
					this.model.set(
						{
							item_name : bbRlActivity.params.item_name,
							privacy   : 'group'
						}
					);

					var group_name = bbRlActivity.params.item_name;
					whats_new_form.find( '.bb-rl-activity-privacy-status' ).text( group_name );

					var $privacy_point = this.$el.find( '#bb-rl-activity-privacy-point' );
					$privacy_point.removeClass().addClass( 'group bb-rl-activity-edit-group' );
					// Display image of the group.
					if ( bbRlActivity.params.group_avatar && false === bbRlActivity.params.group_avatar.includes( 'mystery-group' ) ) {
						$privacy_point.find( 'span.bb-rl-privacy-point-icon' ).removeClass( 'bb-rl-privacy-point-icon' ).addClass( 'group-bb-rl-privacy-point-icon' ).html( '<img src="' + bbRlActivity.params.group_avatar + '" alt="' + _.escape( group_name ) + '"/>' );
					} else {
						$privacy_point.find( 'span.group-bb-rl-privacy-point-icon img' ).remove();
						$privacy_point.find( 'span.group-bb-rl-privacy-point-icon' ).removeClass( 'group-bb-rl-privacy-point-icon' ).addClass( 'bb-rl-privacy-point-icon' );
					}

					// A share borrows the composer (suspendDraft()): the draft keeps its own group.
					if ( ! bp.draft_suspended ) {
						bp.draft_activity.data.item_id            = bbRlActivity.params.item_id;
						bp.draft_activity.data.group_name         = bbRlActivity.params.item_name;
						bp.draft_activity.data.group_image        = bbRlActivity.params.group_avatar;
						bp.draft_activity.data.item_name          = bbRlActivity.params.item_name;
						bp.draft_activity.data.privacy            = 'group';
						bp.draft_activity.data[ 'group-privacy' ] = 'bb-rl-item-opt-' + bbRlActivity.params.item_id;

						// Shedding store helper, not a raw setItem: a quota throw here
						// would abort the group-privacy update handler. Fully-qualified
						// because self/this is not the postForm object in this scope.
						bp.Nouveau.Activity.postForm.checkAndStoreDraftToLocalStorage( bp.draft_activity );
					}
				}

				if ( ! _.isUndefined( bp.draft_activity ) && '' !== bp.draft_activity.object && 'group' === bp.draft_activity.object && bp.draft_activity.data && '' !== bp.draft_activity.data ) {
					this.model.set(
						{
							item_name : bp.draft_activity.data.item_name,
							privacy   : 'group'
						}
					);

					whats_new_form.find( '.bb-rl-activity-privacy-status' ).text( bp.draft_activity.data.item_name );

					var $privacy_point_draft = this.$el.find( '#bb-rl-activity-privacy-point' );
					$privacy_point_draft.removeClass().addClass( 'group bb-rl-activity-edit-group' );
					// display image of the group.
					if ( bp.draft_activity.data.group_image && false === bp.draft_activity.data.group_image.includes( 'mystery-group' ) ) {
						$privacy_point_draft.find( 'span.bb-rl-privacy-point-icon' ).removeClass( 'bb-rl-privacy-point-icon' ).addClass( 'group-bb-rl-privacy-point-icon' ).html( '<img src="' + bp.draft_activity.data.group_image + '" alt="' + _.escape( bp.draft_activity.data.item_name ) + '"/>' );
					} else {
						$privacy_point_draft.find( 'span.group-bb-rl-privacy-point-icon img' ).remove();
						$privacy_point_draft.find( 'span.group-bb-rl-privacy-point-icon' ).removeClass( 'group-bb-rl-privacy-point-icon' ).addClass( 'bb-rl-privacy-point-icon' );
					}
				}

				return this;
			},

			updateStatus: function () {
				this.model.get( 'privacy' );
			},

			privacyTarget: function ( e ) {
				if ( this.$el.find( '#bb-rl-activity-privacy-point' ).hasClass( 'bb-rl-activity-edit-group' ) || ( ! _.isUndefined( bbRlActivity.params.object ) && 'group' === bbRlActivity.params.object ) || ! bp.privacyEditable ) {
					return false;
				}
				e.preventDefault();
				var whats_new_form = $( '#bb-rl-whats-new-form' );
				if ( whats_new_form.hasClass( 'bb-rl-focus-in--privacy' ) ) {
					whats_new_form.removeClass( 'bb-rl-focus-in--privacy' );
					$( '#bb-rl-activity-post-form-privacy' ).hide();
				} else {
					$( '#bb-rl-activity-post-form-privacy' ).show();
					whats_new_form.addClass( 'bb-rl-focus-in--privacy' );
					if ( whats_new_form.hasClass( 'bb-rl-activity-edit' ) ) {
						this.model.set( 'privacy', this.$el.closest( '#bb-rl-whats-new-form' ).find( '.bb-rl-activity-privacy__input:checked' ).val() );
					}

					if( whats_new_form.hasClass( 'bb-rl-focus-in--privacy' ) ) {
						$( '.bb-rl-activity-privacy-stage' ).css( 'margin-top', '-' + $( '.bb-rl-whats-new-scroll-view' ).scrollTop() + 'px' );
					}
				}
			}
		}
	);

	bp.Views.PrivacyStage = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-privacy-stage',
			className: 'bb-rl-activity-privacy-stage',
			events: {
				'click #bb-rl-privacy-status-submit': 'privacyStatusSubmit',
				'click #bb-rl-privacy-status-back': 'backPrivacySelector',
				'click #bb-rl-privacy-status-group-back': 'backGroupSelector',
				'click #bb-rl-whats-new-post-in-box-header .bb-rl-model-close-button': 'backGroupSelector',
				'click input.bb-rl-activity-privacy__input': 'privacySelector'
			},

			initialize: function () {
				if ( ( ! _.isUndefined( bbRlActivity.params.objects ) && 1 < _.keys( bbRlActivity.params.objects ).length ) || ( ! _.isUndefined( bbRlActivity.params.object ) && 'user' === bbRlActivity.params.object ) ) {
					var privacy_body = new bp.Views.PrivacyStageBody( { model: this.model } );
					this.views.add( privacy_body );

					if ( this.$el.find( '.bb-rl-whats-new-post-in-box--overlay' ).length === 0 ) {
						this.$el.find( '.bb-rl-privacy-status-form-body' ).append( '<div class="bb-rl-whats-new-post-in-box--overlay"></div>' );
					}
				}

				this.views.add( new bp.Views.PrivacyStageFooter( { model: this.model } ) );
			},

			privacyStatusSubmit: function ( e ) {
				e.preventDefault();

				var selected_privacy = this.$el.find( '.bb-rl-activity-privacy__input:checked' ).val();
				this.model.set(
					{
						privacy       : selected_privacy,
						privacy_modal : 'general'
					}
				);

				if ( ! _.isUndefined( bbRlMedia ) ) {
					bp.Nouveau.Activity.postForm.postGifProfile = new bp.Views.PostGifProfile( { model: this.model } );
				}

				var whats_new_form = $( '#bb-rl-whats-new-form' );
				whats_new_form.removeClass( 'bb-rl-focus-in--privacy bb-rl-focus-in--group' );

				Backbone.trigger( 'privacy:updatestatus' );

				var group_item_id = this.model.attributes.item_id;
				if ( 'group' === selected_privacy ) {
					var group_name = whats_new_form.find( '#bb-rl-item-opt-' + group_item_id ).data( 'title' );
					whats_new_form.find( '.bb-rl-activity-privacy-status' ).text( group_name );
					whats_new_form.find( '#bb-rl-activity-privacy-point' ).removeClass().addClass( selected_privacy );
					this.model.set(
						{
							item_name  : group_name,
							group_name : group_name
						}
					);
					// display image of the group.
					if ( this.model.attributes.group_image && false === this.model.attributes.group_image.includes( 'mystery-group' ) ) {
						whats_new_form.find( '#bb-rl-activity-privacy-point span.bb-rl-privacy-point-icon' ).removeClass( 'bb-rl-privacy-point-icon' ).addClass( 'group-bb-rl-privacy-point-icon' );
						whats_new_form.find( '#bb-rl-activity-privacy-point span.group-bb-rl-privacy-point-icon' ).html( '<img src="' + this.model.attributes.group_image + '" alt=""/>' );
					} else {
						whats_new_form.find( '#bb-rl-activity-privacy-point span.group-bb-rl-privacy-point-icon img' ).remove();
						whats_new_form.find( '#bb-rl-activity-privacy-point span.group-bb-rl-privacy-point-icon' ).removeClass( 'group-bb-rl-privacy-point-icon' ).addClass( 'bb-rl-privacy-point-icon' );
					}
					if ( ! _.isUndefined( bbRlMedia ) ) {
						bp.Nouveau.Activity.postForm.postGifGroup = new bp.Views.PostGifGroup( { model: this.model } );
					}

					// Check schedule post is allowed in this group or not.
					var schedule_allowed = whats_new_form.find( '#bb-rl-item-opt-' + group_item_id ).data( 'allow-schedule-post' );
					if ( ! _.isUndefined( schedule_allowed ) && 'enabled' === schedule_allowed ) {
						this.model.set( 'schedule_allowed', schedule_allowed );
						whats_new_form.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
						Backbone.trigger( 'cleanFeedBack' );
					} else if ( 'scheduled' === this.model.attributes.activity_action_type ) {
						// Reset the schedule data.
						this.model.set(
							{
								activity_action_type       : null,
								activity_schedule_date_raw : null,
								activity_schedule_date     : null,
								activity_schedule_time     : null,
								activity_schedule_meridiem : null,
								schedule_allowed           : 'disabled'
							}
						);
						whats_new_form.find( '.bb-schedule-post_dropdown_section' ).addClass( 'bp-hide' );

						// Show a Warning message.
						Backbone.trigger( 'onError', bbRlIsActivitySchedule.strings.notAllowScheduleWarning, 'error' );
					} else {
						this.model.set( 'schedule_allowed', 'disabled' );
						whats_new_form.find( '.bb-schedule-post_dropdown_section' ).addClass( 'bp-hide' );
					}

					// Check a poll is allowed in this group or not.
					var polls_allowed = whats_new_form.find( '#bb-rl-item-opt-' + group_item_id ).data( 'allow-polls' );
					if ( ! _.isUndefined( polls_allowed ) && 'enabled' === polls_allowed ) {
						this.model.set( 'polls_allowed', polls_allowed );
						whats_new_form.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
						Backbone.trigger( 'cleanFeedBack' );
					} else {
						this.model.set(
							{
								polls_allowed : 'disabled',
								poll          : {},
								poll_id       : '',
							}
						);
						whats_new_form.find( '.bb-post-poll-button' ).addClass( 'bp-hide' );
					}

					// Render topic selector for the group activity.
					if (
						! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
						BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics
					) {
						if (
							this.model.get( 'topics' ) &&
							this.model.get( 'topics' ).topic_lists
						) {
							if (
								!_.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_group_activity_topics ) &&
								BP_Nouveau.activity.params.topics.bb_is_enabled_group_activity_topics
							) {
								Backbone.trigger( 'topic:update', this.model.get( 'topics' ) );
							} else {
								Backbone.trigger( 'topic:update', {} );
							}
						}
					}
				} else {

					// Clear schedule post data when change privacy.
					if (
						! _.isUndefined( bbRlIsActivitySchedule ) &&
						! _.isUndefined( bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
						true === bbRlIsActivitySchedule.params.can_schedule_in_feed
					) {
						whats_new_form.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
					} else {
						// Reset the schedule data.
						this.model.set(
							{
								activity_action_type       : null,
								activity_schedule_date_raw : null,
								activity_schedule_date     : null,
								activity_schedule_time     : null,
								activity_schedule_meridiem : null,
								schedule_allowed           : 'disabled'
							}
						);
						whats_new_form.find( '.bb-schedule-post_dropdown_section' ).addClass( 'bp-hide' );
					}

					// Clear poll data when change privacy.
					if (
						! _.isUndefined( bbRlIsActivityPolls ) &&
						! _.isUndefined( bbRlIsActivityPolls.params.can_create_poll_activity ) &&
						true === bbRlIsActivityPolls.params.can_create_poll_activity
					) {
						whats_new_form.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
					} else {
						this.model.set(
							{
								polls_allowed : 'disabled',
								poll          : {},
								poll_id       : '',
							}
						);
						whats_new_form.find( '.bb-post-poll-button' ).addClass( 'bp-hide' );
					}

					Backbone.trigger( 'cleanFeedBack' );

					var privacy       = this.model.attributes.privacy,
						privacy_label = whats_new_form.find( '#' + privacy ).data( 'title' );
					whats_new_form.find( '#bb-rl-activity-privacy-point' ).removeClass().addClass( privacy );
					whats_new_form.find( '.bb-rl-activity-privacy-status' ).text( privacy_label );
					whats_new_form.find( '.bb-rl-activity-privacy__input#' + privacy ).prop( 'checked', true );

					whats_new_form.find( '#bb-rl-activity-privacy-point span.group-bb-rl-privacy-point-icon img' ).remove();
					whats_new_form.find( '#bb-rl-activity-privacy-point span.group-bb-rl-privacy-point-icon' ).removeClass( 'group-bb-rl-privacy-point-icon' ).addClass( 'bb-rl-privacy-point-icon' );

					this.model.set(
						{
							item_id       : 0,
							item_name     : '',
							group_name    : '',
							group_image   : '',
							group_privacy : ''
						}
					);

					// Set topic lists for the global activity.
					if (
						! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
						BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.topic_lists )
					) {
						var topic_lists = BP_Nouveau.activity.params.topics.topic_lists;

						var topicData = {
							topic_lists : topic_lists,
						};
						if (
							whats_new_form.find( '.bb-rl-topic-selector-list li a.selected' ).length > 0 &&
							whats_new_form.find( '.bb-rl-topic-selector-list li a.selected' ).data( 'topic-id' )
						) {
							topicData.topic_id   = whats_new_form.find( '.bb-rl-topic-selector-list li a.selected' ).data( 'topic-id' );
							topicData.topic_name = $.trim( whats_new_form.find( '.bb-rl-topic-selector-list li a.selected' ).html() );
						}
						if ( ! topicData.topic_id && this.model.get( 'topics' ) && this.model.get( 'topics' ).topic_id ) {
							topicData.topic_id = this.model.get( 'topics' ).topic_id;
						}
						if ( ! topicData.topic_name && this.model.get( 'topics' ) && this.model.get( 'topics' ).topic_name ) {
							topicData.topic_name = this.model.get( 'topics' ).topic_name;
						}
						this.model.set( 'topics', topicData );
						
						if ( topic_lists.length > 0 ) {
							$( '.whats-new-topic-selector' ).removeClass( 'bp-hide' );
						} else {
							$( '.whats-new-topic-selector' ).addClass( 'bp-hide' );
						}
						Backbone.trigger( 'topic:update', this.model.get( 'topics' ) );
					}

					// A share borrows the composer (suspendDraft()): its privacy is not the draft's.
					if ( ! bp.draft_suspended ) {
						bp.draft_activity.data.item_id            = 0;
						bp.draft_activity.data.group_name         = '';
						bp.draft_activity.data.group_image        = '';
						bp.draft_activity.data.item_name          = '';
						bp.draft_activity.data.privacy            = privacy;
						bp.draft_activity.data[ 'group-privacy' ] = '';

						// Shedding store helper, not a raw setItem: a quota throw here
						// would abort the group-privacy update handler. Fully-qualified
						// because self/this is not the postForm object in this scope.
						bp.Nouveau.Activity.postForm.checkAndStoreDraftToLocalStorage( bp.draft_activity );
					}
				}

				// Trigger the event to handle privacy change data.
				$( 'body' ).trigger( 'bb_activity_event',
					{
						type           : 'bb_activity_privacy_changed',
						element        : this.$el,
						model          : this.model,
						whats_new_form : whats_new_form,
						draft_activity : bp.draft_activity,
					}
				);
			},

			backPrivacySelector: function ( e ) {
				e.preventDefault();
				var privacyStatus = this.model.get( 'privacy' ),
					$whatsNewForm = $( '#bb-rl-whats-new-form' );
				$whatsNewForm.removeClass( 'bb-rl-focus-in--privacy bb-rl-focus-in--group' );
				this.model.set( 'privacy_modal', 'general' );
				this.$el.find( 'input#' + privacyStatus ).prop( 'checked', true );
				if ( $whatsNewForm.hasClass( 'bb-rl-activity-edit' ) ) {
					this.model.set( 'privacy', this.$el.find( '.bb-rl-activity-privacy__input:checked' ).val() );
				}
			},

			backGroupSelector: function ( e ) {
				e.preventDefault();
				var whats_new_form = $( '#bb-rl-whats-new-form' );
				this.model.set( 'privacy_modal', 'profile' );
				whats_new_form.removeClass( 'bb-rl-focus-in--group' );
				var privacyStatus = this.model.get( 'privacy' );
				this.$el.find( 'input#' + privacyStatus ).prop( 'checked', true );
				$( '#bb-rl-activity-post-form-privacy' ).show();

				// Enable save button.
				whats_new_form.removeClass( 'bb-rl-focus-in--blank-group' );
			},

			privacySelector: function ( e ) {
				var whats_new_form = $( '#bb-rl-whats-new-form' );
				if ( $( e.currentTarget ).val() === 'group' ) {
					$( e.currentTarget ).closest( '#bb-rl-whats-new-privacy-stage' ).find( '#bb-rl-whats-new-post-in' ).val( 'group' ).trigger( 'change' );
					whats_new_form.addClass( 'bb-rl-focus-in--group' );
					this.model.set( 'privacy_modal', 'group' );
					// First time when we open group selector and select any one group and close it.
					// and then back again on the same screen then object should be group to display the same view screen.
					this.model.set( 'object', $( e.currentTarget ).val() );

					// Disable save button if no group selected.
					if ( 0 === this.model.attributes.item_id ) {
						whats_new_form.addClass( 'bb-rl-focus-in--blank-group' );
					}
				} else {
					$( '#bb-rl-privacy-status-submit' ).click();
					this.model.set( 'object', 'user' );

					// Update multi media options dependent on profile/group view.
					Backbone.trigger( 'mediaprivacytoolbar' );
				}

				Backbone.trigger( 'privacySelector' );
			}
		}
	);

	bp.Views.PrivacyStageBody = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-privacy-stage-body',
			className: 'bb-rl-privacy-status-form-body',

			initialize: function () {
				// activity privacy options for profile.
				if ( ( ! _.isUndefined( bbRlActivity.params.objects ) && 1 < _.keys( bbRlActivity.params.objects ).length ) || ( ! _.isUndefined( bbRlActivity.params.object ) && 'user' === bbRlActivity.params.object ) ) {
					var privacy = new bp.Views.ActivityPrivacy( { model: this.model } );
					this.views.add( privacy );
				}

				if ( _.isUndefined( bbRlActivity.params.objects ) && 'user' === bbRlActivity.params.object ) {
					this.$el.find( '.bb-rl-activity-privacy__label-group' ).hide().find( 'input#group' ).attr( 'disabled', true ); // disable group visibility level.
				}

				// Select box for the object.
				if ( ! _.isUndefined( bbRlActivity.params.objects ) && 1 < _.keys( bbRlActivity.params.objects ).length && ( bp.Nouveau.Activity.postForm.editActivityData === false || _.isUndefined( bp.Nouveau.Activity.postForm.editActivityData ) ) ) {
					this.views.add( new bp.Views.FormTarget( { model: this.model } ) );

					// when editing activity, need to display which object is being edited.
				} else if ( bp.Nouveau.Activity.postForm.editActivityData !== false && ! _.isUndefined( bp.Nouveau.Activity.postForm.editActivityData ) ) {
					this.views.add( new bp.Views.EditActivityPostIn( { model: this.model } ) );
				}
			}
		}
	);

	bp.Views.PrivacyStageFooter = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-privacy-stage-footer',
			className: 'bb-rl-privacy-status-form-footer',
			template: bp.template( 'activity-post-privacy-stage-footer' )
		}
	);

	bp.Views.FormContent = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-content',
			events: {
				'click .medium-editor-toolbar-actions': 'focusEditor',
				'input #bb-rl-whats-new': 'focusEditorOnChange',
				'click .medium-editor-toolbar li.close-btn': 'hideToolbarSelector',
			},

			initialize: function () {
				// Title template.
				var $titleTemplate = bp.template( 'bb-activity-post-form-title' ),
				    html           = $titleTemplate( {
					    placeholder : BP_Nouveau.activity.strings.whatsNewTitle,
					    required    : BP_Nouveau.activity.params.is_activity_post_title_required,
					    maxlength   : BP_Nouveau.activity.params.activity_post_title_maxlength,
				    } );

				this.$el.html( html );
				this.$el.append( $( '<div></div>' ).prop( 'id', 'bb-rl-whats-new-textarea' ) );
				this.$el.append( '<input type="hidden" name="id" id="bb-rl-activity-id" value="0"/>' );
				this.views.set( '#bb-rl-whats-new-textarea', new bp.Views.WhatsNew( { activity: this.options.activity } ) );
			},

			hideToolbarSelector: function ( e ) {
				e.preventDefault();
				var medium_editor = $( e.currentTarget ).closest( '#bb-rl-whats-new-form' ).find( '.medium-editor-toolbar' );
				medium_editor.removeClass( 'active' );
			},

			focusEditor: function ( e ) {
				if ( window.activity_editor.exportSelection() === null ) {
					$( e.currentTarget ).closest( '#bb-rl-whats-new-form' ).find( '#bb-rl-whats-new-textarea > div' ).focus();
				}
				e.preventDefault();
			},
			focusEditorOnChange: function ( e ) {
				// Fix issue of Editor loose focus when formatting is opened after selecting text.
				var medium_editor = $( e.currentTarget ).closest( '#bb-rl-whats-new-form' ).find( '.medium-editor-toolbar' );
				setTimeout(
					function () {
						medium_editor.addClass( 'medium-editor-toolbar-active' );
						$( e.currentTarget ).closest( '#bb-rl-whats-new-form' ).find( '#bb-rl-whats-new-textarea > div' ).focus();
					},
					0
				);
			}
		}
	);

	bp.Views.FormOptions = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-options',
			template: bp.template( 'activity-post-form-options' )
		}
	);

	bp.Views.FormTargetHeader = bp.View.extend(
		{
			tagname: 'div',
			id: 'bb-rl-whats-new-post-in-box-header',
			className: 'bb-rl-whats-new-post-in-box-header',
			template: bp.template( 'activity-edit-postin-header' )
		}
	);

	bp.Views.FormTarget = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-post-in-box',
			className: 'in-profile',

			initialize: function () {
				var select = new bp.Views.WhatsNewPostIn( { filters: bbRlActivity.params.objects } );
				this.views.add( select );

				select.model.on( 'change', this.attachAutocomplete, this );
				bp.Nouveau.Activity.postForm.ActivityObjects.on( 'change:selected', this.postIn, this );

				this.toggleMultiMediaOptions();
			},

			attachAutocomplete: function ( model ) {
				if ( 0 !== bp.Nouveau.Activity.postForm.ActivityObjects.models.length ) {
					bp.Nouveau.Activity.postForm.ActivityObjects.reset();
				}

				// Clean up views.
				_.each(
					this.views._views[ '' ],
					function ( view ) {
						if ( ! _.isUndefined( view.collection ) ) {
							view.remove();
						}
					}
				);

				if ( 'profile' !== model.get( 'selected' ) ) {
					this.views.add(
						[
						new bp.Views.FormTargetHeader(),
						new bp.Views.AutoComplete(
							{
								collection: bp.Nouveau.Activity.postForm.ActivityObjects,
								type: model.get( 'selected' ),
								placeholder: model.get( 'placeholder' )
							}
						),
						new bp.Views.PrivacyStageFooter()
						]
					);

					// Set the object type.
					this.model.set( 'object', model.get( 'selected' ) );
				} else {
					this.model.set( { object: 'user', item_id: 0 } );
				}

				this.updateDisplay();
				this.toggleMultiMediaOptions();
			},

			postIn: function ( model ) {
				if ( _.isUndefined( model.get( 'id' ) ) ) {
					// Reset the item id.
					this.model.set( 'item_id', 0 );

					// When the model has been cleared, Attach Autocomplete!
					this.attachAutocomplete( new Backbone.Model( { selected: this.model.get( 'object' ) } ) );
					return;
				}

				// Set the item id for the selected object.
				this.model.set( 'item_id', model.get( 'id' ) );
				if ( 'group' === this.model.get( 'object' ) ) {
					this.views.remove( '#bb-rl-whats-new-post-in-box-items' );
					this.views.add(
						[
						new bp.Views.FormTargetHeader(),
						new bp.Views.AutoComplete(
							{
								collection: bp.Nouveau.Activity.postForm.ActivityObjects,
								type: this.model.get( 'object' ),
								placeholder: bbRlActivity.params.objects.group.autocomplete_placeholder,
							}
						),
						new bp.Views.PrivacyStageFooter()
						]
					);
					// Set the object type.
					this.model.set(
						{
							object      : this.model.get( 'object' ),
							group_name  : model.get( 'name' ),
							item_name   : model.get( 'name' ),
							group_image : model.get( 'avatar_url' ),
							group_url   : model.get( 'group_url' )
						}
					);

					// Set topic lists for the group activity.
					if (
						! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
						BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_group_activity_topics ) &&
						BP_Nouveau.activity.params.topics.bb_is_enabled_group_activity_topics
					) {
						var group_topic_lists = model.get( 'topics' );

						if ( group_topic_lists && group_topic_lists.topic_lists ) {
							group_topic_lists = group_topic_lists.topic_lists;
						} else {
							group_topic_lists = model.get( 'topic_lists' );
						}

						group_topic_lists = ! _.isUndefined( group_topic_lists ) ? group_topic_lists : [];

						this.model.set( 'topics', {
							topic_lists : group_topic_lists
						} );

						Backbone.trigger( 'topic:update', this.model.get( 'topics' ) );

						if ( group_topic_lists.length > 0 ) {
							$( '.whats-new-topic-selector' ).removeClass( 'bp-hide' );
						} else {
							$( '.whats-new-topic-selector' ).addClass( 'bp-hide' );
						}
					}
				} else {
					this.views.set('#bb-rl-whats-new-post-in-box-items', new bp.Views.Item({ model: model }));
					
					// Set topic lists for the global activity.
					if (
						! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
						BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
						! _.isUndefined( BP_Nouveau.activity.params.topics.topic_lists )
					) {
						var topic_lists = BP_Nouveau.activity.params.topics.topic_lists;
						topic_lists     = ! _.isUndefined( topic_lists ) ? topic_lists : [];

						this.model.set( 'topics', {
							topic_lists : topic_lists
						} );
						if ( ! bp.draft_suspended ) {
							bp.draft_activity.data.topics = {
								topic_lists : topic_lists
							};
						}

						Backbone.trigger( 'topic:update', topic_lists );
					}
				}
			},

			updateDisplay: function () {
				if ( 'user' !== this.model.get( 'object' ) ) {
					this.$el.removeClass();

				} else if ( ! this.$el.hasClass( 'in-profile' ) ) {
					this.$el.addClass( 'in-profile' );

					$( '#bb-rl-activity-post-form-privacy' ).show();
				}
			},

			toggleMultiMediaOptions: function () {
				if ( ! _.isUndefined( bbRlMedia ) ) {

					bp.mediaUtilities.handleMediaSupport(
						{
							triggerEvent  : true, // Trigger Backbone events.
							closeDropzone : false, // Close dropzone.
							dropzoneObj   : bp.Nouveau.Activity.postForm.dropzone // Dropzone object.
						},
						this.model
					);

					var $showToolbarButton = $( '#bb-rl-show-toolbar-button' );
					$showToolbarButton.removeClass( 'active' );
					$showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip', $showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip-show' ) );
				}
			}
		}
	);

	bp.Views.EditorToolbar = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-editor-toolbar',
			template: bp.template( 'editor-toolbar' ),
			events: {
				'click .bb-rl-post-mention': 'triggerMention',
			},

			triggerMention: function ( e ) {
				e.preventDefault();
				var $this         = this.$el,
					editor        = $this.closest( '.bb-rl-activity-update-form' ).find( '#bb-rl-whats-new' ),
					scrollPosition = $this.closest( '.bb-rl-whats-new-scroll-view' ).scrollTop();

				setTimeout(
					function () {
						editor.focus();

						// Restore caret position start.
						if ( window.activityCaretPosition ) {
							if (window.getSelection && document.createRange) {
								var range = document.createRange();
								range.setStart( window.activityCaretPosition.startContainer, window.activityCaretPosition.startOffset );
								range.setEnd( window.activityCaretPosition.endContainer, window.activityCaretPosition.endOffset );
								var sel = window.getSelection();
								sel.removeAllRanges();
								sel.addRange( range );
							} else {
								var textRange = document.body.createTextRange();
								textRange.moveToElementText( editor[0] );
								textRange.setStart( window.activityCaretPosition.startContainer, window.activityCaretPosition.startOffset );
								textRange.setEnd( window.activityCaretPosition.endContainer, window.activityCaretPosition.endOffset );
								textRange.select();
							}
						}
						// Restore caret position end.

						// Get character before cursor start.
						var currentRange = window.getSelection().getRangeAt( 0 ).cloneRange();
						currentRange.collapse( true );
						currentRange.setStart( editor[0], 0 );
						var precedingChar = currentRange.toString().slice( -1 );
						// Get character before cursor end.

						if ( ! $( currentRange.endContainer.parentElement ).hasClass( 'atwho-inserted' ) ) { // Do nothing if mention '@' is already inserted.

							if ( precedingChar.trim() === '') { // Check if there's space or add one.
								document.execCommand( 'insertText', false, '@' );
							} else if ( precedingChar !== '@' ) {
								document.execCommand( 'insertText', false, ' @' );
							}

						}
						editor.trigger( 'keyup' );
						setTimeout(
							function () {
								editor.trigger( 'keyup' );
								$this.closest( '.bb-rl-whats-new-scroll-view' ).scrollTop( scrollPosition );
							},
							0
						);
					},
					0
				);

			},
		}
	);

	bp.Views.ActivityToolbar = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-toolbar',
			template: bp.template( 'whats-new-toolbar' ),
			events: {
				'click .bb-rl-post-elements-buttons-item.disable .bb-rl-toolbar-button': 'disabledButton',
				'click #activity-link-preview-button': 'toggleURLInput',
				'click #bb-rl-activity-gif-button': 'toggleGifSelector',
				'click #bb-rl-activity-media-button': 'toggleMediaSelector',
				'click #bb-rl-activity-document-button': 'toggleDocumentSelector',
				'click #bb-rl-activity-video-button': 'toggleVideoSelector',
				'click [class*="post-elements-buttons-item"]:not( .bb-rl-post-gif ):not( .bb-rl-post-media ):not( .bb-rl-post-video )': 'activeButton',
				'click .bb-rl-post-elements-buttons-item.bb-rl-post-gif:not(.disable)': 'activeMediaButton',
				'click .bb-rl-post-elements-buttons-item.bb-rl-post-media:not(.disable)': 'activeMediaButton',
				'click .bb-rl-post-elements-buttons-item.bb-rl-post-video:not(.disable)': 'activeVideoButton',
				'click .bb-rl-post-elements-buttons-item:not(.bb-rl-post-gif):not(.active)': 'scrollToMedia',
				'click .bb-rl-show-toolbar': 'toggleToolbarSelector',
			},

			toggleToolbarSelector: function ( e ) {
				e.preventDefault();
				var medium_editor = $( e.currentTarget ).closest( '#bb-rl-whats-new-form' ).find( '.medium-editor-toolbar' );

				if ( ! medium_editor.hasClass( 'active' ) ) { // Check only when opening toolbar.
					bp.Nouveau.mediumEditorButtonsWarp( medium_editor );
				}
				$( e.currentTarget ).find( '.bb-rl-toolbar-button' ).toggleClass( 'active' );
				if ( $( e.currentTarget ).find( '.bb-rl-toolbar-button' ).hasClass( 'active' ) ) {
					$( e.currentTarget ).attr( 'data-bp-tooltip', jQuery( e.currentTarget ).attr( 'data-bp-tooltip-hide' ) );
					if ( window.activity_editor.exportSelection() != null ) {
						medium_editor.addClass( 'medium-editor-toolbar-active' );
					}
				} else {
					$( e.currentTarget ).attr( 'data-bp-tooltip', jQuery( e.currentTarget ).attr( 'data-bp-tooltip-show' ) );
					if ( window.activity_editor.exportSelection() === null ) {
						medium_editor.removeClass( 'medium-editor-toolbar-active' );
					}
					medium_editor.find( 'li.medium-editor-action-more' ).removeClass( 'active' );
				}
				$( window.activity_editor.elements[0] ).focus();
				medium_editor.toggleClass( 'medium-editor-toolbar-active active' );
			},

			gifMediaSearchDropdownView: false,

			initialize: function () {
				document.addEventListener( 'keydown', _.bind( this.closePickersOnEsc, this ) );
				$( document ).on( 'click', _.bind( this.closePickersOnClick, this ) );
			},

			render: function () {
				this.$el.html( this.template( this.model.attributes ) );
				this.$self        = this.$el.find( '#bb-rl-activity-gif-button' );
				this.$gifPickerEl = this.$el.find( '.bb-rl-gif-media-search-dropdown' );
				this.$el.removeClass( 'hidden' );
				setTimeout(
					function () {
						var $thisEl = $( '.bb-rl-activity-form #bb-rl-whats-new-toolbar' );
						if ( $thisEl ) {
							if ( $thisEl.children( ':visible' ).length === 0 ) {
								$thisEl.addClass( 'hidden' );
							} else {
								$thisEl.removeClass( 'hidden' );
							}
						}
					},
					0
				);

				return this;
			},

			toggleURLInput: function ( e ) {
				var event;
				e.preventDefault();
				this.closeSelectors( ['media', 'gif', 'document', 'video'] );

				if ( this.model.get( 'link_scrapping' ) ) {
					event = new Event( 'activity_link_preview_close' );
				} else {
					event = new Event( 'activity_link_preview_open' );
				}
				document.dispatchEvent( event );
			},

			closeURLInput: function () {
				var event = new Event( 'activity_link_preview_close' );
				document.dispatchEvent( event );
			},

			toggleGifSelector: function ( e ) {
				e.preventDefault();

				var parentElement = $( e.currentTarget ).closest( '.bb-rl-post-elements-buttons-item' );
				if ( parentElement.hasClass( 'no-click' ) || parentElement.hasClass( 'disable' ) ) {
					return;
				}

				this.closeSelectors( ['media', 'document', 'video'] );

				if ( this.$gifPickerEl.is( ':empty' ) ) {
					this.gifMediaSearchDropdownView = new bp.Views.GifMediaSearchDropdown( { model: this.model } );
					this.$gifPickerEl.html( this.gifMediaSearchDropdownView.render().el );
				}

				var gif_box = $( e.currentTarget ).parents( '#bb-rl-whats-new-form' ).find( '#bb-rl-whats-new-attachments .bb-rl-activity-attached-gif-container' );
				if ( this.$self.hasClass( 'open' ) && gif_box.length && '' === $.trim( gif_box.html() ) ) {
					this.$self.removeClass( 'open' );
				} else {
					this.$self.addClass( 'open' );
				}
				if ( e.type !== 'bp_activity_edit' ) {
					this.$gifPickerEl.toggleClass( 'open' );
				}
			},

			toggleMediaSelector: function ( e ) {
				e.preventDefault();
				var parentElement = $( e.currentTarget ).closest( '.bb-rl-post-elements-buttons-item' );
				if ( ! $( '.bb-rl-activity-form' ).hasClass( 'bb-rl-focus-in' ) || parentElement.hasClass( 'no-click' ) || parentElement.hasClass( 'disable' ) ) {
					return;
				}

				this.closeSelectors( ['gif', 'document', 'video'] );

				Backbone.trigger( 'activity_media_toggle' );
			},

			toggleDocumentSelector: function ( e ) {
				e.preventDefault();

				var parentElement = $( e.currentTarget ).closest( '.bb-rl-post-elements-buttons-item' );
				if ( ! $( '.bb-rl-activity-form' ).hasClass( 'bb-rl-focus-in' ) || parentElement.hasClass( 'no-click' ) || parentElement.hasClass( 'disable' )) {
					return;
				}

				this.closeSelectors( ['gif', 'media', 'video'] );

				Backbone.trigger( 'activity_document_toggle' );
			},

			toggleVideoSelector: function ( e ) {
				e.preventDefault();
				var parentElement = $( e.currentTarget ).closest( '.bb-rl-post-elements-buttons-item' );
				if ( ! $( '.bb-rl-activity-form' ).hasClass( 'bb-rl-focus-in' ) || parentElement.hasClass( 'no-click' ) || parentElement.hasClass( 'disable' )) {
					return;
				}
				this.closeSelectors( ['media', 'document', 'gif'] );

				Backbone.trigger( 'activity_video_toggle' );
			},

			closeSelectors : function ( args ) {
				if ( ! args ) {
					return false;
				}
				args.forEach(
					function ( arg ) {
						Backbone.trigger( 'activity_' + arg + '_close' );
					}
				);
			},

			closePickersOnEsc: function ( event ) {
				if ( event.key === 'Escape' || event.keyCode === 27 ) {
					if ( ! _.isUndefined( bbRlMedia ) && ! _.isUndefined( bbRlMedia.gif_api_key ) ) {
						this.$self.removeClass( 'open' );
						this.$gifPickerEl.removeClass( 'open' );
					}
				}
			},

			closePickersOnClick: function ( event ) {
				var $targetEl = $( event.target );

				if ( ! _.isUndefined( bbRlMedia ) && ! _.isUndefined( bbRlMedia.gif_api_key ) &&
					! $targetEl.closest( '.bb-rl-post-gif' ).length ) {

					var gif_box = $targetEl.parents( 'form' ).find( '#bb-rl-whats-new-attachments .bb-rl-activity-attached-gif-container' );
					if ( gif_box.length && $.trim( gif_box.html() ) !== '' ) {
						this.$self.addClass( 'open' );
					} else {
						$( '.bb-rl-post-gif' ).removeClass( 'active' );
					}

					this.$gifPickerEl.removeClass( 'open' );
				}

			},

			activeButton: function ( event ) {
				var $buttonItems = this.$el.find( '.bb-rl-post-elements-buttons-item:not( .bb-rl-post-gif ):not( .bb-rl-post-media ):not( .bb-rl-post-video ):not( .bb-rl-show-toolbar )' );

				if ( $( event.currentTarget ).hasClass( 'active' ) ) {
					$buttonItems.removeClass( 'active' );
				} else {
					$buttonItems.removeClass( 'active' );
					event.currentTarget.classList.add( 'active' );
				}

				var gif_box = $( event.currentTarget ).parents( '#bb-rl-whats-new-form' ).find( '#bb-rl-whats-new-attachments .bb-rl-activity-attached-gif-container' );
				if ( gif_box.length && '' === $.trim( gif_box.html() ) ) {
					this.$self.removeClass( 'open' );
				}
			},

			activeMediaButton: function ( event ) {
				var $mediaButtons = this.$el.find( '.bb-rl-post-elements-buttons-item.bb-rl-post-gif, .bb-rl-post-elements-buttons-item.bb-rl-post-media, .bb-rl-post-elements-buttons-item.bb-rl-post-video' );

				if ( $( event.currentTarget ).hasClass( 'active' ) ) {
					$mediaButtons.removeClass( 'active' );
				} else {
					$mediaButtons.removeClass( 'active' );
					event.currentTarget.classList.add( 'active' );
				}
			},

			activeVideoButton: function ( event ) {
				this.$el.find( '.bb-rl-post-elements-buttons-item.bb-rl-post-gif, .bb-rl-post-elements-buttons-item.bb-rl-post-media' ).removeClass( 'active' );

				if ( $( event.currentTarget ).hasClass( 'active' ) ) {
					event.currentTarget.classList.remove( 'active' );
				} else {
					event.currentTarget.classList.add( 'active' );
				}
			},

			disabledButton: function () {
				Backbone.trigger( 'onError', bbRlActivity.params.errors.media_fail, 'info noMediaError' );
			},

			scrollToMedia: function () {
				var whatNewForm   = this.$el.closest( '#bb-rl-whats-new-form' );
				var whatNewScroll = whatNewForm.find( '.bb-rl-whats-new-scroll-view' );

				whatNewScroll.stop().animate(
					{
						scrollTop: whatNewScroll[0].scrollHeight
					},
					300
				);
			}
		}
	);

	bp.Views.ActivityAttachments = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-attachments',
			activityLinkPreview: null,
			activityAttachedGifPreview: null,
			activityMedia: null,
			activityDocument: null,
			activityVideo: null,
			className: 'empty',
			initialize: function () {
				if ( ! _.isUndefined( bbRlActivity.params.link_preview ) ) {
					this.activityLinkPreview = new bp.Views.ActivityLinkPreview( { model: this.model } );
					this.views.add( this.activityLinkPreview );
				}

				if (!_.isUndefined(bp.Views.activityPollView)) {
					var pollViewTemplate = document.getElementById( 'tmpl-bb-activity-poll-view' );
					if ( pollViewTemplate ) {
						this.activityPollView = new bp.Views.activityPollView( { model: this.model }) ;
						this.views.add(this.activityPollView);
					}
				}

				if ( ! _.isUndefined( window.Dropzone ) ) {
					this.activityMedia = new bp.Views.ActivityMedia( { model: this.model } );
					this.views.add( this.activityMedia );

					// The document and video templates ship with BuddyBoss Add-ons; skip their views without them.
					if ( document.getElementById( 'tmpl-activity-document' ) ) {
						this.activityDocument = new bp.Views.ActivityDocument( { model: this.model } );
						this.views.add( this.activityDocument );
					}

					if ( document.getElementById( 'tmpl-activity-video' ) ) {
						this.activityVideo = new bp.Views.ActivityVideo( { model: this.model } );
						this.views.add( this.activityVideo );
					}
				}

				this.activityAttachedGifPreview = new bp.Views.ActivityAttachedGifPreview( { model: this.model } );
				this.views.add( this.activityAttachedGifPreview );
			},
			onClose: function () {
				if ( bp.draft_activity.data ) {
					// Closing is not discarding: the draft keeps its files. Only a
					// boolean true marks a discard; a flag restored from the server
					// copy is a string and must never leave deleting on.
					if ( true !== bp.draft_activity.is_discard_draft_activity ) {
						bp.draft_activity.allow_delete_media = false;
					}
				}

				// Also with no draft in memory: left on 'edit' after a post was
				// edited, the next new post would not name its draft when a file is
				// removed (removalDraftKey()).
				bp.draft_activity.display_post = '';
				if ( ! _.isNull( this.activityLinkPreview ) ) {
					this.activityLinkPreview.destroy();
				}
				if ( ! _.isNull( this.activityAttachedGifPreview ) ) {
					this.activityAttachedGifPreview.destroy();
				}
				if ( ! _.isNull( this.activityMedia ) ) {
					this.activityMedia.destroy();
				}
				if ( ! _.isNull( this.activityDocument ) ) {
					this.activityDocument.destroyDocument();
				}
				if ( ! _.isNull( this.activityVideo ) ) {
					this.activityVideo.destroyVideo();
				}

				// Destroy dropzone.
				$( 'body' ).trigger( 'bb_activity_event',
					{
						type           : 'bb_activity_attachments_destroy',
						draft_activity : bp.draft_activity
					}
				);

				// Reset is_discard_draft_activity flag to false.
				bp.draft_activity.is_discard_draft_activity = false;
			}
		}
	);

	/**
	 * Now build the buttons!
	 *
	 * @type {[type]}
	 */
	bp.Views.FormButtons = bp.View.extend(
		{
			tagName: 'div',
			id: 'whats-new-actions',

			initialize: function () {
				this.views.add( new bp.View( { tagName: 'ul', id: 'bb-rl-whats-new-buttons' } ) );

				_.each(
					this.collection.models,
					function ( button ) {
						this.addItemView( button );
					},
					this
				);

				this.collection.on( 'change:active', this.isActive, this );
			},

			addItemView: function ( button ) {
				this.views.add( '#bb-rl-whats-new-buttons', new bp.Views.FormButton( { model: button } ) );
			},

			isActive: function ( button ) {
				// Clean up views.
				_.each(
					this.views._views[ '' ],
					function ( view, index ) {
						if ( 0 !== index ) {
							view.remove();
						}
					}
				);

				// Then loop threw all buttons to update their status.
				if ( true === button.get( 'active' ) ) {
					_.each(
						this.views._views[ '#bb-rl-whats-new-buttons' ],
						function ( view ) {
							if ( view.model.get( 'id' ) !== button.get( 'id' ) ) {
								// Silently update the model.
								view.model.set( 'active', false, { silent: true } );

								// Remove the active class.
								view.$el.removeClass( 'active' );

								// Trigger an even to let Buttons reset.
								// their modifications to the activity model.
								this.collection.trigger( 'reset:' + view.model.get( 'id' ), this.model );
							}
						},
						this
					);

					// Tell the active Button to load its content.
					this.collection.trigger( 'display:' + button.get( 'id' ), this );

					// Trigger an even to let Buttons reset
					// their modifications to the activity model.
				} else {
					this.collection.trigger( 'reset:' + button.get( 'id' ), this.model );
				}
			}
		}
	);

	bp.Views.FormButton = bp.View.extend(
		{
			tagName: 'li',
			className: 'bb-rl-whats-new-buttons',
			template: bp.template( 'activity-post-form-buttons' ),

			events: {
				click: 'setActive'
			},

			setActive: function ( event ) {
				var isActive = this.model.get( 'active' ) || false;

				// Stop event propagation.
				event.preventDefault();

				if ( false === isActive ) {
					this.$el.addClass( 'active' );
					this.model.set( 'active', true );
				} else {
					this.$el.removeClass( 'active' );
					this.model.set( 'active', false );
				}
			}
		}
	);

	bp.Views.FormSubmit = bp.View.extend(
		{
			tagName: 'div',
			id: 'whats-new-submit',
			className: 'in-profile',

			initialize: function () {
				this.reset = new bp.Views.ActivityInput(
					{
						type: 'reset',
						id: 'bb-rl-aw-whats-new-reset',
						className: 'bb-rl-button bb-rl-button--secondaryFill',
						value: bbRlActivity.strings.cancelButton
					}
				);

				var buttomText = bbRlActivity.strings.postUpdateButton;
				if ( $( '#bb-rl-whats-new-form' ).hasClass( 'bb-rl-activity-edit' ) ) {
					buttomText = bbRlActivity.strings.updatePostButton;
				}

				if ( 'scheduled' === this.model.get( 'activity_action_type' ) || 'scheduled' === this.model.get( 'activity_status' ) ) {
					buttomText = bbRlActivity.strings.updatePostButton;
				}

				this.submit = new bp.Views.ActivityInput(
					{
						model: this.model,
						type: 'submit',
						id: 'aw-whats-new-submit',
						className: 'bb-rl-button bb-rl-button--brandFill',
						name: 'aw-whats-new-submit',
						value: buttomText
					}
				);

				this.views.set( [ this.submit, this.reset ] );

				this.model.on( 'change:object', this.updateDisplay, this );
				this.model.on( 'change:posting', this.updateStatus, this );
				this.model.on( 'change:activity_action_type', this.updateSubmitLabel, this );
			},

			updateDisplay: function ( model ) {
				if ( _.isUndefined( model ) ) {
					return;
				}

				if ( 'user' !== model.get( 'object' ) ) {
					this.$el.removeClass( 'in-profile' );
				} else if ( ! this.$el.hasClass( 'in-profile' ) ) {
					this.$el.addClass( 'in-profile' );
				}
			},

			updateStatus: function ( model ) {
				if ( _.isUndefined( model ) ) {
					return;
				}

				if ( model.get( 'posting' ) ) {
					this.submit.el.disabled = true;
					this.reset.el.disabled  = true;

					this.submit.el.classList.add( 'loading' );
				} else {
					this.submit.el.disabled = false;
					this.reset.el.disabled  = false;

					this.submit.el.classList.remove( 'loading' );
				}
			},

			updateSubmitLabel: function ( model ) {
				var buttomText = bbRlActivity.strings.postUpdateButton;
				if ( $( '#bb-rl-whats-new-form' ).hasClass( 'bb-rl-activity-edit' ) ) {
					buttomText = bbRlActivity.strings.updatePostButton;
				}

				if ( 'scheduled' === model.get( 'activity_action_type' ) || 'scheduled' === this.model.get( 'activity_status' ) ) {
					this.submit.el.value = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.schedulePostButton : '';
				} else {
					this.submit.el.value = buttomText;
				}
			}
		}
	);

	bp.Views.EditActivityPostIn = bp.View.extend(
		{
			template: bp.template( 'activity-edit-postin' ),
			initialize: function () {
				this.model.on( 'change', this.render, this );
			},
			render: function () {
				this.$el.html( this.template( this.model.attributes ) );
				return this;
			}
		}
	);

	bp.Views.FormSubmitWrapper = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-activity-form-submit-wrapper',
			initialize: function () {
				$( '#bb-rl-whats-new-form' ).addClass( 'bb-rl-focus-in' ).parent().addClass( 'modal-popup' ).closest( 'body' ).addClass( 'bb-rl-activity-modal-open' ); // add some class to form so that DOM knows about focus.

				// When the draft is already in hand - the warm localStorage path,
				// which is the common one - render the retention note with the
				// modal rather than waiting for displayDraftActivity()'s deferred
				// pass. That pass lands ~60ms later, so the note used to drop in
				// after the composer was already on screen and shove it down. The
				// cold path still shows it when the fetched draft arrives; this
				// call is idempotent.
				//
				// Saving stopped earlier in this page view (conflict / not loaded):
				// closing took the notice down, so say it again on every open, even
				// with an empty composer - new text here is not saved either.
				// Not while a share borrows the composer: the notices are about the draft.
				if ( bp.draft_suspended ) {
					bp.Nouveau.Activity.postForm.clearDraftNotices();
				} else if ( bp.Nouveau.Activity.postForm.draftBlockMessage() ) {
					bp.Nouveau.Activity.postForm.showDraftFeedback( bp.Nouveau.Activity.postForm.draftBlockMessage() );
				} else if ( ! _.isUndefined( bp.draft_activity ) && bp.draft_activity.data ) {
					bp.Nouveau.Activity.postForm.showDraftRetentionNotice( true );
				}

				// Show placeholder form.
				$( '#bb-rl-activity-form-placeholder' ).show();

				// Add BB Poll View with template check.
				if ( !_.isUndefined( bp.Views.activityPollForm ) ) {
					// Check if poll templates exist.
					var pollFormTemplate = document.getElementById( 'tmpl-bb-activity-poll-form' );
					if ( pollFormTemplate ) {
						this.views.add( new bp.Views.activityPollForm( { model: this.model } ) );
					}
				}

				// Add BB Activity Post Feature Image View.
				if ( ! _.isUndefined( bp.Views.activityPostFeatureImageForm ) ) {
					this.views.add( new bp.Views.activityPostFeatureImageForm( { model : this.model } ) );
				}

				this.views.add(
					new bp.Views.ActivityInput(
						{
							model: this.model,
							type: 'button',
							id: 'bb-rl-discard-draft-activity',
							className: 'button outline',
							name: 'bb-rl-discard-draft-activity',
							value: bbRlActivity.strings.discardButton
						}
					)
				);

				// Render topic selector for the global activity.
				if (
					! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
					! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
					BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
					! _.isUndefined( bp.Views.TopicSelector ) &&
					! this.model.get( 'has_topic_selector' )
				) {
					if ( 0 === $( '.whats-new-topic-selector' ).length ) {
						this.views.add( new bp.Views.TopicSelector( { model : this.model } ) );
						this.model.set( 'has_topic_selector', true );
					}
				}

				this.views.add( new bp.Views.FormSubmit( { model: this.model } ) );
			}
		}
	);

	bp.Views.PostForm = bp.View.extend(
		{
			tagName: 'form',
			className: 'bb-rl-activity-form',
			id: 'bb-rl-whats-new-form',

			attributes: {
				name: 'whats-new-form',
				method: 'post'
			},

			events: {
				'focus #bb-rl-whats-new': 'displayFull',
				'input #bb-rl-whats-new': 'postValidate',
				'input #bb-rl-whats-new-title': 'postValidate',
				'reset': 'resetForm',
				'submit': 'postUpdate',
				'keydown': 'postUpdate',
				'click #bb-rl-whats-new-toolbar': 'triggerDisplayFull',
				'change .medium-editor-toolbar-input': 'mediumLink',
				'click #bb-rl-discard-draft-activity': 'discardDraftActivity',
			},

			initialize: function () {
				var activityParams = _.pick(
					bbRlActivity.params,
					[ 'user_id', 'item_id', 'object' ]
				);

				// Pick parameters from bbRlIsActivitySchedule.params.
				if ( ! _.isUndefined( bbRlIsActivitySchedule ) ) {
					var scheduleParams = _.pick(
						bbRlIsActivitySchedule.params,
						[ 'can_schedule_in_feed' ]
					);

					activityParams = _.extend( activityParams, scheduleParams );
				}

				// Pick parameters from bbRlIsActivityPolls.params.
				if ( ! _.isUndefined( bbRlIsActivityPolls ) ) {
					var pollParams = _.pick(
						bbRlIsActivityPolls.params,
						[ 'can_create_poll_activity' ]
					);

					activityParams = _.extend( activityParams, pollParams );
				}

				// Pick parameters from bbRlActivity.params.post_feature_image.
				if ( ! _.isUndefined( bbRlActivity.params.post_feature_image ) ) {
					var featureImageParams = _.pick(
						bbRlActivity.params.post_feature_image,
						[ 'can_upload_post_feature_image' ]
					);

					activityParams = _.extend( activityParams, featureImageParams );
				}

				// Create the model with the merged parameters.
				this.model = new bp.Models.Activity( activityParams );

				this.listenTo( Backbone, 'mediaprivacy', this.updateMultiMediaOptions );
				this.listenTo( Backbone, 'mediaprivacytoolbar', this.updateMultiMediaToolbar );

				this.listenTo( Backbone, 'onError', this.onError );
				this.listenTo( Backbone, 'cleanFeedBack', this.cleanFeedback );

				this.listenTo( Backbone, 'triggerToastMessage', this.triggerToastMessage );

				// Listen for poll changes and update form state.
				this.model.on( 'change:poll', function ( model ) {
					if ( model.get( 'poll' ) ) {
						var $form = $( '#bb-rl-whats-new-form' );
						if ( $form.hasClass( 'bb-rl-focus-in--empty' ) ) {
							$form.removeClass( 'bb-rl-focus-in--empty' );
						}
					}
				} );

				if ( 'user' === bbRlActivity.params.object ) {
					if ( ! bbRlActivity.params.access_control_settings.can_create_activity ) {
						this.$el.addClass( 'bp-hide' );
					} else {
						this.$el.removeClass( 'bp-hide' );
					}
				}

				// Clone the model to set the resetted one.
				this.resetModel = this.model.clone();

				this.views.set(
					[
						new bp.Views.ActivityHeader( { model: this.model } ),
						new bp.Views.UserStatusHuddle( { model: this.model } ),
						new bp.Views.PrivacyStage( { model: this.model } ),
						new bp.Views.FormContent( { activity: this.model, model: this.model } ),
						new bp.Views.EditorToolbar( { model: this.model } ),
						new bp.Views.ActivityToolbar( { model: this.model } ) // Add Toolbar to show in default view.
					]
				);

				this.model.on( 'change:errors', this.displayFeedback, this );

				var $this = this;
				$( document ).ready(
					function ( event ) {
						var $whatsNewForm = $( '#bb-rl-whats-new-form' );
						$whatsNewForm.closest( 'body' ).addClass( 'bb-rl-initial-post-form-open' );
						if ( $( 'body' ).hasClass( 'bb-rl-initial-post-form-open' ) ) {
								$this.displayFull( event );
								$this.$el.closest( '.bb-rl-activity-update-form' ).find( '#bb-rl-aw-whats-new-reset' ).trigger( 'click' ); // Trigger reset.
						}
					}
				);
			},

			postValidate: function () {
				var $whatsNew = this.$el.find( '#bb-rl-whats-new' ),
					content   = $.trim( $whatsNew[ 0 ].innerHTML.replace( /<div>/gi, '\n' ).replace( /<\/div>/gi, '' ) );
				content       = content.replace( /&nbsp;/g, ' ' );

				if ( content.replace( /<p>/gi, '' ).replace( /<\/p>/gi, '' ).replace( /<br>/gi, '' ) === '' ) {
					$whatsNew[0].innerHTML = '';
				}

				var validContent = bp.Nouveau.Activity.postForm.validateContent();
				if ( validContent ) {
					this.$el.removeClass( 'bb-rl-focus-in--empty loading' );
				} else {
					this.$el.addClass( 'bb-rl-focus-in--empty' );
				}

				// Validate Post title first (priority over Topic).
				var isTitleRequired   = BP_Nouveau.activity.params.is_activity_post_title_required;
				var postTitle         = isTitleRequired ? $.trim( $( '#bb-rl-whats-new-title' ).val() || '' ) : '';
				var $submitWrapper    = $( '#whats-new-submit' );
				var titleTooltipError = ! _.isUndefined( BP_Nouveau.activity.params.post_title_tooltip_error ) ? BP_Nouveau.activity.params.post_title_tooltip_error : 'Please enter a title for your activity.';

				if ( isTitleRequired ) {
					if ( '' === postTitle ) {
						// Post title is required and empty - show title tooltip, hide topic tooltip.
						$( 'body' ).addClass( 'bb-rl-ac-title-required' );
						if ( $submitWrapper.find( '.bb-title-tooltip-wrapper' ).length === 0 ) {
							var $titleTooltipWrapper = $( '<div class="bb-title-tooltip-wrapper"><div class="bb-title-tooltip"></div></div>' );
							$titleTooltipWrapper.find( '.bb-title-tooltip' ).text( titleTooltipError );
							$submitWrapper.prepend( $titleTooltipWrapper );
						}
						// Hide topic tooltip if title is missing (priority).
						$submitWrapper.find( '.bb-topic-tooltip-wrapper' ).remove();
					} else {
						// Post title is filled - remove title tooltip and class.
						$( 'body' ).removeClass( 'bb-rl-ac-title-required' );
						$submitWrapper.find( '.bb-title-tooltip-wrapper' ).remove();
					}
				} else {
					// Post title is not required - remove title tooltip and class.
					$( 'body' ).removeClass( 'bb-rl-ac-title-required' );
					$submitWrapper.find( '.bb-title-tooltip-wrapper' ).remove();
				}

				// Validate topic content (only if title is not required or title is filled).
				if (
					! _.isUndefined( BP_Nouveau.activity.params.topics ) &&
					! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics ) &&
					BP_Nouveau.activity.params.topics.bb_is_enabled_activity_topics &&
					! _.isUndefined( BP_Nouveau.activity.params.topics.bb_is_activity_topic_required ) &&
					BP_Nouveau.activity.params.topics.bb_is_activity_topic_required &&
					! _.isUndefined( BBTopicsManager ) &&
					( ! isTitleRequired || '' !== postTitle )
				) {
					BBTopicsManager.bbTopicValidateContent( {
						self         : this,
						selector     : this.$el,
						validContent : validContent,
						class        : 'bb-rl-focus-in--empty',
						data         : this.model.attributes,
						action       : 'postValidate'
					} );
				}
			},

			mediumLink: function () {
				var value = $( '.medium-editor-toolbar-input' ).val();

				if ( value !== '' ) {
					$( '#bb-rl-whats-new-form' ).removeClass( 'bb-rl-focus-in--empty' );
				}
			},

			displayFull: function ( event ) {
				var $whatsNewForm = $( '#bb-rl-whats-new-form' );
				// Remove post update notice before opening a modal.
				if ( 6 !== this.views._views[ '' ].length && $( this.views._views[ '' ][6].$el ).hasClass( 'updated' ) ) {
					this.cleanFeedback();
					$whatsNewForm.removeClass( 'bottom-notice' );
				}

				if ( 6 !== this.views._views[ '' ].length ) {
					return;
				}

				if ( 'focusin' === event.type ) {
					$whatsNewForm.closest( 'body' ).removeClass( 'bb-rl-initial-post-form-open' ).addClass( event.type + '-post-form-open' );
				}
				this.model.on( 'change:video change:document change:media change:gif_data change:privacy, change:link_success', this.postValidate, this );

				// Remove feedback.
				var self = this;
				_.each(
					this.views._views[ '' ],
					function ( view ) {
						if ( 'message-feedback' === view.$el.prop( 'id' ) && ! view.$el.hasClass( 'noMediaError' ) ) { // Do not remove Media error message.
							self.cleanFeedback();
							self.$el.removeClass( 'has-feedback' );
						}
					}
				);

				_.each(
					this.views._views[ '' ],
					function ( view, index ) {
						if ( index > 4 ) {
							view.close(); // Remove Toolbar shown in default view.
						}
					}
				);

				$( event.target ).css(
					{
						resize: 'vertical',
						height: 'auto'
					}
				);

				// Backcompat custom fields.
				if ( true === bbRlActivity.params.backcompat ) {
					this.views.add( new bp.Views.FormOptions( { model: this.model } ) );
				}

				// Attach buttons.
				if ( ! _.isUndefined( bbRlActivity.params.buttons ) ) {
					// Global.
					bp.Nouveau.Activity.postForm.buttons.set( bbRlActivity.params.buttons );
					this.views.add(
						new bp.Views.FormButtons(
							{
								collection: bp.Nouveau.Activity.postForm.buttons,
								model: this.model
							}
						)
					);
				}

				bp.Nouveau.Activity.postForm.activityAttachments = new bp.Views.ActivityAttachments( { model: this.model } );
				this.views.add( bp.Nouveau.Activity.postForm.activityAttachments );
				bp.Nouveau.Activity.postForm.activityToolbar = new bp.Views.ActivityToolbar( { model: this.model } );
				this.views.add( bp.Nouveau.Activity.postForm.activityToolbar );

				// Initialize Post title tooltip if title is required.
				var isTitleRequired = BP_Nouveau.activity.params.is_activity_post_title_required;
				if ( isTitleRequired ) {
					$( document ).on( 'bb_display_full_form', function () {
						var $submitWrapper = $( '.bb-rl-activity-update-form.modal-popup #whats-new-submit' );
						var titleTooltipError = ! _.isUndefined( BP_Nouveau.activity.params.post_title_tooltip_error ) ? BP_Nouveau.activity.params.post_title_tooltip_error : 'Please enter a title for your activity.';
						if ( $submitWrapper.length > 0 && $submitWrapper.find( '.bb-title-tooltip-wrapper' ).length === 0 ) {
							var $titleTooltipWrapper = $( '<div class="bb-title-tooltip-wrapper"><div class="bb-title-tooltip"></div></div>' );
							$titleTooltipWrapper.find( '.bb-title-tooltip' ).text( titleTooltipError );
							$submitWrapper.prepend( $titleTooltipWrapper );
						}
					} );
				}

				this.views.add( new bp.Views.FormSubmitWrapper( { model: this.model } ) );

				var $bodyElem = $( 'body' );
				// Wrap Toolbar and submit Wrapper into footer.
				if ( $bodyElem.hasClass( event.type + '-post-form-open' ) ) {
					var $elem = $( '.bb-rl-activity-update-form #bb-rl-whats-new-form' );
					$elem.append( '<div class="bb-rl-whats-new-form-footer"></div>' );
					$elem.find( '#bb-rl-whats-new-toolbar' ).appendTo( '.bb-rl-whats-new-form-footer' );
					$elem.find( '#bb-rl-activity-form-submit-wrapper' ).appendTo( '.bb-rl-whats-new-form-footer' );

					if (
						! _.isUndefined( bbRlIsActivitySchedule ) &&
						! _.isUndefined( typeof bbRlIsActivitySchedule.params.can_schedule_in_feed ) &&
						true === bbRlIsActivitySchedule.params.can_schedule_in_feed
					) {
						$whatsNewForm.find( '.bb-schedule-post_dropdown_section' ).removeClass( 'bp-hide' );
					}

					// Add Poll button.
					if (
						! _.isUndefined( bbRlIsActivityPolls ) &&
						! _.isUndefined( typeof bbRlIsActivityPolls.params.can_create_poll_activity ) &&
						true === bbRlIsActivityPolls.params.can_create_poll_activity
					) {
						$whatsNewForm.find( '.bb-post-poll-button' ).removeClass( 'bp-hide' );
					}
				}

				if ( $( '.bb-rl-activity-update-form .bb-rl-whats-new-scroll-view' ).length ) {
					$( '.bb-rl-activity-update-form  #bb-rl-whats-new-attachments' ).appendTo( '.bb-rl-activity-update-form .bb-rl-whats-new-scroll-view' );
				} else {
					$( '.bb-rl-activity-update-form .bb-rl-whats-new-form-header, .bb-rl-activity-update-form  #bb-rl-whats-new-attachments' ).wrapAll( '<div class="bb-rl-whats-new-scroll-view"></div>' );
					$( '.bb-rl-whats-new-scroll-view' ).on(
						'scroll',
						function ( e ) {
							if ( ! ( /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test( navigator.userAgent ) ) ) {
								$( '.atwho-container #atwho-ground-whats-new .atwho-view' ).hide();
							}

							if( $( '.bb-rl-activity-form' ).hasClass( 'bb-rl-focus-in--privacy' ) ) {
								$( '.bb-rl-activity-privacy-stage' ).css( 'margin-top', '-' + $( e.currentTarget ).scrollTop() + 'px' );
							}
						}
					);

					// Hide mention dropdown while window resized.
					$( window ).on(
						'resize',
						function () {
							$( '.atwho-container #atwho-ground-whats-new .atwho-view:visible' ).hide();
						}
					);
				}
				this.updateMultiMediaOptions();

				// Trigger Media click.
				if ( window.activityMediaAction !== null ) {
					$( '.bb-rl-activity-update-form.modal-popup' ).find( '#' + window.activityMediaAction ).trigger( 'click' );
					window.activityMediaAction = null;
				}
				// Add Overlay.
				if ( $( '.bb-rl-activity-update-form .bb-rl-activity-update-form-overlay' ).length === 0 ) {
					$( '.bb-rl-activity-update-form.modal-popup' ).prepend( '<div class="bb-rl-activity-update-form-overlay"></div>' );
				}
				this.activityHideModalEvent();

				if ( $bodyElem.hasClass( event.type + '-post-form-open' ) && ! $whatsNewForm.hasClass( 'bb-rl-activity-edit' ) && ! bp.draft_suspended ) {

					if ( ! bp.draft_local_interval ) {
						bp.draft_local_interval = setInterval(
							function () {
								bp.Nouveau.Activity.postForm.storeDraftActivity();
							},
							3000
						);
					}

					if ( ! bp.draft_ajax_interval ) {
						bp.draft_ajax_interval = setInterval(
							function () {
								bp.Nouveau.Activity.postForm.postDraftActivity( false, false );
							},
							20000
						);
					}

					// Display draft activity.
					bp.Nouveau.Activity.postForm.displayDraftActivity();
				}

				if ( ! _.isUndefined( bbRlMedia ) &&
							! _.isUndefined( bbRlMedia.emoji ) &&
							(
								(
									! _.isUndefined( bbRlMedia.emoji.profile ) && bbRlMedia.emoji.profile
								) ||
								(
									! _.isUndefined( bbRlMedia.emoji.groups ) && bbRlMedia.emoji.groups
								)
							)
						) {
							var $whatsNew = $( '#bb-rl-whats-new' );
							if( $whatsNew.data('emojioneArea') ) {
								// Clean up the existing instance
								var emojiContainer = $whatsNew.closest('form').find('.bb-rl-post-emoji');

								// Remove the emojioneArea instance
								delete $whatsNew[0].emojioneArea;

								// Clean up the container
								emojiContainer.empty();
							}

							$whatsNew.emojioneArea(
								{
									standalone: true,
									hideSource: false,
									container: '#bb-rl-whats-new-toolbar .bb-rl-post-emoji',
									autocomplete: false,
									pickerPosition: 'top',
									hidePickerOnBlur: true,
									useInternalCDN: false,
									events: {
										emojibtn_click: function () {
											$whatsNew[0].emojioneArea.hidePicker();
											if ( window.getSelection && document.createRange ) { // Get caret position when user adds emoji.
												var sel = window.getSelection && window.getSelection();
												if ( sel && sel.rangeCount > 0 ) {
													window.activityCaretPosition = sel.getRangeAt( 0 );
												}
											} else {
												window.activityCaretPosition = document.selection.createRange();
											}

											// Enable post submit button.
											$whatsNewForm.removeClass( 'bb-rl-focus-in--empty' );
										},

										picker_show: function () {
											$( this.button[0] ).closest( '.bb-rl-post-emoji' ).addClass( 'active' );
										},

										picker_hide: function () {
											$( this.button[0] ).closest( '.bb-rl-post-emoji' ).removeClass( 'active' );
										},
									}
								}
							);
						}

				$( 'a.bp-suggestions-mention:empty' ).remove();
				
				// Trigger modal opened event.
				$( document ).trigger( 'bb_display_full_form' );
			},

			activityHideModalEvent: function () {

				$( document ).on(
					'keyup',
					function ( event ) {
						if ( event.keyCode === 27 && false === event.ctrlKey ) {
							var $elem = $( '.bb-rl-activity-update-form.modal-popup' );
							setTimeout(
								function () {
									$elem.find( '#bb-rl-whats-new' ).blur();

									// Save the draft first, as the close button does, so text typed just before Esc is kept.
									if ( $( '.bb-rl-activity-update-form.modal-popup' ).length && ! $( '#bb-rl-whats-new-form' ).hasClass( 'bb-rl-activity-edit' ) ) {
										bp.Nouveau.Activity.postForm.clearDraftInterval();
										bp.Nouveau.Activity.postForm.collectDraftActivity();
										bp.Nouveau.Activity.postForm.postDraftActivity( false, false );
									}

									$elem.find( '#bb-rl-aw-whats-new-reset' ).trigger( 'click' );
									// Post activity hide modal.
									var $singleActivityFormWrap = $( '#bb-rl-single-activity-edit-form-wrap' );
									if ( $singleActivityFormWrap.length ) {
											$singleActivityFormWrap.hide();
									}
								},
								0
							);
						}
					}
				);

			},

			triggerDisplayFull: function ( event ) {
				event.preventDefault();

				// Check for media click.
				if ( $( event.target ).hasClass( 'bb-rl-toolbar-button' ) || $( event.target ).parent().hasClass( 'bb-rl-toolbar-button' ) ) {
					window.activityMediaAction = $( event.target ).parent().attr( 'id' );
					if ( 'undefined' === typeof window.activityMediaAction ) {
						window.activityMediaAction = $( event.target ).attr( 'id' );
					}
				}
				if ( ! this.$el.hasClass( 'bb-rl-focus-in' ) ) {
					// Set focus on "#whats-new" to trigger 'displayFull'.
					var element           = this.$el.find( '#bb-rl-whats-new' )[ 0 ],
						element_selection = window.getSelection(),
						element_range     = document.createRange();
					element_range.setStart( element, 0 );
					element_range.setEnd( element, 0 );
					element_selection.removeAllRanges();
					element_selection.addRange( element_range );
				}
			},

			resetForm: function () {
				// Remove Post title tooltip on reset.
				$( 'body' ).removeClass( 'bb-rl-ac-title-required' );
				$( '#whats-new-submit' ).find( '.bb-title-tooltip-wrapper' ).remove();
				_.each(
					this.views._views[ '' ],
					function ( view, index ) {
						if ( index > 4 ) {
							view.close();
						}
					}
				);
				var $whatsNew          = $( '#bb-rl-whats-new' ),
					whats_new_form     = $( '#bb-rl-whats-new-form' ),
					$showToolbarButton = $( '#bb-rl-show-toolbar-button' );

				// A Ctrl+Enter submit leaves the caret in the editor, so the next
				// click fires no focus event and the composer would not reopen.
				$whatsNew.trigger( 'blur' );

				$whatsNew.css(
					{
						resize: 'none',
						height: '50px'
					}
				);
				whats_new_form.removeClass( 'bb-rl-focus-in bb-rl-focus-in--privacy bb-rl-focus-in--group bb-rl-focus-in--scroll has-draft' ).parent().removeClass( 'modal-popup' ).closest( 'body' ).removeClass( 'bb-rl-activity-modal-open' ); // remove class when reset.

				// Same frame as the hide above: the notices belong to the open
				// composer, and the member must not watch them leave separately.
				bp.Nouveau.Activity.postForm.clearDraftNotices();

				// Hide placeholder form.
				$( '#bb-rl-activity-form-placeholder' ).hide();

				$( '#bb-rl-whats-new-content' ).find( '#bb-rl-activity-id' ).val( '' ); // reset activity id if in edit mode.
				bp.Nouveau.Activity.postForm.postForm.$el.removeClass( 'bb-rl-activity-edit hide-schedule-button' );

				if ( ! _.isUndefined( bbRlActivity.params.objects ) ) {
					bp.Nouveau.Activity.postForm.postForm.$el.find( '.bb-rl-activity-privacy__label-group' ).show().find( 'input#group' ).attr( 'disabled', false ); // enable back group visibility level.
				}

				this.model.set( 'edit_activity', false );
				bp.Nouveau.Activity.postForm.editActivityData = false;

				if ( 'user' === bbRlActivity.params.object ) {
					if ( ! bbRlActivity.params.access_control_settings.can_create_activity ) {
						this.$el.addClass( 'bp-hide' );
					} else {
						this.$el.removeClass( 'bp-hide' );
					}
				}

				// Reset the model.
				this.model.clear();
				this.model.set( this.resetModel.attributes );

				whats_new_form.find( '#public.bb-rl-activity-privacy__input' ).prop( 'checked', true );
				whats_new_form.find( '#bb-rl-activity-group-ac-items .bb-rl-activity-object' ).removeClass( 'selected' );
				whats_new_form.find( '#bb-rl-activity-group-ac-items .bb-rl-activity-object__radio' ).prop( 'checked', false );

				$( '.medium-editor-toolbar' ).removeClass( 'active medium-editor-toolbar-active' );
				$showToolbarButton.removeClass( 'active' );
				$( '.medium-editor-action' ).removeClass( 'medium-editor-button-active' );
				$( '.medium-editor-toolbar-actions' ).show();
				$( '.medium-editor-toolbar-form' ).removeClass( 'medium-editor-toolbar-form-active' );
				$showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip', $showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip-show' ) );

				// Add Toolbar to show in default view.
				bp.Nouveau.Activity.postForm.activityToolbar = new bp.Views.ActivityToolbar( { model: this.model } );
				this.views.add( bp.Nouveau.Activity.postForm.activityToolbar );

				// Reset activity link preview.
				$whatsNew.removeData( 'activity-url-preview' );

				// Remove footer wrapper.
				this.$el.find( '.bb-rl-whats-new-form-footer' ).remove();

				this.updateMultiMediaOptions();

				// Closing the composer ends any borrow (suspendDraft()). The member's
				// draft loads again the next time the composer opens.
				if ( bp.draft_suspended ) {
					bp.Nouveau.Activity.postForm.resumeDraft();
				}
			},

			cleanFeedback: function () {
				_.each(
					this.views._views[ '' ],
					function ( view ) {
						if ( 'message-feedback' === view.$el.prop( 'id' ) ) {
							view.remove();
							$( '#bb-rl-whats-new-form #bb-rl-activity-header' ).css( { 'margin-bottom': 0 } );
						}
					}
				);
			},

			triggerToastMessage: function ( title, message, type, url, autoHide ) {
				$( document ).trigger( 'bb_trigger_toast_message', [ title, message, type, url, autoHide ] );
			},

			displayFeedback: function ( model ) {
				if ( _.isUndefined( this.model.get( 'errors' ) ) ) {
					this.cleanFeedback();
					this.$el.removeClass( 'has-feedback' );
				} else {
					this.cleanFeedback(); // Clean if there's any error already displayed.
					this.views.add( new bp.Views.activityFeedback( model.get( 'errors' ) ) );
					this.$el.addClass( 'has-feedback' );
					var errorHeight = this.$el.find( '#message-feedback' ).outerHeight( true );
					this.$el.find( '#bb-rl-activity-header' ).css( { 'margin-bottom': errorHeight + 'px' } );
				}
			},

			decodeHtml: function (html) {

				var txt       = document.createElement( 'textarea' );
				txt.innerHTML = html;
				return txt.value;

			},

			postUpdate: function ( event ) {
				var self = this,
					meta = {}, edit = false,
					$form = ( event && event.target && $( event.target ).is( 'form' ) ) ? $( event.target ) : self.$el;

				if ( event ) {
					if ( 'keydown' === event.type && ( 13 !== event.keyCode || ! event.ctrlKey ) ) {
						return event;
					}

					event.preventDefault();
				}

				// A post is already being sent: ignore a repeated Ctrl+Enter or submit so it is not posted twice.
				if ( self.model.get( 'posting' ) ) {
					return;
				}

				// unset all errors before submit.
				self.model.unset( 'errors' );

				// Set the content and meta from the submitted form.
				_.each(
					$form.serializeArray(),
					function ( pair ) {
						pair.name = pair.name.replace( '[]', '' );
						if ( pair.name.startsWith( 'bb-poll-question-option[' ) ) {
							pair.name = pair.name.replace( /\[\d+\]/, '' );
						}
						if ( -1 === _.indexOf( [ 'aw-whats-new-submit', 'whats-new-post-in', 'bb-schedule-activity-date-field', 'bb-schedule-activity-meridian', 'bb-schedule-activity-time-field', 'bb-poll-question-field', 'bb-poll-duration', 'bb-poll-question-option', 'bb-poll-allow-multiple-answer', 'bb-poll-allow-new-option', 'bb-rl-whats-new-title' ], pair.name ) ) {
							if ( _.isUndefined( meta[ pair.name ] ) ) {
								meta[ pair.name ] = pair.value;
							} else {
								if ( ! _.isArray( meta[pair.name] ) ) {
									meta[pair.name] = [ meta[pair.name] ];
								}

								meta[ pair.name ].push( pair.value );
							}
						}
					}
				);

				// Post content.
				var $whatsNew        = $form.find( '#bb-rl-whats-new' ),
					atwho_query      = $whatsNew.find( 'span.atwho-query' ),
					atwhoQueryLength = atwho_query.length;
				for ( var i = 0; i < atwhoQueryLength; i++ ) {
					$( atwho_query[ i ] ).replaceWith( atwho_query[ i ].innerText );
				}

				// transform other emoji into emojionearea emoji.
				$whatsNew.find( 'img.emoji' ).each(
					function ( index, Obj) {
						$( Obj ).addClass( 'emojioneemoji' );
						var emojis = $( Obj ).attr( 'alt' );
						$( Obj ).attr( 'data-emoji-char', emojis );
						$( Obj ).removeClass( 'emoji' );
					}
				);

				// Transform emoji image into emoji unicode.
				$whatsNew.find( 'img.emojioneemoji, img.bb-rl-emojioneemoji' ).replaceWith(
					function () {
						// alt is in bp_get_allowedtags() and data-emoji-char is not,
						// so a draft stored before the draft-side conversion landed
						// comes back with only alt. Fall back to it or the emoji is
						// dropped from the published post.
						return this.dataset.emojiChar || $( this ).attr( 'alt' ) || '';
					}
				);

				// Add valid line breaks.
				var content = $.trim( $whatsNew[0].innerHTML.replace( /<div>/gi, '\n' ).replace( /<\/div>/gi, '' ) );
				content     = content.replace( /&nbsp;/g, ' ' );

				self.model.set( 'content', content, { silent: true } );

				var postTitle = $form.find( '#bb-rl-whats-new-title' ).val() || '';
				if ( postTitle.length > 0 ) {
					var maxPostTitleLength = BP_Nouveau.activity.params.activity_post_title_maxlength;
					// Maximum 80 characters allowed.
					if ( postTitle.length > maxPostTitleLength ) {
						postTitle = postTitle.slice( 0, maxPostTitleLength );
					}
				}
				self.model.set( 'post_title', postTitle, { silent: true } );

				// Silently add meta.
				self.model.set( meta, { silent: true } );

				var medias      = self.model.get( 'media' ),
					modelObject = self.model.get( 'object' ),
					mediaLength = medias && medias.length;
				if ( 'group' === modelObject && ! _.isUndefined( medias ) && mediaLength ) {
					for ( var k = 0; k < mediaLength; k++ ) {
						medias[ k ].group_id = self.model.get( 'item_id' );
					}
					self.model.set( 'media', medias );
				}

				var document       = self.model.get( 'document' ),
					documentLength = document && document.length;
				if ( 'group' === modelObject && ! _.isUndefined( document ) && documentLength ) {
					for ( var d = 0; d < documentLength; d++ ) {
						document[ d ].group_id = self.model.get( 'item_id' );
					}
					self.model.set( 'document', document );
				}

				var video       = self.model.get( 'video' ),
					videoLength = video && video.length;
				if ( 'group' === modelObject && ! _.isUndefined( video ) && videoLength ) {
					for ( var v = 0; v < videoLength; v++ ) {
						video[ v ].group_id = self.model.get( 'item_id' );
					}
					self.model.set( 'video', video );
				}

				// Trigger custom event for form preparation.
				$( 'body' ).trigger( 'bb_activity_event',
					{
						type  : 'bb_activity_form_prep',
						model : self.model
					}
				);

				// validation for content editor.
				if (
					$( $.parseHTML( content ) ).text().trim() === '' &&
					( ! _.isUndefined( this.model.get( 'link_success' ) ) && true !== this.model.get( 'link_success' ) ) &&
					(
					( ! _.isUndefined( self.model.get( 'video' ) ) && ! self.model.get( 'video' ).length ) &&
					( ! _.isUndefined( self.model.get( 'document' ) ) && ! self.model.get( 'document' ).length ) &&
					( ! _.isUndefined( self.model.get( 'media' ) ) && ! self.model.get( 'media' ).length ) &&
					( ! _.isUndefined( self.model.get( 'gif_data' ) ) && ! Object.keys( self.model.get( 'gif_data' ) ).length ) &&
					( ! _.isUndefined( self.model.get( 'poll' ) ) && ! Object.keys( self.model.get( 'poll' ) ).length )
					)
				) {
					self.model.set(
						'errors',
						{
							type: 'error',
							value: bbRlActivity.params.errors.empty_post_update
						}
					);
					return false;
				}

				// update posting status true.
				self.model.set( 'posting', true );

				var data = {
					'_wpnonce_post_update': bbRlActivity.params.post_nonce
				};

				// Add the Akismet nonce if it exists.
				var bpNonceElem = $( '#_bp_as_nonce' );
				if ( bpNonceElem.length ) {
					if ( bpNonceElem.val() ) {
						data._bp_as_nonce = bpNonceElem.val();
					}
				}

				// Remove all unused model attribute.
				data = _.omit(
					_.extend( data, this.model.attributes ),
					[
						'link_images',
						'link_image_index',
						'link_image_index_save',
						'link_success',
						'link_error',
						'link_error_msg',
						'link_scrapping',
						'link_loading',
						'posting',
						'group_image',
						'can_schedule_in_feed',
						'can_create_poll_activity',
						'bb-poll-question-option',
						'poll',
						'topics',
						'bb-rl-whats-new-title'
					]
				);

				var topicSelector = $( '#buddypress .whats-new-topic-selector .bb-rl-topic-selector-list li' );
				if ( topicSelector.length ) {
					var topicId   = topicSelector.find( 'a.selected' ).data( 'topic-id' ) || 0;
					var topics    = self.model.get( 'topics' );

					// Editing a post whose topic the author can no longer pick: it is not in the list, so keep it.
					if ( ! topicId && 0 < parseInt( data.id, 10 ) && topics && 0 < parseInt( topics.topic_id, 10 ) ) {
						topicId = topics.topic_id;
					}
					data.topic_id = topicId;
				}

				// Form link preview data to pass in request if available.
				if ( self.model.get( 'link_success' ) ) {
					var images       = self.model.get( 'link_images' ),
						index        = self.model.get( 'link_image_index' ),
						indexConfirm = self.model.get( 'link_image_index_save' );
					if ( images && images.length ) {
						data = _.extend(
							data,
							{
								'link_image': images[ indexConfirm ],
								'link_image_index': index,
								'link_image_index_save' : indexConfirm
							}
						);
					}

				} else {
					data = _.omit(
						data,
						[
							'link_title',
							'link_description',
							'link_url'
						]
					);
				}

				// check if edit activity.
				if ( self.model.get( 'id' ) > 0 ) {
					edit      = true;
					data.edit = 1;

					if ( ! bp.privacyEditable ) {
						data.privacy = bp.privacy;
					}
				}

				// Some firewalls restrict iframe tag in form post like wordfence.
				if (
					! _.isUndefined( data.link_description ) &&
					! _.isUndefined( data.link_embed ) &&
					true === data.link_embed
				) {
					data.link_description = '';
				}

				// Trigger custom event for form data.
				$( 'body' ).trigger( 'bb_activity_event',
					{
						type  : 'bb_activity_form_data',
						model : self.model,
						data  : data
					}
				);

				// Force post_title from visible input right before send - ensures cleared title is always sent.
				var $titleEl = $form.find( 'input#bb-rl-whats-new-title, input.bb-rl-whats-new-title' ).first();
				if ( ! $titleEl.length ) {
					$titleEl = $( 'input#bb-rl-whats-new-title, input.bb-rl-whats-new-title' ).filter( ':visible' ).first();
				}
				data.post_title = $titleEl.length ? ( $titleEl.val() || '' ).trim() : ( self.model.get( 'post_title' ) || '' );
				if ( data.post_title.length > 0 && BP_Nouveau.activity.params.activity_post_title_maxlength ) {
					data.post_title = data.post_title.slice( 0, BP_Nouveau.activity.params.activity_post_title_maxlength );
				}
				// Explicit flag when user cleared title during edit - ensures empty is saved even if empty params are stripped.
				if ( edit && data.post_title.length === 0 ) {
					data.post_title_cleared = 1;
				}

				// Tell the server which draft this composer was writing and the
				// versions it was built on, so the publish clears only that draft
				// and never one the member was not shown. An edit clears none.
				var publish_draft_base = ( bp.draft_base || [ 'none' ] ).slice( 0 );

				if ( bp.draft_inflight && ! _.isUndefined( bp.draft_activity ) && bp.draft_inflight.key === bp.draft_activity.data_key ) {
					publish_draft_base = _.uniq( publish_draft_base.concat( [ bp.draft_inflight.rev ] ) ).slice( -8 );

					// The save is cancelled below, but PHP may still store it. Keep
					// its revision acceptable for the next autosave too, or a failed
					// publish leaves the member's own save as a conflict (D-01).
					bp.draft_base = publish_draft_base.slice( 0 );
				}

				// A post written while the composer is borrowed (suspendDraft()) is
				// not the member's draft, so it must not dispose of it.
				data.bb_draft_key  = ( ! edit && ! bp.draft_suspended && ! _.isUndefined( bp.draft_activity ) && bp.draft_activity.data_key ) ? bp.draft_activity.data_key : '';
				data.bb_draft_base = publish_draft_base.join( ',' );

				if ( bp.draft_ajax_request ) {
					bp.draft_ajax_request.abort();
				}

				bp.draft_publishing = true;

				bp.ajax.post( 'post_update', data ).done(
					function ( response ) {
						bp.draft_publishing = false;

						// check if edit activity then scroll up 1px so image will load automatically.
						if ( self.model.get( 'id' ) > 0 ) {
							$( 'html, body' ).animate(
								{
									scrollTop: $( window ).scrollTop() + 1
								}
							);
						}

						// At first, hide the modal.
						bp.Nouveau.Activity.postForm.postActivityEditHideModal();

						var store       = bp.Nouveau.getStorage( 'bp-activity' ),
							searchTerms = $( '[data-bp-search="activity"] input[type="search"]' ).val(), matches = {},
							toPrepend   = false;

						// Look for matches if the stream displays search results.
						if ( searchTerms ) {
							searchTerms = new RegExp( searchTerms, 'im' );
							matches     = response.activity.match( searchTerms );
						}

						/**
						 * Before injecting the activity into the stream, we need to check the filter
						 * and search terms are consistent with it when posting from a single item or
						 * from the Activity directory.
						 */
						if ( ( ! searchTerms || matches ) ) {
							toPrepend = ! store.filter || 0 === parseInt( store.filter, 10 ) || 'activity_update' === store.filter;
						}

						/**
						 * "My Groups" tab is active.
						 */
						if ( toPrepend && response.is_directory ) {
							toPrepend = ( 'all' === store.scope && ( 'user' === self.model.get( 'object' ) || 'group' === self.model.get( 'object' ) ) ) || ( self.model.get( 'object' ) + 's' === store.scope );
						}

						/**
						 * In the user activity timeline, user is posting on other user's timeline
						 * it will not have activity to prepend/append because of scope and privacy.
						 */
						if ( '' === response.activity && response.is_user_activity && response.is_active_activity_tabs ) {
							toPrepend = false;
						}

						var medias       = self.model.get( 'media' ),
							mediasLength = medias && medias.length;
						if ( ! _.isUndefined( medias ) && mediasLength ) {
							for ( var k = 0; k < mediasLength; k++ ) {
								medias[ k ].saved = true;
							}
							self.model.set( 'media', medias );
						}

						var link_embed = false;
						if ( true === self.model.get( 'link_embed' ) ) {
							link_embed = true;
						}

						var documents       = self.model.get( 'document' ),
							documentsLength = documents && documents.length;
						if ( ! _.isUndefined( documents ) && documentsLength ) {
							for ( var d = 0; d < documentsLength; d++ ) {
								documents[ d ].saved = true;
							}
							self.model.set( 'document', documents );
						}

						var videos       = self.model.get( 'video' ),
							videosLength = videos && videos.length;
						if ( ! _.isUndefined( videos ) && videosLength ) {
							for ( var v = 0; v < videosLength; v++ ) {
								videos[ v ].saved = true;
							}
							self.model.set( 'video', videos );
						}

						// Trigger custom event for post-success handling.
						$( 'body' ).trigger( 'bb_activity_event',
							{
								type     : 'bb_activity_post_success',
								model    : self.model,
								response : response
							}
						);

						if ( '' === self.model.get( 'id' ) || 0 === parseInt( self.model.get( 'id' ) ) ) {
							// Reset draft activity.
							bp.Nouveau.Activity.postForm.resetDraftActivity( false );

							// The server kept a stored draft this composer was not
							// showing, so the next load must offer it, not skip it.
							if ( response.draft_kept ) {
								$.removeCookie( bp.draft_activity.data_key );
							}
						}

						// Reset the form.
						self.resetForm();

						// Trigger Toast message if it is a scheduled post.
						if ( 'scheduled' === data.activity_action_type ) {
							var title    = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.EditSuccessScheduleTitle : '',
								desc     = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.EditSuccessScheduleDesc : '',
								LinkText = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.EditViewSchedulePost : '';

							if ( ! data.edit_activity ) { // It's a new scheduled post.
								title    = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.successScheduleTitle : '';
								desc     = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.successScheduleDesc : '';
								LinkText = 'undefined' !== typeof bbRlIsActivitySchedule ? bbRlIsActivitySchedule.strings.viewSchedulePosts : '';
							}

							if ( '' !== title && '' !== desc && '' !== LinkText ) {
								var scheduleUrl = '';
								if ( ! _.isUndefined( data.privacy ) && 'group' === data.privacy && ! _.isUndefined( data.group_url ) ) {
									scheduleUrl = data.group_url + '?action=scheduled_posts';
								}
								Backbone.trigger(
									'triggerToastMessage',
									title,
									'<div>' + desc + ' <span class="toast-messages-action_link bb-view-scheduled-posts"> ' + LinkText + '</span></div>',
									'success',
									scheduleUrl,
									true
								);
							}
						}

						// Prevent activity from being prepended if it doesn't belong to the current topic.
						var currentTopicSlug = new URLSearchParams( window.location.search ).get( 'bb-topic' );
						if ( currentTopicSlug && '' !== response.activity ) {
							var activityData = response.activity.match( /data-bp-activity="([^"]*)"/ );
							if ( activityData && activityData[1] ) {
								var parsedData = JSON.parse(self.decodeHtml( activityData[1] ) );
								if (
									!_.isUndefined( parsedData.topics ) &&
									!_.isUndefined( parsedData.topics.topic_slug ) &&
									parsedData.topics.topic_slug !== currentTopicSlug
								) {
									toPrepend = false;
								}
							}
						}

						var activityElemSel = $( '#bb-rl-activity-' + response.id );

						// Display a successful feedback if the activity is not consistent with the displayed stream.
						if ( ! toPrepend ) {

							self.views.add(
								new bp.Views.activityFeedback(
									{
										value: response.message,
										type: 'updated'
									}
								)
							);
							$( '#bb-rl-whats-new-form' ).addClass( 'bottom-notice' );

							// Edit activity.
						} else if ( edit && 'scheduled' !== data.activity_action_type && activityElemSel.length ) {
							activityElemSel.replaceWith( response.activity );

							// Extract value of data-bp-activity.
							var start_index              = response.activity.indexOf( 'data-bp-activity="' ) + 'data-bp-activity="'.length,
								end_index                = response.activity.indexOf( '"', start_index ),
								data_bp_activity         = response.activity.substring( start_index, end_index ),
								decoded_data_bp_activity = self.decodeHtml( data_bp_activity ),
								parsed_data_bp_activity  = JSON.parse( decoded_data_bp_activity ); // Parse data-bp-activity attribute value as JSON.

							// Handle HTML entities in the content.
							// Update the content property with the decoded content.
							parsed_data_bp_activity.content = $( '<div>' ).html( parsed_data_bp_activity.content ).html();

							var activity_modal_item     = $( '#bb-rl-activity-modal .bb-rl-activity-list .activity-item' ),
								activity_target         = activity_modal_item.find( '.bb-rl-activity-content' ).find( '.bb-rl-activity-inner' ),
								activity_privacy_status = activity_modal_item.find( '.bb-rl-media-privacy-wrap' ).find( '.privacy-wrap' ).find( '.privacy' ),
								activity_privacy_list   = activity_modal_item.find( '.bb-rl-media-privacy-wrap' ).find( '.activity-privacy li' );
							if ( activity_modal_item.length > 0 ) {
								var content = activityElemSel.find( '.bb-rl-activity-content' ).find( '.bb-rl-activity-inner' ).html();
								activity_target.empty();
								activity_target.append( content );
								activity_modal_item.data( 'bp-activity', parsed_data_bp_activity );
								activity_privacy_status.removeClass().addClass( 'privacy selected ' + parsed_data_bp_activity.privacy );
								activity_privacy_list.removeClass( 'selected' );
								activity_privacy_list.filter(
									function () {
										return $( this ).hasClass( parsed_data_bp_activity.privacy );
									}
								).addClass( 'selected' );
							}

							// Trigger GIF autoplay check for edited activity
							// Use setTimeout to ensure DOM is updated and video elements are rendered
							setTimeout( function() {
								if ( 'undefined' !== typeof bp.Nouveau.Media && 'function' === typeof bp.Nouveau.Media.autoPlayGifVideos ) {
									bp.Nouveau.Media.autoPlayGifVideos();
								}
							}, 100 );

							// Inject the activity into the stream only if it hasn't been done already (HeartBeat).
						} else if ( ! activityElemSel.length ) {

							// It's the very first activity, let's make sure the container can welcome it!.
							if ( ! $( '#bb-rl-activity-stream ul.bb-rl-activity-list' ).length ) {
								$( '#bb-rl-activity-stream' ).html( $( '<ul></ul>' ).addClass( 'bb-rl-activity-list bb-rl-item-list bb-rl-list' ) );
							}

							// Check if there is a pinned activity with .bb-pinned class.
							var pinned_activity = $( '#bb-rl-activity-stream ul.bb-rl-activity-list li:first.bb-pinned' );

							if ( pinned_activity.length > 0 ) {

								// If a pinned activity with .bb-pinned class is found, insert after it.
								bp.Nouveau.inject( '#bb-rl-activity-stream ul.bb-rl-activity-list li:first.bb-pinned', response.activity, 'after' );
							} else {

								// Prepend the activity.
								bp.Nouveau.inject( '#bb-rl-activity-stream ul.bb-rl-activity-list', response.activity, 'prepend' );
							}

							// replace dummy image with original image by faking scroll event.
							jQuery( window ).scroll();

							// Trigger GIF autoplay check for newly posted activity
							// Use setTimeout to ensure DOM is updated and video elements are rendered
							setTimeout( function() {
								if ( 'undefined' !== typeof bp.Nouveau.Media && 'function' === typeof bp.Nouveau.Media.autoPlayGifVideos ) {
									bp.Nouveau.Media.autoPlayGifVideos();
								}
							}, 100 );

							if ( link_embed ) {
								if ( ! _.isUndefined( window.instgrm ) ) {
									window.instgrm.Embeds.process();
								}
								if ( ! _.isUndefined( window.FB ) && ! _.isUndefined( window.FB.XFBML ) ) {
									window.FB.XFBML.parse( $( document ).find( '#bb-rl-activity-' + response.id ).get( 0 ) );
								}
							}
						}

						// Loose post form textarea focus for Safari.
						if ( navigator.userAgent.includes( 'Safari' ) && ! navigator.userAgent.includes( 'Chrome' ) ) {
							$( 'input' ).focus().blur();
						}
					}
				).fail(
					function ( response ) {
						bp.draft_publishing = false;
						self.model.set( 'posting', false );
						self.model.set(
							'errors',
							{
								type: 'error',
								value:  undefined === response.message ? bbRlActivity.params.errors.post_fail : response.message
							}
						);
					}
				);
			},

			updateMultiMediaOptions: function () {

				if ( ! _.isUndefined( bbRlMedia ) ) {
					bp.mediaUtilities.handleMediaSupport(
						{
							triggerEvent           : true, // Trigger Backbone events.
							closeDropzone          : false, // Close dropzone.
							bypassValidateDropZone : true,
						},
						this.model
					);
				}
			},

			updateMultiMediaToolbar: function () {

				if ( ! _.isUndefined( bbRlMedia ) ) {
					bp.mediaUtilities.handleMediaSupport(
						{
							triggerEvent           : false, // Trigger Backbone events.
							closeDropzone          : true, // Close dropzone.
							bypassValidateDropZone : true,
						},
						this.model
					);
				}
			},

			onError: function ( error, type ) {
				var erroType = type || 'error';
				this.model.unset( 'errors' );
				this.model.set(
					'errors',
					{
						type: erroType,
						value: error
					}
				);
			},

			discardDraftActivity: function () {

				// A conflict or a "not loaded" outcome stops every request for this
				// key in this page view, a discard included: the composer is not
				// based on the stored draft. Clearing it anyway hid a draft that came
				// back on the next load, so keep the composer and say why (F-09).
				if ( bp.draft_conflict || bp.draft_save_blocked ) {
					bp.Nouveau.Activity.postForm.showDraftFeedback( bbRlActivity.params.draft_discard_failed_message || '' );

					return;
				}

				// A discard deletes the draft's files; onClose() turns that off otherwise.
				bp.draft_activity.is_discard_draft_activity = true;

				// Reset view data.
				_.each(
					this.views._views[ '' ],
					function ( view, index ) {
						if ( index > 4 ) {
							view.close();
						}
					}
				);

				var $whatsNew                = $( '#bb-rl-whats-new' );
				var $activityFormPlaceholder = $( '#bb-rl-activity-form-placeholder' );
				$whatsNew.css(
					{
						resize: 'none',
						height: '50px'
					}
				);

				// Hide placeholder form.
				$activityFormPlaceholder.hide();

				$( '#bb-rl-whats-new-content' ).find( '#bb-rl-activity-id' ).val( '' ); // reset activity id if in edit mode.
				bp.Nouveau.Activity.postForm.postForm.$el.removeClass( 'bb-rl-activity-edit' );

				if ( ! _.isUndefined( bbRlActivity.params.objects ) ) {
					// enable back group visibility level.
					bp.Nouveau.Activity.postForm.postForm.$el.find( '.bb-rl-activity-privacy__label-group' ).show().find( 'input#group' ).attr( 'disabled', false );
				}

				this.model.set( 'edit_activity', false );
				bp.Nouveau.Activity.postForm.editActivityData = false;

				if ( 'user' === bbRlActivity.params.object ) {
					if ( ! bbRlActivity.params.access_control_settings.can_create_activity ) {
						this.$el.addClass( 'bp-hide' );
					} else {
						this.$el.removeClass( 'bp-hide' );
					}
				}

				// Remove topic data from draft activity data.
				if ( bp.draft_activity.data.topics ) {
					delete bp.draft_activity.data.topics;
				}

				// Reset the model.
				this.model.clear();
				this.model.set( this.resetModel.attributes );

				// Remove footer wrapper.
				this.$el.find( '.bb-rl-whats-new-form-footer' ).remove();

				// Reset view.
				var whats_new_form     = $( '#bb-rl-whats-new-form' ),
					$showToolbarButton = $( '#bb-rl-show-toolbar-button' );

				whats_new_form.find( '#public.bb-rl-activity-privacy__input' ).prop( 'checked', true );
				whats_new_form.find( '#bb-rl-activity-group-ac-items .bb-rl-activity-object__radio' ).prop( 'checked', false ).removeAttr( 'checked' );
				whats_new_form.find( '#bb-rl-activity-group-ac-items .bb-rl-radio-style.selected' ).removeClass( 'selected' );

				$( '.medium-editor-toolbar' ).removeClass( 'active medium-editor-toolbar-active' );
				$showToolbarButton.removeClass( 'active' );
				$( 'medium-editor-action' ).removeClass( 'medium-editor-button-active' );
				$( '.medium-editor-toolbar-actions' ).show();
				$( '.medium-editor-toolbar-form' ).removeClass( 'medium-editor-toolbar-form-active' );
				$showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip', $showToolbarButton.parent( '.bb-rl-show-toolbar' ).attr( 'data-bp-tooltip-show' ) );

				// Add Toolbar to show in default view.
				bp.Nouveau.Activity.postForm.activityAttachments = new bp.Views.ActivityAttachments( { model: this.model } );
				this.views.add( bp.Nouveau.Activity.postForm.activityAttachments );
				bp.Nouveau.Activity.postForm.activityToolbar = new bp.Views.ActivityToolbar( { model: this.model } );
				this.views.add( bp.Nouveau.Activity.postForm.activityToolbar );
				this.views.add( new bp.Views.FormSubmitWrapper( { model: this.model } ) );

				// Wrap Toolbar and submit Wrapper into footer.
				if ( $( 'body' ).hasClass( 'focusin-post-form-open' ) ) {
					var $elem = $( '.bb-rl-activity-update-form #bb-rl-whats-new-form' );
					$elem.append( '<div class="bb-rl-whats-new-form-footer"></div>' );
					$elem.find( '#bb-rl-whats-new-toolbar' ).appendTo( '.bb-rl-whats-new-form-footer' );
					$elem.find( '#bb-rl-activity-form-submit-wrapper' ).appendTo( '.bb-rl-whats-new-form-footer' );
				}

				if ( $( '.bb-rl-activity-update-form .bb-rl-whats-new-scroll-view' ).length ) {
					$( '.bb-rl-activity-update-form  #bb-rl-whats-new-attachments' ).appendTo( '.bb-rl-activity-update-form .bb-rl-whats-new-scroll-view' );
				} else {
					$( '.bb-rl-activity-update-form .bb-rl-whats-new-form-header, .bb-rl-activity-update-form #bb-rl-whats-new-attachments' ).wrapAll( '<div class="bb-rl-whats-new-scroll-view"></div>' );
					$( '.bb-rl-whats-new-scroll-view' ).on(
						'scroll',
						function () {
							if ( ! (
								/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test( navigator.userAgent )
							) ) {
								$( '.atwho-container #atwho-ground-whats-new .atwho-view' ).hide();
							}
						}
					);

					// Hide mention dropdown while window resized.
					$( window ).on(
						'resize',
						function () {
							$( '.atwho-container #atwho-ground-whats-new .atwho-view:visible' ).hide();
						}
					);
				}

				// Topic validates while discard draft activity.
				if ( $( '.whats-new-topic-selector:visible' ).length ) {
					this.postValidate();
				}

				this.updateMultiMediaOptions();

				// Reinitialize emoji.
				if ( ! _.isUndefined( bbRlMedia ) &&
							! _.isUndefined( bbRlMedia.emoji ) &&
							(
								(
									! _.isUndefined( bbRlMedia.emoji.profile ) && bbRlMedia.emoji.profile
								) ||
								(
									! _.isUndefined( bbRlMedia.emoji.groups ) && bbRlMedia.emoji.groups
								)
							)
						) {
							var $bbRlWhatNew     = $( '#bb-rl-whats-new' );
							var $bbRlWhatNewForm = $( '#bb-rl-whats-new-form' );
							if( $bbRlWhatNew.data('emojioneArea') ) {
								// Clean up the existing instance
								var emojiContainer = $bbRlWhatNew.closest('form').find('.bb-rl-post-emoji');

								// Remove the emojioneArea instance
								delete $bbRlWhatNew[0].emojioneArea;

								// Clean up the container
								emojiContainer.empty();
							}

							$bbRlWhatNew.emojioneArea(
								{
									standalone: true,
									hideSource: false,
									container: '#bb-rl-whats-new-toolbar .bb-rl-post-emoji',
									autocomplete: false,
									pickerPosition: 'top',
									hidePickerOnBlur: true,
									useInternalCDN: false,
									events: {
										emojibtn_click: function () {
											$bbRlWhatNew[0].emojioneArea.hidePicker();
											if ( window.getSelection && document.createRange ) { // Get caret position when user adds emoji.
												var sel = window.getSelection && window.getSelection();
												if ( sel && sel.rangeCount > 0 ) {
													window.activityCaretPosition = sel.getRangeAt( 0 );
												}
											} else {
												window.activityCaretPosition = document.selection.createRange();
											}

											// Enable post submit button.
											$bbRlWhatNewForm.removeClass( 'bb-rl-focus-in--empty' );
										},

										picker_show: function () {
											$( this.button[0] ).closest( '.bb-rl-post-emoji' ).addClass( 'active' );
										},

										picker_hide: function () {
											$( this.button[0] ).closest( '.bb-rl-post-emoji' ).removeClass( 'active' );
										},
									}
								}
							);
						}

				// Delete the activity from the database.
				bp.Nouveau.Activity.postForm.resetDraftActivity( true );
			},
		}
	);

	bp.Views.PostFormPlaceholder = bp.View.extend(
		{
			tagName: 'form',
			className: 'bb-rl-activity-form-placeholder',
			id: 'bb-rl-whats-new-form-placeholder',

			initialize: function () {
				this.model = new bp.Models.Activity(
					_.pick(
						bbRlActivity.params,
						[ 'user_id', 'item_id', 'object' ]
					)
				);

				// Clone the model to set the resetted one.
				this.resetModel = this.model.clone();

				this.views.set(
					[
						new bp.Views.UserStatusHuddle( { model: this.model } ),
						new bp.Views.FormPlaceholderContent( { activity: this.model, model: this.model } ),
					]
				);

			},

		}
	);

	bp.Views.FormPlaceholderContent = bp.View.extend(
		{
			tagName: 'div',
			id: 'bb-rl-whats-new-content-placeholder',

			initialize: function () {
				this.$el.html( $( '<div></div>' ).prop( 'id', 'bb-rl-whats-new-textarea-placeholder' ) );
				this.views.set( '#bb-rl-whats-new-textarea-placeholder', new bp.Views.WhatsNewPlaceholder() );
			},
		}
	);

	bp.Views.WhatsNewPlaceholder = bp.View.extend(
		{
			tagName: 'div',
			className: 'bb-rl-suggestions-placehoder',
			id: 'bb-rl-whats-new-placeholder',
			attributes: {
				name: 'whats-new-placeholder',
				cols: '50',
				rows: '4',
				placeholder: bbRlActivity.strings.whatsnewPlaceholder,
				'aria-label': bbRlActivity.strings.whatsnewLabel,
				contenteditable: true,
			},
		}
	);

	bp.Views.PostGifProfile = bp.View.extend(
		{
			initialize: function () {
				// check gif is enable in profile or not.
				var $postGif = $( '#bb-rl-whats-new-toolbar .bb-rl-post-gif' );
				if ( _.isUndefined( bbRlMedia ) || _.isUndefined( bbRlMedia.gif ) || ( !_.isUndefined( bbRlMedia.gif.profile ) && bbRlMedia.gif.profile === false ) || _.isUndefined( bbRlMedia.gif_api_key ) || bbRlMedia.gif_api_key === '' ) {
					$postGif.removeClass( 'active' ).addClass( 'bb-rl-post-gif-hide' );
				} else {
					$postGif.removeClass( 'bb-rl-post-gif-hide' );
				}
			},
		}
	);

	bp.Views.PostGifGroup = bp.View.extend(
		{
			initialize: function () {
				// check gif is enable in groups or not.
				var $postGif = $( '#bb-rl-whats-new-toolbar .bb-rl-post-gif' );
				if ( _.isUndefined( bbRlMedia ) || _.isUndefined( bbRlMedia.gif ) || ( !_.isUndefined( bbRlMedia.gif.groups ) && bbRlMedia.gif.groups === false ) || _.isUndefined( bbRlMedia.gif_api_key ) || bbRlMedia.gif_api_key === '' ) {
					$postGif.removeClass( 'active' ).addClass( 'bb-rl-post-gif-hide' );
				} else {
					$postGif.removeClass( 'bb-rl-post-gif-hide' );
				}
			},
		}
	);

	bp.mediaUtilities                    = bp.mediaUtilities || {};
	bp.mediaUtilities.handleMediaSupport = function ( options, model ) {
		var typeSupport          = $( '#bb-rl-whats-new-toolbar' ),
			$postEmoji           = $( '#bb-rl-editor-toolbar .bb-rl-post-emoji' ),
			$whatsNewAttachments = $( '#bb-rl-whats-new-attachments' ),
			context              = model && ! _.isUndefined( model.get( 'object' ) ) ? model.get( 'object' ) : 'user',
			types                = ['media', 'document', 'video'];

		types.forEach(
			function ( type ) {
				var subtype        = type,
				activityKeyGroup   = 'group_' + type,
				activityKeyProfile = 'profile_' + type;
				if ( 'group' === context ) {
					if ( false === ( 'video' === type ? bbRlVideo[ activityKeyGroup ] : bbRlMedia[ activityKeyGroup ] ) ) {
						var validateDropZone = false;
						if (
						'undefined' === typeof options.dropzoneObj ||
						null === options.dropzoneObj ||
						'bb-rl-activity-post-' + type + '-uploader' === options.dropzoneObj.element.id
						) {
								validateDropZone = true;
						}
						if ( validateDropZone || options.bypassValidateDropZone ) {
							typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
							if ( options.triggerEvent ) {
								Backbone.trigger( 'activity_' + type + '_close' );
							}
						}
						if ( options.closeDropzone ) {
							$whatsNewAttachments.find( '.dropzone.media-dropzone' ).removeClass( 'open dz-clickable' ).addClass( 'closed' );
						}
					} else {
						typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'bb-rl-' + type + '-support-hide' );
					}
				} else {
					if ( false === ( 'video' === type ? bbRlVideo[ activityKeyProfile ] : bbRlMedia[ activityKeyProfile ] ) ) {
						typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'active' ).addClass( 'bb-rl-' + type + '-support-hide' );
						$whatsNewAttachments.find( '.dropzone.media-dropzone' ).removeClass( 'open dz-clickable' ).addClass( 'closed' );
					} else {
						typeSupport.find( '.bb-rl-post-' + subtype + '.bb-rl-' + type + '-support' ).removeClass( 'bb-rl-' + type + '-support-hide' );
					}
				}
			}
		);

		var emojiElement = $( '#bb-rl-whats-new-textarea' ).find( 'img.emojioneemoji' ),
			contextKey   = context === 'groups' ? 'groups' : 'profile';
		if ( 'groups' === context ) {
			bp.Nouveau.Activity.postForm.postGifGroup = new bp.Views.PostGifGroup( { model : this.model } );
		} else {
			bp.Nouveau.Activity.postForm.postGifProfile = new bp.Views.PostGifProfile( { model : this.model } );
		}

		// Check if emoji is enabled for the current context.
		if ( ! _.isUndefined( bbRlMedia ) && ! _.isUndefined( bbRlMedia.emoji ) && ! _.isUndefined( bbRlMedia.emoji[ contextKey ] ) && false === bbRlMedia.emoji[ contextKey ] ) {
			bp.Nouveau.Activity.postForm.unwrapEmoji( emojiElement );
			$postEmoji.addClass( 'bb-rl-post-emoji-hide' );
		} else {
			$postEmoji.removeClass( 'bb-rl-post-emoji-hide' );
		}
		$( '.medium-editor-toolbar' ).removeClass( 'active medium-editor-toolbar-active' );
	};

	bp.Nouveau.Activity.postForm.start();

} )( bp, jQuery );
