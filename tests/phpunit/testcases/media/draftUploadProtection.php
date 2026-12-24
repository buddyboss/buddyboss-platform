<?php
/**
 * Draft composer upload protection tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Tests for bb_draft_protect_upload(), which marks a file uploaded from a
 * draft composer as a draft file the moment it uploads.
 *
 * Before, the mark arrived only with the first server draft save. A file whose
 * save never landed (mobile tab killed, crash, offline at close) had no mark,
 * the six-hourly orphan cron deleted it, and the draft restored from the
 * browser came back with a broken attachment.
 *
 * @group media
 * @group bb_drafts
 * @group PROD-11010
 */
class BB_Tests_Media_Draft_Upload_Protection extends BP_UnitTestCase {

	/**
	 * Uploading member.
	 *
	 * @var int
	 */
	protected $user_id;

	/**
	 * Set up.
	 */
	public function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create();
		self::set_current_user( $this->user_id );
		add_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * Tear down.
	 */
	public function tearDown(): void {
		unset( $_POST['bb_draft_upload'] );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'bb_draft_retention_days', '__return_zero' );

		parent::tearDown();
	}

	/**
	 * Create an unsaved BuddyBoss upload.
	 *
	 * @param int    $user_id Owner.
	 * @param string $date    Optional GMT upload date.
	 *
	 * @return WP_Post
	 */
	protected function make_upload( $user_id, $date = '' ) {
		$args = array(
			'post_type'   => 'attachment',
			'post_author' => $user_id,
			'post_status' => 'inherit',
		);

		if ( $date ) {
			$args['post_date']     = $date;
			$args['post_date_gmt'] = $date;
		}

		$attachment_id = self::factory()->post->create( $args );
		update_post_meta( $attachment_id, 'bp_media_upload', 1 );
		update_post_meta( $attachment_id, 'bp_media_saved', '0' );

		return get_post( $attachment_id );
	}

	/**
	 * Whether the attachment carries the draft mark.
	 *
	 * @param WP_Post $attachment Attachment.
	 *
	 * @return bool
	 */
	protected function is_marked( $attachment ) {
		return '1' === get_post_meta( $attachment->ID, 'bb_media_draft', true );
	}

	/**
	 * A composer upload that sends the flag is marked at once.
	 */
	public function test_flagged_photo_upload_is_marked() {
		$attachment               = $this->make_upload( $this->user_id );
		$_POST['bb_draft_upload'] = '1';

		do_action( 'bb_media_upload', $attachment );

		$this->assertTrue( $this->is_marked( $attachment ) );
	}

	/**
	 * Document and video uploads (fired by the add-on) are marked too.
	 */
	public function test_flagged_document_and_video_uploads_are_marked() {
		$document                 = $this->make_upload( $this->user_id );
		$video                    = $this->make_upload( $this->user_id );
		$_POST['bb_draft_upload'] = '1';

		do_action( 'bb_document_upload', $document );
		do_action( 'bb_video_upload', $video );

		$this->assertTrue( $this->is_marked( $document ), 'document' );
		$this->assertTrue( $this->is_marked( $video ), 'video' );
	}

	/**
	 * Album, message and comment uploads send no flag and stay unmarked, so
	 * the orphan cron still reaps them.
	 */
	public function test_upload_without_flag_is_not_marked() {
		$attachment = $this->make_upload( $this->user_id );

		do_action( 'bb_media_upload', $attachment );

		$this->assertFalse( $this->is_marked( $attachment ) );
	}

	/**
	 * Only the AJAX upload handlers mark; a stray flag on another request does not.
	 */
	public function test_flag_outside_ajax_is_ignored() {
		$attachment               = $this->make_upload( $this->user_id );
		$_POST['bb_draft_upload'] = '1';
		remove_filter( 'wp_doing_ajax', '__return_true' );

		do_action( 'bb_media_upload', $attachment );

		$this->assertFalse( $this->is_marked( $attachment ) );
	}

	/**
	 * With draft expiry off, drafts (the browser copy included) are kept for
	 * ever, so their uploads are marked too: the six-hour cron must not delete
	 * the file of a draft that was never saved to the server.
	 */
	public function test_upload_is_marked_when_draft_expiry_is_off() {
		$attachment               = $this->make_upload( $this->user_id, gmdate( 'Y-m-d H:i:s', time() - 7 * HOUR_IN_SECONDS ) );
		$_POST['bb_draft_upload'] = '1';
		add_filter( 'bb_draft_retention_days', '__return_zero' );

		do_action( 'bb_media_upload', $attachment );

		$this->assertTrue( $this->is_marked( $attachment ) );

		bp_media_delete_orphaned_attachments();

		$this->assertNotNull( get_post( $attachment->ID ), 'The six-hour cron keeps it.' );
	}

	/**
	 * Publishing a marked upload drops its mark, whether or not a stored draft
	 * ever held it (a post published before its first autosave).
	 */
	public function test_publishing_a_marked_upload_drops_its_mark() {
		$attachment               = $this->make_upload( $this->user_id );
		$_POST['bb_draft_upload'] = '1';

		do_action( 'bb_media_upload', $attachment );
		$this->assertTrue( $this->is_marked( $attachment ), 'Premise: marked at upload.' );

		update_post_meta( $attachment->ID, 'bp_media_saved', true );

		$this->assertFalse( $this->is_marked( $attachment ) );
	}

	/**
	 * The saved flag written as '0' (upload time) keeps the mark, and the
	 * feature-image saved flag drops the feature-image mark.
	 */
	public function test_only_a_published_flag_drops_the_mark() {
		$attachment = $this->make_upload( $this->user_id );
		update_post_meta( $attachment->ID, 'bb_media_draft', '1' );
		update_post_meta( $attachment->ID, 'bp_media_saved', '0' );

		$this->assertTrue( $this->is_marked( $attachment ), 'An unsaved flag keeps the mark.' );

		update_post_meta( $attachment->ID, 'bb_activity_post_feature_image_draft', '1' );
		update_post_meta( $attachment->ID, 'bb_activity_post_feature_image_saved', '1' );

		$this->assertSame( '', get_post_meta( $attachment->ID, 'bb_activity_post_feature_image_draft', true ) );
		$this->assertTrue( $this->is_marked( $attachment ), 'The media mark is not the feature image\'s to drop.' );
	}

	/**
	 * A member cannot mark someone else's file.
	 */
	public function test_other_members_file_is_not_marked() {
		$attachment               = $this->make_upload( self::factory()->user->create() );
		$_POST['bb_draft_upload'] = '1';

		do_action( 'bb_media_upload', $attachment );

		$this->assertFalse( $this->is_marked( $attachment ) );
	}

	/**
	 * The orphan cron spares a flagged composer upload whose draft never
	 * reached the server, and still reaps an unflagged one of the same age.
	 */
	public function test_orphan_cron_spares_a_flagged_upload() {
		$seven_hours_ago = gmdate( 'Y-m-d H:i:s', time() - 7 * HOUR_IN_SECONDS );
		$flagged         = $this->make_upload( $this->user_id, $seven_hours_ago );
		$unflagged       = $this->make_upload( $this->user_id, $seven_hours_ago );

		$_POST['bb_draft_upload'] = '1';
		do_action( 'bb_media_upload', $flagged );
		unset( $_POST['bb_draft_upload'] );
		do_action( 'bb_media_upload', $unflagged );

		bp_media_delete_orphaned_attachments();

		$this->assertNotNull( get_post( $flagged->ID ), 'flagged upload kept' );
		$this->assertNull( get_post( $unflagged->ID ), 'unflagged upload reaped' );
	}

	/**
	 * Posting a document or a video drops its draft mark too; an unsent flag
	 * written after the mark keeps it.
	 */
	public function test_posting_a_document_or_video_drops_its_mark() {
		foreach ( array( 'bp_document_saved', 'bp_video_saved' ) as $flag ) {
			$attachment = $this->make_upload( $this->user_id );
			update_post_meta( $attachment->ID, 'bb_media_draft', '1' );

			update_post_meta( $attachment->ID, $flag, '0' );
			$this->assertTrue( $this->is_marked( $attachment ), $flag . ' unsent' );

			update_post_meta( $attachment->ID, $flag, '1' );
			$this->assertFalse( $this->is_marked( $attachment ), $flag . ' posted' );
		}
	}
}
