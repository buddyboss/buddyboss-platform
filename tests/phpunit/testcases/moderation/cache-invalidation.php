<?php
/**
 * Cache invalidation for moderation actions.
 *
 * Blocks, reports, hides and suspensions used to empty the whole object cache
 * with `wp_cache_flush()`. They must now clear only the caches whose results
 * moderation changes, and leave the rest of the object cache warm. Work that
 * grows with a member's network or a group's size runs in background jobs, which
 * these tests run the way WP Cron would.
 *
 * @group moderation
 * @group cache
 */
class BP_Tests_Moderation_Cache_Invalidation extends BP_UnitTestCase {

	protected $member_id;
	protected $other_id;

	/**
	 * Number of times bb_moderation_clear_visibility_cache() ran.
	 *
	 * @var int
	 */
	protected $visibility_resets = 0;

	public function set_up() {
		parent::set_up();
		$this->reset_media_upload_globals();
		$this->empty_background_queue();

		$this->member_id = self::factory()->user->create();
		$this->other_id  = self::factory()->user->create();

		update_option( 'bpm_blocking_member_blocking', 1 );

		$this->visibility_resets = 0;
		add_filter( 'bb_moderation_visibility_cache_groups', array( $this, 'count_visibility_reset' ) );
	}

	public function tear_down() {
		remove_filter( 'bb_moderation_visibility_cache_groups', array( $this, 'count_visibility_reset' ) );
		$this->reset_media_upload_globals();
		parent::tear_down();
	}

