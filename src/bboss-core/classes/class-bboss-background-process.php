<?php
/**
 * Abstract BBoss_WP_Background_Process class.
 *
 * Uses https://github.com/A5hleyRich/wp-background-processing to handle DB
 * updates in the background.
 *
 * @package buddyboss/Classes
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BBoss_Background_Process' ) ) {

	if ( ! class_exists( 'BBoss_WP_Async_Request', false ) ) {
		include_once bboss()->plugin_dir . 'bboss-core/libraries/wp-async-request.php';
	}

	if ( ! class_exists( 'BBoss_WP_Background_Process', false ) ) {
		include_once bboss()->plugin_dir . 'bboss-core/libraries/wp-background-process.php';
	}

	/**
	 * BBoss_Background_Process class.
	 */
	abstract class BBoss_Background_Process extends BBoss_WP_Background_Process {

		/**
		 * Take over a queue that the other edition of the plugin left behind.
		 *
		 * The updaters name their queue, cron hook and lock after a prefix: "wp_<blog id>" in the
		 * buddyboss.com edition and "bboss_<blog id>" in the WordPress.org edition. When a site
		 * moves from one edition to the other, batches still waiting under the other name are
		 * moved to this one, so they are processed instead of being left behind.
		 *
		 * The name in use is remembered per updater in one autoloaded option, so the check costs
		 * no query once it has run.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int Number of batches taken over.
		 */
		protected function bb_adopt_queue_from_other_edition() {
			global $wpdb;

			$parts = explode( '_', (string) $this->prefix, 2 );
			if ( 2 !== count( $parts ) || ! in_array( $parts[0], array( 'wp', 'bboss' ), true ) || '' === (string) $this->action ) {
				return 0;
			}

			$names = get_option( 'bb_background_queue_names', array() );
			$names = is_array( $names ) ? $names : array();
			if ( isset( $names[ $this->action ] ) && $names[ $this->action ] === $parts[0] ) {
				return 0;
			}

			$other = ( 'wp' === $parts[0] ? 'bboss' : 'wp' ) . '_' . $parts[1] . '_' . $this->action;

			$table        = $wpdb->options;
			$column       = 'option_name';
			$key_column   = 'option_id';
			$value_column = 'option_value';

			if ( is_multisite() ) {
				$table        = $wpdb->sitemeta;
				$column       = 'meta_key';
				$key_column   = 'meta_id';
				$value_column = 'meta_value';
			}

			$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$column} LIKE %s ORDER BY {$key_column} ASC", $wpdb->esc_like( $other . '_batch_' ) . '%' ) ); // @codingStandardsIgnoreLine.
			$moved = 0;

			foreach ( (array) $rows as $row ) {
				$old_key = $row->$column;
				$new_key = $this->identifier . substr( $old_key, strlen( $other ) );

				update_site_option( $new_key, maybe_unserialize( $row->$value_column ) );
				delete_site_option( $old_key );
				++$moved;
			}

			// A paused or cancelled state moves with the queue.
			$status = get_site_option( $other . '_status', null );
			if ( null !== $status ) {
				if ( $moved && method_exists( $this, 'get_status_key' ) ) {
					update_site_option( $this->get_status_key(), $status );
				}
				delete_site_option( $other . '_status' );
			}

			// The other edition's cron event and lock have nothing left to act on.
			wp_clear_scheduled_hook( $other . '_cron' );
			delete_site_transient( $other . '_process_lock' );

			// The health check starts the queue again under this name.
			if ( $moved && method_exists( $this, 'schedule_event' ) ) {
				$this->schedule_event();
			}

			$names[ $this->action ] = $parts[0];
			update_option( 'bb_background_queue_names', $names, true );

			return $moved;
		}

		/**
		 * Is queue empty.
		 *
		 * @return bool
		 */
		protected function is_queue_empty() {
			global $wpdb;

			$table  = $wpdb->options;
			$column = 'option_name';

			if ( is_multisite() ) {
				$table  = $wpdb->sitemeta;
				$column = 'meta_key';
			}

			$key = $wpdb->esc_like( $this->identifier . '_batch_' ) . '%';

			$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$column} LIKE %s", $key ) ); // @codingStandardsIgnoreLine.

			return ! ( $count > 0 );
		}

		/**
		 * Get batch.
		 *
		 * @return stdClass Return the first batch from the queue.
		 */
		protected function get_batch() {
			global $wpdb;

			$table        = $wpdb->options;
			$column       = 'option_name';
			$key_column   = 'option_id';
			$value_column = 'option_value';

			if ( is_multisite() ) {
				$table        = $wpdb->sitemeta;
				$column       = 'meta_key';
				$key_column   = 'meta_id';
				$value_column = 'meta_value';
			}

			$key = $wpdb->esc_like( $this->identifier . '_batch_' ) . '%';

			$query = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$column} LIKE %s ORDER BY {$key_column} ASC LIMIT 1", $key ) ); // @codingStandardsIgnoreLine.

			$batch       = new stdClass();
			$batch->key  = $query->$column;
			$batch->data = array_filter( (array) maybe_unserialize( $query->$value_column ) );

			return $batch;
		}

		/**
		 * See if the batch limit has been exceeded.
		 *
		 * @return bool
		 */
		protected function batch_limit_exceeded() {
			return $this->time_exceeded() || $this->memory_exceeded();
		}

		/**
		 * Handle.
		 *
		 * Pass each queue item to the task handler, while remaining
		 * within server memory and time limit constraints.
		 */
		protected function handle() {
			$this->lock_process();

			do {

				/**
				 * Filter to use before start process.
				 *
				 * @since BuddyBoss 2.5.60
				 *
				 * @param object $batch Batch object.
				 */
				$batch = apply_filters( 'bb_bp_bg_process_start', $this->get_batch() );

				foreach ( $batch->data as $key => $value ) {
					$task = $this->task( $value );

					if ( false !== $task ) {
						$batch->data[ $key ] = $task;
					} else {
						unset( $batch->data[ $key ] );
					}

					if ( $this->batch_limit_exceeded() ) {
						// Batch limits reached.
						break;
					}
				}

				// Update or delete current batch.
				if ( ! empty( $batch->data ) ) {
					$this->update( $batch->key, $batch->data );
				} else {
					$this->delete( $batch->key );
				}

				/**
				 * Action to use after end the process.
				 *
				 * @since BuddyBoss 2.5.60
				 *
				 * @param object $batch Batch object.
				 */
				do_action( 'bb_bp_bg_process_end', $batch );

			} while ( ! $this->batch_limit_exceeded() && ! $this->is_queue_empty() );

			$this->unlock_process();

			// Start next batch or complete process.
			if ( ! $this->is_queue_empty() ) {
				$this->dispatch();
			} else {
				$this->complete();
			}
		}

		/**
		 * Get memory limit.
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

			if ( ! $memory_limit || - 1 === intval( $memory_limit ) ) {
				// Unlimited, set to 32GB.
				$memory_limit = '32G';
			}

			return wp_convert_hr_to_bytes( $memory_limit );
		}

		/**
		 * Schedule cron healthcheck.
		 *
		 * @param array $schedules Schedules.
		 *
		 * @return array
		 */
		public function schedule_cron_healthcheck( $schedules ) {
			$interval = apply_filters( $this->identifier . '_cron_interval', 5 );

			if ( property_exists( $this, 'cron_interval' ) ) {
				$interval = apply_filters( $this->identifier . '_cron_interval', $this->cron_interval );
			}

			// Adds every 5 minutes to the existing schedules.
			$schedules[ $this->identifier . '_cron_interval' ] = array(
				'interval' => MINUTE_IN_SECONDS * $interval,
				/* translators: %d: interval */
				'display'  => sprintf( __( 'Every %d minutes', 'buddyboss-community-social-network-groups-forums' ), $interval ),
			);

			return $schedules;
		}

		/**
		 * Delete all batches.
		 *
		 * @return WC_Background_Process
		 */
		public function delete_all_batches() {
			global $wpdb;

			$table  = $wpdb->options;
			$column = 'option_name';

			if ( is_multisite() ) {
				$table  = $wpdb->sitemeta;
				$column = 'meta_key';
			}

			$key = $wpdb->esc_like( $this->identifier . '_batch_' ) . '%';

			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE {$column} LIKE %s", $key ) ); // @codingStandardsIgnoreLine.

			return $this;
		}

		/**
		 * Kill process.
		 *
		 * Stop processing queue items, clear cronjob and delete all batches.
		 */
		public function kill_process() {
			if ( ! $this->is_queue_empty() ) {
				$this->delete_all_batches();
				wp_clear_scheduled_hook( $this->cron_hook_identifier );
			}
		}

		/**
		 * Should the process exit with wp_die?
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
	}
}
