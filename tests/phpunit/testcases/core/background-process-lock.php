<?php
/**
 * Background queue lock (PROD-10931).
 *
 * A worker writes the `{identifier}_process_lock` timestamp once, and `is_processing()` treats a
 * timestamp older than the queue lock time (60 s) as stale. A task that ran longer than that let
 * the next WP-Cron healthcheck start a second worker on the same batch. The worker now also holds
 * a MySQL named lock for as long as it runs, so a live worker keeps the queue, while a crashed
 * worker (its connection gone) still releases it.
 *
 * "Another worker" is simulated with a second MySQL connection, since named locks belong to a
 * connection and are re-entrant within one.
 *
 * @group core
 * @group background_process
 * @group prod_10931
 */
class BB_Tests_Background_Process_Lock extends BP_UnitTestCase {

	/**
	 * Second database connection standing in for another worker.
	 *
	 * @var mysqli|null
	 */
	protected $other_worker;

	/**
	 * Queue under test.
	 *
	 * @var BB_Tests_Lock_Queue
	 */
	protected $queue;

	public function set_up() {
		parent::set_up();

		global $wpdb;

		BB_Tests_Lock_Queue::$runs        = array();
		BB_Tests_Lock_Queue::$during_task = null;
		BB_Tests_Lock_Queue::$pre_timestamp_read = null;
		BB_Tests_Lock_Queue_Late_Lock::$before_lock       = null;
		BB_Tests_Lock_Queue_Late_Read::$before_fresh_read = null;
		BB_Tests_Lock_Queue_Late_Delete::$after_release   = null;
		$this->queue               = new BB_Tests_Lock_Queue();

		// Every queue shares one job table; start from an empty one (rolled back after the test).
		$wpdb->query( 'DELETE FROM ' . BB_Background_Process::$table_name ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
		delete_site_option( $this->queue->get_identifier() . '_process_lock' );
	}

	public function tear_down() {
		if ( $this->other_worker ) {
			$this->other_worker->close();
			$this->other_worker = null;
		}

		$this->queue->public_unlock_process();
		remove_all_filters( $this->queue->get_identifier() . '_wp_die' );
		remove_all_filters( $this->queue->get_identifier() . '_use_db_lock' );
		remove_all_filters( $this->queue->get_identifier() . '_db_lock_timeout' );

		parent::tear_down();
	}

	/**
	 * Named lock a live worker of the test queue holds. Falls back to a fixed name on code
	 * without the named lock, so the tests also run (and fail) there.
	 */
	protected function lock_name() {
		if ( ! method_exists( $this->queue, 'get_db_lock_name' ) ) {
			return 'bb_bg_prod_10931_no_named_lock';
		}

		return $this->queue->public_get_db_lock_name();
	}

	/**
	 * Open a second connection and take the queue's named lock in it, like a running worker.
	 */
	protected function start_other_worker() {
		$this->other_worker = $this->open_connection();

		$name   = $this->other_worker->real_escape_string( $this->lock_name() );
		$result = $this->other_worker->query( "SELECT GET_LOCK( '{$name}', 0 )" )->fetch_row();
		$this->assertSame( '1', (string) $result[0], 'Second connection could not take the named lock.' );
	}

	/**
	 * End the other worker: close its connection and wait until MySQL has freed its named lock,
	 * which the server does shortly after the client disconnects.
	 */
	protected function stop_other_worker() {
		$this->other_worker->close();
		$this->other_worker = null;

		for ( $i = 0; $i < 100 && ! $this->is_named_lock_free(); $i++ ) {
			usleep( 10000 );
		}
	}

	/**
	 * Open a second database connection.
	 *
	 * @return mysqli
	 */
	protected function open_connection() {
		$host = DB_HOST;
		$port = null;
		$sock = null;
		if ( false !== strpos( $host, ':' ) ) {
			list( $host, $rest ) = explode( ':', $host, 2 );
			if ( is_numeric( $rest ) ) {
				$port = (int) $rest;
			} else {
				$sock = $rest;
			}
		}

		$connection = mysqli_connect( $host, DB_USER, DB_PASSWORD, DB_NAME, $port, $sock );
		$this->assertNotFalse( $connection, 'Second connection could not connect.' );

		return $connection;
	}

	protected function queue_one_batch() {
		$this->queue->data(
			array(
				'type'     => 'prod_10931',
				'group'    => 'prod_10931_lock',
				'callback' => 'bb_tests_prod_10931_task',
			)
		);
		$this->queue->save();
	}

	protected function set_lock_age( $seconds ) {
		update_site_option( $this->queue->get_identifier() . '_process_lock', microtime( true ) - $seconds );
	}

	protected function is_named_lock_free() {
		global $wpdb;

		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT IS_FREE_LOCK( %s )', $this->lock_name() ) );
	}

	/**
	 * The ticket's scenario: worker 1 is still inside a task, its lock timestamp is 98 s old,
	 * and the WP-Cron healthcheck fires. It must not start a second worker.
	 */
	public function test_healthcheck_skips_queue_while_a_live_worker_runs_a_long_task() {
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 98 );

		$this->queue->handle_cron_healthcheck();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs, 'The batch ran in a second worker.' );
		$this->assertTrue( $this->queue->is_processing() );
		$this->assertNotEmpty( get_site_option( $this->queue->get_identifier() . '_process_lock' ), 'The live worker lost its lock.' );
	}

	/**
	 * Two workers start at the same moment: both callers saw no lock, the one that loses the
	 * named lock must not run the batch.
	 */
	public function test_worker_that_loses_the_named_lock_does_not_run_the_batch() {
		$this->queue_one_batch();
		$this->start_other_worker();

		$this->queue->public_handle();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs );
		$this->assertTrue( $this->queue->is_queued(), 'The batch was removed by the losing worker.' );
	}

	public function test_worker_runs_the_batch_once_and_releases_both_locks() {
		$this->queue_one_batch();

		$this->queue->public_handle();

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( $this->queue->is_queued() );
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );
		$this->assertTrue( $this->is_named_lock_free(), 'The named lock was not released.' );
	}

	/**
	 * A worker that crashed: its connection is gone, so the stale lock is released and the
	 * next run processes the batch.
	 */
	public function test_stale_lock_of_a_dead_worker_is_released() {
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 98 );

		// The other worker dies: MySQL frees its named lock with the connection.
		$this->stop_other_worker();

		$this->assertFalse( $this->queue->is_processing() );
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );

		$this->queue->handle_cron_healthcheck();
		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
	}

	public function test_fresh_lock_still_counts_as_processing() {
		$this->set_lock_age( 5 );

		$this->assertTrue( $this->queue->is_processing() );
	}

	/**
	 * With named locks filtered off, the timestamp lock works as before.
	 */
	public function test_without_named_locks_a_stale_lock_is_released_as_before() {
		add_filter( $this->queue->get_identifier() . '_use_db_lock', '__return_false' );
		$this->start_other_worker();
		$this->set_lock_age( 98 );

		$this->assertFalse( $this->queue->is_processing() );
	}

	public function test_queue_lock_time_filter_still_applies() {
		$filter = function () {
			return 300;
		};
		add_filter( $this->queue->get_identifier() . '_queue_lock_time', $filter );
		$this->set_lock_age( 98 );

		$this->assertTrue( $this->queue->is_processing() );
		remove_filter( $this->queue->get_identifier() . '_queue_lock_time', $filter );
	}

	/**
	 * The lock is refreshed between tasks once a third of the lock time has passed, without
	 * resetting the worker's start time, and not written more often than that.
	 */
	public function test_lock_is_refreshed_between_tasks_without_resetting_start_time() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue->public_lock_process();
		// A start time in the past, so a refresh that reset it would be seen.
		$start = time() - 100;
		$this->queue->set_start_time( $start );

		$this->assertFalse( $this->queue->public_refresh_lock(), 'Refreshed right after taking the lock.' );

		// The worker took the lock 30 s ago (lock time 60 s).
		$this->queue->set_lock_refreshed_at( microtime( true ) - 30 );
		update_site_option( $key, microtime( true ) - 30 );

		$this->assertTrue( $this->queue->public_refresh_lock() );
		$this->assertLessThan( 2, microtime( true ) - (float) get_site_option( $key ) );
		$this->assertSame( $start, $this->queue->get_start_time() );
		$this->assertFalse( $this->queue->public_refresh_lock(), 'Refreshed twice within a third of the lock time.' );
	}

	public function test_refresh_does_nothing_without_holding_the_lock() {
		$this->assertFalse( $this->queue->public_refresh_lock() );
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );
	}

	/**
	 * Read/write splitting drop-ins (HyperDB, LudicrousDB) send SELECT queries to a replica
	 * unless $wpdb->srtm is true. The lock queries must run with it set, and the earlier
	 * value must come back afterwards.
	 */
	public function test_lock_queries_are_sent_to_the_primary_database() {
		global $wpdb;

		$before     = array( 'some_table' => true );
		$wpdb->srtm = $before;
		$seen       = array();
		$record     = function ( $query ) use ( &$seen, $wpdb ) {
			if ( preg_match( '/\b(GET_LOCK|IS_USED_LOCK|RELEASE_LOCK)\b/', $query, $match ) ) {
				$seen[ $match[1] ] = $wpdb->srtm;
			}
			return $query;
		};
		add_filter( 'query', $record );

		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_is_db_lock_in_use();
		$this->queue->public_release_db_lock();

		remove_filter( 'query', $record );
		$after = $wpdb->srtm;
		unset( $wpdb->srtm );

		$this->assertSame(
			array(
				'GET_LOCK'     => true,
				'IS_USED_LOCK' => true,
				'RELEASE_LOCK' => true,
			),
			$seen
		);
		$this->assertSame( $before, $after, 'The earlier srtm value is put back.' );
		$this->assertTrue( $this->is_named_lock_free() );
	}

	/**
	 * Read/write splitting drop-ins (HyperDB, LudicrousDB) never run wpdb::__construct(), so
	 * $wpdb->dbname stays empty there. The lock name must still carry the database, or two
	 * installs with the same table prefix on one MySQL server share a lock.
	 */
	public function test_lock_name_keeps_the_database_when_wpdb_has_no_dbname() {
		global $wpdb;

		$name = $this->lock_name();

		$dbname       = $wpdb->dbname;
		$wpdb->dbname = '';
		$empty        = $this->lock_name();
		$wpdb->dbname = 'another_install_db';
		$other        = $this->lock_name();
		$wpdb->dbname = $dbname;

		$this->assertSame( $name, $empty, 'An empty $wpdb->dbname changed the lock name.' );
		$this->assertNotSame( $name, $other, 'Another database got the same lock name.' );
		$this->assertLessThanOrEqual( 64, strlen( $name ) );
	}

	/**
	 * Named locks are server-wide and need no privilege, so the name must not be something
	 * another account on the same MySQL server can work out from public parts.
	 */
	public function test_lock_name_depends_on_a_secret_of_this_install() {
		global $wpdb;

		$name = $this->lock_name();

		$this->assertNotSame(
			'bb_bg_' . md5( $wpdb->dbname . '|' . $wpdb->base_prefix . '|' . get_current_network_id() . '|' . $this->queue->get_identifier() ),
			$name,
			'The lock name is built from public parts only.'
		);

		$salt = function () {
			return 'a-different-install-secret';
		};
		add_filter( 'salt', $salt );
		$other = $this->lock_name();
		remove_filter( 'salt', $salt );

		$this->assertNotSame( $name, $other );
	}

	/**
	 * LudicrousDB 5.2+ renamed srtm to send_reads_to_primaries and keeps srtm only as a
	 * __get/__set alias without __isset, so isset( $wpdb->srtm ) is false there. Its write
	 * regex sends GET_LOCK and RELEASE_LOCK to the primary but not IS_USED_LOCK, so the
	 * lock check read a replica unless reads are forced to the primary.
	 */
	public function test_lock_queries_are_sent_to_the_primary_on_ludicrousdb() {
		global $wpdb;

		$real   = $wpdb;
		$double = new BB_Tests_Ludicrous_Wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
		$double->set_prefix( $real->base_prefix );
		$before                          = array( 'some_table' => true );
		$double->send_reads_to_primaries = $before;

		$wpdb = $double; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		try {
			$this->queue->public_acquire_db_lock();
			$this->queue->public_is_db_lock_in_use();
			$this->queue->public_release_db_lock();
		} finally {
			$wpdb = $real; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}

		$seen  = $double->lock_queries;
		$after = $double->send_reads_to_primaries;
		$double->close();

		$this->assertSame(
			array(
				'GET_LOCK'     => true,
				'IS_USED_LOCK' => true,
				'RELEASE_LOCK' => true,
			),
			$seen
		);
		$this->assertSame( $before, $after, 'The earlier send_reads_to_primaries value is put back.' );
	}

	/**
	 * Release this connection's named lock without the worker knowing, as MySQL does when the
	 * connection idles past wait_timeout or a proxy drops it and wpdb reconnects, and make the
	 * task look long so the worker checks its lock after it.
	 */
	protected function lose_named_lock_during_task( $other_worker_takes_it ) {
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $other_worker_takes_it ) {
			global $wpdb;

			BB_Tests_Lock_Queue::$during_task = null;

			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$queue->set_db_lock_checked_at( microtime( true ) - 30 );

			if ( $other_worker_takes_it ) {
				$this->start_other_worker();
				update_site_option( $queue->get_identifier() . '_process_lock', 1234567890.5 );
			}
		};
	}

	/**
	 * Worker 1 lost its named lock inside a long task and worker 2 took the queue. Worker 1
	 * must not delete the batch, run the next one or delete worker 2's lock timestamp.
	 */
	public function test_worker_that_lost_its_named_lock_stops_without_touching_the_queue() {
		$this->queue_one_batch();
		$this->queue_one_batch();
		$this->lose_named_lock_during_task( true );

		// The process log opens a row on bb_bg_process_start and closes it on bb_bg_process_end.
		$started = 0;
		$ended   = 0;
		$start   = function ( $batch ) use ( &$started ) {
			++$started;
			return $batch;
		};
		$end     = function () use ( &$ended ) {
			++$ended;
		};
		add_filter( 'bb_bg_process_start', $start );
		add_action( 'bb_bg_process_end', $end );

		$this->queue->public_handle();

		remove_filter( 'bb_bg_process_start', $start );
		remove_action( 'bb_bg_process_end', $end );

		$this->assertSame( 1, $started );
		$this->assertSame( $started, $ended, 'The batch the worker started was not closed in the process log.' );
		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The worker went on after losing its lock.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The worker changed the queue after losing its lock.' );
		$this->assertSame( 1234567890.5, (float) get_site_option( $this->queue->get_identifier() . '_process_lock' ), 'The other worker\'s timestamp was touched.' );
		$this->assertFalse( $this->is_named_lock_free(), 'The other worker lost its named lock.' );
	}

	/**
	 * Worker 1 lost its named lock but nobody took it: it takes it again and finishes.
	 */
	public function test_worker_that_lost_its_named_lock_takes_it_back_when_free() {
		$this->queue_one_batch();
		$this->lose_named_lock_during_task( false );

		$get_lock = 0;
		$count    = function ( $query ) use ( &$get_lock ) {
			if ( false !== strpos( $query, 'GET_LOCK(' ) ) {
				++$get_lock;
			}
			return $query;
		};
		add_filter( 'query', $count );
		$this->queue->public_handle();
		remove_filter( 'query', $count );

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
		$this->assertSame( 2, $get_lock, 'The worker did not take its named lock again.' );
		$this->assertFalse( $this->queue->is_queued() );
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );
		$this->assertTrue( $this->is_named_lock_free() );
	}

	/**
	 * A worker that still holds its named lock after a long task carries on with the queue.
	 */
	public function test_worker_that_kept_its_named_lock_goes_on_after_a_long_task() {
		$this->queue_one_batch();
		$this->queue_one_batch();
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) {
			BB_Tests_Lock_Queue::$during_task = null;
			$queue->set_db_lock_checked_at( microtime( true ) - 30 );
		};

		$this->queue->public_handle();

		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( $this->queue->is_queued() );
		$this->assertTrue( $this->is_named_lock_free() );
	}

	/**
	 * A task that queues more work calls dispatch() on the queue that runs it, as the migration
	 * callbacks do with $bb_background_updater. When the worker lost its named lock during that
	 * task and its timestamp is stale, the check must not treat the worker itself as dead: that
	 * would wipe its lock state, so it would not notice that another worker took the queue.
	 */
	public function test_dispatch_from_a_task_does_not_wipe_the_running_worker_lock_state() {
		$this->queue_one_batch();
		$this->queue_one_batch();

		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		$processing = null;
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( &$processing ) {
			global $wpdb;

			BB_Tests_Lock_Queue::$during_task = null;

			// The connection was dropped mid-task: MySQL freed the lock and the timestamp went stale.
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->lock_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			update_site_option( $queue->get_identifier() . '_process_lock', microtime( true ) - 98 );

			$processing = $queue->is_processing();
			$queue->dispatch();

			// Another worker (e.g. the next cron healthcheck) takes the queue.
			$this->start_other_worker();
			update_site_option( $queue->get_identifier() . '_process_lock', 1234567890.5 );
			$queue->set_db_lock_checked_at( microtime( true ) - 30 );
		};

		$this->queue->public_handle();
		remove_filter( 'pre_http_request', $block );

		$this->assertTrue( $processing, 'The running worker treated itself as dead.' );
		$this->assertSame( 0, $loopbacks, 'The running worker started another worker on its own queue.' );
		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The worker went on after another worker took the queue.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The worker changed the queue after losing its lock.' );
		$this->assertSame( 1234567890.5, (float) get_site_option( $this->queue->get_identifier() . '_process_lock' ), 'The other worker\'s timestamp was touched.' );
	}

	/**
	 * The worker that finished a run dispatches the next one: is_processing() must not count it
	 * as running any more once it unlocked.
	 */
	public function test_worker_dispatches_the_next_run_after_it_unlocked() {
		$this->queue_one_batch();
		$this->queue_one_batch();

		// End the run after the first batch, as time_exceeded() does after 20 s.
		$time_limit = function () {
			return 0;
		};
		add_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		$this->queue->public_handle();

		remove_filter( 'pre_http_request', $block );
		remove_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( $this->queue->is_processing() );
		$this->assertSame( 1, $loopbacks, 'The worker did not dispatch the next run.' );
	}

	/**
	 * A worker that ends its run with batches left lets go of the queue. Another worker (e.g. the
	 * cron healthcheck) that starts the moment the timestamp is gone must find the named lock free
	 * too. Otherwise it loses the named lock, writes a fresh timestamp, and that timestamp blocks
	 * the finishing worker's own dispatch, so the rest of the queue waits for the next cron run.
	 */
	public function test_worker_that_starts_while_the_last_one_unlocks_is_not_left_blocking_the_queue() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();

		// End the run after the first batch, as time_exceeded() does after 20 s.
		$time_limit = function () {
			return 0;
		};
		add_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		$connection = $this->open_connection();
		$started    = false;
		$next       = function () use ( &$started, $connection, $time_limit ) {
			if ( $started ) {
				return;
			}
			$started = true;

			// The next worker runs on its own database connection.
			remove_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );
			$other = new BB_Tests_Lock_Queue_Other_Connection( $connection );
			$other->handle_cron_healthcheck();

			// The healthcheck removes the shared __return_false wp_die filter on its way out.
			add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
		};
		add_action( 'delete_site_option_' . $key, $next );

		$this->queue->public_handle();

		remove_action( 'delete_site_option_' . $key, $next );
		remove_filter( 'pre_http_request', $block );
		remove_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );
		$connection->close();

		$this->assertTrue( $started );
		$this->assertTrue(
			! $this->queue->is_queued() || 1 === $loopbacks,
			'The rest of the queue was neither run nor dispatched.'
		);
		$this->assertFalse( $this->queue->is_queued() && $this->queue->is_processing(), 'A timestamp no worker refreshes blocks the rest of the queue.' );
		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs, 'Each batch runs once.' );
	}

	/**
	 * A connection can keep the named lock for hours after its worker stopped making progress
	 * (a web node that died without closing TCP, a worker hung in one call). After the default
	 * timeout of 10 minutes without a refreshed timestamp, the queue runs again as it did
	 * before the named lock.
	 */
	public function test_lock_holder_past_the_timeout_no_longer_blocks_the_queue() {
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );

		$this->assertFalse( $this->queue->is_processing() );

		$this->queue->handle_cron_healthcheck();

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( $this->queue->is_queued() );
	}

	public function test_lock_holder_within_the_filtered_timeout_still_blocks_the_queue() {
		add_filter(
			$this->queue->get_identifier() . '_db_lock_timeout',
			function () {
				return 3600;
			}
		);
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );

		$this->assertTrue( $this->queue->is_processing() );

		$this->queue->handle_cron_healthcheck();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs );
	}

	/**
	 * While the timed-out holder keeps its named lock, later batches do not wait for it again.
	 * Once it lets go, the leftover timestamp is cleared.
	 */
	public function test_queue_keeps_running_while_a_timed_out_holder_keeps_the_lock() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );
		$this->queue->handle_cron_healthcheck();

		$this->queue_one_batch();
		$this->assertFalse( $this->queue->is_processing() );
		$this->queue->handle_cron_healthcheck();

		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs, 'The next batch waited for the timed-out holder again.' );

		$this->stop_other_worker();

		$this->assertFalse( $this->queue->is_processing() );
		$this->assertFalse( get_site_option( $key ), 'The timestamp left for the timed-out holder was not cleared.' );
	}

	/**
	 * A worker that runs because the named-lock holder timed out takes the named lock once the
	 * holder lets go, so a worker that starts after that cannot join it on the same queue.
	 */
	public function test_worker_that_ran_past_a_timed_out_holder_takes_the_named_lock_once_free() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );

		$connection = $this->open_connection();
		$tasks      = 0;
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( &$tasks, $connection, $key ) {
			++$tasks;

			if ( 1 === $tasks ) {
				// The timed-out holder finishes: its connection lets go and its unlock deletes the timestamp.
				$this->stop_other_worker();
				delete_site_option( $key );

				return;
			}

			// During the next task, another worker starts on its own connection.
			BB_Tests_Lock_Queue::$during_task = null;
			$other = new BB_Tests_Lock_Queue_Other_Connection( $connection );
			$other->handle_cron_healthcheck();

			// The healthcheck removes the shared __return_false wp_die filter on its way out.
			add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
		};

		$this->queue->handle_cron_healthcheck();
		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
		$connection->close();

		$this->assertSame( 2, $tasks );
		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs, 'A third worker ran a batch next to the worker that took over.' );
		$this->assertFalse( $this->queue->is_queued() );
		$this->assertTrue( $this->is_named_lock_free(), 'The worker did not let go of the named lock it took.' );
	}

	/**
	 * The timed-out holder finishes (lets go of the named lock, then deletes its timestamp) and a
	 * new worker starts: it takes the named lock and writes a fresh timestamp, as lock_process() does.
	 *
	 * @return array The new worker's connection and the timestamp it wrote.
	 */
	protected function hand_over_to_a_new_worker() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->stop_other_worker();
		delete_site_option( $key );

		$connection = $this->open_connection();
		$name       = $connection->real_escape_string( $this->lock_name() );
		$result     = $connection->query( "SELECT GET_LOCK( '{$name}', 0 )" )->fetch_row();
		$this->assertSame( '1', (string) $result[0], 'The new worker could not take the named lock.' );

		$timestamp = microtime( true );
		update_site_option( $key, $timestamp );

		return array( $connection, $timestamp );
	}

	/**
	 * A worker runs past a timed-out holder, and during its task that holder finishes and a new
	 * worker takes the queue. When the first worker ends its run, it must leave the new worker's
	 * timestamp as it is. Aging it past the timeout would let its own dispatch, and any later
	 * worker, run the new worker's batch next to it.
	 */
	public function test_worker_that_ran_past_a_timed_out_holder_leaves_a_new_holder_its_timestamp() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );

		// End the run after the first batch, as time_exceeded() does after 20 s.
		$time_limit = function () {
			return 0;
		};
		add_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		$new_worker = null;
		BB_Tests_Lock_Queue::$during_task = function () use ( &$new_worker ) {
			BB_Tests_Lock_Queue::$during_task = null;
			$new_worker = $this->hand_over_to_a_new_worker();
		};

		$this->queue->public_handle();

		remove_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$this->assertNotNull( $new_worker );
		list( $connection, $timestamp ) = $new_worker;

		$this->assertEqualsWithDelta( $timestamp, (float) get_site_option( $key ), 0.01, 'The new worker\'s timestamp was changed.' );
		$this->assertSame( 0, $loopbacks, 'The worker dispatched a run next to the new worker.' );

		// A later worker (cron healthcheck) on its own connection must not join the new worker.
		$later = new BB_Tests_Lock_Queue_Other_Connection( $this->open_connection() );
		$later->handle_cron_healthcheck();
		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );

		remove_filter( 'pre_http_request', $block );
		$connection->close();

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'A third worker ran a batch next to the new worker.' );
		$this->assertCount( 1, $this->queue->get_batches(), 'The new worker\'s batch was taken from it.' );
	}

	/**
	 * A worker runs past a timed-out holder, and during its task that holder finishes and a new
	 * worker takes the queue. On its next pass the first worker must stop without running the new
	 * worker's batch or touching its timestamp.
	 */
	public function test_worker_that_ran_past_a_timed_out_holder_stops_when_a_new_worker_holds_the_queue() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );

		$new_worker = null;
		BB_Tests_Lock_Queue::$during_task = function () use ( &$new_worker ) {
			BB_Tests_Lock_Queue::$during_task = null;
			$new_worker = $this->hand_over_to_a_new_worker();
		};

		$this->queue->public_handle();

		$this->assertNotNull( $new_worker );
		list( $connection, $timestamp ) = $new_worker;
		$timestamp_after = (float) get_site_option( $key );
		$lock_free       = $this->is_named_lock_free();
		$connection->close();

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The worker ran a batch while a new worker held the named lock.' );
		$this->assertCount( 1, $this->queue->get_batches(), 'The new worker\'s batch was taken from it.' );
		$this->assertEqualsWithDelta( $timestamp, $timestamp_after, 0.01, 'The new worker\'s timestamp was changed.' );
		$this->assertFalse( $lock_free, 'The new worker lost its named lock.' );

		// Once the new worker is done, this instance must not still count as the running worker.
		delete_site_option( $key );
		$this->assertFalse( $this->queue->is_processing(), 'The worker kept its lock state after stopping.' );
	}

	/**
	 * A worker loses GET_LOCK to a holder, and while it reads the holder's old timestamp that holder
	 * finishes and a new worker takes the named lock. The worker must not run as if the new worker
	 * were the timed-out holder.
	 */
	public function test_worker_does_not_take_a_new_holder_for_the_timed_out_one() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );
		$stale = (float) get_site_option( $key );

		// The handover happens at the worker's first read of the timestamp, which still returns the
		// old value (read just before the handover). Code without get_lock_timestamp() reads it
		// through get_site_option().
		$new_worker = null;
		$handover   = function ( $pre ) use ( &$new_worker, $stale ) {
			if ( null !== $new_worker ) {
				return $pre;
			}
			$new_worker = false;
			$new_worker = $this->hand_over_to_a_new_worker();

			return $stale;
		};
		add_filter( 'pre_site_option_' . $key, $handover );
		BB_Tests_Lock_Queue::$pre_timestamp_read = $handover;

		$this->queue->public_handle();

		BB_Tests_Lock_Queue::$pre_timestamp_read = null;
		remove_filter( 'pre_site_option_' . $key, $handover );

		$this->assertNotEmpty( $new_worker );
		list( $connection ) = $new_worker;
		$lock_free          = $this->is_named_lock_free();
		$connection->close();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs, 'The worker ran the batch next to the new worker.' );
		$this->assertTrue( $this->queue->is_queued(), 'The new worker\'s batch was taken from it.' );
		$this->assertFalse( $lock_free, 'The new worker lost its named lock.' );
	}

	/**
	 * Keep an old lock timestamp in this request's option cache while the database holds another
	 * one, as in a request that loaded its options before another worker wrote the timestamp.
	 *
	 * @param float $timestamp Timestamp the cache keeps.
	 */
	protected function keep_lock_timestamp_in_cache( $timestamp ) {
		$key = $this->queue->get_identifier() . '_process_lock';

		if ( is_multisite() ) {
			wp_cache_set( get_current_network_id() . ':' . $key, $timestamp, 'site-options' );
		} else {
			$alloptions         = wp_load_alloptions();
			$alloptions[ $key ] = $timestamp;
			wp_cache_set( 'alloptions', $alloptions, 'options' );
			wp_cache_set( $key, $timestamp, 'options' );
		}
	}

	/**
	 * A worker's request loaded the timed-out holder's old timestamp with its options (e.g. a WP-Cron
	 * request that ran other hooks first). Before its GET_LOCK that holder finishes and a new worker
	 * takes the named lock and writes a fresh timestamp. The worker must go by the stored timestamp,
	 * not the one in its option cache, and leave the queue to the new worker.
	 */
	public function test_worker_with_an_old_cached_timestamp_leaves_the_queue_to_a_new_holder() {
		global $wpdb;

		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 700 );
		$stale = (float) get_site_option( $key );

		list( $connection, $timestamp ) = $this->hand_over_to_a_new_worker();
		$this->keep_lock_timestamp_in_cache( $stale );

		// The fixture must hold: the cache serves the old timestamp, the database has the new one.
		$this->assertEqualsWithDelta( $stale, (float) get_site_option( $key ), 0.01, 'The option cache does not keep the old timestamp.' );
		if ( is_multisite() ) {
			$stored = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d", $key, get_current_network_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$stored = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$this->assertEqualsWithDelta( $timestamp, (float) $stored, 0.01, 'The database does not hold the new worker\'s timestamp.' );

		// End the run after the first batch, as time_exceeded() does after 20 s.
		$time_limit = function () {
			return 0;
		};
		add_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );

		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		$this->queue->public_handle();

		remove_filter( $this->queue->get_identifier() . '_default_time_limit', $time_limit );
		remove_filter( 'pre_http_request', $block );

		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( get_current_network_id() . ':' . $key, 'site-options' );
		$timestamp_after = (float) get_site_option( $key );
		$lock_free       = $this->is_named_lock_free();
		$connection->close();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs, 'The worker ran a batch next to the new holder.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The new holder\'s batches were taken from it.' );
		$this->assertEqualsWithDelta( $timestamp, $timestamp_after, 0.01, 'The new holder\'s timestamp was changed.' );
		$this->assertSame( 0, $loopbacks, 'The worker dispatched a run next to the new holder.' );
		$this->assertFalse( $lock_free, 'The new holder lost its named lock.' );
	}

	/**
	 * A named lock held with no lock timestamp (removed, or never written) starts the clock,
	 * so it can time out like any other holder instead of blocking the queue for good.
	 */
	public function test_named_lock_held_without_a_timestamp_starts_the_timeout() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->start_other_worker();

		$this->queue->handle_cron_healthcheck();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs );
		$this->assertLessThan( 2, microtime( true ) - (float) get_site_option( $key ), 'No timestamp was written.' );

		$this->set_lock_age( 700 );
		$this->queue->handle_cron_healthcheck();

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
	}

	/**
	 * A worker loses GET_LOCK to a running worker, and that worker finishes (lets go of the named
	 * lock, then deletes its timestamp) before the loser reads the timestamp. The loser must not
	 * leave a fresh timestamp with no worker behind it: that would make the finishing worker's
	 * dispatch() skip the loopback, and the rest of the queue would wait for the next cron run.
	 */
	public function test_worker_that_loses_the_named_lock_to_a_finishing_worker_does_not_block_the_queue() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 5 );

		// The running worker finishes exactly when the loser reads the timestamp.
		$finished = false;
		$finish   = function ( $pre ) use ( &$finished, $key ) {
			if ( ! $finished ) {
				$finished = true;
				$this->stop_other_worker();
				delete_site_option( $key );
			}

			return $pre;
		};
		add_filter( 'pre_site_option_' . $key, $finish );
		BB_Tests_Lock_Queue::$pre_timestamp_read = $finish;

		$this->queue->public_handle();

		BB_Tests_Lock_Queue::$pre_timestamp_read = null;
		remove_filter( 'pre_site_option_' . $key, $finish );

		$this->assertTrue( $finished );
		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse(
			$this->queue->is_queued() && $this->queue->is_processing(),
			'A timestamp no worker refreshes blocks the rest of the queue.'
		);
		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs, 'The batch did not run once.' );
		$this->assertFalse( $this->queue->is_queued() );
		$this->assertFalse( get_site_option( $key ), 'The worker left its timestamp behind.' );
	}

	/**
	 * A worker that took the named lock on its second try is its holder, not a worker running past
	 * a timed-out holder. When it unlocks and a new worker takes the lock straight away, it must not
	 * leave a timestamp aged past the timeout, which would let a further worker join the new one.
	 */
	public function test_worker_that_took_the_named_lock_on_its_second_try_unlocks_as_its_holder() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->start_other_worker();
		$this->set_lock_age( 5 );

		$finish = function ( $pre ) use ( $key ) {
			if ( $this->other_worker ) {
				$this->stop_other_worker();
				delete_site_option( $key );
			}

			return $pre;
		};
		add_filter( 'pre_site_option_' . $key, $finish );
		BB_Tests_Lock_Queue::$pre_timestamp_read = $finish;

		// A new worker takes the named lock right after this one lets go of it (before its next query).
		$next     = null;
		$released = false;
		$take     = function ( $query ) use ( &$next, &$released ) {
			if ( ! $released ) {
				$released = ( false !== strpos( $query, 'RELEASE_LOCK(' ) );
			} elseif ( ! $next ) {
				$next   = $this->open_connection();
				$name   = $next->real_escape_string( $this->lock_name() );
				$result = $next->query( "SELECT GET_LOCK( '{$name}', 0 )" )->fetch_row();
				$this->assertSame( '1', (string) $result[0], 'The new worker could not take the named lock.' );
			}

			return $query;
		};
		add_filter( 'query', $take );

		// The queue is empty, so the worker unlocks right after it took the lock.
		$this->queue->public_handle();

		remove_filter( 'query', $take );
		BB_Tests_Lock_Queue::$pre_timestamp_read = null;
		remove_filter( 'pre_site_option_' . $key, $finish );

		$this->assertNotNull( $next, 'The worker did not let go of the named lock.' );
		$timestamp = get_site_option( $key );
		$next->close();

		$this->assertFalse( $timestamp, 'The worker left a timestamp past the timeout next to a live holder.' );
	}

	/**
	 * Break every named-lock query, as on a server or proxy without GET_LOCK support.
	 */
	public function break_lock_queries( $query ) {
		return preg_replace( '/\b(GET_LOCK|IS_USED_LOCK|RELEASE_LOCK)\(/', 'BB_NO_SUCH_FUNCTION_$1(', $query );
	}

	/**
	 * Without named-lock support the queries fail. The queue must still run on the timestamp
	 * lock alone, and a stale timestamp must still be released.
	 */
	public function test_queue_runs_on_the_timestamp_lock_when_named_locks_fail() {
		add_filter( 'query', array( $this, 'break_lock_queries' ) );

		$this->queue_one_batch();
		$this->queue->public_handle();
		$ran = BB_Tests_Lock_Queue::$runs;

		$this->set_lock_age( 98 );
		$stale_released = ! $this->queue->is_processing();

		$this->set_lock_age( 5 );
		$fresh_kept = $this->queue->is_processing();

		remove_filter( 'query', array( $this, 'break_lock_queries' ) );

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), $ran );
		$this->assertTrue( $stale_released, 'A stale timestamp was kept without named locks.' );
		$this->assertTrue( $fresh_kept );
	}

	/**
	 * The worker refreshes its lock timestamp between tasks once a third of the lock time has
	 * passed: lock_process() writes once, the refresh before the second task writes once more.
	 */
	public function test_worker_refreshes_the_lock_timestamp_between_tasks() {
		$key    = $this->queue->get_identifier() . '_process_lock';
		$writes = 0;
		$count  = function () use ( &$writes ) {
			++$writes;
		};
		add_action( 'update_site_option_' . $key, $count );
		add_action( 'add_site_option_' . $key, $count );

		$this->queue_one_batch();
		$this->queue_one_batch();
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) {
			BB_Tests_Lock_Queue::$during_task = null;
			$queue->set_lock_refreshed_at( microtime( true ) - 30 );
		};

		$this->queue->public_handle();

		remove_action( 'update_site_option_' . $key, $count );
		remove_action( 'add_site_option_' . $key, $count );

		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs );
		$this->assertSame( 2, $writes );
	}

	/**
	 * Another worker emptied the queue between the caller's check and this worker's lock:
	 * nothing runs and both locks are let go.
	 */
	public function test_worker_with_an_empty_queue_runs_nothing_and_lets_go_of_the_locks() {
		$this->queue->public_handle();

		$this->assertSame( array(), BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );
		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse( $this->queue->public_refresh_lock(), 'The worker still thinks it holds the lock.' );
	}

	/**
	 * unlock_process() forgets the named lock, so the same instance takes it again next time.
	 */
	public function test_unlock_resets_the_worker_lock_state() {
		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_lock_process();
		$this->queue->public_unlock_process();

		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse( $this->queue->public_refresh_lock() );

		$get_lock = 0;
		$count    = function ( $query ) use ( &$get_lock ) {
			if ( false !== strpos( $query, 'GET_LOCK(' ) ) {
				++$get_lock;
			}
			return $query;
		};
		add_filter( 'query', $count );
		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		remove_filter( 'query', $count );

		$this->assertSame( 1, $get_lock, 'The instance did not take the named lock again.' );
	}

	/**
	 * Block loopback requests and count them.
	 *
	 * @param int $loopbacks Counter, passed by reference.
	 *
	 * @return callable The pre_http_request filter, to remove after the test.
	 */
	protected function block_loopbacks( &$loopbacks ) {
		$loopbacks = 0;
		$block     = function () use ( &$loopbacks ) {
			++$loopbacks;
			return new WP_Error( 'prod_10931_blocked', 'Loopback blocked in tests.' );
		};
		add_filter( 'pre_http_request', $block );

		return $block;
	}

	/**
	 * Drop the lock timestamp from this request's option cache, so the next read gets the stored value.
	 */
	protected function forget_cached_lock_timestamp() {
		$key = $this->queue->get_identifier() . '_process_lock';

		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( get_current_network_id() . ':' . $key, 'site-options' );
	}

	/**
	 * A holder spends longer than the named-lock timeout in one task. Meanwhile another worker found
	 * it timed out and runs past it on the same batch, with its own lock timestamp. When the holder
	 * comes back from the task it must leave the queue to that worker: not run the next batch, not
	 * touch the batch or that worker's timestamp, not dispatch a third worker, and let go of the
	 * named lock so that worker can take it.
	 */
	public function test_holder_back_from_a_task_past_the_timeout_leaves_the_queue_to_the_worker_that_ran_past_it() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$block = $this->block_loopbacks( $loopbacks );

		$ran_past = null;
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $key, &$ran_past ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// The holder has been inside this task for 11 minutes, so its timestamp is 11 minutes old.
			$then = microtime( true ) - 660;
			$queue->set_lock_refreshed_at( $then );
			$queue->set_db_lock_checked_at( $then );

			// Another worker found the holder timed out and wrote its own timestamp (lock_process()).
			$ran_past = microtime( true );
			update_site_option( $key, $ran_past );

			// The holder's request still has its own old timestamp in the option cache.
			$this->keep_lock_timestamp_in_cache( $then );
		};

		$this->queue->public_handle();

		remove_filter( 'pre_http_request', $block );
		$this->forget_cached_lock_timestamp();

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The holder ran the next batch next to the worker that ran past it.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The holder changed the queue the other worker runs.' );
		$this->assertEqualsWithDelta( $ran_past, (float) get_site_option( $key ), 0.01, 'The holder changed the other worker\'s timestamp.' );
		$this->assertSame( 0, $loopbacks, 'The holder dispatched a third worker.' );
		$this->assertTrue( $this->is_named_lock_free(), 'The holder kept the named lock from the worker that ran past it.' );

		// A later worker on its own connection must not join the worker that ran past the holder.
		$later = new BB_Tests_Lock_Queue_Other_Connection( $this->open_connection() );
		$later->handle_cron_healthcheck();
		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'A third worker ran a batch next to the worker that ran past the holder.' );
	}

	/**
	 * A holder timed out and another worker runs past it. When the holder ends its run, its unlock
	 * must leave that worker's timestamp in place, or a worker that starts next (cron healthcheck,
	 * the holder's own dispatch) runs the batches that worker is still inside.
	 */
	public function test_timed_out_holder_that_ends_its_run_leaves_the_worker_that_ran_past_it_alone() {
		$this->queue_one_batch();
		$this->queue_one_batch();

		// The holder runs on its own connection; its timestamp has not been refreshed for 700 s.
		$holder_connection = $this->open_connection();
		$holder            = new BB_Tests_Lock_Queue_Other_Connection( $holder_connection );
		$this->assertTrue( $holder->public_acquire_db_lock() );
		$holder->public_lock_process();
		$holder->set_lock_refreshed_at( microtime( true ) - 700 );
		$this->set_lock_age( 700 );

		$connection = $this->open_connection();
		$joined     = null;
		BB_Tests_Lock_Queue::$during_task = function () use ( $connection, $holder, &$joined ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// The holder ends its run while this worker is inside its first task.
			$holder->public_unlock_process();

			// The next worker starts on its own connection.
			$before = count( BB_Tests_Lock_Queue::$runs );
			$next   = new BB_Tests_Lock_Queue_Other_Connection( $connection );
			$next->handle_cron_healthcheck();
			add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
			$joined = count( BB_Tests_Lock_Queue::$runs ) - $before;
		};

		$this->queue->handle_cron_healthcheck();
		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );

		$connection->close();
		$holder_connection->close();

		$this->assertSame( 0, $joined, 'A worker that started next ran batches next to the worker that ran past the holder.' );
		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs, 'Each batch runs once.' );
		$this->assertFalse( $this->queue->is_queued() );
	}

	/**
	 * Two workers start at the same moment. The first takes the named lock; the second fails
	 * GET_LOCK, finds no timestamp yet and writes one to start the clock, a few milliseconds after
	 * the first worker wrote its own. That write must not make the first worker, after a task longer
	 * than the lock time, take it for a worker that ran past it: the finished batch would stay
	 * queued and run again.
	 */
	public function test_start_the_clock_write_next_to_a_new_holder_does_not_make_it_leave_the_queue() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();

		$first  = new BB_Tests_Lock_Queue_Late_Lock();
		$second = new BB_Tests_Lock_Queue_Late_Read( $this->open_connection() );

		// The second worker runs between the first one's GET_LOCK and its timestamp write, and the
		// first one writes its timestamp between the second one's read and its start-the-clock write.
		BB_Tests_Lock_Queue_Late_Lock::$before_lock = function () use ( $second ) {
			$second->public_handle();
		};
		BB_Tests_Lock_Queue_Late_Read::$before_fresh_read = function () use ( $first ) {
			$first->public_lock_process();
			usleep( 3000 );
		};

		$refreshed_at = new ReflectionProperty( BB_Background_Process::class, 'lock_refreshed_at' );
		$refreshed_at->setAccessible( true );

		// The first task runs longer than the lock time (70 s).
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $refreshed_at, $key ) {
			BB_Tests_Lock_Queue::$during_task = null;

			$own    = (float) $refreshed_at->getValue( $queue );
			$stored = (float) get_site_option( $key );
			$this->assertGreaterThan( $own, $stored, 'The start-the-clock write did not land after the holder\'s own.' );

			$queue->set_lock_refreshed_at( $own - 70 );
			$queue->set_db_lock_checked_at( microtime( true ) - 70 );
			update_site_option( $key, $stored - 70 );
		};

		$block = $this->block_loopbacks( $loopbacks );
		$first->public_handle();
		remove_filter( 'pre_http_request', $block );

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs, 'The second worker ran the batch.' );
		$this->assertFalse( $this->queue->is_queued(), 'The holder ran the task but left the batch queued to run again.' );
		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse( get_site_option( $key ), 'The holder left a timestamp behind.' );
	}

	/**
	 * Where named locks are per database server (Galera, ProxySQL), a worker on another server does
	 * not see the holder's named lock and runs once the holder's timestamp is older than the lock
	 * time. A holder back from a task longer than that must leave the queue to it, although the
	 * other worker's timestamp is newer by less than the named-lock timeout.
	 */
	public function test_holder_leaves_the_queue_to_a_worker_that_ran_past_it_after_the_lock_time() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$block = $this->block_loopbacks( $loopbacks );

		$other = null;
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $key, &$other ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// The holder has been inside this task for 90 s: past the lock time, within the timeout.
			$then = microtime( true ) - 90;
			$queue->set_lock_refreshed_at( $then );
			$queue->set_db_lock_checked_at( $then );

			// A worker on another database server took over and wrote its own timestamp.
			$other = microtime( true );
			update_site_option( $key, $other );
		};

		$this->queue->public_handle();

		remove_filter( 'pre_http_request', $block );
		$this->forget_cached_lock_timestamp();

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The holder ran the next batch next to the other worker.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The holder changed the queue the other worker runs.' );
		$this->assertEqualsWithDelta( $other, (float) get_site_option( $key ), 0.01, 'The holder changed the other worker\'s timestamp.' );
		$this->assertSame( 0, $loopbacks, 'The holder dispatched another worker.' );
		$this->assertTrue( $this->is_named_lock_free() );
	}

	/**
	 * Without named locks only the timestamp tells the workers apart. Two workers that started at
	 * the same moment both wrote it; the later write is kept. The worker whose write was replaced,
	 * back from a task longer than the lock time, must leave the queue to the other one, although
	 * the other worker's timestamp is newer by less than the lock time.
	 */
	public function test_worker_without_named_locks_leaves_the_queue_when_its_timestamp_was_replaced() {
		add_filter( $this->queue->get_identifier() . '_use_db_lock', '__return_false' );

		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$block = $this->block_loopbacks( $loopbacks );

		$other = null;
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $key, &$other ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// This worker wrote its timestamp 90 s ago and has been inside this task since.
			$then = microtime( true ) - 90;
			$queue->set_lock_refreshed_at( $then );

			// The other worker started at the same moment and its write, 2 s later, was kept.
			$other = $then + 2;
			update_site_option( $key, $other );
		};

		$this->queue->public_handle();

		remove_filter( 'pre_http_request', $block );
		$this->forget_cached_lock_timestamp();

		$this->assertCount( 1, BB_Tests_Lock_Queue::$runs, 'The worker ran the next batch next to the other worker.' );
		$this->assertCount( 2, $this->queue->get_batches(), 'The worker changed the queue the other worker runs.' );
		$this->assertEqualsWithDelta( $other, (float) get_site_option( $key ), 0.01, 'The worker changed the other worker\'s timestamp.' );
		$this->assertSame( 0, $loopbacks, 'The worker dispatched another worker.' );
	}

	/**
	 * Delete the stored lock timestamp as another request does, leaving this request's option cache as it is.
	 */
	protected function delete_lock_timestamp_elsewhere() {
		global $wpdb;

		$key = $this->queue->get_identifier() . '_process_lock';

		if ( is_multisite() ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/**
	 * Read the stored lock timestamp from the database, past any option cache.
	 *
	 * @return float|false
	 */
	protected function stored_lock_timestamp() {
		global $wpdb;

		$key = $this->queue->get_identifier() . '_process_lock';

		if ( is_multisite() ) {
			$value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d", $key, get_current_network_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		return null === $value ? false : (float) $value;
	}

	/**
	 * The previous worker lets go of the named lock, and before it deletes its timestamp a new worker
	 * takes the lock and writes its own. The previous worker must not delete the new one.
	 */
	public function test_ending_worker_does_not_delete_the_timestamp_of_a_worker_that_took_the_lock_meanwhile() {
		$previous = new BB_Tests_Lock_Queue_Late_Delete( $this->open_connection() );
		$this->assertTrue( $previous->public_acquire_db_lock() );
		$previous->public_lock_process();

		$holder = $this->queue;
		BB_Tests_Lock_Queue_Late_Delete::$after_release = function () use ( $holder ) {
			$this->assertTrue( $holder->public_acquire_db_lock(), 'The new worker could not take the free named lock.' );
			$holder->public_lock_process();
		};

		$previous->public_unlock_process();

		$this->assertFalse( $this->is_named_lock_free(), 'The new worker lost the named lock.' );
		$this->assertNotFalse( $this->stored_lock_timestamp(), 'The ending worker deleted the new worker\'s timestamp.' );
	}

	/**
	 * A stale timestamp with no named-lock holder is released, but a worker that takes the lock and
	 * writes its timestamp between that check and the delete keeps it.
	 */
	public function test_stale_release_does_not_delete_the_timestamp_of_a_worker_that_took_the_lock_meanwhile() {
		$this->set_lock_age( 98 );

		$checker = new BB_Tests_Lock_Queue_Late_Delete( $this->open_connection() );
		$holder  = $this->queue;
		BB_Tests_Lock_Queue_Late_Delete::$after_release = function () use ( $holder ) {
			$this->assertTrue( $holder->public_acquire_db_lock() );
			$holder->public_lock_process();
		};

		$this->forget_cached_lock_timestamp();
		$processing = $checker->is_processing();

		$this->assertFalse( $processing, 'The stale timestamp was not released.' );
		$this->assertLessThan( 5, microtime( true ) - (float) $this->stored_lock_timestamp(), 'The new worker\'s timestamp was deleted with the stale one.' );
	}

	/**
	 * Another request deleted the lock timestamp while this request's option cache still has it.
	 * The holder's next refresh must write the row back, not update nothing.
	 */
	public function test_refresh_writes_back_a_timestamp_another_request_deleted() {
		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_lock_process();

		$this->delete_lock_timestamp_elsewhere();
		$this->queue->set_lock_refreshed_at( microtime( true ) - 30 );

		$this->assertTrue( $this->queue->public_refresh_lock() );
		$this->assertNotFalse( $this->stored_lock_timestamp(), 'The refresh did not write the timestamp back.' );
		$this->assertLessThan( 2, microtime( true ) - $this->stored_lock_timestamp() );
	}

	/**
	 * A new holder takes the named lock while the previous worker is between letting go of it and
	 * deleting its timestamp. During a task longer than the lock time, a dispatch checks the queue
	 * and, if it finds no running worker, starts one that fails GET_LOCK and starts the clock. The
	 * holder must keep the queue: finish and save its task and run the next batch.
	 */
	public function test_holder_keeps_the_queue_after_taking_the_lock_from_a_worker_that_was_unlocking() {
		global $wpdb;

		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		$this->queue_one_batch();
		$block = $this->block_loopbacks( $loopbacks );

		// The previous worker ends its run; the holder takes the named lock and writes its timestamp
		// right after the previous worker let go of the lock, before it deletes its timestamp.
		$previous = new BB_Tests_Lock_Queue_Late_Delete( $this->open_connection() );
		$this->assertTrue( $previous->public_acquire_db_lock() );
		$previous->public_lock_process();

		$holder        = $this->queue;
		$holder_cached = null;
		BB_Tests_Lock_Queue_Late_Delete::$after_release = function () use ( $holder, &$holder_cached ) {
			$this->assertTrue( $holder->public_acquire_db_lock() );
			$holder->public_lock_process();
			$holder_cached = $this->stored_lock_timestamp();
		};
		$previous->public_unlock_process();

		// The previous worker is another request: the holder's option cache still has its own timestamp.
		$this->keep_lock_timestamp_in_cache( $holder_cached );

		$other = new BB_Tests_Lock_Queue_Other_Connection( $this->open_connection() );
		BB_Tests_Lock_Queue::$during_task = function ( $queue ) use ( $other, $key, $wpdb ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// The holder has been inside this task for 90 s since it wrote its timestamp.
			$then = microtime( true ) - 90;
			$queue->set_lock_refreshed_at( $then );
			$queue->set_db_lock_checked_at( $then );
			if ( false !== $this->stored_lock_timestamp() ) {
				if ( is_multisite() ) {
					$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->sitemeta} SET meta_value = %s WHERE meta_key = %s", (string) $then, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				} else {
					$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s", (string) $then, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}

			// A dispatch in another request: it starts a worker only when it finds none running.
			$this->forget_cached_lock_timestamp();
			if ( ! $other->is_processing() ) {
				$other->public_handle();
				add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
			}
		};

		$this->queue->public_handle();

		remove_filter( 'pre_http_request', $block );
		$this->forget_cached_lock_timestamp();

		$this->assertCount( 2, BB_Tests_Lock_Queue::$runs, 'The holder left the queue to a worker that only started the clock.' );
		$this->assertFalse( $this->queue->is_queued(), 'The holder left its finished batch queued.' );
		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse( $this->stored_lock_timestamp(), 'A timestamp was left behind.' );
	}

	/**
	 * The network option table has no unique key. When the holder and a worker that lost GET_LOCK
	 * add the timestamp at the same moment, two rows are stored. The holder's unlock must remove
	 * both, or the leftover row keeps the queue looking busy after the holder is done.
	 */
	public function test_unlock_removes_a_second_timestamp_row_added_at_the_same_moment() {
		global $wpdb;

		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only: the single-site option name is unique.' );
		}

		$key = $this->queue->get_identifier() . '_process_lock';

		$this->queue_one_batch();
		BB_Tests_Lock_Queue::$during_task = function () use ( $wpdb, $key ) {
			BB_Tests_Lock_Queue::$during_task = null;

			// The losing worker's start-the-clock add, racing the holder's own add.
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->sitemeta,
				array(
					'site_id'    => get_current_network_id(),
					'meta_key'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
					'meta_value' => (string) ( microtime( true ) + 0.002 ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value
				)
			);
		};

		$this->queue->public_handle();

		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->sitemeta} WHERE meta_key = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$this->forget_cached_lock_timestamp();
		$next = new BB_Tests_Lock_Queue();

		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
		$this->assertSame( array(), $rows, 'A timestamp row was left behind.' );
		$this->assertFalse( $next->is_processing(), 'The queue still looks busy after the holder is done.' );
	}

	/**
	 * This request's cache has a stale timestamp while no row is stored. The first check finds that
	 * out; later checks must not pay for the stale cached value again.
	 */
	public function test_stale_cached_timestamp_with_no_row_is_dropped_from_the_cache() {
		$this->forget_cached_lock_timestamp();
		$this->keep_lock_timestamp_in_cache( microtime( true ) - 98 );

		$this->assertFalse( $this->queue->is_processing() );

		$queries = 0;
		$count   = function ( $query ) use ( &$queries ) {
			++$queries;
			return $query;
		};
		add_filter( 'query', $count );
		$second = $this->queue->is_processing();
		$after  = $queries;
		$third  = $this->queue->is_processing();
		remove_filter( 'query', $count );

		$this->assertFalse( $second );
		$this->assertFalse( $third );
		$this->assertLessThanOrEqual( 1, $after, 'The second check paid for the stale cached timestamp again.' );
		$this->assertSame( $after, $queries, 'The third check ran a query.' );
	}

	/**
	 * A worker ends its run when another worker has written the lock timestamp since (it ran past
	 * this one after its timestamp went stale): the unlock must leave that timestamp in place.
	 */
	public function test_unlock_leaves_a_timestamp_another_worker_wrote() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_lock_process();
		$this->queue->set_lock_refreshed_at( microtime( true ) - 660 );

		$other = microtime( true );
		update_site_option( $key, $other );

		$this->queue->public_unlock_process();

		$this->assertEqualsWithDelta( $other, (float) get_site_option( $key ), 0.01, 'The unlock removed another worker\'s timestamp.' );
		$this->assertTrue( $this->is_named_lock_free() );
		$this->assertFalse( $this->queue->public_refresh_lock(), 'The worker still thinks it holds the lock.' );
	}

	/**
	 * A worker ends its run with its own timestamp stored: the unlock removes it as before, also
	 * when the worker went longer than the lock time without refreshing it.
	 */
	public function test_unlock_removes_the_worker_own_timestamp() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_lock_process();
		$this->queue->public_unlock_process();

		$this->assertFalse( get_site_option( $key ) );

		$this->assertTrue( $this->queue->public_acquire_db_lock() );
		$this->queue->public_lock_process();
		$then = microtime( true ) - 660;
		$this->queue->set_lock_refreshed_at( $then );
		update_site_option( $key, $then );
		$this->queue->public_unlock_process();

		$this->assertFalse( get_site_option( $key ), 'The worker left its own timestamp behind.' );
		$this->assertTrue( $this->is_named_lock_free() );
	}

	/**
	 * A request loaded an old lock timestamp into its option cache, and since then another worker
	 * wrote a fresh one (it ran past a timed-out holder and has not taken the named lock yet). The
	 * request must not release the fresh timestamp as stale, which would let a third worker start.
	 */
	public function test_old_cached_timestamp_does_not_release_a_newer_stored_one() {
		$key = $this->queue->get_identifier() . '_process_lock';

		$fresh = microtime( true );
		update_site_option( $key, $fresh );
		$this->keep_lock_timestamp_in_cache( microtime( true ) - 660 );

		$processing = $this->queue->is_processing();

		$this->forget_cached_lock_timestamp();

		$this->assertTrue( $processing, 'The fresh timestamp of a running worker was taken for a stale one.' );
		$this->assertEqualsWithDelta( $fresh, (float) get_site_option( $key ), 0.01, 'The running worker\'s timestamp was removed.' );
	}

	/**
	 * A stale stored timestamp with no named-lock holder is still released when the cache has it too.
	 */
	public function test_old_timestamp_in_cache_and_database_is_released() {
		$this->set_lock_age( 98 );
		$this->keep_lock_timestamp_in_cache( (float) get_site_option( $this->queue->get_identifier() . '_process_lock' ) );

		$this->assertFalse( $this->queue->is_processing() );

		$this->forget_cached_lock_timestamp();
		$this->assertFalse( get_site_option( $this->queue->get_identifier() . '_process_lock' ) );
	}

	/**
	 * A worker that runs many short tasks checks its named lock only once a third of the lock time
	 * has passed: one GET_LOCK, one RELEASE_LOCK and no IS_USED_LOCK for the whole run.
	 */
	public function test_worker_with_many_short_tasks_does_not_check_its_named_lock_per_task() {
		for ( $i = 0; $i < 10; $i++ ) {
			$this->queue_one_batch();
		}

		$counts = array(
			'GET_LOCK'     => 0,
			'RELEASE_LOCK' => 0,
			'IS_USED_LOCK' => 0,
		);
		$count  = function ( $query ) use ( &$counts ) {
			if ( preg_match_all( '/\b(GET_LOCK|RELEASE_LOCK|IS_USED_LOCK)\(/', $query, $matches ) ) {
				foreach ( $matches[1] as $function ) {
					++$counts[ $function ];
				}
			}
			return $query;
		};
		add_filter( 'query', $count );
		$this->queue->public_handle();
		remove_filter( 'query', $count );

		$this->assertCount( 10, BB_Tests_Lock_Queue::$runs );
		$this->assertSame(
			array(
				'GET_LOCK'     => 1,
				'RELEASE_LOCK' => 1,
				'IS_USED_LOCK' => 0,
			),
			$counts
		);
	}

	/**
	 * While another worker runs the queue, dispatch() returns early. It must still schedule the cron
	 * healthcheck, so the work it was asked to start runs once that worker is done.
	 */
	public function test_dispatch_schedules_the_healthcheck_while_another_worker_runs() {
		$hook = $this->queue->get_identifier() . '_cron';

		$this->queue_one_batch();
		$this->start_other_worker();
		$this->set_lock_age( 5 );
		wp_clear_scheduled_hook( $hook );

		$this->assertFalse( $this->queue->dispatch() );
		$this->assertNotFalse( wp_next_scheduled( $hook ), 'No healthcheck was scheduled for the queued work.' );

		wp_clear_scheduled_hook( $hook );
	}

	/**
	 * On multisite every site has its own batches and WP-Cron, but the lock timestamp and the named
	 * lock are per network. A batch queued on another site while a worker runs must get its own
	 * healthcheck, and that healthcheck runs it once the worker is done.
	 */
	public function test_dispatch_on_another_site_while_a_worker_runs_schedules_that_site_healthcheck() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		// The blog factory fires the deprecated wpmu_new_blog hook that BuddyBoss still listens to.
		$this->setExpectedDeprecated( 'wpmu_new_blog' );

		$hook = $this->queue->get_identifier() . '_cron';
		$blog = self::factory()->blog->create();

		$this->start_other_worker();
		$this->set_lock_age( 5 );

		switch_to_blog( $blog );

		$this->queue_one_batch();
		wp_clear_scheduled_hook( $hook );
		$dispatched = $this->queue->dispatch();
		$scheduled  = wp_next_scheduled( $hook );

		// The worker on the main site finishes.
		$this->stop_other_worker();
		delete_site_option( $this->queue->get_identifier() . '_process_lock' );

		$this->queue->handle_cron_healthcheck();
		add_filter( $this->queue->get_identifier() . '_wp_die', '__return_false' );
		$queued = $this->queue->is_queued();

		wp_clear_scheduled_hook( $hook );
		restore_current_blog();

		$this->assertFalse( $dispatched );
		$this->assertNotFalse( $scheduled, 'No healthcheck was scheduled on the site that queued the batch.' );
		$this->assertSame( array( 'bb_tests_prod_10931_task' ), BB_Tests_Lock_Queue::$runs );
		$this->assertFalse( $queued );
	}

	/**
	 * Named locks are server-wide, so two networks of one install must not share a queue lock.
	 */
	public function test_lock_name_depends_on_the_network() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$name = $this->lock_name();

		$current   = $GLOBALS['current_site'];
		$other     = clone $current;
		$other->id = (int) $current->id + 100;

		$GLOBALS['current_site'] = $other; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$other_name              = $this->lock_name();
		$GLOBALS['current_site'] = $current; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$this->assertSame( (int) $current->id + 100, (int) $other->id );
		$this->assertNotSame( $name, $other_name, 'Another network got the same lock name.' );
		$this->assertSame( $name, $this->lock_name() );
	}
}

