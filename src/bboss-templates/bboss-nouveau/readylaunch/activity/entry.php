<?php
/**
 * ReadyLaunch - The template for BuddyBoss - Activity Feed (Single Item).
 *
 * This template handles the display of individual activity entries in the feed
 * including user/group avatars, content, actions, and comments functionality.
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

bboss_nouveau_activity_hook( 'before', 'entry' );

$activity_id         = bboss_get_activity_id();
$activity_metas      = bboss_activity_get_metadata( $activity_id );
$link_preview_data   = ! empty( $activity_metas['_link_preview_data'][0] ) ? maybe_unserialize( $activity_metas['_link_preview_data'][0] ) : array();
$link_preview_string = ! empty( $link_preview_data ) && count( $link_preview_data ) ? wp_json_encode( $link_preview_data ) : '';
$link_url            = ! empty( $link_preview_data ) && count( $link_preview_data ) ? ( ! empty( $link_preview_data['url'] ) ? $link_preview_data['url'] : '' ) : '';
$link_embed          = isset( $activity_metas['_link_embed'][0] ) ? $activity_metas['_link_embed'][0] : '';
if ( ! empty( $link_embed ) ) {
	$link_url = $link_embed;
}
/* translators: %s: user display name for post title */
$activity_popup_title        = sprintf( esc_html__( '%s\'s post', 'buddyboss' ), bboss_core_get_user_displayname( bboss_get_activity_user_id() ) );
$bb_rl_activity_class_exists = class_exists( 'BBoss_Activity_Readylaunch' ) ? BBoss_Activity_Readylaunch::instance() : false;
?>
	<li class="<?php bboss_activity_css_class(); ?>" id="bb-rl-activity-<?php echo esc_attr( $activity_id ); ?>" data-bp-activity-id="<?php echo esc_attr( $activity_id ); ?>" data-bp-timestamp="<?php bboss_nouveau_activity_timestamp(); ?>" data-bp-activity="<?php bboss_nouveau_edit_activity_data(); ?>" data-link-preview='<?php echo esc_attr( $link_preview_string ); ?>' data-link-url='<?php echo empty( $link_url ) ? '' : esc_url( $link_url ); ?>' data-activity-popup-title='<?php echo empty( $activity_popup_title ) ? '' : esc_html( $activity_popup_title ); ?>'>

		<?php bboss_nouveau_activity_entry_bubble_buttons(); ?>

		<div class="bb-rl-pin-action">
<?php // @bbwt-com-start paid-activity-features ?>
			<span class="bb-rl-pin-action_button" data-balloon-pos="up" data-balloon="<?php esc_attr_e( 'Pinned Post', 'buddyboss' ); ?>">
				<i class="bb-icons-rl-push-pin"></i>
			</span>
<?php // @bbwt-com-end paid-activity-features ?>
			<?php
			$notification_type = bboss_activity_enabled_notification( 'bb_activity_comment', bboss_loggedin_user_id() );
			if ( ! empty( $notification_type ) && ! empty( array_filter( $notification_type ) ) ) {
				?>
				<span class="bb-rl-mute-action_button" data-balloon-pos="up" data-balloon="<?php esc_attr_e( 'Turned off notifications', 'buddyboss' ); ?>">
					<i class="bb-icons-rl-bell-slash"></i>
				</span>
				<?php
			}
			?>
		</div>

<?php // @bbwt-com-start paid-activity-features ?>
		<?php
		if (
			function_exists( 'bb_pro_activity_post_feature_image_instance' ) &&
			bb_pro_activity_post_feature_image_instance() &&
			method_exists( bb_pro_activity_post_feature_image_instance(), 'bb_get_feature_image_data' )
		) {
			?>
			<div class="bb-rl-activity-feature-image">
				<?php
				$feature_image_data = bb_pro_activity_post_feature_image_instance()->bb_get_feature_image_data( $activity_id );
				if ( ! empty( $feature_image_data ) ) {
					?>
					<img class="activity-feature-image-media" src="<?php echo esc_url( $feature_image_data['url'] ); ?>" alt="<?php echo esc_attr( $feature_image_data['title'] ); ?>" />
					<?php
				}
				?>
			</div>
			<?php
		}
		?>
