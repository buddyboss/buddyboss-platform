<?php
/**
 * BuddyBoss Platform — BuddyBoss Add-ons install and update notice.
 *
 * Platform never installs, updates, activates or deactivates the BuddyBoss Add-ons
 * plugin by itself. When a Platform update needs Add-ons installed or updated, the
 * database updater only raises a flag:
 *   - bboss_install_addons_bundle_on_upgrade() sets `bb_addons_bundle_install_notice`
 *     for a site whose licence includes Add-ons but where Add-ons is not active;
 *   - bboss_queue_addons_bundle_update() sets `bb_addons_bundle_update_queued` so an
 *     active Add-ons below the version this Platform asks for is offered an update.
 *
 * This notice turns the flag into a button. Nothing is installed, updated or
 * activated until an admin clicks it, and every button goes through an existing
 * nonce- and capability-checked path:
 *   - Install & activate: the Mothership add-on install AJAX action (the one the
 *     BuddyBoss Add-ons screen uses; network-wide when Platform is network-activated);
 *   - Activate: WordPress's own Plugins screen activate link;
 *   - Update: bboss_media_ajax_update_addons(), the handler behind the Media settings
 *     "Update Plugin" card.
 *
 * The notice shows in Network Admin when Platform is network-activated, otherwise on
 * the BuddyBoss root site's dashboard, to users who can run the offered action. It
 * clears itself once Add-ons is active and at the version asked for, and can be
 * dismissed.
 *
 * @package BuddyBoss\Core\Administration
 *
 * @since BuddyBoss 3.8.3
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * BuddyBoss Add-ons main plugin file, relative to the plugins directory.
 *
 * @since BuddyBoss 3.8.3
 */
if ( ! defined( 'BBOSS_ADDONS_BUNDLE_PLUGIN_FILE' ) ) {
	define( 'BBOSS_ADDONS_BUNDLE_PLUGIN_FILE', 'buddyboss-addons/buddyboss-addons.php' );
}

/**
 * Whether the notice belongs in Network Admin (Platform is network-activated).
 *
 * @since BuddyBoss 3.8.3
 *
 * @return bool
 */
function bboss_addons_bundle_notice_is_network() {
	return is_multisite() && function_exists( 'bboss_is_network_activated' ) && bboss_is_network_activated();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_is_network' ) && ! function_exists( 'bb_addons_bundle_notice_is_network' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_is_network()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_is_network() instead.
	 */
	function bb_addons_bundle_notice_is_network() {
		return bboss_addons_bundle_notice_is_network();
	}
}
// @bbwt-com-end compat-layer


/**
 * BuddyBoss Add-ons version the update button moves to.
 *
 * The version the "requires updates to the following plugins" notice asks for,
 * which is also the version bboss_update_addons_bundle_to_required_version() updates to.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string
 */
