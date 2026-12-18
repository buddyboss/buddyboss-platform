<?php
/**
 * BuddyBoss Admin Settings Initialization.
 *
 * Initializes Feature Registry, Icon Registry, REST API controllers,
 * and Settings History for the new admin architecture.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Initialize BuddyBoss Admin Settings.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_init() {

	if ( ! class_exists( 'BBoss_Feature_Autoloader' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-feature-autoloader.php';
	}

	if ( ! class_exists( 'BBoss_Feature_Registry' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-feature-registry.php';
	}

	if ( ! class_exists( 'BBoss_Feature_Loader' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-feature-loader.php';
	}

	BBoss_Feature_Autoloader::bb_register();

	if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-features.php' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-features.php';
	}

	BBoss_Feature_Autoloader::bb_discover_features();

	bboss_feature_registry();
	bboss_feature_loader();

	// Support Access (BB_Support_Access singleton). Loaded unconditionally
	// (outside the admin-only block below) because its token-login handler runs
	// on regular front-end `init` requests — when the support team clicks the
	// login URL they are not yet authenticated and not in wp-admin. The class
	// self-boots via BB_Support_Access::instance() at the bottom of its file,
	// registering the front-end `init` login, the expiry cron, and the admin
	// AJAX handlers.
	// @bbwt-com-start support-access
	// Support Access ships only in the buddyboss.com build.
	if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-support-access.php' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-support-access.php';
	}
	// @bbwt-com-end support-access

	// Admin/AJAX-only: AJAX handlers, meta field registry, settings page, feature settings
	// (panels, sections, fields), and icon registry. Skip on frontend for performance —
	// frontend only needs the Feature Registry + Loader for conditional component loading.
	if ( is_admin() || wp_doing_ajax() ) {
		// Admin Meta Field Registry (component-based).
		if ( ! class_exists( 'BBoss_Admin_Meta_Field_Registry' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-meta-field-registry.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-settings-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-settings-ajax.php';
		}

		if ( bboss_is_active( 'activity' ) && file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-activity-admin-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-activity-admin-ajax.php';
		}

		if ( bboss_is_active( 'groups' ) && file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-groups-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-groups-ajax.php';
		}

		// Email Templates AJAX handlers (emails feature is required — always active).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-email-templates-admin-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-email-templates-admin-ajax.php';
		}

		// Email Invites AJAX handlers (only when invites component is active).
		if ( bboss_is_active( 'invites' ) && file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-invites-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-invites-ajax.php';
		}

		// Forums AJAX handlers (only when forums component is active).
		if ( bboss_is_active( 'forums' ) ) {
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-forums-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-forums-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-topics-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-topics-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-topic-tags-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-topic-tags-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-replies-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-replies-ajax.php';
			}
		}

		// @bbwt-com-start integrations-marketplace
		// Integrations marketplace — plugin activate/deactivate AJAX handlers
		// (buddyboss.com build only).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-integrations-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-integrations-ajax.php';
		}
		// @bbwt-com-end integrations-marketplace

		// Profile AJAX handlers (only when xprofile component is active).
		if ( bboss_is_active( 'xprofile' ) ) {
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-member-types-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-member-types-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-profile-fields-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-profile-fields-ajax.php';
			}

			// Also ensure profile search module is loaded — it may not be when the
			// toggle is OFF because bp_core_load_profile_search() returns early.
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-profile-search-ajax.php' ) ) {
				$bps_start = bboss()->plugin_dir . 'bboss-core/profile-search/bps-start.php';
				if ( ! function_exists( 'bboss_profile_search_main_form' ) && file_exists( $bps_start ) ) {
					if ( ! defined( 'BBOSS_BPS_VERSION' ) ) {
						define( 'BBOSS_BPS_VERSION', BBOSS_PLATFORM_VERSION );
					}
					require_once $bps_start;
				}
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-profile-search-ajax.php';
			}
		}

		if ( bboss_is_active( 'moderation' ) ) {
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-moderation-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-moderation-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-flagged-members-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-flagged-members-ajax.php';
			}
			if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-reported-content-ajax.php' ) ) {
				require_once bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-admin-reported-content-ajax.php';
			}
		}

		// Translations for the admin React apps (wp_set_script_translations, served from the loaded catalog).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-script-translations.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-script-translations.php';
		}

		// Admin settings page (menu registration, render function).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-page.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-page.php';
		}

		// @bbwt-com-start integrations-marketplace
		// Integrations marketplace page (render function for the bb-integrations
		// submenu; buddyboss.com build only).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-integrations-page.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-integrations-page.php';
		}
		// @bbwt-com-end integrations-marketplace

		// Shared admin-common layer asset registration.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-common-assets.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-common-assets.php';
		}

		// Admin-only cover image upload + user crop AJAX handlers
		// (`bb_admin_cover_image_upload_temp` + `bb_admin_cover_image_set`).
		// Two-step pipeline that mirrors the avatar crop flow so the React
		// `<CoverCropModal>` can let admins recompose the default profile /
		// group cover before the server fits it to feature dimensions. The
		// existing single-step `bp_cover_image_upload` action is left
		// untouched — frontend cover uploads keep their current behaviour.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-cover-crop-ajax.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-cover-crop-ajax.php';
		}

		// Feature settings registration (panels, sections, fields).
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-activity.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-activity.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-groups.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-groups.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-forums.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-forums.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-media.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-media.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-messages.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-messages.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-invites.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-invites.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-emails.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-emails.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-search.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-search.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-members.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-members.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-account.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-account.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-notifications.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-notifications.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-moderation.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-moderation.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-registration.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-registration.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-advanced.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-advanced.php';
		}

		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-tools.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-settings-tools.php';
		}

		// Icon registry.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/classes/class-bboss-icon-registry.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-icon-registry.php';
		}

		bboss_icon_registry();
		// @bbwt-com-start remote-upsell-features

		// Placeholder features provider for unregistered add-ons/integrations.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-placeholder-features.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-placeholder-features.php';
		}

		// @bbwt-com-end remote-upsell-features
		// @bbwt-com-start mothership-hub
		// "Register your email and get Memberships & Courses" banner for
		// free, unlicensed installs on the Settings page.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-register-banner.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-register-banner.php';
		}
		// @bbwt-com-end mothership-hub

		// @bbwt-com-start pro-gates
		// Add-on upsell field helpers: which fields belong to the features that
		// moved into BuddyBoss Addons, and whether their provider is loaded.
		// Gates those fields on display and save, with or without the catalog below.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-addon-upsell-fields.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-addon-upsell-fields.php';
		}
		// @bbwt-com-end pro-gates

		// @bbwt-com-start remote-upsell-features
		// Field & section upgrade modal catalog (Settings 2.0 marketing copy
		// for `pro_only` fields and `pro_notice` sections). Hosted on S3 like
		// the placeholder features catalog and shares its cache-flush plumbing
		// via the `bb_feature_caches_flushed` action.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-field-upgrades.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-field-upgrades.php';
		}

		// @bbwt-com-end remote-upsell-features
		// @bbwt-com-start addons-media
		// Platform 3.0 addon-compatibility admin notice. Loads
		// unconditionally so the warning fires regardless of which
		// admin screen the user is on — version mismatches break
		// Settings 2.0 specifically but the symptom can manifest on
		// any admin page through extension hooks.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-version-compatibility-notices.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-version-compatibility-notices.php';
		}

		// BuddyBoss Add-ons install / update notice. The database updater only raises a
		// flag; Add-ons is installed, updated or activated when an admin clicks the button.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-addons-bundle-notice.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-addons-bundle-notice.php';
		}

		// Moved media features notice. Videos, Documents and Animated GIFs moved
		// to the BuddyBoss Add-ons plugin; sites that still hold that content
		// are told how to bring it back.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-moved-media-features-notice.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-moved-media-features-notice.php';
		}
		// @bbwt-com-end addons-media

		// @bbwt-com-start in-product-notifications
		// LearnDash addon promotion IPN. Registers an in-product notification
		// on the buddyboss-addons page for licensed sites that still use the
		// pre-3.0 bundled LearnDash integration and haven't installed the
		// standalone `buddyboss-learndash` addon yet. Self-dismisses when
		// the addon is detected on a subsequent admin page load.
		if ( file_exists( bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-learndash-addon-ipn.php' ) ) {
			require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-learndash-addon-ipn.php';
		}
		// @bbwt-com-end in-product-notifications
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_init' ) && ! function_exists( 'bb_admin_settings_init' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_init()}.
	 *
	 * @deprecated Use bboss_admin_settings_init() instead.
	 */
	function bb_admin_settings_init() {
		return bboss_admin_settings_init();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_loaded', 'bb_admin_settings_init', 4 );

/**
 * Register the Help Content REST proxy on `rest_api_init`.
 *
 * Hook registration is unconditional because REST requests do NOT set
 * `is_admin()` — they run on `/wp-json/`, not `/wp-admin/` — so the
 * admin-only init block above runs in a different request context. The
 * controller class is required lazily inside the callback so the file is
 * only loaded when the REST router actually fires; the route's own
 * `permission_callback` then enforces `manage_options` so non-admin
 * callers get 401 / 403.
 *
 * Lives outside `bboss_admin_settings_init()` because that function is
 * gated on `is_admin() || wp_doing_ajax()` — both false during a REST
 * request. The route would never register otherwise, even though the
 * file exists and the class is correct.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_register_help_content_rest_route() {
	$controller_file = bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-rest-help-content-endpoint.php';
	if ( ! file_exists( $controller_file ) ) {
		return;
	}
	require_once $controller_file;
	if ( ! class_exists( 'BBoss_REST_Help_Content_Endpoint' ) ) {
		return;
	}
	( new BBoss_REST_Help_Content_Endpoint() )->register_routes();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_help_content_rest_route' ) && ! function_exists( 'bb_register_help_content_rest_route' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_help_content_rest_route()}.
	 *
	 * @deprecated Use bboss_register_help_content_rest_route() instead.
	 */
	function bb_register_help_content_rest_route() {
		return bboss_register_help_content_rest_route();
	}
}
// @bbwt-com-end compat-layer

