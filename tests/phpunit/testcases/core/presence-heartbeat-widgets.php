<?php
/**
 * Heartbeat presence and members widget refresh limits (PROD-10923).
 *
 * Covers the Heartbeat callbacks that answer guests and members:
 * - presence and widget lists are not built for a guest when Private Website hides the members
 *   directory, and are still returned on a public site;
 * - the widget member count from the browser is limited and `num`/`letter` request overrides
 *   no longer resize the query;
 * - Who's Online applies `bb_show_online_users` to the online list.
 *
 * The callbacks are called directly, without the priority 999 Private Website strip, so each
 * assertion checks what the callback itself builds.
 *
 * @group core
 * @group presence
 */
class BB_Tests_Core_Presence_Heartbeat_Widgets extends BP_UnitTestCase {

	/**
	 * Request values replaced by a test.
	 *
	 * @var array
	 */
	protected $old_request = array();

	/**
	 * Members created for the widget lists, most recently active first.
	 *
	 * @var int[]
	 */
	protected static $members = array();

	public static function wpSetUpBeforeClass( $factory ) {
		$time = time();
		for ( $i = 0; $i < 60; $i++ ) {
			$u = $factory->user->create();
			bp_update_user_last_activity( $u, gmdate( 'Y-m-d H:i:s', $time - $i ) );
			self::$members[] = $u;
		}
	}

	public function set_up() {
		parent::set_up();

		$this->old_request = $_REQUEST;
		$this->set_current_user( 0 );
	}

	public function tear_down() {
		$_REQUEST = $this->old_request;

		remove_all_filters( 'bb_members_widget_heartbeat_max_members' );
		remove_all_filters( 'bb_show_online_users' );
		remove_filter( 'bp_enable_private_network', '__return_false' );
		remove_filter( 'bp_enable_private_network', '__return_true' );

		parent::tear_down();
	}

	/**
	 * Count avatars rendered in a widget response.
	 *
	 * @param string $html Widget HTML.
	 *
	 * @return int
	 */
	protected function count_items( $html ) {
		return preg_match_all( '/class="(?:vcard|item-avatar)[ "]/', (string) $html );
	}

	public function test_guest_presence_is_not_built_on_a_private_site() {
		add_filter( 'bp_enable_private_network', '__return_false' );

		$response = bb_heartbeat_member_presence_info( array(), array( 'presence_users' => implode( ',', self::$members ) ) );

		$this->assertArrayNotHasKey( 'users_presence', $response );
	}

	public function test_guest_presence_is_kept_on_a_public_site() {
		add_filter( 'bp_enable_private_network', '__return_true' );

		$response = bb_heartbeat_member_presence_info( array(), array( 'presence_users' => implode( ',', array_slice( self::$members, 0, 3 ) ) ) );

		$this->assertArrayHasKey( 'users_presence', $response );
		$this->assertSame( array_slice( self::$members, 0, 3 ), wp_list_pluck( $response['users_presence'], 'id' ) );
	}

	public function test_member_presence_is_kept_on_a_private_site() {
		add_filter( 'bp_enable_private_network', '__return_false' );
		$this->set_current_user( self::$members[0] );

		$response = bb_heartbeat_member_presence_info( array(), array( 'presence_users' => (string) self::$members[1] ) );

		$this->assertSame( array( array( 'id' => self::$members[1], 'status' => 'online' ) ), $response['users_presence'] );
	}

	public function test_heartbeat_presence_returns_at_most_the_limit() {
		$this->set_current_user( self::$members[0] );

		$ids      = implode( ',', range( 1, 500 ) );
		$response = bb_heartbeat_member_presence_info( array(), array( 'presence_users' => $ids ) );

		$this->assertCount( 100, $response['users_presence'] );
	}

	public function test_guest_widgets_are_not_built_on_a_private_site() {
		add_filter( 'bp_enable_private_network', '__return_false' );

		$data = array(
			'buddyboss_members_widget_active' => 5,
			'boss_recently_active_widget'     => 5,
			'boss_whos_online_widget'         => 5,
		);

		$response = buddyboss_members_widget_active_heartbeat( array(), $data );
		$response = buddyboss_theme_recently_active_widget_heartbeat( $response, $data );
		$response = buddyboss_theme_whos_online_widget_heartbeat( $response, $data );

		$this->assertSame( array(), $response );
	}

