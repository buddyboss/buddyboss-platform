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
			'title'       => __( 'Member Directory', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'             => __( 'Enabled View(s)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'select',
			'description'       => __( 'Display member directories in grid view, list view, or allow toggling between both views.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'           => bboss_get_option( 'bp-profile-layout-format', 'list_grid' ),
			'sanitize_callback' => 'bboss_members_sanitize_layout_format',
			'options'           => array(
				array(
					'label' => __( 'Grid and List', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'list_grid',
				),
				array(
					'label' => __( 'Grid', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'grid',
				),
				array(
					'label' => __( 'List', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'             => __( 'Default View', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'radio',
			'description'       => '',
			'default'           => bboss_profile_layout_default_format( 'grid' ),
			'sanitize_callback' => 'bboss_members_sanitize_default_format',
			'options'           => array(
				array(
					'label' => __( 'Grid', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'grid',
				),
				array(
					'label' => __( 'List', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'             => __( 'Primary Action', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'select',
			'description'       => __( 'Select which profile action to show as a primary button. The remaining enabled profile actions will be shown as secondary buttons underneath.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'           => function_exists( 'bboss_get_member_directory_primary_action' ) ? bboss_get_member_directory_primary_action() : '',
			'sanitize_callback' => 'sanitize_key',
			'options'           => array(
				array(
					'label' => __( 'None', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => '',
				),
				array(
					'label' => __( 'Follow', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'follow',
				),
				array(
					'label' => __( 'Connect', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'connect',
				),
				array(
					'label' => __( 'Send Message', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'message',
				),
			),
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
