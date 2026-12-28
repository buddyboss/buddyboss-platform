<?php
/**
 * PROD-11092: a member who leaves a group right after another member's leave notice must still
 * be removed as a group thread recipient, even though the notices are merged into one message.
 *
 * @package BuddyBoss\Tests
 */

/**
 * @group messages
 * @group groups
 * @group prod-11092
 */
class BP_Tests_Messages_Group_Left_Notice_Merge_Recipient extends BP_UnitTestCase {

	/**
	 * Group thread from $sender to $members, with the group's "group_message_thread" meta pointed at it.
	 *
	 * @param int   $sender   Sender user ID.
	 * @param int[] $members  Member user IDs (not including $sender).
	 * @param int   $group_id Group ID.
	 *
	 * @return int Thread ID.
	 */
	protected function create_group_thread( $sender, $members, $group_id ) {
		$message = self::factory()->message->create_and_get(
			array(
				'sender_id'  => $sender,
				'recipients' => $members,
				'subject'    => 'Group broadcast',
			)
		);
		$thread_id = (int) $message->thread_id;

		bp_messages_update_meta( $message->id, 'group_id', $group_id );
		bp_messages_update_meta( $message->id, 'message_users_ids', implode( ',', array_merge( array( $sender ), $members ) ) );
		bp_messages_update_meta( $message->id, 'message_from', 'group' );

		groups_update_groupmeta( $group_id, 'group_message_thread', $thread_id );

		return $thread_id;
	}

	/**
	 * Two members leave the group back to back, with no message sent in between: the second
	 * leave's notice is merged into the first (bb_is_last_message_group_left_message()), but
	 * both members must still be gone from the thread's recipients.
	 */
	public function test_both_members_removed_when_second_leave_merges_into_first_notice() {
		$u1       = self::factory()->user->create();
		$u2       = self::factory()->user->create();
		$u3       = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $u1 ) );
		groups_join_group( $group_id, $u2 );
		groups_join_group( $group_id, $u3 );

		$group_thread = $this->create_group_thread( $u1, array( $u2, $u3 ), $group_id );

		$this->assertTrue( BP_Messages_Thread::is_thread_recipient( $group_thread, $u2 ), 'Sanity: u2 starts as a recipient.' );
		$this->assertTrue( BP_Messages_Thread::is_thread_recipient( $group_thread, $u3 ), 'Sanity: u3 starts as a recipient.' );

		// u2 leaves: no left notice yet, so the main branch runs and creates one.
		groups_leave_group( $group_id, $u2 );
		$this->assertFalse( BP_Messages_Thread::is_thread_recipient( $group_thread, $u2 ), 'u2 is removed on its own leave.' );
		$this->assertTrue( bb_is_last_message_group_left_message( $group_thread, $u2 ), 'Sanity: the last message is now a left notice.' );

		// u3 leaves right after, no message sent in between: the notice merges into u2's, taking
		// the early-return branch. u3 must still lose its recipient row there.
		groups_leave_group( $group_id, $u3 );

		$this->assertFalse( BP_Messages_Thread::is_thread_recipient( $group_thread, $u3 ), 'u3 is removed even though its leave merged into the existing notice.' );
		$this->assertFalse( BP_Messages_Thread::is_thread_recipient( $group_thread, $u2 ), 'u2 stays removed.' );
	}
}