	/**
	 * Count the runs of bb_moderation_clear_visibility_cache(), which applies this filter once per run.
	 *
	 * @param array $cache_groups Cache groups.
	 *
	 * @return array
	 */
	public function count_visibility_reset( $cache_groups ) {
		++$this->visibility_resets;

		return $cache_groups;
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

	/**
	 * Delete every queued background job, so that a test only runs the jobs it queues.
	 */
	protected function empty_background_queue() {
		global $wpdb, $bb_background_updater;

		if ( ! empty( $bb_background_updater ) ) {
			$wpdb->query( 'DELETE FROM ' . $bb_background_updater::$table_name ); // phpcs:ignore
		}
	}

	/**
	 * Get the queued background jobs of one job group.
	 *
	 * @param string $group Job group.
	 *
	 * @return array[] Each job: array( 'callback' => callable, 'args' => array ).
	 */
	protected function get_queued_jobs( $group ) {
		global $wpdb, $bb_background_updater;

		$table = $bb_background_updater::$table_name;
		$rows  = $wpdb->get_col( $wpdb->prepare( "SELECT data FROM {$table} WHERE `group` = %s ORDER BY id ASC", $group ) ); // phpcs:ignore

		return array_map( 'maybe_unserialize', $rows );
	}

	/**
	 * Run the queued background jobs in order until the queue is empty, as WP Cron would.
	 *
	 * @return int Number of jobs run.
	 */
	protected function run_background_jobs() {
		global $wpdb, $bb_background_updater;

		$table = $bb_background_updater::$table_name;
		$ran   = 0;

		// A job can queue the next page of its work, so read one job at a time.
		while ( $ran < 100 ) {
			$row = $wpdb->get_row( "SELECT id, data FROM {$table} ORDER BY priority ASC, id ASC LIMIT 1" ); // phpcs:ignore
			if ( empty( $row ) ) {
				break;
			}

			$wpdb->delete( $table, array( 'id' => $row->id ) );

			$job = maybe_unserialize( $row->data );
			call_user_func_array( $job['callback'], (array) $job['args'] );
			++$ran;
		}

		$this->start_new_request();

		return $ran;
	}

	/**
	 * Create members who are friends of a member.
	 *
	 * @param int $user_id Member ID.
	 * @param int $count   Number of friends to create.
	 *
	 * @return int[] Friend IDs.
	 */
	protected function create_friends( $user_id, $count ) {
		$friend_ids = self::factory()->user->create_many( $count );
		foreach ( $friend_ids as $friend_id ) {
			friends_add_friend( $friend_id, $user_id, true );
		}

		return $friend_ids;
	}

	/**
	 * Follow a member.
	 *
	 * @param int $follower_id Member who follows.
	 * @param int $leader_id   Member who is followed.
	 */
	protected function follow( $follower_id, $leader_id ) {
		bp_start_following(
			array(
				'leader_id'   => $leader_id,
				'follower_id' => $follower_id,
			)
		);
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
		$this->follow( $this->member_id, $this->other_id );
		$this->set_current_user( $this->member_id );

		// Prime the cached list and count.
		$this->assertSame( array( $this->other_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 1, $counts['following'] );

		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->run_background_jobs();

		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 0, $counts['following'] );
	}

	public function test_unsuspended_member_returns_to_cached_following_list_and_count() {
		$this->follow( $this->member_id, $this->other_id );
		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->run_background_jobs();
		$this->set_current_user( $this->member_id );

		// Prime the cached list and count while the member is suspended.
		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 0, $counts['following'] );

		BP_Suspend_Member::unsuspend_user( $this->other_id );
		$this->run_background_jobs();

		$this->assertSame( array( $this->other_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 1, $counts['following'] );
	}

	public function test_blocked_member_stops_seeing_blocker_in_cached_following_list_and_count() {
		// The member who will be blocked follows the member who will block them.
		$this->follow( $this->other_id, $this->member_id );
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

		// The members' counts are cleared by the group's background job.
		$this->moderate( 'hide', $group_id, BP_Moderation_Groups::$moderation_type );
		$this->run_background_jobs();
		$this->assertSame( 0, (int) groups_total_groups_for_user( $this->other_id ) );

		$this->moderate( 'unhide', $group_id, BP_Moderation_Groups::$moderation_type );
		$this->run_background_jobs();
		$this->assertSame( 1, (int) groups_total_groups_for_user( $this->other_id ) );
	}

	public function test_hidden_post_leaves_a_cached_activity_query() {
		$activity_id = self::factory()->activity->create( array( 'user_id' => $this->other_id ) );
		$this->set_current_user( $this->member_id );
		$args = array( 'filter' => array( 'user_id' => $this->other_id ) );

		// Prime the cached query.
		$activities = bp_activity_get( $args );
		$this->assertSame( array( $activity_id ), array_map( 'intval', wp_list_pluck( $activities['activities'], 'id' ) ) );

		$this->moderate( 'hide', $activity_id, BP_Moderation_Activity::$moderation_type );

		$activities = bp_activity_get( $args );
		$this->assertSame( array(), wp_list_pluck( $activities['activities'], 'id' ) );
	}

	public function test_hidden_group_leaves_a_cached_groups_query() {
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$this->set_current_user( $this->other_id );
		$args = array( 'include' => array( $group_id ) );

		// Prime the cached query.
		$groups = groups_get_groups( $args );
		$this->assertSame( array( $group_id ), array_map( 'intval', wp_list_pluck( $groups['groups'], 'id' ) ) );

		$this->moderate( 'hide', $group_id, BP_Moderation_Groups::$moderation_type );

		$groups = groups_get_groups( $args );
		$this->assertSame( array(), wp_list_pluck( $groups['groups'], 'id' ) );
	}

	public function test_hidden_photo_leaves_a_cached_media_query() {
		$this->set_current_user( $this->member_id );
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$media_id = $this->add_group_photo( $group_id );
		$this->set_current_user( $this->other_id );
		$args = array(
			'group_id' => $group_id,
			'privacy'  => array( 'grouponly' ),
		);

		// Prime the cached query.
		$medias = bp_media_get( $args );
		$this->assertSame( array( $media_id ), array_map( 'intval', wp_list_pluck( $medias['medias'], 'id' ) ) );

		$this->moderate( 'hide', $media_id, BP_Moderation_Media::$moderation_type );

		$medias = bp_media_get( $args );
		$this->assertSame( array(), wp_list_pluck( $medias['medias'], 'id' ) );
	}

	public function test_hidden_group_leaves_its_message_thread_out_of_a_cached_thread_list() {
		$group_id  = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$this->add_user_to_group( $this->other_id, $group_id );
		$thread_id = messages_new_message(
			array(
				'sender_id'  => $this->member_id,
				'recipients' => array( $this->other_id ),
				'subject'    => 'Group message',
				'content'    => 'Hello group',
				'error_type' => 'wp_error',
			)
		);
		$this->assertIsInt( $thread_id );
		groups_update_groupmeta( $group_id, 'group_message_thread', $thread_id );
		$this->set_current_user( $this->other_id );

		// Prime the cached thread list.
		$threads = BP_Messages_Thread::get_current_threads_for_user( array( 'user_id' => $this->other_id ) );
		$this->assertSame( array( $thread_id ), array_map( 'intval', wp_list_pluck( $threads['threads'], 'thread_id' ) ) );

		// The thread is hidden as related content of the group, by a background job.
		$this->moderate( 'hide', $group_id, BP_Moderation_Groups::$moderation_type );
		$this->run_background_jobs();
		$this->set_current_user( $this->other_id );

		$threads = BP_Messages_Thread::get_current_threads_for_user( array( 'user_id' => $this->other_id ) );
		$this->assertEmpty( $threads['threads'] ?? array() );
	}

	public function test_suspended_member_leaves_their_friends_cached_friend_lists_at_once() {
		$friend_id = self::factory()->user->create();
		friends_add_friend( $friend_id, $this->other_id, true );
		friends_add_friend( $friend_id, $this->member_id, true );

		// Prime the friend's cached list.
		$this->assertEqualSets( array( $this->other_id, $this->member_id ), friends_get_friend_user_ids( $friend_id ) );

		// No background job runs: ID-based checks must not see the suspended member as a friend.
		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array( $this->member_id ), friends_get_friend_user_ids( $friend_id ) );
	}

