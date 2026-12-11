<?php
/**
 * Shared admin-common layer asset registration.
 *
 * Registers the `bb-admin-common` script handle (exposes window.bbAdminCommon)
 * and the `bb-admin-common-style` style handle. App pages enqueue these as
 * dependencies so the layer ships once across all admin React apps.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the shared admin-common script + style handles.
 *
 * Reads the generated index.asset.php to pick up the version hash and
 * dependency list from @wordpress/dependency-extraction-webpack-plugin.
 * Consumer pages (e.g. the Integrations page) enqueue these handles so the
 * layer ships once and is never duplicated across bundles.
 *
 * @since BuddyBoss 3.1.0
 *
 * @return void
 */
function bboss_register_admin_common_assets() {
	$build_dir = bboss()->plugin_dir . 'bboss-core/admin/bboss-settings/common/build';
	$build_url = bboss()->plugin_url . 'bboss-core/admin/bboss-settings/common/build';

	$asset_file = $build_dir . '/index.asset.php';
	$asset      = file_exists( $asset_file )
		? require $asset_file
		: array(
			'dependencies' => array(),
			'version'      => '0',
		);

	$deps = $asset['dependencies'];

	wp_register_script(
		'bb-admin-common',
		$build_url . '/index.js',
		$deps,
		$asset['version'],
		true
	);
	bboss_admin_set_script_translations( 'bb-admin-common' );

	if ( file_exists( $build_dir . '/styles/common.css' ) ) {
		wp_register_style(
			'bb-admin-common-style',
			$build_url . '/styles/common.css',
			array(),
			$asset['version']
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_register_admin_common_assets' ) && ! function_exists( 'bb_register_admin_common_assets' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_register_admin_common_assets()}.
	 *
	 * @deprecated Use bboss_register_admin_common_assets() instead.
	 */
	function bb_register_admin_common_assets() {
		return bboss_register_admin_common_assets();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_enqueue_scripts', 'bb_register_admin_common_assets', 1 );
