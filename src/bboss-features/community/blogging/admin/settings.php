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

// Member Blogging add-on state resolution + install/activate AJAX handlers for
// the "Member Blogs" upsell panel registered below. Loaded unconditionally so
// the AJAX actions exist even on requests where the panel itself is not built.
require_once __DIR__ . '/member-blogs-addon.php';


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
			'title'      => __( 'Blog Settings', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-gear-six',
			),
			'order'      => 10,
			'is_default' => true,
		)
	);


	// Section: Page Settings.
	bboss_register_feature_section(
		'blogging',
		'blog_settings',
		'page_settings',
		array(
			'title'    => __( 'Page Settings', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
				'description'       => __( 'The Blog Page Settings are only available when the BuddyBoss Theme or ReadyLaunch is selected.', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
		'facebook' => __( 'Facebook', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'linkedin' => __( 'Linkedin', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'x'        => __( 'X', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'whatsapp' => __( 'Whatsapp', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'email'    => __( 'Email', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'             => __( 'Social Links', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'       => __( 'Related Posts', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'        => 'toggle',
			'description' => __( 'Enable related posts at the bottom of blog posts', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
			'label'       => __( 'Author Bio', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'        => 'toggle',
			'description' => __( 'Enable the Author Bio box at the bottom of blog posts', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'     => 1,
			'disabled'    => ! $bb_blog_page_settings_available,
			'order'       => 30,
		)
	);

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
				'title' => __( 'Member Blogs', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
				'title' => __( 'Member Blogs', 'buddyboss-community-social-network-groups-forums-messaging' ),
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
		bboss_register_feature_field(
			'blogging',
			'member_blogs',
			'member_blogs',
			array(
				'name'                    => 'bb_member_blogging_upsell',
				'label'                   => '',
				'type'                    => 'empty_state',
				'icon'                    => 'bb-icons-rl bb-icons-rl-newspaper',
				'empty_state_title'       => __( 'Member Blogging', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'empty_state_description' => __( 'Allow your community members to contribute by creating blogs for your site via the frontend blog creator form. Available with the Member Blogging add-on on the Plus plan.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'button_label'            => __( 'Upgrade to Scale', 'buddyboss-community-social-network-groups-forums-messaging' ),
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

	/**
	 * Fires after the Blogs feature settings fields are registered.
	 *
	 * Platform Pro and the Member Blogging add-on hook here to attach
	 * additional side panels, sections and fields to the Blogs feature.
	 *
	 * @since BuddyBoss 3.2.0
	 */
	do_action( 'bb_blogging_after_register_settings_fields' );
}
add_action( 'bb_register_features', 'bboss_blogging_register_admin_settings', 20 );
