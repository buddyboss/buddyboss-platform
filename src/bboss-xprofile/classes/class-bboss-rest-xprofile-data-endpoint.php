<?php
/**
 * BP REST: BBoss_REST_XProfile_Data_Endpoint class
 *
 * @package BuddyBoss
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * XProfile Data endpoints.
 *
 * Use /xprofile/{field_id}/data/{user_id}
 *
 * @since 0.1.0
 */
class BBoss_REST_XProfile_Data_Endpoint extends WP_REST_Controller {

	/**
	 * XProfile Fields Class.
	 *
	 * @since 0.1.0
	 *
	 * @var BBoss_REST_XProfile_Fields_Endpoint
	 */
	protected $fields_endpoint;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 */
	public function __construct() {
		$this->namespace       = bboss_rest_namespace() . '/' . bboss_rest_version();
		$this->rest_base       = bboss()->profile->id;
		$this->fields_endpoint = new BBoss_REST_XProfile_Fields_Endpoint();
	}

	/**
	 * Register the component routes.
	 *
	 * @since 0.1.0
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<field_id>[\d]+)/data/(?P<user_id>[\d]+)',
			array(
				'args'   => array(
					'field_id' => array(
						'description' => __( 'The ID of the field the data is from.', 'buddyboss-community-social-network-groups-forums' ),
						'type'        => 'integer',
					),
					'user_id'  => array(
						'description' => __( 'The ID of user the field data is from.', 'buddyboss-community-social-network-groups-forums' ),
						'type'        => 'integer',
					),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'get_item_permissions_check' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'update_item_permissions_check' ),
					'args'                => array(
						'value' => array(
							'description' => __( 'The list of values for the field data.', 'buddyboss-community-social-network-groups-forums' ),

							// @todo Removed to support array and object both.

							/*
							'type'        => 'object',
							'items'       => array(
								'type' => 'string',
							),
							'arg_options' => array(
								'validate_callback' => 'rest_validate_request_arg',
								'sanitize_callback' => 'rest_sanitize_request_arg',
							),
							*/
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'delete_item_permissions_check' ),
				),
				'schema' => array( $this, 'get_item_schema' ),
			)
		);
	}

	/**
	 * Retrieve single XProfile field data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_REST_Response | WP_Error
	 * @since 0.1.0
	 *
	 * @api            {GET} /wp-json/buddyboss/v1/xprofile/:field_id/data/:user_id Get xProfile Field Data
	 * @apiName        GetBBxProfileFieldData
	 * @apiGroup       Profile Fields
	 * @apiDescription Retrieve xProfile Field data for the user.
	 * @apiVersion     1.0.0
	 * @apiPermission  LoggedInUser if the site is in Private Network.
	 * @apiParam {Number} field_id The ID of the field the data is from.
	 * @apiParam {Number} user_id The ID of user the field data is from.
	 */
	public function get_item( $request ) {
		// Get Field data.
		$field_data = $this->get_xprofile_field_data_object( $request->get_param( 'field_id' ), $request->get_param( 'user_id' ) );

		$retval = $this->prepare_response_for_collection(
			$this->prepare_item_for_response( $field_data, $request )
		);

		$response = rest_ensure_response( $retval );

		/**
		 * Fires before a XProfile data is retrieved via the REST API.
		 *
		 * @param BBoss_XProfile_ProfileData $field_data The field data object.
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_xprofile_data_get_item', $field_data, $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to get users's data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_Error|bool
	 * @since 0.1.0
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

		// Check the field exists.
		$field = $this->get_xprofile_field_object( $request->get_param( 'field_id' ) );

		if ( true === $retval && empty( $field->id ) ) {
			$retval = new WP_Error(
				'bp_rest_invalid_id',
				__( 'Invalid field ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		if ( true === $retval && ! bboss_current_user_can( 'bp_moderate' ) ) {
			$retval = $this->fields_endpoint->get_xprofile_field_display_permission( $retval, $field->id );
		}

		// Check the requested user exists.
		if ( true === $retval && ! bboss_rest_get_user( $request->get_param( 'user_id' ) ) ) {
			$retval = new WP_Error(
				'bp_rest_member_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		// Check the user can view this field value.
		$hidden_user_fields = bboss_xprofile_get_hidden_fields_for_user( $request->get_param( 'user_id' ) );

		if ( true === $retval && in_array( $field->id, $hidden_user_fields, true ) ) {
			$retval = new WP_Error(
				'bp_rest_hidden_profile_field',
				__( 'Sorry, the profile field value is not viewable for this user.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 403,
				)
			);
		}

		/**
		 * Filter the XProfile data `get_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_xprofile_data_get_item_permissions_check', $retval, $request );
	}

	/**
	 * Save XProfile data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_REST_Response | WP_Error
	 * @since 0.1.0
	 * @since BuddyBoss 3.8.3 Returns 400 when `value` is missing or a required field would be left empty.
	 * @since BuddyBoss 3.8.3 Validates the value with bboss_xprofile_validate_field() and returns 400 when it is refused.
	 *
	 * @api            {PATCH} /wp-json/buddyboss/v1/xprofile/:field_id/data/:user_id Update xProfile Field Data
	 * @apiName        UpdateBBxProfileData
	 * @apiGroup       Profile Fields
	 * @apiDescription Update xProfile field data for the user. Returns 400 `bp_rest_xprofile_data_missing_value`
	 *                 when no value is sent, 400 `bp_rest_xprofile_data_required_field` when the value
	 *                 would leave a required field empty, and 400 `bp_rest_xprofile_data_invalid_value`
	 *                 when the field validation refuses the value (for example a nickname that is taken
	 *                 or has invalid characters, or a name over the character limit), as the profile
	 *                 form and /xprofile/update do.
	 * @apiVersion     1.0.0
	 * @apiPermission  LoggedInUser
	 * @apiParam {Number} field_id The ID of the field the data is from.
	 * @apiParam {Number} user_id The ID of user the field data is from.
	 * @apiParam {Array} value The list of values for the field data.
	 */
	public function update_item( $request ) {
		// Setting context.
		$request->set_param( 'context', 'edit' );

		$field = $this->get_xprofile_field_object( $request->get_param( 'field_id' ) );

		if ( empty( $field->id ) ) {
			return new WP_Error(
				'bp_rest_invalid_id',
				__( 'Invalid field ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		$user  = bboss_rest_get_user( $request->get_param( 'user_id' ) );
		$value = $request->get_param( 'value' );

		// A request that carries no value - for example a PATCH whose form-data body PHP does not
		// parse - must not be saved as an empty value: that silently deleted the field.
		if ( ! $request->has_param( 'value' ) ) {
			return new WP_Error(
				'bp_rest_xprofile_data_missing_value',
				__( 'The value parameter is required.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 400,
				)
			);
		}

		/**
		 * For field types not supporting multiple values, join values in case
		 * the submitted value was not an array.
		 */
		if (
			! $field->type_obj->supports_multiple_defaults
			&& is_array( $value )
			&& ! in_array( $field->type, apply_filters( 'bp_rest_xprofile_mutiple', array( 'socialnetworks' ) ), true )
		) {
			$value = implode( ' ', $value );
		}

		if (
			$field->type_obj->supports_multiple_defaults
			&& in_array( $field->type, apply_filters( 'bp_rest_xprofile_serialize', array( 'checkbox', 'multiselectbox' ) ), true )
		) {
			// Disallow object instantiation to prevent PHP object injection from untrusted REST input.
			$value = bboss_xprofile_safe_unserialize( $value );

			$value = bboss_sanitize_json_input( is_scalar( $value ) ? (string) $value : $value, 'bboss_sanitize_posted_content' );

			if ( ! is_array( $value ) ) {
				$value = (array) $value;
				$value = array_filter( $value );
			}
		}

		// Format social network value.
		if ( 'socialnetworks' === $field->type ) {
			// Disallow object instantiation to prevent PHP object injection from untrusted REST input.
			$value = bboss_xprofile_safe_unserialize( $value );

			$value = $this->bb_rest_format_social_network_value( $value );
		}

		// A required field can be changed, not emptied. Empty follows xprofile_set_field_data() (0 and
		// '0' are values) and is checked on the decoded value, so an empty JSON list such as '[]' counts.
		if ( ! empty( $field->is_required ) && $this->bb_rest_is_empty_field_value( $value ) ) {
			return new WP_Error(
				'bp_rest_xprofile_data_required_field',
				__( 'This field is required and cannot be empty.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 400,
				)
			);
		}

		// Run the same field validation as the profile form and /xprofile/update (nickname format and
		// uniqueness, name length, URL, phone, social networks). The saved name fields are copied into
		// the WordPress names below, so an unvalidated nickname could take over another member's
		// @mention handle.
		$validation = function_exists( 'bboss_xprofile_validate_field' ) ? bboss_xprofile_validate_field( $field->id, $value, $user->ID ) : '';

		if ( ! empty( $validation ) ) {
			return new WP_Error(
				'bp_rest_xprofile_data_invalid_value',
				is_array( $validation ) ? implode( ' ', array_map( 'wp_strip_all_tags', array_filter( $validation, 'is_string' ) ) ) : wp_strip_all_tags( (string) $validation ),
				array(
					'status' => 400,
					'errors' => is_array( $validation ) ? $validation : array(),
				)
			);
		}

		if ( ! bboss_xprofile_set_field_data( $field->id, $user->ID, $value ) ) {
			return new WP_Error(
				'rest_user_cannot_save_xprofile_data',
				__( 'Cannot save XProfile data.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 500,
				)
			);
		}

		$this->bb_rest_sync_wp_profile_name( $field->id, $user->ID );

		// Get Field data.
		$field_data = $this->get_xprofile_field_data_object( $field->id, $user->ID );

		// Create Additional fields.
		$fields_update = $this->update_additional_fields_for_object( $field_data, $request );

		if ( is_wp_error( $fields_update ) ) {
			return $fields_update;
		}

		$retval = $this->prepare_response_for_collection(
			$this->prepare_item_for_response( $field_data, $request )
		);

		$response = rest_ensure_response( $retval );

		/**
		 * Fires after a XProfile data is saved via the REST API.
		 *
		 * @param BBoss_XProfile_Field $field The field object.
		 * @param BBoss_XProfile_ProfileData $field_data The field data object.
		 * @param WP_User $user The user object.
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_xprofile_data_save_item', $field, $field_data, $user, $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to save XProfile field data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_Error|bool
	 * @since 0.1.0
	 */
	public function update_item_permissions_check( $request ) {
		$retval = new WP_Error(
			'bp_rest_authorization_required',
			__( 'Sorry, you need to be logged in to save XProfile data.', 'buddyboss-community-social-network-groups-forums' ),
			array(
				'status' => rest_authorization_required_code(),
			)
		);

		if ( is_user_logged_in() ) {
			$retval = true;
		}

		$user = bboss_rest_get_user( $request->get_param( 'user_id' ) );

		if ( true === $retval && ! $user instanceof WP_User ) {
			$retval = new WP_Error(
				'bp_rest_invalid_id',
				__( 'Invalid member ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		$field = $this->get_xprofile_field_object( $request->get_param( 'field_id' ) );
		if ( true === $retval && empty( $field->id ) ) {
			return new WP_Error(
				'bp_rest_invalid_id',
				__( 'Invalid field ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		if ( true === $retval && ! bboss_current_user_can( 'bp_moderate' ) ) {
			$retval = $this->fields_endpoint->get_xprofile_field_display_permission( $retval, $field->id );
		}

		if ( true === $retval && ! $this->can_see( $user->ID ) ) {
			$retval = new WP_Error(
				'bp_rest_authorization_required',
				__( 'Sorry, you cannot save XProfile field data.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => rest_authorization_required_code(),
				)
			);
		}

		/**
		 * Filter the XProfile data `update_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_xprofile_data_update_item_permissions_check', $retval, $request );
	}

	/**
	 * Delete user's xProfile data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_REST_Response | WP_Error
	 * @since 0.1.0
	 * @since BuddyBoss 3.8.3 Returns 400 when the field is required.
	 *
	 * @api {DELETE} /wp-json/buddyboss/v1/xprofile/:field_id/data/:user_id Delete xProfile Field Data
	 * @apiName DeleteBBxProfileData
	 * @apiGroup Profile Fields
	 * @apiDescription Delete user's xProfile data. Returns 400 `bp_rest_xprofile_data_required_field` when
	 *                 the field is required.
	 * @apiVersion 1.0.0
	 * @apiPermission LoggedInUser
	 * @apiParam {Number} field_id The ID of the field the data is from.
	 * @apiParam {Number} user_id The ID of user the field data is from.
	 */
	public function delete_item( $request ) {
		// Setting context.
		$request->set_param( 'context', 'edit' );

		$field = $this->get_xprofile_field_object( $request->get_param( 'field_id' ) );

		if ( empty( $field->id ) ) {
			return new WP_Error(
				'bp_rest_invalid_id',
				__( 'Invalid field ID.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 404,
				)
			);
		}

		$user = bboss_rest_get_user( $request->get_param( 'user_id' ) );

		// A required field can be changed, not deleted.
		if ( ! empty( $field->is_required ) ) {
			return new WP_Error(
				'bp_rest_xprofile_data_required_field',
				__( 'This field is required and cannot be deleted.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 400,
				)
			);
		}

		// Get the field data before it's deleted.
		$field_data = $this->get_xprofile_field_data_object( $field->id, $user->ID );

		// Set empty for the response.
		$field_data->value = '';
		$previous          = $this->prepare_item_for_response( $field_data, $request );

		if ( false === $field_data->delete() ) {
			return new WP_Error(
				'bp_rest_xprofile_data_cannot_delete',
				__( 'Could not delete XProfile data.', 'buddyboss-community-social-network-groups-forums' ),
				array(
					'status' => 500,
				)
			);
		}

		$this->bb_rest_sync_wp_profile_name( $field->id, $user->ID );

		// Build the response.
		$response = new WP_REST_Response();
		$response->set_data(
			array(
				'deleted'  => true,
				'previous' => $previous->get_data(),
			)
		);

		/**
		 * Fires after a XProfile data is deleted via the REST API.
		 *
		 * @param BBoss_XProfile_Field $field Deleted field object.
		 * @param BBoss_XProfile_ProfileData $field_data Deleted field data object.
		 * @param WP_User $user User object.
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		do_action( 'bp_rest_xprofile_data_delete_item', $field, $field_data, $user, $response, $request );

		return $response;
	}

	/**
	 * Check if a given request has access to delete users's data.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 *
	 * @return WP_Error|bool
	 * @since 0.1.0
	 */
	public function delete_item_permissions_check( $request ) {
		$retval = $this->update_item_permissions_check( $request );

		/**
		 * Filter the XProfile data `delete_item` permissions check.
		 *
		 * @param bool|WP_Error $retval Returned value.
		 * @param WP_REST_Request $request The request sent to the API.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_xprofile_data_delete_item_permissions_check', $retval, $request );
	}

	/**
	 * Prepares XProfile data to return as an object.
	 *
	 * @param BBoss_XProfile_ProfileData $field_data XProfile field data object.
	 * @param WP_REST_Request         $request Full data about the request.
	 *
	 * @return WP_REST_Response
	 * @since 0.1.0
	 */
	public function prepare_item_for_response( $field_data, $request ) {
		$data = array(
			'id'           => $field_data->id,
			'field_id'     => $field_data->field_id,
			'user_id'      => $field_data->user_id,
			'value'        => array(
				'raw'          => $this->fields_endpoint->get_profile_field_raw_value( $field_data->value, $field_data->field_id ),
				'unserialized' => $this->fields_endpoint->get_profile_field_unserialized_value( $field_data->value, $field_data->field_id ),
				'rendered'     => $this->fields_endpoint->get_profile_field_rendered_value( $field_data->value, $field_data->field_id ),
			),
			'last_updated' => bboss_rest_prepare_date_response( $field_data->last_updated ),
		);

		$context  = ! empty( $request['context'] ) ? $request['context'] : 'view';
		$data     = $this->add_additional_fields_to_object( $data, $request );
		$data     = $this->filter_response_by_context( $data, $context );
		$response = rest_ensure_response( $data );

		$response->add_links( $this->prepare_links( $field_data ) );

		/**
		 * Filter the XProfile data response returned from the API.
		 *
		 * @param WP_REST_Response $response The response data.
		 * @param WP_REST_Request $request Request used to generate the response.
		 * @param BBoss_XProfile_ProfileData $field_data XProfile field data object.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_xprofile_data_prepare_value', $response, $request, $field_data );
	}

	/**
	 * Prepare links for the request.
	 *
	 * @param BBoss_XProfile_ProfileData $field_data XProfile field data object.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	protected function prepare_links( $field_data ) {
		$base = sprintf( '/%s/%s/', $this->namespace, $this->rest_base );

		// Entity meta.
		$links = array(
			'self' => array(
				'href' => rest_url( $base . $field_data->field_id ),
			),
			'user' => array(
				'href'       => rest_url( bboss_rest_get_user_url( $field_data->user_id ) ),
				'embeddable' => true,
			),
		);

		/**
		 * Filter links prepared for the REST response.
		 *
		 * @param array $links The prepared links of the REST response.
		 * @param BBoss_XProfile_ProfileData $field_data XProfile field data object.
		 *
		 * @since 0.1.0
		 */
		return apply_filters( 'bp_rest_xprofile_data_prepare_links', $links, $field_data );
	}

	/**
	 * Get XProfile field object.
	 *
	 * @param int $field_id Field id.
	 *
	 * @return BBoss_XProfile_Field
	 * @since 0.1.0
	 */
	public function get_xprofile_field_object( $field_id ) {
		return $this->fields_endpoint->get_xprofile_field_object( $field_id );
	}

	/**
	 * Get XProfile field data object.
	 *
	 * @param int $field_id Field id.
	 * @param int $user_id User id.
	 *
	 * @return BBoss_XProfile_ProfileData
	 * @since 0.1.0
	 */
	public function get_xprofile_field_data_object( $field_id, $user_id ) {
		return new BBoss_XProfile_ProfileData( $field_id, $user_id );
	}

	/**
	 * Can this user see the XProfile data?
	 *
	 * @param int $field_user_id User ID of the field.
	 *
	 * @return bool
	 * @since 0.1.0
	 */
	protected function can_see( $field_user_id ) {
		return ( bboss_current_user_can( 'bp_moderate' ) || bboss_loggedin_user_id() === $field_user_id );
	}

	/**
	 * Get the XProfile data schema, conforming to JSON Schema.
	 *
	 * @return array
	 * @since 0.1.0
	 */
	public function get_item_schema() {
		$schema = array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'bp_xprofile_data',
			'type'       => 'object',
			'properties' => array(
				'id'           => array(
					'context'     => array( 'embed', 'view', 'edit' ),
					'description' => __( 'A unique numeric ID for the profile data.', 'buddyboss-community-social-network-groups-forums' ),
					'readonly'    => true,
					'type'        => 'integer',
				),
				'field_id'     => array(
					'context'     => array( 'embed', 'view', 'edit' ),
					'description' => __( 'The ID of the field the data is from.', 'buddyboss-community-social-network-groups-forums' ),
					'readonly'    => true,
					'type'        => 'integer',
				),
				'user_id'      => array(
					'context'     => array( 'embed', 'view', 'edit' ),
					'description' => __( 'The ID of the user the field data is from.', 'buddyboss-community-social-network-groups-forums' ),
					'readonly'    => true,
					'type'        => 'integer',
				),
				'value'        => array(
					'context'     => array( 'embed', 'view', 'edit' ),
					'description' => __( 'The value of the field data.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'object',
					'arg_options' => array(
						'sanitize_callback' => null,
						'validate_callback' => null,
					),
					'properties'  => array(
						'raw'          => array(
							'description' => __( 'Value for the field, as it exists in the database.', 'buddyboss-community-social-network-groups-forums' ),
							'type'        => 'string',
							'context'     => array( 'edit' ),
						),
						'unserialized' => array(
							'description' => __( 'Unserialized value for the field, regular string will be casted as array.', 'buddyboss-community-social-network-groups-forums' ),
							'type'        => 'array',
							'context'     => array( 'embed', 'view', 'edit' ),
							'items'       => array(
								'type' => 'string',
							),
							'readonly'    => true,
						),
						'rendered'     => array(
							'description' => __( 'HTML value for the field, transformed for display.', 'buddyboss-community-social-network-groups-forums' ),
							'type'        => 'string',
							'context'     => array( 'embed', 'view', 'edit' ),
							'readonly'    => true,
						),
					),
				),
				'last_updated' => array(
					'context'     => array( 'embed', 'view', 'edit' ),
					'description' => __( 'The date the field data was last updated, in the site\'s timezone.', 'buddyboss-community-social-network-groups-forums' ),
					'type'        => 'string',
					'format'      => 'date-time',
				),
			),
		);

		/**
		 * Filters the xprofile data schema.
		 *
		 * @param array $schema The endpoint schema.
		 */
		return apply_filters( 'bp_rest_xprofile_data_schema', $this->add_additional_fields_schema( $schema ) );
	}

	/**
	 * Check is valid json or not.
	 *
	 * @param string $string JSON string.
	 *
	 * @return bool
	 */
	public function is_json( $string ) {
		json_decode( $string );

		return ( json_last_error() === JSON_ERROR_NONE );
	}

	/**
	 * Format social network value.
	 * - Make value JSON to array.
	 *
	 * @param string $value Social network value.
	 *
	 * @uses  bboss_xprofile_social_network_provider() Default social networks.
	 *
	 * @return array
	 */
	public function bb_rest_format_social_network_value( $value ) {
		// Is not a valid JSON string.
		if ( ! $this->is_json( $value ) ) {
			return array();
		}

		$value    = bboss_sanitize_json_input( is_scalar( $value ) ? (string) $value : $value, 'bboss_sanitize_posted_content' );
		$networks = bboss_xprofile_social_network_provider();
		$networks = wp_list_pluck( $networks, 'value' );

		// Compare submited social network value with default social network value.
		foreach ( $value as $network_name => $network_link ) {
			if ( in_array( $network_name, $networks, true ) ) {
				continue;
			}

			// Submited social network value does not match with default social network value.
			unset( $value[ $network_name ] );
		}

		return empty( $value ) ? array() : $value;
	}

	/**
	 * Copy a changed name field to the WordPress profile and refresh the member's display name.
	 *
	 * The profile form and the multi-field update endpoint do this through
	 * `xprofile_updated_profile` (bboss_xprofile_sync_wp_profile()). This endpoint saves one field
	 * without firing that action, so a name changed here left the `first_name` / `last_name` /
	 * `nickname` user meta and `wp_users.display_name` - which @mention and member search match
	 * on - holding the old name.
	 *
	 * The other name fields are copied too, not only the one that changed: refreshing the display
	 * name runs wp_update_user(), whose `profile_update` hook (bboss_xprofile_sync_bp_profile())
	 * copies the user meta back into the xprofile name fields, so a drifted copy - for example an
	 * empty `first_name` meta - would otherwise overwrite that field. An empty xprofile value is
	 * not copied for those other fields, so it cannot wipe a WordPress copy that still holds the
	 * name either. The changed field is always copied, so clearing it through this endpoint sticks.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $field_id ID of the field that was saved or deleted.
	 * @param int $user_id  ID of the member the field belongs to.
	 */
	protected function bb_rest_sync_wp_profile_name( $field_id, $user_id ) {
		$name_meta_keys = array_filter(
			array(
				(int) bboss_xprofile_firstname_field_id() => 'first_name',
				(int) bboss_xprofile_lastname_field_id()  => 'last_name',
				(int) bboss_xprofile_nickname_field_id()  => 'nickname',
			)
		);
		unset( $name_meta_keys[0] );

		$field_id = (int) $field_id;

		if ( ! isset( $name_meta_keys[ $field_id ] ) || bboss_disable_profile_sync() ) {
			return;
		}

		foreach ( $name_meta_keys as $name_field_id => $meta_key ) {
			if ( $name_field_id === $field_id ) {
				continue;
			}

			$value = bboss_xprofile_get_field_data( $name_field_id, $user_id );

			if ( '' !== $value ) {
				bboss_update_user_meta( $user_id, $meta_key, $value );
			}
		}

		// Copies the changed field (an empty value included) and refreshes the display name.
		bboss_xprofile_sync_wp_profile_legacy( $user_id, $field_id );
	}

	/**
	 * Whether a submitted field value is empty.
	 *
	 * Mirrors bboss_xprofile_set_field_data(), which treats integer 0 and the string '0' as values.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param mixed $value Submitted value.
	 *
	 * @return bool
	 */
	protected function bb_rest_is_empty_field_value( $value ) {
		if ( is_array( $value ) ) {
			return empty(
				array_filter(
					$value,
					function ( $item ) {
						return is_array( $item ) ? ! empty( $item ) : '' !== trim( (string) $item );
					}
				)
			);
		}

		return ! is_int( $value ) && '0' !== $value && '' === trim( (string) $value );
	}
}
