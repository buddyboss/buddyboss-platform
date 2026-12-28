<?php
/**
 * PROD-11150: the AJAX list loader takes the member or group from the Referer, so its
 * notification and group loops follow the access rules of the pages they refresh.
 * The group message member list follows the same group rule.
 *
 * @group core
 * @group PROD-11150
 */
class BB_Tests_Core_Template_BbObjectTemplateLoaderAccess extends BP_UnitTestCase {

	protected $owner;
	protected $admin;
	protected $organizer;
	protected $moderator;
	protected $member;
	protected $stranger;
	protected $private_group;
	protected $public_group;

	/**
	 * Empty file loaded in place of the loop: these tests check access, not the loop markup.
	 *
	 * @var string
	 */
	protected $template;

	/**
	 * Globals replaced by a test.
	 *
	 * @var array
	 */
	protected $old_context = array();

	public function setUp(): void {
		parent::setUp();

		$this->owner     = self::factory()->user->create();
		$this->organizer = self::factory()->user->create();
		$this->moderator = self::factory()->user->create();
		$this->member    = self::factory()->user->create();
		$this->stranger  = self::factory()->user->create();
		$this->admin     = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$this->grant_super_admin( $this->admin );

		$this->private_group = self::factory()->group->create(
			array(
				'creator_id' => $this->organizer,
				'status'     => 'private',
			)
		);
		$this->public_group  = self::factory()->group->create(
			array(
				'creator_id' => $this->organizer,
				'status'     => 'public',
			)
		);
		self::add_user_to_group( $this->member, $this->private_group );
		self::add_user_to_group( $this->moderator, $this->private_group, array( 'is_mod' => 1 ) );

		$bp                = buddypress();
		$this->old_context = array(
			'request_method'    => isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET',
			'current_component' => $bp->current_component,
			'current_action'    => $bp->current_action,
			'displayed_user_id' => isset( $bp->displayed_user->id ) ? $bp->displayed_user->id : 0,
			'current_group'     => isset( $bp->groups->current_group ) ? $bp->groups->current_group : null,
			'is_item_admin'     => isset( $bp->is_item_admin ) ? $bp->is_item_admin : false,
		);

		$this->template = tempnam( sys_get_temp_dir(), 'bb-loader' );
		add_filter( 'bp_nouveau_object_template_path', array( $this, 'template_path' ) );
	}

	public function tearDown(): void {
		remove_filter( 'bp_nouveau_object_template_path', array( $this, 'template_path' ) );
		wp_delete_file( $this->template );

		$bp                        = buddypress();
		$_SERVER['REQUEST_METHOD'] = $this->old_context['request_method'];
		$bp->current_component     = $this->old_context['current_component'];
		$bp->current_action        = $this->old_context['current_action'];
		$bp->displayed_user->id    = $this->old_context['displayed_user_id'];
		$bp->groups->current_group = $this->old_context['current_group'];
		$bp->is_item_admin         = $this->old_context['is_item_admin'];

		$this->restore_admins();

		parent::tearDown();
	}

	public function template_path() {
		return $this->template;
	}

	/**
	 * Run the loader the way admin-ajax.php does once the Referer has set the context.
	 *
	 * @param int    $user_id  Current user.
	 * @param string $object   Posted object.
	 * @param string $template Posted template.
	 * @param array  $context  Component, action, displayed member, group and item-admin flag.
	 *
	 * @return bool The loader's success flag.
	 */
	protected function load( $user_id, $object, $template, $context ) {
		$this->set_current_user( $user_id );

		$bp                        = buddypress();
		$bp->current_component     = $context['component'];
		$bp->current_action        = $context['action'];
		$bp->displayed_user->id    = isset( $context['displayed'] ) ? $context['displayed'] : 0;
		$bp->groups->current_group = ! empty( $context['group'] ) ? new BP_Groups_Group( $context['group'] ) : null;
		$bp->is_item_admin         = ! empty( $context['item_admin'] );

		$_POST = array(
			'object'   => $object,
			'nonce'    => wp_create_nonce( 'bp_nouveau_' . $object ),
			'template' => $template,
		);

		return $this->ajax( 'bp_nouveau_ajax_object_template_loader' );
	}

