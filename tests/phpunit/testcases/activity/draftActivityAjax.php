<?php
/**
 * Tests for the activity draft AJAX handler's data_key allowlist (PROD-10561).
 *
 * The handler bb_nouveau_ajax_post_draft_activity() writes and deletes a usermeta
 * row named by the client's draft_activity[data_key]. Without an allowlist a member
 * could name wp_capabilities (or any other meta key) and overwrite their own role.
 * These tests pin the gate added in PROD-10561: only draft_user, draft_user_{id}
 * and draft_group_{id} are accepted; every other key is refused and nothing is written.
 *
 * @group activity
 * @group bb_activity_draft
 * @group PROD-10561
 */
class BB_Tests_Activity_Draft_Ajax extends BP_UnitTestCase {

	/**
	 * Captured JSON echoed by the handler before it called wp_die().
	 *
	 * @var string
	 */
	protected $last_response = '';

	/**
	 * Saved error_reporting level, restored on tear down.
	 *
	 * @var int
	 */
	protected $error_level = 0;

	/**
	 * Pretend to be an AJAX request and route wp_die() through a handler that
	 * throws instead of exiting, so the handler under test can be invoked in
	 * process and its JSON payload inspected.
	 */
	public function set_up() {
		parent::set_up();

		// Filter rather than define( 'DOING_AJAX' ): a constant would leak into every later test.
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );

