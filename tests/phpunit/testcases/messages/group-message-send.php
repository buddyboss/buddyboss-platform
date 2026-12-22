<?php
/**
 * Group "Send Messages": who may send, who receives, and which thread is the group thread.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Exception used to stop an AJAX handler inside a test.
 */
class BP_Tests_Group_Message_Send_Stop extends Exception {}

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound -- The helper exception class lives next to the test class.
/**
 * PROD-10969: the group "Send Messages" AJAX handlers, recipient lookup by user ID, and the group data stored on
 * messages.
 *
 * @group messages
 * @group groups
 * @group prod-10969
 */
class BP_Tests_Messages_Group_Message_Send extends BP_UnitTestCase {
	// phpcs:enable Generic.Files.OneObjectStructurePerFile.MultipleFound

	/**
	 * Original value of the "Group Messages" setting.
	 *
	 * @var mixed
	 */
	protected $group_messages_option;

	/**
	 * Turn group messages on.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		$this->group_messages_option = bp_get_option( 'bp-disable-group-messages' );
		bp_update_option( 'bp-disable-group-messages', 1 );
		bp_update_option( 'bp-force-friendship-to-message', 0 );
		bb_messages_set_group_message_context( 0 );
	}

	/**
	 * Restore the setting and the request.
	 *
	 * @return void
	 */
	public function tear_down() {
		remove_filter( 'bp_messages_message_validated_content', '__return_true' );
		$_POST    = array();
		$_REQUEST = array();
		bb_messages_set_group_message_context( 0 );

		wp_cache_flush();
		bp_update_option( 'bp-disable-group-messages', $this->group_messages_option );
		wp_cache_flush();
		parent::tear_down();
	}

	/* Helpers ---------------------------------------------------------------- */

