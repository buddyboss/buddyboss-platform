<?php
/**
 * BuddyBoss Admin Settings - Group Settings Panel.
 *
 * Registers sections and fields for the Group Settings side panel.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Group Settings panel sections and fields.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_groups_register_settings_panel_fields() {

	// -------------------------------------------------------------------------
	// SECTION: Group Settings
	// -------------------------------------------------------------------------
	bboss_register_feature_section(
		'groups',
		'group_settings',
		'group_settings',
		array(
			'title'       => __( 'Group Settings', 'buddyboss' ),
			'description' => '',
			'order'       => 10,
			'help_url'    => '636124',
		)
	);

	// FIELD: Group Creation.
	// `invert_value`: Legacy DB stores 1 = restricted. Toggle shows "Enable", so invert for display.
	// Raw DB value preserved for backward compatibility with `bp_restrict_group_creation()`.
	// Round-trip: toggle ON (Enable) → DB stores 0; toggle OFF (Disable) → DB stores 1.
	//
	// Builds without the Access Controls panel (the wordpress.org edition) keep the help text without the link to it.
	$bb_group_creation_help_text = __( 'Administrators can always create groups, regardless of this setting.', 'buddyboss' );
	// @bbwt-com-start pro-gates
	$bb_group_creation_help_text = sprintf(
		/* translators: %s: Access Controls link. */
		__( 'Administrators can always create groups, regardless of this setting. You can configure who can create groups in %s.', 'buddyboss' ),
		'<a href="' . esc_url( bboss_get_feature_settings_url( 'groups', 'access_controls' ) ) . '">' . __( 'Access Controls', 'buddyboss' ) . '</a>'
	);
	// @bbwt-com-end pro-gates
	bboss_register_feature_field(
		'groups',
		'group_settings',
		'group_settings',
		array(
			'name'              => 'bp_restrict_group_creation',
			'label'             => __( 'Group Creation', 'buddyboss' ),
			'type'              => 'toggle',
			'description'       => __( 'Enable social group creation by all members', 'buddyboss' ),
			'help_text'         => $bb_group_creation_help_text,
			'default'           => bboss_restrict_group_creation(),
			'sanitize_callback' => 'absint',
			'invert_value'      => true,
			'order'             => 10,
		)
	);

	// @bbwt-com-start pro-gates
	// FIELD: Subscriptions (conditional on notifications + activity/forums). Group subscriptions
	// ship with BuddyBoss Add-ons, which unlocks this field; without it the field shows an upgrade badge.
	if ( bboss_is_active( 'notifications' ) && ( bboss_is_active( 'activity' ) || bboss_is_active( 'forums' ) ) ) {
		bboss_register_feature_field(
			'groups',
			'group_settings',
			'group_settings',
			array(
				'name'              => 'bb_enable_group_subscriptions',
				'label'             => __( 'Subscriptions', 'buddyboss' ),
				'type'              => 'toggle',
				'description'       => __( 'Allow members to subscribe to groups', 'buddyboss' ),
				'help_text'         => __( 'When a member is subscribed to a group, they can receive notifications of new activity posts and discussions created in the group.', 'buddyboss' ),
				'default'           => (int) bboss_get_option( 'bb_enable_group_subscriptions', 1 ),
				'sanitize_callback' => 'absint',
				'order'             => 20,
				'pro_only'          => true,
				// The upgrade popup content comes from the remote field-upgrades catalog
				// (bb-field-upgrades.json). See bb_admin_addon_upsell_field_names().
			)
		);
	}
	// @bbwt-com-end pro-gates

	// FIELD: Group Messages (conditional on messages active).
	// Note: Despite the option name "bp-disable-group-messages", the legacy UI treats
	// value 1 as "Allow group messages" (checked). No inversion is needed.
	if ( bboss_is_active( 'messages' ) ) {
		bboss_register_feature_field(
			'groups',
			'group_settings',
			'group_settings',
			array(
				'name'              => 'bp-disable-group-messages',
				'label'             => __( 'Group Messages', 'buddyboss' ),
				'type'              => 'toggle',
				'description'       => __( 'Allow for sending group messages to group members', 'buddyboss' ),
				'default'           => bboss_disable_group_messages(),
				'sanitize_callback' => 'absint',
				'order'             => 30,
			)
		);
	}

	/**
	 * Fires after Group Settings section fields are registered.
	 * Allows third-party extensions to add more fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_groups_settings_after_settings_fields' );

	// -------------------------------------------------------------------------
	// SECTION: Subgroups
	// -------------------------------------------------------------------------
	bboss_register_feature_section(
		'groups',
		'group_settings',
		'subgroups',
		array(
			'title'       => __( 'Subgroups', 'buddyboss' ),
			'description' => '',
			'order'       => 20,
			'help_url'    => '636126',
		)
	);

	// FIELD: Hierarchies.
	bboss_register_feature_field(
		'groups',
		'group_settings',
		'subgroups',
		array(
			'name'              => 'bp-enable-group-hierarchies',
			'label'             => __( 'Hierarchies', 'buddyboss' ),
			'type'              => 'toggle',
			'description'       => __( 'Allow groups to have subgroups', 'buddyboss' ),
			'default'           => bboss_enable_group_hierarchies(),
			'sanitize_callback' => 'absint',
			'order'             => 10,
		)
	);

	// FIELD: Hide Subgroups (depends on hierarchies).
	bboss_register_feature_field(
		'groups',
		'group_settings',
		'subgroups',
		array(
			'name'              => 'bp-enable-group-hide-subgroups',
			'label'             => __( 'Hide Subgroups', 'buddyboss' ),
			'type'              => 'toggle',
			'description'       => __( 'Hide subgroups from Groups Directory & Group Type Shortcode', 'buddyboss' ),
			'default'           => bboss_enable_group_hide_subgroups(),
			'sanitize_callback' => 'absint',
			'conditional'       => array(
				'field' => 'bp-enable-group-hierarchies',
				'value' => true,
			),
			'order'             => 20,
		)
	);

	// FIELD: Restrict Invitations (depends on hierarchies).
	bboss_register_feature_field(
		'groups',
		'group_settings',
		'subgroups',
		array(
			'name'              => 'bp-enable-group-restrict-invites',
			'label'             => __( 'Restrict Invitations', 'buddyboss' ),
			'type'              => 'toggle',
			'description'       => __( 'Restrict subgroup invites to members of the parent group', 'buddyboss' ),
			'help_text'         => __( 'Members must first be a member of the parent group prior to being invited to a subgroup', 'buddyboss' ),
			'default'           => bboss_enable_group_restrict_invites(),
			'sanitize_callback' => 'absint',
			'confirm_message'   => __( 'By enabling this option members that are already part of sub-groups and not the parent groups will automatically be removed from all sub-groups.', 'buddyboss' ),
			'conditional'       => array(
				'field' => 'bp-enable-group-hierarchies',
				'value' => true,
			),
			'order'             => 30,
		)
	);

	/**
	 * Fires after Subgroups section fields are registered.
	 * Allows third-party extensions to add more fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_groups_settings_after_subgroups_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_register_settings_panel_fields' ) && ! function_exists( 'bb_groups_register_settings_panel_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_register_settings_panel_fields()}.
	 *
	 * @deprecated Use bboss_groups_register_settings_panel_fields() instead.
	 */
	function bb_groups_register_settings_panel_fields() {
		return bboss_groups_register_settings_panel_fields();
	}
}
// @bbwt-com-end compat-layer

