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
			<a href="#" id="messages-media-button" class="toolbar-button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>" aria-label="<?php esc_attr_e( 'Attach photo', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<i class="bb-icon-l bb-icon-camera"></i>
			</a>
		</div>

		<?php
		?>

		<?php
		?>


	<?php endif; ?>

<?php if ( ! bboss_is_active( 'media' ) ) : ?>
</div>
<?php endif; ?>

</script>
