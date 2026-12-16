<?php
/**
 * "Register your email and get Memberships & Courses" banner.
 *
 * Shows an email-capture banner on the BuddyBoss Settings page
 * (admin.php?page=bb-settings) to free, unlicensed installs. Registering an
 * email issues a free license key from the mothership via Platform's existing
 * `bb_get_free_license` AJAX action; once the site is properly licensed (a key
 * exists AND is activated) the banner no longer renders.
 *
 * Display resolves to one of three modes:
 * - 'pitch'  — full banner with the "Register with Email" CTA and modal.
 * - 'notice' — amber "Complete setup by activating your license" strip only.
 * - 'none'   — nothing rendered, no assets enqueued.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.4.1
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/*
 * Platform owns this banner. Older BuddyBoss Membership builds ship their own
 * copy (BbmsRegisterBannerCtrl in brand/, pending removal); its display gate
 * runs through this filter, so forcing it false suppresses the legacy banner
 * entirely — no assets enqueued, no markup injected — and Platform's banner
 * can never appear twice alongside it. Becomes a harmless no-op once the
 * Membership-side module is deleted.
 */
add_filter( 'bbms_bbplfm_show_register_banner', '__return_false', 999 );

/**
 * Whether any of the Membership product plugins are installed.
 *
 * Installed — not merely active — a deactivated plugin still means the site
 * owns the product, so it should be nudged to activate its license rather
 * than re-pitched a product it already has.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return bool True when at least one product plugin exists on disk.
 */
