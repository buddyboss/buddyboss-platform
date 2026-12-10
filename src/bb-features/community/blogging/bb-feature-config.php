<?php
/**
 * Blogs feature configuration.
 *
 * Registers the free-tier "Blogs" feature (feature id `blogging`) with the
 * BuddyBoss Settings 2.0 feature registry. Auto-discovered by
 * BB_Feature_Autoloader via bb-features/community/blogging/bb-feature-config.php.
 *
 * NOTE: The feature id is `blogging`, NOT `blogs` — the `blogs` namespace is
 * owned by the BuddyPress multisite Sites component (bp-blogs).
 *
 * @since   BuddyBoss 3.2.0
 * @package BuddyBoss\Blogging
 */

defined( 'ABSPATH' ) || exit;

bb_register_feature(
	'blogging',
	array(
		'label'              => __( 'Blogs', 'buddyboss' ),
		'description'        => __( 'Manage your blog settings, such as author blocks, Bookmarking and member subscriptions.', 'buddyboss' ),
		'icon'               => array(
			'type'  => 'font',
			'class' => 'bb-icons-rl bb-icons-rl-book-open',
		),
		'license_tier'       => 'free',
		'category'           => 'community',
		'standalone'         => true,
		'settings_route'     => '/settings/blogging',
		'order'              => 155,
		'php_loader'         => function () {
			require_once __DIR__ . '/loader.php';
		},
		'is_active_callback' => function () {
			$active_features = bp_get_option( 'bb-active-features', array() );

			return ! empty( $active_features['blogging'] );
		},
	)
);

/**
 * Seed Blogs feature option defaults on activation.
 *
 * Stores each social link's default as a real option. The Settings 2.0 AJAX
 * handler also falls back to the field's per-key default for a missing
 * option, so a link added later (e.g. Copy Link) shows its default without
 * being seeded. Only missing options are written; existing values are never
 * overwritten.
 *
 * @since BuddyBoss 3.2.0
 * @since BuddyBoss [BBVERSION] Also seeds the Copy Link option.
 *
 * @param string $feature_id The activated feature ID.
 *
 * @return void
 */
function bb_blog_seed_default_options( $feature_id ) {
	if ( 'blogging' !== $feature_id ) {
		return;
	}

	// Single-source the platform keys + defaults from the shared helper. The
	// helper lives in admin/callbacks.php, which is not loaded in every context
	// this action can fire in, so fall back to the canonical list when absent.
	$platforms = function_exists( 'bb_blog_social_link_platforms' )
		? bb_blog_social_link_platforms()
		: array(
			'facebook' => 1,
			'linkedin' => 1,
			'x'        => 0,
			'whatsapp' => 0,
			'email'    => 0,
			'copy'     => 0,
		);

	$defaults = array();
	foreach ( $platforms as $platform => $platform_default ) {
		$defaults[ 'bb_blog_social_link_' . $platform ] = $platform_default;
	}

	foreach ( $defaults as $option_name => $default_value ) {
		if ( '__bb_blog_missing__' === bp_get_option( $option_name, '__bb_blog_missing__' ) ) {
			bp_update_option( $option_name, $default_value );
		}
	}
}
add_action( 'bb_feature_activated', 'bb_blog_seed_default_options' );

/**
 * Store the Social Link options a site with Blogs already active is missing.
 *
 * The activation seed only runs when Blogs is turned on, so a site that
 * activated Blogs before a link was added (e.g. Copy Link) has no option for
 * it, and every single post view looks the missing option up again. Called by
 * bp_version_updater() on a database version change. Only missing options are
 * stored, with their declared defaults; stored values are never changed, and
 * the BuddyBoss Theme share box option is left as it is.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return void
 */
function bb_blog_migration() {
	if ( ! function_exists( 'bb_feature_registry' ) || ! bb_feature_registry()->bb_is_feature_active( 'blogging' ) ) {
		return;
	}

	// Storing a default does not change what is shown, so do not sync it to the theme.
	$has_theme_sync = function_exists( 'bb_blog_theme_sync_in_progress' );
	$was_syncing    = $has_theme_sync && bb_blog_theme_sync_in_progress();
	if ( $has_theme_sync ) {
		bb_blog_theme_sync_in_progress( true );
	}

	bb_blog_seed_default_options( 'blogging' );

	if ( $has_theme_sync ) {
		bb_blog_theme_sync_in_progress( $was_syncing );
	}
}

// Admin settings registration (admin, AJAX, REST and WP-CLI contexts).
if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once __DIR__ . '/admin/settings.php';
}
