<?php
/**
 * Subscription fan-out tests.
 *
 * @package BuddyBoss\Tests
 */

/**
 * Tests for the subscription fan-out: the light single-column fetch in
 * BBoss_Subscriptions::get(), the threshold-routed dispatcher, the keyset
 * background worker, and the chunk claim lifecycle.
 *
 * @group core
 * @group subscriptions
 * @group subscriptions_fanout
 */
class BB_Tests_Subscriptions_Fanout extends BP_UnitTestCase {

	/**
	 * Subscription type registered for these tests.
	 *
	 * @var string
	 */
	protected static $type = 'bbtest_fanout';

	/**
	 * Direct send-callback invocations captured during a test.
	 *
	 * @var array
	 */
	public static $sent = array();

	/**
	 * Monotonic item id source so no two tests share an item_id: the getters'
	 * per-request static memo is keyed by args (incl. item_id) and would
	 * otherwise serve a previous test's rolled-back list.
	 *
	 * @var int
	 */
	protected static $next_item_id = 100000;

	/**
	 * User id the bb_subscriptions_pre_validate helper rejects; 0 rejects nobody.
	 *
	 * @var int
	 */
	protected static $rejected_user_id = 0;

	/**
	 * Set up: register the test type, block outbound HTTP, empty the queue.
	 */
	public function setUp(): void {
		parent::setUp();

		self::$sent             = array();
		self::$rejected_user_id = 0;

		add_filter( 'bb_register_subscriptions_types', array( $this, 'register_test_type' ) );

		// The dispatcher and the worker call $bb_background_updater->dispatch(),
		// which fires a non-blocking loopback request; never let tests hit the network.
		add_filter( 'pre_http_request', array( $this, 'block_http' ) );

		$this->truncate_queue();
	}

	/**
	 * Tear down: empty the queue.
	 */
	public function tearDown(): void {
		$this->truncate_queue();

		parent::tearDown();
	}

	/**
	 * Short-circuit every HTTP request made during a test.
	 *
	 * @return WP_Error
	 */
	public function block_http() {
		return new WP_Error( 'bb_tests_http_blocked', 'HTTP requests are blocked in tests.' );
	}

	/**
	 * Return a fresh, never-reused item id.
	 *
	 * @return int
	 */
	protected function next_item_id() {
		return ++self::$next_item_id;
	}

	/**
	 * Count the callbacks registered on a hook (all priorities).
	 *
	 * @param string $hook Hook name.
	 * @return int
	 */
	protected function count_filter_callbacks( $hook ) {
		global $wp_filter;

		if ( empty( $wp_filter[ $hook ] ) ) {
			return 0;
		}

		$count = 0;
		foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
			$count += count( $callbacks );
		}