add_action( 'rest_api_init', 'bb_register_help_content_rest_route' );

// @bbwt-com-start integrations-marketplace
/**
 * Register the Integrations marketplace REST proxy route (buddyboss.com build only).
 *
 * Same-origin server-side proxy for the buddyboss.com Integrations directory
 * (`wp/v2/integrations` + taxonomies). Mirrors the help-content proxy with its
 * own cache namespace and filters. The React Integrations screen POSTs path-only
 * fragments to `buddyboss/v1/integrations/proxy`.
 *
 * @since BuddyBoss 3.1.0
 *
 * @return void
 */
function bboss_register_integrations_rest_route() {
	$controller_file = bboss()->plugin_dir . 'bboss-core/admin/classes/class-bboss-rest-integrations-endpoint.php';
	if ( ! file_exists( $controller_file ) ) {
		return;
	}
	require_once $controller_file;
	if ( ! class_exists( 'BBoss_REST_Integrations_Endpoint' ) ) {
		return;
	}
	( new BBoss_REST_Integrations_Endpoint() )->register_routes();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_integrations_rest_route' ) && ! function_exists( 'bb_register_integrations_rest_route' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_integrations_rest_route()}.
	 *
	 * @deprecated Use bboss_register_integrations_rest_route() instead.
	 */
	function bb_register_integrations_rest_route() {
		return bboss_register_integrations_rest_route();
	}
}
// @bbwt-com-end compat-layer

