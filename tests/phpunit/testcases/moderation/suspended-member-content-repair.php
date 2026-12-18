<?php
/**
 * Repair of suspended members whose content was left visible (PROD-11082).
 *
 * The update routine queues background batches that read the member suspend records, pick the
 * members who are suspended now and still own content that is not hidden, and start the normal
 * suspend process for them again. A batch starts a few members only and is queued behind their
 * suspend process; the records are read again until a pass starts nothing, at most 3 times.
 * The same repair can be started from Tools > Repair Community.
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

	/**
	 * Value returned by the members-per-batch filter of a test.
	 *
	 * @var int
	 */
	protected $members_per_batch = 0;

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
		remove_filter( 'bb_repair_suspended_member_content_members_per_batch', array( $this, 'filter_members_per_batch' ) );
		remove_action( 'bb_suspend_before_add_suspend', array( $this, 'assert_queue_is_empty' ), 1 );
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
	 * `bb_repair_suspended_member_content_members_per_batch` filter.
	 *
	 * @return int
	 */
	public function filter_members_per_batch() {
		return $this->members_per_batch;
	}

	/**
	 * Let a repair batch start the suspend process of the given number of members.
	 *
	 * @param int $members_per_batch Value returned by the filter.
	 */
	protected function set_members_per_batch( $members_per_batch ) {
		$this->members_per_batch = $members_per_batch;
		add_filter( 'bb_repair_suspended_member_content_members_per_batch', array( $this, 'filter_members_per_batch' ) );
	}

	/**
	 * Arguments of the repair batch jobs run by run_queue(), in the order they ran.
	 *
	 * @var array[]
	 */
	protected $batches_run = array();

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

		$this->batches_run = array();

		while ( $count < 200 ) {
			$row = $wpdb->get_row( "SELECT id, data FROM {$table} ORDER BY priority ASC, id ASC LIMIT 1" ); // phpcs:ignore
			if ( empty( $row ) ) {
				break;
			}

			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", $row->id ) ); // phpcs:ignore

			$job = maybe_unserialize( $row->data );
			if ( 'bb_repair_suspended_member_content_batch' === $job['callback'] ) {
				$this->batches_run[] = $job['args'];
			}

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
	 * Job at the head of the queue: the one the background process runs next.
	 *
	 * @return array Job data.
	 */
	protected function get_next_job() {
		global $wpdb, $bb_background_updater;

		// Same order as BB_Background_Process::get_batches().
		return maybe_unserialize( $wpdb->get_var( "SELECT data FROM {$bb_background_updater::$table_name} ORDER BY priority, id ASC LIMIT 1" ) ); // phpcs:ignore
	}

	/**
	 * Priorities of the queued jobs of a group or type.
	 *
	 * @param string $column `group` or `type`.
	 * @param string $value  Value of the column.
	 *
	 * @return int[]
	 */
	protected function get_job_priorities( $column, $value ) {
		global $wpdb, $bb_background_updater;

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT priority FROM {$bb_background_updater::$table_name} WHERE `{$column}` = %s ORDER BY id ASC", $value ) ) ); // phpcs:ignore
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

		bb_repair_suspended_member_content_batch();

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

		bb_repair_suspended_member_content_batch();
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

		bb_repair_suspended_member_content_batch();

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

		bb_repair_suspended_member_content_batch();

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

		bb_repair_suspended_member_content_batch();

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

		bb_repair_suspended_member_content_batch();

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
	 * Each batch queues the next one after the last record it handled, and running the repair
	 * again on repaired members starts no suspend process and ends on its own.
	 */
	public function test_batches_chain_until_no_record_is_left() {
		list( $first_id, $first_activity )   = $this->create_member_with_activity();
		list( $second_id, $second_activity ) = $this->create_member_with_activity();

		$first_suspend_id  = $this->mark_member_suspended( $first_id );
		$second_suspend_id = $this->mark_member_suspended( $second_id );
		$this->assertGreaterThan( $first_suspend_id, $second_suspend_id );

		$this->set_members_per_batch( 1 );

		// First batch: the first member is picked, the next batch starts after it.
		bb_repair_suspended_member_content_batch();

		$this->assertSame( array( $first_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_suspended_member_content_batch', $jobs[0]['callback'] );
		$this->assertSame( array( $first_suspend_id, 1, 1 ), $jobs[0]['args'] );

		// Second batch: the second member is picked.
		$this->delete_batch_jobs();
		bb_repair_suspended_member_content_batch( $first_suspend_id, 1, 1 );

		$this->assertSame( array( $first_id, $second_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( $second_suspend_id, 1, 2 ), $jobs[0]['args'] );

		$this->delete_batch_jobs();
		$this->run_queue();
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $first_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $second_activity, BP_Suspend_Activity::$type, true ) );

		// Running the whole repair again starts no suspend process and ends on its own.
		bb_background_repair_suspended_member_content();
		$this->assertCount( 1, $this->get_batch_jobs() );
		$this->assertSame( array( 0, 1, 0 ), $this->get_batch_jobs()[0]['args'] );

		$this->assertSame( 2, $this->run_queue(), 'One batch for the two records and one batch that finds none.' );
		$this->assertSame( array(), $this->get_members_with_queued_walk() );
		$this->assertCount( 0, $this->get_batch_jobs() );
	}

	/**
	 * A batch starts the suspend process of 5 members by default.
	 */
	public function test_batch_starts_five_members_by_default() {
		$member_ids  = array();
		$suspend_ids = array();

		for ( $i = 0; $i < 7; $i++ ) {
			list( $member_id ) = $this->create_member_with_activity();
			$member_ids[]      = $member_id;
			$suspend_ids[]     = $this->mark_member_suspended( $member_id );
		}

		bb_repair_suspended_member_content_batch();

		$this->assertSame( array_slice( $member_ids, 0, 5 ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( $suspend_ids[4], 1, 5 ), $jobs[0]['args'] );
	}

	/**
	 * A batch stops at the filtered number of members. The records it read but did not get to
	 * are handled by the next batch: no member is skipped and none is started twice.
	 */
	public function test_batch_stops_at_member_limit_and_next_batch_takes_the_rest() {
		list( $first_id )  = $this->create_member_with_activity();
		$no_content_id     = self::factory()->user->create();
		list( $second_id ) = $this->create_member_with_activity();
		list( $third_id )  = $this->create_member_with_activity();

		$this->mark_member_suspended( $first_id );
		$this->mark_member_suspended( $no_content_id );
		$second_suspend_id = $this->mark_member_suspended( $second_id );
		$third_suspend_id  = $this->mark_member_suspended( $third_id );

		$this->set_members_per_batch( 2 );

		// The member without content is read and not counted; the batch stops after the second start.
		bb_repair_suspended_member_content_batch();

		$this->assertSame( array( $first_id, $second_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( $second_suspend_id, 1, 2 ), $jobs[0]['args'], 'The next batch starts after the last record handled, not after the last record read.' );

		$this->delete_batch_jobs();
		call_user_func_array( 'bb_repair_suspended_member_content_batch', $jobs[0]['args'] );

		$this->assertSame( array( $first_id, $second_id, $third_id ), $this->get_members_with_queued_walk() );
		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( $third_suspend_id, 1, 3 ), $jobs[0]['args'] );
	}

	/**
	 * Values below 1 from the filter.
	 *
	 * @return array[]
	 */
	public function data_members_per_batch_below_one() {
		return array(
			'zero'     => array( 0 ),
			'negative' => array( -3 ),
		);
	}

	/**
	 * A filter value below 1 still lets a batch start one member, so the repair moves on.
	 *
	 * @dataProvider data_members_per_batch_below_one
	 *
	 * @param int $members_per_batch Value returned by the filter.
	 */
	public function test_member_limit_is_at_least_one( $members_per_batch ) {
		list( $first_id )  = $this->create_member_with_activity();
		list( $second_id ) = $this->create_member_with_activity();

		$first_suspend_id = $this->mark_member_suspended( $first_id );
		$this->mark_member_suspended( $second_id );

		$this->set_members_per_batch( $members_per_batch );

		bb_repair_suspended_member_content_batch();

		$this->assertSame( array( $first_id ), $this->get_members_with_queued_walk() );
		$this->assertSame( array( $first_suspend_id, 1, 1 ), $this->get_batch_jobs()[0]['args'] );
	}

	/**
	 * The repair batch is queued behind the suspend process jobs, so the background process
	 * runs the members started by a batch before the next batch.
	 */
	public function test_batch_is_queued_behind_the_suspend_process() {
		list( $first_id )  = $this->create_member_with_activity();
		list( $second_id ) = $this->create_member_with_activity();

		$this->mark_member_suspended( $first_id );
		$this->mark_member_suspended( $second_id );

		$this->set_members_per_batch( 1 );

		// Queue the first batch before any suspend process job, so it has the lowest job ID.
		bb_background_repair_suspended_member_content();
		$this->assertSame( array( 11 ), $this->get_job_priorities( 'group', $this->batch_group ) );

		$job = $this->get_next_job();
		$this->delete_batch_jobs();
		call_user_func_array( $job['callback'], $job['args'] );

		$walk_priorities = $this->get_job_priorities( 'type', BP_Suspend_Member::$type );
		$this->assertNotEmpty( $walk_priorities );
		$this->assertSame( array( 11 ), $this->get_job_priorities( 'group', $this->batch_group ) );
		$this->assertLessThan( 11, max( $walk_priorities ), 'The suspend process jobs run before the repair batch.' );

		// The next job the background process takes is the suspend process, not the next batch.
		$next = $this->get_next_job();
		$this->assertIsArray( $next['callback'] );
		$this->assertSame( 'hide_related_content', $next['callback'][1] );
	}

	/**
	 * Over the whole repair, a batch never starts a member while jobs of a member started
	 * by an earlier batch are still in the queue.
	 */
	public function test_members_of_a_batch_finish_before_the_next_batch() {
		$activity_ids = array();

		for ( $i = 0; $i < 3; $i++ ) {
			list( $member_id, $activity_id ) = $this->create_member_with_activity();
			$activity_ids[]                  = $activity_id;
			$this->mark_member_suspended( $member_id );
		}

		$this->set_members_per_batch( 1 );

		bb_background_repair_suspended_member_content();
		add_action( 'bb_suspend_before_add_suspend', array( $this, 'assert_queue_is_empty' ), 1 );
		$this->run_queue();

		$this->assertSame( 3, $this->members_started, 'Each member was started once.' );
		foreach ( $activity_ids as $activity_id ) {
			$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
		}
	}

	/**
	 * Number of times assert_queue_is_empty() ran.
	 *
	 * @var int
	 */
	protected $members_started = 0;

	/**
	 * `bb_suspend_before_add_suspend` action at priority 1, for a member record, before the
	 * member's suspend process is queued: when a batch starts a member, no job of a member
	 * started earlier is left in the queue. run_queue() has already removed the job of the
	 * running batch.
	 *
	 * @param array $args Suspend record data.
	 */
	public function assert_queue_is_empty( $args ) {
		global $wpdb, $bb_background_updater;

		if ( empty( $args['item_type'] ) || BP_Suspend_Member::$type !== $args['item_type'] ) {
			return;
		}

		++$this->members_started;

		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$bb_background_updater::$table_name}" ), 'A batch started a member while jobs of another member were still queued.' ); // phpcs:ignore
	}

	/**
	 * The end of a pass.
	 *
	 * @return array[] Pass number, members started in the pass, arguments of the job expected next (null for none).
	 */
	public function data_end_of_pass() {
		return array(
			'pass 1 started members'  => array( 1, 2, array( 0, 2, 0 ) ),
			'pass 1 started nothing'  => array( 1, 0, null ),
			'pass 2 started a member' => array( 2, 1, array( 0, 3, 0 ) ),
			'pass 2 started nothing'  => array( 2, 0, null ),
			'pass 3 started a member' => array( 3, 1, null ),
			'pass 4 started a member' => array( 4, 1, null ),
		);
	}

	/**
	 * When no record is left, a new pass is queued from the first record only if this pass
	 * started a member, and never after the third pass.
	 *
	 * @dataProvider data_end_of_pass
	 *
	 * @param int        $pass     Pass number.
	 * @param int        $started  Members started in the pass.
	 * @param int[]|null $expected Arguments of the job expected next, null for none.
	 */
	public function test_end_of_pass( $pass, $started, $expected ) {
		list( $member_id ) = $this->create_member_with_activity();
		$suspend_id        = $this->mark_member_suspended( $member_id );

		// Called after the last record, the way the last batch of a pass is.
		bb_repair_suspended_member_content_batch( $suspend_id, $pass, $started );

		$this->assertSame( array(), $this->get_members_with_queued_walk() );

		$jobs = $this->get_batch_jobs();
		if ( null === $expected ) {
			$this->assertCount( 0, $jobs );
		} else {
			$this->assertCount( 1, $jobs );
			$this->assertSame( $expected, $jobs[0]['args'] );
		}
	}

	/**
	 * The whole repair: pass 1 starts the members a few at a time, pass 2 starts nothing and
	 * the repair ends.
	 */
	public function test_repair_runs_a_second_pass_and_ends() {
		list( $first_id, $first_activity )   = $this->create_member_with_activity();
		list( $second_id, $second_activity ) = $this->create_member_with_activity();

		$first_suspend_id  = $this->mark_member_suspended( $first_id );
		$second_suspend_id = $this->mark_member_suspended( $second_id );

		$this->set_members_per_batch( 1 );

		bb_background_repair_suspended_member_content();
		$this->run_queue();

		$this->assertSame(
			array(
				array( 0, 1, 0 ),
				array( $first_suspend_id, 1, 1 ),
				array( $second_suspend_id, 1, 2 ),
				array( 0, 2, 0 ),
				array( $second_suspend_id, 2, 0 ),
			),
			$this->batches_run
		);
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $first_activity, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $second_activity, BP_Suspend_Activity::$type, true ) );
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
		$this->assertSame( array( 0, 1, 0 ), $jobs[0]['args'] );

		bb_update_to_repair_suspended_member_content();

		$this->assertCount( 1, $this->get_batch_jobs() );
	}

	/**
	 * The queue never holds more than 5 repair batch jobs.
	 */
	public function test_no_more_than_five_batch_jobs_are_queued() {
		$this->assertSame( 0, bb_repair_suspended_member_content_queued_jobs() );

		for ( $i = 0; $i < 7; $i++ ) {
			bb_background_repair_suspended_member_content();
		}

		$this->assertCount( 5, $this->get_batch_jobs() );
		$this->assertSame( 5, bb_repair_suspended_member_content_queued_jobs() );
	}

	/**
	 * The repair is listed in Tools > Repair Community.
	 */
	public function test_tools_item_is_in_the_repair_list() {
		$items = wp_list_filter( apply_filters( 'bp_repair_list', array() ), array( 0 => 'bb-repair-suspended-member-content' ) );

		$this->assertCount( 1, $items );
		$item = current( $items );
		$this->assertSame( 'Hide content still visible for suspended members', $item[1] );
		$this->assertSame( 'bb_moderation_admin_repair_suspended_member_content', $item[2] );
		$this->assertTrue( is_callable( $item[2] ) );
	}

	/**
	 * The Tools item starts the repair from the first record, also within the hour in which
	 * the update step does not run again.
	 */
	public function test_tools_item_starts_the_repair() {
		list( $member_id, $activity_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		bb_update_to_repair_suspended_member_content();
		$this->delete_batch_jobs();

		$status = bb_moderation_admin_repair_suspended_member_content();

		$this->assertSame( 1, $status['status'] );
		$this->assertStringContainsString( 'content still visible for suspended members', $status['message'] );
		$this->assertStringContainsString( 'Started in the background', $status['message'] );

		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_suspended_member_content_batch', $jobs[0]['callback'] );
		$this->assertSame( array( 0, 1, 0 ), $jobs[0]['args'] );

		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
	}

	/**
	 * The Tools item does not queue a second chain while a repair job is in the queue,
	 * whatever record that job is at, and says the repair is already running.
	 */
	public function test_tools_item_does_not_queue_a_second_chain() {
		bb_moderation_admin_repair_suspended_member_content();
		$this->assertCount( 1, $this->get_batch_jobs() );

		$status = bb_moderation_admin_repair_suspended_member_content();

		$this->assertSame( 1, $status['status'] );
		$this->assertStringContainsString( 'Already running in the background', $status['message'] );
		$this->assertStringNotContainsString( 'Started in the background', $status['message'] );
		$this->assertCount( 1, $this->get_batch_jobs() );

		// A job in the middle of a later pass counts as well.
		$this->delete_batch_jobs();
		bb_background_repair_suspended_member_content( 40, 2, 3 );

		bb_moderation_admin_repair_suspended_member_content();

		$jobs = $this->get_batch_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( array( 40, 2, 3 ), $jobs[0]['args'] );
	}

	/**
	 * With the Moderation component inactive the Tools item queues nothing and says so.
	 */
	public function test_tools_item_does_nothing_when_moderation_inactive() {
		list( $member_id ) = $this->create_member_with_activity();
		$this->mark_member_suspended( $member_id );

		add_filter( 'bp_is_active', array( $this, 'moderation_inactive' ), 10, 2 );

		$status = bb_moderation_admin_repair_suspended_member_content();

		$this->assertSame( 0, $status['status'] );
		$this->assertCount( 0, $this->get_batch_jobs() );
		$this->assertSame( array(), $this->get_members_with_queued_walk() );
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

		bb_repair_suspended_member_content_batch();
		$this->assertCount( 0, $this->get_batch_jobs() );
		$this->assertSame( array(), $this->get_members_with_queued_walk() );
	}
	/**
	 * The repair only hides content. A member who was suspended before and still organises
	 * groups keeps their role, no site admin is added to the groups, and the listeners of
	 * a new suspension (`bp_suspend_hide_user`) do not run again.
	 */
	public function test_repair_leaves_group_organisers_and_suspension_listeners_alone() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups is not active.' );
		}

		list( $member_id, $activity_id ) = $this->create_member_with_activity();
		$owner_id                        = self::factory()->user->create();

		// Sole organiser of one group, co-organiser of another.
		$sole_group_id = self::factory()->group->create( array( 'creator_id' => $member_id ) );
		$co_group_id   = self::factory()->group->create( array( 'creator_id' => $owner_id ) );
		groups_join_group( $co_group_id, $member_id );
		$co_member = new BP_Groups_Member( $member_id, $co_group_id );
		$co_member->promote( 'admin' );

		$this->assertNotEmpty( groups_is_user_admin( $member_id, $sole_group_id ) );
		$this->assertNotEmpty( groups_is_user_admin( $member_id, $co_group_id ) );

		$this->mark_member_suspended( $member_id );

		$site_admins   = get_users(
			array(
				'role'    => 'administrator',
				'fields'  => 'id',
				'number'  => 1,
				'orderby' => 'ID',
				'exclude' => array( $member_id ),
			)
		);
		$site_admin_id = (int) current( $site_admins );
		$hide_actions  = did_action( 'bp_suspend_hide_' . BP_Suspend_Member::$type );

		bb_background_repair_suspended_member_content();
		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ), 'The activity is hidden.' );
		$this->assertSame( $hide_actions, did_action( 'bp_suspend_hide_' . BP_Suspend_Member::$type ), 'The suspension listeners did not run again.' );
		$this->assertNotEmpty( groups_is_user_admin( $member_id, $sole_group_id ), 'The member still organises the group they created.' );
		$this->assertNotEmpty( groups_is_user_admin( $member_id, $co_group_id ), 'The member still co-organises the other group.' );
		$this->assertFalse( (bool) groups_is_user_member( $site_admin_id, $sole_group_id ), 'No site admin was added to the group.' );
		$this->assertEmpty( groups_get_groupmeta( $sole_group_id, 'bb_suspended_users' ), 'The group did not record the member as a suspended organiser.' );
	}
	/**
	 * A suspended member whose only visible content is forum topics and replies, for example
	 * suspended while Forums was inactive and Forums switched on again since, is picked and the
	 * topics and replies get hidden.
	 */
	public function test_batch_hides_forum_content_of_member_with_only_forum_content() {
		if ( ! bp_is_active( 'forums' ) || ! function_exists( 'bbp_get_topic_post_type' ) ) {
			$this->markTestSkipped( 'Forums is not active.' );
		}

		$member_id = self::factory()->user->create();
		$forum_id  = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id  = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_author' => $member_id,
				'post_parent' => $forum_id,
			)
		);
		$reply_id  = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_reply_post_type(),
				'post_author' => $member_id,
				'post_parent' => $topic_id,
			)
		);

		$this->mark_member_suspended( $member_id );
		$this->assertTrue( bb_moderation_suspended_member_has_visible_content( $member_id ), 'The topic and the reply are visible.' );

		bb_repair_suspended_member_content_batch();
		$this->assertSame( array( $member_id ), $this->get_members_with_queued_walk(), 'The member is picked.' );
		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $topic_id, BP_Suspend_Forum_Topic::$type, true ), 'The topic is hidden.' );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $reply_id, BP_Suspend_Forum_Reply::$type, true ), 'The reply is hidden.' );
		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ), 'Nothing is visible after the repair.' );
	}

	/**
	 * Checking a member whose content is all hidden reads each content type with two queries,
	 * not one query for each hidden item.
	 */
	public function test_visible_content_check_does_not_query_each_hidden_item() {
		global $wpdb;

		$member_id = self::factory()->user->create();
		for ( $i = 0; $i < 30; $i++ ) {
			self::factory()->activity->create(
				array(
					'user_id'   => $member_id,
					'component' => 'activity',
					'type'      => 'activity_update',
				)
			);
		}

		BP_Suspend_Member::suspend_user( $member_id );
		$this->run_queue();

		$queries = $wpdb->num_queries;
		$this->assertFalse( bb_moderation_suspended_member_has_visible_content( $member_id ) );

		// At most two queries for each of the 10 content types, whatever the number of hidden items.
		$this->assertLessThanOrEqual( 20, $wpdb->num_queries - $queries );
	}
}
