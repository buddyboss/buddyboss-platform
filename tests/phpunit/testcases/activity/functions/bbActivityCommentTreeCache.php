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

		$bp                   = bboss();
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

		$bp                    = bboss();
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

		$c1 = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'c1',
			)
		);
		$c2 = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c1,
				'content'     => 'c2',
			)
		);
		$c3 = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c2,
				'content'     => 'c3',
			)
		);
		$c4 = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'c4',
			)
		);
		$c5 = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'parent_id'   => $c1,
				'content'     => 'c5',
			)
		);

		$this->ids = compact( 'u', 'a', 'c1', 'c2', 'c3', 'c4', 'c5' );

		$table = bboss()->activity->table_name;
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
		$comment = new BBoss_Activity_Activity( $id );
		bboss_activity_mark_as_spam( $comment );
		$comment->save();
	}

	/**
	 * Switch to the single activity page of the fixture.
	 */
	protected function go_single() {
		global $wp;

		$_GET = array();
		unset( $wp->query_vars['rest_route'] );

		$bp                    = bboss();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $this->ids['a'];
		$this->assertTrue( bboss_is_single_activity() );
		$this->assertFalse( bboss_is_rest() );
	}

	/**
	 * Switch to a REST request.
	 *
	 * @param array $get Query args.
	 */
	protected function go_rest( $get = array() ) {
		global $wp;

		$bp                    = bboss();
		$bp->current_component = '';
		$bp->current_action    = '';

		$_GET                         = $get;
		$wp->query_vars['rest_route'] = '/buddyboss/v1/activity/' . $this->ids['a'];
		$this->assertTrue( bboss_is_rest() );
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
		$activity = new BBoss_Activity_Activity( $this->ids['a'] );

		return BBoss_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, $spam, $this->ids['a'], $exclude_childrens );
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
	 * Comment ids listed by bboss_has_activities() for the fixture activity, as the single
	 * activity page asks for it.
	 *
	 * @return int[]|null Null when the activity is not returned.
	 */
	protected function single_page_comment_ids() {
		global $bboss_activities_template;

		$this->go_single();
		wp_cache_delete( $this->ids['a'], 'bp_activity_comments' );

		$found = bboss_has_activities(
			array(
				'display_comments' => 'threaded',
				'show_hidden'      => true,
				'include'          => $this->ids['a'],
			)
		);
		if ( ! $found || empty( $bboss_activities_template->activities[0] ) ) {
			return null;
		}

		return $this->flat_ids( $bboss_activities_template->activities[0]->children );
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
		$this->assertSame( 'administrator' === $viewer, bboss_current_user_can( 'bp_moderate' ) );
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
		$wpdb->update( bboss()->activity->table_name, array( 'is_spam' => 1 ), array( 'id' => $i['a'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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
				return ( 'all' === $r['spam'] && bboss_current_user_can( 'bp_moderate' ) ) ? 'all' : $spam;
			},
			10,
			2
		);

		$this->assertContains( $i['c4'], $this->single_page_comment_ids() );

		// The member is not served the moderator's tree.
		$this->log_in_as( 'member' );
		$this->go_single();
		$found = bboss_has_activities(
			array(
				'display_comments' => 'threaded',
				'show_hidden'      => true,
				'include'          => $i['a'],
			)
		);
		$this->assertTrue( $found );
		$this->assertNotContains( $i['c4'], $this->flat_ids( $GLOBALS['bboss_activities_template']->activities[0]->children ) );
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

		$c6 = bboss_activity_new_comment(
			array(
				'user_id'     => $i['u'],
				'activity_id' => $i['a'],
				'content'     => 'c6',
			)
		);

		$this->assertContains( $c6, $this->flat_ids( $this->tree( 'ham_only' ) ) );
		$this->assertContains( $c6, $this->flat_ids( $this->tree( 'all' ) ) );

		bboss_activity_delete_comment( $i['a'], $c6 );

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

		$comment = new BBoss_Activity_Activity( $i['c4'] );
		bboss_activity_mark_as_ham( $comment );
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
	 * Create a tree with comments by a member some viewers blocked or are blocked by.
	 *
	 * Tree (fetch order c1, r1, r2, r3, c2, x1, x2, c3):
	 *     a ─┬─ c1 (o) ─┬─ r1 (x) ── r2 (y) ── r3 (y)
	 *        │          └─ c2 (y)
	 *        ├─ x1 (x) ── x2 (o)
	 *        └─ c3 (y)
	 *
	 * Bob blocked x, x blocked Carol, Alice has no block. For Bob and Carol the query
	 * removes r1 and x1 (by x), r2 (reply to x) and x2 (under x's comment); r3 stays and is
	 * listed at the root, with its depth in the thread (4).
	 *
	 * @return int[] Fixture IDs, also in $this->ids.
	 */
	protected function create_blocking_tree() {
		global $wpdb;

		update_option( 'bpm_blocking_member_blocking', 1 );

		$users = array();
		foreach ( array( 'o', 'x', 'y', 'bob', 'carol', 'alice' ) as $key ) {
			$users[ $key ] = self::factory()->user->create();
		}
		$users['admin'] = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$a   = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $users['o'],
			)
		);
		$ids = array_merge( $users, array( 'a' => $a ) );

		$this->ids = $ids;
		$shape     = array(
			'c1' => array( 'o', '' ),
			'r1' => array( 'x', 'c1' ),
			'r2' => array( 'y', 'r1' ),
			'r3' => array( 'y', 'r2' ),
			'c2' => array( 'y', 'c1' ),
			'x1' => array( 'x', '' ),
			'x2' => array( 'o', 'x1' ),
			'c3' => array( 'y', '' ),
		);
		foreach ( $shape as $key => $spec ) {
			$args = array(
				'user_id'     => $users[ $spec[0] ],
				'activity_id' => $a,
				'content'     => $key,
			);
			if ( $spec[1] ) {
				$args['parent_id'] = $ids[ $spec[1] ];
			}
			$ids[ $key ] = bboss_activity_new_comment( $args );
		}

		// Pin the parents (the threading depth setting can re-parent a deep reply) and the dates.
		$table = bboss()->activity->table_name;
		$base  = strtotime( '2026-01-01 10:00:00' );
		$i     = 0;
		foreach ( $shape as $key => $spec ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'secondary_item_id' => $spec[1] ? $ids[ $spec[1] ] : $a,
					'date_recorded'     => gmdate( 'Y-m-d H:i:s', $base + ( ++$i ) ),
				),
				array( 'id' => $ids[ $key ] )
			);
		}
		wp_cache_flush();
		BBoss_Activity_Activity::rebuild_activity_comment_tree( $a );
		wp_cache_flush();

		$this->ids = $ids;

		// Bob blocked x.
		self::set_current_user( $ids['bob'] );
		bboss_moderation_add(
			array(
				'content_id'   => $ids['x'],
				'content_type' => BBoss_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertTrue( bboss_moderation_is_user_blocked( $ids['x'] ) );

		// x blocked Carol.
		self::set_current_user( $ids['x'] );
		bboss_moderation_add(
			array(
				'content_id'   => $ids['carol'],
				'content_type' => BBoss_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);

		self::set_current_user( 0 );
		wp_cache_flush();

		return $ids;
	}

	/**
	 * The shape of a tree: each comment's ID, depth and children, in order.
	 *
	 * @param array $nodes Tree.
	 *
	 * @return array
	 */
	protected function shape( $nodes ) {
		$out = array();
		foreach ( (array) $nodes as $node ) {
			$out[] = array( (int) $node->id, (int) $node->depth, $this->shape( $node->children ) );
		}

		return $out;
	}

	/**
	 * The expected shape of the blocking tree for a viewer.
	 *
	 * @param bool $hides Whether the viewer blocked x or is blocked by x.
	 *
	 * @return array
	 */
	protected function blocking_shape( $hides ) {
		$i = $this->ids;
		if ( $hides ) {
			return array(
				array( $i['c1'], 1, array( array( $i['c2'], 2, array() ) ) ),
				array( $i['r3'], 4, array() ),
				array( $i['c3'], 1, array() ),
			);
		}

		return array(
			array(
				$i['c1'],
				1,
				array(
					array( $i['r1'], 2, array( array( $i['r2'], 3, array( array( $i['r3'], 4, array() ) ) ) ) ),
					array( $i['c2'], 2, array() ),
				),
			),
			array( $i['x1'], 1, array( array( $i['x2'], 2, array() ) ) ),
			array( $i['c3'], 1, array() ),
		);
	}

	/**
	 * The tree the comment query gives for the current viewer without the tree cache: the
	 * same query on a context that pages comments, with a limit above the thread size.
	 *
	 * @return array Shape.
	 */
	protected function uncached_shape() {
		global $wp;

		$bp     = bboss();
		$backup = array( $bp->current_component, $bp->current_action, $_GET, $wp->query_vars ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cached = wp_cache_get( $this->ids['a'], 'bp_activity_comments' );
		$tree   = array();

		$bp->current_component = '';
		$bp->current_action    = '';
		$_GET                  = array();
		unset( $wp->query_vars['rest_route'] );

		$activity = new BBoss_Activity_Activity( $this->ids['a'] );
		$queries  = $this->comment_queries_of(
			function () use ( $activity, &$tree ) {
				$tree = BBoss_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, 'ham_only', $this->ids['a'], false, array( 'limit' => 100 ) );
			}
		);
		$this->assertNotEmpty( $queries, 'The reference tree was read from the cache.' );

		list( $bp->current_component, $bp->current_action, $_GET, $wp->query_vars ) = $backup; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertSame( $cached, wp_cache_get( $this->ids['a'], 'bp_activity_comments' ) );

		return $this->shape( $tree );
	}

	/**
	 * Viewers of the blocking tree in both orders: whoever loads the page first, each viewer
	 * gets their own tree.
	 *
	 * @return array
	 */
	public function data_viewer_orders() {
		return array(
			'blocker first'    => array( array( 'bob', 'alice', 'carol', 'guest', 'admin', 'bob' ) ),
			'blocker last'     => array( array( 'alice', 'guest', 'admin', 'bob', 'carol', 'alice' ) ),
			'blocked-by first' => array( array( 'carol', 'admin', 'alice', 'bob' ) ),
		);
	}

	/**
	 * With the Moderation component, the single activity page tree is cached once for every
	 * viewer, and each viewer gets the tree the query gives them: the comments of members they
	 * blocked or are blocked by, and the replies under them, are left out, and a reply whose
	 * parent is left out is listed at the root, whichever viewer loaded the page first.
	 *
	 * @param string[] $viewers Viewers, in the order they load the page.
	 * @dataProvider data_viewer_orders
	 */
	public function test_single_page_tree_is_per_viewer_with_moderation( $viewers ) {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		$this->go_single();

		$built = 0;
		foreach ( $viewers as $viewer ) {
			self::set_current_user( 'guest' === $viewer ? 0 : $i[ $viewer ] );

			$tree    = array();
			$queries = $this->comment_queries_of(
				function () use ( &$tree ) {
					$tree = $this->tree();
				}
			);
			$built  += count( preg_grep( '/^SELECT a\.id FROM /', $queries ) );

			$hides = in_array( $viewer, array( 'bob', 'carol' ), true );
			$this->assertSame( $this->blocking_shape( $hides ), $this->shape( $tree ), "The tree served to {$viewer} is not theirs." );
			$this->assertSame( $this->uncached_shape(), $this->shape( $tree ), "The tree served to {$viewer} differs from the query's." );
		}

		$this->assertSame( 1, $built, 'The tree is not cached once for every viewer.' );
	}

	/**
	 * On the activity of a suspended member the query removes the comments for every viewer,
	 * including viewers who blocked no one: the cached tree gives the same tree as the query.
	 * For other activities, a viewer who blocked no one and is blocked by no one reads the
	 * cached tree without running a comment query.
	 */
	public function test_tree_of_a_suspended_members_activity_per_viewer() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		$this->go_single();

		// A cache hit for a viewer without blocks runs no comment query.
		self::set_current_user( $i['alice'] );
		$this->tree();
		$this->assertSame( array(), $this->comment_queries_of( array( $this, 'tree' ) ), 'A viewer without blocks ran a comment query on a cache hit.' );

		BBoss_Core_Suspend::add_suspend(
			array(
				'item_id'        => $i['o'],
				'item_type'      => BBoss_Suspend_Member::$type,
				'user_suspended' => 1,
			)
		);
		wp_cache_flush();
		$this->assertTrue( bboss_moderation_is_user_suspended( $i['o'] ) );

		foreach ( array( 'alice', 'guest', 'bob', 'alice' ) as $viewer ) {
			self::set_current_user( 'guest' === $viewer ? 0 : $i[ $viewer ] );

			$tree = $this->tree();
			$this->assertSame( $this->uncached_shape(), $this->shape( $tree ), "The tree served to {$viewer} differs from the query's." );
			$this->assertSame( array(), $this->shape( $tree ), "Comments on a suspended member's activity were served to {$viewer}." );
		}
	}

	/**
	 * The REST tree of one comment's replies, as the REST API reads it for each comment.
	 *
	 * @param int $comment_id Comment ID.
	 *
	 * @return array Tree.
	 */
	protected function comment_subtree( $comment_id ) {
		$comment = new BBoss_Activity_Activity( $comment_id );

		return BBoss_Activity_Activity::get_activity_comments( $comment_id, $comment->mptt_left, $comment->mptt_right, 'ham_only', $comment->item_id );
	}

	/**
	 * Contents of a tree, in order.
	 *
	 * @param array $nodes Tree.
	 *
	 * @return string[]
	 */
	protected function contents( $nodes ) {
		$out = array();
		foreach ( (array) $nodes as $node ) {
			$out[] = (int) $node->id . ':' . $node->content;
			$out   = array_merge( $out, $this->contents( $node->children ) );
		}

		return $out;
	}

	/**
	 * A REST tree of one comment's replies is cached under the comment. It is not served
	 * after a reply in that thread is added, edited, deleted, marked as spam or not spam,
	 * or moved, whichever way the comment is written.
	 */
	public function test_comment_subtree_is_not_served_after_a_thread_change() {
		$this->create_tree();
		$i = $this->ids;
		$this->go_rest();

		$fresh = function () use ( $i ) {
			$cached = wp_cache_get( $i['c1'], 'bp_activity_comments' );
			wp_cache_delete( $i['c1'], 'bp_activity_comments' );
			$tree = $this->contents( $this->comment_subtree( $i['c1'] ) );
			if ( false !== $cached ) {
				wp_cache_set( $i['c1'], $cached, 'bp_activity_comments' );
			}

			return $tree;
		};
		$check = function ( $step ) use ( $i, $fresh ) {
			$served = $this->contents( $this->comment_subtree( $i['c1'] ) );
			$this->assertSame( $fresh(), $served, "A stale reply tree was served after: {$step}." );

			return $served;
		};

		// Cache the replies of c1, and check it is cached.
		$this->comment_subtree( $i['c1'] );
		$queries = $this->comment_queries_of(
			function () use ( $i ) {
				$this->comment_subtree( $i['c1'] );
			}
		);
		$this->assertSame( array(), $queries, 'The reply tree is not cached.' );

		// Added.
		$new = bboss_activity_new_comment(
			array(
				'user_id'     => $i['u'],
				'activity_id' => $i['a'],
				'parent_id'   => $i['c2'],
				'content'     => 'new reply',
			)
		);
		$this->assertContains( $new . ':new reply', $check( 'add' ) );

		// Edited, saved directly.
		$this->comment_subtree( $i['c1'] );
		$reply          = new BBoss_Activity_Activity( $new );
		$reply->content = 'edited reply';
		$reply->save();
		$this->assertContains( $new . ':edited reply', $check( 'edit' ) );

		// Marked as spam, then not spam.
		$this->comment_subtree( $i['c1'] );
		$this->spam( $new );
		$this->assertNotContains( $new . ':edited reply', $check( 'spam' ) );
		$this->comment_subtree( $i['c1'] );
		$reply = new BBoss_Activity_Activity( $new );
		bboss_activity_mark_as_ham( $reply );
		$reply->save();
		$this->assertContains( $new . ':edited reply', $check( 'ham' ) );

		// Moved out of c1, to c4.
		$this->comment_subtree( $i['c1'] );
		$reply                    = new BBoss_Activity_Activity( $new );
		$reply->secondary_item_id = $i['c4'];
		$reply->save();
		BBoss_Activity_Activity::rebuild_activity_comment_tree( $i['a'] );
		wp_cache_delete( $i['c1'], 'bp_activity' );
		$this->assertNotContains( $new . ':edited reply', $check( 'move' ) );

		// Deleted.
		$this->comment_subtree( $i['c1'] );
		bboss_activity_delete_comment( $i['a'], $i['c5'] );
		$this->assertNotContains( $i['c5'] . ':c5', $check( 'delete' ) );
	}

	/**
	 * Trees read by the REST API: the whole tree of the activity, and the replies of one
	 * comment.
	 *
	 * @return array
	 */
	public function data_rest_tree_kinds() {
		return array(
			'activity tree' => array( 'activity' ),
			'reply tree'    => array( 'replies' ),
		);
	}

	/**
	 * A tree built from a read made before a comment was added in the thread is not served
	 * after that comment is added, even when the comment is added while the tree is built:
	 * after its query read the database and before the tree is cached.
	 *
	 * @dataProvider data_rest_tree_kinds
	 *
	 * @param string $kind 'activity' or 'replies'.
	 */
	public function test_tree_built_across_a_thread_change_is_not_served( $kind ) {
		global $wpdb;

		$this->create_tree();
		$i = $this->ids;
		$this->go_rest();

		$read = function () use ( $kind, $i ) {
			return $this->flat_ids( 'activity' === $kind ? $this->tree() : $this->comment_subtree( $i['c1'] ) );
		};

		// Start with nothing cached for the thread.
		wp_cache_delete( $i['a'], 'bp_activity_comments' );
		wp_cache_delete( $i['c1'], 'bp_activity_comments' );

		// When the tree query runs, read its result, then add a reply in the thread, and let
		// the query return the result read before the reply was added.
		$new   = 0;
		$table = bboss()->activity->table_name;
		$write = function ( $query ) use ( &$write, &$new, $i, $table, $wpdb ) {
			if (
				false === strpos( $query, 'SELECT a.id' ) ||
				false === strpos( $query, 'a.mptt_left >' ) ||
				false === strpos( $query, 'a.item_id = ' . $i['a'] )
			) {
				return $query;
			}

			remove_filter( 'query', $write );

			$read_ids = array_map( 'intval', $wpdb->get_col( $query ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared

			$new = bboss_activity_new_comment(
				array(
					'user_id'     => $i['u'],
					'activity_id' => $i['a'],
					'parent_id'   => $i['c1'],
					'content'     => 'added while the tree is built',
				)
			);

			if ( empty( $read_ids ) ) {
				return "SELECT a.id FROM {$table} a WHERE 1 = 0";
			}

			$list = implode( ',', $read_ids );

			return "SELECT a.id FROM {$table} a WHERE a.id IN ({$list}) ORDER BY FIELD( a.id, {$list} )";
		};

		add_filter( 'query', $write );
		$built = $read();
		remove_filter( 'query', $write );

		$this->assertNotEmpty( $new, 'The reply was not added while the tree was built.' );
		$this->assertNotContains( (int) $new, $built, 'The tree was built from a read made after the reply was added.' );

		$this->assertContains( (int) $new, $read(), 'A tree built before the reply was added was served after it.' );
	}

	/**
	 * Child counts are counted for each viewer: the comments of a member the viewer blocked
	 * or is blocked by are not counted for them, and are counted for everyone else, whichever
	 * viewer counted first. A viewer without blocks reads the shared cached counts.
	 */
	public function test_child_counts_are_per_viewer_with_moderation() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		$this->go_single();

		$counts = function ( $viewer ) use ( $i ) {
			self::set_current_user( 'guest' === $viewer ? 0 : $i[ $viewer ] );
			$out = array();
			foreach ( array( 'c1', 'x1' ) as $key ) {
				$count       = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
					array(
						'spam'     => 'ham_only',
						'activity' => new BBoss_Activity_Activity( $i[ $key ] ),
					)
				);
				$out[ $key ] = array( $count['all_child_count'], $count['top_level_count'] );
			}

			return $out;
		};
		$full   = array(
			'c1' => array( 4, 2 ),
			'x1' => array( 1, 1 ),
		);
		$hides  = array(
			'c1' => array( 2, 1 ),
			'x1' => array( 0, 0 ),
		);

		foreach ( array( array( 'bob', 'alice', 'carol', 'guest', 'bob' ), array( 'alice', 'bob', 'guest', 'carol', 'alice' ) ) as $order ) {
			wp_cache_flush();
			foreach ( $order as $viewer ) {
				$expected = in_array( $viewer, array( 'bob', 'carol' ), true ) ? $hides : $full;
				$this->assertSame( $expected, $counts( $viewer ), "The child counts of {$viewer} are not theirs." );
			}
		}

		// A viewer without blocks reads the counts cached by another one, with no query.
		$queries = $this->comment_queries_of(
			function () use ( $counts ) {
				$counts( 'alice' );
			}
		);
		$this->assertSame( array(), $queries );
	}

	/**
	 * The REST full tree carries the child counts of the viewer, whichever viewer built it.
	 */
	public function test_rest_tree_child_counts_are_per_viewer_with_moderation() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		$this->go_rest();

		foreach ( array( array( 'bob', 'alice', 'carol', 'alice' ), array( 'alice', 'bob', 'alice', 'carol' ) ) as $order ) {
			wp_cache_flush();
			foreach ( $order as $viewer ) {
				self::set_current_user( $i[ $viewer ] );
				$tree  = $this->tree( 'ham_only', true );
				$hides = in_array( $viewer, array( 'bob', 'carol' ), true );
				$this->assertSame( $hides ? 2 : 4, (int) $tree[ $i['c1'] ]->all_child_count, "The REST tree of {$viewer} has another viewer's child count." );
				$this->assertSame( $hides ? 1 : 2, (int) $tree[ $i['c1'] ]->top_level_count, "The REST tree of {$viewer} has another viewer's child count." );
				if ( ! $hides ) {
					$this->assertSame( 1, (int) $tree[ $i['x1'] ]->all_child_count, "The REST tree of {$viewer} has another viewer's child count." );
				}
			}
		}
	}

	/**
	 * The same with the opt-in legacy comment query.
	 */
	public function test_legacy_single_page_tree_is_per_viewer_with_moderation() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		add_filter( 'bp_use_legacy_activity_query', '__return_true' );
		$this->go_single();

		foreach ( array( 'alice', 'bob', 'guest', 'carol' ) as $viewer ) {
			self::set_current_user( 'guest' === $viewer ? 0 : $i[ $viewer ] );

			$tree  = $this->tree();
			$hides = in_array( $viewer, array( 'bob', 'carol' ), true );
			$this->assertSame( $this->blocking_shape( $hides ), $this->shape( $tree ), "The legacy tree served to {$viewer} is not theirs." );
			$this->assertSame( $this->uncached_shape(), $this->shape( $tree ), "The legacy tree served to {$viewer} differs from the query's." );
		}
	}

	/**
	 * With the Moderation component, the REST full tree is cached again, and each viewer gets
	 * their own tree from it, whichever viewer asked first.
	 */
	public function test_rest_full_tree_is_per_viewer_with_moderation() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		$this->go_rest();

		$built = 0;
		foreach ( array( 'bob', 'alice', 'carol', 'guest', 'bob' ) as $viewer ) {
			self::set_current_user( 'guest' === $viewer ? 0 : $i[ $viewer ] );

			$tree    = array();
			$queries = $this->comment_queries_of(
				function () use ( &$tree ) {
					$tree = $this->tree( 'ham_only', true );
				}
			);
			$built  += count( preg_grep( '/^SELECT a\.id FROM /', $queries ) );

			$hides = in_array( $viewer, array( 'bob', 'carol' ), true );
			$this->assertSame( $this->blocking_shape( $hides ), $this->shape( $tree ), "The REST tree served to {$viewer} is not theirs." );
			foreach ( $tree as $node ) {
				$this->assertTrue( isset( $node->all_child_count ), 'The REST tree has no child counts.' );
			}
		}

		$this->assertSame( 1, $built, 'The REST full tree is not cached.' );
		$this->assertNotFalse( wp_cache_get( $i['a'], 'bp_activity_comments' ) );
	}

	/**
	 * A tree whose query runs without the Moderation component filters (the component is
	 * inactive, or an administrator bypasses moderation) holds the comments of suspended
	 * content. It is not served to a request whose query has the filters, and the other way
	 * round.
	 */
	public function test_tree_is_cached_apart_without_moderation_filters() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$i = $this->create_blocking_tree();
		BBoss_Core_Suspend::add_suspend(
			array(
				'item_id'        => $i['c3'],
				'item_type'      => BBoss_Suspend_Activity_Comment::$type,
				'user_suspended' => 1,
			)
		);
		wp_cache_flush();

		self::set_current_user( $i['alice'] );
		$this->go_single();

		foreach ( array( array( false, true, false ), array( true, false, true ) ) as $round ) {
			wp_cache_delete( $i['a'], 'bp_activity_comments' );
			foreach ( $round as $filtered ) {
				if ( ! $filtered ) {
					$this->without_moderation();
				}

				$ids = $this->flat_ids( $this->tree() );

				if ( $filtered ) {
					$this->assertNotContains( $i['c3'], $ids, 'The tree built without the moderation filters was served.' );
				} else {
					$this->assertContains( $i['c3'], $ids, 'The tree built with the moderation filters was served without them.' );
					$this->moderation_active_again();
				}
			}
		}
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

		$activity = new BBoss_Activity_Activity( $i['a'] );
		$key      = 'bp_activity_comment_count_' . $i['a'];
		$count    = function ( $spam ) use ( $activity ) {
			return BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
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

		if ( $moderation && ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$this->create_tree();
		$i = $this->ids;
		if ( bboss_is_active( 'xprofile' ) ) {
			bboss_xprofile_set_field_data( bboss_xprofile_fullname_field_id(), $i['u'], 'Legacy Author' );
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

		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		update_option( 'bpm_blocking_member_blocking', 1 );

		$owner   = self::factory()->user->create();
		$blocked = self::factory()->user->create();
		$viewer  = self::factory()->user->create();
		$this->create_tree( $owner );
		$i = $this->ids;

		$b1 = bboss_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'content'     => 'blocked top',
			)
		);
		$b2 = bboss_activity_new_comment(
			array(
				'user_id'     => $blocked,
				'activity_id' => $i['a'],
				'parent_id'   => $i['c4'],
				'content'     => 'blocked reply',
			)
		);
		if ( bboss_is_active( 'xprofile' ) ) {
			bboss_xprofile_set_field_data( bboss_xprofile_fullname_field_id(), $owner, 'Owner' );
			bboss_xprofile_set_field_data( bboss_xprofile_fullname_field_id(), $blocked, 'Blocked' );
		}

		self::set_current_user( $viewer );
		bboss_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BBoss_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertTrue( bboss_moderation_is_user_blocked( $blocked ) );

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