add_action( 'rest_api_init', 'bb_register_integrations_rest_route' );
// @bbwt-com-end integrations-marketplace

/**
 * Initialize the Integration Bridge early.
 *
 * Must run at priority 2 (before bp_setup_integrations at priority 3)
 * so the bb_integration_is_activated filter is registered before
 * BBoss_Integration::is_activated() is called during integration setup.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_integration_bridge_early_init() {
	if ( ! class_exists( 'BBoss_Integration_Bridge' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/classes/class-bboss-integration-bridge.php';
	}

	// Initialize the bridge singleton (registers hooks).
	bboss_integration_bridge();

	/**
	 * Fires after the Integration Bridge is initialized.
	 *
	 * Plugins can use this to register managed integrations via
	 * bboss_integration_bridge()->register_managed_integration().
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_integration_bridge_init' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_integration_bridge_early_init' ) && ! function_exists( 'bb_integration_bridge_early_init' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_integration_bridge_early_init()}.
	 *
	 * @deprecated Use bboss_integration_bridge_early_init() instead.
	 */
	function bb_integration_bridge_early_init() {
		return bboss_integration_bridge_early_init();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_loaded', 'bb_integration_bridge_early_init', 2 );

/**
 * Flush every Settings 2.0 cache layer in response to a plugin-lifecycle event.
 *
 * When a plugin is activated, deactivated, or upgraded, any of these caches
 * may silently hold stale data:
 *
 *  1. **Feature discovery paths** — `bb_feature_config_paths_*` transient.
 *     A newly-active plugin may ship `bboss-features/*` configs that the cache
 *     has not seen; a deactivated plugin's configs must be dropped.
 *  2. **Feature registry** — in-memory sorted caches, per-feature transients
 *     (`bb_feature_{id}`), and the static option-cache dirty flag consulted
 *     by `bb_is_feature_active()`.
 *  3. **Settings search index** — `bb_settings_search_index` transient.
 *     Built from the registered feature/panel/section/field graph; a plugin
 *     that registers or removes features invalidates the index.
 *  4. **Placeholder features catalog** — `bb_placeholder_features_data_v_*`
 *     transient plus the `bb_placeholder_features_data_stale` option. A
 *     plugin install/activate/deactivate changes the `plugin_status` of
 *     catalog entries, so cached upgrade cards become wrong.
 *
 * The registry getters rebuild lazily, so clearing here simply forces the
 * next admin AJAX / page load to re-read fresh state. No request-time cost.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_flush_feature_caches_on_plugin_change() {
	// 1. Feature discovery paths (filesystem scan cache).
	if ( class_exists( 'BBoss_Feature_Autoloader' ) ) {
		BBoss_Feature_Autoloader::bb_clear_feature_discovery_cache();
	}

	// 2. Feature registry (sorted caches, per-feature transients, active-state flag).
	if ( function_exists( 'bboss_feature_registry' ) ) {
		bboss_feature_registry()->bb_clear_feature_caches();
	}

	// 3. Settings search index — cleared by bb_clear_feature_caches() above,
	// but deleted here too so this function is safe to call standalone
	// (e.g. from a CLI command that doesn't boot the registry).
	delete_transient( 'bb_settings_search_index' );

	// @bbwt-com-start pro-gates
	// 4. Placeholder features catalog — plugin_status fields depend on
	// is_plugin_active() results which just changed.
	if ( function_exists( 'bboss_placeholder_features_transient_key' ) ) {
		delete_transient( bboss_placeholder_features_transient_key() );
	}
	// Always delete the legacy unversioned key too, for clean upgrades.
	delete_transient( 'bb_placeholder_features_data' );
	// @bbwt-com-end pro-gates

	// Schedule a background refresh so the next admin AJAX call returns data.
	if ( function_exists( 'bboss_schedule_placeholder_features_refresh' ) ) {
		bboss_schedule_placeholder_features_refresh();
	}

	/**
	 * Fires after Settings 2.0 caches are flushed in response to a plugin
	 * lifecycle event. Extensions that maintain their own Settings 2.0 caches
	 * can hook here to invalidate.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_feature_caches_flushed' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_flush_feature_caches_on_plugin_change' ) && ! function_exists( 'bb_flush_feature_caches_on_plugin_change' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_flush_feature_caches_on_plugin_change()}.
	 *
	 * @deprecated Use bboss_flush_feature_caches_on_plugin_change() instead.
	 */
	function bb_flush_feature_caches_on_plugin_change() {
		return bboss_flush_feature_caches_on_plugin_change();
	}
}
// @bbwt-com-end compat-layer