function bboss_admin_register_banner_products_installed() {

	/**
	 * Filter the plugin basenames that count as "Membership products installed".
	 *
	 * When any of these exist on disk the banner shows the activate-license
	 * notice instead of the register pitch.
	 *
	 * @since BuddyBoss 3.4.1
	 *
	 * @param array $plugins Plugin basenames relative to WP_PLUGIN_DIR.
	 */
	$plugins = apply_filters(
		'bb_admin_register_banner_product_plugins',
		array(
			'buddybossmembership/buddybossmembership.php',
			'buddybossmembership-courses/main.php',
		)
	);

	foreach ( (array) $plugins as $plugin_file ) {
		if ( '' !== $plugin_file && file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
			return true;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_register_banner_products_installed' ) && ! function_exists( 'bb_admin_register_banner_products_installed' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_register_banner_products_installed()}.
	 *
	 * @deprecated Use bboss_admin_register_banner_products_installed() instead.
	 */
	function bb_admin_register_banner_products_installed() {
		return bboss_admin_register_banner_products_installed();
	}
}
// @bbwt-com-end compat-layer


/**
 * Resolve the register banner display mode for the current request.
 *
 * "Properly licensed" is composed from Platform's own DRM building blocks
 * (has_key + activation status) rather than is_valid()/is_addon_licensed(),
 * because those short-circuit to "licensed" on dev/staging environments
 * (WP_ENVIRONMENT_TYPE or a dev URL) with no opt-out — which would hide the
 * banner on any non-production site regardless of the real license state.
 *
 * The `bb_register_banner_registered` flag exists because the free key is
 * emailed, never stored locally — has_key() is still false immediately after
 * a successful registration, and without the flag the just-registered admin
 * would be pitched again on the next page load.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return string One of 'pitch', 'notice', 'none'.
 */
function bboss_admin_register_banner_mode() {
	$mode = 'none';

	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return $mode;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page routing for display gating.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'bb-settings' !== $page ) {
		return $mode;
	}

	$has_key   = \BuddyBoss\Core\Admin\DRM\BB_DRM_Helper::has_key();
	$connector = new \BuddyBoss\Core\Admin\Mothership\BB_Plugin_Connector();
	$activated = (bool) $connector->getLicenseActivationStatus();

	if ( $has_key && $activated ) {
		$mode = 'none';
	} elseif ( $has_key ) {
		// A key exists but is not activated (pasted and never activated, or
		// the activation lapsed) — never re-pitch registration to a key holder.
		$mode = 'notice';
	} elseif ( bboss_admin_register_banner_products_installed() ) {
		// No key, but the site already owns Membership/Courses — nudge to
		// activate instead of pitching an owned product.
		$mode = 'notice';
	} elseif ( get_option( 'bb_register_banner_registered' ) ) {
		// Registered via the banner; the key is in their inbox, not stored.
		$mode = 'notice';
	} else {
		$mode = 'pitch';
	}

	/**
	 * Filter the register banner display mode.
	 *
	 * Only reached on the BuddyBoss Settings page for an admin; return 'none'
	 * to suppress the banner, or force 'pitch'/'notice' for testing.
	 *
	 * @since BuddyBoss 3.4.1
	 *
	 * @param string $mode One of 'pitch', 'notice', 'none'.
	 */
	return apply_filters( 'bb_admin_register_banner_mode', $mode );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_register_banner_mode' ) && ! function_exists( 'bb_admin_register_banner_mode' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_register_banner_mode()}.
	 *
	 * @deprecated Use bboss_admin_register_banner_mode() instead.
	 */
	function bb_admin_register_banner_mode() {
		return bboss_admin_register_banner_mode();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue the register banner assets when the banner will render.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return void
 */
function bboss_admin_register_banner_enqueue() {
	$mode = bboss_admin_register_banner_mode();

	if ( 'none' === $mode ) {
		return;
	}

	$min = bboss_core_get_minified_asset_suffix();

	wp_register_style(
		'bb-register-banner',
		bboss()->plugin_url . "bboss-core/admin/css/register-banner{$min}.css",
		array(),
		bboss_get_version()
	);

	// 'replace' swaps "{$suffix}.css" → "-rtl{$suffix}.css" on RTL sites,
	// matching the Grunt rtlcss/cssmin output naming (register-banner-rtl.css
	// / register-banner-rtl.min.css) — same pattern as bb-admin-settings.
	wp_style_add_data( 'bb-register-banner', 'rtl', 'replace' );
	if ( $min ) {
		wp_style_add_data( 'bb-register-banner', 'suffix', $min );
	}

	wp_enqueue_style( 'bb-register-banner' );

	// The register CTA + modal render in both pitch and notice modes
	// (matching the legacy Membership banner), so the JS loads for both.
	wp_enqueue_script(
		'bb-register-banner',
		bboss()->plugin_url . "bboss-core/admin/js/register-banner{$min}.js",
		array(),
		bboss_get_version(),
		true
	);

	wp_localize_script(
		'bb-register-banner',
		'bbRegBanner',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			// Platform's existing free-license Mothership issuance flow.
			'action'     => 'bb_get_free_license',
			'nonce'      => wp_create_nonce( 'bb_get_free_license' ),
			// Records registration so the notice mode persists across loads.
			'markAction' => 'bb_register_banner_mark_registered',
			'markNonce'  => wp_create_nonce( 'bb_register_banner_mark_registered' ),
			'i18n'       => array(
				'requiredFields' => __( 'Please fill in all fields.', 'buddyboss' ),
				'invalidEmail'   => __( 'Please enter a valid email address.', 'buddyboss' ),
				'genericError'   => __( 'Something went wrong. Please try again.', 'buddyboss' ),
			),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_register_banner_enqueue' ) && ! function_exists( 'bb_admin_register_banner_enqueue' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_register_banner_enqueue()}.
	 *
	 * @deprecated Use bboss_admin_register_banner_enqueue() instead.
	 */
	function bb_admin_register_banner_enqueue() {
		return bboss_admin_register_banner_enqueue();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_enqueue_scripts', 'bb_admin_register_banner_enqueue' );

/**
 * Render the register banner for the resolved mode.
 *
 * Called from the Settings 2.0 page markup, inside .bb-admin-settings-wrap
 * and before the React mount (#bb-admin-settings) so React never manages —
 * and can never clobber — this node.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return void
 */
function bboss_admin_render_register_banner() {
	$mode = bboss_admin_register_banner_mode();

	if ( 'none' === $mode ) {
		return;
	}

	$template = bboss()->plugin_dir . 'bboss-core/admin/templates/register-banner.php';
	if ( ! file_exists( $template ) ) {
		return;
	}

	// $mode is read by the template.
	include $template;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_render_register_banner' ) && ! function_exists( 'bb_admin_render_register_banner' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_render_register_banner()}.
	 *
	 * @deprecated Use bboss_admin_render_register_banner() instead.
	 */
	function bb_admin_render_register_banner() {
		return bboss_admin_render_register_banner();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX: record that the admin registered their email via the banner.
 *
 * Capability is checked before the nonce per project convention. The flag
 * only demotes the banner from 'pitch' to 'notice'; the banner disappears
 * entirely only on real license activation.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return void
 */
function bboss_admin_register_banner_ajax_mark_registered() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'buddyboss' ) ), 403 );
	}

	if ( ! check_ajax_referer( 'bb_register_banner_mark_registered', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed.', 'buddyboss' ) ), 400 );
	}

	update_option( 'bb_register_banner_registered', 1 );
	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_register_banner_ajax_mark_registered' ) && ! function_exists( 'bb_admin_register_banner_ajax_mark_registered' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_register_banner_ajax_mark_registered()}.
	 *
	 * @deprecated Use bboss_admin_register_banner_ajax_mark_registered() instead.
	 */
	function bb_admin_register_banner_ajax_mark_registered() {
		return bboss_admin_register_banner_ajax_mark_registered();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_register_banner_mark_registered' ), 'bb_admin_register_banner_ajax_mark_registered' );