	public function test_member_widgets_are_built_on_a_private_site() {
		add_filter( 'bp_enable_private_network', '__return_false' );
		$this->set_current_user( self::$members[0] );

		$response = buddyboss_theme_recently_active_widget_heartbeat( array(), array( 'boss_recently_active_widget' => 5 ) );

		$this->assertSame( 5, $this->count_items( $response['boss_recently_active_widget'] ) );
	}

	public function test_widget_member_count_is_limited() {
		add_filter( 'bp_enable_private_network', '__return_true' );
		add_filter(
			'bb_members_widget_heartbeat_max_members',
			function () {
				return 7;
			}
		);

		$response = buddyboss_theme_recently_active_widget_heartbeat( array(), array( 'boss_recently_active_widget' => 500 ) );
		$this->assertSame( 7, $this->count_items( $response['boss_recently_active_widget'] ) );

		$response = buddyboss_members_widget_active_heartbeat( array(), array( 'buddyboss_members_widget_active' => 500 ) );
		$this->assertSame( 7, substr_count( $response['buddyboss_members_widget_active'], 'class="vcard"' ) );
	}

	public function test_widget_limit_keeps_the_largest_saved_widget_setting() {
		update_option(
			'widget_bp_core_recently_active_widget',
			array(
				2              => array( 'max_members' => '80' ),
				'_multiwidget' => 1,
			)
		);

		$this->assertSame( 80, bb_members_widget_heartbeat_max_members() );
		$this->assertSame( 80, bb_members_widget_heartbeat_number( 500 ) );
		$this->assertSame( 30, bb_members_widget_heartbeat_number( '30' ) );
		$this->assertSame( 0, bb_members_widget_heartbeat_number( -1 ) );
		$this->assertSame( 0, bb_members_widget_heartbeat_number( 'abc' ) );
	}

	public function test_widget_ignores_num_request_override() {
		add_filter( 'bp_enable_private_network', '__return_true' );
		$_REQUEST['num'] = 40;

		$response = buddyboss_theme_recently_active_widget_heartbeat( array(), array( 'boss_recently_active_widget' => 3 ) );

		$this->assertSame( 3, $this->count_items( $response['boss_recently_active_widget'] ) );
		$this->assertSame( 40, $_REQUEST['num'], 'The request value is put back after the query.' );
	}

	public function test_widget_ignores_non_positive_counts() {
		add_filter( 'bp_enable_private_network', '__return_true' );

		$response = buddyboss_theme_recently_active_widget_heartbeat( array( 'server_time' => 1 ), array( 'boss_recently_active_widget' => -1 ) );
		$response = buddyboss_members_widget_active_heartbeat( $response, array( 'buddyboss_members_widget_active' => '-5' ) );
		$response = buddyboss_theme_whos_online_widget_heartbeat( $response, array( 'boss_whos_online_widget' => 'x' ) );

		$this->assertSame( array( 'server_time' => 1 ), $response );
	}

