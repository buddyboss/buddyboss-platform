<?php
/**
 * Block list order and shown date — BP_Moderation::get() and the Blocked Members loop.
 *
 * A moderation record's shared `last_updated` moves whenever any member blocks the same person. A member's
 * own block list must be ordered by, and show, the member's own block date, so it does not reveal that
 * someone else blocked that person later.
 *
 * @group moderation
 * @group moderation_block_list
 */
class BB_Tests_Moderation_Block_List_Own_Date extends BP_UnitTestCase {

	/**
	 * Member who blocks B, then C.
	 *
	 * @var int
	 */
	protected $member_a = 0;

	/**
	 * Member blocked by A first, and later by D.
	 *
	 * @var int
	 */
	protected $member_b = 0;

	/**
	 * Member blocked by A second.
	 *
	 * @var int
	 */
	protected $member_c = 0;

	/**
	 * Member who blocks B after A blocked C.
	 *
	 * @var int
	 */
	protected $member_d = 0;

	/**
	 * Moderation record of B.
	 *
	 * @var int
	 */
	protected $record_b = 0;

	/**
	 * Moderation record of C.
	 *
	 * @var int
	 */
	protected $record_c = 0;

	/**
	 * SQL captured from `bp_moderation_paged_moderations_sql`.
	 *
	 * @var array
	 */
	protected $captured_sql = array();

	/**
	 * Member and page context replaced by a test.
	 *
	 * @var array
	 */
	protected $old_context = array();

	/**
	 * Ticket steps: A blocks B, then C; D blocks B. B's shared date is then D's block date.
	 */
	public function set_up() {
		parent::set_up();

		$bp                = buddypress();
		$this->old_context = array(
			'displayed_user_id' => isset( $bp->displayed_user->id ) ? $bp->displayed_user->id : 0,
			'current_action'    => $bp->current_action,
		);

		$this->member_a = self::factory()->user->create();
		$this->member_b = self::factory()->user->create();
		$this->member_c = self::factory()->user->create();
		$this->member_d = self::factory()->user->create();

		$this->record_b = $this->add_record( $this->member_b, '2026-01-03 10:00:00' );
		$this->record_c = $this->add_record( $this->member_c, '2026-01-02 10:00:00' );

		$this->add_report( $this->record_b, $this->member_a, '2026-01-01 10:00:00' );
		$this->add_report( $this->record_c, $this->member_a, '2026-01-02 10:00:00' );
		$this->add_report( $this->record_b, $this->member_d, '2026-01-03 10:00:00' );
	}

	/**
	 * Restore the page context and the SQL capture.
	 */
	public function tear_down() {
		$bp                     = buddypress();
		$bp->displayed_user->id = $this->old_context['displayed_user_id'];
		$bp->current_action     = $this->old_context['current_action'];

		remove_filter( 'bp_moderation_paged_moderations_sql', array( $this, 'capture_sql' ) );

		parent::tear_down();
	}

	/**
	 * Insert a member moderation record with a given shared date.
	 *
	 * @param int    $item_id      Blocked member ID.
	 * @param string $last_updated Shared last updated date.
	 *
	 * @return int Moderation ID.
	 */
	protected function add_record( $item_id, $last_updated ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			buddypress()->moderation->table_name,
			array(
				'item_id'        => $item_id,
				'item_type'      => BP_Moderation_Members::$moderation_type,
				'hide_sitewide'  => 0,
				'hide_parent'    => 0,
				'user_suspended' => 0,
				'reported'       => 1,
				'last_updated'   => $last_updated,
				'blog_id'        => get_current_blog_id(),
			)
		);

		bp_core_reset_incrementor( 'bp_moderation' );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Insert a block (user_report 0) or member report (user_report 1) row.
	 *
	 * @param int    $moderation_id Moderation ID.
	 * @param int    $user_id       Member who blocks or reports.
	 * @param string $date          Date of the row.
	 * @param int    $user_report   1 for a member report, 0 for a block.
	 */
	protected function add_report( $moderation_id, $user_id, $date, $user_report = 0 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			buddypress()->moderation->table_name_reports,
			array(
				'moderation_id' => $moderation_id,
				'user_id'       => $user_id,
				'content'       => '',
				'date_created'  => $date,
				'category_id'   => 0,
				'user_report'   => $user_report,
			)
		);

