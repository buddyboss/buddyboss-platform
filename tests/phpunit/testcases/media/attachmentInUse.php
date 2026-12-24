<?php
/**
 * Composer attachment-in-use tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Tests for bb_draft_attachment_is_in_use(), the check that stops a composer
 * "remove file" request from deleting a file that is already posted.
 *
 * A restored draft lists its files as unsent uploads. Removing one (or
 * discarding the draft) sends media_delete_attachment, which used to delete
 * the file even when another tab had already posted it, taking the published
 * post with it. The handler now keeps any file whose bp_*_saved flag is set.
 *
 * The handler itself reads its input with filter_input( INPUT_POST ), which
 * ignores $_POST under the CLI, so it cannot be run in-process. These tests
 * cover the decision it delegates to; the browser cases cover the wiring.
 *
 * @group media
 * @group bb_drafts
 * @group PROD-11010
 */
class BB_Tests_Media_Attachment_In_Use extends BP_UnitTestCase {

	/**
	 * Create an attachment owned by $user_id with the given post meta.
	 *
	 * @param int   $user_id Owner.
	 * @param array $meta    Post meta to add.
	 *
	 * @return int Attachment ID.
	 */
	protected function make_attachment( $user_id, $meta = array() ) {
		$attachment_id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_author' => $user_id,
				'post_status' => 'inherit',
			)
		);

		foreach ( $meta as $key => $value ) {
			update_post_meta( $attachment_id, $key, $value );
		}

		return $attachment_id;
	}

	/**
	 * A published photo is kept.
	 */
	public function test_published_media_attachment_is_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment(
			$user_id,
			array(
				'bp_media_upload' => 1,
				'bp_media_saved'  => '1',
				'bp_media_id'     => 77,
			)
		);

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * Published documents and videos are kept too, not only photos.
	 */
	public function test_published_document_and_video_attachments_are_in_use() {
		$user_id  = self::factory()->user->create();
		$document = $this->make_attachment( $user_id, array( 'bp_document_saved' => '1' ) );
		$video    = $this->make_attachment( $user_id, array( 'bp_video_saved' => '1' ) );

		$this->assertTrue( bb_draft_attachment_is_in_use( $document, $user_id ), 'document' );
		$this->assertTrue( bb_draft_attachment_is_in_use( $video, $user_id ), 'video' );
	}

	/**
	 * A fresh upload that was never posted can still be deleted.
	 */
	public function test_unsaved_upload_is_not_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment(
			$user_id,
			array(
				'bp_media_upload' => 1,
				'bp_media_saved'  => '0',
			)
		);

		$this->assertFalse( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * A message upload gets a media row at upload time but stays unsaved
	 * until the message is sent; removing it before sending must still work.
	 */
	public function test_unsent_message_upload_with_media_id_is_not_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment(
			$user_id,
			array(
				'bp_media_upload' => 1,
				'bp_media_id'     => 91,
				'bp_media_saved'  => 0,
			)
		);

		$this->assertFalse( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * The check does not depend on who asks: a moderator removing a member's
	 * published file is refused the same way.
	 */
	public function test_published_attachment_is_in_use_for_a_moderator_request() {
		$owner         = self::factory()->user->create();
		$moderator     = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$attachment_id = $this->make_attachment( $owner, array( 'bp_media_saved' => '1' ) );

		self::set_current_user( $moderator );

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $owner ) );
	}

	/**
	 * Two forum drafts share a file through the shared reply modal; discarding
	 * one must not delete the file the other still shows.
	 */
	public function test_file_another_forum_draft_references_is_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );
		$entry         = wp_json_encode( array( array( 'id' => $attachment_id ) ) );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_5' => array( 'data' => array( 'bbp_media' => $entry ) ),
				'draft_reply_6' => array( 'data' => array( 'bbp_media' => $entry ) ),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * A file an activity draft row references is kept.
	 */
	public function test_file_an_activity_draft_references_is_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );

		bp_update_user_meta(
			$user_id,
			'draft_group_5',
			array(
				'data_key' => 'draft_group_5',
				'data'     => array( 'media' => array( array( 'id' => $attachment_id ) ) ),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * A file held for an evicted draft that was handed back to the browser is
	 * kept until the eviction window ends.
	 */
	public function test_eviction_protected_file_is_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment(
			$user_id,
			array(
				'bp_media_saved'      => '0',
				'bb_draft_evicted_at' => time(),
			)
		);

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * The owner's drafts decide, not the requester's: a moderator removing a
	 * file the member's draft still references is refused.
	 */
	public function test_owner_drafts_are_checked_for_a_moderator_request() {
		$owner         = self::factory()->user->create();
		$moderator     = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$attachment_id = $this->make_attachment( $owner, array( 'bp_media_saved' => '0' ) );

		bp_update_user_meta(
			$owner,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'document' => array( array( 'id' => $attachment_id ) ) ),
			)
		);
		bb_draft_flush_user_meta_sizes( $owner );
		self::set_current_user( $moderator );

		$this->assertTrue( bb_draft_attachment_is_in_use( $attachment_id, $owner ), 'owner' );
		$this->assertFalse( bb_draft_attachment_is_in_use( $attachment_id, $moderator ), 'a different user has no draft holding it' );
	}

	/**
	 * Drafts that reference other files do not keep this one.
	 */
	public function test_file_no_draft_references_is_not_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );
		$other_id      = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'media' => array( array( 'id' => $other_id ) ) ),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertFalse( bb_draft_attachment_is_in_use( $attachment_id, $user_id ) );
	}

	/**
	 * The bb_draft_attachment_is_in_use filter receives the decision and can
	 * protect files that carry their own marker.
	 */
	public function test_filter_can_mark_a_file_in_use() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );
		$seen          = array();

		$callback = function ( $in_use, $id, $owner ) use ( &$seen ) {
			$seen = array( $in_use, $id, $owner );
			return true;
		};

		add_filter( 'bb_draft_attachment_is_in_use', $callback, 10, 3 );
		$result = bb_draft_attachment_is_in_use( $attachment_id, $user_id );
		remove_filter( 'bb_draft_attachment_is_in_use', $callback, 10 );

		$this->assertTrue( $result );
		$this->assertSame( array( false, $attachment_id, $user_id ), $seen );
	}

	/**
	 * A group draft and a new-topic draft can be the requesting draft too: a
	 * file only that draft lists is not in use.
	 */
	public function test_requesting_group_or_topic_draft_is_not_counted() {
		$user_id = self::factory()->user->create();
		$group   = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );
		$topic   = $this->make_attachment( $user_id, array( 'bp_media_saved' => '0' ) );

		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data' => array( 'media' => array( array( 'id' => $group ) ) ) ) );
		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', array( 'draft_topic' => array( 'data' => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $topic ) ) ) ) ) ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertTrue( bb_draft_attachment_is_in_use( $group, $user_id ), 'Premise.' );
		$this->assertFalse( bb_draft_attachment_is_in_use( $group, $user_id, 'draft_group_5' ) );
		$this->assertTrue( bb_draft_attachment_is_in_use( $topic, $user_id ), 'Premise.' );
		$this->assertFalse( bb_draft_attachment_is_in_use( $topic, $user_id, 'draft_topic' ) );
	}
}
