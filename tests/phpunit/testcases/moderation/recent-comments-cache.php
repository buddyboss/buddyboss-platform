<?php
/**
 * Recent Comments widget and Latest Comments block: the list cached for one
 * viewer must not be served to a viewer with different exclusions.
 *
 * The object cache of the test suite lives as long as the process, so queries
 * made one after another here share it the way requests share a persistent one.
 *
 * @group moderation
 * @group moderation_comment
 */
class BB_Tests_Moderation_Recent_Comments_Cache extends BP_UnitTestCase {

	/**
	 * Member who blocks.
	 *
	 * @var int
	 */
	protected $blocker;

	/**
	 * Member who is blocked.
	 *
	 * @var int
	 */
	protected $blocked;

	/**
	 * Member without any block.
	 *
	 * @var int
	 */
	protected $neutral;

	/**
	 * Post that holds the comments.
	 *
	 * @var int
	 */
	protected $post_id;

	/**
	 * Comment IDs, keyed by author role.
	 *
	 * @var int[]
	 */
	protected $comments = array();

	/**
	 * Site created by a test, removed again in tearDown().
	 *
	 * @var int
	 */
	protected $site_id = 0;

	/**
	 * Create three members with one comment each; the first one blocks the second one.
	 */
	public function setUp(): void {
		parent::setUp();

		update_option( 'bpm_blocking_member_blocking', 1 );
		$this->load_moderation( true );

		$this->blocker = self::factory()->user->create();
		$this->blocked = self::factory()->user->create();
		$this->neutral = self::factory()->user->create();
		$this->post_id = self::factory()->post->create();

		foreach ( array( 'blocker', 'blocked', 'neutral' ) as $minute => $role ) {
			$this->comments[ $role ] = (int) self::factory()->comment->create(
				array(
					'comment_post_ID'  => $this->post_id,
					'user_id'          => $this->$role,
					'comment_approved' => 1,
					'comment_date'     => '2026-01-01 10:0' . $minute . ':00',
					'comment_date_gmt' => '2026-01-01 10:0' . $minute . ':00',
				)
			);
		}

		$this->block( $this->blocker, $this->blocked );
	}

	/**
	 * Remove the site a test created.
	 */
	public function tearDown(): void {
		if ( ! empty( $this->site_id ) ) {
			while ( ms_is_switched() ) {
				restore_current_blog();
			}
			wp_delete_site( $this->site_id );
			$this->site_id = 0;
		}

		parent::tearDown();
	}

	/**
	 * Register the comment moderation filters the way a new request does.
	 *
	 * @param bool $reporting Whether comment reporting is enabled in that request.
	 * @param bool $bypass    Whether the request skips moderation (wp-admin or modbypass).
	 */
	protected function load_moderation( $reporting, $bypass = false ) {
		remove_all_filters( 'widget_comments_args' );
		remove_all_filters( 'comments_clauses' );

		update_option( 'bpm_reporting_content_reporting', array( 'comment' => $reporting ? 1 : 0 ) );

		if ( ! $bypass ) {
			new BP_Suspend_Comment();
			new BP_Moderation_Comment();
		}
	}

