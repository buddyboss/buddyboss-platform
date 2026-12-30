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
	 * Blocked-member name filter hooked by a test.
	 *
	 * @var callable|null
	 */
	protected $members_name_cb = null;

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

		remove_filter( 'wp_doing_ajax', '__return_true' );
		remove_filter( 'bb_moderation_has_blocked_label', array( $this, 'blocked_label' ) );
		if ( $this->members_name_cb ) {
			remove_filter( 'bp_core_get_user_displayname', $this->members_name_cb, 9999 );
		}
		unset( $_POST['object'] );

		parent::tear_down();
	}

	/**
	 * Show a member's settings page, as a full page load or as the referer of an AJAX request.
	 *
	 * @param int    $user_id Displayed member, 0 for no member page (an AJAX request without a referer).
	 * @param string $action  Current action.
	 */
	protected function go_to_page( $user_id, $action = '' ) {
		$bp                     = buddypress();
		$bp->displayed_user->id = $user_id;
		$bp->current_action     = $action;
	}

	/**
	 * Run the next loops in an AJAX request posting the given object to the template loader.
	 *
	 * @param string|array $loop_object Posted object.
	 */
	protected function start_ajax( $loop_object = 'moderation' ) {
		add_filter( 'wp_doing_ajax', '__return_true' );
		$_POST['object'] = $loop_object;
	}

	/**
	 * Send the posted values to the shared AJAX template loader and return what it answers.
	 *
	 * @param array $posted Posted values.
	 *
	 * @return string The JSON the loader sends.
	 */
	protected function loader_response( $posted ) {
		if ( ! function_exists( 'bp_nouveau_ajax_object_template_loader' ) ) {
			require_once buddypress()->plugin_dir . 'bp-templates/bp-nouveau/includes/ajax.php';
		}

		$_POST                     = $posted;
		$_SERVER['REQUEST_METHOD'] = 'POST';

		// The loader ends the request once it has answered: stop there and keep the answer.
		$stop = static function () {
			return static function () {
				throw new WPAjaxDieContinueException();
			};
		};

		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $stop );
		ob_start();

		try {
			bp_nouveau_ajax_object_template_loader();
			$answered = false;
		} catch ( WPAjaxDieContinueException $e ) {
			$answered = true;
		} finally {
			$response = ob_get_clean();

			remove_filter( 'wp_die_ajax_handler', $stop );
			remove_filter( 'wp_doing_ajax', '__return_true' );

			// Back to what the test suite starts every test with.
			$_POST                     = array();
			$_SERVER['REQUEST_METHOD'] = 'GET';
		}

		$this->assertTrue( $answered, 'The loader answers and ends the request.' );

		return $response;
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

	/**
	 * AC-1: on their own Blocked Members screen, a moderator's AJAX loop sent with the referer gives their own blocks.
	 */
	public function test_moderator_gets_own_blocks_in_ajax_from_own_screen() {
		self::set_current_user( $this->admin );
		$this->go_to_page( $this->admin, 'blocked-members' );
		$this->start_ajax();

		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items() );
	}

	/**
	 * AC-2: the Blocked Members AJAX loop sent without a referer gives a moderator their own blocks, whatever
	 * `user_id` the query string carries.
	 */
	public function test_moderator_gets_own_blocks_in_ajax_without_referer() {
		self::set_current_user( $this->admin );
		$this->go_to_page( 0 );
		$this->start_ajax();

		$this->assertFalse( bp_is_my_profile() );
		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items() );
		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items( array( 'user_id' => $this->other ) ) );
	}

	/**
	 * AC-3: on another member's Blocked Members screen a moderator gets their own blocks, on the full page load
	 * and in the AJAX loop.
	 */
	public function test_moderator_gets_own_blocks_on_another_members_screen() {
		self::set_current_user( $this->admin );
		$this->go_to_page( $this->other, 'blocked-members' );

		$this->assertFalse( bp_is_my_profile() );
		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items() );

		$this->start_ajax();
		$this->assertSame( array( 'user:' . $this->blocked_by_admin ), $this->loop_items() );
	}

	/**
	 * AC-4: a member gets their own blocks in the AJAX loop, with or without a referer, and on another
	 * member's Blocked Members screen.
	 */
	public function test_member_gets_own_blocks_in_ajax_and_on_another_members_screen() {
		self::set_current_user( $this->member );
		$this->go_to_page( $this->other, 'blocked-members' );

		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items() );

		$this->start_ajax();
		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items() );

		$this->go_to_page( 0 );
		$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items( array( 'user_id' => $this->other ) ) );
	}

	/**
	 * AC-5: a logged-out visitor gets nothing in the AJAX loop, with or without a referer.
	 */
	public function test_guest_gets_nothing_in_ajax() {
		self::set_current_user( 0 );
		$this->start_ajax();

		$this->assertSame( array(), $this->loop_items() );

		$this->go_to_page( $this->other, 'blocked-members' );
		$this->assertSame( array(), $this->loop_items( array( 'user_id' => $this->other ) ) );
	}

	/**
	 * AC-6: away from the Blocked Members screen and its AJAX loop, a moderator still gets the full list: on another
	 * settings screen, in an AJAX request for another object, and on a page whose action is not Blocked Members.
	 */
	public function test_moderator_keeps_the_full_list_away_from_blocked_members() {
		self::set_current_user( $this->admin );

		$this->go_to_page( $this->admin, 'general' );
		$this->assertSame( $this->all_items(), $this->loop_items() );

		$this->go_to_page( $this->other, 'general' );
		$this->assertSame( $this->all_items(), $this->loop_items() );

		// A Blocked Members action without a displayed member is not the Blocked Members screen.
		$this->go_to_page( 0, 'blocked-members' );
		$this->assertFalse( bp_is_user() );
		$this->assertSame( $this->all_items(), $this->loop_items() );

		$this->go_to_page( 0 );
		$this->start_ajax( 'members' );
		$this->assertSame( $this->all_items(), $this->loop_items() );

		// Outside AJAX a posted object does not matter.
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$_POST['object'] = 'moderation';
		$this->assertSame( $this->all_items(), $this->loop_items() );
	}

	/**
	 * Load More and search post `page` and `search_terms` with the AJAX loop: every page stays limited to the
	 * moderator's own blocks.
	 */
	public function test_moderator_ajax_pages_and_search_stay_limited_to_own_blocks() {
		$second_blocked = self::factory()->user->create();
		$this->add_record( $this->admin, $second_blocked, BP_Moderation_Members::$moderation_type );

		self::set_current_user( $this->admin );
		$this->go_to_page( 0 );
		$this->start_ajax();

		$own = array( 'user:' . $this->blocked_by_admin, 'user:' . $second_blocked );
		sort( $own );

		$page_one = $this->loop_items( 'page=1&per_page=1' );
		$page_two = $this->loop_items( 'page=2&per_page=1' );
		$pages    = array_merge( $page_one, $page_two );
		sort( $pages );

		$this->assertCount( 1, $page_one );
		$this->assertCount( 1, $page_two );
		$this->assertSame( $own, $pages );
		$this->assertSame( array(), $this->loop_items( 'page=3&per_page=1' ) );

		$this->assertSame( $own, $this->loop_items( 'search_terms=a&page=1' ) );
		$this->assertSame( $own, $this->loop_items( 'search_terms=a&page=1&user_id=' . $this->other ) );
	}

	/**
	 * Label used by the blocked-member name test, so the masking is visible.
	 *
	 * @return string
	 */
	public function blocked_label() {
		return 'Blocked Member';
	}

	/**
	 * A suspended member the viewer blocked is listed with their real name on every Blocked Members screen and in its
	 * AJAX loop, and keeps the suspended label everywhere else.
	 */
	public function test_suspended_blocked_member_name_on_blocked_members_screens() {
		self::set_current_user( $this->admin );

		$this->go_to_page( $this->admin, 'blocked-members' );
		$real_name = bp_core_get_user_displayname( $this->blocked_by_admin );

		BP_Suspend_Member::suspend_user( $this->blocked_by_admin );
		$this->assertTrue( bp_moderation_is_user_suspended( $this->blocked_by_admin ) );

		$label = bb_moderation_is_suspended_label( $this->blocked_by_admin );
		$this->assertNotSame( $label, $real_name );

		// Own screen, full load (unchanged).
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_admin ) );

		// Another member's Blocked Members screen.
		$this->go_to_page( $this->other, 'blocked-members' );
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_admin ) );

		// The AJAX loop, with and without a referer.
		$this->start_ajax();
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_admin ) );
		$this->go_to_page( 0 );
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_admin ) );

		// AJAX for another object, and outside AJAX with a stray posted object.
		$this->start_ajax( 'members' );
		$this->assertSame( $label, bp_core_get_user_displayname( $this->blocked_by_admin ) );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$_POST['object'] = 'moderation';
		$this->assertSame( $label, bp_core_get_user_displayname( $this->blocked_by_admin ) );
		unset( $_POST['object'] );

		// Other pages: another settings screen, a member page without the Blocked Members action, no member page.
		$this->go_to_page( $this->admin, 'general' );
		$this->assertSame( $label, bp_core_get_user_displayname( $this->blocked_by_admin ) );
		$this->go_to_page( $this->other, '' );
		$this->assertSame( $label, bp_core_get_user_displayname( $this->blocked_by_admin ) );
		$this->go_to_page( 0, 'blocked-members' );
		$this->assertSame( $label, bp_core_get_user_displayname( $this->blocked_by_admin ) );
	}

	/**
	 * The blocked-member label follows the same screens: the real name on every Blocked Members screen and in its AJAX
	 * loop, the label everywhere else.
	 */
	public function test_blocked_member_name_on_blocked_members_screens() {
		add_filter( 'bb_moderation_has_blocked_label', array( $this, 'blocked_label' ) );

		// Member blocking was off when the component loaded, so hook only the name filter under test.
		$members               = ( new ReflectionClass( 'BP_Moderation_Members' ) )->newInstanceWithoutConstructor();
		$this->members_name_cb = array( $members, 'get_the_author_name' );
		add_filter( 'bp_core_get_user_displayname', $this->members_name_cb, 9999, 2 );

		self::set_current_user( $this->member );
		$this->assertTrue( bp_moderation_is_user_blocked( $this->blocked_by_member ) );

		$this->go_to_page( $this->member, 'blocked-members' );
		$real_name = bp_core_get_user_displayname( $this->blocked_by_member );
		$this->assertNotSame( 'Blocked Member', $real_name );

		$this->go_to_page( $this->other, 'blocked-members' );
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_member ) );

		$this->go_to_page( 0 );
		$this->start_ajax();
		$this->assertSame( $real_name, bp_core_get_user_displayname( $this->blocked_by_member ) );

		$this->start_ajax( 'members' );
		$this->assertSame( 'Blocked Member', bp_core_get_user_displayname( $this->blocked_by_member ) );

		remove_filter( 'wp_doing_ajax', '__return_true' );
		unset( $_POST['object'] );
		$this->go_to_page( $this->member, 'general' );
		$this->assertSame( 'Blocked Member', bp_core_get_user_displayname( $this->blocked_by_member ) );
	}

	/**
	 * The screen check behind the loop scope and the name gates.
	 */
	public function test_blocked_members_screen_check() {
		$this->go_to_page( $this->admin, 'blocked-members' );
		$this->assertTrue( bb_moderation_is_blocked_members_screen() );

		$this->go_to_page( $this->other, 'blocked-members' );
		$this->assertTrue( bb_moderation_is_blocked_members_screen() );

		$this->go_to_page( $this->other, 'general' );
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );

		$this->go_to_page( 0, 'blocked-members' );
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );

		$this->go_to_page( 0 );
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );

		$_POST['object'] = 'moderation';
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );

		$this->start_ajax();
		$this->assertTrue( bb_moderation_is_blocked_members_screen() );

		$this->start_ajax( 'Moderation' );
		$this->assertTrue( bb_moderation_is_blocked_members_screen() );

		$this->start_ajax( 'members' );
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );

		$this->start_ajax( '' );
		$this->assertFalse( bb_moderation_is_blocked_members_screen() );
	}

	/**
	 * A request that posts a list as the object is not the Blocked Members loop, and member names still resolve in it.
	 *
	 * The name filters run the screen check on every name lookup of an AJAX request, so the check has to accept
	 * whatever a request posts.
	 */
	public function test_blocked_members_screen_check_with_a_posted_list() {
		self::set_current_user( $this->member );
		$this->go_to_page( 0 );

		// The names as a request that posts no object resolves them.
		$name        = bp_core_get_user_displayname( $this->other );
		$author_name = get_the_author_meta( 'display_name', $this->other );
		$this->assertNotEmpty( $name );
		$this->assertNotEmpty( $author_name );

		foreach ( array( array( 'moderation' ), array( 'a' => array( 'moderation' ) ) ) as $posted ) {
			$this->start_ajax( $posted );

			$this->assertFalse( bb_moderation_is_blocked_members_screen() );
			$this->assertSame( $name, bp_core_get_user_displayname( $this->other ) );
			$this->assertSame( $author_name, get_the_author_meta( 'display_name', $this->other ) );
			$this->assertSame( array( 'user:' . $this->blocked_by_member ), $this->loop_items() );
		}
	}

	/**
	 * The template loader answers a list posted as the object the way it answers a request without an object.
	 *
	 * Guests reach the loader through the directory actions, so they get the same answer.
	 */
	public function test_template_loader_answers_a_posted_list_like_a_missing_object() {
		foreach ( array( $this->member, 0 ) as $user_id ) {
			self::set_current_user( $user_id );
			$this->go_to_page( 0 );

			$without_object = $this->loader_response( array() );
			$this->assertSame( array( 'success' => false ), json_decode( $without_object, true ) );

			$this->assertSame( $without_object, $this->loader_response( array( 'object' => '' ) ) );
			$this->assertSame( $without_object, $this->loader_response( array( 'object' => array( 'members' ) ) ) );
			$this->assertSame( $without_object, $this->loader_response( array( 'object' => array( 'a' => array( 'moderation' ) ) ) ) );
			$this->assertSame(
				$without_object,
				$this->loader_response(
					array(
						'object' => array( 'moderation' ),
						'nonce'  => wp_create_nonce( 'bp_nouveau_moderation' ),
					)
				)
			);
		}
	}

	/**
	 * The template loader still renders the loop a string object names, and still refuses it without its nonce.
	 */
	public function test_template_loader_renders_the_loop_of_a_string_object() {
		self::set_current_user( $this->member );
		$this->go_to_page( 0 );

		$response = json_decode(
			$this->loader_response(
				array(
					'object' => 'moderation',
					'nonce'  => wp_create_nonce( 'bp_nouveau_moderation' ),
				)
			),
			true
		);

		$this->assertTrue( $response['success'] );
		$this->assertStringContainsString( bp_core_get_user_displayname( $this->blocked_by_member ), $response['data']['contents'] );
		$this->assertStringNotContainsString( bp_core_get_user_displayname( $this->blocked_by_other ), $response['data']['contents'] );

		// The object is still read as a slug, and a slashed value is the same object.
		$slashed = json_decode(
			$this->loader_response(
				array(
					'object' => 'Mod\\eration',
					'nonce'  => wp_create_nonce( 'bp_nouveau_moderation' ),
				)
			),
			true
		);
		$this->assertTrue( $slashed['success'] );

		$this->assertSame(
			array( 'success' => false ),
			json_decode( $this->loader_response( array( 'object' => 'moderation' ) ), true )
		);
		$this->assertSame(
			array( 'success' => false ),
			json_decode(
				$this->loader_response(
					array(
						'object' => 'no-such-component',
						'nonce'  => wp_create_nonce( 'bp_nouveau_no-such-component' ),
					)
				),
				true
			)
		);
	}
}
