<?php

/**
 * A group post blocked by the moderation rules reports the reason and leaves the group untouched (PROD-10992).
 *
 * @group groups
 * @group activity
 * @group groups_post_update
 */
class BP_Tests_Groups_Functions_GroupsPostUpdate extends BP_UnitTestCase {

	const LAST_ACTIVITY = '2020-01-01 00:00:00';

	private $member;

	private $group_id;

	private $old_user;

	private $hook_calls = array();

	private $last_response = '';

	public function setUp(): void {
		parent::setUp();

		$this->old_user = get_current_user_id();
		$this->member   = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->group_id = self::factory()->group->create( array( 'creator_id' => $this->member ) );
		self::set_current_user( $this->member );

		update_option( 'comment_max_links', 2 );
		update_option( 'disallowed_keys', 'forbiddenwordxyz' );

		// An old date, so an unwanted update is visible even within the same second.
		groups_update_groupmeta( $this->group_id, 'last_activity', self::LAST_ACTIVITY );

		$this->hook_calls = array();
		add_action( 'bp_groups_posted_update', array( $this, 'record_hook' ), 10, 4 );
	}

	public function tearDown(): void {
		$_POST    = array();
		$_REQUEST = array();
		remove_action( 'bp_groups_posted_update', array( $this, 'record_hook' ), 10 );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );
		self::set_current_user( $this->old_user );

		parent::tearDown();
	}

	public function record_hook( $content, $user_id, $group_id, $activity_id ) {
		$this->hook_calls[] = $activity_id;
	}

	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	public function die_handler( $message ) {
		$this->last_response .= ob_get_clean();
		throw new WPAjaxDieContinueException( is_scalar( $message ) ? (string) $message : '' );
	}

	public function blocked_content() {
		return array(
			'too many links'  => array( 'https://example.com and https://example.org', 'You have posted too many links' ),
			'disallowed word' => array( 'hello forbiddenwordxyz', 'You have posted an inappropriate word.' ),
		);
	}

	private function post_update( $content, $args = array() ) {
		return groups_post_update(
			array_merge(
				array(
					'content'        => $content,
					'user_id'        => $this->member,
					'group_id'       => $this->group_id,
					'title_required' => false,
				),
				$args
			)
		);
	}

	private function assert_group_untouched() {
		$this->assertSame( array(), $this->hook_calls, 'bp_groups_posted_update should not fire for a failed post.' );
		$this->assertSame( self::LAST_ACTIVITY, groups_get_groupmeta( $this->group_id, 'last_activity' ) );
	}

	/**
	 * @dataProvider blocked_content
	 */
	public function test_blocked_post_returns_wp_error( $content, $message ) {
		$result = $this->post_update( $content, array( 'error_type' => 'wp_error' ) );

		$this->assertWPError( $result );
		$this->assertSame( $message, $result->get_error_message() );
		$this->assert_group_untouched();
	}

	/**
	 * @dataProvider blocked_content
	 */
	public function test_blocked_post_returns_false_by_default( $content ) {
		$this->assertFalse( $this->post_update( $content ) );
		$this->assert_group_untouched();
	}

	public function test_successful_post_updates_group_and_fires_hook() {
		$activity_id = $this->post_update( 'A normal group post' );

		$this->assertGreaterThan( 0, $activity_id );
		$this->assertSame( array( $activity_id ), $this->hook_calls );
		$this->assertNotSame( self::LAST_ACTIVITY, groups_get_groupmeta( $this->group_id, 'last_activity' ) );
	}

	/**
	 * @dataProvider blocked_content
	 */
	public function test_ajax_blocked_post_sends_moderation_message( $content, $message ) {
		if ( ! function_exists( 'bp_nouveau_ajax_post_update' ) ) {
			$this->markTestSkipped( 'bp-nouveau activity AJAX is not loaded.' );
		}

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ), 1 );

		$_POST    = wp_slash(
			array(
				'_wpnonce_post_update' => wp_create_nonce( 'post_update' ),
				'content'              => $content,
				'object'               => 'group',
				'item_id'              => $this->group_id,
				'privacy'              => 'public',
			)
		);
		$_REQUEST = $_POST;

		$this->last_response = '';
		$level               = ob_get_level();
		ob_start();
		try {
			bp_nouveau_ajax_post_update();
		} catch ( WPAjaxDieContinueException $e ) {
			// The handler ended through wp_send_json_*.
		}
		if ( ob_get_level() > $level ) {
			$this->last_response .= (string) ob_get_clean();
		}

		$json = json_decode( $this->last_response, true );

		$this->assertFalse( $json['success'] );
		$this->assertSame( $message, $json['data']['message'] );
		$this->assert_group_untouched();
	}
}
