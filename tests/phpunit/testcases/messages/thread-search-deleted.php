<?php
/**
 * Thread search tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Thread search for deleted groups and deleted users (PROD-9838).
 *
 * The search adds threads of deleted groups and deleted users when the term is one of the
 * trigger words. These tests pin which threads count as deleted-group threads (the group ID
 * of the thread's first message, as get_first_message() picks it) and the whole-word rule.
 *
 * @group messages
 * @group BP_Messages_Thread
 */
class BP_Tests_Messages_Thread_Search_Deleted extends BP_UnitTestCase {

	/**
	 * Original value of the "Group Messages" setting.
	 *
	 * @var mixed
	 */
	protected $group_messages_option;

	/**
	 * Searching member.
	 *
	 * @var int
	 */
	protected $searcher;

	/**
	 * Thread IDs keyed by the shape they cover.
	 *
	 * @var int[]
	 */
	protected $threads = array();

	/**
	 * Enable group messages and build the fixture.
	 */
	public function set_up() {
		parent::set_up();
		$this->group_messages_option = bp_get_option( 'bp-disable-group-messages' );
		bp_update_option( 'bp-disable-group-messages', true );

		$this->create_fixture();
	}

	/**
	 * Restore the group messages setting.
	 */
	public function tear_down() {
		bp_update_option( 'bp-disable-group-messages', $this->group_messages_option );
		parent::tear_down();
	}

