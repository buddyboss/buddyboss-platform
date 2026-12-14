<?php

/**
 * Existing-thread lookup and group-thread listing for very large conversations (PROD-9747).
 *
 * @group messages
 * @group BBoss_Messages_Thread
 */
class BP_Tests_Messages_Existing_Threads extends BP_UnitTestCase {

	/**
	 * Original value of the "Group Messages" setting.
	 *
	 * @var mixed
	 */
	protected $group_messages_option;

	public function set_up() {
		parent::set_up();
		$this->group_messages_option = bboss_get_option( 'bp-disable-group-messages' );
	}

	public function tear_down() {
		bboss_update_option( 'bp-disable-group-messages', $this->group_messages_option );
		parent::tear_down();
	}

	/**
	 * Create a thread from $sender to $recipients and return its ID.
	 *
	 * @param int   $sender     Sender ID.
	 * @param array $recipients Recipient IDs.
	 *
	 * @return int
	 */
	protected function create_thread( $sender, $recipients ) {
		$message = self::factory()->message->create_and_get(
			array(
				'sender_id'  => $sender,
				'recipients' => $recipients,
				'subject'    => 'PROD-9747',
			)
		);

		return (int) $message->thread_id;
	}

	/**
	 * Flag a message as an open group message sent to all group members.
	 *
	 * @param int $message_id Message ID.
	 * @param int $thread_id  Thread ID.
	 * @param int $group_id   Group ID.
	 */
	protected function flag_group_message( $message_id, $thread_id, $group_id ) {
		bboss_messages_update_meta( $message_id, 'group_id', $group_id );
		bboss_messages_update_meta( $message_id, 'group_message_thread_id', $thread_id );
		bboss_messages_update_meta( $message_id, 'group_message_users', 'all' );
		bboss_messages_update_meta( $message_id, 'group_message_type', 'open' );
		bboss_messages_update_meta( $message_id, 'group_message_thread_type', 'new' );
		bboss_messages_update_meta( $message_id, 'message_from', 'group' );
	}

	/**
	 * Create a group thread with a member's reply and return its ID.
	 *
	 * @param int       $sender   Sender ID.
	 * @param int|array $members  Member ID(s); the first one replies.
	 * @param int       $group_id Group ID.
	 *
	 * @return int
	 */
	protected function create_group_thread_with_reply( $sender, $members, $group_id ) {
		$members       = (array) $members;
		$group_message = self::factory()->message->create_and_get(
			array(
				'sender_id'  => $sender,
				'recipients' => $members,
				'subject'    => 'Group broadcast',
			)
		);
		$group_thread  = (int) $group_message->thread_id;
		$this->flag_group_message( $group_message->id, $group_thread, $group_id );

		// A member's reply carries no group meta of its own.
		self::factory()->message->create(
			array(
				'sender_id'  => $members[0],
				'thread_id'  => $group_thread,
				'recipients' => array_merge( array( $sender ), array_slice( $members, 1 ) ),
				'content'    => 'Reply',
			)
		);

		return $group_thread;
	}

	public function test_existing_thread_matches_exact_recipients() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();

		$thread_id = $this->create_thread( $u1, array( $u2 ) );

		$this->assertSame( $thread_id, (int) BBoss_Messages_Message::get_existing_thread( array( $u2 ), $u1 ) );

