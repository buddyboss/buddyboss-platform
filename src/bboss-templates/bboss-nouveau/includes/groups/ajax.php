<?php
/**
 * Groups Ajax functions
 *
 * @since   BuddyPress 3.0.0
 * @version 3.1.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function () {

		$ajax_actions = array(
			array(
				'groups_filter' => array(
					'function' => 'bboss_nouveau_ajax_object_template_loader',
					'nopriv'   => true,
				),
			),
			array(
				'groups_join_group' => array(
					'function' => 'bboss_nouveau_ajax_joinleave_group',
					'nopriv'   => false,
				),
			),
			array(
				'groups_leave_group' => array(
					'function' => 'bboss_nouveau_ajax_joinleave_group',
					'nopriv'   => false,
				),
			),
			array(
				'groups_accept_invite' => array(
					'function' => 'bboss_nouveau_ajax_joinleave_group',
					'nopriv'   => false,
				),
			),
			array(
				'groups_reject_invite' => array(
					'function' => 'bboss_nouveau_ajax_joinleave_group',
					'nopriv'   => false,
				),
			),
			array(
				'groups_request_membership' => array(
					'function' => 'bboss_nouveau_ajax_joinleave_group',
					'nopriv'   => false,
				),
			),
			array(
				'groups_get_group_potential_invites' => array(
					'function' => 'bboss_nouveau_ajax_get_users_to_invite',
					'nopriv'   => false,
				),
			),
			array(
				'groups_get_group_members_listing' => array(
					'function' => 'bboss_nouveau_ajax_groups_get_group_members_listing',
					'nopriv'   => false,
				),
			),
			array(
				'groups_get_group_members_send_message' => array(
					'function' => 'bboss_nouveau_ajax_groups_send_message',
					'nopriv'   => false,
				),
			),
			array(
				'groups_send_group_invites' => array(
					'function' => 'bboss_nouveau_ajax_send_group_invites',
					'nopriv'   => false,
				),
			),
			array(
				'groups_delete_group_invite' => array(
					'function' => 'bboss_nouveau_ajax_remove_group_invite',
					'nopriv'   => false,
				),
			),
		);

		foreach ( $ajax_actions as $ajax_action ) {
			$action = key( $ajax_action );

			add_action( bboss_ajax_action_hook( $action ), $ajax_action[ $action ]['function'] );

			if ( ! empty( $ajax_action[ $action ]['nopriv'] ) ) {
				add_action( bboss_ajax_action_hook( $action, true ), $ajax_action[ $action ]['function'] );
			}
		}
	},
	12
);

/**
 * Join or leave a group when clicking the "join/leave" button via a POST request.
 *
 * @since BuddyPress 3.0.0
 * @return string HTML
 */
