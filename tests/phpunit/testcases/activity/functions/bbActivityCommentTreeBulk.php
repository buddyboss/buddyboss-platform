<?php
/**
 * Per-comment lookups made while a comment tree is rendered are loaded in bulk (PROD-10346).
 *
 * - Child counts (`has-child-comments` class, ReadyLaunch replies count, REST child counts)
 *   of the comments loaded together are counted in one query, with the same result as the
 *   per-comment count query, including spam, suspended and blocked comments.
 * - The suspended state of the rendered comments is read from the database in one query.
 * - The viewer's reactions, the reaction counts and the reaction summaries of the rendered
 *   comments are read in bulk, with the same result as the per-comment queries.
 *
 * @group activity
 * @group get_activity_comments
 * @group PROD-10346
 */
class BB_Tests_Activity_Comment_Tree_Bulk extends BP_UnitTestCase {

	/**
	 * Fixture ids.
	 *
	 * Fixture tree (author in brackets):
	 *     a ─┬─ c1 [u] ─┬─ c2 [u, spam] ── c3 [m]
	 *        │          ├─ c4 [b] ── c5 [u]
	 *        │          └─ c6 [h, hidden] ── c7 [m]
	 *        ├─ c8 [m] ── c9 [u] ── c10 [m]
	 *        └─ c11 [u]
	 *
	 * @var int[]
	 */
	protected $ids = array();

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
	 * Saved BP globals.
	 *
	 * @var array
	 */
	protected $bp_backup = array();

	/**
	 * Hooks the Moderation component uses to filter the comment queries and templates.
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
	 * Reset the request state the code under test keeps.
	 */
	public function set_up() {
		parent::set_up();

		$bp              = bboss();
		$this->bp_backup = array(
			'current_component' => $bp->current_component,
			'current_action'    => $bp->current_action,
		);

		BBoss_Activity_Activity::bb_reset_loaded_comments();
		if ( class_exists( 'BBoss_Core_Suspend' ) ) {
			BBoss_Core_Suspend::bb_reset_request_suspended_content();
		}
		if ( function_exists( 'bboss_load_reaction' ) && bboss_load_reaction() ) {
			bboss_load_reaction()->bb_reset_primed_activity_comment_reactions();
		}
	}

	/**
	 * Restore the globals and hooks the tests changed.
	 */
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

		BBoss_Activity_Activity::bb_reset_loaded_comments();
		if ( class_exists( 'BBoss_Core_Suspend' ) ) {
			BBoss_Core_Suspend::bb_reset_request_suspended_content();
		}
		if ( function_exists( 'bboss_load_reaction' ) && bboss_load_reaction() ) {
			bboss_load_reaction()->bb_reset_primed_activity_comment_reactions();
		}

