<?php
/**
 * BuddyBoss Admin Settings - Advanced Telemetry Panel.
 *
 * Registers fields for the Telemetry side panel of the Advanced feature.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Advanced Telemetry panel fields.
 *
 * @since BuddyBoss 3.0.0
 *
 * @return void
 */
function bboss_advanced_register_telemetry_fields() {

	$feature_id = 'advanced';
	$panel_id   = 'telemetry';

	// =========================================================================
	// SECTION: Telemetry
	// =========================================================================

	bboss_register_feature_section(
		$feature_id,
		$panel_id,
		'advanced_telemetry',
		array(
			'title' => __( 'Telemetry', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'order' => 10,
		)
	);


	// Telemetry descriptions per mode — legacy shows different description text
	// dynamically when the user switches between radio buttons. React uses
	// `option_descriptions` so SettingsForm updates the description on select change.
	$current_mode = bboss_get_option( 'bb_advanced_telemetry_reporting', 'disable' );

	$option_descriptions = array(
		'anonymous' => __( 'When this is on, your site periodically sends BuddyBoss its site and admin URLs, the WordPress, PHP, database and server versions, the installed plugins and themes with their versions, your BuddyBoss settings, and aggregate sales totals from supported e-commerce and course plugins. No member content, member personal data, admin email address or licence key is sent. You can turn this off at any time.', 'buddyboss-community-social-network-groups-forums-messaging' ),
		'disable'   => __( 'Disabling telemetry will stop gathering and reporting usage statistics about your configuration and the features and functionality you use. By disabling telemetry, you will not be contributing towards the improvement of the product and the way we serve you will be less relevant to you.', 'buddyboss-community-social-network-groups-forums-messaging' ),
	);

	// Field 1: Telemetry Reporting Mode.
	// Options match legacy (Complete / Anonymous / Disable telemetry); builds
	// without "complete" reporting offer Anonymous and Disable only.
	bboss_register_feature_field(
		$feature_id,
		$panel_id,
		'advanced_telemetry',
		array(
			'name'                => 'bb_advanced_telemetry_reporting',
			'label'               => __( 'Telemetry', 'buddyboss-community-social-network-groups-forums-messaging' ),
			'description'         => $option_descriptions[ $current_mode ] ?? $option_descriptions['disable'],
			'type'                => 'select',
			'default'             => $current_mode,
			'sanitize_callback'   => 'bboss_advanced_sanitize_telemetry_reporting',
			'option_descriptions' => $option_descriptions,
			'options'             => array(
				array(
					'value' => 'anonymous',
					'label' => __( 'Share usage data', 'buddyboss-community-social-network-groups-forums-messaging' ),
				),
				array(
					'value' => 'disable',
					'label' => __( 'Disable telemetry', 'buddyboss-community-social-network-groups-forums-messaging' ),
				),
			),
			'order'               => 10,
		)
	);
}
