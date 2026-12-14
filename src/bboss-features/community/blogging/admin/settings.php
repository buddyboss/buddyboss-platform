<?php
/**
 * Blogs feature admin settings registration.
 *
 * Registers the "Blog Settings" side panel with the Page Settings
 * section for the `blogging` feature.
 *
 * @since   BuddyBoss 3.2.0
 * @package BuddyBoss\Blogging
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/callbacks.php';

// @bbwt-com-start paid-extras
// Member Blogging add-on state resolution + install/activate AJAX handlers for
// the "Member Blogs" upsell panel registered below. Loaded unconditionally so
// the AJAX actions exist even on requests where the panel itself is not built.
require_once __DIR__ . '/member-blogs-addon.php';
// @bbwt-com-end paid-extras

// @bbwt-com-start pro-gates
/**
 * Whether the active BuddyBoss Platform Pro is too old to power the blog
 * Bookmarking / Subscriptions features registered on this screen.
 *
 * Both toggles are provided by Pro's blog module, which ships in the version
 * returned by bboss_pro_blog_version(). When an older Pro is active it never
 * unlocks the fields, so they would sit as silent "UPGRADE LAUNCH" placeholders —
 * indistinguishable from Pro not being installed at all. This gate lets the
 * screen surface a version notice (and disable the toggles) so the admin knows
 * Pro simply needs updating.
 *
 * Returns false when Pro is not active: the fields then render as the normal
 * upsell, which is the correct state (there is nothing to "update").
 *
 * @since BuddyBoss 3.2.0
 *
 * @return bool True when Pro is active but older than the required version.
 */
function bboss_blog_is_pro_outdated_for_settings() {
	return function_exists( 'bb_platform_pro' )
		&& function_exists( 'bboss_pro_blog_version' )
		&& version_compare( bb_platform_pro()->version, bboss_pro_blog_version(), '<' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_is_pro_outdated_for_settings' ) && ! function_exists( 'bb_blog_is_pro_outdated_for_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_is_pro_outdated_for_settings()}.
	 *
	 * @deprecated Use bboss_blog_is_pro_outdated_for_settings() instead.
	 */
	function bb_blog_is_pro_outdated_for_settings() {
		return bboss_blog_is_pro_outdated_for_settings();
	}
}
// @bbwt-com-end compat-layer


/**
 * Build the "update Pro" version-compat notice field for the Blogs settings.
 *
 * Shared between the Post Settings panel (where the Bookmarking / Subscriptions
 * toggles live) and the Member Blogs panel so the same message appears on both
 * blogging sub-pages. Each caller passes a unique field name — the feature
 * registry enforces globally-unique field names — and its own display order.
 *
 * @since BuddyBoss 3.2.0
 *
 * @param string $name  Unique field name.
 * @param int    $order Display order within its section.
 *
 * @return array Field registration arguments.
 */
function bboss_blog_get_version_compat_notice_field( $name, $order ) {
	return array(
		'name'              => $name,
		'label'             => '',
		'type'              => 'notice',
		'notice_type'       => 'warning',
		'description'       => sprintf(
			/* translators: %s: required BuddyBoss Platform Pro version, e.g. 3.1.0. */
			__( 'Blog Bookmarking and Subscriptions require BuddyBoss Platform Pro %s or later. Please update BuddyBoss Platform Pro to use these features.', 'buddyboss' ),
			function_exists( 'bboss_pro_blog_version' ) ? bboss_pro_blog_version() : '3.1.0'
		),
		'sanitize_callback' => '__return_empty_string',
		'order'             => $order,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_get_version_compat_notice_field' ) && ! function_exists( 'bb_blog_get_version_compat_notice_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_get_version_compat_notice_field()}.
	 *
	 * @deprecated Use bboss_blog_get_version_compat_notice_field() instead.
	 */
	function bb_blog_get_version_compat_notice_field( $name, $order ) {
		return bboss_blog_get_version_compat_notice_field( $name, $order );
	}
}
// @bbwt-com-end compat-layer

// @bbwt-com-end pro-gates

/**
 * Register Blogs feature side panels, sections and fields.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return void
 */