function bboss_nouveau_ajax_joinleave_group() {
	$response = array(
		'feedback' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'There was a problem performing this action. Please try again.', 'buddyboss' ) ),
	);

	// Bail if not a POST action.
	if ( ! bboss_is_post_request() || empty( $_POST['action'] ) ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_POST['nonce'] ) || empty( $_POST['item_id'] ) || ! bboss_is_active( 'groups' ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce
	$nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
	$check = 'bp_nouveau_groups';

	// Use a specific one for actions needed it
	if ( ! empty( $_POST['_wpnonce'] ) && ! empty( $_POST['action'] ) ) {
		$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		$check = sanitize_text_field( wp_unslash( $_POST['action'] ) );
	}

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	// Cast gid as integer.
	$group_id = (int) $_POST['item_id'];

	$errors = array(
		'cannot' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'You cannot join this group.', 'buddyboss' ) ),
		'member' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'You are already a member of the group.', 'buddyboss' ) ),
	);

	if ( bboss_groups_is_user_banned( bboss_loggedin_user_id(), $group_id ) ) {
		$response['feedback'] = $errors['cannot'];

		wp_send_json_error( $response );
	}

	// Validate and get the group
	$group = bboss_groups_get_group( array( 'group_id' => $group_id ) );

	if ( empty( $group->id ) ) {
		wp_send_json_error( $response );
	}

	// Manage all button's possible actions here.
	switch ( sanitize_text_field( wp_unslash( $_POST['action'] ) ) ) {

		case 'groups_accept_invite':
			if ( ! bboss_groups_check_user_has_invite( bboss_loggedin_user_id(), $group_id ) ) {
				wp_send_json_error( $response );
			}

			if ( ! bboss_groups_accept_invite( bboss_loggedin_user_id(), $group_id ) ) {
				$response = array(
					'feedback' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Group invitation could not be accepted.', 'buddyboss' ) ),
					'type'     => 'error',
				);

			} else {
				if ( bboss_is_active( 'activity' ) ) {
					bboss_groups_record_activity(
						array(
							'type'    => 'joined_group',
							'item_id' => $group->id,
						)
					);
				}

				// User is now a member of the group
				$group->is_member = '1';

				$response = array(
					'feedback'  => sprintf( '<div class="bp-feedback success"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Group invite accepted.', 'buddyboss' ) ),
					'type'      => 'success',
					'is_user'   => bboss_is_user(),
					'contents'  => bboss_get_group_join_button( $group ),
					'is_group'  => bboss_is_group(),
					'group_url' => bboss_get_group_permalink( $group ),
				);
			}
			break;

		case 'groups_reject_invite':
			if ( ! bboss_groups_reject_invite( bboss_loggedin_user_id(), $group_id ) ) {
				$response = array(
					'feedback' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Group invite could not be rejected', 'buddyboss' ) ),
					'type'     => 'error',
				);
			} else {
				$response = array(
					'feedback'  => sprintf( '<div class="bp-feedback success"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Group invite rejected', 'buddyboss' ) ),
					'type'      => 'success',
					'is_user'   => bboss_is_user(),
					'group_url' => bboss_get_group_permalink( $group ),
				);
			}
			break;

		case 'groups_join_group':
			if ( bboss_groups_is_user_member( bboss_loggedin_user_id(), $group->id ) ) {
				$response = array(
					'feedback' => $errors['member'],
					'type'     => 'error',
				);
			} elseif ( 'public' !== $group->status ) {
				$response = array(
					'feedback' => $errors['cannot'],
					'type'     => 'error',
				);
			} elseif ( ! bboss_groups_join_group( $group->id ) ) {
				$response = array(
					'feedback' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Error joining this group.', 'buddyboss' ) ),
					'type'     => 'error',
				);
			} else {
				// User is now a member of the group
				$group->is_member = '1';

				$response = array(
					'contents' => bboss_get_group_join_button( $group ),
					'is_group' => bboss_is_group(),
					'type'     => 'success',
				);
			}
			break;

		case 'groups_request_membership':
			if ( ! bboss_groups_send_membership_request(
				array(
					'user_id'  => bboss_loggedin_user_id(),
					'group_id' => $group->id,
				)
			) ) {
				$response = array(
					'feedback' => sprintf(
						'<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>',
						esc_html__( 'Error requesting membership.', 'buddyboss' )
					),
					'type'     => 'error',
				);
			} else {
				// Request is pending
				$group->is_pending = '1';

				$response = array(
					'contents'  => bboss_get_group_join_button( $group ),
					'is_group'  => bboss_is_group(),
					'type'      => 'success',
					'group_url' => ( bboss_is_group() ? bboss_get_group_permalink( $group ) : '' ),
				);
			}
			break;

		case 'groups_leave_group':
			if ( ! bboss_groups_leave_group( $group->id ) ) {
				$response = array(
					'feedback' => sprintf( '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>%s</p></div>', esc_html__( 'Error leaving group.', 'buddyboss' ) ),
					'type'     => 'error',
				);
			} else {
				// User is no more a member of the group
				$group->is_member = '0';
				$bp               = bboss();

				/**
				 * When inside the group or in the loggedin user's group memberships screen
				 * we need to reload the page.
				 */
				$bp_is_group = bboss_is_group() || ( bboss_is_user_groups() && bboss_is_my_profile() );

				$response = array(
					'contents'  => bboss_get_group_join_button( $group ),
					'is_group'  => $bp_is_group,
					'is_parent' => ! empty( bboss_get_descendent_groups( $group->id ) ) ? true : false,
					'type'      => 'success',
				);

				if ( 'hidden' === $group->status ) {
					$response['group_url'] = esc_url( bboss_get_groups_directory_permalink() );
				}

				// Reset the message if not in a Group or in a loggedin user's group memberships one!
				if ( ! $bp_is_group && isset( $bp->template_message ) && isset( $bp->template_message_type ) ) {
					unset( $bp->template_message, $bp->template_message_type );

					@setcookie( 'bp-message', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
					@setcookie( 'bp-message-type', false, time() - 1000, COOKIEPATH, COOKIE_DOMAIN, is_ssl() );
				}
			}
			break;
	}

	/**
	 * Filters change the success/fail message.
	 *
	 * @since BuddyBoss 1.5.0
	 *
	 * @param array $response Array of response message.
	 * @param int   $group_id Group id.
	 */
	$response = apply_filters( 'bp_nouveau_ajax_joinleave_group', $response, $group_id );

	if ( 'error' === $response['type'] ) {
		wp_send_json_error( $response );
	}

	wp_send_json_success( $response );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_joinleave_group' ) && ! function_exists( 'bp_nouveau_ajax_joinleave_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_joinleave_group()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_joinleave_group() instead.
	 */
	function bp_nouveau_ajax_joinleave_group() {
		return bboss_nouveau_ajax_joinleave_group();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX get list of members to invite to group.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_ajax_get_users_to_invite() {
	$bp = bboss();

	$response = array(
		'feedback' => __( 'There was a problem performing this action. Please try again.', 'buddyboss' ),
		'type'     => 'error',
	);

	if ( empty( $_POST['nonce'] ) ) {
		wp_send_json_error( $response );
	}

	// Use default nonce
	$nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
	$check = 'bp_nouveau_groups';

	// Use a specific one for actions needed it
	if ( ! empty( $_POST['_wpnonce'] ) && ! empty( $_POST['action'] ) ) {
		$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		$check = sanitize_text_field( wp_unslash( $_POST['action'] ) );
	}

	// Nonce check!
	if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $check ) ) {
		wp_send_json_error( $response );
	}

	$request = bboss_parse_args(
		map_deep( $_POST, 'bboss_sanitize_posted_content' ),
		array(
			'scope' => 'members',
		)
	);

	if ( 'groups_get_group_potential_invites' === $request['action'] ) {

		$group_type = bboss_groups_get_group_type( $request['group_id'] );

		// Include profile type if in Group Types > E.g Team > Group Invites ( Meta Box ) specific profile type selected.
		if ( false !== $group_type ) {
			$group_type_id             = bboss_group_get_group_type_id( $group_type );
			$get_selected_member_types = get_post_meta( $group_type_id, '_bp_group_type_enabled_member_type_group_invites', true );
			if ( isset( $get_selected_member_types ) && ! empty( $get_selected_member_types ) ) {
				if ( is_array( $get_selected_member_types ) ) {
					$request['member_type'] = implode( ',', $get_selected_member_types );
				} elseif ( 'none' === $get_selected_member_types ) {
					// 'none' means no member types are allowed to invite — use a non-existent type to return zero results.
					$request['member_type'] = 'none';
				}
			}
		}

		// Include users ( Restrict group invites to only members of who already exists in parent group ) in BuddyBoss > Settings > Social Groups > Group Hierarchies
		// if ( false !== $group_type ) {
		if ( true === bboss_enable_group_hierarchies() ) {
			if ( true === bboss_enable_group_restrict_invites() ) {
				$parent_group_id = bboss_get_parent_group_id( $request['group_id'] );
				if ( $parent_group_id > 0 ) {
					$members_query      = bboss_groups_get_group_members(
						array(
							'group_id'            => $parent_group_id,
							'exclude_admins_mods' => false,
						)
					);
					$members            = wp_list_pluck( $members_query['members'], 'ID' );
					$request['include'] = implode( ',', $members );

					if ( empty( $request['include'] ) ) {
						wp_send_json_error(
							array(
								'feedback' => __( 'No members found in parent group.', 'buddyboss' ),
								'type'     => 'info',
							)
						);
					}
				}
			}
		}
		// }

		// Exclude users if ( Restrict invites if user already in other same group type ) is checked
		if ( false !== $group_type ) {
			$group_type_id                         = bboss_group_get_group_type_id( $group_type );
			$meta                                  = get_post_custom( $group_type_id );
			$get_restrict_invites_same_group_types = isset( $meta['_bp_group_type_restrict_invites_user_same_group_type'] ) ? intval( $meta['_bp_group_type_restrict_invites_user_same_group_type'][0] ) : 0;
			if ( 1 === $get_restrict_invites_same_group_types ) {
				$group_arr = bboss_get_group_ids_by_group_types( $group_type );
				if ( isset( $group_arr ) && ! empty( $group_arr ) ) {
					$group_arr = wp_list_pluck( $group_arr, 'id' );
					if ( ( $key = array_search( $request['group_id'], $group_arr ) ) !== false ) {
						unset( $group_arr[ $key ] );
					}
					$member_arr = array();
					foreach ( $group_arr as $group_id ) {
						$members_query = bboss_groups_get_group_members(
							array(
								'group_id' => $group_id,
							)
						);
						$members_list  = wp_list_pluck( $members_query['members'], 'ID' );
						foreach ( $members_list as $id ) {
							$member_arr[] = $id;
						}
					}
					$member_arr = array_unique( $member_arr );
					if ( isset( $members ) && ! empty( $members ) ) {
						$members            = array_diff( $members, $member_arr );
						$request['include'] = implode( ',', $members );
					}
					$request['exclude'] = implode( ',', $member_arr );
				}
			}
		}
		$request = apply_filters( 'bboss_groups_get_group_potential_invites_requests_args', $request );
		// @bbwt-com-start legacy-hook-names
		$request = apply_filters( 'groups_get_group_potential_invites_requests_args', $request );
		// @bbwt-com-end legacy-hook-names
	}

	$bp->groups->invites_scope = 'members';
	$message                   = __( 'Select members to invite by clicking the + button next to each member.', 'buddyboss' );

	if ( 'friends' === $request['scope'] ) {
		$request['user_id']        = bboss_loggedin_user_id();
		$bp->groups->invites_scope = 'friends';
		$message                   = __( 'Select which connections to invite by clicking the + button next to each member.', 'buddyboss' );
	}

	if ( 'invited' === $request['scope'] ) {

		if ( ! bboss_group_has_invites(
			array(
				'user_id'  => 'any',
				'group_id' => $request['group_id'],
			)
		) ) {

			if ( isset( $request ) && isset( $request['search_terms'] ) && '' !== $request['search_terms'] ) {
				// This message displays if you search in pending invites screen and if no results found in search.
				wp_send_json_error(
					array(
						'feedback' => __( 'All members already received invitations.', 'buddyboss' ),
						'type'     => 'info',
					)
				);
			} else {
				// This message displays when pending invites screen doesn't have any users invitation.
				wp_send_json_error(
					array(
						'feedback' => __( 'No pending group invitations found.', 'buddyboss' ),
						'type'     => 'info',
					)
				);
			}
		}

		$request['is_confirmed']   = false;
		$bp->groups->invites_scope = 'invited';
		$message                   = __( 'You can view the group\'s pending invitations from this screen.', 'buddyboss' );
	}

	$potential_invites = bboss_nouveau_get_group_potential_invites( $request );

	if ( empty( $potential_invites->users ) ) {
		if ( isset( $request ) && isset( $request['search_terms'] ) && '' !== $request['search_terms'] ) {
			// This message displays if you search in Pending Invites screen and if no results found.
			$error = array(
				'feedback' => __( 'No members found.', 'buddyboss' ),
				'type'     => 'info',
			);
		} else {
			if ( isset( $request ) && isset( $request['search_terms'] ) && '' !== $request['search_terms'] && 'members' === $bp->groups->invites_scope ) {
				// This message displays in Send Invites screen in Members tab, if you search members and if no results found.
				$error = array(
					'feedback' => __( 'No members found.', 'buddyboss' ),
					'type'     => 'info',
				);
			} elseif ( isset( $request ) && ! isset( $request['search_terms'] ) && 'members' === $bp->groups->invites_scope ) {
				// This message displays when all site members are in the group, already invited or already requested to join.
				$error = array(
					'feedback' => __( 'All site members are already members of this group, or have already received an invite to join this group, or have requested to join it.', 'buddyboss' ),
					'type'     => 'info',
				);
			} else {
				// General default message.
				$error = array(
					'feedback' => __( 'No members found.', 'buddyboss' ),
					'type'     => 'info',
				);
			}
		}

		if ( 'friends' === $bp->groups->invites_scope ) {
			if ( isset( $request ) && isset( $request['search_terms'] ) && '' !== $request['search_terms'] ) {
				// This message displays if you search in Send Invites screen and if no results found.
				$error = array(
					'feedback' => __( 'No members found.', 'buddyboss' ),
					'type'     => 'info',
				);
			} else {
				// This message displays when all of your connections are in the group, already invited or already requested to join.
				$error = array(
					'feedback' => __( 'All your connections are already members of this group, or have already received an invite to join this group, or have requested to join it.', 'buddyboss' ),
					'type'     => 'info',
				);
			}

			// This message displays if you have no connections.
			if ( 0 === (int) bboss_get_total_friend_count( bboss_loggedin_user_id() ) ) {
				$error = array(
					'feedback' => __( 'You have no connections.', 'buddyboss' ),
					'type'     => 'info',
				);
			}
		}

		unset( $bp->groups->invites_scope );

		wp_send_json_error( $error );
	}

	$potential_invites->users = array_map( 'bboss_nouveau_prepare_group_potential_invites_for_js', array_values( $potential_invites->users ) );
	$potential_invites->users = array_filter( $potential_invites->users );

	$total_page = (int) $potential_invites->meta['total_page'];
	$page       = ( isset( $_POST['page'] ) && '' !== $_POST['page'] && ! is_null( $_POST['page'] ) ) ? intval( wp_unslash( $_POST['page'] ) ) : 1;
	$html       = '';
	ob_start();

	foreach ( $potential_invites->users as $user ) {
		?>
		<li class="<?php echo esc_attr( $user['id'] ); ?>">
			<div class="item-avatar">
				<a href="<?php echo esc_url( bboss_core_get_user_domain( $user['id'] ) ); ?>">
					<img src="<?php echo esc_url( $user['avatar'] ); ?>" class="avatar" alt=""/> </a>
			</div>

			<div class="item">
				<div class="list-title member-name">
					<a href="<?php echo esc_url( bboss_core_get_user_domain( $user['id'] ) ); ?>">
						<?php echo esc_html( $user['name'] ); ?>
					</a>
				</div>

				<?php if ( isset( $user ) && isset( $user['is_sent'] ) && '' !== $user['is_sent'] ) { ?>
					<div class="item-meta">
						<?php if ( isset( $user ) && isset( $user['invited_by'] ) && '' !== $user['invited_by'] ) { ?>
							<ul class="group-inviters">
								<li><?php esc_html_e( 'Invited by:', 'buddyboss' ); ?></li>
								<?php foreach ( $user['invited_by'] as $inviter ) { ?>
									<li>
										<a href="<?php echo esc_url( $inviter['user_link'] ); ?>" class="bp-tooltip"
										   data-bp-tooltip-pos="up" data-bp-tooltip="<?php echo esc_attr( $inviter['name'] ); ?>">
											<img src="<?php echo esc_url( $inviter['avatar'] ); ?>" width="30px"
												 class="avatar mini" alt="<?php echo esc_attr( $inviter['name'] ); ?>">
										</a>
									</li>
								<?php } ?>
							</ul>
						<?php } ?>
						<p class="status">
							<?php
							if ( isset( $user ) && isset( $user['is_sent'] ) && '' !== $user['is_sent'] && false === $user['is_sent'] ) {
								esc_html_e( 'The invite has not been sent.', 'buddyboss' );
							} else {
								esc_html_e( 'The invite has been sent.', 'buddyboss' );
							}
							?>
						</p>
					</div>
				<?php } ?>
			</div>
			<div class="action">
				<?php if ( empty( $user['is_sent'] ) || ( false === $user['is_sent'] && true === $user['is_sent'] ) ) { ?>
					<button data-bp-user-id="<?php echo esc_attr( $user['id'] ); ?>"
							data-bp-user-name="<?php echo esc_attr( $user['name'] ); ?>" type="button" class="button invite-button group-add-remove-invite-button bp-tooltip bp-icons
														<?php
														if ( isset( $user['selected'] ) && $user['selected'] ) {
															?>
                            selected<?php } ?>" data-bp-tooltip-pos="left"
                            data-bp-tooltip="<?php echo ( isset( $user['selected'] ) && $user['selected'] ) ? esc_attr__( 'Cancel invitation', 'buddyboss' ) : esc_attr__( 'Invite', 'buddyboss' ); ?>">
						<span class="icons" aria-hidden="true"></span> <span class="bp-screen-reader-text">
						<?php
						if ( isset( $user['selected'] ) && $user['selected'] ) {
							esc_html_e( 'Cancel invitation', 'buddyboss' );
						} else {
							esc_html_e( 'Invite', 'buddyboss' );
						}
						?>
					</span>
					</button>
				<?php } ?>

				<?php
				if ( isset( $user['can_edit'] ) && true === $user['can_edit'] ) {
					if ( 'invited' === $request['scope'] ) {
						?>
						<button data-bp-user-id="<?php echo esc_attr( $user['id'] ); ?>"
								data-bp-user-name="<?php echo esc_attr( $user['name'] ); ?>" type="button"
								class="button remove-button group-remove-invite-button bp-tooltip bp-icons"
								data-bp-tooltip-pos="left"
								data-bp-tooltip="<?php esc_attr_e( 'Cancel invitation', 'buddyboss' ); ?>">
							<span class=" icons" aria-hidden="true"></span>
							<span class="bp-screen-reader-text"><?php esc_attr_e( 'Cancel invitation', 'buddyboss' ); ?></span>
						</button>
						<?php
					} else {
						?>
						<button data-bp-user-id="<?php echo esc_attr( $user['id'] ); ?>"
								data-bp-user-name="<?php echo esc_attr( $user['name'] ); ?>" type="button"
								class="button invite-button group-remove-invite-button bp-tooltip bp-icons"
								data-bp-tooltip-pos="left"
								data-bp-tooltip="<?php esc_attr_e( 'Cancel invitation', 'buddyboss' ); ?>">
							<span class=" icons" aria-hidden="true"></span>
							<span class="bp-screen-reader-text"><?php esc_attr_e( 'Cancel invitation', 'buddyboss' ); ?></span>
						</button>
						<?php
					}
					?>
				<?php } ?>
			</div>
		</li>
		<?php
	}

	if ( $total_page !== (int) $_POST['page'] ) {
		?>
		<li class="load-more">
			<div class="center">
				<i class="bb-icon-l bb-icon-spinner animate-spin"></i>
			</div>
		</li>
		<?php
	}

	$html = ob_get_clean();

	$potential_invites->html = $html;
	$paginate                = '';

	ob_start();

	if ( $total_page > 1 ) {
		if ( 1 !== $page ) {
			?>
			<a href="javascript:void(0);" id="bp-group-invites-prev-page" class="button group-invite-button bp-tooltip"
			   data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Previous page', 'buddyboss' ); ?>">
				<span class="dashicons dashicons-arrow-left" aria-hidden="true"></span>
				<span class="bp-screen-reader-text"><?php esc_html_e( 'Previous page', 'buddyboss' ); ?></span> </a>
			<?php
		}

		if ( $total_page !== $page ) {
			$page = $page + 1;
			?>
			<a href="javascript:void(0);" id="bp-group-invites-next-page" class="button group-invite-button bp-tooltip"
			   data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Next page', 'buddyboss' ); ?>"> <span
						class="bp-screen-reader-text"><?php esc_html_e( 'Next page', 'buddyboss' ); ?></span>
				<span class="dashicons dashicons-arrow-right" aria-hidden="true"></span> </a>
			<?php
		}
	}

	$paginate = ob_get_clean();

	// Set a message to explain use of the current scope.
	$potential_invites->feedback = $message;

	// Set a pagination.
	$potential_invites->pagination = $paginate;
	$potential_invites->page       = $page;

	unset( $bp->groups->invites_scope );

	wp_send_json_success( $potential_invites );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_get_users_to_invite' ) && ! function_exists( 'bp_nouveau_ajax_get_users_to_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_get_users_to_invite()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_get_users_to_invite() instead.
	 */
	function bp_nouveau_ajax_get_users_to_invite() {
		return bboss_nouveau_ajax_get_users_to_invite();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX send group invite.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_ajax_send_group_invites() {
	$bp = bboss();

	$response = array(
		'feedback' => __( 'Invites could not be sent. Please try again.', 'buddyboss' ),
		'type'     => 'error',
	);

	// Verify nonce.
	if ( empty( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'groups_send_invites' ) ) {
		wp_send_json_error( $response );
	}

	$group_id = bboss_get_current_group_id() ?: ( isset( $_POST['group_id'] ) ? (int) $_POST['group_id'] : 0 );

	if ( bboss_is_group_create() && ! empty( $_POST['group_id'] ) ) {
		$group_id = (int) $_POST['group_id'];
	}

	if ( ! bboss_groups_user_can_send_invites( $group_id ) ) {
		$response['feedback'] = __( 'You are not allowed to send invitations for this group.', 'buddyboss' );
		wp_send_json_error( $response );
	}

	if ( empty( $_POST['users'] ) ) {
		$response['feedback'] = __( 'Please select members to send invitations for this group.', 'buddyboss' );
		wp_send_json_error( $response );
	}

	// For feedback.
	$invited = array();

	foreach ( array_map( 'intval', (array) wp_unslash( $_POST['users'] ) ) as $user_id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast to int on the next line.
		$user_id = (int) $user_id;

		// Check friends & settings component is active and all members can be invited.
		if ( bboss_is_active( 'friends' ) && bboss_nouveau_groups_get_group_invites_setting( $user_id ) && 'is_friend' !== BBoss_Friends_Friendship::check_is_friend( bboss_loggedin_user_id(), $user_id ) ) {
			continue;
		}

		$invited[ $user_id ] = bboss_groups_invite_user(
			array(
				'user_id'  => $user_id,
				'group_id' => $group_id,
				'content'  => isset( $_POST['message'] ) ? bboss_sanitize_posted_content( $_POST['message'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- BP_Invitation::save() runs it through wp_unslash() and wp_kses().
			)
		);
	}

	if ( ! $invited ) {
		wp_send_json_error( $response );
	}

	if ( ! empty( $_POST['message'] ) ) {
		$bp->groups->invites_message = wp_kses( wp_unslash( $_POST['message'] ), array() );

		add_filter( 'groups_notification_group_invites_message', 'bp_nouveau_groups_invites_custom_message', 10, 1 );
	}

	// Send the invites.
	bboss_groups_send_invites( array( 'group_id' => $group_id ) );

	if ( ! empty( $_POST['message'] ) ) {
		unset( $bp->groups->invites_message );

		remove_filter( 'groups_notification_group_invites_message', 'bp_nouveau_groups_invites_custom_message', 10, 1 );
	}

	if ( array_search( false, $invited ) ) {
		$errors = array_keys( $invited, false );

		$error_count   = count( $errors );
		$error_message = sprintf( /* translators: count of users affected */ _n( 'Invitation failed for %s user.', 'Invitation failed for %s users.', $error_count, 'buddyboss' ), bboss_core_number_format( $error_count ) );

		wp_send_json_error(
			array(
				'feedback' => $error_message,
				'users'    => $errors,
				'type'     => 'error',
			)
		);
	}

	wp_send_json_success(
		array(
			'feedback' => __( 'Invitations sent.', 'buddyboss' ),
			'type'     => 'success',
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_send_group_invites' ) && ! function_exists( 'bp_nouveau_ajax_send_group_invites' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_send_group_invites()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_send_group_invites() instead.
	 */
	function bp_nouveau_ajax_send_group_invites() {
		return bboss_nouveau_ajax_send_group_invites();
	}
}
// @bbwt-com-end compat-layer


/**
 * AJAX remove group invite.
 *
 * @since BuddyPress 3.0.0
 */
function bboss_nouveau_ajax_remove_group_invite() {
	$user_id  = isset( $_POST['user'] ) ? (int) $_POST['user'] : 0;
	$group_id = bboss_get_current_group_id();

	$response = array(
		'feedback' => __( 'Group invitation could not be removed.', 'buddyboss' ),
		'type'     => 'error',
	);

	// Verify nonce.
	if ( empty( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'groups_invite_uninvite_user' ) ) {
		wp_send_json_error( $response );
	}

	// Verify that a sent invite exists.
	$inviter_ids = bboss_groups_get_invites(
		array(
			'user_id'     => $user_id,
			'item_id'     => $group_id,
			'invite_sent' => 'sent',
			'fields'      => 'inviter_ids',
		)
	);

	if ( empty( $inviter_ids ) ) {
		wp_send_json_error( $response );
	}

	// Is the current user the inviter?
	$inviter_id = in_array( bboss_loggedin_user_id(), $inviter_ids, true ) ? bboss_loggedin_user_id() : false;

	// A site moderator, group admin or the inviting user should be able to remove an invitation.
	if ( ! bboss_is_item_admin() && ! $inviter_id ) {
		wp_send_json_error( $response );
	}

	if ( bboss_groups_is_user_member( $user_id, $group_id ) ) {
		wp_send_json_error(
			array(
				'feedback' => __( 'The member is already a member of the group.', 'buddyboss' ),
				'type'     => 'warning',
				'code'     => 1,
			)
		);
	}

	// Remove the invitation.
	if ( ! bboss_groups_uninvite_user( $user_id, $group_id, $inviter_id ) ) {
		wp_send_json_error(
			array(
				'feedback' => __( 'Group invitation could not be removed.', 'buddyboss' ),
				'type'     => 'error',
				'code'     => 0,
			)
		);
	}

	wp_send_json_success(
		array(
			'feedback'    => __( 'There are no more pending invitations for the group.', 'buddyboss' ),
			'type'        => 'info',
			'has_invites' => bboss_group_has_invites( array( 'user_id' => 'any' ) ),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_remove_group_invite' ) && ! function_exists( 'bp_nouveau_ajax_remove_group_invite' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_remove_group_invite()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_remove_group_invite() instead.
	 */
	function bp_nouveau_ajax_remove_group_invite() {
		return bboss_nouveau_ajax_remove_group_invite();
	}
}
// @bbwt-com-end compat-layer


/**
 * Retrieve the possible members list to send group message.
 *
 * @since BuddyBoss 1.2.9
 */
function bboss_nouveau_ajax_groups_get_group_members_listing() {

	if ( false === bboss_disable_group_messages() ) {
		return;
	}

	if ( empty( $_POST['action'] ) ) {
		wp_send_json_error();
	}

	$response = array(
		'feedback' => '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>' . __( 'There was a problem loading recipients. Please try again.', 'buddyboss' ) . '</p></div>',
		'type'     => 'error',
	);

	if ( false === bboss_is_active( 'messages' ) ) {
		wp_send_json_error( $response );
	}

	if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'retrieve_group_members' ) ) {
		wp_send_json_error( $response );
	}

	$per_page        = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_per_page', 10 );
	$search_per_page = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_search_per_page', 99999999999999 );
	$page            = isset( $_POST['page'] ) ? (int) $_POST['page'] : 0;

	if ( isset( $_POST['term'] ) && '' !== $_POST['term'] ) {
		$args = array(
			'per_page'            => $search_per_page,
			'group_id'            => isset( $_POST['group'] ) ? (int) $_POST['group'] : 0,
			'search_terms'        => bboss_sanitize_posted_content( $_POST['term'] ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- search term is escaped in BP_User_Query (bp_esc_like()), which BP_Group_Member_Query extends.
			'exclude'             => array( bboss_loggedin_user_id() ),
			'exclude_admins_mods' => false,
		);
	} else {
		$args = array(
			'page'                => $page,
			'per_page'            => $per_page,
			'group_id'            => isset( $_POST['group'] ) ? (int) $_POST['group'] : 0,
			'exclude'             => array( bboss_loggedin_user_id() ),
			'exclude_admins_mods' => false,
		);
	}

	$group_members = bboss_groups_get_group_members( $args );
	$html          = '';
	$paginate      = '';
	$result        = array();
	$total_page    = 0;

	if ( empty( $group_members['members'] ) ) {
		wp_send_json_success( array( 'results' => 'no_member' ) );
	} else {
		$total_page = (int) ceil( (int) $group_members['count'] / $per_page );
		ob_start();
		foreach ( $group_members['members'] as $member ) {

			$image = htmlspecialchars_decode(
				bboss_core_fetch_avatar(
					array(
						'item_id' => $member->ID,
						'object'  => 'user',
						'type'    => 'thumb',
						'class'   => '',
					)
				),
				ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401
			);

			$name = bboss_core_get_user_displayname( $member->ID );

			$is_friends_connection  = true;

			if (
				! bboss_messages_user_can_send_message(
					array(
						'sender_id'     => bboss_loggedin_user_id(),
						'recipients_id' => $member->ID,
						'group_id'      => bboss_get_current_group_id(),

					)
				)
			) {
				$is_friends_connection = false;
			}
			?>
			<li class="group-message-member-li
			<?php
			echo esc_attr( $member->ID );
			echo ( $is_friends_connection ) ? ' can-grp-msg ' : ' is_disabled can-not-grp-msg';
			?>
			">
				<div class="item-avatar">
					<a href="<?php echo esc_url( bboss_core_get_user_domain( $member->ID ) ); ?>">
						<?php echo wp_kses_post( $image ); ?>
					</a>
				</div>
				<div class="item">
					<div class="list-title member-name">
						<a href="<?php echo esc_url( bboss_core_get_user_domain( $member->ID ) ); ?>">
							<?php echo esc_html( $name ); ?>
						</a>
					</div>
				</div>
				<div class="action <?php echo ( $is_friends_connection ) ? esc_attr( 'can-grp-msg' ) : esc_attr( 'can-not-grp-msg' ); ?>">
					<?php
					if ( $is_friends_connection ) {
						?>
						<button type="button"
								class="button invite-button group-add-remove-invite-button bp-tooltip bp-icons"
								data-bp-user-id="<?php echo esc_attr( $member->ID ); ?>"
								data-bp-user-name="<?php echo esc_attr( $name ); ?>" data-bp-tooltip-pos="left"
								data-bp-tooltip="<?php esc_attr_e( 'Add Member', 'buddyboss' ); ?>">
							<span class="icons" aria-hidden="true"></span> <span class="bp-screen-reader-text">
							<?php esc_html_e( 'Add Member', 'buddyboss' ); ?>
						</span>
						</button>
						<?php
					} else {
						?>
						<span data-bp-tooltip-pos="left" data-bp-tooltip="<?php esc_attr_e( 'Restricted', 'buddyboss' ); ?>">
							<i class="bb-icon-l bb-icon-cancel" aria-hidden="true"></i>
						</span>
						<?php
					}
					?>
				</div>
			</li>
			<?php
		}

		if ( $total_page !== (int) $_POST['page'] ) {
			?>
			<li class="load-more">
				<div class="center">
					<i class="bb-icon-l bb-icon-spinner animate-spin"></i>
				</div>
			</li>
			<?php
		}

		$html = ob_get_clean();

		if ( empty( $_POST['term'] ) ) {

			ob_start();

			if ( 1 !== (int) $_POST['page'] ) {
				?>
				<a href="javascript:void(0);" id="bp-group-messages-prev-page"
				   class="button group-message-button bp-tooltip" data-bp-tooltip-pos="up"
				   data-bp-tooltip="<?php esc_attr_e( 'Previous page', 'buddyboss' ); ?>">
					<span class="dashicons dashicons-arrow-left" aria-hidden="true"></span>
					<span class="bp-screen-reader-text"><?php esc_html_e( 'Previous page', 'buddyboss' ); ?></span> </a>
				<?php
			}

			if ( $total_page !== (int) $_POST['page'] ) {
				$page = $page + 1;
				?>
				<a href="javascript:void(0);" id="bp-group-messages-next-page"
				   class="button group-message-button bp-tooltip" data-bp-tooltip-pos="up"
				   data-bp-tooltip="<?php esc_attr_e( 'Next page', 'buddyboss' ); ?>"> <span
							class="bp-screen-reader-text"><?php esc_html_e( 'Next page', 'buddyboss' ); ?></span>
					<span class="dashicons dashicons-arrow-right" aria-hidden="true"></span> </a>
				<?php
			}

			$paginate = ob_get_clean();

		}

		$html       = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_html', $html );
		$total_page = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_total_page', $total_page );
		$page       = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_page', $page );
		$paginate   = apply_filters( 'bp_nouveau_ajax_groups_get_group_members_listing_paginate', $paginate );

		wp_send_json_success(
			array(
				'results'     => $html,
				'total_page'  => $total_page,
				'page'        => $page,
				'pagination'  => $paginate,
				'total_count' => __( 'Members', 'buddyboss' ),
			)
		);

	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_groups_get_group_members_listing' ) && ! function_exists( 'bp_nouveau_ajax_groups_get_group_members_listing' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_groups_get_group_members_listing()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_groups_get_group_members_listing() instead.
	 */
	function bp_nouveau_ajax_groups_get_group_members_listing() {
		return bboss_nouveau_ajax_groups_get_group_members_listing();
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitizes one decoded value of a group message attachment (media, document, video or GIF data).
 *
 * URLs go through esc_url_raw(), other strings through sanitize_text_field();
 * values that are not strings are returned unchanged.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $value Decoded JSON value.
 *
 * @return mixed Sanitized value.
 */
function bboss_sanitize_group_message_value( $value ) {
	if ( ! is_string( $value ) ) {
		return $value;
	}

	return preg_match( '#^https?://#i', $value ) ? esc_url_raw( $value ) : sanitize_text_field( $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_group_message_value' ) && ! function_exists( 'bb_sanitize_group_message_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_group_message_value()}.
	 *
	 * @deprecated Use bboss_sanitize_group_message_value() instead.
	 */
	function bb_sanitize_group_message_value( $value ) {
		return bboss_sanitize_group_message_value( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Decodes the JSON string of a group message attachment field and sanitizes every decoded value.
 *
 * Used as the callback that reads the `media`, `document`, `video` and `gif_data` request fields.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param mixed $json JSON string as it was posted.
 *
 * @return mixed Sanitized decoded value, null when the JSON cannot be decoded.
 */
function bboss_sanitize_group_message_json( $json ) {
	return bboss_sanitize_json_input( $json, 'bboss_sanitize_group_message_value' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_sanitize_group_message_json' ) && ! function_exists( 'bb_sanitize_group_message_json' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_sanitize_group_message_json()}.
	 *
	 * @deprecated Use bboss_sanitize_group_message_json() instead.
	 */
	function bb_sanitize_group_message_json( $json ) {
		return bboss_sanitize_group_message_json( $json );
	}
}
// @bbwt-com-end compat-layer


/**
 * Send group message to group members.
 *
 * @since BuddyBoss 1.2.9
 */
function bboss_nouveau_ajax_groups_send_message() {

	global $wpdb, $bp, $bb_background_updater;

	if ( false === bboss_disable_group_messages() ) {
		return;
	}

	if ( empty( $_POST['action'] ) ) {
		wp_send_json_error();
	}

	$response = array(
		'feedback' => '<div class="bp-feedback error"><span class="bp-icon" aria-hidden="true"></span><p>' . __( 'There was a problem loading recipients. Please try again.', 'buddyboss' ) . '</p></div>',
		'type'     => 'error',
	);

	if ( false === bboss_is_active( 'messages' ) ) {
		wp_send_json_error( $response );
	}

	$wp_nonce = bboss_filter_input_string( INPUT_POST, 'nonce' );

	if ( empty( $wp_nonce ) || ! wp_verify_nonce( $wp_nonce, 'send_messages_users' ) ) {
		wp_send_json_error( $response );
	}

	// JSON strings: each is decoded and every decoded value is sanitized by the callback that reads it.
	$gif_data = filter_input( INPUT_POST, 'gif_data', FILTER_CALLBACK, array( 'options' => 'bboss_sanitize_group_message_json' ) );
	$media    = filter_input( INPUT_POST, 'media', FILTER_CALLBACK, array( 'options' => 'bboss_sanitize_group_message_json' ) );
	$document = filter_input( INPUT_POST, 'document', FILTER_CALLBACK, array( 'options' => 'bboss_sanitize_group_message_json' ) );
	$video    = filter_input( INPUT_POST, 'video', FILTER_CALLBACK, array( 'options' => 'bboss_sanitize_group_message_json' ) );
	$message  = '';

	// Only a JSON string is accepted for these fields, as before: an array sent in its place is dropped.
	foreach ( array(
		'gif_data' => $gif_data,
		'media'    => $media,
		'document' => $document,
		'video'    => $video,
	) as $bb_json_field => $bb_json_decoded ) {
		$bb_json_was_string = isset( $_POST[ $bb_json_field ] ) && is_string( $_POST[ $bb_json_field ] );

		unset( $_POST[ $bb_json_field ] );

		if ( $bb_json_was_string && is_array( $bb_json_decoded ) ) {
			$_POST[ $bb_json_field ] = $bb_json_decoded;
		}
	}

	// Read as posted on purpose: the thread subject and the validation filter below use this text; the message itself is sanitised when it is saved. Only control characters are removed here.
	$content = filter_input( INPUT_POST, 'content', FILTER_CALLBACK, array( 'options' => 'bboss_sanitize_posted_content' ) );
	if ( is_array( $content ) ) {
		// An array in place of the text is refused, as it was before.
		$content = false;
	}

	/**
	 * Filter to validate message content.
	 *
	 * @param bool   $validated_content True if message is valid, false otherwise.
	 * @param string $content           Content of the message.
	 * @param array  $_POST             POST Request Object.
	 *
	 * @return bool True if message is valid, false otherwise.
	 */
	$validated_content = (bool) apply_filters( 'bp_messages_message_validated_content', ! empty( $content ) && strlen( trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) ) ), $content, map_deep( $_POST, 'bboss_sanitize_posted_content' ) );

	if ( ! $validated_content ) {
		$response['feedback'] = __( 'Your message was not sent. Please enter some content.', 'buddyboss' );

		wp_send_json_error( $response );
	}

	$group         = filter_input( INPUT_POST, 'group', FILTER_VALIDATE_INT ); // Group id.
	$message_users = bboss_filter_input_string( INPUT_POST, 'users' ); // all - individual.
	$message_type  = bboss_filter_input_string( INPUT_POST, 'type' ); // open - private.

	// Get Members list if "All Group Members" selected.
	if ( 'all' === $message_users ) {

		// Fetch all the group members.
		$members = BBoss_Groups_Member::get_group_member_ids( (int) $group );

		// Exclude logged-in user ids from the members list.
		if ( in_array( bboss_loggedin_user_id(), $members, true ) ) {
			$members = array_values( array_diff( $members, array( bboss_loggedin_user_id() ) ) );
		}

		if ( 'private' === $message_type ) {

			// Check Membership Access.
			foreach ( $members as $k => $member ) {
				$can_send_group_message = apply_filters( 'bb_user_can_send_group_message', true, $member, bboss_loggedin_user_id() );
				if ( ! $can_send_group_message ) {
					unset( $members[ $k ] );
				}
			}

			// Check if force friendship is enabled and check recipients.
			if ( bboss_force_friendship_to_message() && bboss_is_active( 'friends' ) ) {
				if ( bboss_is_active( 'messages' ) && ! bboss_messages_allowed_messaging_without_connection( bboss_loggedin_user_id() ) ) {
					foreach ( $members as $f => $member ) {
						if (
							! (
								bboss_messages_allowed_messaging_without_connection( $member ) ||
								bboss_friends_check_friendship( bboss_loggedin_user_id(), $member )
							)
						) {
							unset( $members[ $f ] );
						}
					}
				}
			}

			$members = array_values( $members );
		}

		// We get members array from $_POST['users_list'] because user already selected them.
	} else {

		$members = filter_input( INPUT_POST, 'users_list', FILTER_CALLBACK, array( 'options' => 'absint' ) );
		$members = is_array( $members ) ? $members : array();

		// Check Membership Access.
		$not_access_list = array();

		// Check if force friendship is enabled and check recipients.
		$not_friends = array();

		foreach ( $members as $member ) {

			$can_send_group_message = apply_filters( 'bb_user_can_send_group_message', true, $member, bboss_loggedin_user_id() );
			if ( ! $can_send_group_message ) {
				$not_access_list[] = bboss_core_get_user_displayname( $member );
			}
		}

		if ( bboss_force_friendship_to_message() && bboss_is_active( 'friends' ) ) {
			if ( bboss_is_active( 'messages' ) && ! bboss_messages_allowed_messaging_without_connection( bboss_loggedin_user_id() ) ) {
				foreach ( $members as $f => $member ) {
					if (
						! (
							bboss_messages_allowed_messaging_without_connection( $member ) ||
							bboss_friends_check_friendship( bboss_loggedin_user_id(), $member )
						)
					) {
						$not_friends[] = bboss_core_get_user_displayname( $member );
					}
				}
			}
		}

		if ( ! empty( $not_access_list ) ) {
			$response['feedback'] = sprintf(
				'%1$s <strong>%2$s</strong>',
				( count( $not_access_list ) > 1 ) ? __( 'You don\'t have access to send the message to this members:  ', 'buddyboss' ) : __( 'You don\'t have access to send the message to this member:  ', 'buddyboss' ),
				implode( ', ', $not_access_list )
			);
			wp_send_json_error( $response );
		}

		if ( ! empty( $not_friends ) ) {
			$response['feedback'] = sprintf(
				'%1$s <strong>%2$s</strong>',
				( count( $not_friends ) > 1 ) ? __( 'You need to be connected with this members in order to send a message:  ', 'buddyboss' ) : __( 'You need to be connected with this member in order to send a message:  ', 'buddyboss' ),
				implode( ', ', $not_friends )
			);
			wp_send_json_error( $response );
		}

		if ( empty( $members ) ) {
			$response['feedback'] = __( 'No Members Selected.', 'buddyboss' );
			wp_send_json_error( $response );
		}
	}

	if ( empty( $group ) ) {
		$response['feedback'] = __( 'No group Selected.', 'buddyboss' );
		wp_send_json_error( $response );
	}

	// If "Group Thread" selected.
	if ( 'open' === $message_type ) {

		// "All Group Members" selected.
		if ( 'all' === $message_users ) {

			// Comma separated members list to find in meta query.
			$message_users_ids = implode( ',', $members );

			// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "message_users_ids".
			$_POST['message_meta_users_list'] = $message_users_ids;

			$group_thread                 = bboss_groups_get_groupmeta( (int) $group, 'group_message_thread' );
			$is_deleted                   = false;
			$group_thread_id              = '';
			$_POST['message_thread_type'] = '';

			if ( '' !== $group_thread && bboss_messages_is_valid_thread( $group_thread ) ) {

				$first_thread_message = BBoss_Messages_Thread::get_first_message( $group_thread );

				if ( ! empty( $first_thread_message ) ) {
					$users      = bboss_messages_get_meta( $first_thread_message->id, 'group_message_users', true );
					$type       = bboss_messages_get_meta( $first_thread_message->id, 'group_message_type', true );
					$group_from = bboss_messages_get_meta( $first_thread_message->id, 'message_from', true );

					if ( 'all' !== $users || 'open' !== $type || 'group' !== $group_from ) {
						$_POST['message_thread_type'] = 'new';
					}
				}

				if ( empty( $_POST['message_thread_type'] ) ) {
					$total_threads = BBoss_Messages_Thread::get(
						array(
							'include_threads' => array( $group_thread ),
							'per_page'        => 1,
							'count_total'     => true,
							'is_deleted'      => 1,
						)
					);

					$is_deleted = ( ! empty( $total_threads['total'] ) ? true : false );

					if ( $is_deleted ) {
						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'new';
					}
				}
			} else {
				$_POST['message_thread_type'] = 'new';
			}

			if ( '' !== $group_thread && ! $is_deleted && isset( $_POST['message_thread_type'] ) && empty( $_POST['message_thread_type'] ) ) {
				// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
				$_POST['message_thread_type'] = 'reply';
				$group_thread_id              = $group_thread;
			} else {

				// Backward compatibility when we don't store thread_id in group meta.
				$meta = array(
					array(
						'key'     => 'group_id',
						'value'   => $group,
						'compare' => '=',
					),
					array(
						'key'     => 'group_message_users',
						'value'   => 'all',
						'compare' => '=',
					),
					array(
						'key'     => 'group_message_type',
						'value'   => 'open',
						'compare' => '=',
					),
					array(
						'key'   => 'message_users_ids',
						'value' => $message_users_ids,
					),
				);

				// Check if there is already previously group thread created.
				if ( bboss_has_message_threads( array( 'meta_query' => $meta ) ) ) { // phpcs:ignore

					$thread_id = 0;

					while ( bboss_message_threads() ) {
						bboss_message_thread();
						$thread_id = bboss_get_message_thread_id();

						// Check the first message meta to check for all users and open type when missed entries found into DB.
						$first_thread_message = BBoss_Messages_Thread::get_first_message( $thread_id );

						if ( ! empty( $first_thread_message ) ) {
							$users      = bboss_messages_get_meta( $first_thread_message->id, 'group_message_users', true );
							$type       = bboss_messages_get_meta( $first_thread_message->id, 'group_message_type', true );
							$group_from = bboss_messages_get_meta( $first_thread_message->id, 'message_from', true );

							if ( 'all' !== $users || 'open' !== $type || 'group' !== $group_from ) {
								$thread_id = 0;
							}
						}

						if ( $thread_id ) {
							break;
						}
					}

					// If $thread_id found then add as a reply to that thread.
					if ( $thread_id ) {
						$group_thread_id = $thread_id;

						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'reply';

						// Create a new group thread.
					} else {
						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'new';
					}

					// Create a new group thread.
				} else {
					// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
					$_POST['message_thread_type'] = 'new';
				}
			}

			/**
			 * Create Message based on the `message_thread_type` and `group_thread_id`.
			 */
			if ( isset( $_POST['message_thread_type'] ) && 'new' === $_POST['message_thread_type'] ) {

				$send = bboss_groups_messages_new_message(
					array(
						'recipients'    => $members,
						'subject'       => wp_trim_words( $content, bboss_messages_get_default_subject_length() ),
						'content'       => $content,
						'error_type'    => 'wp_error',
						'append_thread' => false,
					)
				);

				if ( ! is_wp_error( $send ) && ! empty( $send ) ) {
					bboss_groups_update_groupmeta( (int) $group, 'group_message_thread', $send );
				}

				bboss_groups_messages_validate_message( $send );

			} elseif ( isset( $_POST['message_thread_type'] ) && 'reply' === $_POST['message_thread_type'] && ! empty( $group_thread_id ) ) {

				bboss_groups_update_groupmeta( (int) $group, 'group_message_thread', $group_thread_id );

				$new_reply = bboss_groups_messages_new_message(
					array(
						'thread_id'    => $group_thread_id,
						'subject'      => false,
						'content'      => $content,
						'date_sent'    => bboss_core_current_time(),
						'mark_visible' => true,
						'error_type'   => 'wp_error',
					)
				);

				bboss_groups_messages_validate_message( $new_reply );
			}

			// "Individual Members" Selected.
		} else {
			$meta = array(
				array(
					'key'     => 'group_message_type',
					'value'   => 'open',
					'compare' => '!=',
				),
			);

			$individual_thread_id         = 0;
			$_POST['message_thread_type'] = '';

			// Check if there is already previously individual group thread created.
			if ( bboss_has_message_threads( array( 'meta_query' => $meta ) ) ) {

				$thread_id = 0;

				while ( bboss_message_threads() ) {
					bboss_message_thread();
					$thread_id = bboss_get_message_thread_id();

					if ( $thread_id ) {

						// get the thread recipients.
						$thread                     = new BBoss_Messages_Thread( $thread_id );
						$thread_recipients          = $thread->get_recipients();
						$previous_thread_recipients = array();

						// Store thread recipients to $previous_ids array.
						foreach ( $thread_recipients as $thread_recipient ) {
							if ( bboss_loggedin_user_id() !== $thread_recipient->user_id ) {
								$previous_thread_recipients[] = $thread_recipient->user_id;
							}
						}

						$current_recipients = array();
						$current_recipients = $members;
						$members_recipients = array();

						// Store current recipients to $members array.
						foreach ( $current_recipients as $single_recipients ) {
							$members_recipients[] = (int) $single_recipients;
						}

						// check both previous and current recipients are same.
						$is_recipient_match = ( is_array( $previous_thread_recipients ) && is_array( $members_recipients ) && count( $previous_thread_recipients ) === count( $members_recipients ) && array_diff( $previous_thread_recipients, $members_recipients ) === array_diff( $members_recipients, $previous_thread_recipients ) );

						$group_thread = (int) bboss_groups_get_groupmeta( (int) $group, 'group_message_thread' );

						// If recipients are matched.
						if ( $is_recipient_match && (int) $thread_id !== $group_thread ) {
							break;
						}
					}
				}

				// If $thread_id found then add as a reply to that thread.
				if ( $thread_id ) {
					// get the thread recipients.
					$thread                     = new BBoss_Messages_Thread( $thread_id );
					$thread_recipients          = $thread->get_recipients();
					$previous_thread_recipients = array();

					$last_message = BBoss_Messages_Thread::get_last_message( $thread_id );
					$message_type = bboss_messages_get_meta( $last_message->id, 'group_message_users', true );

					// Store thread recipients to $previous_ids array.
					foreach ( $thread_recipients as $thread_recipient ) {
						if ( bboss_loggedin_user_id() !== $thread_recipient->user_id ) {
							$previous_thread_recipients[] = $thread_recipient->user_id;
						}
					}

					$current_recipients = array();
					$current_recipients = $members;
					$members_recipients = array();

					// Store current recipients to $members array.
					foreach ( $current_recipients as $single_recipients ) {
						$members_recipients[] = (int) $single_recipients;
					}

					// check both previous and current recipients are same.
					$is_recipient_match = ( is_array( $previous_thread_recipients ) && is_array( $members_recipients ) && count( $previous_thread_recipients ) === count( $members_recipients ) && array_diff( $previous_thread_recipients, $members_recipients ) === array_diff( $members_recipients, $previous_thread_recipients ) );

					$group_thread = (int) bboss_groups_get_groupmeta( (int) $group, 'group_message_thread' );

					// If recipients are matched.
					if ( $is_recipient_match && (int) $thread_id !== $group_thread ) {
						$individual_thread_id = $thread_id;

						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'reply';

						// Else recipients not matched.
					} else {
						$previous_threads = BBoss_Messages_Message::get_existing_threads( $members, bboss_loggedin_user_id() );
						$existing_thread  = 0;
						if ( $previous_threads ) {
							foreach ( $previous_threads as $thread ) {

								$is_active_recipient = BBoss_Messages_Thread::is_thread_recipient( $thread->thread_id, bboss_loggedin_user_id() );

								if ( $is_active_recipient ) {
									// get the thread recipients.
									$thread                     = new BBoss_Messages_Thread( $thread->thread_id );
									$thread_recipients          = $thread->get_recipients();
									$previous_thread_recipients = array();

									// Store thread recipients to $previous_ids array.
									foreach ( $thread_recipients as $thread_recipient ) {
										if ( bboss_loggedin_user_id() !== $thread_recipient->user_id ) {
											$previous_thread_recipients[] = $thread_recipient->user_id;
										}
									}

									$current_recipients = array();
									$current_recipients = $members;
									$members            = array();

									// Store current recipients to $members array.
									foreach ( $current_recipients as $single_recipients ) {
										$members[] = (int) $single_recipients;
									}

									// check both previous and current recipients are same.
									$is_recipient_match = ( is_array( $previous_thread_recipients ) && is_array( $members ) && count( $previous_thread_recipients ) === count( $members ) && array_diff( $previous_thread_recipients, $members ) === array_diff( $members, $previous_thread_recipients ) );

									// check any messages of this thread should not be a open & all.
									$message_ids  = wp_list_pluck( $thread->messages, 'id' );
									$add_existing = true;
									foreach ( $message_ids as $id ) {
										// group_message_users not open.
										$message_users = bboss_messages_get_meta( $id, 'group_message_users', true ); // all - individual.
										if ( 'all' === $message_users ) {
											$add_existing = false;
											break;
										}
									}

									// If recipients are matched.
									if ( $is_recipient_match && $add_existing ) {
										$existing_thread = (int) $thread->thread_id;
									}
								}
							}

							if ( $existing_thread > 0 ) {
								$individual_thread_id = $existing_thread;

								// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
								$_POST['message_thread_type'] = 'reply';
							} else {
								// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
								$_POST['message_thread_type'] = 'new';
							}
						} else {
							// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
							$_POST['message_thread_type'] = 'new';
						}
					}
					// Else no thread found.
				} else {
					$previous_threads = BBoss_Messages_Message::get_existing_threads( $members, bboss_loggedin_user_id() );
					$existing_thread  = 0;
					if ( $previous_threads ) {
						foreach ( $previous_threads as $thread ) {
							$is_active_recipient = BBoss_Messages_Thread::is_thread_recipient( $thread->thread_id, bboss_loggedin_user_id() );
							if ( $is_active_recipient ) {

								// get the thread recipients.
								$thread                     = new BBoss_Messages_Thread( $thread->thread_id );
								$thread_recipients          = $thread->get_recipients();
								$previous_thread_recipients = array();

								// Store thread recipients to $previous_ids array.
								foreach ( $thread_recipients as $thread_recipient ) {
									if ( bboss_loggedin_user_id() !== $thread_recipient->user_id ) {
										$previous_thread_recipients[] = $thread_recipient->user_id;
									}
								}

								$current_recipients = array();
								$current_recipients = $members;
								$members            = array();

								// Store current recipients to $members array.
								foreach ( $current_recipients as $single_recipients ) {
									$members[] = (int) $single_recipients;
								}

								// check both previous and current recipients are same.
								$is_recipient_match = ( is_array( $previous_thread_recipients ) && is_array( $members ) && count( $previous_thread_recipients ) === count( $members ) && array_diff( $previous_thread_recipients, $members ) === array_diff( $members, $previous_thread_recipients ) );

								// check any messages of this thread should not be a open & all.
								$message_ids  = wp_list_pluck( $thread->messages, 'id' );
								$add_existing = true;
								foreach ( $message_ids as $id ) {
									// group_message_users not open.
									$message_users = bboss_messages_get_meta( $id, 'group_message_users', true ); // all - individual.
									if ( 'all' === $message_users ) {
										$add_existing = false;
										break;
									}
								}

								// If recipients are matched.
								if ( $is_recipient_match && $add_existing ) {
									$existing_thread = (int) $thread->thread_id;
								}
							}
						}

						if ( $existing_thread > 0 ) {
							$individual_thread_id = $existing_thread;

							// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
							$_POST['message_thread_type'] = 'reply';
						} else {
							// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
							$_POST['message_thread_type'] = 'new';
						}
					} else {
						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'new';
					}
				}

				// Else no previous thread found.
			} else {
				$previous_threads = BBoss_Messages_Message::get_existing_threads( $members, bboss_loggedin_user_id() );
				$existing_thread  = 0;

				if ( $previous_threads ) {
					foreach ( $previous_threads as $thread ) {

						$is_active_recipient = BBoss_Messages_Thread::is_thread_recipient( $thread->thread_id, bboss_loggedin_user_id() );

						if ( $is_active_recipient ) {
							// get the thread recipients.
							$thread                     = new BBoss_Messages_Thread( $thread->thread_id );
							$thread_recipients          = $thread->get_recipients();
							$previous_thread_recipients = array();

							// Store thread recipients to $previous_ids array.
							foreach ( $thread_recipients as $thread_recipient ) {
								if ( bboss_loggedin_user_id() !== $thread_recipient->user_id ) {
									$previous_thread_recipients[] = $thread_recipient->user_id;
								}
							}

							$current_recipients = array();
							$current_recipients = $members;
							$members            = array();

							// Store current recipients to $members array.
							foreach ( $current_recipients as $single_recipients ) {
								$members[] = (int) $single_recipients;
							}

							// check both previous and current recipients are same.
							$is_recipient_match = ( is_array( $previous_thread_recipients ) && is_array( $members ) && count( $previous_thread_recipients ) === count( $members ) && array_diff( $previous_thread_recipients, $members ) === array_diff( $members, $previous_thread_recipients ) );

							// check any messages of this thread should not be a open & all.
							$message_ids  = wp_list_pluck( $thread->messages, 'id' );
							$add_existing = true;
							foreach ( $message_ids as $id ) {
								// group_message_users not open.
								$message_users = bboss_messages_get_meta( $id, 'group_message_users', true ); // all - individual.
								if ( 'all' === $message_users ) {
									$add_existing = false;
									break;
								}
							}

							// If recipients are matched.
							if ( $is_recipient_match && $add_existing ) {
								$existing_thread = (int) $thread->thread_id;
							}
						}
					}

					if ( $existing_thread > 0 ) {
						$individual_thread_id = $existing_thread;

						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'reply';
					} else {
						// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
						$_POST['message_thread_type'] = 'new';
					}
				} else {
					// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "group_message_thread_type".
					$_POST['message_thread_type'] = 'new';
				}
			}

			/**
			 * Create Message based on the `message_thread_type` and `individual_thread_id`.
			 */
			if ( isset( $_POST['message_thread_type'] ) && 'new' === $_POST['message_thread_type'] ) {
				$send = bboss_groups_messages_new_message(
					array(
						'recipients'    => $members,
						'subject'       => wp_trim_words( $content, bboss_messages_get_default_subject_length() ),
						'content'       => $content,
						'error_type'    => 'wp_error',
						'append_thread' => false,
					)
				);

				bboss_groups_messages_validate_message( $send, 'individual' );
			} elseif ( isset( $_POST['message_thread_type'] ) && 'reply' === $_POST['message_thread_type'] && ! empty( $individual_thread_id ) ) {
				$new_reply = bboss_groups_messages_new_message(
					array(
						'thread_id'    => $individual_thread_id,
						'subject'      => false,
						'content'      => $content,
						'date_sent'    => bboss_core_current_time(),
						'mark_visible' => true,
						'error_type'   => 'wp_error',
					)
				);

				bboss_groups_messages_validate_message( $new_reply, 'individual' );
			}
		}

		// Else "Private Reply (BCC)" selected.
	} else {

		if ( ! empty( $members ) ) {

			// Comma separated members list to find in meta query.
			$message_users_ids = implode( ',', $members );

			// This post variable will use in "bp_media_messages_save_group_data" function for storing message meta "message_users_ids".
			$_POST['message_meta_users_list'] = $message_users_ids;

			$min_count = bboss_get_email_queue_min_count();
			if ( count( $members ) > $min_count ) {
				$chunk_members = array_chunk( $members, $min_count );
				if ( ! empty( $chunk_members ) ) {
					foreach ( $chunk_members as $members ) {
						$bb_background_updater->data(
							array(
								'type'     => 'email',
								'group'    => 'group_private_message',
								'data_id'  => $group,
								'priority' => 5,
								'callback' => 'bboss_send_group_message_background',
								'args'     => array( $_POST, $members, bboss_loggedin_user_id(), $content, true ),
							),
						);
						$bb_background_updater->save();
					}
					$bb_background_updater->dispatch();
				}

				$message = true;
			} else {
				$message = bboss_send_group_message_background( $_POST, $members, bboss_loggedin_user_id(), $content, false );
			}
		}

		if ( is_wp_error( $message ) ) {
			$response['feedback'] = $message->get_error_message();
			wp_send_json_error( $response );
		} elseif ( ! empty( $message ) ) {
			if ( 'all' !== $message_users ) {
				$response['feedback'] = __( 'Your message was sent privately to %%count%% members of this group.', 'buddyboss' );
			} else {
				$response['feedback'] = __( 'Your message was sent privately to all members of this group you can message.', 'buddyboss' );
			}

			$response['redirect_link'] = '<a href="' . bboss_loggedin_user_domain() . bboss_get_messages_slug() . '"> ' . __( 'View message.', 'buddyboss' ) . '</a>';
			$response['type']          = 'success';
			wp_send_json_success( $response );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_nouveau_ajax_groups_send_message' ) && ! function_exists( 'bp_nouveau_ajax_groups_send_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_nouveau_ajax_groups_send_message()}.
	 *
	 * @deprecated Use bboss_nouveau_ajax_groups_send_message() instead.
	 */
	function bp_nouveau_ajax_groups_send_message() {
		return bboss_nouveau_ajax_groups_send_message();
	}
}
// @bbwt-com-end compat-layer


/**
 * Check group message has been successfully sent or not.
 *
 * @param mixed  $send int|bool|WP_Error
 * @param string $type Type of the message `all` or `individual`.
 */
function bboss_groups_messages_validate_message( $send, $type = 'all' ) {
	if ( is_wp_error( $send ) ) {
		$response['feedback'] = $send->get_error_message();
		wp_send_json_error( $response );
	} elseif ( ! empty( $send ) ) {
		if ( 'individual' === $type ) {
			$response['feedback'] = __( 'Your message was sent to %%count%% members of this group.', 'buddyboss' );
		} else {
			$response['feedback'] = __( 'Your message was sent to all members of this group.', 'buddyboss' );
		}
		$response['redirect_link'] = '<a href="' . bboss_loggedin_user_domain() . bboss_get_messages_slug() . '"> ' . __( 'View message.', 'buddyboss' ) . '</a>';
		$response['type']          = 'success';
		wp_send_json_success( $response );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_groups_messages_validate_message' ) && ! function_exists( 'bp_groups_messages_validate_message' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_groups_messages_validate_message()}.
	 *
	 * @deprecated Use bboss_groups_messages_validate_message() instead.
	 */
	function bp_groups_messages_validate_message( $send, $type = 'all' ) {
		return bboss_groups_messages_validate_message( $send, $type );
	}
}
// @bbwt-com-end compat-layer

