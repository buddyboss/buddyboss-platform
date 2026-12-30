<?php
/**
 * A reaction change counts the reactions of its own item only (PROD-11122).
 *
 * - Adding, changing or removing a reaction, deleting reacted activities and the favorites
 *   repair tool run no query over every reaction of the site, and leave the stored
 *   `total_reactions_count` alone.
 * - The stored counts and the summary of the item stay correct.
 * - BB_Reaction::bb_total_reactions_count() still counts the site when it is called.
 * - Removing every reaction of a member recounts each post and comment the member had reacted to.
 *
 * @group activity
 * @group reactions
 * @group PROD-11122
 */
class BB_Tests_Reaction_Site_Wide_Count extends BP_UnitTestCase {

	/**
	 * Reactions class.
	 *
	 * @var BB_Reaction
	 */
	protected $reaction;

	/**
	 * Like reaction ID.
	 *
	 * @var int
	 */
	protected $like_id = 0;

	/**
	 * Member IDs.
	 *
	 * @var int[]
	 */
	protected $users = array();

	/**
	 * Set up the reactions feature with empty tables, two members and a reaction on another
	 * activity, so the site-wide total always differs from the count of the tested item.
	 */
	public function set_up() {
		global $wpdb;

		parent::set_up();

		if ( ! function_exists( 'bb_load_reaction' ) || ! bb_load_reaction() ) {
			$this->markTestSkipped( 'The reactions feature is not loaded.' );
		}

		$this->reaction = bb_load_reaction();
		$this->reaction->create_table();
		$wpdb->query( 'DELETE FROM ' . BB_Reaction::$user_reaction_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( 'DELETE FROM ' . BB_Reaction::$reaction_data_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		bp_core_reset_incrementor( 'bb_reactions' );
		bp_core_reset_incrementor( 'bb_reaction_data' );

		add_filter( 'bb_is_reaction_activity_comments_enabled', '__return_true' );
		add_filter( 'bb_is_reaction_activity_posts_enabled', '__return_true' );
		add_filter( 'bp_is_activity_like_active', '__return_true' );

		$this->reaction->bb_register_activity_like();
		$this->like_id = (int) $this->reaction->bb_reactions_get_like_reaction_id();
		$this->assertNotEmpty( $this->like_id );

		$this->users = self::factory()->user->create_many( 2 );
		wp_set_current_user( $this->users[0] );

		$this->react( $this->create_activity(), $this->users[0] );
	}

	/**
	 * Create an activity of the first member.
	 *
	 * @return int Activity ID.
	 */
	protected function create_activity() {
		return (int) self::factory()->activity->create(
			array(
				'user_id'   => $this->users[0],
				'component' => 'activity',
				'type'      => 'activity_update',
				'content'   => 'PROD-11122',
			)
		);
	}

	/**
	 * Add or change the reaction of a member.
	 *
	 * @param int    $item_id     Item ID.
	 * @param int    $user_id     Member ID.
	 * @param int    $reaction_id Reaction ID. 0 for the like.
	 * @param string $item_type   Item type.
	 *
	 * @return object Saved reaction.
	 */
	protected function react( $item_id, $user_id, $reaction_id = 0, $item_type = 'activity' ) {
		$saved = $this->reaction->bb_add_user_item_reaction(
			array(
				'item_id'     => $item_id,
				'item_type'   => $item_type,
				'user_id'     => $user_id,
				'reaction_id' => $reaction_id ? $reaction_id : $this->like_id,
				'error_type'  => 'wp_error',
			)
		);
		$this->assertNotWPError( $saved );
		$this->assertNotEmpty( $saved->id );

		return $saved;
	}

	/**
	 * Run a callback and return the queries that read reactions without an item, member or row ID.
	 *
	 * @param callable $callback Code to run.
	 *
	 * @return string[]
	 */
	protected function site_wide_queries_of( $callback ) {
		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			$queries[] = $query;

			return $query;
		};

		add_filter( 'query', $capture );
		call_user_func( $callback );
		remove_filter( 'query', $capture );

		$reaction_queries = preg_grep( '/' . preg_quote( BB_Reaction::$user_reaction_table, '/' ) . '/', $queries );
		$this->assertNotEmpty( $reaction_queries, 'No reactions query was captured.' );

		return array_values(
			array_filter(
				$reaction_queries,
				function ( $query ) {
					return preg_match( '/^\s*SELECT/i', $query ) && ! preg_match( '/\bWHERE\b.*\b(item_id|user_id|id)\s*(=|IN)/is', $query );
				}
			)
		);
	}

	/**
	 * Read a stored reactions data value from the database.
	 *
	 * @param string $name        Data name.
	 * @param string $item_type   Item type.
	 * @param int    $item_id     Item ID.
	 * @param int    $reaction_id Reaction ID.
	 *
	 * @return string|null
	 */
	protected function stored( $name, $item_type = '0', $item_id = 0, $reaction_id = 0 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_var( $wpdb->prepare( 'SELECT value FROM ' . BB_Reaction::$reaction_data_table . ' WHERE name = %s AND rel1 = %s AND rel2 = %s AND rel3 = %s', $name, $item_type, $item_id, $reaction_id ) );
	}

	/**
	 * Assert the stored counts and the summary of an item.
	 *
	 * @param string $item_type Item type.
	 * @param int    $item_id   Item ID.
	 * @param int[]  $counts    Expected count per reaction ID.
	 */
	protected function assert_item_counts( $item_type, $item_id, $counts ) {
		$total = array_sum( $counts );
		$this->assertSame( $total, (int) $this->stored( 'total_item_reactions_count', $item_type, $item_id ) );
		foreach ( $counts as $reaction_id => $count ) {
			$this->assertSame( $count, (int) $this->stored( 'total_item_reaction_count', $item_type, $item_id, $reaction_id ) );
		}

		$expected          = array_filter( $counts );
		$expected['total'] = $total;

		// From the database, and through the cached getter in the same request.
		$summary = maybe_unserialize( $this->stored( 'item_summary', $item_type, $item_id ) );
		$this->assertEquals( $expected, $summary['reactions_count'] );

		$data    = $this->reaction->bb_get_reactions_data(
			array(
				'name' => 'item_summary',
				'rel1' => $item_type,
				'rel2' => $item_id,
			)
		);
		$summary = maybe_unserialize( current( $data['reaction_data'] )->value );
		$this->assertEquals( $expected, $summary['reactions_count'] );
	}

	/**
	 * Adding, changing and removing a reaction reads the reactions of the item only.
	 *
	 * @dataProvider data_item_types
	 *
	 * @param string $item_type Item type.
	 */
	public function test_reaction_change_does_not_count_the_whole_site( $item_type ) {
		$item_id = $this->create_activity();
		if ( 'activity_comment' === $item_type ) {
			$item_id = (int) bp_activity_new_comment(
				array(
					'activity_id' => $item_id,
					'user_id'     => $this->users[0],
					'content'     => 'PROD-11122 comment',
				)
			);
			$this->assertNotEmpty( $item_id );
		}
		$other = (int) $this->reaction->bb_add_reaction(
			array(
				'name'              => 'PROD-11122 love',
				'mode'              => 'emotions',
				'is_emotion_active' => true,
			)
		);
		$saved = null;
		$steps = array(
			'add'                 => function () use ( $item_id, $item_type ) {
				$this->react( $item_id, $this->users[0], 0, $item_type );
			},
			'change'              => function () use ( $item_id, $item_type, $other ) {
				$this->react( $item_id, $this->users[0], $other, $item_type );
			},
			'second member'       => function () use ( $item_id, $item_type, &$saved ) {
				$saved = $this->react( $item_id, $this->users[1], 0, $item_type );
			},
			'remove by ID'        => function () use ( &$saved ) {
				$this->assertSame( 1, $this->reaction->bb_remove_user_item_reaction( $saved->id ) );
			},
			'remove by arguments' => function () use ( $item_id, $item_type ) {
				$this->assertSame(
					1,
					$this->reaction->bb_remove_user_item_reactions(
						array(
							'item_id'   => $item_id,
							'item_type' => $item_type,
							'user_id'   => $this->users[0],
						)
					)
				);
			},
		);

		foreach ( $steps as $step => $callback ) {
			$this->assertSame( array(), $this->site_wide_queries_of( $callback ), "Site-wide reactions query on: {$step}." );
		}
		$this->assertNull( $this->stored( 'total_reactions_count' ), 'A reaction change saved the site-wide total.' );
	}

	/**
	 * Item types that take reactions.
	 *
	 * @return array
	 */
	public function data_item_types() {
		return array(
			'post'    => array( 'activity' ),
			'comment' => array( 'activity_comment' ),
		);
	}

	/**
	 * The stored counts and the summary of the item follow every change.
	 *
	 * @dataProvider data_item_types
	 *
	 * @param string $item_type Item type.
	 */
	public function test_item_counts_follow_every_change( $item_type ) {
		$item_id = $this->create_activity();
		if ( 'activity_comment' === $item_type ) {
			$item_id = (int) bp_activity_new_comment(
				array(
					'activity_id' => $item_id,
					'user_id'     => $this->users[0],
					'content'     => 'PROD-11122 comment',
				)
			);
			$this->assertNotEmpty( $item_id );
		}
		$other = (int) $this->reaction->bb_add_reaction(
			array(
				'name'              => 'PROD-11122 love',
				'mode'              => 'emotions',
				'is_emotion_active' => true,
			)
		);

		// Both reactions are active, as in emotions mode.
		$active = array( $this->like_id, $other );
		add_filter(
			'bb_get_user_reactions_where_conditions',
			function ( $where ) use ( $active ) {
				$where['reaction_id'] = 'ur.reaction_id IN (' . implode( ',', $active ) . ')';

				return $where;
			}
		);

		$this->react( $item_id, $this->users[0], 0, $item_type );
		$this->assert_item_counts( $item_type, $item_id, array( $this->like_id => 1 ) );

		$second = $this->react( $item_id, $this->users[1], 0, $item_type );
		$this->assert_item_counts( $item_type, $item_id, array( $this->like_id => 2 ) );

		$this->react( $item_id, $this->users[0], $other, $item_type );
		$this->assert_item_counts(
			$item_type,
			$item_id,
			array(
				$this->like_id => 1,
				$other         => 1,
			)
		);

		$this->reaction->bb_remove_user_item_reaction( $second->id );
		$this->assert_item_counts(
			$item_type,
			$item_id,
			array(
				$this->like_id => 0,
				$other         => 1,
			)
		);

		$this->reaction->bb_remove_user_item_reactions(
			array(
				'item_id'   => $item_id,
				'item_type' => $item_type,
				'user_id'   => $this->users[0],
			)
		);
		$this->assertSame( 0, (int) $this->stored( 'total_item_reactions_count', $item_type, $item_id ) );
		$summary = maybe_unserialize( $this->stored( 'item_summary', $item_type, $item_id ) );
		$this->assertSame( array( 'total' => 0 ), $summary['reactions_count'] );
	}

	/**
	 * The public method still counts the site and saves the total, each time it is called.
	 */
	public function test_total_reactions_count_is_live_when_called() {
		$item_id = $this->create_activity();
		$this->react( $item_id, $this->users[0] );

		$this->assertSame( 2, (int) $this->reaction->bb_total_reactions_count() );
		$this->assertSame( '2', $this->stored( 'total_reactions_count' ) );

		$this->react( $item_id, $this->users[1] );
		$this->assertSame( '2', $this->stored( 'total_reactions_count' ), 'A reaction change updated the site-wide total.' );
		$this->assertSame( 3, (int) $this->reaction->bb_total_reactions_count() );
		$this->assertSame( '3', $this->stored( 'total_reactions_count' ) );
	}

	/**
	 * The favorites repair tool does not count the site for each repaired activity.
	 */
	public function test_favorites_repair_does_not_count_the_whole_site() {
		require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-tools.php';

		$items   = array( $this->create_activity(), $this->create_activity() );
		$queries = $this->site_wide_queries_of(
			function () use ( $items ) {
				foreach ( $items as $item_id ) {
					bb_admin_tool_migration_reaction( $item_id, $this->users );
				}
			}
		);

		$this->assertSame( array(), $queries );
		foreach ( $items as $item_id ) {
			$this->assert_item_counts( 'activity', $item_id, array( $this->like_id => 2 ) );
		}
	}

	/**
	 * Deleting reacted activities does not count the site for each of them.
	 */
	public function test_deleting_activities_does_not_count_the_whole_site() {
		$items = array( $this->create_activity(), $this->create_activity() );
		foreach ( $items as $item_id ) {
			$this->react( $item_id, $this->users[1] );
		}

		$queries = $this->site_wide_queries_of(
			function () use ( $items ) {
				foreach ( $items as $item_id ) {
					$this->assertTrue( bp_activity_delete( array( 'id' => $item_id ) ) );
				}
			}
		);

		$this->assertSame( array(), $queries );
		foreach ( $items as $item_id ) {
			$this->assertSame( 0, (int) $this->reaction->bb_get_user_reactions_count( array( 'item_id' => $item_id ) ) );
		}
	}

	/**
	 * Delete a member the way wp-admin does.
	 *
	 * @param int $user_id Member ID.
	 */
	protected function delete_member( $user_id ) {
		if ( is_multisite() ) {
			require_once ABSPATH . 'wp-admin/includes/ms.php';
			$this->assertTrue( wpmu_delete_user( $user_id ) );
		} else {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			$this->assertTrue( wp_delete_user( $user_id ) );
		}
	}

	/**
	 * Queued recounts, as stored in the background job queue.
	 *
	 * @return array[] Callback and arguments of each queued job.
	 */
	protected function queued_recounts() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_col( $wpdb->prepare( 'SELECT data FROM ' . BB_Background_Updater::$table_name . ' WHERE `group` = %s ORDER BY id ASC', 'bb_reaction_recount_items' ) );

		return array_map( 'maybe_unserialize', $rows );
	}