		return $count;
	}

	/**
	 * Register a permissive subscription type whose send callback records calls.
	 *
	 * @param array $types Registered types.
	 * @return array
	 */
	public function register_test_type( $types ) {
		$types[ self::$type ] = array(
			'label'              => array(
				'singular' => 'Fanout Test',
				'plural'   => 'Fanout Tests',
			),
			'subscription_type'  => self::$type,
			'items_callback'     => '__return_empty_array',
			'send_callback'      => array( __CLASS__, 'record_send' ),
			'validate_callback'  => '__return_true',
			'notification_type'  => 'bb_test_fanout_note',
			'notification_group' => 'core',
		);

		return $types;
	}

	/**
	 * Send callback: records the chunk it was invoked with.
	 *
	 * @param array $args Send arguments.
	 * @return false
	 */
	public static function record_send( $args ) {
		self::$sent[] = $args;

		return false;
	}

	/**
	 * Empty the background job queue table.
	 */
	protected function truncate_queue() {
		global $wpdb, $bboss_bb_background_updater;

		$this->assertNotEmpty( $bboss_bb_background_updater, 'The background updater must be initialised for these tests.' );

		$table = $bboss_bb_background_updater::$table_name;
		$wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore
	}

	/**
	 * Fetch queued fan-out rows, unserialized.
	 *
	 * @return array[] Each row: [ 'id' => int, 'callback' => string, 'args' => array ].
	 */
	protected function get_queue_rows() {
		global $wpdb, $bboss_bb_background_updater;

		$table = $bboss_bb_background_updater::$table_name;
		$rows  = $wpdb->get_results( "SELECT id, data FROM {$table} WHERE `group` = 'send_notifications_to_subscribers' ORDER BY id ASC" ); // phpcs:ignore

		$out = array();
		foreach ( $rows as $row ) {
			$data  = maybe_unserialize( $row->data );
			$out[] = array(
				'id'       => (int) $row->id,
				'callback' => isset( $data['callback'] ) ? $data['callback'] : '',
				'args'     => isset( $data['args'][0] ) ? $data['args'][0] : array(),
			);
		}

		return $out;
	}

	/**
	 * Create $count users each subscribed to the given item.
	 *
	 * @param int $count   Number of subscribers.
	 * @param int $item_id Item ID.
	 * @return int[] User IDs in creation order.
	 */
	protected function create_subscribers( $count, $item_id ) {
		$user_ids = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$user_id = self::factory()->user->create();

			$subscription = bboss_create_subscription(
				array(
					'type'    => self::$type,
					'user_id' => $user_id,
					'item_id' => $item_id,
					'status'  => true,
				)
			);

			$this->assertNotWPError( $subscription, 'Subscription creation must succeed for the test type.' );

			$user_ids[] = $user_id;
		}

		return $user_ids;
	}

	/**
	 * Collect the user_ids multiset across all queued chunk rows.
	 *
	 * @return int[]
	 */
	protected function queued_chunk_user_ids() {
		$ids = array();

		foreach ( $this->get_queue_rows() as $row ) {
			if ( ! empty( $row['args']['user_ids'] ) ) {
				$ids = array_merge( $ids, array_map( 'intval', (array) $row['args']['user_ids'] ) );
			}
		}

		return $ids;
	}

	/**
	 * The light single-column fetch returns int user ids in subscription-id order.
	 */
	public function test_get_user_id_fields_returns_ints_in_id_order() {
		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 5, $item_id );

		$result = bboss_get_subscription_users(
			array(
				'type'     => self::$type,
				'item_id'  => $item_id,
				'status'   => true,
				'order_by' => 'id',
				'order'    => 'ASC',
				'count'    => false,
			),
			true
		);

		$this->assertSame( $user_ids, $result['subscriptions'], 'user_id fetch must preserve subscription-id order.' );

		foreach ( $result['subscriptions'] as $value ) {
			$this->assertIsInt( $value, 'Light fetch must int-cast id columns.' );
		}
	}

	/**
	 * The light single-column fetch must not warm per-row object cache entries.
	 */
	public function test_get_light_path_primes_no_per_row_cache() {
		$item_id = $this->next_item_id();
		$this->create_subscribers( 3, $item_id );

		// Row ids for the created subscriptions.
		$rows = BBoss_Subscriptions::get(
			array(
				'type'    => self::$type,
				'item_id' => $item_id,
				'fields'  => 'id',
				'count'   => false,
				'cache'   => false,
			)
		);
		$this->assertNotEmpty( $rows['subscriptions'] );

		wp_cache_flush();

		bboss_get_subscription_users(
			array(
				'type'    => self::$type,
				'item_id' => $item_id,
				'count'   => false,
			),
			true
		);

		foreach ( $rows['subscriptions'] as $subscription_id ) {
			$this->assertFalse(
				wp_cache_get( $subscription_id, 'bb_subscriptions' ),
				'The light branch must not prime per-row caches.'
			);
		}
	}

	/**
	 * A junk order_by value falls back instead of breaking the query.
	 */
	public function test_get_unknown_order_by_falls_back_to_date_recorded() {
		$item_id = $this->next_item_id();
		$this->create_subscribers( 3, $item_id );

		$result = BBoss_Subscriptions::get(
			array(
				'type'     => self::$type,
				'item_id'  => $item_id,
				'fields'   => 'user_id',
				'order_by' => 'evil; DROP TABLE x--',
				'count'    => false,
				'cache'    => false,
			)
		);

		$this->assertCount( 3, $result['subscriptions'], 'A junk order_by must fall back, not break the query.' );
	}

	/**
	 * order_by 'in' without include must not emit invalid SQL.
	 */
	public function test_get_order_by_in_with_empty_include_falls_back() {
		$item_id = $this->next_item_id();
		$this->create_subscribers( 2, $item_id );

		$result = BBoss_Subscriptions::get(
			array(
				'type'     => self::$type,
				'item_id'  => $item_id,
				'fields'   => 'user_id',
				'order_by' => 'in',
				'count'    => false,
				'cache'    => false,
			)
		);

		$this->assertCount( 2, $result['subscriptions'], "order_by 'in' without include must not produce invalid SQL." );
	}

	/**
	 * cache => false reads must not leave an incremented-cache entry behind.
	 */
	public function test_get_cache_false_does_not_write_incremented_cache() {
		$item_id = $this->next_item_id();
		$this->create_subscribers( 2, $item_id );

		$captured = array();
		$capture  = function ( $sql ) use ( &$captured ) {
			$captured[] = $sql;

			return $sql;
		};
		add_filter( 'bb_subscriptions_get_paged_subscriptions_sql', $capture );

		BBoss_Subscriptions::get(
			array(
				'type'    => self::$type,
				'item_id' => $item_id,
				'fields'  => 'id',
				'count'   => false,
				'cache'   => false,
			)
		);

		remove_filter( 'bb_subscriptions_get_paged_subscriptions_sql', $capture );

		$this->assertNotEmpty( $captured );
		$this->assertFalse( bboss_core_get_incremented_cache( end( $captured ), 'bb_subscriptions' ), 'A one-off read must not populate the incremented cache.' );
	}

	/**
	 * An out-of-range page (REST callers can send any page) yields an empty page, not a SQL error.
	 */
	public function test_get_huge_page_does_not_overflow_limit() {
		global $wpdb;

		$item_id = $this->next_item_id();
		$this->create_subscribers( 2, $item_id );

		// ( page - 1 ) * 100 overflows to a float here; unclamped, intval() of
		// it is negative and the LIMIT is rejected by MySQL.
		$wpdb->last_error = '';
		$result           = BBoss_Subscriptions::get(
			array(
				'type'     => self::$type,
				'item_id'  => $item_id,
				'fields'   => 'id',
				'page'     => 92233720368547760,
				'per_page' => 100,
				'count'    => true,
				'cache'    => false,
			)
		);

		$this->assertSame( '', $wpdb->last_error, 'A huge page must not produce a SQL error.' );
		$this->assertSame( array(), $result['subscriptions'] );
		$this->assertSame( 2, (int) $result['total'], 'The total is unaffected by the page.' );

		// Sanity: normal paging still works.
		$page_two = BBoss_Subscriptions::get(
			array(
				'type'     => self::$type,
				'item_id'  => $item_id,
				'fields'   => 'id',
				'page'     => 2,
				'per_page' => 1,
				'count'    => false,
				'cache'    => false,
			)
		);
		$this->assertCount( 1, $page_two['subscriptions'] );
	}

	/**
	 * An item with no subscribers returns an empty list.
	 */
	public function test_get_zero_rows_returns_empty_array() {
		$result = BBoss_Subscriptions::get(
			array(
				'type'    => self::$type,
				'item_id' => 999999,
				'fields'  => 'user_id',
				'count'   => false,
				'cache'   => false,
			)
		);

		$this->assertSame( array(), $result['subscriptions'] );
	}

	/**
	 * A single subscriber is sent directly, not queued.
	 */
	public function test_dispatcher_direct_call_for_single_subscriber() {
		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 1, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$this->assertCount( 1, self::$sent, 'A single subscriber must be sent directly, not queued.' );
		$this->assertSame( $user_ids, array_map( 'intval', (array) self::$sent[0]['user_ids'] ) );
		$this->assertSame( array(), $this->get_queue_rows(), 'No queue rows for the direct path.' );
	}

	/**
	 * An at-threshold list is chunked with every subscriber exactly once.
	 */
	public function test_dispatcher_small_list_queues_chunks_exactly_once() {
		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_five' ) );
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 5, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$this->assertSame( array(), self::$sent, 'At-threshold lists queue chunks; no direct sends.' );

		$queued = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $user_ids );
		$this->assertSame( $user_ids, $queued, 'Every subscriber must appear in exactly one queued chunk.' );
	}

	/**
	 * Above the threshold exactly one fan-out row is queued.
	 */
	public function test_dispatcher_over_threshold_queues_single_batch_row() {
		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_five' ) );

		$item_id = $this->next_item_id();
		$this->create_subscribers( 6, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$rows = $this->get_queue_rows();
		$this->assertCount( 1, $rows, 'Above threshold: exactly one fan-out row.' );
		$this->assertSame( 'bb_send_notifications_to_subscribers_batch', $rows[0]['callback'] );
		$this->assertSame( 0, (int) $rows[0]['args']['last_id'] );
		$this->assertSame( 1000, (int) $rows[0]['args']['per_page'], 'Default page size is carried in the row.' );
		$this->assertNotEmpty( $rows[0]['args']['fanout_id'], 'The fan-out row must carry a per-dispatch id for the cursor key.' );
		$this->assertSame( 'bb_test_fanout_note', $rows[0]['args']['notification_type'] );
		$this->assertArrayNotHasKey( 'user_ids', $rows[0]['args'], 'The fan-out row must not carry member ids.' );
	}

	/**
	 * Zero subscribers: no send, no queue row, no error.
	 */
	public function test_dispatcher_zero_subscribers_sends_nothing() {
		global $wpdb;

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $this->next_item_id(),
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$this->assertSame( '', $wpdb->last_error );
		$this->assertSame( array(), self::$sent );
		$this->assertSame( array(), $this->get_queue_rows() );
	}

	/**
	 * Disabled subscriptions (status = 0) are never delivered.
	 */
	public function test_dispatcher_skips_disabled_subscriptions() {
		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 2, $item_id );

		bboss_subscriptions_update_subscriptions_status( self::$type, $item_id, 0, get_current_blog_id() );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$this->assertSame( array(), self::$sent, 'Disabled subscriptions must not be sent.' );
		$this->assertSame( array(), $this->queued_chunk_user_ids(), 'Disabled subscriptions must not be queued.' );
		$this->assertCount( 2, $user_ids );
	}

	/**
	 * Queued payloads drop the activity object and keep an activity.id token.
	 */
	public function test_compact_notification_data_strips_object_and_keeps_id() {
		$activity     = new stdClass();
		$activity->id = 4242;

		$compact = bboss_subscriptions_compact_notification_data(
			array(
				'email_tokens' => array(
					'tokens' => array(
						'activity'    => $activity,
						'poster.name' => 'Tester',
					),
				),
			)
		);

		$this->assertArrayNotHasKey( 'activity', $compact['email_tokens']['tokens'] );
		$this->assertSame( 4242, $compact['email_tokens']['tokens']['activity.id'] );
		$this->assertSame( 4242, $compact['activity_id'], 'activity_id is backfilled for callers that only passed the object.' );
		$this->assertSame( 'Tester', $compact['email_tokens']['tokens']['poster.name'] );

		$plain = array( 'topic_id' => 5, 'email_tokens' => array( 'tokens' => array( 'x' => 'y' ) ) );
		$this->assertSame( $plain, bboss_subscriptions_compact_notification_data( $plain ), 'Payloads without the object pass through unchanged.' );
	}

	/**
	 * A PHP_INT_MAX threshold (opt-out idiom) must not overflow into an invalid LIMIT.
	 */
	public function test_dispatcher_survives_php_int_max_threshold_filter() {
		global $wpdb;

		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_int_max' ) );
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 3, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$this->assertSame( '', $wpdb->last_error, 'PHP_INT_MAX opt-out must not produce a SQL error.' );

		$queued = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $user_ids );
		$this->assertSame( $user_ids, $queued, 'PHP_INT_MAX opt-out keeps delivery in-request and complete.' );
	}

	/**
	 * A pre_validate listener rejecting a row must not make a large list look complete.
	 *
	 * The size decision is made on the raw subscription-id page; a listener that
	 * drops rows from the resolved user list would otherwise shrink an
	 * over-threshold page below the threshold and silently skip every
	 * subscriber past it.
	 */
	public function test_dispatcher_large_list_routes_to_batch_when_pre_validate_rejects_a_row() {
		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_five' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 7, $item_id );

		self::$rejected_user_id = $user_ids[0];
		add_filter( 'bb_subscriptions_pre_validate', array( $this, 'reject_flagged_subscriber' ), 10, 2 );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$rows = $this->get_queue_rows();
		$this->assertSame( array(), self::$sent, 'A large list must never be sent directly.' );
		$this->assertCount( 1, $rows, 'A list over the threshold must queue exactly one fan-out row even when a listener rejects a row.' );
		$this->assertSame( 'bb_send_notifications_to_subscribers_batch', $rows[0]['callback'] );
		$this->assertArrayNotHasKey( 'user_ids', $rows[0]['args'], 'No chunk row may be queued in place of the fan-out row.' );
	}

	/**
	 * On the small path a pre_validate rejection still excludes that subscriber.
	 *
	 * Negative control for the test above: deciding on the id page must not
	 * stop the listener from filtering the delivered user list.
	 */
	public function test_dispatcher_small_list_still_honors_pre_validate_rejection() {
		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_five' ) );
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 3, $item_id );

		self::$rejected_user_id = $user_ids[0];
		add_filter( 'bb_subscriptions_pre_validate', array( $this, 'reject_flagged_subscriber' ), 10, 2 );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		$expected = array_slice( $user_ids, 1 );
		$queued   = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $expected );

		$this->assertSame( array(), self::$sent, 'Two remaining subscribers are chunked, not sent directly.' );
		$this->assertSame( $expected, $queued, 'The rejected subscriber must be excluded and every other subscriber queued once.' );
	}

	/**
	 * Keyset paging covers every subscriber exactly once across full and partial pages.
	 */
	public function test_worker_pages_deliver_every_subscriber_exactly_once() {
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 7, $item_id );

		$args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'data'              => array(),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 3,
		);

		$where_filters_before = $this->count_filter_callbacks( 'bb_subscriptions_get_where_conditions' );

		// Drive the chain to completion, executing each queued next-page row.
		$guard = 0;
		while ( $args && $guard++ < 10 ) {
			$this->truncate_page_rows_only();
			bboss_send_notifications_to_subscribers_batch( $args );

			$args = null;
			foreach ( $this->get_queue_rows() as $row ) {
				if ( 'bb_send_notifications_to_subscribers_batch' === $row['callback'] ) {
					$args = $row['args'];
				}
			}
		}

		$queued = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $user_ids );
		$this->assertSame( $user_ids, $queued, 'Keyset paging must cover every subscriber exactly once.' );
		$this->assertSame( $where_filters_before, $this->count_filter_callbacks( 'bb_subscriptions_get_where_conditions' ), 'The keyset where-filter closure must not leak past the worker run.' );

		// The worker's chunk rows go through the Platform runner, like the dispatcher's.
		$chunk_callbacks = array();
		foreach ( $this->get_queue_rows() as $row ) {
			if ( 'bb_send_notifications_to_subscribers_batch' !== $row['callback'] ) {
				$chunk_callbacks[] = is_array( $row['callback'] ) ? implode( '::', $row['callback'] ) : (string) $row['callback'];
			}
		}
		$this->assertNotEmpty( $chunk_callbacks );
		$this->assertSame( array( 'bb_subscriptions_send_notification_chunk' ), array_values( array_unique( $chunk_callbacks ) ), 'Worker chunk rows must name the runner, not the raw send callback.' );
	}

	/**
	 * Running the same page row twice without draining must not fork a second chain.
	 */
	public function test_worker_next_page_row_is_queued_once_for_concurrent_runs() {
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id = $this->next_item_id();
		$this->create_subscribers( 4, $item_id );

		$page_args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'data'              => array(),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 3,
			'fanout_id'         => 'test-fanout-id',
		);

		// Two workers executing the same page row: the second resumes from the
		// cursor (page 2, partial) and must not insert a second next-page row.
		bboss_send_notifications_to_subscribers_batch( $page_args );
		bboss_send_notifications_to_subscribers_batch( $page_args );

		$next_rows = array_filter(
			$this->get_queue_rows(),
			function ( $row ) {
				return 'bboss_send_notifications_to_subscribers_batch' === $row['callback'];
			}
		);

		$this->assertCount( 1, $next_rows, 'Exactly one next-page row may exist for a chain.' );
	}

	/**
	 * A partial page ends the chain and removes the durable cursor.
	 */
	public function test_worker_partial_page_ends_chain_and_cleans_cursor() {
		global $wpdb;

		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id = $this->next_item_id();
		$this->create_subscribers( 2, $item_id );

		bboss_send_notifications_to_subscribers_batch(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'blog_id'           => get_current_blog_id(),
				'data'              => array(),
				'notification_type' => 'bb_test_fanout_note',
				'notification_from' => 'bb_test_fanout_note',
				'last_id'           => 0,
				'per_page'          => 3,
			)
		);

		$rows      = $this->get_queue_rows();
		$page_rows = array_filter(
			$rows,
			function ( $row ) {
				return 'bboss_send_notifications_to_subscribers_batch' === $row['callback'];
			}
		);

		$this->assertCount( 0, $page_rows, 'A partial page must not re-queue the chain.' );
		$this->assertCount( 1, $rows, 'Two subscribers with a chunk size of two make exactly one chunk row.' );

		$cursors = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE 'bb_sub_fanout_cursor_%'" ); // phpcs:ignore
		$this->assertSame( 0, $cursors, 'The chain cursor must be deleted at termination.' );
	}

	/**
	 * A re-run of an already-processed page row resumes from the durable cursor.
	 */
	public function test_worker_rerun_resumes_from_cursor_without_duplicates() {
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 4, $item_id );

		$page_args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'data'              => array(),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 3,
		);

		bboss_send_notifications_to_subscribers_batch( $page_args );
		$first_run = $this->queued_chunk_user_ids();

		// Re-run the SAME page row (stale-lock takeover / mid-task fatal retry).
		bboss_send_notifications_to_subscribers_batch( $page_args );
		$after_rerun = $this->queued_chunk_user_ids();

		// The re-run resumes past the durable cursor: page 1 must not be queued
		// a second time, and page 2 must be — the union is every subscriber once.
		$this->assertCount( 3, $first_run, 'The first run queues exactly the first page.' );
		sort( $after_rerun );
		sort( $user_ids );
		$this->assertSame( $user_ids, $after_rerun, 'After a re-run every subscriber is queued exactly once.' );
	}

	/**
	 * A deleted source activity terminates the chain and removes the cursor.
	 */
	public function test_worker_deleted_activity_terminates_chain() {
		global $wpdb;

		$item_id = $this->next_item_id();
		$this->create_subscribers( 3, $item_id );

		$args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'data'              => array( 'activity_id' => 99999999 ),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 3,
			'fanout_id'         => 'test-deleted-activity',
		);

		// Pre-seed the chain's cursor (as a previous page run would have) so the
		// assertion proves the terminating path deletes it.
		$cursor_key = 'bb_sub_fanout_cursor_' . md5( maybe_serialize( array( $args['type'], $args['item_id'], (int) $args['blog_id'], $args['notification_from'], $args['data'], $args['fanout_id'] ) ) );
		update_option( $cursor_key, 7, false );

		bboss_send_notifications_to_subscribers_batch( $args );

		$this->assertSame( array(), $this->get_queue_rows(), 'A deleted source activity must terminate the chain without queueing.' );
		$this->assertFalse( get_option( $cursor_key ), 'The terminating path must delete the chain cursor.' );
	}

	/**
	 * A trashed (or spammed/pending) forum topic ends the chain like a deleted one; a published topic does not.
	 */
	public function test_worker_trashed_topic_terminates_chain_but_published_topic_proceeds() {
		if ( ! function_exists( 'bboss_bbp_get_topic_post_type' ) ) {
			$this->markTestSkipped( 'Forums component not loaded.' );
		}

		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$item_id = $this->next_item_id();
		$this->create_subscribers( 2, $item_id );

		$base_args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 3,
			'fanout_id'         => 'test-trashed-topic',
		);

		// Trashed topic: chain must stop before queueing anything and remove its cursor.
		$trashed_topic = self::factory()->post->create(
			array(
				'post_type'   => bboss_bbp_get_topic_post_type(),
				'post_status' => bboss_bbp_get_trash_status_id(),
			)
		);
		$args          = $base_args;
		$args['data']  = array( 'topic_id' => $trashed_topic );
		$cursor_key    = 'bb_sub_fanout_cursor_' . md5( maybe_serialize( array( $args['type'], $args['item_id'], (int) $args['blog_id'], $args['notification_from'], $args['data'], $args['fanout_id'] ) ) );
		update_option( $cursor_key, 3, false );

		bboss_send_notifications_to_subscribers_batch( $args );

		$this->assertSame( array(), $this->get_queue_rows(), 'A trashed topic must end the chain without queueing.' );
		$this->assertFalse( get_option( $cursor_key ), 'The trashed-topic path must delete the chain cursor.' );

		// Published topic: chain proceeds and queues the page.
		$live_topic   = self::factory()->post->create(
			array(
				'post_type'   => bboss_bbp_get_topic_post_type(),
				'post_status' => bboss_bbp_get_public_status_id(),
			)
		);
		$args['data'] = array( 'topic_id' => $live_topic );

		bboss_send_notifications_to_subscribers_batch( $args );

		$this->assertCount( 1, $this->get_queue_rows(), 'A published topic must be fanned out (one chunk row for two subscribers).' );
	}

	/**
	 * The chunk claim refuses a duplicate run and is independent per chunk.
	 */
	public function test_claim_refuses_duplicate_run_and_allows_other_chunks() {
		$args = array(
			'type'              => self::$type,
			'item_id'           => 4001,
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 123 ),
			'user_ids'          => array( 1, 2, 3 ),
		);

		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args ) );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args ), 'The same chunk must not be claimable twice.' );

		$other             = $args;
		$other['user_ids'] = array( 4, 5, 6 );
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $other ), 'A different chunk must claim independently.' );
	}

	/**
	 * Claim, refresh and completion all land under the pristine key when user_ids is mutated.
	 */
	public function test_claim_key_survives_author_removal_mutation() {
		$pristine = array(
			'type'              => self::$type,
			'item_id'           => 4002,
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 456 ),
			'user_ids'          => array( 10, 11, 12 ),
		);

		$chunk_key = bboss_subscriptions_get_notification_chunk_key( $pristine );
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $pristine, $chunk_key ) );

		// Simulate the callbacks' author removal, then touch + complete with
		// the pristine key exactly as the send callbacks do.
		$mutated = $pristine;
		unset( $mutated['user_ids'][1] );

		$this->assertNotSame( $chunk_key, bboss_subscriptions_get_notification_chunk_key( $mutated ), 'Removing the author changes the derived key — the premise of the explicit key.' );

		bboss_subscriptions_touch_notification_chunk_claim( $mutated, $chunk_key );
		$this->assertNotFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $chunk_key, 'bb_subscriptions_claims' ), 'The refresh must land on the pristine claim key.' );

		bboss_subscriptions_complete_notification_chunk( $mutated, $chunk_key );

		$this->assertNotFalse( wp_cache_get( 'bb_sub_chunk_done_' . $chunk_key, 'bb_subscriptions_claims' ), 'The completion marker must land on the pristine key.' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $chunk_key, 'bb_subscriptions_claims' ), 'Completion releases the pristine claim.' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_done_' . bboss_subscriptions_get_notification_chunk_key( $mutated ), 'bb_subscriptions_claims' ), 'Nothing may be written under the mutated key.' );

		// The claim is gone (as if its TTL lapsed), so only the marker can refuse.
		$this->assertFalse(
			bboss_subscriptions_claim_notification_chunk( $pristine ),
			'A late duplicate row (pristine payload) must be refused by the completion marker.'
		);
	}

	/**
	 * A failed cache write (not a lost race) must fail open so no chunk is dropped.
	 */
	public function test_claim_fails_open_when_cache_writes_fail() {
		$args = array(
			'type'              => self::$type,
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 789 ),
			'user_ids'          => array( 20, 21 ),
		);

		wp_suspend_cache_addition( true );
		$claimed = bboss_subscriptions_claim_notification_chunk( $args );
		wp_suspend_cache_addition( false );

		$this->assertTrue( $claimed, 'An infrastructure failure must not be mistaken for a lost race.' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_claim_' . bboss_subscriptions_get_notification_chunk_key( $args ), 'bb_subscriptions_claims' ), 'Nothing was stored while additions were suspended.' );

		// With a working cache the same chunk is a normal claim / lost race.
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args ) );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args ) );
	}

	/**
	 * A completed chunk is refused even after its claim has expired.
	 */
	public function test_completed_chunk_is_refused_after_claim_expiry() {
		$args = array(
			'type'              => self::$type,
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'notification_type' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 321 ),
			'user_ids'          => array( 30, 31, 32 ),
		);
		$key  = bboss_subscriptions_get_notification_chunk_key( $args );

		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args ) );
		bboss_subscriptions_complete_notification_chunk( $args );

		// Simulate the claim TTL lapsing: only the completion marker remains.
		wp_cache_delete( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions_claims' );

		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args ), 'A late duplicate row must be refused by the completion marker alone.' );

		// Without the marker the same chunk would be claimable again — proves the marker is what refuses.
		wp_cache_delete( 'bb_sub_chunk_done_' . $key, 'bb_subscriptions_claims' );
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args ) );
	}

	/**
	 * Filter helper: 2.
	 */
	public function filter_two() {
		return 2;
	}

	/**
	 * Filter helper: 5.
	 */
	public function filter_five() {
		return 5;
	}

	/**
	 * Filter helper: PHP_INT_MAX.
	 */
	public function filter_int_max() {
		return PHP_INT_MAX;
	}

	/**
	 * bb_subscriptions_pre_validate helper: reject the flagged subscriber's row.
	 *
	 * @param bool   $validate     Whether the row is valid.
	 * @param object $subscription Subscription row (hydrated object or raw DB row).
	 * @return bool
	 */
	public function reject_flagged_subscriber( $validate, $subscription ) {
		if ( ! empty( self::$rejected_user_id ) && isset( $subscription->user_id ) && (int) $subscription->user_id === (int) self::$rejected_user_id ) {
			return false;
		}

		return $validate;
	}

	/**
	 * Remove only fan-out PAGE rows, keeping chunk rows, so repeated worker
	 * invocations in a loop do not re-read their own next-page row twice.
	 */
	protected function truncate_page_rows_only() {
		global $wpdb, $bboss_bb_background_updater;

		$table = $bboss_bb_background_updater::$table_name;
		$rows  = $wpdb->get_results( "SELECT id, data FROM {$table} WHERE `group` = 'send_notifications_to_subscribers'" ); // phpcs:ignore

		foreach ( $rows as $row ) {
			$data = maybe_unserialize( $row->data );
			if ( isset( $data['callback'] ) && 'bb_send_notifications_to_subscribers_batch' === $data['callback'] ) {
				$wpdb->delete( $table, array( 'id' => $row->id ) ); // phpcs:ignore
			}
		}
	}

	/**
	 * Build a group-activity email whose body uses both activity-reading tokens.
	 *
	 * @param array $tokens Raw tokens.
	 * @return string Rendered HTML.
	 */
	protected function render_group_activity_email( $tokens ) {
		// The producer (bb_subscription_send_subscribe_group_notifications) always
		// sends these alongside the activity; the media helper reads activity.url
		// unguarded, so mirror the real payload.
		$tokens += array(
			'activity.url'  => 'https://example.org/activity/p/1/',
			'group.url'     => 'https://example.org/groups/test/',
			'group.name'    => 'Test group',
			'activity.type' => 'an update',
		);

		$email = new BBoss_Email( 'groups-new-activity' );
		$email->set_content_html( '<a href="{{{poster.url}}}">{{poster.name}}</a>{{{activity.content}}}' );
		$email->set_to( isset( $tokens['receiver-user.id'] ) ? (int) $tokens['receiver-user.id'] : 1 );
		$email->set_tokens( $tokens );

		return $email->get_content_html( 'replace-tokens' );
	}

	/**
	 * With the object present (runner rehydration / callback re-inject) both
	 * activity-reading tokens render and nothing is re-populated.
	 */
	public function test_email_tokens_render_from_present_object_without_repopulating() {
		$author   = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $author ) );
		$activity = self::factory()->activity->create(
			array(
				'component' => bboss()->groups->id,
				'type'      => 'activity_update',
				'user_id'   => $author,
				'item_id'   => $group_id,
				'content'   => 'Object already present 4343',
			)
		);
		$object   = new BBoss_Activity_Activity( $activity );

		$populates = 0;
		$counter   = function ( $validate ) use ( &$populates ) {
			$populates++;
			return $validate;
		};
		add_filter( 'bp_activity_activity_pre_validate', $counter );

		$html = $this->render_group_activity_email(
			array(
				'activity'         => $object,
				'activity.id'      => $activity,
				'poster.name'      => 'Author',
				'receiver-user.id' => $author,
			)
		);

		remove_filter( 'bp_activity_activity_pre_validate', $counter );

		$this->assertStringContainsString( 'Object already present 4343', $html );
		$this->assertSame( 0, $populates, 'The stock callback path never re-populates the activity.' );
	}

	/**
	 * A compacted token set whose activity was never restored (deleted activity,
	 * third-party caller) renders empty tokens instead of reading a string's
	 * properties.
	 */
	public function test_email_tokens_missing_activity_object_renders_blank_without_fatal() {
		$receiver = self::factory()->user->create();

		$html = $this->render_group_activity_email(
			array(
				'activity.id'      => 987654321,
				'poster.name'      => 'Author',
				'receiver-user.id' => $receiver,
			)
		);

		$this->assertStringContainsString( 'href=""', $html, 'poster.url is empty when the activity cannot be resolved.' );
		$this->assertStringNotContainsString( 'border-radius: 50%', $html, 'group activity content is not rendered for an unresolvable activity.' );
	}

	/**
	 * Chunk rows name the Platform runner, never the type's raw send callback.
	 */
	public function test_dispatcher_chunk_rows_queue_the_platform_runner() {
		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 3, $item_id );

		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );
		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bbtest_runner',
				'data'              => array( 'x' => 'y' ),
			)
		);
		remove_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );

		$rows = $this->get_queue_rows();
		$this->assertCount( 2, $rows );
		foreach ( $rows as $row ) {
			$this->assertSame( 'bb_subscriptions_send_notification_chunk', $row['callback'] );
			$this->assertSame( self::$type, $row['args']['type'] );
		}
		$this->assertEqualSets( $user_ids, $this->queued_chunk_user_ids() );
		$this->assertSame( array(), self::$sent, 'Queuing must not invoke the send callback.' );
	}

	/**
	 * The runner restores the activity object a compacted row dropped, so the
	 * send callback receives the same payload shape it received before
	 * compaction — and the callback's return value passes through.
	 */
	public function test_chunk_runner_restores_activity_object_before_send_callback() {
		$author   = self::factory()->user->create();
		$group_id = self::factory()->group->create( array( 'creator_id' => $author ) );
		$activity = self::factory()->activity->create(
			array(
				'component' => bboss()->groups->id,
				'type'      => 'activity_update',
				'user_id'   => $author,
				'item_id'   => $group_id,
				'content'   => 'Rehydrated for the callback 4444',
			)
		);

		$compact = bboss_subscriptions_compact_notification_data(
			array(
				'activity_id'  => $activity,
				'email_tokens' => array(
					'tokens' => array(
						'activity'    => new BBoss_Activity_Activity( $activity ),
						'poster.name' => 'Author',
					),
				),
			)
		);
		$this->assertArrayNotHasKey( 'activity', $compact['email_tokens']['tokens'], 'Precondition: the queued shape has no object.' );

		$result = bboss_subscriptions_send_notification_chunk(
			array(
				'type'              => self::$type,
				'item_id'           => $group_id,
				'blog_id'           => get_current_blog_id(),
				'notification_from' => 'bbtest_runner',
				'data'              => $compact,
				'user_ids'          => array( $author ),
			)
		);

		$this->assertFalse( $result, 'The send callback return value (false) is passed through.' );
		$this->assertCount( 1, self::$sent );
		$received = self::$sent[0]['data']['email_tokens']['tokens']['activity'];
		$this->assertInstanceOf( 'BBoss_Activity_Activity', $received );
		$this->assertSame( (int) $activity, $received->id );
		$this->assertSame( 'Rehydrated for the callback 4444', $received->content );
		$this->assertSame( 'Author', self::$sent[0]['data']['email_tokens']['tokens']['poster.name'], 'Other tokens are untouched.' );

		// Every other chunk field reaches the callback unchanged.
		$this->assertSame( self::$type, self::$sent[0]['type'] );
		$this->assertSame( $group_id, self::$sent[0]['item_id'] );
		$this->assertSame( get_current_blog_id(), self::$sent[0]['blog_id'] );
		$this->assertSame( 'bbtest_runner', self::$sent[0]['notification_from'] );
		$this->assertSame( array( $author ), self::$sent[0]['user_ids'] );

		// The claim key hashed by the callback after rehydration must equal the
		// key of the compacted row as queued, or claims, refreshes and completion
		// markers would stop agreeing.
		$queued_args = array(
			'type'              => self::$type,
			'item_id'           => $group_id,
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bbtest_runner',
			'data'              => $compact,
			'user_ids'          => array( $author ),
		);
		$this->assertSame(
			bboss_subscriptions_get_notification_chunk_key( $queued_args ),
			bboss_subscriptions_get_notification_chunk_key( self::$sent[0] ),
			'Rehydration must not change the chunk claim key.'
		);
	}

	/**
	 * A re-run pass that hands the runner something other than the args array
	 * (BBoss_BB_Background_Updater::task() passes itself on a truthy return) is dropped
	 * without calling the send callback.
	 */
	public function test_chunk_runner_drops_non_array_args() {
		global $bboss_bb_background_updater;

		$this->assertFalse( bboss_subscriptions_send_notification_chunk( $bboss_bb_background_updater ), 'The updater object itself is refused.' );
		$this->assertFalse( bboss_subscriptions_send_notification_chunk( new stdClass() ) );
		$this->assertFalse( bboss_subscriptions_send_notification_chunk( 'group' ) );
		$this->assertFalse( bboss_subscriptions_send_notification_chunk( array( 'item_id' => 1, 'user_ids' => array( 1 ) ) ), 'An args array without a type is refused.' );
		$this->assertSame( array(), self::$sent );
	}

	/**
	 * A registered type whose send callback is not callable drops the row.
	 */
	public function test_chunk_runner_drops_row_for_non_callable_callback() {
		$add_type = function ( $types ) {
			$types['bbtest_broken'] = array(
				'label'              => array( 'singular' => 'Broken', 'plural' => 'Brokens' ),
				'subscription_type'  => 'bbtest_broken',
				'items_callback'     => '__return_empty_array',
				'send_callback'      => 'bbtest_function_that_does_not_exist',
				'validate_callback'  => '__return_true',
				'notification_type'  => 'bb_test_broken_note',
				'notification_group' => 'core',
			);
			return $types;
		};
		add_filter( 'bb_register_subscriptions_types', $add_type );

		$result = bboss_subscriptions_send_notification_chunk( array( 'type' => 'bbtest_broken', 'item_id' => 1, 'data' => array(), 'user_ids' => array( 1 ) ) );

		remove_filter( 'bb_register_subscriptions_types', $add_type );

		$this->assertFalse( $result );
		$this->assertSame( array(), self::$sent );
	}

	/**
	 * Legacy rows that still carry the object, and rows whose activity no longer
	 * resolves, pass through the rehydrator without being rewritten.
	 */
	public function test_rehydrate_leaves_object_rows_and_unresolvable_ids_alone() {
		$author   = self::factory()->user->create();
		$real_id  = self::factory()->activity->create( array( 'user_id' => $author, 'content' => 'resolvable 7777' ) );
		$object   = new stdClass();
		$object->id = $real_id;

		// A resolvable id must NOT be rebuilt when the row already carries an object.
		$legacy = array( 'activity_id' => $real_id, 'email_tokens' => array( 'tokens' => array( 'activity' => $object, 'activity.id' => $real_id ) ) );
		$out    = bboss_subscriptions_rehydrate_notification_data( $legacy );
		$this->assertSame( $object, $out['email_tokens']['tokens']['activity'], 'A row that already carries the object keeps that exact object.' );
		$this->assertSame( $legacy, $out );

		$gone = array( 'activity_id' => 987654321, 'email_tokens' => array( 'tokens' => array( 'activity.id' => 987654321 ) ) );
		$this->assertSame( $gone, bboss_subscriptions_rehydrate_notification_data( $gone ), 'An unresolvable id leaves the token absent.' );

		// Never compacted: no marker, so a bare activity_id must not grow an object.
		$never = array( 'activity_id' => $real_id, 'email_tokens' => array( 'tokens' => array( 'poster.name' => 'x' ) ) );
		$this->assertSame( $never, bboss_subscriptions_rehydrate_notification_data( $never ), 'Only the compaction marker triggers rehydration.' );

		$plain = array( 'topic_id' => 5, 'email_tokens' => array( 'tokens' => array( 'x' => 'y' ) ) );
		$this->assertSame( $plain, bboss_subscriptions_rehydrate_notification_data( $plain ), 'Payloads that were never compacted pass through.' );
	}

	/**
	 * The runner returns whatever the send callback returns, including a truthy value.
	 */
	public function test_chunk_runner_passes_truthy_return_through() {
		$add_type = function ( $types ) {
			$types['bbtest_truthy'] = array(
				'label'              => array( 'singular' => 'Truthy', 'plural' => 'Truthies' ),
				'subscription_type'  => 'bbtest_truthy',
				'items_callback'     => '__return_empty_array',
				'send_callback'      => '__return_true',
				'validate_callback'  => '__return_true',
				'notification_type'  => 'bb_test_truthy_note',
				'notification_group' => 'core',
			);
			return $types;
		};
		add_filter( 'bb_register_subscriptions_types', $add_type );

		$result = bboss_subscriptions_send_notification_chunk( array( 'type' => 'bbtest_truthy', 'item_id' => 1, 'data' => array(), 'user_ids' => array( 1 ) ) );

		remove_filter( 'bb_register_subscriptions_types', $add_type );

		$this->assertTrue( $result );
	}

	/**
	 * A row whose type was unregistered after queuing is dropped, not fataled.
	 */
	public function test_chunk_runner_drops_row_for_unregistered_type() {
		$result = bboss_subscriptions_send_notification_chunk(
			array(
				'type'     => 'bbtest_no_such_type',
				'item_id'  => 1,
				'data'     => array(),
				'user_ids' => array( 1 ),
			)
		);

		$this->assertFalse( $result );
		$this->assertSame( array(), self::$sent );
	}

	/**
	 * A queue chunk size filtered to 0 or below must not fatal the dispatcher
	 * (array_chunk() throws on a size below 1 under PHP 8); each subscriber is
	 * queued in a chunk of one instead.
	 */
	public function test_dispatcher_clamps_non_positive_chunk_size() {
		foreach ( array( 0, -5 ) as $size ) {
			$this->truncate_queue();
			$filter = function () use ( $size ) {
				return $size;
			};
			add_filter( 'bb_subscription_queue_min_count', $filter );

			$item_id  = $this->next_item_id();
			$user_ids = $this->create_subscribers( 3, $item_id );

			bboss_send_notifications_to_subscribers(
				array(
					'type'              => self::$type,
					'item_id'           => $item_id,
					'notification_from' => 'bb_test_fanout_note',
					'data'              => array(),
				)
			);

			remove_filter( 'bb_subscription_queue_min_count', $filter );

			$rows = $this->get_queue_rows();
			$this->assertCount( 3, $rows, "Chunk size {$size} is treated as 1." );
			foreach ( $rows as $row ) {
				$this->assertCount( 1, $row['args']['user_ids'] );
			}
			$queued = $this->queued_chunk_user_ids();
			sort( $queued );
			sort( $user_ids );
			$this->assertSame( $user_ids, $queued );
		}
	}

	/**
	 * The background fan-out worker clamps the same filter.
	 */
	public function test_worker_clamps_non_positive_chunk_size() {
		$filter = function () {
			return 0;
		};
		add_filter( 'bb_subscription_queue_min_count', $filter );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 3, $item_id );

		bboss_send_notifications_to_subscribers_batch(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'blog_id'           => get_current_blog_id(),
				'data'              => array(),
				'notification_type' => 'bb_test_fanout_note',
				'notification_from' => 'bb_test_fanout_note',
				'last_id'           => 0,
				'per_page'          => 10,
			)
		);

		remove_filter( 'bb_subscription_queue_min_count', $filter );

		$chunks = array_values(
			array_filter(
				$this->get_queue_rows(),
				function ( $row ) {
					return 'bboss_send_notifications_to_subscribers_batch' !== $row['callback'];
				}
			)
		);
		$this->assertCount( 3, $chunks, 'Chunk size 0 is treated as 1.' );
		foreach ( $chunks as $row ) {
			$this->assertCount( 1, $row['args']['user_ids'] );
		}
		$queued = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $user_ids );
		$this->assertSame( $user_ids, $queued );
	}

	/**
	 * Releasing a claim on a bail path makes the chunk claimable again at once,
	 * without marking it complete.
	 */
	public function test_release_claim_allows_immediate_reclaim() {
		$args = array(
			'type'              => self::$type,
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 654 ),
			'user_ids'          => array( 40, 41 ),
		);
		$key  = bboss_subscriptions_get_notification_chunk_key( $args );

		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args, $key ) );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'Held claims are refused.' );

		bboss_subscriptions_release_notification_chunk_claim( $args, $key );

		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions_claims' ), 'Release deletes the claim.' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_done_' . $key, 'bb_subscriptions_claims' ), 'A released chunk is not marked complete.' );
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'The chunk is claimable again after release.' );
	}

	/**
	 * The claim markers live outside the `BBoss_Subscriptions` data group, so the
	 * wholesale flushes of that group cannot erase them mid-fan-out.
	 */
	public function test_claim_markers_survive_subscriptions_group_flush() {
		if ( ! function_exists( 'wp_cache_flush_group' ) || ! wp_cache_supports( 'flush_group' ) ) {
			$this->markTestSkipped( 'The object cache in use cannot flush a group.' );
		}

		$args = array(
			'type'              => self::$type,
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 987 ),
			'user_ids'          => array( 50, 51 ),
		);
		$key  = bboss_subscriptions_get_notification_chunk_key( $args );

		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args, $key ) );
		bboss_subscriptions_complete_notification_chunk( $args, $key );

		wp_cache_flush_group( 'bb_subscriptions' );

		$this->assertNotFalse( wp_cache_get( 'bb_sub_chunk_done_' . $key, 'bb_subscriptions_claims' ), 'The completion marker survives the data-group flush.' );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'A duplicate row is still refused after the flush.' );
	}

	/**
	 * Abandoned fan-out cursors are swept by age; fresh ones are kept.
	 */
	public function test_stale_fanout_cursors_are_swept_by_age() {
		$stale  = 'bb_sub_fanout_cursor_' . md5( 'stale-' . $this->next_item_id() );
		$fresh  = 'bb_sub_fanout_cursor_' . md5( 'fresh-' . $this->next_item_id() );
		$legacy = 'bb_sub_fanout_cursor_' . md5( 'legacy-' . $this->next_item_id() );

		update_option(
			$stale,
			array(
				'last_id' => 5,
				'time'    => time() - ( 2 * WEEK_IN_SECONDS ),
			),
			false
		);
		update_option(
			$fresh,
			array(
				'last_id' => 9,
				'time'    => time(),
			),
			false
		);
		update_option( $legacy, 7, false );

		$deleted = bboss_subscriptions_sweep_stale_fanout_cursors();

		$this->assertSame( 1, $deleted, 'Only the aged cursor is swept.' );
		$this->assertFalse( get_option( $stale ), 'The aged cursor is gone.' );
		$this->assertNotFalse( get_option( $fresh ), 'An in-flight cursor is kept.' );
		$this->assertSame( 9, bboss_subscriptions_get_fanout_cursor_last_id( get_option( $fresh ) ) );

		// A pre-release integer cursor may belong to a chain still in flight
		// (even on an old-build server mid-deploy): the sweep leaves it exactly
		// as it found it, and the reader still understands it.
		$this->assertSame( 7, get_option( $legacy ), 'A timestamp-less cursor is never touched by the sweep.' );
		$this->assertSame( 7, bboss_subscriptions_get_fanout_cursor_last_id( get_option( $legacy ) ), 'A bare integer cursor still reads.' );
		$this->assertSame( 0, bboss_subscriptions_sweep_stale_fanout_cursors(), 'A second sweep finds nothing else to delete.' );

		delete_option( $legacy );
		delete_option( $fresh );
	}

	/**
	 * Markers written by a pre-release build into the `BBoss_Subscriptions` group
	 * are still honored (read-only) so a chunk mid-flight at deploy time is not
	 * sent twice.
	 */
	public function test_claim_honors_legacy_group_markers_during_upgrade() {
		$args = array(
			'type'              => self::$type,
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_from' => 'bb_test_fanout_note',
			'data'              => array( 'activity_id' => 111 ),
			'user_ids'          => array( 60, 61 ),
		);
		$key  = bboss_subscriptions_get_notification_chunk_key( $args );

		// A claim held by the old build.
		wp_cache_set( 'bb_sub_chunk_claim_' . $key, microtime( true ), 'bb_subscriptions', 30 );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'A legacy-group claim refuses the chunk.' );
		wp_cache_delete( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions' );

		// A completion marker written by the old build.
		wp_cache_set( 'bb_sub_chunk_done_' . $key, time(), 'bb_subscriptions', DAY_IN_SECONDS );
		$this->assertFalse( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'A legacy-group completion marker refuses the chunk.' );
		wp_cache_delete( 'bb_sub_chunk_done_' . $key, 'bb_subscriptions' );

		// Nothing legacy left: the chunk claims normally, into the new group only.
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args, $key ) );
		$this->assertNotFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions_claims' ) );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions' ), 'New claims never go to the legacy group.' );
	}

	/**
	 * Dispatching a new fan-out chain sweeps abandoned cursors as a side effect.
	 */
	public function test_dispatcher_sweeps_stale_cursors_when_starting_a_chain() {
		add_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_two' ) );

		$stale = 'bb_sub_fanout_cursor_' . md5( 'dispatch-stale-' . $this->next_item_id() );
		update_option(
			$stale,
			array(
				'last_id' => 3,
				'time'    => time() - ( 2 * WEEK_IN_SECONDS ),
			),
			false
		);

		$item_id = $this->next_item_id();
		$this->create_subscribers( 3, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		remove_filter( 'bb_subscription_background_fanout_min_count', array( $this, 'filter_two' ) );

		$this->assertFalse( get_option( $stale ), 'Starting a chain sweeps the abandoned cursor.' );
		$this->assertCount( 1, $this->get_queue_rows(), 'Over the threshold, exactly one fan-out row is queued.' );
	}

	/**
	 * Parse-args helper: clamp any requested per_page above 2 down to 2, the way
	 * a third-party query limiter would.
	 *
	 * @param array $parsed Parsed BBoss_Subscriptions::get() arguments.
	 * @return array
	 */
	public function clamp_per_page_to_two( $parsed ) {
		if ( ! empty( $parsed['per_page'] ) && (int) $parsed['per_page'] > 2 ) {
			$parsed['per_page'] = 2;
		}

		return $parsed;
	}

	/**
	 * A third-party clamp on per_page must not end the worker chain early: the
	 * "full page" test uses the size the query actually ran with, so every
	 * subscriber is still delivered exactly once, in smaller pages.
	 */
	public function test_worker_survives_third_party_per_page_clamp() {
		add_filter( 'bb_subscription_queue_min_count', array( $this, 'filter_two' ) );
		add_filter( 'bp_after_bb_subscriptions_subscription_get_parse_args', array( $this, 'clamp_per_page_to_two' ) );

		$item_id  = $this->next_item_id();
		$user_ids = $this->create_subscribers( 5, $item_id );

		$args = array(
			'type'              => self::$type,
			'item_id'           => $item_id,
			'blog_id'           => get_current_blog_id(),
			'data'              => array(),
			'notification_type' => 'bb_test_fanout_note',
			'notification_from' => 'bb_test_fanout_note',
			'last_id'           => 0,
			'per_page'          => 10,
		);

		$pages = 0;
		$guard = 0;
		while ( $args && $guard++ < 10 ) {
			$this->truncate_page_rows_only();
			bboss_send_notifications_to_subscribers_batch( $args );
			++$pages;

			$args = null;
			foreach ( $this->get_queue_rows() as $row ) {
				if ( 'bb_send_notifications_to_subscribers_batch' === $row['callback'] ) {
					$args = $row['args'];
				}
			}
		}

		remove_filter( 'bp_after_bb_subscriptions_subscription_get_parse_args', array( $this, 'clamp_per_page_to_two' ) );

		$queued = $this->queued_chunk_user_ids();
		sort( $queued );
		sort( $user_ids );
		$this->assertSame( $user_ids, $queued, 'A clamped page size must not truncate the list.' );
		$this->assertSame( 3, $pages, 'Five subscribers at an effective page size of two take three pages (2, 2, 1).' );
	}

	/**
	 * A third-party clamp below the probe size must send the dispatcher down the
	 * bounded background path instead of treating the truncated page as the
	 * whole list.
	 */
	public function test_dispatcher_routes_to_batch_when_probe_page_is_clamped() {
		add_filter( 'bp_after_bb_subscriptions_subscription_get_parse_args', array( $this, 'clamp_per_page_to_two' ) );

		$item_id = $this->next_item_id();
		$this->create_subscribers( 3, $item_id );

		bboss_send_notifications_to_subscribers(
			array(
				'type'              => self::$type,
				'item_id'           => $item_id,
				'notification_from' => 'bb_test_fanout_note',
				'data'              => array(),
			)
		);

		remove_filter( 'bp_after_bb_subscriptions_subscription_get_parse_args', array( $this, 'clamp_per_page_to_two' ) );

		$rows = $this->get_queue_rows();
		$this->assertCount( 1, $rows, 'Exactly one fan-out row is queued.' );
		$this->assertSame( 'bb_send_notifications_to_subscribers_batch', $rows[0]['callback'], 'The clamped probe routes to the background worker.' );
		$this->assertSame( array(), self::$sent, 'Nothing is sent in-request from a page that may be truncated.' );
	}

	/**
	 * The cursor sweep walks the options table in bounded batches and still
	 * reaches every abandoned cursor.
	 */
	public function test_sweep_processes_all_cursors_in_batches() {
		$batch_filter = function () {
			return 2;
		};
		add_filter( 'bb_subscription_fanout_cursor_sweep_batch', $batch_filter );

		$names = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$name    = 'bb_sub_fanout_cursor_' . md5( 'batch-' . $this->next_item_id() );
			$names[] = $name;
			update_option(
				$name,
				array(
					'last_id' => $i,
					'time'    => time() - ( 2 * WEEK_IN_SECONDS ),
				),
				false
			);
		}

		$deleted = bboss_subscriptions_sweep_stale_fanout_cursors();

		remove_filter( 'bb_subscription_fanout_cursor_sweep_batch', $batch_filter );

		$this->assertSame( 5, $deleted, 'Every stale cursor is swept across batches of two.' );
		foreach ( $names as $name ) {
			$this->assertFalse( get_option( $name ) );
		}
	}

	/**
	 * The real groups send callback releases its claim when it bails after
	 * claiming (here: the source activity does not exist), so an identical
	 * chunk is claimable again at once instead of being held for the claim TTL.
	 */
	public function test_group_callback_releases_claim_on_bail() {
		add_filter( 'bb_enable_legacy_notification_preference', '__return_false' );
		add_filter( 'bb_enable_group_subscriptions', '__return_true' );

		if ( ! class_exists( 'BBoss_Groups_Notification' ) || ! bboss_is_active( 'activity' ) || ! bboss_is_enabled_subscription( 'group' ) ) {
			$this->markTestSkipped( 'Group subscriptions are not available in this test environment.' );
		}

		$args = array(
			'type'              => 'group',
			'item_id'           => $this->next_item_id(),
			'blog_id'           => get_current_blog_id(),
			'notification_type' => 'bb_groups_subscribed_activity',
			'notification_from' => 'bb_groups_subscribed_activity',
			'data'              => array( 'activity_id' => PHP_INT_MAX ),
			'user_ids'          => array( 70, 71 ),
		);
		$key  = bboss_subscriptions_get_notification_chunk_key( $args );

		$result = BBoss_Groups_Notification::instance()->bb_send_subscribed_group_notifications( $args );

		$this->assertFalse( $result, 'A missing activity bails with false (row deleted).' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_claim_' . $key, 'bb_subscriptions_claims' ), 'The bail path releases the claim.' );
		$this->assertFalse( wp_cache_get( 'bb_sub_chunk_done_' . $key, 'bb_subscriptions_claims' ), 'A bailed chunk is not marked complete.' );
		$this->assertTrue( bboss_subscriptions_claim_notification_chunk( $args, $key ), 'The chunk is claimable again immediately.' );
	}
}