	/**
	 * A hidden group with an organizer, a moderator, two members, a banned member, an outsider and a site admin.
	 *
	 * @param string $message_status Who may send group messages: admins, mods or members.
	 *
	 * @return array
	 */
	protected function fixture( $message_status = 'admins' ) {
		$organizer = self::factory()->user->create();
		$moderator = self::factory()->user->create();
		$member1   = self::factory()->user->create();
		$member2   = self::factory()->user->create();
		$banned    = self::factory()->user->create();
		$outsider  = self::factory()->user->create();
		$admin     = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $organizer,
				'status'     => 'hidden',
			)
		);

		foreach ( array( $moderator, $member1, $member2, $banned ) as $user_id ) {
			$this->add_user_to_group( $user_id, $group_id );
		}

		$mod = new BP_Groups_Member( $moderator, $group_id );
		$mod->promote( 'mod' );

		$ban = new BP_Groups_Member( $banned, $group_id );
		$ban->ban();

		groups_update_groupmeta( $group_id, 'message_status', $message_status );

		wp_cache_flush();

		return compact( 'organizer', 'moderator', 'member1', 'member2', 'banned', 'outsider', 'admin', 'group_id' );
	}

	/**
	 * Run an AJAX handler the way admin-ajax.php does and return the decoded JSON.
	 *
	 * @param callable $handler AJAX handler.
	 *
	 * @throws Throwable When the handler fails with anything other than the stop exception.
	 *
	 * @return array
	 */
	protected function run_ajax( $handler ) {
		$this->assertTrue( function_exists( $handler ), "{$handler}() must be loaded." );

		$die_handler = function () {
			return function () {
				throw new BP_Tests_Group_Message_Send_Stop( 'wp_die' );
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die_handler, 1 );

		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The test builds $_POST itself; the handler checks the nonce.
		$level    = error_reporting(); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- Saves the level to restore it.
		error_reporting( $level & ~E_WARNING ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- wp_send_json() sends a header after PHPUnit printed output.
		// The member picker opens its own output buffer and sends the JSON from inside it.
		$ob_level = ob_get_level();
		ob_start();
		try {
			call_user_func( $handler );
		} catch ( BP_Tests_Group_Message_Send_Stop $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- wp_die() ends the handler.
		} catch ( Throwable $e ) {
			while ( ob_get_level() > $ob_level ) {
				ob_end_clean();
			}
			error_reporting( $level ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- Restores the saved level.
			throw $e;
		} finally {
			remove_filter( 'wp_doing_ajax', '__return_true' );
			remove_filter( 'wp_die_ajax_handler', $die_handler, 1 );
		}

		$output = '';
		while ( ob_get_level() > $ob_level ) {
			$output = ob_get_clean() . $output;
		}
		error_reporting( $level ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting -- Restores the saved level.

		// Under CLI filter_input() gives the handler a null content, which PHP 8.1+ reports as a deprecation before the JSON.
		$start = strpos( (string) $output, '{"success"' );
		$json  = json_decode( false === $start ? (string) $output : substr( $output, $start ), true );
		$this->assertIsArray( $json, 'AJAX handler must print JSON, got: ' . substr( (string) $output, 0, 300 ) );

		return $json;
	}

	/**
	 * Send a group message through the Nouveau AJAX handler as a user.
	 *
	 * @param int   $user_id  Sender.
	 * @param int   $group_id Group ID.
	 * @param array $params   Extra POST fields.
	 *
	 * @return array Decoded JSON response.
	 */
	protected function ajax_send( $user_id, $group_id, $params = array() ) {
		self::set_current_user( $user_id );
		bb_messages_set_group_message_context( 0 );

		// filter_input() cannot read the content under CLI; the content check is not what these tests are about.
		add_filter( 'bp_messages_message_validated_content', '__return_true' );

		$_POST = array_merge(
			array(
				'action'  => 'groups_get_group_members_send_message',
				'nonce'   => wp_create_nonce( 'send_messages_users' ),
				'group'   => (string) $group_id,
				'content' => 'Group message',
				'users'   => 'all',
				'type'    => 'open',
			),
			$params
		);

		$json = $this->run_ajax( 'bp_nouveau_ajax_groups_send_message' );

		$_POST = array();
		bb_messages_set_group_message_context( 0 );
		remove_filter( 'bp_messages_message_validated_content', '__return_true' );
		wp_cache_flush();

		return $json;
	}

	/**
	 * Load the member picker through the Nouveau AJAX handler as a user.
	 *
	 * @param int $user_id  User.
	 * @param int $group_id Group ID.
	 *
	 * @return array Decoded JSON response.
	 */
	protected function ajax_picker( $user_id, $group_id ) {
		self::set_current_user( $user_id );

		$_POST = array(
			'action' => 'groups_get_group_members_listing',
			'nonce'  => wp_create_nonce( 'retrieve_group_members' ),
			'group'  => (string) $group_id,
			'page'   => 1,
		);

		$json  = $this->run_ajax( 'bp_nouveau_ajax_groups_get_group_members_listing' );
		$_POST = array();

		return $json;
	}

	/**
	 * Total number of messages saved.
	 *
	 * @return int
	 */
	protected function count_messages() {
		global $wpdb;

		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . buddypress()->messages->table_name_messages ); // phpcs:ignore
	}

	/**
	 * The thread saved as the group's "All Group Members" thread.
	 *
	 * @param int $group_id Group ID.
	 *
	 * @return int
	 */
	protected function group_thread( $group_id ) {
		wp_cache_flush();

		return (int) groups_get_groupmeta( $group_id, 'group_message_thread' );
	}

	/**
	 * Threads a user is a recipient of.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return int[]
	 */
	protected function user_thread_ids( $user_id ) {
		global $wpdb;

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT thread_id FROM ' . buddypress()->messages->table_name_recipients . ' WHERE user_id = %d', $user_id ) ) ); // phpcs:ignore
	}

	/**
	 * Recipient user IDs of a thread.
	 *
	 * @param int $thread_id Thread ID.
	 *
	 * @return int[]
	 */
	protected function thread_recipient_ids( $thread_id ) {
		global $wpdb;

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . buddypress()->messages->table_name_recipients . ' WHERE thread_id = %d', $thread_id ) ) ); // phpcs:ignore
	}

	/**
	 * ID of the first message of a thread, read from the table.
	 *
	 * @param int $thread_id Thread ID.
	 *
	 * @return int
	 */
	protected function first_message_id( $thread_id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(id) FROM ' . buddypress()->messages->table_name_messages . ' WHERE thread_id = %d', $thread_id ) ); // phpcs:ignore
	}

	/**
	 * Give a user a nicename.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $nicename Nicename.
	 *
	 * @return void
	 */
	protected function set_nicename( $user_id, $nicename ) {
		global $wpdb;

		$wpdb->update( $wpdb->users, array( 'user_nicename' => $nicename ), array( 'ID' => $user_id ) ); // phpcs:ignore
		clean_user_cache( $user_id );
		wp_cache_flush();
	}

	/**
	 * Create a thread and flag its first message the way an "All group members" thread is flagged.
	 *
	 * @param int   $sender_id     Sender.
	 * @param int[] $recipient_ids Recipients.
	 * @param int   $group_id      Group the meta points to.
	 * @param int[] $users_ids     Value of the message_users_ids meta.
	 *
	 * @return int Thread ID.
	 */
	protected function flagged_thread( $sender_id, $recipient_ids, $group_id, $users_ids ) {
		self::set_current_user( $sender_id );

		$thread_id = messages_new_message(
			array(
				'sender_id'  => $sender_id,
				'recipients' => $recipient_ids,
				'subject'    => 'Flagged',
				'content'    => 'Flagged thread',
			)
		);
		$this->assertIsInt( $thread_id );

		$first_id = $this->first_message_id( $thread_id );
		bp_messages_update_meta( $first_id, 'group_id', $group_id );
		bp_messages_update_meta( $first_id, 'group_message_users', 'all' );
		bp_messages_update_meta( $first_id, 'group_message_type', 'open' );
		bp_messages_update_meta( $first_id, 'message_from', 'group' );
		bp_messages_update_meta( $first_id, 'message_users_ids', implode( ',', $users_ids ) );

		wp_cache_flush();

		return (int) $thread_id;
	}

	/* AJAX send: sender ------------------------------------------------------ */

	/**
	 * Data: senders the group refuses, by "Group Messages" setting.
	 *
	 * @return array
	 */
	public function data_refused_senders() {
		return array(
			'outsider'                => array( 'outsider', 'members' ),
			'banned member'           => array( 'banned', 'members' ),
			'member, admins only'     => array( 'member1', 'admins' ),
			'moderator, admins only'  => array( 'moderator', 'admins' ),
			'member, mods and admins' => array( 'member1', 'mods' ),
		);
	}

	/**
	 * A sender the group does not allow is refused before anything is saved, and the group thread is untouched.
	 *
	 * @dataProvider data_refused_senders
	 *
	 * @param string $who     Fixture key of the sender.
	 * @param string $setting "Group Messages" setting.
	 *
	 * @return void
	 */
	public function test_ajax_send_refuses_sender( $who, $setting ) {
		$f = $this->fixture( $setting );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread   = $this->group_thread( $f['group_id'] );
		$messages = $this->count_messages();

		foreach ( array( array(), array( 'type' => 'private' ), array( 'users' => 'individual', 'users_list' => array( (string) $f['member2'] ) ) ) as $params ) {
			$json = $this->ajax_send( $f[ $who ], $f['group_id'], $params );

			$this->assertFalse( $json['success'], wp_json_encode( $params ) );
			$this->assertSame( 'You are not allowed to send messages to this group.', $json['data']['feedback'] );
		}

		$this->assertSame( $messages, $this->count_messages(), 'A refused sender must not save a message.' );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'A refused sender must not change the group thread.' );
	}

	/**
	 * A group ID that is not a whole number is refused by the sender check, before anything else runs.
	 *
	 * @return void
	 */
	public function test_ajax_send_refuses_malformed_group() {
		$f = $this->fixture( 'members' );

		foreach ( array( $f['group_id'] . 'abc', '-' . $f['group_id'], '' ) as $group ) {
			$json = $this->ajax_send( $f['organizer'], 0, array( 'group' => $group ) );
			$this->assertFalse( $json['success'], $group );
			// Only the sender check gives this answer; without it the handler fails later with "No group Selected.".
			$this->assertSame( 'You are not allowed to send messages to this group.', $json['data']['feedback'], $group );
		}

		$this->assertSame( 0, $this->count_messages() );
	}

	/**
	 * Allowed senders get through: the organizer, a member when members may send, and a site admin who is not a
	 * member. The organizer's message to all members becomes the group thread and carries the group's data.
	 *
	 * @return void
	 */
	public function test_ajax_send_allows_permitted_senders() {
		$f = $this->fixture( 'members' );

		$json = $this->ajax_send( $f['organizer'], $f['group_id'] );
		$this->assertTrue( $json['success'], wp_json_encode( $json ) );

		$thread = $this->group_thread( $f['group_id'] );
		$this->assertNotSame( 0, $thread );
		$this->assertSame( (string) $f['group_id'], (string) bp_messages_get_meta( $this->first_message_id( $thread ), 'group_id', true ), 'The group thread carries the group ID.' );
		$this->assertSame( 'group', bp_messages_get_meta( $this->first_message_id( $thread ), 'message_from', true ) );

		$this->assertTrue( $this->ajax_send( $f['member1'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'A member reuses the group thread.' );

		$this->assertTrue( $this->ajax_send( $f['admin'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'A site admin reuses the group thread.' );
	}

	/* AJAX send: recipients -------------------------------------------------- */

	/**
	 * Data: users_list entries that are not user IDs, built from a member's ID.
	 *
	 * @return array
	 */
	public function data_bad_users_list_entries() {
		return array(
			'id with letters' => array( '%dabc' ),
			'negative id'     => array( '-%d' ),
			'leading zero'    => array( '0%d' ),
			'padded'          => array( ' %d' ),
			'zero'            => array( '0' ),
			'array'           => array( null ),
		);
	}

	/**
	 * Each users_list entry must be a positive user ID; anything else is refused before a message is saved. A
	 * non-member whose nicename is the crafted value gets nothing.
	 *
	 * @dataProvider data_bad_users_list_entries
	 *
	 * @param string|null $pattern Entry pattern, %d is the ID of member 2; null sends a nested array.
	 *
	 * @return void
	 */
	public function test_ajax_send_refuses_entries_that_are_not_user_ids( $pattern ) {
		$f = $this->fixture( 'members' );

		$entry = null === $pattern ? array( (string) $f['member2'] ) : sprintf( $pattern, $f['member2'] );
		if ( is_string( $entry ) && '0' !== $entry ) {
			$this->set_nicename( $f['outsider'], sanitize_title( $entry ) );
		}

		foreach ( array( 'open', 'private' ) as $type ) {
			$json = $this->ajax_send(
				$f['member1'],
				$f['group_id'],
				array(
					'users'      => 'individual',
					'type'       => $type,
					'users_list' => array( $entry ),
				)
			);

			$this->assertFalse( $json['success'], $type . ': ' . wp_json_encode( $json ) );
			$this->assertSame( 'One or more selected members are not valid.', $json['data']['feedback'] );
		}

		$this->assertSame( 0, $this->count_messages() );
		$this->assertSame( array(), $this->user_thread_ids( $f['outsider'] ) );
	}

	/**
	 * A non-member or banned user in users_list is refused.
	 *
	 * @return void
	 */
	public function test_ajax_send_refuses_non_member_recipients() {
		$f = $this->fixture( 'members' );

		foreach ( array( 'outsider', 'banned' ) as $who ) {
			$json = $this->ajax_send(
				$f['organizer'],
				$f['group_id'],
				array(
					'users'      => 'individual',
					'users_list' => array( (string) $f['member1'], (string) $f[ $who ] ),
				)
			);

			$this->assertFalse( $json['success'], $who );
			$this->assertSame( 'You can only send this message to members of this group.', $json['data']['feedback'] );
		}

		$this->assertSame( 0, $this->count_messages() );
	}

	/**
	 * Selected members get the message, by ID, even when a non-member's nicename is a selected member's ID.
	 *
	 * @return void
	 */
	public function test_ajax_send_reaches_exactly_the_selected_ids() {
		$f = $this->fixture( 'members' );

		$this->set_nicename( $f['outsider'], (string) $f['member2'] );

		foreach ( array( 'open', 'private' ) as $type ) {
			$json = $this->ajax_send(
				$f['member1'],
				$f['group_id'],
				array(
					'users'      => 'individual',
					'type'       => $type,
					'users_list' => array( (string) $f['member2'], (string) $f['member1'] ),
				)
			);
			$this->assertTrue( $json['success'], $type . ': ' . wp_json_encode( $json ) );
		}

		$this->assertSame( array(), $this->user_thread_ids( $f['outsider'] ), 'The user whose nicename is the ID must get nothing.' );
		$this->assertNotEmpty( $this->user_thread_ids( $f['member2'] ) );
	}

	/**
	 * "All group members" reaches every member by ID, even when a non-member's nicename is a member's ID.
	 *
	 * @return void
	 */
	public function test_ajax_send_to_all_reaches_members_by_id() {
		$f = $this->fixture( 'admins' );

		$this->set_nicename( $f['outsider'], (string) $f['moderator'] );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );

		$recipients = $this->thread_recipient_ids( $this->group_thread( $f['group_id'] ) );
		$this->assertContains( $f['moderator'], $recipients );
		$this->assertNotContains( $f['outsider'], $recipients );
	}

	/* AJAX send: the group thread -------------------------------------------- */

	/**
	 * A thread whose meta was forged to look like the group thread is not adopted by the next message to all.
	 *
	 * @return void
	 */
	public function test_ajax_send_does_not_adopt_forged_thread() {
		$f = $this->fixture( 'admins' );

		$members = array_values( array_diff( BP_Groups_Member::get_group_member_ids( $f['group_id'] ), array( $f['organizer'] ) ) );
		$forged  = $this->flagged_thread( $f['outsider'], array( $f['organizer'] ), $f['group_id'], $members );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );

		$thread = $this->group_thread( $f['group_id'] );
		$this->assertNotSame( $forged, $thread );
		$this->assertNotContains( $f['outsider'], $this->thread_recipient_ids( $thread ) );
	}

	/**
	 * A group thread taken over before the fix is not reused; the next message to all starts a clean thread.
	 *
	 * @return void
	 */
	public function test_ajax_send_does_not_reuse_hijacked_group_thread() {
		$f = $this->fixture( 'admins' );

		$members  = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$hijacked = $this->flagged_thread( $f['outsider'], $members, $f['group_id'], $members );
		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $hijacked );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );

		$thread = $this->group_thread( $f['group_id'] );
		$this->assertNotSame( $hijacked, $thread, 'The hijacked thread must not be reused.' );
		$this->assertNotContains( $f['outsider'], $this->thread_recipient_ids( $thread ) );
		global $wpdb;
		$this->assertSame( 1, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . buddypress()->messages->table_name_messages . ' WHERE thread_id = %d', $hijacked ) ), 'Nothing is added to the hijacked thread.' ); // phpcs:ignore
	}

	/* Member picker ---------------------------------------------------------- */

	/**
	 * Only users allowed to message the group get the member picker.
	 *
	 * @return void
	 */
	public function test_picker_only_for_allowed_senders() {
		$f = $this->fixture( 'members' );

		foreach ( array( 'outsider', 'banned' ) as $who ) {
			$this->assertFalse( $this->ajax_picker( $f[ $who ], $f['group_id'] )['success'], $who );
		}

		foreach ( array( 'organizer', 'member1', 'admin' ) as $who ) {
			$this->assertTrue( $this->ajax_picker( $f[ $who ], $f['group_id'] )['success'], $who );
		}

		groups_update_groupmeta( $f['group_id'], 'message_status', 'admins' );
		wp_cache_flush();
		$this->assertFalse( $this->ajax_picker( $f['member1'], $f['group_id'] )['success'], 'member, admins only' );
	}

	/* Recipient lookup (messages_new_message) -------------------------------- */

	/**
	 * Data: a recipient given as an ID, as an int or as a string of digits.
	 *
	 * @return array
	 */
	public function data_id_types() {
		return array(
			'int'    => array( 'int' ),
			'string' => array( 'string' ),
		);
	}

	/**
	 * A recipient given as a user ID reaches that user, not a user whose nicename is the same number.
	 *
	 * @dataProvider data_id_types
	 *
	 * @param string $type Int or string.
	 *
	 * @return void
	 */
	public function test_numeric_recipient_is_resolved_by_id_first( $type ) {
		$sender = self::factory()->user->create();
		$victim = self::factory()->user->create();
		$thief  = self::factory()->user->create();
		$this->set_nicename( $thief, (string) $victim );

		self::set_current_user( $sender );
		$thread_id = messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( 'int' === $type ? $victim : (string) $victim ),
				'subject'    => 'Hello',
				'content'    => 'Hello',
			)
		);

		$this->assertIsInt( $thread_id );
		$this->assertContains( $victim, $this->thread_recipient_ids( $thread_id ) );
		$this->assertNotContains( $thief, $this->thread_recipient_ids( $thread_id ) );
	}

	/**
	 * A username still works, and an all-digit username nobody has as an ID still reaches its owner.
	 *
	 * @return void
	 */
	public function test_usernames_still_resolve() {
		$sender = self::factory()->user->create();
		$named  = self::factory()->user->create();
		$digits = self::factory()->user->create();
		$this->set_nicename( $named, 'plain-name' );
		$this->set_nicename( $digits, '987654' );

		self::set_current_user( $sender );
		$thread_id = messages_new_message(
			array(
				'sender_id'  => $sender,
				'recipients' => array( 'plain-name', '987654' ),
				'subject'    => 'Hello',
				'content'    => 'Hello',
			)
		);

		$this->assertIsInt( $thread_id );
		$recipients = $this->thread_recipient_ids( $thread_id );
		$this->assertContains( $named, $recipients );
		$this->assertContains( $digits, $recipients );
	}

	/**
	 * The compose form sends the mention name of the picked member. A member whose nicename is another user's ID
	 * still gets the message when picked, and the user with that ID does not.
	 *
	 * @return void
	 */
	public function test_compose_reaches_member_with_all_digit_nicename() {
		$sender = self::factory()->user->create();
		$other  = self::factory()->user->create();
		$picked = self::factory()->user->create();
		$this->set_nicename( $picked, (string) $other );

		self::set_current_user( $sender );
		add_filter( 'bp_messages_message_validated_content', '__return_true' );
		$_POST = array(
			'action'          => 'messages_send_message',
			'nonce'           => wp_create_nonce( 'messages_send_message' ),
			'send_to'         => array( '@' . bp_activity_get_user_mentionname( $picked ) ),
			'subject'         => 'Hello',
			'message_content' => 'Hello',
		);

		$json = $this->run_ajax( 'bp_nouveau_ajax_messages_send_message' );
		$this->assertTrue( $json['success'], wp_json_encode( $json ) );

		$this->assertNotEmpty( $this->user_thread_ids( $picked ), 'The picked member receives the message.' );
		$this->assertSame( array(), $this->user_thread_ids( $other ), 'The user whose ID is the nicename gets nothing.' );
	}

	/**
	 * Compose usernames are looked up name first and handed over as user IDs; ints and unknown names are kept.
	 *
	 * @return void
	 */
	public function test_recipient_ids_from_usernames() {
		$user = self::factory()->user->create();
		$this->set_nicename( $user, 'compose-name' );

		$this->assertSame(
			array( $user, $user, 42, 'nobody-has-this-name' ),
			bb_messages_get_recipient_ids_from_usernames( array( 'compose-name', '@compose-name', 42, 'nobody-has-this-name' ) )
		);
	}

	/* Group data stored on messages ------------------------------------------ */

	/**
	 * Group data posted with an ordinary message is ignored, so a direct message cannot pose as a group message.
	 *
	 * @return void
	 */
	public function test_forged_group_data_on_direct_message_is_ignored() {
		$f = $this->fixture( 'members' );

		foreach ( array( 'outsider', 'member1' ) as $who ) {
			self::set_current_user( $f[ $who ] );
			$_POST = array(
				'action'                  => 'messages_send_message',
				'group'                   => (string) $f['group_id'],
				'users'                   => 'all',
				'type'                    => 'open',
				'message_meta_users_list' => implode( ',', BP_Groups_Member::get_group_member_ids( $f['group_id'] ) ),
			);

			$thread_id = messages_new_message(
				array(
					'sender_id'  => $f[ $who ],
					'recipients' => array( $f['organizer'] ),
					'subject'    => 'Forged',
					'content'    => 'Forged',
				)
			);
			$_POST = array();

			$this->assertIsInt( $thread_id );
			$first_id = $this->first_message_id( $thread_id );
			$this->assertSame( '', bp_messages_get_meta( $first_id, 'group_id', true ), $who . ': group data must not be stored.' );
			$this->assertSame( '', bp_messages_get_meta( $first_id, 'message_from', true ), $who );
		}
	}

	/**
	 * A reply in a thread that already belongs to the group keeps the group data posted with it (the REST reply
	 * endpoint posts the thread's own group).
	 *
	 * @return void
	 */
	public function test_reply_in_group_thread_keeps_group_data() {
		$f = $this->fixture( 'members' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		self::set_current_user( $f['member1'] );
		$_POST    = array( 'group' => (string) $f['group_id'] );
		$reply_id = messages_new_message(
			array(
				'sender_id' => $f['member1'],
				'thread_id' => $thread,
				'content'   => 'Reply',
				'return'    => 'id',
			)
		);
		$_POST    = array();

		$this->assertSame( (string) $f['group_id'], (string) bp_messages_get_meta( $reply_id, 'group_id', true ) );
	}

	/**
	 * The background job that sends private group messages keeps the group data without a logged-in session, and
	 * only for a sender allowed to message the group.
	 *
	 * @return void
	 */
	public function test_background_private_send_keeps_group_data_for_allowed_sender() {
		$f = $this->fixture( 'admins' );

		$post = array(
			'group'   => (string) $f['group_id'],
			'users'   => 'all',
			'type'    => 'private',
			'content' => 'Private group message',
		);

		self::set_current_user( 0 );
		bb_send_group_message_background( $post, array( $f['member1'] ), $f['organizer'], 'Private group message', true );
		$_POST = array();

		$threads = $this->user_thread_ids( $f['member1'] );
		$this->assertCount( 1, $threads );
		$this->assertSame( (string) $f['group_id'], (string) bp_messages_get_meta( $this->first_message_id( $threads[0] ), 'group_id', true ) );
		$this->assertSame( 0, bb_messages_get_group_message_context(), 'The job restores the previous context.' );

		// A sender the group does not allow gets no group data, even from the job.
		buddypress()->loggedin_user->id = 0;
		bb_send_group_message_background( $post, array( $f['member2'] ), $f['outsider'], 'Private group message', true );
		$_POST = array();

		$threads = $this->user_thread_ids( $f['member2'] );
		$this->assertCount( 1, $threads );
		$this->assertSame( '', bp_messages_get_meta( $this->first_message_id( $threads[0] ), 'group_id', true ) );
	}

	/**
	 * A POST to the REST group "Send Messages" route marks the request as a group send, whatever the letter case of
	 * the route. WordPress matches REST routes case-insensitively, so "/Messages/Group" reaches the same endpoint.
	 *
	 * @return void
	 */
	public function test_rest_group_send_route_sets_context_in_any_letter_case() {
		$f    = $this->fixture( 'admins' );
		$base = '/' . bp_rest_namespace() . '/' . bp_rest_version();

		foreach ( array( '/Messages/Group', '/messages/group', '/messages/group/' ) as $path ) {
			bb_messages_set_group_message_context( 0 );
			$request = new WP_REST_Request( 'POST', $base . $path );
			$request->set_param( 'group_id', $f['group_id'] );
			bb_messages_rest_set_group_message_context( null, array(), $request );
			$this->assertSame( (int) $f['group_id'], bb_messages_get_group_message_context(), $path );
		}

		// A GET to the same route, or a POST to another route, is not a group send.
		$others = array(
			array( 'GET', $base . '/Messages/Group' ),
			array( 'POST', $base . '/messages' ),
			array( 'POST', $base . '/messages/group/extra' ),
		);
		foreach ( $others as $other ) {
			bb_messages_set_group_message_context( 0 );
			$request = new WP_REST_Request( $other[0], $other[1] );
			$request->set_param( 'group_id', $f['group_id'] );
			bb_messages_rest_set_group_message_context( null, array(), $request );
			$this->assertSame( 0, bb_messages_get_group_message_context(), implode( ' ', $other ) );
		}

		bb_messages_set_group_message_context( 0 );
	}

	/* Helpers under test ----------------------------------------------------- */

	/**
	 * Recipient parsing: IDs in, IDs out; anything else is an error.
	 *
	 * @return void
	 */
	public function test_get_message_recipient_ids() {
		$f = $this->fixture( 'members' );

		$this->assertSame(
			array( $f['member2'], $f['moderator'] ),
			bb_groups_get_message_recipient_ids( $f['group_id'], array( (string) $f['member2'], $f['moderator'], (string) $f['member1'], (string) $f['member2'] ), $f['member1'] ),
			'Ints come back, the sender and duplicates are dropped.'
		);

		foreach ( array( '-1', '1a', '01', ' 1', '0', 0, -1, 1.5, true, array( 1 ), null ) as $bad ) {
			$result = bb_groups_get_message_recipient_ids( $f['group_id'], array( $bad ), $f['member1'] );
			$this->assertWPError( $result, var_export( $bad, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			$this->assertSame( 'bb_group_message_invalid_recipients', $result->get_error_code() );
		}

		$this->assertSame( 'bb_group_message_invalid_recipients', bb_groups_get_message_recipient_ids( $f['group_id'], '5', $f['member1'] )->get_error_code() );
		$this->assertSame( 'bb_group_message_non_member_recipients', bb_groups_get_message_recipient_ids( $f['group_id'], array( $f['outsider'] ), $f['member1'] )->get_error_code() );
		$this->assertSame( 'bb_group_message_non_member_recipients', bb_groups_get_message_recipient_ids( $f['group_id'], array( $f['banned'] ), $f['member1'] )->get_error_code() );
		$this->assertSame( array(), bb_groups_get_message_recipient_ids( $f['group_id'], array(), $f['member1'] ) );
	}

	/**
	 * The per-user sender rule matches groups_can_user_manage_messages() and needs no logged-in session.
	 *
	 * @return void
	 */
	public function test_user_can_send_message() {
		$expected = array(
			'admins'  => array( 'organizer' => true, 'moderator' => false, 'member1' => false, 'banned' => false, 'outsider' => false, 'admin' => true ),
			'mods'    => array( 'organizer' => true, 'moderator' => true, 'member1' => false, 'banned' => false, 'outsider' => false, 'admin' => true ),
			'members' => array( 'organizer' => true, 'moderator' => true, 'member1' => true, 'banned' => false, 'outsider' => false, 'admin' => true ),
		);

		foreach ( $expected as $setting => $users ) {
			$f = $this->fixture( $setting );
			self::set_current_user( 0 );

			foreach ( $users as $who => $allowed ) {
				$this->assertSame( $allowed, bb_groups_user_can_send_message( $f[ $who ], $f['group_id'] ), "$setting / $who" );

				self::set_current_user( $f[ $who ] );
				$this->assertSame( $allowed, (bool) groups_can_user_manage_messages( $f[ $who ], $f['group_id'] ), "$setting / $who matches the logged-in rule" );
				self::set_current_user( 0 );
			}
		}

		$this->assertFalse( bb_groups_user_can_send_message( 0, 1 ) );
	}

	/**
	 * The thread check judges the user who started the thread: a member (any role), a site admin or the sender
	 * passes; an outsider or a banned user who is still a recipient fails.
	 *
	 * @return void
	 */
	public function test_is_valid_group_thread() {
		$f = $this->fixture( 'admins' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertTrue( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertTrue( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['admin'] ), 'Another allowed sender may reuse it.' );

		$members   = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$by_member = $this->flagged_thread( $f['member1'], array_diff( $members, array( $f['member1'] ) ), $f['group_id'], $members );
		$this->assertTrue( bb_messages_is_valid_group_thread( $by_member, $f['group_id'], $f['organizer'] ), 'Started by a member: receiving group messages is legitimate.' );

		$by_outsider = $this->flagged_thread( $f['outsider'], array( $f['organizer'], $f['member1'] ), $f['group_id'], $members );
		$this->assertFalse( bb_messages_is_valid_group_thread( $by_outsider, $f['group_id'], $f['organizer'] ), 'Started by an outsider who is still a recipient.' );

		$by_banned = $this->flagged_thread( $f['banned'], array( $f['organizer'], $f['member1'] ), $f['group_id'], $members );
		$this->assertFalse( bb_messages_is_valid_group_thread( $by_banned, $f['group_id'], $f['organizer'] ), 'Started by a banned user who is still a recipient.' );

		$this->assertFalse( bb_messages_is_valid_group_thread( 0, $f['group_id'] ) );
		$this->assertFalse( bb_messages_is_valid_group_thread( $thread, 0 ) );
	}

	/**
	 * A valid thread loses its non-members (in one query) before it is reused; the sender, a site admin who started
	 * it and suspended users stay.
	 *
	 * @return void
	 */
	public function test_prepare_group_thread_prunes_non_members_only() {
		global $wpdb;

		$f       = $this->fixture( 'admins' );
		$members = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$thread  = $this->flagged_thread( $f['organizer'], array( $f['member1'], $f['member2'], $f['outsider'], $f['banned'] ), $f['group_id'], $members );

		$this->assertTrue( bb_messages_prepare_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$recipients = $this->thread_recipient_ids( $thread );
		$this->assertNotContains( $f['outsider'], $recipients, 'The outsider is taken out.' );
		$this->assertNotContains( $f['banned'], $recipients, 'The banned member is taken out.' );
		$this->assertContains( $f['member1'], $recipients );
		$this->assertContains( $f['organizer'], $recipients );

		// Nothing left to take out: one DELETE, nothing else besides the starter check.
		wp_cache_flush();
		$this->assertSame( 0, bb_messages_prune_group_thread_recipients( $thread, $f['group_id'], $f['organizer'] ) );

		// A site admin who started a thread without being a member keeps it; so does a non-member sender.
		$by_admin = $this->flagged_thread( $f['admin'], array( $f['member1'], $f['outsider'] ), $f['group_id'], $members );
		$this->assertTrue( bb_messages_prepare_group_thread( $by_admin, $f['group_id'], $f['organizer'] ) );
		$this->assertContains( $f['admin'], $this->thread_recipient_ids( $by_admin ) );
		$this->assertNotContains( $f['outsider'], $this->thread_recipient_ids( $by_admin ) );

		// Prune is one statement, whatever the number of recipients.
		$extra = self::factory()->user->create_many( 15 );
		foreach ( $extra as $user_id ) {
			$wpdb->insert( buddypress()->messages->table_name_recipients, array( 'user_id' => $user_id, 'thread_id' => $thread, 'unread_count' => 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$before = $wpdb->num_queries;
		$this->assertSame( 15, bb_messages_prune_group_thread_recipients( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertLessThanOrEqual( 5, $wpdb->num_queries - $before, 'Bounded: the DELETE plus a fixed number of lookups (first message, capabilities, cache).' );
	}

	/**
	 * A suspended member who is no longer in the group (suspension takes organizers out without hooks) stays in the
	 * thread: they receive nothing while suspended, and are back in the thread when put back in the group.
	 *
	 * @return void
	 */
	public function test_prepare_group_thread_keeps_suspended_users() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		BP_Suspend_Member::suspend_user( $org2 );
		wp_cache_flush();
		$this->assertFalse( (bool) groups_is_user_member( $org2, $f['group_id'] ) );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ) );
		$this->assertContains( $org2, $this->thread_recipient_ids( $thread ), 'The suspended organizer is not taken out.' );

		BP_Suspend_Member::unsuspend_user( $org2 );
	}

	/**
	 * Security: a thread an outsider started is refused before anything is taken out of it.
	 *
	 * @return void
	 */
	public function test_prepare_group_thread_never_prunes_refused_thread() {
		$f        = $this->fixture( 'admins' );
		$members  = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$hijacked = $this->flagged_thread( $f['outsider'], array_merge( $members, array( $f['banned'] ) ), $f['group_id'], $members );
		$before   = $this->thread_recipient_ids( $hijacked );
		sort( $before );

		$this->assertFalse( bb_messages_prepare_group_thread( $hijacked, $f['group_id'], $f['organizer'] ) );
		$after = $this->thread_recipient_ids( $hijacked );
		sort( $after );
		$this->assertSame( $before, $after, 'Nothing is removed from a refused thread.' );
	}

	/* Stored group thread: members who join, are invited or are unbanned ------ */

	/**
	 * Store a thread an outsider started with every member, the way a takeover before the fix left it.
	 *
	 * @param array $f Fixture.
	 *
	 * @return int Thread ID.
	 */
	protected function store_hijacked_thread( $f ) {
		$members  = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$hijacked = $this->flagged_thread( $f['outsider'], $members, $f['group_id'], $members );
		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $hijacked );
		wp_cache_flush();

		return $hijacked;
	}

	/**
	 * Number of messages in a thread.
	 *
	 * @param int $thread_id Thread ID.
	 *
	 * @return int
	 */
	protected function count_thread_messages( $thread_id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . buddypress()->messages->table_name_messages . ' WHERE thread_id = %d', $thread_id ) ); // phpcs:ignore
	}

	/**
	 * Unban a member the way a group organizer does.
	 *
	 * @param int $user_id  Banned member.
	 * @param int $group_id Group ID.
	 *
	 * @return void
	 */
	protected function unban( $user_id, $group_id ) {
		$bp                = buddypress();
		$was_item_admin    = isset( $bp->is_item_admin ) ? $bp->is_item_admin : null;
		$bp->is_item_admin = true;

		$this->assertTrue( (bool) groups_unban_member( $user_id, $group_id ) );

		$bp->is_item_admin = $was_item_admin;
		wp_cache_flush();
	}

	/**
	 * A user who joins a group whose stored thread was taken over is not added to it, and the group no longer stores it.
	 *
	 * @return void
	 */
	public function test_join_does_not_add_member_to_hijacked_group_thread() {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );
		$joiner   = self::factory()->user->create();

		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$this->assertNotContains( $joiner, $this->thread_recipient_ids( $hijacked ), 'The new member must not be added to the hijacked thread.' );
		$this->assertSame( 1, $this->count_thread_messages( $hijacked ), 'No join notice is posted in the hijacked thread.' );
		$this->assertSame( $hijacked, $this->group_thread( $f['group_id'] ), 'The join does not touch the stored thread; the next send replaces it.' );
	}

	/**
	 * A user who accepts an invite to a group whose stored thread was taken over is not added to it.
	 *
	 * @return void
	 */
	public function test_accept_invite_does_not_add_member_to_hijacked_group_thread() {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );
		$invitee  = self::factory()->user->create();

		groups_invite_user(
			array(
				'user_id'     => $invitee,
				'group_id'    => $f['group_id'],
				'inviter_id'  => $f['organizer'],
				'send_invite' => 1,
			)
		);
		$this->assertTrue( (bool) groups_accept_invite( $invitee, $f['group_id'] ) );
		wp_cache_flush();

		$this->assertTrue( groups_is_user_member( $invitee, $f['group_id'] ) > 0, 'The invite was accepted.' );
		$this->assertNotContains( $invitee, $this->thread_recipient_ids( $hijacked ), 'The new member must not be added to the hijacked thread.' );
		$this->assertSame( 1, $this->count_thread_messages( $hijacked ), 'No join notice is posted in the hijacked thread.' );
		$this->assertSame( $hijacked, $this->group_thread( $f['group_id'] ), 'The join does not touch the stored thread; the next send replaces it.' );
	}

	/**
	 * A member who is unbanned in a group whose stored thread was taken over is not added back to it.
	 *
	 * @return void
	 */
	public function test_unban_does_not_add_member_to_hijacked_group_thread() {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );
		$this->assertNotContains( $f['banned'], $this->thread_recipient_ids( $hijacked ) );

		self::set_current_user( $f['organizer'] );
		$this->unban( $f['banned'], $f['group_id'] );

		$this->assertNotContains( $f['banned'], $this->thread_recipient_ids( $hijacked ), 'The unbanned member must not be added to the hijacked thread.' );
		$this->assertSame( $hijacked, $this->group_thread( $f['group_id'] ), 'The join does not touch the stored thread; the next send replaces it.' );
	}

	/**
	 * Data: the hooks that add a user to the stored group thread, with their arguments in hook order.
	 *
	 * @return array
	 */
	public function data_add_member_hooks() {
		return array(
			'join'                => array( 'bp_group_messages_join_new_member', 'group_first' ),
			'accept invite'       => array( 'bp_group_messages_accept_new_member', 'user_first' ),
			'membership accepted' => array( 'bp_group_messages_groups_membership_accepted', 'user_first' ),
			'unban'               => array( 'bp_group_messages_unbanned_member', 'group_first' ),
		);
	}

	/**
	 * None of the hooks that add a user to the stored group thread adds them to a thread that was taken over.
	 *
	 * @dataProvider data_add_member_hooks
	 *
	 * @param string $callback Hook callback.
	 * @param string $order    Whether the callback takes the group or the user first.
	 *
	 * @return void
	 */
	public function test_add_member_hooks_skip_hijacked_group_thread( $callback, $order ) {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );
		$user_id  = self::factory()->user->create();
		$this->add_user_to_group( $user_id, $f['group_id'] );
		wp_cache_flush();

		if ( 'group_first' === $order ) {
			call_user_func( $callback, $f['group_id'], $user_id );
		} else {
			call_user_func( $callback, $user_id, $f['group_id'], true );
		}
		wp_cache_flush();

		$this->assertNotContains( $user_id, $this->thread_recipient_ids( $hijacked ) );
		$this->assertSame( $hijacked, $this->group_thread( $f['group_id'] ), 'The hook does not delete the stored thread.' );
	}

	/**
	 * A thread started by a member whose role the group's setting no longer allows is still the group's thread: every
	 * recipient is a member, so a new member is added to it.
	 *
	 * @return void
	 */
	public function test_join_keeps_stored_thread_started_by_member() {
		$f       = $this->fixture( 'admins' );
		$members = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$thread  = $this->flagged_thread( $f['member1'], array_diff( $members, array( $f['member1'] ) ), $f['group_id'], $members );
		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $thread );
		$joiner = self::factory()->user->create();

		groups_join_group( $f['group_id'], $joiner );
		wp_cache_flush();

		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ) );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ) );
	}

	/**
	 * A user who joins a group with a valid stored thread is still added to it, as before.
	 *
	 * @return void
	 */
	public function test_join_still_adds_member_to_valid_group_thread() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertGreaterThan( 0, $thread );
		$before = $this->count_thread_messages( $thread );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ), 'The new member is added to the group thread.' );
		$this->assertSame( $before + 1, $this->count_thread_messages( $thread ), 'The join notice is posted.' );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The group keeps its thread.' );
	}

	/**
	 * A member who is unbanned in a group with a valid stored thread is added back to it, as before.
	 *
	 * @return void
	 */
	public function test_unban_still_adds_member_to_valid_group_thread() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		self::set_current_user( $f['organizer'] );
		$this->unban( $f['banned'], $f['group_id'] );

		$this->assertContains( $f['banned'], $this->thread_recipient_ids( $thread ) );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ) );
	}

	/**
	 * The stored-thread getter returns a valid thread unchanged and gives 0 without a group or a stored thread.
	 *
	 * @return void
	 */
	public function test_get_valid_message_thread_id() {
		$f = $this->fixture( 'admins' );

		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( 0 ) );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'] ), 'No stored thread yet.' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		self::set_current_user( $f['outsider'] );
		$this->assertSame( $thread, bb_groups_get_valid_message_thread_id( $f['group_id'] ), 'The logged-in user does not matter.' );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ) );
	}

	/* Stored group thread: a thread that is not the group's thread ---------- */

	/**
	 * Store a private conversation between a member and a user outside the group as the group's thread.
	 *
	 * @param array  $f       Fixture.
	 * @param int    $victim  The other participant, who is not a member of the group.
	 * @param string $markers Group data on its first message: 'none', 'other group', 'individual', 'private' or
	 *                        'personal'.
	 *
	 * @return int Thread ID.
	 */
	protected function store_private_conversation( $f, $victim, $markers ) {
		self::set_current_user( $f['member1'] );

		$thread_id = messages_new_message(
			array(
				'sender_id'  => $f['member1'],
				'recipients' => array( $victim ),
				'subject'    => 'Private',
				'content'    => 'Private conversation',
			)
		);
		$this->assertIsInt( $thread_id );

		$first_id = $this->first_message_id( $thread_id );

		// Any message meta, here the digest-email flag, makes the first message readable by get_first_message().
		bp_messages_update_meta( $first_id, 'bb_sent_digest_email', 'yes' );

		if ( 'none' !== $markers ) {
			bp_messages_update_meta( $first_id, 'group_id', 'other group' === $markers ? self::factory()->group->create() : $f['group_id'] );
			bp_messages_update_meta( $first_id, 'group_message_users', 'individual' === $markers ? 'individual' : 'all' );
			bp_messages_update_meta( $first_id, 'group_message_type', 'private' === $markers ? 'private' : 'open' );
			bp_messages_update_meta( $first_id, 'message_from', 'personal' === $markers ? 'personal' : 'group' );
		}

		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $thread_id );
		wp_cache_flush();

		return (int) $thread_id;
	}

	/**
	 * Data: group data on the first message of a stored thread that is not the group's "All group members" thread.
	 *
	 * @return array
	 */
	public function data_not_group_thread_markers() {
		return array(
			'no group data'           => array( 'none' ),
			'another group'           => array( 'other group' ),
			'selected members only'   => array( 'individual' ),
			'private group message'   => array( 'private' ),
			'personal reply in group' => array( 'personal' ),
		);
	}

	/**
	 * A join, accept, membership request or unban never takes anyone out of, or adds anyone to, a stored thread whose
	 * first message does not mark it as this group's "All group members" thread.
	 *
	 * @dataProvider data_not_group_thread_markers
	 *
	 * @param string $markers Group data on the first message.
	 *
	 * @return void
	 */
	public function test_join_leaves_stored_private_conversation_alone( $markers ) {
		$f      = $this->fixture( 'members' );
		$victim = self::factory()->user->create();
		$thread = $this->store_private_conversation( $f, $victim, $markers );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$recipients = $this->thread_recipient_ids( $thread );
		sort( $recipients );
		$expected = array( $f['member1'], $victim );
		sort( $expected );
		$this->assertSame( $expected, $recipients, 'Nobody is taken out of the conversation and the new member is not added.' );
		$this->assertSame( 1, $this->count_thread_messages( $thread ), 'No join notice is posted in the conversation.' );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'], $joiner ) );
		$this->assertFalse( bb_messages_prepare_group_thread( $thread, $f['group_id'], $f['member1'] ) );
	}

	/**
	 * A message to all members sent by the starter of such a conversation starts a new group thread and leaves the
	 * conversation alone.
	 *
	 * @dataProvider data_not_group_thread_markers
	 *
	 * @param string $markers Group data on the first message.
	 *
	 * @return void
	 */
	public function test_send_leaves_stored_private_conversation_alone( $markers ) {
		$f      = $this->fixture( 'members' );
		$victim = self::factory()->user->create();
		$thread = $this->store_private_conversation( $f, $victim, $markers );

		$this->assertTrue( $this->ajax_send( $f['member1'], $f['group_id'] )['success'] );

		$this->assertContains( $victim, $this->thread_recipient_ids( $thread ), 'The other participant stays in the conversation.' );
		$this->assertSame( 1, $this->count_thread_messages( $thread ), 'The group message does not go to the conversation.' );
		$group_thread = $this->group_thread( $f['group_id'] );
		$this->assertNotSame( $thread, $group_thread, 'A new group thread is stored.' );
		$this->assertContains( $f['member2'], $this->thread_recipient_ids( $group_thread ) );
		$this->assertNotContains( $victim, $this->thread_recipient_ids( $group_thread ) );
	}

	/**
	 * Thread IDs are reused: once every message of the group's thread is gone, the next new conversation gets the same
	 * ID, and the group still points to it. A member joining then must not take the other participant out of that
	 * conversation or be added to it.
	 *
	 * @return void
	 */
	public function test_join_leaves_conversation_that_reused_group_thread_id_alone() {
		global $wpdb;

		$f = $this->fixture( 'members' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$old = $this->group_thread( $f['group_id'] );

		// What deleting the thread for every recipient leaves: no message and no recipient row.
		$bp = buddypress();
		$wpdb->query( $wpdb->prepare( "DELETE mm FROM {$bp->messages->table_name_meta} mm INNER JOIN {$bp->messages->table_name_messages} m ON m.id = mm.message_id WHERE m.thread_id = %d", $old ) ); // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_messages} WHERE thread_id = %d", $old ) ); // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$bp->messages->table_name_recipients} WHERE thread_id = %d", $old ) ); // phpcs:ignore WordPress.DB
		wp_cache_flush();

		$victim = self::factory()->user->create();
		self::set_current_user( $f['member1'] );
		$thread = messages_new_message(
			array(
				'sender_id'  => $f['member1'],
				'recipients' => array( $victim ),
				'subject'    => 'Private',
				'content'    => 'Private conversation',
			)
		);
		$this->assertSame( $old, $thread, 'The new conversation takes the freed thread ID.' );
		bp_messages_update_meta( $this->first_message_id( $thread ), 'bb_sent_digest_email', 'yes' );
		wp_cache_flush();
		$this->assertSame( $old, $this->group_thread( $f['group_id'] ) );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$this->assertContains( $victim, $this->thread_recipient_ids( $thread ), 'The other participant stays in the conversation.' );
		$this->assertNotContains( $joiner, $this->thread_recipient_ids( $thread ), 'The new member is not added to the conversation.' );
	}

	/**
	 * Group threads whose first message carries this group's data stay usable: one sent from the group page, and one
	 * stored the way older versions stored it (group ID saved as posted text).
	 *
	 * @return void
	 */
	public function test_marked_group_threads_still_take_new_members() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertTrue( bb_messages_is_group_all_members_thread( $thread, $f['group_id'] ) );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();
		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ) );

		$g       = $this->fixture( 'admins' );
		$members = BP_Groups_Member::get_group_member_ids( $g['group_id'] );
		$older   = $this->flagged_thread( $g['organizer'], array_diff( $members, array( $g['organizer'] ) ), $g['group_id'], $members );
		bp_messages_update_meta( $this->first_message_id( $older ), 'group_id', (string) $g['group_id'] );
		groups_update_groupmeta( $g['group_id'], 'group_message_thread', $older );
		wp_cache_flush();

		$late = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $g['group_id'], $late ) );
		wp_cache_flush();
		$this->assertContains( $late, $this->thread_recipient_ids( $older ) );

		$this->assertFalse( bb_messages_is_group_all_members_thread( $older, $f['group_id'] ), 'Another group\'s thread.' );
		$this->assertFalse( bb_messages_is_group_all_members_thread( 0, $g['group_id'] ) );
		$this->assertFalse( bb_messages_is_group_all_members_thread( $older, 0 ) );
	}

	/**
	 * The old "remove from the group thread" function takes out the second member who leaves in a row too, when the
	 * last message already is a "left" notice.
	 *
	 * @return void
	 */
	public function test_remove_user_from_group_thread_takes_out_second_leaver() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$before = $this->count_thread_messages( $thread );

		bp_messages_remove_user_to_group_message_thread( $f['group_id'], $f['member1'] );
		wp_cache_flush();
		$this->assertNotContains( $f['member1'], $this->thread_recipient_ids( $thread ), 'The first leaver is taken out.' );
		$this->assertSame( $before + 1, $this->count_thread_messages( $thread ), 'One "left" notice is posted.' );
		$this->assertSame( 'yes', bp_messages_get_meta( BP_Messages_Thread::get_last_message( $thread, true )->id, 'group_message_group_left', true ) );

		bp_messages_remove_user_to_group_message_thread( $f['group_id'], $f['member2'] );
		wp_cache_flush();
		$this->assertNotContains( $f['member2'], $this->thread_recipient_ids( $thread ), 'The second leaver is taken out too.' );
		$this->assertSame( $before + 1, $this->count_thread_messages( $thread ), 'The second leaver is added to the same notice.' );
		$this->assertContains( $f['moderator'], $this->thread_recipient_ids( $thread ) );
	}

	/* Stored group thread: deleted and spammed accounts ---------------------- */

	/**
	 * Delete a user's account, or mark it as spam, the way a site admin does.
	 *
	 * Both remove the user's group memberships through BP_Groups_Member::delete(), which fires no leave or remove
	 * hook, so the user stays a recipient of the group's threads.
	 *
	 * @param int    $user_id User ID.
	 * @param string $how     'deleted' or 'spammed'.
	 * @param int    $admin   Site admin doing it.
	 *
	 * @return void
	 */
	protected function remove_account( $user_id, $how, $admin ) {
		self::set_current_user( $admin );

		if ( 'deleted' === $how ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			// On multisite wp_delete_user() only removes the user from the site; the account itself stays.
			if ( is_multisite() ) {
				require_once ABSPATH . 'wp-admin/includes/ms.php';
				$this->assertTrue( wpmu_delete_user( $user_id ) );
			} else {
				$this->assertTrue( wp_delete_user( $user_id ) );
			}
		} else {
			// On multisite, marking a spammer calls the deprecated update_user_status().
			if ( is_multisite() ) {
				$this->setExpectedDeprecated( 'update_user_status' );
			}
			$this->assertTrue( (bool) bp_core_process_spammer_status( $user_id, 'spam' ) );
			$this->assertTrue( bp_is_user_spammer( $user_id ) );
		}

		wp_cache_flush();
	}

	/**
	 * Data: the two ways an account is taken out of a site.
	 *
	 * @return array
	 */
	public function data_removed_accounts() {
		return array(
			'deleted' => array( 'deleted' ),
			'spammed' => array( 'spammed' ),
		);
	}

	/**
	 * A member whose account was deleted or marked as spam does not break the group's thread: the next member to
	 * join is still added and the next message to all members still goes to it.
	 *
	 * @dataProvider data_removed_accounts
	 *
	 * @param string $how 'deleted' or 'spammed'.
	 *
	 * @return void
	 */
	public function test_removed_member_account_keeps_group_thread_on_join( $how ) {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertGreaterThan( 0, $thread );

		$this->remove_account( $f['member2'], $how, $f['admin'] );
		$this->assertFalse( (bool) groups_is_user_member( $f['member2'], $f['group_id'] ), 'The account is no longer a member.' );
		$this->assertContains( $f['member2'], $this->thread_recipient_ids( $thread ), 'The account is still a recipient of the thread.' );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The group keeps its thread.' );
		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ), 'The new member is added to the group thread.' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The next message to all members reuses the thread.' );
	}

	/**
	 * The next message to all members reuses the thread right after a member's account was deleted or marked as
	 * spam, without anyone joining first.
	 *
	 * @dataProvider data_removed_accounts
	 *
	 * @param string $how 'deleted' or 'spammed'.
	 *
	 * @return void
	 */
	public function test_removed_member_account_keeps_group_thread_on_send( $how ) {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$before = $this->count_thread_messages( $thread );

		$this->remove_account( $f['member1'], $how, $f['admin'] );

		$this->assertTrue( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The thread is reused.' );
		$this->assertSame( $before + 1, $this->count_thread_messages( $thread ), 'The message went to the stored thread.' );
	}

	/**
	 * A thread whose starter's account was deleted or marked as spam is dropped on the next join, as for a starter
	 * who may no longer message the group: once the account is gone, nothing shows the starter was allowed.
	 *
	 * @dataProvider data_removed_accounts
	 *
	 * @param string $how 'deleted' or 'spammed'.
	 *
	 * @return void
	 */
	public function test_removed_starter_account_drops_group_thread( $how ) {
		$f = $this->fixture( 'mods' );
		$this->assertTrue( $this->ajax_send( $f['moderator'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertGreaterThan( 0, $thread );

		$this->remove_account( $f['moderator'], $how, $f['admin'] );

		$joiner = self::factory()->user->create();
		groups_join_group( $f['group_id'], $joiner );
		wp_cache_flush();

		$this->assertNotContains( $joiner, $this->thread_recipient_ids( $thread ) );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'] ) );

		// The next message to all members starts a new thread and stores it.
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertNotSame( $thread, $this->group_thread( $f['group_id'] ) );
		$this->assertGreaterThan( 0, $this->group_thread( $f['group_id'] ) );
	}

	/**
	 * An outsider who took over the group's thread cannot make it valid again by having their account deleted or
	 * marked as spam, whether they started it or were only a recipient of a thread another outsider started.
	 *
	 * @dataProvider data_removed_accounts
	 *
	 * @param string $how 'deleted' or 'spammed'.
	 *
	 * @return void
	 */
	public function test_removed_outsider_account_does_not_revive_hijacked_thread( $how ) {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );
		$this->remove_account( $f['outsider'], $how, $f['admin'] );

		$this->assertFalse( bb_messages_is_valid_group_thread( $hijacked, $f['group_id'], $f['organizer'] ) );

		$joiner = self::factory()->user->create();
		groups_join_group( $f['group_id'], $joiner );
		wp_cache_flush();

		$this->assertNotContains( $joiner, $this->thread_recipient_ids( $hijacked ) );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'] ) );

		// Another outsider takes over with an accomplice as a recipient. Neither account going away makes the thread
		// valid, as the thread was still started by someone never allowed to message the group.
		$outsider2  = self::factory()->user->create();
		$accomplice = self::factory()->user->create();
		$members    = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$thread     = $this->flagged_thread( $outsider2, array_merge( $members, array( $accomplice ) ), $f['group_id'], $members );

		$this->remove_account( $accomplice, $how, $f['admin'] );
		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $thread );
		wp_cache_flush();
		$this->assertFalse( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'] ) );

		$this->remove_account( $outsider2, $how, $f['admin'] );
		groups_update_groupmeta( $f['group_id'], 'group_message_thread', $thread );
		wp_cache_flush();
		$this->assertFalse( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertSame( 0, bb_groups_get_valid_message_thread_id( $f['group_id'] ) );
	}

	/* PROD-10969 validation: thread continuity (C-1, C-2) --------------------- */

	/**
	 * Run a group-admin action (remove, demote) as the organizer, the way the Manage Members screen does.
	 *
	 * @param callable $callback Action to run.
	 *
	 * @return mixed What the action returned.
	 */
	protected function as_item_admin( $callback ) {
		$bp                = buddypress();
		$was_item_admin    = isset( $bp->is_item_admin ) ? $bp->is_item_admin : null;
		$bp->is_item_admin = true;
		$result            = call_user_func( $callback );
		$bp->is_item_admin = $was_item_admin;
		wp_cache_flush();

		return $result;
	}

	/**
	 * Take a member out of the group by leaving or by the organizer removing them.
	 *
	 * @param string $how      'leave' or 'remove'.
	 * @param int    $user_id  Member.
	 * @param int    $group_id Group ID.
	 *
	 * @return void
	 */
	protected function take_out( $how, $user_id, $group_id ) {
		if ( 'leave' === $how ) {
			self::set_current_user( $user_id );
			$this->assertTrue( groups_leave_group( $group_id, $user_id ) );
		} else {
			$this->assertTrue(
				(bool) $this->as_item_admin(
					function () use ( $user_id, $group_id ) {
						return groups_remove_member( $user_id, $group_id );
					}
				)
			);
		}
		wp_cache_flush();
		$this->assertFalse( (bool) groups_is_user_member( $user_id, $group_id ) );
	}

	/**
	 * Data: the two ways a member is taken out of a group with hooks.
	 *
	 * @return array
	 */
	public function data_take_out() {
		return array(
			'leave'  => array( 'leave' ),
			'remove' => array( 'remove' ),
		);
	}

	/**
	 * C-1: when two members leave one after the other, the second is taken out of the group thread as well.
	 *
	 * @dataProvider data_take_out
	 *
	 * @param string $how 'leave' or 'remove'.
	 *
	 * @return void
	 */
	public function test_c1_second_leaver_is_removed_from_group_thread( $how ) {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$this->take_out( $how, $f['member1'], $f['group_id'] );
		$this->assertNotContains( $f['member1'], $this->thread_recipient_ids( $thread ), 'The first leaver is removed.' );

		$this->take_out( $how, $f['member2'], $f['group_id'] );
		$this->assertNotContains( $f['member2'], $this->thread_recipient_ids( $thread ), 'The second leaver must be removed too.' );
	}

	/**
	 * C-1: after two members left in a row, the organizer's next message to all members still goes to the group
	 * thread, and the next member to join is added to it.
	 *
	 * @dataProvider data_take_out
	 *
	 * @param string $how 'leave' or 'remove'.
	 *
	 * @return void
	 */
	public function test_c1_two_leavers_keep_group_thread( $how ) {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$this->take_out( $how, $f['member1'], $f['group_id'] );
		$this->take_out( $how, $f['member2'], $f['group_id'] );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The organizer\'s next message must reuse the group thread.' );
		$this->assertCount( 1, array_intersect( $this->user_thread_ids( $f['moderator'] ), $this->user_thread_ids( $f['organizer'] ) ), 'Members see one group thread, not two.' );

		$joiner = self::factory()->user->create();
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The join keeps the group thread.' );
		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ), 'The new member is added to the group thread.' );
	}

	/**
	 * C-1: the join right after two leavers (no send in between) keeps the stored thread and adds the new member.
	 *
	 * @return void
	 */
	public function test_c1_join_after_two_leavers_adds_member() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$this->take_out( 'leave', $f['member1'], $f['group_id'] );
		$this->take_out( 'leave', $f['member2'], $f['group_id'] );

		// The new member joins the group themselves, as on the group page.
		$joiner = self::factory()->user->create();
		self::set_current_user( $joiner );
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();

		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The join must not delete the group thread.' );
		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ), 'The new member must be added to the group thread.' );
	}

	/**
	 * Add a second organizer so the first can be demoted or leave.
	 *
	 * @param array $f Fixture.
	 *
	 * @return int The second organizer.
	 */
	protected function add_second_organizer( $f ) {
		$org2 = self::factory()->user->create();
		$this->add_user_to_group( $org2, $f['group_id'] );
		$m = new BP_Groups_Member( $org2, $f['group_id'] );
		$m->promote( 'admin' );
		wp_cache_flush();

		return $org2;
	}

	/**
	 * Check that a join and the next organizer send both stay on the original thread.
	 *
	 * @param array  $f      Fixture.
	 * @param int    $thread Original group thread.
	 * @param int    $sender Organizer who sends next.
	 * @param string $label  Case label.
	 *
	 * @return void
	 */
	protected function assert_thread_survives( $f, $thread, $sender, $label ) {
		// The new member joins the group themselves, as on the group page.
		$joiner = self::factory()->user->create();
		self::set_current_user( $joiner );
		$this->assertTrue( (bool) groups_join_group( $f['group_id'], $joiner ) );
		wp_cache_flush();
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), "$label: the join must keep group_message_thread." );
		$this->assertContains( $joiner, $this->thread_recipient_ids( $thread ), "$label: the new member must be added to the group thread." );

		$this->assertTrue( $this->ajax_send( $sender, $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), "$label: the next send must reuse the group thread." );
	}

	/**
	 * C-2: the organizer who started the group thread is demoted to member; the thread stays the group thread.
	 *
	 * @return void
	 */
	public function test_c2_demoted_starter_keeps_group_thread() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$organizer = $f['organizer'];
		$group_id  = $f['group_id'];
		$this->assertTrue( (bool) $this->as_item_admin( function () use ( $organizer, $group_id ) { return groups_demote_member( $organizer, $group_id ); } ) );
		$this->assertFalse( (bool) groups_is_user_admin( $f['organizer'], $f['group_id'] ) );

		$this->assert_thread_survives( $f, $thread, $org2, 'demoted' );
	}

	/**
	 * C-2: the organizer who started the group thread leaves the group; the thread stays the group thread.
	 *
	 * @return void
	 */
	public function test_c2_starter_who_left_keeps_group_thread() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$this->take_out( 'leave', $f['organizer'], $f['group_id'] );
		$this->assertNotContains( $f['organizer'], $this->thread_recipient_ids( $thread ), 'The leaver is no longer a recipient.' );

		$this->assert_thread_survives( $f, $thread, $org2, 'starter left' );
	}

	/**
	 * C-2: a member started the thread while members could message the group; the setting is then tightened to
	 * organizers only. The thread stays the group thread.
	 *
	 * @return void
	 */
	public function test_c2_tightened_setting_keeps_group_thread() {
		$f = $this->fixture( 'members' );
		$this->assertTrue( $this->ajax_send( $f['member1'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertGreaterThan( 0, $thread );

		groups_update_groupmeta( $f['group_id'], 'message_status', 'admins' );
		wp_cache_flush();

		$this->assert_thread_survives( $f, $thread, $f['organizer'], 'setting tightened' );
	}

	/**
	 * C-2: the organizer who started the group thread is suspended (membership deleted without hooks, as
	 * bb_group_remove_suspended_user() does). The thread stays the group thread.
	 *
	 * @return void
	 */
	public function test_c2_suspended_starter_keeps_group_thread() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		BP_Suspend_Member::suspend_user( $f['organizer'] );
		wp_cache_flush();
		$this->assertFalse( (bool) groups_is_user_member( $f['organizer'], $f['group_id'] ), 'Suspension removed the membership.' );

		$this->assert_thread_survives( $f, $thread, $org2, 'starter suspended' );

		BP_Suspend_Member::unsuspend_user( $f['organizer'] );
	}

	/**
	 * C-2: right after the starter is demoted, the next organizer's message (no join in between) reuses the thread.
	 *
	 * @return void
	 */
	public function test_c2_send_after_demotion_reuses_group_thread() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		$organizer = $f['organizer'];
		$group_id  = $f['group_id'];
		$this->as_item_admin( function () use ( $organizer, $group_id ) { return groups_demote_member( $organizer, $group_id ); } );

		$this->assertTrue( $this->ajax_send( $org2, $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The next organizer send must reuse the group thread.' );
	}

	/**
	 * C-1 stale data: a recipient who stopped being a member without a leave hook (data left by the C-1 bug before
	 * the fix, or a hook-less removal) is taken out of the thread by the next send; the thread is not split and the
	 * ex-member gets nothing new.
	 *
	 * @return void
	 */
	public function test_c1_stale_non_member_recipient_is_pruned_not_split() {
		$f = $this->fixture( 'admins' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		BP_Groups_Member::delete( $f['member1'], $f['group_id'] );
		wp_cache_flush();
		$this->assertContains( $f['member1'], $this->thread_recipient_ids( $thread ), 'Precondition: stale ex-member is still a recipient.' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertNotContains( $f['member1'], $this->thread_recipient_ids( $this->group_thread( $f['group_id'] ) ), 'Security: the ex-member must not be a recipient of the thread the message went to.' );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'Continuity: the send must reuse the group thread.' );
		$this->assertNotContains( $f['member1'], $this->thread_recipient_ids( $thread ), 'The ex-member is pruned from the group thread.' );
	}

	/**
	 * Guard for the C-2 fix (must stay true on PR head and after the fix): a banned starter never receives a later
	 * group message, whichever thread it goes to.
	 *
	 * @return void
	 */
	public function test_c2_guard_banned_starter_receives_nothing() {
		// Organizers cannot be banned, so the starter is a member who was allowed to message the group.
		$f = $this->fixture( 'members' );
		$this->assertTrue( $this->ajax_send( $f['member1'], $f['group_id'] )['success'] );
		$this->assertGreaterThan( 0, $this->group_thread( $f['group_id'] ) );

		$starter  = $f['member1'];
		$group_id = $f['group_id'];
		self::set_current_user( $f['organizer'] );
		$this->as_item_admin(
			function () use ( $starter, $group_id ) {
				$r = groups_ban_member( $starter, $group_id );
				// The front-end Manage Members screen fires this after the ban.
				do_action( 'groups_banned_member', $starter, $group_id );
				return $r;
			}
		);
		$this->assertTrue( (bool) groups_is_user_banned( $starter, $group_id ) );

		$before = $this->user_thread_ids( $starter );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $group_id )['success'] );
		$this->assertNotContains( $starter, $this->thread_recipient_ids( $this->group_thread( $group_id ) ), 'The banned starter must not be a recipient of the group thread.' );
		$this->assertSame( $before, $this->user_thread_ids( $starter ), 'The banned starter gets no new thread.' );
	}

	/**
	 * The check run on every join, invite accept and unban costs the same queries whatever the number of recipients:
	 * no per-recipient IN () list is built.
	 *
	 * @return void
	 */
	public function test_join_check_query_count_does_not_grow_with_recipients() {
		global $wpdb;

		$counts    = array();
		$sql_sizes = array();
		$sql_size  = 0;
		$measure   = function ( $query ) use ( &$sql_size ) {
			// Only the IDs vary between runs, so compare the SQL with the numbers taken out.
			$sql_size += strlen( preg_replace( '/[0-9]+/', '', $query ) );
			return $query;
		};

		foreach ( array( 3, 60 ) as $size ) {
			$f = $this->fixture( 'admins' );
			foreach ( self::factory()->user->create_many( $size ) as $user_id ) {
				$this->add_user_to_group( $user_id, $f['group_id'] );
			}
			wp_cache_flush();
			$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
			$thread = $this->group_thread( $f['group_id'] );
			$joiner = self::factory()->user->create();
			$this->add_user_to_group( $joiner, $f['group_id'] );
			wp_cache_flush();

			$sql_size = 0;
			$before   = $wpdb->num_queries;
			add_filter( 'query', $measure );
			$this->assertSame( $thread, bb_groups_get_valid_message_thread_id( $f['group_id'], $joiner ) );
			remove_filter( 'query', $measure );
			$counts[ $size ]    = $wpdb->num_queries - $before;
			$sql_sizes[ $size ] = $sql_size;
		}

		$this->assertSame( $counts[3], $counts[60], 'Query count: ' . wp_json_encode( $counts ) );
		$this->assertSame( $sql_sizes[3], $sql_sizes[60], 'No per-recipient placeholders in the SQL: ' . wp_json_encode( $sql_sizes ) );
	}

	/* Suspended users: only the group's own suspended organizers keep the thread -- */

	/**
	 * A thread an outsider took over before the fix stays refused after the outsider is suspended: the next message
	 * to all starts a new thread, and the outsider never receives it, during or after the suspension.
	 *
	 * @return void
	 */
	public function test_suspended_outsider_starter_thread_is_not_reused() {
		$f        = $this->fixture( 'admins' );
		$hijacked = $this->store_hijacked_thread( $f );

		BP_Suspend_Member::suspend_user( $f['outsider'] );
		wp_cache_flush();

		$this->assertFalse( bb_messages_is_valid_group_thread( $hijacked, $f['group_id'], $f['organizer'] ), 'Suspension does not make an outsider a valid starter.' );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'], array( 'content' => 'Sent during the suspension' ) )['success'] );
		$thread = $this->group_thread( $f['group_id'] );
		$this->assertNotSame( $hijacked, $thread, 'The hijacked thread must not be reused.' );
		$this->assertSame( 1, $this->count_thread_messages( $hijacked ), 'Nothing is added to the hijacked thread.' );
		$this->assertNotContains( $f['outsider'], $this->thread_recipient_ids( $thread ) );
		$this->assertContains( $f['member1'], $this->thread_recipient_ids( $thread ) );

		// A member who joins during the suspension is not added to the hijacked thread either.
		$joiner = self::factory()->user->create();
		self::set_current_user( $joiner );
		groups_join_group( $f['group_id'], $joiner );
		wp_cache_flush();
		$this->assertNotContains( $joiner, $this->thread_recipient_ids( $hijacked ) );

		BP_Suspend_Member::unsuspend_user( $f['outsider'] );
		wp_cache_flush();
		$this->assertFalse( (bool) messages_check_thread_access( $thread, $f['outsider'] ), 'After the suspension the outsider cannot read the group thread.' );
	}

	/**
	 * A suspended outsider who is a recipient of a valid group thread is taken out of it like any other non-member.
	 *
	 * @return void
	 */
	public function test_suspended_outsider_recipient_is_pruned() {
		$f       = $this->fixture( 'admins' );
		$members = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$thread  = $this->flagged_thread( $f['organizer'], array_merge( array_diff( $members, array( $f['organizer'] ) ), array( $f['outsider'] ) ), $f['group_id'], $members );

		BP_Suspend_Member::suspend_user( $f['outsider'] );
		wp_cache_flush();

		$this->assertTrue( bb_messages_prepare_group_thread( $thread, $f['group_id'], $f['organizer'] ) );
		$this->assertNotContains( $f['outsider'], $this->thread_recipient_ids( $thread ), 'Suspension does not keep an outsider in the thread.' );
		$this->assertContains( $f['member1'], $this->thread_recipient_ids( $thread ) );

		BP_Suspend_Member::unsuspend_user( $f['outsider'] );
		wp_cache_flush();
		$this->assertFalse( (bool) messages_check_thread_access( $thread, $f['outsider'] ) );
	}

	/**
	 * Owner decision: an organizer of the group who is suspended (suspension takes them out of the group and lists
	 * them in the group's bb_suspended_users meta) keeps the thread they started and stays a recipient; once the
	 * suspension is lifted they are back in the group and still in the thread.
	 *
	 * @return void
	 */
	public function test_suspended_organizer_keeps_thread_through_unsuspension() {
		$f    = $this->fixture( 'admins' );
		$org2 = $this->add_second_organizer( $f );
		$this->assertTrue( $this->ajax_send( $org2, $f['group_id'] )['success'] );
		$thread = $this->group_thread( $f['group_id'] );

		BP_Suspend_Member::suspend_user( $org2 );
		wp_cache_flush();
		$this->assertFalse( (bool) groups_is_user_member( $org2, $f['group_id'] ), 'Suspension took the organizer out of the group.' );
		$this->assertContains( $org2, bb_groups_get_suspended_organizer_ids( $f['group_id'] ) );

		$this->assertTrue( bb_messages_is_valid_group_thread( $thread, $f['group_id'], $f['organizer'] ), 'The suspended organizer still counts as a valid starter.' );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ), 'The thread is kept.' );
		$this->assertContains( $org2, $this->thread_recipient_ids( $thread ), 'The suspended organizer stays a recipient.' );

		BP_Suspend_Member::unsuspend_user( $org2 );
		wp_cache_flush();
		$this->assertTrue( (bool) groups_is_user_member( $org2, $f['group_id'] ), 'The organizer is back in the group.' );
		$this->assertSame( array(), bb_groups_get_suspended_organizer_ids( $f['group_id'] ) );

		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $thread, $this->group_thread( $f['group_id'] ) );
		$this->assertContains( $org2, $this->thread_recipient_ids( $thread ), 'Still in the thread after the suspension.' );
	}

	/**
	 * bb_groups_get_suspended_organizer_ids() lists only users the group's meta names who are suspended now, and
	 * reads the "admins" key as well as "admin".
	 *
	 * @return void
	 */
	public function test_get_suspended_organizer_ids() {
		$f = $this->fixture( 'admins' );

		$this->assertSame( array(), bb_groups_get_suspended_organizer_ids( $f['group_id'] ) );
		$this->assertSame( array(), bb_groups_get_suspended_organizer_ids( 0 ) );

		BP_Suspend_Member::suspend_user( $f['outsider'] );
		BP_Suspend_Member::suspend_user( $f['member1'] );
		groups_update_groupmeta( $f['group_id'], 'bb_suspended_users', array( 'admin' => array( $f['outsider'], 'x' ), 'admins' => array( (string) $f['member1'], $f['member2'] ) ) );
		wp_cache_flush();

		$ids = bb_groups_get_suspended_organizer_ids( $f['group_id'] );
		sort( $ids );
		$expected = array( $f['outsider'], $f['member1'] );
		sort( $expected );
		$this->assertSame( $expected, $ids, 'Listed and suspended; member2 is listed but not suspended.' );

		// A suspended member who still has a membership row is a member: nothing special is needed for them.
		$this->assertTrue( (bool) groups_is_user_member( $f['member1'], $f['group_id'] ) );

		BP_Suspend_Member::unsuspend_user( $f['outsider'] );
		BP_Suspend_Member::unsuspend_user( $f['member1'] );
	}

	/* Threads found by searching message meta --------------------------------- */

	/**
	 * Before the fix, a member could flag a private conversation with a non-member as the group thread. When the
	 * group has no stored thread, the message meta search finds it: it must not be adopted, and nobody is taken out
	 * of it. The message to all starts a new thread.
	 *
	 * @return void
	 */
	public function test_meta_found_thread_with_non_member_is_not_adopted() {
		foreach ( array( 'admins', 'members' ) as $setting ) {
			$f = $this->fixture( $setting );
			groups_delete_groupmeta( $f['group_id'], 'group_message_thread' );
			$list   = array_values( array_diff( BP_Groups_Member::get_group_member_ids( $f['group_id'] ), array( $f['organizer'] ) ) );
			$friend = self::factory()->user->create();
			$forged = $this->flagged_thread( $f['member1'], array( $f['organizer'], $friend ), $f['group_id'], $list );

			$this->assertFalse( bb_messages_can_adopt_group_thread( $forged, $f['group_id'], $f['organizer'] ), "$setting: not adoptable." );

			$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'], array( 'content' => 'Broadcast' ) )['success'] );
			$thread = $this->group_thread( $f['group_id'] );
			$this->assertNotSame( $forged, $thread, "$setting: the private conversation is not adopted." );
			$this->assertContains( $friend, $this->thread_recipient_ids( $forged ), "$setting: nobody is taken out of the private conversation." );
			$this->assertSame( 1, $this->count_thread_messages( $forged ), "$setting: nothing is added to it." );
			$this->assertContains( $f['member2'], $this->thread_recipient_ids( $thread ), "$setting: the members receive the message." );
			$this->assertNotContains( $friend, $this->thread_recipient_ids( $thread ) );
		}
	}

	/**
	 * A thread found by the meta search is adopted, as before, when its starter can message the group now and all
	 * its recipients are members.
	 *
	 * @return void
	 */
	public function test_meta_found_clean_group_thread_is_adopted() {
		$f = $this->fixture( 'admins' );
		groups_delete_groupmeta( $f['group_id'], 'group_message_thread' );
		$list   = array_values( array_diff( BP_Groups_Member::get_group_member_ids( $f['group_id'] ), array( $f['organizer'] ) ) );
		$legacy = $this->flagged_thread( $f['organizer'], $list, $f['group_id'], $list );

		$this->assertTrue( bb_messages_can_adopt_group_thread( $legacy, $f['group_id'], $f['organizer'] ) );
		$this->assertTrue( $this->ajax_send( $f['organizer'], $f['group_id'] )['success'] );
		$this->assertSame( $legacy, $this->group_thread( $f['group_id'] ) );
		$this->assertSame( 2, $this->count_thread_messages( $legacy ) );
	}

	/**
	 * bb_messages_can_adopt_group_thread(): the starter must be the sender or allowed to message the group now, and
	 * no recipient other than them may be a non-member. It never changes the recipients.
	 *
	 * @return void
	 */
	public function test_can_adopt_group_thread() {
		$f       = $this->fixture( 'admins' );
		$members = BP_Groups_Member::get_group_member_ids( $f['group_id'] );
		$others  = array_values( array_diff( $members, array( $f['organizer'] ) ) );

		// Banned is a non-member for this purpose; drop them from the clean list.
		$clean = array_values( array_diff( $others, array( $f['banned'] ) ) );

		$by_org = $this->flagged_thread( $f['organizer'], $clean, $f['group_id'], $clean );
		$this->assertTrue( bb_messages_can_adopt_group_thread( $by_org, $f['group_id'], $f['moderator'] ), 'Starter allowed now.' );

		$by_member = $this->flagged_thread( $f['member1'], array( $f['organizer'], $f['moderator'] ), $f['group_id'], $clean );
		$this->assertFalse( bb_messages_can_adopt_group_thread( $by_member, $f['group_id'], $f['organizer'] ), 'Starter not allowed by the setting.' );
		$this->assertTrue( bb_messages_can_adopt_group_thread( $by_member, $f['group_id'], $f['member1'] ), 'Starter is the sender.' );

		$with_banned = $this->flagged_thread( $f['moderator'], array( $f['organizer'], $f['banned'] ), $f['group_id'], $clean );
		$before      = $this->thread_recipient_ids( $with_banned );
		$this->assertFalse( bb_messages_can_adopt_group_thread( $with_banned, $f['group_id'], $f['organizer'] ), 'A banned recipient makes it a non-group thread.' );
		$this->assertSame( $before, $this->thread_recipient_ids( $with_banned ), 'Nothing is removed.' );

		$this->assertFalse( bb_messages_can_adopt_group_thread( 0, $f['group_id'], $f['organizer'] ) );
	}
}
