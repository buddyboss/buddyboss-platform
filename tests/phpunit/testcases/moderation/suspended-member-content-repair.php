<?php
/**
 * Repair of suspended members whose content was left visible (PROD-11082).
 *
 * The update routine queues background batches that read the member suspend records, pick the
 * members who are suspended now and still own content that is not hidden, and start the normal
 * suspend process for them again.
 *
 * @group moderation
 * @group moderation_suspend
 */
class BB_Tests_Moderation_Suspended_Member_Content_Repair extends BP_UnitTestCase {

	/**
	 * Group of the repair batch jobs in the background queue.
	 *
	 * @var string
	 */
	protected $batch_group = 'bb_repair_suspended_member_content';

	public function set_up() {
		global $wpdb, $bb_background_updater;

		parent::set_up();

		if ( ! bp_is_active( 'moderation' ) || ! class_exists( 'BP_Suspend_Member' ) ) {
			$this->markTestSkipped( 'Moderation is not loaded.' );
		}

		if ( empty( $bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		// A test only sees the jobs and the suspend records it created.
		$wpdb->query( "DELETE FROM {$bb_background_updater::$table_name}" ); // phpcs:ignore
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . buddypress()->moderation->table_name . ' WHERE item_type = %s', BP_Suspend_Member::$type ) ); // phpcs:ignore

		delete_transient( 'bb_update_to_repair_suspended_member_content' );
	}

	public function tear_down() {
		remove_filter( 'bp_is_active', array( $this, 'moderation_inactive' ), 10 );
		delete_transient( 'bb_update_to_repair_suspended_member_content' );

		parent::tear_down();
	}

	/**
	 * `bp_is_active` filter: report the Moderation component as inactive.
	 *
	 * @param bool   $retval    Whether the component is active.
	 * @param string $component Component name.
	 *
	 * @return bool
	 */
	public function moderation_inactive( $retval, $component ) {
		return 'moderation' === $component ? false : $retval;
	}

	/**
	 * Run the queued background jobs in queue order until none is left, the way the
	 * background process does. Jobs queued by a job are run as well.
	 *
	 * @return int Number of jobs run.
	 */
	protected function run_queue() {
		global $wpdb, $bb_background_updater;

		$table = $bb_background_updater::$table_name;
		$count = 0;

		while ( $count < 200 ) {
			$row = $wpdb->get_row( "SELECT id, data FROM {$table} ORDER BY priority ASC, id ASC LIMIT 1" ); // phpcs:ignore
			if ( empty( $row ) ) {
				break;
			}

			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", $row->id ) ); // phpcs:ignore

			$job = maybe_unserialize( $row->data );
			call_user_func_array( $job['callback'], isset( $job['args'] ) ? $job['args'] : array() );
			++$count;
		}

		$this->assertLessThan( 200, $count, 'The queue did not empty.' );

		return $count;
	}

	/**
	 * Queued repair batch jobs, oldest first.
	 *
	 * @return array[] Job data.
	 */
	protected function get_batch_jobs() {
		global $wpdb, $bb_background_updater;

		$data = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$bb_background_updater::$table_name} WHERE `group` = %s ORDER BY id ASC", $this->batch_group ) ); // phpcs:ignore

