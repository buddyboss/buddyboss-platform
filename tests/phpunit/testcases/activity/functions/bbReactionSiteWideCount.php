<?php
/**
 * A reaction change counts the reactions of its own item only (PROD-11122).
 *
 * - Adding, changing or removing a reaction, deleting reacted activities and the favorites
 *   repair tool run no query over every reaction of the site, and leave the stored
 *   `total_reactions_count` alone.
 * - The stored counts and the summary of the item stay correct.
 * - BB_Reaction::bb_total_reactions_count() still counts the site when it is called.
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
}
