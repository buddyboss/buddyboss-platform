<?php
/**
 * @group core
 * @group drafts
 */
class BP_Tests_Core_Drafts extends BP_UnitTestCase {

	/**
	 * Forum ID that filter_block_unreadable_forum() denies.
	 *
	 * @var int
	 */
	protected $unreadable_forum_id = 0;

	/**
	 * State for the concurrent-tab injection used by the M2 race tests.
	 *
	 * @var int
	 */
	protected $race_user_id = 0;

	/**
	 * @var int
	 */
	protected $race_calls = 0;

	/**
	 * @var string
	 */
	protected $race_mode = '';

	/**
	 * @var string
	 */
	protected $race_key = '';

	/**
	 * @var bool
	 */
	protected $race_done = false;

	/**
	 * Which bb_draft_max_size() call the competing write actually landed on.
	 *
	 * @var int
	 */
	protected $race_fired_at = 0;

	/**
	 * @var bool
	 */
	protected $race_reentrant = false;

	public function test_draft_meta_key_matching_accepts_only_buddyboss_shapes() {
		$this->assertTrue( bb_draft_is_draft_meta_key( 'draft_user' ) );
		$this->assertTrue( bb_draft_is_draft_meta_key( 'draft_user_5' ) );
		$this->assertTrue( bb_draft_is_draft_meta_key( 'draft_group_12' ) );
		$this->assertTrue( bb_draft_is_draft_meta_key( 'bb_user_topic_reply_draft' ) );

		// Third-party keys sharing the prefix must never match (PROD-9621 R2-M2).
		$this->assertFalse( bb_draft_is_draft_meta_key( 'draft_custom_thing' ) );
		$this->assertFalse( bb_draft_is_draft_meta_key( 'draft_group_extra' ) );
		$this->assertFalse( bb_draft_is_draft_meta_key( 'draft_userdata' ) );
		$this->assertFalse( bb_draft_is_draft_meta_key( 'draft_group_' ) );
		$this->assertFalse( bb_draft_is_draft_meta_key( 'draft_group_12abc' ) );
		$this->assertFalse( bb_draft_is_draft_meta_key( 'session_tokens' ) );
	}

	public function test_strip_data_urls_removes_multi_megabyte_payload_and_keeps_text() {
		$content  = 'Text before <img src="data:image/png;base64,' . str_repeat( 'A', 1600000 ) . '"> and after.';
		$stripped = bb_draft_strip_data_urls( $content );

		$this->assertStringContainsString( 'Text before', $stripped );
		$this->assertStringContainsString( 'and after.', $stripped );
		$this->assertStringNotContainsString( 'data:image', $stripped );
		$this->assertLessThan( 200, strlen( $stripped ) );
	}

	public function test_strip_data_urls_leaves_normal_content_untouched() {
		$plain = 'No images here at all';
		$this->assertSame( $plain, bb_draft_strip_data_urls( $plain ) );

		$normal_img = 'Look: <img src="https://example.com/pic.png" alt="x"> done';
		$this->assertSame( $normal_img, bb_draft_strip_data_urls( $normal_img ) );
	}

	public function test_strip_data_urls_spares_normal_images_when_a_data_url_is_present() {
		// The fixture MUST contain a data: URL so the removal regexes actually
		// run - a data-free fixture early-returns and proves nothing.
		$mixed = 'A <img src="data:image/png;base64,QUJD"> B <img src="https://example.com/pic.png" alt="keep"> C <img class="emojioneemoji" src="https://cdn/emoji.png" data-emoji-char="x"> D data: mentioned in text.';

		$stripped = bb_draft_strip_data_urls( $mixed );

		$this->assertStringNotContainsString( 'base64', $stripped );
		$this->assertStringContainsString( 'https://example.com/pic.png', $stripped, 'A normal linked image must survive the strip.' );
		$this->assertStringContainsString( 'emojioneemoji', $stripped, 'Emoji images must survive the strip.' );
		$this->assertStringContainsString( 'data: mentioned in text.', $stripped );
	}

	public function test_attachment_ownership_gate() {
		$owner    = self::factory()->user->create();
		$stranger = self::factory()->user->create();

		$attachment_id = self::factory()->attachment->create( array( 'post_author' => $owner ) );
		$post_id       = self::factory()->post->create( array( 'post_author' => $owner ) );

		$this->assertTrue( bb_user_can_manage_draft_attachment( $attachment_id, false, $owner ) );

		// Another member's attachment must be untouchable (PROD-9621 RF-1).
		$this->assertFalse( bb_user_can_manage_draft_attachment( $attachment_id, false, $stranger ) );

		// Non-attachment posts and invalid IDs never qualify.
		$this->assertFalse( bb_user_can_manage_draft_attachment( $post_id, false, $owner ) );
		$this->assertFalse( bb_user_can_manage_draft_attachment( 0, false, $owner ) );
		$this->assertFalse( bb_user_can_manage_draft_attachment( 999999999, false, $owner ) );
	}

	public function test_activity_data_key_validation() {
		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();

		// Own-feed draft.
		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_user', 'user', 0, $u1 ) );

		// Composing on ANOTHER member's profile is a legitimate flow; the key
		// lives under the saving user's own meta (PROD-9621 RF-6).
		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_user_' . $u2, 'user', 0, $u1 ) );

		// Nonexistent member suffix, forged shapes, arbitrary keys: rejected.
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_user_999999999', 'user', 0, $u1 ) );
		$this->assertFalse( bb_draft_validate_activity_data_key( 'session_tokens', 'user', 0, $u1 ) );
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_userx', 'user', 0, $u1 ) );
	}

	public function test_activity_data_key_validation_for_groups() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$member     = self::factory()->user->create();
		$non_member = self::factory()->user->create();
		$group_id   = self::factory()->group->create( array( 'creator_id' => $member ) );

		// Draft saves run as the logged-in member, like the publish path.
		wp_set_current_user( $member );

		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_group_' . $group_id, 'group', $group_id, $member ) );

		// Non-members, mismatched item ids, and unknown groups: rejected.
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_group_' . $group_id, 'group', $group_id, $non_member ) );
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_group_' . $group_id, 'group', $group_id + 1, $member ) );
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_group_999999999', 'group', 999999999, $member ) );
	}

	/**
	 * A group draft follows the group's "who can post" setting, as publishing does.
	 */
	public function test_activity_group_draft_follows_group_posting_setting() {
		if ( ! bp_is_active( 'groups' ) ) {
			$this->markTestSkipped( 'Groups component is not active.' );
		}

		$admin    = self::factory()->user->create();
		$member   = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $admin ) );
		$key      = 'draft_group_' . $group_id;

		groups_join_group( $group_id, $member );
		groups_update_groupmeta( $group_id, 'activity_feed_status', 'admins' );

		wp_set_current_user( $member );
		$this->assertFalse( bb_draft_validate_activity_data_key( $key, 'group', $group_id, $member ) );

		// The member still manages (fetches, discards) a draft they already hold.
		$this->assertTrue( bb_draft_validate_activity_data_key( $key, 'group', $group_id, $member, 'manage' ) );

		wp_set_current_user( $admin );
		$this->assertTrue( bb_draft_validate_activity_data_key( $key, 'group', $group_id, $admin ) );

		groups_update_groupmeta( $group_id, 'activity_feed_status', 'members' );

		wp_set_current_user( $member );
		$this->assertTrue( bb_draft_validate_activity_data_key( $key, 'group', $group_id, $member ) );
	}

	public function test_topic_reply_data_key_validation() {
		if ( ! function_exists( 'bbp_get_forum_post_type' ) ) {
			$this->markTestSkipped( 'Forums component is not loaded.' );
		}

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum_id ) );
		// A legitimate reply BELONGS to the topic named in its key (L9): the
		// validator now rejects a reply from a different topic, so the fixture
		// must set that membership for the valid-shape assertion below.
		$reply_id = self::factory()->post->create( array( 'post_type' => bbp_get_reply_post_type(), 'post_parent' => $topic_id ) );
		update_post_meta( $reply_id, '_bbp_topic_id', $topic_id );

		// The five shapes the forum composer builds.
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_topic' ) );
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_reply' ) );
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_discussion_' . $forum_id ) );
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_id ) );
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_id . '_' . $reply_id ) );

		// Wrong post types and unknown IDs: rejected.
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_discussion_' . $topic_id ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $forum_id ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_id . '_' . $forum_id ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_discussion_999999999' ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'topic_' . $topic_id ) );
	}

	public function test_budget_eviction_removes_oldest_and_spares_third_party_meta() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'draft_group_1',
			array(
				'data_key'        => 'draft_group_1',
				'data'            => array( 'content' => str_repeat( 'a', 200 ) ),
				'_draft_saved_at' => 100,
			)
		);
		bp_update_user_meta(
			$user_id,
			'draft_group_2',
			array(
				'data_key'        => 'draft_group_2',
				'data'            => array( 'content' => str_repeat( 'b', 200 ) ),
				'_draft_saved_at' => 200,
			)
		);

		// Third-party meta sharing the prefix must survive every sweep.
		bp_update_user_meta( $user_id, 'draft_custom_thing', str_repeat( 'z', 200 ) );

		// Compute the fixture sizes independently and set the cap so that
		// exactly ONE eviction (the oldest draft) makes the new save fit.
		$size_newest = strlen( maybe_serialize( bp_get_user_meta( $user_id, 'draft_group_2', true ) ) );
		$new_size    = 400;
		$total_cap   = $size_newest + $new_size;

		add_filter(
			'bb_draft_user_total_max_size',
			function () use ( $total_cap ) {
				return $total_cap;
			}
		);

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', $new_size );

		$this->assertTrue( $result['allowed'] );
		$this->assertSame( array( 'draft_group_1' ), $result['evicted'], 'Only the OLDEST draft may be evicted.' );

		// Assert stored state directly - the independent source of truth.
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'Evicted draft row must be deleted.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_group_2' ), 'Newer draft must survive.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_custom_thing' ), 'Third-party draft_* meta must never be touched.' );
	}

	public function test_save_eviction_hands_back_the_evicted_entry_and_keeps_its_stamp() {
		$user_id = self::factory()->user->create();
		$att     = $this->make_stamped_unsaved_attachment( $user_id );
		$oldest  = array(
			'data_key'        => 'draft_group_1',
			'data'            => array(
				'content' => str_repeat( 'a', 200 ),
				'media'   => array( array( 'id' => $att ) ),
			),
			'_draft_saved_at' => 100,
		);

		bp_update_user_meta( $user_id, 'draft_group_1', $oldest );

		$total_cap = 400;
		add_filter(
			'bb_draft_user_total_max_size',
			function () use ( $total_cap ) {
				return $total_cap;
			}
		);

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 400 );

		$this->assertTrue( $result['allowed'] );
		$this->assertSame( array( 'draft_group_1' ), $result['evicted'] );
		$this->assertSame( $oldest, $result['entries']['draft_group_1'], 'The evicted entry must come back so the browser can keep it.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'The row itself is still removed from usermeta.' );
		$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'A handed-back draft still references its file, so the stamp is kept for the sweep.' );
	}

	public function test_beacon_save_refuses_instead_of_evicting() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'draft_group_1',
			array(
				'data_key'        => 'draft_group_1',
				'data'            => array( 'content' => str_repeat( 'a', 200 ) ),
				'_draft_saved_at' => 100,
			)
		);

		add_filter(
			'bb_draft_user_total_max_size',
			function () {
				return 400;
			}
		);

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 400, 'beacon' );

		$this->assertFalse( $result['allowed'], 'A page-unload save cannot receive a hand-back, so it must not evict.' );
		$this->assertSame( 'drafts_over_cap', $result['reason'] );
		$this->assertSame( array(), $result['evicted'] );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'The older draft must survive a refused beacon save.' );

		// A beacon save that fits is stored normally.
		$fits = bb_draft_enforce_user_budget( $user_id, 'draft_user', 10, 'beacon' );
		$this->assertTrue( $fits['allowed'] );
	}

	public function test_meta_budget_refuses_save_for_heavy_meta_user() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta( $user_id, 'unrelated_heavy_meta', str_repeat( 'x', 2000 ) );

		add_filter(
			'bb_draft_user_meta_budget',
			function () {
				return 1000;
			}
		);

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 500 );

		$this->assertFalse( $result['allowed'], 'Save must be refused when total user meta would exceed the platform budget.' );
		$this->assertSame( array(), $result['evicted'], 'A refusal must not evict anything.' );
	}

	public function test_meta_budget_allows_save_for_light_meta_user() {
		// Negative control for the refusal test: without heavy meta the same
		// save passes under the same filtered budget.
		$user_id = self::factory()->user->create();

		add_filter(
			'bb_draft_user_meta_budget',
			function () {
				return 1000000;
			}
		);

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 500 );

		$this->assertTrue( $result['allowed'] );
	}

	public function test_dispose_unstamps_owned_attachments_and_deletes_row() {
		$user_id       = self::factory()->user->create();
		$attachment_id = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $attachment_id, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array(
					'content' => 'x',
					'media'   => array( array( 'id' => $attachment_id ) ),
				),
			)
		);

		$this->assertTrue( bb_draft_dispose( $user_id, 'draft_user' ) );

		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ) );
		$this->assertEmpty( get_post_meta( $attachment_id, 'bb_media_draft', true ), 'Disposal must release the bb_media_draft stamp.' );
	}

	public function test_dispose_inner_forum_draft_rewrites_row_and_deletes_when_empty() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'   => array( 'data' => array( 'bbp_topic_content' => 'one' ) ),
				'draft_reply_5' => array( 'data' => array( 'bbp_reply_content' => 'two' ) ),
			)
		);

		$this->assertTrue( bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', 'draft_topic' ) );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertIsArray( $row );
		$this->assertArrayNotHasKey( 'draft_topic', $row );
		$this->assertArrayHasKey( 'draft_reply_5', $row, 'The sibling inner draft must survive.' );

		// Removing the last inner draft deletes the row instead of storing array() (RF-7).
		$this->assertTrue( bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', 'draft_reply_5' ) );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'bb_user_topic_reply_draft' ) );
	}

	/**
	 * bb_draft_dispose() must write the row BEFORE it releases attachment stamps.
	 *
	 * The activity and forum save handlers, the forum inner-key disposer and
	 * the healer all read what the release needs before the write and release
	 * after it, and the activity handler states that rule outright: releasing
	 * first would expose the attachments of a draft that still exists if
	 * anything below failed. bb_draft_dispose() did the opposite in both of its
	 * branches. Every removal path routes through it - the member's discard,
	 * the per-user budget eviction inside an ordinary autosave (possibly several
	 * times per request) and the expiry sweep - and a 50-attachment draft spends
	 * ~150 round trips inside the release loop, so a fatal, a timeout or a
	 * killed worker in that window left a live draft stored with its media
	 * unprotected, and the 6-hourly orphan cron hard-deleted it. The reverse
	 * failure, a stamp outliving its draft, is a leak the daily sweep collects.
	 *
	 * Asserted on all three write shapes: inner key with a surviving sibling
	 * (row rewrite), last inner key (row delete) and whole row (row delete).
	 */
	public function test_dispose_releases_attachment_stamps_only_after_the_row_write() {
		$user_id = self::factory()->user->create();

		// Inner key, sibling survives: the row is REWRITTEN.
		$first  = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		$second = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		update_post_meta( $first, 'bb_media_draft', 1 );
		update_post_meta( $second, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'   => array( 'data' => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $first ) ) ) ) ),
				'draft_reply_5' => array( 'data' => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $second ) ) ) ) ),
			)
		);

		$order = $this->record_dispose_order( 'bb_user_topic_reply_draft', array( $user_id, 'bb_user_topic_reply_draft', 'draft_topic' ) );
		$this->assert_release_follows_row_write( $order, 'Inner-key disposal that rewrites the row must release the stamp after the rewrite.' );
		$this->assertSame( '', (string) get_post_meta( $first, 'bb_media_draft', true ), 'Premise: the disposed inner draft attachment must still be released.' );
		$this->assertSame( '1', (string) get_post_meta( $second, 'bb_media_draft', true ), 'Premise: the surviving sibling attachment must keep its stamp.' );

		// Last inner key: the row is DELETED.
		$order = $this->record_dispose_order( 'bb_user_topic_reply_draft', array( $user_id, 'bb_user_topic_reply_draft', 'draft_reply_5' ) );
		$this->assert_release_follows_row_write( $order, 'Disposing the last inner draft must release the stamp after the row delete.' );
		$this->assertSame( '', (string) get_post_meta( $second, 'bb_media_draft', true ), 'Premise: the last inner draft attachment must be released.' );

		// Whole row (activity shape): the row is DELETED.
		$activity_attachment = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		update_post_meta( $activity_attachment, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'media' => array( array( 'id' => $activity_attachment ) ) ),
			)
		);

		$order = $this->record_dispose_order( 'draft_user', array( $user_id, 'draft_user' ) );
		$this->assert_release_follows_row_write( $order, 'Whole-row disposal must release the stamps after the row delete.' );
		$this->assertSame( '', (string) get_post_meta( $activity_attachment, 'bb_media_draft', true ), 'Premise: the whole-row disposal must still release the stamp.' );
	}

	/**
	 * Run bb_draft_dispose() while recording the order of the draft-row write
	 * and the attachment-stamp releases.
	 *
	 * @param string $meta_key Draft usermeta key the disposal writes.
	 * @param array  $args     Arguments for bb_draft_dispose().
	 * @return string[] Sequence of 'row' and 'release' events.
	 */
	protected function record_dispose_order( $meta_key, $args ) {
		$order    = array();
		$row_key  = bp_get_user_meta_key( $meta_key );
		$on_row   = function ( $meta_ids, $object_id, $written_key ) use ( &$order, $row_key ) {
			if ( $written_key === $row_key ) {
				$order[] = 'row';
			}
		};
		$on_stamp = function ( $meta_ids, $object_id, $deleted_key ) use ( &$order ) {
			if ( 'bb_media_draft' === $deleted_key ) {
				$order[] = 'release';
			}
		};

		add_action( 'updated_user_meta', $on_row, 10, 3 );
		add_action( 'deleted_user_meta', $on_row, 10, 3 );
		add_action( 'deleted_post_meta', $on_stamp, 10, 3 );

		$this->assertTrue( call_user_func_array( 'bb_draft_dispose', $args ), 'Premise: the disposal must report success.' );

		remove_action( 'updated_user_meta', $on_row, 10 );
		remove_action( 'deleted_user_meta', $on_row, 10 );
		remove_action( 'deleted_post_meta', $on_stamp, 10 );

		return $order;
	}

	/**
	 * Assert that no stamp release precedes the draft-row write.
	 *
	 * @param string[] $order   Recorded event sequence.
	 * @param string   $message Failure message.
	 * @return void
	 */
	protected function assert_release_follows_row_write( $order, $message ) {
		$row_indexes     = array_keys( $order, 'row', true );
		$release_indexes = array_keys( $order, 'release', true );

		$this->assertNotEmpty( $row_indexes, 'Premise: the disposal must have written the draft row.' );
		$this->assertNotEmpty( $release_indexes, 'Premise: the disposal must have released a stamp.' );
		$this->assertGreaterThan( max( $row_indexes ), min( $release_indexes ), $message );
	}

	public function test_dispose_rejects_non_draft_keys() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta( $user_id, 'draft_custom_thing', array( 'data' => array() ) );

		$this->assertFalse( bb_draft_dispose( $user_id, 'draft_custom_thing' ) );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_custom_thing' ) );
	}

	public function test_manage_context_validates_shape_only() {
		$user_id = self::factory()->user->create();

		// A slim delete carries no data member: group ID unavailable, and the
		// member may have left the group - shape-only validation must accept.
		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_group_12345', 'group', 0, $user_id, 'manage' ) );
		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_user', 'user', 0, $user_id, 'manage' ) );
		$this->assertTrue( bb_draft_validate_activity_data_key( 'draft_user_999999', 'user', 0, $user_id, 'manage' ) );

		// Forged shapes stay rejected even in manage context.
		$this->assertFalse( bb_draft_validate_activity_data_key( 'session_tokens', 'user', 0, $user_id, 'manage' ) );
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_group_x', 'group', 0, $user_id, 'manage' ) );

		// Negative control: the SAVE context still enforces membership.
		$this->assertFalse( bb_draft_validate_activity_data_key( 'draft_group_12345', 'group', 12345, $user_id, 'save' ) );
	}

	public function test_heal_context_bypasses_the_meta_budget_refusal() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta( $user_id, 'unrelated_heavy_meta', str_repeat( 'x', 5000 ) );
		bp_update_user_meta(
			$user_id,
			'draft_group_1',
			array(
				'data_key'        => 'draft_group_1',
				'data'            => array( 'content' => str_repeat( 'a', 2000 ) ),
				'_draft_saved_at' => 100,
			)
		);
		bp_update_user_meta(
			$user_id,
			'draft_group_2',
			array(
				'data_key'        => 'draft_group_2',
				'data'            => array( 'content' => str_repeat( 'b', 2000 ) ),
				'_draft_saved_at' => 200,
			)
		);

		add_filter(
			'bb_draft_user_meta_budget',
			function () {
				return 4000; // The user's total meta (7000+) exceeds this.
			}
		);
		add_filter(
			'bb_draft_user_total_max_size',
			function () {
				return 2500; // Combined drafts (4000+) exceed this.
			}
		);

		// The save context refuses this user outright (negative control)...
		$save = bb_draft_enforce_user_budget( $user_id, 'draft_user', 100, 'save' );
		$this->assertFalse( $save['allowed'] );
		$this->assertSame( array(), $save['evicted'] );

		// ...which is exactly why the HEAL context must not: it exists for
		// users over the refusal threshold. Oldest draft evicted, budget met.
		$heal = bb_draft_enforce_user_budget( $user_id, '', 0, 'heal' );
		$this->assertTrue( $heal['allowed'] );
		$this->assertSame( array( 'draft_group_1' ), $heal['evicted'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ) );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_group_2' ) );
	}

	public function test_forum_row_heals_at_inner_granularity_not_wholesale() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'    => array(
					'data'            => array( 'bbp_topic_content' => str_repeat( 'a', 3000 ) ),
					'_draft_saved_at' => 100,
				),
				'draft_reply_5'  => array(
					'data'            => array( 'bbp_reply_content' => str_repeat( 'b', 300 ) ),
					'_draft_saved_at' => 200,
				),
			)
		);

		add_filter(
			'bb_draft_max_size',
			function () {
				return 1000; // draft_topic (3000+) exceeds; draft_reply_5 does not.
			}
		);

		bb_draft_heal_forum_row( $user_id );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertIsArray( $row, 'The row must survive healing - never disposed wholesale.' );
		$this->assertArrayNotHasKey( 'draft_topic', $row, 'The oversized inner draft is disposed.' );
		$this->assertArrayHasKey( 'draft_reply_5', $row, 'The legal sibling inner draft survives.' );
	}

	public function test_batch_scan_survives_a_window_of_third_party_rows() {
		global $wpdb;

		$user_id = self::factory()->user->create();

		// Five third-party lookalikes inserted FIRST (lower umeta_id)...
		for ( $i = 1; $i <= 5; $i++ ) {
			add_user_meta( $user_id, 'draft_user_notes' . $i, 'third-party ' . $i );
		}
		// ...then one real BuddyBoss draft row after them.
		add_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'content' => 'real draft' ),
			)
		);

		// A window consisting entirely of filtered third-party rows must not
		// end the scan: the raw cursor advances and has_more stays true.
		$first = bb_draft_get_rows_batch( 0, 5, false );
		$this->assertSame( array(), $first['rows'] );
		$this->assertTrue( $first['has_more'] );
		$this->assertGreaterThan( 0, $first['last_id'] );

		$second = bb_draft_get_rows_batch( $first['last_id'], 5, false );
		$found  = wp_list_pluck( $second['rows'], 'meta_key' );
		$this->assertContains( 'draft_user', $found, 'The real draft past the filtered window must still be reached.' );
	}

	public function test_dispose_removes_corrupt_and_legacy_empty_rows() {
		$user_id = self::factory()->user->create();

		// A corrupt (non-array) row - e.g. a serialized value truncated
		// mid-write - is exactly the oversized shape healing must remove.
		add_user_meta( $user_id, 'draft_user', 'corrupt-not-an-array' );
		$this->assertTrue( bb_draft_dispose( $user_id, 'draft_user' ) );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ) );

		// A legacy-empty array() row (old forum publish paths) is removable too.
		add_user_meta( $user_id, 'bb_user_topic_reply_draft', array() );
		$this->assertTrue( bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft' ) );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'bb_user_topic_reply_draft' ) );

		// A missing row still reports failure - nothing was removed.
		$this->assertFalse( bb_draft_dispose( $user_id, 'draft_user' ) );

		// An inner-key request on a corrupt row has nothing addressable.
		add_user_meta( $user_id, 'bb_user_topic_reply_draft', 'corrupt' );
		$this->assertFalse( bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', 'draft_topic' ) );
	}

	public function test_cleanup_collects_legacy_empty_forum_row_and_spares_fresh_drafts() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		add_user_meta( $user_id, 'bb_user_topic_reply_draft', array() );
		add_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'fresh' ),
				'_draft_saved_at' => time(),
			)
		);

		$result = bb_drafts_delete_expired( 0 );

		$this->assertTrue( $result['complete'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'bb_user_topic_reply_draft' ), 'A legacy-empty aggregate row is collected immediately.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_user' ), 'A fresh draft survives the sweep (negative control).' );
	}

	public function test_cleanup_resumes_from_persisted_cursor_and_clears_it_on_completion() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		global $wpdb;

		$u1 = self::factory()->user->create();
		$u2 = self::factory()->user->create();

		$expired = array(
			'data_key'        => 'draft_user',
			'data'            => array( 'content' => 'old' ),
			'_draft_saved_at' => 100,
		);

		add_user_meta( $u1, 'draft_user', $expired );
		add_user_meta( $u2, 'draft_user', $expired );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$u1_row_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'draft_user'", $u1 ) );

		// Simulate a budget-interrupted previous slice that stopped after u1's row.
		update_site_option( 'bb_draft_cleanup_cursor', $u1_row_id );

		$result = bb_drafts_delete_expired( 0 );

		$this->assertTrue( $result['complete'] );
		$this->assertTrue( metadata_exists( 'user', $u1, 'draft_user' ), 'Rows before the persisted cursor were handled by the interrupted slice - not re-scanned.' );
		$this->assertFalse( metadata_exists( 'user', $u2, 'draft_user' ), 'Rows after the cursor are reached by the resumed slice.' );
		$this->assertFalse( get_site_option( 'bb_draft_cleanup_cursor' ), 'A completed pass clears the cursor so the next daily run starts fresh.' );
	}

	public function test_oneshot_heals_aggregate_oversized_user_and_disposes_corrupt_rows() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$heavy   = self::factory()->user->create();
		$light   = self::factory()->user->create();
		$corrupt = self::factory()->user->create();

		// Six ~60KB drafts: none individually over the 100KB per-draft cap,
		// combined ~360KB over the 300KB per-user budget - the "ten 90KB
		// legacy drafts" class the aggregate stage exists for.
		for ( $i = 1; $i <= 6; $i++ ) {
			add_user_meta(
				$heavy,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'data'            => array( 'content' => str_repeat( 'x', 60000 ) ),
					'_draft_saved_at' => $i,
				)
			);
		}

		add_user_meta(
			$light,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'content' => 'small' ),
			)
		);

		// A corrupt scalar row over the per-draft cap - the truncated
		// multi-MB shape the one-shot must be able to remove.
		add_user_meta( $corrupt, 'draft_user', str_repeat( 'x', 200000 ) );

		$result = bb_drafts_oneshot_batch( 0 );

		$this->assertTrue( $result['complete'] );
		$this->assertSame( 1, (int) get_site_option( 'bb_draft_oneshot_done' ) );
		$this->assertFalse( get_site_option( 'bb_draft_oneshot_state' ), 'The persisted stage state is cleared on completion.' );

		$this->assertFalse( metadata_exists( 'user', $corrupt, 'draft_user' ), 'A corrupt oversized row is disposed.' );

		$heavy_sizes = bb_draft_get_user_meta_sizes( $heavy );
		$this->assertLessThanOrEqual( bb_draft_user_total_max_size(), array_sum( $heavy_sizes['drafts'] ), 'The aggregate-oversized user is healed at upgrade, not on their next save.' );
		$this->assertFalse( metadata_exists( 'user', $heavy, 'draft_group_1' ), 'The OLDEST draft is the one evicted.' );
		$this->assertTrue( metadata_exists( 'user', $heavy, 'draft_group_6' ), 'Newer drafts survive - healing is not wholesale deletion.' );

		$this->assertTrue( metadata_exists( 'user', $light, 'draft_user' ), 'An under-budget user is untouched (negative control).' );
	}

	/**
	 * Retention below one day means "never expire", not "expire everything".
	 *
	 * Filtering the window to 0 is the obvious way to switch expiry off; if
	 * that were taken literally the cutoff would land at the current time and
	 * the next cleanup run would delete every draft on the site.
	 */
	public function test_retention_days_treats_zero_as_disabled() {
		$this->assertSame( 30, bb_draft_retention_days(), 'Default retention window.' );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_zero' ) );
		$this->assertSame( 0, bb_draft_retention_days() );
		$this->assertSame( 0, bb_draft_retention_seconds() );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_zero' ) );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_negative' ) );
		$this->assertSame( 0, bb_draft_retention_days(), 'A negative window is disabled, never a negative cutoff.' );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_negative' ) );
	}

	public function filter_retention_zero() {
		return 0;
	}

	public function filter_retention_negative() {
		return -5;
	}

	public function test_cleanup_deletes_nothing_when_retention_is_disabled() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		// Ancient by any measure - this row expires under the default window.
		add_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'ancient' ),
				'_draft_saved_at' => 100,
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_zero' ) );
		$disabled = bb_drafts_delete_expired( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_retention_zero' ) );

		$this->assertSame( 0, $disabled['deleted'] );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_user' ), 'Expiry switched off must delete nothing.' );

		// Negative control: the SAME fixture must be collected once expiry is on,
		// otherwise the assertion above would pass for the wrong reason.
		$enabled = bb_drafts_delete_expired( 0 );

		$this->assertSame( 1, $enabled['deleted'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_user' ) );
	}

	/**
	 * The forum handler's discard path must release its attachment stamps.
	 *
	 * The block that was meant to do this read one nesting level too shallow
	 * ($entry['bbp_media'] rather than $entry['data']['bbp_media']), so it was
	 * dead code and every discarded forum draft pinned its attachments out of
	 * orphan cleanup forever.
	 */
	public function test_unstamp_releases_forum_entry_attachments_at_the_data_nesting_level() {
		$user_id       = self::factory()->user->create();
		$attachment_id = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $attachment_id, 'bb_media_draft', 1 );

		$entry = array(
			'data_key'        => 'draft_reply',
			'data'            => array(
				'bbp_media' => wp_json_encode( array( array( 'id' => $attachment_id ) ) ),
			),
			'_draft_saved_at' => time(),
		);

		bb_draft_unstamp_attachments( $entry, $user_id );

		$this->assertSame( '', (string) get_post_meta( $attachment_id, 'bb_media_draft', true ), 'The stamp must be released so the orphan cron can reclaim the file.' );

		// Negative control: a shallow entry (the shape the dead code expected)
		// carries no attachment list, so nothing is collected from it.
		$other_attachment = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		update_post_meta( $other_attachment, 'bb_media_draft', 1 );

		bb_draft_unstamp_attachments( array( 'bbp_media' => wp_json_encode( array( array( 'id' => $other_attachment ) ) ) ), $user_id );

		$this->assertSame( '1', (string) get_post_meta( $other_attachment, 'bb_media_draft', true ), 'Attachment lists are only read from the entry data key.' );
	}

	/**
	 * The composer's has_draft probe must resolve the key the writers used.
	 *
	 * Writers store through bp_update_user_meta(), which passes the key through
	 * bp_get_user_meta_key(). A probe on the raw literal reports "no draft" on
	 * any install that filters that key, so the lazy fetch never fires and the
	 * member is never offered their stored draft.
	 */
	public function test_has_draft_probe_resolves_the_filtered_meta_key() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id  = self::factory()->user->create();
		$old_user = get_current_user_id();
		$this->set_current_user( $user_id );

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		// Stored exactly the way every draft writer stores it.
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply' => array(
					'data_key'        => 'draft_reply',
					'data'            => array( 'bbp_reply_content' => 'stored' ),
					'_draft_saved_at' => time(),
				),
			)
		);

		// Exercise the REAL localize function, not a restatement of the probe.
		$params = bb_nouveau_forum_localize_scripts( array() );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );
		$this->set_current_user( $old_user );

		$this->assertTrue(
			$params['forums']['has_draft'],
			'has_draft must report the draft the writers actually stored; a raw-literal probe reports false here and the member is never offered their draft.'
		);
	}

	/**
	 * The forum params name which keys hold a restorable draft, so a page
	 * fetches only when one of its own forms has one (C-04). An empty entry is
	 * not named; a held hand-back is flagged so any page still fetches it.
	 */
	public function test_forum_params_name_the_keys_with_a_restorable_draft() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id  = self::factory()->user->create();
		$old_user = get_current_user_id();
		$this->set_current_user( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_11_0' => array(
					'data_key'        => 'draft_reply_11_0',
					'data'            => array( 'bbp_reply_content' => 'stored' ),
					'_draft_saved_at' => time(),
				),
				'draft_reply_12_0' => array(
					'data_key'        => 'draft_reply_12_0',
					'data'            => array( 'bbp_reply_content' => '' ),
					'_draft_saved_at' => time(),
				),
			)
		);

		$params = bb_nouveau_forum_localize_scripts( array() );

		$this->assertTrue( $params['forums']['has_draft'] );
		$this->assertSame( array( 'draft_reply_11_0' ), $params['forums']['draft_keys'], 'Only the key with something to restore is named.' );
		$this->assertFalse( $params['forums']['has_evicted_hold'] );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'bb_user_topic_reply_draft:draft_reply_13_0' => array(
					'data_key' => 'draft_reply_13_0',
					'data'     => array( 'bbp_reply_content' => 'held' ),
				),
			)
		);

		$params = bb_nouveau_forum_localize_scripts( array() );
		$this->set_current_user( $old_user );

		$this->assertTrue( $params['forums']['has_evicted_hold'], 'A held forum hand-back is flagged so any forum page fetches it.' );
	}

	/**
	 * Recommendation #5 - the whole point of the has_draft probe is that the
	 * localized params must NOT carry the draft content (only a cheap boolean),
	 * so page HTML stays small and the full draft is fetched lazily. Assert the
	 * payload is actually blanked, on BOTH surfaces, when a draft exists.
	 */
	public function test_localized_params_carry_no_draft_content() {
		$user_id  = self::factory()->user->create();
		$old_user = get_current_user_id();
		$this->set_current_user( $user_id );

		// Activity: a stored draft_user with real content.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array( 'data_key' => 'draft_user', '_draft_saved_at' => time(), 'data' => array( 'content' => 'PRIVATE activity draft body' ) )
		);

		$activity = bp_nouveau_activity_localize_scripts( array() );

		$this->assertTrue( $activity['activity']['params']['has_draft'], 'Premise: activity has_draft is true.' );
		$this->assertSame(
			'',
			$activity['activity']['params']['draft_activity'],
			'Rec #5: the localized activity params must carry no draft content - draft_activity must be the empty string, not the stored draft.'
		);
		$json = wp_json_encode( $activity['activity']['params'] );
		$this->assertStringNotContainsString( 'PRIVATE activity draft body', (string) $json, 'The draft body must not leak into the localized activity params.' );

		// Forums: a stored aggregate row with real content.
		if ( bp_is_active( 'forums' ) ) {
			bp_update_user_meta(
				$user_id,
				'bb_user_topic_reply_draft',
				array( 'draft_reply' => array( 'data_key' => 'draft_reply', '_draft_saved_at' => time(), 'data' => array( 'bbp_reply_content' => 'PRIVATE forum draft body' ) ) )
			);

			$forums = bb_nouveau_forum_localize_scripts( array() );

			$this->assertTrue( $forums['forums']['has_draft'], 'Premise: forum has_draft is true.' );
			$this->assertEmpty(
				$forums['forums']['draft'],
				'Rec #5: the localized forum params must carry no draft content - the draft map must be empty.'
			);
			$this->assertStringNotContainsString( 'PRIVATE forum draft body', (string) wp_json_encode( $forums['forums'] ), 'The forum draft body must not leak into the localized params.' );
		}

		$this->set_current_user( $old_user );
	}

	/**
	 * Replacing a draft must not strip protection from attachments it keeps.
	 *
	 * A restored draft re-sends its stored attachment list verbatim, so the
	 * kept attachments appear in BOTH the replaced and the replacing entry.
	 * Unstamping the whole replaced entry leaves them unprotected with
	 * bp_media_saved = 0, and bp_media_delete_orphaned_attachments() then
	 * hard-deletes a file the stored draft still references (PROD-9621 N1).
	 */
	public function test_replacing_a_draft_keeps_stamps_on_attachments_it_still_holds() {
		$user_id = self::factory()->user->create();

		$kept    = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		$dropped = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $kept, 'bb_media_draft', 1 );
		update_post_meta( $dropped, 'bb_media_draft', 1 );

		$previous = array(
			'data_key' => 'draft_reply',
			'data'     => array(
				'bbp_media' => wp_json_encode(
					array(
						array( 'id' => $kept, 'bb_media_draft' => 1 ),
						array( 'id' => $dropped, 'bb_media_draft' => 1 ),
					)
				),
			),
		);

		// The replacing entry keeps $kept and carries the stored flag back, which
		// is exactly the shape a flag-gated stamp would refuse to re-apply.
		$current = array(
			'data_key' => 'draft_reply',
			'data'     => array(
				'bbp_media' => wp_json_encode( array( array( 'id' => $kept, 'bb_media_draft' => 1 ) ) ),
			),
		);

		$released = bb_draft_release_replaced_attachments( $previous, $current, $user_id );

		$this->assertSame( array( $dropped ), $released, 'Only the attachment the new entry dropped may be released.' );
		$this->assertSame( '1', (string) get_post_meta( $kept, 'bb_media_draft', true ), 'A kept attachment must stay protected, or the orphan cron deletes a file the draft still references.' );
		$this->assertSame( '', (string) get_post_meta( $dropped, 'bb_media_draft', true ), 'A dropped attachment must be released so the orphan cron can reclaim it.' );
	}

	/**
	 * A discard carries no data member, so every attachment is released.
	 */
	public function test_discarding_a_draft_releases_every_attachment_it_held() {
		$user_id       = self::factory()->user->create();
		$attachment_id = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $attachment_id, 'bb_media_draft', 1 );

		$previous = array(
			'data_key' => 'draft_reply',
			'data'     => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $attachment_id ) ) ) ),
		);

		// The slim delete payload the client sends: data omitted entirely.
		$released = bb_draft_release_replaced_attachments( $previous, array( 'data_key' => 'draft_reply' ), $user_id );

		$this->assertSame( array( $attachment_id ), $released );
		$this->assertSame( '', (string) get_post_meta( $attachment_id, 'bb_media_draft', true ) );
	}

	/**
	 * Attachments the acting member does not own are never touched.
	 */
	public function test_release_never_touches_a_foreign_attachment() {
		$user_id   = self::factory()->user->create();
		$other_id  = self::factory()->user->create();
		$foreign   = self::factory()->attachment->create( array( 'post_author' => $other_id ) );

		update_post_meta( $foreign, 'bb_media_draft', 1 );

		$previous = array(
			'data_key' => 'draft_reply',
			'data'     => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $foreign ) ) ) ),
		);

		$released = bb_draft_release_replaced_attachments( $previous, array(), $user_id );

		$this->assertSame( array(), $released );
		$this->assertSame( '1', (string) get_post_meta( $foreign, 'bb_media_draft', true ) );
	}

	/**
	 * A filtered user-meta key must still be recognised as a draft key.
	 *
	 * Writers store through bp_update_user_meta(), so on any install that
	 * filters bp_get_user_meta_key the stored key is not the literal one. The
	 * caps, the expiry cron and the healing pass all read raw keys back out of
	 * the table, so they need the inverse of that filter (PROD-9621 N2).
	 */
	public function test_logical_meta_key_inverts_the_user_meta_key_filter() {
		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		$this->assertSame( 'draft_user', bb_draft_logical_meta_key( 'bbtest_draft_user' ) );
		$this->assertSame( 'draft_group_12', bb_draft_logical_meta_key( 'bbtest_draft_group_12' ) );
		$this->assertSame( 'bb_user_topic_reply_draft', bb_draft_logical_meta_key( 'bbtest_bb_user_topic_reply_draft' ) );

		// An unprefixed row is NOT ours on this install - acting on it would
		// re-filter the key onto a different, live row.
		$this->assertSame( '', bb_draft_logical_meta_key( 'draft_user' ) );
		// Third-party keys still never match, prefixed or not.
		$this->assertSame( '', bb_draft_logical_meta_key( 'bbtest_draft_userdata' ) );
		$this->assertSame( '', bb_draft_logical_meta_key( 'bbtest_draft_group_extra' ) );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		// Unfiltered install: identity.
		$this->assertSame( 'draft_user', bb_draft_logical_meta_key( 'draft_user' ) );
		$this->assertSame( '', bb_draft_logical_meta_key( 'bbtest_draft_user' ) );
	}

	/**
	 * The size measurement must see drafts stored under a filtered key.
	 *
	 * Measuring raw literals reports zero draft bytes on a filtered install,
	 * so no per-user cap can ever fire there (PROD-9621 N2).
	 */
	public function test_meta_sizes_measure_drafts_stored_under_a_filtered_key() {
		$user_id = self::factory()->user->create();

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => str_repeat( 'a', 500 ) ),
				'_draft_saved_at' => time(),
			)
		);

		bb_draft_flush_user_meta_sizes( $user_id );
		$sizes = bb_draft_get_user_meta_sizes( $user_id );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertArrayHasKey( 'draft_user', $sizes['drafts'], 'Sizes must be keyed by the logical key the writers asked for.' );
		$this->assertGreaterThan( 500, $sizes['drafts']['draft_user'] );
	}

	/**
	 * The expiry sweep must collect a filtered row and leave a stray raw one.
	 *
	 * Matching raw literals made the sweep hand bb_draft_dispose() an
	 * unfiltered key, which re-filtered onto the member's LIVE draft and
	 * deleted that instead - while the row actually found survived
	 * (PROD-9621 N2).
	 */
	public function test_expiry_sweep_acts_on_the_stored_key_not_a_raw_lookalike() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		// A stray unfiltered row a migration could have left behind.
		update_user_meta( $user_id, 'draft_user', 'STRAY-RAW-ROW' );

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		// The member's real draft, expired, stored the way every writer stores.
		bp_update_user_meta(
			$user_id,
			'draft_group_77',
			array(
				'data_key'        => 'draft_group_77',
				'data'            => array( 'content' => 'expired group draft' ),
				'_draft_saved_at' => 100,
			)
		);

		// And a fresh one that must survive the sweep untouched.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'fresh draft' ),
				'_draft_saved_at' => time(),
			)
		);

		delete_site_option( 'bb_draft_cleanup_cursor' );
		bb_drafts_delete_expired( 0 );

		$expired = bp_get_user_meta( $user_id, 'draft_group_77', true );
		$fresh   = bp_get_user_meta( $user_id, 'draft_user', true );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		$stray = get_user_meta( $user_id, 'draft_user', true );

		$this->assertSame( '', $expired, 'The expired filtered draft must be collected.' );
		$this->assertNotEmpty( $fresh, 'A fresh draft must survive - deleting it is the wrong-row bug.' );
		$this->assertSame( 'STRAY-RAW-ROW', $stray, 'An unfiltered lookalike row is not ours on this install and must be left alone.' );
	}

	/**
	 * A key filter that cannot be inverted must stop the sweep, not guess.
	 */
	public function test_non_invertible_key_filter_disables_the_sweep() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'expired' ),
				'_draft_saved_at' => 100,
			)
		);

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_hash_user_meta_key' ) );

		$wrap  = bb_draft_meta_key_wrap();
		$batch = bb_draft_get_rows_batch( 0, 200, false );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_hash_user_meta_key' ) );

		$this->assertFalse( $wrap['invertible'], 'A hashing filter is not a wrap and must be reported as non-invertible.' );
		$this->assertSame( array(), $batch['rows'], 'Without an invertible wrap the sweep must return nothing rather than delete on a guess.' );
		$this->assertFalse( $batch['has_more'] );
		$this->assertNotEmpty( get_user_meta( $user_id, 'draft_user', true ), 'Nothing may be removed while keys cannot be attributed.' );
	}

	/**
	 * M1: a filter scoped to the draft keys leaves the internal probe key
	 * unchanged, so bb_draft_meta_key_wrap()'s identity short-circuit used to
	 * report invertible=true while every real stored key was actually wrapped -
	 * silently disabling the cap, eviction, expiry and healing. The wrap must
	 * VERIFY against the real canonical keys even in the identity case, and
	 * decline (invertible=false) when the probe-derived wrap does not describe
	 * them, so the sweep never deletes on a guess.
	 */
	public function test_draft_scoped_filter_keeps_the_maintenance_layer_working() {
		$user_id = self::factory()->user->create();

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_draft_scoped_user_meta_key' ) );

		// Stored through the writer, so it lands under the WRAPPED key.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'expired' ),
				'_draft_saved_at' => 100,
			)
		);

		$wrap  = bb_draft_meta_key_wrap();
		$batch = bb_draft_get_rows_batch( 0, 200, false );

		// The wrap follows the real draft key, so it is derivable and correct -
		// NOT the silent identity that used to make everything inert (M1).
		$this->assertTrue( $wrap['invertible'], 'A pure draft-scoped wrap must be invertible, not fall through to identity.' );
		$this->assertSame( 'bbdraft_', $wrap['prefix'], 'The wrap prefix must be derived from the real filtered key.' );
		$this->assertSame( '', $wrap['suffix'] );

		// The sweep now SEES the row and reports its LOGICAL key, so the cap,
		// eviction, expiry and healing are no longer disabled.
		$this->assertCount( 1, $batch['rows'], 'The maintenance scan must see the stored draft under a draft-scoped filter.' );
		$this->assertSame( 'draft_user', $batch['rows'][0]['meta_key'], 'The scan must map the wrapped key back to its logical form.' );

		// End-to-end: the expiry sweep actually removes the expired draft.
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$result = bb_drafts_delete_expired( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_draft_scoped_user_meta_key' ) );

		$this->assertSame( 1, $result['deleted'], 'The expiry sweep must actually delete the expired draft, proving the layer is not inert.' );
	}

	/**
	 * Retain drafts for one day (for expiry tests).
	 *
	 * @return int
	 */
	public function filter_one_day_retention() {
		return 1;
	}

	/**
	 * Count of writes to the aggregate forum draft row (for M4).
	 *
	 * @var int
	 */
	protected $agg_row_writes = 0;

	/**
	 * Record a write to the aggregate forum draft row.
	 *
	 * @param int    $meta_id   Meta row ID.
	 * @param int    $object_id User ID.
	 * @param string $meta_key  Meta key.
	 * @return void
	 */
	/**
	 * Count of bb_draft_cleanup_lock (re)sets (for M6).
	 *
	 * @var int
	 */
	protected $cleanup_lock_sets = 0;

	protected $reference_scans = 0;

	/**
	 * Count a cleanup-lock set/refresh.
	 *
	 * @param mixed $value Transient value.
	 * @return mixed The value unchanged.
	 */
	public function count_cleanup_lock_set( $value ) {
		$this->cleanup_lock_sets++;

		return $value;
	}

	public function count_agg_row_write( $meta_id, $object_id, $meta_key ) {
		if ( bp_get_user_meta_key( 'bb_user_topic_reply_draft' ) === $meta_key ) {
			$this->agg_row_writes++;
		}
	}

	/**
	 * M4: the expiry sweep must remove all expired inner drafts of the
	 * aggregate row in ONE write, not one full-row write per inner draft.
	 */
	public function test_expiry_sweep_disposes_forum_inner_drafts_in_one_write() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$old     = time() - ( 40 * DAY_IN_SECONDS );
		$now     = time();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_1' => array( 'data_key' => 'draft_reply_1', '_draft_saved_at' => $old, 'data' => array( 'bbp_reply_content' => 'expired 1' ) ),
				'draft_reply_2' => array( 'data_key' => 'draft_reply_2', '_draft_saved_at' => $old, 'data' => array( 'bbp_reply_content' => 'expired 2' ) ),
				'draft_reply_3' => array( 'data_key' => 'draft_reply_3', '_draft_saved_at' => $old, 'data' => array( 'bbp_reply_content' => 'expired 3' ) ),
				'draft_reply_9' => array( 'data_key' => 'draft_reply_9', '_draft_saved_at' => $now, 'data' => array( 'bbp_reply_content' => 'fresh' ) ),
			)
		);

		$this->agg_row_writes = 0;
		add_action( 'updated_user_meta', array( $this, 'count_agg_row_write' ), 10, 3 );
		add_action( 'added_user_meta', array( $this, 'count_agg_row_write' ), 10, 3 );

		$result = bb_drafts_delete_expired( 0 );

		remove_action( 'updated_user_meta', array( $this, 'count_agg_row_write' ), 10 );
		remove_action( 'added_user_meta', array( $this, 'count_agg_row_write' ), 10 );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame( 3, $result['deleted'], 'The three expired inner drafts must be removed.' );
		$this->assertIsArray( $stored );
		$this->assertArrayHasKey( 'draft_reply_9', $stored, 'The fresh inner draft must survive.' );
		$this->assertArrayNotHasKey( 'draft_reply_1', $stored );
		$this->assertSame(
			1,
			$this->agg_row_writes,
			'All expired inner drafts must be removed in ONE row write, not one per draft.'
		);
	}

	/**
	 * M6: the cleanup lock must be refreshed each window, so an unlimited CLI
	 * drain that outlasts the 5-minute TTL keeps holding it instead of letting
	 * the daily cron in to share the cursor.
	 */
	public function test_expiry_sweep_refreshes_its_lock_each_window() {
		$this->isolate_draft_maintenance();

		// More than one scan window (200) so the sweep loops at least twice.
		for ( $i = 1; $i <= 250; $i++ ) {
			bp_update_user_meta(
				self::factory()->user->create(),
				'draft_group_' . $i,
				array( 'data_key' => 'draft_group_' . $i, '_draft_saved_at' => time(), 'data' => array( 'content' => 'x' ) )
			);
		}

		$this->cleanup_lock_sets = 0;
		add_filter( 'pre_set_site_transient_bb_draft_cleanup_lock', array( $this, 'count_cleanup_lock_set' ) );

		bb_drafts_delete_expired( 0 );

		remove_filter( 'pre_set_site_transient_bb_draft_cleanup_lock', array( $this, 'count_cleanup_lock_set' ) );

		$this->assertGreaterThanOrEqual(
			2,
			$this->cleanup_lock_sets,
			'The lock must be set once at the top and refreshed at least once inside the window loop.'
		);
	}

	/**
	 * Make a draft-stamped, unsaved attachment with a back-dated post date.
	 *
	 * @param int    $owner_id   Attachment author.
	 * @param int    $days_old   How many days back to date it.
	 * @param string $saved_meta Saved-flag meta key: bp_media_saved, bp_document_saved or bp_video_saved.
	 * @return int Attachment ID.
	 */
	protected function make_stamped_unsaved_attachment( $owner_id, $days_old = 40, $saved_meta = 'bp_media_saved' ) {
		$id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'post_author' => $owner_id,
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - ( $days_old * DAY_IN_SECONDS ) ),
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( $days_old * DAY_IN_SECONDS ) ),
			)
		);
		update_post_meta( $id, $saved_meta, '0' );
		update_post_meta( $id, 'bb_media_draft', 1 );

		$this->assertNotWPError( $id, 'Fixture: the factory must return an ID, not a WP_Error.' );

		return (int) $id;
	}

	/**
	 * An evicted draft's file stays protected for the retention counted from
	 * the eviction, not from its upload (V10).
	 */
	public function test_sweep_keeps_the_stamp_of_a_recently_evicted_draft_file() {
		$user_id = self::factory()->user->create();
		$evicted = $this->make_stamped_unsaved_attachment( $user_id, 40 );
		$plain   = $this->make_stamped_unsaved_attachment( $user_id, 40 );

		bb_draft_mark_evicted_attachments(
			array( array( 'data' => array( 'media' => array( array( 'id' => $evicted ) ) ) ) ),
			$user_id
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '1', (string) get_post_meta( $evicted, 'bb_media_draft', true ), 'A file of a just-evicted (handed-back) draft keeps its stamp.' );
		$this->assertSame( '', (string) get_post_meta( $plain, 'bb_media_draft', true ), 'Control: an old unreferenced stamp is still released.' );

		// Once the eviction itself is past retention, the stamp goes too.
		update_post_meta( $evicted, 'bb_draft_evicted_at', time() - 3 * DAY_IN_SECONDS );
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '', (string) get_post_meta( $evicted, 'bb_media_draft', true ) );
		$this->assertSame( '', (string) get_post_meta( $evicted, 'bb_draft_evicted_at', true ), 'The eviction marker is cleared with the stamp.' );
	}

	/**
	 * Healing an oversized legacy draft strips the pasted base64 and keeps the
	 * text instead of deleting the draft (V09).
	 */
	public function test_salvage_strips_pasted_base64_and_keeps_the_text() {
		$user_id = self::factory()->user->create();
		$text    = '<p>My unpublished words.</p>';

		bp_update_user_meta(
			$user_id,
			'draft_group_5',
			array(
				'data_key'        => 'draft_group_5',
				'_draft_saved_at' => 100,
				'data'            => array( 'content' => $text . '<img src="data:image/png;base64,' . str_repeat( 'A', 200 * KB_IN_BYTES ) . '">' ),
			)
		);

		$this->assertTrue( bb_draft_salvage_oversized_draft( $user_id, 'draft_group_5' ), 'The row is salvaged, not left for disposal.' );

		$stored = bp_get_user_meta( $user_id, 'draft_group_5', true );
		$this->assertStringContainsString( 'My unpublished words.', $stored['data']['content'] );
		$this->assertStringNotContainsString( 'base64', $stored['data']['content'] );
	}

	/**
	 * A draft key naming a trashed or pending topic is refused like a key that
	 * names nothing, so the check is not an existence oracle (V24).
	 */
	public function test_key_context_refuses_trashed_and_pending_posts() {
		$forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$open    = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum ) );
		$trashed = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum, 'post_status' => 'trash' ) );
		$pending = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum, 'post_status' => 'pending' ) );

		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $open ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $trashed ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $pending ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_reply_999999999' ) );
	}

	/**
	 * The expiry cron re-checks a draft's age on a fresh read, so one re-saved
	 * after the batch was read survives (V30).
	 */
	public function test_expiry_skips_a_draft_resaved_after_the_batch_read() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'draft_group_8',
			array(
				'data_key'        => 'draft_group_8',
				'_draft_saved_at' => 100,
				'data'            => array( 'content' => 'old' ),
			)
		);

		// Simulate the member re-saving between the batch read and the dispose:
		// just before the cron's fresh read of this row runs.
		$stored_key = bp_get_user_meta_key( 'draft_group_8' );
		$resaved    = false;
		$resave     = function ( $query ) use ( $user_id, $stored_key, &$resaved ) {
			global $wpdb;

			if ( ! $resaved && 0 === strpos( ltrim( $query ), 'SELECT meta_value FROM' ) && false !== strpos( $query, "'" . $stored_key . "'" ) ) {
				$resaved = true;
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->usermeta} SET meta_value = %s WHERE user_id = %d AND meta_key = %s",
						maybe_serialize(
							array(
								'data_key'        => 'draft_group_8',
								'_draft_saved_at' => time(),
								'data'            => array( 'content' => 'fresh' ),
							)
						),
						$user_id,
						$stored_key
					)
				);
			}

			return $query;
		};
		add_filter( 'query', $resave );

		delete_site_option( 'bb_draft_cleanup_cursor' );
		bb_drafts_delete_expired( 0 );

		remove_filter( 'query', $resave );

		$this->assertTrue( $resaved, 'Premise: the re-save ran inside the window.' );
		wp_cache_delete( $user_id, 'user_meta' );
		$stored = bp_get_user_meta( $user_id, 'draft_group_8', true );
		$this->assertIsArray( $stored, 'A draft re-saved after the batch read must not be deleted.' );
		$this->assertSame( 'fresh', $stored['data']['content'] );
	}

	/**
	 * M3: a stamp left by a cap-refused save, referenced by no stored draft,
	 * must be released so the orphan cron can finally reap the file - while a
	 * stamp a stored draft still references is left alone.
	 */
	public function test_orphaned_draft_stamps_are_released_for_unreferenced_attachments() {
		$user_id = self::factory()->user->create();

		$orphan   = $this->make_stamped_unsaved_attachment( $user_id ); // referenced by nothing
		$in_draft = $this->make_stamped_unsaved_attachment( $user_id ); // referenced by a stored draft

		// A stored forum draft that references $in_draft.
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_11' => array(
					'data_key'        => 'draft_discussion_11',
					'_draft_saved_at' => time(),
					'data'            => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $in_draft ) ) ) ),
				),
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$result = bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( 1, $result['released'], 'Exactly the unreferenced stamped attachment must be released.' );
		$this->assertSame(
			'',
			get_post_meta( $orphan, 'bb_media_draft', true ),
			'The unreferenced stamp must be released so the orphan cron can reap the file.'
		);
		$this->assertSame(
			'1',
			(string) get_post_meta( $in_draft, 'bb_media_draft', true ),
			'An attachment a stored draft still references must keep its protection.'
		);
	}

	/**
	 * M3: with expiry disabled, drafts are kept forever, so their attachment
	 * stamps must never be swept.
	 */
	public function test_orphaned_stamp_sweep_is_off_when_expiry_is_disabled() {
		$user_id = self::factory()->user->create();
		$orphan  = $this->make_stamped_unsaved_attachment( $user_id );

		add_filter( 'bb_draft_retention_days', '__return_zero' );
		$result = bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', '__return_zero' );

		$this->assertSame( 0, $result['released'] );
		$this->assertSame( '1', (string) get_post_meta( $orphan, 'bb_media_draft', true ) );
	}

	/**
	 * M3 HIGH: the sweep must not stall behind >500 REFERENCED stamped
	 * attachments - the bare LIMIT 500 with no order returned the same
	 * referenced rows forever and released nothing. The cursor must carry the
	 * scan past them to the real orphans.
	 */
	public function test_orphaned_stamp_sweep_reaches_orphans_past_500_referenced() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		// One aggregate row referencing many low-ID stamped attachments, plus a
		// single higher-ID orphan the old LIMIT 500 window could never reach.
		$referenced_entries = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$ref = $this->make_stamped_unsaved_attachment( $user_id );
			$referenced_entries[ 'draft_reply_' . ( $i + 1 ) ] = array(
				'data_key'        => 'draft_reply_' . ( $i + 1 ),
				'_draft_saved_at' => time(),
				'data'            => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $ref ) ) ) ),
			);
		}
		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $referenced_entries );

		// The orphan is created AFTER the referenced ones, so it has a higher ID
		// and would sort last - exactly where a no-order LIMIT window drops it.
		$orphan = $this->make_stamped_unsaved_attachment( $user_id );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		// Tiny page size forces the cursor to iterate, exercising the resume.
		add_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'filter_stamp_sweep_limit_two' ) );
		$result = bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'filter_stamp_sweep_limit_two' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( 1, $result['released'], 'Only the orphan must be released.' );
		$this->assertSame( '', (string) get_post_meta( $orphan, 'bb_media_draft', true ), 'The higher-ID orphan must be reached past the referenced ones.' );
	}

	/**
	 * M6, stamp sweep: the lock must be refreshed each window, so an unlimited
	 * CLI drain that outlasts the 5-minute TTL keeps holding it instead of
	 * letting the daily cron in to share the cursor. The sibling expiry sweep
	 * had this; the stamp sweep set the lock once and never again.
	 */
	public function test_orphan_stamp_sweep_refreshes_its_lock_each_window() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		// Six unreferenced old orphans + batch size two => three release windows,
		// so the loop must refresh the lock more than the single entry set.
		for ( $i = 0; $i < 6; $i++ ) {
			$this->make_stamped_unsaved_attachment( $user_id );
		}

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		add_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'filter_stamp_sweep_limit_two' ) );

		$this->cleanup_lock_sets = 0;
		add_filter( 'pre_set_transient_bb_draft_stamp_sweep_lock', array( $this, 'count_cleanup_lock_set' ) );

		bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'pre_set_transient_bb_draft_stamp_sweep_lock', array( $this, 'count_cleanup_lock_set' ) );
		remove_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'filter_stamp_sweep_limit_two' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertGreaterThanOrEqual(
			2,
			$this->cleanup_lock_sets,
			'The stamp sweep must set the lock once at entry and refresh it inside the window loop, or an unlimited CLI drain loses the lock mid-run.'
		);
	}

	/**
	 * The reference scan must signal a partial scan (false) rather than hand a
	 * partial set to the release loop - releasing against an incomplete map
	 * would free an attachment a not-yet-scanned draft still holds. Driven
	 * deterministically by a start time already past the budget.
	 */
	public function test_reference_scan_reports_incompletion_when_over_budget() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_11' => array( 'data_key' => 'draft_discussion_11', '_draft_saved_at' => time(), 'data' => array( 'bbp_topic_content' => 'x' ) ),
			)
		);

		$result = bb_drafts_collect_referenced_attachment_ids( 1, time() - 100 );

		$this->assertFalse(
			$result,
			'A scan that cannot finish inside its budget must return false, never a partial referenced set.'
		);
	}

	/**
	 * M3 (regression): the sweep must complete its reference scan regardless of
	 * the run budget. The budget was passed to the scan, so on a site whose scan
	 * exceeds the daily 10s it timed out, released nothing, and - with no
	 * continuation - restarted from zero every day, leaving the leak permanent.
	 * The scan is now unbudgeted; only the release loop is budgeted (and resumes
	 * via its persisted cursor). Under a small positive budget the referenced
	 * attachment is still found and kept while the orphan is released.
	 */
	public function test_orphan_stamp_sweep_completes_scan_regardless_of_run_budget() {
		$this->isolate_draft_maintenance();

		$user_id  = self::factory()->user->create();
		$orphan   = $this->make_stamped_unsaved_attachment( $user_id );
		$in_draft = $this->make_stamped_unsaved_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_11' => array( 'data_key' => 'draft_discussion_11', '_draft_saved_at' => time(), 'data' => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $in_draft ) ) ) ) ),
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$result = bb_drafts_release_orphaned_draft_stamps( 1 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame(
			'',
			(string) get_post_meta( $orphan, 'bb_media_draft', true ),
			'The orphan must be released even under a small run budget.'
		);
		$this->assertSame(
			'1',
			(string) get_post_meta( $in_draft, 'bb_media_draft', true ),
			'A referenced attachment must be kept - proving the scan ran to completion, not a budget-truncated slice.'
		);
	}

	/**
	 * The unbudgeted reference scan runs FIRST and can outlast the 5-minute lock
	 * TTL on a large library; it must refresh the lock each window too, not only
	 * the release loop after it. Otherwise the lock expires mid-scan and a second
	 * run starts, reopening the cursor-clobber race - just relocated to the scan.
	 */
	public function test_orphan_stamp_sweep_refreshes_its_lock_during_the_scan() {
		$this->isolate_draft_maintenance();

		// Three draft ROWS + a scan page size of two => the reference scan spans
		// more than one window. No orphan attachments, so the release loop runs
		// zero windows and only the scan phase can refresh the lock beyond entry.
		for ( $i = 0; $i < 3; $i++ ) {
			bp_update_user_meta(
				self::factory()->user->create(),
				'draft_user',
				array( 'data_key' => 'draft_user', '_draft_saved_at' => time(), 'data' => array( 'content' => 'x' ) )
			);
		}

		add_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'return_two' ) );

		$this->cleanup_lock_sets = 0;
		add_filter( 'pre_set_transient_bb_draft_stamp_sweep_lock', array( $this, 'count_cleanup_lock_set' ) );

		bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'pre_set_transient_bb_draft_stamp_sweep_lock', array( $this, 'count_cleanup_lock_set' ) );
		remove_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'return_two' ) );

		$this->assertGreaterThanOrEqual(
			2,
			$this->cleanup_lock_sets,
			'The reference scan must refresh the lock each window, or a scan longer than the TTL loses the lock before the release loop starts.'
		);
	}

	/**
	 * D2: the orphan-stamp sweep queries per-site attachment tables
	 * ($wpdb->posts / $wpdb->postmeta), so it MUST run on every blog - it is
	 * wired to the per-site `bb_draft_stamp_release_hook`, never the root-only
	 * `bb_draft_cleanup_hook`. The earlier root-only wiring left every subsite's
	 * stamped orphans permanently uncollectable. The usermeta expiry sweep, by
	 * contrast, stays on the root-only hook because usermeta is network-global.
	 */
	public function test_orphan_stamp_sweep_runs_on_the_per_site_hook_not_the_root_only_hook() {
		// The sweep is on the per-site hook.
		$this->assertNotFalse(
			has_action( 'bb_draft_stamp_release_hook', 'bb_drafts_release_orphaned_draft_stamps' ),
			'The orphan-stamp sweep must be wired to the per-site bb_draft_stamp_release_hook.'
		);

		// The sweep is NOT on the root-only hook (the D2 bug).
		$this->assertFalse(
			has_action( 'bb_draft_cleanup_hook', 'bb_drafts_release_orphaned_draft_stamps' ),
			'The orphan-stamp sweep must NOT be wired to the root-only bb_draft_cleanup_hook - that never reaches subsite attachments.'
		);

		// The usermeta expiry sweep stays on the root-only hook (it is network-global).
		$this->assertNotFalse(
			has_action( 'bb_draft_cleanup_hook', 'bb_drafts_delete_expired' ),
			'The usermeta expiry sweep must remain on the root-only bb_draft_cleanup_hook.'
		);
	}

	/**
	 * D2: bb_drafts_schedule_cleanup() must schedule the per-site stamp-release
	 * event unconditionally (before the root-blog guard), so every blog's cron
	 * carries it. The root-only expiry event stays behind the guard.
	 */
	public function test_schedule_cleanup_registers_the_per_site_stamp_release_event() {
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_hook' );
		wp_clear_scheduled_hook( 'bb_draft_cleanup_hook' );

		bb_drafts_schedule_cleanup();

		$this->assertNotFalse(
			wp_next_scheduled( 'bb_draft_stamp_release_hook' ),
			'bb_drafts_schedule_cleanup() must schedule the per-site stamp-release event.'
		);

		wp_clear_scheduled_hook( 'bb_draft_stamp_release_hook' );
		wp_clear_scheduled_hook( 'bb_draft_cleanup_hook' );
	}

	/**
	 * An abstaining sweep must queue its 15-minute retry while the daily event
	 * is scheduled - which, in production, is always.
	 *
	 * The re-arm used to queue a single event on the DAILY hook and guard on
	 * wp_next_scheduled() of that same hook. WP-Cron re-schedules a recurring
	 * event's next occurrence before it fires the callback, and
	 * bb_drafts_schedule_cleanup() re-creates the daily event on every bp_init,
	 * so that guard was truthy at every point the re-arm could run and no retry
	 * was ever queued. Every abstention still cost the full 24 hours, and on a
	 * network with a stable daily lock collision the losing blog's stamped
	 * orphans were never released - the exact leak the re-arm was added to
	 * close. The retry now has its own single-event hook.
	 */
	public function test_stamp_sweep_rearm_queues_a_retry_while_the_daily_event_is_scheduled() {
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_hook' );
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );
		delete_transient( 'bb_draft_stamp_sweep_retries' );

		// Production state: the daily recurring event is present.
		bb_drafts_schedule_cleanup();
		$this->assertNotFalse( wp_next_scheduled( 'bb_draft_stamp_release_hook' ), 'Premise: the daily event must be scheduled, as it always is in production.' );

		bb_draft_reschedule_stamp_sweep();

		$retry = wp_next_scheduled( 'bb_draft_stamp_release_retry' );

		$this->assertNotFalse( $retry, 'An abstention must queue a retry even though the daily event is scheduled.' );
		$this->assertLessThanOrEqual( time() + 15 * MINUTE_IN_SECONDS, $retry, 'The retry must be due within 15 minutes, not at the next daily slot.' );
		$this->assertNotFalse(
			has_action( 'bb_draft_stamp_release_retry', 'bb_drafts_release_orphaned_draft_stamps' ),
			'The retry hook must run the orphan-stamp sweep, or queuing it does nothing.'
		);

		// Repeated abstentions inside one window queue exactly one retry.
		bb_draft_reschedule_stamp_sweep();

		$this->assertSame( $retry, wp_next_scheduled( 'bb_draft_stamp_release_retry' ), 'A second abstention in the same window must not queue a second retry.' );
		$this->assertSame( 1, $this->count_scheduled_events( 'bb_draft_stamp_release_retry' ), 'Exactly one retry event may be queued at a time.' );

		wp_clear_scheduled_hook( 'bb_draft_stamp_release_hook' );
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );
		delete_transient( 'bb_draft_stamp_sweep_retries' );
	}

	/**
	 * The retry is bounded per day. Unlike the expiry re-arm, which is gated on
	 * a persisted cursor, nothing here says whether the next attempt can
	 * succeed, so an unbounded retry on a blog that loses every time would fire
	 * every 15 minutes for ever.
	 */
	public function test_stamp_sweep_rearm_is_bounded_per_day() {
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );
		delete_transient( 'bb_draft_stamp_sweep_retries' );

		for ( $attempt = 1; $attempt <= 4; $attempt++ ) {
			bb_draft_reschedule_stamp_sweep();

			$this->assertNotFalse( wp_next_scheduled( 'bb_draft_stamp_release_retry' ), "Retry {$attempt} of the day must be queued." );

			// The retry fires: WP-Cron removes a single event before dispatching it.
			wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );
		}

		bb_draft_reschedule_stamp_sweep();

		$this->assertFalse( wp_next_scheduled( 'bb_draft_stamp_release_retry' ), 'A fifth abstention in one day must wait for the daily slot instead of retrying again.' );

		delete_transient( 'bb_draft_stamp_sweep_retries' );
	}

	/**
	 * A run that judged this blog's own candidates resets the retry allowance,
	 * so a later abstention on the same day gets its full set of retries rather
	 * than whatever an earlier collision left over.
	 */
	public function test_stamp_sweep_run_that_judges_its_candidates_resets_the_retry_allowance() {
		$this->isolate_draft_maintenance();
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );

		// The allowance is spent.
		set_transient( 'bb_draft_stamp_sweep_retries', 4, DAY_IN_SECONDS );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		$this->assertFalse( $result['abstained'], 'Premise: an uncontended run on an empty site must judge its (zero) candidates, not abstain.' );
		$this->assertFalse( get_transient( 'bb_draft_stamp_sweep_retries' ), 'A run that judged its candidates must reset the retry allowance.' );
		$this->assertFalse( wp_next_scheduled( 'bb_draft_stamp_release_retry' ), 'A run that judged its candidates has nothing to retry.' );
	}

	/**
	 * Count the queued cron events for one hook.
	 *
	 * @param string $hook Cron hook name.
	 * @return int
	 */
	protected function count_scheduled_events( $hook ) {
		$count = 0;

		foreach ( (array) _get_cron_array() as $events ) {
			if ( isset( $events[ $hook ] ) ) {
				$count += count( $events[ $hook ] );
			}
		}

		return $count;
	}

	/**
	 * Counts how many times the reference scan runs (its batch-size filter fires
	 * exactly once per scan invocation).
	 */
	public function count_reference_scan( $value ) {
		++$this->reference_scans;

		return $value;
	}

	/**
	 * H3: the reference scan reads network-global draft usermeta, so its answer
	 * is identical on every blog. Now that the sweep runs per-site (D2), the set
	 * is cached network-wide and reused: a second sweep with nothing changed must
	 * NOT re-scan, and stamping a new attachment (a new reference) must drop the
	 * cache so the next sweep rescans - the cache is only ever a superset of the
	 * live set, never a subset, so it can leak a stamp for one cycle but never
	 * release an in-use attachment.
	 */
	public function test_reference_scan_is_cached_network_wide_and_invalidated_on_stamp() {
		$this->isolate_draft_maintenance();

		$user_id  = self::factory()->user->create();
		$orphan   = $this->make_stamped_unsaved_attachment( $user_id );
		$in_draft = $this->make_stamped_unsaved_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_11' => array(
					'data_key'        => 'draft_discussion_11',
					'_draft_saved_at' => time(),
					'data'            => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $in_draft ) ) ) ),
				),
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$this->reference_scans = 0;
		add_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'count_reference_scan' ) );

		// First sweep: cold cache, so the scan runs and seeds the cache.
		bb_drafts_release_orphaned_draft_stamps( 0 );
		$this->assertSame( 1, $this->reference_scans, 'The first sweep must run the reference scan.' );
		$this->assertIsArray(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'The first sweep must seed the network-wide referenced-attachment cache.'
		);

		// Second sweep with nothing changed: cache hit, so NO re-scan.
		bb_drafts_release_orphaned_draft_stamps( 0 );
		$this->assertSame( 1, $this->reference_scans, 'A second sweep with an unchanged draft set must reuse the cache, not re-scan.' );

		// When the cache is dropped (which the AJAX handlers do after a draft
		// write - see test_draft_save_invalidates_referenced_stamp_cache), the
		// next sweep must re-scan rather than reuse the stale set. This leg
		// asserts the re-scan behaviour; the invalidation itself is tested there.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		bb_drafts_release_orphaned_draft_stamps( 0 );
		$this->assertSame( 2, $this->reference_scans, 'A dropped cache must force the next sweep to re-scan instead of reusing a stale set.' );

		remove_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'count_reference_scan' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
	}

	/**
	 * Test hook: bump the referenced-cache token, exactly as a reference-adding
	 * save does through bb_draft_invalidate_referenced_cache(), and return the
	 * batch size unchanged. Attaching it to the scan or release batch-size filter
	 * simulates a concurrent invalidation landing at that phase of the sweep.
	 *
	 * @param int $batch_size The filtered batch size.
	 * @return int The same batch size.
	 */
	public function bump_referenced_token_return( $batch_size ) {
		bb_draft_invalidate_referenced_cache();
		return $batch_size;
	}

	/**
	 * L4 TOCTOU (scan-window leg): a reference added while the sweep's unbudgeted
	 * scan is running must not be lost to a stale cache. Every reference-adding
	 * save bumps a token via bb_draft_invalidate_referenced_cache(); the sweep
	 * captures it before the scan and, if it moves before the set is committed,
	 * abstains - caching nothing and releasing nothing - instead of pinning a set
	 * that may be missing the new reference for the full TTL, which is what let
	 * the release loop free (and the orphan cron then hard-delete) a still-
	 * referenced attachment.
	 *
	 * Simulated deterministically by a filter fired DURING the scan (after the
	 * sweep captured the token), standing in for a save's invalidation landing
	 * between the cache-miss read and the write-back.
	 *
	 * Mutation check: drop the post-scan token guard and this goes red - the sweep
	 * caches the set and releases the orphan.
	 */
	public function test_sweep_abstains_when_a_reference_is_added_during_the_scan() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$orphan  = $this->make_stamped_unsaved_attachment( $user_id );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		add_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'bump_referenced_token_return' ) );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'bump_referenced_token_return' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( 0, $result['released'], 'A reference added mid-scan must make the sweep release nothing this run.' );
		$this->assertFalse( $result['complete'], 'An abstained run is not complete; it must resume next run.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $orphan, 'bb_media_draft', true ),
			'The sweep must keep every stamp when it abstains - releasing against a possibly-stale set is the TOCTOU this guards.'
		);
		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'A set built across an invalidation must NOT be cached, or it would pin the stale answer for the TTL.'
		);
	}

	/**
	 * L4 TOCTOU (release-loop leg): a reference stamped after the set was built but
	 * while the release loop is still running must stop the loop, not be released
	 * against the now-stale set. The per-batch token re-check breaks the loop the
	 * moment the token moves; the cursor persists, so the next run resumes against
	 * a rebuilt set.
	 *
	 * Simulated deterministically by a filter fired at the start of the release
	 * phase (after the scan committed a clean set), standing in for a concurrent
	 * stamp landing mid-release.
	 *
	 * Mutation check: drop the per-batch token guard and this goes red - the loop
	 * releases the orphan against the stale set.
	 */
	public function test_sweep_stops_releasing_when_a_reference_is_added_mid_release() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$orphan  = $this->make_stamped_unsaved_attachment( $user_id );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		add_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'bump_referenced_token_return' ) );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'bump_referenced_token_return' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( 0, $result['released'], 'A reference added mid-release must stop the loop before it frees anything.' );
		$this->assertFalse( $result['complete'], 'A run stopped by a mid-release invalidation is not complete.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $orphan, 'bb_media_draft', true ),
			'The orphan must keep its stamp when the loop yields to a mid-release reference.'
		);
	}

	/**
	 * The daily expiry sweep and the one-shot migration read-modify-write the
	 * same aggregated usermeta rows, so they must serialize against EACH OTHER,
	 * not only against themselves - otherwise a concurrent run can resurrect a
	 * key one of them just removed. Each now backs off while the other's lock is
	 * held.
	 */
	public function test_expiry_and_oneshot_serialize_against_each_other() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		bp_update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', '_draft_saved_at' => 100, 'data' => array( 'content' => 'expired' ) ) );

		// Expiry must back off while the one-shot holds its lock, and touch nothing.
		set_site_transient( 'bb_draft_oneshot_lock', 1, 5 * MINUTE_IN_SECONDS );
		$blocked_expiry = bb_drafts_delete_expired( 0 );
		delete_site_transient( 'bb_draft_oneshot_lock' );

		$this->assertTrue( ! empty( $blocked_expiry['locked'] ), 'Expiry must back off while the one-shot lock is held.' );
		$this->assertNotEmpty( bp_get_user_meta( $user_id, 'draft_user', true ), 'A backed-off expiry sweep must not dispose anything.' );

		// One-shot must back off while the expiry holds its lock.
		set_site_transient( 'bb_draft_cleanup_lock', 1, 5 * MINUTE_IN_SECONDS );
		$blocked_oneshot = bb_drafts_oneshot_batch( 0 );
		delete_site_transient( 'bb_draft_cleanup_lock' );

		$this->assertTrue( ! empty( $blocked_oneshot['locked'] ), 'One-shot must back off while the expiry lock is held.' );
	}

	/**
	 * A lock collision mid-drain must re-arm the +60s continuation. WP deletes a
	 * single-event cron entry before invoking it, so a bb_draft_cleanup tick that
	 * backs off on the one-shot lock (or its own) would otherwise leave nothing
	 * to resume the persisted cursor until the daily recurring fire, up to 24h.
	 */
	public function test_expiry_rearms_continuation_on_lock_collision() {
		$this->isolate_draft_maintenance();

		// A drain is in progress (a persisted cursor) and no continuation queued.
		update_site_option( 'bb_draft_cleanup_cursor', 12345 );
		$existing = wp_next_scheduled( 'bb_draft_cleanup' );
		if ( $existing ) {
			wp_unschedule_event( $existing, 'bb_draft_cleanup' );
		}

		set_site_transient( 'bb_draft_oneshot_lock', 1, 5 * MINUTE_IN_SECONDS );
		$result = bb_drafts_delete_expired( 0 );
		delete_site_transient( 'bb_draft_oneshot_lock' );

		$this->assertTrue( ! empty( $result['locked'] ), 'The collision must report locked.' );
		$this->assertNotFalse(
			wp_next_scheduled( 'bb_draft_cleanup' ),
			'A lock collision mid-drain must re-arm the continuation, not stall until the daily fire.'
		);

		$queued = wp_next_scheduled( 'bb_draft_cleanup' );
		if ( $queued ) {
			wp_unschedule_event( $queued, 'bb_draft_cleanup' );
		}
	}

	/**
	 * Budget enforcement must not report success when eviction could not bring
	 * the total under the cap. The loop breaks on success and otherwise falls
	 * through, so a run where every remaining candidate fails to dispose (or
	 * there is too little evictable content - here the new draft alone exceeds
	 * the cap) used to still return allowed => true, silently letting the soft
	 * per-user cap be exceeded.
	 */
	public function test_budget_refuses_when_eviction_cannot_reach_the_cap() {
		$user_id = self::factory()->user->create();

		// One evictable candidate.
		bp_update_user_meta( $user_id, 'draft_group_1', array( 'data_key' => 'draft_group_1', '_draft_saved_at' => 100, 'data' => array( 'content' => str_repeat( 'a', 300 ) ) ) );

		// Cap below the NEW draft's own size, so no amount of eviction fits it.
		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_fifty' ) );
		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 500 );
		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_fifty' ) );

		$this->assertFalse(
			$result['allowed'],
			'Budget must refuse when eviction cannot bring the total under the cap.'
		);

		// H1: it must DECIDE before destroying. When even evicting every
		// candidate cannot reach the cap, nothing is deleted - the old shape
		// deleted the candidate first and refused second, permanently losing the
		// member's draft AND rejecting the save. So: no evictions reported, and
		// the candidate still exists.
		$this->assertSame(
			array(),
			$result['evicted'],
			'H1: a refusal that can never fit must delete nothing - evicted must be empty.'
		);
		$this->assertNotEmpty(
			bp_get_user_meta( $user_id, 'draft_group_1', true ),
			'H1: the evictable draft must survive a refusal that could never have fit.'
		);
	}

	/**
	 * H2: on multisite the root-only expiry sweep must NOT release a draft's
	 * attachment stamp - the ID resolves against the current blog and could
	 * strip protection from a same-numbered attachment on the wrong blog. It
	 * passes $defer_attachment_release, and bb_draft_dispose() must then remove
	 * the row but leave the stamp for the per-site sweep to reap. The default
	 * (single-site / in-blog discard) still unstamps immediately.
	 */
	public function test_dispose_defers_attachment_release_when_asked() {
		$user_id = self::factory()->user->create();
		$att     = $this->make_stamped_unsaved_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array( 'data_key' => 'draft_user', '_draft_saved_at' => 100, 'data' => array( 'media' => array( array( 'id' => $att ) ) ) )
		);

		// Deferred: the row goes, the stamp stays (the per-site sweep reaps it).
		$this->assertTrue( bb_draft_dispose( $user_id, 'draft_user', '', true ) );
		$this->assertEmpty(
			bp_get_user_meta( $user_id, 'draft_user', true ),
			'The draft row must still be removed when attachment release is deferred.'
		);
		$this->assertSame(
			'1',
			(string) get_post_meta( $att, 'bb_media_draft', true ),
			'H2: a deferred dispose must NOT release the attachment stamp - the per-site sweep does that in the correct blog.'
		);

		// Control: the default path unstamps immediately.
		$user2 = self::factory()->user->create();
		$att2  = $this->make_stamped_unsaved_attachment( $user2 );
		bp_update_user_meta(
			$user2,
			'draft_user',
			array( 'data_key' => 'draft_user', '_draft_saved_at' => 100, 'data' => array( 'media' => array( array( 'id' => $att2 ) ) ) )
		);
		$this->assertTrue( bb_draft_dispose( $user2, 'draft_user' ) );
		$this->assertSame(
			'',
			(string) get_post_meta( $att2, 'bb_media_draft', true ),
			'Control: the default (in-blog) dispose must release the stamp immediately.'
		);
	}

	/**
	 * @return int
	 */
	public function return_hundred_k() {
		return 100000;
	}

	/**
	 * F4: the H1 feasibility refusal is a SAVE concept - it must not fire for the
	 * 'heal' context, where partial reclamation is the whole point. A heavy user
	 * whose non-evictable bulk (a corrupt row) already exceeds the cap must still
	 * have their evictable drafts reclaimed under 'heal', even though 'save'
	 * correctly refuses and deletes nothing.
	 */
	public function test_heal_context_reclaims_partially_where_save_refuses() {
		$user_id = self::factory()->user->create();

		// A corrupt (non-array) row: counted toward the total, never an eviction
		// candidate, and far larger than the cap on its own.
		bp_update_user_meta( $user_id, 'draft_user', str_repeat( 'x', 1000000 ) );
		// A real, evictable draft.
		bp_update_user_meta( $user_id, 'draft_group_1', array( 'data_key' => 'draft_group_1', '_draft_saved_at' => 100, 'data' => array( 'content' => str_repeat( 'a', 300 ) ) ) );

		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );

		// 'save': can never fit (corrupt bulk alone exceeds the cap) - refuse,
		// delete nothing (H1).
		$save = bb_draft_enforce_user_budget( $user_id, 'draft_user_new', 0, 'save' );
		$this->assertFalse( $save['allowed'] );
		$this->assertSame( array(), $save['evicted'] );
		$this->assertNotEmpty( bp_get_user_meta( $user_id, 'draft_group_1', true ), 'save must not delete the evictable draft when it can never fit.' );

		// 'heal': partial reclamation - evict what it can, even though it cannot
		// fully reach the cap (F4).
		$heal = bb_draft_enforce_user_budget( $user_id, '', 0, 'heal' );

		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );

		$this->assertContains(
			'draft_group_1',
			$heal['evicted'],
			'F4: heal must reclaim the evictable draft even when the cap can never be fully reached.'
		);
		$this->assertEmpty(
			bp_get_user_meta( $user_id, 'draft_group_1', true ),
			'F4: the healed draft must actually be removed.'
		);
	}

	/**
	 * F1 (single-site leg), revised for PROD-9621 comment 155508.
	 *
	 * A heal eviction now keeps the evicted draft's attachment stamp and marks
	 * it evicted, the same as a live eviction: the draft is held for a
	 * hand-back, so its files must outlive the 6-hour orphan-media cron. It
	 * used to release the stamp immediately on single-site, which let that
	 * cron delete the member's uploads.
	 */
	public function test_heal_eviction_keeps_attachment_protected_on_single_site() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'This leg asserts the single-site marker; the multisite leg defers without marking.' );
		}

		$user_id = self::factory()->user->create();
		$att     = $this->make_stamped_unsaved_attachment( $user_id );

		// One evictable draft that references the stamped attachment, plus a
		// corrupt bulk that keeps the user over budget so heal evicts it.
		bp_update_user_meta( $user_id, 'draft_user', str_repeat( 'x', 1000000 ) );
		bp_update_user_meta(
			$user_id,
			'draft_group_1',
			array( 'data_key' => 'draft_group_1', '_draft_saved_at' => 100, 'data' => array( 'media' => array( array( 'id' => $att ) ) ) )
		);

		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );
		$heal = bb_draft_enforce_user_budget( $user_id, '', 0, 'heal' );
		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );

		$this->assertContains( 'draft_group_1', $heal['evicted'], 'Premise: heal evicted the draft that held the attachment.' );
		$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'The evicted draft\'s file keeps its draft stamp.' );
		$this->assertGreaterThan( 0, (int) get_post_meta( $att, 'bb_draft_evicted_at', true ), 'The file is marked evicted, so the sweep protects it for the retention counted from now.' );
	}

	/**
	 * Upgrade stage 2 strips pasted images from every draft of an
	 * over-budget member before it evicts anything (PROD-9621 comment 155508).
	 */
	public function test_oneshot_stage_two_strips_images_before_evicting() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$image   = '<img src="data:image/png;base64,' . str_repeat( 'A', 80000 ) . '">';

		// Four ~85KB drafts: each under the 100KB per-draft cap, so stage 1
		// leaves them alone, but ~340KB together. Text survives a strip.
		for ( $i = 1; $i <= 4; $i++ ) {
			add_user_meta(
				$user_id,
				'draft_group_' . $i,
				wp_slash(
					array(
						'data_key'        => 'draft_group_' . $i,
						'data'            => array( 'content' => 'Text ' . $i . ' C:\\temp\\notes ' . str_repeat( 'y', 2000 ) . $image ),
						'_draft_saved_at' => $i,
					)
				)
			);
		}

		$result = bb_drafts_oneshot_batch( 0 );

		$this->assertTrue( $result['complete'] );

		for ( $i = 1; $i <= 4; $i++ ) {
			$draft = bp_get_user_meta( $user_id, 'draft_group_' . $i, true );

			$this->assertIsArray( $draft, 'Draft ' . $i . ' survives: stripping the image was enough.' );
			$this->assertStringStartsWith( 'Text ' . $i . ' C:\\temp\\notes ', $draft['data']['content'], 'The member\'s text is kept, backslashes included.' );
			$this->assertStringNotContainsString( 'base64', $draft['data']['content'], 'The pasted image is stripped.' );
		}

		$this->assertEmpty( bb_draft_get_evicted_hold( $user_id ), 'Nothing was evicted, so nothing is held.' );
	}

	/**
	 * When stripping is not enough, stage 2 evicts the oldest draft and holds
	 * it for the 7-day hand-back, with its file kept protected.
	 */
	public function test_oneshot_stage_two_holds_evicted_drafts_and_protects_their_files() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$att     = $this->make_stamped_unsaved_attachment( $user_id );

		for ( $i = 1; $i <= 6; $i++ ) {
			$data = array( 'content' => str_repeat( 'x', 60000 ) );

			if ( 1 === $i ) {
				$data['media'] = array( array( 'id' => $att ) );
			}

			add_user_meta(
				$user_id,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'data'            => $data,
					'_draft_saved_at' => $i,
				)
			);
		}

		$result = bb_drafts_oneshot_batch( 0 );

		$this->assertTrue( $result['complete'] );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'Premise: the oldest draft was evicted.' );

		$hold = bb_draft_get_evicted_hold( $user_id );

		$this->assertArrayHasKey( 'draft_group_1', $hold, 'The evicted draft is held for a hand-back.' );
		$this->assertSame( str_repeat( 'x', 60000 ), $hold['draft_group_1']['entry']['data']['content'], 'The held copy is the whole draft.' );
		$this->assertNotEmpty( get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The member is flagged, so the composer asks for the hand-back.' );
		$this->assertNotFalse( bb_draft_get_held_entry( $user_id, 'draft_group_1' ), 'Opening that composer finds the held draft.' );

		if ( ! is_multisite() ) {
			$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'The held draft\'s file keeps its stamp.' );
			$this->assertGreaterThan( 0, (int) get_post_meta( $att, 'bb_draft_evicted_at', true ), 'The file is marked evicted.' );
		}
	}

	/**
	 * The forum row's own over-budget trim during the upgrade strips first,
	 * then holds what it still removes.
	 */
	public function test_forum_row_heal_strips_then_holds_what_it_trims() {
		$user_id = self::factory()->user->create();
		$image   = '<img src="data:image/png;base64,' . str_repeat( 'A', 80000 ) . '">';
		$row     = array();

		// Four inner drafts of ~85KB with a pasted image: stripping alone
		// fits them.
		for ( $i = 1; $i <= 4; $i++ ) {
			$row[ 'topic_' . $i ] = array(
				'data_key'        => 'topic_' . $i,
				'data'            => array( 'bbp_topic_content' => 'Topic ' . $i . $image ),
				'_draft_saved_at' => 10 + $i,
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', wp_slash( $row ) );

		bb_draft_heal_forum_row( $user_id );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		for ( $i = 1; $i <= 4; $i++ ) {
			$this->assertArrayHasKey( 'topic_' . $i, $stored, 'Inner draft ' . $i . ' survives: stripping was enough.' );
			$this->assertSame( 'Topic ' . $i, $stored[ 'topic_' . $i ]['data']['bbp_topic_content'] );
		}

		// Now plain text that stripping cannot reduce: the oldest is trimmed
		// and held.
		$row = array();

		$att = $this->make_stamped_unsaved_attachment( $user_id );

		for ( $i = 1; $i <= 4; $i++ ) {
			$row[ 'reply_' . $i ] = array(
				'data_key'        => 'reply_' . $i,
				'data'            => array( 'bbp_reply_content' => str_repeat( 'z', 90000 ) ),
				'_draft_saved_at' => $i,
			);
		}

		$row['reply_1']['data']['bbp_media'] = wp_json_encode( array( array( 'id' => $att ) ) );

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', wp_slash( $row ) );

		bb_draft_heal_forum_row( $user_id );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$hold   = bb_draft_get_evicted_hold( $user_id );

		$this->assertArrayNotHasKey( 'reply_1', $stored, 'Premise: the oldest inner draft was trimmed.' );
		$this->assertArrayHasKey( 'bb_user_topic_reply_draft:reply_1', $hold, 'The trimmed inner draft is held for a hand-back.' );

		if ( ! is_multisite() ) {
			$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'The trimmed draft\'s file keeps its stamp.' );
			$this->assertGreaterThan( 0, (int) get_post_meta( $att, 'bb_draft_evicted_at', true ), 'The trimmed draft\'s file is marked evicted.' );
		}

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'The sweep keeps the held draft\'s file.' );
	}

	/**
	 * The sweep keeps the files of held evicted drafts even without the
	 * evicted marker, which the upgrade heal cannot write on multisite.
	 */
	public function test_sweep_keeps_files_of_held_drafts_without_the_evicted_marker() {
		$user_id = self::factory()->user->create();
		$held    = $this->make_stamped_unsaved_attachment( $user_id, 40 );
		$plain   = $this->make_stamped_unsaved_attachment( $user_id, 40 );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_group_9' => array(
					'data_key' => 'draft_group_9',
					'data'     => array( 'media' => array( array( 'id' => $held ) ) ),
				),
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '', (string) get_post_meta( $held, 'bb_draft_evicted_at', true ), 'Premise: the file carries no evicted marker.' );
		$this->assertSame( '1', (string) get_post_meta( $held, 'bb_media_draft', true ), 'A held draft\'s file keeps its stamp.' );
		$this->assertSame( '', (string) get_post_meta( $plain, 'bb_media_draft', true ), 'Control: an old unreferenced stamp is still released.' );

		// Once the hold expires, the file is no longer protected by it.
		$hold                         = bb_draft_get_evicted_hold( $user_id );
		$hold['draft_group_9']['at'] = time() - 8 * DAY_IN_SECONDS;
		bb_draft_set_evicted_hold( $user_id, $hold );

		// A shrinking hold leaves the cached reference set a safe superset, so
		// only a fresh scan sees the expiry.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '', (string) get_post_meta( $held, 'bb_media_draft', true ), 'An expired hold no longer keeps the file.' );
	}

	/**
	 * Holding a draft refreshes a reference set the sweep already cached, so
	 * a sweep right after the upgrade heal still keeps the held file.
	 */
	public function test_hold_invalidates_a_cached_reference_set() {
		$user_id = self::factory()->user->create();

		// Warm the cached reference set with nothing held.
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertIsArray( get_site_transient( 'bb_draft_referenced_stamp_ids' ), 'Premise: the sweep cached its reference set.' );

		$held = $this->make_stamped_unsaved_attachment( $user_id, 40 );

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_group_8' => array(
					'data_key' => 'draft_group_8',
					'data'     => array( 'media' => array( array( 'id' => $held ) ) ),
				),
			)
		);

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '1', (string) get_post_meta( $held, 'bb_media_draft', true ), 'The held draft\'s file keeps its stamp after a cached sweep.' );
	}

	/**
	 * The hold keeps the newest drafts within its size cap, the rest wait in
	 * the overflow, and forum entries with nothing to restore are skipped.
	 */
	public function test_evicted_hold_is_capped_newest_first() {
		$user_id = self::factory()->user->create();
		$entries = array();

		for ( $i = 1; $i <= 10; $i++ ) {
			$entries[ 'bb_user_topic_reply_draft:reply_' . $i ] = array(
				'data_key'        => 'reply_' . $i,
				'data'            => array( 'bbp_reply_content' => str_repeat( 'z', 50000 ) ),
				'_draft_saved_at' => $i,
			);
		}

		$entries['bb_user_topic_reply_draft:empty'] = array(
			'data_key'        => 'empty',
			'data'            => array( 'bbp_reply_content' => '' ),
			'_draft_saved_at' => 99,
		);

		bb_draft_hold_evicted( $user_id, $entries );

		$hold = bb_draft_get_evicted_hold( $user_id );

		$this->assertLessThanOrEqual( bb_draft_user_total_max_size(), strlen( maybe_serialize( $hold ) ), 'The hold stays within the per-user draft budget.' );
		$this->assertArrayHasKey( 'bb_user_topic_reply_draft:reply_10', $hold, 'The newest draft is kept.' );
		$this->assertArrayNotHasKey( 'bb_user_topic_reply_draft:reply_1', $hold, 'The oldest draft does not fit the hold.' );
		$this->assertArrayNotHasKey( 'bb_user_topic_reply_draft:empty', $hold, 'An entry with nothing to restore is not held.' );

		$overflow = bb_draft_get_evicted_overflow( $user_id );

		$this->assertArrayHasKey( 'bb_user_topic_reply_draft:reply_1', $overflow, 'The oldest draft waits in the overflow instead of being dropped (F-03).' );
		$this->assertSame( 10, count( $hold ) + count( $overflow ), 'Every draft with content is held somewhere.' );
		$this->assertSame( '2', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The flag says an overflow exists.' );
	}

	/**
	 * Acknowledged drafts make room, and the overflow refills the hold until
	 * every held draft was handed back (PROD-9621 F-03).
	 */
	public function test_evicted_overflow_refills_the_hold_as_drafts_are_acknowledged() {
		$user_id = self::factory()->user->create();
		$entries = array();

		for ( $i = 1; $i <= 10; $i++ ) {
			$entries[ 'bb_user_topic_reply_draft:reply_' . $i ] = array(
				'data_key'        => 'reply_' . $i,
				'data'            => array( 'bbp_reply_content' => str_repeat( 'z', 50000 ) ),
				'_draft_saved_at' => $i,
			);
		}

		bb_draft_hold_evicted( $user_id, $entries );

		$handed_back = array();
		$owed        = bb_draft_pending_evicted( $user_id );

		for ( $round = 0; $round < 10 && ! empty( $owed ); $round++ ) {
			$handed_back = array_merge( $handed_back, array_keys( $owed ) );
			$owed        = bb_draft_pending_evicted( $user_id, array_keys( $owed ) );
		}

		sort( $handed_back );
		$expected = array_keys( $entries );
		sort( $expected );

		$this->assertSame( $expected, $handed_back, 'Every held draft is handed back in turn.' );
		$this->assertEmpty( $owed );
		$this->assertSame( '', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'The flag clears once both options are empty.' );
		$this->assertEmpty( bb_draft_get_evicted_overflow( $user_id, true ) );
	}

	/**
	 * Page views find a waiting draft through the key list, never by reading
	 * the overflow, and a single draft larger than the hold waits there until
	 * its composer fetches it (PROD-9621 R2 F-2).
	 */
	public function test_overflow_is_read_only_for_a_key_that_waits_there() {
		$user_id = self::factory()->user->create();
		$big     = array(
			'data_key'        => 'draft_group_5',
			'data'            => array( 'content' => str_repeat( 'q', bb_draft_user_total_max_size() + 1000 ) ),
			'_draft_saved_at' => time(),
		);

		bb_draft_hold_evicted( $user_id, array( 'draft_group_5' => $big ) );

		$this->assertEmpty( bb_draft_get_evicted_hold( $user_id ), 'A draft larger than the hold does not sit in it.' );
		$this->assertSame( array( 'draft_group_5' ), bb_draft_get_evicted_overflow_keys( $user_id ), 'Its key is listed.' );

		$reads = 0;
		$count = function ( $value ) use ( &$reads ) {
			++$reads;
			return $value;
		};
		$name  = bb_draft_evicted_overflow_option( $user_id );
		$hook  = is_multisite() ? 'site_option_' . $name : 'option_' . $name;
		add_filter( $hook, $count );

		$this->assertFalse( bb_draft_get_held_entry( $user_id, 'draft_user' ), 'Another key is not held.' );
		bb_draft_pending_evicted( $user_id );
		$this->assertSame( 0, $reads, 'An ordinary page view does not read the overflow.' );

		$found = bb_draft_get_held_entry( $user_id, 'draft_group_5' );
		$this->assertSame( $big['data'], $found['data'], 'Its own composer finds it.' );
		$this->assertNotEmpty( $found['_draft_rev'], 'Held with a revision, so a save built on it can be told apart.' );

		$moved = bb_draft_promote_evicted(
			$user_id,
			function ( $key ) {
				return 'draft_group_5' === $key;
			}
		);
		remove_filter( $hook, $count );

		$this->assertArrayHasKey( 'draft_group_5', $moved, 'The fetch hands it back.' );

		bb_draft_pending_evicted( $user_id, array( 'draft_group_5' ) );
		$this->assertSame( '', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ), 'Acknowledged, nothing is left.' );
		$this->assertSame( array(), bb_draft_get_evicted_overflow_keys( $user_id ) );
	}

	/**
	 * The daily prune expires overflow entries like held ones.
	 */
	public function test_prune_expires_overflow_entries() {
		$user_id = self::factory()->user->create();
		$old     = time() - bb_draft_evicted_hold_seconds() - 10;

		bb_draft_set_evicted_hold(
			$user_id,
			array(
				'draft_user' => array(
					'entry' => array( 'data' => array( 'content' => 'new' ) ),
					'at'    => time(),
				),
			),
			array(
				'draft_group_3' => array(
					'entry' => array( 'data' => array( 'content' => 'old' ) ),
					'at'    => $old,
				),
			)
		);

		bb_drafts_prune_evicted_holds();

		$this->assertArrayHasKey( 'draft_user', bb_draft_get_evicted_hold( $user_id ) );
		$this->assertEmpty( bb_draft_get_evicted_overflow( $user_id, true ), 'The expired overflow entry is pruned.' );
		$this->assertSame( '1', (string) get_user_meta( $user_id, 'bb_draft_has_evicted_hold', true ) );
	}

	/**
	 * Deleting a member deletes their held drafts (PROD-9621 F-11).
	 */
	public function test_deleting_a_member_deletes_their_held_drafts() {
		$user_id = self::factory()->user->create();

		bb_draft_set_evicted_hold(
			$user_id,
			array(
				'draft_user' => array(
					'entry' => array( 'data' => array( 'content' => 'private' ) ),
					'at'    => time(),
				),
			),
			array(
				'draft_group_3' => array(
					'entry' => array( 'data' => array( 'content' => 'private' ) ),
					'at'    => time(),
				),
			)
		);

		if ( is_multisite() ) {
			require_once ABSPATH . 'wp-admin/includes/ms.php';
			wpmu_delete_user( $user_id );
		} else {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user_id );
		}

		$name     = bb_draft_evicted_hold_option( $user_id );
		$overflow = bb_draft_evicted_overflow_option( $user_id );

		$this->assertFalse( is_multisite() ? get_site_option( $name ) : get_option( $name ), 'The hold is deleted with the member.' );
		$this->assertFalse( is_multisite() ? get_site_option( $overflow ) : get_option( $overflow ), 'So is the overflow.' );
	}

	/**
	 * On multisite the root-only upgrade heal cannot mark another blog's files,
	 * so it lists them in the network ledger, which keeps them referenced for
	 * the retention window after the hold is gone (PROD-9621 F-04).
	 */
	public function test_multisite_heal_keeps_held_files_referenced_after_the_ack() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$user_id    = self::factory()->user->create();
		$attachment = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		$key        = 'draft_group_7';
		$entry      = array(
			'data_key' => $key,
			'data'     => array( 'media' => array( array( 'id' => $attachment ) ) ),
		);

		bb_draft_hold_evicted( $user_id, array( $key => $entry ) );
		bb_draft_protect_evicted_attachments( array( $entry ), $user_id, true );

		$this->assertSame( '', (string) get_post_meta( $attachment, 'bb_draft_evicted_at', true ), 'No postmeta is written from the root-only heal (H2).' );

		bb_draft_pending_evicted( $user_id, array( $key ) );
		$this->assertEmpty( bb_draft_get_evicted_hold( $user_id ), 'Premise: the ack dropped the hold.' );

		$this->assertContains( (int) $attachment, bb_drafts_collect_held_attachment_ids(), 'The ledger still references the file.' );

		// End to end: an old, stamped, unsaved upload of the held draft survives
		// the real stamp sweep, so the orphan cron cannot delete it.
		$old = gmdate( 'Y-m-d H:i:s', time() - 3 * DAY_IN_SECONDS );
		wp_update_post(
			array(
				'ID'            => $attachment,
				'post_date'     => $old,
				'post_date_gmt' => $old,
			)
		);
		update_post_meta( $attachment, 'bb_media_draft', 1 );
		update_post_meta( $attachment, 'bp_media_saved', '0' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		delete_option( 'bb_draft_stamp_sweep_cursor' );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '1', (string) get_post_meta( $attachment, 'bb_media_draft', true ), 'The sweep keeps the stamp while the ledger window runs.' );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$ledger                      = get_site_option( bb_draft_eviction_file_ledger_option() );
		$ledger[ (int) $attachment ] = time() - 2 * DAY_IN_SECONDS;
		update_site_option( bb_draft_eviction_file_ledger_option(), $ledger );

		$this->assertNotContains( (int) $attachment, bb_drafts_collect_held_attachment_ids(), 'Past the retention window it is no longer referenced.' );

		bb_drafts_prune_evicted_holds();
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertFalse( get_site_option( bb_draft_eviction_file_ledger_option() ), 'The prune empties the ledger.' );

		// Past the window and with nothing else referencing it, the sweep
		// releases the stamp as it would for any orphaned draft upload.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		delete_option( 'bb_draft_stamp_sweep_cursor' );
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame( '', (string) get_post_meta( $attachment, 'bb_media_draft', true ), 'Control: without the ledger the stamp is released.' );
	}

	public function return_fifty() {
		return 50;
	}

	/**
	 * @return int
	 */
	public function return_two() {
		return 2;
	}

	/**
	 * @return int
	 */
	public function filter_stamp_sweep_limit_two() {
		return 2;
	}

	/**
	 * The activity composer's discard now delegates to bb_draft_dispose().
	 *
	 * The discard path used to hand-roll unstamp + delete and skipped the size
	 * memo flush, so it could drift from the maintenance routes it is supposed
	 * to match. This asserts the delegate does all three things for an activity
	 * draft shape - media, feature image, row, memo (PROD-9621 N3).
	 */
	public function test_dispose_handles_the_full_activity_draft_shape() {
		$user_id = self::factory()->user->create();

		$media_id   = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		$feature_id = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $media_id, 'bb_media_draft', 1 );
		update_post_meta( $feature_id, 'bb_activity_post_feature_image_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array(
					'content'                        => str_repeat( 'a', 400 ),
					'media'                          => array( array( 'id' => $media_id ) ),
					'bb_activity_post_feature_image' => array( 'id' => $feature_id ),
				),
				'_draft_saved_at' => time(),
			)
		);

		$before = bb_draft_get_user_meta_sizes( $user_id );
		$this->assertArrayHasKey( 'draft_user', $before['drafts'], 'Fixture must be measurable, or the test proves nothing.' );

		$this->assertTrue( bb_draft_dispose( $user_id, 'draft_user' ) );

		$this->assertSame( '', (string) bp_get_user_meta( $user_id, 'draft_user', true ), 'The row must be gone.' );
		$this->assertSame( '', (string) get_post_meta( $media_id, 'bb_media_draft', true ), 'Media stamp must be released.' );
		$this->assertSame( '', (string) get_post_meta( $feature_id, 'bb_activity_post_feature_image_draft', true ), 'Feature image stamp must be released.' );

		$after = bb_draft_get_user_meta_sizes( $user_id );
		$this->assertArrayNotHasKey( 'draft_user', $after['drafts'], 'The memoized sizes must be invalidated.' );
	}

	/**
	 * The draft key must resolve to the object and forum it addresses.
	 */
	public function test_topic_reply_key_context_resolves_object_and_forum() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$forum_id = $this->factory->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id = $this->factory->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_parent' => $forum_id,
			)
		);
		update_post_meta( $topic_id, '_bbp_forum_id', $forum_id );

		$bare_topic = bb_draft_topic_reply_key_context( 'draft_topic' );
		$this->assertSame( 'topic', $bare_topic['object'] );
		$this->assertSame( 0, $bare_topic['forum_id'], 'A bare shape carries no forum, so no forum gate applies.' );

		$discussion = bb_draft_topic_reply_key_context( 'draft_discussion_' . $forum_id );
		$this->assertSame( 'topic', $discussion['object'] );
		$this->assertSame( $forum_id, $discussion['forum_id'] );

		$reply = bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_id );
		$this->assertSame( 'reply', $reply['object'] );
		$this->assertSame( $topic_id, $reply['topic_id'] );
		$this->assertSame( $forum_id, $reply['forum_id'], 'A reply draft belongs to whichever forum owns its topic.' );

		// Shapes that address nothing real stay rejected.
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_discussion_999999' ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_nonsense' ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_discussion_' . $topic_id ), 'A topic ID in a forum slot is not a forum.' );

		// The bool wrapper keeps its contract.
		$this->assertNotFalse( bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_id ) );
		$this->assertFalse( bb_draft_topic_reply_key_context( 'draft_nonsense' ) );
	}

	/**
	 * Saving a topic draft must need the TOPIC publish right, not either one.
	 *
	 * The gate used to accept anyone who could publish topics OR replies
	 * anywhere, so a reply-only community could store topic drafts
	 * (PROD-9621 N4).
	 */
	public function test_topic_draft_save_requires_the_topic_publish_right() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id  = self::factory()->user->create();
		$old_user = get_current_user_id();
		$this->set_current_user( $user_id );

		$topic_context = bb_draft_topic_reply_key_context( 'draft_topic' );
		$reply_context = bb_draft_topic_reply_key_context( 'draft_reply' );

		// Reply-only member: replies allowed, topics refused.
		add_filter( 'bbp_current_user_can_publish_topics', '__return_false' );
		add_filter( 'bbp_current_user_can_publish_replies', '__return_true' );

		$topic_allowed = bb_draft_user_can_save_topic_reply_draft( $topic_context, $user_id );
		$reply_allowed = bb_draft_user_can_save_topic_reply_draft( $reply_context, $user_id );

		remove_filter( 'bbp_current_user_can_publish_topics', '__return_false' );
		remove_filter( 'bbp_current_user_can_publish_replies', '__return_true' );
		$this->set_current_user( $old_user );

		$this->assertFalse( $topic_allowed, 'A member who cannot publish topics must not be able to store a topic draft.' );
		$this->assertTrue( $reply_allowed, 'The same member must still be able to store a reply draft.' );
	}

	/**
	 * Saving must need view access to the forum the key resolves to.
	 *
	 * The activity composer already checks group membership for
	 * draft_group_{N}; the forum surface accepted any existing forum
	 * (PROD-9621 N4).
	 */
	public function test_forum_draft_save_requires_view_access_to_that_forum() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id  = self::factory()->user->create();
		$old_user = get_current_user_id();
		$this->set_current_user( $user_id );

		$forum_id = $this->factory->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$context  = bb_draft_topic_reply_key_context( 'draft_discussion_' . $forum_id );

		add_filter( 'bbp_current_user_can_publish_topics', '__return_true' );

		$with_access = bb_draft_user_can_save_topic_reply_draft( $context, $user_id );

		add_filter( 'bbp_user_can_view_forum', '__return_false' );
		$without_access = bb_draft_user_can_save_topic_reply_draft( $context, $user_id );
		remove_filter( 'bbp_user_can_view_forum', '__return_false' );

		remove_filter( 'bbp_current_user_can_publish_topics', '__return_true' );
		$this->set_current_user( $old_user );

		$this->assertTrue( $with_access, 'A viewable forum must accept the draft.' );
		$this->assertFalse( $without_access, 'A forum the member cannot view must refuse the draft.' );
	}

	/**
	 * The upgrade heal must run on sites that already installed 3.7.0.
	 *
	 * 3.7.0 shipped with db_version 23631, so a gate at or below that number is
	 * false on every 3.7.0 site and the heal of already-oversized draft rows
	 * never starts on the upgrade (PROD-9621 R1-01).
	 */
	public function test_upgrade_heal_runs_from_the_shipped_3_7_0_db_version() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		if ( ! function_exists( 'bp_version_updater' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';
		}

		$this->assertGreaterThan( 23631, (int) buddypress()->db_version, 'db_version must be above the 3.7.0 value so the upgrade routine runs.' );

		$bp           = buddypress();
		$raw_original = $bp->db_version_raw;
		$db_original  = bp_get_option( '_bp_db_version' );

		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_cleanup_epoch' );

		// A 3.7.0 site: raw and stored versions are both 23631, so only the
		// steps gated above 23631 run.
		$bp->db_version_raw = 23631;
		bp_update_option( '_bp_db_version', 23631 );

		bp_version_updater();

		$epoch     = get_site_option( 'bb_draft_cleanup_epoch' );
		$guard     = get_site_option( 'bb_drafts_cleanup_on_upgrade' );
		$scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $scheduled ) {
			wp_unschedule_event( $scheduled, 'bb_draft_oneshot' );
		}

		$bp->db_version_raw = $raw_original;
		bp_update_option( '_bp_db_version', $db_original );
		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_cleanup_epoch' );

		$this->assertNotEmpty( $epoch, 'The upgrade from 3.7.0 must record the draft cleanup epoch.' );
		$this->assertNotEmpty( $guard, 'The upgrade from 3.7.0 must run the synchronous healing slice.' );
	}

	/**
	 * The upgrade guard must survive an unreliable object cache.
	 *
	 * It used to be a transient - in the one routine whose sibling option was
	 * deliberately NOT a transient, because transients live in the very object
	 * cache this pass repairs. A lost guard re-runs a 10-second synchronous
	 * healing slice on every admin request in the upgrade window
	 * (PROD-9621 N5).
	 */
	public function test_upgrade_guard_is_a_durable_option_and_blocks_a_repeat_run() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		if ( ! function_exists( 'bb_drafts_cleanup_on_upgrade' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';
		}

		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_cleanup_epoch' );

		// A slice that already ran inside this window must not be repeated.
		update_site_option( 'bb_drafts_cleanup_on_upgrade', time() );

		bb_drafts_cleanup_on_upgrade();

		$this->assertFalse( (bool) get_site_option( 'bb_draft_oneshot_done' ), 'The guard must block a second synchronous slice in the same window.' );
		$this->assertNotEmpty( get_site_option( 'bb_draft_cleanup_epoch' ), 'The epoch is still recorded even when the slice is skipped.' );

		// The guard is an option, not a transient. This asserts the PROPERTY
		// rather than the storage, and it has to read state the PRODUCT wrote:
		// the seed above is this test's own write, so asserting on it was true
		// for a transient-backed guard too.
		//
		// Production runs with a persistent object cache; this harness does not,
		// and that difference HIDES the regression - set_site_transient() would
		// silently fall back to an option and survive the flush below. Forcing
		// the flag makes the transient path behave the way it does on a real
		// site, which is the whole point: a transient lives in the very object
		// cache this routine exists to repair.
		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_transient( 'bb_drafts_cleanup_on_upgrade' );

		$was_using_ext_cache = wp_using_ext_object_cache( true );

		bb_drafts_cleanup_on_upgrade();

		$durable_scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $durable_scheduled ) {
			wp_unschedule_event( $durable_scheduled, 'bb_draft_oneshot' );
		}

		wp_cache_flush();

		$this->assertIsNumeric(
			get_site_option( 'bb_drafts_cleanup_on_upgrade' ),
			'The guard the routine itself recorded must still be readable after the object cache is flushed out from under it - a transient would be gone.'
		);

		// And it must still BLOCK: a guard that survives the flush but is no
		// longer consulted costs the same 10-second synchronous slice on every
		// admin request in the upgrade window.
		bb_drafts_cleanup_on_upgrade();

		$this->assertFalse(
			(bool) wp_next_scheduled( 'bb_draft_oneshot' ),
			'A guard recorded less than an hour ago must block the repeat run, which queues its continuation before doing any work.'
		);

		wp_using_ext_object_cache( $was_using_ext_cache );

		// The durability leg above drove a real slice, so rewind the one-shot
		// state and its locks - the window leg below must start from a fresh
		// pass or it measures the leftovers of this one.
		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_transient( 'bb_draft_oneshot_lock' );
		delete_site_transient( 'bb_draft_maintenance_lock' );

		update_site_option( 'bb_drafts_cleanup_on_upgrade', time() - ( 2 * HOUR_IN_SECONDS ) );

		bb_drafts_cleanup_on_upgrade();

		// The synchronous upgrade slice now hands the stage-2 aggregate to a
		// cron continuation rather than running it in the admin request
		// (reviewer: stage-2 unbounded), so completion is signalled once that
		// continuation drains - drive it to completion the way cron would.
		$this->assertNotEmpty( wp_next_scheduled( 'bb_draft_oneshot' ), 'Once the window has passed the slice must run and queue the continuation.' );

		$guard_iterations = 0;
		do {
			$guard_iterations++;
			$guard_result = bb_drafts_oneshot_batch( 0 );
		} while ( empty( $guard_result['complete'] ) && $guard_iterations < 20 );

		$this->assertTrue( (bool) get_site_option( 'bb_draft_oneshot_done' ), 'The pass must complete once its continuation drains.' );

		$guard_scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $guard_scheduled ) {
			wp_unschedule_event( $guard_scheduled, 'bb_draft_oneshot' );
		}

		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
	}

	/**
	 * Two overlapping sweeps must not share the cursor.
	 *
	 * The recurring event and the self-scheduled continuation both run
	 * bb_drafts_delete_expired() against one bb_draft_cleanup_cursor option.
	 * Without a lock the slower run can write its cursor back after the faster
	 * one finished and deleted it, and the next slice then skips every row
	 * below that stale position (PROD-9621 N10).
	 */
	public function test_expiry_sweep_is_serialized_by_a_lock() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'expired' ),
				'_draft_saved_at' => 100,
			)
		);

		delete_site_option( 'bb_draft_cleanup_cursor' );

		// M12: the lock is network-scoped so a subsite `wp bb drafts cleanup`
		// run and the root cron serialize against the one shared usermeta row
		// set. A per-site transient of the same name must therefore NOT block
		// the sweep - if it did, the lock would be per-site and the multisite
		// race the network scope exists to prevent would be back.
		set_transient( 'bb_draft_cleanup_lock', 1, 5 * MINUTE_IN_SECONDS );
		$not_blocked = bb_drafts_delete_expired( 0 );
		$this->assertTrue( empty( $not_blocked['locked'] ), 'A per-site lock must not block the network-scoped sweep.' );
		delete_transient( 'bb_draft_cleanup_lock' );

		// Re-stamp the draft the unblocked run above just collected, so the
		// held-lock assertions below start from a populated row again.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => 'expired' ),
				'_draft_saved_at' => 100,
			)
		);
		delete_site_option( 'bb_draft_cleanup_cursor' );

		set_site_transient( 'bb_draft_cleanup_lock', 1, 5 * MINUTE_IN_SECONDS );

		$blocked = bb_drafts_delete_expired( 0 );

		$this->assertTrue( ! empty( $blocked['locked'] ), 'A sweep finding the lock held must report it.' );
		$this->assertSame( 0, $blocked['deleted'] );
		$this->assertFalse( $blocked['complete'], 'The work is not done, so the run must not claim completion.' );
		$this->assertNotEmpty( bp_get_user_meta( $user_id, 'draft_user', true ), 'A locked-out run must not touch anything.' );

		delete_site_transient( 'bb_draft_cleanup_lock' );

		$ran = bb_drafts_delete_expired( 0 );

		$this->assertTrue( empty( $ran['locked'] ) );
		$this->assertTrue( $ran['complete'] );
		$this->assertSame( '', (string) bp_get_user_meta( $user_id, 'draft_user', true ), 'Once the lock is free the expired draft is collected.' );
		$this->assertFalse( get_site_transient( 'bb_draft_cleanup_lock' ), 'The lock must be released when the sweep returns.' );
	}

	/**
	 * Disabling expiry must still release the lock.
	 */
	public function test_expiry_sweep_releases_the_lock_when_expiry_is_disabled() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		delete_site_transient( 'bb_draft_cleanup_lock' );
		add_filter( 'bb_draft_retention_days', '__return_zero' );

		$result = bb_drafts_delete_expired( 0 );

		remove_filter( 'bb_draft_retention_days', '__return_zero' );

		$this->assertTrue( $result['complete'] );
		$this->assertFalse( get_site_transient( 'bb_draft_cleanup_lock' ), 'The early return must not leak the lock, or every later sweep is blocked for 5 minutes.' );
	}

	/**
	 * The maintenance window must be bounded in BYTES, not only in rows.
	 *
	 * The rows this machinery cleans up are the oversized ones, so a
	 * row-count-only window has no bound on memory - 200 x 1.5MB rows is
	 * ~300MB of meta_value before unserializing. A fatal there also skips the
	 * cursor persist, so the sweep restarts at the same window forever
	 * (PROD-9621 B2).
	 */
	public function test_row_batch_is_bounded_by_bytes_and_still_progresses() {
		$users = array();

		// Five rows of ~20KB each.
		for ( $i = 0; $i < 5; $i++ ) {
			$user_id = self::factory()->user->create();
			$users[] = $user_id;
			bp_update_user_meta(
				$user_id,
				'draft_user',
				array(
					'data_key'        => 'draft_user',
					'data'            => array( 'content' => str_repeat( 'x', 20000 ) ),
					'_draft_saved_at' => time(),
				)
			);
		}

		// A budget that fits roughly two rows must return fewer than all five
		// and report that more remain.
		$batch = bb_draft_get_rows_batch( 0, 200, true, 45000 );

		$this->assertLessThan( 5, count( $batch['rows'] ), 'The window must be trimmed to the byte budget.' );
		$this->assertNotEmpty( $batch['rows'] );
		$this->assertTrue( $batch['has_more'], 'A trimmed window must report that more rows remain.' );

		// Values are still delivered for the rows that were kept.
		foreach ( $batch['rows'] as $row ) {
			$this->assertArrayHasKey( 'meta_value', $row );
			$this->assertNotSame( '', $row['meta_value'], 'The second query must attach the payload for kept rows.' );
		}

		// A single row wider than the entire budget must still be returned, or
		// the cursor can never advance past it.
		$batch_tiny = bb_draft_get_rows_batch( 0, 200, true, 1 );
		$this->assertCount( 1, $batch_tiny['rows'], 'One row is always kept so the scan makes progress.' );
		$this->assertTrue( $batch_tiny['has_more'] );

		// Metadata-only mode is unaffected by the byte budget.
		$batch_ids = bb_draft_get_rows_batch( 0, 200, false );
		$this->assertCount( 5, $batch_ids['rows'] );
		$this->assertArrayNotHasKey( 'meta_value', $batch_ids['rows'][0] );

		// Walking the cursor with a tiny budget must eventually cover every row.
		$seen   = array();
		$cursor = 0;
		for ( $guard = 0; $guard < 20; $guard++ ) {
			$b = bb_draft_get_rows_batch( $cursor, 200, true, 1 );
			if ( empty( $b['rows'] ) ) {
				break;
			}
			foreach ( $b['rows'] as $r ) {
				$seen[ (int) $r['umeta_id'] ] = true;
			}
			$cursor = (int) $b['last_id'];
			if ( empty( $b['has_more'] ) ) {
				break;
			}
		}
		$this->assertCount( 5, $seen, 'A byte-trimmed scan must still reach every row across windows.' );
	}

	/**
	 * Trimming the forum row must have no storage side effects of its own.
	 *
	 * bb_forums_trim_draft_row() used to unstamp each evicted entry's
	 * attachments and fire bb_draft_evicted immediately, while writing no
	 * usermeta. A budget refusal three lines later abandons the write - so the
	 * "evicted" drafts were still stored, their attachments were unprotected
	 * (the same reaping mechanism as B1), and the public hook had fired for
	 * evictions that never happened (PROD-9621 H4).
	 */
	public function test_forum_row_trim_has_no_side_effects_of_its_own() {
		$user_id       = self::factory()->user->create();
		$attachment_id = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $attachment_id, 'bb_media_draft', 1 );

		$fired = array();
		$spy   = function ( $uid, $key, $reason ) use ( &$fired ) {
			$fired[] = $key;
		};
		add_action( 'bb_draft_evicted', $spy, 10, 3 );

		$row = array(
			'draft_reply_old' => array(
				'data_key'        => 'draft_reply_old',
				'data'            => array(
					'bbp_reply_content' => str_repeat( 'o', 900 ),
					'bbp_media'         => wp_json_encode( array( array( 'id' => $attachment_id ) ) ),
				),
				'_draft_saved_at' => 100,
			),
			'draft_reply_new' => array(
				'data_key'        => 'draft_reply_new',
				'data'            => array( 'bbp_reply_content' => str_repeat( 'n', 900 ) ),
				'_draft_saved_at' => time(),
			),
		);

		// A budget small enough to force the old entry out.
		$trimmed = bb_forums_trim_draft_row( $row, 'draft_reply_new', $user_id, 1200 );

		remove_action( 'bb_draft_evicted', $spy, 10 );

		$this->assertSame( array( 'bb_user_topic_reply_draft:draft_reply_old' ), $trimmed['evicted'], 'The old entry must be reported as evicted.' );
		$this->assertArrayNotHasKey( 'draft_reply_old', $trimmed['row'], 'and removed from the in-memory row.' );
		$this->assertArrayHasKey( 'draft_reply_old', $trimmed['entries'], 'The removed entry must be handed back for deferred unstamping.' );

		// The two side effects must NOT have happened yet.
		$this->assertSame( '1', (string) get_post_meta( $attachment_id, 'bb_media_draft', true ), 'Trim must not unstamp - the write it belongs to can still be refused.' );
		$this->assertSame( array(), $fired, 'Trim must not fire bb_draft_evicted - nothing has been stored yet.' );
	}

	/**
	 * The upgrade slice must queue its continuation before it runs.
	 *
	 * _bp_db_version is bumped by bp_version_bump() inside bp_is_update(),
	 * before the updater body executes, so bp_setup_updater() never re-enters
	 * it. A fatal or timeout inside the synchronous healing slice would
	 * therefore skip both the continuation and every migration that follows it
	 * in the same routine, with no retry (PROD-9621 H1).
	 */
	public function test_upgrade_queues_the_continuation_before_running_the_slice() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		if ( ! function_exists( 'bb_drafts_cleanup_on_upgrade' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';
		}

		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_option( 'bb_draft_oneshot_state' );
		$existing = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $existing ) {
			wp_unschedule_event( $existing, 'bb_draft_oneshot' );
		}

		// Observe the schedule state from INSIDE the slice - that is the window
		// a fatal would land in.
		$scheduled_during_slice = null;
		$spy                    = function ( $max_size ) use ( &$scheduled_during_slice ) {
			if ( null === $scheduled_during_slice ) {
				$scheduled_during_slice = (bool) wp_next_scheduled( 'bb_draft_oneshot' );
			}

			return $max_size;
		};
		add_filter( 'bb_draft_max_size', $spy );

		bb_drafts_cleanup_on_upgrade();

		remove_filter( 'bb_draft_max_size', $spy );

		$this->assertTrue( $scheduled_during_slice, 'The continuation must already be queued while the slice is running, or a fatal there loses the remaining work.' );

		// The synchronous slice defers the stage-2 aggregate to cron, so the
		// continuation is still queued and completion is not yet signalled.
		$this->assertFalse( (bool) get_site_option( 'bb_draft_oneshot_done' ), 'The synchronous slice must hand stage 2 to the continuation, not run it inline.' );
		$this->assertNotEmpty( wp_next_scheduled( 'bb_draft_oneshot' ), 'The deferred continuation must remain queued.' );

		// Draining the continuation the way cron would completes the pass and
		// withdraws the now-redundant event.
		$queue_iterations = 0;
		do {
			$queue_iterations++;
			$queue_result = bb_drafts_oneshot_batch( 0 );
		} while ( empty( $queue_result['complete'] ) && $queue_iterations < 20 );

		$this->assertTrue( (bool) get_site_option( 'bb_draft_oneshot_done' ) );
		$this->assertFalse( wp_next_scheduled( 'bb_draft_oneshot' ), 'A completed pass must not leave a pointless cron event behind.' );

		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_oneshot_done' );
	}

	/**
	 * Healing one forum row must be a single write, not one per inner draft.
	 *
	 * Routing every inner drop through bb_draft_dispose() meant a full-row read
	 * plus a full-row write each time, and the trim loop re-serialized the
	 * whole row on every iteration - O(n.B) on rows that are megabytes wide by
	 * definition, inside a synchronous upgrade request (PROD-9621 H2).
	 */
	public function test_forum_row_heal_writes_once_regardless_of_how_many_it_drops() {
		$user_id = self::factory()->user->create();
		$row     = array();

		// Six inner drafts, each individually over the per-draft cap.
		for ( $i = 0; $i < 6; $i++ ) {
			$row[ 'draft_reply_' . $i ] = array(
				'data_key'        => 'draft_reply_' . $i,
				'data'            => array( 'bbp_reply_content' => str_repeat( 'x', bb_draft_max_size() + 100 ) ),
				'_draft_saved_at' => 100 + $i,
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $row );

		// Only writes to the forum row count; holding the dropped drafts also
		// sets the member's one-byte hold flag.
		$writes = 0;
		$count  = function ( $meta_id, $object_id, $meta_key ) use ( &$writes ) {
			if ( bp_get_user_meta_key( 'bb_user_topic_reply_draft' ) === $meta_key ) {
				++$writes;
			}
		};
		add_action( 'updated_user_meta', $count, 10, 3 );
		add_action( 'added_user_meta', $count, 10, 3 );
		add_action( 'deleted_user_meta', $count, 10, 3 );

		$disposed = bb_draft_heal_forum_row( $user_id );

		remove_action( 'updated_user_meta', $count );
		remove_action( 'added_user_meta', $count );
		remove_action( 'deleted_user_meta', $count );

		$this->assertSame( 6, $disposed, 'Every oversized inner draft must be dropped.' );
		$this->assertSame( 1, $writes, 'The whole heal must be one write; one per dropped draft is what made this quadratic.' );
		$this->assertSame( '', (string) bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true ), 'An emptied row is deleted, not stored as array().' );
	}

	/**
	 * Healing holds an inner draft still over the cap without its images, and
	 * keeps the files of both drafts protected (PROD-9621 F-08).
	 *
	 * Deleting it lost the member's text, and on single-site releasing its
	 * stamp let the orphan cron delete its files.
	 */
	public function test_forum_row_heal_holds_an_oversized_draft_and_keeps_its_files() {
		$user_id = self::factory()->user->create();
		$dropped = self::factory()->attachment->create( array( 'post_author' => $user_id ) );
		$kept    = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $dropped, 'bb_media_draft', 1 );
		update_post_meta( $kept, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				// Oversized - will be dropped.
				'draft_reply_big'   => array(
					'data_key'        => 'draft_reply_big',
					'data'            => array(
						'bbp_reply_content' => str_repeat( 'x', bb_draft_max_size() + 100 ),
						'bbp_media'         => wp_json_encode( array( array( 'id' => $dropped ) ) ),
					),
					'_draft_saved_at' => 100,
				),
				// Legal - must survive with its stamp intact.
				'draft_reply_small' => array(
					'data_key'        => 'draft_reply_small',
					'data'            => array(
						'bbp_reply_content' => 'small',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $kept ) ) ),
					),
					'_draft_saved_at' => time(),
				),
			)
		);

		bb_draft_heal_forum_row( $user_id );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertArrayHasKey( 'draft_reply_small', $row, 'A legal inner draft must survive the heal.' );
		$this->assertArrayNotHasKey( 'draft_reply_big', $row );

		$held = bb_draft_pending_evicted( $user_id );

		$this->assertArrayHasKey( 'bb_user_topic_reply_draft:draft_reply_big', $held, 'The oversized draft is held for the member.' );
		$this->assertSame( str_repeat( 'x', bb_draft_max_size() + 100 ), $held['bb_user_topic_reply_draft:draft_reply_big']['data']['bbp_reply_content'], 'Its text is held in full.' );
		$this->assertSame( '1', (string) get_post_meta( $dropped, 'bb_media_draft', true ), 'The held draft keeps its attachment protected.' );
		$this->assertNotEmpty( get_post_meta( $dropped, 'bb_draft_evicted_at', true ), 'Its file is marked like a live eviction.' );
		$this->assertSame( '1', (string) get_post_meta( $kept, 'bb_media_draft', true ), 'The surviving draft keeps its attachment protected.' );
	}

	/**
	 * L8 fan-out coverage: bb_draft_heal_forum_row() does the same cross-row merge
	 * as bb_draft_dispose(); its own attachment test only exercised same-row
	 * retain. Healing away a forum inner draft must not release a stamp a DIFFERENT
	 * stored row still references.
	 *
	 * Mutation check: drop the bb_draft_collect_other_row_referenced_ids() seed in
	 * bb_draft_heal_forum_row() and this goes red.
	 */
	public function test_forum_row_heal_keeps_a_stamp_another_row_references() {
		$user_id = self::factory()->user->create();

		$shared = $this->make_stamped_unsaved_attachment( $user_id );

		// Referenced by an ACTIVITY/group row AND by an OVERSIZED forum inner
		// draft that the heal will drop.
		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_big' => array(
					'data_key'        => 'draft_reply_big',
					'_draft_saved_at' => 100,
					'data'            => array(
						'bbp_reply_content' => str_repeat( 'x', bb_draft_max_size() + 100 ),
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ) ) ),
					),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		bb_draft_heal_forum_row( $user_id );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'Healing away a forum inner draft must not release a stamp a DIFFERENT row still references (L8 fan-out).'
		);
	}

	/**
	 * The per-draft cap must refuse before the expensive sanitizer runs.
	 *
	 * kses on the full client payload ran before any cap could reject it - a
	 * CPU amplifier on an endpoint every open composer hits every 20 seconds.
	 * Data URLs are still stripped first, so a pasted bitmap stays cheap and is
	 * judged on its post-strip width (PROD-9621 M4).
	 */
	public function test_forum_draft_strip_runs_before_kses_and_leaves_content_intact() {
		$entry = array(
			'data_key' => 'draft_reply',
			'data'     => array(
				'bbp_reply_content' => 'keep <b>this</b> <img src="data:image/png;base64,' . str_repeat( 'A', 200000 ) . '"> and this',
			),
		);

		$stripped = bb_forums_strip_draft_data_urls( $entry );

		$this->assertStringNotContainsString( 'base64', $stripped['data']['bbp_reply_content'], 'The payload must be gone before the cap is measured.' );
		$this->assertStringContainsString( 'keep', $stripped['data']['bbp_reply_content'] );
		$this->assertStringContainsString( 'and this', $stripped['data']['bbp_reply_content'] );
		$this->assertLessThan( 200, strlen( $stripped['data']['bbp_reply_content'] ), 'A pasted bitmap must collapse to nearly nothing, so it is never near the cap.' );

		// Strip alone must not sanitize - that is the whole point of the split.
		$this->assertStringContainsString( '<b>this</b>', $stripped['data']['bbp_reply_content'] );

		// Non-content members and non-arrays pass through untouched.
		$this->assertSame( array( 'data_key' => 'x' ), bb_forums_strip_draft_data_urls( array( 'data_key' => 'x' ) ) );
		$this->assertSame( 'not an array', bb_forums_strip_draft_data_urls( 'not an array' ) );
	}

	/**
	 * M21: bbp_topic_title is a free-text forum draft field and must be plain-text
	 * sanitized before storage, like the M17 activity fields and the topic publish
	 * path. Only the HTML content keys were sanitized before.
	 *
	 * Mutation check: drop the bb_draft_topic_reply_text_keys loop and the script
	 * tag survives.
	 */
	public function test_forum_draft_sanitizes_topic_title() {
		$out = bb_forums_sanitize_draft_entry(
			array(
				'data' => array(
					'bbp_topic_content' => 'body',
					'bbp_topic_title'   => '<script>alert(1)</script>Title',
				),
			)
		);

		$this->assertStringNotContainsString(
			'<script>',
			(string) $out['data']['bbp_topic_title'],
			'bbp_topic_title must be plain-text sanitized (M21).'
		);
	}

	/**
	 * The two public draft hooks must actually fire, with their documented args.
	 *
	 * They shipped as public contracts with zero assertions anywhere
	 * (PROD-9621 M7).
	 */
	public function test_public_draft_hooks_fire_with_their_documented_arguments() {
		$user_id = self::factory()->user->create();

		// Fill the user's draft budget so the next save must evict.
		$per_draft = bb_draft_max_size();
		$total     = bb_draft_user_total_max_size();
		$fillers   = (int) ceil( $total / $per_draft ) + 1;

		for ( $i = 1; $i <= $fillers; $i++ ) {
			bp_update_user_meta(
				$user_id,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'data'            => array( 'content' => str_repeat( 'x', $per_draft - 200 ) ),
					'_draft_saved_at' => 100 + $i,
				)
			);
		}

		$evicted = array();
		$spy     = function ( $uid, $key, $reason ) use ( &$evicted ) {
			$evicted[] = array( $uid, $key, $reason );
		};
		add_action( 'bb_draft_evicted', $spy, 10, 3 );

		bb_draft_flush_user_meta_sizes( $user_id );
		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', $per_draft - 200 );

		remove_action( 'bb_draft_evicted', $spy, 10 );

		$this->assertNotEmpty( $result['evicted'], 'The aggregate cap must have evicted something.' );
		$this->assertNotEmpty( $evicted, 'bb_draft_evicted must fire for every eviction - it is a public contract.' );
		$this->assertSame( count( $result['evicted'] ), count( $evicted ), 'One fire per evicted key.' );
		$this->assertSame( $user_id, $evicted[0][0], 'Arg 1 is the user id.' );
		$this->assertSame( $result['evicted'][0], $evicted[0][1], 'Arg 2 is the evicted key.' );
		$this->assertSame( 'aggregate_cap', $evicted[0][2], 'Arg 3 is the documented reason.' );

		// Oldest first, per the docblock.
		$this->assertStringContainsString( 'draft_group_1', $evicted[0][1], 'Eviction must be oldest-first.' );
	}

	/**
	 * A legacy empty inner key must not take the member's whole row with it.
	 *
	 * bb_draft_dispose() treats an empty $inner_key as the whole-row sentinel.
	 * A stored row carrying an empty-string key - which release could produce,
	 * since it validated nothing - would therefore be deleted entirely by any
	 * loop that walked its keys and passed each one through (PROD-9621 M5).
	 */
	public function test_empty_inner_key_in_a_stored_row_never_wipes_the_row() {
		// Isolate: this test runs a pass over the whole usermeta table.
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				// A legacy/garbage entry with an empty key, long expired.
				''                => array(
					'data_key'        => '',
					'data'            => array( 'bbp_reply_content' => 'legacy junk' ),
					'_draft_saved_at' => 100,
				),
				// A real expired draft that SHOULD be collected.
				'draft_reply_old' => array(
					'data_key'        => 'draft_reply_old',
					'data'            => array( 'bbp_reply_content' => 'old' ),
					'_draft_saved_at' => 100,
				),
				// A fresh draft that must survive.
				'draft_reply_new' => array(
					'data_key'        => 'draft_reply_new',
					'data'            => array( 'bbp_reply_content' => 'new' ),
					'_draft_saved_at' => time(),
				),
			)
		);

		delete_site_option( 'bb_draft_cleanup_cursor' );
		delete_site_transient( 'bb_draft_cleanup_lock' );
		bb_drafts_delete_expired( 0 );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $row, 'The row must survive - an empty inner key must not trigger the whole-row delete.' );
		$this->assertArrayHasKey( 'draft_reply_new', $row, 'The fresh draft must still be there.' );
		$this->assertArrayNotHasKey( 'draft_reply_old', $row, 'The genuinely expired draft is still collected.' );
	}

	/**
	 * The heal's size bookkeeping must match what serialize() really produces.
	 *
	 * A row is wider than the sum of its entries - every element also carries
	 * its key. Subtracting only the entry bytes leaves the tracked width above
	 * the truth, so the oldest-first trim keeps going and evicts drafts the
	 * member should have kept.
	 */
	public function test_heal_size_bookkeeping_matches_serialize_exactly() {
		// The formula must equal what serialize() charges for the key.
		foreach ( array( 'draft_reply_1000', 'draft_topic', 'x' ) as $key ) {
			$with    = strlen( maybe_serialize( array( $key => 1 ) ) );
			$without = strlen( maybe_serialize( array() ) );
			// element = key + value(i:1;) ; isolate the key by subtracting the value.
			$value_bytes = strlen( 'i:1;' );
			$this->assertSame(
				$with - $without - $value_bytes,
				bb_draft_serialized_key_bytes( $key ),
				"Key accounting must be exact for '{$key}'."
			);
		}

		// End to end: a row of many small entries must not be over-trimmed.
		$user_id = self::factory()->user->create();
		$row     = array();
		$cap     = bb_draft_user_total_max_size();

		// ~1000 tiny entries: the regime where ignoring key bytes drifts most.
		for ( $i = 0; $i < 1000; $i++ ) {
			$row[ 'draft_reply_' . ( 1000 + $i ) ] = array(
				'data_key'        => 'draft_reply_' . ( 1000 + $i ),
				'data'            => array( 'bbp_reply_content' => str_repeat( 'x', 300 ) ),
				'_draft_saved_at' => 100 + $i,
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $row );
		bb_draft_heal_forum_row( $user_id );

		$healed = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $healed );
		$this->assertLessThanOrEqual( $cap, strlen( maybe_serialize( $healed ) ), 'The healed row must fit the budget.' );

		// And it must not have gone further than needed: putting the single
		// oldest survivor back must push it over the cap again.
		$survivors = $healed;
		ksort( $survivors );
		$oldest_key = null;
		$oldest_ts  = PHP_INT_MAX;
		foreach ( $row as $k => $entry ) {
			if ( ! isset( $healed[ $k ] ) && $entry['_draft_saved_at'] < $oldest_ts ) {
				$oldest_ts  = $entry['_draft_saved_at'];
				$oldest_key = $k;
			}
		}

		$this->assertNotNull( $oldest_key, 'Something must have been evicted for this to be a real test.' );

		$healed[ $oldest_key ] = $row[ $oldest_key ];
		$this->assertGreaterThan(
			$cap,
			strlen( maybe_serialize( $healed ) ),
			'Restoring one evicted draft must exceed the cap - otherwise the trim went too far.'
		);
	}

	/**
	 * Clear every draft row and maintenance option before a GLOBAL pass.
	 *
	 * bb_drafts_delete_expired(), bb_drafts_oneshot_batch() and
	 * bb_drafts_cleanup_on_upgrade() all walk the WHOLE usermeta table. A test
	 * that invokes one therefore acts on fixtures belonging to other tests,
	 * and what it finds depends on ordering, on ids, and - because the sweep is
	 * time-budgeted - on wall clock. That made this file flaky roughly one run
	 * in six, taking pre-existing dispose tests down with it.
	 *
	 * Call this first in any test that runs a global pass, so the pass only
	 * ever sees that test's own rows.
	 */
	/**
	 * The strip must cover data: URIs that are not base64 encoded.
	 *
	 * The original rule required ";base64," and let every other form through at
	 * full size - data:image/svg+xml,<svg …>, ;utf8,, percent-encoded - so a
	 * member could park megabytes in a draft and only ever be refused for size,
	 * never cleaned. Not an injection path: kses escapes the surviving tag to
	 * inert text and leaves no live data: src. A size-coverage gap
	 * (PROD-9621 M3).
	 */
	public function test_strip_data_urls_covers_non_base64_uris() {
		$cases = array(
			'a <img src="data:image/svg+xml,<svg onload=alert(1)/>"> b',
			'a <img src="data:image/svg+xml;utf8,%3Csvg%3E"> b',
			'a <img src="data:text/html,%3Cscript%3E"> b',
		);

		foreach ( $cases as $input ) {
			$stripped = bb_draft_strip_data_urls( $input );

			$this->assertStringNotContainsString( 'data:', $stripped, 'Every data: URI form must be stripped, not just base64.' );
			$this->assertLessThan( strlen( $input ), strlen( $stripped ) );
		}

		// Content with no data URI, and a legitimate remote image, must be
		// byte-identical - the widened rule must not eat ordinary markup.
		$plain = 'plain text, nothing to strip';
		$this->assertSame( $plain, bb_draft_strip_data_urls( $plain ) );

		$real = 'see <img src="https://example.com/a.png" alt="x"> ok';
		$this->assertSame( $real, bb_draft_strip_data_urls( $real ) );

		// And it must stay linear on a multi-megabyte payload rather than
		// hitting a PCRE backtrack limit, which is why both rules are negated
		// character classes.
		// No wall-clock assertion here. An earlier version asserted the 2MB case
		// completed inside two seconds, and that failed twice out of forty runs
		// under concurrent load - a flaky test of the machine, not of the code.
		// What actually needs asserting is that PCRE did not bail: a backtrack
		// limit makes preg_replace() return null, which this function converts
		// into "keep the original", so the payload would silently survive.
		$big = 'x <img src="data:image/svg+xml,' . str_repeat( 'A', 2 * MB_IN_BYTES ) . '"> y';
		$out = bb_draft_strip_data_urls( $big );

		$this->assertIsString( $out, 'A PCRE failure would return null and silently keep the payload.' );
		$this->assertLessThan( 200, strlen( $out ), 'The payload must be gone, which only happens if the match did not bail.' );
		$this->assertSame( PREG_NO_ERROR, preg_last_error(), 'A backtrack limit here would mean the pattern is not linear.' );
	}

	/**
	 * F6: the unquoted-attribute rule must (a) strip a MIME-less data: URI at
	 * full size - the size-coverage gap this whole ticket exists for - and
	 * (b) NOT truncate a member's link that merely carries data: inside a query
	 * string. The rule is anchored on an attribute boundary and its MIME is
	 * optional, so both hold at once.
	 */
	public function test_strip_data_urls_unquoted_boundary_and_query_safe() {
		// (a) MIME-less data: as a real unquoted attribute value -> stripped.
		$this->assertStringNotContainsString(
			'data:',
			bb_draft_strip_data_urls( '<img src=data:,plaintextpayload>' ),
			'A MIME-less unquoted data: URI must be stripped, not stored at full size.'
		);
		// Unquoted typed data: attribute -> stripped too.
		$this->assertStringNotContainsString(
			'data:',
			bb_draft_strip_data_urls( '<img src=data:image/svg+xml,xxxx>' ),
			'A typed unquoted data: URI must still be stripped.'
		);

		// (b) data: inside a query string is NOT at an attribute boundary and
		// must survive untouched - truncating it broke real member links.
		$query_link = '<a href="https://example.com/s?q=data:text/plain,hello&z=3">L</a>';
		$this->assertSame(
			$query_link,
			bb_draft_strip_data_urls( $query_link ),
			'A ?q=data:... query string must not be truncated.'
		);
		$untyped_query = '<a href="https://example.com/s?q=data:1,2">L</a>';
		$this->assertSame(
			$untyped_query,
			bb_draft_strip_data_urls( $untyped_query ),
			'An untyped ?q=data:1,2 query string must not be truncated.'
		);

		// A legitimate unquoted attribute with no data: URI stays byte-identical.
		$this->assertSame(
			'<div data-role=banner>ok</div>',
			bb_draft_strip_data_urls( '<div data-role=banner>ok</div>' )
		);
	}

	/**
	 * Release A change #1, activity composer, end to end: a pasted base64 image
	 * must be stripped by the SAVE HANDLER, not just by the helper.
	 *
	 * Every other strip test calls bb_draft_strip_data_urls() directly, so the
	 * wire from the activity handler to it had no assertion: deleting the call
	 * left the whole suite green. The member-visible regression that hides is
	 * not "large drafts are stored" (the 100 KB cap still refuses them) but
	 * "pasting a screenshot silently stops the draft saving at all", every
	 * 20 seconds, on the composer this ticket came from. So the payload here is
	 * deliberately over the per-draft cap: it can only be stored if the handler
	 * stripped it first.
	 */
	public function test_activity_draft_save_strips_pasted_base64_images_before_the_cap() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$rejections = array();
		$on_reject  = function ( $rejected_user_id, $data_key, $size, $reason ) use ( &$rejections ) {
			$rejections[] = $reason;
		};
		add_action( 'bb_draft_cap_rejected', $on_reject, 10, 4 );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => '<p>before the screenshot</p><img src="data:image/png;base64,' . str_repeat( 'A', 2 * (int) bb_draft_max_size() ) . '"><p>after the screenshot</p>',
			)
		);

		remove_action( 'bb_draft_cap_rejected', $on_reject, 10 );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertSame( array(), $rejections, 'A pasted image is stripped before the cap is measured, so nothing may be refused.' );
		$this->assertIsArray( $stored, 'The draft must have been stored - the pasted image alone put the raw payload over the per-draft cap.' );
		$this->assertStringContainsString( 'before the screenshot', $stored['data']['content'], 'The prose around the image must survive.' );
		$this->assertStringContainsString( 'after the screenshot', $stored['data']['content'], 'The prose around the image must survive.' );
		$this->assertStringNotContainsString( 'base64', $stored['data']['content'], 'No base64 image data may reach usermeta - that is the row that broke the object cache.' );
		$this->assertLessThan( bb_draft_max_size(), strlen( maybe_serialize( $stored ) ), 'The stored row must be under the per-draft cap once the image is gone.' );
	}

	/**
	 * Release A change #1, forum composer, end to end - the forum twin of the
	 * activity handler test above. The existing forum strip test calls
	 * bb_forums_strip_draft_data_urls() directly; this drives the save handler.
	 */
	public function test_forum_draft_save_strips_pasted_base64_images_before_the_cap() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key      = 'draft_discussion_' . $forum_id;

		$rejections = array();
		$on_reject  = function ( $rejected_user_id, $data_key, $size, $reason ) use ( &$rejections ) {
			$rejections[] = $reason;
		};
		add_action( 'bb_draft_cap_rejected', $on_reject, 10, 4 );

		$this->drive_forum_draft_save(
			$key,
			array(
				'bbp_topic_content' => '<p>before the screenshot</p><img src="data:image/png;base64,' . str_repeat( 'A', 2 * (int) bb_draft_max_size() ) . '"><p>after the screenshot</p>',
			)
		);

		remove_action( 'bb_draft_cap_rejected', $on_reject, 10 );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame( array(), $rejections, 'A pasted image is stripped before the cap is measured, so nothing may be refused.' );
		$this->assertIsArray( $stored, 'The draft row must have been stored.' );
		$this->assertArrayHasKey( $key, $stored, 'The draft must have been stored - the pasted image alone put the raw payload over the per-draft cap.' );
		$this->assertStringContainsString( 'before the screenshot', $stored[ $key ]['data']['bbp_topic_content'], 'The prose around the image must survive.' );
		$this->assertStringContainsString( 'after the screenshot', $stored[ $key ]['data']['bbp_topic_content'], 'The prose around the image must survive.' );
		$this->assertStringNotContainsString( 'base64', $stored[ $key ]['data']['bbp_topic_content'], 'No base64 image data may reach usermeta.' );
		$this->assertLessThan( bb_draft_max_size(), strlen( maybe_serialize( $stored[ $key ] ) ), 'The stored entry must be under the per-draft cap once the image is gone.' );
	}

	/**
	 * F3: saving a draft that stamps an attachment must invalidate the
	 * orphan-stamp sweep's referenced-set cache, so the next sweep rescans and
	 * cannot release the attachment the new draft references. (The invalidation
	 * ordering - after the write - is verified by review; this guards against
	 * the invalidation being dropped entirely, which the suite could not detect
	 * before.)
	 */
	public function test_draft_save_invalidates_referenced_stamp_cache() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		// A NEW attachment (payload lacks bb_media_draft): the guard fires and
		// the stamp is queued the ordinary way.
		$fresh = $this->make_draft_attachment( $user_id );

		set_site_transient( 'bb_draft_referenced_stamp_ids', array( 999999 => true ) );
		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => 'draft with a fresh attachment',
				'media'   => array( array( 'id' => $fresh ) ),
			)
		);
		$this->assertSame( '1', (string) get_post_meta( $fresh, 'bb_media_draft', true ), 'Premise: the fresh attachment was stamped.' );
		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'A save that stamps a fresh attachment must drop the referenced-set cache.'
		);

		// F7: a RESTORED draft echoes the stored JSON back with bb_media_draft
		// already set. The flag-gated stamp queues nothing, but the draft still
		// references the file - so invalidation must key on the attachment being
		// KEPT, not on the client flag. This is the case that was silently
		// broken by removing the pre-write backstop; the payload-without-flag
		// case above cannot detect it.
		$restored = $this->make_draft_attachment( $user_id );

		set_site_transient( 'bb_draft_referenced_stamp_ids', array( 999999 => true ) );
		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => 'restored draft echoing the stored flag',
				'media'   => array( array( 'id' => $restored, 'bb_media_draft' => 1 ) ),
			)
		);
		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'F7: a save whose payload already carries bb_media_draft still references the file, so it MUST invalidate the cache - a stale cache lets the sweep reap a referenced attachment.'
		);
	}

	protected function isolate_draft_maintenance() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- test isolation; the meta cache is flushed straight after.
		$rows = $wpdb->get_results( "SELECT user_id, meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE '%draft%' OR meta_key = 'bb_user_topic_reply_draft'" );

		foreach ( (array) $rows as $row ) {
			delete_user_meta( (int) $row->user_id, $row->meta_key );
			clean_user_cache( (int) $row->user_id );
			wp_cache_delete( (int) $row->user_id, 'user_meta' );
			bb_draft_flush_user_meta_sizes( (int) $row->user_id );
		}

		delete_site_option( 'bb_draft_cleanup_cursor' );
		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_oneshot_done' );
		delete_site_option( 'bb_drafts_cleanup_on_upgrade' );
		delete_site_option( 'bb_draft_cleanup_epoch' );
		delete_site_transient( 'bb_draft_cleanup_lock' );
		delete_site_transient( 'bb_draft_oneshot_lock' );
		delete_transient( 'bb_draft_stamp_sweep_lock' );
		delete_transient( 'bb_draft_stamp_sweep_retries' );
		delete_option( 'bb_draft_stamp_sweep_cursor' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids_token' );
		// The token lived in a site option before H-2 moved it off the autosave
		// path; clear the legacy key too so a row left by an earlier build of
		// this branch cannot leak between tests.
		delete_site_option( 'bb_draft_referenced_stamp_ids_token' );
		delete_site_transient( 'bb_draft_maintenance_lock' );
		delete_site_transient( 'bb_draft_reference_scan_lock' );
		delete_site_transient( 'bb_draft_reference_scan_active' );
		delete_site_option( 'bb_draft_pending_reference_ids' );
		delete_site_option( 'bb_draft_pending_reference_incomplete' );
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_retry' );

		$scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $scheduled ) {
			wp_unschedule_event( $scheduled, 'bb_draft_oneshot' );
		}
	}

	/**
	 * M2: publishing one forum draft must not clobber a sibling another request
	 * wrote inside the publish window.
	 *
	 * The publish handlers read the aggregate row once and wrote the remainder
	 * back with no fresh read, so a stale copy overwrote (or, with the emptied
	 * case now a delete, deleted) a sibling committed meanwhile. The shared
	 * removal helper now drops the cache and re-reads before removing the one
	 * key. Simulated deterministically: prime the cache, write a new sibling to
	 * STORAGE only (leaving the cache stale), then remove the published key and
	 * assert the sibling survives.
	 */
	public function test_publishing_a_draft_keeps_a_concurrently_written_sibling() {
		global $wpdb;

		$user_id  = self::factory()->user->create();
		$meta_key = 'bb_user_topic_reply_draft';

		$published_key = 'draft_discussion_11';
		$sibling_key   = 'draft_discussion_22';
		$concurrent_key = 'draft_reply_33';

		// Initial stored row: the key being published plus one existing sibling.
		bp_update_user_meta(
			$user_id,
			$meta_key,
			array(
				$published_key => array( 'data_key' => $published_key, 'data' => array( 'bbp_topic_content' => 'publishing this' ) ),
				$sibling_key   => array( 'data_key' => $sibling_key, 'data' => array( 'bbp_topic_content' => 'existing sibling' ) ),
			)
		);

		// Prime the object cache with that shape.
		bp_get_user_meta( $user_id, $meta_key, true );

		// A concurrent request adds a THIRD draft, straight to storage, WITHOUT
		// busting the object cache - the exact stale-cache window the fix closes.
		$stored_key = bp_get_user_meta_key( $meta_key );
		$new_row    = array(
			$published_key  => array( 'data_key' => $published_key, 'data' => array( 'bbp_topic_content' => 'publishing this' ) ),
			$sibling_key    => array( 'data_key' => $sibling_key, 'data' => array( 'bbp_topic_content' => 'existing sibling' ) ),
			$concurrent_key => array( 'data_key' => $concurrent_key, 'data' => array( 'bbp_reply_content' => 'written by another tab' ) ),
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- deliberately leaves the object cache stale to reproduce the race.
		$wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => maybe_serialize( $new_row ) ),
			array( 'user_id' => $user_id, 'meta_key' => $stored_key )
		);

		// Publish removes only $published_key.
		bb_forums_delete_published_draft_key( $user_id, $published_key );

		wp_cache_delete( $user_id, 'user_meta' );
		$stored = bp_get_user_meta( $user_id, $meta_key, true );

		$this->assertIsArray( $stored, 'The row must still exist.' );
		$this->assertArrayNotHasKey( $published_key, $stored, 'The published draft must be removed.' );
		$this->assertArrayHasKey( $sibling_key, $stored, 'The pre-existing sibling must survive.' );
		$this->assertArrayHasKey(
			$concurrent_key,
			$stored,
			'A sibling written by a concurrent request inside the publish window must NOT be clobbered.'
		);
	}

	/**
	 * M2 LOW: publishing a forum draft must flush the per-user size memo, in
	 * step with every other draft mutator. The memo is a per-request lower bound
	 * on the member's usermeta bytes; if the publish path removes a draft but
	 * leaves the memo primed, later size-gated logic in the SAME request (a
	 * follow-up autosave's budget check) reads a total that still counts the
	 * bytes just published away.
	 */
	public function test_publishing_a_draft_flushes_the_user_meta_size_memo() {
		$user_id  = self::factory()->user->create();
		$meta_key = 'bb_user_topic_reply_draft';

		$published_key = 'draft_discussion_11';
		$sibling_key   = 'draft_discussion_22';

		bp_update_user_meta(
			$user_id,
			$meta_key,
			array(
				// A large inner draft so removing it moves the byte total well
				// past any measurement noise.
				$published_key => array( 'data_key' => $published_key, 'data' => array( 'bbp_topic_content' => str_repeat( 'x', 4096 ) ) ),
				$sibling_key   => array( 'data_key' => $sibling_key, 'data' => array( 'bbp_topic_content' => 'kept' ) ),
			)
		);

		// Prime the memo for this user (this is what a preceding autosave in the
		// same request would have done).
		$before = bb_draft_get_user_meta_sizes( $user_id );

		// Publish removes the large key.
		bb_forums_delete_published_draft_key( $user_id, $published_key );

		// Read again WITHOUT flushing by hand: a correct publish path already
		// flushed, so this re-measures the now-smaller row. A publish that
		// skipped the flush returns the stale primed total.
		$after = bb_draft_get_user_meta_sizes( $user_id );

		$this->assertLessThan(
			$before['total'],
			$after['total'],
			'Publishing a draft must flush the size memo so a later same-request read sees the smaller total.'
		);
	}

	public function filter_prefix_user_meta_key( $key ) {
		return 'bbtest_' . $key;
	}

	public function filter_hash_user_meta_key( $key ) {
		return 'bbtest_' . md5( $key );
	}

	/**
	 * Wrap ONLY the draft keys, leaving every other key (the internal probe
	 * included) untouched - the natural way to scope a bp_get_user_meta_key
	 * filter to drafts (M1).
	 *
	 * @param string $key Meta key.
	 * @return string Possibly wrapped key.
	 */
	public function filter_draft_scoped_user_meta_key( $key ) {
		if ( bb_draft_is_draft_meta_key( $key ) ) {
			return 'bbdraft_' . $key;
		}

		return $key;
	}

	/**
	 * Every bb_draft_dispose() write path must invalidate the memoized sizes.
	 *
	 * The sizes are memoized per request, so a dispose that skips the flush
	 * leaves any later reader in the same request measuring pre-write bytes -
	 * and cap decisions are made from those bytes. Three write paths exist
	 * (legacy/corrupt row, inner forum draft, whole row); the outlier is the
	 * bug, so all three are asserted.
	 */
	public function test_dispose_invalidates_memoized_sizes_on_every_write_path() {
		// Path 3 - whole activity row.
		$u1 = self::factory()->user->create();
		bp_update_user_meta(
			$u1,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'data'            => array( 'content' => str_repeat( 'a', 500 ) ),
				'_draft_saved_at' => time(),
			)
		);

		$before = bb_draft_get_user_meta_sizes( $u1 );
		$this->assertArrayHasKey( 'draft_user', $before['drafts'], 'Fixture must be measurable, or the test proves nothing.' );

		bb_draft_dispose( $u1, 'draft_user' );

		$after = bb_draft_get_user_meta_sizes( $u1 );
		$this->assertArrayNotHasKey( 'draft_user', $after['drafts'], 'Whole-row dispose must invalidate the memo.' );

		// Path 2 - one inner forum draft out of two, row survives.
		$u2 = self::factory()->user->create();
		bp_update_user_meta(
			$u2,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic' => array(
					'data_key'        => 'draft_topic',
					'data'            => array( 'bbp_topic_content' => str_repeat( 'b', 400 ) ),
					'_draft_saved_at' => time(),
				),
				'draft_reply' => array(
					'data_key'        => 'draft_reply',
					'data'            => array( 'bbp_reply_content' => str_repeat( 'c', 400 ) ),
					'_draft_saved_at' => time(),
				),
			)
		);

		$before2 = bb_draft_get_user_meta_sizes( $u2 );
		$bytes2  = $before2['drafts']['bb_user_topic_reply_draft'];

		bb_draft_dispose( $u2, 'bb_user_topic_reply_draft', 'draft_reply' );

		$after2 = bb_draft_get_user_meta_sizes( $u2 );
		$this->assertLessThan( $bytes2, $after2['drafts']['bb_user_topic_reply_draft'], 'Inner-draft dispose must invalidate the memo so the row measures smaller.' );

		// Path 1 - legacy-empty array() row removed wholesale.
		$u3 = self::factory()->user->create();
		add_user_meta( $u3, 'bb_user_topic_reply_draft', array() );

		$before3 = bb_draft_get_user_meta_sizes( $u3 );
		$this->assertArrayHasKey( 'bb_user_topic_reply_draft', $before3['drafts'] );

		bb_draft_dispose( $u3, 'bb_user_topic_reply_draft' );

		$after3 = bb_draft_get_user_meta_sizes( $u3 );
		$this->assertArrayNotHasKey( 'bb_user_topic_reply_draft', $after3['drafts'], 'Legacy-empty row dispose must invalidate the memo.' );
	}

	/**
	 * H1 regression: the all_data merge must re-authorize every sibling key.
	 *
	 * The unload beacon replays whatever the tab still holds, so a sibling entry
	 * stored while the member could still see its forum can arrive long after
	 * that access was revoked. Before the fix the loop checked isset(), sanitized
	 * and capped, but never re-ran the view/publish gate the primary path
	 * enforces - so the stale sibling kept taking writes.
	 *
	 * bbp_user_can_view_forum() is forced through its own filter rather than
	 * built out of bbPress capability state: the assertion is that the merge loop
	 * HONOURS the gate, and forcing the gate's answer keeps the test independent
	 * of how visibility happens to be configured.
	 */
	public function test_all_data_merge_reauthorizes_each_sibling_key() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$readable_forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$unreadable_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$readable_key   = 'draft_discussion_' . $readable_forum;
		$unreadable_key = 'draft_discussion_' . $unreadable_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$readable_key   => array(
					'data_key'        => $readable_key,
					'data'            => array( 'bbp_topic_content' => 'readable original' ),
					'_draft_saved_at' => time() - 60,
				),
				$unreadable_key => array(
					'data_key'        => $unreadable_key,
					'data'            => array( 'bbp_topic_content' => 'SIBLING ORIGINAL' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$this->unreadable_forum_id = $unreadable_forum;
		add_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10, 2 );

		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_json_encode(
			array(
				'data_key'    => $readable_key,
				'object'      => 'topic',
				'post_action' => 'update',
				'data'        => array( 'bbp_topic_content' => 'readable updated' ),
			)
		);
		$_REQUEST['all_data'] = wp_json_encode(
			array(
				$unreadable_key => array( 'bbp_topic_content' => 'SIBLING SMUGGLED UPDATE' ),
			)
		);

		$nonce_key = '_wpnonce_post_topic_reply_draft';

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST[ $nonce_key ] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST            = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		// wp_send_json_*() exits. It only routes through the filterable wp_die()
		// when wp_doing_ajax() is true - otherwise it calls a bare die() that
		// would kill the whole test run - so force that first, then convert the
		// exit into an exception we can swallow.
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10 );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $stored, 'The aggregate row must still exist.' );
		$this->assertSame(
			'SIBLING ORIGINAL',
			$stored[ $unreadable_key ]['data']['bbp_topic_content'],
			'A sibling draft in a forum the member can no longer view must NOT take the smuggled write.'
		);

		// Negative control: the authorized key in the SAME request must still
		// save, or this test would also pass for a handler that rejects
		// everything.
		$this->assertSame(
			'readable updated',
			$stored[ $readable_key ]['data']['bbp_topic_content'],
			'The primary, authorized key must still be written.'
		);
	}

	/**
	 * M13: the sibling re-authorization's PUBLISH-RIGHTS half must be
	 * load-bearing, not merely redundant with the view-forum check.
	 *
	 * The existing merge test denies a sibling only via bbp_user_can_view_forum,
	 * and bb_draft_user_can_save_topic_reply_draft() calls that same view check
	 * internally, so removing EITHER gate alone left the test green. Here the
	 * sibling is a TOPIC in a viewable forum with topic-publishing DENIED, while
	 * the primary is a REPLY with reply-publishing allowed - so only the
	 * publish-rights gate can reject the sibling, and removing the helper call
	 * makes the smuggled update land.
	 */
	public function test_all_data_merge_reauthorizes_publish_rights_per_sibling() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id = self::factory()->post->create(
			array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum_id )
		);

		$primary_key = 'draft_reply_' . $topic_id;    // a reply - publishing allowed
		$sibling_key = 'draft_discussion_' . $forum_id; // a topic - publishing DENIED

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array( 'data_key' => $primary_key, 'data' => array( 'bbp_reply_content' => 'reply original' ), '_draft_saved_at' => time() - 60 ),
				$sibling_key => array( 'data_key' => $sibling_key, 'data' => array( 'bbp_topic_content' => 'SIBLING ORIGINAL' ), '_draft_saved_at' => time() - 60 ),
			)
		);

		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_json_encode(
			array( 'data_key' => $primary_key, 'object' => 'reply', 'post_action' => 'update', 'data' => array( 'bbp_reply_content' => 'reply updated' ) )
		);
		$_REQUEST['all_data'] = wp_json_encode(
			array( $sibling_key => array( 'bbp_topic_content' => 'SIBLING SMUGGLED UPDATE' ) )
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		// Views allowed; topic-publishing denied; reply-publishing allowed.
		add_filter( 'bbp_current_user_can_publish_topics', '__return_false' );
		add_filter( 'bbp_current_user_can_publish_replies', '__return_true' );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();
		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}
		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'bbp_current_user_can_publish_replies', '__return_true' );
		remove_filter( 'bbp_current_user_can_publish_topics', '__return_false' );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'SIBLING ORIGINAL',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'A sibling TOPIC the member may not publish must NOT take the smuggled write - the publish-rights gate must reject it even though the forum is viewable.'
		);
		$this->assertSame(
			'reply updated',
			$stored[ $primary_key ]['data']['bbp_reply_content'],
			'Negative control: the primary reply, which the member may publish, still saves.'
		);
	}

	/**
	 * Deny view access to one specific forum.
	 *
	 * @param bool      $retval   Incoming value.
	 * @param int|array $forum_id Forum ID (bbPress passes the ID, not args).
	 * @return bool
	 */
	public function filter_block_unreadable_forum( $retval, $forum_id = 0 ) {
		// bbp_user_can_view_forum() passes the forum ID itself as the second
		// filter argument, not the parsed args array - verified against the
		// live filter before relying on it.
		if ( is_array( $forum_id ) ) {
			$forum_id = isset( $forum_id['forum_id'] ) ? $forum_id['forum_id'] : 0;
		}

		if ( ! empty( $this->unreadable_forum_id ) && (int) $forum_id === (int) $this->unreadable_forum_id ) {
			return false;
		}

		return $retval;
	}

	/**
	 * Route wp_die() to a thrower so wp_send_json_*() does not end the run.
	 *
	 * @return callable
	 */
	public function filter_draft_die_handler() {
		return array( $this, 'throw_on_draft_die' );
	}

	/**
	 * Turn the handler's exit into a catchable exception.
	 *
	 * @throws Exception Always.
	 * @return void
	 */
	public function throw_on_draft_die() {
		throw new Exception( 'draft-handler-exit' );
	}

	/**
	 * H2 premise guard: kses must strip data-emoji-char but keep alt.
	 *
	 * The draft path now converts emoji images to their unicode character before
	 * storing, and falls back to the image's alt when a draft stored by an older
	 * build carries no data-emoji-char. That fallback is only sound while kses
	 * keeps alt and drops data-emoji-char - the exact asymmetry that caused the
	 * original bug. If a future WP or allowedtags change alters either half, the
	 * fallback silently stops working, so the premise is asserted here.
	 *
	 * This does NOT test the JavaScript: this repository has no configured Jest
	 * harness (package.json references a jest.config.js that does not exist), so
	 * the conversion itself is covered by browser QA, not by a unit test.
	 */
	public function test_kses_strips_emoji_char_attribute_but_keeps_alt() {
		$filtered = bp_activity_filter_kses(
			'hi <img class="emojioneemoji" src="https://example.com/e.png" data-emoji-char="X" alt="X"> there'
		);

		$this->assertStringNotContainsString(
			'data-emoji-char',
			$filtered,
			'If kses ever starts keeping data-emoji-char, the draft conversion is no longer needed - revisit the fix.'
		);
		$this->assertStringContainsString(
			'alt="X"',
			$filtered,
			'The alt fallback the draft conversion relies on must survive kses.'
		);
		$this->assertStringContainsString(
			'emojioneemoji',
			$filtered,
			'The class survives, which is why the publish path cannot re-populate the attribute on its own.'
		);
	}

	/**
	 * Perform a second tab's write from INSIDE the handler's write window.
	 *
	 * The bb_draft_max_size() cap is consulted again after the aggregate row has been
	 * read into a PHP variable, which makes it the honest injection point: the
	 * competing request commits while this one is still holding its copy, which
	 * is exactly what a second browser tab does.
	 *
	 * @param int $size Incoming cap.
	 * @return int
	 */
	public function inject_competing_draft_write( $size ) {
		if ( $this->race_reentrant ) {
			return $size;
		}

		++$this->race_calls;

		// Fire once, and only after the handler has taken its copy of the row.
		if ( $this->race_done || $this->race_calls < 3 ) {
			return $size;
		}

		$this->race_done      = true;
		$this->race_fired_at  = $this->race_calls;
		$this->race_reentrant = true;

		// The competing request is a separate PHP process with its own read.
		wp_cache_delete( $this->race_user_id, 'user_meta' );
		$row = bp_get_user_meta( $this->race_user_id, 'bb_user_topic_reply_draft', true );

		if ( 'discard' === $this->race_mode ) {
			unset( $row[ $this->race_key ] );
		} else {
			$row[ $this->race_key ]['data']['bbp_topic_content'] = 'OTHER TAB UPDATE';
			$row[ $this->race_key ]['_draft_saved_at']           = time();
		}

		bp_update_user_meta( $this->race_user_id, 'bb_user_topic_reply_draft', $row );
		bb_draft_flush_user_meta_sizes( $this->race_user_id );

		$this->race_reentrant = false;

		return $size;
	}

	/**
	 * Seed two inner forum drafts and arm the competing-tab injection.
	 *
	 * @param string $mode 'discard' or 'update'.
	 * @return array Draft keys [ other tab's, this request's ].
	 */
	protected function seed_two_tab_forum_drafts( $mode ) {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$this->race_user_id  = $user_id;
		$this->race_mode     = $mode;
		$this->race_calls    = 0;
		$this->race_done     = false;
		$this->race_fired_at = 0;

		$other_forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$current_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$other_key   = 'draft_discussion_' . $other_forum;
		$current_key = 'draft_discussion_' . $current_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$other_key   => array(
					'data_key'        => $other_key,
					'object'          => 'topic',
					'data'            => array( 'bbp_topic_content' => 'OTHER TAB ORIGINAL' ),
					'_draft_saved_at' => time() - 120,
				),
				$current_key => array(
					'data_key'        => $current_key,
					'object'          => 'topic',
					'data'            => array( 'bbp_topic_content' => 'THIS TAB ORIGINAL' ),
					'_draft_saved_at' => time() - 120,
				),
			)
		);

		$this->race_key = $other_key;

		return array( $other_key, $current_key );
	}

	/**
	 * Drive the save handler for one inner key with the injection armed.
	 *
	 * @param string $data_key Inner draft key to save.
	 * @param string $content  Content to store.
	 */
	protected function drive_draft_save_with_race( $data_key, $content ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_json_encode(
			array(
				'data_key'    => $data_key,
				'object'      => 'topic',
				'post_action' => 'update',
				'data'        => array( 'bbp_topic_content' => $content ),
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		add_filter( 'bb_draft_max_size', array( $this, 'inject_competing_draft_write' ), 10, 1 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'bb_draft_max_size', array( $this, 'inject_competing_draft_write' ), 10 );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		wp_cache_delete( $this->race_user_id, 'user_meta' );

		return bp_get_user_meta( $this->race_user_id, 'bb_user_topic_reply_draft', true );
	}

	/**
	 * A discard in another tab must survive this tab's autosave.
	 *
	 * The handler used to write back the whole row it read at the start of the
	 * request. A second tab discarding a DIFFERENT inner draft inside that
	 * window had its deletion undone - and because the discard had already
	 * released that entry's attachment stamps, the orphan cron then reaped the
	 * media the resurrected draft still referenced (PROD-9621 M2).
	 */
	public function test_concurrent_discard_is_not_resurrected_by_a_sibling_autosave() {
		list( $other_key, $current_key ) = $this->seed_two_tab_forum_drafts( 'discard' );

		$stored = $this->drive_draft_save_with_race( $current_key, 'THIS TAB AUTOSAVE' );

		$this->assertSame( 3, $this->race_fired_at, 'The competing write must land inside the handler, after it read the row, or this test proves nothing.' );
		$this->assertArrayNotHasKey(
			$other_key,
			(array) $stored,
			'A draft discarded by another tab must stay discarded - writing the stale row back resurrects it.'
		);

		// Negative control: this request's own key must still be written, or the
		// test would also pass for a handler that stores nothing at all.
		$this->assertSame(
			'THIS TAB AUTOSAVE',
			$stored[ $current_key ]['data']['bbp_topic_content'],
			'The key this request owns must still be saved.'
		);
	}

	/**
	 * Another tab's autosave must survive this tab's autosave.
	 *
	 * Same stale whole-row write-back as above, in its lost-update form: the
	 * other tab's newer content was silently reverted to what this request had
	 * read minutes earlier (PROD-9621 M2).
	 */
	public function test_concurrent_sibling_autosave_is_not_clobbered() {
		list( $other_key, $current_key ) = $this->seed_two_tab_forum_drafts( 'update' );

		$stored = $this->drive_draft_save_with_race( $current_key, 'THIS TAB AUTOSAVE' );

		$this->assertSame( 3, $this->race_fired_at, 'The competing write must land inside the handler, after it read the row, or this test proves nothing.' );
		$this->assertSame(
			'OTHER TAB UPDATE',
			$stored[ $other_key ]['data']['bbp_topic_content'],
			'A sibling draft another tab just autosaved must not be reverted by this request.'
		);
		$this->assertSame(
			'THIS TAB AUTOSAVE',
			$stored[ $current_key ]['data']['bbp_topic_content'],
			'The key this request owns must still be saved.'
		);
	}
	/**
	 * A cap DECISION must act in the same key space the measurement reports.
	 *
	 * The bb_draft_get_user_meta_sizes() memo reports LOGICAL keys and
	 * bb_draft_enforce_user_budget() feeds those straight to
	 * bb_draft_dispose(), which re-applies bp_get_user_meta_key(). The two
	 * halves therefore have to agree: if the measurement reverted to raw
	 * literals no cap could ever fire on a filtered install, and if dispose
	 * stopped re-filtering it would delete a raw lookalike while the member's
	 * real draft survived over budget. The sweep test covers expiry; this
	 * covers the budget path, which is the half N2's recommendation asked for
	 * and the one that runs on every save (PROD-9621 N2).
	 */
	public function test_budget_eviction_disposes_the_filtered_row_not_a_raw_lookalike() {
		$user_id = self::factory()->user->create();

		// A stray unfiltered lookalike a migration could have left behind. It is
		// not this install's draft key, so nothing may measure or delete it.
		update_user_meta( $user_id, 'draft_group_11', 'STRAY-RAW-ROW' );

		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );

		// Oldest - the eviction candidate.
		bp_update_user_meta(
			$user_id,
			'draft_group_11',
			array(
				'data_key'        => 'draft_group_11',
				'data'            => array( 'content' => str_repeat( 'a', 150 * KB_IN_BYTES ) ),
				'_draft_saved_at' => 100,
			)
		);

		// Newest - must survive.
		bp_update_user_meta(
			$user_id,
			'draft_group_22',
			array(
				'data_key'        => 'draft_group_22',
				'data'            => array( 'content' => str_repeat( 'b', 150 * KB_IN_BYTES ) ),
				'_draft_saved_at' => time(),
			)
		);

		bb_draft_flush_user_meta_sizes( $user_id );

		$sizes = bb_draft_get_user_meta_sizes( $user_id );

		// Premise: both filtered rows are measured, and the raw lookalike is not.
		$this->assertArrayHasKey( 'draft_group_11', $sizes['drafts'] );
		$this->assertArrayHasKey( 'draft_group_22', $sizes['drafts'] );

		// A third draft pushes the member past bb_draft_user_total_max_size().
		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 90 * KB_IN_BYTES );

		$evicted_row  = bp_get_user_meta( $user_id, 'draft_group_11', true );
		$survivor_row = bp_get_user_meta( $user_id, 'draft_group_22', true );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_prefix_user_meta_key' ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		$stray = get_user_meta( $user_id, 'draft_group_11', true );

		$this->assertTrue( $result['allowed'], 'The save is under the total meta budget and must be allowed.' );
		$this->assertContains(
			'draft_group_11',
			$result['evicted'],
			'The oldest draft must be reported evicted under its LOGICAL key - that is what the client drops from localStorage.'
		);
		$this->assertSame( '', $evicted_row, 'The evicted draft must really be gone from the row the writers use.' );
		$this->assertNotEmpty( $survivor_row, 'The newer draft must survive - evicting it is the wrong-order bug.' );
		$this->assertSame( 'STRAY-RAW-ROW', $stray, 'An unfiltered lookalike is not ours on this install and must be left alone.' );
	}

	/**
	 * The non-base64 strip must not eat a member's prose.
	 *
	 * That rule's payload class has to allow ordinary text, so before it was
	 * anchored to attribute context a plain-text mention of a data: URI deleted
	 * everything up to the next quote or `>` - and in prose containing neither,
	 * to the end of the draft. A member writing a forum post ABOUT data URIs
	 * silently lost the rest of it on autosave, and the loss became permanent
	 * once they restored that draft and published (PROD-9621).
	 *
	 * The base64 rule above it is deliberately NOT anchored: its payload class
	 * is `[A-Za-z0-9+/=]`, which cannot run past a space, and it is the load
	 * bearing protection against the pasted megabyte screenshot that opened
	 * this ticket - narrowing it to attribute values would stop it seeing a
	 * `url(data:…)` inside a style attribute.
	 */
	public function test_strip_data_urls_does_not_eat_surrounding_prose() {
		$untouched = array(
			'prose'         => 'You can inline an image with data:image/svg+xml, and the browser renders it. Here is the rest of the post.',
			'apostrophe'    => 'Try data:text/plain, and you will see it works. It\'s the simplest example.',
			'inline code'   => "Paste this:\n`data:application/json,{\"a\":1}`\nEverything below should survive.",
			'markup around' => '<a href="/x">link</a> then data:image/gif,R0lGOD in prose, then <b>bold</b> and more.',
		);

		foreach ( $untouched as $label => $input ) {
			$this->assertSame(
				$input,
				bb_draft_strip_data_urls( $input ),
				sprintf( 'A data: URI outside an attribute is prose, not a payload - "%s" must come back byte-identical.', $label )
			);
		}

		// And every real attribute shape must still be stripped, including the
		// two the old single pattern happened to cover and the unquoted one it
		// stopped short on.
		$stripped = array(
			'double quoted' => 'a <img src="data:image/svg+xml,<svg onload=alert(1)/>"> b',
			'single quoted' => "a <img src='data:image/svg+xml;utf8,%3Csvg%3E'> b",
			'unquoted'      => 'a <img src=data:image/gif,R0lGOD> b',
		);

		foreach ( $stripped as $label => $input ) {
			$out = bb_draft_strip_data_urls( $input );

			$this->assertStringNotContainsString( 'data:', $out, sprintf( 'The %s attribute payload must be stripped.', $label ) );
			$this->assertStringNotContainsString( 'R0lGOD', $out, sprintf( 'The %s attribute payload must be stripped.', $label ) );
		}

		// A quoted payload containing `>` (every inline SVG) must run to the
		// closing quote, not stop at the first angle bracket and leave a tail.
		$svg = '<img src="data:image/svg+xml,<svg><rect/></svg>" alt="x">';
		$this->assertStringNotContainsString( 'rect', bb_draft_strip_data_urls( $svg ), 'The payload must run to the attribute delimiter, not to the first `>`.' );
	}

	/**
	 * Run the forum draft save handler and return its decoded JSON response.
	 *
	 * @param string $data_key Inner draft key.
	 * @param array  $data     Draft data payload.
	 * @param bool   $beacon   Whether to flag the request as a page-unload beacon.
	 * @return array|null Decoded response.
	 */
	protected function drive_forum_draft_save_response( $data_key, $data, $beacon = false ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'update',
					'data'        => $data,
				)
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		if ( $beacon ) {
			$_POST['bb_draft_beacon'] = '1';
		}
		$_REQUEST = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}

		$output = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$_POST    = array();
		$_REQUEST = array();

		return json_decode( $output, true );
	}

	/**
	 * A forum save that trims an older draft out of the row hands it back.
	 *
	 * Eviction is only safe if the browser keeps a copy, and after the composer
	 * closes the server copy is often the only one. The trimmed entry must come
	 * back in `evicted_drafts`, and its file must stay protected because the
	 * handed-back draft still references it. A beacon save cannot receive that
	 * hand-back, so the same save sent as a beacon is refused instead.
	 */
	public function test_forum_row_trim_hands_back_the_evicted_draft() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_old = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$forum_new = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$old_key   = 'draft_discussion_' . $forum_old;
		$new_key   = 'draft_discussion_' . $forum_new;
		$att       = $this->make_draft_attachment( $user_id );
		update_post_meta( $att, 'bb_media_draft', 1 );

		$old_entry = array(
			'data_key'        => $old_key,
			'object'          => 'topic',
			'data'            => array(
				'bbp_topic_content' => str_repeat( 'o', 60 * KB_IN_BYTES ),
				'bbp_media'         => wp_json_encode( array( array( 'id' => $att ) ) ),
			),
			'_draft_saved_at' => 100,
		);
		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', wp_slash( array( $old_key => $old_entry ) ) );

		$new_data = array( 'bbp_topic_content' => str_repeat( 'n', 60 * KB_IN_BYTES ) );

		// One 100 KB budget: the two 60 KB drafts cannot share the row.
		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );

		// Beacon first: nothing may be trimmed, and the save is refused.
		$beacon = $this->drive_forum_draft_save_response( $new_key, $new_data, true );
		$row    = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertFalse( $beacon['success'], 'A beacon save that needs a trim must be refused.' );
		$this->assertArrayHasKey( $old_key, $row, 'A refused beacon save must not trim the older draft.' );
		$this->assertArrayNotHasKey( $new_key, $row );

		// The same save over a normal request trims and hands back.
		$saved = $this->drive_forum_draft_save_response( $new_key, $new_data );
		$row   = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertTrue( $saved['success'], 'Premise: the normal save is accepted.' );
		$this->assertContains( 'bb_user_topic_reply_draft:' . $old_key, $saved['data']['evicted_draft_keys'] );
		$this->assertArrayNotHasKey( $old_key, $row, 'Premise: the older draft was trimmed out of the row.' );
		$this->assertSame(
			$old_entry['data']['bbp_topic_content'],
			$saved['data']['evicted_drafts'][ 'bb_user_topic_reply_draft:' . $old_key ]['data']['bbp_topic_content'],
			'The trimmed draft must be handed back so the browser keeps it.'
		);
		$this->assertSame( '1', (string) get_post_meta( $att, 'bb_media_draft', true ), 'The handed-back draft still references its file, so the stamp is kept.' );

		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );
	}

	/**
	 * A draft refused by a size cap must still protect the member's uploads.
	 *
	 * `bb_media_draft` is what stops `bp_media_delete_orphaned_attachments()`
	 * hard-deleting a freshly uploaded file six hours later. Applying it only
	 * after every cap accepted meant a member who wrote a long post and then
	 * attached a photo had that photo deleted out from under them: the autosave
	 * was refused for size, the stamp never ran, and the cron reaped the file
	 * while it was still sitting in their composer. The release base stamped
	 * inline and unconditionally; the deferral traded a bounded leak for real
	 * data loss (PROD-9621 BLOCKER-1).
	 *
	 * Browser-verified on bbtesting.com as member5: photo uploaded against a
	 * 156 KB draft, autosave refused with "Your draft is too large to save",
	 * attachment left with no stamp and matching the cron's own predicate.
	 */
	public function test_size_capped_save_still_protects_uploaded_attachments() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$key   = 'draft_discussion_' . $forum;

		$mine     = $this->make_draft_attachment( $user_id );
		$somebody = $this->make_draft_attachment( self::factory()->user->create() );

		$rejected = '';
		$cb       = function ( $uid, $k, $size, $reason ) use ( &$rejected ) {
			$rejected = $reason;
		};
		add_action( 'bb_draft_cap_rejected', $cb, 10, 4 );

		$this->drive_forum_draft_save(
			$key,
			array(
				// Over the 100 KB per-draft cap, which refuses before the
				// attachment normalisation loops are ever reached.
				'bbp_topic_content' => str_repeat( 'x', 150 * KB_IN_BYTES ),
				'bbp_media'         => wp_json_encode( array( array( 'id' => $mine ), array( 'id' => $somebody ) ) ),
			)
		);

		remove_action( 'bb_draft_cap_rejected', $cb, 10 );

		// Premise: the cap really did refuse. Without this the test would pass
		// for a build that simply accepted the oversized draft.
		$this->assertSame( 'per_draft', $rejected, 'The oversized draft must still be refused - the fix must not weaken the cap.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $mine, 'bb_media_draft', true ),
			'A refused save must still protect the uploads it carried, or the orphan cron deletes the member files.'
		);

		$this->assertSame(
			'',
			(string) get_post_meta( $somebody, 'bb_media_draft', true ),
			'Protection is per owner - a crafted payload must not stamp another member attachment.'
		);
	}

	/**
	 * An attachment in the state a fresh composer upload leaves behind.
	 *
	 * @param int $owner_id Owner user ID.
	 * @return int Attachment ID.
	 */
	protected function make_draft_attachment( $owner_id ) {
		$attachment_id = self::factory()->post->create(
			array(
				'post_type'   => 'attachment',
				'post_author' => $owner_id,
				'post_status' => 'inherit',
			)
		);

		update_post_meta( $attachment_id, 'bp_media_saved', '0' );

		return $attachment_id;
	}

	/**
	 * Drive the forum draft save handler with one payload.
	 *
	 * @param string $data_key Inner draft key.
	 * @param array  $data     Draft data payload.
	 * @return void
	 */
	protected function drive_forum_draft_save( $data_key, $data ) {
		$_POST    = array();
		$_REQUEST = array();

		// wp_slash() because the handler stripslashes() before decoding, exactly
		// as WordPress hands it a real request.
		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'update',
					'data'        => $data,
				)
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * Budget eviction must credit the element key, not just the entry.
	 *
	 * A serialized row carries every element's KEY as well as its value, so
	 * evicting an inner draft frees the entry plus its key. Counting only the
	 * entry under-credits each eviction, the running total stays above the
	 * truth, and the oldest-first loop keeps going - destroying drafts it did
	 * not need to. This is the same undercount `f643e4d0c8` fixed in
	 * `bb_forums_trim_draft_row()`; the budget is that loop's sibling and was
	 * left behind (PROD-9621).
	 *
	 * The shortfall is dialled through `$new_size` so it lands in the window
	 * where exactly one element key decides whether a third draft dies: two
	 * evictions are enough when the key bytes are counted, three when they are
	 * not. An assertion on the formula alone would stay green with the fix
	 * reverted, which is why this drives the real function instead.
	 */
	public function test_budget_eviction_counts_the_element_key_bytes() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		// Keys of identical length so every element costs the same.
		$keys = array( 'draft_discussion_1001', 'draft_discussion_1002', 'draft_discussion_1003', 'draft_discussion_1004' );
		$row  = array();
		$age  = 100;

		foreach ( $keys as $key ) {
			$row[ $key ] = array(
				'data_key'        => $key,
				'data'            => array( 'bbp_topic_content' => str_repeat( 'q', 64 ) ),
				'_draft_saved_at' => $age++,
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', $row );
		bb_draft_flush_user_meta_sizes( $user_id );

		$entry_bytes = strlen( maybe_serialize( $row[ $keys[0] ] ) );
		$key_bytes   = bb_draft_serialized_key_bytes( $keys[0] );

		$this->assertGreaterThan( 0, $key_bytes, 'Premise: an element key costs bytes, or there is nothing to account for.' );

		$sizes     = bb_draft_get_user_meta_sizes( $user_id );
		$row_bytes = (int) $sizes['drafts']['bb_user_topic_reply_draft'];
		$total_cap = bb_draft_user_total_max_size();

		// Land the shortfall strictly between "two entries" and "two entries
		// plus their two keys", so the key term alone decides the outcome.
		$shortfall = ( 2 * $entry_bytes ) + $key_bytes;
		$new_size  = $total_cap - $row_bytes + $shortfall;

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', $new_size );

		$this->assertTrue( $result['allowed'], 'Premise: the save is under the total meta budget.' );
		$this->assertCount(
			2,
			$result['evicted'],
			'Two evictions free the shortfall once each element key is credited; counting only the entry evicts a third draft that did not have to die.'
		);

		// And the survivors must be the NEWEST two, not an arbitrary pair.
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayNotHasKey( $keys[0], $stored, 'Oldest first.' );
		$this->assertArrayNotHasKey( $keys[1], $stored, 'Oldest first.' );
		$this->assertArrayHasKey( $keys[2], $stored, 'The newer drafts must survive.' );
		$this->assertArrayHasKey( $keys[3], $stored, 'The newer drafts must survive.' );
	}

	/**
	 * An attachment carried only by an all_data sibling must be protected.
	 *
	 * The three per-type normalisation loops that stamp `bb_media_draft` only
	 * ever see the PRIMARY draft entry. The sibling merge replaces a stored
	 * entry's whole `data` with client JSON and ran none of them, so a file
	 * referenced solely by a sibling reached storage unstamped and
	 * bp_media_delete_orphaned_attachments() hard-deleted it while the member
	 * was still drafting with it.
	 *
	 * Reachable on the shipped BuddyBoss theme: one shared reply modal serves
	 * every reply target on the page, and reopening it re-runs the key setup on
	 * the same instance, so `all_draft_data` accumulates several inner keys and
	 * the unload beacon replays them together (browser-verified, PROD-9621).
	 *
	 * The foreign attachment is the control that keeps the stamping honest: the
	 * list is client JSON, so ownership must still be checked per ID.
	 */
	public function test_all_data_sibling_attachments_are_orphan_protected() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		$mine     = $this->make_draft_attachment( $user_id );
		$somebody = $this->make_draft_attachment( self::factory()->user->create() );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array( 'bbp_topic_content' => 'primary original' ),
					'_draft_saved_at' => time() - 60,
				),
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array( 'bbp_topic_content' => 'sibling original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			// The primary carries NO attachment, so anything stamped here can
			// only have come from the sibling path.
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				$sibling_key => array(
					'bbp_topic_content' => 'sibling updated',
					'bbp_media'         => wp_json_encode( array( array( 'id' => $mine ), array( 'id' => $somebody ) ) ),
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: the sibling really was merged. Without this the test would
		// also pass for a handler that silently dropped every sibling.
		$this->assertSame(
			'sibling updated',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'The sibling merge must have happened, or this test proves nothing about it.'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $mine, 'bb_media_draft', true ),
			'An attachment stored by the sibling merge must be orphan-protected, or the cron deletes a file the stored draft references.'
		);

		$this->assertSame(
			'',
			(string) get_post_meta( $somebody, 'bb_media_draft', true ),
			'Sibling stamping is per owner - a crafted all_data payload must not stamp another member attachment.'
		);
	}

	/**
	 * The all_data sibling merge must not STORE attachment ids the member does
	 * not own.
	 *
	 * The primary entry drops un-owned ids from bbp_media/document/video before
	 * the row write. The sibling merge consulted ownership only to decide what
	 * to stamp, and stored the client list verbatim, so a crafted all_data
	 * payload put another member's attachment id - or a fabricated one - into
	 * this member's row. The stored row is what the global reference scan
	 * reads, and bb_draft_collect_attachment_ids() applies no ownership filter,
	 * so the foreign id pinned that member's stamp against the orphan-stamp
	 * sweep for as long as the poisoned draft lived (the L6 pin, reopened
	 * through this shape's own sibling write path), and fed the
	 * pending-reference ledger whose overflow makes the sweep abstain
	 * network-wide. Browser-verified on PROD-9621: sibling stored
	 * [own, foreign, fabricated] verbatim while the primary path stored [].
	 */
	public function test_all_data_sibling_merge_drops_attachment_ids_the_member_does_not_own() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		$mine       = $this->make_draft_attachment( $user_id );
		$somebody   = $this->make_draft_attachment( self::factory()->user->create() );
		$fabricated = 999901;

		$this->assertNull( get_post( $fabricated ), 'Premise: the fabricated id must not exist.' );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array( 'bbp_topic_content' => 'primary original' ),
					'_draft_saved_at' => time() - 60,
				),
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array( 'bbp_topic_content' => 'sibling original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				$sibling_key => array(
					'bbp_topic_content' => 'sibling updated',
					'bbp_media'         => wp_json_encode( array( array( 'id' => $mine ), array( 'id' => $somebody ), array( 'id' => $fabricated ) ) ),
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: the sibling really was merged.
		$this->assertSame( 'sibling updated', $stored[ $sibling_key ]['data']['bbp_topic_content'], 'The sibling merge must have happened, or this test proves nothing about it.' );

		$stored_media = $stored[ $sibling_key ]['data']['bbp_media'];

		$this->assertIsString( $stored_media, 'The forum draft attachment list must keep its JSON-string transport shape.' );
		$this->assertSame(
			array( $mine ),
			array_map( 'intval', wp_list_pluck( json_decode( $stored_media, true ), 'id' ) ),
			'A sibling merge must store only the attachment ids the member owns - a foreign or fabricated id must never reach the row.'
		);

		// The consequence the filter exists for: the stored row must not pin
		// another member's stamp against the orphan-stamp sweep.
		$this->assertSame(
			array( $mine ),
			array_map( 'intval', bb_draft_collect_attachment_ids( $stored[ $sibling_key ] ) ),
			'The reference scan reads the stored row unfiltered, so a foreign id stored here would pin another member attachment for ever.'
		);

		// Negative control: the owned attachment still went through and is
		// protected, so the filter is not simply dropping everything.
		$this->assertSame( '1', (string) get_post_meta( $mine, 'bb_media_draft', true ), 'The member own attachment must still be stored and stamped.' );
	}

	/**
	 * Cap the per-type attachment count on the sibling-merge path.
	 *
	 * The primary draft entry refuses a save whose media/document/video list
	 * exceeds bb_draft_max_attachments_per_type(). The sibling-merge path gated
	 * only on the merged entry's total serialized byte size, and a minimal
	 * {"id":N} reference is ~15-20 bytes, so a single sibling could carry
	 * thousands of IDs under the byte cap and force one uncached get_post() per
	 * ID in the ownership loop - a self-inflicted DoS / cap bypass. An over-cap
	 * sibling must be skipped (its stored copy kept), exactly like the byte-cap
	 * branch, while a within-cap sibling in the same request still merges.
	 */
	public function test_sibling_merge_is_bounded_by_the_per_type_attachment_cap() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		// Small cap keeps the payload tiny; the production default is 50.
		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'return_three' ) );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$over_forum    = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$under_forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$over_key    = 'draft_discussion_' . $over_forum;
		$under_key   = 'draft_discussion_' . $under_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array( 'data_key' => $primary_key, 'data' => array( 'bbp_topic_content' => 'primary original' ), '_draft_saved_at' => time() - 60 ),
				$over_key    => array( 'data_key' => $over_key, 'data' => array( 'bbp_topic_content' => 'over original' ), '_draft_saved_at' => time() - 60 ),
				$under_key   => array( 'data_key' => $under_key, 'data' => array( 'bbp_topic_content' => 'under original' ), '_draft_saved_at' => time() - 60 ),
			)
		);

		// Four media refs > cap of three: fits well under the byte cap, so only
		// the count cap can stop it.
		$over_media = wp_json_encode( array(
			array( 'id' => 900001 ),
			array( 'id' => 900002 ),
			array( 'id' => 900003 ),
			array( 'id' => 900004 ),
		) );

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				$over_key  => array( 'bbp_topic_content' => 'over OVERSIZED', 'bbp_media' => $over_media ),
				$under_key => array( 'bbp_topic_content' => 'under updated', 'bbp_media' => wp_json_encode( array( array( 'id' => 900005 ) ) ) ),
			)
		);

		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'return_three' ) );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'over original',
			$stored[ $over_key ]['data']['bbp_topic_content'],
			'A sibling whose attachment count exceeds the per-type cap must be skipped, keeping its stored copy.'
		);

		// Control: a within-cap sibling in the SAME request still merges, so the
		// cap is selective, not a blanket drop of every sibling.
		$this->assertSame(
			'under updated',
			$stored[ $under_key ]['data']['bbp_topic_content'],
			'A within-cap sibling must still merge, or the cap is dropping legal drafts.'
		);
	}

	public function return_three() {
		return 3;
	}

	/**
	 * @return int
	 */
	public function return_800() {
		return 800;
	}

	/**
	 * A merged sibling that the budget trim then EVICTS must not have its
	 * attachment re-stamped. The sibling merge pushes the sibling's attachment
	 * IDs into $stamp_attachment_ids, and the aggregate-row trim can evict that
	 * sibling (its stored _draft_saved_at is old - the merge does not refresh it
	 * on a content-only change - so it sorts oldest, and only the primary key is
	 * protected). The eviction-release loop correctly drops the evicted sibling's
	 * stamp; the unconditional re-stamp loop then re-applied it, permanently
	 * protecting a file nothing stored references. Reachable by ordinary heavy
	 * forum users hitting their draft budget.
	 */
	public function test_evicted_sibling_attachment_is_not_re_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		// Referenced ONLY by the sibling, so once it is evicted nothing stored
		// points at the attachment and its stamp must stay released.
		$orphaned = $this->make_stamped_unsaved_attachment( $user_id );

		// Small caps so the two-entry aggregate row exceeds the budget and the
		// trim must evict the unprotected sibling (the primary key is protected).
		add_filter( 'bb_draft_max_size', array( $this, 'return_800' ) );
		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_800' ) );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array( 'data_key' => $primary_key, '_draft_saved_at' => time(), 'data' => array( 'bbp_topic_content' => str_repeat( 'p', 350 ) ) ),
				$sibling_key => array( 'data_key' => $sibling_key, '_draft_saved_at' => 100, 'data' => array( 'bbp_topic_content' => str_repeat( 's', 300 ), 'bbp_media' => wp_json_encode( array( array( 'id' => $orphaned ) ) ) ) ),
			)
		);

		// The beacon replays the sibling with changed content (so it merges and
		// its attachment is pushed into the re-stamp set); the budget trim then
		// evicts it.
		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => str_repeat( 'p', 350 ) . ' updated' ),
			array(
				$sibling_key => array( 'bbp_topic_content' => str_repeat( 's', 300 ) . ' changed', 'bbp_media' => wp_json_encode( array( array( 'id' => $orphaned ) ) ) ),
			)
		);

		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_800' ) );
		remove_filter( 'bb_draft_max_size', array( $this, 'return_800' ) );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: the sibling really was evicted by the trim, or the test proves
		// nothing about the eviction path.
		$this->assertArrayNotHasKey(
			$sibling_key,
			is_array( $stored ) ? $stored : array(),
			'Premise: the budget trim must have evicted the sibling.'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $orphaned, 'bb_media_draft', true ),
			'An evicted sibling is handed back to the browser and still references its file, so the stamp stays until the orphan-stamp sweep (PROD-9621 V10).'
		);
	}

	/**
	 * An authorization failure on the PRIMARY entry must not kill the whole
	 * request before the sibling merge - the exact GH1 data-loss class, reached
	 * via the auth path instead of the cap path. The unload beacon replays every
	 * key the tab holds, so a member who has just lost access to the primary's
	 * forum (removed from a group, forum made private) can still be carrying a
	 * genuine, independently-authorized update to a sibling draft in a forum
	 * they CAN still see. The auth gate used to wp_send_json_error() outright,
	 * discarding that sibling's last save; it now records the rejection and falls
	 * through to the sibling merge like the cap rejections do.
	 */
	public function test_auth_rejected_primary_still_saves_a_valid_sibling() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$sibling_key => array( 'data_key' => $sibling_key, '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_topic_content' => 'sibling original' ) ),
			)
		);

		// The member can no longer view the PRIMARY's forum, but the sibling's is
		// still readable.
		$this->unreadable_forum_id = $primary_forum;
		add_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10, 2 );

		// One unload beacon: an unauthorized primary + a valid sibling update.
		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary that can no longer be saved' ),
			array(
				$sibling_key => array( 'bbp_topic_content' => 'sibling UPDATED' ),
			)
		);

		remove_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10 );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'sibling UPDATED',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'An auth-rejected primary must not kill the request before the sibling merge - the sibling update must persist (GH1 via the auth path).'
		);

		$this->assertArrayNotHasKey(
			$primary_key,
			$stored,
			'The unauthorized primary entry must not be written.'
		);
	}

	/**
	 * When a sibling draft's attachment list shrinks, the dropped attachment's
	 * bb_media_draft stamp must be released - the same set difference the primary
	 * entry gets. The sibling merge re-stamped what it KEEPS but never released
	 * what it stopped referencing, so a photo removed from a sibling reply kept
	 * its stamp for ever, protected from the orphan cron by a draft that no
	 * longer points at it. An attachment another surviving entry still holds
	 * must be kept.
	 */
	public function test_sibling_merge_releases_a_dropped_attachment_stamp() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		$dropped = $this->make_stamped_unsaved_attachment( $user_id ); // sibling-only, removed this request
		$kept    = $this->make_stamped_unsaved_attachment( $user_id ); // referenced by the primary, must survive

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array( 'data_key' => $primary_key, '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_topic_content' => 'p', 'bbp_media' => wp_json_encode( array( array( 'id' => $kept ) ) ) ) ),
				$sibling_key => array( 'data_key' => $sibling_key, '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_topic_content' => 's', 'bbp_media' => wp_json_encode( array( array( 'id' => $dropped ), array( 'id' => $kept ) ) ) ) ),
			)
		);

		// The sibling now references only $kept - it drops $dropped.
		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'p updated', 'bbp_media' => wp_json_encode( array( array( 'id' => $kept ) ) ) ),
			array(
				$sibling_key => array( 'bbp_topic_content' => 's updated', 'bbp_media' => wp_json_encode( array( array( 'id' => $kept ) ) ) ),
			)
		);

		// Premise: the sibling really was merged (else the test proves nothing).
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertSame( 's updated', $stored[ $sibling_key ]['data']['bbp_topic_content'], 'The sibling merge must have happened.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $dropped, 'bb_media_draft', true ),
			'A replace keeps the stamp of an attachment the sibling dropped: another tab may still hold it. The orphan-stamp sweep releases it after retention (PROD-9621 V04).'
		);
		$this->assertSame(
			'1',
			(string) get_post_meta( $kept, 'bb_media_draft', true ),
			'An attachment another surviving entry still references must keep its stamp.'
		);
	}

	/**
	 * L11: a sibling rejected by a cap must still have its fresh uploads protected
	 * up-front, exactly as the primary entry is (BLOCKER-1). The sibling merge
	 * stamped its attachments only AFTER the caps, each of which `continue`s past
	 * the stamping loop - so a file referenced only by a freshly-uploaded, over-cap
	 * sibling reached no storage AND was never stamped, and the orphan cron
	 * hard-deleted it while the member was still drafting with it.
	 *
	 * Mutation check: remove the bb_draft_protect_payload_attachments() call added
	 * to the sibling merge and this goes red - the fresh attachment is unstamped.
	 */
	public function test_over_cap_sibling_still_protects_its_fresh_attachment() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		// A fresh upload the member just added to the sibling - owned, not stamped.
		$fresh = $this->make_draft_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array( 'data_key' => $primary_key, '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_topic_content' => 'p' ) ),
				$sibling_key => array( 'data_key' => $sibling_key, '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_topic_content' => 's' ) ),
			)
		);

		// The sibling update carries the fresh attachment AND content over the byte
		// cap, so the merge rejects it - after the up-front protection has run.
		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'p updated' ),
			array(
				$sibling_key => array(
					'bbp_topic_content' => str_repeat( 'x', bb_draft_max_size() + 100 ),
					'bbp_media'         => wp_json_encode( array( array( 'id' => $fresh ) ) ),
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: the over-cap sibling update really was rejected (small copy kept).
		$this->assertSame(
			's',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'Premise: the over-byte-cap sibling update must be rejected, keeping the stored copy.'
		);

		// The fix: its fresh upload was stamped BEFORE the cap, so the orphan cron
		// cannot hard-delete a file the member is still drafting with (L11).
		$this->assertSame(
			'1',
			(string) get_post_meta( $fresh, 'bb_media_draft', true ),
			'A fresh attachment on an over-cap sibling must be protected up-front (L11, BLOCKER-1 parity).'
		);
	}

	/**
	 * L11: the activity discard's delete_media branch hard-deletes attachments
	 * (wp_delete_attachment, permanent). It must NOT delete one a DIFFERENT stored
	 * draft row still references - ownership alone is not enough. Completes the
	 * cross-row retain pattern every stamp-release path already applies.
	 *
	 * Mutation check: drop the ! in_array( ..., $discard_retained_ids ) guard and
	 * this goes red - the shared attachment is permanently deleted.
	 */
	public function test_discard_delete_media_spares_a_cross_row_referenced_attachment() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$shared = $this->make_draft_attachment( $user_id );

		// draft_user (about to be discarded with delete_media) and draft_group_5
		// both reference $shared; the latter must survive.
		bp_update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data_key' => 'draft_group_5', 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->drive_activity_draft_raw(
			array(
				'data_key'     => 'draft_user',
				'object'       => 'user',
				'post_action'  => 'delete',
				'delete_media' => 'true',
			)
		);

		$this->assertInstanceOf(
			'WP_Post',
			get_post( $shared ),
			'delete_media must not hard-delete an attachment another draft row still references (L11).'
		);
	}

	/**
	 * Replacing one inner draft must not unstamp a sibling's attachment.
	 *
	 * `bb_draft_release_replaced_attachments()` computed "still held" from the
	 * entry that REPLACED this one and nothing else. The aggregated forum row
	 * keeps every inner topic/reply draft together, and the shared reply modal
	 * carries its content across reply targets, so one attachment is routinely
	 * referenced by several inner drafts at once. Replacing one of them then
	 * released a file a sibling inner draft still pointed at, and the
	 * orphan-cleanup crons hard-deleted it - the precise outcome the function's
	 * own docblock promises it prevents. Browser-verified: all three stamps
	 * disappeared while a sibling draft still referenced all three files.
	 *
	 * `$only_here` is the negative control. Without it this test would stay
	 * green for a build that simply stopped releasing anything at all, which
	 * would leak orphan protection for ever instead of over-releasing it.
	 */
	public function test_replacing_an_inner_draft_keeps_a_sibling_attachment_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		$shared    = $this->make_draft_attachment( $user_id );
		$only_here = $this->make_draft_attachment( $user_id );

		// Both start protected, exactly as a previous save would have left them.
		update_post_meta( $shared, 'bb_media_draft', 1 );
		update_post_meta( $only_here, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array(
						'bbp_topic_content' => 'primary original',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ), array( 'id' => $only_here ) ) ),
					),
					'_draft_saved_at' => time() - 60,
				),
				// The sibling still references the shared attachment.
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array(
						'bbp_topic_content' => 'sibling original',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ) ) ),
					),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		// The member replaces the primary draft with content holding no
		// attachments at all.
		$this->drive_forum_draft_save(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated, attachments dropped' )
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment another inner draft of the same row still references must keep its orphan protection.'
		);

		// Negative control: an attachment nothing references any more must
		// still be released, or the fix has simply disabled releasing.
		$this->assertSame(
			'1',
			(string) get_post_meta( $only_here, 'bb_media_draft', true ),
			'A replace keeps the stamp of an attachment nothing else references; the orphan-stamp sweep releases it after retention (PROD-9621 V04).'
		);
	}

	/**
	 * Disposing one inner draft must not unstamp a sibling's attachment.
	 *
	 * `bb_draft_dispose()` is the shared removal path - the member's own
	 * "Discard Draft", budget eviction and the expiry sweep all reach it - and
	 * when it drops a single inner key it released that entry's attachments
	 * outright. The rest of the aggregated row survives, and the shared reply
	 * modal carries content across reply targets, so a surviving sibling was
	 * routinely still referencing the released file; the orphan-cleanup crons
	 * then hard-deleted it.
	 *
	 * Browser-verified: discarding one reply draft dropped all three
	 * `bb_media_draft` stamps while the other reply draft still referenced all
	 * three files. `bb_draft_heal_forum_row()` and the forum handler's eviction
	 * branch already got this exclusion right; these were the outliers
	 * (PROD-9621).
	 *
	 * `$only_here` is the negative control: without it the test would stay
	 * green for a build that stopped releasing anything at all, leaking orphan
	 * protection for ever instead of over-releasing it.
	 */
	public function test_disposing_one_inner_draft_keeps_a_sibling_attachment_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$doomed_key  = 'draft_reply_4001';
		$sibling_key = 'draft_reply_4002';

		$shared    = $this->make_draft_attachment( $user_id );
		$only_here = $this->make_draft_attachment( $user_id );

		update_post_meta( $shared, 'bb_media_draft', 1 );
		update_post_meta( $only_here, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$doomed_key  => array(
					'data_key'        => $doomed_key,
					'data'            => array(
						'bbp_reply_content' => 'the draft being discarded',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ), array( 'id' => $only_here ) ) ),
					),
					'_draft_saved_at' => time() - 60,
				),
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array(
						'bbp_reply_content' => 'the draft that stays',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ) ) ),
					),
					'_draft_saved_at' => time() - 30,
				),
			)
		);

		$this->assertTrue(
			bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', $doomed_key ),
			'Premise: the dispose must actually have removed the inner draft.'
		);

		// Premise: the sibling really did survive the removal.
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayHasKey( $sibling_key, $stored, 'The sibling inner draft must survive.' );
		$this->assertArrayNotHasKey( $doomed_key, $stored, 'The disposed inner draft must be gone.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment the surviving sibling still references must keep its orphan protection.'
		);

		// Negative control: nothing references this one any more.
		$this->assertSame(
			'',
			(string) get_post_meta( $only_here, 'bb_media_draft', true ),
			'An attachment no stored draft references any more must still be released.'
		);
	}

	/**
	 * Drive the forum draft save handler with a primary entry and siblings.
	 *
	 * Mirrors drive_forum_draft_save() but also sends the `all_data` map the
	 * unload beacon replays.
	 *
	 * @param string $data_key Primary inner draft key.
	 * @param array  $data     Primary draft data payload.
	 * @param array  $all_data Sibling map, keyed by inner draft key.
	 * @return void
	 */
	protected function drive_forum_draft_save_with_siblings( $data_key, $data, $all_data ) {
		$_POST    = array();
		$_REQUEST = array();

		// wp_slash() because the handler stripslashes() before decoding, exactly
		// as WordPress hands it a real request.
		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'update',
					'data'        => $data,
				)
			)
		);

		$_REQUEST['all_data'] = wp_slash( wp_json_encode( $all_data ) );

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * The upgrade one-shot must shed the poster before it deletes the draft.
	 *
	 * A one-draft-per-row key has nothing to evict inside the row, so the
	 * healing pass had exactly one move: delete it. `js_preview` is a
	 * canvas.toDataURL() poster frame that nothing depends on surviving a
	 * round trip, and on a legacy row it is routinely almost the whole
	 * payload - measured at 99.8% of a 150 KB row, dropping to 260 bytes once
	 * shed. So the pass destroyed the member's unpublished text to reclaim
	 * space the poster alone was using, at upgrade time, with no notice
	 * (PROD-9621 Q6).
	 *
	 * The shedding that already existed was client-side only (`beb5d52a45`),
	 * which can never reach a row that is already in the database - and
	 * legacy rows are the entire population this one-shot exists to heal.
	 *
	 * Asserts on the CONTENT, not just the row's presence: a build that kept
	 * the row but dropped the text would otherwise pass.
	 */
	public function test_oneshot_sheds_the_poster_instead_of_destroying_the_draft() {
		$user_id = self::factory()->user->create();
		$text    = 'IMPORTANT MEMBER TEXT the member has not published yet.';

		$entry = array(
			'object'          => 'user',
			'data_key'        => 'draft_user',
			'data'            => array(
				'content' => $text,
				'video'   => array(
					array(
						'id'         => 0,
						'name'       => 'clip.mp4',
						'js_preview' => 'data:image/png;base64,' . str_repeat( 'A', 150000 ),
					),
				),
			),
			'_draft_saved_at' => time() - 3600,
		);

		bp_update_user_meta( $user_id, 'draft_user', $entry );

		// Premise: the row really is over the cap, and shedding really is
		// enough to bring it under. Without both, the test proves nothing.
		$shed = $entry;
		unset( $shed['data']['video'][0]['js_preview'] );
		$this->assertGreaterThan( bb_draft_max_size(), strlen( maybe_serialize( $entry ) ), 'Premise: the seeded row must exceed the cap.' );
		$this->assertLessThanOrEqual( bb_draft_max_size(), strlen( maybe_serialize( $shed ) ), 'Premise: shedding the poster must be enough to fit.' );

		delete_site_option( 'bb_draft_oneshot_state' );
		bb_drafts_oneshot_batch( 0 );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertIsArray( $stored, 'The salvageable draft must survive the healing pass, not be deleted.' );
		$this->assertSame( $text, $stored['data']['content'], "The member's unpublished text must be intact." );
		$this->assertArrayNotHasKey( 'js_preview', $stored['data']['video'][0], 'The poster frame must have been shed.' );
		$this->assertLessThanOrEqual( bb_draft_max_size(), strlen( maybe_serialize( $stored ) ), 'The stored row must now be within the cap.' );
	}

	/**
	 * Negative control: a row still too large after shedding is still deleted.
	 *
	 * Without this, the fix above would pass for a build that simply stopped
	 * healing oversized rows - which would leave the poisoned usermeta this
	 * whole ticket exists to clear sitting in the database (PROD-9621 Q6).
	 */
	public function test_oneshot_still_disposes_a_row_that_is_oversized_on_its_own_merits() {
		$user_id = self::factory()->user->create();

		$entry = array(
			'object'          => 'user',
			'data_key'        => 'draft_user',
			'data'            => array(
				// Over the cap on text alone, so shedding cannot rescue it.
				'content' => str_repeat( 'x', 150 * KB_IN_BYTES ),
				'video'   => array(
					array(
						'id'         => 0,
						'js_preview' => 'data:image/png;base64,' . str_repeat( 'A', 1000 ),
					),
				),
			),
			'_draft_saved_at' => time() - 3600,
		);

		bp_update_user_meta( $user_id, 'draft_user', $entry );

		$shed = $entry;
		unset( $shed['data']['video'][0]['js_preview'] );
		$this->assertGreaterThan( bb_draft_max_size(), strlen( maybe_serialize( $shed ) ), 'Premise: this row must still exceed the cap after shedding.' );

		delete_site_option( 'bb_draft_oneshot_state' );
		bb_drafts_oneshot_batch( 0 );

		$this->assertEmpty(
			bp_get_user_meta( $user_id, 'draft_user', true ),
			'A row that is genuinely too large must still be disposed - the healing guarantee must not weaken.'
		);

		// It leaves usermeta but is held, without the poster frame, so the
		// member gets the text back (PROD-9621 F-08).
		$held = bb_draft_pending_evicted( $user_id );

		$this->assertArrayHasKey( 'draft_user', $held, 'The draft is held for the member.' );
		$this->assertSame( $entry['data']['content'], $held['draft_user']['data']['content'], 'Its text is held in full.' );
		$this->assertArrayNotHasKey( 'js_preview', $held['draft_user']['data']['video'][0], 'The poster frame is not held.' );
	}

	/**
	 * Stage 1 keeps the files of a draft it holds, on single-site too.
	 */
	public function test_oneshot_stage_one_keeps_the_files_of_an_oversized_draft() {
		if ( is_multisite() ) {
			$this->markTestSkipped( 'Single-site marks the files; multisite uses the ledger.' );
		}

		$user_id    = self::factory()->user->create();
		$attachment = self::factory()->attachment->create( array( 'post_author' => $user_id ) );

		update_post_meta( $attachment, 'bb_media_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'object'          => 'user',
				'data_key'        => 'draft_user',
				'data'            => array(
					'content' => str_repeat( 'x', 150 * KB_IN_BYTES ),
					'media'   => array( array( 'id' => $attachment ) ),
				),
				'_draft_saved_at' => time() - 3600,
			)
		);

		delete_site_option( 'bb_draft_oneshot_state' );
		bb_drafts_oneshot_batch( 0 );

		$this->assertSame( '1', (string) get_post_meta( $attachment, 'bb_media_draft', true ), 'The file keeps its stamp.' );
		$this->assertNotEmpty( get_post_meta( $attachment, 'bb_draft_evicted_at', true ), 'And is marked like a live eviction.' );
	}

	/**
	 * The forum heal must shed an inner draft's poster before dropping it.
	 *
	 * Kept symmetric with the one-draft-per-row path above. The forum row
	 * holds many inner drafts, so pass 1 drops only the ones individually
	 * over the cap - but it dropped them whole, with the same salvageable
	 * text loss. A salvage-only pass also has to reach the row write, which
	 * the `empty( $removed )` early return used to prevent (PROD-9621 Q6).
	 */
	public function test_forum_heal_sheds_an_inner_poster_instead_of_dropping_the_inner_draft() {
		$user_id = self::factory()->user->create();
		$text    = 'FORUM DRAFT TEXT worth keeping.';
		$key     = 'draft_reply_7001';

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$key => array(
					'data_key'        => $key,
					'data'            => array(
						'bbp_reply_content' => $text,
						'bbp_video'         => wp_json_encode(
							array(
								array(
									'id'         => 0,
									'js_preview' => 'data:image/png;base64,' . str_repeat( 'A', 150000 ),
								),
							)
						),
					),
					'_draft_saved_at' => time() - 3600,
				),
			)
		);

		$acted = bb_draft_heal_forum_row( $user_id );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $stored, 'The aggregate row must survive.' );
		$this->assertArrayHasKey( $key, $stored, 'The salvageable inner draft must not be dropped.' );
		$this->assertSame( $text, $stored[ $key ]['data']['bbp_reply_content'], 'The inner draft text must be intact.' );

		$video = json_decode( $stored[ $key ]['data']['bbp_video'], true );
		$this->assertArrayNotHasKey( 'js_preview', $video[0], 'The inner poster frame must have been shed.' );

		// A salvage is work done, so it must be reported - a caller summing
		// this into a healed total would otherwise call a rewritten row
		// untouched.
		$this->assertSame( 1, $acted, 'The salvage must be counted in the return value.' );
	}

	/**
	 * Replacing an activity draft must release the attachments it dropped.
	 *
	 * The activity save path only ever ADDED bb_media_draft. An attachment the
	 * member removed from their draft therefore stayed orphan-protected for
	 * good, and the cleanup crons could never reclaim it - a slow leak of
	 * files nothing references and nothing can delete.
	 *
	 * bb_draft_release_replaced_attachments() existed for exactly this and had
	 * one of its two call sites: the forum handler got it, the activity handler
	 * did not (PROD-9621).
	 *
	 * `$kept` is the control that stops this becoming an over-release, which is
	 * the failure mode the same helper already caused once on the forum side:
	 * an attachment the new draft still holds must keep its stamp.
	 */
	public function test_replacing_an_activity_draft_releases_only_the_dropped_attachments() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$dropped = $this->make_draft_attachment( $user_id );
		$kept    = $this->make_draft_attachment( $user_id );

		update_post_meta( $dropped, 'bb_media_draft', 1 );
		update_post_meta( $kept, 'bb_media_draft', 1 );

		$key = 'draft_user_' . $user_id;

		bp_update_user_meta(
			$user_id,
			$key,
			array(
				'object'   => 'user',
				'data_key' => $key,
				'data'     => array(
					'content' => 'original',
					'media'   => array(
						array( 'id' => $dropped ),
						array( 'id' => $kept ),
					),
				),
			)
		);

		// The member removes one attachment and keeps the other.
		$this->drive_activity_draft_save(
			$key,
			array(
				'content' => 'updated',
				'media'   => array( array( 'id' => $kept ) ),
			)
		);

		// Premise: the save actually stored the new entry.
		$stored = bp_get_user_meta( $user_id, $key, true );
		$this->assertSame( 'updated', $stored['data']['content'], 'Premise: the replacement must have been stored.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $dropped, 'bb_media_draft', true ),
			'A replace keeps the stamp of an attachment the new draft dropped: a second tab may still hold it, and the orphan cron would delete it. The sweep releases it after retention (PROD-9621 V04).'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $kept, 'bb_media_draft', true ),
			'An attachment the new draft still holds must keep its stamp - releasing it would expose a live draft to the orphan crons.'
		);
	}

	/**
	 * Drive the activity draft save handler with one payload.
	 *
	 * @param string $data_key Activity draft usermeta key.
	 * @param array  $data     Draft data payload.
	 * @return void
	 */
	protected function drive_activity_draft_save( $data_key, $data ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_activity'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'user',
					'post_action' => 'update',
					'data'        => $data,
				)
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_draft'] = wp_create_nonce( 'post_draft_activity' );
		$_REQUEST                     = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_nouveau_ajax_post_draft_activity();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * Q12 premise: what the payload predicate counts as content.
	 *
	 * `bb_draft_topic_reply_entry_has_payload()` is the single predicate the
	 * save guard, the fetch endpoint and the has_draft localize all resolve
	 * through, and the JS packs mirror it in bbDraftDataHasPayload(). If it
	 * drifts, a real draft stops being offered - so the line it draws is
	 * asserted here rather than left implicit.
	 *
	 * The scaffolding cases are the ones that matter: tags, the subscription
	 * checkbox, the sticky flag and the topic/reply IDs travel with EVERY
	 * serialized form, so counting any of them as content would make every
	 * emptied composer look like a draft worth keeping - which is the bug.
	 */
	public function test_q12_payload_predicate_separates_content_from_form_scaffolding() {
		$scaffolding = array(
			'bbp_topic_tags'         => '',
			'bbp_topic_id'           => '2181',
			'bbp_reply_to'           => '4350',
			'action'                 => 'bbp-new-reply',
			'bbp_topic_subscription' => '',
			'bbp_stick_topic'        => '',
			'bbp_document'           => '[]',
			'link_preview_data'      => '',
		);

		$has_payload = array(
			'reply text'        => array( 'bbp_reply_content' => 'real text' ),
			'topic text'        => array( 'bbp_topic_content' => '<p>real text</p>' ),
			'topic title only'  => array( 'bbp_topic_title' => 'Just a title' ),
			'marked up text'    => array( 'bbp_reply_content' => '<p><b>bold</b></p>' ),
			'photo only'        => array( 'bbp_media' => wp_json_encode( array( array( 'id' => 123 ) ) ) ),
			'document only'     => array( 'bbp_document' => wp_json_encode( array( array( 'id' => 123 ) ) ) ),
			'video only'        => array( 'bbp_video' => wp_json_encode( array( array( 'id' => 123 ) ) ) ),
			'gif only'          => array( 'bbp_media_gif' => wp_json_encode( array( 'url' => 'x.gif' ) ) ),
			'link preview only' => array( 'link_preview_data' => wp_json_encode( array( 'link_url' => 'https://x.test' ) ) ),
			'derived link url'  => array( 'bb_link_url' => wp_json_encode( array( 'url' => 'https://x.test' ) ) ),
		);

		foreach ( $has_payload as $label => $data ) {
			$this->assertTrue(
				bb_draft_topic_reply_entry_has_payload( array( 'data' => array_merge( $scaffolding, $data ) ) ),
				sprintf( 'A draft carrying %s must be treated as restorable content.', $label )
			);
		}

		$no_payload = array(
			'scaffolding alone'      => array(),
			'empty reply string'     => array( 'bbp_reply_content' => '' ),
			'empty paragraph'        => array( 'bbp_reply_content' => '<p></p>' ),
			'line break only'        => array( 'bbp_reply_content' => '<br>' ),
			'whitespace only'        => array( 'bbp_reply_content' => "  \n\t " ),
			'non breaking space'     => array( 'bbp_reply_content' => '<p>&nbsp;</p>' ),
			'empty attachment lists' => array(
				'bbp_media'    => '[]',
				'bbp_document' => '[]',
				'bbp_video'    => '[]',
			),
			'tags but no text'       => array( 'bbp_topic_tags' => 'alpha,beta' ),
			'subscribed but empty'   => array( 'bbp_topic_subscription' => 'bbp_subscribe' ),
		);

		foreach ( $no_payload as $label => $data ) {
			$this->assertFalse(
				bb_draft_topic_reply_entry_has_payload( array( 'data' => array_merge( $scaffolding, $data ) ) ),
				sprintf( 'A draft carrying only %s has nothing to restore and must not count as a draft.', $label )
			);
		}

		// Malformed shapes must answer false rather than warn or fatal - this
		// predicate runs on stored rows written by older builds.
		$this->assertFalse( bb_draft_topic_reply_entry_has_payload( array() ) );
		$this->assertFalse( bb_draft_topic_reply_entry_has_payload( array( 'data' => '' ) ) );
		$this->assertFalse( bb_draft_topic_reply_entry_has_payload( array( 'data' => 'not-an-array' ) ) );
		$this->assertFalse( bb_draft_topic_reply_entry_has_payload( array( 'data' => array( 'bbp_reply_content' => array( 'nested' ) ) ) ) );
	}

	/**
	 * Q12: a save carrying nothing must not replace a stored draft.
	 *
	 * The composer forced its own validity flag true whenever the ALREADY
	 * STORED copy held content - the "still available in older draft" checks -
	 * and then wrote the freshly serialized, empty form over it anyway. So
	 * clearing the editor replaced the member's saved text with an empty
	 * string, on the server, while leaving `is_content_valid` true so a draft
	 * indicator still showed over the empty box.
	 *
	 * Fixed in both JS packs, but the empty copy already sitting in members'
	 * localStorage on live installs is replayed by the unload sync, so the
	 * handler is the boundary that has to refuse it. Browser-reproduced before
	 * the fix on bbtesting.com: `draft_reply_2181` went from
	 * "Q12-BASELINE-CONTENT-ALPHA" to "" server-side purely by clearing the
	 * editor.
	 *
	 * The second half is the negative control: a save that DOES carry content
	 * must still be written, or this test would also pass for a handler that
	 * had stopped saving drafts altogether.
	 */
	public function test_q12_contentless_save_must_not_replace_a_stored_draft() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$data_key => array(
					'data_key'         => $data_key,
					'object'           => 'topic',
					'data'             => array( 'bbp_topic_content' => 'THE MEMBER WROTE THIS' ),
					'is_content_valid' => true,
					'_draft_saved_at'  => time() - 60,
				),
			)
		);

		// Exactly what an emptied composer serializes: the scaffolding survives,
		// the content does not.
		$this->drive_forum_draft_save_with_siblings(
			$data_key,
			array(
				'bbp_topic_content'      => '',
				'bbp_topic_tags'         => '',
				'bbp_topic_subscription' => '',
			),
			array()
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $stored, 'The aggregate row must still exist.' );
		$this->assertSame(
			'THE MEMBER WROTE THIS',
			$stored[ $data_key ]['data']['bbp_topic_content'],
			'A save carrying no content must not replace stored content - that is the data loss.'
		);

		// Negative control: content still saves.
		$this->drive_forum_draft_save_with_siblings(
			$data_key,
			array( 'bbp_topic_content' => 'THE MEMBER WROTE MORE' ),
			array()
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'THE MEMBER WROTE MORE',
			$stored[ $data_key ]['data']['bbp_topic_content'],
			'A save that carries content must still be written, or the guard is refusing everything.'
		);
	}

	/**
	 * Q12: a contentless all_data sibling must not replace a stored draft.
	 *
	 * This is the path a pre-existing empty localStorage copy actually arrives
	 * on. The unload sync replays EVERY inner key the tab still holds, not just
	 * the one being edited, and the sibling merge assigns the client's `data`
	 * over the stored entry wholesale - so an empty sibling copy destroyed a
	 * stored draft the member had not even opened in that tab.
	 *
	 * `$live_key` is the negative control: the sibling merge must still work
	 * for a sibling that carries content, or this test would pass for a build
	 * that simply dropped all siblings.
	 */
	public function test_q12_contentless_all_data_sibling_must_not_replace_a_stored_draft() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$empty_forum   = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$live_forum    = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$empty_key   = 'draft_discussion_' . $empty_forum;
		$live_key    = 'draft_discussion_' . $live_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array( 'bbp_topic_content' => 'primary original' ),
					'_draft_saved_at' => time() - 60,
				),
				$empty_key   => array(
					'data_key'        => $empty_key,
					'data'            => array( 'bbp_topic_content' => 'SIBLING THE MEMBER STILL WANTS' ),
					'_draft_saved_at' => time() - 60,
				),
				$live_key    => array(
					'data_key'        => $live_key,
					'data'            => array( 'bbp_topic_content' => 'sibling original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				// A stale, emptied localStorage copy.
				$empty_key => array(
					'bbp_topic_content' => '',
					'bbp_topic_tags'    => '',
					'bbp_document'      => '[]',
				),
				// A sibling that really did change.
				$live_key  => array( 'bbp_topic_content' => 'sibling updated' ),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'SIBLING THE MEMBER STILL WANTS',
			$stored[ $empty_key ]['data']['bbp_topic_content'],
			'A contentless sibling replay must not wipe a stored sibling draft.'
		);

		// Negative controls: the request itself still did its work.
		$this->assertSame(
			'sibling updated',
			$stored[ $live_key ]['data']['bbp_topic_content'],
			'A sibling carrying content must still merge, or the guard is refusing every sibling.'
		);
		$this->assertSame(
			'primary updated',
			$stored[ $primary_key ]['data']['bbp_topic_content'],
			'The primary key must still be written.'
		);
	}

	/**
	 * Q12: a contentless stored entry must not be offered to the composer.
	 *
	 * The client no longer writes these, but rows already written on live
	 * installs stop being overwritten now that the save guard exists - so
	 * without a read-side mask they would show a "Draft" indicator over an
	 * empty composer for ever. One real row in that exact state was found on
	 * the test install (`draft_reply_2181_4350`: empty content, no attachment,
	 * `is_content_valid` still true).
	 *
	 * The entry that DOES carry content is the negative control - the endpoint
	 * must keep returning drafts, not filter them all out.
	 */
	public function test_q12_contentless_entry_is_not_offered_to_the_composer() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$empty_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$real_forum  = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$empty_key = 'draft_discussion_' . $empty_forum;
		$real_key  = 'draft_discussion_' . $real_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$empty_key => array(
					'data_key'         => $empty_key,
					'object'           => 'topic',
					'is_content_valid' => true,
					'data'             => array(
						'bbp_topic_content' => '',
						'bbp_document'      => '[]',
						'bbp_topic_tags'    => '',
					),
					'_draft_saved_at'  => time() - 60,
				),
				$real_key  => array(
					'data_key'         => $real_key,
					'object'           => 'topic',
					'is_content_valid' => true,
					'data'             => array( 'bbp_topic_content' => 'a real draft' ),
					'_draft_saved_at'  => time() - 60,
				),
			)
		);

		$response = $this->drive_forum_draft_fetch();

		$this->assertTrue( ! empty( $response['success'] ), 'The fetch endpoint must answer success.' );
		$this->assertArrayNotHasKey(
			$empty_key,
			$response['data']['drafts'],
			'An entry with no text and no attachment has nothing to restore and must not be offered.'
		);
		$this->assertArrayHasKey(
			$real_key,
			$response['data']['drafts'],
			'A draft carrying content must still be offered, or the mask is hiding everything.'
		);
	}

	/**
	 * Drive bb_get_topic_reply_drafts() and return its decoded JSON response.
	 *
	 * @return array Decoded response.
	 */
	protected function drive_forum_draft_fetch() {
		$_POST    = array();
		$_REQUEST = array();

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_get_topic_reply_drafts();
		} catch ( Exception $e ) {
			// Expected: the handler finished and tried to exit.
			unset( $e );
		}

		$body = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		return (array) json_decode( $body, true );
	}

	/**
	 * R2/Q16: a re-encoded attachment list must survive the meta write intact.
	 *
	 * The handler reads a client attachment list with
	 * `json_decode( stripslashes( ... ) )`, normalises it (ownership check,
	 * `bb_media_draft` stamp) and writes it back with `wp_json_encode()`. That
	 * re-encoded string carries REAL backslashes - `é` for a non-ASCII
	 * filename, `\"` for a quote - and `update_metadata()` runs
	 * `wp_unslash()` on the value before storing it. So the escapes were
	 * stripped and the stored list stopped being valid JSON.
	 *
	 * Measured before the fix: `résumé.pdf` stored as `ru00e9sumu00e9.pdf`
	 * and `Bob"s file.pdf` as `Bob"s file.pdf`, `json_decode()` returning a
	 * syntax error, and `bb_draft_collect_attachment_ids()` recovering ZERO
	 * ids from the stored entry.
	 *
	 * That last number is why this is data loss rather than cosmetic: every
	 * "is this attachment still referenced?" exclusion added by this branch
	 * (Q1/Q3/Q4/H4) parses that JSON. A list that will not parse reads as "no
	 * attachments referenced", so the replaced-entry release unstamps files
	 * the stored draft still points at and the orphan cron deletes them.
	 *
	 * Asserts the stored bytes are byte-identical to what the handler encoded,
	 * that they parse, and that the ids are recoverable - the property the
	 * attachment-retention logic actually depends on.
	 */
	public function test_q16_reencoded_attachment_list_survives_the_meta_write() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		$attachment_id = $this->make_draft_attachment( $user_id );

		// The two characters that break the round trip: a non-ASCII letter
		// (encoded as \uXXXX) and a double quote (encoded as \").
		$document_list = wp_json_encode(
			array(
				array(
					'id'    => $attachment_id,
					'name'  => 'résumé.pdf',
					'title' => 'Bob"s file.pdf',
				),
			)
		);

		$this->drive_forum_draft_save_with_siblings(
			$data_key,
			array(
				'bbp_topic_content' => 'a draft with an attachment',
				'bbp_document'      => $document_list,
			),
			array()
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $stored, 'The draft must have been stored.' );
		$this->assertArrayHasKey( $data_key, $stored );

		$stored_list = $stored[ $data_key ]['data']['bbp_document'];

		$this->assertIsString( $stored_list, 'The attachment list is stored as a JSON string.' );

		$decoded = json_decode( $stored_list, true );

		$this->assertNotNull(
			$decoded,
			'The stored attachment list must still be valid JSON - ' . json_last_error_msg() . ' - or every attachment-retention check reads it as empty.'
		);

		// The property the retention logic depends on.
		$this->assertSame(
			array( (int) $attachment_id ),
			bb_draft_collect_attachment_ids( $stored[ $data_key ] ),
			'The attachment id must be recoverable from the stored draft, or the orphan cron reaps a file the draft still references.'
		);

		// And the member's filename must come back as they typed it.
		$this->assertSame( 'résumé.pdf', $decoded[0]['name'], 'A non-ASCII filename must survive the round trip.' );
		$this->assertSame( 'Bob"s file.pdf', $decoded[0]['title'], 'A quote in a filename must survive the round trip.' );

		// The other half of the same defect: bb_draft_protect_payload_attachments()
		// also reads this list through stripslashes(), so an unparseable list
		// meant the member's upload was never stamped at all and the orphan
		// cron deleted it six hours later.
		$this->assertSame(
			'1',
			(string) get_post_meta( $attachment_id, 'bb_media_draft', true ),
			'The upload must be orphan-protected on the beacon path too, or the cron deletes a file the draft references.'
		);
	}

	/**
	 * R2/Q16, sibling path: the same must hold for an all_data replay.
	 *
	 * `all_data` arrives as one JSON envelope, so the handler's
	 * `json_decode( stripslashes( ... ) )` hands back inner attachment lists
	 * that are already UNSLASHED. Assigning them straight onto the stored
	 * entry meant `update_metadata()`'s `wp_unslash()` stripped their escapes
	 * too - the same corruption reached by a different route, on the path the
	 * unload beacon uses for every sibling draft the tab holds.
	 */
	public function test_q16_all_data_sibling_attachment_list_survives_the_meta_write() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		$attachment_id = $this->make_draft_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array( 'bbp_topic_content' => 'primary original' ),
					'_draft_saved_at' => time() - 60,
				),
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array( 'bbp_topic_content' => 'sibling original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				$sibling_key => array(
					'bbp_topic_content' => 'sibling updated',
					'bbp_document'      => wp_json_encode(
						array(
							array(
								'id'   => $attachment_id,
								'name' => 'résumé.pdf',
							),
						)
					),
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: the sibling merge really happened.
		$this->assertSame(
			'sibling updated',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'The sibling merge must have happened, or this test proves nothing about it.'
		);

		$this->assertNotNull(
			json_decode( $stored[ $sibling_key ]['data']['bbp_document'], true ),
			'A sibling attachment list must still be valid JSON after the merge - ' . json_last_error_msg() . '.'
		);

		$this->assertSame(
			array( (int) $attachment_id ),
			bb_draft_collect_attachment_ids( $stored[ $sibling_key ] ),
			'The sibling attachment id must be recoverable from the stored draft.'
		);
	}

	/**
	 * D-03: an all_data sibling sheds document preview text like the primary.
	 *
	 * The upload response carries up to ~10 KB of preview `text` per text-like
	 * document. The primary save dropped it before the size cap, but the
	 * sibling merge the unload beacon uses did not, so it stored the text and
	 * a sibling with ten or so CSV files was skipped as over the cap.
	 */
	public function test_d03_all_data_sibling_sheds_document_preview_text() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$primary_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$sibling_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $primary_forum;
		$sibling_key = 'draft_discussion_' . $sibling_forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$primary_key => array(
					'data_key'        => $primary_key,
					'data'            => array( 'bbp_topic_content' => 'primary original' ),
					'_draft_saved_at' => time() - 60,
				),
				$sibling_key => array(
					'data_key'        => $sibling_key,
					'data'            => array( 'bbp_topic_content' => 'sibling original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		// Eleven documents with a 10,000-byte preview each: over the 100 KB
		// per-draft cap with the previews, far under it without them.
		$documents = array();
		for ( $i = 0; $i < 11; $i++ ) {
			$documents[] = array(
				'id'                => $this->make_draft_attachment( $user_id ),
				'name'              => 'sheet-' . $i . '.csv',
				'text'              => str_repeat( 'x', 10000 ),
				'svg_icon_download' => '<i class="bb-icon-download"></i>',
			);
		}

		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => 'primary updated' ),
			array(
				$sibling_key => array(
					'bbp_topic_content' => 'sibling updated',
					'bbp_document'      => wp_json_encode( $documents ),
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'sibling updated',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'Without its preview text the sibling fits the cap and must be stored.'
		);

		$stored_documents = json_decode( $stored[ $sibling_key ]['data']['bbp_document'], true );

		$this->assertCount( 11, $stored_documents );

		foreach ( $stored_documents as $stored_document ) {
			$this->assertArrayNotHasKey( 'text', $stored_document, 'Document preview text must not be stored in a sibling draft.' );
			$this->assertArrayNotHasKey( 'svg_icon_download', $stored_document );
		}
	}

	/**
	 * R1/Q15: the row trim must not re-serialize the whole row per eviction.
	 *
	 * `bb_forums_trim_draft_row()` asked "does it fit yet?" with
	 * `strlen( maybe_serialize( $row ) )` on every loop iteration, so an
	 * over-budget row with N eviction candidates serialized O(N) copies of a
	 * row that is by definition near the cap. Measured on a 200-entry / 10 MB
	 * row: 182 whole-row `serialize()` calls moving 953.8 MB, on the live
	 * autosave endpoint.
	 *
	 * The sibling `bb_draft_enforce_user_budget()` has always precomputed
	 * per-entry `bytes` and subtracted; this is that pattern.
	 *
	 * Asserted here as a BEHAVIOURAL invariant rather than a timing: the
	 * trimmed row must be exactly as small as the old implementation made it,
	 * and must be at or under the budget. An accounting shortcut that drifted
	 * by even a few bytes would either evict one entry too many (member loses
	 * a draft) or leave the row over budget (the caller's budget check then
	 * refuses the save) - so exactness is the thing worth locking down.
	 */
	public function test_q15_row_trim_is_exact_and_bounded() {
		$user_id = self::factory()->user->create();

		$row = array();

		for ( $i = 1; $i <= 40; $i++ ) {
			$row[ 'draft_reply_' . $i ] = array(
				'data_key'        => 'draft_reply_' . $i,
				'object'          => 'reply',
				'data'            => array( 'bbp_reply_content' => str_repeat( 'x', 1000 ) ),
				'_draft_saved_at' => 1700000000 + $i,
			);
		}

		$protect_key = 'draft_reply_40';
		$max_bytes   = 12000;

		$result = bb_forums_trim_draft_row( $row, $protect_key, $user_id, $max_bytes );

		// The protected entry always survives.
		$this->assertArrayHasKey( $protect_key, $result['row'], 'The just-saved draft must never be evicted.' );

		// The row really is under the budget - measured the authoritative way,
		// not with the function's own accounting.
		$this->assertLessThanOrEqual(
			$max_bytes,
			strlen( maybe_serialize( $result['row'] ) ),
			'The trim must actually bring the row under the budget, or the caller refuses the save.'
		);

		// And it did not over-evict: putting back the last evicted entry would
		// push it over. This is what catches accounting drift in either
		// direction.
		$this->assertNotEmpty( $result['evicted'], 'This fixture is over budget, so something must have been evicted.' );

		$last_evicted = end( $result['evicted'] );
		$last_inner   = substr( $last_evicted, strlen( 'bb_user_topic_reply_draft:' ) );

		$restored = $result['row'];

		$restored[ $last_inner ] = $row[ $last_inner ];

		$this->assertGreaterThan(
			$max_bytes,
			strlen( maybe_serialize( $restored ) ),
			'The trim evicted more than it needed to - the last eviction was unnecessary.'
		);

		// Oldest-first ordering is preserved.
		$this->assertSame(
			'bb_user_topic_reply_draft:draft_reply_1',
			$result['evicted'][0],
			'Eviction must still start with the oldest draft.'
		);

		// Removed entries are reported for the caller's deferred unstamping.
		$this->assertSame(
			count( $result['evicted'] ),
			count( $result['entries'] ),
			'Every evicted key must come back with its entry so the caller can unstamp it.'
		);
	}

	/**
	 * Drive the save handler through the NESTED-ARRAY request shape.
	 *
	 * The two shipped clients do not agree on how they post: the in-page XHR
	 * sends `draft_topic_reply` as an object, which jQuery serializes to
	 * `draft_topic_reply[data][bbp_document]=...` and PHP rebuilds as a nested
	 * array whose leaves are SLASHED by WordPress; the unload beacon sends one
	 * `JSON.stringify()` string, which the handler decodes with
	 * `json_decode( stripslashes( ... ) )` and so arrives UNSLASHED.
	 *
	 * {@see drive_forum_draft_save_with_siblings()} covers the string shape.
	 * This covers the array shape, slashing the leaves the way
	 * wp_magic_quotes() does for a real request.
	 *
	 * @param string $data_key Inner draft key.
	 * @param array  $data     Draft data members (unslashed; slashed here).
	 * @return void
	 */
	protected function drive_forum_draft_save_as_nested_array( $data_key, $data ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_slash(
			array(
				'data_key'    => $data_key,
				'object'      => 'topic',
				'post_action' => 'update',
				'data'        => $data,
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * R2/Q16, in-page XHR shape: attachment list must survive intact.
	 *
	 * Same invariant as the beacon-shape test, driven through the other
	 * request shape, because the two arrive with different slash states and
	 * the handler has to answer the same for both (bb-dev §54a-1/§54a-7).
	 */
	public function test_q16_nested_array_request_keeps_attachment_list_parseable() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		$attachment_id = $this->make_draft_attachment( $user_id );

		$this->drive_forum_draft_save_as_nested_array(
			$data_key,
			array(
				'bbp_topic_content' => 'a draft with an attachment',
				'bbp_document'      => wp_json_encode(
					array(
						array(
							'id'    => $attachment_id,
							'name'  => 'résumé.pdf',
							'title' => 'Bob"s file.pdf',
						),
					)
				),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $stored, 'The draft must have been stored.' );
		$this->assertArrayHasKey( $data_key, $stored );

		$decoded = json_decode( $stored[ $data_key ]['data']['bbp_document'], true );

		$this->assertNotNull(
			$decoded,
			'In-page XHR shape: the stored attachment list must still be valid JSON - ' . json_last_error_msg() . '.'
		);
		$this->assertSame(
			array( (int) $attachment_id ),
			bb_draft_collect_attachment_ids( $stored[ $data_key ] ),
			'In-page XHR shape: the attachment id must be recoverable from the stored draft.'
		);
		$this->assertSame( 'résumé.pdf', $decoded[0]['name'], 'A non-ASCII filename must survive the round trip.' );
		$this->assertSame( 'Bob"s file.pdf', $decoded[0]['title'], 'A quote in a filename must survive the round trip.' );
	}

	/**
	 * R2/Q16: a read-modify-write of the row must not strip its escapes.
	 *
	 * `bb_draft_heal_forum_row()` reads the aggregate row with
	 * `bp_get_user_meta()` - so UNSLASHED - modifies one inner draft and
	 * writes the whole row back. `update_metadata()` unslashes the value once
	 * more before storing, so writing it back untouched stripped a backslash
	 * layer from every string in the row, including the `\uXXXX` escapes in the
	 * attachment lists of the inner drafts the heal exists to PRESERVE.
	 *
	 * Measured: `résumé.pdf` came back as `ru00e9sumu00e9.pdf`, and a filename
	 * containing a double quote broke the list's JSON outright, losing that
	 * draft's whole attachment list (and with it the "still referenced" answer
	 * every retention check on this branch depends on).
	 *
	 * The oversized entry is what makes the heal act at all; the sibling with
	 * the awkward filename is the one whose bytes must come back untouched.
	 */
	public function test_q16_heal_pass_preserves_sibling_json_escapes() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$attachment_id = $this->make_draft_attachment( $user_id );

		$sibling_list = wp_json_encode(
			array(
				array(
					'id'    => $attachment_id,
					'name'  => 'résumé.pdf',
					'title' => 'Bob"s file.pdf',
				),
			)
		);

		// Stored the correct way: slashed, so the meta API's single unslash
		// lands the intended bytes.
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					// Over the per-draft cap, so the heal has something to do.
					'draft_reply_1' => array(
						'data_key'        => 'draft_reply_1',
						'object'          => 'reply',
						'data'            => array( 'bbp_reply_content' => str_repeat( 'x', bb_draft_max_size() + 1024 ) ),
						'_draft_saved_at' => time() - 120,
					),
					// The innocent bystander.
					'draft_reply_2' => array(
						'data_key'        => 'draft_reply_2',
						'object'          => 'reply',
						'data'            => array(
							'bbp_reply_content' => 'a small sibling draft',
							'bbp_document'      => $sibling_list,
						),
						'_draft_saved_at' => time() - 60,
					),
				)
			)
		);

		// Premise: it really did land intact, or this test proves nothing.
		$before = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			$sibling_list,
			$before['draft_reply_2']['data']['bbp_document'],
			'Premise: the fixture must be stored byte-identical before the heal runs.'
		);

		$acted = bb_draft_heal_forum_row( $user_id );

		$this->assertGreaterThan( 0, $acted, 'The heal must have acted, or the row was never rewritten.' );

		$after = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertArrayHasKey( 'draft_reply_2', $after, 'The small sibling must survive the heal.' );

		$this->assertSame(
			$sibling_list,
			$after['draft_reply_2']['data']['bbp_document'],
			'The heal must write the row back byte-identical - a lost backslash layer corrupts the filename and can break the JSON.'
		);

		$this->assertSame(
			array( (int) $attachment_id ),
			bb_draft_collect_attachment_ids( $after['draft_reply_2'] ),
			'The sibling attachment id must still be recoverable after the heal.'
		);
	}

	/**
	 * S1: disposing one inner draft must not corrupt the member's others.
	 *
	 * `bb_draft_dispose()` reads the aggregate row with `bp_get_user_meta()` -
	 * so UNSLASHED - removes one inner key and writes the row back.
	 * `update_metadata()` unslashes the value once more before storing, so the
	 * surviving siblings lost a backslash layer: `résumé.pdf` came back as
	 * `ru00e9sumu00e9.pdf` and a filename containing a double quote broke the
	 * attachment list's JSON outright.
	 *
	 * This is the SHARED removal path - the member's own discard, the per-user
	 * budget eviction and the nightly expiry cron all route through here - so
	 * it corrupts drafts the member never touched, with no action on their
	 * part.
	 *
	 * The survivor's bytes are the assertion; the disposed key going away is
	 * the premise that proves the function actually ran.
	 */
	public function test_s1_dispose_preserves_the_surviving_siblings_bytes() {
		$user_id = self::factory()->user->create();

		$attachment_id = $this->make_draft_attachment( $user_id );

		$survivor_list = wp_json_encode(
			array(
				array(
					'id'    => $attachment_id,
					'name'  => 'résumé.pdf',
					'title' => 'Bob"s file.pdf',
				),
			)
		);
		$survivor_text = 'path C:\\temp\\notes';

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					'draft_reply_1' => array(
						'data_key'        => 'draft_reply_1',
						'object'          => 'reply',
						'data'            => array( 'bbp_reply_content' => 'the one being discarded' ),
						'_draft_saved_at' => time() - 120,
					),
					'draft_reply_2' => array(
						'data_key'        => 'draft_reply_2',
						'object'          => 'reply',
						'data'            => array(
							'bbp_reply_content' => $survivor_text,
							'bbp_document'      => $survivor_list,
						),
						'_draft_saved_at' => time() - 60,
					),
				)
			)
		);

		// Premise: the fixture landed byte-identical.
		$before = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame( $survivor_list, $before['draft_reply_2']['data']['bbp_document'], 'Premise: fixture stored verbatim.' );
		$this->assertSame( $survivor_text, $before['draft_reply_2']['data']['bbp_reply_content'], 'Premise: fixture stored verbatim.' );

		$this->assertTrue( bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', 'draft_reply_1' ) );

		$after = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// Premise: it really did dispose the target.
		$this->assertArrayNotHasKey( 'draft_reply_1', $after, 'The disposed inner draft must be gone.' );
		$this->assertArrayHasKey( 'draft_reply_2', $after, 'The sibling must survive.' );

		$this->assertSame(
			$survivor_list,
			$after['draft_reply_2']['data']['bbp_document'],
			'Disposing one draft must leave a sibling attachment list byte-identical.'
		);
		$this->assertSame(
			$survivor_text,
			$after['draft_reply_2']['data']['bbp_reply_content'],
			'Disposing one draft must leave a sibling text byte-identical.'
		);
		$this->assertSame(
			array( (int) $attachment_id ),
			bb_draft_collect_attachment_ids( $after['draft_reply_2'] ),
			'The sibling attachment id must still be recoverable after an unrelated dispose.'
		);
	}

	/**
	 * S2: the salvage pass must not alter the text it exists to preserve.
	 *
	 * `bb_draft_salvage_oversized_draft()` was added by Q6 precisely to stop
	 * the healing path destroying member text: it sheds the video poster frame
	 * so an oversized row fits instead of being deleted. But it reads the row
	 * unslashed and writes it back without re-slashing, so the meta API's
	 * second unslash mangled the very content being rescued -
	 * `path C:\temp\notes` came back as `path C:tempnotes`.
	 */
	public function test_s2_salvage_preserves_the_text_it_rescues() {
		$user_id = self::factory()->user->create();

		$typed = 'path C:\\temp\\notes and a résumé';

		// `draft_user` (the activity one-draft-per-row shape), because
		// bb_draft_shed_preview_frames() operates on a draft ENTRY - it reads
		// $draft['data'] - and the forum aggregate row is a map of entries with
		// no 'data' member of its own, so salvage is a no-op there.
		//
		// A poster frame big enough that the row is over the per-draft cap and
		// shedding it brings the row back under - which is what makes salvage
		// act rather than bail.
		$poster = 'data:image/png;base64,' . str_repeat( 'A', bb_draft_max_size() );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			wp_slash(
				array(
					'data_key'        => 'draft_user',
					'object'          => 'user',
					'data'            => array(
						'content' => $typed,
						'video'   => array(
							array(
								'id'         => 1234,
								'js_preview' => $poster,
							),
						),
					),
					'_draft_saved_at' => time() - 60,
				)
			)
		);

		$before = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertSame( $typed, $before['data']['content'], 'Premise: fixture stored verbatim.' );

		$this->assertTrue(
			bb_draft_salvage_oversized_draft( $user_id, 'draft_user' ),
			'Premise: salvage must have acted, or this test proves nothing.'
		);

		$after = bp_get_user_meta( $user_id, 'draft_user', true );

		// Premise: the poster really was shed.
		$this->assertTrue(
			empty( $after['data']['video'][0]['js_preview'] ),
			'Premise: the poster frame must have been shed.'
		);

		$this->assertSame(
			$typed,
			$after['data']['content'],
			'Salvage must leave the rescued text byte-identical - it exists to preserve it.'
		);
	}

	/**
	 * The one-shot heal must NOT delete a draft that shrank under the cap
	 * between the metadata scan and the heal (stale-size TOCTOU). The scan
	 * measures row size in a batch query and heals a whole window later, so the
	 * member can edit an oversized-at-scan row back under the cap in that gap.
	 * A plain-text row has no poster frame to shed, so salvage used to return
	 * false regardless of the row's CURRENT size, and the caller then disposed
	 * it unconditionally - permanently deleting a valid, in-progress draft.
	 * Salvage now re-measures the fresh row and reports it handled (true) when
	 * it is already under the cap, so the caller never disposes it.
	 */
	public function test_salvage_does_not_dispose_a_row_that_shrank_under_the_cap() {
		$user_id = self::factory()->user->create();

		// A small plain-text draft: under the per-draft cap, and NOTHING to shed
		// (no video poster frame) - the exact shape the old code disposed.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'        => 'draft_user',
				'object'          => 'user',
				'data'            => array( 'content' => 'a small, valid, in-progress note' ),
				'_draft_saved_at' => time() - 60,
			)
		);

		$this->assertLessThanOrEqual(
			bb_draft_max_size(),
			strlen( maybe_serialize( bp_get_user_meta( $user_id, 'draft_user', true ) ) ),
			'Premise: the fixture row is under the per-draft cap.'
		);

		// "Handled - do not dispose." The caller runs `elseif salvage() {} elseif
		// dispose() {}`, so a true return short-circuits the unconditional delete.
		$this->assertTrue(
			bb_draft_salvage_oversized_draft( $user_id, 'draft_user' ),
			'A row already under the cap must be reported handled so the heal loop never disposes it.'
		);

		$this->assertNotEmpty(
			bp_get_user_meta( $user_id, 'draft_user', true ),
			'The valid, under-cap draft must still exist - salvage must not have destroyed it.'
		);
	}

	/**
	 * S4: the activity handler must store the same content on both transports.
	 *
	 * The activity composer posts two ways, exactly like the forum one: the
	 * in-page XHR sends an object (leaves arrive slashed) and the unload
	 * beacon sends one `JSON.stringify()` string, which
	 * `json_decode( stripslashes( … ) )` unslashes. `update_metadata()` then
	 * unslashes once more on write, so the beacon transport ate the member's
	 * backslashes while the XHR transport kept them - same handler, same
	 * keystrokes, different stored content depending on whether the save came
	 * from the autosave tick or from closing the tab.
	 */
	public function test_s4_activity_draft_content_is_transport_independent() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$typed = 'path C:\\temp\\notes';

		$this->drive_activity_draft_save( 'draft_user', array( 'content' => $typed ) );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertIsArray( $stored, 'The activity draft must have been stored.' );
		$this->assertSame(
			$typed,
			$stored['data']['content'],
			'The beacon transport must store the member content exactly as the XHR transport does.'
		);
	}

	/**
	 * H4: an over-50 attachment list must not be stored truncated.
	 *
	 * The bound was a hard 50 applied with array_slice() to the array that is
	 * subsequently STORED, and on the activity path it ran before
	 * bb_draft_protect_payload_attachments(). So on a site whose media "Upload
	 * Limit" is above 50 - the field accepts up to 100 - entries past 50 were
	 * dropped from the draft the member would restore AND never stamped, and
	 * unstamped with no bb_media_draft is exactly what
	 * bp_media_delete_orphaned_attachments() hard-deletes six hours later.
	 *
	 * The bound now follows the configured limit and the handlers refuse an
	 * over-bound list instead of storing a subset. This asserts the case that
	 * used to lose files: 60 attachments on a 60-limit site are stored complete
	 * and every one of them is stamped.
	 */
	public function test_h4_attachment_list_at_the_configured_limit_is_stored_whole_and_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_60' ) );

		$ids  = array();
		$list = array();

		for ( $i = 0; $i < 60; $i++ ) {
			$id     = $this->make_draft_attachment( $user_id );
			$ids[]  = (int) $id;
			$list[] = array( 'id' => $id );
		}

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => 'sixty photos',
				'media'   => $list,
			)
		);

		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_60' ) );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertIsArray( $stored, 'The draft must have been stored.' );
		$this->assertCount(
			60,
			$stored['data']['media'],
			'The stored draft must keep every attachment the member attached, not the first 50.'
		);

		$unstamped = array();

		foreach ( $ids as $id ) {
			if ( '1' !== (string) get_post_meta( $id, 'bb_media_draft', true ) ) {
				$unstamped[] = $id;
			}
		}

		$this->assertSame(
			array(),
			$unstamped,
			'Every attachment the draft references must be orphan-protected, or the cron deletes the ones past the bound.'
		);
	}

	/**
	 * Raise the draft attachment bound to 60 for the H4 test.
	 *
	 * @return int
	 */
	public function filter_draft_attachment_bound_60() {
		return 60;
	}

	/**
	 * Test hook: cap the VIDEO type at 2, every other type at 50, so a test can
	 * prove the cap is resolved for the list's actual type rather than uniformly.
	 *
	 * @param int    $max  The unfiltered cap.
	 * @param string $type The attachment type.
	 * @return int Type-specific cap.
	 */
	public function cap_two_for_video( $max, $type ) {
		return 'video' === $type ? 2 : 50;
	}

	/**
	 * H4 per-type: the attachment cap must be resolved from EACH type's own
	 * upload limit, not the Photos limit for all three. Reading only the Photos
	 * limit reintroduced the H4 truncation for Documents and Videos whenever
	 * their independently-configurable limit was raised above the 50 floor while
	 * Photos was left lower.
	 *
	 * Mutation check: revert the helper to read bp_media_allowed_upload_media_per_batch()
	 * for all types and this goes red - document/video fall back to the 50 floor.
	 */
	public function test_max_attachments_is_resolved_per_type() {
		if (
			! function_exists( 'bp_video_allowed_upload_video_per_batch' ) ||
			! function_exists( 'bp_media_allowed_upload_document_per_batch' )
		) {
			$this->markTestSkipped( 'Media/Video components inactive.' );
		}

		// Photos left low (floors at 50); Documents and Videos raised above 50.
		update_option( 'bp_media_allowed_per_batch', 10 );
		update_option( 'bp_document_allowed_per_batch', 70 );
		update_option( 'bp_video_allowed_per_batch', 80 );

		$this->assertSame( 50, bb_draft_max_attachments_per_type( 'media' ), 'Photos at 10 floors at 50.' );
		$this->assertSame( 70, bb_draft_max_attachments_per_type( 'document' ), 'Documents must read their OWN upload limit, not the Photos one.' );
		$this->assertSame( 80, bb_draft_max_attachments_per_type( 'video' ), 'Videos must read their OWN upload limit, not the Photos one.' );

		delete_option( 'bp_media_allowed_per_batch' );
		delete_option( 'bp_document_allowed_per_batch' );
		delete_option( 'bp_video_allowed_per_batch' );
	}

	/**
	 * The protect pass must apply the cap of the LIST'S type, so its truncation
	 * matches the type-specific refusal the handlers enforce. A mismatch stamps
	 * fewer than the handler stores (or vice versa) - the BLOCKER-1 data-loss gap.
	 *
	 * Mutation check: drop the type argument the protect loop passes (so every
	 * list resolves the media cap) and this goes red - the video list is no longer
	 * capped at the video-specific 2.
	 */
	public function test_protect_applies_the_per_type_cap_to_the_right_list() {
		$user_id = self::factory()->user->create();

		$video_ids = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$video_ids[] = array( 'id' => $this->make_stamped_unsaved_attachment( $user_id ) );
		}

		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'cap_two_for_video' ), 10, 2 );
		$stamped = bb_draft_protect_payload_attachments( array( 'video' => $video_ids ), $user_id );
		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'cap_two_for_video' ), 10 );

		$this->assertCount(
			2,
			$stamped,
			'The video list must be capped by the VIDEO cap (2), which requires protect to pass each list its own type.'
		);
	}

	/**
	 * L6: the activity handler must strip the OTHER (forum) shape's attachment
	 * keys before storing. bb_draft_collect_attachment_ids() reads BOTH shapes,
	 * so a foreign bbp_* key would be counted by the global reference scan and
	 * pin whatever attachment id it names against the orphan-stamp sweep - a
	 * member could keep another member's stamped attachment undeletable forever.
	 *
	 * Mutation check: drop the activity handler's unset() and this goes red - the
	 * forged bbp_media key survives into storage.
	 */
	public function test_activity_save_strips_foreign_forum_shape_attachment_keys() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content'   => 'legit activity draft',
				'bbp_media' => wp_json_encode( array( array( 'id' => 999999 ) ) ),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertIsArray( $stored, 'The draft must have been stored.' );
		$this->assertArrayNotHasKey(
			'bbp_media',
			$stored['data'],
			'A foreign forum-shape attachment key must be stripped before storage (L6).'
		);
	}

	/**
	 * L6, forum side: the forum handler must strip the OTHER (activity) shape's
	 * attachment keys before storing the aggregated row, for the same reason.
	 *
	 * Mutation check: drop the forum handler's per-entry unset() loop and this
	 * goes red - the forged media key survives into the stored row.
	 */
	public function test_forum_save_strips_foreign_activity_shape_attachment_keys() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum    = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$data_key = 'draft_discussion_' . $forum;

		$this->drive_forum_draft_save(
			$data_key,
			array(
				'bbp_topic_content' => 'legit forum draft',
				'media'             => array( array( 'id' => 999999 ) ),
			)
		);

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertIsArray( $row, 'The row must have been stored.' );
		$this->assertArrayHasKey( $data_key, $row, 'The forum draft entry must be present.' );
		$this->assertArrayNotHasKey(
			'media',
			$row[ $data_key ]['data'],
			'A foreign activity-shape attachment key must be stripped before storage (L6).'
		);
	}

	/**
	 * L7: disposing one draft row (a discard, a budget eviction, or an expiry
	 * sweep - all route through bb_draft_dispose()) must NOT release an
	 * attachment stamp a DIFFERENT stored row still references. The immediate
	 * dispose path only ever excluded same-row siblings, so an attachment held by
	 * two rows lost its bb_media_draft protection the moment one row went, and the
	 * general orphan-media cron could then hard-delete a file a live draft still
	 * pointed at.
	 *
	 * Mutation check: drop the cross-row retain (remove
	 * bb_draft_collect_other_referenced_ids from the whole-row dispose) and the
	 * first assertion goes red - the shared stamp is released while a row still
	 * needs it. The second assertion guards the opposite direction: the stamp is
	 * still released once nothing references it.
	 */
	public function test_dispose_keeps_a_stamp_a_different_row_still_references() {
		$user_id = self::factory()->user->create();

		$shared = $this->make_stamped_unsaved_attachment( $user_id );

		// Two DIFFERENT draft rows both legitimately reference the same attachment.
		bp_update_user_meta( $user_id, 'draft_user', array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		// Dispose ONE row.
		bb_draft_dispose( $user_id, 'draft_group_5' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment a DIFFERENT stored draft row still references must keep its stamp when one row is disposed (L7).'
		);

		// Disposing the LAST row that references it now releases the stamp - the
		// retain must not become a permanent leak.
		bb_draft_flush_user_meta_sizes( $user_id );
		bb_draft_dispose( $user_id, 'draft_user' );

		$this->assertSame(
			'',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'Once no stored draft references it, the stamp is released as before.'
		);
	}

	/**
	 * L8: the L7 cross-row retain must hold on the OTHER release paths too, not
	 * just bb_draft_dispose(). bb_draft_dispose_forum_inner_keys() is the expiry
	 * cron's batch path - an unattended, cron-driven release - and it built its
	 * surviving set from the aggregated forum row only, so aging out a forum inner
	 * draft would strip the stamp of an attachment a live activity/group draft
	 * still holds.
	 *
	 * Mutation check: drop the bb_draft_collect_other_row_referenced_ids() seed in
	 * bb_draft_dispose_forum_inner_keys() and this goes red.
	 */
	public function test_forum_inner_dispose_keeps_a_stamp_another_row_references() {
		$user_id = self::factory()->user->create();

		$shared = $this->make_stamped_unsaved_attachment( $user_id );

		// Referenced by an ACTIVITY/group row AND by an inner forum draft.
		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_9' => array(
					'data_key' => 'draft_discussion_9',
					'data'     => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $shared ) ) ) ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		// The expiry cron's batch-expire path.
		bb_draft_dispose_forum_inner_keys( $user_id, array( 'draft_discussion_9' ) );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'Expiring a forum inner draft must not release a stamp a DIFFERENT row still references (L8 fan-out).'
		);
	}

	/**
	 * M17: free-text draft fields (post_title and siblings) must be plain-text
	 * sanitized before storage, like the publish path does - the draft-loaded /
	 * draft-collect events hand them to third-party listeners that may render them
	 * without escaping. Only `content` was sanitized before.
	 *
	 * Mutation check: drop the bb_draft_activity_text_keys sanitize loop and the
	 * script tag survives into storage.
	 */
	public function test_activity_save_sanitizes_free_text_fields() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content'    => 'body',
				'post_title' => '<script>alert(1)</script>Title',
				'item_name'  => 'name<b>x</b>',
			)
		);

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertIsArray( $stored, 'The draft must have been stored.' );
		$this->assertStringNotContainsString( '<script>', (string) $stored['data']['post_title'], 'post_title must be plain-text sanitized (M17).' );
		$this->assertStringNotContainsString( '<b>', (string) $stored['data']['item_name'], 'item_name must be plain-text sanitized (M17).' );
	}

	/**
	 * L8: bb_draft_release_replaced_attachments() must honour the cross-row
	 * retain-id set the forum and activity handlers pass it, so replacing an
	 * entry never strips a stamp another row still holds. This locks the primitive
	 * those handler paths depend on.
	 *
	 * Mutation check: drop the $retain_ids merge in the function and the stamp is
	 * released.
	 */
	public function test_release_replaced_honours_cross_row_retain_ids() {
		$user_id = self::factory()->user->create();

		$shared = $this->make_stamped_unsaved_attachment( $user_id );

		$released = bb_draft_release_replaced_attachments(
			array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ), // previous held it
			array( 'data' => array() ), // current holds nothing
			$user_id,
			array(),
			array( $shared ) // but another row still references it
		);

		$this->assertNotContains( (int) $shared, $released, 'A cross-row-referenced attachment must not be reported released.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'A cross-row-referenced attachment must keep its stamp on a replaced-entry release (L8).'
		);
	}

	/**
	 * L9: a draft_reply_<topic>_<reply> key must verify the reply actually
	 * belongs to the named topic. Validating the two halves independently let a
	 * member pair a public topic with a reply id from an unrelated (possibly
	 * private) forum - the forum_id gate is derived from the topic, so the
	 * reply's real forum was never checked, and "reply exists" vs "does not"
	 * reopened the L1 existence/post-type oracle for the reply shape.
	 *
	 * Mutation check: drop the bbp_get_reply_topic_id() === topic check and the
	 * cross-topic pairing resolves instead of being rejected.
	 */
	public function test_reply_key_rejects_a_reply_from_a_different_topic() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_a = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum_a ) );
		$reply_a = self::factory()->post->create( array( 'post_type' => bbp_get_reply_post_type(), 'post_parent' => $topic_a ) );
		update_post_meta( $reply_a, '_bbp_topic_id', $topic_a );
		update_post_meta( $reply_a, '_bbp_forum_id', $forum_a );

		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_b = self::factory()->post->create( array( 'post_type' => bbp_get_topic_post_type(), 'post_parent' => $forum_b ) );
		$reply_b = self::factory()->post->create( array( 'post_type' => bbp_get_reply_post_type(), 'post_parent' => $topic_b ) );
		update_post_meta( $reply_b, '_bbp_topic_id', $topic_b );
		update_post_meta( $reply_b, '_bbp_forum_id', $forum_b );

		// The reply that DOES belong to topic A resolves.
		$own = bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_a . '_' . $reply_a );
		$this->assertIsArray( $own, 'A reply that belongs to the named topic must resolve.' );
		$this->assertSame( $reply_a, $own['reply_id'] );

		// A reply from a DIFFERENT topic/forum must be rejected identically to a
		// non-existent one - no oracle.
		$this->assertFalse(
			bb_draft_topic_reply_key_context( 'draft_reply_' . $topic_a . '_' . $reply_b ),
			'A reply from a different topic must be rejected, not resolved (L9 oracle).'
		);
	}

	/**
	 * L10: bb_draft_oneshot_schedule()/_unschedule() queue and clear the healing
	 * continuation. The root-blog pinning is multisite-only (documented, not
	 * exercisable in this single-site suite); this locks the core mechanism.
	 */
	public function test_oneshot_schedule_helper_queues_and_clears_the_event() {
		bb_draft_oneshot_unschedule();
		$this->assertFalse( wp_next_scheduled( 'bb_draft_oneshot' ), 'Precondition: nothing scheduled.' );

		bb_draft_oneshot_schedule( 60 );
		$this->assertNotFalse( wp_next_scheduled( 'bb_draft_oneshot' ), 'The helper must queue the one-shot event.' );

		bb_draft_oneshot_unschedule();
		$this->assertFalse( wp_next_scheduled( 'bb_draft_oneshot' ), 'Unschedule must clear the event.' );
	}

	/**
	 * Lower the per-type attachment bound so the refusal is cheap to reach.
	 *
	 * @return int
	 */
	public function filter_draft_attachment_bound_2() {
		return 2;
	}

	/**
	 * Drive bb_post_topic_reply_draft() as a DISCARD (post_action delete).
	 *
	 * @param string $data_key Draft key to discard.
	 * @return void
	 */
	protected function drive_forum_draft_discard( $data_key ) {
		$_POST    = array();
		$_REQUEST = array();

		// The client discard omits the data member, exactly like the JS.
		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'delete',
				)
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}

		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
	}

	/**
	 * Discarding a forum draft must actually remove it from storage and release
	 * its attachment protection.
	 *
	 * The GH1 refactor stopped seeding $decided_draft_keys with the primary key,
	 * populating it only inside is_draft_update-gated blocks. A discard sends
	 * post_action delete (is_draft_update false), so the key was never decided
	 * and the fresh-read merge copied it straight back from storage - the
	 * discard silently did nothing while reporting success, and the draft
	 * resurfaced on the next lazy fetch.
	 */
	public function test_discarding_a_forum_draft_removes_it_and_releases_its_attachment() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$att   = $this->make_draft_attachment( $user_id );
		update_post_meta( $att, 'bb_media_draft', 1 );

		$key = 'draft_discussion_' . $forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$key => array(
						'data_key'        => $key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array(
							'bbp_topic_content' => 'discard me',
							'bbp_media'         => wp_json_encode( array( array( 'id' => $att ) ) ),
						),
					),
				)
			)
		);

		$this->drive_forum_draft_discard( $key );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertTrue(
			empty( $row ) || ! isset( $row[ $key ] ),
			'A discarded forum draft must be removed from storage, not silently re-copied by the merge.'
		);
		$this->assertSame(
			'',
			(string) get_post_meta( $att, 'bb_media_draft', true ),
			'The discarded draft was the only reference, so its attachment stamp must be released.'
		);
	}

	/**
	 * A member must be able to discard their OWN stored forum draft even after
	 * losing view access to the forum it targets - removed from a private group,
	 * or the forum turned private after the draft was written.
	 *
	 * Discard authorization used to run through the same bbp_user_can_view_forum()
	 * gate as a save: once the member could no longer see the forum, that gate
	 * failed, the primary was marked rejected, the dispose block was skipped, and
	 * the draft (with its stamped attachment) was stranded in usermeta until the
	 * retention cron - contradicting the handler's own "Discarding one's own
	 * stored draft never [needs the extra right]" intent. Ownership of the stored
	 * key, which could only have been written through the view+publish-gated save
	 * path, is what authorizes the discard now (L3).
	 *
	 * Mutation check: restore the view gate on discards (drop `! $discarding_own_draft`)
	 * and this goes red - the draft survives and its stamp is never released.
	 */
	public function test_discarding_own_forum_draft_survives_view_access_loss() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$att   = $this->make_draft_attachment( $user_id );
		update_post_meta( $att, 'bb_media_draft', 1 );

		$key = 'draft_discussion_' . $forum;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$key => array(
						'data_key'        => $key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array(
							'bbp_topic_content' => 'discard me after removal',
							'bbp_media'         => wp_json_encode( array( array( 'id' => $att ) ) ),
						),
					),
				)
			)
		);

		// The member can no longer see the forum this draft targets.
		$this->unreadable_forum_id = $forum;
		add_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10, 2 );

		$this->drive_forum_draft_discard( $key );

		remove_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10 );
		$this->unreadable_forum_id = 0;

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertTrue(
			empty( $row ) || ! isset( $row[ $key ] ),
			'A member must be able to discard their own stored draft after losing view access to its forum.'
		);
		$this->assertSame(
			'',
			(string) get_post_meta( $att, 'bb_media_draft', true ),
			'The orphaned draft was the only reference, so discarding it must release its attachment stamp.'
		);
	}

	/**
	 * The discard view-gate exemption is scoped to a key the member actually
	 * HOLDS - it must never widen into a blanket "discards skip the view check",
	 * which would reopen the L1 existence oracle. A discard for an unreadable
	 * forum the member holds NO draft in stays behind the view gate and answers
	 * with the same indistinguishable rejection as any unauthorized request.
	 *
	 * Mutation check: replace the ownership exemption with the naive
	 * `$is_draft_update`-only gate and this goes red - the crafted discard skips
	 * the view check, no-ops, and answers success:true, leaking that the forum
	 * exists.
	 */
	public function test_discard_of_unowned_key_stays_behind_the_view_gate() {
		if ( ! bp_is_active( 'forums' ) ) {
			$this->markTestSkipped( 'Forums component inactive.' );
		}

		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$owned_forum  = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$unread_forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );

		$owned_key   = 'draft_discussion_' . $owned_forum;
		$crafted_key = 'draft_discussion_' . $unread_forum; // The member holds NO draft here.

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$owned_key => array(
						'data_key'        => $owned_key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array( 'bbp_topic_content' => 'keep me' ),
					),
				)
			)
		);

		$this->unreadable_forum_id = $unread_forum;
		add_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10, 2 );

		$response = $this->drive_forum_draft_discard_capture( $crafted_key );

		remove_filter( 'bbp_user_can_view_forum', array( $this, 'filter_block_unreadable_forum' ), 10 );
		$this->unreadable_forum_id = 0;

		$this->assertFalse(
			(bool) ( $response['success'] ?? false ),
			'A discard for an unreadable forum the member does not hold must return the indistinguishable auth error, not success - the oracle stays closed.'
		);

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertTrue(
			isset( $row[ $owned_key ] ),
			'A crafted discard for a key the member does not hold must not disturb their genuine draft in another forum.'
		);
	}

	/**
	 * Drive bb_post_topic_reply_draft() as a DISCARD and return the decoded
	 * JSON response, so a test can assert the response the client would see
	 * (success vs the indistinguishable auth error).
	 *
	 * @param string $data_key Draft key to discard.
	 * @return array Decoded response body, or empty array when undecodable.
	 */
	protected function drive_forum_draft_discard_capture( $data_key ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'delete',
				)
			)
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}

		$body = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$decoded = json_decode( (string) $body, true );

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Discarding one forum draft must NOT release an attachment a sibling draft
	 * still references.
	 */
	public function test_discarding_a_forum_draft_keeps_a_sibling_attachment() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type(), 'post_status' => 'publish' ) );
		$shared  = $this->make_draft_attachment( $user_id );
		update_post_meta( $shared, 'bb_media_draft', 1 );

		$discard_key = 'draft_discussion_' . $forum_a;
		$sibling_key = 'draft_discussion_' . $forum_b;
		$media_json  = wp_json_encode( array( array( 'id' => $shared ) ) );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$discard_key => array( 'data_key' => $discard_key, 'object' => 'topic', '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_media' => $media_json ) ),
					$sibling_key => array( 'data_key' => $sibling_key, 'object' => 'topic', '_draft_saved_at' => time() - 60, 'data' => array( 'bbp_media' => $media_json ) ),
				)
			)
		);

		$this->drive_forum_draft_discard( $discard_key );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertArrayNotHasKey( $discard_key, $row, 'The discarded draft must be removed.' );
		$this->assertArrayHasKey( $sibling_key, $row, 'The sibling draft must survive.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment the surviving sibling still references must keep its protection.'
		);
	}

	/**
	 * Drive the activity draft handler with a RAW request array (bypasses the
	 * scalar-only drive_activity_draft_save helper), returning the response.
	 *
	 * @param array $draft Raw draft_activity payload.
	 * @return array Decoded JSON response.
	 */
	protected function drive_activity_draft_raw( $draft ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_activity'] = wp_slash( wp_json_encode( $draft ) );

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_draft'] = wp_create_nonce( 'post_draft_activity' );
		$_REQUEST                     = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_nouveau_ajax_post_draft_activity();
		} catch ( Exception $e ) {
			unset( $e );
		}

		$body = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$decoded = json_decode( (string) $body, true );

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * C2: a crafted array data_key/object must be rejected WITHOUT emitting an
	 * "Array to string conversion" notice.
	 *
	 * The suite converts warnings to exceptions, so a regression back to the
	 * bare (string) cast turns this test red (GH review C2).
	 */
	public function test_c2_array_data_key_is_rejected_without_warning() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$response = $this->drive_activity_draft_raw(
			array(
				'data_key'    => array( 'x' ),
				'object'      => array( 'y' ),
				'post_action' => 'update',
				'data'        => array( 'content' => 'hi', 'item_id' => array( 'z' ) ),
			)
		);

		$this->assertArrayHasKey( 'success', $response, 'The handler must return a JSON response, not error out on a warning.' );
		$this->assertFalse( $response['success'], 'A non-scalar data_key must be rejected.' );
	}

	/**
	 * C1: the feature image is owner-gated before the caps, mirroring the
	 * media/document/video lists.
	 *
	 * A member's OWN feature image is stamped early (BLOCKER-1 protection) so
	 * the orphan cron spares it even if a later cap rejects. The Core-only
	 * foreign-id drop cannot be exercised where Pro is active (its per-object
	 * check owns that path and is preserved), so this asserts the owner-gate's
	 * stamp, which is the branch this install can reach (GH review C1).
	 */
	public function test_c1_owned_feature_image_is_stamped_early() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$attachment_id = $this->make_draft_attachment( $user_id );

		$this->drive_activity_draft_raw(
			array(
				'data_key'    => 'draft_user',
				'object'      => 'user',
				'post_action' => 'update',
				'data'        => array(
					'content'                       => 'a draft with a feature image',
					'bb_activity_post_feature_image' => array( 'id' => $attachment_id ),
				),
			)
		);

		// The early owner-gate stamps before any cap or Pro check, so the meta
		// is present regardless of what the rest of the request decided.
		$this->assertSame(
			'1',
			(string) get_post_meta( $attachment_id, 'bb_activity_post_feature_image_draft', true ),
			'An owned feature image must be orphan-protected by the early owner-gate.'
		);
	}

	/**
	 * The one-shot must CONVERGE across budgeted (cron-style) slices and still
	 * run stage 2, now that the stage-2 aggregate is deferred off any
	 * time-limited slice (reviewer: stage-2 unbounded).
	 *
	 * The failure this guards against is a defer that loops forever: an
	 * "always defer when budget>0" without a scan_done marker re-completes an
	 * empty re-scan every slice and never reaches the aggregate, so the
	 * aggregate-oversized user is never trimmed. Slice 1 finishes the scan and
	 * defers; slice 2 runs the aggregate and drains stage 2.
	 */
	public function test_oneshot_converges_across_budgeted_slices() {
		$this->isolate_draft_maintenance();

		$heavy = self::factory()->user->create();
		$cap   = bb_draft_user_total_max_size();
		$count = (int) ceil( ( $cap + 80000 ) / 40000 );

		for ( $i = 1; $i <= $count; $i++ ) {
			bp_update_user_meta(
				$heavy,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'_draft_saved_at' => 1000 + $i,
					'data'            => array( 'content' => str_repeat( 'x', 40000 ) ),
				)
			);
		}

		$before = array_sum( bb_draft_get_user_meta_sizes( $heavy )['drafts'] );
		$this->assertGreaterThan( $cap, $before, 'Fixture must start the user over the aggregate cap.' );

		$iterations = 0;
		do {
			$iterations++;
			$result = bb_drafts_oneshot_batch( 10 );
		} while ( empty( $result['complete'] ) && $iterations < 50 );

		$after = array_sum( bb_draft_get_user_meta_sizes( $heavy )['drafts'] );

		$this->assertTrue( ! empty( $result['complete'] ), 'The one-shot must converge, not loop forever deferring the aggregate.' );
		$this->assertLessThanOrEqual( $cap, $after, 'Stage 2 must trim the aggregate-oversized user under the cap.' );
		$this->assertTrue( (bool) get_site_option( 'bb_draft_oneshot_done' ), 'Completion must set the durable done marker.' );

		$scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $scheduled ) {
			wp_unschedule_event( $scheduled, 'bb_draft_oneshot' );
		}
		delete_site_option( 'bb_draft_oneshot_done' );
	}

	/**
	 * The unbudgeted (WP-CLI) drain must complete stage 1 AND stage 2 in ONE
	 * call - it does not defer the aggregate, unlike a time-limited slice.
	 */
	public function test_oneshot_budget_zero_completes_in_one_call() {
		$this->isolate_draft_maintenance();

		$heavy = self::factory()->user->create();
		$cap   = bb_draft_user_total_max_size();
		$count = (int) ceil( ( $cap + 80000 ) / 40000 );

		for ( $i = 1; $i <= $count; $i++ ) {
			bp_update_user_meta(
				$heavy,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'_draft_saved_at' => 1000 + $i,
					'data'            => array( 'content' => str_repeat( 'x', 40000 ) ),
				)
			);
		}

		$result = bb_drafts_oneshot_batch( 0 );
		$after  = array_sum( bb_draft_get_user_meta_sizes( $heavy )['drafts'] );

		$this->assertTrue( ! empty( $result['complete'] ), 'The unbudgeted drain must complete in one call.' );
		$this->assertLessThanOrEqual( $cap, $after, 'Stage 2 must run inline for the unbudgeted drain.' );

		delete_site_option( 'bb_draft_oneshot_done' );
	}

	/**
	 * A held lock makes the one-shot back off instead of racing on its state
	 * (reviewer: no concurrency lock on bb_draft_oneshot_state).
	 */
	public function test_oneshot_backs_off_while_the_lock_is_held() {
		$this->isolate_draft_maintenance();

		set_site_transient( 'bb_draft_oneshot_lock', 1, 5 * MINUTE_IN_SECONDS );

		$result = bb_drafts_oneshot_batch( 10 );

		$this->assertNotEmpty( $result['locked'], 'A run finding the lock held must report locked.' );
		$this->assertEmpty( $result['complete'], 'A locked run has not completed the pass.' );

		delete_site_transient( 'bb_draft_oneshot_lock' );

		$scheduled = wp_next_scheduled( 'bb_draft_oneshot' );
		if ( $scheduled ) {
			wp_unschedule_event( $scheduled, 'bb_draft_oneshot' );
		}
	}

	/**
	 * Drive the forum draft handler and RETURN the JSON response body.
	 *
	 * @param string $data_key Primary draft key.
	 * @param array  $data     Primary draft data.
	 * @param array  $all_data Sibling entries (data_key => data).
	 * @return array Decoded JSON response.
	 */
	protected function drive_forum_draft_capture_response( $data_key, $data, $all_data ) {
		$_POST    = array();
		$_REQUEST = array();

		$_REQUEST['draft_topic_reply'] = wp_slash(
			wp_json_encode(
				array(
					'data_key'    => $data_key,
					'object'      => 'topic',
					'post_action' => 'update',
					'data'        => $data,
				)
			)
		);
		$_REQUEST['all_data'] = wp_slash( wp_json_encode( $all_data ) );

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		ob_start();

		try {
			bb_post_topic_reply_draft();
		} catch ( Exception $e ) {
			unset( $e );
		}

		$body = ob_get_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$decoded = json_decode( (string) $body, true );

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * GH1, cap-rejection variant: an over-cap PRIMARY entry must not cost a
	 * sibling its update, and the primary must still report its cap error.
	 *
	 * The unload beacon carries the primary entry plus an all_data array of
	 * siblings. The per-draft byte cap on the primary used to call
	 * wp_send_json_error(), which wp_die()s before the sibling merge ran -
	 * silently discarding a sibling's genuine update while answering with a
	 * cap error scoped only to the primary. The rejection is now a flag: the
	 * request falls through to the sibling merge, then answers with the
	 * primary's error (GH1).
	 */
	public function test_gh1_over_cap_primary_saves_sibling_and_still_reports_error() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $forum_a;
		$sibling_key = 'draft_discussion_' . $forum_b;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$sibling_key => array(
						'data_key'        => $sibling_key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array( 'bbp_topic_content' => 'SIBLING OLD TEXT' ),
					),
				)
			)
		);

		$over_cap = str_repeat( 'A', bb_draft_max_size() + 5000 );

		$response = $this->drive_forum_draft_capture_response(
			$primary_key,
			array( 'bbp_topic_content' => $over_cap ),
			array(
				$primary_key => array( 'bbp_topic_content' => $over_cap ),
				$sibling_key => array( 'bbp_topic_content' => 'SIBLING NEW TEXT' ),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		// The sibling's genuine update survived the primary's rejection.
		$this->assertSame(
			'SIBLING NEW TEXT',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'The sibling update in the same beacon must be saved even when the primary is over-cap.'
		);

		// The over-cap primary was NOT stored.
		$this->assertTrue(
			empty( $stored[ $primary_key ] ),
			'The over-cap primary entry must not be stored.'
		);

		// And the response still reports the primary cap error.
		$this->assertArrayHasKey( 'success', $response, 'The handler must return a JSON response.' );
		$this->assertFalse( $response['success'], 'An over-cap primary must report an error.' );
		$this->assertStringContainsString(
			'too large',
			isset( $response['data']['message'] ) ? $response['data']['message'] : '',
			'The error must carry the per-draft cap message.'
		);
	}

	/**
	 * GH1, attachment-bound variant: an over-BOUND primary must not cost a
	 * sibling its update either.
	 */
	public function test_gh1_over_bound_primary_saves_sibling() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $forum_a;
		$sibling_key = 'draft_discussion_' . $forum_b;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$sibling_key => array(
						'data_key'        => $sibling_key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array( 'bbp_topic_content' => 'SIBLING OLD TEXT' ),
					),
				)
			)
		);

		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		$list = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$list[] = array( 'id' => $this->make_draft_attachment( $user_id ) );
		}

		$response = $this->drive_forum_draft_capture_response(
			$primary_key,
			array(
				'bbp_topic_content' => 'over-bound primary',
				'bbp_media'         => wp_json_encode( $list ),
			),
			array(
				$sibling_key => array( 'bbp_topic_content' => 'SIBLING NEW TEXT' ),
			)
		);

		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'SIBLING NEW TEXT',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'The sibling update must survive an over-bound primary.'
		);
		$this->assertTrue( empty( $stored[ $primary_key ] ), 'The over-bound primary must not be stored.' );
		$this->assertFalse( $response['success'], 'An over-bound primary must report an error.' );
	}

	/**
	 * Snapshots of every bb_draft_oneshot_state write, for the H5 cursor test.
	 *
	 * @var array
	 */
	protected $oneshot_state_writes = array();

	/**
	 * Record a bb_draft_oneshot_state write (option added).
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Stored value.
	 * @return void
	 */
	public function record_oneshot_state_added( $option, $value ) {
		if ( 'bb_draft_oneshot_state' === $option ) {
			$this->oneshot_state_writes[] = $value;
		}
	}

	/**
	 * Record a bb_draft_oneshot_state write (option updated).
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Previous value.
	 * @param mixed  $value     Stored value.
	 * @return void
	 */
	public function record_oneshot_state_updated( $option, $old_value, $value ) {
		if ( 'bb_draft_oneshot_state' === $option ) {
			$this->oneshot_state_writes[] = $value;
		}
	}

	/**
	 * Record a bb_draft_oneshot_state write (network option updated).
	 *
	 * Separate from {@see record_oneshot_state_updated()} because the argument
	 * order differs: `update_site_option` passes the NEW value second, where
	 * `updated_option` passes the old one.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Stored value.
	 * @return void
	 */
	public function record_oneshot_state_site_updated( $option, $value ) {
		if ( 'bb_draft_oneshot_state' === $option ) {
			$this->oneshot_state_writes[] = $value;
		}
	}

	/**
	 * S5: an ordinary autosave of ONE forum draft must leave every SIBLING
	 * entry in the aggregate row byte-identical.
	 *
	 * The handler rewrites the whole row, and its in-memory copy used to mix
	 * slash states: siblings unslashed from the fresh storage read, the
	 * primary entry slashed from the request. update_metadata()'s single
	 * wp_unslash() then stripped a backslash layer from every sibling on
	 * every autosave - `r\u00e9sum\u00e9.pdf` became `ru00e9sumu00e9.pdf` in a
	 * sibling's attachment JSON, and a member-typed `C:\temp` lost its
	 * backslash - corrupting drafts the member never touched, on the hottest
	 * draft write on the site (PROD-9621 S5).
	 *
	 * Driven through BOTH request shapes, because they arrive in different
	 * slash states and the boundary normalisation must make them
	 * indistinguishable past that point (bb-dev §54a-1/§54a-7).
	 */
	public function test_s5_autosave_preserves_sibling_escapes_on_both_transports() {
		foreach ( array( 'beacon', 'nested_array' ) as $transport ) {
			$user_id = self::factory()->user->create();
			$this->set_current_user( $user_id );

			$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
			$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

			$primary_key = 'draft_discussion_' . $forum_a;
			$sibling_key = 'draft_discussion_' . $forum_b;

			$attachment_id = $this->make_draft_attachment( $user_id );

			// Exactly what the fixed write paths store: real \uXXXX escapes in
			// the attachment JSON, real backslashes in the member's text.
			$sibling_json = wp_json_encode(
				array(
					array(
						'id'   => $attachment_id,
						'name' => 'r\u00e9sum\u00e9.pdf',
					),
				)
			);
			$sibling_text = 'sibling text with path C:\\temp\\notes';

			bp_update_user_meta(
				$user_id,
				'bb_user_topic_reply_draft',
				wp_slash(
					array(
						$sibling_key => array(
							'data_key'        => $sibling_key,
							'object'          => 'topic',
							'_draft_saved_at' => time() - 60,
							'data'            => array(
								'bbp_topic_content' => $sibling_text,
								'bbp_media'         => $sibling_json,
							),
						),
					)
				)
			);

			if ( 'beacon' === $transport ) {
				$this->drive_forum_draft_save( $primary_key, array( 'bbp_topic_content' => 'autosave of a different draft' ) );
			} else {
				$this->drive_forum_draft_save_as_nested_array( $primary_key, array( 'bbp_topic_content' => 'autosave of a different draft' ) );
			}

			$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

			// Negative control: the autosave itself must have been written, or
			// this test also passes for a handler that rejects everything.
			$this->assertArrayHasKey( $primary_key, $stored, "[$transport] The autosaved draft must be stored." );

			$this->assertSame(
				$sibling_json,
				$stored[ $sibling_key ]['data']['bbp_media'],
				"[$transport] The sibling's attachment JSON must survive the autosave byte-identical."
			);
			$this->assertSame(
				$sibling_text,
				$stored[ $sibling_key ]['data']['bbp_topic_content'],
				"[$transport] The sibling's text must survive the autosave byte-identical."
			);
		}
	}

	/**
	 * S5/R3: the SAME keystrokes must store the SAME forum draft content on
	 * both transports.
	 *
	 * The in-page XHR posts a nested array (leaves WP-slashed); the unload
	 * beacon posts one JSON string that decodes unslashed. Before the boundary
	 * normalisation the two reached kses and storage in different slash
	 * states, so a member-typed backslash survived one transport and not the
	 * other - which stored draft the member got back depended on which timer
	 * happened to fire last.
	 */
	public function test_s5_forum_draft_content_is_transport_independent() {
		$typed = 'my path is C:\\temp\\notes';

		$stored_by_transport = array();

		foreach ( array( 'beacon', 'nested_array' ) as $transport ) {
			$user_id = self::factory()->user->create();
			$this->set_current_user( $user_id );

			$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
			$data_key = 'draft_discussion_' . $forum_id;

			if ( 'beacon' === $transport ) {
				$this->drive_forum_draft_save( $data_key, array( 'bbp_topic_content' => $typed ) );
			} else {
				$this->drive_forum_draft_save_as_nested_array( $data_key, array( 'bbp_topic_content' => $typed ) );
			}

			$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

			$this->assertArrayHasKey( $data_key, $stored, "[$transport] The draft must be stored." );

			$stored_by_transport[ $transport ] = $stored[ $data_key ]['data']['bbp_topic_content'];

			$this->assertSame(
				$typed,
				$stored[ $data_key ]['data']['bbp_topic_content'],
				"[$transport] Member-typed backslashes must reach storage intact."
			);
		}

		$this->assertSame(
			$stored_by_transport['beacon'],
			$stored_by_transport['nested_array'],
			'Both transports must store identical content for identical keystrokes.'
		);
	}

	/**
	 * GH1: an empty PRIMARY entry must not cost a sibling its update.
	 *
	 * The kept-stored-primary guard used to answer with
	 * wp_send_json_success(), which dies - and the sibling merge over
	 * `all_data` runs later in the handler. The unload beacon replays every
	 * key the tab holds, so a request whose primary happened to be an emptied
	 * reply box still carried a sibling's genuine last-ever save, and the
	 * early exit silently discarded it while reporting success.
	 */
	public function test_gh1_empty_primary_does_not_drop_a_sibling_update() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$primary_key = 'draft_discussion_' . $forum_a;
		$sibling_key = 'draft_discussion_' . $forum_b;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$primary_key => array(
						'data_key'        => $primary_key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array( 'bbp_topic_content' => 'PRIMARY STORED TEXT' ),
					),
					$sibling_key => array(
						'data_key'        => $sibling_key,
						'object'          => 'topic',
						'_draft_saved_at' => time() - 60,
						'data'            => array( 'bbp_topic_content' => 'SIBLING OLD TEXT' ),
					),
				)
			)
		);

		// Unload beacon: the primary composer was emptied, the sibling was
		// genuinely edited on the same page.
		$this->drive_forum_draft_save_with_siblings(
			$primary_key,
			array( 'bbp_topic_content' => '<p><br></p>' ),
			array(
				$primary_key => array( 'bbp_topic_content' => '<p><br></p>' ),
				$sibling_key => array( 'bbp_topic_content' => 'SIBLING NEW TEXT' ),
			)
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'PRIMARY STORED TEXT',
			$stored[ $primary_key ]['data']['bbp_topic_content'],
			'The emptied primary must not overwrite the stored draft (Q12 guard still holds).'
		);
		$this->assertSame(
			'SIBLING NEW TEXT',
			$stored[ $sibling_key ]['data']['bbp_topic_content'],
			'The sibling update in the same request must be written - the kept primary must not end the request early.'
		);
	}

	/**
	 * GH2: the row trim must fit rows whose inner keys are INTEGERS.
	 *
	 * Legacy []-appended rows carry integer inner keys, which PHP serializes
	 * as `i:N;` while the width helper priced them as strings - 4 bytes high
	 * per key. The drifted accounting under-trimmed, and the authoritative
	 * backstop was dead code (it reseeded from the full candidate list, its
	 * first array_shift() returned an already-evicted candidate, and the
	 * isset() check broke the loop). The row came back over budget and the
	 * caller's budget check refused the whole save. 487 of 3,204 swept
	 * budget/row combinations violated the invariant before the fix
	 * (PROD-9621 GH2).
	 *
	 * Property sweep rather than one fixture: the failure lands only when the
	 * budget falls inside the drift margin, and the sweep covers that band
	 * without hand-computing it. Mutation-verified as a PAIR: reverting only
	 * the pricing stays green (the live backstop absorbs the drift), reverting
	 * only the backstop stays green (the pricing is exact), reverting both
	 * goes red - the two fixes are each other's safety net, and this test is
	 * what fails when the net is gone.
	 */
	public function test_gh2_trim_fits_rows_with_integer_inner_keys() {
		for ( $count = 6; $count <= 22; $count += 8 ) {
			$row = array();

			for ( $i = 0; $i < $count; $i++ ) {
				$row[ $i ] = array(
					'_draft_saved_at' => 1000 + $i,
					'data'            => array( 'bbp_reply_content' => str_repeat( 'x', 120 + $i ) ),
				);
			}

			$full_size = strlen( maybe_serialize( $row ) );

			for ( $max_bytes = (int) ( $full_size * 0.2 ); $max_bytes < $full_size; $max_bytes += 7 ) {
				$result = bb_forums_trim_draft_row( $row, 0, 1, $max_bytes );
				$size   = strlen( maybe_serialize( $result['row'] ) );

				// Invariant, asserted on EVERY case: the returned row fits, or
				// nothing evictable remains (the protected key 0 is never a
				// candidate, so a one-entry row is the legal floor).
				$this->assertTrue(
					$size <= $max_bytes || 1 === count( $result['row'] ),
					"Row of {$count} int-keyed drafts trimmed to cap {$max_bytes} came back at {$size} bytes with evictable entries left."
				);
			}
		}
	}

	/**
	 * H4, forum handler: an over-bound attachment list is REFUSED, with the
	 * member's uploads already protected and storage untouched.
	 *
	 * The bound used to array_slice() the list that was then stored, so
	 * entries past it were dropped from the draft AND left unstamped - which
	 * is exactly the predicate the orphan cron hard-deletes. The refusal must
	 * come AFTER the protection pass (BLOCKER-1: a cap must never decide
	 * whether an already-uploaded file survives the cron).
	 */
	public function test_h4_forum_over_bound_attachment_list_is_refused_not_truncated() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		$ids  = array();
		$list = array();

		for ( $i = 0; $i < 3; $i++ ) {
			$id     = $this->make_draft_attachment( $user_id );
			$ids[]  = (int) $id;
			$list[] = array( 'id' => $id );
		}

		$this->drive_forum_draft_save(
			$data_key,
			array(
				'bbp_topic_content' => 'three attachments against a bound of two',
				'bbp_media'         => wp_json_encode( $list ),
			)
		);

		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		// Refused, not truncated: nothing may have been stored.
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertTrue(
			empty( $stored[ $data_key ] ),
			'An over-bound list must refuse the save, never store a truncated draft.'
		);

		// BLOCKER-1: the protection pass ran before the refusal, so the
		// member's uploads within the bound are stamped against the orphan
		// cron even though the save was refused.
		$this->assertSame( '1', (string) get_post_meta( $ids[0], 'bb_media_draft', true ), 'The first upload must be orphan-protected despite the refusal.' );
		$this->assertSame( '1', (string) get_post_meta( $ids[1], 'bb_media_draft', true ), 'The second upload must be orphan-protected despite the refusal.' );
	}

	/**
	 * H4, activity handler: same refusal contract as the forum handler.
	 */
	public function test_h4_activity_over_bound_attachment_list_is_refused_not_truncated() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		add_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		$ids  = array();
		$list = array();

		for ( $i = 0; $i < 3; $i++ ) {
			$id     = $this->make_draft_attachment( $user_id );
			$ids[]  = (int) $id;
			$list[] = array( 'id' => $id );
		}

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => 'three attachments against a bound of two',
				'media'   => $list,
			)
		);

		remove_filter( 'bb_draft_max_attachments_per_type', array( $this, 'filter_draft_attachment_bound_2' ) );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertEmpty( $stored, 'An over-bound list must refuse the save, never store a truncated draft.' );

		$this->assertSame( '1', (string) get_post_meta( $ids[0], 'bb_media_draft', true ), 'The first upload must be orphan-protected despite the refusal.' );
		$this->assertSame( '1', (string) get_post_meta( $ids[1], 'bb_media_draft', true ), 'The second upload must be orphan-protected despite the refusal.' );
	}

	/**
	 * H5: the one-shot must persist its stage-1 cursor after EVERY window.
	 *
	 * Without the per-window persist, an interruption that never reached the
	 * post-loop branches (a fatal inside a heal, a killed worker - and under
	 * WP-CLI, where the budget is 0, those branches never run mid-loop at
	 * all) discarded every completed window and the continuation restarted
	 * the scan from row zero.
	 *
	 * Seeds one row more than a scan window (200) so the loop crosses a
	 * window boundary, then asserts a state write with a mid-scan shape:
	 * cursor advanced, heavy_users still null (stage 1 not yet complete).
	 */
	public function test_h5_oneshot_persists_cursor_after_every_window() {
		$user_id = self::factory()->user->create();

		for ( $i = 1; $i <= 201; $i++ ) {
			bp_update_user_meta(
				$user_id,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'_draft_saved_at' => time(),
					'data'            => array( 'content' => 'tiny' ),
				)
			);
		}

		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_oneshot_done' );

		$this->oneshot_state_writes = array();

		// The product writes this state with update_site_option(). On single site
		// that delegates to update_option() and fires the added_option /
		// updated_option actions; on MULTISITE it writes wp_sitemeta and fires
		// add_site_option / update_site_option instead, so listening only for the
		// single-site pair recorded nothing there and the assertion below failed
		// for a reason that had nothing to do with the behaviour it guards. Watch
		// both pairs so the test means the same thing on both configurations.
		add_action( 'added_option', array( $this, 'record_oneshot_state_added' ), 10, 2 );
		add_action( 'updated_option', array( $this, 'record_oneshot_state_updated' ), 10, 3 );
		add_action( 'add_site_option', array( $this, 'record_oneshot_state_added' ), 10, 2 );
		add_action( 'update_site_option', array( $this, 'record_oneshot_state_site_updated' ), 10, 2 );

		$result = bb_drafts_oneshot_batch( 0 );

		remove_action( 'added_option', array( $this, 'record_oneshot_state_added' ), 10 );
		remove_action( 'updated_option', array( $this, 'record_oneshot_state_updated' ), 10 );
		remove_action( 'add_site_option', array( $this, 'record_oneshot_state_added' ), 10 );
		remove_action( 'update_site_option', array( $this, 'record_oneshot_state_site_updated' ), 10 );

		delete_site_option( 'bb_draft_oneshot_state' );
		delete_site_option( 'bb_draft_oneshot_done' );

		$this->assertNotEmpty( $result['complete'], 'The unbudgeted run must complete.' );

		$mid_scan_cursors = array();

		foreach ( $this->oneshot_state_writes as $state ) {
			if ( is_array( $state ) && ! empty( $state['cursor'] ) && ( ! isset( $state['heavy_users'] ) || null === $state['heavy_users'] ) ) {
				$mid_scan_cursors[] = (int) $state['cursor'];
			}
		}

		// The 201 seeded rows span more than one 200-row window, so a scan that
		// persists after EVERY window writes the cursor at least twice before the
		// post-loop scan_done write. `>= 1` was satisfied by that post-loop write
		// on its own, which is why the per-window persist could be deleted with
		// this test staying green.
		$this->assertGreaterThanOrEqual(
			2,
			count( $mid_scan_cursors ),
			'Stage 1 must persist its cursor after every window, not only once the scan has finished.'
		);

		// The discriminating half: at least one persisted cursor must be an
		// INTERMEDIATE position. Only the final cursor ever being written is
		// exactly the state the fix removed - an interruption (a fatal, an OOM
		// inside a heal, a killed worker) then discards every completed window
		// and the continuation walks the same multi-megabyte rows again. Under
		// WP-CLI, where the budget is 0, a drain that died at 90% restarted at 0%
		// (H5).
		$final_cursor = max( $mid_scan_cursors );

		$this->assertNotEmpty(
			array_filter(
				$mid_scan_cursors,
				function ( $persisted_cursor ) use ( $final_cursor ) {
					return $persisted_cursor < $final_cursor;
				}
			),
			'Stage 1 must persist an INTERMEDIATE cursor mid-scan - writing only the final position means an interruption loses every window already completed.'
		);
	}

	/**
	 * H-2: the referenced-set change token must be DURABLE.
	 *
	 * The sweep captures this token before it scans and re-reads it before it
	 * commits; if the two differ it abstains. That guard only works while a
	 * recorded invalidation cannot disappear underneath it.
	 *
	 * A previous revision stored the token in a site transient, for speed. A
	 * transient shares the object cache the token exists to guard, so eviction or
	 * any wp_cache_flush() could erase it - and when the sweep had ALSO captured
	 * an absent token (a cold start), both reads returned the same empty value,
	 * compared equal, and the sweep committed a set missing a reference added
	 * mid-scan. That releases a stamp a live draft still holds, and the orphan
	 * cron then hard-deletes the member's file.
	 *
	 * So this asserts the property, not the storage: an invalidation must still
	 * be observable after the object cache is flushed out from under it.
	 */
	public function test_referenced_cache_token_survives_an_object_cache_flush() {
		delete_site_option( 'bb_draft_referenced_stamp_ids_token' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids_token' );

		// Production runs with a persistent object cache; this harness does not,
		// and that difference HIDES the regression. Without this, set_site_transient()
		// silently falls back to an option, so a token stored in a transient would
		// survive the flush below and this test would pass against the very storage
		// it exists to reject. Forcing the flag makes the transient path behave the
		// way it does on a real site.
		$was_using_ext_cache = wp_using_ext_object_cache( true );

		bb_draft_invalidate_referenced_cache();

		// Read through the SAME accessor production uses. A test that hard-coded
		// the storage call would keep passing if the token moved somewhere
		// non-durable - the precise regression this test exists to catch.
		$recorded = bb_draft_get_referenced_cache_token();

		$this->assertNotEmpty(
			$recorded,
			'An invalidation must record a token, or the sweep has no change signal at all.'
		);

		wp_cache_flush();

		$this->assertSame(
			$recorded,
			bb_draft_get_referenced_cache_token(),
			'The token MUST survive an object-cache flush. If it does not, a sweep that captured an absent token reads absent again, compares equal, and releases a stamp a live draft still holds.'
		);

		bb_draft_invalidate_referenced_cache();

		$this->assertNotSame(
			$recorded,
			bb_draft_get_referenced_cache_token(),
			'Every invalidation must change the token, or a sweep can commit a set built across a change.'
		);

		wp_using_ext_object_cache( $was_using_ext_cache );
	}

	/**
	 * M-3 (activity half): replacing a draft must not release an attachment a
	 * DIFFERENT meta row still references.
	 *
	 * The bb_draft_release_replaced_attachments() primitive takes the cross-row
	 * retain set as its fifth argument, and the only existing coverage calls that
	 * primitive directly with a hand-supplied array - its own docblock says so. Nothing
	 * locked the handler's obligation to COMPUTE and PASS it, so replacing the
	 * computed set with array() at this call site left the whole suite green
	 * while member files became reapable: the release strips bb_media_draft from
	 * an attachment another row still holds, and
	 * bp_media_delete_orphaned_attachments() hard-deletes it within 6h.
	 *
	 * $only_here is the negative control. Without it this test would also pass
	 * for a build that stopped releasing anything at all, which leaks orphan
	 * protection for ever instead of over-releasing it.
	 */
	public function test_replacing_an_activity_draft_keeps_a_cross_row_attachment_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$shared    = $this->make_draft_attachment( $user_id );
		$only_here = $this->make_draft_attachment( $user_id );

		// Both start protected, exactly as a previous save would have left them.
		update_post_meta( $shared, 'bb_media_draft', 1 );
		update_post_meta( $only_here, 'bb_media_draft', 1 );

		// Row being replaced: an activity draft holding both attachments.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array(
					'media' => array(
						array( 'id' => $shared ),
						array( 'id' => $only_here ),
					),
				),
			)
		);

		// A DIFFERENT meta row - the forum aggregate - still references $shared.
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_' . $forum_id => array(
					'data_key' => 'draft_discussion_' . $forum_id,
					'data'     => array(
						'bbp_topic_content' => 'forum draft still holding it',
						// bbp_* lists are stored as JSON STRINGS, not arrays -
						// bb_draft_collect_attachment_ids() json_decode()s them.
						'bbp_media'         => wp_json_encode( array( array( 'id' => $shared ) ) ),
					),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		// Replace the activity draft with text only: it now holds neither file.
		$this->drive_activity_draft_save( 'draft_user', array( 'content' => 'now text only' ) );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment another draft ROW still references must keep its stamp when this row is replaced - releasing it lets the orphan cron hard-delete a file a live draft points at.'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $only_here, 'bb_media_draft', true ),
			'A replace keeps the stamp of an attachment nothing else references; the orphan-stamp sweep releases it after retention (PROD-9621 V04).'
		);
	}

	/**
	 * M-3 (forum half): the same invariant on the forum replace call site.
	 *
	 * The forum handler passes BOTH a same-row retain set (its surviving inner
	 * entries) and the cross-row set. The same-row half is already covered by
	 * test_replacing_an_inner_draft_keeps_a_sibling_attachment_stamped(); this
	 * locks the cross-row half, which was the untested one.
	 */
	public function test_replacing_a_forum_draft_keeps_a_cross_row_attachment_stamped() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		$shared    = $this->make_draft_attachment( $user_id );
		$only_here = $this->make_draft_attachment( $user_id );

		update_post_meta( $shared, 'bb_media_draft', 1 );
		update_post_meta( $only_here, 'bb_media_draft', 1 );

		// Row being replaced: the forum aggregate, holding both attachments in
		// its single inner entry - so no SAME-row sibling can retain them and
		// only the cross-row set can save $shared.
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$data_key => array(
					'data_key' => $data_key,
					'data'     => array(
						'bbp_topic_content' => 'forum draft original',
						'bbp_media'         => wp_json_encode(
							array(
								array( 'id' => $shared ),
								array( 'id' => $only_here ),
							)
						),
					),
				),
			)
		);

		// A DIFFERENT meta row - an activity draft - still references $shared.
		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array( 'media' => array( array( 'id' => $shared ) ) ),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		// Replace the forum entry with text only: it now holds neither file.
		$this->drive_forum_draft_save( $data_key, array( 'bbp_topic_content' => 'now text only' ) );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'An attachment an activity draft row still references must keep its stamp when the forum row is replaced.'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $only_here, 'bb_media_draft', true ),
			'A replace keeps the stamp of an attachment nothing else references; the orphan-stamp sweep releases it after retention (PROD-9621 V04).'
		);
	}

	/**
	 * H-5: resolving many sibling draft keys must not be one query per key.
	 *
	 * The forum sibling merge calls bb_draft_topic_reply_key_context() per key,
	 * and that resolves each key through get_post() plus, for the reply shape,
	 * two post-meta reads. The aggregate row is capped by BYTES, not by entry
	 * count, so a member holding many small drafts turned a single autosave -
	 * the unload beacon replays every key the tab holds - into one uncached
	 * lookup per draft.
	 *
	 * Asserting a total query count would be brittle, so this asserts the shape
	 * that matters: priming is O(1) in the number of keys, and after it the
	 * per-key resolution issues no queries at all.
	 */
	public function test_sibling_key_resolution_is_batched_not_per_key() {
		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$topic_ids = array();
		for ( $i = 0; $i < 6; $i++ ) {
			$topic_ids[] = self::factory()->post->create(
				array(
					'post_type'   => bbp_get_topic_post_type(),
					'post_parent' => $forum_id,
				)
			);
		}

		$data_keys = array( 'draft_discussion_' . $forum_id );
		foreach ( $topic_ids as $topic_id ) {
			$data_keys[] = 'draft_reply_' . $topic_id;
		}

		// Cold caches: this is the state a fresh request arrives in.
		clean_post_cache( $forum_id );
		foreach ( $topic_ids as $topic_id ) {
			clean_post_cache( $topic_id );
		}

		$before_prime = get_num_queries();
		bb_draft_prime_topic_reply_key_posts( $data_keys );
		$prime_queries = get_num_queries() - $before_prime;

		$this->assertLessThanOrEqual(
			3,
			$prime_queries,
			'Priming 7 keys must be a small fixed number of batched queries, not one per key.'
		);

		// The whole point: with the batch primed, every per-key resolution below
		// must come out of cache.
		$before_resolve = get_num_queries();

		foreach ( $data_keys as $data_key ) {
			$this->assertNotFalse(
				bb_draft_topic_reply_key_context( $data_key ),
				'Priming must not change resolution results - every key here is valid.'
			);
		}

		$this->assertSame(
			0,
			get_num_queries() - $before_resolve,
			'After priming, resolving each sibling key must issue no further queries - that is the N+1 this fix removes.'
		);
	}

	/**
	 * H-4: an autosave that adds no new reference must not move the token.
	 *
	 * The sweep abandons its run whenever the token moves between capture and
	 * commit. Every autosave of a draft that merely KEEPS an attachment used to
	 * move it - an ordinary composer with one photo, ticking for as long as the
	 * member types - so on a busy community the sweep could abstain indefinitely
	 * and `wp bb drafts cleanup` looped forever on `complete => false`.
	 *
	 * The cached set is the authority: if it already holds every attachment the
	 * draft keeps, it is still a superset and there is nothing to invalidate.
	 */
	public function test_invalidation_skips_when_cached_set_already_covers_kept_attachments() {
		delete_site_option( 'bb_draft_referenced_stamp_ids_token' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids_token' );

		$covered   = 4242;
		$uncovered = 4343;

		set_site_transient( 'bb_draft_referenced_stamp_ids', array( $covered => true ) );
		bb_draft_invalidate_referenced_cache( array( $covered ) );
		$token_after_covered = bb_draft_get_referenced_cache_token();

		$this->assertSame(
			'',
			$token_after_covered,
			'A draft keeping only already-referenced attachments must not move the token - that is what starved the sweep.'
		);
		$this->assertSame(
			array( $covered => true ),
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'The cached set must survive too: it is still a superset, so dropping it only forces a needless rescan.'
		);

		// A genuinely NEW reference must still invalidate - this is the half the
		// sweep's correctness depends on, and the F7 trap if it is ever gated on
		// stamp transitions instead of on what the draft keeps.
		bb_draft_invalidate_referenced_cache( array( $covered, $uncovered ) );

		$this->assertNotEmpty(
			bb_draft_get_referenced_cache_token(),
			'An attachment the cached set does not hold MUST move the token, or a mid-scan sweep can commit a non-superset.'
		);
		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'A new reference must drop the cached set.'
		);

		// A caller that cannot enumerate the kept set must still get the
		// unconditional invalidation.
		set_site_transient( 'bb_draft_referenced_stamp_ids', array( $covered => true ) );
		bb_draft_invalidate_referenced_cache();

		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'With no kept-set argument the helper must invalidate unconditionally.'
		);

		// A cache MISS cannot prove the superset, so the token must move even for
		// an attachment that would otherwise look covered - this is the window
		// where the sweep is mid-rebuild with nothing cached.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		delete_site_option( 'bb_draft_referenced_stamp_ids_token' );
		delete_site_transient( 'bb_draft_referenced_stamp_ids_token' );
		bb_draft_invalidate_referenced_cache( array( $covered ) );

		$this->assertNotEmpty(
			bb_draft_get_referenced_cache_token(),
			'On a cache miss the superset cannot be proven, so the invalidation must not be skipped.'
		);
	}

	/**
	 * Feature images must be reclaimable by the nightly sweep.
	 *
	 * A feature image carries its own pair of markers, separate from the ones a
	 * photo carries. The sweep only ever looked for the photo pair, so a feature
	 * image's marker was cleared by the ordinary discard / replace / expiry paths
	 * and by nothing else. Anything those missed - an interrupted request, a
	 * refused save, an evicted row - kept its marker for ever.
	 *
	 * That was survivable while the other plugin deleted these images after six
	 * hours regardless. Now that it correctly leaves marked images alone, an
	 * unreclaimable marker would keep the file alive permanently, so the sweep has
	 * to be able to see them. The two changes only work together.
	 */
	public function test_sweep_reclaims_an_unreferenced_feature_image() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		// A feature image left marked, referenced by no stored draft.
		$stranded = self::factory()->post->create(
			array(
				'post_type'     => 'attachment',
				'post_author'   => $user_id,
				'post_status'   => 'inherit',
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - ( 40 * DAY_IN_SECONDS ) ),
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 40 * DAY_IN_SECONDS ) ),
			)
		);
		update_post_meta( $stranded, 'bb_activity_post_feature_image_saved', '0' );
		update_post_meta( $stranded, 'bb_activity_post_feature_image_draft', 1 );

		// A second one that a live draft DOES reference - the negative control.
		$in_use = self::factory()->post->create(
			array(
				'post_type'     => 'attachment',
				'post_author'   => $user_id,
				'post_status'   => 'inherit',
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - ( 40 * DAY_IN_SECONDS ) ),
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 40 * DAY_IN_SECONDS ) ),
			)
		);
		update_post_meta( $in_use, 'bb_activity_post_feature_image_saved', '0' );
		update_post_meta( $in_use, 'bb_activity_post_feature_image_draft', 1 );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array(
					'bb_activity_post_feature_image' => array( 'id' => $in_use ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame(
			'',
			(string) get_post_meta( $stranded, 'bb_activity_post_feature_image_draft', true ),
			'A feature image no draft references must have its marker released, or the file can never be reclaimed by either plugin.'
		);

		$this->assertSame(
			'1',
			(string) get_post_meta( $in_use, 'bb_activity_post_feature_image_draft', true ),
			'A feature image a live draft still uses must KEEP its marker - releasing it hands the file back to the other plugin to delete.'
		);
	}

	/**
	 * B3-4: the sweep lock must be acquired atomically, not check-then-set.
	 *
	 * Two sweeps - the daily cron and a WP-CLI drain, or two overlapping workers -
	 * could both read "free" in the gap between the check and the set, both
	 * proceed, and then write their own position over the single shared cursor.
	 * The slower one wins, a range is skipped for that cycle, and the sweep
	 * silently does less than it reports.
	 *
	 * With a persistent object cache the acquisition is now one atomic
	 * `wp_cache_add()`, so exactly one caller can win. This forces that
	 * configuration on, because the harness has no persistent cache and would
	 * otherwise exercise the non-atomic fallback and prove nothing.
	 */
	public function test_stamp_sweep_lock_is_acquired_atomically() {
		delete_transient( 'bb_draft_stamp_sweep_lock' );

		$was_using_ext_cache = wp_using_ext_object_cache( true );
		wp_cache_delete( 'bb_draft_stamp_sweep_lock', 'transient' );

		$this->assertTrue(
			bb_draft_acquire_stamp_sweep_lock( 5 * MINUTE_IN_SECONDS ),
			'The first caller must acquire the lock.'
		);

		// Sequentially, a check-then-set behaves identically to an atomic add, so
		// asserting "the second caller loses" proves nothing about atomicity. The
		// race needs the INTERLEAVING reproduced: a competing sweep already holds
		// the lock in the store, while the read that a check-then-set performs
		// still answers "free" - precisely the window between its check and its
		// set. An atomic add consults the store and loses; a check-then-set
		// believes the stale read and proceeds.
		wp_cache_delete( 'bb_draft_stamp_sweep_lock', 'transient' );
		wp_cache_add( 'bb_draft_stamp_sweep_lock', 1, 'transient', 5 * MINUTE_IN_SECONDS );

		add_filter( 'transient_bb_draft_stamp_sweep_lock', '__return_false' );
		$acquired_during_race = bb_draft_acquire_stamp_sweep_lock( 5 * MINUTE_IN_SECONDS );
		remove_filter( 'transient_bb_draft_stamp_sweep_lock', '__return_false' );

		$this->assertFalse(
			$acquired_during_race,
			'A sweep must NOT acquire a lock another sweep already holds, even when its own read says otherwise. Both holding it is what lets them clobber the shared cursor.'
		);

		// And it must not latch: once released the lock is available again, or one
		// crashed sweep disables the feature for ever.
		wp_cache_delete( 'bb_draft_stamp_sweep_lock', 'transient' );
		delete_transient( 'bb_draft_stamp_sweep_lock' );

		$this->assertTrue(
			bb_draft_acquire_stamp_sweep_lock( 5 * MINUTE_IN_SECONDS ),
			'After release the lock must be acquirable again.'
		);

		wp_cache_delete( 'bb_draft_stamp_sweep_lock', 'transient' );
		delete_transient( 'bb_draft_stamp_sweep_lock' );
		wp_using_ext_object_cache( $was_using_ext_cache );
	}

	/**
	 * B6-H1: the referenced-set cache must decline rather than grow unbounded.
	 *
	 * The set aggregates every draft-referenced attachment on the network into one
	 * cache entry. An object cache with a per-item size limit - Memcached's
	 * default is 1 MB - refuses an oversized entry SILENTLY: the write looks like
	 * it worked and every read comes back empty, for ever. That is the ticket's
	 * own failure mode reproduced one tier down, and it would be invisible.
	 *
	 * Above a stated bound the sweep therefore declines to cache. Correctness is
	 * untouched - the set is a performance aid the sweep can always rebuild - so
	 * the assertion is about the cache entry, not about what was released.
	 */
	public function test_referenced_set_cache_declines_when_it_exceeds_the_bound() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		// Force the bound below anything the fixture can produce.
		add_filter( 'bb_draft_referenced_cache_max_ids', array( $this, 'filter_referenced_cache_max_ids_zero_one' ) );

		// Two referenced attachments, so the set is larger than the bound of 1.
		$first  = $this->make_draft_attachment( $user_id );
		$second = $this->make_draft_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key' => 'draft_user',
				'data'     => array(
					'media' => array(
						array( 'id' => $first ),
						array( 'id' => $second ),
					),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		bb_drafts_release_orphaned_draft_stamps( 0 );

		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'An over-bound set must NOT be cached. Writing it lets a size-capped backend refuse it silently, and the cache then never warms again.'
		);

		remove_filter( 'bb_draft_referenced_cache_max_ids', array( $this, 'filter_referenced_cache_max_ids_zero_one' ) );

		// Control: within the bound the set is still cached, so the decline is the
		// exception and not the new normal.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		bb_drafts_release_orphaned_draft_stamps( 0 );

		$this->assertIsArray(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'Within the bound the set must still be cached - otherwise the sweep rescans on every run.'
		);
	}

	/**
	 * Force the referenced-set cache bound down to a single ID.
	 *
	 * @return int The bound.
	 */
	public function filter_referenced_cache_max_ids_zero_one() {
		return 1;
	}

	/**
	 * B3-3: every attachment the STORED row references must end a write stamped.
	 *
	 * The merged row keeps entries for keys this request never decided about,
	 * copied from the fresh read of another tab's work. Their attachments are
	 * referenced by a live stored draft, but they are not in this request's
	 * payload - so a re-stamp filtered by the payload left them unstamped
	 * whenever something had released their stamp meanwhile (a concurrent discard
	 * of that key, which the merge then resurrects). The row then referenced a
	 * file carrying no `bb_media_draft`, and the orphan cron deleted it within
	 * six hours from a draft the member never discarded.
	 *
	 * Simulated deterministically by releasing the stamp out-of-band - which is
	 * exactly the state the concurrent discard leaves behind - and then driving a
	 * save for a DIFFERENT key.
	 */
	public function test_save_restamps_attachments_of_keys_it_did_not_decide() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_a = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$forum_b = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );

		$undecided_key = 'draft_discussion_' . $forum_a;
		$edited_key    = 'draft_discussion_' . $forum_b;

		$stranded = $this->make_draft_attachment( $user_id );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$undecided_key => array(
					'data_key' => $undecided_key,
					'data'     => array(
						'bbp_topic_content' => 'a draft this request never touches',
						'bbp_media'         => wp_json_encode( array( array( 'id' => $stranded ) ) ),
					),
				),
				$edited_key    => array(
					'data_key' => $edited_key,
					'data'     => array( 'bbp_topic_content' => 'original' ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		// The state a concurrent discard leaves behind: the row still references
		// the file, but its stamp is gone.
		delete_post_meta( $stranded, 'bb_media_draft' );

		$this->assertSame(
			'',
			(string) get_post_meta( $stranded, 'bb_media_draft', true ),
			'Precondition: the stamp must actually be absent, or this test proves nothing.'
		);

		// Save a DIFFERENT key. The stranded attachment is in no payload.
		$this->drive_forum_draft_save( $edited_key, array( 'bbp_topic_content' => 'edited' ) );

		$this->assertSame(
			'1',
			(string) get_post_meta( $stranded, 'bb_media_draft', true ),
			'An attachment referenced by an undecided key must be re-stamped by the write - otherwise a live draft points at a file the orphan cron will delete.'
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertArrayHasKey(
			$undecided_key,
			$stored,
			'Negative control: the undecided entry must survive the write it was not part of.'
		);
		$this->assertSame(
			'edited',
			$stored[ $edited_key ]['data']['bbp_topic_content'],
			'Negative control: the edited key must still save.'
		);
	}

	/**
	 * BLOCKER-2: a FAILED scan query must never read as "nothing is referenced".
	 *
	 * `$wpdb->get_results()` returns null when a query fails, `empty( null )` is
	 * true, and the batch reader returned that as `has_more => false` - byte for
	 * byte the same answer as "you have reached the end of the table". The
	 * reference scan then finished normally and returned an EMPTY set, which the
	 * sweep treated as authoritative: it released `bb_media_draft` from every
	 * stamped attachment on the site and cached that answer network-wide for the
	 * TTL. A transient DB error became permanent member-media loss.
	 *
	 * The attachment here is genuinely referenced by a stored draft, so a healthy
	 * sweep keeps its stamp anyway. What this pins is the FAILURE path: with the
	 * query broken the sweep must decline, not decide.
	 */
	public function test_failed_scan_query_does_not_release_stamps() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$attachment = $this->make_stamped_unsaved_attachment( $user_id );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		// Break the scan's windowing query at the wpdb layer, the way a real
		// failure arrives: get_results() yields null and last_error is set.
		add_filter( 'query', array( $this, 'break_draft_scan_query' ) );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'query', array( $this, 'break_draft_scan_query' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->assertSame(
			0,
			(int) $result['released'],
			'A failed scan must release NOTHING. Releasing against an empty set built from a broken query frees every stamp on the site.'
		);
		$this->assertFalse(
			$result['complete'],
			'A failed scan is not a completed pass.'
		);
		$this->assertSame(
			'1',
			(string) get_post_meta( $attachment, 'bb_media_draft', true ),
			'The stamp must survive a failed scan - this is the member-media-loss leg.'
		);
		$this->assertFalse(
			get_site_transient( 'bb_draft_referenced_stamp_ids' ),
			'A set derived from a failed query must NEVER be cached, or the wrong answer is pinned network-wide for the TTL.'
		);
	}

	/**
	 * BLOCKER-2 follow-on: a PERMANENT decline must not become a cron spin.
	 *
	 * Distinguishing a failed query from an exhausted table is the fix; applying
	 * that same treatment to the non-invertible-`bp_get_user_meta_key` decline
	 * would be a NEW bug. `bb_drafts_delete_expired()` reschedules itself a minute
	 * out whenever it reports incomplete, and a filter is either invertible or it
	 * is not - so reporting the decline as "incomplete" would reschedule the pass
	 * every minute, for ever, to do nothing at all.
	 *
	 * Transient failure retries. Permanent decline stops. This pins the second.
	 */
	public function test_non_invertible_meta_key_filter_does_not_schedule_a_retry_spin() {
		$this->isolate_draft_maintenance();

		$existing = wp_next_scheduled( 'bb_draft_cleanup' );
		if ( $existing ) {
			wp_unschedule_event( $existing, 'bb_draft_cleanup' );
		}

		// A filter the code cannot invert: it cannot map a stored key back to the
		// draft it belongs to, so the scan declines rather than guessing.
		add_filter( 'bp_get_user_meta_key', array( $this, 'filter_non_invertible_meta_key' ), 99 );

		$batch = bb_draft_get_rows_batch( 0, 10, false );

		$this->assertTrue(
			! empty( $batch['declined'] ),
			'A non-invertible key filter must be reported as declined, not silently as an empty window.'
		);
		$this->assertTrue(
			empty( $batch['failed'] ),
			'A permanent decline must NOT be reported as a transient failure - that is what turns it into a retry loop.'
		);

		$result = bb_drafts_delete_expired( 0 );

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_non_invertible_meta_key' ), 99 );

		$this->assertTrue(
			$result['complete'],
			'A declined pass must report complete, or it reschedules itself every minute for ever.'
		);
		$this->assertFalse(
			(bool) wp_next_scheduled( 'bb_draft_cleanup' ),
			'A declined pass must not schedule a retry - the condition is permanent and the retry would never stop.'
		);
	}

	/**
	 * A `bp_get_user_meta_key` filter that cannot be inverted.
	 *
	 * Maps every key onto one opaque constant, so a stored key carries no way
	 * back to the draft it came from.
	 *
	 * @param string $key The meta key.
	 * @return string The rewritten key.
	 */
	public function filter_non_invertible_meta_key( $key ) {
		unset( $key );

		return 'bb_opaque_non_invertible_key';
	}

	/**
	 * Break the draft reference scan's windowing query.
	 *
	 * Rewrites it to target a table that does not exist, so wpdb fails it exactly
	 * as it would on a real error: get_results() returns null and last_error is
	 * populated. Scoped by a string only that query carries, so nothing else in
	 * the request is affected.
	 *
	 * @param string $query The query about to run.
	 * @return string The query, rewritten when it is the scan's window read.
	 */
	public function break_draft_scan_query( $query ) {
		global $wpdb;

		if ( false !== strpos( $query, 'LENGTH(meta_value) AS bytes' ) ) {
			return 'SELECT 1 FROM ' . $wpdb->prefix . 'bb_draft_no_such_table_for_tests';
		}

		return $query;
	}

	/**
	 * H-4 livelock: a save DURING the scan must not cost the whole sweep.
	 *
	 * The sweep used to abstain outright whenever the change token moved while it
	 * scanned. That was safe but unreachable on the sites it was written for: the
	 * cached set is cold exactly when the sweep needs to rebuild it, every
	 * attachment-bearing save network-wide bumps the token while it is cold, and
	 * the scan takes minutes - so the sweep abstained on every run, for ever, and
	 * the stamps it exists to reclaim accumulated without bound.
	 *
	 * The replacement records references added during the scan window and unions
	 * them into the result, which is a provable superset without requiring the
	 * scan to be atomic. This asserts both halves: the concurrent reference is
	 * protected, AND the run still makes progress instead of abstaining.
	 */
	public function test_reference_added_during_scan_is_protected_without_abstaining() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$concurrent = 778899;

		// Simulate the sweep having opened its recording window and started
		// scanning: the cache is cold, exactly as it is on a real rebuild.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );
		bb_draft_reference_scan_begin();

		$this->assertTrue(
			bb_draft_reference_scan_is_active(),
			'The scan window must be open, or nothing records and the union cannot work.'
		);

		// A member saves a draft mid-scan, keeping an attachment whose draft row
		// the scan's cursor has already passed.
		bb_draft_invalidate_referenced_cache( array( $concurrent ) );

		$pending = bb_draft_peek_pending_reference_ids();

		$this->assertContains(
			$concurrent,
			$pending['ids'],
			'A reference added during the scan MUST be recorded - it is the only thing that can repair a set the cursor already walked past.'
		);
		$this->assertFalse(
			$pending['overflow'],
			'One reference must not trip the ledger cap.'
		);

		// Closing the window hands the ledger over and stops recording.
		$closed = bb_draft_reference_scan_end();

		$this->assertContains( $concurrent, $closed['ids'], 'Closing the window must return what it recorded.' );
		$this->assertFalse(
			bb_draft_reference_scan_is_active(),
			'The window must be closed afterwards, or the ledger grows for ever.'
		);

		// Outside a scan window nothing is recorded - the next scan reads the
		// drafts straight from the database, so there is nothing to carry.
		bb_draft_invalidate_referenced_cache( array( 112233 ) );

		$this->assertEmpty(
			bb_draft_peek_pending_reference_ids()['ids'],
			'Outside a scan window the ledger must stay empty, or it grows unbounded on every save.'
		);
	}

	/**
	 * H-4: a ledger that overflows must abstain, not silently under-collect.
	 *
	 * The union is only a provable superset while everything added during the
	 * window was recorded. Past the cap it is not, and the safe answer is the old
	 * conservative one - release nothing - reported distinguishably so the WP-CLI
	 * command can retry rather than treat it as "nothing left to do".
	 */
	public function test_pending_reference_ledger_overflow_is_reported_not_swallowed() {
		bb_draft_reference_scan_begin();

		// One id past the cap.
		$ids = range( 1, BB_DRAFT_PENDING_REFERENCE_CAP + 1 );
		bb_draft_record_pending_reference_ids( $ids );

		$pending = bb_draft_peek_pending_reference_ids();

		$this->assertTrue(
			$pending['overflow'],
			'Crossing the cap must be reported, or the sweep releases against a set it cannot prove is a superset.'
		);

		// Once overflowed it must stay overflowed for the window - it cannot
		// become provable again by recording more.
		bb_draft_record_pending_reference_ids( array( 999999 ) );

		$this->assertTrue(
			bb_draft_peek_pending_reference_ids()['overflow'],
			'Overflow must latch for the window.'
		);

		bb_draft_reference_scan_end();
	}

	/**
	 * H-5: a scalar `all_data` must not fatal the forum draft handler.
	 *
	 * `all_data` is json_decode()d at the request boundary, and a scalar JSON
	 * document ("5", "true", "\"x\"") decodes to a scalar while every consumer
	 * below assumes an array. The sibling-merge loop tolerated that with a
	 * warning; array_intersect_key() does not - on PHP 8 it raises
	 * `TypeError: Argument #1 ($array) must be of type array`, a fatal on an
	 * ordinary authenticated request.
	 *
	 * It lands AFTER attachment stamping and BEFORE the row write, so the cost is
	 * not just a 500: the member's draft is lost and its stamps are left orphaned.
	 * Narrowing at the boundary is what this locks.
	 */
	public function test_scalar_all_data_does_not_fatal_the_forum_handler() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$data_key = 'draft_discussion_' . $forum_id;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$data_key => array(
					'data_key' => $data_key,
					'data'     => array( 'bbp_topic_content' => 'stored original' ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		foreach ( array( '5', 'true', '"a string"' ) as $scalar_json ) {
			$_POST    = array();
			$_REQUEST = array();

			$_REQUEST['draft_topic_reply'] = wp_slash(
				wp_json_encode(
					array(
						'data_key'    => $data_key,
						'object'      => 'topic',
						'post_action' => 'update',
						'data'        => array( 'bbp_topic_content' => 'updated body' ),
					)
				)
			);
			// The crafted part: a scalar JSON document where an object is expected.
			$_REQUEST['all_data'] = wp_slash( $scalar_json );

			// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
			$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
			$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
			// phpcs:enable WordPress.Security.NonceVerification

			add_filter( 'wp_doing_ajax', '__return_true' );
			add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

			$fatal = '';

			ob_start();
			try {
				bb_post_topic_reply_draft();
			} catch ( Throwable $e ) {
				// Only the handler's own exit is expected; see the H-1 test for why
				// this catches Throwable rather than Error.
				if ( ! ( $e instanceof Exception && 'draft-handler-exit' === $e->getMessage() ) ) {
					$fatal = get_class( $e ) . ': ' . $e->getMessage();
				}
			}
			ob_end_clean();

			remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
			remove_filter( 'wp_doing_ajax', '__return_true' );

			$this->assertSame(
				'',
				$fatal,
				sprintf( 'A scalar all_data (%s) must be narrowed at the boundary, not reach array_intersect_key().', $scalar_json )
			);
		}

		// Negative control: the primary draft still saved, so the narrowing did not
		// simply abort the request before it did any work.
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'updated body',
			$stored[ $data_key ]['data']['bbp_topic_content'],
			'The primary entry must still save - narrowing all_data must not cost the member their draft.'
		);
	}

	/**
	 * H-1: a non-scalar data_key must not reach the array-key writes.
	 *
	 * The forum handler uses data_key as an array KEY on the member's stored row
	 * (isset/unset/assignment). An array there is an illegal offset type, which
	 * on PHP 8 is a fatal TypeError, not the notice the (string) cast alone
	 * raises. The authorization gate does not stop it: a primary rejection is
	 * deliberately recorded rather than thrown, so the request carries the bad
	 * key past the gate and into those writes.
	 *
	 * The handler must coerce the key at the boundary, reject it as an unusable
	 * shape, and leave the member's existing drafts untouched.
	 */
	public function test_non_scalar_data_key_is_coerced_and_rejected_without_fatal() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum_id = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$topic_id = self::factory()->post->create(
			array(
				'post_type'   => bbp_get_topic_post_type(),
				'post_parent' => $forum_id,
			)
		);

		$existing_key = 'draft_reply_' . $topic_id;

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				$existing_key => array(
					'data_key'        => $existing_key,
					'data'            => array( 'bbp_reply_content' => 'reply original' ),
					'_draft_saved_at' => time() - 60,
				),
			)
		);

		$_POST    = array();
		$_REQUEST = array();

		// XHR transport: a crafted nested array, i.e. draft_topic_reply[data_key][]=x.
		$_REQUEST['draft_topic_reply'] = array(
			'data_key'    => array( $existing_key ),
			'object'      => 'reply',
			'post_action' => 'update',
			'data'        => array( 'bbp_reply_content' => 'reply overwritten' ),
		);

		// phpcs:disable WordPress.Security.NonceVerification -- this test drives the handler that performs the verification.
		$_POST['_wpnonce_post_topic_reply_draft'] = wp_create_nonce( 'post_topic_reply_draft_data' );
		$_REQUEST                                 = array_merge( $_REQUEST, $_POST );
		// phpcs:enable WordPress.Security.NonceVerification

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );

		$fatal = '';

		ob_start();
		try {
			bb_post_topic_reply_draft();
		} catch ( Throwable $e ) {
			// The handler's own exit is the one throw expected here;
			// filter_draft_die_handler() raises it to make wp_send_json_*()
			// catchable. ANY other throw is the defect.
			//
			// Catching Throwable rather than Error is deliberate. In production
			// the uncoerced key reaches the array-key writes and raises a
			// TypeError, but under this suite convertWarningsToExceptions turns
			// the earlier "Array to string conversion" warning into an
			// ErrorException first - so a test that caught only Error would
			// swallow that as a plain Exception and pass against the very code
			// it is meant to gate.
			if ( ! ( $e instanceof Exception && 'draft-handler-exit' === $e->getMessage() ) ) {
				$fatal = get_class( $e ) . ': ' . $e->getMessage();
			}
		}
		ob_end_clean();

		remove_filter( 'wp_die_ajax_handler', array( $this, 'filter_draft_die_handler' ), 99 );
		remove_filter( 'wp_doing_ajax', '__return_true' );

		$this->assertSame(
			'',
			$fatal,
			'A non-scalar data_key must not raise a PHP Error - it must be coerced at the boundary and rejected as an unusable key shape.'
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertSame(
			'reply original',
			$stored[ $existing_key ]['data']['bbp_reply_content'],
			'The rejected request must leave the member\'s existing draft untouched.'
		);

		$this->assertArrayNotHasKey(
			'',
			$stored,
			'The coerced empty key must never be written as a draft of its own.'
		);
	}
	/**
	 * Ordered log of the two writes an accepted draft save makes: the usermeta
	 * row and the referenced-cache token.
	 *
	 * Ordering is the whole point, so both are recorded into ONE array in the
	 * order they actually land. An "it happened" assertion is true in BOTH
	 * orderings, which is exactly how a token bump moved back in front of the
	 * row write without a single test noticing.
	 *
	 * @var string[]
	 */
	protected $draft_write_order = array();

	/**
	 * Which usermeta key counts as the draft row write for the ordering log.
	 *
	 * @var string
	 */
	protected $draft_write_order_meta_key = '';

	/**
	 * Record the draft ROW write into the ordering log.
	 *
	 * Bound to both added_user_meta and updated_user_meta: a first save adds the
	 * row and every later one updates it, and only one of the two fires.
	 *
	 * @param int    $meta_id   Meta ID.
	 * @param int    $object_id User ID.
	 * @param string $meta_key  Meta key.
	 * @return void
	 */
	public function record_draft_row_meta_write( $meta_id, $object_id, $meta_key ) {
		if ( '' !== $this->draft_write_order_meta_key && $this->draft_write_order_meta_key === $meta_key ) {
			$this->draft_write_order[] = 'meta';
		}
	}

	/**
	 * Record the referenced-cache TOKEN write into the ordering log (2-arg form).
	 *
	 * Serves added_option, add_site_option and update_site_option, all of which
	 * pass the option name first and the NEW value second.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Stored value.
	 * @return void
	 */
	public function record_referenced_token_write( $option, $value ) {
		if ( 'bb_draft_referenced_stamp_ids_token' === $option ) {
			$this->draft_write_order[] = 'token';
		}
	}

	/**
	 * Record the referenced-cache TOKEN write into the ordering log (3-arg form).
	 *
	 * Separate from {@see record_referenced_token_write()} because
	 * `updated_option` passes the OLD value second, where the site-option
	 * actions pass the new one.
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Previous value.
	 * @param mixed  $value     Stored value.
	 * @return void
	 */
	public function record_referenced_token_write_updated( $option, $old_value, $value ) {
		if ( 'bb_draft_referenced_stamp_ids_token' === $option ) {
			$this->draft_write_order[] = 'token';
		}
	}

	/**
	 * Start recording the draft-row / token write order.
	 *
	 * Both option pairs are watched because the product writes the token with
	 * update_site_option(): on single site that delegates to update_option() and
	 * fires added_option / updated_option, while on MULTISITE it writes
	 * wp_sitemeta and fires add_site_option / update_site_option instead - with a
	 * different argument order.
	 *
	 * @param string $meta_key The draft usermeta key this request writes.
	 * @return void
	 */
	protected function start_recording_draft_write_order( $meta_key ) {
		$this->draft_write_order          = array();
		$this->draft_write_order_meta_key = $meta_key;

		add_action( 'added_user_meta', array( $this, 'record_draft_row_meta_write' ), 10, 3 );
		add_action( 'updated_user_meta', array( $this, 'record_draft_row_meta_write' ), 10, 3 );
		add_action( 'added_option', array( $this, 'record_referenced_token_write' ), 10, 2 );
		add_action( 'updated_option', array( $this, 'record_referenced_token_write_updated' ), 10, 3 );
		add_action( 'add_site_option', array( $this, 'record_referenced_token_write' ), 10, 2 );
		add_action( 'update_site_option', array( $this, 'record_referenced_token_write' ), 10, 2 );
	}

	/**
	 * Stop recording the draft-row / token write order.
	 *
	 * @return void
	 */
	protected function stop_recording_draft_write_order() {
		remove_action( 'added_user_meta', array( $this, 'record_draft_row_meta_write' ), 10 );
		remove_action( 'updated_user_meta', array( $this, 'record_draft_row_meta_write' ), 10 );
		remove_action( 'added_option', array( $this, 'record_referenced_token_write' ), 10 );
		remove_action( 'updated_option', array( $this, 'record_referenced_token_write_updated' ), 10 );
		remove_action( 'add_site_option', array( $this, 'record_referenced_token_write' ), 10 );
		remove_action( 'update_site_option', array( $this, 'record_referenced_token_write' ), 10 );

		$this->draft_write_order_meta_key = '';
	}

	/**
	 * Assert the referenced-cache token was bumped AFTER the draft row write.
	 *
	 * The reference only exists once the draft is STORED. Bumping the token (and
	 * dropping the cached referenced-set) before the write leaves a window in
	 * which a running sweep can rebuild its set from a table that does not yet
	 * contain this draft, and then pin that set - missing this attachment - for
	 * the whole cache TTL. The sweep releases the stamp, and the pre-existing
	 * 6-hour orphan cron hard-deletes a file out of a draft the member is still
	 * writing.
	 *
	 * The LAST token write is compared against the LAST row write so the
	 * assertion means "a bump follows the write", which is the property, rather
	 * than depending on how many of either a given payload happens to produce.
	 *
	 * @param string $message Failure message.
	 * @return void
	 */
	protected function assert_token_bump_follows_the_row_write( $message ) {
		$meta_indexes  = array_keys( $this->draft_write_order, 'meta', true );
		$token_indexes = array_keys( $this->draft_write_order, 'token', true );

		$this->assertNotEmpty( $meta_indexes, 'Premise: the handler must have written the draft row.' );
		$this->assertNotEmpty( $token_indexes, 'Premise: the handler must have bumped the referenced-cache token.' );

		$this->assertGreaterThan( max( $meta_indexes ), max( $token_indexes ), $message );

		// max() alone only proves that SOME bump follows the write. It stays true
		// if a second, pre-write invalidation is ADDED alongside the correct one -
		// and a pre-write bump is exactly the window this asserts against, because
		// it lets a sweep re-cache a set that is missing the new reference and pin
		// it for the whole TTL. Assert that NO bump precedes the write either.
		$this->assertGreaterThan(
			max( $meta_indexes ),
			min( $token_indexes ),
			$message . ' (no invalidation may precede the row write either)'
		);
	}

	/**
	 * M8 (activity leg): a save the per-draft cap REFUSES must still protect the
	 * uploads its payload carried.
	 *
	 * BLOCKER-1: the caps judge the draft's TEXT; they must never decide whether
	 * a file the member already uploaded survives the 6-hour orphan cron. The
	 * composer uploads first and autosaves after, so by the time the cap refuses
	 * the file is already on disk with `bp_media_saved = 0` - and unstamped is
	 * exactly what bp_media_delete_orphaned_attachments() hard-deletes.
	 *
	 * The forum leg of this is
	 * {@see test_size_capped_save_still_protects_uploaded_attachments()}. This is
	 * the ACTIVITY composer - the busiest draft writer on a community - which had
	 * no coverage at all: moving its protection pass behind the size check left
	 * the whole suite green.
	 *
	 * Mutation check: skip bb_draft_protect_payload_attachments() in
	 * bp-templates/bp-nouveau/includes/activity/ajax.php when the payload is
	 * already over bb_draft_max_size(), and this goes red.
	 */
	public function test_size_capped_activity_save_still_protects_uploaded_attachments() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$mine     = $this->make_draft_attachment( $user_id );
		$somebody = $this->make_draft_attachment( self::factory()->user->create() );

		$rejected = '';
		$cb       = function ( $uid, $k, $size, $reason ) use ( &$rejected ) {
			$rejected = $reason;
		};
		add_action( 'bb_draft_cap_rejected', $cb, 10, 4 );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				// Over the 100 KB per-draft cap, which refuses before the draft
				// is ever stored.
				'content' => str_repeat( 'x', 150 * KB_IN_BYTES ),
				'media'   => array( array( 'id' => $mine ), array( 'id' => $somebody ) ),
			)
		);

		remove_action( 'bb_draft_cap_rejected', $cb, 10 );

		// Premise: the cap really did refuse. Without this the test would pass
		// for a build that simply accepted the oversized draft.
		$this->assertSame( 'per_draft', $rejected, 'The oversized activity draft must still be refused - the fix must not weaken the cap.' );
		$this->assertSame( '', (string) bp_get_user_meta( $user_id, 'draft_user', true ), 'Premise: a refused save stores no draft, so nothing else can release these stamps.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $mine, 'bb_media_draft', true ),
			'A refused activity save must still protect the uploads it carried, or the orphan cron deletes the member files.'
		);

		$this->assertSame(
			'',
			(string) get_post_meta( $somebody, 'bb_media_draft', true ),
			'Protection is per owner - a crafted payload must not stamp another member attachment.'
		);
	}

	/**
	 * M9 / L7: disposing ONE inner forum draft must not release a stamp a
	 * DIFFERENT usermeta row still references.
	 *
	 * bb_draft_dispose() has three release branches and only two were covered:
	 * the whole-row branch ({@see test_dispose_keeps_a_stamp_a_different_row_still_references()})
	 * and the batch path bb_draft_dispose_forum_inner_keys()
	 * ({@see test_forum_inner_dispose_keeps_a_stamp_another_row_references()}).
	 * The INNER-KEY branch of bb_draft_dispose() is the one the member's own
	 * discard, the per-user budget eviction and the healer all route through, and
	 * its cross-row retain set could be dropped with the suite staying green.
	 *
	 * The composer carries an upload across composers, so one attachment being
	 * referenced by both a forum inner draft and an activity/group draft is
	 * ordinary use, not a crafted payload.
	 *
	 * Mutation check: pass array() instead of
	 * bb_draft_collect_other_referenced_ids() to bb_draft_unstamp_attachments()
	 * in the inner-key branch of bb_draft_dispose(), and this goes red.
	 */
	public function test_disposing_one_inner_forum_draft_keeps_a_stamp_another_row_references() {
		$user_id = self::factory()->user->create();

		$shared = $this->make_stamped_unsaved_attachment( $user_id );

		// Referenced by a GROUP activity row AND by one inner forum draft. The
		// surviving forum sibling deliberately holds NO attachment, so the
		// same-row retain set cannot be what protects it.
		bp_update_user_meta( $user_id, 'draft_group_5', array( 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_discussion_9' => array(
					'data_key' => 'draft_discussion_9',
					'data'     => array( 'bbp_media' => wp_json_encode( array( array( 'id' => $shared ) ) ) ),
				),
				'draft_discussion_7' => array(
					'data_key' => 'draft_discussion_7',
					'data'     => array( 'bbp_reply_content' => 'a sibling with no uploads' ),
				),
			)
		);
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->assertTrue(
			bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft', 'draft_discussion_9' ),
			'Premise: the inner draft must actually have been disposed.'
		);

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayNotHasKey( 'draft_discussion_9', $stored, 'Premise: the disposed inner draft must be gone from the row.' );
		$this->assertArrayHasKey( 'draft_discussion_7', $stored, 'Premise: the sibling inner draft must survive.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'Disposing one inner forum draft must not release a stamp a DIFFERENT stored row still references (L7).'
		);

		// And it is a retain, not a blanket leak: once the last row that
		// references it goes, the stamp is released as before.
		bb_draft_dispose( $user_id, 'draft_group_5' );

		$this->assertSame(
			'',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'Once no stored draft references it, the stamp must still be released.'
		);
	}

	/**
	 * The attachment ID a sweep filter records as a concurrent reference.
	 *
	 * @var int
	 */
	protected $mid_sweep_reference_id = 0;

	/**
	 * Test hook: record a reference for {@see $mid_sweep_reference_id} exactly as
	 * a reference-keeping save does, and return the batch size unchanged.
	 *
	 * Attaching it to the scan batch-size filter or the release batch-size filter
	 * simulates a real save landing at that phase of the sweep. Unlike
	 * {@see bump_referenced_token_return()} this uses the ENUMERATED form, which
	 * is what the ledger can prove a superset from - so the sweep must protect
	 * the attachment WITHOUT abstaining.
	 *
	 * @param int $batch_size The filtered batch size.
	 * @return int The same batch size.
	 */
	public function record_reference_during_sweep( $batch_size ) {
		if ( $this->mid_sweep_reference_id ) {
			bb_draft_invalidate_referenced_cache( array( $this->mid_sweep_reference_id ) );
		}

		return $batch_size;
	}

	/**
	 * M13b (scan fold): a reference recorded while the SCAN runs must be folded
	 * into the set before it is cached.
	 *
	 * The scan walks the draft rows with a cursor, so a draft saved after the
	 * cursor passed it contributes nothing to the scan result. The ledger records
	 * it and the post-scan fold repairs the set - and the repaired set is what
	 * gets cached network-wide for the TTL. Without the fold the run itself still
	 * looks correct (the release loop's own fold covers it one level down), but
	 * the SEEDED CACHE is missing the reference, and every later sweep that reads
	 * that warm cache - with a fresh, empty ledger - releases the stamp of an
	 * attachment a live draft holds. The orphan cron then hard-deletes the
	 * member's file.
	 *
	 * So the cached set is asserted directly, not just the outcome of this run:
	 * that is the half of the behaviour the sibling fold cannot stand in for.
	 *
	 * Mutation check: drop the `foreach ( $pending['ids'] ... )` fold before the
	 * set_site_transient() in bb_drafts_release_orphaned_draft_stamps(), and this
	 * goes red.
	 */
	public function test_reference_added_during_the_scan_is_folded_into_the_cached_set() {
		$this->isolate_draft_maintenance();

		$user_id  = self::factory()->user->create();
		$mid_scan = $this->make_stamped_unsaved_attachment( $user_id );

		// Cold cache: the scan (and its fold) must actually run.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		$this->mid_sweep_reference_id = $mid_scan;

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		add_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'record_reference_during_sweep' ) );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'record_reference_during_sweep' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->mid_sweep_reference_id = 0;

		// Premise: the enumerated ledger must let the run finish rather than fall
		// back to abstaining - abstaining would make the cache assertion vacuous.
		$this->assertTrue( (bool) $result['complete'], 'An enumerated mid-scan reference must not cost the whole run (H-4 livelock).' );
		$this->assertSame( 0, $result['released'], 'The concurrently referenced attachment must not be released.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $mid_scan, 'bb_media_draft', true ),
			'A reference added during the scan must keep its stamp.'
		);

		$cached = get_site_transient( 'bb_draft_referenced_stamp_ids' );

		$this->assertIsArray( $cached, 'Premise: a completed scan must seed the network-wide referenced-set cache.' );
		$this->assertArrayHasKey(
			$mid_scan,
			$cached,
			'The CACHED set must carry the mid-scan reference. A cache missing it is pinned for the whole TTL, and the next sweep - with an empty ledger - releases a stamp a live draft still holds.'
		);
	}

	/**
	 * M13b (release-loop fold): a reference recorded while the RELEASE LOOP runs
	 * must be folded in before the next batch is judged.
	 *
	 * The referenced set is fixed before the loop starts, so a save that lands
	 * mid-drain exists nowhere but the ledger - and `wp bb drafts cleanup` drains
	 * the whole candidate set in one unbudgeted call, which on a large library is
	 * minutes of drain during which members keep composing.
	 *
	 * Driven with a WARM cache on purpose: that skips the scan branch entirely,
	 * so the post-scan fold cannot stand in for this one and the assertion is
	 * about the release loop alone.
	 *
	 * Mutation check: drop the `foreach ( $batch_pending['ids'] ... )` fold at the
	 * top of the release-loop batch, and this goes red.
	 */
	public function test_reference_added_during_the_release_loop_is_folded_in() {
		$this->isolate_draft_maintenance();

		$user_id     = self::factory()->user->create();
		$mid_release = $this->make_stamped_unsaved_attachment( $user_id );

		// A warm cache that does NOT cover this attachment: the scan is skipped,
		// so only the release loop's own fold can protect it.
		set_site_transient( 'bb_draft_referenced_stamp_ids', array( 999999 => true ) );

		$this->mid_sweep_reference_id = $mid_release;
		$this->reference_scans        = 0;

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		add_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'count_reference_scan' ) );
		add_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'record_reference_during_sweep' ) );

		$result = bb_drafts_release_orphaned_draft_stamps( 0 );

		remove_filter( 'bb_draft_stamp_sweep_batch_size', array( $this, 'record_reference_during_sweep' ) );
		remove_filter( 'bb_draft_reference_scan_batch_size', array( $this, 'count_reference_scan' ) );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$this->mid_sweep_reference_id = 0;

		// Premise: the warm cache really did skip the scan, so the post-scan fold
		// played no part in this run.
		$this->assertSame( 0, $this->reference_scans, 'Premise: a warm cache must skip the reference scan.' );

		$this->assertSame( 0, $result['released'], 'A reference recorded mid-release must protect that attachment in the very next batch.' );
		$this->assertSame(
			'1',
			(string) get_post_meta( $mid_release, 'bb_media_draft', true ),
			'A save that lands while the sweep is draining must keep its attachment stamped - the ledger is the only record of it, so a missing fold hands the orphan cron a live draft file.'
		);
	}

	/**
	 * M18: the forum save must bump the referenced-cache token AFTER it writes
	 * the draft row, not before.
	 *
	 * Asserted as an ORDERING, because both orderings pass an "it was
	 * invalidated" assertion - which is precisely why this could be moved in
	 * front of the write with the suite staying green. Before the write, the
	 * cache drop and token bump describe a draft that is not in the table yet: a
	 * sweep can rebuild its referenced set in that window, miss this attachment,
	 * and - since the token no longer moves afterwards - cache that set for the
	 * full TTL.
	 *
	 * Mutation check: move the bb_draft_invalidate_referenced_cache() call in
	 * bp-forums/core/actions.php above the bp_update_user_meta() row write, and
	 * this goes red.
	 */
	public function test_forum_draft_save_bumps_the_referenced_token_after_the_row_write() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$forum = self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		$mine  = $this->make_draft_attachment( $user_id );

		// Cold cache, so the helper cannot short-circuit on a set that already
		// covers this attachment.
		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		$this->start_recording_draft_write_order( 'bb_user_topic_reply_draft' );

		$this->drive_forum_draft_save(
			'draft_discussion_' . $forum,
			array(
				'bbp_topic_content' => 'a forum draft holding one upload',
				'bbp_media'         => wp_json_encode( array( array( 'id' => $mine ) ) ),
			)
		);

		$this->stop_recording_draft_write_order();

		// Premise: the save was accepted and the attachment really is referenced
		// by the STORED row.
		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayHasKey( 'draft_discussion_' . $forum, $stored, 'Premise: the draft row must have been written.' );
		$this->assertSame( '1', (string) get_post_meta( $mine, 'bb_media_draft', true ), 'Premise: the kept attachment must be stamped.' );

		$this->assert_token_bump_follows_the_row_write(
			'The forum save must drop the referenced-set cache AFTER the row write - before it, a sweep can rebuild and pin a set that does not yet contain this draft.'
		);
	}

	/**
	 * M19: the activity save must bump the referenced-cache token AFTER it writes
	 * the draft row, not before.
	 *
	 * Same contract and same failure as the forum leg
	 * ({@see test_forum_draft_save_bumps_the_referenced_token_after_the_row_write()}),
	 * on the busiest draft writer on a community. The two handlers state in their
	 * comments that they match each other's order, so both are pinned rather than
	 * leaving one to drift.
	 *
	 * Mutation check: move the bb_draft_invalidate_referenced_cache() call in
	 * bp-templates/bp-nouveau/includes/activity/ajax.php above the
	 * bp_update_user_meta() row write, and this goes red.
	 */
	public function test_activity_draft_save_bumps_the_referenced_token_after_the_row_write() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$mine = $this->make_draft_attachment( $user_id );

		delete_site_transient( 'bb_draft_referenced_stamp_ids' );

		$this->start_recording_draft_write_order( 'draft_user' );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => 'an activity draft holding one upload',
				'media'   => array( array( 'id' => $mine ) ),
			)
		);

		$this->stop_recording_draft_write_order();

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );
		$this->assertSame( 'an activity draft holding one upload', $stored['data']['content'], 'Premise: the draft row must have been written.' );
		$this->assertSame( '1', (string) get_post_meta( $mine, 'bb_media_draft', true ), 'Premise: the kept attachment must be stamped.' );

		$this->assert_token_bump_follows_the_row_write(
			'The activity save must drop the referenced-set cache AFTER the row write - before it, a sweep can rebuild and pin a set that does not yet contain this draft.'
		);
	}

	/**
	 * A budget eviction holds the draft before it removes the row, so a
	 * request that dies right after the row went (a fatal, a killed worker)
	 * still leaves the draft in the hold for the next hand-back.
	 */
	public function test_budget_eviction_holds_the_draft_before_removing_the_row() {
		$user_id = self::factory()->user->create();
		$oldest  = array(
			'data_key'        => 'draft_group_1',
			'data'            => array( 'content' => 'Oldest draft ' . str_repeat( 'a', 200 ) ),
			'_draft_saved_at' => 100,
		);

		bp_update_user_meta( $user_id, 'draft_group_1', $oldest );

		$cap = function () {
			return 400;
		};

		$held_when_removed = null;
		$die_after_delete  = function ( $meta_ids, $object_id, $meta_key ) use ( $user_id, &$held_when_removed ) {
			if ( (int) $object_id !== $user_id || bp_get_user_meta_key( 'draft_group_1' ) !== $meta_key ) {
				return;
			}

			// The hold and its overflow: this test's small budget also caps the hold.
			$held_when_removed = array_key_exists( 'draft_group_1', array_merge( bb_draft_get_evicted_overflow( $user_id, true ), bb_draft_get_evicted_hold( $user_id ) ) );

			// The request dies between removing the row and anything after it.
			throw new RuntimeException( 'request killed after the row was removed' );
		};

		add_filter( 'bb_draft_user_total_max_size', $cap );
		add_action( 'deleted_user_meta', $die_after_delete, 10, 3 );

		$died = false;

		try {
			bb_draft_enforce_user_budget( $user_id, 'draft_user', 400 );
		} catch ( RuntimeException $e ) {
			$died = true;
		}

		remove_action( 'deleted_user_meta', $die_after_delete, 10 );
		remove_filter( 'bb_draft_user_total_max_size', $cap );

		$this->assertTrue( $died, 'Premise: the request died right after the row was removed.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'Premise: the draft row is gone.' );
		$this->assertTrue( $held_when_removed, 'The draft is already held when its row is removed.' );

		$held = bb_draft_get_held_entry( $user_id, 'draft_group_1' );

		$this->assertIsArray( $held, 'The next request still finds the draft to hand back.' );
		$this->assertSame( $oldest['data'], $held['data'], 'The held copy is the whole draft.' );
	}

	/**
	 * When the row is already gone by the time it is removed - a parallel
	 * request evicted and held the same draft - the hold written ahead of
	 * the removal stays, so the draft is still handed back and never ends up
	 * in no store.
	 */
	public function test_budget_eviction_keeps_the_hold_when_the_row_is_already_gone() {
		$user_id = self::factory()->user->create();
		$entry   = array(
			'data_key'        => 'draft_group_1',
			'data'            => array( 'content' => str_repeat( 'a', 200 ) ),
			'_draft_saved_at' => 100,
		);

		bp_update_user_meta( $user_id, 'draft_group_1', $entry );

		$cap = function () {
			return 400;
		};

		// A parallel request evicts the same draft between this request's hold
		// write and its removal: it removes the row and holds the draft itself.
		$parallel_eviction = function ( $meta_id, $object_id, $meta_key ) use ( $user_id, $entry ) {
			if ( (int) $object_id === $user_id && 'bb_draft_has_evicted_hold' === $meta_key && metadata_exists( 'user', $user_id, bp_get_user_meta_key( 'draft_group_1' ) ) ) {
				bp_delete_user_meta( $user_id, 'draft_group_1' );
				bb_draft_hold_evicted( $user_id, array( 'draft_group_1' => $entry ) );
			}
		};

		add_filter( 'bb_draft_user_total_max_size', $cap );
		add_action( 'added_user_meta', $parallel_eviction, 10, 3 );

		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 400 );

		remove_action( 'added_user_meta', $parallel_eviction, 10 );
		remove_filter( 'bb_draft_user_total_max_size', $cap );

		$this->assertSame( array(), $result['evicted'], 'Premise: this request removed nothing itself.' );
		$this->assertSame( '', bp_get_user_meta( $user_id, 'draft_group_1', true ), 'Premise: the row is gone.' );

		$held = bb_draft_get_held_entry( $user_id, 'draft_group_1' );

		$this->assertIsArray( $held, 'The draft is still held, so it is not lost.' );
		$this->assertSame( $entry['data'], $held['data'], 'The held copy is the whole draft.' );
	}

	/**
	 * The forum row heal holds what it removes before it writes the row, so
	 * a request that dies right after the write loses nothing.
	 */
	public function test_forum_row_heal_holds_before_writing_the_row() {
		$user_id = self::factory()->user->create();
		$row     = array();

		for ( $i = 1; $i <= 4; $i++ ) {
			$row[ 'reply_' . $i ] = array(
				'data_key'        => 'reply_' . $i,
				'data'            => array( 'bbp_reply_content' => 'Reply ' . $i . ' ' . str_repeat( 'z', 90000 ) ),
				'_draft_saved_at' => $i,
			);
		}

		bp_update_user_meta( $user_id, 'bb_user_topic_reply_draft', wp_slash( $row ) );

		$held_when_written = null;
		$die_after_write   = function ( $meta_id, $object_id, $meta_key ) use ( $user_id, &$held_when_written ) {
			if ( (int) $object_id !== $user_id || bp_get_user_meta_key( 'bb_user_topic_reply_draft' ) !== $meta_key ) {
				return;
			}

			$held_when_written = array_key_exists( 'bb_user_topic_reply_draft:reply_1', bb_draft_get_evicted_hold( $user_id ) );

			throw new RuntimeException( 'request killed after the row was written' );
		};

		add_action( 'updated_user_meta', $die_after_write, 10, 3 );

		$died = false;

		try {
			bb_draft_heal_forum_row( $user_id );
		} catch ( RuntimeException $e ) {
			$died = true;
		}

		remove_action( 'updated_user_meta', $die_after_write, 10 );

		$stored = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$this->assertTrue( $died, 'Premise: the request died right after the row write.' );
		$this->assertArrayNotHasKey( 'reply_1', $stored, 'Premise: the written row no longer holds the oldest reply.' );
		$this->assertTrue( $held_when_written, 'The trimmed reply is already held when the row is written without it.' );

		$held = bb_draft_get_held_entry( $user_id, 'bb_user_topic_reply_draft:reply_1' );

		$this->assertIsArray( $held, 'The next request still finds the reply to hand back.' );
		$this->assertSame( $row['reply_1']['data'], $held['data'], 'The held copy is the whole reply.' );
	}

	/**
	 * The upgrade's oversized-draft hold writes the hold before it removes
	 * the row, like the budget eviction.
	 */
	public function test_oversized_draft_hold_is_written_before_the_row_is_removed() {
		$user_id = self::factory()->user->create();
		$draft   = array(
			'data_key'        => 'draft_group_7',
			'data'            => array( 'content' => 'Oversized ' . str_repeat( 'o', 2000 ) ),
			'_draft_saved_at' => 100,
		);

		bp_update_user_meta( $user_id, 'draft_group_7', $draft );

		$held_when_removed = null;
		$die_after_delete  = function ( $meta_ids, $object_id, $meta_key ) use ( $user_id, &$held_when_removed ) {
			if ( (int) $object_id !== $user_id || bp_get_user_meta_key( 'draft_group_7' ) !== $meta_key ) {
				return;
			}

			$held_when_removed = array_key_exists( 'draft_group_7', array_merge( bb_draft_get_evicted_overflow( $user_id, true ), bb_draft_get_evicted_hold( $user_id ) ) );

			throw new RuntimeException( 'request killed after the row was removed' );
		};

		add_action( 'deleted_user_meta', $die_after_delete, 10, 3 );

		$died = false;

		try {
			bb_draft_hold_oversized_draft( $user_id, 'draft_group_7' );
		} catch ( RuntimeException $e ) {
			$died = true;
		}

		remove_action( 'deleted_user_meta', $die_after_delete, 10 );

		$this->assertTrue( $died, 'Premise: the request died right after the row was removed.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_7' ), 'Premise: the draft row is gone.' );
		$this->assertTrue( $held_when_removed, 'The draft is already held when its row is removed.' );

		$held = bb_draft_get_held_entry( $user_id, 'draft_group_7' );

		$this->assertIsArray( $held, 'The next visit still finds the draft to hand back.' );
		$this->assertSame( $draft['data'], $held['data'], 'The held copy is the whole draft.' );
	}

	/**
	 * Build a forum row where two inner drafts share one attachment.
	 *
	 * Draft A is large and older, so a large save evicts it first; draft B is
	 * small. Both reference `$attachment_id`.
	 *
	 * @param int $user_id       Owner.
	 * @param int $attachment_id Shared attachment.
	 * @return string[] Inner keys A, B and a third, unused key C.
	 */
	protected function seed_forum_row_sharing_attachment( $user_id, $attachment_id ) {
		$keys = array();

		foreach ( array( 'a', 'b', 'c' ) as $name ) {
			$keys[ $name ] = 'draft_discussion_' . self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		}

		$media = wp_json_encode( array( array( 'id' => $attachment_id ) ) );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$keys['a'] => array(
						'data_key'        => $keys['a'],
						'object'          => 'topic',
						'data'            => array(
							'bbp_topic_content' => str_repeat( 'o', 60 * KB_IN_BYTES ),
							'bbp_media'         => $media,
						),
						'_draft_saved_at' => 100,
					),
					$keys['b'] => array(
						'data_key'        => $keys['b'],
						'object'          => 'topic',
						'data'            => array(
							'bbp_topic_content' => 'small B',
							'bbp_media'         => $media,
						),
						'_draft_saved_at' => 200,
					),
				)
			)
		);

		return array( $keys['a'], $keys['b'], $keys['c'] );
	}

	/**
	 * Run the orphaned-media cron against an attachment aged past its window.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool Whether the cron deleted it.
	 */
	protected function orphan_cron_deletes( $attachment_id ) {
		global $wpdb;

		$old = gmdate( 'Y-m-d H:i:s', time() - 7 * HOUR_IN_SECONDS );
		$wpdb->update( $wpdb->posts, array( 'post_date_gmt' => $old, 'post_date' => $old ), array( 'ID' => $attachment_id ) );
		clean_post_cache( $attachment_id );

		bp_media_delete_orphaned_attachments();
		clean_post_cache( $attachment_id );

		return null === get_post( $attachment_id );
	}

	/**
	 * Discarding a forum draft must not release the stamp of a file that an
	 * evicted sibling draft, handed back to the browser, still references.
	 *
	 * The budget evicts draft A (stamps kept, `bb_draft_evicted_at` set), then
	 * the member discards draft B, which shares the file. The stored-row retain
	 * set no longer sees A, so before the fix the stamp was released and the
	 * orphan cron hard-deleted the file the handed-back draft A still used.
	 *
	 * Mutation check: remove the bb_draft_attachment_is_eviction_protected()
	 * skip from bb_draft_release_replaced_attachments() and this goes red.
	 */
	public function test_discard_keeps_file_an_evicted_sibling_still_uses() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$shared = $this->make_draft_attachment( $user_id );
		update_post_meta( $shared, 'bb_media_draft', 1 );

		list( $key_a, $key_b, $key_c ) = $this->seed_forum_row_sharing_attachment( $user_id, $shared );

		add_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );
		$saved = $this->drive_forum_draft_save_response( $key_c, array( 'bbp_topic_content' => str_repeat( 'n', 60 * KB_IN_BYTES ) ) );
		remove_filter( 'bb_draft_user_total_max_size', array( $this, 'return_hundred_k' ) );

		$this->assertTrue( $saved['success'] );
		$this->assertContains( 'bb_user_topic_reply_draft:' . $key_a, $saved['data']['evicted_draft_keys'], 'Premise: the budget evicts draft A.' );
		$this->assertNotEmpty( get_post_meta( $shared, 'bb_draft_evicted_at', true ), 'Premise: the eviction marks the file.' );

		$this->drive_forum_draft_discard( $key_b );

		$row = bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );
		$this->assertArrayNotHasKey( $key_b, (array) $row, 'Premise: draft B was discarded.' );

		$this->assertSame(
			'1',
			(string) get_post_meta( $shared, 'bb_media_draft', true ),
			'A file the evicted draft A still uses must keep its draft stamp.'
		);
		$this->assertFalse( $this->orphan_cron_deletes( $shared ), 'The orphan cron must not delete a file the evicted draft A still uses.' );
	}

	/**
	 * Control for the eviction protection: a file only the discarded draft
	 * used, with no eviction marker, is still released and reaped. The
	 * protection must not keep every discarded file for ever.
	 */
	public function test_discard_still_releases_a_file_no_evicted_draft_uses() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$only = $this->make_draft_attachment( $user_id );
		update_post_meta( $only, 'bb_media_draft', 1 );

		$key = 'draft_discussion_' . self::factory()->post->create( array( 'post_type' => bbp_get_forum_post_type() ) );
		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			wp_slash(
				array(
					$key => array(
						'data_key'        => $key,
						'object'          => 'topic',
						'data'            => array(
							'bbp_topic_content' => 'B',
							'bbp_media'         => wp_json_encode( array( array( 'id' => $only ) ) ),
						),
						'_draft_saved_at' => 200,
					),
				)
			)
		);

		$this->drive_forum_draft_discard( $key );

		$this->assertSame( '', (string) get_post_meta( $only, 'bb_media_draft', true ), 'A file nothing else uses loses its stamp.' );
		$this->assertTrue( $this->orphan_cron_deletes( $only ), 'The orphan cron reaps it as before.' );
	}

	/**
	 * The activity discard's delete_media branch must not hard-delete a file
	 * an evicted draft, handed back to the browser, still references.
	 *
	 * Mutation check: remove the bb_draft_attachment_is_eviction_protected()
	 * condition from the delete_media loop in bb_nouveau_ajax_post_draft_activity()
	 * and this goes red - the file is permanently deleted.
	 */
	public function test_activity_discard_delete_media_spares_an_evicted_drafts_file() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$shared = $this->make_draft_attachment( $user_id );
		update_post_meta( $shared, 'bb_media_draft', 1 );
		// Another draft using the file was evicted and handed back moments ago.
		update_post_meta( $shared, 'bb_draft_evicted_at', time() );

		bp_update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', 'data' => array( 'media' => array( array( 'id' => $shared ) ) ) ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		$this->drive_activity_draft_raw(
			array(
				'data_key'     => 'draft_user',
				'object'       => 'user',
				'post_action'  => 'delete',
				'delete_media' => 'true',
			)
		);

		$this->assertEmpty( bp_get_user_meta( $user_id, 'draft_user', true ), 'Premise: the draft was discarded.' );
		$this->assertInstanceOf( 'WP_Post', get_post( $shared ), 'delete_media must not hard-delete a file an evicted draft still uses.' );
		$this->assertSame( '1', (string) get_post_meta( $shared, 'bb_media_draft', true ), 'The file keeps its draft stamp.' );
	}

	/**
	 * The eviction window matches the orphan-stamp sweep: protected while the
	 * marker is inside the retention, released after it, kept for ever when
	 * expiry is off, and never for a file without a marker.
	 */
	public function test_eviction_protection_window_matches_the_sweep() {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_draft_attachment( $user_id );

		$this->assertFalse( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'No marker, no protection.' );

		update_post_meta( $attachment_id, 'bb_draft_evicted_at', time() - DAY_IN_SECONDS );
		$this->assertTrue( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'Inside the retention window.' );

		update_post_meta( $attachment_id, 'bb_draft_evicted_at', time() - bb_draft_retention_seconds() - HOUR_IN_SECONDS );
		$this->assertFalse( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'Past the retention window.' );

		add_filter( 'bb_draft_retention_days', '__return_zero' );
		$this->assertTrue( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'Expiry off keeps it for ever.' );
		remove_filter( 'bb_draft_retention_days', '__return_zero' );

		$this->assertFalse( bb_draft_attachment_is_eviction_protected( 0 ), 'An empty ID is never protected.' );
	}

	/**
	 * On multisite the upgrade heal records evicted files in the network
	 * ledger instead of the marker; that ledger protects them too.
	 */
	public function test_eviction_protection_reads_the_multisite_ledger() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The eviction ledger is multisite only.' );
		}

		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_draft_attachment( $user_id );

		update_site_option( bb_draft_eviction_file_ledger_option(), array( $attachment_id => time() ) );
		$this->assertTrue( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'A fresh ledger entry protects the file.' );

		update_site_option( bb_draft_eviction_file_ledger_option(), array( $attachment_id => time() - bb_draft_retention_seconds() - HOUR_IN_SECONDS ) );
		$this->assertFalse( bb_draft_attachment_is_eviction_protected( $attachment_id ), 'An expired ledger entry does not.' );

		delete_site_option( bb_draft_eviction_file_ledger_option() );
	}

	/**
	 * With expiry off, the daily prune must keep the multisite eviction ledger,
	 * so a file it protects stays protected for ever, as the sweep promises.
	 *
	 * Mutation check: drop the `1 > $retention_seconds` keep in
	 * bb_draft_get_evicted_attachment_ledger_ids() and the prune empties the
	 * ledger, so this goes red.
	 */
	public function test_prune_keeps_the_ledger_when_expiry_is_off() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The eviction ledger is multisite only.' );
		}

		$user_id       = self::factory()->user->create();
		$attachment_id = $this->make_draft_attachment( $user_id );

		update_site_option( bb_draft_eviction_file_ledger_option(), array( $attachment_id => time() - 400 * DAY_IN_SECONDS ) );

		add_filter( 'bb_draft_retention_days', '__return_zero' );
		bb_drafts_prune_evicted_holds();
		$protected = bb_draft_attachment_is_eviction_protected( $attachment_id );
		remove_filter( 'bb_draft_retention_days', '__return_zero' );

		$ledger = get_site_option( bb_draft_eviction_file_ledger_option(), array() );
		delete_site_option( bb_draft_eviction_file_ledger_option() );

		$this->assertArrayHasKey( $attachment_id, (array) $ledger, 'The prune keeps the ledger entry when expiry is off.' );
		$this->assertTrue( $protected, 'The file stays protected.' );
	}

	/**
	 * Break the stage-1b aggregate the way a real failure arrives: the query
	 * errors, get_col() returns an empty list and last_error is set.
	 *
	 * @param string $query SQL.
	 * @return string
	 */
	public function break_draft_aggregate_query( $query ) {
		global $wpdb;

		if ( false !== strpos( $query, 'HAVING SUM(LENGTH(meta_value))' ) ) {
			return 'SELECT 1 FROM ' . $wpdb->prefix . 'bb_draft_no_such_table_for_tests';
		}

		return $query;
	}

	/**
	 * A failed stage-1b aggregate leaves the heal unfinished and retries it,
	 * instead of recording "nobody is over the total" and skipping stage 2.
	 */
	public function test_oneshot_failed_aggregate_is_retried_not_marked_complete() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		for ( $i = 1; $i <= 6; $i++ ) {
			add_user_meta(
				$user_id,
				'draft_group_' . $i,
				array(
					'data_key'        => 'draft_group_' . $i,
					'data'            => array( 'content' => str_repeat( 'x', 60000 ) ),
					'_draft_saved_at' => $i,
				)
			);
		}

		add_filter( 'query', array( $this, 'break_draft_aggregate_query' ) );
		$failed = bb_drafts_oneshot_batch( 0 );
		remove_filter( 'query', array( $this, 'break_draft_aggregate_query' ) );

		$state = get_site_option( 'bb_draft_oneshot_state' );

		$this->assertFalse( $failed['complete'], 'A failed aggregate is not a finished heal.' );
		$this->assertFalse( (bool) get_site_option( 'bb_draft_oneshot_done' ), 'The heal is not marked done.' );
		$this->assertFalse( is_array( $state ) && is_array( $state['heavy_users'] ), 'No member list is recorded from a failed query.' );
		$this->assertTrue( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'Premise: nothing was evicted yet.' );

		$retried = bb_drafts_oneshot_batch( 0 );

		$this->assertTrue( $retried['complete'], 'The retry finishes the heal.' );
		$this->assertFalse( metadata_exists( 'user', $user_id, 'draft_group_1' ), 'The retry reaches stage 2 and evicts the oldest draft.' );
		$this->assertArrayHasKey( 'draft_group_1', bb_draft_get_evicted_hold( $user_id ), 'The evicted draft is held for the hand-back.' );
	}

	/**
	 * A cap filtered to 0 or less falls back to its default instead of
	 * refusing or evicting every draft; the hold time never drops to zero.
	 */
	public function test_cap_filters_fall_back_to_defaults_when_not_positive() {
		add_filter( 'bb_draft_max_size', '__return_zero' );
		add_filter( 'bb_draft_user_total_max_size', '__return_zero' );
		add_filter( 'bb_draft_user_meta_budget', '__return_zero' );
		add_filter( 'bb_draft_evicted_hold_seconds', '__return_zero' );

		$this->assertSame( 100 * KB_IN_BYTES, bb_draft_max_size() );
		$this->assertSame( 300 * KB_IN_BYTES, bb_draft_user_total_max_size() );
		$this->assertSame( 800 * KB_IN_BYTES, bb_draft_user_meta_budget() );
		$this->assertSame( HOUR_IN_SECONDS, bb_draft_evicted_hold_seconds() );

		remove_filter( 'bb_draft_max_size', '__return_zero' );
		remove_filter( 'bb_draft_user_total_max_size', '__return_zero' );
		remove_filter( 'bb_draft_user_meta_budget', '__return_zero' );
		remove_filter( 'bb_draft_evicted_hold_seconds', '__return_zero' );

		$custom = function () {
			return 50 * KB_IN_BYTES;
		};

		add_filter( 'bb_draft_max_size', $custom );
		$this->assertSame( 50 * KB_IN_BYTES, bb_draft_max_size(), 'A positive value is still honoured.' );
		remove_filter( 'bb_draft_max_size', $custom );
	}

	/**
	 * A base64 payload wrapped across lines is stripped whole, and a
	 * multi-megabyte one does not hit the PCRE backtrack limit.
	 */
	public function test_strip_removes_line_wrapped_base64_payloads() {
		$wrapped = '<p>Keep me</p><img src="data:image/png;base64,AAAA' . "\n" . 'BBBB' . "\r\n" . 'CCCC==" alt="x"><p>and me</p>';
		$out     = bb_draft_strip_data_urls( $wrapped );

		$this->assertStringContainsString( 'Keep me', $out );
		$this->assertStringContainsString( 'and me', $out );
		$this->assertStringNotContainsString( 'BBBB', $out, 'The part after the line break is gone too.' );
		$this->assertStringNotContainsString( 'CCCC', $out );

		$large = '<img src="data:image/png;base64,' . str_repeat( "QUFB\n", 400000 ) . '">';
		$out   = bb_draft_strip_data_urls( $large );

		$this->assertSame( PREG_NO_ERROR, preg_last_error(), 'No PCRE limit is hit on a 2MB payload.' );
		$this->assertLessThan( 100, strlen( $out ), 'The 2MB payload is removed.' );

		$prose = 'Writing about data: URIs; base64, is an encoding.';
		$this->assertSame( $prose, bb_draft_strip_data_urls( $prose ), 'Prose that mentions data: is left alone.' );
	}

	/**
	 * The daily prune does not record a `notoptions` miss for members who have
	 * a hold but no overflow.
	 */
	public function test_prune_does_not_record_notoptions_for_members_without_overflow() {
		$this->isolate_draft_maintenance();

		$user_id = self::factory()->user->create();

		bb_draft_hold_evicted(
			$user_id,
			array(
				'draft_user' => array(
					'data_key' => 'draft_user',
					'data'     => array( 'content' => 'held' ),
				),
			)
		);

		wp_cache_delete( 'notoptions', 'options' );

		bb_drafts_prune_evicted_holds();

		$notoptions = wp_cache_get( 'notoptions', 'options' );
		$overflow   = bb_draft_evicted_overflow_option( $user_id );

		$this->assertFalse( is_array( $notoptions ) && isset( $notoptions[ $overflow ] ), 'No overflow miss is cached for this member.' );
		$this->assertArrayHasKey( 'draft_user', bb_draft_get_evicted_hold( $user_id ), 'A hold within its time is kept.' );
	}

	/**
	 * The prune pages past the first 500 hold rows instead of re-reading the
	 * same first page every day.
	 */
	public function test_prune_reaches_holds_past_the_first_page() {
		$this->isolate_draft_maintenance();

		$expired = array(
			'draft_user' => array(
				'entry' => array( 'data' => array( 'content' => 'old' ) ),
				'at'    => time() - bb_draft_evicted_hold_seconds() - 60,
			),
		);

		$first = 9000000;

		for ( $i = 0; $i < 520; $i++ ) {
			update_option( 'bb_draft_evicted_' . ( $first + $i ), $expired, false );
		}

		bb_drafts_prune_evicted_holds();

		$this->assertSame( array(), bb_draft_get_evicted_hold( $first + 519 ), 'An expired hold beyond the first 500 rows is pruned.' );
		$this->assertFalse( get_site_option( 'bb_draft_prune_cursor' ), 'The scan reached the end, so the cursor is cleared.' );
	}

	/**
	 * The heal does not write its older copy of a row over a newer live save.
	 */
	public function test_heal_skips_a_row_that_changed_since_it_was_read() {
		$user_id = self::factory()->user->create();
		$read    = array(
			'data_key' => 'draft_user',
			'data'     => array( 'content' => 'read by the heal' ),
		);

		update_user_meta( $user_id, 'draft_user', $read );
		$this->assertTrue( bb_draft_row_unchanged( $user_id, 'draft_user', $read ) );

		$newer         = $read;
		$newer['data'] = array( 'content' => 'saved meanwhile' );
		update_user_meta( $user_id, 'draft_user', $newer );

		$this->assertFalse( bb_draft_row_unchanged( $user_id, 'draft_user', $read ), 'A newer save is detected.' );
	}

	/**
	 * Store a newer draft row behind the object cache, as a live save in
	 * another request does while the heal works from the copy it read.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $meta_key Draft meta key; its cached copy must be loaded.
	 * @param array  $newer    The row the live save stores.
	 */
	private function store_live_save_behind_cache( $user_id, $meta_key, $newer ) {
		global $wpdb;

		$wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => maybe_serialize( $newer ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			array(
				'user_id'  => $user_id,
				'meta_key' => bp_get_user_meta_key( $meta_key ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
	}

	/**
	 * Store an oversized draft row as the heal's cached read, then a smaller
	 * live save behind it.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $meta_key Draft meta key.
	 * @param string $payload  'image' for a pasted image the heal can strip,
	 *                         'text' for text over the cap.
	 * @return array The live save's row.
	 */
	private function prime_heal_race( $user_id, $meta_key, $payload ) {
		$big = 'image' === $payload
			? '<p>older</p><img src="data:image/png;base64,' . str_repeat( 'A', 200 * KB_IN_BYTES ) . '">'
			: str_repeat( 'x', bb_draft_max_size() + 100 );

		bp_update_user_meta(
			$user_id,
			$meta_key,
			array(
				'data_key'        => $meta_key,
				'_draft_saved_at' => 100,
				'data'            => array( 'content' => $big ),
			)
		);

		// The heal's read: the oversized row is now the cached copy.
		bp_get_user_meta( $user_id, $meta_key, true );

		$newer = array(
			'data_key'        => $meta_key,
			'_draft_saved_at' => 200,
			'data'            => array( 'content' => '<p>saved meanwhile</p>' ),
		);
		$this->store_live_save_behind_cache( $user_id, $meta_key, $newer );

		return $newer;
	}

	/**
	 * Salvage does not write its stripped older copy over a live save.
	 */
	public function test_salvage_leaves_a_live_save_alone() {
		$user_id = self::factory()->user->create();
		$newer   = $this->prime_heal_race( $user_id, 'draft_group_5', 'image' );

		bb_draft_salvage_oversized_draft( $user_id, 'draft_group_5' );

		$this->assertSame( $newer, bb_draft_fresh_value( $user_id, 'draft_group_5' ) );
	}

	/**
	 * Holding an oversized draft does not remove a live save that replaced it.
	 */
	public function test_hold_oversized_leaves_a_live_save_alone() {
		$user_id = self::factory()->user->create();
		$newer   = $this->prime_heal_race( $user_id, 'draft_group_5', 'text' );

		$this->assertFalse( bb_draft_hold_oversized_draft( $user_id, 'draft_group_5' ) );
		$this->assertSame( $newer, bb_draft_fresh_value( $user_id, 'draft_group_5' ) );
	}

	/**
	 * Stripping a member's drafts does not write an older copy over a live save.
	 */
	public function test_shed_user_drafts_leaves_a_live_save_alone() {
		$user_id = self::factory()->user->create();
		$newer   = $this->prime_heal_race( $user_id, 'draft_group_5', 'image' );

		$this->assertSame( 0, bb_draft_shed_user_drafts( $user_id ) );
		$this->assertSame( $newer, bb_draft_fresh_value( $user_id, 'draft_group_5' ) );
	}

	/**
	 * The forum row heal does not write its older row over a live save.
	 */
	public function test_forum_heal_leaves_a_live_save_alone() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_reply_1' => array(
					'data_key'        => 'draft_reply_1',
					'data'            => array( 'bbp_reply_content' => str_repeat( 'x', bb_draft_max_size() + 100 ) ),
					'_draft_saved_at' => 100,
				),
			)
		);
		bp_get_user_meta( $user_id, 'bb_user_topic_reply_draft', true );

		$newer = array(
			'draft_reply_1' => array(
				'data_key'        => 'draft_reply_1',
				'data'            => array( 'bbp_reply_content' => 'saved meanwhile' ),
				'_draft_saved_at' => 200,
			),
		);
		$this->store_live_save_behind_cache( $user_id, 'bb_user_topic_reply_draft', $newer );

		$this->assertSame( 0, bb_draft_heal_forum_row( $user_id ) );
		$this->assertSame( $newer, bb_draft_fresh_value( $user_id, 'bb_user_topic_reply_draft' ) );
	}

	/**
	 * Whether a member's hold lock is held right now.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private function hold_lock_is_held( $user_id ) {
		return $this->lock_row_exists( 'bb_draft_hold_lock_' . (int) $user_id );
	}

	/**
	 * Whether a bb_draft_acquire_mutex() lock row is stored, read from the
	 * database as another request would see it.
	 *
	 * @param string $name Lock name.
	 * @return bool
	 */
	private function lock_row_exists( $name ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_' . $name ) );
	}

	/**
	 * Store a lock row the way another request holding it would.
	 *
	 * @param string $name Lock name.
	 * @param int    $ttl  Seconds until it expires; negative for an expired row.
	 */
	private function hold_foreign_lock( $name, $ttl = 10 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->base_prefix}options ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' ) ON DUPLICATE KEY UPDATE option_value = VALUES( option_value )", '_bb_lock_' . $name, ( time() + $ttl ) . '|foreign' ) );
	}

	/**
	 * Delete a lock row the way another request releasing it would.
	 *
	 * @param string $name Lock name.
	 */
	private function free_foreign_lock( $name ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->base_prefix}options WHERE option_name = %s", '_bb_lock_' . $name ) );
	}

	/**
	 * Promoting a waiting held draft writes the hold under the member's lock,
	 * so a save evicting another draft at the same moment is not written away.
	 */
	public function test_promote_evicted_writes_under_the_hold_lock() {
		$user_id = self::factory()->user->create();

		bb_draft_set_evicted_hold(
			$user_id,
			array(),
			array(
				'draft_group_9' => array(
					'entry' => array(
						'data_key' => 'draft_group_9',
						'data'     => array( 'content' => 'waiting' ),
					),
					'at'    => time(),
				),
			)
		);

		$hold_name = bb_draft_evicted_hold_option( $user_id );
		$unlocked  = 0;
		$check     = function ( $option ) use ( &$unlocked, $hold_name, $user_id ) {
			if ( 0 === strpos( (string) $option, $hold_name ) && ! $this->hold_lock_is_held( $user_id ) ) {
				++$unlocked;
			}
		};
		$hooks     = array( 'add_option', 'update_option', 'delete_option', 'add_site_option', 'update_site_option', 'delete_site_option' );

		foreach ( $hooks as $hook ) {
			add_action( $hook, $check );
		}

		$moved = bb_draft_promote_evicted(
			$user_id,
			function ( $key ) {
				return 'draft_group_9' === $key;
			}
		);

		foreach ( $hooks as $hook ) {
			remove_action( $hook, $check );
		}

		$this->assertArrayHasKey( 'draft_group_9', $moved );
		$this->assertArrayHasKey( 'draft_group_9', bb_draft_get_evicted_hold( $user_id ), 'The waiting draft moved into the hold.' );
		$this->assertSame( 0, $unlocked, 'The hold was written without the member lock.' );
		$this->assertFalse( $this->hold_lock_is_held( $user_id ), 'The lock is released.' );
	}

	/**
	 * The daily prune writes an expired hold under the member's lock, and
	 * leaves a hold with nothing expired unwritten.
	 */
	public function test_prune_writes_expired_holds_under_the_lock_only() {
		$expired = self::factory()->user->create();
		$current = self::factory()->user->create();

		bb_draft_set_evicted_hold(
			$expired,
			array(
				'draft_group_1' => array(
					'entry' => array(
						'data_key' => 'draft_group_1',
						'data'     => array( 'content' => 'old' ),
					),
					'at'    => time() - 30 * DAY_IN_SECONDS,
				),
			)
		);
		bb_draft_set_evicted_hold(
			$current,
			array(
				'draft_group_2' => array(
					'entry' => array(
						'data_key' => 'draft_group_2',
						'data'     => array( 'content' => 'new' ),
					),
					'at'    => time(),
				),
			)
		);

		$writes = array();
		$check  = function ( $option ) use ( &$writes ) {
			if ( preg_match( '/^bb_draft_evicted_(\d+)$/', (string) $option, $match ) ) {
				$writes[] = array( (int) $match[1], $this->hold_lock_is_held( $match[1] ) );
			}
		};
		$hooks  = array( 'update_option', 'delete_option', 'update_site_option', 'delete_site_option' );

		foreach ( $hooks as $hook ) {
			add_action( $hook, $check );
		}

		bb_drafts_prune_evicted_holds();

		foreach ( $hooks as $hook ) {
			remove_action( $hook, $check );
		}

		$this->assertSame( array( array( $expired, true ) ), $writes, 'Only the expired hold is written, and under its lock.' );
		$this->assertSame( array(), bb_draft_get_evicted_hold( $expired ) );
		$this->assertArrayHasKey( 'draft_group_2', bb_draft_get_evicted_hold( $current ) );
	}

	/**
	 * Deactivation clears the recurring draft events, whose interval goes away
	 * with the plugin.
	 */
	public function test_deactivation_clears_recurring_draft_events() {
		bb_drafts_schedule_cleanup();
		$this->assertNotFalse( wp_next_scheduled( 'bb_draft_cleanup_hook' ), 'Premise: the cleanup is scheduled.' );

		bb_drafts_unschedule_cleanup();

		$this->assertFalse( wp_next_scheduled( 'bb_draft_cleanup_hook' ) );
		$this->assertFalse( wp_next_scheduled( 'bb_draft_stamp_release_hook' ) );
	}

	/**
	 * A publish clears only the composer's own draft, and only a version the
	 * composer was showing.
	 */
	public function test_publish_key_clears_only_a_shown_draft_of_the_composer() {
		$user_id = self::factory()->user->create();

		update_user_meta(
			$user_id,
			'draft_user',
			array(
				'data_key'   => 'draft_user',
				'_draft_rev' => 'revAAAAAAAA',
				'data'       => array( 'content' => 'stored' ),
			)
		);

		$_POST = array(
			'bb_draft_key'  => 'draft_user',
			'bb_draft_base' => 'none',
		);
		$this->assertSame( '', bb_draft_activity_publish_key( 'draft_group_5', $user_id ), 'A draft the composer never showed is kept.' );

		$_POST['bb_draft_base'] = 'revAAAAAAAA';
		$this->assertSame( 'draft_user', bb_draft_activity_publish_key( 'draft_group_5', $user_id ), 'The composer\'s own key is cleared, not the posted group\'s.' );

		$_POST['bb_draft_key'] = '';
		$this->assertSame( '', bb_draft_activity_publish_key( 'draft_user', $user_id ), 'An edit clears no draft.' );

		$_POST['bb_draft_key'] = 'wp_capabilities';
		$this->assertSame( '', bb_draft_activity_publish_key( 'draft_user', $user_id ), 'A key that is not a draft key is never cleared.' );

		$_POST = array();
		$this->assertSame( 'draft_group_5', bb_draft_activity_publish_key( 'draft_group_5', $user_id ), 'An older script sending no key keeps the old behaviour.' );
	}

	/**
	 * The member draft lock is exclusive, gives up after a bounded wait, and
	 * releases only a lock this request holds.
	 */
	public function test_user_draft_lock_is_exclusive_and_bounded() {
		$user_id = self::factory()->user->create();
		$name    = 'bb_draft_save_lock_' . $user_id;

		$this->assertTrue( bb_draft_lock_user_drafts( $user_id ) );
		$this->assertContains( $user_id, bb_draft_held_user_draft_locks() );
		$this->assertTrue( $this->lock_row_exists( $name ), 'The lock is stored where every request sees it.' );

		$started = microtime( true );
		$this->assertFalse( bb_draft_acquire_mutex( $name, 10 ), 'A second taker is refused.' );
		$this->assertFalse( bb_draft_lock_user_drafts( $user_id ), 'A nested call takes nothing it would release.' );
		$this->assertLessThan( 0.5, microtime( true ) - $started, 'A nested call does not wait on its own lock.' );

		// Not taken by this call, so nothing is released.
		bb_draft_unlock_user_drafts( $user_id, false );
		$this->assertContains( $user_id, bb_draft_held_user_draft_locks() );
		$this->assertTrue( $this->lock_row_exists( $name ) );

		bb_draft_unlock_user_drafts( $user_id, true );
		$this->assertNotContains( $user_id, bb_draft_held_user_draft_locks() );
		$this->assertFalse( $this->lock_row_exists( $name ), 'Released in the database.' );
		$this->assertTrue( bb_draft_lock_user_drafts( $user_id ), 'Released, so it can be taken again.' );

		bb_draft_unlock_user_drafts( $user_id, true );
		$this->assertFalse( bb_draft_lock_user_drafts( 0 ), 'No lock for a logged-out request.' );
	}

	/**
	 * While another request holds the member lock, a save waits a bounded
	 * time and then gives up without touching that request's lock.
	 */
	public function test_user_draft_lock_wait_is_bounded_while_another_request_holds_it() {
		$user_id  = self::factory()->user->create();
		$name     = 'bb_draft_save_lock_' . $user_id;
		$attempts = function () {
			return 4;
		};

		$this->hold_foreign_lock( $name );
		add_filter( 'bb_draft_user_lock_attempts', $attempts );

		$started = microtime( true );
		$locked  = bb_draft_lock_user_drafts( $user_id );
		$waited  = microtime( true ) - $started;

		remove_filter( 'bb_draft_user_lock_attempts', $attempts );

		$this->assertFalse( $locked );
		$this->assertLessThan( 1, $waited, 'Four attempts, 50 ms apart.' );
		$this->assertTrue( $this->lock_row_exists( $name ), 'The other request\'s lock is left alone.' );

		bb_draft_unlock_user_drafts( $user_id, $locked );
		$this->assertTrue( $this->lock_row_exists( $name ), 'A lock this request did not take is never released by it.' );

		$this->free_foreign_lock( $name );
	}

	/**
	 * A waiting request sees the lock as soon as the holder releases it in the
	 * database, even with no persistent object cache: a retry reads storage,
	 * not this request's cached copy.
	 */
	public function test_user_draft_lock_sees_a_release_by_another_request() {
		$user_id = self::factory()->user->create();
		$name    = 'bb_draft_save_lock_' . $user_id;

		$this->hold_foreign_lock( $name );
		$this->assertFalse( bb_draft_acquire_mutex( $name, 10 ), 'Held by the other request.' );

		// The other request finishes and releases its lock.
		$this->free_foreign_lock( $name );

		$started = microtime( true );
		$this->assertTrue( bb_draft_lock_user_drafts( $user_id ), 'The released lock is taken on the next attempt.' );
		$this->assertLessThan( 0.2, microtime( true ) - $started, 'No wait once it is free.' );

		bb_draft_unlock_user_drafts( $user_id, true );
	}

	/**
	 * A lock left by a request that died is taken over once it expires, and
	 * the request that outlived its lock cannot release the new holder's.
	 */
	public function test_mutex_takes_over_an_expired_lock_and_never_releases_another_holder() {
		$name = 'bb_test_mutex_' . wp_generate_password( 6, false, false );

		$this->hold_foreign_lock( $name, -5 );
		$this->assertTrue( bb_draft_acquire_mutex( $name, 10 ), 'An expired lock is taken over.' );

		// Simulate this request outliving its lock: another request takes it over.
		$this->hold_foreign_lock( $name, 10 );
		bb_draft_release_mutex( $name );

		$this->assertTrue( $this->lock_row_exists( $name ), 'The other holder\'s lock is not released.' );

		$this->free_foreign_lock( $name );
	}

	/**
	 * Locks still held when the request ends are released at shutdown.
	 */
	public function test_mutex_is_released_at_shutdown() {
		$name = 'bb_test_mutex_' . wp_generate_password( 6, false, false );

		$this->assertTrue( bb_draft_acquire_mutex( $name, 10 ) );
		$this->assertNotFalse( has_action( 'shutdown', 'bb_draft_release_held_mutexes' ) );

		bb_draft_release_held_mutexes();

		$this->assertFalse( $this->lock_row_exists( $name ) );
		$this->assertFalse( bb_draft_mutex_is_held( $name ) );
	}

	/**
	 * While another request holds the ledger lock, a save does not write the
	 * ledger blind; it marks the window incomplete so the sweep abstains.
	 */
	public function test_pending_reference_record_marks_the_window_incomplete_when_locked_out() {
		$token = bb_draft_reference_scan_begin();

		$this->hold_foreign_lock( 'bb_draft_pending_reference_lock', 5 );
		bb_draft_record_pending_reference_ids( array( 42 ) );
		$this->free_foreign_lock( 'bb_draft_pending_reference_lock' );

		$peek = bb_draft_peek_pending_reference_ids();
		$this->assertTrue( $peek['overflow'], 'The sweep must abstain for this window.' );
		$this->assertNotContains( 42, $peek['ids'], 'Nothing was written without the lock.' );

		bb_draft_record_pending_reference_ids( array( 43 ) );
		$this->assertContains( 43, bb_draft_peek_pending_reference_ids()['ids'], 'With the lock free the ID is recorded.' );
		$this->assertFalse( $this->lock_row_exists( 'bb_draft_pending_reference_lock' ), 'record() released its lock.' );

		$end = bb_draft_reference_scan_end( $token );
		$this->assertTrue( $end['overflow'] );
		$this->assertSame( '', get_site_option( 'bb_draft_pending_reference_incomplete', '' ), 'Closing the window clears the flag.' );
	}

	/**
	 * A ledger write sees what another request recorded a moment earlier,
	 * even when this request cached the ledger before (an autoloaded option
	 * on a single site is answered from the request's alloptions copy).
	 */
	public function test_pending_reference_ledger_is_read_from_storage() {
		global $wpdb;

		$token = bb_draft_reference_scan_begin();

		bb_draft_record_pending_reference_ids( array( 51 ) );
		$this->assertContains( 51, bb_draft_peek_pending_reference_ids()['ids'] );

		// Another request records 52 directly in storage, behind this request's cache.
		$ledger = get_site_option( 'bb_draft_pending_reference_ids' );
		$ledger['ids'][52] = true;

		if ( is_multisite() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $wpdb->sitemeta, array( 'meta_value' => maybe_serialize( $ledger ) ), array( 'meta_key' => 'bb_draft_pending_reference_ids', 'site_id' => get_current_network_id() ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( $ledger ) ), array( 'option_name' => 'bb_draft_pending_reference_ids' ) );
		}

		bb_draft_record_pending_reference_ids( array( 53 ) );

		$ids = bb_draft_reference_scan_end( $token )['ids'];
		$this->assertContains( 51, $ids );
		$this->assertContains( 52, $ids, 'The other request\'s ID survives this request\'s write.' );
		$this->assertContains( 53, $ids );
	}

	/**
	 * An unenumerated change marks the window incomplete in a way a later
	 * ledger write cannot undo.
	 */
	public function test_unenumerated_change_survives_a_later_ledger_write() {
		bb_draft_reference_scan_begin();

		bb_draft_invalidate_referenced_cache( null );

		// A recorder that read the ledger before the change writes its IDs back.
		update_site_option( 'bb_draft_pending_reference_ids', array( 'ids' => array( 7 => true ) ) );

		$this->assertTrue( bb_draft_peek_pending_reference_ids()['overflow'] );

		bb_draft_reference_scan_end();
	}

	/**
	 * The flag belongs to one window: a new window starts complete, and a flag
	 * left with an old token is ignored.
	 */
	public function test_incomplete_flag_is_scoped_to_its_window() {
		bb_draft_reference_scan_begin();
		bb_draft_mark_reference_scan_incomplete();
		$this->assertTrue( bb_draft_peek_pending_reference_ids()['overflow'] );

		bb_draft_reference_scan_begin();
		$this->assertFalse( bb_draft_peek_pending_reference_ids()['overflow'], 'A new window starts complete.' );

		update_site_option( 'bb_draft_pending_reference_incomplete', 'bbdrs-an-old-window' );
		$this->assertFalse( bb_draft_peek_pending_reference_ids()['overflow'], 'A flag from another window is ignored.' );

		bb_draft_reference_scan_end();
	}

	/**
	 * A save reads the ledger as stored, so IDs another request recorded after
	 * this request first read it are kept. This is the no-object-cache case,
	 * where get_site_option() keeps a per-request copy.
	 */
	public function test_pending_reference_record_reads_the_stored_ledger() {
		global $wpdb;

		// Earlier tests in this class can leave the flag set (restoring a null
		// with wp_using_ext_object_cache() reads instead of writes), so set the
		// case under test explicitly.
		$was_using_ext_cache = (bool) wp_using_ext_object_cache( false );

		bb_draft_reference_scan_begin();
		bb_draft_record_pending_reference_ids( array( 5 ) );

		// Another request adds 99 straight to storage; this request's copy is stale.
		$value = maybe_serialize(
			array(
				'ids' => array(
					5  => true,
					99 => true,
				),
			)
		);

		$table        = is_multisite() ? $wpdb->sitemeta : $wpdb->options;
		$value_column = is_multisite() ? 'meta_value' : 'option_value';
		$name_column  = is_multisite() ? 'meta_key' : 'option_name';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test needs the row changed behind the cache.
		$wpdb->update( $table, array( $value_column => $value ), array( $name_column => 'bb_draft_pending_reference_ids' ) );

		bb_draft_record_pending_reference_ids( array( 6 ) );

		$ids = bb_draft_peek_pending_reference_ids()['ids'];
		sort( $ids );

		bb_draft_reference_scan_end();
		wp_using_ext_object_cache( $was_using_ext_cache );

		$this->assertSame( array( 5, 6, 99 ), $ids );
	}

	/**
	 * Messages of one level from a bb_drafts_run_cleanup_passes() result.
	 *
	 * @param array  $result Result.
	 * @param string $level  'log' or 'warning'.
	 *
	 * @return string All messages of that level, one per line.
	 */
	protected function cleanup_messages( $result, $level ) {
		$lines = array();
		foreach ( $result['messages'] as $message ) {
			if ( $level === $message[0] ) {
				$lines[] = $message[1];
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * A cleanup that finishes reports nothing incomplete, so the command
	 * exits 0.
	 */
	public function test_cleanup_passes_report_nothing_incomplete_when_they_finish() {
		$this->isolate_draft_maintenance();

		$result = bb_drafts_run_cleanup_passes();

		$this->assertSame( array(), $result['incomplete'] );
		$this->assertStringContainsString( 'Healing pass:', $this->cleanup_messages( $result, 'log' ) );
		$this->assertStringContainsString( 'Expiry pass:', $this->cleanup_messages( $result, 'log' ) );
		$this->assertSame( '', $this->cleanup_messages( $result, 'warning' ) );
	}

	/**
	 * When another sweep holds the maintenance lock the healing and expiry
	 * passes are skipped, and the result says so instead of reporting success.
	 */
	public function test_cleanup_passes_report_healing_and_expiry_skipped_on_a_held_lock() {
		$this->isolate_draft_maintenance();
		set_site_transient( 'bb_draft_maintenance_lock', 1, MINUTE_IN_SECONDS );

		$result = bb_drafts_run_cleanup_passes();

		delete_site_transient( 'bb_draft_maintenance_lock' );

		$this->assertSame( array( 'healing', 'expiry' ), $result['incomplete'] );
		$this->assertStringContainsString( 'Healing pass skipped', $this->cleanup_messages( $result, 'warning' ) );
		$this->assertStringContainsString( 'Expiry pass skipped', $this->cleanup_messages( $result, 'warning' ) );
	}

	/**
	 * A held stamp-sweep lock marks the stamp sweep incomplete.
	 */
	public function test_cleanup_passes_report_stamp_sweep_skipped_on_a_held_lock() {
		$this->isolate_draft_maintenance();
		set_transient( 'bb_draft_stamp_sweep_lock', 1, MINUTE_IN_SECONDS );

		$result = bb_drafts_run_cleanup_passes();

		delete_transient( 'bb_draft_stamp_sweep_lock' );

		$this->assertSame( array( 'stamps' ), $result['incomplete'] );
		$this->assertStringContainsString( 'Orphan-stamp sweep skipped', $this->cleanup_messages( $result, 'warning' ) );
	}

	/**
	 * Three abstentions stop the stamp sweep, report the real cause and
	 * mark it incomplete.
	 */
	public function test_cleanup_passes_report_stamp_sweep_incomplete_after_three_abstentions() {
		$this->isolate_draft_maintenance();
		set_site_transient( 'bb_draft_reference_scan_lock', 1, MINUTE_IN_SECONDS );

		$result = bb_drafts_run_cleanup_passes();

		delete_site_transient( 'bb_draft_reference_scan_lock' );
		wp_clear_scheduled_hook( 'bb_draft_stamp_release_hook' );

		$this->assertSame( array( 'stamps' ), $result['incomplete'] );
		$this->assertStringContainsString( 'abstained 3 times: another site on this network', $this->cleanup_messages( $result, 'warning' ) );
		$this->assertSame( 2, substr_count( $this->cleanup_messages( $result, 'log' ), 'retrying' ), 'two retries before giving up' );
	}

	/**
	 * A pass that stops because a query keeps failing is reported
	 * incomplete.
	 */
	public function test_cleanup_passes_report_a_pass_that_made_no_progress() {
		global $wpdb;

		$this->isolate_draft_maintenance();

		$break_scan = function ( $sql ) {
			if ( false !== strpos( $sql, 'SELECT umeta_id, user_id, meta_key, LENGTH(meta_value) AS bytes' ) ) {
				return 'SELECT * FROM bb_draft_no_such_table';
			}
			return $sql;
		};
		add_filter( 'query', $break_scan );
		$suppress = $wpdb->suppress_errors( true );

		$result = bb_drafts_run_cleanup_passes();

		$wpdb->suppress_errors( $suppress );
		remove_filter( 'query', $break_scan );
		$this->isolate_draft_maintenance();

		$this->assertContains( 'healing', $result['incomplete'] );
		$this->assertContains( 'expiry', $result['incomplete'] );
		$this->assertStringContainsString( 'Healing pass made no progress', $this->cleanup_messages( $result, 'warning' ) );
		$this->assertStringContainsString( 'Expiry pass made no progress', $this->cleanup_messages( $result, 'warning' ) );
	}

	/**
	 * Run `wp bb drafts cleanup` through a stand-in WP_CLI class that records
	 * output and turns WP_CLI::error() into an exception, as the real one
	 * turns it into exit code 1.
	 *
	 * @param array $assoc_args Command flags.
	 * @return array {
	 *     @type int      $exit  0, or 1 when WP_CLI::error() was called.
	 *     @type string[] $calls 'level: message' lines in order.
	 * }
	 */
	protected function run_cleanup_command( $assoc_args = array() ) {
		if ( ! class_exists( 'WP_CLI' ) ) {
			// phpcs:ignore Squiz.PHP.Eval.Discouraged -- a stand-in for the WP-CLI runner, which PHPUnit does not load.
			eval(
				'class WP_CLI {
					public static $calls = array();
					public static function log( $m ) { self::$calls[] = "log: " . $m; }
					public static function warning( $m ) { self::$calls[] = "warning: " . $m; }
					public static function success( $m ) { self::$calls[] = "success: " . $m; }
					public static function error( $m ) { self::$calls[] = "error: " . $m; throw new RuntimeException( "wp-cli-exit-1" ); }
				}'
			);
		}

		if ( ! property_exists( 'WP_CLI', 'calls' ) ) {
			$this->fail( 'A real WP_CLI class is loaded; this test needs the stand-in.' );
		}

		WP_CLI::$calls = array();
		$exit          = 0;

		try {
			bb_drafts_cli_cleanup_command( array(), $assoc_args );
		} catch ( RuntimeException $e ) {
			if ( 'wp-cli-exit-1' !== $e->getMessage() ) {
				throw $e;
			}
			$exit = 1;
		}

		return array(
			'exit'  => $exit,
			'calls' => WP_CLI::$calls,
		);
	}

	/**
	 * The command exits 0 with Success when every pass finishes.
	 */
	public function test_cleanup_command_exits_zero_when_every_pass_finishes() {
		$this->isolate_draft_maintenance();

		$run = $this->run_cleanup_command();

		$this->assertSame( 0, $run['exit'] );
		$this->assertSame( 'success: Draft cleanup complete.', end( $run['calls'] ) );
	}

	/**
	 * A skipped pass makes the command exit 1, and Success is never
	 * printed.
	 */
	public function test_cleanup_command_exits_non_zero_when_a_pass_is_skipped() {
		$this->isolate_draft_maintenance();
		set_site_transient( 'bb_draft_maintenance_lock', 1, MINUTE_IN_SECONDS );

		$run = $this->run_cleanup_command();

		delete_site_transient( 'bb_draft_maintenance_lock' );

		$this->assertSame( 1, $run['exit'] );
		$this->assertStringStartsWith( 'error: Draft cleanup did not finish: healing, expiry.', end( $run['calls'] ) );
		$this->assertEmpty( preg_grep( '/^success:/', $run['calls'] ) );
	}

	/**
	 * `--status` exits 1 when the row scan could not finish, so a
	 * script does not read partial counts as the total.
	 */
	public function test_cleanup_status_exits_non_zero_on_a_partial_scan() {
		global $wpdb;

		$this->isolate_draft_maintenance();

		$break_scan = function ( $sql ) {
			if ( false !== strpos( $sql, 'SELECT umeta_id, user_id, meta_key, LENGTH(meta_value) AS bytes' ) ) {
				return 'SELECT * FROM bb_draft_no_such_table';
			}
			return $sql;
		};
		add_filter( 'query', $break_scan );
		$suppress = $wpdb->suppress_errors( true );

		$run = $this->run_cleanup_command( array( 'status' => true ) );

		$wpdb->suppress_errors( $suppress );
		remove_filter( 'query', $break_scan );

		$this->assertSame( 1, $run['exit'] );
		$this->assertSame( 'error: The draft counts above are partial.', end( $run['calls'] ) );

		$ok = $this->run_cleanup_command( array( 'status' => true ) );
		$this->assertSame( 0, $ok['exit'], 'A full scan reports without failing.' );
	}

	/**
	 * Run the orphan-stamp sweep with one-day retention.
	 *
	 * @return array Sweep result.
	 */
	protected function run_stamp_sweep_one_day() {
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$result = bb_drafts_release_orphaned_draft_stamps( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		return $result;
	}

	/**
	 * When another blog holds the network reference-scan lock the
	 * sweep abstains with 'scan_locked', releases nothing, gives its own lock
	 * back and queues a retry.
	 */
	public function test_stamp_sweep_abstains_when_another_blog_holds_the_network_scan_lock() {
		$this->isolate_draft_maintenance();
		$orphan = $this->make_stamped_unsaved_attachment( self::factory()->user->create() );
		set_site_transient( 'bb_draft_reference_scan_lock', 1, 30 * MINUTE_IN_SECONDS );

		$result = $this->run_stamp_sweep_one_day();

		$this->assertTrue( $result['abstained'] );
		$this->assertSame( 'scan_locked', $result['reason'] );
		$this->assertSame( 0, $result['released'] );
		$this->assertSame( '1', (string) get_post_meta( $orphan, 'bb_media_draft', true ), 'Nothing is released without the scan.' );
		$this->assertFalse( get_transient( 'bb_draft_stamp_sweep_lock' ), 'The sweep lock is given back.' );
		$this->assertNotFalse( wp_next_scheduled( 'bb_draft_stamp_release_retry' ), 'A retry is queued.' );

		$this->isolate_draft_maintenance();
	}

	/**
	 * Cases for the abstention test below.
	 *
	 * @return array
	 */
	public function data_stamp_sweep_abstentions() {
		return array(
			'scan incomplete'  => array( 'scan_incomplete' ),
			'scan window lost' => array( 'scan_window_lost' ),
			'ledger overflow'  => array( 'ledger_overflow' ),
		);
	}

	/**
	 * Every abstention after the scan started gives the
	 * network scan lock back and reports its own reason, and none releases a
	 * stamp. A lost window leaves the other run's window alone.
	 *
	 * @dataProvider data_stamp_sweep_abstentions
	 *
	 * @param string $reason Abstention to trigger.
	 */
	public function test_stamp_sweep_releases_the_scan_lock_on_every_abstention( $reason ) {
		$this->isolate_draft_maintenance();
		$orphan = $this->make_stamped_unsaved_attachment( self::factory()->user->create() );

		$trigger = null;
		if ( 'scan_incomplete' === $reason ) {
			// A user meta key filter the scan cannot invert declines the batch.
			add_filter( 'bp_get_user_meta_key', array( $this, 'filter_non_invertible_meta_key' ), 99 );
		} elseif ( 'scan_window_lost' === $reason ) {
			// Another run replaces the window token while this scan runs.
			$trigger = function ( $size ) {
				set_site_transient( 'bb_draft_reference_scan_active', 'someone-else', 30 * MINUTE_IN_SECONDS );
				return $size;
			};
		} else {
			// More saves arrive during the scan than the ledger holds.
			add_filter( 'bb_draft_pending_reference_cap', array( $this, 'return_one' ) );
			$trigger = function ( $size ) {
				bb_draft_record_pending_reference_ids( array( 901, 902 ) );
				return $size;
			};
		}
		if ( $trigger ) {
			add_filter( 'bb_draft_reference_scan_batch_size', $trigger );
		}

		$result = $this->run_stamp_sweep_one_day();

		remove_filter( 'bp_get_user_meta_key', array( $this, 'filter_non_invertible_meta_key' ), 99 );
		remove_filter( 'bb_draft_pending_reference_cap', array( $this, 'return_one' ) );
		if ( $trigger ) {
			remove_filter( 'bb_draft_reference_scan_batch_size', $trigger );
		}
		$token     = bb_draft_reference_scan_token();
		$scan_lock = get_site_transient( 'bb_draft_reference_scan_lock' );
		$this->isolate_draft_maintenance();

		$this->assertTrue( $result['abstained'] );
		$this->assertSame( $reason, $result['reason'] );
		$this->assertFalse( $scan_lock, 'The network scan lock is given back.' );
		$this->assertSame( '1', (string) get_post_meta( $orphan, 'bb_media_draft', true ), 'Nothing is released on an abstention.' );
		$this->assertSame( 'scan_window_lost' === $reason ? 'someone-else' : '', $token, 'Only this run\'s own window is closed.' );
	}

	/**
	 * Return 1.
	 *
	 * @return int
	 */
	public function return_one() {
		return 1;
	}

	/**
	 * Refresh extends only the window it was given and
	 * never brings back a window another run replaced.
	 */
	public function test_reference_scan_refresh_extends_only_its_own_window() {
		$this->isolate_draft_maintenance();
		$token = bb_draft_reference_scan_begin();

		$this->assertTrue( bb_draft_reference_scan_refresh( $token ) );
		$this->assertFalse( bb_draft_reference_scan_refresh( '' ) );

		set_site_transient( 'bb_draft_reference_scan_active', 'other', 30 * MINUTE_IN_SECONDS );

		$this->assertFalse( bb_draft_reference_scan_refresh( $token ) );
		$this->assertSame( 'other', bb_draft_reference_scan_token(), 'The other run\'s window is not overwritten.' );

		$this->isolate_draft_maintenance();
	}

	/**
	 * The expiry sweep yields to the shared maintenance lock even
	 * when neither of the older locks is held.
	 */
	public function test_expiry_sweep_yields_to_the_maintenance_lock_alone() {
		$this->isolate_draft_maintenance();
		$user_id = self::factory()->user->create();
		bp_update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', '_draft_saved_at' => time() - 10 * DAY_IN_SECONDS, 'data' => array( 'content' => 'old' ) ) );
		set_site_transient( 'bb_draft_maintenance_lock', 1, 5 * MINUTE_IN_SECONDS );

		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$result = bb_drafts_delete_expired( 0 );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );

		$kept = metadata_exists( 'user', $user_id, 'draft_user' );
		$this->isolate_draft_maintenance();

		$this->assertTrue( ! empty( $result['locked'] ), 'The pass reports the lock.' );
		$this->assertTrue( $kept, 'The expired draft is left for the run holding the lock.' );
	}

	/**
	 * The one-shot healing pass yields to the maintenance lock alone.
	 */
	public function test_oneshot_yields_to_the_maintenance_lock_alone() {
		$this->isolate_draft_maintenance();
		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', 'data' => array( 'content' => str_repeat( 'x', 2 * (int) bb_draft_max_size() ) ) ) );
		set_site_transient( 'bb_draft_maintenance_lock', 1, 5 * MINUTE_IN_SECONDS );

		$result = bb_drafts_oneshot_batch( 0 );

		$stored = get_user_meta( $user_id, 'draft_user', true );
		$this->isolate_draft_maintenance();

		$this->assertTrue( ! empty( $result['locked'] ), 'The pass reports the lock.' );
		$this->assertSame( 2 * (int) bb_draft_max_size(), strlen( $stored['data']['content'] ), 'The oversized row is left for the run holding the lock.' );
	}

	/**
	 * Count sets of the maintenance lock.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	public function count_maintenance_lock_set( $value ) {
		++$this->maintenance_lock_sets;

		return $value;
	}

	/**
	 * Sets of the maintenance lock seen by count_maintenance_lock_set().
	 *
	 * @var int
	 */
	protected $maintenance_lock_sets = 0;

	/**
	 * Store more draft rows than one scan window (200) holds.
	 */
	protected function make_two_windows_of_drafts() {
		for ( $i = 1; $i <= 250; $i++ ) {
			bp_update_user_meta(
				self::factory()->user->create(),
				'draft_group_' . $i,
				array( 'data_key' => 'draft_group_' . $i, '_draft_saved_at' => time(), 'data' => array( 'content' => 'x' ) )
			);
		}
	}

	/**
	 * The expiry drain renews the maintenance lock each window.
	 */
	public function test_expiry_drain_refreshes_the_maintenance_lock_each_window() {
		$this->isolate_draft_maintenance();
		$this->make_two_windows_of_drafts();
		$this->maintenance_lock_sets = 0;

		add_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );
		bb_drafts_delete_expired( 0 );
		remove_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );

		$this->isolate_draft_maintenance();

		$this->assertGreaterThanOrEqual( 2, $this->maintenance_lock_sets, 'Set at the top and again inside the window loop.' );
	}

	/**
	 * The one-shot drain renews the maintenance lock each window.
	 */
	public function test_oneshot_drain_refreshes_the_maintenance_lock_each_window() {
		$this->isolate_draft_maintenance();
		$this->make_two_windows_of_drafts();
		$this->maintenance_lock_sets = 0;

		add_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );
		bb_drafts_oneshot_batch( 0 );
		remove_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );

		$this->isolate_draft_maintenance();

		$this->assertGreaterThanOrEqual( 2, $this->maintenance_lock_sets, 'Set at the top and again inside the window loop.' );
	}

	/**
	 * Saved-flag keys the sweep pairs with bb_media_draft.
	 *
	 * @return array
	 */
	public function data_media_saved_keys() {
		return array(
			'photo'    => array( 'bp_media_saved', 'media' ),
			'document' => array( 'bp_document_saved', 'document' ),
			'video'    => array( 'bp_video_saved', 'video' ),
		);
	}

	/**
	 * The sweep releases stale stamps on documents and videos, not
	 * only photos, and keeps the stamp of a file a stored draft still holds.
	 *
	 * @dataProvider data_media_saved_keys
	 *
	 * @param string $saved_meta Saved-flag meta key.
	 * @param string $draft_type Draft data key that references the file.
	 */
	public function test_stamp_sweep_releases_orphaned_stamps_of_every_media_type( $saved_meta, $draft_type ) {
		$this->isolate_draft_maintenance();
		$user_id = self::factory()->user->create();
		$orphan  = $this->make_stamped_unsaved_attachment( $user_id, 40, $saved_meta );
		$held    = $this->make_stamped_unsaved_attachment( $user_id, 40, $saved_meta );
		bp_update_user_meta( $user_id, 'draft_user', array( 'data_key' => 'draft_user', '_draft_saved_at' => time(), 'data' => array( $draft_type => array( array( 'id' => $held ) ) ) ) );

		$result = $this->run_stamp_sweep_one_day();

		$this->isolate_draft_maintenance();

		$this->assertGreaterThanOrEqual( 1, $result['released'] );
		$this->assertSame( '', (string) get_post_meta( $orphan, 'bb_media_draft', true ), 'The unreferenced stamp is released.' );
		$this->assertSame( '1', (string) get_post_meta( $held, 'bb_media_draft', true ), 'A file a stored draft holds keeps its stamp.' );
	}

	/**
	 * A feature-image marker is only read against the feature-image
	 * saved flag, never against another type's.
	 */
	public function test_stamp_sweep_never_reads_a_marker_against_another_types_saved_flag() {
		$this->isolate_draft_maintenance();
		$id = self::factory()->post->create(
			array(
				'post_type'     => 'attachment',
				'post_status'   => 'inherit',
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ),
				'post_date'     => gmdate( 'Y-m-d H:i:s', time() - 40 * DAY_IN_SECONDS ),
			)
		);
		update_post_meta( $id, 'bp_document_saved', '0' );
		update_post_meta( $id, 'bb_activity_post_feature_image_draft', '1' );

		$this->run_stamp_sweep_one_day();
		$this->isolate_draft_maintenance();

		$this->assertSame( '1', (string) get_post_meta( $id, 'bb_activity_post_feature_image_draft', true ) );
	}

	/**
	 * Filter the user meta budget for the budget tests below.
	 *
	 * @var int
	 */
	protected $meta_budget = 0;

	/**
	 * Return $this->meta_budget.
	 *
	 * @return int
	 */
	public function filter_meta_budget() {
		return $this->meta_budget;
	}

	/**
	 * Bytes of a user's meta that are not drafts.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	protected function non_draft_meta_bytes( $user_id ) {
		bb_draft_flush_user_meta_sizes( $user_id );
		$sizes = bb_draft_get_user_meta_sizes( $user_id );

		return (int) $sizes['total'] - (int) array_sum( $sizes['drafts'] );
	}

	/**
	 * A save that does not fit next to the member's other meta is
	 * refused as 'meta_budget'.
	 */
	public function test_meta_budget_refusal_reports_meta_budget() {
		$user_id = self::factory()->user->create();
		bp_update_user_meta( $user_id, 'unrelated_heavy_meta', str_repeat( 'x', 2000 ) );
		$this->meta_budget = 1000;

		add_filter( 'bb_draft_user_meta_budget', array( $this, 'filter_meta_budget' ) );
		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 500 );
		remove_filter( 'bb_draft_user_meta_budget', array( $this, 'filter_meta_budget' ) );

		$this->assertFalse( $result['allowed'] );
		$this->assertSame( 'meta_budget', $result['reason'] );
	}

	/**
	 * When the member's other meta is small, a save over the
	 * draft headroom evicts the oldest draft instead of being refused.
	 */
	public function test_meta_budget_evicts_drafts_down_to_the_headroom() {
		$user_id = self::factory()->user->create();
		bp_update_user_meta( $user_id, 'draft_group_1', array( 'data_key' => 'draft_group_1', '_draft_saved_at' => time() - HOUR_IN_SECONDS, 'data' => array( 'content' => str_repeat( 'y', 600 ) ) ) );
		$this->meta_budget = $this->non_draft_meta_bytes( $user_id ) + 1000;

		add_filter( 'bb_draft_user_meta_budget', array( $this, 'filter_meta_budget' ) );
		$result = bb_draft_enforce_user_budget( $user_id, 'draft_user', 500 );
		remove_filter( 'bb_draft_user_meta_budget', array( $this, 'filter_meta_budget' ) );

		$this->assertTrue( $result['allowed'], 'Room is made by evicting the older draft, not by refusing.' );
		$this->assertSame( array( 'draft_group_1' ), $result['evicted'], 'Drafts are held to the headroom left by the other meta.' );
	}

	/**
	 * A non-base64 data: URI is stripped by the activity save
	 * handler too, through the slash round-trip.
	 */
	public function test_activity_draft_save_strips_a_non_base64_data_uri_through_the_handler() {
		$user_id = self::factory()->user->create();
		$this->set_current_user( $user_id );

		$rejections = array();
		$on_reject  = function ( $rejected_user_id, $data_key, $size, $reason ) use ( &$rejections ) {
			$rejections[] = $reason;
		};
		add_action( 'bb_draft_cap_rejected', $on_reject, 10, 4 );

		$this->drive_activity_draft_save(
			'draft_user',
			array(
				'content' => '<p>before</p><img src="data:image/svg+xml,' . str_repeat( 'A', 2 * (int) bb_draft_max_size() ) . '"><p>after</p>',
			)
		);

		remove_action( 'bb_draft_cap_rejected', $on_reject, 10 );

		$stored = bp_get_user_meta( $user_id, 'draft_user', true );

		$this->assertSame( array(), $rejections );
		$this->assertIsArray( $stored );
		$this->assertStringContainsString( 'before', $stored['data']['content'] );
		$this->assertStringContainsString( 'after', $stored['data']['content'] );
		$this->assertStringNotContainsString( 'data:', $stored['data']['content'] );
	}

	/**
	 * A forum draft row with two inner drafts, each holding its own stamped
	 * file, plus a draft_group_1 row holding a third.
	 *
	 * @param int $user_id Owner.
	 * @return int[] Attachment IDs: forum A, forum B, group C.
	 */
	protected function make_forum_row_and_group_draft( $user_id ) {
		$a = $this->make_stamped_unsaved_attachment( $user_id, 1 );
		$b = $this->make_stamped_unsaved_attachment( $user_id, 1 );
		$c = $this->make_stamped_unsaved_attachment( $user_id, 1 );

		bp_update_user_meta(
			$user_id,
			'bb_user_topic_reply_draft',
			array(
				'draft_topic'   => array( 'data' => array( 'bbp_topic_content' => 'one', 'bbp_media' => wp_json_encode( array( array( 'id' => $a ) ) ) ) ),
				'draft_reply_5' => array( 'data' => array( 'bbp_reply_content' => 'two', 'bbp_media' => wp_json_encode( array( array( 'id' => $b ) ) ) ) ),
			)
		);
		bp_update_user_meta( $user_id, 'draft_group_1', array( 'data_key' => 'draft_group_1', 'data' => array( 'media' => array( array( 'id' => $c ) ) ) ) );
		bb_draft_flush_user_meta_sizes( $user_id );

		return array( $a, $b, $c );
	}

	/**
	 * Disposing a whole forum row releases the stamps of its
	 * own inner drafts; only other rows can keep a file.
	 */
	public function test_dispose_whole_forum_row_releases_its_own_inner_stamps() {
		$user_id = self::factory()->user->create();
		list( $a, $b, $c ) = $this->make_forum_row_and_group_draft( $user_id );

		bb_draft_dispose( $user_id, 'bb_user_topic_reply_draft' );

		$this->assertSame( '', (string) get_post_meta( $a, 'bb_media_draft', true ) );
		$this->assertSame( '', (string) get_post_meta( $b, 'bb_media_draft', true ) );
		$this->assertSame( '1', (string) get_post_meta( $c, 'bb_media_draft', true ), 'Another row\'s file keeps its stamp.' );
	}

	/**
	 * The whole-row collector leaves the excluded forum row
	 * out entirely.
	 */
	public function test_collect_other_row_referenced_ids_excludes_the_whole_forum_row() {
		$user_id = self::factory()->user->create();
		list( , , $c ) = $this->make_forum_row_and_group_draft( $user_id );

		$this->assertSame( array( $c ), array_values( array_map( 'intval', bb_draft_collect_other_row_referenced_ids( $user_id, 'bb_user_topic_reply_draft' ) ) ) );
	}

	/**
	 * Contract the whole-row delegate relies on: an empty inner key excludes
	 * nothing inside the forum row; only null excludes the whole row.
	 */
	public function test_collect_other_referenced_ids_with_an_empty_inner_key_keeps_the_forum_row() {
		$user_id = self::factory()->user->create();
		list( $a, $b, $c ) = $this->make_forum_row_and_group_draft( $user_id );

		$ids = array_map( 'intval', bb_draft_collect_other_referenced_ids( $user_id, 'bb_user_topic_reply_draft', '' ) );
		sort( $ids );

		$this->assertSame( array( $a, $b, $c ), $ids );
	}

	/**
	 * Change a member's meta row without touching the cached copy, the way
	 * another request does.
	 *
	 * @param int    $user_id Member.
	 * @param string $key     Stored meta key.
	 * @param mixed  $value   New value.
	 */
	protected function update_user_meta_behind_cache( $user_id, $key, $value ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- the cached copy must stay stale.
		$wpdb->update( $wpdb->usermeta, array( 'meta_value' => maybe_serialize( $value ) ), array( 'user_id' => $user_id, 'meta_key' => $key ) );
	}

	/**
	 * Once the lock call returns, the member's meta is read again, whether
	 * the lock was taken or the wait timed out.
	 */
	public function test_draft_lock_forgets_meta_cached_before_the_wait() {
		$user_id = self::factory()->user->create();
		$once    = function () {
			return 1;
		};

		bp_update_user_meta( $user_id, 'draft_user', array( 'data' => array( 'content' => 'old' ) ) );
		bp_get_user_meta( $user_id, 'draft_user', true );
		$this->update_user_meta_behind_cache( $user_id, 'draft_user', array( 'data' => array( 'content' => 'new' ) ) );

		$locked = bb_draft_lock_user_drafts( $user_id );
		$seen   = bp_get_user_meta( $user_id, 'draft_user', true );
		bb_draft_unlock_user_drafts( $user_id, $locked );

		$this->assertTrue( $locked );
		$this->assertSame( 'new', $seen['data']['content'] );

		$this->update_user_meta_behind_cache( $user_id, 'draft_user', array( 'data' => array( 'content' => 'newest' ) ) );
		$this->hold_foreign_lock( 'bb_draft_save_lock_' . $user_id );
		add_filter( 'bb_draft_user_lock_attempts', $once );
		$timed_out = bb_draft_lock_user_drafts( $user_id );
		remove_filter( 'bb_draft_user_lock_attempts', $once );
		$this->free_foreign_lock( 'bb_draft_save_lock_' . $user_id );

		$this->assertFalse( $timed_out );
		$this->assertSame( 'newest', bp_get_user_meta( $user_id, 'draft_user', true )['data']['content'] );
	}

	/**
	 * Bringing one draft key up to date does not store this request's old
	 * copy of the member's other meta again; an unchanged key leaves the
	 * cached entry alone.
	 */
	public function test_fresh_value_never_writes_back_the_other_meta() {
		$user_id = self::factory()->user->create();

		bp_update_user_meta( $user_id, 'draft_user', array( 'data' => array( 'content' => 'old' ) ) );
		update_user_meta( $user_id, 'bb_test_other', 'old' );
		get_user_meta( $user_id );

		bb_draft_fresh_value( $user_id, 'draft_user', true );
		$this->assertIsArray( wp_cache_get( $user_id, 'user_meta' ), 'Nothing changed, so the entry stays.' );

		$this->update_user_meta_behind_cache( $user_id, 'draft_user', array( 'data' => array( 'content' => 'new' ) ) );
		$this->update_user_meta_behind_cache( $user_id, 'bb_test_other', 'new' );

		$value = bb_draft_fresh_value( $user_id, 'draft_user', true );

		$this->assertSame( 'new', $value['data']['content'] );
		$this->assertSame( 'new', get_user_meta( $user_id, 'bb_test_other', true ) );
	}

	/**
	 * Reading one option from the database does not put this request's old
	 * copy of the shared option lists back into a persistent cache.
	 */
	public function test_fresh_site_option_leaves_the_shared_option_lists_alone() {
		$name  = 'bb_test_fresh_option';
		$group = is_multisite() ? 'site-options' : 'options';
		$list  = is_multisite() ? get_current_network_id() . ':notoptions' : 'notoptions';

		delete_site_option( $name );
		get_site_option( $name );
		$before = wp_cache_get( $list, $group );
		$this->assertArrayHasKey( $name, $before, 'Premise: the option is known to be missing.' );

		$real                       = $GLOBALS['wp_object_cache'];
		$cache                      = new class( $real ) {
			public $real;
			public $server = array();
			public $sets   = array();
			public function __construct( $real ) {
				$this->real = $real;
			}
			public function get( $key, $group = 'default', $force = false, &$found = null ) {
				if ( $force && isset( $this->server[ $group . '|' . $key ] ) ) {
					$found = true;
					return $this->server[ $group . '|' . $key ];
				}
				return $this->real->get( $key, $group, $force, $found );
			}
			public function set( $key, $data, $group = 'default', $expire = 0 ) {
				$this->sets[ $group . '|' . $key ] = $data;
				return $this->real->set( $key, $data, $group, $expire );
			}
			public function __call( $method, $args ) {
				return call_user_func_array( array( $this->real, $method ), $args );
			}
		};
		$GLOBALS['wp_object_cache'] = $cache;

		$missing      = bb_draft_fresh_site_option( $name, 'fallback' );
		$missing_sets = $cache->sets;

		// Another request stores the option, and changes the shared list.
		$GLOBALS['wp_object_cache'] = $real;
		$this->insert_site_option_row( $name, 'stored' );
		$cache->server[ $group . '|' . $list ] = array(
			$name                   => true,
			'bb_test_other_request' => true,
		);
		$GLOBALS['wp_object_cache']            = $cache;

		$stored = bb_draft_fresh_site_option( $name, 'fallback' );

		$GLOBALS['wp_object_cache'] = $real;
		delete_site_option( $name );
		wp_cache_set( $list, $before, $group );

		$this->assertSame( 'fallback', $missing );
		$this->assertArrayNotHasKey( $group . '|' . $list, $missing_sets, 'A missing option writes no shared list.' );
		$this->assertSame( 'stored', $stored );
		$this->assertSame( array( 'bb_test_other_request' => true ), $cache->sets[ $group . '|' . $list ], 'Only this option leaves the list; the other request\'s entry stays.' );
		$this->assertArrayNotHasKey( 'options|alloptions', $cache->sets );
	}

	/**
	 * Store a network option straight in the database.
	 *
	 * @param string $name  Option name.
	 * @param string $value Value.
	 */
	protected function insert_site_option_row( $name, $value ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
		if ( is_multisite() ) {
			$wpdb->insert( $wpdb->sitemeta, array( 'site_id' => get_current_network_id(), 'meta_key' => $name, 'meta_value' => $value ) );
		} else {
			$wpdb->insert( $wpdb->options, array( 'option_name' => $name, 'option_value' => $value, 'autoload' => 'no' ) );
		}
		// phpcs:enable
	}

	/**
	 * The sweep reads the pending-reference ledger from the database, so an ID
	 * another request recorded is seen even when this request has it cached.
	 */
	public function test_pending_references_are_read_from_storage() {
		global $wpdb;

		$token = bb_draft_reference_scan_begin();
		bb_draft_record_pending_reference_ids( array( 5 ) );
		bb_draft_peek_pending_reference_ids();

		$ledger = maybe_serialize(
			array(
				'ids' => array(
					5  => true,
					99 => true,
				),
			)
		);
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery
		if ( is_multisite() ) {
			$wpdb->update( $wpdb->sitemeta, array( 'meta_value' => $ledger ), array( 'meta_key' => 'bb_draft_pending_reference_ids' ) );
		} else {
			$wpdb->update( $wpdb->options, array( 'option_value' => $ledger ), array( 'option_name' => 'bb_draft_pending_reference_ids' ) );
		}
		// phpcs:enable

		$ids = bb_draft_peek_pending_reference_ids()['ids'];
		bb_draft_reference_scan_end( $token );

		$this->assertContains( 99, $ids );
	}

	/**
	 * A stamp pass whose candidate query fails is reported incomplete.
	 */
	public function test_cleanup_passes_report_a_failed_stamp_query() {
		global $wpdb;

		$this->isolate_draft_maintenance();
		add_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$break_query = function ( $sql ) {
			return false !== strpos( $sql, 'SELECT DISTINCT p.ID' ) && false !== strpos( $sql, 'bb_draft_evicted_at' ) ? 'SELECT * FROM bb_draft_no_such_table' : $sql;
		};
		add_filter( 'query', $break_query );
		$suppress = $wpdb->suppress_errors( true );

		$result = bb_drafts_run_cleanup_passes();

		$wpdb->suppress_errors( $suppress );
		remove_filter( 'query', $break_query );
		remove_filter( 'bb_draft_retention_days', array( $this, 'filter_one_day_retention' ) );
		$this->isolate_draft_maintenance();

		$this->assertSame( array( 'stamps' ), $result['incomplete'] );
	}

	/**
	 * Two requests find the same expired lock; the slower one does not take it
	 * from the faster one.
	 */
	public function test_expired_lock_goes_to_one_request_only() {
		$name  = 'bb_test_expired_lock';
		$taken = false;
		$this->hold_foreign_lock( $name, -5 );
		$faster = function ( $sql ) use ( &$taken, $name ) {
			if ( ! $taken && 0 === strpos( ltrim( $sql ), 'UPDATE' ) && false !== strpos( $sql, $name ) ) {
				$taken = true;
				$this->hold_foreign_lock( $name, 10 );
			}
			return $sql;
		};
		add_filter( 'query', $faster );

		$got = bb_draft_acquire_mutex( $name, 10 );

		remove_filter( 'query', $faster );
		bb_draft_release_mutex( $name );
		$this->free_foreign_lock( $name );

		$this->assertTrue( $taken, 'Premise: the other request took it first.' );
		$this->assertFalse( $got );
	}

	/**
	 * Healing members one by one keeps the maintenance lock alive.
	 */
	public function test_member_healing_refreshes_the_maintenance_lock() {
		$this->isolate_draft_maintenance();
		update_site_option(
			'bb_draft_oneshot_state',
			array(
				'cursor'      => 0,
				'scan_done'   => true,
				'heavy_users' => self::factory()->user->create_many( 3 ),
			)
		);
		$this->maintenance_lock_sets = 0;
		add_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );

		bb_drafts_oneshot_batch( 0 );

		remove_filter( 'pre_set_site_transient_bb_draft_maintenance_lock', array( $this, 'count_maintenance_lock_set' ) );
		$this->isolate_draft_maintenance();

		$this->assertGreaterThanOrEqual( 3, $this->maintenance_lock_sets, 'Once per member.' );
	}

	/**
	 * A sweep whose recording window was taken over just before it releases
	 * anything stops and releases nothing.
	 */
	public function test_sweep_stops_when_its_window_is_replaced_before_the_release() {
		$this->isolate_draft_maintenance();
		$orphan  = $this->make_stamped_unsaved_attachment( self::factory()->user->create() );
		$replace = function ( $batch_size ) {
			set_site_transient( 'bb_draft_reference_scan_active', 'someone-else', 1800 );
			return $batch_size;
		};
		add_filter( 'bb_draft_stamp_sweep_batch_size', $replace );

		$result = $this->run_stamp_sweep_one_day();

		remove_filter( 'bb_draft_stamp_sweep_batch_size', $replace );
		$this->isolate_draft_maintenance();

		$this->assertSame( 'scan_window_lost', $result['reason'] );
		$this->assertSame( '1', (string) get_post_meta( $orphan, 'bb_media_draft', true ) );
	}
}
