<?php
/**
 * Member suspension walk across components (PROD-11082).
 *
 * Suspending a member hides their content one step at a time. The step after blog comments
 * was always `forum`, so with the Forums component inactive the walk stopped there and no
 * activity, document, photo or video was hidden.
 *
 * @group moderation
 * @group moderation_suspend
 */
class BB_Tests_Moderation_Suspend_Member_Walk extends BP_UnitTestCase {

	/**
	 * Components that take part in the walk, in walk order.
	 *
	 * @var string[]
	 */
	protected $walk_components = array( 'forums', 'activity', 'document', 'media', 'video' );

	public function set_up() {
		parent::set_up();

		if ( ! bp_is_active( 'moderation' ) || ! class_exists( 'BP_Suspend_Member' ) ) {
			$this->markTestSkipped( 'Moderation is not loaded.' );
		}

		$this->empty_queue();
	}

	/**
	 * Remove every queued background job, so a test only sees the jobs it queued.
	 */
	protected function empty_queue() {
		global $wpdb, $bb_background_updater;

		if ( empty( $bb_background_updater ) ) {
			$this->markTestSkipped( 'Background updater is not loaded.' );
		}

		$wpdb->query( "DELETE FROM {$bb_background_updater::$table_name}" ); // phpcs:ignore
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
	 * Walk components reported as active by filter_walk_components(), or null for no filter.
	 *
	 * @var string[]|null
	 */
	protected $filtered_components = null;

	public function tear_down() {
		remove_filter( 'bp_is_active', array( $this, 'filter_walk_components' ), 10 );
		$this->filtered_components = null;

		parent::tear_down();
	}

	/**
	 * Report only the given walk components as active for the rest of the test. Other
	 * components keep their state.
	 *
	 * @param string[] $active Walk components to report as active.
	 */
	protected function set_active_walk_components( $active ) {
		$this->filtered_components = $active;
		add_filter( 'bp_is_active', array( $this, 'filter_walk_components' ), 10, 2 );
	}

	/**
	 * `bp_is_active` filter for set_active_walk_components().
	 *
	 * @param bool   $retval    Whether the component is active.
	 * @param string $component Component name.
	 *
	 * @return bool
	 */
	public function filter_walk_components( $retval, $component ) {
		if ( null === $this->filtered_components || ! in_array( $component, $this->walk_components, true ) ) {
			return $retval;
		}

		return in_array( $component, $this->filtered_components, true );
	}

	/**
	 * Deactivate every walk component that is active now, except the given ones.
	 *
	 * @param string[] $keep Walk components to leave as they are.
	 */
	protected function deactivate_walk_components_except( $keep ) {
		foreach ( $this->walk_components as $component ) {
			if ( ! in_array( $component, $keep, true ) && bp_is_active( $component ) ) {
				$this->deactivate_component( $component );
			}
		}
	}

	/**
	 * Create a member with one activity post and one activity comment.
	 *
	 * @return array Member ID, activity ID, comment ID.
	 */
	protected function create_member_with_content() {
		$member_id   = self::factory()->user->create();
		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $member_id,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);
		$comment_id  = self::factory()->activity->create(
			array(
				'user_id'           => $member_id,
				'component'         => 'activity',
				'type'              => 'activity_comment',
				'item_id'           => $activity_id,
				'secondary_item_id' => $activity_id,
			)
		);

		return array( $member_id, $activity_id, $comment_id );
	}

	/**
	 * Whether the walk left a suspend or unsuspend marker on the member.
	 *
	 * @param int    $member_id Member ID.
	 * @param string $meta_key  `suspend` or `unsuspend`.
	 *
	 * @return bool
	 */
	protected function walk_is_marked_running( $member_id, $meta_key ) {
		$suspend_id = BP_Core_Suspend::get_suspend_id( $member_id, BP_Suspend_Member::$type );

		return ! empty( bb_suspend_get_meta( $suspend_id, $meta_key ) );
	}

