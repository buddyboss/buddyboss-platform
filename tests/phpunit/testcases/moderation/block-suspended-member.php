<?php

/**
 * Member blocks, unblocks and reports must not change an admin suspension (PROD-10965).
 *
 * @group moderation
 * @group BP_Suspend_Member
 */
class BP_Tests_Moderation_Block_Suspended_Member extends BP_UnitTestCase {

	/**
	 * Background flags of the suspend handlers before the test.
	 *
	 * @var array
	 */
	protected $background_flags = array();

	public function set_up() {
		parent::set_up();

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		add_filter( 'bp_is_moderation_member_blocking_enable', '__return_true' );
		add_filter( 'bb_is_moderation_member_reporting_enable', '__return_true' );
		add_filter( 'bp_is_moderation_auto_suspend_enable', '__return_false' );
		add_filter( 'bb_is_moderation_auto_suspend_report_enable', '__return_false' );

		// Run the related-content jobs inline so the rows are final when we assert.
		global $moderation_suspend;
		foreach ( (array) $moderation_suspend as $type => $handler ) {
			$this->background_flags[ $type ] = $handler->background_disabled;
			$handler->background_disabled    = true;
		}
	}

	public function tear_down() {
		global $moderation_suspend;
		foreach ( $this->background_flags as $type => $flag ) {
			$moderation_suspend[ $type ]->background_disabled = $flag;
		}

		remove_filter( 'bp_is_moderation_member_blocking_enable', '__return_true' );
		remove_filter( 'bb_is_moderation_member_reporting_enable', '__return_true' );
		remove_filter( 'bp_is_moderation_auto_suspend_enable', '__return_false' );
		remove_filter( 'bb_is_moderation_auto_suspend_report_enable', '__return_false' );

		parent::tear_down();
	}

