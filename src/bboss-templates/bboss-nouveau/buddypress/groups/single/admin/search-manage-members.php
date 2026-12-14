<?php
/**
 * BP Nouveau Group's search members template.
 *
 * This template can be overridden by copying it to yourtheme/buddypress/groups/single/admin/search-manage-members.php.
 *
 * @since   BuddyBoss 2.5.50
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

$group = bboss_groups_get_current_group();
if ( ! empty( $group->id ) ) {
	$groups_template = new BBoss_Groups_Template(
		array(
			'type' => 'single-group',
		)
	);

	$GLOBALS['bboss_groups_template']        = $groups_template;
	$GLOBALS['bboss_groups_template']->group = current( $groups_template->groups );
}

bboss_nouveau_group_hook( 'before', 'manage_members_list' );
?>

<?php if ( bboss_group_has_members( bboss_ajax_querystring( 'manage_group_members' ) . '&per_page=15&type=group_role&exclude_banned=0' ) ) : ?>

	<?php
	if ( bboss_group_member_needs_pagination() ) {
		bboss_nouveau_pagination( 'top' );
	}
	?>

	<ul id="members-list" class="item-list single-line">
		<?php
		while ( bboss_group_members() ) :
			bboss_group_the_member();
			?>

			<li class="<?php bboss_group_member_css_class(); ?> members-entry clearfix">
				<?php bboss_group_member_avatar_mini(); ?>

				<p class="list-title member-name">
					<?php bboss_group_member_link(); ?>
					<span class="banned warn">
						<?php
						if ( bboss_get_group_member_is_banned() ) :
							/* translators: indicates a user is banned from a group, e.g. "Mike (banned)". */
							esc_html_e( '(banned)', 'buddyboss-community-social-network-groups-forums' );
						endif;
						?>
					</span>
				</p>

				<?php
				bboss_nouveau_groups_manage_members_buttons(
					array(
						'container'         => 'div',
						'container_classes' => array( 'members-manage-buttons', 'text-links-list' ),
						'parent_element'    => '  ',
					)
				);
				?>

			</li>

		<?php endwhile; ?>
	</ul>

	<?php
	if ( bboss_group_member_needs_pagination() ) :
		bboss_nouveau_pagination( 'bottom' );
	endif;
	?>
	<?php
else :
	bboss_nouveau_user_feedback( 'group-members-search-none' );
endif;
?>
