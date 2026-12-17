<?php
/**
 * The template for BP Nouveau Search & filters bar
 *
 * This template can be overridden by copying it to yourtheme/buddypress/common/search-and-filters-bar.php.
 *
 * @since   BuddyPress 3.0.0
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>
<div class="bb-subnav-filters-container bb-subnav-filters-search">
	<?php
	if ( ( bboss_is_activity_directory() || bboss_is_user_activity() ) && bboss_is_activity_search_enabled() ) {
		?>
		<button class="subnav-filters-opener" aria-expanded="false" aria-controls="subnav-filters">
			<i class="bb-icon-f bb-icon-search"></i>
			<span class="screen-reader-text"><?php esc_html_e( 'Open search filters', 'buddyboss-community-social-network-groups-forums' ); ?></span>
		</button>
		<?php
	}
	?>
	<div class="subnav-filters filters no-ajax subnav-filters-modal" id="subnav-filters">
		<?php
		$bp_current_component = bboss_current_component();
		if (
			'friends' !== $bp_current_component &&
			(
				'members' !== $bp_current_component ||
				bboss_disable_advanced_profile_search()
			)
		) {
			?>
			<div class="subnav-search clearfix">
				<?php bboss_nouveau_search_form(); ?>
			</div>
			<?php
		}

		if (
			(
				'members' === $bp_current_component ||
				'groups' === $bp_current_component ||
				'friends' === $bp_current_component
			) &&
			! bboss_is_current_action( 'requests' )
		) {
			bboss_get_template_part( 'common/filters/grid-filters' );
		}

		if (
			(
				'members' === $bp_current_component ||
				'groups' === $bp_current_component ) ||
				(
					bboss_is_user() &&
					(
						! bboss_is_current_action( 'requests' ) &&
						! bboss_is_current_action( 'mutual' )
					)
				)
		) {
			bboss_get_template_part( 'common/filters/directory-filters' );
		}

		if (
			'members' === $bp_current_component ||
			(
				'friends' === $bp_current_component &&
				'my-friends' === bboss_current_action()
			)
		) {
			bboss_get_template_part( 'common/filters/member-filters' );
		}

		if ( 'groups' === $bp_current_component ) {
			bboss_get_template_part( 'common/filters/group-filters' );
		}
		?>
	</div><!-- search & filters -->
</div>
<?php
if ( bboss_is_activity_directory() || bboss_is_user_activity() ) {

	// Timeline filters.
	if ( bboss_is_user_activity() ) {
		$activity_filters            = bboss_get_enabled_activity_timeline_filter_options();
		$filters_labels              = bboss_get_activity_timeline_filter_options_labels();
		$filters_labels_show_context = bboss_get_activity_timeline_filter_options_labels( 'show_context' );
	} else {
		$activity_filters            = bboss_get_enabled_activity_filter_options();
		$filters_labels              = bboss_get_activity_filter_options_labels();
		$filters_labels_show_context = bboss_get_activity_filter_options_labels( 'show_context' );
	}

	// Allow valid options only.
	$activity_filters = bboss_filter_activity_filter_scope_keys( $activity_filters );

	arsort( $activity_filters );
	$default_selected = key( $activity_filters );

	$activity_filters_list_html = '';
	$activity_filters_count     = 0;
	ob_start();

	// List items for the filters.
	if ( ! empty( $activity_filters ) ) {
		foreach ( $activity_filters as $key => $is_enabled ) {

			// Skip filters not enabled or without labels.
			if (
				empty( $is_enabled ) ||
				empty( $filters_labels[ $key ] ) ||
				( bboss_is_activity_directory() && 'all' !== $key && ! is_user_logged_in() )
			) {
				continue;
			}

			// Get the show context label, fallback to regular label if not defined.
			$show_context_label = isset( $filters_labels_show_context[ $key ] ) ? $filters_labels_show_context[ $key ] : $filters_labels[ $key ];
			?>
				<li class="<?php echo ( $key === $default_selected ) ? 'selected' : ''; ?>" role="option" data-bp-scope="<?php echo esc_attr( $key ); ?>" data-bp-object="activity" data-filter-label="<?php echo esc_attr( $show_context_label ); ?>"><a href="#"><?php echo esc_html( $filters_labels[ $key ] ); ?></a></li>
			<?php
			$activity_filters_count++;
		}

		unset( $activity_filters );
	}
	$activity_filters_list_html = ob_get_clean();
	$labels_only_class          = '';
	if ( 1 === $activity_filters_count ) {
		$labels_only_class = 'bb-subnav-filters-labels-only';
	}

	// Get the default show context label.
	$default_show_context_label = isset( $filters_labels_show_context[ $default_selected ] ) ? $filters_labels_show_context[ $default_selected ] : ( isset( $filters_labels[ $default_selected ] ) ? $filters_labels[ $default_selected ] : '' );
	?>
	<i class="bb-icon-f bb-icon-loader animate-spin"></i>
	<div class="bb-subnav-filters-container-main">
		<span class="bb-subnav-filters-label"><?php echo esc_html_e( 'Show', 'buddyboss-community-social-network-groups-forums' ); ?></span>
		<div class="bb-subnav-filters-container bb-subnav-filters-filtering <?php echo esc_attr( $labels_only_class ); ?>">

			<button class="subnav-filters-opener" aria-expanded="false" aria-controls="bb-subnav-filter-show">
				<span class="selected"><?php echo esc_html( $default_show_context_label ); ?></span>
				<i class="bb-icon-l bb-icon-angle-down"></i>
			</button>
			<div id="bb-subnav-filter-show" class="subnav-filters-modal">
				<ul role="listbox">
					<?php
						echo $activity_filters_list_html; // phpcs:ignore -- Markup captured with output buffering above and escaped where it is built.
					?>
				</ul>
			</div>
		</div>
	</div>

	<?php
	unset( $activity_filters_list_html, $activity_filters_count, $labels_only_class, $filters_labels_show_context, $default_show_context_label );
	$avail_sorting_options = bboss_get_enabled_activity_sorting_options();
	arsort( $avail_sorting_options );
	$default_selected = key( $avail_sorting_options );
	if ( ! empty( $avail_sorting_options ) && in_array( 1, $avail_sorting_options, true ) && array_count_values( $avail_sorting_options )[1] > 1 ) {
		$hide_class = '';
	} else {
		$hide_class = 'bp-hide';
		if ( empty( $avail_sorting_options ) || ! in_array( 1, $avail_sorting_options, true ) ) {
			$avail_sorting_options = array( 'date_recorded' => 1 );
		}
	}

	$sorting_labels            = bboss_get_activity_sorting_options_labels();
	$sorting_labels_by_context = bboss_get_activity_sorting_options_labels( 'by_context' );

	// Get the default by context label.
	$default_by_context_label = isset( $sorting_labels_by_context[ $default_selected ] ) ? $sorting_labels_by_context[ $default_selected ] : ( isset( $sorting_labels[ $default_selected ] ) ? $sorting_labels[ $default_selected ] : '' );
	?>
	<div class='<?php echo esc_attr( $hide_class ); ?> bb-subnav-filters-container-main'>
		<span class="bb-subnav-filters-label"><?php echo esc_html_e( 'by', 'buddyboss-community-social-network-groups-forums' ); ?></span>
		<div class="bb-subnav-filters-container bb-subnav-filters-filtering">
			<button class="subnav-filters-opener" aria-expanded="false" aria-controls="bb-subnav-filter-by">
				<span class="selected"><?php echo esc_html( $default_by_context_label ); ?></span>
				<i class="bb-icon-l bb-icon-angle-down"></i>
			</button>

			<div class="subnav-filters-modal" id="bb-subnav-filter-by">
				<ul role="listbox">
					<?php
					if ( ! empty( $avail_sorting_options ) ) {
						foreach ( $avail_sorting_options as $key => $is_enabled ) {
							if ( empty( $is_enabled ) || empty( $sorting_labels[ $key ] ) ) {
								continue;
							}
							// Get the by context label, fallback to regular label if not defined.
							$by_context_label = isset( $sorting_labels_by_context[ $key ] ) ? $sorting_labels_by_context[ $key ] : $sorting_labels[ $key ];
							?>
							<li class="<?php echo ( $key === $default_selected ) ? 'selected' : ''; ?>" role="option" data-bp-order="activity" data-bp-orderby="<?php echo esc_attr( $key ); ?>" data-filter-label="<?php echo esc_attr( $by_context_label ); ?>"><a href="#"><?php echo esc_html( $sorting_labels[ $key ] ); ?></a></li>
							<?php
						}
					}
					?>
				</ul>
			</div>
		</div>
	</div>
	<?php
}
?>