		return array_map( 'maybe_unserialize', $data );
	}

	/**
	 * Remove the queued repair batch jobs.
	 */
	protected function delete_batch_jobs() {
		global $wpdb, $bb_background_updater;

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bb_background_updater::$table_name} WHERE `group` = %s", $this->batch_group ) ); // phpcs:ignore
	}

	/**
	 * IDs of the members for whom a suspend process job is queued.
	 *
	 * @return int[]
	 */
	protected function get_members_with_queued_walk() {
		global $wpdb, $bb_background_updater;

		$member_ids = array();
		$data       = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$bb_background_updater::$table_name} WHERE `type` = %s", BP_Suspend_Member::$type ) ); // phpcs:ignore

		foreach ( $data as $job ) {
			$job = maybe_unserialize( $job );
			if ( is_array( $job['callback'] ) && 'hide_related_content' === $job['callback'][1] ) {
				$member_ids[] = (int) $job['args'][0];
			}
		}

		sort( $member_ids );

		return $member_ids;
	}

	/**
	 * Create a member with one activity post.
	 *
	 * @return int[] Member ID, activity ID.
	 */
	protected function create_member_with_activity() {
		$member_id   = self::factory()->user->create();
		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $member_id,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);

		return array( $member_id, $activity_id );
	}

	/**
	 * Mark a member as suspended without hiding any of their content: the state left by a
	 * suspension made while Forums was inactive.
	 *
	 * @param int $member_id Member ID.
	 *
	 * @return int Suspend record ID.
	 */
	protected function mark_member_suspended( $member_id ) {
		BP_Core_Suspend::add_suspend(
			array(
				'item_id'        => $member_id,
				'item_type'      => BP_Suspend_Member::$type,
				'hide_sitewide'  => 1,
				'user_suspended' => 1,
			)
		);

		return (int) BP_Core_Suspend::get_suspend_id( $member_id, BP_Suspend_Member::$type );
	}

	/**
	 * Read the suspend record of an activity.
	 *
	 * @param int $activity_id Activity ID.
	 *
	 * @return object|null
	 */
	protected function get_activity_record( $activity_id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( 'SELECT hide_sitewide, hide_parent, user_suspended, reported FROM ' . buddypress()->moderation->table_name . ' WHERE item_id = %d AND item_type = %s', $activity_id, BP_Suspend_Activity::$type ) ); // phpcs:ignore
	}

	/**
	 * A suspended member whose activity is not hidden is picked and the activity gets hidden.
	 */
	public function test_batch_hides_content_of_suspended_member() {
		list( $member_id, $activity_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		$this->assertTrue( bb_moderation_suspended_member_has_visible_content( $member_id ) );
		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );

		bb_repair_suspended_member_content_batch( 0, 50 );

		$this->assertSame( array( $member_id ), $this->get_members_with_queued_walk() );

		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ), 'The activity is marked as suspended.' );
		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ) );
	}

	/**
	 * The same repair with Forums inactive, the state of the sites the repair is for.
	 */
	public function test_batch_hides_content_when_forums_inactive() {
		list( $member_id, $activity_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		$this->deactivate_component( 'forums' );
		$this->assertFalse( bp_is_active( 'forums' ) );

		bb_repair_suspended_member_content_batch( 0, 50 );
		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
	}

	/**
	 * A suspended member whose content is already hidden is not picked.
	 */
	public function test_batch_skips_member_whose_content_is_hidden() {
		list( $member_id, $activity_id ) = $this->create_member_with_activity();

		BP_Suspend_Member::suspend_user( $member_id );
		$this->run_queue();
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ) );

		bb_repair_suspended_member_content_batch( 0, 50 );

		$this->assertSame( array(), $this->get_members_with_queued_walk() );
	}

	/**
	 * Members who are not suspended are left alone, with or without a suspend record.
	 */
	public function test_batch_leaves_members_who_are_not_suspended() {
		list( $unsuspended_id, $unsuspended_activity ) = $this->create_member_with_activity();
		list( $never_id, $never_activity )             = $this->create_member_with_activity();

		// Suspended and unsuspended again: the record stays with user_suspended = 0.
		BP_Suspend_Member::suspend_user( $unsuspended_id );
		$this->run_queue();
		BP_Suspend_Member::unsuspend_user( $unsuspended_id );
		$this->run_queue();
		$this->assertNotEmpty( BP_Core_Suspend::get_suspend_id( $unsuspended_id, BP_Suspend_Member::$type ) );
		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $unsuspended_activity, BP_Suspend_Activity::$type, true ) );

		bb_repair_suspended_member_content_batch( 0, 50 );

		$this->assertSame( array(), $this->get_members_with_queued_walk() );

		$this->run_queue();

		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $unsuspended_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $never_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertEmpty( BP_Core_Suspend::get_suspend_id( $never_id, BP_Suspend_Member::$type ) );
	}

	/**
	 * Markers of a running suspend or unsuspend process.
	 *
	 * @return array[]
	 */
	public function data_running_process_meta() {
		return array(
			'suspend process'   => array( 'suspend' ),
			'unsuspend process' => array( 'unsuspend' ),
		);
	}

	/**
	 * A member whose suspend or unsuspend process is still running is skipped.
	 *
	 * @dataProvider data_running_process_meta
	 *
	 * @param string $meta_key Marker of the running process.
	 */
	public function test_batch_skips_member_with_running_process( $meta_key ) {
		list( $running_id, $running_activity ) = $this->create_member_with_activity();
		list( $idle_id, $idle_activity )       = $this->create_member_with_activity();

		$suspend_id = $this->mark_member_suspended( $running_id );
		$this->mark_member_suspended( $idle_id );
		bb_suspend_update_meta( $suspend_id, $meta_key, array( 'comment', 'activity' ) );

		bb_repair_suspended_member_content_batch( 0, 50 );

		$this->assertSame( array( $idle_id ), $this->get_members_with_queued_walk() );

		$this->run_queue();

		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $running_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $idle_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertSame( array( 'comment', 'activity' ), bb_suspend_get_meta( $suspend_id, $meta_key ), 'The marker of the running process is not changed.' );
	}

	/**
	 * Content hidden for another reason does not count as visible and is not changed.
	 */
	public function test_content_hidden_by_report_is_not_counted_or_changed() {
		list( $member_id, $activity_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		BP_Core_Suspend::add_suspend(
			array(
				'item_id'       => $activity_id,
				'item_type'     => BP_Suspend_Activity::$type,
				'hide_sitewide' => 1,
				'reported'      => 1,
			)
		);
		$before = $this->get_activity_record( $activity_id );
		$this->assertSame( '1', (string) $before->hide_sitewide );
		$this->assertSame( '0', (string) $before->user_suspended );

		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ) );

		bb_repair_suspended_member_content_batch( 0, 50 );

		$this->assertSame( array(), $this->get_members_with_queued_walk() );
		$this->assertEquals( $before, $this->get_activity_record( $activity_id ) );
	}

	/**
	 * Content of an inactive component is not looked at.
	 */
	public function test_visible_content_check_ignores_inactive_component() {
		list( $member_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		$this->assertTrue( bb_moderation_suspended_member_has_visible_content( $member_id ) );

		$this->deactivate_component( 'activity' );

		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ) );
	}

	/**
	 * Each batch queues the next one after the last record it read, the last batch queues
	 * nothing, and running the repair again starts no suspend process.
	 */
	public function test_batches_chain_until_no_record_is_left() {
		list( $first_id, $first_activity )   = $this->create_member_with_activity();
		list( $second_id, $second_activity ) = $this->create_member_with_activity();

		$first_suspend_id  = $this->mark_member_suspended( $first_id );
		$second_suspend_id = $this->mark_member_suspended( $second_id );
		$this->assertGreaterThan( $first_suspend_id, $second_suspend_id );

		// First batch of one record: the first member is picked, the next batch starts after it.
		bb_repair_suspended_member_content_batch( 0, 1 );

		$this->assertSame( array( $first_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_suspended_member_content_batch', $jobs[0]['callback'] );
		$this->assertSame( array( $first_suspend_id ), $jobs[0]['args'] );

		// Second batch: the second member is picked.
		$this->delete_batch_jobs();
		bb_repair_suspended_member_content_batch( $first_suspend_id, 1 );

		$this->assertSame( array( $first_id, $second_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( $second_suspend_id ), $jobs[0]['args'] );

		// Third batch: no record is left, so nothing more is queued.
		$this->delete_batch_jobs();
		bb_repair_suspended_member_content_batch( $second_suspend_id, 1 );
		$this->assertCount( 0, $this->get_batch_jobs() );

		$this->run_queue();
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $first_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $second_activity, BP_Suspend_Activity::$type, true ) );

		// Running the whole repair again starts no suspend process and ends on its own.
		bb_background_repair_suspended_member_content();
		$this->assertCount( 1, $this->get_batch_jobs() );
		$this->assertSame( array( 0 ), $this->get_batch_jobs()[0]['args'] );

		$this->assertSame( 2, $this->run_queue(), 'One batch for the two records and one batch that finds none.' );
		$this->assertSame( array(), $this->get_members_with_queued_walk() );
		$this->assertCount( 0, $this->get_batch_jobs() );
	}

	/**
	 * The update step queues the first batch once.
	 */
	public function test_update_step_queues_first_batch_once() {
		bb_update_to_repair_suspended_member_content();

		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_suspended_member_content_batch', $jobs[0]['callback'] );
		$this->assertSame( array( 0 ), $jobs[0]['args'] );

		bb_update_to_repair_suspended_member_content();

		$this->assertCount( 1, $this->get_batch_jobs() );
	}

	/**
	 * With the Moderation component inactive nothing is queued and no member is picked.
	 */
	public function test_nothing_runs_when_moderation_inactive() {
		list( $member_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		add_filter( 'bp_is_active', array( $this, 'moderation_inactive' ), 10, 2 );

		bb_background_repair_suspended_member_content();
		$this->assertCount( 0, $this->get_batch_jobs() );

		bb_repair_suspended_member_content_batch( 0, 50 );
		$this->assertCount( 0, $this->get_batch_jobs() );
		$this->assertSame( array(), $this->get_members_with_queued_walk() );
	}
}
