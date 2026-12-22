<?php
/**
 * BuddyBoss Background Process
 *
 * @package BuddyBoss\BackgroundProcess
 *
 * @since BuddyBoss 2.5.20
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BB_Background_Process' ) ) {

	if ( ! class_exists( 'WP_Async_Request' ) ) {
		include_once buddypress()->plugin_dir . 'bp-core/libraries/wp-async-request.php';
	}

	/**
	 * BB_Background_Process class.
	 *
	 * @since BuddyBoss 2.5.20
	 *
	 * @abstract
	 * @extends WP_Async_Request
	 */
	abstract class BB_Background_Process extends WP_Async_Request {

		/**
		 * Prefix.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var string
		 * @access protected
		 */
		protected $prefix = 'bb';

		/**
		 * Action.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var string
		 * @access protected
		 */
		protected $action = 'async_request';

		/**
		 * Identifier.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var mixed
		 * @access protected
		 */
		protected $identifier;

		/**
		 * Data.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var array
		 * @access protected
		 */
		protected $data = array();

		/**
		 * Start time of current process.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var int
		 * @access protected
		 */
		protected $start_time = 0;

		/**
		 * When this worker last wrote its queue lock timestamp (microtime), 0 when it holds no lock.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var float
		 * @access protected
		 */
		protected $lock_refreshed_at = 0;

		/**
		 * Whether this worker holds the MySQL named lock of the queue.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool
		 * @access protected
		 */
		protected $db_lock_held = false;

		/**
		 * When this worker last confirmed that it holds the MySQL named lock (microtime).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var float
		 * @access protected
		 */
		protected $db_lock_checked_at = 0;

		/**
		 * Whether this worker runs without the named lock because its holder timed out.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool
		 * @access protected
		 */
		protected $db_lock_timed_out = false;

		/**
		 * Stored lock timestamps is_processing() read and asks unlock_process() to release, null when unset.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var string[]|null
		 * @access protected
		 */
		protected $stale_lock_timestamps = null;

		/**
		 * Connection ID that held the named lock when this worker started running past a timed-out
		 * holder, null when the lock was free then or this worker does not run in that mode.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var string|null
		 * @access protected
		 */
		protected $db_lock_timed_out_owner = null;

		/**
		 * Cron_hook_identifier.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var string
		 * @access protected
		 */
		protected $cron_hook_identifier;

		/**
		 * Cron_interval_identifier.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var string
		 * @access protected
		 */
		protected $cron_interval_identifier;

		/**
		 * The status set when process is cancelling.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var int
		 */
		const STATUS_CANCELLED = 1;

		/**
		 * The status set when process is paused or pausing.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var int
		 */
		const STATUS_PAUSED = 2;

		/**
		 * Background job queue table name.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @var string
		 */
		public static $table_name = '';

		/**
		 * Initiate new async request.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function __construct() {
			parent::__construct();

			$this->identifier = $this->prefix . '_' . $this->action;

			$this->cron_hook_identifier     = $this->identifier . '_cron';
			$this->cron_interval_identifier = $this->identifier . '_cron_interval';

			self::create_table();

			add_action( $this->cron_hook_identifier, array( $this, 'handle_cron_healthcheck' ) );
			add_filter( 'cron_schedules', array( $this, 'schedule_cron_healthcheck' ) ); // phpcs:ignore

			add_action( 'wp_ajax_' . $this->identifier, array( $this, 'maybe_handle' ) );
			add_action( 'wp_ajax_nopriv_' . $this->identifier, array( $this, 'maybe_handle' ) );
		}

		/**
		 * Created custom table for background job queue.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return void
		 */
		public static function create_table() {
			static $checked_tables = [];

			$sql             = array();
			$wpdb            = $GLOBALS['wpdb'];
			$charset_collate = $wpdb->get_charset_collate();
			$bp_prefix       = bp_core_get_table_prefix();

			$table_name = $bp_prefix . 'bb_background_job_queue';

			self::$table_name = $table_name;

			// Ensure that dbDelta() is defined.
			if ( ! function_exists( 'dbDelta' ) ) {
				require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			}

			if ( isset( $checked_tables[ $table_name ] ) ) {
				return;
			}

			// Table already exists, so maybe upgrade instead?
			$table_exists = $wpdb->query( "SHOW TABLES LIKE '{$table_name}';" ); // phpcs:ignore
			if ( ! $table_exists ) {
				$sql[] = "CREATE TABLE IF NOT EXISTS {$table_name} (
					id bigint(20) NOT NULL AUTO_INCREMENT,
					type varchar(255) NOT NULL,
					`group` varchar(255) DEFAULT NULL,
					data_id varchar(255) DEFAULT NULL,
					secondary_data_id varchar(255) DEFAULT NULL,
					data longtext DEFAULT NULL,
					priority tinyint(2) DEFAULT NULL,
					blog_id bigint(20) NOT NULL,
					date_created datetime NOT NULL,
					PRIMARY KEY (id),
					KEY type (type),
					KEY `group` (`group`),
					KEY data_id (data_id),
					KEY secondary_data_id (secondary_data_id),
					KEY priority (priority),
					KEY blog_id (blog_id),
					KEY date_created (date_created)
				) {$charset_collate};";

				dbDelta( $sql );
			}

			$checked_tables[ $table_name ] = true;
		}

		/**
		 * Handle cron healthcheck event.
		 *
		 * Restart the background process if not already running
		 * and data exists in the queue.
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss 3.8.0 Process the queue within the cron request instead of dispatching
		 *                              another loopback request, so the queue still runs on hosts that block loopback requests.
		 *                              Return instead of exiting, so the rest of the WP-Cron run still executes,
		 *                              and skip a paused or cancelled queue.
		 */
		public function handle_cron_healthcheck() {
			if ( $this->is_processing() ) {
				// Background process already running.
				return;
			}

			if ( $this->is_queue_empty() ) {
				// No data to process.
				$this->clear_scheduled_event();
				return;
			}

			if ( $this->is_paused() || $this->is_cancelled() ) {
				// Do not process a paused or cancelled queue; leave its rows untouched.
				return;
			}

			// Process here: this cron run is the fallback for when the loopback dispatch failed.
			// Do not let handle() end the WP-Cron request with wp_die().
			add_filter( $this->identifier . '_wp_die', '__return_false' );
			$this->handle();
			remove_filter( $this->identifier . '_wp_die', '__return_false' );
		}

		/**
		 * Schedule the cron healthcheck job.
		 *
		 * @since BuddyBoss 2.5.20
		 * @access public
		 *
		 * @param mixed $schedules Schedules.
		 *
		 * @return mixed
		 */
		public function schedule_cron_healthcheck( $schedules ) {
			$interval = apply_filters( $this->cron_interval_identifier, 5 );

			if ( property_exists( $this, 'cron_interval' ) ) {
				$interval = apply_filters( $this->cron_interval_identifier, $this->cron_interval );
			}

			if ( 1 === $interval ) {
				$display = __( 'Every Minute', 'buddyboss' );
			} else {
				/* translators: %d: Number of minutes */
				$display = sprintf( __( 'Every %d Minutes', 'buddyboss' ), $interval );
			}

			// Adds an "Every NNN Minute(s)" schedule to the existing cron schedules.
			$schedules[ $this->cron_interval_identifier ] = array(
				'interval' => MINUTE_IN_SECONDS * $interval,
				'display'  => $display,
			);

			return $schedules;
		}

		/**
		 * Dispatch the async request.
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss [BBVERSION] Schedule the cron healthcheck also when another worker is running, so work
		 *                              queued in the meantime (on multisite, on another site of the network) still runs.
		 *
		 * @return array|WP_Error|false HTTP Response array, WP_Error on failure, or false if not attempted.
		 */
		public function dispatch() {
			// Schedule the cron healthcheck first: the running worker may belong to another site of the
			// network (the lock is per network, the batches and WP-Cron per site) or end before this work.
			$this->schedule_event();

			if ( $this->is_processing() ) {
				// Process already running.
				return false;
			}

			// Perform remote post.
			$dispatched = parent::dispatch();

			return $dispatched;
		}

		/**
		 * Get query args.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return array
		 */
		protected function get_query_args() {
			if ( property_exists( $this, 'query_args' ) ) {
				return $this->query_args;
			}

			$args = array(
				'action' => $this->identifier,
				'nonce'  => wp_create_nonce( $this->identifier ),
			);

			/**
			 * Filters the post arguments used during an async request.
			 *
			 * @since BuddyBoss 2.5.20
			 *
			 * @param array $url
			 */
			return apply_filters( $this->identifier . '_query_args', $args );
		}

		/**
		 * Get query URL.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return string
		 */
		protected function get_query_url() {
			if ( property_exists( $this, 'query_url' ) ) {
				return $this->query_url;
			}

			$url = admin_url( 'admin-ajax.php' );

			/**
			 * Filters the post arguments used during an async request.
			 *
			 * @since BuddyBoss 2.5.20
			 *
			 * @param string $url
			 */
			return apply_filters( $this->identifier . '_query_url', $url );
		}

		/**
		 * Get post args.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return array
		 */
		protected function get_post_args() {
			if ( property_exists( $this, 'post_args' ) ) {
				return $this->post_args;
			}

			$args = array(
				'timeout'   => 0.01,
				'blocking'  => false,
				'body'      => $this->data,
				'cookies'   => $_COOKIE, // Passing cookies ensures request is performed as initiating user.
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // Local requests, fine to pass false.
			);

			/**
			 * Filters the post arguments used during an async request.
			 *
			 * @since BuddyBoss 2.5.20
			 *
			 * @param array $args
			 */
			return apply_filters( $this->identifier . '_post_args', $args );
		}

		/**
		 * Maybe handle a dispatched request.
		 *
		 * Check for correct nonce and pass to handler.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return void|mixed
		 */
		public function maybe_handle() {
			// Don't lock up other requests while processing.
			session_write_close();

			if ( $this->is_processing() ) {
				// Background process already running.
				return $this->maybe_wp_die();
			}

			if ( $this->is_cancelled() ) {
				$this->clear_scheduled_event();
				$this->delete_all();

				return $this->maybe_wp_die();
			}

			if ( $this->is_paused() ) {
				$this->clear_scheduled_event();
				$this->paused();

				return $this->maybe_wp_die();
			}

			if ( $this->is_queue_empty() ) {
				// No data to process.
				return $this->maybe_wp_die();
			}

			check_ajax_referer( $this->identifier, 'nonce' );

			$this->handle();

			return $this->maybe_wp_die();
		}

		/**
		 * Should the process exit with wp_die?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param mixed $return What to return if filter says don't die, default is null.
		 *
		 * @return void|mixed
		 */
		protected function maybe_wp_die( $return = null ) {
			/**
			 * Should wp_die be used?
			 *
			 * @return bool
			 */
			if ( apply_filters( $this->identifier . '_wp_die', true ) ) {
				wp_die();
			}

			return $return;
		}

		/**
		 * Handle a dispatched request.
		 *
		 * Pass each queue item to the task handler, while remaining
		 * within server memory and time limit constraints.
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss [BBVERSION] Take the queue's MySQL named lock first and return without processing
		 *                              when another live worker holds it, refresh the lock timestamp between
		 *                              tasks, and stop when the queue is already empty. Stop without touching
		 *                              the queue when the worker lost its named lock to another worker during a task,
		 *                              or when another worker ran past it during a task longer than the timeout.
		 *                              Run without the named lock when its holder timed out, take it before
		 *                              each batch once that holder lets go, and stop without touching the queue
		 *                              when another worker takes it first.
		 */
		protected function handle() {
			// Atomic take-over: only one live worker may hold the named lock at a time,
			// unless its holder stopped refreshing the lock timestamp for too long.
			$db_lock = $this->acquire_db_lock();

			// Note the holder before reading its timestamp, so a worker that takes the named lock
			// after that is not mistaken for the timed-out holder.
			$db_lock_owner = ( false === $db_lock ) ? $this->get_db_lock_owner() : null;

			if ( false === $db_lock && ! $this->is_db_lock_holder_timed_out() ) {
				return $this->maybe_wp_die();
			}

			// The holder may have let go between the two GET_LOCK attempts; then this worker holds it.
			$this->db_lock_timed_out       = ( false === $db_lock && ! $this->db_lock_held );
			$this->db_lock_timed_out_owner = $this->db_lock_timed_out ? $db_lock_owner : null;

			$this->lock_process();

			// Another worker may have finished the queue between the caller's check and the lock.
			if ( $this->is_queue_empty() ) {
				$this->unlock_process();

				return $this->maybe_wp_die();
			}

			do {
				// Running past a timed-out holder: take the named lock once that holder lets go,
				// so a worker that starts later cannot join this one.
				if ( $this->db_lock_timed_out ) {
					if ( true === $this->acquire_db_lock() ) {
						$this->db_lock_timed_out       = false;
						$this->db_lock_timed_out_owner = null;
					} elseif ( ! in_array( $this->get_db_lock_owner(), array( null, $this->db_lock_timed_out_owner ), true ) ) {
						// Another worker took the named lock after the timed-out holder let go. The queue,
						// its next batch and the lock timestamp are that worker's now: leave them to it.
						$this->db_lock_timed_out       = false;
						$this->db_lock_timed_out_owner = null;
						$this->lock_refreshed_at       = 0;

						return $this->maybe_wp_die();
					}
				}

				// Keep the lock fresh while this worker is alive, e.g. when the time limit is filtered above the lock time.
				$this->refresh_lock();

				$batch = $this->get_batch();

				/**
				 * Filter to use before start process.
				 *
				 * @since BuddyBoss 2.5.60
				 *
				 * @param object $batch Batch object.
				 */
				$log_batch = apply_filters( 'bb_bg_process_start', $batch );

				do_action( $this->identifier . '_batch_process', $batch );

				$key_id = $batch->key;

				$task = $this->task( $batch->data );

				// A long task can cost the worker its named lock, or take so long that another worker
				// ran past it. Then leave the batch and the lock timestamp to that worker.
				if ( ! $this->confirm_db_lock() || $this->is_lock_timestamp_taken() ) {
					$this->leave_queue();

					/** This action is documented in src/bp-core/classes/class-bb-background-process.php */
					do_action( 'bb_bg_process_end', $log_batch );

					return $this->maybe_wp_die();
				}

				if ( false !== $task ) {
					$batch->data = $task;
				} else {
					unset( $batch );
				}

				// Keep the batch up to date while processing it.
				if ( ! empty( $batch->data ) ) {
					$this->update( $key_id, $batch->data );
				}

				// Delete current batch if fully processed.
				if ( empty( $batch->data ) ) {
					$this->delete( $key_id );
				}

				/**
				 * Action to use after end the process.
				 *
				 * @since BuddyBoss 2.5.60
				 *
				 * @param object $batch Batch object.
				 */
				do_action( 'bb_bg_process_end', $log_batch );

			} while ( ! $this->time_exceeded() && ! $this->memory_exceeded() && ! $this->is_queue_empty() && ! $this->is_paused() && ! $this->is_cancelled() );

			$this->unlock_process();

			// Start next batch or complete process.
			if ( ! $this->is_queue_empty() ) {
				$this->dispatch();
			} else {
				$this->complete();
			}

			return $this->maybe_wp_die();
		}

		/**
		 * Is the background process currently running?
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss [BBVERSION] A lock older than the queue lock time is kept while the worker that
		 *                              wrote it still holds the queue's MySQL named lock, so a task that runs
		 *                              longer than the lock time no longer lets a second worker start,
		 *                              until the named-lock timeout passes. Return true when this instance is
		 *                              the running worker, e.g. when a task calls dispatch() on the queue that
		 *                              runs it, so the worker does not release its own lock state as stale.
		 *                              Read the stored timestamp before releasing a stale one, so a timestamp
		 *                              another worker wrote after this request cached the old one is kept, and
		 *                              release it only while it still holds the value read.
		 *
		 * @return bool
		 */
		public function is_processing() {
			if ( ! empty( $this->lock_refreshed_at ) ) {
				// This instance is the running worker. After the task, confirm_db_lock() decides
				// whether it still owns the queue; its lock state must stay as it is until then.
				return true;
			}

			$running = false;
			$lock_timestamp = $this->get_lock_timestamp();
			if ( $lock_timestamp ) {

				$lock_age = microtime( true ) - $lock_timestamp;
				if ( $lock_age > $this->get_lock_duration() ) {
					if ( $this->is_db_lock_in_use() ) {
						// The worker is still alive (its database connection holds the lock), only its task is slow.
						// Past the timeout stop waiting for it; the timestamp stays so handle() can tell.
						$running = ( $lock_age <= $this->get_db_lock_timeout() );
					} else {
						// This request may have cached the timestamp before another worker wrote a new one
						// (one that runs past a timed-out holder holds no named lock yet): check the stored one.
						$stored_timestamps = $this->get_stored_lock_timestamps();
						$stored            = $this->get_newest_lock_timestamp( $stored_timestamps );
						if ( $stored && microtime( true ) - (float) $stored <= $this->get_lock_duration() ) {
							$running = true;
						} else {
							// The worker died or ran on a server without named locks: release the stale lock,
							// only as long as it still holds the values read here.
							$this->stale_lock_timestamps = $stored_timestamps;
							$this->unlock_process();
						}
					}
				} else {
					$running = true;
				}
			}

			return $running;
		}

		/**
		 * Get the number of seconds after which a queue lock that has not been refreshed counts as stale.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int|float
		 */
		protected function get_lock_duration() {
			$lock_duration = ( property_exists( $this, 'queue_lock_time' ) ) ? $this->queue_lock_time : 60; // 1 minute

			return apply_filters( $this->identifier . '_queue_lock_time', $lock_duration );
		}

		/**
		 * Get how long a worker holding the named lock may go without refreshing the lock timestamp.
		 *
		 * A live worker refreshes the timestamp between tasks. A connection can keep the named lock
		 * for hours after its worker stopped making progress (a web server that died without closing
		 * the connection, a worker hung inside one call), so past this time the queue stops waiting
		 * for the holder and runs with the timestamp lock alone, as it did before the named lock.
		 * With persistent database connections (a "p:" prefix in DB_HOST) the named lock of a worker
		 * that died stays on the pooled connection, so the queue waits out this timeout.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int|float Seconds.
		 */
		protected function get_db_lock_timeout() {
			$lock_duration = $this->get_lock_duration();

			/**
			 * Filters how long a worker that holds the queue's named lock may go without refreshing
			 * the lock timestamp before another worker may run the queue.
			 *
			 * A value at or below the queue lock time ({identifier}_queue_lock_time) defeats the named
			 * lock: a worker inside a task longer than the lock time no longer keeps the queue. A single
			 * task that runs longer than the timeout may be started again by another worker.
			 *
			 * @since BuddyBoss [BBVERSION]
			 *
			 * @param int|float $timeout       Seconds. Default 10 times the queue lock time, at least 600.
			 * @param int|float $lock_duration Queue lock time in seconds.
			 */
			return apply_filters( $this->identifier . '_db_lock_timeout', max( 600, 10 * $lock_duration ), $lock_duration );
		}

		/**
		 * Has the worker holding the named lock gone without refreshing the lock timestamp past the timeout?
		 *
		 * A named lock held while no timestamp is stored starts the clock here, so a holder that
		 * never writes one times out like any other. After starting the clock the named lock is tried
		 * once more: a worker that lost GET_LOCK to a worker that has finished since then runs the
		 * queue, instead of leaving a timestamp that no worker refreshes.
		 *
		 * The timestamp is read from the database, not from the request's option cache: a worker whose
		 * request loaded the old holder's timestamp before a new worker took the named lock would
		 * otherwise take the new worker for the timed-out holder and run next to it.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool True when the holder timed out, or when this worker took the named lock after the
		 *              holder let go of it (check $this->db_lock_held). False when the holder is still live.
		 */
		protected function is_db_lock_holder_timed_out() {
			$lock_timestamp = $this->get_lock_timestamp( true );
			if ( ! $lock_timestamp ) {
				update_site_option( $this->identifier . '_process_lock', microtime( true ) );

				// The holder may have finished after this worker's GET_LOCK failed: it lets go of the
				// named lock, then deletes its timestamp. The timestamp written above would then block
				// that worker's own dispatch, so take the lock now if it is free and run as its holder.
				// A holder that still has the lock deletes the timestamp written above when it unlocks.
				return true === $this->acquire_db_lock();
			}

			return microtime( true ) - $lock_timestamp > $this->get_db_lock_timeout();
		}

		/**
		 * Get the queue lock timestamp.
		 *
		 * The cached read is what get_site_option() returns: on a single site the option, which
		 * update_site_option() stores with autoload off, so it is cached under its own name in the
		 * 'options' group after the first read in a request (for example by is_processing()), not in
		 * alloptions; on multisite the network option. Both stay in the object cache for the rest of
		 * the request.
		 * A fresh read skips that cache (and the pre_site_option filters) and asks the primary
		 * database, for decisions that must see a timestamp another worker wrote after this request
		 * loaded its options. On multisite it returns the newest of the stored rows (see
		 * get_stored_lock_timestamps()).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param bool $fresh Optional. Read the stored value from the database. Default false.
		 *
		 * @return string|false The timestamp, or false when none is stored.
		 */
		protected function get_lock_timestamp( $fresh = false ) {
			$key = $this->identifier . '_process_lock';

			if ( ! $fresh ) {
				return get_site_option( $key );
			}

			return $this->get_newest_lock_timestamp( $this->get_stored_lock_timestamps() );
		}

		/**
		 * Read every stored queue lock timestamp from the primary database, past the option cache.
		 *
		 * On a single site the option name is unique, so there is at most one. The network option
		 * table has no unique key: two workers that add the timestamp at the same moment (the holder,
		 * and one that lost GET_LOCK and starts the clock) can store two rows.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string[] Stored values, as stored. Empty when none is stored.
		 */
		protected function get_stored_lock_timestamps() {
			global $wpdb;

			$key = $this->identifier . '_process_lock';

			if ( is_multisite() ) {
				$sql = $wpdb->prepare( "SELECT GROUP_CONCAT( meta_value SEPARATOR ' ' ) FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d", $key, get_current_network_id() );
			} else {
				$sql = $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $key );
			}

			$stored = $this->db_lock_query( $sql );
			if ( null === $stored || '' === $stored ) {
				return array();
			}

			return is_multisite() ? explode( ' ', $stored ) : array( $stored );
		}

		/**
		 * Get the newest of the given stored lock timestamps.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string[] $timestamps Stored values.
		 *
		 * @return string|false The newest value, as stored, or false when there is none.
		 */
		protected function get_newest_lock_timestamp( $timestamps ) {
			$newest = false;
			foreach ( (array) $timestamps as $timestamp ) {
				$timestamp = maybe_unserialize( $timestamp );
				if ( '' !== (string) $timestamp && ( false === $newest || (float) $timestamp > (float) $newest ) ) {
					$newest = $timestamp;
				}
			}

			return $newest;
		}

		/**
		 * Get the MySQL named lock that marks a live worker of this queue.
		 *
		 * Named locks are server-wide and anyone connected to the server can take one, so the name
		 * includes the database, table prefix and network besides the queue identifier, plus a
		 * secret of this install. It is hashed to stay within MySQL's 64-character limit.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string
		 */
		protected function get_db_lock_name() {
			global $wpdb;

			// Database drop-ins such as HyperDB and LudicrousDB leave $wpdb->dbname empty.
			$dbname = ! empty( $wpdb->dbname ) ? $wpdb->dbname : ( defined( 'DB_NAME' ) ? DB_NAME : '' );
			$secret = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : '';

			return 'bb_bg_' . md5( $dbname . '|' . $wpdb->base_prefix . '|' . get_current_network_id() . '|' . $this->identifier . '|' . $secret );
		}

		/**
		 * Should the queue use a MySQL named lock to detect a live worker?
		 *
		 * Named locks belong to one database server. On a multi-primary cluster (Galera) or behind a
		 * proxy that sends one request's queries to different servers (ProxySQL and similar), a lock
		 * only keeps out workers whose queries reach the same server, and the timestamp lock does the rest.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		protected function use_db_lock() {
			/**
			 * Filters whether the background queue uses a MySQL named lock (GET_LOCK) next to its
			 * timestamp lock. Without it, a task longer than the queue lock time can run twice.
			 *
			 * @since BuddyBoss [BBVERSION]
			 *
			 * @param bool $use_db_lock Whether to use the named lock. Default true.
			 */
			return (bool) apply_filters( $this->identifier . '_use_db_lock', true );
		}

		/**
		 * Run a named-lock query on the primary database and return its single value.
		 *
		 * Named locks only work when every lock query uses the same connection. Database drop-ins
		 * that split reads and writes (HyperDB, LudicrousDB) send SELECT queries to a replica, so
		 * reads are sent to the primary for this one query and the earlier setting is put back.
		 * LudicrousDB 5.2+ names the flag send_reads_to_primaries and keeps srtm only as an alias
		 * that isset() does not see, so the declared property is used.
		 * Errors are suppressed: a server without named locks returns null.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $sql Prepared GET_LOCK, RELEASE_LOCK or IS_USED_LOCK query, or the fresh read of
		 *                    the lock timestamp in get_lock_timestamp().
		 *
		 * @return string|null The query result, or null on error.
		 */
		protected function db_lock_query( $sql ) {
			global $wpdb;

			$primary_flag = '';
			if ( property_exists( $wpdb, 'send_reads_to_primaries' ) ) {
				$primary_flag = 'send_reads_to_primaries';
			} elseif ( property_exists( $wpdb, 'srtm' ) ) {
				$primary_flag = 'srtm';
			}

			if ( $primary_flag ) {
				$previous            = $wpdb->$primary_flag;
				$wpdb->$primary_flag = true;
			}

			$suppress = $wpdb->suppress_errors();
			$result   = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->suppress_errors( $suppress );

			if ( $primary_flag ) {
				$wpdb->$primary_flag = $previous;
			}

			return $result;
		}

		/**
		 * Take the queue's MySQL named lock for this worker.
		 *
		 * The lock belongs to this request's database connection: MySQL frees it when the request
		 * ends or dies, so it marks a live worker without depending on how long a task runs.
		 *
		 * Before MySQL 5.7.5 and MariaDB 10.0.2 a connection holds one named lock at a time: a GET_LOCK()
		 * on another name in the same request (in a task, for example) releases this one. The worker then
		 * finds the lock lost after the task (confirm_db_lock()), as when its connection drops.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool|null True when taken, false when another live worker holds it,
		 *                   null when named locks are disabled or not supported (timestamp lock only).
		 */
		protected function acquire_db_lock() {
			global $wpdb;

			if ( $this->db_lock_held ) {
				return true;
			}

			if ( ! $this->use_db_lock() ) {
				return null;
			}

			$result = $this->db_lock_query( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', $this->get_db_lock_name() ) );

			if ( null === $result ) {
				return null;
			}

			$this->db_lock_held = ( 1 === (int) $result );
			if ( $this->db_lock_held ) {
				$this->db_lock_checked_at = microtime( true );
			}

			return $this->db_lock_held;
		}

		/**
		 * Release the queue's MySQL named lock if this worker holds it.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		protected function release_db_lock() {
			global $wpdb;

			if ( ! $this->db_lock_held ) {
				return;
			}

			$this->db_lock_query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $this->get_db_lock_name() ) );

			$this->db_lock_held       = false;
			$this->db_lock_checked_at = 0;
		}

		/**
		 * Does this worker still hold the queue's MySQL named lock?
		 *
		 * MySQL frees the lock when the connection idles past wait_timeout or a proxy or failover
		 * drops it, and wpdb reconnects without telling. The lock is checked at most once per third
		 * of the lock time, so only a worker that ran a long task pays a query. A lost lock that no
		 * other worker took is taken again.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool False when another worker holds the lock now, true otherwise.
		 */
		protected function confirm_db_lock() {
			global $wpdb;

			if ( ! $this->db_lock_held ) {
				return true;
			}

			$now = microtime( true );
			if ( $now - $this->db_lock_checked_at < max( 1, $this->get_lock_duration() / 3 ) ) {
				return true;
			}

			$this->db_lock_checked_at = $now;

			$name = $this->get_db_lock_name();
			$held = $this->db_lock_query( $wpdb->prepare( 'SELECT COALESCE( IS_USED_LOCK( %s ) = CONNECTION_ID(), 0 )', $name ) );
			if ( null === $held || 1 === (int) $held ) {
				// Still held by this connection, or the server cannot tell.
				return true;
			}

			$taken = $this->db_lock_query( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', $name ) );
			if ( null === $taken || 1 === (int) $taken ) {
				return true;
			}

			// Another worker owns the queue now; forget this worker's locks without touching them.
			$this->db_lock_held       = false;
			$this->db_lock_checked_at = 0;
			$this->lock_refreshed_at  = 0;

			return false;
		}

		/**
		 * Is the queue's MySQL named lock held by a live worker?
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool False when the lock is free, named locks are disabled or not supported.
		 */
		protected function is_db_lock_in_use() {
			return null !== $this->get_db_lock_owner();
		}

		/**
		 * Get the MySQL connection ID that holds the queue's named lock.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string|null Connection ID, or null when the lock is free, named locks are disabled or not supported.
		 */
		protected function get_db_lock_owner() {
			global $wpdb;

			if ( ! $this->use_db_lock() ) {
				return null;
			}

			$owner = $this->db_lock_query( $wpdb->prepare( 'SELECT IS_USED_LOCK( %s )', $this->get_db_lock_name() ) );

			return empty( $owner ) ? null : (string) $owner;
		}

		/**
		 * Refresh the queue lock timestamp of the running worker without resetting its start time.
		 *
		 * Writes at most once per third of the lock time, so a worker that runs within the default
		 * time limit adds no write.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool True when the timestamp was written.
		 */
		protected function refresh_lock() {
			if ( empty( $this->lock_refreshed_at ) ) {
				// This instance does not hold the lock.
				return false;
			}

			$now = microtime( true );
			if ( $now - $this->lock_refreshed_at < max( 1, $this->get_lock_duration() / 3 ) ) {
				return false;
			}

			$this->lock_refreshed_at = $now;
			$this->write_lock_timestamp( $now );

			return true;
		}

		/**
		 * Write this worker's queue lock timestamp, adding the row again when it is gone.
		 *
		 * When this request's option cache has the timestamp, update_site_option() updates the row. If
		 * another request deleted the row since, that update changes nothing and the queue is left with
		 * no timestamp while this worker runs. Then the cached value is dropped and the row is added.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param float $timestamp Timestamp to store.
		 */
		protected function write_lock_timestamp( $timestamp ) {
			$key = $this->identifier . '_process_lock';

			if ( ! update_site_option( $key, $timestamp ) ) {
				$this->forget_cached_lock_timestamp();
				update_site_option( $key, $timestamp );
			}
		}

		/**
		 * Delete the queue lock timestamp only while it still holds a value read before.
		 *
		 * Another worker may take the named lock and write its own timestamp between the moment this
		 * request read the values and the delete; that timestamp must stay. On multisite every row read
		 * is deleted, so a second row two workers added at the same moment does not stay behind. The
		 * conditional DELETE is a write, so read/write splitting drop-ins (HyperDB, LudicrousDB) send it
		 * to the primary. It fires the delete_site_option actions, not the single-site delete_option ones.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string|float|array $timestamp The stored value, or values, read before, as stored.
		 *
		 * @return bool True when the timestamp was deleted.
		 */
		protected function delete_lock_timestamp( $timestamp ) {
			global $wpdb;

			$key = $this->identifier . '_process_lock';

			$values = array_map( 'strval', (array) $timestamp );
			if ( empty( $values ) ) {
				$this->forget_cached_lock_timestamp();

				return false;
			}
			$in = implode( ', ', array_fill( 0, count( $values ), '%s' ) );

			if ( is_multisite() ) {
				$sql = $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d AND meta_value IN ( {$in} )", array_merge( array( $key, get_current_network_id() ), $values ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} else {
				$sql = $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value IN ( {$in} )", array_merge( array( $key ), $values ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}

			$deleted = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

			$this->forget_cached_lock_timestamp();

			if ( ! $deleted ) {
				return false;
			}

			/** This action is documented in wp-includes/option.php */
			do_action( "delete_site_option_{$key}", $key, get_current_network_id() );

			/** This action is documented in wp-includes/option.php */
			do_action( 'delete_site_option', $key, get_current_network_id() );

			return true;
		}

		/**
		 * Drop the queue lock timestamp from this request's option cache.
		 *
		 * On a single site the option is cached under its own name. It is also removed from alloptions
		 * in case other code stored the row with autoload on; update_site_option() never does.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		protected function forget_cached_lock_timestamp() {
			$key = $this->identifier . '_process_lock';

			if ( is_multisite() ) {
				wp_cache_delete( get_current_network_id() . ':' . $key, 'site-options' );

				return;
			}

			wp_cache_delete( $key, 'options' );

			// Force the persistent cache copy, as delete_option() does, so a stale request copy is not written back.
			$alloptions = wp_load_alloptions( true );
			if ( isset( $alloptions[ $key ] ) ) {
				unset( $alloptions[ $key ] );
				wp_cache_set( 'alloptions', $alloptions, 'options' );
			}
		}

		/**
		 * Has another worker written the queue lock timestamp since this worker last wrote it?
		 *
		 * Other workers write the timestamp only once this worker's has gone stale: one that ran past
		 * this worker after the named-lock timeout (or the lock time, without named locks), or one
		 * that took the named lock this worker lost. So the stored value is read only when this worker
		 * went longer than the lock time without refreshing it, which costs no query in a normal run.
		 *
		 * A worker that fails GET_LOCK while no timestamp is stored writes one to start the clock
		 * (is_db_lock_holder_timed_out()); it does not mean the other worker runs. Such a write can
		 * land just after this worker's own, when both started at the same moment, and it can only
		 * replace a timestamp that is gone: workers delete a timestamp only while it still holds the
		 * value they read (delete_lock_timestamp()), and a holder writes its row back when it is
		 * missing (write_lock_timestamp()). While this worker holds
		 * the named lock, another worker only runs past it after finding its timestamp older than the
		 * lock time (past the named-lock timeout where both share the lock, past the lock time where
		 * named locks are per database server, as on Galera or behind ProxySQL), so only a stored value
		 * more than the lock time newer than this worker's counts as taken.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string|false|null $stored Optional. The stored timestamp, already read fresh. Default null: read it here.
		 *
		 * @return bool True when the stored timestamp is another worker's.
		 */
		protected function is_lock_timestamp_taken( $stored = null ) {
			if ( empty( $this->lock_refreshed_at ) || microtime( true ) - $this->lock_refreshed_at <= $this->get_lock_duration() ) {
				return false;
			}

			if ( null === $stored ) {
				$stored = $this->get_lock_timestamp( true );
			}
			if ( empty( $stored ) ) {
				return false;
			}

			// The option stores the float as a string; compare it the same way, or within rounding.
			if ( (string) $stored === (string) $this->lock_refreshed_at || abs( (float) $stored - $this->lock_refreshed_at ) < 0.001 ) {
				return false;
			}

			if ( $this->db_lock_held ) {
				// Only a worker that found this worker's timestamp older than the lock time runs next to the holder.
				return (float) $stored - $this->lock_refreshed_at > $this->get_lock_duration();
			}

			return true;
		}

		/**
		 * Stop as a worker of the queue without touching its batches or its lock timestamp.
		 *
		 * For a worker whose queue another worker runs now: lets go of the named lock (if this worker
		 * still has it) so that worker can take it, and forgets this worker's lock state.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		protected function leave_queue() {
			$this->release_db_lock();

			$this->db_lock_timed_out       = false;
			$this->db_lock_timed_out_owner = null;
			$this->lock_refreshed_at       = 0;
		}

		/**
		 * Is queue empty?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		protected function is_queue_empty() {
			return empty( $this->get_batch() );
		}

		/**
		 * Clear scheduled cron healthcheck event.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function clear_scheduled_event() {
			$timestamp = wp_next_scheduled( $this->cron_hook_identifier );

			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $this->cron_hook_identifier );
			}
		}

		/**
		 * Schedule the cron healthcheck event.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function schedule_event() {
			if ( ! wp_next_scheduled( $this->cron_hook_identifier ) ) {
				wp_schedule_event( time(), $this->cron_interval_identifier, $this->cron_hook_identifier );
			}
		}

		/**
		 * Push to the queue.
		 *
		 * Note, save must be called in order to persist queued items to a batch for processing.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param mixed $data Data.
		 *
		 * @return $this
		 */
		public function push_to_queue( $data ) {
			$data_array = wp_parse_args(
				$data,
				array(
					'callback'          => '',
					'type'              => '',
					'group'             => '',
					'data_id'           => '',
					'secondary_data_id' => '',
					'args'              => array(),
					'priority'          => 10,
					'blog_id'           => get_current_blog_id(),
					'date_created'      => bp_core_current_time(),
				)
			);

			$this->data[] = $data_array;

			return $this;
		}

		/**
		 * Set data used during the request.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param array $data Data.
		 *
		 * @return $this
		 */
		public function data( $data ) {
			$data_array = wp_parse_args(
				$data,
				array(
					'callback'          => '',
					'type'              => '',
					'group'             => '',
					'data_id'           => '',
					'secondary_data_id' => '',
					'args'              => array(),
					'priority'          => 10,
					'blog_id'           => get_current_blog_id(),
					'date_created'      => bp_core_current_time(),
				)
			);

			$this->data = $data_array;

			return $this;
		}

		/**
		 * Save the queued items for future processing.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return $this
		 */
		public function save() {
			global $wpdb;

			if ( ! empty( $this->data ) && array_key_exists( 'callback', $this->data ) ) {
				$args_data = array(
					'callback' => $this->data['callback'],
					'args'     => (array) $this->data['args'],
				);

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					self::$table_name,
					array(
						'type'              => $this->data['type'],
						'group'             => $this->data['group'],
						'data_id'           => $this->data['data_id'],
						'secondary_data_id' => $this->data['secondary_data_id'],
						'data'              => maybe_serialize( $args_data ),
						'priority'          => (int) $this->data['priority'],
						'blog_id'           => (int) $this->data['blog_id'],
						'date_created'      => $this->data['date_created'],
					)
				);
			} elseif ( ! empty( $this->data ) ) {
				$key_check = array_column( $this->data, 'callback' );
				if ( ! empty( $key_check ) ) {
					foreach ( $this->data as $data ) {
						$args_data = array(
							'callback' => $data['callback'],
							'args'     => (array) $data['args'],
						);

						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
						$wpdb->insert(
							self::$table_name,
							array(
								'type'              => $data['type'],
								'group'             => $data['group'],
								'data_id'           => $data['data_id'],
								'secondary_data_id' => $data['secondary_data_id'],
								'data'              => maybe_serialize( $args_data ),
								'priority'          => (int) $data['priority'],
								'blog_id'           => (int) $data['blog_id'],
								'date_created'      => $data['date_created'],
							)
						);
					}
				}
			}

			// Clean out data so that new data isn't prepended with closed session's data.
			$this->data = array();

			return $this;
		}

		/**
		 * Get the status key.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return string
		 */
		protected function get_status_key() {
			return $this->identifier . '_status';
		}


		/**
		 * Update a batch's queued items.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param string $key  Key.
		 * @param array  $data Data.
		 *
		 * @return $this
		 */
		public function update( $key, $data ) {
			if ( ! empty( $data ) ) {
				global $wpdb;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->update(
					self::$table_name,
					array(
						'data' => maybe_serialize( $data ),
					),
					array(
						'id' => (int) $key,
					)
				);
			}

			return $this;
		}

		/**
		 * Delete a batch of queued items.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param string $key Key.
		 *
		 * @return $this
		 */
		public function delete( $key ) {
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->delete(
				self::$table_name,
				array(
					'id' => (int) $key,
				)
			);

			return $this;
		}

		/**
		 * Delete entire job queue.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function delete_all() {
			$batches = $this->get_batches();

			foreach ( $batches as $batch ) {
				$this->delete( $batch->key );
			}

			delete_site_option( $this->get_status_key() );

			$this->cancelled();
		}

		/**
		 * Cancel job on next batch.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function cancel() {
			update_site_option( $this->get_status_key(), self::STATUS_CANCELLED );

			// Just in case the job was paused at the time.
			$this->dispatch();
		}

		/**
		 * Has the process been cancelled?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		public function is_cancelled() {
			$status = get_site_option( $this->get_status_key(), 0 );

			if ( absint( $status ) === self::STATUS_CANCELLED ) {
				return true;
			}

			return false;
		}


		/**
		 * Called when background process has been cancelled.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function cancelled() {
			do_action( $this->identifier . '_cancelled' );
		}

		/**
		 * Pause job on next batch.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function pause() {
			update_site_option( $this->get_status_key(), self::STATUS_PAUSED );
		}

		/**
		 * Is the job paused?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		public function is_paused() {
			$status = get_site_option( $this->get_status_key(), 0 );

			if ( absint( $status ) === self::STATUS_PAUSED ) {
				return true;
			}

			return false;
		}

		/**
		 * Called when background process has been paused.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function paused() {
			do_action( $this->identifier . '_paused' );
		}

		/**
		 * Resume job.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function resume() {
			delete_site_option( $this->get_status_key() );

			$this->schedule_event();
			$this->dispatch();
			$this->resumed();
		}

		/**
		 * Called when background process has been resumed.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function resumed() {
			do_action( $this->identifier . '_resumed' );
		}

		/**
		 * Is queued?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		public function is_queued() {
			return ! $this->is_queue_empty();
		}

		/**
		 * Is the tool currently active, e.g. starting, working, paused or cleaning up?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		public function is_active() {
			return $this->is_queued() || $this->is_processing() || $this->is_paused() || $this->is_cancelled();
		}

		/**
		 * Lock process.
		 *
		 * Lock the process so that multiple instances can't run simultaneously.
		 * Override if applicable, but the duration should be greater than that
		 * defined in the time_exceeded() method.
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss [BBVERSION] Also mark this instance as the running worker for refresh_lock() and is_processing(),
		 *                              and add the timestamp row again when another request deleted it.
		 */
		protected function lock_process() {
			$this->start_time        = time(); // Set start time of current process.
			$this->lock_refreshed_at = microtime( true );

			$this->write_lock_timestamp( $this->lock_refreshed_at );
		}

		/**
		 * Unlock process.
		 *
		 * Unlock the process so that other instances can spawn.
		 *
		 * Subclasses that override this method must call parent::unlock_process(): it also releases the
		 * worker's MySQL named lock, which otherwise stays held until the request ends and keeps other
		 * workers out of the queue until then.
		 *
		 * @since BuddyBoss 2.5.20
		 * @since BuddyBoss [BBVERSION] Also release this worker's MySQL named lock, before the timestamp, so a worker
		 *                              that starts in between finds both free instead of leaving a timestamp that
		 *                              blocks the next dispatch. Keep the timestamp past the timeout while a timed-out
		 *                              holder still has the named lock. Leave the timestamp alone when another worker
		 *                              wrote it: one that took the named lock after a timed-out holder let go, or one
		 *                              that ran past this worker during a task longer than the timeout. Delete the
		 *                              timestamp only while it still holds the value read before the named lock was
		 *                              released, so a worker that takes the lock in between keeps its timestamp.
		 *
		 * @return object $this
		 */
		protected function unlock_process() {
			if ( ! empty( $this->lock_refreshed_at ) ) {
				// The running worker: read the timestamp while it still holds the named lock.
				$stored_timestamps = $this->get_stored_lock_timestamps();
			} else {
				// is_processing() releasing a stale lock passes the values it read; any other caller forces the unlock.
				$stored_timestamps = $this->stale_lock_timestamps;
			}
			$this->stale_lock_timestamps = null;

			$stored = ( null === $stored_timestamps ) ? null : $this->get_newest_lock_timestamp( $stored_timestamps );

			// Another worker ran past this one during a task longer than the timeout: the timestamp is that worker's.
			$timestamp_taken = ( null !== $stored ) && $this->is_lock_timestamp_taken( $stored );

			// Named lock first: a worker that starts once the timestamp is gone must be able to take it.
			$this->release_db_lock();

			if ( ! $timestamp_taken ) {
				$db_lock_owner = $this->db_lock_timed_out ? $this->get_db_lock_owner() : null;

				if ( null === $db_lock_owner ) {
					if ( null === $stored ) {
						delete_site_option( $this->identifier . '_process_lock' );
					} else {
						// With no value read this only drops the cached one, so later checks do not pay for it again.
						$this->delete_lock_timestamp( $stored_timestamps );
					}
				} elseif ( $db_lock_owner === $this->db_lock_timed_out_owner ) {
					// The timed-out holder still has the named lock: keep the timestamp past the timeout,
					// so the next worker does not wait for that holder again.
					update_site_option( $this->identifier . '_process_lock', microtime( true ) - $this->get_db_lock_timeout() - 1 );
				}
				// Otherwise another worker took the named lock after the timed-out holder let go:
				// the timestamp is that worker's.
			}

			$this->db_lock_timed_out       = false;
			$this->db_lock_timed_out_owner = null;
			$this->lock_refreshed_at       = 0;

			return $this;
		}

		/**
		 * Complete processing.
		 *
		 * Override if applicable, but ensure that the below actions are
		 * performed, or, call parent::complete().
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function complete() {
			delete_site_option( $this->get_status_key() );

			// Remove the cron healthcheck job from the cron schedule.
			$this->clear_scheduled_event();

			$this->completed();
		}

		/**
		 * Called when background process has completed.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		protected function completed() {
			// phpcs:ignore
			bb_error_log( 'Data update completed' );
			do_action( $this->identifier . '_completed' );
		}


		/**
		 * Get batch.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return stdClass Return the first batch of queued items.
		 */
		protected function get_batch() {
			return array_reduce(
				$this->get_batches( 1 ),
				function ( $carry, $batch ) {
					return $batch;
				},
				array()
			);
		}

		/**
		 * Get batches.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param int $limit Number of batches to return, defaults to all.
		 *
		 * @return array of stdClass
		 */
		public function get_batches( $limit = 0 ) {
			global $wpdb;

			if ( empty( $limit ) || ! is_int( $limit ) ) {
				$limit = 0;
			}

			$table                = self::$table_name;
			$blog_id              = get_current_blog_id();
			$id                   = 'id';
			$group                = 'group';
			$type                 = 'type';
			$value_item           = 'data_id';
			$value_secondary_item = 'secondary_data_id';
			$value_column         = 'data';
			$priority             = 'priority';
			$db_blog_id           = 'blog_id';

			$sql = '
			SELECT *
			FROM ' . $table . '
			WHERE blog_id = %d and `group` != %s
			ORDER BY priority, id ASC
			';

			$args[] = $blog_id;
			$args[] = 'bb_pro_migrate_reactions';

			if ( ! empty( $limit ) ) {
				$sql .= ' LIMIT %d';

				$args[] = $limit;
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$items = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

			$batches = array();

			if ( ! empty( $items ) ) {
				$batches = array_map(
					function ( $item ) use ( $id, $group, $type, $value_item, $value_secondary_item, $value_column, $priority, $db_blog_id ) {
						$batch               = new stdClass();
						$batch->key          = $item->{$id};
						$batch->group        = $item->{$group};
						$batch->type         = $item->{$type};
						$batch->item_id      = $item->{$value_item};
						$batch->secondary_id = $item->{$value_secondary_item};
						$batch->data         = maybe_unserialize( $item->{$value_column} );
						$batch->priority     = $item->{$priority};
						$batch->blog_id      = $item->{$db_blog_id};

						return $batch;
					},
					$items
				);
			}

			return $batches;
		}

		/**
		 * Memory exceeded?
		 *
		 * Ensures the batch process never exceeds 90%
		 * of the maximum WordPress memory.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		protected function memory_exceeded() {
			$memory_limit   = $this->get_memory_limit() * 0.9; // 90% of max memory
			$current_memory = memory_get_usage( true );
			$return         = false;

			if ( $current_memory >= $memory_limit ) {
				$return = true;
			}

			return apply_filters( $this->identifier . '_memory_exceeded', $return );
		}

		/**
		 * Get memory limit in bytes.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return int
		 */
		protected function get_memory_limit() {
			if ( function_exists( 'ini_get' ) ) {
				$memory_limit = ini_get( 'memory_limit' );
			} else {
				// Sensible default.
				$memory_limit = '128M';
			}

			if ( ! $memory_limit || -1 === intval( $memory_limit ) ) {
				// Unlimited, set to 32GB.
				$memory_limit = '32000M';
			}

			return wp_convert_hr_to_bytes( $memory_limit );
		}

		/**
		 * Time limit exceeded?
		 *
		 * Ensures the batch never exceeds a sensible time limit.
		 * A timeout limit of 30s is common on shared hosting.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool
		 */
		protected function time_exceeded() {
			$finish = $this->start_time + apply_filters( $this->identifier . '_default_time_limit', 20 ); // 20 seconds
			$return = false;

			if ( time() >= $finish ) {
				$return = true;
			}

			return apply_filters( $this->identifier . '_time_exceeded', $return );
		}

		/**
		 * Cancel the background process.
		 *
		 * Stop processing queue items, clear cron job and delete batch.
		 *
		 * @since BuddyBoss 2.5.20
		 * @deprecated 1.1.0 Superseded.
		 * @see cancel()
		 */
		public function cancel_process() {
			$this->cancel();
		}

		/**
		 * Task.
		 *
		 * Override this method to perform any actions required on each
		 * queue item. Return the modified item for further processing
		 * in the next pass through. Or, return false to remove the
		 * item from the queue.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param string|array $callback Update callback function.
		 *
		 * @return string|bool
		 */
		abstract protected function task( $callback );

		/**
		 * Kill process.
		 *
		 * Stop processing queue items, clear cronjob and delete all batches.
		 *
		 * @since BuddyBoss 2.5.20
		 */
		public function kill_process() {
			if ( ! $this->is_queue_empty() ) {
				$this->delete_all_batches();
				wp_clear_scheduled_hook( $this->cron_hook_identifier );
			}
		}

		/**
		 * Delete all batches.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return BB_Background_Process
		 */
		public function delete_all_batches() {
			global $wpdb;

			$table = self::$table_name;

			$wpdb->query( "DELETE FROM {$table} WHERE `group` != 'bb_pro_migrate_reactions'" ); // @codingStandardsIgnoreLine.

			return $this;
		}

		/**
		 * Is the updater running?
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return boolean
		 */
		public function is_updating() {
			return false === $this->is_queue_empty();
		}

		/**
		 * Get total job count by type and group.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param string $type  Job type.
		 * @param string $group Job group.
		 *
		 * @return int
		 */
		public function get_job_count_by_type_group( $type = '', $group = '' ) {
			global $wpdb;

			$table = self::$table_name;

			$result = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT count(DISTINCT id) as total FROM {$table} WHERE `type` = %s AND `group` = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$type,
					$group
				)
			);

			return ! empty( $result->total ) ? $result->total : 0;
		}

		/**
		 * Fetch records.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param array $args  Array to compare with data.
		 *
		 * @return array
		 */
		public function fetch_job_records( $args = array() ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'blog_id'               => get_current_blog_id(),
					'id'                    => '',
					'group'                 => '',
					'data_id'               => '',
					'secondary_data_id'     => '',
					'not_in_id'             => '',
					'not_group'             => '',
					'not_data_id'           => '',
					'not_secondary_data_id' => '',
				)
			);

			$table = self::$table_name;

			$where_conditions = array(
				'blog_id' => "`blog_id` = {$r['blog_id']}"
			);

			if ( ! empty( $r['id'] ) ) {
				$id_in                  = implode( ',', wp_parse_id_list( $r['id'] ) );
				$where_conditions['id'] = "`id` IN ({$id_in})";
			}

			if ( ! empty( $r['not_in_id'] ) ) {
				$id_in                         = implode( ',', wp_parse_id_list( $r['not_in_id'] ) );
				$where_conditions['not_in_id'] = "`id` NOT IN ({$id_in})";
			}

			if ( ! empty( $r['group'] ) ) {
				$where_conditions['group'] = "`group` = '{$r['group']}'";
			}

			if ( ! empty( $r['not_group'] ) ) {
				$where_conditions['not_group'] = "`group` != '{$r['not_group']}'";
			}

			if ( ! empty( $r['data_id'] ) ) {
				$where_conditions['data_id'] = "`data_id` = '{$r['data_id']}'";
			}

			if ( ! empty( $r['not_data_id'] ) ) {
				$where_conditions['not_data_id'] = "`data_id` != '{$r['not_data_id']}'";
			}

			if ( ! empty( $r['secondary_data_id'] ) ) {
				$where_conditions['secondary_data_id'] = "`secondary_data_id` = '{$r['secondary_data_id']}'";
			}

			if ( ! empty( $r['not_secondary_data_id'] ) ) {
				$where_conditions['not_secondary_data_id'] = "`secondary_data_id` != '{$r['not_secondary_data_id']}'";
			}

			// Join the where conditions together.
			$where_sql = 'WHERE ' . join( ' AND ', $where_conditions );

			$sql = "SELECT * FROM {$table} {$where_sql} ORDER BY priority, id ASC";

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results( $sql, ARRAY_A );
		}
	}
}
