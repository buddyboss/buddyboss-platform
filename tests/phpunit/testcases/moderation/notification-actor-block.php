<?php
/**
 * Tests that emails and notifications sent in the background respect a member block.
 *
 * @group moderation
 * @group notifications
 */
class BB_Tests_Moderation_Notification_Actor_Block extends BP_UnitTestCase {

	/**
	 * Current user before the test.
	 *
	 * @var int
	 */
	protected $old_user = 0;

	/**
	 * Test members, by role.
	 *
	 * @var array
	 */
	protected $users = array();

	/**
	 * Members who were emailed.
	 *
	 * @var array
	 */
	protected $emailed = array();

	public function setUp(): void {
		parent::setUp();

		$this->old_user = get_current_user_id();
		$this->emailed  = array();
		$this->users    = array( 'nobody' => 0 );
		foreach ( array( 'author', 'blocker', 'member', 'other' ) as $role ) {
			$this->users[ $role ] = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		}

		update_option( 'bpm_blocking_member_blocking', 1 );

		$on = array(
			'main'  => 'yes',
			'email' => 'yes',
			'web'   => 'yes',
			'app'   => 'yes',
		);
		update_option(
			'bb_enabled_notification',
			array_fill_keys( array( 'bb_new_mention', 'bb_groups_new_message', 'bb_messages_new', 'bb_forums_subscribed_discussion', 'bb_forums_subscribed_reply' ), $on )
		);

		foreach ( array( 'new-mention', 'group-message-email', 'messages-unread' ) as $email_type ) {
			$email_id = self::factory()->post->create(
				array(
					'post_type'   => bp_get_email_post_type(),
					'post_status' => 'publish',
				)
			);
			wp_set_object_terms( $email_id, $email_type, bp_get_email_tax_type() );
		}

		add_filter( 'pre_wp_mail', '__return_true' );
		add_action( 'bp_send_email', array( $this, 'record_email' ), 10, 3 );

		$this->set_current_user( $this->users['blocker'] );
		$moderation = bp_moderation_add(
			array(
				'content_id'   => $this->users['author'],
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'Member block',
			)
		);
		$this->assertNotEmpty( $moderation->id, 'Fixture: the block is saved.' );
	}

	public function tearDown(): void {
		remove_action( 'bp_send_email', array( $this, 'record_email' ), 10 );
		remove_filter( 'pre_wp_mail', '__return_true' );
		$this->set_current_user( $this->old_user );

		parent::tearDown();
	}

	/**
	 * Remember who is emailed.
	 *
	 * @param BP_Email           $email      Email.
	 * @param string             $email_type Email type.
	 * @param int|string|WP_User $to         Recipient.
	 */
	public function record_email( $email, $email_type, $to ) {
		$this->emailed[] = is_object( $to ) ? (int) $to->ID : (int) $to;
	}