	/**
	 * Read the member's suspend row straight from the table.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return object|null
	 */
	protected function get_member_row( $user_id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}bp_suspend WHERE item_type = 'user' AND item_id = %d", $user_id ) ); // phpcs:ignore
	}

	/**
	 * Whether the member is suspended, read without cached lookups.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return bool
	 */
	protected function is_suspended( $user_id ) {
		wp_cache_flush();

		return bp_moderation_is_user_suspended( $user_id );
	}

	/**
	 * Assert the row still carries the admin suspension.
	 *
	 * @param int $user_id User ID.
	 */
	protected function assertStillSuspended( $user_id ) {
		$row = $this->get_member_row( $user_id );

		$this->assertNotEmpty( $row );
		$this->assertSame( 1, (int) $row->user_suspended, 'user_suspended was reset.' );
		$this->assertSame( 1, (int) $row->hide_sitewide, 'hide_sitewide was reset.' );
		$this->assertTrue( $this->is_suspended( $user_id ) );
	}

	/**
	 * Block $target as $blocker, the way the REST endpoint and the AJAX handler do.
	 *
	 * @param int $blocker Blocking user ID.
	 * @param int $target  Blocked user ID.
	 *
	 * @return BP_Moderation|WP_Error
	 */
	protected function block( $blocker, $target ) {
		self::set_current_user( $blocker );

		return bp_moderation_add(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'Member block',
			)
		);
	}

	/**
	 * Unblock $target as $blocker, the way the REST endpoint and the AJAX handler do.
	 *
	 * @param int $blocker Blocking user ID.
	 * @param int $target  Blocked user ID.
	 */
	protected function unblock( $blocker, $target ) {
		self::set_current_user( $blocker );

		bp_moderation_delete(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
	}

	public function test_block_of_never_blocked_suspended_member_keeps_suspension() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		$this->assertStillSuspended( $target );

		$moderation = $this->block( $blocker, $target );

		$this->assertInstanceOf( 'BP_Moderation', $moderation );
		$this->assertNotEmpty( $moderation->report_id, 'The block record for the blocker is missing.' );
		$this->assertStillSuspended( $target );
		$this->assertSame( 1, (int) $this->get_member_row( $target )->reported );
	}

	public function test_block_through_moderation_object_keeps_suspension() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		self::set_current_user( $blocker );

		$moderation          = new BP_Moderation( $target, BP_Moderation_Members::$moderation_type );
		$moderation->content = 'Member block';
		$moderation->save();

		$this->assertNotEmpty( $moderation->report_id );
		$this->assertStillSuspended( $target );
	}

	public function test_second_block_of_suspended_member_keeps_suspension() {
		$blocker_one = self::factory()->user->create();
		$blocker_two = self::factory()->user->create();
		$target      = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		$this->block( $blocker_one, $target );
		$this->block( $blocker_two, $target );

		$this->assertStillSuspended( $target );
	}

	public function test_block_after_member_report_keeps_suspension() {
		$reporter = self::factory()->user->create();
		$blocker  = self::factory()->user->create();
		$target   = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );

		self::set_current_user( $reporter );
		$report = bp_moderation_add(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type_report,
				'user_report'  => 1,
				'category_id'  => 'other',
				'note'         => 'Report',
			)
		);
		$this->assertNotEmpty( $report->report_id );
		$this->assertStillSuspended( $target );

		$this->block( $blocker, $target );

		$this->assertStillSuspended( $target );
	}

	public function test_unblock_of_suspended_member_keeps_suspension() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		$this->block( $blocker, $target );
		$this->unblock( $blocker, $target );

		$this->assertStillSuspended( $target );
	}

	public function test_member_blocked_before_suspension_stays_suspended_after_another_block() {
		$blocker_one = self::factory()->user->create();
		$blocker_two = self::factory()->user->create();
		$target      = self::factory()->user->create();

		$this->block( $blocker_one, $target );
		BP_Suspend_Member::suspend_user( $target );
		$this->block( $blocker_two, $target );

		$this->assertStillSuspended( $target );
	}

	public function test_admin_unsuspend_after_block_lifts_suspension() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		$this->block( $blocker, $target );
		BP_Suspend_Member::unsuspend_user( $target );

		$row = $this->get_member_row( $target );
		$this->assertSame( 0, (int) $row->user_suspended );
		$this->assertSame( 0, (int) $row->hide_sitewide );
		$this->assertFalse( $this->is_suspended( $target ) );

		// The blocker's block survives the unsuspend.
		self::set_current_user( $blocker );
		$this->assertTrue( bp_moderation_report_exist( $target, BP_Moderation_Members::$moderation_type ) );
	}

	public function test_block_of_member_who_is_not_suspended_is_unchanged() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		$moderation = $this->block( $blocker, $target );

		$this->assertNotEmpty( $moderation->report_id );

		$row = $this->get_member_row( $target );
		$this->assertSame( 0, (int) $row->user_suspended );
		$this->assertSame( 0, (int) $row->hide_sitewide );
		$this->assertSame( 1, (int) $row->reported );
		$this->assertFalse( $this->is_suspended( $target ) );

		self::set_current_user( $blocker );
		$this->assertTrue( bp_moderation_is_user_blocked( $target ) );

		$this->unblock( $blocker, $target );
		wp_cache_flush();
		$this->assertFalse( bp_moderation_is_user_blocked( $target ) );
	}

	/**
	 * @group groups
	 */
	public function test_unblock_does_not_restore_suspended_organizer() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		$this->block( $blocker, $target );
		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		$this->unblock( $blocker, $target );
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ), 'Unblocking restored the suspended organizer.' );

		BP_Suspend_Member::unsuspend_user( $target );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'Unsuspending did not restore the organizer.' );
	}

	public function test_auto_suspend_at_block_threshold_still_suspends() {
		add_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		add_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		$threshold = function () {
			return 2;
		};
		add_filter( 'bp_moderation_auto_suspend_threshold', $threshold );

		$blocker_one = self::factory()->user->create();
		$blocker_two = self::factory()->user->create();
		$target      = self::factory()->user->create();

		$this->block( $blocker_one, $target );
		$row = $this->get_member_row( $target );
		$this->assertSame( 0, (int) $row->user_suspended, 'One block is below the threshold.' );
		$this->assertSame( 0, (int) $row->hide_sitewide );

		$this->block( $blocker_two, $target );

		remove_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		remove_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		remove_filter( 'bp_moderation_auto_suspend_threshold', $threshold );

		$this->assertStillSuspended( $target );
	}

	public function test_direct_user_specific_hide_does_not_lower_suspension() {
		$target = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );

		// A third party hiding the member for one user only, the way a block does.
		do_action( 'bp_suspend_hide_user', $target, 0, array() );

		$this->assertStillSuspended( $target );
	}

	public function test_suspended_member_cannot_log_in_after_block() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create(
			array(
				'user_login' => 'p10965_suspended_login',
				'user_pass'  => 'p10965_suspended_login',
			)
		);

		BP_Suspend_Member::suspend_user( $target );
		$this->block( $blocker, $target );
		self::set_current_user( 0 );
		wp_cache_flush();

		$user = wp_authenticate( 'p10965_suspended_login', 'p10965_suspended_login' );

		$this->assertWPError( $user, 'A suspended member could log in after being blocked.' );
	}

	/**
	 * @group groups
	 */
	public function test_suspend_block_unblock_keeps_sole_organizer_removed() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		$this->block( $blocker, $target );
		$this->unblock( $blocker, $target );

		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ), 'Block and unblock restored the suspended organizer.' );

		BP_Suspend_Member::unsuspend_user( $target );
		$this->assertFalse( $this->is_suspended( $target ) );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'Unsuspending did not restore the organizer.' );
	}

	/**
	 * @group groups
	 */
	public function test_block_does_not_remove_organizer_role_given_back_while_suspended() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		// An admin makes the suspended member an organizer again.
		groups_join_group( $group, $target );
		$member = new BP_Groups_Member( $target, $group );
		$member->promote( 'admin' );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ) );

		$this->block( $blocker, $target );

		$this->assertStillSuspended( $target );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'A member block removed the organizer role again.' );
	}

	/**
	 * @group groups
	 */
	public function test_two_suspended_organizers_are_both_restored_on_unsuspend() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$first  = self::factory()->user->create();
		$second = self::factory()->user->create();
		$group  = self::factory()->group->create( array( 'creator_id' => $first ) );
		groups_join_group( $group, $second );
		$member = new BP_Groups_Member( $second, $group );
		$member->promote( 'admin' );

		BP_Suspend_Member::suspend_user( $first );
		BP_Suspend_Member::suspend_user( $second );
		$this->assertFalse( (bool) groups_is_user_admin( $first, $group ) );
		$this->assertFalse( (bool) groups_is_user_admin( $second, $group ) );

		$suspended = groups_get_groupmeta( $group, 'bb_suspended_users' );
		$this->assertEqualSets( array( $first, $second ), array_map( 'intval', $suspended['admin'] ), 'The group lost an earlier suspended organizer.' );

		BP_Suspend_Member::unsuspend_user( $first );
		BP_Suspend_Member::unsuspend_user( $second );

		$this->assertTrue( (bool) groups_is_user_admin( $first, $group ), 'The first suspended organizer was not restored.' );
		$this->assertTrue( (bool) groups_is_user_admin( $second, $group ), 'The second suspended organizer was not restored.' );
	}

	/**
	 * @group groups
	 */
	public function test_organizer_list_stored_before_this_change_is_kept() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$earlier = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		// The shape stored by earlier versions for an organizer suspended before.
		groups_update_groupmeta( $group, 'bb_suspended_users', array( 'admin' => array( $earlier ) ) );

		BP_Suspend_Member::suspend_user( $target );

		$suspended = groups_get_groupmeta( $group, 'bb_suspended_users' );
		$this->assertEqualSets( array( $earlier, $target ), array_map( 'intval', $suspended['admin'] ) );
	}

	/**
	 * @group groups
	 */
	public function test_suspended_organizers_meta_is_deleted_when_the_last_one_is_restored() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$organizer = self::factory()->user->create();
		$group     = self::factory()->group->create( array( 'creator_id' => $organizer ) );

		BP_Suspend_Member::suspend_user( $organizer );
		$this->assertNotEmpty( groups_get_groupmeta( $group, 'bb_suspended_users' ) );

		BP_Suspend_Member::unsuspend_user( $organizer );

		$this->assertTrue( (bool) groups_is_user_admin( $organizer, $group ) );
		$this->assertSame( '', groups_get_groupmeta( $group, 'bb_suspended_users' ), 'An empty suspended organizers list was left behind.' );
	}

	/**
	 * Regression guard: the restore matches the user ID exactly. The LIKE lookup also returns groups that list
	 * an ID containing the user's ID; such a group must stay as it is.
	 *
	 * @group groups
	 */
	public function test_unsuspend_does_not_touch_a_group_that_only_lists_a_similar_user_id() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$target  = self::factory()->user->create();
		$creator = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $creator ) );

		// An ID that contains the target's ID, so the LIKE lookup returns this group.
		$similar = array( 'admin' => array( (int) ( '1' . $target ) ) );
		groups_update_groupmeta( $group, 'bb_suspended_users', $similar );

		BP_Suspend_Member::suspend_user( $target );
		BP_Suspend_Member::unsuspend_user( $target );

		$this->assertFalse( (bool) groups_is_user_member( $target, $group ), 'The member was added to a group they were never removed from.' );
		$this->assertSame( $similar, groups_get_groupmeta( $group, 'bb_suspended_users' ) );
	}

	/**
	 * @group groups
	 */
	public function test_user_hide_without_hide_sitewide_still_removes_a_suspended_organizer() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$organizer = self::factory()->user->create();
		$group     = self::factory()->group->create( array( 'creator_id' => $organizer ) );

		// Suspend the row without firing the hide hook, then fire it the way a third party might: no hide_sitewide.
		BP_Core_Suspend::add_suspend(
			array(
				'item_id'        => $organizer,
				'item_type'      => BP_Suspend_Member::$type,
				'user_suspended' => 1,
				'hide_sitewide'  => 1,
			)
		);
		bb_group_remove_suspended_user( $organizer, null );

		$this->assertFalse( (bool) groups_is_user_admin( $organizer, $group ), 'A null hide_sitewide was treated as a member block.' );
	}

	/**
	 * @group groups
	 */
	public function test_user_unhide_without_hide_sitewide_does_not_restore_a_suspended_organizer() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$organizer = self::factory()->user->create();
		$group     = self::factory()->group->create( array( 'creator_id' => $organizer ) );

		BP_Suspend_Member::suspend_user( $organizer );
		bb_group_add_unsuspended_user( $organizer, null );

		$this->assertFalse( (bool) groups_is_user_admin( $organizer, $group ), 'A suspended organizer got the role back.' );

		// A call without the second argument reads the stored suspension too.
		bb_group_add_unsuspended_user( $organizer );

		$this->assertFalse( (bool) groups_is_user_admin( $organizer, $group ), 'A one-argument call gave a suspended organizer the role back.' );
	}

	/**
	 * Record the hide_sitewide value each bp_suspend_hide_user call receives for $user_id.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return array Recorder state: 'calls' (array of values) and 'callback'.
	 */
	protected function record_user_hides( $user_id ) {
		$state             = new ArrayObject( array( 'calls' => array() ) );
		$state['callback'] = function ( $item_id, $hide_sitewide = null ) use ( $user_id, $state ) {
			if ( (int) $item_id === (int) $user_id ) {
				$calls          = $state['calls'];
				$calls[]        = $hide_sitewide;
				$state['calls'] = $calls;
			}
		};
		add_action( 'bp_suspend_hide_user', $state['callback'], 1, 2 );

		return $state;
	}

	/**
	 * @group groups
	 */
	public function test_block_of_member_blocked_before_suspension_keeps_organizer_role_given_back() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker_one = self::factory()->user->create();
		$blocker_two = self::factory()->user->create();
		$target      = self::factory()->user->create();
		$group       = self::factory()->group->create( array( 'creator_id' => $target ) );

		$this->block( $blocker_one, $target );
		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		// An admin makes the suspended member an organizer again.
		groups_join_group( $group, $target );
		$member = new BP_Groups_Member( $target, $group );
		$member->promote( 'admin' );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ) );

		$this->block( $blocker_two, $target );

		$this->assertStillSuspended( $target );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'A member block removed the organizer role again.' );
	}

	public function test_block_fires_the_user_hide_for_the_blocker_only() {
		$blocker_one   = self::factory()->user->create();
		$blocker_two   = self::factory()->user->create();
		$blocker_three = self::factory()->user->create();
		$target        = self::factory()->user->create();

		$recorder = $this->record_user_hides( $target );

		// Two blocks of a member who is not suspended.
		$this->block( $blocker_one, $target );
		$this->block( $blocker_two, $target );

		$row = $this->get_member_row( $target );
		$this->assertSame( 0, (int) $row->hide_sitewide, 'A second block hid the member sitewide.' );
		$this->assertSame( 0, (int) $row->user_suspended );
		$this->assertFalse( $this->is_suspended( $target ) );

		// A block of the same member once an admin has suspended them.
		BP_Suspend_Member::suspend_user( $target );
		$recorder['calls'] = array();
		$moderation        = $this->block( $blocker_three, $target );

		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );

		$this->assertSame( array( 0 ), array_map( 'intval', $recorder['calls'] ), 'A block hid the member sitewide.' );
		$this->assertStillSuspended( $target );

		// The moderation object still reports the stored row.
		$this->assertSame( 1, (int) $moderation->hide_sitewide );
	}

	/**
	 * @group groups
	 */
	public function test_auto_suspend_at_block_threshold_removes_sole_organizer() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		add_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		add_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		$threshold = function () {
			return 2;
		};
		add_filter( 'bp_moderation_auto_suspend_threshold', $threshold );

		$blocker_one = self::factory()->user->create();
		$blocker_two = self::factory()->user->create();
		$target      = self::factory()->user->create();
		$group       = self::factory()->group->create( array( 'creator_id' => $target ) );

		$recorder = $this->record_user_hides( $target );

		$this->block( $blocker_one, $target );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'One block is below the threshold.' );

		$this->block( $blocker_two, $target );

		remove_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		remove_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		remove_filter( 'bp_moderation_auto_suspend_threshold', $threshold );
		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );

		$this->assertSame( array( 0, 1 ), array_map( 'intval', $recorder['calls'] ), 'The auto-suspend did not hide the member sitewide.' );
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ), 'The auto-suspend did not remove the sole organizer.' );

		$suspended = groups_get_groupmeta( $group, 'bb_suspended_users' );
		$this->assertSame( array( $target ), array_map( 'intval', $suspended['admin'] ) );
	}

	/**
	 * @group activity
	 */
	public function test_block_keeps_content_of_suspended_member_suspended() {
		if ( ! bp_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'Activity component is not active.' );
		}

		foreach ( array( false, true ) as $blocked_before ) {
			$blocker_one = self::factory()->user->create();
			$blocker_two = self::factory()->user->create();
			$target      = self::factory()->user->create();
			$activity_id = self::factory()->activity->create(
				array(
					'user_id'   => $target,
					'component' => 'activity',
					'type'      => 'activity_update',
				)
			);

			if ( $blocked_before ) {
				$this->block( $blocker_one, $target );
			}
			BP_Suspend_Member::suspend_user( $target );
			$after_suspend = $this->get_activity_suspended( $activity_id );
			$this->assertSame( 1, $after_suspend, 'The suspension did not mark the member\'s activity as suspended.' );

			$this->block( $blocker_two, $target );

			// The block leaves what the suspension wrote on the activity (user_suspended 1) as it was.
			$this->assertSame( $after_suspend, $this->get_activity_suspended( $activity_id ), 'A block changed the suspended member\'s activity.' );
		}
	}

	/**
	 * Turn on auto-suspend at the given block threshold, without the admin email.
	 *
	 * @param int $threshold Number of blocks that suspends a member.
	 *
	 * @return callable The threshold filter, for disable_auto_suspend().
	 */
	protected function enable_auto_suspend( $threshold ) {
		add_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		add_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		$filter = function () use ( $threshold ) {
			return $threshold;
		};
		add_filter( 'bp_moderation_auto_suspend_threshold', $filter );

		return $filter;
	}

	/**
	 * Undo enable_auto_suspend().
	 *
	 * @param callable $filter The threshold filter.
	 */
	protected function disable_auto_suspend( $filter ) {
		remove_filter( 'bp_is_moderation_auto_suspend_enable', '__return_true', 20 );
		remove_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		remove_filter( 'bp_moderation_auto_suspend_threshold', $filter );
	}

	/**
	 * @group groups
	 */
	public function test_block_at_threshold_one_does_not_suspend_a_suspended_member_again() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		// An admin makes the suspended member an organizer again.
		groups_join_group( $group, $target );
		$member = new BP_Groups_Member( $target, $group );
		$member->promote( 'admin' );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ) );

		$filter   = $this->enable_auto_suspend( 1 );
		$recorder = $this->record_user_hides( $target );

		$moderation = $this->block( $blocker, $target );

		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );
		$this->disable_auto_suspend( $filter );

		$this->assertNotWPError( $moderation );
		$this->assertNotEmpty( $moderation->report_id, 'The block was not stored.' );
		$this->assertSame( array( 0 ), array_map( 'intval', $recorder['calls'] ), 'The block ran the suspension again.' );
		$this->assertStillSuspended( $target );
		$this->assertSame( 1, (int) $this->get_member_row( $target )->reported );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'A member block removed the organizer role again.' );
	}

	/**
	 * @group groups
	 */
	public function test_block_at_threshold_one_suspends_a_member_who_is_not_suspended() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		$filter   = $this->enable_auto_suspend( 1 );
		$recorder = $this->record_user_hides( $target );

		$moderation = $this->block( $blocker, $target );

		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );
		$this->disable_auto_suspend( $filter );

		$this->assertNotWPError( $moderation );
		$this->assertNotEmpty( $moderation->report_id );
		$this->assertSame( array( 1 ), array_map( 'intval', $recorder['calls'] ), 'The block did not auto-suspend the member.' );
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ), 'The auto-suspend did not remove the sole organizer.' );
	}

	/**
	 * An admin Unhide of a suspended member lifts the suspension and gives a sole organizer the role back,
	 * the same as an admin Unsuspend. The hook runs before the suspension flags are lowered.
	 *
	 * @group groups
	 */
	public function test_admin_unhide_of_suspended_sole_organizer_restores_the_role() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$admin   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();
		$group   = self::factory()->group->create( array( 'creator_id' => $target ) );

		$this->block( $blocker, $target );
		BP_Suspend_Member::suspend_user( $target );
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		self::set_current_user( $admin );
		bp_moderation_unhide(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);

		$row = $this->get_member_row( $target );
		$this->assertSame( 0, (int) $row->user_suspended );
		$this->assertSame( 0, (int) $row->hide_sitewide );
		$this->assertFalse( $this->is_suspended( $target ) );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'The admin Unhide did not give the organizer role back.' );
		$this->assertSame( '', groups_get_groupmeta( $group, 'bb_suspended_users' ), 'The organizer is still listed as suspended.' );
	}

	/**
	 * An admin Hide of a member, then an admin Unhide, removes and restores a sole organizer.
	 *
	 * @group groups
	 */
	public function test_admin_hide_then_unhide_of_sole_organizer_restores_the_role() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$admin  = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$target = self::factory()->user->create();
		$group  = self::factory()->group->create( array( 'creator_id' => $target ) );

		self::set_current_user( $admin );
		bp_moderation_hide(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		bp_moderation_unhide(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);

		$this->assertFalse( $this->is_suspended( $target ) );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'The admin Unhide did not give the organizer role back.' );
	}

	/**
	 * The member who blocked a never-blocked suspended member unblocks them: the block goes, the suspension stays.
	 */
	public function test_unblock_of_never_blocked_suspended_member_keeps_suspension() {
		$blocker = self::factory()->user->create();
		$target  = self::factory()->user->create();

		BP_Suspend_Member::suspend_user( $target );
		$this->assertStillSuspended( $target );

		$this->block( $blocker, $target );
		$this->assertStillSuspended( $target );

		$this->unblock( $blocker, $target );

		$this->assertStillSuspended( $target );
		self::set_current_user( $blocker );
		$this->assertFalse( bp_moderation_report_exist( $target, BP_Moderation_Members::$moderation_type ), 'The block record was not removed.' );
	}

	/**
	 * @group groups
	 */
	public function test_report_at_threshold_one_does_not_suspend_a_suspended_member_again() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$reporter = self::factory()->user->create();
		$target   = self::factory()->user->create();
		$group    = self::factory()->group->create( array( 'creator_id' => $target ) );

		BP_Suspend_Member::suspend_user( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ) );

		// An admin makes the suspended member an organizer again.
		groups_join_group( $group, $target );
		$member = new BP_Groups_Member( $target, $group );
		$member->promote( 'admin' );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ) );

		$filters  = $this->enable_report_auto_suspend( 1 );
		$recorder = $this->record_user_hides( $target );

		$report = $this->report( $reporter, $target );

		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );
		$this->disable_report_auto_suspend( $filters );

		$this->assertNotWPError( $report );
		$this->assertNotEmpty( $report->report_id, 'The report was not stored.' );
		$this->assertSame( array(), $recorder['calls'], 'The report ran the suspension again.' );
		$this->assertStillSuspended( $target );
		$this->assertTrue( (bool) groups_is_user_admin( $target, $group ), 'A member report removed the organizer role again.' );
	}

	/**
	 * Positive control for the test above: the same report suspends a member who is not suspended.
	 *
	 * @group groups
	 */
	public function test_report_at_threshold_one_suspends_a_member_who_is_not_suspended() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$reporter = self::factory()->user->create();
		$target   = self::factory()->user->create();
		$group    = self::factory()->group->create( array( 'creator_id' => $target ) );

		$filters  = $this->enable_report_auto_suspend( 1 );
		$recorder = $this->record_user_hides( $target );

		$report = $this->report( $reporter, $target );

		remove_action( 'bp_suspend_hide_user', $recorder['callback'], 1 );
		$this->disable_report_auto_suspend( $filters );

		$this->assertNotEmpty( $report->report_id );
		$this->assertSame( array( 1 ), array_map( 'intval', $recorder['calls'] ), 'The report did not auto-suspend the member.' );
		$this->assertStillSuspended( $target );
		$this->assertFalse( (bool) groups_is_user_admin( $target, $group ), 'The auto-suspend did not remove the sole organizer.' );
	}

	/**
	 * Report $target as $reporter, the way the member report form does.
	 *
	 * @param int $reporter Reporting user ID.
	 * @param int $target   Reported user ID.
	 *
	 * @return BP_Moderation|WP_Error
	 */
	protected function report( $reporter, $target ) {
		self::set_current_user( $reporter );

		return bp_moderation_add(
			array(
				'content_id'   => $target,
				'content_type' => BP_Moderation_Members::$moderation_type_report,
				'user_report'  => 1,
				'category_id'  => 'other',
				'note'         => 'Report',
			)
		);
	}

	/**
	 * Turn on auto-suspend at the given member report threshold, without the admin email.
	 *
	 * @param int $threshold Number of reports that suspends a member.
	 *
	 * @return array The filters, for disable_report_auto_suspend().
	 */
	protected function enable_report_auto_suspend( $threshold ) {
		$filters = array(
			'enable'    => '__return_true',
			'threshold' => function () use ( $threshold ) {
				return $threshold;
			},
		);
		add_filter( 'bb_is_moderation_auto_suspend_report_enable', $filters['enable'], 20 );
		add_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		add_filter( 'bb_moderation_auto_suspend_report_threshold', $filters['threshold'] );

		return $filters;
	}

	/**
	 * Undo enable_report_auto_suspend().
	 *
	 * @param array $filters The filters.
	 */
	protected function disable_report_auto_suspend( $filters ) {
		remove_filter( 'bb_is_moderation_auto_suspend_report_enable', $filters['enable'], 20 );
		remove_filter( 'bp_is_moderation_blocking_email_notification_enable', '__return_false', 20 );
		remove_filter( 'bb_moderation_auto_suspend_report_threshold', $filters['threshold'] );
	}

	/**
	 * Read user_suspended of an activity's suspend row, without cached lookups.
	 *
	 * @param int $activity_id Activity ID.
	 *
	 * @return int|null Null when the activity has no suspend row.
	 */
	protected function get_activity_suspended( $activity_id ) {
		global $wpdb;

		wp_cache_flush();
		$suspended = $wpdb->get_var( $wpdb->prepare( "SELECT user_suspended FROM {$wpdb->prefix}bp_suspend WHERE item_type = 'activity' AND item_id = %d", $activity_id ) ); // phpcs:ignore

		return null === $suspended ? null : (int) $suspended;
	}
}
