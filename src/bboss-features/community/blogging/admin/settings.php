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
			'title'      => __( 'Blog Settings', 'buddyboss-community-social-network-groups-forums' ),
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
			'title'    => __( 'Page Settings', 'buddyboss-community-social-network-groups-forums' ),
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
				'description'       => __( 'The Blog Page Settings are only available when the BuddyBoss Theme or ReadyLaunch is selected.', 'buddyboss-community-social-network-groups-forums' ),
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
		'facebook' => __( 'Facebook', 'buddyboss-community-social-network-groups-forums' ),
		'linkedin' => __( 'Linkedin', 'buddyboss-community-social-network-groups-forums' ),
		'x'        => __( 'X', 'buddyboss-community-social-network-groups-forums' ),
		'whatsapp' => __( 'Whatsapp', 'buddyboss-community-social-network-groups-forums' ),
		'email'    => __( 'Email', 'buddyboss-community-social-network-groups-forums' ),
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
			'label'             => __( 'Social Links', 'buddyboss-community-social-network-groups-forums' ),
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
			'label'       => __( 'Related Posts', 'buddyboss-community-social-network-groups-forums' ),
			'type'        => 'toggle',
			'description' => __( 'Enable related posts at the bottom of blog posts', 'buddyboss-community-social-network-groups-forums' ),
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
			'label'       => __( 'Author Bio', 'buddyboss-community-social-network-groups-forums' ),
			'type'        => 'toggle',
			'description' => __( 'Enable the Author Bio box at the bottom of blog posts', 'buddyboss-community-social-network-groups-forums' ),
			'default'     => 1,
			'disabled'    => ! $bb_blog_page_settings_available,
			'order'       => 30,
		)
	);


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
add_action( 'bb_register_features', 'bboss_blogging_register_admin_settings', 20 );
