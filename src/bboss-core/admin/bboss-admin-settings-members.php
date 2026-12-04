<?php
/**
 * BuddyBoss Admin Settings - Members Feature Registration.
 *
 * Registers the Members feature in the Feature Registry and loads
 * all Members settings (side panels, sections, fields).
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Members feature and settings in Feature Registry.
 *
 * Registers the feature, side panels, and delegates field registration
 * to panel-specific functions.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_members_feature() {

	// =========================================================================
	// REGISTER FEATURE
	// =========================================================================

	bboss_register_feature(
		'members',
		array(
			'label'              => __( 'Member Profiles', 'buddyboss' ),
			'description'        => __( 'Create customizable member profiles with extended fields, avatars, cover images, profile types, and member directories.', 'buddyboss' ),
			'icon'               => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-user-square',
			),
			'license_tier'       => 'free',
			'category'           => 'community',
			'standalone'         => true,
			'required'           => true,
			'components'         => array( 'members', 'xprofile', 'friends' ),
			'is_active_callback' => function () {
				return bboss_is_active( 'xprofile' );
			},
			'settings_route'     => '/settings/members',
			'order'              => 60,
		)
	);

	// When xprofile is disabled, only the feature card is needed (so admin can re-enable).
	// Side panels, sections, and fields depend on xprofile functions that aren't loaded.
	if ( ! bboss_is_active( 'xprofile' ) ) {
		return;
	}

	// Load settings sub-files only when xprofile is active to avoid parsing callbacks,
	// field registrations, and meta-field definitions when the feature is off.
	require_once __DIR__ . '/settings/members/callbacks.php';
	require_once __DIR__ . '/settings/members/settings-profile-name.php';
	require_once __DIR__ . '/settings/members/settings-profile-image.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/members/settings-profile-headers.php';
	// @bbwt-com-end pro-gates
	require_once __DIR__ . '/settings/members/settings-member-directory.php';
	require_once __DIR__ . '/settings/members/settings-member-connection.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/members/settings-access-control.php';
	// @bbwt-com-end pro-gates
	require_once __DIR__ . '/settings/members/settings-profile-types.php';
	require_once __DIR__ . '/settings/members/settings-profile-search.php';
	require_once __DIR__ . '/settings/members/settings-profile-navigation.php';

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Profile Name (default).
	bboss_register_side_panel(
		'members',
		'profile_name',
		array(
			'title'      => __( 'Profile Name', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-identification-card',
			),
			'help_url'   => '635986',
			'order'      => 10,
			'is_default' => true,
		)
	);

	// Side Panel 2: Profile Image.
	bboss_register_side_panel(
		'members',
		'profile_image',
		array(
			'title'      => __( 'Profile Image', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-image',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 125202,
					),
					'admin.php'
				)
			),
			'order'      => 20,
			'is_default' => false,
		)
	);

	// @bbwt-com-start pro-gates
	// Side Panel 3: Profile Headers.
	bboss_register_side_panel(
		'members',
		'profile_headers',
		array(
			'title'      => __( 'Profile Headers', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-arrows-out-simple',
			),
			'help_url'   => '635996',
			'order'      => 30,
			'is_default' => false,
		)
	);
	// @bbwt-com-end pro-gates

	// Side Panel 4: Member Directory.
	bboss_register_side_panel(
		'members',
		'member_directory',
		array(
			'title'      => __( 'Member Directory', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-grid-nine',
			),
			'help_url'   => '635998',
			'order'      => 40,
			'is_default' => false,
		)
	);

	// Side Panel 5: Member Connection.
	// Always registered — the panel contains a toggle to enable/disable the friends component.
	bboss_register_side_panel(
		'members',
		'member_connection',
		array(
			'title'      => __( 'Member Connection', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-user-plus',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 62835,
					),
					'admin.php'
				)
			),
			'order'      => 50,
			'is_default' => false,
		)
	);

	// Divider before custom screen panels.

	// Side Panel 6: Profile Fields (custom screen).
	bboss_register_side_panel(
		'members',
		'profile_fields',
		array(
			'title'      => __( 'Profile Fields', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-user-list',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 62796,
					),
					'admin.php'
				)
			),
			'divider'    => true,
			'order'      => 60,
			'is_default' => false,
		)
	);

	// Side Panel 7: Profile Types (custom screen).
	bboss_register_side_panel(
		'members',
		'profile_types',
		array(
			'title'    => __( 'Profile Types', 'buddyboss' ),
			'icon'     => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-tag',
			),
			'help_url' => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 636004,
					),
					'admin.php'
				)
			),
			'order'    => 70,
		)
	);

	// Side Panel 8: Profile Search.
	bboss_register_side_panel(
		'members',
		'profile_search',
		array(
			'title'      => __( 'Profile Search', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-magnifying-glass-plus',
			),
			'help_url'   => '636006',
			'order'      => 80,
			'is_default' => false,
		)
	);

	// Side Panel 9: Profile Navigation.
	bboss_register_side_panel(
		'members',
		'profile_navigation',
		array(
			'title'      => __( 'Profile Navigation', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-tabs',
			),
			'help_url'   => '636013',
			'order'      => 90,
			'is_default' => false,
		)
	);

	// =========================================================================
	// PANEL FIELDS
	// =========================================================================

	// Panel 1: Profile Name.
	bboss_members_register_profile_name_panel_fields();

	// Panel 2: Profile Image.
	bboss_members_register_profile_image_panel_fields();

	// @bbwt-com-start pro-gates
	// Panel 3: Profile Headers.
	bboss_members_register_profile_headers_panel_fields();
	// @bbwt-com-end pro-gates

	// Panel 4: Member Directory.
	bboss_members_register_member_directory_panel_fields();

	// Panel 5: Member Connection.
	// Always registered — toggle field inside controls friends component activation.
	bboss_members_register_member_connection_panel_fields();

	// @bbwt-com-start pro-gates
	// Access Controls (Connection Access) — follows same pattern as Groups/Activity.
	bboss_members_register_access_control_fields();
	// @bbwt-com-end pro-gates

	// Panel 6: Profile Types.
	bboss_members_register_profile_types_panel_fields();

	// Panel 7: Profile Search.
	bboss_members_register_profile_search_panel_fields();

	// Panel 8: Profile Navigation.
	bboss_members_register_profile_navigation_panel_fields();

	/**
	 * Fires after all Members settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_members_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_register_members_feature' ) && ! function_exists( 'bb_admin_settings_register_members_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_register_members_feature()}.
	 *
	 * @deprecated Use bboss_admin_settings_register_members_feature() instead.
	 */
	function bb_admin_settings_register_members_feature() {
		return bboss_admin_settings_register_members_feature();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_register_features', 'bb_admin_settings_register_members_feature', 15 );
