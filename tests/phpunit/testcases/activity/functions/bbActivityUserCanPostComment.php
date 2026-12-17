<?php

/**
 * PROD-10276: only members may comment on a group's activity, whichever path the comment comes from.
 *
 * Everyone can read the comments on a public group's posts, and only members get the comment
 * form. bp_activity_new_comment() applies the same rule on the server, through
 * bb_activity_user_can_post_comment(), for the user making the comment.
 *
 * @group activity
 * @group bp_activity_new_comment
 * @group bb_activity_user_can_post_comment
 */
class BP_Tests_Activity_Functions_BbActivityUserCanPostComment extends BP_UnitTestCase {

	protected $author;
	protected $member;
	protected $stranger;
	protected $moderator;
	protected $group_id;
	protected $root;
	protected $comment;

	public function set_up() {
		parent::set_up();

		$this->author   = self::factory()->user->create();
		$this->member   = self::factory()->user->create();
		$this->stranger = self::factory()->user->create();

		// An administrator has bp_moderate and is not a member of the group.
		$this->moderator = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$this->group_id = self::factory()->group->create(
			array(
				'creator_id' => $this->author,
				'status'     => 'public',
			)
		);
		self::add_user_to_group( $this->member, $this->group_id );

		$this->root = self::factory()->activity->create(
			array(
				'component' => buddypress()->groups->id,
				'type'      => 'activity_update',
				'user_id'   => $this->author,
				'item_id'   => $this->group_id,
				'content'   => 'public group post',
			)
		);

		$this->comment = bp_activity_new_comment(
			array(
				'user_id'     => $this->author,
				'activity_id' => $this->root,
				'content'     => 'public group comment',
			)
		);
	}

	public function tear_down() {
		unset( buddypress()->activity->errors['new_comment'] );
		bp_delete_option( '_bb_enable_activity_comment_edit' );

		parent::tear_down();
	}

	/**
	 * Post a comment as a user, or a reply when a parent comment is given.
	 *
	 * @return int|WP_Error Comment ID, or the refusal.
	 */
	protected function comment_as( $user_id, $activity_id, $parent_id = 0 ) {
		self::set_current_user( $user_id );

		return bp_activity_new_comment(
			array(
				'user_id'     => $user_id,
				'activity_id' => $activity_id,
				'parent_id'   => $parent_id ? $parent_id : $activity_id,
				'content'     => 'new comment',
				'error_type'  => 'wp_error',
			)
		);
	}

