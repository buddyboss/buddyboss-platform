<?php
/**
 * The activity comment tree must have the same shape whatever order the comment query
 * returns the rows in (PROD-10346), and the "View more comments" paging must follow
 * that order.
 *
 * Fixture tree, with one second between comments:
 *
 *     A ─┬─ c1 ─┬─ c2 ── c3
 *        │      └─ c5
 *        └─ c4
 *
 * @group activity
 * @group get_activity_comments
 * @group PROD-10346
 */
class BB_Tests_Activity_Comment_Tree extends BP_UnitTestCase {

	/**
	 * IDs of the fixture: 'a', 'c1' ... 'c5'.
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
	 * Captured JSON of the AJAX handler.
	 *
	 * @var string
	 */
	protected $last_response = '';

	/**
	 * Saved error_reporting level.
	 *
	 * @var int
	 */
	protected $error_level = 0;

	public function set_up() {
		parent::set_up();

		$bp              = bboss();
		$this->bp_backup = array(
			'current_component' => $bp->current_component,
			'current_action'    => $bp->current_action,
		);
		$this->error_level = error_reporting();
	}

	public function tear_down() {
		$bp                    = bboss();
		$bp->current_component = $this->bp_backup['current_component'];
		$bp->current_action    = $this->bp_backup['current_action'];

		$_POST    = array();
		$_REQUEST = array();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		error_reporting( $this->error_level );
		set_time_limit( 0 );

		parent::tear_down();
	}

