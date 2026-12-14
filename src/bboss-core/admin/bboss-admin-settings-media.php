<?php
/**
 * BuddyBoss Admin Settings - Media Feature Registration.
 *
 * Registers the Media feature in the Feature Registry and loads
 * all Media settings (side panels, sections, fields).
 *
 * The Media feature maps to the bp-media (photos) component only.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Media feature and settings in Feature Registry.
 *
 * Registers the feature, side panels, and delegates field registration
 * to panel-specific functions.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_media_feature() {

	// =========================================================================
	// REGISTER FEATURE
	// =========================================================================

	$description = __( 'Allow members to upload photos and emojis, and organize them into albums.', 'buddyboss-community-social-network-groups-forums' );

	bboss_register_feature(
		'media',
		array(
			'label'              => __( 'Media Uploading', 'buddyboss-community-social-network-groups-forums' ),
			'description'        => $description,
			'icon'               => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-image',
			),
			'license_tier'       => 'free',
			'category'           => 'community',
			'standalone'         => true,
			'is_active_callback' => function () {
				return bboss_is_active( 'media' );
			},
			'components'         => array( 'media' ),
			'settings_route'     => '/settings/media',
			'order'              => 110,
		)
	);

	// When media is disabled, only the feature card is needed (so admin can re-enable).
	// Side panels, sections, and fields depend on media functions that aren't loaded.
	if ( ! bboss_is_active( 'media' ) ) {
		return;
	}

	// Load settings sub-files only when media is active.
	require_once __DIR__ . '/settings/media/callbacks.php';
	require_once __DIR__ . '/settings/media/settings-photos.php';
	require_once __DIR__ . '/settings/media/settings-emoji.php';
	require_once __DIR__ . '/settings/media/settings-security.php';

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Photos (default).
	bboss_register_side_panel(
		'media',
		'photos',
		array(
			'title'      => __( 'Photos', 'buddyboss-community-social-network-groups-forums' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-image',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 62827,
					),
					'admin.php'
				)
			),
			'order'      => 10,
			'is_default' => true,
		)
	);


	// Side Panel 4: Emoji.
	bboss_register_side_panel(
		'media',
		'emoji',
		array(
			'title'    => __( 'Emoji', 'buddyboss-community-social-network-groups-forums' ),
			'icon'     => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-smiley',
			),
			'help_url' => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 62828,
					),
					'admin.php'
				)
			),
			'order'    => 40,
		)
	);


	// Side Panel 6: Security & Performance.
	bboss_register_side_panel(
		'media',
		'security_performance',
		array(
			'title' => __( 'Security & Performance', 'buddyboss-community-social-network-groups-forums' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-shield-check',
			),
			'order' => 60,
		)
	);


	// Side Panel 8: Offload Media link-out (optional).
	//
	// Only registered when the Offload Media plugin is active. We detect the
	// plugin via its `BB_OM_FEATURE_ID` constant, defined at plugin bootstrap
	// (`buddyboss-offload-media.php`) before any hooks fire — so by the time
	// this function runs on `bb_register_features`, the constant is present
	// iff the plugin is loaded. No need to consult the feature registry, and
	// no extra `add_action` required.
	//
	// Rendered by `SideNavigation.js`'s external-link variant (anchor + trailing
	// up-right arrow icon) because the target lives under a separate feature
	// (`offload-media`), not a panel inside Media. The link resolves to the
	// Settings 2.0 URL via `bb_get_feature_settings_url()`, so legacy
	// ?page=bp-integrations&tab=bb-om bookmarks are also handled by that
	// helper's fallback logic on older Platform builds.
	if ( defined( 'BB_OM_FEATURE_ID' ) ) {
		bboss_register_side_panel(
			'media',
			'offload_media_link',
			array(
				'title'        => __( 'Offload Media', 'buddyboss-community-social-network-groups-forums' ),
				'icon'         => array(
					'type'  => 'font',
					'class' => 'bb-icons-rl bb-icons-rl-cloud',
				),
				'order'        => 100, // After Access Controls (order 70); divider gives visual separation above.
				'divider'      => true,
				'external_url' => bboss_get_feature_settings_url( BB_OM_FEATURE_ID ),
			)
		);
	}

	// =========================================================================
	// PANEL FIELDS
	// =========================================================================

	// Panel 1: Photos.
	bboss_media_register_photos_panel_fields();


	// Panel 4: Emoji.
	bboss_media_register_emoji_panel_fields();

	// Panel 6: Security & Performance.
	bboss_media_register_security_panel_fields();


	/**
	 * Fires after all Media settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_media_after_register_settings_fields' );
}

add_action( 'bb_register_features', 'bboss_admin_settings_register_media_feature', 20 );
