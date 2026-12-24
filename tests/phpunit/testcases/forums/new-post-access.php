<?php
/**
 * PROD-11134: posting, moving, splitting and merging on the website need membership of the
 * forum's private or hidden group, and replies use the discussion's own forum.
 *
 * @group forums
 * @group prod_11134
 */
class BB_Tests_Forums_New_Post_Access extends BP_UnitTestCase {

	protected $owner;
	protected $member;
	protected $outsider;
	protected $admin;
	protected $private_forum;
	protected $hidden_forum;
	protected $site_private_forum;
	protected $open_forum;
	protected $private_topic;
	protected $hidden_topic;
	protected $site_private_topic;
	protected $server_backup;

	public function setUp(): void {
		parent::setUp();

		$this->server_backup = $_SERVER;
		// The forms' nonce check compares the requested URL with home_url().
		$_SERVER['REQUEST_URI'] = '/';

		// No flood wait between the posts of one test.
		update_option( '_bbp_throttle_time', 0 );

		$this->owner    = self::factory()->user->create();
		$this->member   = self::factory()->user->create();
		$this->outsider = self::factory()->user->create();
		foreach ( array( $this->owner, $this->member, $this->outsider ) as $user_id ) {
			bbp_set_user_role( $user_id, bbp_get_participant_role() );
		}

		$this->admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		bbp_set_user_role( $this->admin, bbp_get_keymaster_role() );

		$this->private_forum = $this->create_group_forum( 'private', bbp_get_private_status_id() );
		$this->hidden_forum  = $this->create_group_forum( 'hidden', bbp_get_hidden_status_id() );

		$this->site_private_forum = bbp_insert_forum(
			array(
				'post_title'  => 'Site private forum',
				'post_status' => bbp_get_private_status_id(),
			)
		);
		$this->open_forum         = bbp_insert_forum( array( 'post_title' => 'Open forum' ) );

		$this->private_topic      = $this->create_topic( $this->private_forum );
		$this->hidden_topic       = $this->create_topic( $this->hidden_forum );
		$this->site_private_topic = $this->create_topic( $this->site_private_forum );
	}

	public function tearDown(): void {
		$_SERVER          = $this->server_backup;
		$_POST            = array();
		$_REQUEST         = array();
		bbpress()->errors = new WP_Error();

		parent::tearDown();
	}

	/**
	 * A group of the given status, with $this->member in it, and its forum.
	 */
	protected function create_group_forum( $group_status, $forum_status ) {
		$group_id = self::factory()->group->create(
			array(
				'creator_id' => $this->owner,
				'status'     => $group_status,
			)
		);
		self::add_user_to_group( $this->member, $group_id );

		$forum_id = bbp_insert_forum(
			array(
				'post_title'  => ucfirst( $group_status ) . ' group forum',
				'post_status' => $forum_status,
			)
		);
		bbp_update_forum_group_ids( $forum_id, array( $group_id ) );
		groups_update_groupmeta( $group_id, 'forum_id', array( $forum_id ) );

		return $forum_id;
	}

	protected function create_topic( $forum_id ) {
		return bbp_insert_topic(
			array(
				'post_parent'  => $forum_id,
				'post_title'   => 'Discussion',
				'post_content' => 'Discussion content',
			),
			array( 'forum_id' => $forum_id )
		);
	}

