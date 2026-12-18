<?php
/**
 * Moving a photo of a multi-photo activity post into an album (PROD-10840).
 *
 * The moved photo stays in the original post, but takes the privacy of its new album.
 * The original post must keep its photos, structure and privacy, and must not turn into
 * an "album post". The web feed and the REST API must only show the moved photo to
 * users who can see its album.
 *
 * @group media
 * @group media_move_to_album
 * @group PROD10840
 */
class BP_Tests_Media_Move_To_Album_From_Activity extends BP_UnitTestCase {

	/**
	 * Post owner.
	 *
	 * @var int
	 */
	protected $owner;

	/**
	 * Another member who is not a friend of the owner.
	 *
	 * @var int
	 */
	protected $viewer;

	public function setUp(): void {
		parent::setUp();

		if ( ! bp_is_active( 'media' ) || ! bp_is_active( 'activity' ) || ! function_exists( 'bb_media_get_activity_album_id' ) ) {
			$this->markTestSkipped( 'The media and activity components are not loaded.' );
		}

		update_option( 'bp_media_profile_media_support', 1 );
		update_option( 'bp_media_profile_albums_support', 1 );

		$this->owner  = self::factory()->user->create();
		$this->viewer = self::factory()->user->create();

		self::set_current_user( $this->owner );
	}

	public function tearDown(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tearDown();
	}

	/**
	 * Create an activity post with photos, the way the activity form saves them.
	 *
	 * @param int    $count    Number of photos.
	 * @param int    $album_id Album the photos are uploaded to. 0 for none.
	 * @param string $privacy  Post privacy.
	 *
	 * @return array Parent activity ID and media IDs.
	 */
	protected function create_post( $count, $album_id = 0, $privacy = 'public' ) {
		$parent_id = bp_activity_add(
			array(
				'user_id'   => $this->owner,
				'component' => 'activity',
				'type'      => 'activity_update',
				'privacy'   => $privacy,
				'content'   => 'PROD-10840 post',
			)
		);

		$media_ids = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$attachment_id = self::factory()->attachment->create(
				array(
					'post_author'    => $this->owner,
					'post_mime_type' => 'image/png',
					'post_type'      => 'attachment',
				)
			);

			$child_id = bp_activity_add(
				array(
					'user_id'           => $this->owner,
					'component'         => 'activity',
					'type'              => 'activity_update',
					'privacy'           => 'media',
					'hide_sitewide'     => true,
					'secondary_item_id' => $parent_id,
				)
			);

			$media_id = bp_media_add(
				array(
					'attachment_id' => $attachment_id,
					'user_id'       => $this->owner,
					'title'         => 'Photo ' . $i,
					'privacy'       => $privacy,
					'activity_id'   => $child_id,
					'album_id'      => $album_id,
				)
			);

			bp_activity_update_meta( $child_id, 'bp_media_activity', '1' );
			bp_activity_update_meta( $child_id, 'bp_media_id', $media_id );
			update_post_meta( $attachment_id, 'bp_media_activity_id', $child_id );
			update_post_meta( $attachment_id, 'bp_media_parent_activity_id', $parent_id );
			update_post_meta( $attachment_id, 'bp_media_saved', 1 );

			$media_ids[] = $media_id;
		}

		bp_activity_update_meta( $parent_id, 'bp_media_ids', implode( ',', $media_ids ) );

