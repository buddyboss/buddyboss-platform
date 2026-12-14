<?php
/**
 * Albums search ajax Template
 *
 * This template can be overridden by copying it to yourtheme/buddypress/search/loop/albums-ajax.php.
 *
 * @package BuddyBoss\Core
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_media_album_template;
$albums_link = bboss_get_album_link();

?>
<div class="bp-search-ajax-item bboss_ajax_search_media search-media-list">
	<div class="item">

		<div class="media-album_items ac-album-list">
			<?php if ( ! empty( $bboss_media_album_template->album->media['medias'] ) ) : ?>
				<div class="media-album_thumb">
					<a href="<?php echo esc_url( $albums_link ); ?>">
						<img src="<?php echo esc_url( $bboss_media_album_template->album->media['medias'][0]->attachment_data->thumb ); ?>" alt="<?php echo wp_kses_post( bboss_get_album_title() ); ?>" />
					</a>
				</div>
			<?php else : ?>
				<a href="<?php echo esc_url( $albums_link ); ?>" class="item-avatar">
					<i class="bb-icon-f bb-icon-image-video"></i>
				</a>
			<?php endif; ?>

			<div class="media-album_details">
				<a class="media-album_name " href="<?php echo esc_url( $albums_link ); ?>">
					<span><?php echo wp_kses_post( bboss_get_album_title() ); ?></span>
				</a>
			</div>

			<div class="media-album_modified">
				<div class="media-album_details__bottom">
					<span class="media-album_author">
						<?php esc_html_e( 'By ', 'buddyboss-community-social-network-groups-forums' ); ?>
						<a href="<?php echo esc_url( $albums_link ); ?>"><?php bboss_album_author(); ?></a>
					</span>
					<span class="middot">&middot;</span>
					<span class="media-album_date"><?php echo esc_html( bboss_core_format_date( $bboss_media_album_template->album->date_created ) ); ?></span>
				</div>
			</div>

			<div class="media-album_visibility">
				<div class="media-album_details__bottom">
					<?php
					if ( bboss_is_active( 'groups' ) ) {
						$group_id = bboss_get_album_group_id();
						if ( $group_id > 0 ) {
							?>
							<span class="middot">&middot;</span>
							<span class="bp-tooltip" data-bp-tooltip-pos="left" data-bp-tooltip="<?php esc_attr_e( 'Based on group privacy', 'buddyboss-community-social-network-groups-forums' ); ?>">
								<?php bboss_album_visibility(); ?>
							</span>
							<?php
						} else {
							?>
							<span class="middot">&middot;</span>
							<span id="privacy-<?php echo esc_attr( bboss_get_album_id() ); ?>">
								<?php bboss_album_visibility(); ?>
							</span>
							<?php
						}
					} else {
						?>
						<span class="middot">&middot;</span>
						<span>
							<?php bboss_album_visibility(); ?>
						</span>
						<?php
					}
					?>
				</div>
			</div>

		</div><!--.media-folder_items-->
	</div>
</div>