/**
 * Task callback queued by the tests.
 */
function bb_tests_prod_10931_task() {
	return false;
}

/**
 * Background queue with a recording task and access to the protected lock methods.
 */
class BB_Tests_Lock_Queue extends BB_Background_Process {

	/**
	 * Callbacks the task ran, in order.
	 *
	 * @var array
	 */
	public static $runs = array();

	/**
	 * Optional callable run inside the task, receives the queue.
	 *
	 * @var callable|null
	 */
	public static $during_task = null;

	/**
	 * Optional callable run before each read of the lock timestamp, cached or fresh, like a
	 * pre_site_option filter: it receives false and returns false to read the stored value,
	 * or the value the queue gets instead.
	 *
	 * @var callable|null
	 */
	public static $pre_timestamp_read = null;

	protected $action = 'prod_10931_lock_test';

	protected function get_lock_timestamp( $fresh = false ) {
		if ( self::$pre_timestamp_read ) {
			$timestamp = call_user_func( self::$pre_timestamp_read, false );
			if ( false !== $timestamp ) {
				return $timestamp;
			}
		}

		return parent::get_lock_timestamp( $fresh );
	}

	protected function task( $callback ) {
		self::$runs[] = is_array( $callback ) && isset( $callback['callback'] ) ? $callback['callback'] : $callback;

		if ( self::$during_task ) {
			call_user_func( self::$during_task, $this );
		}

		return false;
	}

