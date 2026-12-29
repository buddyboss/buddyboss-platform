<?php
/**
 * BP_Moderation::get_moderation_reporters() and the `bp_moderation_reporters` cache.
 *
 * @group moderation
 * @group moderation_reporters
 */
class BB_Tests_Moderation_Get_Moderation_Reporters extends BP_UnitTestCase {

	/**
	 * Moderation record ID.
	 *
	 * @var int
	 */
	protected $moderation_id = 0;

	/**
	 * Users who reported the member (user_report = 1).
	 *
	 * @var int[]
	 */
	protected $reporter_ids = array();

	/**
	 * Users who blocked the member (user_report = 0).
	 *
	 * @var int[]
	 */
	protected $blocker_ids = array();

	/**
	 * Member the record is about.
	 *
	 * @var int
	 */
	protected $member_id = 0;

	/**
	 * Create one member record with two reports and two blocks.
	 */
	public function set_up() {
		parent::set_up();

		global $wpdb;
		$bp = buddypress();

		$this->member_id = self::factory()->user->create();

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$bp->moderation->table_name,
			array(
				'item_id'        => $this->member_id,
				'item_type'      => BP_Moderation_Members::$moderation_type,
				'hide_sitewide'  => 0,
				'hide_parent'    => 0,
				'user_suspended' => 0,
				'reported'       => 1,
				'user_report'    => 1,
				'last_updated'   => current_time( 'mysql' ),
				'blog_id'        => get_current_blog_id(),
			)
		);
		$this->moderation_id = (int) $wpdb->insert_id;

		$this->reporter_ids = self::factory()->user->create_many( 2 );
		$this->blocker_ids  = self::factory()->user->create_many( 2 );

		foreach ( $this->reporter_ids as $user_id ) {
			$this->add_row( $user_id, 1 );
		}
		foreach ( $this->blocker_ids as $user_id ) {
			$this->add_row( $user_id, 0 );
		}

