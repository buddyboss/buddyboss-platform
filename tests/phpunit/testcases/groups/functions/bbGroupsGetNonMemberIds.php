<?php
/**
 * Group message sender and recipient checks.
 *
 * PROD-10969: bb_groups_get_non_member_ids(), which the group "Send Messages" handlers use to refuse recipients who
 * are not members, and bb_groups_user_can_send_message(), the per-user sender rule used where no user is logged in
 * (the group data stored on a message sent in the background). The AJAX handler's own refusal of senders is covered
 * in messages/group-message-send.php (test_ajax_send_refuses_sender).
 *
 * @group groups
 * @group prod-10969
 */
class BP_Tests_Groups_Functions_BbGroupsGetNonMemberIds extends BP_UnitTestCase {

	/**
	 * Group with an organizer, a moderator, a member and a banned member.
	 *
	 * @param string $message_status Who may send group messages: admins, mods or members.
	 *
	 * @return array
	 */
	protected function fixture( $message_status = 'admins' ) {
		$organizer = self::factory()->user->create();
		$moderator = self::factory()->user->create();
		$member    = self::factory()->user->create();
		$banned    = self::factory()->user->create();
		$pending   = self::factory()->user->create();
		$outsider  = self::factory()->user->create();
		$admin     = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $organizer,
				'status'     => 'hidden',
			)
		);

		foreach ( array( $moderator, $member, $banned ) as $user_id ) {
			$this->add_user_to_group( $user_id, $group_id );
		}
		$this->add_user_to_group( $pending, $group_id, array( 'is_confirmed' => 0 ) );

		$mod = new BP_Groups_Member( $moderator, $group_id );
		$mod->promote( 'mod' );

		$ban = new BP_Groups_Member( $banned, $group_id );
		$ban->ban();

		groups_update_groupmeta( $group_id, 'message_status', $message_status );

		wp_cache_flush();

		return compact( 'organizer', 'moderator', 'member', 'banned', 'pending', 'outsider', 'admin', 'group_id' );
	}

	public function test_returns_only_users_who_are_not_members() {
		$f = $this->fixture();

		$non_members = bb_groups_get_non_member_ids(
			$f['group_id'],
			array( $f['organizer'], $f['moderator'], $f['member'], $f['banned'], $f['pending'], $f['outsider'] )
		);

		sort( $non_members );
		$expected = array( $f['banned'], $f['pending'], $f['outsider'] );
		sort( $expected );

		$this->assertSame( $expected, $non_members );
	}

	public function test_accepts_a_comma_separated_list_and_ignores_duplicates() {
		$f = $this->fixture();

		$this->assertSame( array(), bb_groups_get_non_member_ids( $f['group_id'], $f['member'] . ',' . $f['member'] . ',' . $f['moderator'] ) );
		$this->assertSame( array( $f['outsider'] ), bb_groups_get_non_member_ids( $f['group_id'], (string) $f['outsider'] ) );
	}

	public function test_empty_list_and_missing_group() {
		$f = $this->fixture();

		$this->assertSame( array(), bb_groups_get_non_member_ids( $f['group_id'], array() ) );
		$this->assertSame( array( $f['member'] ), bb_groups_get_non_member_ids( 0, array( $f['member'] ) ) );
		$this->assertSame( array( $f['member'] ), bb_groups_get_non_member_ids( $f['group_id'] + 1000, array( $f['member'] ) ) );
	}

	public function test_uses_one_query_for_the_whole_list() {
		global $wpdb;

		$f     = $this->fixture( 'members' );
		$users = self::factory()->user->create_many( 20 );
		foreach ( $users as $user_id ) {
			$this->add_user_to_group( $user_id, $f['group_id'] );
		}

		$before = $wpdb->num_queries;
		$this->assertSame( array(), bb_groups_get_non_member_ids( $f['group_id'], $users ) );
		$this->assertSame( 1, $wpdb->num_queries - $before );
	}

	/**
	 * Data: setting x role x whether they may send.
	 *
	 * @return array
	 */
	public function data_sender() {
		return array(
			'admins: organizer'   => array( 'admins', 'organizer', true ),
			'admins: moderator'   => array( 'admins', 'moderator', false ),
			'admins: member'      => array( 'admins', 'member', false ),
			'mods: moderator'     => array( 'mods', 'moderator', true ),
			'mods: member'        => array( 'mods', 'member', false ),
			'members: member'     => array( 'members', 'member', true ),
			'members: banned'     => array( 'members', 'banned', false ),
			'members: pending'    => array( 'members', 'pending', false ),
			'members: outsider'   => array( 'members', 'outsider', false ),
			'admins: site admin'  => array( 'admins', 'admin', true ),
		);
	}

	/**
	 * The per-user sender rule gives the expected answer with nobody logged in, and agrees with
	 * groups_can_user_manage_messages() for the logged-in user.
	 *
	 * @dataProvider data_sender
	 *
	 * @param string $setting  Message status.
	 * @param string $role     Fixture key of the sender.
	 * @param bool   $expected Whether they may send.
	 */
	public function test_sender_predicate( $setting, $role, $expected ) {
		$f = $this->fixture( $setting );

		self::set_current_user( 0 );
		$this->assertSame( $expected, bb_groups_user_can_send_message( $f[ $role ], $f['group_id'] ), 'No session.' );

		self::set_current_user( $f[ $role ] );
		$this->assertSame( $expected, (bool) groups_can_user_manage_messages( $f[ $role ], $f['group_id'] ), 'Logged-in rule.' );
	}
}