	public function get_identifier() {
		return $this->identifier;
	}

	public function get_start_time() {
		return $this->start_time;
	}

	public function public_handle() {
		return $this->handle();
	}

	public function public_lock_process() {
		$this->lock_process();
	}

	public function public_unlock_process() {
		$this->unlock_process();
	}

	public function public_refresh_lock() {
		return method_exists( $this, 'refresh_lock' ) ? $this->refresh_lock() : null;
	}

	public function set_start_time( $time ) {
		$this->start_time = $time;
	}

	public function set_db_lock_checked_at( $time ) {
		$this->db_lock_checked_at = $time;
	}

	public function set_lock_refreshed_at( $time ) {
		$this->lock_refreshed_at = $time;
	}

	public function public_get_db_lock_name() {
		return $this->get_db_lock_name();
	}

	public function public_acquire_db_lock() {
		return $this->acquire_db_lock();
	}

	public function public_is_db_lock_in_use() {
		return $this->is_db_lock_in_use();
	}

	public function public_release_db_lock() {
		$this->release_db_lock();
	}
}

/**
 * The test queue run by another worker: its named-lock queries go through its own connection.
 */
class BB_Tests_Lock_Queue_Other_Connection extends BB_Tests_Lock_Queue {

	/**
	 * Database connection of this worker.
	 *
	 * @var mysqli
	 */
	protected $connection;