	/**
	 * Number of reactions shown for an item by the template and the REST reader.
	 *
	 * @param string $item_type Item type.
	 * @param int    $item_id   Item ID.
	 *
	 * @return int
	 */
	protected function shown_count( $item_type, $item_id ) {
		return (int) array_sum( wp_list_pluck( bb_get_activity_most_reactions( $item_id, $item_type ), 'count' ) );
	}

	/**
	 * Load the App API cache and its activity integration, which only load with the must-use
	 * plugin, and create the cache table.
	 *
	 * @return BuddyBoss\Performance\Cache
	 */
	protected function api_cache() {
		global $wpdb;

		$classes = array(
			'Cache'                            => 'class-cache.php',
			'Settings'                         => 'class-settings.php',
			'Helper'                           => 'class-helper.php',
			'Integration\Integration_Abstract' => 'integrations/class-integration-abstract.php',
			'Integration\BB_Activity'          => 'integrations/class-bb-activity.php',
		);
		foreach ( $classes as $class => $file ) {
			if ( ! class_exists( 'BuddyBoss\Performance\\' . $class ) ) {
				require_once buddypress()->plugin_dir . 'bp-performance/classes/' . $file;
			}
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			"CREATE TABLE IF NOT EXISTS {$wpdb->prefix}bb_performance_cache (
				id bigint(20) NOT NULL AUTO_INCREMENT,
				user_id bigint(20) NOT NULL DEFAULT 0,
				blog_id bigint(20) NOT NULL DEFAULT 0,
				cache_name varchar(1000) NOT NULL,
				cache_group varchar(200) NOT NULL,
				cache_value mediumtext DEFAULT NULL,
				cache_expire datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				PRIMARY KEY  (id)
			)"
		);

