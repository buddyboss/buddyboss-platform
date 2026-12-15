<?php
/**
 * BuddyBoss Media No Media Template
 *
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="bp-feedback bp-messages info">
    <span class="bp-icon" aria-hidden="true"></span>
    <p>
		<?php
		// @bbwt-com-start addons-media
		if (
			bboss_is_active( 'video' ) &&
			(
				(
					bboss_is_profile_video_support_enabled() &&
					bboss_is_user_albums()
				) ||
				(
					bboss_is_group_video_support_enabled() &&
					bboss_is_group_albums()
				)
			)
		) {
			esc_html_e( 'Sorry, no photos or videos were found.', 'buddyboss' );
		} else {
			// @bbwt-com-end addons-media
			esc_html_e( 'Sorry, no photos were found.', 'buddyboss' );
			// @bbwt-com-start addons-media
		}
		// @bbwt-com-end addons-media
		?>
	</p>
</aside>