		bp_core_reset_incrementor( 'bp_moderation' );
	}

	/**
	 * Moderation IDs of a member list.
	 *
	 * @param array $args Arguments for BP_Moderation::get().
	 *
	 * @return array
	 */
	protected function get_list( $args ) {
		return BP_Moderation::get(
			array_merge(
				array(
					'in_types'    => array( BP_Moderation_Members::$moderation_type ),
					'fields'      => 'ids',
					'per_page'    => 0,
					'count_total' => true,
				),
				$args
			)
		);
	}

	/**
	 * Capture the paged moderation SQL.
	 *
	 * @param string $sql SQL.
	 *
	 * @return string
	 */
	public function capture_sql( $sql ) {
		$this->captured_sql[] = $sql;

		return $sql;
	}

	/**
	 * Format a date the way the Blocked Members screen prints it.
	 *
	 * @param string $date MySQL date.
	 *
	 * @return string
	 */
	protected function shown( $date ) {
		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $date ) );
	}

	/**
	 * Run the Blocked Members loop as the displayed member's own screen and collect ID => shown date.
	 *
	 * @param int $viewer Member viewing their own Blocked Members screen.
	 *
	 * @return array
	 */
	protected function render_blocked_members_screen( $viewer ) {
		global $moderation_template;

		self::set_current_user( $viewer );

		$bp                     = buddypress();
		$bp->displayed_user->id = $viewer;
		$bp->current_action     = 'blocked-members';

		$rows = array();
		if ( bp_has_moderation() ) {
			while ( bp_moderation() ) {
				bp_the_moderation();
				$rows[ (int) $moderation_template->moderation->id ] = bp_get_moderation_last_updated();
			}
		}

		return $rows;
	}

	/**
	 * Ticket steps: A's list shows C (blocked later by A) above B, although D blocked B after that.
	 */
	public function test_member_list_is_ordered_by_own_block_date_desc() {
		$list = $this->get_list( array( 'user_id' => $this->member_a ) );

		$this->assertSame( array( $this->record_c, $this->record_b ), array_map( 'intval', $list['moderations'] ) );
		$this->assertSame( 2, (int) $list['total'] );
	}

	/**
	 * Ascending order reverses the member's own order.
	 */
	public function test_member_list_is_ordered_by_own_block_date_asc() {
		$list = $this->get_list(
			array(
				'user_id' => $this->member_a,
				'sort'    => 'ASC',
			)
		);

		$this->assertSame( array( $this->record_b, $this->record_c ), array_map( 'intval', $list['moderations'] ) );
	}

	/**
	 * One item per page: pages follow the own order with no duplicate or missing row, and the total is unchanged.
	 */
	public function test_member_list_paging_keeps_own_order_and_total() {
		$page_1 = $this->get_list(
			array(
				'user_id'  => $this->member_a,
				'per_page' => 1,
				'page'     => 1,
			)
		);
		$page_2 = $this->get_list(
			array(
				'user_id'  => $this->member_a,
				'per_page' => 1,
				'page'     => 2,
			)
		);

		$this->assertSame( array( $this->record_c ), array_map( 'intval', $page_1['moderations'] ) );
		$this->assertSame( array( $this->record_b ), array_map( 'intval', $page_2['moderations'] ) );
		$this->assertSame( 2, (int) $page_1['total'] );
		$this->assertSame( 2, (int) $page_2['total'] );
		$this->assertTrue( $page_1['has_more_items'] );
		$this->assertFalse( $page_2['has_more_items'] );
	}

	/**
	 * A member report list (user_report) is ordered by the member's own report date, not by block rows.
	 */
	public function test_member_report_list_is_ordered_by_own_report_date() {
		global $wpdb;

		// A reports C first and B later; D reports C last, which moves C's shared date.
		$this->add_report( $this->record_c, $this->member_a, '2026-01-05 10:00:00', 1 );
		$this->add_report( $this->record_b, $this->member_a, '2026-01-06 10:00:00', 1 );
		$this->add_report( $this->record_c, $this->member_d, '2026-01-07 10:00:00', 1 );
		$wpdb->update( buddypress()->moderation->table_name, array( 'last_updated' => '2026-01-07 10:00:00' ), array( 'id' => $this->record_c ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		bp_core_reset_incrementor( 'bp_moderation' );

		$list = $this->get_list(
			array(
				'user_id'     => $this->member_a,
				'user_report' => 1,
			)
		);

		$this->assertSame( array( $this->record_b, $this->record_c ), array_map( 'intval', $list['moderations'] ) );
	}

	/**
	 * Ordering by ID with a user ID keeps the ID order and the same SQL.
	 */
	public function test_order_by_id_is_unchanged() {
		add_filter( 'bp_moderation_paged_moderations_sql', array( $this, 'capture_sql' ) );

		$list = $this->get_list(
			array(
				'user_id'  => $this->member_a,
				'order_by' => 'id',
			)
		);

		$this->assertSame( array( $this->record_c, $this->record_b ), array_map( 'intval', $list['moderations'] ) );
		$this->assertStringContainsString( 'ORDER BY ms.id DESC, ms.id DESC', end( $this->captured_sql ) );
		$this->assertStringNotContainsString( 'mro.', end( $this->captured_sql ) );
	}

	/**
	 * A list without a user ID keeps ordering by the shared date.
	 */
	public function test_list_without_user_id_keeps_shared_order() {
		add_filter( 'bp_moderation_paged_moderations_sql', array( $this, 'capture_sql' ) );

		$list = $this->get_list( array() );

		$this->assertSame( array( $this->record_b, $this->record_c ), array_map( 'intval', $list['moderations'] ) );
		$this->assertStringContainsString( 'ORDER BY ms.last_updated DESC, ms.id DESC', end( $this->captured_sql ) );
		$this->assertStringNotContainsString( 'mro.', end( $this->captured_sql ) );
	}

	/**
	 * The Blocked Members screen shows each row with the member's own block date, in the same order.
	 */
	public function test_blocked_members_screen_shows_own_block_date() {
		$rows = $this->render_blocked_members_screen( $this->member_a );

		$this->assertSame( array( $this->record_c, $this->record_b ), array_keys( $rows ) );
		$this->assertSame( $this->shown( '2026-01-02 10:00:00' ), $rows[ $this->record_c ] );
		$this->assertSame( $this->shown( '2026-01-01 10:00:00' ), $rows[ $this->record_b ] );
	}

	/**
	 * The screen does not change the record's shared date, which other screens keep reading.
	 */
	public function test_blocked_members_screen_keeps_shared_last_updated() {
		global $moderation_template;

		$this->render_blocked_members_screen( $this->member_a );

		$shared = wp_list_pluck( $moderation_template->moderations, 'last_updated', 'id' );

		$this->assertSame( '2026-01-03 10:00:00', $shared[ $this->record_b ] );
		$this->assertSame( '2026-01-02 10:00:00', $shared[ $this->record_c ] );
	}

	/**
	 * A moderator's own Blocked Members screen also shows the moderator's own block date.
	 */
	public function test_moderator_blocked_members_screen_shows_own_block_date() {
		$moderator = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->add_report( $this->record_b, $moderator, '2026-01-01 08:00:00' );

		$rows = $this->render_blocked_members_screen( $moderator );

		$this->assertSame( array( $this->record_b ), array_keys( $rows ) );
		$this->assertSame( $this->shown( '2026-01-01 08:00:00' ), $rows[ $this->record_b ] );
	}

	/**
	 * A loop without a user ID still shows the shared date.
	 */
	public function test_loop_without_user_id_shows_shared_date() {
		global $moderation_template;

		self::set_current_user( $this->member_a );

		$rows = array();
		if ( bp_has_moderation( array( 'in_types' => array( BP_Moderation_Members::$moderation_type ) ) ) ) {
			while ( bp_moderation() ) {
				bp_the_moderation();
				$rows[ (int) $moderation_template->moderation->id ] = bp_get_moderation_last_updated();
			}
		}

		$this->assertSame( $this->shown( '2026-01-03 10:00:00' ), $rows[ $this->record_b ] );
		$this->assertSame( $this->shown( '2026-01-02 10:00:00' ), $rows[ $this->record_c ] );
	}

	/**
	 * Showing the own dates costs one query per page, whatever the number of rows.
	 */
	public function test_blocked_members_screen_reads_own_dates_in_one_query() {
		global $wpdb;

		$this->add_report( $this->add_record( self::factory()->user->create(), '2026-01-04 10:00:00' ), $this->member_a, '2026-01-04 10:00:00' );

		$queries = array();
		$capture = function ( $query ) use ( &$queries ) {
			if ( false !== strpos( $query, 'MAX( date_created ) AS last_block' ) ) {
				$queries[] = $query;
			}

			return $query;
		};
		add_filter( 'query', $capture );

		$rows = $this->render_blocked_members_screen( $this->member_a );

		remove_filter( 'query', $capture );

		$this->assertCount( 3, $rows );
		$this->assertCount( 1, $queries );
	}
}
