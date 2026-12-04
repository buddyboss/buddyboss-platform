<?php
/**
 * BuddyBoss Admin Settings - Member Directory Panel.
 *
 * Registers sections and fields for the Member Directory side panel.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Member Directory panel sections and fields.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_members_register_member_directory_panel_fields() {

	// -------------------------------------------------------------------------
	// SECTION: Member Directory
	// -------------------------------------------------------------------------
	bboss_register_feature_section(
		'members',
		'member_directory',
		'member_directory',
		array(
			'title'       => __( 'Member Directory', 'buddyboss' ),
			'description' => '',
			'order'       => 10,
		)
	);

	// FIELD: Enabled View(s).
	bboss_register_feature_field(
		'members',
		'member_directory',
		'member_directory',
		array(
			'name'              => 'bp-profile-layout-format',
			'label'             => __( 'Enabled View(s)', 'buddyboss' ),
			'type'              => 'select',
			'description'       => __( 'Display member directories in grid view, list view, or allow toggling between both views.', 'buddyboss' ),
			'default'           => bboss_get_option( 'bp-profile-layout-format', 'list_grid' ),
			'sanitize_callback' => 'bboss_members_sanitize_layout_format',
			'options'           => array(
				array(
					'label' => __( 'Grid and List', 'buddyboss' ),
					'value' => 'list_grid',
				),
				array(
					'label' => __( 'Grid', 'buddyboss' ),
					'value' => 'grid',
				),
				array(
					'label' => __( 'List', 'buddyboss' ),
					'value' => 'list',
				),
			),
			'order'             => 10,
		)
	);

	// FIELD: Default View (conditional — only when both grid and list are enabled).
	bboss_register_feature_field(
		'members',
		'member_directory',
		'member_directory',
		array(
			'name'              => 'bp-profile-layout-default-format',
			'label'             => __( 'Default View', 'buddyboss' ),
			'type'              => 'radio',
			'description'       => '',
			'default'           => bboss_profile_layout_default_format( 'grid' ),
			'sanitize_callback' => 'bboss_members_sanitize_default_format',
			'options'           => array(
				array(
					'label' => __( 'Grid', 'buddyboss' ),
					'value' => 'grid',
				),
				array(
					'label' => __( 'List', 'buddyboss' ),
					'value' => 'list',
				),
			),
			'conditional'       => array(
				'field' => 'bp-profile-layout-format',
				'value' => 'list_grid',
			),
			'order'             => 20,
		)
	);

	// @bbwt-com-start pro-gates
	// FIELD: Elements (Pro only, toggle_list).
	// Static options hardcoded here so the field renders with PRO badges when Pro is disabled.
	// When Pro is active, Pro's enrichment filter overrides options with dynamic bp-hide states.
	bboss_register_feature_field(
		'members',
		'member_directory',
		'member_directory',
		array(
			'name'              => 'bb-member-directory-elements',
			'label'             => __( 'Elements', 'buddyboss' ),
			'type'              => 'toggle_list',
			'description'       => __( 'Select which elements to show in your member directories.', 'buddyboss' ),
			'default'           => array(),
			'sanitize_callback' => 'bboss_members_sanitize_toggle_list',
			'options'           => array(
				array(
					'label' => __( 'Online Status', 'buddyboss' ),
					'value' => 'online-status',
				),
				array(
					'label' => __( 'Profile Type', 'buddyboss' ),
					'value' => 'profile-type',
				),
				array(
					'label' => __( 'Followers', 'buddyboss' ),
					'value' => 'followers',
				),
				array(
					'label' => __( 'Last Active', 'buddyboss' ),
					'value' => 'last-active',
				),
				array(
					'label' => __( 'Joined Date', 'buddyboss' ),
					'value' => 'joined-date',
				),
			),
			'pro_only'          => true,
			'order'             => 30,
		)
	);

	// FIELD: Profile Actions (Pro only, toggle_list).
	// Static options hardcoded here so the field renders with PRO badges when Pro is disabled.
	// When Pro is active, Pro's enrichment filter overrides options with dynamic bp-hide states.
	bboss_register_feature_field(
		'members',
		'member_directory',
		'member_directory',
		array(
			'name'              => 'bb-member-profile-actions',
			'label'             => __( 'Profile Actions', 'buddyboss' ),
			'type'              => 'toggle_list',
			'description'       => __( 'Select which profile actions to enable in your member directories.', 'buddyboss' ),
			'default'           => array(),
			'sanitize_callback' => 'bboss_members_sanitize_toggle_list',
			'options'           => array(
				array(
					'label' => __( 'Follow', 'buddyboss' ),
					'value' => 'follow',
				),
				array(
					'label' => __( 'Connect', 'buddyboss' ),
					'value' => 'connect',
				),
				array(
					'label' => __( 'Send Message', 'buddyboss' ),
					'value' => 'message',
				),
			),
			'pro_only'          => true,
			'order'             => 40,
		)
	);
	// @bbwt-com-end pro-gates

	// FIELD: Primary Action (select). Pro only where the fenced flag below is present.
	// Builds without that flag (the wordpress.org edition) register a normal, saveable
	// field: its name is the option bb_get_member_directory_primary_action() reads.
	// Static options hardcoded here so the field renders with PRO badges when Pro is disabled.
	// When Pro is active, Pro's enrichment filter overrides options with dynamic values.
	bboss_register_feature_field(
		'members',
		'member_directory',
		'member_directory',
		array(
			'name'              => 'bb-member-profile-primary-action',
			'label'             => __( 'Primary Action', 'buddyboss' ),
			'type'              => 'select',
			'description'       => __( 'Select which profile action to show as a primary button. The remaining enabled profile actions will be shown as secondary buttons underneath.', 'buddyboss' ),
			'default'           => function_exists( 'bboss_get_member_directory_primary_action' ) ? bboss_get_member_directory_primary_action() : '',
			'sanitize_callback' => 'sanitize_key',
			'options'           => array(
				array(
					'label' => __( 'None', 'buddyboss' ),
					'value' => '',
				),
				array(
					'label' => __( 'Follow', 'buddyboss' ),
					'value' => 'follow',
				),
				array(
					'label' => __( 'Connect', 'buddyboss' ),
					'value' => 'connect',
				),
				array(
					'label' => __( 'Send Message', 'buddyboss' ),
					'value' => 'message',
				),
			),
			// @bbwt-com-start pro-gates
			'pro_only'          => true,
			// @bbwt-com-end pro-gates
			'order'             => 50,
		)
	);

	/**
	 * Fires after Member Directory section fields are registered.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_members_settings_after_directory_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_members_register_member_directory_panel_fields' ) && ! function_exists( 'bb_members_register_member_directory_panel_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_members_register_member_directory_panel_fields()}.
	 *
	 * @deprecated Use bboss_members_register_member_directory_panel_fields() instead.
	 */
	function bb_members_register_member_directory_panel_fields() {
		return bboss_members_register_member_directory_panel_fields();
	}
}
// @bbwt-com-end compat-layer

