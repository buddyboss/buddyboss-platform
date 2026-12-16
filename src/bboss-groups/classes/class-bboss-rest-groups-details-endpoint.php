<?php
/**
 * BP REST: BBoss_REST_Groups_Details_Endpoint class
 *
 * @package BuddyBoss
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Groups Details endpoints.
 *
 * @since 0.1.0
 */
class BBoss_REST_Groups_Details_Endpoint extends WP_REST_Controller {

	/**
	 * BBoss_REST_Groups_Endpoint Instance.
	 *
	 * @var BBoss_REST_Groups_Endpoint
	 */
	protected $groups_endpoint;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->namespace       = bboss_rest_namespace() . '/' . bboss_rest_version();
		$this->rest_base       = bboss()->groups->id;
		$this->groups_endpoint = new BBoss_REST_Groups_Endpoint();
	}

	/**
	 * Register the component routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/details',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->get_collection_params(),
				),
				'schema' => array( $this, 'get_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/detail',
			array(
				'args'   => array(
					'id' => array(
						'description' => __( 'A unique numeric ID for the Group.', 'buddyboss' ),
						'type'        => 'integer',
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'get_item_permissions_check' ),
				),
				'schema' => array( $this, 'get_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)/info',
			array(
				'args'   => array(
					'id' => array(
						'description' => __( 'A unique numeric ID for the Group.', 'buddyboss' ),
						'type'        => 'integer',
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_group_information' ),
					'permission_callback' => array( $this, 'get_group_information_permissions_check' ),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);
	}

	/**
	 * Retrieve groups details.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response | WP_Error List of groups object data.
	 * @since 0.1.0
	 *
	 * @api            {GET} /wp-json/buddyboss/v1/groups/details Groups Details
	 * @apiName        GetBBGroupsDetails
	 * @apiGroup       Groups
	 * @apiDescription Retrieve groups details(includes tabs and order_options)
	 * @apiVersion     1.0.0
	 *
	 * @apiParam {String=active,popular,newest,alphabetical} [type] Reorder group by type.
	 */
	public function get_items( $request ) {
		$retval = array();

		$retval['tabs']          = $this->get_groups_tabs( $request );
		$retval['order_options'] = function_exists( 'bboss_nouveau_get_component_filters' ) ? bboss_nouveau_get_component_filters( 'group', 'groups' ) : $this->bp_rest_legacy_get_group_component_filters();

		$response = rest_ensure_response( $retval );

		/**
		 * Fires after a list of groups details is fetched via the REST API.
		 *
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request  $request  The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_groups_get_items', $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to group details.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 */
	public function get_items_permissions_check( $request ) {
		$retval = new WP_Error(
			'bp_rest_component_required',
			__( 'Sorry, Groups component was not enabled.', 'buddyboss' ),
			array(
				'status' => '404',
			)
		);

		if ( bboss_is_active( 'groups' ) ) {
			$retval = true;
		}

		if (
			// @bbwt-com-start legacy-fallbacks
			bboss_rest_strict_access() &&
			// @bbwt-com-end legacy-fallbacks
			true === $retval && function_exists( 'bboss_rest_enable_private_network' ) && true === bboss_rest_enable_private_network() && ! is_user_logged_in()
		) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, Restrict access to only logged-in members.', 'buddyboss' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		/**
		 *  Filter the group details permissions check.
		 *
		 * @param bool|WP_Error   $retval  Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_group_details_get_items_permissions_check', $retval, $request );
	}

	/**
	 * Retrieve groups detail.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response | WP_Error List of groups object data.
	 * @since 0.1.0
	 *
	 * @api            {GET} /wp-json/buddyboss/v1/groups/:id/detail Group Detail
	 * @apiName        GetBBGroupsDetail
	 * @apiGroup       Groups
	 * @apiDescription Retrieve groups detail tabs.
	 * @apiVersion     1.0.0
	 * @apiPermission  LoggedInUser if the site is in Private Network.
	 * @apiParam {Number} id A unique numeric ID for the Group.
	 */
	public function get_item( $request ) {

		global $bp;

		$retval = array();
		$group  = $this->groups_endpoint->get_group_object( $request );

		if ( empty( $group->id ) ) {
			$retval = new WP_Error(
				'bp_rest_group_invalid_id',
				__( 'Invalid group ID.', 'buddyboss' ),
				array(
					'status' => 404,
				)
			);
		}

		/**
		 * Store temporary variable
		 */
		$url     = ( '/' . bboss_get_groups_root_slug() . '/' . bboss_get_group_slug( $group ) );
		$tempurl = ( ! empty( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
		$tmp_bp  = $bp;

		/**
		 * Group navigation tabs creation start
		 *
		 * Groups Navigation tab only setup on group page request so for fetch group tabs we need set group url as `REQUEST_URI` forcefully and
		 * Once our job done switch back to original url.
		 * With below process BuddyPress state might be change so we need to rest it once our job done.
		 *
		 * After set Group url forcefully we need to re-execute core hook which load component and setup tabs for given group.
		 */
		$_SERVER['REQUEST_URI'] = $url;

		// Fixes for the phpunit.
		add_filter( 'bp_loggedin_user_id', array( $this, 'bp_rest_get_displayed_user' ), 999 );
		add_filter( 'bp_displayed_user_id', array( $this, 'bp_rest_get_displayed_user' ), 999 );

		remove_action( 'bp_init', 'bb_moderation_load', 1 );
		remove_action( 'bp_init', 'bp_register_taxonomies', 2 );
		remove_action( 'bp_init', 'bp_register_post_types', 2 );
		remove_action( 'bp_init', 'bp_setup_title', 8 );
		remove_action( 'bp_init', 'bp_core_load_admin_bar_css', 12 );
		remove_action( 'bp_init', 'bp_add_rewrite_tags', 20 );
		remove_action( 'bp_init', 'bp_add_rewrite_rules', 30 );
		remove_action( 'bp_init', 'bp_add_permastructs', 40 );
		remove_action( 'bp_init', 'bp_init_background_updater', 50 );
		if ( function_exists( 'bboss_init_email_background_updater' ) ) {
			remove_action( 'bp_init', 'bb_init_email_background_updater', 51 );
		}
		if ( function_exists( 'bboss_init_notifications_background_updater' ) ) {
			remove_action( 'bp_init', 'bb_init_notifications_background_updater', 52 );
		}
		remove_all_actions( 'bp_actions' );

		/**
		 * Remove other hooks if needed.
		 */
		do_action( 'bp_rest_group_detail' );

		do_action( 'bp_init' );

		/**
		 * @since BuddyBoss 3.0.0
		 */
		do_action( 'bb_integration_rest_init' );

		// Deprecated: bp_ld_sync/init. Bridge for one release.
		do_action_deprecated(
			'bp_ld_sync/init',
			array(),
			'3.0.0',
			'bb_integration_rest_init'
		);

		do_action( 'bp_actions' );

		add_action( 'bp_init', 'bb_moderation_load', 1 );
		add_action( 'bp_init', 'bp_register_taxonomies', 2 );
		add_action( 'bp_init', 'bp_register_post_types', 2 );
		add_action( 'bp_init', 'bp_setup_title', 8 );
		add_action( 'bp_init', 'bp_core_load_admin_bar_css', 12 );
		add_action( 'bp_init', 'bp_add_rewrite_tags', 20 );
		add_action( 'bp_init', 'bp_add_rewrite_rules', 30 );
		add_action( 'bp_init', 'bp_add_permastructs', 40 );
		add_action( 'bp_init', 'bp_init_background_updater', 50 );
		if ( function_exists( 'bboss_init_email_background_updater' ) ) {
			add_action( 'bp_init', 'bb_init_email_background_updater', 51 );
		}
		if ( function_exists( 'bboss_init_notifications_background_updater' ) ) {
			add_action( 'bp_init', 'bb_init_notifications_background_updater', 52 );
		}

		$group_slug = $group->slug;

		$group_nav = bboss()->groups->nav;

		// if it's nouveau then let it order the tabs.
		if ( function_exists( 'bboss_nouveau_set_nav_item_order' ) ) {
			bboss_nouveau_set_nav_item_order( $group_nav, bboss_nouveau_get_appearance_settings( 'group_nav_order' ), $group_slug );
		}

		$navigation  = array();
		$default_tab = 'members';

		if ( function_exists( 'bboss_nouveau_get_appearance_settings' ) ) {
			$default_tab = bboss_nouveau_get_appearance_settings( 'group_default_tab' );
		}

		$nav_items = array();
		// Check if get_secondary method is exists.
		if ( ! empty( $group_nav ) && method_exists( $group_nav, 'get_secondary' ) ) {
			$nav_items = $group_nav->get_secondary(
				array(
					'parent_slug'     => $group_slug,
					'user_has_access' => true,
				)
			);
		}

		// The default tab may name a tab that is not registered (e.g. Videos or Documents
		// without BuddyBoss Add-ons); fall back to Members, as the group home page does.
		if ( ! empty( $nav_items ) && 'members' !== $default_tab ) {
			$nav_slugs = array();
			foreach ( $nav_items as $nav_item ) {
				$nav_slugs[] = $nav_item['slug'];
			}

			if ( ! in_array( $default_tab, $nav_slugs, true ) ) {
				$default_tab = 'members';
			}
		}

		if ( ! empty( $nav_items ) ) {
			foreach ( $nav_items as $nav ) {
				$nav = $nav->getArrayCopy();

				if ( 'public' !== $group->status && 'courses' === $nav['slug'] && ( ! bboss_groups_is_user_member( bboss_loggedin_user_id(), $group->id ) && ! bboss_current_user_can( 'bp_moderate' ) ) ) {
					continue;
				}

				$name = $nav['name'];
				$id   = $nav['slug'];

				// remove the count numbers.
				$name = preg_replace( '/^(.*)(<(.*)<\/(.*)>)/', '$1', $name );
				$name = trim( $name );

				$get_nav_count = $this->bp_rest_get_nav_count( $group, $nav );

				$tab = array(
					'id'              => $id,
					'title'           => $name,
					'count'           => ( $get_nav_count ? $get_nav_count : '' ),
					'position'        => $nav['position'],
					'default'         => false,
					'user_has_access' => $nav['user_has_access'],
					'link'            => $nav['link'],
					'children'        => '',
				);

				if ( $default_tab === $nav['slug'] ) {
					$tab['default'] = true;
				}

				$parent_slug = $group_slug;

				if ( 'admin' === $nav['slug'] ) {
					$parent_slug .= '_manage';
				} elseif ( 'invite' === $nav['slug'] ) {
					$parent_slug .= '_invite';
				} elseif ( 'photos' === $nav['slug'] ) {
					$parent_slug .= '_media';
				} elseif ( 'members' === $nav['slug'] ) {
					$parent_slug .= '_members';
				} elseif ( 'messages' === $nav['slug'] ) {
					$parent_slug .= '_messages';
				}

				$sub_navs = array();

				if ( $group_slug !== $parent_slug ) {
					$sub_items = $group_nav->get_secondary(
						array(
							'parent_slug'     => $parent_slug,
							'user_has_access' => true,
						)
					);

					if ( ! empty( $sub_items ) ) {
						foreach ( $sub_items as $sub_nav ) {
							$sub_nav = $sub_nav->getArrayCopy();

							$sub_name = $sub_nav['name'];
							$sub_id   = $sub_nav['slug'];

							// remove the count numbers.
							$sub_name = preg_replace( '/^(.*)(<(.*)<\/(.*)>)/', '$1', $sub_name );
							$sub_name = trim( $sub_name );

							$sub_navs[] = array(
								'id'              => $sub_id,
								'title'           => $sub_name,
								'count'           => $this->bp_rest_get_nav_count( $group, $sub_nav ),
								'position'        => $sub_nav['position'],
								'default'         => false,
								'user_has_access' => $sub_nav['user_has_access'],
								'link'            => $sub_nav['link'],
								'children'        => '',
							);
						}
					}
				}

				$tab['children'] = $sub_navs;
				$navigation[]    = apply_filters( 'bp_rest_group_tab_' . $id, $tab, $nav );
			}
		}

		$retval['tabs'] = apply_filters( 'bp_rest_group_tabs', $navigation );

		// Fixes for the phpunit.
		remove_filter( 'bp_displayed_user_id', array( $this, 'bp_rest_get_displayed_user' ), 999 );
		remove_filter( 'bp_loggedin_user_id', array( $this, 'bp_rest_get_displayed_user' ), 999 );

		/**
		 * Group navigation tabs creation End
		 *
		 * Switching back to original `REQUEST_URI` and BuddyPress stat.
		 */
		$_SERVER['REQUEST_URI'] = $tempurl;
		$bp                     = $tmp_bp;

		$response = rest_ensure_response( $retval );

		/**
		 * Fires after a list of groups details is fetched via the REST API.
		 *
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request  $request  The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_groups_get_item', $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to group details.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 */
	public function get_item_permissions_check( $request ) {
		$retval = true;

		if ( function_exists( 'bboss_rest_enable_private_network' ) && true === bboss_rest_enable_private_network() && ! is_user_logged_in() ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, Restrict access to only logged-in members.', 'buddyboss' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		if ( true === $retval && ! bboss_is_active( 'groups' ) ) {
			$retval = new WP_Error(
				'bp_rest_component_required',
				__( 'Sorry, Groups component was not enabled.', 'buddyboss' ),
				array(
					'status' => '404',
				)
			);
		}

		$group = $this->groups_endpoint->get_group_object( $request );
		if ( true === $retval && empty( $group->id ) ) {
			$retval = new WP_Error(
				'bp_rest_group_invalid_id',
				__( 'Invalid group ID.', 'buddyboss' ),
				array(
					'status' => 404,
				)
			);
		}

		$bb_group_status = ! empty( $group->id ) ? bboss_get_group_status( $group ) : '';

		if ( true === $retval && ! is_user_logged_in() && ( 'private' === $bb_group_status || 'hidden' === $bb_group_status ) ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you are not allowed to view group tabs.', 'buddyboss' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		// A hidden group must not confirm its own existence to a non-member: without
		// this the route answers 200 (with an empty tab list, which BP's nav access
		// control has already emptied) for any id a caller cares to walk, while a
		// non-existent id answers 404.
		//
		// Scoped to 'hidden' deliberately. A PRIVATE group is directory-visible by
		// design, and its only non-member tab is "Request Access" — the tab through
		// which a user joins. Refusing that would break the join flow rather than
		// protect anything, since BP already strips every other tab.
		if ( true === $retval && 'hidden' === $bb_group_status && ! $this->bb_can_view_restricted_group( $group ) ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you are not allowed to view group tabs.', 'buddyboss' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		/**
		 *  Filter the group detail permissions check.
		 *
		 * @param bool|WP_Error   $retval  Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_group_details_get_items_permissions_check', $retval, $request );
	}

	/**
	 * Check access for the group hover-card information endpoint.
	 *
	 * Runs the standard group permission check, then requires actual membership
	 * before releasing a private or hidden group's payload. Membership, not merely
	 * being logged in, is what grants access: gating on is_user_logged_in() alone
	 * let any authenticated non-member enumerate a hidden group's name,
	 * description and member roster by walking group IDs.
	 *
	 * This lives on the /info route rather than in get_item_permissions_check()
	 * because the shared check also guards the released /detail route, where
	 * private groups must stay readable to logged-in non-members — a private
	 * group is listed in the directory with its name, description and member
	 * count, and only its *content* is restricted.
	 *
	 * @since 3.5.0
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 */
	public function get_group_information_permissions_check( $request ) {
		// Pin the target group to the route's own capture before any check runs.
		//
		// get_group_object() prefers a `group_id` request param over `id`, but this
		// route declares only `id` and get_group_information() reads `id` directly.
		// WP does not strip unregistered query params, so without this a caller could
		// aim every permission check at a public decoy
		// (`/groups/<hidden>/info?group_id=<public>`) and still be served the hidden
		// group named in the URL. Both must resolve to the same group.
		$request->set_param( 'group_id', (int) $request->get_param( 'id' ) );

		$retval = $this->get_item_permissions_check( $request );

		if ( is_wp_error( $retval ) || true !== $retval ) {
			return $retval;
		}

		$group = $this->groups_endpoint->get_group_object( $request );

		if ( empty( $group->id ) ) {
			return $retval;
		}

		$status = bboss_get_group_status( $group );

		if ( ( 'private' === $status || 'hidden' === $status ) && ! $this->bb_can_view_restricted_group( $group ) ) {
			return new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you are not allowed to view group tabs.', 'buddyboss' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		return $retval;
	}

	/**
	 * Whether the current user may read a private or hidden group's details.
	 *
	 * @since 3.5.0
	 *
	 * @param BBoss_Groups_Group $group Group object.
	 *
	 * @return bool
	 */
	protected function bb_can_view_restricted_group( $group ) {
		if ( ! is_user_logged_in() || empty( $group->id ) ) {
			return false;
		}

		if ( bboss_current_user_can( 'bp_moderate' ) ) {
			return true;
		}

		$user_id = bboss_loggedin_user_id();

		return (
			bboss_groups_is_user_member( $user_id, $group->id )
			|| bboss_groups_is_user_mod( $user_id, $group->id )
			|| bboss_groups_is_user_admin( $user_id, $group->id )
			// An outstanding invitation must stay actionable, otherwise the invitee
			// cannot open the hidden group they were invited to.
			|| ( function_exists( 'bboss_groups_is_user_invited' ) && bboss_groups_is_user_invited( $user_id, $group->id ) )
		);
	}

	/**
	 * Get the group details schema, conforming to JSON Schema.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	public function get_item_schema() {
		$schema = array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'bp_groups_details',
			'type'       => 'object',
			'properties' => array(
				'tabs'          => array(
					'context'     => array( 'embed', 'view' ),
					'description' => __( 'Groups directory tabs.', 'buddyboss' ),
					'type'        => 'object',
					'readonly'    => true,
					'items'       => array(
						'type' => 'array',
					),
				),
				'order_options' => array(
					'context'     => array( 'embed', 'view' ),
					'description' => __( 'Groups order by options.', 'buddyboss' ),
					'type'        => 'array',
					'readonly'    => true,
				),
			),
		);

		/**
		 * Filters the group details schema.
		 *
		 * @param array $schema The endpoint schema.
		 */
		return apply_filters( 'bp_rest_group_schema', $this->add_additional_fields_schema( $schema ) );
	}

	/**
	 * Get the query params for collections of plugins.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	public function get_collection_params() {
		$params = array(
			'type' => array(
				'description'       => __( 'Filter by.. active(Last Active), popular(Most Members), newest(Newly Created), alphabetical(Alphabetical)', 'buddyboss' ),
				'type'              => 'string',
				'default'           => 'active',
				'enum'              => array( 'active', 'popular', 'newest', 'alphabetical' ),
				'validate_callback' => 'rest_validate_request_arg',
			),
		);

		/**
		 * Filters the collection query params.
		 *
		 * @param array $params Query params.
		 */
		return apply_filters( 'bp_rest_groups_details_collection_params', $params );
	}

	/**
	 * Get Groups tabs.
	 *
	 * @param WP_REST_Request $request The request sent to the API.
	 *
	 * @return array
	 */
	public function get_groups_tabs( $request ) {
		$type = $request->get_param( 'type' );
		$tabs = array();

		$tabs_items = function_exists( 'bboss_nouveau_get_groups_directory_nav_items' ) ? bboss_nouveau_get_groups_directory_nav_items() : $this->bp_rest_legacy_get_groups_directory_nav_items();

		if ( ! empty( $tabs_items ) ) {
			foreach ( $tabs_items as $key => $item ) {
				$tabs[ $key ]['title']    = $item['text'];
				$tabs[ $key ]['position'] = $item['position'];
				$tabs[ $key ]['slug']     = $item['slug'];
				$tabs[ $key ]['count']    = ! empty( $item['count'] ) ? $this->get_group_tab_count( $item['slug'], $type ) : '';
			}
		}

		return $tabs;
	}

	/**
	 * Legacy template group directory navigation support added.
	 *
	 * @return mixed|void
	 */
	public function bp_rest_legacy_get_groups_directory_nav_items() {
		$enable_count = function_exists( 'bboss_enable_content_counts' ) ? bboss_enable_content_counts() : true;
		$nav_items    = array();

		$nav_items['all'] = array(
			'text'     => __( 'All Groups', 'buddyboss' ),
			'slug'     => 'all',
			'position' => 5,
		);
		if ( $enable_count ) {
			$nav_items['all']['count'] = bboss_get_total_group_count();
		}

		if ( is_user_logged_in() ) {

			$my_groups_count = bboss_get_total_group_count_for_user( bboss_loggedin_user_id() );

			// If the user has groups create a nav item.
			if ( $my_groups_count ) {
				$nav_items['personal'] = array(
					'text'     => __( 'My Groups', 'buddyboss' ),
					'slug'     => 'personal', // slug is used because BP_Core_Nav requires it, but it's the scope.
					'position' => 15,
				);

				if ( $enable_count ) {
					$nav_items['personal']['count'] = $my_groups_count;
				}
			}

			// If the user can create groups, add the create nav.
			if ( bboss_user_can_create_groups() ) {
				$nav_items['create'] = array(
					'text'     => __( 'Create a Group', 'buddyboss' ),
					'slug'     => 'create', // slug is used because BP_Core_Nav requires it, but it's the scope.
					'count'    => false,
					'position' => 999,
				);
			}
		}

		unset( $enable_count );

		return apply_filters( 'bp_rest_legacy_get_groups_directory_nav_items', $nav_items );
	}

	/**
	 * Get group count for the tab.
	 *
	 * @param sting  $slug Group tab object slug.
	 * @param string $type Active, newest, alphabetical, random, popular.
	 *
	 * @return int
	 */
	protected function get_group_tab_count( $slug, $type ) {
		$count   = 0;
		$user_id = ( ! empty( get_current_user_id() ) ? get_current_user_id() : false );
		switch ( $slug ) {
			case 'all':
				$args = array( 'type' => $type );
				if ( is_user_logged_in() ) {
					$args['show_hidden'] = true;
				}
				$groups = bboss_groups_get_groups( $args );
				if ( ! empty( $groups ) && isset( $groups['total'] ) ) {
					$count = $groups['total'];
				}
				break;
			case 'personal':
				$groups = bboss_groups_get_groups(
					array(
						'type'        => $type,
						'user_id'     => $user_id,
						'show_hidden' => true,
					)
				);
				if ( ! empty( $groups ) && isset( $groups['total'] ) ) {
					$count = $groups['total'];
				}
				break;
		}

		return bboss_core_number_format( $count );
	}

	/**
	 * Retrieve the count attribute for the current nav item.
	 *
	 * @param BBoss_Groups_Group $group Optional. Group object. Default: current group in loop.
	 * @param array           $nav   Navigation array.
	 *
	 * @return int The count attribute for the nav item.
	 */
	protected function bp_rest_get_nav_count( $group, $nav ) {
		$enable_count = function_exists( 'bboss_enable_content_counts' ) ? bboss_enable_content_counts() : true;
		if ( $enable_count ) {
			$nav_item = $nav['slug'];
			if ( 'members' === $nav_item || 'all-members' === $nav_item ) {
				$count = $group->total_member_count;
			} elseif ( 'subgroups' === $nav_item ) {
				$count = count( bboss_get_descendent_groups( $group->id, bboss_loggedin_user_id() ) );
			} elseif ( bboss_is_active( 'media' ) && bboss_is_group_media_support_enabled() && 'photos' === $nav_item && function_exists( 'bboss_is_group_media_support_enabled' ) ) {
				$count = bboss_media_get_total_group_media_count( $group->id );
			} elseif ( bboss_is_active( 'media' ) && bboss_is_group_albums_support_enabled() && 'albums' === $nav_item && function_exists( 'bboss_is_group_albums_support_enabled' ) ) {
				$count = bboss_media_get_total_group_album_count( $group->id );
			} elseif ( 'leaders' === $nav_item ) {
				$admins = bboss_groups_get_group_admins( $group->id );
				$mods   = bboss_groups_get_group_mods( $group->id );
				$count  = count( $admins ) + count( $mods );
				// @bbwt-com-start addons-media
			} elseif ( bboss_is_active( 'video' ) && bboss_is_group_video_support_enabled() && 'videos' === $nav_item ) {
				$count = bp_video_get_total_group_video_count( $group->id );
				// @bbwt-com-end addons-media
			}
		}

		unset( $enable_count );

		if ( ! isset( $count ) ) {
			return false;
		}

		return bboss_core_number_format( $count );
	}

	/**
	 * Legacy template group directory filter support added.
	 *
	 * @since 0.1.0
	 *
	 * @return array
	 */
	public function bp_rest_legacy_get_group_component_filters() {
		$filters_data = array();

		$filters_data['active']       = __( 'Last Active', 'buddyboss' );
		$filters_data['popular']      = __( 'Most Members', 'buddyboss' );
		$filters_data['newest']       = __( 'Newly Created', 'buddyboss' );
		$filters_data['alphabetical'] = __( 'Alphabetical', 'buddyboss' );

		return apply_filters( 'bp_rest_legacy_get_group_component_filters', $filters_data );
	}

	/**
	 * Set current and display user with current user.
	 *
	 * @param int $user_id The user id.
	 *
	 * @return int
	 */
	public function bp_rest_get_displayed_user( $user_id ) {
		return get_current_user_id();
	}

	/**
	 * Retrieve group information.
	 *
	 * @since 2.8.20
	 *
	 * @param WP_REST_Request $request The REST API request.
	 *
	 * @return WP_REST_Response|WP_Error Response containing group data or an error object.
	 */
	public function get_group_information( WP_REST_Request $request ) {
		$group_id = (int) $request->get_param( 'id' );

		if ( empty( $group_id ) ) {
			return new WP_Error(
				'bp_rest_group_id_required',
				__( 'Group ID is required', 'buddyboss' ),
				array( 'status' => 404 )
			);
		}

		$group = bboss_groups_get_group( $group_id );

		if ( empty( $group ) || empty( $group->id ) ) {
			return new WP_Error(
				'bp_rest_group_invalid_id',
				__( 'Invalid Group ID.', 'buddyboss' ),
				array( 'status' => 404 )
			);
		}

		$group_type_label = '';
		if (
			function_exists( 'bboss_disable_group_type_creation' ) &&
			function_exists( 'bboss_groups_get_group_type' ) &&
			function_exists( 'bboss_groups_get_group_type_object' ) &&
			true === bboss_disable_group_type_creation()
		) {
			$group_type = bboss_groups_get_group_type( $group->id );
			$group_type = bboss_groups_get_group_type_object( $group_type );

			$group_type_label = isset( $group_type->labels['singular_name'] )
				? wp_specialchars_decode( $group_type->labels['singular_name'] )
				: __( 'Group', 'buddyboss' );
		}

		$data = array(
			'id'                => $group->id,
			'link'              => bboss_get_group_permalink( $group ),
			'name'              => bboss_get_group_name( $group ),
			'status'            => bboss_get_group_status( $group ),
			'group_type_label'  => $group_type_label,
			/* translators: %s: human-readable time since the group was last active. */
			'last_activity'     => sprintf( esc_html__( 'Active %s', 'buddyboss' ), wp_kses_post( bboss_get_group_last_active( $group ) ) ),
			'members_count'     => bboss_groups_get_total_member_count( $group->id ),
			'avatar_urls'       => array(
				'thumb'      => bboss_core_fetch_avatar(
					array(
						'html'    => false,
						'object'  => 'group',
						'item_id' => $group->id,
						'type'    => 'thumb',
					)
				),
				'full'       => bboss_core_fetch_avatar(
					array(
						'html'    => false,
						'object'  => 'group',
						'item_id' => $group->id,
						'type'    => 'full',
					)
				),
				'is_default' => ! bboss_get_group_has_avatar( $group->id ),
			),
			'group_members'     => $this->prepare_group_members( $group->id ),
			'can_join'          => $this->groups_endpoint->bp_rest_user_can_join( $group ),
			'join_button'       => function_exists( 'bboss_get_group_join_button' ) ? bboss_get_group_join_button( $group ) : '',
			'group_members_url' => esc_url( bboss_get_group_permalink( $group ) . 'members' ),
		);

		$response = rest_ensure_response( $data );

		/**
		 * Fires after a group information is fetched via the REST API.
		 *
		 * @since 2.8.20
		 *
		 * @param BBoss_Groups_Group  $group    Fetched group.
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request  $request  The request sent to the API.
		 */
		do_action( 'bb_rest_groups_get_group_information', $group, $response, $request );

		return $response;
	}

	/**
	 * Fetch group members.
	 *
	 * @since 2.8.20
	 * @since 3.5.0 The default value of the $limit parameter changed from 3 to 9,
	 *                    and the member query type changed from 'active' to 'last_joined'
	 *                    so never-active members still appear in the avatar strip.
	 *
	 * @param int $group_id The ID of the group.
	 * @param int $limit    The maximum number of items to be returned in the result set. Default is 9.
	 *
	 * @return array|null An array of group member data, or null if no members are found.
	 */
	protected function prepare_group_members( $group_id, $limit = 9 ) {

		if ( empty( $group_id ) ) {
			return null;
		}

		/**
		 * Filters the number of recent member avatars shown on the group hover card.
		 *
		 * The acceptance criteria for the hover card cap this at 9 (the 10th slot is an
		 * ellipsis linking to the group's members page). Exposed as a filter so third
		 * parties can adjust the count without a core edit.
		 *
		 * @since 3.5.0
		 *
		 * @param int $limit    Number of avatars. Default 9. Values below 1 are clamped to 1.
		 * @param int $group_id The group ID.
		 */
		$limit = max( 1, (int) apply_filters( 'bb_group_card_members_limit', $limit, $group_id ) );

		// Cap the candidate id list before BP_User_Query builds its IN()/FIELD()
		// clauses — without this both clauses span every member of the group
		// (BP_Group_Member_Query fetches all ids first and per_page only limits
		// the final user query). The ids arrive last-joined-first, so the strip's
		// candidates are the head of the list; the 3x buffer leaves room for
		// members that BP_User_Query's moderation filtering removes.
		$bb_cap_member_ids = function ( $group_member_ids ) use ( $limit ) {
			return array_slice( (array) $group_member_ids, 0, max( 30, $limit * 3 ) );
		};
		add_filter( 'bp_group_member_query_group_member_ids', $bb_cap_member_ids, 999 );

		try {
			// 'last_joined' (not 'active') — the 'active' type drops members with no
			// last_activity record, which can empty the strip on communities with
			// imported or not-yet-logged-in members. Organizers/moderators are included
			// to match the group directory's member stack (bb_groups_loop_members()).
			$members = bboss_groups_get_group_members(
				array(
					'group_id'            => $group_id,
					'per_page'            => $limit,
					'page'                => 1,
					'type'                => 'last_joined',
					'exclude_admins_mods' => false,
				)
			);
		} finally {
			// The cap must never leak into later group-member queries in the request.
			remove_filter( 'bp_group_member_query_group_member_ids', $bb_cap_member_ids, 999 );
		}

		if ( empty( $members['members'] ) ) {
			return null;
		}

		$member_data = array();

		foreach ( $members['members'] as $member ) {
			$avatar_full = bboss_core_fetch_avatar(
				array(
					'item_id' => $member->user_id,
					'html'    => false,
					'type'    => 'full',
				)
			);

			$member_data[] = array(
				'id'          => $member->user_id,
				'link'        => bboss_core_get_user_domain( $member->user_id ),
				// ENT_QUOTES, as the groups and members endpoints do: the resolver escapes at priority
				// 10 and decodes at 16 with the default ENT_NOQUOTES, which leaves `&#039;` standing.
				'name'        => wp_specialchars_decode( (string) bboss_core_get_user_displayname( $member->user_id ), ENT_QUOTES ),
				'avatar_urls' => array(
					'full'       => $avatar_full,
					'thumb'      => bboss_core_fetch_avatar(
						array(
							'item_id' => $member->user_id,
							'html'    => false,
							'type'    => 'thumb',
						)
					),
					'is_default' => $this->bb_is_default_avatar_url( $avatar_full, $member->user_id ),
				),
			);
		}

		return $member_data;
	}

	/**
	 * Whether an avatar URL is the member's default (i.e. not an uploaded avatar).
	 *
	 * URL-based port of bboss_get_user_has_avatar()'s path tests: uploaded avatars are
	 * served from /avatars/{user_id}/ while auto-generated defaults live under
	 * /default/{user_id}/. Testing the already-fetched URL avoids the extra
	 * bboss_core_fetch_avatar() call the canonical helper issues per member.
	 *
	 * @since 3.5.0
	 *
	 * @param string $avatar_url Avatar URL from a bp_core_fetch_avatar( html=false ) call.
	 * @param int    $user_id    Member ID the URL was fetched for.
	 *
	 * @return bool True when the URL is not the member's own uploaded avatar.
	 */
	protected function bb_is_default_avatar_url( $avatar_url, $user_id ) {
		$has_uploaded = ( false !== strpos( $avatar_url, '/' . $user_id . '/' ) )
			&& ( false === strpos( $avatar_url, '/default/' . $user_id . '/' ) );

		return ! $has_uploaded;
	}

}

// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename names of this file's classes (decision 0013): declared
// here, guarded on the renamed declaration, so each old name exists exactly when the new one does.
if ( ( class_exists( 'BBoss_REST_Groups_Details_Endpoint', false ) || interface_exists( 'BBoss_REST_Groups_Details_Endpoint', false ) || trait_exists( 'BBoss_REST_Groups_Details_Endpoint', false ) ) && ! class_exists( 'BP_REST_Groups_Details_Endpoint', false ) && ! interface_exists( 'BP_REST_Groups_Details_Endpoint', false ) ) {
	class_alias( 'BBoss_REST_Groups_Details_Endpoint', 'BP_REST_Groups_Details_Endpoint' ); // Backward-compatible name (also declared by another BuddyBoss product).
}
// @bbwt-com-end compat-layer