	public function test_block_leaves_the_friend_lists_of_the_blocked_members_friends_to_the_background_recount() {
		$friend_ids = $this->create_friends( $this->other_id, 50 );
		$friend_id  = $friend_ids[0];
		$cache_key  = 'get_friendship_ids_for_user_' . $friend_id;

		// Prime one friend's cached list.
		friends_get_friend_user_ids( $friend_id );
		$cached = wp_cache_get( $cache_key, 'bp_friends_friendships_for_user' );
		$this->assertNotFalse( $cached );

		$this->block( $this->member_id, $this->other_id );

		// A block changes only the two members' lists, so the blocker's request leaves the friends' lists alone.
		$this->assertSame( $cached, wp_cache_get( $cache_key, 'bp_friends_friendships_for_user' ) );
		$this->assertNotEmpty( $this->get_queued_jobs( 'bb_update_member_friend_count' ) );
	}

	public function test_blockers_friend_count_is_recounted_from_the_database() {
		$this->create_friends( $this->member_id, 1 );
		friends_add_friend( $this->member_id, $this->other_id, true );

		// Prime the blocker's cached list, which still holds the member about to be blocked.
		$this->assertCount( 2, friends_get_friend_user_ids( $this->member_id ) );

		$this->block( $this->member_id, $this->other_id );
		$this->run_background_jobs();

		$this->assertSame( 1, (int) bp_get_user_meta( $this->member_id, 'total_friend_count', true ) );
	}

	public function test_block_removes_the_blocked_members_request_from_the_blockers_cached_request_list() {
		friends_add_friend( $this->other_id, $this->member_id );

		// Prime the blocker's cached request list, which the Connections count and the profile dropdown count.
		$this->assertSame( array( $this->other_id ), friends_get_friendship_request_user_ids( $this->member_id ) );

		$this->block( $this->member_id, $this->other_id );
		$this->start_new_request();

		$this->assertSame( array(), friends_get_friendship_request_user_ids( $this->member_id ) );
	}

	public function test_block_removes_the_blockers_request_from_the_blocked_members_cached_request_list() {
		friends_add_friend( $this->member_id, $this->other_id );

		// Prime the blocked member's cached request list.
		$this->assertSame( array( $this->member_id ), friends_get_friendship_request_user_ids( $this->other_id ) );

		$this->block( $this->member_id, $this->other_id );
		$this->start_new_request();

		$this->assertSame( array(), friends_get_friendship_request_user_ids( $this->other_id ) );
	}

