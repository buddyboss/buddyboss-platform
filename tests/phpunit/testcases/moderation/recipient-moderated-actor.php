<?php
/**
 * Block checks of notification fan-outs read the member who acted, not the current user.
 *
 * Follower and group-subscription emails go out from background jobs, where the current
 * user is 0 (cron) or whoever's request happened to run the queue.
 *
 * @group moderation
 * @group moderation_recipient
 */
class BB_Tests_Moderation_Recipient_Moderated_Actor extends BP_UnitTestCase {

	/**
	 * Blocking setting before the test.
	 *
	 * @var mixed
	 */
	protected $blocking_option;

	public function set_up() {
		parent::set_up();

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		$this->blocking_option = get_option( 'bpm_blocking_member_blocking' );
		update_option( 'bpm_blocking_member_blocking', 1 );

		// The follower job re-queues itself; keep the loopback dispatch off the network.
		add_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );
		update_option( 'bpm_blocking_member_blocking', $this->blocking_option );

		parent::tear_down();
	}

	/**
	 * Answer every outgoing HTTP request locally.
	 *
	 * @return array
	 */
	public function short_circuit_http() {
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
		);
	}

	/**
	 * Record that $blocker blocked $blocked, the way the Block Member button does.
	 *
	 * @param int $blocker Member who blocks.
	 * @param int $blocked Member who is blocked.
	 */
	protected function block( $blocker, $blocked ) {
		self::set_current_user( $blocker );
		$moderation = bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->assertInstanceOf( 'BP_Moderation', $moderation );
		$this->assertTrue( bp_moderation_is_user_blocked( $blocked, $blocker ) );
	}

	/**
	 * The recipient blocked the poster: moderated, even with no current user.
	 */
	public function test_recipient_blocked_poster_is_moderated_as_user_zero() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$this->block( $recipient, $poster );

		self::set_current_user( 0 );

		$this->assertTrue( (bool) apply_filters( 'bb_is_recipient_moderated', false, $recipient, $poster ) );
	}

	/**
	 * The poster blocked the recipient: moderated, even with no current user.
	 */
	public function test_poster_blocked_recipient_is_moderated_as_user_zero() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$this->block( $poster, $recipient );

		self::set_current_user( 0 );

		$this->assertTrue( (bool) apply_filters( 'bb_is_recipient_moderated', false, $recipient, $poster ) );
	}

	/**
	 * A block made by whoever runs the queue says nothing about the poster and recipient.
	 */
	public function test_block_by_unrelated_current_user_does_not_moderate_pair() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$runner    = self::factory()->user->create();
		$this->block( $runner, $recipient );

		self::set_current_user( $runner );

		$this->assertFalse( (bool) apply_filters( 'bb_is_recipient_moderated', false, $recipient, $poster ) );
	}

	/**
	 * No block between the two members: not moderated.
	 */
	public function test_unblocked_pair_is_not_moderated() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		self::set_current_user( 0 );

		$this->assertFalse( (bool) apply_filters( 'bb_is_recipient_moderated', false, $recipient, $poster ) );
	}

	/**
	 * Without an actor id the check still reads the current user, as before.
	 */
	public function test_without_actor_the_current_user_is_used() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$this->block( $recipient, $poster );

		self::set_current_user( $poster );

		$this->assertTrue( (bool) apply_filters( 'bb_is_recipient_moderated', false, $recipient, 0 ) );
		$this->assertTrue( bb_moderation_is_user_blocked_by( $recipient ) );
	}

	/**
	 * bb_moderation_is_user_blocked_by() can be asked about a member other than the current user.
	 */
	public function test_blocked_by_reads_the_given_member() {
		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$this->block( $recipient, $poster );

		self::set_current_user( 0 );

		$this->assertTrue( bb_moderation_is_user_blocked_by( $recipient, $poster ) );
		$this->assertFalse( bb_moderation_is_user_blocked_by( $poster, $recipient ) );
	}

	/**
	 * Followers' new-post notifications skip a follower who blocked the poster, in the background job.
	 */
	public function test_following_post_notification_skips_follower_who_blocked_poster() {
		if ( ! bp_is_active( 'activity' ) || ! bp_is_active( 'notifications' ) ) {
			$this->markTestSkipped( 'Activity and Notifications components are required.' );
		}

		$poster   = self::factory()->user->create();
		$blocker  = self::factory()->user->create();
		$follower = self::factory()->user->create();

		bp_start_following(
			array(
				'leader_id'   => $poster,
				'follower_id' => $blocker,
			)
		);
		bp_start_following(
			array(
				'leader_id'   => $poster,
				'follower_id' => $follower,
			)
		);
		$this->block( $blocker, $poster );

		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $poster,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);

		// The background job runs without a logged-in member.
		self::set_current_user( 0 );

		bb_activity_following_post_notification(
			array(
				'activity' => new BP_Activity_Activity( $activity_id ),
				'item_id'  => $poster,
				'paged'    => 1,
			)
		);

		$this->assertSame( 0, $this->count_following_notifications( $blocker, $activity_id ), 'A follower who blocked the poster is notified.' );
		$this->assertSame( 1, $this->count_following_notifications( $follower, $activity_id ), 'A follower with no block is not notified.' );
	}

	/**
	 * A member who runs the follower job does not drop followers they blocked or were blocked by.
	 */
	public function test_following_post_notification_ignores_blocks_of_member_running_job() {
		if ( ! bp_is_active( 'activity' ) || ! bp_is_active( 'notifications' ) ) {
			$this->markTestSkipped( 'Activity and Notifications components are required.' );
		}

		$poster     = self::factory()->user->create();
		$unrelated  = self::factory()->user->create();
		$blocked    = self::factory()->user->create();
		$blocked_by = self::factory()->user->create();

		foreach ( array( $blocked, $blocked_by ) as $follower ) {
			bp_start_following(
				array(
					'leader_id'   => $poster,
					'follower_id' => $follower,
				)
			);
		}
		$this->block( $unrelated, $blocked );
		$this->block( $blocked_by, $unrelated );

		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $poster,
				'component' => 'activity',
				'type'      => 'activity_update',
			)
		);

		// The queue is run by an unrelated member's request.
		self::set_current_user( $unrelated );

		bb_activity_following_post_notification(
			array(
				'activity' => new BP_Activity_Activity( $activity_id ),
				'item_id'  => $poster,
				'paged'    => 1,
			)
		);

		$this->assertSame( 1, $this->count_following_notifications( $blocked, $activity_id ), 'A follower the job runner blocked is not notified.' );
		$this->assertSame( 1, $this->count_following_notifications( $blocked_by, $activity_id ), 'A follower who blocked the job runner is not notified.' );
	}

	/**
	 * Group-subscription rule: the recipient blocked the poster, read for the given actor.
	 */
	public function test_group_rule_reads_actor_id_as_user_zero() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is required.' );
		}

		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$organizer = self::factory()->user->create();
		$group_id  = self::factory()->group->create( array( 'creator_id' => $organizer ) );
		groups_join_group( $group_id, $poster );
		groups_join_group( $group_id, $recipient );
		$this->block( $recipient, $poster );

		self::set_current_user( 0 );

		$args = array(
			'type'              => buddypress()->groups->id,
			'group_id'          => $group_id,
			'recipient_user_id' => $recipient,
			'actor_id'          => $poster,
		);

		$this->assertTrue( bb_moderation_allowed_specific_notification( $args ), 'A member who blocked the poster still gets the group post.' );

		// The poster blocking the recipient is not part of the group rule.
		$other = self::factory()->user->create();
		groups_join_group( $group_id, $other );
		$this->block( $poster, $other );
		self::set_current_user( 0 );
		$this->assertFalse(
			bb_moderation_allowed_specific_notification( array_merge( $args, array( 'recipient_user_id' => $other ) ) )
		);

		// Organizers keep getting every post of their group.
		$poster2 = self::factory()->user->create();
		groups_join_group( $group_id, $poster2 );
		$this->block( $organizer, $poster2 );
		self::set_current_user( 0 );
		$this->assertFalse(
			bb_moderation_allowed_specific_notification(
				array_merge(
					$args,
					array(
						'recipient_user_id' => $organizer,
						'actor_id'          => $poster2,
					)
				)
			)
		);
	}

	/**
	 * Group-subscription rule without actor_id keeps reading the current user.
	 */
	public function test_group_rule_without_actor_reads_current_user() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is required.' );
		}

		$poster    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$group_id  = self::factory()->group->create( array( 'creator_id' => self::factory()->user->create() ) );
		groups_join_group( $group_id, $recipient );
		$this->block( $recipient, $poster );

		$args = array(
			'type'              => buddypress()->groups->id,
			'group_id'          => $group_id,
			'recipient_user_id' => $recipient,
		);

		self::set_current_user( $poster );
		$this->assertTrue( bb_moderation_allowed_specific_notification( $args ) );
	}

	/**
	 * Count a member's follower notifications for one activity.
	 *
	 * @param int $user_id     Member.
	 * @param int $activity_id Activity.
	 *
	 * @return int
	 */
	protected function count_following_notifications( $user_id, $activity_id ) {
		return count(
			BP_Notifications_Notification::get(
				array(
					'user_id'          => $user_id,
					'item_id'          => $activity_id,
					'component_action' => 'bb_activity_following_post',
					'is_new'           => 1,
				)
			)
		);
	}
}