		// wp_send_json_* prints headers; suppress the "headers already sent" warning.
		$this->error_level = error_reporting();
		error_reporting( $this->error_level & ~E_WARNING );
	}

	/**
	 * Restore request globals, the wp_die() handler and error reporting.
	 */
	public function tear_down() {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		error_reporting( $this->error_level );

		parent::tear_down();
	}

	/**
	 * Route wp_die() to the throwing handler below.
	 *
	 * @return array
	 */
	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	/**
	 * Capture the echoed JSON and stop execution without exiting the process.
	 *
	 * @param string|WP_Error $message wp_die() message (unused).
	 *
	 * @throws WPAjaxDieContinueException Always, to unwind back to the test body.
	 */
	public function die_handler( $message ) {
		$this->last_response .= ob_get_clean();
		throw new WPAjaxDieContinueException( is_scalar( $message ) ? (string) $message : '' );
	}

	/**
	 * Build the request globals and invoke the draft handler, returning the
	 * decoded JSON response ( array with 'success' and optional 'data' ).
	 *
	 * @param int   $user_id Acting (logged-in) member.
	 * @param mixed $draft   draft_activity payload - encoded to JSON when not already a string.
	 *
	 * @return array|null
	 */
	protected function invoke_draft_handler( $user_id, $draft, $extra = array() ) {
		return $this->invoke_handler( 'bb_nouveau_ajax_post_draft_activity', 'draft_activity', '_wpnonce_post_draft', 'post_draft_activity', $user_id, $draft, $extra );
	}

	/**
	 * Invoke the forum topic/reply draft handler.
	 *
	 * @param int   $user_id Acting (logged-in) member.
	 * @param mixed $draft   draft_topic_reply payload.
	 *
	 * @return array|null
	 */
	protected function invoke_forum_draft_handler( $user_id, $draft, $extra = array() ) {
		return $this->invoke_handler( 'bb_post_topic_reply_draft', 'draft_topic_reply', '_wpnonce_post_topic_reply_draft', 'post_topic_reply_draft_data', $user_id, $draft, $extra );
	}

	/**
	 * Build the request globals for a draft handler, run it and decode its JSON.
	 *
	 * @param callable $handler      Handler function.
	 * @param string   $field        Request field carrying the draft JSON.
	 * @param string   $nonce_field  Request field carrying the nonce.
	 * @param string   $nonce_action Nonce action.
	 * @param int      $user_id      Acting (logged-in) member.
	 * @param mixed    $draft        Draft payload - encoded to JSON when not already a string.
	 * @param array    $extra        Optional. Extra request fields (e.g. bb_draft_base).
	 *
	 * @return array|null
	 */
	protected function invoke_handler( $handler, $field, $nonce_field, $nonce_action, $user_id, $draft, $extra = array() ) {
		self::set_current_user( $user_id );

		$payload = is_string( $draft ) ? $draft : wp_json_encode( $draft );

		// Real requests arrive slashed (wp_magic_quotes); both handlers stripslashes() the JSON.
		$_POST    = array(
			$nonce_field => wp_create_nonce( $nonce_action ),
			$field       => wp_slash( $payload ),
		);
		$_POST    = array_merge( $_POST, wp_slash( $extra ) );
		$_REQUEST = $_POST;

		$this->last_response = '';

		ob_start();
		try {
			call_user_func( $handler );
		} catch ( WPAjaxDieContinueException $e ) {
			// Expected: the handler ended via wp_send_json_*.
		} catch ( WPAjaxDieStopException $e ) {
			// A bare wp_send_json_error() with no body also stops here.
			if ( '' === $this->last_response && ob_get_level() > 0 ) {
				$this->last_response = ob_get_clean();
			}
		}

		if ( '' === $this->last_response && ob_get_level() > 0 ) {
			$this->last_response = ob_get_clean();
		}

		return json_decode( $this->last_response, true );
	}

	/**
	 * The capabilities usermeta key for this install (wp_capabilities in
	 * production, {prefix}capabilities in the test DB). Writing the attack
	 * payload here is what actually flips a role, so the escalation tests target
	 * this key to stay mutation-proof: revert the allowlist and the role changes.
	 *
	 * @return string
	 */
	protected function capabilities_meta_key() {
		global $wpdb;

		return $wpdb->get_blog_prefix() . 'capabilities';
	}

	/**
	 * The exact key from the Patchstack report is refused outright.
	 */
	public function test_update_rejects_literal_wp_capabilities_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'      => 'wp_capabilities',
				'object'        => 'user',
				'post_action'   => 'update',
				'administrator' => true,
			)
		);

		$this->assertIsArray( $response );
		$this->assertFalse( $response['success'], 'The crafted draft save must be refused.' );
	}

	/**
	 * A subscriber cannot grant themselves Administrator by naming the live
	 * capabilities key.
	 *
	 * Core PROD-10561 regression: reverting the allowlist lets the handler write
	 * the submitted payload to the capabilities row, after which
	 * user_can( $id, 'manage_options' ) is true and these assertions fail.
	 */
	public function test_update_cannot_escalate_role_via_capabilities_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'      => $this->capabilities_meta_key(),
				'object'        => 'user',
				'post_action'   => 'update',
				'administrator' => true,
			)
		);

		$this->assertIsArray( $response );
		$this->assertFalse( $response['success'], 'The crafted draft save must be refused.' );

		// Role is unchanged: still a subscriber, never an administrator.
		$user = new WP_User( $user_id );
		$this->assertContains( 'subscriber', (array) $user->roles );
		$this->assertNotContains( 'administrator', (array) $user->roles );
		$this->assertFalse( user_can( $user_id, 'manage_options' ) );
	}

	/**
	 * The discard branch is gated too: a crafted delete cannot strip the member's
	 * own capabilities row (which would remove their role).
	 */
	public function test_discard_cannot_delete_capabilities_row() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => $this->capabilities_meta_key(),
				'object'      => 'user',
				'post_action' => 'discard',
			)
		);

		$this->assertIsArray( $response );
		$this->assertFalse( $response['success'], 'The crafted draft discard must be refused.' );

		// The capabilities row still exists and still carries the subscriber role.
		$user = new WP_User( $user_id );
		$this->assertContains( 'subscriber', (array) $user->roles );
		$this->assertTrue( user_can( $user_id, 'read' ) );
	}

	/**
	 * A non-scalar data_key (crafted array) is rejected cleanly, with no write.
	 */
	public function test_update_rejects_non_scalar_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => array( 'wp_capabilities' ),
				'object'      => 'user',
				'post_action' => 'update',
			)
		);

		$this->assertIsArray( $response );
		$this->assertFalse( $response['success'] );
		// Pin that the allowlist gate itself rejected it (not a coincidental downstream
		// failure): the crafted array key coerces to '' and is refused with the gate's
		// own message. user_can() here would be invariant, so assert the message instead.
		$this->assertSame( 'Your draft could not be saved. Please copy your text before leaving this page.', $response['data']['message'] ?? '' );
	}

	/**
	 * The legitimate draft_user key still saves - the allowlist does not break the
	 * composer's normal save path.
	 */
	public function test_update_allows_draft_user_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array( 'content' => 'hello draft' ),
			)
		);

		$this->assertIsArray( $response );
		$this->assertTrue( $response['success'], 'A valid draft_user save must succeed.' );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertIsArray( $stored );
		$this->assertSame( 'draft_user', $stored['data_key'] );
	}

	/**
	 * The legitimate draft_user_{id} key (profile composer on another member's
	 * wall) is accepted.
	 */
	public function test_update_allows_draft_user_suffixed_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user_' . $user_id,
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array( 'content' => 'hello wall draft' ),
			)
		);

		$this->assertIsArray( $response );
		$this->assertTrue( $response['success'] );
		$this->assertIsArray( bp_get_user_meta( $user_id, 'draft_user_' . $user_id, true ) );
	}

	/**
	 * The legitimate draft_group_{id} key (group activity composer) is accepted.
	 *
	 * Pins the `group` arm of the allowlist: narrowing the regex to user-only keys
	 * would silently break group-activity drafts for every community, and this is
	 * the only test that would then go red.
	 */
	public function test_update_allows_draft_group_suffixed_key() {
		$user_id  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$group_id = self::factory()->group->create( array( 'creator_id' => $user_id ) );

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_group_' . $group_id,
				'object'      => 'group',
				'post_action' => 'update',
				// The composer always sends the group it posts to; the save path
				// checks the key against it and against the member's posting rights.
				'data'        => array(
					'content' => 'hello group draft',
					'item_id' => $group_id,
				),
			)
		);

		$this->assertIsArray( $response );
		$this->assertTrue( $response['success'], 'A valid draft_group_{id} save must succeed.' );
		$this->assertIsArray( bp_get_user_meta( $user_id, 'draft_group_' . $group_id, true ) );
	}

	/**
	 * Create an attachment uploaded by the given user.
	 *
	 * @param int $author_id Uploader.
	 *
	 * @return int Attachment ID.
	 */
	protected function create_attachment_for( $author_id ) {
		return self::factory()->attachment->create(
			array(
				'post_author'    => $author_id,
				'post_mime_type' => 'image/jpeg',
				'file'           => 'draft-test.jpg',
			)
		);
	}

	/**
	 * The draft attachment helper accepts only attachments the user uploaded.
	 */
	public function test_user_can_manage_draft_attachment_helper() {
		$owner    = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$other    = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$attached = $this->create_attachment_for( $owner );
		$post_id  = self::factory()->post->create( array( 'post_author' => $owner ) );

		$this->assertTrue( bb_user_can_manage_draft_attachment( $attached, false, $owner ) );
		$this->assertTrue( bb_user_can_manage_draft_attachment( $attached, true, $owner ), 'An unsaved own upload may be deleted.' );
		$this->assertFalse( bb_user_can_manage_draft_attachment( $attached, false, $other ), 'Another user does not own it.' );
		$this->assertFalse( bb_user_can_manage_draft_attachment( $post_id, false, $owner ), 'A non-attachment post is never a draft attachment.' );
		$this->assertFalse( bb_user_can_manage_draft_attachment( 0, false, $owner ) );
		$this->assertFalse( bb_user_can_manage_draft_attachment( -1 * $attached, false, $owner ), 'Negative IDs are not normalised to a real ID.' );
		$this->assertFalse( bb_user_can_manage_draft_attachment( array( $attached ), false, $owner ) );
	}

	/**
	 * An own upload already linked to a saved item may be flagged but never deleted.
	 *
	 * A stale draft can still name an upload after it was posted; discarding that
	 * draft must not delete the now-published file.
	 */
	public function test_user_can_manage_draft_attachment_refuses_delete_of_saved_uploads() {
		$owner = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		foreach ( array( 'bp_media_id', 'bp_document_id', 'bp_video_id', 'bb_activity_id' ) as $meta_key ) {
			$attached = $this->create_attachment_for( $owner );
			update_post_meta( $attached, $meta_key, 123 );

			$this->assertTrue( bb_user_can_manage_draft_attachment( $attached, false, $owner ), "{$meta_key}: flagging is still allowed." );
			$this->assertFalse( bb_user_can_manage_draft_attachment( $attached, true, $owner ), "{$meta_key}: a saved upload is not deletable." );
		}
	}

	/**
	 * Discarding an activity draft cannot delete another user's attachments.
	 *
	 * Before the ownership check, any member could name arbitrary attachment IDs in
	 * data.media/document/video and have them permanently deleted.
	 */
	public function test_discard_does_not_delete_foreign_attachments() {
		$victim   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$attacker = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$foreign_media    = $this->create_attachment_for( $victim );
		$foreign_document = $this->create_attachment_for( $victim );
		$foreign_video    = $this->create_attachment_for( $victim );
		$foreign_image    = $this->create_attachment_for( $victim );

		$response = $this->invoke_draft_handler(
			$attacker,
			array(
				'data_key'                        => 'draft_user',
				'object'                          => 'user',
				'post_action'                     => 'discard',
				'delete_media'                    => 'true',
				'allow_delete_post_feature_image' => true,
				'data'                            => array(
					'media'                          => array( array( 'id' => $foreign_media ) ),
					'document'                       => array( array( 'id' => $foreign_document ) ),
					'video'                          => array( array( 'id' => $foreign_video ) ),
					'bb_activity_post_feature_image' => array( 'id' => $foreign_image ),
				),
			)
		);

		$this->assertIsArray( $response );
		foreach ( array( $foreign_media, $foreign_document, $foreign_video, $foreign_image ) as $attachment_id ) {
			$this->assertInstanceOf( 'WP_Post', get_post( $attachment_id ), "Attachment {$attachment_id} must survive." );
		}
	}

	/**
	 * Discarding still deletes the member's own uploads - the normal composer path.
	 *
	 * The discard reads the attachment list from the STORED draft, never from the
	 * request, so the upload is saved into the draft first.
	 */
	public function test_discard_deletes_own_attachments() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$own     = $this->create_attachment_for( $user_id );

		$this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array( 'media' => array( array( 'id' => $own ) ) ),
			)
		);

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'     => 'draft_user',
				'object'       => 'user',
				'post_action'  => 'discard',
				'delete_media' => 'true',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertNull( get_post( $own ), 'The member\'s own draft upload is cleaned up.' );
	}

	/**
	 * Discarding never deletes an own upload that is already linked to saved media.
	 *
	 * A stale draft can still list a file the member has since posted; deleting it
	 * would remove the photo from the published activity.
	 */
	public function test_discard_keeps_own_attachment_linked_to_saved_media() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted  = $this->create_attachment_for( $user_id );

		$this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array( 'media' => array( array( 'id' => $posted ) ) ),
			)
		);

		update_post_meta( $posted, 'bp_media_id', 123 );

		$this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'     => 'draft_user',
				'object'       => 'user',
				'post_action'  => 'discard',
				'delete_media' => 'true',
			)
		);

		$this->assertInstanceOf( 'WP_Post', get_post( $posted ), 'A posted attachment must survive the discard.' );
	}

	/**
	 * Saving a draft only flags the member's own uploads as draft media.
	 */
	public function test_update_flags_only_own_attachments_as_draft() {
		$victim  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$own     = $this->create_attachment_for( $user_id );
		$foreign = $this->create_attachment_for( $victim );

		$this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array( 'media' => array( array( 'id' => $own ), array( 'id' => $foreign ) ) ),
			)
		);

		$this->assertSame( '1', get_post_meta( $own, 'bb_media_draft', true ) );
		$this->assertSame( '', get_post_meta( $foreign, 'bb_media_draft', true ), 'Foreign attachments are not tampered with.' );
	}

	/**
	 * Re-saving a forum draft must never delete or flag another member's file.
	 *
	 * The handler used to delete attachments named in the previously stored draft
	 * whenever the same data_key was saved again. Those IDs came from the client
	 * on the earlier request, so a two-step request could delete any file.
	 */
	public function test_forum_draft_resave_does_not_delete_foreign_attachments() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$victim   = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$attacker = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$foreign  = $this->create_attachment_for( $victim );
		$own      = $this->create_attachment_for( $attacker );

		// The whole entry is stored as sent, and the re-save delete loop reads
		// bbp_media from its top level - so that is where an attacker puts it.
		$draft = array(
			'data_key'    => 'draft_topic',
			'object'      => 'topic',
			'post_action' => 'update',
			'bbp_media'   => wp_json_encode(
				array(
					array( 'id' => $foreign ),
					array( 'id' => $own ),
				)
			),
		);

		// Step 1 plants the IDs in the stored draft; step 2 re-saves the same key.
		$this->invoke_forum_draft_handler( $attacker, $draft );
		$this->invoke_forum_draft_handler( $attacker, $draft );

		$this->assertInstanceOf( 'WP_Post', get_post( $foreign ), 'The victim\'s attachment must survive.' );
		$this->assertSame( '', get_post_meta( $foreign, 'bb_media_draft', true ), 'A foreign attachment is never flagged as draft media.' );

		// A re-save no longer hard-deletes anything: attachments a draft stops
		// referencing lose their draft stamp and the orphan cron reaps them.
		$this->assertInstanceOf( 'WP_Post', get_post( $own ), 'A re-save does not hard-delete the member\'s upload.' );
	}

	/**
	 * Save a draft_user activity draft with a given revision and base.
	 *
	 * @param int         $user_id Member.
	 * @param string      $content Draft text.
	 * @param string      $rev     Revision id the client generated.
	 * @param string|null $base    Base list, or null to send none.
	 * @return array|null
	 */
	protected function save_rev_draft( $user_id, $content, $rev, $base = null ) {
		return $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'content' => $content ),
			),
			null === $base ? array() : array( 'bb_draft_base' => $base )
		);
	}

	/**
	 * A composer that never saw the stored draft cannot overwrite it (V02/V05).
	 */
	public function test_save_over_an_unseen_or_newer_draft_is_refused() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->assertTrue( $this->save_rev_draft( $user_id, 'original', 'revAAAAAAAA' )['success'], 'Premise: a client sending no base is not checked.' );

		foreach ( array( 'none', 'revOLDOLDOLD', 'none,revOLDOLDOLD' ) as $base ) {
			$response = $this->save_rev_draft( $user_id, 'overwrite ' . $base, 'revBBBBBBBB', $base );

			$this->assertFalse( $response['success'], "Base '{$base}' does not include the stored revision, so the save is refused." );
			$this->assertTrue( $response['data']['conflict'] );
			$this->assertSame( 'original', $response['data']['draft_activity']['data']['content'], 'The stored draft comes back so the browser can keep it.' );
		}

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertSame( 'original', $stored['data']['content'], 'The stored draft survives every refused save.' );

		$accepted = $this->save_rev_draft( $user_id, 'edited', 'revCCCCCCCC', 'revOLDOLDOLD,revAAAAAAAA' );
		$this->assertTrue( $accepted['success'], 'A base that includes the stored revision is accepted.' );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertSame( 'edited', $stored['data']['content'] );
		$this->assertSame( 'revCCCCCCCC', $stored['_draft_rev'], 'The revision the client sent is stored.' );
	}

	/**
	 * A discard from a composer that never saw the stored draft keeps it (V08).
	 */
	public function test_discard_of_an_unseen_draft_is_refused() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'keep me', 'revAAAAAAAA' );

		$discard = array(
			'data_key'    => 'draft_user',
			'object'      => 'user',
			'post_action' => 'delete',
		);

		$refused = $this->invoke_draft_handler( $user_id, $discard, array( 'bb_draft_base' => 'none' ) );
		$this->assertFalse( $refused['success'] );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_user' ), 'A discard that never saw the draft must not delete it.' );

		$accepted = $this->invoke_draft_handler( $user_id, $discard, array( 'bb_draft_base' => 'revAAAAAAAA' ) );
		$this->assertTrue( $accepted['success'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ), 'A discard of the version the composer showed deletes it.' );
	}

	/**
	 * A forum composer cannot overwrite a stored draft it never saw.
	 */
	public function test_forum_save_over_an_unseen_draft_is_refused() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key     = 'draft_discussion_' . $forum;

		$entry = function ( $text, $rev ) use ( $key ) {
			return array(
				'data_key'    => $key,
				'object'      => 'topic',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'bbp_topic_content' => $text ),
			);
		};

		$this->assertTrue( $this->invoke_forum_draft_handler( $user_id, $entry( 'original', 'revAAAAAAAA' ) )['success'] );

		$refused = $this->invoke_forum_draft_handler( $user_id, $entry( 'overwrite', 'revBBBBBBBB' ), array( 'bb_draft_base' => 'none' ) );
		$this->assertFalse( $refused['success'] );
		$this->assertTrue( $refused['data']['conflict'] );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertSame( 'original', $row[ $key ]['data']['bbp_topic_content'] );

		$accepted = $this->invoke_forum_draft_handler( $user_id, $entry( 'edited', 'revCCCCCCCC' ), array( 'bb_draft_base' => 'revAAAAAAAA' ) );
		$this->assertTrue( $accepted['success'] );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertSame( 'edited', $row[ $key ]['data']['bbp_topic_content'] );
		$this->assertSame( 'revCCCCCCCC', $row[ $key ]['_draft_rev'] );
	}

	/**
	 * An evicted draft is handed back again until the browser acknowledges it (V06).
	 */
	public function test_evicted_draft_is_held_until_acknowledged() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$group   = self::factory()->group->create( array( 'creator_id' => $user_id ) );
		$old_key = 'draft_group_' . $group;

		bp_update_user_meta(
			$user_id,
			$old_key,
			array(
				'data_key'        => $old_key,
				'object'          => 'group',
				'data'            => array( 'content' => str_repeat( 'o', 3000 ) ),
				'_draft_saved_at' => 100,
				'_draft_rev'      => 'revOLDOLDOLD',
			)
		);

		$cap = function () {
			return 4000;
		};
		add_filter( 'bb_draft_user_total_max_size', $cap );

		$first = $this->save_rev_draft( $user_id, str_repeat( 'n', 3000 ), 'revNEWNEWNEW' );

		remove_filter( 'bb_draft_user_total_max_size', $cap );

		$this->assertTrue( $first['success'] );
		$this->assertContains( $old_key, $first['data']['evicted_draft_keys'], 'Premise: the old draft was evicted.' );
		$this->assertArrayHasKey( $old_key, $first['data']['evicted_drafts'] );

		// The first response was lost: the next save hands it back again.
		$second = $this->save_rev_draft( $user_id, str_repeat( 'n', 3000 ) . ' more', 'revNEW2NEW2', 'revNEWNEWNEW' );
		$this->assertArrayHasKey( $old_key, $second['data']['evicted_drafts'], 'An unacknowledged hand-back is sent again.' );
		$this->assertSame( 'revOLDOLDOLD', $second['data']['evicted_drafts'][ $old_key ]['_draft_rev'] );

		// Acknowledged: no longer sent, and the hold is cleared.
		$third = $this->save_rev_draft( $user_id, str_repeat( 'n', 3000 ) . ' again', 'revNEW3NEW3', 'revNEW2NEW2' );
		$this->assertArrayHasKey( $old_key, $third['data']['evicted_drafts'], 'Premise: still owed until acknowledged.' );

		$_POST['bb_draft_evicted_ack'] = $old_key;
		$this->assertSame( array(), bb_draft_pending_evicted( $user_id, bb_draft_request_acked_evictions() ), 'An acknowledged hand-back is dropped from the hold.' );
		unset( $_POST['bb_draft_evicted_ack'] );
		$this->assertSame( array(), bb_draft_get_evicted_hold( $user_id ) );
	}

	/**
	 * The forum draft fetch returns only the drafts the page's forms can use (V14).
	 */
	public function test_forum_fetch_returns_only_requested_prefixes() {
		if ( ! function_exists( 'bb_get_topic_reply_drafts' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$row     = array();
		foreach ( array( 'draft_reply_12', 'draft_reply_12_7', 'draft_reply_123', 'draft_discussion_4' ) as $key ) {
			$row[ $key ] = array(
				'data_key' => $key,
				'data'     => array( 'bbp_reply_content' => 'text ' . $key ),
			);
		}
		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $row );

		$response = $this->invoke_handler( 'bb_get_topic_reply_drafts', 'unused', '_wpnonce_post_topic_reply_draft', 'post_topic_reply_draft_data', $user_id, '', array( 'prefixes' => 'draft_reply_12' ) );

		$this->assertTrue( $response['success'] );
		$this->assertSame( array( 'draft_reply_12', 'draft_reply_12_7' ), array_keys( $response['data']['drafts'] ), 'Only this topic\'s drafts come back - not draft_reply_123 or another forum\'s.' );

		$all = $this->invoke_handler( 'bb_get_topic_reply_drafts', 'unused', '_wpnonce_post_topic_reply_draft', 'post_topic_reply_draft_data', $user_id, '' );
		$this->assertCount( 4, $all['data']['drafts'], 'Without prefixes (an older page) every draft is returned.' );
	}

	/**
	 * An attachment list sent as an array instead of JSON is handled, not a fatal (V25).
	 */
	public function test_forum_save_with_an_array_attachment_list_does_not_fatal() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$response = $this->invoke_forum_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_discussion_' . $forum,
				'object'      => 'topic',
				'post_action' => 'update',
				'data'        => array(
					'bbp_topic_content' => 'hello',
					'bbp_media'         => array( array( 'id' => 0 ) ),
				),
			)
		);

		$this->assertIsArray( $response, 'The handler answers instead of dying with a TypeError.' );
	}

	/**
	 * A key whose hand-back was lost is restored by its own lazy fetch (V06).
	 */
	public function test_fetch_restores_a_held_evicted_draft() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$group   = self::factory()->group->create( array( 'creator_id' => $user_id ) );
		$key     = 'draft_group_' . $group;
		$entry   = array(
			'data_key'   => $key,
			'object'     => 'group',
			'_draft_rev' => 'revHELDHELD1',
			'data'       => array( 'content' => 'held text' ),
		);

		bb_draft_hold_evicted( $user_id, array( $key => $entry ) );
		$this->assertSame( '1', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The page-view flag is set with the hold.' );

		$response = $this->invoke_handler(
			'bb_nouveau_ajax_get_draft_activity',
			'unused',
			'_wpnonce_post_draft',
			'post_draft_activity',
			$user_id,
			'',
			array(
				'data_key' => $key,
				'object'   => 'group',
				'item_id'  => $group,
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'held text', $response['data']['draft_activity']['data']['content'], 'Nothing is stored, so the held copy is restored.' );

		$_POST['bb_draft_evicted_ack'] = $key;
		bb_draft_pending_evicted( $user_id, bb_draft_request_acked_evictions() );
		unset( $_POST['bb_draft_evicted_ack'] );
		$this->assertSame( '', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The flag clears with the hold.' );
	}

	/**
	 * Document preview text is not part of the draft (C-05). Ten text-like
	 * attachments carry about 100 KB of it, which on its own filled the
	 * per-draft cap and refused a draft holding two letters of text.
	 */
	public function test_document_preview_text_does_not_count_toward_the_cap() {
		$user_id   = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$documents = array();

		for ( $i = 0; $i < 10; $i++ ) {
			$documents[] = array(
				'id'                => $this->create_attachment_for( $user_id ),
				'full_name'         => 'sheet-' . $i . '.csv',
				'svg_icon'          => 'bb-icon-file-csv',
				'svg_icon_download' => '<i class="bb-icon-download"></i>',
				'text'              => str_repeat( 'a,b,c' . "\n", 2000 ),
			);
		}

		$response = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array(
					'content'  => 'hi',
					'document' => $documents,
				),
			)
		);

		$this->assertTrue( $response['success'], 'The draft saves: the preview text is not the member\'s content.' );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertCount( 10, $stored['data']['document'], 'Every attachment is kept.' );
		$this->assertArrayNotHasKey( 'text', $stored['data']['document'][0], 'The preview text is not stored.' );
		$this->assertArrayNotHasKey( 'svg_icon_download', $stored['data']['document'][0] );
		$this->assertSame( 'bb-icon-file-csv', $stored['data']['document'][0]['svg_icon'], 'The icon a restore renders is kept.' );
	}

	/**
	 * The forum composer stores its documents as JSON; the same fields go.
	 */
	public function test_forum_document_preview_text_is_stripped() {
		$draft = bb_draft_strip_document_render_fields(
			array(
				'data' => array(
					'bbp_document' => wp_json_encode(
						array(
							array(
								'id'   => 5,
								'text' => str_repeat( 'x', 10000 ),
							),
						)
					),
				),
			)
		);

		$this->assertSame( array( array( 'id' => 5 ) ), json_decode( $draft['data']['bbp_document'], true ) );
	}

	/**
	 * A draft request from a member with nothing held must not read the hold
	 * option, or every drafting member adds a key to the site-wide
	 * `notoptions` cache item until it outgrows the object cache.
	 */
	public function test_handback_without_a_hold_leaves_notoptions_alone() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$option  = bb_draft_evicted_hold_option( $user_id );
		$read    = 0;

		$count = function ( $pre, $name ) use ( $option, &$read ) {
			if ( $name === $option ) {
				++$read;
			}

			return $pre;
		};
		add_filter( 'pre_option', $count, 10, 2 );
		add_filter( 'pre_site_option', $count, 10, 2 );

		$owed = bb_draft_handback( $user_id );

		remove_filter( 'pre_option', $count, 10 );
		remove_filter( 'pre_site_option', $count, 10 );

		$this->assertSame( array(), $owed );
		$this->assertSame( 0, $read, 'The hold option is not read when the member has no hold.' );

		$notoptions = is_multisite()
			? wp_cache_get( get_current_network_id() . ':notoptions', 'site-options' )
			: wp_cache_get( 'notoptions', 'options' );
		$this->assertArrayNotHasKey( $option, (array) $notoptions, 'No notoptions entry is added for the member.' );
	}

	/**
	 * A stored row that is not a draft is removed by its fetch, so pages stop
	 * fetching it on every view (PROD-9621 F-12).
	 */
	public function test_fetch_removes_a_corrupt_draft_row() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bp_update_user_meta( $user_id, 'draft_user', 'not a draft' );

		$response = $this->invoke_handler(
			'bb_nouveau_ajax_get_draft_activity',
			'unused',
			'_wpnonce_post_draft',
			'post_draft_activity',
			$user_id,
			'',
			array(
				'data_key' => 'draft_user',
				'object'   => 'user',
				'item_id'  => 0,
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertFalse( $response['data']['draft_activity'], 'Nothing restorable is returned.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, bp_get_user_meta_key( 'draft_user' ) ), 'The corrupt row is gone, so has_draft is false on the next page view.' );
	}

	/**
	 * A held draft waiting in the overflow is still found by its composer:
	 * the page reports a draft and the fetch hands it back (PROD-9621 F-03).
	 */
	public function test_fetch_hands_back_a_draft_waiting_in_the_overflow() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$group   = self::factory()->group->create( array( 'creator_id' => $user_id ) );
		$key     = 'draft_group_' . $group;
		$entry   = array(
			'data_key' => $key,
			'object'   => 'group',
			'data'     => array( 'content' => 'waiting text' ),
		);

		bb_draft_set_evicted_hold(
			$user_id,
			array(
				'draft_user' => array(
					'entry' => array( 'data' => array( 'content' => 'newer' ) ),
					'at'    => time(),
				),
			),
			array(
				$key => array(
					'entry' => $entry,
					'at'    => time(),
				),
			)
		);

		$this->assertSame( $entry, bb_draft_get_held_entry( $user_id, $key ), 'The page view finds the waiting draft, so the composer fetches it.' );

		$response = $this->invoke_handler(
			'bb_nouveau_ajax_get_draft_activity',
			'unused',
			'_wpnonce_post_draft',
			'post_draft_activity',
			$user_id,
			'',
			array(
				'data_key' => $key,
				'object'   => 'group',
				'item_id'  => $group,
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'waiting text', $response['data']['draft_activity']['data']['content'], 'The waiting draft is restored.' );
		$this->assertArrayHasKey( $key, $response['data']['evicted_drafts'], 'And handed back, so the browser keeps it pending and acknowledges it.' );

		bb_draft_pending_evicted( $user_id, array( $key, 'draft_user' ) );
		$this->assertSame( '', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The acknowledgement clears both.' );
	}

	/**
	 * A save to a key whose held draft never reached this browser is refused
	 * and the held draft handed back; the save that acknowledges it is stored
	 * (PROD-9621: a stored draft ends the hold, so the held text was dropped
	 * unseen).
	 */
	public function test_save_waits_for_the_handback_of_a_held_draft() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_user' => array(
					'data_key' => 'draft_user',
					'object'   => 'user',
					'data'     => array( 'content' => 'held text' ),
				),
			)
		);

		$refused = $this->save_rev_draft( $user_id, 'typed text', 'revTYPED0001' );

		$this->assertFalse( $refused['success'], 'The save would drop the held draft unseen.' );
		$this->assertTrue( $refused['data']['conflict'] );
		$this->assertTrue( $refused['data']['held'], 'Flagged, so the browser keeps the merged copy.' );
		$this->assertSame( 'held text', $refused['data']['evicted_drafts']['draft_user']['data']['content'], 'The held draft is handed back.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, bp_get_user_meta_key( 'draft_user' ) ), 'Nothing was stored.' );

		$held_rev = $refused['data']['evicted_drafts']['draft_user']['_draft_rev'];
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9]{8,32}$/', (string) $held_rev, 'A held draft saved without a revision is given one.' );

		$accepted = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'_draft_rev'  => 'revMERGED001',
				'data'        => array( 'content' => 'held text typed text' ),
			),
			array(
				'bb_draft_evicted_ack' => 'draft_user',
				'bb_draft_base'        => $held_rev,
			)
		);

		$this->assertTrue( $accepted['success'], 'The save built on the handed-back draft goes through.' );
		$this->assertSame( 'held text typed text', bp_get_user_meta( $user_id, 'draft_user', true )['data']['content'] );
		$this->assertEmpty( bb_draft_get_evicted_hold( $user_id ), 'The hold is done.' );
	}

	/**
	 * The forum save waits for a held draft's hand-back the same way.
	 */
	public function test_forum_save_waits_for_the_handback_of_a_held_draft() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key     = 'draft_discussion_' . $forum;
		$entry   = function ( $text, $rev ) use ( $key ) {
			return array(
				'data_key'    => $key,
				'object'      => 'topic',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'bbp_topic_content' => $text ),
			);
		};

		bb_draft_hold_evicted( $user_id, array( 'bb_user_topic_reply_draft:' . $key => $entry( 'held topic', 'revHELD00001' ) ) );

		$refused = $this->invoke_forum_draft_handler( $user_id, $entry( 'typed topic', 'revTYPED0001' ) );

		$this->assertFalse( $refused['success'] );
		$this->assertTrue( $refused['data']['held'] );
		$this->assertSame( 'held topic', $refused['data']['evicted_drafts'][ 'bb_user_topic_reply_draft:' . $key ]['data']['bbp_topic_content'] );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertFalse( is_array( $row ) && isset( $row[ $key ] ), 'Nothing was stored for the key.' );

		// Acknowledged by another tab, but not built on the held draft (V-09).
		$stale = $this->invoke_forum_draft_handler(
			$user_id,
			$entry( 'stale tab topic', 'revSTALE0001' ),
			array(
				'bb_draft_evicted_ack' => 'bb_user_topic_reply_draft:' . $key,
				'bb_draft_base'        => 'revOTHER0001',
			)
		);
		$this->assertFalse( $stale['success'], 'A shared acknowledgement does not let a save that never showed the held draft through.' );
		$this->assertSame( 'held topic', $stale['data']['evicted_drafts'][ 'bb_user_topic_reply_draft:' . $key ]['data']['bbp_topic_content'], 'The held draft is handed back again.' );
		$this->assertNotFalse( bb_draft_get_held_entry( $user_id, 'bb_user_topic_reply_draft:' . $key ), 'The refused request\'s acknowledgement did not end the hold.' );

		$accepted = $this->invoke_forum_draft_handler( $user_id, $entry( 'held topic typed topic', 'revMERGED001' ), array( 'bb_draft_base' => 'revHELD00001' ) );
		$this->assertTrue( $accepted['success'], 'A save built on the held revision goes through.' );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertSame( 'held topic typed topic', $row[ $key ]['data']['bbp_topic_content'] );
	}

	/**
	 * A composer built on the held revision saves without a refusal, even
	 * before any acknowledgement (V-05: its own text was held, so refusing
	 * stopped saving and lost what was typed next).
	 */
	public function test_save_built_on_the_held_revision_is_not_refused() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_user' => array(
					'data_key'   => 'draft_user',
					'object'     => 'user',
					'_draft_rev' => 'revHELDHELD1',
					'data'       => array( 'content' => 'base text' ),
				),
			)
		);

		$saved = $this->save_rev_draft( $user_id, 'base text X', 'revNEXTNEXT1', 'revHELDHELD1' );

		$this->assertTrue( $saved['success'], 'The composer showed the held draft, so nothing is dropped unseen.' );
		$this->assertSame( 'base text X', bp_get_user_meta( $user_id, 'draft_user', true )['data']['content'] );
		$this->assertArrayNotHasKey( 'draft_user', (array) $saved['data']['evicted_drafts'], 'Nothing to hand back: the stored draft ends the hold.' );
		$this->assertEmpty( bb_draft_get_evicted_hold( $user_id ) );
	}

	/**
	 * A second tab that never showed the held draft is refused even when the
	 * request carries the acknowledgement the first tab queued, and that
	 * acknowledgement does not end the hold in the refusal (V-09).
	 */
	public function test_shared_acknowledgement_does_not_let_a_stale_tab_drop_the_hold() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_user' => array(
					'data_key'   => 'draft_user',
					'object'     => 'user',
					'_draft_rev' => 'revHELDHELD1',
					'data'       => array( 'content' => 'held text from device B' ),
				),
			)
		);

		$refused = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'_draft_rev'  => 'revTAB2TAB21',
				'data'        => array( 'content' => 'stale tab text' ),
			),
			array(
				'bb_draft_base'        => 'revSTALEOLD1',
				'bb_draft_evicted_ack' => 'draft_user',
			)
		);

		$this->assertFalse( $refused['success'] );
		$this->assertTrue( $refused['data']['held'] );
		$this->assertSame( 'held text from device B', $refused['data']['evicted_drafts']['draft_user']['data']['content'], 'Handed back to the stale tab.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, bp_get_user_meta_key( 'draft_user' ) ), 'The stale text was not stored over it.' );
		$this->assertNotFalse( bb_draft_get_held_entry( $user_id, 'draft_user' ), 'The hold survives the refusal.' );

		// A later request delivering the acknowledgement still ends it.
		$_POST['bb_draft_evicted_ack'] = 'draft_user';
		bb_draft_pending_evicted( $user_id, bb_draft_request_acked_evictions() );
		unset( $_POST['bb_draft_evicted_ack'] );
		$this->assertFalse( bb_draft_get_held_entry( $user_id, 'draft_user' ) );
	}

	/**
	 * A held entry written without a revision (before held drafts were
	 * stamped) still accepts the acknowledgement, so it can never block a key.
	 */
	public function test_legacy_unstamped_hold_still_accepts_the_acknowledgement() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bb_draft_set_evicted_hold(
			$user_id,
			array(
				'draft_user' => array(
					'entry' => array(
						'data_key' => 'draft_user',
						'object'   => 'user',
						'data'     => array( 'content' => 'legacy held' ),
					),
					'at'    => time(),
				),
			)
		);

		$refused = $this->save_rev_draft( $user_id, 'typed', 'revTYPED0001', 'none' );
		$this->assertFalse( $refused['success'], 'Premise: without the acknowledgement the save waits.' );

		$accepted = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'_draft_rev'  => 'revMERGED001',
				'data'        => array( 'content' => 'legacy held typed' ),
			),
			array(
				'bb_draft_base'        => 'none',
				'bb_draft_evicted_ack' => 'draft_user',
			)
		);

		$this->assertTrue( $accepted['success'] );
	}

	/**
	 * Publish an activity update through the real AJAX handler.
	 *
	 * @param int   $user_id Member.
	 * @param array $extra   Extra request fields (object, item_id, bb_draft_key, bb_draft_base).
	 * @return array|null
	 */
	protected function publish_update( $user_id, $extra ) {
		return $this->invoke_handler( 'bp_nouveau_ajax_post_update', 'content', '_wpnonce_post_update', 'post_update', $user_id, 'Published text', $extra );
	}

	/**
	 * Publishing from a composer that never showed the stored draft keeps it,
	 * and says so; publishing the version it showed clears it.
	 */
	public function test_publish_keeps_a_draft_the_composer_never_showed() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'unseen draft', 'revAAAAAAAA' );

		$kept = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'none',
			)
		);

		$this->assertTrue( $kept['success'], 'Premise: the update was posted.' );
		$this->assertTrue( $kept['data']['draft_kept'], 'The response tells the composer the draft was kept.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_user' ), 'The draft the member never saw survives the publish.' );

		$cleared = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA',
			)
		);

		$this->assertTrue( $cleared['success'] );
		$this->assertFalse( $cleared['data']['draft_kept'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ), 'Publishing the version the composer showed clears it.' );
	}

	/**
	 * Posting into a group from the news feed composer clears the feed draft,
	 * not the group page's own draft.
	 */
	public function test_publish_to_a_group_from_the_feed_keeps_the_group_draft() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$user_id  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$group_id = self::factory()->group->create( array( 'creator_id' => $user_id ) );

		update_user_meta( $user_id, 'draft_group_' . $group_id, array( 'data' => array( 'content' => 'group page draft' ) ) );
		$this->save_rev_draft( $user_id, 'feed draft', 'revAAAAAAAA' );

		$response = $this->publish_update(
			$user_id,
			array(
				'object'        => 'group',
				'item_id'       => $group_id,
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA',
			)
		);

		$this->assertTrue( $response['success'], 'Premise: the group update was posted.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_group_' . $group_id ), 'The group page\'s own draft is untouched.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ), 'The feed composer\'s draft is the one cleared.' );
	}

	/**
	 * Publishing a topic or reply keeps a stored draft the form never showed.
	 */
	public function test_forum_publish_keeps_a_draft_the_form_never_showed() {
		if ( ! function_exists( 'bb_forums_delete_published_draft_key' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$key     = 'draft_discussion_123';

		update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$key => array(
					'data_key'   => $key,
					'_draft_rev' => 'revAAAAAAAA',
					'data'       => array( 'bbp_topic_content' => 'unseen' ),
				),
			)
		);

		$_POST = array( 'bb_draft_base' => 'none' );
		bb_forums_delete_published_draft_key( $user_id, $key );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayHasKey( $key, $row, 'A draft the form never showed survives the publish.' );

		$_POST = array( 'bb_draft_base' => 'revAAAAAAAA' );
		bb_forums_delete_published_draft_key( $user_id, $key );

		$this->assertFalse( metadata_exists( 'user', $user_id, 'bb_user_topic_reply_draft' ), 'Publishing the version the form showed clears it.' );
	}

	/**
	 * A member can discard their own draft for a topic that has since been trashed.
	 */
	public function test_forum_discard_of_own_draft_for_a_trashed_topic() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic   = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_parent' => $forum,
			)
		);
		$key     = 'draft_reply_' . $topic;

		update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$key => array(
					'data_key'   => $key,
					'object'     => 'reply',
					'_draft_rev' => 'revAAAAAAAA',
					'data'       => array( 'bbp_reply_content' => 'reply draft' ),
				),
			)
		);

		wp_trash_post( $topic );

		$discard = $this->invoke_forum_draft_handler(
			$user_id,
			array(
				'data_key'    => $key,
				'object'      => 'reply',
				'post_action' => 'delete',
			),
			array( 'bb_draft_base' => 'revAAAAAAAA' )
		);

		$this->assertTrue( $discard['success'], 'The member\'s own draft is discardable after the topic is trashed.' );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertFalse( is_array( $row ) && isset( $row[ $key ] ), 'The draft is gone.' );

		// A key the member does NOT hold still gets the indistinguishable refusal.
		$other = $this->invoke_forum_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_reply_' . ( $topic + 1000 ),
				'object'      => 'reply',
				'post_action' => 'delete',
			)
		);

		$this->assertFalse( $other['success'] );
	}

	/**
	 * Write a draft row straight to the database, leaving the cached copy stale,
	 * the way a save that finished in another request looks to this one.
	 *
	 * @param int    $user_id  Member.
	 * @param string $meta_key Logical draft meta key.
	 * @param mixed  $value    Row value.
	 */
	protected function write_draft_row_behind_cache( $user_id, $meta_key, $value ) {
		global $wpdb;

		// Prime the cache with the current row first.
		bp_get_user_meta( $user_id, $meta_key, true );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test needs the row changed behind the cache.
		$wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => maybe_serialize( $value ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			array(
				'user_id'  => $user_id,
				'meta_key' => bp_get_user_meta_key( $meta_key ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
	}

	/**
	 * Whether the member's draft save lock is free right now.
	 *
	 * @param int $user_id Member.
	 * @return bool
	 */
	protected function draft_lock_is_free( $user_id ) {
		global $wpdb;

		// Read from the database, as another request would see it.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return null === $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_bb_draft_save_lock_' . $user_id ) );
	}

	/**
	 * Store the member's draft lock the way another request holding it would.
	 *
	 * @param int $user_id Member.
	 */
	protected function hold_foreign_draft_lock( $user_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->base_prefix}options ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' ) ON DUPLICATE KEY UPDATE option_value = VALUES( option_value )", '_bb_lock_bb_draft_save_lock_' . $user_id, ( time() + 10 ) . '|foreign' ) );
	}

	/**
	 * Delete the member's draft lock row, as its holder releasing it would.
	 *
	 * @param int $user_id Member.
	 */
	protected function free_foreign_draft_lock( $user_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_bb_draft_save_lock_' . $user_id ) );
	}

	/**
	 * A save that finished while this one waited is seen: the revision check
	 * reads the database, not the request's cached copy.
	 */
	public function test_save_checks_the_revision_stored_in_the_database() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'first', 'revAAAAAAAA' );

		$newer               = bp_get_user_meta( $user_id, 'draft_user', true );
		$newer['_draft_rev'] = 'revBBBBBBBB';
		$newer['data']       = array( 'content' => 'page-close text' );
		$this->write_draft_row_behind_cache( $user_id, 'draft_user', $newer );

		$late = $this->save_rev_draft( $user_id, 'older autosave', 'revCCCCCCCC', 'revAAAAAAAA' );

		$this->assertFalse( $late['success'], 'The autosave was built on revA, but revB is stored.' );
		$this->assertTrue( $late['data']['conflict'] );
		$this->assertSame( 'page-close text', bb_draft_fresh_value( $user_id, 'draft_user' )['data']['content'], 'The newer text stays stored.' );
	}

	/**
	 * The discard branch reads the database too, so it never deletes a newer
	 * version it did not show.
	 */
	public function test_discard_checks_the_revision_stored_in_the_database() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'first', 'revAAAAAAAA' );

		$newer               = bp_get_user_meta( $user_id, 'draft_user', true );
		$newer['_draft_rev'] = 'revBBBBBBBB';
		$this->write_draft_row_behind_cache( $user_id, 'draft_user', $newer );

		$refused = $this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'delete',
			),
			array( 'bb_draft_base' => 'revAAAAAAAA' )
		);

		$this->assertFalse( $refused['success'] );
		$this->assertNotNull( bb_draft_fresh_value( $user_id, 'draft_user' ), 'The newer draft is kept.' );
	}

	/**
	 * The forum handler checks a reply's revision against the database row.
	 */
	public function test_forum_save_checks_the_revision_stored_in_the_database() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key     = 'draft_discussion_' . $forum;

		$entry = function ( $text, $rev ) use ( $key ) {
			return array(
				'data_key'    => $key,
				'object'      => 'topic',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'bbp_topic_content' => $text ),
			);
		};

		$this->assertTrue( $this->invoke_forum_draft_handler( $user_id, $entry( 'first', 'revAAAAAAAA' ) )['success'] );
		$this->assertTrue( $this->draft_lock_is_free( $user_id ), 'A successful forum save releases its lock.' );

		$row                                      = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$row[ $key ]['_draft_rev']                = 'revBBBBBBBB';
		$row[ $key ]['data']['bbp_topic_content'] = 'page-close text';
		$this->write_draft_row_behind_cache( $user_id, 'bb_user_topic_reply_draft', $row );

		$late = $this->invoke_forum_draft_handler( $user_id, $entry( 'older autosave', 'revCCCCCCCC' ), array( 'bb_draft_base' => 'revAAAAAAAA' ) );

		$this->assertFalse( $late['success'] );
		$this->assertTrue( $late['data']['conflict'] );

		$stored = bb_draft_fresh_value( $user_id, 'bb_user_topic_reply_draft' );
		$this->assertSame( 'page-close text', $stored[ $key ]['data']['bbp_topic_content'] );

		bb_draft_release_held_user_draft_locks();
	}

	/**
	 * A successful save releases the member's draft lock; a refused one leaves
	 * it to the shutdown release.
	 */
	public function test_save_releases_the_draft_lock() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->assertTrue( $this->save_rev_draft( $user_id, 'first', 'revAAAAAAAA' )['success'] );
		$this->assertTrue( $this->draft_lock_is_free( $user_id ), 'A successful save releases its lock.' );

		$refused = $this->save_rev_draft( $user_id, 'stale', 'revBBBBBBBB', 'none' );
		$this->assertFalse( $refused['success'] );
		$this->assertContains( $user_id, bb_draft_held_user_draft_locks(), 'A refusal dies before the handler releases the lock.' );
		$this->assertNotFalse( has_action( 'shutdown', 'bb_draft_release_held_user_draft_locks' ), 'The shutdown release is registered.' );

		bb_draft_release_held_user_draft_locks();
		$this->assertTrue( $this->draft_lock_is_free( $user_id ), 'The shutdown release frees it.' );
	}

	/**
	 * A lock left behind by another request delays the save briefly but never
	 * blocks it, and the save does not release a lock it did not take.
	 */
	public function test_save_proceeds_when_another_request_holds_the_lock() {
		$user_id  = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$attempts = function () {
			return 3;
		};

		$this->hold_foreign_draft_lock( $user_id );
		add_filter( 'bb_draft_user_lock_attempts', $attempts );

		$response = $this->save_rev_draft( $user_id, 'still saved', 'revAAAAAAAA' );

		remove_filter( 'bb_draft_user_lock_attempts', $attempts );

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'still saved', bp_get_user_meta( $user_id, 'draft_user', true )['data']['content'] );
		$this->assertFalse( $this->draft_lock_is_free( $user_id ), 'The other request\'s lock is left alone.' );

		$this->free_foreign_draft_lock( $user_id );
	}

	/**
	 * Create an attachment owned by $user_id carrying the draft mark.
	 *
	 * @param int $user_id Owner.
	 * @return int Attachment ID.
	 */
	protected function make_draft_marked_attachment( $user_id ) {
		$attachment_id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_author' => $user_id,
				'post_status' => 'inherit',
			)
		);

		update_post_meta( $attachment_id, 'bp_media_upload', 1 );
		update_post_meta( $attachment_id, 'bb_media_draft', '1' );

		return $attachment_id;
	}

	/**
	 * Store an activity draft revision that references attachments.
	 *
	 * @param int    $user_id  Member.
	 * @param string $meta_key Draft key.
	 * @param int[]  $ids      Attachment IDs.
	 */
	protected function store_media_draft( $user_id, $meta_key, $ids ) {
		bp_update_user_meta(
			$user_id,
			$meta_key,
			array(
				'data_key'   => $meta_key,
				'object'     => 'user',
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array(
					'content' => 'draft text',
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
	 * Publishing removes the draft under the filtered meta key the writers use.
	 */
	public function test_publish_removes_the_draft_under_a_filtered_meta_key() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$prefix  = function ( $key ) {
			return 'site2_' . $key;
		};

		add_filter( 'bp_get_user_meta_key', $prefix );

		$this->save_rev_draft( $user_id, 'draft text', 'revAAAAAAAA' );
		$premise = metadata_exists( 'user', $user_id, 'site2_draft_user' );

		$response = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA',
			)
		);

		remove_filter( 'bp_get_user_meta_key', $prefix );

		$this->assertTrue( $premise, 'Premise: the draft is stored under the filtered key.' );
		$this->assertTrue( $response['success'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'site2_draft_user' ), 'The posted draft does not come back.' );
	}

	/**
	 * Publishing drops the draft mark of the draft's files, except a file
	 * another stored draft still references.
	 */
	public function test_publish_releases_draft_marks_except_shared_files() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted  = $this->make_draft_marked_attachment( $user_id );
		$shared  = $this->make_draft_marked_attachment( $user_id );

		$this->store_media_draft( $user_id, 'draft_user', array( $posted, $shared ) );
		$this->store_media_draft( $user_id, 'draft_group_5', array( $shared ) );

		$response = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ) );
		$this->assertSame( '', get_post_meta( $posted, 'bb_media_draft', true ), 'The posted draft\'s file is no longer marked as a draft file.' );
		$this->assertSame( '1', get_post_meta( $shared, 'bb_media_draft', true ), 'A file the group draft still uses keeps its mark.' );
	}

	/**
	 * A publish that keeps the draft (the composer never showed it) leaves the
	 * draft marks alone.
	 */
	public function test_publish_that_keeps_the_draft_keeps_its_marks() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$file    = $this->make_draft_marked_attachment( $user_id );

		$this->store_media_draft( $user_id, 'draft_user', array( $file ) );

		$response = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'none',
			)
		);

		$this->assertTrue( $response['data']['draft_kept'] );
		$this->assertSame( '1', get_post_meta( $file, 'bb_media_draft', true ) );
	}

	/**
	 * Publishing a topic or reply drops the draft marks of that entry's files,
	 * keeping those a remaining entry still references.
	 */
	public function test_forum_publish_releases_the_published_entry_marks() {
		if ( ! function_exists( 'bb_forums_delete_published_draft_key' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted  = $this->make_draft_marked_attachment( $user_id );
		$shared  = $this->make_draft_marked_attachment( $user_id );
		$entry   = function ( $key, $ids ) {
			return array(
				'data_key'   => $key,
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array(
					'bbp_reply_content' => 'text',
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
		};

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					'draft_reply_5' => $entry( 'draft_reply_5', array( $posted, $shared ) ),
					'draft_reply_6' => $entry( 'draft_reply_6', array( $shared ) ),
				)
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$_POST = array( 'bb_draft_base' => 'revAAAAAAAA' );
		bb_forums_delete_published_draft_key( $user_id, 'draft_reply_5' );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayNotHasKey( 'draft_reply_5', $row );
		$this->assertSame( '', get_post_meta( $posted, 'bb_media_draft', true ), 'The posted reply\'s file is no longer marked.' );
		$this->assertSame( '1', get_post_meta( $shared, 'bb_media_draft', true ), 'A file the other reply draft still uses keeps its mark.' );
	}

	/**
	 * A topic form with a forum picker drafts under draft_topic; publishing it
	 * clears that key when the form posts it, and keeps the other drafts.
	 */
	public function test_forum_topic_publish_clears_the_key_the_form_drafted_under() {
		if ( ! function_exists( 'bbp_new_topic_handler' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$entry   = function ( $key ) {
			return array(
				'data_key'   => $key,
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array( 'bbp_topic_content' => $key ),
			);
		};

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'                => $entry( 'draft_topic' ),
				'draft_discussion_' . $forum => $entry( 'draft_discussion_' . $forum ),
			)
		);

		$_POST = array(
			'bb_draft_key'  => 'draft_topic',
			'bb_draft_base' => 'revAAAAAAAA',
		);
		$key   = bb_forums_topic_publish_draft_key( 'draft_discussion_' . $forum );
		bb_forums_delete_published_draft_key( $user_id, $key );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertSame( 'draft_topic', $key );
		$this->assertArrayNotHasKey( 'draft_topic', $row, 'The posted text is not offered again.' );
		$this->assertArrayHasKey( 'draft_discussion_' . $forum, $row, 'The forum\'s own draft stays.' );
	}

	/**
	 * Only a topic draft key is accepted; without a key the forum's key is used.
	 */
	public function test_forum_topic_publish_key_accepts_only_topic_keys() {
		if ( ! function_exists( 'bbp_new_topic_handler' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type() ) );

		$_POST = array();
		$this->assertSame( 'draft_discussion_9', bb_forums_topic_publish_draft_key( 'draft_discussion_9' ), 'No key posted: previous behaviour.' );

		foreach ( array( 'draft_topic', 'draft_discussion_' . $forum ) as $accepted ) {
			$_POST = array( 'bb_draft_key' => $accepted );
			$this->assertSame( $accepted, bb_forums_topic_publish_draft_key( 'draft_discussion_9' ) );
		}

		foreach ( array( 'draft_reply_' . $topic, 'draft_reply', 'draft_discussion_' . $topic, 'draft_user', 'wp_capabilities', '' ) as $refused ) {
			$_POST = array( 'bb_draft_key' => $refused );
			$this->assertSame( '', bb_forums_topic_publish_draft_key( 'draft_discussion_9' ), "'{$refused}' clears nothing." );
		}

		$_POST = array( 'bb_draft_key' => array( 'draft_topic' ) );
		$this->assertSame( 'draft_discussion_9', bb_forums_topic_publish_draft_key( 'draft_discussion_9' ), 'A non-string key is ignored.' );
	}

	/**
	 * The posted key is still cleared only when the form showed that version.
	 */
	public function test_forum_topic_publish_keeps_a_newer_draft_topic() {
		if ( ! function_exists( 'bbp_new_topic_handler' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic' => array(
					'data_key'   => 'draft_topic',
					'_draft_rev' => 'revNEWERNEW',
					'data'       => array( 'bbp_topic_content' => 'other tab' ),
				),
			)
		);

		$_POST = array(
			'bb_draft_key'  => 'draft_topic',
			'bb_draft_base' => 'revAAAAAAAA',
		);
		bb_forums_delete_published_draft_key( $user_id, bb_forums_topic_publish_draft_key( 'draft_discussion_1' ) );

		$this->assertArrayHasKey( 'draft_topic', bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true ) );
	}

	/**
	 * An autosave that left the browser before the member pressed Post
	 * and reaches the server after the publish does not bring the posted text
	 * back as a draft.
	 */
	public function test_autosave_arriving_after_the_publish_is_dropped() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'typed', 'revAAAAAAAA' );

		// The composer's publish names the stored revision and the one in flight.
		$published = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA,revBBBBBBBB',
			)
		);

		$this->assertTrue( $published['success'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ), 'Premise: the publish cleared the draft.' );

		$late = $this->save_rev_draft( $user_id, 'typed and posted', 'revBBBBBBBB', 'revAAAAAAAA' );

		$this->assertTrue( $late['success'], 'The late save is answered, not reported as an error.' );
		$this->assertFalse( $late['data']['draft_activity']['data'], 'The browser is told the draft is gone.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ), 'The posted text is not stored again as a draft.' );

		// New typing after the publish is still saved.
		$next = $this->save_rev_draft( $user_id, 'a new post', 'revCCCCCCCC', 'none' );

		$this->assertTrue( $next['success'] );
		$this->assertSame( 'a new post', bp_get_user_meta( $user_id, 'draft_user', true )['data']['content'] );
	}

	/**
	 * An autosave that lands before the publish is replaced by it as
	 * before, and a draft of another key is not affected by the marker.
	 */
	public function test_publish_marker_only_covers_the_published_key_and_revisions() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->save_rev_draft( $user_id, 'typed', 'revAAAAAAAA' );
		$this->save_rev_draft( $user_id, 'typed more', 'revBBBBBBBB', 'revAAAAAAAA' );

		$this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA,revBBBBBBBB',
			)
		);

		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ) );
		$this->assertTrue( bb_draft_revision_was_published( $user_id, 'draft_user', 'revBBBBBBBB' ) );
		$this->assertFalse( bb_draft_revision_was_published( $user_id, 'draft_user', 'revCCCCCCCC' ), 'A revision the publish did not name is not covered.' );
		$this->assertFalse( bb_draft_revision_was_published( $user_id, 'draft_group_3', 'revBBBBBBBB' ), 'Another key is not covered.' );
	}

	/**
	 * Forums: a reply autosave arriving after the reply was posted is
	 * dropped, and the sibling drafts are kept.
	 */
	public function test_forum_autosave_arriving_after_the_publish_is_dropped() {
		if ( ! function_exists( 'bbp_new_topic_handler' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$topic   = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type() ) );
		$key     = 'draft_reply_' . $topic;
		$entry   = function ( $rev, $text ) use ( $key ) {
			return array(
				'data_key'    => $key,
				'object'      => 'reply',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'bbp_reply_content' => $text ),
			);
		};

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$key           => $entry( 'revAAAAAAAA', 'typed' ),
				'draft_topic'  => array(
					'data_key'   => 'draft_topic',
					'_draft_rev' => 'revTOPICTOP',
					'data'       => array( 'bbp_topic_content' => 'sibling' ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		self::set_current_user( $user_id );
		$_POST = array( 'bb_draft_base' => 'revAAAAAAAA,revBBBBBBBB' );
		bb_forums_delete_published_draft_key( $user_id, $key );
		$_POST = array();

		$late = $this->invoke_forum_draft_handler( $user_id, $entry( 'revBBBBBBBB', 'typed and posted' ), array( 'bb_draft_base' => 'revAAAAAAAA' ) );

		$row = (array) bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertIsArray( $late );
		$this->assertArrayNotHasKey( $key, $row, 'The posted reply is not stored again as a draft.' );
		$this->assertArrayHasKey( 'draft_topic', $row, 'The sibling draft is kept.' );
	}

	/**
	 * Publishing a file that no stored draft listed (posted before the
	 * first autosave) drops its upload-time draft mark.
	 */
	public function test_publish_drops_the_mark_of_a_file_no_draft_listed() {
		if ( ! bp_is_active( 'media' ) ) {
			$this->markTestSkipped( 'Media component is not active.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$file    = $this->make_draft_marked_attachment( $user_id );
		update_post_meta( $file, 'bp_media_saved', '0' );

		self::set_current_user( $user_id );
		$media_id = bp_media_add_handler(
			array(
				array(
					'id'   => $file,
					'name' => 'photo.jpg',
				),
			)
		);

		$this->assertNotEmpty( $media_id, 'Premise: the file was published.' );
		$this->assertSame( '1', (string) get_post_meta( $file, 'bp_media_saved', true ) );
		$this->assertSame( '', get_post_meta( $file, 'bb_media_draft', true ), 'The upload-time mark is gone once the file is posted.' );
	}

	/**
	 * A draft fetch does not offer files that were posted since the draft
	 * was saved; the stored row is unchanged.
	 */
	public function test_fetch_leaves_out_files_posted_since_the_draft_was_saved() {
		$user_id   = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted    = $this->make_draft_marked_attachment( $user_id );
		$unsent    = $this->make_draft_marked_attachment( $user_id );
		$published = $this->make_draft_marked_attachment( $user_id );

		$this->store_media_draft( $user_id, 'draft_user', array( $posted, $unsent ) );
		update_post_meta( $posted, 'bp_media_saved', '1' );
		update_post_meta( $published, 'bp_media_saved', '1' );

		$response = $this->invoke_handler(
			'bb_nouveau_ajax_get_draft_activity',
			'unused',
			'_wpnonce_post_draft',
			'post_draft_activity',
			$user_id,
			'',
			array(
				'data_key' => 'draft_user',
				'object'   => 'user',
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( array( $unsent ), array_map( 'intval', array_column( $response['data']['draft_activity']['data']['media'], 'id' ) ), 'Only the unsent file comes back.' );
		$this->assertSame( 'draft text', $response['data']['draft_activity']['data']['content'] );
		$this->assertCount( 2, bp_get_user_meta( $user_id, 'draft_user', true )['data']['media'], 'The stored draft is not rewritten.' );
	}

	/**
	 * Browser copy: the fetch answers check_attachments with the files a
	 * draft restored from the browser must drop - posted, gone, or not the
	 * member's - and says nothing about the rest.
	 */
	public function test_fetch_names_the_files_a_browser_copy_must_drop() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$other   = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$unsent  = $this->make_draft_marked_attachment( $user_id );
		$posted  = $this->make_draft_marked_attachment( $user_id );
		$foreign = $this->make_draft_marked_attachment( $other );
		$gone    = $this->make_draft_marked_attachment( $user_id );
		update_post_meta( $posted, 'bp_media_saved', '1' );
		wp_delete_post( $gone, true );

		$fetch = function ( $extra ) use ( $user_id ) {
			return $this->invoke_handler(
				'bb_nouveau_ajax_get_draft_activity',
				'unused',
				'_wpnonce_post_draft',
				'post_draft_activity',
				$user_id,
				'',
				array_merge(
					array(
						'data_key' => 'draft_user',
						'object'   => 'user',
					),
					$extra
				)
			);
		};

		$response = $fetch( array( 'check_attachments' => implode( ',', array( $unsent, $posted, $foreign, $gone ) ) ) );

		$this->assertTrue( $response['success'] );
		$this->assertSame( array( $posted, $foreign, $gone ), $response['data']['drop_attachment_ids'] );

		$plain = $fetch( array() );
		$this->assertArrayNotHasKey( 'drop_attachment_ids', $plain['data'], 'Without the field the response is unchanged.' );

		if ( function_exists( 'bb_get_topic_reply_drafts' ) ) {
			$forum = $this->invoke_handler( 'bb_get_topic_reply_drafts', 'unused', '_wpnonce_post_topic_reply_draft', 'post_topic_reply_draft_data', $user_id, '', array( 'check_attachments' => $unsent . ',' . $posted ) );
			$this->assertSame( array( $posted ), $forum['data']['drop_attachment_ids'], 'The forum fetch answers the same list.' );
		}
	}

	/**
	 * Forums: the forum draft fetch leaves out posted files too.
	 */
	public function test_forum_fetch_leaves_out_files_posted_since_the_draft_was_saved() {
		if ( ! function_exists( 'bb_get_topic_reply_drafts' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted  = $this->make_draft_marked_attachment( $user_id );
		$unsent  = $this->make_draft_marked_attachment( $user_id );
		update_post_meta( $posted, 'bp_media_saved', '1' );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_8' => array(
					'data_key' => 'draft_reply_8',
					'data'     => array(
						'bbp_reply_content' => 'reply text',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $posted ), array( 'id' => $unsent ) ) ),
					),
				),
				'draft_reply_9' => array(
					'data_key' => 'draft_reply_9',
					'data'     => array(
						'bbp_reply_content' => 'only posted',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $posted ) ) ),
					),
				),
			)
		);

		$response = $this->invoke_handler( 'bb_get_topic_reply_drafts', 'unused', '_wpnonce_post_topic_reply_draft', 'post_topic_reply_draft_data', $user_id, '' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( array( $unsent ), array_map( 'intval', array_column( json_decode( $response['data']['drafts']['draft_reply_8']['data']['bbp_media'], true ), 'id' ) ) );
		$this->assertSame( '[]', $response['data']['drafts']['draft_reply_9']['data']['bbp_media'], 'A list left empty is sent as an empty list.' );
		$this->assertSame( 'only posted', $response['data']['drafts']['draft_reply_9']['data']['bbp_reply_content'] );
	}

	/**
	 * Post a new topic through bbp_new_topic_handler() as $user_id and stop it
	 * at the redirect.
	 *
	 * @param int   $user_id Member.
	 * @param int   $forum   Forum ID.
	 * @param array $extra   Extra form fields.
	 * @return int Topic ID, or 0 when the handler did not reach the redirect.
	 */
	protected function post_topic_through_the_handler( $user_id, $forum, $extra = array() ) {
		self::set_current_user( $user_id );

		$_POST    = array_merge(
			array(
				'action'            => 'bbp-new-topic',
				'_wpnonce'          => wp_create_nonce( 'bbp-new-topic' ),
				'bbp_forum_id'      => (string) $forum,
				'bbp_topic_title'   => 'Topic ' . wp_generate_password( 6, false ),
				'bbp_topic_content' => 'Posted text ' . wp_generate_password( 6, false ),
			),
			$extra
		);
		$_REQUEST = $_POST;

		$home       = home_url( '/' );
		$match_home = function () use ( $home ) {
			return strtolower( $home );
		};
		$topic_id   = 0;
		$stop       = function ( $url, $redirect_to, $id ) use ( &$topic_id ) {
			$topic_id = (int) $id;
			throw new RuntimeException( 'bb-test-topic-redirect' );
		};

		add_filter( 'bbp_verify_nonce_request_url', $match_home );
		add_filter( 'bbp_new_topic_redirect_to', $stop, 10, 3 );

		try {
			bbp_new_topic_handler( 'bbp-new-topic' );
		} catch ( RuntimeException $e ) {
			if ( 'bb-test-topic-redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'bbp_verify_nonce_request_url', $match_home );
			remove_filter( 'bbp_new_topic_redirect_to', $stop, 10 );
		}

		return $topic_id;
	}

	/**
	 * Posting a topic from a form with a forum picker clears the
	 * draft_topic draft the form posted, through the real topic handler, and
	 * keeps the posted forum's own draft.
	 */
	public function test_topic_handler_clears_the_draft_key_the_form_posted() {
		if ( ! function_exists( 'bbp_new_topic_handler' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$forum   = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_forum_post_type(),
				'post_status' => 'publish',
			)
		);
		$entry   = function ( $key ) {
			return array(
				'data_key'   => $key,
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array( 'bbp_topic_content' => $key ),
			);
		};

		if ( is_multisite() ) {
			grant_super_admin( $user_id );
		}

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'                => $entry( 'draft_topic' ),
				'draft_discussion_' . $forum => $entry( 'draft_discussion_' . $forum ),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$topic_id = $this->post_topic_through_the_handler(
			$user_id,
			$forum,
			array(
				'bb_draft_key'  => 'draft_topic',
				'bb_draft_base' => 'revAAAAAAAA',
			)
		);

		$this->assertGreaterThan( 0, $topic_id, 'The handler created the topic: ' . implode( ' ', bbpress()->errors->get_error_messages() ) );

		$row = (array) bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayNotHasKey( 'draft_topic', $row, 'The draft the form posted is cleared.' );
		$this->assertArrayHasKey( 'draft_discussion_' . $forum, $row, 'The forum\'s own draft stays.' );
	}

	/**
	 * Run $callback once, on the given attempt of this request to take the
	 * member's draft lock, as another request working at that moment would.
	 *
	 * @param int      $user_id  Member.
	 * @param int      $attempt  Attempt number, from 1.
	 * @param callable $callback Work of the other request.
	 * @return callable The query filter, to be removed by the test.
	 */
	protected function on_draft_lock_attempt( $user_id, $attempt, $callback ) {
		$count  = 0;
		$filter = function ( $sql ) use ( &$count, $attempt, $user_id, $callback ) {
			if ( false !== strpos( $sql, 'INSERT IGNORE' ) && false !== strpos( $sql, 'bb_draft_save_lock_' . $user_id ) ) {
				++$count;
				if ( $attempt === $count ) {
					$callback();
				}
			}
			return $sql;
		};

		add_filter( 'query', $filter );

		return $filter;
	}

	/**
	 * A save that finds the lock taken waits for it, then sees what the other
	 * request stored.
	 */
	public function test_save_waits_for_a_running_save_and_sees_its_revision() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->save_rev_draft( $user_id, 'first', 'revAAAAAAAA' );

		$newer               = bp_get_user_meta( $user_id, 'draft_user', true );
		$newer['_draft_rev'] = 'revBBBBBBBB';
		$newer['data']       = array( 'content' => 'newer' );

		$this->hold_foreign_draft_lock( $user_id );
		$filter = $this->on_draft_lock_attempt(
			$user_id,
			3,
			function () use ( $user_id, $newer ) {
				$this->write_draft_row_behind_cache( $user_id, 'draft_user', $newer );
				$this->free_foreign_draft_lock( $user_id );
			}
		);

		$late = $this->save_rev_draft( $user_id, 'older', 'revCCCCCCCC', 'revAAAAAAAA' );

		remove_filter( 'query', $filter );
		bb_draft_release_held_user_draft_locks();
		$this->free_foreign_draft_lock( $user_id );

		$this->assertFalse( $late['success'] );
		$this->assertSame( 'newer', bb_draft_fresh_value( $user_id, 'draft_user' )['data']['content'] );
	}

	/**
	 * A forum save waits for the lock too.
	 */
	public function test_forum_save_waits_for_a_running_save_and_sees_its_revision() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key     = 'draft_discussion_' . $forum;
		$entry   = function ( $text, $rev ) use ( $key ) {
			return array(
				'data_key'    => $key,
				'object'      => 'topic',
				'post_action' => 'update',
				'_draft_rev'  => $rev,
				'data'        => array( 'bbp_topic_content' => $text ),
			);
		};

		$this->invoke_forum_draft_handler( $user_id, $entry( 'first', 'revAAAAAAAA' ) );

		$row                                      = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$row[ $key ]['_draft_rev']                = 'revBBBBBBBB';
		$row[ $key ]['data']['bbp_topic_content'] = 'newer';

		$this->hold_foreign_draft_lock( $user_id );
		$filter = $this->on_draft_lock_attempt(
			$user_id,
			3,
			function () use ( $user_id, $row ) {
				$this->write_draft_row_behind_cache( $user_id, 'bb_user_topic_reply_draft', $row );
				$this->free_foreign_draft_lock( $user_id );
			}
		);

		$late = $this->invoke_forum_draft_handler( $user_id, $entry( 'older', 'revCCCCCCCC' ), array( 'bb_draft_base' => 'revAAAAAAAA' ) );

		remove_filter( 'query', $filter );
		bb_draft_release_held_user_draft_locks();
		$this->free_foreign_draft_lock( $user_id );

		$this->assertFalse( $late['success'] );
		$this->assertSame( 'newer', bb_draft_fresh_value( $user_id, 'bb_user_topic_reply_draft' )[ $key ]['data']['bbp_topic_content'] );
	}

	/**
	 * Publishing waits for an autosave that is still running, then clears
	 * what that autosave stored.
	 */
	public function test_publish_waits_for_a_running_autosave() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->save_rev_draft( $user_id, 'first', 'revAAAAAAAA' );

		$newer               = bp_get_user_meta( $user_id, 'draft_user', true );
		$newer['_draft_rev'] = 'revBBBBBBBB';
		$waited              = false;

		$this->hold_foreign_draft_lock( $user_id );
		$filter = $this->on_draft_lock_attempt(
			$user_id,
			3,
			function () use ( $user_id, $newer, &$waited ) {
				$waited = true;
				$this->write_draft_row_behind_cache( $user_id, 'draft_user', $newer );
				$this->free_foreign_draft_lock( $user_id );
			}
		);

		$this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'revAAAAAAAA,revBBBBBBBB',
			)
		);

		remove_filter( 'query', $filter );
		bb_draft_release_held_user_draft_locks();
		$this->free_foreign_draft_lock( $user_id );

		$this->assertTrue( $waited );
		$this->assertNull( bb_draft_fresh_value( $user_id, 'draft_user' ) );
	}

	/**
	 * The member's first autosave finishes while the publish waits for the
	 * lock. The request cached the member's meta before that row existed, and
	 * the posted text must still be cleared.
	 */
	public function test_publish_clears_a_first_autosave_stored_while_it_waited() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$filter  = $this->on_draft_lock_attempt(
			$user_id,
			1,
			function () use ( $user_id ) {
				global $wpdb;

				get_user_meta( $user_id );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- the row must appear behind the cache.
				$wpdb->insert( $wpdb->usermeta, array( 'user_id' => $user_id, 'meta_key' => 'draft_user', 'meta_value' => maybe_serialize( array( 'data_key' => 'draft_user', 'object' => 'user', '_draft_rev' => 'revAAAAAAAA', 'data' => array( 'content' => 'typed' ) ) ) ) );
			}
		);

		$response = $this->publish_update(
			$user_id,
			array(
				'object'        => 'user',
				'bb_draft_key'  => 'draft_user',
				'bb_draft_base' => 'none,revAAAAAAAA',
			)
		);

		remove_filter( 'query', $filter );

		$this->assertTrue( $response['success'] );
		$this->assertNull( bb_draft_fresh_value( $user_id, 'draft_user' ), 'The posted text is not offered again as a draft.' );
	}

	/**
	 * Publishing a reply takes the draft lock before it rewrites the shared
	 * forum row, so a sibling draft saved meanwhile is kept. The published
	 * file keeps its mark while a group draft still uses it.
	 */
	public function test_forum_publish_takes_the_lock_and_keeps_files_of_other_rows() {
		if ( ! function_exists( 'bb_forums_delete_published_draft_key' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$posted  = $this->make_draft_marked_attachment( $user_id );
		$shared  = $this->make_draft_marked_attachment( $user_id );
		$row     = array(
			'draft_reply_5' => array(
				'data_key'   => 'draft_reply_5',
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $posted ), array( 'id' => $shared ) ) ) ),
			),
		);

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', wp_slash( $row ) );
		$this->store_media_draft( $user_id, 'draft_group_5', array( $shared ) );

		$row['draft_reply_6'] = array(
			'data_key' => 'draft_reply_6',
			'data'     => array( 'bbp_reply_content' => 'sibling' ),
		);
		$waited               = false;

		$this->hold_foreign_draft_lock( $user_id );
		$filter = $this->on_draft_lock_attempt(
			$user_id,
			3,
			function () use ( $user_id, $row, &$waited ) {
				$waited = true;
				$this->write_draft_row_behind_cache( $user_id, 'bb_user_topic_reply_draft', $row );
				$this->free_foreign_draft_lock( $user_id );
			}
		);

		bb_forums_delete_published_draft_key( $user_id, 'draft_reply_5' );

		remove_filter( 'query', $filter );
		$this->free_foreign_draft_lock( $user_id );

		$this->assertTrue( $waited, 'The publish waits for the lock.' );
		$this->assertSame( array( 'draft_reply_6' ), array_keys( bb_draft_fresh_value( $user_id, 'bb_user_topic_reply_draft' ) ) );
		$this->assertSame( '', get_post_meta( $posted, 'bb_media_draft', true ) );
		$this->assertSame( '1', get_post_meta( $shared, 'bb_media_draft', true ), 'The group draft still uses it.' );
	}

	/**
	 * The published revisions another request recorded are read from the
	 * database, and stop applying after ten minutes.
	 */
	public function test_published_revisions_are_read_from_storage_and_expire() {
		global $wpdb;

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$record  = function ( $rev, $age ) {
			return array(
				'revs' => array( $rev ),
				'at'   => time() - $age,
			);
		};

		get_user_meta( $user_id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- the row must appear behind the cache.
		$wpdb->insert( $wpdb->usermeta, array( 'user_id' => $user_id, 'meta_key' => 'bb_draft_published_revs', 'meta_value' => maybe_serialize( array( 'draft_user' => $record( 'revBBBBBBBB', 5 ), 'draft_group_3' => $record( 'revCCCCCCCC', 11 * MINUTE_IN_SECONDS ) ) ) ) );

		$this->assertTrue( bb_draft_revision_was_published( $user_id, 'draft_user', 'revBBBBBBBB' ) );
		$this->assertFalse( bb_draft_revision_was_published( $user_id, 'draft_group_3', 'revCCCCCCCC' ), 'Recorded more than ten minutes ago.' );
	}

	/**
	 * A fetch drops posted documents, videos and feature images, in the
	 * activity and the forum list shapes.
	 */
	public function test_posted_documents_videos_and_feature_images_leave_the_draft() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$ids     = array();

		foreach ( array( 'bp_document_saved', 'bp_video_saved', 'bb_activity_post_feature_image_saved' ) as $flag ) {
			$ids[ $flag ] = $this->make_draft_marked_attachment( $user_id );
			update_post_meta( $ids[ $flag ], $flag, '1' );
		}

		$document = array( array( 'id' => $ids['bp_document_saved'] ) );
		$video    = array( array( 'id' => $ids['bp_video_saved'] ) );
		$entries  = bb_draft_drop_published_attachments(
			array(
				'entry' => array(
					'data' => array(
						'document'                       => $document,
						'video'                          => $video,
						'bbp_document'                   => wp_json_encode( $document ),
						'bbp_video'                      => wp_json_encode( $video ),
						'bb_activity_post_feature_image' => array( 'id' => $ids['bb_activity_post_feature_image_saved'] ),
					),
				),
			)
		);

		$this->assertSame(
			array(
				'document'     => array(),
				'video'        => array(),
				'bbp_document' => '[]',
				'bbp_video'    => '[]',
			),
			$entries['entry']['data']
		);
	}

	/**
	 * An autosave that reaches the server after the post was published does
	 * not mark the posted photo or feature image as draft files again.
	 */
	public function test_late_autosave_does_not_mark_a_posted_file_again() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$file    = $this->make_draft_marked_attachment( $user_id );
		$feature = $this->make_draft_marked_attachment( $user_id );
		$unsent  = $this->make_draft_marked_attachment( $user_id );

		update_post_meta( $file, 'bp_media_saved', '1' );
		update_post_meta( $feature, 'bb_activity_post_feature_image_saved', '1' );
		delete_post_meta( $unsent, 'bb_media_draft' );
		$this->assertSame( '', get_post_meta( $file, 'bb_media_draft', true ), 'Premise: posting dropped the mark.' );

		$this->invoke_draft_handler(
			$user_id,
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'_draft_rev'  => 'revBBBBBBBB',
				'data'        => array(
					'content'                        => 'typed',
					'media'                          => array( array( 'id' => $file ), array( 'id' => $unsent ) ),
					'bb_activity_post_feature_image' => array( 'id' => $feature ),
				),
			)
		);

		$this->assertSame( '', get_post_meta( $file, 'bb_media_draft', true ) );
		$this->assertSame( '', get_post_meta( $feature, 'bb_activity_post_feature_image_draft', true ) );
		$this->assertSame( '1', get_post_meta( $unsent, 'bb_media_draft', true ), 'An unsent file is still marked.' );
	}

	/**
	 * The same for a forum save, including the marks it repeats for the
	 * sibling drafts kept in the row.
	 */
	public function test_forum_save_does_not_mark_a_posted_file_again() {
		if ( ! function_exists( 'bb_post_topic_reply_draft' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key     = 'draft_discussion_' . $forum;
		$own     = $this->make_draft_marked_attachment( $user_id );
		$sibling = $this->make_draft_marked_attachment( $user_id );
		$unsent  = $this->make_draft_marked_attachment( $user_id );

		update_post_meta( $own, 'bp_media_saved', '1' );
		update_post_meta( $sibling, 'bp_media_saved', '1' );
		delete_post_meta( $unsent, 'bb_media_draft' );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					'draft_topic' => array(
						'data_key'   => 'draft_topic',
						'_draft_rev' => 'revAAAAAAAA',
						'data'       => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $sibling ) ) ) ),
					),
				)
			)
		);

		$response = $this->invoke_forum_draft_handler(
			$user_id,
			array(
				'data_key'    => $key,
				'object'      => 'topic',
				'post_action' => 'update',
				'_draft_rev'  => 'revBBBBBBBB',
				'data'        => array(
					'bbp_topic_content' => 'typed',
					'bbp_media'         => wp_json_encode( array( array( 'id' => $own ), array( 'id' => $unsent ) ) ),
				),
			)
		);

		$this->assertTrue( $response['success'] );
		$this->assertSame( '', get_post_meta( $own, 'bb_media_draft', true ) );
		$this->assertSame( '', get_post_meta( $sibling, 'bb_media_draft', true ) );
		$this->assertSame( '1', get_post_meta( $unsent, 'bb_media_draft', true ), 'An unsent file is still marked.' );
	}
}
