<?php
/**
 * Tests for bb_update_to_2_2_7() cache clearing.
 *
 * @package BuddyBoss\Tests
 */

/**
 * The 2.2.7 database update leaves the object cache to the full flushes in the same update.
 *
 * Covers PROD-11183: bb_update_to_2_2_7() flushed nine object cache groups.
 * Six of them hold no data: `bp-notifications` (notification caches live in
 * `bp_notifications`, `bp_notifications_grouped_notifications` and
 * `bp_notifications_count_incrementor`) and `post_comment`, `bbp-forums`,
 * `bbp-replies`, `bbp-topics`, `blog_post` (copied from the API cache
 * component list, where the blog component is `blog-post`; none is an object
 * cache group). The other three, `bp_activity`, `bp_groups` and
 * `bbpress_posts`, and the full flush on backends without group flush
 * support, were redundant on default configurations: every site that runs
 * the 2.2.7 step (db version below 19481) gets a full wp_cache_flush() in the
 * same bp_version_updater() request from bp_core_install() before it and from
 * bb_update_to_2_3_50() (below 20211) after it. With a persistent object cache
 * each group flush scans the whole keyspace, so the 2.2.7 step no longer
 * flushes anything. Exception: on multisite with Object Cache Pro
 * `network_flush` set to 'site', or with a `pre_objectcache_flush` filter that
 * blocks full flushes, the global bp_activity, bp_groups and bbpress_posts
 * groups are no longer cleared by this step.
 *
 * @group core
 * @group update
 */
class BB_Tests_Core_Update_To_2_2_7_Cache_Groups extends BP_UnitTestCase {

	/**
	 * Every group the 2.2.7 step flushed before, plus one it never touched.
	 *
	 * @var string[]
	 */
	protected $groups = array(
		'bp_activity',
		'bp_groups',
		'bbpress_posts',
		'post_comment',
		'bbp-forums',
		'bbp-replies',
		'bbp-topics',
		'blog_post',
		'bp-notifications',
		'bp_members',
	);

	/**
	 * Load the updater.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! function_exists( 'bb_update_to_2_2_7' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';
		}
	}

	/**
	 * Seed one sentinel key per group.
	 */
	protected function seed() {
		foreach ( $this->groups as $group ) {
			wp_cache_set( 'prod_11183_sentinel', 'seeded', $group );
		}
	}

	/**
	 * The 2.2.7 step flushes no object cache group and does not flush the whole cache.
	 */
	public function test_updater_does_not_flush_the_object_cache() {
		$this->seed();

		bb_update_to_2_2_7();

		foreach ( $this->groups as $group ) {
			$this->assertSame( 'seeded', wp_cache_get( 'prod_11183_sentinel', $group ), "Group {$group} should not be flushed." );
		}
	}

	/**
	 * The real notification caches were never cleared here and still are not.
	 */
	public function test_updater_leaves_notification_caches_as_before() {
		$user_id = self::factory()->user->create();

		wp_cache_set( 'all_for_user_' . $user_id, array( 'cached' ), 'bp_notifications' );
		wp_cache_set( $user_id, array( 'cached' ), 'bp_notifications_grouped_notifications' );
		wp_cache_set( $user_id, 'incrementor', 'bp_notifications_count_incrementor' );

		bb_update_to_2_2_7();

		$this->assertSame( array( 'cached' ), wp_cache_get( 'all_for_user_' . $user_id, 'bp_notifications' ) );
		$this->assertSame( array( 'cached' ), wp_cache_get( $user_id, 'bp_notifications_grouped_notifications' ) );
		$this->assertSame( 'incrementor', wp_cache_get( $user_id, 'bp_notifications_count_incrementor' ) );
	}

	/**
	 * The 2.3.50 step, which runs in the same update, still flushes the whole object cache.
	 */
	public function test_2_3_50_update_flushes_the_object_cache() {
		$this->seed();

		bb_update_to_2_3_50();

		foreach ( $this->groups as $group ) {
			$this->assertFalse( wp_cache_get( 'prod_11183_sentinel', $group ), "Group {$group} should be flushed by the 2.3.50 update." );
		}
	}
}
