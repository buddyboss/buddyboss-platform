<?php
/**
 * Background senders check member blocks against the poster or sender they are given.
 *
 * Delayed message emails, queued group message emails, queued in-app notifications and forum
 * subscription chunks run from cron (current user 0) or from whichever member's request ran
 * the queue. Each must end with the result of its immediate send, where the current user is
 * the poster or sender.
 *
 * @group moderation
 * @group moderation_recipient
 */
class BB_Tests_Moderation_Background_Senders_Actor extends BP_UnitTestCase_Emails {

	/**
	 * Blocking setting before the test.
	 *
	 * @var mixed
	 */
	protected $blocking_option;

	/**
	 * Captured sends: [ type, recipient user ID ].
	 *
	 * @var array
	 */
	protected $sent = array();

	/**
	 * Forum subscription email decisions: recipient user ID => send.
	 *
	 * @var array
	 */
	protected $forum_mail = array();

	public function set_up() {
		parent::set_up();

		if ( ! bp_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		$this->blocking_option = get_option( 'bpm_blocking_member_blocking' );
		update_option( 'bpm_blocking_member_blocking', 1 );

		$this->sent       = array();
		$this->forum_mail = array();
		add_action( 'bp_send_email', array( $this, 'capture' ), 10, 4 );
		add_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );
	}

	public function tear_down() {
		remove_action( 'bp_send_email', array( $this, 'capture' ), 10 );
		remove_filter( 'bp_disable_group_messages', '__return_true' );
		remove_filter( 'bb_delay_email_notifications_enabled', '__return_true' );
		remove_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		remove_filter( 'bb_is_email_queue', '__return_false' );
		remove_filter( 'pre_http_request', array( $this, 'short_circuit_http' ) );
		update_option( 'bpm_blocking_member_blocking', $this->blocking_option );

		parent::tear_down();
	}