		return array( $parent_id, $media_ids );
	}

	/**
	 * Create an album of the owner.
	 *
	 * @param string $privacy Album privacy.
	 *
	 * @return int
	 */
	protected function create_album( $privacy = 'onlyme' ) {
		return bp_album_add(
			array(
				'user_id' => $this->owner,
				'title'   => 'PROD-10840 album',
				'privacy' => $privacy,
			)
		);
	}

	/**
	 * Change the privacy of an album and save it.
	 *
	 * @param int    $album_id Album ID.
	 * @param string $privacy  New privacy.
	 */
	protected function set_album_privacy( $album_id, $privacy ) {
		$album          = new BP_Media_Album( $album_id );
		$album->privacy = $privacy;
		$album->save();
	}

	/**
	 * Media IDs the REST activity endpoint returns for an activity, as a user.
	 *
	 * @param int $activity_id Activity ID.
	 * @param int $user_id     User ID. 0 for a logged-out visitor.
	 *
	 * @return array
	 */
	protected function get_rest_media_ids( $activity_id, $user_id ) {
		self::set_current_user( $user_id );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/buddyboss/v1/activity/' . $activity_id ) );
		$this->assertSame( 200, $response->get_status() );

		$data = $response->get_data();
		$ids  = wp_list_pluck( (array) ( $data['bp_media_ids'] ?? array() ), 'id' );
		$ids  = array_map( 'intval', $ids );
		sort( $ids );

		return $ids;
	}

	public function test_multi_media_parent_activity_is_found_only_for_multi_media_posts() {
		list( $parent_id, $media_ids ) = $this->create_post( 2 );
		list( , $single_media_ids )    = $this->create_post( 1 );

		$parent = bb_media_get_multi_media_parent_activity( new BP_Media( $media_ids[0] ) );
		$this->assertInstanceOf( 'BP_Activity_Activity', $parent );
		$this->assertSame( $parent_id, (int) $parent->id );

		$this->assertFalse( bb_media_get_multi_media_parent_activity( new BP_Media( $single_media_ids[0] ) ) );
	}

	public function test_moving_one_photo_keeps_the_original_post_intact() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 3 );
		$original_media_ids            = bp_activity_get_meta( $parent_id, 'bp_media_ids', true );
		$child_id                      = (int) get_post_meta( ( new BP_Media( $media_ids[0] ) )->attachment_id, 'bp_media_activity_id', true );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$this->assertSame( $original_media_ids, bp_activity_get_meta( $parent_id, 'bp_media_ids', true ), 'The post keeps all its photos.' );
		$this->assertSame( $parent_id, (int) ( new BP_Activity_Activity( $child_id ) )->secondary_item_id, 'The photo activity stays attached to the post.' );
		$this->assertSame( 'public', ( new BP_Activity_Activity( $parent_id ) )->privacy );

		$moved = new BP_Media( $media_ids[0] );
		$this->assertSame( $album_id, (int) $moved->album_id );
		$this->assertSame( 'onlyme', $moved->privacy, 'The moved photo takes the album privacy.' );
		$this->assertSame( 'public', ( new BP_Media( $media_ids[1] ) )->privacy );

		$this->assertSame( 0, bb_media_get_activity_album_id( $parent_id ), 'The post is not an album post.' );
		$this->assertTrue( bb_media_is_moved_from_parent_activity( $media_ids[0] ) );
		$this->assertFalse( bb_media_is_moved_from_parent_activity( $media_ids[1] ) );
	}

	public function test_moving_every_photo_into_the_same_album_does_not_make_an_album_post() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 2 );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );
		bp_media_move_media_to_album( $media_ids[1], $album_id, 0 );

		$this->assertNotEmpty( bp_activity_get_meta( $parent_id, 'bb_media_root_activity', true ), 'The post is marked as created outside an album.' );
		$this->assertEmpty( bp_activity_get_meta( $parent_id, 'bp_media_album_activity', true ) );
		$this->assertSame( 0, bb_media_get_activity_album_id( $parent_id ) );
		$this->assertTrue( bb_media_is_moved_from_parent_activity( $media_ids[0] ) );
		$this->assertTrue( bb_media_is_moved_from_parent_activity( $media_ids[1] ) );

		$edit_data = bp_activity_get_edit_data( $parent_id );
		$this->assertNotEmpty( $edit_data['can_edit_privacy'], 'The post privacy stays editable.' );

		// Moving the photos back to the root does not turn it into an album post either.
		bp_media_move_media_to_album( $media_ids[0], 0, 0 );
		bp_media_move_media_to_album( $media_ids[1], 0, 0 );

		$this->assertSame( 0, bb_media_get_activity_album_id( $parent_id ) );
	}

	public function test_album_post_keeps_its_album_after_a_photo_is_moved() {
		$album_id                      = $this->create_album( 'onlyme' );
		$other_album_id                = $this->create_album( 'loggedin' );
		list( $parent_id, $media_ids ) = $this->create_post( 2, $album_id, 'onlyme' );

		// Older album posts have no album meta. Their album comes from their photos.
		$this->assertEmpty( bp_activity_get_meta( $parent_id, 'bp_media_album_activity', true ) );
		$this->assertSame( $album_id, bb_media_get_activity_album_id( $parent_id ) );

		bp_media_move_media_to_album( $media_ids[0], $other_album_id, 0 );

		$this->assertSame( $album_id, (int) bp_activity_get_meta( $parent_id, 'bp_media_album_activity', true ), 'The album is saved before the move.' );
		$this->assertSame( $album_id, bb_media_get_activity_album_id( $parent_id ) );
		$this->assertTrue( bb_media_is_moved_from_parent_activity( $media_ids[0] ) );
		$this->assertFalse( bb_media_is_moved_from_parent_activity( $media_ids[1] ) );

		// The post still follows its own album.
		$this->set_album_privacy( $album_id, 'loggedin' );
		$this->assertSame( 'loggedin', ( new BP_Activity_Activity( $parent_id ) )->privacy );
	}

	public function test_changing_post_privacy_keeps_the_moved_photo_album_privacy() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 3 );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$activity                 = new BP_Activity_Activity( $parent_id );
		$activity->privacy        = 'loggedin';
		$activity->title_required = false;
		$activity->save();

		$this->assertSame( 'onlyme', ( new BP_Media( $media_ids[0] ) )->privacy );
		$this->assertSame( 'loggedin', ( new BP_Media( $media_ids[1] ) )->privacy );
	}

	public function test_changing_album_privacy_does_not_change_the_original_post() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 2 );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );
		$this->set_album_privacy( $album_id, 'friends' );

		$this->assertSame( 'public', ( new BP_Activity_Activity( $parent_id ) )->privacy );
		$this->assertSame( 'friends', ( new BP_Media( $media_ids[0] ) )->privacy );
		$this->assertSame( 'public', ( new BP_Media( $media_ids[1] ) )->privacy );
	}

	public function test_moving_a_photo_back_to_root_takes_the_post_privacy() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 2, 0, 'loggedin' );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );
		$this->assertSame( 'onlyme', ( new BP_Media( $media_ids[0] ) )->privacy );

		bp_media_move_media_to_album( $media_ids[0], 0, 0 );

		$this->assertSame( 'loggedin', ( new BP_Media( $media_ids[0] ) )->privacy );
		$this->assertFalse( bb_media_is_moved_from_parent_activity( $media_ids[0] ) );
	}

	public function test_moved_photo_is_listed_in_its_new_album() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 2 );

		// Prime the album media cache before the move.
		BP_Media::get_album_media_ids( $album_id );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$this->assertContains( $media_ids[0], array_map( 'intval', (array) BP_Media::get_album_media_ids( $album_id ) ) );
	}

	public function test_rest_update_of_a_moved_photo_leaves_the_original_post_alone() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 3 );
		$original_media_ids            = bp_activity_get_meta( $parent_id, 'bp_media_ids', true );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$moved    = new BP_Media( $media_ids[0] );
		$endpoint = new BP_REST_Media_Endpoint();
		$endpoint->bp_rest_create_media(
			array(
				'id'            => $moved->id,
				'privacy'       => $moved->privacy,
				'attachment_id' => $moved->attachment_id,
				'group_id'      => 0,
				'album_id'      => $moved->album_id,
				'activity_id'   => $moved->activity_id,
				'user_id'       => $this->owner,
				'content'       => 'New description',
			)
		);

		$this->assertSame( 'public', ( new BP_Activity_Activity( $parent_id ) )->privacy );
		$this->assertSame( $original_media_ids, bp_activity_get_meta( $parent_id, 'bp_media_ids', true ) );
		$this->assertSame( 'onlyme', ( new BP_Media( $media_ids[0] ) )->privacy );
		$this->assertSame( 'public', ( new BP_Media( $media_ids[1] ) )->privacy );
	}

	public function test_activity_media_privacy_scope_depends_on_the_viewer() {
		list( $parent_id ) = $this->create_post( 2 );
		$activity          = new BP_Activity_Activity( $parent_id );

		self::set_current_user( $this->owner );
		$this->assertContains( 'onlyme', bb_media_get_activity_media_privacy( $activity ) );

		self::set_current_user( $this->viewer );
		$privacy = bb_media_get_activity_media_privacy( $activity );
		$this->assertContains( 'public', $privacy );
		$this->assertNotContains( 'onlyme', $privacy );

		$this->assertSame( array(), bb_media_get_activity_media_privacy( null ) );
	}

	public function test_rest_activity_hides_a_moved_only_me_photo_from_other_users() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 3 );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$all = array_map( 'intval', $media_ids );
		sort( $all );
		$this->assertSame( $all, $this->get_rest_media_ids( $parent_id, $this->owner ), 'The owner sees every photo.' );

		$visible = array_map( 'intval', array_slice( $media_ids, 1 ) );
		sort( $visible );
		$this->assertSame( $visible, $this->get_rest_media_ids( $parent_id, $this->viewer ), 'Another member does not get the Only Me photo.' );
		$this->assertSame( $visible, $this->get_rest_media_ids( $parent_id, 0 ), 'A logged-out visitor does not get the Only Me photo.' );
	}

	/**
	 * Media IDs the web feed loads for an activity, as a user.
	 *
	 * @param int $activity_id Activity ID.
	 * @param int $user_id     User ID.
	 *
	 * @return array
	 */
	protected function get_feed_media_ids( $activity_id, $user_id ) {
		global $media_template;

		self::set_current_user( $user_id );
		$media_template = null;

		bb_media_get_activity_media( new BP_Activity_Activity( $activity_id ) );

		$ids = ! empty( $media_template->medias ) ? array_map( 'intval', wp_list_pluck( $media_template->medias, 'id' ) ) : array();
		sort( $ids );

		return $ids;
	}

	public function test_web_feed_hides_a_moved_only_me_photo_from_other_users() {
		$album_id                      = $this->create_album( 'onlyme' );
		list( $parent_id, $media_ids ) = $this->create_post( 3 );

		bp_media_move_media_to_album( $media_ids[0], $album_id, 0 );

		$all = array_map( 'intval', $media_ids );
		sort( $all );
		$this->assertSame( $all, $this->get_feed_media_ids( $parent_id, $this->owner ), 'The owner sees every photo.' );

		$visible = array_map( 'intval', array_slice( $media_ids, 1 ) );
		sort( $visible );
		$this->assertSame( $visible, $this->get_feed_media_ids( $parent_id, $this->viewer ), 'Another member does not see the Only Me photo.' );
	}
}