	/**
	 * Create the fixture tree with strictly increasing dates.
	 *
	 * @return int[]
	 */
	protected function create_tree() {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$c1 = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'c1' ) );
		$c2 = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'parent_id' => $c1, 'content' => 'c2' ) );
		$c3 = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'parent_id' => $c2, 'content' => 'c3' ) );
		$c4 = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'c4' ) );
		$c5 = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'parent_id' => $c1, 'content' => 'c5' ) );

		$this->ids = compact( 'u', 'a', 'c1', 'c2', 'c3', 'c4', 'c5' );

		// The threading depth setting can re-parent a deep reply on save; pin c3 under c2.
		$this->set_column( $c3, 'secondary_item_id', $c2 );

		$base = strtotime( '2026-01-01 10:00:00' );
		foreach ( array( 'c1', 'c2', 'c3', 'c4', 'c5' ) as $i => $key ) {
			$this->set_column( $this->ids[ $key ], 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $i + 1 ) );
		}

		return $this->ids;
	}

	/**
	 * Write one activity column directly and drop the caches that hold it.
	 */
	protected function set_column( $id, $column, $value ) {
		global $wpdb;

		$wpdb->update( bboss()->activity->table_name, array( $column => $value ), array( 'id' => $id ) );
		wp_cache_delete( $id, 'bp_activity' );
		if ( ! empty( $this->ids['a'] ) ) {
			wp_cache_delete( $this->ids['a'], 'bp_activity_comments' );
		}
	}

	/**
	 * Fetch the full comment tree as the single-activity page does.
	 */
	protected function get_tree( $spam = 'ham_only' ) {
		$bp                    = bboss();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $this->ids['a'];
		$this->assertTrue( bboss_is_single_activity() );

		// The tree cache is keyed by activity only, so start each read from the database.
		wp_cache_delete( $this->ids['a'], 'bp_activity' );
		wp_cache_delete( $this->ids['a'], 'bp_activity_comments' );
		$activity = new BBoss_Activity_Activity( $this->ids['a'] );

		return BBoss_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, $spam );
	}

	/**
	 * Reduce a tree to "id => [depth, children]", keeping sibling order.
	 */
	protected function shape( $nodes ) {
		$out = array();
		foreach ( (array) $nodes as $node ) {
			$out[ (int) $node->id ] = array(
				'depth'    => (int) $node->depth,
				'children' => $this->shape( $node->children ),
			);
		}

		return $out;
	}

	/**
	 * Same as shape(), with siblings sorted by id, to compare structure only.
	 */
	protected function sorted_shape( $nodes ) {
		$out = $this->shape( $nodes );
		$this->ksort_recursive( $out );

		return $out;
	}

	protected function ksort_recursive( &$shape ) {
		ksort( $shape );
		foreach ( $shape as &$node ) {
			$this->ksort_recursive( $node['children'] );
		}
	}

	/**
	 * Count every node of a tree.
	 */
	protected function count_nodes( $nodes ) {
		$count = 0;
		foreach ( (array) $nodes as $node ) {
			$count += 1 + $this->count_nodes( $node->children );
		}

		return $count;
	}

	/**
	 * Expected ASC shape of the fixture.
	 */
	protected function expected_asc_shape() {
		$i = $this->ids;

		return array(
			$i['c1'] => array(
				'depth'    => 1,
				'children' => array(
					$i['c2'] => array(
						'depth'    => 2,
						'children' => array(
							$i['c3'] => array( 'depth' => 3, 'children' => array() ),
						),
					),
					$i['c5'] => array( 'depth' => 2, 'children' => array() ),
				),
			),
			$i['c4'] => array( 'depth' => 1, 'children' => array() ),
		);
	}

	/**
	 * Default ASC order: the nesting, sibling order and depths of the fixture.
	 */
	public function test_asc_builds_expected_nesting() {
		$this->create_tree();

		$this->assertSame( $this->expected_asc_shape(), $this->shape( $this->get_tree() ) );
	}

	/**
	 * A DESC misc filter (the ticket's repro) gives the same tree, with siblings newest first.
	 */
	public function test_desc_order_gives_same_shape_in_fetch_order() {
		$this->create_tree();
		$i = $this->ids;

		$filter = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $filter );
		$tree = $this->get_tree();
		remove_filter( 'bp_activity_comments_get_misc_sql', $filter );

		$this->assertSame( $this->sorted_shape_of( $this->expected_asc_shape() ), $this->sorted_shape( $tree ) );

		// Fetch order is kept at every level.
		$this->assertSame( array( $i['c4'], $i['c1'] ), array_keys( $tree ) );
		$this->assertSame( array( $i['c5'], $i['c2'] ), array_keys( $tree[ $i['c1'] ]->children ) );
	}

	/**
	 * Any other order gives the same structure.
	 */
	public function test_shuffled_order_gives_same_shape() {
		$this->create_tree();
		$expected = $this->sorted_shape_of( $this->expected_asc_shape() );

		$orders = array( 'ORDER BY a.id DESC', 'ORDER BY RAND()', 'ORDER BY a.content ASC' );
		foreach ( $orders as $order ) {
			$filter = function () use ( $order ) {
				return $order;
			};
			add_filter( 'bp_activity_comments_get_misc_sql', $filter );
			$this->assertSame( $expected, $this->sorted_shape( $this->get_tree() ), $order );
			remove_filter( 'bp_activity_comments_get_misc_sql', $filter );
		}
	}

	/**
	 * A reply recorded in the same second as its parent nests under it, even when the
	 * reply is returned first.
	 */
	public function test_same_second_parent_and_reply_nest() {
		$this->create_tree();
		$i = $this->ids;

		$same = gmdate( 'Y-m-d H:i:s', strtotime( '2026-01-01 10:00:01' ) );
		$this->set_column( $i['c2'], 'date_recorded', $same );
		$this->set_column( $i['c3'], 'date_recorded', $same );

		// Default order: the id tie-breaker returns the parent first.
		$this->assertSame( $this->expected_asc_shape(), $this->shape( $this->get_tree() ) );

		// Ties broken the other way: the reply comes before its parent.
		$filter = function () {
			return 'ORDER BY a.date_recorded ASC, a.id DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $filter );
		$tree = $this->get_tree();
		remove_filter( 'bp_activity_comments_get_misc_sql', $filter );

		$this->assertSame( $this->sorted_shape_of( $this->expected_asc_shape() ), $this->sorted_shape( $tree ) );
	}

	/**
	 * The default ORDER BY has an id tie-breaker, and a misc filter still replaces the
	 * whole clause.
	 */
	public function test_order_by_tie_breaker_and_filter_replaces_clause() {
		$this->create_tree();

		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			if ( false !== strpos( $query, "a.type = 'activity_comment'" ) ) {
				$queries[] = $query;
			}

			return $query;
		};
		add_filter( 'query', $capture );

		$this->get_tree();
		$this->assertNotEmpty( $queries );
		$this->assertStringContainsString( 'ORDER BY a.date_recorded ASC, a.id ASC', end( $queries ) );

		$queries = array();
		$filter  = function ( $misc ) {
			return 'ORDER BY a.id DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $filter );
		$this->get_tree();
		remove_filter( 'bp_activity_comments_get_misc_sql', $filter );
		remove_filter( 'query', $capture );

		$this->assertNotEmpty( $queries );
		$this->assertStringContainsString( 'ORDER BY a.id DESC', end( $queries ) );
		$this->assertStringNotContainsString( 'date_recorded ASC', end( $queries ) );
	}

	/**
	 * Replies to a spam or missing comment go to the root and keep their own subtree.
	 */
	public function test_orphans_go_to_root() {
		global $wpdb;

		$this->create_tree();
		$i = $this->ids;

		$expected = array(
			$i['c2'] => array(
				'depth'    => 2,
				'children' => array(
					$i['c3'] => array( 'depth' => 3, 'children' => array() ),
				),
			),
			$i['c4'] => array( 'depth' => 1, 'children' => array() ),
			$i['c5'] => array( 'depth' => 2, 'children' => array() ),
		);

		// Spam parent.
		$this->set_column( $i['c1'], 'is_spam', 1 );
		$this->assertSame( $expected, $this->shape( $this->get_tree() ) );

		$filter = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $filter );
		$this->assertSame( $expected, $this->sorted_shape( $this->get_tree() ) );
		remove_filter( 'bp_activity_comments_get_misc_sql', $filter );

		// With spam included, c1 is back with its replies.
		$this->assertSame( $this->expected_asc_shape(), $this->shape( $this->get_tree( 'all' ) ) );

		// Missing parent: the row is gone, its replies stay.
		$this->set_column( $i['c1'], 'is_spam', 0 );
		$wpdb->delete( bboss()->activity->table_name, array( 'id' => $i['c1'] ) );
		wp_cache_delete( $i['c1'], 'bp_activity' );
		wp_cache_delete( $i['a'], 'bp_activity_comments' );

		$tree = $this->get_tree();
		$this->assertSame( array( $i['c2'], $i['c4'], $i['c5'] ), array_keys( $tree ) );
		$this->assertSame( array( $i['c3'] ), array_keys( $tree[ $i['c2'] ]->children ) );
	}

	/**
	 * A comment that is its own parent ends up at the root; the request does not hang
	 * and no comment is lost.
	 */
	public function test_self_parent_comment_does_not_hang() {
		$this->create_tree();
		$i = $this->ids;

		$this->set_column( $i['c4'], 'secondary_item_id', $i['c4'] );

		// Release looped forever here; fail fast instead of hanging the suite.
		set_time_limit( 20 );
		$tree = $this->get_tree();
		set_time_limit( 0 );

		$this->assertSame( $this->expected_asc_shape(), $this->shape( $tree ) );
		$this->assertSame( 5, $this->count_nodes( $tree ) );
	}

	/**
	 * Two comments that are each other's parent both go to the root, and their other
	 * replies still nest. Nothing hangs and nothing is lost.
	 */
	public function test_two_comment_cycle_does_not_hang() {
		$this->create_tree();
		$i = $this->ids;

		// c2 -> c3 -> c2.
		$this->set_column( $i['c2'], 'secondary_item_id', $i['c3'] );

		set_time_limit( 20 );
		$tree = $this->get_tree();
		set_time_limit( 0 );

		$this->assertSame( 5, $this->count_nodes( $tree ) );
		$this->assertSame(
			array(
				$i['c1'] => array(
					'depth'    => 1,
					'children' => array(
						$i['c5'] => array( 'depth' => 2, 'children' => array() ),
					),
				),
				$i['c2'] => array( 'depth' => 1, 'children' => array() ),
				$i['c3'] => array( 'depth' => 1, 'children' => array() ),
				$i['c4'] => array( 'depth' => 1, 'children' => array() ),
			),
			$this->shape( $tree )
		);
	}

	/**
	 * A loop that runs through a comment outside the result (here a spam one) does not
	 * hang the depth calculation either.
	 */
	public function test_cycle_through_excluded_parent_does_not_hang() {
		$this->create_tree();
		$i = $this->ids;

		// c2 -> c3 -> c2, and c2 is spam so only c3 is fetched.
		$this->set_column( $i['c2'], 'secondary_item_id', $i['c3'] );
		$this->set_column( $i['c2'], 'is_spam', 1 );

		set_time_limit( 20 );
		$tree = $this->get_tree();
		set_time_limit( 0 );

		$this->assertArrayHasKey( $i['c3'], $tree );
		$this->assertSame( 4, $this->count_nodes( $tree ) );
	}

	/**
	 * Trees cached by the old builder (a bare array under the activity id) are rebuilt,
	 * and the new entry carries the builder version.
	 */
	public function test_tree_cached_before_update_is_rebuilt() {
		$this->create_tree();
		$i = $this->ids;

		// What the old builder cached under a DESC filter: every comment at the root.
		$flat = array();
		foreach ( array( 'c5', 'c4', 'c3', 'c2', 'c1' ) as $key ) {
			$node           = new stdClass();
			$node->id       = $i[ $key ];
			$node->children = array();
			$node->depth    = 1;
			$flat[ $i[ $key ] ] = $node;
		}

		$bp                    = bboss();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $i['a'];
		$activity              = new BBoss_Activity_Activity( $i['a'] );

		wp_cache_set( $i['a'], $flat, 'bp_activity_comments' );
		$tree = BBoss_Activity_Activity::get_activity_comments( $i['a'], $activity->mptt_left, $activity->mptt_right );
		$this->assertSame( $this->expected_asc_shape(), $this->shape( $tree ) );

		$cached = wp_cache_get( $i['a'], 'bp_activity_comments' );
		$this->assertIsArray( $cached );
		$this->assertSame( BBoss_Activity_Activity::COMMENT_TREE_CACHE_VERSION, $cached['tree_version'] );
		$this->assertCount( 1, $cached['trees'] );
		$entry = reset( $cached['trees'] );
		$this->assertSame( $this->expected_asc_shape(), $this->shape( $entry['tree'] ) );

		// The next request is served from the new entry.
		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			if ( false !== strpos( $query, "a.type = 'activity_comment'" ) ) {
				$queries[] = $query;
			}

			return $query;
		};
		add_filter( 'query', $capture );
		$again = BBoss_Activity_Activity::get_activity_comments( $i['a'], $activity->mptt_left, $activity->mptt_right );
		remove_filter( 'query', $capture );

		$this->assertSame( array(), $queries, 'The versioned entry is a cache hit.' );
		$this->assertSame( $this->expected_asc_shape(), $this->shape( $again ) );

		// An old "no comments" marker is also rebuilt, not trusted.
		wp_cache_set( $i['a'], 'none', 'bp_activity_comments' );
		$tree = BBoss_Activity_Activity::get_activity_comments( $i['a'], $activity->mptt_left, $activity->mptt_right );
		$this->assertSame( 5, $this->count_nodes( $tree ) );
	}

	/**
	 * The paging direction follows the comment query unless the paging filter is set.
	 */
	public function test_comments_order_follows_misc_sql() {
		$this->assertSame( 'ASC', bboss_get_activity_comments_order() );

		$cases = array(
			'ORDER BY a.date_recorded DESC'           => 'DESC',
			'ORDER BY a.date_recorded desc, a.id ASC' => 'DESC',
			'ORDER BY a.date_recorded ASC, a.id DESC' => 'ASC',
			'ORDER BY a.id'                           => 'ASC',
			'ORDER BY RAND()'                         => 'ASC',
		);
		foreach ( $cases as $sql => $expected ) {
			$filter = function () use ( $sql ) {
				return $sql;
			};
			add_filter( 'bp_activity_comments_get_misc_sql', $filter );
			$this->assertSame( $expected, bboss_get_activity_comments_order(), $sql );
			remove_filter( 'bp_activity_comments_get_misc_sql', $filter );
		}
	}

	/**
	 * Data for the paging test: nouveau and ReadyLaunch handlers, with or without an
	 * explicit paging filter.
	 */
	public function data_load_more_handlers() {
		return array(
			'nouveau, misc filter only'             => array( 'nouveau', false ),
			'ReadyLaunch, misc filter only'         => array( 'readylaunch', false ),
			'nouveau, both filters set to DESC'     => array( 'nouveau', true ),
			'ReadyLaunch, both filters set to DESC' => array( 'readylaunch', true ),
		);
	}

	/**
	 * With only the misc filter set to DESC, "View more comments" pages through every
	 * top-level comment once, newest first.
	 *
	 * @dataProvider data_load_more_handlers
	 */
	public function test_load_more_paging_under_desc_returns_each_comment_once( $handler, $explicit_order ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$comments  = array();
		$base      = strtotime( '2026-01-01 10:00:00' );
		for ( $n = 1; $n <= 7; $n++ ) {
			$comments[ $n ] = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'top ' . $n ) );
			$this->set_column( $comments[ $n ], 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $n ) );
		}
		$newest_first = array_reverse( array_values( $comments ) );

		$misc = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		$page = function () {
			return 3;
		};
		$seen_default = array();
		$order        = function ( $value ) use ( &$seen_default ) {
			$seen_default[] = $value;

			return 'DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $misc );
		add_filter( 'bb_get_activity_comment_loading', $page );
		if ( $explicit_order ) {
			add_filter( 'bb_activity_recurse_comments_order_by', $order );
		}

		$loaded = array();
		$cursor = array();
		for ( $request = 0; $request < 6; $request++ ) {
			$items = $this->load_more( $handler, $u, $a, $cursor );
			if ( empty( $items ) ) {
				break;
			}
			foreach ( $items as $item ) {
				$loaded[] = $item['id'];
			}
			$last   = end( $items );
			$cursor = array(
				'last_comment_id'        => $last['id'],
				'last_comment_timestamp' => $last['timestamp'],
			);
			if ( count( $items ) < 3 ) {
				break;
			}
		}

		remove_filter( 'bp_activity_comments_get_misc_sql', $misc );
		remove_filter( 'bb_get_activity_comment_loading', $page );
		remove_filter( 'bb_activity_recurse_comments_order_by', $order );

		$this->assertSame( $newest_first, $loaded, 'Every comment once, newest first.' );
		if ( $explicit_order ) {
			$this->assertContains( 'DESC', $seen_default, 'The paging filter gets the query direction as its default.' );
		}
	}

	/**
	 * Data for the tie-breaker helper: clause, paging direction, expected clause.
	 */
	public function data_comments_order_tiebreaker() {
		return array(
			'DESC only'                  => array( 'ORDER BY a.date_recorded DESC', '', 'ORDER BY a.date_recorded DESC, a.id DESC' ),
			'ASC only'                   => array( 'ORDER BY a.date_recorded ASC', '', 'ORDER BY a.date_recorded ASC, a.id ASC' ),
			'no direction'               => array( 'ORDER BY a.date_recorded', '', 'ORDER BY a.date_recorded, a.id ASC' ),
			'paging direction wins'      => array( 'ORDER BY a.date_recorded DESC', 'ASC', 'ORDER BY a.date_recorded DESC, a.id ASC' ),
			'lowercase paging direction' => array( 'ORDER BY a.date_recorded', 'desc', 'ORDER BY a.date_recorded, a.id DESC' ),
			'invalid paging direction'   => array( 'ORDER BY a.date_recorded DESC', 'RAND', 'ORDER BY a.date_recorded DESC, a.id DESC' ),
			'lowercase clause'           => array( 'order by a.date_recorded desc', '', 'order by a.date_recorded desc, a.id DESC' ),
			'trailing semicolon'         => array( 'ORDER BY a.date_recorded DESC;', '', 'ORDER BY a.date_recorded DESC, a.id DESC' ),
			'with LIMIT'                 => array( 'ORDER BY a.date_recorded DESC LIMIT 20', '', 'ORDER BY a.date_recorded DESC, a.id DESC LIMIT 20' ),
			'multi-column, no id'        => array( 'ORDER BY a.date_recorded DESC, a.user_id ASC', '', 'ORDER BY a.date_recorded DESC, a.user_id ASC, a.id DESC' ),
			'item_id is not id'          => array( 'ORDER BY a.item_id DESC', '', 'ORDER BY a.item_id DESC, a.id DESC' ),
			'after GROUP BY'             => array( 'GROUP BY a.id ORDER BY a.date_recorded DESC', '', 'GROUP BY a.id ORDER BY a.date_recorded DESC, a.id DESC' ),
			'default clause unchanged'   => array( BBoss_Activity_Activity::COMMENTS_ORDER_SQL, 'DESC', BBoss_Activity_Activity::COMMENTS_ORDER_SQL ),
			'a.id already there'         => array( 'ORDER BY a.date_recorded DESC, a.id DESC', 'ASC', 'ORDER BY a.date_recorded DESC, a.id DESC' ),
			'id only'                    => array( 'ORDER BY a.id DESC', '', 'ORDER BY a.id DESC' ),
			'bare id'                    => array( 'ORDER BY a.date_recorded DESC, id', '', 'ORDER BY a.date_recorded DESC, id' ),
			'quoted id'                  => array( 'ORDER BY a.date_recorded DESC, `a`.`id` DESC', '', 'ORDER BY a.date_recorded DESC, `a`.`id` DESC' ),
			'no ORDER BY'                => array( 'GROUP BY a.id', 'DESC', 'GROUP BY a.id' ),
			'empty'                      => array( '', 'DESC', '' ),
		);
	}

	/**
	 * A filtered ORDER BY without an id column gets an `a.id` tie-breaker in the paging
	 * direction; anything else is left as it is.
	 *
	 * @dataProvider data_comments_order_tiebreaker
	 *
	 * @param string $misc      Filtered clause.
	 * @param string $direction Paging direction.
	 * @param string $expected  Expected clause.
	 */
	public function test_add_comments_order_tiebreaker( $misc, $direction, $expected ) {
		$this->assertSame( $expected, BBoss_Activity_Activity::bb_add_comments_order_tiebreaker( $misc, $direction ) );
	}

	/**
	 * Values that are not strings are returned unchanged.
	 */
	public function test_add_comments_order_tiebreaker_ignores_non_strings() {
		$this->assertNull( BBoss_Activity_Activity::bb_add_comments_order_tiebreaker( null, 'DESC' ) );
		$this->assertSame( array( 'x' ), BBoss_Activity_Activity::bb_add_comments_order_tiebreaker( array( 'x' ), 'DESC' ) );
	}

	/**
	 * The full-tree query gets the tie-breaker for a DESC-only clause (before a LIMIT in
	 * the clause), and same-second siblings come newest first. A clause that already sorts
	 * by id is sent as it is.
	 */
	public function test_full_tree_query_gets_tiebreaker() {
		$this->create_tree();

		// c1 and c4 are top-level siblings; put them in the same second.
		$this->set_column( $this->ids['c4'], 'date_recorded', gmdate( 'Y-m-d H:i:s', strtotime( '2026-01-01 10:00:01' ) ) );

		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			if ( false !== strpos( $query, "a.type = 'activity_comment'" ) ) {
				$queries[] = $query;
			}

			return $query;
		};
		add_filter( 'query', $capture );

		$cases = array(
			'ORDER BY a.date_recorded DESC LIMIT 100' => 'ORDER BY a.date_recorded DESC, a.id DESC LIMIT 100',
			'ORDER BY a.date_recorded DESC, a.id ASC' => 'ORDER BY a.date_recorded DESC, a.id ASC',
		);
		foreach ( $cases as $misc => $expected ) {
			$queries = array();
			$filter  = function () use ( $misc ) {
				return $misc;
			};
			add_filter( 'bp_activity_comments_get_misc_sql', $filter );
			$tree = $this->get_tree();
			remove_filter( 'bp_activity_comments_get_misc_sql', $filter );

			$this->assertNotEmpty( $queries, $misc );
			$this->assertStringContainsString( $expected, end( $queries ), $misc );
			$this->assertSame( 1, preg_match_all( '/,\s*a\.id\b/', end( $queries ) ), $misc );
			$this->assertSame( 5, $this->count_nodes( $tree ), $misc );
		}
		remove_filter( 'query', $capture );

		// The DESC-only clause: c4 (newer id) before c1 in the same second.
		$filter = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $filter );
		$tree = $this->get_tree();
		remove_filter( 'bp_activity_comments_get_misc_sql', $filter );

		$this->assertSame( array( $this->ids['c4'], $this->ids['c1'] ), array_map( 'intval', wp_list_pluck( array_values( $tree ), 'id' ) ) );
	}

	/**
	 * Data for the same-second paging test: handler, misc clause, seconds offset of each
	 * comment (in creation order), page size.
	 */
	public function data_same_second_paging() {
		$all_same = array_fill( 0, 7, 0 );
		$mixed    = array( 0, 0, 1, 2, 2, 2, 3, 4, 4 );
		$boundary = array( 0, 1, 2, 2, 3 );

		return array(
			'nouveau, DESC only, all in one second'     => array( 'nouveau', 'ORDER BY a.date_recorded DESC', $all_same, 3 ),
			'ReadyLaunch, DESC only, all in one second' => array( 'readylaunch', 'ORDER BY a.date_recorded DESC', $all_same, 3 ),
			'nouveau, DESC only, mixed seconds'         => array( 'nouveau', 'ORDER BY a.date_recorded DESC', $mixed, 3 ),
			'ReadyLaunch, DESC only, mixed seconds'     => array( 'readylaunch', 'ORDER BY a.date_recorded DESC', $mixed, 3 ),
			'nouveau, DESC only, pair on boundary'      => array( 'nouveau', 'ORDER BY a.date_recorded DESC', $boundary, 2 ),
			'ReadyLaunch, DESC only, pair on boundary'  => array( 'readylaunch', 'ORDER BY a.date_recorded DESC', $boundary, 2 ),
			'nouveau, ASC only, mixed seconds'          => array( 'nouveau', 'ORDER BY a.date_recorded ASC', $mixed, 3 ),
			'ReadyLaunch, ASC only, mixed seconds'      => array( 'readylaunch', 'ORDER BY a.date_recorded ASC', $mixed, 3 ),
			'nouveau, DESC with id, mixed seconds'      => array( 'nouveau', 'ORDER BY a.date_recorded DESC, a.id DESC', $mixed, 3 ),
			'nouveau, default, mixed seconds'           => array( 'nouveau', '', $mixed, 3 ),
			'ReadyLaunch, default, mixed seconds'       => array( 'readylaunch', '', $mixed, 3 ),
		);
	}

	/**
	 * Comments recorded in the same second page correctly with a filtered clause that has
	 * no id column: every top-level comment once, in (date, id) order of the clause.
	 *
	 * @dataProvider data_same_second_paging
	 *
	 * @param string $handler   'nouveau' or 'readylaunch'.
	 * @param string $misc_sql  Replacement ORDER BY clause, empty for the default.
	 * @param int[]  $seconds   Seconds offset of each comment, in creation order.
	 * @param int    $page_size Comments per request.
	 */
	public function test_same_second_paging_returns_each_comment_once( $handler, $misc_sql, $seconds, $page_size ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$rows      = array();
		$base      = strtotime( '2026-01-01 10:00:00' );
		foreach ( $seconds as $n => $offset ) {
			$id = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'top ' . $n ) );
			$this->set_column( $id, 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $offset ) );
			$rows[] = array( $base + $offset, $id );
		}

		$desc = false !== stripos( $misc_sql, 'DESC' );
		usort(
			$rows,
			function ( $x, $y ) use ( $desc ) {
				$cmp = ( $x[0] === $y[0] ) ? $x[1] - $y[1] : $x[0] - $y[0];

				return $desc ? -$cmp : $cmp;
			}
		);
		$expected = wp_list_pluck( $rows, 1 );

		$loaded = $this->load_all( $handler, $u, $a, $a, $misc_sql, $page_size, count( $seconds ) );

		$this->assertSame( $expected, $loaded, 'Every comment once, in the clause order.' );
	}

	/**
	 * "View more replies" under a comment pages its same-second replies correctly with a
	 * DESC-only clause.
	 *
	 * @dataProvider data_load_more_handler_names
	 *
	 * @param string $handler 'nouveau' or 'readylaunch'.
	 */
	public function test_same_second_reply_paging_returns_each_reply_once( $handler ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$base      = strtotime( '2026-01-01 10:00:00' );
		$parent    = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'parent' ) );
		$this->set_column( $parent, 'date_recorded', gmdate( 'Y-m-d H:i:s', $base ) );

		$replies = array();
		foreach ( array( 1, 1, 1, 1, 2, 2, 2 ) as $n => $offset ) {
			$id = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'parent_id' => $parent, 'content' => 'reply ' . $n ) );
			$this->set_column( $id, 'secondary_item_id', $parent );
			$this->set_column( $id, 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $offset ) );
			$replies[] = $id;
		}
		$expected = array_merge( array_reverse( array_slice( $replies, 4 ) ), array_reverse( array_slice( $replies, 0, 4 ) ) );

		$loaded = $this->load_all( $handler, $u, $a, $parent, 'ORDER BY a.date_recorded DESC', 3, count( $replies ) );

		$this->assertSame( $expected, $loaded, 'Every reply once, newest first.' );
	}

	/**
	 * Load-more handler names.
	 */
	public function data_load_more_handler_names() {
		return array(
			'nouveau'     => array( 'nouveau' ),
			'ReadyLaunch' => array( 'readylaunch' ),
		);
	}

	/**
	 * The REST cursor path (apply_limit + last_comment_*) pages same-second comments
	 * correctly with a DESC-only clause.
	 */
	public function test_rest_cursor_paging_with_desc_only_clause() {
		global $wp;

		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$base      = strtotime( '2026-01-01 10:00:00' );
		$rows      = array();
		foreach ( array( 0, 0, 1, 2, 2, 2, 3, 4, 4 ) as $n => $offset ) {
			$id = bboss_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'top ' . $n ) );
			$this->set_column( $id, 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $offset ) );
			$rows[ $id ] = $base + $offset;
		}
		$expected = array_keys( $rows );
		usort(
			$expected,
			function ( $x, $y ) use ( $rows ) {
				return ( $rows[ $x ] === $rows[ $y ] ) ? $y - $x : $rows[ $y ] - $rows[ $x ];
			}
		);

		$misc = function () {
			return 'ORDER BY a.date_recorded DESC';
		};
		$page = function () {
			return 3;
		};
		add_filter( 'bp_activity_comments_get_misc_sql', $misc );
		add_filter( 'bb_get_activity_comment_loading', $page );

		$query_vars                   = $wp->query_vars;
		$wp->query_vars['rest_route'] = '/buddyboss/v1/activity';
		$get                          = $_GET;

		$activity = new BBoss_Activity_Activity( $a );
		$loaded   = array();
		$_GET     = array( 'apply_limit' => 1 );
		for ( $request = 0; $request < 10; $request++ ) {
			$comments = BBoss_Activity_Activity::get_activity_comments( $a, $activity->mptt_left, $activity->mptt_right, 'ham_only', $a, true );
			if ( empty( $comments ) ) {
				break;
			}
			foreach ( $comments as $comment ) {
				$loaded[] = (int) $comment->id;
			}
			$last = end( $comments );
			$_GET = array(
				'apply_limit'            => 1,
				'last_comment_id'        => (int) $last->id,
				'last_comment_timestamp' => $last->date_recorded,
			);
			if ( count( $comments ) < 3 ) {
				break;
			}
		}

		$_GET           = $get;
		$wp->query_vars = $query_vars;
		remove_filter( 'bp_activity_comments_get_misc_sql', $misc );
		remove_filter( 'bb_get_activity_comment_loading', $page );

		$this->assertSame( $expected, $loaded, 'Every comment once, newest first.' );
	}

	/**
	 * Data for the non-monotonic id paging tests: handler and ORDER BY clause.
	 */
	public function data_non_monotonic_paging() {
		return array(
			'nouveau, default (oldest first)'     => array( 'nouveau', '' ),
			'ReadyLaunch, default (oldest first)' => array( 'readylaunch', '' ),
			'nouveau, newest first'               => array( 'nouveau', 'ORDER BY a.date_recorded DESC' ),
			'ReadyLaunch, newest first'           => array( 'readylaunch', 'ORDER BY a.date_recorded DESC' ),
			'nouveau, newest first with id'       => array( 'nouveau', 'ORDER BY a.date_recorded DESC, a.id DESC' ),
		);
	}

	/**
	 * Create top-level comments (or replies) whose IDs are not in date order, with
	 * same-second ties, and return them in the expected list order.
	 *
	 * @param int    $u         Author.
	 * @param int    $a         Root activity.
	 * @param int    $parent_id Parent comment, 0 for top-level comments.
	 * @param int[]  $seconds   Seconds offset of each comment, in creation (ID) order.
	 * @param string $misc_sql  ORDER BY clause, empty for the default.
	 *
	 * @return int[] IDs in (date, ID) order of the clause.
	 */
	protected function create_unordered_comments( $u, $a, $parent_id, $seconds, $misc_sql ) {
		$base = strtotime( '2026-01-01 10:00:00' );
		$rows = array();
		foreach ( $seconds as $n => $offset ) {
			$args = array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'comment ' . $n,
			);
			if ( $parent_id ) {
				$args['parent_id'] = $parent_id;
			}
			$id = bboss_activity_new_comment( $args );
			if ( $parent_id ) {
				$this->set_column( $id, 'secondary_item_id', $parent_id );
			}
			$this->set_column( $id, 'date_recorded', gmdate( 'Y-m-d H:i:s', $base + $offset ) );
			$rows[] = array( $base + $offset, $id );
		}

		$desc = false !== stripos( $misc_sql, 'DESC' );
		usort(
			$rows,
			function ( $x, $y ) use ( $desc ) {
				$cmp = ( $x[0] === $y[0] ) ? $x[1] - $y[1] : $x[0] - $y[0];

				return $desc ? -$cmp : $cmp;
			}
		);

		return wp_list_pluck( $rows, 1 );
	}

	/**
	 * A comment with a lower ID but a newer date (imported, back-dated or redated comments)
	 * and comments recorded in the same second are each listed once, in order, by "View
	 * more comments", both directions. The ID-first cursor listed some of them again.
	 *
	 * @dataProvider data_non_monotonic_paging
	 *
	 * @param string $handler  'nouveau' or 'readylaunch'.
	 * @param string $misc_sql Replacement ORDER BY clause, empty for the default.
	 */
	public function test_non_monotonic_ids_page_each_comment_once( $handler, $misc_sql ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$expected  = $this->create_unordered_comments( $u, $a, 0, array( 5, 0, 3, 3, 1, 6, 2, 3, 0 ), $misc_sql );

		$loaded = $this->load_all( $handler, $u, $a, $a, $misc_sql, 3, count( $expected ) );

		$this->assertSame( $expected, $loaded, 'Every comment once, in (date, id) order.' );
	}

	/**
	 * "View more replies" lists replies whose IDs are not in date order once each.
	 *
	 * @dataProvider data_non_monotonic_paging
	 *
	 * @param string $handler  'nouveau' or 'readylaunch'.
	 * @param string $misc_sql Replacement ORDER BY clause, empty for the default.
	 */
	public function test_non_monotonic_reply_paging_returns_each_reply_once( $handler, $misc_sql ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$parent    = bboss_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => 'parent',
			)
		);
		$this->set_column( $parent, 'date_recorded', '2026-01-01 09:00:00' );

		$expected = $this->create_unordered_comments( $u, $a, $parent, array( 4, 1, 1, 3, 0, 2, 1 ), $misc_sql );

		$loaded = $this->load_all( $handler, $u, $a, $parent, $misc_sql, 3, count( $expected ) );

		$this->assertSame( $expected, $loaded, 'Every reply once, in (date, id) order.' );
	}

	/**
	 * Data for the REST cursor tests: ORDER BY clause and the timestamp the client sends.
	 */
	public function data_rest_cursor() {
		return array(
			'oldest first, recorded date'       => array( '', 'recorded' ),
			'newest first, recorded date'       => array( 'ORDER BY a.date_recorded DESC', 'recorded' ),
			'oldest first, later (edited) date' => array( '', 'edited' ),
			'newest first, later (edited) date' => array( 'ORDER BY a.date_recorded DESC', 'edited' ),
			'newest first, Unix timestamp'      => array( 'ORDER BY a.date_recorded DESC', 'unix' ),
			'oldest first, no timestamp'        => array( '', 'none' ),
		);
	}

	/**
	 * The REST/App cursor lists comments whose IDs are not in date order once each, whatever
	 * timestamp the client sends: the cursor's date is read on the server.
	 *
	 * @dataProvider data_rest_cursor
	 *
	 * @param string $misc_sql  Replacement ORDER BY clause, empty for the default.
	 * @param string $timestamp What the client sends as last_comment_timestamp.
	 */
	public function test_rest_cursor_with_non_monotonic_ids( $misc_sql, $timestamp ) {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$expected  = $this->create_unordered_comments( $u, $a, 0, array( 5, 0, 3, 3, 1, 6, 2, 3, 0 ), $misc_sql );

		$client_timestamp = function ( $comment ) use ( $timestamp ) {
			switch ( $timestamp ) {
				case 'edited':
					// The REST `date` of an edited comment is its edit time.
					return mysql_to_rfc3339( gmdate( 'Y-m-d H:i:s', strtotime( $comment->date_recorded ) + DAY_IN_SECONDS ) );
				case 'unix':
					return (string) strtotime( $comment->date_recorded );
				case 'none':
					return '';
			}

			return $comment->date_recorded;
		};

		$loaded = $this->rest_page_all( $a, $misc_sql, 3, count( $expected ), $client_timestamp );

		$this->assertSame( $expected, $loaded, 'Every comment once, in (date, id) order.' );
	}

	/**
	 * When the cursor comment was deleted, the next page starts after the timestamp the
	 * client sent (as GMT) and no comment is lost.
	 */
	public function test_rest_cursor_after_deleted_comment_uses_client_timestamp() {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $u,
			)
		);

		$this->ids = array( 'a' => $a );
		$expected  = $this->create_unordered_comments( $u, $a, 0, array( 5, 0, 3, 3, 1, 6, 2, 3, 0 ), '' );

		$first = $this->rest_page( $a, '', 3, array() );
		$this->assertSame( array_slice( $expected, 0, 3 ), wp_list_pluck( $first, 'id' ) );

		$last = end( $first );
		bboss_activity_delete_comment( $a, $last->id );

		$second = $this->rest_page(
			$a,
			'',
			3,
			array(
				'last_comment_id'        => (int) $last->id,
				'last_comment_timestamp' => (string) strtotime( $last->date_recorded ),
			)
		);

		$this->assertSame( array_slice( $expected, 3, 3 ), array_map( 'intval', wp_list_pluck( $second, 'id' ) ) );
	}

	/**
	 * Read one REST cursor page of top-level comments.
	 *
	 * @param int    $a         Root activity.
	 * @param string $misc_sql  Replacement ORDER BY clause, empty for the default.
	 * @param int    $page_size Comments per page.
	 * @param array  $cursor    Cursor query args.
	 *
	 * @return object[]
	 */
	protected function rest_page( $a, $misc_sql, $page_size, $cursor ) {
		global $wp;

		$misc = function () use ( $misc_sql ) {
			return $misc_sql;
		};
		$page = function () use ( $page_size ) {
			return $page_size;
		};
		if ( '' !== $misc_sql ) {
			add_filter( 'bp_activity_comments_get_misc_sql', $misc );
		}
		add_filter( 'bb_get_activity_comment_loading', $page );

		$query_vars                   = $wp->query_vars;
		$wp->query_vars['rest_route'] = '/buddyboss/v1/activity';
		$get                          = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$_GET                         = array_merge( array( 'apply_limit' => 1 ), $cursor );

		$activity = new BBoss_Activity_Activity( $a );
		$comments = BBoss_Activity_Activity::get_activity_comments( $a, $activity->mptt_left, $activity->mptt_right, 'ham_only', $a, true );

		$_GET           = $get;
		$wp->query_vars = $query_vars;
		remove_filter( 'bp_activity_comments_get_misc_sql', $misc );
		remove_filter( 'bb_get_activity_comment_loading', $page );

		return array_values( (array) $comments );
	}

	/**
	 * Page through the REST cursor until it runs out.
	 *
	 * @param int      $a                Root activity.
	 * @param string   $misc_sql         Replacement ORDER BY clause, empty for the default.
	 * @param int      $page_size        Comments per page.
	 * @param int      $total            Number of comments, bounds the requests.
	 * @param callable $client_timestamp Timestamp the client sends for a comment.
	 *
	 * @return int[]
	 */
	protected function rest_page_all( $a, $misc_sql, $page_size, $total, $client_timestamp ) {
		$loaded = array();
		$cursor = array();
		for ( $request = 0; $request <= $total; $request++ ) {
			$comments = $this->rest_page( $a, $misc_sql, $page_size, $cursor );
			if ( empty( $comments ) ) {
				break;
			}
			foreach ( $comments as $comment ) {
				$loaded[] = (int) $comment->id;
			}
			$last   = end( $comments );
			$cursor = array(
				'last_comment_id'        => (int) $last->id,
				'last_comment_timestamp' => $client_timestamp( $last ),
			);
			if ( count( $comments ) < $page_size ) {
				break;
			}
		}

		return $loaded;
	}

	/**
	 * Page through a load-more handler until it runs out and return the rendered ids.
	 *
	 * @param string $handler   'nouveau' or 'readylaunch'.
	 * @param int    $user_id   Viewer.
	 * @param int    $activity  Root activity id.
	 * @param int    $parent_id Activity or comment whose children are paged.
	 * @param string $misc_sql  Replacement ORDER BY clause, empty for the default.
	 * @param int    $page_size Comments per request.
	 * @param int    $total     Number of children, bounds the requests.
	 *
	 * @return int[]
	 */
	protected function load_all( $handler, $user_id, $activity, $parent_id, $misc_sql, $page_size, $total ) {
		$misc = function () use ( $misc_sql ) {
			return $misc_sql;
		};
		$page = function () use ( $page_size ) {
			return $page_size;
		};
		if ( '' !== $misc_sql ) {
			add_filter( 'bp_activity_comments_get_misc_sql', $misc );
		}
		add_filter( 'bb_get_activity_comment_loading', $page );

		$loaded = array();
		$cursor = array();
		for ( $request = 0; $request <= $total; $request++ ) {
			$items = $this->load_more( $handler, $user_id, $activity, $cursor, $parent_id );
			if ( empty( $items ) ) {
				break;
			}
			foreach ( $items as $item ) {
				$loaded[] = $item['id'];
			}
			$last   = end( $items );
			$cursor = array(
				'last_comment_id'        => $last['id'],
				'last_comment_timestamp' => $last['timestamp'],
			);
			if ( count( $items ) < $page_size ) {
				break;
			}
		}

		remove_filter( 'bp_activity_comments_get_misc_sql', $misc );
		remove_filter( 'bb_get_activity_comment_loading', $page );

		return $loaded;
	}

	/**
	 * Call a load-more handler and return the comments it rendered.
	 *
	 * @param string $handler     'nouveau' or 'readylaunch'.
	 * @param int    $user_id     Viewer.
	 * @param int    $activity_id Root activity id.
	 * @param array  $cursor      'last_comment_id' and 'last_comment_timestamp', or empty.
	 * @param int    $parent_id   Optional. Activity or comment whose children are loaded.
	 *                            Default the root activity.
	 *
	 * @return array[] Each with 'id' and 'timestamp', in render order.
	 */
	protected function load_more( $handler, $user_id, $activity_id, $cursor, $parent_id = 0 ) {
		self::set_current_user( $user_id );

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		error_reporting( $this->error_level & ~E_WARNING );

		$_POST    = array_merge(
			array(
				'nonce'             => wp_create_nonce( 'bp_nouveau_activity' ),
				'activity_id'       => $activity_id,
				'parent_comment_id' => $parent_id ? $parent_id : $activity_id,
			),
			$cursor
		);
		$_REQUEST = $_POST;

		$method                    = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : null;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$this->last_response = '';
		ob_start();
		try {
			if ( 'readylaunch' === $handler ) {
				BBoss_Activity_Readylaunch::instance()->bb_rl_activity_loadmore_comments();
			} else {
				if ( ! function_exists( 'bboss_nouveau_ajax_activity_load_more_comments' ) ) {
					require_once bboss()->plugin_dir . 'bboss-templates/bboss-nouveau/includes/activity/ajax.php';
				}
				bboss_nouveau_ajax_activity_load_more_comments();
			}
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			unset( $e );
		}
		if ( ob_get_level() > 0 && '' === $this->last_response ) {
			$this->last_response = ob_get_clean();
		}

		$_SERVER['REQUEST_METHOD'] = $method;
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		error_reporting( $this->error_level );

		$response = json_decode( $this->last_response, true );
		if ( empty( $response['success'] ) || empty( $response['data']['comments'] ) ) {
			return array();
		}

		preg_match_all( '/data-bp-activity-comment-id="(\d+)" data-bp-timestamp="([^"]*)"/', $response['data']['comments'], $matches, PREG_SET_ORDER );

		$items = array();
		foreach ( $matches as $match ) {
			$items[] = array(
				'id'        => (int) $match[1],
				'timestamp' => $match[2],
			);
		}

		return $items;
	}

	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	public function die_handler( $message ) {
		$this->last_response .= ob_get_clean();
		throw new WPAjaxDieContinueException( is_scalar( $message ) ? (string) $message : '' );
	}

	/**
	 * sorted_shape() for an already reduced shape.
	 */
	protected function sorted_shape_of( $shape ) {
		$this->ksort_recursive( $shape );

		return $shape;
	}
}
