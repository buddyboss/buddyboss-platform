<?php
/**
 * ReadyLaunch - Search Loop Albums template.
 *
 * The template for search results for albums.
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_media_album_template;
$albums_link = bboss_get_album_link();
?>
<li data-bp-item-id="<?php bboss_album_id(); ?>" data-bp-item-component="media" class="search-media-list bp-search-item bb-rl-search-post-item">
	<div class="list-wrap">
		<div class="item-avatar">
			<div class="media-album_thumb">
				<?php if ( ! empty( $bboss_media_album_template->album->media['medias'] ) ) : ?>
					<a href="<?php echo esc_url( $albums_link ); ?>" data-bb-hp-profile="<?php echo esc_attr( bboss_get_album_user_id() ); ?>">
						<img src="<?php echo esc_url( $bboss_media_album_template->album->media['medias'][0]->attachment_data->thumb ); ?>" alt="<?php echo wp_kses_post( bboss_get_album_title() ); ?>" />
					</a>
				<?php else : ?>
					<div class="item-avatar">
						<a href="<?php echo esc_url( $albums_link ); ?>">
							<i class="bb-icon-f bb-icon-image-video"></i>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="item">

			<div class="media-album_items ac-album-list">
				<div class="media-album_details">
					<h2 class="item-title album-title">
						<a class="media-album_name " href="<?php echo esc_url( $albums_link ); ?>">
							<span><?php echo wp_kses_post( bboss_get_album_title() ); ?></span>
						</a>
					</h2>
				</div>

				<div class="entry-meta">
					<div class="media-album_modified">
						<div class="media-album_details__bottom">
							<span class="media-album_author">
								<?php esc_html_e( 'By ', 'buddyboss-community-social-network-groups-forums' ); ?>
								<a href="<?php echo esc_url( $albums_link ); ?>" data-bb-hp-profile="<?php echo esc_attr( bboss_get_album_user_id() ); ?>"><?php bboss_album_author(); ?></a>
							</span>
							<span class="middot">&middot;</span>
							<span class="media-album_date"><?php echo esc_html( bboss_core_format_date( $bboss_media_album_template->album->date_created ) ); ?></span>
						</div>
					</div>

					<span class="middot">&middot;</span>
					<span class="media-photo_count">
						<?php
						printf(
						// translators: Photos count.
							esc_html( _n( '%s photo', '%s photos', $bboss_media_album_template->album->media['total'], 'buddyboss-community-social-network-groups-forums' ) ),
							esc_attr( bboss_core_number_format( $bboss_media_album_template->album->media['total'] ) )
						);
						?>
					</span>
					<?php
					if ( bboss_is_active( 'video' ) && ( bboss_is_profile_video_support_enabled() || bboss_is_group_video_support_enabled() ) ) {
						?>
						<span class="middot">&middot;</span>
						<span class="media-photo_count">
							<?php
							printf(
							// translators: Photos count.
								esc_html( _n( '%s video', '%s videos', $bboss_media_album_template->album->media['total_video'], 'buddyboss-community-social-network-groups-forums' ) ),
								esc_attr( bboss_core_number_format( $bboss_media_album_template->album->media['total_video'] ) )
							);
							?>
						</span> <!-- Get the count of photos on that album -->
						<?php
					}
					?>

					<div class="media-album_visibility">
						<div class="media-album_details__bottom">
							<?php
							if ( bboss_is_active( 'groups' ) ) {
								$group_id = bboss_get_album_group_id();
								if ( $group_id > 0 ) {
									?>
									<span class="middot">&middot;</span>
									<span class="bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Based on group privacy', 'buddyboss-community-social-network-groups-forums' ); ?>">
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
				</div>
			</div><!--.media-folder_items-->
		</div>
	</div>
</li>
