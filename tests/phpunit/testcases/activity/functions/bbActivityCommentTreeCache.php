<?php
/**
 * Comment tree cache variants, spam comments on specific-activity queries and the legacy
 * comment query with the Moderation component (PROD-10346).
 *
 * - A cached comment tree is only served to a request for the same spam status, order and
 *   kind of tree (REST full tree or single activity page). A REST full tree is cached while
 *   the Moderation component is inactive; with it, the tree depends on the viewer.
 * - Specific-activity queries (`include`, the single activity page) list comments without
 *   spam, for every viewer, while the queried activity itself keeps every status.
 * - The opt-in legacy comment query works with the Moderation component filters.
 *
 * @group activity
 * @group get_activity_comments
 * @group PROD-10346
 */
class BB_Tests_Activity_Comment_Tree_Cache extends BP_UnitTestCase {

	/**
	 * Fixture ids: 'u', 'a', 'c1' ... 'c5'.
	 *
	 * Fixture tree:
	 *     a ─┬─ c1 ─┬─ c2 ── c3
	 *        │      └─ c5
	 *        └─ c4
	 *
	 * @var int[]
	 */
	protected $ids = array();

	/**
	 * Values of the BP globals changed for the single-activity context.
	 *
	 * @var array
	 */
	protected $bp_backup = array();

	/**
	 * Saved request globals.
	 *
	 * @var array
	 */
	protected $globals_backup = array();

	/**
	 * Queries captured while the capture filter is on.
	 *
	 * @var string[]
	 */
	protected $queries = array();

	/**
	 * Hooks removed to run without the Moderation component, keyed by hook name.
	 *
	 * @var array
	 */
	protected $removed_hooks = array();

	/**
	 * Hooks the Moderation component uses to filter the comment queries.
	 *
	 * @var string[]
	 */
	protected static $moderation_hooks = array(
		'bp_activity_comments_get_join_sql',
		'bp_activity_comments_get_where_conditions',
		'bb_activity_comments_count_get_join_sql',
		'bb_activity_comments_count_get_where_conditions',
		'bp_suspend_activity_comment_get_where_conditions',
		'bb_suspend_activity_comment_count_get_where_conditions',
	);

	/**
	 * Save the globals the tests change.
	 */
	public function set_up() {
		global $wp;

		parent::set_up();

		$bp                   = buddypress();
		$this->bp_backup      = array(
			'current_component' => $bp->current_component,
			'current_action'    => $bp->current_action,
		);
		$this->globals_backup = array(
			'get'        => $_GET, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'query_vars' => $wp->query_vars,
		);
	}

