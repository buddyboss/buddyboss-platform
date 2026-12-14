<?php
/**
 * The members directory opens on the Followers or Following list a `?bb-rl-scope=` link names.
 *
 * Email and widget links name the list in the query string so it works when the list is
 * rendered on page load (Page Requests set to 1) and after a login redirect, where a URL hash
 * is lost.
 *
 * @group members
 * @group follow
 */
class BB_Tests_Members_Directory_Url_Scope extends BP_UnitTestCase {

	/**
	 * Follow setting before the test.
	 *
	 * @var mixed
	 */
	protected $follow_option;

	public function set_up() {
		parent::set_up();

		if ( ! bp_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'Activity component is required.' );
		}

		$this->follow_option = get_option( '_bp_enable_activity_follow' );
		update_option( '_bp_enable_activity_follow', 1 );
	}

	public function tear_down() {
		unset( $_GET['bb-rl-scope'] );
		update_option( '_bp_enable_activity_follow', $this->follow_option );

		parent::tear_down();
	}

	/**
	 * A member with two followers who follows one member, on the members directory.
	 *
	 * @return array
	 */
	protected function fixture() {
		$member    = self::factory()->user->create();
		$followers = self::factory()->user->create_many( 2 );
		$leader    = self::factory()->user->create();

		foreach ( $followers as $follower ) {
			bp_start_following(
				array(
					'leader_id'   => $member,
					'follower_id' => $follower,
				)
			);
		}
		bp_start_following(
			array(
				'leader_id'   => $leader,
				'follower_id' => $member,
			)
		);

		$this->open_directory_as( $member );

		return compact( 'member', 'followers', 'leader' );
	}

	/**
	 * Put the request on the members directory for a member.
	 *
	 * The request is set up in place rather than with go_to(): a second go_to() in the same
	 * test process registers the member suspension SQL filters again, and the doubled join
	 * breaks the follow count query.
	 *
	 * @param int $user_id Member, or 0 for a visitor.
	 */
	protected function open_directory_as( $user_id ) {
		self::set_current_user( $user_id );

		$bp                    = buddypress();
		$bp->current_component = $bp->members->id;
		$bp->current_action    = '';
		$bp->displayed_user    = new stdClass();
		$this->assertTrue( bp_is_members_directory() );

		// The follow counts are kept on the logged-in member for the request.
		unset( $bp->loggedin_user->total_follow_counts );
	}

	/**
	 * The members loop arguments as the directory reads them on page load.
	 *
	 * @return array
	 */
	protected function loop_args() {
		return bp_parse_args( bp_ajax_querystring( 'members' ) );
	}

	public function test_followers_link_limits_the_list_to_followers() {
		$f = $this->fixture();

		$_GET['bb-rl-scope'] = 'followers';
		$args                = $this->loop_args();

		$this->assertSame( 'followers', $args['scope'] );
		$this->assertEqualSets( $f['followers'], wp_parse_id_list( $args['include'] ) );
	}

	public function test_following_link_limits_the_list_to_followed_members() {
		$f = $this->fixture();

		$_GET['bb-rl-scope'] = 'following';
		$args                = $this->loop_args();

		$this->assertSame( 'following', $args['scope'] );
		$this->assertEqualSets( array( $f['leader'] ), wp_parse_id_list( $args['include'] ) );
	}

	public function test_followers_link_selects_the_followers_tab() {
		$this->fixture();

		$_GET['bb-rl-scope'] = 'followers';
		$nav                 = bp_nouveau_get_members_directory_nav_items();

		$this->assertSame( array( 'selected' ), $nav['followers']['li_class'] );
		$this->assertSame( array(), $nav['all']['li_class'] );
	}

	public function test_other_values_and_no_value_leave_the_list_alone() {
		$this->fixture();

		$without = $this->loop_args();
		$this->assertArrayNotHasKey( 'include', $without );

		foreach ( array( 'all', 'personal', 'followers"><script>', 'FOLLOWERS ' ) as $value ) {
			$_GET['bb-rl-scope'] = $value;
			$this->assertSame( $without, $this->loop_args(), "bb-rl-scope={$value}" );
		}

		$_GET['bb-rl-scope'] = 'all';
		$nav                 = bp_nouveau_get_members_directory_nav_items();
		$this->assertSame( array( 'selected' ), $nav['all']['li_class'] );
	}

	public function test_no_scope_without_a_matching_tab() {
		$this->open_directory_as( self::factory()->user->create() );

		// No followers: the directory has no Followers tab, so the list stays All Members.
		$_GET['bb-rl-scope'] = 'followers';
		$this->assertSame( '', bb_nouveau_members_directory_get_url_scope() );
		$this->assertArrayNotHasKey( 'include', $this->loop_args() );
	}

	public function test_logged_out_visitor_gets_no_scope() {
		$this->fixture();
		self::set_current_user( 0 );

		$_GET['bb-rl-scope'] = 'followers';
		$this->assertSame( '', bb_nouveau_members_directory_get_url_scope() );
	}
}