// Plugin lifecycle: activate / deactivate / install / update / delete all
// reshape the set of features and placeholder states. Each hook runs a full
// flush — the cost is one `delete_transient` per cache layer plus a light
// in-memory reset, cheap relative to a plugin install.
add_action( 'activated_plugin', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'deactivated_plugin', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'upgrader_process_complete', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'deleted_plugin', 'bb_flush_feature_caches_on_plugin_change' );

/**
 * Purge the S3 JSON catalogs (field upgrades and placeholder features) after a
 * BuddyBoss plugin or theme update, so the next admin request fetches them again.
 *
 * @since BuddyBoss 3.7.0
 *
 * @param WP_Upgrader $upgrader Upgrader instance.
 * @param array       $options  Update details: `type`, and `plugins`/`plugin` or `themes`/`theme`.
 * @return void
 */
function bboss_purge_json_catalogs_on_upgrade( $upgrader, $options ) {
	$items = array();
	foreach ( array( 'plugins', 'plugin', 'themes', 'theme' ) as $key ) {
		if ( ! empty( $options[ $key ] ) ) {
			$items = array_merge( $items, (array) $options[ $key ] );
		}
	}

	// Only BuddyBoss products (slug starts with `buddyboss`).
	$is_buddyboss = false;
	foreach ( $items as $item ) {
		if ( 0 === strpos( (string) $item, 'buddyboss' ) ) {
			$is_buddyboss = true;
			break;
		}
	}

	if ( ! $is_buddyboss ) {
		return;
	}

	// @bbwt-com-start pro-gates
	if ( function_exists( 'bboss_flush_field_upgrades_cache_full' ) ) {
		bboss_flush_field_upgrades_cache_full();
	}

	if ( function_exists( 'bboss_placeholder_features_transient_key' ) ) {
		delete_transient( bboss_placeholder_features_transient_key() );
		delete_option( 'bb_placeholder_features_data_stale' );
	}
	// @bbwt-com-end pro-gates
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_purge_json_catalogs_on_upgrade' ) && ! function_exists( 'bb_purge_json_catalogs_on_upgrade' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_purge_json_catalogs_on_upgrade()}.
	 *
	 * @deprecated Use bboss_purge_json_catalogs_on_upgrade() instead.
	 */
	function bb_purge_json_catalogs_on_upgrade( $upgrader, $options ) {
		return bboss_purge_json_catalogs_on_upgrade( $upgrader, $options );
	}
}
// @bbwt-com-end compat-layer

