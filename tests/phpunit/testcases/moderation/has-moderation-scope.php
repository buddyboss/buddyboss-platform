<?php
/**
 * Moderation loop scope — bp_has_moderation().
 *
 * The loop is run by the Blocked Members screen and by the shared AJAX template loader, which
 * renders `moderation/moderation-loop` for any action that posts `object=moderation`. It must only
 * give a member the members they blocked themselves, on every page and for every argument.
 *
 * @group moderation
 * @group moderation_loop
 */
class BB_Tests_Moderation_Has_Moderation_Scope extends BP_UnitTestCase {

	/**
	 * Member who blocks one member.
	 *
	 * @var int
	 */
	protected $member = 0;

	/**
	 * Member blocked by $member.
	 *
	 * @var int
	 */
	protected $blocked_by_member = 0;

	/**
	 * Member who blocks one member and reports an activity.
	 *
	 * @var int
	 */
	protected $other = 0;

	/**
	 * Member blocked by $other.
	 *
	 * @var int
	 */
	protected $blocked_by_other = 0;

	/**
	 * Activity reported by $other.
	 *
	 * @var int
	 */
	protected $reported_activity = 0;

	/**
	 * Site admin, who blocks one member.
	 *
	 * @var int
	 */
	protected $admin = 0;

	/**
	 * Member blocked by $admin.
	 *
	 * @var int
	 */
	protected $blocked_by_admin = 0;

	/**
	 * Member and page context replaced by a test.
	 *
	 * @var array
	 */
	protected $old_context = array();

	/**
	 * Create the members and their moderation records.
	 */
	public function set_up() {
		parent::set_up();

		$bp                = buddypress();
		$this->old_context = array(
			'displayed_user_id' => isset( $bp->displayed_user->id ) ? $bp->displayed_user->id : 0,
			'current_action'    => $bp->current_action,
		);

		// Member blocking and activity reporting are off by default.
		update_option( 'bpm_blocking_member_blocking', 1 );
		update_option( 'bpm_reporting_content_reporting', array( BP_Moderation_Activity::$moderation_type => 1 ) );

		$this->member            = self::factory()->user->create();
		$this->blocked_by_member = self::factory()->user->create();
		$this->other             = self::factory()->user->create();
		$this->blocked_by_other  = self::factory()->user->create();
		$this->admin             = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->blocked_by_admin  = self::factory()->user->create();

		$this->reported_activity = self::factory()->activity->create( array( 'user_id' => $this->blocked_by_other ) );

		$this->add_record( $this->member, $this->blocked_by_member, BP_Moderation_Members::$moderation_type );
		$this->add_record( $this->other, $this->blocked_by_other, BP_Moderation_Members::$moderation_type );
		$this->add_record( $this->other, $this->reported_activity, BP_Moderation_Activity::$moderation_type );
		$this->add_record( $this->admin, $this->blocked_by_admin, BP_Moderation_Members::$moderation_type );
	}

	/**
	 * Restore the page context and the AJAX hooks.
	 */
	public function tear_down() {
		$bp                     = buddypress();
		$bp->displayed_user->id = $this->old_context['displayed_user_id'];
		$bp->current_action     = $this->old_context['current_action'];

		remove_all_actions( 'wp_ajax_moderation_filter' );
		remove_all_actions( 'wp_ajax_nopriv_moderation_filter' );

		parent::tear_down();
	}

	/**
	 * Block a member or report content as a user.
	 *
	 * @param int    $user_id User who blocks or reports.
	 * @param int    $item_id Member or content ID.
	 * @param string $type    Moderation item type.
	 */
	protected function add_record( $user_id, $item_id, $type ) {
		self::set_current_user( $user_id );

		$moderation = bp_moderation_add(
			array(
				'content_id'   => $item_id,
				'content_type' => $type,
				'note'         => 'Test record',
			)
		);

		$this->assertNotEmpty( $moderation->id );
	}

	/**
	 * Run the loop and list what it holds as "type:item_id".
	 *
	 * @param array|string $args Loop arguments.
	 *
	 * @return array
	 */
	protected function loop_items( $args = '' ) {
		global $moderation_template;

		$found = bp_has_moderation( $args );
		$items = array();

		foreach ( (array) $moderation_template->moderations as $moderation ) {
			$items[] = $moderation->item_type . ':' . (int) $moderation->item_id;
		}

		sort( $items );

		$this->assertSame( ! empty( $items ), $found );

		return $items;
	}

