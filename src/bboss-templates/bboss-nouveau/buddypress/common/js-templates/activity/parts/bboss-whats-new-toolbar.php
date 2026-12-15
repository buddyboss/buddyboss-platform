<?php
/**
 * The template for displaying whats new toolbar
 *
 * This template can be overridden by copying it to yourtheme/buddypress/common/js-templates/activity/parts/bboss-whats-new-toolbar.php.
 *
 * @since   1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>
<script type="text/html" id="tmpl-whats-new-toolbar">

	<?php

	/**
	 * Fires at the beginning of the whats new toolbar.
	 *
	 * @since BuddyBoss 2.6.90
	 */
	do_action( 'bb_whats_new_toolbar_before' );

	if ( bboss_is_active( 'media' ) && ( ( bboss_is_activity_directory() && ( bboss_is_profile_media_support_enabled() || bboss_is_group_media_support_enabled() ) ) || ( bboss_is_user_activity() && bboss_is_profile_media_support_enabled() ) || ( bboss_is_group_activity() && bboss_is_group_media_support_enabled() ) ) ) : ?>
		<div class="post-elements-buttons-item post-media media-support">
			<a href="#" id="activity-media-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="up-left" data-bp-tooltip="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>" aria-label="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icon-l bb-icon-camera"></i>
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
	 * Fires at the end of the whats new toolbar.
	 *
	 * @since BuddyBoss 2.6.90
	 */
	do_action( 'bb_whats_new_toolbar_after' );
	?>
</script>
