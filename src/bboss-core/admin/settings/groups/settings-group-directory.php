<?php
/**
 * BuddyBoss Admin Settings - Group Directory Panel.
 *
 * Registers sections and fields for the Group Directory side panel.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Group Directory panel sections and fields.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_groups_register_directory_panel_fields() {

	// -------------------------------------------------------------------------
	// SECTION: Group Directory
	// -------------------------------------------------------------------------
	bboss_register_feature_section(
		'groups',
		'group_directory',
		'group_directory',
		array(
			'title'       => __( 'Group Directory', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'description' => '',
			'order'       => 10,
			'help_url'    => '636140',
		)
	);

	// FIELD: Enabled View(s).
	bboss_register_feature_field(
		'groups',
		'group_directory',
		'group_directory',
		array(
			'name'              => 'bp-group-layout-format',
			'label'             => __( 'Enabled View(s)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'select',
			'description'       => __( 'Display group directories in Grid View, List View, or allow toggling between both views.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'           => bboss_get_option( 'bp-group-layout-format', 'grid' ),
			'sanitize_callback' => 'bboss_groups_sanitize_layout_format',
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
		'groups',
		'group_directory',
		'group_directory',
		array(
			'name'              => 'bp-group-layout-default-format',
			'label'             => __( 'Default View', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'radio',
			'description'       => '',
			'default'           => bboss_group_layout_default_format( 'grid' ),
			'sanitize_callback' => 'bboss_groups_sanitize_default_format',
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
				'field' => 'bp-group-layout-format',
				'value' => 'list_grid',
			),
			'order'             => 20,
		)
	);


	/**
	 * Fires after Group Directory section fields are registered.
	 * Allows third-party extensions to add more fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_groups_settings_after_directory_fields' );
}
