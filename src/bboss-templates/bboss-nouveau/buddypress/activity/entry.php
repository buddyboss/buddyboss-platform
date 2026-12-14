<?php
/**
 * The template for BuddyBoss - Activity Feed (Single Item)
 *
 * This template is used by activity-loop.php and AJAX functions to show
 * each activity.
 *
 * This template can be overridden by copying it to yourtheme/buddypress/activity/entry.php.
 *
 * @since   BuddyPress 3.0.0
 * @version 1.0.0
 * @package BuddyBoss
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

bboss_nouveau_activity_hook( 'before', 'entry' );

$activity_id    = bboss_get_activity_id();
$activity_metas = bboss_activity_get_metadata( $activity_id );

$link_preview_string = '';
$link_url            = '';

$link_preview_data = ! empty( $activity_metas['_link_preview_data'][0] ) ? maybe_unserialize( $activity_metas['_link_preview_data'][0] ) : array();
if ( ! empty( $link_preview_data ) && count( $link_preview_data ) ) {
	$link_preview_string = wp_json_encode( $link_preview_data );
	$link_url            = ! empty( $link_preview_data['url'] ) ? $link_preview_data['url'] : '';
}

$link_embed = $activity_metas['_link_embed'][0] ?? '';
if ( ! empty( $link_embed ) ) {
	$link_url = $link_embed;
}

// translators: %s: User display name.
$activity_popup_title = sprintf( esc_html__( '%s\'s post', 'buddyboss' ), bboss_core_get_user_displayname( bboss_get_activity_user_id() ) );

?>

<li class="<?php bboss_activity_css_class(); ?>" id="activity-<?php echo esc_attr( $activity_id ); ?>" data-bp-activity-id="<?php echo esc_attr( $activity_id ); ?>" data-bp-timestamp="<?php bboss_nouveau_activity_timestamp(); ?>" data-bb-updated-timestamp="<?php bboss_nouveau_activity_updated_timestamp(); ?>" data-bp-activity="<?php bboss_nouveau_edit_activity_data(); ?>" data-link-preview='<?php echo esc_html( $link_preview_string ); ?>' data-link-url='<?php echo empty( $link_url ) ? '' : esc_url( $link_url ); ?>' data-activity-popup-title='<?php echo empty( $activity_popup_title ) ? '' : esc_html( $activity_popup_title ); ?>'>

	<?php bboss_nouveau_activity_entry_bubble_buttons(); ?>

	<div class="bb-pin-action">
<?php // @bbwt-com-start paid-activity-features ?>
		<span class="bb-pin-action_button" data-balloon-pos="up" data-balloon="<?php esc_attr_e( 'Pinned Post', 'buddyboss' ); ?>">
			<i class="bb-icon-f bb-icon-thumbtack"></i>
		</span>
<?php // @bbwt-com-end paid-activity-features ?>
		<?php
		$notification_type = bboss_activity_enabled_notification( 'bb_activity_comment', bboss_loggedin_user_id() );
		if ( ! empty( $notification_type ) && ! empty( array_filter( $notification_type ) ) ) {
			?>
			<span class="bb-mute-action_button" data-balloon-pos="up" data-balloon="<?php esc_attr_e( 'Turned off notifications', 'buddyboss' ); ?>">
				<i class="bb-icon-f bb-icon-bell-slash"></i>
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
		<div class="activity-feature-image">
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

	$user_link       = bboss_get_activity_user_link();
	$user_id         = bboss_get_activity_user_id();
	$hp_profile_attr = ! empty( $user_id ) ? 'data-bb-hp-profile="' . esc_attr( $user_id ) . '"' : '';

	if ( bboss_is_active( 'groups' ) && ! bboss_is_group() && bboss()->groups->id === bboss_get_activity_object_name() ) :

		// If group activity.
		$group_id        = (int) $activities_template->activity->item_id;
		$group           = bboss_groups_get_group( $group_id );
		$group_name      = bboss_get_group_name( $group );
		$group_name      = ! empty( $group_name ) ? esc_html( $group_name ) : '';
		$group_permalink = bboss_get_group_permalink( $group );
		$activity_link   = bboss_activity_get_permalink( $activities_template->activity->id, $activities_template->activity );
		$activity_link   = ! empty( $activity_link ) ? esc_url( $activity_link ) : '';
		$hp_group_attr   = ! empty( $group_id ) ? 'data-bb-hp-group="' . esc_attr( $group_id ) . '"' : '';
		?>
		<div class="bp-activity-head-group">
			<div class="activity-group-avatar">
				<div class="group-avatar">
					<a class="group-avatar-wrap mobile-center" href="<?php echo esc_url( $group_permalink ); ?>" <?php echo wp_kses_post( $hp_group_attr ); ?>>
						<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by bp_core_fetch_avatar(), which escapes the URL with esc_url() and every attribute value it builds with esc_attr().
						echo bboss_core_fetch_avatar(
							array(
								'item_id'    => $group->id,
								'avatar_dir' => 'group-avatars',
								'type'       => 'thumb',
								'object'     => 'group',
								'width'      => 100,
								'height'     => 100,
								'class'      => 'avatar bb-hp-group-avatar',
							)
						);
						?>
					</a>
				</div>
				<div class="author-avatar">
					<a href="<?php echo esc_url( $user_link ); ?>" <?php echo wp_kses_post( $hp_profile_attr ); ?>>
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

			<div class="activity-header activity-header--group">
				<div class="activity-group-heading">
					<a href="<?php echo esc_url( $group_permalink ); ?>" <?php echo wp_kses_post( $hp_group_attr ); ?>>
						<?php echo esc_html( $group_name ); ?>
					</a>
				</div>
				<div class="activity-group-post-meta">
					<span class="activity-post-author">
						<?php
						$activity_type   = bboss_get_activity_type();
						$activity_object = bboss_get_activity_object_name();

						if ( 'groups' === $activity_object && 'activity_update' === $activity_type ) {
							// Show only user link and display name.
							?>
							<a href="<?php echo esc_url( $user_link ); ?>" <?php echo wp_kses_post( $hp_profile_attr ); ?>>
								<?php echo esc_html( bboss_core_get_user_displayname( $activities_template->activity->user_id ) ); ?>
							</a>
							<?php
						} else {
							// Show the default activity action.
							bboss_activity_action();
						}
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
						<p class="activity-topic 3">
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

		<div class="activity-avatar item-avatar">
			<a href="<?php echo esc_url( $user_link ); ?>" <?php echo wp_kses_post( $hp_profile_attr ); ?>>
				<?php
					bboss_activity_avatar(
						array(
							'type'  => 'full',
							'class' => 'avatar bb-hp-profile-avatar',
						)
					);
				?>
			</a>
		</div>

		<div class="activity-header">
			<?php
			bboss_activity_action();
			bboss_nouveau_activity_is_edited();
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

	<?php endif; ?>

	<?php
	if ( bboss_activity_has_post_title() ) {
		?>
		<div class="activity-title">
			<h2><?php bboss_activity_post_title(); ?></h2>
		</div>
		<?php
	}
	?>

	<div class="activity-content <?php bboss_activity_entry_css_class(); ?>">

		<?php
		bboss_nouveau_activity_hook( 'before', 'activity_content' );

		if ( bboss_nouveau_activity_has_content() ) :
			?>
				<div class="activity-inner"><?php bboss_nouveau_activity_content(); ?></div>
			<?php
		endif;

		bboss_nouveau_activity_hook( 'after', 'activity_content' );
		bboss_nouveau_activity_state();
		bboss_activity_load_progress_bar_state();
		bboss_nouveau_activity_entry_buttons();
		?>
	</div>

	<?php
	bboss_nouveau_activity_hook( 'before', 'entry_comments' );

	$closed_notice = bboss_get_close_activity_comments_notice( $activity_id );
	if ( ! empty( $closed_notice ) ) {
		?>

		<div class='bb-activity-closed-comments-notice'><?php echo esc_html( $closed_notice ); ?></div>
		<?php
	}

	if ( bboss_activity_can_comment() ) {
		$class = 'activity-comments';
		if ( 'blogs' === bboss_get_activity_object_name() ) {
			$class .= get_option( 'thread_comments' ) ? ' threaded-comments threaded-level-' . get_option( 'thread_comments_depth' ) : '';
		} else {
			$class .= bboss_is_activity_comment_threading_enabled() ? ' threaded-comments threaded-level-' . bboss_get_activity_comment_threading_depth() : '';
		}
		?>
		<div class="<?php echo esc_attr( $class ); ?>">
			<?php
			if ( bboss_activity_get_comment_count() ) {
				bboss_activity_comments();
			} else {
				// Always output an empty <ul> when there are no comments to ensure proper DOM structure for comment submission
				$activity_id = bboss_get_activity_id();
				echo '<ul data-activity_id="' . esc_attr( $activity_id ) . '" data-parent_comment_id="' . esc_attr( $activity_id ) . '"></ul>';
			}

			if ( is_user_logged_in() ) {
				bboss_nouveau_activity_comment_form();
			}
			?>

		</div>

		<?php
	}
	bboss_nouveau_activity_hook( 'after', 'entry_comments' );
	?>

</li>

<?php
bboss_nouveau_activity_hook( 'after', 'entry' );
