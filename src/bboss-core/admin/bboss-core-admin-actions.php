<?php
/**
 * BuddyPress Admin Actions.
 *
 * This file contains the actions that are used through-out BuddyPress Admin. They
 * are consolidated here to make searching for them easier, and to help developers
 * understand at a glance the order in which things occur.
 *
 * There are a few common places that additional actions can currently be found.
 *
 *  - BuddyPress: In {@link BuddyPress::setup_actions()} in BuddyPress.php
 *  - Admin: More in {@link BBoss_Admin::setup_actions()} in admin.php
 *
 * @package BuddyBoss\Admin
 * @since BuddyPress 2.3.0
 * @see bboss-core-actions.php
 * @see bboss-core-filters.php
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Attach BuddyPress to WordPress.
 *
 * BuddyPress uses its own internal actions to help aid in third-party plugin
 * development, and to limit the amount of potential future code changes when
 * updates to WordPress core occur.
 *
 * These actions exist to create the concept of 'plugin dependencies'. They
 * provide a safe way for plugins to execute code *only* when BuddyPress is
 * installed and activated, without needing to do complicated guesswork.
 *
 * For more information on how this works, see the 'Plugin Dependency' section
 * near the bottom of this file.
 *
 *          v--WordPress Actions       v--BuddyPress Sub-actions
 */
add_action( 'admin_menu', 'bp_admin_menu' );
add_action( 'admin_init', 'bp_admin_init' );
add_action( 'admin_head', 'bp_admin_head' );
add_action( 'admin_notices', 'bp_admin_notices' );
add_action( 'admin_enqueue_scripts', 'bp_admin_enqueue_scripts' );
add_action( 'customize_controls_enqueue_scripts', 'bp_admin_enqueue_scripts', 8 );
add_action( 'network_admin_menu', 'bp_admin_menu' );
add_action( 'custom_menu_order', 'bp_admin_custom_menu_order' );
add_action( 'menu_order', 'bp_admin_menu_order' );
add_action( 'wpmu_new_blog', 'bp_new_site', 10, 6 );

// Hook on to admin_init.
add_action( 'bp_admin_init', 'bp_setup_updater', 1000 );
add_action( 'bp_admin_init', 'bp_core_activation_notice', 1010 );
add_action( 'bp_admin_init', 'bp_register_importers' );
add_action( 'bp_admin_init', 'bp_register_admin_style' );
add_action( 'bp_admin_init', 'bp_register_admin_settings' );
add_action( 'bp_admin_init', 'bp_register_admin_integrations' );
add_action( 'bp_admin_init', 'bp_do_activation_redirect', 1 );
add_action( 'bp_admin_init', 'bp_check_for_legacy_theme' );
add_action( 'bp_admin_init', 'bb_redirect_legacy_settings_to_settings_2', 1 );

// Ends the background request started to run a pending DB update (the update runs on admin_init).
add_action( bboss_ajax_action_hook( 'bb_run_db_update' ), 'bb_db_update_request_handler' );
add_action( bboss_ajax_action_hook( 'bb_run_db_update', true ), 'bb_db_update_request_handler' );

