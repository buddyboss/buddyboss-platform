<?php
/**
 * Cache invalidation for moderation actions.
 *
 * Blocks, reports, hides and suspensions used to empty the whole object cache
 * with `wp_cache_flush()`. They must now clear only the caches whose results
 * moderation changes, and leave the rest of the object cache warm.
 *
 * @group moderation
 * @group cache
 */
class BP_Tests_Moderation_Cache_Invalidation extends BP_UnitTestCase {

	protected $member_id;
	protected $other_id;

	public function set_up() {
		parent::set_up();
		$this->reset_media_upload_globals();

		$this->member_id = self::factory()->user->create();
		$this->other_id  = self::factory()->user->create();

		update_option( 'bpm_blocking_member_blocking', 1 );
	}

	public function tear_down() {
		$this->reset_media_upload_globals();
		parent::tear_down();
	}

	/**
	 * Reset the request globals bp_activity_media_add() reads on bp_media_add.
	 *
	 * Posting an activity comment leaves $bp_new_activity_comment set, which would turn photos
	 * added later in the same PHP process into comment photos.
	 */
	protected function reset_media_upload_globals() {
		foreach ( array( 'bp_media_upload_count', 'bp_new_activity_comment', 'bp_activity_post_update_id', 'bp_activity_post_update', 'bb_activity_comment_edit', 'bb_activity_comment_edit_id' ) as $global ) {
			$GLOBALS[ $global ] = null;
		}
	}

	/**
	 * Block a member, the way the block button does.
	 *
	 * @param int $blocker_id Member who blocks.
	 * @param int $blocked_id Member who is blocked.
	 */
	protected function block( $blocker_id, $blocked_id ) {
		$this->set_current_user( $blocker_id );

		bp_moderation_add(
			array(
				'content_id'   => $blocked_id,
				'content_type' => BP_Moderation_Members::$moderation_type,
				'note'         => 'Member block',
			)
		);
	}

	/**
	 * Forget what this request already worked out, as the next page load would.
	 *
	 * Only the persistent object cache should carry results from one request to the next.
	 */
	protected function start_new_request() {
		if ( method_exists( 'BP_Core_Suspend', 'bb_reset_request_suspended_content' ) ) {
			BP_Core_Suspend::bb_reset_request_suspended_content();
		}
		if ( method_exists( 'BP_Moderation', 'bb_reset_reported_in_request' ) ) {
			BP_Moderation::bb_reset_reported_in_request();
		}
		if ( method_exists( 'BP_Moderation_Activity_Comment', 'bb_reset_viewer_states' ) ) {
			BP_Moderation_Activity_Comment::bb_reset_viewer_states();
		}
		if ( method_exists( 'BP_Activity_Activity', 'bb_reset_viewer_children_counts' ) ) {
			BP_Activity_Activity::bb_reset_viewer_children_counts();
		}
	}

	/**
	 * Hide or unhide an item as a site admin does from the moderation screens.
	 *
	 * @param string $action       'hide' or 'unhide'.
	 * @param int    $content_id   Item ID.
	 * @param string $content_type Moderation item type.
	 */
	protected function moderate( $action, $content_id, $content_type ) {
		$args = array(
			'content_id'   => $content_id,
			'content_type' => $content_type,
		);

		if ( 'hide' === $action ) {
			bp_moderation_hide( $args );
		} else {
			bp_moderation_unhide( $args );
		}

		$this->start_new_request();
	}

	/**
	 * Add a photo to a group with the activity that posts it, as the group photo uploader does.
	 *
	 * @param int $group_id Group ID.
	 *
	 * @return int Photo ID.
	 */
	protected function add_group_photo( $group_id ) {
		$activity_id = self::factory()->activity->create(
			array(
				'user_id'   => $this->member_id,
				'component' => buddypress()->groups->id,
				'type'      => 'activity_update',
				'item_id'   => $group_id,
			)
		);
		$media_id    = bp_media_add(
			array(
				'attachment_id' => self::factory()->attachment->create( array( 'post_author' => $this->member_id ) ),
				'user_id'       => $this->member_id,
				'group_id'      => $group_id,
				'activity_id'   => $activity_id,
			)
		);
		bp_activity_update_meta( $activity_id, 'bp_media_ids', $media_id );

		return $media_id;
	}

