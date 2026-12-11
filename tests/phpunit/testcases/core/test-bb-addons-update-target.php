<?php
/**
 * Tests for the BuddyBoss Add-ons update target (PROD-11021).
 *
 * Platform no longer bundles zipstream-php and php-ffmpeg. Add-ons builds from
 * the update target on ship their own copies; older builds that still meet the
 * components floor keep Video and Documents on, but are moved to the target by
 * the post-update Add-ons update, which a db version step queues.
 *
 * @group core
 * @group bb_addons_update_target
 */
class BB_Addons_Update_Target_Test extends WP_UnitTestCase {

	/**
	 * Plugin file of BuddyBoss Add-ons.
	 *
	 * @var string
	 */
	protected $plugin_file = 'buddyboss-addons/buddyboss-addons.php';

	/**
	 * The update target and the components floor are separate versions.
	 */
	public function test_update_target_is_above_components_floor() {
		$this->assertSame( '1.3.7', bboss_get_addons_update_target_version() );
		$this->assertSame( '1.3.0', bboss_get_addons_required_version() );
	}

	/**
	 * Add-ons 1.3.0-1.3.6 keep Video and Documents on, but are below the update target.
	 */
	public function test_build_between_floor_and_target() {
		foreach ( array( '1.3.0', '1.3.6' ) as $version ) {
			$this->assertFalse( bboss_is_addons_below_required_version( $version ), "{$version} must meet the components floor" );
			$this->assertTrue( bboss_is_addons_below_update_target_version( $version ), "{$version} must be below the update target" );
		}

		$this->assertTrue( bboss_is_addons_below_required_version( '1.2.3' ) );
		$this->assertTrue( bboss_is_addons_below_update_target_version( '1.2.3' ) );
		$this->assertFalse( bboss_is_addons_below_update_target_version( '1.3.7' ) );
		$this->assertFalse( bboss_is_addons_below_update_target_version( '1.4.0' ) );
		$this->assertFalse( bboss_is_addons_below_update_target_version( '' ), 'an unknown version is never below' );
	}

	/**
	 * An active Add-ons 1.3.6 is not "up to date": the updater goes on to the
	 * entitlement check (here: not entitled), where before it stopped at the floor.
	 */
	public function test_updater_does_not_treat_1_3_6_as_up_to_date() {
		wp_cache_set(
			'plugins',
			array(
				'' => array(
					$this->plugin_file => array(
						'Name'    => 'BuddyBoss Add-ons',
						'Version' => '1.3.6',
					),
				),
			),
			'plugins'
		);

		if ( '1.3.6' !== bboss_get_installed_addons_version() ) {
			$this->markTestSkipped( 'The installed Add-ons version was read earlier in this process.' );
		}

		$this->activate_addons();
		add_filter( 'bb_pre_is_entitled_to_addons', '__return_false' );

		$result = bboss_update_addons_bundle_to_required_version();

		remove_filter( 'bb_pre_is_entitled_to_addons', '__return_false' );

		$this->assertNotSame( 'up_to_date', $result );
		$this->assertContains( $result, array( 'not_entitled', 'failed', 'vcs_checkout' ) );
	}

	/**
	 * Upgrading from db version 23651 queues the Add-ons update again.
	 */
	public function test_db_upgrade_from_23651_queues_addons_update() {
		$this->run_updater_from( 23651 );

		$this->assertNotEmpty( bboss_get_option( 'bb_addons_bundle_update_queued', false ), 'the update must be queued' );
	}

	/**
	 * A site already on db version 23671 does not queue it again.
	 */
	public function test_db_upgrade_from_23671_does_not_queue_addons_update() {
		$this->run_updater_from( 23671 );

		$this->assertFalse( bboss_get_option( 'bb_addons_bundle_update_queued', false ), 'nothing must be queued' );
	}

	/**
	 * Run bboss_version_updater() as if the stored db version were $from.
	 *
	 * @param int $from Stored db version.
	 */
	protected function run_updater_from( $from ) {
		$bp       = bboss();
		$raw      = $bp->db_version_raw;
		$attempts = bboss_get_option( 'bb_addons_bundle_update_attempts', false );

		bboss_delete_option( 'bb_addons_bundle_update_queued' );
		bboss_update_option( 'bb_addons_bundle_update_attempts', 3 );
		bboss_update_option( '_bp_db_version', $from );
		$bp->db_version_raw = $from;

		bboss_version_updater();

		$bp->db_version_raw = $raw;

		if ( $from < 23671 ) {
			$this->assertFalse( bboss_get_option( 'bb_addons_bundle_update_attempts', false ), 'queuing resets the attempts' );
		}

		if ( false === $attempts ) {
			bboss_delete_option( 'bb_addons_bundle_update_attempts' );
		}
	}

	/**
	 * Mark Add-ons active on this site.
	 */
	protected function activate_addons() {
		$active   = (array) get_option( 'active_plugins', array() );
		$active[] = $this->plugin_file;
		update_option( 'active_plugins', array_values( array_unique( $active ) ) );
	}
}