	/**
	 * Every record of the fixture, as a moderator sees them.
	 *
	 * @return array
	 */
	protected function all_items() {
		$items = array(
			'user:' . $this->blocked_by_member,
			'user:' . $this->blocked_by_other,
			'user:' . $this->blocked_by_admin,
			'activity:' . $this->reported_activity,
		);

		sort( $items );

		return $items;
	}

	/**
	 * Away from the Blocked Members screen, as in an AJAX request sent from the members directory,
	 * a member still gets only the members they blocked.
	 */
	public function test_member_gets_only_own_blocks_on_any_page() {
		self::set_current_user( $this->member );

		$this->assertFalse( bp_is_my_profile() );
		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items() );
	}

	/**
	 * A `user_id` argument, which the AJAX query string builds from `scope=personal` on another
	 * member's profile, does not show that member's records.
	 */
	public function test_member_cannot_list_another_members_records() {
		self::set_current_user( $this->member );

		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items( array( 'user_id' => $this->other ) ) );
		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items( 'user_id=' . $this->other ) );
	}

	/**
	 * The loop feeds the Blocked Members table, so a member's content reports are not listed in it.
	 */
	public function test_member_gets_member_blocks_only() {
		self::set_current_user( $this->other );

		$this->assertSame( array( 'user:' . $this->blocked_by_other ), $this->loop_items() );
		$this->assertSame(
			array( 'user:' . $this->blocked_by_other ),
			$this->loop_items( array( 'in_types' => array( BP_Moderation_Activity::$moderation_type ) ) )
		);
	}

	/**
	 * A member who blocked nobody gets an empty loop, not everyone's records.
	 */
	public function test_member_without_blocks_gets_nothing() {
		self::set_current_user( $this->blocked_by_member );

		$this->assertSame( array(), $this->loop_items() );
	}

	/**
	 * A logged-out visitor gets nothing: user ID 0 would otherwise leave the query unlimited.
	 */
	public function test_guest_gets_nothing() {
		self::set_current_user( 0 );

		$this->assertSame( array(), $this->loop_items() );
		$this->assertSame( array(), $this->loop_items( array( 'user_id' => $this->other ) ) );
	}

	/**
	 * Users who can moderate keep the full list away from their own Blocked Members screen.
	 */
	public function test_moderator_keeps_the_full_list() {
		self::set_current_user( $this->admin );

		$this->assertTrue( bp_current_user_can( 'bp_moderate' ) );
		$this->assertSame( $this->all_items(), $this->loop_items() );
	}

	/**
	 * On their own Blocked Members screen a moderator gets the members they blocked, like any member.
	 */
	public function test_moderator_gets_own_blocks_on_own_blocked_members_screen() {
		self::set_current_user( $this->admin );

		$bp                     = buddypress();
		$bp->displayed_user->id = $this->admin;
		$bp->current_action     = 'blocked-members';

		$this->assertTrue( bp_is_my_profile() );
		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items() );
	}

	/**
	 * The loader is registered for logged-in users only.
	 */
	public function test_moderation_filter_is_not_registered_for_guests() {
		global $wp_filter;

		$file = buddypress()->plugin_dir . 'bp-templates/bp-nouveau/includes/moderation/ajax.php';
		$this->assertFileExists( $file );

		remove_all_actions( 'wp_ajax_moderation_filter' );
		remove_all_actions( 'wp_ajax_nopriv_moderation_filter' );

		// The file hooks a closure to `admin_init` that registers the actions: run that closure only.
		require $file;

		$ran = false;
		foreach ( $wp_filter['admin_init']->callbacks[12] as $key => $callback ) {
			if ( ! $callback['function'] instanceof Closure ) {
				continue;
			}

			$reflection = new ReflectionFunction( $callback['function'] );
			if ( realpath( $file ) !== realpath( $reflection->getFileName() ) ) {
				continue;
			}

			call_user_func( $callback['function'] );
			unset( $wp_filter['admin_init']->callbacks[12][ $key ] );
			$ran = true;
		}

		$this->assertTrue( $ran );
		$this->assertNotFalse( has_action( 'wp_ajax_moderation_filter', 'bp_nouveau_ajax_object_template_loader' ) );
		$this->assertFalse( has_action( 'wp_ajax_nopriv_moderation_filter' ) );
	}
}