	/**
	 * Restore the globals and hooks the tests changed.
	 */
	public function tear_down() {
		global $wp, $wp_filter;

		remove_filter( 'query', array( $this, 'capture' ) );
		remove_all_filters( 'bp_use_legacy_activity_query' );
		remove_all_filters( 'bp_activity_comments_get_misc_sql' );
		remove_all_filters( 'bb_get_activity_comment_loading' );
		remove_all_filters( 'bb_activity_get_comments_spam_status' );
		remove_filter( 'bp_is_active', array( $this, 'filter_moderation_inactive' ), 10 );

		foreach ( $this->removed_hooks as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$this->removed_hooks = array();

		$_GET           = $this->globals_backup['get']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wp->query_vars = $this->globals_backup['query_vars'];

		$bp                    = buddypress();
		$bp->current_component = $this->bp_backup['current_component'];
		$bp->current_action    = $this->bp_backup['current_action'];

		parent::tear_down();
	}

	/**
	 * Query filter callback: record the comment queries.
	 *
	 * @param string $query SQL.
	 *
	 * @return string
	 */
	public function capture( $query ) {
		if ( false !== strpos( $query, "a.type = 'activity_comment'" ) ) {
			$this->queries[] = $query;
		}

		return $query;
	}

	/**
	 * Run a callback and return the comment queries it ran.
	 *
	 * @param callable $callback Callback.
	 *
	 * @return string[]
	 */
	protected function comment_queries_of( $callback ) {
		$this->queries = array();
		add_filter( 'query', array( $this, 'capture' ) );
		$callback();
		remove_filter( 'query', array( $this, 'capture' ) );

		return $this->queries;
	}

	/**
	 * Take the Moderation component's comment filters off, as when it is inactive.
	 */
	protected function without_moderation() {
		global $wp_filter;

		foreach ( self::$moderation_hooks as $hook ) {
			if ( isset( $wp_filter[ $hook ] ) ) {
				$this->removed_hooks[ $hook ] = $wp_filter[ $hook ];
				unset( $wp_filter[ $hook ] );
			}
		}
	}

	/**
	 * Create the fixture with strictly increasing dates.
	 *
	 * @param int $owner Optional. Author of the activity and of every comment.
	 *
	 * @return int[]
	 */
	protected function create_tree( $owner = 0 ) {
		global $wpdb;

		$u = $owner ? $owner : self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$c1 = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'c1',
			)
		);
		$c2 = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c1,
				'content'     => 'c2',
			)
		);
		$c3 = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c2,
				'content'     => 'c3',
			)
		);
		$c4 = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'c4',
			)
		);
		$c5 = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c1,
				'content'     => 'c5',
			)
		);

		$this->ids = compact( 'u', 'a', 'c1', 'c2', 'c3', 'c4', 'c5' );

		$table = buddypress()->activity->table_name;
		$base  = strtotime( '2026-01-01 10:00:00' );
		foreach ( array( 'c1', 'c2', 'c3', 'c4', 'c5' ) as $i => $key ) {
			$wpdb->update( $table, array( 'date_recorded' => gmdate( 'Y-m-d H:i:s', $base + $i + 1 ) ), array( 'id' => $this->ids[ $key ] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_delete( $this->ids[ $key ], 'bp_activity' );
		}
		// The threading depth setting can re-parent a deep reply on save; pin c3 under c2.
		$wpdb->update( $table, array( 'secondary_item_id' => $c2 ), array( 'id' => $c3 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( $c3, 'bp_activity' );
		wp_cache_delete( $a, 'bp_activity_comments' );

		return $this->ids;
	}

	/**
	 * Mark a comment as spam the way the spam action does.
	 *
	 * @param int $id Comment id.
	 */
	protected function spam( $id ) {
		$comment = new BP_Activity_Activity( $id );
		bp_activity_mark_as_spam( $comment );
		$comment->save();
	}

	/**
	 * Switch to the single activity page of the fixture.
	 */
	protected function go_single() {
		global $wp;

		$_GET = array();
		unset( $wp->query_vars['rest_route'] );

		$bp                    = buddypress();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $this->ids['a'];
		$this->assertTrue( bp_is_single_activity() );
		$this->assertFalse( bb_is_rest() );
	}

	/**
	 * Switch to a REST request.
	 *
	 * @param array $get Query args.
	 */
	protected function go_rest( $get = array() ) {
		global $wp;

		$bp                    = buddypress();
		$bp->current_component = '';
		$bp->current_action    = '';

		$_GET                         = $get;
		$wp->query_vars['rest_route'] = '/buddyboss/v1/activity/' . $this->ids['a'];
		$this->assertTrue( bb_is_rest() );
	}

	/**
	 * Read the tree of the fixture activity without touching the tree cache.
	 *
	 * @param string $spam              Spam status.
	 * @param bool   $exclude_childrens Passed on, as get() passes true.
	 *
	 * @return array
	 */
	protected function tree( $spam = 'ham_only', $exclude_childrens = false ) {
		$activity = new BP_Activity_Activity( $this->ids['a'] );

		return BP_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, $spam, $this->ids['a'], $exclude_childrens );
	}

	/**
	 * Every node id of a tree, in tree order.
	 *
	 * @param array $nodes Tree.
	 *
	 * @return int[]
	 */
	protected function flat_ids( $nodes ) {
		$out = array();
		foreach ( (array) $nodes as $node ) {
			$out[] = (int) $node->id;
			$out   = array_merge( $out, $this->flat_ids( $node->children ) );
		}

		return $out;
	}

	/**
	 * Root ids of a tree, in order.
	 *
	 * @param array $nodes Tree.
	 *
	 * @return int[]
	 */
	protected function root_ids( $nodes ) {
		return array_map( 'intval', array_values( wp_list_pluck( (array) $nodes, 'id' ) ) );
	}

	/**
	 * Comment ids listed by bp_has_activities() for the fixture activity, as the single
	 * activity page asks for it.
	 *
	 * @return int[]|null Null when the activity is not returned.
	 */
	protected function single_page_comment_ids() {
		global $activities_template;

		$this->go_single();
		wp_cache_delete( $this->ids['a'], 'bp_activity_comments' );

		$found = bp_has_activities(
			array(
				'display_comments' => 'threaded',
				'show_hidden'      => true,
				'include'          => $this->ids['a'],
			)
		);
		if ( ! $found || empty( $activities_template->activities[0] ) ) {
			return null;
		}

		return $this->flat_ids( $activities_template->activities[0]->children );
	}

	/**
	 * Viewers of the single activity page.
	 *
	 * @return array
	 */
	public function data_viewers() {
		return array(
			'guest'         => array( 'guest' ),
			'member'        => array( 'member' ),
			'administrator' => array( 'administrator' ),
		);
	}

	/**
	 * Create a viewer and log in as them.
	 *
	 * @param string $viewer 'guest', 'member' or 'administrator'.
	 */
	protected function log_in_as( $viewer ) {
		if ( 'guest' === $viewer ) {
			self::set_current_user( 0 );

			return;
		}

		$user = self::factory()->user->create( array( 'role' => 'administrator' === $viewer ? 'administrator' : 'subscriber' ) );
		self::set_current_user( $user );
		$this->assertSame( 'administrator' === $viewer, bp_current_user_can( 'bp_moderate' ) );
	}

	/**
	 * The single activity page lists no spam comment, for any viewer. A reply to a spam
	 * comment is listed at the root, as "View more comments" lists it.
	 *
	 * @param string $viewer Viewer.
	 * @dataProvider data_viewers
	 */
	public function test_single_activity_page_lists_no_spam_comment( $viewer ) {
		$this->create_tree();
		$i = $this->ids;
		$this->spam( $i['c2'] );
		$this->spam( $i['c4'] );

		$this->log_in_as( $viewer );
		$ids = $this->single_page_comment_ids();

		$this->assertNotNull( $ids );
		$this->assertSame( array( $i['c1'], $i['c5'], $i['c3'] ), $ids, 'Spam comments are listed, or the reply to a spam comment is not at the root.' );
	}

	/**
	 * A specific-activity query still returns a spammed activity (the permission check is
	 * elsewhere), only its spam comments are left out.
	 */
	public function test_include_query_still_returns_a_spam_activity() {
		global $wpdb;

		$this->create_tree();
		$i = $this->ids;
		$this->spam( $i['c4'] );
		$wpdb->update( buddypress()->activity->table_name, array( 'is_spam' => 1 ), array( 'id' => $i['a'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( $i['a'], 'bp_activity' );

		$this->log_in_as( 'administrator' );
		$ids = $this->single_page_comment_ids();

		$this->assertNotNull( $ids, 'The spam activity is not returned.' );
		$this->assertSame( array( $i['c1'], $i['c2'], $i['c3'], $i['c5'] ), $ids );
	}

	/**
	 * The comment spam status of a query can be filtered, for example to list spam comments
	 * to moderators again.
	 */
	public function test_comment_spam_status_is_filterable() {
		$this->create_tree();
		$i = $this->ids;
		$this->spam( $i['c4'] );

		$this->log_in_as( 'administrator' );
		add_filter(
			'bb_activity_get_comments_spam_status',
			function ( $spam, $r ) {
				return ( 'all' === $r['spam'] && bp_current_user_can( 'bp_moderate' ) ) ? 'all' : $spam;
			},
			10,
			2
		);

		$this->assertContains( $i['c4'], $this->single_page_comment_ids() );

		// The member is not served the moderator's tree.
		$this->log_in_as( 'member' );
		$this->go_single();
		$found = bp_has_activities(
			array(
				'display_comments' => 'threaded',
				'show_hidden'      => true,
				'include'          => $i['a'],
			)
		);
		$this->assertTrue( $found );
		$this->assertNotContains( $i['c4'], $this->flat_ids( $GLOBALS['activities_template']->activities[0]->children ) );
	}

	/**
	 * A tree cached for one spam status is not served to a request for another one, in
	 * either order.
	 */
	public function test_tree_cache_is_kept_per_spam_status() {
		$this->create_tree();
		$i = $this->ids;
		$this->spam( $i['c4'] );
		$this->go_single();

		// Spam first, then without spam.
		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		$this->assertContains( $i['c4'], $this->flat_ids( $this->tree( 'all' ) ) );
		$this->assertNotContains( $i['c4'], $this->flat_ids( $this->tree( 'ham_only' ) ) );

		// Without spam first, then spam.
		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		$this->assertNotContains( $i['c4'], $this->flat_ids( $this->tree( 'ham_only' ) ) );
		$this->assertContains( $i['c4'], $this->flat_ids( $this->tree( 'all' ) ) );

		// Both are now cached and served without a comment query.
		$queries = $this->comment_queries_of(
			function () {
				$this->tree( 'ham_only' );
				$this->tree( 'all' );
			}
		);
		$this->assertSame( array(), $queries );
	}

	/**
	 * A tree cached under one ORDER BY clause is not served to a request with another one.
	 */
	public function test_tree_cache_is_kept_per_order() {
		$this->create_tree();
		$i = $this->ids;
		$this->go_single();

		$desc = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $desc );
		$this->assertSame( array( $i['c4'], $i['c1'] ), $this->root_ids( $this->tree() ) );
		remove_filter( 'bp_activity_comments_get_misc_sql', $desc );

		$this->assertSame( array( $i['c1'], $i['c4'] ), $this->root_ids( $this->tree() ) );

		add_filter( 'bp_activity_comments_get_misc_sql', $desc );
		$queries = $this->comment_queries_of(
			function () use ( $i ) {
				$this->assertSame( array( $i['c4'], $i['c1'] ), $this->root_ids( $this->tree() ) );
			}
		);
		$this->assertSame( array(), $queries, 'The DESC tree is still cached.' );
	}

	/**
	 * Every existing delete of the activity's key clears all cached variants.
	 */
	public function test_new_comment_clears_every_variant() {
		$this->create_tree();
		$i = $this->ids;
		$this->go_single();

		$this->tree( 'ham_only' );
		$this->tree( 'all' );

		$c6 = bp_activity_new_comment(
			array(
				'user_id'     => $i['u'],
				'activity_id' => $i['a'],
				'content'     => 'c6',
			)
		);

		$this->assertContains( $c6, $this->flat_ids( $this->tree( 'ham_only' ) ) );
		$this->assertContains( $c6, $this->flat_ids( $this->tree( 'all' ) ) );

		bp_activity_delete_comment( $i['a'], $c6 );

		$this->assertNotContains( $c6, $this->flat_ids( $this->tree( 'ham_only' ) ) );
		$this->assertNotContains( $c6, $this->flat_ids( $this->tree( 'all' ) ) );
	}

	/**
	 * Marking a comment as spam (or not) clears the tree of its activity.
	 */
	public function test_spamming_a_comment_clears_its_activity_tree() {
		$this->create_tree();
		$i = $this->ids;
		$this->go_single();

		$this->assertContains( $i['c4'], $this->flat_ids( $this->tree() ) );

		$this->spam( $i['c4'] );
		$this->assertNotContains( $i['c4'], $this->flat_ids( $this->tree() ), 'A spammed comment is served from the cached tree.' );

		$comment = new BP_Activity_Activity( $i['c4'] );
		bp_activity_mark_as_ham( $comment );
		$comment->save();
		$this->assertContains( $i['c4'], $this->flat_ids( $this->tree() ), 'A comment marked as not spam is missing from the cached tree.' );
	}

	/**
	 * Report the Moderation component as inactive and take its comment filters off.
	 */
	protected function moderation_inactive() {
		$this->without_moderation();
		add_filter( 'bp_is_active', array( $this, 'filter_moderation_inactive' ), 10, 2 );
	}

	/**
	 * Undo moderation_inactive().
	 */
	protected function moderation_active_again() {
		global $wp_filter;

		remove_filter( 'bp_is_active', array( $this, 'filter_moderation_inactive' ), 10 );
		foreach ( $this->removed_hooks as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$this->removed_hooks = array();
	}

	/**
	 * Filter callback: the Moderation component is not active.
	 *
	 * @param bool   $retval    Whether the component is active.
	 * @param string $component Component name.
	 *
	 * @return bool
	 */
	public function filter_moderation_inactive( $retval, $component ) {
		return 'moderation' === $component ? false : $retval;
	}

	/**
	 * Without the Moderation component, a REST request for the full tree caches it, and the
	 * next one is served from the cache.
	 */
	public function test_rest_full_tree_is_cached() {
		$this->moderation_inactive();
		$this->create_tree();
		$i = $this->ids;
		$this->go_rest();

		$first = $this->tree( 'ham_only', true );
		$this->assertCount( 5, $this->flat_ids( $first ) );

		$again   = array();
		$queries = $this->comment_queries_of(
			function () use ( &$again ) {
				$again = $this->tree( 'ham_only', true );
			}
		);

		$this->assertSame( array(), $queries, 'The REST full tree is not cached.' );
		$this->assertSame( $this->flat_ids( $first ), $this->flat_ids( $again ) );
	}

	/**
	 * With the Moderation component, the REST full tree depends on the viewer's blocked
	 * members, so it is neither read from nor written to the shared tree cache: a viewer
	 * who blocked a member is not served a tree cached for someone else, and their own tree
	 * is not cached for the next viewer.
	 */
	public function test_rest_full_tree_is_not_shared_between_viewers_with_moderation() {
		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		update_option( 'bpm_blocking_member_blocking', 1 );

		$owner   = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$bob     = self::factory()->user->create();
		$alice   = self::factory()->user->create();
		$this->create_tree( $owner );
		$i = $this->ids;

		$x1 = bp_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'content'     => 'blocked top',
			)
		);
		$x2 = bp_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'parent_id'   => $i['c4'],
				'content'     => 'blocked reply',
			)
		);

		// Bob blocked the member.
		self::set_current_user( $bob );
		bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked ) );
		wp_cache_delete( $i['a'], 'bp_activity_comments' );

		$this->go_rest();

		$tree_of = function ( $user_id ) {
			self::set_current_user( $user_id );

			return $this->flat_ids( $this->tree( 'ham_only', true ) );
		};

		// Alice's tree, cached while the Moderation component was inactive.
		$this->moderation_inactive();
		$alice_tree = $tree_of( $alice );
		$this->assertContains( $x1, $alice_tree );
		$this->assertContains( $x2, $alice_tree );
		$cached = wp_cache_get( $i['a'], 'bp_activity_comments' );
		$this->assertNotEmpty( $cached['trees'], 'Without moderation the REST full tree is cached.' );
		$this->moderation_active_again();

		// With it active, Bob gets his own tree, not the cached one.
		$bob_tree = array();
		$queries  = $this->comment_queries_of(
			function () use ( $tree_of, $bob, &$bob_tree ) {
				$bob_tree = $tree_of( $bob );
			}
		);
		$this->assertNotEmpty( $queries, 'Bob was served the cached tree.' );
		$this->assertNotContains( $x1, $bob_tree, 'Bob was served the tree built for Alice.' );
		$this->assertNotContains( $x2, $bob_tree, 'Bob was served the tree built for Alice.' );

		// And his tree is not written to the shared cache for the next viewer.
		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		$tree_of( $bob );
		$this->assertFalse( wp_cache_get( $i['a'], 'bp_activity_comments' ), 'The REST full tree built for Bob was written to the shared cache.' );
	}

	/**
	 * The REST full tree has child counts on every comment, the single activity page tree
	 * has none; neither is served to the other.
	 */
	public function test_rest_and_single_page_trees_are_cached_apart() {
		$this->create_tree();
		$i = $this->ids;

		$this->go_single();
		$web = $this->tree();
		$this->assertFalse( isset( $web[ $i['c1'] ]->all_child_count ) );

		$this->go_rest();
		$rest = $this->tree( 'ham_only', true );
		$this->assertTrue( isset( $rest[ $i['c1'] ]->all_child_count ), 'The REST request was served the single page tree.' );
		$this->assertSame( 3, (int) $rest[ $i['c1'] ]->all_child_count );

		$this->go_single();
		$web = $this->tree();
		$this->assertFalse( isset( $web[ $i['c1'] ]->all_child_count ), 'The single page was served the REST tree.' );
		$this->assertSame( $this->flat_ids( $rest ), $this->flat_ids( $web ) );
	}

	/**
	 * A REST request with `apply_limit=0` returns a limited page of top-level comments. It
	 * is not a full tree, so it neither writes nor reads the tree cache.
	 */
	public function test_rest_apply_limit_zero_does_not_use_the_tree_cache() {
		$this->create_tree();
		$i = $this->ids;
		add_filter(
			'bb_get_activity_comment_loading',
			function () {
				return 1;
			}
		);

		$this->go_rest( array( 'apply_limit' => '0' ) );
		$page = $this->tree( 'ham_only', true );
		$this->assertSame( array( $i['c1'] ), $this->root_ids( $page ) );

		$this->go_single();
		$this->assertCount( 5, $this->flat_ids( $this->tree() ), 'The single page was served the limited REST page.' );

		$this->go_rest( array( 'apply_limit' => '0' ) );
		$this->assertSame( array( $i['c1'] ), $this->root_ids( $this->tree( 'ham_only', true ) ), 'The limited REST page was served the full tree.' );
	}

	/**
	 * Only counts without spam are cached: counts for another spam status neither write
	 * the count cache nor read it.
	 */
	public function test_comment_count_cache_is_kept_for_ham_only() {
		$this->create_tree();
		$i = $this->ids;
		$this->spam( $i['c4'] );

		$activity = new BP_Activity_Activity( $i['a'] );
		$key      = 'bp_activity_comment_count_' . $i['a'];
		$count    = function ( $spam ) use ( $activity ) {
			return BP_Activity_Activity::bb_get_all_activity_comment_children_count(
				array(
					'spam'     => $spam,
					'activity' => $activity,
				)
			);
		};

		wp_cache_delete( $key, 'bp_activity_comments' );
		$count( 'spam_only' );
		$this->assertFalse( wp_cache_get( $key, 'bp_activity_comments' ), 'Spam-only counts were cached under the shared key.' );
		$count( 'all' );
		$this->assertFalse( wp_cache_get( $key, 'bp_activity_comments' ), 'Counts for every status were cached under the shared key.' );

		$ham = $count( 'ham_only' );
		$this->assertSame( 4, $ham['all_child_count'] );
		$this->assertNotFalse( wp_cache_get( $key, 'bp_activity_comments' ) );

		// A cached ham count is not served to a spam-only request.
		$spam = $count( 'spam_only' );
		$this->assertSame( 1, $spam['all_child_count'] );
	}

	/**
	 * Moderation component active and inactive.
	 *
	 * @return array
	 */
	public function data_moderation_state() {
		return array(
			'moderation active'   => array( true ),
			'moderation inactive' => array( false ),
		);
	}

	/**
	 * The opt-in legacy comment query returns the same tree as the default query, with
	 * and without the Moderation component, and runs no failing SQL.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_legacy_query_matches_default_query( $moderation ) {
		global $wpdb;

		if ( $moderation && ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$this->create_tree();
		$i = $this->ids;
		if ( bp_is_active( 'xprofile' ) ) {
			xprofile_set_field_data( bp_xprofile_fullname_field_id(), $i['u'], 'Legacy Author' );
		}

		$viewer = self::factory()->user->create();
		self::set_current_user( $viewer );
		$this->go_single();

		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		$default = $this->tree();

		add_filter( 'bp_use_legacy_activity_query', '__return_true' );
		wp_cache_delete( $i['a'], 'bp_activity_comments' );

		$show = $wpdb->show_errors( true );
		ob_start();
		$legacy = $this->tree();
		$output = ob_get_clean();
		$wpdb->show_errors( $show );

		$this->assertStringNotContainsString( 'database error', $output );
		$this->assertSame( $this->flat_ids( $default ), $this->flat_ids( $legacy ) );
		$this->assertSame( $this->root_ids( $default ), $this->root_ids( $legacy ) );
	}

	/**
	 * With the legacy query, a member the viewer blocked stays out of the tree, as with
	 * the default query.
	 */
	public function test_legacy_query_hides_blocked_member_comments() {
		global $wpdb;

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		update_option( 'bpm_blocking_member_blocking', 1 );

		$owner   = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$viewer  = self::factory()->user->create();
		$this->create_tree( $owner );
		$i = $this->ids;

		$b1 = bp_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'content'     => 'blocked top',
			)
		);
		$b2 = bp_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'parent_id'   => $i['c4'],
				'content'     => 'blocked reply',
			)
		);
		if ( bp_is_active( 'xprofile' ) ) {
			xprofile_set_field_data( bp_xprofile_fullname_field_id(), $owner, 'Owner' );
			xprofile_set_field_data( bp_xprofile_fullname_field_id(), $blocked, 'Blocked' );
		}

		self::set_current_user( $viewer );
		bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked ) );

		$this->go_single();
		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		$default = $this->flat_ids( $this->tree() );
		$this->assertNotContains( $b1, $default );
		$this->assertNotContains( $b2, $default );

		add_filter( 'bp_use_legacy_activity_query', '__return_true' );
		wp_cache_delete( $i['a'], 'bp_activity_comments' );

		$show = $wpdb->show_errors( true );
		ob_start();
		$legacy = $this->flat_ids( $this->tree() );
		$output = ob_get_clean();
		$wpdb->show_errors( $show );

		$this->assertStringNotContainsString( 'database error', $output );
		$this->assertSame( $default, $legacy );
	}
}