		parent::tear_down();
	}

	/**
	 * Query filter callback: record every query.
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
	 * Skip without the Moderation component, or take its filters off.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 */
	protected function moderation_state( $moderation ) {
		if ( $moderation && ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}
		if ( ! $moderation ) {
			$this->without_moderation();
		}
	}

	/**
	 * Add a comment.
	 *
	 * @param int    $user_id   Author.
	 * @param int    $parent_id Parent comment, 0 for a top-level comment.
	 * @param string $content   Content.
	 *
	 * @return int
	 */
	protected function comment( $user_id, $parent_id, $content ) {
		$args = array(
			'user_id'     => $user_id,
			'activity_id' => $this->ids['a'],
			'content'     => $content,
		);
		if ( $parent_id ) {
			$args['parent_id'] = $parent_id;
		}

		return bboss_activity_new_comment( $args );
	}

	/**
	 * Create the fixture tree, with a spam comment, a hidden comment and a blocked member.
	 *
	 * @param bool $moderation Whether to add the moderation states.
	 */
	protected function create_tree( $moderation ) {
		global $wpdb;

		$u = self::factory()->user->create();
		$m = self::factory()->user->create();
		$b = self::factory()->user->create();
		$h = self::factory()->user->create();
		$v = self::factory()->user->create();

		$this->ids = array(
			'u' => $u,
			'm' => $m,
			'b' => $b,
			'h' => $h,
			'v' => $v,
			'a' => self::factory()->activity->create(
				array(
					'type'    => 'activity_update',
					'user_id' => $u,
				)
			),
		);

		$this->ids['c1']  = $this->comment( $u, 0, 'c1' );
		$this->ids['c2']  = $this->comment( $u, $this->ids['c1'], 'c2' );
		$this->ids['c3']  = $this->comment( $m, $this->ids['c2'], 'c3' );
		$this->ids['c4']  = $this->comment( $b, $this->ids['c1'], 'c4' );
		$this->ids['c5']  = $this->comment( $u, $this->ids['c4'], 'c5' );
		$this->ids['c6']  = $this->comment( $h, $this->ids['c1'], 'c6' );
		$this->ids['c7']  = $this->comment( $m, $this->ids['c6'], 'c7' );
		$this->ids['c8']  = $this->comment( $m, 0, 'c8' );
		$this->ids['c9']  = $this->comment( $u, $this->ids['c8'], 'c9' );
		$this->ids['c10'] = $this->comment( $m, $this->ids['c9'], 'c10' );
		$this->ids['c11'] = $this->comment( $u, 0, 'c11' );

		// The threading depth setting can re-parent a deep reply on save; pin the parents.
		$table   = bboss()->activity->table_name;
		$parents = array(
			'c2'  => 'c1',
			'c3'  => 'c2',
			'c4'  => 'c1',
			'c5'  => 'c4',
			'c6'  => 'c1',
			'c7'  => 'c6',
			'c9'  => 'c8',
			'c10' => 'c9',
		);
		foreach ( $parents as $child => $parent ) {
			$wpdb->update( $table, array( 'secondary_item_id' => $this->ids[ $parent ] ), array( 'id' => $this->ids[ $child ] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_delete( $this->ids[ $child ], 'bp_activity' );
		}
		// The rebuild reads cached child lists.
		wp_cache_flush();
		BBoss_Activity_Activity::rebuild_activity_comment_tree( $this->ids['a'] );

		// c2 is spam.
		$wpdb->update( $table, array( 'is_spam' => 1 ), array( 'id' => $this->ids['c2'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		foreach ( $this->ids as $key => $id ) {
			if ( 0 === strpos( $key, 'c' ) ) {
				wp_cache_delete( $id, 'bp_activity' );
			}
		}

		if ( $moderation ) {
			update_option( 'bpm_blocking_member_blocking', 1 );

			// The viewer blocked b.
			self::set_current_user( $v );
			bboss_moderation_add(
				array(
					'content_id'   => $b,
					'content_type' => BBoss_Moderation_Members::$moderation_type,
					'note'         => 'PROD-10346',
				)
			);

			// c6 is hidden sitewide, c7 is suspended content.
			BBoss_Core_Suspend::add_suspend(
				array(
					'item_id'       => $this->ids['c6'],
					'item_type'     => BBoss_Suspend_Activity_Comment::$type,
					'hide_sitewide' => 1,
				)
			);
			BBoss_Core_Suspend::add_suspend(
				array(
					'item_id'        => $this->ids['c7'],
					'item_type'      => BBoss_Suspend_Activity_Comment::$type,
					'user_suspended' => 1,
				)
			);
		}

		wp_cache_flush();
	}

	/**
	 * Load the fixture's tree the way the single activity page does.
	 *
	 * @return array
	 */
	protected function load_tree() {
		$bp                    = bboss();
		$bp->current_component = 'activity';
		$bp->current_action    = (string) $this->ids['a'];

		$activity = new BBoss_Activity_Activity( $this->ids['a'] );

		return BBoss_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, 'ham_only', $this->ids['a'] );
	}

	/**
	 * Every comment of the fixture as a loaded comment object.
	 *
	 * @return object[] Keyed by fixture key.
	 */
	protected function comment_objects() {
		$objects = array();
		foreach ( $this->ids as $key => $id ) {
			if ( 0 !== strpos( $key, 'c' ) ) {
				continue;
			}

			$comment          = new BBoss_Activity_Activity( $id );
			$comment->id      = (int) $comment->id;
			$comment->item_id = (int) $comment->item_id;

			$comment->secondary_item_id = (int) $comment->secondary_item_id;
			$comment->mptt_left         = (int) $comment->mptt_left;
			$comment->mptt_right        = (int) $comment->mptt_right;

			$objects[ $key ] = $comment;
		}

		return $objects;
	}

	/**
	 * Child counts of every fixture comment.
	 *
	 * @param bool $bulk Whether the comments are loaded together first.
	 *
	 * @return array Fixture key => counts.
	 */
	protected function child_counts( $bulk ) {
		BBoss_Activity_Activity::bb_reset_loaded_comments();
		wp_cache_flush();

		if ( $bulk ) {
			$this->load_tree();
			// Count every comment, including the spam and moderated ones the tree leaves out.
			$this->register( $this->comment_objects() );
		}

		$counts = array();
		foreach ( $this->comment_objects() as $key => $comment ) {
			$counts[ $key ] = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
				array(
					'spam'     => 'ham_only',
					'activity' => $comment,
				)
			);
		}

		return $counts;
	}

	/**
	 * Register comments as loaded in this request.
	 *
	 * @param object[] $comments Comments.
	 */
	protected function register( $comments ) {
		$method = new ReflectionMethod( 'BBoss_Activity_Activity', 'bb_register_loaded_comments' );
		$method->setAccessible( true );
		$method->invoke( null, array_values( $comments ), $this->ids['a'] );
	}

	/**
	 * Counted in bulk, every comment gets the same child counts as the per-comment query,
	 * for spam, hidden, suspended and blocked comments and their replies, with and without
	 * the Moderation component.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_bulk_child_counts_match_per_comment_counts( $moderation ) {
		$this->moderation_state( $moderation );
		$this->create_tree( $moderation );

		foreach ( array( 'u', 'v', 0 ) as $viewer ) {
			self::set_current_user( $viewer ? $this->ids[ $viewer ] : 0 );

			$single = $this->child_counts( false );
			$bulk   = $this->child_counts( true );

			$this->assertSame( $single, $bulk, 'Viewer ' . ( $viewer ? $viewer : 'guest' ) );
		}

		// Sanity: the fixture has comments with and without children.
		$this->assertSame( 0, $single['c11']['all_child_count'] );
		$this->assertGreaterThan( 0, $single['c8']['all_child_count'] );
	}

	/**
	 * The `has-child-comments` class and the ReadyLaunch replies count are the same with
	 * the comments counted in bulk, and the count takes a fixed number of queries instead of
	 * one or two per comment.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_css_class_uses_bulk_counts( $moderation ) {
		global $bboss_activities_template;

		$this->moderation_state( $moderation );
		$this->create_tree( $moderation );
		self::set_current_user( $this->ids['v'] );

		$render = function ( $bulk ) use ( &$bboss_activities_template ) {
			$tree = $this->load_tree();
			if ( ! $bulk ) {
				// Not registered as loaded together: each comment is counted on its own.
				BBoss_Activity_Activity::bb_reset_loaded_comments();
			}

			$classes = array();
			$walk    = function ( $nodes ) use ( &$walk, &$classes, &$bboss_activities_template ) {
				foreach ( $nodes as $node ) {
					$bboss_activities_template->activity->current_comment = $node;
					$classes[ (int) $node->id ]                     = bboss_get_activity_comment_css_class();
					$walk( $node->children );
				}
			};

			$bboss_activities_template           = new stdClass();
			$bboss_activities_template->activity = new BBoss_Activity_Activity( $this->ids['a'] );

			$bboss_activities_template->activity->children = $tree;
			$walk( $tree );

			return $classes;
		};

		wp_cache_flush();
		BBoss_Activity_Activity::bb_reset_loaded_comments();
		$single         = null;
		$single_queries = $this->queries_of(
			function () use ( $render, &$single ) {
				$single = $render( false );
			}
		);

		wp_cache_flush();
		BBoss_Activity_Activity::bb_reset_loaded_comments();
		$bulk         = null;
		$bulk_queries = $this->queries_of(
			function () use ( $render, &$bulk ) {
				$bulk = $render( true );
			}
		);

		$this->assertSame( $single, $bulk );
		$this->assertContains( 'has-child-comments', explode( ' ', $bulk[ $this->ids['c8'] ] ) );
		$this->assertNotContains( 'has-child-comments', explode( ' ', $bulk[ $this->ids['c11'] ] ) );

		$count_queries = function ( $queries ) {
			return count(
				array_filter(
					$queries,
					function ( $query ) {
						return false !== strpos( $query, 'all_child_count' ) || false !== strpos( $query, 'SELECT a.id, a.mptt_left, a.secondary_item_id' );
					}
				)
			);
		};

		$this->assertGreaterThanOrEqual( count( $bulk ) - 1, $count_queries( $single_queries ), 'Per comment: one count query per rendered comment.' );
		$this->assertSame( 1, $count_queries( $bulk_queries ), 'Bulk: one count query for the whole tree.' );
		$this->assertLessThan( count( $single_queries ), count( $bulk_queries ) );
	}

	/**
	 * A REST full tree (child counts on every comment) gets the same counts, with one count
	 * query for all comments.
	 */
	public function test_rest_full_tree_counts_in_bulk() {
		global $wp;

		$this->create_tree( bboss_is_active( 'moderation' ) );
		self::set_current_user( $this->ids['u'] );

		$query_vars = $wp->query_vars;
		$get        = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$_GET                         = array();
		$wp->query_vars['rest_route'] = '/buddyboss/v1/activity/' . $this->ids['a'] . '/comment';
		$bp                           = bboss();
		$bp->current_component        = '';
		$bp->current_action           = '';

		$activity  = new BBoss_Activity_Activity( $this->ids['a'] );
		$build     = function () use ( $activity ) {
			wp_cache_flush();

			return BBoss_Activity_Activity::get_activity_comments( $this->ids['a'], $activity->mptt_left, $activity->mptt_right, 'ham_only', $this->ids['a'] );
		};
		$counts_of = function ( $nodes ) use ( &$counts_of ) {
			$out = array();
			foreach ( $nodes as $node ) {
				$out[ (int) $node->id ] = array( $node->all_child_count, $node->top_level_count );
				$out                   += $counts_of( $node->children );
			}

			return $out;
		};

		$tree    = null;
		$queries = $this->queries_of(
			function () use ( $build, &$tree ) {
				$tree = $build();
			}
		);

		// The same tree with every count read one comment at a time.
		$single = array();
		foreach ( $this->comment_objects() as $comment ) {
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			wp_cache_delete( 'bp_activity_comment_count_' . $comment->id, 'bp_activity_comments' );
			$count                        = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
				array(
					'spam'     => 'ham_only',
					'activity' => $comment,
				)
			);
			$single[ (int) $comment->id ] = array( $count['all_child_count'], $count['top_level_count'] );
		}

		$_GET           = $get;
		$wp->query_vars = $query_vars;

		$bulk = $counts_of( $tree );
		$this->assertNotEmpty( $bulk );
		foreach ( $bulk as $id => $counts ) {
			$this->assertSame( $single[ $id ], $counts, 'Comment ' . $id );
		}

		$per_comment = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'all_child_count' );
			}
		);
		$this->assertCount( 0, $per_comment, 'No per-comment count query.' );
	}

	/**
	 * A cached count is used as before, and a comment that was not loaded with others is
	 * counted by the per-comment query.
	 */
	public function test_cached_and_unloaded_counts_keep_working() {
		$this->create_tree( false );
		$objects = $this->comment_objects();

		wp_cache_set(
			'bp_activity_comment_count_' . $this->ids['c8'],
			array(
				'all_child_count' => 7,
				'top_level_count' => 3,
			),
			'bp_activity_comments'
		);
		$this->load_tree();

		$count = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
			array(
				'spam'     => 'ham_only',
				'activity' => $objects['c8'],
			)
		);
		$this->assertSame( 7, $count['all_child_count'], 'A cached count is not replaced.' );

		BBoss_Activity_Activity::bb_reset_loaded_comments();
		wp_cache_flush();
		$queries = $this->queries_of(
			function () use ( $objects, &$count ) {
				$count = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
					array(
						'spam'     => 'ham_only',
						'activity' => $objects['c9'],
					)
				);
			}
		);
		$this->assertSame( 1, $count['all_child_count'] );
		$this->assertNotEmpty(
			array_filter(
				$queries,
				function ( $query ) {
					return false !== strpos( $query, 'all_child_count' );
				}
			),
			'Not loaded with others: the per-comment query.'
		);

		// Other spam statuses are never cached nor counted in bulk.
		$this->load_tree();
		$all = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
			array(
				'spam'     => 'all',
				'activity' => $objects['c1'],
			)
		);
		$this->assertIsInt( $all['all_child_count'] );
	}

	/**
	 * Return the template the suspend class picks for a comment.
	 *
	 * @param object $comment Comment.
	 *
	 * @return string|array
	 */
	protected function suspend_template( $comment ) {
		global $bboss_activities_template, $bboss_moderation_suspend;

		if ( ! isset( $bboss_activities_template ) || ! is_object( $bboss_activities_template ) ) {
			$bboss_activities_template = new stdClass();
		}
		if ( empty( $bboss_activities_template->activity ) ) {
			$bboss_activities_template->activity = new stdClass();
		}
		$bboss_activities_template->activity->current_comment = $comment;

		return $bboss_moderation_suspend['activity_comment']->locate_blocked_template( 'activity/comment.php' );
	}

	/**
	 * The suspended state of all loaded comments is read in one query, gives the same
	 * template as the forced per-comment read, and a suspension added in the same request
	 * is seen at once.
	 */
	public function test_suspended_comments_are_read_in_one_query() {
		global $bboss_moderation_suspend;

		if ( ! bboss_is_active( 'moderation' ) || empty( $bboss_moderation_suspend['activity_comment'] ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$this->create_tree( true );
		self::set_current_user( $this->ids['u'] );

		$tree  = $this->load_tree();
		$nodes = array();
		$walk  = function ( $branch ) use ( &$walk, &$nodes ) {
			foreach ( $branch as $node ) {
				$nodes[] = $node;
				$walk( $node->children );
			}
		};
		$walk( $tree );
		$this->assertGreaterThan( 3, count( $nodes ) );

		$templates = array();
		$queries   = $this->queries_of(
			function () use ( $nodes, &$templates ) {
				foreach ( $nodes as $node ) {
					$templates[ (int) $node->id ] = $this->suspend_template( $node );
				}
			}
		);

		$suspend_queries = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'user_suspended = 1' ) && false !== strpos( $query, "'activity_comment'" );
			}
		);
		$this->assertCount( 1, $suspend_queries, 'One suspended-content query for all comments.' );

		// The same template as the forced per-comment read picks.
		foreach ( $nodes as $node ) {
			if ( BBoss_Core_Suspend::check_suspended_content( $node->id, BBoss_Suspend_Activity_Comment::$type, true ) || bboss_moderation_is_user_suspended( $node->user_id ) ) {
				$expected = 'activity/blocked-comment.php';
			} else {
				$expected = 'activity/comment.php';
			}
			$this->assertSame( $expected, $templates[ (int) $node->id ], 'Comment ' . $node->id );
		}

		// Suspend a loaded comment in the same request: the next check sees it.
		$target = end( $nodes );
		$this->assertNotSame( 'activity/blocked-comment.php', $this->suspend_template( $target ) );
		BBoss_Core_Suspend::add_suspend(
			array(
				'item_id'        => $target->id,
				'item_type'      => BBoss_Suspend_Activity_Comment::$type,
				'user_suspended' => 1,
			)
		);
		$this->assertSame( 'activity/blocked-comment.php', $this->suspend_template( $target ) );

		// And unsuspend it.
		BBoss_Core_Suspend::remove_suspend(
			array(
				'item_id'        => $target->id,
				'item_type'      => BBoss_Suspend_Activity_Comment::$type,
				'user_suspended' => 0,
			)
		);
		$this->assertNotSame( 'activity/blocked-comment.php', $this->suspend_template( $target ) );
	}

	/**
	 * A comment rendered outside a loaded tree (for example a new comment) is checked on its own.
	 */
	public function test_suspended_comment_outside_a_tree() {
		global $bboss_moderation_suspend;

		if ( ! bboss_is_active( 'moderation' ) || empty( $bboss_moderation_suspend['activity_comment'] ) ) {
			$this->markTestSkipped( 'The Moderation component is not active.' );
		}

		$this->create_tree( true );
		$objects = $this->comment_objects();

		$this->assertTrue( BBoss_Core_Suspend::bb_check_suspended_content_in_request( $this->ids['c7'], BBoss_Suspend_Activity_Comment::$type ) );
		$this->assertFalse( BBoss_Core_Suspend::bb_check_suspended_content_in_request( $this->ids['c8'], BBoss_Suspend_Activity_Comment::$type ) );
		$this->assertSame( 'activity/blocked-comment.php', $this->suspend_template( $objects['c7'] ) );
	}

	/**
	 * The Moderation component's activity comment class, or skip without it.
	 *
	 * @return BBoss_Moderation_Activity_Comment
	 */
	protected function comment_moderation() {
		global $wp_filter;

		if ( bboss_is_active( 'moderation' ) && isset( $wp_filter['bp_moderation_content_types'] ) ) {
			foreach ( $wp_filter['bp_moderation_content_types']->callbacks as $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof BBoss_Moderation_Activity_Comment ) {
						return $callback['function'][0];
					}
				}
			}
		}

		$this->markTestSkipped( 'The Moderation component is not active.' );
	}

	/**
	 * Every comment of a tree, keyed by ID.
	 *
	 * @param array $nodes Tree.
	 *
	 * @return object[]
	 */
	protected function tree_nodes( $nodes ) {
		$out = array();
		foreach ( (array) $nodes as $node ) {
			$out[ (int) $node->id ] = $node;
			$out                   += $this->tree_nodes( $node->children );
		}

		return $out;
	}

	/**
	 * Hidden comments: the blocked-comment template of every loaded comment reads the hidden
	 * state of all of them in one query, with the same templates and the same cache entries
	 * as the per-comment read, and a comment hidden afterwards is seen at once.
	 */
	public function test_hidden_comments_are_read_in_one_query() {
		$moderation = $this->comment_moderation();

		update_option( 'bpm_reporting_content_reporting', array( BBoss_Moderation_Activity_Comment::$moderation_type => 1 ) );
		$this->create_tree( true );
		self::set_current_user( $this->ids['v'] );

		$hidden_queries = function ( $queries ) {
			return array_values(
				array_filter(
					$queries,
					function ( $query ) {
						return false !== strpos( $query, 'hide_sitewide = 1 OR hide_parent = 1' ) && false !== strpos( $query, "'activity_comment'" );
					}
				)
			);
		};

		$render = function ( $bulk ) use ( $moderation ) {
			global $bboss_activities_template;

			BBoss_Activity_Activity::bb_reset_loaded_comments();
			wp_cache_flush();
			$nodes = $this->tree_nodes( $this->load_tree() );
			if ( ! $bulk ) {
				// Rendered one by one, outside a loaded tree.
				BBoss_Activity_Activity::bb_reset_loaded_comments();
			}

			if ( ! isset( $bboss_activities_template ) || ! is_object( $bboss_activities_template ) ) {
				$bboss_activities_template = new stdClass();
			}
			$bboss_activities_template->activity = new stdClass();

			$out     = array();
			$queries = $this->queries_of(
				function () use ( $nodes, $moderation, &$out, &$bboss_activities_template ) {
					foreach ( $nodes as $id => $node ) {
						$bboss_activities_template->activity->current_comment = $node;

						$out['template'][ $id ] = $moderation->locate_blocked_template( 'activity/comment.php' );
					}
				}
			);
			foreach ( array_keys( $nodes ) as $id ) {
				$out['cache'][ $id ] = wp_cache_get( 'bb_check_hidden_content_' . BBoss_Moderation_Activity_Comment::$moderation_type . '_' . $id, 'bp_moderation' );
			}

			return array( $out, $queries, $nodes );
		};

		list( $single, $single_queries, $nodes ) = $render( false );
		list( $bulk, $bulk_queries )             = $render( true );

		$this->assertContains( $this->ids['c6'], array_keys( $nodes ), 'The hidden comment is not in the tree.' );
		$this->assertSame( 'activity/blocked-comment.php', $bulk['template'][ $this->ids['c6'] ] );
		$this->assertSame( $single, $bulk, 'The templates or the cached hidden states differ from the per-comment read.' );
		$this->assertCount( count( $nodes ), $hidden_queries( $single_queries ) );
		$this->assertCount( 1, $hidden_queries( $bulk_queries ), 'The hidden state is not read in one query.' );

		// The same for the REST controller's check, bp_moderation_is_content_hidden().

		$rest = function ( $bulk ) use ( $hidden_queries ) { // phpcs:ignore Generic.Formatting.MultipleStatementAlignment.NotSameWarning
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			wp_cache_flush();
			$nodes = $this->tree_nodes( $this->load_tree() );
			if ( ! $bulk ) {
				BBoss_Activity_Activity::bb_reset_loaded_comments();
			}
			$out     = array();
			$queries = $this->queries_of(
				function () use ( $nodes, &$out ) {
					foreach ( array_keys( $nodes ) as $id ) {
						$out[ $id ] = bboss_moderation_is_content_hidden( $id, BBoss_Moderation_Activity_Comment::$moderation_type );
					}
				}
			);

			return array( $out, count( $hidden_queries( $queries ) ) );
		};
		list( $rest_single, $rest_single_count ) = $rest( false );
		list( $rest_bulk, $rest_bulk_count )     = $rest( true );
		$this->assertSame( $rest_single, $rest_bulk );
		$this->assertTrue( $rest_bulk[ $this->ids['c6'] ] );
		$this->assertSame( count( $nodes ), $rest_single_count );
		$this->assertSame( 1, $rest_bulk_count, 'bp_moderation_is_content_hidden() does not read in one query.' );

		// A comment hidden afterwards is seen at once.
		BBoss_Core_Suspend::add_suspend(
			array(
				'item_id'       => $this->ids['c9'],
				'item_type'     => BBoss_Suspend_Activity_Comment::$type,
				'hide_sitewide' => 1,
			)
		);
		global $bboss_activities_template;
		$bboss_activities_template->activity->current_comment = $nodes[ $this->ids['c9'] ];
		$this->assertSame( 'activity/blocked-comment.php', $moderation->locate_blocked_template( 'activity/comment.php' ) );
	}

	/**
	 * Report buttons: the report button of every loaded comment reads whether it is reported
	 * from the database in one query for all of them, with the same buttons as the per-comment
	 * read, and a comment reported afterwards is seen at once.
	 */
	public function test_report_states_are_read_in_one_query() {
		$this->comment_moderation();

		update_option( 'bpm_reporting_content_reporting', array( BBoss_Moderation_Activity_Comment::$moderation_type => 1 ) );
		$this->create_tree( true );
		self::set_current_user( $this->ids['v'] );

		// The viewer reported c8; another member reported c11.
		bboss_moderation_add(
			array(
				'content_id'   => $this->ids['c8'],
				'content_type' => BBoss_Moderation_Activity_Comment::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		self::set_current_user( $this->ids['m'] );
		bboss_moderation_add(
			array(
				'content_id'   => $this->ids['c11'],
				'content_type' => BBoss_Moderation_Activity_Comment::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		self::set_current_user( $this->ids['v'] );

		$reported_queries = function ( $queries ) {
			return array_values(
				array_filter(
					$queries,
					function ( $query ) {
						return false !== strpos( $query, 'ms.reported = 1' ) && false !== strpos( $query, "'activity_comment'" );
					}
				)
			);
		};

		$button = function ( $id ) {
			return bboss_moderation_get_report_button(
				array(
					'button_attr' => array(
						'data-bp-content-id'   => $id,
						'data-bp-content-type' => BBoss_Moderation_Activity_Comment::$moderation_type,
					),
				),
				true
			);
		};

		$render = function ( $bulk ) use ( $button ) {
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			if ( method_exists( 'BBoss_Moderation', 'bb_reset_reported_in_request' ) ) {
				BBoss_Moderation::bb_reset_reported_in_request();
			}
			wp_cache_flush();
			$nodes = $this->tree_nodes( $this->load_tree() );
			if ( ! $bulk ) {
				BBoss_Activity_Activity::bb_reset_loaded_comments();
			}

			$out     = array();
			$queries = $this->queries_of(
				function () use ( $nodes, $button, &$out ) {
					foreach ( array_keys( $nodes ) as $id ) {
						$out[ $id ] = $button( $id );
					}
				}
			);

			return array( $out, $queries, $nodes );
		};

		list( $single, $single_queries, $nodes ) = $render( false );
		list( $bulk, $bulk_queries )             = $render( true );

		$this->assertStringContainsString( 'reported-content', $bulk[ $this->ids['c8'] ], 'The comment the viewer reported is not shown as reported.' );
		$this->assertStringNotContainsString( 'reported-content', $bulk[ $this->ids['c11'] ], 'A comment reported by another member is shown as reported.' );
		$this->assertSame( $single, $bulk, 'The report buttons differ from the per-comment read.' );
		$this->assertGreaterThan( 2, count( $reported_queries( $single_queries ) ) );
		$this->assertCount( 1, $reported_queries( $bulk_queries ), 'The reported state is not read in one query.' );

		// The same for the REST controller's check, bp_moderation_report_exist() without $no_cache.

		$rest = function ( $bulk ) use ( $reported_queries ) { // phpcs:ignore Generic.Formatting.MultipleStatementAlignment.NotSameWarning
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			if ( method_exists( 'BBoss_Moderation', 'bb_reset_reported_in_request' ) ) {
				BBoss_Moderation::bb_reset_reported_in_request();
			}
			wp_cache_flush();
			$nodes = $this->tree_nodes( $this->load_tree() );
			if ( ! $bulk ) {
				BBoss_Activity_Activity::bb_reset_loaded_comments();
			}
			$out     = array();
			$queries = $this->queries_of(
				function () use ( $nodes, &$out ) {
					foreach ( array_keys( $nodes ) as $id ) {
						$out[ $id ] = bboss_moderation_report_exist( $id, BBoss_Moderation_Activity_Comment::$moderation_type );
					}
				}
			);

			return array( $out, count( $reported_queries( $queries ) ) );
		};
		list( $rest_single, $rest_single_count ) = $rest( false );
		list( $rest_bulk, $rest_bulk_count )     = $rest( true );
		$this->assertSame( $rest_single, $rest_bulk );
		$this->assertTrue( $rest_bulk[ $this->ids['c8'] ] );
		$this->assertFalse( $rest_bulk[ $this->ids['c11'] ] );
		$this->assertSame( count( $nodes ), $rest_single_count );
		$this->assertSame( 1, $rest_bulk_count, 'bp_moderation_report_exist() does not read in one query.' );

		// A comment reported afterwards in the same request is seen at once.
		$this->assertStringNotContainsString( 'reported-content', $button( $this->ids['c9'] ) );
		bboss_moderation_add(
			array(
				'content_id'   => $this->ids['c9'],
				'content_type' => BBoss_Moderation_Activity_Comment::$moderation_type,
				'note'         => 'PROD-10346',
			)
		);
		$this->assertStringContainsString( 'reported-content', $button( $this->ids['c9'] ), 'A comment reported in this request is not shown as reported.' );
	}

	/**
	 * Set up comment reactions, or skip when the reactions feature is not loaded.
	 *
	 * @return int Like reaction ID.
	 */
	protected function enable_reactions() {
		global $wpdb;

		if ( ! function_exists( 'bboss_load_reaction' ) || ! bboss_load_reaction() || ! function_exists( 'bboss_activity_is_item_favorite' ) ) {
			$this->markTestSkipped( 'The reactions feature is not loaded.' );
		}

		$reaction = bboss_load_reaction();
		$reaction->create_table();
		$wpdb->query( 'DELETE FROM ' . BBoss_Reaction::$user_reaction_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'DELETE FROM ' . BBoss_Reaction::$reaction_data_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery

		add_filter( 'bb_is_reaction_activity_comments_enabled', '__return_true' );
		add_filter( 'bb_is_reaction_activity_posts_enabled', '__return_true' );
		add_filter( 'bp_is_activity_like_active', '__return_true' );

		$reaction->bb_register_activity_like();
		$like_id = (int) $reaction->bb_reactions_get_like_reaction_id();
		$this->assertNotEmpty( $like_id );

		return $like_id;
	}

	/**
	 * Undo enable_reactions().
	 */
	protected function disable_reactions() {
		remove_filter( 'bb_is_reaction_activity_comments_enabled', '__return_true' );
		remove_filter( 'bb_is_reaction_activity_posts_enabled', '__return_true' );
		remove_filter( 'bp_is_activity_like_active', '__return_true' );
	}

	/**
	 * Everything the templates and the REST API read about a comment's reactions.
	 *
	 * @param int $comment_id Comment ID.
	 * @param int $user_id    Viewer.
	 *
	 * @return array
	 */
	protected function reaction_state( $comment_id, $user_id ) {
		return array(
			'favorite'    => bboss_activity_is_item_favorite( $comment_id, 'activity_comment', $user_id ),
			'by_item'     => bboss_activity_get_user_reaction_by_item( $comment_id, 'activity_comment', $user_id ),
			'reacted_id'  => bboss_load_reaction()->bb_user_reacted_reaction_id(
				array(
					'item_id'   => $comment_id,
					'item_type' => 'activity_comment',
					'user_id'   => $user_id,
				)
			),
			'names_count' => bboss_activity_reaction_names_and_count( $comment_id, 'activity_comment', 1 ),
			'most'        => bboss_get_activity_most_reactions( $comment_id, 'activity_comment', 7 ),
			'html'        => bboss_get_activity_post_user_reactions_html( $comment_id, 'activity_comment' ),
		);
	}

	/**
	 * Reaction state of every fixture comment, per viewer.
	 *
	 * @param bool $bulk Whether the bulk read may be used.
	 *
	 * @return array
	 */
	protected function reaction_states( $bulk ) {
		$pass = function ( $value ) {
			return $value;
		};

		// Any filter on the per-comment queries makes the bulk read stand down.
		if ( ! $bulk ) {
			add_filter( 'bb_get_user_reactions_where_conditions', $pass );
			add_filter( 'bb_get_reactions_data_where_conditions', $pass );
		}

		$states = array();
		foreach ( array( 'u', 'm', 'v', 0 ) as $viewer ) {
			$user_id = $viewer ? $this->ids[ $viewer ] : 0;
			self::set_current_user( $user_id );

			wp_cache_flush();
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			bboss_load_reaction()->bb_reset_primed_activity_comment_reactions();
			$this->load_tree();
			$this->register( $this->comment_objects() );

			foreach ( $this->ids as $key => $id ) {
				if ( 0 === strpos( $key, 'c' ) ) {
					$states[ $viewer ? $viewer : 'guest' ][ $key ] = $this->reaction_state( $id, $user_id );
				}
			}
		}

		remove_filter( 'bb_get_user_reactions_where_conditions', $pass );
		remove_filter( 'bb_get_reactions_data_where_conditions', $pass );

		return $states;
	}

	/**
	 * Add reactions to the fixture comments.
	 *
	 * @param int $like_id Like reaction ID.
	 */
	protected function react( $like_id ) {
		$reactions = array(
			array( 'm', 'c1' ),
			array( 'u', 'c1' ),
			array( 'v', 'c1' ),
			array( 'm', 'c4' ),
			array( 'u', 'c8' ),
			array( 'm', 'c10' ),
			array( 'b', 'c11' ),
			array( 'm', 'c7' ),
		);
		foreach ( $reactions as $reaction ) {
			bboss_load_reaction()->bb_add_user_item_reaction(
				array(
					'item_type'   => 'activity_comment',
					'item_id'     => $this->ids[ $reaction[1] ],
					'user_id'     => $this->ids[ $reaction[0] ],
					'reaction_id' => $like_id,
				)
			);
		}
	}

	/**
	 * Read in bulk, every comment shows the same reactions as with the per-comment queries,
	 * for the author, other members and guests, with and without the Moderation component.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_bulk_reactions_match_per_comment_reactions( $moderation ) {
		$this->moderation_state( $moderation );
		$like_id = $this->enable_reactions();
		$this->create_tree( $moderation );
		$this->react( $like_id );

		$single = $this->reaction_states( false );
		$bulk   = $this->reaction_states( true );

		$this->disable_reactions();

		$this->assertSame( $single, $bulk );

		// Sanity: the fixture has reacted and not reacted comments.
		$this->assertTrue( $bulk['m']['c1']['favorite'] );
		$this->assertFalse( $bulk['m']['c8']['favorite'] );
		$this->assertNotEmpty( $bulk['guest']['c1']['most'] );
	}

	/**
	 * The reactions of all rendered comments take a fixed number of queries, with no
	 * BBoss_Activity_Activity::get() per comment.
	 */
	public function test_bulk_reactions_query_count_is_bounded() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		$this->react( $like_id );
		self::set_current_user( $this->ids['m'] );

		wp_cache_flush();
		$this->load_tree();
		$this->register( $this->comment_objects() );

		$queries = $this->queries_of(
			function () {
				foreach ( $this->ids as $key => $id ) {
					if ( 0 === strpos( $key, 'c' ) ) {
						$this->reaction_state( $id, $this->ids['m'] );
					}
				}
			}
		);

		$this->disable_reactions();

		$reaction_queries = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'bb_user_reactions' ) || false !== strpos( $query, 'bb_reactions_data' );
			}
		);
		$activity_gets    = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'SELECT DISTINCT a.id' ) || false !== strpos( $query, 'SELECT a.id' );
			}
		);

		$this->assertLessThanOrEqual( 8, count( $reaction_queries ), 'Reaction queries do not grow with the comments: ' . implode( "\n", $reaction_queries ) );
		$this->assertLessThanOrEqual( 2, count( $activity_gets ), 'One validation query for all comments, not one per comment.' );
	}

	/**
	 * A reaction added in the same request is shown at once.
	 */
	public function test_reaction_added_in_the_request_is_seen() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		self::set_current_user( $this->ids['m'] );

		$this->load_tree();
		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c9'], 'activity_comment', $this->ids['m'] ) );

		bboss_load_reaction()->bb_add_user_item_reaction(
			array(
				'item_type'   => 'activity_comment',
				'item_id'     => $this->ids['c9'],
				'user_id'     => $this->ids['m'],
				'reaction_id' => $like_id,
			)
		);

		$this->assertTrue( bboss_activity_is_item_favorite( $this->ids['c9'], 'activity_comment', $this->ids['m'] ) );
		$this->assertSame(
			$like_id,
			bboss_load_reaction()->bb_user_reacted_reaction_id(
				array(
					'item_id'   => $this->ids['c9'],
					'item_type' => 'activity_comment',
					'user_id'   => $this->ids['m'],
				)
			)
		);

		$this->disable_reactions();
	}

	/**
	 * Saving one comment's reaction summary (the REST API does it for every comment it
	 * reads) only reloads that comment, not the whole batch.
	 */
	public function test_summary_save_forgets_only_its_comment() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		$this->react( $like_id );
		self::set_current_user( $this->ids['m'] );

		wp_cache_flush();
		$this->load_tree();
		$this->register( $this->comment_objects() );

		$before = bboss_get_activity_most_reactions( $this->ids['c1'], 'activity_comment', 7 );
		bboss_load_reaction()->bb_total_item_reactions_count(
			array(
				'item_id'   => $this->ids['c1'],
				'item_type' => 'activity_comment',
			)
		);

		$queries = $this->queries_of(
			function () {
				bboss_get_activity_most_reactions( $this->ids['c8'], 'activity_comment', 7 );
				bboss_get_activity_most_reactions( $this->ids['c10'], 'activity_comment', 7 );
			}
		);
		$this->disable_reactions();

		$summary_queries = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'bb_reactions_data' );
			}
		);
		$this->assertCount( 0, $summary_queries, 'The other comments stay loaded.' );

		add_filter( 'bb_is_reaction_activity_comments_enabled', '__return_true' );
		$this->assertSame( $before, bboss_get_activity_most_reactions( $this->ids['c1'], 'activity_comment', 7 ) );
		remove_filter( 'bb_is_reaction_activity_comments_enabled', '__return_true' );
	}

	/**
	 * With comment reactions turned off, a comment has no reactions, read in bulk or not.
	 */
	public function test_reactions_disabled() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		$this->react( $like_id );
		$this->disable_reactions();
		add_filter( 'bb_is_reaction_activity_comments_enabled', '__return_false' );

		self::set_current_user( $this->ids['m'] );
		$this->load_tree();

		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c1'], 'activity_comment', $this->ids['m'] ) );
		$this->assertSame(
			0,
			bboss_load_reaction()->bb_user_reacted_reaction_id(
				array(
					'item_id'   => $this->ids['c1'],
					'item_type' => 'activity_comment',
					'user_id'   => $this->ids['m'],
				)
			)
		);
		$this->assertSame( '', bboss_activity_reaction_names_and_count( $this->ids['c1'], 'activity_comment' ) );

		remove_filter( 'bb_is_reaction_activity_comments_enabled', '__return_false' );
	}

	/**
	 * Counted for a page of comments ("View more comments", a feed page), the bulk child
	 * count reads only the mptt range of the counted comments, and the Moderation
	 * component's blocked-comment check gets the same range; the counts stay the same as
	 * the per-comment counts.
	 *
	 * @param bool $moderation Whether the Moderation component filters run.
	 * @dataProvider data_moderation_state
	 */
	public function test_bulk_child_counts_of_a_page_read_only_its_range( $moderation ) {
		$this->moderation_state( $moderation );
		$this->create_tree( $moderation );
		self::set_current_user( $this->ids['v'] );

		$single = $this->child_counts( false );

		$pages = array(
			array( 'c8', 'c9', 'c10' ),
			array( 'c4', 'c9' ),
			array( 'c5', 'c11' ),
			array( 'c11' ),
		);
		foreach ( $pages as $page ) {
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			wp_cache_flush();

			$objects = array_intersect_key( $this->comment_objects(), array_flip( $page ) );
			$this->register( $objects );

			$counts  = array();
			$queries = $this->queries_of(
				function () use ( $objects, &$counts ) {
					foreach ( $objects as $key => $comment ) {
						$counts[ $key ] = BBoss_Activity_Activity::bb_get_all_activity_comment_children_count(
							array(
								'spam'     => 'ham_only',
								'activity' => $comment,
							)
						);
					}
				}
			);

			foreach ( $page as $key ) {
				$this->assertSame( $single[ $key ], $counts[ $key ], 'Comment ' . $key . ' of page ' . implode( ',', $page ) );
			}

			$low  = min( array_map( 'intval', wp_list_pluck( $objects, 'mptt_left' ) ) );
			$high = max( array_map( 'intval', wp_list_pluck( $objects, 'mptt_right' ) ) );

			$bulk = array_values(
				array_filter(
					$queries,
					function ( $query ) {
						return false !== strpos( $query, 'SELECT a.id, a.mptt_left, a.secondary_item_id' );
					}
				)
			);
			$this->assertCount( 1, $bulk, 'One count query for the page.' );
			$this->assertStringContainsString( "a.mptt_left > {$low}", $bulk[0], 'The count query reads the whole thread.' );
			$this->assertStringContainsString( "a.mptt_left < {$high}", $bulk[0], 'The count query reads the whole thread.' );

			// The blocked-comment check of the Moderation component reads the same range.
			$blocked = array_filter(
				$queries,
				function ( $query ) {
					return false !== strpos( $query, 'SELECT DISTINCT a.id , a.user_id' );
				}
			);
			foreach ( $blocked as $query ) {
				$this->assertStringContainsString( 'a.mptt_left >', $query, 'The blocked-comment check reads the whole thread.' );
			}
		}
	}

	/**
	 * Removing reactions in bulk without one activity comment (all reactions of a member,
	 * one reaction type, or a comment without the item type) is seen at once by the
	 * comments loaded earlier in the request.
	 */
	public function test_bulk_reaction_removal_without_a_comment_is_seen() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		$this->react( $like_id );
		self::set_current_user( $this->ids['m'] );

		wp_cache_flush();
		$this->load_tree();
		$this->register( $this->comment_objects() );

		$count_of = function ( $key ) {
			return bboss_load_reaction()->bb_get_user_reactions_count(
				array(
					'item_type' => 'activity_comment',
					'item_id'   => $this->ids[ $key ],
					'user_id'   => 0,
				)
			);
		};

		$this->assertTrue( bboss_activity_is_item_favorite( $this->ids['c1'], 'activity_comment', $this->ids['m'] ) );
		$this->assertTrue( bboss_activity_is_item_favorite( $this->ids['c4'], 'activity_comment', $this->ids['m'] ) );
		$this->assertTrue( bboss_activity_is_item_favorite( $this->ids['c1'], 'activity_comment', $this->ids['u'] ) );
		$this->assertSame( 3, $count_of( 'c1' ) );

		// Every reaction of a member: no item type, no item.
		bboss_load_reaction()->bb_remove_user_item_reactions( array( 'user_id' => $this->ids['m'] ) );
		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c1'], 'activity_comment', $this->ids['m'] ), 'Removed reaction still primed.' );
		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c4'], 'activity_comment', $this->ids['m'] ), 'Removed reaction still primed.' );
		$this->assertSame( 2, $count_of( 'c1' ), 'Removed reaction still counted.' );

		// One comment without the item type.
		bboss_load_reaction()->bb_remove_user_item_reactions(
			array(
				'item_id' => $this->ids['c1'],
				'user_id' => $this->ids['u'],
			)
		);
		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c1'], 'activity_comment', $this->ids['u'] ), 'Removed reaction still primed.' );
		$this->assertSame( 1, $count_of( 'c1' ), 'Removed reaction still counted.' );

		// One reaction type, of every member.
		$this->assertTrue( bboss_activity_is_item_favorite( $this->ids['c8'], 'activity_comment', $this->ids['u'] ) );
		bboss_load_reaction()->bb_remove_user_item_reactions(
			array(
				'reaction_id' => $like_id,
				'user_id'     => 0,
			)
		);
		$this->assertFalse( bboss_activity_is_item_favorite( $this->ids['c8'], 'activity_comment', $this->ids['u'] ), 'Removed reaction still primed.' );
		$this->assertSame( 0, $count_of( 'c1' ), 'Removed reaction still counted.' );

		$this->disable_reactions();
	}

	/**
	 * The reaction count of every member is read with one grouped query, not by loading
	 * every reaction of the thread, and it gives the same count and the same newest
	 * reaction as the per-comment query.
	 */
	public function test_all_members_reaction_count_is_read_grouped() {
		$like_id = $this->enable_reactions();
		$this->create_tree( false );
		$this->react( $like_id );

		// More reactions on c1 and c9.
		foreach ( self::factory()->user->create_many( 4 ) as $user_id ) {
			foreach ( array( 'c1', 'c9' ) as $key ) {
				bboss_load_reaction()->bb_add_user_item_reaction(
					array(
						'item_type'   => 'activity_comment',
						'item_id'     => $this->ids[ $key ],
						'user_id'     => $user_id,
						'reaction_id' => $like_id,
					)
				);
			}
		}
		self::set_current_user( $this->ids['m'] );

		$read = function ( $bulk ) {
			$pass = function ( $value ) {
				return $value;
			};
			if ( ! $bulk ) {
				add_filter( 'bb_get_user_reactions_where_conditions', $pass );
			}

			wp_cache_flush();
			BBoss_Activity_Activity::bb_reset_loaded_comments();
			bboss_load_reaction()->bb_reset_primed_activity_comment_reactions();
			$this->load_tree();
			$this->register( $this->comment_objects() );

			$out = array();
			foreach ( $this->ids as $key => $id ) {
				if ( 0 !== strpos( $key, 'c' ) ) {
					continue;
				}
				foreach ( array( 0, $this->ids['m'], $this->ids['u'] ) as $user_id ) {
					$reactions = bboss_load_reaction()->bb_get_user_reactions(
						array(
							'item_type'   => 'activity_comment',
							'item_id'     => $id,
							'user_id'     => $user_id,
							'per_page'    => 1,
							'count_total' => true,
						)
					);

					$out[ $key ][ $user_id ] = array(
						'count'   => bboss_load_reaction()->bb_get_user_reactions_count(
							array(
								'item_type' => 'activity_comment',
								'item_id'   => $id,
								'user_id'   => $user_id,
							)
						),
						'newest'  => ! empty( $reactions['reactions'] ) ? (int) current( $reactions['reactions'] )->id : 0,
						'by_item' => bboss_activity_get_user_reaction_by_item( $id, 'activity_comment', $user_id ),
					);

					if ( $bulk ) {
						$primed = bboss_load_reaction()->bb_get_activity_comment_user_reaction( $id, $user_id );
						$this->assertNotNull( $primed );
						$this->assertSame( $out[ $key ][ $user_id ]['count'], $primed['count'], 'Count of ' . $key . ' for user ' . $user_id );
						$newest = $out[ $key ][ $user_id ]['newest'] ? bboss_load_reaction()->bb_get_user_reaction( $out[ $key ][ $user_id ]['newest'] ) : null;
						$this->assertSame( $newest ? (int) $newest->reaction_id : 0, $primed['reaction_id'], 'Newest reaction of ' . $key . ' for user ' . $user_id );
					}
				}
				$out[ $key ]['names'] = bboss_activity_reaction_names_and_count( $id, 'activity_comment', 1 );
			}

			remove_filter( 'bb_get_user_reactions_where_conditions', $pass );

			return $out;
		};

		$single = $read( false );
		$bulk   = $read( true );
		$this->assertSame( $single, $bulk );
		$this->assertSame( 7, $bulk['c1'][0]['count'] );
		$this->assertSame( 4, $bulk['c9'][0]['count'] );

		// The count of every member is one grouped query, without every reaction ID.
		wp_cache_flush();
		BBoss_Activity_Activity::bb_reset_loaded_comments();
		bboss_load_reaction()->bb_reset_primed_activity_comment_reactions();
		$this->load_tree();
		$this->register( $this->comment_objects() );

		$queries = $this->queries_of(
			function () {
				bboss_activity_reaction_names_and_count( $this->ids['c1'], 'activity_comment', 1 );
			}
		);
		$this->disable_reactions();

		$id_lists = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'SELECT DISTINCT ur.id' );
			}
		);
		$grouped  = array_filter(
			$queries,
			function ( $query ) {
				return false !== strpos( $query, 'COUNT(DISTINCT ur.id)' ) && false !== strpos( $query, 'GROUP BY ur.item_id' );
			}
		);
		$this->assertCount( 0, $id_lists, 'Every reaction ID of the thread is loaded: ' . implode( "\n", $id_lists ) );
		$this->assertCount( 1, $grouped, 'One grouped count query.' );
	}
}