/**
 * Forward any request that still targets the legacy ?page=bp-settings URL
 * to the Settings 2.0 home at ?page=bb-settings.
 *
 * Two layers of coverage:
 *
 *  1. An `admin_init` priority-0 hook catches requests even when the user's
 *     permissions would pass the submenu check — fastest path, no page render.
 *
 *  2. A hidden registered submenu (`bb_register_legacy_bp_settings_redirect`)
 *     reserves the `bp-settings` slug and supplies a render callback that
 *     performs the redirect. This is what guarantees the redirect even if
 *     WordPress's submenu-access gate rejects the request before
 *     `admin_init` finishes (e.g., when user caps don't include our
 *     registered submenu's capability in some custom-role configurations,
 *     or when another plugin short-circuits `admin_init`).
 *
 * Together they ensure ?page=bp-settings NEVER lands on the "Sorry, you
 * are not allowed..." error page.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_force_redirect_bare_bp_settings() {
	if ( ! is_admin() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
	$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

	if ( 'bp-settings' === $page && empty( $tab ) ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings' ) );
		exit;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_force_redirect_bare_bp_settings' ) && ! function_exists( 'bb_force_redirect_bare_bp_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_force_redirect_bare_bp_settings()}.
	 *
	 * @deprecated Use bboss_force_redirect_bare_bp_settings() instead.
	 */
	function bb_force_redirect_bare_bp_settings() {
		return bboss_force_redirect_bare_bp_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_init', 'bb_force_redirect_bare_bp_settings', 0 );

/**
 * Get the legacy Settings 1.0 tab → Settings 2.0 URL mapping.
 *
 * Shared between the `admin_menu`-priority redirect and the later
 * `bp_admin_init` redirect so both entry points normalize tabs consistently.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return array Map of old tab slug => feature ID string OR array( 'tab' => ..., 'panel' => ... ).
 */
function bboss_get_legacy_settings_tabs_mapping() {
	$legacy_tabs_mapping = array(
		'bp-reactions'     => 'reactions',
		'bp-activity'      => 'activity',
		'bp-groups'        => 'groups',
		'bp-xprofile'      => 'members',
		'bp-forums'        => 'forums',
		'bp-friends'       => array(
			'tab'   => 'members',
			'panel' => 'member_connection',
		),
		'bp-notifications' => 'notifications',
		'bp-media'         => 'media',
		// @bbwt-com-start addons-media
		'bp-video'         => array(
			'tab'   => 'media',
			'panel' => 'videos',
		),
		'bp-document'      => array(
			'tab'   => 'media',
			'panel' => 'documents',
		),
		// @bbwt-com-end addons-media
		'bp-messages'      => 'messages',
		'bp-search'        => 'search',
		'bp-invites'       => 'invites',
		'bp-registration'  => 'registration',
		'bp-general'       => 'advanced',
		'bp-advanced'      => 'advanced',
		'bp-moderation'    => 'moderation',
	);

	/** This filter is documented in src/bboss-core/admin/bboss-core-admin-actions.php */
	return apply_filters( 'bb_legacy_settings_tabs_mapping', $legacy_tabs_mapping );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_legacy_settings_tabs_mapping' ) && ! function_exists( 'bb_get_legacy_settings_tabs_mapping' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_legacy_settings_tabs_mapping()}.
	 *
	 * @deprecated Use bboss_get_legacy_settings_tabs_mapping() instead.
	 */
	function bb_get_legacy_settings_tabs_mapping() {
		return bboss_get_legacy_settings_tabs_mapping();
	}
}
// @bbwt-com-end compat-layer


/**
 * Apply a legacy tab mapping entry to a Settings 2.0 URL.
 *
 * @since BuddyBoss 3.0.0
 *
 * @param string       $target  Base admin URL to add tab/panel onto.
 * @param string|array $mapping Mapping entry: feature-id string or [ 'tab' => ..., 'panel' => ... ].
 * @return string URL with tab (and panel) query args applied.
 */
function bboss_apply_legacy_tab_mapping_to_url( $target, $mapping ) {
	if ( is_array( $mapping ) ) {
		if ( ! empty( $mapping['tab'] ) ) {
			$target = add_query_arg( 'tab', $mapping['tab'], $target );
		}
		if ( ! empty( $mapping['panel'] ) ) {
			$target = add_query_arg( 'panel', $mapping['panel'], $target );
		}
	} else {
		$target = add_query_arg( 'tab', $mapping, $target );
	}
	return $target;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_apply_legacy_tab_mapping_to_url' ) && ! function_exists( 'bb_apply_legacy_tab_mapping_to_url' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_apply_legacy_tab_mapping_to_url()}.
	 *
	 * @deprecated Use bboss_apply_legacy_tab_mapping_to_url() instead.
	 */
	function bb_apply_legacy_tab_mapping_to_url( $target, $mapping ) {
		return bboss_apply_legacy_tab_mapping_to_url( $target, $mapping );
	}
}
// @bbwt-com-end compat-layer


/**
 * Redirect legacy admin slugs to Settings 2.0 before WordPress's permission gate.
 *
 * WordPress calls `user_can_access_admin_page()` in `wp-admin/includes/menu.php`
 * at line ~371, which runs via `require wp-admin/menu.php` at line 163 of
 * `wp-admin/admin.php` — BEFORE `do_action('admin_init')` at line 180. So an
 * `admin_init`-priority redirect never fires for an unregistered submenu
 * slug; WP has already called `wp_die()` by then.
 *
 * Hooking `admin_menu` priority MAX catches the request after all menu
 * registrations but BEFORE `user_can_access_admin_page()` runs — the action
 * is dispatched at `includes/menu.php:161`, the permission check runs at
 * line 371 of the same file, so any hook attached to `admin_menu` sees the
 * request first.
 *
 * Covers two legacy slugs that were removed in Settings 2.0:
 *  - `bp-settings`     → `bb-settings`, with tab normalization via
 *    `bboss_get_legacy_settings_tabs_mapping()` (e.g. `bp-activity` → `activity`).
 *  - `bp-integrations` → `bb-settings` with best-effort tab mapping via
 *    the `bb_legacy_integration_tabs_mapping` filter (integrations add
 *    their own tab redirects through it).
 *
 * Extra query args (`download_mu_file`, plugin-specific flags, etc.) are
 * preserved on the target URL so deep-link flows — like BB App's MU-installer
 * download nonce — survive the redirect. Only `page` / `tab` / `panel` are
 * replaced; everything else passes through.
 *
 * This is the only hook point that reliably catches the "slug doesn't
 * exist" case before WP's 403 fires.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_redirect_bp_settings_before_permission_check() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

	/*
	 * Retired Settings 2.0 standalone admin pages whose submenu items now
	 * register a Settings 2.0 URL as their slug (Groups / Moderation / Profile
	 * Fields). The legacy slug `?page=bp-groups` etc. is no longer registered
	 * with WP, so a direct visit would 403 at `user_can_access_admin_page()`
	 * without this early forward. Sidebar link clicks land on the new URL
	 * directly — this map only matters for direct old-URL hits
	 * (LearnDash, saved links, third-party links).
	 *
	 * Extend this map when retiring further standalone admin screens whose
	 * `add_submenu_page` registration has been switched to a URL slug.
	 */
	$retired_pages = array(
		'bp-groups'        => 'admin.php?page=bb-settings&tab=groups&panel=all_groups',
		'bp-moderation'    => 'admin.php?page=bb-settings&tab=moderation&panel=flagged_members',
		'bp-profile-setup' => 'admin.php?page=bb-settings&tab=members&panel=profile_fields',
	);
	if ( isset( $retired_pages[ $page ] ) ) {
		$target = bboss_get_admin_url( $retired_pages[ $page ] );

		// Preserve any non-routing query args (deep-link flags, etc.).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		$reserved = array( 'page', 'tab', 'panel' );
		$extra_qs = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
			if ( in_array( $key, $reserved, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$extra_qs[ sanitize_key( $key ) ] = $value;
			}
		}
		if ( ! empty( $extra_qs ) ) {
			$target = add_query_arg( $extra_qs, $target );
		}

		wp_safe_redirect( $target );
		exit;
	}

	/*
	 * Other retired Settings 2.0 standalone admin pages whose submenu
	 * registrations were removed entirely (no replacement add_submenu_page
	 * call). Same 403-prevention rationale as the map above.
	 */
	if ( 'bp-pages' === $page ) {
		$bp_pages_target = bboss_get_admin_url( 'admin.php?page=bb-settings&tab=appearance&panel=pages' );

		// Preserve any non-routing query args (e.g. `download_mu_file`,
		// third-party deep-link flags). Same treatment as the
		// bp-settings / bp-integrations branches below — this one just
		// exits early because the page/tab/panel shape is fixed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		$reserved = array( 'page', 'tab', 'panel' );
		$extra_qs = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
			if ( in_array( $key, $reserved, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$extra_qs[ sanitize_key( $key ) ] = $value;
			}
		}
		if ( ! empty( $extra_qs ) ) {
			$bp_pages_target = add_query_arg( $extra_qs, $bp_pages_target );
		}

		wp_safe_redirect( $bp_pages_target );
		exit;
	}

	/*
	 * Redirect legacy ReadyLaunch standalone admin page
	 * (`admin.php?page=bb-readylaunch`) to the Appearance feature in
	 * Settings 2.0. Must be handled here on `admin_menu @ PHP_INT_MAX`
	 * (not `bp_admin_init`) because the submenu was removed during the
	 * Settings 2.0 migration — without this early redirect WP's
	 * `user_can_access_admin_page()` check fires `wp_die()` before any
	 * `admin_init`-priority hook can intercept.
	 */
	if ( 'bb-readylaunch' === $page ) {
		$rl_target = bboss_get_admin_url( 'admin.php?page=bb-settings&tab=appearance' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		$reserved = array( 'page', 'tab', 'panel' );
		$extra_qs = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
			if ( in_array( $key, $reserved, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$extra_qs[ sanitize_key( $key ) ] = $value;
			}
		}
		if ( ! empty( $extra_qs ) ) {
			$rl_target = add_query_arg( $extra_qs, $rl_target );
		}

		wp_safe_redirect( $rl_target );
		exit;
	}

	/*
	 * `?page=bp-tools` (and every sub-tab) retired in BuddyBoss 3.1.0.
	 * The whole legacy Tools page was replaced by the Settings 2.0 Tools
	 * feature (`?page=bb-settings&tab=tools`). Map every known sub-tab to its
	 * counterpart panel; fall back to the default Tools landing for anything
	 * unrecognized (own sub-tabs from third-party filters, etc.).
	 *
	 * @since BuddyBoss 3.1.0
	 */
	if ( 'bp-tools' === $page ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		$bp_tools_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

		$panel_for_tab = array(
			'bp-tools-default-data' => 'sample_data',
			'bp-repair-community'   => 'repair_platform',
			'bbp-repair'            => 'repair_platform',
			'bbp-converter'         => 'migration_tools',
			'bp-tools-forum-import' => 'migration_tools',
		);
		$target_panel  = isset( $panel_for_tab[ $bp_tools_tab ] ) ? $panel_for_tab[ $bp_tools_tab ] : '';

		$redirect_args = array(
			'page' => 'bb-settings',
			'tab'  => 'tools',
		);
		if ( '' !== $target_panel ) {
			$redirect_args['panel'] = $target_panel;
		}

		/*
		 * Preserve any extra query args (deep-link flags, etc.) — drop the
		 * ones we're rewriting.
		 */
		$reserved_qs = array( 'page', 'tab', 'panel' );
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
			if ( in_array( $key, $reserved_qs, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$redirect_args[ sanitize_key( $key ) ] = $value;
			}
		}

		wp_safe_redirect(
			esc_url_raw(
				add_query_arg( $redirect_args, admin_url( 'admin.php' ) )
			),
			301
		);
		exit;
	}

	/*
	 * `?page=bp-member-type-import` retired in BuddyBoss 3.1.0
	 * — the Profile Types importer was extracted to the buddyboss-tools
	 * plugin's `migration/profile-types/` folder and now renders as a card
	 * inside the Settings 2.0 Migration Tools panel.
	 *
	 * @since BuddyBoss 3.1.0
	 */
	if ( 'bp-member-type-import' === $page ) {
		wp_safe_redirect(
			bboss_get_admin_url( 'admin.php?page=bb-settings&tab=tools&panel=migration_tools' )
		);
		exit;
	}

	/*
	 * `?page=bbp-converter` retired in BuddyBoss 3.1.0
	 * — the Forum Converter (bbPress importer) was extracted to the
	 * buddyboss-tools plugin and now renders as a card inside the Settings 2.0
	 * Migration Tools panel. Redirect old saved and browser-history links
	 * (Phase 4 forum-import migration). Preserves extra query args so
	 * `?page=bbp-converter&foo=bar` lands at `…panel=migration_tools&foo=bar`.
	 *
	 * @since BuddyBoss 3.1.0
	 */
	if ( 'bbp-converter' === $page ) {
		$converter_target = bboss_get_admin_url( 'admin.php?page=bb-settings&tab=tools&panel=migration_tools' );

		// Preserve any non-routing query args (deep-link flags, etc.).
		$reserved_qs = array( 'page', 'tab', 'panel' );
		$extra_qs    = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection for redirect target construction.
			if ( in_array( $key, $reserved_qs, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$extra_qs[ sanitize_key( $key ) ] = $value;
			}
		}
		if ( ! empty( $extra_qs ) ) {
			$converter_target = add_query_arg( $extra_qs, $converter_target );
		}

		wp_safe_redirect( $converter_target );
		exit;
	}

	/*
	 * Retired Repair Community + Repair Forums standalone admin pages:
	 * ?page=bp-repair-community  (standalone Repair Community page)
	 * ?page=bbp-repair           (standalone Forum Repair page)
	 * Both redirect to the new Settings 2.0 Tools → Repair Platform panel.
	 * NOTE: ?page=bp-tools (root) is NOT redirected here — that page still
	 * hosts the legacy Forum Import sub-tab which migrates in Phase 3.
	 *
	 * @since BuddyBoss 3.1.0
	 */
	if ( in_array( $page, array( 'bp-repair-community', 'bbp-repair' ), true ) ) {
		$tools_target = bboss_get_admin_url( 'admin.php?page=bb-settings&tab=tools&panel=repair_platform' );

		// Preserve any non-routing query args (deep-link flags, etc.).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		$reserved_qs = array( 'page', 'tab', 'panel' );
		$extra_qs    = array();
		foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
			if ( in_array( $key, $reserved_qs, true ) ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$extra_qs[ sanitize_key( $key ) ] = $value;
			}
		}
		if ( ! empty( $extra_qs ) ) {
			$tools_target = add_query_arg( $extra_qs, $tools_target );
		}

		wp_safe_redirect( $tools_target );
		exit;
	}

	if ( 'bp-settings' !== $page && 'bp-integrations' !== $page && 'bp-components' !== $page ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
	$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

	$target = bboss_get_admin_url( 'admin.php?page=bb-settings' );

	if ( 'bp-integrations' === $page && ! empty( $tab ) ) {
		/**
		 * Filter the legacy integration tabs mapping.
		 *
		 * Integrations hook this to add their own tab redirects.
		 * Values can be a string (feature ID only) or array with 'tab' and 'panel'.
		 *
		 * @since BuddyBoss 3.0.0
		 *
		 * @param array $legacy_integration_tabs Array of old integration tab name => new Settings 2.0 route.
		 */
		$legacy_integration_tabs = apply_filters( 'bb_legacy_integration_tabs_mapping', array() );

		if ( isset( $legacy_integration_tabs[ $tab ] ) ) {
			$target = bboss_apply_legacy_tab_mapping_to_url( $target, $legacy_integration_tabs[ $tab ] );
		}
	} elseif ( 'bp-settings' === $page && ! empty( $tab ) ) {
		/*
		 * Normalize legacy Settings 1.0 tab slugs (bp-activity → activity, etc.)
		 * here so this single redirect lands the user directly on a valid
		 * Settings 2.0 route. The post-redirect handler can't do it: once the
		 * URL is already ?page=bb-settings it no longer matches its own guard.
		 */
		$legacy_tabs_mapping = bboss_get_legacy_settings_tabs_mapping();

		if ( isset( $legacy_tabs_mapping[ $tab ] ) ) {
			$target = bboss_apply_legacy_tab_mapping_to_url( $target, $legacy_tabs_mapping[ $tab ] );
		} else {
			/*
			 * Unknown tab — preserve as-is so third-party plugins that
			 * registered custom tabs via the `bb_legacy_settings_tabs_mapping`
			 * filter (but weren't loaded this request) aren't silently dropped.
			 */
			$target = add_query_arg( 'tab', $tab, $target );
		}
	}

	// Preserve any extra query args (e.g. download_mu_file, plugin-specific
	// flags) so deep-link flows survive the redirect. We only consume the keys
	// we already routed above — `page`, `tab`, and `panel` are owned by the
	// target URL.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
	$reserved = array( 'page', 'tab', 'panel' );
	$extra_qs = array();
	foreach ( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL inspection.
		if ( in_array( $key, $reserved, true ) ) {
			continue;
		}
		if ( is_scalar( $value ) ) {
			$extra_qs[ sanitize_key( $key ) ] = $value;
		}
	}
	if ( ! empty( $extra_qs ) ) {
		$target = add_query_arg( $extra_qs, $target );
	}

	wp_safe_redirect( $target );
	exit;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_redirect_bp_settings_before_permission_check' ) && ! function_exists( 'bb_redirect_bp_settings_before_permission_check' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_redirect_bp_settings_before_permission_check()}.
	 *
	 * @deprecated Use bboss_redirect_bp_settings_before_permission_check() instead.
	 */
	function bb_redirect_bp_settings_before_permission_check() {
		return bboss_redirect_bp_settings_before_permission_check();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_menu', 'bb_redirect_bp_settings_before_permission_check', PHP_INT_MAX );
add_action( 'network_admin_menu', 'bb_redirect_bp_settings_before_permission_check', PHP_INT_MAX );

// Show notice when Profile Avatars is BuddyBoss.
add_action( 'bp_admin_head', 'bb_discussion_page_show_notice_in_avatar_section' );

// Add a new separator.
add_action( 'bp_admin_menu', 'bp_admin_separator' );

// Check user nickname on backend user edit page.
add_action( 'user_profile_update_errors', 'bb_check_user_nickname', 10, 3 );

// Validate if email address is allowed or blacklisted.
add_action( 'user_profile_update_errors', 'bb_validate_restricted_email_on_registration', PHP_INT_MAX, 3 );
add_action( 'personal_options_update', 'bb_validate_restricted_email_on_profile_update', 1 ); // Edit the login user profile from backend.
add_action( 'edit_user_profile_update', 'bb_validate_restricted_email_on_profile_update', 1 ); // Edit other users profile from backend.

/**
 * When a new site is created in a multisite installation, run the activation
 * routine on that site.
 *
 * @since BuddyPress 1.7.0
 *
 * @param int    $blog_id ID of the blog being installed to.
 * @param int    $user_id ID of the user the install is for.
 * @param string $domain  Domain to use with the install.
 * @param string $path    Path to use with the install.
 * @param int    $site_id ID of the site being installed to.
 * @param array  $meta    Metadata to use with the site creation.
 */
function bboss_new_site( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {

	// Bail if plugin is not network activated.
	if ( ! is_plugin_active_for_network( bboss()->basename ) ) {
		return;
	}

	// Switch to the new blog.
	switch_to_blog( $blog_id );

	/**
	 * Fires the activation routine for a new site created in a multisite installation.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param int    $blog_id ID of the blog being installed to.
	 * @param int    $user_id ID of the user the install is for.
	 * @param string $domain  Domain to use with the install.
	 * @param string $path    Path to use with the install.
	 * @param int    $site_id ID of the site being installed to.
	 * @param array  $meta    Metadata to use with the site creation.
	 */
	do_action( 'bp_new_site', $blog_id, $user_id, $domain, $path, $site_id, $meta );

	// Restore original blog.
	restore_current_blog();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_new_site' ) && ! function_exists( 'bp_new_site' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_new_site()}.
	 *
	 * @deprecated Use bboss_new_site() instead.
	 */
	function bp_new_site( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {
		return bboss_new_site( $blog_id, $user_id, $domain, $path, $site_id, $meta );
	}
}
// @bbwt-com-end compat-layer


/** Sub-Actions ***************************************************************/

/**
 * Piggy back admin_init action.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_admin_init() {

	/**
	 * Fires inside the bp_admin_init function.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_admin_init' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_init' ) && ! function_exists( 'bp_admin_init' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_init()}.
	 *
	 * @deprecated Use bboss_admin_init() instead.
	 */
	function bp_admin_init() {
		return bboss_admin_init();
	}
}
// @bbwt-com-end compat-layer


/**
 * Piggy back admin_menu action.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_admin_menu() {

	/**
	 * Fires inside the bp_admin_menu function.
	 *
	 * @since BuddyPress 1.7.0
	 */
	do_action( 'bp_admin_menu' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_menu' ) && ! function_exists( 'bp_admin_menu' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_menu()}.
	 *
	 * @deprecated Use bboss_admin_menu() instead.
	 */
	function bp_admin_menu() {
		return bboss_admin_menu();
	}
}
// @bbwt-com-end compat-layer


/**
 * Piggy back admin_head action.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_admin_head() {

	/**
	 * Fires inside the bp_admin_head function.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_admin_head' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_head' ) && ! function_exists( 'bp_admin_head' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_head()}.
	 *
	 * @deprecated Use bboss_admin_head() instead.
	 */
	function bp_admin_head() {
		return bboss_admin_head();
	}
}
// @bbwt-com-end compat-layer


/**
 * Piggy back admin_notices action.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_admin_notices() {

	/**
	 * Fires inside the bp_admin_notices function.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_admin_notices' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_notices' ) && ! function_exists( 'bp_admin_notices' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_notices()}.
	 *
	 * @deprecated Use bboss_admin_notices() instead.
	 */
	function bp_admin_notices() {
		return bboss_admin_notices();
	}
}
// @bbwt-com-end compat-layer


/**
 * Piggy back admin_enqueue_scripts action.
 *
 * @since BuddyPress 1.7.0
 *
 * @param string $hook_suffix The current admin page, passed to
 *                            'admin_enqueue_scripts'.
 */
function bboss_admin_enqueue_scripts( $hook_suffix = '' ) {

	/**
	 * Fires inside the bp_admin_enqueue_scripts function.
	 *
	 * @since BuddyPress 1.7.0
	 *
	 * @param string $hook_suffix The current admin page, passed to admin_enqueue_scripts.
	 */
	do_action( 'bp_admin_enqueue_scripts', $hook_suffix );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_enqueue_scripts' ) && ! function_exists( 'bp_admin_enqueue_scripts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_enqueue_scripts()}.
	 *
	 * @deprecated Use bboss_admin_enqueue_scripts() instead.
	 */
	function bp_admin_enqueue_scripts( $hook_suffix = '' ) {
		return bboss_admin_enqueue_scripts( $hook_suffix );
	}
}
// @bbwt-com-end compat-layer


/**
 * Dedicated action to register BuddyPress importers.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_register_importers() {

	/**
	 * Fires inside the bp_register_importers function.
	 *
	 * Used to register a BuddyPress importer.
	 *
	 * @since BuddyPress 1.7.0
	 */
	do_action( 'bp_register_importers' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_importers' ) && ! function_exists( 'bp_register_importers' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_importers()}.
	 *
	 * @deprecated Use bboss_register_importers() instead.
	 */
	function bp_register_importers() {
		return bboss_register_importers();
	}
}
// @bbwt-com-end compat-layer


/**
 * Dedicated action to register admin styles.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_register_admin_style() {

	/**
	 * Fires inside the bp_register_admin_style function.
	 *
	 * @since BuddyPress 1.7.0
	 */
	do_action( 'bp_register_admin_style' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_admin_style' ) && ! function_exists( 'bp_register_admin_style' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_admin_style()}.
	 *
	 * @deprecated Use bboss_register_admin_style() instead.
	 */
	function bp_register_admin_style() {
		return bboss_register_admin_style();
	}
}
// @bbwt-com-end compat-layer


/**
 * Dedicated action to register admin settings.
 *
 * @since BuddyPress 1.7.0
 */
function bboss_register_admin_settings() {

	/**
	 * Fires inside the bp_register_admin_settings function.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_register_admin_settings' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_admin_settings' ) && ! function_exists( 'bp_register_admin_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_admin_settings()}.
	 *
	 * @deprecated Use bboss_register_admin_settings() instead.
	 */
	function bp_register_admin_settings() {
		return bboss_register_admin_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Dedicated action to register admin integrations.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_register_admin_integrations() {

	/**
	 * Fires inside the bp_register_admin_integrations function.
	 *
	 * @since BuddyPress 1.6.0
	 */
	do_action( 'bp_register_admin_integrations' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_admin_integrations' ) && ! function_exists( 'bp_register_admin_integrations' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_admin_integrations()}.
	 *
	 * @deprecated Use bboss_register_admin_integrations() instead.
	 */
	function bp_register_admin_integrations() {
		return bboss_register_admin_integrations();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check user nickname is already taken or not.
 *
 * @since BuddyBoss 1.6.0
 *
 * @param object $errors error object.
 * @param bool   $update updating user or adding user.
 * @param object $user   user data.
 */
function bboss_check_user_nickname( &$errors, $update, &$user ) {
	global $wpdb;

	// Check user unique identifier exist.
	$check_exists = $wpdb->get_var( // phpcs:ignore
		$wpdb->prepare(
			"SELECT count(*) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s",
			'bb_profile_slug',
			$user->user_login
		)
	);

	if ( $check_exists > 0 ) {
		return $errors->add( 'invalid_nickname', __( 'Invalid Nickname', 'buddyboss' ), array( 'form-field' => 'nickname' ) );
	}

	$un_name = ( ! empty( $user->nickname ) ) ? $user->nickname : $user->user_login;

	// $user->nickname carries the magic-quote slashes from $_POST; unslash before
	// passing to $wpdb->prepare() so the value is escaped exactly once and the
	// comparison matches the unslashed value stored in usermeta.
	$un_name = wp_unslash( $un_name );

	if ( ! empty( $user->ID ) ) {
		$nickname_count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT count(*) FROM {$wpdb->usermeta} WHERE meta_key = 'nickname' AND meta_value = %s AND user_id != %d",
				$un_name,
				$user->ID
			)
		);
	} else {
		$nickname_count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT count(*) FROM {$wpdb->usermeta} WHERE meta_key = 'nickname' AND meta_value = %s",
				$un_name
			)
		);
	}

	if ( $nickname_count > 0 ) {
		$errors->add( 'nickname_exists', __( '<strong>Error</strong>: Nickname already has been taken. Please try again.', 'buddyboss' ), array( 'form-field' => 'nickname' ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_user_nickname' ) && ! function_exists( 'bb_check_user_nickname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_user_nickname()}.
	 *
	 * @deprecated Use bboss_check_user_nickname() instead.
	 */
	function bb_check_user_nickname( &$errors, $update, &$user ) {
		return bboss_check_user_nickname( $errors, $update, $user );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate the email address allowed to register as per the registration restriction settings.
 *
 * @since BuddyBoss 2.4.11
 *
 * @param object $errors error object.
 * @param bool   $update updating user or adding user.
 * @param object $user   user data.
 *
 * @return object
 */
function bboss_validate_restricted_email_on_registration( $errors, $update, $user ) {

	// Check if email address allowed.
	if ( ! bboss_is_allowed_register_email_address( $user->user_email ) ) {
		if ( $update ) {
			$old_user_data = get_userdata( $user->ID );

			/*
			 * `get_userdata()` returns false for non-existent users
			 * (e.g. when the filter fires mid-creation before the user
			 * row is committed, or for stale IDs from custom flows).
			 * Treat that as "no previously-saved email to honour" and
			 * fall through to the blacklist error.
			 */
			if ( $old_user_data && $old_user_data->user_email === $user->user_email ) {
				return $errors;
			}
		}
		$errors->add( 'bb_restricted_email', __( 'This email address or domain has been blacklisted. If you think you are seeing this in error, please contact the site administrator.', 'buddyboss' ), array( 'form-field' => 'email' ) );
	}

	return $errors;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_validate_restricted_email_on_registration' ) && ! function_exists( 'bb_validate_restricted_email_on_registration' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_validate_restricted_email_on_registration()}.
	 *
	 * @deprecated Use bboss_validate_restricted_email_on_registration() instead.
	 */
	function bb_validate_restricted_email_on_registration( $errors, $update, $user ) {
		return bboss_validate_restricted_email_on_registration( $errors, $update, $user );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate & prevent email update and related email.
 *
 * @since BuddyBoss 2.4.11
 *
 * @param int $user_id User ID.
 */
function bboss_validate_restricted_email_on_profile_update( $user_id ) {

	if (
		! empty( $_REQUEST['email'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
		! empty( $_REQUEST['action'] ) && // phpcs:ignore -- Only checked for presence; no value is used.
		'update' === $_REQUEST['action'] // phpcs:ignore -- Only compared with a fixed string; the value is not stored or printed.
	) {
		$email         = sanitize_text_field( $_REQUEST['email'] ); // phpcs:ignore -- Sanitized with sanitize_text_field().
		$old_user_data = get_userdata( $user_id );

		/*
		 * `get_userdata()` returns false for non-existent users — bail
		 * rather than fatal on `false->user_email`. The downstream
		 * "prevent confirmation email" tweak is only meaningful when we
		 * know there's a prior email to compare against, so falling
		 * through is the correct behaviour for missing users too.
		 */
		if (
			$old_user_data &&
			$old_user_data->user_email !== $email &&
			! bboss_is_allowed_register_email_address( $email )
		) {

			// Prevent email updates and related email.
			remove_action( 'personal_options_update', 'send_confirmation_on_profile_email' );
			add_filter( 'send_email_change_email', '__return_false', 0 );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_validate_restricted_email_on_profile_update' ) && ! function_exists( 'bb_validate_restricted_email_on_profile_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_validate_restricted_email_on_profile_update()}.
	 *
	 * @deprecated Use bboss_validate_restricted_email_on_profile_update() instead.
	 */
	function bb_validate_restricted_email_on_profile_update( $user_id ) {
		return bboss_validate_restricted_email_on_profile_update( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to display notice when settings data saved.
 *
 * @since BuddyBoss 2.4.40
 */
function bboss_core_settings_saved_notice() {

	// Only handle notices on BuddyBoss pages.
	if ( ! isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides whether the saved notice is shown.
		return;
	}

	$page = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides whether the saved notice is shown.

	if ( ! in_array( $page, array( 'bp-settings', 'bp-pages', 'bp-integrations' ), true ) ) {
		return;
	}

	// Check if settings were updated.
	if ( isset( $_GET['updated'] ) || isset( $_GET['edited'] ) || isset( $_GET['added'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only picks the notice to show (and clears its one-time transient).
		$setting_message       = __( 'Settings saved successfully.', 'buddyboss' );
		$setting_updated       = isset( $_GET['updated'] ) ? sanitize_text_field( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only picks the notice to show (and clears its one-time transient).
		// @bbwt-com-start emotions
		$updated_transient_key = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only picks the notice to show (and clears its one-time transient).

		if ( 'emotion_deleted' === $setting_updated && ! empty( $updated_transient_key ) ) {
			$setting_message = get_transient( $updated_transient_key );
			delete_transient( $updated_transient_key );
		}
		// @bbwt-com-end emotions

		if ( 'no_message' === $setting_updated ) {
			$setting_message = '';
		}

		if ( ! empty( $setting_message ) ) {
			add_settings_error(
				'general',
				'settings_updated',
				$setting_message,
				'updated'
			);
		}

		settings_errors( '' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_core_settings_saved_notice' ) && ! function_exists( 'bb_core_settings_saved_notice' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_core_settings_saved_notice()}.
	 *
	 * @deprecated Use bboss_core_settings_saved_notice() instead.
	 */
	function bb_core_settings_saved_notice() {
		return bboss_core_settings_saved_notice();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_admin_notices', 'bb_core_settings_saved_notice', 1010 );

/**
 * The BuddyBoss Theme's standalone admin-header callback, if it is hooked.
 *
 * The theme boots its own standalone admin module (its own page and an admin
 * header with the notification bell) when this plugin does not provide the
 * shared one. That module hooks
 * `in_admin_header` for every screen whose base contains `buddyboss`, `bp_` or
 * `bb_` (plus the Custom Fonts post type): the same screens this file's legacy
 * header covers, and the Settings screen, which draws its own React header.
 *
 * The hook table is read directly: calling the theme's singleton would boot it.
 * The callback is recognised by its method name on an object of the theme's
 * namespace, so no theme class is named or loaded here.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return array{0:object,1:string,2:int}|null Callback and priority, or null.
 */
function bboss_theme_admin_header_callback() {
	$hook = isset( $GLOBALS['wp_filter']['in_admin_header'] ) ? $GLOBALS['wp_filter']['in_admin_header'] : null;
	if ( ! $hook instanceof WP_Hook ) {
		return null;
	}

	foreach ( $hook->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $callback ) {
			if (
				isset( $callback['function'] ) &&
				is_array( $callback['function'] ) &&
				isset( $callback['function'][0], $callback['function'][1] ) &&
				is_object( $callback['function'][0] ) &&
				'bb_render_admin_header' === $callback['function'][1] &&
				0 === strpos( get_class( $callback['function'][0] ), 'BuddyBossTheme\\' )
			) {
				return array( $callback['function'][0], (string) $callback['function'][1], (int) $priority );
			}
		}
	}

	return null;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_theme_admin_header_callback' ) && ! function_exists( 'bb_theme_admin_header_callback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_theme_admin_header_callback()}.
	 *
	 * @deprecated Use bboss_theme_admin_header_callback() instead.
	 */
	function bb_theme_admin_header_callback() {
		return bboss_theme_admin_header_callback();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the BuddyBoss Theme renders its own admin header on this screen.
 *
 * Mirrors the theme's screen test, so Platform's legacy header can stand down
 * where the theme prints one and the page does not show two branding bars.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param WP_Screen|null $screen Current screen.
 * @return bool
 */
function bboss_theme_renders_admin_header( $screen ) {
	if ( empty( $screen ) || null === bboss_theme_admin_header_callback() ) {
		return false;
	}

	return (
		! empty( $screen->base ) &&
		(
			false !== strpos( $screen->base, 'buddyboss' ) ||
			false !== strpos( $screen->base, 'bp_' ) ||
			false !== strpos( $screen->base, 'bb_' )
		)
	) || ( ! empty( $screen->post_type ) && 'buddyboss_fonts' === $screen->post_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_theme_renders_admin_header' ) && ! function_exists( 'bb_theme_renders_admin_header' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_theme_renders_admin_header()}.
	 *
	 * @deprecated Use bboss_theme_renders_admin_header() instead.
	 */
	function bb_theme_renders_admin_header( $screen ) {
		return bboss_theme_renders_admin_header( $screen );
	}
}
// @bbwt-com-end compat-layer


/**
 * Keep the theme's standalone header off the screens that draw the React one.
 *
 * Settings 2.0 renders the shared React header (`.bb-admin-header`) inside its
 * app, so a second bar printed in `in_admin_header` only adds dead space above
 * it. Runs before the theme's callback (priority 999) and unhooks it there.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bboss_remove_theme_admin_header_on_react_screens() {
	$screen = get_current_screen();
	if ( empty( $screen->id ) || 'buddyboss_page_bb-settings' !== $screen->id ) {
		return;
	}

	$callback = bboss_theme_admin_header_callback();
	if ( null !== $callback ) {
		remove_action( 'in_admin_header', array( $callback[0], $callback[1] ), $callback[2] );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_theme_admin_header_on_react_screens' ) && ! function_exists( 'bb_remove_theme_admin_header_on_react_screens' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_theme_admin_header_on_react_screens()}.
	 *
	 * @deprecated Use bboss_remove_theme_admin_header_on_react_screens() instead.
	 */
	function bb_remove_theme_admin_header_on_react_screens() {
		return bboss_remove_theme_admin_header_on_react_screens();
	}
}
// @bbwt-com-end compat-layer


add_action( 'in_admin_header', 'bb_remove_theme_admin_header_on_react_screens', 1 );

/**
 * Render the admin header for BuddyBoss related admin pages.
 *
 * @since BuddyBoss 2.14.0
 *
 * @return void
 */
function bboss_render_admin_header() {
	$screen = get_current_screen();

	// The theme's standalone module prints its own header on these screens.
	if ( bboss_theme_renders_admin_header( $screen ) ) {
		return;
	}

	if (
		(
			! empty( $screen->base ) &&
			// The BuddyBoss App plugin registers its own "BuddyBoss App" menu whose
			// submenu screen bases are `buddyboss-app_page_bbapp-*` — which contain
			// the "buddyboss" substring matched below. It ships its own admin UI and
			// header, so exclude it here; Platform's own pages use `buddyboss_page_*`
			// (underscore), which this guard leaves untouched.
			false === strpos( $screen->base, 'buddyboss-app' ) &&
			(
				false !== strpos( $screen->base, 'buddyboss' ) ||
				false !== strpos( $screen->base, 'bp_' ) ||
				false !== strpos( $screen->base, 'bb_' )
			) &&
			(
				! empty( $screen->id ) &&
				(
					// `buddyboss_page_bb-readylaunch` retired in 3.0.0 —
					// submenu deleted, URL redirects to Settings 2.0. Screen ID
					// no longer reachable so the check is dead weight.
					// @bbwt-com-start pro-field-upgrade-links
					'buddyboss_page_bb-upgrade' !== $screen->id &&
					// @bbwt-com-end pro-field-upgrade-links
					'buddyboss_page_bb-settings' !== $screen->id
					// @bbwt-com-start integrations-marketplace
					// Integrations renders the shared React header (.bb-admin-header)
					// itself, like Settings — skip the legacy .bb-tab-header here so
					// the page does not show two header bars. The marketplace page
					// exists in the buddyboss.com build only, so the operator leads
					// the fenced line and the expression still parses without it.
					&& 'buddyboss_page_bb-integrations' !== $screen->id
					// @bbwt-com-end integrations-marketplace
				)
			)
		) ||
		(
			! empty( $screen->post_type ) &&
			(
				'buddyboss_fonts' === $screen->post_type ||
				'bp_ps_form' === $screen->post_type ||
				( function_exists( 'bboss_groups_get_group_type_post_type' ) && bboss_groups_get_group_type_post_type() === $screen->post_type ) ||
				( function_exists( 'bboss_get_member_type_post_type' ) && bboss_get_member_type_post_type() === $screen->post_type ) ||
				( function_exists( 'bboss_bbp_get_forum_post_type' ) && bboss_bbp_get_forum_post_type() === $screen->post_type ) ||
				( function_exists( 'bboss_bbp_get_topic_post_type' ) && bboss_bbp_get_topic_post_type() === $screen->post_type ) ||
				( function_exists( 'bboss_bbp_get_reply_post_type' ) && bboss_bbp_get_reply_post_type() === $screen->post_type )
			)
		) || (
			! empty( $screen->taxonomy ) &&
			(
				( function_exists( 'bboss_bbp_get_topic_tag_tax_id' ) && bboss_bbp_get_topic_tag_tax_id() === $screen->taxonomy )
			)
		)
	) {
		include __DIR__ . '/templates/header.php';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_render_admin_header' ) && ! function_exists( 'bb_render_admin_header' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_render_admin_header()}.
	 *
	 * @deprecated Use bboss_render_admin_header() instead.
	 */
	function bb_render_admin_header() {
		return bboss_render_admin_header();
	}
}
// @bbwt-com-end compat-layer


add_action( 'in_admin_header', 'bb_render_admin_header', 999 );

/**
 * Redirect legacy Settings 1.0 tabs to Settings 2.0.
 *
 * When Settings 2.0 is active, redirect users accessing old
 * ?page=bp-settings&tab={old-tab} URLs and legacy CPT pages
 * (e.g., edit.php?post_type=bp-group-type) to the corresponding
 * Settings 2.0 feature pages.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_redirect_legacy_settings_to_settings_2() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Redirect only, no data modification.
	$page      = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	$tab       = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';

	/*
	 * Always forward bp-settings → bb-settings (even before Settings 2.0 loads).
	 * This runs unconditionally because the bp-settings submenu is no longer
	 * registered; without this forward the user hits "you are not allowed"
	 * when clicking an old saved link. The tab-mapping logic further down
	 * handles ?page=bp-settings&tab=... cases; here we only handle the bare
	 * ?page=bp-settings hit with no tab.
	 */
	if ( 'bp-settings' === $page && empty( $tab ) ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings' ) );
		exit;
	}

	/*
	 * Everything below is Settings 2.0-aware redirect logic (tab mappings,
	 * CPT redirects, etc.). Skip when Settings 2.0 is not loaded so we don't
	 * redirect into a non-existent page.
	 */
	if ( ! function_exists( 'bboss_register_feature' ) ) {
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return;
	}

	/*
	 * Redirect legacy CPT single edit screens (post.php?post=ID&action=edit) to Settings 2.0.
	 * These post types are now managed via React admin — the classic editor should not be accessible.
	 */
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides where a legacy admin URL redirects.
	$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides where a legacy admin URL redirects.
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	/*
	 * Hoist component-active flags — read once at function entry rather than
	 * re-evaluating `bp_is_active( ... )` at each branch below. `bp_is_active()`
	 * is already cheap (in-memory hash lookup on `$bp->active_components`), but
	 * consolidating here makes the gating obvious to the reader and removes
	 * duplicate calls within this ~230-line function: groups 3x, members 3x,
	 * forums 2x, invites 2x. Same value within the request — no stale-read risk.
	 */
	$groups_active  = bboss_is_active( 'groups' );
	$members_active = bboss_is_active( 'members' );
	$forums_active  = bboss_is_active( 'forums' );
	$invites_active = bboss_is_active( 'invites' );

	if ( $post_id > 0 && 'edit' === $action ) {
		$edit_post_type = get_post_type( $post_id );

		/*
		 * Map of migrated CPT slugs to their Settings 2.0 redirect URLs.
		 * Each entry is gated on its component being active *and* the
		 * CPT-getter function being defined, because the getter is loaded
		 * by the component's loader file — deactivating the component
		 * leaves the function undefined and an unguarded call here would
		 * fatal during the admin redirect.
		 */
		$cpt_redirects = array();

		// Emails CPT — part of bp-core, always available alongside Settings 2.0.
		if ( function_exists( 'bboss_get_email_post_type' ) ) {
			$cpt_redirects[ bboss_get_email_post_type() ] = 'admin.php?page=bb-settings&tab=emails&panel=all_emails';
		}

		// Invites CPT — requires the invites component.
		if ( $invites_active && function_exists( 'bboss_get_invite_post_type' ) ) {
			$cpt_redirects[ bboss_get_invite_post_type() ] = 'admin.php?page=bb-settings&tab=invites&panel=invites_list';
		}

		// Group Types CPT — requires the groups component.
		if ( $groups_active && function_exists( 'bboss_groups_get_group_type_post_type' ) ) {
			$cpt_redirects[ bboss_groups_get_group_type_post_type() ] = 'admin.php?page=bb-settings&tab=groups&panel=group_types';
		}

		// Profile (member) Types CPT — requires the members component.
		if ( $members_active && function_exists( 'bboss_get_member_type_post_type' ) ) {
			$cpt_redirects[ bboss_get_member_type_post_type() ] = 'admin.php?page=bb-settings&tab=members&panel=profile_types';
		}

		// Forum CPTs (only when forums component is active).
		if ( $forums_active ) {
			$cpt_redirects['forum'] = 'admin.php?page=bb-settings&tab=forums&panel=all_forums';
			$cpt_redirects['topic'] = 'admin.php?page=bb-settings&tab=forums&panel=discussions';
			$cpt_redirects['reply'] = 'admin.php?page=bb-settings&tab=forums&panel=replies';
		}

		/**
		 * Filters the CPT edit screen redirect map for Settings 2.0.
		 *
		 * Third-party plugins can add their own CPT redirects when they
		 * migrate admin screens to Settings 2.0.
		 *
		 * @since BuddyBoss 3.0.0
		 *
		 * @param array $cpt_redirects Post type slug => Settings 2.0 URL path.
		 */
		$cpt_redirects = apply_filters( 'bb_legacy_cpt_edit_redirects', $cpt_redirects );

		if ( $edit_post_type && isset( $cpt_redirects[ $edit_post_type ] ) ) {
			wp_safe_redirect( bboss_get_admin_url( $cpt_redirects[ $edit_post_type ] ) );
			exit;
		}
	}

	/*
	 * Redirect legacy Group Types CPT page (edit.php?post_type=bp-group-type).
	 * Only when groups component is active; otherwise the target panel is
	 * not registered and we'd redirect into a 404'd settings tab.
	 */
	if ( 'bp-group-type' === $post_type && $groups_active ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=groups&panel=group_types' ) );
		exit;
	}

	// Redirect legacy Groups admin page (admin.php?page=bp-groups).
	if ( 'bp-groups' === $page && $groups_active ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=groups&panel=all_groups' ) );
		exit;
	}

	// Redirect legacy Profile Fields admin page (admin.php?page=bp-profile-setup).
	if ( 'bp-profile-setup' === $page && bboss_is_active( 'xprofile' ) ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members&panel=profile_fields' ) );
		exit;
	}

	/*
	 * Redirect legacy Member Types CPT page (edit.php?post_type=bp-member-type).
	 * `bp_get_member_type_post_type()` is loaded by the members component;
	 * guard the call so a deactivated members component doesn't fatal here.
	 */
	if ( $members_active && function_exists( 'bboss_get_member_type_post_type' ) && bboss_get_member_type_post_type() === $post_type ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members&panel=profile_types' ) );
		exit;
	}

	// Redirect legacy Profile Search CPT page (edit.php?post_type=bp_ps_form).
	if ( 'bp_ps_form' === $post_type ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=members&panel=profile_search' ) );
		exit;
	}

	// Redirect legacy Forum CPT pages to Settings 2.0.
	if ( $forums_active ) {
		// Check taxonomy first — edit-tags.php passes both taxonomy and post_type params.
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only decides where a legacy admin URL redirects.
		if ( 'topic-tag' === $taxonomy ) {
			wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=forums&panel=discussion_tags' ) );
			exit;
		}

		if ( 'forum' === $post_type ) {
			wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=forums&panel=all_forums' ) );
			exit;
		}

		if ( 'topic' === $post_type ) {
			wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=forums&panel=discussions' ) );
			exit;
		}

		if ( 'reply' === $post_type ) {
			wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=forums&panel=replies' ) );
			exit;
		}
	}

	/*
	 * Redirect legacy Email Invites CPT page (edit.php?post_type=bp-invite).
	 * Mirrors the gating used in the `?action=edit` CPT map above: deactivating
	 * the invites component removes the target Settings 2.0 panel, so without
	 * the active check we'd redirect into a 404'd settings tab.
	 */
	if ( $invites_active && function_exists( 'bboss_get_invite_post_type' ) && bboss_get_invite_post_type() === $post_type ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=invites&panel=invites_list' ) );
		exit;
	}

	// Redirect legacy Email Templates CPT page (edit.php?post_type=bp-email).
	if ( function_exists( 'bboss_get_email_post_type' ) && bboss_get_email_post_type() === $post_type ) {
		wp_safe_redirect( bboss_get_admin_url( 'admin.php?page=bb-settings&tab=emails&panel=all_emails' ) );
		exit;
	}

	/*
	 * Note: legacy `?page=bb-readylaunch` redirect is handled earlier in
	 * `bb_redirect_bp_settings_before_permission_check()` on
	 * `admin_menu @ PHP_INT_MAX`, which fires before WP's permission check
	 * — required because the standalone submenu was unregistered during the
	 * Settings 2.0 migration. Any redirect at `bp_admin_init` priority would
	 * be too late and the request would 403 before reaching this hook.
	 */

	// Redirect legacy integration tabs (bp-integrations page).
	if ( 'bp-integrations' === $page && ! empty( $tab ) ) {

		/**
		 * Filter the legacy integration tabs mapping.
		 *
		 * Integrations hook this to add their own tab redirects.
		 * Values can be a string (feature ID only) or array with 'tab' and 'panel'.
		 *
		 * @since BuddyBoss 3.0.0
		 *
		 * @param array $legacy_integration_tabs Array of old integration tab name => new Settings 2.0 route.
		 */
		$legacy_integration_tabs = apply_filters( 'bb_legacy_integration_tabs_mapping', array() );

		if ( isset( $legacy_integration_tabs[ $tab ] ) ) {
			$mapping  = $legacy_integration_tabs[ $tab ];
			$redirect = bboss_get_admin_url( 'admin.php?page=bb-settings' );

			if ( is_array( $mapping ) ) {
				$redirect = add_query_arg( 'tab', $mapping['tab'], $redirect );
				if ( ! empty( $mapping['panel'] ) ) {
					$redirect = add_query_arg( 'panel', $mapping['panel'], $redirect );
				}
			} else {
				$redirect = add_query_arg( 'tab', $mapping, $redirect );
			}

			wp_safe_redirect( $redirect );
			exit;
		}
	}

	/*
	 * Bare ?page=bp-settings (no tab) was already forwarded at the top of
	 * this function, so by the time we reach here we only handle the
	 * tab-mapping path. Note: in the usual request flow the earlier
	 * `admin_menu`-priority redirect (`bb_redirect_bp_settings_before_permission_check`)
	 * already normalized the tab before this point, so this branch is mainly
	 * a safety net for callers that reach `bp_admin_init` with an unredirected
	 * `?page=bp-settings&tab=...` URL (e.g., REST / WP-CLI admin-init callers).
	 */
	if ( 'bp-settings' !== $page || empty( $tab ) ) {
		return;
	}

	$legacy_tabs_mapping = bboss_get_legacy_settings_tabs_mapping();

	if ( isset( $legacy_tabs_mapping[ $tab ] ) ) {
		$redirect = bboss_apply_legacy_tab_mapping_to_url(
			bboss_get_admin_url( 'admin.php?page=bb-settings' ),
			$legacy_tabs_mapping[ $tab ]
		);

		wp_safe_redirect( $redirect );
		exit;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_redirect_legacy_settings_to_settings_2' ) && ! function_exists( 'bb_redirect_legacy_settings_to_settings_2' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_redirect_legacy_settings_to_settings_2()}.
	 *
	 * @deprecated Use bboss_redirect_legacy_settings_to_settings_2() instead.
	 */
	function bb_redirect_legacy_settings_to_settings_2() {
		return bboss_redirect_legacy_settings_to_settings_2();
	}
}
// @bbwt-com-end compat-layer

