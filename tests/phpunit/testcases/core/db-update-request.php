<?php
/**
 * Who runs a pending DB update, and the moderation re-sync running once.
 *
 * @group core
 * @group updater
 */
class BB_Tests_Core_DB_Update_Request extends BP_UnitTestCase {

	/**
	 * Requests sent through the HTTP API during the test.
	 *
	 * @var array[]
	 */
	protected $requests = array();

	/**
	 * Stored DB version before the test.
	 *
	 * @var mixed
	 */
	protected $stored_db_version;

	/**
	 * Queries run while recording.
	 *
	 * @var string[]
	 */
	protected $queries = array();

	/**
	 * Whether wpdb errors were suppressed before the test.
	 *
	 * @var bool
	 */
	protected $suppress_errors = false;

	public function set_up() {
		parent::set_up();

		global $wpdb;

		// The schema update re-runs old index changes on the test tables; their errors are not under test.
		$this->suppress_errors   = $wpdb->suppress_errors( true );
		$this->stored_db_version = bboss_get_option( '_bp_db_version' );
		$this->requests          = array();

		add_filter( 'pre_http_request', array( $this, 'capture_request' ), 10, 3 );
	}

	public function tear_down() {
		global $wpdb;

		$wpdb->suppress_errors( $this->suppress_errors );

		remove_filter( 'pre_http_request', array( $this, 'capture_request' ), 10 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'query', array( $this, 'record_query' ) );

		unset( $_POST['action'], $_POST['key'] );

		bboss_update_option( '_bp_db_version', $this->stored_db_version );
		bboss_delete_option( 'bb_db_update_request' );

		parent::tear_down();
	}

