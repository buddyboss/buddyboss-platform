<?php
/**
 * Group activity of suspended, blocked and reported members.
 *
 * @group moderation
 * @group moderation_group_activity
 */
class BB_Tests_Moderation_Suspended_Group_Activity extends BP_UnitTestCase {

	protected $author;
	protected $viewer;
	protected $group_id;
	protected $activity_id;

	public function setUp(): void {
		parent::setUp();

		bp_update_option( 'bpm_blocking_member_blocking', 1 );

		$this->author   = self::factory()->user->create();
		$this->viewer   = self::factory()->user->create();
		$this->group_id = self::factory()->group->create( array( 'creator_id' => $this->viewer, 'status' => 'public' ) );
		$this->add_user_to_group( $this->author, $this->group_id );

		$this->activity_id = $this->create_group_post( $this->author );
		self::set_current_user( $this->viewer );
	}

	protected function create_group_post( $user_id ) {
		return self::factory()->activity->create(
			array(
				'component' => 'groups',
				'type'      => 'activity_update',
				'user_id'   => $user_id,
				'item_id'   => $this->group_id,
				'content'   => 'Group post',
			)
		);
	}

	/**
	 * Write a suspend row, then drop the "no record" value add_suspend() leaves in the cache.
	 */
	protected function set_suspend_row( $item_id, $item_type, $args ) {
		BP_Core_Suspend::add_suspend(
			array_merge(
				array(
					'item_id'        => $item_id,
					'item_type'      => $item_type,
					'user_suspended' => 0,
					'hide_sitewide'  => 0,
					'hide_parent'    => 0,
				),
				$args
			)
		);
		wp_cache_flush();
	}

	/**
	 * The rows a finished suspension (or unsuspension) leaves behind.
	 */
	protected function set_author_suspended( $suspended ) {
		$this->set_suspend_row( $this->author, 'user', array( 'user_suspended' => (int) $suspended, 'hide_sitewide' => (int) $suspended ) );
		$this->set_suspend_row( $this->activity_id, 'activity', array( 'user_suspended' => (int) $suspended ) );
	}

	protected function block_author() {
		$this->assertNotEmpty( bp_moderation_add( array( 'content_id' => $this->author, 'content_type' => 'user' ) ) );
		bp_moderation_get_hidden_user_ids( true );
	}

	/**
	 * Where the activity can be reached: group feed, sitewide feed, loading by ID.
	 */
	protected function reach( $activity_id ) {
		$filters = array(
			'group'    => array( 'object' => 'groups', 'primary_id' => $this->group_id ),
			'sitewide' => array( 'user_id' => false ),
		);

		$reach = array();
		foreach ( $filters as $name => $filter ) {
			$results        = BP_Activity_Activity::get( array( 'filter' => $filter, 'per_page' => 50, 'show_hidden' => true ) );
			$ids            = array_map( 'intval', wp_list_pluck( $results['activities'], 'id' ) );
			$reach[ $name ] = in_array( (int) $activity_id, $ids, true );
		}

		$activity       = new BP_Activity_Activity( $activity_id );
		$reach['by_id'] = ! empty( $activity->id );

		return $reach;
	}

	protected function everywhere( $visible ) {
		return array( 'group' => $visible, 'sitewide' => $visible, 'by_id' => $visible );
	}

	public function blocking_setting() {
		return array( 'blocking on' => array( 1 ), 'blocking off' => array( 0 ) );
	}

	/**
	 * @dataProvider blocking_setting
	 */
	public function test_suspended_members_group_post_is_hidden_and_unsuspend_restores_it( $blocking ) {
		bp_update_option( 'bpm_blocking_member_blocking', $blocking );
		$this->assertSame( $this->everywhere( true ), $this->reach( $this->activity_id ) );

		$this->set_author_suspended( true );
		$this->assertSame( $this->everywhere( false ), $this->reach( $this->activity_id ) );

		$this->set_author_suspended( false );
		$this->assertSame( $this->everywhere( true ), $this->reach( $this->activity_id ) );
	}

	public function test_suspended_members_group_post_takes_no_new_comments() {
		$args = array( 'activity_id' => $this->activity_id, 'user_id' => $this->viewer, 'content' => 'Comment', 'error_type' => 'wp_error' );
		$this->assertIsInt( bp_activity_new_comment( $args ) );

		$this->set_author_suspended( true );
		$this->assertWPError( bp_activity_new_comment( $args ) );
	}

	public function test_only_the_suspended_members_posts_are_hidden() {
		$other = $this->create_group_post( $this->viewer );
		$this->set_author_suspended( true );

		$this->assertSame( $this->everywhere( true ), $this->reach( $other ) );
	}

	/**
	 * Before 2.6.70 an active member's post could take the flag from its group's record.
	 */
	public function test_leftover_flag_does_not_hide_an_active_members_post() {
		$this->set_suspend_row( $this->activity_id, 'activity', array( 'user_suspended' => 1 ) );

		$this->assertSame( $this->everywhere( true ), $this->reach( $this->activity_id ) );
	}

	public function test_post_that_inherits_the_flag_from_its_group_stays_visible() {
		$this->set_suspend_row( $this->group_id, 'groups', array( 'user_suspended' => 1 ) );
		$activity_id = $this->create_group_post( $this->author );
		wp_cache_flush();

		$record = BP_Core_Suspend::get_recode( $activity_id, 'activity' );
		$this->assertNotEmpty( $record );
		$this->assertSame( 1, (int) $record->user_suspended );

		$this->assertSame( $this->everywhere( true ), $this->reach( $activity_id ) );
	}

	public function test_blocked_members_group_posts_stay_visible() {
		$this->block_author();

		$this->assertSame( $this->everywhere( true ), $this->reach( $this->activity_id ) );
		$this->assertSame( $this->everywhere( true ), $this->reach( $this->create_group_post( $this->author ) ) );
	}

	public function test_blocked_and_suspended_members_group_post_is_hidden() {
		$this->block_author();
		$this->set_author_suspended( true );

		$this->assertSame( $this->everywhere( false ), $this->reach( $this->activity_id ) );
	}

	/**
	 * A post hidden by reports leaves the feeds and still opens by ID.
	 */
	public function test_reported_group_post_is_unchanged() {
		$this->set_suspend_row( $this->activity_id, 'activity', array( 'hide_sitewide' => 1, 'reported' => 1 ) );

		$this->assertSame( array( 'group' => false, 'sitewide' => false, 'by_id' => true ), $this->reach( $this->activity_id ) );
	}

	public function test_suspended_members_post_outside_groups_is_hidden() {
		$this->activity_id = self::factory()->activity->create( array( 'component' => 'activity', 'type' => 'activity_update', 'user_id' => $this->author ) );
		$this->set_author_suspended( true );

		$this->assertSame( $this->everywhere( false ), $this->reach( $this->activity_id ) );
	}
}