add_action( 'upgrader_process_complete', 'bb_purge_json_catalogs_on_upgrade', 10, 2 );

// Network-admin (multisite) plugin lifecycle hooks.
add_action( 'network_admin_activated_plugin', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'network_admin_deactivated_plugin', 'bb_flush_feature_caches_on_plugin_change' );

// Also flush when a user flips the "active_plugins" option directly — covers
// WP-CLI `wp plugin activate/deactivate` which bypasses activated_plugin on
// some paths, and programmatic `update_option( 'active_plugins', ... )` calls.
add_action( 'update_option_active_plugins', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'add_option_active_plugins', 'bb_flush_feature_caches_on_plugin_change' );
add_action( 'update_site_option_active_sitewide_plugins', 'bb_flush_feature_caches_on_plugin_change' );

/**
 * Reverse-sync legacy Components page saves to bb-active-features.
 *
 * When an admin uses the legacy BuddyBoss > Components page, it updates
 * bp-active-components directly. This hook keeps bb-active-features in sync
 * so both options reflect the same activation state.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $old_value Previous option value.
 * @param mixed $new_value Updated option value.
 */
function bboss_reverse_sync_components_to_features( $old_value, $new_value ) {
	// Prevent infinite recursion: skip if we're inside a feature toggle from Settings 2.0.
	static $syncing = false;
	if ( $syncing ) {
		return;
	}

	// Only run if Feature Registry is loaded. The facade function lives in
	// bboss-core-functions.php (loaded early), so also require the CLASS —
	// it loads at `bp_loaded` priority 4. A component write earlier in the
	// boot (e.g. the availability scrub at `bp_loaded` priority 1) defers
	// the sync until the registry exists instead of fataling.
	if ( ! function_exists( 'bboss_feature_registry' ) ) {
		return;
	}
	if ( ! class_exists( 'BBoss_Feature_Registry' ) ) {
		if ( doing_action( 'bp_loaded' ) || ! did_action( 'bp_loaded' ) ) {
			add_action(
				'bp_loaded',
				function () use ( $old_value, $new_value ) {
					bboss_reverse_sync_components_to_features( $old_value, $new_value );
				},
				6
			);
		}
		return;
	}

	$syncing  = true;
	$registry = bboss_feature_registry();

	$active_features  = bboss_get_option( 'bb-active-features', array() );
	$features_changed = false;
	$new_components   = is_array( $new_value ) ? $new_value : array();

	// Check each registered feature and sync its state from bp-active-components.
	// bb_get_features() already returns full feature data keyed by ID, so use it directly.
	foreach ( $registry->bb_get_features( array( 'status' => 'all' ) ) as $feature_id => $feature ) {
		// Determine component IDs that correspond to this feature.
		$component_ids = array( $feature_id );
		if ( ! empty( $feature['components'] ) && is_array( $feature['components'] ) ) {
			$component_ids = $feature['components'];
		}

		// Skip features that have no matching key in bp-active-components.
		// This covers pure Settings 2.0 features (e.g. reactions) that don't
		// map to a legacy component — there is nothing to derive state from.
		$has_component_key = false;
		foreach ( $component_ids as $component_id ) {
			if ( array_key_exists( $component_id, $new_components ) || array_key_exists( $component_id, is_array( $old_value ) ? $old_value : array() ) ) {
				$has_component_key = true;
				break;
			}
		}
		if ( ! $has_component_key ) {
			continue;
		}

		// Feature is active if any of its components are active.
		$is_component_active = false;
		foreach ( $component_ids as $component_id ) {
			if ( ! empty( $new_components[ $component_id ] ) ) {
				$is_component_active = true;
				break;
			}
		}

		$was_active = ! empty( $active_features[ $feature_id ] );

		if ( $is_component_active && ! $was_active ) {
			$active_features[ $feature_id ] = 1;
			$features_changed               = true;
		} elseif ( ! $is_component_active && $was_active ) {
			$active_features[ $feature_id ] = 0;
			$features_changed               = true;
		}
	}

	if ( $features_changed ) {
		bboss_update_option( 'bb-active-features', $active_features );
		$registry->bb_clear_feature_caches();
	}

	$syncing = false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_reverse_sync_components_to_features' ) && ! function_exists( 'bb_reverse_sync_components_to_features' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_reverse_sync_components_to_features()}.
	 *
	 * @deprecated Use bboss_reverse_sync_components_to_features() instead.
	 */
	function bb_reverse_sync_components_to_features( $old_value, $new_value ) {
		return bboss_reverse_sync_components_to_features( $old_value, $new_value );
	}
}
// @bbwt-com-end compat-layer