	/**
	 * Record an outgoing request instead of sending it.
	 */
	public function capture_request( $pre, $args, $url ) {
		$this->requests[] = array(
			'url'  => $url,
			'args' => $args,
		);

		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
		);
	}

	/**
	 * Record each query.
	 */
	public function record_query( $query ) {
		$this->queries[] = $query;

		return $query;
	}

	/**
	 * Make the stored DB version one lower than the code's, as after a plugin update.
	 */
	protected function make_update_pending() {
		bboss_update_option( '_bp_db_version', bboss_get_db_version() - 1 );
		$this->assertNotSame( (int) bboss_get_db_version(), (int) bboss_get_option( '_bp_db_version' ) );
	}

	/**
	 * A member's admin-ajax request does not run the update or mark it as done; it starts the
	 * background request instead.
	 */
	public function test_member_ajax_request_does_not_run_update() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create() );
		add_filter( 'wp_doing_ajax', '__return_true' );

		bboss_setup_updater();

		$this->assertSame( bboss_get_db_version() - 1, (int) bboss_get_option( '_bp_db_version' ), 'The stored DB version is not bumped.' );
		$this->assertCount( 1, $this->requests );
		$this->assertSame( admin_url( 'admin-ajax.php' ), $this->requests[0]['url'] );
		$this->assertFalse( $this->requests[0]['args']['blocking'] );
		$this->assertSame( 'bb_run_db_update', $this->requests[0]['args']['body']['action'] );

		$stored = bboss_get_option( 'bb_db_update_request' );
		$this->assertSame( $stored['key'], $this->requests[0]['args']['body']['key'] );
		$this->assertArrayNotHasKey( 'cookies', array_filter( $this->requests[0]['args'] ), 'The request is sent without the member\'s cookies.' );
	}

	/**
	 * A member's admin page request does not run the update either.
	 */
	public function test_member_admin_request_does_not_run_update() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create() );

		bboss_setup_updater();

		$this->assertSame( bboss_get_db_version() - 1, (int) bboss_get_option( '_bp_db_version' ) );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * At most one background request is started per minute.
	 */
	public function test_background_request_is_started_once_per_minute() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create() );

		bboss_setup_updater();
		bboss_setup_updater();

		$this->assertCount( 1, $this->requests );

		bboss_update_option(
			'bb_db_update_request',
			array(
				'key'  => 'old',
				'time' => time() - 2 * MINUTE_IN_SECONDS,
			)
		);

		bboss_setup_updater();
		$this->assertCount( 2, $this->requests );
	}

	/**
	 * An administrator's request still runs the update.
	 */
	public function test_admin_request_runs_update() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'wp_doing_ajax', '__return_true' );

		$this->queries = array();
		add_filter( 'query', array( $this, 'record_query' ) );
		bboss_setup_updater();
		remove_filter( 'query', array( $this, 'record_query' ) );

		$this->assertSame( bboss_get_db_version(), (int) bboss_get_option( '_bp_db_version' ) );
		$this->assertCount( 0, $this->requests );
		$this->assertNotEmpty( preg_grep( '/^\s*(DESCRIBE|SHOW (FULL )?(COLUMNS|TABLES|INDEX))/i', $this->queries ), 'The schema update ran.' );
	}

	/**
	 * The background request, with the one-time key, runs the update as a logged-out request.
	 */
	public function test_background_request_with_key_runs_update_once() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create() );
		bboss_setup_updater();
		$key = $this->requests[0]['args']['body']['key'];

		self::set_current_user( 0 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		$_POST['action'] = 'bb_run_db_update';
		$_POST['key']    = $key;

		bboss_setup_updater();

		$this->assertSame( bboss_get_db_version(), (int) bboss_get_option( '_bp_db_version' ) );
		$this->assertFalse( bboss_get_option( 'bb_db_update_request', false ), 'The key is used once.' );

		// The same key again does not let the request run an update.
		$this->make_update_pending();
		$this->assertFalse( bboss_can_run_db_update_in_request() );
	}

	/**
	 * A request with a wrong key does not run the update.
	 */
	public function test_background_request_with_wrong_key_does_not_run_update() {
		$this->make_update_pending();
		self::set_current_user( self::factory()->user->create() );
		bboss_setup_updater();

		self::set_current_user( 0 );
		add_filter( 'wp_doing_ajax', '__return_true' );
		$_POST['action'] = 'bb_run_db_update';
		$_POST['key']    = 'wrong-key';

		bboss_setup_updater();

		$this->assertSame( bboss_get_db_version() - 1, (int) bboss_get_option( '_bp_db_version' ) );
		$this->assertNotEmpty( bboss_get_option( 'bb_db_update_request' ) );
	}

	/**
	 * With no pending DB update, a member's request goes through bboss_is_update() as before and
	 * starts nothing.
	 */
	public function test_no_pending_update_starts_nothing() {
		bboss_update_option( '_bp_db_version', bboss_get_db_version() );
		self::set_current_user( self::factory()->user->create() );

		bboss_setup_updater();

		$this->assertFalse( bboss_is_db_update_pending() );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * The users-screen signup filter checks for a pending update without marking it as done.
	 */
	public function test_signup_user_query_filter_does_not_bump_db_version() {
		if ( ! class_exists( 'BBoss_Members_Admin' ) ) {
			require_once bboss()->plugin_dir . 'bboss-members/classes/class-bboss-members-admin.php';
		}

		$this->make_update_pending();

		$admin = ( new ReflectionClass( 'BBoss_Members_Admin' ) )->newInstanceWithoutConstructor();
		$admin->remove_signups_from_user_query( null );

		$this->assertSame( bboss_get_db_version() - 1, (int) bboss_get_option( '_bp_db_version' ) );
	}

	/**
	 * The moderation re-sync runs once: a done flag read back as '1' stops it.
	 */
	public function test_moderation_migration_runs_once() {
		if ( ! function_exists( 'bboss_moderation_migration_on_update' ) ) {
			$this->markTestSkipped( 'Moderation is not active.' );
		}

		$runs  = 0;
		$count = static function ( $value ) use ( &$runs ) {
			++$runs;

			return $value;
		};

		// The re-sync ends by saving the done flag, so each save is one run.
		add_filter( 'pre_update_option_bb_moderation_migration_run', $count );

		// Not run yet: the re-sync runs and stores the flag.
		bboss_delete_option( 'bb_moderation_migration_run' );
		bboss_moderation_migration_on_update();
		$this->assertSame( 1, $runs );

		// Stored as true, read back from the database as '1'.
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'bb_moderation_migration_run', 'options' );
		$this->assertSame( '1', bboss_get_option( 'bb_moderation_migration_run' ) );

		bboss_moderation_migration_on_update();
		remove_filter( 'pre_update_option_bb_moderation_migration_run', $count );

		$this->assertSame( 1, $runs, 'The re-sync is not run again.' );
	}
}
