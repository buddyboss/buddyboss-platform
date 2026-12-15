<?php
/**
 * Messages functions
 *
 * @since BuddyPress 3.0.0
 * @version 3.1.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Enqueue styles for the Messages UI (mentions).
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $styles Optional. The array of styles to enqueue.
 *
 * @return array The same array with the specific messages styles.
 */
function bboss_nouveau_messages_enqueue_styles( $styles = array() ) {
	if ( ! bboss_is_user_messages() ) {
		return $styles;
	}

	return array_merge(
		$styles,
		array(
			'bp-nouveau-messages-at' => array(
				'file'         => bboss()->plugin_url . 'bboss-core/css/mentions%1$s%2$s.css',
				'dependencies' => array( 'bp-nouveau' ),
				'version'      => bboss_get_version(),
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_enqueue_styles' ) && ! function_exists( 'bp_nouveau_messages_enqueue_styles' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_enqueue_styles()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_enqueue_styles() instead.
	 */
	function bp_nouveau_messages_enqueue_styles( $styles = array() ) {
		return bboss_nouveau_messages_enqueue_styles( $styles );
	}
}
// @bbwt-com-end compat-layer


/**
 * Register Scripts for the Messages component
 *
 * @since BuddyPress 3.0.0
 * @since BuddyBoss 3.8.3 The messages script depends on bb-popup.
 *
 * @param array $scripts The array of scripts to register
 *
 * @return array The same array with the specific messages scripts.
 */
function bboss_nouveau_messages_register_scripts( $scripts = array() ) {
	if ( ! isset( $scripts['bp-nouveau'] ) ) {
		return $scripts;
	}

	return array_merge(
		$scripts,
		array(
			'bp-nouveau-messages-at' => array(
				'file'         => bboss()->plugin_url . 'bboss-core/js/mentions%s.js',
				'dependencies' => array( 'bp-nouveau', 'jquery', 'jquery-atwho' ),
				'version'      => bboss_get_version(),
				'footer'       => true,
			),
			'bp-nouveau-messages'    => array(
				'file'         => 'js/buddypress-messages%s.js',
				'dependencies' => array( 'bp-nouveau', 'json2', 'wp-backbone', 'bp-nouveau-messages-at', 'bp-select2', 'bb-popup' ),
				'footer'       => true,
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_register_scripts' ) && ! function_exists( 'bp_nouveau_messages_register_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_register_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_register_scripts() instead.
	 */
	function bp_nouveau_messages_register_scripts( $scripts = array() ) {
		return bboss_nouveau_messages_register_scripts( $scripts );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue the messages scripts
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_enqueue_scripts() {
	if ( ! bboss_is_user_messages() ) {
		return;
	}

	wp_enqueue_script( 'wp-embed' );
	wp_enqueue_script( 'bp-nouveau-messages' );
	wp_enqueue_script( 'bp-select2' );
	wp_enqueue_script( 'bp-medium-editor' );
	wp_enqueue_style( 'bp-medium-editor' );
	wp_enqueue_style( 'bp-medium-editor-beagle' );

	/**
	 * Split each js template to its own file. Easier for child theme to
	 * overwrite individual parts.
	 *
	 * @version Buddyboss 1.0.0
	 */
	$template_parts = apply_filters(
		'bp_messages_js_template_parts',
		array(
			'parts/bboss-messages-feedback',
			'parts/bboss-messages-loading',
			'parts/bboss-messages-hook',
			'parts/bboss-messages-form',
			'parts/bboss-messages-editor',
			'parts/bboss-messages-paginate',
			'parts/bboss-messages-filters',
			'parts/bboss-messages-thread',
			'parts/bboss-messages-single-header',
			'parts/bboss-messages-single-load-more',
			'parts/bboss-messages-single-list',
			'parts/bboss-messages-single',
			'parts/bboss-messages-editor-toolbar',
			'parts/bboss-messages-formatting-toolbar',
			'parts/bboss-messages-media',
			// @bbwt-com-start addons-media
			'parts/bp-messages-document',
			'parts/bp-messages-video',
			'parts/bboss-messages-attached-gif',
			// @bbwt-com-end addons-media
			// @bbwt-com-start addons-media
			'parts/bboss-messages-gif-media-search-dropdown',
			'parts/bboss-messages-gif-result-item',
			// @bbwt-com-end addons-media
			'parts/bboss-messages-no-threads',
			'parts/bboss-messages-search-no-threads',
			'parts/bboss-messages-filter-loader',
			'parts/bboss-messages-empty-single-list',
			'parts/bboss-messages-no-archived-threads',
			'parts/bboss-messages-archived-nav',
			'parts/bboss-messages-unarchived-nav',
		)
	);

	foreach ( $template_parts as $template_part ) {
		bboss_get_template_part( 'common/js-templates/messages/' . $template_part );
	}

	// Add The tiny MCE init specific function.
	add_filter( 'tiny_mce_before_init', 'bp_nouveau_messages_at_on_tinymce_init', 10, 2 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_enqueue_scripts' ) && ! function_exists( 'bp_nouveau_messages_enqueue_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_enqueue_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_enqueue_scripts() instead.
	 */
	function bp_nouveau_messages_enqueue_scripts() {
		return bboss_nouveau_messages_enqueue_scripts();
	}
}
// @bbwt-com-end compat-layer


/**
 * Localize the strings needed for the messages UI
 *
 * @since BuddyPress 3.0.0
 *
 * @param  array $params Associative array containing the JS Strings needed by scripts
 * @return array         The same array with specific strings for the messages UI if needed.
 */
function bboss_nouveau_messages_localize_scripts( $params = array() ) {
	if ( ! bboss_is_user_messages() ) {
		return $params;
	}

	$current_thread_type = '';
	if ( bboss_is_messages_component() && is_user_logged_in() ) {
		$current_thread_type = 'unarchived';
		if ( 'archived' === bboss_current_action() ) {
			$current_thread_type = 'archived';
		}
	}

	$params['messages'] = array(
		'i18n'                       => array(
			'search_recipients' => __( 'Search members', 'buddyboss' ),
		),
		'errors'                     => array(
			'send_to'         => __( 'Please add at least one recipient.', 'buddyboss' ),
			'message_content' => __( 'Please add some content to your message.', 'buddyboss' ),
			'no_messages'     => __( 'Sorry, no messages were found.', 'buddyboss' ),
			'media_fail'      => __( 'To change the media type, remove existing media from your post.', 'buddyboss' ),
		),
		'nonces'                     => array(
			'send'           => wp_create_nonce( 'messages_send_message' ),
			'load_recipient' => wp_create_nonce( 'messages_load_recipient' ),
		),
		'loading'                    => __( 'Loading messages.', 'buddyboss' ),
		'doingAction'                => array(
			'read'          => __( 'Marking read.', 'buddyboss' ),
			'unread'        => __( 'Marking unread.', 'buddyboss' ),
			'delete'        => __( 'Deleting messages.', 'buddyboss' ),
			'star'          => __( 'Starring messages.', 'buddyboss' ),
			'unstar'        => __( 'Unstarring messages.', 'buddyboss' ),
			'hide_thread'   => __( 'Archiving conversation.', 'buddyboss' ),
			'unhide_thread' => __( 'Unarchiving conversation.', 'buddyboss' ),
		),
		'type_message'               => __( 'Write a message...', 'buddyboss' ),
		'delete_confirmation'        => __( 'Are you sure you want to permanently delete all of your messages from this conversation? This cannot be undone.', 'buddyboss' ),
		'delete_thread_confirmation' => __( 'As a site admin you are able to delete conversations. Are you sure you want to permanently delete this conversation and all of its messages? This cannot be undone.', 'buddyboss' ),
		'bulk_actions'               => bboss_nouveau_messages_get_bulk_actions(),
		'howtoBulk'                  => __( 'Use the select box to define your bulk action and click on the &#10003; button to apply.', 'buddyboss' ),
		'toOthers'                   => array(
			'one'   => __( '1 other', 'buddyboss' ),
			/* translators: %d: number of other recipients. */
			'more'  => __( '%d others', 'buddyboss' ),
			'other' => __( 'others', 'buddyboss' ),
		),
		'rootUrl'                    => urldecode( wp_parse_url( trailingslashit( bboss_displayed_user_domain() . bboss_get_messages_slug() ), PHP_URL_PATH ) ),
		'hasThreads'                 => bboss_has_message_threads( bboss_ajax_querystring( 'messages' ) ),
		'today'                      => __( 'Today', 'buddyboss' ),
		// @bbwt-com-start addons-media
		'video_default_url'          => ( function_exists( 'bb_get_video_default_placeholder_image' ) && ! empty( bb_get_video_default_placeholder_image() ) ? bb_get_video_default_placeholder_image() : '' ),
		// @bbwt-com-end addons-media
		'message_url'                => trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() ),
		'message_archived_url'       => trailingslashit( bboss_get_messages_archived_url() ),
		'current_thread_id'          => (int) bboss_action_variable( 0 ),
		'is_blocked_by_members'      => function_exists( 'bboss_moderation_get_blocked_by_user_ids' ) ? bboss_moderation_get_blocked_by_user_ids( get_current_user_id() ) : array(),
		'current_thread_type'        => $current_thread_type,
		// @bbwt-com-start addons-media
		'gif_media'                  => __( 'Sent a gif', 'buddyboss' ),
		// @bbwt-com-end addons-media
		'single_media'               => __( 'Sent a photo', 'buddyboss' ),
		'multiple_media'             => __( 'Sent some photos', 'buddyboss' ),
		// @bbwt-com-start addons-media
		'single_video'               => __( 'Sent a video', 'buddyboss' ),
		'multiple_video'             => __( 'Sent some videos', 'buddyboss' ),
		'single_document'            => __( 'Sent a document', 'buddyboss' ),
		'multiple_document'          => __( 'Sent some documents', 'buddyboss' ),
		// @bbwt-com-end addons-media
	);

	// Star private messages.
	if ( bboss_is_active( 'messages', 'star' ) ) {
		$params['messages'] = array_merge(
			$params['messages'],
			array(
				'strings'          => array(
					'text_unstar'         => __( 'Unstar', 'buddyboss' ),
					'text_star'           => __( 'Star', 'buddyboss' ),
					'title_unstar'        => __( 'Starred', 'buddyboss' ),
					'title_star'          => __( 'Not starred', 'buddyboss' ),
					'title_unstar_thread' => __( 'Remove all starred messages in this thread', 'buddyboss' ),
					'title_star_thread'   => __( 'Star the first message in this thread', 'buddyboss' ),
				),
				'is_single_thread' => (int) bboss_is_messages_conversation(),
				'star_counter'     => 0,
				'unstar_counter'   => 0,
			)
		);
	}

	return $params;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_localize_scripts' ) && ! function_exists( 'bp_nouveau_messages_localize_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_localize_scripts()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_localize_scripts() instead.
	 */
	function bp_nouveau_messages_localize_scripts( $params = array() ) {
		return bboss_nouveau_messages_localize_scripts( $params );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adjust message navigation for notices and composing.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_adjust_nav() {
	$bp = bboss();

	$secondary_nav_items = $bp->members->nav->get_secondary( array( 'parent_slug' => bboss_get_messages_slug() ), false );

	if ( empty( $secondary_nav_items ) ) {
		return;
	}

	foreach ( $secondary_nav_items as $secondary_nav_item ) {
		if ( empty( $secondary_nav_item->slug ) ) {
			continue;
		}

		if ( 'notices' === $secondary_nav_item->slug ) {
			bboss_core_remove_subnav_item( bboss_get_messages_slug(), $secondary_nav_item->slug, 'members' );
		} elseif ( 'compose' === $secondary_nav_item->slug ) {
			$bp->members->nav->edit_nav(
				array(
					'user_has_access' => bboss_is_my_profile(),
				),
				$secondary_nav_item->slug,
				bboss_get_messages_slug()
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_adjust_nav' ) && ! function_exists( 'bp_nouveau_messages_adjust_nav' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_adjust_nav()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_adjust_nav() instead.
	 */
	function bp_nouveau_messages_adjust_nav() {
		return bboss_nouveau_messages_adjust_nav();
	}
}
// @bbwt-com-end compat-layer


/**
 * Adjust admin message navigation for notices.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_adjust_admin_nav( $admin_nav ) {
	if ( empty( $admin_nav ) ) {
		return $admin_nav;
	}

	$user_messages_link = trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() );

	foreach ( $admin_nav as $nav_iterator => $nav ) {
		$nav_id = str_replace( 'my-account-messages-', '', $nav['id'] );

		if ( 'notices' === $nav_id ) {
			$admin_nav[ $nav_iterator ]['href'] = esc_url(
				add_query_arg(
					array(
						'page' => 'bp-notices',
					),
					bboss_get_admin_url( 'admin.php' )
				)
			);
		}
	}

	return $admin_nav;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_adjust_admin_nav' ) && ! function_exists( 'bp_nouveau_messages_adjust_admin_nav' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_adjust_admin_nav()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_adjust_admin_nav() instead.
	 */
	function bp_nouveau_messages_adjust_admin_nav( $admin_nav ) {
		return bboss_nouveau_messages_adjust_admin_nav( $admin_nav );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add notice notification for member.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_add_notice_notification_for_user( $notifications, $user_id ) {
	if ( ! bboss_is_active( 'messages' ) || ! doing_action( 'admin_bar_menu' ) ) {
		return $notifications;
	}

	$notice = BBoss_Messages_Notice::get_active();
	if ( empty( $notice->id ) ) {
		return $notifications;
	}

	$closed_notices = bboss_get_user_meta( $user_id, 'closed_notices', true );
	if ( empty( $closed_notices ) ) {
		$closed_notices = array();
	}

	if ( in_array( $notice->id, $closed_notices, true ) ) {
		return $notifications;
	}

	$notice_notification                    = new stdClass();
	$notice_notification->id                = 0;
	$notice_notification->user_id           = $user_id;
	$notice_notification->item_id           = $notice->id;
	$notice_notification->secondary_item_id = '';
	$notice_notification->component_name    = 'messages';
	$notice_notification->component_action  = 'new_notice';
	$notice_notification->date_notified     = $notice->date_sent;
	$notice_notification->is_new            = '1';

	return array_merge( $notifications, array( $notice_notification ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_add_notice_notification_for_user' ) && ! function_exists( 'bp_nouveau_add_notice_notification_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_add_notice_notification_for_user()}.
	 *
	 * @deprecated Use bboss_nouveau_add_notice_notification_for_user() instead.
	 */
	function bp_nouveau_add_notice_notification_for_user( $notifications, $user_id ) {
		return bboss_nouveau_add_notice_notification_for_user( $notifications, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Format for notice notifications.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_format_notice_notification_for_user( $array ) {
	if ( ! empty( $array['text'] ) || ! doing_action( 'admin_bar_menu' ) ) {
		return $array;
	}

	return array(
		'text' => __( 'New sitewide notice', 'buddyboss' ),
		'link' => bboss_loggedin_user_domain(),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_format_notice_notification_for_user' ) && ! function_exists( 'bp_nouveau_format_notice_notification_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_format_notice_notification_for_user()}.
	 *
	 * @deprecated Use bboss_nouveau_format_notice_notification_for_user() instead.
	 */
	function bp_nouveau_format_notice_notification_for_user( $array ) {
		return bboss_nouveau_format_notice_notification_for_user( $array );
	}
}
// @bbwt-com-end compat-layer


/**
 * Unregister BBoss_Messages_Sitewide_Notices_Widget.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_unregister_notices_widget() {
	unregister_widget( 'BBoss_Messages_Sitewide_Notices_Widget' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_unregister_notices_widget' ) && ! function_exists( 'bp_nouveau_unregister_notices_widget' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_unregister_notices_widget()}.
	 *
	 * @deprecated Use bboss_nouveau_unregister_notices_widget() instead.
	 */
	function bp_nouveau_unregister_notices_widget() {
		return bboss_nouveau_unregister_notices_widget();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add active sitewide notices to the BP template_message global.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_push_sitewide_notices() {
	// Do not show notices if user is not logged in.
	if ( ! is_user_logged_in() ) {
		return;
	}

	$notice = BBoss_Messages_Notice::get_active();
	if ( empty( $notice ) ) {
		return;
	}

	$user_id = bboss_loggedin_user_id();

	$closed_notices = bboss_get_user_meta( $user_id, 'closed_notices', true );
	if ( empty( $closed_notices ) ) {
		$closed_notices = array();
	}

	if ( $notice->id && is_array( $closed_notices ) && ! in_array( $notice->id, $closed_notices ) ) {
		// Inject the notice into the template_message if no other message has priority.
		$bp = bboss();

		/**
		 * The "bp-message" cookie takes precedence over notices because it needs to be immediately displayed
		 * after a user unsubscribes and requires prompt action.
		 */
		if ( empty( $bp->template_message ) && empty( $_COOKIE['bp-message'] ) ) {
			$message                   = sprintf(
				'<strong class="subject">%s</strong>
				%s',
				stripslashes( $notice->subject ),
				stripslashes( $notice->message )
			);
			$bp->template_message      = $message;
			$bp->template_message_type = 'bp-sitewide-notice';
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_push_sitewide_notices' ) && ! function_exists( 'bp_nouveau_push_sitewide_notices' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_push_sitewide_notices()}.
	 *
	 * @deprecated Use bboss_nouveau_push_sitewide_notices() instead.
	 */
	function bp_nouveau_push_sitewide_notices() {
		return bboss_nouveau_push_sitewide_notices();
	}
}
// @bbwt-com-end compat-layer


/**
 * Disable the WP Editor buttons not allowed in invites content.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param array $buttons The WP Editor buttons list.
 *
 * @return array          The filtered WP Editor buttons list.
 */
function bboss_nouveau_invites_mce_buttons( $buttons = array() ) {
	$remove_buttons = array(
		'wp_more',
		'spellchecker',
		'wp_adv',
		'fullscreen',
		'alignleft',
		'alignright',
		'aligncenter',
		'formatselect',
	);

	// Remove unused buttons.
	$buttons = array_diff( $buttons, $remove_buttons );

	// Add the image button
	// array_push( $buttons, 'image' );

	return $buttons;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_invites_mce_buttons' ) && ! function_exists( 'bp_nouveau_invites_mce_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_invites_mce_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_invites_mce_buttons() instead.
	 */
	function bp_nouveau_invites_mce_buttons( $buttons = array() ) {
		return bboss_nouveau_invites_mce_buttons( $buttons );
	}
}
// @bbwt-com-end compat-layer


/**
 * Disable the WP Editor buttons not allowed in messages content.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array                                              $buttons The WP Editor buttons list.
 * @param array          The filtered WP Editor buttons list.
 */
function bboss_nouveau_messages_mce_buttons( $buttons = array() ) {
	$remove_buttons = array(
		'wp_more',
		'spellchecker',
		'wp_adv',
		'fullscreen',
		'alignleft',
		'alignright',
		'aligncenter',
		'formatselect',
	);

	// Remove unused buttons
	$buttons = array_diff( $buttons, $remove_buttons );

	// Add the image button
	// array_push( $buttons, 'image' );

	return $buttons;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_mce_buttons' ) && ! function_exists( 'bp_nouveau_messages_mce_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_mce_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_mce_buttons() instead.
	 */
	function bp_nouveau_messages_mce_buttons( $buttons = array() ) {
		return bboss_nouveau_messages_mce_buttons( $buttons );
	}
}
// @bbwt-com-end compat-layer


/**
 * Display tinyMCE editor when editing messages in Dashboard.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_at_on_tinymce_init( $settings, $editor_id ) {
	// We only apply the mentions init to the visual post editor in the WP dashboard.
	if ( 'message_content' === $editor_id ) {
		$settings['init_instance_callback'] = 'window.bp.Nouveau.Messages.tinyMCEinit';
	}

	return $settings;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_at_on_tinymce_init' ) && ! function_exists( 'bp_nouveau_messages_at_on_tinymce_init' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_at_on_tinymce_init()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_at_on_tinymce_init() instead.
	 */
	function bp_nouveau_messages_at_on_tinymce_init( $settings, $editor_id ) {
		return bboss_nouveau_messages_at_on_tinymce_init( $settings, $editor_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get message date.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_get_message_date( $date, $date_format = '' ) {
	$now  = bboss_core_current_time( true, 'timestamp' );
	$date = strtotime( $date );

	$now_date  = getdate( $now );
	$date_date = getdate( $date );
	$compare   = array_diff( $date_date, $now_date );
	// $date_format = 'Y/m/d';

	// Use Timezone string if set.
	$timezone_string = bboss_get_option( 'timezone_string' );
	if ( ! empty( $timezone_string ) ) {
		$timezone_object = timezone_open( $timezone_string );
		$datetime_object = date_create( "@{$date}" );

		if ( false !== $timezone_object && false !== $datetime_object ) {
			$timezone_offset = timezone_offset_get( $timezone_object, $datetime_object ) / HOUR_IN_SECONDS;
		} else {
			$timezone_offset = bboss_get_option( 'gmt_offset' );
		}

		// Fall back on less reliable gmt_offset
	} else {
		$timezone_offset = bboss_get_option( 'gmt_offset' );
	}

	// Calculate time based on the offset
	$calculated_time = $date + ( $timezone_offset * HOUR_IN_SECONDS );

	// use M j for all, will revisit this later
	// if ( empty( $compare['mday'] ) && empty( $compare['mon'] ) && empty( $compare['year'] ) ) {
	// $date_format = 'H:i';

	// } elseif ( empty( $compare['mon'] ) || empty( $compare['year'] ) ) {
	// $date_format = 'M j';
	// }

	if ( empty( $date_format ) ) {
		$date_format = 'M j';
	}

	/**
	 * Filters the message date for BuddyPress Nouveau display.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param string $value           Internationalization-ready formatted date value.
	 * @param mixed  $calculated_time Calculated time.
	 * @param string $date            Date value.
	 * @param string $date_format     Format to convert the calcuated date to.
	 */
	return apply_filters( 'bp_nouveau_get_message_date', date_i18n( $date_format, $calculated_time, true ), $calculated_time, $date, $date_format );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_message_date' ) && ! function_exists( 'bp_nouveau_get_message_date' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_message_date()}.
	 *
	 * @deprecated Use bboss_nouveau_get_message_date() instead.
	 */
	function bp_nouveau_get_message_date( $date, $date_format = '' ) {
		return bboss_nouveau_get_message_date( $date, $date_format );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output bulk actions for messages.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_get_bulk_actions() {
	ob_start();
	bboss_messages_bulk_management_dropdown();

	$bulk_actions = array();
	$bulk_options = ob_get_clean();

	$matched = preg_match_all( '/<option value="(.*?)"\s*>(.*?)<\/option>/', $bulk_options, $matches, PREG_SET_ORDER );

	if ( $matched && is_array( $matches ) ) {
		foreach ( $matches as $i => $match ) {
			if ( 0 === $i ) {
				continue;
			}

			if ( isset( $match[1] ) && isset( $match[2] ) ) {
				$bulk_actions[] = array(
					'value' => trim( $match[1] ),
					'label' => trim( $match[2] ),
				);
			}
		}
	}

	return $bulk_actions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_get_bulk_actions' ) && ! function_exists( 'bp_nouveau_messages_get_bulk_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_get_bulk_actions()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_get_bulk_actions() instead.
	 */
	function bp_nouveau_messages_get_bulk_actions() {
		return bboss_nouveau_messages_get_bulk_actions();
	}
}
// @bbwt-com-end compat-layer


/**
 * Register notifications filters for the messages component.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_messages_notification_filters() {

	if ( ! bboss_enabled_legacy_email_preference() ) {
		return;
	}

	bboss_nouveau_notifications_register_filter(
		array(
			'id'       => 'new_message',
			'label'    => __( 'New private messages', 'buddyboss' ),
			'position' => 115,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_notification_filters' ) && ! function_exists( 'bp_nouveau_messages_notification_filters' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_notification_filters()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_notification_filters() instead.
	 */
	function bp_nouveau_messages_notification_filters() {
		return bboss_nouveau_messages_notification_filters();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fires Messages Legacy hooks to catch the content and add them
 * as extra keys to the JSON Messages UI reply.
 *
 * @since BuddyPress 3.0.1
 *
 * @param array $hooks The list of hooks to fire.
 * @return array       An associative containing the caught content.
 */
function bboss_nouveau_messages_catch_hook_content( $hooks = array() ) {
	$content = array();

	ob_start();
	foreach ( $hooks as $js_key => $hook ) {
		if ( ! has_action( $hook ) ) {
			continue;
		}

		// Fire the hook.
		do_action( $hook );

		// Catch the sanitized content.
		$content[ $js_key ] = bboss_strip_script_and_style_tags( ob_get_contents() );

		// Clean the buffer.
		ob_clean();
	}
	ob_end_clean();

	return $content;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_messages_catch_hook_content' ) && ! function_exists( 'bp_nouveau_messages_catch_hook_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_messages_catch_hook_content()}.
	 *
	 * @deprecated Use bboss_nouveau_messages_catch_hook_content() instead.
	 */
	function bp_nouveau_messages_catch_hook_content( $hooks = array() ) {
		return bboss_nouveau_messages_catch_hook_content( $hooks );
	}
}
// @bbwt-com-end compat-layer

