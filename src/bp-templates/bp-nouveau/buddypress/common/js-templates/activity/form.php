<?php
/**
 * Activity Post form JS Templates
 *
 * This template can be overridden by copying it to yourtheme/buddypress/common/js-templates/activity/form.php.
 *
 * @since   1.0.0
 * @version 1.8.6
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Split each js template to its own file. Easier for child theme to
 * overwrite individual parts.
 *
 * @version Buddyboss 1.0.0
 */
$template_parts = apply_filters(
	'bp_messages_js_template_parts',
	array(
		// @bbwt-com-start addons-media
		'parts/bp-activity-attached-gif',
		// @bbwt-com-end addons-media
		'parts/bp-activity-link-preview',
		'parts/bp-activity-media',
		// @bbwt-com-start addons-media
		'parts/bp-activity-document',
		'parts/bp-activity-video',
		// @bbwt-com-end addons-media
		'parts/bp-activity-post-case-avatar',
		'parts/bp-activity-post-case-heading',
		'parts/bp-activity-post-case-privacy',
		'parts/bp-activity-post-form-buttons',
		'parts/bp-activity-post-form-feedback',
		'parts/bp-activity-post-form-options',
		'parts/bp-activity-header',
		'parts/bp-activity-target-item',
		// @bbwt-com-start addons-media
		'parts/bp-gif-media-search-dropdown',
		'parts/bp-gif-result-item',
		// @bbwt-com-end addons-media
		'parts/bp-whats-new-toolbar',
		'parts/bp-editor-toolbar',
		'parts/bp-activity-post-form-privacy',
		'parts/bp-activity-edit-postin',
		'parts/bb-activity-post-form-topic-selector',
		'parts/bp-activity-post-privacy-stage-footer',
		'parts/bb-activity-post-form-title',
	)
);

foreach ( $template_parts as $template_part ) {
	bp_get_template_part( 'common/js-templates/activity/' . $template_part );
}
