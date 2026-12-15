<?php
/**
 * BP Nouveau messages editor toolbar
 *
 * This template can be overridden by copying it to yourtheme/buddypress/messages/parts/bboss-messages-editor-toolbar.php.
 *
 * @since   1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>

<script type="text/html" id="tmpl-whats-new-messages-toolbar">

<?php if ( ! bboss_is_active( 'media' ) ) : ?>
<div class="media-off">
<?php endif; ?>

	<?php if ( bboss_is_active( 'media' ) ) : ?>

		<div class="post-elements-buttons-item post-media post-media-photo-support">
			<a href="#" id="messages-media-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Attach photo', 'buddyboss' ); ?>" aria-label="<?php esc_attr_e( 'Attach photo', 'buddyboss' ); ?>">
				<i class="bb-icon-l bb-icon-camera"></i>
			</a>
		</div>

		<?php
		// @bbwt-com-start addons-media
		$video_extensions = ( bboss_is_active( 'video' ) && function_exists( 'bp_video_get_allowed_extension' ) ) ? bp_video_get_allowed_extension() : array();
		// @bbwt-com-end addons-media
		?>
<?php // @bbwt-com-start addons-media ?>
<?php
		if ( ! empty( $video_extensions ) ) :
			?>
            <div class="post-elements-buttons-item post-video post-media-video-support">
                <a href="#" id="messages-video-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Attach video', 'buddyboss' ); ?>" aria-label="<?php esc_attr_e( 'Attach video', 'buddyboss' ); ?>">
                    <i class="bb-icon-l bb-icon-video"></i>
                </a>
            </div>
		<?php endif; ?>
<?php // @bbwt-com-end addons-media ?>

		<?php
		?>
<?php // @bbwt-com-start addons-media ?>
<?php
		$extensions = ( bboss_is_active( 'document' ) && function_exists( 'bp_document_get_allowed_extension' ) ) ? bp_document_get_allowed_extension() : array();
		if ( ! empty( $extensions ) ) :
			?>
			<div class="post-elements-buttons-item post-media post-media-document-support">
				<a href="#" id="messages-document-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Attach document', 'buddyboss' ); ?>" aria-label="<?php esc_attr_e( 'Attach document', 'buddyboss' ); ?>">
					<i class="bb-icon-l bb-icon-attach"></i>
				</a>
			</div>
		<?php endif; ?>
<?php // @bbwt-com-end addons-media ?>

<?php // @bbwt-com-start addons-media ?>
		<div class="post-elements-buttons-item post-gif post-media-gif-support">
			<div class="gif-media-search">
				<a href="#" id="messages-gif-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Choose a GIF', 'buddyboss' ); ?>" aria-label="<?php esc_attr_e( 'Choose a GIF', 'buddyboss' ); ?>">
					<i class="bb-icon-l bb-icon-gif"></i>
				</a>
				<div class="gif-media-search-dropdown"></div>
			</div>
		</div>
<?php // @bbwt-com-end addons-media ?>

	<?php endif; ?>

<?php if ( ! bboss_is_active( 'media' ) ) : ?>
</div>
<?php endif; ?>

</script>