	/**
	 * Send a message and return the thread and message IDs.
	 *
	 * @param int       $sender     Sender ID.
	 * @param int|array $recipients Recipient ID(s).
	 * @param string    $content    Message text.
	 * @param string    $date       Date sent (GMT).
	 * @param int       $thread_id  Existing thread to reply to.
	 *
	 * @return int[] Thread ID and message ID.
	 */
	protected function send( $sender, $recipients, $content, $date, $thread_id = 0 ) {
		global $wpdb;

		$thread_id = messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => (array) $recipients,
				'subject'    => 'PROD-9838',
				'content'    => $content,
				'thread_id'  => $thread_id,
				'date_sent'  => $date,
				'error_type' => 'wp_error',
			)
		);

		$this->assertNotWPError( $thread_id );

		$bp         = buddypress();
		$message_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM {$bp->messages->table_name_messages} WHERE thread_id = %d", $thread_id ) );

		return array( (int) $thread_id, $message_id );
	}

	/**
	 * Flag a message as sent from a group, as bp_media_messages_save_group_data() does.
	 *
	 * @param int    $message_id Message ID.
	 * @param int    $group_id   Group ID.
	 * @param string $users      'all' for a group thread, 'individual' for a private broadcast.
	 */
	protected function flag_group_message( $message_id, $group_id, $users = 'all' ) {
		bp_messages_update_meta( $message_id, 'group_id', $group_id );
		bp_messages_update_meta( $message_id, 'group_message_users', $users );
		bp_messages_update_meta( $message_id, 'group_message_type', 'private' );
		bp_messages_update_meta( $message_id, 'message_from', 'group' );
	}

	/**
	 * Build one thread per shape for the searching member.
	 */
	protected function create_fixture() {
		global $wpdb;

		$bp = buddypress();

		// Each thread gets its own participants, since a new message to the same recipients
		// continues their existing thread.
		$this->searcher = self::factory()->user->create( array( 'display_name' => 'Searcher Person' ) );
		$members        = self::factory()->user->create_many( 9 );
		$leaving        = self::factory()->user->create( array( 'display_name' => 'Leaving Person' ) );

		$live_group    = self::factory()->group->create(
			array(
				'name'       => 'Live Club',
				'creator_id' => $this->searcher,
			)
		);
		$deleted_group = self::factory()->group->create(
			array(
				'name'       => 'Closed Club',
				'creator_id' => $this->searcher,
			)
		);

		// An ordinary one-to-one thread: never a deleted-group thread.
		list( $this->threads['plain'] ) = $this->send( $this->searcher, $members[0], 'hello there', '2024-01-01 10:00:00' );

		// A one-to-one thread with a plain first message, then a private broadcast from a group
		// that is later deleted. get_first_message() skips the plain message (it has no meta), so
		// release treats this thread as a deleted-group thread and the opened thread shows the
		// broadcast as sent from "Deleted Group".
		list( $thread_id )    = $this->send( $this->searcher, $members[1], 'plain first', '2024-01-01 10:01:00' );
		list( , $message_id ) = $this->send( $this->searcher, $members[1], 'broadcast', '2024-01-01 10:02:00', $thread_id );
		$this->flag_group_message( $message_id, $deleted_group, 'individual' );
		$this->threads['broadcast_in_one_to_one'] = $thread_id;

		// A group thread of the deleted group.
		list( $thread_id, $message_id ) = $this->send( $this->searcher, array( $members[2], $members[3] ), 'group hello', '2024-01-01 10:03:00' );
		$this->flag_group_message( $message_id, $deleted_group );
		$this->threads['deleted_group'] = $thread_id;

		// A group thread of a group that still exists.
		list( $thread_id, $message_id ) = $this->send( $this->searcher, array( $members[4], $members[5] ), 'live hello', '2024-01-01 10:04:00' );
		$this->flag_group_message( $message_id, $live_group );
		$this->threads['live_group'] = $thread_id;

		// A thread whose first message carries unrelated meta: that message is the first one,
		// it has no group ID, so a later deleted-group broadcast does not make it a group thread.
		list( $thread_id, $message_id ) = $this->send( $this->searcher, $members[6], 'starred first', '2024-01-01 10:05:00' );
		bp_messages_add_meta( $message_id, 'starred_by_user', $this->searcher );
		list( , $message_id ) = $this->send( $this->searcher, $members[6], 'broadcast two', '2024-01-01 10:06:00', $thread_id );
		$this->flag_group_message( $message_id, $deleted_group, 'individual' );
		$this->threads['meta_first_then_broadcast'] = $thread_id;

		// A deleted-group thread whose first row is a "joined" notice that also stores the group ID.
		list( $thread_id, $message_id ) = $this->send( $this->searcher, array( $members[7], $members[8] ), 'joined notice', '2024-01-01 10:07:00' );
		bp_messages_update_meta( $message_id, 'group_id', $deleted_group );
		bp_messages_update_meta( $message_id, 'group_message_group_joined', 'yes' );
		list( , $message_id ) = $this->send( $this->searcher, array( $members[7], $members[8] ), 'real group message', '2024-01-01 10:08:00', $thread_id );
		$this->flag_group_message( $message_id, $deleted_group );
		$this->threads['notice_first'] = $thread_id;

		// A thread with a member whose account row is later removed.
		list( $this->threads['deleted_user'] ) = $this->send( $this->searcher, $leaving, 'talk later', '2024-01-01 10:09:00' );

		groups_delete_group( $deleted_group );

		// Remove only the users row, which is what the deleted-user lookup looks for (recipient
		// rows whose account no longer exists).
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->users} WHERE ID = %d", $leaving ) );

		$this->assertNull( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$bp->groups->table_name} WHERE id = %d", $deleted_group ) ) );

		wp_cache_flush();
	}

	/**
	 * Run a search and return the shape names found.
	 *
	 * @param string $term Search term.
	 * @param array  $args Extra arguments.
	 *
	 * @return string[]
	 */
	protected function search( $term, $args = array() ) {
		wp_cache_flush();

		$result = BP_Messages_Thread::get_threads_for_user(
			array_merge(
				array(
					'user_id'      => $this->searcher,
					'search_terms' => $term,
					'limit'        => 50,
					'page'         => 1,
				),
				$args
			)
		);

		$names = array_flip( $this->threads );
		$found = array();
		if ( ! empty( $result['threads'] ) ) {
			foreach ( $result['threads'] as $thread ) {
				$thread_id = is_object( $thread ) ? (int) $thread->thread_id : (int) $thread;
				$found[]   = isset( $names[ $thread_id ] ) ? $names[ $thread_id ] : 'other-' . $thread_id;
			}
		}

		sort( $found );

		return $found;
	}

	/**
	 * Trigger terms return the threads whose first message belongs to a deleted group,
	 * including a one-to-one thread that received a private broadcast from that group.
	 *
	 * @dataProvider data_trigger_terms
	 *
	 * @param string $term Search term.
	 */
	public function test_trigger_terms_find_deleted_group_threads( $term ) {
		$this->assertSame(
			array( 'broadcast_in_one_to_one', 'deleted_group', 'notice_first' ),
			$this->search( $term )
		);
	}

	/**
	 * Trigger terms, including partial words typed on the way and plurals.
	 *
	 * @return array
	 */
	public function data_trigger_terms() {
		return array(
			array( 'deleted' ),
			array( 'Deleted Group' ),
			array( 'groups' ),
			array( 'group' ),
			array( 'del' ),
			array( 'users' ),
		);
	}

	/**
	 * A plain first message without meta is never the thread's first message for the group
	 * lookup, as in get_first_message().
	 */
	public function test_broadcast_in_one_to_one_thread_uses_first_message_with_meta() {
		$first = BP_Messages_Thread::get_first_message( $this->threads['broadcast_in_one_to_one'] );

		$this->assertNotEmpty( $first->id );
		$this->assertGreaterThan( 0, (int) bp_messages_get_meta( $first->id, 'group_id', true ) );
		$this->assertContains( 'broadcast_in_one_to_one', $this->search( 'deleted' ) );
	}

	/**
	 * A first message with unrelated meta and no group ID keeps the thread out, even when a
	 * later message came from a deleted group.
	 */
	public function test_first_message_with_other_meta_is_not_a_group_thread() {
		$this->assertNotContains( 'meta_first_then_broadcast', $this->search( 'deleted' ) );
	}

	/**
	 * Only whole words trigger the lookup: words that merely contain a trigger do not add
	 * deleted-group threads.
	 *
	 * @dataProvider data_non_trigger_terms
	 *
	 * @param string $term Search term.
	 */
	public function test_words_containing_a_trigger_do_not_add_threads( $term ) {
		$this->assertSame( array(), $this->search( $term ) );
	}

	/**
	 * Words that contain a trigger word without being one.
	 *
	 * @return array
	 */
	public function data_non_trigger_terms() {
		return array(
			array( 'house' ),
			array( 'model' ),
			array( 'groupie' ),
			array( 'username' ),
		);
	}

	/**
	 * A normal search still matches message text only.
	 */
	public function test_normal_search_matches_message_text() {
		$this->assertSame( array( 'plain' ), $this->search( 'hello there' ) );
		$this->assertSame( array( 'live_group' ), $this->search( 'live hello' ) );
	}

	/**
	 * Threads with a deleted user are found when the list is not limited to the searching
	 * member's own recipient rows.
	 */
	public function test_deleted_user_threads_found_without_user_filter() {
		$found = $this->search( 'deleted', array( 'user_id' => 0 ) );

		$this->assertContains( 'deleted_user', $found );
		$this->assertContains( 'broadcast_in_one_to_one', $found );
		$this->assertContains( 'deleted_group', $found );
		$this->assertNotContains( 'live_group', $found );
		$this->assertNotContains( 'plain', $found );
	}

	/**
	 * The deleted-group lookup is a fixed number of queries, not one per thread.
	 */
	public function test_deleted_group_lookup_query_count_does_not_grow_with_threads() {
		global $wpdb;

		wp_cache_flush();
		$before = $wpdb->num_queries;
		$this->search( 'deleted' );
		$small = $wpdb->num_queries - $before;

		// Fifteen more threads, one per member.
		foreach ( self::factory()->user->create_many( 15 ) as $i => $member ) {
			$this->send( $this->searcher, $member, 'filler ' . $i, gmdate( 'Y-m-d H:i:s', strtotime( '2024-02-01 10:00:00' ) + $i ) );
		}

		wp_cache_flush();
		$before = $wpdb->num_queries;
		$this->search( 'deleted' );
		$large = $wpdb->num_queries - $before;

		$this->assertSame( $small, $large );
	}
}
