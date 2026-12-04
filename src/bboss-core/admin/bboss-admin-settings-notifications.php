<?php
/**
 * BuddyBoss Admin Settings - Notifications Feature Registration.
 *
 * Registers the Notifications feature in the Feature Registry and loads
 * all Notifications settings (side panels, sections, fields).
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Notifications feature and settings in Feature Registry.
 *
 * Registers the feature, side panels, and delegates field registration
 * to panel-specific functions.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return void
 */
function bboss_admin_settings_register_notifications_feature() {

	// =========================================================================
	// REGISTER FEATURE
	// =========================================================================

	bboss_register_feature(
		'notifications',
		array(
			'label'              => __( 'Notifications', 'buddyboss' ),
			'description'        => __( 'Notify members of relevant activity with a toolbar bubble or email, and let them customize their notification settings.', 'buddyboss' ),
			'icon'               => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-bell-simple',
			),
			'license_tier'       => 'free',
			'category'           => 'community',
			'standalone'         => true,
			'is_active_callback' => function () {
				return bboss_is_active( 'notifications' );
			},
			'settings_route'     => '/settings/notifications',
			'order'              => 130,
		)
	);

	// When notifications is disabled, only the feature card is needed (so admin can re-enable).
	// Side panels, sections, and fields depend on notification functions that aren't loaded.
	if ( ! bboss_is_active( 'notifications' ) ) {
		return;
	}

	// Load settings sub-files only when notifications is active to avoid parsing
	// callbacks and field registrations when the feature is off.
	require_once __DIR__ . '/settings/notifications/callbacks.php';
	require_once __DIR__ . '/settings/notifications/settings-on-screen.php';
	require_once __DIR__ . '/settings/notifications/settings-notification-types.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/notifications/settings-web-push.php';
	// @bbwt-com-end pro-gates

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Notification Types (default).
	bboss_register_side_panel(
		'notifications',
		'notification_types',
		array(
			'title'      => __( 'Notification Types', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-bell-simple',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 125369,
					),
					'admin.php'
				)
			),
			'order'      => 10,
			'is_default' => true,
		)
	);

	// Side Panel 2: On-screen Notifications.
	bboss_register_side_panel(
		'notifications',
		'on_screen_notifications',
		array(
			'title'    => __( 'On-screen Notifications', 'buddyboss' ),
			'icon'     => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-desktop',
			),
			'help_url' => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 124801,
					),
					'admin.php'
				)
			),
			'order'    => 20,
		)
	);

	// @bbwt-com-start pro-gates
	// Side Panel 3: Web Push Notifications.
	bboss_register_side_panel(
		'notifications',
		'onesignal',
		array(
			'title'    => __( 'Web Push Notifications', 'buddyboss' ),
			'icon'     => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-browser',
			),
			'help_url' => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 636150,
					),
					'admin.php'
				)
			),
			'order'    => 30,
		)
	);
	// @bbwt-com-end pro-gates

	// =========================================================================
	// PANEL FIELDS
	// =========================================================================

	// Panel 1: Notification Types.
	bboss_notifications_register_types_panel_fields();

	// Panel 2: On-screen Notifications.
	bboss_notifications_register_on_screen_panel_fields();

	// @bbwt-com-start pro-gates
	// Panel 3: Web Push Notifications.
	bboss_notifications_register_web_push_panel_fields();
	// @bbwt-com-end pro-gates

	/**
	 * Fires after all Notifications settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_notifications_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_register_notifications_feature' ) && ! function_exists( 'bb_admin_settings_register_notifications_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_register_notifications_feature()}.
	 *
	 * @deprecated Use bboss_admin_settings_register_notifications_feature() instead.
	 */
	function bb_admin_settings_register_notifications_feature() {
		return bboss_admin_settings_register_notifications_feature();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_register_features', 'bb_admin_settings_register_notifications_feature', 25 );
