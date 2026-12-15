<?php
/**
 * BP Nouveau Messages main template.
 *
 * This template is used to inject the BuddyPress Backbone views
 * dealing with user's private messages.
 *
 * @since   BuddyPress 3.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>

<input type="hidden" id="thread-id" value="" />
<div class="bp-messages-container bp-view-message">
	<div class="bp-messages-nav-panel loading">
		<div class="message-header-loading bp-hide">
			<div class="message-header-loading_top">
				<div class="message-header-loading_title bb-bg-animation bb-loading-bg"></div>
				<div class="message-header-loading_option bb-bg-animation bb-loading-bg"></div>
			</div>
			<div class="message-header-loading_description bb-bg-animation bb-loading-bg bb-loading-input"></div>
		</div>
		<div id="bb-messages-thread-list-nav"></div>
		<div class="subnav-filters filters user-subnav bp-messages-filters push-right" id="subsubnav"></div><!--This is required for filters-->
		<div class="bp-messages-search-feedback"></div>
		<div class="bp-messages-threads-list bp-messages-threads-list-user-<?php echo esc_attr( bboss_loggedin_user_id() ); ?>" id="bp-messages-threads-list"></div>
	</div>
	<div class="bp-messages-content"></div>

</div>

<?php

if ( bboss_is_active( 'media' ) && bboss_is_messages_media_support_enabled() ) {
	bboss_get_template_part( 'media/theatre' );
}
// @bbwt-com-start addons-media
if ( bboss_is_active( 'video' ) && bboss_is_messages_video_support_enabled() ) {
	bboss_get_template_part( 'video/theatre' );
}
if ( bboss_is_active( 'media' ) && bboss_is_messages_document_support_enabled() ) {
	bboss_get_template_part( 'document/theatre' );
}
// @bbwt-com-end addons-media