<?php // @bbwt-com-end paid-activity-features ?>

		<?php
		global $activities_template;
		$user_link           = bboss_get_activity_user_link();
		$user_link           = ! empty( $user_link ) ? esc_url( $user_link ) : '';
		$user_link_with_html = bboss_core_get_userlink( $activities_template->activity->user_id );
		if ( bboss_is_active( 'groups' ) && ! bboss_is_group() && bboss()->groups->id === bboss_get_activity_object_name() ) :

			// If group activity.
			$group_id        = (int) $activities_template->activity->item_id;
			$group           = bboss_groups_get_group( $group_id );
			$group_name      = bboss_get_group_name( $group );
			$group_name      = ! empty( $group_name ) ? esc_html( $group_name ) : '';
			$group_permalink = bboss_get_group_permalink( $group );
			$group_permalink = ! empty( $group_permalink ) ? esc_url( $group_permalink ) : '';
			$activity_link   = bboss_activity_get_permalink( $activities_template->activity->id, $activities_template->activity );
			$activity_link   = ! empty( $activity_link ) ? esc_url( $activity_link ) : '';
			?>
			<div class="bb-rl-activity-head-group">
				<div class="bb-rl-activity-group-avatar">
					<div class="bb-rl-group-avatar">
						<a class="bb-rl-group-avatar-wrap bb-rl-mobile-center" href="<?php echo esc_url( $group_permalink ); ?>" data-bb-hp-group="<?php echo esc_attr( $group_id ); ?>">
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- avatar markup built by bp_core_fetch_avatar(), which escapes the URL and attributes.
							echo bboss_core_fetch_avatar(
								array(
									'item_id'    => $group->id,
									'avatar_dir' => 'group-avatars',
									'type'       => 'thumb',
									'object'     => 'group',
									'width'      => 100,
									'height'     => 100,
								)
							);
							?>
						</a>
					</div>
					<div class="bb-rl-author-avatar">
						<a href="<?php echo esc_url( $user_link ); ?>" data-bb-hp-profile="<?php echo esc_attr( bboss_get_activity_user_id() ); ?>">
							<?php
							bboss_activity_avatar(
								array(
									'type'  => 'thumb',
									'class' => 'avatar bb-hp-profile-avatar',
								)
							);
							?>
						</a>
					</div>
				</div>

				<div class="bb-rl-activity-header bb-rl-activity-header--group">
					<div class="bb-rl-activity-group-heading">
						<a href="<?php echo esc_url( $group_permalink ); ?>" data-bb-hp-group="<?php echo esc_attr( $group_id ); ?>"><?php echo esc_html( $group_name ); ?></a>
					</div>
					<div class="bb-rl-activity-group-post-meta">
						<span class="bb-rl-activity-post-author">
							<?php
							$activity_type   = bboss_get_activity_type();
							$activity_object = bboss_get_activity_object_name();
							$activity_action = bboss_get_activity_action( array( 'no_timestamp' => true ) );

							$activity_action = $bb_rl_activity_class_exists ? $bb_rl_activity_class_exists->bb_rl_activity_new_update_action(
								array(
									'activity_action' => $activity_action,
									'activity'        => $activities_template->activity,
									'group'           => $group,
								)
							) : $activity_action;
							echo wp_kses_post( $activity_action );
							?>
						</span>
						<a href="<?php echo esc_url( $activity_link ); ?>">
							<?php
							$activity_date_recorded = bboss_get_activity_date_recorded();
							printf(
								'<span class="time-since" data-livestamp="%1$s">%2$s</span>',
								esc_attr( bboss_core_get_iso8601_date( $activity_date_recorded ) ),
								esc_html( bboss_core_time_since( $activity_date_recorded ) )
							);
							?>
						</a>
						<?php
						if ( function_exists( 'bboss_nouveau_activity_is_edited' ) ) {
							bboss_nouveau_activity_is_edited();
						}
						if ( function_exists( 'bboss_nouveau_activity_privacy' ) ) {
							bboss_nouveau_activity_privacy();
						}
						// @bbwt-com-start paid-activity-features
						if (
							function_exists( 'bb_is_enabled_group_activity_topics' ) &&
							bb_is_enabled_group_activity_topics()
						) {
							?>
							<p class="activity-topic">
								<?php
								if (
									function_exists( 'bboss_activity_topics_manager_instance' ) &&
									method_exists( bboss_activity_topics_manager_instance(), 'bb_get_activity_topic_url' )
								) {
									echo wp_kses_post(
										bboss_activity_topics_manager_instance()->bb_get_activity_topic_url(
											array(
												'activity_id' => bboss_get_activity_id(),
												'html'        => true,
											)
										)
									);
								}
								?>
							</p>
							<?php
						}
						// @bbwt-com-end paid-activity-features
						?>
					</div>
				</div>
			</div>

		<?php else : ?>
			<?php
			$friendship_created = false;
			if ( bboss_is_active( 'friends' ) && 'friendship_created' === $activities_template->activity->type ) {
				$friendship_created = true;
			}
			?>
			<div class="bb-rl-activity-head">
				<div class="bb-rl-activity-avatar bb-rl-item-avatar <?php echo $friendship_created ? esc_attr( 'bb-rl-multiple-avatars' ) : ''; ?>" data-bb-hp-profile="<?php echo esc_attr( bboss_get_activity_user_id() ); ?>">
					<a href="<?php echo esc_url( $user_link ); ?>">
						<?php
						bboss_activity_avatar(
							array(
								'type'  => 'full',
								'class' => 'avatar bb-hp-profile-avatar',
							)
						);
						?>
					</a>
					<?php
					if ( $friendship_created ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- avatar markup built by bp_get_activity_secondary_avatar().
						echo bboss_get_activity_secondary_avatar( $activities_template->activity->secondary_item_id );
					}
					?>
				</div>
				<div class="bb-rl-activity-header">
					<?php
					$activity_type   = bboss_get_activity_type();
					$activity_object = bboss_get_activity_object_name();
					$activity_action = bboss_get_activity_action( array( 'no_timestamp' => true ) );

					$activity_action = $bb_rl_activity_class_exists ? $bb_rl_activity_class_exists->bb_rl_activity_new_update_action(
						array(
							'activity_action' => $activity_action,
							'activity'        => $activities_template->activity,
						)
					) : $activity_action;

					echo wp_kses_post( $activity_action );
					?>
					<p class="activity-date">
						<a href="<?php echo esc_url( bboss_activity_get_permalink( $activity_id ) ); ?>">
							<?php
							$activity_date_recorded = bboss_get_activity_date_recorded();
							printf(
								'<span class="time-since" data-livestamp="%1$s">%2$s</span>',
								esc_attr( bboss_core_get_iso8601_date( $activity_date_recorded ) ),
								esc_html( bboss_core_time_since( $activity_date_recorded ) )
							);
							?>
						</a>
						<?php
						bboss_nouveau_activity_is_edited();
						?>
					</p>
					<?php
					bboss_nouveau_activity_privacy();
					$bb_show_activity_topic = (
						'groups' !== $activities_template->activity->component &&
						function_exists( 'bboss_is_enabled_activity_topics' ) &&
						bboss_is_enabled_activity_topics()
					);
					// @bbwt-com-start paid-activity-features
					if ( 'groups' === $activities_template->activity->component ) {
						$bb_show_activity_topic = (
							function_exists( 'bb_is_enabled_group_activity_topics' ) &&
							bb_is_enabled_group_activity_topics()
						);
					}
					// @bbwt-com-end paid-activity-features
					if ( $bb_show_activity_topic ) {
						?>
						<p class="activity-topic">
							<?php
							if (
								function_exists( 'bboss_activity_topics_manager_instance' ) &&
								method_exists( bboss_activity_topics_manager_instance(), 'bb_get_activity_topic_url' )
							) {
								echo wp_kses_post(
									bboss_activity_topics_manager_instance()->bb_get_activity_topic_url(
										array(
											'activity_id' => bboss_get_activity_id(),
											'html'        => true,
										)
									)
								);
							}
							?>
						</p>
						<?php
					}
					?>
				</div>
			</div>

		<?php endif; ?>

		<?php
		if ( bboss_activity_has_post_title() ) {
			?>
			<div class="bb-rl-activity-title">
				<h2><?php bboss_activity_post_title(); ?></h2>
			</div>
			<?php
		}
		?>

		<div class="bb-rl-activity-content <?php bboss_activity_entry_css_class(); ?>">
			<?php
			bboss_nouveau_activity_hook( 'before', 'activity_content' );
			if ( bboss_nouveau_activity_has_content() ) :
				?>
				<div class="bb-rl-activity-inner">
					<?php
					bboss_nouveau_activity_content();

					if ( function_exists( 'bboss_nouveau_activity_inner_buttons' ) ) {
						bboss_nouveau_activity_inner_buttons();
					}
					?>
				</div>
				<?php
			endif;

			bboss_nouveau_activity_hook( 'after', 'activity_content' );
			bboss_activity_load_progress_bar_state();
			?>
			<div class="bb-rl-activity-footer-actions">
				<?php
				bboss_nouveau_activity_entry_buttons();
				$bb_rl_activity_class_exists ? $bb_rl_activity_class_exists->bb_rl_activity_state() : '';
				?>
			</div>
		</div>

		<?php
		bboss_nouveau_activity_hook( 'before', 'entry_comments' );

		if ( bboss_activity_can_comment() ) {
			$class = 'bb-rl-activity-comments';
			if ( 'blogs' === bboss_get_activity_object_name() ) {
				$class .= get_option( 'thread_comments' ) ? ' bb-rl-threaded-comments bb-rl-threaded-level-' . get_option( 'thread_comments_depth' ) : '';
			} else {
				$class .= bboss_is_activity_comment_threading_enabled() ? ' bb-rl-threaded-comments bb-rl-threaded-level-' . bboss_get_activity_comment_threading_depth() : '';
			}
			?>
			<div class="<?php echo esc_attr( $class ); ?>">
				<?php
				if ( bboss_activity_get_comment_count() ) {
					bboss_activity_comments();
				} else {
					echo '<ul data-activity_id=' . esc_attr( $activity_id ) . ' data-parent_comment_id=' . esc_attr( $activity_id ) . '></ul>';
				}
				$comment_count = $bb_rl_activity_class_exists->bb_rl_get_activity_comment_count( $activity_id );
				if (
					is_user_logged_in() &&
					(
						! $comment_count ||
						bboss_is_single_activity()
					)
				) {
					bboss_nouveau_activity_comment_form();
				}
				?>
			</div>

			<?php
		}
		bboss_nouveau_activity_hook( 'after', 'entry_comments' );

		$closed_notice = bboss_get_close_activity_comments_notice( $activity_id );
		if ( ! empty( $closed_notice ) ) {
			?>
			<div class='bb-rl-activity-closed-comments-notice'>
				<?php echo esc_html( $closed_notice ); ?>
			</div>
			<?php
		}
		?>
	</li>

<?php
bboss_nouveau_activity_hook( 'after', 'entry' );
