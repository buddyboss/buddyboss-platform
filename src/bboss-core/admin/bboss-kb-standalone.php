<?php
/**
 * Standalone Knowledge Base modal — asset resolver + enqueue helper.
 *
 * Lets any BuddyBoss admin surface (Membership, Courses, …) mount the shared
 * KB modal. Consumers call bboss_kb_enqueue_standalone() on their admin screens
 * and open it via window.bbKb.open({ rootCategory }). Per-product scope is
 * NOT stored here — it travels through open().
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.4.1
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve the standalone KB bundle asset descriptor.
 *
 * @since BuddyBoss 3.4.1
 *
 * @return array { url, path, version, deps }
 */
function bboss_kb_standalone_asset() {
	$build_path = bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/kb-standalone/build/index.js';
	$asset_php  = bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/kb-standalone/build/index.asset.php';

	$deps    = array( 'wp-element', 'bb-admin-common' );
	$version = defined( 'BBOSS_PLATFORM_VERSION' ) ? BBOSS_PLATFORM_VERSION : '0';
	if ( file_exists( $asset_php ) ) {
		$asset   = include $asset_php;
		$deps    = isset( $asset['dependencies'] ) ? $asset['dependencies'] : $deps;
		$version = isset( $asset['version'] ) ? $asset['version'] : $version;
	}

	return array(
		'url'     => bboss()->plugin_url . 'bboss-core/admin/bboss-settings/kb-standalone/build/index.js',
		'path'    => $build_path,
		'version' => $version,
		'deps'    => $deps,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_kb_standalone_asset' ) && ! function_exists( 'bb_kb_standalone_asset' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_kb_standalone_asset()}.
	 *
	 * @deprecated Use bboss_kb_standalone_asset() instead.
	 */
	function bb_kb_standalone_asset() {
		return bboss_kb_standalone_asset();
	}
}
// @bbwt-com-end compat-layer


/**
 * Enqueue the standalone KB bundle + its stylesheet, localize site-level
 * config, and set script translations. Admin-only, idempotent.
 *
 * @since BuddyBoss 3.4.1
 *
 * @param array $args Optional { logo_url }.
 * @return void
 */
function bboss_kb_enqueue_standalone( $args = array() ) {
	// Frontend guard + AJAX guard.
	if ( ! is_admin() || wp_doing_ajax() ) {
		return;
	}
	// Idempotent — the handle already registered/enqueued this request.
	if ( wp_script_is( 'bb-kb-standalone', 'enqueued' ) ) {
		return;
	}

	$asset = bboss_kb_standalone_asset();

	// Shared @bb/admin-common layer must be registered first (it is the external).
	// Normally bb_register_admin_common_assets() registers this handle at priority
	// 1 with the correct deps, so this block is a fallback. Read the real
	// dependency list from the common build manifest rather than under-declaring
	// it — a partial dep list would crash the modal on missing wp.i18n/wp.hooks.
	if ( ! wp_script_is( 'bb-admin-common', 'registered' ) && ! wp_script_is( 'bb-admin-common', 'enqueued' ) ) {
		$common_asset_php = bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/common/build/index.asset.php';
		$common_deps      = array( 'react', 'wp-element', 'wp-hooks', 'wp-html-entities', 'wp-i18n' );
		// Version from the common bundle's own manifest — the kb-standalone
		// bundle hash would not change when only the common bundle does,
		// leaving browsers on a stale cached common build.
		$common_version = $asset['version'];
		if ( file_exists( $common_asset_php ) ) {
			$common_asset = include $common_asset_php;
			if ( isset( $common_asset['dependencies'] ) ) {
				$common_deps = $common_asset['dependencies'];
			}
			if ( isset( $common_asset['version'] ) ) {
				$common_version = $common_asset['version'];
			}
		}
		wp_register_script(
			'bb-admin-common',
			bboss()->plugin_url . 'bboss-core/admin/bboss-settings/common/build/index.js',
			$common_deps,
			$common_version,
			true
		);

		// Same translations the priority-1 registration attaches (bboss-admin-common-assets.php).
		if ( function_exists( 'bboss_admin_set_script_translations' ) ) {
			bboss_admin_set_script_translations( 'bb-admin-common' );
		}
	}

	wp_enqueue_script( 'bb-kb-standalone', $asset['url'], $asset['deps'], $asset['version'], true );

	// KB styles (common build) + RTL. The Membership/Courses admin does not load
	// Settings 2.0 CSS, so the modal needs its stylesheet explicitly. Bake the
	// .min suffix into the URL like bboss-admin-settings-page.php does — WordPress
	// only uses the 'suffix' data to compute the -rtl variant, so 'replace'
	// swaps "{$suffix}.css" → "-rtl{$suffix}.css", matching the build output
	// (common-rtl.css / common-rtl.min.css).
	$min = bboss_core_get_minified_asset_suffix();
	wp_register_style(
		'bb-kb-standalone',
		bboss()->plugin_url . "bboss-core/admin/bboss-settings/common/build/styles/common{$min}.css",
		array(),
		$asset['version']
	);
	wp_style_add_data( 'bb-kb-standalone', 'rtl', 'replace' );
	if ( $min ) {
		wp_style_add_data( 'bb-kb-standalone', 'suffix', $min );
	}
	wp_enqueue_style( 'bb-kb-standalone' );

	// Icon font used by the modal close button (bb-icons-rl-x).
	if ( wp_style_is( 'bb-icons-rl-css', 'registered' ) ) {
		wp_enqueue_style( 'bb-icons-rl-css' );
	}

	// Translations so the modal strings render in the site locale.
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'bb-kb-standalone', 'buddyboss' );
	}

	// Site-level config — identical for every consumer (H3: namespace-correct).
	$namespace = function_exists( 'bboss_rest_namespace' ) && function_exists( 'bboss_rest_version' )
		? bboss_rest_namespace() . '/' . bboss_rest_version()
		: 'bb/v1';
	$logo_url  = isset( $args['logo_url'] ) ? $args['logo_url'] : '';

	wp_localize_script(
		'bb-kb-standalone',
		'bbKb',
		array(
			'apiUrl'  => esc_url_raw( rest_url( $namespace . '/' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'logoUrl' => esc_url_raw( $logo_url ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_kb_enqueue_standalone' ) && ! function_exists( 'bb_kb_enqueue_standalone' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_kb_enqueue_standalone()}.
	 *
	 * @deprecated Use bboss_kb_enqueue_standalone() instead.
	 */
	function bb_kb_enqueue_standalone( $args = array() ) {
		return bboss_kb_enqueue_standalone( $args );
	}
}
// @bbwt-com-end compat-layer