	/**
	 * Block a member.
	 *
	 * @param int $by     Member who blocks.
	 * @param int $member Member who gets blocked.
	 */
	protected function block( $by, $member ) {
		self::set_current_user( $by );
		$moderation = bp_moderation_add(
			array(
				'content_id'   => $member,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->assertNotEmpty( $moderation->id );
	}

	/**
	 * Unblock a member the way a new request does.
	 *
	 * @param int $by     Member who unblocks.
	 * @param int $member Member who gets unblocked.
	 */
	protected function unblock( $by, $member ) {
		self::set_current_user( $by );

		$before = $this->count_reports_by( $by );

		// A new request reads the block records from the database, not from the memory of the request that saved them.
		BP_Moderation::$no_cache = true;
		bp_moderation_delete(
			array(
				'content_id'   => $member,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		BP_Moderation::$no_cache = false;

		// bp_moderation_delete() returns an object whether or not a record was removed, so the table is read.
		$this->assertSame( $before - 1, $this->count_reports_by( $by ) );
	}

	/**
	 * Number of block and report records a member saved.
	 *
	 * @param int $user_id Member who blocked or reported.
	 *
	 * @return int
	 */
	protected function count_reports_by( $user_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . buddypress()->moderation->table_name_reports . ' WHERE user_id = %d', $user_id ) );
	}

	/**
	 * Start a request for a viewer: per-request block lists are read again.
	 *
	 * @param int $user_id Viewer.
	 */
	protected function visit_as( $user_id ) {
		self::set_current_user( $user_id );
		bp_moderation_get_hidden_user_ids( true );
		bb_moderation_get_blocked_by_user_ids( $user_id, true );
	}

	/**
	 * Comment IDs of the list a viewer gets.
	 *
	 * @param int   $user_id Viewer.
	 * @param array $args    Optional. Extra query arguments.
	 *
	 * @return int[]
	 */
	protected function recent_comments( $user_id, $args = array() ) {
		$this->visit_as( $user_id );

		$comments = get_comments(
			// The arguments the classic widget and the Latest Comments block pass.
			apply_filters(
				'widget_comments_args',
				array_merge(
					array(
						'number'      => 5,
						'status'      => 'approve',
						'post_status' => 'publish',
					),
					$args
				),
				array()
			)
		);

		return array_map( 'intval', wp_list_pluck( $comments, 'comment_ID' ) );
	}

	/**
	 * Comment IDs for author roles, newest first.
	 *
	 * @param string ...$roles Author roles.
	 *
	 * @return int[]
	 */
	protected function ids( ...$roles ) {
		$ids = array();
		foreach ( $roles as $role ) {
			$ids[] = $this->comments[ $role ];
		}

		return $ids;
	}

	/**
	 * A blocked member does not get the list cached for a member without blocks.
	 */
	public function test_blocked_member_does_not_get_list_of_neutral_member() {
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );
	}

	/**
	 * A member without blocks does not get the list cached for a blocked member.
	 */
	public function test_neutral_member_does_not_get_list_of_blocked_member() {
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );
	}