	/**
	 * Run an AJAX handler and read its JSON answer.
	 *
	 * @param callable $handler AJAX handler.
	 *
	 * @return bool The handler's success flag.
	 */
	protected function ajax( $handler ) {
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$die_handler = function () {
			return function () {
				throw new WPDieException( 'ajax' );
			};
		};
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', $die_handler );

		$level = ob_get_level();
		ob_start();
		try {
			call_user_func( $handler );
		} catch ( WPDieException $e ) {
			unset( $e );
		} finally {
			// Some handlers leave their own buffers open, as they exit in production.
			$output = '';
			while ( ob_get_level() > $level ) {
				$output = ob_get_clean() . $output;
			}
			remove_filter( 'wp_doing_ajax', '__return_true' );
			remove_filter( 'wp_die_ajax_handler', $die_handler );
		}

		$response = json_decode( $output, true );

		// A crash or stray output must not pass as a refusal.
		$this->assertIsArray( $response, 'The handler did not answer with JSON: ' . $output );

		return $response['success'];
	}

	/**
	 * A notifications request sent from a member's Notifications page.
	 */
	protected function notifications( $user_id, $displayed_user_id ) {
		return $this->load(
			$user_id,
			'members',
			'member_notifications',
			array(
				// Not 'unread': that count reads the query the real loop template builds.
				'component' => 'notifications',
				'action'    => 'read',
				'displayed' => $displayed_user_id,
			)
		);
	}

	/**
	 * A group list request sent from a group page, as the groups component sets it up.
	 */
	protected function group_list( $user_id, $group_id, $template ) {
		$item_admin = bp_user_can( $user_id, 'bp_moderate' ) || groups_is_user_admin( $user_id, $group_id );

		return $this->load(
			$user_id,
			'group_requests' === $template ? 'groups' : 'members',
			$template,
			array(
				'component'  => 'groups',
				'action'     => 'members',
				'group'      => $group_id,
				'item_admin' => $item_admin,
			)
		);
	}

	/**
	 * Any other list a group page loads, such as its photos, videos or documents.
	 * The members object stands in for them: the group check does not depend on the object.
	 *
	 * @param int $user_id  Current user.
	 * @param int $group_id Group of the page.
	 *
	 * @return bool The loader's success flag.
	 */
	protected function group_page_list( $user_id, $group_id ) {
		return $this->load(
			$user_id,
			'members',
			'',
			array(
				'component' => 'groups',
				'action'    => 'photos',
				'group'     => $group_id,
			)
		);
	}

	/**
	 * The member list of the group message screen, which takes the group from the request.
	 *
	 * @param int $user_id  Current user.
	 * @param int $group_id Posted group.
	 *
	 * @return bool The handler's success flag.
	 */
	protected function message_members_listing( $user_id, $group_id ) {
		$this->set_current_user( $user_id );

		$_POST = array(
			'action' => 'groups_get_group_members_listing',
			'nonce'  => wp_create_nonce( 'retrieve_group_members' ),
			'group'  => $group_id,
			'page'   => 1,
		);

		add_filter( 'bp_disable_group_messages', '__return_true' );
		$success = $this->ajax( 'bp_nouveau_ajax_groups_get_group_members_listing' );
		remove_filter( 'bp_disable_group_messages', '__return_true' );

		return $success;
	}

	public function test_notifications_refused_to_guest_and_other_members() {
		$this->assertFalse( $this->notifications( 0, $this->owner ) );
		$this->assertFalse( $this->notifications( $this->stranger, $this->owner ) );
	}

	public function test_notifications_allowed_for_owner_and_site_admin() {
		$this->assertTrue( $this->notifications( $this->owner, $this->owner ) );
		$this->assertTrue( $this->notifications( $this->admin, $this->owner ) );
	}

	public function test_notifications_need_a_member_page() {
		$this->assertFalse( $this->notifications( $this->owner, 0 ) );
	}

