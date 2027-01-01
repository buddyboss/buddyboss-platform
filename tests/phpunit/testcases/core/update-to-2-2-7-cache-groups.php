<?php
/**
 * Tests for bb_update_to_2_2_7() cache clearing.
 *
 * @package BuddyBoss\Tests
 */

/**
 * The 2.2.7 database update clears only cache groups that hold data.
 *
 * Covers PROD-11183: bb_update_to_2_2_7() flushed six object cache groups
 * that nothing writes to: `bp-notifications` (notification caches live in
 * `bp_notifications`, `bp_notifications_grouped_notifications` and
 * `bp_notifications_count_incrementor`) and `post_comment`, `bbp-forums`,
 * `bbp-replies`, `bbp-topics`, `blog_post` (copied from the API cache
 * component list, where the blog component is `blog-post`; none is an object
 * cache group). With a persistent object cache each group flush scans the
 * whole keyspace, so those calls cost a full scan each for nothing. The
 * groups that hold data, and the full flush on backends without group flush
 * support, stay as they were.
 *
 * @group core
 * @group update
 */
class BB_Tests_Core_Update_To_2_2_7_Cache_Groups extends BP_UnitTestCase {

	/**
	 * Groups the updater flushes when the backend supports group flushing.
	 *
	 * @var string[]
	 */
	protected $flushed_groups = array(
		'bp_activity',
		'bp_groups',
		'bbpress_posts',
	);

	/**
	 * Groups nothing stores data in, which the updater no longer flushes.
	 *
	 * @var string[]
	 */
	protected $unused_groups = array(
		'post_comment',
		'bbp-forums',
		'bbp-replies',
		'bbp-topics',
		'blog_post',
		'bp-notifications',
	);

	/**
	 * Load the updater and require a cache that supports group flushing.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! function_exists( 'bb_update_to_2_2_7' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';
		}

		if ( ! wp_cache_supports( 'flush_group' ) ) {
			$this->markTestSkipped( 'The object cache in use does not support group flushing.' );
		}
	}

	/**
	 * Seed one sentinel key per group.
	 *
	 * @param string[] $groups Cache groups.
	 */
	protected function seed( $groups ) {
		foreach ( $groups as $group ) {
			wp_cache_set( 'prod_11183_sentinel', 'seeded', $group );
		}
	}

	/**
	 * The groups flushed before keep being flushed.
	 */
	public function test_updater_still_flushes_the_groups_it_flushed_before() {
		$this->seed( $this->flushed_groups );

		bb_update_to_2_2_7();

		foreach ( $this->flushed_groups as $group ) {
			$this->assertFalse( wp_cache_get( 'prod_11183_sentinel', $group ), "Group {$group} should still be flushed." );
		}
	}

	/**
	 * The unused groups are no longer flushed.
	 */
	public function test_updater_does_not_flush_the_unused_groups() {
		$this->seed( $this->unused_groups );

		bb_update_to_2_2_7();

		foreach ( $this->unused_groups as $group ) {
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
}