	/**
	 * Count the comments a user has in the thread of a post.
	 *
	 * @return int
	 */
	protected function comment_count( $user_id, $root_id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}bp_activity WHERE type = 'activity_comment' AND user_id = %d AND item_id = %d", $user_id, $root_id ) );
	}

	/**
	 * Create the hidden sub-activity a photo of a multi-item post or comment gets.
	 *
	 * @return int Sub-activity ID.
	 */
	protected function create_photo_activity( $parent_id ) {
		$parent = new BP_Activity_Activity( $parent_id );

		// Same arguments as bp_media_add_handler(): a group post's photo is a group activity, a comment's is not.
		return self::factory()->activity->create(
			array(
				'component'         => 'groups' === $parent->component ? buddypress()->groups->id : buddypress()->activity->id,
				'type'              => 'activity_update',
				'user_id'           => $this->author,
				'item_id'           => 'groups' === $parent->component ? $parent->item_id : 0,
				'secondary_item_id' => $parent_id,
				'privacy'           => 'media',
				'hide_sitewide'     => true,
			)
		);
	}

	/**
	 * Allow every comment; hooked after the Groups rule.
	 *
	 * @return bool
	 */
	public function allow_every_comment() {
		return true;
	}

	public function test_non_member_cannot_comment_on_a_public_group_post() {
		$result = $this->comment_as( $this->stranger, $this->root );

		$this->assertWPError( $result );
		$this->assertSame( 'bp_activity_comment_not_allowed', $result->get_error_code() );
		$this->assertSame( 0, $this->comment_count( $this->stranger, $this->root ), 'Nothing is saved.' );
	}

	public function test_non_member_cannot_reply_to_a_comment_on_a_public_group_post() {
		$result = $this->comment_as( $this->stranger, $this->root, $this->comment );

		$this->assertWPError( $result );
		$this->assertSame( 'bp_activity_comment_not_allowed', $result->get_error_code() );
		$this->assertSame( 0, $this->comment_count( $this->stranger, $this->root ), 'Nothing is saved.' );
	}

	public function test_banned_member_cannot_comment_on_a_public_group_post() {
		$banned = new BP_Groups_Member( $this->member, $this->group_id );
		$banned->ban();

		$this->assertWPError( $this->comment_as( $this->member, $this->root ) );
		$this->assertWPError( $this->comment_as( $this->member, $this->root, $this->comment ) );
	}

	public function test_member_can_comment_and_reply_on_a_public_group_post() {
		$this->assertIsInt( $this->comment_as( $this->member, $this->root ) );
		$this->assertIsInt( $this->comment_as( $this->member, $this->root, $this->comment ) );
	}

	public function test_site_moderator_who_is_not_a_member_can_comment_and_reply() {
		$this->assertIsInt( $this->comment_as( $this->moderator, $this->root ) );
		$this->assertIsInt( $this->comment_as( $this->moderator, $this->root, $this->comment ) );
	}

	public function test_the_user_making_the_comment_is_checked_not_the_logged_in_user() {
		// An administrator cannot post as a non-member.
		self::set_current_user( $this->moderator );
		$result = bp_activity_new_comment(
			array(
				'user_id'     => $this->stranger,
				'activity_id' => $this->root,
				'content'     => 'posted for a non-member',
				'error_type'  => 'wp_error',
			)
		);
		$this->assertWPError( $result );

		// A non-member who is logged in does not stop a comment made for a member.
		self::set_current_user( $this->stranger );
		$result = bp_activity_new_comment(
			array(
				'user_id'     => $this->member,
				'activity_id' => $this->root,
				'content'     => 'posted for a member',
				'error_type'  => 'wp_error',
			)
		);
		$this->assertIsInt( $result );
	}

	public function test_member_who_left_the_group_can_still_edit_their_comment() {
		bp_update_option( '_bb_enable_activity_comment_edit', 1 );

		$comment_id = $this->comment_as( $this->member, $this->root );
		$this->assertIsInt( $comment_id );

		groups_leave_group( $this->group_id, $this->member );

		$edited = bp_activity_new_comment(
			array(
				'id'          => $comment_id,
				'user_id'     => $this->member,
				'activity_id' => $this->root,
				'content'     => 'edited after leaving',
				'error_type'  => 'wp_error',
			)
		);

		$this->assertSame( $comment_id, $edited, 'Editing is not a new comment.' );
		$this->assertSame( 'edited after leaving', ( new BP_Activity_Activity( $comment_id ) )->content );
		$this->assertWPError( $this->comment_as( $this->member, $this->root ), 'A new comment is refused.' );
	}

	public function test_refusal_is_recorded_for_callers_that_ask_for_a_boolean() {
		self::set_current_user( $this->stranger );

		// The AJAX handler and the no-JS form use the default 'bool' error type.
		$result = bp_activity_new_comment(
			array(
				'user_id'     => $this->stranger,
				'activity_id' => $this->root,
				'content'     => 'from the comment form',
			)
		);

		$this->assertFalse( $result );
		$this->assertWPError( buddypress()->activity->errors['new_comment'] );
		$this->assertSame( 'bp_activity_comment_not_allowed', buddypress()->activity->errors['new_comment']->get_error_code() );
	}

	public function test_photo_of_a_group_post_follows_the_group_rule() {
		$photo = $this->create_photo_activity( $this->root );

		$this->assertWPError( $this->comment_as( $this->stranger, $photo ) );
		$this->assertIsInt( $this->comment_as( $this->member, $photo ) );
	}

	public function test_photo_of_a_group_comment_follows_the_group_rule() {
		$photo = $this->create_photo_activity( $this->comment );

		// The photo's own activity is not a group one; the comment it belongs to leads to the group post.
		$this->assertSame( buddypress()->activity->id, ( new BP_Activity_Activity( $photo ) )->component );
		$this->assertWPError( $this->comment_as( $this->stranger, $photo ) );
		$this->assertIsInt( $this->comment_as( $this->member, $photo ) );
	}

	public function test_comments_on_posts_outside_groups_are_not_affected() {
		$profile_post = self::factory()->activity->create( array( 'user_id' => $this->author ) );

		$this->assertIsInt( $this->comment_as( $this->stranger, $profile_post ) );
	}

	public function test_filter_can_allow_a_comment_the_group_rule_refuses() {
		add_filter( 'bb_activity_user_can_post_comment', array( $this, 'allow_every_comment' ), 20 );
		$result = $this->comment_as( $this->stranger, $this->root );
		remove_filter( 'bb_activity_user_can_post_comment', array( $this, 'allow_every_comment' ), 20 );

		$this->assertIsInt( $result );
	}

	public function test_check_accepts_an_id_an_object_or_an_activity_row() {
		$row = bp_activity_get_specific( array( 'activity_ids' => array( $this->root ) ) );
		$row = $row['activities'][0];

		$this->assertFalse( bb_activity_user_can_post_comment( $this->root, $this->stranger ) );
		$this->assertFalse( bb_activity_user_can_post_comment( new BP_Activity_Activity( $this->root ), $this->stranger ) );
		$this->assertFalse( bb_activity_user_can_post_comment( $row, $this->stranger ) );
		$this->assertTrue( bb_activity_user_can_post_comment( $row, $this->member ) );
	}

	public function test_check_refuses_a_missing_activity_or_a_logged_out_user() {
		self::set_current_user( 0 );

		$this->assertFalse( bb_activity_user_can_post_comment( $this->root ), 'No user.' );
		$this->assertFalse( bb_activity_user_can_post_comment( PHP_INT_MAX, $this->member ), 'No activity.' );
	}
}