		// The integration hooks its purge events once per process and the hooks of a test are
		// removed when it ends: hook them again for a later test.
		$integration = BuddyBoss\Performance\Integration\BB_Activity::instance();
		if ( ! has_action( 'bp_activity_delete', array( $integration, 'event_bp_activity_delete' ) ) ) {
			$integration->set_up();
		}

		return BuddyBoss\Performance\Cache::instance();
	}

	/**
	 * Deleting a member lowers the counts of the post and the comment the member had reacted to.
	 */
	public function test_deleting_a_member_recounts_the_reacted_post_and_comment() {
		$post_id    = $this->create_activity();
		$comment_id = (int) bp_activity_new_comment(
			array(
				'activity_id' => $post_id,
				'user_id'     => $this->users[0],
				'content'     => 'PROD-11122 comment',
			)
		);
		$this->assertNotEmpty( $comment_id );

		foreach ( $this->users as $user_id ) {
			$this->react( $post_id, $user_id );
			$this->react( $comment_id, $user_id, 0, 'activity_comment' );
		}
		$this->assert_item_counts( 'activity', $post_id, array( $this->like_id => 2 ) );
		$this->assert_item_counts( 'activity_comment', $comment_id, array( $this->like_id => 2 ) );
		$this->assertSame( 2, $this->shown_count( 'activity', $post_id ) );
		$this->assertSame( 2, $this->shown_count( 'activity_comment', $comment_id ) );

		// Responses of the post and of the comment kept by the App API cache.
		$api_cache = $this->api_cache();
		$api_cache->set( 'prod-11122-post', 'cached', HOUR_IN_SECONDS, 'bp-activity_' . $post_id );
		$api_cache->set( 'prod-11122-comment', 'cached', HOUR_IN_SECONDS, 'bp-activity_' . $comment_id );
		$api_cache->set( 'prod-11122-other', 'cached', HOUR_IN_SECONDS, 'bp-activity_' . ( $comment_id + 1000 ) );
		$this->assertSame( 'cached', $api_cache->get( 'prod-11122-post', 0, get_current_blog_id(), 'bp-activity_' . $post_id ) );
		$this->assertSame( 'cached', $api_cache->get( 'prod-11122-comment', 0, get_current_blog_id(), 'bp-activity_' . $comment_id ) );

		$recounted = array();
		$listener  = function ( $item_type, $item_ids ) use ( &$recounted ) {
			$recounted[] = array( $item_type, $item_ids );
		};
		add_action( 'bb_reaction_after_recount_items', $listener, 10, 2 );
		$this->delete_member( $this->users[1] );
		remove_action( 'bb_reaction_after_recount_items', $listener, 10 );

		// The recount is announced once per item type, with the recounted items.
		$this->assertCount( 2, $recounted );
		$this->assertContains( array( 'activity', array( $post_id ) ), $recounted );
		$this->assertContains( array( 'activity_comment', array( $comment_id ) ), $recounted );

		// Two items are recounted in the request, nothing is left for the queue.
		$this->assertSame( array(), $this->queued_recounts() );
		$this->assert_item_counts( 'activity', $post_id, array( $this->like_id => 1 ) );
		$this->assert_item_counts( 'activity_comment', $comment_id, array( $this->like_id => 1 ) );
		$this->assertSame( 1, $this->shown_count( 'activity', $post_id ) );
		$this->assertSame( 1, $this->shown_count( 'activity_comment', $comment_id ) );

		// The cached responses of the recounted post and comment are dropped, that of another activity is kept.
		$this->assertFalse( $api_cache->get( 'prod-11122-post', 0, get_current_blog_id(), 'bp-activity_' . $post_id ) );
		$this->assertFalse( $api_cache->get( 'prod-11122-comment', 0, get_current_blog_id(), 'bp-activity_' . $comment_id ) );
		$this->assertSame( 'cached', $api_cache->get( 'prod-11122-other', 0, get_current_blog_id(), 'bp-activity_' . ( $comment_id + 1000 ) ) );
	}

	/**
	 * A member who reacted to many items is recounted by queued jobs, in batches, and a job can run twice.
	 */
	public function test_deleting_a_member_with_many_reactions_queues_the_recount() {
		$items = array();
		for ( $i = 0; $i < 52; $i++ ) {
			$items[ $i ] = $this->create_activity();
			$this->react( $items[ $i ], $this->users[0] );
			$this->react( $items[ $i ], $this->users[1] );
		}
		$comment_id = (int) bp_activity_new_comment(
			array(
				'activity_id' => $items[0],
				'user_id'     => $this->users[0],
				'content'     => 'PROD-11122 comment',
			)
		);
		$this->react( $comment_id, $this->users[1], 0, 'activity_comment' );

		// The queue is started by a request to the site: keep it inside the test.
		$requests = 0;
		$block    = function () use ( &$requests ) {
			++$requests;

			return new WP_Error( 'prod_11122', 'No requests in tests.' );
		};
		add_filter( 'pre_http_request', $block );
		$this->delete_member( $this->users[1] );
		remove_filter( 'pre_http_request', $block );

		$this->assertSame( 0, (int) $this->reaction->bb_get_user_reactions_count( array( 'user_id' => $this->users[1] ) ) );
		$this->assertGreaterThan( 0, $requests, 'The queue was not started.' );

		// Nothing was recounted in the delete request.
		$this->assertSame( 2, (int) $this->stored( 'total_item_reactions_count', 'activity', $items[0] ) );
		$this->assertSame( 1, (int) $this->stored( 'total_item_reactions_count', 'activity_comment', $comment_id ) );

		$jobs = $this->queued_recounts();
		$this->assertCount( 3, $jobs );
		$queued = array();
		foreach ( $jobs as $job ) {
			$this->assertSame( 'bb_reaction_recount_items', $job['callback'] );
			$this->assertLessThanOrEqual( 50, count( $job['args'][1] ) );
			$queued[ $job['args'][0] ] = array_merge( isset( $queued[ $job['args'][0] ] ) ? $queued[ $job['args'][0] ] : array(), $job['args'][1] );
		}
		sort( $queued['activity'] );
		$this->assertSame( $items, $queued['activity'] );
		$this->assertSame( array( $comment_id ), $queued['activity_comment'] );

		// Run the jobs the way BB_Background_Updater::task() does, twice.
		for ( $run = 0; $run < 2; $run++ ) {
			foreach ( $jobs as $job ) {
				$this->assertFalse( (bool) call_user_func_array( $job['callback'], $job['args'] ), 'The job asked to run again.' );
			}
			foreach ( array( $items[0], $items[51] ) as $item_id ) {
				$this->assert_item_counts( 'activity', $item_id, array( $this->like_id => 1 ) );
				$this->assertSame( 1, $this->shown_count( 'activity', $item_id ) );
			}
			$this->assertSame( 0, (int) $this->stored( 'total_item_reactions_count', 'activity_comment', $comment_id ) );
			$this->assertSame( 0, $this->shown_count( 'activity_comment', $comment_id ) );
		}
	}

	/**
	 * Deleting a member who never reacted recounts and queues nothing.
	 */
	public function test_deleting_a_member_without_reactions_recounts_nothing() {
		global $wpdb;

		$post_id = $this->create_activity();
		$this->react( $post_id, $this->users[0] );

		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			$queries[] = $query;

			return $query;
		};
		add_filter( 'query', $capture );
		$this->delete_member( $this->users[1] );
		remove_filter( 'query', $capture );

		$this->assertSame( array(), $this->queued_recounts() );
		$this->assertSame( array(), array_values( preg_grep( '/^\s*(INSERT|UPDATE|REPLACE|DELETE)\b.*' . preg_quote( BB_Reaction::$reaction_data_table, '/' ) . '/is', $queries ) ) );
		$this->assert_item_counts( 'activity', $post_id, array( $this->like_id => 1 ) );
		$this->assertSame( 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . BB_Reaction::$reaction_data_table . " WHERE rel2 = '0' AND name != 'total_reactions_count'" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Removing the reaction of a member from one item recounts that item only, in the request.
	 */
	public function test_removal_from_one_item_recounts_that_item_only() {
		$first  = $this->create_activity();
		$second = $this->create_activity();
		foreach ( array( $first, $second ) as $item_id ) {
			$this->react( $item_id, $this->users[0] );
			$this->react( $item_id, $this->users[1] );
		}

		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			$queries[] = $query;

			return $query;
		};
		add_filter( 'query', $capture );
		$removed = $this->reaction->bb_remove_user_item_reactions(
			array(
				'item_id'   => $first,
				'item_type' => 'activity',
				'user_id'   => $this->users[1],
			)
		);
		remove_filter( 'query', $capture );

		$this->assertSame( 1, $removed );
		$this->assertSame( array(), $this->queued_recounts() );
		$this->assertSame( array(), array_values( preg_grep( '/SELECT\s+DISTINCT\s+item_type/i', $queries ) ), 'The removal looked up the items of its rows.' );
		$this->assertSame( array(), array_values( preg_grep( "/(INSERT|UPDATE)\b.*" . preg_quote( BB_Reaction::$reaction_data_table, '/' ) . ".*rel2['`]?\s*=\s*'?{$second}\b/is", $queries ) ), 'Another item was recounted.' );
		$this->assert_item_counts( 'activity', $first, array( $this->like_id => 1 ) );
		$this->assert_item_counts( 'activity', $second, array( $this->like_id => 2 ) );
	}
}
