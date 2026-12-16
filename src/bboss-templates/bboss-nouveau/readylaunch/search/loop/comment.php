<?php
/**
 * ReadyLaunch - Search Loop Comment template.
 *
 * The template for search results for comments.
 *
 * @package BuddyBoss\Template
 * @subpackage BBoss_Nouveau\ReadyLaunch
 * @since BuddyBoss 2.9.00
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

global $bboss_current_comment;
?>
<li class="bp-search-item bp-search-item_posts_comments">
	<div class="list-wrap">
		<div class="item-avatar">
			<a href="<?php comment_author_link( $bboss_current_comment ); ?>" data-bb-hp-profile="<?php echo esc_attr( $bboss_current_comment->user_id ); ?>">
				<?php echo get_avatar( $bboss_current_comment->user_id, 50 ); ?>
			</a>
		</div>

		<div class="item">
			<a href="<?php comment_link( $bboss_current_comment ); ?>">
				<div class="item-desc"><?php echo wp_kses_post( bboss_search_result_intro( $bboss_current_comment->comment_content, 150 ) ); ?></div>
			</a>
		</div>
	</div>
</li>