	public function test_whos_online_list_follows_show_online_users_filter() {
		add_filter( 'bp_enable_private_network', '__return_true' );
		$this->set_current_user( self::$members[0] );

		$response = buddyboss_theme_whos_online_widget_heartbeat( array(), array( 'boss_whos_online_widget' => 5 ) );
		$this->assertGreaterThan( 0, $this->count_items( $response['boss_whos_online_widget'] ) );

		add_filter( 'bb_show_online_users', '__return_false' );

		$response = buddyboss_theme_whos_online_widget_heartbeat( array(), array( 'boss_whos_online_widget' => 5 ) );
		$this->assertSame( 0, $this->count_items( $response['boss_whos_online_widget'] ) );
		$this->assertSame( 0, $response['boss_whos_online_widget_total'] );
	}
	/**
	 * `member_type` in the request turns off the exclusion of profile types hidden from the members
	 * directory in bp_has_members(). A widget refresh must not let a request list those members.
	 */
	public function test_whos_online_ignores_member_type_request_override() {
		add_filter( 'bp_enable_private_network', '__return_true' );

		$type = 'p10923hidden';
		bp_register_member_type( $type );
		$post_id = self::factory()->post->create(
			array(
				'post_type'   => bp_get_member_type_post_type(),
				'post_status' => 'publish',
				'post_title'  => 'Hidden type',
			)
		);
		update_post_meta( $post_id, '_bp_member_type_key', $type );
		update_post_meta( $post_id, '_bp_member_type_enable_remove', 1 );
		wp_cache_delete( 'bp_get_removed_member_types', 'bp_member_member_type' );

		$hidden = self::$members[1];
		bp_set_member_type( $hidden, $type );
		$this->set_current_user( self::$members[0] );

		$link = bp_core_get_user_domain( $hidden );

		$response = buddyboss_theme_whos_online_widget_heartbeat( array(), array( 'boss_whos_online_widget' => 10 ) );
		$this->assertStringNotContainsString( $link, $response['boss_whos_online_widget'], 'Hidden from the directory, so not listed.' );

		$_REQUEST['member_type'] = $type;

		$response = buddyboss_theme_whos_online_widget_heartbeat( array(), array( 'boss_whos_online_widget' => 10 ) );
		$this->assertStringNotContainsString( $link, $response['boss_whos_online_widget'], 'A request member_type does not list the hidden type.' );
		$this->assertGreaterThan( 0, $this->count_items( $response['boss_whos_online_widget'] ), 'Other online members are still listed.' );
		$this->assertSame( $type, $_REQUEST['member_type'], 'The request value is put back after the query.' );

		$response = buddyboss_theme_recently_active_widget_heartbeat( array(), array( 'boss_recently_active_widget' => 10 ) );
		$this->assertStringNotContainsString( $link, $response['boss_recently_active_widget'] );
	}

	/**
	 * The hidden profile type list is read from the object cache on the next request, with no
	 * query, and read again once a profile type's hide setting changes.
	 *
	 * A new request is simulated by forget_profile_type_query().
	 */
	public function test_hidden_member_type_ids_are_cached_until_a_profile_type_changes() {
		global $wpdb;

		$type = 'p10923cached';
		bp_register_member_type( $type );
		$post_id = self::factory()->post->create(
			array(
				'post_type'   => bp_get_member_type_post_type(),
				'post_status' => 'publish',
				'post_title'  => 'Cached hidden type',
			)
		);
		update_post_meta( $post_id, '_bp_member_type_key', $type );
		update_post_meta( $post_id, '_bp_member_type_enable_remove', 1 );
		bp_set_member_type( self::$members[1], $type );
		$tt_id = (int) bp_member_type_term_taxonomy_id( $type );
		$this->assertGreaterThan( 0, $tt_id );

		BB_Presence::bb_reset_hidden_member_types();
		$this->assertContains( $tt_id, BB_Presence::bb_get_hidden_member_type_ids(), 'The first read builds the list.' );

		$this->forget_profile_type_query();
		$queries = $wpdb->num_queries;
		$this->assertContains( $tt_id, BB_Presence::bb_get_hidden_member_type_ids() );
		$this->assertSame( $queries, $wpdb->num_queries, 'The next request reads the list from the object cache.' );

		// Turning "Hide from Members Directory" off resets the list, so the next read builds it again.
		update_post_meta( $post_id, '_bp_member_type_enable_remove', 0 );
		BB_Presence::bb_reset_hidden_member_types();
		$queries = $wpdb->num_queries;
		$this->assertNotContains( $tt_id, BB_Presence::bb_get_hidden_member_type_ids(), 'A changed hide setting is read again.' );
		$this->assertGreaterThan( $queries, $wpdb->num_queries, 'The reset makes the next read build the list.' );

		// "No hidden type" is kept as well.
		$this->forget_profile_type_query();
		$queries = $wpdb->num_queries;
		$this->assertNotContains( $tt_id, BB_Presence::bb_get_hidden_member_type_ids() );
		$this->assertSame( $queries, $wpdb->num_queries, 'An empty list is read from the object cache too.' );
	}

	/**
	 * Forget what does not reach the next request: the in-request list, the profile type query
	 * kept under `bp_get_removed_member_types`, and WordPress's own cache of that query.
	 */
	private function forget_profile_type_query() {
		BB_Presence::bb_reset_hidden_member_types();
		wp_cache_delete( 'bp_get_removed_member_types', 'bp_member_member_type' );
		wp_cache_delete( 'last_changed', 'posts' );
	}
}
