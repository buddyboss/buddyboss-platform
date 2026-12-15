<?php
/**
 * Groups Template tags
 *
 * @since BuddyPress 3.0.0
 * @version 3.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Template tag to wrap all Legacy actions that was used
 * before the groups directory content
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_before_groups_directory_content() {
	/**
	 * Fires at the begining of the templates BP injected content.
	 *
	 * @since BuddyPress 2.3.0
	 */
	do_action( 'bp_before_directory_groups_page' );

	/**
	 * Fires before the display of the groups.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_before_directory_groups' );

	/**
	 * Fires before the display of the groups content.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_before_directory_groups_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_before_groups_directory_content' ) && ! function_exists( 'bp_nouveau_before_groups_directory_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_before_groups_directory_content()}.
	 *
	 * @deprecated Use bboss_nouveau_before_groups_directory_content() instead.
	 */
	function bp_nouveau_before_groups_directory_content() {
		return bboss_nouveau_before_groups_directory_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Template tag to wrap all Legacy actions that was used
 * after the groups directory content
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_after_groups_directory_content() {
	/**
	 * Fires and displays the group content.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_directory_groups_content' );

	/**
	 * Fires after the display of the groups content.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_after_directory_groups_content' );

	/**
	 * Fires after the display of the groups.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_after_directory_groups' );

	/**
	 * Fires at the bottom of the groups directory template file.
	 *
	 * @since BuddyPress 1.5.0
	 */
	do_action( 'bp_after_directory_groups_page' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_after_groups_directory_content' ) && ! function_exists( 'bp_nouveau_after_groups_directory_content' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_after_groups_directory_content()}.
	 *
	 * @deprecated Use bboss_nouveau_after_groups_directory_content() instead.
	 */
	function bp_nouveau_after_groups_directory_content() {
		return bboss_nouveau_after_groups_directory_content();
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire specific hooks into the groups create template.
 *
 * @since BuddyPress 3.0.0
 *
 * @param string $when   Optional. Either 'before' or 'after'.
 * @param string $suffix Optional. Use it to add terms at the end of the hook name.
 */
function bboss_nouveau_groups_create_hook( $when = '', $suffix = '' ) {
	$hook = array( 'bp' );

	if ( $when ) {
		$hook[] = $when;
	}

	// It's a create group hook
	$hook[] = 'create_group';

	if ( $suffix ) {
		$hook[] = $suffix;
	}

	bboss_nouveau_hook( $hook );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_create_hook' ) && ! function_exists( 'bp_nouveau_groups_create_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_create_hook()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_create_hook() instead.
	 */
	function bp_nouveau_groups_create_hook( $when = '', $suffix = '' ) {
		return bboss_nouveau_groups_create_hook( $when, $suffix );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire specific hooks into the single groups templates.
 *
 * @since BuddyPress 3.0.0
 *
 * @param string $when   Optional. Either 'before' or 'after'.
 * @param string $suffix Optional. Use it to add terms at the end of the hook name.
 */
function bboss_nouveau_group_hook( $when = '', $suffix = '' ) {
	$hook = array( 'bp' );

	if ( $when ) {
		$hook[] = $when;
	}

	// It's a group hook
	$hook[] = 'group';

	if ( $suffix ) {
		$hook[] = $suffix;
	}

	bboss_nouveau_hook( $hook );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_hook' ) && ! function_exists( 'bp_nouveau_group_hook' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_hook()}.
	 *
	 * @deprecated Use bboss_nouveau_group_hook() instead.
	 */
	function bp_nouveau_group_hook( $when = '', $suffix = '' ) {
		return bboss_nouveau_group_hook( $when, $suffix );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fire an isolated hook inside the groups loop
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_groups_loop_item() {
	/**
	 * Fires inside the listing of an individual group listing item.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_directory_groups_item' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_loop_item' ) && ! function_exists( 'bp_nouveau_groups_loop_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_loop_item()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_loop_item() instead.
	 */
	function bp_nouveau_groups_loop_item() {
		return bboss_nouveau_groups_loop_item();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display the current group activity post form if needed
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_groups_activity_post_form() {
	/**
	 * Fires before the display of the group activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_group_activity_post_form' );

	if ( is_user_logged_in() && bboss_group_is_member() && bboss_group_is_member_allowed_posting() ) {
		bboss_get_template_part( 'activity/post-form' );
	}

	/**
	 * Fires after the display of the group activity post form.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_group_activity_post_form' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_activity_post_form' ) && ! function_exists( 'bp_nouveau_groups_activity_post_form' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_activity_post_form()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_activity_post_form() instead.
	 */
	function bp_nouveau_groups_activity_post_form() {
		return bboss_nouveau_groups_activity_post_form();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load the Group Invites UI.
 *
 * @since BuddyPress 3.0.0
 *
 * @return string HTML Output.
 */
function bboss_nouveau_group_invites_interface() {
	/**
	 * Fires before the send invites content.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_before_group_send_invites_content' );

	bboss_get_template_part( 'common/js-templates/invites/index' );

	/**
	 * Fires after the send invites content.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_group_send_invites_content' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_invites_interface' ) && ! function_exists( 'bp_nouveau_group_invites_interface' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_invites_interface()}.
	 *
	 * @deprecated Use bboss_nouveau_group_invites_interface() instead.
	 */
	function bp_nouveau_group_invites_interface() {
		return bboss_nouveau_group_invites_interface();
	}
}
// @bbwt-com-end compat-layer


/**
 * Gets the displayed user group invites preferences
 *
 * @since BuddyPress 3.0.0
 * @since BuddyPress 4.4.0
 *
 * @param  int $user_id The user ID to check group invites preference for.
 * @return int          Returns 1 if user chose to restrict to friends, 0 otherwise.
 */
function bboss_nouveau_groups_get_group_invites_setting( $user_id = 0 ) {
	if ( ! $user_id ) {
		$user_id = bboss_displayed_user_id();
	}

	return (int) bboss_get_user_meta( $user_id, '_bp_nouveau_restrict_invites_to_friends' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_get_group_invites_setting' ) && ! function_exists( 'bp_nouveau_groups_get_group_invites_setting' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_get_group_invites_setting()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_get_group_invites_setting() instead.
	 */
	function bp_nouveau_groups_get_group_invites_setting( $user_id = 0 ) {
		return bboss_nouveau_groups_get_group_invites_setting( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Outputs the group creation numbered steps navbar
 *
 * @since BuddyPress 3.0.0
 *
 * @todo This output isn't localised correctly.
 */
function bboss_nouveau_group_creation_tabs() {
	$bp = bboss();

	if ( ! is_array( $bp->groups->group_creation_steps ) ) {
		return;
	}

	if ( ! bboss_get_groups_current_create_step() ) {
		$keys                            = array_keys( $bp->groups->group_creation_steps );
		$bp->groups->current_create_step = array_shift( $keys );
	}

	$counter = 1;

	foreach ( (array) $bp->groups->group_creation_steps as $slug => $step ) {
		$is_enabled = bboss_are_previous_group_creation_steps_complete( $slug ); ?>

		<li<?php if ( bboss_get_groups_current_create_step() === $slug ) : ?> class="current"<?php endif; ?>>
			<?php if ( $is_enabled ) : ?>
				<a href="<?php echo esc_url( bboss_groups_directory_permalink() . 'create/step/' . $slug . '/' ); ?>">
					<?php echo (int) $counter; ?> <?php echo esc_html( $step['name'] ); ?>
				</a>
			<?php else : ?>
				<?php echo (int) $counter; ?>. <?php echo esc_html( $step['name'] ); ?>
			<?php endif ?>
		</li>
			<?php
		$counter++;
	}

	unset( $is_enabled );

	/**
	 * Fires at the end of the creation of the group tabs.
	 *
	 * @since BuddyPress 1.0.0
	 */
	do_action( 'groups_creation_tabs' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_creation_tabs' ) && ! function_exists( 'bp_nouveau_group_creation_tabs' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_creation_tabs()}.
	 *
	 * @deprecated Use bboss_nouveau_group_creation_tabs() instead.
	 */
	function bp_nouveau_group_creation_tabs() {
		return bboss_nouveau_group_creation_tabs();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load the requested Create Screen for the new group.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_group_creation_screen() {
	return bboss_nouveau_group_manage_screen();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_creation_screen' ) && ! function_exists( 'bp_nouveau_group_creation_screen' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_creation_screen()}.
	 *
	 * @deprecated Use bboss_nouveau_group_creation_screen() instead.
	 */
	function bp_nouveau_group_creation_screen() {
		return bboss_nouveau_group_creation_screen();
	}
}
// @bbwt-com-end compat-layer


/**
 * Load the requested Manage Screen for the current group.
 *
 * @since BuddyPress 3.0.0
 */

function bboss_nouveau_group_manage_screen() {
	$action          = bboss_action_variable( 0 );
	$is_group_create = bboss_is_group_create();
	$output          = '';

	if ( $is_group_create ) {
		$action = bboss_action_variable( 1 );
	}

	$screen_id = urlencode( sanitize_file_name( urldecode( $action ) ) );
	if ( ! bboss_is_group_admin_screen( $screen_id ) && ! bboss_is_group_creation_step( $screen_id ) ) {
		return;
	}

	if ( ! $is_group_create ) {
		/**
		 * Fires inside the group admin form and before the content.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_before_group_admin_content' );

		$core_screen = bboss_nouveau_group_get_core_manage_screens( $screen_id );

	// It's a group step, get the creation screens.
	} else {
		$core_screen = bboss_nouveau_group_get_core_create_screens( $screen_id );
	}

	if ( ! $core_screen ) {
		if ( ! $is_group_create ) {
			/**
			 * Fires inside the group admin template.
			 *
			 * Allows plugins to add custom group edit screens.
			 *
			 * @since BuddyPress 1.1.0
			 */
			do_action( 'groups_custom_edit_steps' );

		// Else use the group create hook
		} else {
			/**
			 * Fires inside the group admin template.
			 *
			 * Allows plugins to add custom group creation steps.
			 *
			 * @since BuddyPress 1.1.0
			 */
			do_action( 'groups_custom_create_steps' );
		}

	// Else we load the core screen.
	} else {
		if ( ! empty( $core_screen['hook'] ) ) {
			/**
			 * Fires before the display of group delete admin.
			 *
			 * @since BuddyPress 1.1.0 For most hooks.
			 * @since BuddyPress 2.4.0 For the cover photo hook.
			 */
			do_action( 'bp_before_' . $core_screen['hook'] );
		}

		$template = 'groups/single/admin/' . $screen_id;

		if ( ! empty( $core_screen['template'] ) ) {
			$template = $core_screen['template'];
		}

		bboss_get_template_part( $template );

		if ( ! empty( $core_screen['hook'] ) ) {

			// Group's "Manage > Details" page.
			if ( 'group_details_admin' === $core_screen['hook'] ) {
				/**
				 * Fires after the group description admin details.
				 *
				 * @since BuddyPress 1.0.0
				 */
				do_action( 'groups_custom_group_fields_editable' );
			}

			/**
			 * Fires before the display of group delete admin.
			 *
			 * @since BuddyPress 1.1.0 For most hooks.
			 * @since BuddyPress 2.4.0 For the cover photo hook.
			 */
			do_action( 'bp_after_' . $core_screen['hook'] );
		}

		if ( ! empty( $core_screen['nonce'] ) ) {
			if ( ! $is_group_create ) {
				$output = sprintf( '<p><input type="submit" value="%s" id="save" name="save" /></p>', esc_attr__( 'Save Changes', 'buddyboss' ) );

				// Specific case for the delete group screen
				if ( 'delete-group' === $screen_id ) {
					$output = sprintf(
						'<div class="submit">
							<input type="submit" disabled="disabled" value="%s" id="delete-group-button" name="delete-group-button" />
						</div>',
						esc_attr__( 'Delete Group', 'buddyboss' )
					);
				}
			}
		}
	}

	if ( $is_group_create ) {
		/**
		 * Fires before the display of the group creation step buttons.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_before_group_creation_step_buttons' );

		if ( 'crop-image' !== bboss_get_avatar_admin_step() ) {
			$creation_step_buttons = '';

			if ( ! bboss_is_first_group_creation_step() ) {
				$creation_step_buttons .= sprintf(
					'<input type="button" value="%1$s" id="group-creation-previous" name="previous" onclick="%2$s" />',
					esc_attr__( 'Previous Step', 'buddyboss' ),
					"location.href='" . esc_js( esc_url_raw( bboss_get_group_creation_previous_link() ) ) . "'"
				);
			}

			if ( ! bboss_is_last_group_creation_step() && ! bboss_is_first_group_creation_step() ) {
				$creation_step_buttons .= sprintf(
					'<input type="submit" value="%s" id="group-creation-next" name="save" />',
					esc_attr__( 'Next Step', 'buddyboss' )
				);
			}

			if ( bboss_is_first_group_creation_step() ) {
				$creation_step_buttons .= sprintf(
					'<input type="submit" value="%s" id="group-creation-create" name="save" />',
					esc_attr__( 'Create Group and Continue', 'buddyboss' )
				);
			}

			if ( bboss_is_last_group_creation_step() ) {
				$creation_step_buttons .= sprintf(
					'<input type="submit" value="%s" id="group-creation-finish" name="save" />',
					esc_attr__( 'Finish', 'buddyboss' )
				);
			}

			// Set the output for the buttons
			$output = sprintf( '<div class="submit" id="previous-next">%s</div>', $creation_step_buttons );
		}

		/**
		 * Fires after the display of the group creation step buttons.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_after_group_creation_step_buttons' );
	}

	/**
	 * Avoid nested forms with the Backbone views for the group invites step.
	 */
	if ( 'group-invites' === bboss_get_groups_current_create_step() ) {
		printf(
			'<form action="%s" method="post" enctype="multipart/form-data">',
			esc_url( bboss_get_group_creation_form_action() )
		);
	}

	if ( ! empty( $core_screen['nonce'] ) ) {
		wp_nonce_field( $core_screen['nonce'] );
	}

	printf(
		'<input type="hidden" name="group-id" id="group-id" value="%s" />',
		$is_group_create ? esc_attr( bboss_get_new_group_id() ) : esc_attr( bboss_get_group_id() )
	);

	printf(
		'<input type="hidden" name="parent-id" id="parent-id" value="%s" />',
		$is_group_create ? esc_attr( bboss_get_parent_group_id( bboss_get_new_group_id() ) ) : esc_attr( bboss_get_parent_group_id( bboss_get_group_id() ) )
	);

	// The submit actions
	echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- buffered template-part output (may contain forms and scripts); every template escapes its own values.

	if ( ! $is_group_create ) {
		/**
		 * Fires inside the group admin form and after the content.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_after_group_admin_content' );

	} else {
		/**
		 * Fires and displays the groups directory content.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_directory_groups_content' );
	}

	/**
	 * Avoid nested forms with the Backbone views for the group invites step.
	 */
	if ( 'group-invites' === bboss_get_groups_current_create_step() ) {
		echo '</form>';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_manage_screen' ) && ! function_exists( 'bp_nouveau_group_manage_screen' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_manage_screen()}.
	 *
	 * @deprecated Use bboss_nouveau_group_manage_screen() instead.
	 */
	function bp_nouveau_group_manage_screen() {
		return bboss_nouveau_group_manage_screen();
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons for the displayed group
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_group_header_buttons( $args = array() ) {
	$bp_nouveau = bboss_nouveau();

	$output = join( ' ', bboss_nouveau_get_groups_buttons( $args ) );

	// On the group's header we need to reset the group button's global.
	if ( ! empty( $bp_nouveau->groups->group_buttons ) ) {
		unset( $bp_nouveau->groups->group_buttons );
	}

	ob_start();
	/**
	 * Fires in the group header actions section.
	 *
	 * @since BuddyPress 1.2.6
	 */
	do_action( 'bp_group_header_actions' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'classes' => array( 'item-buttons' ) );
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_header_buttons' ) && ! function_exists( 'bp_nouveau_group_header_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_header_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_group_header_buttons() instead.
	 */
	function bp_nouveau_group_header_buttons( $args = array() ) {
		return bboss_nouveau_group_header_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action bubble buttons for the displayed group
 *
 * @since BuddyBoss 1.7.3
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_group_header_bubble_buttons( $args = array() ) {
	$bp_nouveau = bboss_nouveau();

	$output = join( ' ', bboss_nouveau_get_groups_bubble_buttons( $args ) );

	// On the group's header we need to reset the group button's global.
	if ( ! empty( $bp_nouveau->groups->group_buttons ) ) {
		unset( $bp_nouveau->groups->group_buttons );
	}

	ob_start();
	/**
	 * Fires in the group header actions section.
	 *
	 * @since BuddyBoss 1.7.3
	 */
	do_action( 'bp_group_header_bubble_actions' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	if ( ! $args ) {
		$args = array( 'container_classes' => array( 'bb_more_options' ) );
	}

	ob_start();
	bboss_get_template_part( 'common/more-options-view' );
	$template_part_content = ob_get_clean();

	$output = sprintf( '<a href="#" class="bb_more_options_action" aria-label="%1$s"><i class="bb-icon-f bb-icon-ellipsis-h"></i></a><div class="bb_more_options_list bb_more_dropdown"> %2$s %3$s</div><div class="bb_more_dropdown_overlay"></div>', esc_attr__( 'More Options', 'buddyboss' ), $template_part_content, $output );

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_header_bubble_buttons' ) && ! function_exists( 'bb_nouveau_group_header_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_header_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_group_header_bubble_buttons() instead.
	 */
	function bb_nouveau_group_header_bubble_buttons( $args = array() ) {
		return bboss_nouveau_group_header_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside the groups loop.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_groups_loop_buttons( $args = array() ) {
	if ( empty( $GLOBALS['groups_template'] ) ) {
		return;
	}

	$args['type'] = 'loop';

	$output = join( ' ', bboss_nouveau_get_groups_buttons( $args ) );

	ob_start();
	/**
	 * Fires inside the action section of an individual group listing item.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_directory_groups_actions' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_loop_buttons' ) && ! function_exists( 'bp_nouveau_groups_loop_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_loop_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_loop_buttons() instead.
	 */
	function bp_nouveau_groups_loop_buttons( $args = array() ) {
		return bboss_nouveau_groups_loop_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside the invites loop of the displayed user.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_groups_invite_buttons( $args = array() ) {
	if ( empty( $GLOBALS['groups_template'] ) ) {
		return;
	}

	$args['type'] = 'invite';

	$output = join( ' ', bboss_nouveau_get_groups_buttons( $args ) );

	ob_start();
	/**
	 * Fires inside the member group item action markup.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_group_invites_item_action' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_invite_buttons' ) && ! function_exists( 'bp_nouveau_groups_invite_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_invite_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_invite_buttons() instead.
	 */
	function bp_nouveau_groups_invite_buttons( $args = array() ) {
		return bboss_nouveau_groups_invite_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside the requests loop of the group's manage screen.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_groups_request_buttons( $args = array() ) {
	if ( empty( $GLOBALS['requests_template'] ) ) {
		return;
	}

	$args['type'] = 'request';

	$output = join( ' ', bboss_nouveau_get_groups_buttons( $args ) );

	ob_start();
	/**
	 * Fires inside the list of membership request actions.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_group_membership_requests_admin_item_action' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_request_buttons' ) && ! function_exists( 'bp_nouveau_groups_request_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_request_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_request_buttons() instead.
	 */
	function bp_nouveau_groups_request_buttons( $args = array() ) {
		return bboss_nouveau_groups_request_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Output the action buttons inside the manage members loop of the group's manage screen.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_groups_manage_members_buttons( $args = array() ) {
	if ( empty( $GLOBALS['members_template'] ) ) {
		return;
	}

	$args['type'] = 'manage_members';

	$output = join( ' ', bboss_nouveau_get_groups_buttons( $args ) );

	ob_start();
	/**
	 * Fires inside the display of a member admin item in group management area.
	 *
	 * @since BuddyPress 1.1.0
	 */
	do_action( 'bp_group_manage_members_admin_item' );
	$output .= ob_get_clean();

	if ( ! $output ) {
		return;
	}

	if ( ! $args ) {
		$args = array(
			'wrapper' => 'span',
			'classes' => array( 'small' ),
		);
	}

	bboss_nouveau_wrapper( array_merge( $args, array( 'output' => $output ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_manage_members_buttons' ) && ! function_exists( 'bp_nouveau_groups_manage_members_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_manage_members_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_manage_members_buttons() instead.
	 */
	function bp_nouveau_groups_manage_members_buttons( $args = array() ) {
		return bboss_nouveau_groups_manage_members_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the action buttons for the current group in the loop,
 * or the current displayed group.
 *
 * @since BuddyPress 3.0.0
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_get_groups_buttons( $args = array() ) {
	$type = ( ! empty( $args['type'] ) ) ? $args['type'] : 'group';

	// @todo Not really sure why BP Legacy needed to do this...
	if ( 'group' === $type && is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}

	$buttons = array();

	if ( ( 'loop' === $type || 'invite' === $type ) && isset( $GLOBALS['groups_template']->group ) ) {
		$group = $GLOBALS['groups_template']->group;
	} else {
		$group = bboss_groups_get_current_group();
	}

	if ( empty( $group->id ) ) {
		return $buttons;
	}

	/**
	 * If the 'container' is set to 'ul' set $parent_element to li,
	 * otherwise simply pass any value found in $args or set var false.
	 */
	if ( ! empty( $args['container'] ) && 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	} else {
		$parent_element = false;
	}

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor) o override & hardcode the
	 * 'element' string on $buttons array.
	 *
	 * Icons sets a class for icon display if not using the button element
	 */
	$icons = '';
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	} else {
		$button_element = 'a';
		$icons          = ' icons';
	}

	// If we pass through parent classes add them to $button array.
	$parent_class = '';
	if ( ! empty( $args['parent_attr']['class'] ) ) {
		$parent_class = $args['parent_attr']['class'];
	}

	// Invite buttons on member's invites screen.
	if ( 'invite' === $type ) {
		// Don't show button if not logged in or previously banned.
		if ( ! is_user_logged_in() || bboss_group_is_user_banned( $group ) || empty( $group->status ) ) {
			return $buttons;
		}

		// Setup Accept button attributes.
		$buttons['accept_invite'] = array(
			'id'                => 'accept_invite',
			'position'          => 5,
			'component'         => 'groups',
			'must_be_logged_in' => true,
			'parent_element'    => $parent_element,
			'link_text'         => esc_html__( 'Accept', 'buddyboss' ),
			'button_element'    => $button_element,
			'parent_attr'       => array(
				'id'    => '',
				'class' => $parent_class . ' ' . 'accept',
			),
			'button_attr'       => array(
				'id'    => '',
				'class' => 'button accept group-button accept-invite',
				'rel'   => '',
			),
		);

		// If button element set add nonce link to data-attr attr.
		if ( 'button' === $button_element ) {
			$buttons['accept_invite']['button_attr']['data-bp-nonce'] = esc_url( bboss_get_group_accept_invite_link() );
		} else {
			$buttons['accept_invite']['button_attr']['href'] = esc_url( bboss_get_group_accept_invite_link() );
		}

		// Setup Reject button attributes.
		$buttons['reject_invite'] = array(
			'id'                => 'reject_invite',
			'position'          => 15,
			'component'         => 'groups',
			'must_be_logged_in' => true,
			'parent_element'    => $parent_element,
			'link_text'         => esc_html__( 'Reject', 'buddyboss' ),
			'parent_attr'       => array(
				'id'    => '',
				'class' => $parent_class . ' ' . 'reject',
			),
			'button_element'    => $button_element,
			'button_attr'       => array(
				'id'    => '',
				'class' => 'button reject group-button reject-invite',
				'rel'   => '',
			),
		);

		// If button element set add nonce link to formaction attr.
		if ( 'button' === $button_element ) {
			$buttons['reject_invite']['button_attr']['data-bp-nonce'] = esc_url( bboss_get_group_reject_invite_link() );
		} else {
			$buttons['reject_invite']['button_attr']['href'] = esc_url( bboss_get_group_reject_invite_link() );
		}
		// Request button for the group's manage screen.
	} elseif ( 'request' === $type ) {
		// Setup Accept button attributes.
		$buttons['group_membership_accept'] = array(
			'id'                => 'group_membership_accept',
			'position'          => 5,
			'component'         => 'groups',
			'must_be_logged_in' => true,
			'parent_element'    => $parent_element,
			'link_text'         => esc_html__( 'Accept', 'buddyboss' ),
			'button_element'    => $button_element,
			'parent_attr'       => array(
				'id'    => '',
				'class' => $parent_class,
			),
			'button_attr'       => array(
				'id'    => '',
				'class' => 'button accept',
				'rel'   => '',
			),
		);

		// If button element set add nonce link to data-attr attr.
		if ( 'button' === $button_element ) {
			$buttons['group_membership_accept']['button_attr']['data-bp-nonce'] = esc_url( bboss_get_group_request_accept_link() );
		} else {
			$buttons['group_membership_accept']['button_attr']['href'] = esc_url( bboss_get_group_request_accept_link() );
		}

		$buttons['group_membership_reject'] = array(
			'id'                => 'group_membership_reject',
			'position'          => 15,
			'component'         => 'groups',
			'must_be_logged_in' => true,
			'parent_element'    => $parent_element,
			'button_element'    => $button_element,
			'link_text'         => esc_html__( 'Reject', 'buddyboss' ),
			'parent_attr'       => array(
				'id'    => '',
				'class' => $parent_class,
			),
			'button_attr'       => array(
				'id'    => '',
				'class' => 'button reject',
				'rel'   => '',
			),
		);

		// If button element set add nonce link to data-attr attr.
		if ( 'button' === $button_element ) {
			$buttons['group_membership_reject']['button_attr']['data-bp-nonce'] = esc_url( bboss_get_group_request_reject_link() );
		} else {
			$buttons['group_membership_reject']['button_attr']['href'] = esc_url( bboss_get_group_request_reject_link() );
		}

		/**
		 * Manage group members for the group's manage screen.
		 * The 'button_attr' keys 'href' & 'formaction' are set at the end of this array block
		 */
	} elseif ( 'manage_members' === $type && isset( $GLOBALS['members_template']->member->user_id ) ) {
		$user_id = $GLOBALS['members_template']->member->user_id;

		$buttons = array(
			'unban_member'  => array(
				'id'                => 'unban_member',
				'position'          => 5,
				'component'         => 'groups',
				'must_be_logged_in' => true,
				'parent_element'    => $parent_element,
				'button_element'    => $button_element,
				'link_text'         => esc_html__( 'Remove Ban', 'buddyboss' ),
				'parent_attr'       => array(
					'id'    => '',
					'class' => $parent_class,
				),
				'button_attr'       => array(
					'id'    => '',
					'class' => 'button confirm member-unban',
					'rel'   => '',
					'title' => '',
				),
			),
			'ban_member'    => array(
				'id'                => 'ban_member',
				'position'          => 15,
				'component'         => 'groups',
				'must_be_logged_in' => true,
				'parent_element'    => $parent_element,
				'button_element'    => $button_element,
				'link_text'         => esc_html__( 'Kick &amp; Ban', 'buddyboss' ),
				'parent_attr'       => array(
					'id'    => '',
					'class' => $parent_class,
				),
				'button_attr'       => array(
					'id'    => '',
					'class' => 'button confirm member-ban',
					'rel'   => '',
					'title' => '',
				),
			),
			'promote_mod'   => array(
				'id'                => 'promote_mod',
				'position'          => 25,
				'component'         => 'groups',
				'must_be_logged_in' => true,
				'parent_element'    => $parent_element,
				'parent_attr'       => array(
					'id'    => '',
					'class' => $parent_class,
				),
				'button_element'    => $button_element,
				'button_attr'       => array(
					'id'    => '',
					'class' => 'button confirm member-promote-to-mod',
					'rel'   => '',
					'title' => '',
				),
				/* translators: %s: label. */
				'link_text'         => sprintf( __( 'Promote to %s', 'buddyboss' ), bboss_get_group_role_label( $group->id, 'moderator_singular_label_name' ) ),
			),
			'promote_admin' => array(
				'id'                => 'promote_admin',
				'position'          => 35,
				'component'         => 'groups',
				'must_be_logged_in' => true,
				'parent_element'    => $parent_element,
				'button_element'    => $button_element,
				/* translators: %s: label. */
				'link_text'         => sprintf( __( 'Promote to co-%s', 'buddyboss' ), strtolower( bboss_get_group_role_label( $group->id, 'organizer_singular_label_name' ) ) ),
				'parent_attr'       => array(
					'id'    => '',
					'class' => $parent_class,
				),
				'button_attr'       => array(
					'href'  => esc_url( bboss_get_group_member_promote_admin_link() ),
					'id'    => '',
					'class' => 'button confirm member-promote-to-admin',
					'rel'   => '',
					'title' => '',
				),
			),
			'remove_member' => array(
				'id'                => 'remove_member',
				'position'          => 45,
				'component'         => 'groups',
				'must_be_logged_in' => true,
				'parent_element'    => $parent_element,
				'button_element'    => $button_element,
				'link_text'         => esc_html__( 'Remove from group', 'buddyboss' ),
				'parent_attr'       => array(
					'id'    => '',
					'class' => $parent_class,
				),
				'button_attr'       => array(
					'id'    => '',
					'class' => 'button confirm',
					'rel'   => '',
					'title' => '',
				),
			),
		);

		// If 'button' element is set add the nonce link to data-attr attr, else add it to the href.
		if ( 'button' === $button_element ) {
			$buttons['unban_member']['button_attr']['data-bp-nonce']  = bboss_get_group_member_unban_link( $user_id );
			$buttons['ban_member']['button_attr']['data-bp-nonce']    = bboss_get_group_member_ban_link( $user_id );
			$buttons['promote_mod']['button_attr']['data-bp-nonce']   = bboss_get_group_member_promote_mod_link();
			$buttons['promote_admin']['button_attr']['data-bp-nonce'] = bboss_get_group_member_promote_admin_link();
			$buttons['remove_member']['button_attr']['data-bp-nonce'] = bboss_get_group_member_remove_link( $user_id );
		} else {
			$buttons['unban_member']['button_attr']['href']  = bboss_get_group_member_unban_link( $user_id );
			$buttons['ban_member']['button_attr']['href']    = bboss_get_group_member_ban_link( $user_id );
			$buttons['promote_mod']['button_attr']['href']   = bboss_get_group_member_promote_mod_link();
			$buttons['promote_admin']['button_attr']['href'] = bboss_get_group_member_promote_admin_link();
			$buttons['remove_member']['button_attr']['href'] = bboss_get_group_member_remove_link( $user_id );
		}

		// Membership button on groups loop or single group's header. The `subscription` type has no
		// button here: BuddyBoss Add-ons adds it through the `bp_nouveau_get_groups_buttons` filter.
	} elseif ( 'subscription' !== $type ) {
		/*
		 * This filter workaround is waiting for a core adaptation
		 * so that we can directly get the groups button arguments
		 * instead of the button.
		 *
		 * See https://buddypress.trac.wordpress.org/ticket/7126
		 */
		add_filter( 'bp_get_group_join_button', 'bp_nouveau_groups_catch_button_args', 100, 1 );

		bboss_get_group_join_button( $group );

		remove_filter( 'bp_get_group_join_button', 'bp_nouveau_groups_catch_button_args', 100, 1 );

		if ( ! empty( bboss_nouveau()->groups->button_args ) ) {
			$button_args = bboss_nouveau()->groups->button_args;

			// If we pass through parent classes merge those into the existing ones.
			if ( $parent_class ) {
				$parent_class .= ' ' . $button_args['wrapper_class'];
			}

			// The join or leave group header button should default to 'button'
			// Reverse the earler button var to set default as 'button' not 'a'.
			if ( empty( $args['button_element'] ) ) {
				$button_element = 'button';
			}

			$buttons['group_membership'] = array(
				'id'                => 'group_membership',
				'position'          => 5,
				'component'         => $button_args['component'],
				'must_be_logged_in' => $button_args['must_be_logged_in'],
				'block_self'        => $button_args['block_self'],
				'parent_element'    => $parent_element,
				'button_element'    => $button_element,
				'link_text'         => $button_args['link_text'],
				'parent_attr'       => array(
					'id'    => $button_args['wrapper_id'],
					'class' => $parent_class,
				),
				'button_attr'       => array(
					'id'    => ! empty( $button_args['link_id'] ) ? $button_args['link_id'] : '',
					'class' => $button_args['link_class'] . ' button',
					'rel'   => ! empty( $button_args['link_rel'] ) ? $button_args['link_rel'] : '',
					'title' => '',
				),
			);

			if ( ! empty( $button_args['button_attr'] ) ) {
				foreach ( $button_args['button_attr'] as $title => $value ) {
					$buttons['group_membership']['button_attr'][ $title ] = $value;
				}
			}

			// If button element set add nonce 'href' link to data-attr attr.
			if ( 'button' === $button_element ) {
				$buttons['group_membership']['button_attr']['data-bp-nonce'] = $button_args['link_href'];
			} else {
				// Else this is an anchor so use an 'href' attr.
				$buttons['group_membership']['button_attr']['href'] = $button_args['link_href'];
			}

			unset( bboss_nouveau()->groups->button_args );
		}
	}

	// Exclude Kick & Ban button for the site admin.
	if ( 'manage_members' === $type && isset( $GLOBALS['members_template']->member->user_id ) ) {
		$user_id = $GLOBALS['members_template']->member->user_id;
		if ( user_can( $user_id, 'manage_options' ) ) {
			unset( $buttons['ban_member'] );
		}
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array  $buttons The list of buttons.
	 * @param int    $group   The current group object.
	 * @param string $type    Whether we're displaying a groups loop or a groups single item.
	 */
	$buttons_group = apply_filters( 'bp_nouveau_get_groups_buttons', $buttons, $group, $type );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->groups->group_buttons ) || ! is_a( bboss_nouveau()->groups->group_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                               = true;
		bboss_nouveau()->groups->group_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first entry, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->groups->group_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->groups->group_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	// Remove buttons according to the user's membership type.
	if ( 'manage_members' === $type && isset( $GLOBALS['members_template'] ) ) {
		if ( bboss_get_group_member_is_banned() ) {
			unset( $return['ban_member'], $return['promote_mod'], $return['promote_admin'] );
		} else {
			unset( $return['unban_member'] );
		}
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array $return The list of buttons.
	 * @param int   $group  The current group object.
	 *
	 * @parem string $type    Whether we're displaying a groups loop or a groups single item.
	 */
	do_action_ref_array( 'bp_nouveau_return_groups_buttons', array( &$return, $group, $type ) );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_groups_buttons' ) && ! function_exists( 'bp_nouveau_get_groups_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_groups_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_groups_buttons() instead.
	 */
	function bp_nouveau_get_groups_buttons( $args = array() ) {
		return bboss_nouveau_get_groups_buttons( $args );
	}
}
// @bbwt-com-end compat-layer



/**
 * Get the action buttons for the current group in the loop,
 * or the current displayed group.
 *
 * @since BuddyBoss 1.7.3
 *
 * @param array $args Optional. See bboss_nouveau_wrapper() for the description of parameters.
 */
function bboss_nouveau_get_groups_bubble_buttons( $args = array() ) {
	$type = ( ! empty( $args['type'] ) ) ? $args['type'] : 'group';

	// @todo Not really sure why BP Legacy needed to do this...
	if ( 'group' === $type && is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
		return;
	}

	$buttons = array();

	if ( ( 'loop' === $type || 'invite' === $type ) && isset( $GLOBALS['groups_template']->group ) ) {
		$group = $GLOBALS['groups_template']->group;
	} else {
		$group = bboss_groups_get_current_group();
	}

	if ( empty( $group->id ) ) {
		return $buttons;
	}

	/*
	* If the 'container' is set to 'ul' set $parent_element to li,
	* otherwise simply pass any value found in $args or set var false.
	*/
	if ( ! empty( $args['container'] ) && 'ul' === $args['container'] ) {
		$parent_element = 'li';
	} elseif ( ! empty( $args['parent_element'] ) ) {
		$parent_element = $args['parent_element'];
	} else {
		$parent_element = false;
	}

	/*
	 * If we have an arg value for $button_element passed through
	 * use it to default all the $buttons['button_element'] values
	 * otherwise default to 'a' (anchor) o override & hardcode the
	 * 'element' string on $buttons array.
	 *
	 * Icons sets a class for icon display if not using the button element
	 */
	$icons = '';
	if ( ! empty( $args['button_element'] ) ) {
		$button_element = $args['button_element'];
	} else {
		$button_element = 'a';
		$icons          = ' icons';
	}

	// If we pass through parent classes add them to $button array.
	$parent_class = '';
	if ( ! empty( $args['parent_attr']['class'] ) ) {
		$parent_class = $args['parent_attr']['class'];
	}

	if ( bboss_is_active( 'moderation' ) && bboss_is_group_single() && is_user_logged_in() ) {
		$buttons['group_report'] = bboss_moderation_get_report_button(
			array(
				'id'                => 'group_report',
				'position'          => 50,
				'component'         => 'moderation',
				'parent_element'    => $parent_element,
				'parent_attr'       => array(
					'id'    => ! empty( $button_args['wrapper_id'] ) ? $button_args['wrapper_id'] : '',
					'class' => $parent_class,
				),
				'must_be_logged_in' => true,
				'button_element'    => $button_element,
				'button_attr'       => array(
					'data-bp-content-id'   => $group->id,
					'data-bp-content-type' => BBoss_Moderation_Groups::$moderation_type,
				),
			),
			false
		);
	}

	/**
	 * Filter to add your buttons, use the position argument to choose where to insert it.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array  $buttons The list of buttons.
	 * @param int    $group   The current group object.
	 * @param string $type    Whether we're displaying a groups loop or a groups single item.
	 */
	$buttons_group = apply_filters( 'bb_nouveau_get_groups_bubble_buttons', $buttons, $group, $type );

	if ( ! $buttons_group ) {
		return $buttons;
	}

	// It's the first entry of the loop, so build the Group and sort it.
	if ( ! isset( bboss_nouveau()->groups->group_buttons ) || ! is_a( bboss_nouveau()->groups->group_buttons, 'BBoss_Buttons_Group' ) ) {
		$sort                               = true;
		bboss_nouveau()->groups->group_buttons = new BBoss_Buttons_Group( $buttons_group );

		// It's not the first entry, the order is set, we simply need to update the Buttons Group.
	} else {
		$sort = false;
		bboss_nouveau()->groups->group_buttons->update( $buttons_group );
	}

	$return = bboss_nouveau()->groups->group_buttons->get( $sort );

	if ( ! $return ) {
		return array();
	}

	/**
	 * Leave a chance to adjust the $return
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @param array  $return  The list of buttons.
	 * @param int    $group   The current group object.
	 * @parem string $type    Whether we're displaying a groups loop or a groups single item.
	 */
	do_action_ref_array( 'bb_nouveau_return_groups_bubble_buttons', array( &$return, $group, $type ) );

	return $return;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_get_groups_bubble_buttons' ) && ! function_exists( 'bb_nouveau_get_groups_bubble_buttons' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_get_groups_bubble_buttons()}.
	 *
	 * @deprecated Use bboss_nouveau_get_groups_bubble_buttons() instead.
	 */
	function bb_nouveau_get_groups_bubble_buttons( $args = array() ) {
		return bboss_nouveau_get_groups_bubble_buttons( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the group has metas or a specific meta value.
 *
 * @since BuddyPress 3.0.0
 *
 * @return bool True if the group has meta. False otherwise.
 */
function bboss_nouveau_group_has_meta( $meta_key = '' ) {
    $group_meta = bboss_nouveau_get_group_meta();

    if ( ! $meta_key ) {
        return (bool) $group_meta;
    }

    return ! empty( $group_meta[ $meta_key ] );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_has_meta' ) && ! function_exists( 'bp_nouveau_group_has_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_has_meta()}.
	 *
	 * @deprecated Use bboss_nouveau_group_has_meta() instead.
	 */
	function bp_nouveau_group_has_meta( $meta_key = '' ) {
		return bboss_nouveau_group_has_meta( $meta_key );
	}
}
// @bbwt-com-end compat-layer


/**
 * Does the group have extra meta?
 *
 * @since BuddyPress 3.0.0
 *
 * @return bool True if the group has meta. False otherwise.
 */
function bboss_nouveau_group_has_meta_extra() {
	return (bool) bboss_nouveau_get_hooked_group_meta();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_has_meta_extra' ) && ! function_exists( 'bp_nouveau_group_has_meta_extra' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_has_meta_extra()}.
	 *
	 * @deprecated Use bboss_nouveau_group_has_meta_extra() instead.
	 */
	function bp_nouveau_group_has_meta_extra() {
		return bboss_nouveau_group_has_meta_extra();
	}
}
// @bbwt-com-end compat-layer


/**
 * Display the group meta.
 *
 * @since BuddyPress 3.0.0
 *
 * @return string HTML Output.
 */
function bboss_nouveau_group_meta() {
	$meta = bboss_nouveau_get_group_meta();

	if ( ! bboss_is_group() ) {
		echo join( ' / ', array_map( 'wp_kses', (array) $meta, array( 'span' => array( 'class' => array() ) ) ) );
	} else {

		/*
		 * Lets return an object not echo an array here for the single groups,
		 * more flexible for the template!!?? ~hnla
		 *
		 * @todo Paul says that a function that prints and/or returns a value,
		 * depending on global state, is madness. This needs changing.
		 */
		return (object) bboss_nouveau_get_group_meta();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_meta' ) && ! function_exists( 'bp_nouveau_group_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_meta()}.
	 *
	 * @deprecated Use bboss_nouveau_group_meta() instead.
	 */
	function bp_nouveau_group_meta() {
		return bboss_nouveau_group_meta();
	}
}
// @bbwt-com-end compat-layer


	/**
	 * Get the group meta.
	 *
	 * @since BuddyPress 3.0.0
	 *
	 * @return array The group meta.
	 */
	function bboss_nouveau_get_group_meta() {
		/*
		 * @todo For brevity required approapriate markup is added here as strings
		 * this needs to be either filterable or the function needs to be able to accept
		 * & parse args!
		 */
		$meta     = array();
		$is_group = bboss_is_group();

		if ( ! empty( $GLOBALS['groups_template']->group ) ) {
			$group = $GLOBALS['groups_template']->group;
		}

		if ( empty( $group->id ) ) {
			return $meta;
		}

		if ( empty( $group->template_meta ) ) {
			// It's a single group
			if ( $is_group ) {
					$meta = array(
						'status'          =>  bboss_get_group_type(),
						//'group_type_list' =>  bp_get_group_type_list(),
						'description'     =>  bboss_get_group_description(),
					);

				// Make sure to include hooked meta.
				$extra_meta = bboss_nouveau_get_hooked_group_meta();

				if ( $extra_meta ) {
					$meta['extra'] = $extra_meta;
				}

			// We're in the groups loop
			} else {
				$meta = array(
					'status' => bboss_get_group_type(),
					'count'  => bboss_get_group_member_count(),
				);
			}

			/**
			 * Filter to add/remove Group meta.
			 *
			 * @since BuddyPress 3.0.0
			 *
			 * @param array  $meta     The list of meta to output.
			 * @param object $group    The current Group of the loop object.
			 * @param bool   $is_group True if a single group is displayed. False otherwise.
			 */
			$group->template_meta = apply_filters( 'bp_nouveau_get_group_meta', $meta, $group, $is_group );
		}

		return $group->template_meta;
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_nouveau_get_group_meta' ) && ! function_exists( 'bp_nouveau_get_group_meta' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_nouveau_get_group_meta()}.
		 *
		 * @deprecated Use bboss_nouveau_get_group_meta() instead.
		 */
		function bp_nouveau_get_group_meta() {
			return bboss_nouveau_get_group_meta();
		}
	}
	// @bbwt-com-end compat-layer


/**
 * Load the appropriate content for the single group pages
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_group_template_part() {
	/**
	 * Fires before the display of the group home body.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_group_body' );

	$bp_is_group_home = bboss_is_group_home();

	if ( $bp_is_group_home && ! bboss_current_user_can( 'groups_access_group' ) ) {
		/**
		 * Fires before the display of the group status message.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_before_group_status_message' );
		?>

		<div id="message" class="info">
			<p><?php bboss_group_status_message(); ?></p>
		</div>

		<?php

		/**
		 * Fires after the display of the group status message.
		 *
		 * @since BuddyPress 1.1.0
		 */
		do_action( 'bp_after_group_status_message' );

	// We have a front template, Use BuddyPress function to load it.
	} elseif ( $bp_is_group_home && false !== bboss_groups_get_front_template() ) {
		bboss_groups_front_template_part();

	// Otherwise use BP_Nouveau template hierarchy
	} else {
		$template = 'plugins';

		// the home page
		if ( $bp_is_group_home ) {
			if ( bboss_is_active( 'activity' ) ) {
				$template = 'activity';
			} else {
				$template = 'members';
			}

		// Not the home page
		} elseif ( bboss_is_group_admin_page() ) {
			$template = 'admin';
		} elseif ( bboss_is_group_activity() ) {
			$template = 'activity';
		} elseif ( bboss_is_group_members() ) {
			$template = 'members';
		} elseif ( bboss_is_group_subgroups() ) {
			$template = 'subgroups';
		} elseif ( bboss_is_group_invites() ) {
			$template = 'invite';
		} elseif ( bboss_is_group_membership_request() ) {
			$template = 'request-membership';
		} elseif ( bboss_is_group_media() ) {
			$template = 'photos';
		} elseif ( bboss_is_group_albums() ) {
			$template = 'albums';
			// @bbwt-com-start addons-media
		} elseif ( bboss_is_active( 'document' ) && bboss_is_group_folders() ) {
			$template = 'documents';
			// @bbwt-com-end addons-media
			// @bbwt-com-start addons-media
		} elseif ( bboss_is_active( 'document' ) && bboss_is_group_document() ) {
			$template = 'documents';
			// @bbwt-com-end addons-media
		} elseif ( true === bboss_disable_group_messages() && bboss_is_group_messages() ) {
			$template = 'messages';
			// @bbwt-com-start addons-media
		} elseif ( bboss_is_active( 'video' ) && bboss_is_group_video() ) {
			$template = 'videos';
			// @bbwt-com-end addons-media
			// @bbwt-com-start addons-media
		} elseif ( bboss_is_group_video_albums() ) {
			$template = 'albums';
			// @bbwt-com-end addons-media
		}

		bboss_nouveau_group_get_template_part( $template );
	}

	/**
	 * Fires after the display of the group home body.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_group_body' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_template_part' ) && ! function_exists( 'bp_nouveau_group_template_part' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_template_part()}.
	 *
	 * @deprecated Use bboss_nouveau_group_template_part() instead.
	 */
	function bp_nouveau_group_template_part() {
		return bboss_nouveau_group_template_part();
	}
}
// @bbwt-com-end compat-layer


/**
 * Use the appropriate Group header and enjoy a template hierarchy
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_group_header_template_part() {
	$template = 'group-header';

	if ( bboss_group_use_cover_image_header() ) {
		$template = 'cover-image-header';
	}

	/**
	 * Fires before the display of a group's header.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_before_group_header' );

	// Get the template part for the header
	bboss_nouveau_group_get_template_part( $template );

	/**
	 * Fires after the display of a group's header.
	 *
	 * @since BuddyPress 1.2.0
	 */
	do_action( 'bp_after_group_header' );

	bboss_nouveau_template_notices();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_group_header_template_part' ) && ! function_exists( 'bp_nouveau_group_header_template_part' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_group_header_template_part()}.
	 *
	 * @deprecated Use bboss_nouveau_group_header_template_part() instead.
	 */
	function bp_nouveau_group_header_template_part() {
		return bboss_nouveau_group_header_template_part();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a link to set the Group's default front page and directly
 * reach the Customizer section where it's possible to do it.
 *
 * @since BuddyPress 3.0.0
 *
 * @return string HTML Output
 */
function bboss_nouveau_groups_get_customizer_option_link() {
	return bboss_nouveau_get_customizer_link(
		array(
			'object'    => 'group',
			'autofocus' => 'bp_nouveau_group_front_page',
			'text'      => __( 'Groups default front page', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_get_customizer_option_link' ) && ! function_exists( 'bp_nouveau_groups_get_customizer_option_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_get_customizer_option_link()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_get_customizer_option_link() instead.
	 */
	function bp_nouveau_groups_get_customizer_option_link() {
		return bboss_nouveau_groups_get_customizer_option_link();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a link to set the Group's front page widgets and directly
 * reach the Customizer section where it's possible to do it.
 *
 * @since BuddyPress 3.0.0
 *
 * @return string HTML Output
 */
function bboss_nouveau_groups_get_customizer_widgets_link() {
	return bboss_nouveau_get_customizer_link(
		array(
			'object'    => 'group',
			'autofocus' => 'sidebar-widgets-sidebar-buddypress-groups',
			'text'      => __( 'widgets (content blocks)', 'buddyboss' ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_groups_get_customizer_widgets_link' ) && ! function_exists( 'bp_nouveau_groups_get_customizer_widgets_link' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_groups_get_customizer_widgets_link()}.
	 *
	 * @deprecated Use bboss_nouveau_groups_get_customizer_widgets_link() instead.
	 */
	function bp_nouveau_groups_get_customizer_widgets_link() {
		return bboss_nouveau_groups_get_customizer_widgets_link();
	}
}
// @bbwt-com-end compat-layer


 /**
  * Output "checked" attribute to determine if the group type should be checked.
  *
  * @since BuddyPress 3.2.0
  *
  * @param object $type Group type object. See bboss_groups_get_group_type_object().
  */
 function bboss_nouveau_group_type_checked( $type = null ) {
     if ( ! is_object( $type ) ) {
         return;
     }

     // Group creation screen requires a different check.
     if ( bboss_is_group_create() ) {
         checked( true, ! empty( $type->create_screen_checked ) );
     } elseif ( bboss_is_group() ) {
         checked( bboss_groups_has_group_type( bboss_get_current_group_id(), $type->name ) );
     }
 }
 // @bbwt-com-start compat-layer
 // bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
 if ( function_exists( 'bboss_nouveau_group_type_checked' ) && ! function_exists( 'bp_nouveau_group_type_checked' ) ) {
 	/**
 	 * Backward-compatible alias of {@see bboss_nouveau_group_type_checked()}.
 	 *
 	 * @deprecated Use bboss_nouveau_group_type_checked() instead.
 	 */
 	function bp_nouveau_group_type_checked( $type = null ) {
 		return bboss_nouveau_group_type_checked( $type );
 	}
 }
 // @bbwt-com-end compat-layer



/**
 * Adds the "Notify group members of these changes" checkbox to the Manage > Details panel.
 *
 * See #7837 for background on why this technique is required.
 *
 * @since BuddyPress 4.0.0
 */
function bboss_nouveau_add_notify_group_members_checkbox() {

	if ( ! bboss_enabled_legacy_email_preference() ) {

		$is_enabled_admin = bboss_get_modern_notification_admin_settings_is_enabled( 'bb_groups_details_updated', 'groups' );

		if ( $is_enabled_admin ) {
			printf(
				'<p class="bp-controls-wrap">
                    <input type="checkbox" name="group-notify-members" id="group-notify-members" class="bs-styled-checkbox" value="1" checked />
                    <label for="group-notify-members" class="bp-label-text">%s</label>
                </p>',
				esc_html__( 'Notify group members of these changes', 'buddyboss' )
			);
		}
	} else {
		printf(
			'<p class="bp-controls-wrap">
                <input type="checkbox" name="group-notify-members" id="group-notify-members" class="bs-styled-checkbox" value="1" />
                <label for="group-notify-members" class="bp-label-text">%s</label>
            </p>',
			esc_html__( 'Notify group members of these changes via email', 'buddyboss' )
		);
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_add_notify_group_members_checkbox' ) && ! function_exists( 'bp_nouveau_add_notify_group_members_checkbox' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_add_notify_group_members_checkbox()}.
	 *
	 * @deprecated Use bboss_nouveau_add_notify_group_members_checkbox() instead.
	 */
	function bp_nouveau_add_notify_group_members_checkbox() {
		return bboss_nouveau_add_notify_group_members_checkbox();
	}
}
// @bbwt-com-end compat-layer

add_action( 'groups_custom_group_fields_editable', 'bp_nouveau_add_notify_group_members_checkbox', 20 );
