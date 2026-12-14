<?php
/**
 * ReadyLaunch - Header Unread Messages template.
 *
 * This template handles displaying unread messages in the header dropdown.
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_messages_template;

$recipients       = array();
$recipient_names  = array();
$excerpt          = '';
$last_message_id  = 0;
$first_message_id = 0;

if ( bboss_has_message_threads( bboss_ajax_querystring( 'messages' ) . '&user_id=' . get_current_user_id() ) ) :

	while ( bboss_message_threads() ) :
		bboss_message_thread();

		$excerpt         = wp_strip_all_tags( bboss_create_excerpt( $bboss_messages_template->thread->last_message_content, 50, array( 'ending' => '&hellip;' ) ) );
		$last_message_id = (int) $bboss_messages_template->thread->last_message_id;

		$group_id = bboss_messages_get_meta( $last_message_id, 'group_id', true );

		// A member's reply carries no group meta, so read the group from the first message like the thread list.
		if ( ! $group_id ) {
			$first_message           = BBoss_Messages_Thread::get_first_message( bboss_get_message_thread_id() );
			$group_message_thread_id = bboss_messages_get_meta( $first_message->id, 'group_message_thread_id', true ); // group.
			$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
		}

		$group_name                = '';
		$group_avatar              = '';
		$group_link                = '';
		$group_message_users       = '';
		$group_message_type        = '';
		$group_message_thread_type = '';
		$group_message_fresh       = '';

		$is_deleted_group = 0;
		if ( ! empty( $group_id ) ) {
			$group_message_users       = bboss_messages_get_meta( $last_message_id, 'group_message_users', true );
			$group_message_type        = bboss_messages_get_meta( $last_message_id, 'group_message_type', true );
			$group_message_thread_type = bboss_messages_get_meta( $last_message_id, 'group_message_thread_type', true );
			$group_message_fresh       = bboss_messages_get_meta( $last_message_id, 'group_message_fresh', true );
			$message_from              = bboss_messages_get_meta( $last_message_id, 'message_from', true );

			if ( bboss_is_active( 'groups' ) ) {
				$group_name = bboss_get_group_name( bboss_groups_get_group( $group_id ) );
				if ( empty( $group_name ) ) {
					$group_link = 'javascript:void(0);';
				} else {
					$group_link = bboss_get_group_permalink( bboss_groups_get_group( $group_id ) );
				}

				if ( function_exists( 'bboss_disable_group_avatar_uploads' ) && bboss_disable_group_avatar_uploads() && function_exists( 'bboss_get_buddyboss_group_avatar' ) ) {
					$group_avatar = bboss_get_buddyboss_group_avatar();
				} else {
					$group_avatar = bboss_core_fetch_avatar(
						array(
							'item_id'    => $group_id,
							'object'     => 'group',
							'type'       => 'full',
							'avatar_dir' => 'group-avatars',
							/* translators: %s: Group name */
							'alt'        => sprintf( __( 'Group logo of %s', 'buddyboss-community-social-network-groups-forums' ), $group_name ),
							'title'      => $group_name,
							'html'       => false,
						)
					);
				}
			} else {

				$prefix       = apply_filters( 'bp_core_get_table_prefix', $wpdb->base_prefix );
				$groups_table = $prefix . 'bp_groups';
				$group_name   = $wpdb->get_var( "SELECT `name` FROM `{$groups_table}` WHERE `id` = '{$group_id}';" ); // db call ok; no-cache ok.
				$group_link   = 'javascript:void(0);';

				if ( ! empty( $group_name ) && ( ! function_exists( 'bboss_disable_group_avatar_uploads' ) || ( function_exists( 'bboss_disable_group_avatar_uploads' ) && ! bboss_disable_group_avatar_uploads() ) ) ) {
					$directory                = 'group-avatars';
					$avatar_size              = '-bpfull';
					$legacy_group_avatar_name = '-groupavatar-full';
					$legacy_user_avatar_name  = '-avatar2';
					$avatar_folder_dir        = bboss_core_avatar_upload_path() . '/' . $directory . '/' . $group_id;
					$avatar_folder_url        = bboss_core_avatar_url() . '/' . $directory . '/' . $group_id;

					if ( file_exists( $avatar_folder_dir ) ) {

						$group_avatar = '';

						// Open directory.
						if ( $av_dir = opendir( $avatar_folder_dir ) ) {

							// Stash files in an array once to check for one that matches.
							$avatar_files = array();
							while ( false !== ( $avatar_file = readdir( $av_dir ) ) ) {
								// Only add files to the array (skip directories).
								if ( 2 < strlen( $avatar_file ) ) {
									$avatar_files[] = $avatar_file;
								}
							}

							// Check for array.
							if ( 0 < count( $avatar_files ) ) {

								// Check for current avatar.
								foreach ( $avatar_files as $key => $value ) {
									if ( strpos( $value, $avatar_size ) !== false ) {
										$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
									}
								}

								// Legacy avatar check.
								if ( ! isset( $group_avatar ) ) {
									foreach ( $avatar_files as $key => $value ) {
										if ( strpos( $value, $legacy_user_avatar_name ) !== false ) {
											$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
										}
									}

									// Legacy group avatar check.
									if ( ! isset( $group_avatar ) ) {
										foreach ( $avatar_files as $key => $value ) {
											if ( strpos( $value, $legacy_group_avatar_name ) !== false ) {
												$group_avatar = $avatar_folder_url . '/' . $avatar_files[ $key ];
											}
										}
									}
								}
							}
						}
						// Close the avatar directory.
						closedir( $av_dir );
					}
				} elseif ( function_exists( 'bboss_attachments_get_default_profile_group_avatar_image' ) && ( function_exists( 'bboss_disable_group_avatar_uploads' ) && ! bboss_disable_group_avatar_uploads() ) ) {
					$group_avatar = bboss_attachments_get_default_profile_group_avatar_image( array( 'object' => 'group' ) );
				} elseif ( function_exists( 'bboss_get_buddyboss_group_avatar' ) && ( function_exists( 'bboss_disable_group_avatar_uploads' ) && bboss_disable_group_avatar_uploads() ) ) {
					$group_avatar = bboss_get_buddyboss_group_avatar();
				}
			}

			$is_deleted_group = ( empty( $group_name ) ) ? 1 : 0;
			$group_name       = ( empty( $group_name ) ) ? __( 'Deleted Group', 'buddyboss-community-social-network-groups-forums' ) : $group_name;

		}

		$is_group_thread = 0;
		if ( (int) $group_id > 0 ) {

			$first_message           = BBoss_Messages_Thread::get_first_message( bboss_get_message_thread_id() );
			$group_message_thread_id = bboss_messages_get_meta( $first_message->id, 'group_message_thread_id', true ); // group.
			$group_id                = (int) bboss_messages_get_meta( $first_message->id, 'group_id', true );
			$message_users           = bboss_messages_get_meta( $first_message->id, 'group_message_users', true ); // all - individual.
			$message_type            = bboss_messages_get_meta( $first_message->id, 'group_message_type', true );  // open - private.
			$message_from            = bboss_messages_get_meta( $first_message->id, 'message_from', true );        // group.

			if ( 'group' === $message_from && bboss_get_message_thread_id() === (int) $group_message_thread_id && 'all' === $message_users && 'open' === $message_type ) {
				$is_group_thread = 1;
			}
		}

		// The thread already holds one page of recipients; only the header preview is built from it.
		// Building every recipient here runs several queries per member and stalls large threads.
		if ( function_exists( 'bboss_messages_user_can_send_message' ) ) {
			// Without recipients_id the platform reads the thread's recipient IDs itself.
			$can_message = bboss_messages_user_can_send_message(
				array(
					'sender_id' => bboss_loggedin_user_id(),
					'thread_id' => $bboss_messages_template->thread->thread_id,
				)
			);
		} else {
			// The friendship check below needs every recipient.
			$bboss_messages_template->thread->recipients = $bboss_messages_template->thread->get_recipients();

			$can_message        = ( $is_group_thread || bboss_current_user_can( 'bp_moderate' ) ) ? true : apply_filters( 'bb_can_user_send_message_in_thread', true, $bboss_messages_template->thread->thread_id, (array) $bboss_messages_template->thread->recipients );
			$is_check_un_access = $can_message && ! $is_group_thread && bboss_is_active( 'friends' ) && bboss_force_friendship_to_message();
			$un_access_users    = false;
		}

		$recipients       = array();
		$other_recipients = array();
		$current_user     = false;
		if ( is_array( $bboss_messages_template->thread->recipients ) && ! $is_group_thread ) {
			foreach ( $bboss_messages_template->thread->recipients as $recipient ) {
				if ( empty( $recipient->is_deleted ) ) {
					$is_you         = bboss_loggedin_user_id() === $recipient->user_id;
					$recipient_data = array(
						'avatar'             => esc_url(
							bboss_core_fetch_avatar(
								array(
									'item_id' => $recipient->user_id,
									'object'  => 'user',
									'type'    => 'thumb',
									'width'   => BBOSS_AVATAR_THUMB_WIDTH,
									'height'  => BBOSS_AVATAR_THUMB_HEIGHT,
									'html'    => false,
								)
							)
						),
						'user_id'            => (int) $recipient->user_id,
						'user_link'          => bboss_core_get_userlink( $recipient->user_id, false, true ),
						'user_name'          => bboss_core_get_user_displayname( $recipient->user_id ),
						'is_you'             => $is_you,
						'is_user_suspended'  => function_exists( 'bboss_moderation_is_user_suspended' ) ? bboss_moderation_is_user_suspended( $recipient->user_id ) : false,
						'is_user_blocked'    => function_exists( 'bboss_moderation_is_user_blocked' ) ? bboss_moderation_is_user_blocked( $recipient->user_id ) : false,
						'is_user_blocked_by' => function_exists( 'bboss_moderation_is_user_blocked_by' ) ? bboss_moderation_is_user_blocked_by( $recipient->user_id ) : false,
						'is_deleted'         => empty( get_userdata( $recipient->user_id ) ) ? 1 : 0,
					);
					$recipients[]   = $recipient_data;

					if ( ! $is_you ) {
						$other_recipients[] = $recipient_data;
					} else {
						$current_user = $recipient_data;
					}

					if (
						! function_exists( 'bboss_messages_user_can_send_message' ) &&
						$is_check_un_access &&
						bboss_loggedin_user_id() !== $recipient->user_id &&
						true !== $un_access_users
					) {
						if ( ! bboss_friends_check_friendship( bboss_loggedin_user_id(), $recipient->user_id ) ) {
							$un_access_users = true;
						}
					}
				}
			}
		}

		if ( ! empty( $is_check_un_access ) && ! empty( $un_access_users ) ) {
			$can_message = false;
		}

		// The thread holds one page of recipients. When the page is partial, count the other members
		// who have not left the thread (release counted them from the full list); the viewer is one of them.
		$other_recipients_count = count( $other_recipients );
		if ( ! $is_group_thread && isset( $bboss_messages_template->thread->total_recipients_count ) && (int) $bboss_messages_template->thread->total_recipients_count > count( (array) $bboss_messages_template->thread->recipients ) ) {
			$active_recipients      = BBoss_Messages_Thread::get(
				array(
					'include_threads' => array( (int) $bboss_messages_template->thread->thread_id ),
					'is_deleted'      => 0,
					'per_page'        => 1,
					'fields'          => 'ids',
					'count_total'     => true,
				)
			);
			$other_recipients_count = max( 0, (int) ( isset( $active_recipients['total'] ) ? $active_recipients['total'] : 0 ) - 1 );
		}

		$include_you = $other_recipients_count >= 2;
		$first_three = array_slice( $other_recipients, 0, 3 );
		if ( count( $first_three ) === 0 ) {
			$include_you = true;
		}

		$unread_class = '';
		if ( bboss_displayed_user_id() === bboss_loggedin_user_id() ) {
			$unread_class = bboss_message_thread_has_unread() ? 'unread' : '';
		} elseif ( function_exists( 'bboss_get_thread_messages_unread_count' ) && 0 < bboss_get_thread_messages_unread_count( bboss_get_message_thread_id() ) ) {
			$unread_class = 'unread';
		}
		?>

		<li class="read-item <?php echo esc_attr( $unread_class ); ?>" data-thread-id="<?php echo esc_attr( bboss_get_message_thread_id() ); ?>">
			<span class="bb-full-link">
				<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>">
					<?php bboss_message_thread_subject(); ?>
				</a>
			</span>

			<?php
			if ( function_exists( 'bboss_messages_get_avatars' ) && ! empty( bboss_messages_get_avatars( bboss_get_message_thread_id(), get_current_user_id() ) ) ) {
				$avatars          = bboss_messages_get_avatars( bboss_get_message_thread_id(), get_current_user_id() );
				$moderation_class = function_exists( 'bboss_moderation_is_user_suspended' ) && bboss_moderation_is_user_suspended( $avatars[0]['id'] ) ? 'bp-user-suspended' : '';
				$moderation_class = function_exists( 'bboss_moderation_is_user_blocked' ) && bboss_moderation_is_user_blocked( $avatars[0]['id'] ) ? $moderation_class . ' bp-user-blocked' : $moderation_class;
				if ( ! empty( $moderation_class ) ) {
					$can_message = false;
				}
				$moderation_class = function_exists( 'bboss_moderation_is_user_blocked_by' ) && bboss_moderation_is_user_blocked_by( $avatars[0]['id'] ) ? $moderation_class . ' bp-user-blocked-by' : $moderation_class;
				?>
				<div class="notification-avatar <?php echo( 1 === count( $avatars ) && 'user' === $avatars[0]['type'] ? esc_attr( $moderation_class ) : '' ); ?>">
					<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>">
						<?php
						if ( 1 === count( $avatars ) && 'user' === $avatars[0]['type'] && function_exists( 'bboss_user_presence_html' ) ) {
							bboss_user_presence_html( $avatars[0]['id'] );
						}
						if ( count( $avatars ) > 1 ) {
							echo '<div class="thread-multiple-avatar">';
						}
						foreach ( $avatars as $avatar ) {
							// Moderated members get no hover attribute: deleted, suspended, blocked,
							// and members who blocked the viewer (is_user_blocked_by). The authoritative
							// gate is the /members/{id}/info endpoint's moderation check - these
							// attribute gates just avoid advertising a hover that would silently fail.
							$hp_attr = '';
							if ( isset( $avatar['type'] ) && 'group' === $avatar['type'] && ! empty( $avatar['id'] ) ) {
								$hp_attr = ' data-bb-hp-group="' . esc_attr( $avatar['id'] ) . '"';
							} elseif ( isset( $avatar['type'] ) && 'user' === $avatar['type'] && ! empty( $avatar['id'] ) && empty( $avatar['is_deleted'] ) && empty( $avatar['is_user_suspended'] ) && empty( $avatar['is_user_blocked'] ) && empty( $avatar['is_user_blocked_by'] ) ) {
								$hp_attr = ' data-bb-hp-profile="' . esc_attr( $avatar['id'] ) . '"';
							}
							echo '<img src="' . esc_url( $avatar['url'] ) . '" alt="' . esc_attr( $avatar['name'] ) . '"' . $hp_attr . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $hp_attr is built from esc_attr().
							if ( 1 === count( $avatars ) && isset( $avatar['is_deleted'] ) && 0 === $avatar['is_deleted'] ) { // Check user should not be deleted.
								if ( isset( $avatar['is_user_blocked'] ) && true === $avatar['is_user_blocked'] ) {
									echo '<i class="bb-icon-f bb-icon-cancel"></i>';
								} elseif ( ( isset( $avatar['is_user_blocked_by'] ) && true === $avatar['is_user_blocked_by'] ) || ! $can_message ) {
									echo '<i class="bb-icon-f bb-icon-lock"></i>';
								}
							}
						}
						if ( count( $avatars ) > 1 ) {
							echo '</div>';
						}

						?>
					</a>
				</div>
				<?php
			} elseif ( $is_group_thread ) {
				?>
				<div class="notification-avatar">
					<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>" <?php echo ( ! empty( $group_id ) && empty( $is_deleted_group ) ) ? 'data-bb-hp-group="' . esc_attr( $group_id ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_attr() in the ternary. ?>>
						<img src="<?php echo esc_url( $group_avatar ); ?>"> </a>
				</div>
				<?php
			} else {
				?>
				<div class="notification-avatar">
					<?php
					if ( $other_recipients_count > 1 ) {
						$last_sender_data = wp_list_filter( $recipients, array( 'user_id' => (int) $bboss_messages_template->thread->last_sender_id ) );
						$last_sender_data = ! empty( $last_sender_data ) ? reset( $last_sender_data ) : array();

						// The last sender can be outside the loaded page of recipients. Like release, only a member
						// who has not left the thread gets the hover attribute.
						$last_sender_id = (int) $bboss_messages_template->thread->last_sender_id;
						if ( empty( $last_sender_data ) && ! empty( $last_sender_id ) && ! in_array( $last_sender_id, array_map( 'intval', wp_list_pluck( (array) $bboss_messages_template->thread->recipients, 'user_id' ) ), true ) ) {
							$last_sender_row = BBoss_Messages_Thread::get(
								array(
									'include_threads' => array( (int) $bboss_messages_template->thread->thread_id ),
									'user_id'         => $last_sender_id,
									'is_deleted'      => 0,
									'per_page'        => 1,
									'fields'          => 'ids',
								)
							);
							if ( ! empty( $last_sender_row['recipients'] ) ) {
								$last_sender_data = array(
									'user_id'            => $last_sender_id,
									'is_user_suspended'  => function_exists( 'bboss_moderation_is_user_suspended' ) ? bboss_moderation_is_user_suspended( $last_sender_id ) : false,
									'is_user_blocked'    => function_exists( 'bboss_moderation_is_user_blocked' ) ? bboss_moderation_is_user_blocked( $last_sender_id ) : false,
									'is_user_blocked_by' => function_exists( 'bboss_moderation_is_user_blocked_by' ) ? bboss_moderation_is_user_blocked_by( $last_sender_id ) : false,
									'is_deleted'         => empty( get_userdata( $last_sender_id ) ) ? 1 : 0,
								);
							}
						}
						?>
						<a href="<?php echo esc_url( bboss_core_get_user_domain( $bboss_messages_template->thread->last_sender_id ) ); ?>" <?php echo ( ! empty( $last_sender_data['user_id'] ) && empty( $last_sender_data['is_deleted'] ) && empty( $last_sender_data['is_user_suspended'] ) && empty( $last_sender_data['is_user_blocked'] ) && empty( $last_sender_data['is_user_blocked_by'] ) ) ? 'data-bb-hp-profile="' . esc_attr( $last_sender_data['user_id'] ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_attr() in the ternary. ?>>
							<?php bboss_message_thread_avatar(); ?>
						</a>
						<?php
					} else {
						// Like release, show the other member who has not left the thread, else the viewer.
						$recipient = ! empty( $first_three[0] ) ? $first_three[0] : ( $other_recipients_count > 0 ? false : $current_user );

						// The member to show can be outside the loaded page of recipients: the other member who has
						// not left the thread (even when the viewer is on the page), or the viewer when no other member
						// is left. Release read the full list.
						if ( empty( $recipient ) && isset( $bboss_messages_template->thread->total_recipients_count ) && (int) $bboss_messages_template->thread->total_recipients_count > count( (array) $bboss_messages_template->thread->recipients ) ) {
							$page_recipients = BBoss_Messages_Thread::get(
								array(
									'include_threads' => array( (int) $bboss_messages_template->thread->thread_id ),
									'user_id'         => $other_recipients_count > 0 ? 0 : bboss_loggedin_user_id(),
									'is_deleted'      => 0,
									'per_page'        => $other_recipients_count > 0 ? 2 : 1,
								)
							);
							foreach ( (array) $page_recipients['recipients'] as $page_recipient ) {
								$page_recipient_id = (int) $page_recipient->user_id;
								$is_you            = bboss_loggedin_user_id() === $page_recipient_id;
								if ( $other_recipients_count > 0 && $is_you ) {
									continue;
								}
								$recipient = array(
									'avatar'             => esc_url(
										bboss_core_fetch_avatar(
											array(
												'item_id' => $page_recipient_id,
												'object'  => 'user',
												'type'    => 'thumb',
												'width'   => BBOSS_AVATAR_THUMB_WIDTH,
												'height'  => BBOSS_AVATAR_THUMB_HEIGHT,
												'html'    => false,
											)
										)
									),
									'user_id'            => $page_recipient_id,
									'user_link'          => bboss_core_get_userlink( $page_recipient_id, false, true ),
									'user_name'          => bboss_core_get_user_displayname( $page_recipient_id ),
									'is_you'             => $is_you,
									'is_user_suspended'  => function_exists( 'bboss_moderation_is_user_suspended' ) ? bboss_moderation_is_user_suspended( $page_recipient_id ) : false,
									'is_user_blocked'    => function_exists( 'bboss_moderation_is_user_blocked' ) ? bboss_moderation_is_user_blocked( $page_recipient_id ) : false,
									'is_user_blocked_by' => function_exists( 'bboss_moderation_is_user_blocked_by' ) ? bboss_moderation_is_user_blocked_by( $page_recipient_id ) : false,
									'is_deleted'         => empty( get_userdata( $page_recipient_id ) ) ? 1 : 0,
								);
								break;
							}
						}

						// Nothing to show (for example the viewer left the thread): print an empty avatar without notices.
						if ( empty( $recipient ) ) {
							$recipient = array(
								'user_id'   => 0,
								'user_link' => '',
								'user_name' => '',
								'avatar'    => '',
							);
						}

						// If user suspended.
						if ( isset( $recipient['is_user_suspended'] ) && true === $recipient['is_user_suspended'] ) {
							$can_message = false;
						}

						// If user blocked.
						if ( isset( $recipient['is_user_blocked'] ) && true === $recipient['is_user_blocked'] ) {
							$can_message = false;
						}
						?>
						<a href="<?php echo esc_url( $recipient['user_link'] ); ?>" <?php echo ( ! empty( $recipient['user_id'] ) && empty( $recipient['is_deleted'] ) && empty( $recipient['is_user_suspended'] ) && empty( $recipient['is_user_blocked'] ) && empty( $recipient['is_user_blocked_by'] ) ) ? 'data-bb-hp-profile="' . esc_attr( $recipient['user_id'] ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_attr() in the ternary. ?>>
							<img class="avatar" src="<?php echo esc_url( $recipient['avatar'] ); ?>" alt="<?php echo esc_attr( $recipient['user_name'] ); ?>" />
							<?php
							if ( isset( $recipient['is_deleted'] ) && 0 === $recipient['is_deleted'] ) {
								if ( isset( $recipient['is_user_blocked'] ) && true === $recipient['is_user_blocked'] ) {
									echo '<i class="bb-icon-f bb-icon-cancel"></i>';
								} elseif ( ( isset( $recipient['is_user_blocked_by'] ) && true === $recipient['is_user_blocked_by'] ) || ! $can_message ) {
									echo '<i class="bb-icon-f bb-icon-lock"></i>';
								}
							}
							?>
						</a>
						<?php
					}
					?>
				</div>
				<?php
			}
			?>
			<div class="notification-content">
				<span class="bb-full-link">
					<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>">
						<?php bboss_message_thread_subject(); ?>
					</a>
				</span>

				<?php
				if ( $is_group_thread ) {
					?>
					<span class="notification-users">
						<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>">
							<?php
							echo esc_html( ucwords( $group_name ) );
							?>
						</a>
					</span>
					<?php
				} else {
					?>
					<span class="notification-users">
						<a href="<?php bboss_message_thread_view_link( bboss_get_message_thread_id() ); ?>">
							<?php
							$recipients      = (array) $bboss_messages_template->thread->recipients;
							$recipient_names = array();

							$i = 1;
							foreach ( $recipients as $recipient ) :
								if ( bboss_loggedin_user_id() !== (int) $recipient->user_id ) :
									++$i;
									$recipient_name = bboss_core_get_user_displayname( $recipient->user_id );

									if ( empty( $recipient_name ) ) :
										$recipient_name = esc_html__( 'Deleted User', 'buddyboss-community-social-network-groups-forums' );
									endif;

									if ( bboss_is_active( 'moderation' ) ) {
										if ( function_exists( 'bboss_moderation_is_user_suspended' ) && bboss_moderation_is_user_suspended( $recipient->user_id ) ) {
											$recipient_name = function_exists( 'bboss_moderation_is_suspended_label' ) ? bboss_moderation_is_suspended_label( $recipient->user_id ) : esc_html__( 'Suspended Member', 'buddyboss-community-social-network-groups-forums' );
										} elseif ( function_exists( 'bboss_moderation_is_user_blocked' ) && bboss_moderation_is_user_blocked( $recipient->user_id ) ) {
											$recipient_name = function_exists( 'bboss_moderation_has_blocked_label' ) ? bboss_moderation_has_blocked_label( $recipient_name, $recipient->user_id ) : esc_html__( 'Blocked Member', 'buddyboss-community-social-network-groups-forums' );
										}
									}

									$recipient_names[] = ( $recipient_name ) ? ucwords( $recipient_name ) : '';

									if ( $i > 4 ) {
										break;
									}
								endif;
							endforeach;

							if ( ! empty( $recipients ) && count( $recipients ) > 5 ) {
								$recipient_names[] = esc_html__( 'others', 'buddyboss-community-social-network-groups-forums' );
							}
							echo esc_html( ! empty( $recipient_names ) ? implode( ', ', $recipient_names ) : '' );
							?>
						</a>
					</span>
					<?php
				}
				?>
				<span class="typing-indicator bp-hide"></span>
				<span class="posted">
					<?php
					if ( bboss_is_active( 'moderation' ) ) {
						$is_last_sender_suspended  = function_exists( 'bboss_moderation_is_user_suspended' ) ? bboss_moderation_is_user_suspended( $bboss_messages_template->thread->last_sender_id ) : false;
						$is_last_sender_blocked    = function_exists( 'bboss_moderation_is_user_blocked' ) ? bboss_moderation_is_user_blocked( $bboss_messages_template->thread->last_sender_id ) : false;
						$is_last_sender_blocked_by = function_exists( 'bboss_moderation_is_user_blocked_by' ) ? bboss_moderation_is_user_blocked_by( $bboss_messages_template->thread->last_sender_id ) : false;
					}

					$send_media = false;

					$exerpt = wp_strip_all_tags( bboss_create_excerpt( preg_replace( '#(<br\s*?\/?>|</(\w+)><(\w+)>)#', ' ', $bboss_messages_template->thread->last_message_content ), 50, array( 'ending' => '&hellip;' ) ) );

					if ( empty( $exerpt ) && function_exists( 'bboss' ) && bboss_is_active( 'media' ) ) :
						if ( bboss_is_messages_media_support_enabled() ) :
							$media_ids = bboss_messages_get_meta( $last_message_id, 'bp_media_ids', true );

							if ( ! empty( $media_ids ) ) :
								$media_ids = explode( ',', $media_ids );

								if ( count( $media_ids ) < 2 ) :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent a photo', 'buddyboss-community-social-network-groups-forums' );
								else :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent some photos', 'buddyboss-community-social-network-groups-forums' );
								endif;
							endif;
						endif;

						if ( function_exists( 'bboss_is_messages_video_support_enabled' ) && bboss_is_messages_video_support_enabled() ) :
							$video_ids = bboss_messages_get_meta( $last_message_id, 'bp_video_ids', true );

							if ( ! empty( $video_ids ) ) :
								$video_ids = explode( ',', $video_ids );

								if ( count( $video_ids ) < 2 ) :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent a video', 'buddyboss-community-social-network-groups-forums' );
								else :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent some videos', 'buddyboss-community-social-network-groups-forums' );
								endif;
							endif;
						endif;

						if ( function_exists( 'bboss_is_messages_document_support_enabled' ) && bboss_is_messages_document_support_enabled() ) :
							$document_ids = bboss_messages_get_meta( $last_message_id, 'bp_document_ids', true );

							if ( ! empty( $document_ids ) ) :
								$document_ids = explode( ',', $document_ids );

								if ( count( $document_ids ) < 2 ) :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent a document', 'buddyboss-community-social-network-groups-forums' );
								else :
									$send_media = true;
									$exerpt     = esc_html__( 'Sent some documents', 'buddyboss-community-social-network-groups-forums' );
								endif;
							endif;
						endif;

						if ( bboss_is_messages_gif_support_enabled() ) :
							$gif_data = bboss_messages_get_meta( $last_message_id, '_gif_data', true );

							if ( ! empty( $gif_data ) ) :
								$send_media = true;
								$exerpt     = esc_html__( 'Sent a gif', 'buddyboss-community-social-network-groups-forums' );
							endif;
						endif;
					endif;

					if ( bboss_is_active( 'moderation' ) ) {
						if ( $is_last_sender_suspended ) {
							$exerpt = bboss_moderation_is_suspended_message( $exerpt, BBoss_Moderation_Message::$moderation_type, $last_message_id );
						} elseif ( $is_last_sender_blocked_by ) {
							$exerpt = bboss_moderation_is_blocked_message( $exerpt, BBoss_Moderation_Message::$moderation_type, $last_message_id );
						} elseif ( $is_last_sender_blocked ) {
							$exerpt = bboss_moderation_has_blocked_message( $exerpt, BBoss_Moderation_Message::$moderation_type, $last_message_id );
						}
					}

					if ( (int) bboss_loggedin_user_id() === (int) $bboss_messages_template->thread->last_sender_id ) {
						if ( $send_media ) {
							echo esc_html( stripslashes_deep( strtolower( $exerpt ) ) );
						} else {
							echo esc_html( stripslashes_deep( $exerpt ) );
						}
					} else {
						$last_sender = bboss_core_get_user_displayname( $bboss_messages_template->thread->last_sender_id );
						if ( bboss_is_active( 'moderation' ) ) {
							if ( $is_last_sender_suspended ) {
								$last_sender = function_exists( 'bboss_moderation_is_suspended_label' ) ? bboss_moderation_is_suspended_label( $bboss_messages_template->thread->last_sender_id ) : esc_html__( 'Suspended Member', 'buddyboss-community-social-network-groups-forums' );
							} elseif ( $is_last_sender_blocked ) {
								$last_sender = function_exists( 'bboss_moderation_has_blocked_label' ) ? bboss_moderation_has_blocked_label( $last_sender, $bboss_messages_template->thread->last_sender_id ) : esc_html__( 'Blocked Member', 'buddyboss-community-social-network-groups-forums' );
							}
						}
						// For conversations with a single recipient - Don't include the name of the last person to message before the message content.
						if ( ! $is_group_thread && ! empty( $recipients ) && 1 === $other_recipients_count ) {
							$last_sender = '';
						}
						if ( $last_sender ) {
							if ( $send_media ) {
								echo esc_html( $last_sender ) . ' ' . esc_html( stripslashes_deep( strtolower( $exerpt ) ) );
							} else {
								echo esc_html( $last_sender ) . ': ' . esc_html( stripslashes_deep( $exerpt ) );
							}
						} else {
							echo esc_html( stripslashes_deep( $exerpt ) );
						}
					}
					?>
				</span>
			</div>
		</li>
		<?php
	endwhile;

else :
	?>
	<li class="bs-item-wrap bb-rl-no-messages-wrap">
		<div class="notification-content">
			<div class="bb-rl-no-messages">
				<i class="bb-icons-rl-chats-circle"></i>
				<h3><?php esc_html_e( 'No message found', 'buddyboss-community-social-network-groups-forums' ); ?></h3>
				<div class="bb-rl-no-messages-description">
					<?php esc_html_e( 'When you have new messages, they will appear here.', 'buddyboss-community-social-network-groups-forums' ); ?>
				</div>
				<div class="bb-rl-no-messages-button">
					<a href="<?php echo esc_url( trailingslashit( bboss_loggedin_user_domain() . bboss_get_messages_slug() ) ); ?>" class="bb-rl-button bb-rl-button--brandFill bb-rl-button--small">
						<i class="bb-icons-rl-plus"></i>
						<?php esc_html_e( 'New', 'buddyboss-community-social-network-groups-forums' ); ?>
					</a>
				</div>
			</div>
		</div>
	</li>
	<?php
endif;
