<?php
/**
 * BuddyBoss Admin Settings Page.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// NOTE: The Settings submenu is registered by BP_Admin in class-bboss-admin.php
// at the legacy bp-settings menu position (now using the bb-settings slug).
// The standalone add_submenu_page() call that used to live here is removed
// so Settings appears once in the correct position with label "Settings".
// `bb_admin_settings_page()` below remains the render callback and is
// invoked from BP_Admin's submenu registration.

// @bbwt-com-start installers
/**
 * Get the GroundLevel add-on AJAX action names for the current plugin ID.
 *
 * GroundLevel 9.x registers `wp_ajax_{pluginId}_addon_install` / `_activate` /
 * `_deactivate` (the unscoped `mosh_addon_*` actions were removed), where the plugin ID
 * is the dynamic Mothership edition. The React settings screen posts to these when
 * installing/activating a placeholder feature's add-on.
 *
 * @since BuddyBoss 3.5.1
 *
 * @return array<string,string> Action names keyed by `install`, `activate`, `deactivate`.
 *                              Empty in builds without the add-on handlers; callers then
 *                              fall back to a plain link.
 */
function bboss_admin_settings_get_addon_ajax_actions() {
	$actions = array();

	$plugin_id = defined( 'BBOSS_PLATFORM_EDITION' ) ? BBOSS_PLATFORM_EDITION : 'buddyboss-platform';

	if ( class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector' ) ) {
		$plugin_id = ( new \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector() )->getDynamicPluginId();
	}

	$actions = array(
		'install'    => $plugin_id . '_addon_install',
		'activate'   => $plugin_id . '_addon_activate',
		'deactivate' => $plugin_id . '_addon_deactivate',
	);

	return $actions;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_get_addon_ajax_actions' ) && ! function_exists( 'bb_admin_settings_get_addon_ajax_actions' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_get_addon_ajax_actions()}.
	 *
	 * @deprecated Use bboss_admin_settings_get_addon_ajax_actions() instead.
	 */
	function bb_admin_settings_get_addon_ajax_actions() {
		return bboss_admin_settings_get_addon_ajax_actions();
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end installers


/**
 * Render the New Settings page.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_page() {
	// Get build directory.
	$build_dir = bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/settings/build';
	$build_url = bboss()->plugin_url . 'bboss-core/admin/bboss-settings/settings/build';

	// Load asset file.
	$asset_file = $build_dir . '/index.asset.php';
	if ( ! file_exists( $asset_file ) ) {
		?>
		<div class="wrap">
			<div class="notice notice-error">
				<p>
					<?php
					esc_html_e(
						'BuddyBoss Admin Settings assets not found. Please run: npm run build:admin:settings',
						'buddyboss'
					);
					?>
				</p>
			</div>
		</div>
		<?php
		return;
	}

	$asset = require $asset_file;

	// Enqueue WordPress components style explicitly (needed for ToggleControl, Button, etc.).
	wp_enqueue_style( 'wp-components' );

	// Enqueue BuddyBoss icons CSS.
	$min             = bboss_core_get_minified_asset_suffix();
	$bb_icon_version = function_exists( 'bboss_icon_font_map_data' ) ? bboss_icon_font_map_data( 'version' ) : bboss_get_version();
	wp_enqueue_style(
		'bb-icons',
		bboss()->plugin_url . "bboss-templates/bboss-nouveau/icons/css/bboss-icons{$min}.css",
		array(),
		$bb_icon_version
	);
	wp_enqueue_style(
		'bb-icons-rl-css',
		bboss()->plugin_url . "bboss-templates/bboss-nouveau/readylaunch/icons/css/bboss-icons-rl{$min}.css",
		array(),
		$bb_icon_version
	);

	// Conditionally enqueue WordPress editor (~250KB TinyMCE) and the WordPress
	// media library (~200-400ms TTI) only when a feature actually exposes the
	// matching field type. Mirrors a single registry scan over the union of
	// the four field types we care about, instead of two full traversals over
	// every feature × every field × every option (the previous shape did
	// `bb_get_all_fields()` per feature TWICE, which scales multiplicatively
	// with feature count and runs on every Settings 2.0 page render).
	//
	// Result is memoized request-scoped via the `static` cache below; we don't
	// promote to wp_cache because feature registration runs at request boot,
	// so the value is request-stable and a static is enough.
	$has_rich_text   = false;
	$has_media_field = false;

	if ( function_exists( 'bboss_feature_registry' ) ) {
		static $bb_settings_field_type_flags = null;

		if ( null === $bb_settings_field_type_flags ) {
			$bb_settings_field_type_flags = array(
				'richtext'    => false,
				'media_field' => false,
			);
			$media_types                  = array( 'media_picker', 'image_upload', 'image_radio' );
			$all_features                 = bboss_feature_registry()->bb_get_features();
			foreach ( $all_features as $fid => $f ) {
				$all_fields = bboss_feature_registry()->bb_get_all_fields( $fid );
				foreach ( $all_fields as $field ) {
					$type = $field['type'] ?? '';
					if ( 'richtext' === $type ) {
						$bb_settings_field_type_flags['richtext'] = true;
					} elseif ( in_array( $type, $media_types, true ) ) {
						$bb_settings_field_type_flags['media_field'] = true;
					}

					// Short-circuit once both flags are set.
					if ( $bb_settings_field_type_flags['richtext'] && $bb_settings_field_type_flags['media_field'] ) {
						break 2;
					}
				}
			}
		}

		$has_rich_text   = $bb_settings_field_type_flags['richtext'];
		$has_media_field = $bb_settings_field_type_flags['media_field'];
	}

	// Check Meta Field Registry (Activity/Groups edit modals use richtext fields).
	// Separate scan because meta fields are a different registry.
	if ( ! $has_rich_text && function_exists( 'bboss_admin_meta_field_registry' ) ) {
		$meta_components = array( 'activity', 'groups', 'forums', 'discussions', 'replies', 'emails' );
		foreach ( $meta_components as $component ) {
			$meta_fields = bboss_admin_meta_field_registry()->get_fields( $component );
			foreach ( $meta_fields as $field ) {
				if ( ! empty( $field['type'] ) && 'richtext' === $field['type'] ) {
					$has_rich_text = true;
					break 2;
				}
			}
		}
	}

	// The Forums admin (create/edit forum modals) renders a custom featured-image
	// Media Library picker that is NOT a registered field, so the registry scan
	// above does not flag it. Force the media library when the forums meta
	// component is registered so the picker has wp.media available without
	// relying on another feature (e.g. appearance) happening to enqueue it.
	//
	// Note (tech debt): this proxies on "forums has any registered meta fields",
	// not specifically on the feature-image picker. Today the picker always ships
	// in the forum modals, so the proxy is accurate; but if forums ever registers
	// non-image meta fields without an image picker, this becomes a harmless
	// false positive (wp.media enqueued unnecessarily). If that happens, switch
	// to a dedicated flag or check the field types here.
	if ( ! $has_media_field && function_exists( 'bboss_admin_meta_field_registry' ) ) {
		if ( ! empty( bboss_admin_meta_field_registry()->get_fields( 'forums' ) ) ) {
			$has_media_field = true;
		}
	}

	if ( $has_rich_text ) {
		wp_enqueue_editor();
	}

	if ( $has_media_field ) {
		wp_enqueue_media();
	}

	// Enqueue scripts and styles.
	bboss_admin_settings_enqueue_app_script( $build_url, $asset );

	// Resolve the LTR admin CSS path. Bake the .min suffix into the URL the
	// same way bboss-icons{$min}.css does two enqueues above — WordPress does
	// not derive the suffix at render time, it only uses the 'suffix' data
	// to compute the -rtl variant. Two layouts are supported because the
	// Settings 2.0 build nests under /styles/ while other targets (e.g.
	// rl-onboarding) emit flat.
	$css_candidates = array(
		"/styles/admin{$min}.css",
		"/admin{$min}.css",
	);

	foreach ( $css_candidates as $css_rel ) {
		$css_file = $build_dir . $css_rel;
		if ( file_exists( $css_file ) ) {
			$css_url = str_replace( bboss()->plugin_dir, bboss()->plugin_url, $css_file );
			wp_register_style(
				'bb-admin-settings',
				$css_url,
				array( 'wp-components' ), // Add wp-components as dependency.
				$asset['version']
			);

			// Match the platform convention (see bp_core_register_common_styles()):
			// 'replace' tells WordPress to swap "{$suffix}.css" → "-rtl{$suffix}.css"
			// on RTL sites, which matches the build output naming
			// (admin-rtl.css / admin-rtl.min.css).
			wp_style_add_data( 'bb-admin-settings', 'rtl', 'replace' );
			if ( $min ) {
				wp_style_add_data( 'bb-admin-settings', 'suffix', $min );
			}

			wp_enqueue_style( 'bb-admin-settings' );
			break;
		}
	}

	// Shared admin header CSS (the global header styles moved out of admin.css
	// into the shared common stylesheet so Settings and Integrations
	// share one source). Registered by bb_register_admin_common_assets().
	if ( wp_style_is( 'bb-admin-common-style', 'registered' ) ) {
		wp_enqueue_style( 'bb-admin-common-style' );
	}

	// @bbwt-com-start installers
	// Nonce for the add-on install / activate handlers. Empty in builds without those
	// handlers, and the settings screen then never posts to them.
	$addon_nonce = '';
	$addon_nonce = wp_create_nonce( 'mosh_addons' );
	// @bbwt-com-end installers

	// Localize script with admin data.
	$groups_per_page_option = bboss_core_do_network_admin() ? 'buddyboss_page_bp_groups_network_per_page' : 'buddyboss_page_bp_groups_per_page';
	$groups_per_page        = absint( get_user_option( $groups_per_page_option, get_current_user_id() ) );
	if ( 0 === $groups_per_page ) {
		$groups_per_page = 20;
	}
	// @bbwt-com-start in-product-notifications
	// Resolve the Mothership IPN root element ID. The prefix is derived from
	// the active plugin_id (free / plus / pro / per-site editions all produce
	// different IDs), so we ask the IPN View service for the actual ID it
	// will render. The React Header reads this via bbAdminData.ipnRootId to
	// locate and relocate the live IPN node.
	$ipn_root_id = '';
	// @bbwt-com-end in-product-notifications
	// @bbwt-com-start mothership-hub
	if (
		class_exists( '\BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader' ) &&
		class_exists( '\BuddyBossPlatform\GroundLevel\InProductNotifications\Services\View' )
	) {
		try {
			$container   = \BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader::instance()->get_container();
			$ipn_view    = $container->get( \BuddyBossPlatform\GroundLevel\InProductNotifications\Services\View::class );
			$ipn_root_id = $ipn_view->getRootElementId();
		} catch ( Throwable $e ) {
			// IPN service not loaded for some reason — leave $ipn_root_id empty,
			// JS will fall back to a structural [id$="_ipn_root"] selector.
			unset( $e );
		}
	}
	// @bbwt-com-end mothership-hub

	$localize_data = array(
		'apiUrl'                    => rest_url( bboss_rest_namespace() . '/' . bboss_rest_version() . '/' ),
		'nonce'                     => wp_create_nonce( 'wp_rest' ),
		'ajaxUrl'                   => esc_url( admin_url( 'admin-ajax.php' ) ),
		// Base WP admin URL — needed for React-side deep links into legacy
		// admin pages (e.g. Profile Types → "10 members" jumps to
		// `users.php?bp-member-type=<key>` to match the legacy admin
		// list-table behavior).
		'adminUrl'                  => esc_url( admin_url() ),
		'ajaxNonce'                 => wp_create_nonce( 'bb_admin_settings' ),
		// @bbwt-com-start installers
		'addonNonce'                => $addon_nonce,
		// The add-on AJAX action names are resolved server-side so the React settings
		// screen never hardcodes one.
		'addonActions'              => bboss_admin_settings_get_addon_ajax_actions(),
		// @bbwt-com-end installers
		'logoUrl'                   => bboss()->plugin_url . 'bboss-core/images/admin/BBLogo.png',
		'isReadyLaunch'             => function_exists( 'bboss_is_readylaunch_enabled' ) && bboss_is_readylaunch_enabled(),
		// Mirrors the legacy ReadyLaunchSettings.js gate at line 1252 —
		// once the wizard has been completed, the Setup Wizard button on
		// the welcome banner hides. Returning admins keep tweaking via
		// the form fields directly; the layout flip + Theme banner
		// "Use ReadyLaunch" button cover the re-entry paths the wizard
		// itself used to.
		'isRlOnboardingCompleted'   => (bool) bboss_get_option( 'bb_rl_onboarding_completed', false ),
		// BuddyBoss Theme state for the Appearance welcome banner CTA logic.
		// `get_template()` over `get_stylesheet()` so child themes of
		// buddyboss-theme count as active.
		'isBuddyBossThemeActive'    => 'buddyboss-theme' === get_template(),
		'isBuddyBossThemeInstalled' => wp_get_theme( 'buddyboss-theme' )->exists(),
		// @bbwt-com-start theme-activation
		// Lets the React side disable the Activate button on multisite where site admins lack the cap.
		'canSwitchThemes'           => current_user_can( 'switch_themes' ),
		// @bbwt-com-end theme-activation
		// Same URL the rl-onboarding splash popup's "Configure BuddyBoss
		// Theme" button uses — points at the theme's own options page,
		// which only routes when buddyboss-theme is active. Localized
		// unconditionally because the React side already gates the button
		// on `isBuddyBossThemeActive`.
		'themeOptionsUrl'           => esc_url( bboss_get_admin_url( add_query_arg( array( 'page' => 'buddyboss_theme_options' ), 'admin.php' ) ) ),
		'currentUser'               => array(
			'id'   => get_current_user_id(),
			'name' => wp_get_current_user()->display_name,
		),
		'siteUrl'                   => untrailingslashit( home_url() ),
		// Pass the user's legacy groups-per-page screen option so GroupsListScreen
		// can honour the preference set in the old WP admin list table.
		'groupsPerPage'             => $groups_per_page,
		// Support Access (time-boxed BuddyBoss support login) ships only in the
		// buddyboss.com build; the Help screen hides its card and route otherwise.
		'supportAccessAvailable'    => class_exists( 'BBoss_Support_Access' ),
		// @bbwt-com-start in-product-notifications
		// Mothership IPN root element ID — prefix is dynamic per plugin_id.
		'ipnRootId'                 => $ipn_root_id,
		// @bbwt-com-end in-product-notifications
	);

	// Component active status for conditional UI in React.
	$localize_data['isSearchActive']                     = bboss_is_active( 'search' );
	$localize_data['showMessagingWithoutConnectionFlag'] = bboss_is_active( 'messages' ) && bboss_is_active( 'friends' ) && (bool) bboss_get_option( 'bp-force-friendship-to-message', false );
	$localize_data['isGroupCreationAllowed']             = bboss_is_active( 'groups' ) && ! bboss_restrict_group_creation();
	$localize_data['isGroupTypeCreationEnabled']         = bboss_is_active( 'groups' ) && bboss_disable_group_type_creation();
	$localize_data['isGroupAutoJoinEnabled']             = bboss_is_active( 'groups' ) && bboss_disable_group_type_creation() && bboss_enable_group_auto_join();
	$localize_data['isEmailInviteEnabled']               = bboss_is_active( 'invites' ) && function_exists( 'bboss_disable_invite_member_type' ) && bboss_disable_invite_member_type();
	$localize_data['isProfileTypesEnabled']              = bboss_is_active( 'xprofile' ) && function_exists( 'bboss_member_type_enable_disable' ) && bboss_member_type_enable_disable();

	// @bbwt-com-start mothership-hub
	// License/tier state for the Help tab upsell promos.
	//
	// - `hasActiveLicense`: true when the BuddyBoss license is activated
	// (the raw Mothership activation status, not the DRM `is_valid()` gate).
	// - `hasPlusTier`: true when the user's plan includes a Scale-tier product.
	// Gamification is Scale-only, so its presence in the addon plan is the
	// tier probe; `checkProductBySlug()` returns null when the license is
	// not activated, so this is always false without an active license.
	//
	// Help tab logic (HelpScreen.js): no active license -> show the "Pro"
	// promo; active license without Scale -> show the "Scale" promo.
	$bb_has_active_license = false;
	$bb_has_plus_tier      = false;
	$bb_license_connector  = new \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector();
	$bb_has_active_license = $bb_license_connector->getLicenseActivationStatus();
	if ( $bb_has_active_license && class_exists( '\\BuddyBoss\\Core\\Admin\\Mothership\\BB_Addons_Manager' ) ) {
		$bb_has_plus_tier = null !== \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::checkProductBySlug( 'buddyboss-gamification' );

		// A failed products lookup (outage, rate limit backoff) is not evidence
		// the plan lacks Scale — suppress the Scale promo rather than upsell a
		// customer whose tier we could not verify.
		if ( ! $bb_has_plus_tier && \BuddyBoss\Core\Admin\Mothership\BB_Addons_Manager::productsApiErrored() ) {
			$bb_has_plus_tier = true;
		}
	}
	$localize_data['hasActiveLicense'] = $bb_has_active_license;
	$localize_data['hasPlusTier']      = $bb_has_plus_tier;
	// @bbwt-com-end mothership-hub

	// @bbwt-com-start pricing-links
	// Pricing links for the React upsells: the upgrade modal and section badge
	// fallback (`default`), the Appearance "Buy Theme" button (`buyTheme`) and the
	// Help tab promos (`help*`) and the Help tab support-ticket link and chat
	// fallback (`supportTicket`). Builds without pricing links (the wordpress.org
	// edition) send an empty list, and each component then hides its link.
	$bb_pricing_urls = array();
	// `default` backs the upgrade modal of the pro fields and placeholder cards
	// (rule pro-field-upgrade-links); the Help tab's support-ticket card, its
	// promo cards and the Appearance Buy Theme banner are plain buddyboss.com
	// links (rule pricing-links).
	// @bbwt-com-start pro-field-upgrade-links
	$bb_pricing_urls['default'] = 'https://www.buddyboss.com/pricing/';
	// @bbwt-com-end pro-field-upgrade-links
	$bb_pricing_urls['buyTheme']      = 'https://buddyboss.com/pricing/';
	$bb_pricing_urls['supportTicket'] = 'https://buddyboss.com/my-account/?tab=support';
	$bb_pricing_urls['helpPlusToApp'] = 'https://buddyboss.com/pricing/?utm_source=product&utm_medium=platform-plugin&utm_campaign=Help-upgrade-plus-to-app&utm_content=help';
	$bb_pricing_urls['helpProToPlus'] = 'https://buddyboss.com/pricing/?utm_source=product&utm_medium=platform-plugin&utm_campaign=Help-upgrade-pro-to-plus&utm_content=help';
	$bb_pricing_urls['helpFreeToPro'] = 'https://buddyboss.com/pricing/?utm_source=product&utm_medium=platform-plugin&utm_campaign=Help-upgrade-free-to-pro&utm_content=help';
	$localize_data['pricingUrls'] = $bb_pricing_urls;
	// @bbwt-com-end pricing-links

	// @bbwt-com-start remote-upsell-features
	// Help tab promo images, hosted on the BuddyBoss marketing bucket. Builds
	// without remote marketing assets (the wordpress.org edition) send an empty
	// list, and the Help promos then render without an image.
	$bb_help_promo_images = array();
	$bb_help_promo_images = array(
		'app'         => 'https://bb-features-marketing.s3.amazonaws.com/images/admin/app%203.0.png',
		'upgradePlus' => 'https://bb-features-marketing.s3.amazonaws.com/images/admin/upgrade-plus.jpg',
		'upgradePro'  => 'https://bb-features-marketing.s3.amazonaws.com/images/admin/upgrade-pro.jpg',
	);
	$localize_data['helpPromoImages'] = $bb_help_promo_images;
	// @bbwt-com-end remote-upsell-features

	// Upload nonces for image upload fields (avatar/cover).
	// Only expose when the user has capability to manage group settings.
	if ( bboss_current_user_can( 'bp_moderate' ) ) {
		$localize_data['uploadNonces'] = array(
			'uploader'          => wp_create_nonce( 'bp-uploader' ),
			'avatarCropstore'   => wp_create_nonce( 'bp_avatar_cropstore' ),
			'avatarDelete'      => wp_create_nonce( 'bp_delete_avatar_link' ),
			'avatarDeleteGroup' => wp_create_nonce( 'bp_group_avatar_delete' ),
			'coverDelete'       => wp_create_nonce( 'bp_delete_cover_image' ),
			// Two-step admin cover crop pipeline (bb_admin_cover_image_upload_temp
			// + bb_admin_cover_image_set). Distinct from coverDelete and from
			// the legacy bp-uploader nonce so a leak in either path doesn't
			// also unlock cover-crop changes.
			'coverCropstore'    => wp_create_nonce( 'bb_admin_cover_cropstore' ),
		);
	}

	// Reported Content: pass content types for the filter dropdown.
	if ( bboss_is_active( 'moderation' ) ) {
		$content_types = bboss_moderation_content_types();

		// Exclude member types (shown in separate Flagged Members panel).
		unset( $content_types[ BBoss_Moderation_Members::$moderation_type ] );
		if ( isset( $content_types[ BBoss_Moderation_Members::$moderation_type_report ] ) ) {
			unset( $content_types[ BBoss_Moderation_Members::$moderation_type_report ] );
		}

		$localize_data['reportedContentTypes'] = $content_types;
	}

	// Repair tools nonce — used by Email Missing modal to call existing
	// bp_admin_repair_tools_wrapper_function AJAX action.
	$localize_data['repairNonce'] = wp_create_nonce( 'bp-do-counts' );

	// One-shot help-content cache flush signal.
	//
	// `bb_maybe_clear_placeholder_features_cache()` (admin_init handler in
	// bboss-admin-placeholder-features.php) raises this transient when an admin
	// hits `?bb_clear_placeholder_cache=1`. Reading + deleting it here means
	// the React app sees the signal exactly once on its next mount and then
	// the flag is gone — even if the page reloads, the localStorage flush
	// fires only for the trigger that set it, not on every subsequent visit.
	if ( get_transient( 'bb_help_content_cache_flush_signal' ) ) {
		$localize_data['helpContentCacheFlushSignal'] = true;
		delete_transient( 'bb_help_content_cache_flush_signal' );
	}

	// Bootstrap payload for the Appearance → General "Setup Wizard" button.
	// Allows the rl-onboarding React bundle to be lazy-loaded and mounted on
	// click without navigating away from Settings 2.0. Always localized — the
	// Setup Wizard button is always visible (its first step is the BuddyBoss
	// Theme vs ReadyLaunch layout choice, so admins may revisit it after
	// completion to switch). Without this payload the click handler falls
	// back to a full-page redirect, which still works but is slower.
	if ( class_exists( 'BBoss_ReadyLaunch_Onboarding' ) ) {
		$localize_data['rlOnboardingBootstrap'] = BBoss_ReadyLaunch_Onboarding::instance()->get_bootstrap_data();
	}

	// Only expose debug data when WP_DEBUG is enabled.
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		$registry               = bboss_feature_registry();
		$all_features           = $registry->bb_get_features( array( 'status' => 'all' ) );
		$localize_data['debug'] = array(
			'featureCount' => count( $all_features ),
			'featureIds'   => array_keys( $all_features ),
		);
	}

	wp_localize_script( 'bb-admin-settings', 'bbAdminData', $localize_data );

	/*
	 * DocsBot AI chat widget — Help tab only.
	 *
	 * The whole Settings 2.0 admin is a single React SPA, so `?tab=help` is a
	 * client-side route, not a separate page load. This loader therefore (a)
	 * only ships on the bb-settings screen at all (it is attached to the
	 * bb-admin-settings script handle, enqueued exclusively by this render
	 * callback), and (b) only initializes the widget when the active tab is
	 * `help`, and only when the admin clicks "Chat with Buddy" / "Ask Buddy"
	 * (nothing is requested from docsbot.ai before that; see readme External
	 * services), unmounting as the admin navigates to another SPA tab so the
	 * chatbot never appears elsewhere. The DocsBot ID is the only configurable
	 * value and is JSON-encoded so it is safely escaped.
	 *
	 * The widget's own floating launcher button is hidden via CSS below; the
	 * "Chat with Buddy" button in the Help footer (HelpScreen.js) is the sole
	 * trigger and opens the chat through window.DocsBotAI.open().
	 */
	$bb_docsbot_id = 'l3C4F706DBbMAWB5BmYA/cgvg2Wd8vBWaRHNvIZVf';
	wp_add_inline_script(
		'bb-admin-settings',
		'( function () {
			window.DocsBotAI = window.DocsBotAI || {};
			DocsBotAI.init = function ( e ) {
				return new Promise( function ( resolve, reject ) {
					var n = document.createElement( "script" );
					n.type = "text/javascript";
					n.async = true;
					n.src = "https://widget.docsbot.ai/chat.js";
					var o = document.getElementsByTagName( "script" )[0];
					o.parentNode.insertBefore( n, o );
					n.addEventListener( "load", function () {
						var waitFor = function ( sel ) {
							return new Promise( function ( res ) {
								if ( document.querySelector( sel ) ) {
									return res( document.querySelector( sel ) );
								}
								var obs = new MutationObserver( function () {
									if ( document.querySelector( sel ) ) {
										res( document.querySelector( sel ) );
										obs.disconnect();
									}
								} );
								obs.observe( document.body, { childList: true, subtree: true } );
							} );
						};
						Promise.all( [
							window.DocsBotAI.mount( Object.assign( {}, e ) ),
							waitFor( "#docsbotai-root" )
						] ).then( resolve ).catch( reject );
					} );
					n.addEventListener( "error", function ( err ) {
						reject( err.message );
					} );
				} );
			};

			var DOCSBOT_ID = ' . wp_json_encode( $bb_docsbot_id ) . ';
			var mounted = false;

			function onHelpTab() {
				var params = new URLSearchParams( window.location.search );
				return "bb-settings" === params.get( "page" ) && "help" === params.get( "tab" );
			}

			function unmount() {
				// Disconnect the launcher observer first: it watches the current
				// shadow root, which DocsBotAI.unmount() is about to detach. Leaving
				// it connected would (a) keep the old root alive (leak) and (b) make
				// hideLauncher() skip re-observing the NEW root on the next Help
				// visit, letting the floating launcher reappear.
				if ( launcherObserver ) {
					launcherObserver.disconnect();
					launcherObserver = null;
				}
				if ( mounted && window.DocsBotAI && "function" === typeof window.DocsBotAI.unmount ) {
					try { window.DocsBotAI.unmount(); } catch ( e ) {}
				}
				mounted = false;
			}

			// DocsBot renders inside an OPEN shadow root, so page CSS cannot reach
			// its floating launcher button. Hide it from JS instead (the page can
			// read an open shadow root), and keep it hidden with a MutationObserver
			// since the widget re-renders the button when the chat opens/closes.
			// The "Chat with Buddy" footer button is the only intended trigger; the
			// chat panel still opens via window.DocsBotAI.open().
			var launcherObserver = null;
			function hideLauncher() {
				var root = document.getElementById( "docsbotai-root" );
				var sr = root && root.shadowRoot;
				if ( ! sr ) {
					return;
				}
				var apply = function () {
					var btn = sr.querySelector( "button.floating-button, button[class*=\"floating\"]" );
					if ( btn ) {
						btn.style.setProperty( "display", "none", "important" );
					}
				};
				apply();
				if ( ! launcherObserver ) {
					launcherObserver = new MutationObserver( apply );
					launcherObserver.observe( sr, { childList: true, subtree: true } );
				}
			}

			// Nothing is loaded from docsbot.ai until the admin clicks "Chat with
			// Buddy" / "Ask Buddy" (readme: External services, "on click"). The Help
			// screen calls this and opens the chat once it resolves; a second call
			// while mounted resolves at once.
			var pending = null;
			function ensure() {
				if ( ! onHelpTab() ) {
					return Promise.reject( new Error( "not on the Help tab" ) );
				}
				if ( mounted ) {
					return Promise.resolve();
				}
				if ( pending ) {
					return pending;
				}
				window.bbDocsbotFailed = false;
				pending = DocsBotAI.init( { id: DOCSBOT_ID } )
					.then( function () {
						mounted = true;
						pending = null;
						hideLauncher();
					} )
					.catch( function ( err ) {
						// chat.js failed to load (CSP, air-gapped, network)
						// — flag it so the Help footer button can fall back
						// instead of silently doing nothing.
						mounted = false;
						pending = null;
						window.bbDocsbotFailed = true;
						throw err;
					} );
				return pending;
			}
			window.bbDocsbotEnsure = ensure;

			function sync() {
				if ( ! onHelpTab() ) {
					unmount();
				}
			}

			// The SPA navigates with history.replaceState/pushState (no full
			// reload), so patch both to emit an event we can react to, alongside
			// the native popstate. This keeps the widget in sync with the route.
			// Guard so the wrappers are installed at most once per page — running
			// this loader again (or wrapping an already-wrapped history) must not
			// stack wrappers. The marker is also visible to other scripts.
			if ( ! window.history.__bbDocsbotPatched ) {
				window.history.__bbDocsbotPatched = true;
				[ "pushState", "replaceState" ].forEach( function ( type ) {
					var orig = window.history[ type ];
					window.history[ type ] = function () {
						var ret = orig.apply( this, arguments );
						window.dispatchEvent( new Event( "bb-docsbot-locationchange" ) );
						return ret;
					};
				} );
			}
			window.addEventListener( "popstate", sync );
			window.addEventListener( "hashchange", sync );
			window.addEventListener( "bb-docsbot-locationchange", sync );

			if ( "loading" === document.readyState ) {
				document.addEventListener( "DOMContentLoaded", sync );
			} else {
				sync();
			}
		} )();',
		'after'
	);

	/**
	 * Deprecated: bp_activity_admin_enqueue_scripts.
	 *
	 * Legacy hook used by third-party plugins to enqueue CSS/JS on the
	 * activity admin screen. Fired here when the Settings 2.0 page loads,
	 * so existing plugins that hook here can still enqueue their assets.
	 *
	 * @since BuddyPress 1.6.0
	 * @deprecated BuddyBoss 3.0.0 Use standard WordPress enqueue hooks instead.
	 */
	if ( bboss_is_active( 'activity' ) ) {
		do_action_deprecated(
			'bp_activity_admin_enqueue_scripts',
			array(),
			'3.0.0',
			'',
			'Enqueue scripts using standard WordPress admin_enqueue_scripts hooks instead.'
		);
	}

	// Render mount point.
	?>
	<div class="wrap bb-admin-settings-wrap">
		<?php
		/*
		 * Anchor for WordPress core admin-notice relocation. Without this
		 * marker, common.js falls back to the first <h1>/<h2> inside .wrap —
		 * which is rendered by the React app (e.g. the Help hero <h1>) — and
		 * injects third-party notices inside the React tree. The marker keeps
		 * relocated notices at the top of .wrap, outside the React mount.
		 */
		?>
		<hr class="wp-header-end">
		<?php
		// @bbwt-com-start mothership-hub
		// Free-install "Register your email" banner — rendered outside the
		// React mount so React never manages (or clobbers) it. Renders
		// nothing on properly licensed sites (see bb_admin_register_banner_mode()).
		if ( function_exists( 'bboss_admin_render_register_banner' ) ) {
			bboss_admin_render_register_banner();
		}
		// @bbwt-com-end mothership-hub
		?>
		<div id="bb-admin-settings"></div>
		<?php
		/*
		 * Header actions, fired outside the React tree (inside .wrap, next to
		 * the React mount) so a callback can render a root <div> + <script>
		 * synchronously and the React Header can relocate the live node.
		 */
		// @bbwt-com-start in-product-notifications
		/*
		 * On buddyboss.com builds the Mothership IPN inbox renders here: the
		 * IPN service (Caseproof GroundLevel) attaches a Shadow DOM to its
		 * root <div> synchronously when ipn-inbox.js loads, which fails if the
		 * root sits inside the asynchronously mounted React tree.
		 */
		// @bbwt-com-end in-product-notifications
		do_action( 'bb_admin_header_actions' );
		?>
		<noscript>
			<p style="padding: 20px; font-size: 14px;">
				<?php esc_html_e( 'JavaScript is required for BuddyBoss Settings. Please enable JavaScript in your browser.', 'buddyboss' ); ?>
			</p>
		</noscript>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_page' ) && ! function_exists( 'bb_admin_settings_page' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_page()}.
	 *
	 * @deprecated Use bboss_admin_settings_page() instead.
	 */
	function bb_admin_settings_page() {
		return bboss_admin_settings_page();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue the Settings 2.0 React app and attach its translations.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $build_url Base URL of the Settings build directory.
 * @param array  $asset     Build asset data with `dependencies` and `version`.
 *
 * @return void
 */
function bboss_admin_settings_enqueue_app_script( $build_url, $asset ) {
	wp_enqueue_script(
		'bb-admin-settings',
		$build_url . '/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);
	bboss_admin_set_script_translations( 'bb-admin-settings' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_enqueue_app_script' ) && ! function_exists( 'bb_admin_settings_enqueue_app_script' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_enqueue_app_script()}.
	 *
	 * @deprecated Use bboss_admin_settings_enqueue_app_script() instead.
	 */
	function bb_admin_settings_enqueue_app_script( $build_url, $asset ) {
		return bboss_admin_settings_enqueue_app_script( $build_url, $asset );
	}
}
// @bbwt-com-end compat-layer

