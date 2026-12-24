<?php
/**
 * Composer "remove file" AJAX handler tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Drives bp_nouveau_ajax_media_delete_attachment() (action
 * media_delete_attachment) in-process, so removing the in-use guard from the
 * handler, or moving it after the delete, turns these tests red.
 *
 * @group media
 * @group bb_drafts
 * @group PROD-11010
 */
class BB_Tests_Media_Delete_Attachment_Ajax extends BP_UnitTestCase {

	/**
	 * JSON echoed by the handler before wp_die().
	 *
	 * @var string
	 */
	protected $last_response = '';

	/**
	 * Saved error_reporting level.
	 *
	 * @var int
	 */
	protected $error_level = 0;

	/**
	 * Route wp_die() through a throwing handler.
	 */
	public function set_up() {
		parent::set_up();

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );

		$this->error_level = error_reporting();
		error_reporting( $this->error_level & ~E_WARNING );
	}

	/**
	 * Restore globals.
	 */
	public function tear_down() {
		$_POST    = array();
		$_REQUEST = array();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		error_reporting( $this->error_level );

		parent::tear_down();
	}

	/**
	 * The wp_die() handler.
	 *
	 * @return array
	 */
	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	/**
	 * Capture output and unwind.
	 *
	 * @param string $message Message.
	 *
	 * @throws WPAjaxDieContinueException Always.
	 */
	public function die_handler( $message ) {
		$this->last_response .= ob_get_clean();
		throw new WPAjaxDieContinueException( is_scalar( $message ) ? (string) $message : '' );
	}

	/**
	 * Call the handler as $user_id.
	 *
	 * @param int   $user_id Acting member.
	 * @param int   $id      Attachment ID.
	 * @param array $extra   Extra request fields.
	 * @return array|null Decoded response.
	 */
	protected function remove_file( $user_id, $id, $extra = array() ) {
		self::set_current_user( $user_id );

		$_POST    = array_merge(
			array(
				'action'   => 'media_delete_attachment',
				'_wpnonce' => wp_create_nonce( 'bp_nouveau_media' ),
				'id'       => (string) $id,
			),
			$extra
		);
		$_REQUEST = $_POST;

		$this->last_response = '';

		ob_start();
		try {
			bp_nouveau_ajax_media_delete_attachment();
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			unset( $e );
		}

		if ( '' === $this->last_response && ob_get_level() > 0 ) {
			$this->last_response = ob_get_clean();
		}

		return json_decode( $this->last_response, true );
	}

	/**
	 * Request fields of a composer that shows $key at revision $base.
	 *
	 * @param string $key  Draft key.
	 * @param string $base Optional. Revisions the composer is built on.
	 * @return array
	 */
	protected function from_draft( $key, $base = 'revAAAAAAAA' ) {
		return array(
			'bb_draft_key'  => $key,
			'bb_draft_base' => $base,
		);
	}

	/**
	 * An attachment owned by $user_id.
	 *
	 * @param int   $user_id Owner.
	 * @param array $meta    Post meta.
	 * @return int
	 */
	protected function make_attachment( $user_id, $meta = array() ) {
		$id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_author' => $user_id,
				'post_status' => 'inherit',
			)
		);

		update_post_meta( $id, 'bp_media_upload', 1 );
		update_post_meta( $id, 'bp_media_saved', '0' );

		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}

		return $id;
	}

	/**
	 * Store an activity draft under $meta_key listing $ids.
	 *
	 * @param int    $user_id  Member.
	 * @param string $meta_key Draft key.
	 * @param int[]  $ids      Attachment IDs.
	 */
	protected function store_activity_draft( $user_id, $meta_key, $ids ) {
		bp_update_user_meta(
			$user_id,
			$meta_key,
			array(
				'data_key'   => $meta_key,
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array(
					'content' => 'draft',
					'media'   => array_map(
						function ( $id ) {
							return array( 'id' => $id );
						},
						$ids
					),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );
	}

	/**
	 * Store forum inner drafts listing $ids.
	 *
	 * @param int   $user_id Member.
	 * @param array $entries Inner key => attachment IDs.
	 */
	protected function store_forum_drafts( $user_id, $entries ) {
		$row = array();

		foreach ( $entries as $key => $ids ) {
			$row[ $key ] = array(
				'data_key'   => $key,
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array(
					'bbp_reply_content' => 'reply',
					'bbp_media'         => wp_json_encode(
						array_map(
							function ( $id ) {
								return array( 'id' => $id );
							},
							$ids
						)
					),
				),
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $row );
		bb_draft_flush_user_meta_sizes( $user_id );
	}

	/**
	 * A file another tab already posted is kept, and the handler still
	 * answers success.
	 */
	public function test_published_file_is_kept() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id, array( 'bp_media_saved' => '1' ) );

		$response = $this->remove_file( $user_id, $id );

		$this->assertTrue( $response['success'] );
		$this->assertNotNull( get_post( $id ), 'The published file survives.' );
	}

	/**
	 * A file another stored draft still lists is kept.
	 */
	public function test_file_another_draft_uses_is_kept() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id );
		$this->store_forum_drafts(
			$user_id,
			array(
				'draft_reply_1' => array( $id ),
				'draft_reply_2' => array( $id ),
			)
		);

		$response = $this->remove_file( $user_id, $id, $this->from_draft( 'draft_reply_1' ) );

		$this->assertTrue( $response['success'] );
		$this->assertNotNull( get_post( $id ), 'Reply 2 still uses it.' );
	}

	/**
	 * Regression check: a just-uploaded file no draft lists is deleted.
	 */
	public function test_unsent_upload_is_deleted() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id );

		$response = $this->remove_file( $user_id, $id );

		$this->assertTrue( $response['success'] );
		$this->assertNull( get_post( $id ) );
	}

	/**
	 * After the first autosave, "Remove file" from the activity composer
	 * deletes a file only its own draft lists, when the composer names it.
	 */
	public function test_file_only_the_requesting_activity_draft_lists_is_deleted() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id, array( 'bb_media_draft' => '1' ) );
		$this->store_activity_draft( $user_id, 'draft_user', array( $id ) );

		$response = $this->remove_file( $user_id, $id, $this->from_draft( 'draft_user' ) );

		$this->assertTrue( $response['success'] );
		$this->assertNull( get_post( $id ), 'Deleted now, not after the retention window.' );
	}

	/**
	 * Without the key (an older cached script) the file is kept, as before.
	 */
	public function test_without_a_draft_key_a_file_its_draft_lists_is_kept() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id, array( 'bb_media_draft' => '1' ) );
		$this->store_activity_draft( $user_id, 'draft_user', array( $id ) );

		$this->remove_file( $user_id, $id );

		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * Forum Discard Draft: a file only the discarded reply lists is deleted,
	 * even when the delete reaches the server before the discard.
	 */
	public function test_file_only_the_requesting_forum_draft_lists_is_deleted() {
		$user_id = self::factory()->user->create();
		$only    = $this->make_attachment( $user_id );
		$shared  = $this->make_attachment( $user_id );
		$this->store_forum_drafts(
			$user_id,
			array(
				'draft_reply_1' => array( $only, $shared ),
				'draft_reply_2' => array( $shared ),
			)
		);
		$this->store_activity_draft( $user_id, 'draft_group_4', array() );

		$this->remove_file( $user_id, $only, $this->from_draft( 'draft_reply_1' ) );
		$this->remove_file( $user_id, $shared, $this->from_draft( 'draft_reply_1' ) );

		$this->assertNull( get_post( $only ) );
		$this->assertNotNull( get_post( $shared ), 'Its sibling reply still uses it.' );
	}

	/**
	 * A reply to a reply drafts under draft_reply_{topic}_{reply}; a file only
	 * that draft lists is deleted too, and a sibling's file is still kept.
	 */
	public function test_file_only_the_requesting_nested_reply_draft_lists_is_deleted() {
		$user_id = self::factory()->user->create();
		$only    = $this->make_attachment( $user_id );
		$shared  = $this->make_attachment( $user_id );
		$this->store_forum_drafts(
			$user_id,
			array(
				'draft_reply_12_34' => array( $only, $shared ),
				'draft_reply_12'    => array( $shared ),
			)
		);

		$this->remove_file( $user_id, $only, $this->from_draft( 'draft_reply_12_34' ) );
		$this->remove_file( $user_id, $shared, $this->from_draft( 'draft_reply_12_34' ) );

		$this->assertNull( get_post( $only ) );
		$this->assertNotNull( get_post( $shared ), 'The topic-level reply draft still uses it.' );
	}

	/**
	 * A file in the requesting activity draft that another activity draft
	 * also lists is kept.
	 */
	public function test_file_shared_with_another_activity_draft_is_kept() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id );
		$this->store_activity_draft( $user_id, 'draft_user', array( $id ) );
		$this->store_activity_draft( $user_id, 'draft_group_7', array( $id ) );

		$this->remove_file( $user_id, $id, $this->from_draft( 'draft_user' ) );

		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * A moderator's request cannot set the owner's draft aside: the key is
	 * honoured for the owner only.
	 */
	public function test_moderator_key_does_not_set_the_owners_draft_aside() {
		$owner = self::factory()->user->create();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$id    = $this->make_attachment( $owner );
		$this->store_activity_draft( $owner, 'draft_user', array( $id ) );

		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}

		$this->remove_file( $admin, $id, $this->from_draft( 'draft_user' ) );

		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * Someone else's file is refused.
	 */
	public function test_other_members_file_is_refused() {
		$owner = self::factory()->user->create();
		$other = self::factory()->user->create();
		$id    = $this->make_attachment( $owner );

		$response = $this->remove_file( $other, $id );

		$this->assertFalse( $response['success'] );
		$this->assertNotNull( get_post( $id ) );
	}

	/**
	 * Another tab or device has saved a newer version of the draft. That
	 * version may still use the file, so it is kept.
	 */
	public function test_file_is_kept_when_the_stored_draft_is_newer() {
		$user_id  = self::factory()->user->create();
		$activity = $this->make_attachment( $user_id );
		$forum    = $this->make_attachment( $user_id );
		$this->store_activity_draft( $user_id, 'draft_user', array( $activity ) );
		$this->store_forum_drafts( $user_id, array( 'draft_reply_1' => array( $forum ) ) );

		$this->remove_file( $user_id, $activity, $this->from_draft( 'draft_user', 'revOLDEROLD' ) );
		$this->remove_file( $user_id, $forum, $this->from_draft( 'draft_reply_1', 'none,revOLDEROLD' ) );

		$this->assertNotNull( get_post( $activity ), 'activity' );
		$this->assertNotNull( get_post( $forum ), 'forum' );
	}

	/**
	 * The version check reads the database, not this request's cached copy.
	 */
	public function test_stored_revision_is_read_from_the_database() {
		global $wpdb;

		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id );
		$this->store_activity_draft( $user_id, 'draft_user', array( $id ) );

		// Sign in first: that reloads the member's meta.
		self::set_current_user( $user_id );
		$newer               = bp_get_user_meta( $user_id, 'draft_user', true );
		$newer['_draft_rev'] = 'revBBBBBBBB';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- another request's save.
		$wpdb->update( $wpdb->usermeta, array( 'meta_value' => maybe_serialize( $newer ) ), array( 'user_id' => $user_id, 'meta_key' => 'draft_user' ) );

		$cached = bp_get_user_meta( $user_id, 'draft_user', true );
		$_POST  = $this->from_draft( 'draft_user' );

		$this->assertSame( 'revAAAAAAAA', $cached['_draft_rev'], 'Premise: this request still has the older copy.' );
		$this->assertSame( '', bb_draft_removal_request_key( $user_id ) );
	}

	/**
	 * A request that names a draft but sends no revisions sets nothing aside,
	 * and so does one that names no draft key.
	 */
	public function test_file_is_kept_without_revisions_or_with_another_key() {
		$user_id = self::factory()->user->create();
		$id      = $this->make_attachment( $user_id );
		$this->store_activity_draft( $user_id, 'draft_user', array( $id ) );

		$this->remove_file( $user_id, $id, array( 'bb_draft_key' => 'draft_user' ) );
		$this->assertNotNull( get_post( $id ), 'no revisions' );

		$this->remove_file( $user_id, $id, $this->from_draft( 'wp_capabilities' ) );
		$this->assertNotNull( get_post( $id ), 'not a draft key' );
	}
}