	public function test_unblock_returns_the_request_to_the_blockers_cached_request_list() {
		friends_add_friend( $this->other_id, $this->member_id );
		$this->block( $this->member_id, $this->other_id );
		$this->start_new_request();

		// Prime the blocker's cached request list while the member is blocked.
		$this->assertSame( array(), friends_get_friendship_request_user_ids( $this->member_id ) );

		// Unblock, as the unblock button does (bb_moderation_after_delete).
		bp_moderation_delete(
			array(
				'content_id'   => $this->other_id,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->start_new_request();

		$this->assertSame( array( $this->other_id ), friends_get_friendship_request_user_ids( $this->member_id ) );
	}

	public function test_suspended_member_leaves_the_cached_request_lists_of_the_members_they_asked_at_once() {
		$friend_id = self::factory()->user->create();
		friends_add_friend( $this->other_id, $friend_id );

		// Prime the cached request list of the member who received the request.
		$this->assertSame( array( $this->other_id ), friends_get_friendship_request_user_ids( $friend_id ) );

		// No background job runs: the count must be right in the next request.
		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array(), friends_get_friendship_request_user_ids( $friend_id ) );

		BP_Suspend_Member::unsuspend_user( $this->other_id );
		$this->start_new_request();

		$this->assertSame( array( $this->other_id ), friends_get_friendship_request_user_ids( $friend_id ) );
	}

	public function test_lists_read_while_an_unsuspension_is_written_are_cleared_after_the_member_is_unhidden() {
		$friend_id    = self::factory()->user->create();
		$connected_id = self::factory()->user->create();
		friends_add_friend( $this->other_id, $friend_id );
		friends_add_friend( $this->other_id, $connected_id, true );

		BP_Suspend_Member::suspend_user( $this->other_id );
		$this->start_new_request();
		$this->assertSame( array(), friends_get_friendship_request_user_ids( $friend_id ) );
		$this->assertSame( array(), friends_get_friend_user_ids( $connected_id ) );

		// Unsuspending writes user_suspended = 0, then the unhide writes hide_sitewide = 0. A page load by
		// a related member between the two writes caches their list without the member.
		$read_between_writes = function () use ( $friend_id, $connected_id ) {
			$this->assertSame( array(), friends_get_friendship_request_user_ids( $friend_id ) );
			$this->assertSame( array(), friends_get_friend_user_ids( $connected_id ) );
		};
		add_action( 'bp_suspend_unhide_' . BP_Suspend_Member::$type, $read_between_writes, 1 );
		BP_Suspend_Member::unsuspend_user( $this->other_id );
		remove_action( 'bp_suspend_unhide_' . BP_Suspend_Member::$type, $read_between_writes, 1 );
		$this->start_new_request();

		// No background job runs: the lists must be right in the next request.
		$this->assertSame( array( $this->other_id ), friends_get_friendship_request_user_ids( $friend_id ) );
		$this->assertSame( array( $this->other_id ), wp_parse_id_list( friends_get_friend_user_ids( $connected_id ) ) );
		$this->assertNull( bb_moderation_member_suspension_change( $this->other_id ) );
	}

	public function test_block_does_not_clear_the_follow_counts_of_the_blocked_members_followers() {
		$follower_id = self::factory()->user->create();
		$this->follow( $follower_id, $this->other_id );
		wp_cache_set( 'bp_total_following_for_user_' . $follower_id, 7, 'bp' );

		$this->block( $this->member_id, $this->other_id );

		// A block does not change a third member's counts.
		$this->assertSame( 7, wp_cache_get( 'bp_total_following_for_user_' . $follower_id, 'bp' ) );
		$this->assertSame( array(), $this->get_queued_jobs( 'bb_moderation_clear_follow_cache' ) );
	}

	public function test_suspension_queues_one_job_for_the_follow_counts_of_the_members_followers() {
		$follower_id = self::factory()->user->create();
		$this->follow( $follower_id, $this->other_id );
		wp_cache_set( 'bp_total_following_for_user_' . $follower_id, 7, 'bp' );

		BP_Suspend_Member::suspend_user( $this->other_id );

		// The member's record is written twice; the follower counts are left to one background job.
		$this->assertSame( 7, wp_cache_get( 'bp_total_following_for_user_' . $follower_id, 'bp' ) );
		$jobs = $this->get_queued_jobs( 'bb_moderation_clear_follow_cache' );
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_moderation_clear_follow_cache', $jobs[0]['callback'] );
		$this->assertSame( array( $this->other_id, true ), $jobs[0]['args'] );

		$this->run_background_jobs();
		$this->assertFalse( wp_cache_get( 'bp_total_following_for_user_' . $follower_id, 'bp' ) );
	}

	public function test_auto_suspension_clears_the_following_counts_of_the_members_followers() {
		update_option( 'bpm_blocking_auto_suspend', 1 );
		add_filter( 'bp_moderation_auto_suspend_threshold', array( $this, 'return_one' ) );

		$follower_id = self::factory()->user->create();
		$this->follow( $follower_id, $this->other_id );
		$this->set_current_user( $follower_id );

		// Prime the follower's cached count.
		$counts = BP_Activity_Follow::get_counts( $follower_id );
		$this->assertSame( 1, $counts['following'] );

		// One block reaches the threshold and suspends the member.
		$this->block( $this->member_id, $this->other_id );
		remove_filter( 'bp_moderation_auto_suspend_threshold', array( $this, 'return_one' ) );
		$this->assertTrue( bp_moderation_is_user_suspended( $this->other_id ) );

		$this->run_background_jobs();
		$this->set_current_user( $follower_id );

		$counts = BP_Activity_Follow::get_counts( $follower_id );
		$this->assertSame( 0, $counts['following'] );
	}

	/**
	 * Return 1.
	 *
	 * @return int
	 */
	public function return_one() {
		return 1;
	}

	public function test_group_report_keeps_the_members_cached_group_counts() {
		update_option( 'bpm_reporting_content_reporting', array( BP_Moderation_Groups::$moderation_type => 1 ) );
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$this->add_user_to_group( $this->other_id, $group_id );
		wp_cache_set( 'bp_total_groups_for_user_' . $this->other_id, 7, 'bp' );

		// A report below the auto-hide threshold does not hide the group.
		$reporter_id = self::factory()->user->create();
		$this->set_current_user( $reporter_id );
		bp_moderation_add(
			array(
				'content_id'   => $group_id,
				'content_type' => BP_Moderation_Groups::$moderation_type,
				'note'         => 'Group report',
			)
		);

		$this->assertFalse( BP_Core_Suspend::check_hidden_content( $group_id, BP_Suspend_Group::$type ) );
		$this->assertSame( 7, wp_cache_get( 'bp_total_groups_for_user_' . $this->other_id, 'bp' ) );
	}

	public function test_group_job_clears_only_the_counts_that_include_the_group() {
		global $wpdb;

		$group_id   = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );
		$pending_id = self::factory()->user->create();
		$banned_id  = self::factory()->user->create();
		$this->add_user_to_group( $this->other_id, $group_id );
		$this->add_user_to_group( $pending_id, $group_id, array( 'is_confirmed' => 0 ) );
		$this->add_user_to_group( $banned_id, $group_id );
		$wpdb->update( buddypress()->groups->table_name_members, array( 'is_banned' => 1 ), array( 'user_id' => $banned_id, 'group_id' => $group_id ) ); // phpcs:ignore

		foreach ( array( $this->other_id, $pending_id, $banned_id ) as $user_id ) {
			wp_cache_set( 'bp_total_groups_for_user_' . $user_id, 7, 'bp' );
		}

		$this->moderate( 'hide', $group_id, BP_Moderation_Groups::$moderation_type );

		// The group's background job clears them, not the admin's request.
		$this->assertSame( 7, wp_cache_get( 'bp_total_groups_for_user_' . $this->other_id, 'bp' ) );

		$this->run_background_jobs();

		$this->assertFalse( wp_cache_get( 'bp_total_groups_for_user_' . $this->other_id, 'bp' ) );
		$this->assertSame( 7, wp_cache_get( 'bp_total_groups_for_user_' . $pending_id, 'bp' ), 'An unconfirmed member is not counted.' );
		$this->assertSame( 7, wp_cache_get( 'bp_total_groups_for_user_' . $banned_id, 'bp' ), 'A banned member is not counted.' );
	}