	/**
	 * Run the background job that hides the related content of a hidden item, as WP Cron would.
	 *
	 * @param string $hook    Hide action of the item type, for example 'bp_suspend_hide_activity'.
	 * @param string $class   Suspend class hooked to that action.
	 * @param int    $item_id Hidden item ID.
	 */
	protected function run_hide_related_content_job( $hook, $class, $item_id ) {
		global $wp_filter;

		foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof $class ) {
					$callback['function'][0]->hide_related_content( $item_id, 1, array( 'parent_id' => $class::$type . '_' . $item_id ) );
					$this->start_new_request();

					return;
				}
			}
		}

		$this->fail( "No {$class} instance is hooked to {$hook}." );
	}

	public function test_block_keeps_unrelated_object_cache() {
		wp_cache_set( 'sentinel', 'kept', 'bb_moderation_test' );

		$this->block( $this->member_id, $this->other_id );

		$this->assertSame( 'kept', wp_cache_get( 'sentinel', 'bb_moderation_test' ) );
	}

	public function test_suspension_keeps_unrelated_object_cache() {
		wp_cache_set( 'sentinel', 'kept', 'bb_moderation_test' );

		BP_Suspend_Member::suspend_user( $this->other_id );

		$this->assertSame( 'kept', wp_cache_get( 'sentinel', 'bb_moderation_test' ) );
	}

	public function test_suspension_resets_document_folder_and_video_query_caches() {
		$groups = array( 'bp_document', 'bp_document_folder', 'bp_video' );
		foreach ( $groups as $group ) {
			wp_cache_set( 'incrementor', 'before', $group );
		}

		BP_Suspend_Member::suspend_user( $this->other_id );

		foreach ( $groups as $group ) {
			$this->assertNotSame( 'before', wp_cache_get( 'incrementor', $group ), $group );
		}
	}

	public function test_suspended_member_leaves_cached_following_list_and_count() {
		bp_start_following(
			array(
				'leader_id'   => $this->other_id,
				'follower_id' => $this->member_id,
			)
		);
		$this->set_current_user( $this->member_id );

		// Prime the cached list and count.
		$this->assertSame( array( $this->other_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 1, $counts['following'] );

		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 0, $counts['following'] );
	}

	public function test_unsuspended_member_returns_to_cached_following_list_and_count() {
		bp_start_following(
			array(
				'leader_id'   => $this->other_id,
				'follower_id' => $this->member_id,
			)
		);
		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->set_current_user( $this->member_id );
		$this->start_new_request();

		// Prime the cached list and count while the member is suspended.
		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 0, $counts['following'] );

		BP_Suspend_Member::unsuspend_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array( $this->other_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 1, $counts['following'] );
	}

	public function test_blocked_member_stops_seeing_blocker_in_cached_following_list_and_count() {
		// The member who will be blocked follows the member who will block them.
		bp_start_following(
			array(
				'leader_id'   => $this->member_id,
				'follower_id' => $this->other_id,
			)
		);
		$this->set_current_user( $this->other_id );

		// Prime the blocked member's cached list and count.
		$this->assertSame( array( $this->member_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->other_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->other_id );
		$this->assertSame( 1, $counts['following'] );

		$this->block( $this->member_id, $this->other_id );
		$this->set_current_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->other_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->other_id );
		$this->assertSame( 0, $counts['following'] );
	}

	public function test_hiding_and_unhiding_a_comment_refreshes_its_cached_hidden_state() {
		$activity_id = self::factory()->activity->create( array( 'user_id' => $this->member_id ) );
		$comment_id  = bp_activity_new_comment(
			array(
				'activity_id' => $activity_id,
				'content'     => 'A reply',
				'user_id'     => $this->other_id,
			)
		);
		$this->assertNotEmpty( $comment_id );

		// Prime the cached state the comment template reads to swap in the blocked comment template.
		$this->assertFalse( BP_Core_Suspend::check_hidden_content( $comment_id, BP_Suspend_Activity_Comment::$type ) );

		$this->moderate( 'hide', $comment_id, BP_Moderation_Activity_Comment::$moderation_type );
		$this->assertTrue( BP_Core_Suspend::check_hidden_content( $comment_id, BP_Suspend_Activity_Comment::$type ) );

		$this->moderate( 'unhide', $comment_id, BP_Moderation_Activity_Comment::$moderation_type );
		$this->assertFalse( BP_Core_Suspend::check_hidden_content( $comment_id, BP_Suspend_Activity_Comment::$type ) );
	}

	public function test_hiding_and_unhiding_a_group_photo_refreshes_the_group_photo_count() {
		$this->set_current_user( $this->member_id );
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$media_id = $this->add_group_photo( $group_id );

		// Prime the cached count.
		$this->assertSame( 1, bp_media_get_total_group_media_count( $group_id ) );

		$this->moderate( 'hide', $media_id, BP_Moderation_Media::$moderation_type );
		$this->assertSame( 0, bp_media_get_total_group_media_count( $group_id ) );

		$this->moderate( 'unhide', $media_id, BP_Moderation_Media::$moderation_type );
		$this->assertSame( 1, bp_media_get_total_group_media_count( $group_id ) );
	}

	public function test_photo_hidden_with_its_activity_leaves_the_group_photo_count() {
		$this->set_current_user( $this->member_id );
		$group_id    = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$media_id    = $this->add_group_photo( $group_id );
		$activity_id = ( new BP_Media( $media_id ) )->activity_id;
		$this->set_current_user( $this->other_id );

		// Prime the cached count.
		$this->assertSame( 1, bp_media_get_total_group_media_count( $group_id ) );

		// The photo is hidden as related content of its activity, by a background job.
		$this->moderate( 'hide', $activity_id, BP_Moderation_Activity::$moderation_type );
		$this->run_hide_related_content_job( 'bp_suspend_hide_activity', 'BP_Suspend_Activity', $activity_id );
		$this->assertTrue( BP_Core_Suspend::check_hidden_content( $media_id, BP_Suspend_Media::$type ) );
		$this->assertSame( 0, bp_media_get_total_group_media_count( $group_id ) );
	}

	public function test_hiding_and_unhiding_a_group_refreshes_its_members_group_counts() {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$this->add_user_to_group( $this->other_id, $group_id );
		$this->set_current_user( $this->other_id );

		// Prime the cached count.
		$this->assertSame( 1, (int) groups_total_groups_for_user( $this->other_id ) );

		$this->moderate( 'hide', $group_id, BP_Moderation_Groups::$moderation_type );
		$this->assertSame( 0, (int) groups_total_groups_for_user( $this->other_id ) );

		$this->moderate( 'unhide', $group_id, BP_Moderation_Groups::$moderation_type );
		$this->assertSame( 1, (int) groups_total_groups_for_user( $this->other_id ) );
	}
}
