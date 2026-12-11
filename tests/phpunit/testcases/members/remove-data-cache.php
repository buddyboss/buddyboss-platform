<?php
/**
 * @group members
 * @group cache
 */
class BP_Tests_Members_Remove_Data_Cache extends BP_UnitTestCase {

	/**
	 * Removing a member's data must not evict the whole object cache.
	 */
	public function test_bp_core_remove_data_does_not_flush_unrelated_cache() {
		$user_id = self::factory()->user->create();

		wp_cache_set( 'prod_9882_unrelated', 'warm', 'bp_tests' );
		wp_cache_set( 'bp_user_' . $user_id, 'cached', 'bp' );
		wp_cache_set( 'bp_total_member_count', 10, 'bp' );

		bboss_core_remove_data( $user_id );

		$this->assertSame( 'warm', wp_cache_get( 'prod_9882_unrelated', 'bp_tests' ) );
		$this->assertFalse( wp_cache_get( 'bp_user_' . $user_id, 'bp' ) );
		$this->assertFalse( wp_cache_get( 'bp_total_member_count', 'bp' ) );
	}

	/**
	 * Deleting a member must refresh the connection caches of the members on the
	 * other side of a pending request or a confirmed friendship, and the friend
	 * notification counts of the request recipients.
	 *
	 * @group friends
	 * @group bb_friends_clear_related_users_cache_on_remove_data
	 */
	public function test_friends_caches_of_other_members_are_cleared_when_member_is_deleted() {
		if ( ! bboss_is_active( 'friends' ) ) {
			$this->markTestSkipped( 'The Connections component is not active.' );
		}

		$deleted   = self::factory()->user->create();
		$recipient = self::factory()->user->create();
		$friend    = self::factory()->user->create();

		// Pending request from the deleted member, and a confirmed friendship.
		bboss_friends_add_friend( $deleted, $recipient );
		bboss_friends_add_friend( $deleted, $friend, true );

		// Prime the other members' caches.
		$this->assertSame( array( $deleted ), BBoss_Friends_Friendship::get_friendship_request_user_ids( $recipient ) );
		$this->assertCount( 1, BBoss_Friends_Friendship::get_friendship_ids_for_user( $recipient ) );
		$this->assertCount( 1, BBoss_Friends_Friendship::get_friendship_ids_for_user( $friend ) );
		$this->assertSame( 'awaiting_response', BBoss_Friends_Friendship::check_is_friend( $recipient, $deleted ) );

		$has_notifications = bboss_is_active( 'notifications' );
		if ( $has_notifications ) {
			$this->assertSame( 1, (int) bboss_notifications_get_unread_notification_count( $recipient ) );
		}

		$this->delete_member( $deleted );

		$this->assertEmpty( BBoss_Friends_Friendship::get_friendship_request_user_ids( $recipient ) );
		$this->assertEmpty( BBoss_Friends_Friendship::get_friendship_ids_for_user( $recipient ) );
		$this->assertEmpty( BBoss_Friends_Friendship::get_friendship_ids_for_user( $friend ) );
		$this->assertSame( 'not_friends', BBoss_Friends_Friendship::check_is_friend( $recipient, $deleted ) );

		if ( $has_notifications ) {
			$this->assertSame( 0, (int) bboss_notifications_get_unread_notification_count( $recipient ) );
		}
	}

	/**
	 * Marking a member as spam keeps the account, so the other members must not
	 * keep seeing a cached pending request from, or friendship with, the spammer.
	 *
	 * @group friends
	 * @group bb_friends_clear_related_users_cache_on_remove_data
	 */
	public function test_friends_caches_of_other_members_are_cleared_when_member_is_spammed() {
		if ( ! bboss_is_active( 'friends' ) ) {
			$this->markTestSkipped( 'The Connections component is not active.' );
		}

		$spammer   = self::factory()->user->create();
		$recipient = self::factory()->user->create();

		bboss_friends_add_friend( $spammer, $recipient );

		$this->assertSame( array( $spammer ), BBoss_Friends_Friendship::get_friendship_request_user_ids( $recipient ) );
		$this->assertSame( 'pending', BBoss_Friends_Friendship::check_is_friend( $spammer, $recipient ) );

		do_action( 'bp_make_spam_user', $spammer );

		$this->assertEmpty( BBoss_Friends_Friendship::get_friendship_request_user_ids( $recipient ) );
		$this->assertSame( 'not_friends', BBoss_Friends_Friendship::check_is_friend( $spammer, $recipient ) );
	}

