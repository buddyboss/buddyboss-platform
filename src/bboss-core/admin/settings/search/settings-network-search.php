<?php
/**
 * BuddyBoss Admin Settings - Search Network Search Panel.
 *
 * Registers the Network Search side panel sections and fields for the
 * Search feature in the Settings 2.0 registry.
 *
 * @package BuddyBoss\Core\Administration
 * @since   BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Network Search panel sections and fields.
 *
 * Called from bboss-admin-settings-search.php after side panels are registered.
 *
 * All component toggles (Members, Forums, Groups, etc.) are registered as
 * fields within a single section so the React UI renders them in one
 * continuous card — matching the Figma design.
 *
 * Note: xProfile fields are registered lazily via bb_admin_settings_before_get_feature
 * because bboss_xprofile_get_groups() returns empty results at bb_register_features time
 * (the xProfile DB layer isn't fully initialized yet at bp_loaded priority 5).
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_search_register_network_search_fields() {

	// Single section for the entire Network Search panel.
	bboss_register_feature_section(
		'search',
		'network_search',
		'network_search_components',
		array(
			'title'       => __( 'Network Search', 'buddyboss' ),
			'description' => __( 'All listed BuddyBoss components are searchable. The switches indicate which ones are included in searches.', 'buddyboss' ),
			'order'       => 10,
		)
	);

	// =========================================================================
	// Members.
	// =========================================================================
	bboss_register_feature_field(
		'search',
		'network_search',
		'network_search_components',
		array(
			'name'              => 'bp_search_members',
			'label'             => __( 'Members', 'buddyboss' ),
			'description'       => __( 'Allow member searching', 'buddyboss' ),
			'type'              => 'toggle',
			'default'           => absint( bboss_get_option( 'bp_search_members', 1 ) ),
			'sanitize_callback' => 'absint',
			'order'             => 10,
		)
	);

	// User account fields — use bp_get_search_user_fields() when available,
	// otherwise inline fallback values since the function is defined in
	// bboss-search-functions.php which loads at 'init' (after bb_register_features).
	$user_fields = function_exists( 'bboss_get_search_user_fields' )
		? bboss_get_search_user_fields()
		: array(
			'user_meta'    => __( 'User Meta', 'buddyboss' ),
			'display_name' => __( 'Display Name', 'buddyboss' ),
			'user_email'   => __( 'User Email', 'buddyboss' ),
			'user_login'   => __( 'Username', 'buddyboss' ),
		);

	$child_order = 20;
	foreach ( $user_fields as $field_key => $field_label ) {
		$option_name = 'bp_search_user_field_' . $field_key;
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => $option_name,
				'label'             => $field_label,
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( $option_name, 0 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_members',
				'child_group_label' => __( 'Account', 'buddyboss' ),
				'order'             => $child_order,
			)
		);
		$child_order += 10;
	}

	// xProfile fields are registered lazily — see bb_search_lazy_register_xprofile_fields().

	// =========================================================================
	// Forums (conditional).
	// =========================================================================
	if ( bboss_is_active( 'forums' ) ) {
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_post_type_forum',
				'label'             => __( 'Forums', 'buddyboss' ),
				'description'       => __( 'Allow forum searching', 'buddyboss' ),
				'type'              => 'toggle',
				'default'           => absint( bboss_get_option( 'bp_search_post_type_forum', 1 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 100,
			)
		);

		// FIELD: Discussion (child).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_post_type_topic',
				'label'             => __( 'Discussion', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_post_type_topic', 1 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_post_type_forum',
				'order'             => 110,
			)
		);

		// FIELD: Discussion Tags (child).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_topic_tax_topic-tag',
				'label'             => __( 'Discussion Tags', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_topic_tax_topic-tag', 0 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_post_type_forum',
				'order'             => 120,
			)
		);

		// FIELD: Replies (child).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_post_type_reply',
				'label'             => __( 'Replies', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_post_type_reply', 1 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_post_type_forum',
				'order'             => 130,
			)
		);
	}

	// =========================================================================
	// Groups (conditional).
	// =========================================================================
	if ( bboss_is_active( 'groups' ) ) {
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_groups',
				'label'             => __( 'Groups', 'buddyboss' ),
				'description'       => __( 'Allow group searching', 'buddyboss' ),
				'type'              => 'toggle',
				'default'           => absint( bboss_get_option( 'bp_search_groups', 1 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 200,
			)
		);
	}

	// =========================================================================
	// Photos (conditional).
	// =========================================================================
	if ( bboss_is_active( 'media' ) ) {
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_photos',
				'label'             => __( 'Photos', 'buddyboss' ),
				'description'       => __( 'Allow photo searching', 'buddyboss' ),
				'type'              => 'toggle',
				'default'           => absint( bboss_get_option( 'bp_search_photos', 0 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 300,
			)
		);

		// FIELD: Albums (child of Photos).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_albums',
				'label'             => __( 'Albums', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_albums', 0 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_photos',
				'order'             => 310,
			)
		);

		// @bbwt-com-start addons-media
		// Videos are provided by BuddyBoss Add-ons; the search only runs when the component is active.
		if ( bboss_is_active( 'video' ) ) {
			// =====================================================================
			// Videos.
			// =====================================================================
			bboss_register_feature_field(
				'search',
				'network_search',
				'network_search_components',
				array(
					'name'              => 'bp_search_videos',
					'label'             => __( 'Videos', 'buddyboss' ),
					'description'       => __( 'Allow video searching', 'buddyboss' ),
					'type'              => 'toggle',
					'default'           => absint( bboss_get_option( 'bp_search_videos', 0 ) ),
					'sanitize_callback' => 'absint',
					'order'             => 400,
				)
			);
		}
		// @bbwt-com-end addons-media
	}

	// @bbwt-com-start addons-media
	// =========================================================================
	// Documents (conditional).
	// =========================================================================
	if ( bboss_is_active( 'media' ) && function_exists( 'bboss_is_group_document_support_enabled' ) && ( bboss_is_group_document_support_enabled() || bboss_is_profile_document_support_enabled() ) ) {
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_documents',
				'label'             => __( 'Documents', 'buddyboss' ),
				'description'       => __( 'Allow document searching', 'buddyboss' ),
				'type'              => 'toggle',
				'default'           => absint( bboss_get_option( 'bp_search_documents', 0 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 500,
			)
		);

		// FIELD: Folders (child of Documents).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_folders',
				'label'             => __( 'Folders', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_folders', 0 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_documents',
				'order'             => 510,
			)
		);
	}
	// @bbwt-com-end addons-media

	// =========================================================================
	// Activity (conditional).
	// =========================================================================
	if ( bboss_is_active( 'activity' ) ) {
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_activity',
				'label'             => __( 'Activity', 'buddyboss' ),
				'description'       => __( 'Allow activity searching', 'buddyboss' ),
				'type'              => 'toggle',
				'default'           => absint( bboss_get_option( 'bp_search_activity', 1 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 600,
			)
		);

		// FIELD: Activity comments (child).
		bboss_register_feature_field(
			'search',
			'network_search',
			'network_search_components',
			array(
				'name'              => 'bp_search_activity_comments',
				'label'             => __( 'Activity comments', 'buddyboss' ),
				'type'              => 'checkbox',
				'default'           => absint( bboss_get_option( 'bp_search_activity_comments', 1 ) ),
				'sanitize_callback' => 'absint',
				'parent_field'      => 'bp_search_activity',
				'order'             => 610,
			)
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_register_network_search_fields' ) && ! function_exists( 'bb_search_register_network_search_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_register_network_search_fields()}.
	 *
	 * @deprecated Use bboss_search_register_network_search_fields() instead.
	 */
	function bb_search_register_network_search_fields() {
		return bboss_search_register_network_search_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Lazy-register xProfile fields for the Search Network Search panel.
 *
 * Deferred to the AJAX request because bboss_xprofile_get_groups() returns
 * empty at bb_register_features time (bp_loaded priority 5) — the xProfile
 * DB layer isn't fully initialized yet. This hook fires when the admin
 * loads the Search settings page, at which point xProfile data is available.
 *
 * Uses a static flag to prevent duplicate registration across multiple
 * AJAX calls in the same request.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string $feature_id The feature being loaded.
 */
function bboss_search_lazy_register_xprofile_fields( $feature_id ) {

	if ( 'search' !== $feature_id ) {
		return;
	}

	// Prevent duplicate registration.
	static $registered = false;
	if ( $registered ) {
		return;
	}
	$registered = true;

	if ( ! bboss_is_active( 'xprofile' ) || ! function_exists( 'bboss_xprofile_get_groups' ) ) {
		return;
	}

	$groups = bboss_xprofile_get_groups(
		array(
			'fetch_fields' => true,
		)
	);

	if ( empty( $groups ) ) {
		return;
	}

	// Start after the 4 hardcoded user fields (orders 20, 30, 40, 50).
	$child_order = 60;

	foreach ( $groups as $group ) {
		if ( ! is_object( $group ) || empty( $group->fields ) ) {
			continue;
		}

		$group_label = ! empty( $group->name ) ? $group->name : '';

		foreach ( $group->fields as $field ) {
			if ( ! is_object( $field ) || empty( $field->id ) ) {
				continue;
			}

			if ( true === bboss_core_hide_display_name_field( $field->id ) ) {
				continue;
			}

			$option_name = 'bp_search_xprofile_' . $field->id;
			bboss_register_feature_field(
				'search',
				'network_search',
				'network_search_components',
				array(
					'name'              => $option_name,
					'label'             => $field->name,
					'type'              => 'checkbox',
					'default'           => absint( bboss_get_option( $option_name, 0 ) ),
					'sanitize_callback' => 'absint',
					'parent_field'      => 'bp_search_members',
					'child_group_label' => $group_label,
					'order'             => $child_order,
				)
			);
			$child_order += 10;
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_search_lazy_register_xprofile_fields' ) && ! function_exists( 'bb_search_lazy_register_xprofile_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_search_lazy_register_xprofile_fields()}.
	 *
	 * @deprecated Use bboss_search_lazy_register_xprofile_fields() instead.
	 */
	function bb_search_lazy_register_xprofile_fields( $feature_id ) {
		return bboss_search_lazy_register_xprofile_fields( $feature_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_admin_settings_before_get_feature', 'bb_search_lazy_register_xprofile_fields' );