	/**
	 * Step combinations: active walk components, current step, expected next step.
	 *
	 * @return array[]
	 */
	public function data_next_step() {
		$all = array( 'forums', 'activity', 'document', 'media', 'video' );

		return array(
			'all active, forum'                           => array( $all, 'forum', 'forum_topic' ),
			'all active, last forum step'                 => array( $all, 'forum_reply', 'activity' ),
			'all active, activity comment'                => array( $all, 'activity_comment', 'document_folder' ),
			'all active, last step'                       => array( $all, 'video', null ),
			'all active, unknown step'                    => array( $all, 'not_a_step', null ),
			'forums inactive, forum'                      => array( array( 'activity', 'document', 'media', 'video' ), 'forum', 'activity' ),
			'forums inactive, last forum step'            => array( array( 'activity', 'document', 'media', 'video' ), 'forum_reply', 'activity' ),
			'forums inactive, activity'                   => array( array( 'activity', 'document', 'media', 'video' ), 'activity', 'activity_comment' ),
			'forums and activity inactive, forum'         => array( array( 'document', 'media', 'video' ), 'forum', 'document_folder' ),
			'forums and media inactive, activity comment' => array( array( 'activity' ), 'activity_comment', null ),
			'only video active, forum'                    => array( array( 'video' ), 'forum', 'video' ),
			'none active, forum'                          => array( array(), 'forum', null ),
			'activity inactive, last forum step'          => array( array( 'forums', 'document', 'media', 'video' ), 'forum_reply', 'document_folder' ),
			'document inactive, document'                 => array( array( 'forums', 'activity', 'media', 'video' ), 'document', 'media_album' ),
			'document inactive, activity comment'         => array( array( 'forums', 'activity', 'media', 'video' ), 'activity_comment', 'media_album' ),
			'video inactive, media'                       => array( array( 'forums', 'activity', 'document', 'media' ), 'media', null ),
		);
	}

	/**
	 * The next step is the first step of an active component after the current step, also
	 * when the current step belongs to an inactive component.
	 *
	 * @dataProvider data_next_step
	 *
	 * @param string[]    $active   Active walk components.
	 * @param string      $current  Current step.
	 * @param string|null $expected Expected next step.
	 */
	public function test_find_active_component_returns_next_active_step( $active, $current, $expected ) {
		$this->set_active_walk_components( $active );

		$this->assertSame( $expected, BP_Suspend_Member::find_active_component( BP_Suspend_Member::$components, $current ) );
	}

	/**
	 * With Forums inactive, suspending a member hides their activity and activity comments.
	 */
	public function test_suspend_hides_activity_when_forums_inactive() {
		list( $member_id, $activity_id, $comment_id ) = $this->create_member_with_content();

		$this->deactivate_component( 'forums' );
		$this->assertFalse( bp_is_active( 'forums' ) );

		BP_Suspend_Member::suspend_user( $member_id );
		$this->assertTrue( $this->walk_is_marked_running( $member_id, 'suspend' ), 'The walk is marked as running until its jobs are done.' );

		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ), 'The activity is marked as suspended.' );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $comment_id, BP_Suspend_Activity_Comment::$type, true ), 'The activity comment is marked as suspended.' );
		$this->assertFalse( $this->walk_is_marked_running( $member_id, 'suspend' ), 'The walk marker is removed at the end.' );
	}

	/**
	 * With Forums active, suspending a member hides their activity and activity comments.
	 */
	public function test_suspend_hides_activity_when_forums_active() {
		list( $member_id, $activity_id, $comment_id ) = $this->create_member_with_content();

		$this->assertTrue( bp_is_active( 'forums' ) );

		BP_Suspend_Member::suspend_user( $member_id );
		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $comment_id, BP_Suspend_Activity_Comment::$type, true ) );
		$this->assertFalse( $this->walk_is_marked_running( $member_id, 'suspend' ) );
	}

	/**
	 * With Forums and the media components inactive, the walk hides activity and ends.
	 */
	public function test_suspend_hides_activity_when_only_activity_is_active() {
		list( $member_id, $activity_id, $comment_id ) = $this->create_member_with_content();

		$this->deactivate_walk_components_except( array( 'activity' ) );
		$this->assertFalse( bp_is_active( 'forums' ) );
		$this->assertFalse( bp_is_active( 'media' ) );

		BP_Suspend_Member::suspend_user( $member_id );
		$this->run_queue();

		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $comment_id, BP_Suspend_Activity_Comment::$type, true ) );
		$this->assertFalse( $this->walk_is_marked_running( $member_id, 'suspend' ) );
	}

	/**
	 * With Forums inactive, unsuspending a member shows their activity and activity comments again.
	 */
	public function test_unsuspend_shows_activity_when_forums_inactive() {
		list( $member_id, $activity_id, $comment_id ) = $this->create_member_with_content();

		// Suspended while Forums was active, so the content is hidden on every version.
		BP_Suspend_Member::suspend_user( $member_id );
		$this->run_queue();
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ) );
		$this->assertTrue( BP_Core_Suspend::check_suspended_content( $comment_id, BP_Suspend_Activity_Comment::$type, true ) );

		$this->deactivate_component( 'forums' );

		BP_Suspend_Member::unsuspend_user( $member_id );
		$this->run_queue();

		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $activity_id, BP_Suspend_Activity::$type, true ), 'The activity is no longer marked as suspended.' );
		$this->assertFalse( BP_Core_Suspend::check_suspended_content( $comment_id, BP_Suspend_Activity_Comment::$type, true ), 'The activity comment is no longer marked as suspended.' );
		$this->assertFalse( $this->walk_is_marked_running( $member_id, 'unsuspend' ), 'The walk marker is removed at the end.' );
	}
}
