<?php
/**
 * BuddyBoss Admin Settings - Reactions Feature Settings Registration.
 *
 * Registers Reactions feature settings with the new hierarchy:
 * Feature → Side Panels → Sections → Fields
 *
 * @package BuddyBoss\Features\Community\Reactions
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/callbacks.php';

/**
 * Register Reactions feature settings in Feature Registry.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_reactions_settings() {

	// Static caches: these call bp_get_option() which is cheap with object cache, but avoids
	// redundant DB hits on the rare case this function is invoked more than once per request.
	static $cached_reaction_mode   = null;
	static $cached_button_settings = null;

	if ( null === $cached_reaction_mode ) {
		$cached_reaction_mode = function_exists( 'bboss_get_reaction_mode' ) ? bboss_get_reaction_mode() : 'likes';
	}

	if ( null === $cached_button_settings ) {
		$cached_button_settings = function_exists( 'bboss_reaction_button_options' ) ? bboss_reaction_button_options() : array();
	}

	// =========================================================================
	// SIDE PANEL: DISPLAY SETTINGS
	// =========================================================================
	bboss_register_side_panel(
		'reactions',
		'display_settings',
		array(
			'title'      => __( 'Display Settings', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-gear-six',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 127197,
					),
					'admin.php'
				)
			),
			'order'      => 10,
			'is_default' => true,
		)
	);


	// =========================================================================
	// SECTION: ENABLE REACTIONS
	// Card Title: "Display Settings" (from side panel)
	// Section Title: "Enable Reactions"
	// =========================================================================
	bboss_register_feature_section(
		'reactions',
		'display_settings',
		'enable_reactions',
		array(
			'title'       => __( 'Display Settings', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'description' => '',
			'order'       => 10,
			'help_url'    => '636189',
		)
	);

	// Use titles (and optional sanitize_callback) from bb_reactions_get_settings_fields() so the filter applies to Settings 2.0.
	$reactions_legacy_fields = bboss_reactions_get_settings_fields();
	$reaction_titles         = isset( $reactions_legacy_fields['bp_reaction_settings_section'] ) ? $reactions_legacy_fields['bp_reaction_settings_section'] : array();

	// -------------------------------------------------------------------------
	// FIELD: Enable Reactions (Toggle list for content types)
	// -------------------------------------------------------------------------
	$field_all_reactions = isset( $reaction_titles['bb_all_reactions'] ) ? $reaction_titles['bb_all_reactions'] : array();
	bboss_register_feature_field(
		'reactions',
		'display_settings',
		'enable_reactions',
		array(
			'name'              => 'bb_all_reactions',
			'label'             => isset( $field_all_reactions['title'] ) ? $field_all_reactions['title'] : __( 'Enable Reactions', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'type'              => 'toggle_list',
			'description'       => __( 'Select the types of content that members are allowed to react to.', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'options'           => array(
				array(
					'label' => __( 'Activity Posts', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'activity',
				),
				array(
					'label' => __( 'Activity Comments', 'buddyboss-community-social-network-groups-forums-messaging' ),
					'value' => 'activity_comment',
				),
			),
			'default'           => array(
				'activity'         => 1,
				'activity_comment' => 1,
			),
			'sanitize_callback' => 'bboss_reactions_sanitize_content_types',
			'order'             => 10,
		)
	);


	/**
	 * Fires after reaction settings fields are registered.
	 * Allows third-party extensions to add more fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_reactions_after_register_settings_fields' );
}

add_action( 'bb_register_features', 'bboss_admin_settings_register_reactions_settings', 20 );
