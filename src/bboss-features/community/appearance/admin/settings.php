<?php
/**
 * BuddyBoss Admin Settings — Appearance Feature Settings Registration.
 *
 * Registers the Appearance feature's Settings 2.0 hierarchy:
 * Feature → Side Panels → Sections → Fields
 *
 * Three Platform-owned panels are registered here: General, Branding, Menus.
 * The Site SEO panel shell is registered in Phase 4 (Sharing plugin hook).
 *
 * Conditional visibility for Branding / Menus panels (hide when Site Layout is
 * "WordPress Theme") is wired up in Phase 5 via a registry-level `conditional`
 * arg. Until then the panels are always visible in the side nav.
 *
 * @package BuddyBoss\Features\Community\Appearance
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/callbacks.php';
require_once __DIR__ . '/pages-panel.php';


/**
 * Register Appearance feature settings in the Feature Registry.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_appearance_settings() {

	// Batch-prime the WP object cache for every bb_rl_* option this function
	// reads below — one IN-list query beats 13 individual SELECT cache-miss
	// round-trips. Guarded on `function_exists()` because `wp_prime_option_caches()`
	// ships in WP 6.4 and BuddyBoss supports 6.0+.
	if ( function_exists( 'wp_prime_option_caches' ) ) {
		wp_prime_option_caches(
			array(
				'blogname',
				'bb_rl_enabled',
				'bb_rl_enabled_pages',
				'bb_rl_activity_sidebars',
				'bb_rl_member_profile_sidebars',
				'bb_rl_groups_sidebars',
				'bb_rl_theme_mode',
				'bb_rl_light_logo',
				'bb_rl_dark_logo',
				'bb_rl_color_light',
				'bb_rl_color_dark',
				'bb_rl_header_menu',
				'bb_rl_side_menu',
				'bb_rl_custom_links',
			)
		);
	}

	// =========================================================================
	// SIDE PANEL: GENERAL (always visible)
	// =========================================================================
	bboss_register_side_panel(
		'appearance',
		'general',
		array(
			'title'      => __( 'General', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-toggle-right',
			),
			'order'      => 10,
			'is_default' => true,
		)
	);

	// =========================================================================
	// SIDE PANEL: BRANDING (visible only when Site Layout = ReadyLaunch)
	// =========================================================================
	bboss_register_side_panel(
		'appearance',
		'branding',
		array(
			'title'       => __( 'Branding', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'        => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-palette',
			),
			'order'       => 20,
			'conditional' => array(
				'field' => 'bb_rl_enabled',
				'value' => true,
			),
		)
	);

	// =========================================================================
	// SIDE PANEL: MENUS (visible only when Site Layout = ReadyLaunch)
	// =========================================================================
	bboss_register_side_panel(
		'appearance',
		'menus',
		array(
			'title'       => __( 'Menus', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'        => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-list-bullets',
			),
			'order'       => 30,
			'conditional' => array(
				'field' => 'bb_rl_enabled',
				'value' => true,
			),
		)
	);

	// =========================================================================
	// SIDE PANEL: PAGES (always visible — directory & registration page mapping)
	// =========================================================================
	// Divider lives on this panel (not on Site SEO) to visually separate the
	// page-mapping / SEO group from the ReadyLaunch-scoped panels above
	// (General / Branding / Menus) per Figma.
	bboss_register_side_panel(
		'appearance',
		'pages',
		array(
			'title'   => __( 'Pages', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'    => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-file-text',
			),
			'order'   => 40,
			'divider' => true,
		)
	);


	// =========================================================================
	// GENERAL → SECTION: Site Name
	// =========================================================================
	// NOTE: Section `help_url` values are the BuddyBoss knowledge-base article
	// IDs used by the retired legacy ReadyLaunch admin (see the deleted
	// `ReadyLaunchSettings.js`'s `handleHelpClick('459xxx')` call sites).
	// Preserved verbatim so the `?` help icon links to the same KB article the
	// customer is used to.
	bboss_register_feature_section(
		'appearance',
		'general',
		'site_name',
		array(
			'title'    => __( 'Site Name', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'    => 10,
			'help_url' => '637134',
		)
	);

	bboss_register_feature_field(
		'appearance',
		'general',
		'site_name',
		array(
			'name'              => 'blogname',
			'label'             => __( 'Site Name', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'text',
			'label_description' => __( 'Displays in the browser title, search engine results and site header.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'description'       => __( 'This matches the WordPress Site Title. Updating it here will update it site-wide.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'           => get_option( 'blogname', '' ),
			'sanitize_callback' => 'sanitize_text_field',
			'field_class'       => 'bb-admin-settings-form__field--custom-full-width',
			'order'             => 10,
		)
	);

	// =========================================================================
	// GENERAL → SECTION: Site Layout
	// =========================================================================
	bboss_register_feature_section(
		'appearance',
		'general',
		'site_layout',
		array(
			'title'    => __( 'Site Layout', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'    => 20,
			'help_url' => '637133',
		)
	);

	// NOTE: Rendered as a dropdown (type=select) to match Figma. Option values are
	// strings "1"/"0" because SelectControl compares via String(value). The
	// `bb_appearance_sanitize_layout` callback coerces back to boolean so the
	// `bb_rl_enabled` option stays a bool end-to-end and `bb_is_readylaunch_enabled()`
	// keeps working unchanged.
	bboss_register_feature_field(
		'appearance',
		'general',
		'site_layout',
		array(
			'name'                => 'bb_rl_enabled',
			'label'               => __( 'Layout', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'                => 'select',
			'label_description'   => __( 'Choose between ReadyLaunch or WordPress Theme', 'buddyboss-community-social-network-groups-forums-messaging' ),
			// Fallback description used when `option_descriptions` doesn't
			// cover the current value — kept for backward compat with the
			// ReadyLaunch default.
			'description'         => __( 'ReadyLaunch overrides your theme\'s styles on BuddyBoss pages.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'options'             => array(
				array(
					'label' => __( 'ReadyLaunch', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => '1',
				),
				array(
					'label' => __( 'WordPress Theme', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => '0',
				),
			),
			// Per-option descriptions — swap live as the user changes the
			// dropdown. SettingsForm keys into this map by the current value
			// string so option labels and values must match verbatim.
			'option_descriptions' => array(
				'1' => __( 'ReadyLaunch overrides your theme\'s styles on BuddyBoss pages.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'0' => __( 'BuddyBoss pages will use your active theme\'s templates. Any templates not overridden will fall back to the platform default layouts.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'default'             => bboss_get_option( 'bb_rl_enabled', false ) ? '1' : '0',
			'sanitize_callback'   => 'bboss_appearance_sanitize_layout',
			'field_class'         => 'bb-admin-settings-form__field--custom-full-width',
			'order'               => 10,
		)
	);

	// =========================================================================
	// GENERAL → SECTION: Template Pages (ReadyLaunch-only content)
	// =========================================================================
	bboss_register_feature_section(
		'appearance',
		'general',
		'template_pages',
		array(
			'title'       => __( 'Template Pages', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'       => 30,
			'help_url'    => '637139',
			'conditional' => array(
				'field' => 'bb_rl_enabled',
				'value' => true,
			),
		)
	);

	// Same default as the front end (BB_Readylaunch::bb_rl_is_page_enabled_for_integration() treats a
	// never-saved option as off): showing Registration ON here would claim a template the site does not use.
	$enabled_pages_default = bboss_get_option(
		'bb_rl_enabled_pages',
		array(
			'registration' => false,
			'courses'      => false,
			'blog'         => false,
		)
	);

	// Build Template Pages options dynamically — only show options whose backing
	// integration is active (matches legacy `class-bboss-admin-tab.php` localize logic).
	$template_page_options = array();

	if ( function_exists( 'bboss_enable_site_registration' ) && bboss_enable_site_registration() && function_exists( 'bboss_allow_custom_registration' ) && ! bboss_allow_custom_registration() ) {
		$template_page_options[] = array(
			'label' => __( 'Login & Registration', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'registration',
		);
	}

	// Use the singleton accessor: `new BB_Readylaunch()` bypasses the singleton
	// guard and runs the constructor a second time, which re-registers
	// `login_header` / `login_footer` / `login_form` hooks and duplicates
	// the wp-login.php UI (PROD-9859).
	if ( class_exists( 'BBoss_Readylaunch' ) ) {
		$readylaunch_helper = BBoss_Readylaunch::instance();
		if ( $readylaunch_helper && method_exists( $readylaunch_helper, 'bb_is_sidebar_enabled_for_courses' ) && $readylaunch_helper->bb_is_sidebar_enabled_for_courses() ) {
			$template_page_options[] = array(
				'label' => __( 'Courses', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'value' => 'courses',
			);
		}
	}

	// Gated like the sibling options above: only offer the Blog template page
	// when the Blogs feature is active (registration/courses are each gated on
	// their own backing feature, so Blog must be too).
	if ( function_exists( 'bboss_is_active' ) && bboss_is_active( 'blogging' ) ) {
		$template_page_options[] = array(
			'label' => __( 'Blog', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'blog',
		);
	}

	if ( ! empty( $template_page_options ) ) {
		bboss_register_feature_field(
			'appearance',
			'general',
			'template_pages',
			array(
				'name'              => 'bb_rl_enabled_pages',
				'label'             => __( 'Enable Pages', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'type'              => 'toggle_list',
				'label_description' => __( 'Enable pages that should have styles from the template.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'options'           => $template_page_options,
				'default'           => $enabled_pages_default,
				'sanitize_callback' => 'bboss_appearance_sanitize_enabled_pages',
				'order'             => 10,
			)
		);
	} else {
		// No active integration offers a template page — render an empty-state
		// card so the section never appears as a blank header/body.
		bboss_register_feature_field(
			'appearance',
			'general',
			'template_pages',
			array(
				'name'                    => 'bb_rl_enabled_pages_empty',
				'label'                   => '',
				'type'                    => 'empty_state',
				'icon'                    => 'bb-icons-rl bb-icons-rl-warning-circle',
				'empty_state_title'       => __( 'No template pages available', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'empty_state_description' => __( 'Template pages appear here once features like Login & Registration, Courses, or other compatible modules are enabled.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'sanitize_callback'       => '__return_empty_string',
				'order'                   => 10,
			)
		);
	}

	// =========================================================================
	// GENERAL → SECTION: Template Sidebar Widgets
	// =========================================================================
	bboss_register_feature_section(
		'appearance',
		'general',
		'template_sidebars',
		array(
			'title'       => __( 'Template Sidebar Widgets', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'       => 40,
			'help_url'    => '637141',
			'conditional' => array(
				'field' => 'bb_rl_enabled',
				'value' => true,
			),
		)
	);

	// Activity Feed widgets — only register when the Activity component is active
	// (matches legacy `ReadyLaunchSettings.js` BP_ADMIN.components.activity guard).
	//
	// The plain unlinked copy is registered here; the inline anchor tag is
	// injected at AJAX format time in `bb_appearance_build_sidebar_description()`
	// because BP component globals (members slug, groups table_name, loggedin
	// user) aren't populated yet at `bb_register_features` (`bp_loaded@5`).
	if ( bboss_is_active( 'activity' ) ) {
		bboss_register_feature_field(
			'appearance',
			'general',
			'template_sidebars',
			array(
				'name'              => 'bb_rl_activity_sidebars',
				'label'             => __( 'Activity Feed', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'type'              => 'toggle_list',
				'label_description' => bboss_appearance_render_sidebar_description( 'bb_rl_activity_sidebars' ),
				'options'           => array(
					array(
						'label' => __( 'Complete Profile', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'complete_profile',
					),
					array(
						'label' => __( 'Latest Updates', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'latest_updates',
					),
					array(
						'label' => __( 'Recent Blog Posts', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'recent_blog_posts',
					),
					array(
						'label' => __( 'Active Members', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'active_members',
					),
				),
				'default'           => bboss_get_option(
					'bb_rl_activity_sidebars',
					array(
						'complete_profile'  => true,
						'latest_updates'    => true,
						'recent_blog_posts' => true,
						'active_members'    => true,
					)
				),
				'sanitize_callback' => 'bboss_appearance_sanitize_sidebar_map',
				'order'             => 10,
			)
		);
	}

	// Member Profile widgets — build option list dynamically so Connections / My
	// Network only appear when their underlying components/features are active
	// (matches legacy `ReadyLaunchSettings.js` BP_ADMIN.components.friends and
	// bp_enable_activity_follow guards). Inline link injected at AJAX format
	// time — see the Activity Feed block above.
	$member_profile_options = array(
		array(
			'label' => __( 'Complete Profile', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'complete_profile',
		),
	);

	if ( bboss_is_active( 'friends' ) ) {
		$member_profile_options[] = array(
			'label' => __( 'Connections', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'connections',
		);
	}

	if ( bboss_is_active( 'activity' ) && function_exists( 'bboss_is_activity_follow_active' ) && bboss_is_activity_follow_active() ) {
		$member_profile_options[] = array(
			'label' => __( 'My Network (Follow, Followers)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'my_network',
		);
	}

	bboss_register_feature_field(
		'appearance',
		'general',
		'template_sidebars',
		array(
			'name'              => 'bb_rl_member_profile_sidebars',
			'label'             => __( 'Member Profile', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'toggle_list',
			'label_description' => bboss_appearance_render_sidebar_description( 'bb_rl_member_profile_sidebars' ),
			'options'           => $member_profile_options,
			'default'           => bboss_get_option(
				'bb_rl_member_profile_sidebars',
				array(
					'complete_profile' => true,
					'connections'      => true,
					'my_network'       => true,
				)
			),
			'sanitize_callback' => 'bboss_appearance_sanitize_sidebar_map',
			'order'             => 20,
		)
	);

	// Group widget block is gated on the Groups component being active —
	// mirrors the legacy ReadyLaunchSettings.js:1046-1047 check
	// (`BP_ADMIN.components.groups === 1`). When Groups is deactivated the
	// "About Group" / "Group Members" toggles have no surface to attach to,
	// so the field is omitted from the React payload entirely instead of
	// rendered-but-disabled. Same reasoning the legacy admin used.
	//
	// Inline "group single" link is injected at AJAX format time. Do NOT
	// call `groups_get_groups()` here — the Groups component's `table_name`
	// global is undefined at `bb_register_features` (`bp_loaded@5`), so any
	// DB query against it emits a WP DB error.
	if ( bboss_is_active( 'groups' ) ) {
		bboss_register_feature_field(
			'appearance',
			'general',
			'template_sidebars',
			array(
				'name'              => 'bb_rl_groups_sidebars',
				'label'             => __( 'Group', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'type'              => 'toggle_list',
				'label_description' => bboss_appearance_render_sidebar_description( 'bb_rl_groups_sidebars' ),
				'options'           => array(
					array(
						'label' => __( 'About Group', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'about_group',
					),
					array(
						'label' => __( 'Group Members', 'buddyboss-community-social-network-groups-forums-messaging' ),
						'value' => 'group_members',
					),
				),
				'default'           => bboss_get_option(
					'bb_rl_groups_sidebars',
					array(
						'about_group'   => true,
						'group_members' => true,
					)
				),
				'sanitize_callback' => 'bboss_appearance_sanitize_sidebar_map',
				'order'             => 30,
			)
		);
	}

	// =========================================================================
	// BRANDING → SECTION: Branding
	// =========================================================================
	bboss_register_feature_section(
		'appearance',
		'branding',
		'branding',
		array(
			'title'    => __( 'Branding', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'    => 10,
			'help_url' => '637143',
		)
	);

	$theme_mode_default = bboss_get_option( 'bb_rl_theme_mode', 'light' );

	bboss_register_feature_field(
		'appearance',
		'branding',
		'branding',
		array(
			'name'                => 'bb_rl_theme_mode',
			'label'               => __( 'Appearance', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'                => 'radio',
			'description'         => __( 'This site will be shown in the selected mode.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'options'             => array(
				array(
					'label' => __( 'Light Mode', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'light',
				),
				array(
					'label' => __( 'Dark Mode', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'dark',
				),
				array(
					'label' => __( 'Both', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'choice',
				),
			),
			// Per-option description — swaps live as the user changes the radio.
			'option_descriptions' => array(
				'light'  => __( 'This site will be shown in light mode.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'dark'   => __( 'This site will be shown in dark mode.', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'choice' => __( 'Users will be able switch between the modes.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'default'             => $theme_mode_default,
			'sanitize_callback'   => 'bboss_appearance_sanitize_theme_mode',
			'order'               => 10,
		)
	);

	// Logo group — both Light and Dark logos share the left-column "Logo" label (Figma).
	// First field carries the group label "Logo"; second field has an empty label so the
	// label column is hidden on the second row. Each field uses `group.label` to render
	// its own inline sub-header ("Logo (Light mode)" / "Logo (Dark mode)") above the control.
	bboss_register_feature_field(
		'appearance',
		'branding',
		'branding',
		array(
			'name'                => 'bb_rl_light_logo',
			'label'               => __( 'Logo', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'                => 'media_picker',
			'description'         => __( 'Recommended to use a dark-colored logo, 280x80 px, in JPG or PNG format.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'             => bboss_get_option( 'bb_rl_light_logo', array() ),
			'sanitize_callback'   => 'bboss_appearance_sanitize_media',
			'media_picker_config' => array(
				'library_type' => 'image',
				'multiple'     => false,
			),
			'group'               => array(
				'key'   => 'logo',
				'label' => __( 'Logo (Light mode)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'conditional'         => array(
				'field'    => 'bb_rl_theme_mode',
				'value'    => 'dark',
				'operator' => '!=',
			),
			'order'               => 20,
		)
	);

	bboss_register_feature_field(
		'appearance',
		'branding',
		'branding',
		array(
			'name'                => 'bb_rl_dark_logo',
			'label'               => __( 'Logo', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'                => 'media_picker',
			'description'         => __( 'Recommended to use a white-colored logo, 280x80 px, in JPG or PNG format.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'             => bboss_get_option( 'bb_rl_dark_logo', array() ),
			'sanitize_callback'   => 'bboss_appearance_sanitize_media',
			'media_picker_config' => array(
				'library_type' => 'image',
				'multiple'     => false,
			),
			'group'               => array(
				'key'   => 'logo',
				'label' => __( 'Logo (Dark mode)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'conditional'         => array(
				'field'    => 'bb_rl_theme_mode',
				'value'    => 'light',
				'operator' => '!=',
			),
			'order'               => 30,
		)
	);

	// Primary Color group — shares a single left-column label (Figma "Heading").
	bboss_register_feature_field(
		'appearance',
		'branding',
		'branding',
		array(
			'name'              => 'bb_rl_color_light',
			'label'             => __( 'Theme Color', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'color',
			'label_description' => __( 'Select the primary color of your community. This is used across buttons, links and secondary elements.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'           => bboss_get_option( 'bb_rl_color_light', '#3E34FF' ),
			'sanitize_callback' => 'bboss_appearance_sanitize_color',
			'group'             => array(
				'key'   => 'primary_color',
				'label' => __( 'Primary Color (Light mode)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'conditional'       => array(
				'field'    => 'bb_rl_theme_mode',
				'value'    => 'dark',
				'operator' => '!=',
			),
			'order'             => 40,
		)
	);

	bboss_register_feature_field(
		'appearance',
		'branding',
		'branding',
		array(
			'name'              => 'bb_rl_color_dark',
			'label'             => __( 'Theme Color', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'label_description' => __( 'Select the primary color of your community. This is used across buttons, links and secondary elements.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'color',
			'default'           => bboss_get_option( 'bb_rl_color_dark', '#A347FF' ),
			'sanitize_callback' => 'bboss_appearance_sanitize_color',
			'group'             => array(
				'key'   => 'primary_color',
				'label' => __( 'Primary Color (Dark mode)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'conditional'       => array(
				'field'    => 'bb_rl_theme_mode',
				'value'    => 'light',
				'operator' => '!=',
			),
			'order'             => 50,
		)
	);

	// =========================================================================
	// MENUS → SECTION: Menus
	// =========================================================================
	bboss_register_feature_section(
		'appearance',
		'menus',
		'menus',
		array(
			'title'    => __( 'Menus', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order'    => 10,
			'help_url' => '637144',
		)
	);

	// Header Menu — simple WP nav-menu dropdown. Matches legacy ReadyLaunchSettings.js.
	$header_menu_options = array();
	if ( function_exists( 'wp_get_nav_menus' ) ) {
		foreach ( wp_get_nav_menus() as $nav_menu ) {
			$header_menu_options[] = array(
				'label' => $nav_menu->name,
				'value' => $nav_menu->slug,
			);
		}
	}
	if ( empty( $header_menu_options ) ) {
		$header_menu_options[] = array(
			'label' => __( 'ReadyLaunch (Default)', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'value' => 'readylaunch',
		);
	}

	bboss_register_feature_field(
		'appearance',
		'menus',
		'menus',
		array(
			'name'              => 'bb_rl_header_menu',
			'label'             => __( 'Header', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'select',
			'description'       => __( 'Update your header menu from the Menus tab, where you\'ll find a dedicated ReadyLaunch header menu location.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'options'           => $header_menu_options,
			'default'           => bboss_get_option( 'bb_rl_header_menu', 'readylaunch' ),
			'sanitize_callback' => 'sanitize_text_field',
			'order'             => 10,
		)
	);

	// Side Menu — drag-sortable list of predefined navigation items.
	// Items are component-conditional (matches legacy ReadyLaunchSettings.js getComponentMenuItems).
	$side_menu_items = array();
	if ( bboss_is_active( 'activity' ) ) {
		$side_menu_items[] = array(
			'id'    => 'activity_feed',
			'label' => __( 'Activity Feed', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'pulse',
		);
	}
	$side_menu_items[] = array(
		'id'    => 'members',
		'label' => __( 'Members', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'icon'  => 'users',
	);
	if ( bboss_is_active( 'groups' ) ) {
		$side_menu_items[] = array(
			'id'    => 'groups',
			'label' => __( 'Groups', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'users-three',
		);
	}
	if ( bboss_is_active( 'forums' ) ) {
		$side_menu_items[] = array(
			'id'    => 'forums',
			'label' => __( 'Forums', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'chat-text',
		);
	}
	$courses_integration = function_exists( 'bb_get_courses_integration' ) ? bb_get_courses_integration() : '';
	if ( ! empty( $courses_integration ) ) {
		$side_menu_items[] = array(
			'id'    => 'courses',
			'label' => __( 'Courses', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'graduation-cap',
		);
	}
	if ( bboss_is_active( 'messages' ) ) {
		$side_menu_items[] = array(
			'id'    => 'messages',
			'label' => __( 'Messages', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'chat-teardrop-text',
		);
	}
	if ( bboss_is_active( 'notifications' ) ) {
		$side_menu_items[] = array(
			'id'    => 'notifications',
			'label' => __( 'Notifications', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'  => 'bell',
		);
	}

	bboss_register_feature_field(
		'appearance',
		'menus',
		'menus',
		array(
			'name'              => 'bb_rl_side_menu',
			'label'             => __( 'Side', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'sortable_toggle_list',
			'label_description' => __( 'Enable and re-order menu items shown on the left sidebar.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'available_items'   => $side_menu_items,
			'default'           => bboss_get_option( 'bb_rl_side_menu', array() ),
			'sanitize_callback' => 'bboss_appearance_sanitize_side_menu',
			'order'             => 20,
		)
	);

	// Custom Links — user-defined link list (add/edit/delete via modal, drag to reorder).
	bboss_register_feature_field(
		'appearance',
		'menus',
		'menus',
		array(
			'name'                      => 'bb_rl_custom_links',
			'label'                     => __( 'Link', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'                      => 'editable_link_list',
			'label_description'         => __( 'Add and re-order custom links which are shown on the left sidebar.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'default'                   => bboss_get_option( 'bb_rl_custom_links', array() ),
			'sanitize_callback'         => 'bboss_appearance_sanitize_custom_links',
			'editable_link_list_config' => array(
				'add_label'        => __( 'Add New Link', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'modal_title_add'  => __( 'Add Link', 'buddyboss-community-social-network-groups-forums-messaging' ),
				'modal_title_edit' => __( 'Edit Link', 'buddyboss-community-social-network-groups-forums-messaging' ),
			),
			'order'                     => 30,
		)
	);
}
add_action( 'bb_register_features', 'bboss_admin_settings_register_appearance_settings', 20 );

