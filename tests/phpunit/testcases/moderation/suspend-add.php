<?php
/**
 * BP_Core_Suspend::add_suspend() — suspend row ID used for details rows and returned.
 *
 * @group moderation
 * @group moderation_suspend
 */
class BB_Tests_Moderation_Suspend_Add extends BP_UnitTestCase {

	/**
	 * Suspend table name.
	 *
	 * @var string
	 */
	protected $suspend_table;

	/**
	 * Suspend details table name.
	 *
	 * @var string
	 */
	protected $details_table;

	/**
	 * Set up.
	 */
	public function setUp(): void {
		parent::setUp();

		$bp = buddypress();

		$this->suspend_table = "{$bp->table_prefix}bp_suspend";
		$this->details_table = "{$bp->table_prefix}bp_suspend_details";
	}

	/**
	 * Make the next suspend row ID differ from the next details row ID.
	 *
	 * The defect only shows when a details row ID is not also the suspend row ID, so the
	 * auto-increment counters of the two tables are pushed apart first.
	 */
	protected function separate_auto_increments() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$this->details_table,
			array(
				'suspend_id' => 0,
				'user_id'    => 0,
			)
		);
		$next_details = (int) $wpdb->insert_id + 1;

		do {
			$wpdb->insert(
				$this->suspend_table,
				array(
					'item_id'   => wp_rand( 900000, 999999 ),
					'item_type' => 'bb_test_seed',
					'blog_id'   => get_current_blog_id(),
				)
			);
			$next_suspend = (int) $wpdb->insert_id + 1;
		} while ( $next_suspend === $next_details || $next_suspend === $next_details + 1 );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Suspend row ID of an item.
	 *
	 * @param int    $item_id   Item ID.
	 * @param string $item_type Item type.
	 *
	 * @return int
	 */
	protected function get_suspend_row_id( $item_id, $item_type ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$this->suspend_table} WHERE item_id = %d AND item_type = %s", $item_id, $item_type ) );
	}

	/**
	 * Details rows of the given members, user ID => suspend ID.
	 *
	 * @param array $user_ids Member IDs.
	 *
	 * @return array
	 */
	protected function get_details_suspend_ids( $user_ids ) {
		global $wpdb;

		$in = implode( ',', array_map( 'absint', $user_ids ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT user_id, suspend_id FROM {$this->details_table} WHERE user_id IN ({$in}) ORDER BY id ASC" );

		return array_map( 'intval', wp_list_pluck( $rows, 'suspend_id', 'user_id' ) );
	}

	/**
	 * A new suspend row with two members: both details rows point to it, and its ID is returned.
	 */
	public function test_new_row_with_two_members_uses_suspend_row_id() {
		$this->separate_auto_increments();

		$item_id = 880001;
		$users   = self::factory()->user->create_many( 2 );

		$returned = BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $item_id,
				'item_type'     => 'activity',
				'hide_sitewide' => 0,
				'blocked_user'  => $users,
			)
		);

		$suspend_id = $this->get_suspend_row_id( $item_id, 'activity' );
		$this->assertGreaterThan( 0, $suspend_id );

		$this->assertSame(
			array(
				$users[0] => $suspend_id,
				$users[1] => $suspend_id,
			),
			$this->get_details_suspend_ids( $users )
		);
		$this->assertSame( $suspend_id, $returned );
	}

	/**
	 * A new suspend row with one member returns the suspend row ID, not the details row ID.
	 */
	public function test_new_row_with_one_member_returns_suspend_row_id() {
		$this->separate_auto_increments();

		$item_id = 880002;
		$user_id = self::factory()->user->create();

		$returned = BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $item_id,
				'item_type'     => 'activity',
				'hide_sitewide' => 0,
				'blocked_user'  => $user_id,
			)
		);

		$suspend_id = $this->get_suspend_row_id( $item_id, 'activity' );

		$this->assertSame( array( $user_id => $suspend_id ), $this->get_details_suspend_ids( array( $user_id ) ) );
		$this->assertSame( $suspend_id, $returned );
	}

	/**
	 * An existing suspend row keeps its ID for new members and for the return value.
	 */
	public function test_existing_row_uses_and_returns_its_id() {
		$this->separate_auto_increments();

		$item_id = 880003;
		$users   = self::factory()->user->create_many( 3 );

		BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $item_id,
				'item_type'     => 'activity',
				'hide_sitewide' => 0,
				'blocked_user'  => array( $users[0] ),
			)
		);

		$suspend_id = $this->get_suspend_row_id( $item_id, 'activity' );

		$returned = BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $item_id,
				'item_type'     => 'activity',
				'hide_sitewide' => 0,
				'blocked_user'  => array( $users[1], $users[2] ),
			)
		);

		$this->assertSame(
			array(
				$users[0] => $suspend_id,
				$users[1] => $suspend_id,
				$users[2] => $suspend_id,
			),
			$this->get_details_suspend_ids( $users )
		);
		$this->assertSame( $suspend_id, (int) $returned );
	}

	/**
	 * A row inserted by a listener of the "suspended" hook does not change the returned ID.
	 *
	 * handle_new_suspend_entry() stores details rows under the returned ID.
	 */
	public function test_insert_in_suspended_hook_does_not_change_return_value() {
		$this->separate_auto_increments();

		$item_id  = 880004;
		$listener = function () {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert(
				$this->suspend_table,
				array(
					'item_id'   => 880005,
					'item_type' => 'bb_test_seed',
					'blog_id'   => get_current_blog_id(),
				)
			);
		};

		add_action( 'bp_suspend_activity_suspended', $listener );

		$returned = BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $item_id,
				'item_type'     => 'activity',
				'hide_sitewide' => 1,
			)
		);

		remove_action( 'bp_suspend_activity_suspended', $listener );

		$this->assertSame( $this->get_suspend_row_id( $item_id, 'activity' ), $returned );
	}
}