	/**
	 * Deleting a member must refresh the follower/following counts and lists of
	 * the members they followed and the members who followed them.
	 *
	 * @group activity
	 * @group bb_activity_follow_clear_related_users_cache_on_remove_data
	 */
	public function test_follow_caches_of_other_members_are_cleared_when_member_is_deleted() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$deleted  = self::factory()->user->create();
		$leader   = self::factory()->user->create();
		$follower = self::factory()->user->create();

		bboss_start_following(
			array(
				'leader_id'   => $leader,
				'follower_id' => $deleted,
			)
		);
		bboss_start_following(
			array(
				'leader_id'   => $deleted,
				'follower_id' => $follower,
			)
		);

		// Prime the other members' caches.
		$leader_counts   = BBoss_Activity_Follow::get_counts( $leader );
		$follower_counts = BBoss_Activity_Follow::get_counts( $follower );
		$this->assertSame( 1, $leader_counts['followers'] );
		$this->assertSame( 1, $follower_counts['following'] );
		$this->assertSame( array( $deleted ), array_map( 'intval', BBoss_Activity_Follow::get_followers( $leader ) ) );
		$this->assertSame( array( $deleted ), array_map( 'intval', BBoss_Activity_Follow::get_following( $follower ) ) );

		$this->delete_member( $deleted );

