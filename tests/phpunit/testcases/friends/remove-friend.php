<?php
/**
 * Tests for friends_remove_friend() when no friendship can be resolved for the pair.
 *
 * @group friends
 * @group activity
 * @group moderation
 */
class BP_Tests_Friends_Remove_Friend extends BP_UnitTestCase {

	/**
	 * Friendship IDs received by the delete hooks.
	 *
	 * @var array
	 */
	protected $hook_calls = array();

	/**
	 * Current user before the test.
	 *
	 * @var int
	 */
	protected $old_user = 0;

	public function setUp(): void {
		parent::setUp();

		$this->old_user   = get_current_user_id();
		$this->hook_calls = array();

		// Member blocking is what hides a pair from the friendship lookup.
		update_option( 'bpm_blocking_member_blocking', 1 );
	}

	public function tearDown(): void {
		remove_action( 'friends_before_friendship_delete', array( $this, 'record_before_delete' ) );
		remove_action( 'friends_friendship_deleted', array( $this, 'record_deleted' ) );
		remove_action( 'friends_friendship_post_delete', array( $this, 'record_post_delete' ) );

		$this->set_current_user( $this->old_user );

		parent::tearDown();
	}

	public function record_before_delete( $friendship_id ) {
		$this->hook_calls['friends_before_friendship_delete'][] = $friendship_id;
	}

	public function record_deleted( $friendship_id ) {
		$this->hook_calls['friends_friendship_deleted'][] = $friendship_id;
	}

	public function record_post_delete() {
		$this->hook_calls['friends_friendship_post_delete'][] = true;
	}

	/**
	 * Listen to the three hooks friends_remove_friend() fires.
	 */
	protected function listen_to_delete_hooks() {
		add_action( 'friends_before_friendship_delete', array( $this, 'record_before_delete' ) );
		add_action( 'friends_friendship_deleted', array( $this, 'record_deleted' ) );
		add_action( 'friends_friendship_post_delete', array( $this, 'record_post_delete' ) );
	}

	/**
	 * Connect two members and return the friendship ID.
	 *
	 * @param int $initiator Initiator user ID.
	 * @param int $friend    Friend user ID.
	 *
	 * @return int
	 */
	protected function connect( $initiator, $friend ) {
		friends_add_friend( $initiator, $friend );
		$friendship_id = friends_get_friendship_id( $initiator, $friend );

		$this->set_current_user( $friend );
		friends_accept_friendship( $friendship_id );
		$this->set_current_user( $this->old_user );

		return (int) $friendship_id;
	}