	public function __construct( $connection ) {
		parent::__construct();
		$this->connection = $connection;
	}

	protected function db_lock_query( $sql ) {
		// Only the named lock belongs to this worker's connection. Option reads go through the
		// shared test connection, which sees the test's own uncommitted writes.
		if ( false === stripos( $sql, '_LOCK(' ) ) {
			return parent::db_lock_query( $sql );
		}

		$result = $this->connection->query( $sql );
		if ( ! $result instanceof mysqli_result ) {
			return null;
		}

		$row = $result->fetch_row();

		return $row ? $row[0] : null;
	}
}

/**
 * Test queue that runs a callable once in place of its first lock_process(), so another worker
 * can start between its GET_LOCK and its timestamp write.
 */
class BB_Tests_Lock_Queue_Late_Lock extends BB_Tests_Lock_Queue {

	/**
	 * Callable run once instead of the first lock_process(), which then must be called by the test.
	 *
	 * @var callable|null
	 */
	public static $before_lock = null;

	protected function lock_process() {
		if ( self::$before_lock ) {
			$callback          = self::$before_lock;
			self::$before_lock = null;
			call_user_func( $callback );

			// The test wrote this worker's timestamp in the callback (public_lock_process()).
			return;
		}

		parent::lock_process();
	}
}