		$leader_counts   = BBoss_Activity_Follow::get_counts( $leader );
		$follower_counts = BBoss_Activity_Follow::get_counts( $follower );
		$this->assertSame( 0, $leader_counts['followers'] );
		$this->assertSame( 0, $follower_counts['following'] );
		$this->assertSame( array(), BBoss_Activity_Follow::get_followers( $leader ) );
		$this->assertSame( array(), BBoss_Activity_Follow::get_following( $follower ) );
	}

	/**
	 * Removing a member's blog data deletes their blog rows with a direct query,
	 * so the sitewide blog total and the member's own blog count must be refreshed.
	 *
	 * @group blogs
	 * @group bb_blogs_clear_cache_on_remove_data
	 */
	public function test_blog_counts_are_refreshed_after_member_blog_data_is_removed() {
		if ( ! is_multisite() || ! bboss_is_active( 'blogs' ) ) {
			$this->markTestSkipped( 'Blog tracking requires multisite and the Blogs component.' );
		}

		// The blog factory fires the deprecated `wpmu_new_blog` hook that BuddyBoss still listens to.
		if ( function_exists( 'wp_initialize_site' ) ) {
			$this->setExpectedDeprecated( 'wpmu_new_blog' );
		}

		$user_id = self::factory()->user->create();
		$blog_id = self::factory()->blog->create( array( 'meta' => array( 'public' => 1 ) ) );

		bboss_blogs_record_blog( $blog_id, $user_id );

		// Prime the counts.
		$total = (int) bboss_blogs_total_blogs();
		$this->assertGreaterThan( 0, $total );
		$this->assertSame( 1, (int) bboss_blogs_total_blogs_for_user( $user_id ) );

		bboss_blogs_remove_data( $user_id );

		$this->assertSame( $total - 1, (int) bboss_blogs_total_blogs() );
		$this->assertSame( 0, (int) bboss_blogs_total_blogs_for_user( $user_id ) );
	}

	/**
	 * Deleting a member must clear the cached comment trees of the activities the
	 * member commented on, and leave the trees of other activities alone.
	 *
	 * @group activity
	 * @group bb_activity_clear_comment_trees_of_thread
	 */
	public function test_comment_trees_are_cleared_when_commenter_is_deleted() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$fixture = $this->create_comment_tree_fixture();

		$this->delete_member( $fixture['commenter'] );

		$this->assertFalse( wp_cache_get( $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertFalse( wp_cache_get( 'bp_get_child_comments_' . $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertSame( 'tree', wp_cache_get( $fixture['untouched'], 'bp_activity_comments' ) );
		$this->assertSame( 'children', wp_cache_get( 'bp_get_child_comments_' . $fixture['untouched'], 'bp_activity_comments' ) );
	}

	/**
	 * Marking a member as spam must clear the cached comment trees of the activities
	 * the member commented on and the member's cached activity rows, and leave the
	 * trees of other activities alone.
	 *
	 * @group activity
	 * @group bb_activity_clear_cache_on_user_spam_status_change
	 */
	public function test_comment_trees_and_rows_are_cleared_when_commenter_is_spammed() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$fixture = $this->create_comment_tree_fixture();

		// `bp_activity_spam_all_user_data()` only runs for a logged-in user.
		self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		// Prime the commenter's row cache with the not-spam status.
		$comment = new BBoss_Activity_Activity( $fixture['comment'] );
		$this->assertSame( 0, (int) $comment->is_spam );
		$this->assertNotFalse( wp_cache_get( $fixture['comment'], 'bp_activity' ) );

		do_action( 'bp_make_spam_user', $fixture['commenter'] );

		$this->assertFalse( wp_cache_get( $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertFalse( wp_cache_get( 'bp_get_child_comments_' . $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertSame( 'tree', wp_cache_get( $fixture['untouched'], 'bp_activity_comments' ) );
		$this->assertSame( 'children', wp_cache_get( 'bp_get_child_comments_' . $fixture['untouched'], 'bp_activity_comments' ) );

		$comment = new BBoss_Activity_Activity( $fixture['comment'] );
		$this->assertSame( 1, (int) $comment->is_spam );
	}

	/**
	 * Marking a member as ham again must clear the same caches, so the trees cached
	 * while the member was a spammer do not keep hiding the member's comments.
	 *
	 * @group activity
	 * @group bb_activity_clear_cache_on_user_spam_status_change
	 */
	public function test_comment_trees_are_cleared_when_commenter_is_hammed() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$fixture = $this->create_comment_tree_fixture();

		self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		bboss_activity_spam_all_user_data( $fixture['commenter'] );

		// Trees cached while the member was a spammer.
		wp_cache_set( $fixture['commented'], 'tree', 'bp_activity_comments' );
		wp_cache_set( 'bp_get_child_comments_' . $fixture['commented'], 'children', 'bp_activity_comments' );

		bboss_activity_ham_all_user_data( $fixture['commenter'] );

		$this->assertFalse( wp_cache_get( $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertFalse( wp_cache_get( 'bp_get_child_comments_' . $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertSame( 'tree', wp_cache_get( $fixture['untouched'], 'bp_activity_comments' ) );

		$comment = new BBoss_Activity_Activity( $fixture['comment'] );
		$this->assertSame( 0, (int) $comment->is_spam );
	}

	/**
	 * Deleting a single comment keeps clearing its own root tree only.
	 *
	 * @group activity
	 * @group bb_activity_clear_comment_trees_of_thread
	 */
	public function test_single_comment_delete_clears_only_its_root_tree() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$fixture = $this->create_comment_tree_fixture();

		$this->assertTrue( bboss_activity_delete_comment( $fixture['commented'], $fixture['comment'] ) );

		$this->assertFalse( wp_cache_get( $fixture['commented'], 'bp_activity_comments' ) );
		$this->assertSame( 'tree', wp_cache_get( $fixture['untouched'], 'bp_activity_comments' ) );
		$this->assertSame( 'children', wp_cache_get( 'bp_get_child_comments_' . $fixture['untouched'], 'bp_activity_comments' ) );
	}

	/**
	 * Deleting a member whose comment is a nested reply must clear the root activity's tree
	 * and the reply list of the comment it replied to, so neither keeps the deleted reply.
	 *
	 * @group activity
	 * @group bb_activity_clear_comment_trees_of_thread
	 */
	public function test_nested_reply_caches_are_cleared_when_replier_is_deleted() {
		if ( ! bboss_is_active( 'activity' ) ) {
			$this->markTestSkipped( 'The Activity component is not active.' );
		}

		$author  = self::factory()->user->create();
		$replier = self::factory()->user->create();

		$root      = self::factory()->activity->create( array( 'user_id' => $author ) );
		$untouched = self::factory()->activity->create( array( 'user_id' => $author ) );

		$parent = bboss_activity_new_comment(
			array(
				'user_id'     => $author,
				'activity_id' => $root,
				'content'     => 'Top-level comment.',
			)
		);
		$reply  = bboss_activity_new_comment(
			array(
				'user_id'     => $replier,
				'activity_id' => $root,
				'parent_id'   => $parent,
				'content'     => 'Nested reply by the member under test.',
			)
		);
		$this->assertNotEmpty( $parent );
		$this->assertNotEmpty( $reply );

		// Prime the real child list of the parent comment, then the cached trees.
		$this->assertSame( array( (int) $reply ), array_map( 'intval', wp_list_pluck( BBoss_Activity_Activity::get_child_comments( $parent ), 'id' ) ) );
		foreach ( array( $root, $untouched ) as $root_id ) {
			wp_cache_set( $root_id, 'tree', 'bp_activity_comments' );
			wp_cache_set( 'bp_get_child_comments_' . $root_id, 'children', 'bp_activity_comments' );
		}

		$this->delete_member( $replier );

		$this->assertFalse( wp_cache_get( $root, 'bp_activity_comments' ) );
		$this->assertFalse( wp_cache_get( 'bp_get_child_comments_' . $parent, 'bp_activity_comments' ) );
		$this->assertSame( array(), BBoss_Activity_Activity::get_child_comments( $parent ) );
		$this->assertSame( 'tree', wp_cache_get( $untouched, 'bp_activity_comments' ) );
		$this->assertSame( 'children', wp_cache_get( 'bp_get_child_comments_' . $untouched, 'bp_activity_comments' ) );
	}

	/**
	 * Create two root activities by another member, a comment by the commenter on
	 * the first one, and cached comment trees for both roots.
	 *
	 * @return array {
	 *     @type int $commenter ID of the commenting member.
	 *     @type int $commented ID of the activity the member commented on.
	 *     @type int $untouched ID of an activity the member never touched.
	 *     @type int $comment   ID of the member's comment.
	 * }
	 */
	protected function create_comment_tree_fixture() {
		$author    = self::factory()->user->create();
		$commenter = self::factory()->user->create();

		$commented = self::factory()->activity->create( array( 'user_id' => $author ) );
		$untouched = self::factory()->activity->create( array( 'user_id' => $author ) );

		$comment = bboss_activity_new_comment(
			array(
				'user_id'     => $commenter,
				'activity_id' => $commented,
				'content'     => 'Comment by the member under test.',
			)
		);
		$this->assertNotEmpty( $comment );

		// Cached trees, as primed by a single activity page or a REST read.
		foreach ( array( $commented, $untouched ) as $root_id ) {
			wp_cache_set( $root_id, 'tree', 'bp_activity_comments' );
			wp_cache_set( 'bp_get_child_comments_' . $root_id, 'children', 'bp_activity_comments' );
		}

		return array(
			'commenter' => $commenter,
			'commented' => $commented,
			'untouched' => $untouched,
			'comment'   => (int) $comment,
		);
	}

	/**
	 * Delete a member through the regular `delete_user` hook chain.
	 *
	 * Avatar removal is unhooked because, in the test environment, it runs the
	 * profile completion code against fixture users without profile data, which
	 * is unrelated to the caches under test.
	 *
	 * @param int $user_id ID of the member to delete.
	 */
	protected function delete_member( $user_id ) {
		remove_action( 'delete_user', 'bboss_core_delete_avatar_on_user_delete' );
		remove_action( 'wpmu_delete_user', 'bboss_core_delete_avatar_on_user_delete' );

		self::delete_user( $user_id );
	}
}
