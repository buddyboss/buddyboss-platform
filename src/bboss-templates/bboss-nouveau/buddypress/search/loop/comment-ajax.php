<?php
/**
 * Template for displaying the search results of the comment ajax
 *
 * This template can be overridden by copying it to yourtheme/buddypress/search/loop/comment-ajax.php.
 *
 * @package BuddyBoss\Core
 * @since   BuddyBoss 1.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_current_comment; ?>
<div class="bp-search-ajax-item bp-search-ajax-item_posts_comments">
	<div class="item-avatar">
		<a href="<?php comment_author_link( $bboss_current_comment ); ?>">
			<?php echo get_avatar( $bboss_current_comment->user_id, 50 ); ?>
		</a>
	</div>

	<div class="item">
		<a href="<?php comment_link( $bboss_current_comment ); ?>">
			<div class="item-desc"><?php echo wp_kses_post( bboss_search_result_intro( $bboss_current_comment->comment_content, 100 ) ); ?></div>
		</a>
	</div>
</div>
