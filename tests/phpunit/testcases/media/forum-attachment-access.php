<?php
/**
 * Who can open a photo, video or document posted in the forums (PROD-10929).
 *
 * @package BuddyBoss\Tests\Media
 */

/**
 * Forum attachment access.
 *
 * @group media
 * @group forums
 * @group media_forum_access
 */
class BP_Tests_Media_Forum_Attachment_Access extends BP_UnitTestCase {

	/**
	 * Uploader and author of the discussions and replies.
	 *
	 * @var int
	 */
	protected $uploader;

	/**
	 * Group member and forum participant.
	 *
	 * @var int
	 */
	protected $member;

	/**
	 * Forum participant who is not in any group.
	 *
	 * @var int
	 */
	protected $outsider;

	/**
	 * Group moderator.
	 *
	 * @var int
	 */
	protected $group_mod;

	/**
	 * Group organizer (creator and admin of the group).
	 *
	 * @var int
	 */
	protected $organizer;

	/**
	 * Site-wide forum moderator, not in any group.
	 *
	 * @var int
	 */
	protected $forum_mod;

	/**
	 * Forum keymaster and site admin.
	 *
	 * @var int
	 */
	protected $keymaster;

	/**
	 * Member with the Forums role "Blocked" (no spectate capability).
	 *
	 * @var int
	 */
	protected $blocked;

	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'forums' ) || ! function_exists( 'bb_media_user_can_access' ) ) {
			$this->markTestSkipped( 'The forums and media components are needed.' );
		}

		/*
		 * bp_activity_media_add() runs on bp_media_add and reads these request globals. An earlier test that
		 * posted an activity comment leaves $bp_new_activity_comment set, which would turn the forum photos
		 * created here into comment photos.
		 */
		foreach ( array( 'bp_media_upload_count', 'bp_new_activity_comment', 'bp_activity_post_update_id', 'bp_activity_post_update', 'bb_activity_comment_edit', 'bb_activity_comment_edit_id' ) as $global ) {
			$GLOBALS[ $global ] = null;
		}

		$this->uploader  = self::factory()->user->create();
		$this->member    = self::factory()->user->create();
		$this->outsider  = self::factory()->user->create();
		$this->group_mod = self::factory()->user->create();
		$this->organizer = self::factory()->user->create();
		$this->forum_mod = self::factory()->user->create();
		$this->keymaster = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->blocked   = self::factory()->user->create();

		foreach ( array( $this->uploader, $this->member, $this->outsider, $this->group_mod, $this->organizer ) as $user_id ) {
			bbp_set_user_role( $user_id, bbp_get_participant_role() );
		}
		bbp_set_user_role( $this->forum_mod, bbp_get_moderator_role() );
		bbp_set_user_role( $this->keymaster, bbp_get_keymaster_role() );
		bbp_set_user_role( $this->blocked, bbp_get_blocked_role() );

		if ( is_multisite() ) {
			grant_super_admin( $this->keymaster );
		}
	}

	/**
	 * Create a forum, optionally as the forum of a new group.
	 *
	 * @param string $status       Forum status (publish, private, hidden).
	 * @param string $group_status Group status, or empty for a forum outside groups.
	 * @param int    $parent_id    Parent forum ID.
	 * @return int Forum ID.
	 */
	protected function forum( $status = 'publish', $group_status = '', $parent_id = 0 ) {
		$forum_id = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_forum_post_type(),
				'post_status' => $status,
				'post_parent' => $parent_id,
			)
		);

		if ( $group_status ) {
			$group_id = self::factory()->group->create(
				array(
					'status'     => $group_status,
					'creator_id' => $this->organizer,
				)
			);
			update_post_meta( $forum_id, '_bbp_group_ids', array( $group_id ) );
			groups_update_groupmeta( $group_id, 'forum_id', array( $forum_id ) );

			foreach ( array( $this->uploader, $this->member, $this->group_mod, $this->blocked ) as $user_id ) {
				self::add_user_to_group( $user_id, $group_id );
			}

			$group_member = new BP_Groups_Member( $this->group_mod, $group_id );
			$group_member->promote( 'mod' );
		}

		return $forum_id;
	}

	/**
	 * Create a discussion.
	 *
	 * @param int    $forum_id Forum ID.
	 * @param string $status   Post status.
	 * @return int Discussion ID.
	 */
	protected function topic( $forum_id, $status = 'publish' ) {
		$topic_id = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_parent' => $forum_id,
				'post_status' => $status,
				'post_author' => $this->uploader,
			)
		);
		update_post_meta( $topic_id, '_bbp_forum_id', $forum_id );
		update_post_meta( $topic_id, '_bbp_topic_id', $topic_id );

		return $topic_id;
	}

	/**
	 * Create a reply.
	 *
	 * @param int    $forum_id Forum ID.
	 * @param int    $topic_id Discussion ID.
	 * @param string $status   Post status.
	 * @return int Reply ID.
	 */
	protected function reply( $forum_id, $topic_id, $status = 'publish' ) {
		$reply_id = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_reply_post_type(),
				'post_parent' => $topic_id,
				'post_status' => $status,
				'post_author' => $this->uploader,
			)
		);
		update_post_meta( $reply_id, '_bbp_forum_id', $forum_id );
		update_post_meta( $reply_id, '_bbp_topic_id', $topic_id );

		return $reply_id;
	}

	/**
	 * Upload a forum photo and attach it to a forum post.
	 *
	 * @param int    $post_id Forum, discussion or reply ID, or 0 to leave it unattached.
	 * @param string $prefix  IDs listed before the photo in the post's meta.
	 * @return int Media ID.
	 */
	protected function photo( $post_id = 0, $prefix = '' ) {
		$attachment_id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_author' => $this->uploader,
			)
		);
		$media_id      = bp_media_add(
			array(
				'user_id'       => $this->uploader,
				'privacy'       => 'forums',
				'attachment_id' => $attachment_id,
			)
		);

		$this->assertNotEmpty( $media_id );

		if ( $post_id ) {
			update_post_meta( $post_id, 'bp_media_ids', $prefix . $media_id );
		}

		return (int) $media_id;
	}

	/**
	 * Whether a user can view and download a forum photo.
	 *
	 * @param int $user_id  User ID, 0 for a logged-out visitor.
	 * @param int $media_id Media ID.
	 * @return bool
	 */
	protected function can_open( $user_id, $media_id ) {
		self::set_current_user( $user_id );
		$access = bb_media_user_can_access( $media_id, 'photo' );

		$this->assertSame( ! empty( $access['can_view'] ), ! empty( $access['can_download'] ), 'can_view and can_download agree' );

		return ! empty( $access['can_view'] );
	}

	/**
	 * Check a list of viewers against one photo.
	 *
	 * @param int   $media_id Media ID.
	 * @param array $expected Map of label => expected result; labels are property names, or "guest".
	 */
	protected function assertViewers( $media_id, $expected ) {
		foreach ( $expected as $who => $can ) {
			$user_id = 'guest' === $who ? 0 : $this->{$who};
			$this->assertSame( $can, $this->can_open( $user_id, $media_id ), $who );
		}
	}

	/**
	 * Held spam and trashed replies are closed to members.
	 */
	public function test_held_spam_and_trashed_replies_are_closed_to_members() {
		$forum_id = $this->forum();
		$topic_id = $this->topic( $forum_id );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $topic_id ) ),
			array(
				'guest'  => true,
				'member' => true,
			)
		);

		foreach ( array( bbp_get_pending_status_id(), bbp_get_spam_status_id(), bbp_get_trash_status_id() ) as $status ) {
			$this->assertViewers(
				$this->photo( $this->reply( $forum_id, $topic_id, $status ) ),
				array(
					'guest'     => false,
					'outsider'  => false,
					'member'    => false,
					'uploader'  => true,
					'forum_mod' => true,
					'keymaster' => true,
				)
			);
		}
	}

	/**
	 * Held spam and trashed discussions are closed to members.
	 */
	public function test_held_spam_and_trashed_discussions_are_closed_to_members() {
		$forum_id = $this->forum();

		foreach ( array( bbp_get_pending_status_id(), bbp_get_spam_status_id(), bbp_get_trash_status_id() ) as $status ) {
			$topic_id = $this->topic( $forum_id, $status );

			$this->assertViewers(
				$this->photo( $topic_id ),
				array(
					'guest'     => false,
					'member'    => false,
					'uploader'  => true,
					'forum_mod' => true,
					'keymaster' => true,
				)
			);

			// A published reply in a held discussion is held with it.
			$this->assertViewers(
				$this->photo( $this->reply( $forum_id, $topic_id ) ),
				array(
					'guest'     => false,
					'member'    => false,
					'forum_mod' => true,
				)
			);
		}

		$closed_id = $this->topic( $forum_id, bbp_get_closed_status_id() );
		$this->assertViewers( $this->photo( $closed_id ), array( 'guest' => true ) );
		$this->assertViewers( $this->photo( $this->reply( $forum_id, $closed_id ) ), array( 'guest' => true ) );
		$this->assertViewers( $this->photo( $forum_id ), array( 'guest' => true ) );
	}

	/**
	 * Unattached upload is for uploader and admins only.
	 */
	public function test_unattached_upload_is_for_uploader_and_admins_only() {
		$this->assertViewers(
			$this->photo(),
			array(
				'guest'     => false,
				'member'    => false,
				'forum_mod' => false,
				'uploader'  => true,
				'keymaster' => true,
			)
		);
	}

	/**
	 * Lookup matches the exact id.
	 */
	public function test_lookup_matches_the_exact_id() {
		$forum_id = $this->forum();
		$topic_id = $this->topic( $forum_id );
		$media_id = $this->photo();

		// Only IDs that contain the media ID: no match, so the item stays closed.
		update_post_meta( $this->reply( $forum_id, $topic_id ), 'bp_media_ids', '9' . $media_id . ',' . $media_id . '9' );
		$this->assertSame( 0, bb_media_get_forum_post_id( $media_id, 'photo' ) );
		$this->assertFalse( $this->can_open( 0, $media_id ) );

		// The exact ID in a list with spaces.
		$reply_id = $this->reply( $forum_id, $topic_id );
		update_post_meta( $reply_id, 'bp_media_ids', '1, ' . $media_id );
		$this->assertSame( $reply_id, bb_media_get_forum_post_id( $media_id, 'photo' ) );
		$this->assertSame( $forum_id, bb_media_get_item_forum_id( $media_id, 'photo' ) );
		$this->assertTrue( $this->can_open( 0, $media_id ) );
	}

	/**
	 * Lookup uses the meta key of each type.
	 */
	public function test_lookup_uses_the_meta_key_of_each_type() {
		$forum_id = $this->forum();
		$topic_id = $this->topic( $forum_id );
		$held_id  = $this->reply( $forum_id, $topic_id, bbp_get_pending_status_id() );

		// IDs not used before in this process, so a match remembered by an earlier test cannot answer for them.
		list( $video_id, $other_id, $document_id, $unused_id ) = $this->unused_item_ids( 4 );

		update_post_meta( $topic_id, 'bp_video_ids', (string) $video_id );
		update_post_meta( $held_id, 'bp_document_ids', $other_id . ',' . $document_id );

		$this->assertSame( $topic_id, bb_media_get_forum_post_id( $video_id, 'video' ) );
		$this->assertSame( $held_id, bb_media_get_forum_post_id( $document_id, 'document' ) );
		$this->assertSame( 0, bb_media_get_forum_post_id( $video_id, 'document' ) );
		$this->assertSame( 0, bb_media_get_forum_post_id( $video_id, 'unknown' ) );
		$this->assertSame( $forum_id, bb_media_get_item_forum_id( $video_id, 'video' ) );
		$this->assertSame( $forum_id, bb_media_get_item_forum_id( $document_id, 'document' ) );
		$this->assertSame( 0, bb_media_get_item_forum_id( $unused_id, 'document' ) );
	}

	/**
	 * A cached miss is answered without a query and is replaced once the item is attached to a post.
	 */
	public function test_lookup_cache_finds_an_item_attached_after_a_cached_miss() {
		global $wpdb;

		$forum_id = $this->forum();
		$topic_id = $this->topic( $forum_id );
		$reply_id = $this->reply( $forum_id, $topic_id );
		update_post_meta( $topic_id, 'bp_document_ids', '1' );

		list( $photo_id, $document_id ) = $this->unused_item_ids( 2 );

		// The first lookups cache the misses; the same lookups again run no query.
		$this->assertSame( 0, bb_media_get_forum_post_id( $photo_id, 'photo' ) );
		$this->assertSame( 0, bb_media_get_forum_post_id( $document_id, 'document' ) );

		$queries = $wpdb->num_queries;
		$this->assertSame( 0, bb_media_get_forum_post_id( $photo_id, 'photo' ) );
		$this->assertSame( 0, bb_media_get_forum_post_id( $document_id, 'document' ) );
		$this->assertSame( $queries, $wpdb->num_queries, 'A cached miss runs no query.' );

		// Added meta (added_post_meta) and changed meta (updated_post_meta), with no post write.
		update_post_meta( $reply_id, 'bp_media_ids', (string) $photo_id );
		update_post_meta( $topic_id, 'bp_document_ids', '1,' . $document_id );

		$this->assertSame( $reply_id, bb_media_get_forum_post_id( $photo_id, 'photo' ) );
		$this->assertSame( $topic_id, bb_media_get_forum_post_id( $document_id, 'document' ) );
		$this->assertSame( $forum_id, bb_media_get_item_forum_id( $photo_id, 'photo' ) );

		// A match is cached as well, under the current key.
		$this->assertSame( $reply_id, wp_cache_get( 'bb_media_forum_post_id:photo_' . $photo_id . ':' . wp_cache_get_last_changed( 'posts' ), 'post-queries' ) );
	}

	/**
	 * The lowest post that lists the item is returned, by a query that does not ask for sorted rows (PROD-11106).
	 *
	 * ORDER BY p.ID ... LIMIT 1 made the database read the post meta table in post ID order instead of using the
	 * meta key index, which took seconds per lookup on a large table.
	 */
	public function test_lookup_returns_the_lowest_post_without_a_sorted_query() {
		global $wpdb;

		$forum_id = $this->forum();
		$topic_id = $this->topic( $forum_id );
		$first_id = $this->reply( $forum_id, $topic_id, bbp_get_pending_status_id() );
		$later_id = $this->reply( $forum_id, $topic_id );

		list( $photo_id, $unused_id ) = $this->unused_item_ids( 2 );

		// Two posts list the item; the meta of the later post is written first.
		update_post_meta( $later_id, 'bp_media_ids', (string) $photo_id );
		update_post_meta( $first_id, 'bp_media_ids', '1, ' . $photo_id );

		$lookups = array();
		$capture = function ( $query ) use ( &$lookups ) {
			if ( false !== strpos( $query, 'FIND_IN_SET' ) ) {
				$lookups[] = $query;
			}

			return $query;
		};

		add_filter( 'query', $capture );
		$found  = bb_media_get_forum_post_id( $photo_id, 'photo' );
		$missed = bb_media_get_forum_post_id( $unused_id, 'photo' );
		remove_filter( 'query', $capture );

		$this->assertLessThan( $later_id, $first_id );
		$this->assertSame( $first_id, $found, 'The lowest post ID wins, whatever its status.' );
		$this->assertSame( 0, $missed, 'No row is 0, not null.' );
		$this->assertSame( '', $wpdb->last_error );

		$this->assertCount( 2, $lookups );
		foreach ( $lookups as $lookup ) {
			$this->assertFalse( stripos( $lookup, 'ORDER BY' ), 'The lookup must not sort: ' . $lookup );
			$this->assertFalse( stripos( $lookup, 'LIMIT' ), 'The lookup must not use LIMIT: ' . $lookup );
		}
	}

	/**
	 * Item IDs that no forum post lists yet and that bb_media_get_forum_post_id() has not remembered.
	 *
	 * The static cache in bb_media_get_forum_post_id() keeps its matches past the database rollback of each
	 * test, so fixed IDs would get the post of an earlier run when the tests run twice in one process. Post IDs are
	 * never handed out twice, even after a rollback, so they are used as fresh item IDs.
	 *
	 * @param int $count Number of IDs.
	 * @return int[]
	 */
	protected function unused_item_ids( $count ) {
		$ids = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$id = self::factory()->post->create();

			foreach ( array( 'photo', 'video', 'document' ) as $type ) {
				$this->assertSame( 0, bb_media_get_forum_post_id( $id, $type ), "{$type} {$id} is not attached yet" );
			}

			$ids[] = $id;
		}

		return $ids;
	}

	/**
	 * Data provider: closed groups.
	 *
	 * @return array
	 */
	public function data_closed_groups() {
		return array(
			'private group' => array( 'private', bbp_get_private_status_id() ),
			'hidden group'  => array( 'hidden', bbp_get_hidden_status_id() ),
		);
	}

	/**
	 * Private and hidden group forums follow the group.
	 *
	 * @dataProvider data_closed_groups
	 *
	 * @param string $group_status Group status.
	 * @param string $forum_status Forum status.
	 */
	public function test_private_and_hidden_group_forums( $group_status, $forum_status ) {
		$forum_id = $this->forum( $forum_status, $group_status );
		$topic_id = $this->topic( $forum_id );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $topic_id ) ),
			array(
				'guest'     => false,
				'outsider'  => false,
				'forum_mod' => false,
				'member'    => true,
				'group_mod' => true,
				'organizer' => true,
				'uploader'  => true,
				'keymaster' => true,
			)
		);

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $topic_id, bbp_get_pending_status_id() ) ),
			array(
				'guest'     => false,
				'outsider'  => false,
				'member'    => false,
				'forum_mod' => false,
				'group_mod' => true,
				'organizer' => true,
				'uploader'  => true,
				'keymaster' => true,
			)
		);

		// A sub-forum of the group forum follows the group.
		$sub_id = $this->forum( bbp_get_public_status_id(), '', $forum_id );
		$this->assertViewers(
			$this->photo( $this->reply( $sub_id, $this->topic( $sub_id ) ) ),
			array(
				'guest'    => false,
				'outsider' => false,
				'member'   => true,
			)
		);
	}

	/**
	 * Public group forum.
	 */
	public function test_public_group_forum() {
		$forum_id = $this->forum( bbp_get_public_status_id(), 'public' );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'    => true,
				'outsider' => true,
				'member'   => true,
			)
		);
	}

	/**
	 * Members with the Forums role "Blocked" cannot open forum attachments, as forum pages refuse them too.
	 */
	public function test_blocked_member_is_refused() {
		$forum_id = $this->forum();
		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'     => true,
				'member'    => true,
				'blocked'   => false,
				'keymaster' => true,
			)
		);

		// Also in a public group forum, and in a private group forum, where the blocked user is a group member.
		foreach ( array( 'public', 'private' ) as $group_status ) {
			$forum_status = 'public' === $group_status ? bbp_get_public_status_id() : bbp_get_private_status_id();
			$group_forum  = $this->forum( $forum_status, $group_status );

			$this->assertViewers(
				$this->photo( $this->reply( $group_forum, $this->topic( $group_forum ) ) ),
				array(
					'guest'   => 'public' === $group_status,
					'member'  => true,
					'blocked' => false,
				)
			);
		}
	}

	/**
	 * Private forum outside groups.
	 */
	public function test_private_forum_outside_groups() {
		$forum_id = $this->forum( bbp_get_private_status_id() );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'     => false,
				'outsider'  => true,
				'forum_mod' => true,
				'keymaster' => true,
			)
		);
	}

	/**
	 * Hidden forum outside groups.
	 */
	public function test_hidden_forum_outside_groups() {
		$forum_id = $this->forum( bbp_get_hidden_status_id() );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'     => false,
				'outsider'  => false,
				'member'    => false,
				'uploader'  => true,
				'forum_mod' => true,
				'keymaster' => true,
			)
		);
	}

	/**
	 * Public sub forum of private forum.
	 */
	public function test_public_sub_forum_of_private_forum() {
		$parent_id = $this->forum( bbp_get_private_status_id() );
		$forum_id  = $this->forum( bbp_get_public_status_id(), '', $parent_id );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'    => false,
				'outsider' => true,
			)
		);
	}

	/**
	 * Public sub forum of hidden forum.
	 */
	public function test_public_sub_forum_of_hidden_forum() {
		$parent_id = $this->forum( bbp_get_hidden_status_id() );
		$middle_id = $this->forum( bbp_get_public_status_id(), '', $parent_id );
		$forum_id  = $this->forum( bbp_get_public_status_id(), '', $middle_id );

		$this->assertViewers(
			$this->photo( $this->reply( $forum_id, $this->topic( $forum_id ) ) ),
			array(
				'guest'     => false,
				'outsider'  => false,
				'forum_mod' => true,
				'keymaster' => true,
			)
		);
	}

	/**
	 * Read forum helper.
	 */
	public function test_read_forum_helper() {
		$public_id  = $this->forum();
		$private_id = $this->forum( bbp_get_private_status_id() );
		$hidden_id  = $this->forum( bbp_get_hidden_status_id() );
		$group_id   = $this->forum( bbp_get_hidden_status_id(), 'hidden' );
		$topic_id   = $this->topic( $public_id );

		$this->assertTrue( bb_forums_user_can_read_forum( $public_id, 0 ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $private_id, 0 ) );
		$this->assertTrue( bb_forums_user_can_read_forum( $private_id, $this->outsider ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $hidden_id, $this->outsider ) );
		$this->assertTrue( bb_forums_user_can_read_forum( $hidden_id, $this->forum_mod ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $group_id, $this->forum_mod ) );
		$this->assertTrue( bb_forums_user_can_read_forum( $group_id, $this->member ) );
		$this->assertTrue( bb_forums_user_can_read_forum( $group_id, $this->keymaster ) );

		// A member with the Forums role "Blocked" is refused, as on forum pages; a normal member and a guest are not.
		$this->assertTrue( bb_forums_user_can_read_forum( $public_id, $this->member ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $public_id, $this->blocked ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $private_id, $this->blocked ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $group_id, $this->blocked ) );
		self::set_current_user( $this->blocked );
		$this->assertFalse( bb_forums_user_can_read_forum( $public_id ) );
		self::set_current_user( 0 );
		$this->assertTrue( bb_forums_user_can_read_forum( $public_id ) );

		// Not a forum.
		$this->assertFalse( bb_forums_user_can_read_forum( 0, $this->keymaster ) );
		$this->assertFalse( bb_forums_user_can_read_forum( $topic_id, $this->keymaster ) );

		// Defaults to the current user.
		self::set_current_user( $this->outsider );
		$this->assertTrue( bb_forums_user_can_read_forum( $private_id ) );
		self::set_current_user( 0 );
		$this->assertFalse( bb_forums_user_can_read_forum( $private_id ) );

		// bbp_user_can_view_forum() can still refuse access.
		add_filter( 'bbp_user_can_view_forum', '__return_false' );
		$this->assertFalse( bb_forums_user_can_read_forum( $public_id, 0 ) );
		remove_filter( 'bbp_user_can_view_forum', '__return_false' );
	}
}