	/**
	 * Record type and recipient.
	 *
	 * @param BP_Email $email      Email.
	 * @param string   $email_type Type.
	 * @param mixed    $to         Recipient.
	 * @param array    $args       Args.
	 */
	public function capture( $email, $email_type, $to, $args ) {
		$this->sent[] = array( $email_type, $to instanceof WP_User ? (int) $to->ID : (int) $to );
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
	 * Record the forum subscription email decision per recipient.
	 *
	 * @param bool  $send_mail   Send the email.
	 * @param array $filter_args Arguments.
	 *
	 * @return bool
	 */
	public function capture_forum_mail( $send_mail, $filter_args ) {
		$this->forum_mail[ (int) $filter_args['recipient_user_id'] ] = (bool) $send_mail;

		// Nothing is sent; only the decision is recorded.
		return false;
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

		// On a site each block is its own request and the email job runs in another one. Here
		// everything runs in one request, so refresh the per-request moderation caches that
		// were filled before this block existed.
		wp_cache_flush();
		BP_Moderation::$no_cache = true;
		$is_blocked              = bp_moderation_is_user_blocked( $blocked, $blocker );
		BP_Moderation::$no_cache = false;
		bb_moderation_get_blocked_by_user_ids( $blocked, true );

		$this->assertTrue( $is_blocked );
	}

	/**
	 * Install email templates from the registered schema.
	 *
	 * @param string[] $types Email types.
	 */
	protected function install_emails( $types ) {
		$schema = bp_email_get_schema();
		foreach ( $types as $type ) {
			$post_id = self::factory()->post->create(
				array(
					'post_type'    => bp_get_email_post_type(),
					'post_status'  => 'publish',
					'post_title'   => $schema[ $type ]['post_title'],
					'post_content' => $schema[ $type ]['post_content'],
					'post_excerpt' => $schema[ $type ]['post_excerpt'],
				)
			);
			wp_set_object_terms( $post_id, $type, bp_get_email_tax_type() );
		}
	}

	/**
	 * Register the group message email the way a site with group messaging does, and turn
	 * group message emails on for the members.
	 *
	 * @param int[] $user_ids Members.
	 */
	protected function enable_group_message_email( $user_ids ) {
		// The harness boots with group messaging off, so the type is registered here.
		add_filter( 'bp_disable_group_messages', '__return_true' );
		add_filter( 'bb_delay_email_notifications_enabled', '__return_true' );
		BP_Groups_Notification::instance()->register_notification_for_group_user_messages();
		$this->install_emails( array( 'group-message-email' ) );

		$type_key = bb_enabled_legacy_email_preference() ? 'notification_group_messages_new_message' : bb_get_prefences_key( 'legacy', 'notification_group_messages_new_message' );
		foreach ( $user_ids as $user_id ) {
			bp_update_user_meta( $user_id, $type_key, 'yes' );
		}
	}

	/**
	 * Recipients of the captured sends.
	 *
	 * @return int[]
	 */
	protected function sent_to() {
		return array_map( 'intval', wp_list_pluck( $this->sent, 1 ) );
	}

	/**
	 * A group with a sender, a moderator and two members, and an open group thread.
	 *
	 * The moderator and $blocker blocked the sender; the sender blocked $blocked.
	 *
	 * @return array
	 */
	protected function group_thread_fixture() {
		if ( ! bp_is_active( 'groups' ) || ! bp_is_active( 'messages' ) ) {
			$this->markTestSkipped( 'Groups and Messages components are required.' );
		}

		$organizer = self::factory()->user->create();
		$sender    = self::factory()->user->create();
		$moderator = self::factory()->user->create();
		$blocker   = self::factory()->user->create();
		$blocked   = self::factory()->user->create();
		$group_id  = self::factory()->group->create( array( 'creator_id' => $organizer ) );

		foreach ( array( $sender, $moderator, $blocker, $blocked ) as $member ) {
			groups_join_group( $group_id, $member );
		}
		$member = new BP_Groups_Member( $moderator, $group_id );
		$member->promote( 'mod' );
		$this->assertTrue( (bool) groups_is_user_mod( $moderator, $group_id ) );

		$thread_id = messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $moderator, $blocker, $blocked ),
				'subject'    => 'Group news',
				'content'    => 'Hello group',
			)
		);
		$this->assertNotEmpty( $thread_id );
		$message_id = (int) BP_Messages_Thread::get_last_message( (int) $thread_id )->id;
		bp_messages_update_meta( $message_id, 'group_id', $group_id );
		bp_messages_update_meta( $message_id, 'group_message_users', 'all' );
		bp_messages_update_meta( $message_id, 'group_message_type', 'open' );

		// Blocks come after the message: a block stops the message itself being sent.
		$this->block( $moderator, $sender );
		$this->block( $blocker, $sender );
		$this->block( $sender, $blocked );

		return compact( 'organizer', 'sender', 'moderator', 'blocker', 'blocked', 'group_id', 'thread_id', 'message_id' );
	}

	/**
	 * The 'activity' rule reads actor_id: blocks both ways, never the job runner's blocks.
	 */
	public function test_activity_rule_reads_actor_id() {
		$poster     = self::factory()->user->create();
		$blocker    = self::factory()->user->create();
		$blocked    = self::factory()->user->create();
		$unrelated  = self::factory()->user->create();
		$by_runner  = self::factory()->user->create();
		$this->block( $blocker, $poster );
		$this->block( $poster, $blocked );
		$this->block( $unrelated, $by_runner );

		$args = function ( $recipient ) use ( $poster ) {
			return array(
				'type'              => 'activity',
				'recipient_user_id' => $recipient,
				'actor_id'          => $poster,
			);
		};

		self::set_current_user( 0 );
		$this->assertTrue( bb_moderation_allowed_specific_notification( $args( $blocker ) ), 'A member who blocked the poster is notified.' );
		$this->assertTrue( bb_moderation_allowed_specific_notification( $args( $blocked ) ), 'A member the poster blocked is notified.' );

		self::set_current_user( $unrelated );
		$this->assertFalse( bb_moderation_allowed_specific_notification( $args( $by_runner ) ), 'The job runner\'s block drops a member.' );
	}

	/**
	 * The 'messages' rule reads actor_id, one-to-one and in a group.
	 */
	public function test_messages_rule_reads_actor_id() {
		$sender    = self::factory()->user->create();
		$blocker   = self::factory()->user->create();
		$blocked   = self::factory()->user->create();
		$unrelated = self::factory()->user->create();
		$by_runner = self::factory()->user->create();
		$this->block( $blocker, $sender );
		$this->block( $sender, $blocked );
		$this->block( $unrelated, $by_runner );

		$args = function ( $recipient, $group_id = 0 ) use ( $sender ) {
			return array(
				'type'              => 'messages',
				'group_id'          => $group_id,
				'recipient_user_id' => $recipient,
				'actor_id'          => $sender,
			);
		};

		self::set_current_user( 0 );
		$this->assertTrue( bb_moderation_allowed_specific_notification( $args( $blocker ) ), 'A member who blocked the sender gets the message notice.' );
		$this->assertTrue( bb_moderation_allowed_specific_notification( $args( $blocked ) ), 'A member the sender blocked gets the message notice.' );

		self::set_current_user( $unrelated );
		$this->assertFalse( bb_moderation_allowed_specific_notification( $args( $by_runner ) ), 'The job runner\'s block drops a member.' );

		if ( bp_is_active( 'groups' ) ) {
			$group_id = self::factory()->group->create( array( 'creator_id' => self::factory()->user->create() ) );
			groups_join_group( $group_id, $blocker );

			self::set_current_user( 0 );
			$this->assertTrue( bb_moderation_allowed_specific_notification( $args( $blocker, $group_id ) ), 'A group member who blocked the sender gets the group message notice.' );
			$this->assertFalse( bb_moderation_allowed_specific_notification( $args( $blocked, $group_id ) ), 'The group rule drops a member the sender blocked.' );
		}
	}

	/**
	 * Delayed group message email (cron): the group rule, so the moderator who blocked the
	 * sender and the member the sender blocked still get it; the member who blocked the sender
	 * does not.
	 */
	public function test_delayed_group_message_email_uses_group_rule() {
		$f = $this->group_thread_fixture();
		$this->enable_group_message_email( array( $f['moderator'], $f['blocker'], $f['blocked'] ) );

		$rows = array();
		foreach ( array( $f['moderator'], $f['blocker'], $f['blocked'] ) as $recipient ) {
			$rows[ $recipient ] = array(
				array(
					'message_id'    => $f['message_id'],
					'sender_id'     => $f['sender'],
					'recipients_id' => $recipient,
					'message'       => 'Hello group',
					'subject'       => 'Group news',
					'thread_id'     => (int) $f['thread_id'],
				),
			);
		}

		self::set_current_user( 0 );
		$this->sent = array();
		bb_render_digest_messages_template( $rows, (int) $f['thread_id'] );

		$to = $this->sent_to();
		$this->assertContains( $f['moderator'], $to, 'A group moderator who blocked the sender misses the delayed group message email.' );
		$this->assertContains( $f['blocked'], $to, 'A member the sender blocked misses the delayed group message email.' );
		$this->assertNotContains( $f['blocker'], $to, 'A member who blocked the sender gets the delayed group message email.' );
	}

	/**
	 * Delayed one-to-one message email (cron): a block either way stops it.
	 */
	public function test_delayed_private_message_email_keeps_block_both_ways() {
		if ( ! bp_is_active( 'messages' ) ) {
			$this->markTestSkipped( 'Messages component is required.' );
		}
		$this->install_emails( array( 'messages-unread' ) );

		$sender  = self::factory()->user->create();
		$threads = array();
		foreach ( array( 'blocker', 'blocked', 'plain' ) as $who ) {
			$recipient = self::factory()->user->create();
			$thread_id = messages_new_message(
				array(
					'sender_id'  => $sender,
					'recipients' => array( $recipient ),
					'subject'    => 'Hi',
					'content'    => 'Hi there',
				)
			);
			$this->assertNotEmpty( $thread_id );
			$threads[ $who ] = array( $recipient, (int) $thread_id, (int) BP_Messages_Thread::get_last_message( (int) $thread_id )->id );
		}
		$this->block( $threads['blocker'][0], $sender );
		$this->block( $sender, $threads['blocked'][0] );

		self::set_current_user( 0 );
		$this->sent = array();
		foreach ( $threads as $thread ) {
			list( $recipient, $thread_id, $message_id ) = $thread;
			bb_render_digest_messages_template(
				array(
					$recipient => array(
						array(
							'message_id'    => $message_id,
							'sender_id'     => $sender,
							'recipients_id' => $recipient,
							'message'       => 'Hi there',
							'subject'       => 'Hi',
							'thread_id'     => $thread_id,
						),
					),
				),
				$thread_id
			);
		}

		$this->assertSame( array( $threads['plain'][0] ), $this->sent_to() );
	}

	/**
	 * Delayed email for a reply in a one-to-one thread that an "individual members" group message
	 * started (cron): the reply carries the group_id meta but is a one-to-one message, so a block
	 * either way stops it, also for a group moderator.
	 */
	public function test_delayed_reply_in_individual_group_thread_keeps_block_both_ways() {
		if ( ! bp_is_active( 'groups' ) || ! bp_is_active( 'messages' ) ) {
			$this->markTestSkipped( 'Groups and Messages components are required.' );
		}
		$this->install_emails( array( 'messages-unread' ) );

		$organizer = self::factory()->user->create();
		$replier   = self::factory()->user->create();
		$moderator = self::factory()->user->create();
		$blocked   = self::factory()->user->create();
		$plain     = self::factory()->user->create();
		$group_id  = self::factory()->group->create( array( 'creator_id' => $organizer ) );
		foreach ( array( $replier, $moderator, $blocked, $plain ) as $member ) {
			groups_join_group( $group_id, $member );
		}
		$member = new BP_Groups_Member( $moderator, $group_id );
		$member->promote( 'mod' );
		$this->assertTrue( (bool) groups_is_user_mod( $moderator, $group_id ) );

		// Each starter sends the replier a private message from the group ("individual members"),
		// and the replier answers in that one-to-one thread.
		$threads = array();
		foreach ( array( 'moderator' => $moderator, 'blocked' => $blocked, 'plain' => $plain ) as $who => $starter ) {
			$thread_id = messages_new_message(
				array(
					'sender_id'  => $starter,
					'recipients' => array( $replier ),
					'subject'    => 'From the group',
					'content'    => 'Hello from the group',
				)
			);
			$this->assertNotEmpty( $thread_id );
			$first_id = (int) BP_Messages_Thread::get_last_message( (int) $thread_id )->id;
			bp_messages_update_meta( $first_id, 'group_id', $group_id );
			bp_messages_update_meta( $first_id, 'group_message_users', 'individual' );
			bp_messages_update_meta( $first_id, 'group_message_type', 'private' );
			bp_messages_update_meta( $first_id, 'message_from', 'group' );

			self::set_current_user( $replier );
			$reply_thread = messages_new_message(
				array(
					'sender_id' => $replier,
					'thread_id' => (int) $thread_id,
					'content'   => 'My reply',
				)
			);
			$this->assertSame( (int) $thread_id, (int) $reply_thread );
			$reply_id = (int) BP_Messages_Thread::get_last_message( (int) $thread_id )->id;
			$this->assertNotSame( $first_id, $reply_id );
			// Platform copies the thread's group onto the reply (bp_media_messages_save_group_data()).
			bp_messages_update_meta( $reply_id, 'group_id', $group_id );
			bp_messages_update_meta( $reply_id, 'message_from', 'personal' );

			$threads[ $who ] = array( $starter, (int) $thread_id, $reply_id );
		}

		// Blocks come after the reply: a block stops the reply itself being sent.
		$this->block( $moderator, $replier );
		$this->block( $replier, $blocked );

		self::set_current_user( 0 );
		$this->sent = array();
		foreach ( $threads as $thread ) {
			list( $recipient, $thread_id, $reply_id ) = $thread;
			bb_render_digest_messages_template(
				array(
					$recipient => array(
						array(
							'message_id'    => $reply_id,
							'sender_id'     => $replier,
							'recipients_id' => $recipient,
							'message'       => 'My reply',
							'subject'       => 'Re: From the group',
							'thread_id'     => $thread_id,
						),
					),
				),
				$thread_id
			);
		}

		$to = $this->sent_to();
		$this->assertNotContains( $moderator, $to, 'A group moderator who blocked the replier gets the delayed email for a one-to-one reply.' );
		$this->assertNotContains( $blocked, $to, 'A member the replier blocked gets the delayed email for a one-to-one reply.' );
		$this->assertSame( array( $plain ), $to );
	}

	/**
	 * Delayed email for a group message sent privately ("private reply" / "individual members"):
	 * the message itself is a group send, so it keeps the group rule of its immediate email. The
	 * moderator who blocked the sender and the member the sender blocked still get it; the member
	 * who blocked the sender does not. Covers a group send that starts its own thread and one
	 * that lands in an existing one-to-one thread.
	 */
	public function test_delayed_private_group_send_uses_group_rule() {
		$f = $this->group_thread_fixture();
		$this->enable_group_message_email( array( $f['moderator'], $f['blocker'], $f['blocked'] ) );
		$this->install_emails( array( 'messages-unread' ) );

		// The fixture's message becomes a private group send that started its thread.
		bp_messages_update_meta( $f['message_id'], 'group_message_users', 'individual' );
		bp_messages_update_meta( $f['message_id'], 'group_message_type', 'private' );
		bp_messages_update_meta( $f['message_id'], 'message_from', 'group' );

		$rows = array();
		foreach ( array( $f['moderator'], $f['blocker'], $f['blocked'] ) as $recipient ) {
			$rows[ $recipient ] = array(
				array(
					'message_id'    => $f['message_id'],
					'sender_id'     => $f['sender'],
					'recipients_id' => $recipient,
					'message'       => 'Hello group',
					'subject'       => 'Group news',
					'thread_id'     => (int) $f['thread_id'],
				),
			);
		}

		self::set_current_user( 0 );
		$this->sent = array();
		bb_render_digest_messages_template( $rows, (int) $f['thread_id'] );

		$to = $this->sent_to();
		$this->assertContains( $f['moderator'], $to, 'A group moderator who blocked the sender misses the delayed email for a private group send.' );
		$this->assertContains( $f['blocked'], $to, 'A member the sender blocked misses the delayed email for a private group send.' );
		$this->assertNotContains( $f['blocker'], $to, 'A member who blocked the sender gets the delayed email for a private group send.' );

		// A private group send that lands in an existing one-to-one thread: not the thread's
		// first message, marked by group_message_fresh.
		$organizer_thread = messages_new_message(
			array(
				'sender_id'  => $f['moderator'],
				'recipients' => array( $f['sender'] ),
				'subject'    => 'Hi',
				'content'    => 'A one-to-one message',
			)
		);
		$this->assertNotEmpty( $organizer_thread );
		// Saved directly: the fixture's blocks already stop messages_new_message() between them.
		$send             = new BP_Messages_Message();
		$send->thread_id  = (int) $organizer_thread;
		$send->sender_id  = $f['sender'];
		$send->subject    = 'Hi';
		$send->message    = 'Hello group';
		$send->date_sent  = bp_core_current_time();
		$send->recipients = array( (object) array( 'user_id' => $f['moderator'] ) );
		$send_id          = (int) $send->send();
		$this->assertNotEmpty( $send_id );
		$this->assertSame( $send_id, (int) BP_Messages_Thread::get_last_message( (int) $organizer_thread )->id );
		bp_messages_update_meta( $send_id, 'group_id', $f['group_id'] );
		bp_messages_update_meta( $send_id, 'group_message_users', 'individual' );
		bp_messages_update_meta( $send_id, 'group_message_type', 'private' );
		bp_messages_update_meta( $send_id, 'group_message_fresh', 'yes' );
		bp_messages_update_meta( $send_id, 'message_from', 'group' );

		self::set_current_user( 0 );
		$this->sent = array();
		bb_render_digest_messages_template(
			array(
				$f['moderator'] => array(
					array(
						'message_id'    => $send_id,
						'sender_id'     => $f['sender'],
						'recipients_id' => $f['moderator'],
						'message'       => 'Hello group',
						'subject'       => 'Hi',
						'thread_id'     => (int) $organizer_thread,
					),
				),
			),
			(int) $organizer_thread
		);
		$this->assertSame( array( $f['moderator'] ), $this->sent_to(), 'A group moderator who blocked the sender misses the delayed email for a group send in a one-to-one thread.' );
	}

	/**
	 * Delayed email for a one-to-one thread: the block rule reads each message's meta, and the
	 * cron has just cleared that cache by writing bb_sent_digest_email. The meta of every message
	 * is loaded in one query, not one per message, and the email still goes out.
	 */
	public function test_delayed_private_message_email_loads_message_meta_once() {
		if ( ! bp_is_active( 'messages' ) ) {
			$this->markTestSkipped( 'Messages component is required.' );
		}
		$this->install_emails( array( 'messages-unread' ) );

		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$thread_id = (int) messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'Hi',
				'content'    => 'First',
			)
		);
		$this->assertNotEmpty( $thread_id );

		self::set_current_user( $sender );
		$rows = array();
		for ( $i = 1; $i <= 5; $i++ ) {
			messages_new_message(
				array(
					'sender_id' => $sender,
					'thread_id' => $thread_id,
					'content'   => 'Reply ' . $i,
				)
			);
			$message_id = (int) BP_Messages_Thread::get_last_message( $thread_id )->id;

			$rows[] = array(
				'message_id'    => $message_id,
				'sender_id'     => $sender,
				'recipients_id' => $recipient,
				'message'       => 'Reply ' . $i,
				'subject'       => 'Hi',
				'thread_id'     => $thread_id,
			);
		}
		$this->assertCount( 5, array_unique( wp_list_pluck( $rows, 'message_id' ) ) );

		// What the cron does to each unread message just before this runs. Done once every
		// reply exists: loading the thread for a new reply fills the meta cache of the earlier ones.
		foreach ( $rows as $row ) {
			bp_messages_update_meta( $row['message_id'], 'bb_sent_digest_email', 'yes' );
		}

		$meta_table = buddypress()->messages->table_name_meta;
		$meta_reads = 0;
		$count      = function ( $query ) use ( $meta_table, &$meta_reads ) {
			if ( 0 === stripos( ltrim( $query ), 'SELECT' ) && false !== strpos( $query, $meta_table ) ) {
				++$meta_reads;
			}
			return $query;
		};

		self::set_current_user( 0 );
		$this->sent = array();
		add_filter( 'query', $count );
		bb_render_digest_messages_template( array( $recipient => $rows ), $thread_id );
		remove_filter( 'query', $count );

		// One read for the thread's first message, one for the five unread messages.
		$this->assertLessThanOrEqual( 2, $meta_reads, 'The delayed email reads message meta once per unread message.' );
		$this->assertSame( array( $recipient ), array_values( array_unique( $this->sent_to() ) ) );
	}

	/**
	 * Queued group message email (email queue): checked against the sender, not user 0.
	 */
	public function test_queued_group_message_email_checks_sender() {
		$f = $this->group_thread_fixture();
		$this->enable_group_message_email( array( $f['moderator'], $f['blocker'], $f['blocked'] ) );

		$recipients = array();
		foreach ( array( $f['moderator'], $f['blocker'], $f['blocked'] ) as $recipient ) {
			$recipients[] = (object) array( 'user_id' => $recipient );
		}

		self::set_current_user( 0 );
		$this->sent = array();
		bb_render_messages_recipients(
			$recipients,
			'group-message-email',
			bp_get_messages_slug(),
			(int) $f['thread_id'],
			$f['sender'],
			array(
				'message_id'  => $f['message_id'],
				'usermessage' => 'Hello group',
				'message'     => 'Hello group',
				'sender.id'   => $f['sender'],
				'usersubject' => 'Group news',
				'group.name'  => 'Group',
			)
		);

		$to = $this->sent_to();
		$this->assertNotContains( $f['blocker'], $to, 'A member who blocked the sender gets the queued group message email.' );
		$this->assertContains( $f['moderator'], $to, 'A group moderator who blocked the sender misses the queued group message email.' );
		$this->assertContains( $f['blocked'], $to, 'A member the sender blocked misses the queued group message email.' );
	}

	/**
	 * Group message email sent one by one ( group_messages_notification_new_message(), also run
	 * by bb_send_group_message_background() ): checked against the sender, so the job's current
	 * user does not decide who gets it.
	 */
	public function test_group_message_email_direct_send_checks_sender() {
		$f = $this->group_thread_fixture();
		$this->enable_group_message_email( array( $f['moderator'], $f['blocker'], $f['blocked'] ) );
		// The immediate email: with Delay Email Notifications on, this function sends nothing.
		remove_filter( 'bb_delay_email_notifications_enabled', '__return_true' );
		add_filter( 'bb_delay_email_notifications_enabled', '__return_false' );
		// Send each email here rather than through the email queue.
		add_filter( 'bb_is_email_queue', '__return_false' );

		$recipients = array();
		foreach ( array( $f['moderator'], $f['blocker'], $f['blocked'] ) as $recipient ) {
			$recipients[] = (object) array( 'user_id' => $recipient );
		}

		$runner = self::factory()->user->create();
		foreach ( array( 0, $runner ) as $current ) {
			self::set_current_user( $current );
			$this->sent = array();
			group_messages_notification_new_message(
				array(
					'recipients' => $recipients,
					'sender_id'  => $f['sender'],
					'id'         => $f['message_id'],
					'thread_id'  => (int) $f['thread_id'],
					'subject'    => 'Group news',
					'message'    => 'Hello group',
				)
			);

			$to = $this->sent_to();
			$this->assertNotContains( $f['blocker'], $to, "A member who blocked the sender gets the group message email (current user {$current})." );
			$this->assertContains( $f['moderator'], $to, "A group moderator who blocked the sender misses the group message email (current user {$current})." );
			$this->assertContains( $f['blocked'], $to, "A member the sender blocked misses the group message email (current user {$current})." );
		}
	}

	/**
	 * In-app notifications for a group message with few recipients, added one by one by
	 * bp_messages_message_sent_add_notification(): checked against the sender, not the current user.
	 */
	public function test_message_notifications_direct_add_checks_sender() {
		if ( ! bp_is_active( 'notifications' ) ) {
			$this->markTestSkipped( 'Notifications component is required.' );
		}
		$f = $this->group_thread_fixture();

		$message             = new BP_Messages_Message( $f['message_id'] );
		$message->recipients = array();
		foreach ( array( $f['moderator'], $f['blocker'], $f['blocked'] ) as $recipient ) {
			$message->recipients[] = (object) array( 'user_id' => $recipient );
		}
		$this->assertSame( (int) $f['sender'], (int) $message->sender_id );

		$runner = self::factory()->user->create();
		foreach ( array( 0, $runner ) as $current ) {
			BP_Notifications_Notification::delete( array( 'item_id' => $f['message_id'] ) );
			self::set_current_user( $current );

			bp_messages_message_sent_add_notification( $message );

			$notified = array_map(
				'intval',
				wp_list_pluck(
					BP_Notifications_Notification::get(
						array(
							'item_id'        => $f['message_id'],
							'component_name' => buddypress()->messages->id,
						)
					),
					'user_id'
				)
			);

			$this->assertNotContains( $f['blocker'], $notified, "A member who blocked the sender is notified (current user {$current})." );
			$this->assertContains( $f['moderator'], $notified, "A group moderator who blocked the sender is not notified (current user {$current})." );
			$this->assertContains( $f['blocked'], $notified, "A member the sender blocked is not notified (current user {$current})." );
		}
	}

	/**
	 * Queued in-app notifications: checked against the sender, not the member running the queue.
	 */
	public function test_background_notifications_check_sender() {
		if ( ! bp_is_active( 'notifications' ) ) {
			$this->markTestSkipped( 'Notifications component is required.' );
		}
		$f = $this->group_thread_fixture();

		$runner = self::factory()->user->create();
		foreach ( array( 0, $runner ) as $current ) {
			BP_Notifications_Notification::delete( array( 'item_id' => $f['message_id'] ) );
			self::set_current_user( $current );

			bb_add_background_notifications(
				array( $f['moderator'], $f['blocker'], $f['blocked'] ),
				$f['message_id'],
				$f['sender'],
				buddypress()->messages->id,
				'bp_messages_new_message',
				'',
				true,
				$f['sender'],
				$f['group_id']
			);

			$notified = array_map(
				'intval',
				wp_list_pluck(
					BP_Notifications_Notification::get(
						array(
							'item_id'          => $f['message_id'],
							'component_name'   => buddypress()->messages->id,
							'component_action' => 'bp_messages_new_message',
						)
					),
					'user_id'
				)
			);

			$this->assertNotContains( $f['blocker'], $notified, "A member who blocked the sender is notified (current user {$current})." );
			$this->assertContains( $f['moderator'], $notified, "A group moderator who blocked the sender is not notified (current user {$current})." );
			$this->assertContains( $f['blocked'], $notified, "A member the sender blocked is not notified (current user {$current})." );
		}
	}

	/**
	 * Forum subscription chunks: a subscriber who blocked the author gets nothing on cron.
	 */
	public function test_forum_subscription_chunks_check_author() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component is required.' );
		}

		add_filter( 'bbp_is_subscriptions_active', '__return_true' );
		add_filter( 'bb_send_forums_subscribed_discussion_email_notifications', array( $this, 'capture_forum_mail' ), 10, 2 );
		add_filter( 'bb_send_forums_subscribed_reply_email_notifications', array( $this, 'capture_forum_mail' ), 10, 2 );

		$author    = self::factory()->user->create();
		$blocker   = self::factory()->user->create();
		$plain     = self::factory()->user->create();
		$by_runner = self::factory()->user->create();
		$runner    = self::factory()->user->create();
		$forum_id  = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id  = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_parent' => $forum_id,
				'post_author' => $author,
			)
		);
		$reply_id  = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_reply_post_type(),
				'post_parent' => $topic_id,
				'post_author' => $author,
			)
		);
		$this->block( $blocker, $author );
		$this->block( $runner, $by_runner );

		$notifier = BP_Forums_Notification::instance();
		$sends    = array(
			'bb_send_forums_subscribed_discussion' => array(
				'type'    => 'forum',
				'item_id' => $forum_id,
				'data'    => array(
					'topic_id'  => $topic_id,
					'author_id' => $author,
				),
			),
			'bb_send_forums_subscribed_reply'      => array(
				'type'    => 'topic',
				'item_id' => $topic_id,
				'data'    => array(
					'reply_id'  => $reply_id,
					'author_id' => $author,
				),
			),
		);

		foreach ( $sends as $method => $args ) {
			foreach ( array( 0, $runner ) as $current ) {
				self::set_current_user( $current );
				$this->forum_mail = array();
				$args['user_ids'] = array( $blocker, $plain, $by_runner );
				// A distinct payload per run, so the chunk claim of the previous run does not refuse it.
				$args['data']['run'] = $current;

				$notifier->{$method}( $args );

				$this->assertSame(
					array(
						$blocker   => false,
						$plain     => true,
						$by_runner => true,
					),
					$this->forum_mail,
					"{$method} as current user {$current}"
				);
			}
		}

		remove_filter( 'bbp_is_subscriptions_active', '__return_true' );
		remove_filter( 'bb_send_forums_subscribed_discussion_email_notifications', array( $this, 'capture_forum_mail' ), 10 );
		remove_filter( 'bb_send_forums_subscribed_reply_email_notifications', array( $this, 'capture_forum_mail' ), 10 );
	}
}