function bboss_addons_bundle_notice_target_version() {
	if ( ! function_exists( 'bboss_platform_3_addons_required_version' ) ) {
		require_once bboss()->plugin_dir . 'bboss-core/admin/bboss-admin-version-compatibility-notices.php';
	}

	return bboss_platform_3_addons_required_version();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_target_version' ) && ! function_exists( 'bb_addons_bundle_notice_target_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_target_version()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_target_version() instead.
	 */
	function bb_addons_bundle_notice_target_version() {
		return bboss_addons_bundle_notice_target_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Installed BuddyBoss Add-ons version, read from the plugin header on disk.
 *
 * Reads get_plugins() (cached per request in the `plugins` cache group) rather than
 * the static copy in bboss_get_installed_addons_version(), so a version read before an
 * update in the same request is not reused.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return string Version, or an empty string when it is not installed or unreadable.
 */
function bboss_addons_bundle_notice_installed_version() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$plugins = get_plugins();

	return isset( $plugins[ BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ]['Version'] ) ? (string) $plugins[ BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ]['Version'] : '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_installed_version' ) && ! function_exists( 'bb_addons_bundle_notice_installed_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_installed_version()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_installed_version() instead.
	 */
	function bb_addons_bundle_notice_installed_version() {
		return bboss_addons_bundle_notice_installed_version();
	}
}
// @bbwt-com-end compat-layer


/**
 * Read one of the notice flags without a database query when it is not set.
 *
 * The flags are written autoloaded by bboss_addons_bundle_raise_notice_flag(), so a flag
 * that is set is in the autoloaded options already in memory. A flag missing from them is
 * not set: get_option() would spend a query on every admin page to find that out (no
 * persistent object cache keeps its "not set" answer between requests).
 * When the BuddyBoss root site is not the current site (multisite with another root
 * site) the read goes through bboss_get_option().
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $option Option name.
 *
 * @return mixed Option value, or false when it is not set.
 */
function bboss_addons_bundle_notice_get_flag( $option ) {
	if ( ! is_multisite() || get_current_blog_id() === (int) bboss_get_root_blog_id() ) {
		$alloptions = wp_load_alloptions();

		if ( ! array_key_exists( $option, $alloptions ) ) {
			return false;
		}
	}

	return bboss_get_option( $option, false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_get_flag' ) && ! function_exists( 'bb_addons_bundle_notice_get_flag' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_get_flag()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_get_flag() instead.
	 */
	function bb_addons_bundle_notice_get_flag( $option ) {
		return bboss_addons_bundle_notice_get_flag( $option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Resolve which action the notice offers.
 *
 * Clears a flag once its job is done (Add-ons active, or at the version asked for),
 * so the notice and the option reads stop on their own. Never installs, updates or
 * activates anything.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param bool $check_update Optional. Whether to resolve the update flag, which reads the
 *                           header of every installed plugin. Pass false for a user who
 *                           cannot run the update. Default true.
 *
 * @return string One of 'install', 'activate', 'update', or '' for no notice.
 */
function bboss_addons_bundle_notice_get_state( $check_update = true ) {
	$install_flag = bboss_addons_bundle_notice_get_flag( 'bb_addons_bundle_install_notice' );
	$update_flag  = bboss_addons_bundle_notice_get_flag( 'bb_addons_bundle_update_queued' );

	if ( ! $install_flag && ! $update_flag ) {
		return '';
	}

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$active = is_plugin_active( BBOSS_ADDONS_BUNDLE_PLUGIN_FILE );

	if ( $install_flag ) {
		if ( ! $active ) {
			return file_exists( trailingslashit( WP_PLUGIN_DIR ) . BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ) ? 'activate' : 'install';
		}

		bboss_delete_option( 'bb_addons_bundle_install_notice' );
	}

	// An inactive Add-ons keeps the update flag: it is offered once Add-ons is active again.
	if ( $check_update && $update_flag && $active ) {
		$installed = bboss_addons_bundle_notice_installed_version();

		if ( '' === $installed ) {
			return '';
		}

		if ( version_compare( $installed, bboss_addons_bundle_notice_target_version(), '<' ) ) {
			return 'update';
		}

		bboss_delete_option( 'bb_addons_bundle_update_queued' );
	}

	return '';
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_get_state' ) && ! function_exists( 'bb_addons_bundle_notice_get_state' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_get_state()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_get_state() instead.
	 */
	function bb_addons_bundle_notice_get_state( $check_update = true ) {
		return bboss_addons_bundle_notice_get_state( $check_update );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the current user can run the action the notice offers.
 *
 * Mirrors the checks of the handler behind each button, so the notice is never shown
 * to a user whose click would be refused.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param string $state Notice state from bboss_addons_bundle_notice_get_state().
 *
 * @return bool
 */
function bboss_addons_bundle_notice_user_can( $state ) {
	if ( bboss_addons_bundle_notice_is_network() && ! current_user_can( 'manage_network_plugins' ) ) {
		return false;
	}

	switch ( $state ) {
		case 'install':
			return current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' );
		case 'activate':
			return current_user_can( 'activate_plugins' );
		case 'update':
			return current_user_can( 'update_plugins' ) && bboss_current_user_can( 'bp_moderate' );
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_notice_user_can' ) && ! function_exists( 'bb_addons_bundle_notice_user_can' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_notice_user_can()}.
	 *
	 * @deprecated Use bboss_addons_bundle_notice_user_can() instead.
	 */
	function bb_addons_bundle_notice_user_can( $state ) {
		return bboss_addons_bundle_notice_user_can( $state );
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the BuddyBoss Add-ons install / update notice.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_addons_bundle_render_notice() {
	$network = bboss_addons_bundle_notice_is_network();

	// One place per install: Network Admin for a network-activated Platform, otherwise the root site.
	if ( $network ? ! is_network_admin() : ( is_network_admin() || ! bboss_is_root_blog() ) ) {
		return;
	}

	// No flag set (a normal site): nothing to check, read from the autoloaded options.
	if ( ! bboss_addons_bundle_notice_get_flag( 'bb_addons_bundle_install_notice' ) && ! bboss_addons_bundle_notice_get_flag( 'bb_addons_bundle_update_queued' ) ) {
		return;
	}

	// Check the user before the state: someone who cannot run any of the actions (most
	// wp-admin page views) skips the plugin reads and the plugin header scan of the update check.
	$can_update = bboss_addons_bundle_notice_user_can( 'update' );

	if ( ! $can_update && ! bboss_addons_bundle_notice_user_can( 'activate' ) ) {
		return;
	}

	$state = bboss_addons_bundle_notice_get_state( $can_update );

	if ( '' === $state || ! bboss_addons_bundle_notice_user_can( $state ) ) {
		return;
	}

	$addons_page = bboss_get_admin_url( 'admin.php?page=buddyboss-addons' );
	$button      = array();

	if ( 'install' === $state ) {
		$title   = __( 'Your BuddyBoss licence includes the BuddyBoss Add-ons plugin', 'buddyboss' );
		$message = __( 'Install and activate it to use the features it provides, such as Videos and Documents. Nothing is installed until you click the button.', 'buddyboss' );

		$actions = function_exists( 'bboss_admin_settings_get_addon_ajax_actions' ) ? bboss_admin_settings_get_addon_ajax_actions() : array();

		if ( ! empty( $actions['install'] ) ) {
			$button = array(
				'label'  => __( 'Install & activate BuddyBoss Add-ons', 'buddyboss' ),
				'busy'   => __( 'Installing…', 'buddyboss' ),
				'action' => $actions['install'],
				'nonce'  => wp_create_nonce( 'mosh_addons' ),
			);
		} else {
			$button = array(
				'label' => __( 'Go to BuddyBoss Add-ons', 'buddyboss' ),
				'url'   => $addons_page,
			);
		}
	} elseif ( 'activate' === $state ) {
		$title   = __( 'BuddyBoss Add-ons is installed but not active', 'buddyboss' );
		$message = __( 'Your BuddyBoss licence includes it. Activate it to use the features it provides, such as Videos and Documents.', 'buddyboss' );
		$button  = array(
			'label' => __( 'Activate BuddyBoss Add-ons', 'buddyboss' ),
			'url'   => wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ) ), 'activate-plugin_' . BBOSS_ADDONS_BUNDLE_PLUGIN_FILE ),
		);
	} else {
		$title = sprintf(
			/* translators: %s: BuddyBoss Add-ons version, e.g. 1.3.7. */
			__( 'This version of BuddyBoss Platform needs BuddyBoss Add-ons %s or later', 'buddyboss' ),
			bboss_addons_bundle_notice_target_version()
		);
		$message = sprintf(
			/* translators: %s: Installed BuddyBoss Add-ons version. */
			__( 'You have version %s. Nothing is updated until you click the button.', 'buddyboss' ),
			bboss_addons_bundle_notice_installed_version()
		);
		$button = array(
			'label'  => __( 'Update BuddyBoss Add-ons', 'buddyboss' ),
			'busy'   => __( 'Updating…', 'buddyboss' ),
			'action' => 'bb_media_update_addons',
			'nonce'  => wp_create_nonce( 'bb_admin_settings' ),
		);
	}
	?>
	<div class="notice notice-warning is-dismissible bb-addons-bundle-notice" data-state="<?php echo esc_attr( $state ); ?>" data-dismiss-nonce="<?php echo esc_attr( wp_create_nonce( 'bb_dismiss_addons_bundle_notice' ) ); ?>">
		<p><strong><?php echo esc_html( $title ); ?></strong></p>
		<p><?php echo esc_html( $message ); ?></p>
		<p>
			<?php if ( ! empty( $button['url'] ) ) : ?>
				<a href="<?php echo esc_url( $button['url'] ); ?>" class="button button-primary"><?php echo esc_html( $button['label'] ); ?></a>
			<?php else : ?>
				<button type="button" class="button button-primary bb-addons-bundle-notice-action" data-action="<?php echo esc_attr( $button['action'] ); ?>" data-nonce="<?php echo esc_attr( $button['nonce'] ); ?>" data-busy="<?php echo esc_attr( $button['busy'] ); ?>"><?php echo esc_html( $button['label'] ); ?></button>
			<?php endif; ?>
			<a href="<?php echo esc_url( $addons_page ); ?>" class="button"><?php esc_html_e( 'View add-ons', 'buddyboss' ); ?></a>
			<span class="bb-addons-bundle-notice-status" role="status" style="margin-left: 8px;"></span>
		</p>
	</div>
	<script>
		( function () {
			var notice = document.querySelector( '.bb-addons-bundle-notice' );
			if ( ! notice ) {
				return;
			}
			var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
			var failed  = <?php echo wp_json_encode( __( 'Something went wrong. Please try again from the BuddyBoss Add-ons screen.', 'buddyboss' ) ); ?>;
			notice.addEventListener( 'click', function ( event ) {
				var data;
				if ( event.target.closest( '.notice-dismiss' ) ) {
					data = new FormData();
					data.append( 'action', 'bb_dismiss_addons_bundle_notice' );
					data.append( 'nonce', notice.getAttribute( 'data-dismiss-nonce' ) );
					window.fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } );
					return;
				}
				var button = event.target.closest( '.bb-addons-bundle-notice-action' );
				if ( ! button || button.disabled ) {
					return;
				}
				var status = notice.querySelector( '.bb-addons-bundle-notice-status' );
				var label  = button.textContent;
				button.disabled    = true;
				button.textContent = button.getAttribute( 'data-busy' );
				status.textContent = '';
				data = new FormData();
				data.append( 'action', button.getAttribute( 'data-action' ) );
				data.append( '_ajax_nonce', button.getAttribute( 'data-nonce' ) );
				data.append( 'slug', 'buddyboss-addons' );
				window.fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( response ) {
						if ( response && response.success ) {
							window.location.reload();
							return;
						}
						var error = response && response.data;
						if ( Array.isArray( error ) ) {
							error = error[0];
						}
						status.textContent = ( error && error.message ) ? error.message : failed;
						button.disabled    = false;
						button.textContent = label;
					} )
					.catch( function () {
						status.textContent = failed;
						button.disabled    = false;
						button.textContent = label;
					} );
			} );
		} )();
	</script>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_render_notice' ) && ! function_exists( 'bb_addons_bundle_render_notice' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_render_notice()}.
	 *
	 * @deprecated Use bboss_addons_bundle_render_notice() instead.
	 */
	function bb_addons_bundle_render_notice() {
		return bboss_addons_bundle_render_notice();
	}
}
// @bbwt-com-end compat-layer

add_action( 'admin_notices', 'bb_addons_bundle_render_notice' );
add_action( 'network_admin_notices', 'bb_addons_bundle_render_notice' );

/**
 * Dismiss the BuddyBoss Add-ons install / update notice.
 *
 * Clears the flags the updater raised. The BuddyBoss Add-ons screen and the
 * "requires updates to the following plugins" notice still offer the same actions.
 *
 * @since BuddyBoss 3.8.3
 *
 * @return void
 */
function bboss_addons_bundle_dismiss_notice() {
	check_ajax_referer( 'bb_dismiss_addons_bundle_notice', 'nonce' );

	if ( ! current_user_can( bboss_addons_bundle_notice_is_network() ? 'manage_network_plugins' : 'activate_plugins' ) ) {
		wp_send_json_error( null, 403 );
	}

	bboss_delete_option( 'bb_addons_bundle_install_notice' );
	bboss_delete_option( 'bb_addons_bundle_update_queued' );

	wp_send_json_success();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_addons_bundle_dismiss_notice' ) && ! function_exists( 'bb_addons_bundle_dismiss_notice' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_addons_bundle_dismiss_notice()}.
	 *
	 * @deprecated Use bboss_addons_bundle_dismiss_notice() instead.
	 */
	function bb_addons_bundle_dismiss_notice() {
		return bboss_addons_bundle_dismiss_notice();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_dismiss_addons_bundle_notice' ), 'bb_addons_bundle_dismiss_notice' );
