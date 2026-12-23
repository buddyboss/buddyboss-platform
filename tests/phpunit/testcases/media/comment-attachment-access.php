<?php
/**
 * Who can open a photo, video or document attached to an activity comment (PROD-10904).
 *
 * @package BuddyBoss\Tests\Media
 */

/**
 * Comment attachment access.
 *
 * @group media
 * @group activity
 * @group media_comment_access
 */
class BP_Tests_Media_Comment_Attachment_Access extends BP_UnitTestCase {

	/**
	 * Site admin.
	 *
	 * @var int
	 */
	protected $admin;

	/**
	 * Group member who did not comment.
	 *
	 * @var int
	 */
	protected $member;

	/**
	 * Member who is in no group and no friendship.
	 *
	 * @var int
	 */
	protected $outsider;

	/**
	 * Member who comments and uploads the attachments.
	 *
	 * @var int
	 */
	protected $commenter;

	/**
	 * Friend of the profile post's author.
	 *
	 * @var int
	 */
	protected $friend_of_author;

	/**
	 * Friend of the commenter only.
	 *
	 * @var int
	 */
	protected $friend_of_commenter;

	/**
	 * Clear the request globals that posting an activity comment leaves behind.
	 *
	 * bp_activity_media_add() reads them on bp_media_add, so a later test would otherwise
	 * turn its media into comment media.
	 */
	public function tearDown(): void {
		foreach ( array( 'bp_media_upload_count', 'bp_new_activity_comment', 'bp_activity_post_update_id', 'bp_activity_post_update', 'bb_activity_comment_edit', 'bb_activity_comment_edit_id' ) as $global ) {
			$GLOBALS[ $global ] = null;
		}

		parent::tearDown();
	}

	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'activity' ) || ! function_exists( 'bb_media_user_can_access' ) ) {
			$this->markTestSkipped( 'The activity and media components are needed.' );
		}

		$this->admin               = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->member              = self::factory()->user->create();
		$this->outsider            = self::factory()->user->create();
		$this->commenter           = self::factory()->user->create();
		$this->friend_of_author    = self::factory()->user->create();
		$this->friend_of_commenter = self::factory()->user->create();

		if ( is_multisite() ) {
			grant_super_admin( $this->admin );
		}
	}

	/**
	 * Attach a photo to an activity comment.
	 *
	 * @param int $comment_id Comment activity ID.
	 * @param int $user_id    Uploader.
	 * @param int $group_id   Group ID stored on the photo.
	 * @return int Media ID.
	 */
	protected function photo_on_comment( $comment_id, $user_id, $group_id = 0 ) {
		$media                = new BP_Media();
		$media->blog_id       = get_current_blog_id();
		$media->attachment_id = self::factory()->attachment->create_object(
			'comment.jpg',
			0,
			array(
				'post_mime_type' => 'image/jpeg',
				'post_author'    => $user_id,
			)
		);
		$media->user_id       = $user_id;
		$media->title         = 'comment photo';
		$media->group_id      = $group_id;
		$media->activity_id   = $comment_id;
		$media->privacy       = 'comment';
		$media->status        = 'published';
		$media->date_created  = bp_core_current_time();
		$media->save();

		return (int) $media->id;
	}

	/**
	 * Whether a user can view and download a photo.
	 *
	 * @param int $media_id Media ID.
	 * @param int $user_id  User ID, 0 for a logged-out visitor.
	 * @return bool
	 */
	protected function can_open( $media_id, $user_id ) {
		self::set_current_user( $user_id );
		$access = bb_media_user_can_access( $media_id, 'photo' );

		$this->assertSame( ! empty( $access['can_view'] ), ! empty( $access['can_download'] ), 'can_view and can_download agree' );

		return ! empty( $access['can_view'] );
	}

	/**
	 * Check a list of viewers against one photo.
	 *
	 * @param int   $media_id Media ID.
	 * @param array $expected Map of label => expected result; labels are property names, "guest", or user IDs.
	 */
	protected function assertViewers( $media_id, $expected ) {
		foreach ( $expected as $who => $can ) {
			if ( 'guest' === $who ) {
				$user_id = 0;
			} elseif ( is_int( $who ) ) {
				$user_id = $who;
			} else {
				$user_id = $this->{$who};
			}

			$this->assertSame( $can, $this->can_open( $media_id, $user_id ), "viewer {$who}" );
		}
	}

	/**
	 * A group post with a comment and a reply to that comment, both by the commenter.
	 *
	 * @param string $status Group status.
	 * @return array Group ID, organizer ID, post ID, comment ID, reply ID.
	 */
	protected function group_thread( $status ) {
		$organizer = self::factory()->user->create();
		$group_id  = self::factory()->group->create(
			array(
				'status'     => $status,
				'creator_id' => $organizer,
			)
		);
		self::add_user_to_group( $this->member, $group_id );
		self::add_user_to_group( $this->commenter, $group_id );

		$post_id    = groups_record_activity(
			array(
				'user_id' => $organizer,
				'item_id' => $group_id,
				'type'    => 'activity_update',
				'content' => 'group post',
			)
		);
		$comment_id = $this->comment( $post_id, $post_id );
		$reply_id   = $this->comment( $post_id, $comment_id );

		return array( $group_id, $organizer, $post_id, $comment_id, $reply_id );
	}

	/**
	 * Add a comment.
	 *
	 * @param int $post_id   Top-level activity ID.
	 * @param int $parent_id Parent activity ID.
	 * @param int $user_id   Comment author; defaults to the commenter.
	 * @return int Comment ID.
	 */
	protected function comment( $post_id, $parent_id, $user_id = 0 ) {
		return (int) bp_activity_new_comment(
			array(
				'activity_id'       => $post_id,
				'parent_id'         => $parent_id,
				'content'           => 'comment',
				'user_id'           => $user_id ? $user_id : $this->commenter,
				'skip_notification' => true,
			)
		);
	}

	/**
	 * A profile post by a new author with a comment by the commenter.
	 *
	 * @param string $privacy Post privacy.
	 * @return array Author ID, post ID, comment ID.
	 */
	protected function profile_thread( $privacy ) {
		$author = self::factory()->user->create();
		friends_add_friend( $author, $this->friend_of_author, true );
		friends_add_friend( $this->commenter, $this->friend_of_commenter, true );
		friends_add_friend( $author, $this->commenter, true );

		$post_id = bp_activity_add(
			array(
				'user_id'   => $author,
				'component' => 'activity',
				'type'      => 'activity_update',
				'content'   => 'profile post',
				'privacy'   => $privacy,
			)
		);

		$comment_id = 'onlyme' === $privacy ? 0 : $this->comment( $post_id, $post_id );

		return array( $author, $post_id, $comment_id );
	}

	/**
	 * Data provider: closed groups.
	 *
	 * @return array
	 */
	public function data_closed_groups() {
		return array(
			'private group' => array( 'private' ),
			'hidden group'  => array( 'hidden' ),
		);
	}

	/**
	 * Group posts are stored as "public" even in a private or hidden group.
	 *
	 * @dataProvider data_closed_groups
	 *
	 * @param string $status Group status.
	 */
	public function test_private_and_hidden_group_comments_and_replies( $status ) {
		list( $group_id, $organizer, $post_id, $comment_id, $reply_id ) = $this->group_thread( $status );

		$this->assertSame( 'public', ( new BP_Activity_Activity( $post_id ) )->privacy );

		foreach ( array( $comment_id, $reply_id ) as $activity_id ) {
			$this->assertViewers(
				$this->photo_on_comment( $activity_id, $this->commenter, $group_id ),
				array(
					'guest'     => false,
					'outsider'  => false,
					'member'    => true,
					$organizer  => true,
					'commenter' => true,
					'admin'     => true,
				)
			);
		}
	}

	/**
	 * Private group comment with stored group zero.
	 */
	public function test_private_group_comment_with_stored_group_zero() {
		list( $group_id, $organizer, $post_id, $comment_id ) = $this->group_thread( 'private' );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter, 0 ),
			array(
				'guest'    => false,
				'outsider' => false,
				'member'   => true,
			)
		);
	}

	/**
	 * Banned member is refused.
	 */
	public function test_banned_member_is_refused() {
		list( $group_id, $organizer, $post_id, $comment_id ) = $this->group_thread( 'private' );
		$media_id = $this->photo_on_comment( $comment_id, $this->commenter, $group_id );

		$group_member = new BP_Groups_Member( $this->member, $group_id );
		$group_member->ban();

		$this->assertViewers( $media_id, array( 'member' => false ) );
	}

	/**
	 * Uploader who left the group keeps access.
	 */
	public function test_uploader_who_left_the_group_keeps_access() {
		list( $group_id, $organizer, $post_id, $comment_id ) = $this->group_thread( 'private' );
		$media_id = $this->photo_on_comment( $comment_id, $this->commenter, $group_id );

		groups_leave_group( $group_id, $this->commenter );

		$this->assertViewers( $media_id, array( 'commenter' => true ) );
	}

	/**
	 * Public group comment stays public.
	 */
	public function test_public_group_comment_stays_public() {
		list( $group_id, $organizer, $post_id, $comment_id ) = $this->group_thread( 'public' );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter, $group_id ),
			array(
				'guest'    => true,
				'outsider' => true,
			)
		);
	}

	/**
	 * Spam post is closed to others.
	 */
	public function test_spam_post_is_closed_to_others() {
		list( $group_id, $organizer, $post_id, $comment_id ) = $this->group_thread( 'public' );
		$media_id = $this->photo_on_comment( $comment_id, $this->commenter, $group_id );

		$post = new BP_Activity_Activity( $post_id );
		bp_activity_mark_as_spam( $post );
		$post->save();

		$this->assertViewers(
			$media_id,
			array(
				'outsider'  => false,
				'commenter' => true,
				'admin'     => true,
			)
		);
	}

	/**
	 * Deleted post is closed to others.
	 */
	public function test_deleted_post_is_closed_to_others() {
		list( $author, $post_id, $comment_id ) = $this->profile_thread( 'public' );

		$media_id = $this->photo_on_comment( $comment_id, $this->commenter );

		global $wpdb;

		$wpdb->delete( buddypress()->activity->table_name, array( 'id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();

		$this->assertViewers(
			$media_id,
			array(
				'outsider'  => false,
				'commenter' => true,
			)
		);
	}

	/**
	 * "Friends" means the post author's friends, not the commenter's.
	 */
	public function test_friends_profile_post_uses_the_post_author() {
		list( $author, $post_id, $comment_id ) = $this->profile_thread( 'friends' );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter ),
			array(
				'guest'               => false,
				'outsider'            => false,
				'friend_of_commenter' => false,
				'friend_of_author'    => true,
				$author               => true,
				'commenter'           => true,
				'admin'               => true,
			)
		);
	}

	/**
	 * Loggedin profile post.
	 */
	public function test_loggedin_profile_post() {
		list( $author, $post_id, $comment_id ) = $this->profile_thread( 'loggedin' );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter ),
			array(
				'guest'    => false,
				'outsider' => true,
			)
		);
	}

	/**
	 * Onlyme profile post.
	 */
	public function test_onlyme_profile_post() {
		list( $author, $post_id ) = $this->profile_thread( 'onlyme' );

		// Only the author can comment on their own "only me" post.
		$comment_id = $this->comment( $post_id, $post_id, $author );
		$this->assertNotEmpty( $comment_id );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $author ),
			array(
				'guest'            => false,
				'outsider'         => false,
				'friend_of_author' => false,
				$author            => true,
				'admin'            => true,
			)
		);
	}

	/**
	 * Public profile post.
	 */
	public function test_public_profile_post() {
		list( $author, $post_id, $comment_id ) = $this->profile_thread( 'public' );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter ),
			array(
				'guest'    => true,
				'outsider' => true,
			)
		);
	}

	/**
	 * Comments made in the media theatre sit on the photo's own hidden activity.
	 *
	 * @dataProvider data_closed_groups
	 *
	 * @param string $status Group status.
	 */
	public function test_theatre_comment_in_private_and_hidden_groups( $status ) {
		list( $group_id, $organizer, $post_id ) = $this->group_thread( $status );

		$media_activity_id = groups_record_activity(
			array(
				'user_id'           => $organizer,
				'item_id'           => $group_id,
				'type'              => 'activity_update',
				'content'           => '',
				'privacy'           => 'media',
				'hide_sitewide'     => true,
				'secondary_item_id' => $post_id,
			)
		);
		$comment_id        = $this->comment( $media_activity_id, $media_activity_id );

		$this->assertSame( 'media', ( new BP_Activity_Activity( $media_activity_id ) )->privacy );
		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter, $group_id ),
			array(
				'guest'     => false,
				'outsider'  => false,
				'member'    => true,
				'commenter' => true,
				'admin'     => true,
			)
		);
	}

	/**
	 * Theatre comment on public profile post.
	 */
	public function test_theatre_comment_on_public_profile_post() {
		$author            = self::factory()->user->create();
		$post_id           = bp_activity_add(
			array(
				'user_id'   => $author,
				'component' => 'activity',
				'type'      => 'activity_update',
				'content'   => 'profile post',
				'privacy'   => 'public',
			)
		);
		$media_activity_id = bp_activity_add(
			array(
				'user_id'           => $author,
				'component'         => 'activity',
				'type'              => 'activity_update',
				'content'           => '',
				'privacy'           => 'media',
				'hide_sitewide'     => true,
				'secondary_item_id' => $post_id,
			)
		);
		$comment_id        = $this->comment( $media_activity_id, $media_activity_id );

		$this->assertViewers(
			$this->photo_on_comment( $comment_id, $this->commenter ),
			array(
				'guest'     => true,
				'outsider'  => true,
				'commenter' => true,
				'admin'     => true,
			)
		);
	}
}
