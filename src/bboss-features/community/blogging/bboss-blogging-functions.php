<?php
/**
 * Blogs feature runtime functions.
 *
 * @since   BuddyBoss 3.2.0
 * @package BuddyBoss\Blogging
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current request is a blog-related front-end context.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return bool
 */
function bboss_blog_is_blog_context() {
	return is_home() || is_singular( 'post' ) || is_author() || is_category() || is_tag() || is_date();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_is_blog_context' ) && ! function_exists( 'bb_blog_is_blog_context' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_is_blog_context()}.
	 *
	 * @deprecated Use bboss_blog_is_blog_context() instead.
	 */
	function bb_blog_is_blog_context() {
		return bboss_blog_is_blog_context();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the enabled social share platforms.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return string[] Enabled platform keys.
 */
function bboss_blog_get_enabled_social_links() {
	// Single-source the platform keys + defaults from the shared helper. On the
	// front end the helper (admin/callbacks.php) is not loaded, so fall back to
	// the canonical list.
	$defaults = function_exists( 'bboss_blog_social_link_platforms' )
		? bboss_blog_social_link_platforms()
		: array(
			'facebook' => 1,
			'linkedin' => 1,
			'x'        => 0,
			'whatsapp' => 0,
			'email'    => 0,
		);

	$enabled = array();
	foreach ( $defaults as $platform => $default ) {
		if ( (bool) bboss_get_option( 'bb_blog_social_link_' . $platform, $default ) ) {
			$enabled[] = $platform;
		}
	}

	/**
	 * Filter the enabled blog social share platforms.
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param string[] $enabled Enabled platform keys.
	 */
	return apply_filters( 'bb_blog_get_enabled_social_links', $enabled );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_get_enabled_social_links' ) && ! function_exists( 'bb_blog_get_enabled_social_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_get_enabled_social_links()}.
	 *
	 * @deprecated Use bboss_blog_get_enabled_social_links() instead.
	 */
	function bb_blog_get_enabled_social_links() {
		return bboss_blog_get_enabled_social_links();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether related posts are enabled.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return bool
 */
function bboss_blog_is_related_posts_enabled() {
	return (bool) bboss_get_option( 'bb_blog_related_posts', 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_is_related_posts_enabled' ) && ! function_exists( 'bb_blog_is_related_posts_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_is_related_posts_enabled()}.
	 *
	 * @deprecated Use bboss_blog_is_related_posts_enabled() instead.
	 */
	function bb_blog_is_related_posts_enabled() {
		return bboss_blog_is_related_posts_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether the author bio box is enabled.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return bool
 */
function bboss_blog_is_author_bio_enabled() {
	return (bool) bboss_get_option( 'bb_blog_author_bio', 1 );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_is_author_bio_enabled' ) && ! function_exists( 'bb_blog_is_author_bio_enabled' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_is_author_bio_enabled()}.
	 *
	 * @deprecated Use bboss_blog_is_author_bio_enabled() instead.
	 */
	function bb_blog_is_author_bio_enabled() {
		return bboss_blog_is_author_bio_enabled();
	}
}
// @bbwt-com-end compat-layer


/**
 * Build share links for a post, limited to enabled platforms.
 *
 * @since BuddyBoss 3.2.0
 *
 * @param int $post_id Post ID.
 *
 * @return array[] Array of { label, url, icon } keyed by platform.
 */
function bboss_blog_get_share_links( $post_id ) {
	$permalink = rawurlencode( get_permalink( $post_id ) );
	$title     = rawurlencode( get_the_title( $post_id ) );

	$all = array(
		'facebook' => array(
			'label' => __( 'Facebook', 'buddyboss' ),
			'url'   => esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $permalink ),
			'icon'  => 'bb-icons-rl-facebook-logo',
		),
		'linkedin' => array(
			'label' => __( 'Linkedin', 'buddyboss' ),
			'url'   => esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $permalink ),
			'icon'  => 'bb-icons-rl-linkedin-logo',
		),
		'x'        => array(
			'label' => __( 'X', 'buddyboss' ),
			'url'   => esc_url( 'https://twitter.com/intent/tweet?url=' . $permalink . '&text=' . $title ),
			'icon'  => 'bb-icons-rl-x-logo',
		),
		'whatsapp' => array(
			'label' => __( 'Whatsapp', 'buddyboss' ),
			'url'   => esc_url( 'https://api.whatsapp.com/send?text=' . $title . '%20' . $permalink ),
			'icon'  => 'bb-icons-rl-whatsapp-logo',
		),
		'email'    => array(
			'label' => __( 'Email', 'buddyboss' ),
			'url'   => esc_url( 'mailto:?subject=' . $title . '&body=' . $permalink ),
			'icon'  => 'bb-icons-rl-envelope-simple',
		),
	);

	$links = array_intersect_key( $all, array_flip( bboss_blog_get_enabled_social_links() ) );

	/**
	 * Filter the blog share links for a post.
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param array $links   Share links keyed by platform.
	 * @param int   $post_id Post ID.
	 */
	return apply_filters( 'bb_blog_get_share_links', $links, $post_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_get_share_links' ) && ! function_exists( 'bb_blog_get_share_links' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_get_share_links()}.
	 *
	 * @deprecated Use bboss_blog_get_share_links() instead.
	 */
	function bb_blog_get_share_links( $post_id ) {
		return bboss_blog_get_share_links( $post_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get related posts (same categories, excluding the current post).
 *
 * @since BuddyBoss 3.2.0
 *
 * @param int $post_id Post ID.
 * @param int $limit   Number of posts.
 *
 * @return WP_Query
 */
function bboss_blog_get_related_posts( $post_id, $limit = 3 ) {
	$category_ids = wp_get_post_categories( $post_id, array( 'fields' => 'ids' ) );

	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) $limit,
		'post__not_in'        => array( (int) $post_id ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	if ( ! empty( $category_ids ) && ! is_wp_error( $category_ids ) ) {
		$args['category__in'] = array_map( 'intval', $category_ids );
	} else {
		// No categories — related posts are category-based, so return an empty set.
		$args['post__in'] = array( 0 );
	}

	/**
	 * Filter the related posts query args.
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param array $args    WP_Query args.
	 * @param int   $post_id Post ID.
	 */
	return new WP_Query( apply_filters( 'bb_blog_related_posts_query_args', $args, $post_id ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_get_related_posts' ) && ! function_exists( 'bb_blog_get_related_posts' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_get_related_posts()}.
	 *
	 * @deprecated Use bboss_blog_get_related_posts() instead.
	 */
	function bb_blog_get_related_posts( $post_id, $limit = 3 ) {
		return bboss_blog_get_related_posts( $post_id, $limit );
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the post footer sections (share links, related posts, author bio).
 *
 * @since BuddyBoss 3.2.0
 *
 * @return string Rendered HTML (may be empty).
 */
function bboss_blog_render_post_footer_sections() {
	$post_id = get_the_ID();

	if ( empty( $post_id ) ) {
		return '';
	}

	// The blog page sections render only through the BuddyBoss Theme or
	// ReadyLaunch blog templates — never into a third-party theme.
	if ( ! function_exists( 'buddyboss_theme_get_option' ) && ! bboss_is_readylaunch_enabled() ) {
		return '';
	}

	ob_start();

	// Whether buddyboss-theme is active, so its own equivalent sections (when
	// enabled via Redux options) can suppress ours and avoid duplication.
	$bb_blog_theme_active = function_exists( 'buddyboss_theme_get_option' );

	// When ReadyLaunch renders the current blog surface the theme's template
	// (and its share/author/related sections) never outputs, so the theme's
	// Redux options must not suppress ours.
	if ( $bb_blog_theme_active && bboss_is_readylaunch_enabled() && bboss_blog_rl_is_enabled() && bboss_blog_is_blog_context() ) {
		$bb_blog_theme_active = false;
	}

	/**
	 * Filter whether to suppress the blog share row because buddyboss-theme
	 * renders its own share box (Redux option `blog_share_box`).
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param bool $suppress Whether to suppress the share row.
	 * @param int  $post_id  Post ID.
	 */
	$bb_blog_suppress_share = apply_filters( 'bb_blog_suppress_share_for_theme', $bb_blog_theme_active && buddyboss_theme_get_option( 'blog_share_box' ), $post_id );

	// Social share.
	$share_links = bboss_blog_get_share_links( $post_id );
	if ( ! $bb_blog_suppress_share && ! empty( $share_links ) ) {
		?>
		<div class="bb-blog-share">
			<span class="bb-blog-share__label"><?php esc_html_e( 'Share', 'buddyboss' ); ?></span>
			<?php foreach ( $share_links as $platform => $link ) : ?>
				<a class="bb-blog-share__link bb-blog-share__link--<?php echo esc_attr( $platform ); ?>" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php echo esc_attr( $link['label'] ); ?>">
					<i class="bb-icons-rl <?php echo esc_attr( $link['icon'] ); ?>"></i>
				</a>
			<?php endforeach; ?>
			<?php
			/**
			 * Fires inside the share row, after the share links, for extensions
			 * that add controls alongside sharing.
			 *
			 * @since BuddyBoss 3.2.0
			 *
			 * @param int $post_id Post ID.
			 */
			do_action( 'bb_blog_share_links_after', $post_id );
			?>
		</div>
		<?php
	} elseif ( ! $bb_blog_suppress_share && has_action( 'bb_blog_share_links_after' ) ) {
		// Share row is empty (all social toggles off), but an extension still
		// wants to render here -- output a standalone wrapper so it isn't lost.
		?>
		<div class="bb-blog-share bb-blog-share--standalone">
			<?php
			/** This action is documented above. */
			do_action( 'bb_blog_share_links_after', $post_id );
			?>
		</div>
		<?php
	}

	/**
	 * Filter whether to suppress the blog author bio box because
	 * buddyboss-theme renders its own author box (Redux option `blog_author_box`).
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param bool $suppress Whether to suppress the author bio box.
	 * @param int  $post_id  Post ID.
	 */
	$bb_blog_suppress_author_bio = apply_filters( 'bb_blog_suppress_author_bio_for_theme', $bb_blog_theme_active && buddyboss_theme_get_option( 'blog_author_box' ), $post_id );

	// Author bio.
	if ( ! $bb_blog_suppress_author_bio && bboss_blog_is_author_bio_enabled() ) {
		$author_id  = (int) get_post_field( 'post_author', $post_id );
		$author_bio = get_the_author_meta( 'description', $author_id );
		$author_url = function_exists( 'bboss_core_get_user_domain' ) ? bboss_core_get_user_domain( $author_id ) : get_author_posts_url( $author_id );
		?>
		<div class="bb-blog-author-bio">
			<div class="bb-blog-author-bio__left">
				<a class="bb-blog-author-bio__avatar" href="<?php echo esc_url( $author_url ); ?>" data-bb-hp-profile="<?php echo esc_attr( $author_id ); ?>">
					<?php
					if ( function_exists( 'bboss_core_fetch_avatar' ) ) {
						echo bboss_core_fetch_avatar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- avatar HTML built by BuddyPress.
							array(
								'item_id' => $author_id,
								'html'    => true,
							)
						);
					} else {
						echo get_avatar( $author_id, 96 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core avatar HTML.
					}
					?>
				</a>
				<h4 class="bb-blog-author-bio__name">
					<a href="<?php echo esc_url( $author_url ); ?>" data-bb-hp-profile="<?php echo esc_attr( $author_id ); ?>">
						<?php echo esc_html( function_exists( 'bboss_core_get_user_displayname' ) ? bboss_core_get_user_displayname( $author_id ) : get_the_author_meta( 'display_name', $author_id ) ); ?>
					</a>
				</h4>
			</div>
			<div class="bb-blog-author-bio__right">
				<div class="bb-blog-author-bio__content">
					<?php if ( ! empty( $author_bio ) ) : ?>
						<p class="bb-blog-author-bio__description">
						<?php
						/*
						 * WordPress stores the bio kses-filtered and renders it as HTML with
						 * line breaks intact, so esc_html() here printed tags literally and
						 * collapsed every newline. Re-apply the same allowed HTML WordPress uses
						 * for user descriptions, then nl2br() for the breaks -- nl2br rather than
						 * wpautop because this is already inside a <p>.
						 *
						 * wp_kses() and not wp_filter_kses(): the latter re-adds slashes on the way
						 * out (it is a write-path helper), which printed a literal backslash
						 * before every apostrophe and double quote in the bio. Called directly
						 * rather than through bb_xprofile_bio_kses() because this box reads
						 * WordPress user meta and must not depend on the xProfile component being
						 * active.
						 */
						echo nl2br( wp_kses( $author_bio, 'user_description' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered above.
						?>
					</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Filter whether to suppress the blog related posts section because
	 * buddyboss-theme renders its own related posts (Redux option `blog_related_switch`).
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param bool $suppress Whether to suppress the related posts section.
	 * @param int  $post_id  Post ID.
	 */
	$bb_blog_suppress_related = apply_filters( 'bb_blog_suppress_related_for_theme', $bb_blog_theme_active && buddyboss_theme_get_option( 'blog_related_switch' ), $post_id );

	// Related posts.
	if ( ! $bb_blog_suppress_related && bboss_blog_is_related_posts_enabled() ) {
		$related = bboss_blog_get_related_posts( $post_id );
		if ( $related->have_posts() ) {
			?>
			<div class="bb-blog-related">
				<h3 class="bb-blog-related__title"><?php esc_html_e( 'Related Posts', 'buddyboss' ); ?></h3>
				<div class="bb-blog-related__grid">
					<?php
					while ( $related->have_posts() ) {
						$related->the_post();
						?>
						<a class="bb-blog-related__item" href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<span class="bb-blog-related__image"><?php the_post_thumbnail( 'medium' ); ?></span>
							<?php endif; ?>
							<span class="bb-blog-related__item-title"><?php the_title(); ?></span>
							<span class="bb-blog-related__date"><?php echo esc_html( get_the_date() ); ?></span>
						</a>
						<?php
					}
					wp_reset_postdata();
					?>
				</div>
			</div>
			<?php
		}
	}

	$html = ob_get_clean();

	/**
	 * Filter the rendered blog post footer sections HTML.
	 *
	 * @since BuddyBoss 3.2.0
	 *
	 * @param string $html    Rendered HTML.
	 * @param int    $post_id Post ID.
	 */
	return apply_filters( 'bb_blog_render_post_footer_sections', $html, $post_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_render_post_footer_sections' ) && ! function_exists( 'bb_blog_render_post_footer_sections' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_render_post_footer_sections()}.
	 *
	 * @deprecated Use bboss_blog_render_post_footer_sections() instead.
	 */
	function bb_blog_render_post_footer_sections() {
		return bboss_blog_render_post_footer_sections();
	}
}
// @bbwt-com-end compat-layer


/**
 * Append footer sections to single post content in any theme.
 *
 * @since BuddyBoss 3.2.0
 *
 * @param string $content Post content.
 *
 * @return string
 */
function bboss_blog_append_post_footer_sections( $content ) {
	static $rendered = array();

	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post_id = get_the_ID();
	if ( isset( $rendered[ $post_id ] ) ) {
		return $content;
	}
	$rendered[ $post_id ] = true;

	return $content . bboss_blog_render_post_footer_sections();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_append_post_footer_sections' ) && ! function_exists( 'bb_blog_append_post_footer_sections' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_append_post_footer_sections()}.
	 *
	 * @deprecated Use bboss_blog_append_post_footer_sections() instead.
	 */
	function bb_blog_append_post_footer_sections( $content ) {
		return bboss_blog_append_post_footer_sections( $content );
	}
}
// @bbwt-com-end compat-layer


/**
 * Gather the shared data for the member profile Blogs toolbar.
 *
 * Both bboss_blog_rl_member_blog_toolbar() (ReadyLaunch) and
 * bboss_blog_member_blog_toolbar() (standard pack) render the same underlying
 * data — the sub-tab pills with optional counts, the resolved sort, and the
 * re-homed add-on Create button — differing only in the surrounding markup.
 * This collects that data once so both renderers stay in sync and the count
 * queries run identically regardless of template pack.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return array {
 *     Toolbar data.
 *
 *     @type string $create_button Rendered add-on Create button HTML, or '' when absent.
 *     @type bool   $show_tabs     Whether any sub-tab pills should render.
 *     @type array  $tabs          Ordered sub-tabs, each `array( 'label' => string,
 *                                  'link' => string, 'is_current' => bool )`.
 *     @type string $sort          Resolved sort key: `newest` or `oldest`.
 *     @type string $sort_base     Base URL the sort options link from.
 * }
 */
function bboss_blog_get_member_toolbar_data() {
	// Re-home the add-on's Create button inside the toolbar (the add-on hooks
	// the same actions at priority 10; this runs at 5, so removal wins).
	$bb_blog_render_create = false;
	if ( function_exists( 'bb_member_blog_render_add_new_button' ) ) {
		$bb_blog_render_create = remove_action( 'bb_blog_member_posts_before', 'bb_member_blog_render_add_new_button' );
		// @bbwt-com-start paid-extras
		remove_action( 'bb_blog_bookmarks_before', 'bb_member_blog_render_add_new_button' );
		// @bbwt-com-end paid-extras
	}

	$bb_blog_create_button = '';
	if ( $bb_blog_render_create ) {
		ob_start();
		bb_member_blog_render_add_new_button();
		$bb_blog_create_button = trim( ob_get_clean() );
	}

	$bb_blog_nav_items = array();
	if ( isset( bboss()->members->nav ) ) {
		$bb_blog_nav_items = bboss()->members->nav->get_secondary(
			array(
				'parent_slug'     => 'blog',
				'user_has_access' => true,
			)
		);
	}
	$bb_blog_nav_items = ! empty( $bb_blog_nav_items ) ? array_values( (array) $bb_blog_nav_items ) : array();

	$bb_blog_sort = isset( $_GET['bb-sort'] ) ? sanitize_key( wp_unslash( $_GET['bb-sort'] ) ) : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort.
	if ( ! in_array( $bb_blog_sort, array( 'newest', 'oldest' ), true ) ) {
		$bb_blog_sort = 'newest';
	}

	$bb_blog_displayed_id = bboss_displayed_user_id();
	$bb_blog_is_owner     = bboss_is_my_profile() || current_user_can( 'edit_others_posts' );
	$bb_blog_counts_on    = function_exists( 'bboss_enable_content_counts' ) && bboss_enable_content_counts();
	$bb_blog_tab_base     = trailingslashit( bboss_displayed_user_domain() . 'blog' );
	$bb_blog_sort_base    = $bb_blog_tab_base;
	// @bbwt-com-start paid-extras
	if ( function_exists( 'bboss_is_current_action' ) && bboss_is_current_action( 'bookmarks' ) ) {
		$bb_blog_sort_base = $bb_blog_tab_base . 'bookmarks/';
	}
	// @bbwt-com-end paid-extras

	$bb_blog_tabs = array();
	foreach ( $bb_blog_nav_items as $bb_blog_nav_item ) {
		$bb_blog_count = null;

		if ( $bb_blog_counts_on && 'blog' === $bb_blog_nav_item->slug ) {
			if ( function_exists( 'bb_member_blog_get_profile_posts_count' ) ) {
				$bb_blog_count = bb_member_blog_get_profile_posts_count( $bb_blog_displayed_id );
			} else {
				$bb_blog_count_query = new WP_Query(
					array(
						'post_type'      => 'post',
						'author'         => $bb_blog_displayed_id,
						'post_status'    => $bb_blog_is_owner ? array( 'publish', 'draft', 'pending', 'future' ) : array( 'publish' ),
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				$bb_blog_count       = (int) $bb_blog_count_query->found_posts;
			}
		}
		// @bbwt-com-start paid-extras
		if ( $bb_blog_counts_on && 'bookmarks' === $bb_blog_nav_item->slug && function_exists( 'bb_blog_pro_get_user_bookmarks' ) ) {
			$bb_blog_count = count( (array) bb_blog_pro_get_user_bookmarks( $bb_blog_displayed_id ) );
		}
		// @bbwt-com-end paid-extras

		$bb_blog_label = wp_strip_all_tags( $bb_blog_nav_item->name );
		if ( null !== $bb_blog_count ) {
			/* translators: 1: sub-tab label, 2: item count. */
			$bb_blog_label = sprintf( __( '%1$s (%2$s)', 'buddyboss' ), $bb_blog_label, number_format_i18n( $bb_blog_count ) );
		}

		$bb_blog_tabs[] = array(
			'label'      => $bb_blog_label,
			'link'       => $bb_blog_nav_item->link,
			'is_current' => bboss_current_action() === $bb_blog_nav_item->slug,
		);
	}

	return array(
		'create_button' => $bb_blog_create_button,
		// A single tab still renders, so visitors always see the "My Blogs" pill.
		'show_tabs'     => count( $bb_blog_nav_items ) > 0,
		'tabs'          => $bb_blog_tabs,
		'sort'          => $bb_blog_sort,
		'sort_base'     => $bb_blog_sort_base,
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_get_member_toolbar_data' ) && ! function_exists( 'bb_blog_get_member_toolbar_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_get_member_toolbar_data()}.
	 *
	 * @deprecated Use bboss_blog_get_member_toolbar_data() instead.
	 */
	function bb_blog_get_member_toolbar_data() {
		return bboss_blog_get_member_toolbar_data();
	}
}
// @bbwt-com-end compat-layer


/**
 * Render the ReadyLaunch toolbar on the member profile Blogs screens.
 *
 * One row per the design: sub-tab pills (counts gated by the Content Counts
 * setting) on the left; the Newest/Oldest sort dropdown and the Create button,
 * when one is registered, on the right. Hooked to every member profile Blogs
 * screen; the default profile sub-nav is hidden on these screens via
 * `blog.scss`.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return void
 */
function bboss_blog_rl_member_blog_toolbar() {
	if ( ! function_exists( 'bboss_is_readylaunch_enabled' ) || ! bboss_is_readylaunch_enabled() ) {
		return;
	}

	if ( ! function_exists( 'bboss' ) || ! function_exists( 'bboss_is_user' ) || ! bboss_is_user() ) {
		return;
	}

	$bb_blog_toolbar = bboss_blog_get_member_toolbar_data();
	?>
	<div class="bb-rl-member-blog__toolbar">
		<?php if ( $bb_blog_toolbar['show_tabs'] ) : ?>
			<div class="bb-rl-member-blog__tabs">
				<?php
				foreach ( $bb_blog_toolbar['tabs'] as $bb_blog_tab ) {
					printf(
						'<a class="bb-rl-member-blog__tab%s" href="%s"%s>%s</a>',
						$bb_blog_tab['is_current'] ? ' bb-rl-member-blog__tab--active' : '',
						esc_url( $bb_blog_tab['link'] ),
						$bb_blog_tab['is_current'] ? ' aria-current="page"' : '',
						esc_html( $bb_blog_tab['label'] )
					);
				}
				?>
			</div>
		<?php endif; ?>
		<div class="bb-rl-member-blog__toolbar-actions">
			<label class="bb-rl-blog-filter bb-rl-blog-filter--sort">
				<i class="bb-icons-rl bb-icons-rl-funnel-simple" aria-hidden="true"></i>
				<select class="bb-rl-blog-filter__select" data-bb-rl-blog-filter="sort" aria-label="<?php esc_attr_e( 'Sort posts', 'buddyboss' ); ?>">
					<option value="<?php echo esc_url( $bb_blog_toolbar['sort_base'] ); ?>" <?php selected( 'newest' === $bb_blog_toolbar['sort'] ); ?>><?php esc_html_e( 'Newest', 'buddyboss' ); ?></option>
					<option value="<?php echo esc_url( add_query_arg( 'bb-sort', 'oldest', $bb_blog_toolbar['sort_base'] ) ); ?>" <?php selected( 'oldest' === $bb_blog_toolbar['sort'] ); ?>><?php esc_html_e( 'Oldest', 'buddyboss' ); ?></option>
				</select>
			</label>
			<?php if ( '' !== $bb_blog_toolbar['create_button'] ) : ?>
				<span class="bb-rl-blog-header-divider" aria-hidden="true"></span>
				<?php echo $bb_blog_toolbar['create_button']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the add-on renderer. ?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_rl_member_blog_toolbar' ) && ! function_exists( 'bb_blog_rl_member_blog_toolbar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_rl_member_blog_toolbar()}.
	 *
	 * @deprecated Use bboss_blog_rl_member_blog_toolbar() instead.
	 */
	function bb_blog_rl_member_blog_toolbar() {
		return bboss_blog_rl_member_blog_toolbar();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_blog_member_posts_before', 'bb_blog_rl_member_blog_toolbar', 5 );
// @bbwt-com-start paid-extras
add_action( 'bb_blog_bookmarks_before', 'bb_blog_rl_member_blog_toolbar', 5 );
// @bbwt-com-end paid-extras

/**
 * Render the member profile Blogs toolbar for the standard (non-ReadyLaunch)
 * template pack.
 *
 * Standard-mode sibling of bboss_blog_rl_member_blog_toolbar(): outputs the
 * sub-tab pills (with counts), the Newest/Oldest sort dropdown and the Create
 * Post button, when one is registered, on a single row. Hooked to every member
 * profile Blogs screen; bails in ReadyLaunch mode so the RL toolbar renders
 * instead.
 *
 * @since BuddyBoss 3.2.0
 *
 * @return void
 */
function bboss_blog_member_blog_toolbar() {
	// ReadyLaunch renders its own toolbar (bb_blog_rl_member_blog_toolbar).
	if ( function_exists( 'bboss_is_readylaunch_enabled' ) && bboss_is_readylaunch_enabled() ) {
		return;
	}

	if ( ! function_exists( 'bboss' ) || ! function_exists( 'bboss_is_user' ) || ! bboss_is_user() ) {
		return;
	}

	$bb_blog_toolbar = bboss_blog_get_member_toolbar_data();

	$bb_blog_sort_options = array(
		'newest' => __( 'Newest', 'buddyboss' ),
		'oldest' => __( 'Oldest', 'buddyboss' ),
	);
	?>
	<div class="bb-member-blog__toolbar">
		<?php if ( $bb_blog_toolbar['show_tabs'] ) : ?>
			<div class="bb-member-blog__toolbar-tabs">
				<?php
				foreach ( $bb_blog_toolbar['tabs'] as $bb_blog_tab ) {
					printf(
						'<a class="bb-member-blog__tab%s" href="%s"%s>%s</a>',
						$bb_blog_tab['is_current'] ? ' bb-member-blog__tab--active' : '',
						esc_url( $bb_blog_tab['link'] ),
						$bb_blog_tab['is_current'] ? ' aria-current="page"' : '',
						esc_html( $bb_blog_tab['label'] )
					);
				}
				?>
			</div>
		<?php endif; ?>
		<div class="bb-member-blog__toolbar-actions">
			<div class="bb-member-blog__sort bb_more_options">
				<a href="#" class="bb_more_options_action" aria-label="<?php esc_attr_e( 'Sort posts', 'buddyboss' ); ?>">
					<i class="bb-icon-l bb-icon-filter-alt" aria-hidden="true"></i>
					<span><?php echo esc_html( $bb_blog_sort_options[ $bb_blog_toolbar['sort'] ] ); ?></span>
					<i class="bb-icon-l bb-icon-angle-down" aria-hidden="true"></i>
				</a>
				<ul class="bb_more_options_list">
					<?php foreach ( $bb_blog_sort_options as $bb_blog_sort_key => $bb_blog_sort_label ) : ?>
						<li class="<?php echo $bb_blog_sort_key === $bb_blog_toolbar['sort'] ? 'selected' : ''; ?>">
							<a href="<?php echo esc_url( add_query_arg( 'bb-sort', $bb_blog_sort_key, $bb_blog_toolbar['sort_base'] ) ); ?>"><?php echo esc_html( $bb_blog_sort_label ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php if ( '' !== $bb_blog_toolbar['create_button'] ) : ?>
				<span class="bb-member-blog__toolbar-divider" aria-hidden="true"></span>
				<?php echo $bb_blog_toolbar['create_button']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the add-on renderer. ?>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_member_blog_toolbar' ) && ! function_exists( 'bb_blog_member_blog_toolbar' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_member_blog_toolbar()}.
	 *
	 * @deprecated Use bboss_blog_member_blog_toolbar() instead.
	 */
	function bb_blog_member_blog_toolbar() {
		return bboss_blog_member_blog_toolbar();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bb_blog_member_posts_before', 'bb_blog_member_blog_toolbar', 5 );
// @bbwt-com-start paid-extras
add_action( 'bb_blog_bookmarks_before', 'bb_blog_member_blog_toolbar', 5 );
// @bbwt-com-end paid-extras

/**
 * Force the "View Post" item into the standard-pack blog card menu.
 *
 * An extension may hide it at priority 10 on the assumption the card carries
 * its own standalone view button — true of the ReadyLaunch card
 * (.bb-rl-blog-card__view), but NOT of the standard .bb-member-blog__item
 * card, which links the post only from its title and thumbnail. Scoped via the
 * `bb_blog_card_context` query var, which is set only while the standard
 * member profile blog loops run (ReadyLaunch loops don't set it), so the RL
 * card keeps that suppression. Priority 20 lands after a filter at 10.
 *
 * @since BuddyBoss 3.2.0
 *
 * @param bool $show    Whether to show the View Post menu item.
 * @param int  $post_id Post ID.
 *
 * @return bool
 */
function bboss_blog_force_card_view_post_menu_item( $show, $post_id ) {
	$bb_blog_context = get_query_var( 'bb_blog_card_context' );

	$bb_blog_card_contexts = array( 'member-posts' );
	// @bbwt-com-start paid-extras
	$bb_blog_card_contexts[] = 'bookmarks';
	// @bbwt-com-end paid-extras

	if ( ! in_array( $bb_blog_context, $bb_blog_card_contexts, true ) ) {
		return $show;
	}

	return true;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_blog_force_card_view_post_menu_item' ) && ! function_exists( 'bb_blog_force_card_view_post_menu_item' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_blog_force_card_view_post_menu_item()}.
	 *
	 * @deprecated Use bboss_blog_force_card_view_post_menu_item() instead.
	 */
	function bb_blog_force_card_view_post_menu_item( $show, $post_id ) {
		return bboss_blog_force_card_view_post_menu_item( $show, $post_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bb_blog_card_show_view_post_menu_item', 'bb_blog_force_card_view_post_menu_item', 20, 2 );
