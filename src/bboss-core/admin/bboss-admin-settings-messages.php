<?php
/**
 * BuddyBoss Admin Settings - Messages Feature Registration.
 *
 * Registers the Messages feature in the Feature Registry and loads
 * all Messages settings (side panels, sections, fields).
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Register Messages feature and settings in Feature Registry.
 *
 * Registers the feature, side panels, and delegates field registration
 * to panel-specific functions.
 *
 * @since BuddyBoss 3.0.0
 */
function bboss_admin_settings_register_messages_feature() {

	// =========================================================================
	// REGISTER FEATURE
	// =========================================================================

	bboss_register_feature(
		'messages',
		array(
			'label'              => __( 'Private Messaging', 'buddyboss' ),
			'description'        => __( 'Allow members to send private messages to other users or within social groups.', 'buddyboss' ),
			'icon'               => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-chats-circle',
			),
			'license_tier'       => 'free',
			'category'           => 'community',
			'standalone'         => true,
			'is_active_callback' => function () {
				return bboss_is_active( 'messages' );
			},
			'settings_route'     => '/settings/messages',
			'order'              => 120,
		)
	);

	// When messages is disabled, only the feature card is needed (so admin can re-enable).
	// Side panels, sections, and fields depend on message functions that aren't loaded.
	if ( ! bboss_is_active( 'messages' ) ) {
		return;
	}

	// Load settings sub-files only when messages is active.
	require_once __DIR__ . '/settings/messages/callbacks.php';
	// @bbwt-com-start pro-gates
	require_once __DIR__ . '/settings/messages/settings-access-control.php';
	// @bbwt-com-end pro-gates

	// =========================================================================
	// SIDE PANELS
	// =========================================================================

	// Side Panel 1: Messaging Notifications (default).
	bboss_register_side_panel(
		'messages',
		'messaging_notifications',
		array(
			'title'      => __( 'Messaging Notifications', 'buddyboss' ),
			'icon'       => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-bell-simple',
			),
			'help_url'   => bboss_get_admin_url(
				add_query_arg(
					array(
						'page'    => 'bp-help',
						'article' => 125952,
					),
					'admin.php'
				)
			),
			'order'      => 10,
			'is_default' => true,
		)
	);

	// @bbwt-com-start pro-gates
	// Side Panel 2: Access Controls.
	bboss_register_side_panel(
		'messages',
		'access_controls',
		array(
			'title' => __( 'Access Controls', 'buddyboss' ),
			'icon'  => array(
				'type'  => 'font',
				'class' => 'bb-icons-rl bb-icons-rl-lock-simple',
			),
			'order' => 20,
		)
	);
	// @bbwt-com-end pro-gates

	// =========================================================================
	// PANEL FIELDS
	// =========================================================================

	// -------------------------------------------------------------------------
	// SECTION: MESSAGING NOTIFICATIONS
	// -------------------------------------------------------------------------

	// Messaging notification fields only apply when using the modern notification
	// preference system. When legacy email preferences are enabled, members manage
	// email preferences individually, so these admin toggles do not apply.
	if ( ! bboss_enabled_legacy_email_preference() ) {

		bboss_register_feature_section(
			'messages',
			'messaging_notifications',
			'messaging_notifications',
			array(
				'title'       => __( 'Messaging Notifications', 'buddyboss' ),
				'description' => '',
				'order'       => 10,
				'help_url'    => '636152',
			)
		);

		// @bbwt-com-start paid-extras
		// FIELD: Pusher Live Messages warning notice.
		// Show when Pusher live-messaging is enabled but both hide/delay notifications
		// are disabled — the legacy system displayed this via bb_admin_setting_callback_messaging_notification_warning().
		// Pusher status is checked at registration time (server-side); toggle states are
		// evaluated dynamically via `conditional` so the notice updates in real-time.
		if (
			function_exists( 'bb_pusher_is_enabled' ) &&
			bb_pusher_is_enabled() &&
			function_exists( 'bb_pusher_is_feature_enabled' ) &&
			true === bb_pusher_is_feature_enabled( 'live-messaging' )
		) {
			// Build conditions: notice visible when BOTH toggles are OFF.
			$notice_conditions = array(
				array(
					'field' => 'delay_email_notification',
					'value' => false,
				),
			);

			if ( bboss_is_active( 'notifications' ) ) {
				$notice_conditions[] = array(
					'field' => 'hide_message_notification',
					'value' => false,
				);
			}

			bboss_register_feature_field(
				'messages',
				'messaging_notifications',
				'messaging_notifications',
				array(
					'name'        => 'bb-messages-live-messaging-notice',
					'label'       => '',
					'type'        => 'notice',
					'description' => sprintf(
						/* translators: %s: Live Messages link. */
						__( 'When using %s, we recommend enabling these settings to ensure the optimal experience for your members.', 'buddyboss' ),
						'<a href="' . esc_url(
							add_query_arg(
								array(
									'page' => 'bp-integrations',
									'tab'  => 'bb-pusher',
								),
								admin_url( 'admin.php' )
							)
						) . '">' . __( 'Live Messages', 'buddyboss' ) . '</a>'
					),
					'notice_type' => 'warning',
					'conditional' => array(
						'conditions' => $notice_conditions,
						'operator'   => 'AND',
					),
					'order'       => 5,
				)
			);
		}
		// @bbwt-com-end paid-extras

		// FIELD: Hide From Notifications (Toggle).
		// Only register when notifications component is active — the toggle hides
		// messages from the notification list, which doesn't exist without it.
		if ( bboss_is_active( 'notifications' ) ) {
			bboss_register_feature_field(
				'messages',
				'messaging_notifications',
				'messaging_notifications',
				array(
					'name'              => 'hide_message_notification',
					'label'             => __( 'Hide From Notifications', 'buddyboss' ),
					'type'              => 'toggle',
					'description'       => __( 'Hide messages from notifications', 'buddyboss' ),
					'help_text'         => __( 'When enabled, notifications for group and private messages will not appear in a member\'s notification list or count toward unread notifications. However, they will still be sent externally (email, web, or app) and shown in the member\'s message list, including the unread message count.', 'buddyboss' ),
					'default'           => absint( bboss_get_option( 'hide_message_notification', 1 ) ),
					'sanitize_callback' => 'absint',
					'order'             => 10,
				)
			);
		}

		// FIELD: Delay Email Notifications (Toggle).
		bboss_register_feature_field(
			'messages',
			'messaging_notifications',
			'messaging_notifications',
			array(
				'name'              => 'delay_email_notification',
				'label'             => __( 'Delay Email Notifications', 'buddyboss' ),
				'type'              => 'toggle',
				'description'       => __( 'Delay email notifications for new messages', 'buddyboss' ),
				'help_text'         => __( 'When enabled, email notifications for new group and private messages will be delayed, giving members time to read them on your site. After the delay, emails are sent only if the messages remain unread. Multiple unread messages in the same conversation will be combined into a single email notification.', 'buddyboss' ),
				'default'           => absint( bboss_get_option( 'delay_email_notification', 1 ) ),
				'sanitize_callback' => 'absint',
				'order'             => 20,
			)
		);

		// FIELD: Delay Message Notifications (Select - child of delay toggle).
		$delay_times   = bboss_notification_get_digest_cron_times();
		$delay_options = array();

		foreach ( $delay_times as $time ) {
			$delay_options[] = array(
				'label' => $time['label'],
				'value' => (string) $time['value'],
			);
		}

		bboss_register_feature_field(
			'messages',
			'messaging_notifications',
			'messaging_notifications',
			array(
				'name'              => 'time_delay_email_notification',
				'label'             => __( 'Delay Message Notifications', 'buddyboss' ),
				'type'              => 'select',
				'description'       => '',
				'options'           => $delay_options,
				'default'           => (string) bboss_get_option( 'time_delay_email_notification', 15 ),
				'sanitize_callback' => 'bboss_messages_sanitize_delay_time',
				'order'             => 30,
				'parent_field'      => 'delay_email_notification',
			)
		);

	} // End legacy email preference guard.

	// @bbwt-com-start pro-gates
	// Panel 2: Access Controls.
	bboss_messages_register_access_control_fields();
	// @bbwt-com-end pro-gates

	/**
	 * Fires after all Messages settings panels are registered.
	 * Allows third-party extensions to add more panels or fields.
	 *
	 * @since BuddyBoss 3.0.0
	 */
	do_action( 'bb_messages_after_register_settings_fields' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_settings_register_messages_feature' ) && ! function_exists( 'bb_admin_settings_register_messages_feature' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_settings_register_messages_feature()}.
	 *
	 * @deprecated Use bboss_admin_settings_register_messages_feature() instead.
	 */
	function bb_admin_settings_register_messages_feature() {
		return bboss_admin_settings_register_messages_feature();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bb_register_features', 'bb_admin_settings_register_messages_feature', 20 );
