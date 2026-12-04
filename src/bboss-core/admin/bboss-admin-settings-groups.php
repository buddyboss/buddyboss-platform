<?php
/**
 * BuddyBoss Admin Settings - Groups Feature Registration.
 *
 * Registers the Groups feature in the Feature Registry and loads
 * all Groups settings (side panels, sections, fields).
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Groups feature and settings in Feature Registry.
 *
 * Registers the feature, side panels, and delegates field registration
 * to panel-specific functions.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_groups_feature() {

	// =========================================================================
	// REGISTER FEATURE
	// =========================================================================

	bboss_register_feature(
		'groups',
		array(
			'label'              => __( 'Social Groups', 'buddyboss' ),
			'description'        => __( 'Allow members to create and join groups with shared activity feeds, messaging, forums, and media.', 'buddyboss' ),
			'icon'               => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-users-three',
			),
			'license_tier'       => 'free',
			'category'           => 'community',
			'standalone'         => true,
			'is_active_callback' => function () {
				return bboss_is_active( 'groups' );
			},
			'settings_route'     => '/settings/groups',
			'order'              => 90,
		)
	);

	// When groups is disabled, only the feature card is needed (so admin can re-enable).
	// Side panels, sections, and fields depend on groups functions that aren't loaded.
	if ( ! bboss_is_active( 'groups' ) ) {
		return;
	}

	// Load sanitize callbacks and panel field registrations only when groups is active.
	require_once __DIR__ . '/settings/groups/callbacks.php';
	require_once __DIR__ . '/settings/groups/meta-fields.php';
	require_once __DIR__ . '/settings/groups/legacy-meta-bridge.php';
	require_once __DIR__ . '/settings/groups/settings-group-settings.php';
	require_once __DIR__ . '/settings/groups/settings-group-images.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/groups/settings-group-headers.php';
	// @bbwt-com-end pro-gates
	require_once __DIR__ . '/settings/groups/settings-group-directory.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/groups/settings-access-control.php';
	// @bbwt-com-end pro-gates
	require_once __DIR__ . '/settings/groups/settings-group-navigation.php';
	require_once __DIR__ . '/settings/groups/settings-group-types.php';

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Group Settings (default).
	bboss_register_side_panel(
		'groups',
		'group_settings',
		array(
			'title'      => __( 'Group Settings', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-gear-six',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 62811,
					),
					'admin.php'
				)
			),
			'order'      => 10,
			'is_default' => true,
		)
	);

	// Side Panel 2: Group Images.
	bboss_register_side_panel(
		'groups',
		'group_images',
		array(
			'title'      => __( 'Group Images', 'buddyboss' ),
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
	// Side Panel 3: Group Headers.
	bboss_register_side_panel(
		'groups',
		'group_headers',
		array(
			'title'      => __( 'Group Headers', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-arrows-out-simple',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 125305,
					),
					'admin.php'
				)
			),
			'order'      => 30,
			'is_default' => false,
		)
	);
	// @bbwt-com-end pro-gates

	// Side Panel 4: Group Directory.
	bboss_register_side_panel(
		'groups',
		'group_directory',
		array(
			'title'      => __( 'Group Directory', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-grid-nine',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 125311,
					),
					'admin.php'
				)
			),
			'order'      => 40,
			'is_default' => false,
		)
	);

	// @bbwt-com-start pro-gates
	// Side Panel 5: Access Controls.
	bboss_register_side_panel(
		'groups',
		'access_controls',
		array(
			'title' => __( 'Access Controls', 'buddyboss' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-lock-simple',
			),
			'order' => 50,
		)
	);
	// @bbwt-com-end pro-gates

	// Side Panel: All Groups (custom panel screen).
	bboss_register_side_panel(
		'groups',
		'all_groups',
		array(
			'title'      => __( 'All Groups', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-list-bullets',
			),
			'order'      => 100,
			'is_default' => false,
			'divider'    => true,
		)
	);

	// Side Panel: Group Types (custom panel screen).
	bboss_register_side_panel(
		'groups',
		'group_types',
		array(
			'title'    => __( 'Group Types', 'buddyboss' ),
			'icon'     => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-tag',
			),
			'help_url' => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 636143,
					),
					'admin.php'
				)
			),
			'order'    => 110,
		)
	);

	// Side Panel: Group Navigation.
	bboss_register_side_panel(
		'groups',
		'group_navigation',
		array(
			'title' => __( 'Group Navigation', 'buddyboss' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-tabs',
			),
			'order' => 120,
		)
	);

	// =========================================================================
	// PANEL FIELDS
	// =========================================================================

	// Panel 1: Group Settings.
	bboss_groups_register_settings_panel_fields();

	// Panel 2: Group Images.
	bboss_groups_register_images_panel_fields();

	// @bbwt-com-start pro-gates
	// Panel 3: Group Headers.
	bboss_groups_register_headers_panel_fields();
	// @bbwt-com-end pro-gates

	// Panel 4: Group Directory.
	bboss_groups_register_directory_panel_fields();

	// @bbwt-com-start pro-gates
	// Panel 5: Access Controls.
	bboss_groups_register_access_control_fields();
	// @bbwt-com-end pro-gates

	// Panel 6: Group Navigation.
	bboss_groups_register_navigation_panel_fields();

	// Panel 7: Group Types (custom panel screen).
	bboss_groups_register_group_types_panel_fields();

	/**
	 * Fires after all Groups settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_groups_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_register_groups_feature' ) && ! function_exists( 'bb_admin_settings_register_groups_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_register_groups_feature()}.
	 *
	 * @deprecated Use bboss_admin_settings_register_groups_feature() instead.
	 */
	function bb_admin_settings_register_groups_feature() {
		return bboss_admin_settings_register_groups_feature();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_register_features', 'bb_admin_settings_register_groups_feature', 20 );