	/**
	 * The member who blocks does not get the list cached for a guest.
	 */
	public function test_blocker_does_not_get_list_of_guest() {
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( 0 ) );
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker ) );
	}

	/**
	 * The markup of the Latest Comments block follows the viewer too.
	 */
	public function test_latest_comments_block_follows_the_viewer() {
		$block = '<!-- wp:latest-comments {"commentsToShow":5} /-->';

		$this->visit_as( $this->neutral );
		$this->assertStringContainsString( '#comment-' . $this->comments['blocker'], do_blocks( $block ) );

		$this->visit_as( $this->blocked );
		$html = do_blocks( $block );
		$this->assertStringNotContainsString( '#comment-' . $this->comments['blocker'], $html );
		$this->assertStringContainsString( '#comment-' . $this->comments['neutral'], $html );
	}

	/**
	 * Comment queries that run after the widget in the same request stay complete.
	 */
	public function test_queries_after_the_widget_are_not_filtered() {
		$this->recent_comments( $this->blocked );

		$this->assertCount( 3, get_comments( array( 'post_id' => $this->post_id ) ) );
		$this->assertSame(
			3,
			get_comments(
				array(
					'post_id' => $this->post_id,
					'count'   => true,
				)
			)
		);

		$this->visit_as( $this->neutral );
		$this->assertCount( 3, get_comments( array( 'post_id' => $this->post_id ) ) );
	}

	/**
	 * Queries after the widget keep the comments of suspended members.
	 */
	public function test_queries_after_the_widget_keep_comments_of_suspended_members() {
		BP_Suspend_Member::suspend_user( $this->neutral );

		$this->recent_comments( $this->blocked );

		$this->assertCount( 3, get_comments( array( 'post_id' => $this->post_id ) ) );
		$this->assertSame(
			3,
			get_comments(
				array(
					'post_id' => $this->post_id,
					'count'   => true,
				)
			)
		);
	}

	/**
	 * A list cached by a request that skips moderation is not served to members.
	 */
	public function test_list_of_bypass_request_is_not_served_to_members() {
		$this->load_moderation( true, true );
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );

		$this->load_moderation( true );
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );
	}

	/**
	 * Suspended members are left out even after a request that skips moderation cached the list.
	 */
	public function test_suspended_member_stays_excluded_after_bypass_request() {
		BP_Suspend_Member::suspend_user( $this->neutral );

		$this->load_moderation( true, true );
		$this->assertContains( $this->comments['neutral'], $this->recent_comments( $this->blocker ) );

		$this->load_moderation( true );
		$this->assertSame( $this->ids( 'blocked', 'blocker' ), $this->recent_comments( 0 ) );

		$this->load_moderation( false );
		$this->assertSame( $this->ids( 'blocked', 'blocker' ), $this->recent_comments( 0 ) );
	}

	/**
	 * Suspending a member clears a list cached before it, and lifting the suspension clears it again.
	 *
	 * The cache key does not hold the suspended members, so this relies on the moderation
	 * code clearing the cached comment queries whenever a suspension is saved or removed.
	 *
	 * @dataProvider data_reporting_and_blocking_settings
	 *
	 * @param bool $reporting Whether comment reporting is enabled.
	 * @param int  $blocking  Whether member blocking is enabled.
	 */
	public function test_suspension_refreshes_a_cached_list( $reporting, $blocking ) {
		update_option( 'bpm_blocking_member_blocking', $blocking );
		$this->load_moderation( $reporting );

		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( 0 ) );

		// What Users > Suspend in wp-admin calls.
		BP_Suspend_Member::suspend_user( $this->neutral );
		$this->assertSame( $this->ids( 'blocked', 'blocker' ), $this->recent_comments( 0 ) );

		BP_Suspend_Member::unsuspend_user( $this->neutral );
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( 0 ) );
	}

	/**
	 * On a network, a suspension made on one site refreshes the list cached on another site.
	 *
	 * Suspend records are network-wide, the cached comment queries of WordPress are per site.
	 */
	public function test_suspension_on_another_site_refreshes_the_list() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a network of sites.' );
		}

		// Platform still listens to the deprecated hook when a site is created.
		$this->setExpectedDeprecated( 'wpmu_new_blog' );
		$this->site_id = self::factory()->blog->create();

		switch_to_blog( $this->site_id );
		$post_id  = self::factory()->post->create();
		$comments = array();
		foreach ( array( 'blocker', 'neutral' ) as $minute => $role ) {
			$comments[ $role ] = (int) self::factory()->comment->create(
				array(
					'comment_post_ID'  => $post_id,
					'user_id'          => $this->$role,
					'comment_approved' => 1,
					'comment_date'     => '2026-01-01 11:0' . $minute . ':00',
					'comment_date_gmt' => '2026-01-01 11:0' . $minute . ':00',
				)
			);
		}
		// The list is cached here, with the first comment a new site comes with.
		$list = $this->recent_comments( 0 );
		$this->assertContains( $comments['neutral'], $list );
		$this->assertContains( $comments['blocker'], $list );
		$cached_as = $this->visit_and_get_args( 0 )['cache_domain'];
		restore_current_blog();

		// Suspended from the main site.
		BP_Suspend_Member::suspend_user( $this->neutral );

		switch_to_blog( $this->site_id );
		$this->assertSame( array_values( array_diff( $list, array( $comments['neutral'] ) ) ), $this->recent_comments( 0 ) );

		/*
		 * The object cache of the test suite is one array for all sites, so emptying it as a
		 * whole refreshes this list too. A persistent cache may clear the current site only.
		 * The key itself has to move with the suspension for the list of this site to follow.
		 */
		$suspended_as = $this->visit_and_get_args( 0 )['cache_domain'];
		$this->assertNotSame( $cached_as, $suspended_as );
		restore_current_blog();

		BP_Suspend_Member::unsuspend_user( $this->neutral );

		switch_to_blog( $this->site_id );
		$this->assertSame( $list, $this->recent_comments( 0 ) );
		$this->assertNotSame( $suspended_as, $this->visit_and_get_args( 0 )['cache_domain'] );
		restore_current_blog();
	}

	/**
	 * The cache key follows the network-wide moderation incrementor on a network only.
	 *
	 * On a single site the cached comment queries are cleared directly, and the key stays
	 * free of a value that would cost a cache read per list.
	 */
	public function test_cache_key_follows_moderation_changes_of_the_network() {
		$before = $this->visit_and_get_args( 0 )['cache_domain'];

		// What a moderation change does without emptying the whole object cache.
		bp_core_reset_incrementor( 'bp_moderation' );

		$after = $this->visit_and_get_args( 0 )['cache_domain'];

		if ( is_multisite() ) {
			$this->assertNotSame( $before, $after );
		} else {
			$this->assertSame( $before, $after );
		}
	}

	/**
	 * Comment reporting and member blocking, each on and off.
	 *
	 * @return array[]
	 */
	public function data_reporting_and_blocking_settings() {
		return array(
			'reporting on, blocking on'   => array( true, 1 ),
			'reporting on, blocking off'  => array( true, 0 ),
			'reporting off, blocking on'  => array( false, 1 ),
			'reporting off, blocking off' => array( false, 0 ),
		);
	}

	/**
	 * Switching comment reporting off does not keep serving the filtered list.
	 */
	public function test_switching_reporting_off_changes_the_list() {
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );

		$this->load_moderation( false );

		// The same viewer first: only the setting changed, so the setting alone has to lead to another list.
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->blocked ) );
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );
	}

	/**
	 * Switching member blocking off and on again does not keep serving the old list.
	 */
	public function test_switching_member_blocking_changes_the_list() {
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker ) );

		update_option( 'bpm_blocking_member_blocking', 0 );
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->blocker ) );

		update_option( 'bpm_blocking_member_blocking', 1 );
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker ) );
	}

	/**
	 * Unblocking changes the list without any cache being cleared.
	 */
	public function test_unblock_changes_the_list_without_a_cache_flush() {
		global $wpdb;

		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );

		$wpdb->query( 'DELETE FROM ' . buddypress()->moderation->table_name_reports ); // phpcs:ignore WordPress.DB

		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->blocked ) );
	}

	/**
	 * A member's block keeps hiding the comments after another member unblocks the same person.
	 *
	 * All blockers of a member share one row in the suspend details table, and any unblock
	 * deletes it, so the list cannot depend on that row.
	 */
	public function test_block_survives_the_unblock_of_another_member() {
		$other = self::factory()->user->create();
		$this->block( $other, $this->blocked );

		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker ) );
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $other ) );

		$this->unblock( $other, $this->blocked );

		// The member who still blocks, in the widget query and in the Latest Comments block.
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker ) );
		$this->visit_as( $this->blocker );
		$html = do_blocks( '<!-- wp:latest-comments {"commentsToShow":5} /-->' );
		$this->assertStringNotContainsString( '#comment-' . $this->comments['blocked'], $html );
		$this->assertStringContainsString( '#comment-' . $this->comments['neutral'], $html );
		// The link of a blocked member's comment is emptied for this viewer anyway, so the items are counted.
		$this->assertSame( 2, substr_count( $html, '<li class="wp-block-latest-comments__comment">' ) );

		// The member who unblocked gets the comment back, and the blocked member's own list is as before.
		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $other ) );
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );
	}

	/**
	 * A block saved while a page is being built does not change the list of other members.
	 */
	public function test_block_saved_during_a_request_does_not_leak() {
		$late = self::factory()->user->create();

		// This request reads its block lists before the block is saved.
		$this->visit_as( $late );
		$this->block( $this->blocker, $late );
		self::set_current_user( $late );

		get_comments(
			apply_filters(
				'widget_comments_args',
				array(
					'number'      => 5,
					'status'      => 'approve',
					'post_status' => 'publish',
				),
				array()
			)
		);

		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );
	}

	/**
	 * Members without blocks and guests share one cached list.
	 *
	 * True without the per-set cache key as well: this guards against a key per viewer,
	 * which would give every member an own copy of the same list.
	 */
	public function test_viewers_without_blocks_share_one_cached_list() {
		global $wpdb;

		$this->recent_comments( $this->neutral );

		$queries = array();
		$logger  = function ( $sql ) use ( &$queries, $wpdb ) {
			if ( false !== strpos( $sql, "FROM {$wpdb->comments}" ) ) {
				$queries[] = $sql;
			}
			return $sql;
		};

		add_filter( 'query', $logger );
		$this->recent_comments( 0 );
		$this->recent_comments( self::factory()->user->create() );
		remove_filter( 'query', $logger );

		$this->assertSame( array(), $queries );
	}

	/**
	 * Excluded comments are replaced by older ones, so the list keeps its length.
	 */
	public function test_list_keeps_its_length() {
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->neutral, array( 'number' => 2 ) ) );
		$this->assertSame( $this->ids( 'neutral', 'blocker' ), $this->recent_comments( $this->blocker, array( 'number' => 2 ) ) );
	}

	/**
	 * Query string arguments and an existing cache domain of another plugin are kept.
	 */
	public function test_string_arguments_and_cache_domain_are_kept() {
		$this->visit_as( $this->blocked );

		$args = wp_parse_args( apply_filters( 'widget_comments_args', 'number=3&status=approve&cache_domain=custom', array() ) );

		$this->assertSame( '3', $args['number'] );
		$this->assertSame( 'approve', $args['status'] );
		$this->assertStringStartsWith( 'custom', $args['cache_domain'] );
		$this->assertNotSame( 'custom', $args['cache_domain'] );
	}

	/**
	 * A cache domain set by a later filter keeps the per-set suffix.
	 */
	public function test_cache_domain_of_later_filter_keeps_the_viewers_apart() {
		$theme_filter = function ( $args ) {
			$args                 = wp_parse_args( $args );
			$args['cache_domain'] = 'theme';
			return $args;
		};
		add_filter( 'widget_comments_args', $theme_filter, 20 );

		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( $this->neutral ) );
		$this->assertSame( $this->ids( 'neutral', 'blocked' ), $this->recent_comments( $this->blocked ) );

		$args = apply_filters( 'widget_comments_args', array(), array() );
		$this->assertStringStartsWith( 'theme:', $args['cache_domain'] );
		$this->assertStringContainsString( ':bb_blocked_', $args['cache_domain'] );

		remove_filter( 'widget_comments_args', $theme_filter, 20 );
	}

	/**
	 * The list of a guest does not depend on a blocked-by lookup for user 0.
	 */
	public function test_guest_list_skips_the_blocked_by_lookup() {
		global $wpdb;

		$neutral_args = $this->visit_and_get_args( $this->neutral );

		// A block on user ID 0 cannot be saved through the API; written here only to tell a lookup apart from none.
		$wpdb->update( // phpcs:ignore WordPress.DB
			buddypress()->moderation->table_name,
			array( 'item_id' => 0 ),
			array(
				'item_type' => BP_Moderation_Members::$moderation_type,
				'item_id'   => $this->blocked,
			)
		);

		$this->assertSame( $this->ids( 'neutral', 'blocked', 'blocker' ), $this->recent_comments( 0 ) );
		$this->assertSame( $neutral_args['cache_domain'], $this->visit_and_get_args( 0 )['cache_domain'] );
	}

	/**
	 * Arguments the widget filter returns for a viewer.
	 *
	 * @param int $user_id Viewer.
	 *
	 * @return array
	 */
	protected function visit_and_get_args( $user_id ) {
		$this->visit_as( $user_id );

		return apply_filters( 'widget_comments_args', array(), array() );
	}
}