	/**
	 * ID of the friendship_created activity of a friendship, 0 when there is none.
	 *
	 * @param int $friendship_id Friendship ID.
	 *
	 * @return int
	 */
	protected function connection_activity_id( $friendship_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . buddypress()->activity->table_name . ' WHERE component = %s AND type = %s AND item_id = %d',
				buddypress()->friends->id,
				'friendship_created',
				$friendship_id
			)
		);
	}

	/**
	 * Number of friendship_created activities on the site.
	 *
	 * @return int
	 */
	protected function connection_activity_count() {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . buddypress()->activity->table_name . ' WHERE component = %s AND type = %s',
				buddypress()->friends->id,
				'friendship_created'
			)
		);
	}

	/**
	 * Whether a row exists in the friends table.
	 *
	 * @param int $friendship_id Friendship ID.
	 *
	 * @return bool
	 */
	protected function friendship_row_exists( $friendship_id ) {
		global $wpdb;

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . buddypress()->friends->table_name . ' WHERE id = %d',
				$friendship_id
			)
		);
	}

	/**
	 * Number of comments stored under an activity.
	 *
	 * @param int $activity_id Activity ID.
	 *
	 * @return int
	 */
	protected function comment_count( $activity_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . buddypress()->activity->table_name . ' WHERE type = %s AND item_id = %d',
				'activity_comment',
				$activity_id
			)
		);
	}

	/**
	 * Block $blocked as $blocker.
	 *
	 * @param int $blocker Blocking member.
	 * @param int $blocked Blocked member.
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

		$this->assertNotEmpty( $moderation->id, 'The fixture block must be saved.' );
	}

	/**
	 * A blocked pair is hidden from the friendship lookup. Removing it must not touch any other
	 * pair's connection activity, its comments or its meta.
	 *
	 * @ticket PROD-11081
	 */
	public function test_remove_friend_of_blocked_pair_keeps_other_connection_activities() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$ab = $this->connect( $a, $b );
		$cd = $this->connect( $c, $d );

		$ab_activity = $this->connection_activity_id( $ab );
		$cd_activity = $this->connection_activity_id( $cd );
		$this->assertNotEmpty( $ab_activity );
		$this->assertNotEmpty( $cd_activity );

		bp_activity_update_meta( $cd_activity, 'prod_11081_meta', 'keep' );
		bp_activity_new_comment(
			array(
				'activity_id' => $cd_activity,
				'user_id'     => $c,
				'content'     => 'Congrats',
			)
		);
		$this->assertSame( 1, $this->comment_count( $cd_activity ) );

		$this->block( $a, $b );
		$this->assertEmpty( BP_Friends_Friendship::get_friendship_id( $a, $b ), 'Fixture: the blocked pair must not resolve.' );

		$this->listen_to_delete_hooks();

		$this->assertFalse( friends_remove_friend( $a, $b ) );

		$this->assertSame( $cd_activity, $this->connection_activity_id( $cd ), 'The other pair keeps its connection activity.' );
		$this->assertSame( 'keep', bp_activity_get_meta( $cd_activity, 'prod_11081_meta', true ), 'The other pair keeps its activity meta.' );
		$this->assertSame( 1, $this->comment_count( $cd_activity ), 'The other pair keeps the comments on its activity.' );
		$this->assertSame( $ab_activity, $this->connection_activity_id( $ab ) );
		$this->assertSame( 2, $this->connection_activity_count() );
		$this->assertTrue( $this->friendship_row_exists( $ab ) );
		$this->assertTrue( $this->friendship_row_exists( $cd ) );
		$this->assertSame( array(), $this->hook_calls, 'No delete hook fires without a friendship.' );
	}

	/**
	 * The same holds when the other member did the blocking.
	 *
	 * @ticket PROD-11081
	 */
	public function test_remove_friend_of_pair_blocked_by_the_other_member_keeps_other_connection_activities() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$ab = $this->connect( $a, $b );
		$cd = $this->connect( $c, $d );

		$this->block( $b, $a );
		$this->set_current_user( $a );

		$this->assertFalse( friends_remove_friend( $a, $b ) );

		$this->assertSame( 2, $this->connection_activity_count() );
		$this->assertNotEmpty( $this->connection_activity_id( $cd ) );
		$this->assertTrue( $this->friendship_row_exists( $ab ) );
	}

	/**
	 * Neither delete hook fires with an empty friendship ID.
	 *
	 * @ticket PROD-11081
	 */
	public function test_delete_hooks_do_not_fire_for_members_who_are_not_connected() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();

		$this->listen_to_delete_hooks();

		$this->assertFalse( friends_remove_friend( $a, $b ) );
		$this->assertSame( array(), $this->hook_calls );
	}

	/**
	 * Members who are not connected: nothing is deleted.
	 *
	 * @ticket PROD-11081
	 */
	public function test_remove_friend_of_members_who_are_not_connected_deletes_nothing() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$cd = $this->connect( $c, $d );

		$this->assertFalse( friends_remove_friend( $a, $b ) );

		$this->assertNotEmpty( $this->connection_activity_id( $cd ) );
		$this->assertSame( 1, $this->connection_activity_count() );
		$this->assertTrue( $this->friendship_row_exists( $cd ) );
		$this->assertSame( 1, (int) friends_get_total_friend_count( $c ) );
		$this->assertSame( 1, (int) friends_get_total_friend_count( $d ) );
		$this->assertSame( 0, (int) friends_get_total_friend_count( $a ) );
		$this->assertSame( 0, (int) friends_get_total_friend_count( $b ) );
	}

	/**
	 * The activity listener called directly with an empty ID deletes nothing.
	 *
	 * @ticket PROD-11081
	 * @dataProvider data_empty_friendship_ids
	 *
	 * @param mixed $empty_id Empty friendship ID.
	 */
	public function test_activity_listener_ignores_an_empty_friendship_id( $empty_id ) {
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$cd = $this->connect( $c, $d );

		bp_friends_delete_activity_on_friendship_delete( $empty_id );

		$this->assertNotEmpty( $this->connection_activity_id( $cd ) );
		$this->assertSame( 1, $this->connection_activity_count() );
	}

	public function data_empty_friendship_ids() {
		return array(
			'zero'         => array( 0 ),
			'null'         => array( null ),
			'empty string' => array( '' ),
			'false'        => array( false ),
		);
	}

	/**
	 * The listener still deletes the activity of the friendship it is given.
	 *
	 * @ticket PROD-11081
	 */
	public function test_activity_listener_deletes_the_activity_of_the_given_friendship() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$ab = $this->connect( $a, $b );
		$cd = $this->connect( $c, $d );

		bp_friends_delete_activity_on_friendship_delete( $ab );

		$this->assertSame( 0, $this->connection_activity_id( $ab ) );
		$this->assertNotEmpty( $this->connection_activity_id( $cd ) );
	}

	/**
	 * A normal un-friend removes its own row and activity, lowers both counts and fires the hooks
	 * with the friendship ID.
	 *
	 * @ticket PROD-11081
	 */
	public function test_remove_friend_of_connected_members_removes_only_their_connection() {
		$a = self::factory()->user->create();
		$b = self::factory()->user->create();
		$c = self::factory()->user->create();
		$d = self::factory()->user->create();

		$ab = $this->connect( $a, $b );
		$ac = $this->connect( $a, $c );
		$cd = $this->connect( $c, $d );

		$this->assertSame( 2, (int) friends_get_total_friend_count( $a ) );
		$this->assertSame( 1, (int) friends_get_total_friend_count( $b ) );

		$this->listen_to_delete_hooks();

		$this->assertTrue( friends_remove_friend( $a, $b ) );

		$this->assertFalse( $this->friendship_row_exists( $ab ) );
		$this->assertSame( 0, $this->connection_activity_id( $ab ) );
		$this->assertTrue( $this->friendship_row_exists( $ac ) );
		$this->assertTrue( $this->friendship_row_exists( $cd ) );
		$this->assertNotEmpty( $this->connection_activity_id( $ac ) );
		$this->assertNotEmpty( $this->connection_activity_id( $cd ) );
		$this->assertSame( 2, $this->connection_activity_count() );
		$this->assertSame( 1, (int) friends_get_total_friend_count( $a ) );
		$this->assertSame( 0, (int) friends_get_total_friend_count( $b ) );
		$this->assertSame( 2, (int) friends_get_total_friend_count( $c ) );
		$this->assertSame( 1, (int) friends_get_total_friend_count( $d ) );
		$this->assertEquals(
			array(
				'friends_before_friendship_delete' => array( $ab ),
				'friends_friendship_deleted'       => array( $ab ),
				'friends_friendship_post_delete'   => array( true ),
			),
			$this->hook_calls
		);
	}
}
