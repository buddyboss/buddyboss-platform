<?php
/**
 * BP Nouveau messages single list template
 *
 * This template can be overridden by copying it to yourtheme/buddypress/messages/parts/bboss-messages-single-list.php.
 *
 * @since   1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>

<script type="text/html" id="tmpl-bp-messages-single-list">

	<div class="bp-single-message-wrap">
		<# if ( ! data.is_group_notice ) { #>
			<# if ( ! data.is_user_suspended && ! data.is_user_blocked ) { #>
				<div class="bp-avatar-wrap">
					<# if ( data.is_deleted ) { #>
						<img class="avatar" src="{{{data.sender_avatar}}}" alt="" />
					<# } else if ( data.is_user_suspended || data.is_user_blocked  ) { #>
						<img class="avatar" src="{{{data.sender_avatar}}}" alt="" />
						<# if ( data.is_user_blocked ) { #>
							<i class="user-status-icon bb-icon-f bb-icon-cancel"></i>
						<# } else if ( data.is_user_blocked_by ) { #>
							<i class="user-status-icon bb-icon-f bb-icon-lock"></i>
						<# } #>
					<# } else { #>
						<a href="{{data.sender_link}}" class="bp-user-avatar"<# if ( ! data.is_user_blocked_by ) { #> data-bb-hp-profile="{{data.sender_id}}"<# } #> aria-label="{{{data.sender_name}}}">
							<img class="avatar" src="{{{data.sender_avatar}}}" alt="" />
							<# if ( data.is_user_blocked_by ) { #>
								<i class="user-status-icon bb-icon-f bb-icon-lock"></i>
							<# } #>
						</a>
					<# } #>
				</div>
			<# } #>

			<# if ( data.is_user_suspended || data.is_user_blocked ) { #>
				<div class="bp-avatar-wrap bp-suspended-avatar">
					<img class="avatar" src="{{{data.sender_avatar}}}" alt="Suspended Member Avatar">
					<# if ( data.is_user_blocked ) { #>
						<i class="user-status-icon bb-icon-f bb-icon-cancel"></i>
					<# } else if ( data.is_user_blocked_by ) { #>
						<i class="user-status-icon bb-icon-f bb-icon-lock"></i>
					<# } #>
				</div>
			<# } #>

			<div class="bp-single-message-content">
				<# if ( ! data.is_user_suspended && ! data.is_user_blocked ) { #>
				<div class="message-metadata">
					<# if ( data.beforeMeta ) { #>
						<div class="bp-messages-hook before-message-meta">{{{data.beforeMeta}}}</div>
					<# } #>

					<# if ( data.is_deleted || ! data.sender_link ) { #>
						<strong class="bp-user-deleted">{{{data.sender_name}}}</strong>
					<# } else { #>
						<a href="{{data.sender_link}}" class="bp-user-link"<# if ( ! data.is_user_blocked_by ) { #> data-bb-hp-profile="{{data.sender_id}}"<# } #>>
							<strong>{{{data.sender_name}}}</strong>
						</a>
					<# } #>

					<# if ( ! data.is_user_suspended && ! data.is_user_blocked ) { #>
						<time datetime="{{data.date.toISOString()}}" class="activity">{{data.display_date}}</time>

						<# if ( data.afterMeta ) { #>
							<div class="bp-messages-hook after-message-meta">{{{data.afterMeta}}}</div>
						<# } #>
					<# } #>
				</div>
				<# } #>

				<# if ( data.beforeContent ) { #>
					<div class="bp-messages-hook before-message-content">{{{data.beforeContent}}}</div>
				<# } #>

				<# if ( data.is_user_suspended || data.is_user_blocked ) { #>
					<div class="message-metadata bp-suspended-meta">
						<# if ( data.sender_link ) { #>
						<a href="{{data.sender_link}}" class="bp-user-link">
							<strong>{{{data.sender_name}}}</strong>
						<a>
					<# } else { #>
						<strong>{{{data.sender_name}}}</strong>
					<# } #>

					</div>
					<div class="bp-message-content-wrap bp-suspended-content">{{{data.content}}}</div>
				<# } else { #>
					<div class="bp-message-content-wrap">{{{data.content}}}</div>
				<# } #>

				<# if ( data.media ) { #>
				<div class="bb-activity-media-wrap bb-media-length-{{data.media.length}}">
					<# for ( i in data.media ) { #>
						<div class="bb-activity-media-elem">
							<#
							var image_style = '';
							if ( data.media[i].id ) {
								if (
								data.media.length == 1 &&
								data.media[i].width !== '' &&
								data.media[i].height !== ''
								) {
									var media_height = '';
									var media_width = '';
									if( data.media[i].width > 360 ) {
										media_height	= ( data.media[i].height / data.media[i].width ) * 360 + 'px';
										media_width		= '360px';

										if( parseInt( media_height.replace( 'px', '' ) ) > 360 ) {
											media_width	= ( parseInt( media_width.replace( 'px', '' ) ) / ( parseInt( media_height.replace( 'px', '' ) ) ) * 360 ) + 'px';
											media_height	= '360px';
										}

									} else if( data.media[i].height > 360 ) {
										media_height	= '360px';
										media_width		= ( ( data.media[i].width / data.media[i].height ) * 360 ) + 'px';
									} else {
										media_height	= data.media[i].height + 'px';
										media_width		= data.media[i].width + 'px';
									}
									var image_style = 'width:' + media_width + '; height:' + media_height;
								}
							#>
							<a class="bb-open-media-theatre bb-photo-cover-wrap bb-item-cover-wrap"
								data-id="{{data.media[i].id}}"
								data-attachment-id="{{data.media[i].attachment_id}}"
								data-attachment-full="{{data.media[i].full}}"
								data-privacy="{{data.media[i].privacy}}"
								href="#"
							>
								<img
									<# if ( image_style != '' ) { #>style="{{image_style}}"<# } #>
									src="{{data.media[i].thumbnail}}"
									alt="{{data.media[i].title}}"
								/>
							</a>
							<# } #>
						</div>
					<# } #>
				</div>
				<# } #>




				<# if ( data.afterContent ) { #>
					<div class="bp-messages-hook after-message-content">{{{data.afterContent}}}</div>
				<# } #>

				<# if ( data.group_text && data.message_from && 'group' === data.message_from ) { #>
					<div class="bb-group-message-info">{{{data.group_text}}}</div>
				<# } #>
			</div>
		<# } else { #>
			<div class="bb-messages-group-notices">
				{{{data.content}}}
			</div>
		<# } #>
	</div>
</script>