add_action( 'update_option_bp-active-components', 'bb_reverse_sync_components_to_features', 10, 2 );

// Also hook into add_option for first-time creation of bp-active-components (fresh install).
// add_option_{$option} passes ( $option_name, $value ) not ( $old_value, $new_value ).
add_action(
	'add_option_bp-active-components',
	function ( $option_name, $value ) {
		bboss_reverse_sync_components_to_features( array(), $value );
	},
	10,
	2
);

// @bbwt-com-start paid-extras
/**
 * Fallback sanitize callback for access control fields when Pro is not active.
 *
 * Pro provides bb_sanitize_access_control_field() with full validation logic.
 * This fallback handles the case where Pro is not installed/active, ensuring
 * the value is safely sanitized as an array structure rather than being
 * passed through sanitize_text_field() which is inappropriate for arrays.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param mixed $value The raw input value (JSON string or array).
 *
 * @return array Sanitized array, or empty array if input is invalid.
 */
function bboss_sanitize_access_control_fallback( $value ) {

	// Handle JSON-encoded string from frontend.
	if ( is_string( $value ) ) {
		$value = bboss_sanitize_json_input( $value, 'bboss_sanitize_text_keep_type' );
	}

	if ( ! is_array( $value ) ) {
		return array();
	}

	// Whitelist only the keys expected by the Pro sanitizer so a malicious
	// client cannot persist arbitrary nested data into the option — even
	// though the option is inert without Pro, we avoid storing junk.
	$allowed_keys = array( 'type', 'sub_type', 'allowed_roles', 'options' );

	$sanitized = array();
	foreach ( $allowed_keys as $key ) {
		if ( ! array_key_exists( $key, $value ) ) {
			continue;
		}

		$entry = $value[ $key ];

		if ( is_array( $entry ) ) {
			$sanitized[ $key ] = map_deep( $entry, 'sanitize_text_field' );
		} elseif ( is_scalar( $entry ) ) {
			$sanitized[ $key ] = sanitize_text_field( (string) $entry );
		}
		// Non-array, non-scalar entries are dropped.
	}

	return $sanitized;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_access_control_fallback' ) && ! function_exists( 'bb_sanitize_access_control_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_access_control_fallback()}.
	 *
	 * @deprecated Use bboss_sanitize_access_control_fallback() instead.
	 */
	function bb_sanitize_access_control_fallback( $value ) {
		return bboss_sanitize_access_control_fallback( $value );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end paid-extras
