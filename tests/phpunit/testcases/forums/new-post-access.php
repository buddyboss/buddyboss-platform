<?php
/**
 * PROD-11134: the website reply and new-discussion forms check group membership
 * for private and hidden group forums, and replies use the discussion's own forum.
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

		try {
			$handler( $action );
		} catch ( Exception $e ) {
			if ( 'bb_test_redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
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
				'bbp_topic_content' => 'Discussion content',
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
}
