<?php
/**
 * Spam comment IDs of a feed page are looked up in one query (PROD-9838).
 *
 * - append_comments() loads the spam comment IDs of every activity on the page in a
 *   single query instead of one query per activity, and only when a comment tree or count
 *   that is not cached needs them.
 * - A reply to a spam comment (an orphan) is still shown at the root of its activity and
 *   counted in its top-level count, with and without `exclude_childrens`.
 * - Saving a comment drops the spam IDs kept for its activity, so a comment marked as spam
 *   later in the same request is reflected the next time comments are appended.
 *
 * @group activity
 * @group get_activity_comments
 * @group PROD-9838
 */
class BB_Tests_Activity_Spam_Comment_Ids extends BP_UnitTestCase {

	/**
	 * Fixture ids, per activity: 'a' activity, 's' spam top-level comment,
	 * 'r' reply to the spam comment, 'h' ham top-level comment.
	 *
	 * @var array[]
	 */
	protected $fixture = array();

	/**
	 * Queries captured while the capture filter is on.
	 *
	 * @var string[]
	 */
	protected $queries = array();

	/**
	 * Reset the request state the code under test keeps.
	 */
	public function set_up() {
		parent::set_up();

		$this->reset_request_state();
	}

	/**
	 * Remove the capture filter and reset the request state.
	 */
	public function tear_down() {
		remove_filter( 'query', array( $this, 'capture' ) );

		$this->reset_request_state();

		parent::tear_down();
	}

