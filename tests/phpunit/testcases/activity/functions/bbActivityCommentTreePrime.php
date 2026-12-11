<?php
/**
 * Building an activity comment tree loads the comment rows and their meta in bulk
 * (PROD-10346), with the Moderation component active or not, and without changing
 * which comments are returned.
 *
 * @group activity
 * @group get_activity_comments
 * @group PROD-10346
 */
class BB_Tests_Activity_Comment_Tree_Prime extends BP_UnitTestCase {

	/**
	 * Values of the BP globals changed for the single-activity context.
	 *
	 * @var array
	 */
	protected $bp_backup = array();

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

	public function set_up() {
		parent::set_up();

		$bp              = bboss();
		$this->bp_backup = array(
			'current_component' => $bp->current_component,
			'current_action'    => $bp->current_action,
		);
	}

	public function tear_down() {
		global $wp_filter;

		remove_filter( 'query', array( $this, 'capture' ) );

		foreach ( $this->removed_hooks as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$this->removed_hooks = array();

		$bp                    = bboss();
		$bp->current_component = $this->bp_backup['current_component'];
		$bp->current_action    = $this->bp_backup['current_action'];

		parent::tear_down();
	}

	/**
	 * Query filter callback: record the query.
	 *
	 * @param string $query SQL.
	 *
	 * @return string
	 */
	public function capture( $query ) {
		$this->queries[] = $query;

		return $query;
	}

	/**
	 * Run a callback and return the queries it ran.
	 *
	 * @param callable $callback Callback.
	 *
	 * @return string[]
	 */
	protected function queries_of( $callback ) {
		$this->queries = array();
		add_filter( 'query', array( $this, 'capture' ) );
		$callback();
		remove_filter( 'query', array( $this, 'capture' ) );

		return $this->queries;
	}

	/**
	 * Queries that load a single activity row, as populate() does.
	 *
	 * @param string[] $queries SQL.
	 *
	 * @return int[] Loaded activity ids.
	 */
	protected function single_row_loads( $queries ) {
		$table = bboss()->activity->table_name;
		$ids   = array();
		foreach ( $queries as $query ) {
			if ( preg_match( '/^SELECT \* FROM ' . preg_quote( $table, '/' ) . ' WHERE id = (\d+)$/', trim( $query ), $m ) ) {
				$ids[] = (int) $m[1];
			}
		}

		return $ids;
	}

	/**
	 * Take the Moderation component's comment filters off, as when the component is inactive
	 * (its classes are then never loaded, so none of these hooks has a callback).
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
	 * Create an activity with `$top` top-level comments, each with a reply and a reply to that.
	 *
	 * @param int   $top     Number of top-level comments.
	 * @param int[] $authors Comment authors, used in turn. Default: one new user.
	 * @param int   $owner   Activity author. Default: the first author.
	 *
	 * @return array {
	 *     @type int   $a   Activity id.
	 *     @type int[] $ids Comment ids in creation order.
	 *     @type array $by  Comment ids by author id.
	 * }
	 */
	protected function create_thread( $top, $authors = array(), $owner = 0 ) {
		if ( empty( $authors ) ) {
			$authors = array( self::factory()->user->create() );
		}
		if ( empty( $owner ) ) {
			$owner = $authors[0];
		}

		$a   = self::factory()->activity->create(
			array(
				'type'    => 'activity_update',
				'user_id' => $owner,
			)
		);
		$ids = array();
		$by  = array();
		$k   = 0;
		for ( $i = 0; $i < $top; $i++ ) {
			$parent = $a;
			foreach ( array( 'top', 'reply', 'reply2' ) as $level ) {
				$user = $authors[ $k % count( $authors ) ];
				++$k;
				$id = bboss_activity_new_comment(
					array(
						'user_id'     => $user,
						'activity_id' => $a,
						'parent_id'   => $parent,
						'content'     => "$level $i",
					)
				);

				$ids[]         = $id;
				$by[ $user ][] = $id;
				$parent        = $id;
			}
		}

		return compact( 'a', 'ids', 'by' );
	}

	/**
	 * Drop every cache the tree build reads, as on a fresh request without a persistent cache.
	 *
	 * @param int   $a   Activity id.
	 * @param int[] $ids Comment ids.
	 */
	protected function drop_caches( $a, $ids ) {
		foreach ( array_merge( array( $a ), $ids ) as $id ) {
			wp_cache_delete( $id, 'bp_activity' );
			wp_cache_delete( $id, 'activity_meta' );
		}
		wp_cache_delete( $a, 'bp_activity_comments' );
	}

	/**
	 * Build the full tree as the single-activity page does, from cold caches.
	 *
	 * @param int $a Activity id.
	 *
	 * @return array
	 */
	protected function single_tree( $a ) {
		$bp                    = bboss();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $a;
		$this->assertTrue( bboss_is_single_activity() );

		$activity = new BBoss_Activity_Activity( $a );

		return BBoss_Activity_Activity::get_activity_comments( $a, $activity->mptt_left, $activity->mptt_right, 'ham_only', $a );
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
	 * The primed row is the raw table row, the same value populate() stores.
	 */
	public function test_prime_activity_cache_stores_the_populate_row() {
		global $wpdb;

		$thread = $this->create_thread( 1 );
		$id     = $thread['ids'][1];
		$table  = bboss()->activity->table_name;

		wp_cache_delete( $id, 'bp_activity' );
		$expected = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		BBoss_Activity_Activity::bb_prime_activity_cache( array( $id ) );
		$this->assertEquals( $expected, wp_cache_get( $id, 'bp_activity' ) );

		// populate() now reads it from the cache and builds the same object.
		$queries = $this->queries_of(
			function () use ( $id, &$primed ) {
				$primed = new BBoss_Activity_Activity( $id );
			}
		);
		$this->assertSame( array(), $this->single_row_loads( $queries ) );

		wp_cache_delete( $id, 'bp_activity' );
		$this->assertEquals( new BBoss_Activity_Activity( $id ), $primed );
	}

	/**
	 * Cached, duplicate, empty and missing ids do not cause a query or a cache entry.
	 */
	public function test_prime_activity_cache_skips_cached_and_invalid_ids() {
		$thread = $this->create_thread( 1 );
		$c1     = $thread['ids'][0];
		$c2     = $thread['ids'][1];

		new BBoss_Activity_Activity( $c1 ); // Cached by populate().

		$queries = $this->queries_of(
			function () use ( $c1 ) {
				BBoss_Activity_Activity::bb_prime_activity_cache( array( $c1, (string) $c1, 0, '', null ) );
				BBoss_Activity_Activity::bb_prime_activity_cache( array() );
				BBoss_Activity_Activity::bb_prime_activity_cache( false );
			}
		);
		$this->assertSame( array(), $queries );

		wp_cache_delete( $c2, 'bp_activity' );
		$missing = 999999999;
		$queries = $this->queries_of(
			function () use ( $c1, $c2, $missing ) {
				BBoss_Activity_Activity::bb_prime_activity_cache( array( $c1, $c2, $c2, $missing ) );
			}
		);
		$this->assertCount( 1, $queries );
		$this->assertStringContainsString( "WHERE id IN ({$c2},{$missing})", $queries[0] );
		$this->assertNotFalse( wp_cache_get( $c2, 'bp_activity' ) );
		$this->assertFalse( wp_cache_get( $missing, 'bp_activity' ) );
	}

	/**
	 * A cold tree build loads no comment row one at a time, and its query count does not
	 * grow with the number of comments.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_tree_build_query_count_does_not_grow_with_comments( $moderation ) {
		if ( $moderation && ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$counts = array();
		foreach ( array( 3, 9 ) as $top ) {
			$thread = $this->create_thread( $top, array( self::factory()->user->create(), self::factory()->user->create() ) );
			$this->drop_caches( $thread['a'], $thread['ids'] );

			$tree    = null;
			$queries = $this->queries_of(
				function () use ( $thread, &$tree ) {
					$tree = $this->single_tree( $thread['a'] );
				}
			);

			$this->assertCount( 3 * $top, $this->flat_ids( $tree ) );
			$this->assertSame( array(), array_values( array_intersect( $this->single_row_loads( $queries ), $thread['ids'] ) ), 'A comment row was loaded on its own.' );
			$counts[ $top ] = count( $queries );
		}

		$this->assertSame( $counts[3], $counts[9], 'The tree build runs more queries for more comments.' );
	}

	/**
	 * After a tree build, reading the meta of any comment runs no query.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_tree_build_primes_comment_meta( $moderation ) {
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$thread = $this->create_thread( 4 );
		bboss_activity_update_meta( $thread['ids'][4], 'probe', 'kept' );
		$this->drop_caches( $thread['a'], $thread['ids'] );

		$this->single_tree( $thread['a'] );

		$values  = array();
		$queries = $this->queries_of(
			function () use ( $thread, &$values ) {
				foreach ( $thread['ids'] as $id ) {
					$values[ $id ] = bboss_activity_get_meta( $id, 'probe', true );
				}
			}
		);
		$this->assertSame( array(), $queries );
		$this->assertSame( 'kept', $values[ $thread['ids'][4] ] );
		$this->assertSame( '', $values[ $thread['ids'][0] ] );
	}

	/**
	 * "View more comments" (one level, not the single-activity page) also loads no comment
	 * row on its own.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_load_more_page_loads_no_row_on_its_own( $moderation ) {
		if ( $moderation && ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$thread = $this->create_thread( 6, array( self::factory()->user->create(), self::factory()->user->create() ) );
		$this->drop_caches( $thread['a'], $thread['ids'] );
		$this->assertFalse( bboss_is_single_activity() );

		$tree    = null;
		$queries = $this->queries_of(
			function () use ( $thread, &$tree ) {
				$activity = new BBoss_Activity_Activity( $thread['a'] );
				$tree     = BBoss_Activity_Activity::get_activity_comments( $thread['a'], $activity->mptt_left, $activity->mptt_right, 'ham_only', $thread['a'], true, array( 'limit' => 4 ) );
			}
		);

		$this->assertCount( 5, $tree, 'The page holds the limit plus one (the "View more" probe).' );
		$this->assertSame( array(), array_values( array_intersect( $this->single_row_loads( $queries ), $thread['ids'] ) ), 'A comment row was loaded on its own.' );
	}

	/**
	 * Comments of a blocked member and of a suspended member stay out of the tree, and a
	 * hidden comment stays in it for the blocked-comment template, the same as before the
	 * bulk loading.
	 */
	public function test_blocked_suspended_and_hidden_comments_stay_hidden() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		update_option( 'bpm_blocking_member_blocking', 1 );
		update_option(
			'bpm_reporting_content_reporting',
			array(
				'activity'         => 1,
				'activity_comment' => 1,
			)
		);

		$viewer    = self::factory()->user->create();
		$owner     = self::factory()->user->create();
		$blocked   = self::factory()->user->create();
		$suspended = self::factory()->user->create();
		$thread    = $this->create_thread( 3, array( $owner, $blocked, $suspended ), $owner );

		// The viewer blocks one member.
		self::set_current_user( $viewer );
		bboss_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BBoss_Moderation_Members::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertTrue( bboss_moderation_is_user_blocked( $blocked ) );

		// An admin suspends another member and hides one comment. The suspend rows of their
		// content are written by a background job in production; write them directly here.
		BBoss_Suspend_Member::suspend_user( $suspended );
		foreach ( $thread['by'][ $suspended ] as $id ) {
			BBoss_Core_Suspend::add_suspend(
				array(
					'item_id'        => $id,
					'item_type'      => BBoss_Suspend_Activity_Comment::$type,
					'user_suspended' => 1,
				)
			);
		}
		$hidden = $thread['by'][ $owner ][1];
		BBoss_Core_Suspend::add_suspend(
			array(
				'item_id'       => $hidden,
				'item_type'     => BBoss_Suspend_Activity_Comment::$type,
				'hide_sitewide' => 1,
			)
		);

		$this->drop_caches( $thread['a'], $thread['ids'] );
		$ids = $this->flat_ids( $this->single_tree( $thread['a'] ) );

		$this->assertContains( $thread['by'][ $owner ][0], $ids, 'A visible comment is missing.' );
		$this->assertSame( array(), array_values( array_intersect( $ids, $thread['by'][ $blocked ] ) ), 'A blocked member comment is shown.' );
		$this->assertSame( array(), array_values( array_intersect( $ids, $thread['by'][ $suspended ] ) ), 'A suspended member comment is shown.' );

		// A hidden comment stays in the tree; rendering swaps it for the blocked-comment
		// template (BP_Moderation_Activity_Comment::locate_blocked_template()).
		$this->assertContains( $hidden, $ids );
		$this->assertTrue( bboss_moderation_is_content_hidden( $hidden, BBoss_Suspend_Activity_Comment::$type ) );

		BBoss_Suspend_Member::unsuspend_user( $suspended );
	}

	/**
	 * The tree is the same whether the rows were in the object cache before the build or not.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_tree_is_the_same_with_warm_or_cold_rows( $moderation ) {
		if ( ! $moderation ) {
			$this->without_moderation();
		}

		$thread = $this->create_thread( 4, array( self::factory()->user->create(), self::factory()->user->create() ) );

		$this->drop_caches( $thread['a'], $thread['ids'] );
		$cold = $this->single_tree( $thread['a'] );

		wp_cache_delete( $thread['a'], 'bp_activity_comments' );
		foreach ( $thread['ids'] as $id ) {
			new BBoss_Activity_Activity( $id ); // Rows cached one by one, as before the bulk loading.
		}
		$warm = $this->single_tree( $thread['a'] );

		$this->assertSame( $this->flat_ids( $cold ), $this->flat_ids( $warm ) );
		$this->assertEquals( $cold, $warm );
	}
}