		wp_cache_delete( $this->moderation_id, 'bp_moderation_reporters' );
	}

	/**
	 * Insert a report or block row for the record.
	 *
	 * @param int $user_id     Reporting or blocking user.
	 * @param int $user_report 1 for a report, 0 for a block.
	 */
	protected function add_row( $user_id, $user_report ) {
		global $wpdb;
		$bp = buddypress();

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$bp->moderation->table_name_reports,
			array(
				'moderation_id' => $this->moderation_id,
				'user_id'       => $user_id,
				'content'       => '',
				'date_created'  => current_time( 'mysql' ),
				'category_id'   => 0,
				'user_report'   => $user_report,
			)
		);
	}

	/**
	 * Sorted user IDs of a reporter list.
	 *
	 * @param array $reporters Rows from get_moderation_reporters().
	 *
	 * @return int[]
	 */
	protected function user_ids( $reporters ) {
		$ids = array_map( 'intval', wp_list_pluck( (array) $reporters, 'user_id' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * Every report and block row of the record.
	 *
	 * @return int[]
	 */
	protected function all_ids() {
		$ids = array_merge( $this->reporter_ids, $this->blocker_ids );
		sort( $ids );

		return $ids;
	}

	/**
	 * The Flagged Members screen reads reports, then blocks; a later read without
	 * arguments still returns every row.
	 */
	public function test_user_repoted_reads_do_not_replace_the_full_list() {
		$reports = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_repoted' => true ) );
		$blocks  = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_repoted' => false ) );

		$this->assertSame( $this->sorted( $this->reporter_ids ), $this->user_ids( $reports ) );
		$this->assertSame( $this->sorted( $this->blocker_ids ), $this->user_ids( $blocks ) );
		$this->assertSame( $this->all_ids(), $this->user_ids( BP_Moderation::get_moderation_reporters( $this->moderation_id ) ) );
	}

	/**
	 * A read narrowed to one member (REST list for that member) does not leave
	 * only that member's row for the next read without arguments.
	 */
	public function test_user_id_read_does_not_replace_the_full_list() {
		$own = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_id' => $this->blocker_ids[0] ) );

		$this->assertSame( array( $this->blocker_ids[0] ), $this->user_ids( $own ) );
		$this->assertSame( $this->all_ids(), $this->user_ids( BP_Moderation::get_moderation_reporters( $this->moderation_id ) ) );
	}

	/**
	 * Same through BP_Moderation::get() with display_reporters and a user_id.
	 */
	public function test_get_with_user_id_does_not_replace_the_full_list() {
		BP_Moderation::get(
			array(
				'user_id'           => $this->blocker_ids[1],
				'in'                => array( $this->moderation_id ),
				'display_reporters' => true,
			)
		);

		$this->assertSame( $this->all_ids(), $this->user_ids( BP_Moderation::get_moderation_reporters( $this->moderation_id ) ) );
	}

	/**
	 * A filtered read leaves the cached full list in place.
	 */
	public function test_filtered_read_keeps_cached_full_list() {
		BP_Moderation::get_moderation_reporters( $this->moderation_id );
		$blocks = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_repoted' => false ) );

		$cached = wp_cache_get( $this->moderation_id, 'bp_moderation_reporters' );

		$this->assertSame( $this->sorted( $this->blocker_ids ), $this->user_ids( $blocks ) );
		$this->assertSame( $this->all_ids(), $this->user_ids( $cached ) );
	}

	/**
	 * With the full list already cached, narrowed reads still return only the
	 * narrowed rows (a member sees only their own row, the Flagged Members
	 * screen only reports or only blocks).
	 */
	public function test_filtered_reads_ignore_a_warm_full_list() {
		$this->assertSame( $this->all_ids(), $this->user_ids( BP_Moderation::get_moderation_reporters( $this->moderation_id ) ) );

		$own     = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_id' => $this->reporter_ids[1] ) );
		$reports = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_repoted' => true ) );
		$blocks  = BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_repoted' => false ) );

		$this->assertSame( array( (int) $this->reporter_ids[1] ), $this->user_ids( $own ) );
		$this->assertSame( $this->sorted( $this->reporter_ids ), $this->user_ids( $reports ) );
		$this->assertSame( $this->sorted( $this->blocker_ids ), $this->user_ids( $blocks ) );
	}

	/**
	 * A repeated read without arguments is served from the cache.
	 */
	public function test_repeated_full_read_runs_no_query() {
		global $wpdb;

		BP_Moderation::get_moderation_reporters( $this->moderation_id );

		$queries   = $wpdb->num_queries;
		$reporters = BP_Moderation::get_moderation_reporters( $this->moderation_id );

		$this->assertSame( $queries, $wpdb->num_queries );
		$this->assertSame( $this->all_ids(), $this->user_ids( $reporters ) );
	}

	/**
	 * The full list is still cached, and an argument that filters nothing
	 * (BP_Moderation::get() passes user_id = false) still stores it.
	 */
	public function test_unfiltered_reads_are_cached() {
		BP_Moderation::get_moderation_reporters( $this->moderation_id, array( 'user_id' => false ) );
		$this->assertSame( $this->all_ids(), $this->user_ids( wp_cache_get( $this->moderation_id, 'bp_moderation_reporters' ) ) );

		wp_cache_delete( $this->moderation_id, 'bp_moderation_reporters' );

		BP_Moderation::get_moderation_reporters( $this->moderation_id );
		$this->assertSame( $this->all_ids(), $this->user_ids( wp_cache_get( $this->moderation_id, 'bp_moderation_reporters' ) ) );
	}

	/**
	 * Saving a moderation item still clears the cached list, so a new row shows up.
	 */
	public function test_cached_list_is_cleared_after_save() {
		BP_Moderation::get_moderation_reporters( $this->moderation_id );

		$new_user = self::factory()->user->create();
		$this->add_row( $new_user, 1 );

		$moderation            = new BP_Moderation();
		$moderation->id        = $this->moderation_id;
		$moderation->item_id   = $this->member_id;
		$moderation->item_type = BP_Moderation_Members::$moderation_type;
		do_action_ref_array( 'bp_moderation_after_save', array( &$moderation ) );

		$expected = array_merge( $this->all_ids(), array( $new_user ) );
		sort( $expected );

		$this->assertSame( $expected, $this->user_ids( BP_Moderation::get_moderation_reporters( $this->moderation_id ) ) );
	}

	/**
	 * Sort a list of IDs.
	 *
	 * @param int[] $ids IDs.
	 *
	 * @return int[]
	 */
	protected function sorted( $ids ) {
		$ids = array_map( 'intval', $ids );
		sort( $ids );

		return $ids;
	}
}