/**
 * Another worker on its own connection whose first fresh read of the lock timestamp runs a
 * callable first and then finds no timestamp, as when it read just before the holder wrote one.
 */
class BB_Tests_Lock_Queue_Late_Read extends BB_Tests_Lock_Queue_Other_Connection {

	/**
	 * Callable run once before the first fresh read.
	 *
	 * @var callable|null
	 */
	public static $before_fresh_read = null;

	protected function get_lock_timestamp( $fresh = false ) {
		if ( $fresh && self::$before_fresh_read ) {
			$callback                = self::$before_fresh_read;
			self::$before_fresh_read = null;
			call_user_func( $callback );

			return false;
		}

		return parent::get_lock_timestamp( $fresh );
	}
}

/**
 * Another worker whose release_db_lock() runs a callable once right after it lets go of the named
 * lock, before unlock_process() deletes the timestamp.
 */
class BB_Tests_Lock_Queue_Late_Delete extends BB_Tests_Lock_Queue_Other_Connection {

	/**
	 * Callable run once after the named lock is released.
	 *
	 * @var callable|null
	 */
	public static $after_release = null;

	protected function release_db_lock() {
		parent::release_db_lock();

		if ( self::$after_release ) {
			$callback            = self::$after_release;
			self::$after_release = null;
			call_user_func( $callback );
		}
	}
}

/**
 * Models LudicrousDB 5.2+: the read/write split flag is send_reads_to_primaries, and srtm
 * is only an alias through __get/__set (no __isset). Records the flag at each lock query.
 */
class BB_Tests_Ludicrous_Wpdb extends wpdb {

	public $send_reads_to_primaries = array();

	public $lock_queries = array();

	private static $renamed_vars = array( 'srtm' => 'send_reads_to_primaries' );

	public function __get( $name ) {
		if ( isset( self::$renamed_vars[ $name ] ) ) {
			$name = self::$renamed_vars[ $name ];
		}

		return parent::__get( $name );
	}

	public function __set( $name, $value ) {
		if ( isset( self::$renamed_vars[ $name ] ) ) {
			$name = self::$renamed_vars[ $name ];
		}

		parent::__set( $name, $value );
	}

	public function send_reads_to_primaries() {
		$this->send_reads_to_primaries = true;
	}

	public function query( $query ) {
		if ( preg_match( '/\b(GET_LOCK|IS_USED_LOCK|RELEASE_LOCK)\b/', $query, $match ) ) {
			$this->lock_queries[ $match[1] ] = $this->send_reads_to_primaries;
		}

		return parent::query( $query );
	}
}