	public function test_moderating_a_group_video_clears_the_group_video_count() {
		global $wpdb;

		$this->set_current_user( $this->member_id );
		$group_id = self::factory()->group->create( array( 'creator_id' => $this->member_id ) );

		// BuddyBoss Addons stores videos as rows of the media table.
		$video_id = $this->add_group_photo( $group_id );
		$wpdb->update( buddypress()->table_prefix . 'bp_media', array( 'type' => 'video' ), array( 'id' => $video_id ) ); // phpcs:ignore
		wp_cache_set( 'bp_total_video_for_group_' . $group_id, 1, 'bp' );

		bb_moderation_clear_item_count_cache( BP_Suspend_Video::$type, $video_id );

		$this->assertFalse( wp_cache_get( 'bp_total_video_for_group_' . $group_id, 'bp' ) );
	}

	public function test_block_resets_the_query_caches_once() {
		$this->block( $this->member_id, $this->other_id );

		$this->assertSame( 1, $this->visibility_resets );
	}

	public function test_failed_block_save_resets_the_query_caches_and_ends_the_save() {
		global $wpdb;

		$reports_table = buddypress()->moderation->table_name_reports;
		$fail_report   = function ( $query ) use ( $reports_table ) {
			return false !== stripos( $query, 'INSERT INTO ' . $reports_table ) ? '' : $query;
		};

		add_filter( 'query', $fail_report );
		$this->block( $this->member_id, $this->other_id );
		remove_filter( 'query', $fail_report );

		$this->assertFalse( BP_Moderation::bb_is_saving() );
		$this->assertSame( 1, $this->visibility_resets, 'The failed save clears the lists the after-save step would have.' );

		// A suspension later in the same request clears the lists again.
		BP_Suspend_Member::suspend_user( self::factory()->user->create() );
		$this->assertGreaterThan( 1, $this->visibility_resets );

		$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$reports_table} WHERE user_id = %d", $this->member_id ) ) ); // phpcs:ignore
	}

	public function test_removing_a_suspend_record_that_does_not_exist_leaves_no_pending_change() {
		BP_Core_Suspend::remove_suspend(
			array(
				'item_id'        => $this->other_id,
				'item_type'      => BP_Suspend_Member::$type,
				'user_suspended' => 1,
			)
		);

		$this->assertNull( bb_moderation_member_suspension_change( $this->other_id ) );
	}

	public function test_unblock_returns_the_blocked_member_to_the_blockers_cached_following_list_and_count() {
		$this->follow( $this->member_id, $this->other_id );
		$this->block( $this->member_id, $this->other_id );
		$this->start_new_request();
		$this->set_current_user( $this->member_id );

		// Prime the blocker's cached list and count while the member is blocked.
		$this->assertSame( array(), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 0, (int) $counts['following'] );

		// Unblock, as the unblock button does (bb_moderation_after_delete).
		bp_moderation_delete(
			array(
				'content_id'   => $this->other_id,
				'content_type' => BP_Moderation_Members::$moderation_type,
			)
		);
		$this->set_current_user( $this->member_id );
		$this->start_new_request();

		$this->assertSame( array( $this->other_id ), wp_parse_id_list( BP_Activity_Follow::get_following( $this->member_id ) ) );
		$counts = BP_Activity_Follow::get_counts( $this->member_id );
		$this->assertSame( 1, (int) $counts['following'] );
	}

	public function test_deleting_a_blocked_members_comment_clears_its_cached_suspend_record() {
		$this->block( $this->member_id, $this->other_id );
		$this->start_new_request();

		// A comment by the blocked member gets its own suspend record when it is saved.
		$activity_id = self::factory()->activity->create( array( 'user_id' => self::factory()->user->create() ) );
		$this->set_current_user( $this->other_id );
		$comment_id = bp_activity_new_comment(
			array(
				'activity_id' => $activity_id,
				'content'     => 'A reply',
				'user_id'     => $this->other_id,
			)
		);
		$this->assertNotEmpty( $comment_id );

		// Prime the cached record.
		$this->assertNotEmpty( BP_Core_Suspend::get_recode( $comment_id, BP_Suspend_Activity_Comment::$type ) );

		// Deleting the comment deletes its suspend record (suspend_after_delete).
		bp_activity_delete_comment( $activity_id, $comment_id );
		$this->start_new_request();

		$this->assertFalse( BP_Core_Suspend::get_recode( $comment_id, BP_Suspend_Activity_Comment::$type ) );
	}

	/**
	 * Treat the Forums component as active, so the forum query cache is in play.
	 *
	 * @param bool   $retval    Whether the component is active.
	 * @param string $component Component name.
	 *
	 * @return bool
	 */
	public function force_forums_active( $retval, $component ) {
		return 'forums' === $component ? true : $retval;
	}

	/**
	 * Set the site-wide post and comment query caches to a known value.
	 */
	protected function set_wp_query_last_changed() {
		wp_cache_set( 'last_changed', 'before', 'posts' );
		wp_cache_set( 'last_changed', 'before', 'comment' );
	}

	public function test_related_content_batch_without_forum_items_keeps_the_wp_query_caches() {
		add_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10, 2 );
		$activity_id = self::factory()->activity->create( array( 'user_id' => $this->other_id ) );
		wp_cache_set( 'incrementor', 'before', 'bp_activity' );
		$this->set_wp_query_last_changed();

		bb_moderation_clear_related_content_cache( array( BP_Suspend_Activity::$type => array( $activity_id ) ) );
		remove_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10 );

		// BuddyBoss list caches are still reset; the site-wide WordPress query caches are kept.
		$this->assertNotSame( 'before', wp_cache_get( 'incrementor', 'bp_activity' ) );
		$this->assertSame( 'before', wp_cache_get( 'last_changed', 'posts' ) );
		$this->assertSame( 'before', wp_cache_get( 'last_changed', 'comment' ) );
	}

	public function test_related_content_batch_with_forum_topics_clears_the_forum_query_cache() {
		add_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10, 2 );
		$this->set_wp_query_last_changed();

		bb_moderation_clear_related_content_cache( array( BP_Suspend_Forum_Topic::$type => array( 123 ) ) );
		remove_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10 );

		$this->assertNotSame( 'before', wp_cache_get( 'last_changed', 'posts' ) );
		$this->assertSame( 'before', wp_cache_get( 'last_changed', 'comment' ) );
	}

	public function test_related_content_batch_with_blog_comments_clears_the_comment_query_cache() {
		add_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10, 2 );
		$this->set_wp_query_last_changed();

		bb_moderation_clear_related_content_cache( array( BP_Suspend_Comment::$type => array( 123 ) ) );
		remove_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10 );

		$this->assertSame( 'before', wp_cache_get( 'last_changed', 'posts' ) );
		$this->assertNotSame( 'before', wp_cache_get( 'last_changed', 'comment' ) );
	}

	public function test_a_change_not_limited_to_item_types_clears_the_forum_and_comment_query_caches() {
		add_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10, 2 );
		$this->set_wp_query_last_changed();

		// A block, report or suspension passes no item types.
		bb_moderation_clear_visibility_cache( array( $this->member_id, $this->other_id ) );
		remove_filter( 'bp_is_active', array( $this, 'force_forums_active' ), 10 );

		$this->assertNotSame( 'before', wp_cache_get( 'last_changed', 'posts' ) );
		$this->assertNotSame( 'before', wp_cache_get( 'last_changed', 'comment' ) );
	}

	public function test_block_still_clears_the_comment_query_cache() {
		$this->set_wp_query_last_changed();

		$this->block( $this->member_id, $this->other_id );

		$this->assertNotSame( 'before', wp_cache_get( 'last_changed', 'comment' ) );
	}
}
