<?php
/**
 * Tests for the block check between a notification sender and its recipient.
 *
 * @group moderation
 * @group activity
 * @group notifications
 */
class BB_Tests_Moderation_Recipient_Moderated extends BP_UnitTestCase {

	/**
	 * Current user before the test.
	 *
	 * @var int
	 */
	protected $old_user = 0;

	public function setUp(): void {
		parent::setUp();

		$this->old_user = get_current_user_id();
		update_option( 'bpm_blocking_member_blocking', 1 );
	}

	public function tearDown(): void {
		$this->set_current_user( $this->old_user );

		parent::tearDown();
	}

	/**
	 * Create a subscriber.
	 *
	 * @return int
	 */
	protected function member() {
		return self::factory()->user->create( array( 'role' => 'subscriber' ) );
	}

	/**
	 * Block a member.
	 *
	 * @param int $blocker Blocking member.
	 * @param int $blocked Member to block.
	 */
	protected function block( $blocker, $blocked ) {
		$this->set_current_user( $blocker );

		$moderation = bp_moderation_add(
			array(
				'content_id'   => $blocked,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'Member block',
			)
		);

		$this->assertNotEmpty( $moderation->id, 'Fixture: the block is saved.' );
	}

	/**
	 * Ask whether the recipient is moderated for the sender.
	 *
	 * @param int $recipient Recipient user ID.
	 * @param int $sender    Sender user ID.
	 *
	 * @return bool
	 */
	protected function is_moderated( $recipient, $sender ) {
		return apply_filters( 'bb_is_recipient_moderated', false, $recipient, $sender );
	}

	/**
	 * Data provider: who blocked, and who is logged in when the check runs.
	 *
	 * @return array
	 */
	public function data_block_and_logged_in_user() {
		$cases = array();
		foreach ( array( 'recipient', 'sender' ) as $blocker ) {
			foreach ( array( 'nobody', 'sender', 'other' ) as $logged_in ) {
				$cases[ "$blocker blocked, $logged_in logged in" ] = array( $blocker, $logged_in );
			}
		}

		return $cases;
	}

	/**
	 * A block in either direction counts, whoever is logged in. Background jobs run with nobody
	 * logged in, or as an unrelated member.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_block_and_logged_in_user
	 *
	 * @param string $blocker   Who blocked.
	 * @param string $logged_in Who is logged in.
	 */
	public function test_block_counts_whoever_is_logged_in( $blocker, $logged_in ) {
		$users = array(
			'nobody'    => 0,
			'recipient' => $this->member(),
			'sender'    => $this->member(),
			'other'     => $this->member(),
		);
		$third = $this->member();

		$this->block( $users[ $blocker ], $users[ 'sender' === $blocker ? 'recipient' : 'sender' ] );
		$this->set_current_user( $users[ $logged_in ] );

		$this->assertTrue( $this->is_moderated( $users['recipient'], $users['sender'] ) );
		$this->assertFalse( $this->is_moderated( $third, $users['sender'] ), 'A member outside the block is not affected.' );
	}

	/**
	 * A block that belongs to the logged-in member does not count for two other members.
	 *
	 * @ticket PROD-11081
	 */
	public function test_block_of_an_unrelated_logged_in_member_does_not_count() {
		$recipient = $this->member();
		$sender    = $this->member();
		$other     = $this->member();

		$this->block( $other, $recipient );
		$this->set_current_user( $other );

		$this->assertFalse( $this->is_moderated( $recipient, $sender ) );
		$this->assertTrue( $this->is_moderated( $recipient, $other ) );
	}

	/**
	 * Without a sender the logged-in member is used.
	 *
	 * @ticket PROD-11081
	 */
	public function test_empty_sender_falls_back_to_the_logged_in_member() {
		$recipient = $this->member();
		$sender    = $this->member();

		$this->block( $recipient, $sender );
		$this->set_current_user( $sender );

		$this->assertTrue( $this->is_moderated( $recipient, 0 ) );
	}

	/**
	 * An old block does not count while member blocking is off.
	 *
	 * @ticket PROD-11081
	 */
	public function test_block_does_not_count_while_member_blocking_is_off() {
		$a = $this->member();
		$b = $this->member();

		$this->block( $a, $b );
		$this->set_current_user( 0 );
		update_option( 'bpm_blocking_member_blocking', 0 );

		$this->assertFalse( $this->is_moderated( $a, $b ) );
		$this->assertFalse( $this->is_moderated( $b, $a ) );
	}

	/**
	 * The follower job, run with nobody logged in, skips a follower who blocked the poster and
	 * still notifies the others.
	 *
	 * @ticket PROD-11081
	 */
	public function test_follower_job_without_a_logged_in_user_skips_a_blocking_follower() {
		$poster   = $this->member();
		$blocker  = $this->member();
		$follower = $this->member();

		foreach ( array( $blocker, $follower ) as $user_id ) {
			bp_start_following(
				array(
					'leader_id'   => $poster,
					'follower_id' => $user_id,
				)
			);
		}

		$this->block( $blocker, $poster );

		$this->set_current_user( $poster );
		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $poster,
				'component' => 'activity',
				'type'      => 'activity_update',
				'content'   => 'New post',
			)
		);

		$this->set_current_user( 0 );
		$followers = array_map( 'intval', bp_get_followers( array( 'user_id' => $poster ) ) );
		$this->assertContains( $blocker, $followers, 'Fixture: the job sees the follower who blocked the poster.' );

		bb_activity_following_post_notification(
			array(
				'activity'  => new BP_Activity_Activity( $activity_id ),
				'usernames' => array(),
				'item_id'   => $poster,
				'paged'     => 1,
			)
		);

		global $wpdb;
		$notified = array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					'SELECT user_id FROM ' . buddypress()->notifications->table_name . ' WHERE component_action = %s AND item_id = %d',
					'bb_activity_following_post',
					$activity_id
				)
			)
		);

		$this->assertSame( array( $follower ), $notified );
	}
}
