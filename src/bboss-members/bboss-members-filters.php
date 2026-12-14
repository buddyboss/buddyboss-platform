<?php
/**
 * BuddyPress Members Filters.
 *
 * Filters specific to the Members component.
 *
 * @package BuddyBoss\Members\Filters
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Escape commonly used fullname output functions.
 */
add_filter( 'bp_displayed_user_fullname', 'esc_html' );
add_filter( 'bp_get_loggedin_user_fullname', 'esc_html' );

// Filter the user registration URL to point to BuddyPress's registration page.
add_filter( 'register_url', 'bp_get_signup_page' );

// Change the last active display format if users active within interval then shows 'Active now'.
add_filter( 'bp_get_last_activity', 'bb_get_member_last_active_within_minutes', 10, 2 );

// Repair member profile links.
add_filter( 'bp_repair_list', 'bb_repair_member_profile_links', 12 );

add_action( 'bb_assign_default_member_type_to_activate_user_on_admin', 'bb_set_default_member_type_to_activate_user_on_admin', 1, 2 );

add_action( 'update_option_bp-display-name-format', 'bb_member_remove_default_png_avatar_on_update_display_name', 10, 3 );
add_action( 'deleted_user', 'bb_member_remove_default_png_avatar_on_deleted_user' );

// Exclude account related notifications.
add_filter( 'bp_notifications_get_where_conditions', 'bb_members_hide_account_settings_notifications', 10, 2 );

// Replace plain member switching tokens left in session data whenever a user's sessions are written.
add_filter( 'sanitize_user_meta_session_tokens', 'bb_member_switching_hash_legacy_sessions' );

/**
 * Load additional sign-up sanitization filters on bp_loaded.
 *
 * These are used to prevent XSS in the BuddyPress sign-up process. You can
 * unhook these to allow for customization of your registration fields;
 * however, it is highly recommended that you leave these in place for the
 * safety of your network.
 *
 * @since BuddyPress 1.5.0
 */
