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
			array_fill_keys( array( 'bb_new_mention', 'bb_activity_comment', 'bb_groups_new_message', 'bb_messages_new', 'bb_forums_subscribed_discussion', 'bb_forums_subscribed_reply' ), $on )
		);

		foreach ( array( 'new-mention', 'activity-comment', 'activity-comment-author', 'group-message-email', 'messages-unread' ) as $email_type ) {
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
	 * A mention to members who turned the mention emails off: the notification respects the block too.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_mention_with_emails_off_skips_a_member_who_blocked_the_author( $logged_in ) {
		foreach ( array( 'blocker', 'member' ) as $role ) {
			update_user_meta( $this->users[ $role ], 'bb_new_mention', 'no' );
			$this->assertFalse( bb_is_notification_enabled( $this->users[ $role ], 'bb_new_mention' ), 'Fixture: the email is off.' );
		}

		$this->set_current_user( $this->users['author'] );
		$activity_id = $this->create_activity( 'author' );

		$this->set_current_user( $this->users[ $logged_in ] );
		bp_activity_at_message_notification( $activity_id, $this->users['blocker'] );
		bp_activity_at_message_notification( $activity_id, $this->users['member'] );

		$this->assertSame( array(), $this->emailed );
		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_new_mention' ) );
	}

	/**
	 * Create an activity, or a comment on one.
	 *
	 * @param string $role      Author.
	 * @param int    $parent_id Optional. Activity to comment on.
	 *
	 * @return int
	 */
	protected function create_activity( $role, $parent_id = 0 ) {
		return self::factory()->activity->create(
			array(
				'user_id'           => $this->users[ $role ],
				'component'         => 'activity',
				'type'              => $parent_id ? 'activity_comment' : 'activity_update',
				'content'           => 'Hello',
				'item_id'           => $parent_id,
				'secondary_item_id' => $parent_id,
			)
		);
	}

	/**
	 * A comment on a post, and a reply to a comment: the email and the notification, each on its own.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_activity_comments_skip_a_member_who_blocked_the_commenter( $logged_in ) {
		$author = $this->users['author'];
		$this->set_current_user( $this->users['other'] );
		$others_post = $this->create_activity( 'other' );

		// The notification callbacks have their own check, they are called separately below.
		remove_action( 'bp_activity_sent_reply_to_update_notification', 'bp_activity_update_reply_add_notification', 10 );
		remove_action( 'bp_activity_sent_reply_to_reply_notification', 'bp_activity_comment_reply_add_notification', 10 );

		foreach ( array( 'blocker', 'member' ) as $role ) {
			$this->set_current_user( $this->users['other'] );
			$post    = $this->create_activity( $role );
			$comment = $this->create_activity( $role, $others_post );

			$this->set_current_user( $this->users[ $logged_in ] );
			$params        = array(
				'activity_id' => $post,
				'parent_id'   => $post,
				'content'     => 'Comment',
			);
			$this->emailed = array();
			bp_activity_new_comment_notification( 900001, $author, $params );
			$this->assertSame( 'member' === $role ? array( $this->users['member'] ) : array(), $this->emailed, 'Comment on a post: email.' );

			bp_activity_update_reply_add_notification( new BP_Activity_Activity( $post ), 900001, $author, $params );
			$this->assertSame( 'member' === $role ? array( $this->users['member'] ) : array(), $this->notified( 'bb_activity_comment' ), 'Comment on a post: notification.' );

			$params        = array(
				'activity_id' => $others_post,
				'parent_id'   => $comment,
				'content'     => 'Reply',
			);
			$this->emailed = array();
			bp_activity_new_comment_notification( 900002, $author, $params );
			$expected = array( $this->users['other'] );
			if ( 'member' === $role ) {
				$expected[] = $this->users['member'];
			}
			$this->assertSame( $expected, $this->emailed, 'Reply to a comment: email.' );

			bp_activity_comment_reply_add_notification( new BP_Activity_Activity( $comment ), 900002, $author, $params );
			$this->assertSame( 'member' === $role ? array( $this->users['member'], $this->users['member'] ) : array(), $this->notified( 'bb_activity_comment' ), 'Reply to a comment: notification.' );
		}
	}

	/**
	 * The email and the notification of a group message that are not queued.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_logged_in_user
	 *
	 * @param string $logged_in Who is logged in.
	 */
	public function test_group_message_skips_a_member_who_blocked_the_sender( $logged_in ) {
		update_option( 'delay_email_notification', 0 );

		$group_id = self::factory()->group->create( array( 'creator_id' => $this->users['other'] ) );
		bp_messages_update_meta( 6, 'group_id', $group_id );
		bp_messages_update_meta( 6, 'message_from', 'group' );

		$message = array(
			'id'         => 6,
			'thread_id'  => 6,
			'sender_id'  => $this->users['author'],
			'subject'    => 'Subject',
			'message'    => 'Message',
			'recipients' => array(
				(object) array( 'user_id' => $this->users['blocker'] ),
				(object) array( 'user_id' => $this->users['member'] ),
			),
		);

		$this->set_current_user( $this->users[ $logged_in ] );
		group_messages_notification_new_message( $message );
		bp_messages_message_sent_add_notification( (object) $message );

		$this->assertSame( array( $this->users['member'] ), $this->emailed );
		$this->assertSame( array( $this->users['member'] ), $this->notified( 'bb_groups_new_message' ) );
	}

	/**
	 * The delayed email of a group message follows the immediate one: a member who blocked the sender
	 * does not get it, unless that member organizes the group. In a private thread, and with the
	 * groups component off, the block always counts.
	 *
	 * @ticket PROD-11081
	 */
	public function test_delayed_message_email_follows_the_rule_of_the_immediate_email() {
		global $wpdb;

		$expected = array(
			'member blocked, not in charge' => array( 'other', true, array( $this->users['member'] ) ),
			'organizer blocked'             => array( 'blocker', true, array( $this->users['blocker'], $this->users['member'] ) ),
			'private thread'                => array( 'blocker', false, array( $this->users['member'] ) ),
			'groups component off'          => array( 'other', true, array( $this->users['member'] ) ),
		);

		$thread_id = 700000;
		foreach ( $expected as $label => $case ) {
			++$thread_id;
			$group_id = self::factory()->group->create( array( 'creator_id' => $this->users[ $case[0] ] ) );
			$wpdb->insert(
				buddypress()->messages->table_name_messages,
				array(
					'thread_id' => $thread_id,
					'sender_id' => $this->users['author'],
					'subject'   => 'Subject',
					'message'   => 'Message',
					'date_sent' => bp_core_current_time(),
				)
			);
			$message_id = $wpdb->insert_id;
			if ( $case[1] ) {
				bp_messages_update_meta( $message_id, 'group_id', $group_id );
				bp_messages_update_meta( $message_id, 'group_message_users', 'all' );
				bp_messages_update_meta( $message_id, 'group_message_type', 'open' );
			}

			$recipients = array();
			foreach ( array( 'blocker', 'member' ) as $role ) {
				$recipients[ $this->users[ $role ] ] = array(
					array(
						'message_id'    => $message_id,
						'sender_id'     => $this->users['author'],
						'recipients_id' => $this->users[ $role ],
						'message'       => 'Message',
					),
				);
			}

			$this->set_current_user( 0 );
			$this->emailed     = array();
			$active_components = buddypress()->active_components;
			if ( 'groups component off' === $label ) {
				unset( buddypress()->active_components['groups'] );
			}
			bb_render_digest_messages_template( $recipients, $thread_id );
			buddypress()->active_components = $active_components;
			$this->assertSame( $case[2], $this->emailed, $label );
		}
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