		$threads = BBoss_Messages_Message::get_existing_threads( array( $u2 ), $u1, true );
		$this->assertSame( array( $thread_id ), array_map( 'intval', wp_list_pluck( $threads, 'thread_id' ) ) );
	}

	public function test_existing_thread_ignores_threads_with_extra_or_missing_recipients() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$u3 = self::factory()->user->create();

		$this->create_thread( $u1, array( $u2, $u3 ) );

		// Subset of the group thread's recipients.
		$this->assertNull( BBoss_Messages_Message::get_existing_thread( array( $u2 ), $u1 ) );
		$this->assertNull( BBoss_Messages_Message::get_existing_threads( array( $u2 ), $u1, true ) );

		// Superset of the group thread's recipients.
		$u4 = self::factory()->user->create();
		$this->assertNull( BBoss_Messages_Message::get_existing_thread( array( $u2, $u3, $u4 ), $u1 ) );
	}

	public function test_existing_thread_matches_multi_recipient_thread() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$u3 = self::factory()->user->create();

		$thread_id = $this->create_thread( $u1, array( $u2, $u3 ) );

		// Order of the requested recipients must not matter.
		$this->assertSame( $thread_id, (int) BBoss_Messages_Message::get_existing_thread( array( $u3, $u2 ), $u1 ) );
	}

	/**
	 * The lookup result for two users is their one-to-one thread even when a larger thread holds both.
	 *
	 * This proves the result only: the final `HAVING recipient_list` already drops the large thread, so
	 * the assertion holds on the release query too. The query shape (the large thread never reaching
	 * GROUP_CONCAT) is covered by test_existing_thread_lookup_does_not_group_large_threads().
	 */
	public function test_existing_thread_skips_large_thread_the_sender_belongs_to() {
		$sender  = self::factory()->user->create();
		$partner = self::factory()->user->create();
		$others  = self::factory()->user->create_many( 25 );

		// A large thread containing both users, then their one-to-one thread.
		$this->create_thread( $sender, array_merge( array( $partner ), $others ) );
		$one_to_one = $this->create_thread( $sender, array( $partner ) );

		$this->assertSame( $one_to_one, (int) BBoss_Messages_Message::get_existing_thread( array( $partner ), $sender ) );

		$threads = BBoss_Messages_Message::get_existing_threads( array( $partner ), $sender, true );
		$this->assertSame( array( $one_to_one ), array_map( 'intval', wp_list_pluck( $threads, 'thread_id' ) ) );
	}

	/**
	 * Captured FROM / WHERE of the lookup query, filled by the capture filters below.
	 *
	 * @var array
	 */
	protected $captured_lookup_sql = array();

	/**
	 * Capture the WHERE clause of the exact-recipient lookup (only when having_sql is set).
	 *
	 * @param string $where_sql WHERE clause.
	 * @param array  $r         Query arguments.
	 *
	 * @return string
	 */
	public function capture_lookup_where( $where_sql, $r ) {
		if ( ! empty( $r['having_sql'] ) ) {
			$this->captured_lookup_sql['where'] = $where_sql;
		}

		return $where_sql;
	}

	/**
	 * Capture the FROM / JOIN clause of the exact-recipient lookup (only when having_sql is set).
	 *
	 * @param string $from_sql FROM clause.
	 * @param array  $r        Query arguments.
	 *
	 * @return string
	 */
	public function capture_lookup_from( $from_sql, $r ) {
		if ( ! empty( $r['having_sql'] ) ) {
			$this->captured_lookup_sql['from'] = $from_sql;
		}

		return $from_sql;
	}

	/**
	 * A large thread the sender belongs to must never reach the GROUP_CONCAT / HAVING step.
	 *
	 * The release prefilter kept every thread that held any of the users, so a 23,467-recipient thread
	 * was joined to its messages before HAVING dropped it (36-145 s on the customer data, PROD-9747).
	 * The fix narrows the prefilter to threads whose recipient set is exactly the requested one. This
	 * test fails when the prefilter is reverted to the release shape.
	 */
	public function test_existing_thread_lookup_does_not_group_large_threads() {
		global $wpdb;

		$sender  = self::factory()->user->create();
		$partner = self::factory()->user->create();
		$others  = self::factory()->user->create_many( 25 );

		$large      = $this->create_thread( $sender, array_merge( array( $partner ), $others ) );
		$one_to_one = $this->create_thread( $sender, array( $partner ) );

		$this->captured_lookup_sql = array();
		add_filter( 'bp_messages_recipient_get_where_conditions', array( $this, 'capture_lookup_where' ), 999, 2 );
		add_filter( 'bp_messages_recipient_get_join_sql', array( $this, 'capture_lookup_from' ), 999, 2 );

		$threads = BBoss_Messages_Message::get_existing_threads( array( $partner ), $sender, true );

		remove_filter( 'bp_messages_recipient_get_where_conditions', array( $this, 'capture_lookup_where' ), 999 );
		remove_filter( 'bp_messages_recipient_get_join_sql', array( $this, 'capture_lookup_from' ), 999 );

		// The result is unchanged.
		$this->assertSame( array( $one_to_one ), array_map( 'intval', wp_list_pluck( $threads, 'thread_id' ) ) );

		$this->assertArrayHasKey( 'from', $this->captured_lookup_sql, 'The lookup query was not captured.' );
		$this->assertArrayHasKey( 'where', $this->captured_lookup_sql, 'The lookup query was not captured.' );

		// The threads that reach GROUP_CONCAT / HAVING are those left by the prefilter.
		$grouped = array_map(
			'intval',
			$wpdb->get_col( "SELECT DISTINCT m.thread_id {$this->captured_lookup_sql['from']} {$this->captured_lookup_sql['where']}" ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$this->assertContains( $one_to_one, $grouped );
		$this->assertNotContains( $large, $grouped, 'The large thread must not reach GROUP_CONCAT / HAVING.' );
	}

	/**
	 * @group moderation
	 */
	public function test_existing_thread_counts_suspended_recipient() {
		if ( ! bboss_is_active( 'moderation' ) ) {
			$this->markTestSkipped( 'Moderation component is not active.' );
		}

		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$u3 = self::factory()->user->create();

		$thread_id = $this->create_thread( $u1, array( $u2, $u3 ) );

		BBoss_Suspend_Member::suspend_user( $u3 );

		// A suspended member is still a recipient: only the full set matches.
		$this->assertNull( BBoss_Messages_Message::get_existing_thread( array( $u2 ), $u1 ) );
		$this->assertSame( $thread_id, (int) BBoss_Messages_Message::get_existing_thread( array( $u2, $u3 ), $u1 ) );

		BBoss_Suspend_Member::unsuspend_user( $u3 );
	}

	/**
	 * @group groups
	 */
	public function test_group_thread_with_replies_stays_listed_when_group_messages_disabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		// Three members, so the private message below cannot land in the group thread.
		$group_thread = $this->create_group_thread_with_reply( $u1, array( $u2, $u3 ), $group_id );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$private_thread = $this->create_thread( $u1, array( $u2 ) );

		$this->set_current_user( $u2 );
		wp_cache_flush();

		$threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array(
				'user_id' => $u2,
				'fields'  => 'ids',
			)
		);
		$listed  = array_map( 'intval', (array) $threads['threads'] );

		// As in release: only the group message itself is left out, so the replied thread stays listed; the web open gate blocks it.
		$this->assertContains( $group_thread, $listed, 'Group thread with replies stays listed, as in release.' );
		$this->assertContains( $private_thread, $listed, 'Other threads stay listed.' );
		$this->assertSame( 0, bboss_messages_validate_groups_thread( $group_thread ), 'Opening the group thread on the web is blocked.' );
	}

	/**
	 * @group groups
	 */
	public function test_group_thread_is_listed_for_member_when_group_messages_enabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );
		bboss_groups_join_group( $group_id, $u2 );

		$group_message = self::factory()->message->create_and_get(
			array(
				'sender_id'  => $u1,
				'recipients' => array( $u2 ),
				'subject'    => 'Group broadcast',
			)
		);
		$group_thread  = (int) $group_message->thread_id;
		$this->flag_group_message( $group_message->id, $group_thread, $group_id );

		bboss_update_option( 'bp-disable-group-messages', 1 );
		$this->set_current_user( $u2 );
		wp_cache_flush();

		$threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array(
				'user_id' => $u2,
				'fields'  => 'ids',
			)
		);

		$this->assertContains( $group_thread, array_map( 'intval', (array) $threads['threads'] ) );
	}

	/**
	 * @group groups
	 */
	public function test_group_thread_with_replies_is_listed_when_groups_component_inactive() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		$group_thread = $this->create_group_thread_with_reply( $u1, $u2, $group_id );

		bboss_update_option( 'bp-disable-group-messages', 1 );
		$this->set_current_user( $u2 );
		wp_cache_flush();

		$active_components = bboss()->active_components;
		unset( bboss()->active_components['groups'] );

		$threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array(
				'user_id' => $u2,
				'fields'  => 'ids',
			)
		);

		bboss()->active_components = $active_components;

		// As in release: only the group message itself is left out, the replied thread stays listed and opens (TC-18).
		$this->assertContains( $group_thread, array_map( 'intval', (array) $threads['threads'] ) );
		$this->assertSame( $group_thread, bboss_messages_validate_groups_thread( $group_thread ) );
	}

	/**
	 * @group groups
	 */
	public function test_deleted_user_group_thread_is_deleted_when_group_messages_disabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		$group_message = self::factory()->message->create_and_get(
			array(
				'sender_id'  => $u1,
				'recipients' => array( $u2, $u3 ),
				'subject'    => 'Group broadcast',
			)
		);
		$group_thread  = (int) $group_message->thread_id;
		$this->flag_group_message( $group_message->id, $group_thread, $group_id );

		// Another member's reply keeps the thread listed for $u2 once $u2's own messages are deleted.
		self::factory()->message->create(
			array(
				'sender_id'  => $u3,
				'thread_id'  => $group_thread,
				'recipients' => array( $u1, $u2 ),
				'content'    => 'Reply',
			)
		);

		bboss_update_option( 'bp-disable-group-messages', 0 );
		wp_cache_flush();

		$deleted  = array();
		$callback = function ( $thread_id, $user_id ) use ( &$deleted ) {
			$deleted[ (int) $thread_id ] = (int) $user_id;
		};
		add_action( 'bp_messages_thread_before_mark_delete', $callback, 10, 2 );

		BBoss_Messages_Message::delete_user_message( $u2 );

		remove_action( 'bp_messages_thread_before_mark_delete', $callback, 10 );

		$this->assertArrayHasKey( $group_thread, $deleted, 'The group thread must be deleted for the deleted user.' );
		$this->assertSame( $u2, $deleted[ $group_thread ] );
	}

	/**
	 * Header preview: the paged recipients are the first rows of the full list (TC-03, TC-09).
	 */
	public function test_thread_recipients_are_first_page_of_full_list() {
		$sender = self::factory()->user->create();
		$others = self::factory()->user->create_many( 25 );

		$thread_id = $this->create_thread( $sender, $others );
		$this->set_current_user( $sender );
		wp_cache_flush();

		$thread   = new BBoss_Messages_Thread( $thread_id );
		$per_page = bboss_messages_recipients_per_page();
		$full     = array_keys( $thread->get_recipients() );

		$this->assertCount( $per_page, $thread->recipients );
		$this->assertSame( array_slice( $full, 0, $per_page ), array_keys( $thread->recipients ) );
	}

	/**
	 * Compose and send twice to the same member: one new thread, then the same thread (TC-11, TC-12).
	 */
	public function test_second_message_to_same_recipient_reuses_thread() {
		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$others    = self::factory()->user->create_many( 25 );

		// The sender is also in a large thread with the recipient.
		$this->create_thread( $sender, array_merge( array( $recipient ), $others ) );
		$this->set_current_user( $sender );

		$first = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'PROD-9747 test',
				'content'    => 'First message',
			)
		);
		$second = bboss_messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( $recipient ),
				'subject'    => 'PROD-9747 test',
				'content'    => 'Second message',
			)
		);

		$this->assertIsInt( $first );
		$this->assertSame( $first, $second );
		$this->assertSame( 2, (int) BBoss_Messages_Thread::get_messages_count( $first ) );
	}

	/**
	 * The recipient sees the new thread as unread (TC-13).
	 */
	public function test_new_thread_is_listed_unread_for_recipient() {
		$sender    = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		$thread_id = $this->create_thread( $sender, array( $recipient ) );
		$this->set_current_user( $recipient );
		wp_cache_flush();

		$threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array(
				'user_id' => $recipient,
				'fields'  => 'ids',
			)
		);

		$this->assertContains( $thread_id, array_map( 'intval', (array) $threads['threads'] ) );
		$this->assertSame( 1, (int) bboss_messages_get_unread_count( $recipient ) );
	}

	/**
	 * The unread count leaves out group threads while group messages are disabled (TC-14).
	 *
	 * @group groups
	 */
	public function test_unread_count_ignores_group_thread_when_group_messages_disabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->create_group_thread_with_reply( $u1, array( $u2, self::factory()->user->create() ), $group_id );
		$this->create_thread( $u1, array( $u2 ) );
		wp_cache_flush();

		$this->assertSame( 1, (int) bboss_messages_get_unread_count( $u2 ), 'Only the private thread counts as unread.' );

		// Changing the setting in tear_down() unsets the unread-count group straight from the object cache.
		wp_cache_flush();
	}

	/**
	 * The group thread stays listed whatever the Group Messages setting; only opening it follows the setting (TC-15).
	 *
	 * @group groups
	 */
	public function test_group_thread_follows_group_messages_setting() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );
		bboss_groups_join_group( $group_id, $u2 );

		$group_thread = $this->create_group_thread_with_reply( $u1, $u2, $group_id );
		$this->set_current_user( $u2 );

		$listed = function () use ( $u2 ) {
			$threads = BBoss_Messages_Thread::get_current_threads_for_user(
				array(
					'user_id' => $u2,
					'fields'  => 'ids',
				)
			);

			return empty( $threads['threads'] ) ? array() : array_map( 'intval', $threads['threads'] );
		};

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->assertContains( $group_thread, $listed() );
		$this->assertSame( 0, bboss_messages_validate_groups_thread( $group_thread ) );

		bboss_update_option( 'bp-disable-group-messages', 1 );
		$this->assertContains( $group_thread, $listed() );
		$this->assertSame( $group_thread, bboss_messages_validate_groups_thread( $group_thread ) );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->assertContains( $group_thread, $listed() );
		$this->assertSame( 0, bboss_messages_validate_groups_thread( $group_thread ) );
	}

	/**
	 * List thread IDs for a user with the given extra arguments.
	 *
	 * @param int   $user_id User ID.
	 * @param array $args    Extra arguments.
	 *
	 * @return array
	 */
	protected function list_thread_ids( $user_id, $args = array() ) {
		$threads = BBoss_Messages_Thread::get_current_threads_for_user(
			array_merge(
				array(
					'user_id' => $user_id,
					'fields'  => 'ids',
				),
				$args
			)
		);

		return empty( $threads['threads'] ) ? array() : array_map( 'intval', $threads['threads'] );
	}

	/**
	 * Lists that opt in hide the whole group thread while Group Messages is disabled (PROD-3077).
	 *
	 * @group groups
	 */
	public function test_lists_exclude_group_thread_when_group_messages_disabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		$group_thread = $this->create_group_thread_with_reply( $u1, array( $u2, $u3 ), $group_id );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$private_thread = $this->create_thread( $u1, array( $u2 ) );
		$this->set_current_user( $u2 );

		$listed = $this->list_thread_ids( $u2, array( 'exclude_disabled_group_threads' => true ) );
		$this->assertNotContains( $group_thread, $listed, 'Group thread is hidden from the list.' );
		$this->assertContains( $private_thread, $listed, 'Other threads stay listed.' );

		$this->assertContains( $group_thread, $this->list_thread_ids( $u2 ), 'Callers that do not opt in keep the group thread (release).' );

		$this->assertTrue( bboss_messages_is_disabled_group_thread( $group_thread ) );
		$this->assertFalse( bboss_messages_is_disabled_group_thread( $private_thread ) );
	}

	/**
	 * The list follows the setting, including the cached group thread IDs.
	 *
	 * @group groups
	 */
	public function test_list_exclusion_follows_group_messages_setting() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		$group_thread = $this->create_group_thread_with_reply( $u1, array( $u2, $u3 ), $group_id );
		$this->set_current_user( $u2 );
		$args = array( 'exclude_disabled_group_threads' => true );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->assertNotContains( $group_thread, $this->list_thread_ids( $u2, $args ) );

		bboss_update_option( 'bp-disable-group-messages', 1 );
		$this->assertContains( $group_thread, $this->list_thread_ids( $u2, $args ), 'Group Messages enabled: listed as before.' );
		$this->assertFalse( bboss_messages_is_disabled_group_thread( $group_thread ) );
		$this->assertSame( array(), bboss_messages_get_disabled_group_thread_ids() );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->assertNotContains( $group_thread, $this->list_thread_ids( $u2, $args ) );
	}

	/**
	 * The header and sidebar lists opt in through the 'messages' query string, only while Group Messages is disabled.
	 *
	 * @group groups
	 */
	public function test_messages_querystring_opts_in_only_when_group_messages_disabled() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		$group_thread = $this->create_group_thread_with_reply( $u1, array( $u2, $u3 ), $group_id );
		$this->set_current_user( $u2 );

		bboss_update_option( 'bp-disable-group-messages', 1 );
		$this->assertStringNotContainsString( 'exclude_disabled_group_threads', (string) bboss_ajax_querystring( 'messages' ) );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$this->assertStringContainsString( 'exclude_disabled_group_threads=1', (string) bboss_ajax_querystring( 'messages' ) );
		$this->assertStringNotContainsString( 'exclude_disabled_group_threads', (string) bboss_ajax_querystring( 'members' ) );

		global $bboss_messages_template;
		bboss_has_message_threads( bboss_ajax_querystring( 'messages' ) . '&user_id=' . $u2 );
		$this->assertNotContains( $group_thread, array_map( 'intval', wp_list_pluck( (array) $bboss_messages_template->threads, 'thread_id' ) ) );

		// Attachment access checks and other array callers keep release behaviour.
		bboss_has_message_threads( array( 'user_id' => $u2 ) );
		$this->assertContains( $group_thread, array_map( 'intval', wp_list_pluck( (array) $bboss_messages_template->threads, 'thread_id' ) ) );

		// The loop cached an unread count; release's setting-change hook cannot unset it from the test cache (tear_down).
		wp_cache_flush();
	}

	/**
	 * A member who is not in the thread has no access to it (TC-16).
	 */
	public function test_non_recipient_has_no_access_to_thread() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();
		$u3 = self::factory()->user->create();

		$thread_id = $this->create_thread( $u1, array( $u2 ) );

		$this->assertNotEmpty( bboss_messages_check_thread_access( $thread_id, $u2 ) );
		$this->assertEmpty( bboss_messages_check_thread_access( $thread_id, $u3 ) );
	}

	/**
	 * As in release: a private message to the only other member of a group thread
	 * goes into that group thread, also while Group Messages is disabled.
	 *
	 * @group groups
	 */
	public function test_private_message_to_two_member_group_thread_uses_group_thread() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );

		bboss_update_option( 'bp-disable-group-messages', 0 );
		$group_thread = $this->create_group_thread_with_reply( $u1, $u2, $group_id );

		// The lookup used by the compose redirect finds the group thread, as in release.
		$this->assertSame( $group_thread, (int) BBoss_Messages_Message::get_existing_thread( array( $u2 ), $u1 ) );

		// Sending skips an open group thread (group_message_thread_type = new) and starts a private thread.
		$this->assertNotSame( $group_thread, $this->create_thread( $u1, array( $u2 ) ) );
	}
}
