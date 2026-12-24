<?php
/**
 * BP REST: BBoss_REST_Members_Endpoint class
 *
 * @package BuddyBoss
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * BuddyPress Members endpoints.
 *
 * @since 0.1.0
 */
class BBoss_REST_Members_Endpoint extends WP_REST_Users_Controller {

	/**
	 * Allow batch.
	 *
	 * @var true[] $allow_batch
	 */
	protected $allow_batch = array( 'v1' => true );

	/**
	 * Whether the `name` submitted with the request being served was dropped as a redaction echo.
	 *
	 * Set by prepare_item_for_database() and read once by prepare_item_for_response(), which turns
	 * it into a response header. Without it the write is invisible: after the value is dropped the
	 * member is re-prepared unchanged, so the client is handed back exactly the string it sent and
	 * cannot tell a save from a no-op.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @var bool
	 */
	protected $ignored_name_write = false;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->namespace = bboss_rest_namespace() . '/' . bboss_rest_version();
		$this->rest_base = 'members';
	}

	/**
	 * Register the component routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->get_collection_params(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'create_item_permissions_check' ),
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::CREATABLE ),
				),
				'allow_batch' => $this->allow_batch,
				'schema'      => array( $this, 'get_public_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>[\d]+)',
			array(
				'args'        => array(
					'id' => array(
						'description' => __( 'Unique identifier for the user.', 'buddyboss-community-social-network-groups-forums' ),
						'type'        => 'integer',
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'get_item_permissions_check' ),
					'args'                => array(
						'context' => $this->get_context_param( array( 'default' => 'view' ) ),
					),
					'allow_batch'         => $this->allow_batch,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'delete_item_permissions_check' ),
					'args'                => array(
						'id' => array(
							'required'    => true,
							'description' => __( 'A unique numeric ID for the Member.', 'buddyboss-community-social-network-groups-forums' ),
							'type'        => 'integer',
						),
					),
				),
				'allow_batch' => $this->allow_batch,
				'schema'      => array( $this, 'get_public_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/me',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_current_item' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'context' => $this->get_context_param( array( 'default' => 'view' ) ),
					),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_current_item' ),
					'permission_callback' => array( $this, 'update_current_item_permissions_check' ),
					'args'                => $this->get_endpoint_args_for_item_schema( WP_REST_Server::EDITABLE ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_current_item' ),
					'permission_callback' => array( $this, 'delete_current_item_permissions_check' ),
					'args'                => array(
						'force'    => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Required to be true, as users do not support trashing.', 'buddyboss-community-social-network-groups-forums' ),
						),
						'reassign' => array(
							'type'              => 'integer',
							'description'       => __( 'Reassign the deleted user\'s posts and links to this user ID.', 'buddyboss-community-social-network-groups-forums' ),
							'required'          => true,
							'sanitize_callback' => array( $this, 'check_reassign' ),
						),
					),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);

		// Registered from here, rather than from includes/filters.php, because that file is excluded
		// from the `grunt bp_rest` sync (Gruntfile.js `copy:bp_rest_core`) while this one is copied
		// into Platform - a site running Platform without this plugin has to get the header exposed
		// too, and it serves its own generated copy of this class.
		add_filter( 'rest_exposed_cors_headers', array( $this, 'expose_cors_headers' ) );
	}

	/**
	 * Let a browser client read the headers this endpoint answers with.
	 *
	 * A cross-origin reader - the web app, and anything else driven from a browser - is handed only
	 * the CORS-safelisted headers plus whatever `Access-Control-Expose-Headers` names. Without this
	 * the `X-BP-Ignored-Fields` header below is sent and then dropped by the user agent, so the one
	 * client that has to react to a dropped `name` write cannot see that it happened.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param string[] $expose_headers The list of response headers to expose.
	 * @return string[] The list with this endpoint's own headers added.
	 */
	public function expose_cors_headers( $expose_headers ) {
		$expose_headers = (array) $expose_headers;

		// `rest_api_init` can fire more than once in a process - the REST test harness rebuilds the
		// server for every test - and each pass hooks a fresh instance, so guard against listing
		// the same header twice.
		if ( ! in_array( 'X-BP-Ignored-Fields', $expose_headers, true ) ) {
			$expose_headers[] = 'X-BP-Ignored-Fields';
		}

		return $expose_headers;
	}

	/**
	 * Retrieve users.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response | WP_Error
	 * @since 0.1.0
	 *
	 * @api            {GET} /wp-json/buddyboss/v1/members Get Members
	 * @apiName        GetBBMembers
	 * @apiGroup       Members
	 * @apiDescription Retrieve Members
	 * @apiVersion     1.0.0
	 * @apiPermission  LoggedInUser if the site is in Private Network. context=edit requires the list_users capability.
	 * @apiParam {Number} [page=1] Current page of the collection.
	 * @apiParam {Number} [per_page=10] Maximum number of items to be returned in result set.
	 * @apiParam {String} [search] Limit results to those matching a string.
	 * @apiParam {String=active,newest,alphabetical,random,online,popular,include} [type=newest] Shorthand for certain orderby/order combinations.
	 * @apiParam {Number} [user_id] Limit results to friends of a user.
	 * @apiParam {Arrays} [user_ids] Pass IDs of users to limit result set.
	 * @apiParam {Array} [include] Ensure result set includes specific IDs.
	 * @apiParam {Array} [exclude] Ensure result set excludes specific IDs.
	 * @apiParam {String} [member_type] Limit results set to certain type(s).
	 * @apiParam {String} [xprofile] Limit results set to a certain xProfile field.
	 * @apiParam {Array} [bp_ps_search] Profile Search form field data(s).
	 * @apiParam {String=all,personal,following,followers} [scope=all] Limit result set to items with a specific scope.
	 */
	public function get_items( $request ) {
		$args = array(
			'type'           => $request['type'],
			'user_id'        => $request['user_id'],
			'user_ids'       => $request['user_ids'],
			'xprofile_query' => $request['xprofile'],
			'include'        => $request['include'],
			'exclude'        => $request['exclude'],
			'member_type'    => $request['member_type'],
			'search_terms'   => $request['search'],
			'per_page'       => $request['per_page'],
			'page'           => $request['page'],
		);

		if ( empty( $request['user_ids'] ) ) {
			$args['user_ids'] = false;
		}

		if ( empty( $request['exclude'] ) ) {
			$args['exclude'] = false;
		}

		if ( empty( $request['include'] ) ) {
			$args['include'] = false;
		}

		if ( empty( $request['xprofile'] ) ) {
			$args['xprofile_query'] = false;
		}

		if ( empty( $request['member_type'] ) ) {
			$args['member_type'] = '';
		}

		if ( ! empty( $request['scope'] ) && 'all' !== $request['scope'] ) {
			if ( 'following' === $request['scope'] ) {
				$user_id       = ( ! empty( $request['user_id'] ) ? (int) $request['user_id'] : get_current_user_id() );
				$following_ids = $this->rest_bp_get_following_ids( array( 'user_id' => $user_id ) );
				if ( ! empty( $following_ids ) ) {
					$args['include'] = $following_ids;
					unset( $args['user_id'] );
				} else {
					$response = rest_ensure_response( array() );

					return bboss_rest_response_add_total_headers( $response, 0, $args['per_page'] );
				}
			}

			if ( 'followers' === $request['scope'] ) {
				$user_id       = ( ! empty( $request['user_id'] ) ? (int) $request['user_id'] : get_current_user_id() );
				$followers_ids = $this->rest_bp_get_follower_ids( array( 'user_id' => $user_id ) );
				if ( ! empty( $followers_ids ) ) {
					$args['include'] = $followers_ids;
					unset( $args['user_id'] );
				} else {
					$response = rest_ensure_response( array() );

					return bboss_rest_response_add_total_headers( $response, 0, $args['per_page'] );
				}
			}

			if ( 'personal' === $request['scope'] ) {
				$args['user_id'] = ( ! empty( $request['user_id'] ) ? (int) $request['user_id'] : get_current_user_id() );
			}
		}

		if ( ! empty( $request['bp_ps_search'] ) ) {
			$results = $this->rest_bp_ps_search( $request['bp_ps_search'] );
			if ( $results['validated'] ) {
				$users = $results['users'];

				if ( isset( $args['include'] ) && ! empty( $args['include'] ) ) {
					$included = explode( ',', $args['include'] );
					$users    = array_intersect( $users, $included );
					if ( count( $users ) === 0 ) {
						$users = array( 0 );
					}
				}

				$users           = apply_filters( 'bp_ps_search_results', $users );
				$args['include'] = implode( ',', $users );
			}
		} else if ( ! empty( $request['include'] ) ) {
			$args['type'] = 'in';
		}

		if (
			(
				empty( $request['scope'] )
				|| ( isset( $request['scope'] ) && 'all' === $request['scope'] )
			)
			&& function_exists( 'bboss_get_users_of_removed_member_types' )
			&& ! empty( bboss_get_users_of_removed_member_types() )
		) {
			$args['exclude'] = bboss_get_users_of_removed_member_types();
		}

		/**
		 * Filter the query arguments for the request.
		 *
		 * @param array $args Key value array of query var to query value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		$args = apply_filters( 'bp_rest_members_get_items_query_args', $args, $request );

		// Actually, query it.
		$member_query = new BBoss_User_Query( $args );
		$members      = array_values( $member_query->results );

		$retval = array();
		foreach ( $members as $member ) {
			$retval[] = $this->prepare_response_for_collection(
				$this->prepare_item_for_response( $member, $request )
			);
		}

		$response = rest_ensure_response( $retval );
		$response = bboss_rest_response_add_total_headers( $response, $member_query->total_users, $args['per_page'] );

		/**
		 * Fires after a list of members is fetched via the REST API.
		 *
		 * @param array $members Fetched members.
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_members_get_items', $members, $response, $request );

		return $response;
	}

	/**
	 * Checks if a given request has access to get all users.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 * @since BuddyBoss 3.8.4 Requires the list_users capability for context=edit.
	 */
	public function get_items_permissions_check( $request ) {
		$retval = true;

		if ( function_exists( 'bboss_rest_enable_private_network' ) && true === bboss_rest_enable_private_network() && ! is_user_logged_in() ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, Restrict access to only logged-in members.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		// The edit context carries roles and capabilities. Same rule as the core users list route (list_users).
		if ( true === $retval && 'edit' === $request['context'] && ! current_user_can( 'list_users' ) ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you are not allowed to view members in edit context.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		/**
		 * Filter the members `get_items` permissions check.
		 *
		 * @param bool            $retval  Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_get_items_permissions_check', $retval, $request );
	}

	/**
	 * Checks if a given request has access to read a user.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 * @since BuddyBoss 3.8.4 context=edit for another member requires the edit_user capability for that member instead of list_users.
	 */
	public function get_item_permissions_check( $request ) {
		$retval = true;

		if ( function_exists( 'bboss_rest_enable_private_network' ) && true === bboss_rest_enable_private_network() && ! is_user_logged_in() ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, Restrict access to only logged-in members.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		$user = bboss_rest_get_user( $request['id'] );

		if ( true === $retval && ! $user instanceof WP_User ) {
			$retval = new WP_Error(
				'bp_rest_member_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		// The edit context carries roles and capabilities. Same rule as the core single user route
		// (edit_user), which a temporary list_users grant for user lookups does not open.
		if ( true === $retval && get_current_user_id() === $user->ID ) {
			$retval = true;
		} elseif ( true === $retval && 'edit' === $request['context'] && ! current_user_can( 'edit_user', $user->ID ) ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you are not allowed to view this member in edit context.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		/**
		 * Filter the members `get_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_get_item_permissions_check', $retval, $request );
	}

	/**
	 * Checks if a given request has access create members.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 */
	public function create_item_permissions_check( $request ) {
		$retval = new WP_Error(
			'bp_rest_authorization_required',
			__( 'Sorry, you are not allowed to view members.', 'buddyboss-community-social-network-groups-forums' ),
			array(
				'status' => rest_authorization_required_code(),
			)
		);

		if ( ( is_user_logged_in() && current_user_can( 'bp_moderate' ) ) ) {
			$retval = true;
		}

		/**
		 * Filter or override the members `create_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_create_item_permissions_check', $retval, $request );
	}

	/**
	 * Check if a given request has access to update a member.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 */
	public function update_item_permissions_check( $request ) {
		$error  = new WP_Error(
			'bp_rest_authorization_required',
			__( 'Sorry, you are not allowed to perform this action.', 'buddyboss-community-social-network-groups-forums' ),
			array(
				'status' => rest_authorization_required_code(),
			)
		);
		$retval = $error;

		$user             = bboss_rest_get_user( $request['id'] );
		$member_type_edit = isset( $request['member_type'] );

		if ( ! $user instanceof WP_User ) {
			$retval = new WP_Error(
				'bp_rest_member_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		} else {
			$action = 'delete';

			if ( 'DELETE' !== $request->get_method() ) {
				$action = 'update';
			}

			if ( get_current_user_id() === $user->ID ) {
				if ( $member_type_edit && ! bboss_current_user_can( 'bp_moderate' ) ) {
					$retval = $error;
				} else {
					$retval = parent::update_item_permissions_check( $request );
				}
			} elseif ( ! $this->can_manage_member( $user, $action ) ) {
				$retval = new WP_Error(
					'bp_rest_authorization_required',
					__( 'Sorry, you are not allowed to view members.', 'buddyboss-community-social-network-groups-forums' ),
					array(
						'status' => rest_authorization_required_code(),
					)
				);
			} else {
				$retval = true;
			}
		}

		/**
		 * Filter the members `update_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_update_item_permissions_check', $retval, $request );
	}

	/**
	 * Deletes a single user.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response|WP_Error Response object on success, or WP_Error object on failure.
	 * @since 0.1.0
	 *
	 * @api            {DELETE} /wp-json/buddyboss/v1/members/:id Delete Member
	 * @apiName        DeleteBBMembers
	 * @apiGroup       Members
	 * @apiDescription Delete a member.
	 * @apiVersion     1.0.0
	 * @apiPermission  LoggedInUser
	 * @apiParam {Number} id A unique numeric ID for the Member.
	 */
	public function delete_item( $request ) {

		$user_id = (int) $request['id'];
		if ( empty( $user_id ) ) {
			$user_id = bboss_loggedin_user_id();
		}

		if ( empty( $user_id ) ) {
			return new WP_Error(
				'bp_rest_member_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		$user = bboss_rest_get_user( $user_id );

		if ( ! $user instanceof WP_User ) {
			return new WP_Error(
				'bp_rest_member_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		$previous = $this->prepare_item_for_response( $user, $request );
		$status   = false;
		if ( bboss_core_delete_account( $user_id ) ) {
			$status = true;
		}

		$response = new WP_REST_Response();
		$response->set_data(
			array(
				'deleted'  => $status,
				'previous' => $previous->get_data(),
			)
		);

		/**
		 * Fires immediately after a user is deleted via the REST API.
		 *
		 * @since 4.7.0
		 *
		 * @param WP_User          $user     The user data.
		 * @param WP_REST_Response $response The response returned from the API.
		 * @param WP_REST_Request  $request  The request sent to the API.
		 */
		do_action( 'bp_rest_delete_user', $user, $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to delete a member.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error
	 * @since 0.1.0
	 */
	public function delete_item_permissions_check( $request ) {
		$retval = new WP_Error(
			'bp_rest_authorization_required',
			__( 'Sorry, you need to be logged in to perform this action.', 'buddyboss-community-social-network-groups-forums' ),
			array(
				'status' => rest_authorization_required_code(),
			)
		);

		if ( is_user_logged_in() ) {
			$retval  = true;
			$user_id = (int) $request['id'];
			if ( empty( $user_id ) ) {
				$user_id = bboss_loggedin_user_id();
			}

			if ( bboss_loggedin_user_id() !== absint( $user_id ) && ! bboss_current_user_can( 'delete_users' ) ) {
				$retval = new WP_Error(
					'bp_rest_user_cannot_delete',
					__( 'Sorry, you are not allowed to delete this user.', 'buddyboss-community-social-network-groups-forums' ),
					array(
						'status' => rest_authorization_required_code(),
					)
				);
			} elseif ( function_exists( 'bboss_disable_account_deletion' ) && bboss_disable_account_deletion() ) {
				$retval = new WP_Error(
					'bp_rest_user_cannot_delete',
					__( 'Sorry, you are not allowed to delete this user.', 'buddyboss-community-social-network-groups-forums' ),
					array(
						'status' => rest_authorization_required_code(),
					)
				);
			}
		}

		/**
		 * Filter the members `delete_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_delete_item_permissions_check', $retval, $request );
	}

	/**
	 * Deleting the current user is not implemented into this endpoint.
	 *
	 * This action is specific to the User Settings endpoint.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_Error                WP_Error object to inform it's not implemented.
	 * @since 0.1.0
	 */
	public function delete_current_item_permissions_check( $request ) {
		return new WP_Error(
			'bp_rest_invalid_method',
			/* translators: %s: transport method name */
			sprintf( __( '\'%s\' Transport Method not implemented.', 'buddyboss-community-social-network-groups-forums' ), $request->get_method() ),
			array(
				'status' => 405,
			)
		);
	}

	/**
	 * Deleting the current user is not implemented into this endpoint.
	 *
	 * This action is specific to the User Settings endpoint.
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_Error                WP_Error to inform it's not implemented.
	 * @since 0.1.0
	 */
	public function delete_current_item( $request ) {
		return new WP_Error(
			'bp_rest_invalid_method',
			/* translators: %s: transport method name */
			sprintf( __( '\'%s\' Transport method not implemented.', 'buddyboss-community-social-network-groups-forums' ), $request->get_method() ),
			array(
				'status' => 405,
			)
		);
	}

	/**
	 * Prepares a single user output for response.
	 *
	 * @param WP_User         $user User object.
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response
	 * @since 0.1.0
	 */
	public function prepare_item_for_response( $user, $request ) {
		$context  = ! empty( $request['context'] ) ? $request['context'] : 'view';
		$data     = $this->user_data( $user, $request );
		$data     = $this->add_additional_fields_to_object( $data, $request );
		$data     = $this->filter_response_by_context( $data, $context );
		$response = rest_ensure_response( $data );

		$response->add_links( $this->prepare_links( $user ) );

		// Report the one field this endpoint may decline to write. A dropped `name` leaves the
		// member unchanged, so the value echoed back here is identical to the one that was sent and
		// carries no sign of the no-op - the header is the only thing that distinguishes them. Read
		// once and cleared, because the same controller instance also prepares unrelated members.
		if ( $this->ignored_name_write ) {
			$response->header( 'X-BP-Ignored-Fields', 'name' );

			$this->ignored_name_write = false;
		}

		// Update current user's last activity.
		if ( strpos( $request->get_route(), 'members/me' ) !== false && get_current_user_id() === $user->ID ) {
			bboss_update_user_last_activity();
		}

		/**
		 * Filters user data returned from the API.
		 *
		 * @param WP_REST_Response $response The response object.
		 * @param WP_REST_Request  $request  The request object.
		 * @param WP_User          $user     WP_User object.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_prepare_value', $response, $request, $user );
	}

	/**
	 * Whether the current user may see a member's edit-only fields (roles and capabilities).
	 *
	 * Allowed for the member themselves and for users who can edit that member (edit_user),
	 * the capability core checks before it returns a single user in edit context.
	 *
	 * @since BuddyBoss 3.8.4
	 *
	 * @param int                  $user_id ID of the member being returned.
	 * @param WP_REST_Request|null $request Optional. The request being served.
	 *
	 * @return bool
	 */
	protected function can_view_edit_fields( $user_id, $request = null ) {
		$user_id = (int) $user_id;
		$can     = is_user_logged_in() && (
			get_current_user_id() === $user_id ||
			current_user_can( 'edit_user', $user_id )
		);

		/**
		 * Filters whether the current user may see a member's edit-only fields (roles and capabilities).
		 *
		 * Only decides which fields a response includes. It does not open the members list or the
		 * single member route in edit context; their permission checks still apply first.
		 *
		 * @since BuddyBoss 3.8.4
		 *
		 * @param bool                 $can     Whether the edit-only fields are returned.
		 * @param int                  $user_id ID of the member being returned.
		 * @param WP_REST_Request|null $request The request being served, when known.
		 */
		return (bool) apply_filters( 'bp_rest_members_can_view_edit_fields', $can, $user_id, $request );
	}

	/**
	 * Method to facilitate fetching of user data.
	 *
	 * This was abstracted to be used in other BuddyPress endpoints.
	 *
	 * @param WP_User $user    User object.
	 * @param string  $context The context of the request. Defaults to 'view'.
	 *
	 * @return array
	 * @since 0.1.0
	 * @since BuddyBoss 3.8.4 Returns roles and capabilities in edit context only to the member and to users who can edit the member.
	 */
	public function user_data( $user, $request ) {
		$context  = ! empty( $request['context'] ) ? $request['context'] : 'view';
		$user_data = get_userdata( $user->ID );
		$followers = $this->rest_bp_get_follower_ids( array( 'user_id' => $user->ID ) );
		$following = $this->rest_bp_get_following_ids( array( 'user_id' => $user->ID ) );

		$member_types = array();
		if (
			function_exists( 'bboss_get_xprofile_member_type_field_id' ) &&
			function_exists( 'bboss_xprofile_get_hidden_fields_for_user' ) &&
			! in_array( bboss_get_xprofile_member_type_field_id(), bboss_xprofile_get_hidden_fields_for_user( $user->ID ), true )
		) {
			$member_types = bboss_get_member_type( $user->ID, false );
		}

		// Names are viewer-dependent (a member may hide their last name from guests/non-friends).
		// NOTE for reviewers: bp_core_get_user_displayname()'s 2nd argument is the VIEWER id in
		// BuddyBoss Community (bboss-members-functions.php: an empty value falls back to
		// bp_loggedin_user_id(), and it is passed to bp_xprofile_get_hidden_fields_for_user() as
		// the visibility_user_id) - it is NOT BuddyPress core's historical username-lookup hint, so
		// this performs real per-viewer redaction. The repeated hidden-fields lookups this and
		// get_visible_display_name() make for the same user are collapsed to one query per request
		// by Platform's BB_XProfile_Visibility per-request memo (PROD-9896).
		// Resolved the same way the groups endpoint in this repo resolves it, so the two cannot
		// disagree: bb_core_get_viewer_user_id() prefers BuddyPress' logged-in global, which
		// messaging and the personal-data exporters deliberately re-point, and falls back to the
		// WordPress current user only when BP has no value. Guarded because this plugin can run
		// against a Platform that predates the helper.
		$viewer_id = function_exists( 'bboss_core_get_viewer_user_id' )
			? (int) bboss_core_get_viewer_user_id()
			: (int) get_current_user_id();

		$data      = array(
			'id'                 => $user->ID,
			'name'               => $this->get_visible_display_name( $user, $viewer_id ),
			'user_login'         => $user->user_login,
			'link'               => bboss_core_get_user_domain( $user->ID, $user->user_nicename, $user->user_login ),
			'member_types'       => $member_types,
			'roles'              => array(),
			'capabilities'       => array(),
			'extra_capabilities' => array(),
			'registered_date'    => bboss_rest_prepare_date_response( $user_data->user_registered ),
			// Decoded, as Platform's own core-author bridge decodes: the resolver's filter chain
			// ends in esc_html(), which is right for HTML output and wrong for a JSON string -
			// it shipped `O&#039;Brien` where the column holds `O'Brien`. ENT_QUOTES because the
			// default ENT_NOQUOTES does not undo the apostrophe.
			'profile_name'       => wp_specialchars_decode( (string) bboss_core_get_user_displayname( $user->ID, $viewer_id ), ENT_QUOTES ),
			'last_activity'      => $this->bp_rest_get_member_last_active( $user->ID, array( 'relative' => false ) ),
			'is_online'          => function_exists( 'bboss_is_online_user' ) ? (bool) bboss_is_online_user( $user->ID ) : false,
			'xprofile'           => array(),
			'followers'          => ! empty( $followers ) ? count( $followers ) : 0,
			'following'          => ! empty( $following ) ? count( $following ) : 0,
			'is_wp_admin'        => false,
		);

		// Fetch user roles.
		$user_roles = ! empty( $user->ID ) ? $user_data->roles : '';
		if ( ! empty( $user_roles ) ) {
			// If user is admin then set true, otherwise it should be false.
			$data['is_wp_admin'] = is_user_logged_in() && in_array( 'administrator', $user_roles, true );
		}

		// Load xprofile data when required.
		if ( 'embed' !== $context ) {
			$data['xprofile'] = $this->xprofile_data( $user->ID, $viewer_id );
		}

		$data['friendship_status'] = (
			(
				bboss_is_active( 'friends' )
				&& function_exists( 'bboss_friends_check_friendship_status' )
			)
			? bboss_friends_check_friendship_status( get_current_user_id(), $user->ID )
			: ''
		);

		$data['friendship_id'] = (
			(
				bboss_is_active( 'friends' )
				&& function_exists( 'bboss_friends_get_friendship_id' )
			)
			? bboss_friends_get_friendship_id( get_current_user_id(), $user->ID )
			: ''
		);

		$data['create_friendship'] = ( bboss_is_active( 'friends' ) && is_user_logged_in() && apply_filters( 'bp_rest_user_can_create_friendship', true, $user->ID ) );

		$data['is_following'] = (bool) (
		function_exists( 'bboss_is_following' )
			? bboss_is_following(
				array(
					'leader_id'   => $user->ID,
					'follower_id' => get_current_user_id(),
				)
			)
			: '0'
		);

		$data['can_follow'] = bboss_is_active( 'activity' ) && function_exists( 'bboss_is_activity_follow_active' ) && bboss_is_activity_follow_active();;

		// Other routes reuse this output with their own context, so check the caller here as well.
		if ( 'edit' === $context && $this->can_view_edit_fields( $user->ID, $request ) ) {
			$data['registered_date']    = bboss_rest_prepare_date_response( $user_data->user_registered );
			$data['roles']              = (array) array_values( $user_data->roles );
			$data['capabilities']       = (array) array_keys( $user_data->allcaps );
			$data['extra_capabilities'] = (array) array_keys( $user_data->caps );
		}

		// The name used for that user in @-mentions.
		if ( bboss_is_active( 'activity' ) ) {
			$data['mention_name'] = bboss_activity_get_user_mentionname( $user->ID );
		}

		// Get item schema.
		$schema = $this->get_item_schema();

		// Avatars.
		if ( ! empty( $schema['properties']['avatar_urls'] ) ) {
			$blocked_by_show_avatar = false;
			$group_ids               = $request->get_param( 'group_id' );
			if ( ! empty( $group_ids ) ) {
				$group_ids = strpos( $group_ids, ',' ) !== false ? explode( ',', $group_ids ) : array( $group_ids );
				foreach ( $group_ids as $group_id ) {
					if (
						bboss_groups_is_user_admin( bboss_loggedin_user_id(), $group_id ) ||
						bboss_groups_is_user_mod( bboss_loggedin_user_id(), $group_id )
					) {
						$blocked_by_show_avatar = true;
						break;
					}
				}
			}
			if ( true === $blocked_by_show_avatar ) {
				remove_filter( 'bb_get_blocked_avatar_url', 'bboss_moderation_fetch_avatar_url_filter', 10, 3 );
				add_filter( 'bb_get_blocked_avatar_url', array( $this, 'bb_moderation_fetch_avatar_url_filter', ), 10, 3 );
			}
			$data['avatar_urls'] = array(
				'full'       => bboss_core_fetch_avatar(
					array(
						'item_id' => $user->ID,
						'html'    => false,
						'type'    => 'full',
					)
				),
				'thumb'      => bboss_core_fetch_avatar(
					array(
						'item_id' => $user->ID,
						'html'    => false,
					)
				),
				'is_default' => ! bboss_get_user_has_avatar( $user->ID ),
			);
			if ( true === $blocked_by_show_avatar ) {
				remove_filter( 'bb_get_blocked_avatar_url', array( $this, 'bb_moderation_fetch_avatar_url_filter' ), 10, 3 );
				add_filter( 'bb_get_blocked_avatar_url', 'bboss_moderation_fetch_avatar_url_filter', 10, 3 );
			}
		}

		// Cover Image.
		$data['cover_url']        = (
			empty( bboss_disable_cover_image_uploads() )
			? bboss_attachments_get_attachment(
				'url',
				array(
					'object_dir' => 'members',
					'item_id'    => $user->ID,
				)
			)
			: false
		);
		$data['cover_is_default'] = ! bboss_attachments_get_user_has_cover_image( $user->ID );

		// Fallback.
		if ( false === $data['member_types'] ) {
			$data['member_types'] = array();
		}

		if ( function_exists( 'bboss_member_type_enable_disable' ) && bboss_member_type_enable_disable() === false ) {
			$data['member_types'] = array();
		}

		if ( ! empty( $data['member_types'] ) ) {
			$member_types = array();
			foreach ( $data['member_types'] as $name ) {
				$member_types[ $name ] = bboss_get_member_type_object( $name );

				// Member type's label background and text color.
				$label_color_data = function_exists( 'bboss_get_member_type_label_colors' ) ? bboss_get_member_type_label_colors( $name ) : '';
				if ( ! empty( $label_color_data ) ) {
					$member_types[ $name ]->label_colors = $label_color_data;
				}
			}
			$data['member_types'] = $member_types;
		}

		// It will check non-admin members can send message or not before they can connected to each other.
		$allowed_message = false;

		if (
			bboss_is_active( 'messages' ) &&
			bboss_messages_user_can_send_message(
				array(
					'sender_id'     => bboss_loggedin_user_id(),
					'recipients_id' => $user->ID,
				)
			)
		) {
			$allowed_message = true;
		}

		// It will check non-admin members can send message or not before they can connected to each other.
		// Also check access controls settings.
		$data['can_send_message'] = (
			bboss_is_active( 'messages' ) &&
			bboss_loggedin_user_id() &&
			apply_filters( 'bp_rest_user_can_show_send_message_button', true, $user->ID ) &&
			$allowed_message
		);

		return $data;
	}

	/**
	 * Prepares a single user for creation or update.
	 *
	 * @param WP_REST_Request $request Request object.
	 *
	 * @return stdClass
	 * @todo Improve sanitization and schema verification.
	 *
	 * @since 0.1.0
	 */
	protected function prepare_item_for_database( $request ) {
		// One item of a batch request must not be told about the item before it. This controller is
		// a single instance shared by every item WP_REST_Server::serve_batch_request_v1() dispatches,
		// and update_item() returns before prepare_item_for_response() - the only place that clears
		// the flag - on three failure paths: wp_update_user(), the `meta` update and
		// update_additional_fields_for_object(). Resetting here, at the start of handling each item,
		// is what makes the flag describe THIS write and no other.
		$this->ignored_name_write = false;

		$prepared_user = parent::prepare_item_for_database( $request );

		// The parent class uses username instead of user_login.
		if ( ! isset( $prepared_user->user_login ) && isset( $request['user_login'] ) ) {
			$prepared_user->user_login = $request['user_login'];
		}

		// `name` is viewer-redacted on read but is also a write field - WP core maps it straight
		// onto display_name. A client that GETs a member and PATCHes the object back, which is the
		// most ordinary REST pattern there is, would therefore write OUR redaction into the real
		// column and truncate it permanently for everyone, the member themselves included. No
		// special role is needed: current_user_can( 'edit_user', $id ) passes for one's own id, and
		// under a "First Name" site format a member's own name already reads back redacted.
		//
		// Suppress only that echo: the submitted value is dropped when it is exactly what this
		// viewer was served AND the stored column says something fuller. A deliberate rename to any
		// other value still writes, so the field stays as writable as it was before the redaction
		// was introduced.
		if (
			isset( $prepared_user->ID, $prepared_user->display_name )
			&& isset( $request['name'] )
			&& function_exists( 'bboss_is_active' )
			&& bboss_is_active( 'xprofile' )
		) {
			$existing_user = get_userdata( (int) $prepared_user->ID );

			if ( $existing_user instanceof WP_User ) {
				$stored_name = (string) $existing_user->display_name;
				$served_name = (string) $this->get_visible_display_name(
					$existing_user,
					function_exists( 'bboss_core_get_viewer_user_id' ) ? (int) bboss_core_get_viewer_user_id() : (int) get_current_user_id()
				);

				if (
					$served_name !== $stored_name
					&& (string) $prepared_user->display_name === $served_name
				) {
					/**
					 * Filters whether a `name` write that exactly echoes the redacted value is dropped.
					 *
					 * The guard cannot tell a round-trip echo from a deliberate rename to that same
					 * string, so it keeps the fuller stored column - the safe direction, since the
					 * column is what every other viewer is resolved from. A client that genuinely
					 * means to set this value (an administrator repairing a drifted display_name on a
					 * "First Name" site, say) can return false here to let the write through.
					 *
					 * @since BuddyBoss 3.5.0
					 *
					 * @param bool    $suppress Whether to drop the submitted value. Default true.
					 * @param WP_User $user     The member being updated.
					 * @param string  $served_name The redacted value this viewer was served.
					 * @param string  $stored_name The value currently in the column.
					 */
					if ( apply_filters( 'bp_rest_members_suppress_redacted_name_write', true, $existing_user, $served_name, $stored_name ) ) {
						unset( $prepared_user->display_name );

						$this->ignored_name_write = true;
					}
				}
			}
		}

		// Set member type.
		if ( isset( $prepared_user->ID ) && isset( $request['member_type'] ) ) {
			// Append on update. Add on creation.
			$append = WP_REST_Server::EDITABLE === $request->get_method();
			bboss_set_member_type( $prepared_user->ID, $request['member_type'], $append );
		}

		/**
		 * Filters an user object before it is inserted or updated via the REST API.
		 *
		 * @param stdClass $prepared_user An object prepared for inserting or updating the database.
		 * @param WP_REST_Request $request Request object.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_members_pre_insert_value', $prepared_user, $request );
	}

	/**
	 * Get XProfile info from the user.
	 *
	 * @param int $user_id   User ID whose profile data is returned.
	 * @param int $viewer_id ID of the user viewing the data. Fields hidden from this viewer by their
	 *                       per-field visibility are omitted. 0 falls back to the logged-in user
	 *                       inside bboss_xprofile_get_hidden_fields_for_user().
	 *
	 * @return array
	 * @since 0.1.0
	 */
	protected function xprofile_data( $user_id, $viewer_id = 0 ) {
		$data = array();

		// Get XProfile groups, only if the component is active.
		if ( bboss_is_active( 'xprofile' ) ) {
			$fields_endpoint = new BBoss_REST_XProfile_Fields_Endpoint();

			// Fields hidden from this viewer are ALSO excluded by Platform: BP_XProfile_Group::get()
			// merges bp_xprofile_get_hidden_fields_for_user() into its exclude_fields SQL. We do NOT
			// rely on that alone - this endpoint and Platform release independently, and a member's
			// hidden surname must never surface here even if that internal SQL behaviour ever changes.
			// So we suppress hidden fields explicitly too (mirroring BP_REST_XProfile_Fields_Endpoint),
			// making the privacy guarantee self-contained. A self-view/admin resolves to an empty list.
			$hidden_fields = function_exists( 'bboss_xprofile_get_hidden_fields_for_user' )
				? array_map( 'intval', (array) bboss_xprofile_get_hidden_fields_for_user( $user_id, $viewer_id ) )
				: array();

			$groups = bboss_xprofile_get_groups(
				array(
					'user_id'                        => $user_id,
					'fetch_fields'                   => true,
					'fetch_field_data'               => true,
					'hide_empty_fields'              => true,
					'repeater_show_main_fields_only' => false,
				)
			);

			foreach ( $groups as $group ) {
				$data['groups'][ $group->id ] = array(
					'name' => wp_specialchars_decode( $group->name, ENT_QUOTES ),
				);

				foreach ( $group->fields as $item ) {

					// Omit any field hidden from this viewer by its visibility level (defence in depth;
					// see above). A restricted profile field's value is never returned to a disallowed
					// viewer, independent of Platform's own exclusion.
					if ( in_array( (int) $item->id, $hidden_fields, true ) ) {
						continue;
					}

					/**
					 * Added support for display name format support from platform.
					 */
					// Get the current display settings from BuddyBoss > Settings > Profiles > Display Name Format.
					if ( function_exists( 'bboss_core_hide_display_name_field' ) && true === bboss_core_hide_display_name_field( $item->id ) ) {
						continue;
					}

					if ( function_exists( 'bboss_member_type_enable_disable' ) && false === bboss_member_type_enable_disable() ) {
						if ( function_exists( 'bboss_get_xprofile_member_type_field_id' ) && bboss_get_xprofile_member_type_field_id() === $item->id ) {
							continue;
						}
					}
					/**
					 * --Added support for display name format support from platform.
					 */

					$field_value = $item->data->value;

					$data['groups'][ $group->id ]['fields'][ $item->id ] = array(
						'name'  => $item->name,
						'value' => array(
							'raw'          => $fields_endpoint->get_profile_field_raw_value( $field_value, $item ),
							'unserialized' => $fields_endpoint->get_profile_field_unserialized_value( $field_value, $item ),
							'rendered'     => $fields_endpoint->get_profile_field_rendered_value( $field_value, $item ),
						),
					);
				}
			}
		} else {
			$data = array( __( 'No extended profile data available as the component is inactive', 'buddyboss-community-social-network-groups-forums' ) );
		}

		return $data;
	}

	/**
	 * Can user manage (delete/update) a member?
	 *
	 * @param WP_User $user User object.
	 * @param string  $action The action to perform (update or delete).
	 *
	 * @return bool
	 * @since 0.1.0
	 */
	protected function can_manage_member( $user, $action = 'delete' ) {
		$capability = 'delete_user';

		if ( 'update' === $action ) {
			$capability = 'edit_user';
		}

		return ( current_user_can( 'bp_moderate' ) || current_user_can( $capability, $user->ID ) );
	}

	/**
	 * Updates the values of additional fields added to a data object.
	 *
	 * This function makes sure updating the field value thanks to the `id` property of
	 * the created/updated object type is consistent accross BuddyPress components.
	 *
	 * @param WP_User         $object The WordPress user object.
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return bool|WP_Error True on success, WP_Error object if a field cannot be updated.
	 * @since 0.1.0
	 */
	protected function update_additional_fields_for_object( $object, $request ) {
		if ( ! isset( $object->data ) ) {
			return new WP_Error(
				'invalid_user',
				__( 'The data for the user was not found.', 'buddyboss-community-social-network-groups-forums' )
			);
		}

		$member     = $object->data;
		$member->id = $member->ID;

		return WP_REST_Controller::update_additional_fields_for_object( $member, $request );
	}

	/**
	 * Make sure to retrieve the needed arguments for the endpoint CREATABLE method.
	 *
	 * @param string $method Optional. HTTP method of the request.
	 *
	 * @return array Endpoint arguments.
	 * @since 0.1.0
	 */
	public function get_endpoint_args_for_item_schema( $method = WP_REST_Server::CREATABLE ) {
		$args = WP_REST_Controller::get_endpoint_args_for_item_schema( $method );
		$key  = 'get_item';

		// Add member type args.
		$member_type_args = array(
			'description'       => __( 'Set type(s) for a member.', 'buddyboss-community-social-network-groups-forums' ),
			'type'              => 'string',
			'enum'              => bboss_get_member_types(),
			'context'           => array( 'edit' ),
			'sanitize_callback' => 'bboss_rest_sanitize_member_types',
			'validate_callback' => 'bboss_rest_sanitize_member_types',
		);

		if ( WP_REST_Server::CREATABLE === $method ) {
			$key = 'create_item';

			// We don't need the mention name to create a user.
			unset( $args['mention_name'] );

			// Add member type args.
			$args['types'] = $member_type_args;

			// But we absolutely need the email.
			$args['email'] = array(
				'description' => __( 'The email address for the member.', 'buddyboss-community-social-network-groups-forums' ),
				'type'        => 'string',
				'format'      => 'email',
				'context'     => array( 'edit' ),
				'required'    => true,
			);
		} elseif ( WP_REST_Server::EDITABLE === $method ) {
			$key = 'update_item';

			/**
			 * 1. The mention name or user login are not updatable.
			 * 2. The password belongs to the Settings endpoint parameter.
			 */
			unset( $args['mention_name'], $args['user_login'], $args['password'] );

			// Add member type args.
			$args['types'] = $member_type_args;

		} elseif ( WP_REST_Server::DELETABLE === $method ) {
			$key = 'delete_item';
		}

		/**
		 * Filters the method query arguments.
		 *
		 * @param array $args Query arguments.
		 * @param string $method HTTP method of the request.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( "bp_rest_members_{$key}_query_arguments", $args, $method );
	}

	/**
	 * Get the members schema, conforming to JSON Schema.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	public function get_item_schema() {
		$schema = array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'bp_members',
			'type'       => 'object',
			'properties' => array(
				'id'                 => array(
					'description' => __( 'A unique numeric ID for the Member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'integer',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'name'               => array(
					'description' => __( 'Display name for the member, assembled from the name fields the current user may see: a part withheld by profile field visibility or by the site-wide display name format is left out, and the member\'s nickname - then their user_nicename - is returned where no permitted part holds a value. Nothing is withheld from the current user returns the stored display name untouched. On write, a value identical to the redacted form just served to the current user is ignored, so that reading a member and sending the object back cannot truncate the stored name - the response then carries an X-BP-Ignored-Fields: name header. Any other value is saved.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'arg_options' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'mention_name'       => array(
					'description' => __( 'The name used for that user in @-mentions.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'arg_options' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'link'               => array(
					'description' => __( 'Profile URL of the member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'format'      => 'uri',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'user_login'         => array(
					'description' => __( 'An alphanumeric identifier for the Member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'required'    => true,
					'arg_options' => array(
						'sanitize_callback' => array( $this, 'check_username' ),
					),
				),
				'member_types'       => array(
					'description' => __( 'Member types associated with the member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'object',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'registered_date'    => array(
					'description' => __( 'Registration date for the member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'format'      => 'date-time',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'password'           => array(
					'description' => __( 'Password for the member (never included).', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array(), // Password is never displayed.
					'required'    => true,
					'arg_options' => array(
						'sanitize_callback' => array( $this, 'check_user_password' ),
					),
				),
				'roles'              => array(
					'description' => __( 'Roles assigned to the member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'array',
					'context'     => array( 'edit' ),
					'items'       => array(
						'type' => 'string',
					),
				),
				'capabilities'       => array(
					'description' => __( 'All capabilities assigned to the user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'object',
					'context'     => array( 'edit' ),
					'readonly'    => true,
				),
				'extra_capabilities' => array(
					'description' => __( 'Any extra capabilities assigned to the user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'object',
					'context'     => array( 'edit' ),
					'readonly'    => true,
				),
				'profile_name'       => array(
					'description' => __( 'Display name for the member based on the privacy setting.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'last_activity'      => array(
					'description' => __( 'Last Active time for the member.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'is_online'          => array(
					'description' => __( 'Whether the member is currently online.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'xprofile'           => array(
					'description' => __( 'Member XProfile groups and its fields.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'array',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
				'followers'          => array(
					'description' => __( 'Followers counts for the current user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'integer',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'following'          => array(
					'description' => __( 'Followings counts for the current user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'integer',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'friendship_status'  => array(
					'description' => __( 'Friendship relation with, current, logged in user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
					'enum'        => array( 'is_friends', 'not_friends', 'pending', 'awaiting_response' ),
				),
				'friendship_id'      => array(
					'description' => __( 'A unique numeric ID for the friendship.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'integer',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'create_friendship'  => array(
					'description' => __( 'Logged in user can create friendship with current user.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'is_following'       => array(
					'description' => __( 'Check if a user is following or not.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'is_wp_admin'        => array(
					'description' => __( 'Whether the member is an administrator.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'can_follow'         => array(
					'description' => __( 'Check if a user can follow or not.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
				'can_send_message'   => array(
					'description' => __( 'Logged in user can send message or not.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'boolean',
					'context'     => array( 'embed', 'view', 'edit' ),
					'readonly'    => true,
				),
			),
		);

		// Avatars.
		if ( true === bboss()->avatar->show_avatars ) {
			$avatar_properties = array();

			$avatar_properties['full'] = array(
				/* translators: 1: Full avatar width in pixels. 2: Full avatar height in pixels */
				'description' => sprintf( __( 'Avatar URL with full image size (%1$d x %2$d pixels).', 'buddyboss-community-social-network-groups-forums' ), bboss_core_number_format( bboss_core_avatar_full_width() ), bboss_core_number_format( bboss_core_avatar_full_height() ) ),
				'type'        => 'string',
				'format'      => 'uri',
				'context'     => array( 'embed', 'view', 'edit' ),
			);

			$avatar_properties['thumb'] = array(
				/* translators: 1: Thumb avatar width in pixels. 2: Thumb avatar height in pixels */
				'description' => sprintf( __( 'Avatar URL with thumb image size (%1$d x %2$d pixels).', 'buddyboss-community-social-network-groups-forums' ), bboss_core_number_format( bboss_core_avatar_thumb_width() ), bboss_core_number_format( bboss_core_avatar_thumb_height() ) ),
				'type'        => 'string',
				'format'      => 'uri',
				'context'     => array( 'embed', 'view', 'edit' ),
			);

			$avatar_properties['is_default'] = array(
				'description' => __( 'Whether the member has a default avatar or not.', 'buddyboss-community-social-network-groups-forums' ),
				'type'        => 'boolean',
				'context'     => array( 'embed', 'view', 'edit' ),
			);

			$schema['properties']['avatar_urls'] = array(
				'description' => __( 'Avatar URLs for the member.', 'buddyboss-community-social-network-groups-forums' ),
				'type'        => 'object',
				'context'     => array( 'embed', 'view', 'edit' ),
				'readonly'    => true,
				'properties'  => $avatar_properties,
			);
		}

		$schema['properties']['cover_url'] = array(
			'description' => __( 'Cover images URL for the member.', 'buddyboss-community-social-network-groups-forums' ),
			'type'        => 'string',
			'context'     => array( 'embed', 'view', 'edit' ),
			'readonly'    => true,
		);

		$schema['properties']['cover_is_default'] = array(
			'description' => __( 'Whether to check member has default cover image or not.', 'buddyboss-community-social-network-groups-forums' ),
			'type'        => 'boolean',
			'context'     => array( 'embed', 'view', 'edit' ),
			'readonly'    => true,
		);

		/**
		 * Filters the members schema.
		 *
		 * @param array $schema The endpoint schema.
		 */
		return apply_filters( 'bp_rest_members_schema', $this->add_additional_fields_schema( $schema ) );
	}

	/**
	 * Get the query params for collections.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	public function get_collection_params() {
		$params = array_intersect_key(
			parent::get_collection_params(),
			array(
				'context'  => true,
				'page'     => true,
				'per_page' => true,
				'search'   => true,
			)
		);

		$params['type'] = array(
			'description'       => __( 'Shorthand for certain orderby/order combinations.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => 'newest',
			'type'              => 'string',
			'enum'              => array( 'active', 'newest', 'alphabetical', 'random', 'online', 'popular', 'include' ),
			'sanitize_callback' => 'sanitize_key',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['user_id'] = array(
			'description'       => __( 'Limit results to friends of a user.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => 0,
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['user_ids'] = array(
			'description'       => __( 'Pass IDs of users to limit result set.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => array(),
			'type'              => 'array',
			'items'             => array( 'type' => 'integer' ),
			'sanitize_callback' => 'wp_parse_id_list',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['include'] = array(
			'description'       => __( 'Ensure result set includes specific IDs.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => array(),
			'type'              => 'array',
			'items'             => array( 'type' => 'integer' ),
			'sanitize_callback' => 'wp_parse_id_list',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['exclude'] = array(
			'description'       => __( 'Ensure result set excludes specific IDs.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => array(),
			'type'              => 'array',
			'items'             => array( 'type' => 'integer' ),
			'sanitize_callback' => 'wp_parse_id_list',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['member_type'] = array(
			'description'       => __( 'Limit results set to certain type(s).', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => array(),
			'type'              => 'array',
			'items'             => array( 'type' => 'string' ),
			'sanitize_callback' => 'bboss_rest_sanitize_string_list',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['xprofile'] = array(
			'description'       => __( 'Limit results set to a certain xProfile field.', 'buddyboss-community-social-network-groups-forums' ),
			'default'           => '',
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_key',
			'validate_callback' => 'rest_validate_request_arg',
		);

		$params['bp_ps_search'] = array(
			'description' => __( 'Profile Search form field data(s).', 'buddyboss-community-social-network-groups-forums' ),
			'default'     => array(),
			'type'        => 'object',
		);

		$params['scope'] = array(
			'description'       => __( 'Limit result set to items with a specific scope.', 'buddyboss-community-social-network-groups-forums' ),
			'type'              => 'string',
			'default'           => 'all',
			'enum'              => array( 'all', 'personal', 'following', 'followers' ),
			'sanitize_callback' => 'sanitize_text_field',
			'validate_callback' => 'rest_validate_request_arg',
		);

		/**
		 * Filters the collection query params.
		 *
		 * @param array $params Query params.
		 */
		return apply_filters( 'bp_rest_members_collection_params', $params );
	}

	/**
	 * Returns BuddyBoss Profile Search results.
	 *
	 * @param array $request Array of filter's data.
	 *
	 * @return array
	 * @since 0.1.0
	 * - bp-core\profile-search\bps-search.php bboss_ps_search()
	 */
	public function rest_bp_ps_search( $request ) {
		$results = array(
			'users'     => array( 0 ),
			'validated' => true,
		);

		$fields = bboss_ps_parse_request( $request );

		$copied_arr = array();

		foreach ( $fields as $f ) {
			// Disable search for some individual field.
			if ( ! apply_filters( 'bp_ps_field_can_filter', true, $f, $request ) ) {
				continue;
			}

			if ( ! isset( $f->filter ) || ! is_callable( $f->search ) ) {
				continue;
			}

			// Skip if value is an array and all values (recursively) are empty or 0.
			if ( is_array( $f->value ) ) {
				$has_non_empty_value = false;
				array_walk_recursive(
					$f->value,
					function( $v ) use ( &$has_non_empty_value ) {
						if ( $has_non_empty_value ) {
							return;
						}
						if ( ! empty( $v ) ) { // treats '', null, 0, '0', false as empty
							$has_non_empty_value = true;
						}
					}
				);

				if ( ! $has_non_empty_value ) {
					continue;
				}
			}

			$f = apply_filters( 'bp_ps_field_before_query', $f );

			$found = call_user_func( $f->search, $f );
			$found = apply_filters( 'bp_ps_field_search_results', $found, $f );

			$copied_arr = $found;
			if ( isset( $copied_arr ) && ! empty( $copied_arr ) ) {
				foreach ( $copied_arr as $key => $user ) {
					$field_visibility = bboss_xprofile_get_field_visibility_level( intval( $f->id ), intval( $user ) );
					if ( 'adminsonly' === $field_visibility && ! current_user_can( 'administrator' ) ) {
						$key = array_search( $user, $found, true );
						if ( false !== $key ) {
							unset( $found[ $key ] );
						}
					}
					if ( 'friends' === $field_visibility && ! current_user_can( 'administrator' ) && false === bboss_friends_check_friendship( intval( $user ), get_current_user_id() ) ) {
						$key = array_search( $user, $found, true );
						if ( false !== $key ) {
							unset( $found[ $key ] );
						}
					}
				}
			}

			$match_all = apply_filters( 'bp_ps_match_all', true );
			if ( $match_all ) {
				$users = isset( $users ) ? array_intersect( $users, $found ) : $found;
				if ( count( $users ) === 0 ) {
					return $results;
				}
			} else {
				$users = isset( $users ) ? array_merge( $users, $found ) : $found;
			}
		}

		if ( isset( $users ) ) {
			$results['users'] = $users;
		} else {
			$results['validated'] = false;
		}

		return $results;
	}

	/**
	 * Returns a comma separated list of user_ids for a given user's following.
	 *
	 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string.
	 *
	 * @return mixed      Comma-seperated string of user IDs on success. Integer zero on failure.
	 */
	public function rest_bp_get_following_ids( $args ) {
		if ( bboss_is_active( 'follow' ) ) {
			return bboss_get_following_ids( $args );
		} else {
			return ( function_exists( 'bboss_get_following' ) && bboss_is_activity_follow_active() ? bboss_get_following( $args ) : '' );
		}
	}

	/**
	 * Returns a comma separated list of user_ids for a given user's followers.
	 *
	 * @param mixed $args Arguments can be passed as an associative array or as a URL argument string.
	 *
	 * @return mixed      Comma-seperated string of user IDs on success. Integer zero on failure.
	 */
	public function rest_bp_get_follower_ids( $args ) {
		if ( bboss_is_active( 'follow' ) ) {
			return bboss_get_follower_ids( $args );
		} else {
			return ( function_exists( 'bboss_get_followers' ) && bboss_is_activity_follow_active() ? bboss_get_followers( $args ) : '' );
		}
	}

	/**
	 * Return the member's WP display name as the given viewer may see it.
	 *
	 * The stored display_name always holds the full name, so when a name part is withheld from the
	 * viewer - by the field's visibility level or by the site-wide Display Name Format - the API
	 * would otherwise expose what the web front end withholds from that same viewer.
	 *
	 * The name is then ASSEMBLED from the fields this viewer may see rather than subtracted out of
	 * the stored column, mirroring Platform's bboss_core_build_visible_display_name() (PROD-9896).
	 * While nothing is withheld the `name` field stays anchored to the stored display name, which
	 * is what keeps it round-trippable against WP_REST_Users_Controller.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param WP_User $user      User object.
	 * @param int     $viewer_id ID of the user viewing the data (0 for a guest).
	 *
	 * @return string
	 */
	protected function get_visible_display_name( $user, $viewer_id = 0 ) {
		$display_name = isset( $user->display_name ) ? (string) $user->display_name : '';

		if (
			'' === $display_name
			|| ! function_exists( 'bboss_is_active' )
			|| ! bboss_is_active( 'xprofile' )
			|| ! function_exists( 'bboss_xprofile_get_hidden_fields_for_user' )
			|| ! function_exists( 'bboss_xprofile_lastname_field_id' )
		) {
			return $display_name;
		}

		$active_display_format = function_exists( 'bboss_core_display_name_format' ) ? bboss_core_display_name_format() : 'first_last_name';

		// Under the Nickname display format the visible name is the nickname and nothing else -
		// neither name field is part of it, whether or not either has data - so read it directly
		// rather than trusting a display_name that may have drifted to a full name.
		//
		// WHICH nickname, though: Platform resolves the xprofile Nickname FIELD, while the fallback
		// below reads the `nickname` USER META and then user_nicename. Those two drift, and when
		// they did this endpoint published a different name in `name` than `profile_name` four keys
		// later in the same response, and than the groups endpoint's admins[]/mods[]. So delegate
		// where Platform can answer - the groups endpoint resolves the same way, for the same
		// reason - and keep the meta chain only for a Platform that cannot.
		if ( 'nickname' === $active_display_format ) {
			if ( function_exists( 'bboss_core_build_visible_display_name' ) && function_exists( 'bboss_core_get_user_displayname' ) ) {
				// Decoded for the same reason as `profile_name` above - the resolver's chain ends
				// in esc_html(), which is an HTML-output concern, not a JSON one.
				$resolved = wp_specialchars_decode( (string) bboss_core_get_user_displayname( $user->ID, (int) $viewer_id ), ENT_QUOTES );

				if ( is_string( $resolved ) && '' !== $resolved ) {
					return $resolved;
				}
			}

			return $this->get_fallback_display_name( $user );
		}

		$hidden_fields       = array_map( 'intval', (array) bboss_xprofile_get_hidden_fields_for_user( $user->ID, $viewer_id ) );
		$first_name_field_id = function_exists( 'bboss_xprofile_firstname_field_id' ) ? (int) bboss_xprofile_firstname_field_id() : 0;
		$last_name_field_id  = (int) bboss_xprofile_lastname_field_id();

		// The first name can be restricted per member, or site-wide through the field's own default
		// visibility, which bp_xprofile_get_fields_by_visibility_levels() applies to every member
		// even where custom visibility is disabled.
		$first_name_hidden = ( $first_name_field_id > 0 && in_array( $first_name_field_id, $hidden_fields, true ) );

		// A visibility level a permitted viewer COULD see, as opposed to the site-wide format hide
		// below, which is applied to every viewer alike.
		$last_name_access_hidden = ( $last_name_field_id > 0 && in_array( $last_name_field_id, $hidden_fields, true ) );

		// The surname is not part of the "First Name" format at all, whether or not the Last Name
		// field is enabled, and that site-wide hide never enters the per-viewer list. Gating on
		// bp_core_hide_display_name_field() was too narrow - it only reports the field DISABLED.
		$last_name_hidden = ( 'first_name' === $active_display_format ) || $last_name_access_hidden;

		// Nothing is withheld from this viewer: the stored column is the public name and is returned
		// untouched, which is what keeps a deliberately customised display name intact and keeps
		// `name` round-trippable against WP_REST_Users_Controller.
		if ( ! $first_name_hidden && ! $last_name_hidden ) {
			return $display_name;
		}

		// Something has to be withheld, so the answer cannot be the stored column minus that part.
		// display_name is DERIVED and drifts (an import, the wp-admin "Display name publicly as"
		// dropdown, a third-party write), and removing one name from a drifted string is not
		// decidable: a surname sits inside unrelated words ("Ng" in "Armstrong") as readily as it is
		// the name being hidden. Assemble the name from the fields this viewer may see instead -
		// which is what Platform's bb_core_build_visible_display_name() does for `profile_name` in
		// this same response - including the nickname/user_nicename fallback it ends on when no
		// permitted part has a value - so the two agree by construction (PROD-9896).
		$first_name = $this->get_visible_name_field_value( $first_name_field_id, $user->ID, 'first_name' );

		$parts = array();

		if ( ! $first_name_hidden ) {
			$parts[] = $first_name;
		}

		if ( ! $last_name_hidden ) {
			$parts[] = $this->get_visible_name_field_value( $last_name_field_id, $user->ID, 'last_name' );
		}

		$visible = trim( implode( ' ', array_filter( $parts, 'strlen' ) ) );

		if ( '' !== $visible ) {
			return $visible;
		}

		// No permitted name part has a value, so there is nothing to assemble and the answer cannot
		// come from the stored column either: something IS being withheld from this viewer on this
		// branch, and display_name is a DERIVED value that drifts (an import, the wp-admin "Display
		// name publicly as" dropdown, a third-party write), so whatever it spells is not the name
		// the permitted fields describe. Fall back to the nickname, then user_nicename - the same
		// chain, in the same order, that Platform's bb_core_build_visible_display_name() ends on,
		// so `name`, `profile_name` four keys later in this same response, and the group
		// admins[]/mods[] names all resolve one member to one string.
		//
		// This used to stay anchored to display_name whenever neither name field held a value, on
		// the argument that a round-trip write would otherwise truncate the column. That argument
		// no longer holds: prepare_item_for_database() drops a submitted `name` that merely echoes
		// the value this viewer was served and reports it with X-BP-Ignored-Fields, so the column
		// survives the round trip while the served value stays consistent with every other producer.
		// A deliberate rename to any other string still writes.
		return $this->get_fallback_display_name( $user );
	}

	/**
	 * Read one name profile field for get_visible_display_name().
	 *
	 * Unicode-aware trim so a value padded with a non-ASCII space (U+00A0 pasted from a word
	 * processor, which PHP's trim() leaves in place) does not reach the assembled name, and a
	 * non-string no-value normalises to '' rather than to something that cannot be concatenated.
	 *
	 * The WordPress user meta is read when the profile field has no stored row, because that is
	 * what bboss_xprofile_get_member_display_name() itself back-fills from: on an imported member the
	 * xprofile row does not exist yet, and reading only the field would drop a name the viewer is
	 * entitled to see. Delegates to Platform's bboss_core_get_name_field_value() so every endpoint
	 * resolves a name part the same way, and keeps a self-contained fallback for a Platform that
	 * predates it.
	 *
	 * WHY THIS BODY IS COPIED IN THREE CONTROLLERS, AND WHY IT STAYS THAT WAY. The groups and
	 * invites endpoints carry a byte-identical copy. Every shared home was checked and none
	 * survives:
	 *
	 *  - `includes/functions.php` is required from bp-rest.php only AFTER an early return on
	 *    `function_exists( 'bp_rest_namespace' )`, and Platform always defines that
	 *    (bboss-core/bboss-core-rest-api.php). Verified at runtime: actions.php and filters.php are in
	 *    get_included_files() on a booted site, functions.php is not. It is exactly the
	 *    older-Platform window this fallback exists for, so a shared symbol there would be missing
	 *    precisely when it is needed.
	 *  - Grunt's `bp_rest_core` sync excludes actions.php, filters.php and functions.php by name,
	 *    so a symbol defined in any of them is absent from Platform's generated copies of these
	 *    controllers and would fatal there.
	 *  - A trait would sync, but Platform's autoloader (src/class-bboss-platform.php) resolves exactly
	 *    one trait by a hard-coded path (`trait-bboss-rest-attachments.php`); a second one needs an
	 *    entry added to that map - an edit in another repo, which a refactor with no runtime effect
	 *    does not justify.
	 *  - A `BB_Core_*` class at the top of includes/ would sync into src/bboss-core/classes/ and
	 *    autoload, but it would then exist twice on a paired install (here and in Platform) with no
	 *    guard against a redeclaration fatal - a new failure mode traded for no behaviour change.
	 *
	 * The drift this leaves is bounded by delegation: on any Platform that HAS
	 * bboss_core_get_name_field_value() all three controllers return Platform's answer, so the copies
	 * below only ever run on an unpaired install and only ever have to stay in step with each
	 * other. Keep them byte-identical, signature included, and change all three together.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param int    $field_id XProfile field ID. 0 when the field is not resolvable.
	 * @param int    $user_id  ID of the member the field belongs to.
	 * @param string $meta_key WordPress user meta key holding the same name part.
	 * @return string The stored value, or '' when there is none.
	 */
	protected function get_visible_name_field_value( $field_id, $user_id, $meta_key = '' ) {
		$field_id = (int) $field_id;
		$user_id  = (int) $user_id;
		$meta_key = (string) $meta_key;

		// Platform owns the rule. Delegating means a later change to it - a different empty-value
		// test, another Unicode class - reaches every endpoint at once instead of leaving the
		// copies below to drift into publishing a name part a sibling endpoint withholds.
		if ( function_exists( 'bboss_core_get_name_field_value' ) ) {
			return (string) bboss_core_get_name_field_value( $field_id, $user_id, $meta_key );
		}

		// Self-contained fallback for a Platform that predates that helper, since this plugin is
		// upgraded independently of it.
		$value = '';

		if ( $field_id > 0 && function_exists( 'bboss_xprofile_get_field_data' ) ) {
			$stored = bboss_xprofile_get_field_data( $field_id, $user_id );
			$value  = is_string( $stored ) ? (string) preg_replace( '/^[\s\p{Zs}]+|[\s\p{Zs}]+$/u', '', $stored ) : '';
		}

		if ( '' === $value && '' !== $meta_key ) {
			$stored = get_user_meta( $user_id, $meta_key, true );
			$value  = is_string( $stored ) ? (string) preg_replace( '/^[\s\p{Zs}]+|[\s\p{Zs}]+$/u', '', $stored ) : '';
		}

		return $value;
	}

	/**
	 * Last-resort label for a member whose name resolved to nothing.
	 *
	 * Platform's bboss_core_get_user_displayname() ends its chain at `user_nicename`, not at the
	 * nickname: the nickname usermeta can be empty on a raw import, and WordPress guarantees a
	 * non-empty nicename for every real user. Stopping one step earlier here meant `name` could
	 * come back as an empty string while `profile_name` in the SAME response - which delegates to
	 * Platform - carried the nicename, so an app rendered a blank member card. Neither value can
	 * carry a hidden name part, so continuing the chain costs no privacy.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param WP_User $user The member being rendered.
	 * @return string The nickname, else the user_nicename, else an empty string.
	 */
	protected function get_fallback_display_name( $user ) {
		if ( ! isset( $user->ID ) ) {
			return '';
		}

		$nickname = (string) get_the_author_meta( 'nickname', $user->ID );

		if ( '' !== trim( $nickname ) ) {
			return $nickname;
		}

		return (string) get_the_author_meta( 'user_nicename', $user->ID );
	}

	/**
	 * Return the current member's last active time.
	 * -- from bboss_get_member_last_active().
	 *
	 * @param int   $user_id User ID.
	 * @param array $args    Array of optional arguments.
	 *
	 * @return string
	 */
	public function bp_rest_get_member_last_active( $user_id, $args = array() ) {

		// Parse the activity format.
		$r = bboss_parse_args(
			$args,
			array(
				'active_format' => true,
				'relative'      => true,
			)
		);

		$last_active = bboss_get_user_last_activity( $user_id );

		// Backwards compatibility for anyone forcing a 'true' active_format.
		if ( true === $r['active_format'] ) {
			/* translators: last active format. */
			$r['active_format'] = __( 'active %s', 'buddyboss-community-social-network-groups-forums' );
		}

		// Member has logged in at least one time.
		if ( isset( $last_active ) ) {
			// We do not want relative time, so return now.
			// @todo Should the 'bp_member_last_active' filter be applied here?
			if ( ! $r['relative'] ) {
				return ( empty( $last_active ) ? __( 'Not recently active', 'buddyboss-community-social-network-groups-forums' ) : bboss_rest_prepare_date_response( $last_active ) );
			}

			// Backwards compatibility for pre 1.5 'ago' strings.
			$last_activity = ! empty( $r['active_format'] )
				? bboss_core_get_last_activity( $last_active, $r['active_format'] )
				: bboss_core_time_since( $last_active );

			// Member has never logged in or been active.
		} else {
			$last_activity = __( 'Never active', 'buddyboss-community-social-network-groups-forums' );
		}

		/**
		 * Filters the current members last active time.
		 *
		 * @param string $last_activity Formatted time since last activity.
		 * @param array  $r             Array of parsed arguments for query.
		 */
		return apply_filters( 'bp_member_last_active', $last_activity, $r );
	}

	/**
	 * Function will return original avatar of blocked by member.
	 *
	 * @since BuddyBoss 2.1.6.2
	 *
	 * @param string $avatar_url     Updated avatar url.
	 * @param string $old_avatar_url Old avatar url before updated.
	 * @param array  $params         Array of parameters for the request.
	 *
	 * @return string $old_avatar_url  Old avatar url before updated.
	 */
	public function bb_moderation_fetch_avatar_url_filter( $avatar_url, $old_avatar_url, $params ) {
		return $old_avatar_url;
	}
}
