<?php
/**
 * ReadyLaunch - The template for displaying what's new toolbar
 *
 * @since   BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>
<script type="text/html" id="tmpl-whats-new-toolbar">
	<div class="bb-rl-whats-new-toolbar--inner flex items-center">
	<?php

	/**
	 * Fires at the beginning of the what's new toolbar.
	 *
	 * @since BuddyBoss 2.9.00
	 */
	do_action( 'bb_whats_new_toolbar_before' );

	if ( bboss_is_active( 'media' ) && ( ( bboss_is_activity_directory() && ( bboss_is_profile_media_support_enabled() || bboss_is_group_media_support_enabled() ) ) || ( bboss_is_user_activity() && bboss_is_profile_media_support_enabled() ) || ( bboss_is_group_activity() && bboss_is_group_media_support_enabled() ) ) ) :
		?>
		<div class="bb-rl-post-elements-buttons-item bb-rl-post-media bb-rl-media-support">
			<a href="#" id="bb-rl-activity-media-button" class="bb-rl-toolbar-button bp-tooltip" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>" aria-label="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icons-rl-camera"></i>
			</a>
		</div>
	<?php endif; ?>
	<?php
	?>
	<?php
	$extensions = ( function_exists( 'bp_document_get_allowed_extension' ) ) ? bp_document_get_allowed_extension() : '';
	?>

<?php

	/**
	 * Fires at the end of the what's new toolbar.
	 *
	 * @since BuddyBoss 2.9.00
	 */
	do_action( 'bb_whats_new_toolbar_after' );
	?>
	</div><!-- .bb-rl-whats-new-toolbar--inner -->

	<div class="bb-rl-whats-new-toolbar--addon flex items-center">
		<?php
		if (
			bboss_is_active( 'media' ) &&
			(
				(
					bboss_is_activity_directory() &&
					(
						bboss_is_profiles_emoji_support_enabled() ||
						bboss_is_groups_emoji_support_enabled()
					)
				) ||
				(
					bboss_is_user_activity() &&
					bboss_is_profiles_emoji_support_enabled()
				) ||
				(
					bboss_is_group_activity() &&
					bboss_is_groups_emoji_support_enabled()
				)
			)
		) :
			?>
			<div class="bb-rl-post-elements-buttons-item bb-rl-post-emoji bp-tooltip" data-bp-tooltip-pos="up-right" data-bp-tooltip="<?php esc_attr_e( 'Emoji', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icons-rl-smiley"></i>
			</div>
		<?php endif; ?>
		<div class="bb-rl-post-elements-buttons-item bb-rl-show-toolbar" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>" data-bp-tooltip-hide="<?php esc_html_e( 'Hide formatting', 'buddyboss-community-social-network-groups-forums' ); ?>" data-bp-tooltip-show="<?php esc_attr_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>">
			<a href="#" id="bb-rl-show-toolbar-button" class="bb-rl-toolbar-button bp-tooltip" aria-label="<?php esc_attr_e( 'Show formatting', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<span class="bb-icons-rl-text-aa"></span>
			</a>
		</div>
	</div><!-- .bb-rl-whats-new-toolbar--addon -->
</script>