	/**
	 * Submit a form the way the browser does and return the error codes; none means the post was created.
	 */
	protected function submit( $handler, $action, $fields ) {
		bbpress()->errors = new WP_Error();
		$_POST            = array_merge( array( '_wpnonce' => wp_create_nonce( $action ) ), $fields );
		$_REQUEST         = $_POST;

		// A created post ends with a redirect; stop there instead of exiting.
		$stop = function () {
			throw new Exception( 'bb_test_redirect' );
		};
		add_filter( 'wp_redirect', $stop );

		// Saving can leave this off for the rest of the request; each submit stands for its own request.
		wp_suspend_cache_invalidation( false );

		try {
			$handler( $action );
		} catch ( Exception $e ) {
			if ( 'bb_test_redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
			wp_suspend_cache_invalidation( false );
		}

		return bbpress()->errors->get_error_codes();
	}

	protected function post_reply( $topic_id, $forum_id = null ) {
		$fields = array(
			'action'                => 'bbp-new-reply',
			'bbp_reply_form_action' => 'bbp-new-reply',
			'bbp_topic_id'          => $topic_id,
			'bbp_reply_content'     => 'Reply ' . uniqid( '', true ),
		);
		if ( null !== $forum_id ) {
			$fields['bbp_forum_id'] = $forum_id;
		}

		return $this->submit( 'bbp_new_reply_handler', 'bbp-new-reply', $fields );
	}

	protected function post_topic( $forum_id ) {
		return $this->submit(
			'bbp_new_topic_handler',
			'bbp-new-topic',
			array(
				'action'            => 'bbp-new-topic',
				'bbp_forum_id'      => $forum_id,
				'bbp_topic_title'   => 'Discussion ' . uniqid( '', true ),
				'bbp_topic_content' => 'Discussion content ' . uniqid( '', true ),
			)
		);
	}

	protected function count_posts( $post_type, $parent_id ) {
		return count(
			get_posts(
				array(
					'post_type'   => $post_type,
					'post_parent' => $parent_id,
					'post_status' => 'any',
					'fields'      => 'ids',
				)
			)
		);
	}

	/**
	 * A non-member can't reply in a private or hidden group forum, with or without an open forum's ID.
	 */
	public function test_non_member_cannot_reply_in_group_forums() {
		self::set_current_user( $this->outsider );

		$this->assertContains( 'bbp_new_reply_forum_private', $this->post_reply( $this->private_topic ) );
		$this->assertContains( 'bbp_new_reply_forum_hidden', $this->post_reply( $this->hidden_topic ) );
		$this->assertContains( 'bbp_reply_forum_id', $this->post_reply( $this->private_topic, $this->open_forum ) );
		$this->assertContains( 'bbp_reply_forum_id', $this->post_reply( $this->hidden_topic, $this->open_forum ) );

		$this->assertSame( 0, $this->count_posts( bbp_get_reply_post_type(), $this->private_topic ) );
		$this->assertSame( 0, $this->count_posts( bbp_get_reply_post_type(), $this->hidden_topic ) );
	}

	/**
	 * Group members and site admins reply in group forums, with no forum ID or the discussion's own.
	 * Members' hidden-forum grant reads the raw request (filter_input), which PHPUnit can't fill, so hidden is checked with the admin.
	 */
	public function test_member_and_site_admin_can_reply_in_group_forums() {
		foreach ( array( $this->member, $this->admin ) as $user_id ) {
			self::set_current_user( $user_id );

			$this->assertSame( array(), $this->post_reply( $this->private_topic ), "user $user_id, private" );
			$this->assertSame( array(), $this->post_reply( $this->private_topic, $this->private_forum ), "user $user_id, own forum ID" );
		}

		self::set_current_user( $this->admin );
		$this->assertSame( array(), $this->post_reply( $this->hidden_topic ) );

		$this->assertSame( 4, $this->count_posts( bbp_get_reply_post_type(), $this->private_topic ) );
		$this->assertSame( 1, $this->count_posts( bbp_get_reply_post_type(), $this->hidden_topic ) );
	}

	/**
	 * A forum ID that isn't the discussion's own is refused, even for a group member.
	 */
	public function test_other_forum_id_refused_for_member() {
		self::set_current_user( $this->member );

		$this->assertContains( 'bbp_reply_forum_id', $this->post_reply( $this->private_topic, $this->open_forum ) );
		$this->assertSame( 0, $this->count_posts( bbp_get_reply_post_type(), $this->private_topic ) );
	}

	/**
	 * Private forums outside groups keep the current rule: any participant can reply.
	 */
	public function test_participant_can_reply_in_private_forum_outside_groups() {
		self::set_current_user( $this->outsider );

		$this->assertSame( array(), $this->post_reply( $this->site_private_topic ) );
		$this->assertSame( 1, $this->count_posts( bbp_get_reply_post_type(), $this->site_private_topic ) );
	}

	/**
	 * A non-member can't start a discussion in a private or hidden group forum.
	 */
	public function test_non_member_cannot_start_discussion_in_group_forums() {
		self::set_current_user( $this->outsider );

		$this->assertContains( 'bbp_new_topic_forum_private', $this->post_topic( $this->private_forum ) );
		$this->assertContains( 'bbp_new_topic_forum_hidden', $this->post_topic( $this->hidden_forum ) );

		$this->assertSame( 1, $this->count_posts( bbp_get_topic_post_type(), $this->private_forum ) );
		$this->assertSame( 1, $this->count_posts( bbp_get_topic_post_type(), $this->hidden_forum ) );
	}

	/**
	 * Members start discussions in private group forums, site admins in private and hidden ones,
	 * and any participant in a private forum outside groups.
	 */
	public function test_allowed_users_can_start_discussions() {
		self::set_current_user( $this->member );
		$this->assertSame( array(), $this->post_topic( $this->private_forum ) );

		self::set_current_user( $this->admin );
		$this->assertSame( array(), $this->post_topic( $this->private_forum ) );
		$this->assertSame( array(), $this->post_topic( $this->hidden_forum ) );

		self::set_current_user( $this->outsider );
		$this->assertSame( array(), $this->post_topic( $this->site_private_forum ) );

		$this->assertSame( 3, $this->count_posts( bbp_get_topic_post_type(), $this->private_forum ) );
		$this->assertSame( 2, $this->count_posts( bbp_get_topic_post_type(), $this->hidden_forum ) );
		$this->assertSame( 2, $this->count_posts( bbp_get_topic_post_type(), $this->site_private_forum ) );
	}

	/**
	 * A discussion by the given user, saved without going through the form.
	 */
	protected function create_topic_by( $user_id, $forum_id ) {
		return bbp_insert_topic(
			array(
				'post_parent'  => $forum_id,
				'post_author'  => $user_id,
				'post_title'   => 'Own discussion',
				'post_content' => 'Discussion content',
			),
			array( 'forum_id' => $forum_id )
		);
	}

	protected function create_reply_by( $user_id, $topic_id ) {
		return bbp_insert_reply(
			array(
				'post_parent'  => $topic_id,
				'post_author'  => $user_id,
				'post_content' => 'Own reply',
			),
			array(
				'topic_id' => $topic_id,
				'forum_id' => bbp_get_topic_forum_id( $topic_id ),
			)
		);
	}

	protected function edit_topic( $topic_id, $forum_id ) {
		return $this->submit(
			'bbp_edit_topic_handler',
			'bbp-edit-topic',
			array(
				'_wpnonce'          => wp_create_nonce( 'bbp-edit-topic_' . $topic_id ),
				'bbp_topic_id'      => $topic_id,
				'bbp_forum_id'      => $forum_id,
				'bbp_topic_title'   => 'Edited ' . uniqid( '', true ),
				'bbp_topic_content' => 'Edited content',
			)
		);
	}

	/**
	 * Move a reply into the given discussion, or into a new one when there is none.
	 */
	protected function move_reply( $reply_id, $topic_id = 0 ) {
		return $this->submit(
			'bbp_move_reply_handler',
			'bbp-move-reply',
			array(
				'_wpnonce'              => wp_create_nonce( 'bbp-move-reply_' . $reply_id ),
				'bbp_reply_id'          => $reply_id,
				'bbp_reply_move_option' => $topic_id ? 'existing' : 'topic',
				'bbp_destination_topic' => $topic_id,
			)
		);
	}

	/**
	 * Split a discussion from the given reply, into the given discussion or a new one when there is none.
	 */
	protected function split_topic( $reply_id, $topic_id = 0 ) {
		return $this->submit(
			'bbp_split_topic_handler',
			'bbp-split-topic',
			array(
				'_wpnonce'               => wp_create_nonce( 'bbp-split-topic_' . get_post_field( 'post_parent', $reply_id ) ),
				'bbp_reply_id'           => $reply_id,
				'bbp_topic_split_option' => $topic_id ? 'existing' : 'reply',
				'bbp_destination_topic'  => $topic_id,
			)
		);
	}

	protected function merge_topic( $topic_id, $destination_id ) {
		return $this->submit(
			'bbp_merge_topic_handler',
			'bbp-merge-topic',
			array(
				'_wpnonce'              => wp_create_nonce( 'bbp-merge-topic_' . $topic_id ),
				'bbp_topic_id'          => $topic_id,
				'bbp_destination_topic' => $destination_id,
			)
		);
	}

	/**
	 * The saved fields that a move, split or merge changes.
	 */
	protected function saved( $post_id ) {
		clean_post_cache( $post_id );
		$post = get_post( $post_id );

		return array( $post->post_type, (int) $post->post_parent, $post->post_title, (int) $post->menu_order );
	}

	/**
	 * Another plugin answering "yes" to the view check does not let a non-member post.
	 */
	public function test_view_filter_does_not_let_non_member_post() {
		add_filter( 'bbp_user_can_view_forum', '__return_true' );
		self::set_current_user( $this->outsider );

		$this->assertContains( 'bbp_new_reply_forum_private', $this->post_reply( $this->private_topic ) );
		$this->assertContains( 'bbp_new_reply_forum_hidden', $this->post_reply( $this->hidden_topic ) );
		$this->assertContains( 'bbp_new_topic_forum_private', $this->post_topic( $this->private_forum ) );
		$this->assertContains( 'bbp_new_topic_forum_hidden', $this->post_topic( $this->hidden_forum ) );
	}

	/**
	 * A public forum of a private group, and a public forum below it, follow the group.
	 */
	public function test_public_forums_of_private_group_follow_group() {
		$forum_id  = $this->create_group_forum( 'private', bbp_get_public_status_id() );
		$sub_forum = bbp_insert_forum(
			array(
				'post_title'  => 'Sub-forum',
				'post_parent' => $forum_id,
			)
		);

		foreach ( array( $forum_id, $sub_forum ) as $id ) {
			$topic_id = $this->create_topic( $id );

			self::set_current_user( $this->outsider );
			$this->assertContains( 'bbp_new_reply_forum_private', $this->post_reply( $topic_id ), "forum $id" );
			$this->assertContains( 'bbp_new_topic_forum_private', $this->post_topic( $id ), "forum $id" );

			self::set_current_user( $this->member );
			$this->assertSame( array(), $this->post_reply( $topic_id ), "forum $id" );
			$this->assertSame( array(), $this->post_topic( $id ), "forum $id" );
		}
	}

	/**
	 * Being allowed to read hidden forums is not enough: a hidden group's forum also needs membership.
	 */
	public function test_hidden_forum_capability_does_not_replace_membership() {
		$moderator = self::factory()->user->create();
		bbp_set_user_role( $moderator, bbp_get_moderator_role() );
		get_user_by( 'id', $this->member )->add_cap( 'read_hidden_forums' );

		self::set_current_user( $moderator );
		$this->assertTrue( current_user_can( 'read_hidden_forums' ) );
		$this->assertContains( 'bbp_new_reply_forum_hidden', $this->post_reply( $this->hidden_topic ) );
		$this->assertContains( 'bbp_new_topic_forum_hidden', $this->post_topic( $this->hidden_forum ) );
		$this->assertContains( 'bbp_edit_topic_forum_hidden', $this->edit_topic( $this->create_topic_by( $moderator, $this->open_forum ), $this->hidden_forum ) );

		self::set_current_user( $this->member );
		$this->assertSame( array(), $this->post_reply( $this->hidden_topic ) );
		$this->assertSame( array(), $this->post_topic( $this->hidden_forum ) );
	}

	/**
	 * Public groups and forums outside groups stay open to any participant.
	 */
	public function test_participant_can_post_in_public_group_and_open_forum() {
		self::set_current_user( $this->outsider );

		foreach ( array( $this->create_group_forum( 'public', bbp_get_public_status_id() ), $this->open_forum ) as $forum_id ) {
			$this->assertSame( array(), $this->post_topic( $forum_id ), "forum $forum_id" );
			$this->assertSame( array(), $this->post_reply( $this->create_topic( $forum_id ) ), "forum $forum_id" );
		}
	}

	/**
	 * With two linked groups, membership of either is enough, also when the first group no longer exists.
	 */
	public function test_member_of_any_linked_group_can_post() {
		$second_member = self::factory()->user->create();
		bbp_set_user_role( $second_member, bbp_get_participant_role() );
		$second_group = self::factory()->group->create(
			array(
				'creator_id' => $this->owner,
				'status'     => 'private',
			)
		);
		self::add_user_to_group( $second_member, $second_group );
		$first_group = current( bbp_get_forum_group_ids( $this->private_forum ) );

		foreach ( array( $first_group, 999999 ) as $group_id ) {
			bbp_update_forum_group_ids( $this->private_forum, array( $group_id, $second_group ) );

			$this->assertTrue( bb_forums_user_can_post_in_group_forum( $this->private_forum, $second_member ), "group $group_id" );
			$this->assertFalse( bb_forums_user_can_post_in_group_forum( $this->private_forum, $this->outsider ), "group $group_id" );

			self::set_current_user( $this->outsider );
			$this->assertContains( 'bbp_new_reply_forum_private', $this->post_reply( $this->private_topic ), "group $group_id" );
		}

		bbp_update_forum_group_ids( $this->private_forum, array( $first_group, $second_group ) );
		self::set_current_user( $second_member );
		$this->assertSame( array(), $this->post_reply( $this->private_topic ) );
	}

	/**
	 * When every linked group is gone, a public forum stays open and a private one stays closed.
	 */
	public function test_forum_of_deleted_group() {
		bbp_update_forum_group_ids( $this->open_forum, array( 999999 ) );
		bbp_update_forum_group_ids( $this->private_forum, array( 999999 ) );
		self::set_current_user( $this->outsider );

		$this->assertTrue( bb_forums_user_can_post_in_group_forum( $this->open_forum ) );
		$this->assertContains( 'bbp_new_topic_forum_private', $this->post_topic( $this->private_forum ) );
		$this->assertFalse( bb_forums_user_can_post_in_group_forum( $this->private_forum, 0 ) );

		// A public parent does not open a private forum, and a private parent closes a public one.
		wp_update_post(
			array(
				'ID'          => $this->private_forum,
				'post_parent' => bbp_insert_forum( array( 'post_title' => 'Public parent' ) ),
			)
		);
		$this->assertFalse( bb_forums_user_can_post_in_group_forum( $this->private_forum ) );

		$public_child = bbp_insert_forum(
			array(
				'post_title'  => 'Public child',
				'post_parent' => $this->private_forum,
			)
		);
		$this->assertFalse( bb_forums_user_can_post_in_group_forum( $public_child ) );

		bbp_update_forum_group_ids( $this->hidden_forum, array( 999999 ) );
		$this->assertFalse( bb_forums_user_can_post_in_group_forum( $this->hidden_forum ) );
	}

	/**
	 * A discussion with no saved forum ID uses its parent forum.
	 */
	public function test_topic_without_saved_forum_id_uses_parent_forum() {
		delete_post_meta( $this->private_topic, '_bbp_forum_id' );
		$this->assertSame( $this->private_forum, bbp_get_topic_forum_id( $this->private_topic ) );

		self::set_current_user( $this->outsider );
		$this->assertContains( 'bbp_new_reply_forum_private', $this->post_reply( $this->private_topic ) );
		$this->assertSame( 0, $this->count_posts( bbp_get_reply_post_type(), $this->private_topic ) );
	}

	/**
	 * Editing cannot take a discussion into or out of a group forum without membership.
	 */
	public function test_edit_cannot_change_forum_without_membership() {
		$private_as_public = $this->create_group_forum( 'private', bbp_get_public_status_id() );
		$open_topic        = $this->create_topic_by( $this->outsider, $this->open_forum );
		$group_topic       = $this->create_topic_by( $this->outsider, $this->private_forum );

		self::set_current_user( $this->outsider );
		$this->assertContains( 'bbp_edit_topic_forum_private', $this->edit_topic( $open_topic, $this->private_forum ) );
		$this->assertContains( 'bbp_edit_topic_forum_hidden', $this->edit_topic( $open_topic, $this->hidden_forum ) );
		$this->assertContains( 'bbp_edit_topic_forum_private', $this->edit_topic( $open_topic, $private_as_public ) );
		$this->assertSame( $this->open_forum, $this->saved( $open_topic )[1] );

		$this->assertContains( 'bbp_edit_topic_permissions', $this->edit_topic( $group_topic, $this->open_forum ) );
		$this->assertSame( $this->private_forum, $this->saved( $group_topic )[1] );

		// The same edits work without a forum change, and for a member with one.
		$this->assertSame( array(), $this->edit_topic( $open_topic, $this->open_forum ) );

		$member_topic = $this->create_topic_by( $this->member, $this->open_forum );
		self::set_current_user( $this->member );
		$this->assertSame( array(), $this->edit_topic( $member_topic, $this->private_forum ) );
		$this->assertSame( $this->private_forum, $this->saved( $member_topic )[1] );
	}

	/**
	 * A reply can't be moved into or out of a group forum without membership, and nothing is saved.
	 */
	public function test_move_reply_needs_membership_of_both_groups() {
		$open_topic  = $this->create_topic_by( $this->outsider, $this->open_forum );
		$group_topic = $this->create_topic_by( $this->outsider, $this->private_forum );
		$open_reply  = $this->create_reply_by( $this->outsider, $open_topic );
		$group_reply = $this->create_reply_by( $this->outsider, $group_topic );
		$open_saved  = $this->saved( $open_reply );
		$group_saved = $this->saved( $group_reply );

		self::set_current_user( $this->outsider );
		$this->assertContains( 'bbp_move_reply_destination_permission', $this->move_reply( $open_reply, $group_topic ) );
		$this->assertContains( 'bbp_move_reply_source_permission', $this->move_reply( $group_reply, $open_topic ) );
		$this->assertContains( 'bbp_move_reply_source_permission', $this->move_reply( $group_reply ) );
		$this->assertSame( $open_saved, $this->saved( $open_reply ) );
		$this->assertSame( $group_saved, $this->saved( $group_reply ) );
	}

	/**
	 * The hidden discussion of someone else is refused too, and the reply stays where it was.
	 */
	public function test_move_reply_into_other_users_hidden_topic_saves_nothing() {
		$open_topic = $this->create_topic_by( $this->outsider, $this->open_forum );
		$reply_id   = $this->create_reply_by( $this->outsider, $open_topic );
		$saved      = $this->saved( $reply_id );

		self::set_current_user( $this->outsider );
		$this->assertContains( 'bbp_move_reply_destination_permission', $this->move_reply( $reply_id, $this->hidden_topic ) );
		$this->assertSame( $saved, $this->saved( $reply_id ) );
	}

	/**
	 * Splitting and merging need membership of both groups, and nothing is saved without it.
	 */
	public function test_split_and_merge_need_membership_of_both_groups() {
		$open_topic  = $this->create_topic_by( $this->outsider, $this->open_forum );
		$group_topic = $this->create_topic_by( $this->outsider, $this->private_forum );
		$open_reply  = $this->create_reply_by( $this->outsider, $open_topic );
		$group_reply = $this->create_reply_by( $this->outsider, $group_topic );
		$ids         = array( $open_topic, $group_topic, $open_reply, $group_reply );
		$saved       = array_map( array( $this, 'saved' ), $ids );

		self::set_current_user( $this->outsider );
		$this->assertContains( 'bbp_split_topic_source_permission', $this->split_topic( $group_reply ) );
		$this->assertContains( 'bbp_split_topic_source_permission', $this->split_topic( $group_reply, $open_topic ) );
		$this->assertContains( 'bbp_split_topic_destination_permission', $this->split_topic( $open_reply, $group_topic ) );
		$this->assertContains( 'bbp_merge_topic_source_permission', $this->merge_topic( $group_topic, $open_topic ) );
		$this->assertContains( 'bbp_merge_topic_destination_permission', $this->merge_topic( $open_topic, $group_topic ) );
		$this->assertSame( $saved, array_map( array( $this, 'saved' ), $ids ) );
	}

	/**
	 * Members can still move, split and merge their own posts in and out of their group's forum.
	 */
	public function test_member_can_move_reply() {
		self::set_current_user( $this->member );
		$group_topic = $this->create_topic_by( $this->member, $this->private_forum );
		$reply_id    = $this->create_reply_by( $this->member, $this->create_topic_by( $this->member, $this->open_forum ) );

		$this->assertSame( array(), $this->move_reply( $reply_id, $group_topic ) );
		$this->assertSame( $group_topic, $this->saved( $reply_id )[1] );
	}

	public function test_member_can_split_topic() {
		self::set_current_user( $this->member );
		$reply_id = $this->create_reply_by( $this->member, $this->create_topic_by( $this->member, $this->private_forum ) );

		$this->assertSame( array(), $this->split_topic( $reply_id ) );
		$this->assertSame( array( bbp_get_topic_post_type(), $this->private_forum ), array_slice( $this->saved( $reply_id ), 0, 2 ) );
	}

	public function test_member_can_merge_topics() {
		self::set_current_user( $this->member );
		$open_topic  = $this->create_topic_by( $this->member, $this->open_forum );
		$group_topic = $this->create_topic_by( $this->member, $this->private_forum );

		$this->assertSame( array(), $this->merge_topic( $open_topic, $group_topic ) );
		$this->assertSame( array( bbp_get_reply_post_type(), $group_topic ), array_slice( $this->saved( $open_topic ), 0, 2 ) );
	}
}
