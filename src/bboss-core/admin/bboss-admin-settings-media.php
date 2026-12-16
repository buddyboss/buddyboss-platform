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

	$description = __( 'Allow members to upload photos and emojis, and organize them into albums.', 'buddyboss' );
	// @bbwt-com-start addons-media
	// Videos, Documents and GIFs come from BuddyBoss Add-ons; describe them only when it provides them.
	$has_moved_media = bboss_is_component_directory_available( 'video' ) ||
		bboss_is_component_directory_available( 'document' ) ||
		( function_exists( 'bboss_giphy_provider_available' ) && bboss_giphy_provider_available() );

	if ( $has_moved_media ) {
		$description = __( 'Allow members to upload photos, videos, documents, emojis, and GIFs, and organize them into albums or folders.', 'buddyboss' );
	}
	// @bbwt-com-end addons-media

	bboss_register_feature(
		'media',
		array(
			'label'              => __( 'Media Uploading', 'buddyboss' ),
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
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/media/settings-access-controls.php';
	// @bbwt-com-end pro-gates

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Photos (default).
	bboss_register_side_panel(
		'media',
		'photos',
		array(
			'title'      => __( 'Photos', 'buddyboss' ),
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

	// @bbwt-com-start addons-media
	// Side Panel 2: Videos. BuddyBoss Add-ons registers the panel and its fields
	// with the component (bb_media_register_videos_panel_fields()); without it,
	// show the upsell in its place.
	if ( ! bboss_is_active( 'video' ) ) {
		bboss_media_register_addons_upsell_panel(
			'videos',
			__( 'Videos', 'buddyboss' ),
			'bb-icons-rl bb-icons-rl-video-camera',
			__( 'Let members upload and share videos on their profiles, in groups, messages and forums. Requires the BuddyBoss Add-ons plugin. Available on the Start plan and above.', 'buddyboss' ),
			20
		);
	}

	// Side Panel 3: Documents. BuddyBoss Add-ons registers the panel and its
	// fields with the component (bb_media_register_documents_panel_fields());
	// without it, show the upsell in its place.
	if ( ! bboss_is_active( 'document' ) ) {
		bboss_media_register_addons_upsell_panel(
			'documents',
			__( 'Documents', 'buddyboss' ),
			'bb-icons-rl bb-icons-rl-file-text',
			__( 'Let members upload, organize and share documents and folders on their profiles, in groups, messages and forums. Requires the BuddyBoss Add-ons plugin. Available on the Start plan and above.', 'buddyboss' ),
			30
		);
	}
	// @bbwt-com-end addons-media

	// Side Panel 4: Emoji.
	bboss_register_side_panel(
		'media',
		'emoji',
		array(
			'title'    => __( 'Emoji', 'buddyboss' ),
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

	// @bbwt-com-start addons-media
	// Side Panel 5: Animated GIFs. The GIPHY feature ships in the BuddyBoss Add-ons
	// plugin, which registers the real panel on `bb_after_register_features`. When no
	// GIF provider is loaded, show an upsell instead so the feature stays discoverable.
	if ( ! bboss_giphy_provider_available() ) {
		bboss_media_register_addons_upsell_panel(
			'animated_gifs',
			__( 'Animated GIFs', 'buddyboss' ),
			'bb-icons-rl bb-icons-rl-gif',
			__( 'Let members search and post animated GIFs from GIPHY in activity posts, comments, messages and forums. Requires the BuddyBoss Add-ons plugin. Available on the Start plan and above.', 'buddyboss' ),
			50
		);
	}
	// @bbwt-com-end addons-media

	// Side Panel 6: Security & Performance.
	bboss_register_side_panel(
		'media',
		'security_performance',
		array(
			'title' => __( 'Security & Performance', 'buddyboss' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-shield-check',
			),
			'order' => 60,
		)
	);

	// @bbwt-com-start pro-gates
	// Side Panel 7: Access Controls.
	bboss_register_side_panel(
		'media',
		'access_controls',
		array(
			'title' => __( 'Access Controls', 'buddyboss' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-lock',
			),
			'order' => 70,
		)
	);
	// @bbwt-com-end pro-gates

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
				'title'        => __( 'Offload Media', 'buddyboss' ),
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

	// @bbwt-com-start addons-media
	// Panel 2: Videos (registered by BuddyBoss Add-ons with the component).
	if ( bboss_is_active( 'video' ) && function_exists( 'bb_media_register_videos_panel_fields' ) ) {
		bb_media_register_videos_panel_fields();
	}

	// Panel 3: Documents (registered by BuddyBoss Add-ons with the component).
	if ( bboss_is_active( 'document' ) && function_exists( 'bb_media_register_documents_panel_fields' ) ) {
		bb_media_register_documents_panel_fields();
	}
	// @bbwt-com-end addons-media

	// Panel 4: Emoji.
	bboss_media_register_emoji_panel_fields();

	// Panel 6: Security & Performance.
	bboss_media_register_security_panel_fields();

	// @bbwt-com-start pro-gates
	// Panel 7: Access Controls.
	bboss_media_register_access_controls_panel_fields();
	// @bbwt-com-end pro-gates

	/**
	 * Fires after all Media settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_media_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_register_media_feature' ) && ! function_exists( 'bb_admin_settings_register_media_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_register_media_feature()}.
	 *
	 * @deprecated Use bboss_admin_settings_register_media_feature() instead.
	 */
	function bb_admin_settings_register_media_feature() {
		return bboss_admin_settings_register_media_feature();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_register_features', 'bb_admin_settings_register_media_feature', 20 );
// @bbwt-com-start addons-media

/**
 * Register a Media side panel that advertises a feature from the BuddyBoss Add-ons plugin.
 *
 * Videos, Documents and Animated GIFs ship in the BuddyBoss Add-ons plugin.
 * When the feature is not available on this site, the panel still appears so
 * admins can discover it, showing an "Upgrade" empty state instead of
 * settings. The real panel replaces it as soon as the feature is active.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $panel_id     Side panel ID ('videos', 'documents' or 'animated_gifs').
 * @param string $title        Panel title.
 * @param string $icon_class   Icon font class.
 * @param string $description  Empty state description.
 * @param int    $order        Panel order.
 * @param string $button_label Optional. Button label. Default 'Upgrade to Start'.
 *
 * @return void
 */
function bboss_media_register_addons_upsell_panel( $panel_id, $title, $icon_class, $description, $order, $button_label = '' ) {
	bboss_register_side_panel(
		'media',
		$panel_id,
		array(
			'title' => $title,
			'icon'  => array(
				'type'  => 'font',
				'class' => $icon_class,
			),
			'order' => $order,
		)
	);

	bboss_register_feature_section(
		'media',
		$panel_id,
		$panel_id,
		array(
			'title'      => $title,
			'order'      => 10,
			// Section header badge: the feature needs the Start plan (BuddyBoss Add-ons).
			// The popup content (label, title, description, image, URL) comes from the
			// field-upgrades catalog (S3 JSON) so it can change without a plugin release;
			// without a catalog entry the badge opens `link_url` instead.
			'pro_notice' => array(
				'show'       => true,
				'tier'       => 'start',
				'badge_text' => __( 'UPGRADE START', 'buddyboss' ),
				'badge_icon' => 'bb-icons-rl-crown-simple',
				'link_url'   => bboss_media_get_addons_upgrade_url( $panel_id ),
			),
		)
	);

	bboss_register_feature_field(
		'media',
		$panel_id,
		$panel_id,
		array(
			'name'                    => 'bb_media_' . $panel_id . '_addons_upsell',
			'label'                   => '',
			'type'                    => 'empty_state',
			'icon'                    => $icon_class,
			'empty_state_title'       => $title,
			'empty_state_description' => $description,
			'button_label'            => '' !== $button_label ? $button_label : __( 'Upgrade to Start', 'buddyboss' ),
			// Fallback only: with `upgrade_from_catalog` on, the AJAX formatter swaps in the
			// campaign-tagged URL from the field-upgrades catalog when it has an entry.
			'button_url'              => bboss_media_get_addons_upgrade_url( $panel_id ),
			// Popup content and button label come from the catalog entry for this panel.
			'upgrade_from_catalog'    => true,
			'button_target'           => '_blank',
			'sanitize_callback'       => '__return_empty_string',
			'order'                   => 10,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_register_addons_upsell_panel' ) && ! function_exists( 'bb_media_register_addons_upsell_panel' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_register_addons_upsell_panel()}.
	 *
	 * @deprecated Use bboss_media_register_addons_upsell_panel() instead.
	 */
	function bb_media_register_addons_upsell_panel( $panel_id, $title, $icon_class, $description, $order, $button_label = '' ) {
		return bboss_media_register_addons_upsell_panel( $panel_id, $title, $icon_class, $description, $order, $button_label );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the pricing URL for a Media settings upsell panel.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $panel_id Side panel ID ('videos', 'documents' or 'animated_gifs').
 *
 * @return string
 */
function bboss_media_get_addons_upgrade_url( $panel_id ) {
	// Share the notice's URL builder so the `bb_moved_media_features_upgrade_url` filter applies here too.
	if ( function_exists( 'bboss_moved_media_features_get_upgrade_url' ) ) {
		return bboss_moved_media_features_get_upgrade_url( 'settings-' . $panel_id );
	}

	$content = 'settings-' . sanitize_key( $panel_id );
	// Builds without pricing links (the wordpress.org edition) return an empty URL,
	// so the upsell card renders no button.
	$url = '';
	// @bbwt-com-start pro-field-upgrade-links
	$url = add_query_arg(
		array(
			'utm_source'   => 'product',
			'utm_medium'   => 'platform-plugin',
			'utm_campaign' => 'moved-media-features',
			'utm_content'  => $content,
		),
		'https://www.buddyboss.com/pricing/'
	);
	// @bbwt-com-end pro-field-upgrade-links

	/** This filter is documented in bboss-core/admin/bboss-admin-moved-media-features-notice.php */
	return (string) apply_filters( 'bb_moved_media_features_upgrade_url', $url, $content );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_addons_upgrade_url' ) && ! function_exists( 'bb_media_get_addons_upgrade_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_addons_upgrade_url()}.
	 *
	 * @deprecated Use bboss_media_get_addons_upgrade_url() instead.
	 */
	function bb_media_get_addons_upgrade_url( $panel_id ) {
		return bboss_media_get_addons_upgrade_url( $panel_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the BuddyBoss Add-ons module that provides a Media upsell panel's feature.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $panel_id Side panel ID ('videos', 'documents' or 'animated_gifs').
 *
 * @return string Module folder name, or an empty string for an unknown panel.
 */
function bboss_media_get_addons_module_for_panel( $panel_id ) {
	$modules = array(
		'videos'        => 'video',
		'documents'     => 'documents',
		'animated_gifs' => 'giphy',
	);

	return isset( $modules[ $panel_id ] ) ? $modules[ $panel_id ] : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_addons_module_for_panel' ) && ! function_exists( 'bb_media_get_addons_module_for_panel' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_addons_module_for_panel()}.
	 *
	 * @deprecated Use bboss_media_get_addons_module_for_panel() instead.
	 */
	function bb_media_get_addons_module_for_panel( $panel_id ) {
		return bboss_media_get_addons_module_for_panel( $panel_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the component behind a Media upsell panel.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $panel_id Side panel ID ('videos', 'documents' or 'animated_gifs').
 *
 * @return string Component ID, or an empty string when the panel has no component (Animated GIFs).
 */
function bboss_media_get_addons_component_for_panel( $panel_id ) {
	$components = array(
		'videos'    => 'video',
		'documents' => 'document',
	);

	return isset( $components[ $panel_id ] ) ? $components[ $panel_id ] : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_addons_component_for_panel' ) && ! function_exists( 'bb_media_get_addons_component_for_panel' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_addons_component_for_panel()}.
	 *
	 * @deprecated Use bboss_media_get_addons_component_for_panel() instead.
	 */
	function bb_media_get_addons_component_for_panel( $panel_id ) {
		return bboss_media_get_addons_component_for_panel( $panel_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Resolve what a Media upsell panel should offer.
 *
 * The plan decides first: a license whose plan does not carry BuddyBoss Add-ons
 * (no license, Free, Lite, or an unreachable catalog) keeps the upgrade prompt.
 * When the plan does carry it, the panel offers the step that makes the
 * feature available instead of asking a paying customer to upgrade:
 *
 * - 'install'     Add-ons is not on disk.
 * - 'activate'    Add-ons is on disk but inactive.
 * - 'update'      Add-ons is active but older than the version this Platform
 *                 requires, or the installed build does not ship the module.
 * - 'unavailable' Add-ons is active and current, yet the feature did not load
 *                 (for example the add-on's own license check locked it).
 * - 'upgrade'     Not entitled.
 *
 * Checked before the plan: 'disabled' means BuddyBoss Add-ons provides the
 * component (Videos or Documents) but an admin turned it off.
 *
 * REMOTE CALL on a cold add-ons cache (the entitlement lookup), so it is only
 * called from the settings AJAX formatters, never from feature registration.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param string $panel_id Side panel ID ('videos', 'documents' or 'animated_gifs').
 *
 * @return string One of 'upgrade', 'install', 'activate', 'update', 'unavailable' or 'disabled'.
 */
function bboss_media_get_addons_panel_state( $panel_id ) {
	static $states = array();

	if ( isset( $states[ $panel_id ] ) ) {
		return $states[ $panel_id ];
	}

	$state     = 'upgrade';
	$component = bboss_media_get_addons_component_for_panel( $panel_id );

	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	if ( '' !== $component && bboss_is_component_directory_available( $component ) && ! bboss_is_active( $component ) ) {
		// Add-ons provides the component, so only the admin's toggle keeps it off.
		$state = 'disabled';
	} elseif ( bboss_is_entitled_to_addons() ) {

		$plugin_file = 'buddyboss-addons/buddyboss-addons.php';
		$plugin_path = trailingslashit( WP_PLUGIN_DIR ) . $plugin_file;

		if ( ! file_exists( $plugin_path ) ) {
			$state = 'install';
		} elseif ( ! is_plugin_active( $plugin_file ) ) {
			$state = 'activate';
		} else {
			$installed = bboss_get_installed_addons_version();
			$module    = bboss_media_get_addons_module_for_panel( $panel_id );
			$has_code  = '' === $module || file_exists( dirname( $plugin_path ) . '/addons/' . $module . '/loader.php' );

			$state = ( ! $has_code || ( '' !== $installed && bboss_is_addons_below_required_version( $installed ) ) )
				? 'update'
				: 'unavailable';
		}
	}

	/**
	 * Filters the state of a Media upsell panel.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param string $state    One of 'upgrade', 'install', 'activate', 'update', 'unavailable' or 'disabled'.
	 * @param string $panel_id Side panel ID ('videos', 'documents' or 'animated_gifs').
	 */
	$states[ $panel_id ] = (string) apply_filters( 'bb_media_addons_panel_state', $state, $panel_id );

	return $states[ $panel_id ];
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_get_addons_panel_state' ) && ! function_exists( 'bb_media_get_addons_panel_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_get_addons_panel_state()}.
	 *
	 * @deprecated Use bboss_media_get_addons_panel_state() instead.
	 */
	function bb_media_get_addons_panel_state( $panel_id ) {
		return bboss_media_get_addons_panel_state( $panel_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether a newer BuddyBoss Add-ons build than the installed one is available to the license.
 *
 * Only a build at or above the update target version counts, the same rule
 * bboss_update_addons_bundle_to_required_version() applies. Reads the cached add-ons catalog. Fails closed: an unknown installed version or
 * release reads as "no update".
 *
 * @since BuddyBoss 3.7.0
 * @since BuddyBoss 3.8.3 Compares against bboss_get_addons_update_target_version().
 *
 * @return bool
 */
function bboss_media_addons_update_available() {
	$available = false;
	$installed = '';
	$latest    = '';

	// @bbwt-com-start licence-state-probes
	if ( ! class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager' ) ) {
		return false;
	}

	$installed = bboss_get_installed_addons_version();
	$product   = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::checkProductBySlug( 'buddyboss-addons' );
	$release   = \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::get_product_latest_version( $product );
	$latest    = ( null !== $release && ! empty( $release->number ) ) ? (string) $release->number : '';

	// A newer build that is still below the update target is refused by the updater, so it does not count.
	$available = '' !== $installed && '' !== $latest && version_compare( $latest, $installed, '>' ) && ! bboss_is_addons_below_update_target_version( $latest );
	// @bbwt-com-end licence-state-probes

	/**
	 * Filters whether a BuddyBoss Add-ons update is available for the Media upsell panels.
	 *
	 * @since BuddyBoss 3.7.0
	 *
	 * @param bool   $available Whether a newer build is available.
	 * @param string $installed Installed version, empty when unreadable.
	 * @param string $latest    Latest release version, empty when unresolved.
	 */
	return (bool) apply_filters( 'bb_media_addons_update_available', $available, $installed, $latest );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_addons_update_available' ) && ! function_exists( 'bb_media_addons_update_available' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_addons_update_available()}.
	 *
	 * @deprecated Use bboss_media_addons_update_available() instead.
	 */
	function bb_media_addons_update_available() {
		return bboss_media_addons_update_available();
	}
}
// @bbwt-com-end compat-layer


/**
 * Swap a Media upsell card for the step an entitled site needs.
 *
 * Hooked on the field formatter, which only runs while the Media settings are
 * loaded over AJAX, so the entitlement lookup never runs on ordinary admin
 * requests. The upgrade card registered by bboss_media_register_addons_upsell_panel()
 * stays as it is for sites whose plan does not include BuddyBoss Add-ons.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param array  $field_data Formatted field data bound for React.
 * @param array  $field      Registered field args.
 * @param string $feature_id Feature the field belongs to.
 *
 * @return array
 */
function bboss_media_format_addons_upsell_field( $field_data, $field, $feature_id ) {
	if ( 'media' !== $feature_id || empty( $field['name'] ) || ! preg_match( '/^bb_media_(videos|documents|animated_gifs)_addons_upsell$/', $field['name'], $matches ) ) {
		return $field_data;
	}

	$panel_id = $matches[1];
	$state    = bboss_media_get_addons_panel_state( $panel_id );

	if ( 'upgrade' === $state ) {
		return $field_data;
	}

	$title   = isset( $field['empty_state_title'] ) ? (string) $field['empty_state_title'] : '';
	$actions = function_exists( 'bboss_admin_settings_get_addon_ajax_actions' ) ? bboss_admin_settings_get_addon_ajax_actions() : array();
	$card    = array(
		'button_target'    => '_self',
		'addon_action'     => null,
		'addon_slug'       => null,
		'addon_nonce_key'  => null,
		'addon_busy_label' => null,
		// The plan already includes the feature, so the upgrade popup must not take over the button.
		'upgrade_modal'    => null,
	);

	switch ( $state ) {
		case 'install':
			$card['empty_state_description'] = sprintf(
				/* translators: %s: Feature name, e.g. "Videos". */
				__( 'Your plan includes %s. Install the BuddyBoss Add-ons plugin to use this feature.', 'buddyboss' ),
				$title
			);
			$card['button_label']     = __( 'Install & Activate', 'buddyboss' );
			$card['button_url']       = bboss_admin_addons_screen_url();
			$card['addon_action']     = isset( $actions['install'] ) ? $actions['install'] : null;
			$card['addon_slug']       = 'buddyboss-addons';
			$card['addon_busy_label'] = __( 'Installing…', 'buddyboss' );
			break;

		case 'activate':
			$card['empty_state_description'] = sprintf(
				/* translators: %s: Feature name, e.g. "Videos". */
				__( 'Your plan includes %s. Activate the BuddyBoss Add-ons plugin to use this feature.', 'buddyboss' ),
				$title
			);
			$card['button_label']     = __( 'Activate', 'buddyboss' );
			$card['button_url']       = self_admin_url( 'plugins.php' );
			$card['addon_action']     = isset( $actions['activate'] ) ? $actions['activate'] : null;
			$card['addon_slug']       = 'buddyboss-addons';
			$card['addon_busy_label'] = __( 'Activating…', 'buddyboss' );
			break;

		case 'update':
			// The update handler only moves an add-on that is below the required version,
			// so offer the one-click update only then.
			$installed   = bboss_get_installed_addons_version();
			$below_floor = '' !== $installed && bboss_is_addons_below_required_version( $installed );

			if ( $below_floor && bboss_media_addons_update_available() ) {
				$card['empty_state_description'] = sprintf(
					/* translators: %s: Feature name, e.g. "Videos". */
					__( 'Your plan includes %s, but the installed version of the BuddyBoss Add-ons plugin does not provide this feature. Update the plugin to use it.', 'buddyboss' ),
					$title
				);
				$card['button_label'] = __( 'Update Plugin', 'buddyboss' );
				$card['button_url']   = self_admin_url( 'update-core.php' );
				// @bbwt-com-start installers
				$card['addon_action']     = 'bb_media_update_addons';
				$card['addon_slug']       = 'buddyboss-addons';
				$card['addon_nonce_key']  = 'ajaxNonce';
				$card['addon_busy_label'] = __( 'Updating…', 'buddyboss' );
				// @bbwt-com-end installers
			} else {
				// Nothing newer is known yet; the update check may be stale, and the
				// WordPress updates screen can re-run it.
				$card['empty_state_description'] = sprintf(
					/* translators: %s: Feature name, e.g. "Videos". */
					__( 'Your plan includes %s, but the installed version of the BuddyBoss Add-ons plugin does not provide this feature. Check for a plugin update.', 'buddyboss' ),
					$title
				);
				$card['button_label'] = __( 'Go to Updates', 'buddyboss' );
				$card['button_url']   = self_admin_url( 'update-core.php' );
			}
			break;

		case 'disabled':
			$card['empty_state_description'] = __( 'This feature is turned off on your site. Turn it on to let members use it again.', 'buddyboss' );
			$card['button_label']            = sprintf(
				/* translators: %s: Feature name, e.g. "Videos". */
				__( 'Turn On %s', 'buddyboss' ),
				$title
			);
			$card['button_url']       = bboss_get_admin_url( 'admin.php?page=bb-settings&tab=media' );
			$card['addon_action']     = 'bb_media_enable_component';
			$card['addon_slug']       = bboss_media_get_addons_component_for_panel( $panel_id );
			$card['addon_nonce_key']  = 'ajaxNonce';
			$card['addon_busy_label'] = __( 'Turning on…', 'buddyboss' );
			break;

		case 'unavailable':
		default:
			$card['empty_state_description'] = sprintf(
				/* translators: %s: Feature name, e.g. "Videos". */
				__( 'Your plan includes %s, but the BuddyBoss Add-ons plugin has not enabled this feature. Check your license.', 'buddyboss' ),
				$title
			);
			$card['button_label'] = __( 'Manage License', 'buddyboss' );
			$card['button_url']   = bboss_admin_license_screen_url();
			break;
	}

	if ( ! empty( $card['button_url'] ) ) {
		$card['button_url'] = esc_url_raw( $card['button_url'] );
	}

	return array_merge( $field_data, $card );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_format_addons_upsell_field' ) && ! function_exists( 'bb_media_format_addons_upsell_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_format_addons_upsell_field()}.
	 *
	 * @deprecated Use bboss_media_format_addons_upsell_field() instead.
	 */
	function bb_media_format_addons_upsell_field( $field_data, $field, $feature_id ) {
		return bboss_media_format_addons_upsell_field( $field_data, $field, $feature_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bb_admin_settings_format_field_data', 'bb_media_format_addons_upsell_field', 10, 3 );

/**
 * Drop the "UPGRADE START" header badge from a Media upsell panel the plan already covers.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param array  $section_data  Formatted section data bound for React.
 * @param array  $section       Registered section args.
 * @param string $feature_id    Feature ID.
 * @param string $side_panel_id Side panel ID.
 * @param string $section_id    Section ID.
 *
 * @return array
 */
function bboss_media_format_addons_upsell_section( $section_data, $section, $feature_id, $side_panel_id, $section_id = '' ) {
	// Only the upsell section, which shares its ID with the panel, carries this badge.
	if (
		'media' !== $feature_id ||
		$section_id !== $side_panel_id ||
		empty( $section_data['pro_notice'] ) ||
		'' === bboss_media_get_addons_module_for_panel( $side_panel_id ) ||
		'upgrade' === bboss_media_get_addons_panel_state( $side_panel_id )
	) {
		return $section_data;
	}

	unset( $section_data['pro_notice'] );

	return $section_data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_format_addons_upsell_section' ) && ! function_exists( 'bb_media_format_addons_upsell_section' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_format_addons_upsell_section()}.
	 *
	 * @deprecated Use bboss_media_format_addons_upsell_section() instead.
	 */
	function bb_media_format_addons_upsell_section( $section_data, $section, $feature_id, $side_panel_id, $section_id = '' ) {
		return bboss_media_format_addons_upsell_section( $section_data, $section, $feature_id, $side_panel_id, $section_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bb_admin_settings_format_section_data', 'bb_media_format_addons_upsell_section', 10, 5 );

/**
 * AJAX: turn a Media child component (Videos or Documents) back on.
 *
 * Offered by the 'disabled' panel state: BuddyBoss Add-ons provides the
 * component, but it was turned off. Settings 2.0 has no separate toggle for
 * these components, so this is the way back.
 *
 * @since BuddyBoss 3.7.0
 *
 * @return void
 */
function bboss_media_ajax_enable_component() {
	check_ajax_referer( 'bb_admin_settings', '_ajax_nonce' );

	if ( ! bboss_current_user_can( 'bp_moderate' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to change this setting.', 'buddyboss' ) ), 403 );
	}

	$component = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

	if ( ! in_array( $component, array( 'video', 'document' ), true ) || ! bboss_is_active( 'media' ) || ! bboss_is_component_directory_available( $component ) ) {
		wp_send_json_error( array( 'message' => __( 'This feature cannot be turned on right now.', 'buddyboss' ) ) );
	}

	$active_components = (array) bboss_get_option( 'bp-active-components', array() );

	if ( empty( $active_components[ $component ] ) ) {
		$active_components[ $component ] = '1';
		bboss_update_option( 'bp-active-components', $active_components );

		// Create the directory page if it is missing, as the Media toggle does.
		if ( ! function_exists( 'post_exists' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
		bboss_core_add_page_mappings( array( $component => 1 ), 'keep', false );
		add_action( 'shutdown', 'flush_rewrite_rules' );
	}

	// Remember it as seen, so the bp_init media sync treats a later manual disable as the admin's choice.
	$auto_enabled = (array) bboss_get_option( 'bb_media_auto_enabled_components', array() );
	if ( ! in_array( $component, $auto_enabled, true ) ) {
		$auto_enabled[] = $component;
		bboss_update_option( 'bb_media_auto_enabled_components', $auto_enabled );
	}

	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ajax_enable_component' ) && ! function_exists( 'bb_media_ajax_enable_component' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ajax_enable_component()}.
	 *
	 * @deprecated Use bboss_media_ajax_enable_component() instead.
	 */
	function bb_media_ajax_enable_component() {
		return bboss_media_ajax_enable_component();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_media_enable_component' ), 'bb_media_ajax_enable_component' );
// @bbwt-com-start installers

/**
 * AJAX: update BuddyBoss Add-ons so the Media panels it provides become available.
 *
 * Mothership has install/activate actions but no update action, so this is
 * Platform-owned and verifies the `bb_admin_settings` nonce (`ajaxNonce`).
 *
 * @since BuddyBoss 3.7.0
 *
 * @return void
 */
function bboss_media_ajax_update_addons() {
	check_ajax_referer( 'bb_admin_settings', '_ajax_nonce' );

	if ( ! bboss_current_user_can( 'bp_moderate' ) || ! current_user_can( 'update_plugins' ) ) {
		wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to update plugins.', 'buddyboss' ) ), 403 );
	}

	// The Media card and the BuddyBoss Add-ons update notice both post here; the lock keeps
	// two clicks from running the upgrader at the same time.
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	if ( ! WP_Upgrader::create_lock( 'bb_addons_bundle_update', 15 * MINUTE_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => __( 'The BuddyBoss Add-ons plugin is already being updated. Please try again in a few minutes.', 'buddyboss' ) ) );
	}

	$result = bboss_update_addons_bundle_to_required_version();
	WP_Upgrader::release_lock( 'bb_addons_bundle_update' );

	$messages = array(
		'inactive'     => __( 'Activate the BuddyBoss Add-ons plugin first.', 'buddyboss' ),
		'up_to_date'   => __( 'The BuddyBoss Add-ons plugin is already up to date.', 'buddyboss' ),
		'vcs_checkout' => __( 'The BuddyBoss Add-ons plugin is a version-control checkout. Update it manually.', 'buddyboss' ),
		'not_entitled' => __( 'The BuddyBoss Add-ons plugin is not available under your current license.', 'buddyboss' ),
		'no_package'   => __( 'The required version of the BuddyBoss Add-ons plugin is not available yet.', 'buddyboss' ),
		'failed'       => __( 'Plugin update failed. Please try again.', 'buddyboss' ),
	);

	if ( 'updated' !== $result ) {
		wp_send_json_error( array( 'message' => isset( $messages[ $result ] ) ? $messages[ $result ] : $messages['failed'] ) );
	}

	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_media_ajax_update_addons' ) && ! function_exists( 'bb_media_ajax_update_addons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_media_ajax_update_addons()}.
	 *
	 * @deprecated Use bboss_media_ajax_update_addons() instead.
	 */
	function bb_media_ajax_update_addons() {
		return bboss_media_ajax_update_addons();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_media_update_addons' ), 'bb_media_ajax_update_addons' );
// @bbwt-com-end installers
// @bbwt-com-end addons-media