	/**
	 * Members who got a notification.
	 *
	 * @param string $component_action Notification action.
	 *
	 * @return array
	 */
	protected function notified( $component_action ) {
		global $wpdb;

		return array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					'SELECT user_id FROM ' . buddypress()->notifications->table_name . ' WHERE component_action = %s ORDER BY id',
					$component_action
				)
			)
		);
	}

	/**
	 * Data provider: who is logged in while the job runs.
	 *
	 * @return array
	 */
	public function data_logged_in_user() {
		return array(
			'nobody'       => array( 'nobody' ),
			'author'       => array( 'author' ),
			'other member' => array( 'other' ),
		);
	}

	/**
	 * A mention, for example in a scheduled post that cron publishes.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_mention_skips_a_member_who_blocked_the_author( $logged_in ) {
		$this->set_current_user( $this->users['author'] );
		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $this->users['author'],
				'component' => 'activity',
				'type'      => 'activity_update',
				'content'   => 'Hello',
			)
		);

		$this->set_current_user( $this->users[ $logged_in ] );
		bp_activity_at_message_notification( $activity_id, $this->users['blocker'] );
		bp_activity_at_message_notification( $activity_id, $this->users['member'] );

		$this->assertSame( array( $this->users['member'] ), $this->emailed );
		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_new_mention' ) );
	}

	/**
	 * The email of a private message.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_private_message_email_skips_a_member_who_blocked_the_sender( $logged_in ) {
		// Otherwise the email is left to the delayed notifications job.
		update_option( 'delay_email_notification', 0 );

		$this->set_current_user( $this->users[ $logged_in ] );
		messages_notification_new_message(
			array(
				'id'         => 5,
				'thread_id'  => 5,
				'sender_id'  => $this->users['author'],
				'subject'    => 'Subject',
				'message'    => 'Message',
				'recipients' => array(
					(object) array( 'user_id' => $this->users['blocker'] ),
					(object) array( 'user_id' => $this->users['member'] ),
				),
			)
		);

		$this->assertSame( array( $this->users['member'] ), $this->emailed );
	}

	/**
	 * The queued emails and notifications of a message.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_queued_message_jobs_skip_a_member_who_blocked_the_sender( $logged_in ) {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->users['other'] ) );
		bp_messages_update_meta( 5, 'group_id', $group_id );

		$this->set_current_user( $this->users[ $logged_in ] );
		bb_render_messages_recipients(
			array(
				(object) array( 'user_id' => $this->users['blocker'] ),
				(object) array( 'user_id' => $this->users['member'] ),
			),
			'group-message-email',
			'messages',
			5,
			$this->users['author'],
			array(
				'message_id'  => 5,
				'sender.name' => 'Author',
			)
		);
		bb_add_background_notifications(
			array( $this->users['blocker'], $this->users['member'] ),
			5,
			$this->users['author'],
			buddypress()->messages->id,
			'bb_groups_new_message',
			'',
			true,
			$this->users['author'],
			$group_id
		);

		$this->assertSame( array( $this->users['member'] ), $this->emailed );
		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_groups_new_message' ) );
	}

	/**
	 * The forum and discussion subscription jobs. The discussion belongs to another member, so the
	 * author of the reply counts, not the author of the discussion.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_forum_subscription_jobs_skip_a_member_who_blocked_the_author( $logged_in ) {
		$this->set_current_user( $this->users['other'] );
		$forum_id = bbp_insert_forum(
			array(
				'post_title'  => 'Forum',
				'post_author' => $this->users['other'],
			)
		);
		$topics   = array();
		foreach ( array( 'author', 'other' ) as $role ) {
			$topics[ $role ] = bbp_insert_topic(
				array(
					'post_parent'  => $forum_id,
					'post_title'   => 'Discussion',
					'post_content' => 'Content',
					'post_author'  => $this->users[ $role ],
				),
				array( 'forum_id' => $forum_id )
			);
		}
		$reply_id = bbp_insert_reply(
			array(
				'post_parent'  => $topics['other'],
				'post_content' => 'Reply',
				'post_author'  => $this->users['author'],
			),
			array(
				'forum_id' => $forum_id,
				'topic_id' => $topics['other'],
			)
		);

		$job = array(
			'user_ids' => array( $this->users['blocker'], $this->users['member'] ),
			'data'     => array(
				'author_id'    => $this->users['author'],
				'email_tokens' => array( 'tokens' => array() ),
			),
		);

		$discussion                     = $job;
		$discussion['type']             = 'forum';
		$discussion['item_id']          = $forum_id;
		$discussion['data']['topic_id'] = $topics['author'];

		$reply                     = $job;
		$reply['type']             = 'topic';
		$reply['item_id']          = $topics['other'];
		$reply['data']['reply_id'] = $reply_id;
		$reply['data']['topic_id'] = $topics['other'];

		$this->set_current_user( $this->users[ $logged_in ] );
		BP_Forums_Notification::instance()->bb_send_forums_subscribed_discussion( $discussion );
		BP_Forums_Notification::instance()->bb_send_forums_subscribed_reply( $reply );

		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_forums_subscribed_discussion' ) );
		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_forums_subscribed_reply' ) );
	}

	/**
	 * Every type checks the block against the actor. Without an actor the logged-in member is used,
	 * so callers that do not pass one keep working.
	 *
	 * @ticket PROD-11081
	 */
	public function test_actor_is_used_and_defaults_to_the_logged_in_member() {
		foreach ( array( 'activity', 'messages', 'forums', 'groups' ) as $type ) {
			$args = array(
				'type'              => $type,
				'recipient_user_id' => $this->users['blocker'],
			);

			$this->set_current_user( $this->users['other'] );
			$this->assertTrue( bb_moderation_allowed_specific_notification( $args + array( 'actor_id' => $this->users['author'] ) ), $type );
			$this->assertFalse( bb_moderation_allowed_specific_notification( $args ), $type );
			$this->assertFalse( bb_moderation_allowed_specific_notification( $args + array( 'actor_id' => $this->users['member'] ) ), $type );

			$this->set_current_user( $this->users['author'] );
			$this->assertTrue( bb_moderation_allowed_specific_notification( $args ), $type );
			$this->assertFalse( bb_moderation_allowed_specific_notification( $args + array( 'actor_id' => $this->users['member'] ) ), $type );
		}
	}
}