	/**
	 * Clear the spam comment IDs and loaded comments kept for the request.
	 */
	protected function reset_request_state() {
		foreach ( array( 'spam_comment_ids', 'pending_spam_comment_ids' ) as $name ) {
			if ( ! property_exists( 'BP_Activity_Activity', $name ) ) {
				continue;
			}

			$property = new ReflectionProperty( 'BP_Activity_Activity', $name );
			$property->setAccessible( true );
			$property->setValue( null, array() );
		}

		BP_Activity_Activity::bb_reset_loaded_comments();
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
	 * Run a callback and return its result and the spam comment ID lookups it ran.
	 *
	 * Matches the lookup by activity (one ID or a list of IDs), not the spam lookup by
	 * comment the bulk child count runs.
	 *
	 * @param callable $callback Callback.
	 *
	 * @return array Result, then the spam ID queries.
	 */
	protected function run_capturing_spam_lookups( $callback ) {
		$this->queries = array();
		add_filter( 'query', array( $this, 'capture' ) );
		$result = $callback();
		remove_filter( 'query', array( $this, 'capture' ) );

		$lookups = array_values(
			array_filter(
				$this->queries,
				static function ( $query ) {
					return (bool) preg_match( "/WHERE type = 'activity_comment' AND item_id (IN \\([^)]*\\)|= \\d+) AND is_spam = 1/", $query );
				}
			)
		);

		return array( $result, $lookups );
	}

	/**
	 * Create activities, each with a top-level comment that has a reply and a second
	 * top-level comment.
	 *
	 * @param int  $count Number of activities.
	 * @param bool $spam  Whether to mark each first top-level comment as spam.
	 */
	protected function create_fixture( $count, $spam = true ) {
		global $wpdb;

		$user_id = self::factory()->user->create();
		$table   = buddypress()->activity->table_name;

		for ( $i = 0; $i < $count; $i++ ) {
			$activity_id = self::factory()->activity->create(
				array(
					'type'    => 'activity_update',
					'user_id' => $user_id,
				)
			);

			$s = bp_activity_new_comment(
				array(
					'user_id'     => $user_id,
					'activity_id' => $activity_id,
					'content'     => 'spam ' . $i,
				)
			);
			$r = bp_activity_new_comment(
				array(
					'user_id'     => $user_id,
					'activity_id' => $activity_id,
					'parent_id'   => $s,
					'content'     => 'reply ' . $i,
				)
			);
			$h = bp_activity_new_comment(
				array(
					'user_id'     => $user_id,
					'activity_id' => $activity_id,
					'content'     => 'ham ' . $i,
				)
			);

			// The threading depth setting can re-parent a reply on save; pin r under s.
			$wpdb->update( $table, array( 'secondary_item_id' => $s ), array( 'id' => $r ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( $spam ) {
				$wpdb->update( $table, array( 'is_spam' => 1 ), array( 'id' => $s ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}

			$this->fixture[] = array(
				'a' => $activity_id,
				's' => $s,
				'r' => $r,
				'h' => $h,
			);
		}

		wp_cache_flush();
		foreach ( $this->fixture as $ids ) {
			BP_Activity_Activity::rebuild_activity_comment_tree( $ids['a'] );
		}
		wp_cache_flush();

		// Creating the comments may have looked spam IDs up before the direct updates above.
		$this->reset_request_state();
	}

	/**
	 * The fixture activities as loaded for a feed.
	 *
	 * @return BP_Activity_Activity[]
	 */
	protected function activities() {
		$activities = array();
		foreach ( $this->fixture as $ids ) {
			$activities[] = new BP_Activity_Activity( $ids['a'] );
		}

		return $activities;
	}

	/**
	 * `exclude_childrens` true (a top-level page) and false (the full tree).
	 *
	 * @return array
	 */
	public function data_exclude_childrens() {
		return array(
			'top-level page' => array( true ),
			'full tree'      => array( false ),
		);
	}

	/**
	 * One spam ID lookup per page, and replies to spam comments stay at the root and count
	 * as top-level comments.
	 *
	 * @dataProvider data_exclude_childrens
	 *
	 * @param bool $exclude_childrens Whether only top-level comments are loaded.
	 */
	public function test_append_comments_looks_up_spam_ids_once_per_page( $exclude_childrens ) {
		$this->create_fixture( 3 );

		list( $activities, $lookups ) = $this->run_capturing_spam_lookups(
			function () use ( $exclude_childrens ) {
				return BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', $exclude_childrens );
			}
		);

		$this->assertCount( 1, $lookups, 'The spam comment IDs of every activity on the page are loaded in one query.' );

		foreach ( $this->fixture as $index => $ids ) {
			$activity = $activities[ $index ];
			$root_ids = array_map( 'intval', array_keys( (array) $activity->children ) );
			sort( $root_ids );

			$expected = array( (int) $ids['r'], (int) $ids['h'] );
			sort( $expected );

			$this->assertSame( $expected, $root_ids, 'The reply to the spam comment sits at the root, the spam comment is left out.' );
			$this->assertSame( 2, (int) $activity->top_level_count, 'The reply to the spam comment counts as a top-level comment.' );
			$this->assertSame( 2, (int) $activity->all_child_count, 'The spam comment is not counted.' );
		}
	}

	/**
	 * In a later request, with the comment trees and counts of the page cached, the spam IDs
	 * are not looked up for the full tree, and once for a top-level page, whose comments are
	 * queried each time.
	 *
	 * @dataProvider data_exclude_childrens
	 *
	 * @param bool $exclude_childrens Whether only top-level comments are loaded.
	 */
	public function test_cached_page_looks_up_spam_ids_only_when_comments_are_queried( $exclude_childrens ) {
		$this->create_fixture( 3 );

		BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', $exclude_childrens );

		// A later request: the request state is gone, the object cache is kept.
		$this->reset_request_state();
		$activities = $this->activities();

		list( $activities, $lookups ) = $this->run_capturing_spam_lookups(
			function () use ( $activities, $exclude_childrens ) {
				return BP_Activity_Activity::append_comments( $activities, 'ham_only', $exclude_childrens );
			}
		);

		$this->assertCount( $exclude_childrens ? 1 : 0, $lookups );

		foreach ( $this->fixture as $index => $ids ) {
			$root_ids = array_map( 'intval', array_keys( (array) $activities[ $index ]->children ) );
			sort( $root_ids );

			$expected = array( (int) $ids['r'], (int) $ids['h'] );
			sort( $expected );

			$this->assertSame( $expected, $root_ids );
			$this->assertSame( 2, (int) $activities[ $index ]->top_level_count );
		}
	}

	/**
	 * A page without spam comments still looks the spam IDs up once, and appending the same
	 * activities again in the request does not look them up again.
	 */
	public function test_spam_ids_are_kept_for_the_request() {
		$this->create_fixture( 2, false );

		list( , $lookups ) = $this->run_capturing_spam_lookups(
			function () {
				return BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', true );
			}
		);
		$this->assertCount( 1, $lookups );

		wp_cache_flush();
		BP_Activity_Activity::bb_reset_loaded_comments();

		list( $activities, $lookups ) = $this->run_capturing_spam_lookups(
			function () {
				return BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', true );
			}
		);
		$this->assertCount( 0, $lookups, 'The spam IDs loaded earlier in the request are reused.' );

		foreach ( $this->fixture as $index => $ids ) {
			$this->assertSame( array( (int) $ids['s'], (int) $ids['h'] ), array_map( 'intval', array_keys( (array) $activities[ $index ]->children ) ) );
			$this->assertSame( 2, (int) $activities[ $index ]->top_level_count );
		}
	}

	/**
	 * Marking a comment as spam and saving it in the same request drops the spam IDs kept
	 * for its activity, so its reply moves to the root the next time comments are appended.
	 */
	public function test_saving_a_comment_refreshes_the_spam_ids_of_its_activity() {
		$this->create_fixture( 2, false );

		$before = BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', true );
		$first  = $this->fixture[0];
		$this->assertSame( array( (int) $first['s'], (int) $first['h'] ), array_map( 'intval', array_keys( (array) $before[0]->children ) ) );

		$comment = new BP_Activity_Activity( $first['s'] );
		bp_activity_mark_as_spam( $comment );
		$comment->save();

		wp_cache_flush();
		BP_Activity_Activity::bb_reset_loaded_comments();

		list( $after, $lookups ) = $this->run_capturing_spam_lookups(
			function () {
				return BP_Activity_Activity::append_comments( $this->activities(), 'ham_only', true );
			}
		);

		$this->assertCount( 1, $lookups, 'Only the activity whose comment was saved is looked up again.' );
		$this->assertStringContainsString( (string) (int) $first['a'], $lookups[0] );

		$root_ids = array_map( 'intval', array_keys( (array) $after[0]->children ) );
		sort( $root_ids );
		$expected = array( (int) $first['r'], (int) $first['h'] );
		sort( $expected );

		$this->assertSame( $expected, $root_ids, 'The reply to the comment just marked as spam moves to the root.' );
		$this->assertSame( 2, (int) $after[0]->top_level_count );

		// The other activity is unchanged.
		$second = $this->fixture[1];
		$this->assertSame( array( (int) $second['s'], (int) $second['h'] ), array_map( 'intval', array_keys( (array) $after[1]->children ) ) );
	}
}
