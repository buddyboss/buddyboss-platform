<?php
/**
 * Viewing existing comments on a group post without being a member of the group (PROD-10276).
 *
 * @group activity
 * @group activity_comments_view
 */
class BP_Tests_Activity_Comments_View extends BP_UnitTestCase {

	private $organizer;
	private $member;
	private $outsider;
	private $moderator;

	public function set_up() {
		parent::set_up();

		$this->organizer = self::factory()->user->create();
		$this->member    = self::factory()->user->create();
		$this->outsider  = self::factory()->user->create();

		// An administrator has bp_moderate, which the group membership rule lets through.
		$this->moderator = self::factory()->user->create( array( 'role' => 'administrator' ) );
	}

	public function tear_down() {
		global $activities_template;
		$activities_template = null;

		parent::tear_down();
	}

	/**
	 * Create a group with one member besides its organizer.
	 *
	 * @return int Group ID.
	 */
	private function create_group( $status = 'public' ) {
		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $this->organizer,
				'status'     => $status,
			)
		);
		self::add_user_to_group( $this->member, $group_id );

		return $group_id;
	}

	/**
	 * Create an activity in the group, hidden site-wide unless the group is public.
	 *
	 * @return int Activity ID.
	 */
	private function create_group_post( $group_id, $type = 'activity_update' ) {
		return self::factory()->activity->create(
			array(
				'component'     => buddypress()->groups->id,
				'type'          => $type,
				'user_id'       => $this->organizer,
				'item_id'       => $group_id,
				'content'       => 'PROD10276-POST',
				'hide_sitewide' => 'public' !== groups_get_group( $group_id )->status,
			)
		);
	}

	/**
	 * Post a comment on the activity as the organizer, or a reply when a parent comment is given.
	 *
	 * @return int Comment ID.
	 */
	private function create_comment( $activity_id, $parent_id = 0 ) {
		$comment_id = bp_activity_new_comment(
			array(
				'activity_id' => $activity_id,
				'parent_id'   => $parent_id ? $parent_id : $activity_id,
				'user_id'     => $this->organizer,
				'content'     => $parent_id ? 'PROD10276-REPLY' : 'PROD10276-COMMENT',
			)
		);
		$this->assertNotEmpty( $comment_id );

		return (int) $comment_id;
	}

	/**
	 * Put the activity in the loop for a viewer, the way the activity templates see it.
	 *
	 * @return bool False when the viewer's activity query does not return the activity.
	 */
	private function start_loop( $activity_id, $user_id ) {
		global $activities_template;

		self::set_current_user( $user_id );
		$activities_template = null;

		$has_activities = bp_has_activities(
			array(
				'include'          => $activity_id,
				'display_comments' => 'threaded',
			)
		);
		if ( $has_activities ) {
			bp_the_activity();
		}

		return $has_activities;
	}

	/**
	 * Put the activity in the loop for a viewer without running the activity query.
	 */
	private function force_loop( $activity_id, $user_id ) {
		global $activities_template;

		self::set_current_user( $user_id );

		$activities_template              = new stdClass();
		$activities_template->in_the_loop = true;
		$activities_template->activity    = new BP_Activity_Activity( $activity_id );
	}

	/**
	 * Render the activity entry template for a viewer.
	 *
	 * @return string Entry HTML.
	 */
	private function render_entry( $activity_id, $user_id ) {
		$this->assertTrue( $this->start_loop( $activity_id, $user_id ) );

		ob_start();
		bp_get_template_part( 'activity/entry' );

		return ob_get_clean();
	}

	/**
	 * Throw while a view check is running; hooked to 'bp_activity_can_comment' after the group rule.
	 *
	 * @param bool $can_comment Whether a comment can be made on the activity.
	 * @return bool
	 */
	public function throw_during_view_check( $can_comment ) {
		if ( bb_activity_is_comments_view_check() ) {
			throw new RuntimeException( 'PROD-10276 view check' );
		}

		return $can_comment;
	}

	public function test_non_member_can_view_but_not_post_comments_on_a_public_group_post() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );

		$this->assertFalse( bp_activity_can_comment(), 'Posting a comment stays members-only.' );
		$this->assertTrue( bb_activity_can_view_comments(), 'Existing comments are shown to a non-member.' );

		// The view check must not leak into the next check for posting.
		$this->assertFalse( bb_activity_is_comments_view_check() );
		$this->assertFalse( bp_activity_can_comment(), 'Posting is still refused after a view check.' );
	}

	public function test_member_moderator_and_visitor_are_unchanged_on_a_public_group_post() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		// User 0 is a logged-out visitor, for whom the group rule has never applied.
		foreach ( array( $this->member, $this->moderator, 0 ) as $viewer ) {
			$this->assertTrue( $this->start_loop( $a, $viewer ) );

			$this->assertTrue( bp_activity_can_comment(), "viewer $viewer" );
			$this->assertTrue( bb_activity_can_view_comments(), "viewer $viewer" );
		}
	}

	public function test_private_and_hidden_group_posts_stay_closed_to_non_members() {
		foreach ( array( 'private', 'hidden' ) as $status ) {
			$g = $this->create_group( $status );
			$a = $this->create_group_post( $g );
			$c = $this->create_comment( $a );

			// Put the post in the loop directly: this checks the rule itself, whatever query runs before the template.
			$this->force_loop( $a, $this->outsider );
			$this->assertFalse( bp_activity_can_comment(), "$status: a non-member cannot comment." );
			$this->assertFalse( bb_activity_can_view_comments(), "$status: comments stay hidden from a non-member." );
			$this->assertFalse( bb_activity_can_view_comment_replies( new BP_Activity_Activity( $c ) ), "$status: replies stay hidden from a non-member." );

			$this->force_loop( $a, $this->member );
			$this->assertTrue( bp_activity_can_comment(), "$status: a member can still comment." );
			$this->assertTrue( bb_activity_can_view_comments(), "$status: a member can still view comments." );
		}
	}

	public function test_banned_member_views_a_public_group_post_like_a_visitor() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		$banned = new BP_Groups_Member( $this->member, $g );
		$banned->ban();

		$this->assertTrue( $this->start_loop( $a, $this->member ) );

		$this->assertFalse( bp_activity_can_comment(), 'A banned member cannot comment.' );
		$this->assertTrue( bb_activity_can_view_comments(), 'A banned member still sees what a visitor sees.' );
	}

	public function test_non_member_can_view_replies_but_not_reply() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$c = $this->create_comment( $a );
		$this->create_comment( $a, $c );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );
		$comment = new BP_Activity_Activity( $c );

		$this->assertFalse( bp_activity_can_comment_reply( $comment ), 'Replying stays members-only.' );
		$this->assertTrue( bb_activity_can_view_comment_replies( $comment ), 'Existing replies are shown to a non-member.' );
	}

	public function test_rules_other_than_group_membership_are_not_lifted() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g, 'bbp_topic_create' );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );

		// Comments are off for forum discussion activities, whoever is looking.
		$this->assertFalse( bb_activity_can_view_comments() );
	}

	public function test_view_result_is_filterable() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );

		add_filter( 'bb_activity_can_view_comments', '__return_false' );
		$can_view = bb_activity_can_view_comments();
		remove_filter( 'bb_activity_can_view_comments', '__return_false' );

		$this->assertFalse( $can_view );
		$this->assertTrue( bb_activity_can_view_comments(), 'The default result is back once the filter is removed.' );
	}

	public function test_view_check_state_is_reset_when_a_callback_throws() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );

		$message = '';
		add_filter( 'bp_activity_can_comment', array( $this, 'throw_during_view_check' ), 100 );
		try {
			bb_activity_can_view_comments();
		} catch ( RuntimeException $e ) {
			$message = $e->getMessage();
		}
		remove_filter( 'bp_activity_can_comment', array( $this, 'throw_during_view_check' ), 100 );

		$this->assertSame( 'PROD-10276 view check', $message, 'The callback threw during the view check.' );
		$this->assertFalse( bb_activity_is_comments_view_check(), 'The state is reset after an exception.' );
		$this->assertFalse( bp_activity_can_comment(), 'Posting is still refused afterwards.' );
	}

	public function test_entry_shows_comments_without_a_form_to_a_non_member() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$this->create_comment( $a );

		$outsider = $this->render_entry( $a, $this->outsider );
		$this->assertStringContainsString( 'PROD10276-COMMENT', $outsider, 'A non-member sees the comment.' );
		$this->assertStringContainsString( 'has-comments', $outsider );
		$this->assertStringNotContainsString( 'ac-form', $outsider, 'A non-member gets no comment form.' );
		$this->assertStringNotContainsString( 'acomment-reply', $outsider, 'A non-member gets no Comment or Reply button.' );

		$member = $this->render_entry( $a, $this->member );
		$this->assertStringContainsString( 'PROD10276-COMMENT', $member );
		$this->assertStringContainsString( 'ac-form', $member, 'A member keeps the comment form.' );
		$this->assertStringContainsString( 'acomment-reply', $member, 'A member keeps the Comment and Reply buttons.' );

		$visitor = $this->render_entry( $a, 0 );
		$this->assertStringContainsString( 'PROD10276-COMMENT', $visitor, 'A logged-out visitor sees the comment, as before.' );
		$this->assertStringNotContainsString( 'ac-form', $visitor );
	}

	public function test_activity_state_shows_the_comment_count_to_a_non_member() {
		$g = $this->create_group();
		$a = $this->create_group_post( $g );
		$c = $this->create_comment( $a );
		$this->create_comment( $a, $c );

		$this->assertTrue( $this->start_loop( $a, $this->outsider ) );

		ob_start();
		bp_nouveau_activity_state();
		$state = ob_get_clean();

		$this->assertStringContainsString( 'activity-state-comments', $state );
		$this->assertStringContainsString( '2 Comments', $state );
	}
}