	public function test_private_group_members_refused_to_guest_and_non_member() {
		foreach ( array( 'group_members', 'groups/single/members' ) as $template ) {
			$this->assertFalse( $this->group_list( 0, $this->private_group, $template ), $template );
			$this->assertFalse( $this->group_list( $this->stranger, $this->private_group, $template ), $template );
		}
	}

	public function test_private_group_members_allowed_for_member_and_site_admin() {
		$this->assertTrue( $this->group_list( $this->member, $this->private_group, 'group_members' ) );
		$this->assertTrue( $this->group_list( $this->admin, $this->private_group, 'group_members' ) );
	}

	public function test_public_group_members_allowed_for_guest() {
		$this->assertTrue( $this->group_list( 0, $this->public_group, 'group_members' ) );
	}

	/**
	 * Moderators included: the Manage > Members and Requests pages are organizer-only too.
	 */
	public function test_manage_members_and_requests_refused_to_non_organizers() {
		foreach ( array( 'manage_group_members', 'group_requests' ) as $template ) {
			$this->assertFalse( $this->group_list( 0, $this->private_group, $template ), $template );
			$this->assertFalse( $this->group_list( $this->stranger, $this->private_group, $template ), $template );
			$this->assertFalse( $this->group_list( $this->member, $this->private_group, $template ), $template );
			$this->assertFalse( $this->group_list( $this->moderator, $this->private_group, $template ), $template );
		}
	}

	public function test_manage_members_and_requests_allowed_for_organizer_and_site_admin() {
		foreach ( array( 'manage_group_members', 'group_requests' ) as $template ) {
			$this->assertTrue( $this->group_list( $this->organizer, $this->private_group, $template ), $template );
			$this->assertTrue( $this->group_list( $this->admin, $this->private_group, $template ), $template );
		}
	}

	/**
	 * On their own profile a member is the item admin, which must not open a group's manage list.
	 */
	public function test_group_templates_need_a_group_page() {
		$profile = array(
			'component'  => 'profile',
			'action'     => 'public',
			'displayed'  => $this->member,
			'item_admin' => true,
		);

		$this->assertFalse( $this->load( $this->member, 'members', 'manage_group_members', $profile ) );
		$this->assertFalse( $this->load( $this->member, 'groups', 'group_requests', $profile ) );
		$this->assertFalse( $this->load( $this->member, 'members', 'group_members', $profile ) );
	}

	public function test_private_group_page_lists_refused_to_guest_and_non_member() {
		$this->assertFalse( $this->group_page_list( 0, $this->private_group ) );
		$this->assertFalse( $this->group_page_list( $this->stranger, $this->private_group ) );
	}

	public function test_private_group_page_lists_allowed_for_member_and_site_admin() {
		$this->assertTrue( $this->group_page_list( $this->member, $this->private_group ) );
		$this->assertTrue( $this->group_page_list( $this->admin, $this->private_group ) );
	}

	public function test_public_group_page_lists_allowed_for_guest() {
		$this->assertTrue( $this->group_page_list( 0, $this->public_group ) );
	}

	public function test_message_members_listing_refused_to_guest_and_non_member() {
		$this->assertFalse( $this->message_members_listing( 0, $this->private_group ) );
		$this->assertFalse( $this->message_members_listing( $this->stranger, $this->private_group ) );
		$this->assertFalse( $this->message_members_listing( $this->member, 0 ) );
	}

	public function test_message_members_listing_allowed_for_member_and_site_admin() {
		$this->assertTrue( $this->message_members_listing( $this->member, $this->private_group ) );
		$this->assertTrue( $this->message_members_listing( $this->admin, $this->private_group ) );
		$this->assertTrue( $this->message_members_listing( $this->stranger, $this->public_group ) );
	}

	public function test_directory_list_unchanged_for_guest() {
		$this->assertTrue(
			$this->load(
				0,
				'members',
				'',
				array(
					'component' => 'members',
					'action'    => 'all',
				)
			)
		);
	}
}