function bboss_blogging_register_admin_settings() {

	// Side panel: Blog Settings.
	bboss_register_side_panel(
		'blogging',
		'blog_settings',
		array(
			'title'      => __( 'Blog Settings', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-gear-six',
			),
			'order'      => 10,
			'is_default' => true,
		)
	);

	// @bbwt-com-start pro-gates
	// Section: Post Settings.
	//
	// The two fields (Bookmarking, Subscriptions) are registered pro_only —
	// their behaviour is provided by BuddyBoss Platform Pro's blog module.
	// Without Pro they render as locked "UPGRADE LAUNCH" placeholders; Pro flips
	// them live via the `bb_admin_settings_format_field_data` filter when the
	// license is valid (see BB_Blog's settings enrichment).
	bboss_register_feature_section(
		'blogging',
		'blog_settings',
		'post_settings',
		array(
			'title'    => __( 'Post Settings', 'buddyboss' ),
			'help_url' => '648796',
			'order'    => 10,
		)
	);

	// When Pro is active but too old to power Bookmarking / Subscriptions, show a
	// version notice above the two toggles and disable them. The blog module that
	// unlocks these fields ships in bb_pro_blog_version(); an older Pro leaves
	// them locked, so the notice explains that Pro needs updating.
	$bb_blog_pro_outdated = bboss_blog_is_pro_outdated_for_settings();

	if ( $bb_blog_pro_outdated ) {
		bboss_register_feature_field(
			'blogging',
			'blog_settings',
			'post_settings',
			bboss_blog_get_version_compat_notice_field( 'bb_blog_version_compat_notice', 5 )
		);
	}

	// Field: Bookmarking (Pro).
	bboss_register_feature_field(
		'blogging',
		'blog_settings',
		'post_settings',
		array(
			'name'        => 'bb_blog_enable_bookmarking',
			'label'       => __( 'Bookmarking', 'buddyboss' ),
			'type'        => 'toggle',
			'description' => __( 'Allow users to bookmark blog posts', 'buddyboss' ),
			'default'     => 0,
			'pro_only'    => true,
			'disabled'    => $bb_blog_pro_outdated,
			'order'       => 10,
		)
	);

	// Field: Subscriptions (Pro).
	bboss_register_feature_field(
		'blogging',
		'blog_settings',
		'post_settings',
		array(
			'name'        => 'bb_blog_enable_subscriptions',
			'label'       => __( 'Subscriptions', 'buddyboss' ),
			'type'        => 'toggle',
			'description' => __( 'Allow users to subscribe to blog post categories', 'buddyboss' ),
			'default'     => 0,
			'pro_only'    => true,
			'disabled'    => $bb_blog_pro_outdated,
			'order'       => 20,
		)
	);
	// @bbwt-com-end pro-gates

	// Section: Page Settings.
	bboss_register_feature_section(
		'blogging',
		'blog_settings',
		'page_settings',
		array(
			'title'    => __( 'Page Settings', 'buddyboss' ),
			'help_url' => '648801',
			'order'    => 20,
		)
	);

	// Page Settings render only via the BuddyBoss Theme or ReadyLaunch blog
	// templates — without either, the fields are disabled behind a notice.
	$bb_blog_page_settings_available = bboss_blog_page_settings_is_available();

	if ( ! $bb_blog_page_settings_available ) {
		bboss_register_feature_field(
			'blogging',
			'blog_settings',
			'page_settings',
			array(
				'name'              => 'bb_blog_page_settings_notice',
				'label'             => '',
				'type'              => 'notice',
				'notice_type'       => 'info',
				'description'       => __( 'The Blog Page Settings are only available when the BuddyBoss Theme or ReadyLaunch is selected.', 'buddyboss' ),
				'sanitize_callback' => '__return_empty_string',
				'order'             => 5,
			)
		);
	}

	// Field: Social Links.
	//
	// The platform keys and their defaults are single-sourced from
	// bb_blog_social_link_platforms() so they cannot drift from the sanitize
	// callback, the activation seed, or the front-end share links. The helper
	// (admin/callbacks.php) is loaded before this runs, but guard anyway and
	// fall back to the canonical list. Labels are UI strings owned by this
	// field registration and are looked up per key.
	$bb_blog_social_defaults = function_exists( 'bboss_blog_social_link_platforms' )
		? bboss_blog_social_link_platforms()
		: array(
			'facebook' => 1,
			'linkedin' => 1,
			'x'        => 0,
			'whatsapp' => 0,
			'email'    => 0,
		);

	$bb_blog_social_labels = array(
		'facebook' => __( 'Facebook', 'buddyboss' ),
		'linkedin' => __( 'Linkedin', 'buddyboss' ),
		'x'        => __( 'X', 'buddyboss' ),
		'whatsapp' => __( 'Whatsapp', 'buddyboss' ),
		'email'    => __( 'Email', 'buddyboss' ),
	);

	$bb_blog_social_options = array();
	foreach ( $bb_blog_social_defaults as $bb_blog_platform => $bb_blog_platform_default ) {
		$bb_blog_social_options[] = array(
			'label' => isset( $bb_blog_social_labels[ $bb_blog_platform ] ) ? $bb_blog_social_labels[ $bb_blog_platform ] : $bb_blog_platform,
			'value' => $bb_blog_platform,
		);
	}

	bboss_register_feature_field(
		'blogging',
		'blog_settings',
		'page_settings',
		array(
			'name'              => 'bb_blog_social_links',
			'label'             => __( 'Social Links', 'buddyboss' ),
			'type'              => 'toggle_list',
			'options'           => $bb_blog_social_options,
			'default'           => $bb_blog_social_defaults,
			'option_prefix'     => 'bb_blog_social_link_',
			'sanitize_callback' => 'bboss_blog_sanitize_social_links',
			'disabled'          => ! $bb_blog_page_settings_available,
			'order'             => 10,
		)
	);

	// Field: Related Posts.
	bboss_register_feature_field(
		'blogging',
		'blog_settings',
		'page_settings',
		array(
			'name'        => 'bb_blog_related_posts',
			'label'       => __( 'Related Posts', 'buddyboss' ),
			'type'        => 'toggle',
			'description' => __( 'Enable related posts at the bottom of blog posts', 'buddyboss' ),
			'default'     => 1,
			'disabled'    => ! $bb_blog_page_settings_available,
			'order'       => 20,
		)
	);

	// Field: Author Bio.
	bboss_register_feature_field(
		'blogging',
		'blog_settings',
		'page_settings',
		array(
			'name'        => 'bb_blog_author_bio',
			'label'       => __( 'Author Bio', 'buddyboss' ),
			'type'        => 'toggle',
			'description' => __( 'Enable the Author Bio box at the bottom of blog posts', 'buddyboss' ),
			'default'     => 1,
			'disabled'    => ! $bb_blog_page_settings_available,
			'order'       => 30,
		)
	);

	// @bbwt-com-start paid-extras
	// Member Blogs upsell panel — registered only when the Member Blogging
	// add-on is NOT active. When the add-on is present it registers the real
	// "Member Blogs" panel (or its own enable/locked gate) on the later
	// `bb_after_register_features` hook, so this placeholder is skipped. This
	// keeps the "Member Blogs" tab visible for discovery/upsell even on sites
	// that have not installed the Scale add-on.
	if ( ! defined( 'BB_MEMBER_BLOG_VERSION' ) ) {
		bboss_register_side_panel(
			'blogging',
			'member_blogs',
			array(
				'title' => __( 'Member Blogs', 'buddyboss' ),
				'icon'  => array(
					'type'  => 'font',
					'class' => 'bb-icons-rl bb-icons-rl-newspaper',
				),
				'order' => 20,
			)
		);

		bboss_register_feature_section(
			'blogging',
			'member_blogs',
			'member_blogs',
			array(
				'title' => __( 'Member Blogs', 'buddyboss' ),
				'order' => 10,
			)
		);

		// The add-on's constant is undefined here, so the plugin is either not
		// installed, installed-but-inactive, or active on a build too old to
		// register its own settings. Which of those it is — and whether the
		// license even permits an install — is resolved lazily by
		// bb_member_blogging_format_upsell_field_data() on the
		// `bb_admin_settings_format_field_data` filter, so the license/plan
		// lookup (a potentially blocking remote call) stays off this
		// registration path, which runs on every admin request.
		//
		// The values below are the safe fallback for the case where that filter
		// never runs: the Plus upsell, which is correct for any site that
		// cannot install the add-on.
		//
		// Builds without pricing links (the wordpress.org edition) leave the
		// fallback URL empty, so the card renders no button.
		$member_blogs_upgrade_url = '';
		// @bbwt-com-start pro-field-upgrade-links
		$member_blogs_upgrade_url = 'https://www.buddyboss.com/pricing/';
		// @bbwt-com-end pro-field-upgrade-links
		bboss_register_feature_field(
			'blogging',
			'member_blogs',
			'member_blogs',
			array(
				'name'                    => 'bb_member_blogging_upsell',
				'label'                   => '',
				'type'                    => 'empty_state',
				'icon'                    => 'bb-icons-rl bb-icons-rl-newspaper',
				'empty_state_title'       => __( 'Member Blogging', 'buddyboss' ),
				'empty_state_description' => __( 'Allow your community members to contribute by creating blogs for your site via the frontend blog creator form. Available with the Member Blogging add-on on the Plus plan.', 'buddyboss' ),
				'button_label'            => __( 'Upgrade to Scale', 'buddyboss' ),
				// Fallback only. With `upgrade_from_catalog` on, the AJAX formatter
				// replaces this with the campaign-tagged URL from the field-upgrades
				// catalog when it holds an entry for this panel, so marketing can retarget
				// the link from S3 without a plugin release.
				'button_url'              => $member_blogs_upgrade_url,
				'upgrade_from_catalog'    => true,
				'button_target'           => '_blank',
				'sanitize_callback'       => '__return_empty_string',
				'order'                   => 10,
			)
		);
	}
	// @bbwt-com-end paid-extras

	/**
	 * Fires after the Blogs feature settings fields are registered.
	 *
	 * Extensions hook here to attach additional side panels, sections and
	 * fields to the Blogs feature.
	 *
	 * @since BuddyBoss 3.2.0
	 */
	do_action( 'bb_blogging_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blogging_register_admin_settings' ) && ! function_exists( 'bb_blogging_register_admin_settings' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blogging_register_admin_settings()}.
	 *
	 * @deprecated Use bboss_blogging_register_admin_settings() instead.
	 */
	function bb_blogging_register_admin_settings() {
		return bboss_blogging_register_admin_settings();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_register_features', 'bb_blogging_register_admin_settings', 20 );