function bboss_members_signup_sanitization() {

	// Filters on sign-up fields.
	$fields = array(
		'bp_get_signup_username_value',
		'bp_get_signup_email_value',
		'bp_get_signup_with_blog_value',
		'bp_get_signup_blog_url_value',
		'bp_get_signup_blog_title_value',
		'bp_get_signup_blog_privacy_value',
		'bp_get_signup_avatar_dir_value',
	);

	// Add the filters to each field.
	foreach ( $fields as $filter ) {
		// Remove filter to support apostrophe in useremail.
		if ( 'bp_get_signup_email_value' !== $filter ) {
			add_filter( $filter, 'esc_html', 1 );
		}
		add_filter( $filter, 'wp_filter_kses', 2 );
		add_filter( $filter, 'stripslashes', 3 );
	}

	// Sanitize email.
	add_filter( 'bp_get_signup_email_value', 'sanitize_email' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_signup_sanitization' ) && ! function_exists( 'bp_members_signup_sanitization' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_signup_sanitization()}.
	 *
	 * @deprecated Use bboss_members_signup_sanitization() instead.
	 */
	function bp_members_signup_sanitization() {
		return bboss_members_signup_sanitization();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_loaded', 'bp_members_signup_sanitization' );

/**
 * Make sure the username is not the blog slug in case of root profile & subdirectory blog.
 *
 * If BP_ENABLE_ROOT_PROFILES is defined & multisite config is set to subdirectories,
 * then there is a chance site.url/username == site.url/blogslug. If so, user's profile
 * is not reachable, instead the blog is displayed. This filter makes sure the signup username
 * is not the same than the blog slug for this particular config.
 *
 * @since BuddyPress 2.1.0
 *
 * @param array $illegal_names Array of illiegal names.
 * @return array $illegal_names
 */
function bboss_members_signup_with_subdirectory_blog( $illegal_names = array() ) {
	if ( ! bboss_core_enable_root_profiles() ) {
		return $illegal_names;
	}

	if ( is_network_admin() && isset( $_POST['blog'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only; only reads the new site domain to extend the reserved names, and wp-admin/network/site-new.php checks the add-blog nonce.
		$blog   = map_deep( wp_unslash( $_POST['blog'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read-only, and wp-admin/network/site-new.php checks the add-blog nonce; only $blog['domain'] is used and it is validated with preg_match() below.
		$domain = '';

		if ( preg_match( '|^([a-zA-Z0-9-])$|', $blog['domain'] ) ) {
			$domain = strtolower( $blog['domain'] );
		}

		if ( username_exists( $domain ) ) {
			$illegal_names[] = $domain;
		}
	} else {
		$illegal_names[] = bboss()->signup->username;
	}

	return $illegal_names;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_signup_with_subdirectory_blog' ) && ! function_exists( 'bp_members_signup_with_subdirectory_blog' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_signup_with_subdirectory_blog()}.
	 *
	 * @deprecated Use bboss_members_signup_with_subdirectory_blog() instead.
	 */
	function bp_members_signup_with_subdirectory_blog( $illegal_names = array() ) {
		return bboss_members_signup_with_subdirectory_blog( $illegal_names );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'subdirectory_reserved_names', 'bp_members_signup_with_subdirectory_blog', 10, 1 );

/**
 * Filter the user profile URL to point to BuddyPress profile edit.
 *
 * @since BuddyPress 1.6.0
 *
 * @param string $url     WP profile edit URL.
 * @param int    $user_id ID of the user.
 * @param string $scheme  Scheme to use.
 * @return string
 */
function bboss_members_edit_profile_url( $url, $user_id, $scheme = 'admin' ) {

	// If xprofile is active, use profile domain link.
	if ( ! is_admin() && bboss_is_active( 'xprofile' ) ) {
		$profile_link = trailingslashit( bboss_core_get_user_domain( $user_id ) . bboss_get_profile_slug() . '/edit' );

	} else {
		// Default to $url.
		$profile_link = $url;
	}

	/**
	 * Filters the user profile URL to point to BuddyPress profile edit.
	 *
	 * @since BuddyPress 1.5.2
	 *
	 * @param string $url WP profile edit URL.
	 * @param int    $user_id ID of the user.
	 * @param string $scheme Scheme to use.
	 */
	return apply_filters( 'bp_members_edit_profile_url', $profile_link, $url, $user_id, $scheme );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_edit_profile_url' ) && ! function_exists( 'bp_members_edit_profile_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_edit_profile_url()}.
	 *
	 * @deprecated Use bboss_members_edit_profile_url() instead.
	 */
	function bp_members_edit_profile_url( $url, $user_id, $scheme = 'admin' ) {
		return bboss_members_edit_profile_url( $url, $user_id, $scheme );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'edit_profile_url', 'bp_members_edit_profile_url', 10, 3 );

/**
 * Overwrites login form email field label.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_overwrite_login_form_email_field_label( $defaults ) {
	$defaults['label_username'] = __( 'Email Address', 'buddyboss' );

	return $defaults;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_overwrite_login_form_email_field_label' ) && ! function_exists( 'bp_overwrite_login_form_email_field_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_overwrite_login_form_email_field_label()}.
	 *
	 * @deprecated Use bboss_overwrite_login_form_email_field_label() instead.
	 */
	function bp_overwrite_login_form_email_field_label( $defaults ) {
		return bboss_overwrite_login_form_email_field_label( $defaults );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'login_form_defaults', 'bp_overwrite_login_form_email_field_label' );

/**
 * Overwrites login email field label.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_overwrite_login_email_field_label( $translated_text, $text, $domain ) {
	if ( 'Username or Email Address' == $text && 'default' == $domain ) {
		remove_filter( 'gettext', 'bp_overwrite_login_email_field_label' );
		return __( 'Email Address', 'buddyboss' );
	}

	return $translated_text;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_overwrite_login_email_field_label' ) && ! function_exists( 'bp_overwrite_login_email_field_label' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_overwrite_login_email_field_label()}.
	 *
	 * @deprecated Use bboss_overwrite_login_email_field_label() instead.
	 */
	function bp_overwrite_login_email_field_label( $translated_text, $text, $domain ) {
		return bboss_overwrite_login_email_field_label( $translated_text, $text, $domain );
	}
}
// @bbwt-com-end compat-layer


/**
 * Overwrites login form email field label hook.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_overwrite_login_email_field_label_hook() {
	add_filter( 'gettext', 'bp_overwrite_login_email_field_label', 10, 3 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_overwrite_login_email_field_label_hook' ) && ! function_exists( 'bp_overwrite_login_email_field_label_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_overwrite_login_email_field_label_hook()}.
	 *
	 * @deprecated Use bboss_overwrite_login_email_field_label_hook() instead.
	 */
	function bp_overwrite_login_email_field_label_hook() {
		return bboss_overwrite_login_email_field_label_hook();
	}
}
// @bbwt-com-end compat-layer

add_action( 'login_form_retrievepassword', 'bp_overwrite_login_email_field_label_hook' );
add_action( 'login_form_lostpassword', 'bp_overwrite_login_email_field_label_hook' );
add_action( 'login_form_login', 'bp_overwrite_login_email_field_label_hook' );

/**
 * Set up media arguments for use with the 'personal' scope.
 *
 * @since BuddyBoss 1.1.9
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array
 */
function bboss_members_filter_media_personal_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	$privacy = array( 'public' );

	if ( bboss_loggedin_user_id() ) {
		$privacy[] = 'loggedin';

		if ( (int) $user_id === (int) bboss_loggedin_user_id() ) {
			$privacy[] = 'onlyme';
		}

		if ( bboss_is_active( 'friends' ) && bboss_is_profile_media_support_enabled() ) {
			if ( (int) $user_id === (int) bboss_loggedin_user_id() ) {
				$privacy[] = 'friends';
			} else {
				$friends = bboss_friends_get_friend_user_ids( $user_id );
				if ( ! empty( $friends ) && in_array( (int) bboss_loggedin_user_id(), $friends, true ) ) {
					$privacy[] = 'friends';
				}
			}
		}
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column' => 'user_id',
			'value'  => $user_id,
		),
		array(
			'column'  => 'privacy',
			'value'   => $privacy,
			'compare' => 'IN',
		),
	);

	if ( ! bboss_is_profile_albums_support_enabled() ) {
		$retval[] = array(
			'column'  => 'album_id',
			'compare' => '=',
			'value'   => '0',
		);
	}

	if ( ! empty( $filter['search_terms'] ) ) {
		$retval[] = array(
			'relation' => 'OR',
			array(
				'column'  => 'title',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			),
			array(
				'column'  => 'description',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			)
		);
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_filter_media_personal_scope' ) && ! function_exists( 'bp_members_filter_media_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_filter_media_personal_scope()}.
	 *
	 * @deprecated Use bboss_members_filter_media_personal_scope() instead.
	 */
	function bp_members_filter_media_personal_scope( $retval = array(), $filter = array() ) {
		return bboss_members_filter_media_personal_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_media_set_personal_scope_args', 'bp_members_filter_media_personal_scope', 10, 2 );

/**
 * Set up video arguments for use with the 'personal' scope.
 *
 * @since BuddyBoss 1.5.7
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array
 */
function bboss_members_filter_video_personal_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	$privacy = array( 'public' );

	if ( bboss_loggedin_user_id() ) {
		$privacy[] = 'loggedin';

		if ( bboss_loggedin_user_id() === (int) $user_id ) {
			$privacy[] = 'onlyme';
		}

		if ( bboss_is_active( 'friends' ) && bboss_is_profile_video_support_enabled() ) {
			if ( bboss_loggedin_user_id() === (int) $user_id ) {
				$privacy[] = 'friends';
			} else {
				$friends = bboss_friends_get_friend_user_ids( $user_id );
				if ( ! empty( $friends ) && in_array( (int) bboss_loggedin_user_id(), $friends, true ) ) {
					$privacy[] = 'friends';
				}
			}
		}
	}

	$retval = array(
		'relation' => 'AND',
		array(
			'column' => 'user_id',
			'value'  => $user_id,
		),
		array(
			'column'  => 'privacy',
			'value'   => $privacy,
			'compare' => 'IN',
		),
	);

	if ( ! bboss_is_profile_albums_support_enabled() ) {
		$retval[] = array(
			'column'  => 'album_id',
			'compare' => '=',
			'value'   => '0',
		);
	}

	if ( ! empty( $filter['search_terms'] ) ) {
		$retval[] = array(
			'relation' => 'OR',
			array(
				'column'  => 'title',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			),
			array(
				'column'  => 'description',
				'compare' => 'LIKE',
				'value'   => $filter['search_terms'],
			)
		);
	}

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_filter_video_personal_scope' ) && ! function_exists( 'bp_members_filter_video_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_filter_video_personal_scope()}.
	 *
	 * @deprecated Use bboss_members_filter_video_personal_scope() instead.
	 */
	function bp_members_filter_video_personal_scope( $retval = array(), $filter = array() ) {
		return bboss_members_filter_video_personal_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_video_set_personal_scope_args', 'bp_members_filter_video_personal_scope', 10, 2 );

/**
 * Set up media arguments for use with the 'personal' scope.
 *
 * @since BuddyBoss 1.1.9
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array
 */
function bboss_members_filter_document_personal_scope( $retval = array(), $filter = array() ) {

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	$folder_id = 0;
	$folders   = array();
	if ( ! empty( $filter['folder_id'] ) ) {
		$folder_id = (int) $filter['folder_id'];
	}

	$privacy = array( 'public' );

	if ( is_user_logged_in() ) {
		$privacy[] = 'loggedin';

		if ( bboss_is_active( 'friends' ) ) {
			$friends = bboss_friends_get_friend_user_ids( $user_id );
			if ( ( ! empty( $friends ) && in_array( bboss_loggedin_user_id(), $friends ) ) || $user_id === bboss_loggedin_user_id() ) {
				$privacy[] = 'friends';
			}
		}

		if ( $user_id === bboss_loggedin_user_id() ) {
			$privacy[] = 'onlyme';
		}
	}

	if ( ! bboss_is_profile_document_support_enabled() ) {
		$user_id = '0';
	}

	if ( ! empty( $filter['search_terms'] ) ) {
		if ( ! empty( $folder_id ) ) {
			$user_root_folder_ids = bp_document_get_folder_children( (int) $folder_id );

			$folder_ids = array();
			if ( $user_root_folder_ids ) {
				foreach ( $user_root_folder_ids as $single_folder ) {
					$single_folder_ids = bp_document_get_folder_children( (int) $single_folder );
					if ( $single_folder_ids ) {
						array_merge( $folder_ids, $single_folder_ids );
					}
					array_push( $folder_ids, $single_folder );
				}
			}
			$folder_ids[] = $folder_id;
			$folders      = array(
				'column'  => 'folder_id',
				'compare' => 'IN',
				'value'   => $folder_ids,
			);
		}
	} else {
		if ( ! empty( $folder_id ) ) {
			$folders = array(
				'column'  => 'folder_id',
				'compare' => '=',
				'value'   => $folder_id,
			);
		} else {
			$folders = array(
				'column' => 'folder_id',
				'value'  => 0,
			);
		}
	}

	$args = array(
		'relation' => 'AND',
		array(
			'column'  => 'user_id',
			'compare' => '=',
			'value'   => $user_id,
		),
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => $privacy,
		),
		array(
			'column'  => 'group_id',
			'compare' => '=',
			'value'   => '0',
		),
		$folders,
	);

	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_filter_document_personal_scope' ) && ! function_exists( 'bp_members_filter_document_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_filter_document_personal_scope()}.
	 *
	 * @deprecated Use bboss_members_filter_document_personal_scope() instead.
	 */
	function bp_members_filter_document_personal_scope( $retval = array(), $filter = array() ) {
		return bboss_members_filter_document_personal_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_document_set_document_personal_scope_args', 'bp_members_filter_document_personal_scope', 10, 2 );

/**
 * Set up media arguments for use with the 'personal' scope.
 *
 * @since BuddyBoss 1.1.9
 *
 * @param array $retval Empty array by default.
 * @param array $filter Current activity arguments.
 * @return array
 */
function bboss_members_filter_folder_personal_scope( $retval = array(), $filter = array() ) {

	if ( ! bboss_is_profile_document_support_enabled() ) {
		return $retval;
	}

	// Determine the user_id.
	if ( ! empty( $filter['user_id'] ) ) {
		$user_id = (int) $filter['user_id'];
	} else {
		$user_id = bboss_displayed_user_id()
			? bboss_displayed_user_id()
			: bboss_loggedin_user_id();
	}

	$folder_id = 0;
	$folders   = array();

	if ( ! empty( $filter['folder_id'] ) ) {
		$folder_id = (int) $filter['folder_id'];
	}

	if ( ! empty( $filter['search_terms'] ) ) {
		if ( ! empty( $folder_id ) ) {
			$user_root_folder_ids = bp_document_get_folder_children( (int) $folder_id );

			$folder_ids = array();
			if ( $user_root_folder_ids ) {
				foreach ( $user_root_folder_ids as $single_folder ) {
					$single_folder_ids = bp_document_get_folder_children( (int) $single_folder );
					if ( $single_folder_ids ) {
						array_merge( $folder_ids, $single_folder_ids );
					}
					array_push( $folder_ids, $single_folder );
				}
			}
			$folder_ids[] = $folder_id;
			$folders      = array(
				'column'  => 'parent',
				'compare' => 'IN',
				'value'   => $folder_ids,
			);
		}
	} else {
		if ( ! empty( $folder_id ) ) {
			$folders = array(
				'column'  => 'parent',
				'compare' => '=',
				'value'   => $folder_id,
			);
		} else {
			$folders = array(
				'column' => 'parent',
				'value'  => 0,
			);
		}
	}

	$privacy = array( 'public' );

	if ( is_user_logged_in() ) {
		$privacy[] = 'loggedin';

		if ( bboss_is_active( 'friends' ) ) {
			$friends = bboss_friends_get_friend_user_ids( $user_id );
			if ( ( ! empty( $friends ) && in_array( bboss_loggedin_user_id(), $friends ) ) || $user_id === bboss_loggedin_user_id() ) {
				$privacy[] = 'friends';
			}
		}

		if ( $user_id === bboss_loggedin_user_id() ) {
			$privacy[] = 'onlyme';
		}
	}

	$args = array(
		'relation' => 'AND',
		array(
			'column'  => 'user_id',
			'compare' => '=',
			'value'   => $user_id,
		),
		array(
			'column'  => 'privacy',
			'compare' => 'IN',
			'value'   => $privacy,
		),
		$folders,
	);

	return $args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_filter_folder_personal_scope' ) && ! function_exists( 'bp_members_filter_folder_personal_scope' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_filter_folder_personal_scope()}.
	 *
	 * @deprecated Use bboss_members_filter_folder_personal_scope() instead.
	 */
	function bp_members_filter_folder_personal_scope( $retval = array(), $filter = array() ) {
		return bboss_members_filter_folder_personal_scope( $retval, $filter );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_document_set_folder_personal_scope_args', 'bp_members_filter_folder_personal_scope', 10, 2 );

/**
 * Used by the Activity component's @mentions to print a JSON list of the latest 10 users.
 *
 * This is intended to speed up @mentions lookups for a majority of use cases.
 *
 * @since BuddyBoss 1.8.6
 *
 * @see   bboss_activity_mentions_script()
 */
function bboss_core_prime_mentions_results() {

	// Stop here if user is not logged in.
	if ( ! is_user_logged_in() ) {
		return;
	}

	// Bail out if the site has a ton of users.
	if ( bboss_is_large_install() ) {
		return;
	}

	// Bail if single group page.
	if ( bboss_is_group() ) {
		return;
	}

	$members_query = array(
		'count_total'     => '', // Prevents total count.
		'populate_extras' => false,
		'per_page'        => 10,
		'page'            => 1,
		'type'            => 'active',
		'exclude'         => array( get_current_user_id() ),
	);

	$members_query = new BBoss_User_Query( $members_query );
	$members       = array();

	foreach ( $members_query->results as $user ) {
		$result        = new stdClass();
		$result->ID    = bboss_activity_get_user_mentionname( $user->ID );
		$result->image = bboss_core_fetch_avatar(
			array(
				'html'    => false,
				'item_id' => $user->ID,
			)
		);

		// Resolve the name for the current viewer so a last name hidden by profile-field
		// visibility is not localized into the page for every logged-in user. The raw
		// $user->display_name column is viewer-agnostic; the friends branch below already
		// resolves it, and bp_disable_profile_sync() is effectively always false, so the raw
		// branch previously ran on every request.
		$result->name    = bboss_core_get_user_displayname( $user->ID );
		$result->user_id = $user->ID;

		$members[] = $result;
	}

	$friends = array();

	if ( bboss_is_active( 'friends' ) ) {

		if ( bboss_friends_get_total_friend_count( get_current_user_id() ) > 30 ) {
			return;
		}

		$friends_query = array(
			'count_total'     => '',                    // Prevents total count.
			'populate_extras' => false,
			'type'            => 'alphabetical',
			'user_id'         => get_current_user_id(),
		);

		$friends_query = new BBoss_User_Query( $friends_query );

		foreach ( $friends_query->results as $user ) {
			$result        = new stdClass();
			$result->ID    = bboss_activity_get_user_mentionname( $user->ID );
			$result->image = bboss_core_fetch_avatar(
				array(
					'html'    => false,
					'item_id' => $user->ID,
				)
			);

			// Always resolved through the viewer-aware helper: the raw display_name column can
			// carry a name part this viewer is denied, and profile sync has no bearing on that.
			// Both arms of the branch that used to stand here had become identical, which read as
			// though sync still changed the answer.
			$result->name    = bboss_core_get_user_displayname( $user->ID );
			$result->user_id = $user->ID;

			$friends[] = $result;
		}
	}

	wp_localize_script(
		'bp-mentions',
		'BP_Suggestions',
		array(
			'members' => $members,
			'friends' => $friends,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_prime_mentions_results' ) && ! function_exists( 'bb_core_prime_mentions_results' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_prime_mentions_results()}.
	 *
	 * @deprecated Use bboss_core_prime_mentions_results() instead.
	 */
	function bb_core_prime_mentions_results() {
		return bboss_core_prime_mentions_results();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_activity_mentions_prime_results', 'bb_core_prime_mentions_results' );
add_action( 'bbp_forums_mentions_prime_results', 'bb_core_prime_mentions_results' );

/**
 * Get member last active difference in minutes.
 *
 * @param string $last_activity Formatted 'active [x days ago]' string.
 * @param int    $user_id ID of the user. Default: displayed user ID.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return string Return string if time difference within minutes otherwise $last_activity.
 */
function bboss_get_member_last_active_within_minutes( $last_activity, $user_id ) {

	$last_active_date = bboss_get_user_last_activity( $user_id );
	if ( empty( $last_active_date ) ) {
		return $last_activity;
	}

	// Get Unix timestamp from datetime.
	$time_chunks           = explode( ':', str_replace( ' ', ':', $last_active_date ) );
	$date_chunks           = explode( '-', str_replace( ' ', '-', $last_active_date ) );
	$last_active_timestamp = gmmktime( (int) $time_chunks[1], (int) $time_chunks[2], (int) $time_chunks[3], (int) $date_chunks[1], (int) $date_chunks[2], (int) $date_chunks[0] );

	// Difference in seconds.
	$since_diff = bboss_core_current_time( true, 'timestamp' ) - $last_active_timestamp;
	if ( $since_diff < HOUR_IN_SECONDS && $since_diff >= 0 ) {

		$online_default_time = apply_filters( 'bb_default_online_presence_time', bboss_presence_interval() + bboss_presence_time_span() );

		if ( $online_default_time >= $since_diff ) {
			return esc_html__( 'Active now', 'buddyboss' );
		}
	}

	return $last_activity;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_member_last_active_within_minutes' ) && ! function_exists( 'bb_get_member_last_active_within_minutes' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_member_last_active_within_minutes()}.
	 *
	 * @deprecated Use bboss_get_member_last_active_within_minutes() instead.
	 */
	function bb_get_member_last_active_within_minutes( $last_activity, $user_id ) {
		return bboss_get_member_last_active_within_minutes( $last_activity, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Allow HTML for member xprofile data.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param array $bbp_allow_tags The array allow custom tags and attributes. Default: null.
 *
 * @return array Associative array of allowed tags and attributes.
 */
function bboss_members_allow_html_tags( $bbp_allow_tags = array() ) {
	// Allow tag attributes for xprofile datas.
	$bbp_allow_tags = array_merge( $bbp_allow_tags, wp_kses_allowed_html( 'post' ) );

	// Allow "svg" for social networks.
	$bbp_allow_tags['svg']  = array(
		'xmlns'       => array(),
		'fill'        => array(),
		'viewbox'     => array(),
		'role'        => array(),
		'aria-hidden' => array(),
		'focusable'   => array(),
		'fill-rule'   => array(),
		'clip-rule'   => array(),
	);
	$bbp_allow_tags['path'] = array(
		'd'    => array(),
		'fill' => array(),
	);
	$bbp_allow_tags['g']    = array(
		'transform' => array(),
		'fill'      => array(),
	);

	return apply_filters( 'bb_members_allow_html_tags', $bbp_allow_tags );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_allow_html_tags' ) && ! function_exists( 'bb_members_allow_html_tags' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_allow_html_tags()}.
	 *
	 * @deprecated Use bboss_members_allow_html_tags() instead.
	 */
	function bb_members_allow_html_tags( $bbp_allow_tags = array() ) {
		return bboss_members_allow_html_tags( $bbp_allow_tags );
	}
}
// @bbwt-com-end compat-layer


// Load Account Settings Notifications.
add_action( 'bp_loaded', 'bb_load_members_account_settings_notifications' );

/**
 * Register the Account Settings notifications.
 *
 * @since BuddyBoss 1.9.3
 */
function bboss_load_members_account_settings_notifications() {
	if ( class_exists( 'BBoss_Members_Mentions_Notification' ) ) {
		BBoss_Members_Mentions_Notification::instance();
	}

	if ( class_exists( 'BBoss_Members_Notification' ) ) {
		BBoss_Members_Notification::instance();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_members_account_settings_notifications' ) && ! function_exists( 'bb_load_members_account_settings_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_members_account_settings_notifications()}.
	 *
	 * @deprecated Use bboss_load_members_account_settings_notifications() instead.
	 */
	function bb_load_members_account_settings_notifications() {
		return bboss_load_members_account_settings_notifications();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function will add custom css for all member type's label. ( i.e - Background color, Text color)
 *
 * @since BuddyBoss 2.0.0
 */
function bboss_load_member_type_label_custom_css() {
	if ( true === bboss_member_type_enable_disable() ) {
		$registered_member_types = bboss_get_member_types();
		$cache_key               = 'bb-member-type-label-css';
		$member_type_custom_css  = wp_cache_get( $cache_key, 'bp_member_member_type' );
		if ( false === $member_type_custom_css && ! empty( $registered_member_types ) ) {
			foreach ( $registered_member_types as $type ) {
				$label_color_data = function_exists( 'bboss_get_member_type_label_colors' ) ? bboss_get_member_type_label_colors( $type ) : '';
				if (
					isset( $label_color_data ) &&
					isset( $label_color_data['color_type'] ) &&
					'custom' === $label_color_data['color_type']
				) {
					$background_color        = isset( $label_color_data['background-color'] ) ? $label_color_data['background-color'] : '';
					$text_color              = isset( $label_color_data['color'] ) ? $label_color_data['color'] : '';
					$class_name              = 'body .bp-member-type.bb-current-member-' . $type;
					$member_type_custom_css .= $class_name . ' {' . "background-color:$background_color !important;" . '}';
					$member_type_custom_css .= $class_name . ' {' . "color:$text_color !important;" . '}';
				}
			}
			wp_cache_set( $cache_key, $member_type_custom_css, 'bp_member_member_type' );
		}
		wp_add_inline_style( 'bp-nouveau', $member_type_custom_css );
	}

	// load the member card template.
	bboss_profile_card_template();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_load_member_type_label_custom_css' ) && ! function_exists( 'bb_load_member_type_label_custom_css' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_load_member_type_label_custom_css()}.
	 *
	 * @deprecated Use bboss_load_member_type_label_custom_css() instead.
	 */
	function bb_load_member_type_label_custom_css() {
		return bboss_load_member_type_label_custom_css();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_enqueue_scripts', 'bb_load_member_type_label_custom_css', 12 );

/**
 * Remove all subscription associations for a given user.
 *
 * @since BuddyBoss 2.2.6
 *
 * @param int $user_id ID whose subscription data should be removed.
 *
 * @return bool Returns false on failure.
 */
function bboss_delete_user_subscriptions( $user_id ) {
	// Get the user subscriptions.
	$all_subscriptions = bboss_get_subscriptions(
		array(
			'blog_id' => false,
			'user_id' => $user_id,
			'fields'  => 'id',
			'status'  => null,
			'cache'   => false,
		),
		true
	);
	$subscriptions     = ! empty( $all_subscriptions['subscriptions'] ) ? $all_subscriptions['subscriptions'] : array();

	if ( ! empty( $subscriptions ) ) {
		foreach ( $subscriptions as $subscription ) {
			bboss_delete_subscription( $subscription );
		}
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_delete_user_subscriptions' ) && ! function_exists( 'bb_delete_user_subscriptions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_delete_user_subscriptions()}.
	 *
	 * @deprecated Use bboss_delete_user_subscriptions() instead.
	 */
	function bb_delete_user_subscriptions( $user_id ) {
		return bboss_delete_user_subscriptions( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'bb_delete_user_subscriptions' );
add_action( 'delete_user', 'bb_delete_user_subscriptions' );


/**
 * Add repair member profile links.
 *
 * @since BuddyBoss 2.3.1
 *
 * @param array $repair_list Repair list items.
 *
 * @return array Repair list items.
 */
function bboss_repair_member_profile_links( $repair_list ) {
	$repair_list[] = array(
		'bb-member-repair-profile-links',
		__( 'Repair member profile links', 'buddyboss' ),
		'bboss_repair_member_profile_links_callback',
	);

	return $repair_list;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_repair_member_profile_links' ) && ! function_exists( 'bb_repair_member_profile_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_repair_member_profile_links()}.
	 *
	 * @deprecated Use bboss_repair_member_profile_links() instead.
	 */
	function bb_repair_member_profile_links( $repair_list ) {
		return bboss_repair_member_profile_links( $repair_list );
	}
}
// @bbwt-com-end compat-layer


/**
 * This function will work as migration process which will repair member profile links.
 *
 * @since BuddyBoss 2.3.1
 *
 * @return array|void
 */
function bboss_repair_member_profile_links_callback() {
	if ( ! bboss_is_active( 'members' ) ) {
		return;
	}

	global $wpdb;

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
	$offset    = isset( $_POST['offset'] ) ? intval( wp_unslash( $_POST['offset'] ) ) : 0;
	$per_page  = apply_filters( 'bb_core_update_repair_member_slug_limit', 50 );

	// Set limit while repair the member slug.
	$user_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT u.ID FROM `{$wpdb->users}` AS u LEFT JOIN `{$wpdb->usermeta}` AS um ON ( u.ID = um.user_id AND um.meta_key = %s ) WHERE ( um.user_id IS NULL OR LENGTH(meta_value) = %d ) ORDER BY u.ID ASC LIMIT %d, %d",
			'bb_profile_slug',
			40,
			0,
			$per_page
		)
	);

	if ( ! is_wp_error( $user_ids ) && ! empty( $user_ids ) ) {
		bboss_set_bulk_user_profile_slug( $user_ids );

		$total           = $offset + count( $user_ids );
		$records_updated = sprintf(
		/* translators: total user */
			_n( '%d user unique identifier generated successfully', '%d users unique identifier generated successfully', $total, 'buddyboss' ),
			$total
		);

		return array(
			'status'  => 'running',
			'offset'  => $total,
			'records' => $records_updated,
		);
	} else {
		/* translators: Status of current action. */
		$statement = __( 'Profile unique identifier generated for all users; %s', 'buddyboss' );

		// All done!
		return array(
			'status'  => 1,
			'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_repair_member_profile_links_callback' ) && ! function_exists( 'bb_repair_member_profile_links_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_repair_member_profile_links_callback()}.
	 *
	 * @deprecated Use bboss_repair_member_profile_links_callback() instead.
	 */
	function bb_repair_member_profile_links_callback() {
		return bboss_repair_member_profile_links_callback();
	}
}
// @bbwt-com-end compat-layer


/**
 * Assign the default member type to user who register recently.
 *
 * @since BuddyBoss 2.3.2
 *
 * @param int    $user_id     ID of user.
 * @param string $member_type Default selected member type.
 */
function bboss_set_default_member_type_to_activate_user_on_admin( $user_id, $member_type ) {

	if ( empty( $user_id ) || empty( $member_type ) ) {
		return false;
	}

	if ( is_admin() ) {

		// Assign the default member type to user.
		bboss_set_member_type( $user_id, '' );
		bboss_set_member_type( $user_id, $member_type );
	} else {
		// Assign the default member type to user.
		bboss_set_member_type( $user_id, '' );
		bboss_set_member_type( $user_id, $member_type );

		$member_type_id                = bboss_member_type_post_by_type( $member_type );
		$selected_member_type_wp_roles = get_post_meta( $member_type_id, '_bp_member_type_wp_roles', true );

		if ( isset( $selected_member_type_wp_roles[0] ) && 'none' !== $selected_member_type_wp_roles[0] ) {
			$bp_user = new WP_User( $user_id );
			foreach ( $bp_user->roles as $role ) {
				// Remove role.
				$bp_user->remove_role( $role );
			}
			// Add role.
			$bp_user->add_role( $selected_member_type_wp_roles[0] );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_default_member_type_to_activate_user_on_admin' ) && ! function_exists( 'bb_set_default_member_type_to_activate_user_on_admin' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_default_member_type_to_activate_user_on_admin()}.
	 *
	 * @deprecated Use bboss_set_default_member_type_to_activate_user_on_admin() instead.
	 */
	function bb_set_default_member_type_to_activate_user_on_admin( $user_id, $member_type ) {
		return bboss_set_default_member_type_to_activate_user_on_admin( $user_id, $member_type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Generate profile slug registration and activation.
 *
 * @since BuddyBoss 2.4.90
 *
 * @param int $user_id ID of user.
 *
 * @return void
 */
function bboss_generate_member_profile_slug_on_activate( $user_id ) {
	if ( empty( $user_id ) ) {
		return;
	}

	$username = bboss_core_get_user_slug( $user_id );
	if ( empty( $username ) ) {
		bboss_set_user_profile_slug( $user_id );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_generate_member_profile_slug_on_activate' ) && ! function_exists( 'bb_generate_member_profile_slug_on_activate' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_generate_member_profile_slug_on_activate()}.
	 *
	 * @deprecated Use bboss_generate_member_profile_slug_on_activate() instead.
	 */
	function bb_generate_member_profile_slug_on_activate( $user_id ) {
		return bboss_generate_member_profile_slug_on_activate( $user_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_core_signup_user', 'bb_generate_member_profile_slug_on_activate', 10, 1 );
add_action( 'bp_core_activated_user', 'bb_generate_member_profile_slug_on_activate', 10, 1 );

/**
 * Function to exclude the account settings related notification.
 *
 * @since BuddyBoss 2.5.30
 *
 * @param array $where_conditions Where clause to get notifications.
 * @param array $args             Parsed arguments to get notifications.
 *
 * @return array
 */
function bboss_members_hide_account_settings_notifications( $where_conditions, $args ) {

	if ( ! bboss_is_active( 'settings' ) ) {
		$where_conditions['account_settings_exclude'] = "( component_action != 'bb_account_password' )";
	}

	return $where_conditions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_hide_account_settings_notifications' ) && ! function_exists( 'bb_members_hide_account_settings_notifications' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_hide_account_settings_notifications()}.
	 *
	 * @deprecated Use bboss_members_hide_account_settings_notifications() instead.
	 */
	function bb_members_hide_account_settings_notifications( $where_conditions, $args ) {
		return bboss_members_hide_account_settings_notifications( $where_conditions, $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete default PNG for members when update the display name format.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param mixed  $old_value The old option value.
 * @param mixed  $value     The new option value.
 * @param string $option    Option name.
 *
 * @return void
 */
function bboss_member_remove_default_png_avatar_on_update_display_name( $old_value, $value, $option ) {
	if (
		'bp-display-name-format' === $option &&
		$old_value !== $value
	) {
		// Delete default SVG for users.
		bboss_delete_default_user_png_avatar( array(), false );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_remove_default_png_avatar_on_update_display_name' ) && ! function_exists( 'bb_member_remove_default_png_avatar_on_update_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_remove_default_png_avatar_on_update_display_name()}.
	 *
	 * @deprecated Use bboss_member_remove_default_png_avatar_on_update_display_name() instead.
	 */
	function bb_member_remove_default_png_avatar_on_update_display_name( $old_value, $value, $option ) {
		return bboss_member_remove_default_png_avatar_on_update_display_name( $old_value, $value, $option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete default PNG for member when delete the user.
 *
 * @since BuddyBoss 2.5.50
 *
 * @param int $id ID of the user.
 *
 * @return void
 */
function bboss_member_remove_default_png_avatar_on_deleted_user( $id ) {
	// Delete default PNG for users.
	bboss_delete_default_user_png_avatar( array( $id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_member_remove_default_png_avatar_on_deleted_user' ) && ! function_exists( 'bb_member_remove_default_png_avatar_on_deleted_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_member_remove_default_png_avatar_on_deleted_user()}.
	 *
	 * @deprecated Use bboss_member_remove_default_png_avatar_on_deleted_user() instead.
	 */
	function bb_member_remove_default_png_avatar_on_deleted_user( $id ) {
		return bboss_member_remove_default_png_avatar_on_deleted_user( $id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add profile hover card template.
 *
 * @since BuddyBoss 2.8.20
 */
function bboss_profile_card_template() {
	bboss_get_template_part( 'members/profile-card' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_card_template' ) && ! function_exists( 'bb_profile_card_template' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_card_template()}.
	 *
	 * @deprecated Use bboss_profile_card_template() instead.
	 */
	function bb_profile_card_template() {
		return bboss_profile_card_template();
	}
}
// @bbwt-com-end compat-layer


/**
 * Inject a custom ORDER BY for the Settings 2.0 admin Profile Types listing.
 *
 * Restores two design rules that `WP_Query::parse_orderby()` cannot express
 * with its built-in `orderby` keys:
 *   1. Private items first — toggling a type to private bubbles it to the
 *      top of the list on the next fetch.
 *   2. Within each visibility group, oldest → newest so newly added types
 *      fall to the END of their group instead of the top (the upstream
 *      `bboss_get_active_member_types()` default of `menu_order ASC, post_date
 *      DESC` does the opposite).
 *
 * `FIELD( post_status, 'private' )` returns 1 for private rows and 0 for
 * everything else; `DESC` surfaces the 1s first. The secondary `post_date
 * ASC` orders within each group. Scoped to the member-type post type so it
 * is safe even if registered globally — any other WP_Query that runs while
 * this filter is registered returns its original `$orderby` unchanged. The
 * AJAX handler that needs this order still removes the filter immediately
 * after its single fetch as defense-in-depth.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string   $orderby The current ORDER BY clause produced by WP_Query.
 * @param WP_Query $query   The query object being filtered.
 *
 * @return string Filtered ORDER BY clause.
 */
function bboss_admin_member_types_listing_orderby( $orderby, $query ) {
	global $wpdb;

	if ( bboss_get_member_type_post_type() !== $query->get( 'post_type' ) ) {
		return $orderby;
	}

	return "FIELD({$wpdb->posts}.post_status, 'private') DESC, {$wpdb->posts}.post_date ASC";
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_member_types_listing_orderby' ) && ! function_exists( 'bb_admin_member_types_listing_orderby' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_member_types_listing_orderby()}.
	 *
	 * @deprecated Use bboss_admin_member_types_listing_orderby() instead.
	 */
	function bb_admin_member_types_listing_orderby( $orderby, $query ) {
		return bboss_admin_member_types_listing_orderby( $orderby, $query );
	}
}
// @bbwt-com-end compat-layer


/**
 * Name a member may be shown under on a WordPress-core author surface, when BuddyBoss redacts it.
 *
 * The name a member is shown under is resolved by bboss_core_get_user_displayname(), which applies
 * profile-field visibility and the site-wide Display Name Format. WordPress core does not go
 * through it: several emitters read the raw `display_name` column straight off the user object, so
 * a name part the community hides is published on surfaces BuddyBoss never rendered - the author
 * archive title, its feed, the feed autodiscovery link and the `wp/v2/users` REST response.
 *
 * This returns a replacement ONLY when BuddyBoss actually redacts something. When the resolved name
 * equals the stored column - the normal case, and always the case for a moderator - it returns null
 * and the caller leaves core's own output untouched.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $user_id ID of the member whose name is about to be emitted.
 * @return string|null The name to show instead, or null to leave the value alone.
 */
function bboss_core_get_redacted_core_author_name( $user_id ) {
	$user_id = (int) $user_id;

	// A resolution already in flight is reading the stored column as its own input; standing in
	// front of that read would feed it a redacted name resolved for the wrong viewer, and recurse.
	// See bb_core_is_resolving_user_displayname().
	if ( empty( $user_id ) || bboss_core_is_resolving_user_displayname() ) {
		return null;
	}

	// wp-admin screens are left alone. They are an authenticated, capability-gated context that
	// renders names core's own way throughout, and user management needs the canonical column: a
	// site on the "First Name" format would otherwise list a dozen identical "Peter" rows with no
	// way to tell them apart.
	//
	// admin-ajax.php serves BOTH wp-admin and the front end, and is_admin() reports true on it, so
	// the exemption cannot simply follow is_admin() there. Left unqualified it never applied on that
	// endpoint at all, and a Quick Edit save - which re-renders the row through
	// wp_ajax_inline_save() -> the_author - showed a different name than the page load it replaced.
	// Qualified by the caller's capability alone it applies too widely instead: a member holding
	// `list_users` would then read one name on a front-end page and another in the front-end AJAX
	// response that same page fires - the identical "two names for one member" defect, moved rather
	// than removed. Both therefore have to hold.
	if ( is_admin() ) {
		$is_wp_admin_request = ! wp_doing_ajax();

		if ( ! $is_wp_admin_request && current_user_can( 'list_users' ) ) {
			// Where the request was fired FROM. The referer is the only signal admin-ajax.php
			// carries about that, and it does not have to be trustworthy here: the exemption is a
			// readability choice on a screen, not an access control, and forging it buys nothing -
			// it still needs `list_users`, and a caller holding that reads the raw column off the
			// users screen anyway. No referer, or one from another host (wp_get_referer() drops
			// those), or a front-end one all read as the front end and stay redacted - the safe
			// direction, and the one that keeps a member's name consistent across that page.
			$referer_path = (string) wp_parse_url( (string) wp_get_referer(), PHP_URL_PATH );
			$admin_path   = (string) wp_parse_url( admin_url(), PHP_URL_PATH );

			$is_wp_admin_request = '' !== $admin_path && 0 === strpos( $referer_path, $admin_path );
		}

		if ( $is_wp_admin_request ) {
			return null;
		}
	}

	/**
	 * Filters whether BuddyBoss name visibility is applied to WordPress core author output.
	 *
	 * Covers the author archive title, the author feed, the feed autodiscovery link, `the_author`
	 * and the `wp/v2/users` REST response - and, through BBoss_SEO_Helpers::get_name_map(), the name an
	 * SEO plugin emits in its Open Graph tags and JSON-LD graph. That sixth surface is easy to miss:
	 * returning false here does not only restore core's own author output, it also stops Yoast,
	 * Rank Math and All in One SEO being corrected, so a hidden surname reaches social scrapers.
	 * Return false to leave WordPress core emitting the raw `display_name` column on those
	 * surfaces.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param bool $redact  Whether to apply the redaction. Default true.
	 * @param int  $user_id ID of the member whose name is being emitted.
	 */
	if ( ! apply_filters( 'bb_core_redact_core_author_name', true, $user_id ) ) {
		return null;
	}

	// Per-request memo, keyed by member, viewer AND display-name format. Each registered filter asks
	// for the same answer - the archive title, the feed, `the_author` in a loop, the SEO name map -
	// and one request can ask for a whole archive of authors, so the resolution is performed once per
	// key. The viewer belongs in it because a single request can resolve for more than one:
	// wp_set_current_user() and the `bb_core_get_viewer_user_id` filter both change it mid-request
	// and the answers differ. So does the format: it decides on its own whether the surname is part
	// of the visible name at all - the "First Name" and "Nickname" formats drop it for every viewer,
	// see bp_core_get_user_displayname() - and `bp_core_display_name_format` and
	// `pre_option_bp-display-name-format` are both filterable, so one request can see more than one.
	static $memo = array();

	$memo_key = $user_id . ':' . bboss_core_get_viewer_user_id() . ':' . bboss_core_display_name_format();

	if ( array_key_exists( $memo_key, $memo ) ) {
		return $memo[ $memo_key ];
	}

	// The answer is recorded only once it has been reached, never up front. A pre-seeded "nothing to
	// replace" would survive a throw from any filter on the resolution below and stand the core
	// author filters down for the rest of the request - the same fail-open the try/finally guards
	// against. Left unset, the next call simply resolves again.

	// The raw wp_users row. get_userdata() resolves to the same value, but wraps the row in a
	// WP_User whose construction also loads and maps the member's capabilities - work nothing here
	// reads, and this function is called once per member by BB_SEO_Helpers::get_name_map().
	$user_data = BBoss_Core_User::get_core_userdata( $user_id );

	if ( empty( $user_data ) ) {
		$memo[ $memo_key ] = null;

		return null;
	}

	$raw_display_name = (string) $user_data->display_name;

	if ( '' === $raw_display_name ) {
		$memo[ $memo_key ] = null;

		return null;
	}

	// bp_core_get_user_displayname() raises the marker itself for the branch that reads the stored
	// column; raise it here too so the branches that return before that read are covered as well.
	//
	// try/finally for the same reason the resolver has one: the marker is what stands the
	// WordPress-core author filters down, so leaving it raised fails OPEN - every later
	// get_the_author_display_name / the_author / document_title_parts / rest_prepare_user would
	// return the raw `display_name` column for the rest of the request. A throw from any filter
	// on the resolution must not be able to do that.
	bboss_core_is_resolving_user_displayname( true );

	// Emitting an author name is a READ. The resolution reaches
	// bp_xprofile_get_member_display_name(), which back-fills a missing name field from the user
	// meta and DELETEs the row when the back-filled value is empty - two write queries per distinct
	// author, on every archive page, author feed, wp/v2/users response and SEO name map this filter
	// set newly routes here. Suspend the repair for the duration, exactly as the search re-test
	// does: the resolved value is identical, only the persistence is skipped, and the resolver
	// declines to memoise while suspended so the next legitimate call still performs it.
	bboss_xprofile_is_display_name_self_heal_suspended( true );

	try {
		$resolved = bboss_core_get_user_displayname( $user_id );
	} finally {
		bboss_xprofile_is_display_name_self_heal_suspended( false );
		bboss_core_is_resolving_user_displayname( false );
	}

	// bp_core_get_user_displayname() runs its result through esc_html(), and the
	// wp_specialchars_decode() filter behind it uses the default ENT_NOQUOTES - which does NOT undo
	// `&#039;` or `&quot;`. So for every member with an apostrophe or a double quote in their name the
	// resolved string can never equal the raw wp_users column, the "nothing to replace" branch below
	// is skipped, and the entity-encoded spelling is handed to `the_author`, `rest_prepare_user` and
	// the JSON-LD name map - surfaces where the caller is substituting for a RAW core value and an
	// entity is not decoded again. Decoding here compares like with like and returns the same kind of
	// string the column holds. On a name with no special character it is the identity.
	if ( is_string( $resolved ) ) {
		$resolved = wp_specialchars_decode( $resolved, ENT_QUOTES );
	}

	if ( ! is_string( $resolved ) || '' === $resolved || $resolved === $raw_display_name ) {
		$memo[ $memo_key ] = null;

		return null;
	}

	$memo[ $memo_key ] = $resolved;

	return $resolved;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_redacted_core_author_name' ) && ! function_exists( 'bb_core_get_redacted_core_author_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_redacted_core_author_name()}.
	 *
	 * @deprecated Use bboss_core_get_redacted_core_author_name() instead.
	 */
	function bb_core_get_redacted_core_author_name( $user_id ) {
		return bboss_core_get_redacted_core_author_name( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Apply member name visibility to `get_the_author_meta( 'display_name' )`.
 *
 * Reaches WordPress core's author feed autodiscovery link, comment author output and every theme
 * or plugin that asks core for an author's display name.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $display_name The stored display name.
 * @param int    $user_id      ID of the author.
 * @return string The name this viewer may see.
 */
function bboss_core_filter_the_author_display_name( $display_name, $user_id ) {
	$redacted = bboss_core_get_redacted_core_author_name( $user_id );

	return ( null === $redacted ) ? $display_name : $redacted;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_the_author_display_name' ) && ! function_exists( 'bb_core_filter_the_author_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_the_author_display_name()}.
	 *
	 * @deprecated Use bboss_core_filter_the_author_display_name() instead.
	 */
	function bb_core_filter_the_author_display_name( $display_name, $user_id ) {
		return bboss_core_filter_the_author_display_name( $display_name, $user_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'get_the_author_display_name', 'bb_core_filter_the_author_display_name', 10, 2 );

/**
 * Apply member name visibility to `get_the_author()`.
 *
 * Core reads $authordata->display_name directly here, so the value never passes through
 * get_the_author_meta() and needs its own callback. Feeds the archive title prefix
 * (get_the_archive_title()) and `the_author()` in themes.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string|null $display_name The stored display name, or null when there is no author.
 * @return string|null The name this viewer may see.
 */
function bboss_core_filter_the_author( $display_name ) {
	if ( ! is_string( $display_name ) || '' === $display_name || empty( $GLOBALS['authordata']->ID ) ) {
		return $display_name;
	}

	$redacted = bboss_core_get_redacted_core_author_name( $GLOBALS['authordata']->ID );

	return ( null === $redacted ) ? $display_name : $redacted;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_the_author' ) && ! function_exists( 'bb_core_filter_the_author' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_the_author()}.
	 *
	 * @deprecated Use bboss_core_filter_the_author() instead.
	 */
	function bb_core_filter_the_author( $display_name ) {
		return bboss_core_filter_the_author( $display_name );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'the_author', 'bb_core_filter_the_author' );

/**
 * Apply member name visibility to the author archive's document title.
 *
 * WordPress' wp_get_document_title() reads get_queried_object()->display_name directly, with no filter of its
 * own, so the raw column reaches both `<title>` on the author archive and `<title>` in that
 * author's feed (get_wp_title_rss() calls wp_get_document_title()).
 *
 * Only the author archive is touched, and only the author's own raw name inside it, so a title a
 * theme or SEO plugin has already rewritten keeps whatever else it contains.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $title_parts Parts of the document title.
 * @return array The same parts with the author's hidden name part removed.
 */
function bboss_core_filter_author_document_title_parts( $title_parts ) {
	if ( empty( $title_parts['title'] ) || ! is_string( $title_parts['title'] ) || ! is_author() ) {
		return $title_parts;
	}

	$author = get_queried_object();

	if ( empty( $author->ID ) || empty( $author->display_name ) ) {
		return $title_parts;
	}

	$redacted = bboss_core_get_redacted_core_author_name( $author->ID );

	if ( null === $redacted ) {
		return $title_parts;
	}

	$title_parts['title'] = bboss_core_replace_names( $title_parts['title'], array( $author->display_name => $redacted ) );

	return $title_parts;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_author_document_title_parts' ) && ! function_exists( 'bb_core_filter_author_document_title_parts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_author_document_title_parts()}.
	 *
	 * @deprecated Use bboss_core_filter_author_document_title_parts() instead.
	 */
	function bb_core_filter_author_document_title_parts( $title_parts ) {
		return bboss_core_filter_author_document_title_parts( $title_parts );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'document_title_parts', 'bb_core_filter_author_document_title_parts' );

/**
 * Apply member name visibility to an author-archive title produced by an SEO plugin.
 *
 * WordPress offers `pre_get_document_title` first and returns that value untouched
 * when it is non-empty, so an SEO plugin answering there short-circuits the whole title build:
 * `document_title_parts` never fires and bboss_core_filter_author_document_title_parts() never sees
 * the title. Every major one does this - All in One SEO at priority 99999, Yoast, Rank Math - and
 * they resolve the name from the WP_User object's `display_name` PROPERTY, a plain read that no
 * WordPress filter can intercept. Without this the raw surname reaches `<title>` on exactly the
 * sites this ticket is about, with the rest of the redaction working perfectly around it.
 *
 * Deliberately last: it has to run after whichever plugin produced the title. Only the member's own
 * stored name is replaced inside that string, so a title the plugin has templated keeps everything
 * else it contains. When no plugin answers, `$title` is '' and this returns '' unchanged, leaving
 * core to build the parts and the `document_title_parts` filter to do the work as before.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $title The title an earlier filter produced, or '' when none has.
 * @return string The same title with the author's hidden name part removed.
 */
function bboss_core_filter_author_pre_document_title( $title ) {
	if ( ! is_string( $title ) || '' === $title || ! is_author() ) {
		return $title;
	}

	$author = get_queried_object();

	if ( empty( $author->ID ) || empty( $author->display_name ) ) {
		return $title;
	}

	$redacted = bboss_core_get_redacted_core_author_name( $author->ID );

	if ( null === $redacted ) {
		return $title;
	}

	return bboss_core_replace_names( $title, array( $author->display_name => $redacted ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_author_pre_document_title' ) && ! function_exists( 'bb_core_filter_author_pre_document_title' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_author_pre_document_title()}.
	 *
	 * @deprecated Use bboss_core_filter_author_pre_document_title() instead.
	 */
	function bb_core_filter_author_pre_document_title( $title ) {
		return bboss_core_filter_author_pre_document_title( $title );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'pre_get_document_title', 'bb_core_filter_author_pre_document_title', 1000000 );

/**
 * Apply member name visibility to the `wp/v2/users` REST response.
 *
 * WP_REST_Users_Controller copies the raw `display_name` column into the `name` field. The route is
 * readable by anonymous callers for any user who has published content, so without this the
 * community's own members endpoint redacts a name that WordPress' endpoint hands out in full.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param WP_REST_Response $response The response object.
 * @param WP_User          $user     The user object used to create the response.
 * @return WP_REST_Response The response, with `name` resolved for the requesting viewer.
 */
function bboss_core_filter_rest_prepare_user( $response, $user ) {
	if ( ! ( $response instanceof WP_REST_Response ) || empty( $user->ID ) ) {
		return $response;
	}

	// REST is not is_admin(), so the wp-admin exemption in the resolver cannot see the user-picker
	// and user-list requests the block editor and wp-admin screens make over this route. Gate them
	// on the capability those screens require instead, for the same reason: user management needs
	// the canonical column to tell two members with the same first name apart. Anonymous callers
	// and ordinary members - the audience this ticket is about - never hold it.
	// is_user_logged_in() FIRST, and not as a shortcut. current_user_can() was observed returning
	// true for user 0 on this very route when `_fields` is set - the capability check is answered
	// from a cap cache that a full-response build happens to reset and a trimmed one does not - so
	// the exemption fired for an ANONYMOUS caller and `?_fields=name` published the withheld
	// surname while the same route without the parameter redacted it. A logged-out request can
	// never be one of the wp-admin screens this exemption exists for, so the login state is the
	// reliable half of the test and is asked first.
	// `list_users` cannot carry this exemption. buddyboss-app's
	// BuddyBossApp\ClientCommon::give_permissions_list_users() attaches a `user_has_cap` filter that
	// answers `list_users` TRUE for EVERY caller - user 0 included - for the duration of
	// WP_REST_Users_Controller::get_item(), which is exactly the window `rest_prepare_user` fires
	// in. An ordinary subscriber could therefore read a withheld surname straight off
	// `wp/v2/users/<id>?_fields=name`. A referer test is no help either: wp_get_referer() reads the
	// `_wp_http_referer` REQUEST parameter, so the caller supplies that too.
	//
	// `edit_users` is what the wp-admin user-management screens this exemption exists for actually
	// require, and the App's grant returns early for every capability except `list_users`, so it
	// cannot be forged through that window.
	// `edit_users` maps to `do_not_allow` for a non-super-admin on multisite
	// (wp-includes/capabilities.php), so a SITE administrator would lose this exemption and the
	// users table would show two indistinguishable "Alex" rows - the disambiguation the exemption
	// exists for. `manage_network_users` restores it for them without widening it to the
	// `list_users` the App grants to everyone.
	if ( current_user_can( 'edit_users' ) || current_user_can( 'manage_network_users' ) ) {
		return $response;
	}

	$data = $response->get_data();

	if ( ! is_array( $data ) || ! isset( $data['name'] ) ) {
		return $response;
	}

	$redacted = bboss_core_get_redacted_core_author_name( $user->ID );

	if ( null === $redacted ) {
		return $response;
	}

	$data['name'] = $redacted;
	$response->set_data( $data );

	return $response;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_rest_prepare_user' ) && ! function_exists( 'bb_core_filter_rest_prepare_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_rest_prepare_user()}.
	 *
	 * @deprecated Use bboss_core_filter_rest_prepare_user() instead.
	 */
	function bb_core_filter_rest_prepare_user( $response, $user ) {
		return bboss_core_filter_rest_prepare_user( $response, $user );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'rest_prepare_user', 'bb_core_filter_rest_prepare_user', 10, 2 );

/**
 * Stop `wp/v2/users?search=` confirming a name part the viewer may not read.
 *
 * Redacting the `name` field is not enough on a search route. WP_User_Query matches `search` against
 * the raw `user_nicename`/`display_name` columns, so a caller who cannot be SHOWN a surname can still
 * ask whether it exists: `?search=Quillfeather` returns the member, `?search=Xylophone` returns
 * nothing, and the difference between those two responses is the withheld name. Repeated a character
 * at a time that reconstructs it, anonymously.
 *
 * The same rule the member directory applies is applied here, through the same producer, so the two
 * cannot answer the question differently. Only members whose match lies ONLY in a part this viewer
 * may not read are excluded - a member matching on a public name part is a legitimate hit and is
 * still returned.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array           $prepared_args WP_User_Query arguments.
 * @param WP_REST_Request $request       The REST request.
 * @return array Arguments, with the members whose only match is withheld excluded.
 */
function bboss_core_filter_rest_user_query_name_matches( $prepared_args, $request ) {
	global $wpdb;

	if ( empty( $prepared_args['search'] ) || ! function_exists( 'bboss_xprofile_get_hidden_name_search_user_ids' ) ) {
		return $prepared_args;
	}

	// WP 6.8+ lets a caller restrict which columns the search runs against. When `display_name` is
	// not among them the search cannot be answering from a name part at all, so there is nothing
	// here to withhold and narrowing the set would only drop legitimate hits.
	$search_columns = array();

	if ( $request instanceof WP_REST_Request ) {
		$search_columns = (array) $request->get_param( 'search_columns' );
	}

	if ( ! empty( $search_columns ) && ! in_array( 'name', $search_columns, true ) ) {
		return $prepared_args;
	}

	$viewer_id = bboss_core_get_viewer_user_id();

	if ( function_exists( 'bboss_xprofile_search_viewer_sees_every_name' ) && bboss_xprofile_search_viewer_sees_every_name( $viewer_id ) ) {
		return $prepared_args;
	}

	$term = trim( (string) $prepared_args['search'], '*' );

	if ( '' === $term ) {
		return $prepared_args;
	}

	$like   = '%' . $wpdb->esc_like( $term ) . '%';
	$hidden = bboss_xprofile_get_hidden_name_search_user_ids( array( $like ), $viewer_id );

	// false is "this could not be resolved", never "nobody is hidden". The member directory answers
	// that by withholding the display_name leg only, so this does the same: the members whose name
	// match cannot be verified are excluded, and every other search column still answers. Returning
	// no results at all would turn one transient database error into a site-wide empty member
	// search, which is a worse failure than the one being guarded against.
	if ( false === $hidden ) {
		$hidden = bboss_core_get_name_only_search_match_ids( $like );
	}

	$hidden = array_filter( array_map( 'intval', (array) $hidden ) );

	if ( empty( $hidden ) ) {
		return $prepared_args;
	}

	// A member whose PUBLIC identifier also matches is a legitimate hit and must stay. Excluding by
	// user id removes them from every search column at once, so without this a member called `bbde`
	// vanished from a search for "b" because their withheld surname happened to match too.
	$hidden = bboss_core_remove_public_identifier_matches( $hidden, $like );

	if ( empty( $hidden ) ) {
		return $prepared_args;
	}

	$existing                 = isset( $prepared_args['exclude'] ) ? (array) $prepared_args['exclude'] : array();
	$prepared_args['exclude'] = array_values( array_unique( array_merge( array_map( 'intval', $existing ), $hidden ) ) );

	return $prepared_args;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_rest_user_query_name_matches' ) && ! function_exists( 'bb_core_filter_rest_user_query_name_matches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_rest_user_query_name_matches()}.
	 *
	 * @deprecated Use bboss_core_filter_rest_user_query_name_matches() instead.
	 */
	function bb_core_filter_rest_user_query_name_matches( $prepared_args, $request ) {
		return bboss_core_filter_rest_user_query_name_matches( $prepared_args, $request );
	}
}
// @bbwt-com-end compat-layer

// Priority 99: buddyboss-app registers its own `rest_user_query` listeners at 10 and overwrites
// `include`/`exclude` wholesale, so a lower priority here is silently discarded.
add_filter( 'rest_user_query', 'bb_core_filter_rest_user_query_name_matches', 99, 2 );

/**
 * Members whose display_name matches a term, used when the visibility producer cannot answer.
 *
 * Members whose PUBLIC identifier matches the term in its own right are excluded here, in SQL,
 * rather than read into PHP and removed afterwards. The caller drops them either way - it applies
 * bboss_core_remove_public_identifier_matches() to whichever branch produced the ids - so the set it
 * ends up with is identical; what changes is that a term matching most of the member table no
 * longer becomes a 70,000-element PHP array and a 410 KB `IN ( … )` statement on the way there.
 * This runs on the fail-closed path, which an anonymous REST search reaches on a transient read
 * error, so it is precisely the moment the site can least afford the extra work.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $like LIKE pattern, already escaped.
 * @return int[] User ids whose display_name matches and whose public identifier does not.
 */
function bboss_core_get_name_only_search_match_ids( $like ) {
	global $wpdb;

	// NOT ( login OR nicename ) expressed as NOT login AND NOT nicename - the same set
	// bb_core_remove_public_identifier_matches() computes, decided by the database.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- visibility filtering must read current values.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->users} WHERE display_name LIKE %s AND user_login NOT LIKE %s AND user_nicename NOT LIKE %s",
			$like,
			$like,
			$like
		)
	);

	return array_filter( array_map( 'intval', (array) $ids ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_get_name_only_search_match_ids' ) && ! function_exists( 'bb_core_get_name_only_search_match_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_get_name_only_search_match_ids()}.
	 *
	 * @deprecated Use bboss_core_get_name_only_search_match_ids() instead.
	 */
	function bb_core_get_name_only_search_match_ids( $like ) {
		return bboss_core_get_name_only_search_match_ids( $like );
	}
}
// @bbwt-com-end compat-layer


/**
 * Drop members whose public identifier matches the term in its own right.
 *
 * `user_login` and `user_nicename` are public - they appear in the member's permalink - so a match
 * on either is not a disclosure and the member must remain findable by it.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int[]  $user_ids Ids about to be excluded.
 * @param string $like     LIKE pattern, already escaped.
 * @return int[] The subset that matched ONLY on a withheld name part.
 */
function bboss_core_remove_public_identifier_matches( $user_ids, $like ) {
	global $wpdb;

	$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );

	if ( empty( $user_ids ) ) {
		return array();
	}

	// Chunked: the ids handed in are whatever the producer resolved, and past its budget that is
	// the candidate set rather than a handful of matches. Only the members who DO match a public
	// identifier come back, so the collected set is bounded by the answer and not by the input.
	$public = array();

	foreach ( array_chunk( $user_ids, 1000 ) as $id_chunk ) {
		$ids_sql = implode( ',', $id_chunk );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- ids are ints, the pattern is bound.
		$matched = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->users} WHERE ID IN ( {$ids_sql} ) AND ( user_login LIKE %s OR user_nicename LIKE %s )",
				$like,
				$like
			)
		);

		foreach ( (array) $matched as $public_user_id ) {
			$public[] = (int) $public_user_id;
		}
	}

	$public = array_filter( $public );

	return array_values( array_diff( $user_ids, $public ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_remove_public_identifier_matches' ) && ! function_exists( 'bb_core_remove_public_identifier_matches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_remove_public_identifier_matches()}.
	 *
	 * @deprecated Use bboss_core_remove_public_identifier_matches() instead.
	 */
	function bb_core_remove_public_identifier_matches( $user_ids, $like ) {
		return bboss_core_remove_public_identifier_matches( $user_ids, $like );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redact the author name WordPress publishes in an oEmbed response.
 *
 * The sixth WP-core surface this bridge covers, and the one that reaches furthest: core builds the
 * payload in get_oembed_response_data() with a raw `$author->display_name` property read, and every
 * page advertises the endpoint itself through a `<link rel="alternate" type="application/json+oembed">`
 * tag. Slack, Discord, Flipboard and Embedly follow that link, so a member whose surname is withheld
 * had it published in the link preview of every post they wrote, to an unauthenticated GET, in JSON
 * and in XML - from a page whose own HTML was correctly redacted.
 *
 * bboss_core_get_redacted_core_author_name() returns null in wp-admin, during a re-entrant resolution
 * and when `bb_core_redact_core_author_name` is filtered false; the payload is left untouched in all
 * three, so no other oEmbed consumer changes behaviour.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array   $data The response data.
 * @param WP_Post $post The post object.
 * @return array The response data, with the author name resolved for this viewer.
 */
function bboss_core_filter_oembed_author_name( $data, $post ) {
	if ( ! is_array( $data ) || empty( $data['author_name'] ) || empty( $post->post_author ) ) {
		return $data;
	}

	$redacted = bboss_core_get_redacted_core_author_name( (int) $post->post_author );

	if ( null === $redacted ) {
		return $data;
	}

	$data['author_name'] = $redacted;

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_filter_oembed_author_name' ) && ! function_exists( 'bb_core_filter_oembed_author_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_filter_oembed_author_name()}.
	 *
	 * @deprecated Use bboss_core_filter_oembed_author_name() instead.
	 */
	function bb_core_filter_oembed_author_name( $data, $post ) {
		return bboss_core_filter_oembed_author_name( $data, $post );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'oembed_response_data', 'bb_core_filter_oembed_author_name', 10, 2 );
