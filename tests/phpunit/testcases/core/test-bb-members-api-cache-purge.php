<?php
/**
 * Tests for the members App API cache purge on upgrade (bp-core-update.php).
 *
 * @package BuddyBoss\Tests
 */

/**
 * Members App API cache purge on upgrade.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @group core
 * @group bb_members_api_cache_purge
 */
class BB_Members_API_Cache_Purge_Test extends BP_UnitTestCase {

	/**
	 * Load the cache class and start from an empty cache table.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! class_exists( 'BuddyBoss\Performance\Cache' ) ) {
			require_once buddypress()->plugin_dir . 'bp-performance/classes/class-cache.php';
		}

		global $wpdb;

		$table = BuddyBoss\Performance\Cache::instance()->cache_table;

		// The test suite turns this into a temporary table.
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$table} ( id bigint(20) NOT NULL AUTO_INCREMENT, user_id bigint(20) NOT NULL DEFAULT 0, blog_id bigint(20) NOT NULL DEFAULT 0, cache_name varchar(1000) NOT NULL, cache_group varchar(200) NOT NULL, cache_value mediumtext DEFAULT NULL, cache_expire datetime DEFAULT '0000-00-00 00:00:00' NOT NULL, PRIMARY KEY  (id) )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Store a cache row.
	 *
	 * @param string $cache_name Request path.
	 * @param string $group      Cache group.
	 * @param int    $user_id    User the row belongs to.
	 */
	protected function store( $cache_name, $group, $user_id = 0 ) {
		BuddyBoss\Performance\Cache::instance()->set( $cache_name, array( 'data' => array( 'id' => 1 ) ), HOUR_IN_SECONDS, $group, $user_id );
	}

	/**
	 * Read a cache row.
	 *
	 * @param string $cache_name Request path.
	 * @param string $group      Cache group.
	 * @param int    $user_id    User the row belongs to.
	 *
	 * @return mixed
	 */
	protected function fetch( $cache_name, $group, $user_id = 0 ) {
		return BuddyBoss\Performance\Cache::instance()->get( $cache_name, $user_id, get_current_blog_id(), $group );
	}

	/**
	 * The purge drops the members list and per-member rows of every user and keeps other components.
	 */
	public function test_purge_drops_member_rows_and_keeps_other_components() {
		$list   = '/wp-json/buddyboss/v1/members?context=edit&per_page=3';
		$single = '/wp-json/buddyboss/v1/members/1?context=edit';
		$other  = '/wp-json/buddyboss/v1/activity?per_page=3';

		$this->store( $list, 'bp-members' );
		$this->store( $list, 'bp-members_1' );
		$this->store( $single, 'bp-members_1' );
		$this->store( $single, 'bp-members_1', 1 );
		$this->store( $other, 'bp-activity' );
		$this->store( $other, 'bp-activity_7' );

		bb_purge_members_api_cache_for_edit_context();

		$this->assertFalse( $this->fetch( $list, 'bp-members' ) );
		$this->assertFalse( $this->fetch( $list, 'bp-members_1' ) );
		$this->assertFalse( $this->fetch( $single, 'bp-members_1' ) );
		$this->assertFalse( $this->fetch( $single, 'bp-members_1', 1 ) );
		$this->assertIsArray( $this->fetch( $other, 'bp-activity' ) );
		$this->assertIsArray( $this->fetch( $other, 'bp-activity_7' ) );
	}

	/**
	 * Running the purge again, or on an empty cache, is harmless.
	 */
	public function test_purge_is_idempotent() {
		bb_purge_members_api_cache_for_edit_context();
		bb_purge_members_api_cache_for_edit_context();

		$this->store( '/wp-json/buddyboss/v1/groups', 'bp-groups' );

		bb_purge_members_api_cache_for_edit_context();

		$this->assertIsArray( $this->fetch( '/wp-json/buddyboss/v1/groups', 'bp-groups' ) );
	}

	/**
	 * Upgrading from db version 23671 runs the purge through bp_version_updater().
	 */
	public function test_upgrade_from_23671_purges_member_rows() {
		$list  = '/wp-json/buddyboss/v1/members?context=edit&per_page=3';
		$other = '/wp-json/buddyboss/v1/activity?per_page=3';

		$this->store( $list, 'bp-members' );
		$this->store( $list, 'bp-members_1', 1 );
		$this->store( $other, 'bp-activity' );

		$bp  = buddypress();
		$raw = $bp->db_version_raw;

		bp_update_option( '_bp_db_version', 23671 );
		$bp->db_version_raw = 23671;

		bp_version_updater();

		$bp->db_version_raw = $raw;

		$this->assertFalse( $this->fetch( $list, 'bp-members' ) );
		$this->assertFalse( $this->fetch( $list, 'bp-members_1', 1 ) );
		$this->assertIsArray( $this->fetch( $other, 'bp-activity' ) );
	}

	/**
	 * A site already at db version 23701 does not purge again.
	 */
	public function test_upgrade_from_23701_keeps_member_rows() {
		$list = '/wp-json/buddyboss/v1/members?per_page=3';

		$this->store( $list, 'bp-members' );

		$bp  = buddypress();
		$raw = $bp->db_version_raw;

		bp_update_option( '_bp_db_version', 23701 );
		$bp->db_version_raw = 23701;

		bp_version_updater();

		$bp->db_version_raw = $raw;

		$this->assertIsArray( $this->fetch( $list, 'bp-members' ) );
	}

	/**
	 * The code db version is past the purge step, so sites below it run it on upgrade.
	 */
	public function test_db_version_reaches_the_purge_step() {
		$this->assertGreaterThanOrEqual( 23701, (int) buddypress()->db_version );
	}
}
